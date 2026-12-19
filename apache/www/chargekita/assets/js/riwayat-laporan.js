'use strict';

(function initChargeKitaRiwayat() {
  /* 1. Mobile Sidebar Drawer */
  const sidebar = document.getElementById('operatorSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const openBtn = document.getElementById('sidebarOpenBtn');
  const closeBtn = document.getElementById('sidebarCloseBtn');

  function setSidebar(open) {
    if (!sidebar || !backdrop || !openBtn) return;
    sidebar.classList.toggle('is-open', open);
    backdrop.hidden = !open;
    openBtn.setAttribute('aria-expanded', String(open));
  }

  if (openBtn) openBtn.addEventListener('click', () => setSidebar(true));
  if (closeBtn) closeBtn.addEventListener('click', () => setSidebar(false));
  if (backdrop) backdrop.addEventListener('click', () => setSidebar(false));

  /* 2. Modal Helpers */
  const aktivitasModal = document.getElementById('aktivitasModal');
  const gangguanModal = document.getElementById('gangguanModal');

  function openModal(modal) {
    if (!modal) return;
    modal.hidden = false;
    const btn = modal.querySelector('button');
    if (btn) btn.focus();
  }

  function closeModal(modal) {
    if (!modal) return;
    modal.hidden = true;
  }

  document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.getAttribute('data-close-modal');
      if (id) closeModal(document.getElementById(id));
    });
  });

  [aktivitasModal, gangguanModal].forEach((modal) => {
    if (!modal) return;
    modal.addEventListener('click', (e) => {
      if (e.target === modal) closeModal(modal);
    });
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeModal(aktivitasModal);
      closeModal(gangguanModal);
      setSidebar(false);
    }
  });

  function setText(id, val) {
    const el = document.getElementById(id);
    if (el) el.textContent = val || '—';
  }

  /* 3. Detail Modal: Riwayat Aktivitas */
  function showAktivitasDetail(rawJson) {
    try {
      const data = JSON.parse(rawJson);
      setText('actId', data.id);
      setText('actIdVal', data.id);
      setText('actWaktu', data.waktu);
      setText('actPersonel', data.personel);
      setText('actPeran', data.peran);
      setText('actJenis', data.jenis);
      setText('actStasiun', data.stasiun);
      setText('actDetail', data.detail);
      openModal(aktivitasModal);
    } catch (_err) {
      // Abaikan payload rusak
    }
  }

  document.querySelectorAll('[data-open-aktivitas]').forEach((row) => {
    row.addEventListener('click', () => {
      showAktivitasDetail(row.getAttribute('data-open-aktivitas') || '{}');
    });
    row.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        showAktivitasDetail(row.getAttribute('data-open-aktivitas') || '{}');
      }
    });
  });

  /* 4. Detail Modal + 3-Step Timeline: Laporan Gangguan */
  document.querySelectorAll('[data-open-gangguan]').forEach((btn) => {
    btn.addEventListener('click', () => {
      try {
        const d = JSON.parse(btn.getAttribute('data-open-gangguan') || '{}');
        setText('gId', d.id);
        setText('gJudul', d.judul);
        setText('gDeskripsi', d.deskripsi);
        setText('gStasiun', d.stasiun);
        setText('gJenisStasiun', d.jenis_stasiun);
        setText('gPelapor', d.pelapor);
        setText('gTeknisi', d.teknisi);
        setText('gPrioritas', d.prioritas);
        setText('gStatus', d.status);

        setText('tlWaktuLapor', d.waktu_lapor || '—');
        setText('tlWaktuMulai', d.waktu_mulai || 'Proses penanganan belum dimulai');
        setText('tlWaktuSelesai', d.waktu_selesai || 'Penanganan belum selesai');

        const step2 = document.getElementById('tlStep2');
        const step3 = document.getElementById('tlStep3');
        if (step2) step2.classList.toggle('is-done', Boolean(d.waktu_mulai));
        if (step3) step3.classList.toggle('is-done', Boolean(d.waktu_selesai));

        openModal(gangguanModal);
      } catch (_err) {
        // Abaikan payload rusak
      }
    });
  });
})();
