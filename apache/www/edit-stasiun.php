<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['OPERATOR_PUSAT']);
$csrfMetaToken = csrf_token();
$pageTitle = 'ChargeKita — Edit Stasiun';
$activeNav = 'stasiun';

$mitraOptions = [];
$conn = chargekita_get_db_connection();
if ($conn['connected'] && $conn['pdo'] instanceof PDO) {
    $mitraOptions = $conn['pdo']->query('SELECT mitra_id, nama_mitra FROM mitra_lokasi ORDER BY mitra_id ASC')->fetchAll();
}

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-modal-stage" id="konten-utama">
    <section class="ck-dialog ck-dialog--modal ck-dialog--lg" role="dialog" aria-modal="true" aria-labelledby="editStasiunTitle" style="transform:none;">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span>Master Data / Pembaruan Unit</span>
          <h1 class="ck-dialog__title" id="editStasiunTitle">Edit Data Stasiun</h1>
          <p class="ck-dialog__sub">Perbarui identitas fasilitas, wilayah, koordinat GPS, status operasional, dan mitra pemilik.</p>
        </div>
        <a class="ck-dialog__close" href="manajemen-stasiun.php" aria-label="Tutup">&times;</a>
      </header>

      <div class="ck-dialog__body">
        <form class="ck-form" id="editForm" novalidate>
          <div class="ck-form-alert" hidden></div>
          <input type="hidden" name="stasiun_id" id="editStasiunId" value="" />

          <div class="ck-field">
            <label class="ck-field__label" for="editName">Nama stasiun<span class="ck-req">*</span></label>
            <input class="ck-input" id="editName" name="nama_stasiun" type="text" maxlength="120" required />
            <p class="ck-field__error" hidden></p>
          </div>

          <div class="ck-form-grid">
            <div class="ck-field">
              <label class="ck-field__label" for="editCategory">Jenis fasilitas<span class="ck-req">*</span></label>
              <select class="ck-select" id="editCategory" name="jenis_stasiun" required>
                <option value="SPKLU">SPKLU (Pengisian Daya)</option>
                <option value="BATTERY_SWAP">Battery Swap (Tukar Baterai)</option>
              </select>
            </div>

            <div class="ck-field">
              <label class="ck-field__label" for="editMitra">Mitra pemilik<span class="ck-req">*</span></label>
              <select class="ck-select" id="editMitra" name="mitra_id" required>
                <?php foreach ($mitraOptions as $m): ?>
                  <option value="<?= e((string) $m['mitra_id']) ?>"><?= e((string) $m['nama_mitra']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="ck-form-grid">
            <div class="ck-field">
              <label class="ck-field__label" for="editKota">Kota atau wilayah<span class="ck-req">*</span></label>
              <select class="ck-select" id="editKota" name="kota" required>
                <option value="Kota Yogyakarta">Kota Yogyakarta</option>
                <option value="Kabupaten Sleman">Kabupaten Sleman</option>
                <option value="Kabupaten Bantul">Kabupaten Bantul</option>
                <option value="Kabupaten Kulon Progo">Kabupaten Kulon Progo</option>
                <option value="Kabupaten Gunungkidul">Kabupaten Gunungkidul</option>
              </select>
            </div>

            <div class="ck-field">
              <label class="ck-field__label" for="editCapacity">Spesifikasi / kapasitas</label>
              <input class="ck-input" id="editCapacity" name="kapasitas" type="text" />
            </div>
          </div>

          <div class="ck-field">
            <label class="ck-field__label" for="editAlamat">Alamat lengkap<span class="ck-req">*</span></label>
            <textarea class="ck-textarea" id="editAlamat" name="alamat" rows="2" required></textarea>
            <p class="ck-field__error" hidden></p>
          </div>

          <div class="ck-form-grid">
            <div class="ck-field">
              <label class="ck-field__label" for="editLat">Latitude<span class="ck-req">*</span></label>
              <input class="ck-input ck-input--mono" id="editLat" name="latitude" type="text" required />
              <p class="ck-field__error" hidden></p>
            </div>

            <div class="ck-field">
              <label class="ck-field__label" for="editLng">Longitude<span class="ck-req">*</span></label>
              <input class="ck-input ck-input--mono" id="editLng" name="longitude" type="text" required />
              <p class="ck-field__error" hidden></p>
            </div>
          </div>

          <div class="ck-form-grid">
            <div class="ck-field">
              <label class="ck-field__label" for="editOp">Status operasional<span class="ck-req">*</span></label>
              <select class="ck-select" id="editOp" name="status_operasional" required>
                <option value="AKTIF">AKTIF</option>
                <option value="PERAWATAN">PERAWATAN</option>
                <option value="OFFLINE">OFFLINE</option>
              </select>
            </div>

            <div class="ck-field">
              <label class="ck-field__label" for="editAv">Status ketersediaan<span class="ck-req">*</span></label>
              <select class="ck-select" id="editAv" name="status_ketersediaan" required>
                <option value="TERSEDIA">TERSEDIA</option>
                <option value="DIGUNAKAN">DIGUNAKAN</option>
                <option value="PERAWATAN">PERAWATAN</option>
                <option value="OFFLINE">OFFLINE</option>
              </select>
            </div>
          </div>
        </form>
      </div>

      <footer class="ck-dialog__foot">
        <div class="ck-dialog__foot-end">
          <a class="ws-btn ws-btn--outline ws-btn--sm" href="manajemen-stasiun.php">Batal</a>
          <button class="ws-btn ws-btn--primary ws-btn--sm" type="submit" form="editForm" id="editSaveBtn">Simpan Perubahan</button>
        </div>
      </footer>
    </section>
  </main>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      var F = window.ChargeKitaForms;
      var params = new URLSearchParams(window.location.search);
      var code = params.get("code") || "SPK-03";
      var stasiunId = params.get("stasiun_id") || "";
      var form = document.getElementById("editForm");

      var queryUrl = stasiunId
        ? "api/stations.php?stasiun_id=" + encodeURIComponent(stasiunId)
        : "api/stations.php?code=" + encodeURIComponent(code);

      F.apiRequest(queryUrl)
        .then(function (data) {
          var st = data.station;
          if (!st) return;
          form.elements.stasiun_id.value = st.stasiun_id || "";
          form.elements.nama_stasiun.value = st.nama_stasiun || st.name || "";
          form.elements.jenis_stasiun.value = st.jenis_stasiun || st.category || "SPKLU";
          if (st.mitra_id) form.elements.mitra_id.value = String(st.mitra_id);
          if (st.kota) form.elements.kota.value = st.kota;
          form.elements.kapasitas.value = st.kapasitas || st.capacity || "";
          form.elements.alamat.value = st.alamat || st.partner || "";
          form.elements.latitude.value = st.latitude != null ? String(st.latitude) : "";
          form.elements.longitude.value = st.longitude != null ? String(st.longitude) : "";
          if (st.status_operasional) form.elements.status_operasional.value = st.status_operasional;
          if (st.status_ketersediaan) form.elements.status_ketersediaan.value = st.status_ketersediaan;
        })
        .catch(function (err) {
          F.setFormAlert(form, err.message, "error");
        });

      form.addEventListener("submit", async function (event) {
        event.preventDefault();
        F.clearFormErrors(form);

        var nama = form.elements.nama_stasiun.value.trim();
        var alamat = form.elements.alamat.value.trim();
        var lat = form.elements.latitude.value.trim();
        var lng = form.elements.longitude.value.trim();

        if (nama.length < 3) {
          F.setFieldError(form, "nama_stasiun", "Nama stasiun minimal 3 karakter.");
          return;
        }

        F.setSubmitting(form, true, "Menyimpan...");
        try {
          await F.apiRequest("api/stations.php", {
            method: "PUT",
            body: {
              code: code,
              stasiun_id: form.elements.stasiun_id.value ? Number(form.elements.stasiun_id.value) : 0,
              nama_stasiun: nama,
              jenis_stasiun: form.elements.jenis_stasiun.value,
              mitra_id: Number(form.elements.mitra_id.value),
              kota: form.elements.kota.value,
              kapasitas: form.elements.kapasitas.value.trim(),
              alamat: alamat,
              latitude: lat,
              longitude: lng,
              status_operasional: form.elements.status_operasional.value,
              status_ketersediaan: form.elements.status_ketersediaan.value
            }
          });
          window.location.href = "manajemen-stasiun.php?msg=updated&code=" + encodeURIComponent(code);
        } catch (err) {
          F.applyServerErrors(form, err.errors, err.message);
          F.setSubmitting(form, false);
        }
      });
    });
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
