<!-- start: header -->
<?php setlocale(LC_TIME, 'id_ID.utf8'); ?>
<header class="header">
    <div class="logo-container">
        <a href="<?= base_url() ?>" class="logo">
            <div class="brand-wrapper">
                <div class="brand-logo-box">
                    <img src="<?= base_url('assets/img/favicon.png') ?>" alt="Logo" class="brand-logo-img">
                </div>
                <div class="brand-text-box">
                    <?= $this->config->item('apps_logo_text') ?>
                </div>
            </div>
        </a>
        <div class="d-md-none toggle-sidebar-left" data-toggle-class="sidebar-left-opened" data-target="html" data-fire-event="sidebar-left-opened">
            <i class="fas fa-bars" aria-label="Toggle sidebar"></i>
        </div>
    </div>

    <!-- start: search & user box -->
    <div class="header-right">
        <!-- Modern Clock & Date Widget -->
        <div class="header-clock-widget d-none d-sm-flex mr-auto">
            <div class="clock-icon">
                <i class="far fa-clock"></i>
            </div>
            <div class="clock-text-wrapper">
                <span id="clock" class="clock-time"></span>
                <span class="clock-date"><?= hariIndo(date('l')) . ', ' . indo_dates(date("Y-m-d")) ?></span>
            </div>
        </div>

        <span class="separator"></span>

        <!-- Modern User Profile -->
        <div id="userbox" class="userbox-modern">
            <div class="user-avatar-circle">
                <?php
                $CI = &get_instance();
                $user_data = $CI->db->select('file_foto')->from('pengguna')->where('pengguna_id', sessPenggunaId())->get()->row();
                $file_foto = !empty($user_data->file_foto) ? $user_data->file_foto : null;
                if ($file_foto):
                ?>
                    <img src="<?= base_url('uploads/file_karyawan/foto/' . $file_foto) ?>" alt="<?= sessNama() ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;" />
                <?php else: ?>
                    <?= substr(sessNama(), 0, 1); ?>
                <?php endif; ?>
            </div>
            <div class="user-info-wrapper d-none d-md-flex">
                <span class="user-greeting">Assalamualaikum,</span>
                <span class="user-name"><?= $this->session->userdata('nama'); ?></span>
            </div>
        </div>

        <span class="separator"></span>

        <!-- Modern Notification Dropdown -->
        <div id="notifikasibox" class="notif-dropdown-wrapper">
            <?php
            $this->load->helper('encrypt_helper');
            $totalnotif = (int)totalnotifikasimasuk();
            $initialNotifRows = $totalnotif > 0 ? (array)notifikasimasuk() : [];
            $initialUid = (int)sessPenggunaId();
            $initialItemsJs = [];
            foreach (array_slice($initialNotifRows, 0, 25) as $ir) {
                $irRawLink = !empty($ir->link) ? (string)decryptvym($ir->link) : '';
                $irUrl = ($irRawLink === '') ? base_url('dashboard') : (preg_match('#^https?://#i', $irRawLink) ? $irRawLink : base_url(ltrim($irRawLink, '/')));
                $irTs = !empty($ir->data_created) ? strtotime($ir->data_created) : false;
                $initialItemsJs[] = [
                    'id'           => (int)$ir->id,
                    'dari'         => (string)($ir->dari ?? 'Sistem Office'),
                    'kepada'       => (string)($ir->kepada ?? ''),
                    'keterangan'   => (string)($ir->keterangan ?? ''),
                    'url'          => $irUrl,
                    'data_created' => (string)($ir->data_created ?? ''),
                    'time_short'   => $irTs ? date('H:i', $irTs) : ''
                ];
            }
            $initialPayload = [
                'ok'             => ($initialUid > 0),
                'uid'            => $initialUid,
                'is_super_admin' => ($initialUid === 1),
                'total'          => $totalnotif,
                'items'          => $initialItemsJs
            ];
            $initialJsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
            if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
                $initialJsonFlags |= JSON_INVALID_UTF8_SUBSTITUTE;
            }
            $initialPayloadJson = json_encode($initialPayload, $initialJsonFlags) ?: '{"ok":false,"uid":0,"total":0,"items":[]}';
            ?>
            <div class="dropdown dropdown-notif">
                <a href="#" class="notif-toggle" id="notifDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <div id="vymNotifIconBox" class="notif-icon-box <?= $totalnotif > 0 ? 'has-notifications' : '' ?>">
                        <i class="far fa-envelope"></i>
                        <span id="vymNotifBadge" class="notif-badge-num" style="<?= $totalnotif > 0 ? '' : 'display:none;' ?>"><?= $totalnotif ?></span>
                    </div>
                </a>

                <div class="dropdown-menu dropdown-menu-right notif-dropdown-menu" aria-labelledby="notifDropdown">
                    <div class="notif-header">
                        <span class="notif-header-title">Notifikasi Masuk</span>
                        <div class="d-flex align-items-center" style="gap:6px;">
                            <button type="button" id="vymNotifSoundBtn" class="btn btn-xs btn-light border px-2 py-0" style="font-size:11px;line-height:20px;" title="Suara Notifikasi Aktif (Klik untuk bisukan)">
                                <i class="fas fa-volume-up text-primary"></i>
                            </button>
                            <button type="button" id="vymNotifDesktopBtn" class="btn btn-xs btn-light border px-2 py-0" style="font-size:11px;line-height:20px;display:none;" title="Aktifkan Notifikasi Desktop Windows/Mac">
                                <i class="fas fa-desktop text-success"></i>
                            </button>
                            <span id="vymNotifHeaderBadge" class="badge badge-pill badge-primary" style="<?= $totalnotif > 0 ? '' : 'display:none;' ?>"><?= $totalnotif ?> Baru</span>
                        </div>
                    </div>

                    <div id="vymNotifListWrap" class="notif-list-scroll">
                        <?php if ($totalnotif > 0): ?>
                            <ul class="notif-items-list">
                                <?php
                                foreach ($initialNotifRows as $row):
                                    $rawRowLink = !empty($row->link) ? (string)decryptvym($row->link) : '';
                                    $rowUrl = ($rawRowLink === '') ? base_url('dashboard') : (preg_match('#^https?://#i', $rawRowLink) ? $rawRowLink : base_url(ltrim($rawRowLink, '/')));
                                ?>
                                    <li class="notif-single-item">
                                        <div class="notif-item-left">
                                            <div class="notif-icon-circle">
                                                <i class="fas fa-envelope"></i>
                                            </div>
                                        </div>
                                        <div class="notif-item-body">
                                            <div class="notif-sender">
                                                Dari: <strong><?= htmlspecialchars($row->dari) ?></strong>
                                            </div>
                                            <div class="notif-recipient">
                                                Kepada: <?= htmlspecialchars($row->kepada) ?>
                                            </div>
                                            <div class="notif-desc">
                                                <a href="<?= htmlspecialchars($rowUrl) ?>" class="notif-text-link" data-notif-id="<?= (int)$row->id ?>">
                                                    <?= htmlspecialchars($row->keterangan) ?>
                                                </a>
                                            </div>
                                            <div class="notif-time">
                                                <i class="far fa-clock mr-1"></i> <?= $row->data_created ?>
                                            </div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="notif-empty-state">
                                <i class="far fa-envelope-open"></i>
                                <p>Tidak ada notifikasi baru</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div id="vymNotifFooter" class="notif-footer" style="<?= $totalnotif > 0 ? '' : 'display:none;' ?>">
                        <div class="row no-gutters w-100">
                            <div class="col-6 text-left">
                                <a href="<?= base_url('notifikasi/update/all') ?>" class="notif-footer-link font-weight-bold text-success">
                                    <i class="fas fa-check-double mr-1"></i> Baca Semua
                                </a>
                            </div>
                            <div class="col-6 text-right">
                                <a href="<?= base_url('notifikasi') ?>" class="notif-footer-link font-weight-bold text-primary">
                                    Lihat Semua <i class="fas fa-arrow-right ml-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- end: search & user box -->
