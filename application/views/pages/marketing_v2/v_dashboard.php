<?php
defined('BASEPATH') or exit('No direct script access allowed');

$f        = $crm['filters'];
$kpi      = $crm['kpi_cards'];
$sf       = $crm['sales_funnel'];
$mov      = $crm['funnel_movement'];
$trend    = $crm['weekly_trend'];
$buckets  = $crm['pipeline_buckets'];
$counts   = $crm['pipeline_counts'];
$custList = $crm['customer_list'];
$selCust  = $crm['selected_customer'];
$notif    = $crm['notifications'];
$probCfg  = $crm['prob_master'];
$ovDays   = (int)$crm['overdue_threshold'];

$namaBulanId = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$hariId = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$tglHariIniId = $hariId[(int)date('w')] . ', ' . date('j') . ' ' . $namaBulanId[(int)date('n')] . ' ' . date('Y');

$buildUrl = function (array $overrides = []) use ($f) {
    $params = array_merge([
        'tahun'        => $f['tahun'],
        'bulan'        => $f['bulan'],
        'period_mode'  => $f['period_mode'],
        'marketing_id' => $f['marketing_id'],
        'provinsi'     => $f['provinsi'],
        'q'            => $f['search'],
    ], $overrides);
    $params = array_filter($params, function ($v) { return $v !== null && $v !== ''; });
    return base_url('marketing_dashboard' . (!empty($params) ? ('?' . http_build_query($params)) : ''));
};

$fmtRp = function ($val) {
    return 'Rp ' . number_format((float)$val, 0, ',', '.');
};
$fmtTgl = function ($dateStr) use ($namaBulanId) {
    if (!$dateStr || !preg_match('/^\d{4}-\d{2}-\d{2}/', (string)$dateStr)) {
        return '-';
    }
    $ts = strtotime(substr((string)$dateStr, 0, 10));
    if (!$ts) return '-';
    return date('j', $ts) . ' ' . substr($namaBulanId[(int)date('n', $ts)], 0, 3) . ' ' . date('Y', $ts);
};
$statusPillClass = function ($st) {
    $s = strtoupper((string)$st);
    if ($s === 'HOT') return 'crm-pill-hot';
    if ($s === 'WARM') return 'crm-pill-warm';
    if ($s === 'COOL') return 'crm-pill-cool';
    if ($s === 'CLOSED-WON') return 'crm-pill-won';
    if ($s === 'CLOSED-LOST') return 'crm-pill-lost';
    return 'crm-pill-hold';
};
?>

<style>
.crm-dash {
    font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    color: #0f172a;
    padding-bottom: 28px;
    max-width: 100%;
    min-width: 0;
    overflow-x: hidden;
}

/* Top Control Bar */
.crm-topbar {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 10px 14px;
    margin-bottom: 12px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}
.crm-clock-box {
    display: flex;
    align-items: center;
    gap: 8px;
    padding-right: 12px;
    border-right: 1px solid #e2e8f0;
}
.crm-clock-icon {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #eff6ff;
    color: #2563eb;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
}
.crm-clock-time {
    font-size: 13px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}
