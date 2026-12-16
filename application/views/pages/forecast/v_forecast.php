<!-- 
	Create by KURNIAWAN  
	30-06-2025
-->

<header class="page-header">
	<h2><i class="fas fa-chart-line"></i>&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
		<ol class="breadcrumbs">
			<li><span><?= $page_desc ?></span></li>
		</ol>
	</div>
</header>

<div class="row">
	<div class="col">

		<!-- DAFTAR KONFIRMASI / APPROVAL PO INDENT -->
		<div class="card mb-3" style="border:1px solid #cbd5e1;">
			<div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap" style="background:#f8fafc; gap:8px;">
				<div>
					<strong class="text-dark"><i class="fas fa-clipboard-check text-warning mr-1"></i> Daftar Konfirmasi / Approval PO Indent</strong>
					<span class="badge badge-warning text-dark ml-1"><?= count($indent_waiting ?? []) ?> Menunggu</span>
					<span class="badge badge-info ml-1"><?= count($indent_in_forecast ?? []) ?> Proses Forecast</span>
					<span class="badge badge-success ml-1"><?= count($indent_ready_po ?? []) ?> Siap PO Supplier</span>
				</div>
				<div class="d-flex align-items-center flex-wrap" style="gap:6px;">
					<?php if (!empty($is_pic_forecast)): ?>
						<button type="button" class="btn btn-xs btn-primary font-weight-bold" id="btnBulkBuatForecast" disabled>
							<i class="fas fa-chart-line mr-1"></i> Buat PO Forecast (<span class="lbl-fc-sel-cnt">0</span>)
						</button>
						<button type="button" class="btn btn-xs btn-outline-success font-weight-bold" id="btnBulkTanpaForecast" disabled>
							<i class="fas fa-forward mr-1"></i> Tidak Ada Forecast (<span class="lbl-fc-sel-cnt">0</span>)
						</button>
					<?php else: ?>
						<span class="badge badge-secondary"><i class="fas fa-lock mr-1"></i> Konfirmasi khusus PIC PO Forecast</span>
					<?php endif; ?>
				</div>
			</div>
			<div class="card-body p-2">
				<ul class="nav nav-tabs mb-2" role="tablist" style="font-size:12.5px;">
					<li class="nav-item">
						<a class="nav-link active font-weight-bold" data-toggle="tab" href="#tabFcWaiting" role="tab">
							Menunggu Konfirmasi <span class="badge badge-warning text-dark ml-1"><?= count($indent_waiting ?? []) ?></span>
						</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" data-toggle="tab" href="#tabFcInProgress" role="tab">
							Dalam Proses PO Forecast <span class="badge badge-info ml-1"><?= count($indent_in_forecast ?? []) ?></span>
						</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" data-toggle="tab" href="#tabFcReadyPo" role="tab">
							Siap PO Supplier (Warehouse) <span class="badge badge-success ml-1"><?= count($indent_ready_po ?? []) ?></span>
						</a>
					</li>
				</ul>

				<div class="tab-content">
					<!-- TAB 1: MENUNGGU KONFIRMASI -->
					<div class="tab-pane fade show active" id="tabFcWaiting" role="tabpanel">
						<?php if (empty($indent_waiting)): ?>
							<div class="text-center text-muted py-3 small">
								<i class="fas fa-check-circle text-success mr-1"></i> Tidak ada PO Indent yang menunggu konfirmasi PO Forecast.
							</div>
						<?php else: ?>
							<div class="table-responsive">
								<table class="table table-sm table-bordered table-hover mb-0" style="font-size:12.5px;">
									<thead class="thead-light">
										<tr>
											<?php if (!empty($is_pic_forecast)): ?>
												<th class="text-center" style="width:32px;"><input type="checkbox" id="chkAllFcIndent"></th>
											<?php endif; ?>
											<th>Kode Indent</th>
											<th>Customer &amp; PO Cust</th>
											<th>Barang &amp; Kode</th>
											<th class="text-center">Qty</th>
											<th>Rencana Supplier</th>
											<?php if (!empty($is_pic_forecast)): ?>
												<th class="text-center" style="width:230px;">Keputusan PIC Forecast</th>
											<?php endif; ?>
										</tr>
									</thead>
									<tbody>
										<?php foreach ($indent_waiting as $iw): ?>
											<tr>
												<?php if (!empty($is_pic_forecast)): ?>
													<td class="text-center align-middle">
														<input type="checkbox" class="chk-fc-indent" value="<?= (int) $iw->id ?>" data-kat="<?= (int) ($iw->detected_id_kategori ?? 0) ?>">
													</td>
												<?php endif; ?>
												<td class="align-middle">
													<strong><?= htmlspecialchars($iw->kode_indent) ?></strong>
													<?php if (!empty($iw->id_po_masuk)): ?>
														<a href="<?= base_url('po_system/detail/' . encrypt($iw->id_po_masuk)) ?>" target="_blank" class="badge badge-success ml-1">PO CRO</a>
													<?php endif; ?>
													<div class="text-muted" style="font-size:11px;"><?= !empty($iw->tgl_po_customer) ? date('d-m-Y', strtotime($iw->tgl_po_customer)) : date('d-m-Y', strtotime($iw->created_at)) ?></div>
												</td>
												<td class="align-middle">
													<strong><?= htmlspecialchars($iw->nama_customer) ?></strong>
													<?php if (!empty($iw->no_po_customer)): ?>
														<div class="text-muted" style="font-size:11px;">PO: <?= htmlspecialchars($iw->no_po_customer) ?></div>
													<?php endif; ?>
												</td>
												<td class="align-middle">
													<strong><?= htmlspecialchars($iw->nama_barang) ?></strong>
													<?php if (!empty($iw->kode_barang)): ?>
														<div><code><?= htmlspecialchars($iw->kode_barang) ?></code></div>
													<?php endif; ?>
													<?php if (!empty($iw->keterangan)): ?>
														<div class="text-muted" style="font-size:11px;"><?= htmlspecialchars($iw->keterangan) ?></div>
													<?php endif; ?>
												</td>
												<td class="text-center align-middle"><span class="badge badge-dark"><?= (int) $iw->qty ?></span></td>
												<td class="align-middle"><?= htmlspecialchars($iw->supplier_rencana ?: '-') ?></td>
												<?php if (!empty($is_pic_forecast)): ?>
													<td class="text-center align-middle">
														<button type="button" class="btn btn-xs btn-primary font-weight-bold btn-single-buat-fc"
															data-id="<?= (int) $iw->id ?>" data-kat="<?= (int) ($iw->detected_id_kategori ?? 0) ?>" title="Buat PO Forecast untuk item ini">
															<i class="fas fa-chart-line mr-1"></i> Buat Forecast
														</button>
														<button type="button" class="btn btn-xs btn-outline-success font-weight-bold btn-single-tanpa-fc"
															data-id="<?= (int) $iw->id ?>" data-kode="<?= htmlspecialchars($iw->kode_indent) ?>" title="Konfirmasi tidak perlu forecast, langsung ke Warehouse / PO Supplier">
															<i class="fas fa-forward mr-1"></i> Tidak Ada Forecast
														</button>
													</td>
												<?php endif; ?>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endif; ?>
					</div>

					<!-- TAB 2: PROSES FORECAST -->
					<div class="tab-pane fade" id="tabFcInProgress" role="tabpanel">
						<?php if (empty($indent_in_forecast)): ?>
							<div class="text-center text-muted py-3 small">Belum ada PO Indent yang sedang dalam proses TTD PO Forecast.</div>
						<?php else: ?>
							<div class="table-responsive">
								<table class="table table-sm table-bordered mb-0" style="font-size:12.5px;">
									<thead class="thead-light">
										<tr>
											<th>Kode Indent</th>
											<th>Customer</th>
											<th>Barang</th>
											<th class="text-center">Qty</th>
											<th>Ref PO Forecast</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ($indent_in_forecast as $ifRow): ?>
											<tr>
												<td><strong><?= htmlspecialchars($ifRow->kode_indent) ?></strong></td>
												<td><?= htmlspecialchars($ifRow->nama_customer) ?></td>
												<td><?= htmlspecialchars($ifRow->nama_barang) ?></td>
												<td class="text-center"><span class="badge badge-dark"><?= (int) $ifRow->qty ?></span></td>
												<td>
													<span class="badge badge-info">Menunggu TTD Forecast</span>
													<?php if (!empty($ifRow->kode_forecast)): ?>
														<strong class="ml-1"><?= htmlspecialchars($ifRow->kode_forecast) ?></strong>
													<?php endif; ?>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endif; ?>
					</div>

					<!-- TAB 3: SIAP PO SUPPLIER -->
					<div class="tab-pane fade" id="tabFcReadyPo" role="tabpanel">
						<?php if (empty($indent_ready_po)): ?>
							<div class="text-center text-muted py-3 small">Belum ada PO Indent yang siap diajukan PO Supplier.</div>
						<?php else: ?>
							<div class="table-responsive">
								<table class="table table-sm table-bordered mb-0" style="font-size:12.5px;">
									<thead class="thead-light">
										<tr>
											<th>Kode Indent</th>
											<th>Customer</th>
											<th>Barang</th>
											<th class="text-center">Qty</th>
											<th>Keputusan Forecast</th>
											<th>Catatan / PIC</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ($indent_ready_po as $irRow): ?>
											<tr>
												<td><strong><?= htmlspecialchars($irRow->kode_indent) ?></strong></td>
												<td><?= htmlspecialchars($irRow->nama_customer) ?></td>
												<td><?= htmlspecialchars($irRow->nama_barang) ?></td>
												<td class="text-center"><span class="badge badge-dark"><?= (int) $irRow->qty ?></span></td>
												<td>
													<?php if (($irRow->forecast_status ?? '') === 'disetujui_forecast'): ?>
														<span class="badge badge-primary">Sudah Masuk PO Forecast</span>
														<?php if (!empty($irRow->kode_forecast)): ?>
															<div class="small font-weight-bold text-primary"><?= htmlspecialchars($irRow->kode_forecast) ?></div>
														<?php endif; ?>
													<?php else: ?>
														<span class="badge badge-success">Tidak Ada Forecast (Langsung PO Supplier)</span>
													<?php endif; ?>
												</td>
												<td class="small">
													<?= htmlspecialchars($irRow->nama_konfirmator ?: '-') ?>
													<?php if (!empty($irRow->forecast_catatan)): ?>
														<div class="text-muted"><?= htmlspecialchars($irRow->forecast_catatan) ?></div>
													<?php endif; ?>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
							<div class="mt-2 text-right">
								<a href="<?= base_url('purchase_order/show/permintaan/purchase_order') ?>" class="btn btn-xs btn-success font-weight-bold">
									<i class="fas fa-shopping-cart mr-1"></i> Buka Daftar Pengajuan PO Supplier
								</a>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>

		<div class="card-body">
				<a href="javascript:;" id="btn-laporan-form" class="btn btn-sm btn-success"><i class="fas fa-plus"></i>&nbsp;&nbsp;Tambah Forecast Baru</a>
        
		</div>
		<br>
		<div class="card-body">
			<div class="table-responsive">
					<table class="table table-striped table-sm table-bordered table-hover" id="kt_table_1">
							<thead>					
								<tr>
									<th> No</th>
									<th> Kode</th>
									<th> Kategori Barang</th>
									<th> Diajukan Oleh</th>
									<th> Status</th>
								</tr>
							</thead>
					</table>	
				</div>
		</div>
	</div>
