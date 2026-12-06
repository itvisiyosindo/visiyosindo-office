<?php
if (empty($GLOBALS['_visi_acc_css_loaded'])) {
    $GLOBALS['_visi_acc_css_loaded'] = true;
    $vaCssPath = FCPATH . 'assets/css/acc_accurate.css';
    $vaCssVer  = file_exists($vaCssPath) ? filemtime($vaCssPath) : time();
    echo '<link rel="stylesheet" href="' . base_url('assets/css/acc_accurate.css?v=' . $vaCssVer) . '">' . "\n";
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

// 10-Group Visi Accounting Navigation (Accurate Online style & color coding)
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
            ['key' => 'acc_preferensi',    'label' => 'Preferensi & HPP',       'icon' => 'fas fa-sliders-h',      'color' => 'orange', 'url' => base_url('acc_preferensi')],
            ['key' => 'acc_mata_uang',     'label' => 'Mata Uang & Kurs',       'icon' => 'fas fa-coins',          'color' => 'blue',   'url' => base_url('acc_mata_uang')],
            ['key' => 'acc_periode',       'label' => 'Periode & Tutup Buku',   'icon' => 'fas fa-calendar-check', 'color' => 'green',  'url' => base_url('acc_periode')],
            ['key' => 'acc_saldo_awal',    'label' => 'Saldo Awal (Cut-Off)',   'icon' => 'fas fa-flag-checkered', 'color' => 'green',  'url' => base_url('acc_saldo_awal')],
            ['key' => 'syarat_pembayaran', 'label' => 'Syarat Pembayaran',      'icon' => 'fas fa-handshake',      'color' => 'blue',   'url' => base_url('syarat_pembayaran'), 'badge' => 'Office'],
            ['key' => 'tarif_pajak',       'label' => 'Tarif Pajak',            'icon' => 'fas fa-percent',        'color' => 'blue',   'url' => base_url('tarif_pajak'),       'badge' => 'Office'],
            ['key' => 'cabang',            'label' => 'Cabang',                 'icon' => 'fas fa-code-branch',    'color' => 'blue',   'url' => base_url('cabang'),            'badge' => 'Office'],
            ['key' => 'acc_sk_ketentuan',  'label' => 'SK & Ketentuan',         'icon' => 'fas fa-gavel',          'color' => 'purple', 'url' => base_url('acc_sk_ketentuan')],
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
            ['key' => 'kb_rekening',     'label' => 'Rekening Kas & Bank',       'icon' => 'fas fa-wallet',          'color' => 'blue',   'url' => base_url('acc_kas_bank?tab=rekening')],
            ['key' => 'kb_transaksi',    'label' => 'Penerimaan & Pengeluaran',  'icon' => 'fas fa-money-bill-wave', 'color' => 'green',  'url' => base_url('acc_kas_bank?tab=transaksi')],
            ['key' => 'kb_transfer',     'label' => 'Transfer Antar Bank',       'icon' => 'fas fa-random',          'color' => 'green',  'url' => base_url('acc_kas_bank?tab=transfer')],
            ['key' => 'kb_rekonsiliasi', 'label' => 'Rekonsiliasi Bank',         'icon' => 'fas fa-check-double',    'color' => 'purple', 'url' => base_url('acc_kas_bank?tab=rekonsiliasi')],
            ['key' => 'virtual_account', 'label' => 'Virtual Account',           'icon' => 'fas fa-credit-card',     'color' => 'purple', 'url' => base_url('virtual_account'), 'badge' => 'Office'],
        ],
    ],
    [
        'key'   => 'penjualan',
        'label' => 'Penjualan',
        'icon'  => 'fas fa-file-invoice',
        'items' => [
            ['key' => 'acc_penjualan',      'label' => 'Faktur Penjualan (Invoice)', 'icon' => 'fas fa-file-invoice-dollar', 'color' => 'green',  'url' => base_url('acc_penjualan')],
            ['key' => 'acc_piutang',        'label' => 'Penerimaan Penjualan (AR)',  'icon' => 'fas fa-hand-holding-usd',    'color' => 'green',  'url' => base_url('acc_piutang')],
            ['key' => 'um_penjualan',       'label' => 'Uang Muka Penjualan (DP)',   'icon' => 'fas fa-money-bill-alt',      'color' => 'green',  'url' => base_url('acc_uang_muka?tipe=PENJUALAN')],
            ['key' => 'acc_retur_jual',     'label' => 'Retur Penjualan',            'icon' => 'fas fa-undo-alt',            'color' => 'green',  'url' => base_url('acc_retur_jual')],
            ['key' => 'po_masuk_list',      'label' => 'Daftar PO Masuk',            'icon' => 'fas fa-file-signature',      'color' => 'green',  'url' => base_url('po_system?from=accounting')],
            ['key' => 'po_masuk_tambah',    'label' => 'Input PO Baru',              'icon' => 'fas fa-plus-circle',         'color' => 'green',  'url' => base_url('po_system/tambah?from=accounting')],
            ['key' => 'pengeluaran_barang', 'label' => 'Pengiriman / Surat Jalan',   'icon' => 'fas fa-shipping-fast',       'color' => 'green',  'url' => base_url('pengeluaran_barang'), 'badge' => 'Office'],
            ['key' => 'invoice_gudang',     'label' => 'Invoice (Mode Gudang)',      'icon' => 'fas fa-print',               'color' => 'purple', 'url' => base_url('invoice'),            'badge' => 'Office'],
            ['key' => 'customer',           'label' => 'Pelanggan',                  'icon' => 'fas fa-user-tie',            'color' => 'blue',   'url' => base_url('customer'),           'badge' => 'Office'],
        ],
    ],
    [
        'key'   => 'pembelian',
        'label' => 'Pembelian',
        'icon'  => 'fas fa-shopping-cart',
        'items' => [
            ['key' => 'acc_pembelian',      'label' => 'Faktur Pembelian (AP)',     'icon' => 'fas fa-file-invoice',   'color' => 'green', 'url' => base_url('acc_pembelian')],
            ['key' => 'acc_landed_cost',    'label' => 'Landed Cost & PIB Impor',   'icon' => 'fas fa-ship',           'color' => 'green', 'url' => base_url('acc_landed_cost')],
            ['key' => 'acc_hutang',         'label' => 'Pembayaran Pembelian (AP)', 'icon' => 'fas fa-credit-card',    'color' => 'green', 'url' => base_url('acc_hutang')],
            ['key' => 'um_pembelian',       'label' => 'Uang Muka Pembelian (DP)',  'icon' => 'fas fa-money-bill',     'color' => 'green', 'url' => base_url('acc_uang_muka?tipe=PEMBELIAN')],
            ['key' => 'acc_retur_beli',     'label' => 'Retur Pembelian',           'icon' => 'fas fa-reply',          'color' => 'green', 'url' => base_url('acc_retur_beli')],
            ['key' => 'purchase_order',     'label' => 'Pesanan Pembelian (PO)',    'icon' => 'fas fa-clipboard-list', 'color' => 'green', 'url' => base_url('purchase_order/show/permintaan/purchase_order'), 'badge' => 'Office'],
            ['key' => 'penerimaan_barang',  'label' => 'Penerimaan Barang',         'icon' => 'fas fa-dolly-flatbed',  'color' => 'green', 'url' => base_url('penerimaan_barang'), 'badge' => 'Office'],
            ['key' => 'acc_pemasok',        'label' => 'Data Pemasok',              'icon' => 'fas fa-truck-loading',  'color' => 'blue',  'url' => base_url('acc_pemasok')],
            ['key' => 'acc_master_pemasok', 'label' => 'Master Data Pemasok',       'icon' => 'fas fa-address-book',   'color' => 'blue',  'url' => base_url('acc_master_pemasok')],
        ],
    ],
    [
        'key'   => 'persediaan',
        'label' => 'Persediaan',
        'icon'  => 'fas fa-boxes',
        'items' => [
            ['key' => 'acc_persediaan',       'label' => 'Kartu Stok & Valuasi HPP', 'icon' => 'fas fa-cubes',        'color' => 'purple', 'url' => base_url('acc_persediaan')],
            ['key' => 'acc_penyesuaian_stok', 'label' => 'Penyesuaian Persediaan',   'icon' => 'fas fa-balance-scale','color' => 'green',  'url' => base_url('acc_penyesuaian_stok')],
            ['key' => 'stock_gudang',         'label' => 'Stock Gudang (Qty)',       'icon' => 'fas fa-warehouse',    'color' => 'purple', 'url' => base_url('stock_gudang/show/default'), 'badge' => 'Office'],
            ['key' => 'pengiriman_stok',      'label' => 'Pemindahan Stok',          'icon' => 'fas fa-truck-moving', 'color' => 'green',  'url' => base_url('pengiriman_stok'),          'badge' => 'Office'],
            ['key' => 'stock_opname',         'label' => 'Stock Opname',             'icon' => 'fas fa-tasks',        'color' => 'green',  'url' => base_url('stock_opname'),             'badge' => 'Office'],
            ['key' => 'barang',               'label' => 'Master Barang',            'icon' => 'fas fa-box-open',     'color' => 'blue',   'url' => base_url('barang'),                   'badge' => 'Office'],
        ],
    ],
    [
        'key'   => 'aset_tetap',
        'label' => 'Aset Tetap',
        'icon'  => 'fas fa-desktop',
        'items' => [
            ['key' => 'aset_list',           'label' => 'Daftar Aset Perusahaan',  'icon' => 'fas fa-laptop-house', 'color' => 'blue',  'url' => base_url('aset/show/list'), 'badge' => 'Office'],
            ['key' => 'acc_aset_penyusutan', 'label' => 'Penyusutan & Disposisi',  'icon' => 'fas fa-chart-area',   'color' => 'green', 'url' => base_url('acc_aset_penyusutan')],
        ],
    ],
    [
        'key'   => 'perpajakan',
        'label' => 'Pajak (Coretax)',
        'icon'  => 'fas fa-file-invoice-dollar',
        'items' => array_values(array_filter([
            ['key' => 'acc_pajak_keluaran',   'label' => 'Faktur Pajak Keluaran & XML', 'icon' => 'fas fa-file-code',       'color' => 'purple', 'url' => base_url('acc_pajak_keluaran')],
            ['key' => 'acc_pajak_masukan',    'label' => 'Faktur Pajak Masukan',        'icon' => 'fas fa-file-import',     'color' => 'purple', 'url' => base_url('acc_pajak_masukan')],
            ['key' => 'acc_spt_ppn',          'label' => 'Rekap SPT Masa PPN',          'icon' => 'fas fa-calculator',      'color' => 'purple', 'url' => base_url('acc_spt_ppn')],
            ['key' => 'acc_pph',              'label' => 'Bukti Potong PPh & e-Bupot',  'icon' => 'fas fa-receipt',         'color' => 'purple', 'url' => base_url('acc_pph')],
            ['key' => 'app_faktur_pajak',     'label' => 'Approval Faktur Pajak',       'icon' => 'fas fa-check-circle',    'color' => 'green',  'url' => base_url('surat_new/show/list_app_pajak')],
            ['key' => 'acc_bukti_lapor_pajak','label' => 'Data Bukti Lapor Pajak',      'icon' => 'fas fa-folder-open',     'color' => 'purple', 'url' => base_url('acc_bukti_lapor_pajak')],
            (isAdmin() || isHrd() || sessPenggunaId() == 64)
                ? ['key' => 'salary', 'label' => 'Import PPh 21 (Salary)', 'icon' => 'fas fa-users-cog', 'color' => 'blue', 'url' => base_url('salary'), 'badge' => 'Office']
                : null,
        ])),
    ],
    [
        'key'   => 'laporan',
        'label' => 'Laporan',
        'icon'  => 'fas fa-balance-scale',
        'items' => [
            ['key' => 'acc_laporan',          'label' => 'Laporan Keuangan (LR & Neraca)', 'icon' => 'fas fa-chart-pie',   'color' => 'purple', 'url' => base_url('acc_laporan')],
            ['key' => 'acc_laporan_keuangan', 'label' => 'Arsip Laporan Keuangan',         'icon' => 'fas fa-archive',     'color' => 'purple', 'url' => base_url('acc_laporan_keuangan')],
            ['key' => 'export_persetujuan',   'label' => 'Export Excel Persetujuan',       'icon' => 'fas fa-file-excel',  'color' => 'purple', 'url' => base_url('export_persetujuan?from=accounting')],
        ],
    ],
];

