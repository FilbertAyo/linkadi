export function initLanding() {
    initMobileMenu();
    initSmoothScroll();
    scrollToHashOnLoad();
}

function scrollToHashOnLoad() {
    if (!window.location.hash) {
        return;
    }

    const id = window.location.hash.replace('#', '');
    const target = document.getElementById(id);
    if (target) {
        setTimeout(() => {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 100);
    }
}

function initMobileMenu() {
    const menuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');
    const hamburgerTop = document.getElementById('hamburger-top');
    const hamburgerMiddle = document.getElementById('hamburger-middle');
    const hamburgerBottom = document.getElementById('hamburger-bottom');

    if (!menuButton || !mobileMenu) {
        return;
    }

    function toggleHamburger(isOpen) {
        if (!hamburgerTop || !hamburgerMiddle || !hamburgerBottom) {
            return;
        }

        if (isOpen) {
            hamburgerTop.classList.add('rotate-45', 'translate-y-0');
            hamburgerTop.classList.remove('-translate-y-1.5');
            hamburgerMiddle.classList.add('opacity-0', 'scale-0');
            hamburgerBottom.classList.add('-rotate-45', 'translate-y-0');
            hamburgerBottom.classList.remove('translate-y-1.5');
        } else {
            hamburgerTop.classList.remove('rotate-45', 'translate-y-0');
            hamburgerTop.classList.add('-translate-y-1.5');
            hamburgerMiddle.classList.remove('opacity-0', 'scale-0');
            hamburgerBottom.classList.remove('-rotate-45', 'translate-y-0');
            hamburgerBottom.classList.add('translate-y-1.5');
        }
    }

    menuButton.addEventListener('click', () => {
        const isExpanded = menuButton.getAttribute('aria-expanded') === 'true';
        mobileMenu.classList.toggle('hidden');
        toggleHamburger(!isExpanded);
        menuButton.setAttribute('aria-expanded', String(!isExpanded));
    });

    mobileMenu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            mobileMenu.classList.add('hidden');
            toggleHamburger(false);
            menuButton.setAttribute('aria-expanded', 'false');
        });
    });
}

function initSmoothScroll() {
    document.querySelectorAll('a[href^="/#"]').forEach((anchor) => {
        anchor.addEventListener('click', (e) => {
            const href = anchor.getAttribute('href');
            if (!href || href === '/#') {
                return;
            }

            const id = href.replace('/#', '');
            const target = document.getElementById(id);
            if (!target) {
                return;
            }

            e.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            history.pushState(null, '', href);
        });
    });
}
