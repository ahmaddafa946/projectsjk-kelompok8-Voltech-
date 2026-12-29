(function () {
  "use strict";

  const STORAGE_KEY = "chargekita_theme";
  const LIGHT = "light";
  const DARK = "dark";

  function readStoredTheme() {
    try {
      const saved = window.localStorage.getItem(STORAGE_KEY);
      return saved === DARK ? DARK : LIGHT;
    } catch (e) {
      return LIGHT;
    }
  }

  function getActiveTheme() {
    const attr = document.documentElement.getAttribute("data-theme");
    if (attr === DARK || attr === LIGHT) {
      return attr;
    }
    return readStoredTheme();
  }

  function updateThemeMeta(theme) {
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) {
      meta.setAttribute("content", theme === DARK ? "#0F1311" : "#F7F8F6");
    }
  }

  function syncToggleButtons(theme) {
    const isDark = theme === DARK;
    const nextActionLabel = isDark
      ? "Mode gelap aktif. Klik untuk beralih ke mode terang"
      : "Mode terang aktif. Klik untuk beralih ke mode gelap";

    document.querySelectorAll("[data-theme-toggle]").forEach(function (btn) {
      btn.setAttribute("aria-pressed", isDark ? "true" : "false");
      btn.setAttribute("aria-label", nextActionLabel);
      btn.setAttribute("title", isDark ? "Beralih ke Light Mode" : "Beralih ke Dark Mode");
      const labelSpan = btn.querySelector("[data-theme-label]");
      if (labelSpan) {
        labelSpan.textContent = isDark ? "Dark Mode" : "Light Mode";
      }
    });
  }

  function announceTheme(theme) {
    const live = document.getElementById("ckThemeLiveStatus");
    if (live) {
      live.textContent = theme === DARK ? "Tema diubah ke mode gelap." : "Tema diubah ke mode terang.";
    }
  }

  function applyTheme(theme, persist, notify) {
    const normalized = theme === DARK ? DARK : LIGHT;
    document.documentElement.setAttribute("data-theme", normalized);
    updateThemeMeta(normalized);
    syncToggleButtons(normalized);

    if (persist) {
      try {
        window.localStorage.setItem(STORAGE_KEY, normalized);
      } catch (e) {}
    }

    if (notify) {
      announceTheme(normalized);
      window.dispatchEvent(
        new CustomEvent("ck:themechange", {
          detail: { theme: normalized }
        })
      );
    }
  }

  function toggleTheme() {
    const next = getActiveTheme() === DARK ? LIGHT : DARK;
    applyTheme(next, true, true);
    return next;
  }

  function bindToggles() {
    const current = getActiveTheme();
    applyTheme(current, false, false);

    document.querySelectorAll("[data-theme-toggle]").forEach(function (btn) {
      if (btn.dataset.ckThemeBound === "1") {
        return;
      }
      btn.dataset.ckThemeBound = "1";
      btn.addEventListener("click", function () {
        toggleTheme();
      });
    });
  }

  window.addEventListener("storage", function (ev) {
    if (ev.key === STORAGE_KEY) {
      const synced = ev.newValue === DARK ? DARK : LIGHT;
      if (synced !== getActiveTheme()) {
        applyTheme(synced, false, true);
      }
    }
  });

  window.ChargeKitaTheme = {
    getTheme: getActiveTheme,
    setTheme: function (theme) {
      applyTheme(theme, true, true);
    },
    toggleTheme: toggleTheme
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", bindToggles);
  } else {
    bindToggles();
  }
})();
