(function () {
    'use strict';

    const themeKey = 'mega-store-theme';
    const root = document.documentElement;

    function setTheme(theme, persist) {
        const isDark = theme === 'dark';
        root.dataset.theme = isDark ? 'dark' : 'light';

        document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
            button.setAttribute('aria-pressed', String(isDark));
            button.setAttribute('aria-label', isDark ? 'Ativar modo claro' : 'Ativar modo escuro');
            button.setAttribute('title', isDark ? 'Ativar modo claro' : 'Ativar modo escuro');
            button.dataset.theme = isDark ? 'dark' : 'light';

            const label = button.querySelector('[data-theme-label]');
            if (label) label.textContent = isDark ? 'Modo claro' : 'Modo escuro';

            const icon = button.querySelector('[data-theme-icon]');
            if (icon) {
                icon.innerHTML = isDark
                    ? '<path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"></path>'
                    : '<circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path>';
            }
        });

        document.querySelectorAll('[data-current-theme]').forEach(function (label) {
            label.textContent = isDark ? 'Escuro' : 'Claro';
        });

        if (persist) {
            try {
                localStorage.setItem(themeKey, isDark ? 'dark' : 'light');
            } catch (error) {
                // Mantem o tema ativo nesta pagina quando o armazenamento estiver indisponivel.
            }
        }
    }

    let storedTheme = null;
    try {
        storedTheme = localStorage.getItem(themeKey);
    } catch (error) {
        storedTheme = null;
    }

    const initialTheme = storedTheme === 'dark' || storedTheme === 'light'
        ? storedTheme
        : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    setTheme(initialTheme, false);

    function createThemeButton() {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'theme-toggle';
        button.setAttribute('data-theme-toggle', '');
        button.innerHTML = '<svg data-theme-icon viewBox="0 0 24 24" aria-hidden="true"></svg>';
        button.addEventListener('click', function () {
            setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark', true);
        });
        return button;
    }

    document.querySelectorAll('.header__icons').forEach(function (icons) {
        if (!icons.querySelector('[data-theme-toggle]')) {
            const accountLink = icons.querySelector('.header__account-link');
            const button = createThemeButton();
            icons.insertBefore(button, accountLink || icons.lastElementChild);
        }
    });

    document.querySelectorAll('.header__inner').forEach(function (inner) {
        if (inner.querySelector('.logo') && !inner.querySelector('[data-theme-toggle]')) {
            const profileLink = inner.querySelector('.admin-profile-link');
            const button = createThemeButton();
            if (profileLink) {
                inner.insertBefore(button, profileLink);
            } else {
                inner.appendChild(button);
            }
        }
    });

    setTheme(initialTheme, false);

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
