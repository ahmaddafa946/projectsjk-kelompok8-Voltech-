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
    <section class="ck-dialog ck-dialog--modal ck-dialog--sm" role="dialog" aria-modal="true" aria-labelledby="hapusStasiunTitle" style="transform:none;">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span>Master Data / Konfirmasi</span>
          <h1 class="ck-dialog__title" id="hapusStasiunTitle">Hapus Stasiun?</h1>
        </div>
        <a class="ck-dialog__close" href="manajemen-stasiun.php" aria-label="Tutup">&times;</a>
      </header>

      <div class="ck-dialog__body">
        <p id="hapusDesc" style="font-size:0.875rem;color:var(--text-secondary);line-height:1.55;">Memuat informasi stasiun...</p>
        <div class="ck-form-alert" id="hapusErr" hidden></div>
      </div>

      <footer class="ck-dialog__foot">
        <div class="ck-dialog__foot-end">
          <a class="ws-btn ws-btn--outline ws-btn--sm" href="manajemen-stasiun.php">Batal</a>
          <button type="button" class="ws-btn ws-btn--danger ws-btn--sm" id="confirmDeleteBtn">Hapus Stasiun</button>
        </div>
      </footer>
    </section>
  </main>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      var F = window.ChargeKitaForms;
      var params = new URLSearchParams(window.location.search);
      var code = params.get("code") || "SPK-03";
      var descEl = document.getElementById("hapusDesc");
      var errEl = document.getElementById("hapusErr");
      var btn = document.getElementById("confirmDeleteBtn");

      F.apiRequest("api/stations.php?code=" + encodeURIComponent(code))
        .then(function (data) {
          if (data && data.station) {
            descEl.textContent = data.station.code + " " + data.station.name + " akan dihapus dari direktori aktif dan dicatat pada riwayat aktivitas.";
          }
        })
        .catch(function () {
          descEl.textContent = code + " akan dihapus dari direktori aktif.";
        });

      btn.addEventListener("click", async function () {
        btn.disabled = true;
        btn.textContent = "Menghapus...";
        errEl.hidden = true;
        try {
          await F.apiRequest("api/stations.php?code=" + encodeURIComponent(code), {
            method: "DELETE",
            body: { code: code }
          });
          window.location.href = "manajemen-stasiun.php?msg=deleted&code=" + encodeURIComponent(code);
        } catch (err) {
          btn.disabled = false;
          btn.textContent = "Hapus Stasiun";
          errEl.textContent = err.message;
          errEl.hidden = false;
        }
      });
    });
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
