<style>
	.cctv-toolbar {
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		justify-content: space-between;
		gap: 10px;
		margin-bottom: 16px;
	}
	.cctv-grid {
		display: grid;
		grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
		gap: 14px;
	}
	.cctv-grid.grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
	.cctv-grid.grid-6 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
	.cctv-grid.grid-9 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
	@media (max-width: 991.98px) {
		.cctv-grid.grid-4, .cctv-grid.grid-6, .cctv-grid.grid-9 {
			grid-template-columns: repeat(2, minmax(0, 1fr));
		}
	}
	@media (max-width: 575.98px) {
		.cctv-grid.grid-4, .cctv-grid.grid-6, .cctv-grid.grid-9 {
			grid-template-columns: 1fr;
		}
	}
	.cctv-card {
		background: #14171f;
		border: 1px solid #262c3a;
		border-radius: 8px;
		overflow: hidden;
		color: #e9edf5;
	}
	.cctv-card.is-inactive { opacity: 0.6; }
	.cctv-card-head {
		display: flex;
		align-items: center;
		justify-content: space-between;
		padding: 8px 12px;
		background: #1c212c;
		font-size: 13px;
		gap: 8px;
	}
	.cctv-card-title {
		font-weight: 600;
		white-space: nowrap;
		overflow: hidden;
		text-overflow: ellipsis;
	}
	.cctv-player-wrap {
		position: relative;
		width: 100%;
		padding-top: 56.25%;
		background: #000;
	}
	.cctv-player-wrap iframe {
		position: absolute;
		inset: 0;
		width: 100%;
		height: 100%;
		border: 0;
	}
	.cctv-modal-player {
		position: relative;
		width: 100%;
		padding-top: 56.25%;
		background: #000;
	}
	.cctv-modal-player iframe {
		position: absolute;
		inset: 0;
		width: 100%;
		height: 100%;
		border: 0;
	}
</style>

<header class="page-header">
	<h2><i class="fas fa-video mr-2"></i><?= html_escape($page_title) ?></h2>
	<div class="right-wrapper text-right">
		<ol class="breadcrumbs">
			<li><a href="<?= base_url('dashboard') ?>"><i class="fas fa-home"></i></a></li>
			<li><span>Live CCTV</span></li>
		</ol>
	</div>
</header>

