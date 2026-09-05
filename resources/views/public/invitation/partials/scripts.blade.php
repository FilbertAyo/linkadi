<script>
    (() => {
        const hint = document.querySelector('[data-invite-scroll-hint]');
        if (!hint) return;

        const onScroll = () => {
            hint.classList.toggle('is-hidden', window.scrollY > 48);
        };

        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    })();
</script>

<script>
    (() => {
        const root = document.getElementById('invite-countdown');
        if (!root) return;

        const startsAt = Date.parse(root.dataset.startsAt);
        const unitsEl = root.querySelector('[data-countdown-units]');
        const liveEl = root.querySelector('[data-countdown-live]');
        const daysEl = root.querySelector('[data-unit="days"]');
        const hoursEl = root.querySelector('[data-unit="hours"]');
        const minutesEl = root.querySelector('[data-unit="minutes"]');
        const secondsEl = root.querySelector('[data-unit="seconds"]');

        const pad = (value) => String(Math.max(0, value)).padStart(2, '0');

        const tick = () => {
            const remaining = startsAt - Date.now();

            if (!Number.isFinite(startsAt) || remaining <= 0) {
                unitsEl.classList.add('hidden');
                liveEl.classList.remove('hidden');
                return false;
            }

            const totalSeconds = Math.floor(remaining / 1000);
            daysEl.textContent = String(Math.floor(totalSeconds / 86400));
            hoursEl.textContent = pad(Math.floor((totalSeconds % 86400) / 3600));
            minutesEl.textContent = pad(Math.floor((totalSeconds % 3600) / 60));
            secondsEl.textContent = pad(totalSeconds % 60);

            return true;
        };

        if (tick()) {
            setInterval(tick, 1000);
        }
    })();
</script>

