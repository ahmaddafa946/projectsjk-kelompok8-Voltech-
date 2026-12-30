/**
 * ChargeKita — Unified Modal, Side Drawer, Validation & Reusable Form Manager
 * Mendukung Focus Trap, Dirty-Form Protection, Upload Preview, CSRF Fetch,
 * serta Form Reusable Personel & Mitra Lokasi.
 */
(function () {
  "use strict";

  var activeStack = [];
  var snapshots = new Map();
  var returnFocusMap = new Map();
  var submittingSet = new Set();

  function getCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? String(meta.getAttribute("content") || "") : "";
  }

  function escapeHtml(str) {
    return String(str == null ? "" : str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function serializeFormState(overlayEl) {
    var form = overlayEl.querySelector("form");
    if (!form) return "";
    var parts = [];
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name || el.type === "hidden" || el.disabled) return;
      if (el.type === "file") {
        parts.push(el.name + "=" + (el.files && el.files.length ? el.files[0].name + ":" + el.files[0].size : ""));
      } else if (el.type === "checkbox" || el.type === "radio") {
        if (el.checked) parts.push(el.name + "=" + el.value);
      } else {
        parts.push(el.name + "=" + String(el.value || "").trim());
      }
    });
    return parts.join("&");
  }

  function markClean(overlayEl) {
    if (!overlayEl) return;
    snapshots.set(overlayEl.id, serializeFormState(overlayEl));
    hideUnsavedGuard(overlayEl);
  }

  function isDirty(overlayEl) {
    if (!overlayEl || overlayEl.getAttribute("data-track-dirty") === "false") return false;
    var form = overlayEl.querySelector("form");
    if (!form) return false;
    var initial = snapshots.has(overlayEl.id) ? snapshots.get(overlayEl.id) : "";
    return serializeFormState(overlayEl) !== initial;
  }

  function ensureUnsavedGuard(overlayEl) {
    var guard = overlayEl.querySelector(".ck-unsaved-guard");
    if (guard) return guard;
    var dialog = overlayEl.querySelector(".ck-dialog");
    var head = overlayEl.querySelector(".ck-dialog__head");
    if (!dialog || !head) return null;

    guard = document.createElement("div");
    guard.className = "ck-unsaved-guard";
    guard.hidden = true;
    guard.setAttribute("role", "alert");
    guard.innerHTML =
      '<span>Perubahan belum disimpan. Tutup formulir dan buang isian?</span>' +
      '<div class="ck-unsaved-guard__actions">' +
      '<button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-guard-stay>Lanjut mengisi</button>' +
      '<button type="button" class="ws-btn ws-btn--danger ws-btn--sm" data-guard-discard>Buang perubahan</button>' +
      "</div>";

    head.insertAdjacentElement("afterend", guard);

    guard.querySelector("[data-guard-stay]").addEventListener("click", function () {
      hideUnsavedGuard(overlayEl);
    });
    guard.querySelector("[data-guard-discard]").addEventListener("click", function () {
      close(overlayEl.id, true);
    });
    return guard;
  }

  function showUnsavedGuard(overlayEl) {
    var guard = ensureUnsavedGuard(overlayEl);
    if (!guard) return;
    guard.hidden = false;
    var stayBtn = guard.querySelector("[data-guard-stay]");
    if (stayBtn) stayBtn.focus();
  }

  function hideUnsavedGuard(overlayEl) {
    var guard = overlayEl ? overlayEl.querySelector(".ck-unsaved-guard") : null;
    if (guard) guard.hidden = true;
  }

  function getFocusableElements(container) {
    return Array.prototype.slice.call(
      container.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
      )
    ).filter(function (el) {
      return el.offsetParent !== null && !el.closest("[hidden]");
    });
  }

  function open(overlayId, options) {
    var opts = options || {};
    var overlayEl = typeof overlayId === "string" ? document.getElementById(overlayId) : overlayId;
    if (!overlayEl) return;

    var trigger = opts.trigger || document.activeElement;
    if (trigger && typeof trigger.focus === "function") {
      returnFocusMap.set(overlayEl.id, trigger);
    }

    hideUnsavedGuard(overlayEl);
    var form = overlayEl.querySelector("form");
    if (form && opts.resetErrors !== false) {
      clearFormErrors(form);
    }

    overlayEl.hidden = false;
    document.body.classList.add("ck-overlay-open");

    requestAnimationFrame(function () {
      overlayEl.classList.add("is-open");
      if (opts.trackDirty !== false) {
        markClean(overlayEl);
      }
      var autoTarget =
        overlayEl.querySelector("[data-autofocus]") ||
        overlayEl.querySelector("form input:not([type='hidden']):not([readonly]):not([disabled]), form select:not([disabled]), form textarea:not([disabled])") ||
        overlayEl.querySelector(".ck-dialog__close");
      if (autoTarget && typeof autoTarget.focus === "function") {
        autoTarget.focus();
      }
    });

    if (activeStack.indexOf(overlayEl.id) === -1) {
      activeStack.push(overlayEl.id);
    }
  }

  function close(overlayId, force) {
    var overlayEl = typeof overlayId === "string" ? document.getElementById(overlayId) : overlayId;
    if (!overlayEl || overlayEl.hidden) return;

    if (submittingSet.has(overlayEl.id) && !force) {
      return;
    }

    if (!force && isDirty(overlayEl)) {
      showUnsavedGuard(overlayEl);
      return;
    }

    hideUnsavedGuard(overlayEl);
    overlayEl.classList.remove("is-open");

    var idx = activeStack.indexOf(overlayEl.id);
    if (idx !== -1) activeStack.splice(idx, 1);

    setTimeout(function () {
      overlayEl.hidden = true;
      if (activeStack.length === 0) {
        document.body.classList.remove("ck-overlay-open");
      }
      var prev = returnFocusMap.get(overlayEl.id);
      if (prev && typeof prev.focus === "function" && document.contains(prev)) {
        prev.focus();
      }
    }, 170);
  }

  // Global Keyboard Focus Trap & ESC Handler
  document.addEventListener("keydown", function (e) {
    if (activeStack.length === 0) return;
    var topId = activeStack[activeStack.length - 1];
    var overlayEl = document.getElementById(topId);
    if (!overlayEl || overlayEl.hidden) return;

    if (e.key === "Escape") {
      e.preventDefault();
      close(topId, false);
      return;
    }

    if (e.key === "Tab") {
      var dialog = overlayEl.querySelector(".ck-dialog") || overlayEl;
      var focusables = getFocusableElements(dialog);
      if (focusables.length === 0) return;
      var first = focusables[0];
      var last = focusables[focusables.length - 1];

      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }
  });

  // Global Delegated Close & Backdrop Click
  document.addEventListener("click", function (e) {
    var closeBtn = e.target.closest("[data-ck-close]");
    if (closeBtn) {
      var targetId = closeBtn.getAttribute("data-ck-close");
      if (targetId) {
        e.preventDefault();
        close(targetId, false);
      } else {
        var parentOverlay = closeBtn.closest(".ck-overlay");
        if (parentOverlay) {
          e.preventDefault();
          close(parentOverlay.id, false);
        }
      }
      return;
    }

    if (e.target.classList && e.target.classList.contains("ck-overlay")) {
      if (e.target.getAttribute("data-backdrop-close") !== "false") {
        close(e.target.id, false);
      }
    }
  });

  // Inline Validation Helpers
  function clearFormErrors(formEl) {
    if (!formEl) return;
    formEl.querySelectorAll(".ck-field.is-invalid").forEach(function (f) {
      f.classList.remove("is-invalid");
    });
    formEl.querySelectorAll(".ck-field__error").forEach(function (err) {
      err.textContent = "";
      err.hidden = true;
    });
    var alertBox = formEl.querySelector(".ck-form-alert");
    if (alertBox) {
      alertBox.textContent = "";
      alertBox.hidden = true;
      alertBox.classList.remove("ck-form-alert--ok");
    }
  }

  function setFieldError(formEl, fieldName, message) {
    if (!formEl || !fieldName) return;
    var input = formEl.elements[fieldName] || formEl.querySelector('[name="' + fieldName + '"]');
    if (!input) return;
    var fieldWrap = input.closest(".ck-field");
    if (!fieldWrap) return;
    fieldWrap.classList.add("is-invalid");
    var errEl = fieldWrap.querySelector(".ck-field__error");
    if (!errEl) {
      errEl = document.createElement("p");
      errEl.className = "ck-field__error";
      errEl.setAttribute("role", "alert");
      fieldWrap.appendChild(errEl);
    }
    errEl.textContent = message;
    errEl.hidden = false;
  }

  function applyServerErrors(formEl, errorsMap, fallbackMessage) {
    if (!formEl) return;
    if (errorsMap && typeof errorsMap === "object") {
      Object.keys(errorsMap).forEach(function (key) {
        setFieldError(formEl, key, String(errorsMap[key]));
      });
    }
    if (fallbackMessage) {
      setFormAlert(formEl, fallbackMessage, "error");
    }
  }

  function setFormAlert(formEl, message, tone) {
    if (!formEl) return;
    var alertBox = formEl.querySelector(".ck-form-alert");
    if (!alertBox) {
      alertBox = document.createElement("div");
      alertBox.className = "ck-form-alert";
      alertBox.setAttribute("role", "alert");
      formEl.insertBefore(alertBox, formEl.firstChild);
    }
    alertBox.classList.toggle("ck-form-alert--ok", tone === "ok");
    alertBox.textContent = message;
    alertBox.hidden = !message;
  }

  // Clear single-field error automatically on user input
  document.addEventListener("input", function (e) {
    var fieldWrap = e.target && e.target.closest ? e.target.closest(".ck-field.is-invalid") : null;
    if (fieldWrap) {
      fieldWrap.classList.remove("is-invalid");
      var errEl = fieldWrap.querySelector(".ck-field__error");
      if (errEl) errEl.hidden = true;
    }
  });

  function setSubmitting(formEl, isSubmitting, loadingLabel) {
    if (!formEl) return;
    var overlay = formEl.closest(".ck-overlay");
    var dialog = formEl.closest(".ck-dialog") || formEl.parentElement;
    var submitBtn =
      (dialog && dialog.querySelector('button[type="submit"][form="' + formEl.id + '"]')) ||
      formEl.querySelector('button[type="submit"]');

    if (overlay) {
      if (isSubmitting) submittingSet.add(overlay.id);
      else submittingSet.delete(overlay.id);
    }

    if (!submitBtn) return;
    if (isSubmitting) {
      if (!submitBtn.hasAttribute("data-orig-html")) {
        submitBtn.setAttribute("data-orig-html", submitBtn.innerHTML);
      }
      submitBtn.disabled = true;
      submitBtn.classList.add("is-loading");
      submitBtn.innerHTML =
        '<span class="ck-btn-spinner" aria-hidden="true"></span><span>' +
        escapeHtml(loadingLabel || "Menyimpan...") +
        "</span>";
    } else {
      submitBtn.disabled = false;
      submitBtn.classList.remove("is-loading");
      if (submitBtn.hasAttribute("data-orig-html")) {
        submitBtn.innerHTML = submitBtn.getAttribute("data-orig-html");
      }
    }
  }

  // Upload Dropzone Initializer
  function bindUploadZone(zoneEl) {
    if (!zoneEl || zoneEl.getAttribute("data-bound") === "1") return;
    zoneEl.setAttribute("data-bound", "1");

    var input = zoneEl.querySelector('input[type="file"]');
    var preview = zoneEl.querySelector(".ck-upload-preview");
    var thumb = zoneEl.querySelector(".ck-upload-preview__thumb");
    var nameEl = zoneEl.querySelector(".ck-upload-preview__name");
    var clearBtn = zoneEl.querySelector("[data-upload-clear]");

    function resetPreview() {
      if (input) input.value = "";
      if (preview) preview.hidden = true;
      if (thumb) thumb.removeAttribute("src");
      if (nameEl) nameEl.textContent = "";
    }

    function handleFile(file) {
      if (!file) {
        resetPreview();
        return;
      }
      var validTypes = ["image/jpeg", "image/png", "image/webp"];
      var formEl = zoneEl.closest("form");
      if (validTypes.indexOf(file.type) === -1) {
        resetPreview();
        if (formEl && input) {
          setFieldError(formEl, input.name, "Format gambar harus JPG, PNG, atau WEBP.");
        }
        return;
      }
      if (file.size > 5 * 1024 * 1024) {
        resetPreview();
        if (formEl && input) {
          setFieldError(formEl, input.name, "Ukuran foto melebihi batas maksimum 5 MB.");
        }
        return;
      }
      if (nameEl) {
        var kb = Math.max(1, Math.round(file.size / 1024));
        nameEl.textContent = file.name + " (" + kb + " KB)";
      }
      if (thumb) {
        var reader = new FileReader();
        reader.onload = function (ev) {
          thumb.src = String(ev.target.result || "");
        };
        reader.readAsDataURL(file);
      }
      if (preview) preview.hidden = false;
    }

    if (input) {
      input.addEventListener("change", function () {
        handleFile(input.files && input.files[0] ? input.files[0] : null);
      });
    }

    if (clearBtn) {
      clearBtn.addEventListener("click", function (e) {
        e.preventDefault();
        resetPreview();
      });
    }

    ["dragenter", "dragover"].forEach(function (evName) {
      zoneEl.addEventListener(evName, function (e) {
        e.preventDefault();
        zoneEl.classList.add("is-dragover");
      });
    });
    ["dragleave", "drop"].forEach(function (evName) {
      zoneEl.addEventListener(evName, function (e) {
        e.preventDefault();
        zoneEl.classList.remove("is-dragover");
      });
    });
    zoneEl.addEventListener("drop", function (e) {
      var files = e.dataTransfer && e.dataTransfer.files;
      if (files && files.length && input) {
        try {
          var dt = new DataTransfer();
          dt.items.add(files[0]);
          input.files = dt.files;
        } catch (err) {}
        handleFile(files[0]);
      }
    });

    zoneEl._resetUpload = resetPreview;
  }

  function initAllUploadZones(root) {
    (root || document).querySelectorAll(".ck-upload-zone").forEach(bindUploadZone);
  }

  // Toast Notification Manager
  function toast(title, message, tone) {
    var stack = document.getElementById("ckToastStack");
    if (!stack) {
      stack = document.createElement("div");
      stack.id = "ckToastStack";
      stack.className = "ck-toast-stack";
      stack.setAttribute("role", "status");
      stack.setAttribute("aria-live", "polite");
      document.body.appendChild(stack);
    }

    var item = document.createElement("div");
    item.className = "ck-toast" + (tone === "error" ? " ck-toast--error" : "");
    item.innerHTML =
      '<span class="ck-toast__badge" aria-hidden="true">' +
      (tone === "error" ? "!" : "&#10003;") +
      "</span>" +
      '<div class="ck-toast__copy">' +
      "<strong>" +
      escapeHtml(title || "Berhasil") +
      "</strong>" +
      (message ? "<span>" + escapeHtml(message) + "</span>" : "") +
      "</div>" +
      '<button type="button" class="ck-toast__close" aria-label="Tutup notifikasi">&times;</button>';

    stack.appendChild(item);

    var remove = function () {
      if (item.parentNode) item.parentNode.removeChild(item);
    };
    item.querySelector(".ck-toast__close").addEventListener("click", remove);
    setTimeout(remove, 4800);
  }

  // Unified API Request Helper (JSON or FormData + CSRF)
  async function apiRequest(url, options) {
    var opts = options || {};
    var method = opts.method || "GET";
    var headers = Object.assign({ Accept: "application/json" }, opts.headers || {});
    var token = getCsrfToken();
    if (token && method !== "GET") {
      headers["X-CSRF-Token"] = token;
    }

    var body = opts.body;
    if (body && !(body instanceof FormData) && typeof body === "object") {
      headers["Content-Type"] = "application/json";
      body = JSON.stringify(body);
    }

    var res = await fetch(url, {
      method: method,
      headers: headers,
      body: method === "GET" ? undefined : body,
      credentials: "same-origin"
    });

    var json = {};
    try {
      json = await res.json();
    } catch (e) {
      json = {};
    }

    if (!res.ok || json.ok === false || json.success === false) {
      var err = new Error(json.error || json.message || "Permintaan tidak dapat diproses.");
      err.status = res.status;
      err.errors = json.errors || null;
      err.payload = json;
      throw err;
    }
    return json;
  }

  // =========================================================================
  // REUSABLE MITRA LOKASI & PERSONEL MODAL FORMS (REQUIREMENT 9)
  // =========================================================================
  var mitraSaveCallback = null;
  var personelSaveCallback = null;

  function ensureMitraModal() {
    var el = document.getElementById("ckGlobalMitraModal");
    if (el) return el;
    el = document.createElement("div");
    el.id = "ckGlobalMitraModal";
    el.className = "ck-overlay";
    el.hidden = true;
    el.innerHTML =
      '<section class="ck-dialog ck-dialog--modal" role="dialog" aria-modal="true" aria-labelledby="ckMitraModalTitle">' +
      '  <header class="ck-dialog__head">' +
      '    <div>' +
      '      <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span>Data Kemitraan</span>' +
      '      <h2 class="ck-dialog__title" id="ckMitraModalTitle">Formulir Mitra Lokasi</h2>' +
      '      <p class="ck-dialog__sub">Kelola identitas properti, kontak operasional, dan alamat mitra.</p>' +
      "    </div>" +
      '    <button type="button" class="ck-dialog__close" data-ck-close="ckGlobalMitraModal" aria-label="Tutup">&times;</button>' +
      "  </header>" +
      '  <div class="ck-dialog__body">' +
      '    <form id="ckGlobalMitraForm" class="ck-form" novalidate>' +
      '      <div class="ck-form-alert" hidden></div>' +
      '      <input type="hidden" name="mitra_id" value="" />' +
      '      <input type="hidden" name="action" value="create" />' +
      '      <div class="ck-field">' +
      '        <div class="ck-field__label-row"><label class="ck-field__label" for="ckMitraNama">Nama mitra lokasi<span class="ck-req">*</span></label></div>' +
      '        <input class="ck-input" id="ckMitraNama" name="nama_mitra" type="text" maxlength="120" placeholder="Contoh: Mitra Kawasan Bandara YIA" required />' +
      '        <p class="ck-field__error" hidden></p>' +
      "      </div>" +
      '      <div class="ck-form-grid">' +
      '        <div class="ck-field">' +
      '          <div class="ck-field__label-row"><label class="ck-field__label" for="ckMitraJenis">Jenis properti</label><span class="ck-opt">Opsional</span></div>' +
      '          <input class="ck-input" id="ckMitraJenis" name="jenis_mitra" type="text" maxlength="40" placeholder="Pusat Perbelanjaan / Komersial" />' +
      '          <p class="ck-field__error" hidden></p>' +
      "        </div>" +
      '        <div class="ck-field">' +
      '          <div class="ck-field__label-row"><label class="ck-field__label" for="ckMitraKontak">Nomor kontak</label><span class="ck-opt">Opsional</span></div>' +
      '          <input class="ck-input" id="ckMitraKontak" name="kontak_mitra" type="text" maxlength="30" placeholder="0274-5501xx" />' +
      '          <p class="ck-field__error" hidden></p>' +
      "        </div>" +
      "      </div>" +
      '      <div class="ck-field">' +
      '        <div class="ck-field__label-row"><label class="ck-field__label" for="ckMitraEmail">Email korespondensi</label><span class="ck-opt">Opsional</span></div>' +
      '        <input class="ck-input" id="ckMitraEmail" name="email_mitra" type="email" maxlength="120" placeholder="mitra.lokasi@chargekita.id" />' +
      '        <p class="ck-field__error" hidden></p>' +
      "      </div>" +
      '      <div class="ck-field">' +
      '        <div class="ck-field__label-row"><label class="ck-field__label" for="ckMitraAlamat">Alamat kantor / properti</label><span class="ck-opt">Opsional</span></div>' +
      '        <textarea class="ck-textarea" id="ckMitraAlamat" name="alamat_kantor" rows="2" placeholder="Masukkan alamat lengkap properti mitra di D.I. Yogyakarta..."></textarea>' +
      '        <p class="ck-field__error" hidden></p>' +
      "      </div>" +
      "    </form>" +
      "  </div>" +
      '  <footer class="ck-dialog__foot">' +
      '    <div class="ck-dialog__foot-end">' +
      '      <button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-ck-close="ckGlobalMitraModal">Batal</button>' +
      '      <button type="submit" form="ckGlobalMitraForm" class="ws-btn ws-btn--primary ws-btn--sm">Simpan Mitra</button>' +
      "    </div>" +
      "  </footer>" +
      "</section>";

    document.body.appendChild(el);

    var form = el.querySelector("#ckGlobalMitraForm");
    form.addEventListener("submit", async function (ev) {
      ev.preventDefault();
      clearFormErrors(form);
      var nama = form.elements.nama_mitra.value.trim();
      if (nama.length < 3) {
        setFieldError(form, "nama_mitra", "Nama mitra wajib diisi minimal 3 karakter.");
        return;
      }

      setSubmitting(form, true, "Menyimpan...");
      try {
        var payload = {
          entity: "mitra",
          action: form.elements.action.value,
          mitra_id: form.elements.mitra_id.value ? Number(form.elements.mitra_id.value) : 0,
          nama_mitra: nama,
          jenis_mitra: form.elements.jenis_mitra.value.trim(),
          kontak_mitra: form.elements.kontak_mitra.value.trim(),
          email_mitra: form.elements.email_mitra.value.trim(),
          alamat_kantor: form.elements.alamat_kantor.value.trim()
        };
        var res = await apiRequest("api/personel_mitra.php", { method: "POST", body: payload });
        markClean(el);
        close("ckGlobalMitraModal", true);
        toast("Data Mitra Tersimpan", res.message || "Informasi mitra berhasil disimpan.");
        if (typeof mitraSaveCallback === "function") {
          mitraSaveCallback(res.mitra);
        }
      } catch (err) {
        applyServerErrors(form, err.errors, err.message);
      } finally {
        setSubmitting(form, false);
      }
    });

    return el;
  }

  function openMitraModal(mode, mitraData, onSaved, triggerEl) {
    var modal = ensureMitraModal();
    var form = modal.querySelector("#ckGlobalMitraForm");
    var titleEl = modal.querySelector("#ckMitraModalTitle");
    mitraSaveCallback = onSaved || null;

    form.reset();
    clearFormErrors(form);
    if (mode === "edit" && mitraData) {
      titleEl.textContent = "Edit Profil Mitra Lokasi";
      form.elements.action.value = "update";
      form.elements.mitra_id.value = String(mitraData.mitra_id || "");
      form.elements.nama_mitra.value = mitraData.nama_mitra || "";
      form.elements.jenis_mitra.value = mitraData.jenis_mitra || "";
      form.elements.kontak_mitra.value = mitraData.kontak_mitra || "";
      form.elements.email_mitra.value = mitraData.email_mitra || "";
      form.elements.alamat_kantor.value = mitraData.alamat_kantor || "";
    } else {
      titleEl.textContent = "Tambah Mitra Lokasi";
      form.elements.action.value = "create";
      form.elements.mitra_id.value = "";
    }

    open("ckGlobalMitraModal", { trigger: triggerEl });
  }

  function ensurePersonelModal() {
    var el = document.getElementById("ckGlobalPersonelModal");
    if (el) return el;
    el = document.createElement("div");
    el.id = "ckGlobalPersonelModal";
    el.className = "ck-overlay";
    el.hidden = true;
    el.innerHTML =
      '<section class="ck-dialog ck-dialog--modal" role="dialog" aria-modal="true" aria-labelledby="ckPersonelModalTitle">' +
      '  <header class="ck-dialog__head">' +
      '    <div>' +
      '      <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span> Tim Operasional</span>' +
      '      <h2 class="ck-dialog__title" id="ckPersonelModalTitle">Formulir Personel Operasional</h2>' +
      '      <p class="ck-dialog__sub">Tambah atau perbarui data teknisi lapangan, petugas lokasi, dan operator.</p>' +
      "    </div>" +
      '    <button type="button" class="ck-dialog__close" data-ck-close="ckGlobalPersonelModal" aria-label="Tutup">&times;</button>' +
      "  </header>" +
      '  <div class="ck-dialog__body">' +
      '    <form id="ckGlobalPersonelForm" class="ck-form" novalidate>' +
      '      <div class="ck-form-alert" hidden></div>' +
      '      <input type="hidden" name="personel_id" value="" />' +
      '      <input type="hidden" name="action" value="create" />' +
      '      <div class="ck-field">' +
      '        <div class="ck-field__label-row"><label class="ck-field__label" for="ckPersNama">Nama lengkap personel<span class="ck-req">*</span></label></div>' +
      '        <input class="ck-input" id="ckPersNama" name="nama_personel" type="text" maxlength="120" placeholder="Contoh: Bagas Saputra" required />' +
      '        <p class="ck-field__error" hidden></p>' +
      "      </div>" +
      '      <div class="ck-form-grid">' +
      '        <div class="ck-field">' +
      '          <div class="ck-field__label-row"><label class="ck-field__label" for="ckPersPeran">Peran operasional<span class="ck-req">*</span></label></div>' +
      '          <select class="ck-select" id="ckPersPeran" name="peran" required>' +
      '            <option value="TEKNISI">Teknisi Lapangan</option>' +
      '            <option value="PETUGAS_LOKASI">Petugas Lokasi</option>' +
      '            <option value="OPERATOR_PUSAT">Operator Pusat</option>' +
      "          </select>" +
      '          <p class="ck-field__error" hidden></p>' +
      "        </div>" +
      '        <div class="ck-field">' +
      '          <div class="ck-field__label-row"><label class="ck-field__label" for="ckPersStatus">Status penugasan</label></div>' +
      '          <select class="ck-select" id="ckPersStatus" name="status_aktif">' +
      '            <option value="1">Aktif Bertugas</option>' +
      '            <option value="0">Nonaktif Sementara</option>' +
      "          </select>" +
      "        </div>" +
      "      </div>" +
      '      <div class="ck-form-grid">' +
      '        <div class="ck-field">' +
      '          <div class="ck-field__label-row"><label class="ck-field__label" for="ckPersEmail">Email kedinasan<span class="ck-req">*</span></label></div>' +
      '          <input class="ck-input" id="ckPersEmail" name="email" type="email" maxlength="120" placeholder="nama.personel@chargekita.id" required />' +
      '          <p class="ck-field__error" hidden></p>' +
      "        </div>" +
      '        <div class="ck-field">' +
      '          <div class="ck-field__label-row"><label class="ck-field__label" for="ckPersTelp">No. telepon</label><span class="ck-opt">Opsional</span></div>' +
      '          <input class="ck-input" id="ckPersTelp" name="no_telepon" type="text" maxlength="30" placeholder="0812-xxxx-xxxx" />' +
      "        </div>" +
      "      </div>" +
      "    </form>" +
      "  </div>" +
      '  <footer class="ck-dialog__foot">' +
      '    <div class="ck-dialog__foot-end">' +
      '      <button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-ck-close="ckGlobalPersonelModal">Batal</button>' +
      '      <button type="submit" form="ckGlobalPersonelForm" class="ws-btn ws-btn--primary ws-btn--sm">Simpan Personel</button>' +
      "    </div>" +
      "  </footer>" +
      "</section>";

    document.body.appendChild(el);

    var form = el.querySelector("#ckGlobalPersonelForm");
    form.addEventListener("submit", async function (ev) {
      ev.preventDefault();
      clearFormErrors(form);
      var nama = form.elements.nama_personel.value.trim();
      var email = form.elements.email.value.trim();
      var hasErr = false;
      if (nama.length < 3) {
        setFieldError(form, "nama_personel", "Nama personel minimal 3 karakter.");
        hasErr = true;
      }
      if (!email || email.indexOf("@") === -1) {
        setFieldError(form, "email", "Masukkan alamat email yang valid.");
        hasErr = true;
      }
      if (hasErr) return;

      setSubmitting(form, true, "Menyimpan...");
      try {
        var payload = {
          entity: "personel",
          action: form.elements.action.value,
          personel_id: form.elements.personel_id.value ? Number(form.elements.personel_id.value) : 0,
          nama_personel: nama,
          email: email,
          no_telepon: form.elements.no_telepon.value.trim(),
          peran: form.elements.peran.value,
          status_aktif: Number(form.elements.status_aktif.value)
        };
        var res = await apiRequest("api/personel_mitra.php", { method: "POST", body: payload });
        markClean(el);
        close("ckGlobalPersonelModal", true);
        toast("Personel Tersimpan", res.message || "Data personel berhasil disimpan.");
        if (typeof personelSaveCallback === "function") {
          personelSaveCallback(res.personel);
        }
      } catch (err) {
        applyServerErrors(form, err.errors, err.message);
      } finally {
        setSubmitting(form, false);
      }
    });

    return el;
  }

  function openPersonelModal(mode, personelData, onSaved, triggerEl) {
    var modal = ensurePersonelModal();
    var form = modal.querySelector("#ckGlobalPersonelForm");
    var titleEl = modal.querySelector("#ckPersonelModalTitle");
    personelSaveCallback = onSaved || null;

    form.reset();
    clearFormErrors(form);
    if (mode === "edit" && personelData) {
      titleEl.textContent = "Edit Data Personel";
      form.elements.action.value = "update";
      form.elements.personel_id.value = String(personelData.personel_id || "");
      form.elements.nama_personel.value = personelData.nama_personel || "";
      form.elements.email.value = personelData.email || "";
      form.elements.no_telepon.value = personelData.no_telepon || "";
      form.elements.peran.value = personelData.peran || "TEKNISI";
      form.elements.status_aktif.value = String(personelData.status_aktif != null ? personelData.status_aktif : 1);
    } else {
      titleEl.textContent = "Tambah Personel Operasional";
      form.elements.action.value = "create";
      form.elements.personel_id.value = "";
      form.elements.peran.value = (personelData && personelData.peran) || "TEKNISI";
      form.elements.status_aktif.value = "1";
    }

    open("ckGlobalPersonelModal", { trigger: triggerEl });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initAllUploadZones(document);
  });

  window.ChargeKitaForms = {
    open: open,
    close: close,
    markClean: markClean,
    isDirty: isDirty,
    clearFormErrors: clearFormErrors,
    setFieldError: setFieldError,
    applyServerErrors: applyServerErrors,
    setFormAlert: setFormAlert,
    setSubmitting: setSubmitting,
    bindUploadZone: bindUploadZone,
    initAllUploadZones: initAllUploadZones,
    toast: toast,
    csrfToken: getCsrfToken,
    apiRequest: apiRequest,
    escapeHtml: escapeHtml,
    openMitraModal: openMitraModal,
    openPersonelModal: openPersonelModal
  };
})();
