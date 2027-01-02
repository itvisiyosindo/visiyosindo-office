<header class="page-header">
	<h2><i class="fas fa-boxes text-primary"></i>&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
		<ol class="breadcrumbs">
			<li><a href="<?= base_url('dashboard') ?>"><i class="fas fa-home"></i></a></li>
			<li><span>Audit Internal</span></li>
			<li><span>Audit Warehouse</span></li>
		</ol>
	</div>
</header>

<div class="row">
	<div class="col-md-12">
		<!-- Filter & KPI Summary -->
		<div class="card shadow-sm mb-3" style="border-radius: 10px;">
			<div class="card-body py-3">
				<form method="GET" action="<?= base_url('audit/warehouse') ?>" class="row align-items-end">
					<div class="col-md-3 mb-2 mb-md-0">
						<label class="small font-weight-bold text-muted mb-1">Tahun Audit</label>
						<select name="tahun" class="form-control form-control-sm">
							<option value="2026" <?= $selected_year == 2026 ? 'selected' : '' ?>>2026</option>
							<option value="2027" <?= $selected_year == 2027 ? 'selected' : '' ?>>2027</option>
						</select>
					</div>
					<div class="col-md-4 mb-2 mb-md-0">
						<label class="small font-weight-bold text-muted mb-1">Filter Gudang</label>
						<select name="gudang" class="form-control form-control-sm">
							<option value="all">-- Semua Gudang Aktif --</option>
							<?php foreach ($gudang_list as $g): ?>
								<option value="<?= $g->id_gudang ?>" <?= (string)$selected_gudang === (string)$g->id_gudang ? 'selected' : '' ?>>
									<?= htmlspecialchars($g->nama_gudang ?? ($g->nama ?? 'Gudang #' . $g->id_gudang)) ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-md-3 mb-2 mb-md-0">
						<label class="small font-weight-bold text-muted mb-1">Cari Barang</label>
						<input type="text" id="searchWarehouseItem" class="form-control form-control-sm" placeholder="Ketik nama / kode barang...">
					</div>
					<div class="col-md-2">
						<button type="submit" class="btn btn-primary btn-sm btn-block font-weight-bold">
							<i class="fas fa-filter mr-1"></i> Tampilkan
						</button>
					</div>
				</form>
			</div>
		</div>

		<?php
			$total_items = count($items);
			$audited_count = 0;
			$sesuai_count = 0;
			$temuan_count = 0;
			foreach ($items as $it) {
				if ($it['status_audit'] !== 'Belum Diaudit') {
					$audited_count++;
					if ($it['status_audit'] === 'Terverifikasi / Sesuai') $sesuai_count++;
					if ($it['status_audit'] === 'Temuan / Selisih') $temuan_count++;
				}
			}
			$akurasi = $audited_count > 0 ? round(($sesuai_count / $audited_count) * 100, 1) : 0;
		?>

		<div class="row mb-3">
			<div class="col-md-3 col-6 mb-2">
				<div class="card border-left-primary shadow-sm p-3" style="border-left: 4px solid #3b82f6;">
					<div class="small text-muted font-weight-bold text-uppercase">Total Item Stok</div>
					<div class="h4 font-weight-bold mb-0"><?= $total_items ?></div>
				</div>
			</div>
			<div class="col-md-3 col-6 mb-2">
				<div class="card shadow-sm p-3" style="border-left: 4px solid #10b981;">
					<div class="small text-muted font-weight-bold text-uppercase">Sudah Diuji Petik</div>
					<div class="h4 font-weight-bold mb-0 text-success"><?= $audited_count ?></div>
				</div>
			</div>
			<div class="col-md-3 col-6 mb-2">
				<div class="card shadow-sm p-3" style="border-left: 4px solid #ef4444;">
					<div class="small text-muted font-weight-bold text-uppercase">Temuan / Selisih</div>
					<div class="h4 font-weight-bold mb-0 text-danger"><?= $temuan_count ?></div>
				</div>
			</div>
			<div class="col-md-3 col-6 mb-2">
				<div class="card shadow-sm p-3" style="border-left: 4px solid #f59e0b;">
					<div class="small text-muted font-weight-bold text-uppercase">Akurasi (Target ≥ 98%)</div>
					<div class="h4 font-weight-bold mb-0 <?= $akurasi >= 98 ? 'text-success' : 'text-warning' ?>"><?= $akurasi ?>%</div>
				</div>
			</div>
		</div>

		<!-- Folder Drive Utama Bukti Foto Gudang (1 Link untuk Banyak Foto) -->
		<div class="card shadow-sm mb-3" style="border-radius: 10px; border-left: 4px solid #10b981;">
			<div class="card-body py-2 px-3">
				<div class="row align-items-center">
					<div class="col-md-4 mb-2 mb-md-0">
						<div class="font-weight-bold text-dark small">
							<i class="fab fa-google-drive text-success mr-1"></i> Link Folder Drive Bukti Foto Fisik Gudang
						</div>
						<div class="text-muted" style="font-size: 11px;">Cukup tempel 1 link folder Drive jika foto barang jumlahnya banyak.</div>
					</div>
					<div class="col-md-6 mb-2 mb-md-0">
						<input type="url" id="whFolderLinkInput" class="form-control form-control-sm" value="<?= htmlspecialchars($folder_link ?? '') ?>" placeholder="https://drive.google.com/drive/folders/..." <?= empty($bisa_foto) ? 'readonly' : '' ?>>
					</div>
					<div class="col-md-2 d-flex" style="gap: 6px;">
						<button type="button" class="btn btn-success btn-sm font-weight-bold flex-fill" onclick="saveWarehouseFolder(this)" <?= empty($bisa_foto) ? 'disabled' : '' ?>>
							<i class="fas fa-save mr-1"></i> Simpan
						</button>
						<?php if (!empty($folder_link)): ?>
							<a href="<?= htmlspecialchars($folder_link) ?>" target="_blank" class="btn btn-outline-primary btn-sm" title="Buka Folder Drive">
								<i class="fas fa-external-link-alt"></i>
							</a>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>

		<?php if (empty($bisa_audit)): ?>
			<div class="alert alert-info py-2 small">
				<i class="fas fa-lock mr-1"></i> Status, qty, dan catatan hanya bisa diubah oleh auditor (General Affair). <?= !empty($bisa_foto) ? 'Anda bisa menambahkan bukti foto.' : 'Anda hanya bisa melihat.' ?>
			</div>
		<?php endif; ?>

		<!-- Tabel Audit Warehouse -->
		<div class="card shadow-sm" style="border-radius: 10px;">
			<div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
				<h6 class="m-0 font-weight-bold text-dark">
					<i class="fas fa-clipboard-list text-primary mr-1"></i> Lembar Uji Petik Stock Gudang (Fisik vs Office/Kartu Stok)
				</h6>
				<div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
					<button type="button" class="btn btn-sm btn-success font-weight-bold <?= empty($bisa_foto) ? 'd-none' : '' ?>" id="btnSimpanSemua" onclick="saveAllWarehouseRows()" disabled>
						<i class="fas fa-save mr-1"></i> Simpan Semua Perubahan (0)
					</button>
					<span class="badge badge-info px-2 py-1">Acuan: Sasaran Mutu Warehouse 2026</span>
					<a href="<?= base_url('audit/cetak_warehouse?tahun=' . $selected_year . '&gudang=' . urlencode($selected_gudang)) ?>" target="_blank" class="btn btn-xs btn-outline-danger font-weight-bold">
						<i class="fas fa-print mr-1"></i> Cetak Lembar Hasil Audit
					</a>
				</div>
			</div>
			<div class="card-body p-0">
				<div class="table-responsive" style="max-height: 70vh; overflow-y: auto;">
					<table class="table table-bordered table-hover mb-0" id="tableAuditWarehouse" style="font-size: 12.5px;">
						<thead class="thead-light">
							<tr>
								<th style="width: 40px;">No</th>
								<th style="width: 240px;">Nama Barang</th>
								<th style="width: 150px;">Gudang</th>
								<th style="width: 90px;" class="text-center">Qty Sistem</th>
								<th style="width: 110px;" class="text-center">Qty Kartu Stok</th>
								<th style="width: 110px;" class="text-center">Qty Fisik Rak</th>
								<th style="width: 80px;" class="text-center">Selisih</th>
								<th style="width: 210px;">Link Foto Fisik Barang</th>
								<th style="width: 170px;">Status Temuan</th>
								<th style="width: 200px;">Catatan Auditor</th>
								<th style="width: 85px;" class="text-center">Aksi</th>
							</tr>
						</thead>
						<tbody>
							<?php if (empty($items)): ?>
								<tr>
									<td colspan="11" class="text-center py-5 text-muted">Tidak ada data stok pada filter gudang ini.</td>
								</tr>
							<?php else: ?>
								<?php $no = 1; foreach ($items as $row): ?>
									<?php $rowKey = $row['id_barang'] . '_' . $row['id_gudang']; ?>
									<tr class="wh-row" data-key="<?= $rowKey ?>" data-row="<?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') ?>" data-search="<?= strtolower(htmlspecialchars($row['nama_barang'] . ' ' . $row['kode_barang'] . ' ' . $row['nama_gudang'])) ?>">
										<td class="text-center text-muted font-weight-bold"><?= $no++ ?></td>
										<td>
											<div class="font-weight-bold text-dark"><?= htmlspecialchars($row['nama_barang']) ?></div>
											<?php if (!empty($row['kode_barang'])): ?>
												<div class="small text-muted"><?= htmlspecialchars($row['kode_barang']) ?></div>
											<?php endif; ?>
										</td>
										<td><span class="badge badge-light border"><?= htmlspecialchars($row['nama_gudang']) ?></span></td>
										<td class="text-center font-weight-bold text-primary"><?= (int)$row['qty_sistem'] ?></td>
										<td>
											<input type="number" class="form-control form-control-sm text-center" id="kartu-<?= $rowKey ?>" value="<?= htmlspecialchars($row['qty_kartu_stok']) ?>" placeholder="-" <?= empty($bisa_audit) ? 'readonly' : '' ?>>
										</td>
										<td>
											<input type="number" class="form-control form-control-sm text-center" id="fisik-<?= $rowKey ?>" value="<?= htmlspecialchars($row['qty_fisik']) ?>" placeholder="-" <?= empty($bisa_audit) ? 'readonly' : 'oninput="hitungSelisih(\'' . $rowKey . '\', ' . (int)$row['qty_sistem'] . ')"' ?>>
										</td>
										<td class="text-center font-weight-bold" id="selisih-<?= $rowKey ?>">
											<?php
												$s = (int)$row['selisih'];
												echo $s === 0 ? '<span class="text-success">0</span>' : '<span class="text-danger">' . ($s > 0 ? '+' . $s : $s) . '</span>';
											?>
										</td>
										<td>
											<div class="input-group input-group-sm">
												<input type="url" class="form-control form-control-sm" id="foto-<?= $rowKey ?>" value="<?= htmlspecialchars($row['link_foto_fisik'] ?? '') ?>" placeholder="https://drive.google.com/..." <?= empty($bisa_foto) ? 'readonly' : '' ?>>
												<input type="file" accept="image/*" class="d-none" id="file-<?= $rowKey ?>" onchange='uploadWarehousePhoto(<?= json_encode($row) ?>, "<?= $rowKey ?>", this)' <?= empty($bisa_foto) ? 'disabled' : '' ?>>
												<div class="input-group-append">
													<button type="button" class="btn btn-outline-success" id="btn-upload-<?= $rowKey ?>" title="Upload Foto Langsung (HP/PC)" onclick="document.getElementById('file-<?= $rowKey ?>').click()" <?= empty($bisa_foto) ? 'disabled' : '' ?>>
														<i class="fas fa-camera"></i>
													</button>
													<?php if (!empty($row['link_foto_fisik'])): ?>
														<a href="<?= htmlspecialchars($row['link_foto_fisik']) ?>" target="_blank" class="btn btn-outline-primary" title="Buka Link Foto"><i class="fas fa-external-link-alt"></i></a>
													<?php endif; ?>
												</div>
											</div>
										</td>
										<td>
											<select class="d-none" id="status-<?= $rowKey ?>" <?= empty($bisa_audit) ? 'disabled' : '' ?>>
												<option value="Belum Diaudit" <?= $row['status_audit'] === 'Belum Diaudit' ? 'selected' : '' ?>>Belum Diaudit</option>
												<option value="Terverifikasi / Sesuai" <?= $row['status_audit'] === 'Terverifikasi / Sesuai' ? 'selected' : '' ?>>Terverifikasi / Sesuai</option>
												<option value="Observasi" <?= $row['status_audit'] === 'Observasi' ? 'selected' : '' ?>>Observasi</option>
												<option value="Temuan / Selisih" <?= $row['status_audit'] === 'Temuan / Selisih' ? 'selected' : '' ?>>Temuan / Selisih</option>
											</select>
											<div class="wh-status" id="ikon-<?= $rowKey ?>" data-status="<?= htmlspecialchars($row['status_audit']) ?>">
												<?php foreach ([
													'Terverifikasi / Sesuai' => 'fa-check',
													'Temuan / Selisih'       => 'fa-times',
													'Observasi'              => 'fa-eye',
													'Belum Diaudit'          => 'fa-minus',
												] as $stNama => $stIkon): ?>
													<button type="button" data-nilai="<?= $stNama ?>" title="<?= $stNama ?>" aria-label="<?= $stNama ?>" onclick="pilihStatus('<?= $rowKey ?>', this)" <?= empty($bisa_audit) ? 'disabled' : '' ?>><i class="fas <?= $stIkon ?>"></i></button>
												<?php endforeach; ?>
												<div class="wh-status-teks"><?= htmlspecialchars($row['status_audit']) ?></div>
											</div>
										</td>
										<td>
											<input type="text" class="form-control form-control-sm" id="catatan-<?= $rowKey ?>" value="<?= htmlspecialchars($row['catatan_audit']) ?>" placeholder="Catatan auditor..." <?= empty($bisa_audit) ? 'readonly' : '' ?>>
										</td>
										<td class="text-center">
											<button type="button" class="btn btn-xs btn-success font-weight-bold" onclick='saveWarehouseRow(<?= json_encode($row) ?>, "<?= $rowKey ?>", this)' <?= empty($bisa_foto) ? 'disabled' : '' ?>>
												<i class="fas fa-save"></i> Simpan
											</button>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>

