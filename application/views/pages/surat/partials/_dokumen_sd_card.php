<?php
// Partial: Card & Modal input link GDrive dokumen Surat Dinas setelah ACC
// Expected vars: $sd_row (object), $sd_jenis ('sd'|'sd_teknisi'), $can_upload_doc (bool)
$is_acc = isset($sd_row->aju_ttd3) && (string)$sd_row->aju_ttd3 === '1';
$doc_link = $sd_row->link_dokumen_acc ?? '';
$doc_note = $sd_row->link_dokumen_catatan ?? '';
$doc_by   = $sd_row->link_dokumen_updated_by ?? '';
$doc_at   = $sd_row->link_dokumen_updated_at ?? '';
?>
<?php if ($is_acc): ?>
<div class="card mt-4" style="border: 1px solid #e2e8f0; border-radius: 8px;">
	<div class="card-body py-3 px-4">
		<div class="d-flex justify-content-between align-items-center mb-2">
			<span class="font-weight-bold text-dark">
				<i class="fab fa-google-drive mr-1 text-primary"></i> Dokumen Surat Dinas (GDrive)
			</span>
			<?php if (!empty($doc_link)): ?>
				<span class="badge badge-success"><i class="fas fa-check"></i> Terisi</span>
			<?php else: ?>
				<span class="badge badge-light border">Kosong</span>
			<?php endif; ?>
		</div>
		<div style="font-size: 0.9rem;" class="mb-2 text-dark">
			<div>
				<b>Link GDrive:</b>
				<?php if (!empty($doc_link)): ?>
					<a href="<?= htmlspecialchars($doc_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="font-weight-bold">
						<i class="fas fa-external-link-alt mr-1"></i>Buka Dokumen
					</a>
				<?php else: ?>
					<span class="text-muted">-</span>
				<?php endif; ?>
			</div>
			<?php if (!empty($doc_note)): ?>
				<div><b>Catatan:</b> <?= htmlspecialchars($doc_note, ENT_QUOTES, 'UTF-8') ?></div>
			<?php endif; ?>
			<?php if (!empty($doc_by)): ?>
				<div class="text-muted mt-1" style="font-size: 0.8rem;">
					Terakhir diupdate oleh <?= htmlspecialchars($doc_by, ENT_QUOTES, 'UTF-8') ?><?= !empty($doc_at) ? ' pada ' . date('d-m-Y H:i', strtotime($doc_at)) : '' ?>
				</div>
			<?php endif; ?>
		</div>
		<?php if (!empty($can_upload_doc)): ?>
			<button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#modalDocSd">
				<i class="fas fa-edit mr-1"></i> <?= !empty($doc_link) ? 'Update Link Dokumen' : 'Input Link Dokumen' ?>
			</button>
		<?php endif; ?>
	</div>
</div>

<?php if (!empty($can_upload_doc)): ?>
<div class="modal fade" id="modalDocSd" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered" role="document">
		<div class="modal-content">
			<form id="formDocSd">
				<input type="hidden" name="jenis" value="<?= htmlspecialchars($sd_jenis, ENT_QUOTES, 'UTF-8') ?>">
				<input type="hidden" name="id_sd" value="<?= encrypt($sd_row->id) ?>">
				<div class="modal-header">
					<h5 class="modal-title font-weight-bold">Input Link Dokumen Surat Dinas (GDrive)</h5>
					<button type="button" class="close" data-dismiss="modal">&times;</button>
				</div>
				<div class="modal-body text-left">
					<div class="form-group">
						<label class="font-weight-bold">Link Google Drive</label>
						<input type="url" name="link_dokumen_acc" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($doc_link, ENT_QUOTES, 'UTF-8') ?>">
						<small class="form-text text-muted">Kosongkan jika ingin menghapus link. Pastikan akses GDrive sudah dibuka.</small>
					</div>
					<div class="form-group mb-0">
						<label class="font-weight-bold">Catatan (Opsional)</label>
						<input type="text" name="link_dokumen_catatan" maxlength="255" class="form-control" placeholder="Misal: Scan surat dinas ttd basah + lampiran" value="<?= htmlspecialchars($doc_note, ENT_QUOTES, 'UTF-8') ?>">
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
					<button type="submit" class="btn btn-primary font-weight-bold" id="btnSaveDocSd">Simpan</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
	$('#formDocSd').on('submit', function(e) {
		e.preventDefault();
		var $btn = $('#btnSaveDocSd');
		$btn.prop('disabled', true).text('Menyimpan...');
		var payload = $(this).serializeArray();
		if (typeof token !== 'undefined') {
			payload.push({ name: 'csrf_token', value: token });
		}
		$.ajax({
			method: 'POST',
			url: 'surat/simpan_dokumen_sd',
			dataType: 'JSON',
			data: $.param(payload),
			success: function(resp) {
				if (resp.status === 'success') {
					$('#modalDocSd').modal('hide');
					Swal.fire({ title: 'Berhasil', text: resp.msg, icon: 'success', timer: 1200, showConfirmButton: false })
						.then(function() { location.reload(); });
				} else {
					Swal.fire('Gagal', resp.msg || 'Terjadi kesalahan.', 'error');
					$btn.prop('disabled', false).text('Simpan');
				}
			},
			error: function() {
				Swal.fire('Gagal', 'Tidak dapat terhubung ke server.', 'error');
				$btn.prop('disabled', false).text('Simpan');
			}
		});
	});
});
</script>
<?php endif; ?>
<?php endif; ?>
