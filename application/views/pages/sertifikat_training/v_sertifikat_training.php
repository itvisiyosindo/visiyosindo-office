<header class="page-header">
	<h2><i class="fas fa-certificate"></i>&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
		<ol class="breadcrumbs">
			<li><span><?= $page_desc ?></span></li>
		</ol>
	</div>
</header>

<div class="row">
	<div class="col">
		<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap">
			<button type="button" class="btn btn-sm btn-success mb-2" id="btn-open-add">
				<i class="fas fa-plus"></i>&nbsp;Ajukan Sertifikat Training
			</button>
			<div class="d-flex flex-wrap">
				<select class="form-control form-control-sm mr-2 mb-2" id="filter_scope" style="width: 190px;">
					<option value="all">Semua Pengajuan</option>
					<option value="pic">Tugas Saya (PIC)</option>
					<option value="mine">Pengajuan Saya</option>
				</select>
				<select class="form-control form-control-sm mb-2" id="filter_status" style="width: 150px;">
					<option value="">Semua Status</option>
					<option value="0">Menunggu</option>
					<option value="1">Selesai</option>
				</select>
			</div>
		</div>

		<section class="card">
			<div class="card-body">
				<div class="table-responsive">
					<table class="table table-striped table-bordered table-hover table-sm" id="table-sertifikat" style="width: 100%;">
						<thead>
							<tr>
								<th width="3%">#</th>
								<th width="13%">Kode &amp; Tanggal</th>
								<th>Produk &amp; Pelanggan</th>
								<th>Peserta</th>
								<th>Pengaju</th>
								<th>PIC &amp; CC</th>
								<th width="10%">Status</th>
								<th width="10%">Link Drive</th>
								<th width="15%">Aksi</th>
							</tr>
						</thead>
					</table>
				</div>
			</div>
		</section>
	</div>
</div>

<!-- Modal Ajukan Sertifikat -->
<div class="modal fade" id="modal-add" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<form id="form-add">
				<div class="modal-header bg-success text-white">
					<h5 class="modal-title"><i class="fas fa-certificate mr-1"></i>Ajukan Sertifikat Training</h5>
					<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<div class="modal-body">
					<div class="form-row">
						<div class="form-group col-md-6">
							<label>Produk / Alat <span class="text-danger">*</span></label>
							<input type="text" name="nama_produk" class="form-control form-control-sm" placeholder="Contoh: X-Air" required>
						</div>
						<div class="form-group col-md-6">
							<label>Pelanggan / Klinik / RS <span class="text-danger">*</span></label>
							<input type="text" name="nama_pelanggan" class="form-control form-control-sm" list="list-pelanggan" placeholder="Pilih atau ketik nama klinik/RS" required>
							<datalist id="list-pelanggan">
								<?php foreach ($pelanggan as $pl) { ?>
									<option value="<?= html_escape($pl->identitas_pelanggan) ?>"></option>
								<?php } ?>
							</datalist>
						</div>
					</div>

					<div class="form-row">
						<div class="form-group col-md-4">
							<label>Tanggal Training</label>
							<input type="date" name="tanggal_training" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
						</div>
						<div class="form-group col-md-4">
							<label>PIC Pembuat Sertifikat <span class="text-danger">*</span></label>
							<select name="id_pic" id="select-pic" class="form-control form-control-sm" style="width: 100%;" required>
								<?php foreach ($pengguna as $u) { ?>
									<option value="<?= (int)$u->pengguna_id ?>" <?= ((int)$u->pengguna_id === (int)$default_pic_id) ? 'selected' : '' ?>>
										<?= html_escape($u->nama) ?><?= !empty($u->jabatan) ? ' (' . html_escape($u->jabatan) . ')' : '' ?>
									</option>
								<?php } ?>
							</select>
						</div>
						<div class="form-group col-md-4">
							<label>CC Notifikasi WA <small class="text-muted">(opsional)</small></label>
							<select name="cc_ids[]" id="select-cc" class="form-control form-control-sm" multiple="multiple" style="width: 100%;">
								<?php foreach ($pengguna as $u) { ?>
									<option value="<?= (int)$u->pengguna_id ?>">
										<?= html_escape($u->nama) ?><?= !empty($u->jabatan) ? ' (' . html_escape($u->jabatan) . ')' : '' ?>
									</option>
								<?php } ?>
							</select>
						</div>
					</div>

					<div class="form-group">
						<label>Daftar Nama Peserta <span class="text-danger">*</span> <small class="text-muted">(1 baris = 1 nama beserta gelar, bisa copy-paste langsung)</small></label>
						<textarea name="daftar_peserta" class="form-control form-control-sm" rows="6" required placeholder="Contoh:&#10;I Putu Purnama Sidi, A.Md.Rad&#10;I Putu Ryan Andhayana, A.Md.Rad&#10;dr. I NYOMAN TERI ATMAJA, M.Kes, Sp.Rad, T.R.(K)"></textarea>
					</div>

					<div class="form-group mb-0">
						<label>Catatan Tambahan <small class="text-muted">(opsional)</small></label>
						<textarea name="catatan" class="form-control form-control-sm" rows="2" placeholder="Nomor seri alat, lokasi, atau keterangan lain..."></textarea>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
					<button type="submit" class="btn btn-sm btn-success" id="btn-submit-add">
						<i class="fas fa-paper-plane mr-1"></i>Ajukan &amp; Kirim Notif WA
					</button>
				</div>
			</form>
		</div>
	</div>
