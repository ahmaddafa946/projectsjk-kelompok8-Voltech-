<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

require_guest();

$token = csrf_token();
$flashError = '';
if (!empty($_SESSION['auth_flash_error']) && is_string($_SESSION['auth_flash_error'])) {
    $flashError = $_SESSION['auth_flash_error'];
    unset($_SESSION['auth_flash_error']);
}

$oldEmail = '';
if (!empty($_SESSION['auth_old_email']) && is_string($_SESSION['auth_old_email'])) {
    $oldEmail = $_SESSION['auth_old_email'];
    unset($_SESSION['auth_old_email']);
}

$flashStatus = '';
if (isset($_GET['logged_out']) && $_GET['logged_out'] === '1') {
    $flashStatus = 'Sesi Anda telah diakhiri dengan aman.';
}

$hasError = $flashError !== '';
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ChargeKita — Masuk ke Portal Operasi</title>
  <meta name="description" content="Masuk ke portal operasi ChargeKita untuk memantau jaringan SPKLU dan Battery Swap secara terintegrasi." />
  <meta name="theme-color" content="#F7F8F6" />
  <script>
    (function () {
      try {
        var saved = window.localStorage.getItem("chargekita_theme");
        var mode = saved === "dark" ? "dark" : "light";
        document.documentElement.setAttribute("data-theme", mode);
      } catch (e) {
        document.documentElement.setAttribute("data-theme", "light");
      }
    })();
  </script>
  <link rel="stylesheet" href="assets/css/auth.css?v=2" />
