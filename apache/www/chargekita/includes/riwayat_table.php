<?php
declare(strict_types=1);

/**
 * ChargeKita — Modular Table Renderer untuk 7 View Riwayat & Laporan
 * Setiap kategori menampilkan kolom yang spesifik terhadap sumber datanya.
 */

/**
 * Mengembalikan kelas badge status berdasarkan nilai teks status/aktivitas.
 */
function ck_badge_class(string $value): string
{
    $v = mb_strtolower(trim($value));
    if (str_contains($v, 'selesai') || str_contains($v, 'terverifikasi') || str_contains($v, 'aktif') || str_contains($v, 'tersedia')) {
        return 'rl-badge rl-badge--green';
    }
    if (str_contains($v, 'tugas') || str_contains($v, 'penugasan') || str_contains($v, 'operator')) {
        return 'rl-badge rl-badge--blue';
    }
    if (str_contains($v, 'proses') || str_contains($v, 'tunggu') || str_contains($v, 'sedang') || str_contains($v, 'perlu')) {
        return 'rl-badge rl-badge--amber';
    }
    if (str_contains($v, 'offline') || str_contains($v, 'gangguan') || str_contains($v, 'tinggi') || str_contains($v, 'kritis') || str_contains($v, 'gagal')) {
        return 'rl-badge rl-badge--red';
    }
    return 'rl-badge rl-badge--slate';
}

/**
 * Merender tabel atau empty state untuk view aktif.
 *
 * @param array<string, mixed> $report
 */
