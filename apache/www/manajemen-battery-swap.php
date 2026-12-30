<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['OPERATOR_PUSAT']);
$csrfMetaToken = csrf_token();
$pageTitle = 'ChargeKita — Manajemen Battery Swap';
$activeNav = 'stasiun';

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-main" id="konten-utama">
    <div class="ws-context-bar">
      <nav class="ws-breadcrumb" aria-label="Breadcrumb">
        <span>Ruang kerja</span>
        <span class="ws-breadcrumb__sep" aria-hidden="true">/</span>
        <strong>Manajemen battery swap</strong>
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
          <span>Operasi &middot; Infrastruktur Penukaran Baterai</span>
        </div>
        <h1 class="ws-title">Manajemen Battery Swap</h1>
        <p class="ws-subtitle">
          Kelola titik lokasi kabinet penukaran baterai, wilayah kecamatan, koordinat GPS, dan status operasional di D.I. Yogyakarta.
        </p>
      </div>

      <div class="ws-head-actions">
        <a class="ws-btn ws-btn--outline" href="manajemen-stasiun.php">
          <span>Lihat Data SPKLU</span>
        </a>
        <a class="ws-btn ws-btn--outline" href="map.php?from=operator">
          <span>Buka Peta 3D</span>
        </a>
        <button type="button" class="ws-btn ws-btn--primary" id="btnAddSwap">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
            <path d="M12 5v14M5 12h14" />
          </svg>
          <span>Tambah Lokasi Swap</span>
        </button>
      </div>
    </section>

    <section class="rl-kpi-strip rl-kpi-strip--3" aria-label="Ringkasan battery swap">
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Total lokasi swap</span>
        <p class="rl-kpi__val" id="kpiSwapTotal">00</p>
        <span class="rl-kpi__note">Titik penukaran baterai</span>
      </article>
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Terpetakan di peta</span>
        <p class="rl-kpi__val rl-kpi__val--lime" id="kpiSwapMapped">00</p>
        <span class="rl-kpi__note">Memiliki koordinat GPS</span>
      </article>
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Menunggu koordinat</span>
        <p class="rl-kpi__val" id="kpiSwapUnmapped">00</p>
        <span class="rl-kpi__note">Koordinat belum tersedia</span>
      </article>
    </section>

    <section class="ij-card" aria-label="Direktori battery swap">
      <div class="ij-card__head">
        <div>
          <p class="ij-card__kicker">D.I. Yogyakarta &middot; Kabinet Loker Baterai</p>
          <h2 class="ij-card__title">Lokasi Battery Swap</h2>
        </div>
      </div>

      <div class="ms-toolbar">
        <div class="ms-tabs" role="tablist" aria-label="Kategori stasiun">
          <a class="ms-tab" href="manajemen-stasiun.php" role="tab" aria-selected="false">
            Data SPKLU
          </a>
          <button type="button" class="ms-tab is-active" role="tab" aria-selected="true">
            Data Battery Swap
          </button>
        </div>

        <label class="ms-search" for="swapSearch">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" />
          </svg>
          <input
            id="swapSearch"
            type="search"
            placeholder="Cari nama, kecamatan, atau kode pos..."
            autocomplete="off"
          />
        </label>
      </div>

      <div class="ij-table-wrap">
        <table class="ij-table">
          <thead>
            <tr>
              <th>KODE</th>
              <th>NAMA LOKASI</th>
              <th>WILAYAH &amp; ALAMAT</th>
              <th>KOORDINAT</th>
              <th>STATUS</th>
              <th>AKSI</th>
            </tr>
          </thead>
          <tbody id="swapTableBody"></tbody>
        </table>
      </div>

      <div class="ms-pagination">
        <span id="swapSummary">Memuat data battery swap...</span>
        <span class="ms-page-badge">1</span>
      </div>
    </section>

    <section class="ms-info-banner" id="swapBanner" aria-label="Status pembaruan">
      <span class="ms-info-banner__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" /><path d="M14 2v6h6" /><path d="M8 13h8" /><path d="M8 17h5" />
        </svg>
      </span>
      <div>
        <p class="ms-info-banner__title" id="swapBannerTitle">Direktori Battery Swap Terpadu</p>
        <p class="ms-info-banner__desc" id="swapBannerDesc">
          Setiap penambahan dan pembaruan lokasi Battery Swap tersinkronisasi otomatis ke tabel stasiun dan Peta 3D.
        </p>
      </div>
    </section>
  </main>

  <!-- SIDE DRAWER: TAMBAH / EDIT LOKASI BATTERY SWAP -->
  <div class="ck-overlay ck-overlay--drawer" id="ckSwapDrawer" hidden>
    <section class="ck-dialog ck-dialog--drawer" role="dialog" aria-modal="true" aria-labelledby="ckSwapDrawerTitle">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span><span id="ckSwapDrawerEyebrow">Infrastruktur Battery Swap</span></span>
          <h2 class="ck-dialog__title" id="ckSwapDrawerTitle">Tambah Lokasi Battery Swap</h2>
          <p class="ck-dialog__sub">Simpan detail lokasi kabinet penukaran baterai, wilayah, dan titik koordinat GPS.</p>
        </div>
        <button type="button" class="ck-dialog__close" data-ck-close="ckSwapDrawer" aria-label="Tutup">&times;</button>
      </header>

      <div class="ck-dialog__body">
        <form id="ckSwapForm" class="ck-form" novalidate>
          <div class="ck-form-alert" hidden></div>
          <input type="hidden" name="mode" value="create" />
          <input type="hidden" name="id" value="" />

          <div class="ck-form-section">
            <div class="ck-form-section__head">
              <h3 class="ck-form-section__title">Identitas &amp; Mitra Lokasi</h3>
            </div>
            <div class="ck-field">
              <label class="ck-field__label" for="swNama">Nama lokasi Battery Swap<span class="ck-req">*</span></label>
              <input class="ck-input" id="swNama" name="nama" type="text" maxlength="150" placeholder="Contoh: Battery Swap Denggung Sleman" data-autofocus required />
              <p class="ck-field__error" hidden></p>
            </div>
            <div class="ck-field">
              <label class="ck-field__label" for="swMitra">Mitra pemilik lokasi<span class="ck-req">*</span></label>
              <select class="ck-select" id="swMitra" name="mitra_id" required></select>
            </div>
          </div>

          <div class="ck-form-section">
            <div class="ck-form-section__head">
              <h3 class="ck-form-section__title">Alamat &amp; Koordinat</h3>
            </div>
            <div class="ck-field">
              <label class="ck-field__label" for="swAlamat">Alamat lengkap<span class="ck-req">*</span></label>
              <textarea class="ck-textarea" id="swAlamat" name="alamat" rows="2" placeholder="Masukkan nama jalan, nomor, dan patokan lokasi..." required></textarea>
              <p class="ck-field__error" hidden></p>
            </div>
            <div class="ck-form-grid">
              <div class="ck-field">
                <label class="ck-field__label" for="swKecamatan">Kecamatan<span class="ck-req">*</span></label>
                <input class="ck-input" id="swKecamatan" name="kecamatan" type="text" maxlength="80" placeholder="Contoh: Depok" required />
                <p class="ck-field__error" hidden></p>
              </div>
              <div class="ck-field">
                <label class="ck-field__label" for="swKabupaten">Kota / Kabupaten<span class="ck-req">*</span></label>
                <select class="ck-select" id="swKabupaten" name="kabupaten" required>
                  <option value="Kabupaten Sleman">Kabupaten Sleman</option>
                  <option value="Kota Yogyakarta">Kota Yogyakarta</option>
                  <option value="Kabupaten Bantul">Kabupaten Bantul</option>
                  <option value="Kabupaten Kulon Progo">Kabupaten Kulon Progo</option>
                  <option value="Kabupaten Gunungkidul">Kabupaten Gunungkidul</option>
                </select>
              </div>
            </div>
            <div class="ck-form-grid">
              <div class="ck-field">
                <div class="ck-field__label-row"><label class="ck-field__label" for="swKodePos">Kode pos</label><span class="ck-opt">Opsional</span></div>
                <input class="ck-input ck-input--mono" id="swKodePos" name="kode_pos" type="text" maxlength="10" placeholder="55281" />
              </div>
              <div class="ck-field">
                <label class="ck-field__label" for="swProvinsi">Provinsi</label>
                <input class="ck-input" id="swProvinsi" name="provinsi" type="text" value="DI Yogyakarta" readonly />
              </div>
            </div>
            <div class="ck-form-grid">
              <div class="ck-field">
                <div class="ck-field__label-row"><label class="ck-field__label" for="swLat">Latitude</label><span class="ck-opt">Opsional / GPS</span></div>
                <input class="ck-input ck-input--mono" id="swLat" name="latitude" type="text" inputmode="decimal" placeholder="-7.768100" />
                <p class="ck-field__error" hidden></p>
              </div>
              <div class="ck-field">
                <div class="ck-field__label-row"><label class="ck-field__label" for="swLng">Longitude</label><span class="ck-opt">Opsional / GPS</span></div>
                <input class="ck-input ck-input--mono" id="swLng" name="longitude" type="text" inputmode="decimal" placeholder="110.409500" />
                <p class="ck-field__error" hidden></p>
              </div>
            </div>
          </div>

          <div class="ck-form-section">
            <div class="ck-form-section__head">
              <h3 class="ck-form-section__title">Status Layanan</h3>
            </div>
            <div class="ck-form-grid">
              <div class="ck-field">
                <label class="ck-field__label" for="swStatus">Status operasional</label>
                <select class="ck-select" id="swStatus" name="status">
                  <option value="aktif">Aktif</option>
                  <option value="maintenance">Maintenance (Perawatan)</option>
                  <option value="nonaktif">Nonaktif (Offline)</option>
                </select>
              </div>
              <div class="ck-field">
                <label class="ck-field__label" for="swKetersediaan">Status ketersediaan</label>
                <select class="ck-select" id="swKetersediaan" name="status_ketersediaan">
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
          <button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-ck-close="ckSwapDrawer">Batal</button>
          <button type="submit" form="ckSwapForm" class="ws-btn ws-btn--primary ws-btn--sm" id="ckSwapSaveBtn">Simpan Lokasi</button>
        </div>
      </footer>
    </section>
  </div>

  <!-- MODAL: DETAIL LOKASI BATTERY SWAP -->
  <div class="ck-overlay" id="ckSwapDetailModal" data-track-dirty="false" hidden>
    <section class="ck-dialog ck-dialog--modal ck-dialog--lg" role="dialog" aria-modal="true" aria-labelledby="ckSwapDetailTitle">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span><span id="ckSwapDetailCode">SWP-01</span></span>
          <h2 class="ck-dialog__title" id="ckSwapDetailTitle">Detail Lokasi Battery Swap</h2>
          <p class="ck-dialog__sub" id="ckSwapDetailSub">—</p>
        </div>
        <button type="button" class="ck-dialog__close" data-ck-close="ckSwapDetailModal" aria-label="Tutup">&times;</button>
      </header>
      <div class="ck-dialog__body" id="ckSwapDetailBody"></div>
      <footer class="ck-dialog__foot" id="ckSwapDetailFoot"></footer>
    </section>
  </div>

  <!-- MODAL: KONFIRMASI HAPUS LOKASI SWAP -->
  <div class="ck-overlay" id="ckSwapDeleteModal" data-track-dirty="false" hidden>
    <section class="ck-dialog ck-dialog--modal ck-dialog--sm" role="dialog" aria-modal="true" aria-labelledby="ckSwapDeleteTitle">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span>Konfirmasi Penghapusan</span>
          <h2 class="ck-dialog__title" id="ckSwapDeleteTitle">Hapus Lokasi Battery Swap?</h2>
        </div>
        <button type="button" class="ck-dialog__close" data-ck-close="ckSwapDeleteModal" aria-label="Tutup">&times;</button>
      </header>
      <div class="ck-dialog__body">
        <p id="ckSwapDeleteDesc" style="font-size:0.875rem;color:var(--text-secondary);line-height:1.55;"></p>
        <div class="ck-form-alert" id="ckSwapDeleteErr" hidden></div>
      </div>
      <footer class="ck-dialog__foot">
        <div class="ck-dialog__foot-end">
          <button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-ck-close="ckSwapDeleteModal">Batal</button>
          <button type="button" class="ws-btn ws-btn--danger ws-btn--sm" id="ckConfirmDeleteSwapBtn">Hapus Lokasi</button>
        </div>
      </footer>
    </section>
  </div>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      var F = window.ChargeKitaForms;
      if (!F) return;
      var esc = F.escapeHtml;

      var searchInput = document.getElementById("swapSearch");
      var tbody = document.getElementById("swapTableBody");
      var summaryEl = document.getElementById("swapSummary");
      var kpiTotal = document.getElementById("kpiSwapTotal");
      var kpiMapped = document.getElementById("kpiSwapMapped");
      var kpiUnmapped = document.getElementById("kpiSwapUnmapped");
      var dbPill = document.getElementById("dbStatusPill");
      var dbText = document.getElementById("dbStatusText");

      var swapForm = document.getElementById("ckSwapForm");
      var deleteBtn = document.getElementById("ckConfirmDeleteSwapBtn");

      var allRows = [];
      var mitraList = [];
      var pendingDeleteRow = null;

      function populateMitra(selectedId) {
        var sel = document.getElementById("swMitra");
        if (!sel) return;
        sel.innerHTML = mitraList
          .map(function (m) {
            var s = Number(m.mitra_id) === Number(selectedId) ? " selected" : "";
            return '<option value="' + esc(m.mitra_id) + '"' + s + ">" + esc(m.nama_mitra) + "</option>";
          })
          .join("");
      }

      function statusClassFor(status) {
        var s = String(status || "").toLowerCase();
        if (s === "maintenance" || s === "perawatan") return "ms-status--maintenance";
        if (s === "nonaktif" || s === "offline") return "ms-status--offline";
        return "ms-status--ready";
      }

      function renderRows() {
        var q = searchInput.value.trim().toLowerCase();
        var filtered = allRows.filter(function (row) {
          if (!q) return true;
          return (
            row.nama.toLowerCase().indexOf(q) !== -1 ||
            row.alamat.toLowerCase().indexOf(q) !== -1 ||
            (row.kecamatan || "").toLowerCase().indexOf(q) !== -1 ||
            (row.kode_pos || "").toLowerCase().indexOf(q) !== -1
          );
        });

        tbody.innerHTML = filtered
          .map(function (row) {
            var code = "SWP-" + String(row.id).padStart(2, "0");
            var hasCoords = row.latitude !== null && row.longitude !== null && !Number.isNaN(Number(row.latitude));
            var coordHtml = hasCoords
              ? '<span class="rl-cell-mono">' + Number(row.latitude).toFixed(4) + ", " + Number(row.longitude).toFixed(4) + "</span>"
              : '<span class="ws-badge ws-badge--charging">Koordinat belum tersedia</span>';

            var opts = ["aktif", "maintenance", "nonaktif"]
              .map(function (val) {
                var selected = val === String(row.status || "aktif").toLowerCase() ? " selected" : "";
                return '<option value="' + val + '"' + selected + ">" + val + "</option>";
              })
              .join("");

            return (
              "<tr>" +
              '<td class="ij-code">' + esc(code) + "</td>" +
              "<td><strong>" + esc(row.nama) + '</strong><span class="rl-cell-sub">' + esc(row.nama_mitra || "Mitra ChargeKita") + "</span></td>" +
              '<td style="max-width:270px;">' + esc(row.alamat) + '<span class="rl-cell-sub">' + esc(row.kecamatan || "—") + (row.kode_pos ? " · " + esc(row.kode_pos) : "") + "</span></td>" +
              "<td>" + coordHtml + "</td>" +
              "<td>" +
              '<select class="ms-status-select ' + statusClassFor(row.status) + '" data-id="' + row.id + '" data-name="' + esc(row.nama) + '" aria-label="Ubah status ' + esc(row.nama) + '">' +
              opts +
              "</select>" +
              "</td>" +
              "<td>" +
              '<div class="ck-row-actions">' +
              '<button type="button" class="ck-action-btn" data-sw-act="detail" data-id="' + row.id + '">Detail</button>' +
              '<button type="button" class="ck-action-btn" data-sw-act="edit" data-id="' + row.id + '">Edit</button>' +
              '<button type="button" class="ck-action-btn ck-action-btn--danger" data-sw-act="delete" data-id="' + row.id + '">Hapus</button>' +
              "</div>" +
              "</td>" +
              "</tr>"
            );
          })
          .join("");

        summaryEl.textContent = "Menampilkan " + filtered.length + " lokasi battery swap";

        tbody.querySelectorAll(".ms-status-select").forEach(function (sel) {
          sel.addEventListener("change", async function () {
            var id = Number(sel.getAttribute("data-id"));
            var name = sel.getAttribute("data-name");
            var nextStatus = sel.value;
            sel.disabled = true;
            try {
              await F.apiRequest("api/battery_swap.php", {
                method: "PATCH",
                body: { id: id, status: nextStatus }
              });
              var match = allRows.find(function (r) { return r.id === id; });
              if (match) match.status = nextStatus;
              sel.className = "ms-status-select " + statusClassFor(nextStatus);
              F.toast("Status Diperbarui", name + " kini berstatus " + nextStatus + ".");
            } catch (err) {
              F.toast("Gagal Memperbarui Status", err.message, "error");
              renderRows();
            } finally {
              sel.disabled = false;
            }
          });
        });
      }

      async function loadBatterySwap() {
        try {
          var json = await F.apiRequest("api/battery_swap.php");
          allRows = Array.isArray(json.data) ? json.data : [];
          mitraList = Array.isArray(json.mitra_list) ? json.mitra_list : [];
          populateMitra(mitraList[0] ? mitraList[0].mitra_id : 1);

          var mapped = allRows.filter(function (r) { return r.latitude !== null && r.longitude !== null; }).length;
          kpiTotal.textContent = String(allRows.length).padStart(2, "0");
          kpiMapped.textContent = String(mapped).padStart(2, "0");
          kpiUnmapped.textContent = String(allRows.length - mapped).padStart(2, "0");

          dbPill.className = "rl-db-pill is-ok";
          dbText.textContent = "MariaDB terhubung";
          renderRows();
        } catch (err) {
          dbPill.className = "rl-db-pill is-off";
          dbText.textContent = "Database offline";
          summaryEl.textContent = err.message;
        }
      }

      function findSwap(id) {
        var num = Number(id);
        return allRows.find(function (r) { return Number(r.id) === num; }) || null;
      }

      function openCreateSwap(triggerEl) {
        swapForm.reset();
        swapForm.elements.mode.value = "create";
        swapForm.elements.id.value = "";
        swapForm.elements.provinsi.value = "DI Yogyakarta";
        swapForm.elements.status.value = "aktif";
        swapForm.elements.status_ketersediaan.value = "TERSEDIA";
        populateMitra(mitraList[0] ? mitraList[0].mitra_id : 1);

        document.getElementById("ckSwapDrawerEyebrow").textContent = "Infrastruktur Battery Swap";
        document.getElementById("ckSwapDrawerTitle").textContent = "Tambah Lokasi Battery Swap";
        document.getElementById("ckSwapSaveBtn").textContent = "Simpan Lokasi";
        F.open("ckSwapDrawer", { trigger: triggerEl });
      }

      function openEditSwap(row, triggerEl) {
        if (!row) return;
        swapForm.reset();
        swapForm.elements.mode.value = "edit";
        swapForm.elements.id.value = String(row.id);
        swapForm.elements.nama.value = row.nama || "";
        populateMitra(row.mitra_id || 1);
        swapForm.elements.alamat.value = row.alamat || "";
        swapForm.elements.kecamatan.value = row.kecamatan || "";
        swapForm.elements.kabupaten.value = row.kabupaten && row.kabupaten.indexOf("Kota") === 0 ? row.kabupaten : "Kabupaten Sleman";
        swapForm.elements.kode_pos.value = row.kode_pos || "";
        swapForm.elements.provinsi.value = row.provinsi || "DI Yogyakarta";
        swapForm.elements.latitude.value = row.latitude !== null ? String(row.latitude) : "";
        swapForm.elements.longitude.value = row.longitude !== null ? String(row.longitude) : "";
        swapForm.elements.status.value = String(row.status || "aktif").toLowerCase();
        swapForm.elements.status_ketersediaan.value = row.status_ketersediaan || "TERSEDIA";

        document.getElementById("ckSwapDrawerEyebrow").textContent = "Pembaruan Lokasi · SWP-" + String(row.id).padStart(2, "0");
        document.getElementById("ckSwapDrawerTitle").textContent = "Edit Lokasi Battery Swap";
        document.getElementById("ckSwapSaveBtn").textContent = "Simpan Perubahan";
        F.open("ckSwapDrawer", { trigger: triggerEl });
      }

      function openDetailSwap(row, triggerEl) {
        if (!row) return;
        var code = "SWP-" + String(row.id).padStart(2, "0");
        document.getElementById("ckSwapDetailCode").textContent = code + " · Battery Swap";
        document.getElementById("ckSwapDetailTitle").textContent = row.nama;
        document.getElementById("ckSwapDetailSub").textContent = row.alamat;

        var coordStr = row.latitude !== null && row.longitude !== null
          ? Number(row.latitude).toFixed(6) + ", " + Number(row.longitude).toFixed(6)
          : "Koordinat belum tersedia";

        document.getElementById("ckSwapDetailBody").innerHTML =
          '<dl class="ck-detail-grid">' +
          '<div class="ck-detail-kv"><dt>Kode Lokasi</dt><dd>' + esc(code) + "</dd></div>" +
          '<div class="ck-detail-kv"><dt>Mitra Pemilik</dt><dd>' + esc(row.nama_mitra || "Mitra ChargeKita") + "</dd></div>" +
          '<div class="ck-detail-kv"><dt>Kecamatan &amp; Wilayah</dt><dd>' + esc(row.kecamatan || "—") + ", " + esc(row.kabupaten || "Sleman") + "</dd></div>" +
          '<div class="ck-detail-kv"><dt>Kode Pos</dt><dd>' + esc(row.kode_pos || "—") + "</dd></div>" +
          '<div class="ck-detail-kv"><dt>Status Operasional</dt><dd>' + esc(String(row.status).toUpperCase()) + "</dd></div>" +
          '<div class="ck-detail-kv"><dt>Status Ketersediaan</dt><dd>' + esc(row.status_ketersediaan || "TERSEDIA") + "</dd></div>" +
          '<div class="ck-detail-kv"><dt>Koordinat GPS</dt><dd class="rl-cell-mono">' + esc(coordStr) + "</dd></div>" +
          '<div class="ck-detail-kv"><dt>Provinsi</dt><dd>' + esc(row.provinsi || "DI Yogyakarta") + "</dd></div>" +
          "</dl>" +
          '<div class="ck-detail-note"><h4>Alamat Lengkap</h4><p>' + esc(row.alamat) + "</p></div>";

        var mapHref = row.latitude !== null && row.longitude !== null && row.stasiun_id
          ? "map.php?from=operator&select=" + encodeURIComponent(row.stasiun_id)
          : "map.php?from=operator";

        document.getElementById("ckSwapDetailFoot").innerHTML =
          '<a class="ws-btn ws-btn--outline ws-btn--sm" href="' + mapHref + '">Buka Peta 3D</a>' +
          '<div class="ck-dialog__foot-end">' +
          '<button type="button" class="ws-btn ws-btn--primary ws-btn--sm" data-sw-detail-edit="' + row.id + '">Edit Lokasi</button>' +
          '<button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-ck-close="ckSwapDetailModal">Tutup</button>' +
          "</div>";

        F.open("ckSwapDetailModal", { trigger: triggerEl, trackDirty: false });
      }

      document.getElementById("btnAddSwap").addEventListener("click", function (e) {
        openCreateSwap(e.currentTarget);
      });

      document.addEventListener("click", function (e) {
        var btn = e.target.closest("[data-sw-act]");
        if (btn) {
          var row = findSwap(btn.getAttribute("data-id"));
          var act = btn.getAttribute("data-sw-act");
          if (act === "detail") openDetailSwap(row, btn);
          else if (act === "edit") openEditSwap(row, btn);
          else if (act === "delete" && row) {
            pendingDeleteRow = row;
            document.getElementById("ckSwapDeleteErr").hidden = true;
            document.getElementById("ckSwapDeleteDesc").textContent =
              "Lokasi " + row.nama + " akan dihapus dari direktori Battery Swap dan tabel stasiun MariaDB.";
            F.open("ckSwapDeleteModal", { trigger: btn, trackDirty: false });
          }
          return;
        }

        var dEdit = e.target.closest("[data-sw-detail-edit]");
        if (dEdit) {
          var row2 = findSwap(dEdit.getAttribute("data-sw-detail-edit"));
          F.close("ckSwapDetailModal", true);
          setTimeout(function () { openEditSwap(row2); }, 180);
        }
      });

      swapForm.addEventListener("submit", async function (ev) {
        ev.preventDefault();
        F.clearFormErrors(swapForm);

        var mode = swapForm.elements.mode.value;
        var nama = swapForm.elements.nama.value.trim();
        var alamat = swapForm.elements.alamat.value.trim();
        var kecamatan = swapForm.elements.kecamatan.value.trim();
        var lat = swapForm.elements.latitude.value.trim();
        var lng = swapForm.elements.longitude.value.trim();

        var bad = false;
        if (nama.length < 3) {
          F.setFieldError(swapForm, "nama", "Nama lokasi wajib diisi minimal 3 karakter.");
          bad = true;
        }
        if (alamat.length < 5) {
          F.setFieldError(swapForm, "alamat", "Alamat lengkap minimal 5 karakter.");
          bad = true;
        }
        if (kecamatan.length < 2) {
          F.setFieldError(swapForm, "kecamatan", "Nama kecamatan wajib diisi.");
          bad = true;
        }
        if (lat !== "" || lng !== "") {
          var fLat = Number(lat);
          var fLng = Number(lng);
          if (lat === "" || Number.isNaN(fLat) || fLat < -90 || fLat > 90) {
            F.setFieldError(swapForm, "latitude", "Latitude harus angka desimal valid (-90..90).");
            bad = true;
          }
          if (lng === "" || Number.isNaN(fLng) || fLng < -180 || fLng > 180) {
            F.setFieldError(swapForm, "longitude", "Longitude harus angka desimal valid (-180..180).");
            bad = true;
          }
        }
        if (bad) return;

        F.setSubmitting(swapForm, true, "Menyimpan...");
        try {
          var res = await F.apiRequest("api/battery_swap.php", {
            method: mode === "edit" ? "PUT" : "POST",
            body: {
              id: swapForm.elements.id.value ? Number(swapForm.elements.id.value) : 0,
              nama: nama,
              mitra_id: Number(swapForm.elements.mitra_id.value),
              alamat: alamat,
              kecamatan: kecamatan,
              kabupaten: swapForm.elements.kabupaten.value,
              kode_pos: swapForm.elements.kode_pos.value.trim(),
              provinsi: swapForm.elements.provinsi.value,
              latitude: lat,
              longitude: lng,
              status: swapForm.elements.status.value,
              status_ketersediaan: swapForm.elements.status_ketersediaan.value
            }
          });
          F.markClean(document.getElementById("ckSwapDrawer"));
          F.close("ckSwapDrawer", true);
          F.toast("Lokasi Battery Swap Tersimpan", res.message || "Perubahan berhasil disimpan.");
          await loadBatterySwap();
        } catch (err) {
          F.applyServerErrors(swapForm, err.errors, err.message);
        } finally {
          F.setSubmitting(swapForm, false);
        }
      });

      deleteBtn.addEventListener("click", async function () {
        if (!pendingDeleteRow) return;
        deleteBtn.disabled = true;
        deleteBtn.textContent = "Menghapus...";
        var errBox = document.getElementById("ckSwapDeleteErr");
        errBox.hidden = true;
        try {
          await F.apiRequest("api/battery_swap.php", {
            method: "DELETE",
            body: { id: pendingDeleteRow.id }
          });
          F.close("ckSwapDeleteModal", true);
          F.toast("Lokasi Dihapus", pendingDeleteRow.nama + " telah dihapus.");
          pendingDeleteRow = null;
          await loadBatterySwap();
        } catch (err) {
          errBox.textContent = err.message;
          errBox.hidden = false;
        } finally {
          deleteBtn.disabled = false;
          deleteBtn.textContent = "Hapus Lokasi";
        }
      });

      searchInput.addEventListener("input", renderRows);
      loadBatterySwap();
    });
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
