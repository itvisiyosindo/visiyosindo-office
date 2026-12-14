<?php
if (empty($GLOBALS['_visi_acc_css_loaded'])) {
    $GLOBALS['_visi_acc_css_loaded'] = true;
    $vaCssPath = FCPATH . 'assets/css/acc_accurate.css';
    $vaCssVer  = file_exists($vaCssPath) ? filemtime($vaCssPath) : time();
    echo '<link rel="stylesheet" href="' . base_url('assets/css/acc_accurate.css?v=' . $vaCssVer) . '">' . "\n";
}
if (empty($GLOBALS['_visi_acc_tour_loaded'])) {
    $GLOBALS['_visi_acc_tour_loaded'] = true;
    $vatCss = FCPATH . 'assets/css/visi_accounting_tour.css';
    $vatJs  = FCPATH . 'assets/js/visi_accounting_tour.js';
    echo '<link rel="stylesheet" href="' . base_url('assets/css/visi_accounting_tour.css?v=' . (file_exists($vatCss) ? filemtime($vatCss) : time())) . '">' . "\n";
    echo '<script defer src="' . base_url('assets/js/visi_accounting_tour.js?v=' . (file_exists($vatJs) ? filemtime($vatJs) : time())) . '"></script>' . "\n";
}

$vaSeg1     = strtolower((string) $this->uri->segment(1));
$vaSeg2     = strtolower((string) $this->uri->segment(2));
$vaPageName = isset($page_name) ? strtolower((string) $page_name) : '';
$vaKbTab    = strtolower((string) $this->input->get('tab', true));
if ($vaKbTab === '') {
    $vaKbTab = 'rekening';
}
$vaUmTipe = strtoupper((string) $this->input->get('tipe', true));
if ($vaUmTipe !== 'PEMBELIAN') {
    $vaUmTipe = 'PENJUALAN';
}

