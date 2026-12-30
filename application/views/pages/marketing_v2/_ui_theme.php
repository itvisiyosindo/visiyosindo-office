<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Shared modern UI theme & quick sub-navigation bar for all marketing_v2 views.
 * Scoped under `.mkt-v2` so styles never leak to other pages.
 */
$mktSeg1 = strtolower((string)$this->uri->segment(1));
$mktSeg2 = strtolower((string)$this->uri->segment(2));
$mktHeroIcon  = isset($mkt_hero_icon) ? $mkt_hero_icon : 'fas fa-project-diagram';
$mktHeroBadge = isset($mkt_hero_badge) ? $mkt_hero_badge : 'Sistem Marketing Terintegrasi';
$mktCanConfig = function_exists('isAdmin') && (isAdmin() || isHrd() || isEksekutif());
?>

<style>
.mkt-v2 {
    font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    color: #1e293b;
    padding-bottom: 24px;
}

/* Hero Header */
.mkt-v2-hero {
    background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 58%, #0284c7 100%);
    color: #fff;
    border-radius: 16px;
    padding: 22px 26px 18px;
    margin-bottom: 18px;
    box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14);
    position: relative;
    overflow: hidden;
}
.mkt-v2-hero::after {
    content: '';
    position: absolute;
    right: -40px;
    top: -40px;
    width: 220px;
    height: 220px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(56, 189, 248, 0.22) 0%, rgba(56, 189, 248, 0) 70%);
    pointer-events: none;
}
.mkt-v2-hero-title {
    font-size: 1.35rem;
    font-weight: 800;
    color: #fff;
    margin: 0;
    letter-spacing: -0.01em;
}
.mkt-v2-hero-desc {
    font-size: 0.82rem;
    color: #cbd5e1;
    margin-top: 4px;
}
.mkt-v2-hero-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.22);
    color: #e0f2fe;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.3px;
}

/* Quick Sub-Navigation */
.mkt-v2-subnav {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid rgba(255, 255, 255, 0.14);
}
.mkt-v2-subnav a {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 13px;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 600;
    color: #e2e8f0;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.12);
    text-decoration: none !important;
    transition: all 0.16s ease;
}
.mkt-v2-subnav a:hover {
    background: rgba(255, 255, 255, 0.18);
    color: #fff;
    transform: translateY(-1px);
}
.mkt-v2-subnav a.active {
    background: #fff;
    color: #0f172a;
    border-color: #fff;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.18);
}

/* Cards */
.mkt-v2 .card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    margin-bottom: 18px;
}
.mkt-v2 .card-header {
    background: #fff !important;
    border-bottom: 1px solid #edf2f7;
    border-radius: 14px 14px 0 0 !important;
    padding: 14px 18px;
}
.mkt-v2 .card-body {
    padding: 18px 20px;
}

/* Stat / KPI Cards */
.mkt-v2 .mkt-stat-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 16px 18px;
    height: 100%;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    transition: transform 0.18s ease, box-shadow 0.18s ease;
    position: relative;
    overflow: hidden;
}
.mkt-v2 .mkt-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.07);
}
.mkt-v2 .mkt-stat-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}
.mkt-v2 .mkt-stat-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.45px;
    color: #64748b;
    margin-bottom: 6px;
}
.mkt-v2 .mkt-stat-value {
    font-size: 1.3rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.2;
    font-variant-numeric: tabular-nums;
}
.mkt-v2 .mkt-stat-sub {
    font-size: 12px;
    color: #64748b;
    margin-top: 6px;
}
.mkt-v2 .mkt-stat-icon {
    width: 40px;
    height: 40px;
    border-radius: 11px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}
