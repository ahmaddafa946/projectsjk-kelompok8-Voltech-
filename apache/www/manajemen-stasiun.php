<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['OPERATOR_PUSAT']);
$csrfMetaToken = csrf_token();
$pageTitle = 'ChargeKita — Manajemen Stasiun';
$activeNav = 'stasiun';

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-main" id="konten-utama">
    <div class="ws-context-bar">
      <nav class="ws-breadcrumb" aria-label="Breadcrumb">
        <span>Ruang kerja</span>
        <span class="ws-breadcrumb__sep" aria-hidden="true">/</span>
        <strong>Manajemen stasiun</strong>
      </nav>

      <span class="rl-db-pill is-warn" id="dbStatusPill" role="status">
        <span class="rl-db-pill__dot" aria-hidden="true"></span>
        <span id="dbStatusText">Memeriksa database</span>
      </span>
    </div>

    <section class="ws-page-head">
      <div>
        <div class="ws-eyebrow">
          <span class="ws-eyebrow__dot" aria-hidden="true"></span>
          <span>Operasi &middot; Aset Jaringan</span>
        </div>
        <h1 class="ws-title">Manajemen Stasiun</h1>
        <p class="ws-subtitle">
          Kelola data master SPKLU, titik Battery Swap, mitra pemilik lokasi, dan status ketersediaan unit di wilayah D.I. Yogyakarta.
        </p>
      </div>

      <div class="ws-head-actions">
        <a class="ws-btn ws-btn--outline" href="manajemen-battery-swap.php">
          <span>Fokus Battery Swap</span>
        </a>
        <button type="button" class="ws-btn ws-btn--outline" id="btnAddMitra">
          <span>+ Mitra Lokasi</span>
        </button>
        <button type="button" class="ws-btn ws-btn--primary" id="btnOpenAddStation">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
            <path d="M12 5v14M5 12h14" />
          </svg>
          <span>Tambah stasiun</span>
        </button>
      </div>
    </section>

    <section class="rl-kpi-strip rl-kpi-strip--3" aria-label="Ringkasan stasiun">
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Stasiun terdaftar</span>
        <p class="rl-kpi__val" id="kpiTotal">00</p>
        <span class="rl-kpi__note">Seluruh titik layanan MariaDB</span>
      </article>
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Stasiun SPKLU</span>
        <p class="rl-kpi__val rl-kpi__val--lime" id="kpiSpklu">00</p>
        <span class="rl-kpi__note">Infrastruktur pengisian daya</span>
      </article>
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Stasiun battery swap</span>
        <p class="rl-kpi__val" id="kpiSwap">00</p>
        <span class="rl-kpi__note">Infrastruktur penukaran baterai</span>
      </article>
    </section>

    <section class="ij-card" aria-label="Direktori stasiun">
      <div class="ij-card__head">
        <div>
          <p class="ij-card__kicker">Master data layanan</p>
          <h2 class="ij-card__title">Direktori stasiun &amp; fasilitas</h2>
        </div>
      </div>

      <div class="ms-toolbar">
        <div class="ms-tabs" role="tablist" aria-label="Kategori stasiun">
          <button type="button" class="ms-tab is-active" role="tab" aria-selected="true" data-tab="SPKLU">
            Data SPKLU
          </button>
          <button type="button" class="ms-tab" role="tab" aria-selected="false" data-tab="BATTERY_SWAP">
            Data Battery Swap
          </button>
        </div>

        <label class="ms-search" for="stationTableSearch">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" />
          </svg>
          <input
            id="stationTableSearch"
            type="search"
            placeholder="Cari kode, nama stasiun, kota, atau mitra..."
            autocomplete="off"
          />
        </label>
      </div>

      <div class="ij-table-wrap">
        <table class="ij-table">
          <thead>
            <tr>
              <th>KODE</th>
              <th>NAMA STASIUN &amp; WILAYAH</th>
              <th>KOORDINAT</th>
              <th>MITRA PEMILIK</th>
              <th>SPESIFIKASI</th>
              <th>STATUS</th>
              <th>AKSI</th>
            </tr>
          </thead>
          <tbody id="stationTableBody"></tbody>
        </table>
      </div>

      <div class="ms-pagination">
        <span id="tableSummary">Memuat data stasiun...</span>
        <span class="ms-page-badge">1</span>
      </div>
    </section>

    <section class="ms-info-banner" id="statusBanner" aria-label="Pembaruan status unit">
      <span class="ms-info-banner__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" /><path d="M14 2v6h6" /><path d="M8 13h8" /><path d="M8 17h5" />
        </svg>
      </span>
      <div>
        <p class="ms-info-banner__title" id="bannerTitle">Manajemen aset terintegrasi</p>
        <p class="ms-info-banner__desc" id="bannerDesc">
          Gunakan tombol Detail, Edit, Status, atau Hapus pada baris stasiun untuk mengelola data langsung ke MariaDB.
        </p>
      </div>
    </section>
  </main>

  <!-- SIDE DRAWER: TAMBAH / EDIT STASIUN (9 FIELD STANDAR) -->
  <div class="ck-overlay ck-overlay--drawer" id="ckStationDrawer" hidden>
    <section class="ck-dialog ck-dialog--drawer" role="dialog" aria-modal="true" aria-labelledby="ckStationDrawerTitle">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span><span id="ckStationDrawerEyebrow">Master Data Fasilitas</span></span>
          <h2 class="ck-dialog__title" id="ckStationDrawerTitle">Tambah Stasiun Baru</h2>
          <p class="ck-dialog__sub">Lengkapi identitas fasilitas, koordinat GPS, status layanan, dan mitra pemilik.</p>
        </div>
        <button type="button" class="ck-dialog__close" data-ck-close="ckStationDrawer" aria-label="Tutup formulir stasiun">&times;</button>
      </header>

      <div class="ck-dialog__body">
        <form id="ckStationForm" class="ck-form" novalidate>
          <div class="ck-form-alert" hidden></div>
          <input type="hidden" name="mode" value="create" />
          <input type="hidden" name="stasiun_id" value="" />
          <input type="hidden" name="code" value="" />

          <div class="ck-form-section">
            <div class="ck-form-section__head">
              <h3 class="ck-form-section__title">Identitas &amp; Kategori Fasilitas</h3>
            </div>

            <div class="ck-field">
              <label class="ck-field__label" for="stFormNama">Nama stasiun<span class="ck-req">*</span></label>
              <input class="ck-input" id="stFormNama" name="nama_stasiun" type="text" maxlength="120" placeholder="Contoh: SPKLU Stasiun Lempuyangan" data-autofocus required />
              <p class="ck-field__error" hidden></p>
            </div>

            <div class="ck-form-grid">
              <div class="ck-field">
                <label class="ck-field__label" for="stFormJenis">Jenis fasilitas<span class="ck-req">*</span></label>
                <select class="ck-select" id="stFormJenis" name="jenis_stasiun" required>
                  <option value="SPKLU">SPKLU (Pengisian Daya)</option>
                  <option value="BATTERY_SWAP">Battery Swap (Tukar Baterai)</option>
                </select>
              </div>

              <div class="ck-field">
                <label class="ck-field__label" for="stFormMitra">Mitra pemilik<span class="ck-req">*</span></label>
                <select class="ck-select" id="stFormMitra" name="mitra_id" required></select>
                <p class="ck-field__error" hidden></p>
              </div>
            </div>

            <div class="ck-field">
              <div class="ck-field__label-row">
                <label class="ck-field__label" for="stFormKapasitas">Spesifikasi konektor / kapasitas</label>
                <span class="ck-opt">Opsional</span>
              </div>
              <input class="ck-input" id="stFormKapasitas" name="kapasitas" type="text" maxlength="60" placeholder="Contoh: CCS2 &amp; Type 2 (50 kW) atau 12 slot baterai" />
            </div>
          </div>

          <div class="ck-form-section">
            <div class="ck-form-section__head">
              <h3 class="ck-form-section__title">Lokasi &amp; Koordinat Geografis</h3>
            </div>

            <div class="ck-field">
              <label class="ck-field__label" for="stFormKota">Kota atau wilayah<span class="ck-req">*</span></label>
              <select class="ck-select" id="stFormKota" name="kota" required>
                <option value="Kota Yogyakarta">Kota Yogyakarta</option>
                <option value="Kabupaten Sleman">Kabupaten Sleman</option>
                <option value="Kabupaten Bantul">Kabupaten Bantul</option>
                <option value="Kabupaten Kulon Progo">Kabupaten Kulon Progo</option>
                <option value="Kabupaten Gunungkidul">Kabupaten Gunungkidul</option>
              </select>
            </div>

            <div class="ck-field">
              <label class="ck-field__label" for="stFormAlamat">Alamat lengkap<span class="ck-req">*</span></label>
              <textarea class="ck-textarea" id="stFormAlamat" name="alamat" rows="2" placeholder="Masukkan nama jalan, nomor, kelurahan, dan kecamatan..." required></textarea>
              <p class="ck-field__error" hidden></p>
            </div>

            <div class="ck-form-grid">
              <div class="ck-field">
                <label class="ck-field__label" for="stFormLat">Latitude<span class="ck-req">*</span></label>
                <input class="ck-input ck-input--mono" id="stFormLat" name="latitude" type="text" inputmode="decimal" placeholder="-7.790300" required />
                <p class="ck-field__error" hidden></p>
              </div>

              <div class="ck-field">
                <label class="ck-field__label" for="stFormLng">Longitude<span class="ck-req">*</span></label>
                <input class="ck-input ck-input--mono" id="stFormLng" name="longitude" type="text" inputmode="decimal" placeholder="110.375600" required />
                <p class="ck-field__error" hidden></p>
              </div>
            </div>
            <p class="ck-field__hint">Rentang koordinat D.I. Yogyakarta umumnya berada di sekitar Latitude -7.5 s/d -8.2 dan Longitude 110.0 s/d 110.9.</p>
          </div>

          <div class="ck-form-section">
            <div class="ck-form-section__head">
              <h3 class="ck-form-section__title">Kondisi Operasional</h3>
            </div>

            <div class="ck-form-grid">
              <div class="ck-field">
                <label class="ck-field__label" for="stFormOp">Status operasional<span class="ck-req">*</span></label>
                <select class="ck-select" id="stFormOp" name="status_operasional" required>
                  <option value="AKTIF">AKTIF</option>
                  <option value="PERAWATAN">PERAWATAN</option>
                  <option value="OFFLINE">OFFLINE</option>
                </select>
              </div>

              <div class="ck-field">
                <label class="ck-field__label" for="stFormAv">Status ketersediaan<span class="ck-req">*</span></label>
                <select class="ck-select" id="stFormAv" name="status_ketersediaan" required>
                  <option value="TERSEDIA">TERSEDIA</option>
                  <option value="DIGUNAKAN">DIGUNAKAN</option>
                  <option value="PERAWATAN">PERAWATAN</option>
                  <option value="OFFLINE">OFFLINE</option>
                </select>
              </div>
            </div>
          </div>
        </form>
      </div>

      <footer class="ck-dialog__foot">
        <div class="ck-dialog__foot-end">
          <button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-ck-close="ckStationDrawer">Batal</button>
          <button type="submit" form="ckStationForm" class="ws-btn ws-btn--primary ws-btn--sm" id="ckStationSaveBtn">Simpan Stasiun</button>
        </div>
      </footer>
    </section>
  </div>

  <!-- MODAL: UBAH STATUS CEPAT STASIUN -->
  <div class="ck-overlay" id="ckStationStatusModal" hidden>
    <section class="ck-dialog ck-dialog--modal ck-dialog--sm" role="dialog" aria-modal="true" aria-labelledby="ckStationStatusTitle">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span>Kontrol Operasional</span>
          <h2 class="ck-dialog__title" id="ckStationStatusTitle">Ubah Status Stasiun</h2>
          <p class="ck-dialog__sub" id="ckStationStatusSub">—</p>
        </div>
        <button type="button" class="ck-dialog__close" data-ck-close="ckStationStatusModal" aria-label="Tutup">&times;</button>
      </header>
      <div class="ck-dialog__body">
        <form id="ckStationStatusForm" class="ck-form" novalidate>
          <div class="ck-form-alert" hidden></div>
          <input type="hidden" name="stasiun_id" value="" />
          <input type="hidden" name="code" value="" />
          <div class="ck-field">
            <label class="ck-field__label" for="stModalOp">Status operasional</label>
            <select class="ck-select" id="stModalOp" name="status_operasional" data-autofocus>
              <option value="AKTIF">AKTIF</option>
              <option value="PERAWATAN">PERAWATAN</option>
              <option value="OFFLINE">OFFLINE</option>
            </select>
          </div>
          <div class="ck-field">
            <label class="ck-field__label" for="stModalAv">Status ketersediaan</label>
            <select class="ck-select" id="stModalAv" name="status_ketersediaan">
              <option value="TERSEDIA">TERSEDIA</option>
              <option value="DIGUNAKAN">DIGUNAKAN</option>
              <option value="PERAWATAN">PERAWATAN</option>
              <option value="OFFLINE">OFFLINE</option>
            </select>
          </div>
        </form>
      </div>
      <footer class="ck-dialog__foot">
        <div class="ck-dialog__foot-end">
          <button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-ck-close="ckStationStatusModal">Batal</button>
          <button type="submit" form="ckStationStatusForm" class="ws-btn ws-btn--primary ws-btn--sm">Perbarui Status</button>
        </div>
      </footer>
    </section>
  </div>

  <!-- MODAL: KONFIRMASI HAPUS STASIUN -->
  <div class="ck-overlay" id="ckStationDeleteModal" data-track-dirty="false" hidden>
    <section class="ck-dialog ck-dialog--modal ck-dialog--sm" role="dialog" aria-modal="true" aria-labelledby="ckStationDeleteTitle">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span>Konfirmasi Penghapusan</span>
          <h2 class="ck-dialog__title" id="ckStationDeleteTitle">Hapus Stasiun?</h2>
        </div>
        <button type="button" class="ck-dialog__close" data-ck-close="ckStationDeleteModal" aria-label="Tutup">&times;</button>
      </header>
      <div class="ck-dialog__body">
        <p id="ckStationDeleteDesc" style="font-size:0.875rem;color:var(--text-secondary);line-height:1.55;"></p>
        <div class="ck-form-alert" id="ckStationDeleteErr" hidden></div>
      </div>
      <footer class="ck-dialog__foot">
        <div class="ck-dialog__foot-end">
          <button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-ck-close="ckStationDeleteModal">Batal</button>
          <button type="button" class="ws-btn ws-btn--danger ws-btn--sm" id="ckConfirmDeleteStationBtn">Hapus Stasiun</button>
        </div>
      </footer>
    </section>
  </div>

  <!-- MODAL: DETAIL STASIUN TERSTRUKTUR -->
  <div class="ck-overlay" id="ckStationDetailModal" data-track-dirty="false" hidden>
    <section class="ck-dialog ck-dialog--modal ck-dialog--lg" role="dialog" aria-modal="true" aria-labelledby="ckStDetailTitle">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span><span id="ckStDetailEyebrow">SPK-01</span></span>
          <h2 class="ck-dialog__title" id="ckStDetailTitle">Detail Stasiun</h2>
          <p class="ck-dialog__sub" id="ckStDetailSub">—</p>
        </div>
        <button type="button" class="ck-dialog__close" data-ck-close="ckStationDetailModal" aria-label="Tutup">&times;</button>
      </header>
      <div class="ck-dialog__body" id="ckStDetailBody"></div>
      <footer class="ck-dialog__foot" id="ckStDetailFoot"></footer>
    </section>
  </div>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      var F = window.ChargeKitaForms;
      if (!F) return;
      var esc = F.escapeHtml;

      var tabButtons = document.querySelectorAll(".ms-tab");
      var searchInput = document.getElementById("stationTableSearch");
      var tbody = document.getElementById("stationTableBody");
      var summaryEl = document.getElementById("tableSummary");
      var kpiTotal = document.getElementById("kpiTotal");
      var kpiSpklu = document.getElementById("kpiSpklu");
      var kpiSwap = document.getElementById("kpiSwap");
      var dbPill = document.getElementById("dbStatusPill");
      var dbText = document.getElementById("dbStatusText");

      var stationForm = document.getElementById("ckStationForm");
      var statusForm = document.getElementById("ckStationStatusForm");
      var deleteBtn = document.getElementById("ckConfirmDeleteStationBtn");

      var activeCategory = "SPKLU";
      var directory = [];
      var mitraList = [];
      var pendingDeleteTarget = null;

      function populateMitraOptions(selectedId) {
        var sel = document.getElementById("stFormMitra");
        if (!sel) return;
        sel.innerHTML = mitraList
          .map(function (m) {
            var selected = Number(m.mitra_id) === Number(selectedId) ? " selected" : "";
            return '<option value="' + esc(m.mitra_id) + '"' + selected + ">" + esc(m.nama_mitra) + "</option>";
          })
          .join("");
      }

      function badgeForStation(st) {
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

      function renderTable() {
        var q = searchInput.value.trim().toLowerCase();
        var filtered = directory.filter(function (st) {
          if (st.jenis_stasiun !== activeCategory) return false;
          if (!q) return true;
          var hay = (st.code + " " + st.nama_stasiun + " " + st.kota + " " + st.nama_mitra + " " + st.alamat).toLowerCase();
          return hay.indexOf(q) !== -1;
        });

        if (filtered.length === 0) {
          tbody.innerHTML =
            '<tr><td colspan="7"><div class="ws-empty"><p class="ws-empty__title">Tidak ada stasiun yang cocok</p><p class="ws-empty__desc">Gunakan kata kunci lain atau tambahkan stasiun baru.</p></div></td></tr>';
        } else {
          tbody.innerHTML = filtered
            .map(function (st) {
              var hasCoords = st.latitude !== null && st.longitude !== null && !Number.isNaN(Number(st.latitude));
              var coordHtml = hasCoords
                ? '<span class="rl-cell-mono">' + Number(st.latitude).toFixed(4) + ", " + Number(st.longitude).toFixed(4) + "</span>"
                : '<span class="ws-badge ws-badge--charging">Koordinat belum tersedia</span>';

              return (
                '<tr data-stasiun-id="' + st.stasiun_id + '">' +
                '<td class="ij-code">' + esc(st.code) + "</td>" +
                "<td><strong>" + esc(st.nama_stasiun) + '</strong><span class="rl-cell-sub">' + esc(st.kota) + "</span></td>" +
                "<td>" + coordHtml + "</td>" +
                "<td>" + esc(st.nama_mitra) + "</td>" +
                "<td>" + esc(st.kapasitas) + "</td>" +
                "<td>" + badgeForStation(st) + "</td>" +
                "<td>" +
                '<div class="ck-row-actions">' +
                '<button type="button" class="ck-action-btn" data-st-act="detail" data-id="' + st.stasiun_id + '">Detail</button>' +
                '<button type="button" class="ck-action-btn" data-st-act="edit" data-id="' + st.stasiun_id + '">Edit</button>' +
                '<button type="button" class="ck-action-btn" data-st-act="status" data-id="' + st.stasiun_id + '">Status</button>' +
                '<button type="button" class="ck-action-btn ck-action-btn--danger" data-st-act="delete" data-id="' + st.stasiun_id + '">Hapus</button>' +
                "</div>" +
                "</td>" +
                "</tr>"
              );
            })
            .join("");
        }

        summaryEl.textContent =
          "Menampilkan " + filtered.length + " fasilitas " + (activeCategory === "SPKLU" ? "SPKLU" : "Battery Swap");
      }

      async function loadDirectory() {
        try {
          var res = await F.apiRequest("api/stations.php");
          directory = Array.isArray(res.directory) ? res.directory : [];
          mitraList = Array.isArray(res.mitra_list) ? res.mitra_list : [];

          var spkluCount = directory.filter(function (d) { return d.jenis_stasiun === "SPKLU"; }).length;
          var swapCount = directory.filter(function (d) { return d.jenis_stasiun === "BATTERY_SWAP"; }).length;

          kpiTotal.textContent = String(directory.length).padStart(2, "0");
          kpiSpklu.textContent = String(spkluCount).padStart(2, "0");
          kpiSwap.textContent = String(swapCount).padStart(2, "0");

          dbPill.className = "rl-db-pill is-ok";
          dbText.textContent = "MariaDB terhubung";
          populateMitraOptions(mitraList[0] ? mitraList[0].mitra_id : 1);
          renderTable();
        } catch (err) {
          dbPill.className = "rl-db-pill is-off";
          dbText.textContent = "Database offline";
          summaryEl.textContent = err.message;
        }
      }

      function findStation(stasiunId) {
        var num = Number(stasiunId);
        return directory.find(function (d) { return Number(d.stasiun_id) === num; }) || null;
      }

      function openAddDrawer(triggerEl) {
        stationForm.reset();
        stationForm.elements.mode.value = "create";
        stationForm.elements.stasiun_id.value = "";
        stationForm.elements.code.value = "";
        stationForm.elements.jenis_stasiun.value = activeCategory;
        stationForm.elements.status_operasional.value = "AKTIF";
        stationForm.elements.status_ketersediaan.value = "TERSEDIA";
        populateMitraOptions(mitraList[0] ? mitraList[0].mitra_id : 1);

        document.getElementById("ckStationDrawerEyebrow").textContent = "Master Data Fasilitas";
        document.getElementById("ckStationDrawerTitle").textContent = "Tambah Stasiun Baru";
        document.getElementById("ckStationSaveBtn").textContent = "Simpan Stasiun";
        F.open("ckStationDrawer", { trigger: triggerEl });
      }

      function openEditDrawer(st, triggerEl) {
        if (!st) return;
        stationForm.reset();
        stationForm.elements.mode.value = "edit";
        stationForm.elements.stasiun_id.value = String(st.stasiun_id);
        stationForm.elements.code.value = st.ck_code || "";
        stationForm.elements.nama_stasiun.value = st.nama_stasiun || "";
        stationForm.elements.jenis_stasiun.value = st.jenis_stasiun || "SPKLU";
        populateMitraOptions(st.mitra_id);
        stationForm.elements.kapasitas.value = st.kapasitas || "";
        stationForm.elements.kota.value = st.kota || "Kota Yogyakarta";
        stationForm.elements.alamat.value = st.alamat || "";
        stationForm.elements.latitude.value = st.latitude !== null ? String(st.latitude) : "";
        stationForm.elements.longitude.value = st.longitude !== null ? String(st.longitude) : "";
        stationForm.elements.status_operasional.value = st.status_operasional || "AKTIF";
        stationForm.elements.status_ketersediaan.value = st.status_ketersediaan || "TERSEDIA";

        document.getElementById("ckStationDrawerEyebrow").textContent = "Pembaruan Unit · " + st.code;
        document.getElementById("ckStationDrawerTitle").textContent = "Edit Data Stasiun";
        document.getElementById("ckStationSaveBtn").textContent = "Simpan Perubahan";
        F.open("ckStationDrawer", { trigger: triggerEl });
      }

      function openStatusModal(st, triggerEl) {
        if (!st) return;
        statusForm.reset();
        statusForm.elements.stasiun_id.value = String(st.stasiun_id);
        statusForm.elements.code.value = st.ck_code || "";
        statusForm.elements.status_operasional.value = st.status_operasional || "AKTIF";
        statusForm.elements.status_ketersediaan.value = st.status_ketersediaan || "TERSEDIA";
        document.getElementById("ckStationStatusSub").textContent = st.code + " · " + st.nama_stasiun;
        F.open("ckStationStatusModal", { trigger: triggerEl });
      }

      function openDeleteModal(st, triggerEl) {
        if (!st) return;
        pendingDeleteTarget = st;
        document.getElementById("ckStationDeleteErr").hidden = true;
        document.getElementById("ckStationDeleteDesc").textContent =
          "Fasilitas " + st.code + " (" + st.nama_stasiun + ") akan dihapus dari direktori aktif MariaDB. Tindakan ini dicatat ke riwayat aktivitas.";
        F.open("ckStationDeleteModal", { trigger: triggerEl, trackDirty: false });
      }

      function openDetailModal(st, triggerEl) {
        if (!st) return;
        document.getElementById("ckStDetailEyebrow").textContent = st.code + " · " + (st.jenis_stasiun === "BATTERY_SWAP" ? "Battery Swap" : "SPKLU");
        document.getElementById("ckStDetailTitle").textContent = st.nama_stasiun;
        document.getElementById("ckStDetailSub").textContent = st.alamat + ", " + st.kota;

        var coordStr = st.latitude !== null && st.longitude !== null
          ? Number(st.latitude).toFixed(6) + ", " + Number(st.longitude).toFixed(6)
          : "Koordinat belum tersedia";

        document.getElementById("ckStDetailBody").innerHTML =
          '<dl class="ck-detail-grid">' +
          '<div class="ck-detail-kv"><dt>Kode &amp; ID Database</dt><dd>' + esc(st.code) + " (#" + esc(st.stasiun_id) + ")</dd></div>" +
          '<div class="ck-detail-kv"><dt>Kondisi Layanan</dt><dd>' + badgeForStation(st) + "</dd></div>" +
          '<div class="ck-detail-kv"><dt>Status Operasional</dt><dd>' + esc(st.status_operasional) + "</dd></div>" +
          '<div class="ck-detail-kv"><dt>Status Ketersediaan</dt><dd>' + esc(st.status_ketersediaan) + "</dd></div>" +
          '<div class="ck-detail-kv"><dt>Mitra Pemilik</dt><dd>' + esc(st.nama_mitra) + "</dd></div>" +
          '<div class="ck-detail-kv"><dt>Spesifikasi</dt><dd>' + esc(st.kapasitas) + "</dd></div>" +
          '<div class="ck-detail-kv"><dt>Koordinat GPS</dt><dd class="rl-cell-mono">' + esc(coordStr) + "</dd></div>" +
          '<div class="ck-detail-kv"><dt>Pembaruan Terakhir</dt><dd>' + esc(st.waktu_update_wib || "Tersinkronisasi") + "</dd></div>" +
          "</dl>" +
          '<div class="ck-detail-note"><h4>Alamat Lengkap</h4><p>' + esc(st.alamat) + ", " + esc(st.kota) + "</p></div>";

        var mapHref = st.latitude !== null && st.longitude !== null
          ? "map.php?from=operator&select=" + encodeURIComponent(st.stasiun_id)
          : "map.php?from=operator";

        document.getElementById("ckStDetailFoot").innerHTML =
          '<a class="ws-btn ws-btn--outline ws-btn--sm" href="' + mapHref + '">Buka Peta 3D</a>' +
          '<div class="ck-dialog__foot-end">' +
          '<button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-st-detail-next="status" data-id="' + st.stasiun_id + '">Ubah Status</button>' +
          '<button type="button" class="ws-btn ws-btn--primary ws-btn--sm" data-st-detail-next="edit" data-id="' + st.stasiun_id + '">Edit Stasiun</button>' +
          '<button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-ck-close="ckStationDetailModal">Tutup</button>' +
          "</div>";

        F.open("ckStationDetailModal", { trigger: triggerEl, trackDirty: false });
      }

      document.getElementById("btnOpenAddStation").addEventListener("click", function (e) {
        openAddDrawer(e.currentTarget);
      });

      document.getElementById("btnAddMitra").addEventListener("click", function (e) {
        F.openMitraModal("create", null, function () {
          loadDirectory();
        }, e.currentTarget);
      });

      document.addEventListener("click", function (e) {
        var actBtn = e.target.closest("[data-st-act]");
        if (actBtn) {
          var st = findStation(actBtn.getAttribute("data-id"));
          var act = actBtn.getAttribute("data-st-act");
          if (act === "detail") openDetailModal(st, actBtn);
          else if (act === "edit") openEditDrawer(st, actBtn);
          else if (act === "status") openStatusModal(st, actBtn);
          else if (act === "delete") openDeleteModal(st, actBtn);
          return;
        }

        var dNext = e.target.closest("[data-st-detail-next]");
        if (dNext) {
          var st2 = findStation(dNext.getAttribute("data-id"));
          var mode = dNext.getAttribute("data-st-detail-next");
          F.close("ckStationDetailModal", true);
          setTimeout(function () {
            if (mode === "edit") openEditDrawer(st2);
            else if (mode === "status") openStatusModal(st2);
          }, 180);
        }
      });

      stationForm.addEventListener("submit", async function (ev) {
        ev.preventDefault();
        F.clearFormErrors(stationForm);

        var mode = stationForm.elements.mode.value;
        var nama = stationForm.elements.nama_stasiun.value.trim();
        var alamat = stationForm.elements.alamat.value.trim();
        var lat = stationForm.elements.latitude.value.trim();
        var lng = stationForm.elements.longitude.value.trim();

        var bad = false;
        if (nama.length < 3) {
          F.setFieldError(stationForm, "nama_stasiun", "Nama stasiun minimal 3 karakter.");
          bad = true;
        }
        if (alamat.length < 4) {
          F.setFieldError(stationForm, "alamat", "Alamat lengkap wajib diisi.");
          bad = true;
        }
        if (mode === "create" || lat !== "" || lng !== "") {
          var fLat = Number(lat);
          var fLng = Number(lng);
          if (lat === "" || Number.isNaN(fLat) || fLat < -90 || fLat > 90) {
            F.setFieldError(stationForm, "latitude", "Latitude harus angka desimal valid (-90 s/d 90).");
            bad = true;
          }
          if (lng === "" || Number.isNaN(fLng) || fLng < -180 || fLng > 180) {
            F.setFieldError(stationForm, "longitude", "Longitude harus angka desimal valid (-180 s/d 180).");
            bad = true;
          }
        }
        if (bad) return;

        var payload = {
          stasiun_id: stationForm.elements.stasiun_id.value ? Number(stationForm.elements.stasiun_id.value) : 0,
          code: stationForm.elements.code.value,
          nama_stasiun: nama,
          jenis_stasiun: stationForm.elements.jenis_stasiun.value,
          mitra_id: Number(stationForm.elements.mitra_id.value),
          kapasitas: stationForm.elements.kapasitas.value.trim(),
          kota: stationForm.elements.kota.value,
          alamat: alamat,
          latitude: lat,
          longitude: lng,
          status_operasional: stationForm.elements.status_operasional.value,
          status_ketersediaan: stationForm.elements.status_ketersediaan.value
        };

        F.setSubmitting(stationForm, true, "Menyimpan...");
        try {
          var res = await F.apiRequest("api/stations.php", {
            method: mode === "edit" ? "PUT" : "POST",
            body: payload
          });
          F.markClean(document.getElementById("ckStationDrawer"));
          F.close("ckStationDrawer", true);
          F.toast("Stasiun Tersimpan", res.message || "Data stasiun berhasil disimpan.");
          await loadDirectory();
        } catch (err) {
          F.applyServerErrors(stationForm, err.errors, err.message);
        } finally {
          F.setSubmitting(stationForm, false);
        }
      });

      statusForm.addEventListener("submit", async function (ev) {
        ev.preventDefault();
        F.clearFormErrors(statusForm);
        F.setSubmitting(statusForm, true, "Memperbarui...");
        try {
          await F.apiRequest("api/stations.php", {
            method: "PATCH",
            body: {
              stasiun_id: Number(statusForm.elements.stasiun_id.value),
              code: statusForm.elements.code.value,
              status_operasional: statusForm.elements.status_operasional.value,
              status_ketersediaan: statusForm.elements.status_ketersediaan.value
            }
          });
          F.markClean(document.getElementById("ckStationStatusModal"));
          F.close("ckStationStatusModal", true);
          F.toast("Status Diperbarui", "Kondisi operasional unit berhasil disimpan.");
          await loadDirectory();
        } catch (err) {
          F.applyServerErrors(statusForm, err.errors, err.message);
        } finally {
          F.setSubmitting(statusForm, false);
        }
      });

      deleteBtn.addEventListener("click", async function () {
        if (!pendingDeleteTarget) return;
        deleteBtn.disabled = true;
        deleteBtn.textContent = "Menghapus...";
        var errBox = document.getElementById("ckStationDeleteErr");
        errBox.hidden = true;
        try {
          await F.apiRequest("api/stations.php", {
            method: "DELETE",
            body: {
              stasiun_id: pendingDeleteTarget.stasiun_id,
              code: pendingDeleteTarget.ck_code || ""
            }
          });
          F.close("ckStationDeleteModal", true);
          F.toast("Stasiun Dihapus", pendingDeleteTarget.nama_stasiun + " telah dihapus dari direktori.");
          pendingDeleteTarget = null;
          await loadDirectory();
        } catch (err) {
          errBox.textContent = err.message;
          errBox.hidden = false;
        } finally {
          deleteBtn.disabled = false;
          deleteBtn.textContent = "Hapus Stasiun";
        }
      });

      tabButtons.forEach(function (btn) {
        btn.addEventListener("click", function () {
          activeCategory = btn.getAttribute("data-tab") || "SPKLU";
          tabButtons.forEach(function (b) {
            var active = b === btn;
            b.classList.toggle("is-active", active);
            b.setAttribute("aria-selected", active ? "true" : "false");
          });
          renderTable();
        });
      });

      searchInput.addEventListener("input", renderTable);
      loadDirectory();
    });
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
