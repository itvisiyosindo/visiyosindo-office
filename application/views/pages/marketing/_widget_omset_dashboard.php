<?php
defined('BASEPATH') or exit('No direct script access allowed');

$wId    = isset($omset_widget_id) && $omset_widget_id !== '' ? $omset_widget_id : 'dashOmsetWidget';
$wTahun = isset($omset_widget_tahun) ? (int) $omset_widget_tahun : (int) date('Y');
$wBulan = isset($omset_widget_bulan) ? (int) $omset_widget_bulan : (int) date('n');
$wTgl   = date('Y-m-d');
$wFrom  = isset($omset_widget_from) ? (string) $omset_widget_from : 'home';
$wUrl   = base_url('omset_marketing' . ($wFrom === 'home' ? '?from=home' : ''));
$bulanNames = [
	1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
	5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
	9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
?>

<style>
	.mpac-wrap {
		background: #ffffff;
		border: 1px solid #e2e8f0;
		border-radius: 18px;
		box-shadow: 0 8px 28px -6px rgba(15, 23, 42, 0.08);
		padding: 18px 20px 16px;
		font-family: 'Plus Jakarta Sans', 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
	}
	.mpac-topbar {
		display: flex; align-items: center; justify-content: space-between;
		flex-wrap: wrap; gap: 12px; padding-bottom: 14px; margin-bottom: 14px;
		border-bottom: 1px solid #eef2f7;
	}
	.mpac-title-icon {
		width: 40px; height: 40px; border-radius: 12px;
		background: linear-gradient(135deg, #1d4ed8 0%, #0ea5e9 100%);
		color: #fff; display: inline-flex; align-items: center; justify-content: center;
		font-size: 18px; flex-shrink: 0;
		box-shadow: 0 4px 12px rgba(29, 78, 216, 0.28);
	}
	.mpac-title { font-size: 16.5px; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.2; }
	.mpac-sub { font-size: 11.5px; color: #64748b; margin-top: 2px; }
	.mpac-live {
		display: inline-flex; align-items: center; gap: 5px;
		font-size: 10.5px; font-weight: 800; letter-spacing: 0.3px;
		color: #059669; background: #ecfdf5; border: 1px solid #a7f3d0;
		padding: 3px 9px; border-radius: 999px;
	}
	.mpac-live-dark {
		display: inline-flex; align-items: center; gap: 5px;
		font-size: 10.5px; font-weight: 700;
		color: #ecfdf5; background: rgba(16, 185, 129, 0.28); border: 1px solid rgba(167, 243, 208, 0.55);
		padding: 2px 9px; border-radius: 999px;
	}
	.mpac-live-dot {
		width: 7px; height: 7px; border-radius: 50%; background: #10b981;
		box-shadow: 0 0 6px #10b981; animation: mpacPulse 1.7s infinite;
	}
	@keyframes mpacPulse {
		0%, 100% { transform: scale(1); opacity: 1; }
		50% { transform: scale(1.4); opacity: 0.5; }
	}
	.mpac-kpi-strip {
		display: grid; grid-template-columns: repeat(5, minmax(0, 1fr));
		gap: 10px; margin-bottom: 16px;
	}
	@media (max-width: 1199px) { .mpac-kpi-strip { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
	@media (max-width: 575px)  { .mpac-kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
	.mpac-kpi {
		display: flex; align-items: center; gap: 10px;
		padding: 11px 12px; border-radius: 12px; border: 1px solid #e2e8f0; background: #f8fafc;
	}
	.mpac-kpi-ic {
		width: 36px; height: 36px; border-radius: 10px;
		display: inline-flex; align-items: center; justify-content: center;
		font-size: 15px; flex-shrink: 0;
	}
	.mpac-kpi-lbl { font-size: 11px; color: #64748b; font-weight: 600; line-height: 1.2; }
	.mpac-kpi-val { font-size: 15px; font-weight: 800; color: #0f172a; line-height: 1.25; margin-top: 2px; }
	.mpac-panel {
		background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px;
		overflow: hidden; height: 100%; display: flex; flex-direction: column;
		box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
	}
	.mpac-panel-head {
		padding: 11px 15px; color: #fff;
		display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;
	}
	.mpac-head-sales { background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 60%, #0ea5e9 100%); }
	.mpac-head-act   { background: linear-gradient(135deg, #4f46e5 0%, #6d28d9 60%, #7c3aed 100%); }
	.mpac-panel-title { font-size: 13.5px; font-weight: 800; letter-spacing: 0.2px; display: flex; align-items: center; gap: 7px; }
	.mpac-panel-body { padding: 13px 15px 14px; flex: 1; display: flex; flex-direction: column; }
	.mpac-ptabs {
		display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px;
		background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 9px; padding: 3px;
		margin-bottom: 12px;
	}
	.mpac-ptab {
		border: none; background: transparent; color: #475569;
		font-size: 11.5px; font-weight: 700; padding: 5px 6px; border-radius: 7px;
		cursor: pointer; transition: all 0.15s ease; text-align: center;
	}
	.mpac-ptab:hover { background: rgba(255, 255, 255, 0.75); color: #0f172a; }
	.mpac-ptab.active-sales { background: #1d4ed8; color: #fff; box-shadow: 0 2px 6px rgba(29, 78, 216, 0.3); }
	.mpac-ptab.active-act   { background: #5b21b6; color: #fff; box-shadow: 0 2px 6px rgba(91, 33, 182, 0.3); }
	.mpac-subhead {
		display: flex; align-items: center; justify-content: space-between;
		gap: 8px; flex-wrap: wrap; margin-bottom: 10px;
	}
	.mpac-podium {
		display: grid; grid-template-columns: repeat(3, minmax(0, 1fr));
		gap: 10px; align-items: end; margin-bottom: 14px;
	}
	@media (max-width: 575px) { .mpac-podium { grid-template-columns: 1fr; } }
	.mpac-pod-card {
		border-radius: 12px; padding: 11px 8px 10px; text-align: center;
		border: 1px solid #e2e8f0; background: #f8fafc; position: relative;
	}
	.mpac-pod-1 {
		background: linear-gradient(180deg, #fffbeb 0%, #fef3c7 100%);
		border-color: #fcd34d; padding-top: 15px; padding-bottom: 13px;
		box-shadow: 0 6px 16px -4px rgba(245, 158, 11, 0.25);
	}
	.mpac-pod-2 { background: linear-gradient(180deg, #f8fafc 0%, #eef2ff 100%); border-color: #cbd5e1; }
	.mpac-pod-3 { background: linear-gradient(180deg, #fff7ed 0%, #ffedd5 100%); border-color: #fdba74; }
	.mpac-pod-rank {
		display: inline-flex; align-items: center; justify-content: center; gap: 3px;
		font-size: 10px; font-weight: 800; padding: 2px 8px; border-radius: 999px; margin-bottom: 6px;
	}
	.mpac-pod-1 .mpac-pod-rank { background: #f59e0b; color: #fff; }
	.mpac-pod-2 .mpac-pod-rank { background: #64748b; color: #fff; }
	.mpac-pod-3 .mpac-pod-rank { background: #ea580c; color: #fff; }
	.mpac-avatar {
		width: 48px; height: 48px; border-radius: 50%; margin: 0 auto 6px;
		display: flex; align-items: center; justify-content: center;
		font-weight: 800; font-size: 15px; color: #fff; overflow: hidden;
		border: 2.5px solid #fff; box-shadow: 0 3px 10px rgba(15, 23, 42, 0.14);
	}
	.mpac-pod-1 .mpac-avatar { width: 56px; height: 56px; font-size: 17px; border-color: #f59e0b; }
	.mpac-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
	.mpac-pod-name {
		font-size: 12px; font-weight: 700; color: #0f172a;
		white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
	}
	.mpac-pod-val { font-size: 13.5px; font-weight: 800; color: #1e3a8a; margin-top: 2px; }
	.mpac-pod-1 .mpac-pod-val { font-size: 14.5px; color: #92400e; }
	.mpac-pod-meta {
		display: inline-block; margin-top: 4px; font-size: 10px; font-weight: 700;
		padding: 2px 7px; border-radius: 999px; background: rgba(255, 255, 255, 0.85); color: #334155;
		border: 1px solid rgba(148, 163, 184, 0.3);
	}
	.mpac-schema-bar {
		display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 11px;
	}
	.mpac-schema-pill {
		font-size: 10.5px; font-weight: 700; padding: 3px 9px; border-radius: 999px;
		display: inline-flex; align-items: center; gap: 4px;
	}
	.mpac-table-wrap { overflow-x: auto; flex: 1; }
	.mpac-table { width: 100%; border-collapse: collapse; font-size: 12px; }
	.mpac-table th {
		background: #f8fafc; color: #475569; font-size: 10.5px; font-weight: 700;
		text-transform: uppercase; letter-spacing: 0.3px; padding: 7px 8px;
		border-bottom: 1px solid #e2e8f0; white-space: nowrap;
	}
	.mpac-table td {
		padding: 7px 8px; border-bottom: 1px solid #f1f5f9; color: #1e293b; vertical-align: middle;
	}
	.mpac-table tbody tr:hover { background: #f8fafc; }
	.mpac-clickable { cursor: pointer; transition: transform 0.14s ease, box-shadow 0.14s ease, background 0.14s ease; }
	.mpac-pod-card.mpac-clickable:hover { transform: translateY(-2px); box-shadow: 0 8px 18px -4px rgba(29, 78, 216, 0.22); }
	.mpac-table tbody tr.mpac-clickable:hover { background: #eff6ff; }
	.mpac-vis-chip {
		display: inline-block; font-size: 9.5px; font-weight: 700; padding: 1px 6px;
		border-radius: 999px; background: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe;
		margin-left: 4px; vertical-align: middle;
	}
	.mpac-modal-backdrop {
		display: none; position: fixed; inset: 0; z-index: 1060;
		background: rgba(15, 23, 42, 0.52); align-items: center; justify-content: center; padding: 16px;
	}
	.mpac-modal-backdrop.show { display: flex; }
	.mpac-modal-box {
		background: #fff; border-radius: 16px; width: 100%; max-width: 780px; max-height: 88vh;
		display: flex; flex-direction: column; overflow: hidden;
		box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.35);
	}
	.mpac-modal-head {
		background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 60%, #0ea5e9 100%);
		color: #fff; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between; gap: 10px;
	}
	.mpac-modal-body { padding: 16px 18px; overflow-y: auto; flex: 1; }
	.mpac-split-grid {
		display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px;
	}
	@media (max-width: 575px) { .mpac-split-grid { grid-template-columns: 1fr; } }
	.mpac-split-card {
		border-radius: 11px; padding: 10px 13px; border: 1px solid #e2e8f0; background: #f8fafc;
	}
	.mpac-empty-alert {
		position: relative; overflow: hidden;
		background: linear-gradient(135deg, #fffbeb 0%, #fff1f2 52%, #fef2f2 100%);
		border: 1.5px dashed #fca5a5; border-radius: 16px;
		padding: 26px 20px 22px; text-align: center; margin: 6px 0;
	}
	.mpac-empty-alert::before,
	.mpac-empty-alert::after {
		content: ""; position: absolute; border-radius: 50%; pointer-events: none; opacity: 0.45;
	}
	.mpac-empty-alert::before {
		width: 96px; height: 96px; top: -28px; left: -24px;
		background: radial-gradient(circle, #fde68a 0%, transparent 70%);
	}
	.mpac-empty-alert::after {
		width: 110px; height: 110px; bottom: -34px; right: -26px;
		background: radial-gradient(circle, #fecdd3 0%, transparent 70%);
	}
	.mpac-empty-alert-icon {
		width: 56px; height: 56px; border-radius: 18px; margin: 0 auto 12px;
		background: linear-gradient(135deg, #f97316 0%, #ef4444 55%, #ec4899 100%);
		color: #fff; display: inline-flex; align-items: center; justify-content: center;
		font-size: 24px; box-shadow: 0 10px 20px -6px rgba(239, 68, 68, 0.45);
		animation: mpacFloat 2.4s ease-in-out infinite;
	}
	@keyframes mpacFloat {
		0%, 100% { transform: translateY(0) rotate(-4deg); }
		50% { transform: translateY(-6px) rotate(4deg); }
	}
	.mpac-empty-alert-title {
		color: #dc2626; font-size: 15px; font-weight: 800; line-height: 1.4; margin: 0 0 4px;
	}
	.mpac-empty-alert-sub {
		color: #b91c1c; font-size: 12.5px; font-weight: 600; line-height: 1.45; margin: 0 0 14px;
	}
	.mpac-empty-chips {
		display: inline-flex; flex-wrap: wrap; justify-content: center; gap: 6px;
	}
	.mpac-empty-chip {
		font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 999px;
		background: #ffffff; color: #b91c1c; border: 1px solid #fecaca;
		box-shadow: 0 2px 6px rgba(220, 38, 38, 0.08);
	}
	.mpac-rank-pill {
		display: inline-flex; align-items: center; gap: 3px;
		font-size: 10.5px; font-weight: 800; padding: 2px 7px; border-radius: 999px;
		background: #f1f5f9; color: #334155; white-space: nowrap;
	}
	.mpac-rank-pill.r1 { background: #fef3c7; color: #b45309; }
	.mpac-rank-pill.r2 { background: #e2e8f0; color: #334155; }
	.mpac-rank-pill.r3 { background: #ffedd5; color: #c2410c; }
	.mpac-bar { height: 5px; border-radius: 999px; background: #e2e8f0; overflow: hidden; margin-top: 3px; min-width: 54px; }
	.mpac-bar-fill { height: 100%; border-radius: 999px; transition: width 0.3s ease; }
	.mpac-comp-bar {
		display: flex; height: 9px; border-radius: 999px; overflow: hidden;
		background: #e2e8f0; margin: 10px 0 6px;
	}
	.mpac-comp-legend {
		display: flex; flex-wrap: wrap; justify-content: space-between; gap: 6px;
		font-size: 11px; color: #475569;
	}
	.mpac-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; margin-right: 4px; }
	.mpac-footer {
		display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;
		gap: 8px; margin-top: 12px; padding-top: 10px; border-top: 1px dashed #e2e8f0;
		font-size: 11px; color: #64748b;
	}
</style>

<div class="mpac-wrap" id="<?= htmlspecialchars($wId) ?>"
     data-tahun="<?= $wTahun ?>" data-bulan="<?= $wBulan ?>" data-tanggal="<?= htmlspecialchars($wTgl) ?>">

	<!-- Top Header -->
	<div class="mpac-topbar">
		<div class="d-flex align-items-center" style="gap: 11px;">
			<span class="mpac-title-icon"><i class="fas fa-chart-bar"></i></span>
			<div>
				<div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
					<h4 class="mpac-title">Marketing Performance &amp; Achievement Center</h4>
					<span class="mpac-live"><span class="mpac-live-dot"></span> REAL-TIME</span>
				</div>
				<div class="mpac-sub mpac-sub-source">Monitoring Top Sales Achievement (2027+: Invoice Accounting, ≤2026: PO Masuk) &amp; Best Performance Activity Acquisition Tim Marketing</div>
			</div>
		</div>
		<div class="d-flex align-items-center flex-wrap" style="gap: 7px;">
			<select class="form-control form-control-sm mpac-flt-bulan" style="width: auto; height: 30px; font-size: 12px; border-radius: 8px;" title="Pilih Bulan">
				<?php foreach ($bulanNames as $mNum => $mName): ?>
					<option value="<?= $mNum ?>" <?= $mNum === $wBulan ? 'selected' : '' ?>><?= $mName ?></option>
				<?php endforeach; ?>
			</select>
			<select class="form-control form-control-sm mpac-flt-tahun" style="width: auto; height: 30px; font-size: 12px; border-radius: 8px;" title="Pilih Tahun">
				<?php for ($y = $wTahun + 1; $y >= 2023; $y--): ?>
					<option value="<?= $y ?>" <?= $y === $wTahun ? 'selected' : '' ?>><?= $y ?></option>
				<?php endfor; ?>
			</select>
			<button type="button" class="btn btn-sm btn-light border mpac-btn-refresh" style="height: 30px; font-size: 12px; border-radius: 8px;" title="Refresh Data">
				<i class="fas fa-sync-alt mr-1"></i>Refresh
			</button>
			<a href="<?= $wUrl ?>" class="btn btn-sm btn-primary font-weight-bold" style="height: 30px; font-size: 12px; border-radius: 8px; line-height: 1.4;">
				Detail Omset <i class="fas fa-arrow-right ml-1" style="font-size: 10px;"></i>
			</a>
		</div>
	</div>

	<!-- 5 Summary KPI Cards -->
	<div class="mpac-kpi-strip">
		<div class="mpac-kpi" style="background: #f0fdf4; border-color: #bbf7d0;">
			<span class="mpac-kpi-ic" style="background: #dcfce7; color: #15803d;"><i class="fas fa-shopping-cart"></i></span>
			<div style="min-width: 0;">
				<div class="mpac-kpi-lbl mpac-kpi-po-val-lbl">Total Nilai PO</div>
				<div class="mpac-kpi-val mpac-kpi-po-val" style="color: #14532d;">Rp 0</div>
			</div>
		</div>
		<div class="mpac-kpi" style="background: #eff6ff; border-color: #bfdbfe;">
			<span class="mpac-kpi-ic" style="background: #dbeafe; color: #1d4ed8;"><i class="fas fa-file-invoice"></i></span>
			<div style="min-width: 0;">
				<div class="mpac-kpi-lbl mpac-kpi-po-cnt-lbl">Total PO</div>
				<div class="mpac-kpi-val mpac-kpi-po-cnt" style="color: #1e3a8a;">0 Transaksi</div>
			</div>
		</div>
		<div class="mpac-kpi" style="background: #fefce8; border-color: #fde68a;">
			<span class="mpac-kpi-ic" style="background: #fef3c7; color: #b45309;"><i class="fas fa-user-plus"></i></span>
			<div style="min-width: 0;">
				<div class="mpac-kpi-lbl">New Prospect</div>
				<div class="mpac-kpi-val mpac-kpi-prospect" style="color: #92400e;">0 Customer</div>
			</div>
		</div>
		<div class="mpac-kpi" style="background: #f5f3ff; border-color: #ddd6fe;">
			<span class="mpac-kpi-ic" style="background: #ede9fe; color: #6d28d9;"><i class="fas fa-file-alt"></i></span>
			<div style="min-width: 0;">
				<div class="mpac-kpi-lbl">Total Penawaran</div>
				<div class="mpac-kpi-val mpac-kpi-penawaran" style="color: #4c1d95;">0 Penawaran</div>
			</div>
		</div>
		<div class="mpac-kpi" style="background: #fdf2f8; border-color: #fbcfe8;">
			<span class="mpac-kpi-ic" style="background: #fce7f3; color: #be185d;"><i class="fas fa-chalkboard-teacher"></i></span>
			<div style="min-width: 0;">
				<div class="mpac-kpi-lbl">Presentasi / Demo</div>
				<div class="mpac-kpi-val mpac-kpi-demo" style="color: #831843;">0 Kegiatan</div>
			</div>
		</div>
	</div>

	<!-- Two Main Panels -->
	<div class="row">
		<!-- LEFT: TOP SALES ACHIEVEMENT -->
		<div class="col-xl-6 col-12 mb-3 mb-xl-0">
			<div class="mpac-panel">
				<div class="mpac-panel-head mpac-head-sales">
					<div class="mpac-panel-title">
						<i class="fas fa-trophy text-warning"></i>
						<span>TOP SALES ACHIEVEMENT</span>
						<small style="font-weight: 500; opacity: 0.9;">(Berdasarkan Nilai PO)</small>
					</div>
					<span class="mpac-live-dark"><span class="mpac-live-dot"></span> Real-time</span>
				</div>
				<div class="mpac-panel-body">
					<div class="mpac-ptabs" data-panel="sales">
						<button type="button" class="mpac-ptab" data-periode="harian">Harian</button>
						<button type="button" class="mpac-ptab" data-periode="mingguan">Mingguan</button>
						<button type="button" class="mpac-ptab active-sales" data-periode="bulanan">Bulanan</button>
						<button type="button" class="mpac-ptab" data-periode="tahunan">Tahunan</button>
					</div>
					<div class="mpac-subhead">
						<span class="font-weight-bold text-dark" style="font-size: 12.5px;">
							Peringkat Marketing &mdash; <span class="mpac-sales-periode-lbl text-primary">Memuat...</span>
						</span>
						<input type="date" class="form-control form-control-sm mpac-sales-date d-none" value="<?= htmlspecialchars($wTgl) ?>" style="width: auto; height: 26px; font-size: 11px;">
					</div>
					<div class="mpac-sales-podium"></div>
					<div class="mpac-table-wrap mpac-sales-table">
						<div class="text-center text-muted py-4" style="font-size: 12px;">
							<i class="fas fa-spinner fa-spin mr-1"></i> Memuat data Top Sales Achievement...
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- RIGHT: BEST PERFORMANCE ACTIVITY ACQUISITION -->
		<div class="col-xl-6 col-12">
			<div class="mpac-panel">
				<div class="mpac-panel-head mpac-head-act">
					<div class="mpac-panel-title">
						<i class="fas fa-bolt text-warning"></i>
						<span>BEST PERFORMANCE ACTIVITY ACQUISITION</span>
					</div>
					<span class="mpac-live-dark"><span class="mpac-live-dot"></span> Real-time</span>
				</div>
				<div class="mpac-panel-body">
					<div class="mpac-ptabs" data-panel="activity">
						<button type="button" class="mpac-ptab" data-periode="harian">Harian</button>
						<button type="button" class="mpac-ptab" data-periode="mingguan">Mingguan</button>
						<button type="button" class="mpac-ptab active-act" data-periode="bulanan">Bulanan</button>
						<button type="button" class="mpac-ptab" data-periode="tahunan">Tahunan</button>
					</div>
					<div class="mpac-subhead">
						<span class="font-weight-bold text-dark" style="font-size: 12.5px;">
							Peringkat Aktivitas Akuisisi &mdash; <span class="mpac-act-periode-lbl" style="color: #5b21b6;">Memuat...</span>
						</span>
						<input type="date" class="form-control form-control-sm mpac-act-date d-none" value="<?= htmlspecialchars($wTgl) ?>" style="width: auto; height: 26px; font-size: 11px;">
					</div>
					<div class="mpac-schema-bar">
						<span class="mpac-schema-pill" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">
							<i class="fas fa-user-plus"></i> New Prospect = 1 Poin
						</span>
						<span class="mpac-schema-pill" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;">
							<i class="fas fa-file-alt"></i> Penawaran = 2 Poin
						</span>
						<span class="mpac-schema-pill" style="background: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe;">
							<i class="fas fa-chalkboard-teacher"></i> Presentasi / Demo = 3 Poin
						</span>
					</div>
					<div class="mpac-act-podium"></div>
					<div class="mpac-table-wrap mpac-act-table">
						<div class="text-center text-muted py-4" style="font-size: 12px;">
							<i class="fas fa-spinner fa-spin mr-1"></i> Memuat data Activity Acquisition...
						</div>
					</div>
					<div class="mpac-act-comp mt-2"></div>
				</div>
			</div>
		</div>
	</div>

	<div class="mpac-footer">
		<span class="mpac-sync-time">Menunggu sinkronisasi realtime...</span>
		<span>Klik nama/podium untuk rincian PO &amp; Visilab &bull; Auto-refresh 60 dtk &bull; <a href="<?= $wUrl ?>" class="text-primary font-weight-bold">Analitik Lengkap &rarr;</a></span>
	</div>
</div>

<!-- Modal Detail Leaderboard Top Sales Achievement -->
<div class="mpac-modal-backdrop" id="<?= htmlspecialchars($wId) ?>_detailModal" role="dialog" aria-modal="true">
	<div class="mpac-modal-box">
		<div class="mpac-modal-head">
			<div>
				<div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
					<h5 class="mb-0 font-weight-bold text-white mpac-md-title">Detail Marketing</h5>
					<span class="badge badge-warning text-dark font-weight-bold mpac-md-rank">RANK 1</span>
				</div>
				<div style="font-size: 11.5px; opacity: 0.9;" class="mpac-md-sub">-</div>
			</div>
			<button type="button" class="btn btn-sm btn-light font-weight-bold mpac-md-close" style="border-radius: 8px;">&times; Tutup</button>
		</div>
		<div class="mpac-modal-body mpac-md-body"></div>
	</div>
</div>

<script>
(function () {
	var initMpac = function () {
		var root = document.getElementById('<?= htmlspecialchars($wId) ?>');
		if (!root || root.getAttribute('data-init') === '1') return;
		root.setAttribute('data-init', '1');

		var baseUrl = "<?= base_url() ?>";
		var lastSalesData = null;
		var detailModal = document.getElementById('<?= htmlspecialchars($wId) ?>_detailModal');
		var state = {
			salesPeriode: 'bulanan',
			actPeriode:   'bulanan',
			tahun:        parseInt(root.getAttribute('data-tahun'), 10) || (new Date()).getFullYear(),
			bulan:        parseInt(root.getAttribute('data-bulan'), 10) || ((new Date()).getMonth() + 1),
			salesTanggal: root.getAttribute('data-tanggal') || '',
			actTanggal:   root.getAttribute('data-tanggal') || ''
		};

		var medals = { 1: '🥇', 2: '🥈', 3: '🥉' };

		function esc(s) {
			return String(s == null ? '' : s)
				.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
		}
		function fmtRp(val) {
			return 'Rp ' + Math.round(Number(val) || 0).toLocaleString('id-ID');
		}
		function fmtCompactRp(val) {
			var n = Number(val) || 0;
			if (n >= 1e9) return 'Rp ' + (n / 1e9).toFixed(2).replace('.', ',') + ' M';
			if (n >= 1e6) return 'Rp ' + (n / 1e6).toFixed(1).replace('.', ',') + ' Jt';
			return 'Rp ' + Math.round(n).toLocaleString('id-ID');
		}
		function avatarHtml(row) {
			if (row.foto_url) {
				return '<div class="mpac-avatar" style="background:#e2e8f0;color:#94a3b8;">' +
					'<img src="' + esc(row.foto_url) + '" alt="' + esc(row.nama) + '" onerror="this.parentNode.innerHTML=\'<i class=\\\'fas fa-user\\\'></i>\';">' +
				'</div>';
			}
			return '<div class="mpac-avatar" style="background:#e2e8f0;color:#94a3b8;"><i class="fas fa-user"></i></div>';
		}

		function renderPodium(container, rows, mode) {
			if (!rows || !rows.length) {
				container.innerHTML = '';
				return;
			}
			// Visual podium order: Rank 2 (left), Rank 1 (center), Rank 3 (right)
			var order = [1, 0, 2];
			var html = '<div class="mpac-podium">';
			order.forEach(function (idx) {
				var r = rows[idx];
				if (!r) {
					html += '<div class="mpac-pod-card" style="opacity:0.45;"><div class="text-muted py-3" style="font-size:11px;">Belum ada data</div></div>';
					return;
				}
				var rank = r.rank || (idx + 1);
				var valTxt = mode === 'sales' ? fmtCompactRp(r.omset) : (r.total_poin + ' Poin');
				var isInvSrc = lastSalesData && lastSalesData.meta && lastSalesData.meta.source === 'invoice';
				var unitLbl = isInvSrc ? 'Inv' : 'PO';
				var metaTxt = mode === 'sales'
					? (r.transaksi + ' ' + unitLbl + ' &bull; ' + (Number(r.pct_kontribusi) || 0).toFixed(1) + '%')
					: ((Number(r.pct_kontribusi) || 0).toFixed(1) + '% &bull; ' + r.presentasi_demo + ' Demo');
				var canDetail = (mode === 'sales' && r.can_view_detail !== false);
				var clickAttr = canDetail
					? (' data-sales-detail="' + esc(r.marketing_id) + '" title="Klik untuk lihat detail PO ' + esc(r.nama) + '"')
					: '';
				var clickCls = canDetail ? ' mpac-clickable' : '';
				html += '<div class="mpac-pod-card mpac-pod-' + rank + clickCls + '"' + clickAttr + '>' +
					'<div class="mpac-pod-rank">' + (medals[rank] || '') + ' RANK ' + rank + '</div>' +
					avatarHtml(r) +
					'<div class="mpac-pod-name" title="' + esc(r.nama) + '">' + esc(r.nama) + '</div>' +
					'<div class="mpac-pod-val" title="' + (mode === 'sales' ? fmtRp(r.omset) : valTxt) + '">' + valTxt + '</div>' +
					'<div class="mpac-pod-meta">' + metaTxt + '</div>' +
				'</div>';
			});
			html += '</div>';
			container.innerHTML = html;
		}

		function openSalesDetail(marketingId) {
			if (!lastSalesData || !detailModal) return;
			var mId = parseInt(marketingId, 10);
			var list = lastSalesData.by_marketing || [];
			var row = null;
			for (var i = 0; i < list.length; i++) {
				if (parseInt(list[i].marketing_id, 10) === mId) { row = list[i]; break; }
			}
			if (!row || row.can_view_detail === false) return;

			var trx = (lastSalesData.transactions || []).filter(function (t) {
				return parseInt(t.marketing_id, 10) === mId;
			});
			var meta = lastSalesData.meta || {};
			detailModal.querySelector('.mpac-md-title').textContent = row.nama || '-';
			var rankEl = detailModal.querySelector('.mpac-md-rank');
			if (Number(row.omset) > 0) {
				rankEl.textContent = row.rank_label || ('RANK ' + (row.rank || '-'));
				rankEl.style.display = '';
			} else {
				rankEl.style.display = 'none';
			}
			detailModal.querySelector('.mpac-md-sub').textContent   = (row.jabatan || row.type_marketing || '') + ' • Periode: ' + (meta.periode_label || '-');

			var regOmset = Number(row.reguler_omset) || 0;
			var regTrx   = Number(row.reguler_transaksi) || 0;
			var visOmset = Number(row.visilab_omset) || 0;
			var visTrx   = Number(row.visilab_transaksi) || 0;
			var showSplit = (mId === 105 || mId === 745 || (regTrx > 0 && visTrx > 0));

			var isInvSrc = meta.source === 'invoice';
			var docNoun  = isInvSrc ? 'Invoice' : 'PO';
			var html = '<div class="row mb-3" style="margin-left:-5px;margin-right:-5px;">' +
				'<div class="col-4 px-1"><div class="mpac-split-card" style="background:#eff6ff;border-color:#bfdbfe;">' +
					'<div style="font-size:10.5px;color:#1d4ed8;font-weight:700;">TOTAL NILAI ' + docNoun.toUpperCase() + '</div>' +
					'<div style="font-size:15px;font-weight:800;color:#1e3a8a;">' + fmtRp(row.omset) + '</div>' +
				'</div></div>' +
				'<div class="col-4 px-1"><div class="mpac-split-card">' +
					'<div style="font-size:10.5px;color:#475569;font-weight:700;">JUMLAH ' + docNoun.toUpperCase() + '</div>' +
					'<div style="font-size:15px;font-weight:800;color:#0f172a;">' + (row.transaksi || 0) + ' Transaksi</div>' +
				'</div></div>' +
				'<div class="col-4 px-1"><div class="mpac-split-card" style="background:#f0fdf4;border-color:#bbf7d0;">' +
					'<div style="font-size:10.5px;color:#15803d;font-weight:700;">ACHIEVEMENT</div>' +
					'<div style="font-size:15px;font-weight:800;color:#14532d;">' + (Number(row.pct_kontribusi) || 0).toFixed(1) + '%' +
						(row.target > 0 ? ' <small style="font-size:11px;">(Target ' + (Number(row.pct_target) || 0).toFixed(1) + '%)</small>' : '') +
					'</div>' +
				'</div></div>' +
			'</div>';

			if (showSplit) {
				html += '<div class="mpac-split-grid">' +
					'<div class="mpac-split-card" style="background:#f8fafc;border-color:#cbd5e1;">' +
						'<div style="font-size:11px;font-weight:700;color:#334155;"><i class="fas fa-briefcase mr-1 text-primary"></i>' + esc(row.nama) + ' (Reguler)</div>' +
						'<div style="font-size:15px;font-weight:800;color:#0f172a;margin-top:3px;">' + fmtRp(regOmset) + '</div>' +
						'<div style="font-size:11px;color:#64748b;">' + regTrx + ' ' + docNoun + '</div>' +
					'</div>' +
					'<div class="mpac-split-card" style="background:#f5f3ff;border-color:#ddd6fe;">' +
						'<div style="font-size:11px;font-weight:700;color:#6d28d9;"><i class="fas fa-flask mr-1"></i>' + esc(row.nama) + ' Visilab</div>' +
						'<div style="font-size:15px;font-weight:800;color:#4c1d95;margin-top:3px;">' + fmtRp(visOmset) + '</div>' +
						'<div style="font-size:11px;color:#6d28d9;">' + visTrx + ' ' + docNoun + '</div>' +
					'</div>' +
				'</div>';
			}

			html += '<div class="font-weight-bold text-dark mb-2" style="font-size:12.5px;">' + (isInvSrc ? 'Rincian Invoice Final' : 'Rincian PO Masuk') + ' (' + trx.length + ')</div>';
			if (!trx.length) {
				html += '<div class="text-center text-muted py-3" style="font-size:12px;">Belum ada transaksi ' + docNoun + ' pada periode ini.</div>';
			} else {
				html += '<div class="table-responsive"><table class="mpac-table"><thead><tr>' +
					'<th>Tanggal</th><th>' + (isInvSrc ? 'No Invoice / PO' : 'No PO / Kode') + '</th><th>Customer</th><th>Kategori</th><th class="text-right">Nilai ' + docNoun + '</th><th>Status</th>' +
				'</tr></thead><tbody>';
				trx.forEach(function (t) {
					var isVis = parseInt(t.is_visilab, 10) === 1 || t.type_marketing === 'Visilab';
					var catBadge = isVis
						? '<span class="mpac-vis-chip" style="margin-left:0;">Visilab</span>'
						: '<span class="badge badge-light border" style="font-size:10px;">Reguler</span>';
					var kodeHtml = t.detail_url
						? '<a href="' + esc(t.detail_url) + '" target="_blank" class="font-weight-bold text-primary">' + esc(t.no_po && t.no_po !== '-' ? t.no_po : t.kode) + '</a>'
						: '<span class="font-weight-bold">' + esc(t.no_po && t.no_po !== '-' ? t.no_po : t.kode) + '</span>';
					html += '<tr>' +
						'<td class="text-nowrap">' + esc(t.tanggal) + '</td>' +
						'<td>' + kodeHtml + '<div class="text-muted" style="font-size:10px;">' + esc(t.kode) + '</div></td>' +
						'<td><div class="font-weight-bold">' + esc(t.customer) + '</div><div class="text-muted" style="font-size:10.5px;">' + esc(t.produk) + '</div></td>' +
						'<td>' + catBadge + '</td>' +
						'<td class="text-right font-weight-bold text-nowrap" style="color:#1e3a8a;">' + fmtRp(t.omset) + '</td>' +
						'<td><span class="badge badge-secondary" style="font-size:10px;">' + esc(t.status) + '</span></td>' +
					'</tr>';
				});
				html += '</tbody></table></div>';
			}

			detailModal.querySelector('.mpac-md-body').innerHTML = html;
			detailModal.classList.add('show');
		}

		function renderSales(d) {
			lastSalesData = d;
			var s = d.summary || {};
			var m = d.meta || {};
			var list = d.by_marketing || [];
			var activeList = list.filter(function (r) { return (Number(r.omset) || 0) > 0; });
			var isInvSrc = m.source === 'invoice';
			root.querySelector('.mpac-sales-periode-lbl').textContent = (m.periode_label || '-') + (isInvSrc ? ' • Invoice' : '');
			root.querySelector('.mpac-kpi-po-val-lbl').textContent    = isInvSrc ? 'Total Omset Invoice' : 'Total Nilai PO';
			root.querySelector('.mpac-kpi-po-cnt-lbl').textContent    = isInvSrc ? 'Total Invoice' : 'Total PO';
			root.querySelector('.mpac-kpi-po-val').textContent        = fmtRp(s.total_omset);
			root.querySelector('.mpac-kpi-po-cnt').textContent        = (s.total_transaksi || 0) + ' Transaksi';
			root.querySelector('.mpac-sync-time').textContent         = 'Update terakhir: ' + (m.server_time || '-');

			var podiumWrap = root.querySelector('.mpac-sales-podium');
			var tblWrap = root.querySelector('.mpac-sales-table');

			if (!activeList.length) {
				podiumWrap.innerHTML = '';
				var isDaily = state.salesPeriode === 'harian';
				var emptyHead = isDaily
					? 'Belum Ada Pencapaian Hari Ini!'
					: 'Belum Ada Pencapaian pada Periode Ini!';
				var emptySub = isDaily
					? 'Segera Tingkatkan Aktivitas dan Raih Target Harian Anda !'
					: 'Segera Tingkatkan Aktivitas dan Raih Target Anda !';
				tblWrap.innerHTML = '<div class="mpac-empty-alert">' +
					'<div class="mpac-empty-alert-icon"><i class="fas fa-rocket"></i></div>' +
					'<p class="mpac-empty-alert-title">🔥 ' + esc(emptyHead) + '</p>' +
					'<p class="mpac-empty-alert-sub">' + esc(emptySub) + ' 🚀</p>' +
					'<div class="mpac-empty-chips">' +
						'<span class="mpac-empty-chip">🎯 Follow Up Prospect</span>' +
						'<span class="mpac-empty-chip">📄 Kirim Penawaran</span>' +
						'<span class="mpac-empty-chip">🏆 Kejar Closing PO!</span>' +
					'</div>' +
				'</div>';
				return;
			}

			renderPodium(podiumWrap, activeList, 'sales');

			var html = '<table class="mpac-table"><thead><tr>' +
				'<th>Rank</th><th>Marketing</th><th class="text-right">' + (isInvSrc ? 'Omset Invoice' : 'Nilai PO') + '</th>' +
				'<th class="text-center">' + (isInvSrc ? 'Inv' : 'PO') + '</th><th class="text-right">Achievement</th>' +
				'</tr></thead><tbody>';
			activeList.slice(0, 10).forEach(function (r) {
				var hasOmset = (Number(r.omset) || 0) > 0;
				var rk = hasOmset ? (r.rank || 0) : 0;
				var rCls = rk > 0 && rk <= 3 ? ('r' + rk) : '';
				var rankHtml = hasOmset
					? '<span class="mpac-rank-pill ' + rCls + '">' + (medals[rk] ? medals[rk] + ' ' : '') + esc(r.rank_label || ('RANK ' + rk)) + '</span>'
					: '<span class="text-muted" style="font-size:11px;">-</span>';
				var pct = Number(r.pct_kontribusi) || 0;
				var tgtBadge = r.target > 0
					? '<div style="font-size:10px;color:#059669;font-weight:700;">Target ' + (Number(r.pct_target) || 0).toFixed(0) + '%</div>'
					: '';
				var visSub = (Number(r.visilab_transaksi) > 0 && Number(r.reguler_transaksi) > 0)
					? '<span class="mpac-vis-chip">Reg ' + r.reguler_transaksi + ' + Vis ' + r.visilab_transaksi + '</span>'
					: (Number(r.visilab_transaksi) > 0 && r.type_marketing !== 'Visilab' ? '<span class="mpac-vis-chip">Visilab</span>' : '');
				var canDetail = (r.can_view_detail !== false);
				var rowAttrs = canDetail
					? (' class="mpac-clickable" data-sales-detail="' + esc(r.marketing_id) + '" title="Klik untuk lihat detail PO ' + esc(r.nama) + '"')
					: '';
				html += '<tr' + rowAttrs + '>' +
					'<td>' + rankHtml + '</td>' +
					'<td><div class="font-weight-bold text-dark">' + esc(r.nama) + visSub + '</div><div class="text-muted" style="font-size:10.5px;">' + esc(r.type_marketing || '-') + '</div></td>' +
					'<td class="text-right font-weight-bold text-nowrap" style="color:#1e3a8a;">' + fmtRp(r.omset) + '</td>' +
					'<td class="text-center font-weight-bold">' + (r.transaksi || 0) + '</td>' +
					'<td class="text-right">' +
						'<div class="font-weight-bold" style="color:#0f172a;">' + pct.toFixed(1) + '%</div>' +
						'<div class="mpac-bar"><div class="mpac-bar-fill" style="width:' + (hasOmset ? Math.min(100, Math.max(3, pct)) : 0) + '%;background:#2563eb;"></div></div>' +
						tgtBadge +
					'</td>' +
				'</tr>';
			});
			html += '</tbody></table>';
			tblWrap.innerHTML = html;
		}

		function renderActivity(d) {
			var s = d.summary || {};
			var m = d.meta || {};
			var list = d.leaderboard || [];
			root.querySelector('.mpac-act-periode-lbl').textContent = m.periode_label || '-';
			root.querySelector('.mpac-kpi-prospect').textContent    = (s.total_prospect || 0) + ' Customer';
			root.querySelector('.mpac-kpi-penawaran').textContent   = (s.total_penawaran || 0) + ' Penawaran';
			root.querySelector('.mpac-kpi-demo').textContent        = (s.total_presentasi_demo || 0) + ' Kegiatan';

			renderPodium(root.querySelector('.mpac-act-podium'), list, 'activity');

			var tblWrap = root.querySelector('.mpac-act-table');
			var compWrap = root.querySelector('.mpac-act-comp');
			if (!list.length) {
				tblWrap.innerHTML = '<div class="text-center text-muted py-4" style="font-size:12px;">Belum ada aktivitas akuisisi pada periode ini.</div>';
				compWrap.innerHTML = '';
				return;
			}
			var html = '<table class="mpac-table"><thead><tr>' +
				'<th>Rank</th><th>Marketing</th>' +
				'<th class="text-center">Prospect<br><small>(1 Poin)</small></th>' +
				'<th class="text-center">Penawaran<br><small>(2 Poin)</small></th>' +
				'<th class="text-center">Pres/Demo<br><small>(3 Poin)</small></th>' +
				'<th class="text-right">Total Poin</th><th class="text-right">%</th>' +
				'</tr></thead><tbody>';
			list.slice(0, 10).forEach(function (r) {
				var rk = r.rank || 0;
				var rCls = rk <= 3 ? ('r' + rk) : '';
				var pct = Number(r.pct_kontribusi) || 0;
				html += '<tr>' +
					'<td><span class="mpac-rank-pill ' + rCls + '">' + (medals[rk] ? medals[rk] + ' ' : '') + esc(r.rank_label || ('RANK ' + rk)) + '</span></td>' +
					'<td><div class="font-weight-bold text-dark">' + esc(r.nama) + '</div></td>' +
					'<td class="text-center"><strong>' + r.prospect + '</strong> <small class="text-muted">(' + r.poin_prospect + ')</small></td>' +
					'<td class="text-center"><strong>' + r.penawaran + '</strong> <small class="text-muted">(' + r.poin_penawaran + ')</small></td>' +
					'<td class="text-center"><strong style="color:#6d28d9;">' + r.presentasi_demo + '</strong> <small class="text-muted">(' + r.poin_presentasi_demo + ')</small></td>' +
					'<td class="text-right font-weight-bold" style="color:#4c1d95;">' + r.total_poin + '</td>' +
					'<td class="text-right font-weight-bold">' + pct.toFixed(1) + '%</td>' +
				'</tr>';
			});
			html += '</tbody></table>';
			tblWrap.innerHTML = html;

			compWrap.innerHTML =
				'<div class="d-flex justify-content-between align-items-center" style="font-size:11.5px;font-weight:700;color:#334155;">' +
					'<span>Komposisi Poin Aktivitas</span>' +
					'<span style="color:#5b21b6;">Total ' + (s.total_poin || 0) + ' Poin</span>' +
				'</div>' +
				'<div class="mpac-comp-bar">' +
					'<div style="width:' + (s.pct_prospect || 0) + '%;background:#10b981;" title="New Prospect"></div>' +
					'<div style="width:' + (s.pct_penawaran || 0) + '%;background:#2563eb;" title="Penawaran"></div>' +
					'<div style="width:' + (s.pct_presentasi_demo || 0) + '%;background:#7c3aed;" title="Presentasi/Demo"></div>' +
				'</div>' +
				'<div class="mpac-comp-legend">' +
					'<span><span class="mpac-dot" style="background:#10b981;"></span>Prospect: <strong>' + (s.total_poin_prospect || 0) + '</strong> (' + (s.pct_prospect || 0) + '%)</span>' +
					'<span><span class="mpac-dot" style="background:#2563eb;"></span>Penawaran: <strong>' + (s.total_poin_penawaran || 0) + '</strong> (' + (s.pct_penawaran || 0) + '%)</span>' +
					'<span><span class="mpac-dot" style="background:#7c3aed;"></span>Pres/Demo: <strong>' + (s.total_poin_presentasi_demo || 0) + '</strong> (' + (s.pct_presentasi_demo || 0) + '%)</span>' +
				'</div>';
		}

		function loadSales() {
			var qs = 'source=auto&marketing_only=1&periode=' + encodeURIComponent(state.salesPeriode) +
				'&tahun=' + encodeURIComponent(state.tahun) +
				'&bulan=' + encodeURIComponent(state.bulan) +
				(state.salesPeriode === 'harian' && state.salesTanggal ? ('&tanggal=' + encodeURIComponent(state.salesTanggal)) : '');
			fetch(baseUrl + 'omset_marketing/data?' + qs, {
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			})
			.then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
			.then(function (res) {
				if (!res || res.status !== 'success' || !res.data) throw new Error('Invalid');
				renderSales(res.data);
			})
			.catch(function () {
				root.querySelector('.mpac-sales-table').innerHTML = '<div class="text-center text-muted py-3" style="font-size:12px;">Gagal memuat data Top Sales Achievement.</div>';
			});
		}

		function loadActivity() {
			var qs = 'periode=' + encodeURIComponent(state.actPeriode) +
				'&tahun=' + encodeURIComponent(state.tahun) +
				'&bulan=' + encodeURIComponent(state.bulan) +
				(state.actPeriode === 'harian' && state.actTanggal ? ('&tanggal=' + encodeURIComponent(state.actTanggal)) : '');
			fetch(baseUrl + 'omset_marketing/activity_data?' + qs, {
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			})
			.then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
			.then(function (res) {
				if (!res || res.status !== 'success' || !res.data) throw new Error('Invalid');
				renderActivity(res.data);
			})
			.catch(function () {
				root.querySelector('.mpac-act-table').innerHTML = '<div class="text-center text-muted py-3" style="font-size:12px;">Gagal memuat data Activity Acquisition.</div>';
			});
		}

		root.querySelectorAll('.mpac-ptabs').forEach(function (group) {
			var panel = group.getAttribute('data-panel');
			var activeCls = panel === 'sales' ? 'active-sales' : 'active-act';
			group.querySelectorAll('.mpac-ptab').forEach(function (btn) {
				btn.addEventListener('click', function () {
					group.querySelectorAll('.mpac-ptab').forEach(function (b) { b.classList.remove(activeCls); });
					btn.classList.add(activeCls);
					var p = btn.getAttribute('data-periode');
					if (panel === 'sales') {
						state.salesPeriode = p;
						root.querySelector('.mpac-sales-date').classList.toggle('d-none', p !== 'harian');
						loadSales();
					} else {
						state.actPeriode = p;
						root.querySelector('.mpac-act-date').classList.toggle('d-none', p !== 'harian');
						loadActivity();
					}
				});
			});
		});

		root.querySelector('.mpac-flt-bulan').addEventListener('change', function (e) {
			state.bulan = parseInt(e.target.value, 10) || state.bulan;
			loadSales();
			loadActivity();
		});
		root.querySelector('.mpac-flt-tahun').addEventListener('change', function (e) {
			state.tahun = parseInt(e.target.value, 10) || state.tahun;
			loadSales();
			loadActivity();
		});
		root.querySelector('.mpac-sales-date').addEventListener('change', function (e) {
			state.salesTanggal = e.target.value;
			loadSales();
		});
		root.querySelector('.mpac-act-date').addEventListener('change', function (e) {
			state.actTanggal = e.target.value;
			loadActivity();
		});
		root.querySelector('.mpac-btn-refresh').addEventListener('click', function () {
			loadSales();
			loadActivity();
		});

		root.addEventListener('click', function (e) {
			var trigger = e.target.closest('[data-sales-detail]');
			if (trigger) {
				openSalesDetail(trigger.getAttribute('data-sales-detail'));
			}
		});
		if (detailModal) {
			detailModal.addEventListener('click', function (e) {
				if (e.target === detailModal || e.target.closest('.mpac-md-close')) {
					detailModal.classList.remove('show');
				}
			});
			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' && detailModal.classList.contains('show')) {
					detailModal.classList.remove('show');
				}
			});
		}

		loadSales();
		loadActivity();
		setInterval(function () {
			if (!document.hidden) {
				loadSales();
				loadActivity();
			}
		}, 60000);
	};

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initMpac);
	} else {
		initMpac();
	}
})();
</script>