// 9-Group Visi Accounting Navigation (Zero Duplicate Office Menus — Accurate Online Color Coding)
// Color legend: orange = Pengaturan, blue = Master Data, green = Transaksi, purple = Laporan & Pajak
$vaGroups = [
    [
        'key'   => 'beranda',
        'label' => 'Beranda',
        'icon'  => 'fas fa-tachometer-alt',
        'url'   => base_url('dashboard_accounting'),
        'items' => [],
    ],
    [
        'key'   => 'perusahaan',
        'label' => 'Perusahaan',
        'icon'  => 'fas fa-building',
        'items' => [
            ['key' => 'acc_preferensi',   'label' => 'Preferensi & HPP',     'icon' => 'fas fa-sliders-h',      'color' => 'orange', 'url' => base_url('acc_preferensi')],
            ['key' => 'acc_mata_uang',    'label' => 'Mata Uang & Kurs',     'icon' => 'fas fa-coins',          'color' => 'blue',   'url' => base_url('acc_mata_uang')],
            ['key' => 'acc_periode',      'label' => 'Periode & Tutup Buku', 'icon' => 'fas fa-calendar-check', 'color' => 'green',  'url' => base_url('acc_periode')],
            ['key' => 'acc_saldo_awal',   'label' => 'Saldo Awal (Cut-Off)', 'icon' => 'fas fa-flag-checkered', 'color' => 'green',  'url' => base_url('acc_saldo_awal')],
            ['key' => 'acc_sk_ketentuan', 'label' => 'SK & Ketentuan',       'icon' => 'fas fa-gavel',          'color' => 'purple', 'url' => base_url('acc_sk_ketentuan')],
        ],
    ],
    [
        'key'   => 'buku_besar',
        'label' => 'Buku Besar',
        'icon'  => 'fas fa-book',
        'items' => [
            ['key' => 'acc_coa',             'label' => 'Akun Perkiraan (COA)',      'icon' => 'fas fa-sitemap',         'color' => 'blue',   'url' => base_url('acc_coa')],
            ['key' => 'acc_jurnal',          'label' => 'Jurnal Umum',               'icon' => 'fas fa-pen-square',      'color' => 'green',  'url' => base_url('acc_jurnal')],
            ['key' => 'acc_buku_besar',      'label' => 'Buku Besar & Neraca Saldo', 'icon' => 'fas fa-book-open',       'color' => 'purple', 'url' => base_url('acc_buku_besar')],
            ['key' => 'acc_revaluasi_kurs',  'label' => 'Revaluasi Kurs Valas',      'icon' => 'fas fa-exchange-alt',    'color' => 'green',  'url' => base_url('acc_revaluasi_kurs')],
            ['key' => 'acc_payroll_posting', 'label' => 'Auto-Jurnal Gaji',          'icon' => 'fas fa-money-check-alt', 'color' => 'green',  'url' => base_url('acc_payroll_posting')],
        ],
    ],
    [
        'key'   => 'kas_bank',
        'label' => 'Kas & Bank',
        'icon'  => 'fas fa-university',
        'items' => [
            ['key' => 'kb_rekening',     'label' => 'Rekening Kas & Bank',      'icon' => 'fas fa-wallet',          'color' => 'blue',   'url' => base_url('acc_kas_bank?tab=rekening')],
            ['key' => 'kb_transaksi',    'label' => 'Penerimaan & Pengeluaran', 'icon' => 'fas fa-money-bill-wave', 'color' => 'green',  'url' => base_url('acc_kas_bank?tab=transaksi')],
            ['key' => 'kb_transfer',     'label' => 'Transfer Antar Bank',      'icon' => 'fas fa-random',          'color' => 'green',  'url' => base_url('acc_kas_bank?tab=transfer')],
            ['key' => 'kb_rekonsiliasi', 'label' => 'Rekonsiliasi Bank',        'icon' => 'fas fa-check-double',    'color' => 'purple', 'url' => base_url('acc_kas_bank?tab=rekonsiliasi')],
        ],
    ],
    [
        'key'   => 'penjualan',
        'label' => 'Penjualan',
        'icon'  => 'fas fa-file-invoice',
        'items' => [
            ['key' => 'acc_penjualan',  'label' => 'Faktur Penjualan (Invoice)', 'icon' => 'fas fa-file-invoice-dollar', 'color' => 'green', 'url' => base_url('acc_penjualan')],
            ['key' => 'acc_piutang',    'label' => 'Penerimaan Penjualan (AR)',  'icon' => 'fas fa-hand-holding-usd',    'color' => 'green', 'url' => base_url('acc_piutang')],
            ['key' => 'um_penjualan',   'label' => 'Uang Muka Penjualan (DP)',   'icon' => 'fas fa-money-bill-alt',      'color' => 'green', 'url' => base_url('acc_uang_muka?tipe=PENJUALAN')],
            ['key' => 'acc_retur_jual', 'label' => 'Retur Penjualan',            'icon' => 'fas fa-undo-alt',            'color' => 'green', 'url' => base_url('acc_retur_jual')],
        ],
    ],
    [
        'key'   => 'pembelian',
        'label' => 'Pembelian',
        'icon'  => 'fas fa-shopping-cart',
        'items' => [
            ['key' => 'acc_pembelian',   'label' => 'Faktur Pembelian (AP)',     'icon' => 'fas fa-file-invoice',  'color' => 'green', 'url' => base_url('acc_pembelian')],
            ['key' => 'acc_landed_cost', 'label' => 'Landed Cost & PIB Impor',   'icon' => 'fas fa-ship',          'color' => 'green', 'url' => base_url('acc_landed_cost')],
            ['key' => 'acc_hutang',      'label' => 'Pembayaran Pembelian (AP)', 'icon' => 'fas fa-credit-card',   'color' => 'green', 'url' => base_url('acc_hutang')],
            ['key' => 'um_pembelian',    'label' => 'Uang Muka Pembelian (DP)',  'icon' => 'fas fa-money-bill',    'color' => 'green', 'url' => base_url('acc_uang_muka?tipe=PEMBELIAN')],
            ['key' => 'acc_retur_beli',  'label' => 'Retur Pembelian',           'icon' => 'fas fa-reply',         'color' => 'green', 'url' => base_url('acc_retur_beli')],
            ['key' => 'acc_pemasok',     'label' => 'Data Pemasok',              'icon' => 'fas fa-truck-loading', 'color' => 'blue',  'url' => base_url('acc_pemasok')],
        ],
    ],
    [
        'key'   => 'persediaan_aset',
        'label' => 'Persediaan & Aset',
        'icon'  => 'fas fa-boxes',
        'items' => [
            ['key' => 'acc_persediaan',       'label' => 'Kartu Stok & Valuasi HPP',   'icon' => 'fas fa-cubes',         'color' => 'purple', 'url' => base_url('acc_persediaan')],
            ['key' => 'acc_penyesuaian_stok', 'label' => 'Penyesuaian Persediaan',     'icon' => 'fas fa-balance-scale', 'color' => 'green',  'url' => base_url('acc_penyesuaian_stok')],
            ['key' => 'acc_aset_penyusutan',  'label' => 'Penyusutan & Disposisi Aset','icon' => 'fas fa-chart-area',    'color' => 'green',  'url' => base_url('acc_aset_penyusutan')],
        ],
    ],
    [
        'key'   => 'perpajakan',
        'label' => 'Pajak (Coretax)',
        'icon'  => 'fas fa-file-invoice-dollar',
        'items' => [
            ['key' => 'acc_pajak_keluaran', 'label' => 'Faktur Pajak Keluaran & XML', 'icon' => 'fas fa-file-code',   'color' => 'purple', 'url' => base_url('acc_pajak_keluaran')],
            ['key' => 'acc_pajak_masukan',  'label' => 'Faktur Pajak Masukan',        'icon' => 'fas fa-file-import', 'color' => 'purple', 'url' => base_url('acc_pajak_masukan')],
            ['key' => 'acc_spt_ppn',        'label' => 'Rekap SPT Masa PPN',          'icon' => 'fas fa-calculator',  'color' => 'purple', 'url' => base_url('acc_spt_ppn')],
            ['key' => 'acc_pph',            'label' => 'Bukti Potong PPh & e-Bupot',  'icon' => 'fas fa-receipt',     'color' => 'purple', 'url' => base_url('acc_pph')],
        ],
    ],
    [
        'key'   => 'laporan',
        'label' => 'Laporan',
        'icon'  => 'fas fa-balance-scale',
        'url'   => base_url('acc_laporan'),
        'items' => [],
    ],
];

