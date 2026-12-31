<?php
$mkt_hero_icon  = 'fas fa-chart-pie';
$mkt_hero_badge = '10 Laporan & KPI Marketing';
include __DIR__ . '/_ui_theme.php';
?>

<?php
$d        = $dashboard;
$f        = $d['filters'];
$pm       = $d['pipeline_metrics'];
$df       = $d['demand_forecast'];
$inv      = $d['invoice_summary'];
$kpiRows  = $d['kpi_report'];
$overdue  = $d['overdue_alerts'];
$planSum  = $d['plan_summary'];
$actSum   = $d['activity_summary'];
$prSum    = $d['prospect_summary'];
$kpiRange = $d['kpi_range'] ?? null;
$probCfg  = $d['prob_master'];
$exportQs = http_build_query(array_filter($f, function ($v) { return $v !== null && $v !== ''; }));
?>

<?php if (empty($probCfg['configured'])): ?>
<div class="alert alert-warning py-2 mb-3">
    <i class="fas fa-exclamation-triangle mr-1"></i> <strong>Pengingat Go-Live (Spec I):</strong> Probabilitas COOL/WARM/HOT belum disahkan manajemen di <a href="<?= base_url('marketing_config') ?>" class="font-weight-bold">Master Konfigurasi</a>.
</div>
<?php endif; ?>

