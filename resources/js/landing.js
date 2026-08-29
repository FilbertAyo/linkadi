export function initLanding() {
    initMobileMenu();
    initSmoothScroll();
    scrollToHashOnLoad();
    initSendTestCard();
    initRequestPackage();
    initSampleCardDemo();
    initInviteCardActions();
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

const TZ_PHONE = /^0[67][0-9]{8}$/;

function initSendTestCard() {
    const dialog = document.getElementById('send-test-card-modal');
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    const form = dialog.querySelector('#send-test-card-form');
    const formView = dialog.querySelector('[data-send-test-card-form]');
    const successView = dialog.querySelector('[data-send-test-card-success]');
    const submitBtn = dialog.querySelector('[data-send-test-card-submit]');
    const spinner = submitBtn?.querySelector('[data-spinner]');
    const label = submitBtn?.querySelector('[data-label]');
    const nameInput = dialog.querySelector('#test-card-name');
    let closeTimer = null;

    function setError(field, message) {
        const input = form.elements.namedItem(field);
        const error = dialog.querySelector(`[data-error-for="${field}"]`);
        if (input instanceof HTMLElement) {
            input.classList.toggle('border-red-500', Boolean(message));
        }
        if (error instanceof HTMLElement) {
            error.textContent = message;
            error.classList.toggle('hidden', !message);
        }
    }

    function setLoading(isLoading) {
        if (!(submitBtn instanceof HTMLButtonElement)) {
            return;
        }

        submitBtn.disabled = isLoading;
        submitBtn.setAttribute('aria-busy', String(isLoading));
        spinner?.classList.toggle('hidden', !isLoading);
        if (label) {
            label.textContent = isLoading ? 'Sending' : 'Send';
        }
        [nameInput, dialog.querySelector('#test-card-phone')].forEach((input) => {
            if (input instanceof HTMLInputElement) {
                input.disabled = isLoading;
            }
        });
    }

    function reset() {
        if (closeTimer) {
            clearTimeout(closeTimer);
            closeTimer = null;
        }
        form?.reset();
        setError('name', '');
        setError('phone', '');
        setLoading(false);
        formView?.classList.remove('hidden');
        successView?.classList.add('hidden');
    }

    function closeModal() {
        dialog.close();
    }

    function showSuccess() {
        formView?.classList.add('hidden');
        successView?.classList.remove('hidden');
        closeTimer = setTimeout(closeModal, 2200);
    }

    document.querySelectorAll('[data-send-test-card-open]').forEach((button) => {
        button.addEventListener('click', () => {
            reset();
            dialog.showModal();
            nameInput?.focus();
        });
    });

    dialog.querySelectorAll('[data-send-test-card-close]').forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    dialog.addEventListener('click', (event) => {
        const rect = dialog.getBoundingClientRect();
        const inside =
            event.clientX >= rect.left &&
            event.clientX <= rect.right &&
            event.clientY >= rect.top &&
            event.clientY <= rect.bottom;

        if (!inside) {
            closeModal();
        }
    });

    dialog.addEventListener('close', reset);

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();

        const name = String(form.elements.namedItem('name')?.value ?? '').trim();
        const phone = String(form.elements.namedItem('phone')?.value ?? '').replace(/\s+/g, '');

        setError('name', '');
        setError('phone', '');

        if (!name) {
            setError('name', 'Please enter your name.');
        } else if (name.length > 40) {
            setError('name', 'Name must be 40 characters or fewer.');
        }

        setError(
            'phone',
            TZ_PHONE.test(phone) ? '' : 'Use a 10-digit number starting with 06 or 07.',
        );

        if (!name || name.length > 40 || !TZ_PHONE.test(phone)) {
            (name && name.length <= 40 ? dialog.querySelector('#test-card-phone') : nameInput)?.focus();
            return;
        }

        setLoading(true);

        try {
            await sendTestCard({ name, phone, url: form.dataset.action });
            showSuccess();
        } catch (error) {
            const errors = error?.errors ?? {};
            const nameError = Array.isArray(errors.name) ? errors.name[0] : '';
            const phoneError = Array.isArray(errors.phone) ? errors.phone[0] : '';

            setError('name', nameError);
            setError('phone', phoneError || (!nameError ? (error?.message || 'Could not send the test card. Please try again.') : ''));
        } finally {
            setLoading(false);
        }
    });
}

