<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['OPERATOR_PUSAT']);
$csrfMetaToken = csrf_token();
$pageTitle = 'ChargeKita — Edit Stasiun';
$activeNav = 'stasiun';

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-modal-stage" id="konten-utama">
    <section class="ws-modal" role="dialog" aria-modal="true" aria-labelledby="editStasiunTitle">
      <header class="ws-modal__head">
        <div>
          <p class="ws-modal__eyebrow">Master data / Pembaruan unit</p>
          <h1 class="ws-modal__title" id="editStasiunTitle">Edit stasiun</h1>
          <p class="ws-modal__sub">Perbarui identitas stasiun dan titik koordinat GPS.</p>
        </div>
        <a class="ws-icon-btn" href="manajemen-stasiun.php" aria-label="Tutup">&times;</a>
      </header>

      <form class="ws-modal__body" id="editForm" action="manajemen-stasiun.php" method="get">
        <div class="ws-field">
          <label class="ws-label" for="editName">Nama stasiun *</label>
          <input
            class="ws-input"
            id="editName"
            name="name"
            type="text"
            value="SPKLU Ringroad Utara"
            required
          />
        </div>

        <div class="ws-modal__row">
          <div class="ws-field">
            <label class="ws-label" for="editLat">Latitude *</label>
            <input
              class="ws-input"
              id="editLat"
              name="latitude"
              type="text"
              value="-7.7584"
              required
            />
          </div>

          <div class="ws-field">
            <label class="ws-label" for="editLng">Longitude *</label>
            <input
              class="ws-input"
              id="editLng"
              name="longitude"
              type="text"
              value="110.3980"
              required
            />
          </div>
        </div>

        <div class="ws-field">
          <label class="ws-label" for="editPartner">Mitra lokasi</label>
          <input
            class="ws-input"
            id="editPartner"
            name="partner"
            type="text"
            value="Ringroad Utara"
          />
        </div>
      </form>

      <footer class="ws-modal__foot">
        <a class="ws-btn ws-btn--outline" href="manajemen-stasiun.php">Batal</a>
        <button class="ws-btn ws-btn--primary" type="submit" form="editForm" id="editSaveBtn">Simpan perubahan</button>
      </footer>
    </section>
  </main>

  <script>
    (function () {
      const csrfMeta = document.querySelector('meta[name="csrf-token"]');
      const csrfToken = csrfMeta ? csrfMeta.getAttribute("content") : "";
      const params = new URLSearchParams(window.location.search);
      const code = params.get("code") || "SPK-03";
      const form = document.getElementById("editForm");
      const nameInput = document.getElementById("editName");
      const latInput = document.getElementById("editLat");
      const lngInput = document.getElementById("editLng");
      const partnerInput = document.getElementById("editPartner");
      const saveBtn = document.getElementById("editSaveBtn");

      fetch("api/stations.php?code=" + encodeURIComponent(code))
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (data && data.station) {
            nameInput.value = data.station.name;
            latInput.value = data.station.latitude;
            lngInput.value = data.station.longitude;
            partnerInput.value = data.station.partner;
          }
        })
        .catch(function () {});

      form.addEventListener("submit", async function (event) {
        event.preventDefault();
        saveBtn.disabled = true;
        saveBtn.textContent = "Menyimpan...";
        try {
          const res = await fetch("api/stations.php", {
            method: "PUT",
            headers: {
              "Content-Type": "application/json",
              "X-CSRF-Token": csrfToken
            },
            body: JSON.stringify({
              code: code,
              name: nameInput.value.trim(),
              latitude: latInput.value.trim(),
              longitude: lngInput.value.trim(),
              partner: partnerInput.value.trim()
            })
          });
          if (!res.ok) throw new Error("Gagal memperbarui stasiun.");
          window.location.href = "manajemen-stasiun.php?msg=updated&code=" + encodeURIComponent(code);
        } catch (err) {
          saveBtn.disabled = false;
          saveBtn.textContent = "Simpan perubahan";
          alert(err.message);
        }
      });
    })();
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