.crm-clock-date {
    font-size: 11px;
    color: #64748b;
    line-height: 1.2;
}
.crm-period-pills {
    display: inline-flex;
    background: #f1f5f9;
    padding: 3px;
    border-radius: 9px;
    gap: 2px;
}
.crm-period-pills a {
    padding: 5px 12px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    text-decoration: none !important;
    transition: all 0.14s ease;
}
.crm-period-pills a:hover { color: #0f172a; }
.crm-period-pills a.active {
    background: #2563eb;
    color: #ffffff;
    box-shadow: 0 2px 6px rgba(37, 99, 235, 0.32);
}
.crm-search-wrap {
    position: relative;
    min-width: 230px;
}
.crm-search-wrap input {
    padding-left: 32px;
    border-radius: 9px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    font-size: 12.5px;
    height: 34px;
}
.crm-search-wrap i {
    position: absolute;
    left: 11px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 12px;
}
.crm-bell-btn {
    position: relative;
    width: 34px;
    height: 34px;
    border-radius: 9px;
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #334155;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.crm-bell-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    border-radius: 999px;
    background: #ef4444;
    color: #fff;
    font-size: 10px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

/* Blue Hero Banner matching Mockup */
.crm-banner {
    background: linear-gradient(95deg, #0b2452 0%, #15428f 48%, #0c63b8 100%);
    border-radius: 14px;
    padding: 16px 22px;
    margin-bottom: 14px;
    color: #fff;
    box-shadow: 0 8px 24px rgba(11, 36, 82, 0.18);
    position: relative;
    overflow: hidden;
}
.crm-banner::after {
    content: '';
    position: absolute;
    right: -30px;
    top: -40px;
    width: 220px;
    height: 220px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(56, 189, 248, 0.25) 0%, rgba(56, 189, 248, 0) 70%);
    pointer-events: none;
}
.crm-banner-top {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.crm-banner-title {
    font-size: 1.25rem;
    font-weight: 800;
    margin: 0;
    color: #fff;
    display: flex;
    align-items: center;
    gap: 10px;
}
.crm-banner-sub {
    font-size: 12.5px;
    color: #cbd5e1;
    margin-top: 3px;
}
.crm-brand-right {
    text-align: right;
}
.crm-brand-name {
    font-size: 14px;
    font-weight: 800;
    color: #fff;
    letter-spacing: 0.2px;
}
.crm-brand-tag {
    font-size: 11.5px;
    font-style: italic;
    color: #bae6fd;
}
.crm-banner-nav {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px solid rgba(255, 255, 255, 0.14);
}
.crm-banner-nav a {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
    color: #e0f2fe;
    background: rgba(255, 255, 255, 0.09);
    border: 1px solid rgba(255, 255, 255, 0.14);
    text-decoration: none !important;
    transition: all 0.14s ease;
}
.crm-banner-nav a:hover { background: rgba(255, 255, 255, 0.2); color: #fff; }
.crm-banner-nav a.active { background: #fff; color: #0f2d5c; border-color: #fff; }

/* 8 KPI Cards Grid (4 x 2 on desktop, 2 x 4 on mobile) */
.crm-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 14px;
    max-width: 100%;
}
@media (max-width: 768px) {
    .crm-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
.crm-kpi-card {
    border-radius: 12px;
    padding: 12px 13px;
    border: 1px solid #e2e8f0;
    background: #fff;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
    display: flex;
    align-items: flex-start;
    gap: 10px;
    min-width: 0;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.crm-kpi-card > div { min-width: 0; flex: 1; }
.crm-kpi-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(15, 23, 42, 0.07); }
.crm-kpi-card.bg-soft-blue   { background: linear-gradient(180deg, #f0f7ff 0%, #ffffff 100%); border-color: #dbeafe; }
.crm-kpi-card.bg-soft-sky    { background: linear-gradient(180deg, #eff6ff 0%, #ffffff 100%); border-color: #bfdbfe; }
.crm-kpi-card.bg-soft-green  { background: linear-gradient(180deg, #f0fdf4 0%, #ffffff 100%); border-color: #bbf7d0; }
.crm-kpi-card.bg-soft-red    { background: linear-gradient(180deg, #fef2f2 0%, #ffffff 100%); border-color: #fecaca; }
.crm-kpi-card.bg-soft-amber  { background: linear-gradient(180deg, #fffbeb 0%, #ffffff 100%); border-color: #fde68a; }
.crm-kpi-card.bg-soft-cool   { background: linear-gradient(180deg, #eff6ff 0%, #ffffff 100%); border-color: #bae6fd; }
.crm-kpi-card.bg-soft-purple { background: linear-gradient(180deg, #faf5ff 0%, #ffffff 100%); border-color: #e9d5ff; }
.crm-kpi-card.bg-soft-lost   { background: linear-gradient(180deg, #fff1f2 0%, #ffffff 100%); border-color: #fecdd3; cursor: pointer; }
.crm-kpi-ic {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex-shrink: 0;
}
.crm-kpi-lbl { font-size: 11px; font-weight: 700; color: #475569; line-height: 1.25; }
.crm-kpi-val { font-size: 1.35rem; font-weight: 800; line-height: 1.15; margin-top: 3px; font-variant-numeric: tabular-nums; }
.crm-kpi-unit { font-size: 11px; font-weight: 600; color: #64748b; margin-left: 2px; }
.crm-kpi-delta { font-size: 10.5px; font-weight: 700; margin-top: 4px; color: #16a34a; }
.crm-kpi-delta.neg { color: #dc2626; }

/* Panels */
.crm-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 13px;
    padding: 15px 17px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    height: 100%;
    min-width: 0;
    max-width: 100%;
}
.crm-panel .table-responsive {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
.crm-panel-title {
    font-size: 14px;
    font-weight: 800;
    color: #0f172a;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

/* Funnel SVG & Metrics */
.crm-funnel-wrap {
    display: flex;
    align-items: center;
    gap: 16px;
}
.crm-funnel-svg-box {
    width: 54%;
    min-width: 165px;
}
.crm-funnel-stats {
    width: 48%;
    height: 162px;
    display: flex;
    flex-direction: column;
    justify-content: space-around;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 4px 12px;
}
.crm-fstat-lbl { font-size: 11px; color: #64748b; font-weight: 600; }
.crm-fstat-val { font-size: 14px; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums; }

/* Funnel Movement List */
.crm-mov-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 7px 4px;
    border-bottom: 1px dashed #edf2f7;
    font-size: 13px;
}
.crm-mov-row:last-child { border-bottom: none; }
.crm-mov-left { display: flex; align-items: center; gap: 10px; font-weight: 700; color: #1e293b; }
.crm-mov-ic {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
}
.crm-mov-cnt { font-size: 14px; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums; }

/* Filter Pills Strip for Pipeline Table */
.crm-filter-strip {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 10px;
}
.crm-tab-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}
.crm-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 9px;
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #334155;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.14s ease;
}
.crm-tab-btn:hover { background: #f8fafc; border-color: #cbd5e1; }
.crm-tab-btn.active {
    background: #1d4ed8;
    border-color: #1d4ed8;
    color: #fff;
    box-shadow: 0 3px 10px rgba(29, 78, 216, 0.25);
}
.crm-tab-btn.active i { color: #fff !important; }

/* Status Pills */
.crm-pill {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.3px;
    white-space: nowrap;
}
.crm-pill-hot  { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
.crm-pill-warm { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
.crm-pill-cool { background: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe; }
.crm-pill-won  { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
.crm-pill-lost { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
.crm-pill-hold { background: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe; }

.crm-stock-ok { font-size: 10px; font-weight: 700; color: #15803d; background: #dcfce7; padding: 1px 6px; border-radius: 6px; }
.crm-stock-no { font-size: 10px; font-weight: 700; color: #b91c1c; background: #fee2e2; padding: 1px 6px; border-radius: 6px; }

/* Table styling */
.crm-table thead th {
    background: #f8fafc;
    color: #475569;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    border-bottom: 2px solid #e2e8f0;
    padding: 9px 10px;
    white-space: nowrap;
}
.crm-table tbody td {
    padding: 9px 10px;
    vertical-align: middle;
    font-size: 12.5px;
    border-color: #eef2f6;
}
.crm-table tbody tr { cursor: pointer; }
.crm-table tbody tr:hover { background: #f8fbff; }

/* Bottom Customer Funnel History */
.crm-rs-list {
    max-height: 360px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 7px;
    margin-top: 10px;
}
.crm-rs-item {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 9px 11px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    cursor: pointer;
    background: #fff;
    transition: all 0.14s ease;
}
.crm-rs-item:hover { border-color: #93c5fd; background: #f8fbff; }
.crm-rs-item.active {
    border-color: #3b82f6;
    background: #eff6ff;
    box-shadow: 0 2px 8px rgba(59, 130, 246, 0.14);
}
.crm-rs-name { font-size: 12.5px; font-weight: 700; color: #0f172a; line-height: 1.2; }
.crm-rs-meta { font-size: 11px; color: #64748b; margin-top: 2px; }

.crm-subtabs {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin: 12px 0;
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 10px;
}
.crm-subtab-btn {
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #475569;
    padding: 5px 11px;
    border-radius: 8px;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
}
.crm-subtab-btn.active {
    background: #1d4ed8;
    border-color: #1d4ed8;
    color: #fff;
}

/* Vertical Timeline */
.crm-timeline {
    position: relative;
    padding-left: 20px;
    max-height: 250px;
    overflow-y: auto;
}
.crm-timeline::before {
    content: '';
    position: absolute;
    left: 6px;
    top: 6px;
    bottom: 6px;
    width: 2px;
    background: #cbd5e1;
}
.crm-tl-item {
    position: relative;
    padding-bottom: 12px;
    display: flex;
    gap: 12px;
    font-size: 12.5px;
}
.crm-tl-dot {
    position: absolute;
    left: -18px;
    top: 5px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #2563eb;
    border: 2px solid #fff;
    box-shadow: 0 0 0 2px #93c5fd;
}
.crm-tl-dot.hot  { background: #ef4444; box-shadow: 0 0 0 2px #fca5a5; }
.crm-tl-dot.warm { background: #f59e0b; box-shadow: 0 0 0 2px #fcd34d; }
.crm-tl-date { min-width: 82px; font-weight: 700; color: #475569; font-size: 11.5px; }

/* Ringkasan Funnel RS Flow */
.crm-stage-flow {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 4px;
}
.crm-stage-box {
    flex: 1;
    border-radius: 10px;
    padding: 9px 6px;
    text-align: center;
}
.crm-stage-box.cool { background: #eff6ff; border: 1px solid #bfdbfe; color: #1d4ed8; }
.crm-stage-box.warm { background: #fffbeb; border: 1px solid #fde68a; color: #b45309; }
.crm-stage-box.hot  { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
.crm-stage-box .st-title { font-size: 11px; font-weight: 800; }
.crm-stage-box .st-cnt   { font-size: 11px; color: #475569; margin-top: 2px; font-weight: 600; }
</style>

<div class="crm-dash">
    <!-- TOP CONTROL BAR -->
    <div class="crm-topbar">
        <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
            <div class="crm-clock-box">
                <span class="crm-clock-icon"><i class="far fa-clock"></i></span>
                <div>
                    <div class="crm-clock-time" id="crmLiveClock"><?= date('H:i:s') ?></div>
                    <div class="crm-clock-date"><?= htmlspecialchars($tglHariIniId) ?></div>
                </div>
            </div>

            <form method="get" class="d-flex flex-wrap align-items-center mb-0" id="crmPeriodForm" style="gap: 6px;">
                <input type="hidden" name="period_mode" value="<?= htmlspecialchars($f['period_mode']) ?>">
                <input type="hidden" name="marketing_id" value="<?= htmlspecialchars((string)($f['marketing_id'] ?? '')) ?>">
                <input type="hidden" name="provinsi" value="<?= htmlspecialchars($f['provinsi']) ?>">
                <input type="hidden" name="q" value="<?= htmlspecialchars($f['search']) ?>">
                <span class="small font-weight-bold text-muted">Periode:</span>
                <select name="bulan" class="form-control form-control-sm" style="width: 115px;" onchange="this.form.submit()">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m === (int)$f['bulan'] ? 'selected' : '' ?>><?= $namaBulanId[$m] ?></option>
                    <?php endfor; ?>
                </select>
                <select name="tahun" class="form-control form-control-sm" style="width: 82px;" onchange="this.form.submit()">
                    <?php for ($y = (int)date('Y') - 1; $y <= (int)date('Y') + 2; $y++): ?>
                        <option value="<?= $y ?>" <?= $y === (int)$f['tahun'] ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </form>

            <div class="crm-period-pills">
                <?php foreach (['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan', 'tahunan' => 'Tahunan'] as $pmKey => $pmLbl): ?>
                    <a href="<?= $buildUrl(['period_mode' => $pmKey]) ?>" class="<?= $f['period_mode'] === $pmKey ? 'active' : '' ?>"><?= $pmLbl ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
            <form method="get" class="crm-search-wrap mb-0">
                <input type="hidden" name="tahun" value="<?= (int)$f['tahun'] ?>">
                <input type="hidden" name="bulan" value="<?= (int)$f['bulan'] ?>">
                <input type="hidden" name="period_mode" value="<?= htmlspecialchars($f['period_mode']) ?>">
                <input type="hidden" name="marketing_id" value="<?= htmlspecialchars((string)($f['marketing_id'] ?? '')) ?>">
                <input type="hidden" name="provinsi" value="<?= htmlspecialchars($f['provinsi']) ?>">
                <i class="fas fa-search"></i>
                <input type="text" name="q" class="form-control form-control-sm" value="<?= htmlspecialchars($f['search']) ?>" placeholder="Cari RS / Prospect / Opportunity...">
            </form>

            <div class="dropdown">
                <button type="button" class="crm-bell-btn" data-toggle="dropdown" title="Notifikasi & Approval">
                    <i class="far fa-bell"></i>
                    <?php if ((int)$notif['total_badge'] > 0): ?>
                        <span class="crm-bell-badge"><?= (int)$notif['total_badge'] ?></span>
                    <?php endif; ?>
                </button>
                <div class="dropdown-menu dropdown-menu-right shadow-lg border-0 p-3" style="width: 320px; border-radius: 12px;">
                    <div class="font-weight-bold small mb-2 text-dark">Notifikasi &amp; Approval</div>
                    <?php if ($notif['is_manager']): ?>
                        <a href="<?= base_url('marketing_plan?status=Submitted') ?>" class="dropdown-item px-2 py-1 small d-flex justify-content-between rounded">
                            <span>Weekly Plan menunggu Approval</span>
                            <span class="badge badge-warning"><?= (int)$notif['pending_plans'] ?></span>
                        </a>
                        <a href="<?= base_url('marketing_plan/daily?verification_status=Submitted') ?>" class="dropdown-item px-2 py-1 small d-flex justify-content-between rounded">
                            <span>Daily Activity menunggu Verifikasi</span>
                            <span class="badge badge-info"><?= (int)$notif['pending_verif'] ?></span>
                        </a>
                        <a href="<?= base_url('marketing_plan#tabTransfers') ?>" class="dropdown-item px-2 py-1 small d-flex justify-content-between rounded">
                            <span>Transfer Request Pending</span>
                            <span class="badge badge-primary"><?= (int)$notif['pending_transfer'] ?></span>
                        </a>
                        <a href="<?= base_url('marketing_pipeline?funnel_status=CLOSED-LOST') ?>" class="dropdown-item px-2 py-1 small d-flex justify-content-between rounded">
                            <span>Pengajuan Reopen LOST</span>
                            <span class="badge badge-danger"><?= (int)$notif['pending_reopen'] ?></span>
                        </a>
                    <?php else: ?>
                        <?php if (empty($notif['gm_notes'])): ?>
                            <div class="small text-muted">Belum ada catatan GM terbaru.</div>
                        <?php else: foreach ($notif['gm_notes'] as $gn): ?>
                            <div class="border-bottom py-1 small">
                                <strong><?= htmlspecialchars($gn['code']) ?></strong> <span class="badge badge-light border"><?= htmlspecialchars($gn['status']) ?></span><br>
                                <span class="text-muted"><?= htmlspecialchars($gn['prospect_nama'] ?: '-') ?>:</span> <?= htmlspecialchars($gn['notes']) ?>
                            </div>
                        <?php endforeach; endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <a href="<?= base_url('marketing_dashboard/export_excel?tahun=' . (int)$f['tahun'] . '&bulan=' . (int)$f['bulan']) ?>" class="btn btn-sm btn-outline-success" title="Export Excel"><i class="fas fa-file-excel"></i></a>
        </div>
    </div>

    <!-- BLUE HERO BANNER -->
    <div class="crm-banner">
        <div class="crm-banner-top">
            <div>
                <h4 class="crm-banner-title"><i class="fas fa-chart-bar"></i> Dashboard Marketing — Marketing CRM &amp; Sales Funnel</h4>
                <div class="crm-banner-sub">Monitoring aktivitas, perkembangan funnel, dan potensi penjualan per Rumah Sakit / Klinik</div>
            </div>
            <div class="crm-brand-right">
                <div class="crm-brand-name">PT. Visi Yosindo Medikal</div>
                <div class="crm-brand-tag">Affordable Healthcare Solutions</div>
            </div>
        </div>
        <div class="crm-banner-nav">
            <a href="<?= base_url('marketing_dashboard') ?>" class="active"><i class="fas fa-chart-bar"></i> Dashboard Marketing</a>
            <a href="<?= base_url('marketing_plan') ?>"><i class="fas fa-calendar-week"></i> Weekly Plan &amp; Transfer</a>
            <a href="<?= base_url('marketing_plan/daily') ?>"><i class="fas fa-clipboard-check"></i> Daily Activity &amp; Verifikasi</a>
            <a href="<?= base_url('marketing_pipeline/funnel') ?>"><i class="fas fa-history"></i> Data Funnel</a>
            <a href="<?= base_url('marketing_pipeline') ?>"><i class="fas fa-funnel-dollar"></i> Opportunity &amp; Pipeline</a>
            <a href="<?= base_url('marketing_dashboard/kpi') ?>"><i class="fas fa-award"></i> Target &amp; KPI</a>
            <?php if ($is_manager): ?>
                <a href="<?= base_url('marketing_config') ?>"><i class="fas fa-sliders-h"></i> Master Konfigurasi</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($probCfg['configured'])): ?>
    <div class="alert alert-warning py-2 mb-3 small" style="border-radius: 10px;">
        <i class="fas fa-exclamation-triangle mr-1"></i> Probabilitas standar COOL/WARM/HOT belum disahkan di <a href="<?= base_url('marketing_config') ?>" class="font-weight-bold">Master Konfigurasi</a>. Marketing tetap dapat mengisi peluang (%) per produk di Daily Activity.
    </div>
    <?php endif; ?>

    <!-- 8 KPI SUMMARY CARDS -->
    <div class="crm-kpi-grid">
        <div class="crm-kpi-card bg-soft-blue">
            <span class="crm-kpi-ic" style="background: #dbeafe; color: #1d4ed8;"><i class="fas fa-users"></i></span>
            <div>
                <div class="crm-kpi-lbl">Total Prospect Aktif</div>
                <div class="crm-kpi-val text-dark"><?= (int)$kpi['total_prospect_aktif']['count'] ?><span class="crm-kpi-unit">RS/Klinik</span></div>
                <div class="crm-kpi-delta">↑ +<?= (int)$kpi['total_prospect_aktif']['delta'] ?> (<?= (int)$kpi['total_prospect_aktif']['pct'] ?>%) <?= htmlspecialchars($kpi['total_prospect_aktif']['label']) ?></div>
            </div>
        </div>
        <div class="crm-kpi-card bg-soft-sky">
            <span class="crm-kpi-ic" style="background: #e0f2fe; color: #0284c7;"><i class="far fa-calendar-check"></i></span>
            <div>
                <div class="crm-kpi-lbl">Aktivitas Hari Ini</div>
                <div class="crm-kpi-val text-dark"><?= (int)$kpi['aktivitas_hari_ini']['count'] ?><span class="crm-kpi-unit">Aktivitas</span></div>
                <div class="crm-kpi-delta <?= $kpi['aktivitas_hari_ini']['delta'] < 0 ? 'neg' : '' ?>">
                    <?= $kpi['aktivitas_hari_ini']['delta'] >= 0 ? '↑ +' : '↓ ' ?><?= (int)$kpi['aktivitas_hari_ini']['delta'] ?> (<?= (int)$kpi['aktivitas_hari_ini']['pct'] ?>%) vs kemarin
                </div>
            </div>
        </div>
        <div class="crm-kpi-card bg-soft-green">
            <span class="crm-kpi-ic" style="background: #dcfce7; color: #16a34a;"><i class="fas fa-check-circle"></i></span>
            <div>
                <div class="crm-kpi-lbl">Follow-up</div>
                <div class="crm-kpi-val text-dark"><?= (int)$kpi['followup']['count'] ?><span class="crm-kpi-unit">RS/Klinik</span></div>
                <div class="crm-kpi-delta <?= $kpi['followup']['delta'] < 0 ? 'neg' : '' ?>">
                    <?= $kpi['followup']['delta'] >= 0 ? '↑ +' : '↓ ' ?><?= (int)$kpi['followup']['delta'] ?> (<?= (int)$kpi['followup']['pct'] ?>%)
                </div>
            </div>
        </div>
        <div class="crm-kpi-card bg-soft-red">
            <span class="crm-kpi-ic" style="background: #fee2e2; color: #dc2626;"><i class="fas fa-filter"></i></span>
            <div>
                <div class="crm-kpi-lbl text-danger">Opportunity HOT</div>
                <div class="crm-kpi-val text-danger"><?= (int)$kpi['opp_hot']['count'] ?></div>
                <div class="small font-weight-bold text-dark mt-1" style="font-size: 10.5px;"><?= $fmtRp($sf['hot']['value'] ?? 0) ?></div>
                <div class="crm-kpi-delta">↑ +<?= (int)$kpi['opp_hot']['delta'] ?> (<?= (int)$kpi['opp_hot']['pct'] ?>%)</div>
            </div>
        </div>
        <div class="crm-kpi-card bg-soft-amber">
            <span class="crm-kpi-ic" style="background: #fef3c7; color: #d97706;"><i class="fas fa-filter"></i></span>
            <div>
                <div class="crm-kpi-lbl" style="color: #b45309;">Opportunity WARM</div>
                <div class="crm-kpi-val" style="color: #d97706;"><?= (int)$kpi['opp_warm']['count'] ?></div>
                <div class="small font-weight-bold text-dark mt-1" style="font-size: 10.5px;"><?= $fmtRp($sf['warm']['value'] ?? 0) ?></div>
                <div class="crm-kpi-delta">↑ +<?= (int)$kpi['opp_warm']['delta'] ?> (<?= (int)$kpi['opp_warm']['pct'] ?>%)</div>
            </div>
        </div>
        <div class="crm-kpi-card bg-soft-cool">
            <span class="crm-kpi-ic" style="background: #dbeafe; color: #2563eb;"><i class="fas fa-shield-alt"></i></span>
            <div>
                <div class="crm-kpi-lbl text-primary">Opportunity COOL</div>
                <div class="crm-kpi-val text-primary"><?= (int)$kpi['opp_cool']['count'] ?></div>
                <div class="small font-weight-bold text-dark mt-1" style="font-size: 10.5px;"><?= $fmtRp($sf['cool']['value'] ?? 0) ?></div>
                <div class="crm-kpi-delta">↑ +<?= (int)$kpi['opp_cool']['delta'] ?> (<?= (int)$kpi['opp_cool']['pct'] ?>%)</div>
            </div>
        </div>
        <div class="crm-kpi-card bg-soft-purple">
            <span class="crm-kpi-ic" style="background: #f3e8ff; color: #7c3aed;"><i class="fas fa-bullseye"></i></span>
            <div>
                <div class="crm-kpi-lbl" style="color: #6d28d9;">Closing (<?= ucfirst($f['period_mode']) ?>)</div>
                <div class="crm-kpi-val" style="color: #6d28d9;"><?= (int)$kpi['closing']['count'] ?></div>
                <div class="small font-weight-bold text-dark mt-1" style="font-size: 10.5px;"><?= $fmtRp($kpi['closing']['value']) ?></div>
            </div>
        </div>
        <div class="crm-kpi-card bg-soft-lost" id="crmKpiLostCard" title="Klik untuk melihat daftar Lost Opportunity">
            <span class="crm-kpi-ic" style="background: #ffe4e6; color: #be123c;"><i class="fas fa-times-circle"></i></span>
            <div>
                <div class="crm-kpi-lbl" style="color: #be123c;">Lost Opportunity</div>
                <div class="crm-kpi-val" style="color: #be123c;"><?= (int)($kpi['lost']['count'] ?? 0) ?></div>
                <div class="small font-weight-bold text-dark mt-1" style="font-size: 10.5px;"><?= $fmtRp($kpi['lost']['value'] ?? 0) ?></div>
            </div>
        </div>
    </div>

    <!-- 3 ANALYTICS PANELS (FUNNEL PIPELINE, FUNNEL MOVEMENT, TREN AKTIVITAS MINGGUAN) -->
    <div class="row mb-3">
        <!-- Panel 1: Sales Funnel Pipeline -->
        <div class="col-lg-4 mb-3 mb-lg-0">
            <div class="crm-panel">
                <div class="crm-panel-title">
                    <span>Sales Funnel Pipeline</span>
                    <span class="small text-muted font-weight-normal">Per Status Funnel</span>
                </div>
                <div class="crm-funnel-wrap">
                    <div class="crm-funnel-svg-box">
                        <svg viewBox="0 0 240 168" width="100%" height="162" role="img" aria-label="Sales Funnel HOT WARM COOL">
                            <!-- HOT Trapezoid -->
                            <polygon points="8,4 232,4 206,54 34,54" fill="#ef4444" rx="4"></polygon>
                            <text x="120" y="25" text-anchor="middle" fill="#ffffff" font-size="13" font-weight="800">HOT</text>
                            <text x="120" y="43" text-anchor="middle" fill="#fee2e2" font-size="11.5" font-weight="700"><?= (int)$sf['hot']['count'] ?> (<?= (int)$sf['hot']['pct'] ?>%)</text>
                            <!-- WARM Trapezoid -->
                            <polygon points="36,59 204,59 180,109 60,109" fill="#f59e0b"></polygon>
                            <text x="120" y="80" text-anchor="middle" fill="#ffffff" font-size="13" font-weight="800">WARM</text>
                            <text x="120" y="98" text-anchor="middle" fill="#fef3c7" font-size="11.5" font-weight="700"><?= (int)$sf['warm']['count'] ?> (<?= (int)$sf['warm']['pct'] ?>%)</text>
                            <!-- COOL Trapezoid -->
                            <polygon points="62,114 178,114 156,164 84,164" fill="#3b82f6"></polygon>
                            <text x="120" y="135" text-anchor="middle" fill="#ffffff" font-size="13" font-weight="800">COOL</text>
                            <text x="120" y="153" text-anchor="middle" fill="#dbeafe" font-size="11.5" font-weight="700"><?= (int)$sf['cool']['count'] ?> (<?= (int)$sf['cool']['pct'] ?>%)</text>
                        </svg>
                    </div>
                    <div class="crm-funnel-stats">
                        <div>
                            <div class="crm-fstat-lbl text-danger">Jumlah HOT</div>
                            <div class="crm-fstat-val text-danger"><?= $fmtRp($sf['hot']['value'] ?? 0) ?></div>
                        </div>
                        <div>
                            <div class="crm-fstat-lbl" style="color: #b45309;">Jumlah WARM</div>
                            <div class="crm-fstat-val" style="color: #d97706;"><?= $fmtRp($sf['warm']['value'] ?? 0) ?></div>
                        </div>
                        <div>
                            <div class="crm-fstat-lbl text-primary">Jumlah COOL</div>
                            <div class="crm-fstat-val text-primary"><?= $fmtRp($sf['cool']['value'] ?? 0) ?></div>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap justify-content-between small text-muted border-top mt-2 pt-2" style="gap: 6px; font-size: 11px;">
                    <span>Pipeline Aktif (WARM+HOT): <strong class="text-dark"><?= $fmtRp($sf['total_pipeline_value']) ?></strong></span>
                    <span>Exp. Closing <?= $namaBulanId[(int)$f['bulan']] ?>: <strong class="text-success"><?= $fmtRp($sf['expected_closing_month']) ?></strong></span>
                </div>
            </div>
        </div>

        <!-- Panel 2: Funnel Movement -->
        <div class="col-lg-4 mb-3 mb-lg-0">
            <div class="crm-panel">
                <div class="crm-panel-title">
                    <span>Funnel Movement (<?= htmlspecialchars($mov['label']) ?>)</span>
                </div>
                <div>
                    <div class="crm-mov-row">
                        <div class="crm-mov-left">
                            <span class="crm-mov-ic" style="background:#dcfce7;color:#16a34a;"><i class="fas fa-arrow-up"></i></span>
                            <span>COOL &rarr; WARM</span>
                        </div>
                        <span class="crm-mov-cnt"><?= (int)$mov['cool_to_warm'] ?></span>
                    </div>
                    <div class="crm-mov-row">
                        <div class="crm-mov-left">
                            <span class="crm-mov-ic" style="background:#dcfce7;color:#16a34a;"><i class="fas fa-arrow-up"></i></span>
                            <span>WARM &rarr; HOT</span>
                        </div>
                        <span class="crm-mov-cnt"><?= (int)$mov['warm_to_hot'] ?></span>
                    </div>
                    <div class="crm-mov-row">
                        <div class="crm-mov-left">
                            <span class="crm-mov-ic" style="background:#dcfce7;color:#15803d;"><i class="fas fa-check"></i></span>
                            <span>HOT &rarr; WON</span>
                        </div>
                        <span class="crm-mov-cnt text-success"><?= (int)$mov['hot_to_won'] ?></span>
                    </div>
                    <div class="crm-mov-row">
                        <div class="crm-mov-left">
                            <span class="crm-mov-ic" style="background:#fee2e2;color:#dc2626;"><i class="fas fa-arrow-down"></i></span>
                            <span>HOT &rarr; WARM</span>
                        </div>
                        <span class="crm-mov-cnt text-warning"><?= (int)$mov['hot_to_warm'] ?></span>
                    </div>
                    <div class="crm-mov-row">
                        <div class="crm-mov-left">
                            <span class="crm-mov-ic" style="background:#fee2e2;color:#b91c1c;"><i class="fas fa-times"></i></span>
                            <span>Lost Opportunity</span>
                        </div>
                        <span class="crm-mov-cnt text-danger"><?= (int)$mov['lost'] ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel 3: Tren Aktivitas Mingguan -->
        <div class="col-lg-4">
            <div class="crm-panel">
                <div class="crm-panel-title">
                    <span>Tren Aktivitas Mingguan</span>
                    <span class="small text-muted font-weight-normal"><?= $namaBulanId[(int)$f['bulan']] ?> <?= (int)$f['tahun'] ?></span>
                </div>
                <div style="height: 175px; position: relative;">
                    <canvas id="crmWeeklyTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- PIPELINE FILTER TABS + TABLE -->
    <div class="crm-panel mb-3">
        <div class="crm-filter-strip">
            <div class="crm-tab-pills" id="crmPipelineTabs">
                <button type="button" class="crm-tab-btn active" data-tab="pipeline_aktif">
                    <i class="fas fa-layer-group text-primary"></i> Pipeline Aktif (<?= (int)$counts['pipeline_aktif'] ?>)
                </button>
                <button type="button" class="crm-tab-btn" data-tab="hot">
                    <i class="fas fa-fire text-danger"></i> Hot (<?= (int)$counts['hot'] ?>)
                </button>
                <button type="button" class="crm-tab-btn" data-tab="warm">
                    <i class="fas fa-exclamation-triangle text-warning"></i> Warm (<?= (int)$counts['warm'] ?>)
                </button>
                <button type="button" class="crm-tab-btn" data-tab="cool">
                    <i class="fas fa-snowflake text-info"></i> Cool (<?= (int)$counts['cool'] ?>)
                </button>
                <button type="button" class="crm-tab-btn" data-tab="stagnan" title="Tanpa kontak aktual > <?= $ovDays ?> hari (Master Konfigurasi)">
                    <i class="fas fa-exclamation-circle text-danger"></i> Stagnan (<?= (int)$counts['stagnan'] ?>)
                </button>
                <button type="button" class="crm-tab-btn" data-tab="next_action">
                    <i class="fas fa-calendar-alt text-primary"></i> Next Action (<?= (int)$counts['next_action'] ?>)
                </button>
                <button type="button" class="crm-tab-btn" data-tab="closing">
                    <i class="fas fa-check-circle text-success"></i> Closing (<?= (int)$counts['closing'] ?>)
                </button>
                <button type="button" class="crm-tab-btn" data-tab="lost">
                    <i class="fas fa-times-circle text-danger"></i> Lost (<?= (int)($counts['lost'] ?? 0) ?>)
                </button>
            </div>

            <form method="get" class="d-flex flex-wrap align-items-center mb-0" style="gap: 6px;">
                <input type="hidden" name="tahun" value="<?= (int)$f['tahun'] ?>">
                <input type="hidden" name="bulan" value="<?= (int)$f['bulan'] ?>">
                <input type="hidden" name="period_mode" value="<?= htmlspecialchars($f['period_mode']) ?>">
                <input type="hidden" name="q" value="<?= htmlspecialchars($f['search']) ?>">
                <select name="provinsi" class="form-control form-control-sm" style="width: 155px;" onchange="this.form.submit()">
                    <option value="">Semua Wilayah</option>
                    <?php foreach ($provinces as $pv): ?>
                        <option value="<?= htmlspecialchars($pv['kode']) ?>" <?= $f['provinsi'] === $pv['kode'] ? 'selected' : '' ?>><?= htmlspecialchars($pv['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($is_manager): ?>
                <select name="marketing_id" class="form-control form-control-sm" style="width: 165px;" onchange="this.form.submit()">
                    <option value="">Semua Marketing</option>
                    <?php foreach ($marketing_users as $mu): ?>
                        <option value="<?= (int)$mu['pengguna_id'] ?>" <?= (int)$f['marketing_id'] === (int)$mu['pengguna_id'] ? 'selected' : '' ?>><?= htmlspecialchars($mu['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover crm-table mb-0">
                <thead>
                    <tr>
                        <th style="width: 40px;">No</th>
                        <th>RS / Klinik</th>
                        <th>Wilayah</th>
                        <th>Produk / Kebutuhan</th>
                        <th>Marketing Owner</th>
                        <th class="text-center">Status Funnel</th>
                        <th class="text-center">Prob.</th>
                        <th class="text-right">Nilai Opportunity</th>
                        <th>Exp. Closing</th>
                        <th>Last Activity</th>
                        <th>Next Action</th>
                        <th class="text-center">Opsi</th>
                    </tr>
                </thead>
                <tbody id="crmPipelineTbody"></tbody>
            </table>
        </div>
    </div>

    <!-- BOTTOM SECTION: CUSTOMER FUNNEL HISTORY (3-COLUMN MASTER DETAIL) -->
    <div class="row">
        <!-- Left: Searchable Customer List -->
        <div class="col-lg-3 mb-3 mb-lg-0">
            <div class="crm-panel">
                <div class="crm-panel-title mb-2">
                    <span>Customer Funnel History</span>
                    <span class="badge badge-light border"><?= count($custList) ?> RS</span>
                </div>
                <div class="crm-search-wrap" style="min-width: 100%;">
                    <i class="fas fa-search"></i>
                    <input type="text" id="crmCustomerSearch" class="form-control form-control-sm" placeholder="Cari RS / Klinik...">
                </div>
                <div class="crm-rs-list" id="crmRsList">
                    <?php if (empty($custList)): ?>
                        <div class="text-muted small text-center py-4">Belum ada histori aktivitas RS/Klinik.</div>
                    <?php else: foreach ($custList as $idx => $cl):
                        $isSel = ($selCust && (int)$selCust['prospect']['id'] === (int)$cl['prospect_id']) || (!$selCust && $idx === 0);
                    ?>
                        <div class="crm-rs-item <?= $isSel ? 'active' : '' ?>" data-prospect-id="<?= (int)$cl['prospect_id'] ?>" data-search="<?= htmlspecialchars(strtolower($cl['prospect_nama'] . ' ' . $cl['nama_provinsi'])) ?>">
                            <div class="d-flex align-items-center" style="gap: 8px; min-width: 0;">
                                <span style="width: 28px; height: 28px; border-radius: 7px; background: #eff6ff; color: #2563eb; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                    <i class="far fa-hospital"></i>
                                </span>
                                <div style="min-width: 0;">
                                    <div class="crm-rs-name text-truncate"><?= htmlspecialchars($cl['prospect_nama']) ?></div>
                                    <div class="crm-rs-meta text-truncate"><?= htmlspecialchars($cl['nama_provinsi']) ?> &bull; <?= (int)$cl['activity_count'] ?> Aktivitas</div>
                                </div>
                            </div>
                            <span class="crm-pill <?= $statusPillClass($cl['top_status']) ?>"><?= htmlspecialchars($cl['top_status']) ?></span>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

        <!-- Middle: Selected RS Detail + 4 Tabs -->
        <div class="col-lg-6 mb-3 mb-lg-0">
            <div class="crm-panel" id="crmCustomerDetailPanel">
                <div class="text-muted text-center py-5 small">Pilih Rumah Sakit / Klinik di sebelah kiri untuk melihat riwayat funnel.</div>
            </div>
        </div>

        <!-- Right: Ringkasan Funnel RS Ini + Next Action -->
        <div class="col-lg-3 d-flex flex-column" style="gap: 12px;">
            <div class="crm-panel" style="height: auto;">
                <div class="crm-panel-title mb-2"><span>Ringkasan Funnel RS Ini</span></div>
                <div class="crm-stage-flow" id="crmRsStageSummary">
                    <div class="crm-stage-box cool"><div class="st-title">COOL</div><div class="st-cnt">0 Aktivitas</div></div>
                    <i class="fas fa-arrow-right text-muted small"></i>
                    <div class="crm-stage-box warm"><div class="st-title">WARM</div><div class="st-cnt">0 Aktivitas</div></div>
                    <i class="fas fa-arrow-right text-muted small"></i>
                    <div class="crm-stage-box hot"><div class="st-title">HOT</div><div class="st-cnt">0 Aktivitas</div></div>
                </div>
            </div>

            <div class="crm-panel flex-grow-1">
                <div class="crm-panel-title mb-2"><span>Next Action</span></div>
                <div id="crmNextActionBox">
                    <div class="text-muted small">Pilih RS/Klinik untuk melihat jadwal Next Action.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL UPDATE NEXT ACTION -->
<div class="modal fade" id="modalQuickNextAction" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
            <form id="formQuickNextAction">
                <div class="modal-header bg-primary text-white py-3">
                    <h6 class="modal-title font-weight-bold mb-0"><i class="fas fa-calendar-check mr-1"></i> Update Next Action</h6>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="prospect_id" id="qnaProspectId">
                    <input type="hidden" name="opportunity_id" id="qnaOppId">
                    <div class="form-group">
                        <label class="small font-weight-bold">Rencana Next Action <span class="text-danger">*</span></label>
                        <textarea name="next_action" id="qnaText" rows="3" class="form-control" required placeholder="Contoh: Follow-up finalisasi harga & term pembayaran"></textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label class="small font-weight-bold">Jadwal Follow-up</label>
                        <input type="date" name="next_followup_date" id="qnaDate" class="form-control">
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save mr-1"></i> Simpan Next Action</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Live Clock
    function updateClock() {
        const el = document.getElementById('crmLiveClock');
        if (!el) return;
        const now = new Date();
        el.textContent = now.toTimeString().slice(0, 8);
    }
    setInterval(updateClock, 1000);

    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    const fmtRp = v => 'Rp ' + Math.round(Number(v || 0)).toLocaleString('id-ID');
    const fmtRpFromNum = v => { const n = Math.round(Number(v) || 0); return n > 0 ? n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') : ''; };
    const fmtRpLive = raw => { const c = String(raw == null ? '' : raw).replace(/,\d{1,2}$/, '').replace(/[^\d]/g, '').replace(/^0+(?=\d)/, ''); return c ? c.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : ''; };
    const currUserId = <?= (int)sessPenggunaId() ?>;
    const isManager  = <?= !empty($is_manager) ? 'true' : 'false' ?>;
    const bulanShort = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    const fmtTgl = s => {
        if (!s || !/^\d{4}-\d{2}-\d{2}/.test(String(s))) return '-';
        const p = String(s).slice(0, 10).split('-');
        return `${parseInt(p[2], 10)} ${bulanShort[parseInt(p[1], 10) - 1] || p[1]} ${p[0]}`;
    };
    const pillCls = st => {
        const s = String(st || '').toUpperCase();
        if (s === 'HOT') return 'crm-pill-hot';
        if (s === 'WARM') return 'crm-pill-warm';
        if (s === 'COOL') return 'crm-pill-cool';
        if (s === 'CLOSED-WON') return 'crm-pill-won';
        if (s === 'CLOSED-LOST') return 'crm-pill-lost';
        return 'crm-pill-hold';
    };

    // 2. Stacked Weekly Activity Trend Chart (Chart.js v2.9.4)
    const weeklyTrend = <?= json_encode($trend) ?>;
    if (typeof Chart !== 'undefined' && document.getElementById('crmWeeklyTrendChart')) {
        const labels = Object.keys(weeklyTrend);
        const dsKunj  = labels.map(w => weeklyTrend[w]['Kunjungan'] || 0);
        const dsPres  = labels.map(w => weeklyTrend[w]['Presentasi/Demo'] || 0);
        const dsQuot  = labels.map(w => weeklyTrend[w]['Quotation'] || 0);
        const dsFu    = labels.map(w => weeklyTrend[w]['Follow-up'] || 0);
        const totals  = labels.map((w, i) => dsKunj[i] + dsPres[i] + dsQuot[i] + dsFu[i]);
        const maxVal  = Math.max(5, ...totals);

        const totalLabelPlugin = {
            afterDatasetsDraw: function(chart) {
                const ctx = chart.ctx;
                ctx.save();
                ctx.font = 'bold 11px Plus Jakarta Sans, sans-serif';
                ctx.fillStyle = '#0f172a';
                ctx.textAlign = 'center';
                const lastMeta = chart.getDatasetMeta(chart.data.datasets.length - 1);
                lastMeta.data.forEach((bar, i) => {
                    if (totals[i] > 0) {
                        ctx.fillText(String(totals[i]), bar._model.x, bar._model.y - 6);
                    }
                });
                ctx.restore();
            }
        };

        new Chart(document.getElementById('crmWeeklyTrendChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    { label: 'Kunjungan', data: dsKunj, backgroundColor: '#1d4ed8' },
                    { label: 'Presentasi/Demo', data: dsPres, backgroundColor: '#38bdf8' },
                    { label: 'Quotation', data: dsQuot, backgroundColor: '#fbbf24' },
                    { label: 'Follow-up', data: dsFu, backgroundColor: '#22c55e' }
                ]
            },
            plugins: [totalLabelPlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { position: 'top', labels: { boxWidth: 10, fontSize: 10.5, padding: 8 } },
                scales: {
                    xAxes: [{ stacked: true, gridLines: { display: false }, barPercentage: 0.55 }],
                    yAxes: [{ stacked: true, ticks: { beginAtZero: true, suggestedMax: maxVal + 3, precision: 0, fontSize: 10.5 }, gridLines: { color: '#f1f5f9' } }]
                }
            }
        });
    }

    // 3. Pipeline Table Tab Switching
    const buckets = <?= json_encode($buckets, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const baseDetailUrl = '<?= base_url('marketing_pipeline/detail/') ?>';
    const baseDailyUrl  = '<?= base_url('marketing_plan/daily') ?>';
    const baseCustHistUrl = '<?= base_url('marketing_dashboard/customer_history/') ?>';
    const mktFilterParam = '<?= $f['marketing_id'] ? ('?marketing_id=' . (int)$f['marketing_id']) : '' ?>';

    function renderPipelineTable(tabKey) {
        const rows = buckets[tabKey] || [];
        const $tb = $('#crmPipelineTbody');
        if (!rows.length) {
            $tb.html('<tr><td colspan="12" class="text-center text-muted py-4">Tidak ada data opportunity pada kategori ini.</td></tr>');
            return;
        }
        let html = '';
        rows.forEach((o, i) => {
            const st = String(o.funnel_status || '').toUpperCase();
            const sr = o.stock_readiness || {};
            const stockBadge = o.id_barang
                ? (sr.is_ready
                    ? `<span class="crm-stock-ok" title="Stok seluruh gudang: ${sr.available_stock}">Ready</span>`
                    : `<span class="crm-stock-no" title="Kebutuhan ${o.qty} > Stok ${sr.available_stock || 0}">Tidak Ready</span>`)
                : '';
            const stagBadge = o.is_stagnan ? ` <span class="badge badge-danger" style="font-size:10px;">Stagnan ${o.days_since_contact} hr</span>` : '';
            const lostReasonHtml = (st === 'CLOSED-LOST' && o.lost_reason_code)
                ? `<div class="small text-danger mt-1" style="font-size:10.5px;line-height:1.2;">${esc(o.lost_reason_code)}</div>`
                : '';
            const dispVal = (st === 'CLOSED-LOST' && Number(o.lost_value || 0) > 0) ? Number(o.lost_value) : Number(o.opportunity_value || 0);
            const lastActDate = o.last_activity_date || o.last_actual_contact_date || '';
            const lastActTxt  = o.last_activity_summary || o.last_output || '-';
            html += `<tr class="crm-pipe-row" data-prospect-id="${parseInt(o.prospect_id)}" data-opp-id="${parseInt(o.id)}">
                <td class="text-muted font-weight-bold">${i + 1}</td>
                <td>
                    <div class="d-flex align-items-center" style="gap: 7px;">
                        <i class="far fa-hospital text-primary"></i>
                        <div>
                            <div class="font-weight-bold text-dark">${esc(o.prospect_nama || '-')}</div>
                            <small class="text-muted">${esc(o.opportunity_code || '')}</small>
                        </div>
                    </div>
                </td>
                <td>${esc(o.nama_provinsi || '-')}</td>
                <td>
                    <div class="font-weight-bold">${esc(o.nama_produk || o.title || '-')}</div>
                    <small class="text-muted">Qty: ${Number(o.qty || 1)} ${esc(o.uom || 'unit')}</small> ${stockBadge}
                </td>
                <td>${esc(o.owner_nama || '-')}</td>
                <td class="text-center">
                    <span class="crm-pill ${pillCls(st)}">${esc(st)}</span>${stagBadge}${lostReasonHtml}
                </td>
                <td class="text-center font-weight-bold">${Math.round(Number(o.closing_probability || 0))}%</td>
                <td class="text-right font-weight-bold text-nowrap" onclick="event.stopPropagation()">
                    ${fmtRp(dispVal)}
                    ${(!(st === 'CLOSED-WON' && o.closing_validation_status === 'VALIDATED') && (isManager || parseInt(o.marketing_owner_id) === currUserId))
                        ? ` <button type="button" class="btn btn-xs btn-link p-0 ml-1 text-success btn-dash-edit-val" title="Edit Nilai Opportunity" data-id="${parseInt(o.id)}" data-code="${esc(o.opportunity_code || '')}" data-produk="${esc(o.nama_produk || o.title || '')}" data-val="${dispVal}" data-qty="${Number(o.qty || 1)}" data-prob="${Number(o.closing_probability || 0)}" data-exp="${esc(o.expected_closing_month || '')}"><i class="fas fa-pen" style="font-size:10px;"></i></button>`
                        : ''}
                </td>
                <td class="text-nowrap">${fmtTgl(o.expected_closing_date)}</td>
                <td>
                    <div class="font-weight-bold text-nowrap" style="font-size:11.5px;">${fmtTgl(lastActDate)}</div>
                    <small class="text-muted d-block text-truncate" style="max-width:170px;" title="${esc(lastActTxt)}">${esc(lastActTxt)}</small>
                </td>
                <td>
                    <small class="d-block text-truncate font-weight-semibold" style="max-width:160px;" title="${esc(o.next_action || '-')}">${esc(o.next_action || '-')}</small>
                    ${o.next_followup_date ? `<small class="text-muted">${fmtTgl(o.next_followup_date)}</small>` : ''}
                </td>
                <td class="text-center" onclick="event.stopPropagation()">
                    <div class="dropdown">
                        <button type="button" class="btn btn-xs btn-light border" data-toggle="dropdown"><i class="fas fa-ellipsis-h"></i></button>
                        <div class="dropdown-menu dropdown-menu-right shadow-sm">
                            <a class="dropdown-item small" href="${baseDetailUrl}${parseInt(o.id)}"><i class="fas fa-eye mr-1 text-primary"></i> Detail Opportunity</a>
                            ${(!(st === 'CLOSED-WON' && o.closing_validation_status === 'VALIDATED') && (isManager || parseInt(o.marketing_owner_id) === currUserId))
                                ? `<a class="dropdown-item small btn-dash-edit-val" href="#" data-id="${parseInt(o.id)}" data-code="${esc(o.opportunity_code || '')}" data-produk="${esc(o.nama_produk || o.title || '')}" data-val="${Number(o.opportunity_value || 0)}" data-qty="${Number(o.qty || 1)}" data-prob="${Number(o.closing_probability || 0)}" data-exp="${esc(o.expected_closing_month || '')}"><i class="fas fa-edit mr-1 text-success"></i> Edit Nilai Opportunity</a>`
                                : ''}
                            <a class="dropdown-item small btn-focus-rs" href="#" data-prospect-id="${parseInt(o.prospect_id)}"><i class="fas fa-history mr-1 text-info"></i> Lihat Customer History</a>
                            <a class="dropdown-item small btn-open-qna" href="#" data-prospect-id="${parseInt(o.prospect_id)}" data-opp-id="${parseInt(o.id)}" data-text="${esc(o.next_action || '')}" data-date="${esc(o.next_followup_date || '')}"><i class="fas fa-calendar-check mr-1 text-success"></i> Update Next Action</a>
                            <a class="dropdown-item small" href="${baseDailyUrl}"><i class="fas fa-plus mr-1 text-warning"></i> Input Daily Activity</a>
                        </div>
                    </div>
                </td>
            </tr>`;
        });
        $tb.html(html);
    }

    $('#crmPipelineTabs').on('click', '.crm-tab-btn', function() {
        $('#crmPipelineTabs .crm-tab-btn').removeClass('active');
        $(this).addClass('active');
        renderPipelineTable($(this).data('tab'));
    });
    $('#crmKpiLostCard').on('click', function() {
        const $btn = $('#crmPipelineTabs .crm-tab-btn[data-tab="lost"]');
        if ($btn.length) {
            $btn.trigger('click');
            document.getElementById('crmPipelineTabs').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
    renderPipelineTable('pipeline_aktif');

    // 4. Customer Funnel History Interactive Master-Detail
    let currentCustDetail = <?= json_encode($selCust, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    let currentSubTab = 'timeline';

    function renderCustomerDetail(detail) {
        currentCustDetail = detail;
        if (!detail || !detail.prospect) {
            $('#crmCustomerDetailPanel').html('<div class="text-muted text-center py-5 small">Belum ada data RS/Klinik untuk ditampilkan.</div>');
            return;
        }
        const p = detail.prospect;
        const sc = detail.stage_counts || { COOL: 0, WARM: 0, HOT: 0 };
        const na = detail.next_action || {};

        // Update Right: Ringkasan Funnel RS Ini
        $('#crmRsStageSummary').html(`
            <div class="crm-stage-box cool"><div class="st-title">COOL</div><div class="st-cnt">${parseInt(sc.COOL || 0)} Aktivitas</div></div>
            <i class="fas fa-arrow-right text-muted small"></i>
            <div class="crm-stage-box warm"><div class="st-title">WARM</div><div class="st-cnt">${parseInt(sc.WARM || 0)} Aktivitas</div></div>
            <i class="fas fa-arrow-right text-muted small"></i>
            <div class="crm-stage-box hot"><div class="st-title">HOT</div><div class="st-cnt">${parseInt(sc.HOT || 0)} Aktivitas</div></div>
        `);

        // Update Right: Next Action
        $('#crmNextActionBox').html(`
            <div class="d-flex align-items-start mb-2" style="gap: 8px;">
                <span class="text-primary mt-1"><i class="far fa-calendar-alt fa-lg"></i></span>
                <div class="font-weight-bold text-dark" style="font-size: 13px;">${esc(na.text || 'Belum ada Next Action')}</div>
            </div>
            <table class="table table-sm table-borderless small mb-3">
                <tr><td class="text-muted pl-0 py-0" style="width:65px;">Jadwal</td><td class="py-0">: <strong>${na.schedule_date ? fmtTgl(na.schedule_date) : '-'}</strong></td></tr>
                <tr><td class="text-muted pl-0 py-0">PIC</td><td class="py-0">: <strong>${esc(na.pic_label || detail.pic_label || '-')}</strong></td></tr>
            </table>
            <button type="button" class="btn btn-primary btn-sm btn-block btn-open-qna"
                data-prospect-id="${parseInt(p.id)}"
                data-opp-id="${na.opportunity_id ? parseInt(na.opportunity_id) : ''}"
                data-text="${esc(na.text || '')}"
                data-date="${esc(na.schedule_date || '')}">
                <i class="fas fa-edit mr-1"></i> Update Next Action
            </button>
        `);

        // Middle Header + Subtabs
        let headerHtml = `
            <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap: 10px;">
                <div class="d-flex align-items-start" style="gap: 10px;">
                    <span style="width: 38px; height: 38px; border-radius: 10px; background: #eff6ff; color: #2563eb; display: inline-flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0;">
                        <i class="far fa-hospital"></i>
                    </span>
                    <div>
                        <div class="font-weight-bold text-dark" style="font-size: 15px;">${esc(p.namacaloncustomer)}</div>
                        <div class="small text-muted">${esc(p.nama_provinsi || '-')}${p.nama_kota ? ', ' + esc(p.nama_kota) : ''}</div>
                        <div class="small mt-1">
                            <span class="text-muted">PIC:</span> <strong>${esc(detail.pic_label || '-')}</strong><br>
                            <span class="text-muted">Marketing Owner:</span> <strong>${esc(detail.owner_label || '-')}</strong>
                        </div>
                    </div>
                </div>
                <div class="text-right">
                    <span class="crm-pill ${pillCls(detail.top_status)} mb-2">${esc(detail.top_status)}</span>
                    <table class="table table-sm table-borderless small mb-0 text-left">
                        <tr><td class="text-muted py-0 pr-2">Total Aktivitas</td><td class="py-0 font-weight-bold">: ${parseInt(detail.total_activities || 0)}</td></tr>
                        <tr><td class="text-muted py-0 pr-2">Opportunity Aktif</td><td class="py-0 font-weight-bold">: ${parseInt(detail.active_opp_count || 0)}</td></tr>
                        <tr><td class="text-muted py-0 pr-2">Total Nilai</td><td class="py-0 font-weight-bold text-primary">: ${fmtRp(detail.total_value || 0)}</td></tr>
                    </table>
                </div>
            </div>
            <div class="crm-subtabs">
                <button type="button" class="crm-subtab-btn ${currentSubTab === 'timeline' ? 'active' : ''}" data-subtab="timeline"><i class="fas fa-stream mr-1"></i> Timeline Aktivitas</button>
                <button type="button" class="crm-subtab-btn ${currentSubTab === 'opps' ? 'active' : ''}" data-subtab="opps"><i class="fas fa-briefcase mr-1"></i> Detail Opportunity (${(detail.opportunities || []).length})</button>
                <button type="button" class="crm-subtab-btn ${currentSubTab === 'docs' ? 'active' : ''}" data-subtab="docs"><i class="fas fa-paperclip mr-1"></i> Dokumen &amp; Evidence (${(detail.evidences || []).length})</button>
                <button type="button" class="crm-subtab-btn ${currentSubTab === 'audit' ? 'active' : ''}" data-subtab="audit"><i class="fas fa-history mr-1"></i> Riwayat Funnel</button>
            </div>
            <div id="crmSubtabBody"></div>
        `;
        $('#crmCustomerDetailPanel').html(headerHtml);
        renderCustomerSubtab(currentSubTab);
    }

    function renderCustomerSubtab(tab) {
        currentSubTab = tab;
        const d = currentCustDetail;
        if (!d) return;
        $('#crmCustomerDetailPanel .crm-subtab-btn').removeClass('active');
        $(`#crmCustomerDetailPanel .crm-subtab-btn[data-subtab="${tab}"]`).addClass('active');

        let html = '';
        if (tab === 'timeline') {
            const tl = d.timeline || [];
            if (!tl.length) {
                html = '<div class="text-muted small text-center py-3">Belum ada aktivitas tercatat untuk RS ini.</div>';
            } else {
                html = '<div class="crm-timeline">';
                tl.forEach(item => {
                    const topSt = String(item.lead_status || '').toLowerCase();
                    const dotCls = topSt === 'hot' ? 'hot' : (topSt === 'warm' ? 'warm' : '');
                    const stageHtml = (item.stages || []).map(s => {
                        const arrow = s.prev ? `${esc(s.prev)} &rarr; ${esc(s.status)}` : esc(s.status);
                        return `<span class="crm-pill ${pillCls(s.status)} ml-1" style="font-size:10px;padding:1px 7px;">${esc(s.produk)}: ${arrow}</span>`;
                    }).join('');
                    html += `<div class="crm-tl-item">
                        <span class="crm-tl-dot ${dotCls}"></span>
                        <div class="crm-tl-date">${fmtTgl(item.date)}</div>
                        <div class="flex-grow-1">
                            <div>
                                <strong>${esc(item.output || item.activity_type)}</strong>
                                ${stageHtml || (item.lead_status ? `<span class="crm-pill ${pillCls(item.lead_status)} ml-1" style="font-size:10px;padding:1px 7px;">${esc(item.lead_status)}</span>` : '')}
                                ${item.reschedule_date ? `<span class="badge badge-warning ml-1">Reschedule: ${fmtTgl(item.reschedule_date)}</span>` : ''}
                            </div>
                            <div class="text-muted small mt-1">${esc(item.summary || '-')}</div>
                            ${item.modality ? `<div class="small text-info mt-1"><i class="fas fa-microscope mr-1"></i>Modality: ${esc(item.modality)}</div>` : ''}
                            ${item.gdrive_link ? `<a href="${esc(item.gdrive_link)}" target="_blank" rel="noopener" class="small font-weight-bold text-primary"><i class="fab fa-google-drive mr-1"></i>Buka Lampiran GDrive</a>` : ''}
                        </div>
                    </div>`;
                });
                html += '</div>';
            }
        } else if (tab === 'opps') {
            const opps = d.opportunities || [];
            if (!opps.length) {
                html = '<div class="text-muted small text-center py-3">Belum ada Opportunity produk tercatat.</div>';
            } else {
                html = '<div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead class="thead-light"><tr><th>Produk</th><th>Owner</th><th>Status</th><th class="text-right">Nilai</th><th>Stok Gudang</th></tr></thead><tbody>';
                opps.forEach(o => {
                    const sr = o.stock_readiness || {};
                    const sTag = o.id_barang
                        ? (sr.is_ready ? `<span class="crm-stock-ok">STOK READY (${sr.available_stock})</span>` : `<span class="crm-stock-no">TIDAK READY (Stok: ${sr.available_stock || 0})</span>`)
                        : '<span class="text-muted small">-</span>';
                    html += `<tr>
                        <td><a href="${baseDetailUrl}${parseInt(o.id)}" class="font-weight-bold">${esc(o.nama_produk || o.title)}</a><br><small class="text-muted">Qty: ${Number(o.qty || 1)} ${esc(o.uom || 'unit')} &bull; Exp: ${fmtTgl(o.expected_closing_date)}</small></td>
                        <td class="small">${esc(o.owner_nama || '-')}</td>
                        <td><span class="crm-pill ${pillCls(o.funnel_status)}">${esc(o.funnel_status)}</span> <small>${Math.round(Number(o.closing_probability || 0))}%</small></td>
                        <td class="text-right font-weight-bold text-nowrap">${fmtRp(o.opportunity_value)}</td>
                        <td class="text-nowrap">${sTag}</td>
                    </tr>`;
                });
                html += '</tbody></table></div>';
            }
        } else if (tab === 'docs') {
            const evs = d.evidences || [];
            if (!evs.length) {
                html = '<div class="text-muted small text-center py-3">Belum ada dokumen atau link GDrive terlampir.</div>';
            } else {
                html = '<div class="list-group list-group-flush">';
                evs.forEach(e => {
                    html += `<a href="${esc(e.url)}" target="_blank" rel="noopener" class="list-group-item list-group-item-action px-2 py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="font-weight-bold small"><i class="${e.type === 'Google Drive' ? 'fab fa-google-drive text-success' : 'fas fa-file-alt text-primary'} mr-1"></i> ${esc(e.label)}</div>
                            <small class="text-muted">${fmtTgl(e.date)} &bull; ${esc(e.code)} &bull; ${esc(e.owner)}</small>
                        </div>
                        <span class="badge badge-light border">Buka <i class="fas fa-external-link-alt ml-1"></i></span>
                    </a>`;
                });
                html += '</div>';
            }
        } else if (tab === 'audit') {
            const logs = d.audit_logs || [];
            if (!logs.length) {
                html = '<div class="text-muted small text-center py-3">Belum ada riwayat perubahan funnel.</div>';
            } else {
                html = '<div class="table-responsive" style="max-height:240px;overflow-y:auto;"><table class="table table-sm table-bordered mb-0"><thead class="thead-light"><tr><th>Waktu</th><th>Event</th><th>Perubahan</th><th>User</th></tr></thead><tbody>';
                logs.forEach(l => {
                    html += `<tr class="small">
                        <td class="text-nowrap">${esc(String(l.changed_at || '').slice(0, 16))}</td>
                        <td><code>${esc(l.event_type)}</code></td>
                        <td>${l.old_value ? esc(l.old_value) + ' &rarr; ' : ''}<strong>${esc(l.new_value || '-')}</strong>${l.reason ? '<br><span class="text-muted">' + esc(l.reason) + '</span>' : ''}</td>
                        <td>${esc(l.changed_by_name || '-')}</td>
                    </tr>`;
                });
                html += '</tbody></table></div>';
            }
        }
        $('#crmSubtabBody').html(html);
    }

    function loadCustomerHistory(prospectId) {
        if (!prospectId) return;
        $('#crmRsList .crm-rs-item').removeClass('active');
        $(`#crmRsList .crm-rs-item[data-prospect-id="${prospectId}"]`).addClass('active');
        $('#crmCustomerDetailPanel').html('<div class="text-muted text-center py-5 small"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat riwayat customer...</div>');
        $.getJSON(baseCustHistUrl + prospectId + mktFilterParam, function(res) {
            if (res && res.status === 'success') {
                renderCustomerDetail(res.data);
            } else {
                $('#crmCustomerDetailPanel').html('<div class="text-danger text-center py-4 small">Gagal memuat data customer.</div>');
            }
        });
    }

    renderCustomerDetail(currentCustDetail);

    $(document).on('click', '#crmRsList .crm-rs-item', function() {
        loadCustomerHistory($(this).data('prospect-id'));
    });

    $(document).on('click', '.crm-pipe-row', function() {
        const pid = $(this).data('prospect-id');
        if (pid) {
            loadCustomerHistory(pid);
            document.getElementById('crmCustomerDetailPanel').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    });

    $(document).on('click', '.btn-focus-rs', function(e) {
        e.preventDefault();
        loadCustomerHistory($(this).data('prospect-id'));
        document.getElementById('crmCustomerDetailPanel').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });

    $(document).on('click', '.crm-subtab-btn', function() {
        renderCustomerSubtab($(this).data('subtab'));
    });

    // Live search RS list
    $('#crmCustomerSearch').on('input', function() {
        const kw = $(this).val().toLowerCase().trim();
        $('#crmRsList .crm-rs-item').each(function() {
            const hay = String($(this).data('search') || '');
            $(this).toggle(kw === '' || hay.indexOf(kw) !== -1);
        });
    });

    // Quick Edit Nilai Opportunity from Dashboard
    $(document).on('click', '.btn-dash-edit-val', function(e) {
        e.preventDefault();
        const $b = $(this);
        const id = $b.data('id'), code = $b.data('code'), produk = $b.data('produk');
        Swal.fire({
            title: `Update Nilai Opportunity ${code}`,
            html: `<div class="text-left small text-muted mb-2">${esc(produk)}</div>
                <label class="small font-weight-bold d-block text-left">Nilai Opportunity (Rp) <span class="text-danger">*</span>:</label>
                <input type="text" inputmode="numeric" id="swalDashOppVal" class="form-control form-control-sm mb-2" value="${fmtRpFromNum($b.data('val'))}" placeholder="Contoh: 500.000.000" autocomplete="off">
                <div class="form-row">
                    <div class="col-4">
                        <label class="small font-weight-bold d-block text-left">Qty:</label>
                        <input type="number" step="0.01" min="0.01" id="swalDashOppQty" class="form-control form-control-sm" value="${Number($b.data('qty') || 1)}">
                    </div>
                    <div class="col-4">
                        <label class="small font-weight-bold d-block text-left">Peluang (%):</label>
                        <input type="number" step="1" min="0" max="100" id="swalDashOppProb" class="form-control form-control-sm" value="${Number($b.data('prob') || 0)}">
                    </div>
                    <div class="col-4">
                        <label class="small font-weight-bold d-block text-left">Exp. Closing:</label>
                        <input type="month" id="swalDashOppExp" class="form-control form-control-sm" value="${$b.data('exp') || ''}">
                    </div>
                </div>
                <label class="small font-weight-bold d-block text-left mt-2">Catatan Perubahan:</label>
                <input type="text" id="swalDashOppReason" class="form-control form-control-sm" placeholder="Opsional">`,
            showCancelButton: true,
            confirmButtonText: 'Simpan Nilai',
            didOpen: () => {
                $('#swalDashOppVal').on('input', function() {
                    const f = fmtRpLive($(this).val());
                    if ($(this).val() !== f) $(this).val(f);
                }).focus();
            },
            preConfirm: () => ({
                opportunity_value: $('#swalDashOppVal').val(),
                qty: $('#swalDashOppQty').val(),
                closing_probability: $('#swalDashOppProb').val(),
                expected_closing_month: $('#swalDashOppExp').val(),
                reason: $('#swalDashOppReason').val()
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

    // Quick Update Next Action Modal
    $(document).on('click', '.btn-open-qna', function(e) {
        e.preventDefault();
        $('#qnaProspectId').val($(this).data('prospect-id') || '');
        $('#qnaOppId').val($(this).data('opp-id') || '');
        $('#qnaText').val($(this).data('text') || '');
        $('#qnaDate').val($(this).data('date') || '');
        $('#modalQuickNextAction').modal('show');
    });

    $('#formQuickNextAction').on('submit', function(e) {
        e.preventDefault();
        $.post('<?= base_url('marketing_dashboard/update_next_action') ?>', $(this).serialize(), function(res) {
            if (res && res.status === 'success') {
                $('#modalQuickNextAction').modal('hide');
                Swal.fire('Berhasil', res.message, 'success').then(() => {
                    const pid = $('#qnaProspectId').val();
                    if (pid) loadCustomerHistory(pid);
                });
            } else {
                Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal memperbarui Next Action.', 'error');
            }
        }, 'json');
    });
});
</script>
