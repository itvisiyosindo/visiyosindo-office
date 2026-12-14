<?php
defined('BASEPATH') or exit('No direct script access allowed');

$wId    = isset($omset_widget_id) && $omset_widget_id !== '' ? $omset_widget_id : 'dashOmsetWidget';
$wTahun = isset($omset_widget_tahun) ? (int) $omset_widget_tahun : (int) date('Y');
$wBulan = isset($omset_widget_bulan) ? (int) $omset_widget_bulan : (int) date('n');
$wFrom  = isset($omset_widget_from) ? (string) $omset_widget_from : 'home';
$wUrl   = base_url('omset_marketing' . ($wFrom === 'home' ? '?from=home' : ''));
?>

<style>
	.dash-omset-widget {
		position: relative;
		overflow: hidden;
		background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
		border: 1px solid rgba(226, 232, 240, 0.95);
		border-radius: 16px;
		box-shadow: 0 6px 22px -4px rgba(15, 23, 42, 0.06);
		padding: 16px 18px 14px 18px;
		height: 100%;
		display: flex;
		flex-direction: column;
	}
	.dash-omset-widget::before {
		content: "";
		position: absolute;
		top: 0; left: 0; right: 0; height: 3.5px;
		background: linear-gradient(90deg, #10b981 0%, #0ea5e9 50%, #2563eb 100%);
	}
	.dash-omset-head {
		display: flex;
		align-items: flex-start;
		justify-content: space-between;
		flex-wrap: wrap;
		gap: 8px;
		padding-bottom: 10px;
		margin-bottom: 10px;
		border-bottom: 1px solid #eef2f7;
	}
	.dash-omset-toolbar {
		display: flex;
		align-items: center;
		justify-content: space-between;
		flex-wrap: wrap;
		gap: 8px;
		margin-bottom: 10px;
	}
	.dash-omset-icon {
		width: 34px; height: 34px; border-radius: 10px;
		background: linear-gradient(135deg, #10b981 0%, #0ea5e9 100%);
		color: #fff; display: inline-flex; align-items: center; justify-content: center;
		font-size: 14px; flex-shrink: 0;
		box-shadow: 0 4px 12px -2px rgba(16, 185, 129, 0.4);
	}
	.dash-omset-live {
		display: inline-flex; align-items: center; gap: 5px;
		font-size: 10px; font-weight: 800; letter-spacing: 0.4px;
		color: #059669; background: #ecfdf5; border: 1px solid #a7f3d0;
		padding: 2px 8px; border-radius: 999px;
	}
	.dash-omset-live-dot {
		width: 6px; height: 6px; border-radius: 50%; background: #10b981;
		box-shadow: 0 0 6px #10b981; animation: dashOmsetPulse 1.8s infinite;
	}
	@keyframes dashOmsetPulse {
		0%, 100% { transform: scale(1); opacity: 1; }
		50% { transform: scale(1.45); opacity: 0.55; }
	}
	.dash-omset-periode {
		display: inline-flex;
		align-items: center;
		background: #f1f5f9;
		border: 1px solid #e2e8f0;
		border-radius: 8px;
		padding: 2px;
		gap: 2px;
	}
	.dash-omset-periode .omset-w-pbtn {
		border: none;
		background: transparent;
		color: #475569;
		font-size: 11px;
		font-weight: 700;
		padding: 4px 10px;
		border-radius: 6px;
		line-height: 1.2;
		cursor: pointer;
		transition: all 0.15s ease;
	}
	.dash-omset-periode .omset-w-pbtn:hover {
		color: #0f172a;
		background: rgba(255, 255, 255, 0.7);
	}
	.dash-omset-periode .omset-w-pbtn.active {
		background: #1d4ed8;
		color: #fff;
		box-shadow: 0 1px 3px rgba(29, 78, 216, 0.3);
	}
	.dash-omset-kpi {
		padding: 8px 10px; border-radius: 10px; height: 100%;
	}
	.dash-omset-kpi-lbl { font-size: 10.5px; font-weight: 700; }
	.dash-omset-kpi-val { font-size: 14px; font-weight: 800; line-height: 1.25; margin: 2px 0; }
	.dash-omset-kpi-sub { font-size: 10px; line-height: 1.2; }
	.dash-omset-subtabs {
		display: flex; align-items: center; justify-content: space-between;
		gap: 6px; margin: 10px 0 8px; flex-wrap: wrap;
	}
	.dash-omset-subtabs .btn-tab {
		font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 999px;
		border: 1px solid #e2e8f0; background: #fff; color: #475569; cursor: pointer;
	}
	.dash-omset-subtabs .btn-tab.active {
		background: #0f172a; border-color: #0f172a; color: #fff;
	}
	.dash-omset-list { flex: 1; min-height: 120px; }
	.dash-omset-row {
		padding: 6px 8px; border-radius: 8px; margin-bottom: 6px;
		background: #fff; border: 1px solid #eef2f7;
	}
	.dash-omset-bar-bg {
		height: 5px; border-radius: 999px; background: #e2e8f0; overflow: hidden; margin-top: 4px;
	}
	.dash-omset-bar-fill { height: 100%; border-radius: 999px; transition: width 0.35s ease; }
	.dash-omset-cta {
		font-size: 11.5px; font-weight: 700; color: #2563eb; text-decoration: none;
		padding: 3px 9px; border-radius: 8px; background: #eff6ff; border: 1px solid #bfdbfe;
		white-space: nowrap;
	}
	.dash-omset-cta:hover { background: #2563eb; color: #fff; text-decoration: none; }
</style>

<div class="dash-omset-widget" id="<?= htmlspecialchars($wId) ?>" data-tahun="<?= $wTahun ?>" data-bulan="<?= $wBulan ?>">
	<div class="dash-omset-head">
		<div class="d-flex align-items-center" style="gap: 8px; min-width: 0;">
			<span class="dash-omset-icon"><i class="fas fa-chart-line"></i></span>
			<div style="min-width: 0;">
				<div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
					<span class="font-weight-bold" style="color: #0f172a; font-size: 14.5px;">Omset Marketing</span>
					<span class="dash-omset-live"><span class="dash-omset-live-dot"></span> LIVE</span>
				</div>
				<div class="text-muted omset-w-periode-lbl text-truncate" style="font-size: 11px;">Memuat periode...</div>
			</div>
		</div>
		<a href="<?= $wUrl ?>" class="dash-omset-cta flex-shrink-0">
			Detail <i class="fas fa-arrow-right" style="font-size: 10px;"></i>
		</a>
	</div>

	<div class="dash-omset-toolbar">
		<div class="dash-omset-periode" role="group" aria-label="Periode Omset">
			<button type="button" class="omset-w-pbtn" data-periode="mingguan">Minggu</button>
			<button type="button" class="omset-w-pbtn active" data-periode="bulanan">Bulan</button>
			<button type="button" class="omset-w-pbtn" data-periode="tahunan">Tahun</button>
		</div>
		<div class="d-flex align-items-center" style="gap: 5px;">
			<select class="form-control form-control-sm omset-w-source" style="height: 26px; padding: 0 8px; font-size: 11px; width: auto; border-radius: 7px;">
				<option value="po_masuk">PO Masuk</option>
				<option value="target_penjualan">Realisasi Target</option>
			</select>
			<button type="button" class="btn btn-xs btn-light border omset-w-refresh" title="Refresh realtime" style="height: 26px; padding: 0 8px; font-size: 11px; border-radius: 7px;">
				<i class="fas fa-sync-alt"></i>
			</button>
		</div>
	</div>

	<!-- 3 Mini KPI -->
	<div class="row" style="margin-left: -4px; margin-right: -4px;">
		<div class="col-4 px-1">
			<div class="dash-omset-kpi" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
				<div class="dash-omset-kpi-lbl" style="color: #166534;">Total Omset</div>
				<div class="dash-omset-kpi-val omset-w-total" style="color: #14532d;">Rp 0</div>
				<div class="dash-omset-kpi-sub omset-w-grand" style="color: #4d7c0f;">Inc. PPN: Rp 0</div>
			</div>
		</div>
		<div class="col-4 px-1">
			<div class="dash-omset-kpi" style="background: #eff6ff; border: 1px solid #bfdbfe;">
				<div class="dash-omset-kpi-lbl" style="color: #1e40af;">Target</div>
				<div class="dash-omset-kpi-val omset-w-pct" style="color: #1e3a8a;">-</div>
				<div class="dash-omset-kpi-sub omset-w-target" style="color: #2563eb;">Target: Rp 0</div>
			</div>
		</div>
		<div class="col-4 px-1">
			<div class="dash-omset-kpi" style="background: #f8fafc; border: 1px solid #e2e8f0;">
				<div class="dash-omset-kpi-lbl" style="color: #475569;">Transaksi</div>
				<div class="dash-omset-kpi-val omset-w-trx" style="color: #0f172a;">0 PO</div>
				<div class="dash-omset-kpi-sub omset-w-avg" style="color: #64748b;">Avg: Rp 0</div>
			</div>
		</div>
	</div>

	<!-- Mini Tabs -->
	<div class="dash-omset-subtabs">
		<div class="d-flex flex-wrap" style="gap: 4px;">
			<button type="button" class="btn-tab omset-w-tab active" data-tab="type">Type Marketing</button>
			<button type="button" class="btn-tab omset-w-tab" data-tab="marketing">Per Marketing</button>
			<button type="button" class="btn-tab omset-w-tab" data-tab="produk">Produk</button>
		</div>
	</div>

	<!-- Dynamic Breakdown List -->
	<div class="dash-omset-list omset-w-body">
		<div class="text-center text-muted py-4" style="font-size: 12px;">
			<i class="fas fa-spinner fa-spin mr-1"></i> Memuat data omset realtime...
		</div>
	</div>

	<div class="d-flex justify-content-between align-items-center pt-1 mt-1" style="border-top: 1px dashed #e2e8f0; font-size: 10.5px; color: #64748b;">
		<span class="omset-w-sync">Menunggu sinkronisasi...</span>
		<a href="<?= $wUrl ?>" class="text-primary font-weight-bold">Buka Filter Lengkap &amp; Grafik &rarr;</a>
	</div>
</div>

<script>
(function () {
	var initWidget = function () {
		var root = document.getElementById('<?= htmlspecialchars($wId) ?>');
		if (!root || root.getAttribute('data-init') === '1') return;
		root.setAttribute('data-init', '1');

		var baseUrl = "<?= base_url() ?>";
		var tahun   = parseInt(root.getAttribute('data-tahun'), 10) || (new Date()).getFullYear();
		var bulan   = parseInt(root.getAttribute('data-bulan'), 10) || ((new Date()).getMonth() + 1);
		var periode = 'bulanan';
		var activeTab = 'type';
		var lastPayload = null;

		var typeColors = {
			'Personal Marketing': '#2563eb',
			'Digital Marketing':  '#8b5cf6',
			'Leader':             '#f59e0b',
			'Kantor / CRO':       '#06b6d4',
			'Visilab':            '#10b981',
			'After Sales':        '#ec4899',
			'Lainnya':            '#64748b'
		};

		function fmtCompact(val) {
			var n = Number(val) || 0;
			if (n >= 1e9) return 'Rp ' + (n / 1e9).toFixed(2).replace('.', ',') + ' M';
			if (n >= 1e6) return 'Rp ' + (n / 1e6).toFixed(1).replace('.', ',') + ' Jt';
			if (n >= 1e3) return 'Rp ' + Math.round(n / 1e3).toLocaleString('id-ID') + ' Rb';
			return 'Rp ' + Math.round(n).toLocaleString('id-ID');
		}

		function esc(s) {
			return String(s == null ? '' : s)
				.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
				.replace(/"/g, '&quot;');
		}

		function renderList() {
			var body = root.querySelector('.omset-w-body');
			if (!lastPayload) return;
			var rows = [];
			if (activeTab === 'type') rows = lastPayload.by_type || [];
			else if (activeTab === 'marketing') rows = lastPayload.by_marketing || [];
			else rows = lastPayload.by_produk || [];

			if (!rows.length) {
				body.innerHTML = '<div class="text-center text-muted py-4" style="font-size:12px;">Belum ada data omset pada periode ini.</div>';
				return;
			}

			var html = '';
			rows.slice(0, 5).forEach(function (r, idx) {
				var title = '', sub = '', val = 0, pct = 0, color = '#2563eb';
				if (activeTab === 'type') {
					title = r.type_marketing;
					sub   = r.transaksi + ' PO &bull; ' + (r.pct_kontribusi || 0).toFixed(1) + '%';
					val   = r.omset;
					pct   = r.pct_kontribusi || 0;
					color = typeColors[r.type_marketing] || '#64748b';
				} else if (activeTab === 'marketing') {
					title = '#' + (idx + 1) + ' ' + r.nama;
					sub   = r.type_marketing + ' &bull; ' + r.transaksi + ' PO' + (r.target > 0 ? (' &bull; Target ' + r.pct_target.toFixed(0) + '%') : '');
					val   = r.omset;
					pct   = r.target > 0 ? Math.min(100, r.pct_target) : (r.pct_kontribusi || 0);
					color = typeColors[r.type_marketing] || '#2563eb';
				} else {
					title = r.nama_produk;
					sub   = 'Qty ' + (Number(r.qty) || 0).toLocaleString('id-ID') + ' &bull; ' + r.transaksi + ' PO';
					val   = r.omset;
					pct   = r.pct_kontribusi || 0;
					color = '#0ea5e9';
				}
				html += '<div class="dash-omset-row">' +
					'<div class="d-flex justify-content-between align-items-center" style="gap:8px;">' +
						'<div style="min-width:0;">' +
							'<div class="font-weight-bold text-dark text-truncate" style="font-size:12px;" title="' + esc(title) + '">' + esc(title) + '</div>' +
							'<div class="text-muted" style="font-size:10.5px;">' + sub + '</div>' +
						'</div>' +
						'<div class="font-weight-bold text-nowrap" style="font-size:12.5px; color:' + color + ';">' + fmtCompact(val) + '</div>' +
					'</div>' +
					'<div class="dash-omset-bar-bg"><div class="dash-omset-bar-fill" style="width:' + Math.min(100, Math.max(2, pct)) + '%; background:' + color + ';"></div></div>' +
				'</div>';
			});
			body.innerHTML = html;
		}

		function loadData() {
			var srcSel = root.querySelector('.omset-w-source');
			var source = srcSel ? srcSel.value : 'po_masuk';
			var qs = 'source=' + encodeURIComponent(source) +
				'&periode=' + encodeURIComponent(periode) +
				'&tahun=' + encodeURIComponent(tahun) +
				'&bulan=' + encodeURIComponent(bulan);

			fetch(baseUrl + 'omset_marketing/data?' + qs, {
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			})
			.then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
			.then(function (res) {
				if (!res || res.status !== 'success' || !res.data) throw new Error('Invalid');
				var d = res.data;
				lastPayload = d;
				var s = d.summary;
				var m = d.meta;
				root.querySelector('.omset-w-periode-lbl').textContent = m.periode_label;
				root.querySelector('.omset-w-total').textContent       = fmtCompact(s.total_omset);
				root.querySelector('.omset-w-grand').textContent       = 'Inc. PPN: ' + fmtCompact(s.total_grand_total);
				root.querySelector('.omset-w-pct').textContent         = s.total_target > 0 ? (s.pct_target.toFixed(1) + '%') : '-';
				root.querySelector('.omset-w-target').textContent      = 'Target: ' + (s.total_target > 0 ? fmtCompact(s.total_target) : 'Belum diset');
				root.querySelector('.omset-w-trx').textContent         = s.total_transaksi + ' PO';
				root.querySelector('.omset-w-avg').textContent         = 'Avg: ' + fmtCompact(s.avg_transaksi);
				root.querySelector('.omset-w-sync').textContent        = 'Update: ' + m.server_time;
				renderList();
			})
			.catch(function () {
				root.querySelector('.omset-w-body').innerHTML = '<div class="text-center text-muted py-3" style="font-size:12px;">Gagal memuat data omset.</div>';
			});
		}

		root.querySelectorAll('.omset-w-pbtn').forEach(function (btn) {
			btn.addEventListener('click', function () {
				root.querySelectorAll('.omset-w-pbtn').forEach(function (b) { b.classList.remove('active'); });
				btn.classList.add('active');
				periode = btn.getAttribute('data-periode');
				loadData();
			});
		});

		root.querySelectorAll('.omset-w-tab').forEach(function (btn) {
			btn.addEventListener('click', function () {
				root.querySelectorAll('.omset-w-tab').forEach(function (b) { b.classList.remove('active'); });
				btn.classList.add('active');
				activeTab = btn.getAttribute('data-tab');
				renderList();
			});
		});

		var srcSel = root.querySelector('.omset-w-source');
		if (srcSel) srcSel.addEventListener('change', loadData);

		var refBtn = root.querySelector('.omset-w-refresh');
		if (refBtn) refBtn.addEventListener('click', loadData);

		loadData();
		setInterval(loadData, 60000);
	};

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initWidget);
	} else {
		initWidget();
	}
})();
</script>
