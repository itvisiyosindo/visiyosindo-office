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
	.cctv-player-wrap iframe,
	.cctv-player-wrap img.cctv-snap-img {
		position: absolute;
		inset: 0;
		width: 100%;
		height: 100%;
		border: 0;
		object-fit: contain;
		background: #000;
	}
	.cctv-snap-placeholder {
		position: absolute;
		inset: 0;
		display: flex;
		flex-direction: column;
		align-items: center;
		justify-content: center;
		color: #9aa5bb;
		font-size: 12px;
		text-align: center;
		padding: 12px;
		background: #0d1017;
	}
	.cctv-snap-badge {
		position: absolute;
		left: 8px;
		bottom: 8px;
		z-index: 2;
		padding: 2px 7px;
		border-radius: 4px;
		font-size: 11px;
		font-weight: 600;
		background: rgba(15, 19, 28, 0.78);
		color: #d6deed;
		pointer-events: none;
	}
	.cctv-snap-badge.is-live { color: #6ef0a0; }
	.cctv-snap-badge.is-stale { color: #ffd166; }
	.cctv-snap-badge.is-offline { color: #ff7b7b; }
	.cctv-modal-player {
		position: relative;
		width: 100%;
		padding-top: 56.25%;
		background: #000;
	}
	.cctv-modal-player iframe,
	.cctv-modal-player img {
		position: absolute;
		inset: 0;
		width: 100%;
		height: 100%;
		border: 0;
		object-fit: contain;
		background: #000;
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
								$snapSpec = Md_cctv::parseSnapshotSpec($camBaseUrl, $cam->stream_key, $cam->urutan);
								$isSnapshot = ($snapSpec !== null);
								$snapEndpoint = $isSnapshot ? base_url('cctv/snapshot/' . (int) $cam->id) : '';
								$subUrl = $isSnapshot ? '' : Md_cctv::buildStreamUrl($camBaseUrl, $cam->stream_key);
								$hdKey = !empty($cam->stream_key_hd) ? $cam->stream_key_hd : $cam->stream_key;
								$hdUrl = $isSnapshot ? '' : Md_cctv::buildStreamUrl($camBaseUrl, $hdKey);
								?>
								<div class="cctv-card <?= !$cam->is_active ? 'is-inactive' : '' ?>">
									<div class="cctv-card-head">
										<div class="cctv-card-title" title="<?= html_escape($cam->nama_kamera) ?>">
											<span class="badge badge-info mr-1"><?= html_escape($cam->merek) ?></span>
											<?= html_escape($cam->nama_kamera) ?>
											<?php if ($isSnapshot): ?>
												<span class="badge badge-dark ml-1" title="Auto-refresh FTP Snapshot 24 jam">FTP</span>
											<?php endif; ?>
											<?php if (!$cam->is_active): ?>
												<span class="badge badge-secondary ml-1">Nonaktif</span>
											<?php endif; ?>
										</div>
										<div class="d-flex align-items-center" style="gap:4px;">
											<button type="button"
													class="btn btn-xs btn-outline-light btn-zoom-cctv"
													data-title="<?= html_escape($cam->lokasi . ' - ' . $cam->nama_kamera) ?>"
													data-mode="<?= $isSnapshot ? 'snapshot' : 'stream' ?>"
													data-hd-url="<?= html_escape($isSnapshot ? $snapEndpoint : $hdUrl) ?>"
													title="Perbesar">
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
										<?php if ($cam->is_active && $isSnapshot): ?>
											<img class="cctv-snap-img d-none"
												 alt="<?= html_escape($cam->nama_kamera) ?>"
												 data-snap-url="<?= html_escape($snapEndpoint) ?>"
												 data-folder="<?= html_escape($snapSpec['folder']) ?>"
												 data-channel="<?= (int) $snapSpec['channel'] ?>">
											<div class="cctv-snap-placeholder">
												<i class="fas fa-sync fa-spin mb-2"></i>
												<span>Memuat snapshot FTP...</span>
												<small>Folder: <code><?= html_escape($snapSpec['folder']) ?></code> &bull; Ch <?= (int) $snapSpec['channel'] ?></small>
											</div>
											<span class="cctv-snap-badge d-none">LIVE</span>
										<?php elseif ($cam->is_active): ?>
											<iframe class="cctv-iframe"
													src="<?= html_escape($subUrl) ?>"
													allow="autoplay; fullscreen"
													loading="lazy"></iframe>
										<?php else: ?>
											<div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#8c96ab;font-size:12px;text-align:center;padding:12px;">
												<i class="fas fa-video-slash fa-lg mb-2"></i>
												<span>Kamera nonaktif</span>
												<small>Atur sumber CCTV lewat tombol <strong>Set URL Lokasi</strong></small>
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
					<img id="modalCctvZoomImg" class="d-none" alt="Live CCTV Snapshot">
					<span id="modalCctvZoomBadge" class="cctv-snap-badge d-none">LIVE</span>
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
					<label>Sumber Stream / FTP Snapshot (Opsional)</label>
					<input type="text" name="stream_base_url" id="cctvFormBaseUrl" class="form-control" maxlength="255" placeholder="snapshot://lt3 atau https://xxxx.trycloudflare.com (kosong = default .env)">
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

<?php
$curLocBaseUrl = (!empty($cameras) && !empty($cameras[0]->stream_base_url)) ? (string) $cameras[0]->stream_base_url : '';
$curLocSnapSpec = $curLocBaseUrl !== '' ? Md_cctv::parseSnapshotSpec($curLocBaseUrl) : null;
$curLocIsSnap = ($curLocSnapSpec !== null);
?>
<!-- Modal Set Sumber CCTV per Lokasi/Cabang -->
<div class="modal fade" id="modalCctvLocationUrl" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<form method="post" action="<?= base_url('cctv/update_location_url') ?>" class="modal-content">
			<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
			<input type="hidden" name="lokasi" value="<?= html_escape($selected_lokasi) ?>">
			<div class="modal-header">
				<h5 class="modal-title">Set Sumber CCTV: <?= html_escape($selected_lokasi) ?></h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div class="form-group">
					<label>Mode Koneksi</label>
					<div class="btn-group btn-group-toggle d-flex" data-toggle="buttons">
						<label class="btn btn-sm btn-outline-primary flex-fill <?= $curLocIsSnap ? 'active' : '' ?>">
							<input type="radio" name="relay_mode" value="snapshot" class="cctv-mode-radio" <?= $curLocIsSnap ? 'checked' : '' ?>>
							FTP Snapshot 24 Jam (Rp 0)
						</label>
						<label class="btn btn-sm btn-outline-primary flex-fill <?= !$curLocIsSnap ? 'active' : '' ?>">
							<input type="radio" name="relay_mode" value="relay" class="cctv-mode-radio" <?= !$curLocIsSnap ? 'checked' : '' ?>>
							Video Relay (HTTPS / go2rtc)
						</label>
					</div>
				</div>
				<div class="form-group <?= $curLocIsSnap ? '' : 'd-none' ?>" id="cctvLocSnapGroup">
					<label>Nama Folder FTP di cPanel</label>
					<input type="text" name="ftp_folder" id="cctvLocFtpFolder" class="form-control" maxlength="60" pattern="[A-Za-z0-9_-]*" placeholder="contoh: lt3, lt2, gudang, yogja" value="<?= html_escape($curLocIsSnap ? $curLocSnapSpec['folder'] : '') ?>">
					<small class="form-text text-muted">Sesuaikan dengan <strong>Remote Directory</strong> FTP di box DVR lokasi <strong><?= html_escape($selected_lokasi) ?></strong> (disimpan di <code>uploads/cctv_snap/&lt;folder&gt;/</code>).</small>
				</div>
				<div class="form-group <?= $curLocIsSnap ? 'd-none' : '' ?>" id="cctvLocRelayGroup">
					<label>URL Tunnel / Relay (HTTPS)</label>
					<input type="text" name="stream_base_url" id="cctvLocStreamUrl" class="form-control" maxlength="255" placeholder="https://xxxx.trycloudflare.com" value="<?= html_escape(!$curLocIsSnap ? $curLocBaseUrl : '') ?>">
					<small class="form-text text-muted">Berlaku untuk semua kamera di lokasi <strong><?= html_escape($selected_lokasi) ?></strong>. Kosongkan untuk kembali ke default <code>.env</code>.</small>
				</div>
				<div class="form-check">
					<input type="checkbox" name="activate_all" id="cctvActivateAll" class="form-check-input" value="1" checked>
					<label class="form-check-label" for="cctvActivateAll">Aktifkan semua kamera di lokasi ini sekaligus</label>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
				<button type="submit" class="btn btn-primary">Simpan Sumber Lokasi</button>
			</div>
		</form>
	</div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
	var SNAP_GRID_INTERVAL_MS = 3000;
	var SNAP_ZOOM_INTERVAL_MS = 1500;
	var zoomModal = window.jQuery ? window.jQuery('#modalCctvZoom') : null;
	var zoomFrame = document.getElementById('modalCctvZoomFrame');
	var zoomImg = document.getElementById('modalCctvZoomImg');
	var zoomBadge = document.getElementById('modalCctvZoomBadge');
	var zoomTitle = document.getElementById('modalCctvZoomTitle');
	var zoomTimer = null;
	var zoomOpen = false;
	var sessionExpired = false;

	function updateSnapBadge(badgeEl, snapTime, ageSec) {
		if (!badgeEl) return;
		badgeEl.classList.remove('d-none', 'is-live', 'is-stale', 'is-offline');
		if (ageSec <= 60) {
			badgeEl.classList.add('is-live');
			badgeEl.textContent = '● LIVE ' + (snapTime || '');
		} else if (ageSec <= 300) {
			badgeEl.classList.add('is-stale');
			badgeEl.textContent = '● ' + Math.floor(ageSec / 60) + ' mnt lalu (' + (snapTime || '') + ')';
		} else {
			badgeEl.classList.add('is-offline');
			badgeEl.textContent = '● Offline (' + (snapTime || 'lama') + ')';
		}
	}

	function fetchSnapshotInto(imgEl, badgeEl, placeholderEl) {
		if (!imgEl || sessionExpired) return;
		var baseUrl = imgEl.getAttribute('data-snap-url');
		if (!baseUrl) return;
		if (imgEl.dataset.loading === '1') return;
		imgEl.dataset.loading = '1';

		var sep = baseUrl.indexOf('?') === -1 ? '?' : '&';
		fetch(baseUrl + sep + 't=' + Date.now(), {
			credentials: 'same-origin',
			cache: 'no-store'
		}).then(function(res) {
			if (res.status === 403) {
				sessionExpired = true;
				throw new Error('forbidden');
			}
			if (!res.ok) {
				throw new Error('waiting');
			}
			var snapTime = res.headers.get('X-Snapshot-Time') || '';
			var ageSec = parseInt(res.headers.get('X-Snapshot-Age') || '0', 10) || 0;
			return res.blob().then(function(blob) {
				return { blob: blob, snapTime: snapTime, ageSec: ageSec };
			});
		}).then(function(data) {
			var nextUrl = URL.createObjectURL(data.blob);
			var prevUrl = imgEl.dataset.objUrl || '';
			imgEl.onload = function() {
				if (prevUrl) URL.revokeObjectURL(prevUrl);
			};
			imgEl.dataset.objUrl = nextUrl;
			imgEl.src = nextUrl;
			imgEl.classList.remove('d-none');
			if (placeholderEl) placeholderEl.classList.add('d-none');
			updateSnapBadge(badgeEl, data.snapTime, data.ageSec);
		}).catch(function(err) {
			if (err && err.message === 'forbidden') return;
			if (placeholderEl && imgEl.classList.contains('d-none')) {
				var folder = imgEl.getAttribute('data-folder') || '';
				var ch = imgEl.getAttribute('data-channel') || '1';
				var span = placeholderEl.querySelector('span');
				var icon = placeholderEl.querySelector('i');
				var small = placeholderEl.querySelector('small');
				if (icon) icon.className = 'fas fa-camera fa-lg mb-2';
				if (span) span.textContent = 'Menunggu foto FTP dari DVR...';
				if (small) small.textContent = 'Folder: ' + folder + ' • Ch ' + ch;
			}
		}).finally(function() {
			imgEl.dataset.loading = '0';
		});
	}

	var snapImgs = Array.prototype.slice.call(document.querySelectorAll('.cctv-snap-img'));
	function refreshAllSnapshots() {
		if (document.hidden || sessionExpired || zoomOpen) return;
		snapImgs.forEach(function(img) {
			var wrap = img.closest('.cctv-player-wrap');
			var badge = wrap ? wrap.querySelector('.cctv-snap-badge') : null;
			var placeholder = wrap ? wrap.querySelector('.cctv-snap-placeholder') : null;
			fetchSnapshotInto(img, badge, placeholder);
		});
	}

	if (snapImgs.length > 0) {
		refreshAllSnapshots();
		setInterval(refreshAllSnapshots, SNAP_GRID_INTERVAL_MS);
		document.addEventListener('visibilitychange', function() {
			if (!document.hidden) refreshAllSnapshots();
		});
	}

	function stopZoomSnapshot() {
		zoomOpen = false;
		if (zoomTimer) {
			clearInterval(zoomTimer);
			zoomTimer = null;
		}
		if (zoomImg) {
			if (zoomImg.dataset.objUrl) {
				URL.revokeObjectURL(zoomImg.dataset.objUrl);
				zoomImg.dataset.objUrl = '';
			}
			zoomImg.removeAttribute('src');
			zoomImg.removeAttribute('data-snap-url');
			zoomImg.classList.add('d-none');
		}
		if (zoomBadge) zoomBadge.classList.add('d-none');
	}

	document.querySelectorAll('.btn-zoom-cctv').forEach(function(btn) {
		btn.addEventListener('click', function() {
			stopZoomSnapshot();
			var mode = btn.getAttribute('data-mode') || 'stream';
			var url = btn.getAttribute('data-hd-url') || '';
			if (zoomTitle) zoomTitle.textContent = btn.getAttribute('data-title') || 'Live CCTV';
			if (mode === 'snapshot' && zoomImg) {
				zoomOpen = true;
				if (zoomFrame) {
					zoomFrame.src = 'about:blank';
					zoomFrame.classList.add('d-none');
				}
				zoomImg.setAttribute('data-snap-url', url);
				fetchSnapshotInto(zoomImg, zoomBadge, null);
				zoomTimer = setInterval(function() {
					if (!document.hidden) fetchSnapshotInto(zoomImg, zoomBadge, null);
				}, SNAP_ZOOM_INTERVAL_MS);
			} else if (zoomFrame) {
				zoomFrame.classList.remove('d-none');
				zoomFrame.src = url || 'about:blank';
			}
			if (zoomModal) zoomModal.modal('show');
		});
	});

	if (zoomModal) {
		zoomModal.on('hidden.bs.modal', function() {
			var wasSnapZoom = zoomOpen;
			stopZoomSnapshot();
			if (zoomFrame) {
				zoomFrame.src = 'about:blank';
				zoomFrame.classList.remove('d-none');
			}
			if (wasSnapZoom) refreshAllSnapshots();
		});
	}

	var btnReload = document.getElementById('btnReloadAllCctv');
	if (btnReload) {
		btnReload.addEventListener('click', function() {
			document.querySelectorAll('.cctv-iframe').forEach(function(iframe) {
				var src = iframe.getAttribute('src');
				if (src) iframe.setAttribute('src', src);
			});
			refreshAllSnapshots();
		});
	}

	// Toggle Mode FTP Snapshot vs Video Relay pada Modal Set Sumber Lokasi
	var snapGroup = document.getElementById('cctvLocSnapGroup');
	var relayGroup = document.getElementById('cctvLocRelayGroup');
	function syncRelayMode(val) {
		var isSnap = val === 'snapshot';
		if (snapGroup) snapGroup.classList.toggle('d-none', !isSnap);
		if (relayGroup) relayGroup.classList.toggle('d-none', isSnap);
	}
	if (window.jQuery) {
		window.jQuery('#modalCctvLocationUrl').on('change', '.cctv-mode-radio', function() {
			syncRelayMode(this.value);
		});
	} else {
		document.querySelectorAll('.cctv-mode-radio').forEach(function(radio) {
			radio.addEventListener('change', function() { syncRelayMode(radio.value); });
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
