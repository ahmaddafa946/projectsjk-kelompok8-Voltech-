<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['OPERATOR_PUSAT']);
$csrfMetaToken = csrf_token();
$pageTitle = 'ChargeKita — Tambah Stasiun';
$activeNav = 'stasiun';

$mitraOptions = [];
$conn = chargekita_get_db_connection();
if ($conn['connected'] && $conn['pdo'] instanceof PDO) {
    $mitraOptions = $conn['pdo']->query('SELECT mitra_id, nama_mitra FROM mitra_lokasi ORDER BY mitra_id ASC')->fetchAll();
}

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-modal-stage" id="konten-utama">
    <section class="ck-dialog ck-dialog--modal ck-dialog--lg" role="dialog" aria-modal="true" aria-labelledby="tambahStasiunTitle" style="transform:none;">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span>Master Data / SPKLU &amp; Battery Swap</span>
          <h1 class="ck-dialog__title" id="tambahStasiunTitle">Tambah Stasiun Baru</h1>
          <p class="ck-dialog__sub">Lengkapi identitas stasiun, wilayah, koordinat GPS, status, dan mitra pemilik.</p>
        </div>
        <a class="ck-dialog__close" href="manajemen-stasiun.php" aria-label="Tutup">&times;</a>
      </header>

      <div class="ck-dialog__body">
        <form class="ck-form" id="tambahForm" novalidate>
          <div class="ck-form-alert" id="tambahError" hidden></div>

          <div class="ck-field">
            <label class="ck-field__label" for="stationName">Nama stasiun<span class="ck-req">*</span></label>
            <input class="ck-input" id="stationName" name="nama_stasiun" type="text" maxlength="120" placeholder="Contoh: SPKLU Stasiun Lempuyangan" required />
            <p class="ck-field__error" hidden></p>
          </div>

          <div class="ck-form-grid">
            <div class="ck-field">
              <label class="ck-field__label" for="stationCategory">Jenis fasilitas<span class="ck-req">*</span></label>
              <select class="ck-select" id="stationCategory" name="jenis_stasiun" required>
                <option value="SPKLU">SPKLU (Pengisian Daya)</option>
                <option value="BATTERY_SWAP">Battery Swap (Tukar Baterai)</option>
              </select>
            </div>

            <div class="ck-field">
              <label class="ck-field__label" for="stationMitra">Mitra pemilik<span class="ck-req">*</span></label>
              <select class="ck-select" id="stationMitra" name="mitra_id" required>
                <?php foreach ($mitraOptions as $m): ?>
                  <option value="<?= e((string) $m['mitra_id']) ?>"><?= e((string) $m['nama_mitra']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="ck-form-grid">
            <div class="ck-field">
              <label class="ck-field__label" for="stationKota">Kota atau wilayah<span class="ck-req">*</span></label>
              <select class="ck-select" id="stationKota" name="kota" required>
                <option value="Kota Yogyakarta">Kota Yogyakarta</option>
                <option value="Kabupaten Sleman">Kabupaten Sleman</option>
                <option value="Kabupaten Bantul">Kabupaten Bantul</option>
                <option value="Kabupaten Kulon Progo">Kabupaten Kulon Progo</option>
                <option value="Kabupaten Gunungkidul">Kabupaten Gunungkidul</option>
              </select>
            </div>

            <div class="ck-field">
              <label class="ck-field__label" for="stationCapacity">Spesifikasi / kapasitas</label>
              <input class="ck-input" id="stationCapacity" name="kapasitas" type="text" placeholder="CCS2 &amp; Type 2 (50 kW)" />
            </div>
          </div>

          <div class="ck-field">
            <label class="ck-field__label" for="stationAlamat">Alamat lengkap<span class="ck-req">*</span></label>
            <textarea class="ck-textarea" id="stationAlamat" name="alamat" rows="2" placeholder="Masukkan alamat lengkap titik fasilitas..." required></textarea>
            <p class="ck-field__error" hidden></p>
          </div>

          <div class="ck-form-grid">
            <div class="ck-field">
              <label class="ck-field__label" for="stationLat">Latitude<span class="ck-req">*</span></label>
              <input class="ck-input ck-input--mono" id="stationLat" name="latitude" type="text" placeholder="-7.790300" required />
              <p class="ck-field__error" hidden></p>
            </div>

            <div class="ck-field">
              <label class="ck-field__label" for="stationLng">Longitude<span class="ck-req">*</span></label>
              <input class="ck-input ck-input--mono" id="stationLng" name="longitude" type="text" placeholder="110.375600" required />
              <p class="ck-field__error" hidden></p>
            </div>
          </div>

          <div class="ck-form-grid">
            <div class="ck-field">
              <label class="ck-field__label" for="stationOp">Status operasional<span class="ck-req">*</span></label>
              <select class="ck-select" id="stationOp" name="status_operasional" required>
                <option value="AKTIF">AKTIF</option>
                <option value="PERAWATAN">PERAWATAN</option>
                <option value="OFFLINE">OFFLINE</option>
              </select>
            </div>

            <div class="ck-field">
              <label class="ck-field__label" for="stationAv">Status ketersediaan<span class="ck-req">*</span></label>
              <select class="ck-select" id="stationAv" name="status_ketersediaan" required>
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
          <button class="ws-btn ws-btn--primary ws-btn--sm" type="submit" form="tambahForm" id="saveStationBtn">Simpan Stasiun</button>
        </div>
      </footer>
    </section>
  </main>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      var F = window.ChargeKitaForms;
      var form = document.getElementById("tambahForm");
      form.addEventListener("submit", async function (event) {
        event.preventDefault();
        F.clearFormErrors(form);

        var nama = form.elements.nama_stasiun.value.trim();
        var alamat = form.elements.alamat.value.trim();
        var lat = form.elements.latitude.value.trim();
        var lng = form.elements.longitude.value.trim();

        var bad = false;
        if (nama.length < 3) {
          F.setFieldError(form, "nama_stasiun", "Nama stasiun wajib diisi minimal 3 karakter.");
          bad = true;
        }
        if (alamat.length < 4) {
          F.setFieldError(form, "alamat", "Alamat lengkap wajib diisi.");
          bad = true;
        }
        var fLat = Number(lat);
        var fLng = Number(lng);
        if (!lat || Number.isNaN(fLat) || fLat < -90 || fLat > 90) {
          F.setFieldError(form, "latitude", "Latitude harus angka desimal valid (-90 s/d 90).");
          bad = true;
        }
        if (!lng || Number.isNaN(fLng) || fLng < -180 || fLng > 180) {
          F.setFieldError(form, "longitude", "Longitude harus angka desimal valid (-180 s/d 180).");
          bad = true;
        }
        if (bad) return;

        F.setSubmitting(form, true, "Menyimpan...");
        try {
          var data = await F.apiRequest("api/stations.php", {
            method: "POST",
            body: {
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
          window.location.href = "manajemen-stasiun.php?msg=added&code=" + encodeURIComponent((data.station && data.station.code) || "");
        } catch (err) {
          F.applyServerErrors(form, err.errors, err.message);
          F.setSubmitting(form, false);
        }
      });
    });
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