async function sendTestCard({ name, phone, url }) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const response = await fetch(url || '/test-card', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': token ?? '',
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify({ name, phone }),
    });

    const data = await response.json().catch(() => ({}));

    if (response.ok && data.ok) {
        return data;
    }

    const error = new Error(data.message || 'Could not send the test card. Please try again.');
    error.errors = data.errors || {};
    error.code = data.code;
    throw error;
}

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function initRequestPackage() {
    const dialog = document.getElementById('request-package-modal');
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    const form = dialog.querySelector('#request-package-form');
    const formView = dialog.querySelector('[data-request-package-form]');
    const successView = dialog.querySelector('[data-request-package-success]');
    const submitBtn = dialog.querySelector('[data-request-package-submit]');
    const spinner = submitBtn?.querySelector('[data-spinner]');
    const label = submitBtn?.querySelector('[data-label]');
    const nameInput = dialog.querySelector('#request-package-name');
    const phoneInput = dialog.querySelector('#request-package-phone');
    const emailInput = dialog.querySelector('#request-package-email');
    const packageInput = dialog.querySelector('#request-package-value');
    const packageLabel = dialog.querySelector('[data-request-package-name]');
    let closeTimer = null;

    function setError(field, message) {
        const input = form.elements.namedItem(field);
        const error = dialog.querySelector(`[data-error-for="${field}"]`);
        if (input instanceof HTMLElement) {
            input.classList.toggle('border-red-500', Boolean(message));
        }
        if (error instanceof HTMLElement) {
            error.textContent = message;
            error.classList.toggle('hidden', !message);
        }
    }

    function setLoading(isLoading) {
        if (!(submitBtn instanceof HTMLButtonElement)) {
            return;
        }

        submitBtn.disabled = isLoading;
        submitBtn.setAttribute('aria-busy', String(isLoading));
        spinner?.classList.toggle('hidden', !isLoading);
        if (label) {
            label.textContent = isLoading ? 'Sending' : 'Send request';
        }
        [nameInput, phoneInput, emailInput].forEach((input) => {
            if (input instanceof HTMLInputElement) {
                input.disabled = isLoading;
            }
        });
    }

    function reset() {
        if (closeTimer) {
            clearTimeout(closeTimer);
            closeTimer = null;
        }
        form?.reset();
        setError('name', '');
        setError('phone', '');
        setError('email', '');
        setLoading(false);
        formView?.classList.remove('hidden');
        successView?.classList.add('hidden');
    }

    function closeModal() {
        dialog.close();
    }

    function showSuccess() {
        formView?.classList.add('hidden');
        successView?.classList.remove('hidden');
        closeTimer = setTimeout(closeModal, 2800);
    }

    function openModal(packageName) {
        reset();
        const name = packageName || 'package';
        if (packageInput instanceof HTMLInputElement) {
            packageInput.value = name;
        }
        if (packageLabel) {
            packageLabel.textContent = name;
        }
        dialog.showModal();
        nameInput?.focus();
    }

    document.querySelectorAll('[data-request-package-open]').forEach((button) => {
        button.addEventListener('click', () => {
            openModal(button.getAttribute('data-package'));
        });
    });

    dialog.querySelectorAll('[data-request-package-close]').forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    dialog.addEventListener('click', (event) => {
        const rect = dialog.getBoundingClientRect();
        const inside =
            event.clientX >= rect.left &&
            event.clientX <= rect.right &&
            event.clientY >= rect.top &&
            event.clientY <= rect.bottom;

        if (!inside) {
            closeModal();
        }
    });

    dialog.addEventListener('close', reset);

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();

        const name = String(form.elements.namedItem('name')?.value ?? '').trim();
        const phone = String(form.elements.namedItem('phone')?.value ?? '').replace(/\s+/g, '');
        const email = String(form.elements.namedItem('email')?.value ?? '').trim();
        const selectedPackage = String(form.elements.namedItem('package')?.value ?? '').trim();

        setError('name', name ? '' : 'Please enter your name.');
        setError(
            'phone',
            TZ_PHONE.test(phone) ? '' : 'Use a 10-digit number starting with 06 or 07.',
        );
        setError('email', !email || EMAIL.test(email) ? '' : 'Please enter a valid email address.');

        if (!name || !TZ_PHONE.test(phone) || (email && !EMAIL.test(email))) {
            if (!name) {
                nameInput?.focus();
            } else if (!TZ_PHONE.test(phone)) {
                phoneInput?.focus();
            } else {
                emailInput?.focus();
            }
            return;
        }

        setLoading(true);

        try {
            await sendPackageRequest({
                name,
                phone,
                email,
                package: selectedPackage,
                url: form.dataset.action,
            });
            showSuccess();
        } catch (error) {
            const errors = error?.errors ?? {};
            setError('name', Array.isArray(errors.name) ? errors.name[0] : '');
            setError('phone', Array.isArray(errors.phone) ? errors.phone[0] : '');
            setError('email', Array.isArray(errors.email) ? errors.email[0] : '');

            if (!errors.name && !errors.phone && !errors.email) {
                setError('phone', error?.message || 'Could not send the request. Please try again.');
            }
        } finally {
            setLoading(false);
        }
    });
}

