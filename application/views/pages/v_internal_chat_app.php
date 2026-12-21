<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<!doctype html>
<html lang="id">
<head>
    <base href="<?= base_url() ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Chat Internal VYM</title>
    <meta name="theme-color" content="#0f172a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Chat VYM">
    <script>
    // Tangkap beforeinstallprompt sejak <head> sebelum manifest/jQuery selesai dimuat agar tidak pernah terlewat
    window.__icwDeferredPrompt = null;
    window.__icwAppInstalled = false;
    window.addEventListener('beforeinstallprompt', function(e) {
        e.preventDefault();
        window.__icwDeferredPrompt = e;
        if (typeof window.__icwRefreshInstallBtn === 'function') window.__icwRefreshInstallBtn();
    });
    window.addEventListener('appinstalled', function() {
        window.__icwDeferredPrompt = null;
        window.__icwAppInstalled = true;
        if (typeof window.__icwRefreshInstallBtn === 'function') window.__icwRefreshInstallBtn();
    });
    </script>
    <link rel="manifest" href="<?= base_url('chat-manifest.json') ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= base_url('assets/img/chat_icon_192.png') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('assets/img/chat_icon_192.png') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/font-awesome/css/all.min.css') ?>">
    <style>
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            overscroll-behavior: none;
            -webkit-tap-highlight-color: transparent;
            background: #0f172a;
        }
    </style>
</head>
<body class="icw-standalone-app">
    <script src="<?= base_url('assets/vendor/jquery/jquery.js') ?>"></script>
    <?php include APPPATH . 'views/includes_internal_chat_widget.php'; ?>
    <script>
    (function() {
        var BASE = (document.querySelector('base') && document.querySelector('base').href) || (window.location.origin + '/');
        if (BASE.slice(-1) !== '/') BASE += '/';

        // Daftarkan Service Worker khusus scope /internal_chat/ & bersihkan SW root lama (sebelum pembatasan scope)
        if ('serviceWorker' in navigator) {
            if (navigator.serviceWorker.getRegistrations) {
                navigator.serviceWorker.getRegistrations().then(function(regs) {
                    regs.forEach(function(r) {
                        var swUrl = (r.active && r.active.scriptURL) || (r.waiting && r.waiting.scriptURL) || (r.installing && r.installing.scriptURL) || '';
                        if (r.scope === BASE && swUrl.indexOf('chat-sw.js') !== -1) {
                            r.unregister().catch(function() {});
                        }
                    });
                }).catch(function() {});
            }
            navigator.serviceWorker.register(BASE + 'chat-sw.js', { scope: BASE + 'internal_chat/' }).catch(function() {});
        }

        function isRunningStandalone() {
            return window.__icwAppInstalled
                || (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)
                || window.navigator.standalone === true;
        }

        function refreshInstallBtn() {
            var btn = document.getElementById('icw-btn-install-pwa');
            if (!btn) return;
            btn.style.display = isRunningStandalone() ? 'none' : '';
        }
        window.__icwRefreshInstallBtn = refreshInstallBtn;

        function showManualInstallGuide() {
            var ua = navigator.userAgent || '';
            var isIos = /iPhone|iPad|iPod/i.test(ua);
            if (isIos) {
                alert(
                    'Cara Install Chat VYM di iPhone / iPad:\n\n' +
                    '1. Ketuk tombol Share (ikon kotak panah ke atas) di bawah Safari.\n' +
                    '2. Pilih "Add to Home Screen" / "Tambahkan ke Layar Utama".\n' +
                    '3. Ketuk "Add / Tambah".\n\n' +
                    'Ikon Chat VYM akan langsung muncul di layar utama HP Anda.'
                );
            } else {
                alert(
                    'Cara Install Aplikasi Chat VYM:\n\n' +
                    '• Chrome / Edge Laptop: Klik ikon Install (layar panah bawah) di ujung kanan address bar, atau menu titik tiga (⋮) → "Install Chat Internal VYM".\n' +
                    '• Chrome Android: Ketuk menu titik tiga (⋮) di kanan atas → pilih "Install app" / "Tambahkan ke layar utama".'
                );
            }
        }

        function bindInstallBtn() {
            refreshInstallBtn();
            var btn = document.getElementById('icw-btn-install-pwa');
            if (!btn || btn.__icwInstallBound) return;
            btn.__icwInstallBound = true;
            btn.addEventListener('click', function() {
                var dp = window.__icwDeferredPrompt;
                if (dp) {
                    window.__icwDeferredPrompt = null;
                    try {
                        var res = dp.prompt();
                        if (res && typeof res.catch === 'function') {
                            res.catch(showManualInstallGuide);
                        }
                        if (dp.userChoice && typeof dp.userChoice.then === 'function') {
                            dp.userChoice.then(function(choice) {
                                if (choice && choice.outcome === 'accepted') {
                                    window.__icwAppInstalled = true;
                                    refreshInstallBtn();
                                }
                            }).catch(function() {});
                        }
                    } catch (e) {
                        showManualInstallGuide();
                    }
                    return;
                }
                showManualInstallGuide();
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bindInstallBtn);
        } else {
            bindInstallBtn();
        }
    })();
    </script>
</body>
</html>
