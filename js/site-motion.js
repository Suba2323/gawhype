(() => {
    if (!('IntersectionObserver' in window)) return;

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const pending = new Set();
    const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            entry.target.classList.remove('reveal-pending');
            pending.delete(entry.target);
            observer.unobserve(entry.target);
        }
    }, {rootMargin: '0px 0px -24px', threshold: 0});

    if (!reduced.matches && !location.hash) {
        const sections = document.querySelectorAll(
            'main > section, main :is(.card, .home-card, .media-card, .value-card, .research-card, .story-card, .involve-card)'
        );
        for (const section of sections) {
            if (section.getBoundingClientRect().top <= window.innerHeight) continue;
            section.classList.add('reveal-pending');
            pending.add(section);
            observer.observe(section);
        }
    }

    reduced.addEventListener('change', () => {
        if (!reduced.matches) return;
        observer.disconnect();
        for (const element of pending) element.classList.remove('reveal-pending');
        pending.clear();
    });
})();
