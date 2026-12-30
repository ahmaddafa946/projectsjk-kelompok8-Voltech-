<?php
declare(strict_types=1);

/**
 * ChargeKita — Komponen Dialog Reusable Siklus Tiket Gangguan
 * 1. Side Drawer: Buat & Edit Tiket Gangguan
 * 2. Modal: Penugasan Teknisi (Operator Pusat)
 * 3. Side Drawer: Update Penanganan Teknisi (Workflow Status + Foto Perbaikan)
 * 4. Modal: Detail Tiket Terstruktur + Pemisahan Tombol Aksi per Role
 */
$dialogUserRole = isset($authUser['role']) ? (string) $authUser['role'] : '';
?>
  <!-- 1. SIDE DRAWER: BUAT / EDIT TIKET GANGGUAN -->
  <div class="ck-overlay ck-overlay--drawer" id="ckTicketFormDrawer" hidden>
    <section class="ck-dialog ck-dialog--drawer" role="dialog" aria-modal="true" aria-labelledby="ckTicketDrawerTitle">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span><span id="ckTicketDrawerEyebrow">Pelaporan Insiden</span></span>
          <h2 class="ck-dialog__title" id="ckTicketDrawerTitle">Buat Tiket Gangguan</h2>
          <p class="ck-dialog__sub" id="ckTicketDrawerSub">Catat gangguan operasional SPKLU atau Battery Swap secara terverifikasi ke MariaDB.</p>
        </div>
        <button type="button" class="ck-dialog__close" data-ck-close="ckTicketFormDrawer" aria-label="Tutup formulir tiket">&times;</button>
      </header>

      <div class="ck-dialog__body">
        <form id="ckTicketForm" class="ck-form" enctype="multipart/form-data" novalidate>
          <div class="ck-form-alert" hidden></div>
          <input type="hidden" name="action" value="create" />
          <input type="hidden" name="gangguan_id" value="" />

          <div class="ck-form-section">
            <div class="ck-form-section__head">
              <h3 class="ck-form-section__title">Lokasi &amp; Klasifikasi</h3>
              <p class="ck-form-section__desc">Pilih titik fasilitas terdampak dan kategori teknis kendala.</p>
            </div>

            <div class="ck-field">
              <div class="ck-field__label-row">
                <label class="ck-field__label" for="ckTicketStasiun">Stasiun terdampak<span class="ck-req">*</span></label>
              </div>
              <select class="ck-select" id="ckTicketStasiun" name="stasiun_id" data-autofocus required>
                <option value="">Memuat daftar stasiun dari database...</option>
              </select>
              <p class="ck-field__error" hidden></p>
            </div>

            <div class="ck-form-grid">
              <div class="ck-field">
                <div class="ck-field__label-row">
                  <label class="ck-field__label" for="ckTicketKategori">Kategori gangguan<span class="ck-req">*</span></label>
                </div>
                <select class="ck-select" id="ckTicketKategori" name="kategori_gangguan" required>
                  <option value="Kelistrikan &amp; Daya">Kelistrikan &amp; Daya</option>
                  <option value="Konektor &amp; Kabel">Konektor &amp; Kabel</option>
                  <option value="Loker &amp; Modul Baterai">Loker &amp; Modul Baterai</option>
                  <option value="Jaringan &amp; Telemetri">Jaringan &amp; Telemetri</option>
                  <option value="Keamanan &amp; Fisik Unit">Keamanan &amp; Fisik Unit</option>
                  <option value="Lainnya">Lainnya</option>
                </select>
                <p class="ck-field__error" hidden></p>
              </div>

              <div class="ck-field">
                <div class="ck-field__label-row">
                  <label class="ck-field__label" for="ckTicketPrioritas">Prioritas penanganan<span class="ck-req">*</span></label>
                </div>
                <select class="ck-select" id="ckTicketPrioritas" name="prioritas" required>
                  <option value="SEDANG">Sedang — Penanganan terjadwal</option>
                  <option value="TINGGI">Tinggi — Mengganggu layanan</option>
                  <option value="KRITIS">Kritis — Unit lumpuh / darurat</option>
                  <option value="RENDAH">Rendah — Inspeksi ringan</option>
                </select>
                <p class="ck-field__error" hidden></p>
              </div>
            </div>
          </div>

          <div class="ck-form-section">
            <div class="ck-form-section__head">
              <h3 class="ck-form-section__title">Rincian Kendala</h3>
              <p class="ck-form-section__desc">Jelaskan gejala gangguan agar teknisi membawa peralatan yang tepat.</p>
            </div>

            <div class="ck-field">
              <div class="ck-field__label-row">
                <label class="ck-field__label" for="ckTicketJudul">Judul gangguan<span class="ck-req">*</span></label>
              </div>
              <input
                class="ck-input"
                id="ckTicketJudul"
                name="judul"
                type="text"
                maxlength="150"
                placeholder="Contoh: Tegangan panel distribusi turun pada konektor CCS2"
                required
              />
              <p class="ck-field__error" hidden></p>
            </div>

            <div class="ck-field">
              <div class="ck-field__label-row">
                <label class="ck-field__label" for="ckTicketDeskripsi">Deskripsi gangguan<span class="ck-req">*</span></label>
              </div>
              <textarea
                class="ck-textarea"
                id="ckTicketDeskripsi"
                name="deskripsi"
                rows="4"
                placeholder="Uraikan kronologi kejadian, kode indikator error pada layar unit, serta kondisi fisik di lokasi..."
                required
              ></textarea>
              <p class="ck-field__hint">Minimal 10 karakter. Pelapor dicatat otomatis berdasarkan sesi akun Anda.</p>
              <p class="ck-field__error" hidden></p>
            </div>
          </div>

          <?php if ($dialogUserRole === 'OPERATOR_PUSAT'): ?>
          <div class="ck-form-section" id="ckTicketEditAssignSection" hidden>
            <div class="ck-form-section__head">
              <h3 class="ck-form-section__title">Pengelolaan Penugasan (Operator)</h3>
              <p class="ck-form-section__desc">Opsional: sesuaikan teknisi bertugas langsung saat memperbarui laporan.</p>
            </div>
            <div class="ck-field">
              <label class="ck-field__label" for="ckTicketEditTeknisi">Teknisi bertugas</label>
              <select class="ck-select" id="ckTicketEditTeknisi" name="teknisi_id">
                <option value="0">— Belum ditugaskan —</option>
              </select>
            </div>
            <div class="ck-field">
              <label class="ck-field__label" for="ckTicketEditCatatanTugas">Catatan penugasan</label>
              <input class="ck-input" id="ckTicketEditCatatanTugas" name="catatan_penugasan" type="text" placeholder="Instruksi khusus bagi teknisi lapangan..." />
            </div>
          </div>
          <?php endif; ?>

          <div class="ck-form-section">
            <div class="ck-form-section__head">
              <h3 class="ck-form-section__title">Dokumentasi Visual</h3>
            </div>
            <div class="ck-field">
              <div class="ck-field__label-row">
                <span class="ck-field__label">Lampiran foto kondisi unit</span>
                <span class="ck-opt">Opsional</span>
              </div>
              <div class="ck-upload-zone" id="ckTicketUploadZone">
                <label class="ck-upload-zone__trigger" for="ckTicketFoto">
                  <span class="ck-upload-zone__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="17 8 12 3 7 8" /><line x1="12" y1="3" x2="12" y2="15" />
                    </svg>
                  </span>
                  <span class="ck-upload-zone__copy">
                    <strong>Pilih atau seret foto bukti gangguan</strong>
                    <span>Format JPG, PNG, atau WEBP &middot; Maksimum 5 MB</span>
                  </span>
                </label>
                <input class="ck-upload-zone__input" id="ckTicketFoto" name="lampiran_foto" type="file" accept="image/jpeg,image/png,image/webp" />
                <div class="ck-upload-preview" hidden>
                  <div class="ck-upload-preview__left">
                    <img class="ck-upload-preview__thumb" alt="Pratinjau lampiran" />
                    <span class="ck-upload-preview__name"></span>
                  </div>
                  <button type="button" class="ck-action-btn ck-action-btn--danger" data-upload-clear>Hapus</button>
                </div>
              </div>
              <p class="ck-field__error" hidden></p>
            </div>
          </div>
        </form>
      </div>

      <footer class="ck-dialog__foot">
        <div class="ck-dialog__foot-end">
          <button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-ck-close="ckTicketFormDrawer">Batal</button>
          <button type="submit" form="ckTicketForm" class="ws-btn ws-btn--primary ws-btn--sm" id="ckTicketSubmitBtn">Simpan Tiket</button>
        </div>
      </footer>
    </section>
  </div>

  <!-- 2. MODAL: PENUGASAN TEKNISI (OPERATOR PUSAT) -->
  <div class="ck-overlay" id="ckAssignModal" hidden>
    <section class="ck-dialog ck-dialog--modal" role="dialog" aria-modal="true" aria-labelledby="ckAssignModalTitle">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span>Disposisi Lapangan</span>
          <h2 class="ck-dialog__title" id="ckAssignModalTitle">Penugasan Teknisi</h2>
          <p class="ck-dialog__sub">Tetapkan teknisi aktif untuk menangani tiket gangguan ini.</p>
        </div>
        <button type="button" class="ck-dialog__close" data-ck-close="ckAssignModal" aria-label="Tutup modal penugasan">&times;</button>
      </header>

      <div class="ck-dialog__body">
        <div class="ck-summary-box">
          <div class="ck-summary-box__top">
            <span class="ws-code" id="ckAssignCode">TKT-000</span>
            <span id="ckAssignPrioBadge"></span>
          </div>
          <p class="ck-summary-box__title" id="ckAssignJudul">—</p>
          <p class="ck-summary-box__meta" id="ckAssignStasiun">—</p>
        </div>

        <form id="ckAssignForm" class="ck-form" novalidate>
          <div class="ck-form-alert" hidden></div>
          <input type="hidden" name="gangguan_id" value="" />

          <div class="ck-field">
            <div class="ck-field__label-row">
              <label class="ck-field__label" for="ckAssignTeknisi">Pilih teknisi aktif<span class="ck-req">*</span></label>
            </div>
            <select class="ck-select" id="ckAssignTeknisi" name="teknisi_id" data-autofocus required>
              <option value="">— Pilih teknisi lapangan —</option>
            </select>
            <p class="ck-field__error" hidden></p>
          </div>

          <div class="ck-field">
            <div class="ck-field__label-row">
              <label class="ck-field__label" for="ckAssignCatatan">Catatan penugasan</label>
              <span class="ck-opt">Opsional</span>
            </div>
            <textarea
              class="ck-textarea"
              id="ckAssignCatatan"
              name="catatan_penugasan"
              rows="3"
              placeholder="Contoh: Bawa modul pengunci loker cadangan &amp; multimeter termal..."
            ></textarea>
            <p class="ck-field__hint">Status tiket otomatis berubah menjadi DITUGASKAN dan tercatat di riwayat aktivitas.</p>
          </div>
        </form>
      </div>

      <footer class="ck-dialog__foot">
        <div class="ck-dialog__foot-end">
          <button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-ck-close="ckAssignModal">Batal</button>
          <button type="submit" form="ckAssignForm" class="ws-btn ws-btn--primary ws-btn--sm">Simpan Penugasan</button>
        </div>
      </footer>
    </section>
  </div>

  <!-- 3. SIDE DRAWER: UPDATE PENANGANAN TEKNISI -->
  <div class="ck-overlay ck-overlay--drawer" id="ckProgressDrawer" hidden>
    <section class="ck-dialog ck-dialog--drawer" role="dialog" aria-modal="true" aria-labelledby="ckProgressDrawerTitle">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span>Tindak Lanjut Lapangan</span>
          <h2 class="ck-dialog__title" id="ckProgressDrawerTitle">Update Penanganan Tiket</h2>
          <p class="ck-dialog__sub">Perbarui tahapan pengerjaan sesuai alur kerja operasional yang tervalidasi.</p>
        </div>
        <button type="button" class="ck-dialog__close" data-ck-close="ckProgressDrawer" aria-label="Tutup drawer penanganan">&times;</button>
      </header>

      <div class="ck-dialog__body">
        <div class="ck-summary-box">
          <div class="ck-summary-box__top">
            <span class="ws-code" id="ckProgCode">TKT-000</span>
            <span id="ckProgCurrentStatus"></span>
          </div>
          <p class="ck-summary-box__title" id="ckProgJudul">—</p>
          <p class="ck-summary-box__meta" id="ckProgStasiun">—</p>
        </div>

        <form id="ckProgressForm" class="ck-form" enctype="multipart/form-data" novalidate>
          <div class="ck-form-alert" hidden></div>
          <input type="hidden" name="action" value="progress" />
          <input type="hidden" name="gangguan_id" value="" />

          <div class="ck-field">
            <div class="ck-field__label-row">
              <label class="ck-field__label" for="ckProgStatus">Status penanganan berikutnya<span class="ck-req">*</span></label>
            </div>
            <select class="ck-select" id="ckProgStatus" name="status_penanganan" data-autofocus required></select>
            <p class="ck-field__hint">Alur resmi: MENUNGGU &rarr; DITUGASKAN &rarr; DIPROSES &rarr; SELESAI.</p>
            <p class="ck-field__error" hidden></p>
          </div>

          <div class="ck-field">
            <div class="ck-field__label-row">
              <label class="ck-field__label" for="ckProgPemeriksaan">Catatan pemeriksaan lapangan</label>
            </div>
            <textarea
              class="ck-textarea"
              id="ckProgPemeriksaan"
              name="catatan_pemeriksaan"
              rows="3"
              placeholder="Catat hasil pengukuran tegangan, kondisi komponen, atau alasan pengembalian tiket..."
            ></textarea>
            <p class="ck-field__error" hidden></p>
          </div>

          <div class="ck-field">
            <div class="ck-field__label-row">
              <label class="ck-field__label" for="ckProgTindakan">Tindakan perbaikan</label>
              <span class="ck-opt" id="ckProgTindakanReqHint">Wajib saat SELESAI</span>
            </div>
            <textarea
              class="ck-textarea"
              id="ckProgTindakan"
              name="tindakan_perbaikan"
              rows="3"
              placeholder="Jelaskan komponen yang diganti, kalibrasi yang dilakukan, dan hasil uji operasi..."
            ></textarea>
            <p class="ck-field__error" hidden></p>
          </div>

          <div class="ck-field">
            <div class="ck-field__label-row">
              <span class="ck-field__label">Lampiran foto hasil perbaikan</span>
              <span class="ck-opt">Opsional</span>
            </div>
            <div class="ck-upload-zone" id="ckProgressUploadZone">
              <label class="ck-upload-zone__trigger" for="ckProgFoto">
                <span class="ck-upload-zone__icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="3" /><circle cx="8.5" cy="8.5" r="1.5" /><polyline points="21 15 16 10 5 21" />
                  </svg>
                </span>
                <span class="ck-upload-zone__copy">
                  <strong>Unggah foto dokumentasi perbaikan</strong>
                  <span>Format JPG, PNG, atau WEBP &middot; Maksimum 5 MB</span>
                </span>
              </label>
              <input class="ck-upload-zone__input" id="ckProgFoto" name="lampiran_perbaikan" type="file" accept="image/jpeg,image/png,image/webp" />
              <div class="ck-upload-preview" hidden>
                <div class="ck-upload-preview__left">
                  <img class="ck-upload-preview__thumb" alt="Pratinjau foto perbaikan" />
                  <span class="ck-upload-preview__name"></span>
                </div>
                <button type="button" class="ck-action-btn ck-action-btn--danger" data-upload-clear>Hapus</button>
              </div>
            </div>
            <p class="ck-field__error" hidden></p>
          </div>
        </form>
      </div>

      <footer class="ck-dialog__foot">
        <div class="ck-dialog__foot-end">
          <button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-ck-close="ckProgressDrawer">Batal</button>
          <button type="submit" form="ckProgressForm" class="ws-btn ws-btn--primary ws-btn--sm">Simpan Progres</button>
        </div>
      </footer>
    </section>
  </div>

  <!-- 4. MODAL: DETAIL TIKET TERSTRUKTUR -->
  <div class="ck-overlay" id="ckTicketDetailModal" data-track-dirty="false" hidden>
    <section class="ck-dialog ck-dialog--modal ck-dialog--lg" role="dialog" aria-modal="true" aria-labelledby="ckDetailModalTitle">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span><span id="ckDetailCode">TKT-000</span></span>
          <h2 class="ck-dialog__title" id="ckDetailModalTitle">Detail Tiket Gangguan</h2>
          <p class="ck-dialog__sub" id="ckDetailStation">—</p>
        </div>
        <button type="button" class="ck-dialog__close" data-ck-close="ckTicketDetailModal" aria-label="Tutup detail tiket">&times;</button>
      </header>

      <div class="ck-dialog__body" id="ckTicketDetailBody"></div>

      <footer class="ck-dialog__foot" id="ckTicketDetailFoot"></footer>
    </section>
  </div>
