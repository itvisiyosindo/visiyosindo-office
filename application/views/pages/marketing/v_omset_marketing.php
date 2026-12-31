<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<style>
	.omset-wrap { font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
	.omset-header {
		background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 60%, #0ea5e9 100%);
		color: #fff;
		border-radius: 14px;
		padding: 20px 24px;
		margin-bottom: 18px;
		box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
	}
	.omset-live-badge {
		display: inline-flex; align-items: center; gap: 6px;
		background: rgba(16, 185, 129, 0.2); border: 1px solid rgba(52, 211, 153, 0.5);
		color: #a7f3d0; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
	}
	.omset-live-dot {
		width: 8px; height: 8px; border-radius: 50%; background: #34d399;
		animation: omsetPulse 1.6s infinite;
	}
	@keyframes omsetPulse {
		0% { box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.7); }
		70% { box-shadow: 0 0 0 7px rgba(52, 211, 153, 0); }
		100% { box-shadow: 0 0 0 0 rgba(52, 211, 153, 0); }
	}
	.omset-card {
		background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;
		box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04); margin-bottom: 16px;
	}
	.omset-kpi {
		padding: 16px 18px; height: 100%; position: relative; overflow: hidden;
		border-left: 4px solid #2563eb;
	}
	.omset-kpi.kpi-green { border-left-color: #10b981; }
	.omset-kpi.kpi-amber { border-left-color: #f59e0b; }
	.omset-kpi.kpi-purple { border-left-color: #7c3aed; }
	.omset-kpi-label { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; color: #64748b; }
	.omset-kpi-value { font-size: 22px; font-weight: 800; color: #0f172a; margin: 4px 0 2px; line-height: 1.2; }
	.omset-kpi-sub { font-size: 12px; color: #64748b; }
	.periode-btn-group {
		display: flex; background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 8px; padding: 2px; gap: 2px;
	}
	.periode-btn-group .btn {
		flex: 1; font-weight: 600; font-size: 12.5px; border: none !important; background: transparent;
		color: #475569; border-radius: 6px !important; margin: 0 !important; box-shadow: none !important;
	}
	.periode-btn-group .btn:hover { background: rgba(255, 255, 255, 0.7); color: #0f172a; }
	.periode-btn-group .btn.active { background: #1d4ed8 !important; color: #fff !important; }
	.omset-filter-label { font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 4px; display: block; }
	.omset-tabs .nav-link {
		font-weight: 600; font-size: 13px; color: #475569; border-radius: 8px; padding: 8px 14px; margin-right: 4px;
	}
	.omset-tabs .nav-link.active { background: #1d4ed8; color: #fff; }
	.omset-table th {
		background: #f8fafc; font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.3px;
		color: #475569; font-weight: 700; border-top: none; white-space: nowrap;
	}
	.omset-table td { vertical-align: middle; font-size: 13px; color: #1e293b; }
	.omset-row-click { cursor: pointer; transition: background 0.15s; }
	.omset-row-click:hover { background: #f1f5f9; }
	.omset-rank {
		width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
		font-weight: 800; font-size: 12px; background: #e2e8f0; color: #334155;
	}
	.omset-rank.r1 { background: #fef3c7; color: #b45309; }
	.omset-rank.r2 { background: #e2e8f0; color: #334155; }
	.omset-rank.r3 { background: #ffedd5; color: #c2410c; }
	.omset-progress { height: 7px; border-radius: 999px; background: #e2e8f0; overflow: hidden; }
	.omset-badge-type {
		font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; display: inline-block; white-space: nowrap;
	}
	.omset-loading-overlay {
		display: none; position: fixed; bottom: 18px; right: 20px; z-index: 1050;
		background: #0f172a; color: #fff; padding: 8px 14px; border-radius: 999px; font-size: 12px; font-weight: 600;
		box-shadow: 0 6px 18px rgba(15, 23, 42, 0.25);
	}
</style>

<?php
$bulanLabels = [
	1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
	5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
	9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
?>

<div class="omset-wrap">
	<!-- Header -->
	<div class="omset-header d-flex flex-wrap align-items-center justify-content-between">
		<div class="mb-2 mb-md-0">
			<div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
				<h4 class="mb-0 font-weight-bold text-white"><i class="fas fa-chart-line mr-2"></i>Omset Marketing Realtime</h4>
				<span class="omset-live-badge"><span class="omset-live-dot"></span> LIVE</span>
				<span class="badge badge-light text-dark font-weight-bold" id="omsetPeriodeBadge">-</span>
			</div>
			<div class="mt-1" style="font-size: 12.5px; color: #cbd5e1;">
				Pantau progress omset per minggu, bulan, dan tahun berdasarkan Type Marketing, Personel, Kantor/CRO/Visilab, dan Produk.
			</div>
		</div>
		<div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
			<small class="text-light mr-1" id="omsetLastUpdate">Memuat...</small>
			<button type="button" class="btn btn-sm btn-outline-light" id="btnToggleAutoRefresh" title="Auto-refresh tiap 60 detik">
				<i class="fas fa-sync-alt mr-1"></i>Auto: <span id="autoRefreshState">ON</span>
			</button>
			<button type="button" class="btn btn-sm btn-light text-primary font-weight-bold" id="btnManualRefresh">
				<i class="fas fa-redo-alt mr-1"></i>Refresh
			</button>
			<?php if (!empty($can_manage_mapping)) : ?>
				<a href="<?= base_url('marketing_target/target_bulanan') ?>" class="btn btn-sm btn-success font-weight-bold" title="Atur target bulanan per marketing">
					<i class="fas fa-bullseye mr-1"></i>Setting Target Bulanan
				</a>
				<button type="button" class="btn btn-sm btn-warning font-weight-bold" id="btnOpenMappingModal">
					<i class="fas fa-users-cog mr-1"></i>Atur Tipe Marketing
				</button>
			<?php endif; ?>
		</div>
	</div>

	<!-- Filter Panel -->
	<div class="omset-card p-3">
		<div class="row align-items-end">
			<div class="col-md-3 col-sm-6 mb-2">
				<span class="omset-filter-label">Periode</span>
				<div class="btn-group btn-group-sm periode-btn-group w-100" role="group">
					<button type="button" class="btn btn-outline-primary btn-periode" data-periode="harian">Harian</button>
					<button type="button" class="btn btn-outline-primary btn-periode" data-periode="mingguan">Mingguan</button>
					<button type="button" class="btn btn-outline-primary btn-periode active" data-periode="bulanan">Bulanan</button>
					<button type="button" class="btn btn-outline-primary btn-periode" data-periode="tahunan">Tahunan</button>
				</div>
			</div>
			<div class="col-md-2 col-sm-4 col-6 mb-2 d-none" id="wrapTanggal">
				<label class="omset-filter-label" for="fltTanggal">Tanggal</label>
				<input type="date" class="form-control form-control-sm" id="fltTanggal" value="<?= date('Y-m-d') ?>">
			</div>
			<div class="col-md-1 col-sm-3 col-6 mb-2" id="wrapTahun">
				<label class="omset-filter-label" for="fltTahun">Tahun</label>
				<select class="form-control form-control-sm" id="fltTahun">
					<?php for ($y = $tahun_sekarang + 1; $y >= 2023; $y--) : ?>
						<option value="<?= $y ?>" <?= $y === $tahun_sekarang ? 'selected' : '' ?>><?= $y ?></option>
					<?php endfor; ?>
				</select>
			</div>
			<div class="col-md-2 col-sm-3 col-6 mb-2" id="wrapBulan">
				<label class="omset-filter-label" for="fltBulan">Bulan</label>
				<select class="form-control form-control-sm" id="fltBulan">
					<?php foreach ($bulanLabels as $mNum => $mName) : ?>
						<option value="<?= $mNum ?>" <?= $mNum === $bulan_sekarang ? 'selected' : '' ?>><?= $mName ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-2 col-sm-4 col-6 mb-2 d-none" id="wrapMinggu">
				<label class="omset-filter-label" for="fltMinggu">Minggu</label>
				<select class="form-control form-control-sm" id="fltMinggu">
					<option value="1" <?= $minggu_sekarang === 1 ? 'selected' : '' ?>>Minggu 1 (1–7)</option>
					<option value="2" <?= $minggu_sekarang === 2 ? 'selected' : '' ?>>Minggu 2 (8–14)</option>
					<option value="3" <?= $minggu_sekarang === 3 ? 'selected' : '' ?>>Minggu 3 (15–21)</option>
					<option value="4" <?= $minggu_sekarang === 4 ? 'selected' : '' ?>>Minggu 4 (22–28)</option>
					<option value="5" <?= $minggu_sekarang === 5 ? 'selected' : '' ?>>Minggu 5 (29–akhir)</option>
				</select>
			</div>
			<div class="col-md-2 col-sm-4 col-6 mb-2">
				<label class="omset-filter-label" for="fltSource">Sumber Data</label>
				<select class="form-control form-control-sm" id="fltSource">
					<option value="auto" selected>Otomatis (2027+: Invoice)</option>
					<option value="invoice">Invoice Accounting (Tgl Invoice)</option>
					<option value="po_masuk">PO Masuk (Realtime)</option>
					<option value="target_penjualan">Realisasi Target (Histori)</option>
				</select>
			</div>
			<div class="col-md-2 col-sm-4 col-6 mb-2" id="wrapNilaiMode">
				<label class="omset-filter-label" for="fltNilaiMode">Basis Nilai</label>
				<select class="form-control form-control-sm" id="fltNilaiMode">
					<option value="dpp" selected>DPP / Subtotal</option>
					<option value="grand_total">Grand Total (Inc. PPN)</option>
				</select>
			</div>
		</div>

		<div class="row align-items-end mt-1 pt-2" style="border-top: 1px dashed #e2e8f0;">
			<div class="col-md-2 col-sm-4 col-6 mb-2 mb-md-0">
				<label class="omset-filter-label" for="fltType">Type Marketing</label>
				<select class="form-control form-control-sm" id="fltType">
					<option value="">Semua Tipe</option>
					<?php foreach ($type_options as $opt) : ?>
						<option value="<?= htmlspecialchars($opt) ?>"><?= htmlspecialchars($opt) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-2 col-sm-4 col-6 mb-2 mb-md-0">
				<label class="omset-filter-label" for="fltKantor">Kantor / Unit</label>
				<select class="form-control form-control-sm" id="fltKantor">
					<option value="">Semua Kantor / Unit</option>
					<?php foreach ($kantor_options as $opt) : ?>
						<option value="<?= htmlspecialchars($opt) ?>"><?= htmlspecialchars($opt) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-3 col-sm-4 col-6 mb-2 mb-md-0">
				<label class="omset-filter-label" for="fltMarketing">Marketing / Unit</label>
				<select class="form-control form-control-sm" id="fltMarketing">
					<option value="">Semua Marketing / Unit</option>
					<?php foreach (($canonical_groups ?? $mapping_users) as $u) : ?>
						<option value="<?= (int) $u['pengguna_id'] ?>"><?= htmlspecialchars($u['nama']) ?> (<?= htmlspecialchars($u['type_marketing']) ?>)</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-2 col-sm-4 col-6 mb-2 mb-md-0">
				<label class="omset-filter-label" for="fltVisilab">Divisi Visilab</label>
				<select class="form-control form-control-sm" id="fltVisilab">
					<option value="all">Semua (Reguler + Visilab)</option>
					<option value="1">Khusus Visilab</option>
					<option value="0">Non-Visilab</option>
				</select>
			</div>
			<div class="col-md-2 col-sm-4 col-6 mb-2 mb-md-0">
				<label class="omset-filter-label" for="fltPajak">Kategori Pajak</label>
				<select class="form-control form-control-sm" id="fltPajak">
					<option value="">Semua (PPN + Non-PPN)</option>
					<option value="PPN">Khusus PPN</option>
					<option value="NON_PPN">Khusus Non-PPN</option>
				</select>
			</div>
			<div class="col-md-2 col-sm-5 col-8 mb-2 mb-md-0">
				<label class="omset-filter-label" for="fltProduk">Filter Produk</label>
				<input type="text" class="form-control form-control-sm" id="fltProduk" placeholder="Cari nama produk...">
			</div>
			<div class="col-md-1 col-sm-3 col-4 mb-2 mb-md-0">
				<button type="button" class="btn btn-sm btn-outline-secondary btn-block" id="btnResetFilter" title="Reset semua filter">
					<i class="fas fa-undo"></i> Reset
				</button>
			</div>
		</div>
	</div>

	<!-- KPI Cards -->
	<div class="row">
		<div class="col-lg-3 col-md-6 mb-3">
			<div class="omset-card omset-kpi mb-0">
				<div class="omset-kpi-label">Total Omset (<span id="kpiModeLabel">DPP</span>)</div>
				<div class="omset-kpi-value" id="kpiTotalOmset">Rp 0</div>
				<div class="omset-kpi-sub" id="kpiPajakSplit">PPN: Rp 0 &bull; Non-PPN: Rp 0</div>
				<div class="omset-kpi-sub" id="kpiAltNominal">Grand Total: Rp 0</div>
			</div>
		</div>
		<div class="col-lg-3 col-md-6 mb-3">
			<div class="omset-card omset-kpi kpi-green mb-0">
				<div class="omset-kpi-label">Pencapaian Target</div>
				<div class="omset-kpi-value"><span id="kpiPctTarget">0%</span></div>
				<div class="omset-progress my-1"><div id="kpiTargetBar" class="bg-success h-100" style="width: 0%;"></div></div>
				<div class="omset-kpi-sub" id="kpiTargetNominal">Target: Rp 0</div>
			</div>
		</div>
		<div class="col-lg-3 col-md-6 mb-3">
			<div class="omset-card omset-kpi kpi-amber mb-0">
				<div class="omset-kpi-label" id="kpiTrxLabel">Jumlah PO / Deal</div>
				<div class="omset-kpi-value" id="kpiTotalTrx">0</div>
				<div class="omset-kpi-sub" id="kpiAvgTrx">Rata-rata: Rp 0 / transaksi</div>
			</div>
		</div>
		<div class="col-lg-3 col-md-6 mb-3">
			<div class="omset-card omset-kpi kpi-purple mb-0">
				<div class="omset-kpi-label">Top Performer</div>
				<div class="omset-kpi-value" style="font-size: 16px;" id="kpiTopMarketing">-</div>
				<div class="omset-kpi-sub" id="kpiTopProduk">Top Produk: -</div>
			</div>
		</div>
	</div>

	<!-- Charts Row -->
	<div class="row">
		<div class="col-lg-8 mb-3">
			<div class="omset-card p-3 mb-0 h-100">
				<div class="d-flex justify-content-between align-items-center mb-2">
					<h6 class="font-weight-bold mb-0 text-dark"><i class="fas fa-chart-bar text-primary mr-2"></i>Tren Progress Omset</h6>
					<small class="text-muted" id="trendSubtitle">-</small>
				</div>
				<div style="height: 270px; position: relative;">
					<canvas id="chartTrendOmset"></canvas>
				</div>
			</div>
		</div>
		<div class="col-lg-4 mb-3">
			<div class="omset-card p-3 mb-0 h-100">
				<div class="d-flex justify-content-between align-items-center mb-2">
					<h6 class="font-weight-bold mb-0 text-dark"><i class="fas fa-chart-pie text-info mr-2"></i>Porsi per Type Marketing</h6>
					<small class="text-muted">Kontribusi %</small>
				</div>
				<div style="height: 270px; position: relative;">
					<canvas id="chartTypeShare"></canvas>
				</div>
			</div>
		</div>
	</div>

	<!-- Breakdown Tabs -->
	<div class="omset-card p-3">
		<ul class="nav nav-pills omset-tabs mb-3" id="omsetTabs" role="tablist">
			<li class="nav-item">
				<a class="nav-link active" data-toggle="pill" href="#tabType" role="tab">
					<i class="fas fa-layer-group mr-1"></i>Per Type Marketing <span class="badge badge-light ml-1" id="cntType">0</span>
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link" data-toggle="pill" href="#tabMarketing" role="tab">
					<i class="fas fa-trophy mr-1"></i>Per Marketing <span class="badge badge-light ml-1" id="cntMarketing">0</span>
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link" data-toggle="pill" href="#tabKantor" role="tab">
					<i class="fas fa-building mr-1"></i>Per Kantor / CRO / Visilab <span class="badge badge-light ml-1" id="cntKantor">0</span>
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link" data-toggle="pill" href="#tabProduk" role="tab">
					<i class="fas fa-box-open mr-1"></i>Per Produk <span class="badge badge-light ml-1" id="cntProduk">0</span>
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link" data-toggle="pill" href="#tabTransaksi" role="tab">
					<i class="fas fa-list-ul mr-1"></i>Rincian Transaksi <span class="badge badge-light ml-1" id="cntTrx">0</span>
				</a>
			</li>
		</ul>

		<div id="activeFilterBar" class="d-none align-items-center justify-content-between flex-wrap mb-3 px-3 py-2" style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; gap:8px;">
			<div class="d-flex align-items-center flex-wrap" style="gap:6px;" id="activeFilterBadges"></div>
			<button type="button" class="btn btn-xs btn-primary font-weight-bold" id="btnClearDrilldown" style="padding:3px 10px; font-size:12px;">
				<i class="fas fa-arrow-left mr-1"></i>Tampilkan Semua
			</button>
		</div>

		<div class="tab-content">
			<!-- Tab 1: Per Type Marketing -->
			<div class="tab-pane fade show active" id="tabType" role="tabpanel">
				<div class="table-responsive">
					<table class="table table-sm table-hover omset-table mb-0">
						<thead>
							<tr>
								<th style="width: 45px;">#</th>
								<th>Type Marketing</th>
								<th class="text-center">Jumlah PO</th>
								<th class="text-right">Omset</th>
								<th class="text-right">Grand Total</th>
								<th class="text-right">Target</th>
								<th style="width: 150px;">% Target</th>
								<th class="text-right">Kontribusi</th>
							</tr>
						</thead>
						<tbody id="tbodyType"></tbody>
					</table>
				</div>
			</div>

			<!-- Tab 2: Per Marketing -->
			<div class="tab-pane fade" id="tabMarketing" role="tabpanel">
				<div class="table-responsive">
					<table class="table table-sm table-hover omset-table mb-0">
						<thead>
							<tr>
								<th style="width: 45px;">Rank</th>
								<th>Nama Marketing</th>
								<th>Type Marketing</th>
								<th>Kantor / Unit</th>
								<th class="text-center">PO</th>
								<th class="text-right">Omset</th>
								<th class="text-right">Target</th>
								<th style="width: 150px;">Progress Target</th>
								<th class="text-right">Kontribusi</th>
							</tr>
						</thead>
						<tbody id="tbodyMarketing"></tbody>
					</table>
				</div>
			</div>

			<!-- Tab 3: Per Kantor / CRO / Visilab -->
			<div class="tab-pane fade" id="tabKantor" role="tabpanel">
				<div class="table-responsive">
					<table class="table table-sm table-hover omset-table mb-0">
						<thead>
							<tr>
								<th style="width: 45px;">#</th>
								<th>Kantor / Unit / CRO / Visilab</th>
								<th class="text-center">Jumlah PO</th>
								<th class="text-right">Omset</th>
								<th class="text-right">Grand Total</th>
								<th style="width: 180px;">Kontribusi</th>
							</tr>
						</thead>
						<tbody id="tbodyKantor"></tbody>
					</table>
				</div>
			</div>

			<!-- Tab 4: Per Produk -->
			<div class="tab-pane fade" id="tabProduk" role="tabpanel">
				<div class="table-responsive">
					<table class="table table-sm table-hover omset-table mb-0">
						<thead>
							<tr>
								<th style="width: 45px;">#</th>
								<th>Nama Produk</th>
								<th>Tipe / Kategori</th>
								<th class="text-right">Qty</th>
								<th class="text-center">Frekuensi PO</th>
								<th class="text-right">Total Nilai Produk</th>
								<th class="text-right">Porsi %</th>
							</tr>
						</thead>
						<tbody id="tbodyProduk"></tbody>
					</table>
				</div>
			</div>

			<!-- Tab 5: Rincian Transaksi -->
			<div class="tab-pane fade" id="tabTransaksi" role="tabpanel">
				<div class="table-responsive">
					<table class="table table-sm table-hover omset-table mb-0">
						<thead>
							<tr>
								<th>Tanggal</th>
								<th>Kode / No. PO</th>
								<th>Customer / Instansi</th>
								<th>Marketing</th>
								<th>Type / Unit</th>
								<th>Produk</th>
								<th class="text-right">Omset</th>
								<th>Status</th>
							</tr>
						</thead>
						<tbody id="tbodyTransaksi"></tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>

<div class="omset-loading-overlay" id="omsetLoading">
	<i class="fas fa-spinner fa-spin mr-1"></i> Memperbarui data omset...
</div>

<?php if (!empty($can_manage_mapping)) : ?>
<!-- Modal Mapping Type Marketing -->
<div class="modal fade" id="modalMappingType" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
		<div class="modal-content" style="border-radius: 12px; overflow: hidden;">
			<div class="modal-header bg-dark text-white">
				<h5 class="modal-title font-weight-bold"><i class="fas fa-users-cog mr-2"></i>Pengaturan Type Marketing &amp; Kantor/Unit</h5>
				<button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
			</div>
			<div class="modal-body p-3">
				<p class="text-muted mb-2" style="font-size: 12.5px;">
					Tentukan klasifikasi <strong>Type Marketing</strong> (Personal Marketing, Digital Marketing, Leader, Kantor / CRO, Visilab, dll.) dan <strong>Kantor / Unit</strong> untuk setiap personel. Perubahan langsung berlaku pada perhitungan omset realtime.
				</p>
				<div class="table-responsive">
					<table class="table table-sm table-bordered mb-0" style="font-size: 12.5px;">
						<thead class="thead-light">
							<tr>
								<th>Personel &amp; Jabatan</th>
								<th style="width: 190px;">Type Marketing</th>
								<th style="width: 170px;">Kantor / Unit</th>
								<th style="width: 160px;">Catatan</th>
							</tr>
						</thead>
						<tbody id="tbodyMappingEditor">
							<tr><td colspan="4" class="text-center text-muted py-3">Memuat daftar personel...</td></tr>
						</tbody>
					</table>
				</div>
			</div>
			<div class="modal-footer bg-light">
				<button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
				<button type="button" class="btn btn-sm btn-primary font-weight-bold" id="btnSaveMapping">
					<i class="fas fa-save mr-1"></i>Simpan Mapping
				</button>
			</div>
		</div>
	</div>
</div>
<?php endif; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.7.1/chart.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
	const baseUrl = "<?= base_url(); ?>";
	let currentPeriode = 'bulanan';
	let autoRefreshEnabled = true;
	let autoRefreshTimer = null;
	let produkDebounce = null;
	let trendChart = null;
	let typeChart = null;

	const typeColors = {
		'Personal Marketing': '#2563eb',
		'Digital Marketing':  '#8b5cf6',
		'Leader':             '#f59e0b',
		'Kantor / CRO':       '#06b6d4',
		'Visilab':            '#10b981',
		'After Sales':        '#ec4899',
		'Lainnya':            '#64748b'
	};

	function fmtRp(val) {
		const n = Number(val) || 0;
		return 'Rp ' + Math.round(n).toLocaleString('id-ID');
	}

	function fmtCompact(val) {
		const n = Number(val) || 0;
		if (n >= 1e9) return 'Rp ' + (n / 1e9).toFixed(2).replace('.', ',') + ' M';
		if (n >= 1e6) return 'Rp ' + (n / 1e6).toFixed(1).replace('.', ',') + ' Jt';
		if (n >= 1e3) return 'Rp ' + (n / 1e3).toFixed(0) + ' Rb';
		return 'Rp ' + Math.round(n);
	}

	function escHtml(str) {
		return String(str == null ? '' : str)
			.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
	}

	function typeBadge(typeName) {
		const color = typeColors[typeName] || '#64748b';
		return '<span class="omset-badge-type" style="background:' + color + '1a; color:' + color + '; border: 1px solid ' + color + '44;">' + escHtml(typeName) + '</span>';
	}

	function progressHtml(pct) {
		const val = Number(pct) || 0;
		const barW = Math.min(100, Math.max(0, val));
		const cls = val >= 100 ? 'bg-success' : (val >= 60 ? 'bg-primary' : (val >= 30 ? 'bg-warning' : 'bg-danger'));
		return '<div class="d-flex justify-content-between" style="font-size:11.5px;font-weight:700;"><span>' + val.toFixed(1) + '%</span></div>' +
			'<div class="omset-progress"><div class="' + cls + ' h-100" style="width:' + barW + '%;"></div></div>';
	}

	function syncPeriodeInputs() {
		if (currentPeriode === 'harian') {
			$('#wrapTanggal').removeClass('d-none');
			$('#wrapTahun').addClass('d-none');
			$('#wrapBulan').addClass('d-none');
			$('#wrapMinggu').addClass('d-none');
		} else if (currentPeriode === 'mingguan') {
			$('#wrapTanggal').addClass('d-none');
			$('#wrapTahun').removeClass('d-none');
			$('#wrapBulan').removeClass('d-none');
			$('#wrapMinggu').removeClass('d-none');
		} else if (currentPeriode === 'bulanan') {
			$('#wrapTanggal').addClass('d-none');
			$('#wrapTahun').removeClass('d-none');
			$('#wrapBulan').removeClass('d-none');
			$('#wrapMinggu').addClass('d-none');
		} else {
			$('#wrapTanggal').addClass('d-none');
			$('#wrapTahun').removeClass('d-none');
			$('#wrapBulan').addClass('d-none');
			$('#wrapMinggu').addClass('d-none');
		}
		if ($('#fltSource').val() === 'target_penjualan') {
			$('#wrapNilaiMode').addClass('d-none');
		} else {
			$('#wrapNilaiMode').removeClass('d-none');
		}
	}

	function fetchOmsetData() {
		$('#omsetLoading').fadeIn(120);
		const params = {
			source:         $('#fltSource').val(),
			periode:        currentPeriode,
			tahun:          $('#fltTahun').val(),
			bulan:          $('#fltBulan').val(),
			minggu:         $('#fltMinggu').val(),
			tanggal:        $('#fltTanggal').val(),
			nilai_mode:     $('#fltNilaiMode').val(),
			type_marketing: $('#fltType').val(),
			kantor_unit:    $('#fltKantor').val(),
			marketing_id:   $('#fltMarketing').val(),
			visilab_only:   $('#fltVisilab').val(),
			pajak_filter:   $('#fltPajak').val(),
			produk:         $('#fltProduk').val()
		};

		$.getJSON(baseUrl + 'omset_marketing/data', params)
			.done(function (res) {
				if (!res || res.status !== 'success') return;
				renderAll(res.data);
			})
			.fail(function () {
				$('#omsetLastUpdate').text('Gagal memuat data');
			})
			.always(function () {
				$('#omsetLoading').fadeOut(150);
			});
	}

	function renderAll(d) {
		const s = d.summary;
		const m = d.meta;

		$('#omsetPeriodeBadge').text(m.periode_label + (m.source_label ? (' • ' + m.source_label) : ''));
		$('#omsetLastUpdate').text('Update: ' + m.server_time);
		$('#kpiModeLabel').text(m.source === 'target_penjualan' ? 'Realisasi Target' : (m.nilai_mode === 'grand_total' ? 'Grand Total' : 'DPP'));
		$('#kpiTrxLabel').text(m.source === 'invoice' ? 'Jumlah Invoice Final' : 'Jumlah PO / Deal');
		$('#kpiTotalOmset').text(fmtRp(s.total_omset));
		$('#kpiPajakSplit').html('PPN: <strong class="text-primary">' + fmtRp(s.total_omset_ppn || 0) + '</strong> &bull; Non-PPN: <strong class="text-dark">' + fmtRp(s.total_omset_non_ppn || 0) + '</strong>');
		$('#kpiAltNominal').text(
			m.nilai_mode === 'grand_total'
				? ('DPP / Subtotal: ' + fmtRp(s.total_dpp))
				: ('Grand Total (Inc. PPN): ' + fmtRp(s.total_grand_total))
		);

		$('#kpiPctTarget').text(s.total_target > 0 ? (s.pct_target.toFixed(1) + '%') : '-');
		$('#kpiTargetBar').css('width', Math.min(100, s.pct_target) + '%');
		$('#kpiTargetNominal').text('Target: ' + (s.total_target > 0 ? fmtRp(s.total_target) : 'Belum diset'));

		$('#kpiTotalTrx').text(s.total_transaksi + ' Transaksi');
		$('#kpiAvgTrx').text('Rata-rata: ' + fmtRp(s.avg_transaksi));

		$('#kpiTopMarketing').text(s.top_marketing ? (s.top_marketing.nama + ' (' + fmtCompact(s.top_marketing.omset) + ')') : '-');
		$('#kpiTopProduk').text('Top Produk: ' + (s.top_produk ? s.top_produk.nama_produk : '-'));

		$('#trendSubtitle').text(m.periode_label);
		renderTrendChart(d.trend);
		renderTypeChart(d.by_type);
		renderTypeTable(d.by_type);
		renderMarketingTable(d.by_marketing);
		renderKantorTable(d.by_kantor);
		renderProdukTable(d.by_produk);
		renderTransaksiTable(d.transactions);
	}

	function renderTrendChart(trend) {
		const ctx = document.getElementById('chartTrendOmset').getContext('2d');
		if (trendChart) trendChart.destroy();
		trendChart = new Chart(ctx, {
			type: 'bar',
			data: {
				labels: trend.labels,
				datasets: [{
					label: 'Omset (Rp)',
					data: trend.values,
					backgroundColor: 'rgba(37, 99, 235, 0.82)',
					borderColor: '#1d4ed8',
					borderWidth: 1,
					borderRadius: 6,
					maxBarThickness: 42
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				plugins: {
					legend: { display: false },
					tooltip: {
						callbacks: {
							label: function (ctx) {
								const idx = ctx.dataIndex;
								const cnt = trend.counts[idx] || 0;
								return fmtRp(ctx.raw) + ' (' + cnt + ' PO)';
							}
						}
					}
				},
				scales: {
					y: {
						beginAtZero: true,
						ticks: { callback: function (v) { return fmtCompact(v); } },
						grid: { color: '#f1f5f9' }
					},
					x: { grid: { display: false } }
				}
			}
		});
	}

	function renderTypeChart(byType) {
		const ctx = document.getElementById('chartTypeShare').getContext('2d');
		if (typeChart) typeChart.destroy();
		const labels = byType.map(x => x.type_marketing);
		const values = byType.map(x => x.omset);
		const colors = labels.map(l => typeColors[l] || '#64748b');

		typeChart = new Chart(ctx, {
			type: 'doughnut',
			data: {
				labels: labels.length ? labels : ['Belum ada data'],
				datasets: [{
					data: values.length ? values : [1],
					backgroundColor: values.length ? colors : ['#e2e8f0'],
					borderWidth: 2,
					borderColor: '#fff'
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				cutout: '62%',
				plugins: {
					legend: { position: 'bottom', labels: { boxWidth: 11, font: { size: 11.5 } } },
					tooltip: {
						callbacks: {
							label: function (ctx) {
								if (!values.length) return 'Belum ada transaksi';
								const item = byType[ctx.dataIndex];
								return item.type_marketing + ': ' + fmtRp(item.omset) + ' (' + item.pct_kontribusi + '%)';
							}
						}
					}
				}
			}
		});
	}

	function renderTypeTable(rows) {
		$('#cntType').text(rows.length);
		if (!rows.length) {
			$('#tbodyType').html('<tr><td colspan="8" class="text-center text-muted py-4">Belum ada data omset pada periode ini.</td></tr>');
			return;
		}
		let html = '';
		rows.forEach(function (r, idx) {
			html += '<tr class="omset-row-click" data-filter-type="' + escHtml(r.type_marketing) + '">' +
				'<td>' + (idx + 1) + '</td>' +
				'<td>' + typeBadge(r.type_marketing) + '</td>' +
				'<td class="text-center font-weight-bold">' + r.transaksi + '</td>' +
				'<td class="text-right font-weight-bold text-primary">' + fmtRp(r.omset) + '</td>' +
				'<td class="text-right text-muted">' + fmtRp(r.grand_total) + '</td>' +
				'<td class="text-right">' + (r.target > 0 ? fmtRp(r.target) : '<span class="text-muted">-</span>') + '</td>' +
				'<td>' + (r.target > 0 ? progressHtml(r.pct_target) : '<span class="text-muted">-</span>') + '</td>' +
				'<td class="text-right font-weight-bold">' + r.pct_kontribusi.toFixed(1) + '%</td>' +
				'</tr>';
		});
		$('#tbodyType').html(html);
	}

	function renderMarketingTable(rows) {
		const activeRows = rows.filter(function (r) { return (Number(r.omset) || 0) > 0; });
		$('#cntMarketing').text(activeRows.length);
		if (!activeRows.length) {
			const isDaily = currentPeriode === 'harian';
			const emptyHead = isDaily
				? 'Belum Ada Pencapaian Hari Ini!'
				: 'Belum Ada Pencapaian pada Periode Ini!';
			const emptySub = isDaily
				? 'Segera Tingkatkan Aktivitas dan Raih Target Harian Anda !'
				: 'Segera Tingkatkan Aktivitas dan Raih Target Anda !';
			$('#tbodyMarketing').html(
				'<tr><td colspan="9" class="p-3">' +
				'<div class="text-center p-4" style="background:linear-gradient(135deg,#fffbeb 0%,#fff1f2 52%,#fef2f2 100%);border:1.5px dashed #fca5a5;border-radius:14px;">' +
					'<div class="d-inline-flex align-items-center justify-content-center mb-2" style="width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#f97316,#ef4444,#ec4899);color:#fff;font-size:20px;box-shadow:0 8px 16px -4px rgba(239,68,68,0.4);"><i class="fas fa-rocket"></i></div>' +
					'<div class="font-weight-bold" style="color:#dc2626;font-size:15px;">🔥 ' + escHtml(emptyHead) + '</div>' +
					'<div class="font-weight-bold mt-1" style="color:#b91c1c;font-size:12.5px;">' + escHtml(emptySub) + ' 🚀</div>' +
				'</div></td></tr>'
			);
			return;
		}
		let html = '';
		activeRows.forEach(function (r, idx) {
			const hasOmset = (Number(r.omset) || 0) > 0;
			const rankCls = idx === 0 ? 'r1' : (idx === 1 ? 'r2' : (idx === 2 ? 'r3' : ''));
			const rankCell = hasOmset
				? '<span class="omset-rank ' + rankCls + '">' + (idx + 1) + '</span>'
				: '<span class="text-muted">-</span>';
			html += '<tr class="omset-row-click" data-filter-mkt="' + r.marketing_id + '">' +
				'<td>' + rankCell + '</td>' +
				'<td><div class="font-weight-bold">' + escHtml(r.nama) + '</div><small class="text-muted">' + escHtml(r.jabatan) + '</small></td>' +
				'<td>' + typeBadge(r.type_marketing) + '</td>' +
				'<td><span class="badge badge-light border">' + escHtml(r.kantor_unit) + '</span></td>' +
				'<td class="text-center font-weight-bold">' + r.transaksi + '</td>' +
				'<td class="text-right font-weight-bold text-primary">' + fmtRp(r.omset) + '</td>' +
				'<td class="text-right">' + (r.target > 0 ? fmtRp(r.target) : '<span class="text-muted">-</span>') + '</td>' +
				'<td>' + (r.target > 0 ? progressHtml(r.pct_target) : '<span class="text-muted">-</span>') + '</td>' +
				'<td class="text-right font-weight-bold">' + r.pct_kontribusi.toFixed(1) + '%</td>' +
				'</tr>';
		});
		$('#tbodyMarketing').html(html);
	}

	function renderKantorTable(rows) {
		$('#cntKantor').text(rows.length);
		if (!rows.length) {
			$('#tbodyKantor').html('<tr><td colspan="6" class="text-center text-muted py-4">Belum ada data kantor / unit pada periode ini.</td></tr>');
			return;
		}
		let html = '';
		rows.forEach(function (r, idx) {
			html += '<tr class="omset-row-click" data-filter-kantor="' + escHtml(r.kantor_unit) + '">' +
				'<td>' + (idx + 1) + '</td>' +
				'<td class="font-weight-bold">' + escHtml(r.kantor_unit) + '</td>' +
				'<td class="text-center font-weight-bold">' + r.transaksi + '</td>' +
				'<td class="text-right font-weight-bold text-primary">' + fmtRp(r.omset) + '</td>' +
				'<td class="text-right text-muted">' + fmtRp(r.grand_total) + '</td>' +
				'<td>' + progressHtml(r.pct_kontribusi) + '</td>' +
				'</tr>';
		});
		$('#tbodyKantor').html(html);
	}

	function renderProdukTable(rows) {
		$('#cntProduk').text(rows.length);
		if (!rows.length) {
			$('#tbodyProduk').html('<tr><td colspan="7" class="text-center text-muted py-4">Belum ada data produk pada periode ini.</td></tr>');
			return;
		}
		let html = '';
		rows.forEach(function (r, idx) {
			html += '<tr>' +
				'<td>' + (idx + 1) + '</td>' +
				'<td class="font-weight-bold">' + escHtml(r.nama_produk) + '</td>' +
				'<td class="text-muted">' + escHtml(r.tipe_barang) + '</td>' +
				'<td class="text-right font-weight-bold">' + (Number(r.qty) || 0).toLocaleString('id-ID') + '</td>' +
				'<td class="text-center">' + r.transaksi + '</td>' +
				'<td class="text-right font-weight-bold text-primary">' + fmtRp(r.omset) + '</td>' +
				'<td class="text-right">' + r.pct_kontribusi.toFixed(1) + '%</td>' +
				'</tr>';
		});
		$('#tbodyProduk').html(html);
	}

	function renderTransaksiTable(rows) {
		$('#cntTrx').text(rows.length);
		if (!rows.length) {
			$('#tbodyTransaksi').html('<tr><td colspan="8" class="text-center text-muted py-4">Belum ada transaksi pada periode ini.</td></tr>');
			return;
		}
		let html = '';
		rows.forEach(function (r) {
			const kodeLink = r.detail_url
				? '<a href="' + escHtml(r.detail_url) + '" target="_blank" class="font-weight-bold text-primary">' + escHtml(r.kode) + '</a>'
				: '<span class="font-weight-bold">' + escHtml(r.kode) + '</span>';
			const visBadge = r.is_visilab === 1 ? ' <span class="badge badge-success" style="font-size:10px;">Visilab</span>' : '';
			html += '<tr>' +
				'<td class="text-nowrap">' + escHtml(r.tanggal) + '</td>' +
				'<td>' + kodeLink + '<br><small class="text-muted">' + escHtml(r.no_po) + '</small></td>' +
				'<td>' + escHtml(r.customer) + visBadge + '</td>' +
				'<td class="font-weight-bold">' + escHtml(r.nama_marketing) + '</td>' +
				'<td>' + typeBadge(r.type_marketing) + '<br><small class="text-muted">' + escHtml(r.kantor_unit) + '</small></td>' +
				'<td style="max-width:240px;">' + escHtml(r.produk) + '</td>' +
				'<td class="text-right font-weight-bold text-nowrap">' + fmtRp(r.omset) + '</td>' +
				'<td><span class="badge badge-light border">' + escHtml(r.status) + '</span></td>' +
				'</tr>';
		});
		$('#tbodyTransaksi').html(html);
	}

	function renderActiveFilterBar() {
		const pills = [];
		const fType = $('#fltType').val();
		const fKantor = $('#fltKantor').val();
		const fMkt = $('#fltMarketing').val();
		const fVisilab = $('#fltVisilab').val();
		const fProduk = ($('#fltProduk').val() || '').trim();

		if (fType) pills.push({ target: '#fltType', label: 'Type: ' + fType });
		if (fKantor) pills.push({ target: '#fltKantor', label: 'Kantor: ' + fKantor });
		if (fMkt) {
			const mktLabel = $('#fltMarketing option:selected').text().replace(/\s*\([^)]*\)\s*$/, '');
			pills.push({ target: '#fltMarketing', label: 'Marketing: ' + (mktLabel || fMkt) });
		}
		if (fVisilab && fVisilab !== 'all') {
			pills.push({ target: '#fltVisilab', resetVal: 'all', label: 'Visilab: ' + $('#fltVisilab option:selected').text() });
		}
		if (fProduk) pills.push({ target: '#fltProduk', label: 'Produk: "' + fProduk + '"' });

		if (!pills.length) {
			$('#activeFilterBar').addClass('d-none').removeClass('d-flex');
			return;
		}
		let html = '<span class="small font-weight-bold text-primary mr-1"><i class="fas fa-filter mr-1"></i>Filter Aktif:</span>';
		pills.forEach(function (p) {
			html += '<button type="button" class="btn btn-xs btn-light border text-dark btn-remove-filter" data-target="' + p.target + '" data-reset="' + (p.resetVal || '') + '" style="padding:2px 8px; font-size:11.5px; border-radius:999px;">' +
				escHtml(p.label) + ' <i class="fas fa-times text-danger ml-1"></i></button>';
		});
		$('#activeFilterBadges').html(html);
		$('#activeFilterBar').removeClass('d-none').addClass('d-flex');
	}

	function resetAllFilters() {
		$('#fltType, #fltKantor, #fltMarketing, #fltPajak, #fltProduk').val('');
		$('#fltVisilab').val('all');
		renderActiveFilterBar();
		fetchOmsetData();
	}

	// Event Listeners
	$('.btn-periode').on('click', function () {
		$('.btn-periode').removeClass('active');
		$(this).addClass('active');
		currentPeriode = $(this).data('periode');
		syncPeriodeInputs();
		fetchOmsetData();
	});

	$('#fltTanggal, #fltTahun, #fltBulan, #fltMinggu, #fltSource, #fltNilaiMode, #fltType, #fltKantor, #fltMarketing, #fltVisilab, #fltPajak').on('change', function () {
		syncPeriodeInputs();
		renderActiveFilterBar();
		fetchOmsetData();
	});

	$('#fltProduk').on('input', function () {
		clearTimeout(produkDebounce);
		renderActiveFilterBar();
		produkDebounce = setTimeout(fetchOmsetData, 350);
	});

	$('#btnResetFilter, #btnClearDrilldown').on('click', resetAllFilters);

	$(document).on('click', '.btn-remove-filter', function () {
		const target = $(this).data('target');
		const resetVal = $(this).data('reset') || '';
		$(target).val(resetVal);
		renderActiveFilterBar();
		fetchOmsetData();
	});

	$('#btnManualRefresh').on('click', fetchOmsetData);

	$('#btnToggleAutoRefresh').on('click', function () {
		autoRefreshEnabled = !autoRefreshEnabled;
		$('#autoRefreshState').text(autoRefreshEnabled ? 'ON' : 'OFF');
		restartAutoRefresh();
	});

	// Click-to-drilldown from summary tables (click again to clear)
	$(document).on('click', '[data-filter-type]', function () {
		const val = $(this).data('filter-type');
		$('#fltMarketing').val('');
		if ($('#fltType').val() === val) {
			$('#fltType').val('');
		} else {
			$('#fltType').val(val);
			$('#omsetTabs a[href="#tabMarketing"]').tab('show');
		}
		renderActiveFilterBar();
		fetchOmsetData();
	});
	$(document).on('click', '[data-filter-mkt]', function () {
		const val = String($(this).data('filter-mkt'));
		if ($('#fltMarketing').val() === val) {
			$('#fltMarketing').val('');
		} else {
			$('#fltMarketing').val(val);
			$('#omsetTabs a[href="#tabTransaksi"]').tab('show');
		}
		renderActiveFilterBar();
		fetchOmsetData();
	});
	$(document).on('click', '[data-filter-kantor]', function () {
		const val = $(this).data('filter-kantor');
		$('#fltMarketing').val('');
		if ($('#fltKantor').val() === val) {
			$('#fltKantor').val('');
		} else {
			$('#fltKantor').val(val);
			$('#omsetTabs a[href="#tabTransaksi"]').tab('show');
		}
		renderActiveFilterBar();
		fetchOmsetData();
	});

	function restartAutoRefresh() {
		if (autoRefreshTimer) clearInterval(autoRefreshTimer);
		if (autoRefreshEnabled) {
			autoRefreshTimer = setInterval(fetchOmsetData, 60000);
		}
	}

	// Mapping Modal (Admin/HRD/Eksekutif)
	$('#btnOpenMappingModal').on('click', function () {
		$('#modalMappingType').modal('show');
		$('#tbodyMappingEditor').html('<tr><td colspan="4" class="text-center text-muted py-3">Memuat...</td></tr>');
		$.getJSON(baseUrl + 'omset_marketing/mapping_list', function (res) {
			if (!res || res.status !== 'success') return;
			let html = '';
			res.users.forEach(function (u) {
				let typeOpts = '';
				res.type_options.forEach(function (opt) {
					typeOpts += '<option value="' + escHtml(opt) + '"' + (u.type_marketing === opt ? ' selected' : '') + '>' + escHtml(opt) + '</option>';
				});
				let kantorOpts = '';
				res.kantor_options.forEach(function (opt) {
					kantorOpts += '<option value="' + escHtml(opt) + '"' + (u.kantor_unit === opt ? ' selected' : '') + '>' + escHtml(opt) + '</option>';
				});
				html += '<tr data-uid="' + u.pengguna_id + '">' +
					'<td><div class="font-weight-bold">' + escHtml(u.nama) + '</div><small class="text-muted">' + escHtml(u.jabatan) + ' &bull; ' + escHtml(u.nama_divisi) + '</small></td>' +
					'<td><select class="form-control form-control-sm map-type">' + typeOpts + '</select></td>' +
					'<td><select class="form-control form-control-sm map-kantor">' + kantorOpts + '</select></td>' +
					'<td><input type="text" class="form-control form-control-sm map-catatan" value="' + escHtml(u.catatan || '') + '" placeholder="Opsional"></td>' +
					'</tr>';
			});
			$('#tbodyMappingEditor').html(html);
		});
	});

	$('#btnSaveMapping').on('click', function () {
		const items = [];
		$('#tbodyMappingEditor tr[data-uid]').each(function () {
			items.push({
				pengguna_id:    $(this).data('uid'),
				type_marketing: $(this).find('.map-type').val(),
				kantor_unit:    $(this).find('.map-kantor').val(),
				catatan:        $(this).find('.map-catatan').val()
			});
		});
		const $btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Menyimpan...');
		$.ajax({
			url: baseUrl + 'omset_marketing/save_mapping',
			type: 'POST',
			dataType: 'json',
			data: { items: items, csrf_token: typeof token !== 'undefined' ? token : '' }
		}).done(function (res) {
			if (res && res.status === 'success') {
				$('#modalMappingType').modal('hide');
				if (typeof Swal !== 'undefined') {
					Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.message, timer: 2000, showConfirmButton: false });
				}
				fetchOmsetData();
			} else if (typeof Swal !== 'undefined') {
				Swal.fire({ icon: 'error', title: 'Gagal', text: (res && res.message) ? res.message : 'Gagal menyimpan mapping.' });
			}
		}).fail(function () {
			if (typeof Swal !== 'undefined') {
				Swal.fire({ icon: 'error', title: 'Gagal', text: 'Terjadi kesalahan saat menyimpan mapping.' });
			}
		}).always(function () {
			$btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Simpan Mapping');
		});
	});

	syncPeriodeInputs();
	fetchOmsetData();
	restartAutoRefresh();
});
</script>
