const profileToggle = document.getElementById('profileMenuToggle');
const profileMenu = document.getElementById('profileMenu');

if (profileToggle && profileMenu) {
    const setProfileMenu = (open, returnFocus = false) => {
        profileMenu.classList.toggle('is-open', open);
        profileMenu.inert = !open;
        profileToggle.setAttribute('aria-expanded', String(open));
        profileToggle.setAttribute('aria-label', open ? 'Close account menu' : 'Open account menu');
        if (returnFocus) profileToggle.focus();
    };

    setProfileMenu(false);
    profileMenu.hidden = false;
    profileToggle.addEventListener('click', () => setProfileMenu(profileMenu.inert));
    document.addEventListener('pointerdown', event => {
        if (!profileMenu.inert && !event.target.closest('.header-account')) setProfileMenu(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !profileMenu.inert) setProfileMenu(false, true);
    });
    window.addEventListener('pageshow', () => setProfileMenu(false));
}

const menuToggle = document.getElementById('siteMenuToggle');
const navigation = document.getElementById('siteNavigation');
const siteHeader = navigation?.closest('.site-header');

if (menuToggle && navigation && siteHeader) {
    const mobile = window.matchMedia('(max-width: 760px)');
    const setNavigation = open => {
        siteHeader.classList.toggle('is-navigation-open', open);
        navigation.inert = mobile.matches && !open;
        menuToggle.setAttribute('aria-expanded', String(open));
    };

    siteHeader.classList.add('has-site-menu');
    menuToggle.hidden = false;
    setNavigation(false);
    const navigationIsOpen = () => menuToggle.getAttribute('aria-expanded') === 'true';
    menuToggle.addEventListener('click', () => setNavigation(!navigationIsOpen()));
    mobile.addEventListener('change', () => setNavigation(false));
    window.addEventListener('pageshow', () => setNavigation(false));
    document.addEventListener('pointerdown', event => {
        if (navigationIsOpen() && !siteHeader.contains(event.target)) setNavigation(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && navigationIsOpen()) {
            setNavigation(false);
            menuToggle.focus();
        }
    });

    if ('ResizeObserver' in window) {
        new ResizeObserver(() => {
            document.documentElement.style.setProperty('--site-header-height', siteHeader.offsetHeight + 'px');
        }).observe(siteHeader);
    }
}