// Detect active item key (including legacy/sub-page redirects to parent group)
$vaActiveItemKey = '';
if ($vaSeg1 === 'dashboard_accounting' || $vaPageName === 'dashboard_accounting') {
    $vaActiveItemKey = 'beranda';
} elseif ($vaSeg1 === 'acc_kas_bank') {
    $vaActiveItemKey = 'kb_' . (in_array($vaKbTab, ['rekening', 'transaksi', 'transfer', 'rekonsiliasi'], true) ? $vaKbTab : 'rekening');
} elseif ($vaSeg1 === 'acc_uang_muka') {
    $vaActiveItemKey = ($vaUmTipe === 'PEMBELIAN') ? 'um_pembelian' : 'um_penjualan';
} elseif ($vaSeg1 === 'po_system') {
    $vaActiveItemKey = 'acc_penjualan';
} elseif (in_array($vaPageName, ['surat_new/v_list_app_pajak', 'surat_new/v_detail_app_pajak', 'surat_new/v_app_pajak'], true) || $vaSeg1 === 'surat_new') {
    $vaActiveItemKey = 'acc_pajak_keluaran';
} elseif ($vaSeg1 === 'acc_bukti_lapor_pajak' || $vaPageName === 'acc_pemasok/v_bukti_lapor_pajak') {
    $vaActiveItemKey = 'acc_spt_ppn';
} elseif (in_array($vaSeg1, ['acc_laporan', 'acc_laporan_keuangan', 'export_persetujuan'], true) || in_array($vaPageName, ['acc_pemasok/v_laporan_keuangan', 'surat/v_export_persetujuan'], true)) {
    $vaActiveItemKey = 'laporan';
} elseif ($vaSeg1 === 'acc_modul' && $vaSeg2 === 'saldo_awal') {
    $vaActiveItemKey = 'acc_saldo_awal';
} elseif (in_array($vaSeg1, ['acc_pemasok', 'acc_master_pemasok'], true) || in_array($vaPageName, ['acc_pemasok/v_data_pemasok', 'acc_pemasok/v_detail_pemasok', 'acc_pemasok/v_master_data'], true)) {
    $vaActiveItemKey = 'acc_pemasok';
} elseif ($vaPageName === 'acc_pemasok/v_sk_ketentuan') {
    $vaActiveItemKey = 'acc_sk_ketentuan';
} else {
    $vaActiveItemKey = $vaSeg1;
}