</div>


<div id="main-modal-marketing" class="modal fade" data-backdrop="static" data-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" style="display: none;" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content ">
			<div class="modal-header bg-dark text-light">
				<h5 id="modal-label"><i class="flaticon2-avatar icon-2x text-grey-light"></i> Pengajuan Forecast </h5>
				<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">&times;</button>
			</div>
			<?= form_open('#', array('id' => 'modal-form-marketing', 'autocomplete' => 'off')); ?> 
			<div class="modal-body">
				<div class="dt-marketing-form">
						<input type="hidden" id="modal_from_indent_ids" value="">
						<div id="modal_indent_info" class="alert alert-info py-2 px-3 small mb-2" style="display:none;">
							<i class="fas fa-link mr-1"></i> PO Forecast ini akan dihubungkan dengan <strong><span id="modal_indent_cnt">0</span> PO Indent</strong> terpilih. Pilih kategori barang Forecast di bawah ini.
						</div>
						<div class="form-group mb-2 pt-1">
							<label class="col-form-label">Kategori Barang :</label>
							<select data-plugin-selectTwo class="form-control" name="id_kategori" id="id_kategori" required>
								<option value="">- Pilih Kategori -</option>
								<?php foreach ($kategori_barang as $kb) { ?>
									<option value="<?= $kb->id_kategori ?>"><?= $kb->nama_kategori ?></option>
								<?php } ?>
							</select>
						</div>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary btn-clear-form" data-dismiss="modal">Tutup</button>
		    	<button type="button" id="btn-tampil" class="btn btn-primary btn-clear-form" >Tampilkan</button>
			</div>
			<?= form_close(); ?>
		</div>
	</div>
