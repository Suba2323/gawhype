(function () {
    'use strict';

    var sidebar = document.getElementById('adminSidebar');
    var toggle = document.getElementById('adminMenuToggle');
    var overlay = document.getElementById('adminSidebarOverlay');
    var mobileSidebar = window.matchMedia('(max-width: 980px)');

    function closeSidebar() {
        if (!sidebar || !toggle) {
            return;
        }
        sidebar.classList.remove('is-open');
        sidebar.inert = mobileSidebar.matches;
        toggle.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('admin-nav-open');
    }

    function openSidebar() {
        if (!sidebar || !toggle) {
            return;
        }
        sidebar.classList.add('is-open');
        sidebar.inert = false;
        toggle.setAttribute('aria-expanded', 'true');
        document.body.classList.add('admin-nav-open');
    }

    if (toggle) {
        toggle.addEventListener('click', function () {
            if (sidebar && sidebar.classList.contains('is-open')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function () {
            closeSidebar();
            toggle.focus();
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && sidebar?.classList.contains('is-open')) {
            closeSidebar();
            toggle.focus();
        }
    });

    mobileSidebar.addEventListener('change', closeSidebar);
    window.addEventListener('pageshow', closeSidebar);
    closeSidebar();

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('.flash-close').forEach(function (button) {
        button.addEventListener('click', function () {
            var flash = button.closest('.admin-flash');
            if (flash) {
                flash.remove();
            }
        });
    });

    document.querySelectorAll('.admin-flash').forEach(function (flash) {
        window.setTimeout(function () {
            flash.style.transition = 'opacity .3s ease, transform .3s ease';
            flash.style.opacity = '0';
            flash.style.transform = 'translateY(-4px)';
            window.setTimeout(function () {
                flash.remove();
            }, 320);
        }, 7000);
    });

    var passwordToggle = document.querySelector('[data-password-toggle]');
    if (passwordToggle) {
        passwordToggle.addEventListener('click', function () {
            var input = document.getElementById(passwordToggle.getAttribute('data-password-toggle'));
            if (!input) {
                return;
            }

            var showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            passwordToggle.setAttribute('aria-pressed', showing ? 'false' : 'true');
            passwordToggle.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');

            var openIcon = passwordToggle.querySelector('.eye-open');
            var closedIcon = passwordToggle.querySelector('.eye-closed');
            if (openIcon && closedIcon) {
                openIcon.hidden = !showing;
                closedIcon.hidden = showing;
            }
        });
    }

    document.querySelectorAll('[data-auto-submit] select').forEach(function (select) {
        select.addEventListener('change', function () {
            var form = select.closest('form');
            if (form) {
                form.submit();
            }
        });
    });

    const directory = document.querySelector('[data-user-directory]');
    if (directory) {
        let refreshing = false;
        const refreshDirectory = async () => {
            if (refreshing || document.hidden || directory.contains(document.activeElement)) return;
            refreshing = true;
            try {
                const response = await fetch(window.location.href, {
                    cache: 'no-store',
                    redirect: 'manual',
                    headers: {'X-Gawhype-Directory-Refresh': '1'},
                });
                if (!response.ok) return;
                const html = new DOMParser().parseFromString(await response.text(), 'text/html');
                const update = html.querySelector('[data-directory-ready]');
                if (update && !directory.contains(document.activeElement) && update.innerHTML !== directory.innerHTML) {
                    directory.replaceChildren(...update.childNodes);
                }
            } catch {
                // The currently displayed directory remains available during a failed refresh.
            } finally {
                refreshing = false;
            }
        };
        window.setInterval(refreshDirectory, 30000);
        document.addEventListener('visibilitychange', refreshDirectory);
    }
})();
