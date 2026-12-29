<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/riwayat_repository.php';

/**
 * ChargeKita — Ekspor CSV (Anti-Formula Injection) & Halaman Cetak Laporan
 * Fitur 06 — Riwayat & Laporan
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
 * Mengekspor data Tab Riwayat Aktivitas atau Tab Laporan Gangguan ke CSV
 * mengikuti seluruh filter aktif.
 *
 * @param array<string, mixed> $filters
 */
function ck_stream_csv_export(array $filters): void
{
    $tab = $filters['tab'] === 'gangguan' ? 'gangguan' : 'aktivitas';
    $report = $tab === 'gangguan'
        ? ck_fetch_gangguan_report($filters, true)
        : ck_fetch_aktivitas_report($filters, true);

    $dateStamp = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Ymd_His');
    $filename  = sprintf('chargekita_%s_%s.csv', $tab, $dateStamp);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    $out = fopen('php://output', 'wb');
    if ($out === false) {
        exit;
    }

    fwrite($out, "\xEF\xBB\xBF");

    if ($tab === 'gangguan') {
        fputcsv($out, [
            'ID', 'Judul Laporan', 'Deskripsi', 'Stasiun', 'Jenis Stasiun',
            'Pelapor', 'Teknisi', 'Prioritas', 'Status Penanganan',
            'Waktu Laporan', 'Waktu Mulai Penanganan', 'Waktu Selesai',
        ]);
        foreach ($report['rows'] as $row) {
            fputcsv($out, array_map('ck_csv_safe_cell', [
                $row['gangguan_id'] ?? '',
                $row['judul'] ?? '',
                $row['deskripsi'] ?? '',
                $row['nama_stasiun'] ?? '',
                $row['jenis_stasiun'] ?? '',
                $row['nama_pelapor'] ?? '',
                !empty($row['nama_teknisi']) ? $row['nama_teknisi'] : 'Belum ditugaskan',
                $row['prioritas'] ?? '',
                $row['status_penanganan'] ?? '',
                ck_format_timestamp(isset($row['waktu_lapor']) ? (string) $row['waktu_lapor'] : null),
                !empty($row['waktu_mulai_tangani']) ? ck_format_timestamp((string) $row['waktu_mulai_tangani']) : 'Belum dimulai',
                !empty($row['waktu_selesai']) ? ck_format_timestamp((string) $row['waktu_selesai']) : 'Belum selesai',
            ]));
        }
    } else {
        fputcsv($out, ['ID', 'Personel', 'Peran', 'Jenis Aktivitas', 'Detail Aktivitas', 'Stasiun', 'Waktu Aktivitas']);
        foreach ($report['rows'] as $row) {
            $station = ($row['stasiun_id'] !== null && !empty($row['nama_stasiun']))
                ? (string) $row['nama_stasiun']
                : 'Aktivitas Umum';
            fputcsv($out, array_map('ck_csv_safe_cell', [
                $row['aktivitas_id'] ?? '',
                $row['nama_personel'] ?? '',
                ck_format_peran(isset($row['peran']) ? (string) $row['peran'] : null),
                $row['jenis_aktivitas'] ?? '',
                $row['detail_aktivitas'] ?? '',
                $station,
                ck_format_timestamp(isset($row['waktu_aktivitas']) ? (string) $row['waktu_aktivitas'] : null),
            ]));
        }
    }

    fclose($out);
    exit;
}

/**
 * Merender halaman cetak bersih (Print / Save as PDF) sesuai tab dan filter aktif.
 *
 * @param array<string, mixed> $filters
 */