</div>


<script>
	document.addEventListener('DOMContentLoaded', function() {
		table = $('#kt_table_1').DataTable({
			responsive: false,
			processing: true,
			serverSide: true,
			ajax: {
				url: 'forecast/pagination',
				type: 'POST',
				data: function(e) {
					e.tahun = $('#tahun').val()
					e.csrf_token = token
				}
			},
			columnDefs: [{
				targets: [0, 4],
				className: 'text-center'
			}]
		})
		function updateDatatable() {
			table.ajax.reload(null, false)
		}

		function syncFcIndentSelection() {
			var cnt = $('.chk-fc-indent:checked').length;
			$('.lbl-fc-sel-cnt').text(cnt);
			$('#btnBulkBuatForecast, #btnBulkTanpaForecast').prop('disabled', cnt === 0);
		}

		$('#chkAllFcIndent').on('change', function() {
			$('.chk-fc-indent').prop('checked', $(this).is(':checked'));
			syncFcIndentSelection();
		});
		$(document).on('change', '.chk-fc-indent', syncFcIndentSelection);

		function openKategoriModalForIndents(ids, defaultKat) {
			$('#modal_from_indent_ids').val(ids.join(','));
			if (ids.length > 0) {
				$('#modal_indent_cnt').text(ids.length);
				$('#modal_indent_info').show();
			} else {
				$('#modal_indent_info').hide();
			}
			if (defaultKat && parseInt(defaultKat, 10) > 0) {
				$('#id_kategori').val(String(defaultKat)).trigger('change');
			}
			$('#main-modal-marketing').modal('show');
		}

		function confirmTanpaForecast(ids, labelText) {
			if (!ids.length) return;
			Swal.fire({
				title: 'Konfirmasi Tidak Ada PO Forecast?',
				html: '<div class="small text-left mb-2">' + labelText + ' akan ditandai <strong>Tidak Ada Forecast</strong>, notifikasi langsung dikirim ke <strong>Warehouse</strong>, dan masuk daftar siap <strong>Pengajuan PO Supplier</strong>.</div>' +
					'<input type="text" id="swal_fc_catatan" class="form-control form-control-sm" placeholder="Catatan opsional untuk Warehouse (misal: Kebutuhan khusus customer)...">',
				type: 'question',
				icon: 'question',
				showCancelButton: true,
				confirmButtonText: 'Ya, Tidak Ada Forecast',
				cancelButtonText: 'Batal'
			}).then(function(result) {
				if (!(result.value || result.isConfirmed)) return;
				var catatan = ($('#swal_fc_catatan').val() || '').trim();
				$.ajax({
					url: '<?= site_url('forecast/konfirmasi_tanpa_forecast') ?>',
					type: 'POST',
					dataType: 'json',
					data: {
						indent_ids: ids.join(','),
						catatan: catatan,
						csrf_token: token
					},
					success: function(res) {
						if (res && res.status === 'success') {
							Swal.fire('Berhasil', res.msg || 'Konfirmasi berhasil disimpan.', 'success').then(function() {
								location.reload();
							});
						} else {
							Swal.fire('Gagal', (res && res.msg) ? res.msg : 'Gagal memproses konfirmasi.', 'error');
						}
					},
					error: function() {
						Swal.fire('Error', 'Terjadi kesalahan jaringan.', 'error');
					}
				});
			});
		}

		$('#btn-laporan-form').click(function() {
			openKategoriModalForIndents([], 0);
		});

		$('#btnBulkBuatForecast').on('click', function() {
			var ids = [];
			var firstKat = 0;
			$('.chk-fc-indent:checked').each(function() {
				ids.push($(this).val());
				var k = parseInt($(this).data('kat'), 10) || 0;
				if (!firstKat && k > 0) firstKat = k;
			});
			if (!ids.length) return;
			openKategoriModalForIndents(ids, firstKat);
		});

		$(document).on('click', '.btn-single-buat-fc', function() {
			var id = String($(this).data('id') || '');
			var kat = parseInt($(this).data('kat'), 10) || 0;
			if (!id) return;
			openKategoriModalForIndents([id], kat);
		});

		$('#btnBulkTanpaForecast').on('click', function() {
			var ids = $('.chk-fc-indent:checked').map(function() { return $(this).val(); }).get();
			if (!ids.length) return;
			confirmTanpaForecast(ids, 'Sebanyak <strong>' + ids.length + ' PO Indent</strong> terpilih');
		});

		$(document).on('click', '.btn-single-tanpa-fc', function() {
			var id = String($(this).data('id') || '');
			var kode = $(this).data('kode') || 'PO Indent';
			if (!id) return;
			confirmTanpaForecast([id], 'PO Indent <strong>' + $('<div>').text(kode).html() + '</strong>');
		});

		$("#btn-tampil").click(function() {
			let id_kategori = $("#id_kategori").val();
			if (!id_kategori) {
				Swal.fire('Perhatian', 'Silakan pilih Kategori Barang terlebih dahulu.', 'warning');
				return;
			}
			let fromIndent = ($("#modal_from_indent_ids").val() || '').trim();
			let url = "<?= base_url('forecast/show/detail') ?>?id_kategori=" + encodeURIComponent(id_kategori);
			if (fromIndent !== '') {
				url += "&from_indent=" + encodeURIComponent(fromIndent);
			}
			window.location.href = url;
			$('#main-modal-marketing').modal('hide');
		});
	})
</script>
