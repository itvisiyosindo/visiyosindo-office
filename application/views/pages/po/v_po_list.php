<?php
// Home dashboard link by active module
$home_dash = 'dashboard_helpdesk';
if (($switch ?? '') === 'marketing') $home_dash = 'dashboard_marketing';
elseif (($switch ?? '') === 'accounting') $home_dash = 'dashboard_accounting';
elseif (($switch ?? '') === 'inventory') $home_dash = 'dashboard_inventory';
elseif (($switch ?? '') === 'visilab') $home_dash = 'dashboard_visilab';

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

$resetAllUrl = base_url('po_system' . (!empty($from_nav) ? '?from=' . urlencode($from_nav) : ''));

$activeFilterCount = 0;
if (!empty($cur_status)) $activeFilterCount++;
if (!empty($cur_status_proses)) $activeFilterCount++;
if (!empty($cur_release_wh)) $activeFilterCount++;
if (!empty($cur_jalur)) $activeFilterCount++;
if (!empty($cur_sales)) $activeFilterCount++;
if (!empty($cur_bulan) || !empty($cur_tahun)) $activeFilterCount++;

$namaBulanList = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$isBulanIni = (!empty($cur_bulan) && (int)$cur_bulan === (int)date('m') && !empty($cur_tahun) && (int)$cur_tahun === (int)date('Y'));
$poCount = is_array($po_list ?? null) ? count($po_list) : 0;
?>

<style>
.po-page {
    font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    color: #1e293b;
    padding-bottom: 28px;
}

/* Hero Header */
.po-hero {
    background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 58%, #0284c7 100%);
    color: #fff;
    border-radius: 16px;
    padding: 22px 26px;
    margin-bottom: 18px;
    box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14);
    position: relative;
    overflow: hidden;
}
.po-hero::after {
    content: '';
    position: absolute;
    right: -50px;
    top: -50px;
    width: 240px;
    height: 240px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(56, 189, 248, 0.24) 0%, rgba(56, 189, 248, 0) 70%);
    pointer-events: none;
}
.po-hero-crumb {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11.5px;
    font-weight: 600;
    color: #bae6fd;
    margin-bottom: 6px;
}
.po-hero-crumb a {
    color: #e0f2fe;
    text-decoration: none;
    opacity: 0.85;
    transition: opacity 0.15s;
}
.po-hero-crumb a:hover { opacity: 1; }
.po-hero-title {
    font-size: 1.4rem;
    font-weight: 800;
    color: #fff;
    margin: 0;
    letter-spacing: -0.015em;
    line-height: 1.25;
}
.po-hero-desc {
    font-size: 0.83rem;
    color: #cbd5e1;
    margin-top: 4px;
}
.po-hero-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.22);
    color: #e0f2fe;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.3px;
}
.po-hero-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    position: relative;
    z-index: 1;
}
.po-btn-hero-ghost {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 15px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    color: #f8fafc;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.24);
    transition: all 0.16s ease;
    cursor: pointer;
    text-decoration: none !important;
}
.po-btn-hero-ghost:hover {
    background: rgba(255, 255, 255, 0.22);
    color: #fff;
    transform: translateY(-1px);
}
.po-btn-hero-primary {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 16px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    color: #0f172a !important;
    background: #ffffff;
    border: 1px solid #ffffff;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.2);
    transition: all 0.16s ease;
    text-decoration: none !important;
}
.po-btn-hero-primary:hover {
    background: #f0f9ff;
    transform: translateY(-1px);
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.26);
}

/* Alerts & Notice Banner */
.po-page .po-alert {
    border-radius: 12px;
    padding: 12px 16px;
    margin-bottom: 16px;
    font-size: 13px;
    border: 1px solid transparent;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}
