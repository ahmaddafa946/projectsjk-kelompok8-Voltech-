<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/riwayat_auth.php';
require_once __DIR__ . '/riwayat_repository.php';

/**
 * ChargeKita — Handler Ekspor CSV (Anti-Formula Injection) & Tampilan Cetak / Simpan PDF
 */

/**
 * Mencegah CSV Formula Injection (=, +, -, @, TAB, CR).
 */
function ck_csv_safe_cell(string|int|float|null $value): string
{
    $str = (string) ($value ?? '');
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}

/**
 * Mengembalikan definisi kolom dan mapper baris untuk ekspor CSV / Print PDF
 * berdasarkan view aktif.
 *
 * @return array{headers: list<string>, map: callable}
 */
function ck_export_schema_for_view(string $view): array
{
    switch ($view) {
        case 'transaksi':
        case 'riwayat_mitra':
            return [
                'headers' => ['Waktu Selesai (WIB)', 'Stasiun', 'Konektor', 'Durasi (menit)', 'Energi (kWh)'],
                'map'     => static fn(array $r): array => [
                    ck_format_timestamp((string) ($r['waktu_selesai'] ?? '')),
                    (string) ($r['nama_stasiun'] ?? ''),
                    (string) ($r['konektor'] ?? ''),
                    (string) ($r['durasi_menit'] ?? ''),
                    (string) ($r['energi_kwh'] ?? ''),
                ],
            ];

        case 'audit_teknisi':
        case 'riwayat_teknisi':
            return [
                'headers' => ['ID Tiket', 'Nama Teknisi', 'Stasiun', 'Waktu Penugasan', 'Waktu Penyelesaian', 'Tindakan / Judul', 'Status Pekerjaan', 'Catatan'],
                'map'     => static fn(array $r): array => [
                    'TKT-' . str_pad((string) ($r['gangguan_id'] ?? '0'), 3, '0', STR_PAD_LEFT),
                    (string) ($r['nama_teknisi'] ?? ''),
                    (string) ($r['nama_stasiun'] ?? ''),
                    ck_format_timestamp((string) ($r['waktu_mulai_tangani'] ?? $r['waktu_lapor'] ?? '')),
                    ck_format_timestamp(isset($r['waktu_selesai']) ? (string) $r['waktu_selesai'] : null),
                    (string) ($r['judul'] ?? ''),
                    (string) ($r['status_penanganan'] ?? ''),
                    (string) ($r['deskripsi'] ?? ''),
                ],
            ];

        case 'audit_operator':
            return [
                'headers' => ['Waktu Aktivitas (WIB)', 'Pelaku (Operator)', 'Stasiun / Objek', 'Jenis Aktivitas', 'Rincian Tindakan'],
                'map'     => static fn(array $r): array => [
                    ck_format_timestamp((string) ($r['waktu_aktivitas'] ?? '')),
                    (string) ($r['nama_operator'] ?? ''),
                    (string) ($r['nama_stasiun'] ?? ''),
                    (string) ($r['jenis_aktivitas'] ?? ''),
                    (string) ($r['detail_aktivitas'] ?? ''),
                ],
            ];

        case 'log_operasional':
        case 'log_mitra':
        default:
            return [
                'headers' => ['Waktu Aktivitas (WIB)', 'Stasiun', 'Jenis Aktivitas', 'Rincian Kegiatan'],
                'map'     => static fn(array $r): array => [
                    ck_format_timestamp((string) ($r['waktu_aktivitas'] ?? '')),
                    (string) ($r['nama_stasiun'] ?? ''),
                    (string) ($r['jenis_aktivitas'] ?? ''),
                    (string) ($r['detail_aktivitas'] ?? ''),
                ],
            ];
    }
}

/**
 * Menjalankan ekspor CSV langsung ke browser dengan validasi RBAC server-side.
 *
 * @param array<string, mixed> $user
 * @param array<string, mixed> $filters
 */