<style>
	#tableAuditWarehouse tr.wh-dirty > td { background-color: #fff8e1; }
	#tableAuditWarehouse tr.wh-dirty > td:first-child { box-shadow: inset 4px 0 0 #f59e0b; }
	.wh-status { text-align: center; white-space: nowrap; }
	.wh-status button { width: 34px; height: 30px; padding: 0; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; color: #94a3b8; font-size: 15px; }
	.wh-status button:disabled { cursor: not-allowed; }
	.wh-status-teks { font-size: 11px; font-weight: 700; margin-top: 3px; color: #475569; }
	.wh-status[data-status="Terverifikasi / Sesuai"] button[data-nilai="Terverifikasi / Sesuai"] { background: #16a34a; border-color: #16a34a; color: #fff; }
	.wh-status[data-status="Temuan / Selisih"] button[data-nilai="Temuan / Selisih"] { background: #dc2626; border-color: #dc2626; color: #fff; }
	.wh-status[data-status="Observasi"] button[data-nilai="Observasi"] { background: #d97706; border-color: #d97706; color: #fff; }
	.wh-status[data-status="Belum Diaudit"] button[data-nilai="Belum Diaudit"] { background: #64748b; border-color: #64748b; color: #fff; }
	.wh-status[data-status="Terverifikasi / Sesuai"] .wh-status-teks { color: #16a34a; }
	.wh-status[data-status="Temuan / Selisih"] .wh-status-teks { color: #dc2626; }
	.wh-status[data-status="Observasi"] .wh-status-teks { color: #b45309; }
</style>

<script>
	document.getElementById('searchWarehouseItem').addEventListener('input', function() {
		var q = this.value.toLowerCase().trim();
		document.querySelectorAll('.wh-row').forEach(function(tr) {
			var txt = tr.getAttribute('data-search') || '';
			tr.style.display = txt.indexOf(q) !== -1 ? '' : 'none';
		});
	});

	function hitungSelisih(rowKey, qtySistem) {
		var fisikVal = document.getElementById('fisik-' + rowKey).value;
		var selisihEl = document.getElementById('selisih-' + rowKey);
		if (fisikVal === '') {
			selisihEl.innerHTML = '<span class="text-muted">-</span>';
			return;
		}
		var diff = parseInt(fisikVal, 10) - parseInt(qtySistem, 10);
		if (diff === 0) {
			selisihEl.innerHTML = '<span class="text-success">0</span>';
		} else {
			selisihEl.innerHTML = '<span class="text-danger">' + (diff > 0 ? '+' + diff : diff) + '</span>';
		}
	}

	function tampilkanStatus(rowKey) {
		var nilai = document.getElementById('status-' + rowKey).value;
		var box = document.getElementById('ikon-' + rowKey);
		box.setAttribute('data-status', nilai);
		box.querySelector('.wh-status-teks').textContent = nilai;
		box.querySelectorAll('button').forEach(function(b) {
			b.setAttribute('aria-pressed', b.getAttribute('data-nilai') === nilai ? 'true' : 'false');
		});
	}

	function pilihStatus(rowKey, btn) {
		document.getElementById('status-' + rowKey).value = btn.getAttribute('data-nilai');
		tampilkanStatus(rowKey);
		whRefreshDirty();
	}

	var WH_FIELDS = ['kartu', 'fisik', 'foto', 'status', 'catatan'];
	var whSaved = {};
	var whSavingAll = false;

	function whField(name, rowKey) {
		return document.getElementById(name + '-' + rowKey);
	}

	function whValues(rowKey) {
		var v = {};
		WH_FIELDS.forEach(function(f) { v[f] = whField(f, rowKey).value; });
		return v;
	}

	function whIsDirty(rowKey) {
		var now = whValues(rowKey);
		return WH_FIELDS.some(function(f) { return now[f] !== whSaved[rowKey][f]; });
	}

	function whDirtyRows() {
		return Array.prototype.filter.call(document.querySelectorAll('.wh-row'), function(tr) {
			return whIsDirty(tr.getAttribute('data-key'));
		});
	}

	function whRefreshDirty() {
		var jumlah = 0;
		document.querySelectorAll('.wh-row').forEach(function(tr) {
			var dirty = whIsDirty(tr.getAttribute('data-key'));
			tr.classList.toggle('wh-dirty', dirty);
			if (dirty) jumlah++;
		});
		if (!whSavingAll) {
			var btn = document.getElementById('btnSimpanSemua');
			btn.disabled = jumlah === 0;
			btn.innerHTML = '<i class="fas fa-save mr-1"></i> Simpan Semua Perubahan (' + jumlah + ')';
		}
	}

	// Nilai dari server (bukan isian yang dipulihkan browser) jadi acuan baris mana yang berubah
	document.querySelectorAll('.wh-row').forEach(function(tr) {
		var rowKey = tr.getAttribute('data-key');
		tampilkanStatus(rowKey);
		whSaved[rowKey] = {};
		WH_FIELDS.forEach(function(f) {
			var el = whField(f, rowKey);
			if (el.tagName === 'SELECT') {
				var opt = Array.prototype.filter.call(el.options, function(o) { return o.defaultSelected; })[0] || el.options[0];
				whSaved[rowKey][f] = opt.value;
			} else {
				whSaved[rowKey][f] = el.defaultValue;
			}
		});
	});
	['input', 'change'].forEach(function(ev) {
		document.getElementById('tableAuditWarehouse').addEventListener(ev, whRefreshDirty);
	});
	whRefreshDirty();

	window.addEventListener('beforeunload', function(e) {
		if (whSavingAll || whDirtyRows().length) {
			e.preventDefault();
			e.returnValue = '';
		}
	});

	function postWarehouseRow(row, rowKey) {
		var v = whValues(rowKey);
		var fd = new FormData();
		fd.append('year', '<?= $selected_year ?>');
		fd.append('id_barang', row.id_barang);
		fd.append('id_gudang', row.id_gudang);
		fd.append('nama_barang', row.nama_barang);
		fd.append('nama_gudang', row.nama_gudang);
		fd.append('qty_sistem', row.qty_sistem);
		fd.append('qty_kartu_stok', v.kartu);
		fd.append('qty_fisik', v.fisik);
		// Link foto hanya dikirim jika diubah, supaya foto yang baru diupload orang lain tidak tertimpa
		if (v.foto !== whSaved[rowKey].foto) {
			fd.append('link_foto_fisik', v.foto);
		}
		fd.append('status_audit', v.status);
		fd.append('catatan_audit', v.catatan);

		return fetch('<?= base_url('audit/save_warehouse_item') ?>', {
			method: 'POST',
			body: fd
		})
		.then(r => r.json())
		.then(res => {
			if (res.status === 'success') {
				whSaved[rowKey] = v;
				whRefreshDirty();
			}
			return res;
		});
	}

	function saveWarehouseRow(row, rowKey, btn) {
		var orig = btn.innerHTML;
		btn.disabled = true;
		btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

		postWarehouseRow(row, rowKey)
		.then(res => {
			btn.disabled = false;
			btn.innerHTML = orig;
			if (res.status === 'success') {
				if (typeof Swal !== 'undefined') {
					Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Tersimpan', showConfirmButton: false, timer: 1200 });
				}
			} else {
				alert(res.message || 'Gagal menyimpan');
			}
		})
		.catch(() => {
			btn.disabled = false;
			btn.innerHTML = orig;
			alert('Terjadi kesalahan jaringan.');
		});
	}

	async function saveAllWarehouseRows() {
		if (whSavingAll) return;
		var rows = whDirtyRows();
		if (!rows.length) return;

		var btn = document.getElementById('btnSimpanSemua');
		whSavingAll = true;
		btn.disabled = true;

		var berhasil = 0;
		var pesanGagal = '';
		// Satu per satu; berhenti di kegagalan pertama (mis. sesi habis). Sisanya tetap ditandai belum tersimpan.
		for (var i = 0; i < rows.length; i++) {
			btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan ' + (i + 1) + ' / ' + rows.length;
			var row = JSON.parse(rows[i].getAttribute('data-row'));
			try {
				var res = await postWarehouseRow(row, rows[i].getAttribute('data-key'));
				if (res.status !== 'success') {
					pesanGagal = row.nama_barang + ': ' + (res.message || 'Gagal menyimpan');
					break;
				}
				berhasil++;
			} catch (e) {
				pesanGagal = row.nama_barang + ': Terjadi kesalahan jaringan atau sesi login habis.';
				break;
			}
		}

		whSavingAll = false;
		whRefreshDirty();
		if (pesanGagal) {
			alert(berhasil + ' dari ' + rows.length + ' baris tersimpan. Berhenti di ' + pesanGagal + '\nBaris yang masih kuning belum tersimpan.');
		} else if (typeof Swal !== 'undefined') {
			Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: berhasil + ' baris tersimpan', showConfirmButton: false, timer: 2000 });
		}
	}

	function compressImageClient(file, maxDim, maxBytes) {
		return new Promise(function(resolve) {
			if (!file || !file.type || file.type.indexOf('image/') !== 0 || file.size <= maxBytes) {
				return resolve(file);
			}
			var img = new Image();
			var objectUrl = URL.createObjectURL(file);
			img.onload = function() {
				URL.revokeObjectURL(objectUrl);
				var w = img.naturalWidth || img.width;
				var h = img.naturalHeight || img.height;
				if (!w || !h) return resolve(file);

				var ratio = Math.min(1, maxDim / Math.max(w, h));
				var canvas = document.createElement('canvas');
				canvas.width = Math.max(1, Math.round(w * ratio));
				canvas.height = Math.max(1, Math.round(h * ratio));
				var ctx = canvas.getContext('2d');
				ctx.fillStyle = '#ffffff';
				ctx.fillRect(0, 0, canvas.width, canvas.height);
				ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

				var qualities = [0.75, 0.55, 0.4];
				var tryNext = function(idx) {
					canvas.toBlob(function(blob) {
						if (!blob) return resolve(file);
						if (blob.size <= maxBytes || idx >= qualities.length - 1) {
							return resolve(blob);
						}
						tryNext(idx + 1);
					}, 'image/jpeg', qualities[idx]);
				};
				tryNext(0);
			};
			img.onerror = function() {
				URL.revokeObjectURL(objectUrl);
				resolve(file);
			};
			img.src = objectUrl;
		});
	}

	function uploadWarehousePhoto(row, rowKey, inputEl) {
		if (!inputEl.files || !inputEl.files[0]) return;
		var origFile = inputEl.files[0];
		var btn = document.getElementById('btn-upload-' + rowKey);
		var origHtml = btn ? btn.innerHTML : '';
		if (btn) {
			btn.disabled = true;
			btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
		}

		compressImageClient(origFile, 1280, 200 * 1024).then(function(uploadBlob) {
			var fd = new FormData();
			fd.append('year', '<?= $selected_year ?>');
			fd.append('id_barang', row.id_barang);
			fd.append('id_gudang', row.id_gudang);
			fd.append('nama_barang', row.nama_barang);
			fd.append('nama_gudang', row.nama_gudang);
			fd.append('qty_sistem', row.qty_sistem);
			var uploadName = (uploadBlob === origFile && origFile.name) ? origFile.name : 'photo.jpg';
			fd.append('foto', uploadBlob, uploadName);

			return fetch('<?= base_url('audit/upload_warehouse_photo') ?>', {
				method: 'POST',
				body: fd
			});
		})
		.then(r => r.json())
		.then(res => {
			if (res.status === 'success' && res.url) {
				document.getElementById('foto-' + rowKey).value = res.url;
				whSaved[rowKey].foto = res.url; // sudah tersimpan oleh proses upload
				whRefreshDirty();
				if (typeof Swal !== 'undefined') {
					Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Foto berhasil diupload', showConfirmButton: false, timer: 1300 });
				}
			} else {
				alert(res.message || 'Gagal upload foto');
			}
		})
		.catch(() => alert('Terjadi kesalahan saat mengupload foto.'))
		.finally(() => {
			if (btn) {
				btn.disabled = false;
				btn.innerHTML = origHtml;
			}
			inputEl.value = '';
		});
	}

	function saveWarehouseFolder(btn) {
		var orig = btn.innerHTML;
		btn.disabled = true;
		btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

		var fd = new FormData();
		fd.append('year', '<?= $selected_year ?>');
		fd.append('gudang', '<?= $selected_gudang ?>');
		fd.append('link_folder', document.getElementById('whFolderLinkInput').value);

		fetch('<?= base_url('audit/save_warehouse_folder') ?>', {
			method: 'POST',
			body: fd
		})
		.then(r => r.json())
		.then(res => {
			btn.disabled = false;
			btn.innerHTML = orig;
			if (res.status === 'success') {
				if (typeof Swal !== 'undefined') {
					Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Link Folder Tersimpan', showConfirmButton: false, timer: 1300 });
				}
			} else {
				alert(res.message || 'Gagal menyimpan link folder');
			}
		})
		.catch(() => {
			btn.disabled = false;
			btn.innerHTML = orig;
			alert('Terjadi kesalahan jaringan.');
		});
	}
</script>