.po-alert-success { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
.po-alert-danger  { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
.po-notice-wh {
    background: linear-gradient(135deg, #eef2ff 0%, #f8fafc 100%);
    border: 1px solid #c7d2fe;
    border-left: 4px solid #4f46e5;
    border-radius: 12px;
    padding: 12px 16px;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    box-shadow: 0 2px 8px rgba(79, 70, 229, 0.06);
}
.po-notice-icon {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: #e0e7ff;
    color: #4338ca;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

/* KPI Stat Cards */
.po-kpi-card {
    display: block;
    text-decoration: none !important;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 16px 18px;
    height: 100%;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    position: relative;
    overflow: hidden;
}
.po-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.08);
    border-color: #cbd5e1;
}
.po-kpi-card::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    border-radius: 14px 0 0 14px;
}
.po-kpi-blue::before   { background: linear-gradient(180deg, #3b82f6, #1d4ed8); }
.po-kpi-amber::before  { background: linear-gradient(180deg, #f59e0b, #d97706); }
.po-kpi-green::before  { background: linear-gradient(180deg, #10b981, #059669); }
.po-kpi-purple::before { background: linear-gradient(180deg, #8b5cf6, #6d28d9); }

.po-kpi-card.is-active.po-kpi-blue   { border-color: #93c5fd; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12); }
.po-kpi-card.is-active.po-kpi-amber  { border-color: #fcd34d; box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.14); }
.po-kpi-card.is-active.po-kpi-green  { border-color: #6ee7b7; box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.14); }
.po-kpi-card.is-active.po-kpi-purple { border-color: #c4b5fd; box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.14); }

.po-kpi-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.45px;
    color: #64748b;
    margin-bottom: 4px;
}
.po-kpi-value {
    font-size: 1.6rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
}
.po-kpi-sub {
    font-size: 11.5px;
    color: #94a3b8;
    margin-top: 5px;
    font-weight: 500;
}
.po-kpi-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}
.po-kpi-blue .po-kpi-icon   { background: #eff6ff; color: #2563eb; }
.po-kpi-amber .po-kpi-icon  { background: #fffbeb; color: #d97706; }
.po-kpi-green .po-kpi-icon  { background: #ecfdf5; color: #059669; }
.po-kpi-purple .po-kpi-icon { background: #f5f3ff; color: #7c3aed; }

/* Surface Cards */
.po-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    margin-bottom: 18px;
}
.po-card-head {
    padding: 13px 18px;
    border-bottom: 1px solid #edf2f7;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}
.po-card-title {
    font-size: 0.9rem;
    font-weight: 800;
    color: #0f172a;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin: 0;
}

/* Filter Panel */
.po-filter-body {
    padding: 14px 18px 16px;
}
.po-controls-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
}
.po-control-group {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.po-control-label {
    font-size: 11.5px;
    font-weight: 700;
    color: #64748b;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    white-space: nowrap;
}
.po-select {
    height: 34px;
    padding: 4px 10px;
    font-size: 12.5px;
    font-weight: 600;
    color: #1e293b;
    background-color: #fff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.po-select:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.14);
}
.po-btn-soft {
    height: 34px;
    padding: 0 12px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #334155;
    cursor: pointer;
    transition: all 0.15s ease;
    text-decoration: none !important;
}
.po-btn-soft:hover {
    background: #f8fafc;
    border-color: #94a3b8;
    color: #0f172a;
}
.po-btn-soft.btn-primary-soft {
    background: #2563eb;
    border-color: #2563eb;
    color: #fff;
}
.po-btn-soft.btn-primary-soft:hover {
    background: #1d4ed8;
    border-color: #1d4ed8;
}
.po-btn-soft.is-active {
    background: #1d4ed8;
    border-color: #1d4ed8;
    color: #fff;
}
.po-btn-soft.is-active i { color: #fff !important; }

.po-sort-group {
    display: inline-flex;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    overflow: hidden;
    background: #fff;
}
.po-sort-group button {
    height: 32px;
    padding: 0 10px;
    border: 0;
    background: transparent;
    font-size: 11.5px;
    font-weight: 700;
    color: #475569;
    cursor: pointer;
    transition: background 0.15s, color 0.15s;
}
.po-sort-group button + button {
    border-left: 1px solid #e2e8f0;
}
.po-sort-group button:hover {
    background: #eff6ff;
    color: #1d4ed8;
}

/* Status Pills Matrix */
.po-filter-matrix {
    background: #f8fafc;
    border: 1px solid #edf2f7;
    border-radius: 10px;
    padding: 10px 14px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.po-filter-row {
    display: flex;
    align-items: flex-start;
    gap: 10px;
}
.po-filter-row + .po-filter-row {
    padding-top: 8px;
    border-top: 1px dashed #e2e8f0;
}
.po-filter-row-label {
    flex: 0 0 92px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #64748b;
    padding-top: 5px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.po-filter-pills {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    flex: 1;
}
.po-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    text-decoration: none !important;
    transition: all 0.15s ease;
    line-height: 1.35;
}
.po-pill:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
    color: #0f172a;
}
.po-pill .po-pill-cnt {
    font-size: 10.5px;
    font-weight: 700;
    padding: 1px 6px;
    border-radius: 999px;
    background: #f1f5f9;
    color: #475569;
    font-variant-numeric: tabular-nums;
}
.po-pill.active {
    background: #1d4ed8;
    border-color: #1d4ed8;
    color: #fff;
    box-shadow: 0 2px 8px rgba(29, 78, 216, 0.25);
}
.po-pill.active-amber {
    background: #d97706;
    border-color: #d97706;
    color: #fff;
    box-shadow: 0 2px 8px rgba(217, 119, 6, 0.25);
}
.po-pill.active-green {
    background: #059669;
    border-color: #059669;
    color: #fff;
    box-shadow: 0 2px 8px rgba(5, 150, 105, 0.25);
}
.po-pill.active-purple {
    background: #6d28d9;
    border-color: #6d28d9;
    color: #fff;
    box-shadow: 0 2px 8px rgba(109, 40, 217, 0.25);
}
.po-pill.active-red {
    background: #dc2626;
    border-color: #dc2626;
    color: #fff;
    box-shadow: 0 2px 8px rgba(220, 38, 38, 0.25);
}
.po-pill[class*="active"] .po-pill-cnt {
    background: rgba(255, 255, 255, 0.22);
    color: #fff;
}

/* DataTables Wrapper Polish */
.po-table-wrap {
    padding: 14px 18px 18px;
}
.po-table-wrap .dataTables_wrapper .row:first-child {
    margin-bottom: 12px;
    align-items: center;
}
.po-table-wrap .dataTables_wrapper .row:last-child {
    margin-top: 14px;
    align-items: center;
}
.po-table-wrap .dataTables_length label,
.po-table-wrap .dataTables_filter label {
    font-size: 12.5px;
    font-weight: 600;
    color: #475569;
    margin-bottom: 0;
}
.po-table-wrap .dataTables_length select,
.po-table-wrap .dataTables_filter input {
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    font-size: 12.5px;
    padding: 4px 10px;
    height: 34px;
    color: #0f172a;
}
.po-table-wrap .dataTables_filter input {
    min-width: 220px;
}
.po-table-wrap .dataTables_filter input:focus,
.po-table-wrap .dataTables_length select:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.14);
}
.po-table-wrap .dataTables_info {
    font-size: 12px;
    color: #64748b;
    padding-top: 0 !important;
}
.po-table-wrap .pagination {
    gap: 4px;
    margin-bottom: 0;
}
.po-table-wrap .page-item .page-link {
    border-radius: 8px !important;
    border: 1px solid #e2e8f0;
    color: #334155;
    font-size: 12px;
    font-weight: 600;
    padding: 5px 10px;
}
.po-table-wrap .page-item.active .page-link {
    background: #1d4ed8;
    border-color: #1d4ed8;
    color: #fff;
}

/* Modern Table */
.po-table {
    border-collapse: separate;
    border-spacing: 0;
    width: 100% !important;
    font-variant-numeric: tabular-nums;
}
.po-table thead th {
    background: #f1f5f9;
    color: #334155;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 800;
    padding: 12px 12px;
    border-top: 1px solid #e2e8f0;
    border-bottom: 2px solid #cbd5e1;
    white-space: nowrap;
}
.po-table thead th:first-child { border-top-left-radius: 10px; }
.po-table thead th:last-child  { border-top-right-radius: 10px; }
.po-table tbody td {
    padding: 14px 12px;
    vertical-align: top;
    border-bottom: 1px solid #e2e8f0;
    font-size: 13px;
    color: #1e293b;
    line-height: 1.45;
}
.po-table tbody tr:nth-child(even) td {
    background-color: #fafbfd;
}
.po-table tbody tr {
    transition: background-color 0.14s ease;
}
.po-table tbody tr:hover td {
    background-color: #eff6ff !important;
}
.po-table tbody tr:hover td:first-child {
    box-shadow: inset 3px 0 0 #2563eb;
}
.po-no-link {
    font-weight: 800;
    color: #1d4ed8;
    font-size: 13.5px;
    text-decoration: none;
    line-height: 1.3;
    display: inline-block;
}
.po-no-link:hover {
    color: #1e3a8a;
    text-decoration: underline;
}
.po-meta-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    margin-top: 4px;
    font-size: 11.5px;
    color: #64748b;
}
.po-code-chip {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 10.5px;
    font-weight: 600;
    color: #475569;
    background: #eef2f6;
    padding: 1px 6px;
    border-radius: 5px;
}
.po-cell-stack {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.po-status-line {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
}
.po-micro-lbl {
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.35px;
    color: #94a3b8;
    min-width: 48px;
}

/* Soft Pastel Status Badges */
.po-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    font-size: 11.2px;
    font-weight: 700;
    border-radius: 999px;
    line-height: 1.25;
    white-space: nowrap;
}
.po-badge-chip {
    border-radius: 7px;
    padding: 4px 9px;
    font-size: 11px;
}
.po-b-amber  { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
.po-b-green  { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
.po-b-red    { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
.po-b-slate  { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
.po-b-blue   { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
.po-b-sky    { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
.po-b-cyan   { background: #ecfeff; color: #155e75; border: 1px solid #a5f3fc; }
.po-b-indigo { background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; }
.po-b-purple { background: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe; }

.po-tag-xs {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 10px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 6px;
    margin-top: 4px;
    line-height: 1.3;
}
.po-note-box {
    padding: 5px 8px;
    border-radius: 6px;
    font-size: 11px;
    line-height: 1.35;
    text-align: left;
    max-width: 240px;
}

/* 4-Step Approval Dots */
.po-steps {
    display: inline-flex;
    align-items: center;
    gap: 3px;
}
.po-step-dot {
    min-width: 22px;
    height: 22px;
    padding: 0 4px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 9.5px;
    font-weight: 800;
    border-radius: 6px;
}
.po-step-done    { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
.po-step-pending { background: #f1f5f9; color: #94a3b8; border: 1px solid #e2e8f0; }
.po-step-reject  { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }

/* Action Buttons */
.po-actions {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
}
.po-act-btn {
    width: 30px;
    height: 30px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    font-size: 12px;
    border: 1px solid transparent;
    transition: all 0.15s ease;
    text-decoration: none !important;
}
.po-act-detail { background: #eff6ff; color: #1d4ed8; border-color: #dbeafe; }
.po-act-detail:hover { background: #1d4ed8; color: #fff; }
.po-act-edit   { background: #fffbeb; color: #d97706; border-color: #fde68a; }
.po-act-edit:hover   { background: #d97706; color: #fff; }
.po-act-del    { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
.po-act-del:hover    { background: #dc2626; color: #fff; }

/* Modal Polish */
.po-modal .modal-content {
    border: 0;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.22);
}
.po-modal .modal-header {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 15px 20px;
}
.po-modal .modal-body {
    padding: 20px;
}
.po-modal .modal-footer {
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    padding: 12px 20px;
}
.po-modal .form-control {
    border-radius: 8px;
    border-color: #cbd5e1;
    font-size: 13px;
}

@media (max-width: 767px) {
    .po-hero { padding: 18px; }
    .po-filter-row { flex-direction: column; gap: 5px; }
    .po-filter-row-label { flex: auto; padding-top: 0; }
    .po-table-wrap { padding: 12px; }
}
</style>

<div class="po-page">
    <!-- Hero Header -->
    <div class="po-hero">
        <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 14px;">
            <div style="position: relative; z-index: 1;">
                <div class="po-hero-crumb">
                    <a href="<?= base_url($home_dash) ?>"><i class="fas fa-home mr-1"></i>Dashboard</a>
                    <span>/</span>
                    <span><?= htmlspecialchars($page_desc) ?></span>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                    <h4 class="po-hero-title"><i class="fas fa-file-signature mr-2"></i><?= htmlspecialchars($page_title) ?></h4>
                    <span class="po-hero-pill"><i class="fas fa-layer-group"></i> Purchase Order</span>
                </div>
                <div class="po-hero-desc">Kelola penerimaan, kroscek CRO, approval berjenjang, dan pengiriman Purchase Order customer.</div>
            </div>
            <div class="po-hero-actions">
                <button type="button" class="po-btn-hero-ghost" data-toggle="modal" data-target="#modalPasswordDokumen">
                    <i class="fas fa-key"></i> Password Dokumen
                </button>
                <button type="button" class="po-btn-hero-ghost" data-toggle="modal" data-target="#modalCetakLaporan">
                    <i class="fas fa-print"></i> Cetak Laporan
                </button>
                <a href="<?= base_url('po_system/tambah' . (!empty($from_nav) ? '?from=' . urlencode($from_nav) : '')) ?>" class="po-btn-hero-primary">
                    <i class="fas fa-plus-circle text-primary"></i> Input PO Baru
                </a>
            </div>
        </div>
    </div>

    <!-- Flash Message Alerts -->
    <?php if ($this->session->flashdata('success')): ?>
        <div class="alert po-alert po-alert-success alert-dismissible fade show" role="alert">
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle fa-lg mr-3"></i>
                <div>
                    <strong class="d-block">Berhasil!</strong>
                    <span><?= $this->session->flashdata('success'); ?></span>
                </div>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
    <?php endif; ?>
    <?php if ($this->session->flashdata('error')): ?>
        <div class="alert po-alert po-alert-danger alert-dismissible fade show" role="alert">
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-triangle fa-lg mr-3"></i>
                <div>
                    <strong class="d-block">Pemberitahuan</strong>
                    <span><?= $this->session->flashdata('error'); ?></span>
                </div>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
    <?php endif; ?>

    <!-- Notice Release PO (CRO -> Warehouse) -->
    <?php if (($stats->total_wh_released ?? 0) > 0): ?>
        <div class="po-notice-wh" role="alert">
            <div class="d-flex align-items-center" style="gap: 12px;">
                <span class="po-notice-icon"><i class="fas fa-paper-plane"></i></span>
                <div>
                    <div class="font-weight-bold text-dark" style="font-size: 13px;">Notice Release PO (CRO &rarr; Warehouse)</div>
                    <div class="text-muted" style="font-size: 12.2px;">
                        Terdapat <strong class="text-dark"><?= (int)$stats->total_wh_released ?> PO</strong> sudah di-release oleh CRO ke Warehouse dan menunggu proses pengiriman gudang.
                    </div>
                </div>
            </div>
            <a href="<?= $makeUrl(null, null, null, null, null, 'released') ?>" class="btn btn-sm font-weight-bold text-white px-3" style="background: #4f46e5; border-radius: 999px; font-size: 12px;">
                <i class="fas fa-filter mr-1"></i> Lihat PO Released
            </a>
        </div>
    <?php endif; ?>

    <!-- KPI Stat Cards (Clickable Quick Filters) -->
    <div class="row mb-3">
        <div class="col-xl-3 col-sm-6 mb-3">
            <a href="<?= $makeUrl('', '') ?>" class="po-kpi-card po-kpi-blue <?= (empty($cur_status) && empty($cur_status_proses)) ? 'is-active' : '' ?>">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="po-kpi-label">Total PO Masuk</div>
                        <div class="po-kpi-value"><?= number_format($stats->total ?? 0) ?></div>
                        <div class="po-kpi-sub">Semua dokumen PO</div>
                    </div>
                    <div class="po-kpi-icon"><i class="fas fa-file-invoice"></i></div>
                </div>
            </a>
        </div>
        <div class="col-xl-3 col-sm-6 mb-3">
            <a href="<?= $makeUrl('menunggu_kroscek', '') ?>" class="po-kpi-card po-kpi-amber <?= ($cur_status === 'menunggu_kroscek') ? 'is-active' : '' ?>">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="po-kpi-label">Menunggu Kroscek</div>
                        <div class="po-kpi-value" style="color: #d97706;"><?= number_format($stats->total_menunggu ?? 0) ?></div>
                        <div class="po-kpi-sub">Perlu verifikasi CRO</div>
                    </div>
                    <div class="po-kpi-icon"><i class="fas fa-clock"></i></div>
                </div>
            </a>
        </div>
        <div class="col-xl-3 col-sm-6 mb-3">
            <a href="<?= $makeUrl('', 'SUDAH DI PROSES') ?>" class="po-kpi-card po-kpi-green <?= ($cur_status_proses === 'SUDAH DI PROSES') ? 'is-active' : '' ?>">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="po-kpi-label">Sudah Diproses</div>
                        <div class="po-kpi-value" style="color: #059669;"><?= number_format($stats->total_sudah ?? 0) ?></div>
                        <div class="po-kpi-sub">Lolos &amp; siap diproses</div>
                    </div>
                    <div class="po-kpi-icon"><i class="fas fa-check-double"></i></div>
                </div>
            </a>
        </div>
        <div class="col-xl-3 col-sm-6 mb-3">
            <a href="<?= $makeUrl('', 'HOLD / INDENT') ?>" class="po-kpi-card po-kpi-purple <?= ($cur_status_proses === 'HOLD / INDENT') ? 'is-active' : '' ?>">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="po-kpi-label">Hold / Indent Stock</div>
                        <div class="po-kpi-value" style="color: #7c3aed;"><?= number_format($stats->total_hold ?? 0) ?></div>
                        <div class="po-kpi-sub">Menunggu ketersediaan</div>
                    </div>
                    <div class="po-kpi-icon"><i class="fas fa-pause-circle"></i></div>
                </div>
            </a>
        </div>
    </div>

    <!-- Filter Panel Card -->
    <div class="po-card">
        <div class="po-card-head">
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                <h6 class="po-card-title"><i class="fas fa-sliders-h text-primary"></i> Filter Data PO</h6>
                <?php if ($activeFilterCount > 0): ?>
                    <span class="po-badge po-b-blue"><?= $activeFilterCount ?> filter aktif</span>
                    <a href="<?= $resetAllUrl ?>" class="po-badge po-b-red" style="text-decoration: none;" title="Hapus semua filter aktif">
                        <i class="fas fa-times"></i> Reset Semua
                    </a>
                <?php endif; ?>
            </div>
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                <a href="<?= $makeUrl(null, null, null, null, null, null, $cur_jalur === 'visilab' ? '' : 'visilab') ?>" class="po-pill <?= $cur_jalur === 'visilab' ? 'active-purple' : '' ?>" title="Filter khusus PO yang diproses melalui jalur Visilab">
                    <i class="fas fa-flask"></i> Proses Visilab <span class="po-pill-cnt"><?= (int)($stats->total_proses_visilab ?? 0) ?></span>
                </a>
                <div class="po-sort-group" title="Urutkan tabel berdasarkan nama marketing">
                    <button type="button" id="btnSortMarketingAsc"><i class="fas fa-sort-alpha-down mr-1"></i>Marketing A-Z</button>
                    <button type="button" id="btnSortMarketingDesc">Z-A</button>
                </div>
            </div>
        </div>

        <div class="po-filter-body">
            <!-- Row 1: Marketing & Periode Controls -->
            <div class="po-controls-bar">
                <div class="po-control-group">
                    <span class="po-control-label"><i class="fas fa-user-tie text-primary"></i> Marketing</span>
                    <select id="select_filter_sales" class="po-select" style="min-width: 220px; max-width: 280px;">
                        <option value="<?= $makeUrl(null, null, '') ?>" <?= empty($cur_sales) ? 'selected' : '' ?>>Semua Marketing / Pengaju</option>
                        <?php if (!empty($sales_list)): ?>
                            <?php foreach ($sales_list as $sl): ?>
                                <?php
                                    $slLabel = $sl->nama;
                                    if (!empty($sl->jabatan) && stripos($sl->nama, $sl->jabatan) === false) {
                                        $slLabel .= ' (' . $sl->jabatan . ')';
                                    }
                                    $isSelected = (!empty($cur_sales) && (string)$cur_sales === (string)$sl->pengguna_id);
                                ?>
                                <option value="<?= $makeUrl(null, null, $sl->pengguna_id) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($slLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="po-control-group">
                    <span class="po-control-label"><i class="fas fa-calendar-alt text-info"></i> Periode</span>
                    <select id="select_filter_bulan" class="po-select" style="min-width: 130px;">
                        <option value="">Semua Bulan</option>
                        <?php foreach ($namaBulanList as $mCode => $mName): ?>
                            <option value="<?= $mCode ?>" <?= (!empty($cur_bulan) && (int)$cur_bulan === (int)$mCode) ? 'selected' : '' ?>><?= $mName ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select id="select_filter_tahun" class="po-select" style="min-width: 105px;">
                        <option value="">Semua Tahun</option>
                        <?php if (!empty($tahun_list)): ?>
                            <?php foreach ($tahun_list as $yr): ?>
                                <option value="<?= $yr ?>" <?= (!empty($cur_tahun) && (int)$cur_tahun === (int)$yr) ? 'selected' : '' ?>><?= $yr ?></option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="<?= date('Y') ?>" <?= (!empty($cur_tahun) && (int)$cur_tahun === (int)date('Y')) ? 'selected' : '' ?>><?= date('Y') ?></option>
                        <?php endif; ?>
                    </select>
                    <button type="button" id="btnApplyPeriode" class="po-btn-soft btn-primary-soft" title="Terapkan filter periode">
                        <i class="fas fa-filter"></i> Terapkan
                    </button>
                    <a href="<?= $makeUrl(null, null, null, date('m'), date('Y')) ?>" class="po-btn-soft <?= $isBulanIni ? 'is-active' : '' ?>" title="Tampilkan PO bulan <?= date('F Y') ?>">
                        <i class="fas fa-calendar-check text-success"></i> Bulan Ini (<?= date('M Y') ?>)
                    </a>
                </div>
            </div>

            <!-- Row 2: Status Filter Matrix -->
            <div class="po-filter-matrix">
                <!-- Kroscek -->
                <div class="po-filter-row">
                    <span class="po-filter-row-label"><i class="fas fa-check-square text-primary"></i> Kroscek</span>
                    <div class="po-filter-pills">
                        <a href="<?= $makeUrl('', null) ?>" class="po-pill <?= empty($cur_status) ? 'active' : '' ?>">
                            Semua <span class="po-pill-cnt"><?= $stats->total ?? 0 ?></span>
                        </a>
                        <a href="<?= $makeUrl('menunggu_kroscek', null) ?>" class="po-pill <?= $cur_status == 'menunggu_kroscek' ? 'active-amber' : '' ?>">
                            <i class="fas fa-clock"></i> Menunggu <span class="po-pill-cnt"><?= $stats->total_menunggu ?? 0 ?></span>
                        </a>
                        <a href="<?= $makeUrl('sesuai', null) ?>" class="po-pill <?= $cur_status == 'sesuai' ? 'active-green' : '' ?>">
                            <i class="fas fa-check"></i> Sesuai / Lolos <span class="po-pill-cnt"><?= $stats->total_sesuai ?? 0 ?></span>
                        </a>
                        <a href="<?= $makeUrl('revisi', null) ?>" class="po-pill <?= $cur_status == 'revisi' ? 'active-red' : '' ?>">
                            <i class="fas fa-undo"></i> Perlu Revisi <span class="po-pill-cnt"><?= $stats->total_revisi ?? 0 ?></span>
                        </a>
                        <a href="<?= $makeUrl('ditolak', null) ?>" class="po-pill <?= $cur_status == 'ditolak' ? 'active' : '' ?>">
                            <i class="fas fa-ban"></i> Ditolak <span class="po-pill-cnt"><?= $stats->total_ditolak ?? 0 ?></span>
                        </a>
                    </div>
                </div>

                <!-- Proses PO -->
                <div class="po-filter-row">
                    <span class="po-filter-row-label"><i class="fas fa-tasks text-info"></i> Proses PO</span>
                    <div class="po-filter-pills">
                        <a href="<?= $makeUrl(null, '') ?>" class="po-pill <?= empty($cur_status_proses) ? 'active' : '' ?>">
                            Semua Proses
                        </a>
                        <a href="<?= $makeUrl(null, 'BELUM DI PROSES') ?>" class="po-pill <?= $cur_status_proses == 'BELUM DI PROSES' ? 'active' : '' ?>">
                            <i class="fas fa-hourglass-start"></i> Belum Diproses <span class="po-pill-cnt"><?= $stats->total_belum ?? 0 ?></span>
                        </a>
                        <a href="<?= $makeUrl(null, 'PROSES SEBAGIAN') ?>" class="po-pill <?= $cur_status_proses == 'PROSES SEBAGIAN' ? 'active-amber' : '' ?>">
                            <i class="fas fa-spinner"></i> Sebagian <span class="po-pill-cnt"><?= $stats->total_sebagian ?? 0 ?></span>
                        </a>
                        <a href="<?= $makeUrl(null, 'SUDAH DI PROSES') ?>" class="po-pill <?= $cur_status_proses == 'SUDAH DI PROSES' ? 'active-green' : '' ?>">
                            <i class="fas fa-check-circle"></i> Sudah Diproses <span class="po-pill-cnt"><?= $stats->total_sudah ?? 0 ?></span>
                        </a>
                        <a href="<?= $makeUrl(null, 'HOLD PENDING') ?>" class="po-pill <?= $cur_status_proses == 'HOLD PENDING' ? 'active' : '' ?>">
                            <i class="fas fa-pause"></i> Hold Pending <span class="po-pill-cnt"><?= $stats->total_hold_pending ?? 0 ?></span>
                        </a>
                        <a href="<?= $makeUrl(null, 'MENUNGGU PEMBAYARAN') ?>" class="po-pill <?= $cur_status_proses == 'MENUNGGU PEMBAYARAN' ? 'active-amber' : '' ?>">
                            <i class="fas fa-money-bill-wave"></i> Tunggu Bayar <span class="po-pill-cnt"><?= $stats->total_menunggu_bayar ?? 0 ?></span>
                        </a>
                        <a href="<?= $makeUrl(null, 'HOLD / INDENT') ?>" class="po-pill <?= $cur_status_proses == 'HOLD / INDENT' ? 'active-purple' : '' ?>">
                            <i class="fas fa-pause-circle"></i> Hold/Indent <span class="po-pill-cnt"><?= $stats->total_hold ?? 0 ?></span>
                        </a>
                        <a href="<?= $makeUrl(null, 'DIBATALKAN') ?>" class="po-pill <?= $cur_status_proses == 'DIBATALKAN' ? 'active-red' : '' ?>">
                            <i class="fas fa-ban"></i> Dibatalkan <span class="po-pill-cnt"><?= $stats->total_dibatalkan ?? 0 ?></span>
                        </a>
                    </div>
                </div>

                <!-- Pengiriman / Release -->
                <div class="po-filter-row">
                    <span class="po-filter-row-label"><i class="fas fa-shipping-fast text-success"></i> Release</span>
                    <div class="po-filter-pills">
                        <a href="<?= $makeUrl(null, null, null, null, null, '') ?>" class="po-pill <?= empty($cur_release_wh) ? 'active' : '' ?>">
                            Semua
                        </a>
                        <a href="<?= $makeUrl(null, null, null, null, null, 'belum_release') ?>" class="po-pill <?= $cur_release_wh == 'belum_release' ? 'active' : '' ?>">
                            <i class="fas fa-clock"></i> Belum Release
                        </a>
                        <a href="<?= $makeUrl(null, null, null, null, null, 'released') ?>" class="po-pill <?= $cur_release_wh == 'released' ? 'active-purple' : '' ?>">
                            <i class="fas fa-paper-plane"></i> Released ke WH <span class="po-pill-cnt"><?= (int)($stats->total_wh_released ?? 0) ?></span>
                        </a>
                        <a href="<?= $makeUrl(null, null, null, null, null, 'diproses_gudang') ?>" class="po-pill <?= $cur_release_wh == 'diproses_gudang' ? 'active-amber' : '' ?>">
                            <i class="fas fa-box-open"></i> Diproses Gudang <span class="po-pill-cnt"><?= (int)($stats->total_wh_diproses ?? 0) ?></span>
                        </a>
                        <a href="<?= $makeUrl(null, null, null, null, null, 'dalam_pengiriman') ?>" class="po-pill <?= $cur_release_wh == 'dalam_pengiriman' ? 'active' : '' ?>">
                            <i class="fas fa-truck"></i> Dalam Pengiriman <span class="po-pill-cnt"><?= (int)($stats->total_wh_kirim ?? 0) ?></span>
                        </a>
                        <a href="<?= $makeUrl(null, null, null, null, null, 'terkirim') ?>" class="po-pill <?= $cur_release_wh == 'terkirim' ? 'active-green' : '' ?>">
                            <i class="fas fa-check-double"></i> Terkirim <span class="po-pill-cnt"><?= (int)($stats->total_wh_terkirim ?? 0) ?></span>
                        </a>
                        <a href="<?= $makeUrl(null, null, null, null, null, 'ticketing') ?>" class="po-pill <?= $cur_release_wh == 'ticketing' ? 'active-amber' : '' ?>">
                            <i class="fas fa-ticket-alt"></i> Ticketing <span class="po-pill-cnt"><?= (int)($stats->total_rel_ticketing ?? 0) ?></span>
                        </a>
                        <a href="<?= $makeUrl(null, null, null, null, null, 'instalasi') ?>" class="po-pill <?= $cur_release_wh == 'instalasi' ? 'active-purple' : '' ?>">
                            <i class="fas fa-tools"></i> Instalasi <span class="po-pill-cnt"><?= (int)($stats->total_rel_instalasi ?? 0) ?></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Data Table Card -->
    <div class="po-card">
        <div class="po-card-head">
            <h6 class="po-card-title">
                <i class="fas fa-table text-primary"></i> Daftar Dokumen PO
                <span class="po-badge po-b-slate ml-1"><?= number_format($poCount) ?> data</span>
            </h6>
            <span class="text-muted" style="font-size: 11.5px;">
                Klik nomor PO untuk melihat detail, kroscek, atau approval.
            </span>
        </div>

        <div class="po-table-wrap">
            <div class="table-responsive">
                <table class="po-table" id="table-po-masuk">
                    <thead>
                        <tr>
                            <th width="3%" class="text-center">#</th>
                            <th width="16%">No PO &amp; Tanggal</th>
                            <th width="18%">Customer / Instansi</th>
                            <th width="13%" id="th-marketing">Marketing</th>
                            <th width="14%" class="text-right">Nominal &amp; Bayar</th>
                            <th width="17%">Status &amp; Proses</th>
                            <th width="13%">Pengiriman &amp; Approval</th>
                            <th width="6%" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($po_list)): ?>
                            <?php $no = 1; foreach ($po_list as $row): ?>
                                <?php
                                    $id_enc = encrypt($row->id_po);
                                    $nama_cust = !empty($row->nama_customer) ? $row->nama_customer : ($row->master_nama_customer ?: ($row->master_pelanggan_nama ?? '-'));
                                    $nominal_show = ($row->nominal_total_akhir > 0) ? $row->nominal_total_akhir : $row->nominal_po;
                                    $hide_nominal_row = Md_po_system::shouldHidePoNominalForUser(
                                        $row,
                                        sessPenggunaId(),
                                        isTeamMarketing(),
                                        (isAdmin() || isCRO() || isEksekutif())
                                    );
                                    $rowFinSt  = strtolower(trim((string)($row->finance_bayar_status ?? '')));
                                    $rowPayOk  = Md_po_system::isPaymentProofApproved($row);
                                    $rowPayJns = Md_po_system::getPaymentApprovalJenis($row);
                                    $rowPayLbl = Md_po_system::getPaymentApprovalLabel($row);
                                    $rowPayNom = !empty($row->finance_bayar_nominal) ? (float)$row->finance_bayar_nominal : 0.0;
                                    $rowPayBy  = !empty($row->nama_finance_bayar) ? (' oleh ' . $row->nama_finance_bayar) : '';
                                    $rowPayDt  = !empty($row->finance_bayar_date) ? (' (' . date('d/m/y H:i', strtotime($row->finance_bayar_date)) . ')') : '';
                                ?>
                                <tr>
                                    <td class="text-center text-muted" style="font-size: 12px; font-weight: 600;"><?= $no++ ?></td>
                                    <td>
                                        <a href="<?= base_url('po_system/detail/' . $id_enc) ?>" class="po-no-link">
                                            <?= htmlspecialchars($row->no_po) ?>
                                        </a>
                                        <div class="po-meta-row">
                                            <span><i class="far fa-calendar-alt mr-1"></i><?= !empty($row->tanggal_po) ? date('d/m/Y', strtotime($row->tanggal_po)) : '-' ?></span>
                                            <?php if (!empty($row->tanggal_terima)): ?>
                                                <span>&middot; Recv <?= date('d/m/y', strtotime($row->tanggal_terima)) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="po-meta-row">
                                            <?php if (!empty($row->kode_masuk)): ?>
                                                <span class="po-code-chip"><i class="fas fa-barcode"></i><?= htmlspecialchars($row->kode_masuk) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($row->is_proses_visilab)): ?>
                                                <?php
                                                    $vjMap = ['jasa' => 'Jasa', 'barang' => 'Barang', 'tld' => 'TLD', 'tld_soca' => 'TLD Soca'];
                                                    $vjTxt = isset($vjMap[$row->visilab_jenis ?? '']) ? (' · ' . $vjMap[$row->visilab_jenis]) : '';
                                                ?>
                                                <span class="po-tag-xs po-b-purple mt-0" title="Alur PO Visilab: Admin Visilab → Pak Azhari → Bu Mega">
                                                    <i class="fas fa-flask"></i>Visilab<?= htmlspecialchars($vjTxt) ?>
                                                </span>
                                            <?php elseif (!empty($row->is_visilab)): ?>
                                                <span class="po-tag-xs po-b-purple mt-0"><i class="fas fa-flask"></i>Visilab</span>
                                            <?php endif; ?>
                                            <?php if ($rowFinSt === 'menunggu_approval'): ?>
                                                <span class="po-tag-xs po-b-amber mt-0" title="Bukti bayar menunggu approval Lunas/DP Team Accounting">
                                                    <i class="fas fa-hourglass-half"></i>Cek Accounting
                                                </span>
                                            <?php elseif ($rowFinSt === 'ditolak'): ?>
                                                <span class="po-tag-xs po-b-red mt-0" title="Pembayaran ditolak<?= htmlspecialchars($rowPayBy . $rowPayDt) ?>">
                                                    <i class="fas fa-times-circle"></i>Bayar Ditolak
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="font-weight-bold text-dark" style="font-size: 13.2px; line-height: 1.35;"><?= htmlspecialchars($nama_cust) ?></div>
                                        <?php $alamatShow = $row->master_alamat ?: $row->master_pelanggan_alamat; ?>
                                        <?php if (!empty($alamatShow)): ?>
                                            <small class="text-muted d-block text-truncate mt-1" style="max-width: 240px; font-size: 11.5px;" title="<?= htmlspecialchars($alamatShow) ?>">
                                                <i class="fas fa-map-marker-alt mr-1" style="opacity: 0.55;"></i><?= htmlspecialchars($alamatShow) ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($row->nama_sales)): ?>
                                            <div class="font-weight-bold text-dark" style="line-height: 1.35;"><?= htmlspecialchars($row->nama_sales) ?></div>
                                            <?php $jabatanShow = !empty($row->jabatan_pembuat) ? $row->jabatan_pembuat : (!empty($row->jabatan) ? $row->jabatan : ''); ?>
                                            <?php if (!empty($jabatanShow)): ?>
                                                <small class="text-muted d-block" style="font-size: 11.2px;"><?= htmlspecialchars($jabatanShow) ?></small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                        <?php if (!empty($row->nama_afiliator)): ?>
                                            <div>
                                                <span class="po-tag-xs po-b-blue">
                                                    <i class="fas fa-handshake"></i>Afiliasi: <?= htmlspecialchars($row->nama_afiliator) ?><?= !empty($row->kode_afiliator) ? ' (' . htmlspecialchars($row->kode_afiliator) . ')' : '' ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right" data-order="<?= $hide_nominal_row ? 0 : (float)$nominal_show ?>">
                                        <div class="font-weight-bold text-dark" style="font-size: 13.5px; white-space: nowrap;">
                                            <?= $hide_nominal_row ? 'Rp xxxx' : ('Rp ' . number_format($nominal_show, 0, ',', '.')) ?>
                                        </div>
                                        <small class="text-muted d-block" style="font-size: 11.2px;">
                                            <?= htmlspecialchars($row->sistem_pembayaran ?: 'Cash') ?> &middot; <?= htmlspecialchars($row->sistem_perpajakan ?: 'PPN') ?>
                                        </small>
                                        <?php if ($rowPayOk): ?>
                                            <?php
                                                $payBadgeCls = ($rowPayJns === 'dp') ? 'po-b-blue' : 'po-b-green';
                                                $payNomShort = ($rowPayJns === 'dp' && $rowPayNom > 0) ? ($hide_nominal_row ? ' Rp xxxx' : (' Rp ' . number_format($rowPayNom, 0, ',', '.'))) : '';
                                                $payTitleTxt = 'Approved ' . $rowPayLbl . ($rowPayNom > 0 ? ($hide_nominal_row ? ' (Rp xxxx)' : (' (Rp ' . number_format($rowPayNom, 0, ',', '.') . ')')) : '') . $rowPayBy . $rowPayDt;
                                            ?>
                                            <div>
                                                <span class="po-tag-xs <?= $payBadgeCls ?>" title="<?= htmlspecialchars($payTitleTxt) ?>">
                                                    <i class="fas fa-check-double"></i><?= htmlspecialchars($rowPayLbl . $payNomShort) ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (stripos((string)($row->dokumen_dilampirkan ?? ''), 'Syarat Pembayaran') !== false): ?>
                                            <div>
                                                <span class="po-tag-xs po-b-amber">
                                                    <i class="fas fa-file-invoice-dollar"></i>Faktur Syarat Bayar
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="po-cell-stack">
                                            <div class="po-status-line">
                                                <span class="po-micro-lbl">Kroscek</span>
                                                <?php if ($row->status == 'menunggu_kroscek'): ?>
                                                    <span class="po-badge po-b-amber"><i class="fas fa-clock"></i> Menunggu</span>
                                                <?php elseif ($row->status == 'sesuai'): ?>
                                                    <span class="po-badge po-b-green"><i class="fas fa-check-circle"></i> Sesuai</span>
                                                <?php elseif ($row->status == 'revisi'): ?>
                                                    <span class="po-badge po-b-red"><i class="fas fa-undo"></i> Revisi</span>
                                                <?php elseif ($row->status == 'ditolak'): ?>
                                                    <span class="po-badge po-b-slate"><i class="fas fa-times-circle"></i> Ditolak</span>
                                                <?php endif; ?>
                                                <?php if (!empty($row->nama_kroscek)): ?>
                                                    <small class="text-muted" style="font-size: 10.5px;">(<?= htmlspecialchars($row->nama_kroscek) ?>)</small>
                                                <?php endif; ?>
                                            </div>
                                            <div class="po-status-line">
                                                <span class="po-micro-lbl">Proses</span>
                                                <?php
                                                    $sp = $row->status_proses ?? 'BELUM DI PROSES';
                                                    $isRowCancelled = Md_po_system::isPoCancelled($row);
                                                    if ($isRowCancelled) {
                                                        echo '<span class="po-badge po-badge-chip po-b-red" title="PO dibatalkan karena DP/pembayaran belum diterima"><i class="fas fa-ban"></i>Dibatalkan</span>';
                                                    } elseif ($sp == 'MENUNGGU PEMBAYARAN') {
                                                        echo '<span class="po-badge po-badge-chip po-b-amber" title="PO dapat di Proses setelah pembayaran"><i class="fas fa-money-bill-wave"></i>Tunggu Bayar</span>';
                                                    } elseif ($sp == 'HOLD PENDING' || ($row->cro_status ?? '') === 'hold_pending') {
                                                        echo '<span class="po-badge po-badge-chip po-b-cyan" title="Dokumen belum lengkap — Timer CRO dijeda"><i class="fas fa-pause-circle"></i>Hold Pending</span>';
                                                    } elseif ($sp == 'SUDAH DI PROSES') {
                                                        $labelSudah = Md_po_system::isPaymentProofApproved($row) ? 'PO Diproses Penuh' : 'PO Bisa Diproses';
                                                        echo '<span class="po-badge po-badge-chip po-b-green"><i class="fas fa-check-circle"></i>' . $labelSudah . '</span>';
                                                    } elseif ($sp == 'PROSES SEBAGIAN') {
                                                        echo '<span class="po-badge po-badge-chip po-b-sky"><i class="fas fa-spinner"></i>Sebagian</span>';
                                                    } elseif ($sp == 'HOLD / INDENT') {
                                                        echo '<span class="po-badge po-badge-chip po-b-purple"><i class="fas fa-pause-circle"></i>Hold/Indent</span>';
                                                    } elseif ($sp == 'DITOLAK') {
                                                        echo '<span class="po-badge po-badge-chip po-b-red"><i class="fas fa-ban"></i>Ditolak</span>';
                                                    } else {
                                                        echo '<span class="po-badge po-badge-chip po-b-slate"><i class="fas fa-hourglass-start"></i>Belum Diproses</span>';
                                                    }
                                                ?>
                                            </div>
                                            <?php
                                                $latestNote = ($isRowCancelled && !empty($row->batal_alasan))
                                                    ? ('Batal (DP Belum Diterima): ' . $row->batal_alasan)
                                                    : ($row->gm_catatan ?: ($row->pajak_catatan ?: ($row->acc_catatan ?: ($row->cro_catatan ?: (!empty($row->keterangan) ? $row->keterangan : ($row->catatan ?? ''))))));
                                                if (!empty($latestNote)):
                                                    $noteBg = '#eff6ff'; $noteColor = '#1e40af'; $noteBorder = '#bfdbfe';
                                                    if ($isRowCancelled || in_array(($row->status ?? ''), ['revisi', 'ditolak']) || ($row->status_proses ?? '') === 'DITOLAK') {
                                                        $noteBg = '#fef2f2'; $noteColor = '#b91c1c'; $noteBorder = '#fecaca';
                                                    } elseif (($row->status_proses ?? '') === 'MENUNGGU PEMBAYARAN') {
                                                        $noteBg = '#fffbeb'; $noteColor = '#92400e'; $noteBorder = '#fde68a';
                                                    } elseif (($row->status_proses ?? '') === 'HOLD PENDING' || ($row->cro_status ?? '') === 'hold_pending') {
                                                        $noteBg = '#ecfeff'; $noteColor = '#155e75'; $noteBorder = '#a5f3fc';
                                                    } elseif (($row->status_proses ?? '') === 'SUDAH DI PROSES' || ($row->gm_status ?? '') === 'disetujui') {
                                                        $noteBg = '#f0fdf4'; $noteColor = '#15803d'; $noteBorder = '#bbf7d0';
                                                    } elseif (($row->status_proses ?? '') === 'HOLD / INDENT' || ($row->cro_status ?? '') === 'hold_indent') {
                                                        $noteBg = '#fff7ed'; $noteColor = '#c2410c'; $noteBorder = '#fed7aa';
                                                    } elseif (($row->status_proses ?? '') === 'PROSES SEBAGIAN') {
                                                        $noteBg = '#fefce8'; $noteColor = '#a16207'; $noteBorder = '#fef08a';
                                                    }
                                            ?>
                                                <div class="po-note-box" style="background: <?= $noteBg ?>; color: <?= $noteColor ?>; border: 1px solid <?= $noteBorder ?>;" title="<?= htmlspecialchars($latestNote) ?>">
                                                    <i class="fas fa-comment-dots mr-1"></i><?= htmlspecialchars(mb_strimwidth($latestNote, 0, 56, '...')) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="po-cell-stack">
                                            <div>
                                                <?php
                                                    $relMetaRow = Md_po_system::getReleaseMeta($row);
                                                    $relSt      = $relMetaRow['status'];
                                                    $relTgtRow  = $relMetaRow['target'];
                                                    if (in_array($relTgtRow, ['ticketing', 'instalasi'], true) && $relMetaRow['is_released']) {
                                                        echo '<span class="po-badge po-badge-chip ' . htmlspecialchars($relMetaRow['badge_class']) . '"><i class="' . htmlspecialchars($relMetaRow['icon']) . '"></i>' . htmlspecialchars($relMetaRow['short_label']) . '</span>';
                                                        $refBadgeTxt = trim((string)(!empty($row->release_tiket_kode) ? ('Tiket: ' . $row->release_tiket_kode) : (!empty($row->release_jadwal_kode) ? ('Jadwal: ' . $row->release_jadwal_kode) : '')));
                                                        if ($refBadgeTxt !== '') {
                                                            echo '<div class="text-primary mt-1 font-weight-bold text-truncate" style="font-size:10.5px;max-width:160px;" title="' . htmlspecialchars($refBadgeTxt) . '">' . htmlspecialchars($refBadgeTxt) . '</div>';
                                                        } elseif (!empty($row->release_wh_date)) {
                                                            echo '<div class="text-muted mt-1" style="font-size:10.5px;">' . date('d/m/y H:i', strtotime($row->release_wh_date)) . '</div>';
                                                        }
                                                    } elseif ($relSt === 'released') {
                                                        echo '<span class="po-badge po-badge-chip po-b-indigo"><i class="fas fa-paper-plane"></i>Released ke WH</span>';
                                                        if (!empty($row->release_wh_date)) {
                                                            echo '<div class="text-muted mt-1" style="font-size:10.5px;">' . date('d/m/y H:i', strtotime($row->release_wh_date)) . '</div>';
                                                        }
                                                    } elseif ($relSt === 'diproses_gudang') {
                                                        echo '<span class="po-badge po-badge-chip po-b-amber"><i class="fas fa-box-open"></i>Diproses Gudang</span>';
                                                        if (!empty($row->wh_updated_at)) {
                                                            echo '<div class="text-muted mt-1" style="font-size:10.5px;">' . date('d/m/y H:i', strtotime($row->wh_updated_at)) . '</div>';
                                                        }
                                                    } elseif ($relSt === 'dalam_pengiriman') {
                                                        echo '<span class="po-badge po-badge-chip po-b-sky"><i class="fas fa-truck"></i>Pengiriman</span>';
                                                        if (!empty($row->wh_ekspedisi) || !empty($row->wh_no_resi)) {
                                                            $shipSnippet = trim(($row->wh_ekspedisi ?? '') . (!empty($row->wh_no_resi) ? ' · ' . $row->wh_no_resi : ''), ' ·');
                                                            echo '<div class="text-primary mt-1 font-weight-bold text-truncate" style="font-size:10.5px;max-width:150px;" title="' . htmlspecialchars($shipSnippet) . '">' . htmlspecialchars($shipSnippet) . '</div>';
                                                        }
                                                    } elseif ($relSt === 'terkirim') {
                                                        echo '<span class="po-badge po-badge-chip po-b-green"><i class="fas fa-check-double"></i>Terkirim</span>';
                                                        if (!empty($row->wh_penerima_nama) || !empty($row->wh_terkirim_date)) {
                                                            $rcvSnippet = !empty($row->wh_penerima_nama) ? $row->wh_penerima_nama : date('d/m/y', strtotime($row->wh_terkirim_date));
                                                            echo '<div class="text-success mt-1 text-truncate" style="font-size:10.5px;max-width:150px;" title="' . htmlspecialchars($rcvSnippet) . '">' . htmlspecialchars($rcvSnippet) . '</div>';
                                                        }
                                                    } else {
                                                        echo '<span class="po-badge po-badge-chip po-b-slate"><i class="fas fa-clock"></i>Belum Release</span>';
                                                        if (!empty($can_cro) && ($row->cro_status ?? '') === 'sesuai' && ($row->status ?? '') !== 'ditolak' && !$isRowCancelled) {
                                                            echo '<div class="mt-1"><a href="' . base_url('po_system/detail/' . $id_enc) . '" class="po-tag-xs po-b-blue" style="text-decoration:none;"><i class="fas fa-paper-plane"></i>Siap Release</a></div>';
                                                        }
                                                    }
                                                ?>
                                            </div>
                                            <?php
                                                $croSt  = $row->cro_status ?? '';
                                                $accSt  = $row->acc_status ?? '';
                                                $pjkSt  = $row->pajak_status ?? '';
                                                $gmSt   = $row->gm_status ?? '';
                                                $isVisR = !empty($row->is_proses_visilab);
                                            ?>
                                            <div class="po-status-line" title="<?= $isVisR ? 'Alur Visilab: CRO, Admin Visilab, Pajak (Pak Azhari), Manager Visilab (Bu Mega)' : 'Status 4 Tahap Approval: CRO, ACC, Pajak, GM' ?>">
                                                <div class="po-steps">
                                                    <span class="po-step-dot <?= ($croSt === 'sesuai') ? 'po-step-done' : (!empty($croSt) ? 'po-step-reject' : 'po-step-pending') ?>" title="CRO: <?= htmlspecialchars($croSt ?: 'Menunggu') ?>">C</span>
                                                    <span class="po-step-dot <?= ($accSt === 'sesuai') ? 'po-step-done' : (!empty($accSt) ? 'po-step-reject' : 'po-step-pending') ?>" title="<?= $isVisR ? 'Admin Visilab' : 'ACC' ?>: <?= htmlspecialchars($accSt ?: 'Menunggu') ?>"><?= $isVisR ? 'AV' : 'A' ?></span>
                                                    <span class="po-step-dot <?= ($pjkSt === 'sesuai') ? 'po-step-done' : (!empty($pjkSt) ? 'po-step-reject' : 'po-step-pending') ?>" title="Pajak (Pak Azhari): <?= htmlspecialchars($pjkSt ?: 'Menunggu') ?>">P</span>
                                                    <span class="po-step-dot <?= in_array($gmSt, ['disetujui', 'sesuai']) ? 'po-step-done' : (!empty($gmSt) ? 'po-step-reject' : 'po-step-pending') ?>" title="<?= $isVisR ? 'Manager Visilab (Bu Mega)' : 'GM' ?>: <?= htmlspecialchars($gmSt ?: 'Menunggu') ?>"><?= $isVisR ? 'MV' : 'G' ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="po-actions">
                                            <a href="<?= base_url('po_system/detail/' . $id_enc) ?>" class="po-act-btn po-act-detail" title="Detail &amp; Kroscek">
                                                <i class="fas fa-search"></i>
                                            </a>
                                            <?php $is_gm_locked_row = in_array(strtolower(trim($row->gm_status ?? '')), ['disetujui', 'sesuai'], true); ?>
                                            <?php if (!$is_gm_locked_row && (in_array($row->status, ['revisi', 'menunggu_kroscek']) || isAdmin())): ?>
                                                <a href="<?= base_url('po_system/edit/' . $id_enc) ?>" class="po-act-btn po-act-edit" title="Edit / Revisi PO">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if (isAdmin()): ?>
                                                <a href="<?= base_url('po_system/hapus/' . $id_enc) ?>" class="po-act-btn po-act-del" title="Hapus PO" onclick="return confirm('Apakah Anda yakin ingin menghapus data PO No: <?= htmlspecialchars($row->no_po, ENT_QUOTES) ?>?')">
                                                    <i class="fas fa-trash-alt"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <div class="py-4">
                                        <i class="fas fa-folder-open fa-3x text-secondary mb-3" style="opacity: 0.35;"></i>
                                        <h6 class="text-dark font-weight-bold mb-1">Belum Ada Data PO Masuk</h6>
                                        <p class="small text-muted mb-3">Dokumen PO yang diinput akan muncul di sini untuk dikroscek oleh tim CRO.</p>
                                        <a href="<?= base_url('po_system/tambah' . (!empty($from_nav) ? '?from=' . urlencode($from_nav) : '')) ?>" class="btn btn-sm btn-primary font-weight-bold px-3" style="border-radius: 8px;">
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

<?php
    $pwKhusus     = !empty($can_view_khusus_doc_password) ? ($doc_password_settings['khusus'] ?? null) : null;
    $pwUmum       = $doc_password_settings['umum'] ?? null;
    $canManagePw  = !empty($can_manage_doc_password);
    $canViewKhusus = !empty($can_view_khusus_doc_password);
?>
<!-- Modal Lihat & Pengaturan Password Dokumen Invoice & PI -->
<div class="modal fade po-modal" id="modalPasswordDokumen" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <?php if ($canManagePw): ?>
            <form action="<?= base_url('po_system/simpan_password_dokumen') ?>" method="post">
            <?php endif; ?>
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-key mr-2 text-primary"></i><?= $canManagePw ? 'Pengaturan Password Dokumen Invoice &amp; PI' : 'Password Dokumen Invoice &amp; PI' ?>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <?php if ($canManagePw): ?>
                            Klik ikon mata (<i class="fas fa-eye"></i>) untuk melihat password aktif, atau langsung ketik password baru lalu klik <b>Simpan Password</b>.
                        <?php else: ?>
                            Klik ikon mata (<i class="fas fa-eye"></i>) untuk melihat password aktif dokumen Invoice &amp; Proforma Invoice (PI). Mode ini hanya untuk melihat (tidak dapat mengubah password).
                        <?php endif; ?>
                    </div>

                    <?php if ($canViewKhusus): ?>
                    <?php $valKhusus = (string)($pwKhusus->password_plain ?? ''); ?>
                    <div class="form-group p-3 rounded border bg-light mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="font-weight-bold mb-0">1. Password Khusus (Bob Ariyos / Yolanda / CRO)</label>
                            <?php if (!empty($pwKhusus->password_hash)): ?>
                                <span class="badge badge-success">Sudah diatur</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Belum diatur</span>
                            <?php endif; ?>
                        </div>
                        <div class="input-group">
                            <input
                                type="password"
                                id="inputPassKhusus"
                                <?= $canManagePw ? 'name="password_khusus" minlength="4"' : 'readonly' ?>
                                class="form-control <?= $canManagePw ? '' : 'bg-white' ?> font-weight-bold"
                                autocomplete="new-password"
                                value="<?= htmlspecialchars($valKhusus) ?>"
                                placeholder="<?= $canManagePw ? 'Masukkan password khusus (min. 4 karakter)...' : 'Belum diatur' ?>">
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-secondary btn-toggle-doc-pass" data-target="#inputPassKhusus" title="Lihat / Sembunyikan Password">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-copy-doc-pass" data-target="#inputPassKhusus" title="Salin Password">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </div>
                        <?php if (!empty($pwKhusus->updated_at)): ?>
                            <small class="text-muted d-block mt-1">Terakhir diubah oleh <?= htmlspecialchars($pwKhusus->updated_by_nama ?: '-') ?> (<?= date('d/m/Y H:i', strtotime($pwKhusus->updated_at)) ?>)</small>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php $valUmum = (string)($pwUmum->password_plain ?? ''); ?>
                    <div class="form-group p-3 rounded border bg-light mb-0">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="font-weight-bold mb-0"><?= $canViewKhusus ? '2. Password Umum (Selain Marketing Khusus)' : 'Password Dokumen Invoice &amp; PI (Marketing)' ?></label>
                            <?php if (!empty($pwUmum->password_hash)): ?>
                                <span class="badge badge-success">Sudah diatur</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Belum diatur</span>
                            <?php endif; ?>
                        </div>
                        <div class="input-group">
                            <input
                                type="password"
                                id="inputPassUmum"
                                <?= $canManagePw ? 'name="password_umum" minlength="4"' : 'readonly' ?>
                                class="form-control <?= $canManagePw ? '' : 'bg-white' ?> font-weight-bold"
                                autocomplete="new-password"
                                value="<?= htmlspecialchars($valUmum) ?>"
                                placeholder="<?= $canManagePw ? 'Masukkan password umum (min. 4 karakter)...' : 'Belum diatur' ?>">
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-secondary btn-toggle-doc-pass" data-target="#inputPassUmum" title="Lihat / Sembunyikan Password">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-copy-doc-pass" data-target="#inputPassUmum" title="Salin Password">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </div>
                        <?php if (!empty($pwUmum->updated_at)): ?>
                            <small class="text-muted d-block mt-1">Terakhir diubah oleh <?= htmlspecialchars($pwUmum->updated_by_nama ?: '-') ?> (<?= date('d/m/Y H:i', strtotime($pwUmum->updated_at)) ?>)</small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-dismiss="modal">Tutup</button>
                    <?php if ($canManagePw): ?>
                        <button type="submit" class="btn btn-primary font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Password</button>
                    <?php endif; ?>
                </div>
            <?php if ($canManagePw): ?>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Cetak Laporan Rekap PO -->
<div class="modal fade po-modal" id="modalCetakLaporan" tabindex="-1" role="dialog" aria-labelledby="modalCetakLaporanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold text-dark" id="modalCetakLaporanLabel" style="font-size: 1rem;">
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
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark small mb-1">Periode Tanggal PO</label>
                        <div class="input-group">
                            <input type="date" name="tgl_awal" class="form-control" value="<?= date('Y-m-01') ?>">
                            <div class="input-group-prepend input-group-append">
                                <span class="input-group-text bg-light small font-weight-bold">s/d</span>
                            </div>
                            <input type="date" name="tgl_akhir" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark small mb-1">Marketing / Sales</label>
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
                        <label class="font-weight-bold text-dark small mb-1">Status Proses PO</label>
                        <select name="status_proses" class="form-control">
                            <option value="">-- Semua Status Proses --</option>
                            <option value="BELUM DI PROSES">BELUM DI PROSES</option>
                            <option value="PROSES SEBAGIAN">PROSES SEBAGIAN</option>
                            <option value="SUDAH DI PROSES">SUDAH DI PROSES</option>
                            <option value="HOLD / INDENT">HOLD / INDENT</option>
                            <option value="HOLD PENDING">HOLD PENDING</option>
                            <option value="MENUNGGU PEMBAYARAN">MENUNGGU PEMBAYARAN</option>
                            <option value="DIBATALKAN">DIBATALKAN</option>
                            <option value="DITOLAK">DITOLAK</option>
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark small mb-1">Status Kroscek</label>
                        <select name="status" class="form-control">
                            <option value="">-- Semua Status Kroscek --</option>
                            <option value="menunggu_kroscek">Menunggu Kroscek</option>
                            <option value="sesuai">Sesuai / Lolos</option>
                            <option value="revisi">Perlu Revisi</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border font-weight-semibold" data-dismiss="modal" style="border-radius: 8px;">Batal</button>
                    <button type="submit" class="btn btn-primary font-weight-bold" style="border-radius: 8px;">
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
                    "searchPlaceholder": "No PO, customer, marketing...",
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
                    { "targets": [0, 6, 7], "orderable": false } // Nonaktifkan sorting pada kolom #, Pengiriman & Approval, dan Aksi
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

        // Toggle lihat / sembunyikan password di modal Pengaturan Password Dokumen
        $(document).on('click', '.btn-toggle-doc-pass', function() {
            var $input = $($(this).data('target'));
            var $icon  = $(this).find('i');
            if ($input.attr('type') === 'password') {
                $input.attr('type', 'text');
                $icon.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                $input.attr('type', 'password');
                $icon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });

        // Salin password aktif ke clipboard
        $(document).on('click', '.btn-copy-doc-pass', function() {
            var $btn = $(this);
            var val  = $($(this).data('target')).val() || '';
            if (!val) return;
            var done = function() {
                var $icon = $btn.find('i');
                $icon.removeClass('fa-copy').addClass('fa-check text-success');
                setTimeout(function() { $icon.removeClass('fa-check text-success').addClass('fa-copy'); }, 1500);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(val).then(done);
            } else {
                var $tmp = $('<input>').val(val).appendTo('body').select();
                document.execCommand('copy');
                $tmp.remove();
                done();
            }
        });
    });
</script>
