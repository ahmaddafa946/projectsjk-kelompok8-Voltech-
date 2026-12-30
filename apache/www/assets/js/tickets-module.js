/**
 * ChargeKita — Reusable Incident Ticket Workflow Frontend Controller
 * Mengelola tabel tiket, KPI, filter, Detail Modal, Create/Edit Side Drawer,
 * Assign Teknisi Modal, dan Update Penanganan Teknisi Side Drawer.
 */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    var F = window.ChargeKitaForms;
    if (!F) return;

    var rootEl = document.querySelector("[data-ck-tickets-root]");
    var ticketForm = document.getElementById("ckTicketForm");
    var assignForm = document.getElementById("ckAssignForm");
    var progressForm = document.getElementById("ckProgressForm");

    if (!rootEl && !ticketForm) return;

    var state = {
      role: "",
      tickets: [],
      stations: [],
      technicians: [],
      categories: [],
      filterSearch: "",
      filterStatus: "",
      filterScope: "all"
    };

    var esc = F.escapeHtml;

    function statusBadgeHtml(status) {
      var st = String(status || "MENUNGGU").toUpperCase();
      var map = {
        MENUNGGU: { cls: "ck-status-badge--menunggu", label: "Menunggu" },
        DITUGASKAN: { cls: "ck-status-badge--ditugaskan", label: "Ditugaskan" },
        DIPROSES: { cls: "ck-status-badge--diproses", label: "Diproses" },
        SELESAI: { cls: "ck-status-badge--selesai", label: "Selesai" },
        DIBATALKAN: { cls: "ck-status-badge--dibatalkan", label: "Dibatalkan" }
      };
      var m = map[st] || map.MENUNGGU;
      return '<span class="ck-status-badge ' + m.cls + '"><span class="ck-status-badge__dot" aria-hidden="true"></span>' + esc(m.label) + "</span>";
    }

    function priorityBadgeHtml(prioritas) {
      var p = String(prioritas || "SEDANG").toUpperCase();
      var cls = "ws-badge--charging";
      var label = "Sedang";
      if (p === "TINGGI" || p === "KRITIS") {
        cls = "ws-badge--offline";
        label = p === "KRITIS" ? "Kritis" : "Tinggi";
      } else if (p === "RENDAH") {
        cls = "ws-badge--ready";
        label = "Rendah";
      }
      return '<span class="ws-badge ' + cls + '"><span class="ws-badge__dot" aria-hidden="true"></span>' + esc(label) + "</span>";
    }

    function statusOptionLabel(st) {
      return {
        MENUNGGU: "MENUNGGU — Kembalikan ke antrean operator",
        DITUGASKAN: "DITUGASKAN — Kembalikan ke tahap penugasan",
        DIPROSES: "DIPROSES — Sedang dalam pemeriksaan / perbaikan",
        SELESAI: "SELESAI — Perbaikan tuntas & unit terverifikasi",
        DIBATALKAN: "DIBATALKAN — Batalkan laporan tiket"
      }[st] || st;
    }

    function populateDropdowns() {
      var stSelect = document.getElementById("ckTicketStasiun");
      if (stSelect) {
        var stOpts = ['<option value="">— Pilih stasiun SPKLU / Battery Swap —</option>'];
        state.stations.forEach(function (s) {
          var badge = s.jenis_stasiun === "BATTERY_SWAP" ? "Battery Swap" : "SPKLU";
          stOpts.push(
            '<option value="' + esc(s.stasiun_id) + '">' +
            esc(s.nama_stasiun) + " (" + esc(badge) + " · " + esc(s.kota) + ")" +
            "</option>"
          );
        });
        stSelect.innerHTML = stOpts.join("");
      }

      var tekSelect = document.getElementById("ckAssignTeknisi");
      var editTekSelect = document.getElementById("ckTicketEditTeknisi");
      var tekOpts = ['<option value="">— Pilih teknisi lapangan aktif —</option>'];
      var editTekOpts = ['<option value="0">— Belum ditugaskan —</option>'];
      state.technicians.forEach(function (t) {
        var tel = t.no_telepon ? " · " + t.no_telepon : "";
        var optHtml = '<option value="' + esc(t.personel_id) + '">' + esc(t.nama_personel) + esc(tel) + "</option>";
        tekOpts.push(optHtml);
        editTekOpts.push(optHtml);
      });
      if (tekSelect) tekSelect.innerHTML = tekOpts.join("");
      if (editTekSelect) editTekSelect.innerHTML = editTekOpts.join("");
    }

    function updateKpis(summary) {
      var elOpen = document.getElementById("count-open");
      var elAssigned = document.getElementById("count-assigned");
      var elDone = document.getElementById("count-done");
      var elTotalPill = document.getElementById("ckTicketTotalPill");
      if (elOpen) elOpen.textContent = String(summary.open).padStart(2, "0");
      if (elAssigned) elAssigned.textContent = String(summary.in_progress).padStart(2, "0");
      if (elDone) elDone.textContent = String(summary.done).padStart(2, "0");
      if (elTotalPill) elTotalPill.textContent = summary.total + " tiket";
    }

    function getFilteredTickets() {
      var q = state.filterSearch.toLowerCase();
      return state.tickets.filter(function (t) {
        if (state.filterScope === "mine" && !t.assigned_to_me) return false;
        if (state.filterStatus && t.status_penanganan !== state.filterStatus) return false;
        if (q) {
          var hay = (
            t.kode_tiket + " " +
            t.judul + " " +
            t.nama_stasiun + " " +
            t.kategori_gangguan + " " +
            (t.nama_teknisi || "") + " " +
            t.nama_pelapor
          ).toLowerCase();
          if (hay.indexOf(q) === -1) return false;
        }
        return true;
      });
    }

    function renderTicketsTable() {
      var tbody = document.getElementById("ticket-rows");
      if (!tbody) return;

      var list = getFilteredTickets();
      var visibleEl = document.getElementById("visible-ticket-count");
      if (visibleEl) visibleEl.textContent = String(list.length);

      var priorityBanner = document.getElementById("ckPriorityBannerText");
      if (priorityBanner) {
        var urgent = state.tickets.find(function (t) {
          return (t.prioritas === "KRITIS" || t.prioritas === "TINGGI") && t.status_penanganan !== "SELESAI" && t.status_penanganan !== "DIBATALKAN";
        });
        priorityBanner.textContent = urgent
          ? urgent.kode_tiket + " · " + urgent.judul + " (" + urgent.nama_stasiun + ")"
          : "Seluruh tiket prioritas tinggi telah tertangani.";
      }

      if (list.length === 0) {
        tbody.innerHTML =
          '<tr><td colspan="6">' +
          '<div class="ws-empty" role="status">' +
          '<p class="ws-empty__title">Tidak ada tiket gangguan yang sesuai</p>' +
          '<p class="ws-empty__desc">Ubah filter pencarian atau tekan tombol + Buat Tiket Gangguan untuk mencatat laporan baru.</p>' +
          "</div></td></tr>";
        return;
      }

      tbody.innerHTML = list
        .map(function (t) {
          var actions = [
            '<button type="button" class="ck-action-btn" data-ticket-act="detail" data-id="' + t.gangguan_id + '">Detail</button>'
          ];
          if (t.can_edit) {
            actions.push('<button type="button" class="ck-action-btn" data-ticket-act="edit" data-id="' + t.gangguan_id + '">Edit</button>');
          }
          if (t.can_assign) {
            actions.push(
              '<button type="button" class="ck-action-btn" data-ticket-act="assign" data-id="' + t.gangguan_id + '">' +
              (t.teknisi_id ? "Ubah Teknisi" : "Assign") +
              "</button>"
            );
          }
          if (t.can_progress) {
            actions.push(
              '<button type="button" class="ck-action-btn ck-action-btn--primary" data-ticket-act="progress" data-id="' + t.gangguan_id + '">Update Status</button>'
            );
          }

          var tekLabel = t.nama_teknisi
            ? "<strong>" + esc(t.nama_teknisi) + "</strong>"
            : '<span style="color:var(--text-muted)">Belum ditugaskan</span>';

          return (
            '<tr data-ticket-id="' + t.gangguan_id + '">' +
            "<td>" +
            '<span class="ws-code">' + esc(t.kode_tiket) + "</span>" +
            '<span class="rl-cell-sub">' + esc(t.kategori_gangguan) + "</span>" +
            "</td>" +
            "<td>" +
            "<strong>" + esc(t.judul) + "</strong>" +
            '<span class="rl-cell-sub">' + esc(t.nama_stasiun) + " &middot; " + esc(t.waktu_lapor_wib || "") + "</span>" +
            "</td>" +
            "<td>" + priorityBadgeHtml(t.prioritas) + "</td>" +
            "<td>" + tekLabel + '<span class="rl-cell-sub">Pelapor: ' + esc(t.nama_pelapor) + "</span></td>" +
            "<td>" + statusBadgeHtml(t.status_penanganan) + "</td>" +
            '<td><div class="ck-row-actions">' + actions.join("") + "</div></td>" +
            "</tr>"
          );
        })
        .join("");
    }

    async function loadTickets() {
      try {
        var data = await F.apiRequest("api/tickets.php");
        state.role = data.role || "";
        state.tickets = Array.isArray(data.tickets) ? data.tickets : [];
        state.stations = Array.isArray(data.stations) ? data.stations : [];
        state.technicians = Array.isArray(data.technicians) ? data.technicians : [];
        state.categories = Array.isArray(data.categories) ? data.categories : [];

        populateDropdowns();
        if (data.summary) updateKpis(data.summary);
        renderTicketsTable();

        var dbPill = document.getElementById("ticketDbPill");
        var dbText = document.getElementById("ticketDbText");
        if (dbPill && dbText) {
          dbPill.className = "rl-db-pill is-ok";
          dbText.textContent = "MariaDB terhubung";
        }
      } catch (err) {
        F.toast("Gagal Memuat Tiket", err.message, "error");
      }
    }

    function findTicket(id) {
      var num = Number(id);
      return state.tickets.find(function (t) { return Number(t.gangguan_id) === num; }) || null;
    }

    // 1. Open Create / Edit Ticket Drawer
    function openCreateTicket(triggerEl) {
      if (!ticketForm) return;
      ticketForm.reset();
      var up = document.getElementById("ckTicketUploadZone");
      if (up && up._resetUpload) up._resetUpload();

      ticketForm.elements.action.value = "create";
      ticketForm.elements.gangguan_id.value = "";
      document.getElementById("ckTicketDrawerEyebrow").textContent = "Pelaporan Insiden";
      document.getElementById("ckTicketDrawerTitle").textContent = "Buat Tiket Gangguan";
      document.getElementById("ckTicketSubmitBtn").textContent = "Buat Tiket";

      var assignSec = document.getElementById("ckTicketEditAssignSection");
      if (assignSec) assignSec.hidden = true;

      F.open("ckTicketFormDrawer", { trigger: triggerEl });
    }

    function openEditTicket(ticket, triggerEl) {
      if (!ticketForm || !ticket) return;
      ticketForm.reset();
      var up = document.getElementById("ckTicketUploadZone");
      if (up && up._resetUpload) up._resetUpload();

      ticketForm.elements.action.value = "edit";
      ticketForm.elements.gangguan_id.value = String(ticket.gangguan_id);
      ticketForm.elements.stasiun_id.value = String(ticket.stasiun_id);
      ticketForm.elements.kategori_gangguan.value = ticket.kategori_gangguan || "Kelistrikan & Daya";
      ticketForm.elements.prioritas.value = ticket.prioritas || "SEDANG";
      ticketForm.elements.judul.value = ticket.judul || "";
      ticketForm.elements.deskripsi.value = ticket.deskripsi || "";

      var assignSec = document.getElementById("ckTicketEditAssignSection");
      if (assignSec) {
        assignSec.hidden = false;
        if (ticketForm.elements.teknisi_id) {
          ticketForm.elements.teknisi_id.value = String(ticket.teknisi_id || 0);
        }
        if (ticketForm.elements.catatan_penugasan) {
          ticketForm.elements.catatan_penugasan.value = ticket.catatan_penugasan || "";
        }
      }

      document.getElementById("ckTicketDrawerEyebrow").textContent = "Pembaruan Tiket · " + ticket.kode_tiket;
      document.getElementById("ckTicketDrawerTitle").textContent = "Edit Tiket Gangguan";
      document.getElementById("ckTicketSubmitBtn").textContent = "Simpan Perubahan";

      F.open("ckTicketFormDrawer", { trigger: triggerEl });
    }

    // 2. Open Assign Technician Modal
    function openAssignModal(ticket, triggerEl) {
      if (!assignForm || !ticket) return;
      assignForm.reset();
      assignForm.elements.gangguan_id.value = String(ticket.gangguan_id);
      assignForm.elements.teknisi_id.value = ticket.teknisi_id ? String(ticket.teknisi_id) : "";
      assignForm.elements.catatan_penugasan.value = ticket.catatan_penugasan || "";

      document.getElementById("ckAssignCode").textContent = ticket.kode_tiket;
      document.getElementById("ckAssignPrioBadge").innerHTML = priorityBadgeHtml(ticket.prioritas);
      document.getElementById("ckAssignJudul").textContent = ticket.judul;
      document.getElementById("ckAssignStasiun").textContent = ticket.nama_stasiun + " · " + ticket.kategori_gangguan;

      F.open("ckAssignModal", { trigger: triggerEl });
    }

    // 3. Open Update Penanganan Drawer
    function openProgressDrawer(ticket, triggerEl) {
      if (!progressForm || !ticket) return;
      progressForm.reset();
      var up = document.getElementById("ckProgressUploadZone");
      if (up && up._resetUpload) up._resetUpload();

      progressForm.elements.gangguan_id.value = String(ticket.gangguan_id);
      progressForm.elements.catatan_pemeriksaan.value = ticket.catatan_pemeriksaan || "";
      progressForm.elements.tindakan_perbaikan.value = ticket.tindakan_perbaikan || "";

      document.getElementById("ckProgCode").textContent = ticket.kode_tiket;
      document.getElementById("ckProgCurrentStatus").innerHTML = statusBadgeHtml(ticket.status_penanganan);
      document.getElementById("ckProgJudul").textContent = ticket.judul;
      document.getElementById("ckProgStasiun").textContent =
        ticket.nama_stasiun + (ticket.catatan_penugasan ? " · Instruksi: " + ticket.catatan_penugasan : "");

      var statusSel = document.getElementById("ckProgStatus");
      var allowed = Array.isArray(ticket.allowed_next_statuses) ? ticket.allowed_next_statuses : [];
      statusSel.innerHTML = allowed
        .map(function (st) {
          return '<option value="' + esc(st) + '">' + esc(statusOptionLabel(st)) + "</option>";
        })
        .join("");

      if (allowed.indexOf("SELESAI") !== -1 && ticket.status_penanganan === "DIPROSES") {
        statusSel.value = "SELESAI";
      } else if (allowed.indexOf("DIPROSES") !== -1) {
        statusSel.value = "DIPROSES";
      }

      F.open("ckProgressDrawer", { trigger: triggerEl });
    }

    // 4. Open Structured Detail Modal
    function openDetailModal(ticket, triggerEl) {
      if (!ticket) return;
      document.getElementById("ckDetailCode").textContent = ticket.kode_tiket + " · " + ticket.kategori_gangguan;
      document.getElementById("ckDetailModalTitle").textContent = ticket.judul;
      document.getElementById("ckDetailStation").textContent = ticket.nama_stasiun + " (" + ticket.kota + ")";

      var stages = ["MENUNGGU", "DITUGASKAN", "DIPROSES", "SELESAI"];
      var curIdx = stages.indexOf(ticket.status_penanganan);
      var stepperHtml =
        '<div class="ck-workflow-stepper" aria-label="Tahapan penanganan">' +
        stages
          .map(function (st, idx) {
            var cls = "ck-workflow-step";
            if (ticket.status_penanganan === "SELESAI" || (curIdx !== -1 && idx < curIdx)) {
              cls += " is-done";
            } else if (curIdx === idx) {
              cls += " is-current";
            }
            return (
              '<div class="' + cls + '">' +
              '<span class="ck-workflow-step__num">0' + (idx + 1) + "</span>" +
              '<span class="ck-workflow-step__label">' + esc(st) + "</span>" +
              "</div>"
            );
          })
          .join("") +
        "</div>";

      var photosHtml = "";
      if (ticket.lampiran_foto || ticket.lampiran_perbaikan) {
        var cards = [];
        if (ticket.lampiran_foto) {
          cards.push(
            '<figure class="ck-photo-card">' +
            '<a href="' + esc(ticket.lampiran_foto) + '" target="_blank" rel="noopener">' +
            '<img src="' + esc(ticket.lampiran_foto) + '" alt="Foto laporan awal" />' +
            "</a>" +
            "<figcaption><span>Foto Laporan Awal</span><span>Buka &nearr;</span></figcaption>" +
            "</figure>"
          );
        }
        if (ticket.lampiran_perbaikan) {
          cards.push(
            '<figure class="ck-photo-card">' +
            '<a href="' + esc(ticket.lampiran_perbaikan) + '" target="_blank" rel="noopener">' +
            '<img src="' + esc(ticket.lampiran_perbaikan) + '" alt="Foto hasil perbaikan" />' +
            "</a>" +
            "<figcaption><span>Foto Hasil Perbaikan</span><span>Buka &nearr;</span></figcaption>" +
            "</figure>"
          );
        }
        photosHtml = '<div class="ck-photo-grid">' + cards.join("") + "</div>";
      }

      var notesHtml =
        '<div class="ck-detail-note"><h4>Deskripsi Gangguan</h4><p>' + esc(ticket.deskripsi) + "</p></div>" +
        (ticket.catatan_penugasan
          ? '<div class="ck-detail-note"><h4>Catatan Penugasan Operator</h4><p>' + esc(ticket.catatan_penugasan) + "</p></div>"
          : "") +
        (ticket.catatan_pemeriksaan
          ? '<div class="ck-detail-note"><h4>Catatan Pemeriksaan Teknisi</h4><p>' + esc(ticket.catatan_pemeriksaan) + "</p></div>"
          : "") +
        (ticket.tindakan_perbaikan
          ? '<div class="ck-detail-note"><h4>Tindakan Perbaikan</h4><p>' + esc(ticket.tindakan_perbaikan) + "</p></div>"
          : "");

      document.getElementById("ckTicketDetailBody").innerHTML =
        stepperHtml +
        '<dl class="ck-detail-grid">' +
        '<div class="ck-detail-kv"><dt>Status &amp; Prioritas</dt><dd>' + statusBadgeHtml(ticket.status_penanganan) + " &nbsp; " + priorityBadgeHtml(ticket.prioritas) + "</dd></div>" +
        '<div class="ck-detail-kv"><dt>Stasiun &amp; Jenis</dt><dd>' + esc(ticket.nama_stasiun) + " (" + esc(ticket.jenis_stasiun) + ")</dd></div>" +
        '<div class="ck-detail-kv"><dt>Pelapor</dt><dd>' + esc(ticket.nama_pelapor) + "</dd></div>" +
        '<div class="ck-detail-kv"><dt>Teknisi Bertugas</dt><dd>' + esc(ticket.nama_teknisi || "Belum ditugaskan") + "</dd></div>" +
        '<div class="ck-detail-kv"><dt>Waktu Pelaporan</dt><dd>' + esc(ticket.waktu_lapor_wib || "—") + "</dd></div>" +
        '<div class="ck-detail-kv"><dt>Waktu Penugasan</dt><dd>' + esc(ticket.waktu_penugasan_wib || "—") + "</dd></div>" +
        '<div class="ck-detail-kv"><dt>Mulai Penanganan</dt><dd>' + esc(ticket.waktu_mulai_wib || "Belum dimulai") + "</dd></div>" +
        '<div class="ck-detail-kv"><dt>Waktu Selesai</dt><dd>' + esc(ticket.waktu_selesai_wib || "Belum selesai") + "</dd></div>" +
        "</dl>" +
        notesHtml +
        photosHtml;

      var footBtns = [];
      if (ticket.can_edit) {
        footBtns.push('<button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-detail-next="edit" data-id="' + ticket.gangguan_id + '">Edit Laporan</button>');
      }
      if (ticket.can_assign) {
        footBtns.push('<button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-detail-next="assign" data-id="' + ticket.gangguan_id + '">Assign Teknisi</button>');
      }
      if (ticket.can_progress) {
        footBtns.push('<button type="button" class="ws-btn ws-btn--primary ws-btn--sm" data-detail-next="progress" data-id="' + ticket.gangguan_id + '">Update Status</button>');
      }
      footBtns.push('<button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-ck-close="ckTicketDetailModal">Tutup</button>');

      document.getElementById("ckTicketDetailFoot").innerHTML = '<div class="ck-dialog__foot-end">' + footBtns.join("") + "</div>";
      F.open("ckTicketDetailModal", { trigger: triggerEl, trackDirty: false });
    }

    // Form Submissions
    if (ticketForm) {
      ticketForm.addEventListener("submit", async function (ev) {
        ev.preventDefault();
        F.clearFormErrors(ticketForm);

        var bad = false;
        if (!ticketForm.elements.stasiun_id.value) {
          F.setFieldError(ticketForm, "stasiun_id", "Pilih stasiun terdampak.");
          bad = true;
        }
        if (ticketForm.elements.judul.value.trim().length < 5) {
          F.setFieldError(ticketForm, "judul", "Judul gangguan minimal 5 karakter.");
          bad = true;
        }
        if (ticketForm.elements.deskripsi.value.trim().length < 10) {
          F.setFieldError(ticketForm, "deskripsi", "Deskripsi gangguan minimal 10 karakter.");
          bad = true;
        }
        if (bad) return;

        var fd = new FormData(ticketForm);
        F.setSubmitting(ticketForm, true, "Menyimpan tiket...");
        try {
          var res = await F.apiRequest("api/tickets.php", { method: "POST", body: fd });
          F.markClean(document.getElementById("ckTicketFormDrawer"));
          F.close("ckTicketFormDrawer", true);
          F.toast("Tiket Tersimpan", res.message || "Data tiket berhasil disimpan ke MariaDB.");
          await loadTickets();
        } catch (err) {
          F.applyServerErrors(ticketForm, err.errors, err.message);
        } finally {
          F.setSubmitting(ticketForm, false);
        }
      });
    }

    if (assignForm) {
      assignForm.addEventListener("submit", async function (ev) {
        ev.preventDefault();
        F.clearFormErrors(assignForm);
        if (!assignForm.elements.teknisi_id.value) {
          F.setFieldError(assignForm, "teknisi_id", "Pilih teknisi aktif yang ditugaskan.");
          return;
        }

        F.setSubmitting(assignForm, true, "Menugaskan...");
        try {
          var res = await F.apiRequest("api/tickets.php", {
            method: "POST",
            body: {
              action: "assign",
              gangguan_id: Number(assignForm.elements.gangguan_id.value),
              teknisi_id: Number(assignForm.elements.teknisi_id.value),
              catatan_penugasan: assignForm.elements.catatan_penugasan.value.trim()
            }
          });
          F.markClean(document.getElementById("ckAssignModal"));
          F.close("ckAssignModal", true);
          F.toast("Penugasan Berhasil", res.message);
          await loadTickets();
        } catch (err) {
          F.applyServerErrors(assignForm, err.errors, err.message);
        } finally {
          F.setSubmitting(assignForm, false);
        }
      });
    }

    if (progressForm) {
      progressForm.addEventListener("submit", async function (ev) {
        ev.preventDefault();
        F.clearFormErrors(progressForm);

        var nextSt = progressForm.elements.status_penanganan.value;
        if (nextSt === "SELESAI" && progressForm.elements.tindakan_perbaikan.value.trim().length < 5) {
          F.setFieldError(progressForm, "tindakan_perbaikan", "Tindakan perbaikan wajib diisi sebelum menyelesaikan tiket.");
          return;
        }
        if ((nextSt === "MENUNGGU" || nextSt === "DIBATALKAN") && progressForm.elements.catatan_pemeriksaan.value.trim().length < 5) {
          F.setFieldError(progressForm, "catatan_pemeriksaan", "Isi catatan alasan pengembalian atau pembatalan tiket.");
          return;
        }

        var fd = new FormData(progressForm);
        F.setSubmitting(progressForm, true, "Memperbarui...");
        try {
          var res = await F.apiRequest("api/tickets.php", { method: "POST", body: fd });
          F.markClean(document.getElementById("ckProgressDrawer"));
          F.close("ckProgressDrawer", true);
          F.toast("Progres Diperbarui", res.message);
          await loadTickets();
        } catch (err) {
          F.applyServerErrors(progressForm, err.errors, err.message);
        } finally {
          F.setSubmitting(progressForm, false);
        }
      });
    }

    // Event Delegation for Triggers & Filters
    document.addEventListener("click", function (e) {
      var createBtn = e.target.closest("[data-open-ticket-create]");
      if (createBtn) {
        e.preventDefault();
        openCreateTicket(createBtn);
        return;
      }

      var actBtn = e.target.closest("[data-ticket-act]");
      if (actBtn) {
        e.preventDefault();
        var t = findTicket(actBtn.getAttribute("data-id"));
        var act = actBtn.getAttribute("data-ticket-act");
        if (act === "detail") openDetailModal(t, actBtn);
        else if (act === "edit") openEditTicket(t, actBtn);
        else if (act === "assign") openAssignModal(t, actBtn);
        else if (act === "progress") openProgressDrawer(t, actBtn);
        return;
      }

      var detailNext = e.target.closest("[data-detail-next]");
      if (detailNext) {
        e.preventDefault();
        var t2 = findTicket(detailNext.getAttribute("data-id"));
        var mode = detailNext.getAttribute("data-detail-next");
        F.close("ckTicketDetailModal", true);
        setTimeout(function () {
          if (mode === "edit") openEditTicket(t2);
          else if (mode === "assign") openAssignModal(t2);
          else if (mode === "progress") openProgressDrawer(t2);
        }, 180);
        return;
      }

      var scopeTab = e.target.closest("[data-ticket-scope]");
      if (scopeTab) {
        state.filterScope = scopeTab.getAttribute("data-ticket-scope") || "all";
        document.querySelectorAll("[data-ticket-scope]").forEach(function (b) {
          var active = b === scopeTab;
          b.classList.toggle("is-active", active);
          b.setAttribute("aria-selected", active ? "true" : "false");
        });
        renderTicketsTable();
      }
    });

    var searchEl = document.getElementById("ckTicketSearch");
    if (searchEl) {
      searchEl.addEventListener("input", function () {
        state.filterSearch = searchEl.value.trim();
        renderTicketsTable();
      });
    }

    var statusFilterEl = document.getElementById("ckTicketStatusFilter");
    if (statusFilterEl) {
      statusFilterEl.addEventListener("change", function () {
        state.filterStatus = statusFilterEl.value;
        renderTicketsTable();
      });
    }

    // Operator Personel Management Strip (if present on tiket-gangguan.php)
    var addPersonelBtn = document.getElementById("btnAddPersonel");
    if (addPersonelBtn) {
      addPersonelBtn.addEventListener("click", function () {
        F.openPersonelModal("create", { peran: "TEKNISI" }, function () {
          loadTickets();
          loadPersonelDirectory();
        }, addPersonelBtn);
      });
    }

    async function loadPersonelDirectory() {
      var personelTbody = document.getElementById("ckPersonelRows");
      if (!personelTbody) return;
      try {
        var data = await F.apiRequest("api/personel_mitra.php");
        var rows = Array.isArray(data.personel) ? data.personel : [];
        var countEl = document.getElementById("ckPersonelCountPill");
        if (countEl) countEl.textContent = rows.length + " personel";

        personelTbody.innerHTML = rows
          .map(function (p) {
            var badge = Number(p.status_aktif) === 1
              ? '<span class="ws-badge ws-badge--ready"><span class="ws-badge__dot"></span>Aktif</span>'
              : '<span class="ws-badge ws-badge--offline"><span class="ws-badge__dot"></span>Nonaktif</span>';
            return (
              "<tr>" +
              '<td class="ws-code">PRS-' + String(p.personel_id).padStart(2, "0") + "</td>" +
              "<td><strong>" + esc(p.nama_personel) + "</strong></td>" +
              "<td>" + esc(p.peran) + "</td>" +
              "<td>" + esc(p.email) + (p.no_telepon ? ' <span class="rl-cell-sub">' + esc(p.no_telepon) + "</span>" : "") + "</td>" +
              "<td>" + badge + "</td>" +
              '<td><button type="button" class="ck-action-btn" data-edit-personel=\'' + esc(JSON.stringify(p)) + '\'>Edit</button></td>' +
              "</tr>"
            );
          })
          .join("");

        personelTbody.querySelectorAll("[data-edit-personel]").forEach(function (btn) {
          btn.addEventListener("click", function () {
            var pData = JSON.parse(btn.getAttribute("data-edit-personel"));
            F.openPersonelModal("edit", pData, function () {
              loadTickets();
              loadPersonelDirectory();
            }, btn);
          });
        });
      } catch (err) {}
    }

    loadTickets();
    loadPersonelDirectory();

    window.ChargeKitaTickets = {
      reload: loadTickets,
      openCreate: openCreateTicket
    };
  });
})();