async function sendPackageRequest({ name, phone, email, package: packageName, url }) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const response = await fetch(url || '/package-request', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': token ?? '',
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify({ name, phone, email, package: packageName }),
    });

    const data = await response.json().catch(() => ({}));

    if (response.ok && data.ok) {
        return data;
    }

    const error = new Error(data.message || 'Could not send the request. Please try again.');
    error.errors = data.errors || {};
    throw error;
}

function initSampleCardDemo() {
    const root = document.querySelector('[data-sample-card-demo]');
    if (!(root instanceof HTMLElement)) {
        return;
    }

    const inviteScroll = root.querySelector('[data-demo-invite-scroll]');
    const clock = root.querySelector('[data-demo-clock]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function syncClock() {
        if (!(clock instanceof HTMLElement)) {
            return;
        }

        const now = new Date();
        clock.textContent = now.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
    }

    syncClock();

    if (reducedMotion) {
        root.dataset.stage = 'open';
        return;
    }

    const stages = [
        { name: 'idle', ms: 1000 },
        { name: 'notify', ms: 1500 },
        { name: 'pulse', ms: 1300 },
        { name: 'tap', ms: 450 },
        { name: 'open', ms: 900 },
        { name: 'scroll', ms: 3200 },
        { name: 'hold', ms: 1400 },
        { name: 'qr-focus', ms: 800 },
        { name: 'scan-enter', ms: 800 },
        { name: 'scanning', ms: 1800 },
        { name: 'checkin', ms: 700 },
        { name: 'checkin-hold', ms: 1800 },
        { name: 'events', ms: 4500 },
        { name: 'reset', ms: 700 },
    ];

    let index = 0;
    let timer = null;
    let raf = 0;
    let running = false;

    function cancelScroll() {
        if (raf) {
            cancelAnimationFrame(raf);
            raf = 0;
        }
    }

    function resetScroll() {
        cancelScroll();
        if (inviteScroll instanceof HTMLElement) {
            inviteScroll.scrollTop = 0;
        }
    }

    function qrScrollTarget() {
        if (!(inviteScroll instanceof HTMLElement)) {
            return 0;
        }

        const qr = root.querySelector('[data-demo-qr]');
        const max = Math.max(0, inviteScroll.scrollHeight - inviteScroll.clientHeight);

        if (!(qr instanceof HTMLElement)) {
            return max;
        }

        const top = qr.offsetTop - (inviteScroll.clientHeight - qr.offsetHeight) * 0.42;

        return Math.max(0, Math.min(top, max));
    }

    function pinToQr() {
        cancelScroll();
        if (inviteScroll instanceof HTMLElement) {
            inviteScroll.scrollTop = qrScrollTarget();
        }
    }

    function animateScroll() {
        if (!(inviteScroll instanceof HTMLElement)) {
            return;
        }

        cancelScroll();

        const start = inviteScroll.scrollTop;
        const distance = qrScrollTarget() - start;
        if (Math.abs(distance) < 8) {
            return;
        }

        const duration = 2600;
        const began = performance.now();

        const ease = (t) => (t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2);

        const step = (now) => {
            const progress = Math.min(1, (now - began) / duration);
            inviteScroll.scrollTop = start + distance * ease(progress);
            if (progress < 1) {
                raf = requestAnimationFrame(step);
            } else {
                raf = 0;
            }
        };

        raf = requestAnimationFrame(step);
    }

    function setStage(name) {
        root.dataset.stage = name;

        if (name === 'idle' || name === 'reset') {
            resetScroll();
        }

        if (name === 'scroll') {
            animateScroll();
        }

        if (name === 'qr-focus' || name === 'scan-enter' || name === 'scanning' || name === 'checkin' || name === 'checkin-hold' || name === 'events') {
            pinToQr();
        }
    }

    function stop() {
        running = false;
        if (timer) {
            clearTimeout(timer);
            timer = null;
        }
        cancelScroll();
    }

    function tick() {
        if (!running) {
            return;
        }

        const stage = stages[index];
        setStage(stage.name);
        timer = window.setTimeout(() => {
            index = (index + 1) % stages.length;
            tick();
        }, stage.ms);
    }

    function start() {
        if (running) {
            return;
        }

        running = true;
        syncClock();
        tick();
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stop();
            return;
        }

        start();
    });

    start();
}

