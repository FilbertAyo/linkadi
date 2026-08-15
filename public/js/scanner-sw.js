const CACHE_NAME = 'linkadi-scanner-v3';

const CDN_URLS = [
    'https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js',
    'https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js',
    'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js',
];

const LOCAL_PRECACHE = [
    '/vendor/html5-qrcode.min.js',
    '/vendor/alpine.min.js',
    '/js/scanner-offline.js',
];

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE_NAME).then(function (cache) {
            var localPromise = cache.addAll(LOCAL_PRECACHE).catch(function () {});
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
        return path === '/vendor/html5-qrcode.min.js'
            || path === '/vendor/alpine.min.js'
            || path === '/js/scanner-offline.js'
            || path === '/scanner-sw.js';
    } catch (e) {
        return false;
    }
}

function isCdnScannerScript(url) {
    return CDN_URLS.indexOf(url.split('#')[0].split('?')[0]) !== -1;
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
        event.respondWith(networkFirstCache(request));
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

function networkFirstCache(request) {
    return fetch(request, { cache: 'no-store' }).then(function (response) {
        if (response) {
            var copy = response.clone();
            caches.open(CACHE_NAME).then(function (cache) { cache.put(request, copy); });
        }
        return response;
    }).catch(function () {
        return caches.match(request);
    });
}

function cacheFirst(request) {
    return caches.match(request).then(function (cached) {
        if (cached) return cached;
        return fetch(request).then(function (response) {
            if (response && response.ok) {
                var copy = response.clone();
                caches.open(CACHE_NAME).then(function (cache) { cache.put(request, copy); });
            }
            return response;
        });
    });
}