function ck_stream_csv_export(string $view, array $user, array $filters): void
{
    if (!ck_can_access_view($user['role'], $view)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Akses ditolak: peran Anda tidak berwenang mengekspor laporan ini.';
        exit;
    }

    $report = ck_fetch_report_data($view, $user, $filters, true);
    $schema = ck_export_schema_for_view($view);
    $filename = sprintf('chargekita_%s_%s_sd_%s.csv', $view, $filters['date_from'], $filters['date_to']);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    $out = fopen('php://output', 'wb');
    if ($out === false) {
        exit;
    }

    // UTF-8 BOM agar karakter Indonesia terbaca rapi di Excel
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $schema['headers']);

    $mapper = $schema['map'];
    foreach ($report['rows'] as $row) {
        $mapped = $mapper($row);
        $safeRow = array_map('ck_csv_safe_cell', $mapped);
        fputcsv($out, $safeRow);
    }

    fclose($out);
    exit;
}

/**
 * Merender halaman cetak khusus (Print-to-PDF) tanpa sidebar atau elemen navigasi.
 *
 * @param array<string, mixed> $user
 * @param array<string, mixed> $filters
 */
function ck_render_print_pdf_view(string $view, array $user, array $filters): void
{
    if (!ck_can_access_view($user['role'], $view)) {
        http_response_code(403);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>403 Akses Ditolak</title></head><body><h1>403 — Akses Ditolak</h1><p>Peran Anda tidak berwenang mencetak laporan ini.</p></body></html>';
        exit;
    }

    $views  = ck_report_views();
    $meta   = $views[$view];
    $report = ck_fetch_report_data($view, $user, $filters, true);
    $schema = ck_export_schema_for_view($view);
    $mapper = $schema['map'];
    $printedAt = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('d/m/Y H:i') . ' WIB';

    header('Content-Type: text/html; charset=UTF-8');
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cetak Laporan — <?= e($meta['label']) ?> | ChargeKita</title>
  <link rel="stylesheet" href="assets/css/riwayat-laporan.css">
</head>
<body class="print-mode">
  <div class="print-toolbar no-print">
    <div>
      <strong>Pratinjau Cetak / Simpan sebagai PDF</strong>
      <span>Gunakan dialog cetak browser lalu pilih &ldquo;Save as PDF&rdquo;.</span>
    </div>
    <div class="print-toolbar__actions">
      <button type="button" class="rl-btn rl-btn--primary" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
      <a class="rl-btn rl-btn--ghost" href="riwayat-laporan.php?<?= e(http_build_query(['view' => $view, 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to']])) ?>">Kembali</a>
    </div>
  </div>

  <main class="print-sheet">
    <header class="print-header">
      <div>
        <p class="print-eyebrow">CHARGEKITA / VOLTECH — DI YOGYAKARTA</p>
        <h1 class="print-title">Laporan <?= e($meta['label']) ?></h1>
        <p class="print-sub"><?= e($meta['description']) ?></p>
      </div>
      <dl class="print-meta">
        <div><dt>Periode</dt><dd><?= e(ck_format_date_id($filters['date_from'])) ?> &ndash; <?= e(ck_format_date_id($filters['date_to'])) ?></dd></div>
        <div><dt>Peran</dt><dd><?= e($user['role_label']) ?></dd></div>
        <div><dt>Dicetak</dt><dd><?= e($printedAt) ?></dd></div>
        <div><dt>Jumlah baris</dt><dd><?= e((string) $report['total']) ?></dd></div>
      </dl>
    </header>

    <?php if (count($report['rows']) === 0): ?>
      <div class="print-empty">
        <h2><?= e($report['empty_title']) ?></h2>
        <p><?= e($report['empty_message']) ?></p>
      </div>
    <?php else: ?>
      <table class="print-table">
        <thead>
          <tr>
            <?php foreach ($schema['headers'] as $col): ?>
              <th><?= e($col) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($report['rows'] as $row): ?>
            <tr>
              <?php foreach ($mapper($row) as $cell): ?>
                <td><?= e($cell) ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </main>
</body>
</html>
    <?php
    exit;
}
