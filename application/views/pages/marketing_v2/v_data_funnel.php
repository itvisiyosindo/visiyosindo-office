<?php
$mkt_hero_icon  = 'fas fa-history';
$mkt_hero_badge = 'Data Funnel (Otomatis dari Daily Activity)';
include __DIR__ . '/_ui_theme.php';

$funnelBadges = [
    'HOT'         => 'badge-danger',
    'WARM'        => 'badge-warning',
    'COOL'        => 'badge-info',
    'HOLD'        => 'badge-dark',
    'CLOSED-WON'  => 'badge-success',
    'CLOSED-LOST' => 'badge-secondary',
];
$namaBulanShort = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
$fmtTgl = function ($d) use ($namaBulanShort) {
    if (!$d || !preg_match('/^\d{4}-\d{2}-\d{2}/', (string)$d)) return '-';
    $ts = strtotime(substr((string)$d, 0, 10));
    return $ts ? (date('j', $ts) . ' ' . $namaBulanShort[(int)date('n', $ts)] . ' ' . date('Y', $ts)) : '-';
};

// Kelompokkan seluruh riwayat aktivitas per Customer / RS (1 RS = 1 baris ringkas + expandable timeline story)
$groupedRs = [];
foreach (($rows ?? []) as $a) {
    $pid = (int)($a['prospect_id'] ?? 0);
    $key = 'rs_' . $pid;
    $items = !empty($a['items']) ? $a['items'] : [[
        'opportunity_id'         => $a['opportunity_id'],
        'opportunity_code'       => '',
        'nama_produk'            => $a['produk_topik'] ?: '-',
        'prev_funnel_status'     => '',
        'funnel_status'          => $a['lead_status'] ?: '-',
        'current_opp_status'     => $a['lead_status'] ?: '-',
        'qty'                    => 0,
        'uom'                    => 'unit',
        'opportunity_value'      => 0,
        'closing_probability'    => 0,
        'expected_closing_month' => $a['expected_closing_month'] ?? '',
        'lost_reason_code'       => '',
        'lost_description'       => '',
        'current_owner_nama'     => $a['activity_owner_nama'],
        'current_owner_id'       => $a['activity_owner_id'],
    ]];
    $a['_items'] = $items;

    if (!isset($groupedRs[$key])) {
        $groupedRs[$key] = [
            'prospect_id'      => $pid,
            'prospect_code'    => $a['prospect_code'] ?: '-',
            'prospect_nama'    => $a['prospect_nama'] ?: '-',
            'nama_provinsi'    => $a['nama_provinsi'] ?: '-',
            'pics'             => [],
            'marketers'        => [],
            'last_date'        => (string)($a['actual_date'] ?? ''),
            'last_next_action' => '',
            'last_next_date'   => '',
            'products'         => [],
            'activities'       => [],
        ];
    }
    $picName = trim((string)($a['pic_master_nama'] ?: ($a['actual_pic_name'] ?? '')));
    if ($picName !== '' && !in_array($picName, $groupedRs[$key]['pics'], true)) {
        $groupedRs[$key]['pics'][] = $picName;
    }
    $mktName = trim((string)($a['activity_owner_nama'] ?? ''));
    if ($mktName !== '' && !in_array($mktName, $groupedRs[$key]['marketers'], true)) {
        $groupedRs[$key]['marketers'][] = $mktName;
    }
    if ($groupedRs[$key]['last_next_action'] === '' && trim((string)($a['next_action'] ?? '')) !== '') {
        $groupedRs[$key]['last_next_action'] = trim((string)$a['next_action']);
        $groupedRs[$key]['last_next_date']   = (string)($a['next_followup_date'] ?? '');
    }
    foreach ($items as $it) {
        $pName = trim((string)($it['nama_produk'] ?? ''));
        if ($pName === '' || $pName === '-') continue;
        $oppKey = !empty($it['opportunity_id']) ? ('op_' . (int)$it['opportunity_id']) : ('pr_' . strtolower($pName));
        if (!isset($groupedRs[$key]['products'][$oppKey])) {
            $curSt = strtoupper(trim((string)($it['current_opp_status'] ?: ($it['funnel_status'] ?: '-'))));
            $groupedRs[$key]['products'][$oppKey] = [
                'opportunity_id'   => !empty($it['opportunity_id']) ? (int)$it['opportunity_id'] : null,
                'opportunity_code' => (string)($it['opportunity_code'] ?? ''),
                'nama_produk'      => $pName,
                'status'           => $curSt,
                'value'            => (float)($it['opportunity_value'] ?? 0),
                'owner'            => (string)($it['current_owner_nama'] ?: $mktName),
            ];
        }
    }
    $groupedRs[$key]['activities'][] = $a;
}
?>
<style>
.fn-rs-row {
    cursor: pointer;
    transition: background-color 0.14s ease;
}
.fn-rs-row:hover { background-color: #f8fbff !important; }
.fn-rs-row.is-open { background-color: #eff6ff !important; }
.fn-rs-row.is-open .fn-chevron { transform: rotate(90deg); color: #1d4ed8; }
.fn-chevron {
    display: inline-block;
    transition: transform 0.18s ease;
    color: #64748b;
    font-size: 12px;
}
.fn-prod-chip {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    padding: 4px 8px;
    border-radius: 7px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    margin-bottom: 4px;
    font-size: 12px;
}
.fn-prod-chip:last-child { margin-bottom: 0; }
.fn-drawer-cell {
    background: #f8fafc !important;
    padding: 14px 18px 16px 36px !important;
    border-top: none !important;
}
.fn-timeline {
    position: relative;
    padding-left: 22px;
}
.fn-timeline::before {
    content: '';
    position: absolute;
    left: 6px;
    top: 8px;
    bottom: 8px;
    width: 2px;
    background: #cbd5e1;
}
.fn-story-card {
    position: relative;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 11px 14px;
    margin-bottom: 10px;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
}
.fn-story-card:last-child { margin-bottom: 0; }
.fn-story-dot {
    position: absolute;
    left: -21px;
    top: 14px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #2563eb;
    border: 2px solid #ffffff;
    box-shadow: 0 0 0 2px #bfdbfe;
}
.fn-story-quote {
    background: #f8fafc;
    border-left: 3px solid #2563eb;
    border-radius: 0 6px 6px 0;
    padding: 7px 11px;
    margin: 8px 0;
    font-size: 12.5px;
    color: #0f172a;
    white-space: pre-line;
    word-break: break-word;
    line-height: 1.4;
}
.fn-item-strip {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 6px 10px;
    border: 1px solid #edf2f7;
    border-radius: 8px;
    background: #fcfdff;
    margin-top: 6px;
    font-size: 12px;
}
</style>

<!-- FILTER BAR -->
<div class="card mb-3">
    <div class="card-body py-3">
        <form method="get" class="form-row align-items-end">
            <div class="col-md-1 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Tahun</label>
                <select name="tahun" class="form-control form-control-sm">
                    <option value="0" <?= (int)$tahun === 0 ? 'selected' : '' ?>>Semua</option>
                    <?php for ($y = (int)date('Y') - 1; $y <= (int)date('Y') + 2; $y++): ?>
                        <option value="<?= $y ?>" <?= $y === (int)$tahun ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Bulan</label>
                <select name="bulan" class="form-control form-control-sm">
                    <option value="0" <?= (int)$bulan === 0 ? 'selected' : '' ?>>Semua Bulan</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m === (int)$bulan ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Wilayah (Provinsi)</label>
                <select name="provinsi" class="form-control form-control-sm">
                    <option value="">Semua Provinsi</option>
                    <?php foreach ($provinces as $pv): ?>
                        <option value="<?= htmlspecialchars($pv['kode']) ?>" <?= ($provinsi_filter ?? '') === $pv['kode'] ? 'selected' : '' ?>><?= htmlspecialchars($pv['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Customer / RS / Klinik</label>
                <select name="prospect_id" class="form-control form-control-sm select2-funnel">
                    <option value="">Semua Customer</option>
                    <?php if (!empty($selected_prospect_opt)): ?>
                        <option value="<?= (int)$selected_prospect_opt['id'] ?>" selected><?= htmlspecialchars($selected_prospect_opt['namacaloncustomer']) ?> (<?= htmlspecialchars($selected_prospect_opt['nama_provinsi'] ?: '-') ?>)</option>
                    <?php endif; ?>
                </select>
            </div>
            <?php if ($is_manager): ?>
            <div class="col-md-2 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Marketing</label>
                <select name="marketing_id" class="form-control form-control-sm">
                    <option value="0">Semua Marketing</option>
                    <?php foreach ($marketing_users as $mu): ?>
                        <option value="<?= (int)$mu['pengguna_id'] ?>" <?= (int)$marketing_filter === (int)$mu['pengguna_id'] ? 'selected' : '' ?>><?= htmlspecialchars($mu['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-md-2 d-flex flex-wrap" style="gap: 5px;">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
                <a href="<?= base_url('marketing_pipeline/funnel') ?>" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="fas fa-undo"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- TABEL RIWAYAT AKTIVITAS FUNNEL -->
<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
        <div>
            <h6 class="font-weight-bold mb-0">
                <i class="fas fa-database text-primary mr-1"></i> Database Riwayat Aktivitas Funnel Marketing
                <span class="badge badge-light border ml-1"><?= count($groupedRs) ?> RS &bull; <?= count($rows) ?> Aktivitas</span>
            </h6>
            <small class="text-muted">1 baris untuk 1 RS/Customer — klik baris RS atau tombol <strong>Lihat Story</strong> untuk membuka seluruh timeline aktivitas marketingnya.</small>
        </div>
        <div class="d-flex flex-wrap" style="gap: 6px;">
            <?php if (!empty($groupedRs)): ?>
                <button type="button" class="btn btn-sm btn-outline-primary" id="btnToggleAllStories" data-expanded="0">
                    <i class="fas fa-stream mr-1"></i> Buka Semua Story
                </button>
            <?php endif; ?>
            <a href="<?= base_url('marketing_plan/daily') ?>" class="btn btn-sm btn-success"><i class="fas fa-plus mr-1"></i> Input via Daily Activity</a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th style="width: 44px;" class="text-center">#</th>
                        <th style="min-width: 220px;">Customer / RS &amp; Wilayah</th>
                        <th style="min-width: 155px;">Marketing &amp; Update</th>
                        <th style="min-width: 280px;">Produk Opportunity &amp; Status Terkini</th>
                        <th style="min-width: 170px;">Next Action Terakhir</th>
                        <th style="width: 145px;" class="text-right">Story &amp; Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($groupedRs)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-5">Belum ada riwayat aktivitas funnel pada filter ini.</td></tr>
                <?php else:
                    $rsNum = 0;
                    foreach ($groupedRs as $grp):
                        $rsNum++;
                        $rsKey      = 'rs_panel_' . (int)$grp['prospect_id'] . '_' . $rsNum;
                        $actCount   = count($grp['activities']);
                        $autoOpen   = ($rsNum === 1 || !empty($prospect_filter));
                ?>
                    <tr class="fn-rs-row <?= $autoOpen ? 'is-open' : '' ?>" data-target="#<?= $rsKey ?>">
                        <td class="text-center align-middle">
                            <i class="fas fa-chevron-right fn-chevron mr-1"></i>
                            <span class="small font-weight-bold text-muted"><?= $rsNum ?></span>
                        </td>
                        <td class="align-middle">
                            <div class="font-weight-bold text-dark" style="font-size: 13.5px; line-height: 1.3;">
                                <?= htmlspecialchars($grp['prospect_nama']) ?>
                            </div>
                            <div class="small mt-1">
                                <span class="badge badge-light border text-dark"><?= htmlspecialchars($grp['nama_provinsi']) ?></span>
                                <span class="text-muted ml-1"><?= htmlspecialchars($grp['prospect_code']) ?></span>
                            </div>
                            <?php if (!empty($grp['pics'])): ?>
                                <div class="small text-muted mt-1"><i class="far fa-user mr-1"></i>PIC: <?= htmlspecialchars(implode(', ', $grp['pics'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="align-middle small">
                            <div class="font-weight-bold text-dark"><?= htmlspecialchars(implode(', ', $grp['marketers']) ?: '-') ?></div>
                            <div class="text-muted mt-1"><i class="far fa-clock mr-1"></i><?= $fmtTgl($grp['last_date']) ?></div>
                            <span class="badge badge-primary mt-1"><?= $actCount ?> Review Story</span>
                        </td>
                        <td class="align-middle">
                            <?php if (empty($grp['products'])): ?>
                                <span class="text-muted small">Belum ada produk opportunity</span>
                            <?php else: foreach ($grp['products'] as $pr): ?>
                                <div class="fn-prod-chip">
                                    <div style="min-width: 0; flex: 1;">
                                        <span class="font-weight-bold text-dark"><?= htmlspecialchars($pr['nama_produk']) ?></span>
                                        <?php if (!empty($pr['opportunity_code'])): ?>
                                            <code class="ml-1 small"><?= htmlspecialchars($pr['opportunity_code']) ?></code>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-nowrap">
                                        <span class="badge <?= $funnelBadges[$pr['status']] ?? 'badge-secondary' ?>"><?= htmlspecialchars($pr['status']) ?></span>
                                        <?php if ($pr['value'] > 0): ?>
                                            <strong class="ml-1 text-dark">Rp <?= number_format($pr['value'], 0, ',', '.') ?></strong>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; endif; ?>
                        </td>
                        <td class="align-middle small">
                            <?php if ($grp['last_next_action'] !== ''): ?>
                                <div class="font-weight-bold text-dark"><?= htmlspecialchars($grp['last_next_action']) ?></div>
                                <?php if ($grp['last_next_date'] !== ''): ?>
                                    <div class="text-muted"><i class="far fa-calendar mr-1"></i><?= $fmtTgl($grp['last_next_date']) ?></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="align-middle text-right text-nowrap" onclick="event.stopPropagation()">
                            <button type="button" class="btn btn-xs <?= $autoOpen ? 'btn-primary' : 'btn-outline-primary' ?> fn-toggle-btn mb-1" data-target="#<?= $rsKey ?>" data-count="<?= $actCount ?>">
                                <i class="fas fa-history mr-1"></i><span class="fn-btn-lbl"><?= $autoOpen ? 'Tutup Story' : ('Lihat Story (' . $actCount . ')') ?></span>
                            </button>
                            <a href="<?= base_url('marketing_pipeline/prospect_360/' . (int)$grp['prospect_id']) ?>" class="btn btn-xs btn-light border mb-1" title="Buka Profil Customer 360">
                                <i class="fas fa-external-link-alt"></i>
                            </a>
                        </td>
                    </tr>

                    <!-- EXPANDABLE TIMELINE REVIEW STORY MARKETING UNTUK RS INI -->
                    <tr id="<?= $rsKey ?>" class="fn-drawer-row <?= $autoOpen ? '' : 'd-none' ?>">
                        <td colspan="6" class="fn-drawer-cell">
                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                                <div class="small font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.4px;">
                                    <i class="fas fa-stream mr-1"></i> Review Story Marketing &mdash; <?= htmlspecialchars($grp['prospect_nama']) ?> (<?= $actCount ?> Aktivitas)
                                </div>
                                <a href="<?= base_url('marketing_pipeline/prospect_360/' . (int)$grp['prospect_id']) ?>" class="small font-weight-bold">
                                    Lihat Profil Customer 360&deg; <i class="fas fa-arrow-right ml-1"></i>
                                </a>
                            </div>

                            <div class="fn-timeline">
                                <?php foreach ($grp['activities'] as $a): ?>
                                <div class="fn-story-card">
                                    <span class="fn-story-dot"></span>
                                    <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 6px;">
                                        <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                                            <strong class="text-dark" style="font-size: 13px;"><?= $fmtTgl($a['actual_date']) ?></strong>
                                            <code><?= htmlspecialchars($a['activity_code']) ?></code>
                                            <span class="badge badge-primary"><?= htmlspecialchars($a['execution_category']) ?></span>
                                            <span class="badge badge-info"><?= htmlspecialchars($a['activity_type']) ?></span>
                                            <?php if (!empty($a['reschedule_date'])): ?>
                                                <span class="badge badge-warning"><i class="fas fa-calendar-alt mr-1"></i>Resched: <?= $fmtTgl($a['reschedule_date']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="small text-muted">
                                            <i class="fas fa-user-tie mr-1 text-primary"></i><strong><?= htmlspecialchars($a['activity_owner_nama'] ?: '-') ?></strong>
                                            <?php if (!empty($a['pic_master_nama']) || !empty($a['actual_pic_name'])): ?>
                                                &bull; PIC: <?= htmlspecialchars($a['pic_master_nama'] ?: $a['actual_pic_name']) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Isi Story / Respon Customer -->
                                    <div class="fn-story-quote">
                                        <?= htmlspecialchars((string)($a['result_summary'] ?: '-')) ?>
                                    </div>

                                    <!-- Produk yang dilaporkan di aktivitas ini -->
                                    <?php foreach ($a['_items'] as $it):
                                        $st    = strtoupper((string)($it['funnel_status'] ?: '-'));
                                        $prev  = strtoupper((string)($it['prev_funnel_status'] ?: ''));
                                        $curSt = strtoupper((string)($it['current_opp_status'] ?? ''));
                                    ?>
                                    <div class="fn-item-strip">
                                        <div style="min-width: 0; flex: 1;">
                                            <strong class="text-dark"><?= htmlspecialchars($it['nama_produk']) ?></strong>
                                            <?php if (!empty($it['opportunity_id'])): ?>
                                                <a href="<?= base_url('marketing_pipeline/detail/' . (int)$it['opportunity_id']) ?>" class="ml-1"><code><?= htmlspecialchars($it['opportunity_code'] ?: ('OP-' . $it['opportunity_id'])) ?></code></a>
                                            <?php endif; ?>
                                            <span class="badge <?= $funnelBadges[$st] ?? 'badge-secondary' ?> ml-1">
                                                <?= ($prev !== '' && $prev !== $st) ? (htmlspecialchars($prev) . ' &rarr; ') : '' ?><?= htmlspecialchars($st) ?>
                                            </span>
                                            <?php if ($curSt !== '' && $curSt !== '-' && $curSt !== $st): ?>
                                                <span class="badge <?= $funnelBadges[$curSt] ?? 'badge-secondary' ?> ml-1" title="Status Opportunity saat ini">Kini: <?= htmlspecialchars($curSt) ?></span>
                                            <?php endif; ?>
                                            <?php if ($st === 'CLOSED-LOST' && !empty($it['lost_reason_code'])): ?>
                                                <div class="small text-danger mt-1"><i class="fas fa-times-circle mr-1"></i>Alasan Lost: <?= htmlspecialchars($it['lost_reason_code']) ?><?= (!empty($it['lost_description']) && $it['lost_description'] !== $it['lost_reason_code']) ? (' — ' . htmlspecialchars($it['lost_description'])) : '' ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($it['current_owner_nama']) && $it['current_owner_nama'] !== $a['activity_owner_nama']): ?>
                                                <div class="small text-primary mt-1"><i class="fas fa-exchange-alt mr-1"></i>Owner kini: <strong><?= htmlspecialchars($it['current_owner_nama']) ?></strong></div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center text-nowrap" style="gap: 10px;">
                                            <?php if ((float)$it['qty'] > 0): ?>
                                                <span class="text-muted">Qty: <strong class="text-dark"><?= number_format((float)$it['qty'], 0) ?> <?= htmlspecialchars($it['uom'] ?: 'unit') ?></strong></span>
                                            <?php endif; ?>
                                            <span class="font-weight-bold text-dark">Rp <?= number_format((float)$it['opportunity_value'], 0, ',', '.') ?></span>
                                            <span class="text-muted">Peluang: <strong><?= number_format((float)$it['closing_probability'], 0) ?>%</strong></span>
                                            <?php if (!empty($it['expected_closing_month'])): ?>
                                                <span class="text-muted">Exp: <strong><?= htmlspecialchars($it['expected_closing_month']) ?></strong></span>
                                            <?php endif; ?>
                                            <?php if ($can_transfer && !empty($it['opportunity_id'])): ?>
                                                <button type="button" class="btn btn-xs btn-outline-primary btn-gm-transfer"
                                                    data-opp-id="<?= (int)$it['opportunity_id'] ?>"
                                                    data-produk="<?= htmlspecialchars($it['nama_produk']) ?>"
                                                    data-rs="<?= htmlspecialchars($grp['prospect_nama']) ?>"
                                                    data-owner="<?= htmlspecialchars($it['current_owner_nama'] ?: '-') ?>">
                                                    <i class="fas fa-exchange-alt mr-1"></i> Transfer
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>

                                    <!-- Footer Metadata: Output, Next Action, Kompetitor, Modality, GDrive -->
                                    <div class="d-flex flex-wrap align-items-center justify-content-between small text-muted mt-2 pt-2 border-top" style="gap: 8px;">
                                        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                            <?php if (!empty($a['output_tags'])): ?>
                                                <span><i class="fas fa-tags text-primary mr-1"></i><?= htmlspecialchars($a['output_tags']) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($a['next_action'])): ?>
                                                <span class="text-dark"><strong>Next:</strong> <?= htmlspecialchars($a['next_action']) ?><?= !empty($a['next_followup_date']) ? (' (' . $fmtTgl($a['next_followup_date']) . ')') : '' ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
                                            <?php if (!empty($a['competitor_name'])): ?>
                                                <span><i class="fas fa-chess-knight text-warning mr-1"></i><?= htmlspecialchars($a['competitor_name']) ?><?= (float)$a['competitor_value'] > 0 ? (' (Rp ' . number_format((float)$a['competitor_value'], 0, ',', '.') . ')') : '' ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($a['added_modality_label'])): ?>
                                                <span class="text-info"><i class="fas fa-microscope mr-1"></i><?= htmlspecialchars($a['added_modality_label']) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($a['gdrive_link'])): ?>
                                                <a href="<?= htmlspecialchars($a['gdrive_link']) ?>" target="_blank" rel="noopener" class="text-success font-weight-bold"><i class="fab fa-google-drive mr-1"></i>Link GDrive</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TRANSFER FUNNEL LANGSUNG OLEH GM -->
<?php if ($can_transfer): ?>
<div class="modal fade" id="modalGmTransfer" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formGmTransfer">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-exchange-alt mr-1"></i> Transfer Funnel ke Marketing Lain</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border small">
                        Transfer akan memindahkan kepemilikan prospek/produk ke marketing pengganti untuk <strong>melanjutkan buku kerja</strong> tanpa menghapus riwayat histori sebelumnya &amp; mencegah duplikasi customer.
                    </div>
                    <input type="hidden" name="opportunity_id" id="trOppId">
                    <div class="small mb-3">
                        Customer: <strong id="trRsName">-</strong><br>
                        Produk: <strong id="trProdName">-</strong><br>
                        Owner Saat Ini: <strong id="trOldOwner">-</strong>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Transfer ke Marketing Baru <span class="text-danger">*</span></label>
                        <select name="new_owner_id" class="form-control" required>
                            <option value="">-- Pilih Marketing Pengganti --</option>
                            <?php foreach ($marketing_users as $mu): ?>
                                <option value="<?= (int)$mu['pengguna_id'] ?>"><?= htmlspecialchars($mu['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Tanggal Efektif</label>
                        <input type="date" name="effective_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Alasan Transfer <span class="text-danger">*</span></label>
                        <textarea name="reason" rows="2" class="form-control" required placeholder="Contoh: Marketing sebelumnya resign / tidak produktif"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-check mr-1"></i> Proses Transfer</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
</div><!-- /.mkt-v2 -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.jQuery && $.fn.select2) {
        $('.select2-funnel').select2({
            width: '100%',
            placeholder: 'Semua Customer (ketik untuk cari)',
            allowClear: true,
            ajax: {
                url: '<?= base_url('marketing_plan/search_prospects') ?>',
                dataType: 'json',
                delay: 200,
                data: params => ({ q: params.term || '', page: params.page || 1 }),
                processResults: data => data || { results: [] },
                cache: true
            }
        });
    }
    function setRsDrawerState(targetSel, open) {
        const $drawer = $(targetSel);
        const $row = $('.fn-rs-row[data-target="' + targetSel + '"]');
        const $btn = $row.find('.fn-toggle-btn');
        const cnt  = $btn.data('count') || 0;
        $drawer.toggleClass('d-none', !open);
        $row.toggleClass('is-open', open);
        $btn.toggleClass('btn-primary', open).toggleClass('btn-outline-primary', !open);
        $btn.find('.fn-btn-lbl').text(open ? 'Tutup Story' : ('Lihat Story (' + cnt + ')'));
    }

    $(document).on('click', '.fn-rs-row, .fn-toggle-btn', function() {
        const target = $(this).data('target');
        if (!target) return;
        const isCurrentlyOpen = !$(target).hasClass('d-none');
        setRsDrawerState(target, !isCurrentlyOpen);
    });

    $('#btnToggleAllStories').on('click', function() {
        const expand = $(this).attr('data-expanded') !== '1';
        $('.fn-rs-row').each(function() {
            setRsDrawerState($(this).data('target'), expand);
        });
        $(this).attr('data-expanded', expand ? '1' : '0')
            .html(expand ? '<i class="fas fa-compress-alt mr-1"></i> Tutup Semua Story' : '<i class="fas fa-stream mr-1"></i> Buka Semua Story');
    });

    $(document).on('click', '.btn-gm-transfer', function() {
        $('#trOppId').val($(this).data('opp-id'));
        $('#trRsName').text($(this).data('rs'));
        $('#trProdName').text($(this).data('produk'));
        $('#trOldOwner').text($(this).data('owner'));
        $('#modalGmTransfer').modal('show');
    });
    $('#formGmTransfer').on('submit', function(e) {
        e.preventDefault();
        $.post('<?= base_url('marketing_plan/direct_transfer') ?>', $(this).serialize(), function(res) {
            Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => {
                if (res.status === 'success') location.reload();
            });
        }, 'json');
    });
});
</script>
