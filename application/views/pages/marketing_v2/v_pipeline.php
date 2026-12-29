<?php
$mkt_hero_icon  = 'fas fa-funnel-dollar';
$mkt_hero_badge = 'Dynamic Pipeline & Stock Forecast';
include __DIR__ . '/_ui_theme.php';

$funnelBadges = [
    'COOL'        => 'badge-info',
    'WARM'        => 'badge-warning',
    'HOT'         => 'badge-danger',
    'HOLD'        => 'badge-dark',
    'CLOSED-WON'  => 'badge-success',
    'CLOSED-LOST' => 'badge-secondary',
];
$pipeBadges = [
    'PIPELINE ACTIVE'  => 'badge-primary',
    'PIPELINE LOST'    => 'badge-danger',
    'WON SALES REPORT' => 'badge-success',
    'HOLD'             => 'badge-dark',
    'FUNNEL COOL'      => 'badge-info',
];
$pm = $pipeline_metrics;
$stagnanCount = count(array_filter($opportunities, function ($o) { return !empty($o['is_stagnan']); }));
$pendingReopenCount = count(array_filter($opportunities, function ($o) { return ($o['reopen_status'] ?? '') === 'PENDING'; }));
?>

<!-- SUMMARY CARDS: ACTIVE PIPELINE (WARM+HOT), WEIGHTED, WON, LOST, HOLD -->
<div class="row mb-3">
    <div class="col-md-3 mb-2">
        <div class="mkt-stat-card" style="border-left: 4px solid #2563eb;">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Active Pipeline (WARM + HOT)</div>
                    <div class="mkt-stat-value">Rp <?= number_format((float)$pm['gross_pipeline'], 0, ',', '.') ?></div>
                </div>
                <span class="mkt-stat-icon mkt-ic-blue"><i class="fas fa-layer-group"></i></span>
            </div>
            <div class="mkt-stat-sub"><strong><?= (int)$pm['active_count'] ?></strong> aktif (HOT <?= (int)$pm['by_status']['HOT']['count'] ?> &bull; WARM <?= (int)$pm['by_status']['WARM']['count'] ?>)</div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="mkt-stat-card" style="border-left: 4px solid #7c3aed;">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Weighted Pipeline</div>
                    <div class="mkt-stat-value text-primary">Rp <?= number_format((float)$pm['weighted_pipeline'], 0, ',', '.') ?></div>
                </div>
                <span class="mkt-stat-icon mkt-ic-purple"><i class="fas fa-balance-scale"></i></span>
            </div>
            <div class="mkt-stat-sub">Est. Net Value &times; Probabilitas (%)</div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="mkt-stat-card" style="border-left: 4px solid #10b981;">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Won Sales Report</div>
                    <div class="mkt-stat-value text-success">Rp <?= number_format((float)($pm['won_value'] ?? 0), 0, ',', '.') ?></div>
                </div>
                <span class="mkt-stat-icon mkt-ic-green"><i class="fas fa-trophy"></i></span>
            </div>
            <div class="mkt-stat-sub"><strong><?= (int)$pm['by_status']['CLOSED-WON']['count'] ?></strong> Closing (PO Tervalidasi / Pending)</div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="mkt-stat-card" style="border-left: 4px solid #ef4444;">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Lost Opportunity (Tersimpan)</div>
                    <div class="mkt-stat-value text-danger">Rp <?= number_format((float)($pm['lost_value'] ?? 0), 0, ',', '.') ?></div>
                </div>
                <span class="mkt-stat-icon mkt-ic-red"><i class="fas fa-times-circle"></i></span>
            </div>
            <div class="mkt-stat-sub">
                <strong><?= (int)$pm['by_status']['CLOSED-LOST']['count'] ?></strong> Lost &bull;
                HOLD: <strong><?= (int)($pm['by_status']['HOLD']['count'] ?? 0) ?></strong> (non-aktif)
                <?php if ($pendingReopenCount > 0): ?>
                    &bull; <span class="text-warning font-weight-bold"><?= $pendingReopenCount ?> Reopen Pending</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- FILTER BAR + SNAPSHOT BULANAN -->
