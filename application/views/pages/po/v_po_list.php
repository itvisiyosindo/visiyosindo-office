<header class="page-header">
    <h2><i class="fas fa-file-signature text-primary mr-2"></i><?= $page_title ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <?php
                $home_dash = 'dashboard_helpdesk';
                if (($switch ?? '') === 'marketing') $home_dash = 'dashboard_marketing';
                elseif (($switch ?? '') === 'accounting') $home_dash = 'dashboard_accounting';
                elseif (($switch ?? '') === 'inventory') $home_dash = 'dashboard_inventory';
                elseif (($switch ?? '') === 'visilab') $home_dash = 'dashboard_visilab';
            ?>
            <li><a href="<?= base_url($home_dash) ?>"><i class="fas fa-home"></i></a></li>
            <li><span><?= $page_desc ?></span></li>
        </ol>
    </div>
</header>

<style>
    :root {
        --card-radius: 12px;
        --text-dark: #2d3748;
        --text-muted: #718096;
        --border-color: #edf2f7;
    }

    .card-modern {
        border: 0;
        border-radius: var(--card-radius);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        background: #fff;
        margin-bottom: 24px;
        transition: all 0.25s ease;
    }

    .card-header-modern {
        background: #fff;
        border-bottom: 1px solid var(--border-color);
        padding: 1.2rem 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-top-left-radius: var(--card-radius);
        border-top-right-radius: var(--card-radius);
    }

    /* KPI Stat Cards */
    .kpi-card {
        border: 0;
        border-radius: var(--card-radius);
        background: #fff;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.04);
        padding: 1.25rem 1.4rem;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        position: relative;
        overflow: hidden;
    }
    .kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
    }
    .kpi-card::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 4px;
    }
    .kpi-card.kpi-blue::before { background: linear-gradient(180deg, #3182ce, #2b6cb0); }
    .kpi-card.kpi-amber::before { background: linear-gradient(180deg, #dd6b20, #d69e2e); }
    .kpi-card.kpi-green::before { background: linear-gradient(180deg, #38a169, #2f855a); }
    .kpi-card.kpi-purple::before { background: linear-gradient(180deg, #805ad5, #6b46c1); }
    .kpi-card.kpi-red::before { background: linear-gradient(180deg, #e53e3e, #c53030); }

    .kpi-icon-wrapper {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
    }
    .kpi-blue .kpi-icon-wrapper { background: #ebf8ff; color: #2b6cb0; }
    .kpi-amber .kpi-icon-wrapper { background: #fffaf0; color: #dd6b20; }
    .kpi-green .kpi-icon-wrapper { background: #f0fff4; color: #2f855a; }
    .kpi-purple .kpi-icon-wrapper { background: #faf5ff; color: #6b46c1; }
    .kpi-red .kpi-icon-wrapper { background: #fff5f5; color: #c53030; }

    .kpi-title {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: var(--text-muted);
        font-weight: 700;
        margin-bottom: 2px;
    }
    .kpi-value {
        font-size: 1.6rem;
        font-weight: 800;
        color: var(--text-dark);
        line-height: 1.2;
    }

    /* Status Badges */
    .badge-modern {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        font-size: 0.76rem;
        font-weight: 700;
        border-radius: 50rem;
        line-height: 1.3;
        letter-spacing: 0.2px;
    }
    .badge-modern i { font-size: 0.72rem; margin-right: 5px; }

    .badge-menunggu {
        background-color: #fffaf0;
        color: #c05621;
        border: 1px solid #feebc8;
    }
    .badge-sesuai {
        background-color: #f0fff4;
        color: #276749;
        border: 1px solid #c6f6d5;
    }
    .badge-revisi {
        background-color: #fff5f5;
        color: #9b2c2c;
        border: 1px solid #fed7d7;
    }
    .badge-ditolak {
        background-color: #edf2f7;
        color: #4a5568;
        border: 1px solid #e2e8f0;
    }

    /* Status Proses Badges */
    .badge-proses {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        font-size: 0.74rem;
        font-weight: 700;
        border-radius: 6px;
        letter-spacing: 0.3px;
    }
    .badge-proses-belum {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
    }
    .badge-proses-sebagian {
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
    }
    .badge-proses-sudah {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }
    .badge-proses-hold {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fde68a;
    }
    .badge-proses-ditolak {
        background: #fee2e2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }

    /* Filter Pills */
    .filter-pill {
        border-radius: 20px;
        padding: 4px 12px;
        font-size: 0.8rem;
        font-weight: 600;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #4a5568;
        margin-right: 6px;
        margin-bottom: 6px;
        display: inline-block;
        transition: all 0.2s ease;
        text-decoration: none !important;
    }
    .filter-pill:hover {
        background: #f7fafc;
        color: #2d3748;
    }
    .filter-pill.active {
        background: #3182ce;
        color: #fff;
        border-color: #3182ce;
        box-shadow: 0 2px 8px rgba(49, 130, 206, 0.35);
    }
    .filter-pill.active-amber {
        background: #dd6b20;
        color: #fff;
        border-color: #dd6b20;
        box-shadow: 0 2px 8px rgba(221, 107, 32, 0.35);
    }
    .filter-pill.active-green {
        background: #38a169;
        color: #fff;
        border-color: #38a169;
        box-shadow: 0 2px 8px rgba(56, 161, 105, 0.35);
    }
    .filter-pill.active-purple {
        background: #805ad5;
        color: #fff;
        border-color: #805ad5;
        box-shadow: 0 2px 8px rgba(128, 90, 213, 0.35);
    }
    .filter-pill.active-red {
        background: #e53e3e;
        color: #fff;
        border-color: #e53e3e;
        box-shadow: 0 2px 8px rgba(229, 62, 62, 0.35);
    }

    /* Table styling */
    .table-modern {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .table-modern thead th {
        background: #f8fafc;
        color: #4a5568;
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.7px;
        font-weight: 700;
        padding: 12px 12px;
        border-top: 0;
        border-bottom: 1px solid #e2e8f0;
    }
    .table-modern tbody td {
        padding: 12px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.86rem;
        color: #2d3748;
    }
    .table-modern tbody tr:hover td {
        background-color: #f8fafc;
    }

    .btn-action {
        width: 32px;
        height: 32px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        transition: all 0.2s ease;
    }
    .btn-action:hover {
        transform: translateY(-2px);
    }

    .step-dot {
        display: inline-block;
        padding: 2px 6px;
        font-size: 9px;
        font-weight: 700;
        border-radius: 4px;
        margin-right: 3px;
    }
    .step-done {
        background-color: #dcfce7;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }
    .step-pending {
        background-color: #f1f5f9;
        color: #94a3b8;
        border: 1px solid #e2e8f0;
    }
    .step-reject {
        background-color: #fee2e2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }
</style>

<?php
// Helper query URL generator
$cur_bulan      = $cur_bulan ?? null;
$cur_tahun      = $cur_tahun ?? null;
$cur_release_wh = $cur_release_wh ?? null;
$cur_jalur      = $cur_jalur ?? null;
$from_nav       = $from_nav ?? null;

$makeUrl = function($newStatus = null, $newProses = null, $newSales = null, $newBulan = null, $newTahun = null, $newReleaseWh = null, $newJalur = null) use ($cur_status, $cur_status_proses, $cur_sales, $cur_tgl_awal, $cur_tgl_akhir, $cur_bulan, $cur_tahun, $cur_release_wh, $cur_jalur, $from_nav) {
    $params = [];
    $s  = ($newStatus !== null) ? $newStatus : $cur_status;
    $p  = ($newProses !== null) ? $newProses : $cur_status_proses;
    $m  = ($newSales !== null) ? $newSales : $cur_sales;
    $b  = ($newBulan !== null) ? $newBulan : $cur_bulan;
    $y  = ($newTahun !== null) ? $newTahun : $cur_tahun;
    $rw = ($newReleaseWh !== null) ? $newReleaseWh : $cur_release_wh;
    $jl = ($newJalur !== null) ? $newJalur : $cur_jalur;
    
    if (!empty($from_nav)) $params['from'] = $from_nav;
    if (!empty($s)) $params['status'] = $s;
    if (!empty($p)) $params['status_proses'] = $p;
    if (!empty($rw)) $params['release_wh'] = $rw;
    if (!empty($jl)) $params['jalur'] = $jl;
    if (!empty($m)) $params['sales'] = $m;
    if (!empty($b)) $params['bulan'] = $b;
    if (!empty($y)) $params['tahun'] = $y;
    if (!empty($cur_tgl_awal)) $params['tgl_awal'] = $cur_tgl_awal;
    if (!empty($cur_tgl_akhir)) $params['tgl_akhir'] = $cur_tgl_akhir;

    return base_url('po_system' . (!empty($params) ? '?' . http_build_query($params) : ''));
};
?>

<div class="row">
    <div class="col-lg-12">
        <!-- Flash Message Alerts -->
        <?php if ($this->session->flashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert" style="border-radius: 10px;">
                <div class="d-flex align-items-center">
                    <i class="fas fa-check-circle fa-lg mr-3 text-success"></i>
                    <div>
                        <strong class="d-block">Berhasil!</strong>
                        <span class="small"><?= $this->session->flashdata('success'); ?></span>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>
        <?php if ($this->session->flashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert" style="border-radius: 10px;">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-triangle fa-lg mr-3 text-danger"></i>
                    <div>
                        <strong class="d-block">Pemberitahuan:</strong>
                        <span class="small"><?= $this->session->flashdata('error'); ?></span>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>

        <?php if (($stats->total_wh_released ?? 0) > 0): ?>
            <div class="alert border-0 shadow-sm mb-3 d-flex align-items-center justify-content-between flex-wrap" role="alert" style="border-radius: 10px; background: linear-gradient(135deg, #eef2ff 0%, #f8fafc 100%); border-left: 5px solid #4f46e5 !important; gap: 10px;">
                <div class="d-flex align-items-center">
                    <i class="fas fa-paper-plane fa-lg mr-3" style="color: #4f46e5;"></i>
                    <div>
                        <strong class="d-block text-dark">Notice Release PO (CRO ➔ Warehouse)</strong>
                        <span class="small text-dark">Terdapat <b><?= (int)$stats->total_wh_released ?> PO</b> yang sudah di-release oleh CRO ke Warehouse dan siap/menunggu diproses pengiriman oleh gudang.</span>
                    </div>
                </div>
                <a href="<?= $makeUrl(null, null, null, null, null, 'released') ?>" class="btn btn-sm font-weight-bold text-white shadow-sm" style="background: #4f46e5; border-radius: 20px;">
                    <i class="fas fa-filter mr-1"></i> Lihat PO Released
                </a>
            </div>
        <?php endif; ?>

        <!-- Stat Cards Row -->
        <div class="row mb-4">
            <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
                <div class="kpi-card kpi-blue">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="kpi-title">Total PO Masuk</div>
                            <div class="kpi-value"><?= number_format($stats->total ?? 0) ?></div>
                        </div>
                        <div class="kpi-icon-wrapper">
                            <i class="fas fa-file-invoice"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
                <div class="kpi-card kpi-amber">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="kpi-title">Menunggu Kroscek</div>
                            <div class="kpi-value text-warning" style="color: #dd6b20 !important;"><?= number_format($stats->total_menunggu ?? 0) ?></div>
                        </div>
                        <div class="kpi-icon-wrapper">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
                <div class="kpi-card kpi-green">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="kpi-title">Sudah Diproses</div>
                            <div class="kpi-value text-success" style="color: #38a169 !important;"><?= number_format($stats->total_sudah ?? 0) ?></div>
                        </div>
                        <div class="kpi-icon-wrapper">
                            <i class="fas fa-check-double"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
                <div class="kpi-card kpi-purple">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="kpi-title">Hold / Indent Stock</div>
                            <div class="kpi-value" style="color: #805ad5 !important;"><?= number_format($stats->total_hold ?? 0) ?></div>
                        </div>
                        <div class="kpi-icon-wrapper">
                            <i class="fas fa-pause-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Card -->
        <div class="card-modern">
            <div class="card-header-modern d-flex flex-column align-items-stretch pb-3">
                <!-- Toolbar Atas: Judul & Tombol Aksi Utama -->
                <div class="d-flex align-items-center justify-content-between flex-wrap pb-3 mb-3 border-bottom" style="gap: 12px;">
                    <div class="d-flex align-items-center">
                        <span class="badge badge-primary px-3 py-2 mr-2 font-weight-bold shadow-sm" style="border-radius: 8px; font-size: 0.85rem; background: linear-gradient(135deg, #2563eb, #1d4ed8);">
                            <i class="fas fa-file-invoice mr-1"></i> Data PO Masuk
                        </span>
                        <span class="text-muted small font-weight-500 d-none d-md-inline">
                            Kelola dan pantau seluruh alur kroscek & progres pengadaan Purchase Order
                        </span>
                    </div>
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <button type="button" class="btn btn-outline-secondary font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#modalCetakLaporan" style="border-radius: 8px; font-size: 0.84rem;">
                            <i class="fas fa-print mr-1 text-primary"></i> Cetak Laporan
                        </button>
                        <a href="<?= base_url('po_system/tambah' . (!empty($from_nav) ? '?from=' . urlencode($from_nav) : '')) ?>" class="btn btn-primary shadow-sm font-weight-bold px-3 py-2" style="border-radius: 8px; font-size: 0.84rem;">
                            <i class="fas fa-plus-circle mr-1"></i> Input PO Baru
                        </a>
                    </div>
                </div>

                <!-- Bagian Filter (Full Width 100%) -->
                <div class="w-100">
                    <!-- Filter Bar Status Kroscek -->
                    <div class="d-flex align-items-center flex-wrap mb-2">
                        <span class="small font-weight-bold text-muted mr-2" style="min-width: 95px;"><i class="fas fa-check-square mr-1"></i> Kroscek:</span>
                        <a href="<?= $makeUrl('', null) ?>" class="filter-pill <?= empty($cur_status) ? 'active' : '' ?>">
                            Semua (<?= $stats->total ?? 0 ?>)
                        </a>
                        <a href="<?= $makeUrl('menunggu_kroscek', null) ?>" class="filter-pill <?= $cur_status == 'menunggu_kroscek' ? 'active-amber' : '' ?>">
                            <i class="fas fa-clock mr-1"></i> Menunggu Kroscek (<?= $stats->total_menunggu ?? 0 ?>)
                        </a>
                        <a href="<?= $makeUrl('sesuai', null) ?>" class="filter-pill <?= $cur_status == 'sesuai' ? 'active-green' : '' ?>">
                            <i class="fas fa-check mr-1"></i> Sesuai / Lolos (<?= $stats->total_sesuai ?? 0 ?>)
                        </a>
                        <a href="<?= $makeUrl('revisi', null) ?>" class="filter-pill <?= $cur_status == 'revisi' ? 'active-red' : '' ?>">
                            <i class="fas fa-undo mr-1"></i> Perlu Revisi (<?= $stats->total_revisi ?? 0 ?>)
                        </a>
                        <a href="<?= $makeUrl('ditolak', null) ?>" class="filter-pill <?= $cur_status == 'ditolak' ? 'active' : '' ?>">
                            <i class="fas fa-ban mr-1"></i> Ditolak (<?= $stats->total_ditolak ?? 0 ?>)
                        </a>
                    </div>

                    <!-- Filter Bar Status Proses -->
                    <div class="d-flex align-items-center flex-wrap mb-2">
                        <span class="small font-weight-bold text-muted mr-2" style="min-width: 95px;"><i class="fas fa-tasks mr-1"></i> Proses PO:</span>
                        <a href="<?= $makeUrl(null, '') ?>" class="filter-pill <?= empty($cur_status_proses) ? 'active' : '' ?>">
                            Semua Proses
                        </a>
                        <a href="<?= $makeUrl(null, 'BELUM DI PROSES') ?>" class="filter-pill <?= $cur_status_proses == 'BELUM DI PROSES' ? 'active' : '' ?>">
                            <i class="fas fa-hourglass-start mr-1"></i> Belum Diproses (<?= $stats->total_belum ?? 0 ?>)
                        </a>
                        <a href="<?= $makeUrl(null, 'PROSES SEBAGIAN') ?>" class="filter-pill <?= $cur_status_proses == 'PROSES SEBAGIAN' ? 'active-amber' : '' ?>">
                            <i class="fas fa-spinner mr-1"></i> Sebagian (<?= $stats->total_sebagian ?? 0 ?>)
                        </a>
                        <a href="<?= $makeUrl(null, 'SUDAH DI PROSES') ?>" class="filter-pill <?= $cur_status_proses == 'SUDAH DI PROSES' ? 'active-green' : '' ?>">
                            <i class="fas fa-check-circle mr-1"></i> Sudah Diproses (<?= $stats->total_sudah ?? 0 ?>)
                        </a>
                        <a href="<?= $makeUrl(null, 'HOLD PENDING') ?>" class="filter-pill <?= $cur_status_proses == 'HOLD PENDING' ? 'active' : '' ?>">
                            <i class="fas fa-pause mr-1"></i> Hold Pending (<?= $stats->total_hold_pending ?? 0 ?>)
                        </a>
                        <a href="<?= $makeUrl(null, 'MENUNGGU PEMBAYARAN') ?>" class="filter-pill <?= $cur_status_proses == 'MENUNGGU PEMBAYARAN' ? 'active-amber' : '' ?>">
                            <i class="fas fa-money-bill-wave mr-1"></i> Tunggu Bayar (<?= $stats->total_menunggu_bayar ?? 0 ?>)
                        </a>
                        <a href="<?= $makeUrl(null, 'HOLD / INDENT') ?>" class="filter-pill <?= $cur_status_proses == 'HOLD / INDENT' ? 'active-purple' : '' ?>">
                            <i class="fas fa-pause-circle mr-1"></i> Hold/Indent (<?= $stats->total_hold ?? 0 ?>)
                        </a>
                    </div>

                    <!-- Filter Bar Pengiriman (CRO -> Warehouse) -->
                    <div class="d-flex align-items-center flex-wrap mb-2 pt-2 border-top">
                        <span class="small font-weight-bold text-muted mr-2" style="min-width: 95px;"><i class="fas fa-shipping-fast mr-1 text-primary"></i> Pengiriman:</span>
                        <a href="<?= $makeUrl(null, null, null, null, null, '') ?>" class="filter-pill <?= empty($cur_release_wh) ? 'active' : '' ?>">
                            Semua
                        </a>
                        <a href="<?= $makeUrl(null, null, null, null, null, 'belum_release') ?>" class="filter-pill <?= $cur_release_wh == 'belum_release' ? 'active' : '' ?>">
                            <i class="fas fa-clock mr-1"></i> Belum Release
                        </a>
                        <a href="<?= $makeUrl(null, null, null, null, null, 'released') ?>" class="filter-pill <?= $cur_release_wh == 'released' ? 'active-purple' : '' ?>">
                            <i class="fas fa-paper-plane mr-1"></i> Released ke WH (<?= (int)($stats->total_wh_released ?? 0) ?>)
                        </a>
                        <a href="<?= $makeUrl(null, null, null, null, null, 'diproses_gudang') ?>" class="filter-pill <?= $cur_release_wh == 'diproses_gudang' ? 'active-amber' : '' ?>">
                            <i class="fas fa-box-open mr-1"></i> Diproses Gudang (<?= (int)($stats->total_wh_diproses ?? 0) ?>)
                        </a>
                        <a href="<?= $makeUrl(null, null, null, null, null, 'dalam_pengiriman') ?>" class="filter-pill <?= $cur_release_wh == 'dalam_pengiriman' ? 'active' : '' ?>">
                            <i class="fas fa-truck mr-1"></i> Dalam Pengiriman (<?= (int)($stats->total_wh_kirim ?? 0) ?>)
                        </a>
                        <a href="<?= $makeUrl(null, null, null, null, null, 'terkirim') ?>" class="filter-pill <?= $cur_release_wh == 'terkirim' ? 'active-green' : '' ?>">
                            <i class="fas fa-check-double mr-1"></i> Terkirim (<?= (int)($stats->total_wh_terkirim ?? 0) ?>)
                        </a>
                        <span class="mx-2 text-muted d-none d-md-inline">|</span>
                        <a href="<?= $makeUrl(null, null, null, null, null, null, $cur_jalur === 'visilab' ? '' : 'visilab') ?>" class="filter-pill <?= $cur_jalur === 'visilab' ? 'active-purple' : '' ?>" title="Filter khusus PO yang diproses melalui jalur Visilab">
                            <i class="fas fa-flask mr-1"></i> Proses Visilab (<?= (int)($stats->total_proses_visilab ?? 0) ?>)
                        </a>
                    </div>

                    <!-- Filter Bar Marketing / Sales -->
                    <div class="d-flex align-items-center flex-wrap mb-2 pt-2 border-top">
                        <span class="small font-weight-bold text-muted mr-2" style="min-width: 95px;"><i class="fas fa-user-tie mr-1 text-primary"></i> Marketing:</span>
                        <div class="d-inline-flex align-items-center flex-wrap" style="gap: 8px;">
                            <select id="select_filter_sales" class="form-control form-control-sm font-weight-bold shadow-sm" style="border-radius: 20px; width: 260px !important; max-width: 320px; display: inline-block; border-color: #cbd5e1; height: 32px; font-size: 0.8rem; background-color: #ffffff; padding: 2px 10px;">
                                <option value="<?= $makeUrl(null, null, '') ?>" <?= empty($cur_sales) ? 'selected' : '' ?>>-- Semua Marketing / Pengaju --</option>
                                <?php if (!empty($sales_list)): ?>
                                    <?php foreach ($sales_list as $sl): ?>
                                        <?php
                                            $slLabel = $sl->nama;
                                            if (!empty($sl->jabatan) && stripos($sl->nama, $sl->jabatan) === false) {
                                                $slLabel .= ' (' . $sl->jabatan . ')';
                                            }
                                            $isSelected = (!empty($cur_sales) && (int)$cur_sales === (int)$sl->pengguna_id);
                                        ?>
                                        <option value="<?= $makeUrl(null, null, $sl->pengguna_id) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($slLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>

                            <!-- Tombol Cepat Sortir Tabel A-Z / Z-A -->
                            <button type="button" id="btnSortMarketingAsc" class="btn btn-xs btn-outline-primary font-weight-bold shadow-sm ml-1" style="border-radius: 20px; padding: 4px 11px; height: 32px;" title="Urutkan tabel langsung berdasarkan nama marketing A ke Z">
                                <i class="fas fa-sort-alpha-down mr-1"></i> Sortir A-Z
                            </button>
                            <button type="button" id="btnSortMarketingDesc" class="btn btn-xs btn-outline-secondary font-weight-bold shadow-sm" style="border-radius: 20px; padding: 4px 11px; height: 32px;" title="Urutkan tabel langsung berdasarkan nama marketing Z ke A">
                                <i class="fas fa-sort-alpha-up-alt mr-1"></i> Z-A
                            </button>

                            <?php if (!empty($cur_sales)): ?>
                                <?php
                                    $activeSalesName = '';
                                    foreach ($sales_list as $sl) {
                                        if ((int)$sl->pengguna_id === (int)$cur_sales) {
                                            $activeSalesName = $sl->nama;
                                            break;
                                        }
                                    }
                                ?>
                                <span class="badge badge-info px-2 py-1 font-weight-bold d-inline-flex align-items-center" style="border-radius: 20px; font-size: 0.78rem; height: 32px;">
                                    <i class="fas fa-user-check mr-1"></i> <?= htmlspecialchars($activeSalesName ?: 'Sales #' . $cur_sales) ?>
                                </span>
                                <a href="<?= $makeUrl(null, null, '') ?>" class="btn btn-xs btn-outline-danger font-weight-bold d-inline-flex align-items-center" style="border-radius: 20px; padding: 4px 10px; height: 32px;" title="Reset filter marketing">
                                    <i class="fas fa-times mr-1"></i> Reset
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Filter Bar Periode (Bulan & Tahun) -->
                    <div class="d-flex align-items-center flex-wrap pt-2 border-top">
                        <span class="small font-weight-bold text-muted mr-2" style="min-width: 95px;"><i class="fas fa-calendar-alt mr-1 text-info"></i> Periode:</span>
                        <div class="d-inline-flex align-items-center flex-wrap" style="gap: 8px;">
                            <!-- Dropdown Bulan -->
                            <select id="select_filter_bulan" class="form-control form-control-sm font-weight-bold shadow-sm" style="border-radius: 20px; width: 145px !important; max-width: 150px; display: inline-block; border-color: #cbd5e1; height: 32px; font-size: 0.8rem; background-color: #ffffff; padding: 2px 10px;">
                                <option value="">-- Semua Bulan --</option>
                                <?php
                                $namaBulanList = [
                                    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
                                    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
                                    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
                                ];
                                foreach ($namaBulanList as $mCode => $mName):
                                    $isSelectedBulan = (!empty($cur_bulan) && (int)$cur_bulan === (int)$mCode);
                                ?>
                                    <option value="<?= $mCode ?>" <?= $isSelectedBulan ? 'selected' : '' ?>><?= $mName ?></option>
                                <?php endforeach; ?>
                            </select>

                            <!-- Dropdown Tahun -->
                            <select id="select_filter_tahun" class="form-control form-control-sm font-weight-bold shadow-sm" style="border-radius: 20px; width: 115px !important; max-width: 120px; display: inline-block; border-color: #cbd5e1; height: 32px; font-size: 0.8rem; background-color: #ffffff; padding: 2px 10px;">
                                <option value="">-- Semua Tahun --</option>
                                <?php if (!empty($tahun_list)): ?>
                                    <?php foreach ($tahun_list as $yr): ?>
                                        <?php $isSelectedTahun = (!empty($cur_tahun) && (int)$cur_tahun === (int)$yr); ?>
                                        <option value="<?= $yr ?>" <?= $isSelectedTahun ? 'selected' : '' ?>><?= $yr ?></option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="<?= date('Y') ?>" <?= (!empty($cur_tahun) && (int)$cur_tahun === (int)date('Y')) ? 'selected' : '' ?>><?= date('Y') ?></option>
                                <?php endif; ?>
                            </select>

                            <!-- Tombol Terapkan Filter Periode -->
                            <button type="button" id="btnApplyPeriode" class="btn btn-xs btn-primary font-weight-bold shadow-sm d-inline-flex align-items-center" style="border-radius: 20px; padding: 4px 14px; height: 32px; font-size: 0.8rem;" title="Terapkan filter periode">
                                <i class="fas fa-filter mr-1"></i> Filter
                            </button>

                            <!-- Pill Cepat Bulan Ini -->
                            <?php
                            $isBulanIni = (!empty($cur_bulan) && (int)$cur_bulan === (int)date('m') && !empty($cur_tahun) && (int)$cur_tahun === (int)date('Y'));
                            ?>
                            <a href="<?= $makeUrl(null, null, null, date('m'), date('Y')) ?>" class="filter-pill <?= $isBulanIni ? 'active' : '' ?> d-inline-flex align-items-center" style="font-size: 0.78rem; padding: 4px 12px; height: 32px; margin-bottom: 0;" title="Tampilkan PO bulan <?= date('F Y') ?>">
                                <i class="fas fa-calendar-check mr-1 text-success"></i> Bulan Ini (<?= date('M Y') ?>)
                            </a>

                            <?php if (!empty($cur_bulan) || !empty($cur_tahun)): ?>
                                <?php
                                $labelPeriode = '';
                                if (!empty($cur_bulan) && isset($namaBulanList[$cur_bulan])) {
                                    $labelPeriode .= $namaBulanList[$cur_bulan] . ' ';
                                } elseif (!empty($cur_bulan)) {
                                    $labelPeriode .= 'Bulan ' . (int)$cur_bulan . ' ';
                                }
                                if (!empty($cur_tahun)) {
                                    $labelPeriode .= $cur_tahun;
                                }
                                ?>
                                <span class="badge badge-info px-2 py-1 font-weight-bold d-inline-flex align-items-center" style="border-radius: 20px; font-size: 0.78rem; height: 32px;">
                                    <i class="fas fa-check-circle mr-1"></i> <?= trim($labelPeriode) ?>
                                </span>
                                <a href="<?= $makeUrl(null, null, null, '', '') ?>" class="btn btn-xs btn-outline-danger font-weight-bold d-inline-flex align-items-center" style="border-radius: 20px; padding: 4px 10px; height: 32px;" title="Reset filter periode">
                                    <i class="fas fa-times mr-1"></i> Reset
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table-modern" id="table-po-masuk">
                        <thead>
                            <tr>
                                <th width="3%" class="text-center">#</th>
                                <th width="13%">No PO & Kode</th>
                                <th width="16%">Customer / Instansi</th>
                                <th width="13%" id="th-marketing"><i class="fas fa-user-tie mr-1 text-primary"></i>Marketing / Pengaju</th>
                                <th width="8%" class="text-center">Tgl PO</th>
                                <th width="13%" class="text-right">Nominal PO</th>
                                <th width="10%" class="text-center">Status Kroscek</th>
                                <th width="10%" class="text-center">Status Proses</th>
                                <th width="11%" class="text-center">Pengiriman (CRO ➔ WH)</th>
                                <th width="7%" class="text-center">Approval</th>
                                <th width="5%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($po_list)): ?>
                                <?php $no = 1; foreach ($po_list as $row): ?>
                                    <?php 
                                        $id_enc = encrypt($row->id_po);
                                        $nama_cust = !empty($row->nama_customer) ? $row->nama_customer : ($row->master_nama_customer ?: ($row->master_pelanggan_nama ?? '-'));
                                        $nominal_show = ($row->nominal_total_akhir > 0) ? $row->nominal_total_akhir : $row->nominal_po;
                                    ?>
                                    <tr>
                                        <td class="text-center text-muted small"><?= $no++ ?></td>
                                        <td>
                                            <a href="<?= base_url('po_system/detail/' . $id_enc) ?>" class="font-weight-bold text-primary" style="font-size: 0.92rem;">
                                                <?= htmlspecialchars($row->no_po) ?>
                                            </a>
                                            <?php if (!empty($row->kode_masuk)): ?>
                                                <div class="small text-muted mt-1"><i class="fas fa-barcode mr-1"></i><?= $row->kode_masuk ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($row->is_proses_visilab)): ?>
                                                <?php
                                                    $vjMap = ['jasa' => 'Jasa', 'barang' => 'Barang', 'tld' => 'TLD', 'tld_soca' => 'TLD Soca'];
                                                    $vjTxt = isset($vjMap[$row->visilab_jenis ?? '']) ? (' · ' . $vjMap[$row->visilab_jenis]) : '';
                                                ?>
                                                <span class="badge text-white mt-1" style="background:#6d28d9; font-size:10px; padding:2px 6px;" title="Alur PO Visilab: Admin Visilab ➔ Pak Azhari ➔ Bu Mega">
                                                    <i class="fas fa-flask mr-1"></i>Visilab<?= htmlspecialchars($vjTxt) ?>
                                                </span>
                                            <?php elseif (!empty($row->is_visilab)): ?>
                                                <span class="badge text-white mt-1" style="background:#7c3aed; font-size:10px; padding:2px 6px;">
                                                    <i class="fas fa-flask mr-1"></i>Visilab
                                                </span>
                                            <?php endif; ?>
                                            <?php
                                                $rowFinSt   = strtolower(trim((string)($row->finance_bayar_status ?? '')));
                                                $rowPayOk   = Md_po_system::isPaymentProofApproved($row);
                                                $rowPayJns  = Md_po_system::getPaymentApprovalJenis($row);
                                                $rowPayLbl  = Md_po_system::getPaymentApprovalLabel($row);
                                                $rowPayNom  = !empty($row->finance_bayar_nominal) ? (float)$row->finance_bayar_nominal : 0.0;
                                                $rowPayBy   = !empty($row->nama_finance_bayar) ? (' oleh ' . $row->nama_finance_bayar) : '';
                                                $rowPayDt   = !empty($row->finance_bayar_date) ? (' (' . date('d/m/y H:i', strtotime($row->finance_bayar_date)) . ')') : '';
                                            ?>
                                            <?php if ($rowFinSt === 'menunggu_approval'): ?>
                                                <span class="badge badge-warning text-dark mt-1 d-inline-block" style="font-size:10px; padding:2px 6px;" title="Bukti bayar menunggu approval Lunas/DP Team Accounting">
                                                    <i class="fas fa-hourglass-half mr-1"></i>Cek Accounting
                                                </span>
                                            <?php elseif ($rowFinSt === 'ditolak'): ?>
                                                <span class="badge badge-danger mt-1 d-inline-block" style="font-size:10px; padding:2px 6px;" title="Pembayaran ditolak<?= htmlspecialchars($rowPayBy . $rowPayDt) ?>">
                                                    <i class="fas fa-times-circle mr-1"></i>Bayar Ditolak
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold text-dark"><?= htmlspecialchars($nama_cust) ?></div>
                                            <?php if (!empty($row->master_alamat ?: $row->master_pelanggan_alamat)): ?>
                                                <small class="text-muted d-block text-truncate" style="max-width: 220px;" title="<?= htmlspecialchars($row->master_alamat ?: $row->master_pelanggan_alamat) ?>">
                                                    <i class="fas fa-map-marker-alt mr-1 text-secondary"></i><?= htmlspecialchars($row->master_alamat ?: $row->master_pelanggan_alamat) ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($row->nama_sales)): ?>
                                                <div class="font-weight-bold text-dark" style="font-size: 0.88rem;">
                                                    <i class="fas fa-user-tie text-primary mr-1"></i><?= htmlspecialchars($row->nama_sales) ?>
                                                </div>
                                                <?php
                                                    $jabatanShow = !empty($row->jabatan_pembuat) ? $row->jabatan_pembuat : (!empty($row->jabatan) ? $row->jabatan : '');
                                                ?>
                                                <?php if (!empty($jabatanShow)): ?>
                                                    <small class="text-muted d-block" style="font-size: 11px;"><?= htmlspecialchars($jabatanShow) ?></small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                            <?php if (!empty($row->nama_afiliator)): ?>
                                                <div class="mt-1">
                                                    <span class="badge badge-light border text-primary" style="font-size: 10.5px;">
                                                        <i class="fas fa-handshake mr-1"></i>Afiliasi: <?= htmlspecialchars($row->nama_afiliator) ?><?= !empty($row->kode_afiliator) ? ' (' . htmlspecialchars($row->kode_afiliator) . ')' : '' ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center text-dark">
                                            <?= !empty($row->tanggal_po) ? date('d/m/Y', strtotime($row->tanggal_po)) : '-' ?>
                                            <?php if (!empty($row->tanggal_terima)): ?>
                                                <small class="text-muted d-block">Recv: <?= date('d/m/y', strtotime($row->tanggal_terima)) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right">
                                            <div class="font-weight-bold text-dark" style="font-size: 0.92rem;">
                                                Rp <?= number_format($nominal_show, 0, ',', '.') ?>,-
                                            </div>
                                            <small class="text-muted d-block">
                                                <?= htmlspecialchars($row->sistem_pembayaran ?: 'Cash') ?> &bull; <?= htmlspecialchars($row->sistem_perpajakan ?: 'PPN') ?>
                                            </small>
                                            <?php if ($rowPayOk): ?>
                                                <?php
                                                    $payBadgeCls = ($rowPayJns === 'dp') ? 'badge-primary' : 'badge-success';
                                                    $payNomShort = ($rowPayJns === 'dp' && $rowPayNom > 0) ? (' Rp ' . number_format($rowPayNom, 0, ',', '.')) : '';
                                                    $payTitleTxt = 'Approved ' . $rowPayLbl . ($rowPayNom > 0 ? ' (Rp ' . number_format($rowPayNom, 0, ',', '.') . ')' : '') . $rowPayBy . $rowPayDt;
                                                ?>
                                                <span class="badge <?= $payBadgeCls ?> font-weight-bold mt-1 d-inline-block" style="font-size: 10px; padding: 2px 6px;" title="<?= htmlspecialchars($payTitleTxt) ?>">
                                                    <i class="fas fa-check-double mr-1"></i><?= htmlspecialchars($rowPayLbl . $payNomShort) ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if (stripos((string)($row->dokumen_dilampirkan ?? ''), 'Syarat Pembayaran') !== false): ?>
                                                <span class="badge badge-warning text-dark font-weight-bold mt-1 d-inline-block" style="font-size: 10px; padding: 2px 6px;">
                                                    <i class="fas fa-file-invoice-dollar mr-1"></i>Faktur Syarat Bayar
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($row->status == 'menunggu_kroscek'): ?>
                                                <span class="badge-modern badge-menunggu"><i class="fas fa-clock"></i> Menunggu</span>
                                            <?php elseif ($row->status == 'sesuai'): ?>
                                                <span class="badge-modern badge-sesuai"><i class="fas fa-check-circle"></i> Sesuai</span>
                                            <?php elseif ($row->status == 'revisi'): ?>
                                                <span class="badge-modern badge-revisi"><i class="fas fa-undo"></i> Revisi</span>
                                            <?php elseif ($row->status == 'ditolak'): ?>
                                                <span class="badge-modern badge-ditolak"><i class="fas fa-times-circle"></i> Ditolak</span>
                                            <?php endif; ?>

                                            <?php if (!empty($row->nama_kroscek)): ?>
                                                <div class="text-muted mt-1" style="font-size: 10px;">Oleh: <?= htmlspecialchars($row->nama_kroscek) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php 
                                                $sp = $row->status_proses ?? 'BELUM DI PROSES';
                                                if ($sp == 'MENUNGGU PEMBAYARAN') {
                                                    echo '<span class="badge-proses" style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;" title="PO dapat di Proses setelah pembayaran"><i class="fas fa-money-bill-wave mr-1"></i>Tunggu Bayar</span>';
                                                } elseif ($sp == 'HOLD PENDING' || ($row->cro_status ?? '') === 'hold_pending') {
                                                    echo '<span class="badge-proses" style="background:#ecfeff;color:#155e75;border:1px solid #a5f3fc;" title="Dokumen belum lengkap — Timer CRO dijeda"><i class="fas fa-pause-circle mr-1"></i>Hold Pending</span>';
                                                } elseif ($sp == 'SUDAH DI PROSES') {
                                                    $labelSudah = Md_po_system::isPaymentProofApproved($row) ? 'PO Diproses Penuh' : 'PO Bisa Diproses';
                                                    echo '<span class="badge-proses badge-proses-sudah"><i class="fas fa-check-circle mr-1"></i>' . $labelSudah . '</span>';
                                                } elseif ($sp == 'PROSES SEBAGIAN') {
                                                    echo '<span class="badge-proses badge-proses-sebagian"><i class="fas fa-spinner mr-1"></i>Sebagian</span>';
                                                } elseif ($sp == 'HOLD / INDENT') {
                                                    echo '<span class="badge-proses badge-proses-hold"><i class="fas fa-pause-circle mr-1"></i>Hold/Indent</span>';
                                                } elseif ($sp == 'DITOLAK') {
                                                    echo '<span class="badge-proses badge-proses-ditolak"><i class="fas fa-ban mr-1"></i>Ditolak</span>';
                                                } else {
                                                    echo '<span class="badge-proses badge-proses-belum"><i class="fas fa-hourglass-start mr-1"></i>Belum Diproses</span>';
                                                }
                                            ?>
                                            <?php
                                                $latestNote = $row->gm_catatan ?: ($row->pajak_catatan ?: ($row->acc_catatan ?: ($row->cro_catatan ?: (!empty($row->keterangan) ? $row->keterangan : ($row->catatan ?? '')))));
                                                if (!empty($latestNote)):
                                                    $noteBg = '#eff6ff'; $noteColor = '#1e40af'; $noteBorder = '#bfdbfe';
                                                    if (($row->status_proses ?? '') === 'MENUNGGU PEMBAYARAN') {
                                                        $noteBg = '#fffbeb'; $noteColor = '#92400e'; $noteBorder = '#fde68a';
                                                    } elseif (($row->status_proses ?? '') === 'HOLD PENDING' || ($row->cro_status ?? '') === 'hold_pending') {
                                                        $noteBg = '#ecfeff'; $noteColor = '#155e75'; $noteBorder = '#a5f3fc';
                                                    } elseif (($row->status_proses ?? '') === 'SUDAH DI PROSES' || ($row->gm_status ?? '') === 'disetujui') {
                                                        $noteBg = '#f0fdf4'; $noteColor = '#15803d'; $noteBorder = '#bbf7d0';
                                                    } elseif (($row->status_proses ?? '') === 'HOLD / INDENT' || ($row->cro_status ?? '') === 'hold_indent') {
                                                        $noteBg = '#fff7ed'; $noteColor = '#c2410c'; $noteBorder = '#fed7aa';
                                                    } elseif (($row->status_proses ?? '') === 'PROSES SEBAGIAN') {
                                                        $noteBg = '#fefce8'; $noteColor = '#a16207'; $noteBorder = '#fef08a';
                                                    } elseif (in_array(($row->status ?? ''), ['revisi', 'ditolak']) || ($row->status_proses ?? '') === 'DITOLAK') {
                                                        $noteBg = '#fef2f2'; $noteColor = '#b91c1c'; $noteBorder = '#fecaca';
                                                    }
                                            ?>
                                                <div class="mt-1 px-2 py-1 rounded text-left" style="background: <?= $noteBg ?>; color: <?= $noteColor ?>; border: 1px solid <?= $noteBorder ?>; font-size: 10.5px; line-height: 1.25;" title="<?= htmlspecialchars($latestNote) ?>">
                                                    <i class="fas fa-comment-dots mr-1"></i><?= htmlspecialchars(mb_strimwidth($latestNote, 0, 42, '...')) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php
                                                $relSt = !empty($row->release_wh_status) ? $row->release_wh_status : 'belum_release';
                                                if ($relSt === 'released') {
                                                    echo '<span class="badge-proses" style="background:#eef2ff;color:#4338ca;border:1px solid #c7d2fe;"><i class="fas fa-paper-plane mr-1"></i>Released ke WH</span>';
                                                    if (!empty($row->release_wh_date)) {
                                                        echo '<div class="text-muted mt-1" style="font-size:10px;">' . date('d/m/y H:i', strtotime($row->release_wh_date)) . '</div>';
                                                    }
                                                } elseif ($relSt === 'diproses_gudang') {
                                                    echo '<span class="badge-proses" style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;"><i class="fas fa-box-open mr-1"></i>Diproses Gudang</span>';
                                                    if (!empty($row->wh_updated_at)) {
                                                        echo '<div class="text-muted mt-1" style="font-size:10px;">' . date('d/m/y H:i', strtotime($row->wh_updated_at)) . '</div>';
                                                    }
                                                } elseif ($relSt === 'dalam_pengiriman') {
                                                    echo '<span class="badge-proses" style="background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd;"><i class="fas fa-truck mr-1"></i>Dalam Pengiriman</span>';
                                                    if (!empty($row->wh_ekspedisi) || !empty($row->wh_no_resi)) {
                                                        $shipSnippet = trim(($row->wh_ekspedisi ?? '') . (!empty($row->wh_no_resi) ? ' · ' . $row->wh_no_resi : ''), ' ·');
                                                        echo '<div class="text-primary mt-1 font-weight-bold text-truncate" style="font-size:10px;max-width:130px;margin:0 auto;" title="' . htmlspecialchars($shipSnippet) . '">' . htmlspecialchars($shipSnippet) . '</div>';
                                                    }
                                                } elseif ($relSt === 'terkirim') {
                                                    echo '<span class="badge-proses badge-proses-sudah"><i class="fas fa-check-double mr-1"></i>Terkirim</span>';
                                                    if (!empty($row->wh_penerima_nama) || !empty($row->wh_terkirim_date)) {
                                                        $rcvSnippet = !empty($row->wh_penerima_nama) ? $row->wh_penerima_nama : date('d/m/y', strtotime($row->wh_terkirim_date));
                                                        echo '<div class="text-success mt-1 text-truncate" style="font-size:10px;max-width:130px;margin:0 auto;" title="' . htmlspecialchars($rcvSnippet) . '">' . htmlspecialchars($rcvSnippet) . '</div>';
                                                    }
                                                } else {
                                                    echo '<span class="badge-proses badge-proses-belum"><i class="fas fa-clock mr-1"></i>Belum Release</span>';
                                                    if (!empty($can_cro) && ($row->cro_status ?? '') === 'sesuai' && ($row->status ?? '') !== 'ditolak') {
                                                        echo '<div class="mt-1"><a href="' . base_url('po_system/detail/' . $id_enc) . '" class="badge badge-primary" style="font-size:9.5px;"><i class="fas fa-paper-plane mr-1"></i>Siap Release</a></div>';
                                                    }
                                                }
                                            ?>
                                        </td>
                                        <td class="text-center">
                                            <?php
                                                $croSt  = $row->cro_status ?? '';
                                                $accSt  = $row->acc_status ?? '';
                                                $pjkSt  = $row->pajak_status ?? '';
                                                $gmSt   = $row->gm_status ?? '';
                                                $isVisR = !empty($row->is_proses_visilab);
                                            ?>
                                            <div class="d-inline-flex align-items-center" title="<?= $isVisR ? 'Alur Visilab: CRO, Admin Visilab, Pajak (Pak Azhari), Manager Visilab (Bu Mega)' : 'Status 4 Tahap Approval: CRO, ACC, Pajak, GM' ?>">
                                                <span class="step-dot <?= ($croSt === 'sesuai') ? 'step-done' : (!empty($croSt) ? 'step-reject' : 'step-pending') ?>" title="CRO: <?= htmlspecialchars($croSt ?: 'Menunggu') ?>">C</span>
                                                <span class="step-dot <?= ($accSt === 'sesuai') ? 'step-done' : (!empty($accSt) ? 'step-reject' : 'step-pending') ?>" title="<?= $isVisR ? 'Admin Visilab' : 'ACC' ?>: <?= htmlspecialchars($accSt ?: 'Menunggu') ?>"><?= $isVisR ? 'AV' : 'A' ?></span>
                                                <span class="step-dot <?= ($pjkSt === 'sesuai') ? 'step-done' : (!empty($pjkSt) ? 'step-reject' : 'step-pending') ?>" title="Pajak (Pak Azhari): <?= htmlspecialchars($pjkSt ?: 'Menunggu') ?>">P</span>
                                                <span class="step-dot <?= in_array($gmSt, ['disetujui', 'sesuai']) ? 'step-done' : (!empty($gmSt) ? 'step-reject' : 'step-pending') ?>" title="<?= $isVisR ? 'Manager Visilab (Bu Mega)' : 'GM' ?>: <?= htmlspecialchars($gmSt ?: 'Menunggu') ?>"><?= $isVisR ? 'MV' : 'G' ?></span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group">
                                                <a href="<?= base_url('po_system/detail/' . $id_enc) ?>" class="btn btn-sm btn-outline-primary btn-action" title="Detail & Kroscek">
                                                    <i class="fas fa-search"></i>
                                                </a>
                                                <?php $is_gm_locked_row = in_array(strtolower(trim($row->gm_status ?? '')), ['disetujui', 'sesuai'], true); ?>
                                                <?php if (!$is_gm_locked_row && (in_array($row->status, ['revisi', 'menunggu_kroscek']) || isAdmin())): ?>
                                                    <a href="<?= base_url('po_system/edit/' . $id_enc) ?>" class="btn btn-sm btn-outline-warning btn-action ml-1" title="Edit / Revisi PO">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (isAdmin()): ?>
                                                    <a href="<?= base_url('po_system/hapus/' . $id_enc) ?>" class="btn btn-sm btn-outline-danger btn-action ml-1" title="Hapus PO" onclick="return confirm('Apakah Anda yakin ingin menghapus data PO No: <?= htmlspecialchars($row->no_po, ENT_QUOTES) ?>?')">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="11" class="text-center py-5 text-muted">
                                        <div class="py-4">
                                            <i class="fas fa-folder-open fa-3x text-secondary mb-3" style="opacity: 0.4;"></i>
                                            <h5 class="text-muted font-weight-bold">Belum Ada Data PO Masuk</h5>
                                            <p class="small text-muted mb-3">Dokumen PO yang diinput akan muncul di sini untuk dikroscek oleh tim CRO.</p>
                                            <a href="<?= base_url('po_system/tambah') ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-plus-circle mr-1"></i> Mulai Input PO Pertama
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Cetak Laporan Rekap PO -->
<div class="modal fade" id="modalCetakLaporan" tabindex="-1" role="dialog" aria-labelledby="modalCetakLaporanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 12px; border: 0; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header bg-light" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
                <h5 class="modal-title font-weight-bold text-dark" id="modalCetakLaporanLabel">
                    <i class="fas fa-print text-primary mr-2"></i>Cetak Laporan Rekap PO
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="<?= base_url('po_system/cetak') ?>" method="GET" target="_blank">
                <?php if (!empty($from_nav)): ?>
                    <input type="hidden" name="from" value="<?= htmlspecialchars($from_nav) ?>">
                <?php endif; ?>
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark small">Periode Tanggal PO</label>
                        <div class="input-group">
                            <input type="date" name="tgl_awal" class="form-control" value="<?= date('Y-m-01') ?>">
                            <div class="input-group-prepend input-group-append">
                                <span class="input-group-text">s/d</span>
                            </div>
                            <input type="date" name="tgl_akhir" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark small">Marketing / Sales</label>
                        <select name="sales" class="form-control">
                            <option value="">-- Semua Marketing / Sales --</option>
                            <?php if (!empty($sales_list)): ?>
                                <?php foreach ($sales_list as $sl): ?>
                                    <?php
    $slLabel = $sl->nama;
    if (!empty($sl->jabatan) && stripos($sl->nama, $sl->jabatan) === false) {
        $slLabel .= ' (' . $sl->jabatan . ')';
    }
?>
                                    <option value="<?= $sl->pengguna_id ?>"><?= htmlspecialchars($slLabel) ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark small">Status Proses PO</label>
                        <select name="status_proses" class="form-control">
                            <option value="">-- Semua Status Proses --</option>
                            <option value="BELUM DI PROSES">BELUM DI PROSES</option>
                            <option value="PROSES SEBAGIAN">PROSES SEBAGIAN</option>
                            <option value="SUDAH DI PROSES">SUDAH DI PROSES</option>
                            <option value="HOLD / INDENT">HOLD / INDENT</option>
                            <option value="DITOLAK">DITOLAK</option>
                        </select>
                    </div>
                    <div class="form-group mb-2">
                        <label class="font-weight-bold text-dark small">Status Kroscek</label>
                        <select name="status" class="form-control">
                            <option value="">-- Semua Status Kroscek --</option>
                            <option value="menunggu_kroscek">Menunggu Kroscek</option>
                            <option value="sesuai">Sesuai / Lolos</option>
                            <option value="revisi">Perlu Revisi</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">
                        <i class="fas fa-print mr-1"></i> Cetak Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Dropdown navigasi filter marketing
        $('#select_filter_sales').on('change', function() {
            var url = $(this).val();
            if (url) {
                window.location.href = url;
            }
        });

        // Filter Periode (Bulan & Tahun)
        function applyPeriodeFilter() {
            var b = $('#select_filter_bulan').val();
            var y = $('#select_filter_tahun').val();
            var currentUrl = new URL(window.location.href);
            if (b) {
                currentUrl.searchParams.set('bulan', b);
            } else {
                currentUrl.searchParams.delete('bulan');
            }
            if (y) {
                currentUrl.searchParams.set('tahun', y);
            } else {
                currentUrl.searchParams.delete('tahun');
            }
            window.location.href = currentUrl.toString();
        }

        $('#btnApplyPeriode').on('click', applyPeriodeFilter);
        $('#select_filter_bulan, #select_filter_tahun').on('change', function() {
            applyPeriodeFilter();
        });

        if ($.fn.DataTable && $('#table-po-masuk tbody tr').length > 0 && !$('#table-po-masuk tbody td').hasClass('py-5')) {
            var poTable = $('#table-po-masuk').DataTable({
                "language": {
                    "search": "Cari Cepat:",
                    "lengthMenu": "Tampilkan _MENU_ baris",
                    "info": "Menampilkan _START_ s/d _END_ dari _TOTAL_ data",
                    "infoEmpty": "Tidak ada data yang cocok",
                    "zeroRecords": "Tidak ditemukan data yang sesuai pencarian",
                    "paginate": {
                        "next": "<i class='fas fa-chevron-right'></i>",
                        "previous": "<i class='fas fa-chevron-left'></i>"
                    }
                },
                "order": [[0, "asc"]],
                "pageLength": 25,
                "columnDefs": [
                    { "targets": [0, 9, 10], "orderable": false } // Nonaktifkan sorting pada kolom #, Approval, dan Aksi
                ]
            });

            // Tombol sortir cepat berdasarkan Nama Marketing
            $('#btnSortMarketingAsc').on('click', function() {
                poTable.order([3, 'asc']).draw();
                $('html, body').animate({
                    scrollTop: $("#table-po-masuk").offset().top - 120
                }, 300);
            });
            $('#btnSortMarketingDesc').on('click', function() {
                poTable.order([3, 'desc']).draw();
                $('html, body').animate({
                    scrollTop: $("#table-po-masuk").offset().top - 120
                }, 300);
            });
        }
    });
</script>
