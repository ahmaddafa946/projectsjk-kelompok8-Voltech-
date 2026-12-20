'use strict';

(function initChargeKita() {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!prefersReducedMotion) {
        document.documentElement.classList.add('js-ready');
    }

    /* 1. Mobile Navigation Drawer */
    const mobileToggle = document.getElementById('mobileMenuToggle');
    const mobileDrawer = document.getElementById('mobileNavDrawer');

    if (mobileToggle && mobileDrawer) {
        const setMobileMenu = (open) => {
            mobileToggle.setAttribute('aria-expanded', String(open));
            mobileToggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
            mobileDrawer.hidden = !open;
        };

        mobileToggle.addEventListener('click', () => {
            const isOpen = mobileToggle.getAttribute('aria-expanded') === 'true';
            setMobileMenu(!isOpen);
        });

        mobileDrawer.querySelectorAll('[data-mobile-link]').forEach((link) => {
            link.addEventListener('click', () => setMobileMenu(false));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !mobileDrawer.hidden) {
                setMobileMenu(false);
                mobileToggle.focus();
            }
        });
    }

    /* 2. Quick Section Search Toggle */
    const searchToggle = document.getElementById('searchToggle');
    const searchPanel = document.getElementById('quickSearchPanel');
    const searchInput = document.getElementById('quickSearchInput');
    const searchResults = document.getElementById('quickSearchResults');

    const searchableSections = [
        { label: 'Beranda', href: '#beranda', keywords: 'beranda home awal hero' },
        { label: 'Peta Lokasi Yogyakarta', href: '#peta-lokasi', keywords: 'peta lokasi map yogyakarta spklu swap' },
        { label: 'Ringkasan Data MariaDB', href: '#data-ekosistem', keywords: 'data statistik jumlah stasiun mariadb count' },
        { label: 'Ekosistem ChargeKita', href: '#ekosistem', keywords: 'solusi ekosistem fitur layanan' },
        { label: 'Lokasi SPKLU', href: '#lokasi-spklu', keywords: 'spklu lokasi charger pengisian kendaraan listrik' },
        { label: 'Battery Swap', href: '#battery-swap', keywords: 'battery swap tukar baterai motor listrik' },
        { label: 'Monitoring Stasiun', href: '#monitoring', keywords: 'monitoring status operasional nagios' },
        { label: 'Mitra Terintegrasi', href: '#mitra', keywords: 'mitra partner lokasi jaringan' },
        { label: 'Manajemen Gangguan', href: '#gangguan', keywords: 'gangguan laporan teknisi kendala' },
        { label: 'Tentang Kami', href: '#tentang', keywords: 'tentang kami infrastruktur docker apache' }
    ];

    if (searchToggle && searchPanel && searchInput && searchResults) {
        const renderResults = (query) => {
            const q = query.trim().toLowerCase();
            searchResults.innerHTML = '';
            const matches = q === ''
                ? searchableSections.slice(0, 5)
                : searchableSections.filter((item) =>
                    item.label.toLowerCase().includes(q) || item.keywords.includes(q)
                );

            if (matches.length === 0) {
                const empty = document.createElement('span');
                empty.className = 'search-result-chip';
                empty.textContent = 'Bagian tidak ditemukan';
                searchResults.appendChild(empty);
                return;
            }

            matches.forEach((item) => {
                const a = document.createElement('a');
                a.className = 'search-result-chip';
                a.href = item.href;
                a.textContent = item.label;
                a.addEventListener('click', () => {
                    searchPanel.hidden = true;
                    searchToggle.setAttribute('aria-expanded', 'false');
                });
                searchResults.appendChild(a);
            });
        };

        searchToggle.addEventListener('click', () => {
            const isOpen = !searchPanel.hidden;
            searchPanel.hidden = isOpen;
            searchToggle.setAttribute('aria-expanded', String(!isOpen));
            if (!isOpen) {
                renderResults(searchInput.value);
                searchInput.focus();
            }
        });

        searchInput.addEventListener('input', (event) => {
            renderResults(event.target.value);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !searchPanel.hidden) {
                searchPanel.hidden = true;
                searchToggle.setAttribute('aria-expanded', 'false');
                searchToggle.focus();
            }
        });
    }

    /* 3. Active Navigation & Category Pills */
    const navLinks = Array.from(document.querySelectorAll('.nav-link'));
    const catPills = Array.from(document.querySelectorAll('.cat-pill'));

    const setActiveByHref = (href) => {
        navLinks.forEach((link) => {
            link.classList.toggle('is-active', link.getAttribute('href') === href);
        });
        catPills.forEach((pill) => {
            pill.classList.toggle('is-active', pill.getAttribute('href') === href);
        });
    };

    navLinks.forEach((link) => {
        link.addEventListener('click', () => {
            const href = link.getAttribute('href');
            if (href) setActiveByHref(href);
        });
    });

    catPills.forEach((pill) => {
        pill.addEventListener('click', () => {
            const href = pill.getAttribute('href');
            if (href) setActiveByHref(href);
        });
    });

    /* 4. Subtle Reveal on Scroll */
    const revealNodes = document.querySelectorAll('[data-reveal]');
    if (!prefersReducedMotion && 'IntersectionObserver' in window && revealNodes.length > 0) {
        const observer = new IntersectionObserver(
            (entries, obs) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.12, rootMargin: '0px 0px -24px 0px' }
        );
        revealNodes.forEach((el) => observer.observe(el));
    } else {
        revealNodes.forEach((el) => el.classList.add('is-visible'));
    }
})();
