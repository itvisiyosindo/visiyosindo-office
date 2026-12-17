// Service Worker ringan untuk PWA Chat Internal VYM (network-first, tidak pernah cache API/POST)
const CACHE_NAME = 'vym-chat-pwa-v1';
const STATIC_ASSETS = [
  './assets/img/chat_icon_192.png',
  './assets/img/chat_icon_512.png',
  './assets/vendor/font-awesome/css/all.min.css',
  './assets/vendor/jquery/jquery.js'
];

self.addEventListener('install', function (event) {
  self.skipWaiting();
  event.waitUntil(
    caches.open(CACHE_NAME).then(function (cache) {
      return cache.addAll(STATIC_ASSETS).catch(function () { return null; });
    })
  );
});

self.addEventListener('activate', function (event) {
  event.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(
        keys.filter(function (k) { return k !== CACHE_NAME; }).map(function (k) { return caches.delete(k); })
      );
    }).then(function () { return self.clients.claim(); })
  );
});

self.addEventListener('fetch', function (event) {
  var req = event.request;
  if (req.method !== 'GET') return;

  var url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Jangan pernah cache endpoint API chat / upload dinamis agar data selalu real-time
  if (url.pathname.indexOf('/internal_chat/') !== -1 && url.pathname.indexOf('/internal_chat/app') === -1) {
    return;
  }

  // Navigasi halaman: network-first dengan pesan offline ramah bila putus koneksi
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(function () {
        return new Response(
          '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Chat VYM — Offline</title>' +
          '<style>body{font-family:sans-serif;background:#0f172a;color:#f8fafc;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;text-align:center;}' +
          '.box{max-width:340px;background:#1e293b;padding:24px;border-radius:14px;border:1px solid rgba(255,255,255,0.1);}' +
          'button{margin-top:14px;background:#2563eb;color:#fff;border:none;padding:9px 18px;border-radius:8px;font-weight:700;cursor:pointer;}</style></head>' +
          '<body><div class="box"><h3>Koneksi Terputus</h3><p style="font-size:13px;color:#cbd5e1;">Chat Internal VYM memerlukan koneksi internet. Periksa jaringan Anda lalu coba lagi.</p>' +
          '<button onclick="location.reload()">Coba Lagi</button></div></body></html>',
          { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
        );
      })
    );
    return;
  }

  // Aset statis: network-first dengan fallback cache
  if (url.pathname.indexOf('/assets/') !== -1) {
    event.respondWith(
      fetch(req).then(function (resp) {
        if (resp && resp.status === 200) {
          var clone = resp.clone();
          caches.open(CACHE_NAME).then(function (cache) { cache.put(req, clone); });
        }
        return resp;
      }).catch(function () {
        return caches.match(req);
      })
    );
  }
});
