// Service Worker ringan untuk PWA Chat Internal VYM (network-first, tidak pernah cache API/POST)
const CACHE_NAME = 'vym-chat-pwa-v5';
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
          { status: 200, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
        );
      })
    );
    return;
  }

  // Aset statis: cache-first agar tidak memicu puluhan request ulang setiap pindah halaman
  if (url.pathname.indexOf('/assets/') !== -1) {
    event.respondWith(
      caches.match(req).then(function (cached) {
        if (cached) return cached;
        return fetch(req).then(function (resp) {
          if (resp && resp.status === 200) {
            var clone = resp.clone();
            caches.open(CACHE_NAME).then(function (cache) { cache.put(req, clone); });
          }
          return resp;
        });
      })
    );
  }
});

// Klik notifikasi & Balas Langsung dari Notifikasi (Inline Reply ala WhatsApp)
self.addEventListener('notificationclick', function (event) {
  var notif = event.notification;
  var data = (notif && notif.data) ? notif.data : {};
  var roomId = parseInt(data.room_id || 0, 10);
  var msgId = parseInt(data.msg_id || 0, 10);
  var roomType = data.room_type || '';
  var targetUrl = data.url || (self.registration.scope + 'app' + (roomId ? ('?chat_room=' + roomId + (msgId ? ('&chat_msg=' + msgId) : '')) : ''));
  if (notif) notif.close();

  // Mode Balas Langsung dari Notifikasi (Android Chrome/PWA & Desktop Chrome/Edge)
  if (event.action === 'reply' && event.reply && String(event.reply).trim() && roomId > 0) {
    var replyText = String(event.reply).trim();
    var fd = new FormData();
    fd.append('room_id', String(roomId));
    fd.append('message', replyText);
    if (msgId > 0) fd.append('reply_to_id', String(msgId));

    var sendUrl = new URL('./internal_chat/send_message', self.location.href).href;
    event.waitUntil(
      fetch(sendUrl, {
        method: 'POST',
        credentials: 'include',
        body: fd
      }).then(function (resp) {
        return resp.json().catch(function () { return null; });
      }).then(function (res) {
        if (res && res.status === 'ok') {
          return self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clients) {
            clients.forEach(function (c) {
              try { c.postMessage({ type: 'icw-refresh-room', room_id: roomId }); } catch (e) {}
            });
          });
        }
        return self.registration.showNotification('Gagal membalas chat', {
          body: (res && res.msg) ? res.msg : 'Sesi login habis atau koneksi terputus. Klik untuk membuka chat.',
          icon: new URL('./assets/img/chat_icon_192.png', self.location.href).href,
          data: { room_id: roomId, msg_id: msgId, room_type: roomType, url: targetUrl }
        });
      }).catch(function () {
        return self.registration.showNotification('Gagal membalas chat', {
          body: 'Koneksi terputus. Klik untuk membuka chat.',
          icon: new URL('./assets/img/chat_icon_192.png', self.location.href).href,
          data: { room_id: roomId, msg_id: msgId, room_type: roomType, url: targetUrl }
        });
      })
    );
    return;
  }

  // Klik notifikasi / tombol Buka Chat -> fokuskan jendela chat atau buka tab baru
  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clients) {
      for (var i = 0; i < clients.length; i++) {
        var c = clients[i];
        if (c.url && c.url.indexOf('/internal_chat/app') !== -1) {
          try { c.postMessage({ type: 'icw-open-room', room_id: roomId, msg_id: msgId, room_type: roomType }); } catch (e) {}
          return c.focus();
        }
      }
      if (clients.length > 0) {
        try { clients[0].postMessage({ type: 'icw-open-room', room_id: roomId, msg_id: msgId, room_type: roomType }); } catch (e) {}
        return clients[0].focus();
      }
      if (self.clients.openWindow) {
        return self.clients.openWindow(targetUrl);
      }
    })
  );
});