<script>
    (() => {
        const card = document.getElementById('invite-card');
        if (!card) return;

        const statusUrl = card.dataset.statusUrl;
        const CELEBRATED_KEY = statusUrl ? 'linkadi:celebrated:' + statusUrl : null;

        const initialStatus = card.dataset.status || 'invited';
        const initialCheckedAt = card.dataset.checkedInAt || '';
        let currentStatus = initialStatus;
        let currentCheckedAt = initialCheckedAt;

        const isArrived = (s) => s === 'arrived';
        const isPartial = (s) => s === 'partial';

        const alreadyCelebrated = () => {
            if (!CELEBRATED_KEY) return false;
            try { return sessionStorage.getItem(CELEBRATED_KEY) === '1'; }
            catch (_) { return false; }
        };

        const markCelebrated = () => {
            if (!CELEBRATED_KEY) return;
            try { sessionStorage.setItem(CELEBRATED_KEY, '1'); } catch (_) {}
        };

        const celebrate = (statusJustBecame) => {
            if (alreadyCelebrated()) return;
            markCelebrated();

            const overlay = document.createElement('div');
            overlay.className = 'scan-celebration';
            overlay.setAttribute('aria-live', 'polite');
            overlay.innerHTML = `
                <div class="scan-celebration__backdrop"></div>
                <div class="scan-celebration__card">
                    <div class="scan-celebration__icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="26" height="26">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </div>
                    <p class="text-sm uppercase tracking-widest text-emerald-700 font-medium">Karibu!</p>
                    <p class="mt-1 text-lg font-semibold text-gray-900" data-celebration-name></p>
                    <p class="mt-1 text-xs text-gray-500" data-celebration-sub></p>
                </div>
            `;

            const firstName = (function () {
                const full = @json($guest->full_name ?? '');
                return (full || '').trim().split(/\s+/)[0] || '';
            })();

            overlay.querySelector('[data-celebration-name]').textContent =
                firstName ? `Welcome, ${firstName}` : 'Welcome to the event';
            overlay.querySelector('[data-celebration-sub]').textContent =
                statusJustBecame === 'partial'
                    ? 'You have been checked in — enjoy the event.'
                    : "You're all checked in — enjoy the event.";

            document.body.appendChild(overlay);

            const colors = ['#8e1616', '#059669', '#f59e0b', '#3b82f6', '#ec4899', '#a855f7'];
            const pieces = 32;
            const startX = window.innerWidth / 2;
            for (let i = 0; i < pieces; i++) {
                const piece = document.createElement('span');
                piece.className = 'scan-confetti';
                const angle = (Math.random() - 0.5) * Math.PI;
                const distance = 120 + Math.random() * 180;
                piece.style.left = (startX + Math.cos(angle) * distance * 0.6) + 'px';
                piece.style.background = colors[i % colors.length];
                piece.style.setProperty('--tx', ((Math.random() - 0.5) * 240) + 'px');
                piece.style.setProperty('--tr', ((Math.random() * 720) - 360) + 'deg');
                piece.style.animationDuration = (2.2 + Math.random() * 1.4) + 's';
                piece.style.animationDelay = (Math.random() * 0.25) + 's';
                document.body.appendChild(piece);
                setTimeout(() => piece.remove(), 4000);
            }

            setTimeout(() => {
                overlay.classList.add('dismissing');
                setTimeout(() => overlay.remove(), 420);
            }, 3200);
        };

        const applyStatusToDom = (data) => {
            const welcome = card.querySelector('[data-welcome-panel]');
            const entryPass = card.querySelector('[data-entry-pass]');

            if (isArrived(data.checkin_status)) {
                if (entryPass) entryPass.classList.add('hidden');
                if (welcome) {
                    welcome.classList.remove('hidden');
                    welcome.innerHTML = arrivedPanelHtml(data);
                }
            } else if (isPartial(data.checkin_status)) {
                if (entryPass) entryPass.classList.remove('hidden');
                if (welcome) {
                    welcome.classList.remove('hidden');
                    welcome.innerHTML = partialPanelHtml(data);
                }
            }
        };

        const escapeHtml = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[m]));

        const formatTime = (iso) => {
            if (!iso) return '';
            const d = new Date(iso);
            if (isNaN(d)) return '';
            return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        };

        const firstNameForPanel = (function () {
            const full = @json($guest->full_name ?? '');
            return escapeHtml((full || '').trim().split(/\s+/)[0] || '');
        })();

        const arrivedPanelHtml = (data) => {
            const timeStr = formatTime(data.checked_in_at);
            const timeMarkup = timeStr
                ? `Checked in at <time datetime="${escapeHtml(data.checked_in_at)}">${escapeHtml(timeStr)}</time>`
                : 'Enjoy the event';
            return `
                <div class="invite-section text-center">
                    <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-emerald-600 text-white mb-2 shadow-sm" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </div>
                    <p class="text-sm uppercase tracking-widest text-emerald-700">You're in</p>
                    <p class="mt-1 text-xl font-semibold text-gray-900">${firstNameForPanel ? 'Karibu, ' + firstNameForPanel + '!' : 'Karibu!'}</p>
                    <p class="mt-1 text-xs text-gray-500">${timeMarkup}</p>
                </div>
            `;
        };

        const partialPanelHtml = (data) => `
            <div class="invite-section text-center">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-amber-500 text-white mb-2 shadow-sm" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M22 11h-6"></path>
                    </svg>
                </div>
                <p class="text-sm uppercase tracking-widest text-amber-700">Partial check-in</p>
                <p class="mt-1 text-xl font-semibold text-gray-900">${data.arrived_count} of ${data.party_size} arrived</p>
                <p class="mt-1 text-xs text-gray-600">${data.remaining_count} remaining — the same QR can still be scanned for the rest of your party.</p>
            </div>
        `;

        const wasRecentlyScanned = () => {
            if (!currentCheckedAt) return false;
            const at = new Date(currentCheckedAt).getTime();
            if (isNaN(at)) return false;
            return (Date.now() - at) < 2 * 60 * 1000;
        };

        if ((isArrived(currentStatus) || isPartial(currentStatus)) && wasRecentlyScanned()) {
            setTimeout(() => celebrate(currentStatus), 300);
        }

        if (!statusUrl) return;

        let pollTimer = null;
        let inFlight = false;

        const pollOnce = async () => {
            if (inFlight) return;
            inFlight = true;
            try {
                const res = await fetch(statusUrl, {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store',
                });
                if (!res.ok) return;
                const data = await res.json();
                const newStatus = data.checkin_status;

                const becameArrived = !isArrived(currentStatus) && isArrived(newStatus);
                const becamePartial = !isPartial(currentStatus) && !isArrived(currentStatus) && isPartial(newStatus);
                const gainedArrival =
                    isPartial(currentStatus) && isPartial(newStatus)
                    && (data.arrived_count | 0) > (parseInt(card.dataset.arrivedCount, 10) || 0);

                if (becameArrived || becamePartial || gainedArrival) {
                    applyStatusToDom(data);
                    celebrate(newStatus);
                } else if (newStatus !== currentStatus) {
                    applyStatusToDom(data);
                }

                currentStatus = newStatus;
                currentCheckedAt = data.checked_in_at || currentCheckedAt;
                card.dataset.status = newStatus;
                card.dataset.arrivedCount = String(data.arrived_count | 0);
            } catch (_) {
            } finally {
                inFlight = false;
            }
        };

        const startPolling = () => {
            stopPolling();
            pollOnce();
            pollTimer = setInterval(pollOnce, 5000);
        };
        const stopPolling = () => {
            if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
        };

        if (document.visibilityState === 'visible') startPolling();
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') startPolling();
            else stopPolling();
        });
        window.addEventListener('pagehide', stopPolling);
    })();
