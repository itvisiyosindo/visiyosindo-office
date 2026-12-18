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

        // Daftarkan Service Worker khusus scope /internal_chat/ agar link Office/Helpdesk tetap buka di browser
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register(BASE + 'chat-sw.js', { scope: BASE + 'internal_chat/' }).catch(function() {});
        }

        var deferredPrompt = null;
        var isStandalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)
            || window.navigator.standalone === true;

        function refreshInstallBtn() {
            var $btn = $('#icw-btn-install-pwa');
            if (!$btn.length) return;
            if (isStandalone) {
                $btn.hide();
            } else {
                $btn.show();
            }
        }

        window.addEventListener('beforeinstallprompt', function(e) {
            e.preventDefault();
            deferredPrompt = e;
            refreshInstallBtn();
        });
        window.addEventListener('appinstalled', function() {
            deferredPrompt = null;
            isStandalone = true;
            refreshInstallBtn();
        });

        $(function() {
            refreshInstallBtn();
            $('#icw-btn-install-pwa').on('click', function() {
                if (deferredPrompt) {
                    deferredPrompt.prompt();
                    deferredPrompt.userChoice.then(function() {
                        deferredPrompt = null;
                    });
                    return;
                }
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
            });
        });
    })();
    </script>
</body>
</html>
