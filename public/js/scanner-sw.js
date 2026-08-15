const CACHE_NAME = 'linkadi-scanner-v4';

const CDN_URLS = [
    'https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js',
    'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js',
];

const LOCAL_PRECACHE = [
    '/scanner-libs/html5-qrcode.min.js',
    '/js/scanner-offline.js',
];

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE_NAME).then(function (cache) {
            var localPromise = Promise.all(LOCAL_PRECACHE.map(function (url) {
                return fetch(url, { cache: 'reload' })
                    .then(function (response) {
                        if (response && response.ok) return cache.put(url, response);
                    })
                    .catch(function () {});
            }));
            var cdnPromises = CDN_URLS.map(function (url) {
                return fetch(url, { mode: 'no-cors', cache: 'reload' })
                    .then(function (response) { return cache.put(url, response); })
                    .catch(function () {});
            });
            return Promise.all([localPromise].concat(cdnPromises));
        }).then(function () {
            return self.skipWaiting();
        })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(keys.filter(function (key) {
                return key !== CACHE_NAME;
            }).map(function (key) {
                return caches.delete(key);
            }));
        }).then(function () {
            return self.clients.claim();
        })
    );
});

function isScannerShell(url) {
    try {
        var parsed = new URL(url);
        return parsed.origin === self.location.origin
            && /\/admin\/events\/[^/]+\/scanner\/?$/.test(parsed.pathname);
    } catch (e) {
        return false;
    }
}

function isLocalScannerAsset(url) {
    try {
        var parsed = new URL(url);
        if (parsed.origin !== self.location.origin) return false;
        var path = parsed.pathname;
        return path === '/scanner-libs/html5-qrcode.min.js'
            || path === '/js/scanner-offline.js';
    } catch (e) {
        return false;
    }
}

function isCdnScannerScript(url) {
    var clean = url.split('#')[0].split('?')[0];
    return CDN_URLS.indexOf(clean) !== -1;
}

self.addEventListener('fetch', function (event) {
    var request = event.request;
    if (request.method !== 'GET') return;

    if (isScannerShell(request.url)) {
        event.respondWith(networkFirst(request));
        return;
    }

    if (isLocalScannerAsset(request.url)) {
        event.respondWith(cacheFirst(request));
        return;
    }

    if (isCdnScannerScript(request.url)) {
        event.respondWith(cacheFirst(request));
    }
});

function networkFirst(request) {
    return fetch(request).then(function (response) {
        if (response && response.ok) {
            var copy = response.clone();
            caches.open(CACHE_NAME).then(function (cache) { cache.put(request, copy); });
        }
        return response;
    }).catch(function () {
        return caches.match(request).then(function (cached) {
            return cached || caches.match(request, { ignoreSearch: true });
        });
    });
}

function cacheFirst(request) {
    return caches.match(request).then(function (cached) {
        if (cached) return cached;
        return fetch(request).then(function (response) {
            if (response) {
                var copy = response.clone();
                caches.open(CACHE_NAME).then(function (cache) { cache.put(request, copy); });
            }
            return response;
        });
    });
}
