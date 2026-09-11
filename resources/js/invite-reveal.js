let started = false;

const markVisible = (elements) => {
    elements.forEach((el) => el.classList.add('is-visible'));
};

export const startInviteReveal = () => {
    if (started) {
        return;
    }

    started = true;

    const elements = document.querySelectorAll('.invite-page [data-invite-reveal]');

    if (!elements.length) {
        return;
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        markVisible(elements);
        return;
    }

    // Belt-and-braces: mark every section visible after a short delay so guests
    // never see empty beige gaps if the observer misses a target.
    const safetyTimer = window.setTimeout(() => markVisible(elements), 1200);

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        },
        {
            threshold: 0.05,
            rootMargin: '0px 0px 25%',
        },
    );

    elements.forEach((el) => observer.observe(el));

    window.addEventListener(
        'pagehide',
        () => window.clearTimeout(safetyTimer),
        { once: true },
    );
};