<div class="row">
	<div class="col-12">
		<?php if ($this->session->flashdata('cctv_success')): ?>
			<div class="alert alert-success alert-dismissible fade show">
				<?= html_escape($this->session->flashdata('cctv_success')) ?>
				<button type="button" class="close" data-dismiss="alert">&times;</button>
			</div>
		<?php endif; ?>
		<?php if ($this->session->flashdata('cctv_error')): ?>
			<div class="alert alert-danger alert-dismissible fade show">
				<?= html_escape($this->session->flashdata('cctv_error')) ?>
				<button type="button" class="close" data-dismiss="alert">&times;</button>
			</div>
		<?php endif; ?>

		<?php if (!$table_ready): ?>
			<div class="alert alert-warning">
				<strong>Tabel <code>cctv_camera</code> belum tersedia.</strong>
				Silakan import file <code>sql_cctv_monitoring.sql</code> ke database terlebih dahulu.
			</div>
		<?php else: ?>
			<div class="card">
				<div class="card-body">
					<div class="cctv-toolbar">
						<div class="btn-group flex-wrap" role="group" aria-label="Filter Lokasi">
							<?php foreach ($locations as $loc): ?>
								<a href="<?= base_url('cctv?lokasi=' . rawurlencode($loc) . '&per_page=' . (int) $per_page) ?>"
								   class="btn btn-sm <?= $selected_lokasi === $loc ? 'btn-primary' : 'btn-default' ?>">
									<i class="fas fa-building mr-1"></i><?= html_escape($loc) ?>
								</a>
							<?php endforeach; ?>
							<?php if (count($locations) > 1): ?>
								<a href="<?= base_url('cctv?lokasi=ALL&per_page=' . (int) $per_page) ?>"
								   class="btn btn-sm <?= $selected_lokasi === 'ALL' ? 'btn-primary' : 'btn-default' ?>">
									Semua Lokasi
								</a>
							<?php endif; ?>
						</div>

						<div class="d-flex align-items-center" style="gap:8px;">
							<div class="btn-group btn-group-sm" role="group" aria-label="Kamera per halaman">
								<?php foreach ([4, 6, 9] as $gridCount): ?>
									<a href="<?= base_url('cctv?lokasi=' . rawurlencode($selected_lokasi) . '&per_page=' . $gridCount) ?>"
									   class="btn <?= (int) $per_page === $gridCount ? 'btn-dark' : 'btn-outline-secondary' ?>">
										<?= $gridCount ?>/hal
									</a>
								<?php endforeach; ?>
							</div>
							<button type="button" class="btn btn-sm btn-outline-primary" id="btnReloadAllCctv" title="Muat ulang semua stream">
								<i class="fas fa-sync-alt"></i> Reload
							</button>
							<?php if ($can_manage && $selected_lokasi !== '' && $selected_lokasi !== 'ALL'): ?>
								<button type="button" class="btn btn-sm btn-outline-info" data-toggle="modal" data-target="#modalCctvLocationUrl" title="Atur URL Tunnel untuk semua kamera di lokasi ini">
									<i class="fas fa-link"></i> Set URL Lokasi
								</button>
							<?php endif; ?>
							<?php if ($can_manage): ?>
								<button type="button" class="btn btn-sm btn-success" id="btnAddCctv">
									<i class="fas fa-plus"></i> Tambah Kamera
								</button>
							<?php endif; ?>
						</div>
					</div>

					<?php if (empty($cameras)): ?>
						<div class="text-center text-muted py-5">
							<i class="fas fa-video-slash fa-2x mb-2"></i>
							<p class="mb-0">Belum ada kamera aktif untuk lokasi ini.</p>
						</div>
					<?php else: ?>
						<div class="cctv-grid grid-<?= (int) $per_page ?>">
							<?php foreach ($cameras as $cam): ?>
								<?php
								$camBaseUrl = Md_cctv::resolveBaseUrl(isset($cam->stream_base_url) ? $cam->stream_base_url : '', $stream_base_url);
								$subUrl = Md_cctv::buildStreamUrl($camBaseUrl, $cam->stream_key);
								$hdKey = !empty($cam->stream_key_hd) ? $cam->stream_key_hd : $cam->stream_key;
								$hdUrl = Md_cctv::buildStreamUrl($camBaseUrl, $hdKey);
								?>
								<div class="cctv-card <?= !$cam->is_active ? 'is-inactive' : '' ?>">
									<div class="cctv-card-head">
										<div class="cctv-card-title" title="<?= html_escape($cam->nama_kamera) ?>">
											<span class="badge badge-info mr-1"><?= html_escape($cam->merek) ?></span>
											<?= html_escape($cam->nama_kamera) ?>
											<?php if (!$cam->is_active): ?>
												<span class="badge badge-secondary ml-1">Nonaktif</span>
											<?php endif; ?>
										</div>
										<div class="d-flex align-items-center" style="gap:4px;">
											<button type="button"
													class="btn btn-xs btn-outline-light btn-zoom-cctv"
													data-title="<?= html_escape($cam->lokasi . ' - ' . $cam->nama_kamera) ?>"
													data-hd-url="<?= html_escape($hdUrl) ?>"
													title="Perbesar (HD)">
												<i class="fas fa-expand"></i>
											</button>
											<?php if ($can_manage): ?>
												<button type="button"
														class="btn btn-xs btn-outline-warning btn-edit-cctv"
														data-id="<?= (int) $cam->id ?>"
														data-lokasi="<?= html_escape($cam->lokasi) ?>"
														data-nama="<?= html_escape($cam->nama_kamera) ?>"
														data-stream="<?= html_escape($cam->stream_key) ?>"
														data-stream-hd="<?= html_escape((string) $cam->stream_key_hd) ?>"
														data-base-url="<?= html_escape((string) (isset($cam->stream_base_url) ? $cam->stream_base_url : '')) ?>"
														data-merek="<?= html_escape($cam->merek) ?>"
														data-urutan="<?= (int) $cam->urutan ?>"
														data-active="<?= (int) $cam->is_active ?>"
														title="Edit Kamera">
													<i class="fas fa-edit"></i>
												</button>
												<form method="post" action="<?= base_url('cctv/delete/' . (int) $cam->id) ?>" class="d-inline" onsubmit="return confirm('Hapus kamera ini?');">
													<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
													<input type="hidden" name="lokasi" value="<?= html_escape($selected_lokasi) ?>">
													<button type="submit" class="btn btn-xs btn-outline-danger" title="Hapus Kamera">
														<i class="fas fa-trash"></i>
													</button>
												</form>
											<?php endif; ?>
										</div>
									</div>
									<div class="cctv-player-wrap">
										<?php if ($cam->is_active): ?>
											<iframe class="cctv-iframe"
													src="<?= html_escape($subUrl) ?>"
													allow="autoplay; fullscreen"
													loading="lazy"></iframe>
										<?php else: ?>
											<div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#8c96ab;font-size:12px;text-align:center;padding:12px;">
												<i class="fas fa-video-slash fa-lg mb-2"></i>
												<span>Kamera nonaktif</span>
												<small>Jalankan relay di lokasi ini lalu klik <strong>Set URL Lokasi</strong></small>
											</div>
										<?php endif; ?>
									</div>
								</div>
							<?php endforeach; ?>
						</div>

						<?php if ($total_pages > 1): ?>
							<nav class="mt-3 d-flex justify-content-between align-items-center">
								<small class="text-muted">Menampilkan halaman <?= (int) $current_page ?> dari <?= (int) $total_pages ?> (total <?= (int) $total_cameras ?> kamera)</small>
								<ul class="pagination pagination-sm mb-0">
									<?php for ($p = 1; $p <= $total_pages; $p++): ?>
										<li class="page-item <?= $p === (int) $current_page ? 'active' : '' ?>">
											<a class="page-link" href="<?= base_url('cctv?lokasi=' . rawurlencode($selected_lokasi) . '&per_page=' . (int) $per_page . '&page=' . $p) ?>"><?= $p ?></a>
										</li>
									<?php endfor; ?>
								</ul>
							</nav>
						<?php endif; ?>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