function fileNameFromUrl(url, fallback) {
    try {
        const path = new URL(url, window.location.origin).pathname;
        const ext = path.split('.').pop()?.toLowerCase();
        if (ext && ext.length <= 5) {
            return `${fallback}.${ext}`;
        }
    } catch {
        // fall through
    }

    return fallback;
}

async function mediaFile(url, filename) {
    const response = await fetch(url);
    if (!response.ok) {
        throw new Error('Could not load the invitation card.');
    }

    const blob = await response.blob();
    const name = fileNameFromUrl(url, filename);
    const type = blob.type || 'application/octet-stream';

    return new File([blob], name, { type });
}

async function shareInviteCard(button) {
    const title = button.getAttribute('data-share-title') || 'Linkadi invitation';
    const text = button.getAttribute('data-share-text') || title;
    const url = button.getAttribute('data-share-url') || window.location.href;
    const mediaUrl = button.getAttribute('data-media-url');
    const filename = button.getAttribute('data-download-name') || 'invitation';

    if (navigator.share) {
        try {
            if (mediaUrl) {
                try {
                    const file = await mediaFile(mediaUrl, filename);
                    if (navigator.canShare?.({ files: [file] })) {
                        await navigator.share({ title, text, files: [file] });
                        return;
                    }
                } catch {
                    // Share the page link instead.
                }
            }

            await navigator.share({ title, text, url });
            return;
        } catch (error) {
            if (error?.name === 'AbortError') {
                return;
            }
        }
    }

    if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(url);
        button.setAttribute('data-copied', 'true');
        window.setTimeout(() => button.removeAttribute('data-copied'), 1600);
    }
}

async function downloadInviteCard(button) {
    const mediaUrl = button.getAttribute('data-media-url');
    if (!mediaUrl) {
        return;
    }

    try {
        const file = await mediaFile(mediaUrl, button.getAttribute('data-download-name') || 'invitation');
        const objectUrl = URL.createObjectURL(file);
        const link = document.createElement('a');
        link.href = objectUrl;
        link.download = file.name;
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(objectUrl);
    } catch {
        window.open(mediaUrl, '_blank', 'noopener');
    }
}

function initInviteCardActions() {
    document.querySelectorAll('[data-invite-share]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            shareInviteCard(button);
        });
    });

    document.querySelectorAll('[data-invite-download]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            downloadInviteCard(button);
        });
    });
}