function ck_render_report_table(string $view, array $report): void
{
    $rows = $report['rows'] ?? [];
    if (count($rows) === 0) {
        ?>
        <div class="rl-empty" role="status">
          <div class="rl-empty__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/>
              <path d="M14 2v6h6"/>
              <path d="M9 14h6"/>
            </svg>
          </div>
          <h3 class="rl-empty__title"><?= e((string) $report['empty_title']) ?></h3>
          <p class="rl-empty__desc"><?= e((string) $report['empty_message']) ?></p>
        </div>
        <?php
        return;
    }

    echo '<div class="rl-table-scroll" tabindex="0" aria-label="Tabel data laporan">';

    switch ($view) {
        case 'transaksi':
        case 'riwayat_mitra':
            ?>
            <table class="rl-table">
              <thead>
                <tr>
                  <th scope="col">WAKTU SELESAI</th>
                  <th scope="col">STASIUN</th>
                  <th scope="col">KONEKTOR</th>
                  <th scope="col">DURASI</th>
                  <th scope="col">ENERGI</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rows as $row): ?>
                  <tr>
                    <td class="rl-cell-mono"><?= e(ck_format_timestamp((string) ($row['waktu_selesai'] ?? ''))) ?></td>
                    <td class="rl-cell-strong"><?= e((string) ($row['nama_stasiun'] ?? '—')) ?></td>
                    <td class="rl-cell-muted"><?= e((string) ($row['konektor'] ?? '—')) ?></td>
                    <td class="rl-cell-muted"><?= e((string) ($row['durasi_menit'] ?? '0')) ?> menit</td>
                    <td class="rl-cell-strong rl-cell-mono"><?= e(number_format((float) ($row['energi_kwh'] ?? 0), 1, ',', '.')) ?> kWh</td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php
            break;

        case 'audit_teknisi':
            ?>
            <table class="rl-table">
              <thead>
                <tr>
                  <th scope="col">ID TIKET</th>
                  <th scope="col">TEKNISI</th>
                  <th scope="col">STASIUN</th>
                  <th scope="col">WAKTU PENUGASAN</th>
                  <th scope="col">WAKTU SELESAI</th>
                  <th scope="col">TINDAKAN TEKNIS</th>
                  <th scope="col">STATUS</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rows as $row): ?>
                  <?php $ticketCode = 'TKT-' . str_pad((string) ($row['gangguan_id'] ?? '0'), 3, '0', STR_PAD_LEFT); ?>
                  <tr>
                    <td class="rl-cell-mono rl-cell-strong"><?= e($ticketCode) ?></td>
                    <td class="rl-cell-strong"><?= e((string) ($row['nama_teknisi'] ?? '—')) ?></td>
                    <td><?= e((string) ($row['nama_stasiun'] ?? '—')) ?></td>
                    <td class="rl-cell-mono"><?= e(ck_format_timestamp((string) ($row['waktu_mulai_tangani'] ?? $row['waktu_lapor'] ?? ''))) ?></td>
                    <td class="rl-cell-mono"><?= e(ck_format_timestamp(isset($row['waktu_selesai']) ? (string) $row['waktu_selesai'] : null)) ?></td>
                    <td>
                      <div class="rl-detail-title"><?= e((string) ($row['judul'] ?? '—')) ?></div>
                      <?php if (!empty($row['deskripsi'])): ?>
                        <div class="rl-detail-sub"><?= e((string) $row['deskripsi']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <span class="<?= e(ck_badge_class((string) ($row['status_penanganan'] ?? ''))) ?>">
                        <span class="rl-badge__dot" aria-hidden="true"></span>
                        <span><?= e((string) ($row['status_penanganan'] ?? '—')) ?></span>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php
            break;

        case 'riwayat_teknisi':
            ?>
            <table class="rl-table">
              <thead>
                <tr>
                  <th scope="col">ID TIKET</th>
                  <th scope="col">STASIUN</th>
                  <th scope="col">PENUGASAN</th>
                  <th scope="col">SELESAI</th>
                  <th scope="col">STATUS</th>
                  <th scope="col">KETERANGAN HASIL PEKERJAAN</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rows as $row): ?>
                  <?php $ticketCode = 'TKT-' . str_pad((string) ($row['gangguan_id'] ?? '0'), 3, '0', STR_PAD_LEFT); ?>
                  <tr>
                    <td class="rl-cell-mono rl-cell-strong"><?= e($ticketCode) ?></td>
                    <td class="rl-cell-strong"><?= e((string) ($row['nama_stasiun'] ?? '—')) ?></td>
                    <td class="rl-cell-mono"><?= e(ck_format_timestamp((string) ($row['waktu_mulai_tangani'] ?? $row['waktu_lapor'] ?? ''))) ?></td>
                    <td class="rl-cell-mono"><?= e(ck_format_timestamp(isset($row['waktu_selesai']) ? (string) $row['waktu_selesai'] : null)) ?></td>
                    <td>
                      <span class="<?= e(ck_badge_class((string) ($row['status_penanganan'] ?? ''))) ?>">
                        <span class="rl-badge__dot" aria-hidden="true"></span>
                        <span><?= e((string) ($row['status_penanganan'] ?? '—')) ?></span>
                      </span>
                    </td>
                    <td>
                      <div class="rl-detail-title"><?= e((string) ($row['judul'] ?? '—')) ?></div>
                      <?php if (!empty($row['deskripsi'])): ?>
                        <div class="rl-detail-sub"><?= e((string) $row['deskripsi']) ?></div>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php
            break;

        case 'audit_operator':
            ?>
            <table class="rl-table">
              <thead>
                <tr>
                  <th scope="col">WAKTU AKTIVITAS</th>
                  <th scope="col">PELAKU (OPERATOR)</th>
                  <th scope="col">STASIUN / OBJEK</th>
                  <th scope="col">JENIS AKTIVITAS</th>
                  <th scope="col">RINCIAN TINDAKAN</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rows as $row): ?>
                  <tr>
                    <td class="rl-cell-mono"><?= e(ck_format_timestamp((string) ($row['waktu_aktivitas'] ?? ''))) ?></td>
                    <td class="rl-cell-strong"><?= e((string) ($row['nama_operator'] ?? '—')) ?></td>
                    <td><?= e((string) ($row['nama_stasiun'] ?? 'Sistem Pusat')) ?></td>
                    <td>
                      <span class="<?= e(ck_badge_class((string) ($row['jenis_aktivitas'] ?? ''))) ?>">
                        <span class="rl-badge__dot" aria-hidden="true"></span>
                        <span><?= e((string) ($row['jenis_aktivitas'] ?? '—')) ?></span>
                      </span>
                    </td>
                    <td class="rl-cell-muted"><?= e((string) ($row['detail_aktivitas'] ?? '—')) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php
            break;

        case 'log_operasional':
        case 'log_mitra':
        default:
            ?>
            <table class="rl-table">
              <thead>
                <tr>
                  <th scope="col">WAKTU AKTIVITAS</th>
                  <th scope="col">STASIUN</th>
                  <th scope="col">JENIS AKTIVITAS</th>
                  <th scope="col">RINCIAN KEGIATAN</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rows as $row): ?>
                  <tr>
                    <td class="rl-cell-mono"><?= e(ck_format_timestamp((string) ($row['waktu_aktivitas'] ?? ''))) ?></td>
                    <td class="rl-cell-strong"><?= e((string) ($row['nama_stasiun'] ?? '—')) ?></td>
                    <td>
                      <span class="<?= e(ck_badge_class((string) ($row['jenis_aktivitas'] ?? ''))) ?>">
                        <span class="rl-badge__dot" aria-hidden="true"></span>
                        <span><?= e((string) ($row['jenis_aktivitas'] ?? '—')) ?></span>
                      </span>
                    </td>
                    <td class="rl-cell-muted"><?= e((string) ($row['detail_aktivitas'] ?? '—')) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php
            break;
    }

    echo '</div>';
}
