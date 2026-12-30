<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['TEKNISI']);
$csrfMetaToken = csrf_token();
$pageTitle = 'ChargeKita — Ubah Status Unit (Teknisi)';
$activeNav = 'stasiun';

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-modal-stage" id="konten-utama">
    <section class="ck-dialog ck-dialog--modal ck-dialog--sm" role="dialog" aria-modal="true" aria-labelledby="teknisiStatusModalTitle" style="transform:none;">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span>Status Pemeliharaan Lapangan</span>
          <h1 class="ck-dialog__title" id="teknisiStatusModalTitle">Ubah Status Unit</h1>
          <p class="ck-dialog__sub" id="teknisiUnitText">Memuat informasi unit...</p>
        </div>
        <a class="ck-dialog__close" href="manajemen-teknisi.php" aria-label="Tutup">&times;</a>
      </header>

      <div class="ck-dialog__body">
        <form id="teknisiStatusForm" class="ck-form" novalidate>
          <div class="ck-form-alert" hidden></div>
          <div class="ck-field">
            <label class="ck-field__label" for="tekStatusSelect">Kondisi unit di lapangan<span class="ck-req">*</span></label>
            <select class="ck-select" id="tekStatusSelect" name="status">
              <option value="Perawatan">Perawatan (Sedang diservis)</option>
              <option value="Tersedia">Tersedia (Selesai perbaikan / normal)</option>
              <option value="Offline">Offline (Unit nonaktif)</option>
            </select>
          </div>
        </form>
      </div>

      <footer class="ck-dialog__foot">
        <div class="ck-dialog__foot-end">
          <a class="ws-btn ws-btn--outline ws-btn--sm" href="manajemen-teknisi.php">Batal</a>
          <button type="submit" form="teknisiStatusForm" class="ws-btn ws-btn--primary ws-btn--sm" id="teknisiUpdateBtn">Simpan Status</button>
        </div>
      </footer>
    </section>
  </main>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      var F = window.ChargeKitaForms;
      var params = new URLSearchParams(window.location.search);
      var code = params.get("code") || "SPK-03";
      var unitText = document.getElementById("teknisiUnitText");
      var form = document.getElementById("teknisiStatusForm");

      F.apiRequest("api/stations.php?code=" + encodeURIComponent(code))
        .then(function (data) {
          if (data && data.station) {
            unitText.textContent = data.station.code + " · " + data.station.name;
            form.elements.status.value = data.station.status === "Perawatan" ? "Tersedia" : "Perawatan";
          }
        })
        .catch(function () {});

      form.addEventListener("submit", async function (ev) {
        ev.preventDefault();
        F.clearFormErrors(form);
        F.setSubmitting(form, true, "Menyimpan...");
        try {
          await F.apiRequest("api/stations.php", {
            method: "PATCH",
            body: { code: code, status: form.elements.status.value }
          });
          window.location.href = "manajemen-teknisi-perawatan.php";
        } catch (err) {
          F.applyServerErrors(form, err.errors, err.message);
          F.setSubmitting(form, false);
        }
      });
    });
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
