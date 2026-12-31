<header class="page-header">
    <h2><i class="fas fa-file-invoice-dollar text-warning"></i>&nbsp;&nbsp;<?= htmlspecialchars($page_title) ?></h2>
</header>

<style>
    .pm-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 3px rgba(15,23,42,.05); }
    .pm-dash-bar { background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%); border: 1px solid #dbeafe; border-radius: 12px; padding: 10px 14px; margin-bottom: 14px; }
    .pm-kpi-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
    @media (max-width: 1100px) { .pm-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 640px)  { .pm-kpi-grid { grid-template-columns: 1fr; } }
    .pm-kpi { background: #fff; border: 1px solid #e2e8f0; border-top: 3px solid #cbd5e1; border-radius: 12px; padding: 14px 16px; display: flex; flex-direction: column; gap: 6px; box-shadow: 0 1px 2px rgba(15,23,42,.04); transition: transform .15s ease, box-shadow .15s ease; }
    .pm-kpi:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(15,23,42,.07); }
    .pm-kpi-slate   { border-top-color: #475569; }
    .pm-kpi-emerald { border-top-color: #10b981; }
    .pm-kpi-blue    { border-top-color: #3b82f6; }
    .pm-kpi-rose    { border-top-color: #ef4444; }
    .pm-kpi-amber   { border-top-color: #f59e0b; }
    .pm-kpi-violet  { border-top-color: #6366f1; }
    .pm-kpi-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
    .pm-kpi-icon { width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
    .pm-ic-slate   { background: #f1f5f9; color: #334155; }
    .pm-ic-emerald { background: #d1fae5; color: #059669; }
    .pm-ic-blue    { background: #dbeafe; color: #2563eb; }
    .pm-ic-rose    { background: #fee2e2; color: #dc2626; }
    .pm-ic-amber   { background: #fef3c7; color: #d97706; }
    .pm-ic-violet  { background: #e0e7ff; color: #4f46e5; }
    .pm-kpi-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; color: #64748b; }
    .pm-kpi-val { font-size: 20px; font-weight: 800; color: #0f172a; line-height: 1.2; display: flex; align-items: center; flex-wrap: wrap; gap: 6px; }
    .pm-kpi-sub { font-size: 12px; color: #64748b; line-height: 1.35; }
    .pm-pill { font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; display: inline-block; }
    .pm-pill-emerald { background: #d1fae5; color: #065f46; }
    .pm-pill-rose    { background: #fee2e2; color: #991b1b; }
    .pm-pill-amber   { background: #fef3c7; color: #92400e; }
    .pm-pill-blue    { background: #dbeafe; color: #1e40af; }
    .pm-mini-bar { height: 6px; background: #f1f5f9; border-radius: 999px; overflow: hidden; display: flex; margin-top: 2px; }
    .pm-mini-seg { height: 100%; transition: width .4s ease; }
    .pm-viz-grid { display: grid; grid-template-columns: 1fr 1.25fr; gap: 12px; margin-bottom: 16px; }
    @media (max-width: 992px) { .pm-viz-grid { grid-template-columns: 1fr; } }
    .pm-viz-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; box-shadow: 0 1px 2px rgba(15,23,42,.04); }
    .pm-viz-title { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .35px; color: #334155; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; }
    .pm-donut-wrap { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
    .pm-donut-box { position: relative; width: 126px; height: 126px; flex-shrink: 0; }
    .pm-donut-center { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; pointer-events: none; }
    .pm-donut-center strong { font-size: 20px; font-weight: 800; color: #0f172a; line-height: 1.1; }
    .pm-donut-center span { font-size: 10px; font-weight: 600; color: #64748b; text-transform: uppercase; }
    .pm-legend { flex: 1; min-width: 190px; display: flex; flex-direction: column; gap: 8px; }
    .pm-legend-row { display: flex; justify-content: space-between; align-items: center; font-size: 12px; gap: 8px; }
    .pm-dot { width: 10px; height: 10px; border-radius: 3px; display: inline-block; margin-right: 6px; flex-shrink: 0; }
    .pm-ratio-row { margin-bottom: 11px; }
    .pm-ratio-row:last-child { margin-bottom: 0; }
    .pm-ratio-head { display: flex; justify-content: space-between; align-items: baseline; font-size: 12px; margin-bottom: 4px; gap: 8px; }
    .pm-ratio-bar { height: 10px; background: #f1f5f9; border-radius: 999px; overflow: hidden; display: flex; }
    .pm-table th { font-size: 11px; text-transform: uppercase; letter-spacing: .3px; background: #f8fafc; color: #475569; border-bottom: 2px solid #e2e8f0; white-space: nowrap; }
    .pm-table td { vertical-align: middle !important; font-size: 13px; }
    .pm-badge-role { font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 999px; background: #e0f2fe; color: #0369a1; }
    .pm-note-snippet { max-width: 250px; white-space: normal; font-size: 12px; color: #334155; }
    .pm-timeline-item { border-left: 3px solid #3b82f6; padding: 8px 12px; background: #f8fafc; border-radius: 0 8px 8px 0; margin-bottom: 10px; }
    .pm-progress { height: 5px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin-top: 4px; }
    .pm-progress-bar { height: 100%; background: #10b981; }
</style>

<div class="row">
    <div class="col-12">
        <!-- Dashboard Ringkasan Collection & Cash Flow (sesuai DASHBOARD TOTAL PIUTANG) -->
        <div class="pm-dash-bar d-flex flex-wrap justify-content-between align-items-center" style="gap:8px;">
            <div class="d-flex align-items-center" style="gap:8px;">
                <span class="pm-kpi-icon pm-ic-blue"><i class="fas fa-chart-pie"></i></span>
                <div>
                    <strong style="font-size:14px;color:#0f172a;">Ringkasan Collection &amp; Cash Flow</strong>
                    <span class="pm-pill pm-pill-blue ml-1" id="kpiYearLabel">Semua Tahun</span>
                </div>
            </div>
            <div class="d-flex align-items-center" style="gap:6px;">
                <label class="mb-0 font-weight-bold text-muted" for="fltTahun" style="font-size:12px;">Periode:</label>
                <select id="fltTahun" class="form-control form-control-sm" style="width:auto;min-width:140px;">
                    <option value="">Semua Tahun</option>
                    <?php foreach (($available_years ?? [date('Y')]) as $yr): ?>
                        <option value="<?= (int) $yr ?>">Tahun <?= (int) $yr ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="pm-kpi-grid">
            <div class="pm-kpi pm-kpi-slate">
                <div class="pm-kpi-head">
                    <span class="pm-kpi-label">Total Penjualan Belum Lunas</span>
                    <span class="pm-kpi-icon pm-ic-slate"><i class="fas fa-file-invoice-dollar"></i></span>
                </div>
                <div class="pm-kpi-val" id="kpiPenjualanAktif">Rp 0</div>
                <div class="pm-kpi-sub" id="kpiAktifCountSub">0 Invoice Aktif &bull; 0 Lunas</div>
            </div>

            <div class="pm-kpi pm-kpi-emerald">
                <div class="pm-kpi-head">
                    <span class="pm-kpi-label">Total Pembayaran Diterima</span>
                    <span class="pm-kpi-icon pm-ic-emerald"><i class="fas fa-hand-holding-usd"></i></span>
                </div>
                <div class="pm-kpi-val text-success">
                    <span id="kpiTotalBayar">Rp 0</span>
                    <span class="pm-pill pm-pill-emerald" id="kpiBayarPct">0%</span>
                </div>
                <div class="pm-mini-bar"><div class="pm-mini-seg" id="barKpiBayar" style="width:0%;background:#10b981;"></div></div>
                <div class="pm-kpi-sub" id="kpiBayarBreakdown">DP: Rp 0 &bull; Cicilan: Rp 0</div>
            </div>

            <div class="pm-kpi pm-kpi-blue">
                <div class="pm-kpi-head">
                    <span class="pm-kpi-label">Sisa Piutang Belum Lunas</span>
                    <span class="pm-kpi-icon pm-ic-blue"><i class="fas fa-wallet"></i></span>
                </div>
                <div class="pm-kpi-val text-primary" id="kpiSisaPiutang">Rp 0</div>
                <div class="pm-mini-bar">
                    <div class="pm-mini-seg" id="barKpiSisaOverdue" style="width:0%;background:#ef4444;"></div>
                    <div class="pm-mini-seg" id="barKpiSisaBelumJt" style="width:0%;background:#3b82f6;"></div>
                </div>
                <div class="pm-kpi-sub" id="kpiSisaBreakdown">Overdue: 0% &bull; Belum JT: 0%</div>
            </div>

            <div class="pm-kpi pm-kpi-rose">
                <div class="pm-kpi-head">
                    <span class="pm-kpi-label">Piutang Macet / Overdue (JT)</span>
                    <span class="pm-kpi-icon pm-ic-rose"><i class="fas fa-exclamation-triangle"></i></span>
                </div>
                <div class="pm-kpi-val text-danger">
                    <span id="kpiMacetCount">-</span>
                    <span class="pm-pill pm-pill-rose" id="kpiMacetPct">0%</span>
                </div>
                <div class="pm-mini-bar"><div class="pm-mini-seg" id="barKpiMacet" style="width:0%;background:#ef4444;"></div></div>
                <div class="pm-kpi-sub" id="kpiMacetNominal">Rp 0</div>
                <div class="pm-kpi-sub" id="kpiMacetPctSub">0% dari 0 piutang aktif</div>
            </div>

            <div class="pm-kpi pm-kpi-amber">
                <div class="pm-kpi-head">
                    <span class="pm-kpi-label">Kritis (&gt; 90 Hari)</span>
                    <span class="pm-kpi-icon pm-ic-amber"><i class="fas fa-fire"></i></span>
                </div>
                <div class="pm-kpi-val" style="color:#d97706;">
                    <span id="kpiKritisCount">-</span>
                    <span class="pm-pill pm-pill-amber" id="kpiKritisPct">0%</span>
                </div>
                <div class="pm-mini-bar"><div class="pm-mini-seg" id="barKpiKritis" style="width:0%;background:#f59e0b;"></div></div>
                <div class="pm-kpi-sub" id="kpiKritisNominal">Rp 0</div>
                <div class="pm-kpi-sub" id="kpiKritisPctSub">0% dari 0 piutang aktif</div>
            </div>

            <div class="pm-kpi pm-kpi-violet">
                <div class="pm-kpi-head">
                    <span class="pm-kpi-label">Bukti Menunggu ACC &amp; Akses</span>
                    <span class="pm-kpi-icon pm-ic-violet"><i class="fas fa-clipboard-check"></i></span>
                </div>
                <div class="pm-kpi-val" style="color:#4f46e5;">
                    <span id="kpiPendingAcc">-</span>
                    <span class="pm-pill pm-pill-blue"><?= htmlspecialchars($user_role) ?></span>
                </div>
                <div class="pm-kpi-sub">
                    <?php
                    $perms = [];
                    if ($can_manage) $perms[] = 'Input/Edit Piutang';
                    if ($can_upload) $perms[] = 'Input Bukti';
                    if ($can_acc) $perms[] = 'ACC Bukti';
                    if ($can_keterangan) $perms[] = 'Input Remarks';
                    echo htmlspecialchars(implode(' • ', $perms));
                    ?>
                </div>
            </div>
        </div>

        <!-- Visual Analytics Strip -->
        <div class="pm-viz-grid">
            <div class="pm-viz-card">
                <div class="pm-viz-title">
                    <span><i class="fas fa-chart-pie text-success mr-1"></i> Komposisi Penjualan &amp; Collection</span>
                    <small class="text-muted font-weight-normal" id="vizTotalLabel">Total: Rp 0</small>
                </div>
                <div class="pm-donut-wrap">
                    <div class="pm-donut-box">
                        <svg viewBox="0 0 110 110" width="126" height="126" style="transform:rotate(-90deg);">
                            <circle cx="55" cy="55" r="42" fill="none" stroke="#f1f5f9" stroke-width="14"></circle>
                            <circle id="donutPaid" cx="55" cy="55" r="42" fill="none" stroke="#10b981" stroke-width="14" stroke-dasharray="0 264" stroke-dashoffset="0"></circle>
                            <circle id="donutBelumJt" cx="55" cy="55" r="42" fill="none" stroke="#3b82f6" stroke-width="14" stroke-dasharray="0 264" stroke-dashoffset="0"></circle>
                            <circle id="donutMacet" cx="55" cy="55" r="42" fill="none" stroke="#ef4444" stroke-width="14" stroke-dasharray="0 264" stroke-dashoffset="0"></circle>
                        </svg>
                        <div class="pm-donut-center">
                            <strong id="donutCenterPct">0%</strong>
                            <span>Terbayar</span>
                        </div>
                    </div>
                    <div class="pm-legend">
                        <div class="pm-legend-row">
                            <span><span class="pm-dot" style="background:#10b981;"></span>Sudah Terbayar</span>
                            <strong class="text-success" id="legPaid">Rp 0 (0%)</strong>
                        </div>
                        <div class="pm-legend-row">
                            <span><span class="pm-dot" style="background:#3b82f6;"></span>Sisa Belum JT</span>
                            <strong class="text-primary" id="legBelumJt">Rp 0 (0%)</strong>
                        </div>
                        <div class="pm-legend-row">
                            <span><span class="pm-dot" style="background:#ef4444;"></span>Piutang Macet / JT</span>
                            <strong class="text-danger" id="legMacet">Rp 0 (0%)</strong>
                        </div>
                        <div class="pt-1 border-top">
                            <div class="d-flex justify-content-between" style="font-size:11px;color:#64748b;">
                                <span id="legDpText">DP: 0%</span>
                                <span id="legCicilText">Cicilan: 0%</span>
                            </div>
                            <div class="pm-mini-bar">
                                <div class="pm-mini-seg" id="barDpSplit" style="width:0%;background:#059669;"></div>
                                <div class="pm-mini-seg" id="barCicilSplit" style="width:0%;background:#34d399;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pm-viz-card">
                <div class="pm-viz-title">
                    <span><i class="fas fa-tachometer-alt text-primary mr-1"></i> Rasio Kesehatan Piutang Aktif</span>
                    <small class="text-muted font-weight-normal" id="vizInvSummary">0 Invoice Aktif</small>
                </div>
                <div class="pm-ratio-row">
                    <div class="pm-ratio-head">
                        <span class="font-weight-bold text-dark">Pembayaran dari Total Penjualan</span>
                        <strong class="text-success" id="ratioBayarVal">0%</strong>
                    </div>
                    <div class="pm-ratio-bar"><div class="pm-mini-seg" id="ratioBayarBar" style="width:0%;background:#10b981;"></div></div>
                </div>
                <div class="pm-ratio-row">
                    <div class="pm-ratio-head">
                        <span class="font-weight-bold text-dark">Invoice JT (Belum Dibayar) dari Piutang Aktif</span>
                        <strong class="text-danger" id="ratioMacetInvVal">0% (0/0 inv)</strong>
                    </div>
                    <div class="pm-ratio-bar"><div class="pm-mini-seg" id="ratioMacetInvBar" style="width:0%;background:#ef4444;"></div></div>
                </div>
                <div class="pm-ratio-row">
                    <div class="pm-ratio-head">
                        <span class="font-weight-bold text-dark">Invoice JT Lewat 90 Hari (Kritis) dari Piutang Aktif</span>
                        <strong style="color:#d97706;" id="ratioKritisInvVal">0% (0/0 inv)</strong>
                    </div>
                    <div class="pm-ratio-bar"><div class="pm-mini-seg" id="ratioKritisInvBar" style="width:0%;background:#f59e0b;"></div></div>
                </div>
                <div class="pm-ratio-row">
                    <div class="pm-ratio-head">
                        <span class="font-weight-bold text-dark">Nominal Overdue vs Belum JT (dari Sisa Piutang)</span>
                        <strong class="text-muted" id="ratioSisaSplitVal">Overdue 0% &bull; Belum JT 0%</strong>
                    </div>
                    <div class="pm-ratio-bar">
                        <div class="pm-mini-seg" id="ratioSisaOverdueBar" style="width:0%;background:#ef4444;"></div>
                        <div class="pm-mini-seg" id="ratioSisaBelumJtBar" style="width:0%;background:#3b82f6;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Tabel -->
        <div class="pm-card p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px;">
                <div>
                    <strong style="font-size:14px;color:#0f172a;">Daftar Tracking Piutang</strong>
                    <div class="text-muted" style="font-size:12px;">Mendukung piutang Tempo maupun DP + Cicilan bertahap (input manual oleh CRO, Admin Visilab, Accounting, atau Finance).</div>
                </div>
                <div class="d-flex" style="gap:6px;">
                    <?php if ($can_manage): ?>
                    <button type="button" id="btnImportExcel" class="btn btn-outline-primary btn-sm" title="Import data dari Excel Rekap Penjualan &amp; Piutang">
                        <i class="fas fa-file-excel"></i> Import Excel
                    </button>
                    <button type="button" id="btnTambahPiutang" class="btn btn-success btn-sm">
                        <i class="fas fa-plus"></i> Tambah Piutang
                    </button>
                    <?php endif; ?>
                    <button type="button" id="btnNotifCroAll" class="btn btn-warning btn-sm" title="Kirim notifikasi WA & Inbox Office ke CRO untuk semua piutang jatuh tempo">
                        <i class="fas fa-bell"></i> Notif CRO
                    </button>
                </div>
            </div>

            <ul class="nav nav-tabs mb-3" id="pmMainTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active font-weight-bold pm-tab-switch" href="#" data-tab="aktif">
                        <i class="fas fa-exclamation-circle text-danger"></i> Piutang Aktif
                        <span class="badge badge-danger ml-1" id="badgeTabAktif">0</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold pm-tab-switch" href="#" data-tab="lunas">
                        <i class="fas fa-check-circle text-success"></i> Riwayat Lunas
                        <span class="badge badge-success ml-1" id="badgeTabLunas">0</span>
                    </a>
                </li>
            </ul>

            <div class="row align-items-end mb-3">
                <div class="col-md-2 mb-2" id="wrapFilterMode">
                    <label class="mb-1 font-weight-bold" style="font-size:12px;">Status</label>
                    <select id="fltMode" class="form-control form-control-sm">
                        <option value="semua_piutang" selected>Semua Aktif</option>
                        <option value="macet">Lewat Jatuh Tempo</option>
                        <option value="macet_30">Telat &gt; 30 Hari</option>
                        <option value="macet_60">Telat &gt; 60 Hari</option>
                        <option value="macet_90">Telat &gt; 90 Hari</option>
                        <option value="dilimpahkan_legal">Dilimpahkan ke Legal</option>
                        <option value="menunggu_acc">Menunggu ACC</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mb-1 font-weight-bold" style="font-size:12px;">Skema</label>
                    <select id="fltSkema" class="form-control form-control-sm">
                        <option value="">-- Semua Skema --</option>
                        <option value="TEMPO">Tempo</option>
                        <option value="DP_CICILAN">DP + Cicilan</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mb-1 font-weight-bold" style="font-size:12px;">Marketing / PIC</label>
                    <select id="fltMarketing" class="form-control form-control-sm">
                        <option value="">-- Semua Marketing --</option>
                        <?php foreach ($marketings as $m): ?>
                            <option value="<?= (int) $m->pengguna_id ?>"><?= htmlspecialchars($m->nama) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mb-1 font-weight-bold" style="font-size:12px;">Customer</label>
                    <select id="fltCustomer" class="form-control form-control-sm">
                        <option value="">-- Semua Customer --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c->id_customer ?>"><?= htmlspecialchars($c->nama_customer) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <label class="mb-1 font-weight-bold" style="font-size:12px;">Cari Invoice / Customer / PO</label>
                    <input type="text" id="fltSearch" class="form-control form-control-sm" placeholder="Ketik no. invoice, customer, PO...">
                </div>
                <div class="col-md-1 mb-2">
                    <button type="button" id="btnReload" class="btn btn-primary btn-sm btn-block" title="Muat ulang">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-bordered pm-table mb-0">
                    <thead>
                        <tr>
                            <th style="width:40px;" class="text-center">#</th>
                            <th>Invoice &amp; Dokumen</th>
                            <th>Customer &amp; Marketing</th>
                            <th>Jadwal Bayar</th>
                            <th class="text-right">Tagihan &amp; Sisa Piutang</th>
                            <th>Bukti Bayar &amp; ACC</th>
                            <th>Remarks / Pernyataan</th>
                            <th class="text-center" style="width:145px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyPiutang">
                        <tr><td colspan="8" class="text-center py-4 text-muted">Memuat data piutang...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if ($can_manage): ?>
<!-- Modal Tambah / Edit Piutang -->
<div class="modal fade" id="modalFormPiutang" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formPiutangManual" class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-weight-bold mb-0" id="mdlFormTitle">Tambah Piutang</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="pm_id" value="0">
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">No. Invoice <span class="text-danger">*</span></label>
                        <input type="text" name="no_invoice" id="pm_no_invoice" class="form-control form-control-sm" placeholder="Contoh: VYM.2026.0150" required>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">Start Date / Tgl Invoice</label>
                        <input type="date" name="tgl_invoice" id="pm_tgl_invoice" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">No. PO (Opsional)</label>
                        <input type="text" name="no_po" id="pm_no_po" class="form-control form-control-sm" placeholder="Nomor PO terkait">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">Customer <span class="text-danger">*</span></label>
                        <select name="id_customer" id="pm_id_customer" class="form-control form-control-sm" required>
                            <option value="">-- Pilih Customer --</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= (int) $c->id_customer ?>"><?= htmlspecialchars($c->nama_customer) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">Marketing / PIC <span class="text-danger">*</span></label>
                        <select name="id_marketing" id="pm_id_marketing" class="form-control form-control-sm" required>
                            <option value="">-- Pilih Marketing --</option>
                            <?php foreach ($marketings as $m): ?>
                                <option value="<?= (int) $m->pengguna_id ?>"><?= htmlspecialchars($m->nama . (!empty($m->jabatan) ? ' (' . $m->jabatan . ')' : '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">Skema Pembayaran <span class="text-danger">*</span></label>
                        <select name="skema_bayar" id="pm_skema_bayar" class="form-control form-control-sm">
                            <option value="TEMPO">Tempo / Sekali Bayar</option>
                            <option value="DP_CICILAN">DP + Cicilan</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">Jadwal Bayar / Due Date <span class="text-danger">*</span></label>
                        <input type="date" name="jadwal_bayar" id="pm_jadwal_bayar" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">Total Tagihan (Rp) <span class="text-danger">*</span></label>
                        <input type="text" name="nominal_piutang" id="pm_nominal_piutang" class="form-control form-control-sm" placeholder="Contoh: 185000000" required>
                    </div>

                    <!-- Detail DP & Cicilan -->
                    <div class="col-12 mb-2" id="wrapDpCicilan" style="display:none;">
                        <div class="border rounded p-2 bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong style="font-size:12px;"><i class="fas fa-calculator text-primary"></i> Rincian DP &amp; Cicilan</strong>
                                <div>
                                    <small class="text-muted mr-1">Isi cepat DP:</small>
                                    <button type="button" class="btn btn-xs btn-outline-primary btn-dp-pct" data-pct="20">20%</button>
                                    <button type="button" class="btn btn-xs btn-outline-primary btn-dp-pct" data-pct="30">30%</button>
                                    <button type="button" class="btn btn-xs btn-outline-primary btn-dp-pct" data-pct="50">50%</button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-dp-pct" data-pct="0">0</button>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-1">
                                    <label class="mb-1" style="font-size:12px;">DP Awal Sudah Dibayar (Rp, Opsional)</label>
                                    <input type="text" name="nominal_dp" id="pm_nominal_dp" class="form-control form-control-sm" placeholder="Kosongkan jika DP akan dicatat di Bukti Bayar">
                                </div>
                                <div class="col-md-6 mb-1">
                                    <label class="mb-1" style="font-size:12px;">Tenor / Jumlah Cicilan (kali)</label>
                                    <input type="number" min="0" max="120" name="tenor_cicilan" id="pm_tenor_cicilan" class="form-control form-control-sm" placeholder="Contoh: 6, 10, atau 12">
                                </div>
                            </div>
                            <div id="dpCicilanPreview" class="text-primary font-weight-bold mt-1" style="font-size:12px;"></div>
                        </div>
                    </div>

                    <div class="col-12 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">Link Dokumen PJB / Perjanjian Induk (Google Drive, Opsional)</label>
                        <input type="url" name="link_dokumen" id="pm_link_dokumen" class="form-control form-control-sm" placeholder="https://drive.google.com/... (opsional)">
                    </div>
                    <div class="col-12 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">Catatan / Term of Payments (Opsional)</label>
                        <textarea name="catatan" id="pm_catatan" rows="2" class="form-control form-control-sm" placeholder="Contoh: DP 30% + Sisa cicil 6x setiap tgl 29"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success btn-sm" id="btnSavePiutang">
                    <i class="fas fa-save"></i> Simpan Piutang
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Import Excel Rekap Piutang -->
<div class="modal fade" id="modalImportExcel" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="formImportExcel" class="modal-content" enctype="multipart/form-data">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-weight-bold mb-0"><i class="fas fa-file-excel text-success"></i> Import Excel Rekap Piutang</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-2" style="font-size:12px;">
                    Upload file <strong>VYM | REKAP PENJUALAN, PEMBAYARAN CICILAN &amp; PIUTANG.xlsx</strong> (sheet <em>Rekap Penjualan &amp; Piutang</em>). Data dengan nomor invoice yang sudah ada otomatis dilewati agar tidak duplikat.
                </p>
                <div class="form-group mb-2">
                    <label class="font-weight-bold" style="font-size:12px;">File Excel (.xlsx / .xls) <span class="text-danger">*</span></label>
                    <input type="file" name="file_excel" id="fileImportExcel" class="form-control-file" accept=".xlsx,.xls" required>
                </div>
                <div id="importExcelResult" class="mt-2" style="display:none;font-size:12px;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-primary btn-sm" id="btnSubmitImport">
                    <i class="fas fa-upload"></i> Mulai Import
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal Detail & Kelola Piutang -->
<div class="modal fade" id="modalDetailPiutang" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <div>
                    <h5 class="modal-title font-weight-bold mb-0" id="mdlTitle">Detail Piutang</h5>
                    <small class="text-muted" id="mdlSub">-</small>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <!-- Info Ringkas Piutang -->
                <div class="row bg-light border rounded p-2 mb-3 mx-0" style="font-size:13px;">
                    <div class="col-md-3"><strong>Customer &amp; Marketing:</strong><div id="infoCustomer">-</div><div id="infoDokumen" class="mt-1"></div></div>
                    <div class="col-md-3"><strong>Skema &amp; Jadwal Bayar:</strong><div id="infoJadwal">-</div><div id="infoOverdue" class="mt-1">-</div></div>
                    <div class="col-md-3"><strong>Tagihan / Terbayar:</strong><div id="infoNominal">-</div></div>
                    <div class="col-md-3"><strong>Sisa Piutang:</strong><div id="infoSisa" class="font-weight-bold text-danger">-</div><div id="infoStatus" class="mt-1"></div></div>
                </div>

                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#tabBukti" role="tab">
                            <i class="fas fa-receipt"></i> Pembayaran (DP / Cicilan) &amp; ACC <span class="badge badge-secondary ml-1" id="cntBukti">0</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#tabKeterangan" role="tab">
                            <i class="fas fa-comment-dots"></i> Remarks / Pernyataan Customer <span class="badge badge-secondary ml-1" id="cntKet">0</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#tabLegal" role="tab" id="navTabLegal">
                            <i class="fas fa-lock text-muted" id="iconTabLegal"></i> Legal <span class="badge badge-secondary ml-1" id="cntLegal">0</span>
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- TAB BUKTI PEMBAYARAN -->
                    <div class="tab-pane fade show active" id="tabBukti" role="tabpanel">
                        <?php if ($can_upload): ?>
                        <form id="formUploadBukti" class="border rounded p-3 mb-3 bg-light">
                            <input type="hidden" name="id_piutang" id="bukti_id_piutang">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong style="font-size:13px;"><i class="fas fa-receipt text-primary"></i> Input Pembayaran (DP / Cicilan / Pelunasan)</strong>
                                <small class="text-muted">
                                    Semua bukti pembayaran berstatus Menunggu ACC dan akan mengurangi sisa piutang setelah tombol ACC ditekan oleh Accounting/Finance.
                                </small>
                            </div>
                            <div class="row">
                                <div class="col-md-2 mb-2">
                                    <label class="mb-1" style="font-size:12px;">Jenis Bayar <span class="text-danger">*</span></label>
                                    <select name="jenis_bayar" id="bukti_jenis" class="form-control form-control-sm">
                                        <option value="CICILAN">Cicilan</option>
                                        <option value="DP">DP</option>
                                        <option value="PELUNASAN">Pelunasan</option>
                                    </select>
                                </div>
                                <div class="col-md-2 mb-2" id="wrapCicilanKe">
                                    <label class="mb-1" style="font-size:12px;">Cicilan Ke-</label>
                                    <input type="number" min="1" max="120" name="cicilan_ke" id="bukti_cicilan_ke" class="form-control form-control-sm" placeholder="1">
                                </div>
                                <div class="col-md-2 mb-2">
                                    <label class="mb-1" style="font-size:12px;">Tgl Bayar <span class="text-danger">*</span></label>
                                    <input type="date" name="tgl_bayar" id="bukti_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="mb-1" style="font-size:12px;">Nominal Bayar (Rp) <span class="text-danger">*</span></label>
                                    <input type="text" name="nominal_bayar" id="bukti_nominal" class="form-control form-control-sm" placeholder="Contoh: 21583333" required>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="mb-1" style="font-size:12px;">Jadwal Cicilan Berikutnya</label>
                                    <input type="date" name="jadwal_berikutnya" id="bukti_jadwal_next" class="form-control form-control-sm" title="Jika diisi, jadwal jatuh tempo otomatis bergeser saat bukti di-ACC">
                                </div>
                                <div class="col-md-5 mb-2">
                                    <input type="url" name="link_bukti" id="bukti_link" class="form-control form-control-sm" placeholder="Link Bukti Google Drive (opsional, boleh dikosongkan)">
                                </div>
                                <div class="col-md-4 mb-2">
                                    <input type="text" name="keterangan" id="bukti_ket" class="form-control form-control-sm" placeholder="Catatan singkat (opsional, misal: transfer BCA)">
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button type="submit" class="btn btn-primary btn-sm btn-block" id="btnSubmitBukti">
                                        <i class="fas fa-paper-plane"></i> Simpan Bukti
                                    </button>
                                </div>
                            </div>
                        </form>
                        <?php endif; ?>

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered pm-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Tgl &amp; Jenis</th>
                                        <th class="text-right">Nominal</th>
                                        <th>Link Bukti &amp; Catatan</th>
                                        <th>Diinput Oleh</th>
                                        <th>Status ACC</th>
                                        <?php if ($can_acc): ?><th class="text-center" style="width:140px;">Aksi ACC</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody id="tbodyBuktiModal">
                                    <tr><td colspan="<?= $can_acc ? 6 : 5 ?>" class="text-center text-muted py-3">Belum ada bukti pembayaran.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB KETERANGAN PERNYATAAN CUSTOMER -->
                    <div class="tab-pane fade" id="tabKeterangan" role="tabpanel">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px;">
                            <div id="bannerLimpahLegal" class="alert alert-danger py-2 mb-0 flex-grow-1" style="display:none;font-size:12px;"></div>
                            <?php if (!empty($can_limpah_legal)): ?>
                            <button type="button" class="btn btn-danger btn-sm ml-auto" id="btnLimpahkanLegal" style="display:none;">
                                <i class="fas fa-gavel"></i> Limpahkan ke Legal
                            </button>
                            <?php endif; ?>
                        </div>

                        <?php if ($can_keterangan): ?>
                        <form id="formAddKeterangan" class="border rounded p-3 mb-3 bg-light">
                            <input type="hidden" name="id_piutang" id="ket_id_piutang">
                            <strong style="font-size:13px;" class="d-block mb-2"><i class="fas fa-edit text-info"></i> Tambah Remarks / Pernyataan Customer</strong>
                            <div class="row">
                                <div class="col-md-9 mb-2">
                                    <label class="mb-1" style="font-size:12px;">Pernyataan / Update Follow-up <span class="text-danger">*</span></label>
                                    <textarea name="pernyataan_customer" id="ket_pernyataan" rows="2" class="form-control form-control-sm" placeholder="Tuliskan hasil follow-up / pernyataan customer..." required></textarea>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="mb-1" style="font-size:12px;">Tgl Janji Bayar (Opsional)</label>
                                    <input type="date" name="tgl_janji_bayar" id="ket_janji" class="form-control form-control-sm mb-2">
                                    <button type="submit" class="btn btn-info btn-sm btn-block" id="btnSubmitKet">
                                        <i class="fas fa-save"></i> Simpan Remarks
                                    </button>
                                </div>
                            </div>
                        </form>
                        <?php else: ?>
                        <div class="alert alert-light border py-2 mb-3" style="font-size:12px;">
                            <i class="fas fa-info-circle text-info"></i> Penginputan remarks / pernyataan customer khusus untuk peran <strong>CRO, HR, dan Marketing</strong>.
                        </div>
                        <?php endif; ?>

                        <div id="listKeteranganModal">
                            <div class="text-center text-muted py-3">Belum ada remarks / pernyataan customer.</div>
                        </div>
                    </div>

                    <!-- TAB LEGAL -->
                    <div class="tab-pane fade" id="tabLegal" role="tabpanel">
                        <div id="legalLockedState" class="text-center border rounded p-4 bg-light mb-3" style="display:none;">
                            <div class="mb-2"><i class="fas fa-lock fa-2x text-muted"></i></div>
                            <strong class="d-block mb-1" style="font-size:14px;color:#334155;">Tab Legal Terkunci</strong>
                            <p class="text-muted mb-3" style="font-size:12px;max-width:460px;margin:0 auto;">
                                Progress Legal hanya dapat diisi oleh Tim Legal (Bu Dian) setelah CRO menekan tombol <strong>Limpahkan ke Legal</strong>.
                            </p>
                            <?php if (!empty($can_limpah_legal)): ?>
                            <button type="button" class="btn btn-danger btn-sm btn-trigger-limpah-legal">
                                <i class="fas fa-gavel"></i> Limpahkan ke Legal Sekarang
                            </button>
                            <?php endif; ?>
                        </div>

                        <div id="legalUnlockedState" style="display:none;">
                            <div id="bannerLegalTabInfo" class="alert alert-danger py-2 mb-3" style="font-size:12px;"></div>

                            <?php if (!empty($can_update_legal)): ?>
                            <form id="formAddLegalProgress" class="border rounded p-3 mb-3 bg-light">
                                <input type="hidden" name="id_piutang" id="legal_id_piutang">
                                <strong style="font-size:13px;" class="d-block mb-2"><i class="fas fa-gavel text-danger"></i> Update Progress Penanganan Legal</strong>
                                <div class="row">
                                    <div class="col-md-4 mb-2">
                                        <label class="mb-1" style="font-size:12px;">Status Legal</label>
                                        <select name="status_legal" id="legal_status" class="form-control form-control-sm">
                                            <option value="Review Legal">Review Legal</option>
                                            <option value="SP 1">SP 1</option>
                                            <option value="SP 2">SP 2</option>
                                            <option value="SP 3">SP 3</option>
                                            <option value="Somasi">Somasi</option>
                                            <option value="Mediasi / Negosiasi">Mediasi / Negosiasi</option>
                                            <option value="Proses Hukum">Proses Hukum</option>
                                            <option value="Selesai">Selesai</option>
                                        </select>
                                    </div>
                                    <div class="col-md-8 mb-2">
                                        <label class="mb-1" style="font-size:12px;">Link Dokumen Legal (SP / Somasi, Opsional)</label>
                                        <input type="url" name="link_dokumen_legal" id="legal_link" class="form-control form-control-sm" placeholder="https://drive.google.com/... (opsional)">
                                    </div>
                                    <div class="col-md-9 mb-2">
                                        <label class="mb-1" style="font-size:12px;">Catatan / Progress Follow-up Legal <span class="text-danger">*</span></label>
                                        <textarea name="catatan_legal" id="legal_catatan" rows="2" class="form-control form-control-sm" placeholder="Tuliskan progress penanganan Legal (pengiriman SP/Somasi, respon customer, jadwal mediasi, dll.)..." required></textarea>
                                    </div>
                                    <div class="col-md-3 mb-2 d-flex align-items-end">
                                        <button type="submit" class="btn btn-danger btn-sm btn-block" id="btnSubmitLegal">
                                            <i class="fas fa-save"></i> Simpan Progress Legal
                                        </button>
                                    </div>
                                </div>
                            </form>
                            <?php else: ?>
                            <div class="alert alert-light border py-2 mb-3" style="font-size:12px;">
                                <i class="fas fa-info-circle text-danger"></i> Penginputan progress pada tab ini khusus untuk <strong>Tim Legal (Bu Dian)</strong>. Anda dapat memantau riwayat penanganan Legal di bawah.
                            </div>
                            <?php endif; ?>

                            <div id="listLegalModal">
                                <div class="text-center text-muted py-3">Belum ada update progress dari Tim Legal.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var BASE = '<?= base_url('piutang_macet') ?>';
    var CAN_MANAGE = <?= $can_manage ? 'true' : 'false' ?>;
    var CAN_ACC = <?= $can_acc ? 'true' : 'false' ?>;
    var activePiutangId = 0;
    var activePiutangObj = null;
    var activeTab = 'aktif';
    var rowsById = {};

    if ($.fn.select2) {
        $('#fltCustomer, #fltMarketing').select2({ width: '100%' });
        $('#pm_id_customer, #pm_id_marketing').select2({
            width: '100%',
            dropdownParent: $('#modalFormPiutang')
        });
    }

    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function parseNumInput(v) {
        var s = String(v || '').replace(/[^\d.,]/g, '');
        if (!s) return 0;
        if (s.indexOf(',') !== -1 && s.indexOf('.') !== -1) {
            s = s.lastIndexOf(',') > s.lastIndexOf('.') ? s.replace(/\./g, '').replace(',', '.') : s.replace(/,/g, '');
        } else if (s.indexOf(',') !== -1) {
            var p = s.split(',');
            s = p[p.length - 1].length === 2 ? s.replace(',', '.') : s.replace(/,/g, '');
        } else if ((s.match(/\./g) || []).length > 1 || (s.indexOf('.') !== -1 && s.split('.').pop().length === 3)) {
            s = s.replace(/\./g, '');
        }
        return parseFloat(s) || 0;
    }

    function fmtRp(n) {
        var num = parseFloat(n || 0);
        return 'Rp ' + num.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }

    function fmtDate(d) {
        if (!d || d === '0000-00-00') return '-';
        var p = String(d).slice(0, 10).split('-');
        return p.length === 3 ? (p[2] + '-' + p[1] + '-' + p[0]) : d;
    }

    function badgeOverdue(days, statusPiutang) {
        if (statusPiutang === 'LUNAS') return '<span class="badge badge-success"><i class="fas fa-check-circle"></i> Lunas</span>';
        var d = parseInt(days || 0, 10);
        if (d > 90) return '<span class="badge badge-danger">Macet ' + d + ' hari</span>';
        if (d > 30) return '<span class="badge badge-warning">Terlambat ' + d + ' hari</span>';
        if (d > 0)  return '<span class="badge badge-info">Lewat ' + d + ' hari</span>';
        if (d === 0) return '<span class="badge badge-warning">Jatuh tempo hari ini</span>';
        return '<span class="badge badge-success">Lancar</span>';
    }

    function badgeStatusPiutang(status) {
        if (status === 'LUNAS') return '<span class="badge badge-success">LUNAS</span>';
        if (status === 'CICIL') return '<span class="badge badge-info">CICIL</span>';
        return '<span class="badge badge-danger">BELUM LUNAS</span>';
    }

    function badgeJenisBayar(jenis, cicilanKe) {
        if (jenis === 'DP') return '<span class="badge badge-primary">DP</span>';
        if (jenis === 'PELUNASAN') return '<span class="badge badge-success">Pelunasan</span>';
        return '<span class="badge badge-info">Cicilan' + (cicilanKe ? ' #' + cicilanKe : '') + '</span>';
    }

    function badgeAcc(status) {
        if (status === 'APPROVED') return '<span class="badge badge-success"><i class="fas fa-check"></i> ACC</span>';
        if (status === 'REJECTED') return '<span class="badge badge-danger"><i class="fas fa-times"></i> Ditolak</span>';
        return '<span class="badge badge-warning"><i class="fas fa-clock"></i> Menunggu ACC</span>';
    }

    function renderBuktiLink(b, compact) {
        var val = String((b && b.file_bukti) || '').trim();
        if (!val) {
            return '<span class="text-muted">Tanpa link</span>';
        }
        var isUrl = /^https?:\/\//i.test(val);
        var href = isUrl ? esc(val) : (BASE + '/file/' + b.id);
        if (compact) {
            return '<a href="' + href + '" target="_blank" rel="noopener noreferrer" class="text-primary font-weight-bold"><i class="fas fa-link"></i> ' + (isUrl ? 'Link Drive' : 'Lihat Bukti') + '</a>';
        }
        return '<a href="' + href + '" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-primary"><i class="fas fa-external-link-alt"></i> ' + (isUrl ? 'Buka Link Drive' : esc(b.file_nama_asli || 'Lihat Bukti')) + '</a>';
    }

    function updateDpPreview() {
        var total = parseNumInput($('#pm_nominal_piutang').val());
        var dp = parseNumInput($('#pm_nominal_dp').val());
        var tenor = parseInt($('#pm_tenor_cicilan').val() || 0, 10);
        if (total <= 0) {
            $('#dpCicilanPreview').text('');
            return;
        }
        var sisa = Math.max(0, total - dp);
        var pct = dp > 0 ? Math.round((dp / total) * 1000) / 10 : 0;
        var parts = [];
        if (dp > 0) parts.push('DP ' + pct + '% (' + fmtRp(dp) + ')');
        parts.push('Sisa: ' + fmtRp(sisa));
        if (tenor > 0 && sisa > 0) {
            parts.push('Estimasi: ' + fmtRp(Math.round(sisa / tenor)) + ' / cicilan (' + tenor + 'x)');
        }
        $('#dpCicilanPreview').text(parts.join(' • '));
    }

    function toggleSkemaSection() {
        var isCicil = $('#pm_skema_bayar').val() === 'DP_CICILAN';
        $('#wrapDpCicilan').toggle(isCicil);
        if (!isCicil) {
            $('#pm_nominal_dp').val('');
            $('#pm_tenor_cicilan').val('');
            $('#dpCicilanPreview').text('');
        } else {
            updateDpPreview();
        }
    }

    function syncBuktiFormDefaults(pm, buktiList) {
        var jenis = $('#bukti_jenis').val();
        var isCicilan = (jenis === 'CICILAN');
        $('#wrapCicilanKe').toggle(isCicilan);
        if (!pm) return;
        if (isCicilan) {
            var maxKe = 0;
            (buktiList || []).forEach(function(b) {
                if (b.jenis_bayar === 'CICILAN' && b.status_acc !== 'REJECTED') {
                    var k = parseInt(b.cicilan_ke || 0, 10);
                    if (k > maxKe) maxKe = k;
                }
            });
            $('#bukti_cicilan_ke').val(maxKe + 1);
            if (parseFloat(pm.estimasi_cicilan || 0) > 0) {
                var est = Math.min(parseFloat(pm.sisa_piutang_idr || 0), Math.round(parseFloat(pm.estimasi_cicilan)));
                if (est > 0) $('#bukti_nominal').val(est);
            }
        } else if (jenis === 'PELUNASAN') {
            $('#bukti_cicilan_ke').val('');
            if (parseFloat(pm.sisa_piutang_idr || 0) > 0) {
                $('#bukti_nominal').val(Math.round(parseFloat(pm.sisa_piutang_idr)));
            }
        } else {
            $('#bukti_cicilan_ke').val('');
        }
    }

    function loadList() {
        $('#tbodyPiutang').html('<tr><td colspan="8" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin"></i> Memuat data...</td></tr>');
        var tahunVal = $('#fltTahun').val();
        $('#kpiYearLabel').text(tahunVal ? ('Tahun ' + tahunVal) : 'Semua Tahun');
        $.getJSON(BASE + '/ajax_list', {
            mode: activeTab === 'lunas' ? 'lunas' : $('#fltMode').val(),
            tahun: tahunVal,
            skema_bayar: $('#fltSkema').val(),
            id_marketing: $('#fltMarketing').val(),
            id_customer: $('#fltCustomer').val(),
            search: $('#fltSearch').val()
        }, function(res) {
            if (!res || res.status !== 'success') {
                $('#tbodyPiutang').html('<tr><td colspan="8" class="text-center text-danger py-4">' + esc(res ? res.msg : 'Gagal memuat data') + '</td></tr>');
                return;
            }
            var d = res.data || {};
            var s = d.summary || {};
            var aktifCount = parseInt(s.total_piutang_count || 0, 10);
            var lunasCount = parseInt(s.lunas_count || 0, 10);
            var macetCount = parseInt(s.total_macet_count || 0, 10);
            var kritisCount = parseInt(s.kritis_90_count || 0, 10);
            var penjAktif = parseFloat(s.total_penjualan_aktif || 0);
            var totalBayar = parseFloat(s.total_pembayaran_diterima || 0);
            var dpTotal = parseFloat(s.total_dp_diterima || 0);
            var cicilTotal = parseFloat(s.total_cicilan_diterima || 0);
            var sisaTotal = parseFloat(s.total_piutang_nominal || 0);
            var macetNom = parseFloat(s.total_macet_nominal || 0);
            var belumJtNom = Math.max(0, sisaTotal - macetNom);
            var bayarPct = parseFloat(s.pembayaran_pct || 0);
            var macetPenjPct = parseFloat(s.macet_penjualan_pct || 0);
            var macetPct = parseFloat(s.macet_pct || 0);
            var kritisPct = parseFloat(s.kritis_90_pct || 0);
            var macetNomPct = parseFloat(s.macet_nominal_pct || 0);
            var belumJtNomPct = parseFloat(s.belum_jt_nominal_pct || 0);
            var kritisNomPct = parseFloat(s.kritis_90_nominal_pct || 0);

            $('#kpiPenjualanAktif').text(fmtRp(penjAktif));
            $('#kpiAktifCountSub').text(aktifCount + ' Invoice Aktif • ' + lunasCount + ' Lunas');

            $('#kpiTotalBayar').text(fmtRp(totalBayar));
            $('#kpiBayarPct').text(bayarPct + '%');
            $('#barKpiBayar').css('width', Math.min(100, bayarPct) + '%');
            $('#kpiBayarBreakdown').text('DP: ' + fmtRp(dpTotal) + ' • Cicilan: ' + fmtRp(cicilTotal));

            $('#kpiSisaPiutang').text(fmtRp(sisaTotal));
            $('#barKpiSisaOverdue').css('width', Math.min(100, macetNomPct) + '%');
            $('#barKpiSisaBelumJt').css('width', Math.min(100, belumJtNomPct) + '%');
            $('#kpiSisaBreakdown').text('Overdue: ' + macetNomPct + '% • Belum JT: ' + belumJtNomPct + '%');

            $('#kpiMacetCount').text(macetCount + ' Invoice');
            $('#kpiMacetPct').text(macetPct + '%');
            $('#barKpiMacet').css('width', Math.min(100, macetPct) + '%');
            $('#kpiMacetNominal').text(fmtRp(macetNom) + ' (' + macetNomPct + '% sisa • ' + macetPenjPct + '% penjualan)');
            $('#kpiMacetPctSub').text(macetPct + '% dari ' + aktifCount + ' piutang aktif');

            $('#kpiKritisCount').text(kritisCount + ' Invoice');
            $('#kpiKritisPct').text(kritisPct + '%');
            $('#barKpiKritis').css('width', Math.min(100, kritisPct) + '%');
            $('#kpiKritisNominal').text(fmtRp(s.kritis_90_nominal || 0) + ' (' + kritisNomPct + '% sisa)');
            $('#kpiKritisPctSub').text(kritisPct + '% dari ' + aktifCount + ' piutang aktif');

            $('#kpiPendingAcc').text((s.pending_acc_count || 0) + ' Bukti');
            $('#badgeTabAktif').text(aktifCount);
            $('#badgeTabLunas').text(lunasCount);

            // Update SVG Donut & Visual Ratios
            var C = 2 * Math.PI * 42;
            var pPaid = penjAktif > 0 ? Math.min(1, totalBayar / penjAktif) : 0;
            var pMacet = penjAktif > 0 ? Math.min(1 - pPaid, macetNom / penjAktif) : 0;
            var pBelumJt = penjAktif > 0 ? Math.max(0, 1 - pPaid - pMacet) : 0;
            var lenPaid = pPaid * C, lenBelum = pBelumJt * C, lenMacet = pMacet * C;

            $('#donutPaid').attr('stroke-dasharray', lenPaid.toFixed(2) + ' ' + C.toFixed(2)).attr('stroke-dashoffset', '0');
            $('#donutBelumJt').attr('stroke-dasharray', lenBelum.toFixed(2) + ' ' + C.toFixed(2)).attr('stroke-dashoffset', (-lenPaid).toFixed(2));
            $('#donutMacet').attr('stroke-dasharray', lenMacet.toFixed(2) + ' ' + C.toFixed(2)).attr('stroke-dashoffset', (-(lenPaid + lenBelum)).toFixed(2));
            $('#donutCenterPct').text(bayarPct + '%');
            $('#vizTotalLabel').text('Total: ' + fmtRp(penjAktif));

            var belumJtPenjPct = penjAktif > 0 ? Math.round((belumJtNom / penjAktif) * 1000) / 10 : 0;
            $('#legPaid').text(fmtRp(totalBayar) + ' (' + bayarPct + '%)');
            $('#legBelumJt').text(fmtRp(belumJtNom) + ' (' + belumJtPenjPct + '%)');
            $('#legMacet').text(fmtRp(macetNom) + ' (' + macetPenjPct + '%)');

            var dpShare = totalBayar > 0 ? Math.round((dpTotal / totalBayar) * 1000) / 10 : 0;
            var cicilShare = totalBayar > 0 ? Math.max(0, Math.round((100 - dpShare) * 10) / 10) : 0;
            $('#legDpText').text('DP: ' + dpShare + '%');
            $('#legCicilText').text('Cicilan: ' + cicilShare + '%');
            $('#barDpSplit').css('width', dpShare + '%');
            $('#barCicilSplit').css('width', cicilShare + '%');

            $('#vizInvSummary').text(aktifCount + ' Invoice Aktif • ' + lunasCount + ' Lunas');
            $('#ratioBayarVal').text(bayarPct + '%');
            $('#ratioBayarBar').css('width', Math.min(100, bayarPct) + '%');
            $('#ratioMacetInvVal').text(macetPct + '% (' + macetCount + '/' + aktifCount + ' inv)');
            $('#ratioMacetInvBar').css('width', Math.min(100, macetPct) + '%');
            $('#ratioKritisInvVal').text(kritisPct + '% (' + kritisCount + '/' + aktifCount + ' inv)');
            $('#ratioKritisInvBar').css('width', Math.min(100, kritisPct) + '%');
            $('#ratioSisaSplitVal').text('Overdue ' + macetNomPct + '% • Belum JT ' + belumJtNomPct + '%');
            $('#ratioSisaOverdueBar').css('width', Math.min(100, macetNomPct) + '%');
            $('#ratioSisaBelumJtBar').css('width', Math.min(100, belumJtNomPct) + '%');

            var rows = d.rows || [];
            rowsById = {};
            if (!rows.length) {
                $('#tbodyPiutang').html('<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data piutang sesuai filter.</td></tr>');
                return;
            }

            var html = '';
            rows.forEach(function(r, idx) {
                rowsById[r.id] = r;
                var isLunas = (r.status_piutang === 'LUNAS');

                var buktiCell = '<span class="text-muted">Belum ada bukti</span>';
                if (r.bukti_latest) {
                    var b = r.bukti_latest;
                    buktiCell = '<div>' + badgeJenisBayar(b.jenis_bayar, b.cicilan_ke) + ' ' + badgeAcc(b.status_acc) +
                        (r.bukti_total > 1 ? ' <small class="text-muted">(+' + (r.bukti_total - 1) + ')</small>' : '') +
                        '</div><div style="font-size:12px;" class="mt-1">' +
                        renderBuktiLink(b, true) +
                        ' &bull; ' + fmtRp(b.nominal_bayar) +
                        '<div class="text-muted" style="font-size:11px;">oleh ' + esc(b.uploaded_by_name) + ' (' + esc(b.uploaded_by_role) + ')</div>' +
                        '</div>';
                }

                var ketCell = '<span class="text-muted">Belum ada remarks</span>';
                if (r.keterangan_latest) {
                    var k = r.keterangan_latest;
                    var snip = String(k.pernyataan_customer || '');
                    if (snip.length > 95) snip = snip.slice(0, 95) + '...';
                    ketCell = '<div class="pm-note-snippet">' + esc(snip) + '</div>' +
                        '<div class="text-muted mt-1" style="font-size:11px;">' +
                        '<span class="pm-badge-role">' + esc(k.created_by_role) + '</span> ' + esc(k.created_by_name) +
                        (k.tgl_janji_bayar ? ' &bull; Janji: <strong>' + fmtDate(k.tgl_janji_bayar) + '</strong>' : '') +
                        (r.keterangan_total > 1 ? ' (' + r.keterangan_total + ' log)' : '') +
                        '</div>';
                }

                var skemaBadge = r.skema_bayar === 'DP_CICILAN'
                    ? '<span class="badge badge-light border text-primary">DP + Cicilan' + (r.tenor_cicilan > 0 ? ' ' + r.tenor_cicilan + 'x' : '') + '</span>'
                    : '<span class="badge badge-light border text-secondary">Tempo</span>';

                var pct = parseFloat(r.persen_terbayar || 0);
                var sisaCell = '<div class="font-weight-bold ' + (isLunas ? 'text-success' : 'text-danger') + '">' + fmtRp(r.sisa_piutang_idr) + '</div>' +
                    '<div class="text-muted" style="font-size:11px;">Total: ' + fmtRp(r.nominal_piutang) +
                    (parseFloat(r.total_terbayar || 0) > 0 ? '<br>Terbayar: ' + fmtRp(r.total_terbayar) + ' (' + pct + '%)' : '') +
                    (r.tenor_cicilan > 0 ? '<br>Cicilan: ' + (r.cicilan_terbayar || 0) + '/' + r.tenor_cicilan : '') +
                    '</div>' +
                    '<div class="pm-progress"><div class="pm-progress-bar" style="width:' + Math.min(100, pct) + '%"></div></div>' +
                    '<div class="mt-1">' + badgeStatusPiutang(r.status_piutang) +
                    (parseInt(r.is_dilimpahkan_legal || 0, 10) === 1 ? ' <span class="badge badge-dark"><i class="fas fa-gavel"></i> Dilimpahkan ke Legal</span>' : '') +
                    '</div>';

                var dokLink = r.link_dokumen
                    ? '<div class="mt-1"><a href="' + esc(r.link_dokumen) + '" target="_blank" rel="noopener noreferrer" style="font-size:11px;"><i class="fas fa-file-contract"></i> Dokumen PJB</a></div>'
                    : '';

                var aksiHtml = '<button type="button" class="btn btn-sm btn-outline-primary btn-open-detail" data-id="' + r.id + '" title="Kelola Pembayaran & Remarks"><i class="fas fa-folder-open"></i> Kelola</button>';
                if (!isLunas && parseInt(r.overdue_days || 0, 10) >= 0) {
                    aksiHtml += ' <button type="button" class="btn btn-sm btn-outline-warning btn-notif-cro-row" data-id="' + r.id + '" data-inv="' + esc(r.no_invoice) + '" title="Kirim notif jatuh tempo ke CRO"><i class="fas fa-bell"></i></button>';
                }
                if (CAN_MANAGE) {
                    aksiHtml += ' <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-piutang" data-id="' + r.id + '" title="Edit Piutang"><i class="fas fa-edit"></i></button>';
                    aksiHtml += ' <button type="button" class="btn btn-sm btn-outline-danger btn-delete-piutang" data-id="' + r.id + '" data-inv="' + esc(r.no_invoice) + '" title="Hapus Piutang"><i class="fas fa-trash"></i></button>';
                }

                html += '<tr>' +
                    '<td class="text-center">' + (idx + 1) + '</td>' +
                    '<td><strong>' + esc(r.no_invoice) + '</strong><div class="text-muted" style="font-size:11px;">Start: ' + fmtDate(r.tgl_invoice) + (r.no_po ? ' &bull; PO: ' + esc(r.no_po) : '') + '</div>' +
                    dokLink + (r.catatan ? '<div class="text-muted" style="font-size:11px;">' + esc(r.catatan) + '</div>' : '') + '</td>' +
                    '<td><strong>' + esc(r.nama_customer) + '</strong><div class="text-muted" style="font-size:11px;">Mkt: ' + esc(r.nama_marketing) + '</div><div class="mt-1">' + skemaBadge + '</div></td>' +
                    '<td><div class="font-weight-bold">' + fmtDate(r.jadwal_bayar) + '</div><div>' + badgeOverdue(r.overdue_days, r.status_piutang) + '</div></td>' +
                    '<td class="text-right">' + sisaCell + '</td>' +
                    '<td>' + buktiCell + '</td>' +
                    '<td>' + ketCell + '</td>' +
                    '<td class="text-center text-nowrap">' + aksiHtml + '</td>' +
                    '</tr>';
            });
            $('#tbodyPiutang').html(html);
        }).fail(function() {
            $('#tbodyPiutang').html('<tr><td colspan="8" class="text-center text-danger py-4">Terjadi kesalahan jaringan saat memuat data.</td></tr>');
        });
    }

    function loadDetail(idPiutang, openModal) {
        activePiutangId = idPiutang;
        $.getJSON(BASE + '/ajax_detail/' + idPiutang, function(res) {
            if (!res || res.status !== 'success') {
                Swal.fire('Gagal', res ? res.msg : 'Gagal memuat detail piutang', 'error');
                return;
            }
            var pm = res.data.piutang;
            var bukti = res.data.bukti || [];
            var ket = res.data.keterangan || [];
            var legalList = res.data.legal_progress || [];
            activePiutangObj = { pm: pm, bukti: bukti };

            $('#mdlTitle').text('Invoice ' + pm.no_invoice);
            $('#mdlSub').text('Start: ' + fmtDate(pm.tgl_invoice) + (pm.no_po ? ' • PO: ' + pm.no_po : '') + ' • Diinput oleh: ' + (pm.created_by_name || '-') + ' (' + (pm.created_by_role || '-') + ')');
            $('#infoCustomer').html('<div>' + esc(pm.nama_customer || '-') + '</div><small class="text-muted">Mkt: ' + esc(pm.nama_marketing || '-') + '</small>');
            $('#infoDokumen').html(pm.link_dokumen ? '<a href="' + esc(pm.link_dokumen) + '" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-info"><i class="fas fa-file-contract"></i> Buka Dokumen PJB</a>' : '');

            var skemaLbl = pm.skema_bayar === 'DP_CICILAN'
                ? ('DP + Cicilan' + (pm.tenor_cicilan > 0 ? ' (' + pm.tenor_cicilan + 'x)' : ''))
                : 'Tempo';
            $('#infoJadwal').html('<div>' + esc(skemaLbl) + '</div><div class="font-weight-bold">' + fmtDate(pm.jadwal_bayar) + '</div>');
            $('#infoOverdue').html(badgeOverdue(pm.overdue_days, pm.status_piutang));

            var dpTxt = parseFloat(pm.nominal_dp || 0) > 0 ? '<div class="text-muted" style="font-size:11px;">Termasuk DP awal: ' + fmtRp(pm.nominal_dp) + '</div>' : '';
            var estTxt = parseFloat(pm.estimasi_cicilan || 0) > 0 ? '<div class="text-muted" style="font-size:11px;">Est. cicilan: ' + fmtRp(Math.round(pm.estimasi_cicilan)) + '/x</div>' : '';
            $('#infoNominal').html('<div>Total: <strong>' + fmtRp(pm.nominal_piutang) + '</strong></div><div class="text-success">Terbayar: ' + fmtRp(pm.total_terbayar) + ' (' + (pm.persen_terbayar || 0) + '%)</div>' + dpTxt + estTxt);
            $('#infoSisa').text(fmtRp(pm.sisa_piutang_idr)).toggleClass('text-success', pm.status_piutang === 'LUNAS').toggleClass('text-danger', pm.status_piutang !== 'LUNAS');
            var isLimpah = parseInt(pm.is_dilimpahkan_legal || 0, 10) === 1;
            var isLunasPm = (pm.status_piutang === 'LUNAS');
            $('#infoStatus').html(
                badgeStatusPiutang(pm.status_piutang) +
                (isLimpah ? ' <span class="badge badge-dark"><i class="fas fa-gavel"></i> Dilimpahkan ke Legal</span>' : '')
            );

            var bannerHtml = '<i class="fas fa-gavel mr-1"></i> <strong>Status: Dilimpahkan ke Legal</strong>' +
                (pm.dilimpahkan_legal_at ? ' pada <strong>' + esc(pm.dilimpahkan_legal_at) + '</strong>' : '') +
                (pm.dilimpahkan_legal_by_name ? ' oleh <strong>' + esc(pm.dilimpahkan_legal_by_name) + '</strong>' : '') +
                (pm.dilimpahkan_legal_catatan ? '<div class="mt-1 text-dark">Catatan pelimpahan: ' + esc(pm.dilimpahkan_legal_catatan) + '</div>' : '');

            if (isLimpah) {
                $('#bannerLimpahLegal').html(bannerHtml).show();
                $('#btnLimpahkanLegal').hide();
                $('#iconTabLegal').removeClass('fa-lock text-muted').addClass('fa-gavel text-danger');
                $('#legalLockedState').hide();
                $('#legalUnlockedState').show();
                $('#bannerLegalTabInfo').html(bannerHtml);
            } else {
                $('#bannerLimpahLegal').hide().empty();
                $('#btnLimpahkanLegal').toggle(!isLunasPm);
                $('#iconTabLegal').removeClass('fa-gavel text-danger').addClass('fa-lock text-muted');
                $('#legalLockedState').show();
                $('#legalUnlockedState').hide();
            }

            $('#bukti_id_piutang').val(pm.id);
            $('#ket_id_piutang').val(pm.id);
            $('#legal_id_piutang').val(pm.id);
            $('#cntBukti').text(bukti.length);
            $('#cntKet').text(ket.length);
            $('#cntLegal').text(legalList.length);

            $('#bukti_jenis').val(pm.skema_bayar === 'DP_CICILAN' ? 'CICILAN' : 'PELUNASAN');
            syncBuktiFormDefaults(pm, bukti);

            var bHtml = '';
            if (!bukti.length) {
                bHtml = '<tr><td colspan="' + (CAN_ACC ? 6 : 5) + '" class="text-center text-muted py-3">Belum ada bukti pembayaran.</td></tr>';
            } else {
                bukti.forEach(function(b) {
                    var accInfo = badgeAcc(b.status_acc);
                    if (b.acc_by_name) {
                        accInfo += '<div class="text-muted" style="font-size:11px;">oleh ' + esc(b.acc_by_name) + ' (' + esc(b.acc_at || '') + ')</div>';
                    }
                    if (b.acc_note) {
                        accInfo += '<div style="font-size:11px;color:#475569;">Catatan: ' + esc(b.acc_note) + '</div>';
                    }
                    var aksiCol = '';
                    if (CAN_ACC) {
                        if (b.status_acc === 'PENDING') {
                            aksiCol = '<td class="text-center">' +
                                '<button type="button" class="btn btn-xs btn-success mr-1 btn-acc-bukti" data-id="' + b.id + '" data-action="APPROVED"><i class="fas fa-check"></i> ACC</button>' +
                                '<button type="button" class="btn btn-xs btn-danger btn-acc-bukti" data-id="' + b.id + '" data-action="REJECTED"><i class="fas fa-times"></i> Tolak</button>' +
                                '</td>';
                        } else {
                            aksiCol = '<td class="text-center text-muted" style="font-size:11px;">Selesai</td>';
                        }
                    }
                    bHtml += '<tr>' +
                        '<td><div>' + fmtDate(b.tgl_bayar) + '</div><div class="mt-1">' + badgeJenisBayar(b.jenis_bayar, b.cicilan_ke) + '</div>' +
                        (b.jadwal_berikutnya ? '<div class="text-muted mt-1" style="font-size:11px;">Next: ' + fmtDate(b.jadwal_berikutnya) + '</div>' : '') + '</td>' +
                        '<td class="text-right font-weight-bold">' + fmtRp(b.nominal_bayar) + '</td>' +
                        '<td>' + renderBuktiLink(b, false) +
                        (b.keterangan ? '<div class="text-muted mt-1" style="font-size:11px;">' + esc(b.keterangan) + '</div>' : '') + '</td>' +
                        '<td>' + esc(b.uploaded_by_name) + ' <span class="pm-badge-role">' + esc(b.uploaded_by_role) + '</span><div class="text-muted" style="font-size:11px;">' + esc(b.created_at) + '</div></td>' +
                        '<td>' + accInfo + '</td>' +
                        aksiCol +
                        '</tr>';
                });
            }
            $('#tbodyBuktiModal').html(bHtml);

            var kHtml = '';
            if (!ket.length) {
                kHtml = '<div class="text-center text-muted py-3">Belum ada remarks / pernyataan customer.</div>';
            } else {
                ket.forEach(function(k) {
                    var isLimpah = parseInt(k.is_limpah_legal || 0, 10) === 1;
                    kHtml += '<div class="pm-timeline-item"' + (isLimpah ? ' style="border-left-color:#dc2626;background:#fef2f2;"' : '') + '>' +
                        '<div class="d-flex justify-content-between align-items-center mb-1">' +
                        '<div><strong>' + esc(k.created_by_name) + '</strong> <span class="pm-badge-role">' + esc(k.created_by_role) + '</span>' +
                        (isLimpah ? ' <span class="badge badge-danger ml-1"><i class="fas fa-gavel"></i> Dilimpahkan ke Legal</span>' : '') +
                        '</div>' +
                        '<small class="text-muted">' + esc(k.created_at) + '</small>' +
                        '</div>' +
                        '<div style="white-space:pre-line;font-size:13px;">' + esc(k.pernyataan_customer) + '</div>' +
                        (k.tgl_janji_bayar ? '<div class="mt-1" style="font-size:12px;"><span class="badge badge-info">Janji Bayar: ' + fmtDate(k.tgl_janji_bayar) + '</span></div>' : '') +
                        '</div>';
                });
            }
            $('#listKeteranganModal').html(kHtml);

            var lHtml = '';
            if (!legalList.length) {
                lHtml = '<div class="text-center text-muted py-3">Belum ada update progress dari Tim Legal.</div>';
            } else {
                legalList.forEach(function(l) {
                    lHtml += '<div class="pm-timeline-item" style="border-left-color:#dc2626;background:#fef2f2;">' +
                        '<div class="d-flex justify-content-between align-items-center mb-1">' +
                        '<div><strong>' + esc(l.created_by_name) + '</strong> <span class="pm-badge-role">' + esc(l.created_by_role || 'LEGAL') + '</span>' +
                        (l.status_legal ? ' <span class="badge badge-danger ml-1"><i class="fas fa-gavel"></i> ' + esc(l.status_legal) + '</span>' : '') +
                        '</div>' +
                        '<small class="text-muted">' + esc(l.created_at) + '</small>' +
                        '</div>' +
                        '<div style="font-size:13px;white-space:pre-line;">' + esc(l.pernyataan_customer) + '</div>' +
                        (l.link_dokumen ? '<div class="mt-1"><a href="' + esc(l.link_dokumen) + '" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-danger"><i class="fas fa-external-link-alt"></i> Buka Dokumen Legal</a></div>' : '') +
                        '</div>';
                });
            }
            $('#listLegalModal').html(lHtml);

            if (openModal) {
                $('#modalDetailPiutang').modal('show');
            }
        });
    }

    $('#btnReload').on('click', loadList);
    $('#fltMode, #fltSkema, #fltMarketing, #fltCustomer').on('change', loadList);
    $('#fltSearch').on('keyup', function(e) { if (e.key === 'Enter') loadList(); });
    $('.pm-tab-switch').on('click', function(e) {
        e.preventDefault();
        var tab = $(this).data('tab');
        if (!tab || tab === activeTab) return;
        activeTab = tab;
        $('.pm-tab-switch').removeClass('active');
        $(this).addClass('active');
        $('#wrapFilterMode').toggle(activeTab === 'aktif');
        loadList();
    });

    $('#bukti_jenis').on('change', function() {
        if (activePiutangObj) {
            syncBuktiFormDefaults(activePiutangObj.pm, activePiutangObj.bukti);
        }
    });

    if (CAN_MANAGE) {
        $('#pm_skema_bayar').on('change', toggleSkemaSection);
        $('#pm_nominal_piutang, #pm_nominal_dp, #pm_tenor_cicilan').on('input', updateDpPreview);
        $('.btn-dp-pct').on('click', function() {
            var pct = parseFloat($(this).data('pct') || 0);
            var total = parseNumInput($('#pm_nominal_piutang').val());
            if (pct <= 0) {
                $('#pm_nominal_dp').val('');
            } else if (total > 0) {
                $('#pm_nominal_dp').val(Math.round(total * pct / 100));
            }
            updateDpPreview();
        });

        $('#btnTambahPiutang').on('click', function() {
            $('#formPiutangManual')[0].reset();
            $('#pm_id').val(0);
            $('#pm_id_customer').val('').trigger('change');
            $('#pm_id_marketing').val('').trigger('change');
            $('#pm_skema_bayar').val('TEMPO');
            toggleSkemaSection();
            $('#mdlFormTitle').text('Tambah Piutang');
            $('#modalFormPiutang').modal('show');
        });

        $(document).on('click', '.btn-edit-piutang', function() {
            var r = rowsById[$(this).data('id')];
            if (!r) return;
            $('#pm_id').val(r.id);
            $('#pm_no_invoice').val(r.no_invoice || '');
            $('#pm_tgl_invoice').val(r.tgl_invoice ? String(r.tgl_invoice).slice(0, 10) : '');
            $('#pm_no_po').val(r.no_po || '');
            $('#pm_id_customer').val(r.id_customer || '').trigger('change');
            $('#pm_id_marketing').val(r.id_marketing || '').trigger('change');
            $('#pm_skema_bayar').val(r.skema_bayar || 'TEMPO');
            $('#pm_jadwal_bayar').val(r.jadwal_bayar ? String(r.jadwal_bayar).slice(0, 10) : '');
            $('#pm_nominal_piutang').val(r.nominal_piutang || '');
            $('#pm_nominal_dp').val(parseFloat(r.nominal_dp || 0) > 0 ? r.nominal_dp : '');
            $('#pm_tenor_cicilan').val(parseInt(r.tenor_cicilan || 0, 10) > 0 ? r.tenor_cicilan : '');
            $('#pm_link_dokumen').val(r.link_dokumen || '');
            $('#pm_catatan').val(r.catatan || '');
            toggleSkemaSection();
            $('#mdlFormTitle').text('Edit Piutang');
            $('#modalFormPiutang').modal('show');
        });

        $('#formPiutangManual').on('submit', function(e) {
            e.preventDefault();
            var btn = $('#btnSavePiutang').prop('disabled', true);
            $.post(BASE + '/ajax_save_piutang', $(this).serialize(), function(res) {
                btn.prop('disabled', false);
                if (res && res.status === 'success') {
                    $('#modalFormPiutang').modal('hide');
                    Swal.fire('Berhasil', res.msg, 'success');
                    loadList();
                } else {
                    Swal.fire('Gagal', res ? res.msg : 'Gagal menyimpan data piutang', 'error');
                }
            }, 'json').fail(function() {
                btn.prop('disabled', false);
                Swal.fire('Error', 'Terjadi kesalahan jaringan.', 'error');
            });
        });

        $(document).on('click', '.btn-delete-piutang', function() {
            var id = $(this).data('id');
            var inv = $(this).data('inv');
            Swal.fire({
                title: 'Hapus Data Piutang?',
                text: 'Piutang invoice ' + inv + ' akan dihapus dari daftar tracking.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                confirmButtonColor: '#ef4444',
                cancelButtonText: 'Batal'
            }).then(function(r) {
                if (!r.isConfirmed && !r.value) return;
                $.post(BASE + '/ajax_delete_piutang', { id: id }, function(res) {
                    if (res && res.status === 'success') {
                        Swal.fire('Terhapus', res.msg, 'success');
                        loadList();
                    } else {
                        Swal.fire('Gagal', res ? res.msg : 'Gagal menghapus piutang', 'error');
                    }
                }, 'json');
            });
        });
    }

    function kirimNotifCro(idPiutang, label) {
        Swal.fire({
            title: 'Kirim Notifikasi ke CRO?',
            text: label,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Kirim Notif',
            confirmButtonColor: '#f59e0b',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (!r.isConfirmed && !r.value) return;
            $.post(BASE + '/ajax_kirim_notif_cro', { id_piutang: idPiutang || 0 }, function(res) {
                if (res && res.status === 'success') {
                    Swal.fire('Terkirim', res.msg, 'success');
                } else {
                    Swal.fire('Gagal', res ? res.msg : 'Gagal mengirim notifikasi ke CRO', 'error');
                }
            }, 'json').fail(function() {
                Swal.fire('Error', 'Terjadi kesalahan jaringan saat mengirim notifikasi.', 'error');
            });
        });
    }

    $('#btnNotifCroAll').on('click', function() {
        kirimNotifCro(0, 'Notifikasi WA & Inbox Office akan dikirim ke seluruh CRO untuk semua piutang yang sudah/sedang jatuh tempo.');
    });

    $(document).on('click', '.btn-notif-cro-row', function() {
        var id = $(this).data('id');
        var inv = $(this).data('inv');
        kirimNotifCro(id, 'Kirim notifikasi jatuh tempo invoice ' + inv + ' ke CRO (WA & Inbox Office)?');
    });

    $(document).on('click', '.btn-open-detail', function() {
        loadDetail($(this).data('id'), true);
    });

    $('#formUploadBukti').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSubmitBukti').prop('disabled', true);
        $.post(BASE + '/ajax_upload_bukti', $(this).serialize(), function(res) {
            btn.prop('disabled', false);
            if (res && res.status === 'success') {
                Swal.fire('Berhasil', res.msg, 'success');
                $('#formUploadBukti')[0].reset();
                $('#bukti_id_piutang').val(activePiutangId);
                $('#bukti_tgl').val('<?= date('Y-m-d') ?>');
                loadDetail(activePiutangId, false);
                loadList();
            } else {
                Swal.fire('Gagal', res ? res.msg : 'Gagal menyimpan bukti', 'error');
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false);
            Swal.fire('Error', 'Terjadi kesalahan jaringan saat menyimpan bukti.', 'error');
        });
    });

    $(document).on('click', '.btn-acc-bukti', function() {
        var id = $(this).data('id');
        var action = $(this).data('action');
        var isApprove = (action === 'APPROVED');
        Swal.fire({
            title: isApprove ? 'ACC Bukti Pembayaran?' : 'Tolak Bukti Pembayaran?',
            input: 'text',
            inputLabel: isApprove ? 'Catatan Accounting/Finance (opsional)' : 'Alasan Penolakan (wajib)',
            inputPlaceholder: isApprove ? 'Contoh: Dana sudah masuk rekening BCA' : 'Contoh: Nominal tidak sesuai mutasi',
            icon: isApprove ? 'question' : 'warning',
            showCancelButton: true,
            confirmButtonText: isApprove ? 'Ya, ACC' : 'Ya, Tolak',
            confirmButtonColor: isApprove ? '#10b981' : '#ef4444',
            cancelButtonText: 'Batal',
            preConfirm: function(val) {
                if (!isApprove && (!val || !val.trim())) {
                    Swal.showValidationMessage('Alasan penolakan wajib diisi.');
                    return false;
                }
                return val ? val.trim() : '';
            }
        }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post(BASE + '/ajax_acc_bukti', { id: id, action: action, acc_note: r.value || '' }, function(res) {
                if (res && res.status === 'success') {
                    Swal.fire('Berhasil', res.msg, 'success');
                    loadDetail(activePiutangId, false);
                    loadList();
                } else {
                    Swal.fire('Gagal', res ? res.msg : 'Proses ACC gagal', 'error');
                }
            }, 'json').fail(function() {
                Swal.fire('Error', 'Terjadi kesalahan jaringan saat memproses ACC.', 'error');
            });
        });
    });

    $('#formAddKeterangan').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSubmitKet').prop('disabled', true);
        $.post(BASE + '/ajax_add_keterangan', $(this).serialize(), function(res) {
            btn.prop('disabled', false);
            if (res && res.status === 'success') {
                Swal.fire('Berhasil', res.msg, 'success');
                $('#ket_pernyataan').val('');
                $('#ket_janji').val('');
                loadDetail(activePiutangId, false);
                loadList();
            } else {
                Swal.fire('Gagal', res ? res.msg : 'Gagal menyimpan remarks', 'error');
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false);
            Swal.fire('Error', 'Terjadi kesalahan jaringan.', 'error');
        });
    });

    function triggerLimpahkanLegal() {
        if (!activePiutangId) return;
        Swal.fire({
            title: 'Limpahkan Piutang ke Legal?',
            text: 'Tab Legal akan dibuka untuk Bu Dian (Tim Legal) dan notifikasi akan dikirim ke Legal & Grup Marketing.',
            input: 'textarea',
            inputLabel: 'Catatan / Alasan Pelimpahan (opsional)',
            inputPlaceholder: 'Contoh: Sudah FU beberapa kali tidak ada respon, dilimpahkan untuk penerbitan SP1/Somasi',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Limpahkan ke Legal',
            confirmButtonColor: '#dc2626',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post(BASE + '/ajax_limpahkan_legal', { id_piutang: activePiutangId, catatan: r.value || '' }, function(res) {
                if (res && res.status === 'success') {
                    Swal.fire('Berhasil', res.msg, 'success');
                    loadDetail(activePiutangId, false);
                    loadList();
                } else {
                    Swal.fire('Gagal', res ? res.msg : 'Gagal melimpahkan ke Legal', 'error');
                }
            }, 'json').fail(function() {
                Swal.fire('Error', 'Terjadi kesalahan jaringan.', 'error');
            });
        });
    }

    $('#btnLimpahkanLegal').on('click', triggerLimpahkanLegal);
    $(document).on('click', '.btn-trigger-limpah-legal', triggerLimpahkanLegal);

    $('#formAddLegalProgress').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSubmitLegal').prop('disabled', true);
        $.post(BASE + '/ajax_add_legal_progress', $(this).serialize(), function(res) {
            btn.prop('disabled', false);
            if (res && res.status === 'success') {
                Swal.fire('Berhasil', res.msg, 'success');
                $('#legal_catatan').val('');
                $('#legal_link').val('');
                loadDetail(activePiutangId, false);
                loadList();
            } else {
                Swal.fire('Gagal', res ? res.msg : 'Gagal menyimpan progress Legal', 'error');
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false);
            Swal.fire('Error', 'Terjadi kesalahan jaringan.', 'error');
        });
    });

    $('#fltTahun').on('change', function() {
        loadList();
    });

    $('#btnImportExcel').on('click', function() {
        $('#formImportExcel')[0].reset();
        $('#importExcelResult').hide().empty();
        $('#modalImportExcel').modal('show');
    });

    $('#formImportExcel').on('submit', function(e) {
        e.preventDefault();
        var fd = new FormData(this);
        var btn = $('#btnSubmitImport').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Mengimpor...');
        $.ajax({
            url: BASE + '/ajax_import_excel',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-upload"></i> Mulai Import');
                if (res && res.status === 'success') {
                    var info = res.data || {};
                    var detail = '<div class="alert alert-success py-2 mb-0">' + esc(res.msg) + '</div>';
                    if (info.errors && info.errors.length) {
                        detail += '<div class="alert alert-warning py-2 mt-2 mb-0"><strong>Catatan:</strong><br>' + info.errors.map(esc).join('<br>') + '</div>';
                    }
                    $('#importExcelResult').html(detail).show();
                    loadList();
                } else {
                    Swal.fire('Gagal', res ? res.msg : 'Import Excel gagal.', 'error');
                }
            },
            error: function() {
                btn.prop('disabled', false).html('<i class="fas fa-upload"></i> Mulai Import');
                Swal.fire('Error', 'Terjadi kesalahan jaringan saat import Excel.', 'error');
            }
        });
    });

    loadList();
});
</script>
