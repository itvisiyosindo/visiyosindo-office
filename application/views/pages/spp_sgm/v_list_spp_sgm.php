<?php
$statusMap = [
    ''                                      => 'Semua Status',
    Md_spp_sgm::STATUS_MENUNGGU_ACCOUNTING  => 'Menunggu Accounting',
    Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR    => 'Menunggu Direktur',
    Md_spp_sgm::STATUS_DISETUJUI            => 'Disetujui',
    Md_spp_sgm::STATUS_DITOLAK              => 'Ditolak (Dikembalikan)',
];

$roleLabel = 'Karyawan SGM';
if (!empty($roles['is_admin'])) {
    $roleLabel = 'Administrator';
} elseif (!empty($roles['is_direktur'])) {
    $roleLabel = 'Direktur (Approver Final)';
} elseif (!empty($roles['is_accounting'])) {
    $roleLabel = 'Accounting (Verifikator)';
} elseif (!empty($roles['is_sgm_head'])) {
    $roleLabel = 'Head of SGM';
}
?>
<header class="page-header">
    <h2><i class="fas fa-file-invoice-dollar"></i> <?= html_escape($page_title) ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span>Surat - Menyurat</span></li>
            <li><span><?= html_escape($page_title) ?></span></li>
        </ol>
    </div>
</header>