</head>
<body>
  <main class="auth-shell">
    <section class="brand-panel" aria-label="Identitas ChargeKita dan jaringan Voltech">
      <div class="brand-panel__top">
        <header class="brand-header">
          <a class="brand-logo" href="index.php" aria-label="ChargeKita Beranda">
            <span class="brand-logo__mark" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                <path d="M13 2 4 14h7l-1 8 10-12h-7l0-8Z" />
              </svg>
            </span>
            <span class="brand-logo__name">Charge<span class="brand-logo__accent">Kita</span></span>
          </a>
          <span class="brand-chip">Voltech Network</span>
        </header>

        <div class="hero-copy">
          <div class="eyebrow-pill">
            <span class="eyebrow-dot" aria-hidden="true"></span>
            <span>Portal Operasi Terintegrasi</span>
          </div>
          <h1 class="hero-title">
            <span class="hero-title__line">Satu jaringan.</span>
            <span class="hero-title__line hero-title__line--accent">Satu kendali.</span>
          </h1>
          <p class="hero-subtitle">
            Pantau infrastruktur SPKLU dan Battery Swap melalui satu platform operasional yang terintegrasi.
          </p>
        </div>

        <div class="brand-showcase">
          <div class="showcase-media">
            <img
              src="assets/img/hero-ev-station.svg"
              alt="Ilustrasi mobil listrik putih mengisi daya pada stasiun SPKLU ChargeKita beraksen hijau"
              class="showcase-img"
              width="680"
              height="500"
            />
          </div>

          <div class="showcase-strip" aria-label="Layanan ekosistem ChargeKita">
            <div class="showcase-pill">
              <span class="showcase-pill__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M13 2 4 14h7l-1 8 10-12h-7l0-8Z" />
                </svg>
              </span>
              <div class="showcase-pill__text">
                <strong>Jaringan SPKLU</strong>
                <span>Pengisian kendaraan listrik terpantau</span>
              </div>
            </div>

            <div class="showcase-pill">
              <span class="showcase-pill__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="2" y="7" width="17" height="10" rx="2" />
                  <path d="M22 11v2" />
                  <path d="M9.5 10 7.5 12h4l-2 2" />
                </svg>
              </span>
              <div class="showcase-pill__text">
                <strong>Battery Swap</strong>
                <span>Layanan penukaran baterai efisien</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <footer class="brand-panel__footer">
        <div class="divider divider--dark" aria-hidden="true"></div>
        <div class="brand-meta">
          <span class="brand-meta__index">01 / 04</span>
          <span class="brand-meta__label">WILAYAH OPERASI &mdash; D.I. YOGYAKARTA &middot; VOLTECH</span>
        </div>
      </footer>
    </section>

    <section class="login-panel" aria-label="Formulir masuk akun ChargeKita">
      <div class="login-card">
        <header class="login-header">
          <div class="login-header__top">
            <p class="eyebrow eyebrow--green">Akses Platform</p>
            <button
              type="button"
              class="auth-theme-toggle"
              data-theme-toggle
              aria-label="Mode terang aktif. Klik untuk beralih ke mode gelap"
              aria-pressed="false"
              title="Beralih tema tampilan"
            >
              <svg class="auth-theme-sun" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="4" />
                <path d="M12 2v2" /><path d="M12 20v2" />
                <path d="m4.93 4.93 1.41 1.41" /><path d="m17.66 17.66 1.41 1.41" />
                <path d="M2 12h2" /><path d="M20 12h2" />
                <path d="m6.34 17.66-1.41 1.41" /><path d="m19.07 4.93-1.41 1.41" />
              </svg>
              <svg class="auth-theme-moon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
              </svg>
            </button>
          </div>
          <h2 class="login-title">Selamat datang kembali</h2>
          <p class="login-subtitle">
            Masuk menggunakan akun terdaftar untuk melanjutkan ke ruang kerja ChargeKita.
          </p>
        </header>

        <form class="login-form" id="loginForm" action="auth/login.php" method="post" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e($token) ?>" />

          <div class="form-group">
            <label class="form-label" for="identifier">Email akun</label>
            <div class="input-box<?= $hasError ? ' input-box--error' : '' ?>" id="identifierBox">
              <span class="input-box__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="2" y="4" width="20" height="16" rx="2" />
                  <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                </svg>
              </span>
              <input
                class="input-box__field"
                id="identifier"
                name="email"
                type="email"
                maxlength="120"
                autocomplete="username"
                placeholder="nama@chargekita.id"
                value="<?= e($oldEmail) ?>"
                required
              />
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="password">Kata sandi</label>
            <div class="input-box<?= $hasError ? ' input-box--error' : '' ?>" id="passwordBox">
              <span class="input-box__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="4" y="11" width="16" height="10" rx="2" />
                  <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                </svg>
              </span>
              <input
                class="input-box__field"
                id="password"
                name="password"
                type="password"
                maxlength="255"
                autocomplete="current-password"
                placeholder="Masukkan kata sandi"
                required
              />
              <button
                type="button"
                class="password-toggle"
                id="togglePasswordBtn"
                aria-label="Tampilkan kata sandi"
                aria-pressed="false"
              >
                <svg id="eyeOpenIcon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M2.06 12.35a1 1 0 0 1 0-.7C3.42 7.5 7.36 4.5 12 4.5s8.58 3 9.94 7.15a1 1 0 0 1 0 .7C20.58 16.5 16.64 19.5 12 19.5s-8.58-3-9.94-7.15Z" />
                  <circle cx="12" cy="12" r="3" />
                </svg>
                <svg id="eyeOffIcon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                  <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c4.64 0 8.58 3 9.94 7.15a1 1 0 0 1 0 .7 10.6 10.6 0 0 1-4.18 5.19" />
                  <path d="M6.61 6.61A10.56 10.56 0 0 0 2.06 11.65a1 1 0 0 0 0 .7C3.42 16.5 7.36 19.5 12 19.5a10.4 10.4 0 0 0 5.39-1.48" />
                  <path d="M14.12 14.12a3 3 0 0 1-4.24-4.24" />
                  <path d="m2 2 20 20" />
                </svg>
              </button>
            </div>
            <p class="form-error<?= $hasError ? ' form-error--visible' : '' ?>" id="formError" role="alert" aria-live="polite"><?= e($flashError) ?></p>
          </div>

          <button class="btn-primary" type="submit" id="loginSubmitBtn">
            <span class="btn-spinner" aria-hidden="true"></span>
            <span class="btn-primary__label" id="loginSubmitLabel">Masuk</span>
            <svg class="btn-primary__icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M5 12h14" />
              <path d="m13 6 6 6-6 6" />
            </svg>
          </button>

          <p class="form-status<?= $flashStatus !== '' ? ' form-status--visible' : '' ?>" id="formStatus" role="status" aria-live="polite"><?= e($flashStatus) ?></p>
        </form>

        <div class="divider divider--light" aria-hidden="true"></div>

        <section class="demo-section" aria-label="Akun pengujian evaluasi">
          <div class="demo-head">
            <p class="eyebrow eyebrow--muted">Akun Demo Pengujian</p>
            <p class="demo-subtitle">Khusus pengujian evaluasi aplikasi. Pilih peran untuk mengisi form secara cepat.</p>
          </div>

          <div class="demo-grid">
            <button
              type="button"
              class="demo-card"
              data-role="Operator Pusat"
              data-user="operator.demo@chargekita.id"
            >
              <span class="demo-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="3" width="7" height="7" rx="1.5" />
                  <rect x="14" y="3" width="7" height="7" rx="1.5" />
                  <rect x="3" y="14" width="7" height="7" rx="1.5" />
                  <rect x="14" y="14" width="7" height="7" rx="1.5" />
                </svg>
              </span>
              <span class="demo-card__body">
                <span class="demo-card__label">Operator Pusat</span>
                <span class="demo-card__desc">Pantau seluruh jaringan</span>
              </span>
              <svg class="demo-card__chev" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m9 6 6 6-6 6" />
              </svg>
            </button>

            <button
              type="button"
              class="demo-card"
              data-role="Petugas Lokasi"
              data-user="petugas.demo@chargekita.id"
            >
              <span class="demo-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M12 21s-6-5.4-6-11a6 6 0 1 1 12 0c0 5.6-6 11-6 11Z" />
                  <circle cx="12" cy="10" r="2.2" />
                </svg>
              </span>
              <span class="demo-card__body">
                <span class="demo-card__label">Petugas Lokasi</span>
                <span class="demo-card__desc">Status operasional titik</span>
              </span>
              <svg class="demo-card__chev" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m9 6 6 6-6 6" />
              </svg>
            </button>

            <button
              type="button"
              class="demo-card"
              data-role="Teknisi Lapangan"
              data-user="teknisi.demo@chargekita.id"
            >
              <span class="demo-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M14.7 6.3a4 4 0 0 0-5.4 5.4l-5.6 5.6a2 2 0 1 0 2.8 2.8l5.6-5.6a4 4 0 0 0 5.4-5.4l-2.1 2.1-2.8-2.8 2.1-2.1Z" />
                </svg>
              </span>
              <span class="demo-card__body">
                <span class="demo-card__label">Teknisi Lapangan</span>
                <span class="demo-card__desc">Tiket &amp; log perbaikan</span>
              </span>
              <svg class="demo-card__chev" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m9 6 6 6-6 6" />
              </svg>
            </button>

            <button
              type="button"
              class="demo-card"
              data-role="Mitra Lokasi"
              data-user="mitra.demo@chargekita.id"
            >
              <span class="demo-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M3 21h18" />
                  <path d="M5 21V7l7-4 7 4v14" />
                  <path d="M9 12h6" />
                  <path d="M9 16h6" />
                </svg>
              </span>
              <span class="demo-card__body">
                <span class="demo-card__label">Mitra Lokasi</span>
                <span class="demo-card__desc">Kinerja stasiun mitra</span>
              </span>
              <svg class="demo-card__chev" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m9 6 6 6-6 6" />
              </svg>
            </button>
          </div>
        </section>

        <footer class="login-footer">
          <span class="login-footer__brand">ChargeKita &nbsp;/&nbsp; Voltech</span>
          <a class="login-footer__link" href="index.php">&larr; Kembali ke beranda</a>
        </footer>
      </div>
    </section>
  </main>

  <script>
    (function () {
      const form = document.getElementById("loginForm");
      const identifierInput = document.getElementById("identifier");
      const passwordInput = document.getElementById("password");
      const identifierBox = document.getElementById("identifierBox");
      const passwordBox = document.getElementById("passwordBox");
      const togglePasswordBtn = document.getElementById("togglePasswordBtn");
      const eyeOpenIcon = document.getElementById("eyeOpenIcon");
      const eyeOffIcon = document.getElementById("eyeOffIcon");
      const formError = document.getElementById("formError");
      const formStatus = document.getElementById("formStatus");
      const submitBtn = document.getElementById("loginSubmitBtn");
      const submitLabel = document.getElementById("loginSubmitLabel");
      const demoButtons = document.querySelectorAll(".demo-card");

      function setError(message) {
        const hasError = Boolean(message);
        identifierBox.classList.toggle("input-box--error", hasError);
        passwordBox.classList.toggle("input-box--error", hasError);
        formError.textContent = message || "";
        formError.classList.toggle("form-error--visible", hasError);
      }

      function setStatus(message) {
        formStatus.textContent = message || "";
        formStatus.classList.toggle("form-status--visible", Boolean(message));
      }

      if (togglePasswordBtn) {
        togglePasswordBtn.addEventListener("click", function () {
          const showing = passwordInput.type === "text";
          passwordInput.type = showing ? "password" : "text";
          togglePasswordBtn.setAttribute("aria-pressed", showing ? "false" : "true");
          togglePasswordBtn.setAttribute("aria-label", showing ? "Tampilkan kata sandi" : "Sembunyikan kata sandi");
          if (eyeOpenIcon) eyeOpenIcon.hidden = !showing;
          if (eyeOffIcon) eyeOffIcon.hidden = showing;
        });
      }

      [identifierInput, passwordInput].forEach(function (input) {
        input.addEventListener("input", function () {
          setError("");
          setStatus("");
        });
      });

      demoButtons.forEach(function (button) {
        button.addEventListener("click", function () {
          const role = button.getAttribute("data-role") || "Pengujian";
          const demoUser = button.getAttribute("data-user") || "";
          demoButtons.forEach(function (b) {
            b.classList.toggle("is-selected", b === button);
          });
          identifierInput.value = demoUser;
          passwordInput.value = "DemoChargeKita#2026";
          setError("");
          setStatus("Kredensial akun pengujian \"" + role + "\" siap. Tekan Masuk untuk autentikasi server.");
        });
      });

      form.addEventListener("submit", function (event) {
        const email = identifierInput.value.trim();
        const password = passwordInput.value;
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (!email || !password) {
          event.preventDefault();
          setStatus("");
          setError("Email dan kata sandi wajib diisi.");
          return;
        }

        if (!emailPattern.test(email)) {
          event.preventDefault();
          setStatus("");
          setError("Masukkan alamat email dengan format yang benar.");
          return;
        }

        setError("");
        setStatus("Memverifikasi kredensial...");
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.classList.add("is-loading");
        }
        if (submitLabel) {
          submitLabel.textContent = "Memverifikasi...";
        }
      });
    })();
  </script>
  <script src="assets/js/theme.js?v=1" defer></script>
</body>
</html>