.mkt-v2 .mkt-ic-blue   { background: #eff6ff; color: #2563eb; }
.mkt-v2 .mkt-ic-green  { background: #ecfdf5; color: #059669; }
.mkt-v2 .mkt-ic-amber  { background: #fffbeb; color: #d97706; }
.mkt-v2 .mkt-ic-purple { background: #f5f3ff; color: #7c3aed; }
.mkt-v2 .mkt-ic-red    { background: #fef2f2; color: #dc2626; }

/* Pill Tabs */
.mkt-v2 .card-header-tabs {
    border-bottom: none;
    margin: 0;
    gap: 6px;
    flex-wrap: wrap;
    padding-bottom: 12px !important;
}
.mkt-v2 .card-header-tabs .nav-link {
    border: 1px solid transparent !important;
    border-radius: 10px !important;
    padding: 8px 14px;
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    background: #f1f5f9;
    transition: all 0.15s ease;
}
.mkt-v2 .card-header-tabs .nav-link:hover {
    background: #e2e8f0;
    color: #0f172a;
}
.mkt-v2 .card-header-tabs .nav-link.active {
    background: #1d4ed8 !important;
    color: #fff !important;
    box-shadow: 0 4px 12px rgba(29, 78, 216, 0.25);
}

/* Tables */
.mkt-v2 .table-responsive {
    border-radius: 10px;
}
.mkt-v2 .table {
    margin-bottom: 0;
    border-color: #e2e8f0;
    font-variant-numeric: tabular-nums;
}
.mkt-v2 .table thead th {
    background: #f8fafc !important;
    color: #475569 !important;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    padding: 10px 12px;
    border-bottom: 2px solid #e2e8f0 !important;
    border-top: none !important;
    white-space: nowrap;
}
.mkt-v2 .table tbody td {
    padding: 10px 12px;
    vertical-align: middle;
    font-size: 13px;
    color: #1e293b;
    border-color: #eef2f6;
}
.mkt-v2 .table-hover tbody tr:hover {
    background-color: #f8fafc;
}
.mkt-v2 .table-danger, .mkt-v2 .table-danger > td {
    background-color: #fef2f2 !important;
}
.mkt-v2 code {
    background: #f1f5f9;
    color: #1d4ed8;
    padding: 2px 7px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}

/* Soft Pastel Badges */
.mkt-v2 .badge {
    font-weight: 700;
    font-size: 11px;
    padding: 4px 9px;
    border-radius: 999px;
    letter-spacing: 0.2px;
}
.mkt-v2 .badge-success   { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
.mkt-v2 .badge-primary   { background: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe; }
.mkt-v2 .badge-info      { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
.mkt-v2 .badge-warning   { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
.mkt-v2 .badge-danger    { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
.mkt-v2 .badge-secondary { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
.mkt-v2 .badge-dark      { background: #e2e8f0; color: #0f172a; border: 1px solid #cbd5e1; }
.mkt-v2 .badge-light     { background: #f8fafc; color: #334155; }

/* Filter & Form Controls */
.mkt-v2 .form-control, .mkt-v2 .custom-select {
    border-radius: 8px;
    border-color: #cbd5e1;
    font-size: 13px;
    color: #0f172a;
}
.mkt-v2 .form-control:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.14);
}
.mkt-v2 .btn {
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.14s ease;
}
.mkt-v2 .btn-xs {
    padding: 3px 8px;
    font-size: 11.5px;
    border-radius: 6px;
}
/* Netralisir aturan global Surat (.card-body .text-right > .btn { color:#fff; border:none }) di includes_css.php */
.mkt-v2 .card-body .text-right > .btn,
.mkt-v2 .card-body .text-right > a.btn,
.mkt-v2 .card-body .text-right > button.btn {
    cursor: pointer !important;
    box-shadow: none !important;
}
.mkt-v2 .card-body .text-right > .btn.btn-xs {
    padding: 3px 8px !important;
    font-size: 11.5px !important;
    border-radius: 6px !important;
}
.mkt-v2 .card-body .text-right > .btn-light {
    background-color: #f1f5f9 !important;
    color: #334155 !important;
    border: 1px solid #cbd5e1 !important;
}
.mkt-v2 .card-body .text-right > .btn-light:hover {
    background-color: #e2e8f0 !important;
    color: #0f172a !important;
}
.mkt-v2 .card-body .text-right > .btn-outline-primary {
    background-color: #ffffff !important;
    color: #1d4ed8 !important;
    border: 1px solid #2563eb !important;
}
.mkt-v2 .card-body .text-right > .btn-outline-primary:hover {
    background-color: #2563eb !important;
    color: #ffffff !important;
}
.mkt-v2 .card-body .text-right > .btn-outline-danger {
    background-color: #ffffff !important;
    color: #dc2626 !important;
    border: 1px solid #dc2626 !important;
}
.mkt-v2 .card-body .text-right > .btn-outline-danger:hover {
    background-color: #dc2626 !important;
    color: #ffffff !important;
}
.mkt-v2 .card-body .text-right > .btn-outline-secondary {
    background-color: #ffffff !important;
    color: #475569 !important;
    border: 1px solid #94a3b8 !important;
}
.mkt-v2 .card-body .text-right > .btn-outline-info {
    background-color: #ffffff !important;
    color: #0284c7 !important;
    border: 1px solid #0284c7 !important;
}
.mkt-v2 .card-body .text-right > .btn-outline-success {
    background-color: #ffffff !important;
    color: #16a34a !important;
    border: 1px solid #16a34a !important;
}

/* Alerts */
.mkt-v2 .alert {
    border-radius: 12px;
    border: 1px solid transparent;
    font-size: 13px;
}
.mkt-v2 .alert-warning { background: #fffbeb; border-color: #fde68a; color: #92400e; }
.mkt-v2 .alert-success { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
.mkt-v2 .alert-danger  { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
.mkt-v2 .alert-light   { background: #f8fafc; border-color: #e2e8f0; color: #334155; }

/* Modals */
.mkt-v2 .modal-content {
    border: none;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.22);
}
.mkt-v2 .modal-header {
    padding: 15px 20px;
    border-bottom: 1px solid rgba(0, 0, 0, 0.06);
}
.mkt-v2 .modal-body {
    padding: 20px;
}
.mkt-v2 .modal-footer {
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    padding: 12px 20px;
}

/* Section Title Helper */
.mkt-v2 .mkt-sec-title {
    font-size: 0.92rem;
    font-weight: 800;
    color: #0f172a;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
}
</style>

<div class="mkt-v2">
    <div class="mkt-v2-hero">
        <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
            <div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                    <h4 class="mkt-v2-hero-title"><i class="<?= htmlspecialchars($mktHeroIcon) ?> mr-2"></i><?= htmlspecialchars($page_title) ?></h4>
                    <span class="mkt-v2-hero-pill"><?= htmlspecialchars($mktHeroBadge) ?></span>
                </div>
                <div class="mkt-v2-hero-desc"><?= htmlspecialchars($page_desc) ?></div>
            </div>
        </div>
        <nav class="mkt-v2-subnav" aria-label="Navigasi Marketing CRM">
            <a href="<?= base_url('marketing_dashboard') ?>" class="<?= ($mktSeg1 === 'marketing_dashboard' && $mktSeg2 !== 'kpi') ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i> Dashboard Marketing
            </a>
            <a href="<?= base_url('marketing_plan') ?>" class="<?= ($mktSeg1 === 'marketing_plan' && $mktSeg2 !== 'daily') ? 'active' : '' ?>">
                <i class="fas fa-calendar-week"></i> Weekly Plan &amp; Transfer
            </a>
            <a href="<?= base_url('marketing_plan/daily') ?>" class="<?= ($mktSeg1 === 'marketing_plan' && $mktSeg2 === 'daily') ? 'active' : '' ?>">
                <i class="fas fa-clipboard-check"></i> Daily Activity &amp; Verifikasi
            </a>
            <a href="<?= base_url('marketing_pipeline/funnel') ?>" class="<?= ($mktSeg1 === 'marketing_pipeline' && $mktSeg2 === 'funnel') ? 'active' : '' ?>">
                <i class="fas fa-history"></i> Data Funnel
            </a>
            <a href="<?= base_url('marketing_pipeline') ?>" class="<?= ($mktSeg1 === 'marketing_pipeline' && $mktSeg2 !== 'funnel') ? 'active' : '' ?>">
                <i class="fas fa-funnel-dollar"></i> Opportunity &amp; Pipeline
            </a>
            <a href="<?= base_url('marketing_dashboard/kpi') ?>" class="<?= ($mktSeg1 === 'marketing_dashboard' && $mktSeg2 === 'kpi') ? 'active' : '' ?>">
                <i class="fas fa-award"></i> Target &amp; KPI
            </a>
            <a href="<?= base_url('pengajuan_demo') ?>" class="<?= $mktSeg1 === 'pengajuan_demo' ? 'active' : '' ?>">
                <i class="fas fa-chalkboard-teacher"></i> Presentasi / Demo
            </a>
            <?php if ($mktCanConfig): ?>
            <a href="<?= base_url('marketing_config') ?>" class="<?= $mktSeg1 === 'marketing_config' ? 'active' : '' ?>">
                <i class="fas fa-sliders-h"></i> Master Konfigurasi
            </a>
            <?php endif; ?>
        </nav>
    </div>
