<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['OPERATOR_PUSAT']);
$pageTitle = 'ChargeKita — Validasi Tambah Stasiun';
$activeNav = 'stasiun';

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-modal-stage" id="konten-utama">
    <section class="ws-modal" role="dialog" aria-modal="true" aria-labelledby="validasiStasiunTitle">
      <header class="ws-modal__head">
        <div>
          <p class="ws-modal__eyebrow">Master data / Validasi formulir</p>
          <h1 class="ws-modal__title" id="validasiStasiunTitle">Tambah stasiun</h1>
          <p class="ws-modal__sub">Contoh tampilan validasi ketika kolom wajib belum terisi.</p>
        </div>
        <a class="ws-icon-btn" href="manajemen-stasiun.php" aria-label="Tutup">&times;</a>
      </header>

      <form class="ws-modal__body" id="validasiForm" novalidate>
        <div class="ws-field">
          <label class="ws-label" for="valName">Nama stasiun *</label>
          <input
            class="ws-input ws-input--error"
            id="valName"
            name="name"
            type="text"
            placeholder="Masukkan nama stasiun"
            required
          />
        </div>

        <div class="ws-modal__row">
          <div class="ws-field">
            <label class="ws-label" for="valLat">Latitude *</label>
            <input
              class="ws-input ws-input--error"
              id="valLat"
              name="latitude"
              type="text"
              placeholder="Masukkan latitude"
              required
            />
          </div>

          <div class="ws-field">
            <label class="ws-label" for="valLng">Longitude *</label>
            <input
              class="ws-input ws-input--error"
              id="valLng"
              name="longitude"
              type="text"
              placeholder="Masukkan longitude"
              required
            />
          </div>
        </div>

        <div class="ws-field">
          <label class="ws-label" for="valPartner">Mitra lokasi</label>
          <input
            class="ws-input"
            id="valPartner"
            name="partner"
            type="text"
            placeholder="Masukkan nama mitra"
          />
        </div>

        <p class="rl-alert rl-alert--warn" role="alert">Nama dan koordinat wajib diisi.</p>
      </form>

      <footer class="ws-modal__foot">
        <a class="ws-btn ws-btn--outline" href="manajemen-stasiun.php">Batal</a>
        <button class="ws-btn ws-btn--primary" type="button" id="fillAndSaveBtn">Isi contoh &amp; lanjutkan</button>
      </footer>
    </section>
  </main>

  <script>
    (function () {
      const btn = document.getElementById("fillAndSaveBtn");
      const nameInput = document.getElementById("valName");
      const latInput = document.getElementById("valLat");
      const lngInput = document.getElementById("valLng");
      const partnerInput = document.getElementById("valPartner");

      btn.addEventListener("click", function () {
        nameInput.value = "SPKLU Lempuyangan";
        latInput.value = "-7.7903";
        lngInput.value = "110.3756";
        partnerInput.value = "Stasiun Lempuyangan";
        nameInput.classList.remove("ws-input--error");
        latInput.classList.remove("ws-input--error");
        lngInput.classList.remove("ws-input--error");

        window.setTimeout(function () {
          window.location.href = "manajemen-stasiun.php";
        }, 300);
      });
    })();
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
