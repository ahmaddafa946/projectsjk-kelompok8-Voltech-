<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['OPERATOR_PUSAT', 'PETUGAS_LOKASI']);
$csrfMetaToken = csrf_token();
$isPetugas = ($authUser['role'] === 'PETUGAS_LOKASI');
$returnHref = $isPetugas ? 'dashboard-petugas.php' : 'manajemen-stasiun.php';
$pageTitle = 'ChargeKita — Ubah Status Unit';
$activeNav = $isPetugas ? 'ikhtisar' : 'stasiun';
$bodyDataAttrs = 'data-return-href="' . e($returnHref) . '"';

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-modal-stage" id="konten-utama">
    <section class="ws-modal ws-modal--sm" role="dialog" aria-modal="true" aria-labelledby="statusModalTitle">
      <header class="ws-modal__head">
        <div>
          <p class="ws-modal__eyebrow">Status operasional</p>
          <h1 class="ws-modal__title" id="statusModalTitle">Ubah status unit</h1>
          <p class="ws-modal__sub" id="statusUnitText">SPK-03 &middot; SPKLU Ringroad Utara</p>
        </div>
        <a class="ws-icon-btn" href="<?= e($returnHref) ?>" aria-label="Tutup">&times;</a>
      </header>

      <div class="ws-modal__body">
        <div class="ws-field">
          <span class="ws-label">Status saat ini</span>
          <div>
            <span class="ws-badge ws-badge--offline" id="currentStatusBadge">
              <span class="ws-badge__dot" aria-hidden="true"></span>
              <span id="currentStatusText">Offline</span>
            </span>
          </div>
        </div>
      </div>

      <footer class="ws-modal__foot">
        <a class="ws-btn ws-btn--outline" href="<?= e($returnHref) ?>">Batal</a>
        <button type="button" class="ws-btn ws-btn--primary" id="updateStatusBtn">
          <span id="updateStatusLabel">Ubah ke Perawatan</span>
        </button>
      </footer>
    </section>
  </main>

  <script>
    (function () {
      const csrfMeta = document.querySelector('meta[name="csrf-token"]');
      const csrfToken = csrfMeta ? csrfMeta.getAttribute("content") : "";
      const returnHref = document.body.getAttribute("data-return-href") || "manajemen-stasiun.php";
      const params = new URLSearchParams(window.location.search);
      const code = params.get("code") || "SPK-03";
      const unitText = document.getElementById("statusUnitText");
      const badge = document.getElementById("currentStatusBadge");
      const badgeText = document.getElementById("currentStatusText");
      const btn = document.getElementById("updateStatusBtn");
      const btnLabel = document.getElementById("updateStatusLabel");

      let nextStatus = "Perawatan";

      fetch("api/stations.php?code=" + encodeURIComponent(code))
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (data && data.station) {
            const st = data.station;
            unitText.textContent = st.code + " \u00B7 " + st.name;
            badgeText.textContent = st.status;
            badge.className = "ws-badge " + ({
              Tersedia: "ws-badge--ready",
              Digunakan: "ws-badge--charging",
              Offline: "ws-badge--offline",
              Perawatan: "ws-badge--maintenance"
            }[st.status] || "ws-badge--offline");
            nextStatus = st.status === "Perawatan" ? "Tersedia" : "Perawatan";
            btnLabel.textContent = "Ubah ke " + nextStatus;
          }
        })
        .catch(function () {});

      btn.addEventListener("click", async function () {
        btn.disabled = true;
        try {
          const res = await fetch("api/stations.php", {
            method: "PATCH",
            headers: {
              "Content-Type": "application/json",
              "X-CSRF-Token": csrfToken
            },
            body: JSON.stringify({ code: code, status: nextStatus })
          });
          if (!res.ok) throw new Error("Gagal memperbarui status.");
          window.location.href = returnHref + "?msg=status&code=" + encodeURIComponent(code) + "&status=" + encodeURIComponent(nextStatus);
        } catch (err) {
          btn.disabled = false;
          alert(err.message);
        }
      });
    })();
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
