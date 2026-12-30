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

      <span class="rl-db-pill is-warn" id="tekDbPill" role="status">
        <span class="rl-db-pill__dot" aria-hidden="true"></span>
        <span id="tekDbText">Memeriksa database</span>
      </span>
    </div>

    <section class="ws-page-head">
      <div>
        <div class="ws-eyebrow">
          <span class="ws-eyebrow__dot" aria-hidden="true"></span>
          <span>Operasi &middot; Pemeliharaan Lapangan</span>
        </div>
        <h1 class="ws-title">Manajemen Stasiun</h1>
        <p class="ws-subtitle">
          Tinjau kondisi aktual unit SPKLU serta Battery Swap di wilayah D.I. Yogyakarta dan perbarui status pemeliharaan lapangan.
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
        <p class="ws-kpi-card__val" id="tekKpiTotal">00</p>
        <span class="ws-kpi-card__note">Seluruh titik layanan D.I. Yogyakarta</span>
      </article>
      <article class="ws-kpi-card">
        <span class="ws-kpi-card__label">Stasiun SPKLU</span>
        <p class="ws-kpi-card__val ws-kpi-card__val--lime" id="tekKpiSpklu">00</p>
        <span class="ws-kpi-card__note">Infrastruktur pengisian daya</span>
      </article>
      <article class="ws-kpi-card">
        <span class="ws-kpi-card__label">Stasiun battery swap</span>
        <p class="ws-kpi-card__val" id="tekKpiSwap">00</p>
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
          <button type="button" class="ws-tab is-active" role="tab" aria-selected="true" data-tab="SPKLU">Data SPKLU</button>
          <button type="button" class="ws-tab" role="tab" aria-selected="false" data-tab="BATTERY_SWAP">Data Battery Swap</button>
        </div>

        <label class="ws-search" for="teknisiSearch">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" />
          </svg>
          <input id="teknisiSearch" type="search" placeholder="Cari kode, nama stasiun, atau kabupaten..." autocomplete="off" />
        </label>
      </div>

      <div class="ws-table-wrap">
        <table class="ws-table">
          <thead>
            <tr>
              <th>KODE</th>
              <th>NAMA STASIUN &amp; WILAYAH</th>
              <th>KOORDINAT</th>
              <th>MITRA LOKASI</th>
              <th>SPESIFIKASI</th>
              <th>STATUS</th>
              <th>TINDAKAN</th>
            </tr>
          </thead>
          <tbody id="teknisiTableBody">
            <tr><td colspan="7" style="padding:22px;color:var(--text-muted);">Memuat data stasiun aktual dari MariaDB...</td></tr>
          </tbody>
        </table>
      </div>

      <div class="ws-card__foot">
        <span id="teknisiSummary">Memuat data stasiun...</span>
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
        <p class="ms-info-banner__desc">Data stasiun di atas diambil langsung dari tabel stasiun MariaDB untuk wilayah D.I. Yogyakarta.</p>
      </div>
    </section>
  </main>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      var F = window.ChargeKitaForms;
      if (!F) return;
      var esc = F.escapeHtml;

      var tabButtons = document.querySelectorAll(".ws-tab");
      var searchInput = document.getElementById("teknisiSearch");
      var tbody = document.getElementById("teknisiTableBody");
      var summaryEl = document.getElementById("teknisiSummary");
      var dbPill = document.getElementById("tekDbPill");
      var dbText = document.getElementById("tekDbText");

      var activeTab = "SPKLU";
      var directory = [];

      function badgeFor(st) {
        var op = String(st.status_operasional || "AKTIF").toUpperCase();
        var av = String(st.status_ketersediaan || "TERSEDIA").toUpperCase();
        if (op === "PERAWATAN" || av === "PERAWATAN") {
          return '<span class="ws-badge ws-badge--maintenance"><span class="ws-badge__dot"></span>Perawatan</span>';
        }
        if (op === "OFFLINE" || op === "NONAKTIF" || av === "OFFLINE") {
          return '<span class="ws-badge ws-badge--offline"><span class="ws-badge__dot"></span>Offline</span>';
        }
        if (av === "DIGUNAKAN") {
          return '<span class="ws-badge ws-badge--charging"><span class="ws-badge__dot"></span>Digunakan</span>';
        }
        return '<span class="ws-badge ws-badge--ready"><span class="ws-badge__dot"></span>Tersedia</span>';
      }

      function renderRows() {
        var q = searchInput.value.trim().toLowerCase();
        var filtered = directory.filter(function (st) {
          if (st.jenis_stasiun !== activeTab) return false;
          if (!q) return true;
          return (st.code + " " + st.nama_stasiun + " " + st.kota + " " + st.nama_mitra).toLowerCase().indexOf(q) !== -1;
        });

        tbody.innerHTML = filtered
          .map(function (st) {
            var hasCoords = st.latitude !== null && st.longitude !== null && !Number.isNaN(Number(st.latitude));
            var coordHtml = hasCoords
              ? '<span class="rl-cell-mono">' + Number(st.latitude).toFixed(4) + ", " + Number(st.longitude).toFixed(4) + "</span>"
              : '<span class="ws-badge ws-badge--charging">Koordinat belum tersedia</span>';
            var statusHref = st.ck_code
              ? "teknisi-status-menu.php?code=" + encodeURIComponent(st.ck_code)
              : "map.php?from=teknisi&select=" + encodeURIComponent(st.stasiun_id);
            var btnLabel = st.ck_code ? "Ubah status" : "Lihat peta";

            return (
              "<tr>" +
              '<td class="ws-code">' + esc(st.code) + "</td>" +
              "<td><strong>" + esc(st.nama_stasiun) + '</strong><span class="rl-cell-sub">' + esc(st.kota) + "</span></td>" +
              "<td>" + coordHtml + "</td>" +
              "<td>" + esc(st.nama_mitra) + "</td>" +
              "<td>" + esc(st.kapasitas) + "</td>" +
              "<td>" + badgeFor(st) + "</td>" +
              '<td><a class="ck-action-btn" href="' + statusHref + '">' + btnLabel + "</a></td>" +
              "</tr>"
            );
          })
          .join("");

        summaryEl.textContent = "Menampilkan " + filtered.length + " stasiun " + (activeTab === "SPKLU" ? "SPKLU" : "Battery Swap");
      }

      F.apiRequest("api/stations.php")
        .then(function (res) {
          directory = Array.isArray(res.directory) ? res.directory : [];
          var spkluN = directory.filter(function (d) { return d.jenis_stasiun === "SPKLU"; }).length;
          var swapN = directory.filter(function (d) { return d.jenis_stasiun === "BATTERY_SWAP"; }).length;
          document.getElementById("tekKpiTotal").textContent = String(directory.length).padStart(2, "0");
          document.getElementById("tekKpiSpklu").textContent = String(spkluN).padStart(2, "0");
          document.getElementById("tekKpiSwap").textContent = String(swapN).padStart(2, "0");
          dbPill.className = "rl-db-pill is-ok";
          dbText.textContent = "MariaDB terhubung";
          renderRows();
        })
        .catch(function () {
          dbPill.className = "rl-db-pill is-off";
          dbText.textContent = "Database offline";
          summaryEl.textContent = "Gagal memuat data stasiun.";
        });

      tabButtons.forEach(function (btn) {
        btn.addEventListener("click", function () {
          activeTab = btn.getAttribute("data-tab") || "SPKLU";
          tabButtons.forEach(function (b) {
            var active = b === btn;
            b.classList.toggle("is-active", active);
            b.setAttribute("aria-selected", active ? "true" : "false");
          });
          renderRows();
        });
      });

      searchInput.addEventListener("input", renderRows);
    });
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
