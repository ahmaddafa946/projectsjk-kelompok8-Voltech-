(function () {
  const toggleBtn = document.getElementById("wsMenuToggle");
  const drawer = document.getElementById("wsMobileDrawer");
  const backdrop = document.getElementById("wsDrawerBackdrop");

  if (!toggleBtn || !drawer) {
    return;
  }

  function setDrawerOpen(open) {
    drawer.hidden = !open;
    if (backdrop) {
      backdrop.hidden = !open;
    }
    toggleBtn.classList.toggle("is-open", open);
    toggleBtn.setAttribute("aria-expanded", open ? "true" : "false");
    toggleBtn.setAttribute("aria-label", open ? "Tutup menu navigasi" : "Buka menu navigasi");
    document.body.classList.toggle("ws-drawer-open", open);
  }

  toggleBtn.addEventListener("click", function () {
    const isOpen = toggleBtn.getAttribute("aria-expanded") === "true";
    setDrawerOpen(!isOpen);
  });

  if (backdrop) {
    backdrop.addEventListener("click", function () {
      setDrawerOpen(false);
    });
  }

  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape" && !drawer.hidden) {
      setDrawerOpen(false);
      toggleBtn.focus();
    }
  });

  window.addEventListener("resize", function () {
    if (window.innerWidth > 1080 && !drawer.hidden) {
      setDrawerOpen(false);
    }
  });
})();
