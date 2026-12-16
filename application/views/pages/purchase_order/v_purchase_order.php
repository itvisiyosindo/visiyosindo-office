<header class="page-header">
	<h2><i class="icons icon-user-follow"></i>&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
		<ol class="breadcrumbs">
			<li><span><?= $page_desc ?></span></li>
		</ol>
	</div>
</header>

<div class="row">
	<div class="col">
		<?php
		$cntReadyFc     = count($ready_forecasts ?? []);
		$cntReadyIndent = count($ready_indents_no_forecast ?? []);
		$totalReadyQueue = $cntReadyFc + $cntReadyIndent;
		?>
		<!-- ANTREAN SIAP PENGAJUAN PO SUPPLIER (INTEGRASI PO FORECAST & PO INDENT) -->
		<div class="card mb-3" style="border:1px solid #cbd5e1;">
			<div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap" style="background:#f8fafc; gap:8px;">
				<div>
					<strong class="text-dark"><i class="fas fa-clipboard-list text-primary mr-1"></i> Daftar Siap Pengajuan PO Supplier (Warehouse)</strong>
					<span class="badge badge-primary ml-1"><?= $cntReadyFc ?> Dari PO Forecast</span>
					<span class="badge badge-success ml-1"><?= $cntReadyIndent ?> PO Indent Tanpa Forecast</span>
				</div>
				<a href="<?= base_url('purchase_order/show/pengajuan/purchase_order') ?>" id="btn-a-gc" class="btn btn-sm btn-success font-weight-bold">
					<i class="fas fa-plus"></i>&nbsp;&nbsp;Ajukan Purchase Order Manual
				</a>
			</div>
			<div class="card-body p-2">
				<?php if ($totalReadyQueue === 0): ?>
					<div class="text-center text-muted py-2 small">
						<i class="fas fa-check-circle text-success mr-1"></i> Belum ada PO Forecast disetujui atau PO Indent (Tanpa Forecast) yang menunggu pengajuan PO Supplier.
					</div>
				<?php else: ?>
					<ul class="nav nav-tabs mb-2" role="tablist" style="font-size:12.5px;">
						<li class="nav-item">
							<a class="nav-link <?= $cntReadyFc > 0 ? 'active font-weight-bold' : '' ?>" data-toggle="tab" href="#tabPoReadyForecast" role="tab">
								PO Forecast Disetujui <span class="badge badge-primary ml-1"><?= $cntReadyFc ?></span>
							</a>
						</li>
						<li class="nav-item">
							<a class="nav-link <?= ($cntReadyFc === 0 && $cntReadyIndent > 0) ? 'active font-weight-bold' : '' ?>" data-toggle="tab" href="#tabPoReadyNoFc" role="tab">
								PO Indent — Tidak Ada Forecast <span class="badge badge-success ml-1"><?= $cntReadyIndent ?></span>
							</a>
						</li>
					</ul>
					<div class="tab-content">
						<!-- TAB 1: PO FORECAST DISETUJUI -->
						<div class="tab-pane fade <?= $cntReadyFc > 0 ? 'show active' : '' ?>" id="tabPoReadyForecast" role="tabpanel">
							<?php if (empty($ready_forecasts)): ?>
								<div class="text-center text-muted py-2 small">Tidak ada PO Forecast disetujui yang menunggu pengajuan PO Supplier.</div>
							<?php else: ?>
								<div class="table-responsive">
									<table class="table table-sm table-bordered table-hover mb-0" style="font-size:12.5px;">
										<thead class="thead-light">
											<tr>
												<th>Kode PO Forecast</th>
												<th>Kategori Barang</th>
												<th>Diajukan Oleh</th>
												<th class="text-center">Item / Total Qty</th>
												<th>PO Indent Terhubung</th>
												<th class="text-center" style="width:170px;">Aksi Warehouse</th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ($ready_forecasts as $rf): ?>
												<tr>
													<td class="align-middle">
														<a href="<?= base_url('forecast/show/detail_data/' . (int) $rf->id_kategori . '/' . (int) $rf->id) ?>" target="_blank" class="font-weight-bold">
															<?= htmlspecialchars($rf->kode) ?>
														</a>
														<div class="text-muted" style="font-size:11px;"><?= !empty($rf->created_at) ? date('d-m-Y', strtotime($rf->created_at)) : '-' ?></div>
													</td>
													<td class="align-middle"><?= htmlspecialchars($rf->nama_kategori ?: '-') ?></td>
													<td class="align-middle"><?= htmlspecialchars($rf->nama_pengaju ?: '-') ?></td>
													<td class="text-center align-middle">
														<span class="badge badge-info"><?= (int) $rf->jumlah_item ?> item</span>
														<span class="badge badge-dark"><?= (int) $rf->total_qty ?> unit</span>
													</td>
													<td class="align-middle small">
														<?php if (!empty($rf->linked_indents)): ?>
															<?php foreach ($rf->linked_indents as $li): ?>
																<span class="badge badge-light border mr-1 mb-1"><?= htmlspecialchars($li->kode_indent) ?> (<?= htmlspecialchars($li->nama_customer) ?> x<?= (int) $li->qty ?>)</span>
															<?php endforeach; ?>
														<?php else: ?>
															<span class="text-muted">Forecast Stok / Marketing</span>
														<?php endif; ?>
													</td>
													<td class="text-center align-middle">
														<a href="<?= base_url('purchase_order/show/pengajuan/purchase_order?from_forecast=' . (int) $rf->id) ?>" class="btn btn-xs btn-primary font-weight-bold">
															<i class="fas fa-shopping-cart mr-1"></i> Ajukan PO Supplier
														</a>
													</td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
							<?php endif; ?>
						</div>

						<!-- TAB 2: PO INDENT TANPA FORECAST -->
						<div class="tab-pane fade <?= ($cntReadyFc === 0 && $cntReadyIndent > 0) ? 'show active' : '' ?>" id="tabPoReadyNoFc" role="tabpanel">
							<?php if (empty($ready_indents_no_forecast)): ?>
								<div class="text-center text-muted py-2 small">Tidak ada PO Indent (Tanpa Forecast) yang menunggu pengajuan PO Supplier.</div>
							<?php else: ?>
								<div class="mb-2 d-flex justify-content-between align-items-center flex-wrap" style="gap:6px;">
									<button type="button" class="btn btn-xs btn-success font-weight-bold" id="btnAjukanIndentReadyBulk" disabled>
										<i class="fas fa-file-export mr-1"></i> Ajukan Terpilih ke 1 PO Supplier (<span id="lblReadyIndentCnt">0</span>)
									</button>
									<small class="text-muted">PO Indent di bawah sudah dikonfirmasi PIC Forecast: <strong>Tidak Ada Forecast</strong></small>
								</div>
								<div class="table-responsive">
									<table class="table table-sm table-bordered table-hover mb-0" style="font-size:12.5px;">
										<thead class="thead-light">
											<tr>
												<th class="text-center" style="width:32px;"><input type="checkbox" id="chkAllReadyIndent"></th>
												<th>Kode Indent</th>
												<th>Customer &amp; PO Cust</th>
												<th>Barang &amp; Kode</th>
												<th class="text-center">Qty</th>
												<th>Konfirmasi PIC Forecast</th>
												<th class="text-center" style="width:155px;">Aksi Warehouse</th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ($ready_indents_no_forecast as $ri): ?>
												<tr>
													<td class="text-center align-middle">
														<input type="checkbox" class="chk-ready-indent" value="<?= (int) $ri->id ?>">
													</td>
													<td class="align-middle">
														<strong><?= htmlspecialchars($ri->kode_indent) ?></strong>
														<div class="text-muted" style="font-size:11px;"><?= !empty($ri->tgl_po_customer) ? date('d-m-Y', strtotime($ri->tgl_po_customer)) : '-' ?></div>
													</td>
													<td class="align-middle">
														<strong><?= htmlspecialchars($ri->nama_customer) ?></strong>
														<?php if (!empty($ri->no_po_customer)): ?>
															<div class="text-muted" style="font-size:11px;">PO: <?= htmlspecialchars($ri->no_po_customer) ?></div>
														<?php endif; ?>
													</td>
													<td class="align-middle">
														<strong><?= htmlspecialchars($ri->nama_barang) ?></strong>
														<?php if (!empty($ri->kode_barang)): ?>
															<div><code><?= htmlspecialchars($ri->kode_barang) ?></code></div>
														<?php endif; ?>
													</td>
													<td class="text-center align-middle"><span class="badge badge-dark"><?= (int) $ri->qty ?></span></td>
													<td class="align-middle small">
														<span class="badge badge-success">Tidak Ada Forecast</span>
														<div class="text-muted"><?= htmlspecialchars($ri->nama_konfirmator ?: '-') ?><?= !empty($ri->forecast_confirmed_at) ? ' • ' . date('d-m-Y H:i', strtotime($ri->forecast_confirmed_at)) : '' ?></div>
														<?php if (!empty($ri->forecast_catatan)): ?>
															<div class="text-dark"><em>"<?= htmlspecialchars($ri->forecast_catatan) ?>"</em></div>
														<?php endif; ?>
													</td>
													<td class="text-center align-middle">
														<a href="<?= base_url('purchase_order/show/pengajuan/purchase_order?from_indent=' . (int) $ri->id) ?>" class="btn btn-xs btn-success font-weight-bold">
															<i class="fas fa-shopping-cart mr-1"></i> Ajukan PO Supplier
														</a>
													</td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<div class="card-body">
			<div class="row">
				<div class="col-md-2">
					<small>Filter By Supplier :</small>
					<select class="form-control " name="filter_supplier" id="filter_supplier">
						<option value="">Semua</option>
						<?php foreach ($list_supplier as $row) { ?>
							<option value="<?= $row->nama_pemasok ?>"><?= $row->nama_pemasok ?></option>
						<?php } ?>
					</select>
				</div>
				<div class="col-md-2">
					<small>Filter By Jenis PO :</small>
					<select class="form-control " name="filter_jenis_po" id="filter_jenis_po">
						<option value="">Semua</option>
						<option value="PO Supplier Impor">PO Supplier Impor</option>
						<option value="PO Supplier Domestik">PO Supplier Domestik</option>
					</select>
				</div>
				<div class="col-md-2">
					<small>Filter By Status :</small>
					<select class="form-control " name="filter_status" id="filter_status">
						<option value="">Semua</option>
						<option value="0">Baru Diajukan</option>
						<option value="10">Disetujui oleh General Manager</option>
						<option value="1">Disetujui oleh Penanggung Jawab Teknis</option>
						<option value="2">Disetujui oleh Senior Accounting & Finance</option>
						<option value="3">Disetujui oleh Director of Corporate Planning & Business Management</option>
						<option value="4">Disetujui oleh Director</option>
						<option value="6">Ditolak</option>
						<option value="7">PO Supplier Sudah Terbit</option>
						<option value="8">Barang Diterima Seluruh</option>
						<option value="9">Barang Diterima Sebagian</option>
					</select>
				</div>
			</div><br>
			<div class="table-responsive">
				<table class="table table-striped table-sm table-bordered table-hover" id="kt_table_1">
					<thead>
						<tr>
							<th> # </th>
							<th> Kode</th>
							<th> Nama</th>
							<th> Jabatan</th>
							<th> Tanggal</th>
							<th> Jenis PO</th>
							<th> Supplier</th>
							<th> No PO</th>
							<th> Status</th>
							<!--<th> Aksi</th>-->
						</tr>
					</thead>
				</table>
			</div>
		</div>
	</div>