</header>

<!-- Bottom-Right Desktop-Style Notification Toast Container -->
<style>
    #vymToastContainer {
        position: fixed !important;
        right: 20px !important;
        bottom: 76px !important;
        z-index: 2147483647 !important;
        width: 355px;
        max-width: calc(100vw - 24px);
        display: flex !important;
        flex-direction: column-reverse;
        gap: 10px;
        pointer-events: none;
    }
    body.icw-chat-open #vymToastContainer {
        left: 20px !important;
        right: auto !important;
        bottom: 20px !important;
        top: auto !important;
        flex-direction: column-reverse !important;
    }
    body.icw-chat-open.icw-chat-fullscreen #vymToastContainer {
        top: 54px !important;
        right: 14px !important;
        left: auto !important;
        bottom: auto !important;
        flex-direction: column !important;
    }
    .vym-toast-card {
        pointer-events: auto;
        display: block !important;
        visibility: visible !important;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #2563eb;
        border-radius: 12px;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.18), 0 2px 6px rgba(15, 23, 42, 0.08);
        overflow: hidden;
        transform: translateX(120%);
        opacity: 0;
        transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.25s ease;
        font-family: 'Plus Jakarta Sans', 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
    }
    .vym-toast-card.vym-show {
        transform: translateX(0) !important;
        opacity: 1 !important;
    }
    .vym-toast-card.vym-hide {
        transform: translateX(120%) !important;
        opacity: 0 !important;
    }
    .vym-toast-card.accent-release { border-left-color: #4f46e5; }
    .vym-toast-card.accent-shipping { border-left-color: #16a34a; }
    .vym-toast-main {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 12px 13px 10px;
        cursor: pointer;
    }
    .vym-toast-main:hover {
        background: #f8fafc;
    }
    .vym-toast-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #eff6ff;
        color: #1d4ed8;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 16px;
        border: 1px solid #dbeafe;
    }
    .vym-toast-card.accent-release .vym-toast-avatar { background: #eef2ff; color: #4338ca; border-color: #c7d2fe; }
    .vym-toast-card.accent-shipping .vym-toast-avatar { background: #f0fdf4; color: #15803d; border-color: #bbf7d0; }
    .vym-toast-body {
        flex: 1;
        min-width: 0;
    }
    .vym-toast-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 3px;
    }
    .vym-toast-sender {
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .vym-toast-meta {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }
    .vym-toast-time {
        font-size: 11px;
        color: #64748b;
    }
    .vym-toast-close {
        background: transparent;
        border: none;
        color: #94a3b8;
        font-size: 15px;
        line-height: 1;
        padding: 0 2px;
        cursor: pointer;
    }
    .vym-toast-close:hover { color: #0f172a; }
    .vym-toast-msg {
        font-size: 12.2px;
        color: #334155;
        line-height: 1.4;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
        word-break: break-word;
    }
    .vym-toast-sub {
        font-size: 11px;
        color: #64748b;
        margin-top: 3px;
    }
    .vym-toast-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 6px 13px;
        background: #f8fafc;
        border-top: 1px solid #f1f5f9;
        font-size: 11.2px;
    }
    .vym-toast-open-hint {
        color: #2563eb;
        font-weight: 600;
        cursor: pointer;
    }
    .vym-toast-read-btn {
        background: transparent;
        border: none;
        color: #16a34a;
        font-weight: 600;
        cursor: pointer;
        padding: 0;
        font-size: 11.2px;
    }
    .vym-toast-read-btn:hover { text-decoration: underline; }
    .vym-toast-progress {
        height: 3px;
        background: #e2e8f0;
        width: 100%;
    }
    .vym-toast-progress-bar {
        height: 100%;
        width: 100%;
        background: #2563eb;
        transform-origin: left;
    }
    .vym-toast-card.accent-release .vym-toast-progress-bar { background: #4f46e5; }
    .vym-toast-card.accent-shipping .vym-toast-progress-bar { background: #16a34a; }
    @media (max-width: 576px) {
        #vymToastContainer {
            right: 12px;
            left: 12px;
            bottom: 14px;
            width: auto;
        }
    }
</style>
<div id="vymToastContainer" aria-live="polite" aria-atomic="false"></div>

<script>
    (function() {
    function initVymHeaderNotif() {
        startTime();

        function startTime() {
            const today = new Date();
            let h = today.getHours();
            let m = today.getMinutes();
            let s = today.getSeconds();
            m = checkTime(m);
            s = checkTime(s);
            var clockEl = document.getElementById('clock');
            if (clockEl) clockEl.innerHTML = h + ":" + m + ":" + s;
            setTimeout(startTime, 1000);
        }

        function checkTime(i) {
            if (i < 10) {
                i = "0" + i;
            }
            return i;
        }

        // === LIVE INBOX & POPUP KANAN BAWAH (GAYA NOTIF WA DESKTOP) ===
        function safeUrl(u) {
            if (!u) return '';
            if (window.location.protocol === 'https:' && /^http:\/\//i.test(u)) {
                return u.replace(/^http:\/\//i, 'https://');
            }
            return u;
        }

        var POLL_URL      = safeUrl('<?= base_url('notifikasi/poll_masuk') ?>');
        var MARK_READ_URL = safeUrl('<?= base_url('notifikasi/mark_read/') ?>');
        var FAVICON_URL   = safeUrl('<?= base_url('assets/img/favicon.png') ?>');
        var INITIAL_DATA  = <?= $initialPayloadJson ?>;
        var SOUND_KEY     = 'vym_notif_sound_muted';
        var POLL_TS_KEY   = 'vym_notif_last_poll_ts';
        var POLL_MS       = 20000;
        var POLL_HIDDEN_MS = 60000;
        var POLL_MIN_GAP_MS = 10000;
        var TOAST_TTL_MS  = 12000;

        var toastBox      = document.getElementById('vymToastContainer');
        // Pindahkan langsung ke document.body agar tidak terpotong overflow:hidden milik section.body
        if (toastBox && document.body && toastBox.parentNode !== document.body) {
            document.body.appendChild(toastBox);
        }
        var soundBtn      = document.getElementById('vymNotifSoundBtn');
        var desktopBtn    = document.getElementById('vymNotifDesktopBtn');
        var audioCtx      = null;
        var currentUid    = 0;
        var isPolling     = false;
        var lastPollAt    = 0;
        var pendingHidden = [];
        var pendingIsSA   = false;
        var osNotifSent   = {};

        function isSoundMuted() {
            try { return localStorage.getItem(SOUND_KEY) === '1'; } catch (e) { return false; }
        }
        function setSoundMuted(muted) {
            try { localStorage.setItem(SOUND_KEY, muted ? '1' : '0'); } catch (e) {}
            renderSoundBtn();
        }
        function renderSoundBtn() {
            if (!soundBtn) return;
            var muted = isSoundMuted();
            soundBtn.innerHTML = muted
                ? '<i class="fas fa-volume-mute text-muted"></i>'
                : '<i class="fas fa-volume-up text-primary"></i>';
            soundBtn.title = muted
                ? 'Suara Notifikasi Dibisukan (Klik untuk aktifkan)'
                : 'Suara Notifikasi Aktif (Klik untuk bisukan)';
        }

        function unlockAudio() {
            var AC = window.AudioContext || window.webkitAudioContext;
            if (!AC) return;
            if (!audioCtx) {
                try { audioCtx = new AC(); } catch (e) { return; }
            }
            if (audioCtx && audioCtx.state === 'suspended') {
                audioCtx.resume().catch(function() {});
            }
        }
        document.addEventListener('click', unlockAudio, { once: true });
        document.addEventListener('keydown', unlockAudio, { once: true });

        function playNotifChime() {
            if (isSoundMuted()) return;
            var AC = window.AudioContext || window.webkitAudioContext;
            if (!AC) return;
            function scheduleNotes() {
                try {
                    var now = audioCtx.currentTime;
                    var notes = [
                        { freq: 880,     start: now,        dur: 0.14 },
                        { freq: 1174.66, start: now + 0.11, dur: 0.26 }
                    ];
                    notes.forEach(function(n) {
                        var osc  = audioCtx.createOscillator();
                        var gain = audioCtx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(n.freq, n.start);
                        gain.gain.setValueAtTime(0.0001, n.start);
                        gain.gain.exponentialRampToValueAtTime(0.12, n.start + 0.015);
                        gain.gain.exponentialRampToValueAtTime(0.0001, n.start + n.dur);
                        osc.connect(gain);
                        gain.connect(audioCtx.destination);
                        osc.start(n.start);
                        osc.stop(n.start + n.dur + 0.02);
                    });
                } catch (e) {}
            }
            try {
                if (!audioCtx) audioCtx = new AC();
                if (audioCtx.state === 'suspended') {
                    var reqAt = Date.now();
                    audioCtx.resume().then(function() {
                        // Hindari suara menumpuk lalu meledak telat saat user baru klik berlama-lama kemudian
                        if (Date.now() - reqAt < 800) scheduleNotes();
                    }).catch(function() {});
                    return;
                }
                scheduleNotes();
            } catch (e) {}
        }

        if (soundBtn) {
            renderSoundBtn();
            soundBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var nextMuted = !isSoundMuted();
                setSoundMuted(nextMuted);
                if (!nextMuted) {
                    unlockAudio();
                    playNotifChime();
                }
            });
        }

        if (desktopBtn && ('Notification' in window) && Notification.permission === 'default') {
            desktopBtn.style.display = 'inline-block';
            desktopBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                Notification.requestPermission().then(function(perm) {
                    if (perm !== 'default') {
                        desktopBtn.style.display = 'none';
                    }
                });
            });
        }

        function getShownKey(uid) {
            return 'vym_notif_seen_v2_' + uid;
        }
        function getShownIds(uid) {
            try {
                var arr = JSON.parse(localStorage.getItem(getShownKey(uid)) || '[]');
                return Array.isArray(arr) ? arr : [];
            } catch (e) {
                return [];
            }
        }
        function saveShownIds(uid, ids) {
            try {
                var uniq = Array.from(new Set(ids)).slice(-200);
                localStorage.setItem(getShownKey(uid), JSON.stringify(uniq));
            } catch (e) {}
        }

        function markNotifRead(notifId, useBeacon) {
            if (!notifId) return;
            var url = MARK_READ_URL + encodeURIComponent(notifId);
            if (useBeacon && navigator.sendBeacon) {
                try { navigator.sendBeacon(url); return; } catch (e) {}
            }
            fetch(url, { method: 'POST', credentials: 'same-origin' }).catch(function() {});
        }

        // Tandai terbaca saat klik link notifikasi di dropdown inbox header
        document.addEventListener('click', function(e) {
            var link = e.target.closest ? e.target.closest('.notif-text-link[data-notif-id]') : null;
            if (link) {
                var nid = parseInt(link.getAttribute('data-notif-id'), 10);
                if (nid > 0) markNotifRead(nid, true);
            }
        });

        function renderInboxDropdown(total, items) {
            var iconBox = document.getElementById('vymNotifIconBox');
            var badge   = document.getElementById('vymNotifBadge');
            var hBadge  = document.getElementById('vymNotifHeaderBadge');
            var listW   = document.getElementById('vymNotifListWrap');
            var footer  = document.getElementById('vymNotifFooter');

            if (iconBox) iconBox.classList.toggle('has-notifications', total > 0);
            if (badge) {
                badge.textContent = total;
                badge.style.display = total > 0 ? '' : 'none';
            }
            if (hBadge) {
                hBadge.textContent = total + ' Baru';
                hBadge.style.display = total > 0 ? '' : 'none';
            }
            if (footer) {
                footer.style.display = total > 0 ? '' : 'none';
            }
            if (!listW) return;

            listW.innerHTML = '';
            if (!items || items.length === 0) {
                var emptyDiv = document.createElement('div');
                emptyDiv.className = 'notif-empty-state';
                emptyDiv.innerHTML = '<i class="far fa-envelope-open"></i><p>Tidak ada notifikasi baru</p>';
                listW.appendChild(emptyDiv);
                return;
            }

            var ul = document.createElement('ul');
            ul.className = 'notif-items-list';
            items.forEach(function(item) {
                var li = document.createElement('li');
                li.className = 'notif-single-item';

                var left = document.createElement('div');
                left.className = 'notif-item-left';
                left.innerHTML = '<div class="notif-icon-circle"><i class="fas fa-envelope"></i></div>';

                var body = document.createElement('div');
                body.className = 'notif-item-body';

                var sender = document.createElement('div');
                sender.className = 'notif-sender';
                sender.appendChild(document.createTextNode('Dari: '));
                var strong = document.createElement('strong');
                strong.textContent = item.dari || 'Sistem Office';
                sender.appendChild(strong);

                var rec = document.createElement('div');
                rec.className = 'notif-recipient';
                rec.textContent = 'Kepada: ' + (item.kepada || '-');

                var desc = document.createElement('div');
                desc.className = 'notif-desc';
                var a = document.createElement('a');
                a.href = safeUrl(item.url) || '#';
                a.className = 'notif-text-link';
                a.setAttribute('data-notif-id', String(item.id));
                a.textContent = item.keterangan || '';
                desc.appendChild(a);

                var tm = document.createElement('div');
                tm.className = 'notif-time';
                tm.innerHTML = '<i class="far fa-clock mr-1"></i> ';
                tm.appendChild(document.createTextNode(item.data_created || ''));

                body.appendChild(sender);
                body.appendChild(rec);
                body.appendChild(desc);
                body.appendChild(tm);
                li.appendChild(left);
                li.appendChild(body);
                ul.appendChild(li);
            });
            listW.appendChild(ul);
        }

        function showDesktopToast(item, isSuperAdmin) {
            if (!toastBox) return;
            var card = document.createElement('div');
            var msgTxt = item.keterangan || '';
            var accentClass = '';
            var iconHtml = '<i class="fas fa-bell"></i>';
            if (msgTxt.indexOf('[RELEASE CRO') !== -1) {
                accentClass = ' accent-release';
                iconHtml = '<i class="fas fa-paper-plane"></i>';
            } else if (msgTxt.indexOf('[PENGIRIMAN PO') !== -1) {
                accentClass = ' accent-shipping';
                iconHtml = '<i class="fas fa-truck-loading"></i>';
            }
            card.className = 'vym-toast-card' + accentClass;

            var main = document.createElement('div');
            main.className = 'vym-toast-main';

            var avatar = document.createElement('div');
            avatar.className = 'vym-toast-avatar';
            avatar.innerHTML = iconHtml;

            var body = document.createElement('div');
            body.className = 'vym-toast-body';

            var top = document.createElement('div');
            top.className = 'vym-toast-top';

            var senderEl = document.createElement('div');
            senderEl.className = 'vym-toast-sender';
            senderEl.textContent = item.dari || 'Notifikasi Office';

            var meta = document.createElement('div');
            meta.className = 'vym-toast-meta';

            var timeEl = document.createElement('span');
            timeEl.className = 'vym-toast-time';
            timeEl.textContent = item.time_short || 'Baru saja';

            var closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'vym-toast-close';
            closeBtn.setAttribute('aria-label', 'Tutup');
            closeBtn.innerHTML = '&times;';

            meta.appendChild(timeEl);
            meta.appendChild(closeBtn);
            top.appendChild(senderEl);
            top.appendChild(meta);

            var msgEl = document.createElement('div');
            msgEl.className = 'vym-toast-msg';
            msgEl.textContent = msgTxt;

            body.appendChild(top);
            body.appendChild(msgEl);

            if (isSuperAdmin && item.kepada) {
                var subEl = document.createElement('div');
                subEl.className = 'vym-toast-sub';
                subEl.textContent = 'Kepada: ' + item.kepada;
                body.appendChild(subEl);
            }

            main.appendChild(avatar);
            main.appendChild(body);

            var actions = document.createElement('div');
            actions.className = 'vym-toast-actions';

            var openHint = document.createElement('span');
            openHint.className = 'vym-toast-open-hint';
            openHint.innerHTML = '<i class="fas fa-external-link-alt mr-1"></i>Buka Detail';

            var readBtn = document.createElement('button');
            readBtn.type = 'button';
            readBtn.className = 'vym-toast-read-btn';
            readBtn.innerHTML = '<i class="fas fa-check mr-1"></i>Tandai Dibaca';

            actions.appendChild(openHint);
            actions.appendChild(readBtn);

            var prog = document.createElement('div');
            prog.className = 'vym-toast-progress';
            var progBar = document.createElement('div');
            progBar.className = 'vym-toast-progress-bar';
            prog.appendChild(progBar);

            card.appendChild(main);
            card.appendChild(actions);
            card.appendChild(prog);
            toastBox.appendChild(card);

            var timer = null;
            var remaining = TOAST_TTL_MS;
            var startedAt = Date.now();

            function dismiss() {
                if (timer) clearTimeout(timer);
                card.classList.remove('vym-show');
                card.classList.add('vym-hide');
                setTimeout(function() {
                    if (card.parentNode) card.parentNode.removeChild(card);
                }, 280);
            }

            function startTimer() {
                startedAt = Date.now();
                progBar.style.transition = 'transform ' + remaining + 'ms linear';
                void progBar.offsetWidth;
                progBar.style.transform = 'scaleX(0)';
                timer = setTimeout(dismiss, remaining);
            }

            card.addEventListener('mouseenter', function() {
                if (timer) clearTimeout(timer);
                var elapsed = Date.now() - startedAt;
                remaining = Math.max(1500, remaining - elapsed);
                var ratio = Math.max(0, Math.min(1, remaining / TOAST_TTL_MS));
                progBar.style.transition = 'none';
                progBar.style.transform = 'scaleX(' + ratio + ')';
            });
            card.addEventListener('mouseleave', function() {
                startTimer();
            });

            function openNotif() {
                markNotifRead(item.id, true);
                dismiss();
                var targetUrl = safeUrl(item.url);
                if (targetUrl) window.location.href = targetUrl;
            }

            main.addEventListener('click', function(e) {
                if (e.target === closeBtn || closeBtn.contains(e.target)) return;
                openNotif();
            });
            openHint.addEventListener('click', openNotif);
            closeBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                dismiss();
            });
            readBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                markNotifRead(item.id, false);
                dismiss();
                setTimeout(function() { pollNotifications(true); }, 400);
            });

            // Batasi jumlah kartu toast agar tidak menumpuk menutupi layar
            var isFullChat = document.body.classList.contains('icw-chat-fullscreen');
            var maxCards = isFullChat ? 1 : (document.body.classList.contains('icw-chat-open') ? 2 : 3);
            var allCards = toastBox.querySelectorAll('.vym-toast-card');
            while (allCards.length > maxCards) {
                var oldest = allCards[0];
                if (oldest && oldest.parentNode) oldest.parentNode.removeChild(oldest);
                allCards = toastBox.querySelectorAll('.vym-toast-card');
            }

            // Force reflow sinkron agar animasi slide-in selalu jalan di semua browser
            void card.offsetWidth;
            card.classList.add('vym-show');
            startTimer();
        }

        function fireOsDesktopNotif(item) {
            if (!('Notification' in window) || Notification.permission !== 'granted') return;
            if (osNotifSent[item.id]) return;
            osNotifSent[item.id] = true;
            try {
                var osNotif = new Notification('Office VYM — ' + (item.dari || 'Notifikasi Baru'), {
                    body: item.keterangan || 'Anda memiliki notifikasi baru',
                    icon: FAVICON_URL,
                    tag: 'vym-notif-' + item.id
                });
                osNotif.onclick = function() {
                    window.focus();
                    markNotifRead(item.id, true);
                    var targetUrl = safeUrl(item.url);
                    if (targetUrl) window.location.href = targetUrl;
                    osNotif.close();
                };
            } catch (e) {}
        }

        function presentVisibleToasts(newItems, allItems, isSuperAdmin) {
            if (!newItems || newItems.length === 0) return;
            var chatOpen = document.body.classList.contains('icw-chat-open');
            var isFullChat = document.body.classList.contains('icw-chat-fullscreen');
            // Notifikasi mention Internal Chat sudah ditangani langsung oleh widget chat & WA, jangan spam toast Office
            var filtered = newItems.filter(function(it) {
                return String(it.keterangan || '').indexOf('Notifikasi Mention Internal Chat') === -1;
            });
            var limit = isFullChat ? 1 : (chatOpen ? 2 : 3);
            var toDisplay = filtered.slice(0, limit).reverse();
            if (toDisplay.length > 0) {
                playNotifChime();
                toDisplay.forEach(function(it, idx) {
                    setTimeout(function() {
                        showDesktopToast(it, isSuperAdmin);
                    }, idx * 200);
                });
            }
            var shownIds = getShownIds(currentUid);
            allItems.forEach(function(it) { shownIds.push(it.id); });
            saveShownIds(currentUid, shownIds);
        }

        function handleNotifPayload(res) {
            if (!res || !res.ok) return;
            currentUid = res.uid || 0;
            var items = Array.isArray(res.items) ? res.items : [];
            renderInboxDropdown(res.total || 0, items);

            if (currentUid <= 0 || items.length === 0) return;

            var shownIds = getShownIds(currentUid);
            var newItems = items.filter(function(it) {
                return shownIds.indexOf(it.id) === -1;
            });
            if (newItems.length === 0) return;

            // Jangan habiskan timer toast atau tandai "sudah tampil" saat tab sedang di background!
            if (document.hidden) {
                pendingHidden = newItems;
                pendingIsSA = !!res.is_super_admin;
                newItems.slice(0, 3).forEach(fireOsDesktopNotif);
                return;
            }

            pendingHidden = [];
            presentVisibleToasts(newItems, items, !!res.is_super_admin);
        }

        function flushPendingOnVisible() {
            if (document.hidden) return;
            if (pendingHidden.length > 0 && currentUid > 0) {
                var toShow = pendingHidden.slice();
                pendingHidden = [];
                presentVisibleToasts(toShow, toShow, pendingIsSA);
            }
            pollNotifications();
        }
        document.addEventListener('visibilitychange', flushPendingOnVisible);
        window.addEventListener('focus', flushPendingOnVisible);

        function pollNotifications(force) {
            if (isPolling) return;
            var now = Date.now();
            if (!force) {
                var minGap = document.hidden ? POLL_HIDDEN_MS : POLL_MIN_GAP_MS;
                if (now - lastPollAt < minGap) return;
                try {
                    var sharedTs = parseInt(localStorage.getItem(POLL_TS_KEY) || '0', 10) || 0;
                    var sharedGap = document.hidden ? POLL_HIDDEN_MS : (POLL_MS - 2000);
                    if (now - sharedTs < sharedGap) return;
                } catch (e) {}
            }
            try { localStorage.setItem(POLL_TS_KEY, String(now)); } catch (e) {}
            lastPollAt = now;
            isPolling = true;
            fetch(POLL_URL, { credentials: 'same-origin', cache: 'no-store' })
                .then(function(r) {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    return r.json();
                })
                .then(function(res) {
                    handleNotifPayload(res);
                })
                .catch(function(err) {
                    if (window.console && console.warn) console.warn('[VYM Notif Poll]', err);
                })
                .finally(function() { isPolling = false; });
        }

        // Tampilkan langsung notif belum terbaca dari data server awal (tanpa tunggu fetch pertama)
        if (INITIAL_DATA && INITIAL_DATA.ok) {
            setTimeout(function() { handleNotifPayload(INITIAL_DATA); }, 400);
        }
        // Polling rutin tiap 20 detik (60 detik jika tab di-background, dikoordinasikan antar-tab)
        setInterval(pollNotifications, POLL_MS);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initVymHeaderNotif);
    } else {
        initVymHeaderNotif();
    }
    })();
</script>