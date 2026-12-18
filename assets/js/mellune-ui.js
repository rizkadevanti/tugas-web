/* ==========================================================================
   Mellune UI Helper: Mobile Drawer Sidebar, Mobile Navbar Toggle & Scroll Reveal
   ========================================================================== */

(function () {
    'use strict';

    function initMobileSidebar() {
        const sidebar = document.querySelector('aside.app-sidebar');
        if (!sidebar) {
            return;
        }

        document.body.classList.add('mellune-has-sidebar');

        const backdrop = document.createElement('div');
        backdrop.className = 'mellune-sidebar-backdrop';
        backdrop.setAttribute('aria-hidden', 'true');
        document.body.appendChild(backdrop);

        function openSidebar() {
            document.body.classList.add('mellune-sidebar-open');
        }

        function closeSidebar() {
            document.body.classList.remove('mellune-sidebar-open');
        }

        function toggleSidebar() {
            if (document.body.classList.contains('mellune-sidebar-open')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        }

        backdrop.addEventListener('click', closeSidebar);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeSidebar();
            }
        });

        sidebar.querySelectorAll('a.nav-link').forEach(function (link) {
            link.addEventListener('click', function () {
                const href = link.getAttribute('href');
                if (href && href !== '#' && window.innerWidth <= 991) {
                    closeSidebar();
                }
            });
        });

        const menuBtn = document.createElement('button');
        menuBtn.type = 'button';
        menuBtn.className = 'mellune-mobile-menu-btn';
        menuBtn.setAttribute('aria-label', 'Buka menu navigasi');
        menuBtn.innerHTML = '<i class="bi bi-list"></i>';
        menuBtn.addEventListener('click', toggleSidebar);

        const mainHeaderRow = document.querySelector('.main-header > .container-fluid');
        if (mainHeaderRow) {
            const firstCol = mainHeaderRow.firstElementChild;
            if (firstCol) {
                firstCol.insertBefore(menuBtn, firstCol.firstChild);
                menuBtn.style.marginRight = '8px';
            } else {
                mainHeaderRow.insertBefore(menuBtn, mainHeaderRow.firstChild);
            }
        } else {
            const appMain = document.querySelector('.app-main');
            const topbar = document.createElement('div');
            topbar.className = 'mellune-mobile-topbar';

            const logoImg = sidebar.querySelector('.sidebar-brand img');
            const logoSrc = logoImg ? logoImg.getAttribute('src') : '../assets/image/logo.jpeg';

            const brandLink = document.createElement('a');
            brandLink.href = 'index.php';
            brandLink.className = 'mellune-brand-mini';
            brandLink.innerHTML =
                '<img src="' + logoSrc + '" alt="Mellune"><span>Mellune</span>';

            topbar.appendChild(menuBtn);
            topbar.appendChild(brandLink);

            if (appMain && appMain.parentNode) {
                appMain.parentNode.insertBefore(topbar, appMain);
            } else {
                document.body.insertBefore(topbar, document.body.firstChild);
            }
        }
    }

    function initMobileNavbar() {
        if (document.querySelector('aside.app-sidebar')) {
            return;
        }

        const navbar = document.querySelector('nav.main-navbar');
        const mainHeaderRow = document.querySelector('.main-header > .container-fluid');
        if (!navbar || !mainHeaderRow) {
            return;
        }

        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.className = 'mellune-nav-toggle-btn';
        toggleBtn.setAttribute('aria-label', 'Buka menu kategori');
        toggleBtn.setAttribute('aria-expanded', 'false');
        toggleBtn.innerHTML = '<i class="bi bi-list"></i>';

        toggleBtn.addEventListener('click', function () {
            const isOpen = navbar.classList.toggle('mellune-nav-open');
            toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            toggleBtn.innerHTML = isOpen
                ? '<i class="bi bi-x-lg"></i>'
                : '<i class="bi bi-list"></i>';
        });

        // Close mobile navbar when clicking a section anchor link
        navbar.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
            anchor.addEventListener('click', function () {
                if (window.innerWidth <= 767) {
                    navbar.classList.remove('mellune-nav-open');
                    toggleBtn.setAttribute('aria-expanded', 'false');
                    toggleBtn.innerHTML = '<i class="bi bi-list"></i>';
                }
            });
        });

        const firstCol = mainHeaderRow.firstElementChild;
        if (firstCol) {
            firstCol.insertBefore(toggleBtn, firstCol.firstChild);
            toggleBtn.style.marginRight = '8px';
        } else {
            mainHeaderRow.insertBefore(toggleBtn, mainHeaderRow.firstChild);
        }
    }

    function initScrollReveal() {
        const prefersReduced =
            window.matchMedia &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const targets = document.querySelectorAll(
            '.produk-card, .card-produk, .galeri-card, .card-buket, .tutorial-card, .info-box, .detail-card, .keranjang-card, .card-checkout, .alert-success-custom, .container-custom'
        );

        if (!targets.length || prefersReduced || !('IntersectionObserver' in window)) {
            return;
        }

        const observer = new IntersectionObserver(
            function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('mellune-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.06, rootMargin: '0px 0px -20px 0px' }
        );

        targets.forEach(function (el, idx) {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.95) {
                el.classList.add('mellune-reveal');
                setTimeout(function () {
                    el.classList.add('mellune-visible');
                }, Math.min((idx % 8) * 45, 280));
            } else {
                el.classList.add('mellune-reveal');
                observer.observe(el);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initMobileSidebar();
        initMobileNavbar();
        initScrollReveal();
    });
})();