</div>

<script>
	document.addEventListener('DOMContentLoaded', function() {
		function syncReadyIndentSelection() {
			var cnt = $('.chk-ready-indent:checked').length;
			$('#lblReadyIndentCnt').text(cnt);
			$('#btnAjukanIndentReadyBulk').prop('disabled', cnt === 0);
		}
		$('#chkAllReadyIndent').on('change', function() {
			$('.chk-ready-indent').prop('checked', $(this).is(':checked'));
			syncReadyIndentSelection();
		});
		$(document).on('change', '.chk-ready-indent', syncReadyIndentSelection);
		$('#btnAjukanIndentReadyBulk').on('click', function() {
			var ids = $('.chk-ready-indent:checked').map(function() { return $(this).val(); }).get();
			if (!ids.length) return;
			window.location.href = '<?= base_url('purchase_order/show/pengajuan/purchase_order') ?>?from_indent=' + encodeURIComponent(ids.join(','));
		});

		$('#filter_supplier, #filter_jenis_po, #filter_status').change(function() {
			table.ajax.reload()
		})

		table = $('#kt_table_1').DataTable({
			responsive: false,
			processing: true,
			serverSide: true,
			order: [
				[0, 'desc']
			],
			ajax: {
				url: 'purchase_order/pagination/permintaan_po',
				type: 'POST',
				data: function(e) {
					//e.tahun = $('#tahun').val()
					e.filter_supplier = $('#filter_supplier').val()
					e.filter_jenis_po = $('#filter_jenis_po').val()
					e.filter_status = $('#filter_status').val()
					e.csrf_token = token
				}
			},
			columnDefs: [{
				targets: [0, 1, 2, 3, 4, 5, 6, 7, 8],
				className: 'text-center'
			}]
		})
	})

	function updateDatatable() {
		table.ajax.reload(null, false)
	}
</script>