const CACHE_NAME = 'linkadi-scanner-v1';
const PRECACHE = [
    '/vendor/html5-qrcode.min.js',
    '/vendor/alpine.min.js',
    '/js/scanner-offline.js',
];

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE_NAME).then(function (cache) {
            return cache.addAll(PRECACHE).catch(function () {});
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
        return /\/admin\/events\/[^/]+\/scanner\/?$/.test(parsed.pathname);
    } catch (e) {
        return false;
    }
}

function isStaticAsset(url) {
    try {
        var path = new URL(url).pathname;
        return path.indexOf('/vendor/') === 0
            || path.indexOf('/js/scanner-offline.js') === 0
            || path.indexOf('/build/') === 0
            || path.indexOf('/images/') === 0
            || path.indexOf('/fonts/') === 0;
    } catch (e) {
        return false;
    }
}

self.addEventListener('fetch', function (event) {
    var request = event.request;
    if (request.method !== 'GET') return;

    var url;
    try {
        url = new URL(request.url);
    } catch (e) {
        return;
    }

    if (url.origin !== self.location.origin) return;

    if (isScannerShell(request.url)) {
        event.respondWith(networkFirst(request));
        return;
    }

    if (isStaticAsset(request.url)) {
        event.respondWith(cacheFirst(request));
    }
});

function networkFirst(request) {
    return fetch(request).then(function (response) {
        if (response && response.ok) {
            var copy = response.clone();
            caches.open(CACHE_NAME).then(function (cache) {
                cache.put(request, copy);
            });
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
            if (response && response.ok) {
                var copy = response.clone();
                caches.open(CACHE_NAME).then(function (cache) {
                    cache.put(request, copy);
                });
            }
            return response;
        });
    });
}
