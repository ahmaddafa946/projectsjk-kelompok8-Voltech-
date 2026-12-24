<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['OPERATOR_PUSAT', 'TEKNISI']);
$isTeknisi = ($authUser['role'] === 'TEKNISI');

$pageTitle = 'ChargeKita — Tiket Gangguan';
$activeNav = 'tiket';
$extraScripts = ['app.js?v=2'];

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-main" id="konten-utama">
    <div class="ws-context-bar">
      <nav class="ws-breadcrumb" aria-label="Breadcrumb">
        <span>Ruang kerja</span>
        <span class="ws-breadcrumb__sep" aria-hidden="true">/</span>
        <strong>Tiket gangguan</strong>
      </nav>
    </div>

    <section class="ws-page-head" id="tickets">
      <div>
        <div class="ws-eyebrow">
          <span class="ws-eyebrow__dot" aria-hidden="true"></span>
          <span>Operasi &middot; Pemeliharaan</span>
        </div>
        <h1 class="ws-title" id="page-title">Tiket Gangguan</h1>
        <p class="ws-subtitle">
          <?= $isTeknisi
              ? 'Tindak lanjuti penugasan dan dokumentasikan hasil perbaikan unit di lapangan.'
              : 'Pantau gangguan jaringan, prioritas penanganan, dan penugasan teknisi di seluruh titik layanan.' ?>
        </p>
      </div>
    </section>

    <section class="ws-kpi-grid ws-kpi-grid--3" aria-label="Ringkasan tiket">
      <article class="ws-kpi-card">
        <div class="ws-kpi-card__top">
          <span class="ws-kpi-card__label">Tiket terbuka</span>
          <span class="ws-kpi-card__icon ws-kpi-card__icon--amber" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5" /><path d="M12 7v5l3 2" /></svg>
          </span>
        </div>
        <strong class="ws-kpi-card__val" id="count-open">00</strong>
        <span class="ws-kpi-card__note">Menunggu penugasan teknisi</span>
      </article>

      <article class="ws-kpi-card">
        <div class="ws-kpi-card__top">
          <span class="ws-kpi-card__label">Dalam penanganan</span>
          <span class="ws-kpi-card__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5" /><path d="M2.5 20a6.5 6.5 0 0 1 13 0" /></svg>
          </span>
        </div>
        <strong class="ws-kpi-card__val" id="count-assigned">01</strong>
        <span class="ws-kpi-card__note">Teknisi telah ditugaskan</span>
      </article>

      <article class="ws-kpi-card">
        <div class="ws-kpi-card__top">
          <span class="ws-kpi-card__label">Tiket selesai</span>
          <span class="ws-kpi-card__icon ws-kpi-card__icon--lime" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5" /></svg>
          </span>
        </div>
        <strong class="ws-kpi-card__val ws-kpi-card__val--lime" id="count-done">02</strong>
        <span class="ws-kpi-card__note">Perbaikan terdokumentasi</span>
      </article>
    </section>

    <section class="ws-card" aria-labelledby="ticket-list-title">
      <div class="ws-card__head">
        <div>
          <p class="ws-card__kicker">Manajemen insiden</p>
          <h2 id="ticket-list-title" class="ws-card__title"><?= $isTeknisi ? 'Penugasan saya' : 'Daftar tiket gangguan' ?></h2>
          <p class="ws-card__sub">Diurutkan berdasarkan waktu pelaporan terbaru.</p>
        </div>
        <span class="ws-count-pill">3 tiket</span>
      </div>

      <div class="ws-table-wrap">
        <table class="ws-table">
          <thead>
            <tr>
              <th>ID TIKET</th>
              <th>STASIUN TERDAMPAK</th>
              <th>PRIORITAS</th>
              <th>TEKNISI BERTUGAS</th>
              <th>STATUS &amp; TINDAKAN</th>
            </tr>
          </thead>
          <tbody id="ticket-rows">
            <tr data-ticket="TKT-018">
              <td>
                <span class="ws-code">TKT-018</span>
                <span class="rl-cell-sub">Gangguan pasokan daya</span>
              </td>
              <td><strong>SPK-03 &middot; Ringroad Utara</strong></td>
              <td><span class="ws-badge ws-badge--offline"><span class="ws-badge__dot" aria-hidden="true"></span>Tinggi</span></td>
              <td>Aditya Pratama</td>
              <td>
                <div class="ws-action-group">
                  <span class="status-pill status-assigned" data-ticket-status="TKT-018">Ditugaskan</span>
                  <button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-ticket-action="open">Buka tiket &rarr;</button>
                </div>
              </td>
            </tr>
            <tr data-ticket="TKT-017">
              <td>
                <span class="ws-code">TKT-017</span>
                <span class="rl-cell-sub">Sinkronisasi loker tertunda</span>
              </td>
              <td><strong>SWP-01 &middot; Hub Seturan</strong></td>
              <td><span class="ws-badge ws-badge--charging"><span class="ws-badge__dot" aria-hidden="true"></span>Sedang</span></td>
              <td>Aditya Pratama</td>
              <td>
                <div class="ws-action-group">
                  <span class="status-pill status-done">Selesai</span>
                  <span class="rl-cell-sub">Diarsipkan</span>
                </div>
              </td>
            </tr>
            <tr data-ticket="TKT-016">
              <td>
                <span class="ws-code">TKT-016</span>
                <span class="rl-cell-sub">Inspeksi konektor Type 2</span>
              </td>
              <td><strong>SPK-01 &middot; Mall Malioboro</strong></td>
              <td><span class="ws-badge ws-badge--ready"><span class="ws-badge__dot" aria-hidden="true"></span>Rendah</span></td>
              <td>Aditya Pratama</td>
              <td>
                <div class="ws-action-group">
                  <span class="status-pill status-done">Selesai</span>
                  <span class="rl-cell-sub">Diarsipkan</span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="ws-card__foot">
        <span>Menampilkan <strong id="visible-ticket-count">3</strong> tiket</span>
        <span class="ms-page-badge">1</span>
      </div>
    </section>

    <section class="ij-banner" aria-label="Prioritas penanganan">
      <div class="ij-banner__left">
        <span class="ij-banner__icon" aria-hidden="true">!</span>
        <div>
          <p class="ij-banner__kicker">Prioritas penanganan</p>
          <p class="ij-banner__title">TKT-018 &middot; Periksa pasokan daya pada SPKLU Ringroad Utara.</p>
        </div>
      </div>
    </section>
  </main>

  <div class="ws-modal-backdrop" id="ticket-modal" hidden>
    <section class="ws-modal" role="dialog" aria-modal="true" aria-labelledby="modal-heading">
      <header class="ws-modal__head">
        <div>
          <p class="ws-modal__eyebrow">Tiket gangguan / TKT-018</p>
          <h2 id="modal-heading" class="ws-modal__title">Gangguan pasokan daya</h2>
          <p class="ws-modal__sub">SPK-03 &middot; SPKLU Ringroad Utara</p>
        </div>
        <button type="button" class="ws-icon-btn" id="modal-close" aria-label="Tutup detail">&times;</button>
      </header>

      <div class="ws-modal__body">
        <div class="ws-action-group">
          <span class="ws-badge ws-badge--offline"><span class="ws-badge__dot" aria-hidden="true"></span>Prioritas tinggi</span>
          <span class="status-pill status-assigned" id="modal-status">Ditugaskan</span>
        </div>

        <section class="rl-timeline-box" aria-labelledby="timeline-title">
          <h3 id="timeline-title">Kronologi kendala</h3>
          <ol class="rl-timeline">
            <li class="rl-timeline__step is-done">
              <span class="rl-timeline__dot" aria-hidden="true"></span>
              <div class="rl-timeline__content">
                <strong>08.44 WIB</strong>
                <span>Unit kehilangan daya dan berhenti merespons.</span>
              </div>
            </li>
            <li class="rl-timeline__step is-done">
              <span class="rl-timeline__dot" aria-hidden="true"></span>
              <div class="rl-timeline__content">
                <strong>09.12 WIB</strong>
                <span>Tiket ditugaskan kepada Aditya Pratama.</span>
              </div>
            </li>
            <li class="rl-timeline__step is-done" id="repair-timeline" hidden>
              <span class="rl-timeline__dot" aria-hidden="true"></span>
              <div class="rl-timeline__content">
                <strong id="repair-time"></strong>
                <span id="repair-entry"></span>
              </div>
            </li>
          </ol>
        </section>

        <form id="repair-form" class="ws-field">
          <label class="ws-label" for="repair-note">Catatan perbaikan *</label>
          <textarea class="ws-textarea" id="repair-note" rows="3" required placeholder="Tambahkan hasil pemeriksaan dan tindakan perbaikan..."></textarea>
          <p class="rl-cell-sub" id="note-hint">Klik kolom untuk mengisi contoh catatan pada demo.</p>
          <div class="ws-modal__foot" style="padding:12px 0 0;background:transparent;">
            <button type="button" class="ws-btn ws-btn--outline ws-btn--sm" id="cancel-ticket">Batal</button>
            <button type="submit" class="ws-btn ws-btn--primary ws-btn--sm" id="close-ticket" disabled>Tutup tiket</button>
          </div>
        </form>
      </div>
    </section>
  </div>

  <div class="ws-toast" id="toast" role="status" aria-live="polite" hidden>
    <span class="ws-toast__check" aria-hidden="true">&#10003;</span>
    <span class="ws-toast__copy">
      <strong id="toast-title">Tiket TKT-018 berhasil ditutup</strong>
      <small id="toast-message">Catatan perbaikan telah disimpan. Lihat perubahan di log aktivitas operasional.</small>
    </span>
    <button type="button" class="ws-toast__close" id="toast-dismiss" aria-label="Tutup pesan">&times;</button>
  </div>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
