<header class="page-header">
	<h2><i class="icons icon-list"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
	</div>
</header>

<?php
// Helper function untuk mencegah division by zero
if (!function_exists('safe_divide')) {
    function safe_divide($numerator, $denominator, $default = 0) {
        return ($denominator != 0) ? ($numerator / $denominator) : $default;
    }
}
?>

<style>
    /* Kepegawaian Executive Dashboard Custom Styles */
    .dash-banner {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        border-radius: 12px;
        color: #ffffff;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.12);
        padding: 18px 22px;
        margin-bottom: 20px;
    }

    .dash-banner-icon {
        width: 48px;
        height: 48px;
        background: rgba(59, 130, 246, 0.2);
        border: 1px solid rgba(59, 130, 246, 0.35);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        color: #60a5fa;
        margin-right: 14px;
        flex-shrink: 0;
    }

    .kpi-card {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.04), 0 1px 2px 0 rgba(0, 0, 0, 0.02);
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        position: relative;
        overflow: hidden;
    }

    .kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.06), 0 4px 6px -2px rgba(0, 0, 0, 0.03);
        border-color: #cbd5e1;
    }

    .kpi-icon-box {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }

    .dashboard-panel-card {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        margin-bottom: 24px;
        overflow: hidden;
    }

    .dashboard-panel-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 14px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .dashboard-panel-title {
        font-size: 15px;
        font-weight: 700;
        color: #1e293b;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Modern Clean Table Styling */
    .table-rekap-modern {
        border-collapse: separate !important;
        border-spacing: 0 !important;
        width: 100% !important;
        margin-bottom: 0 !important;
    }

    .table-rekap-modern thead th {
        background-color: #f1f5f9 !important;
        color: #334155 !important;
        font-size: 11.5px !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.3px !important;
        padding: 10px 8px !important;
        border: 1px solid #e2e8f0 !important;
        text-align: center !important;
        vertical-align: middle !important;
    }

    .table-rekap-modern tbody td {
        font-size: 12.5px !important;
        color: #1e293b !important;
        padding: 8px 10px !important;
        border: 1px solid #e2e8f0 !important;
        vertical-align: middle !important;
        transition: background-color 0.15s ease;
    }

    .table-rekap-modern tbody tr:nth-child(even) td {
        background-color: #f8fafc !important;
    }

    .table-rekap-modern tbody tr:hover td {
        background-color: #eff6ff !important;
    }

    .score-badge {
        font-weight: 600;
        display: inline-block;
        padding: 2px 6px;
        border-radius: 4px;
        font-size: 12px;
    }
</style>

<div class="row">
<?php
// Hitung data agregat untuk chart analitik kepegawaian
$chart_labels = [];
$chart_scores_lap = [];
$chart_scores_penc = [];

if (!empty($data_mingguan)) {
    $w_num = 1;
    foreach ($data_mingguan as $minggu) {
        $p_parts = explode(' s/d ', $minggu['periode']);
        $short_p = isset($p_parts[0]) ? date('d/m', strtotime($p_parts[0])) : 'M' . $w_num;
        $chart_labels[] = 'Minggu ' . $w_num . ' (' . $short_p . ')';

        $total_lap = 0;
        $total_pen = 0;
        $total_penc = 0;
        $cnt_emp = 0;

        if (!empty($list_pengguna)) {
            foreach ($list_pengguna as $p) {
                $pid = $p->pengguna_id;
                if (isset($minggu['nilai_laporan_adm'][$pid])) {
                    $total_lap += (float)$minggu['nilai_laporan_adm'][$pid];
                    $total_pen += (float)$minggu['nilai_penilaianumum_adm'][$pid];
                    $total_penc += (float)$minggu['nilai_pencapaian_adm'][$pid];
                    $cnt_emp++;
                }
            }
        }
        $avg_lap = $cnt_emp > 0 ? round($total_lap / $cnt_emp, 2) : 0;
        $avg_pen = $cnt_emp > 0 ? round($total_pen / $cnt_emp, 2) : 0;
        $avg_penc = $cnt_emp > 0 ? round($total_penc / $cnt_emp, 2) : 0;
        $avg_combined = round(($avg_lap + $avg_pen) / 2, 2);

        $chart_scores_lap[] = $avg_combined;
        $chart_scores_penc[] = $avg_penc;
        $w_num++;
    }
}
$total_karyawan_lap = !empty($list_pengguna) ? count($list_pengguna) : 0;
$total_hadir = isset($present[0]->total) ? (int)$present[0]->total : 0;
$total_izin = isset($izin[0]->total) ? (int)$izin[0]->total : 0;
$total_sakit = isset($sakit[0]->total) ? (int)$sakit[0]->total : 0;
$total_cuti = isset($cuti[0]->total) ? (int)$cuti[0]->total : 0;
$total_tercatat_hari_ini = $total_hadir + $total_izin + $total_sakit + $total_cuti;
$total_karyawan_aktif = isset($total_karyawan_aktif_absen) && $total_karyawan_aktif_absen > 0
    ? max((int)$total_karyawan_aktif_absen, $total_karyawan_lap, $total_tercatat_hari_ini)
    : max($total_karyawan_lap, $total_tercatat_hari_ini);
$total_absen_lainnya = max(0, $total_karyawan_aktif - $total_tercatat_hari_ini);
$rate_kehadiran = $total_karyawan_aktif > 0 ? min(100, round(($total_hadir / $total_karyawan_aktif) * 100, 1)) : 0;
?>

	<!-- 1. Executive Top Banner Overview -->
	<div class="col-12">
		<div class="dash-banner">
			<div class="row align-items-center">
				<div class="col-lg-7 col-12 mb-3 mb-lg-0">
					<div class="d-flex align-items-center">
						<div class="dash-banner-icon">
							<i class="fas fa-users-cog"></i>
						</div>
						<div>
							<h3 style="font-size: 17px; font-weight: 700; color: #ffffff; margin: 0 0 4px 0;">Executive Overview & Analytics Kepegawaian</h3>
							<p style="font-size: 12px; color: #94a3b8; margin: 0; line-height: 1.4;">Monitoring kehadiran harian real-time, performa SDM, dan rekapitulasi nilai kerja PT Visi Yosindo Medikal.</p>
						</div>
					</div>
				</div>
				<div class="col-lg-5 col-12 text-lg-right">
					<div class="d-inline-flex flex-wrap align-items-center justify-content-start justify-content-lg-end" style="gap: 8px;">
						<span class="badge" style="background: rgba(16, 185, 129, 0.15); border: 1px solid #10b981; color: #34d399; font-weight: 600; padding: 6px 12px; border-radius: 9999px; font-size: 12px;">
							<i class="fas fa-calendar-day mr-1"></i> <?= date('d M Y') ?>
						</span>
						<a href="<?= base_url('sasaran_mutu') ?>" class="btn btn-sm btn-warning text-dark font-weight-bold" style="font-size: 12px; padding: 5px 12px; border-radius: 6px;">
							<i class="fas fa-bullseye mr-1"></i> Sasaran Mutu
						</a>
						<a href="<?= base_url('audit/kinerja') ?>" class="btn btn-sm btn-primary" style="font-size: 12px; font-weight: 600; padding: 5px 12px; border-radius: 6px;">
							<i class="fas fa-user-check mr-1"></i> Audit Kinerja
						</a>
						<a href="<?= base_url('audit/keuangan') ?>" class="btn btn-sm btn-success" style="font-size: 12px; font-weight: 600; padding: 5px 12px; border-radius: 6px;">
							<i class="fas fa-file-invoice-dollar mr-1"></i> Audit Keuangan
						</a>
						<?php if (isAdmin() || isHrd() || isGa()) { ?>
							<a href="<?= base_url('dashboard_kepegawaian/sisa_cuti_karyawan') ?>" class="btn btn-sm btn-info" style="font-size: 12px; font-weight: 600; padding: 5px 12px; border-radius: 6px;">
								<i class="fas fa-calendar-check mr-1"></i> Sisa Cuti
							</a>
						<?php } ?>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- 2. Four Key Performance Indicator (KPI) Cards -->
	<div class="col-xl-3 col-sm-6 mb-3">
		<a href="javascript:;" id="btn-show-karyawan-aktif" style="text-decoration: none; color: inherit;">
			<div class="kpi-card h-100" style="cursor: pointer;">
				<div class="card-body p-3">
					<div class="d-flex justify-content-between align-items-center">
						<div>
							<span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Karyawan Aktif</span>
							<h3 style="font-size: 26px; font-weight: 800; color: #0f172a; margin: 4px 0 2px 0;"><?= $total_karyawan_aktif ?></h3>
							<span style="font-size: 11.5px; color: #10b981; font-weight: 600;"><i class="fas fa-check-circle mr-1"></i> Terdaftar Aktif</span>
						</div>
						<div class="kpi-icon-box" style="background: #eff6ff; color: #2563eb;">
							<i class="fas fa-users"></i>
						</div>
					</div>
				</div>
			</div>
		</a>
	</div>

	<div class="col-xl-3 col-sm-6 mb-3">
		<a href="javascript:;" id="btn-show-hadir" style="text-decoration: none; color: inherit;">
			<div class="kpi-card h-100" style="cursor: pointer;">
				<div class="card-body p-3">
					<div class="d-flex justify-content-between align-items-center">
						<div>
							<span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Hadir Hari Ini</span>
							<h3 style="font-size: 26px; font-weight: 800; color: #047857; margin: 4px 0 2px 0;"><?= $total_hadir ?></h3>
							<span style="font-size: 11.5px; color: #2563eb; font-weight: 600;"><i class="fas fa-chart-line mr-1"></i> <?= $rate_kehadiran ?>% Kehadiran</span>
						</div>
						<div class="kpi-icon-box" style="background: #ecfdf5; color: #10b981;">
							<i class="fas fa-user-check"></i>
						</div>
					</div>
				</div>
			</div>
		</a>
	</div>

	<div class="col-xl-3 col-sm-6 mb-3">
		<a href="javascript:;" id="btn-show-izin" style="text-decoration: none; color: inherit;">
			<div class="kpi-card h-100" style="cursor: pointer;">
				<div class="card-body p-3">
					<div class="d-flex justify-content-between align-items-center">
						<div>
							<span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Izin & Sakit</span>
							<h3 style="font-size: 26px; font-weight: 800; color: #b45309; margin: 4px 0 2px 0;"><?= $total_izin + $total_sakit ?></h3>
							<span style="font-size: 11.5px; color: #64748b; font-weight: 500;">
								<span class="text-warning font-weight-bold mr-1"><?= $total_izin ?> Izin</span> &bull; 
								<span class="text-info font-weight-bold ml-1"><?= $total_sakit ?> Sakit</span>
							</span>
						</div>
						<div class="kpi-icon-box" style="background: #fffbeb; color: #f59e0b;">
							<i class="fas fa-user-clock"></i>
						</div>
					</div>
				</div>
			</div>
		</a>
	</div>

	<div class="col-xl-3 col-sm-6 mb-3">
		<a href="javascript:;" id="btn-show-cuti" style="text-decoration: none; color: inherit;">
			<div class="kpi-card h-100" style="cursor: pointer;">
				<div class="card-body p-3">
					<div class="d-flex justify-content-between align-items-center">
						<div>
							<span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Sedang Cuti</span>
							<h3 style="font-size: 26px; font-weight: 800; color: #b91c1c; margin: 4px 0 2px 0;"><?= $total_cuti ?></h3>
							<span style="font-size: 11.5px; color: #ef4444; font-weight: 600;"><i class="fas fa-calendar-times mr-1"></i> Klik rincian cuti</span>
						</div>
						<div class="kpi-icon-box" style="background: #fef2f2; color: #ef4444;">
							<i class="fas fa-calendar-day"></i>
						</div>
					</div>
				</div>
			</div>
		</a>
	</div>

	<!-- 3. Visual Charts (Kinerja SDM Mingguan berdampingan dengan Dashboard Omzet Harian Marketing) -->
	<div class="col-lg-6 mb-4">
		<div class="dashboard-panel-card h-100">
			<div class="dashboard-panel-header">
				<h5 class="dashboard-panel-title">
					<i class="fas fa-chart-line text-primary"></i> Rata-rata Skor Kinerja SDM Mingguan (<?= $bulanIni ?>)
				</h5>
				<span class="badge" style="background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; font-size: 11px; font-weight: 600; padding: 4px 8px;">
					Laporan vs Pencapaian
				</span>
			</div>
			<div class="card-body p-3">
				<div style="height: 265px; position: relative;">
					<canvas id="kepegawaianTrendChart"></canvas>
				</div>
			</div>
		</div>
	</div>

	<?php
	$omz = isset($omzet_summary) ? $omzet_summary : [];
	$omz_harian      = (float)($omz['omzet_harian'] ?? 0);
	$omz_target_hr   = (float)($omz['target_harian'] ?? 0);
	$omz_bulanan     = (float)($omz['omzet_bulanan'] ?? 0);
	$omz_target_bln  = (float)($omz['target_bulanan'] ?? 0);
	$omz_ach_bln     = (float)($omz['achievement_bulanan_pct'] ?? 0);
	$omz_ytd         = (float)($omz['omzet_ytd'] ?? 0);
	$omz_inv_cnt     = (int)($omz['invoice_count_bulan'] ?? 0);
	$omz_draft_cnt   = (int)($omz['draft_count_bulan'] ?? 0);
	$omz_last_sync   = !empty($omz['last_invoice_at']) ? date('d M Y H:i', strtotime($omz['last_invoice_at'])) : 'Belum ada invoice POSTED';
	$omz_daily_series = !empty($omz['daily_series']) ? $omz['daily_series'] : [];
	$omz_chart_labels = array_map(function($d) { return $d['label']; }, $omz_daily_series);
	$omz_chart_values = array_map(function($d) { return $d['omzet']; }, $omz_daily_series);
	$omz_chart_target = array_map(function($d) { return $d['target_harian']; }, $omz_daily_series);
	?>
	<div class="col-lg-6 mb-4">
		<div class="dashboard-panel-card h-100">
			<div class="dashboard-panel-header d-flex flex-wrap align-items-center justify-content-between">
				<h5 class="dashboard-panel-title">
					<i class="fas fa-file-invoice-dollar text-success"></i> Dashboard Omzet Harian (<?= $bulanIni ?>)
				</h5>
				<div class="d-flex align-items-center" style="gap: 6px;">
					<span class="badge" style="background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; font-size: 11px; font-weight: 600; padding: 4px 8px;" title="Sumber: Faktur Penjualan Accounting (POSTED)">
						Faktur Penjualan • <?= $omz_inv_cnt ?> Inv
					</span>
					<a href="<?= base_url('marketing_target/dashboard?tahun=' . (int)($omz['tahun'] ?? date('Y')) . '&bulan=' . sprintf('%02d', (int)($omz['bulan'] ?? date('m')))) ?>" class="btn btn-xs btn-outline-primary" style="font-size: 11px; padding: 2px 8px; border-radius: 6px;">
						Detail <i class="fas fa-arrow-right ml-1"></i>
					</a>
				</div>
			</div>
			<div class="card-body p-3">
				<div class="row mb-2" style="margin-left: -4px; margin-right: -4px;">
					<div class="col-4 px-1">
						<div class="p-2 rounded" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
							<div style="font-size: 10.5px; color: #166534; font-weight: 600;">Omzet Hari Ini</div>
							<div style="font-size: 13px; color: #14532d; font-weight: 800;">Rp <?= rupiah($omz_harian) ?: '0' ?></div>
							<div style="font-size: 10px; color: #4d7c0f;">Target/hr: Rp <?= rupiah($omz_target_hr) ?: '0' ?></div>
						</div>
					</div>
					<div class="col-4 px-1">
						<div class="p-2 rounded" style="background: #eff6ff; border: 1px solid #bfdbfe;">
							<div style="font-size: 10.5px; color: #1e40af; font-weight: 600;">Omzet Bulan Ini</div>
							<div style="font-size: 13px; color: #1e3a8a; font-weight: 800;">Rp <?= rupiah($omz_bulanan) ?: '0' ?></div>
							<div style="font-size: 10px; color: #2563eb; font-weight: 700;">Ach: <?= number_format($omz_ach_bln, 1) ?>% / Rp <?= rupiah($omz_target_bln) ?: '0' ?></div>
						</div>
					</div>
					<div class="col-4 px-1">
						<div class="p-2 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
							<div style="font-size: 10.5px; color: #475569; font-weight: 600;">Omzet YTD <?= (int)($omz['tahun'] ?? date('Y')) ?></div>
							<div style="font-size: 13px; color: #0f172a; font-weight: 800;">Rp <?= rupiah($omz_ytd) ?: '0' ?></div>
							<div style="font-size: 10px; color: #64748b;" title="Update terakhir Faktur Penjualan POSTED">
								<?= $omz_draft_cnt > 0 ? ($omz_draft_cnt . ' draft belum post') : $omz_last_sync ?>
							</div>
						</div>
					</div>
				</div>
				<div style="height: 185px; position: relative;">
					<canvas id="kepegawaianOmzetHarianChart"></canvas>
				</div>
			</div>
		</div>
	</div>

	<div class="col-12 mb-4">
		<div class="dashboard-panel-card">
			<div class="dashboard-panel-header">
				<h5 class="dashboard-panel-title">
					<i class="fas fa-chart-pie text-success"></i> Status Absensi Hari Ini
				</h5>
				<span class="badge" style="background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; font-size: 11px; font-weight: 600; padding: 4px 8px;">
					Live Real-time
				</span>
			</div>
			<div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-center" style="gap: 24px;">
				<div style="height: 145px; width: 145px; position: relative;">
					<canvas id="kepegawaianAttendanceChart"></canvas>
				</div>
				<div class="d-flex justify-content-center flex-wrap" style="gap: 14px; font-size: 12px; font-weight: 600;">
					<span style="color: #047857;"><i class="fas fa-circle" style="color: #10b981;"></i> Hadir (<?= $total_hadir ?>)</span>
					<span style="color: #b45309;"><i class="fas fa-circle" style="color: #f59e0b;"></i> Izin (<?= $total_izin ?>)</span>
					<span style="color: #0369a1;"><i class="fas fa-circle" style="color: #0ea5e9;"></i> Sakit (<?= $total_sakit ?>)</span>
					<span style="color: #b91c1c;"><i class="fas fa-circle" style="color: #ef4444;"></i> Cuti (<?= $total_cuti ?>)</span>
				</div>
			</div>
		</div>
	</div>

  <?php if (sessPenggunaId()=='1' || sessPenggunaId()=='54' || sessPenggunaId()=='69' || sessPenggunaId()=='744' || sessPenggunaId()=='58') { ?>

	<!-- 4. Section Rekap Nilai Karyawan Mingguan (Admin/HR) -->
	<div class="col-12 mb-4">
		<div class="dashboard-panel-card">
			<div class="dashboard-panel-header">
				<h5 class="dashboard-panel-title">
					<i class="fas fa-clipboard-list text-info"></i> Rekapitulasi Nilai & Evaluasi Karyawan (<?= $bulanIni ?>)
				</h5>
				<div>
					<form method="get" class="d-inline-flex align-items-center gap-2 m-0">
						<div class="input-group input-group-sm" style="width: 170px;">
							<div class="input-group-prepend">
								<span class="input-group-text bg-white" style="border-right: none;"><i class="far fa-calendar-alt text-muted"></i></span>
							</div>
							<input type="text" name="bulan"
								data-plugin-datepicker
								data-plugin-options='{"orientation": "bottom", "format": "yyyy-mm", "minViewMode": "months"}'
								class="form-control form-control-sm"
								id="filter_bulan"
								style="border-left: none; font-weight: 600;"
								placeholder="Pilih Bulan"
								value="<?= isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m') ?>"
								required>
						</div>
						<button type="submit" class="btn btn-sm btn-primary ml-2">
							<i class="fa fa-filter mr-1"></i> Filter
						</button>
					</form>
				</div>
			</div>
			<div class="card-body p-0">
				<div class="table-responsive">
					<table class="table table-rekap-modern">
						<thead>
							<tr>
								<th rowspan="3" style="width: 45px;">No</th>
								<th rowspan="3" style="min-width: 170px; text-align: left !important; padding-left: 14px !important;">Nama Karyawan</th>
								<th colspan="3" style="background: #f8fafc; color: #334155; border-bottom: 1px solid #cbd5e1 !important;">
									<i class="fas fa-calendar-check mr-1 text-primary"></i> Rekap Absensi (<?= $bulanIni ?>)
								</th>
								<th colspan="<?= count($data_mingguan) * 4 ?>" style="background: #e2e8f0; color: #1e293b;">Periode Penilaian Mingguan</th>
							</tr>
							<tr>
								<th rowspan="2" style="font-size: 11px; background: #faf5ff; color: #7e22ce; width: 65px; border-bottom: 1px solid #cbd5e1 !important;" title="Total Izin pada bulan <?= $bulanIni ?>">
									<i class="fas fa-calendar-times mr-1"></i> Izin
								</th>
								<th rowspan="2" style="font-size: 11px; background: #fffbeb; color: #b45309; width: 65px; border-bottom: 1px solid #cbd5e1 !important;" title="Total Cuti pada bulan <?= $bulanIni ?>">
									<i class="fas fa-user-clock mr-1"></i> Cuti
								</th>
								<th rowspan="2" style="font-size: 11px; background: #fff1f2; color: #be123c; width: 65px; border-bottom: 1px solid #cbd5e1 !important;" title="Total Sakit pada bulan <?= $bulanIni ?>">
									<i class="fas fa-procedures mr-1"></i> Sakit
								</th>
								<?php foreach ($data_mingguan as $minggu): ?>
									<th colspan="4" style="background: #f1f5f9; color: #0284c7; font-size: 11px;"><?= $minggu['periode'] ?></th>
								<?php endforeach; ?>
							</tr>
							<tr>
								<?php foreach ($data_mingguan as $minggu): ?>
									<th style="font-size: 10.5px;">Laporan</th>
									<th style="font-size: 10.5px;">Penilaian Umum</th>
									<th style="font-size: 10.5px; background: #e0f2fe; color: #0369a1;">Rata-rata</th>
									<th style="font-size: 10.5px; background: #ecfdf5; color: #047857;">Pencapaian</th>
								<?php endforeach; ?>
							</tr>
						</thead>
						<tbody>
							<?php $no = 1; foreach ($list_pengguna as $pengguna): 
								$rekap_user = $rekap_absensi[$pengguna->pengguna_id] ?? [];
								$jml_izin  = $rekap_user['izin']['total'] ?? 0;
								$tgl_izin  = $rekap_user['izin']['dates'] ?? '';
								$jml_cuti  = $rekap_user['cuti']['total'] ?? 0;
								$tgl_cuti  = $rekap_user['cuti']['dates'] ?? '';
								$jml_sakit = $rekap_user['sakit']['total'] ?? 0;
								$tgl_sakit = $rekap_user['sakit']['dates'] ?? '';
							?>
								<tr>
									<td style="text-align: center; font-weight: 600; color: #64748b;"><?= $no++ ?></td>
									<td style="font-weight: 600; color: #0f172a; padding-left: 14px !important;"><?= $pengguna->nama ?></td>
									<td style="text-align:center; background-color: rgba(250, 245, 255, 0.4);">
										<?php if ($jml_izin > 0): ?>
											<span class="badge badge-pill" style="background: #f3e8ff; color: #7e22ce; font-weight: 700; font-size: 11px; padding: 3px 8px;" title="Tgl: <?= $tgl_izin ?>" data-toggle="tooltip">
												<?= $jml_izin ?> hr
											</span>
										<?php else: ?>
											<span class="text-muted" style="font-size: 11px;">0</span>
										<?php endif; ?>
									</td>
									<td style="text-align:center; background-color: rgba(255, 251, 235, 0.4);">
										<?php if ($jml_cuti > 0): ?>
											<span class="badge badge-pill" style="background: #fef3c7; color: #b45309; font-weight: 700; font-size: 11px; padding: 3px 8px;" title="Tgl: <?= $tgl_cuti ?>" data-toggle="tooltip">
												<?= $jml_cuti ?> hr
											</span>
										<?php else: ?>
											<span class="text-muted" style="font-size: 11px;">0</span>
										<?php endif; ?>
									</td>
									<td style="text-align:center; background-color: rgba(255, 241, 242, 0.4);">
										<?php if ($jml_sakit > 0): ?>
											<span class="badge badge-pill" style="background: #ffe4e6; color: #be123c; font-weight: 700; font-size: 11px; padding: 3px 8px;" title="Tgl: <?= $tgl_sakit ?>" data-toggle="tooltip">
												<?= $jml_sakit ?> hr
											</span>
										<?php else: ?>
											<span class="text-muted" style="font-size: 11px;">0</span>
										<?php endif; ?>
									</td>
									<?php foreach ($data_mingguan as $minggu): 
										$v_lap = $minggu['nilai_laporan_adm'][$pengguna->pengguna_id] ?? '-';
										$v_pen = $minggu['nilai_penilaianumum_adm'][$pengguna->pengguna_id] ?? '-';
										$v_avg = $minggu['rata_lap_adms'][$pengguna->pengguna_id] ?? '-';
										$v_penc = $minggu['nilai_pencapaian_adm'][$pengguna->pengguna_id] ?? '-';
									?>
										<td style="text-align:center;"><?= $v_lap ?></td>
										<td style="text-align:center;"><?= $v_pen ?></td>
										<td style="text-align:center; font-weight: 700; color: #0284c7; background-color: rgba(224, 242, 254, 0.4);"><?= $v_avg ?></td>
										<td style="text-align:center; font-weight: 700; color: #059669; background-color: rgba(236, 253, 245, 0.4);"><?= $v_penc ?></td>
									<?php endforeach; ?>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>

	<!-- 5. Section Log Aktivitas (Admin/HR) -->
	<div class="col-12 mb-4">
		<div class="dashboard-panel-card">
			<div class="dashboard-panel-header">
				<h5 class="dashboard-panel-title">
					<i class="fas fa-history text-secondary"></i> Log Aktivitas Pengguna & Audit Kepegawaian
				</h5>
				<div class="d-inline-flex align-items-center gap-2">
					<small class="text-muted mr-1 font-weight-bold">Filter Bulan:</small>
					<div class="input-group input-group-sm" style="width: 150px;">
						<div class="input-group-prepend">
							<span class="input-group-text bg-white" style="border-right: none;"><i class="far fa-calendar-alt text-muted"></i></span>
						</div>
						<input type="text" data-plugin-datepicker data-plugin-options='{"orientation": "bottom", "format": "yyyy-mm", "minViewMode": "months"}' class="form-control form-control-sm" id="filter_month" placeholder="Pilih Bulan" style="border-left: none;" required>
					</div>
				</div>
			</div>
			<div class="card-body p-3">
				<div class="table-responsive">
					<table class="table table-striped table-sm table-bordered table-hover" id="kt_table_1" style="width: 100%;">
						<thead>
							<tr>
								<th style="width: 50px;"> # </th>
								<th> Pengguna</th>
								<th> Aksi </th>
								<th> Keterangan </th>
								<th> Tanggal </th>
							</tr>
						</thead>
					</table>
				</div>
			</div>
		</div>
	</div>

	<?php } else { ?>

		<!----- Selain Admin ----->

		<div class="col-md-12">
			<div class="text-center">
				 <!--<h4>Nilai Anda Priode Tanggal <strong> <?= $startDate ?> </strong> sampai <strong> <?= $endDate ?> </strong></h4>-->
			</div>
			<div class="card-body">
				<form method="get">
						<div class="form-row d-flex align-items-end">
								<div class="col-md-2">
										<small>Pilih Bulan:</small>
										<div class="input-group">
												<div class="input-group-prepend">
														<span class="input-group-text"><i class="fa fa-calendar"></i></span>
												</div>
												<input type="text" name="bulan"
															data-plugin-datepicker
															data-plugin-options='{"orientation": "bottom", "format": "yyyy-mm", "minViewMode": "months"}'
															class="form-control"
															id="filter_bulan"
															placeholder="Pilih Bulan"
															value="<?= isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m') ?>"
															required>
										</div>
								</div>

								<div class="col-auto">
										<button type="submit" class="btn btn-outline-secondary"><i class="fa fa-filter"></i> Filter</button>
								</div>
						</div>
				</form>

	</br>

			<div class="card-body">
						<strong class="fw-bold text-dark">Nama &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;&nbsp;  : <?= $getUser[0]->nama ?></strong>
						<br><strong class="fw-bold text-dark">NPP &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;    : <?= $getUser[0]->no_pegawai ?></strong>
						<br><strong class="fw-bold text-dark">Jabatan &nbsp; &nbsp; &nbsp;      : <?= $getUser[0]->jabatan ?></strong>
						<?php 
							$my_rekap = $rekap_absensi[$getUser[0]->pengguna_id] ?? [];
							$my_izin  = $my_rekap['izin']['total'] ?? 0;
							$my_tgl_izin = $my_rekap['izin']['dates'] ?? '';
							$my_cuti  = $my_rekap['cuti']['total'] ?? 0;
							$my_tgl_cuti = $my_rekap['cuti']['dates'] ?? '';
							$my_sakit = $my_rekap['sakit']['total'] ?? 0;
							$my_tgl_sakit = $my_rekap['sakit']['dates'] ?? '';
						?>
						<div class="mt-2 mb-2 d-flex align-items-center gap-2 flex-wrap">
							<span class="badge badge-pill py-1 px-3" style="background: #f3e8ff; color: #7e22ce; font-size: 11.5px;" title="Tgl: <?= $my_tgl_izin ?>">
								<i class="fas fa-calendar-times mr-1"></i> Izin: <strong><?= $my_izin ?> hr</strong>
							</span>
							<span class="badge badge-pill py-1 px-3" style="background: #fef3c7; color: #b45309; font-size: 11.5px;" title="Tgl: <?= $my_tgl_cuti ?>">
								<i class="fas fa-user-clock mr-1"></i> Cuti: <strong><?= $my_cuti ?> hr</strong>
							</span>
							<span class="badge badge-pill py-1 px-3" style="background: #ffe4e6; color: #be123c; font-size: 11.5px;" title="Tgl: <?= $my_tgl_sakit ?>">
								<i class="fas fa-procedures mr-1"></i> Sakit: <strong><?= $my_sakit ?> hr</strong>
							</span>
						</div>
						<br>
						<table class="table table-bordered">
								<thead class="table-dark text-center">
										<tr>
												<th>No</th>
												<th>Periode</th>
												<th>Nilai Laporan</th>
												<th>Nilai Pencapaian</th>
												<th>Total</th>
										</tr>
								</thead>
								<tbody class="text-center">
										<?php $no = 1; foreach ($data_mingguan as $minggu): ?>
												<tr>
														<td><?= $no++ ?></td>
														<td><?= $minggu['periode'] ?></td>
														<td><?= number_format($minggu['nilai_laporan'], 2) ?></td>
														<td><?= number_format($minggu['nilai_pencapaian'], 2) ?></td>
														<td><?= number_format(($minggu['nilai_laporan'] + $minggu['nilai_pencapaian']) / 2, 2) ?></td>
												</tr>
										<?php endforeach; ?>
								</tbody>
						</table>


						<!--<br><strong class="fw-bold text-dark">Rata-rata Nilai Laporan Minggu Ini : <?= $nilai_week ? number_format($nilai_week, 2) : 0 ?> </strong>
						<br><strong class="fw-bold text-dark">Rata-rata Nilai Pencapaian Minggu Ini : <?= $nilai_pencapaian_week ? number_format($nilai_pencapaian_week, 2) : 0 ?> </strong>-->
						
			</div>

			</br>
				<div class="card-body">
					<h4>Rata-Rata Nilai Anda pada Bulan <strong> <?= $bulanIni ?> </strong> </h4>
					<table class="table table-bordered">
							<thead class="table-dark text-center">
									<tr>
											<th>No</th>
											<th>Nama</th>
											<th>Bobot</th>
											<th>Nilai</th>
											<th>Nilai x Bobot</th>
									</tr>
							</thead>
							<tbody class="text-center">
								<?php
									$nilai_laporan  = $rata_nilai ? number_format($rata_nilai, 2) : 0;
									$kehadiran			= $total_kehadiran ? $total_kehadiran : 0;
									$hariKerja 			= $getHariKerja ? $getHariKerja->total_hari_kerja : 0;
									$testProduct		= $getTest ? $getTest->nilai : 0;
									$pencapaianAkhir = $rata_nilai_pencapaian ? number_format($rata_nilai_pencapaian, 2) : 0;


									//Total
									$Total_nilai_laporan  = $nilai_laporan*25/100;
									$Total_SP  						= $nilaiSp*20/100;
									
									// Menggunakan safe_divide untuk mencegah division by zero
									$persentase_kehadiran = safe_divide($kehadiran, $hariKerja, 0);
									$Total_kehadiran = ($persentase_kehadiran * 100/100) * 10/100;
									
									$Total_testProduct		= $testProduct*20/100;
									$Total_pencapaianAkhir = $pencapaianAkhir*25/100;

									$Total_all = $Total_nilai_laporan + $Total_kehadiran + $Total_testProduct + $Total_pencapaianAkhir + $Total_SP ;

								?>
											<tr>
													<td>1</td>
													<td style="text-align:left;">Nilai Evaluasi adalah skor akhir/Rata-rata dari laporan penilaian mingguan</td>
													<td>25%</td>
													<td><?= $nilai_laporan ?></td>
													<td><?= number_format($Total_nilai_laporan, 2) ?></td>
											</tr>
											<tr>
													<td>2</td>
													<td style="text-align:left;">Bobot Riwayat SP : </br>
															- Tidak ada SP= 100 </br>
															- SP 1= 80 </br>
															- SP2= 60 </br>
															- SP3= 20
													</td>
													<td>20%</td>
													<td><?= $s_peringatan ?></td>
													<td><?= number_format($Total_SP, 2) ?></td>
											</tr>
											<tr>
													<td>3</td>
													<td style="text-align:left;">Rumus Penilaian Absensi </br>
															(Total Kehadiran / Total Hari Kerja) * 100% </br>
													</td>
													<td>10%</td>
													<td><?= $kehadiran ?> Hari / <?= $hariKerja ?> Hari</td>
													<td><?= number_format($Total_kehadiran, 2) ?></td>
											</tr>
											<tr>
													<td>4</td>
													<td style="text-align:left;">Rata-rata Test Product Knowledge</td>
													<td>20%</td>
													<td><?= $testProduct ?></td>
													<td><?= number_format($Total_testProduct, 2) ?></td>
											</tr>
											<tr>
													<td>5</td>
													<td style="text-align:left;">Pencapaian Akhir</td>
													<td>25%</td>
													<td><?= $pencapaianAkhir ?></td>
													<td><?= number_format($Total_pencapaianAkhir, 2) ?></td>
											</tr>
											<tr class="fw-bold bg-light">
												<td colspan="4" class="text-end"><strong>Total</strong></td>
												<td><strong><?= number_format($Total_all, 2) ?></strong></td>
											</tr>
							</tbody>
					</table>

					<!--	<strong class="fw-bold text-dark">Nama &nbsp; &nbsp; &nbsp; &nbsp; : <?= $getSP->nama ?></strong>
						<br><strong class="fw-bold text-dark">NPP &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;    : <?= $getSP->kode ?></strong>
						<br><strong class="fw-bold text-dark">Sisa Masa SP : <?=  $sisa_masa ? $sisa_masa : 0 ?>  bulan</strong>
						<br><strong class="fw-bold text-dark">Tes Bulan Ini : <?= $getTest ? $getTest->nilai : 0 ?> </strong>
						<br><strong class="fw-bold text-dark">Kehadiran Bulan Ini : <?= $total_kehadiran ? $total_kehadiran : 0 ?> </strong>
						<br><strong class="fw-bold text-dark">Hari Kerja Bulan Ini : <?= $getHariKerja ? $getHariKerja->total_hari_kerja : 0 ?> </strong>
						<br><strong class="fw-bold text-dark">Rata-rata Nilai Laporan Bulan Ini : <?= $rata_nilai ? number_format($rata_nilai, 2) : 0 ?> </strong>
						<br><strong class="fw-bold text-dark">Rata-rata Nilai Pencapaian Bulan Ini : <?= $rata_nilai_pencapaian ? number_format($rata_nilai_pencapaian, 2) : 0 ?> </strong>-->
						
				</div>
				
			</div>
		</div>
		<div class="col-md-6">
			<div class="text-center">
				<h2>Log Aktivitas Anda</h2>
			</div>
			<div class="card-body">
				<div class="row form-group col-md-4">
					<small>Filter By Month:</small>
					<div class="input-group">
						<div class="input-group-prepend"><span class="input-group-text"><i class="fa fa-calendar"></i></span></div>
						<input type="text" data-plugin-datepicker data-plugin-options='{"orientation": "bottom", "format": "yyyy-mm", "minViewMode": "months"}' class="form-control" id="filter_month" placeholder="Pilih Bulan" required data-plugin-datepicker>
					</div>
				</div>
				<div class="table-responsive">
					<table class="table table-striped table-sm table-bordered table-hover" id="kt_table_1">
						<thead>
							<tr>
								<th> # </th>
								<th> Pengguna</th>
								<th> Aksi </th>
								<th> Keterangan </th>
								<th> Tanggal </th>
							</tr>
						</thead>
					</table>
				</div>
			</div>
		</div>
		<div class="col-md-6">
			<div class="text-center">
				<h2>&nbsp;</h2>
			</div>
			<?php if (isHrd() || isAdmin()) { ?>
				<div class="card card-modern">
					<a href="javascript:;" id="btn-show-hadir">
						<div class="card-body py-4">
							<div class="row align-items-center">
								<div class="col-6 col-md-4">
									<h3 class="text-4-1 my-0"></h3>
									<strong class="text-6 text-color-dark"><?= $present[0]->total ?></strong>
								</div>
								<div class="col-6 col-md-4 border border-top-0 border-end-0 border-bottom-0 border-color-light-grey py-3">
									<h3 class="text-4-1 text-color-success line-height-2 my-0">Karyawan <strong>Hadir &uarr;</strong></h3>

								</div>
								<div class="col-md-4 text-left text-md-right pe-md-4 mt-4 mt-md-0">
									<i class="bx bx-user icon icon-inline icon-xl bg-primary rounded-circle text-color-light"></i>
								</div>
							</div>
						</div>
					</a>
				</div>


				<div class="card card-modern">
					<a href="javascript:;" id="btn-show-izin">
						<div class="card-body py-4">
							<div class="row align-items-center">
								<div class="col-6 col-md-4">
									<h3 class="text-4-1 my-0"></h3>
									<strong class="text-6 text-color-dark"><?= $izin[0]->total ?></strong>
								</div>
								<div class="col-6 col-md-4 border border-top-0 border-end-0 border-bottom-0 border-color-light-grey py-3">
									<h3 class="text-4-1 text-color-danger line-height-2 my-0">Karyawan <strong>Izin &darr;</strong></h3>

								</div>
								<div class="col-md-4 text-left text-md-right pe-md-4 mt-4 mt-md-0">
									<i class="bx bx-user icon icon-inline icon-xl bg-primary rounded-circle text-color-light"></i>
								</div>
							</div>
						</div>
					</a>
				</div>


				<div class="card card-modern">
					<a href="javascript:;" id="btn-show-cuti">
						<div class="card-body py-4">
							<div class="row align-items-center">
								<div class="col-6 col-md-4">
									<h3 class="text-4-1 my-0"></h3>
									<strong class="text-6 text-color-dark"><?= $cuti[0]->total ?></strong>
								</div>
								<div class="col-6 col-md-4 border border-top-0 border-end-0 border-bottom-0 border-color-light-grey py-3">
									<h3 class="text-4-1 text-color-danger line-height-2 my-0">Karyawan <strong>Cuti &darr;</strong></h3>

								</div>
								<div class="col-md-4 text-left text-md-right pe-md-4 mt-4 mt-md-0">
									<i class="bx bx-user icon icon-inline icon-xl bg-primary rounded-circle text-color-light"></i>
								</div>
							</div>
						</div>
					</a>
				</div>
				<div class="card card-modern">
					<a href="javascript:;" id="btn-show-sakit">
						<div class="card-body py-4">
							<div class="row align-items-center">
								<div class="col-6 col-md-4">
									<h3 class="text-4-1 my-0"></h3>
									<strong class="text-6 text-color-dark"><?= $sakit[0]->total ?></strong>
								</div>
								<div class="col-6 col-md-4 border border-top-0 border-end-0 border-bottom-0 border-color-light-grey py-3">
									<h3 class="text-4-1 text-color-danger line-height-2 my-0">Karyawan <strong>Sakit &darr;</strong></h3>

								</div>
								<div class="col-md-4 text-left text-md-right pe-md-4 mt-4 mt-md-0">
									<i class="bx bx-user icon icon-inline icon-xl bg-primary rounded-circle text-color-light"></i>
								</div>
							</div>
						</div>
					</a>
				</div>
			<?php } else { ?>
				<img style="width: 100%;height: 75vh" src="<?= base_url('/assets/img/gedung.jpg') ?>" alt="">

			<?php } ?>


			<!-- <br><br><br> -->
		</div>
		<?php } ?>

</div>


<style>
    /* Modal Dialog Resizable & Wide Layout */
    .modal-kepegawaian .modal-dialog {
        max-width: 820px !important;
        width: 90% !important;
        margin: 2rem auto !important;
    }
    .modal-kepegawaian .modal-content {
        border-radius: 12px !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25), 0 10px 10px -5px rgba(0, 0, 0, 0.1) !important;
        resize: both !important;
        overflow: hidden !important;
        min-width: 480px !important;
        min-height: 350px !important;
        max-width: 96vw !important;
    }
    .modal-kepegawaian .modal-header {
        background: #1e293b !important;
        color: #ffffff !important;
        padding: 14px 20px !important;
        border-bottom: 1px solid #334155 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
    }
    .modal-kepegawaian .modal-header h5 {
        font-size: 15px !important;
        font-weight: 700 !important;
        color: #ffffff !important;
        margin: 0 !important;
        display: flex !important;
        align-items: center !important;
        gap: 8px !important;
    }
    .modal-kepegawaian .modal-header .close {
        color: #ffffff !important;
        opacity: 0.85 !important;
        font-size: 24px !important;
        line-height: 1 !important;
        padding: 0 !important;
        margin: 0 !important;
        background: transparent !important;
        border: none !important;
        text-shadow: none !important;
        cursor: pointer !important;
    }
    .modal-kepegawaian .modal-header .close:hover {
        opacity: 1 !important;
        color: #ef4444 !important;
    }
    .modal-kepegawaian .modal-body {
        padding: 18px 20px !important;
        overflow-x: hidden !important;
        box-sizing: border-box !important;
    }
    .modal-kepegawaian .dataTables_wrapper {
        width: 100% !important;
        box-sizing: border-box !important;
        padding: 0 !important;
        margin: 0 !important;
        clear: both !important;
    }
    .modal-kepegawaian .dataTables_wrapper .row {
        margin-left: 0 !important;
        margin-right: 0 !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
    .modal-kepegawaian .dataTables_wrapper .row > [class*="col-"] {
        padding-left: 0 !important;
        padding-right: 0 !important;
        box-sizing: border-box !important;
    }
    .modal-kepegawaian .dataTables_wrapper .dataTables_length {
        float: none !important;
        margin-bottom: 12px !important;
        display: inline-flex !important;
        align-items: center !important;
    }
    .modal-kepegawaian .dataTables_wrapper .dataTables_filter {
        float: none !important;
        text-align: right !important;
        margin-bottom: 12px !important;
        margin-right: 0 !important;
        padding-right: 0 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: flex-end !important;
        width: 100% !important;
    }
    .modal-kepegawaian .dataTables_wrapper .dataTables_filter label {
        margin: 0 !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        font-size: 12.5px !important;
        color: #475569 !important;
        font-weight: 500 !important;
        gap: 6px !important;
        white-space: nowrap !important;
        max-width: 100% !important;
    }
    .modal-kepegawaian .dataTables_wrapper .dataTables_filter input {
        display: inline-block !important;
        width: 170px !important;
        min-width: 120px !important;
        max-width: 100% !important;
        margin: 0 0 0 6px !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 6px !important;
        padding: 4px 10px !important;
        font-size: 12.5px !important;
        height: 32px !important;
        box-sizing: border-box !important;
        background-color: #ffffff !important;
    }
    .modal-kepegawaian .dataTables_wrapper .dataTables_filter input:focus {
        border-color: #2563eb !important;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15) !important;
    }
    .modal-kepegawaian .dataTables_wrapper .dataTables_length select {
        border: 1px solid #cbd5e1 !important;
        border-radius: 6px !important;
        padding: 4px 8px !important;
        font-size: 12.5px !important;
        height: 32px !important;
        box-sizing: border-box !important;
    }
    .modal-kepegawaian .dataTables_wrapper .dataTables_info {
        font-size: 12px !important;
        color: #64748b !important;
        padding-top: 8px !important;
    }
    .modal-kepegawaian .dataTables_wrapper .dataTables_paginate {
        padding-top: 6px !important;
        margin: 0 !important;
        display: flex !important;
        justify-content: flex-end !important;
    }
    .modal-kepegawaian table.dataTable {
        width: 100% !important;
        margin-top: 6px !important;
        margin-bottom: 12px !important;
        border-collapse: collapse !important;
    }
    .modal-kepegawaian .modal-footer {
        background: #f8fafc !important;
        border-top: 1px solid #e2e8f0 !important;
        padding: 10px 20px !important;
    }
</style>

<!-- Modal Karyawan Aktif -->
<div id="main-modal-karyawan-aktif" class="modal fade modal-kepegawaian" data-backdrop="static" data-keyboard="false" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5><i class="fas fa-users text-primary"></i> Daftar Karyawan Aktif (<?= $total_karyawan_aktif ?> Orang)</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<table id="myTableAktif" class="table table-striped table-sm table-bordered table-hover w-100">
					<thead class="bg-light">
						<tr>
							<th style="width: 50px; text-align: center;">#</th>
							<th>Nama Karyawan</th>
							<th>Jabatan</th>
						</tr>
					</thead>
					<tbody>
						<?php
						$x = 1;
						$list_modal_aktif = !empty($daftar_karyawan_aktif) ? $daftar_karyawan_aktif : (!empty($list_pengguna) ? $list_pengguna : []);
						foreach ($list_modal_aktif as $row) { ?>
							<tr>
								<td style="text-align: center; font-weight: 600; color: #64748b;"><?= $x++ ?></td>
								<td style="font-weight: 600; color: #0f172a;"><?= $row->nama ?></td>
								<td style="color: #475569; font-size: 12.5px;"><?= !empty($row->jabatan) ? $row->jabatan : '-' ?></td>
							</tr>
						<?php } ?>
					</tbody>
				</table>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Tutup</button>
			</div>
		</div>
	</div>
</div>

<!-- Modal Karyawan Hadir -->
<div id="main-modal-hadir" class="modal fade modal-kepegawaian" data-backdrop="static" data-keyboard="false" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5><i class="fas fa-user-check text-success"></i> Data Karyawan Hadir Hari Ini</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<table id="myTable" class="table table-striped table-sm table-bordered table-hover w-100">
					<thead class="bg-light">
						<tr>
							<th style="width: 50px; text-align: center;">#</th>
							<th>Nama Karyawan</th>
						</tr>
					</thead>
					<tbody>
						<?php
						$x = 1;
						foreach ($daftar_hadir as $row) { ?>
							<tr>
								<td style="text-align: center; font-weight: 600; color: #64748b;"><?= $x++ ?></td>
								<td style="font-weight: 600; color: #0f172a;"><?= $row->nama ?></td>
							</tr>
						<?php } ?>
					</tbody>
				</table>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Tutup</button>
			</div>
		</div>
	</div>
</div>

<!-- Modal Karyawan Sakit -->
<div id="main-modal-sakit" class="modal fade modal-kepegawaian" data-backdrop="static" data-keyboard="false" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5><i class="fas fa-stethoscope text-info"></i> Data Karyawan Sakit Hari Ini</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<table id="myTable1" class="table table-striped table-sm table-bordered table-hover w-100">
					<thead class="bg-light">
						<tr>
							<th style="width: 50px; text-align: center;">#</th>
							<th>Nama Karyawan</th>
						</tr>
					</thead>
					<tbody>
						<?php
						$x = 1;
						foreach ($daftar_sakit as $row) { ?>
							<tr>
								<td style="text-align: center; font-weight: 600; color: #64748b;"><?= $x++ ?></td>
								<td style="font-weight: 600; color: #0f172a;"><?= $row->nama ?></td>
							</tr>
						<?php } ?>
					</tbody>
				</table>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Tutup</button>
			</div>
		</div>
	</div>
</div>

<!-- Modal Karyawan Cuti -->
<div id="main-modal-cuti" class="modal fade modal-kepegawaian" data-backdrop="static" data-keyboard="false" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5><i class="fas fa-calendar-times text-danger"></i> Data Karyawan Cuti Hari Ini</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<table id="myTable2" class="table table-striped table-sm table-bordered table-hover w-100">
					<thead class="bg-light">
						<tr>
							<th style="width: 50px; text-align: center;">#</th>
							<th>Nama Karyawan</th>
						</tr>
					</thead>
					<tbody>
						<?php
						$x = 1;
						foreach ($daftar_cuti as $row) { ?>
							<tr>
								<td style="text-align: center; font-weight: 600; color: #64748b;"><?= $x++ ?></td>
								<td style="font-weight: 600; color: #0f172a;"><?= $row->nama ?></td>
							</tr>
						<?php } ?>
					</tbody>
				</table>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Tutup</button>
			</div>
		</div>
	</div>
</div>

<!-- Modal Karyawan Izin -->
<div id="main-modal-izin" class="modal fade modal-kepegawaian" data-backdrop="static" data-keyboard="false" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5><i class="fas fa-user-clock text-warning"></i> Data Karyawan Izin Hari Ini</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<table id="myTable3" class="table table-striped table-sm table-bordered table-hover w-100">
					<thead class="bg-light">
						<tr>
							<th style="width: 50px; text-align: center;">#</th>
							<th>Nama Karyawan</th>
						</tr>
					</thead>
					<tbody>
						<?php
						$x = 1;
						foreach ($daftar_izin as $row) { ?>
							<tr>
								<td style="text-align: center; font-weight: 600; color: #64748b;"><?= $x++ ?></td>
								<td style="font-weight: 600; color: #0f172a;"><?= $row->nama ?></td>
							</tr>
						<?php } ?>
					</tbody>
				</table>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Tutup</button>
			</div>
		</div>
	</div>
</div>

<script>
	document.addEventListener('DOMContentLoaded', function() {
		$('#filter_month').change(function() {
			table.ajax.reload()
		})
		$('#myTableAktif, #myTable, #myTable1, #myTable2, #myTable3').DataTable({
			responsive: true,
			autoWidth: false,
			pageLength: 10,
			language: {
				search: "_INPUT_",
				searchPlaceholder: "Cari nama...",
				lengthMenu: "_MENU_ data/hal",
				emptyTable: "Tidak ada data karyawan hari ini",
				zeroRecords: "Tidak ada data yang cocok",
				info: "Menampilkan _START_-_END_ dari _TOTAL_",
				infoEmpty: "0 data",
				paginate: {
					next: "Selanjutnya",
					previous: "Sebelumnya"
				}
			}
		});

		// Aktifkan Fitur Resizable (Bisa ditarik melebar) pada Modal Kepegawaian
		$('.modal-kepegawaian').on('shown.bs.modal', function() {
			var $modalContent = $(this).find('.modal-content');
			if (typeof $.fn.resizable !== 'undefined') {
				$modalContent.resizable({
					minWidth: 460,
					minHeight: 280,
					handles: 'e, s, se, w, sw',
					resize: function(event, ui) {
						$.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
					}
				});
			}
			$.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
		});

		table = $('#kt_table_1').DataTable({
			responsive: false,
			searchDelay: 500,
			processing: true,
			serverSide: true,
			scrollY: '50vh',
			scrollX: true,
			scrollCollapse: true,
			order: [
				[0, 'desc']
			],
			ajax: {
				url: 'dashboard/pagination_log',
				type: 'POST',
				data: function(e) {
					e.filter_month = $('#filter_month').val()
					e.csrf_token = token
				}
			},
			columnDefs: [{
				targets: [0],
				className: 'text-center'
			}]
		})

		$('#btn-show-karyawan-aktif').click(function() {
			$('.btn-isactive').remove()
			$('#main-modal-karyawan-aktif').modal()
		})

		$('#btn-show-izin').click(function() {
			$('.btn-isactive').remove()
			$('#main-modal-izin').modal()
		})

		$('#btn-show-hadir').click(function() {
			$('.btn-isactive').remove()
			$('#main-modal-hadir').modal()
		})

		
		$('#btn-show-sakit').click(function() {
			$('.btn-isactive').remove()
			$('#main-modal-sakit').modal()
		})

		
		$('#btn-show-cuti').click(function() {
			$('.btn-isactive').remove()
			$('#main-modal-cuti').modal()
		})

		// 1. Chart Tren Rata-rata Skor Kinerja Mingguan
		var trendCanvas = document.getElementById('kepegawaianTrendChart');
		if (trendCanvas) {
			var ctxTrend = trendCanvas.getContext('2d');
			new Chart(ctxTrend, {
				type: 'line',
				data: {
					labels: <?= json_encode(!empty($chart_labels) ? $chart_labels : ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4']) ?>,
					datasets: [
						{
							label: 'Rata-rata Laporan + Penilaian Umum',
							data: <?= json_encode(!empty($chart_scores_lap) ? $chart_scores_lap : [0, 0, 0, 0]) ?>,
							borderColor: '#2563eb',
							backgroundColor: 'rgba(37, 99, 235, 0.08)',
							borderWidth: 2.5,
							pointRadius: 4,
							pointBackgroundColor: '#2563eb',
							fill: true,
							tension: 0.35
						},
						{
							label: 'Rata-rata Pencapaian',
							data: <?= json_encode(!empty($chart_scores_penc) ? $chart_scores_penc : [0, 0, 0, 0]) ?>,
							borderColor: '#10b981',
							backgroundColor: 'rgba(16, 185, 129, 0.05)',
							borderWidth: 2.5,
							pointRadius: 4,
							pointBackgroundColor: '#10b981',
							fill: true,
							tension: 0.35
						}
					]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					scales: {
						y: {
							beginAtZero: true,
							max: 100,
							grid: { color: '#f1f5f9' },
							ticks: { font: { family: 'Plus Jakarta Sans', size: 11 } }
						},
						x: {
							grid: { display: false },
							ticks: { font: { family: 'Plus Jakarta Sans', size: 11 } }
						}
					},
					plugins: {
						legend: {
							position: 'top',
							labels: { boxWidth: 12, font: { family: 'Plus Jakarta Sans', size: 11.5, weight: '600' } }
						}
					}
				}
			});
		}

		// 2. Chart Omzet Harian (Faktur Penjualan Accounting vs Target Harian)
		var omzetCanvas = document.getElementById('kepegawaianOmzetHarianChart');
		if (omzetCanvas) {
			var ctxOmzet = omzetCanvas.getContext('2d');
			new Chart(ctxOmzet, {
				type: 'bar',
				data: {
					labels: <?= json_encode($omz_chart_labels) ?>,
					datasets: [
						{
							type: 'bar',
							label: 'Omzet Harian (Invoice)',
							data: <?= json_encode($omz_chart_values) ?>,
							backgroundColor: 'rgba(16, 185, 129, 0.78)',
							borderColor: '#059669',
							borderWidth: 1,
							borderRadius: 4
						},
						{
							type: 'line',
							label: 'Target Harian',
							data: <?= json_encode($omz_chart_target) ?>,
							borderColor: '#f59e0b',
							borderDash: [5, 5],
							borderWidth: 2,
							pointRadius: 0,
							fill: false
						}
					]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					scales: {
						y: {
							beginAtZero: true,
							grid: { color: '#f1f5f9' },
							ticks: {
								font: { family: 'Plus Jakarta Sans', size: 10.5 },
								callback: function(value) {
									if (value >= 1000000000) return 'Rp ' + (value / 1000000000).toFixed(1) + ' M';
									if (value >= 1000000) return 'Rp ' + (value / 1000000).toFixed(0) + ' Jt';
									return 'Rp ' + value.toLocaleString('id-ID');
								}
							}
						},
						x: {
							grid: { display: false },
							ticks: { font: { family: 'Plus Jakarta Sans', size: 10 } }
						}
					},
					plugins: {
						legend: {
							position: 'top',
							labels: { boxWidth: 12, font: { family: 'Plus Jakarta Sans', size: 11, weight: '600' } }
						},
						tooltip: {
							callbacks: {
								label: function(ctx) {
									var val = ctx.parsed.y || 0;
									return ctx.dataset.label + ': Rp ' + Math.round(val).toLocaleString('id-ID');
								}
							}
						}
					}
				}
			});
		}

		// 3. Chart Donut Status Kehadiran Hari Ini
		var attCanvas = document.getElementById('kepegawaianAttendanceChart');
		if (attCanvas) {
			var ctxAtt = attCanvas.getContext('2d');
			new Chart(ctxAtt, {
				type: 'doughnut',
				data: {
					labels: ['Hadir', 'Izin', 'Sakit', 'Cuti', 'Belum/Lainnya'],
					datasets: [{
						data: [
							<?= $total_hadir ?>,
							<?= $total_izin ?>,
							<?= $total_sakit ?>,
							<?= $total_cuti ?>,
							<?= $total_absen_lainnya ?>
						],
						backgroundColor: ['#10b981', '#f59e0b', '#0ea5e9', '#ef4444', '#e2e8f0'],
						borderWidth: 2,
						borderColor: '#ffffff'
					}]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					cutout: '70%',
					plugins: {
						legend: { display: false }
					}
				}
			});
		}
	})
</script>