</div>

<!-- Modal Fullscreen / HD -->
<div class="modal fade" id="modalCctvZoom" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-xl modal-dialog-centered" role="document">
		<div class="modal-content bg-dark text-white">
			<div class="modal-header py-2 border-secondary">
				<h5 class="modal-title" id="modalCctvZoomTitle">Live CCTV</h5>
				<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body p-0">
				<div class="cctv-modal-player">
					<iframe id="modalCctvZoomFrame" src="about:blank" allow="autoplay; fullscreen"></iframe>
				</div>
			</div>
		</div>
	</div>
</div>

<?php if ($can_manage): ?>
<!-- Modal Tambah / Edit Kamera -->
<div class="modal fade" id="modalCctvForm" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<form method="post" action="<?= base_url('cctv/save') ?>" class="modal-content">
			<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
			<input type="hidden" name="id" id="cctvFormId" value="0">
			<div class="modal-header">
				<h5 class="modal-title" id="modalCctvFormTitle">Tambah Kamera CCTV</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div class="form-group">
					<label>Lokasi / Cabang <span class="text-danger">*</span></label>
					<input type="text" name="lokasi" id="cctvFormLokasi" class="form-control" required maxlength="100" placeholder="Kantor Pusat" value="<?= html_escape($selected_lokasi !== 'ALL' ? $selected_lokasi : 'Kantor Pusat') ?>">
				</div>
				<div class="form-group">
					<label>Nama Kamera <span class="text-danger">*</span></label>
					<input type="text" name="nama_kamera" id="cctvFormNama" class="form-control" required maxlength="120" placeholder="Lobby Depan">
				</div>
				<div class="form-row">
					<div class="form-group col-md-6">
						<label>Stream Key (Sub Stream) <span class="text-danger">*</span></label>
						<input type="text" name="stream_key" id="cctvFormStream" class="form-control" required maxlength="100" pattern="[A-Za-z0-9_-]+" placeholder="kp_dahua_1">
						<small class="form-text text-muted">Sesuai key di <code>go2rtc.yaml</code>.</small>
					</div>
					<div class="form-group col-md-6">
						<label>Stream Key HD (Opsional)</label>
						<input type="text" name="stream_key_hd" id="cctvFormStreamHd" class="form-control" maxlength="100" pattern="[A-Za-z0-9_-]*" placeholder="kp_dahua_1_hd">
					</div>
				</div>
				<div class="form-group">
					<label>URL Relay / Tunnel Cabang (Opsional)</label>
					<input type="text" name="stream_base_url" id="cctvFormBaseUrl" class="form-control" maxlength="255" placeholder="Kosongkan untuk pakai default .env (contoh: https://xxxx.trycloudflare.com)">
				</div>
				<div class="form-row">
					<div class="form-group col-md-6">
						<label>Merek</label>
						<select name="merek" id="cctvFormMerek" class="form-control">
							<option value="Dahua">Dahua</option>
							<option value="Hikvision">Hikvision</option>
							<option value="Lainnya">Lainnya</option>
						</select>
					</div>
					<div class="form-group col-md-6">
						<label>Urutan Tampil</label>
						<input type="number" name="urutan" id="cctvFormUrutan" class="form-control" value="0">
					</div>
				</div>
				<div class="form-check">
					<input type="checkbox" name="is_active" id="cctvFormActive" class="form-check-input" value="1" checked>
					<label class="form-check-label" for="cctvFormActive">Kamera Aktif</label>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
				<button type="submit" class="btn btn-primary">Simpan</button>
			</div>
		</form>
	</div>
