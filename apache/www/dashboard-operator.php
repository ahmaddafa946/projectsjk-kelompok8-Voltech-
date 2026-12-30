<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['OPERATOR_PUSAT']);
$pageTitle = 'ChargeKita — Dashboard Operator';
$activeNav = 'ikhtisar';

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-main" id="konten-utama">
    <div class="ws-context-bar">
      <nav class="ws-breadcrumb" aria-label="Breadcrumb">
        <span>Ruang kerja</span>
        <span class="ws-breadcrumb__sep" aria-hidden="true">/</span>
        <strong>Dashboard</strong>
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
          <span>Pusat operasi &middot; Monitoring</span>
        </div>
        <h1 class="ws-title">Ikhtisar Jaringan</h1>
        <p class="ws-subtitle">
          Pemantauan terpadu SPKLU dan Battery Swap di wilayah D.I. Yogyakarta.
        </p>
      </div>

      <div class="ws-head-actions">
        <a class="ws-btn ws-btn--outline" href="manajemen-stasiun.php">
          <span>Kelola stasiun</span>
        </a>
        <a class="ws-btn ws-btn--primary" href="map.php?from=operator">
          <span>Buka peta jaringan</span>
        </a>
      </div>
    </section>

    <section class="rl-kpi-strip rl-kpi-strip--4" aria-label="Ringkasan operasi jaringan">
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Stasiun aktif</span>
        <p class="rl-kpi__val" id="kpiActiveStations">3</p>
        <span class="rl-kpi__note" id="kpiTotalStationsNote">dari 5 stasiun terdaftar</span>
      </article>
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Konektor tersedia</span>
        <p class="rl-kpi__val rl-kpi__val--lime">2</p>
        <span class="rl-kpi__note">dari 7 konektor SPKLU</span>
      </article>
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Baterai siap tukar</span>
        <p class="rl-kpi__val">8</p>
        <span class="rl-kpi__note">dari 22 slot loker</span>
      </article>
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Tiket gangguan aktif</span>
        <p class="rl-kpi__val rl-kpi__val--amber" id="kpiAlerts">1</p>
        <span class="rl-kpi__note">perlu tindak lanjut</span>
      </article>
    </section>

    <section class="ij-hero" aria-label="Telemetri jaringan">
      <div class="ij-hero__copy">
        <div>
          <p class="ij-hero__kicker">Regional 01 &nbsp;/&nbsp; D.I. Yogyakarta</p>
          <h2 class="ij-hero__title">Jaringan Yogyakarta</h2>
          <p class="ij-hero__sub">Pemantauan terpadu SPKLU dan battery swap wilayah operasional.</p>
        </div>
        <div class="ij-hero__meta">
          <span class="ij-badge-dark">
            <span class="ij-badge-dark__dot" aria-hidden="true"></span>
            <span id="heroStationCount">5 stasiun terdaftar</span>
          </span>
          <span class="ij-hero__sim">&bull;&nbsp; Sinkronisasi status operasional</span>
        </div>
      </div>

      <div class="ij-hero__visual" aria-hidden="true">
        <svg class="ij-hero__svg" viewBox="0 0 540 190" fill="none">
          <path d="M20 142 H180 L235 88 H345 L410 42 H515" stroke="var(--text-primary)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
          <path d="M180 142 H310 L355 128 H465" stroke="var(--accent-green-deep)" stroke-width="2.2" stroke-dasharray="5 4" stroke-linecap="round" />
        </svg>
        <span class="ij-node" style="left: 19%; top: 75%;"><i class="ij-node__dot"></i>SPK-01</span>
        <span class="ij-node" style="left: 44%; top: 46%;"><i class="ij-node__dot ij-node__dot--muted"></i>SWP-02</span>
        <span class="ij-node" style="left: 63%; top: 46%;"><i class="ij-node__dot ij-node__dot--off"></i>SPK-03</span>
        <span class="ij-node" style="left: 84%; top: 23%;"><i class="ij-node__dot ij-node__dot--warn"></i>SPK-02</span>
        <span class="ij-node" style="left: 74%; top: 71%;"><i class="ij-node__dot"></i>SWP-01</span>
      </div>
    </section>

    <section class="ij-grid">
      <article class="ij-card">
        <div class="ij-card__head">
          <div>
            <p class="ij-card__kicker">Telemetri pengisian</p>
            <h2 class="ij-card__title">Sesi pengisian aktif</h2>
          </div>
          <span class="ij-pill-green">3 sesi</span>
        </div>

        <div class="ij-table-wrap">
          <table class="ij-table">
            <thead>
              <tr>
                <th>ID SESI</th>
                <th>STASIUN</th>
                <th>KONEKTOR</th>
                <th>DURASI</th>
                <th>ENERGI</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td class="ij-code">S-001</td>
                <td><strong>Mall Malioboro</strong></td>
                <td>Type 2 &middot; 03</td>
                <td class="rl-cell-mono">00:32:16</td>
                <td class="rl-cell-mono">8,4 kWh</td>
              </tr>
              <tr>
                <td class="ij-code">S-002</td>
                <td><strong>Kawasan Kaliurang</strong></td>
                <td>CCS2 &middot; 01</td>
                <td class="rl-cell-mono">00:18:05</td>
                <td class="rl-cell-mono">22,6 kWh</td>
              </tr>
              <tr>
                <td class="ij-code">S-003</td>
                <td><strong>Kawasan Kaliurang</strong></td>
                <td>CCS2 &middot; 02</td>
                <td class="rl-cell-mono">00:27:42</td>
                <td class="rl-cell-mono">31,2 kWh</td>
              </tr>
            </tbody>
          </table>
        </div>

        <p class="ij-card__foot">Pemantauan sesi pengisian aktif wilayah D.I. Yogyakarta.</p>
      </article>

      <article class="ij-card">
        <div class="ij-card__head">
          <div>
            <p class="ij-card__kicker">Inventaris energi</p>
            <h2 class="ij-card__title">Loker battery swap</h2>
          </div>
        </div>

        <div class="ij-locker-body">
          <div class="ij-locker-group">
            <div class="ij-locker-head">
              <span class="ij-locker-name">Hub Seturan</span>
              <span class="ij-locker-code">SWP-01</span>
            </div>
            <div class="ij-slots">
              <span class="ij-slot ij-slot--ready"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--ready"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--ready"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--ready"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--ready"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--ready"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--ready"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--ready"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--charging"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--charging"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--charging"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--empty"><i></i><i></i><i></i></span>
            </div>
            <p class="ij-locker-summary">8 penuh &nbsp;/&nbsp; 3 charging &nbsp;/&nbsp; 1 kosong</p>
          </div>

          <div class="ij-locker-group">
            <div class="ij-locker-head">
              <span class="ij-locker-name">Stasiun Tugu</span>
              <span class="ij-locker-code">SWP-02</span>
            </div>
            <div class="ij-slots">
              <span class="ij-slot ij-slot--charging"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--charging"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--empty"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--empty"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--empty"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--empty"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--empty"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--empty"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--empty"><i></i><i></i><i></i></span>
              <span class="ij-slot ij-slot--empty"><i></i><i></i><i></i></span>
            </div>
            <p class="ij-locker-summary">0 penuh &nbsp;/&nbsp; 2 charging &nbsp;/&nbsp; 8 kosong</p>
          </div>
        </div>

        <div class="ij-legend">
          <span class="ij-legend__item"><i class="ij-legend__dot ij-legend__dot--ready"></i>Penuh</span>
          <span class="ij-legend__item"><i class="ij-legend__dot ij-legend__dot--charging"></i>Charging</span>
          <span class="ij-legend__item"><i class="ij-legend__dot ij-legend__dot--empty"></i>Kosong</span>
        </div>
      </article>
    </section>

    <section class="ij-banner" id="gangguan" aria-label="Gangguan terbaru">
      <div class="ij-banner__left">
        <span class="ij-banner__icon" aria-hidden="true">!</span>
        <div>
          <p class="ij-banner__kicker">Gangguan terbaru</p>
          <p class="ij-banner__title">Gangguan daya pada SPKLU Ringroad Utara</p>
        </div>
      </div>
      <a class="ws-btn ws-btn--outline ws-btn--sm" href="tiket-gangguan.php">Lihat tiket &nbsp;&rarr;</a>
    </section>
  </main>

  <script>
    (function () {
      const dbPill = document.getElementById("dbStatusPill");
      const dbText = document.getElementById("dbStatusText");
      const heroCount = document.getElementById("heroStationCount");
      const kpiActive = document.getElementById("kpiActiveStations");
      const kpiNote = document.getElementById("kpiTotalStationsNote");
      const kpiAlerts = document.getElementById("kpiAlerts");

      fetch("api/tickets.php")
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (tData) {
          if (tData && tData.summary && kpiAlerts) {
            kpiAlerts.textContent = String((tData.summary.open || 0) + (tData.summary.in_progress || 0));
          }
        })
        .catch(function () {});

      Promise.all([
        fetch("api/stasiun_spklu.php").then(function (r) {
          if (!r.ok) throw new Error("fallback");
          return r.json();
        }),
        fetch("api/battery_swap.php").then(function (r) {
          return r.ok ? r.json() : { data: [] };
        }).catch(function () { return { data: [] }; })
      ])
        .then(function (results) {
          const spkluData = Array.isArray(results[0].data) ? results[0].data : [];
          const swapData = Array.isArray(results[1].data) ? results[1].data : [];

          dbPill.className = "rl-db-pill is-ok";
          dbText.textContent = "MariaDB terhubung";

          const total = spkluData.length + swapData.length;
          const activeSpklu = spkluData.filter(function (s) {
            const st = String(s.status_operasional || "").toLowerCase();
            return st === "aktif" || st === "tersedia" || st === "digunakan";
          }).length;
          const activeSwap = swapData.filter(function (s) {
            const st = String(s.status || "").toLowerCase();
            return st === "aktif" || st === "tersedia" || st === "digunakan";
          }).length;

          heroCount.textContent = total + " stasiun terdaftar";
          kpiActive.textContent = String(activeSpklu + activeSwap);
          kpiNote.textContent = "dari " + total + " stasiun (" + spkluData.length + " SPKLU, " + swapData.length + " Swap)";
        })
        .catch(function () {
          fetch("api/stations.php")
            .then(function (r) {
              if (!r.ok) throw new Error("offline");
              return r.json();
            })
            .then(function (fallback) {
              const list = Array.isArray(fallback.stations) ? fallback.stations : [];
              const active = list.filter(function (s) {
                return s.status === "Tersedia" || s.status === "Digunakan";
              }).length;
              dbPill.className = "rl-db-pill is-ok";
              dbText.textContent = "MariaDB terhubung";
              heroCount.textContent = list.length + " stasiun terdaftar";
              kpiActive.textContent = String(active);
              kpiNote.textContent = "dari " + list.length + " stasiun terdaftar";
            })
            .catch(function () {
              dbPill.className = "rl-db-pill is-off";
              dbText.textContent = "Database offline";
            });
        });
    })();
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
