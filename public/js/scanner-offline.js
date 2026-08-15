(function (window) {
    'use strict';

    var DB_VERSION = 2;

    function openDb(eventId) {
        return new Promise(function (resolve, reject) {
            var request = indexedDB.open('linkadi-scanner-' + eventId, DB_VERSION);
            request.onupgradeneeded = function (event) {
                var db = event.target.result;
                if (!db.objectStoreNames.contains('guests')) {
                    var guests = db.createObjectStore('guests', { keyPath: 'uuid' });
                    guests.createIndex('guest_code', 'guest_code', { unique: false });
                    guests.createIndex('invite_code', 'invite_code', { unique: false });
                }
                if (!db.objectStoreNames.contains('pending')) {
                    db.createObjectStore('pending', { keyPath: 'client_id' });
                }
                if (!db.objectStoreNames.contains('meta')) {
                    db.createObjectStore('meta', { keyPath: 'key' });
                }
            };
            request.onsuccess = function () { resolve(request.result); };
            request.onerror = function () { reject(request.error); };
        });
    }

    function txDone(tx) {
        return new Promise(function (resolve, reject) {
            tx.oncomplete = function () { resolve(); };
            tx.onerror = function () { reject(tx.error); };
            tx.onabort = function () { reject(tx.error); };
        });
    }

    function requestToPromise(request) {
        return new Promise(function (resolve, reject) {
            request.onsuccess = function () { resolve(request.result); };
            request.onerror = function () { reject(request.error); };
        });
    }

    function normalize(value) {
        return (value || '').toString().toLowerCase().replace(/\s+/g, ' ').trim();
    }

    function digits(value) {
        return (value || '').toString().replace(/\D+/g, '');
    }

    function padGuestCode(code) {
        var match = String(code || '').toUpperCase().match(/^G-(\d+)$/);
        if (!match) return null;
        return 'G-' + match[1].padStart(5, '0');
    }

    function normalizePartySize(value) {
        var n = parseInt(value, 10);
        return isFinite(n) && n > 0 ? n : 1;
    }

    function normalizeGuest(guest) {
        if (!guest) return guest;
        var partySize = normalizePartySize(guest.party_size);
        var arrived = Math.min(partySize, Math.max(0, parseInt(guest.arrived_count, 10) || 0));
        guest.party_size = partySize;
        guest.arrived_count = arrived;
        guest.remaining = Math.max(0, partySize - arrived);
        guest.checked_in = arrived >= partySize && partySize > 0;
        guest.checkin_status = arrived <= 0 ? 'invited' : (arrived >= partySize ? 'arrived' : 'partial');
        return guest;
    }

    function searchGuests(guests, query) {
        var q = normalize(query);
        if (q.length < 1) return [];
        var qDigits = digits(query);
        var qUpper = q.toUpperCase();
        var results = [];

        for (var i = 0; i < guests.length; i++) {
            var guest = guests[i];
            var name = normalize(guest.full_name);
            var phone = normalize(guest.phone);
            var code = normalize(guest.guest_code);
            var invite = normalize(guest.invite_code);
            var phoneDigits = digits(guest.phone);
            var matches = name.indexOf(q) !== -1
                || phone.indexOf(q) !== -1
                || code.indexOf(q) !== -1
                || (invite && invite.indexOf(q) !== -1)
                || (guest.invite_code && String(guest.invite_code).toUpperCase().indexOf(qUpper) !== -1)
                || (qDigits.length >= 3 && phoneDigits.indexOf(qDigits) !== -1);

            if (matches) results.push(guest);
            if (results.length >= 40) break;
        }

        results.sort(function (a, b) {
            var aFull = (a.arrived_count || 0) >= (a.party_size || 1);
            var bFull = (b.arrived_count || 0) >= (b.party_size || 1);
            if (aFull !== bFull) return aFull ? 1 : -1;
            return String(a.full_name || '').localeCompare(String(b.full_name || ''));
        });

        return results.slice(0, 25);
    }

    function findByPayload(guests, token) {
        var raw = String(token || '').trim();
        if (!raw) return null;

        var inviteMatch = raw.match(/\/g\/([A-Za-z0-9]+)/i);
        if (inviteMatch) {
            var fromUrl = inviteMatch[1].toUpperCase();
            return guests.find(function (guest) {
                return String(guest.invite_code || '').toUpperCase() === fromUrl;
            }) || null;
        }

        var upper = raw.toUpperCase();
        var padded = padGuestCode(upper);
        if (padded) {
            return guests.find(function (guest) {
                var code = String(guest.guest_code || '').toUpperCase();
                return code === padded || code === upper;
            }) || null;
        }

        if (/^[A-Z0-9]{8,12}$/.test(upper)) {
            var byInvite = guests.find(function (guest) {
                return String(guest.invite_code || '').toUpperCase() === upper;
            });
            if (byInvite) return byInvite;
        }

        return guests.find(function (guest) { return guest.uuid === raw; }) || null;
    }

    function guestLabel(guest) {
        return guest.vip_category || guest.category || 'Regular';
    }

    var ScannerOffline = {
        eventId: null,
        db: null,
        guests: [],
        syncedAt: null,

        async init(eventId) {
            this.eventId = String(eventId);
            this.db = await openDb(this.eventId);
            await this.loadFromDb();
            return this;
        },

        async loadFromDb() {
            if (!this.db) return;
            var tx = this.db.transaction(['guests', 'meta'], 'readonly');
            var raw = await requestToPromise(tx.objectStore('guests').getAll());
            this.guests = (raw || []).map(normalizeGuest);
            var meta = await requestToPromise(tx.objectStore('meta').get('synced_at'));
            this.syncedAt = meta ? meta.value : null;
        },

        async replaceGuests(guests, syncedAt) {
            this.guests = (Array.isArray(guests) ? guests : []).map(normalizeGuest);
            this.syncedAt = syncedAt || new Date().toISOString();
            if (!this.db) return;
            var tx = this.db.transaction(['guests', 'meta'], 'readwrite');
            tx.objectStore('guests').clear();
            this.guests.forEach(function (guest) { tx.objectStore('guests').put(guest); });
            tx.objectStore('meta').put({ key: 'synced_at', value: this.syncedAt });
            await txDone(tx);
        },

        search: function (query) { return searchGuests(this.guests, query); },
        findByPayload: function (token) { return findByPayload(this.guests, token); },
        findByUuid: function (uuid) { return this.guests.find(function (g) { return g.uuid === uuid; }) || null; },

        async persistGuest(guest) {
            if (!this.db) return;
            var tx = this.db.transaction('guests', 'readwrite');
            tx.objectStore('guests').put(guest);
            await txDone(tx);
        },

        async incrementArrival(uuid, delta, checkedInAt) {
            var guest = this.findByUuid(uuid);
            if (!guest) return null;
            var partySize = normalizePartySize(guest.party_size);
            var newArrived = Math.min(partySize, (guest.arrived_count || 0) + Math.max(1, delta || 1));
            guest.arrived_count = newArrived;
            guest.remaining = Math.max(0, partySize - newArrived);
            guest.checked_in = newArrived >= partySize;
            guest.checkin_status = newArrived >= partySize ? 'arrived' : (newArrived > 0 ? 'partial' : 'invited');
            guest.checked_in_at = guest.checked_in_at || checkedInAt || new Date().toISOString();
            await this.persistGuest(guest);
            return guest;
        },

        async mergeServerGuest(serverGuest, checkedInAt) {
            if (!serverGuest || !serverGuest.uuid) return null;
            var guest = this.findByUuid(serverGuest.uuid);
            if (!guest) return null;
            var partySize = normalizePartySize(serverGuest.party_size || guest.party_size);
            var arrived = Math.min(partySize, Math.max(guest.arrived_count || 0, parseInt(serverGuest.arrived_count, 10) || 0));
            guest.party_size = partySize;
            guest.arrived_count = arrived;
            guest.remaining = Math.max(0, partySize - arrived);
            guest.checked_in = arrived >= partySize;
            guest.checkin_status = arrived <= 0 ? 'invited' : (arrived >= partySize ? 'arrived' : 'partial');
            guest.checked_in_at = guest.checked_in_at || checkedInAt || new Date().toISOString();
            await this.persistGuest(guest);
            return guest;
        },

        async enqueue(guest, source, arrivedCount) {
            var item = {
                client_id: (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + '-' + Math.random().toString(16).slice(2),
                uuid: guest.uuid,
                guest_code: guest.guest_code,
                checked_in_at: guest.checked_in_at || new Date().toISOString(),
                source: source || 'scan',
                arrived_count: Math.max(1, arrivedCount || 1),
            };
            if (this.db) {
                var tx = this.db.transaction('pending', 'readwrite');
                tx.objectStore('pending').put(item);
                await txDone(tx);
            }
            return item;
        },

        async pending() {
            if (!this.db) return [];
            return requestToPromise(this.db.transaction('pending', 'readonly').objectStore('pending').getAll());
        },

        async pendingCount() { var items = await this.pending(); return items.length; },

        async removePending(clientIds) {
            if (!this.db || !clientIds || !clientIds.length) return;
            var tx = this.db.transaction('pending', 'readwrite');
            var store = tx.objectStore('pending');
            clientIds.forEach(function (id) { store.delete(id); });
            await txDone(tx);
        },

        guestLabel: guestLabel,
    };

    window.ScannerOffline = ScannerOffline;
})(window);
