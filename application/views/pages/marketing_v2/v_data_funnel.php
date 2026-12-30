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

// Kelompokkan seluruh riwayat aktivitas per Customer / RS (1 baris per RS + modal tabel riwayat bergaya Tracking Piutang)
$groupedRs = [];
foreach (($rows ?? []) as $a) {
    $pid = (int)($a['prospect_id'] ?? 0);
    $key = 'rs_' . $pid;
    $items = !empty($a['items']) ? $a['items'] : [[
        'opportunity_id'         => $a['opportunity_id'],
        'opportunity_code'       => $a['opportunity_code'] ?? '',
        'nama_produk'            => $a['produk_topik'] ?: '-',
        'prev_funnel_status'     => '',
        'funnel_status'          => $a['lead_status'] ?: '-',
        'current_opp_status'     => $a['opp_funnel_status'] ?: ($a['lead_status'] ?: '-'),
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

    if (!isset($groupedRs[$key])) {
        $groupedRs[$key] = [
            'key'              => $key,
            'prospect_id'      => $pid,
            'prospect_code'    => $a['prospect_code'] ?: '-',
            'prospect_nama'    => trim((string)($a['prospect_nama'] ?: '-')),
            'nama_provinsi'    => $a['nama_provinsi'] ?: '-',
            'pics'             => [],
            'marketers'        => [],
            'last_date'        => (string)($a['actual_date'] ?? ''),
            'last_next_action' => '',
            'last_next_date'   => '',
            'products'         => [],
            'total_active_val' => 0.0,
            'total_all_val'    => 0.0,
            'act_count'        => 0,
            'history_rows'     => [],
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
    $groupedRs[$key]['act_count']++;

    foreach ($items as $it) {
        $pName = trim((string)($it['nama_produk'] ?? ''));
        $curSt = strtoupper(trim((string)($it['current_opp_status'] ?: ($it['funnel_status'] ?: '-'))));
        $val   = (float)($it['opportunity_value'] ?? 0);
        if ($pName !== '' && $pName !== '-') {
            $oppKey = !empty($it['opportunity_id']) ? ('op_' . (int)$it['opportunity_id']) : ('pr_' . strtolower($pName));
            if (!isset($groupedRs[$key]['products'][$oppKey])) {
                $groupedRs[$key]['products'][$oppKey] = [
                    'opportunity_id'   => !empty($it['opportunity_id']) ? (int)$it['opportunity_id'] : null,
                    'opportunity_code' => (string)($it['opportunity_code'] ?? ''),
                    'nama_produk'      => $pName,
                    'status'           => $curSt,
                    'qty'              => (float)($it['qty'] ?? 0),
                    'uom'              => (string)($it['uom'] ?: 'unit'),
                    'value'            => $val,
                    'owner'            => (string)($it['current_owner_nama'] ?: $mktName),
                ];
                $groupedRs[$key]['total_all_val'] += $val;
                if (in_array($curSt, ['WARM', 'HOT'], true)) {
                    $groupedRs[$key]['total_active_val'] += $val;
                }
            }
        }

        // Flatten 1 baris riwayat per item produk yang dilaporkan di Daily Activity (agar tabel modal rapi & bisa dipagination)
        $groupedRs[$key]['history_rows'][] = [
            'activity_id'            => (int)($a['id'] ?? 0),
            'activity_code'          => (string)($a['activity_code'] ?? ''),
            'actual_date'            => (string)($a['actual_date'] ?? ''),
            'reschedule_date'        => (string)($a['reschedule_date'] ?? ''),
            'execution_category'     => (string)($a['execution_category'] ?? ''),
            'activity_type'          => (string)($a['activity_type'] ?? ''),
            'activity_owner_nama'    => $mktName ?: '-',
            'pic_nama'               => $picName ?: '-',
            'result_summary'         => (string)($a['result_summary'] ?? ''),
            'output_tags'            => (string)($a['output_tags'] ?? ''),
            'next_action'            => (string)($a['next_action'] ?? ''),
            'next_followup_date'     => (string)($a['next_followup_date'] ?? ''),
            'competitor_name'        => (string)($a['competitor_name'] ?? ''),
            'competitor_value'       => (float)($a['competitor_value'] ?? 0),
            'added_modality_label'   => (string)($a['added_modality_label'] ?? ''),
            'gdrive_link'            => (string)($a['gdrive_link'] ?? ''),
            'verification_status'    => (string)($a['verification_status'] ?? 'Submitted'),
            'verifier_nama'          => (string)($a['verifier_nama'] ?? ''),
            'verification_notes'     => (string)($a['verification_notes'] ?? ''),
            'verified_at'            => (string)($a['verified_at'] ?? ''),
            'opportunity_id'         => !empty($it['opportunity_id']) ? (int)$it['opportunity_id'] : null,
            'opportunity_code'       => (string)($it['opportunity_code'] ?? ''),
            'nama_produk'            => $pName ?: '-',
            'qty'                    => (float)($it['qty'] ?? 0),
            'uom'                    => (string)($it['uom'] ?: 'unit'),
            'prev_funnel_status'     => strtoupper(trim((string)($it['prev_funnel_status'] ?? ''))),
            'funnel_status'          => strtoupper(trim((string)($it['funnel_status'] ?: '-'))),
            'current_opp_status'     => $curSt,
            'opportunity_value'      => $val,
            'closing_probability'    => (float)($it['closing_probability'] ?? 0),
            'expected_closing_month' => (string)($it['expected_closing_month'] ?? ''),
            'lost_reason_code'       => (string)($it['lost_reason_code'] ?? ''),
            'lost_description'       => (string)($it['lost_description'] ?? ''),
            'current_owner_nama'     => (string)($it['current_owner_nama'] ?: $mktName),
        ];
    }
}
?>
<style>
.fn-prod-chip {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    padding: 4px 8px;
    border-radius: 7px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    margin-bottom: 4px;
    font-size: 12px;
}
.fn-prod-chip:last-child { margin-bottom: 0; }
.fn-summary-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 14px;
    font-size: 12.5px;
}
.fn-summary-box .fn-sum-lbl {
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    margin-bottom: 3px;
}
#modalFunnelHistory .modal-dialog {
    max-width: 1240px;
}
#tblFunnelStory thead th {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    white-space: nowrap;
}
#tblFunnelStory tbody td {
    font-size: 12.5px;
    vertical-align: top;
}
.fn-resp-text {
    white-space: pre-line;
    word-break: break-word;
    line-height: 1.4;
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

<!-- TABEL UTAMA: 1 BARIS PER RS / CUSTOMER -->
<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
        <div>
            <h6 class="font-weight-bold mb-0">
                <i class="fas fa-database text-primary mr-1"></i> Database Riwayat Aktivitas Funnel Marketing
                <span class="badge badge-light border ml-1"><?= count($groupedRs) ?> RS &bull; <?= count($rows) ?> Update Daily</span>
            </h6>
            <small class="text-muted">1 baris untuk 1 RS/Customer. Klik <strong>Riwayat / Kelola</strong> untuk melihat seluruh tabel update daily, status approval GM, cetak riwayat &amp; Transfer Funnel.</small>
        </div>
        <a href="<?= base_url('marketing_plan/daily') ?>" class="btn btn-sm btn-success"><i class="fas fa-plus mr-1"></i> Input via Daily Activity</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="tblFunnelRs" class="table table-hover table-bordered table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th style="width: 40px;" class="text-center">No</th>
                        <th style="min-width: 210px;">Customer / RS &amp; Wilayah</th>
                        <th style="min-width: 150px;">Marketing &amp; Update</th>
                        <th style="min-width: 270px;">Unit / Produk &amp; Status Funnel Terkini</th>
                        <th style="min-width: 160px;">Next Action Terakhir</th>
                        <th style="width: 155px;" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($groupedRs)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-5">Belum ada riwayat aktivitas funnel pada filter ini.</td></tr>
                <?php else:
                    $no = 0;
                    foreach ($groupedRs as $grp):
                        $no++;
                ?>
                    <tr>
                        <td class="text-center font-weight-bold text-muted"><?= $no ?></td>
                        <td>
                            <div class="font-weight-bold text-dark" style="font-size: 13px; line-height: 1.3;">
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
                        <td class="small">
                            <div class="font-weight-bold text-dark"><?= htmlspecialchars(implode(', ', $grp['marketers']) ?: '-') ?></div>
                            <div class="text-muted mt-1"><i class="far fa-clock mr-1"></i><?= $fmtTgl($grp['last_date']) ?></div>
                            <span class="badge badge-primary mt-1"><?= count($grp['history_rows']) ?> Riwayat Update</span>
                        </td>
                        <td>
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
                        <td class="small">
                            <?php if ($grp['last_next_action'] !== ''): ?>
                                <div class="font-weight-bold text-dark"><?= htmlspecialchars($grp['last_next_action']) ?></div>
                                <?php if ($grp['last_next_date'] !== ''): ?>
                                    <div class="text-muted"><i class="far fa-calendar mr-1"></i><?= $fmtTgl($grp['last_next_date']) ?></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right text-nowrap">
                            <button type="button" class="btn btn-xs btn-primary btn-open-rs-modal" data-rs-key="<?= htmlspecialchars($grp['key']) ?>">
                                <i class="fas fa-folder-open mr-1"></i> Riwayat (<?= count($grp['history_rows']) ?>)
                            </button>
                            <a href="<?= base_url('marketing_pipeline/prospect_360/' . (int)$grp['prospect_id']) ?>" class="btn btn-xs btn-light ml-1" title="Buka Profil Customer 360">
                                <i class="fas fa-external-link-alt"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL RIWAYAT FUNNEL PER RS (GAYA TRACKING PIUTANG: TABEL PAGINATED + CETAK + TRANSFER GM) -->
<div class="modal fade" id="modalFunnelHistory" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-light align-items-center">
                <div>
                    <h5 class="modal-title font-weight-bold mb-0 text-dark" id="fnMdlTitle">Riwayat Funnel Customer</h5>
                    <small class="text-muted" id="fnMdlSub">-</small>
                </div>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnPrintRsHistory">
                        <i class="fas fa-print mr-1"></i> Cetak Riwayat
                    </button>
                    <button type="button" class="close ml-1" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
            </div>
            <div class="modal-body">
                <!-- Info Ringkas 4 Kolom (Gaya Tracking Piutang) -->
                <div class="row fn-summary-box mb-3 mx-0">
                    <div class="col-md-3 mb-2 mb-md-0">
                        <div class="fn-sum-lbl">Customer &amp; PIC</div>
                        <div id="fnInfoCustomer" class="font-weight-bold text-dark">-</div>
                        <div id="fnInfoPic" class="small text-muted">-</div>
                    </div>
                    <div class="col-md-3 mb-2 mb-md-0">
                        <div class="fn-sum-lbl">Marketing &amp; Update Terakhir</div>
                        <div id="fnInfoMarketing" class="font-weight-bold text-dark">-</div>
                        <div id="fnInfoLastDate" class="small text-muted">-</div>
                    </div>
                    <div class="col-md-3 mb-2 mb-md-0">
                        <div class="fn-sum-lbl">Unit / Produk Opportunity</div>
                        <div id="fnInfoProdCount" class="font-weight-bold text-dark">-</div>
                        <div id="fnInfoProdBadges" class="mt-1"></div>
                    </div>
                    <div class="col-md-3">
                        <div class="fn-sum-lbl">Nilai Pipeline Aktif (WARM+HOT)</div>
                        <div id="fnInfoActiveVal" class="font-weight-bold text-primary" style="font-size: 15px;">Rp 0</div>
                        <div id="fnInfoAllVal" class="small text-muted">Total tercatat: Rp 0</div>
                    </div>
                </div>

                <!-- Tabs -->
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active font-weight-bold" data-toggle="tab" href="#tabFnRiwayat" role="tab">
                            <i class="fas fa-table mr-1"></i> Riwayat Update Daily <span class="badge badge-primary ml-1" id="fnCntRiwayat">0</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link font-weight-bold" data-toggle="tab" href="#tabFnProduk" role="tab">
                            <i class="fas fa-boxes mr-1"></i> Produk Opportunity &amp; Transfer GM <span class="badge badge-secondary ml-1" id="fnCntProduk">0</span>
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- TAB 1: TABEL RIWAYAT UPDATE DAILY (PAGINATED 1,2,3... + SEARCH + CETAK) -->
                    <div class="tab-pane fade show active" id="tabFnRiwayat" role="tabpanel">
                        <div class="table-responsive">
                            <table id="tblFunnelStory" class="table table-bordered table-hover table-sm w-100">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width: 130px;">Tgl Update &amp; Aktivitas</th>
                                        <th style="min-width: 195px;">Nama Unit / Produk &amp; Nilai</th>
                                        <th style="min-width: 230px;">Respon Customer, Output &amp; Next Action</th>
                                        <th style="width: 130px;" class="text-center">Status Funnel</th>
                                        <th style="width: 135px;">Diinput Oleh</th>
                                        <th style="width: 165px;">Status Approval GM</th>
                                    </tr>
                                </thead>
                                <tbody id="tblFunnelStoryBody"></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 2: DAFTAR PRODUK OPPORTUNITY & TRANSFER GM -->
                    <div class="tab-pane fade" id="tabFnProduk" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-sm mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Unit / Produk Opportunity</th>
                                        <th class="text-center">Status Terkini</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-right">Nilai Opportunity</th>
                                        <th>Marketing Owner</th>
                                        <th class="text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="tblFunnelProdBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light d-flex justify-content-between">
                <a href="#" id="fnLink360" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-external-link-alt mr-1"></i> Buka Profil Customer 360&deg;
                </a>
                <div>
                    <button type="button" class="btn btn-sm btn-primary mr-1" id="btnPrintRsHistoryFoot">
                        <i class="fas fa-print mr-1"></i> Cetak Tabel Riwayat
                    </button>
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Tutup</button>
                </div>
            </div>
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
    const rsGroups     = <?= json_encode($groupedRs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const canTransfer  = <?= !empty($can_transfer) ? 'true' : 'false' ?>;
    const baseDetail   = '<?= base_url('marketing_pipeline/detail/') ?>';
    const base360      = '<?= base_url('marketing_pipeline/prospect_360/') ?>';
    const bulanShort   = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    const fmtRp = v => 'Rp ' + Math.round(Number(v || 0)).toLocaleString('id-ID');
    const fmtTgl = s => {
        if (!s || !/^\d{4}-\d{2}-\d{2}/.test(String(s))) return '-';
        const p = String(s).slice(0, 10).split('-');
        return `${parseInt(p[2], 10)} ${bulanShort[parseInt(p[1], 10) - 1] || p[1]} ${p[0]}`;
    };
    const funnelBadgeCls = st => {
        const s = String(st || '').toUpperCase();
        if (s === 'HOT') return 'badge-danger';
        if (s === 'WARM') return 'badge-warning';
        if (s === 'COOL') return 'badge-info';
        if (s === 'CLOSED-WON') return 'badge-success';
        if (s === 'HOLD') return 'badge-dark';
        return 'badge-secondary';
    };
    const approvalBadgeHtml = (status, verifier, notes, verifiedAt) => {
        const s = String(status || 'Submitted');
        let cls = 'badge-warning', lbl = 'Menunggu Approval GM';
        if (s === 'Verified') { cls = 'badge-success'; lbl = 'Disetujui GM (Verified)'; }
        else if (s === 'Revision Required') { cls = 'badge-info'; lbl = 'Perlu Revisi'; }
        else if (s === 'Rejected') { cls = 'badge-danger'; lbl = 'Ditolak GM'; }
        let out = `<span class="badge ${cls}">${lbl}</span>`;
        if (verifier) out += `<div class="small text-muted mt-1"><i class="fas fa-user-check mr-1"></i>${esc(verifier)}</div>`;
        if (verifiedAt) out += `<div class="small text-muted" style="font-size:11px;">${esc(String(verifiedAt).slice(0, 16))}</div>`;
        if (notes) out += `<div class="small text-info mt-1"><i class="fas fa-comment-dots mr-1"></i>${esc(notes)}</div>`;
        return out;
    };

    const dtLangId = {
        search: 'Cari:',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
        infoEmpty: 'Tidak ada data',
        infoFiltered: '(difilter dari _MAX_ data)',
        zeroRecords: 'Tidak ada data yang cocok',
        paginate: { first: 'Awal', last: 'Akhir', next: '&raquo;', previous: '&laquo;' }
    };

    // DataTable untuk daftar utama RS (pagination 1,2,3...)
    if (window.jQuery && $.fn.DataTable && $('#tblFunnelRs tbody tr').length > 0 && $('#tblFunnelRs tbody td[colspan]').length === 0) {
        $('#tblFunnelRs').DataTable({
            pageLength: 15,
            lengthMenu: [[10, 15, 25, 50, 100], [10, 15, 25, 50, 100]],
            order: [],
            autoWidth: false,
            language: dtLangId
        });
    }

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

    let storyDt = null;
    let currentGrp = null;

    function openRsHistoryModal(rsKey) {
        const grp = rsGroups[rsKey];
        if (!grp) return;
        currentGrp = grp;

        const prods = Object.values(grp.products || {});
        const hist  = grp.history_rows || [];

        $('#fnMdlTitle').text(grp.prospect_nama || 'Riwayat Funnel');
        $('#fnMdlSub').text(`Kode: ${grp.prospect_code || '-'} • Wilayah: ${grp.nama_provinsi || '-'} • ${hist.length} baris riwayat update daily`);
        $('#fnInfoCustomer').text(grp.prospect_nama || '-');
        $('#fnInfoPic').text('PIC: ' + ((grp.pics && grp.pics.length) ? grp.pics.join(', ') : '-'));
        $('#fnInfoMarketing').text((grp.marketers && grp.marketers.length) ? grp.marketers.join(', ') : '-');
        $('#fnInfoLastDate').text('Update terakhir: ' + fmtTgl(grp.last_date) + ' (' + (grp.act_count || 0) + ' aktivitas)');
        $('#fnInfoProdCount').text(prods.length + ' Unit / Produk');
        const stCounts = {};
        prods.forEach(p => { stCounts[p.status] = (stCounts[p.status] || 0) + 1; });
        $('#fnInfoProdBadges').html(Object.keys(stCounts).map(st => `<span class="badge ${funnelBadgeCls(st)} mr-1">${esc(st)} (${stCounts[st]})</span>`).join('') || '<span class="text-muted small">-</span>');
        $('#fnInfoActiveVal').text(fmtRp(grp.total_active_val || 0));
        $('#fnInfoAllVal').text('Total tercatat: ' + fmtRp(grp.total_all_val || 0));
        $('#fnCntRiwayat').text(hist.length);
        $('#fnCntProduk').text(prods.length);
        $('#fnLink360').attr('href', base360 + parseInt(grp.prospect_id || 0, 10));

        // Reset DataTable sebelum isi ulang tbody
        if (storyDt) {
            storyDt.destroy();
            storyDt = null;
        }

        let trHtml = '';
        hist.forEach(r => {
            const st = r.funnel_status || '-';
            const prev = r.prev_funnel_status || '';
            const curSt = r.current_opp_status || '';
            const stLabel = (prev && prev !== st) ? `${esc(prev)} &rarr; ${esc(st)}` : esc(st);
            const curBadge = (curSt && curSt !== '-' && curSt !== st)
                ? `<div class="mt-1"><span class="badge ${funnelBadgeCls(curSt)}" title="Status terkini di Pipeline">Kini: ${esc(curSt)}</span></div>`
                : '';
            const lostHtml = (st === 'CLOSED-LOST' && r.lost_reason_code)
                ? `<div class="small text-danger mt-1" style="font-size:11px;"><i class="fas fa-times-circle mr-1"></i>${esc(r.lost_reason_code)}${(r.lost_description && r.lost_description !== r.lost_reason_code) ? (': ' + esc(r.lost_description)) : ''}</div>`
                : '';

            let extras = '';
            if (r.output_tags) extras += `<div class="mt-1"><span class="badge badge-light border"><i class="fas fa-tags text-primary mr-1"></i>${esc(r.output_tags)}</span></div>`;
            if (r.next_action) extras += `<div class="small mt-1"><strong>Next:</strong> ${esc(r.next_action)}${r.next_followup_date ? (' <span class="text-muted">(' + fmtTgl(r.next_followup_date) + ')</span>') : ''}</div>`;
            if (r.competitor_name) extras += `<div class="small text-muted mt-1"><i class="fas fa-chess-knight text-warning mr-1"></i>${esc(r.competitor_name)}${r.competitor_value > 0 ? (' (' + fmtRp(r.competitor_value) + ')') : ''}</div>`;
            if (r.added_modality_label) extras += `<div class="small text-info mt-1"><i class="fas fa-microscope mr-1"></i>${esc(r.added_modality_label)}</div>`;
            if (r.gdrive_link) extras += `<div class="small mt-1"><a href="${esc(r.gdrive_link)}" target="_blank" rel="noopener" class="text-success font-weight-bold"><i class="fab fa-google-drive mr-1"></i>Link GDrive</a></div>`;

            trHtml += `<tr>
                <td class="text-nowrap" data-order="${esc(r.actual_date || '')}">
                    <strong class="text-dark">${fmtTgl(r.actual_date)}</strong><br>
                    <code>${esc(r.activity_code)}</code><br>
                    <span class="badge badge-primary mt-1">${esc(r.execution_category || '-')}</span>
                    <span class="badge badge-info mt-1">${esc(r.activity_type || '-')}</span>
                    ${r.reschedule_date ? `<div class="mt-1"><span class="badge badge-warning">Resched: ${fmtTgl(r.reschedule_date)}</span></div>` : ''}
                </td>
                <td>
                    <div class="font-weight-bold text-dark">${esc(r.nama_produk)}</div>
                    ${r.opportunity_id ? `<div><a href="${baseDetail}${r.opportunity_id}" class="small"><code>${esc(r.opportunity_code || ('OP-' + r.opportunity_id))}</code></a></div>` : ''}
                    <div class="small mt-1">
                        ${r.qty > 0 ? `Qty: <strong>${Number(r.qty)} ${esc(r.uom)}</strong> &bull; ` : ''}
                        <strong class="text-dark">${fmtRp(r.opportunity_value)}</strong>
                    </div>
                    <div class="small text-muted">Peluang: <strong>${Math.round(Number(r.closing_probability || 0))}%</strong>${r.expected_closing_month ? (' &bull; Exp: ' + esc(r.expected_closing_month)) : ''}</div>
                </td>
                <td>
                    <div class="fn-resp-text text-dark">${esc(r.result_summary || '-')}</div>
                    ${extras}
                </td>
                <td class="text-center">
                    <span class="badge ${funnelBadgeCls(st)}">${stLabel}</span>
                    ${curBadge}
                    ${lostHtml}
                </td>
                <td>
                    <strong class="text-dark">${esc(r.activity_owner_nama)}</strong>
                    ${r.pic_nama && r.pic_nama !== '-' ? `<div class="small text-muted mt-1">PIC: ${esc(r.pic_nama)}</div>` : ''}
                    ${(r.current_owner_nama && r.current_owner_nama !== r.activity_owner_nama) ? `<div class="small text-primary mt-1"><i class="fas fa-exchange-alt mr-1"></i>Owner kini: ${esc(r.current_owner_nama)}</div>` : ''}
                </td>
                <td>${approvalBadgeHtml(r.verification_status, r.verifier_nama, r.verification_notes, r.verified_at)}</td>
            </tr>`;
        });
        $('#tblFunnelStoryBody').html(trHtml);

        // Isi Tab 2: Produk Opportunity & Transfer GM
        let prodHtml = '';
        if (!prods.length) {
            prodHtml = '<tr><td colspan="6" class="text-center text-muted py-3">Belum ada produk opportunity tercatat.</td></tr>';
        } else {
            prods.forEach(p => {
                prodHtml += `<tr>
                    <td>
                        <strong class="text-dark">${esc(p.nama_produk)}</strong>
                        ${p.opportunity_id ? `<br><a href="${baseDetail}${p.opportunity_id}" class="small"><code>${esc(p.opportunity_code || ('OP-' + p.opportunity_id))}</code></a>` : ''}
                    </td>
                    <td class="text-center"><span class="badge ${funnelBadgeCls(p.status)}">${esc(p.status)}</span></td>
                    <td class="text-center text-nowrap">${p.qty > 0 ? (Number(p.qty) + ' ' + esc(p.uom)) : '-'}</td>
                    <td class="text-right font-weight-bold text-nowrap">${fmtRp(p.value)}</td>
                    <td>${esc(p.owner || '-')}</td>
                    <td class="text-right text-nowrap">
                        ${p.opportunity_id ? `<a href="${baseDetail}${p.opportunity_id}" class="btn btn-xs btn-light border mr-1"><i class="fas fa-eye mr-1"></i>Detail</a>` : ''}
                        ${(canTransfer && p.opportunity_id) ? `<button type="button" class="btn btn-xs btn-outline-primary btn-gm-transfer" data-opp-id="${p.opportunity_id}" data-produk="${esc(p.nama_produk)}" data-rs="${esc(grp.prospect_nama)}" data-owner="${esc(p.owner || '-')}"><i class="fas fa-exchange-alt mr-1"></i>Transfer</button>` : ''}
                    </td>
                </tr>`;
            });
        }
        $('#tblFunnelProdBody').html(prodHtml);

        // Aktifkan tab Riwayat Update Daily terlebih dahulu
        $('a[href="#tabFnRiwayat"]').tab('show');

        if ($.fn.DataTable && hist.length > 0) {
            storyDt = $('#tblFunnelStory').DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Semua']],
                order: [],
                autoWidth: false,
                language: dtLangId
            });
        }
        $('#modalFunnelHistory').modal('show');
    }

    function printCurrentRsHistory() {
        if (!currentGrp) return;
        const g = currentGrp;
        const hist = g.history_rows || [];
        let rowsHtml = '';
        hist.forEach((r, idx) => {
            const st = r.funnel_status || '-';
            const prev = r.prev_funnel_status || '';
            const stTxt = (prev && prev !== st) ? `${prev} -> ${st}` : st;
            const curTxt = (r.current_opp_status && r.current_opp_status !== '-' && r.current_opp_status !== st) ? `<br><small>(Kini: ${esc(r.current_opp_status)})</small>` : '';
            const verLbl = r.verification_status === 'Verified' ? 'Disetujui GM (Verified)'
                : (r.verification_status === 'Revision Required' ? 'Revisi'
                : (r.verification_status === 'Rejected' ? 'Ditolak GM' : 'Menunggu Approval GM'));
            rowsHtml += `<tr>
                <td style="text-align:center;">${idx + 1}</td>
                <td><strong>${fmtTgl(r.actual_date)}</strong><br>${esc(r.activity_code)}<br>${esc(r.execution_category)} / ${esc(r.activity_type)}${r.reschedule_date ? '<br>Resched: ' + fmtTgl(r.reschedule_date) : ''}</td>
                <td><strong>${esc(r.nama_produk)}</strong>${r.opportunity_code ? ' (' + esc(r.opportunity_code) + ')' : ''}<br>Qty: ${Number(r.qty || 0)} ${esc(r.uom)} | ${fmtRp(r.opportunity_value)} (${Math.round(Number(r.closing_probability || 0))}%)</td>
                <td style="white-space:pre-line;">${esc(r.result_summary || '-')}${r.output_tags ? '<br><strong>Output:</strong> ' + esc(r.output_tags) : ''}${r.next_action ? '<br><strong>Next:</strong> ' + esc(r.next_action) + (r.next_followup_date ? ' (' + fmtTgl(r.next_followup_date) + ')' : '') : ''}</td>
                <td style="text-align:center;"><strong>${esc(stTxt)}</strong>${curTxt}${r.lost_reason_code ? '<br><small>Lost: ' + esc(r.lost_reason_code) + '</small>' : ''}</td>
                <td>${esc(r.activity_owner_nama)}<br><small>PIC: ${esc(r.pic_nama)}</small></td>
                <td><strong>${verLbl}</strong>${r.verifier_nama ? '<br>' + esc(r.verifier_nama) : ''}${r.verification_notes ? '<br><em>' + esc(r.verification_notes) + '</em>' : ''}</td>
            </tr>`;
        });
        const w = window.open('', '_blank', 'width=1100,height=750');
        if (!w) {
            Swal.fire('Pop-up Diblokir', 'Izinkan pop-up browser untuk mencetak riwayat funnel.', 'warning');
            return;
        }
        w.document.write(`<!doctype html><html><head><meta charset="utf-8"><title>Riwayat Funnel - ${esc(g.prospect_nama)}</title>
            <style>
                body { font-family: Arial, sans-serif; font-size: 11px; color: #111; margin: 18px; }
                h2 { margin: 0 0 4px; font-size: 16px; }
                .meta { color: #555; margin-bottom: 12px; font-size: 11px; }
                table { width: 100%; border-collapse: collapse; }
                th, td { border: 1px solid #bbb; padding: 6px 7px; vertical-align: top; text-align: left; }
                th { background: #f1f5f9; font-size: 10.5px; text-transform: uppercase; }
                @media print { @page { size: landscape; margin: 10mm; } }
            </style></head><body>
            <h2>Riwayat Funnel Marketing &mdash; ${esc(g.prospect_nama)}</h2>
            <div class="meta">Kode: ${esc(g.prospect_code)} | Wilayah: ${esc(g.nama_provinsi)} | PIC: ${esc((g.pics || []).join(', ') || '-')} | Dicetak: ${new Date().toLocaleString('id-ID')}</div>
            <table><thead><tr><th style="width:28px;">No</th><th style="width:115px;">Tgl &amp; Aktivitas</th><th style="width:190px;">Unit / Produk &amp; Nilai</th><th>Respon Customer, Output &amp; Next Action</th><th style="width:95px;">Status Funnel</th><th style="width:110px;">Diinput Oleh</th><th style="width:130px;">Status Approval GM</th></tr></thead>
            <tbody>${rowsHtml || '<tr><td colspan="7" style="text-align:center;">Belum ada riwayat.</td></tr>'}</tbody></table>
            <script>window.onload = function(){ window.print(); };<\/script>
            </body></html>`);
        w.document.close();
    }

    $(document).on('click', '.btn-open-rs-modal', function() {
        openRsHistoryModal($(this).data('rs-key'));
    });

    $('#btnPrintRsHistory, #btnPrintRsHistoryFoot').on('click', printCurrentRsHistory);

    $(document).on('click', '.btn-gm-transfer', function() {
        $('#trOppId').val($(this).data('opp-id'));
        $('#trRsName').text($(this).data('rs'));
        $('#trProdName').text($(this).data('produk'));
        $('#trOldOwner').text($(this).data('owner'));
        $('#modalFunnelHistory').modal('hide');
        setTimeout(() => $('#modalGmTransfer').modal('show'), 220);
    });

    $('#formGmTransfer').on('submit', function(e) {
        e.preventDefault();
        $.post('<?= base_url('marketing_plan/direct_transfer') ?>', $(this).serialize(), function(res) {
            Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => {
                if (res.status === 'success') location.reload();
            });
        }, 'json');
    });

    <?php if (!empty($prospect_filter) && count($groupedRs) === 1): ?>
    openRsHistoryModal('<?= htmlspecialchars(array_keys($groupedRs)[0]) ?>');
    <?php endif; ?>
});
</script>
