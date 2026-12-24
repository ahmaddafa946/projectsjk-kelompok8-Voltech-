<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['OPERATOR_PUSAT']);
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
          <span>Operasi &middot; Battery Swap Sleman</span>
        </div>
        <h1 class="ws-title">Manajemen Battery Swap</h1>
        <p class="ws-subtitle">
          Kelola titik lokasi penukaran baterai di wilayah Kabupaten Sleman dan D.I. Yogyakarta.
        </p>
      </div>

      <div class="ws-head-actions">
        <a class="ws-btn ws-btn--outline" href="manajemen-stasiun.php">
          <span>Lihat Data SPKLU</span>
        </a>
        <a class="ws-btn ws-btn--primary" href="map.php?from=operator">
          <span>Buka peta jaringan</span>
        </a>
      </div>
    </section>

    <section class="rl-kpi-strip rl-kpi-strip--3" aria-label="Ringkasan battery swap">
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Total lokasi swap</span>
        <p class="rl-kpi__val" id="kpiSwapTotal">05</p>
        <span class="rl-kpi__note">Titik penukaran baterai</span>
      </article>
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Terpetakan di peta</span>
        <p class="rl-kpi__val rl-kpi__val--lime" id="kpiSwapMapped">02</p>
        <span class="rl-kpi__note">Memiliki koordinat GPS</span>
      </article>
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Menunggu koordinat</span>
        <p class="rl-kpi__val" id="kpiSwapUnmapped">03</p>
        <span class="rl-kpi__note">Koordinat belum tersedia</span>
      </article>
    </section>

    <section class="ij-card" aria-label="Direktori battery swap">
      <div class="ij-card__head">
        <div>
          <p class="ij-card__kicker">Kabupaten Sleman &middot; DI Yogyakarta</p>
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
            placeholder="Cari nama, kecamatan, atau kode pos"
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
              <th>ALAMAT</th>
              <th>KECAMATAN</th>
              <th>KODE POS</th>
              <th>KOORDINAT</th>
              <th>STATUS</th>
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
        <p class="ms-info-banner__title" id="swapBannerTitle">Direktori Battery Swap</p>
        <p class="ms-info-banner__desc" id="swapBannerDesc">
          Ubah status pada kolom STATUS untuk memperbarui kondisi lokasi secara langsung.
        </p>
      </div>
    </section>
  </main>

  <script>
    (function () {
      const searchInput = document.getElementById("swapSearch");
      const tbody = document.getElementById("swapTableBody");
      const summaryEl = document.getElementById("swapSummary");
      const kpiTotal = document.getElementById("kpiSwapTotal");
      const kpiMapped = document.getElementById("kpiSwapMapped");
      const kpiUnmapped = document.getElementById("kpiSwapUnmapped");
      const dbPill = document.getElementById("dbStatusPill");
      const dbText = document.getElementById("dbStatusText");
      const bannerTitle = document.getElementById("swapBannerTitle");
      const bannerDesc = document.getElementById("swapBannerDesc");

      let allRows = [];
      let fallbackMode = false;

      function escapeHtml(str) {
        return String(str || "")
          .replace(/&/g, "&amp;")
          .replace(/</g, "&lt;")
          .replace(/>/g, "&gt;")
          .replace(/"/g, "&quot;");
      }

      function statusClassFor(status) {
        const s = String(status || "").toLowerCase();
        if (s === "maintenance" || s === "perawatan") return "ms-status--maintenance";
        if (s === "nonaktif" || s === "offline") return "ms-status--offline";
        return "ms-status--ready";
      }

      function renderRows() {
        const q = searchInput.value.trim().toLowerCase();
        const filtered = allRows.filter(function (row) {
          if (!q) return true;
          return (
            row.nama.toLowerCase().indexOf(q) !== -1 ||
            row.alamat.toLowerCase().indexOf(q) !== -1 ||
            row.kecamatan.toLowerCase().indexOf(q) !== -1 ||
            row.kode_pos.toLowerCase().indexOf(q) !== -1
          );
        });

        tbody.innerHTML = filtered
          .map(function (row) {
            const code = row.code || ("SWP-" + String(row.id).padStart(2, "0"));
            const hasCoords = row.latitude !== null && row.longitude !== null && !Number.isNaN(Number(row.latitude));
            const coordHtml = hasCoords
              ? '<span class="rl-cell-mono">' + Number(row.latitude).toFixed(4) + ", " + Number(row.longitude).toFixed(4) + "</span>"
              : '<span class="ws-badge ws-badge--charging">Koordinat belum tersedia</span>';

            if (fallbackMode) {
              return (
                "<tr>" +
                '<td class="ij-code">' + escapeHtml(code) + "</td>" +
                "<td><strong>" + escapeHtml(row.nama) + "</strong></td>" +
                "<td>" + escapeHtml(row.alamat) + "</td>" +
                "<td>" + escapeHtml(row.kecamatan) + "</td>" +
                "<td>" + escapeHtml(row.kode_pos || "—") + "</td>" +
                "<td>" + coordHtml + "</td>" +
                '<td><a class="ws-badge ' + statusClassFor(row.status).replace("ms-status--", "ws-badge--") + '" href="status-menu.php?code=' + encodeURIComponent(code) + '"><span class="ws-badge__dot" aria-hidden="true"></span>' + escapeHtml(row.status) + "</a></td>" +
                "</tr>"
              );
            }

            const opts = ["aktif", "maintenance", "nonaktif"]
              .map(function (val) {
                const selected = val === String(row.status || "aktif").toLowerCase() ? " selected" : "";
                return '<option value="' + val + '"' + selected + ">" + val + "</option>";
              })
              .join("");

            return (
              "<tr>" +
              '<td class="ij-code">' + escapeHtml(code) + "</td>" +
              "<td><strong>" + escapeHtml(row.nama) + "</strong></td>" +
              '<td style="max-width:280px;">' + escapeHtml(row.alamat) + "</td>" +
              "<td>" + escapeHtml(row.kecamatan) + "</td>" +
              "<td>" + escapeHtml(row.kode_pos) + "</td>" +
              "<td>" + coordHtml + "</td>" +
              "<td>" +
              '<select class="ms-status-select ' + statusClassFor(row.status) + '" data-id="' + row.id + '" data-name="' + escapeHtml(row.nama) + '" aria-label="Ubah status ' + escapeHtml(row.nama) + '">' +
              opts +
              "</select>" +
              "</td>" +
              "</tr>"
            );
          })
          .join("");

        summaryEl.textContent = "Menampilkan " + filtered.length + " lokasi battery swap";

        if (!fallbackMode) {
          tbody.querySelectorAll(".ms-status-select").forEach(function (sel) {
            sel.addEventListener("change", async function () {
              const id = Number(sel.getAttribute("data-id"));
              const name = sel.getAttribute("data-name");
              const nextStatus = sel.value;
              sel.disabled = true;
              try {
                const res = await fetch("api/battery_swap.php", {
                  method: "PATCH",
                  headers: { "Content-Type": "application/json" },
                  body: JSON.stringify({ id: id, status: nextStatus })
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.error || "Gagal memperbarui status.");
                const match = allRows.find(function (r) { return r.id === id; });
                if (match) match.status = nextStatus;
                sel.className = "ms-status-select " + statusClassFor(nextStatus);
                bannerTitle.textContent = "Perubahan tersimpan";
                bannerDesc.textContent = name + " kini berstatus " + nextStatus + ".";
              } catch (err) {
                alert(err.message);
                renderRows();
              } finally {
                sel.disabled = false;
              }
            });
          });
        }
      }

      async function loadBatterySwap() {
        try {
          const res = await fetch("api/battery_swap.php");
          if (!res.ok) throw new Error("fallback");
          const json = await res.json();
          if (!json.success) throw new Error("fallback");
          allRows = Array.isArray(json.data) ? json.data : [];

          const mapped = allRows.filter(function (r) { return r.latitude !== null && r.longitude !== null; }).length;
          kpiTotal.textContent = String(allRows.length).padStart(2, "0");
          kpiMapped.textContent = String(mapped).padStart(2, "0");
          kpiUnmapped.textContent = String(allRows.length - mapped).padStart(2, "0");

          dbPill.className = "rl-db-pill is-ok";
          dbText.textContent = "MariaDB terhubung";
          renderRows();
        } catch (err) {
          try {
            const fb = await fetch("api/stations.php?category=BATTERY_SWAP");
            if (!fb.ok) throw new Error("offline");
            const fbJson = await fb.json();
            fallbackMode = true;
            allRows = (Array.isArray(fbJson.stations) ? fbJson.stations : []).map(function (s) {
              return {
                id: s.id,
                code: s.code,
                nama: s.name,
                alamat: s.partner || "D.I. Yogyakarta",
                kecamatan: "D.I. Yogyakarta",
                kode_pos: "",
                latitude: s.latitude,
                longitude: s.longitude,
                status: s.status
              };
            });
            kpiTotal.textContent = String(allRows.length).padStart(2, "0");
            kpiMapped.textContent = String(allRows.length).padStart(2, "0");
            kpiUnmapped.textContent = "00";
            dbPill.className = "rl-db-pill is-ok";
            dbText.textContent = "MariaDB terhubung";
            renderRows();
          } catch (fbErr) {
            dbPill.className = "rl-db-pill is-off";
            dbText.textContent = "Database offline";
            summaryEl.textContent = "Gagal memuat data battery swap.";
          }
        }
      }

      searchInput.addEventListener("input", renderRows);
      loadBatterySwap();
    })();
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