</div>

<!-- Modal Detail Pengajuan -->
<div class="modal fade" id="modal-detail" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h5 class="modal-title"><i class="fas fa-eye mr-1"></i>Detail Pengajuan Sertifikat</h5>
				<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body" id="detail-body">
				<div class="text-center py-4 text-muted">Memuat data...</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-sm btn-outline-primary" id="btn-copy-peserta" style="display:none;">
					<i class="fas fa-copy mr-1"></i>Copy Daftar Peserta
				</button>
				<button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Tutup</button>
			</div>
		</div>
	</div>
</div>

<!-- Modal Input Link Google Drive (PIC) -->
<div class="modal fade" id="modal-link" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<form id="form-link">
				<input type="hidden" id="link-item-id" value="">
				<div class="modal-header bg-info text-white">
					<h5 class="modal-title"><i class="fab fa-google-drive mr-1"></i>Input Link Google Drive Sertifikat</h5>
					<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<div class="modal-body">
					<div class="alert alert-light border py-2 mb-3 small" id="link-item-info"></div>
					<div class="form-group">
						<label>Link Google Drive <span class="text-danger">*</span></label>
						<input type="url" name="link_drive" id="input-link-drive" class="form-control form-control-sm" placeholder="https://drive.google.com/..." required>
					</div>
					<div class="form-group mb-0">
						<label>Catatan PIC <small class="text-muted">(opsional)</small></label>
						<textarea name="catatan_pic" id="input-catatan-pic" class="form-control form-control-sm" rows="2" placeholder="Catatan tambahan untuk pengaju..."></textarea>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
					<button type="submit" class="btn btn-sm btn-info" id="btn-save-link">
						<i class="fas fa-check mr-1"></i>Simpan &amp; Kirim Notif WA
					</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
	var defaultPicId = '<?= (int)$default_pic_id ?>';
	var lastPesertaText = '';

	$('#select-pic').select2({ dropdownParent: $('#modal-add') });
	$('#select-cc').select2({ dropdownParent: $('#modal-add'), placeholder: 'Pilih user CC...' });

	var table = $('#table-sertifikat').DataTable({
		responsive: true,
		processing: true,
		order: [],
		ajax: {
			url: '<?= base_url("sertifikat_training/list_data") ?>',
			type: 'POST',
			data: function(d) {
				d.filter_status = $('#filter_status').val();
				d.filter_scope = $('#filter_scope').val();
				d.csrf_token = token;
			}
		},
		columnDefs: [
			{ targets: [0, 6, 7, 8], className: 'text-center' },
			{ targets: [7, 8], orderable: false }
		]
	});

	$('#filter_status, #filter_scope').on('change', function() {
		table.ajax.reload();
	});

	$('#btn-open-add').on('click', function() {
		$('#form-add')[0].reset();
		$('#select-pic').val(defaultPicId).trigger('change');
		$('#select-cc').val(null).trigger('change');
		$('#modal-add').modal('show');
	});

	$('#form-add').on('submit', function(e) {
		e.preventDefault();
		var btn = $('#btn-submit-add');
		btn.prop('disabled', true);
		$.ajax({
			url: '<?= base_url("sertifikat_training/add") ?>',
			type: 'POST',
			dataType: 'json',
			data: $(this).serialize() + '&csrf_token=' + encodeURIComponent(token),
			success: function(res) {
				btn.prop('disabled', false);
				if (res.status === 'success') {
					$('#modal-add').modal('hide');
					table.ajax.reload(null, false);
					Swal.fire('Berhasil', res.msg, 'success');
				} else {
					Swal.fire('Gagal', res.msg || 'Terjadi kesalahan', 'error');
				}
			},
			error: function() {
				btn.prop('disabled', false);
				Swal.fire('Error', 'Gagal menghubungi server', 'error');
			}
		});
	});

	function escHtml(str) {
		return $('<div>').text(str == null ? '' : String(str)).html();
	}

	$(document).on('click', '.btn-detail', function() {
		var id = $(this).data('id');
		lastPesertaText = '';
		$('#btn-copy-peserta').hide();
		$('#detail-body').html('<div class="text-center py-4 text-muted">Memuat data...</div>');
		$('#modal-detail').modal('show');

		$.getJSON('<?= base_url("sertifikat_training/detail/") ?>' + id, function(res) {
			if (res.status !== 'success') {
				$('#detail-body').html('<div class="alert alert-danger">' + escHtml(res.msg) + '</div>');
				return;
			}
			var d = res.data;
			lastPesertaText = d.daftar_peserta || '';
			if (lastPesertaText) $('#btn-copy-peserta').show();

			var pesertaHtml = '<ol class="mb-0 pl-3">';
			(d.peserta || []).forEach(function(nama) {
				pesertaHtml += '<li>' + escHtml(nama) + '</li>';
			});
			pesertaHtml += '</ol>';

			var ccHtml = (d.cc_names && d.cc_names.length) ? escHtml(d.cc_names.join(', ')) : '-';
			var statusHtml = d.status_code === 1
				? '<span class="badge badge-success">Selesai</span> (' + escHtml(d.completed_at) + ' oleh ' + escHtml(d.nama_completed_by) + ')'
				: '<span class="badge badge-warning">Menunggu</span>';
			var linkHtml = d.link_drive
				? '<a href="' + escHtml(d.link_drive) + '" target="_blank" rel="noopener noreferrer">' + escHtml(d.link_drive) + '</a>'
				: '<span class="text-muted">Belum diinput PIC</span>';

			var html = '<table class="table table-sm table-bordered mb-3">'
				+ '<tr><th width="28%">Kode Pengajuan</th><td><strong>' + escHtml(d.kode_pengajuan) + '</strong></td></tr>'
				+ '<tr><th>Produk / Alat</th><td>' + escHtml(d.nama_produk) + '</td></tr>'
				+ '<tr><th>Pelanggan / Klinik</th><td>' + escHtml(d.nama_pelanggan) + '</td></tr>'
				+ '<tr><th>Tanggal Training</th><td>' + escHtml(d.tanggal_training) + '</td></tr>'
				+ '<tr><th>Pengaju</th><td>' + escHtml(d.nama_pengaju) + ' <small class="text-muted">(' + escHtml(d.created_at) + ')</small></td></tr>'
				+ '<tr><th>PIC Pembuat</th><td>' + escHtml(d.nama_pic) + '</td></tr>'
				+ '<tr><th>CC</th><td>' + ccHtml + '</td></tr>'
				+ '<tr><th>Status</th><td>' + statusHtml + '</td></tr>'
				+ '<tr><th>Link Google Drive</th><td>' + linkHtml + '</td></tr>'
				+ '<tr><th>Catatan Pengaju</th><td>' + escHtml(d.catatan) + '</td></tr>'
				+ (d.catatan_pic ? '<tr><th>Catatan PIC</th><td>' + escHtml(d.catatan_pic) + '</td></tr>' : '')
				+ '</table>'
				+ '<div class="card"><div class="card-header py-2 font-weight-bold">Daftar Nama Peserta (' + (d.peserta || []).length + ')</div>'
				+ '<div class="card-body py-2">' + pesertaHtml + '</div></div>';

			$('#detail-body').html(html);
		});
	});

	$('#btn-copy-peserta').on('click', function() {
		if (!lastPesertaText) return;
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(lastPesertaText).then(function() {
				Swal.fire({ icon: 'success', title: 'Tersalin', text: 'Daftar nama peserta berhasil dicopy.', timer: 1500, showConfirmButton: false });
			});
		}
	});

	$(document).on('click', '.btn-submit-link', function() {
		var id = $(this).data('id');
		$.getJSON('<?= base_url("sertifikat_training/detail/") ?>' + id, function(res) {
			if (res.status !== 'success') {
				Swal.fire('Gagal', res.msg || 'Data tidak ditemukan', 'error');
				return;
			}
			var d = res.data;
			$('#link-item-id').val(d.id);
			$('#link-item-info').html(
				'<strong>' + escHtml(d.kode_pengajuan) + '</strong> &mdash; ' + escHtml(d.nama_produk) + ' (' + escHtml(d.nama_pelanggan) + ')<br>'
				+ 'Pengaju: ' + escHtml(d.nama_pengaju) + ' | Peserta: ' + (d.peserta || []).length + ' orang'
			);
			$('#input-link-drive').val(d.link_drive || '');
			$('#input-catatan-pic').val(d.catatan_pic || '');
			$('#modal-link').modal('show');
		});
	});

	$('#form-link').on('submit', function(e) {
		e.preventDefault();
		var id = $('#link-item-id').val();
		var btn = $('#btn-save-link');
		btn.prop('disabled', true);
		$.ajax({
			url: '<?= base_url("sertifikat_training/submit_link/") ?>' + id,
			type: 'POST',
			dataType: 'json',
			data: $(this).serialize() + '&csrf_token=' + encodeURIComponent(token),
			success: function(res) {
				btn.prop('disabled', false);
				if (res.status === 'success') {
					$('#modal-link').modal('hide');
					table.ajax.reload(null, false);
					Swal.fire('Berhasil', res.msg, 'success');
				} else {
					Swal.fire('Gagal', res.msg || 'Terjadi kesalahan', 'error');
				}
			},
			error: function() {
				btn.prop('disabled', false);
				Swal.fire('Error', 'Gagal menghubungi server', 'error');
			}
		});
	});

	$(document).on('click', '.btn-resend-notif', function() {
		var id = $(this).data('id');
		Swal.fire({
			title: 'Kirim Ulang Notifikasi WA?',
			text: 'Notifikasi WA akan dikirim ulang sesuai status pengajuan saat ini.',
			icon: 'question',
			showCancelButton: true,
			confirmButtonText: 'Ya, Kirim',
			cancelButtonText: 'Batal'
		}).then(function(result) {
			if (!result.value && !result.isConfirmed) return;
			$.ajax({
				url: '<?= base_url("sertifikat_training/resend_wa/") ?>' + id,
				type: 'POST',
				dataType: 'json',
				data: { csrf_token: token },
				success: function(res) {
					Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.msg, res.status === 'success' ? 'success' : 'error');
				}
			});
		});
	});

	$(document).on('click', '.btn-delete-item', function() {
		var id = $(this).data('id');
		Swal.fire({
			title: 'Hapus Pengajuan?',
			text: 'Data pengajuan sertifikat ini akan dihapus.',
			icon: 'warning',
			showCancelButton: true,
			confirmButtonColor: '#d33',
			confirmButtonText: 'Ya, Hapus',
			cancelButtonText: 'Batal'
		}).then(function(result) {
			if (!result.value && !result.isConfirmed) return;
			$.ajax({
				url: '<?= base_url("sertifikat_training/delete/") ?>' + id,
				type: 'POST',
				dataType: 'json',
				data: { csrf_token: token },
				success: function(res) {
					if (res.status === 'success') {
						table.ajax.reload(null, false);
						Swal.fire('Terhapus', res.msg, 'success');
					} else {
						Swal.fire('Gagal', res.msg, 'error');
					}
				}
			});
		});
	});
});
</script>
