<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['OPERATOR_PUSAT']);
$csrfMetaToken = csrf_token();
$pageTitle = 'ChargeKita — Konfirmasi Hapus Stasiun';
$activeNav = 'stasiun';

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-modal-stage" id="konten-utama">
    <section class="ws-modal ws-modal--sm" role="dialog" aria-modal="true" aria-labelledby="hapusStasiunTitle">
      <header class="ws-modal__head">
        <div>
          <p class="ws-modal__eyebrow">Master data / Konfirmasi</p>
          <h1 class="ws-modal__title" id="hapusStasiunTitle">Hapus stasiun?</h1>
        </div>
        <a class="ws-icon-btn" href="manajemen-stasiun.php" aria-label="Tutup">&times;</a>
      </header>

      <div class="ws-modal__body">
        <p id="hapusDesc" style="color:var(--text-secondary);">SPK-03 Ringroad Utara akan dihapus dari direktori aktif. Tindakan ini tidak dapat dibatalkan secara otomatis.</p>
      </div>

      <footer class="ws-modal__foot">
        <a class="ws-btn ws-btn--outline" href="manajemen-stasiun.php">Batal</a>
        <button type="button" class="ws-btn ws-btn--danger" id="confirmDeleteBtn">Hapus stasiun</button>
      </footer>
    </section>
  </main>

  <script>
    (function () {
      const csrfMeta = document.querySelector('meta[name="csrf-token"]');
      const csrfToken = csrfMeta ? csrfMeta.getAttribute("content") : "";
      const params = new URLSearchParams(window.location.search);
      const code = params.get("code") || "SPK-03";
      const descEl = document.getElementById("hapusDesc");
      const btn = document.getElementById("confirmDeleteBtn");

      fetch("api/stations.php?code=" + encodeURIComponent(code))
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (data && data.station) {
            descEl.textContent = data.station.code + " " + data.station.name + " akan dihapus dari direktori aktif.";
          }
        })
        .catch(function () {});

      btn.addEventListener("click", async function () {
        btn.disabled = true;
        btn.textContent = "Menghapus...";
        try {
          const res = await fetch("api/stations.php?code=" + encodeURIComponent(code), {
            method: "DELETE",
            headers: { "X-CSRF-Token": csrfToken }
          });
          if (!res.ok) throw new Error("Gagal menghapus stasiun.");
          window.location.href = "manajemen-stasiun.php?msg=deleted&code=" + encodeURIComponent(code);
        } catch (err) {
          btn.disabled = false;
          btn.textContent = "Hapus stasiun";
          alert(err.message);
        }
      });
    })();
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