// Resolve active group object (direct links have empty items so Row 2 is omitted)
$vaActiveGroupKey = in_array($vaActiveItemKey, ['beranda', 'laporan'], true) ? $vaActiveItemKey : '';
$vaActiveGroupObj = null;
if ($vaActiveGroupKey === '') {
    foreach ($vaGroups as $grp) {
        foreach ($grp['items'] as $it) {
            if ($it['key'] === $vaActiveItemKey) {
                $vaActiveGroupKey = $grp['key'];
                $vaActiveGroupObj = $grp;
                break 2;
            }
        }
    }
}
?>

<div class="va-topnav-wrap" id="vaTopnavWrap">
    <!-- Row 1: Primary Accurate-style Bar -->
    <div class="va-topnav-primary">
        <a href="<?= base_url('dashboard_accounting') ?>" class="va-brand-pill" title="Beranda Visi Accounting">
            <span class="va-brand-dot">V</span>
            <span>Visi Accounting</span>
        </a>

        <div class="va-group-scroll" id="vaGroupScroll">
            <?php foreach ($vaGroups as $grp):
                $isActiveGrp = ($grp['key'] === $vaActiveGroupKey);
                if (empty($grp['items']) && !empty($grp['url'])): ?>
                    <a href="<?= $grp['url'] ?>"
                       class="va-grp-btn <?= $isActiveGrp ? 'is-active' : '' ?>"
                       data-va-direct="1">
                        <i class="<?= $grp['icon'] ?>"></i>
                        <span><?= htmlspecialchars($grp['label']) ?></span>
                    </a>
                <?php else: ?>
                    <button type="button"
                            class="va-grp-btn <?= $isActiveGrp ? 'is-active' : '' ?>"
                            data-va-group="<?= htmlspecialchars($grp['key']) ?>"
                            aria-expanded="false">
                        <i class="<?= $grp['icon'] ?>"></i>
                        <span><?= htmlspecialchars($grp['label']) ?></span>
                        <i class="fas fa-chevron-down va-chevron"></i>
                    </button>
                <?php endif;
            endforeach; ?>
        </div>

        <button type="button" class="vat-btn-trigger" id="vaTourBtn" title="Tutorial Interaktif Bertahap (Game-Style Walkthrough)">
            <i class="fas fa-graduation-cap"></i>
            <span class="vat-txt">Tutorial</span>
            <span class="vat-badge-prog" id="vaTourProgBadge">0/9</span>
        </button>

        <button type="button" class="va-allmenu-btn" id="vaAllMenuBtn" title="Cari atau lihat semua menu Visi Accounting">
            <i class="fas fa-th"></i>
            <span class="va-allmenu-text">Semua Menu</span>
        </button>
    </div>

    <!-- Flyout Popups (Direct child of .va-topnav-wrap so never clipped by horizontal scroll) -->
    <?php foreach ($vaGroups as $grp):
        if (empty($grp['items'])) {
            continue;
        }
    ?>
        <div class="va-flyout-panel" id="vaFlyout-<?= htmlspecialchars($grp['key']) ?>" data-va-flyout="<?= htmlspecialchars($grp['key']) ?>" role="menu" aria-hidden="true">
            <div class="va-flyout-head">
                <div class="va-flyout-title">
                    <i class="<?= $grp['icon'] ?>"></i>
                    <span><?= htmlspecialchars($grp['label']) ?></span>
                </div>
                <div class="va-legend-dots" title="Oranye: Pengaturan | Biru: Master | Hijau: Transaksi | Ungu: Laporan & Pajak">
                    <span class="va-dot va-dot-orange" title="Pengaturan"></span>
                    <span class="va-dot va-dot-blue" title="Master Data"></span>
                    <span class="va-dot va-dot-green" title="Transaksi"></span>
                    <span class="va-dot va-dot-purple" title="Laporan & Pajak"></span>
                </div>
            </div>
            <div class="va-flyout-divider"></div>
            <div class="va-tile-grid">
                <?php foreach ($grp['items'] as $it):
                    $isActiveIt = ($it['key'] === $vaActiveItemKey);
                ?>
                    <a href="<?= $it['url'] ?>"
                       class="va-tile va-tile-<?= htmlspecialchars($it['color']) ?> <?= $isActiveIt ? 'is-current' : '' ?>">
                        <?php if (!empty($it['badge'])): ?>
                            <span class="va-tile-badge"><?= htmlspecialchars($it['badge']) ?></span>
                        <?php endif; ?>
                        <div class="va-tile-icon"><i class="<?= $it['icon'] ?>"></i></div>
                        <div class="va-tile-label"><?= htmlspecialchars($it['label']) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- Row 2: Active Group Quick Sub-tabs -->
    <?php if ($vaActiveGroupObj !== null && !empty($vaActiveGroupObj['items'])): ?>
        <div class="va-topnav-sub" id="vaTopnavSub">
            <span class="va-sub-prefix">
                <i class="<?= $vaActiveGroupObj['icon'] ?>"></i>
                <?= htmlspecialchars($vaActiveGroupObj['label']) ?>:
            </span>
            <div class="va-sub-scroll">
                <?php foreach ($vaActiveGroupObj['items'] as $it):
                    $isActiveIt = ($it['key'] === $vaActiveItemKey);
                ?>
                    <a href="<?= $it['url'] ?>"
                       class="va-subtab <?= $isActiveIt ? 'is-active' : '' ?>">
                        <i class="<?= $it['icon'] ?>"></i>
                        <span><?= htmlspecialchars($it['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- All-Menu Search Launcher Overlay -->
<div class="va-launcher-backdrop" id="vaLauncherBackdrop" aria-hidden="true">
    <div class="va-launcher-modal" role="dialog" aria-modal="true" aria-label="Semua Menu Visi Accounting">
        <div class="va-launcher-head">
            <div class="va-launcher-title">
                <i class="fas fa-th-large text-primary"></i>
                <span>Semua Menu Visi Accounting</span>
            </div>
            <div class="va-launcher-search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="vaLauncherSearch" placeholder="Cari menu... (misal: invoice, pajak, jurnal, stok, kas, laporan)" autocomplete="off">
            </div>
            <button type="button" class="va-launcher-close" id="vaLauncherClose" aria-label="Tutup">&times;</button>
        </div>
        <div class="va-launcher-legend">
            <span><i class="va-dot va-dot-orange"></i> Pengaturan</span>
            <span><i class="va-dot va-dot-blue"></i> Master Data</span>
            <span><i class="va-dot va-dot-green"></i> Transaksi Harian</span>
            <span><i class="va-dot va-dot-purple"></i> Laporan &amp; Pajak</span>
        </div>
        <div class="va-launcher-body" id="vaLauncherBody">
            <?php foreach ($vaGroups as $grp):
                if (empty($grp['items'])) {
                    continue;
                }
            ?>
                <div class="va-launcher-section" data-va-section="<?= htmlspecialchars($grp['key']) ?>">
                    <div class="va-launcher-sec-title">
                        <i class="<?= $grp['icon'] ?>"></i>
                        <span><?= htmlspecialchars($grp['label']) ?></span>
                    </div>
                    <div class="va-launcher-grid">
                        <?php foreach ($grp['items'] as $it):
                            $isActiveIt = ($it['key'] === $vaActiveItemKey);
                        ?>
                            <a href="<?= $it['url'] ?>"
                               class="va-tile va-tile-<?= htmlspecialchars($it['color']) ?> <?= $isActiveIt ? 'is-current' : '' ?>"
                               data-va-search="<?= htmlspecialchars(strtolower($grp['label'] . ' ' . $it['label'])) ?>">
                                <?php if (!empty($it['badge'])): ?>
                                    <span class="va-tile-badge"><?= htmlspecialchars($it['badge']) ?></span>
                                <?php endif; ?>
                                <div class="va-tile-icon"><i class="<?= $it['icon'] ?>"></i></div>
                                <div class="va-tile-label"><?= htmlspecialchars($it['label']) ?></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="va-launcher-section" data-va-section="laporan">
                <div class="va-launcher-sec-title">
                    <i class="fas fa-balance-scale"></i>
                    <span>Laporan</span>
                </div>
                <div class="va-launcher-grid">
                    <a href="<?= base_url('acc_laporan') ?>"
                       class="va-tile va-tile-purple <?= ($vaActiveItemKey === 'laporan') ? 'is-current' : '' ?>"
                       data-va-search="laporan keuangan laba rugi neraca arus kas ekuitas">
                        <div class="va-tile-icon"><i class="fas fa-chart-pie"></i></div>
                        <div class="va-tile-label">Laporan Keuangan (Laba Rugi, Neraca, Arus Kas)</div>
                    </a>
                </div>
            </div>
            <div class="va-launcher-empty" id="vaLauncherEmpty" style="display:none;">
                Menu tidak ditemukan. Coba kata kunci lain (misal: <em>faktur</em>, <em>pajak</em>, <em>jurnal</em>, <em>stok</em>).
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    function initVisiAccountingTopnav() {
        var wrap = document.getElementById('vaTopnavWrap');
        if (!wrap || wrap.dataset.vaInit === '1') {
            return;
        }
        wrap.dataset.vaInit = '1';

        var groupButtons = wrap.querySelectorAll('.va-grp-btn[data-va-group]');
        var flyouts = wrap.querySelectorAll('.va-flyout-panel');
        var allMenuBtn = document.getElementById('vaAllMenuBtn');
        var launcherBackdrop = document.getElementById('vaLauncherBackdrop');
        var launcherClose = document.getElementById('vaLauncherClose');
        var launcherSearch = document.getElementById('vaLauncherSearch');
        var launcherEmpty = document.getElementById('vaLauncherEmpty');

        var activeGroup = null;

        function closeAllFlyouts() {
            for (var i = 0; i < flyouts.length; i++) {
                flyouts[i].classList.remove('is-open');
                flyouts[i].setAttribute('aria-hidden', 'true');
            }
            for (var j = 0; j < groupButtons.length; j++) {
                groupButtons[j].classList.remove('is-open');
                groupButtons[j].setAttribute('aria-expanded', 'false');
            }
            activeGroup = null;
        }

        function positionFlyout(btn, panel) {
            var wrapRect = wrap.getBoundingClientRect();
            var btnRect = btn.getBoundingClientRect();
            var primaryBar = wrap.querySelector('.va-topnav-primary');
            var topOffset = primaryBar ? (primaryBar.offsetHeight + 6) : 50;

            panel.style.top = topOffset + 'px';
            panel.style.left = '0px';

            var panelWidth = panel.offsetWidth || 420;
            var desiredLeft = btnRect.left - wrapRect.left;
            var maxLeft = Math.max(8, wrapRect.width - panelWidth - 8);
            if (desiredLeft > maxLeft) {
                desiredLeft = maxLeft;
            }
            if (desiredLeft < 8) {
                desiredLeft = 8;
            }
            panel.style.left = desiredLeft + 'px';
        }

        for (var i = 0; i < groupButtons.length; i++) {
            (function (btn) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    var key = btn.getAttribute('data-va-group');
                    var panel = document.getElementById('vaFlyout-' + key);
                    if (!panel) {
                        return;
                    }
                    var wasOpen = (activeGroup === key);
                    closeAllFlyouts();
                    if (!wasOpen) {
                        panel.classList.add('is-open');
                        panel.setAttribute('aria-hidden', 'false');
                        btn.classList.add('is-open');
                        btn.setAttribute('aria-expanded', 'true');
                        activeGroup = key;
                        positionFlyout(btn, panel);
                    }
                });
            })(groupButtons[i]);
        }

        function openLauncher() {
            closeAllFlyouts();
            if (!launcherBackdrop) {
                return;
            }
            document.body.classList.add('va-launcher-open');
            launcherBackdrop.classList.add('is-open');
            launcherBackdrop.setAttribute('aria-hidden', 'false');
            if (launcherSearch) {
                launcherSearch.value = '';
                filterLauncher('');
                setTimeout(function () {
                    launcherSearch.focus();
                }, 40);
            }
        }

        function closeLauncher() {
            document.body.classList.remove('va-launcher-open');
            if (!launcherBackdrop) {
                return;
            }
            launcherBackdrop.classList.remove('is-open');
            launcherBackdrop.setAttribute('aria-hidden', 'true');
        }

        function filterLauncher(query) {
            if (!launcherBackdrop) {
                return;
            }
            var q = (query || '').trim().toLowerCase();
            var sections = launcherBackdrop.querySelectorAll('.va-launcher-section');
            var totalVisible = 0;

            for (var s = 0; s < sections.length; s++) {
                var sec = sections[s];
                var tiles = sec.querySelectorAll('.va-tile');
                var secVisible = 0;
                for (var t = 0; t < tiles.length; t++) {
                    var hay = tiles[t].getAttribute('data-va-search') || '';
                    var match = (q === '' || hay.indexOf(q) !== -1);
                    tiles[t].style.display = match ? '' : 'none';
                    if (match) {
                        secVisible++;
                        totalVisible++;
                    }
                }
                sec.style.display = (secVisible > 0) ? '' : 'none';
            }
            if (launcherEmpty) {
                launcherEmpty.style.display = (totalVisible === 0) ? 'block' : 'none';
            }
        }

        if (allMenuBtn) {
            allMenuBtn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                openLauncher();
            });
        }
        if (launcherClose) {
            launcherClose.addEventListener('click', closeLauncher);
        }
        if (launcherBackdrop) {
            launcherBackdrop.addEventListener('click', function (e) {
                if (e.target === launcherBackdrop) {
                    closeLauncher();
                }
            });
        }
        if (launcherSearch) {
            launcherSearch.addEventListener('input', function () {
                filterLauncher(launcherSearch.value);
            });
        }

        document.addEventListener('click', function (e) {
            if (activeGroup && !wrap.contains(e.target)) {
                closeAllFlyouts();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeAllFlyouts();
                closeLauncher();
            }
        });

        window.addEventListener('resize', function () {
            if (activeGroup) {
                closeAllFlyouts();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initVisiAccountingTopnav);
    } else {
        initVisiAccountingTopnav();
    }
})();
</script>
