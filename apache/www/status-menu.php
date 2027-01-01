<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['OPERATOR_PUSAT', 'PETUGAS_LOKASI']);
$csrfMetaToken = csrf_token();
$isPetugas = ($authUser['role'] === 'PETUGAS_LOKASI');
$returnHref = $isPetugas ? 'dashboard-petugas.php' : 'manajemen-stasiun.php';
$pageTitle = 'ChargeKita — Ubah Status Unit';
$activeNav = $isPetugas ? 'dashboard' : 'stasiun';
$bodyDataAttrs = 'data-return-href="' . e($returnHref) . '"';

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-modal-stage" id="konten-utama">
    <section class="ck-dialog ck-dialog--modal ck-dialog--sm" role="dialog" aria-modal="true" aria-labelledby="statusModalTitle" style="transform:none;">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span>Status Operasional</span>
          <h1 class="ck-dialog__title" id="statusModalTitle">Ubah Status Unit</h1>
          <p class="ck-dialog__sub" id="statusUnitText">Memuat informasi unit...</p>
        </div>
        <a class="ck-dialog__close" href="<?= e($returnHref) ?>" aria-label="Tutup">&times;</a>
      </header>

      <div class="ck-dialog__body">
        <form id="statusUnitForm" class="ck-form" novalidate>
          <div class="ck-form-alert" hidden></div>
          <div class="ck-field">
            <label class="ck-field__label" for="statusSelect">Pilih status operasional baru<span class="ck-req">*</span></label>
            <select class="ck-select" id="statusSelect" name="status">
              <option value="Tersedia">Tersedia (Siap melayani)</option>
              <option value="Digunakan">Digunakan (Sedang aktif)</option>
              <option value="Perawatan">Perawatan (Inspeksi / servis)</option>
              <option value="Offline">Offline (Tidak beroperasi)</option>
            </select>
          </div>
        </form>
      </div>

      <footer class="ck-dialog__foot">
        <div class="ck-dialog__foot-end">
          <a class="ws-btn ws-btn--outline ws-btn--sm" href="<?= e($returnHref) ?>">Batal</a>
          <button type="submit" form="statusUnitForm" class="ws-btn ws-btn--primary ws-btn--sm" id="updateStatusBtn">Simpan Status</button>
        </div>
      </footer>
    </section>
  </main>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      var F = window.ChargeKitaForms;
      var returnHref = document.body.getAttribute("data-return-href") || "manajemen-stasiun.php";
      var params = new URLSearchParams(window.location.search);
      var code = params.get("code") || "SPK-03";
      var unitText = document.getElementById("statusUnitText");
      var form = document.getElementById("statusUnitForm");

      F.apiRequest("api/stations.php?code=" + encodeURIComponent(code))
        .then(function (data) {
          if (data && data.station) {
            unitText.textContent = data.station.code + " · " + data.station.name;
            form.elements.status.value = data.station.status || "Tersedia";
          }
        })
        .catch(function (err) {
          F.setFormAlert(form, err.message, "error");
        });

      form.addEventListener("submit", async function (ev) {
        ev.preventDefault();
        F.clearFormErrors(form);
        var nextStatus = form.elements.status.value;
        F.setSubmitting(form, true, "Menyimpan...");
        try {
          await F.apiRequest("api/stations.php", {
            method: "PATCH",
            body: { code: code, status: nextStatus }
          });
          window.location.href = returnHref + "?msg=status&code=" + encodeURIComponent(code) + "&status=" + encodeURIComponent(nextStatus);
        } catch (err) {
          F.applyServerErrors(form, err.errors, err.message);
          F.setSubmitting(form, false);
        }
      });
    });
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
