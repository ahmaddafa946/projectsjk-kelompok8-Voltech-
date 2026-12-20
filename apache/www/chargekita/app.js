(() => {
  const modal = document.querySelector("#ticket-modal");
  const noteField = document.querySelector("#repair-note");
  const closeButton = document.querySelector("#close-ticket");
  const repairForm = document.querySelector("#repair-form");
  const toast = document.querySelector("#toast");
  const noteHint = document.querySelector("#note-hint");
  const exampleNote = "Pasokan panel dipulihkan. Tegangan sudah stabil dan kedua konektor lolos pengujian.";
  let ticketStatus = "Ditugaskan";
  let previousFocus;
  let toastTimer;

  const closeModal = () => {
    modal.hidden = true;
    document.body.classList.remove("modal-open");
    if (previousFocus instanceof HTMLElement) previousFocus.focus();
  };

  const openModal = () => {
    if (ticketStatus === "Selesai") return;
    previousFocus = document.activeElement;
    modal.hidden = false;
    document.body.classList.add("modal-open");
    document.querySelector("#modal-close").focus();
  };

  const showToast = (title, message) => {
    document.querySelector("#toast-title").textContent = title;
    document.querySelector("#toast-message").textContent = message;
    window.clearTimeout(toastTimer);
    toast.hidden = false;
    toastTimer = window.setTimeout(() => { toast.hidden = true; }, 7000);
  };

  document.querySelectorAll('[data-ticket-action="open"]').forEach((button) => {
    button.addEventListener("click", openModal);
  });

  document.querySelector("#modal-close").addEventListener("click", closeModal);
  document.querySelector("#cancel-ticket").addEventListener("click", closeModal);
  document.querySelector("#toast-dismiss").addEventListener("click", () => {
    window.clearTimeout(toastTimer);
    toast.hidden = true;
  });
  modal.addEventListener("click", (event) => {
    if (event.target === modal) closeModal();
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && !modal.hidden) closeModal();
  });

  noteField.addEventListener("click", () => {
    if (!noteField.value.trim()) {
      noteField.value = exampleNote;
      noteField.dispatchEvent(new Event("input", { bubbles: true }));
    }
  });
  noteField.addEventListener("input", () => {
    noteField.setCustomValidity("");
    const hasNote = noteField.value.trim().length > 0;
    closeButton.disabled = ticketStatus === "Selesai" || !hasNote;
    noteHint.textContent = hasNote ? "Catatan siap disimpan." : "Klik kolom untuk mengisi contoh catatan pada demo.";
    noteHint.classList.toggle("ready", hasNote);
  });

  repairForm.addEventListener("submit", (event) => {
    event.preventDefault();
    const repairNote = noteField.value.trim();
    if (!repairNote || ticketStatus === "Selesai") {
      noteField.setCustomValidity(repairNote ? "" : "Catatan perbaikan wajib diisi.");
      noteField.reportValidity();
      return;
    }

    ticketStatus = "Selesai";
    document.querySelectorAll('[data-ticket-status="TKT-018"]').forEach((status) => {
      status.textContent = ticketStatus;
      status.classList.remove("status-assigned");
      status.classList.add("status-done");
    });
    document.querySelector("#count-assigned").textContent = "00";
    document.querySelector("#count-done").textContent = "03";
    document.querySelector('[data-ticket-action="open"]').textContent = "Lihat log →";
    document.querySelector('[data-ticket-action="open"]').dataset.ticketAction = "log";
    document.querySelector("#modal-status").textContent = ticketStatus;
    document.querySelector("#modal-status").classList.remove("status-assigned");
    document.querySelector("#modal-status").classList.add("status-done");
    document.querySelector("#repair-entry").textContent = repairNote;
    document.querySelector("#repair-time").textContent = new Intl.DateTimeFormat("id-ID", {
      timeZone: "Asia/Jakarta",
      hour: "2-digit",
      minute: "2-digit",
      hourCycle: "h23"
    }).format(new Date()) + " WIB";
    document.querySelector("#repair-timeline").hidden = false;
    closeButton.disabled = true;
    closeModal();
    showToast(
      "Tiket TKT-018 berhasil ditutup",
      "Catatan perbaikan telah disimpan. Lihat perubahan di log aktivitas operasional."
    );
  });

  document.querySelector('[data-ticket-action="open"]').addEventListener("click", (event) => {
    if (event.currentTarget.dataset.ticketAction === "log") {
      showToast("Log aktivitas operasional", noteField.value.trim());
    }
  });
})();
