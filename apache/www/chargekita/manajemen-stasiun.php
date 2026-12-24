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
          Kelola stasiun pengisian dan penukaran baterai di wilayah D.I. Yogyakarta.
        </p>
      </div>

      <div class="ws-head-actions">
        <a class="ws-btn ws-btn--outline" href="manajemen-battery-swap.php">
          <span>Fokus Battery Swap</span>
        </a>
        <a class="ws-btn ws-btn--primary" href="tambah-stasiun.php">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
            <path d="M12 5v14M5 12h14" />
          </svg>
          <span>Tambah stasiun</span>
        </a>
      </div>
    </section>

    <section class="rl-kpi-strip rl-kpi-strip--3" aria-label="Ringkasan stasiun">
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Stasiun terdaftar</span>
        <p class="rl-kpi__val" id="kpiTotal">05</p>
        <span class="rl-kpi__note">Seluruh titik layanan</span>
      </article>
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Stasiun SPKLU</span>
        <p class="rl-kpi__val rl-kpi__val--lime" id="kpiSpklu">03</p>
        <span class="rl-kpi__note">Infrastruktur pengisian daya</span>
      </article>
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Stasiun battery swap</span>
        <p class="rl-kpi__val" id="kpiSwap">02</p>
        <span class="rl-kpi__note">Infrastruktur penukaran baterai</span>
      </article>
    </section>

    <section class="ij-card" aria-label="Direktori stasiun">
      <div class="ij-card__head">
        <div>
          <p class="ij-card__kicker">Master data layanan</p>
          <h2 class="ij-card__title">Direktori stasiun</h2>
        </div>
      </div>

      <div class="ms-toolbar">
        <div class="ms-tabs" role="tablist" aria-label="Kategori stasiun">
          <button type="button" class="ms-tab is-active" role="tab" aria-selected="true" data-tab="spklu">
            Data SPKLU
          </button>
          <button type="button" class="ms-tab" role="tab" aria-selected="false" data-tab="swap">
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
            placeholder="Cari nama atau kode stasiun"
            autocomplete="off"
          />
        </label>
      </div>

      <div class="ij-table-wrap">
        <table class="ij-table">
          <thead>
            <tr>
              <th>KODE</th>
              <th>NAMA STASIUN</th>
              <th>KOORDINAT</th>
              <th>MITRA LOKASI</th>
              <th>KAPASITAS</th>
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
        <p class="ms-info-banner__title" id="bannerTitle">Pembaruan status unit</p>
        <p class="ms-info-banner__desc" id="bannerDesc">
          Pilih status pada stasiun untuk memperbarui kondisi operasional secara langsung.
        </p>
      </div>
    </section>
  </main>

  <script>
    (function () {
      const csrfMeta = document.querySelector('meta[name="csrf-token"]');
      const csrfToken = csrfMeta ? csrfMeta.getAttribute("content") : "";
      const tabButtons = document.querySelectorAll(".ms-tab");
      const searchInput = document.getElementById("stationTableSearch");
      const tbody = document.getElementById("stationTableBody");
      const summaryEl = document.getElementById("tableSummary");
      const kpiTotal = document.getElementById("kpiTotal");
      const kpiSpklu = document.getElementById("kpiSpklu");
      const kpiSwap = document.getElementById("kpiSwap");
      const bannerTitle = document.getElementById("bannerTitle");
      const bannerDesc = document.getElementById("bannerDesc");
      const dbPill = document.getElementById("dbStatusPill");
      const dbText = document.getElementById("dbStatusText");

      let activeCategory = "SPKLU";
      let spkluStations = [];
      let swapStations = [];

      const params = new URLSearchParams(window.location.search);
      const msg = params.get("msg");
      const msgCode = params.get("code") || "";
      if (msg === "added") {
        bannerTitle.textContent = "Perubahan tersimpan";
        bannerDesc.textContent = (msgCode || "Stasiun baru") + " berhasil ditambahkan ke database.";
      } else if (msg === "updated") {
        bannerTitle.textContent = "Perubahan tersimpan";
        bannerDesc.textContent = (msgCode || "Stasiun") + " berhasil diperbarui.";
      } else if (msg === "deleted") {
        bannerTitle.textContent = "Perubahan tersimpan";
        bannerDesc.textContent = (msgCode || "Stasiun") + " dihapus dari direktori.";
      } else if (msg === "status") {
        bannerTitle.textContent = "Perubahan tersimpan";
        bannerDesc.textContent = (msgCode || "Unit") + " kini berstatus " + (params.get("status") || "Perawatan") + ".";
      }

      function escapeHtml(str) {
        return String(str || "")
          .replace(/&/g, "&amp;")
          .replace(/</g, "&lt;")
          .replace(/>/g, "&gt;")
          .replace(/"/g, "&quot;");
      }

      function statusClassFor(status) {
        const s = String(status || "").toLowerCase();
        if (s === "digunakan" || s === "charging") return "ms-status--charging";
        if (s === "offline" || s === "nonaktif") return "ms-status--offline";
        if (s === "perawatan" || s === "maintenance") return "ms-status--maintenance";
        return "ms-status--ready";
      }

      function renderStatusCell(st) {
        if (st.source === "ck_stations") {
          const cls = statusClassFor(st.status);
          return (
            '<a class="ws-badge ' + cls.replace("ms-status--", "ws-badge--") + '" href="status-menu.php?code=' + encodeURIComponent(st.code) + '">' +
            '<span class="ws-badge__dot" aria-hidden="true"></span>' + escapeHtml(st.status) +
            "</a>"
          );
        }

        const cls = statusClassFor(st.status);
        const options = [
          { value: "aktif", label: "aktif" },
          { value: "maintenance", label: "maintenance" },
          { value: "nonaktif", label: "nonaktif" }
        ];

        const currentVal = String(st.status || options[0].value);
        const optsHtml = options
          .map(function (opt) {
            const selected = opt.value.toLowerCase() === currentVal.toLowerCase() ? " selected" : "";
            return '<option value="' + escapeHtml(opt.value) + '"' + selected + ">" + escapeHtml(opt.label) + "</option>";
          })
          .join("");

        return (
          '<select class="ms-status-select ' + cls + '" ' +
          'data-source="' + escapeHtml(st.source) + '" ' +
          'data-id="' + escapeHtml(st.rawId || st.code) + '" ' +
          'data-code="' + escapeHtml(st.code) + '" ' +
          'data-name="' + escapeHtml(st.name) + '" ' +
          'aria-label="Ubah status ' + escapeHtml(st.name) + '">' +
          optsHtml +
          "</select>"
        );
      }

      function renderTable() {
        const q = searchInput.value.trim().toLowerCase();
        const sourceList = activeCategory === "SPKLU" ? spkluStations : swapStations;
        const filtered = sourceList.filter(function (st) {
          if (!q) return true;
          return (
            st.code.toLowerCase().indexOf(q) !== -1 ||
            st.name.toLowerCase().indexOf(q) !== -1 ||
            (st.partner || "").toLowerCase().indexOf(q) !== -1
          );
        });

        tbody.innerHTML = filtered
          .map(function (st) {
            const hasCoords = st.latitude !== null && st.longitude !== null && !Number.isNaN(Number(st.latitude));
            const coordCell = hasCoords
              ? '<span class="rl-cell-mono">' + Number(st.latitude).toFixed(4) + ", " + Number(st.longitude).toFixed(4) + "</span>"
              : '<span class="ws-badge ws-badge--charging">Koordinat belum tersedia</span>';

            let actionCell = "";
            if (st.source === "ck_stations") {
              actionCell =
                '<div class="ws-action-group">' +
                '<a class="ms-icon-btn" href="edit-stasiun.php?code=' + encodeURIComponent(st.code) + '" title="Edit stasiun" aria-label="Edit ' + escapeHtml(st.name) + '">' +
                '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>' +
                "</a>" +
                '<a class="ms-icon-btn" href="konfirmasi-hapus.php?code=' + encodeURIComponent(st.code) + '" title="Hapus stasiun" aria-label="Hapus ' + escapeHtml(st.name) + '">' +
                '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/></svg>' +
                "</a>" +
                "</div>";
            } else {
              actionCell = hasCoords
                ? '<a class="ms-icon-btn" href="map.php?from=operator" title="Lihat di peta" aria-label="Lihat ' + escapeHtml(st.name) + ' di peta">' +
                  '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-6-5.4-6-11a6 6 0 1 1 12 0c0 5.6-6 11-6 11Z"/><circle cx="12" cy="10" r="2.2"/></svg>' +
                  "</a>"
                : '<span style="color:var(--text-muted)">&mdash;</span>';
            }

            return (
              "<tr>" +
              '<td class="ij-code">' + escapeHtml(st.code) + "</td>" +
              "<td><strong>" + escapeHtml(st.name) + "</strong></td>" +
              "<td>" + coordCell + "</td>" +
              "<td>" + escapeHtml(st.partner) + "</td>" +
              "<td>" + escapeHtml(st.capacity) + "</td>" +
              "<td>" + renderStatusCell(st) + "</td>" +
              "<td>" + actionCell + "</td>" +
              "</tr>"
            );
          })
          .join("");

        const label = activeCategory === "SPKLU" ? "SPKLU" : "battery swap";
        summaryEl.textContent = "Menampilkan " + filtered.length + " stasiun " + label;

        tbody.querySelectorAll(".ms-status-select").forEach(function (sel) {
          sel.addEventListener("change", async function () {
            const source = sel.getAttribute("data-source");
            const rawId = sel.getAttribute("data-id");
            const code = sel.getAttribute("data-code");
            const name = sel.getAttribute("data-name");
            const nextStatus = sel.value;

            sel.disabled = true;
            try {
              const endpoint = source === "spklu_yogyakarta" ? "api/stasiun_spklu.php" : "api/battery_swap.php";
              const payload =
                source === "spklu_yogyakarta"
                  ? { id: Number(rawId), status_operasional: nextStatus }
                  : { id: Number(rawId), status: nextStatus };

              const res = await fetch(endpoint, {
                method: "PATCH",
                headers: {
                  "Content-Type": "application/json",
                  "X-CSRF-Token": csrfToken
                },
                body: JSON.stringify(payload)
              });
              const data = await res.json();
              if (!res.ok || data.error) {
                throw new Error(data.error || "Gagal memperbarui status.");
              }

              const targetList = source === "spklu_yogyakarta" ? spkluStations : swapStations;
              const match = targetList.find(function (item) {
                return source === "spklu_yogyakarta" ? String(item.rawId) === String(rawId) : item.code === code;
              });
              if (match) match.status = nextStatus;

              sel.className = "ms-status-select " + statusClassFor(nextStatus);
              bannerTitle.textContent = "Perubahan tersimpan";
              bannerDesc.textContent = name + " (" + code + ") kini berstatus " + nextStatus + ".";
            } catch (err) {
              alert(err.message || "Gagal memperbarui status.");
              renderTable();
            } finally {
              sel.disabled = false;
            }
          });
        });
      }

      async function loadStations() {
        try {
          const [spkluRes, swapRes] = await Promise.all([
            fetch("api/stasiun_spklu.php"),
            fetch("api/battery_swap.php").catch(function () { return null; })
          ]);
          if (!spkluRes.ok) throw new Error("fallback");
          const spkluJson = await spkluRes.json();
          const spkluRows = Array.isArray(spkluJson.data) ? spkluJson.data : [];

          spkluStations = spkluRows.map(function (row) {
            return {
              rawId: row.id,
              code: "SPK-" + String(row.id).padStart(2, "0"),
              name: row.nama_stasiun,
              latitude: row.latitude,
              longitude: row.longitude,
              partner: row.wilayah,
              capacity: row.tipe || "SPKLU",
              status: row.status_operasional || "aktif",
              source: "spklu_yogyakarta"
            };
          });

          if (swapRes && swapRes.ok) {
            const swapJson = await swapRes.json();
            const swapRows = Array.isArray(swapJson.data) ? swapJson.data : [];
            swapStations = swapRows.map(function (row) {
              return {
                rawId: row.id,
                code: "SWP-" + String(row.id).padStart(2, "0"),
                name: row.nama,
                latitude: row.latitude,
                longitude: row.longitude,
                partner: row.kecamatan + (row.kode_pos ? " · " + row.kode_pos : ""),
                capacity: row.tipe || "battery_swap",
                status: row.status || "aktif",
                source: "battery_swap_lokasi"
              };
            });
          }

          dbPill.className = "rl-db-pill is-ok";
          dbText.textContent = "MariaDB terhubung";
          kpiTotal.textContent = String(spkluStations.length + swapStations.length).padStart(2, "0");
          kpiSpklu.textContent = String(spkluStations.length).padStart(2, "0");
          kpiSwap.textContent = String(swapStations.length).padStart(2, "0");
          renderTable();
        } catch (err) {
          try {
            const fallbackRes = await fetch("api/stations.php");
            if (!fallbackRes.ok) throw new Error("offline");
            const fbJson = await fallbackRes.json();
            const rows = Array.isArray(fbJson.stations) ? fbJson.stations : [];
            spkluStations = rows.filter(function (r) { return r.category === "SPKLU"; }).map(function (r) {
              return { rawId: r.id, code: r.code, name: r.name, latitude: r.latitude, longitude: r.longitude, partner: r.partner, capacity: r.capacity, status: r.status, source: "ck_stations" };
            });
            swapStations = rows.filter(function (r) { return r.category === "BATTERY_SWAP"; }).map(function (r) {
              return { rawId: r.id, code: r.code, name: r.name, latitude: r.latitude, longitude: r.longitude, partner: r.partner, capacity: r.capacity, status: r.status, source: "ck_stations" };
            });
            dbPill.className = "rl-db-pill is-ok";
            dbText.textContent = "MariaDB terhubung";
            kpiTotal.textContent = String(spkluStations.length + swapStations.length).padStart(2, "0");
            kpiSpklu.textContent = String(spkluStations.length).padStart(2, "0");
            kpiSwap.textContent = String(swapStations.length).padStart(2, "0");
            renderTable();
          } catch (fbErr) {
            dbPill.className = "rl-db-pill is-off";
            dbText.textContent = "Database offline";
            summaryEl.textContent = "Gagal memuat data dari database.";
          }
        }
      }

      tabButtons.forEach(function (btn) {
        btn.addEventListener("click", function () {
          const tab = btn.getAttribute("data-tab");
          activeCategory = tab === "swap" ? "BATTERY_SWAP" : "SPKLU";
          tabButtons.forEach(function (b) {
            const active = b === btn;
            b.classList.toggle("is-active", active);
            b.setAttribute("aria-selected", active ? "true" : "false");
          });
          renderTable();
        });
      });

      searchInput.addEventListener("input", renderTable);
      loadStations();
    })();
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
