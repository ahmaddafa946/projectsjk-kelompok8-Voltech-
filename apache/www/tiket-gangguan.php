<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['OPERATOR_PUSAT', 'TEKNISI']);
$isTeknisi = ($authUser['role'] === 'TEKNISI');
$isOperator = ($authUser['role'] === 'OPERATOR_PUSAT');

$pageTitle = 'ChargeKita — Tiket Gangguan';
$activeNav = 'tiket';
$extraScripts = ['assets/js/tickets-module.js?v=1'];

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-main" id="konten-utama" data-ck-tickets-root>
    <div class="ws-context-bar">
      <nav class="ws-breadcrumb" aria-label="Breadcrumb">
        <span>Ruang kerja</span>
        <span class="ws-breadcrumb__sep" aria-hidden="true">/</span>
        <strong>Tiket gangguan</strong>
      </nav>

      <span class="rl-db-pill is-warn" id="ticketDbPill" role="status">
        <span class="rl-db-pill__dot" aria-hidden="true"></span>
        <span id="ticketDbText">Memeriksa database</span>
      </span>
    </div>

    <section class="ws-page-head" id="tickets">
      <div>
        <div class="ws-eyebrow">
          <span class="ws-eyebrow__dot" aria-hidden="true"></span>
          <span>Operasi &middot; Pemeliharaan Terpadu</span>
        </div>
        <h1 class="ws-title" id="page-title">Tiket Gangguan</h1>
        <p class="ws-subtitle">
          <?= $isTeknisi
              ? 'Tindak lanjuti penugasan lapangan, perbarui tahapan penanganan, dan dokumentasikan hasil perbaikan unit.'
              : 'Kelola pelaporan gangguan jaringan, disposisi penugasan teknisi, serta pemantauan penyelesaian insiden secara real-time.' ?>
        </p>
      </div>

      <div class="ws-head-actions">
        <?php if ($isOperator): ?>
        <button type="button" class="ws-btn ws-btn--outline" id="btnAddPersonel">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><line x1="19" y1="8" x2="19" y2="14" /><line x1="22" y1="11" x2="16" y2="11" />
          </svg>
          <span>+ Personel / Teknisi</span>
        </button>
        <?php endif; ?>
        <button type="button" class="ws-btn ws-btn--primary" data-open-ticket-create>
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
            <path d="M12 5v14M5 12h14" />
          </svg>
          <span>+ Buat Tiket Gangguan</span>
        </button>
      </div>
    </section>

    <section class="ws-kpi-grid ws-kpi-grid--3" aria-label="Ringkasan tiket">
      <article class="ws-kpi-card">
        <div class="ws-kpi-card__top">
          <span class="ws-kpi-card__label">Tiket menunggu</span>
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
        <strong class="ws-kpi-card__val" id="count-assigned">00</strong>
        <span class="ws-kpi-card__note">Ditugaskan atau sedang diproses</span>
      </article>

      <article class="ws-kpi-card">
        <div class="ws-kpi-card__top">
          <span class="ws-kpi-card__label">Tiket selesai</span>
          <span class="ws-kpi-card__icon ws-kpi-card__icon--lime" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5" /></svg>
          </span>
        </div>
        <strong class="ws-kpi-card__val ws-kpi-card__val--lime" id="count-done">00</strong>
        <span class="ws-kpi-card__note">Perbaikan terverifikasi di database</span>
      </article>
    </section>

    <section class="ws-card" aria-labelledby="ticket-list-title">
      <div class="ws-card__head">
        <div>
          <p class="ws-card__kicker">Manajemen insiden</p>
          <h2 id="ticket-list-title" class="ws-card__title"><?= $isTeknisi ? 'Daftar tiket & penugasan lapangan' : 'Daftar tiket gangguan jaringan' ?></h2>
          <p class="ws-card__sub">Terintegrasi langsung dengan tabel gangguan dan audit riwayat_aktivitas MariaDB.</p>
        </div>
        <span class="ws-count-pill" id="ckTicketTotalPill">0 tiket</span>
      </div>

      <div class="ms-toolbar">
        <div class="ms-tabs" role="tablist" aria-label="Cakupan tiket">
          <button type="button" class="ms-tab is-active" role="tab" aria-selected="true" data-ticket-scope="all">
            Semua Tiket
          </button>
          <?php if ($isTeknisi): ?>
          <button type="button" class="ms-tab" role="tab" aria-selected="false" data-ticket-scope="mine">
            Penugasan Saya
          </button>
          <?php endif; ?>
        </div>

        <div class="ws-action-group" style="flex-wrap:wrap;">
          <select class="ck-select" id="ckTicketStatusFilter" aria-label="Filter status tiket" style="min-height:38px;width:auto;">
            <option value="">Semua status</option>
            <option value="MENUNGGU">Menunggu</option>
            <option value="DITUGASKAN">Ditugaskan</option>
            <option value="DIPROSES">Diproses</option>
            <option value="SELESAI">Selesai</option>
            <option value="DIBATALKAN">Dibatalkan</option>
          </select>

          <label class="ms-search" for="ckTicketSearch">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" />
            </svg>
            <input id="ckTicketSearch" type="search" placeholder="Cari ID tiket, judul, atau stasiun..." autocomplete="off" />
          </label>
        </div>
      </div>

      <div class="ws-table-wrap">
        <table class="ws-table">
          <thead>
            <tr>
              <th>ID &amp; KATEGORI</th>
              <th>GANGGUAN &amp; STASIUN</th>
              <th>PRIORITAS</th>
              <th>TEKNISI &amp; PELAPOR</th>
              <th>STATUS</th>
              <th>TINDAKAN</th>
            </tr>
          </thead>
          <tbody id="ticket-rows">
            <tr><td colspan="6" style="padding:24px;color:var(--text-muted);">Memuat data tiket gangguan dari MariaDB...</td></tr>
          </tbody>
        </table>
      </div>

      <div class="ws-card__foot">
        <span>Menampilkan <strong id="visible-ticket-count">0</strong> tiket</span>
        <span class="ms-page-badge">1</span>
      </div>
    </section>

    <section class="ij-banner" aria-label="Prioritas penanganan">
      <div class="ij-banner__left">
        <span class="ij-banner__icon" aria-hidden="true">!</span>
        <div>
          <p class="ij-banner__kicker">Prioritas penanganan aktif</p>
          <p class="ij-banner__title" id="ckPriorityBannerText">Memeriksa tiket prioritas tinggi...</p>
        </div>
      </div>
    </section>

    <?php if ($isOperator): ?>
    <section class="ws-card" aria-labelledby="personelListTitle">
      <div class="ws-card__head">
        <div>
          <p class="ws-card__kicker">Sumber daya operasional</p>
          <h2 id="personelListTitle" class="ws-card__title">Direktori Personel &amp; Teknisi Aktif</h2>
          <p class="ws-card__sub">Kelola ketersediaan teknisi lapangan dan petugas lokasi untuk penugasan tiket.</p>
        </div>
        <span class="ws-count-pill" id="ckPersonelCountPill">0 personel</span>
      </div>
      <div class="ws-table-wrap">
        <table class="ws-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>NAMA PERSONEL</th>
              <th>PERAN</th>
              <th>KONTAK</th>
              <th>STATUS</th>
              <th>AKSI</th>
            </tr>
          </thead>
          <tbody id="ckPersonelRows"></tbody>
        </table>
      </div>
    </section>
    <?php endif; ?>
  </main>

<?php require __DIR__ . '/includes/ticket_dialogs.php'; ?>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