</div>

<!-- Modal Set URL Relay per Lokasi/Cabang -->
<div class="modal fade" id="modalCctvLocationUrl" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<form method="post" action="<?= base_url('cctv/update_location_url') ?>" class="modal-content">
			<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
			<input type="hidden" name="lokasi" value="<?= html_escape($selected_lokasi) ?>">
			<div class="modal-header">
				<h5 class="modal-title">Set URL Relay: <?= html_escape($selected_lokasi) ?></h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div class="form-group">
					<label>URL Tunnel / Relay (HTTPS)</label>
					<input type="text" name="stream_base_url" class="form-control" maxlength="255" placeholder="https://xxxx.trycloudflare.com" value="<?= html_escape(!empty($cameras) && !empty($cameras[0]->stream_base_url) ? $cameras[0]->stream_base_url : '') ?>">
					<small class="form-text text-muted">Berlaku untuk semua kamera di lokasi <strong><?= html_escape($selected_lokasi) ?></strong>. Kosongkan untuk kembali ke default <code>.env</code>.</small>
				</div>
				<div class="form-check">
					<input type="checkbox" name="activate_all" id="cctvActivateAll" class="form-check-input" value="1" checked>
					<label class="form-check-label" for="cctvActivateAll">Aktifkan semua kamera di lokasi ini sekaligus</label>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
				<button type="submit" class="btn btn-primary">Simpan URL Lokasi</button>
			</div>
		</form>
	</div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
	var zoomModal = window.jQuery ? window.jQuery('#modalCctvZoom') : null;
	var zoomFrame = document.getElementById('modalCctvZoomFrame');
	var zoomTitle = document.getElementById('modalCctvZoomTitle');

	document.querySelectorAll('.btn-zoom-cctv').forEach(function(btn) {
		btn.addEventListener('click', function() {
			if (zoomTitle) zoomTitle.textContent = btn.getAttribute('data-title') || 'Live CCTV';
			if (zoomFrame) zoomFrame.src = btn.getAttribute('data-hd-url') || 'about:blank';
			if (zoomModal) zoomModal.modal('show');
		});
	});

	if (zoomModal) {
		zoomModal.on('hidden.bs.modal', function() {
			if (zoomFrame) zoomFrame.src = 'about:blank';
		});
	}

	var btnReload = document.getElementById('btnReloadAllCctv');
	if (btnReload) {
		btnReload.addEventListener('click', function() {
			document.querySelectorAll('.cctv-iframe').forEach(function(iframe) {
				var src = iframe.getAttribute('src');
				if (src) iframe.setAttribute('src', src);
			});
		});
	}

	var btnAdd = document.getElementById('btnAddCctv');
	var formModal = window.jQuery ? window.jQuery('#modalCctvForm') : null;
	if (btnAdd && formModal) {
		btnAdd.addEventListener('click', function() {
			document.getElementById('modalCctvFormTitle').textContent = 'Tambah Kamera CCTV';
			document.getElementById('cctvFormId').value = '0';
			document.getElementById('cctvFormNama').value = '';
			document.getElementById('cctvFormStream').value = '';
			document.getElementById('cctvFormStreamHd').value = '';
			document.getElementById('cctvFormBaseUrl').value = '';
			document.getElementById('cctvFormMerek').value = 'Dahua';
			document.getElementById('cctvFormUrutan').value = '0';
			document.getElementById('cctvFormActive').checked = true;
			formModal.modal('show');
		});
	}

	document.querySelectorAll('.btn-edit-cctv').forEach(function(btn) {
		btn.addEventListener('click', function() {
			if (!formModal) return;
			document.getElementById('modalCctvFormTitle').textContent = 'Edit Kamera CCTV';
			document.getElementById('cctvFormId').value = btn.getAttribute('data-id') || '0';
			document.getElementById('cctvFormLokasi').value = btn.getAttribute('data-lokasi') || '';
			document.getElementById('cctvFormNama').value = btn.getAttribute('data-nama') || '';
			document.getElementById('cctvFormStream').value = btn.getAttribute('data-stream') || '';
			document.getElementById('cctvFormStreamHd').value = btn.getAttribute('data-stream-hd') || '';
			document.getElementById('cctvFormBaseUrl').value = btn.getAttribute('data-base-url') || '';
			document.getElementById('cctvFormMerek').value = btn.getAttribute('data-merek') || 'Dahua';
			document.getElementById('cctvFormUrutan').value = btn.getAttribute('data-urutan') || '0';
			document.getElementById('cctvFormActive').checked = btn.getAttribute('data-active') === '1';
			formModal.modal('show');
		});
	});
});
</script>
