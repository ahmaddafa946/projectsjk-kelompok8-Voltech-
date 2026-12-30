<?php
declare(strict_types=1);

/**
 * ChargeKita — Renderer Tabel, Empty State, dan Visualisasi Sederhana
 * Fitur 06 — Riwayat & Laporan
 */

function ck_priority_badge_class(string $prioritas): string
{
    $p = mb_strtolower(trim($prioritas));
    if (str_contains($p, 'tinggi') || str_contains($p, 'kritis') || str_contains($p, 'high')) {
        return 'rl-badge rl-badge--red';
    }
    if (str_contains($p, 'sedang') || str_contains($p, 'menengah') || str_contains($p, 'medium')) {
        return 'rl-badge rl-badge--amber';
    }
    return 'rl-badge rl-badge--slate';
}

function ck_status_badge_class(string $status): string
{
    $s = mb_strtolower(trim($status));
    if (str_contains($s, 'selesai') || str_contains($s, 'tutup') || str_contains($s, 'resolved')) {
        return 'rl-badge rl-badge--green';
    }
    if (str_contains($s, 'proses') || str_contains($s, 'tangan') || str_contains($s, 'progress')) {
        return 'rl-badge rl-badge--amber';
    }
    return 'rl-badge rl-badge--slate';
}

/**
 * Merender empty state bersih dengan ilustrasi SVG lokal.
 */
function ck_render_empty_state(string $title, string $message): void
{
    ?>
    <div class="rl-empty" role="status">
      <div class="rl-empty__illustration" aria-hidden="true">
        <svg viewBox="0 0 80 64" width="76" height="60" fill="none">
          <rect x="8" y="8" width="64" height="48" rx="12" fill="var(--bg-subtle)" stroke="var(--border-subtle)" stroke-width="1.5"/>
          <rect x="18" y="20" width="28" height="5" rx="2.5" fill="var(--border-strong)"/>
          <rect x="18" y="30" width="44" height="4" rx="2" fill="var(--border-subtle)"/>
          <rect x="18" y="39" width="32" height="4" rx="2" fill="var(--border-subtle)"/>
          <circle cx="58" cy="22" r="8" fill="var(--accent-green-soft)" stroke="var(--accent-lime)" stroke-width="1.5"/>
          <path d="M59 17.5 55.5 22.5h3l-.5 4 3.5-5h-3l.5-4Z" fill="var(--accent-green-deep)"/>
        </svg>
      </div>
      <h3 class="rl-empty__title"><?= e($title) ?></h3>
      <p class="rl-empty__desc"><?= e($message) ?></p>
    </div>
    <?php
}

/**
 * Merender kartu visualisasi bar horizontal sederhana (hanya jika data tersedia).
 *
 * @param list<array{label: string, total: int|string}> $items
 */
function ck_render_bar_card(string $title, array $items): void
{
    if (count($items) === 0) {
        return;
    }
    $maxVal = 1;
    foreach ($items as $it) {
        $v = (int) ($it['total'] ?? 0);
        if ($v > $maxVal) {
            $maxVal = $v;
        }
    }
    ?>
    <article class="rl-viz-card">
      <h3 class="rl-viz-card__title"><?= e($title) ?></h3>
      <ul class="rl-bar-list">
        <?php foreach ($items as $it): ?>
          <?php
          $val = (int) ($it['total'] ?? 0);
          $pct = max(6, (int) round(($val / $maxVal) * 100));
          ?>
          <li class="rl-bar-item">
            <div class="rl-bar-item__head">
              <span class="rl-bar-item__label"><?= e((string) ($it['label'] ?? '—')) ?></span>
              <span class="rl-bar-item__val"><?= e((string) $val) ?></span>
            </div>
            <div class="rl-bar-track" aria-hidden="true">
              <div class="rl-bar-fill" style="width: <?= e((string) $pct) ?>%;"></div>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    </article>
    <?php
}

/**
 * Merender tabel Riwayat Aktivitas (Tab 1).
 *
 * @param array<string, mixed> $report
 */
