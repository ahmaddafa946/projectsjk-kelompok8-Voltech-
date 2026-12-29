<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['OPERATOR_PUSAT']);
$csrfMetaToken = csrf_token();
$pageTitle = 'ChargeKita — Tambah Stasiun';
$activeNav = 'stasiun';

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-modal-stage" id="konten-utama">
    <section class="ws-modal" role="dialog" aria-modal="true" aria-labelledby="tambahStasiunTitle">
      <header class="ws-modal__head">
        <div>
          <p class="ws-modal__eyebrow">Master data / SPKLU &amp; Battery Swap</p>
          <h1 class="ws-modal__title" id="tambahStasiunTitle">Tambah stasiun</h1>
          <p class="ws-modal__sub">Lengkapi identitas stasiun dan titik koordinat GPS.</p>
        </div>
        <a class="ws-icon-btn" href="manajemen-stasiun.php" aria-label="Tutup">&times;</a>
      </header>

      <form class="ws-modal__body" id="tambahForm" novalidate>
        <div class="ws-field">
          <label class="ws-label" for="stationName">Nama stasiun *</label>
          <input
            class="ws-input"
            id="stationName"
            name="name"
            type="text"
            placeholder="Contoh: SPKLU Stasiun Lempuyangan"
            required
          />
        </div>

        <div class="ws-modal__row">
          <div class="ws-field">
            <label class="ws-label" for="stationLat">Latitude *</label>
            <input
              class="ws-input"
              id="stationLat"
              name="latitude"
              type="text"
              placeholder="-7.7903"
              required
            />
          </div>

          <div class="ws-field">
            <label class="ws-label" for="stationLng">Longitude *</label>
            <input
              class="ws-input"
              id="stationLng"
              name="longitude"
              type="text"
              placeholder="110.3756"
              required
            />
          </div>
        </div>

        <div class="ws-field">
          <label class="ws-label" for="stationPartner">Mitra lokasi</label>
          <input
            class="ws-input"
            id="stationPartner"
            name="partner"
            type="text"
            placeholder="Masukkan nama mitra atau wilayah"
          />
        </div>

        <p class="rl-alert rl-alert--warn" id="tambahError" role="alert" hidden>Nama dan koordinat wajib diisi.</p>
      </form>

      <footer class="ws-modal__foot">
        <a class="ws-btn ws-btn--outline" href="manajemen-stasiun.php">Batal</a>
        <button class="ws-btn ws-btn--primary" type="submit" form="tambahForm" id="saveStationBtn">Simpan stasiun</button>
      </footer>
    </section>
  </main>

  <script>
    (function () {
      const csrfMeta = document.querySelector('meta[name="csrf-token"]');
      const csrfToken = csrfMeta ? csrfMeta.getAttribute("content") : "";
      const form = document.getElementById("tambahForm");
      const nameInput = document.getElementById("stationName");
      const latInput = document.getElementById("stationLat");
      const lngInput = document.getElementById("stationLng");
      const partnerInput = document.getElementById("stationPartner");
      const errorEl = document.getElementById("tambahError");
      const saveBtn = document.getElementById("saveStationBtn");

      function setInvalid(el, bad) {
        el.classList.toggle("ws-input--error", bad);
      }

      [nameInput, latInput, lngInput].forEach(function (el) {
        el.addEventListener("input", function () {
          setInvalid(el, false);
          errorEl.hidden = true;
        });
      });

      form.addEventListener("submit", async function (event) {
        event.preventDefault();
        const name = nameInput.value.trim();
        const lat = latInput.value.trim();
        const lng = lngInput.value.trim();
        const partner = partnerInput.value.trim();

        const badName = !name;
        const badLat = !lat || Number.isNaN(Number(lat));
        const badLng = !lng || Number.isNaN(Number(lng));
        setInvalid(nameInput, badName);
        setInvalid(latInput, badLat);
        setInvalid(lngInput, badLng);

        if (badName || badLat || badLng) {
          errorEl.textContent = "Nama dan koordinat wajib diisi dengan angka yang valid.";
          errorEl.hidden = false;
          return;
        }

        saveBtn.disabled = true;
        saveBtn.textContent = "Menyimpan...";

        try {
          const res = await fetch("api/stations.php", {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              "X-CSRF-Token": csrfToken
            },
            body: JSON.stringify({ name: name, latitude: lat, longitude: lng, partner: partner })
          });
          const data = await res.json();
          if (!res.ok) {
            throw new Error(data.error || "Gagal menyimpan stasiun.");
          }
          window.location.href = "manajemen-stasiun.php?msg=added&code=" + encodeURIComponent(data.station.code);
        } catch (err) {
          errorEl.textContent = err.message || "Gagal menghubungi server.";
          errorEl.hidden = false;
          saveBtn.disabled = false;
          saveBtn.textContent = "Simpan stasiun";
        }
      });
    })();
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
