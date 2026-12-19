'use strict';

(function initRiwayatLaporan() {
  /* 1. Mobile Sidebar Drawer */
  const sidebar = document.getElementById('workspaceSidebar');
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

  /* 2. Overlay Modals: Pilih Periode (2:6333) & Filter Stasiun (2:6334) */
  const form = document.getElementById('reportFilterForm');
  const periodModal = document.getElementById('periodModal');
  const stationModal = document.getElementById('stationModal');
  const openPeriodBtn = document.getElementById('openPeriodModal');
  const openStationBtn = document.getElementById('openStationModal');

  const hiddenFrom = document.getElementById('hiddenDateFrom');
  const hiddenTo = document.getElementById('hiddenDateTo');
  const hiddenStation = document.getElementById('hiddenStasiunId');
  const modalFrom = document.getElementById('modalDateFrom');
  const modalTo = document.getElementById('modalDateTo');
  const periodError = document.getElementById('periodModalError');
  const applyPeriodBtn = document.getElementById('applyPeriodBtn');

  function openModal(modal) {
    if (!modal) return;
    modal.hidden = false;
    const focusable = modal.querySelector('button, input');
    if (focusable) focusable.focus();
  }

  function closeModal(modal) {
    if (!modal) return;
    modal.hidden = true;
  }

  if (openPeriodBtn) openPeriodBtn.addEventListener('click', () => openModal(periodModal));
  if (openStationBtn) openStationBtn.addEventListener('click', () => openModal(stationModal));

  document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-close-modal');
      if (targetId) closeModal(document.getElementById(targetId));
    });
  });

  [periodModal, stationModal].forEach((modal) => {
    if (!modal) return;
    modal.addEventListener('click', (event) => {
      if (event.target === modal) closeModal(modal);
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      closeModal(periodModal);
      closeModal(stationModal);
      setSidebar(false);
    }
  });

  /* Preset Periode (7, 30, 90 hari) */
  function toYmd(dateObj) {
    const y = dateObj.getFullYear();
    const m = String(dateObj.getMonth() + 1).padStart(2, '0');
    const d = String(dateObj.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
  }

  document.querySelectorAll('[data-preset-days]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const days = parseInt(btn.getAttribute('data-preset-days') || '30', 10);
      const end = new Date();
      const start = new Date();
      start.setDate(end.getDate() - (days - 1));
      if (modalFrom) modalFrom.value = toYmd(start);
      if (modalTo) modalTo.value = toYmd(end);
      if (periodError) periodError.hidden = true;
    });
  });

  if (applyPeriodBtn && form && hiddenFrom && hiddenTo && modalFrom && modalTo) {
    applyPeriodBtn.addEventListener('click', () => {
      const fromVal = modalFrom.value;
      const toVal = modalTo.value;
      if (!fromVal || !toVal) {
        if (periodError) {
          periodError.textContent = 'Tanggal awal dan tanggal akhir wajib diisi.';
          periodError.hidden = false;
        }
        return;
      }
      if (fromVal > toVal) {
        if (periodError) {
          periodError.textContent = 'Tanggal awal tidak boleh melebihi tanggal akhir.';
          periodError.hidden = false;
        }
        return;
      }
      hiddenFrom.value = fromVal;
      hiddenTo.value = toVal;
      closeModal(periodModal);
      form.submit();
    });
  }

  /* Pilihan Stasiun pada Overlay 2:6334 */
  document.querySelectorAll('[data-station-id]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!hiddenStation || !form) return;
      hiddenStation.value = btn.getAttribute('data-station-id') || '0';
      closeModal(stationModal);
      form.submit();
    });
  });
})();