function ck_render_print_view(array $filters): void
{
    $tab = $filters['tab'] === 'gangguan' ? 'gangguan' : 'aktivitas';
    $report = $tab === 'gangguan'
        ? ck_fetch_gangguan_report($filters, true)
        : ck_fetch_aktivitas_report($filters, true);

    $title = $tab === 'gangguan' ? 'Laporan Gangguan' : 'Riwayat Aktivitas';
    $printedAt = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('d/m/Y H:i') . ' WIB';
    header('Content-Type: text/html; charset=UTF-8');
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cetak <?= e($title) ?> — ChargeKita</title>
  <link rel="stylesheet" href="assets/css/riwayat-laporan.css">
</head>
<body class="print-mode">
  <div class="print-toolbar no-print">
    <div>
      <strong>Pratinjau Cetak <?= e($title) ?></strong>
      <span>Tekan tombol Cetak lalu pilih &ldquo;Save as PDF&rdquo; untuk menyimpan dokumen.</span>
    </div>
    <div class="print-toolbar__actions">
      <button type="button" class="rl-btn rl-btn--lime" onclick="window.print()">Cetak / Simpan PDF</button>
      <a class="rl-btn rl-btn--ghost" href="riwayat-laporan.php?tab=<?= e($tab) ?>">Kembali</a>
    </div>
  </div>

  <main class="print-sheet">
    <header class="print-header">
      <div>
        <p class="print-eyebrow">CHARGEKITA / VOLTECH — DI YOGYAKARTA</p>
        <h1 class="print-title"><?= e($title) ?></h1>
      </div>
      <dl class="print-meta">
        <div><dt>Dicetak</dt><dd><?= e($printedAt) ?></dd></div>
        <div><dt>Jumlah data</dt><dd><?= e((string) $report['total']) ?> baris</dd></div>
      </dl>
    </header>

    <?php if (count($report['rows']) === 0): ?>
      <div class="print-empty">
        <h2><?= e((string) $report['empty_title']) ?></h2>
        <p><?= e((string) $report['empty_message']) ?></p>
      </div>
    <?php elseif ($tab === 'gangguan'): ?>
      <table class="print-table">
        <thead>
          <tr>
            <th>ID</th><th>Judul</th><th>Stasiun</th><th>Pelapor</th><th>Teknisi</th><th>Prioritas</th><th>Status</th><th>Waktu Laporan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($report['rows'] as $row): ?>
            <tr>
              <td>#<?= e((string) $row['gangguan_id']) ?></td>
              <td><?= e((string) ($row['judul'] ?? '')) ?></td>
              <td><?= e((string) ($row['nama_stasiun'] ?? '')) ?></td>
              <td><?= e((string) ($row['nama_pelapor'] ?? '')) ?></td>
              <td><?= e(!empty($row['nama_teknisi']) ? (string) $row['nama_teknisi'] : 'Belum ditugaskan') ?></td>
              <td><?= e((string) ($row['prioritas'] ?? '')) ?></td>
              <td><?= e((string) ($row['status_penanganan'] ?? '')) ?></td>
              <td><?= e(ck_format_timestamp(isset($row['waktu_lapor']) ? (string) $row['waktu_lapor'] : null)) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <table class="print-table">
        <thead>
          <tr>
            <th>ID</th><th>Personel</th><th>Peran</th><th>Aktivitas</th><th>Detail</th><th>Stasiun</th><th>Waktu</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($report['rows'] as $row): ?>
            <tr>
              <td>#<?= e((string) $row['aktivitas_id']) ?></td>
              <td><?= e((string) ($row['nama_personel'] ?? '')) ?></td>
              <td><?= e(ck_format_peran(isset($row['peran']) ? (string) $row['peran'] : null)) ?></td>
              <td><?= e((string) ($row['jenis_aktivitas'] ?? '')) ?></td>
              <td><?= e((string) ($row['detail_aktivitas'] ?? '')) ?></td>
              <td><?= e(($row['stasiun_id'] !== null && !empty($row['nama_stasiun'])) ? (string) $row['nama_stasiun'] : 'Aktivitas Umum') ?></td>
              <td><?= e(ck_format_timestamp(isset($row['waktu_aktivitas']) ? (string) $row['waktu_aktivitas'] : null)) ?></td>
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
