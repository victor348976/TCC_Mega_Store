(function () {
    'use strict';

    const toggle = document.getElementById('header-menu-toggle');
    const menu = document.getElementById('mobile-nav');

    const navLinks = Array.from(document.querySelectorAll(
        '.header__nav-link, .mobile-nav__link, .store-navigation a'
    ));

    function setActiveLink(activeLink) {
        const activeTarget = new URL(activeLink.href, window.location.href).href;

        navLinks.forEach(function (link) {
            const isActive = new URL(link.href, window.location.href).href === activeTarget;
            link.classList.toggle('is-active', isActive);

            if (isActive) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    navLinks.forEach(function (link) {
        link.addEventListener('click', function () {
            setActiveLink(link);
        });
    });

    function setActiveLinkFromLocation() {
        const activeLink = navLinks.find(function (link) {
            const target = new URL(link.href, window.location.href);
            return target.pathname === window.location.pathname
                && target.hash === window.location.hash;
        });

        if (activeLink) {
            setActiveLink(activeLink);
        }
    }

    setActiveLinkFromLocation();
    window.addEventListener('hashchange', setActiveLinkFromLocation);

    const headers = Array.from(document.querySelectorAll('.header, .store-header'));
    let lastScrollY = window.scrollY;
    let headerHidden = false;
    let scrollTicking = false;

    function handleHeaderScroll() {
        const currentScrollY = window.scrollY;

        if (currentScrollY <= 80) {
            if (headerHidden) {
                headers.forEach(function (header) {
                    header.classList.remove('header--hidden');
                });
                headerHidden = false;
            }

            lastScrollY = currentScrollY;
            return;
        }

        if (currentScrollY > lastScrollY && !headerHidden) {
            headers.forEach(function (header) {
                header.classList.add('header--hidden');
            });
            headerHidden = true;
        } else if (currentScrollY < lastScrollY && headerHidden) {
            headers.forEach(function (header) {
                header.classList.remove('header--hidden');
            });
            headerHidden = false;
        }

        lastScrollY = currentScrollY;
    }

    window.addEventListener('scroll', function () {
        if (!scrollTicking) {
            window.requestAnimationFrame(function () {
                handleHeaderScroll();
                scrollTicking = false;
            });
            scrollTicking = true;
        }
    }, { passive: true });

    if (!toggle || !menu) {
        return;
    }

    function setMenuOpen(isOpen) {
        toggle.classList.toggle('is-active', isOpen);
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Fechar menu' : 'Abrir menu');
        menu.classList.toggle('is-open', isOpen);
        menu.setAttribute('aria-hidden', String(!isOpen));
        document.body.style.overflow = isOpen ? 'hidden' : '';
    }

    toggle.addEventListener('click', function () {
        setMenuOpen(toggle.getAttribute('aria-expanded') !== 'true');
    });

    menu.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            setMenuOpen(false);
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            setMenuOpen(false);
            toggle.focus();
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 1024 && toggle.getAttribute('aria-expanded') === 'true') {
            setMenuOpen(false);
        }
    });
})();
