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
            threshold: 0.12,
            rootMargin: '0px 0px -50px 0px',
        },
    );

    elements.forEach((el) => observer.observe(el));
};
