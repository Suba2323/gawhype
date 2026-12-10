const profileToggle = document.getElementById('profileMenuToggle');
const profileMenu = document.getElementById('profileMenu');

if (profileToggle && profileMenu) {
    const closeProfileMenu = ({ returnFocus = false } = {}) => {
        profileMenu.hidden = true;
        profileToggle.setAttribute('aria-expanded', 'false');
        profileToggle.setAttribute('aria-label', 'Open account menu');
        if (returnFocus) profileToggle.focus();
    };

    profileToggle.addEventListener('click', () => {
        const shouldOpen = profileMenu.hidden;
        profileMenu.hidden = !shouldOpen;
        profileToggle.setAttribute('aria-expanded', String(shouldOpen));
        profileToggle.setAttribute('aria-label', shouldOpen ? 'Close account menu' : 'Open account menu');
    });

    document.addEventListener('pointerdown', (event) => {
        if (!profileMenu.hidden && !event.target.closest('.header-account')) {
            closeProfileMenu();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !profileMenu.hidden) {
            closeProfileMenu({ returnFocus: true });
        }
    });
}