// Detect active item key
$vaActiveItemKey = '';
if ($vaSeg1 === 'dashboard_accounting' || $vaPageName === 'dashboard_accounting') {
    $vaActiveItemKey = 'beranda';
} elseif ($vaSeg1 === 'acc_kas_bank') {
    $vaActiveItemKey = 'kb_' . (in_array($vaKbTab, ['rekening', 'transaksi', 'transfer', 'rekonsiliasi'], true) ? $vaKbTab : 'rekening');
} elseif ($vaSeg1 === 'acc_uang_muka') {
    $vaActiveItemKey = ($vaUmTipe === 'PEMBELIAN') ? 'um_pembelian' : 'um_penjualan';
} elseif ($vaSeg1 === 'po_system') {
    $vaActiveItemKey = ($vaSeg2 === 'tambah' || $vaPageName === 'po/v_po_form') ? 'po_masuk_tambah' : 'po_masuk_list';
} elseif (in_array($vaPageName, ['surat_new/v_list_app_pajak', 'surat_new/v_detail_app_pajak', 'surat_new/v_app_pajak'], true) || $vaSeg1 === 'surat_new') {
    $vaActiveItemKey = 'app_faktur_pajak';
} elseif ($vaSeg1 === 'export_persetujuan' || $vaPageName === 'surat/v_export_persetujuan') {
    $vaActiveItemKey = 'export_persetujuan';
} elseif ($vaSeg1 === 'acc_modul' && $vaSeg2 === 'saldo_awal') {
    $vaActiveItemKey = 'acc_saldo_awal';
} elseif (in_array($vaPageName, ['acc_pemasok/v_data_pemasok', 'acc_pemasok/v_detail_pemasok'], true)) {
    $vaActiveItemKey = 'acc_pemasok';
} elseif ($vaPageName === 'acc_pemasok/v_master_data') {
    $vaActiveItemKey = 'acc_master_pemasok';
} elseif ($vaPageName === 'acc_pemasok/v_bukti_lapor_pajak') {
    $vaActiveItemKey = 'acc_bukti_lapor_pajak';
} elseif ($vaPageName === 'acc_pemasok/v_laporan_keuangan') {
    $vaActiveItemKey = 'acc_laporan_keuangan';
} elseif ($vaPageName === 'acc_pemasok/v_sk_ketentuan') {
    $vaActiveItemKey = 'acc_sk_ketentuan';
} else {
    $vaActiveItemKey = $vaSeg1;
}

// Resolve active group object
$vaActiveGroupKey = ($vaActiveItemKey === 'beranda') ? 'beranda' : '';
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
                if ($grp['key'] === 'beranda'): ?>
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

        <button type="button" class="va-allmenu-btn" id="vaAllMenuBtn" title="Cari atau lihat semua menu Visi Accounting">
            <i class="fas fa-th"></i>
            <span class="va-allmenu-text">Semua Menu</span>
        </button>
    </div>

    <!-- Flyout Popups (Direct child of .va-topnav-wrap so never clipped by horizontal scroll) -->
    <?php foreach ($vaGroups as $grp):
        if ($grp['key'] === 'beranda') {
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
                if ($grp['key'] === 'beranda') {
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