<div class="card mb-3">
    <div class="card-body py-3">
        <form method="get">
            <div class="form-row align-items-end">
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold mb-1">Status Pipeline</label>
                    <select name="funnel_status" class="form-control form-control-sm">
                        <option value="">Pipeline (Active/Won/Lost/Hold)</option>
                        <option value="ACTIVE" <?= $status_filter === 'ACTIVE' ? 'selected' : '' ?>>PIPELINE ACTIVE (WARM + HOT)</option>
                        <option value="HOT" <?= $status_filter === 'HOT' ? 'selected' : '' ?>>HOT</option>
                        <option value="WARM" <?= $status_filter === 'WARM' ? 'selected' : '' ?>>WARM</option>
                        <option value="CLOSED-WON" <?= $status_filter === 'CLOSED-WON' ? 'selected' : '' ?>>WON SALES REPORT</option>
                        <option value="CLOSED-LOST" <?= $status_filter === 'CLOSED-LOST' ? 'selected' : '' ?>>PIPELINE LOST</option>
                        <option value="HOLD" <?= $status_filter === 'HOLD' ? 'selected' : '' ?>>HOLD (Non-Pipeline)</option>
                        <option value="STAGNAN" <?= $status_filter === 'STAGNAN' ? 'selected' : '' ?>>STAGNAN (Overdue)</option>
                        <option value="ALL" <?= $status_filter === 'ALL' ? 'selected' : '' ?>>Semua (Termasuk COOL)</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold mb-1">Exp. Closing</label>
                    <input type="month" name="closing_month" class="form-control form-control-sm" value="<?= htmlspecialchars($month_filter) ?>">
                </div>
                <?php if ($is_manager): ?>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold mb-1">Marketing</label>
                    <select name="marketing_id" class="form-control form-control-sm">
                        <option value="0">Semua Marketing</option>
                        <?php foreach ($marketing_users as $mu): ?>
                            <option value="<?= (int)$mu['pengguna_id'] ?>" <?= (int)$marketing_filter === (int)$mu['pengguna_id'] ? 'selected' : '' ?>><?= htmlspecialchars($mu['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold mb-1">Wilayah (Provinsi)</label>
                    <select name="provinsi" class="form-control form-control-sm">
                        <option value="">Semua Provinsi</option>
                        <?php foreach (($provinces ?? []) as $pv): ?>
                            <option value="<?= htmlspecialchars($pv['kode']) ?>" <?= ($provinsi_filter ?? '') === $pv['kode'] ? 'selected' : '' ?>><?= htmlspecialchars($pv['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold mb-1">Snapshot Akhir Bulan</label>
                    <input type="month" name="snapshot_month" class="form-control form-control-sm" value="<?= htmlspecialchars($snapshot_month ?? '') ?>" title="Lihat pipeline historis per akhir bulan tertentu">
                </div>
                <div class="col-md-2 mb-2 d-flex" style="gap: 5px;">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
                    <a href="<?= base_url('marketing_pipeline') ?>" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="fas fa-undo"></i></a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- HISTORICAL MONTHLY SNAPSHOT VIEW (JIKA DIPILIH) -->
<?php if (!empty($snapshot_month)): ?>
<div class="card mb-3 border-info">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <div>
            <h6 class="font-weight-bold text-info mb-0"><i class="fas fa-camera mr-1"></i> Pipeline Historis — Snapshot Akhir Bulan <?= htmlspecialchars($snapshot_month) ?></h6>
            <small class="text-muted">Posisi terakhir setiap opportunity hingga akhir bulan <?= htmlspecialchars($snapshot_month) ?> (<?= count($snapshot_rows) ?> record)</small>
        </div>
        <a href="<?= base_url('marketing_pipeline') ?>" class="btn btn-xs btn-outline-secondary">Kembali ke Live Pipeline</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead class="thead-light">
                    <tr>
                        <th>Tanggal Snapshot</th>
                        <th>Marketing</th>
                        <th>Customer &amp; Provinsi</th>
                        <th>Produk</th>
                        <th>Status Funnel</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Est. Value</th>
                        <th class="text-right">Weighted</th>
                        <th>Status Pipeline</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($snapshot_rows)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-3">Belum ada snapshot tersimpan sampai akhir bulan <?= htmlspecialchars($snapshot_month) ?>.</td></tr>
                <?php else: foreach ($snapshot_rows as $sr): ?>
                    <tr>
                        <td class="text-nowrap"><?= htmlspecialchars($sr['snapshot_date']) ?></td>
                        <td><?= htmlspecialchars($sr['owner_nama'] ?: '-') ?></td>
                        <td><strong><?= htmlspecialchars($sr['prospect_nama'] ?: '-') ?></strong><br><small class="text-muted"><?= htmlspecialchars($sr['nama_provinsi'] ?: '-') ?></small></td>
                        <td><?= htmlspecialchars($sr['nama_produk']) ?></td>
                        <td><span class="badge <?= $funnelBadges[$sr['funnel_status']] ?? 'badge-secondary' ?>"><?= htmlspecialchars($sr['funnel_status']) ?></span> (<?= number_format((float)$sr['closing_probability'], 0) ?>%)</td>
                        <td class="text-center"><?= number_format((float)$sr['rencana_qty'], 0) ?></td>
                        <td class="text-right font-weight-bold">Rp <?= number_format((float)$sr['est_total_value'], 0, ',', '.') ?></td>
                        <td class="text-right text-primary">Rp <?= number_format((float)$sr['weighted_value'], 0, ',', '.') ?></td>
                        <td><span class="badge <?= $pipeBadges[$sr['pipeline_status']] ?? 'badge-secondary' ?>"><?= htmlspecialchars($sr['pipeline_status']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- TABEL UTAMA PIPELINE & OPPORTUNITY (SESUAI TAB 5 GOOGLE SHEET) -->
<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
        <div>
            <h6 class="font-weight-bold mb-0"><i class="fas fa-table text-primary mr-1"></i> Daftar Pipeline &amp; Opportunity (Per Produk)</h6>
            <small class="text-muted">Status Forecast membandingkan <strong>Qty Kebutuhan vs Total Stok Seluruh Gudang Aktif</strong> secara real-time.</small>
        </div>
        <div class="d-flex" style="gap: 6px;">
            <a href="<?= base_url('marketing_plan/daily') ?>" class="btn btn-xs btn-success"><i class="fas fa-plus mr-1"></i> Input via Daily Activity</a>
            <a href="<?= base_url('marketing_pipeline/funnel') ?>" class="btn btn-xs btn-outline-primary"><i class="fas fa-history mr-1"></i> Lihat Data Funnel</a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm">
                <thead class="thead-light">
                    <tr>
                        <th>Nama Marketing</th>
                        <th>Nama Customer &amp; Wilayah</th>
                        <th>Data Opportunity / Produk</th>
                        <th class="text-center">Status Prospek</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Nilai Opportunity</th>
                        <th class="text-center">Peluang</th>
                        <th>Exp. Closing</th>
                        <th class="text-center">Status Pipeline</th>
                        <th class="text-center">Status Forecast (Stok)</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($opportunities)): ?>
                    <tr><td colspan="11" class="text-center text-muted py-4">Belum ada data Pipeline pada filter ini.</td></tr>
                <?php else: foreach ($opportunities as $o):
                    $st = strtoupper((string)$o['funnel_status']);
                    $ps = (string)($o['pipeline_status'] ?? 'PIPELINE ACTIVE');
                    $sr = $o['stock_readiness'] ?? ['is_ready' => false, 'status_label' => 'STOK TIDAK READY', 'available_stock' => 0, 'shortage_qty' => 0];
                    $isLost = ($st === 'CLOSED-LOST');
                    $isWon  = ($st === 'CLOSED-WON');
                ?>
                    <tr class="<?= !empty($o['is_stagnan']) ? 'table-danger' : '' ?>">
                        <td class="font-weight-bold text-nowrap"><?= htmlspecialchars($o['owner_nama'] ?: '-') ?></td>
                        <td>
                            <a href="<?= base_url('marketing_pipeline/prospect_360/' . (int)$o['prospect_id']) ?>" class="font-weight-bold text-dark"><?= htmlspecialchars($o['prospect_nama'] ?: '-') ?></a><br>
                            <small class="text-muted"><?= htmlspecialchars($o['nama_provinsi'] ?: '-') ?></small>
                            <?php if (!empty($o['is_stagnan'])): ?>
                                <br><span class="badge badge-danger">Stagnan <?= (int)$o['days_since_contact'] ?> hr</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?= base_url('marketing_pipeline/detail/' . (int)$o['id']) ?>" class="font-weight-bold text-primary">
                                <?= htmlspecialchars($o['nama_produk'] ?: $o['title']) ?>
                            </a><br>
                            <small class="text-muted"><code><?= htmlspecialchars($o['opportunity_code']) ?></code></small>
                            <?php if (!empty($o['reopened_date'])): ?>
                                <span class="badge badge-info ml-1" title="Dibuka kembali pada <?= htmlspecialchars($o['reopened_date']) ?>: <?= htmlspecialchars($o['reopen_reason'] ?? '') ?>">Reopened</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge <?= $funnelBadges[$st] ?? 'badge-secondary' ?>"><?= htmlspecialchars($st) ?></span>
                            <?php if ($isLost && !empty($o['lost_reason_code'])): ?>
                                <div class="small text-danger mt-1" style="max-width:170px;">
                                    <?= htmlspecialchars($o['lost_reason_code']) ?>
                                    <?php if (!empty($o['lost_date'])): ?><br><span class="text-muted">(<?= htmlspecialchars($o['lost_date']) ?>)</span><?php endif; ?>
                                </div>
                            <?php elseif ($isWon): ?>
                                <div class="small mt-1">
                                    <?php if ($o['closing_validation_status'] === 'VALIDATED'): ?>
                                        <span class="badge badge-success">PO Tervalidasi</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Pending Validasi PO</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center text-nowrap font-weight-bold"><?= number_format((float)$o['qty'], 0) ?> <small class="text-muted"><?= htmlspecialchars($o['uom'] ?: 'unit') ?></small></td>
                        <td class="text-right text-nowrap">
                            <strong>Rp <?= number_format((float)($isLost && (float)$o['lost_value'] > 0 ? $o['lost_value'] : $o['opportunity_value']), 0, ',', '.') ?></strong><br>
                            <small class="text-primary">Wgt: Rp <?= number_format((float)$o['weighted_value'], 0, ',', '.') ?></small>
                        </td>
                        <td class="text-center font-weight-bold"><?= number_format((float)$o['closing_probability'], 0) ?>%</td>
                        <td class="text-nowrap small"><?= htmlspecialchars($o['expected_closing_month'] ?: '-') ?></td>
                        <td class="text-center text-nowrap">
                            <span class="badge <?= $pipeBadges[$ps] ?? 'badge-secondary' ?>"><?= htmlspecialchars($ps) ?></span>
                        </td>
                        <td class="text-center text-nowrap">
                            <?php if (!empty($o['id_barang'])): ?>
                                <?php if (!empty($sr['is_ready'])): ?>
                                    <span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i>STOK READY</span><br>
                                    <small class="text-muted">Stok Gudang: <?= number_format((float)$sr['available_stock'], 0) ?></small>
                                <?php else: ?>
                                    <span class="badge badge-danger"><i class="fas fa-exclamation-triangle mr-1"></i>STOK TIDAK READY</span><br>
                                    <small class="text-danger">Stok: <?= number_format((float)$sr['available_stock'], 0) ?> (Kurang <?= number_format((float)$sr['shortage_qty'], 0) ?>)</small>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge badge-light border text-muted">Non-Inventory</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <a href="<?= base_url('marketing_pipeline/detail/' . (int)$o['id']) ?>" class="btn btn-xs btn-primary mb-1 d-block"><i class="fas fa-eye"></i> Detail</a>
                            <?php if (!($isWon && $o['closing_validation_status'] === 'VALIDATED') && ((int)$o['marketing_owner_id'] === (int)sessPenggunaId() || $is_manager)): ?>
                                <button type="button" class="btn btn-xs btn-outline-success btn-edit-opp-val mb-1 d-block"
                                    data-id="<?= (int)$o['id'] ?>"
                                    data-code="<?= htmlspecialchars($o['opportunity_code']) ?>"
                                    data-produk="<?= htmlspecialchars($o['nama_produk'] ?: $o['title']) ?>"
                                    data-val="<?= (float)$o['opportunity_value'] ?>"
                                    data-qty="<?= (float)$o['qty'] ?>"
                                    data-prob="<?= (float)$o['closing_probability'] ?>"
                                    data-exp="<?= htmlspecialchars($o['expected_closing_month'] ?: date('Y-m')) ?>"><i class="fas fa-edit"></i> Edit Nilai</button>
                            <?php endif; ?>
                            <?php if ($isLost): ?>
                                <?php if (($o['reopen_status'] ?? '') === 'PENDING' && $can_approve): ?>
                                    <button type="button" class="btn btn-xs btn-success btn-decide-reopen mb-1 d-block" data-id="<?= (int)$o['id'] ?>" data-code="<?= htmlspecialchars($o['opportunity_code']) ?>" data-reason="<?= htmlspecialchars($o['reopen_reason'] ?? '') ?>" data-decision="APPROVED"><i class="fas fa-unlock"></i> Approve Reopen</button>
                                    <button type="button" class="btn btn-xs btn-outline-danger btn-decide-reopen d-block" data-id="<?= (int)$o['id'] ?>" data-code="<?= htmlspecialchars($o['opportunity_code']) ?>" data-reason="<?= htmlspecialchars($o['reopen_reason'] ?? '') ?>" data-decision="REJECTED"><i class="fas fa-times"></i> Tolak Reopen</button>
                                <?php elseif (($o['reopen_status'] ?? '') === 'PENDING'): ?>
                                    <span class="badge badge-warning">Reopen Pending GM</span>
                                <?php else: ?>
                                    <button type="button" class="btn btn-xs btn-outline-info btn-req-reopen d-block" data-id="<?= (int)$o['id'] ?>" data-code="<?= htmlspecialchars($o['opportunity_code']) ?>"><i class="fas fa-redo"></i> Reopen</button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div><!-- /.mkt-v2 -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    function fmtRpFromNum(val) {
        const n = Math.round(Number(val) || 0);
        return n > 0 ? n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    }
    function fmtRpLive(raw) {
        const cleaned = String(raw == null ? '' : raw).replace(/,\d{1,2}$/, '').replace(/[^\d]/g, '').replace(/^0+(?=\d)/, '');
        return cleaned ? cleaned.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    }

    $(document).on('click', '.btn-edit-opp-val', function() {
        const $b = $(this);
        const id = $b.data('id'), code = $b.data('code'), produk = $b.data('produk');
        Swal.fire({
            title: `Update Nilai Opportunity ${code}`,
            html: `<div class="text-left small text-muted mb-2">${$('<div>').text(produk).html()}</div>
                <label class="small font-weight-bold d-block text-left">Nilai Opportunity (Rp) <span class="text-danger">*</span>:</label>
                <input type="text" inputmode="numeric" id="swalOppVal" class="form-control form-control-sm mb-2" value="${fmtRpFromNum($b.data('val'))}" placeholder="Contoh: 500.000.000" autocomplete="off">
                <div class="form-row">
                    <div class="col-4">
                        <label class="small font-weight-bold d-block text-left">Qty:</label>
                        <input type="number" step="0.01" min="0.01" id="swalOppQty" class="form-control form-control-sm" value="${Number($b.data('qty') || 1)}">
                    </div>
                    <div class="col-4">
                        <label class="small font-weight-bold d-block text-left">Peluang (%):</label>
                        <input type="number" step="1" min="0" max="100" id="swalOppProb" class="form-control form-control-sm" value="${Number($b.data('prob') || 0)}">
                    </div>
                    <div class="col-4">
                        <label class="small font-weight-bold d-block text-left">Exp. Closing:</label>
                        <input type="month" id="swalOppExp" class="form-control form-control-sm" value="${$b.data('exp') || ''}">
                    </div>
                </div>
                <label class="small font-weight-bold d-block text-left mt-2">Catatan Perubahan:</label>
                <input type="text" id="swalOppReason" class="form-control form-control-sm" placeholder="Opsional (misal: Update estimasi nilai penawaran)">`,
            showCancelButton: true,
            confirmButtonText: 'Simpan Nilai',
            didOpen: () => {
                $('#swalOppVal').on('input', function() {
                    const f = fmtRpLive($(this).val());
                    if ($(this).val() !== f) $(this).val(f);
                }).focus();
            },
            preConfirm: () => ({
                opportunity_value: $('#swalOppVal').val(),
                qty: $('#swalOppQty').val(),
                closing_probability: $('#swalOppProb').val(),
                expected_closing_month: $('#swalOppExp').val(),
                reason: $('#swalOppReason').val()
            })
        }).then(r => {
            if (!r.isConfirmed && !r.value) return;
            $.post('<?= base_url('marketing_pipeline/update_value') ?>', Object.assign({ opportunity_id: id }, r.value), function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => {
                    if (res.status === 'success') location.reload();
                });
            }, 'json');
        });
    });

    $(document).on('click', '.btn-req-reopen', function() {
        const id = $(this).data('id'), code = $(this).data('code');
        Swal.fire({
            title: `Buka Kembali (Reopen) ${code}?`,
            html: `<div class="text-left small text-muted mb-2">Histori LOST sebelumnya tetap tersimpan permanen.</div>
                <label class="small font-weight-bold d-block text-left">Target Status:</label>
                <select id="swalReopenTarget" class="form-control form-control-sm mb-2">
                    <option value="WARM">WARM (Active Pipeline)</option>
                    <option value="HOT">HOT (Active Pipeline)</option>
                    <option value="COOL">COOL</option>
                </select>
                <label class="small font-weight-bold d-block text-left">Alasan Pembukaan Kembali <span class="text-danger">*</span>:</label>
                <textarea id="swalReopenReason" class="form-control form-control-sm" rows="2" placeholder="Contoh: Budget RS disetujui kembali di kuartal berikutnya"></textarea>`,
            showCancelButton: true,
            confirmButtonText: 'Kirim / Reopen',
            preConfirm: () => {
                const reason = ($('#swalReopenReason').val() || '').trim();
                if (!reason) { Swal.showValidationMessage('Alasan pembukaan kembali wajib diisi!'); return false; }
                return { reason: reason, target_status: $('#swalReopenTarget').val() };
            }
        }).then(r => {
            if (!r.isConfirmed && !r.value) return;
            $.post('<?= base_url('marketing_pipeline/request_reopen') ?>', {
                opportunity_id: id,
                reason: r.value.reason,
                target_status: r.value.target_status
            }, function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => {
                    if (res.status === 'success') location.reload();
                });
            }, 'json');
        });
    });

    $(document).on('click', '.btn-decide-reopen', function() {
        const id = $(this).data('id'), code = $(this).data('code'), decision = $(this).data('decision'), reason = $(this).data('reason');
        Swal.fire({
            title: `${decision} Reopen ${code}?`,
            text: reason ? ('Alasan pemohon: ' + reason) : '',
            input: 'text',
            inputPlaceholder: 'Catatan GM (opsional)',
            showCancelButton: true,
            confirmButtonText: decision
        }).then(r => {
            if (!r.isConfirmed && r.dismiss) return;
            $.post('<?= base_url('marketing_pipeline/decide_reopen') ?>', {
                opportunity_id: id,
                decision: decision,
                notes: r.value || ''
            }, function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => {
                    if (res.status === 'success') location.reload();
                });
            }, 'json');
        });
    });
});
</script>
