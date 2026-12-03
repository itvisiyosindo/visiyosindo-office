<header class="page-header">
	<h2><i class="fas fa-user-cog"></i>&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
		<ol class="breadcrumbs">
			<li><span><?= $page_desc ?></span></li>
		</ol>
	</div>
</header>

<?php if (!$table_ready): ?>
	<div class="alert alert-warning">
		<strong>Perhatian:</strong> Tabel <code>visilab_personil_uji</code> belum tersedia di database. Jalankan file <code>sql_pengaturan_teknisi_penguji_ukes.sql</code> terlebih dahulu.
	</div>
<?php endif; ?>

<div class="row">
	<div class="col">
		<div class="mb-3">
			<button type="button" id="btn-add-personil" class="btn btn-sm btn-success">
				<i class="icons icon-plus"></i>&nbsp;Tambah Teknisi / Penguji
			</button>
		</div>
		<div class="card">
			<div class="card-body">
				<div class="table-responsive">
					<table class="table table-striped table-sm table-bordered table-hover" id="tbl-personil">
						<thead>
							<tr>
								<th class="text-center">#</th>
								<th>Nama</th>
								<th class="text-center">No. Pegawai</th>
								<th>Jabatan</th>
								<th class="text-center">Teknisi</th>
								<th class="text-center">Penguji</th>
								<th class="text-center">Status</th>
								<th class="text-center">Aksi</th>
							</tr>
						</thead>
						<tbody>
							<?php $no = 1; foreach ($list_personil as $row): ?>
								<tr>
									<td class="text-center"><?= $no++ ?></td>
									<td><?= htmlspecialchars($row->nama) ?></td>
									<td class="text-center"><?= htmlspecialchars($row->no_pegawai ?: '-') ?></td>
									<td><?= htmlspecialchars($row->jabatan ?: '-') ?></td>
									<td class="text-center">
										<?= $row->is_teknisi ? '<span class="badge badge-primary">Ya</span>' : '<span class="badge badge-light">Tidak</span>' ?>
									</td>
									<td class="text-center">
										<?= $row->is_penguji ? '<span class="badge badge-info">Ya</span>' : '<span class="badge badge-light">Tidak</span>' ?>
									</td>
									<td class="text-center">
										<?= $row->is_active ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-secondary">Nonaktif</span>' ?>
									</td>
									<td class="text-center">
										<div class="btn-group" role="group">
											<button type="button" class="btn btn-sm btn-primary btn-edit-personil" data-id="<?= (int) $row->id ?>" title="Edit">
												<i class="bx bx-pencil"></i>
											</button>
											<button type="button" class="btn btn-sm btn-danger btn-delete" data-id="<?= (int) $row->id ?>" data-object="visilab_personil/delete/<?= (int) $row->id ?>" title="Hapus">
												<i class="bx bx-trash"></i>
											</button>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>

<div id="personil-modal" class="modal fade" data-backdrop="static" data-keyboard="false" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header bg-dark text-light">
				<h5 id="personil-modal-label">Form Teknisi & Penguji</h5>
				<button type="button" class="close text-light" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<?= form_open('visilab_personil/save', array('id' => 'personil-form', 'autocomplete' => 'off')); ?>
			<div class="modal-body">
				<input type="hidden" id="personil_id" name="id">
				<div class="form-group">
					<label for="personil_pengguna_id">Pegawai <span class="text-danger">*</span> :</label>
					<select data-plugin-selectTwo class="form-control" id="personil_pengguna_id" name="pengguna_id" required style="width:100%;">
						<option value="">- Pilih Pegawai -</option>
						<?php foreach ($list_pengguna as $pg): ?>
							<option value="<?= (int) $pg->pengguna_id ?>">
								<?= htmlspecialchars($pg->nama) ?><?= $pg->no_pegawai ? ' (' . htmlspecialchars($pg->no_pegawai) . ')' : '' ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="form-group">
					<label>Peran :</label>
					<div class="custom-control custom-checkbox">
						<input type="checkbox" class="custom-control-input" id="is_teknisi" name="is_teknisi" value="1" checked>
						<label class="custom-control-label" for="is_teknisi">Teknisi UKES / UPAR</label>
					</div>
					<div class="custom-control custom-checkbox mt-1">
						<input type="checkbox" class="custom-control-input" id="is_penguji" name="is_penguji" value="1" checked>
						<label class="custom-control-label" for="is_penguji">Penguji UKES / UPAR</label>
					</div>
				</div>
				<div class="form-group">
					<label for="personil_is_active">Status :</label>
					<select class="form-control" id="personil_is_active" name="is_active">
						<option value="1">Aktif</option>
						<option value="0">Nonaktif</option>
					</select>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
				<button type="button" class="btn btn-success btn-save">Simpan</button>
			</div>
			<?= form_close(); ?>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
	if ($.fn.DataTable) {
		$('#tbl-personil').DataTable({
			pageLength: 25
		});
	}

	$('#btn-add-personil').on('click', function () {
		$('#personil_id').val('');
		$('#personil_pengguna_id').val('').trigger('change');
		$('#is_teknisi').prop('checked', true);
		$('#is_penguji').prop('checked', true);
		$('#personil_is_active').val('1');
		$('#personil-modal-label').text('Tambah Teknisi & Penguji');
		$('#personil-modal').modal('show');
	});

	$(document).on('click', '.btn-edit-personil', function () {
		var id = $(this).data('id');
		fetch('visilab_personil/get/' + id)
			.then(function (r) { return r.json(); })
			.then(function (d) {
				if (!d) return;
				$('#personil_id').val(d.id);
				$('#personil_pengguna_id').val(d.pengguna_id).trigger('change');
				$('#is_teknisi').prop('checked', d.is_teknisi == 1);
				$('#is_penguji').prop('checked', d.is_penguji == 1);
				$('#personil_is_active').val(d.is_active);
				$('#personil-modal-label').text('Edit Teknisi & Penguji');
				$('#personil-modal').modal('show');
			});
	});
});
</script>