<style>
    .sgm-wrap { font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; color: #0f172a; }
    .sgm-hero {
        background: linear-gradient(135deg, #064e3b 0%, #15803d 58%, #16a34a 100%);
        border-radius: 14px;
        padding: 20px 24px;
        color: #ffffff;
        box-shadow: 0 8px 24px rgba(6, 78, 59, 0.18);
        position: relative;
        overflow: hidden;
    }
    .sgm-hero::after {
        content: '';
        position: absolute;
        right: -32px;
        top: -32px;
        width: 180px;
        height: 180px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.07);
        pointer-events: none;
    }
    .sgm-hero-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.25);
        color: #ffffff;
        border-radius: 999px;
        padding: 3px 11px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.4px;
    }
    .sgm-hero-title { font-size: 19px; font-weight: 800; margin: 8px 0 6px; color: #ffffff; letter-spacing: -0.01em; }
    .sgm-flow-line { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; font-size: 12px; color: rgba(255,255,255,0.92); }
    .sgm-flow-pill { background: rgba(15, 23, 42, 0.22); padding: 3px 9px; border-radius: 6px; font-weight: 600; }
    .sgm-btn-hero {
        background: #ffffff !important;
        color: #14532d !important;
        border: 0 !important;
        border-radius: 10px;
        padding: 10px 18px;
        font-weight: 700;
        font-size: 13px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.14);
        transition: transform .15s ease, box-shadow .15s ease;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }
    .sgm-btn-hero:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(0,0,0,0.2); color: #14532d !important; }

    .sgm-kpi-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; margin: 16px 0; }
    @media (max-width: 1199px) { .sgm-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 575px) { .sgm-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .sgm-kpi {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: 3px solid var(--kpi-accent, #16a34a);
        border-radius: 12px;
        padding: 14px 16px;
        text-decoration: none !important;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
    }
    .sgm-kpi:hover { transform: translateY(-2px); box-shadow: 0 8px 18px rgba(15, 23, 42, 0.07); }
    .sgm-kpi.active {
        box-shadow: 0 0 0 2px var(--kpi-accent, #16a34a), 0 8px 18px rgba(15, 23, 42, 0.08);
        background: #f8fafc;
    }
    .sgm-kpi-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .sgm-kpi-label { font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.3px; }
    .sgm-kpi-ico {
        width: 28px; height: 28px; border-radius: 8px;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 12px; flex-shrink: 0;
    }
    .sgm-kpi-val { font-size: 26px; font-weight: 800; line-height: 1.15; margin-top: 8px; font-variant-numeric: tabular-nums; }
    .sgm-kpi-sub { font-size: 11px; color: #64748b; margin-top: 4px; font-weight: 600; font-variant-numeric: tabular-nums; }

    .sgm-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .sgm-filter-bar {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 14px 18px;
    }
    .sgm-input {
        height: 36px;
        border-radius: 8px !important;
        border: 1px solid #cbd5e1 !important;
        font-size: 13px !important;
        color: #0f172a !important;
        background: #ffffff !important;
    }
    .sgm-input:focus { border-color: #16a34a !important; box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.14) !important; }
    .sgm-btn-primary {
        background: #15803d !important; color: #ffffff !important; border: 1px solid #15803d !important;
        border-radius: 8px; height: 36px; padding: 0 14px; font-size: 12.5px; font-weight: 700;
        display: inline-flex; align-items: center; gap: 6px;
    }
    .sgm-btn-primary:hover { background: #166534 !important; color: #ffffff !important; }
    .sgm-btn-ghost {
        background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;
        border-radius: 8px; height: 36px; padding: 0 12px; font-size: 12.5px; font-weight: 600;
        display: inline-flex; align-items: center; gap: 6px; text-decoration: none !important;
    }
    .sgm-btn-ghost:hover { background: #f1f5f9 !important; color: #0f172a !important; }

    .sgm-tbl { width: 100%; border-collapse: collapse; margin: 0; }
    .sgm-tbl thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.45px;
        padding: 11px 14px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .sgm-tbl tbody td {
        padding: 13px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        font-size: 13px;
        color: #1e293b;
    }
    .sgm-tbl tbody tr:hover { background: #f8fafc; }
    .sgm-tbl tbody tr:last-child td { border-bottom: 0; }
    .sgm-no-link { font-weight: 800; color: #15803d !important; font-size: 13px; text-decoration: none !important; }
    .sgm-no-link:hover { text-decoration: underline !important; color: #166534 !important; }
    .sgm-meta-chip {
        display: inline-flex; align-items: center; gap: 4px;
        font-size: 11px; font-weight: 600; color: #475569;
        background: #f1f5f9; border: 1px solid #e2e8f0;
        border-radius: 6px; padding: 2px 7px; margin-top: 4px; margin-right: 4px;
    }
    .sgm-meta-chip.attach { color: #0369a1; background: #f0f9ff; border-color: #bae6fd; }
    .sgm-nominal { font-weight: 800; font-size: 13.5px; color: #0f172a; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .sgm-status-pill {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 4px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700;
        border: 1px solid transparent; white-space: nowrap;
    }
    .sgm-status-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }
    .sgm-action-pill {
        display: inline-flex; align-items: center; gap: 4px;
        font-size: 10.5px; font-weight: 700; color: #1d4ed8; background: #eff6ff;
        border: 1px solid #bfdbfe; border-radius: 6px; padding: 2px 7px; margin-top: 5px;
    }
    .sgm-reject-snippet {
        font-size: 11px; color: #991b1b; background: #fef2f2;
        border-left: 2px solid #dc2626; border-radius: 4px;
        padding: 4px 7px; margin-top: 6px; text-align: left; line-height: 1.35;
    }
    .sgm-act-group { display: inline-flex; align-items: center; gap: 5px; }
    .sgm-act-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 4px;
        height: 30px; padding: 0 10px; border-radius: 7px; font-size: 12px; font-weight: 700;
        text-decoration: none !important; transition: all .14s ease; border: 1px solid transparent;
    }
    .sgm-act-btn.detail { background: #eff6ff; color: #1d4ed8 !important; border-color: #bfdbfe; }
    .sgm-act-btn.detail:hover { background: #2563eb; color: #ffffff !important; border-color: #2563eb; }
    .sgm-act-btn.edit { background: #fffbeb; color: #b45309 !important; border-color: #fde68a; }
    .sgm-act-btn.edit:hover { background: #f59e0b; color: #ffffff !important; border-color: #f59e0b; }
    .sgm-act-btn.pdf { background: #f1f5f9; color: #334155 !important; border-color: #cbd5e1; }
    .sgm-act-btn.pdf:hover { background: #334155; color: #ffffff !important; border-color: #334155; }
    .sgm-empty { padding: 48px 20px; text-align: center; }
    .sgm-empty-ico {
        width: 56px; height: 56px; border-radius: 14px;
        background: #f1f5f9; color: #64748b;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 24px; margin-bottom: 12px;
    }
</style>

<div class="container-fluid px-0 sgm-wrap">
    <!-- Hero Header -->
    <div class="sgm-hero d-flex flex-wrap justify-content-between align-items-center" style="gap: 14px;">
        <div style="position:relative; z-index:1;">
            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                <span class="sgm-hero-chip"><i class="fas fa-building"></i> PT. SUMPAH GAJAH MADA (SGM)</span>
                <span class="sgm-hero-chip" style="background: rgba(15,23,42,0.28);"><i class="fas fa-user-shield"></i> <?= html_escape($roleLabel) ?></span>
            </div>
            <div class="sgm-hero-title">Surat Permintaan Pembayaran (SPP) Khusus SGM</div>
            <div class="sgm-flow-line">
                <span class="sgm-flow-pill">1. Karyawan SGM</span>
                <i class="fas fa-arrow-right" style="font-size:10px; opacity:.8;"></i>
                <span class="sgm-flow-pill">2. Accounting (Meilina Safitri)</span>
                <i class="fas fa-arrow-right" style="font-size:10px; opacity:.8;"></i>
                <span class="sgm-flow-pill">3. Direktur (Bob Ariyos)</span>
                <i class="fas fa-arrow-right" style="font-size:10px; opacity:.8;"></i>
                <span class="sgm-flow-pill"><i class="fab fa-whatsapp mr-1"></i>Notif WA Pengaju</span>
            </div>
        </div>
        <?php if (!empty($can_create)): ?>
            <div style="position:relative; z-index:1;">
                <a href="<?= base_url('spp_sgm/create') ?>" class="sgm-btn-hero">
                    <i class="fas fa-plus-circle"></i> Ajukan SPP SGM Baru
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- KPI Cards -->
    <div class="sgm-kpi-grid">
        <?php
        $kpiCards = [
            [
                'key'    => '',
                'title'  => 'Total Pengajuan',
                'count'  => (int) ($counts['all'] ?? 0),
                'sub'    => Md_spp_sgm::formatRupiah($counts['total_nominal'] ?? 0),
                'accent' => '#0f172a',
                'icoBg'  => '#f1f5f9',
                'icon'   => 'fas fa-layer-group',
            ],
            [
                'key'    => Md_spp_sgm::STATUS_MENUNGGU_ACCOUNTING,
                'title'  => 'Menunggu Accounting',
                'count'  => (int) ($counts[Md_spp_sgm::STATUS_MENUNGGU_ACCOUNTING] ?? 0),
                'sub'    => 'Verifikasi Meilina Safitri',
                'accent' => '#d97706',
                'icoBg'  => '#fef3c7',
                'icon'   => 'fas fa-hourglass-half',
            ],
            [
                'key'    => Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR,
                'title'  => 'Menunggu Direktur',
                'count'  => (int) ($counts[Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR] ?? 0),
                'sub'    => 'Persetujuan Bob Ariyos',
                'accent' => '#0284c7',
                'icoBg'  => '#e0f2fe',
                'icon'   => 'fas fa-user-tie',
            ],
            [
                'key'    => Md_spp_sgm::STATUS_DISETUJUI,
                'title'  => 'Disetujui',
                'count'  => (int) ($counts[Md_spp_sgm::STATUS_DISETUJUI] ?? 0),
                'sub'    => Md_spp_sgm::formatRupiah($counts['approved_nominal'] ?? 0),
                'accent' => '#16a34a',
                'icoBg'  => '#dcfce7',
                'icon'   => 'fas fa-check-circle',
            ],
            [
                'key'    => Md_spp_sgm::STATUS_DITOLAK,
                'title'  => 'Ditolak / Revisi',
                'count'  => (int) ($counts[Md_spp_sgm::STATUS_DITOLAK] ?? 0),
                'sub'    => 'Dikembalikan ke pengaju',
                'accent' => '#dc2626',
                'icoBg'  => '#fee2e2',
                'icon'   => 'fas fa-undo-alt',
            ],
        ];
        foreach ($kpiCards as $card):
            $isActive = ((string) $filter_status === (string) $card['key']);
            $qs = http_build_query(array_filter([
                'status' => $card['key'],
                'tahun'  => $filter_tahun ?: '',
                'q'      => $filter_q,
                'mine'   => $filter_mine ? 1 : '',
            ], function ($v) { return $v !== ''; }));
            $url = base_url('spp_sgm') . ($qs !== '' ? '?' . $qs : '');
        ?>
            <a href="<?= $url ?>" class="sgm-kpi <?= $isActive ? 'active' : '' ?>" style="--kpi-accent: <?= $card['accent'] ?>;">
                <div class="sgm-kpi-head">
                    <span class="sgm-kpi-label"><?= html_escape($card['title']) ?></span>
                    <span class="sgm-kpi-ico" style="background: <?= $card['icoBg'] ?>; color: <?= $card['accent'] ?>;">
                        <i class="<?= $card['icon'] ?>"></i>
                    </span>
                </div>
                <div class="sgm-kpi-val" style="color: <?= $card['accent'] ?>;"><?= $card['count'] ?></div>
                <div class="sgm-kpi-sub"><?= html_escape($card['sub']) ?></div>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Filter & Data Table Card -->
    <div class="sgm-card">
        <div class="sgm-filter-bar">
            <form method="get" action="<?= base_url('spp_sgm') ?>" class="form-row align-items-end">
                <div class="col-md-4 mb-2 mb-md-0">
                    <label class="small font-weight-bold mb-1" style="color:#475569;">Pencarian</label>
                    <input type="text" name="q" class="form-control sgm-input" value="<?= html_escape($filter_q) ?>" placeholder="No. SPP, keterangan, bank, atas nama, pengaju...">
                </div>
                <div class="col-md-3 col-6 mb-2 mb-md-0">
                    <label class="small font-weight-bold mb-1" style="color:#475569;">Status Pengajuan</label>
                    <select name="status" class="form-control sgm-input">
                        <?php foreach ($statusMap as $k => $lbl): ?>
                            <option value="<?= html_escape($k) ?>" <?= ((string) $filter_status === (string) $k) ? 'selected' : '' ?>><?= html_escape($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 col-6 mb-2 mb-md-0">
                    <label class="small font-weight-bold mb-1" style="color:#475569;">Tahun</label>
                    <select name="tahun" class="form-control sgm-input">
                        <option value="">Semua Tahun</option>
                        <?php $curY = (int) date('Y'); for ($y = $curY; $y >= $curY - 3; $y--): ?>
                            <option value="<?= $y ?>" <?= ((int) $filter_tahun === $y) ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex flex-wrap align-items-center" style="gap: 8px;">
                    <?php if (!empty($can_view_all) && !empty($can_create)): ?>
                        <div class="custom-control custom-checkbox mr-1">
                            <input type="checkbox" class="custom-control-input" id="chkMine" name="mine" value="1" <?= !empty($filter_mine) ? 'checked' : '' ?>>
                            <label class="custom-control-label small font-weight-bold" for="chkMine" style="color:#334155;">Saya saja</label>
                        </div>
                    <?php endif; ?>
                    <button type="submit" class="btn sgm-btn-primary"><i class="fas fa-search"></i> Filter</button>
                    <?php if ($filter_status !== '' || $filter_tahun || $filter_q !== '' || $filter_mine): ?>
                        <a href="<?= base_url('spp_sgm') ?>" class="sgm-btn-ghost"><i class="fas fa-times"></i> Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="sgm-tbl">
                <thead>
                    <tr>
                        <th class="text-center" style="width:44px;">#</th>
                        <th style="width:185px;">No. SPP &amp; Tgl. Aju</th>
                        <th class="text-center" style="width:115px;">Tgl. Bayar</th>
                        <th>Keterangan &amp; Rekening Tujuan</th>
                        <th class="text-right" style="width:140px;">Nominal</th>
                        <th style="width:155px;">Pengaju</th>
                        <th class="text-center" style="width:205px;">Status</th>
                        <th class="text-center" style="width:160px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="8">
                                <div class="sgm-empty">
                                    <div class="sgm-empty-ico"><i class="fas fa-file-invoice-dollar"></i></div>
                                    <div class="font-weight-bold" style="font-size:15px; color:#1e293b;">Belum ada pengajuan SPP Khusus SGM</div>
                                    <div class="small mt-1 mb-3" style="color:#64748b;">
                                        <?= ($filter_status !== '' || $filter_q !== '' || $filter_tahun) ? 'Tidak ditemukan pengajuan yang cocok dengan filter saat ini.' : 'Klik tombol di bawah untuk membuat pengajuan SPP baru.' ?>
                                    </div>
                                    <?php if (!empty($can_create) && $filter_status === '' && $filter_q === ''): ?>
                                        <a href="<?= base_url('spp_sgm/create') ?>" class="btn sgm-btn-primary"><i class="fas fa-plus"></i> Buat Pengajuan Pertama</a>
                                    <?php elseif ($filter_status !== '' || $filter_q !== '' || $filter_tahun): ?>
                                        <a href="<?= base_url('spp_sgm') ?>" class="sgm-btn-ghost">Tampilkan Semua Pengajuan</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $idx => $r):
                            $meta   = Md_spp_sgm::statusMeta($r->status);
                            $canAct = Md_spp_sgm::canApprove($r->status, $roles)['allowed'];
                            $canRev = Md_spp_sgm::canRevise($r->status, $r->created_by, $current_uid, !empty($roles['is_admin']));
                            $borderTint = $r->status === Md_spp_sgm::STATUS_DISETUJUI ? '#bbf7d0'
                                : ($r->status === Md_spp_sgm::STATUS_DITOLAK ? '#fecaca'
                                : ($r->status === Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR ? '#bae6fd' : '#fde68a'));
                        ?>
                            <tr>
                                <td class="text-center" style="color:#64748b; font-weight:600;"><?= $idx + 1 ?></td>
                                <td>
                                    <a href="<?= base_url('spp_sgm/detail/' . (int) $r->id) ?>" class="sgm-no-link">
                                        <?= html_escape($r->no_spp) ?>
                                    </a>
                                    <div class="small" style="color:#64748b; margin-top:2px;">
                                        <i class="far fa-calendar-alt mr-1"></i><?= date('d/m/Y', strtotime($r->tanggal_pengajuan)) ?>
                                    </div>
                                    <?php if ((int) $r->revisi_ke > 0): ?>
                                        <span class="sgm-meta-chip">Revisi ke-<?= (int) $r->revisi_ke ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center" style="font-weight:600; color:#334155; font-variant-numeric:tabular-nums;">
                                    <?= date('d/m/Y', strtotime($r->tanggal_pembayaran)) ?>
                                </td>
                                <td>
                                    <div style="font-weight:700; color:#0f172a; line-height:1.4;">
                                        <?= html_escape(Md_spp_sgm::clipText($r->keterangan, 115, '...')) ?>
                                    </div>
                                    <div>
                                        <span class="sgm-meta-chip">
                                            <i class="fas fa-university" style="color:#15803d;"></i>
                                            <?= html_escape($r->nama_bank) ?> &middot; <?= html_escape($r->no_rekening) ?> &middot; <?= html_escape($r->atas_nama) ?>
                                        </span>
                                        <?php if (!empty($r->lampiran_file) || !empty($r->lampiran_link)): ?>
                                            <span class="sgm-meta-chip attach"><i class="fas fa-paperclip"></i> Lampiran</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-right">
                                    <span class="sgm-nominal"><?= html_escape(Md_spp_sgm::formatRupiah($r->total_nominal)) ?></span>
                                </td>
                                <td>
                                    <div style="font-weight:700; color:#0f172a; font-size:12.5px;"><?= html_escape($r->pengaju_nama ?: '-') ?></div>
                                    <div class="small" style="color:#64748b;"><?= html_escape($r->pengaju_jabatan ?: 'Karyawan SGM') ?></div>
                                </td>
                                <td class="text-center">
                                    <span class="sgm-status-pill" style="color:<?= $meta['color'] ?>; background:<?= $meta['bg'] ?>; border-color:<?= $borderTint ?>;">
                                        <span class="sgm-status-dot" style="background:<?= $meta['color'] ?>;"></span>
                                        <?= html_escape($meta['label']) ?>
                                    </span>
                                    <?php if ($canAct): ?>
                                        <div><span class="sgm-action-pill"><i class="fas fa-bell"></i> Perlu Tindakan Anda</span></div>
                                    <?php endif; ?>
                                    <?php if ($r->status === Md_spp_sgm::STATUS_DITOLAK && !empty($r->alasan_penolakan)): ?>
                                        <div class="sgm-reject-snippet">
                                            <strong>Alasan:</strong> <?= html_escape(Md_spp_sgm::clipText($r->alasan_penolakan, 85, '...')) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="sgm-act-group">
                                        <a href="<?= base_url('spp_sgm/detail/' . (int) $r->id) ?>" class="sgm-act-btn detail" title="Lihat Detail & Approval">
                                            <i class="fas fa-eye"></i> Detail
                                        </a>
                                        <?php if ($canRev): ?>
                                            <a href="<?= base_url('spp_sgm/edit/' . (int) $r->id) ?>" class="sgm-act-btn edit" title="<?= $r->status === Md_spp_sgm::STATUS_DITOLAK ? 'Revisi & Ajukan Ulang' : 'Edit Pengajuan' ?>">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?= base_url('spp_sgm/print_pdf/' . (int) $r->id) ?>" target="_blank" class="sgm-act-btn pdf" title="Cetak PDF">
                                            <i class="fas fa-print"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