</script>

<script>
    (() => {
        const root = document.documentElement;
        const boot = document.querySelector('[data-invite-boot]');
        const envelope = document.querySelector('[data-invite-envelope]');
        const key = root.getAttribute('data-invite-boot-key');
        const storageKey = key ? 'linkadi:invite-ready:' + key : '';
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const fastReveal = root.hasAttribute('data-invite-fast-reveal');
        let prepared = false;
        let opened = false;

        const markPrepared = () => {
            try { if (storageKey) sessionStorage.setItem(storageKey, '1'); } catch (_) {}
        };

        const showEnvelope = () => {
            if (prepared) return;
            prepared = true;

            const seal = () => {
                root.classList.remove('invite-booting');
                root.classList.add('invite-sealed');
                markPrepared();
                boot?.remove();
            };

            if (!boot || root.classList.contains('invite-sealed') || root.classList.contains('invite-ready') || reduced) {
                seal();
                return;
            }

            boot.classList.add('is-leaving');
            window.setTimeout(seal, 350);
        };

        const openInvitation = () => {
            if (opened) return;
            opened = true;

            const reveal = () => {
                root.classList.remove('invite-booting', 'invite-sealed');
                root.classList.add('invite-ready');
                window.dispatchEvent(new Event('invite-ready'));
                envelope?.remove();
                boot?.remove();
            };

            if (!envelope || reduced) {
                reveal();
                return;
            }

            if (fastReveal) {
                envelope.classList.add('is-opening');
                window.setTimeout(() => {
                    envelope.classList.add('is-leaving');
                    window.setTimeout(reveal, 320);
                }, 420);
                return;
            }

            envelope.classList.add('is-opening');
            window.setTimeout(() => {
                envelope.classList.add('is-leaving');
                window.setTimeout(reveal, 420);
            }, 1200);
        };

        if (envelope) {
            envelope.addEventListener('click', openInvitation);
        }

        if (root.classList.contains('invite-ready')) {
            opened = true;
            envelope?.remove();
            boot?.remove();
            return;
        }

        if (fastReveal) {
            showEnvelope();
            window.setTimeout(openInvitation, reduced ? 120 : 280);
            return;
        }

        if (root.classList.contains('invite-sealed') || !boot) {
            showEnvelope();
            return;
        }

        window.setTimeout(showEnvelope, reduced ? 300 : 900);
        window.setTimeout(showEnvelope, 1800);
    })();
</script>

<script>
    (() => {
        const jump = document.querySelector('[data-invite-pass-jump]');
        const pass = document.querySelector('[data-entry-pass]');
        if (!jump || !pass) return;

        const update = () => {
            if (pass.classList.contains('hidden')) {
                jump.classList.remove('is-visible');
                return;
            }

            const rect = pass.getBoundingClientRect();
            const inView = rect.top < (window.innerHeight - 72) && rect.bottom > 88;
            jump.classList.toggle('is-visible', window.scrollY > 88 && !inView);
        };

        jump.addEventListener('click', (event) => {
            event.preventDefault();
            pass.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        window.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update, { passive: true });
        window.addEventListener('invite-ready', update);
        new MutationObserver(update).observe(pass, { attributes: true, attributeFilter: ['class'] });
        update();
    })();
</script>
