<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['TEKNISI']);
$pageTitle = 'ChargeKita — Manajemen Stasiun (Teknisi Lapangan)';
$activeNav = 'stasiun';

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-main" id="konten-utama">
    <div class="ws-context-bar">
      <nav class="ws-breadcrumb" aria-label="Breadcrumb">
        <span>Ruang kerja</span>
        <span class="ws-breadcrumb__sep" aria-hidden="true">/</span>
        <strong>Manajemen stasiun lapangan</strong>
      </nav>
    </div>

    <section class="ws-page-head">
      <div>
        <div class="ws-eyebrow">
          <span class="ws-eyebrow__dot" aria-hidden="true"></span>
          <span>Operasi &middot; Pemeliharaan Lapangan</span>
        </div>
        <h1 class="ws-title">Manajemen Stasiun</h1>
        <p class="ws-subtitle">
          Tinjau kondisi unit SPKLU serta Battery Swap dan perbarui status pemeliharaan di lapangan.
        </p>
      </div>

      <div class="ws-head-actions">
        <a class="ws-btn ws-btn--outline" href="tiket-gangguan.php">
          <span>Lihat penugasan tiket</span>
        </a>
        <a class="ws-btn ws-btn--primary" href="map.php?from=teknisi">
          <span>Buka peta jaringan</span>
        </a>
      </div>
    </section>

    <section class="ws-kpi-grid ws-kpi-grid--3" aria-label="Ringkasan stasiun">
      <article class="ws-kpi-card">
        <span class="ws-kpi-card__label">Stasiun terdaftar</span>
        <p class="ws-kpi-card__val">05</p>
        <span class="ws-kpi-card__note">Seluruh titik layanan</span>
      </article>
      <article class="ws-kpi-card">
        <span class="ws-kpi-card__label">Stasiun SPKLU</span>
        <p class="ws-kpi-card__val ws-kpi-card__val--lime">03</p>
        <span class="ws-kpi-card__note">Infrastruktur pengisian daya</span>
      </article>
      <article class="ws-kpi-card">
        <span class="ws-kpi-card__label">Stasiun battery swap</span>
        <p class="ws-kpi-card__val">02</p>
        <span class="ws-kpi-card__note">Infrastruktur penukaran baterai</span>
      </article>
    </section>

    <section class="ws-card" aria-label="Direktori stasiun teknisi">
      <div class="ws-card__head">
        <div>
          <p class="ws-card__kicker">Inspeksi lapangan</p>
          <h2 class="ws-card__title">Direktori stasiun &amp; status unit</h2>
        </div>
      </div>

      <div class="ws-toolbar">
        <div class="ws-tabs" role="tablist" aria-label="Kategori stasiun">
          <button type="button" class="ws-tab is-active" role="tab" aria-selected="true" data-tab="spklu">Data SPKLU</button>
          <button type="button" class="ws-tab" role="tab" aria-selected="false" data-tab="swap">Data Battery Swap</button>
        </div>

        <label class="ws-search" for="teknisiSearch">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" />
          </svg>
          <input id="teknisiSearch" type="search" placeholder="Cari nama atau kode stasiun" autocomplete="off" />
        </label>
      </div>

      <div class="ws-table-wrap">
        <table class="ws-table">
          <thead>
            <tr>
              <th>KODE</th>
              <th>NAMA STASIUN</th>
              <th>KOORDINAT</th>
              <th>MITRA LOKASI</th>
              <th>KAPASITAS</th>
              <th>STATUS</th>
              <th>TINDAKAN</th>
            </tr>
          </thead>
          <tbody id="teknisiTableBody">
            <tr data-category="spklu" data-search="spk-01 mall malioboro">
              <td class="ws-code">SPK-01</td>
              <td><strong>Mall Malioboro</strong></td>
              <td class="rl-cell-mono">-7.7928, 110.3658</td>
              <td>Mall Malioboro</td>
              <td>3 konektor</td>
              <td><span class="ws-badge ws-badge--ready"><span class="ws-badge__dot" aria-hidden="true"></span>Tersedia</span></td>
              <td><a class="ws-btn ws-btn--outline ws-btn--sm" href="teknisi-status-menu.php?code=SPK-01">Ubah status</a></td>
            </tr>
            <tr data-category="spklu" data-search="spk-02 kawasan kaliurang">
              <td class="ws-code">SPK-02</td>
              <td><strong>Kawasan Kaliurang</strong></td>
              <td class="rl-cell-mono">-7.6875, 110.4142</td>
              <td>Kawasan Kaliurang</td>
              <td>2 konektor</td>
              <td><span class="ws-badge ws-badge--charging"><span class="ws-badge__dot" aria-hidden="true"></span>Digunakan</span></td>
              <td><a class="ws-btn ws-btn--outline ws-btn--sm" href="teknisi-status-menu.php?code=SPK-02">Ubah status</a></td>
            </tr>
            <tr data-category="spklu" data-search="spk-03 ringroad utara">
              <td class="ws-code">SPK-03</td>
              <td><strong>Ringroad Utara</strong></td>
              <td class="rl-cell-mono">-7.7584, 110.3980</td>
              <td>Ringroad Utara</td>
              <td>2 konektor</td>
              <td><span class="ws-badge ws-badge--offline"><span class="ws-badge__dot" aria-hidden="true"></span>Offline</span></td>
              <td><a class="ws-btn ws-btn--primary ws-btn--sm" href="teknisi-status-menu.php?code=SPK-03">Perbarui status</a></td>
            </tr>
            <tr data-category="swap" data-search="swp-01 hub seturan" hidden>
              <td class="ws-code">SWP-01</td>
              <td><strong>Hub Seturan</strong></td>
              <td class="rl-cell-mono">-7.7681, 110.4095</td>
              <td>Hub Seturan</td>
              <td>12 slot</td>
              <td><span class="ws-badge ws-badge--ready"><span class="ws-badge__dot" aria-hidden="true"></span>Tersedia</span></td>
              <td><a class="ws-btn ws-btn--outline ws-btn--sm" href="teknisi-status-menu.php?code=SWP-01">Ubah status</a></td>
            </tr>
            <tr data-category="swap" data-search="swp-02 stasiun tugu" hidden>
              <td class="ws-code">SWP-02</td>
              <td><strong>Stasiun Tugu</strong></td>
              <td class="rl-cell-mono">-7.7892, 110.3635</td>
              <td>Stasiun Tugu</td>
              <td>10 slot</td>
              <td><span class="ws-badge ws-badge--maintenance"><span class="ws-badge__dot" aria-hidden="true"></span>Perawatan</span></td>
              <td><a class="ws-btn ws-btn--outline ws-btn--sm" href="teknisi-status-menu.php?code=SWP-02">Ubah status</a></td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="ws-card__foot">
        <span id="teknisiSummary">Menampilkan 3 stasiun SPKLU</span>
        <span class="ms-page-badge">1</span>
      </div>
    </section>

    <section class="ms-info-banner" aria-label="Pembaruan status unit">
      <span class="ms-info-banner__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" /><path d="M14 2v6h6" /><path d="M8 13h8" /><path d="M8 17h5" />
        </svg>
      </span>
      <div>
        <p class="ms-info-banner__title">Pembaruan status unit lapangan</p>
        <p class="ms-info-banner__desc">Pilih Perbarui status pada SPK-03 untuk mengubah status operasional stasiun Ringroad Utara.</p>
      </div>
    </section>
  </main>

  <script>
    (function () {
      const tabButtons = document.querySelectorAll(".ws-tab");
      const searchInput = document.getElementById("teknisiSearch");
      const rows = document.querySelectorAll("#teknisiTableBody tr");
      const summaryEl = document.getElementById("teknisiSummary");

      let activeTab = "spklu";

      function renderRows() {
        const q = searchInput.value.trim().toLowerCase();
        let count = 0;

        rows.forEach(function (row) {
          const cat = row.getAttribute("data-category");
          const hay = row.getAttribute("data-search") || "";
          const show = cat === activeTab && (!q || hay.indexOf(q) !== -1);
          row.hidden = !show;
          if (show) count += 1;
        });

        const label = activeTab === "spklu" ? "SPKLU" : "battery swap";
        summaryEl.textContent = "Menampilkan " + count + " stasiun " + label;
      }

      tabButtons.forEach(function (btn) {
        btn.addEventListener("click", function () {
          activeTab = btn.getAttribute("data-tab") || "spklu";
          tabButtons.forEach(function (b) {
            const active = b === btn;
            b.classList.toggle("is-active", active);
            b.setAttribute("aria-selected", active ? "true" : "false");
          });
          renderRows();
        });
      });

      searchInput.addEventListener("input", renderRows);
    })();
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