function ck_render_aktivitas_table(array $report): void
{
    $rows = $report['rows'] ?? [];
    if (count($rows) === 0) {
        ck_render_empty_state((string) $report['empty_title'], (string) $report['empty_message']);
        return;
    }
    ?>
    <div class="rl-table-scroll" tabindex="0" aria-label="Tabel riwayat aktivitas operasional">
      <table class="rl-table">
        <thead>
          <tr>
            <th scope="col">ID</th>
            <th scope="col">Personel</th>
            <th scope="col">Peran</th>
            <th scope="col">Aktivitas</th>
            <th scope="col">Detail</th>
            <th scope="col">Stasiun</th>
            <th scope="col">Waktu</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <?php
            $stationLabel = ($row['stasiun_id'] !== null && !empty($row['nama_stasiun']))
                ? (string) $row['nama_stasiun']
                : 'Aktivitas Umum';
            $payload = [
                'id'        => '#' . (string) $row['aktivitas_id'],
                'personel'  => (string) ($row['nama_personel'] ?? '—'),
                'peran'     => ck_format_peran(isset($row['peran']) ? (string) $row['peran'] : null),
                'jenis'     => (string) ($row['jenis_aktivitas'] ?? '—'),
                'detail'    => (string) ($row['detail_aktivitas'] ?? 'Tidak ada catatan tambahan.'),
                'stasiun'   => $stationLabel,
                'waktu'     => ck_format_timestamp(isset($row['waktu_aktivitas']) ? (string) $row['waktu_aktivitas'] : null),
            ];
            $jsonAttr = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
            ?>
            <tr
              class="rl-row-clickable"
              tabindex="0"
              role="button"
              aria-label="Lihat detail aktivitas #<?= e((string) $row['aktivitas_id']) ?>"
              data-open-aktivitas="<?= e((string) $jsonAttr) ?>"
            >
              <td class="rl-cell-mono rl-cell-strong">#<?= e((string) $row['aktivitas_id']) ?></td>
              <td class="rl-cell-strong"><?= e((string) ($row['nama_personel'] ?? '—')) ?></td>
              <td><span class="rl-badge rl-badge--slate"><?= e(ck_format_peran(isset($row['peran']) ? (string) $row['peran'] : null)) ?></span></td>
              <td><span class="rl-badge rl-badge--green"><?= e((string) ($row['jenis_aktivitas'] ?? '—')) ?></span></td>
              <td class="rl-cell-detail"><?= e((string) ($row['detail_aktivitas'] ?? '—')) ?></td>
              <td class="rl-cell-muted"><?= e($stationLabel) ?></td>
              <td class="rl-cell-mono rl-cell-muted"><?= e(ck_format_timestamp(isset($row['waktu_aktivitas']) ? (string) $row['waktu_aktivitas'] : null)) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
}

/**
 * Merender tabel Laporan Gangguan (Tab 2).
 *
 * @param array<string, mixed> $report
 */
function ck_render_gangguan_table(array $report): void
{
    $rows = $report['rows'] ?? [];
    if (count($rows) === 0) {
        ck_render_empty_state((string) $report['empty_title'], (string) $report['empty_message']);
        return;
    }
    ?>
    <div class="rl-table-scroll" tabindex="0" aria-label="Tabel laporan gangguan stasiun">
      <table class="rl-table">
        <thead>
          <tr>
            <th scope="col">ID</th>
            <th scope="col">Judul laporan</th>
            <th scope="col">Stasiun</th>
            <th scope="col">Pelapor</th>
            <th scope="col">Teknisi</th>
            <th scope="col">Prioritas</th>
            <th scope="col">Status</th>
            <th scope="col">Waktu laporan</th>
            <th scope="col">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <?php
            $teknisiName = ($row['teknisi_id'] !== null && !empty($row['nama_teknisi']))
                ? (string) $row['nama_teknisi']
                : 'Belum ditugaskan';
            $payload = [
                'id'            => '#' . (string) $row['gangguan_id'],
                'judul'         => (string) ($row['judul'] ?? '—'),
                'deskripsi'     => (string) ($row['deskripsi'] ?? '—'),
                'stasiun'       => (string) ($row['nama_stasiun'] ?? '—'),
                'jenis_stasiun' => (string) ($row['jenis_stasiun'] ?? '—'),
                'pelapor'       => (string) ($row['nama_pelapor'] ?? '—'),
                'teknisi'       => $teknisiName,
                'prioritas'     => (string) ($row['prioritas'] ?? '—'),
                'status'        => (string) ($row['status_penanganan'] ?? '—'),
                'waktu_lapor'   => ck_format_timestamp(isset($row['waktu_lapor']) ? (string) $row['waktu_lapor'] : null),
                'waktu_mulai'   => !empty($row['waktu_mulai_tangani']) ? ck_format_timestamp((string) $row['waktu_mulai_tangani']) : null,
                'waktu_selesai' => !empty($row['waktu_selesai']) ? ck_format_timestamp((string) $row['waktu_selesai']) : null,
            ];
            $jsonAttr = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
            ?>
            <tr>
              <td class="rl-cell-mono rl-cell-strong">#<?= e((string) $row['gangguan_id']) ?></td>
              <td class="rl-cell-strong"><?= e((string) ($row['judul'] ?? '—')) ?></td>
              <td><?= e((string) ($row['nama_stasiun'] ?? '—')) ?></td>
              <td class="rl-cell-muted"><?= e((string) ($row['nama_pelapor'] ?? '—')) ?></td>
              <td class="<?= $row['teknisi_id'] === null ? 'rl-cell-muted' : '' ?>"><?= e($teknisiName) ?></td>
              <td><span class="<?= e(ck_priority_badge_class((string) ($row['prioritas'] ?? ''))) ?>"><?= e((string) ($row['prioritas'] ?? '—')) ?></span></td>
              <td>
                <span class="<?= e(ck_status_badge_class((string) ($row['status_penanganan'] ?? ''))) ?>">
                  <span class="rl-badge__dot" aria-hidden="true"></span>
                  <span><?= e((string) ($row['status_penanganan'] ?? '—')) ?></span>
                </span>
              </td>
              <td class="rl-cell-mono rl-cell-muted"><?= e(ck_format_timestamp(isset($row['waktu_lapor']) ? (string) $row['waktu_lapor'] : null)) ?></td>
              <td>
                <button
                  type="button"
                  class="rl-btn rl-btn--ghost rl-btn--xs"
                  data-open-gangguan="<?= e((string) $jsonAttr) ?>"
                >
                  Detail
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
}