<!-- FILTER BAR SERAGAM (SPEC F & L7) -->
<div class="card mb-3">
    <div class="card-body py-3">
        <form method="get">
            <div class="form-row align-items-end">
                <div class="col-md-1 mb-2">
                    <label class="small font-weight-bold mb-1">Tahun</label>
                    <select name="tahun" class="form-control form-control-sm">
                        <?php for ($y = (int)date('Y') - 1; $y <= (int)date('Y') + 2; $y++): ?>
                            <option value="<?= $y ?>" <?= $y === (int)$f['tahun'] ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold mb-1">Bulan</label>
                    <select name="bulan" class="form-control form-control-sm">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>" <?= $m === (int)$f['bulan'] ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <?php if ($is_manager): ?>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold mb-1">Marketing</label>
                    <select name="marketing_id" class="form-control form-control-sm">
                        <option value="">Semua Marketing</option>
                        <?php foreach ($marketing_users as $mu): ?>
                            <option value="<?= (int)$mu['pengguna_id'] ?>" <?= (int)$f['marketing_id'] === (int)$mu['pengguna_id'] ? 'selected' : '' ?>><?= htmlspecialchars($mu['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold mb-1">Status Pipeline</label>
                    <select name="funnel_status" class="form-control form-control-sm">
                        <option value="">Semua (HOT / WON / LOST)</option>
                        <option value="HOT" <?= in_array($f['funnel_status'], ['ACTIVE', 'HOT'], true) ? 'selected' : '' ?>>HOT (Aktif)</option>
                        <option value="CLOSED-WON" <?= $f['funnel_status'] === 'CLOSED-WON' ? 'selected' : '' ?>>CLOSED-WON</option>
                        <option value="CLOSED-LOST" <?= $f['funnel_status'] === 'CLOSED-LOST' ? 'selected' : '' ?>>CLOSED-LOST</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold mb-1">Wilayah / Provinsi</label>
                    <select name="provinsi" class="form-control form-control-sm">
                        <option value="">Semua Wilayah</option>
                        <?php foreach (($provinces ?? []) as $pv): ?>
                            <option value="<?= htmlspecialchars($pv['kode']) ?>" <?= ($f['provinsi'] ?? '') === $pv['kode'] ? 'selected' : '' ?>><?= htmlspecialchars($pv['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <label class="small font-weight-bold mb-1">Prospect / Customer</label>
                    <select name="prospect_id" id="kpiProspectFilter" class="form-control form-control-sm">
                        <option value="">Semua Prospect / Customer</option>
                        <?php if (!empty($selected_prospect_opt)): ?>
                            <option value="<?= (int)$selected_prospect_opt['id'] ?>" selected><?= htmlspecialchars($selected_prospect_opt['namacaloncustomer']) ?> (<?= htmlspecialchars($selected_prospect_opt['nama_provinsi'] ?: '-') ?>)</option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            <div class="form-row align-items-end">
                <div class="col-md-2 mb-1">
                    <label class="small font-weight-bold mb-1">Opportunity</label>
                    <select name="opportunity_id" class="form-control form-control-sm">
                        <option value="">Semua Opportunity</option>
                        <?php foreach (($opportunity_options ?? []) as $oo):
                            $ooTitle = (string)$oo['title'];
                            $ooShort = strlen($ooTitle) > 28 ? substr($ooTitle, 0, 26) . '..' : $ooTitle;
                        ?>
                            <option value="<?= (int)$oo['id'] ?>" <?= (int)($f['opportunity_id'] ?? 0) === (int)$oo['id'] ? 'selected' : '' ?>><?= htmlspecialchars($oo['opportunity_code'] . ' — ' . $ooShort) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label class="small font-weight-bold mb-1">Kategori Produk</label>
                    <select name="kategori" class="form-control form-control-sm">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>" <?= $f['kategori'] === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1 mb-1">
                    <label class="small font-weight-bold mb-1">Brand</label>
                    <select name="brand" class="form-control form-control-sm">
                        <option value="">Semua</option>
                        <?php foreach (($brands ?? []) as $br): ?>
                            <option value="<?= htmlspecialchars($br) ?>" <?= ($f['brand'] ?? '') === $br ? 'selected' : '' ?>><?= htmlspecialchars($br) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label class="small font-weight-bold mb-1">Produk / SKU</label>
                    <select name="id_barang" class="form-control form-control-sm">
                        <option value="">Semua Produk</option>
                        <?php foreach (($products ?? []) as $prd): ?>
                            <option value="<?= (int)$prd['id_barang'] ?>" <?= (int)($f['id_barang'] ?? 0) === (int)$prd['id_barang'] ? 'selected' : '' ?>><?= htmlspecialchars($prd['nama_barang']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label class="small font-weight-bold mb-1">Target Order Month</label>
                    <input type="month" name="target_order_month" class="form-control form-control-sm" value="<?= htmlspecialchars($f['target_order_month']) ?>">
                </div>
                <div class="col-md-1 mb-1">
                    <label class="small font-weight-bold mb-1">Exp. Delivery</label>
                    <input type="month" name="expected_delivery_month" class="form-control form-control-sm" value="<?= htmlspecialchars($f['expected_delivery_month']) ?>">
                </div>
                <div class="col-md-2 d-flex flex-wrap mb-1" style="gap: 5px;">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter mr-1"></i> Terapkan</button>
                    <a href="<?= base_url('marketing_dashboard/kpi') ?>" class="btn btn-sm btn-outline-secondary" title="Reset Filter"><i class="fas fa-undo"></i></a>
                    <a href="<?= base_url('marketing_dashboard/export_excel?' . $exportQs) ?>" class="btn btn-sm btn-success" title="Export Excel 5 Sheet"><i class="fas fa-file-excel"></i></a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- EXECUTIVE SUMMARY CARDS (TERPISAH TEGAS: PIPELINE VS OMZET INVOICE — SPEC M6) -->
<div class="row mb-3">
    <div class="col-md-3 mb-2">
        <div class="mkt-stat-card" style="border-left: 4px solid #2563eb;">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Gross Pipeline (WARM + HOT Aktif)</div>
                    <div class="mkt-stat-value">Rp <?= rupiah($pm['gross_pipeline']) ?: '0' ?></div>
                </div>
                <span class="mkt-stat-icon mkt-ic-blue"><i class="fas fa-funnel-dollar"></i></span>
            </div>
            <div class="mkt-stat-sub">
                <strong class="text-primary">Weighted: Rp <?= rupiah($pm['weighted_pipeline']) ?: '0' ?></strong> • <?= (int)$pm['active_count'] ?> Opp aktif (WARM/HOT)<br>
                <small class="text-muted">Potential Closing <?= htmlspecialchars($f['selected_ym']) ?>: Gross Rp <?= rupiah($pm['gross_potential_closing']) ?: '0' ?> / Weighted Rp <?= rupiah($pm['weighted_potential_closing']) ?: '0' ?></small>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="mkt-stat-card" style="border-left: 4px solid #10b981;">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Omzet Aktual Invoice (<?= htmlspecialchars($f['selected_ym']) ?>)</div>
                    <div class="mkt-stat-value text-success">Rp <?= rupiah($inv['omzet_bulanan']) ?: '0' ?></div>
                </div>
                <span class="mkt-stat-icon mkt-ic-green"><i class="fas fa-file-invoice-dollar"></i></span>
            </div>
            <div class="mkt-stat-sub">Achievement: <strong><?= number_format((float)$inv['achievement_bulanan_pct'], 1) ?>%</strong> • <?= (int)$inv['invoice_count_bulan'] ?> Inv POSTED</div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="mkt-stat-card" style="border-left: 4px solid #f59e0b;">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Demand Forecast (Open / Confirmed)</div>
                    <div class="mkt-stat-value"><?= number_format((float)$df['totals']['open_gross_qty'], 0) ?> <small class="text-muted font-weight-normal" style="font-size: 0.78rem;">unit open</small></div>
                </div>
                <span class="mkt-stat-icon mkt-ic-amber"><i class="fas fa-boxes"></i></span>
            </div>
            <div class="mkt-stat-sub">Weighted: <strong><?= number_format((float)$df['totals']['open_weighted_qty'], 1) ?></strong> • Confirmed: <strong class="text-success"><?= number_format((float)$df['totals']['confirmed_qty'], 0) ?></strong></div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="mkt-stat-card" style="border-left: 4px solid #ef4444;">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Aktivitas &amp; Follow-up Alert</div>
                    <div class="mkt-stat-value">
                        <span class="text-success"><?= (int)$actSum['Verified'] ?> Verif</span>
                        <span class="text-muted mx-1" style="font-weight: 400;">|</span>
                        <span class="text-danger"><?= count($overdue) ?> Overdue</span>
                    </div>
                </div>
                <span class="mkt-stat-icon mkt-ic-red"><i class="fas fa-bell"></i></span>
            </div>
            <div class="mkt-stat-sub">Approved Plan: <strong><?= (int)$planSum['Approved'] ?></strong> (Realized: <?= (int)$planSum['Realized'] ?>)</div>
        </div>
    </div>
</div>

<!-- 5 TAB UTAMA MENCAKUP SELURUH 10 DASHBOARD SPEC F + 7 WIDGET SPEC L7 -->
<div class="card">
    <div class="card-header bg-white pb-0">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item"><a class="nav-link active font-weight-bold" data-toggle="tab" href="#tabFunnel"><i class="fas fa-filter mr-1"></i> Funnel, Pipeline &amp; Kontribusi</a></li>
            <li class="nav-item"><a class="nav-link font-weight-bold" data-toggle="tab" href="#tabDemand"><i class="fas fa-boxes mr-1"></i> Demand Forecast &amp; Stok</a></li>
            <li class="nav-item"><a class="nav-link font-weight-bold" data-toggle="tab" href="#tabRevenue"><i class="fas fa-file-invoice-dollar mr-1"></i> Target vs Revenue (Invoice)</a></li>
            <li class="nav-item"><a class="nav-link font-weight-bold" data-toggle="tab" href="#tabKpi"><i class="fas fa-award mr-1"></i> KPI Marketing (Penilaian)</a></li>
            <li class="nav-item">
                <a class="nav-link font-weight-bold" data-toggle="tab" href="#tabOpsMon">
                    <i class="fas fa-bell mr-1"></i> Plan, Activity, Prospect &amp; Alert
                    <?php if (count($overdue) > 0): ?><span class="badge badge-danger ml-1"><?= count($overdue) ?></span><?php endif; ?>
                </a>
            </li>
        </ul>
    </div>
    <div class="card-body tab-content">
        <!-- TAB 1: FUNNEL, PIPELINE & MARKETING CONTRIBUTION -->
        <div class="tab-pane fade show active" id="tabFunnel">
            <div class="row mb-4">
                <div class="col-md-5">
                    <h6 class="font-weight-bold">1. Funnel Dashboard (COOL → Pipeline WARM/HOT → WON/LOST)</h6>
                    <table class="table table-sm table-bordered">
                        <thead class="thead-light"><tr><th>Status</th><th class="text-center">Jml</th><th class="text-right">Gross Value</th><th class="text-right">Weighted Value</th></tr></thead>
                        <tbody>
                        <?php foreach ($pm['by_status'] as $st => $stVal):
                            $isDailySrc = (($stVal['source'] ?? '') === 'daily_activity');
                        ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($st) ?></strong>
                                    <?php if ($isDailySrc): ?>
                                        <small class="badge badge-light border text-muted ml-1">Daily Activity</small>
                                    <?php elseif ($st === 'HOT'): ?>
                                        <small class="badge badge-danger ml-1">Pipeline</small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?= (int)$stVal['count'] ?>
                                    <?php if ($isDailySrc && !empty($stVal['need_qty'])): ?>
                                        <br><small class="text-muted"><?= number_format((float)$stVal['need_qty'], 0) ?> qty</small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right"><?= $isDailySrc ? '<span class="text-muted">-</span>' : ('Rp ' . (rupiah($stVal['gross']) ?: '0')) ?></td>
                                <td class="text-right"><?= $isDailySrc ? '<span class="text-muted">-</span>' : ('Rp ' . (rupiah($stVal['weighted']) ?: '0')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="col-md-7">
                    <h6 class="font-weight-bold">2. Pipeline &amp; Forecast Closing per Bulan (WARM + HOT — Gross vs Weighted)</h6>
                    <div style="height: 220px; position: relative;">
                        <canvas id="chartPipelineMonthly"></canvas>
                    </div>
                </div>
            </div>

            <h6 class="font-weight-bold">2b. Rincian Pipeline &amp; Forecast Bulanan (Pipeline Aktif WARM + HOT)</h6>
            <div class="table-responsive mb-4">
                <table class="table table-sm table-bordered table-striped">
                    <thead class="thead-light">
                        <tr>
                            <th>Bulan Closing</th>
                            <th class="text-center">Jml Opp Aktif</th>
                            <th class="text-right">Gross Pipeline (WARM + HOT)</th>
                            <th class="text-right">Weighted Pipeline (Estimasi)</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($pm['by_month'])): ?>
                        <tr><td colspan="4" class="text-center text-muted py-2">Belum ada Opportunity aktif (WARM/HOT) dengan Expected Closing Month.</td></tr>
                    <?php else: foreach ($pm['by_month'] as $bm): ?>
                        <tr class="<?= $bm['month'] === $f['selected_ym'] ? 'table-primary' : '' ?>">
                            <td class="font-weight-bold"><?= htmlspecialchars($bm['month']) ?></td>
                            <td class="text-center"><?= (int)$bm['count'] ?></td>
                            <td class="text-right font-weight-bold">Rp <?= rupiah($bm['gross']) ?: '0' ?></td>
                            <td class="text-right font-weight-bold text-primary">Rp <?= rupiah($bm['weighted']) ?: '0' ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <h6 class="font-weight-bold">3. Marketing Contribution (Pipeline vs Closing vs New Customer vs Omzet Invoice)</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-striped">
                    <thead class="thead-light">
                        <tr>
                            <th>Marketing</th>
                            <th class="text-center">Opp Aktif</th>
                            <th class="text-right">Gross Pipeline</th>
                            <th class="text-right">Weighted Pipeline</th>
                            <th class="text-center">Closing WON</th>
                            <th class="text-center">New Customer</th>
                            <th class="text-right">Omzet Invoice (Accounting)</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($kpiRows as $kr): $ct = $kr['contribution']; ?>
                        <tr>
                            <td class="font-weight-bold"><?= htmlspecialchars($kr['nama_marketing']) ?></td>
                            <td class="text-center"><?= (int)$ct['active_pipeline_count'] ?></td>
                            <td class="text-right">Rp <?= rupiah($ct['gross_pipeline']) ?: '0' ?></td>
                            <td class="text-right text-primary">Rp <?= rupiah($ct['weighted_pipeline']) ?: '0' ?></td>
                            <td class="text-center"><span class="badge badge-success"><?= (int)$ct['closed_won_count'] ?></span></td>
                            <td class="text-center"><?= (int)$ct['new_customer_count'] ?></td>
                            <td class="text-right font-weight-bold text-success">Rp <?= rupiah($ct['invoice_revenue']) ?: '0' ?> <small class="text-muted">(<?= (int)$ct['invoice_count'] ?> inv)</small></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: DEMAND FORECAST & STOCK READINESS (SPEC L7 & L8) -->
        <div class="tab-pane fade" id="tabDemand">
            <div class="alert alert-light border small mb-3">
                <strong>Catatan Stock Readiness (Spec L8):</strong> Data stok bersumber read-only dari Inventory (sync: <strong><?= htmlspecialchars($df['stock_sync']['synced_at'] ?: '-') ?></strong>, mutasi masuk terakhir: <strong><?= htmlspecialchars($df['stock_sync']['latest_stock_movement'] ?: '-') ?></strong>). Demand forecast <em>tidak</em> otomatis membuat PR/PO atau reservasi stok.
            </div>

            <h6 class="font-weight-bold">Demand Forecast by Product &amp; Product/Stock Readiness (Gross vs Weighted)</h6>
            <div class="table-responsive mb-4">
                <table class="table table-sm table-bordered table-hover">
                    <thead class="thead-light">
                        <tr>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th class="text-right">Gross Qty</th>
                            <th class="text-right">Weighted Qty</th>
                            <th class="text-right">Gross Value</th>
                            <th class="text-right">Weighted Value</th>
                            <th class="text-right">Stok Tersedia</th>
                            <th class="text-right">Stok Terikat</th>
                            <th class="text-right">Indikasi Pengadaan</th>
                            <th>Risiko Lead Time / Stok</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($df['by_product'])): ?>
                        <tr><td colspan="10" class="text-center text-muted py-3">Belum ada open Opportunity Product Line.</td></tr>
                    <?php else: foreach ($df['by_product'] as $bp): ?>
                        <tr>
                            <td class="font-weight-bold"><?= htmlspecialchars($bp['nama_produk']) ?></td>
                            <td><?= htmlspecialchars($bp['kategori']) ?></td>
                            <td class="text-right font-weight-bold"><?= number_format((float)$bp['gross_qty'], 2) ?> <?= htmlspecialchars($bp['uom']) ?></td>
                            <td class="text-right text-primary"><?= number_format((float)$bp['weighted_qty'], 2) ?></td>
                            <td class="text-right text-nowrap">Rp <?= rupiah($bp['gross_value']) ?: '0' ?></td>
                            <td class="text-right text-nowrap">Rp <?= rupiah($bp['weighted_value']) ?: '0' ?></td>
                            <td class="text-right"><?= $bp['available_stock'] !== null ? number_format((float)$bp['available_stock'], 0) : '<span class="text-muted">N/A</span>' ?></td>
                            <td class="text-right"><?= $bp['committed_stock'] !== null ? number_format((float)$bp['committed_stock'], 0) : '<span class="text-muted">-</span>' ?></td>
                            <td class="text-right"><?= $bp['procurement_need'] !== null ? number_format((float)$bp['procurement_need'], 0) : '-' ?></td>
                            <td>
                                <?php if ($bp['has_stock_risk']): ?><span class="badge badge-danger">Stok Kurang</span><?php endif; ?>
                                <?php if ($bp['has_leadtime_risk']): ?><span class="badge badge-warning">Lead Time Ketat</span><?php endif; ?>
                                <?php if (!$bp['has_stock_risk'] && !$bp['has_leadtime_risk']): ?><span class="badge badge-success">Aman</span><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="row mb-4">
                <div class="col-md-6">
                    <h6 class="font-weight-bold">Order Forecast by Target Order Month (Kapan PO Diperkirakan Terbit)</h6>
                    <table class="table table-sm table-bordered">
                        <thead class="thead-light"><tr><th>Target Order Month</th><th class="text-right">Gross Qty</th><th class="text-right">Weighted Qty</th><th class="text-right">Gross Value</th></tr></thead>
                        <tbody>
                        <?php if (empty($df['by_order_month'])): ?>
                            <tr><td colspan="4" class="text-center text-muted">Belum ada data.</td></tr>
                        <?php else: foreach ($df['by_order_month'] as $om): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($om['month']) ?></strong></td>
                                <td class="text-right"><?= number_format((float)$om['gross_qty'], 2) ?></td>
                                <td class="text-right text-primary"><?= number_format((float)$om['weighted_qty'], 2) ?></td>
                                <td class="text-right">Rp <?= rupiah($om['gross_value']) ?: '0' ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="col-md-6">
                    <h6 class="font-weight-bold">Delivery Demand by Expected Delivery Month (Kapan Barang Dibutuhkan/Dikirim)</h6>
                    <table class="table table-sm table-bordered">
                        <thead class="thead-light"><tr><th>Expected Delivery Month</th><th class="text-right">Gross Qty</th><th class="text-right">Weighted Qty</th><th class="text-right">Gross Value</th></tr></thead>
                        <tbody>
                        <?php if (empty($df['by_delivery_month'])): ?>
                            <tr><td colspan="4" class="text-center text-muted">Belum ada data.</td></tr>
                        <?php else: foreach ($df['by_delivery_month'] as $dm): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($dm['month']) ?></strong></td>
                                <td class="text-right"><?= number_format((float)$dm['gross_qty'], 2) ?></td>
                                <td class="text-right text-primary"><?= number_format((float)$dm['weighted_qty'], 2) ?></td>
                                <td class="text-right">Rp <?= rupiah($dm['gross_value']) ?: '0' ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="row">
                <div class="col-md-5 mb-3">
                    <h6 class="font-weight-bold text-success">Confirmed Orders (CLOSED-WON Tervalidasi — Terpisah dari Open Forecast)</h6>
                    <table class="table table-sm table-bordered">
                        <thead class="thead-light"><tr><th>Produk</th><th class="text-right">Confirmed Qty</th><th class="text-right">Nilai Confirmed</th></tr></thead>
                        <tbody>
                        <?php if (empty($df['confirmed_by_product'])): ?>
                            <tr><td colspan="3" class="text-center text-muted">Belum ada Confirmed Order.</td></tr>
                        <?php else: foreach ($df['confirmed_by_product'] as $cf): ?>
                            <tr>
                                <td><?= htmlspecialchars($cf['nama_produk']) ?></td>
                                <td class="text-right font-weight-bold text-success"><?= number_format((float)$cf['qty'], 2) ?> <?= htmlspecialchars($cf['uom']) ?></td>
                                <td class="text-right">Rp <?= rupiah($cf['value']) ?: '0' ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="col-md-7 mb-3">
                    <h6 class="font-weight-bold">Forecast vs Actual &amp; Akurasi (Spec L7 &amp; UAT L9.7)</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="thead-light">
                                <tr>
                                    <th>Bulan</th>
                                    <th class="text-right">Forecast Awal<br><small>(Qty / W.Val)</small></th>
                                    <th class="text-right">Confirmed Aktual<br><small>(Qty / Nilai)</small></th>
                                    <th class="text-right">Delivered<br><small>(Qty)</small></th>
                                    <th class="text-right">Omzet Invoice<br><small>(Accounting)</small></th>
                                    <th class="text-right">Selisih<br><small>(Qty / Nilai)</small></th>
                                    <th class="text-center">Tepat Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($df['forecast_vs_actual'])): ?>
                                <tr><td colspan="7" class="text-center text-muted">Belum ada data forecast/aktual pada tahun ini.</td></tr>
                            <?php else: foreach ($df['forecast_vs_actual'] as $sn):
                                $vq = (float)($sn['variance_qty'] ?? 0);
                                $vv = (float)($sn['variance_value'] ?? 0);
                            ?>
                                <tr>
                                    <td class="text-nowrap"><strong><?= htmlspecialchars($sn['month']) ?></strong></td>
                                    <td class="text-right text-nowrap">
                                        <?= number_format((float)$sn['snap_gross_qty'], 1) ?> u<br>
                                        <small class="text-muted">Rp <?= rupiah($sn['snap_weighted_value']) ?: '0' ?></small>
                                    </td>
                                    <td class="text-right text-nowrap">
                                        <strong class="text-success"><?= number_format((float)$sn['actual_confirmed_qty'], 1) ?> u</strong><br>
                                        <small>Rp <?= rupiah($sn['actual_confirmed_value']) ?: '0' ?></small>
                                    </td>
                                    <td class="text-right text-nowrap"><?= number_format((float)$sn['actual_delivered_qty'], 1) ?> u</td>
                                    <td class="text-right text-nowrap text-success font-weight-bold">Rp <?= rupiah($sn['actual_invoice_revenue']) ?: '0' ?></td>
                                    <td class="text-right text-nowrap">
                                        <span class="<?= $vq >= 0 ? 'text-success' : 'text-danger' ?>"><?= ($vq >= 0 ? '+' : '') . number_format($vq, 1) ?> u</span><br>
                                        <small class="<?= $vv >= 0 ? 'text-success' : 'text-danger' ?>"><?= ($vv >= 0 ? '+' : '-') . 'Rp ' . (rupiah(abs($vv)) ?: '0') ?></small>
                                    </td>
                                    <td class="text-center">
                                        <?= $sn['ontime_rate_pct'] !== null ? ('<span class="badge badge-info">' . number_format((float)$sn['ontime_rate_pct'], 0) . '%</span>') : '<span class="text-muted">-</span>' ?>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 3: TARGET VS REVENUE (INVOICE ACCOUNTING — SPEC D5 & M) -->
        <div class="tab-pane fade" id="tabRevenue">
            <div class="alert alert-success py-2 small">
                <strong>Sumber Tunggal Omzet Realisasi (Spec M):</strong> Faktur Penjualan / Invoice Accounting berstatus <strong>POSTED</strong> (non-PROFORMA, dikurangi retur, dikali kurs).
                Sinkronisasi terakhir: <strong><?= htmlspecialchars($inv['last_invoice_at'] ?: 'Belum ada invoice POSTED') ?></strong>
                <?= !empty($inv['draft_count_bulan']) ? ' • <span class="badge badge-warning">' . (int)$inv['draft_count_bulan'] . ' Invoice DRAFT belum diposting</span>' : '' ?>
            </div>

            <div class="row mb-3">
                <div class="col-md-3">
                    <div class="border rounded p-3 h-100">
                        <small class="text-muted font-weight-bold">OMZET HARIAN (<?= htmlspecialchars($inv['ref_date']) ?>)</small>
                        <h5 class="font-weight-bold text-success mb-1">Rp <?= rupiah($inv['omzet_harian']) ?: '0' ?></h5>
                        <small class="text-muted">Target/hr: Rp <?= rupiah($inv['target_harian']) ?: '0' ?> (<strong><?= number_format((float)$inv['achievement_harian_pct'], 1) ?>%</strong> | Cap: <?= number_format((float)$inv['kpi_harian_capped_pct'], 1) ?>%)</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border rounded p-3 h-100">
                        <small class="text-muted font-weight-bold">OMZET BULANAN (<?= htmlspecialchars($f['selected_ym']) ?>)</small>
                        <h5 class="font-weight-bold text-primary mb-1">Rp <?= rupiah($inv['omzet_bulanan']) ?: '0' ?></h5>
                        <small class="text-muted">Target: Rp <?= rupiah($inv['target_bulanan']) ?: '0' ?> (<strong><?= number_format((float)$inv['achievement_bulanan_pct'], 1) ?>%</strong>)</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border rounded p-3 h-100">
                        <small class="text-muted font-weight-bold">OMZET TAHUNAN / YTD (<?= (int)$f['tahun'] ?>)</small>
                        <h5 class="font-weight-bold text-dark mb-1">Rp <?= rupiah($inv['omzet_ytd']) ?: '0' ?></h5>
                        <small class="text-muted">Target Thn: Rp <?= rupiah($inv['target_tahunan']) ?: '0' ?> (<strong><?= number_format((float)$inv['achievement_ytd_pct'], 1) ?>%</strong>)</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border rounded p-3 h-100 bg-light">
                        <small class="text-muted font-weight-bold">PROYEKSI AKHIR TAHUN (TERPISAH)</small>
                        <h5 class="font-weight-bold text-info mb-1">Rp <?= rupiah($inv['projected_eoy_weighted']) ?: '0' ?></h5>
                        <small class="text-muted">YTD Aktual + Weighted Forecast Sisa Tahun (Rp <?= rupiah($inv['remaining_weighted_forecast']) ?: '0' ?>)</small>
                    </div>
                </div>
            </div>

            <div style="height: 240px; position: relative;" class="mb-4">
                <canvas id="chartDailyInvoice"></canvas>
            </div>

            <h6 class="font-weight-bold">Pivot Silang Omzet Invoice: Kategori Marketing × Kategori Produk (Spec M5)</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-striped">
                    <thead class="thead-light">
                        <tr>
                            <th>Kategori Marketing</th>
                            <?php foreach (($inv['pivot_categories'] ?? []) as $cat): ?>
                                <th class="text-right"><?= htmlspecialchars($cat) ?></th>
                            <?php endforeach; ?>
                            <th class="text-right">Total Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($inv['pivot_matrix'])): ?>
                        <tr><td colspan="<?= count($inv['pivot_categories'] ?? []) + 2 ?>" class="text-center text-muted py-3">Belum ada line item invoice POSTED pada bulan ini.</td></tr>
                    <?php else:
                        $colTotals = array_fill_keys($inv['pivot_categories'] ?? [], 0.0);
                        $grand = 0.0;
                        foreach ($inv['pivot_matrix'] as $pmRow):
                            $grand += (float)$pmRow['total'];
                    ?>
                        <tr>
                            <td class="font-weight-bold"><?= htmlspecialchars($pmRow['nama_marketing']) ?></td>
                            <?php foreach (($inv['pivot_categories'] ?? []) as $cat):
                                $cv = (float)($pmRow['categories'][$cat] ?? 0);
                                $colTotals[$cat] += $cv;
                            ?>
                                <td class="text-right">Rp <?= rupiah($cv) ?: '0' ?></td>
                            <?php endforeach; ?>
                            <td class="text-right font-weight-bold text-success">Rp <?= rupiah($pmRow['total']) ?: '0' ?></td>
                        </tr>
                    <?php endforeach; ?>
                        <tr class="font-weight-bold bg-light">
                            <td>Total Kategori Produk</td>
                            <?php foreach (($inv['pivot_categories'] ?? []) as $cat): ?>
                                <td class="text-right">Rp <?= rupiah($colTotals[$cat]) ?: '0' ?></td>
                            <?php endforeach; ?>
                            <td class="text-right text-success">Rp <?= rupiah($grand) ?: '0' ?></td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 4: PENILAIAN KPI MARKETING (6 INDIKATOR + KATEGORI PERSENTASE) -->
        <div class="tab-pane fade" id="tabKpi">
            <?php
            $namaBulanId = [1=>'JANUARI',2=>'FEBRUARI',3=>'MARET',4=>'APRIL',5=>'MEI',6=>'JUNI',7=>'JULI',8=>'AGUSTUS',9=>'SEPTEMBER',10=>'OKTOBER',11=>'NOVEMBER',12=>'DESEMBER'];
            $bulanNum    = (int)$f['bulan'];
            $semesterLbl = $bulanNum <= 6 ? 'SEMESTER I' : 'SEMESTER II';
            $bulanLbl    = $namaBulanId[$bulanNum] ?? strtoupper(date('F', mktime(0, 0, 0, $bulanNum, 1)));
            $kpiColKeys  = ['laporan_funnel', 'omset', 'new_customer', 'closing_deal', 'penawaran', 'demo_presentasi'];
            $colSums     = array_fill_keys($kpiColKeys, 0.0);
            $colCounts   = array_fill_keys($kpiColKeys, 0);
            $totalSum    = 0.0;
            $totalCnt    = 0;
            ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
                <div class="small text-muted">
                    <?php if ($kpiRange): ?>
                    <strong>Rata-rata KPI Marketing <?= $namaBulanId[$kpiRange['dari']] ?> s/d <?= $namaBulanId[$kpiRange['sampai']] ?> <?= (int)$f['tahun'] ?>:</strong>
                    Rata-rata dari penilaian tiap bulan.
                    <?php else: ?>
                    <strong>Penilaian KPI Marketing <?= $semesterLbl ?> &mdash; <?= $bulanLbl ?> <?= (int)$f['tahun'] ?>:</strong>
                    Rata-rata persentase capaian 6 indikator utama.
                    <?php endif; ?> Target per marketing dapat diatur di <a href="<?= base_url('marketing_config?tahun=' . (int)$f['tahun'] . '&tab=targets') ?>" class="font-weight-bold">Master Konfigurasi</a>.
                </div>
                <div class="d-flex flex-wrap align-items-center" style="gap: 6px; font-size: 11.5px;">
                    <span class="badge px-2 py-1" style="background:#16a34a;color:#fff;">90–100: Sangat Baik</span>
                    <span class="badge px-2 py-1" style="background:#2563eb;color:#fff;">80–89: Baik</span>
                    <span class="badge px-2 py-1" style="background:#94a3b8;color:#fff;">70–79: Biasa saja</span>
                    <span class="badge px-2 py-1" style="background:#f97316;color:#fff;">60–69: Buruk</span>
                    <span class="badge px-2 py-1" style="background:#ef4444;color:#fff;">&lt;60: Sangat Buruk</span>
                </div>
            </div>
            <?php if (!empty($can_input_kpi)): ?>
            <div class="mb-3">
                <button type="button" class="btn btn-sm btn-primary btn-kpi-manual"><i class="fas fa-edit mr-1"></i> Input Manual</button>
                <small class="text-muted ml-2">Angka manual menggantikan hitungan otomatis. Kolom yang kosong tetap dihitung sistem.</small>
            </div>
            <?php endif; ?>
            <form method="get" action="<?= base_url('marketing_dashboard/kpi') ?>#tabKpi" class="border rounded p-2 mb-3" id="formKpiRange">
                <?php foreach ($f as $fk => $fv): if (in_array($fk, ['tahun', 'kpi_dari', 'kpi_sampai', 'selected_ym'], true) || $fv === null || $fv === '') continue; ?>
                    <input type="hidden" name="<?= htmlspecialchars($fk) ?>" value="<?= htmlspecialchars((string)$fv) ?>">
                <?php endforeach; ?>
                <div class="d-flex flex-wrap align-items-end" style="gap: 8px;">
                    <?php foreach (['kpi_dari' => ['Dari bulan', $kpiRange['dari'] ?? 1], 'kpi_sampai' => ['Sampai bulan', $kpiRange['sampai'] ?? $bulanNum]] as $rk => $rv): ?>
                    <div>
                        <label class="small font-weight-bold mb-1" for="<?= $rk ?>"><?= $rv[0] ?></label>
                        <select name="<?= $rk ?>" id="<?= $rk ?>" class="form-control form-control-sm">
                            <?php foreach ($namaBulanId as $rb => $rbNama): ?>
                                <option value="<?= $rb ?>" <?= $rb === (int)$rv[1] ? 'selected' : '' ?>><?= ucfirst(strtolower($rbNama)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endforeach; ?>
                    <div>
                        <label class="small font-weight-bold mb-1" for="kpiRangeTahun">Tahun</label>
                        <select name="tahun" id="kpiRangeTahun" class="form-control form-control-sm">
                            <?php for ($y = min((int)$f['tahun'], (int)date('Y') - 1); $y <= max((int)$f['tahun'], (int)date('Y')); $y++): ?>
                                <option value="<?= $y ?>" <?= $y === (int)$f['tahun'] ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-calendar-alt mr-1"></i> Tampilkan Rata-rata</button>
                    <?php if ($kpiRange): ?>
                        <a href="<?= base_url('marketing_dashboard/kpi?' . http_build_query(array_filter(array_diff_key($f, ['kpi_dari' => 1, 'kpi_sampai' => 1, 'selected_ym' => 1]), function ($v) { return $v !== null && $v !== ''; }))) ?>#tabKpi" id="kpiRangeReset" class="btn btn-sm btn-outline-secondary">Kembali ke per bulan</a>
                    <?php endif; ?>
                </div>
            </form>
            <?php if ($kpiRange): ?>
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-hover mb-0" id="tblKpiRange">
                    <thead class="thead-light">
                        <tr class="text-center">
                            <th class="text-left align-middle">NAMA MARKETING</th>
                            <?php foreach (['LAPORAN FUNEL', 'OMZET', 'NEW CUSTOMER', 'CLOSING DEAL', 'PENAWARAN', 'DEMO / PRESENTASI'] as $rh): ?>
                                <th class="align-middle"><?= $rh ?></th>
                            <?php endforeach; ?>
                            <th class="align-middle">RATA-RATA TOTAL</th>
                            <th class="align-middle">KATEGORI</th>
                            <th class="align-middle">RINCIAN</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $rangeLen = $kpiRange['sampai'] - $kpiRange['dari'] + 1;
                    foreach ($kpiRange['rows'] as $rr):
                        $av = $rr['average'];
                        if ($av['total_penilaian'] !== null) { $totalSum += $av['total_penilaian']; $totalCnt++; }
                    ?>
                        <tr>
                            <td class="font-weight-bold align-middle"><?= htmlspecialchars($rr['nama_marketing']) ?></td>
                            <?php foreach ($kpiColKeys as $ck):
                                if ($av['pct'][$ck] !== null) { $colSums[$ck] += $av['pct'][$ck]; $colCounts[$ck]++; }
                            ?>
                                <td class="text-center align-middle font-weight-bold"><?= $av['pct'][$ck] !== null ? number_format($av['pct'][$ck], 2, ',', '.') . '%' : '<span class="text-muted">-</span>' ?></td>
                            <?php endforeach; ?>
                            <td class="text-center align-middle">
                                <div class="font-weight-bold" style="font-size: 13.5px;"><?= $av['total_penilaian'] !== null ? number_format($av['total_penilaian'], 2, ',', '.') . '%' : '-' ?></div>
                                <small class="text-muted text-nowrap"><?= count($av['months_counted']) ?> dari <?= $rangeLen ?> bulan</small>
                            </td>
                            <td class="text-center align-middle text-nowrap">
                                <span class="badge px-2 py-1" style="background:<?= htmlspecialchars($av['kategori']['bg']) ?>;color:<?= htmlspecialchars($av['kategori']['color']) ?>;font-size:11.5px;"><?= htmlspecialchars($av['kategori']['label']) ?></span>
                            </td>
                            <td class="text-center align-middle">
                                <button type="button" class="btn btn-xs btn-outline-primary btn-kpi-range-detail" data-kpi='<?= htmlspecialchars(json_encode($rr), ENT_QUOTES, 'UTF-8') ?>'><i class="fas fa-search-plus"></i> Per bulan</button>
                                <?php if (!empty($can_input_kpi)): ?>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-kpi-manual mt-1" data-marketing="<?= (int)$rr['marketing_id'] ?>"><i class="fas fa-edit"></i> Input</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <?php $avgTotal = $totalCnt > 0 ? round($totalSum / $totalCnt, 2) : null;
                    $avgKat = Marketing_kpi_engine::resolveKategoriPenilaian($avgTotal); ?>
                    <tfoot>
                        <tr class="bg-light font-weight-bold text-center">
                            <td class="text-left">RATA-RATA TIM</td>
                            <?php foreach ($kpiColKeys as $ck): ?>
                                <td><?= $colCounts[$ck] > 0 ? number_format($colSums[$ck] / $colCounts[$ck], 2, ',', '.') . '%' : '-' ?></td>
                            <?php endforeach; ?>
                            <td><?= $avgTotal !== null ? number_format($avgTotal, 2, ',', '.') . '%' : '-' ?></td>
                            <td><span class="badge px-2 py-1" style="background:<?= htmlspecialchars($avgKat['bg']) ?>;color:<?= htmlspecialchars($avgKat['color']) ?>;font-size:11.5px;"><?= htmlspecialchars($avgKat['label']) ?></span></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="small text-muted mt-2 mb-0">Bulan yang belum ada datanya sama sekali tidak ikut dihitung. Indikator yang belum punya target di suatu bulan dilewati untuk bulan itu.</p>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-hover mb-0">
                    <thead class="thead-light">
                        <tr class="text-center">
                            <th class="text-left align-middle">NAMA MARKETING</th>
                            <th class="align-middle">LAPORAN FUNEL</th>
                            <th class="align-middle">OMZET</th>
                            <th class="align-middle">NEW CUSTOMER<br><small class="font-weight-normal text-muted">(MIN 4)</small></th>
                            <th class="align-middle">CLOSING DEAL<br><small class="font-weight-normal text-muted">(MIN 4)</small></th>
                            <th class="align-middle">PENAWARAN<br><small class="font-weight-normal text-muted">(MIN 40)</small></th>
                            <th class="align-middle">DEMO / PRESENTASI<br><small class="font-weight-normal text-muted">(MIN 4)</small></th>
                            <th class="align-middle">TOTAL PENILAIAN</th>
                            <th class="align-middle">KATEGORI</th>
                            <th class="align-middle">RINCIAN</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($kpiRows as $kr):
                        $p6 = $kr['penilaian_kpi'] ?? null;
                        $inds = $p6['indicators'] ?? [];
                        $totPct = $p6['total_penilaian'] ?? null;
                        $kat = $p6['kategori'] ?? ['label' => 'Belum Dinilai', 'bg' => '#e2e8f0', 'color' => '#475569'];
                        if ($totPct !== null) {
                            $totalSum += (float)$totPct;
                            $totalCnt++;
                        }
                    ?>
                        <tr>
                            <td class="font-weight-bold align-middle"><?= htmlspecialchars($kr['nama_marketing']) ?></td>
                            <?php foreach ($kpiColKeys as $ck):
                                $ind = $inds[$ck] ?? ['actual' => 0, 'target' => null, 'pct' => null, 'is_money' => false];
                                if ($ind['pct'] !== null) {
                                    $colSums[$ck] += (float)$ind['pct'];
                                    $colCounts[$ck]++;
                                }
                                $actDisp = !empty($ind['is_money']) ? ('Rp ' . (rupiah($ind['actual']) ?: '0')) : number_format((float)$ind['actual'], 0, ',', '.');
                                $tgtDisp = $ind['target'] !== null
                                    ? (!empty($ind['is_money']) ? ('Rp ' . (rupiah($ind['target']) ?: '0')) : number_format((float)$ind['target'], 0, ',', '.'))
                                    : '-';
                            ?>
                                <td class="text-center align-middle">
                                    <?php if ($ind['pct'] !== null): ?>
                                        <div class="font-weight-bold"><?= number_format((float)$ind['pct'], 2, ',', '.') ?>%</div>
                                        <small class="text-muted text-nowrap"><?= $actDisp ?> / <?= $tgtDisp ?></small>
                                        <?php if (!empty($ind['is_manual'])): ?><br><span class="badge badge-info">Manual</span><?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <br><small class="text-muted"><?= $actDisp ?> / belum diatur</small>
                                        <?php if (!empty($ind['is_manual'])): ?><br><span class="badge badge-info">Manual</span><?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <td class="text-center align-middle font-weight-bold" style="font-size: 13.5px;">
                                <?= $totPct !== null ? (number_format((float)$totPct, 2, ',', '.') . '%') : '-' ?>
                            </td>
                            <td class="text-center align-middle text-nowrap">
                                <span class="badge px-2 py-1" style="background:<?= htmlspecialchars($kat['bg']) ?>;color:<?= htmlspecialchars($kat['color']) ?>;font-size:11.5px;">
                                    <?= htmlspecialchars($kat['label']) ?>
                                </span>
                            </td>
                            <td class="text-center align-middle">
                                <button type="button" class="btn btn-xs btn-outline-primary btn-kpi-detail" data-kpi='<?= htmlspecialchars(json_encode($kr), ENT_QUOTES, 'UTF-8') ?>'>
                                    <i class="fas fa-search-plus"></i> Rincian
                                </button>
                                <?php if (!empty($can_input_kpi)): ?>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-kpi-manual mt-1" data-marketing="<?= (int)$kr['marketing_id'] ?>">
                                    <i class="fas fa-edit"></i> Input
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <?php if (!empty($kpiRows)):
                        $avgTotal = $totalCnt > 0 ? round($totalSum / $totalCnt, 2) : null;
                        $avgKat = Marketing_kpi_engine::resolveKategoriPenilaian($avgTotal);
                    ?>
                    <tfoot>
                        <tr class="bg-light font-weight-bold text-center">
                            <td class="text-left">RATA-RATA TIM</td>
                            <?php foreach ($kpiColKeys as $ck): ?>
                                <td><?= $colCounts[$ck] > 0 ? (number_format($colSums[$ck] / $colCounts[$ck], 2, ',', '.') . '%') : '-' ?></td>
                            <?php endforeach; ?>
                            <td><?= $avgTotal !== null ? (number_format($avgTotal, 2, ',', '.') . '%') : '-' ?></td>
                            <td>
                                <span class="badge px-2 py-1" style="background:<?= htmlspecialchars($avgKat['bg']) ?>;color:<?= htmlspecialchars($avgKat['color']) ?>;font-size:11.5px;">
                                    <?= htmlspecialchars($avgKat['label']) ?>
                                </span>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                    <?php endif; ?>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- TAB 5: MONITORING WEEKLY PLAN, DAILY ACTIVITY, PROSPECT & OVERDUE ALERT -->
        <div class="tab-pane fade" id="tabOpsMon">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                <h6 class="font-weight-bold text-danger mb-0"><i class="fas fa-exclamation-triangle mr-1"></i> Follow-up Overdue Alert (&gt;30 Hari Tanpa Kontak Aktual — Spec D3 &amp; F)</h6>
                <?php if ($is_manager && count($overdue) > 0): ?>
                    <button type="button" id="btnSendOverdueWa" class="btn btn-xs btn-success"><i class="fab fa-whatsapp mr-1"></i> Kirim Rekap WA Overdue Sekarang</button>
                <?php endif; ?>
            </div>
            <div class="table-responsive mb-4">
                <table class="table table-sm table-bordered">
                    <thead class="thead-light"><tr><th>Opportunity</th><th>Prospect</th><th>Owner</th><th>Funnel</th><th>Kontak Terakhir</th><th>Hari Terlambat</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php if (empty($overdue)): ?>
                        <tr><td colspan="7" class="text-center text-success py-2">Tidak ada Opportunity aktif yang overdue &gt;30 hari.</td></tr>
                    <?php else: foreach ($overdue as $ov): ?>
                        <tr class="table-danger">
                            <td><code><?= htmlspecialchars($ov['opportunity_code']) ?></code> — <?= htmlspecialchars($ov['title']) ?></td>
                            <td><?= htmlspecialchars($ov['prospect_nama'] ?: '-') ?></td>
                            <td><?= htmlspecialchars($ov['owner_nama'] ?: '-') ?></td>
                            <td><span class="badge badge-danger"><?= htmlspecialchars($ov['funnel_status']) ?></span></td>
                            <td><?= htmlspecialchars($ov['last_actual_contact_date'] ?: 'Belum ada kontak') ?></td>
                            <td class="font-weight-bold text-danger"><?= (int)$ov['days_since_contact'] ?> hari</td>
                            <td><a href="<?= base_url('marketing_pipeline/detail/' . (int)$ov['id']) ?>" class="btn btn-xs btn-danger">Tindak Lanjut</a></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <div class="border rounded p-3 h-100">
                        <h6 class="font-weight-bold">Weekly Plan Monitoring</h6>
                        <ul class="list-unstyled small mb-2">
                            <li>Approved: <strong class="text-success"><?= (int)$planSum['Approved'] ?></strong> (Realized: <strong><?= (int)$planSum['Realized'] ?></strong>)</li>
                            <li>Submitted (Pending GM): <strong class="text-warning"><?= (int)$planSum['Submitted'] ?></strong></li>
                            <li>Draft / Revision / Rejected: <?= (int)$planSum['Draft'] ?> / <?= (int)$planSum['Revision'] ?> / <?= (int)$planSum['Rejected'] ?></li>
                        </ul>
                        <a href="<?= base_url('marketing_plan') ?>" class="btn btn-xs btn-outline-primary">Buka Weekly Plan →</a>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="border rounded p-3 h-100">
                        <h6 class="font-weight-bold">Daily Activity Monitoring</h6>
                        <ul class="list-unstyled small mb-2">
                            <li>Verified (Sah KPI): <strong class="text-success"><?= (int)$actSum['Verified'] ?></strong></li>
                            <li>Pending Verification: <strong class="text-warning"><?= (int)$actSum['Submitted'] ?></strong></li>
                            <li>Planned vs Unplanned: <strong><?= (int)$actSum['Planned'] ?></strong> vs <strong><?= (int)$actSum['Unplanned'] ?></strong></li>
                            <li>Prospek: <span class="badge badge-info">COOL <?= (int)($actSum['COOL'] ?? 0) ?></span> <span class="badge badge-warning">WARM <?= (int)($actSum['WARM'] ?? 0) ?></span> <span class="badge badge-danger">HOT <?= (int)($actSum['HOT'] ?? 0) ?></span></li>
                        </ul>
                        <a href="<?= base_url('marketing_plan/daily') ?>" class="btn btn-xs btn-outline-success">Buka Daily Activity →</a>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="border rounded p-3 h-100">
                        <h6 class="font-weight-bold">Prospect &amp; New Prospect</h6>
                        <ul class="list-unstyled small mb-2">
                            <li>Total Prospect Master: <strong><?= (int)$prSum['total_prospects'] ?></strong></li>
                            <li>New Prospect Bulan Ini: <strong class="text-primary"><?= (int)$prSum['new_this_month'] ?></strong></li>
                            <li>Indikasi Grup Duplikat: <strong class="<?= $prSum['duplicate_groups'] > 0 ? 'text-danger' : 'text-success' ?>"><?= (int)$prSum['duplicate_groups'] ?></strong></li>
                        </ul>
                        <a href="<?= base_url('calonpelanggan') ?>" class="btn btn-xs btn-outline-secondary">Buka Master Calon Pelanggan →</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL DRILL-DOWN KPI PER MARKETING (SPEC F & G) -->
<div class="modal fade" id="modalKpiDetail" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Rincian KPI &amp; Penelusuran Sumber — <span id="kdName"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="kdBody"></div>
        </div>
    </div>
</div>
<?php if (!empty($can_input_kpi)):
    $kmPeople = [];
    foreach ($marketing_users as $mu) { $kmPeople[(int)$mu['pengguna_id']] = $mu['nama']; }
    foreach (array_merge($kpiRows, $kpiRange['rows'] ?? []) as $kr) { $kmPeople[(int)$kr['marketing_id']] = $kr['nama_marketing']; }
    $kmCols = ['laporan_funnel' => 'Laporan Funnel', 'omset' => 'Omzet (Rp)', 'new_customer' => 'New Customer', 'closing_deal' => 'Closing Deal', 'penawaran' => 'Penawaran', 'demo_presentasi' => 'Demo / Presentasi'];
?>
<!-- MODAL INPUT MANUAL AKTUAL KPI -->
<div class="modal fade" id="modalKpiManual" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <form class="modal-content" id="formKpiManual" autocomplete="off">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Input Manual KPI Marketing</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row mb-2">
                    <div class="col-md-5">
                        <label class="small font-weight-bold mb-1" for="kmMarketing">Marketing</label>
                        <select id="kmMarketing" name="marketing_id" class="form-control form-control-sm">
                            <?php foreach ($kmPeople as $kmId => $kmNama): ?>
                                <option value="<?= $kmId ?>"><?= htmlspecialchars($kmNama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="small font-weight-bold mb-1" for="kmTahun">Tahun</label>
                        <select id="kmTahun" name="tahun" class="form-control form-control-sm">
                            <?php for ($y = min((int)$f['tahun'], (int)date('Y') - 1); $y <= max((int)$f['tahun'], (int)date('Y')); $y++): ?>
                                <option value="<?= $y ?>" <?= $y === (int)$f['tahun'] ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <p class="small text-muted mb-2">Isi angka hasilnya (aktual), bukan persentase. Kosongkan kolom yang mau dihitung otomatis. Isi 0 kalau hasilnya memang nol. Target diatur di <a href="<?= base_url('marketing_config?tahun=' . (int)$f['tahun'] . '&tab=targets') ?>">Master Konfigurasi</a>.</p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="thead-light"><tr><th>Bulan</th><?php foreach ($kmCols as $kmLbl): ?><th class="text-center"><?= $kmLbl ?></th><?php endforeach; ?></tr></thead>
                        <tbody>
                        <?php foreach ($namaBulanId as $kmBln => $kmBlnNama): ?>
                            <tr>
                                <td class="font-weight-bold align-middle"><?= ucfirst(strtolower($kmBlnNama)) ?></td>
                                <?php foreach ($kmCols as $kmKey => $kmLbl): ?>
                                    <td><input type="text" inputmode="numeric" class="form-control form-control-sm text-right km-input" style="min-width: <?= $kmKey === 'omset' ? 140 : 80 ?>px;" name="months[<?= $kmBln ?>][<?= $kmKey ?>]" data-bulan="<?= $kmBln ?>" data-key="<?= $kmKey ?>" aria-label="<?= $kmLbl . ' ' . ucfirst(strtolower($kmBlnNama)) ?>"></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary" id="kmSimpan"><i class="fas fa-save mr-1"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
</div><!-- /.mkt-v2 -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.jQuery && $.fn.select2) {
        $('#kpiProspectFilter').select2({
            width: '100%',
            placeholder: 'Semua Prospect / Customer',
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
    if (typeof Chart !== 'undefined') {
        const pipeMonths = <?= json_encode($pm['by_month']) ?>;
        const elPipe = document.getElementById('chartPipelineMonthly');
        if (elPipe && pipeMonths.length) {
            new Chart(elPipe.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: pipeMonths.map(x => x.month),
                    datasets: [
                        { label: 'Gross Pipeline', data: pipeMonths.map(x => x.gross), backgroundColor: 'rgba(37, 99, 235, 0.45)', borderColor: '#2563eb', borderWidth: 1 },
                        { label: 'Weighted Pipeline', data: pipeMonths.map(x => x.weighted), backgroundColor: 'rgba(124, 58, 237, 0.75)', borderColor: '#7c3aed', borderWidth: 1 }
                    ]
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { yAxes: [{ ticks: { beginAtZero: true } }] } }
            });
        }

        const dailySeries = <?= json_encode($inv['daily_series'] ?? []) ?>;
        const elDaily = document.getElementById('chartDailyInvoice');
        if (elDaily && dailySeries.length) {
            new Chart(elDaily.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: dailySeries.map(x => x.label),
                    datasets: [
                        { label: 'Omzet Invoice Harian', data: dailySeries.map(x => x.omzet), backgroundColor: 'rgba(16, 185, 129, 0.7)' },
                        { label: 'Target Harian', type: 'line', data: dailySeries.map(x => x.target_harian), borderColor: '#ef4444', fill: false, pointRadius: 0 }
                    ]
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { yAxes: [{ ticks: { beginAtZero: true } }] } }
            });
        }
    }

    const escHtml = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    $(document).on('click', '.btn-kpi-detail', function() {
        const row = $(this).data('kpi');
        const p6 = row.penilaian_kpi || {};
        const kat = p6.kategori || { label: 'Belum Dinilai', bg: '#e2e8f0', color: '#475569' };
        const totDisp = p6.total_penilaian != null ? (Number(p6.total_penilaian).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%') : '-';
        $('#kdName').text(row.nama_marketing + ' — Total Penilaian: ' + totDisp + ' (' + kat.label + ')');

        const sourceNotes = {
            laporan_funnel: 'Daily Activity / Data Funnel (non-Rejected)',
            omset: 'Invoice Accounting POSTED (Net)',
            new_customer: 'Master Pelanggan Baru bulan terpilih',
            closing_deal: 'Opportunity CLOSED-WON bulan terpilih',
            penawaran: 'Form Permintaan Penawaran (FPP) & Quotation',
            demo_presentasi: 'Pengajuan Demo, Form Presentase & Daily Activity'
        };
        let html = '<h6 class="font-weight-bold mb-2">Rincian 6 Indikator Penilaian KPI</h6>';
        html += '<table class="table table-sm table-bordered mb-3"><thead class="thead-light"><tr><th>Indikator</th><th>Sumber Data</th><th class="text-right">Aktual</th><th class="text-right">Target</th><th class="text-right">Capaian (%)</th></tr></thead><tbody>';
        Object.keys(p6.indicators || {}).forEach(k => {
            const ind = p6.indicators[k];
            const fmtV = v => ind.is_money ? ('Rp ' + Math.round(Number(v || 0)).toLocaleString('id-ID')) : Number(v || 0).toLocaleString('id-ID');
            const pctStr = ind.pct != null ? (Number(ind.pct).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%') : '<span class="text-muted">Target belum diatur</span>';
            html += `<tr><td class="font-weight-bold">${escHtml(ind.label)}</td><td class="small text-muted">${escHtml(ind.is_manual ? 'Input manual' : (sourceNotes[k] || '-'))}</td><td class="text-right">${fmtV(ind.actual)}</td><td class="text-right">${ind.target != null ? fmtV(ind.target) : '-'}</td><td class="text-right font-weight-bold">${pctStr}</td></tr>`;
        });
        html += `<tr class="table-light font-weight-bold"><td colspan="4" class="text-right">TOTAL PENILAIAN (Rata-rata)</td><td class="text-right">${escHtml(totDisp)} <span class="badge ml-1" style="background:${escHtml(kat.bg)};color:${escHtml(kat.color)};">${escHtml(kat.label)}</span></td></tr>`;
        html += '</tbody></table>';

        const dd = row.drilldown || {};
        html += `<div class="small text-muted">
            <strong>Penelusuran Record Sumber:</strong><br>
            Approved Plans: <code>${escHtml((dd.approved_plans || []).join(', ') || '-')}</code><br>
            Verified Activities: <code>${escHtml((dd.verified_activities || []).slice(0, 15).join(', ') || '-')}</code><br>
            Active Opportunities: <code>${escHtml((dd.active_opps || []).join(', ') || '-')}</code><br>
            Closing Deal (CLOSED-WON): <code>${escHtml((dd.won_opps || []).join(', ') || '-')}</code>
        </div>`;
        $('#kdBody').html(html);
        $('#modalKpiDetail').modal('show');
    });

    // --- Input manual aktual KPI ---
    const kmDigits = v => String(v == null ? '' : v).replace(/\D/g, '');
    const kmFormat = v => v === '' ? '' : v.replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    let kmReq = 0;
    function kmLoad() {
        const req = ++kmReq;
        $('.km-input').val('').prop('disabled', true);
        $('#kmSimpan').prop('disabled', true);
        $.getJSON('<?= base_url('marketing_config/kpi_manual_year') ?>', { tahun: $('#kmTahun').val(), marketing_id: $('#kmMarketing').val() })
            .done(res => {
                if (req !== kmReq) return;
                if (!res || res.status !== 'success') {
                    Swal.fire('Gagal', (res && res.message) || 'Data KPI manual gagal dimuat.', 'error');
                    return;
                }
                $('.km-input').each(function() {
                    const row = res.data[$(this).data('bulan')];
                    const val = row ? row[$(this).data('key')] : null;
                    $(this).val(val == null ? '' : kmFormat(String(Math.round(Number(val)))));
                }).prop('disabled', false);
                $('#kmSimpan').prop('disabled', false);
            })
            .fail(() => { if (req === kmReq) Swal.fire('Error', 'Data KPI manual gagal dimuat.', 'error'); });
    }
    $(document).on('click', '.btn-kpi-manual', function() {
        const mkt = $(this).data('marketing') || '<?= (int)($f['marketing_id'] ?? 0) ?>';
        if ($('#kmMarketing option[value="' + mkt + '"]').length) $('#kmMarketing').val(String(mkt));
        $('#modalKpiManual').modal('show');
        kmLoad();
    });
    $('#kmMarketing, #kmTahun').on('change', kmLoad);
    $('.km-input').on('input', function() { this.value = kmFormat(kmDigits(this.value)); });
    $('#formKpiManual').on('submit', function(e) {
        e.preventDefault();
        const data = $(this).serializeArray().map(x => x.name.indexOf('months[') === 0 ? { name: x.name, value: kmDigits(x.value) } : x);
        $('#kmSimpan').prop('disabled', true);
        $.post('<?= base_url('marketing_config/save_kpi_manual') ?>', data, null, 'json')
            .done(res => {
                if (res && res.status === 'success') {
                    Swal.fire('Tersimpan', res.message, 'success').then(() => { location.hash = 'tabKpi'; location.reload(); });
                } else {
                    $('#kmSimpan').prop('disabled', false);
                    Swal.fire('Gagal', (res && res.message) || 'KPI manual gagal disimpan.', 'error');
                }
            })
            .fail(() => { $('#kmSimpan').prop('disabled', false); Swal.fire('Error', 'Gagal terhubung ke server.', 'error'); });
    });
    if (location.hash === '#tabKpi' || <?= $kpiRange ? 'true' : 'false' ?>) $('a[href="#tabKpi"]').tab('show');

    $(document).on('click', '.btn-kpi-range-detail', function() {
        const row = $(this).data('kpi');
        const nm = <?= json_encode(array_map(function ($b) { return ucfirst(strtolower($b)); }, $namaBulanId)) ?>;
        const keys = <?= json_encode($kpiColKeys) ?>;
        const pc = v => v == null ? '-' : Number(v).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';
        $('#kdName').text(row.nama_marketing + ' — Rata-rata: ' + pc(row.average.total_penilaian) + ' (' + row.average.kategori.label + ')');
        let html = '<div class="table-responsive"><table class="table table-sm table-bordered mb-2"><thead class="thead-light"><tr><th>Bulan</th><th>Funnel</th><th>Omzet</th><th>New Cust.</th><th>Closing</th><th>Penawaran</th><th>Demo</th><th>Total</th><th>Sumber</th></tr></thead><tbody>';
        row.months.forEach(m => {
            html += `<tr class="${m.counted ? '' : 'text-muted'}"><td>${escHtml(nm[m.bulan])}</td>`;
            if (m.counted) {
                html += keys.map(k => `<td class="text-right">${pc(m.pct[k])}</td>`).join('') + `<td class="text-right font-weight-bold">${pc(m.total)}</td><td>${m.has_manual ? 'Ada input manual' : 'Otomatis'}</td>`;
            } else {
                html += '<td colspan="8">Belum ada data, tidak ikut dihitung</td>';
            }
            html += '</tr>';
        });
        html += '<tr class="table-light font-weight-bold"><td>Rata-rata</td>' + keys.map(k => `<td class="text-right">${pc(row.average.pct[k])}</td>`).join('') + `<td class="text-right">${pc(row.average.total_penilaian)}</td><td></td></tr></tbody></table></div>`;
        $('#kdBody').html(html);
        $('#modalKpiDetail').modal('show');
    });

    $('#btnSendOverdueWa').on('click', function() {
        Swal.fire({
            title: 'Kirim Rekap WA Overdue (>30 Hari)?',
            text: 'Sistem akan mengirim 1 pesan ringkas ke masing-masing Marketing Owner yang memiliki Opportunity overdue + 1 ringkasan ke GM.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Kirim WA'
        }).then(r => {
            if (!r.isConfirmed && !r.value) return;
            $.post('<?= base_url('marketing_dashboard/cron_overdue_wa') ?>', {}, function(res) {
                if (res && res.status === 'ok') {
                    Swal.fire('Terkirim', `Rekap ${res.overdue_count} Opportunity overdue telah dikirim (${res.messages_sent} pesan WA).`, 'success');
                } else {
                    Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal mengirim rekap WA.', 'error');
                }
            }, 'json');
        });
    });
});
</script>
