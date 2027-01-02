<header class="page-header">
	<h2><i class="fas fa-file-contract text-danger"></i>&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
		<ol class="breadcrumbs">
			<li><span>Kepegawaian</span></li>
			<li><span>Audit</span></li>
			<li><span>Lembar CAPA</span></li>
		</ol>
	</div>
</header>

<style>
	.stat-card-capa {
		border-radius: 12px;
		box-shadow: 0 2px 6px rgba(0,0,0,0.05);
		border: 1px solid #e2e8f0;
		background: #fff;
		padding: 16px 20px;
		display: flex;
		align-items: center;
		justify-content: space-between;
		margin-bottom: 20px;
	}
	.table-capa th {
		background: #1e293b;
		color: #fff;
		font-size: 12px;
		vertical-align: middle !important;
		text-align: center;
	}
	.table-capa td {
		font-size: 12.5px;
		vertical-align: middle !important;
	}
	.badge-capa-open {
		background-color: #fee2e2;
		color: #991b1b;
		border: 1px solid #ef4444;
		padding: 4px 10px;
		border-radius: 20px;
		font-size: 11px;
		font-weight: 700;
	}
	.badge-capa-closed {
		background-color: #dcfce7;
		color: #166534;
		border: 1px solid #22c55e;
		padding: 4px 10px;
		border-radius: 20px;
		font-size: 11px;
		font-weight: 700;
	}
</style>

<div class="container-fluid">
	<!-- Summary Card Counter -->
	<div class="row">
		<div class="col-md-4">
			<div class="stat-card-capa border-left-primary" style="border-left: 4px solid #3b82f6 !important;">
				<div>
					<div class="text-muted small text-uppercase font-weight-bold">Total Rekaman CAPA</div>
					<div class="h3 font-weight-bold text-dark mb-0 mt-1"><?= $total_items ?></div>
					<div class="small text-muted">Periode Audit <?= $current_year ?></div>
				</div>
				<div class="text-primary" style="font-size: 2.2rem; opacity: 0.85;">
					<i class="fas fa-file-invoice"></i>
				</div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="stat-card-capa border-left-danger" style="border-left: 4px solid #ef4444 !important;">
				<div>
					<div class="text-muted small text-uppercase font-weight-bold">Status OPEN (Perlu Ditindak)</div>
					<div class="h3 font-weight-bold text-danger mb-0 mt-1"><?= $open_count ?></div>
					<div class="small text-muted">Belum ditutup / proses tindakan</div>
				</div>
				<div class="text-danger" style="font-size: 2.2rem; opacity: 0.85;">
					<i class="fas fa-exclamation-circle"></i>
				</div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="stat-card-capa border-left-success" style="border-left: 4px solid #22c55e !important;">
				<div>
					<div class="text-muted small text-uppercase font-weight-bold">Status CLOSED (Selesai Efektif)</div>
					<div class="h3 font-weight-bold text-success mb-0 mt-1"><?= $closed_count ?></div>
					<div class="small text-muted">Diverifikasi & disahkan auditor</div>
				</div>
				<div class="text-success" style="font-size: 2.2rem; opacity: 0.85;">
					<i class="fas fa-check-circle"></i>
				</div>
			</div>
		</div>
	</div>

	<!-- Filter Bar -->
	<div class="card border-0 shadow-sm mb-4" style="border-radius: 10px;">
		<div class="card-body py-3">
			<form method="GET" action="<?= base_url('audit/capa') ?>" class="row align-items-center">
				<div class="col-md-3 mb-2 mb-md-0">
					<label class="small font-weight-bold text-muted mb-1">Tahun Audit</label>
					<select name="tahun" class="form-control form-control-sm" onchange="this.form.submit()">
						<?php for ($y = 2026; $y >= 2024; $y--): ?>
							<option value="<?= $y ?>" <?= ($current_year == $y) ? 'selected' : '' ?>><?= $y ?></option>
						<?php endfor; ?>
					</select>
				</div>
				<div class="col-md-3 mb-2 mb-md-0">
					<label class="small font-weight-bold text-muted mb-1">Status CAPA</label>
					<select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
						<option value="all" <?= ($selected_status === 'all') ? 'selected' : '' ?>>Semua Status</option>
						<option value="OPEN" <?= ($selected_status === 'OPEN') ? 'selected' : '' ?>>OPEN (Belum Tuntas)</option>
						<option value="CLOSED" <?= ($selected_status === 'CLOSED') ? 'selected' : '' ?>>CLOSED (Selesai Diverifikasi)</option>
					</select>
				</div>
				<div class="col-md-4 mb-2 mb-md-0">
					<label class="small font-weight-bold text-muted mb-1">Cari Karyawan / No. CAPA / Akar Masalah</label>
					<input type="text" name="q" class="form-control form-control-sm" placeholder="Ketik kata kunci pencarian..." value="<?= htmlspecialchars($search_query ?? '') ?>">
				</div>
				<div class="col-md-2 d-flex align-items-end pt-3">
					<button type="submit" class="btn btn-sm btn-primary btn-block font-weight-bold">
						<i class="fas fa-filter mr-1"></i> Filter
					</button>
				</div>
			</form>
		</div>
	</div>

	<?php
		$rekapPerKaryawan = [];
		if (!empty($capa_list)) {
			foreach ($capa_list as $cItem) {
				$uid = (int)($cItem['pengguna_id'] ?? 0);
				if (!isset($rekapPerKaryawan[$uid])) {
					$rekapPerKaryawan[$uid] = [
						'nama'    => $cItem['nama_karyawan'] ?? 'Karyawan #' . $uid,
						'jabatan' => $cItem['jabatan_karyawan'] ?? '-',
						'divisi'  => $cItem['nama_divisi'] ?? '-',
						'total'   => 0,
						'open'    => 0,
						'closed'  => 0,
					];
				}
				$rekapPerKaryawan[$uid]['total']++;
				if (($cItem['status_capa'] ?? 'OPEN') === 'CLOSED') {
					$rekapPerKaryawan[$uid]['closed']++;
				} else {
					$rekapPerKaryawan[$uid]['open']++;
				}
			}
			uasort($rekapPerKaryawan, function($a, $b) {
				return strcmp($a['nama'], $b['nama']);
			});
		}
	?>
	<?php if (!empty($rekapPerKaryawan)): ?>
	<!-- Rekap CAPA per Karyawan -->
	<div class="card border-0 shadow-sm mb-3" style="border-radius: 10px; overflow: hidden;">
		<div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center" style="cursor: pointer;" data-toggle="collapse" data-target="#collapseRekapCapaKaryawan">
			<h6 class="font-weight-bold text-dark mb-0">
				<i class="fas fa-users text-primary mr-1"></i> Rekap Lembar CAPA per Karyawan (<?= count($rekapPerKaryawan) ?> Karyawan)
			</h6>
			<span class="badge badge-light border text-muted small"><i class="fas fa-chevron-down mr-1"></i> Tampilkan / Sembunyikan</span>
		</div>
		<div id="collapseRekapCapaKaryawan" class="collapse show">
			<div class="card-body p-0">
				<div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
					<table class="table table-sm table-hover table-striped mb-0">
						<thead class="thead-light">
							<tr>
								<th style="width: 45px;" class="text-center">No</th>
								<th>Nama Karyawan</th>
								<th>Divisi / Jabatan</th>
								<th class="text-center" style="width: 90px;">Total CAPA</th>
								<th class="text-center" style="width: 90px;">OPEN</th>
								<th class="text-center" style="width: 90px;">CLOSED</th>
								<th class="text-center" style="width: 110px;">Tuntas (%)</th>
								<th class="text-center" style="width: 100px;">Aksi</th>
							</tr>
						</thead>
						<tbody>
							<?php $rkNo = 1; foreach ($rekapPerKaryawan as $rkUid => $rk): ?>
								<?php $pct = $rk['total'] > 0 ? round(($rk['closed'] / $rk['total']) * 100) : 0; ?>
								<tr>
									<td class="text-center"><?= $rkNo++ ?></td>
									<td class="font-weight-bold text-dark"><?= htmlspecialchars($rk['nama']) ?></td>
									<td class="small text-muted"><?= htmlspecialchars($rk['divisi']) ?> — <?= htmlspecialchars($rk['jabatan']) ?></td>
									<td class="text-center font-weight-bold"><?= $rk['total'] ?></td>
									<td class="text-center"><span class="badge badge-danger px-2"><?= $rk['open'] ?></span></td>
									<td class="text-center"><span class="badge badge-success px-2"><?= $rk['closed'] ?></span></td>
									<td class="text-center">
										<span class="badge <?= $pct >= 100 ? 'badge-success' : ($pct >= 50 ? 'badge-warning' : 'badge-danger') ?> px-2"><?= $pct ?>%</span>
									</td>
									<td class="text-center" style="white-space: nowrap;">
										<a href="<?= base_url('audit/capa?tahun=' . $current_year . '&q=' . urlencode($rk['nama'])) ?>" class="btn btn-xs btn-outline-primary font-weight-bold">
											<i class="fas fa-filter"></i> Lihat
										</a>
										<a href="<?= base_url('audit/cetak_capa_karyawan/' . $rkUid . '?tahun=' . $current_year) ?>" target="_blank" class="btn btn-xs btn-primary font-weight-bold ml-1">
											<i class="fas fa-print"></i> Cetak A4
										</a>
										<?php if ($is_auditor_or_head): ?>
										<button type="button" class="btn btn-xs btn-warning font-weight-bold ml-1" data-pegawai-id="<?= (int)$rkUid ?>" data-nama="<?= htmlspecialchars($rk['nama']) ?>" onclick="kirimNotifCapa(this)" title="Kirim notifikasi ke akun Office karyawan untuk mengisi CAPA atau menandatangani hasil audit">
											<i class="fas fa-bell"></i> Ingatkan
										</button>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
	<?php endif; ?>

	<!-- Tabel Rekap CAPA ISO -->
	<div class="card border-0 shadow-sm" style="border-radius: 10px; overflow: hidden;">
		<div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
			<h6 class="font-weight-bold text-dark mb-0">
				<i class="fas fa-list-alt text-danger mr-1"></i> Daftar Lembar Tindakan Perbaikan & Pencegahan (ISO 9001:2015 Klausul 10.2)
			</h6>
			<a href="<?= base_url('audit/validasi_temuan?tahun=' . $current_year) ?>" class="btn btn-sm btn-outline-warning font-weight-bold">
				<i class="fas fa-shield-alt mr-1"></i> Buka Validasi Temuan Saya
			</a>
		</div>
		<div class="card-body p-0">
			<div class="table-responsive">
				<table class="table table-hover table-striped table-capa mb-0">
					<thead>
						<tr>
							<th style="width: 45px;">No</th>
							<th style="width: 140px;">No. CAPA</th>
							<th style="width: 170px;">Auditee (Karyawan)</th>
							<th>Uraian Temuan &amp; Jobdesk</th>
							<th>Akar Masalah (5-Why)</th>
							<th>Rencana Korektif &amp; Preventif</th>
							<th style="width: 95px;">Status</th>
							<th style="width: 110px;">Aksi</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($capa_list)): ?>
							<tr>
								<td colspan="8" class="text-center py-5 text-muted">
									<i class="fas fa-clipboard-check fa-3x text-light mb-2 d-block"></i>
									Belum ada data rekaman temuan audit / lembar CAPA yang terbit untuk kriteria ini.
								</td>
							</tr>
						<?php else: ?>
							<?php $no = 1; foreach ($capa_list as $row): ?>
								<tr>
									<td class="text-center font-weight-bold"><?= $no++ ?></td>
									<td>
										<div class="font-weight-bold text-dark"><?= htmlspecialchars($row['nomor_capa']) ?></div>
										<span class="badge badge-light border text-muted" style="font-size: 10px;">
											<?= htmlspecialchars($row['kategori_temuan'] ?? 'Minor NCR') ?>
										</span>
									</td>
									<td>
										<div class="font-weight-bold text-dark"><?= htmlspecialchars($row['nama_karyawan'] ?? '-') ?></div>
										<div class="small text-muted"><?= htmlspecialchars($row['jabatan_karyawan'] ?? '-') ?></div>
										<span class="badge badge-primary px-2 py-0" style="font-size: 9.5px;"><?= htmlspecialchars($row['nama_divisi'] ?? '-') ?></span>
									</td>
									<td>
										<div class="font-weight-bold text-dark" style="max-width: 260px;"><?= htmlspecialchars($row['jobdesk']) ?></div>
										<div class="small text-danger mt-1">
											<strong>Temuan:</strong> <?= htmlspecialchars($row['catatan_audit'] ?: 'Perlu bukti tambahan / kelengkapan dokumen.') ?>
										</div>
									</td>
									<td>
										<?php if (!empty($row['akar_masalah'])): ?>
											<div class="small text-dark" style="max-width: 240px; white-space: pre-wrap;"><?= htmlspecialchars($row['akar_masalah']) ?></div>
										<?php else: ?>
											<span class="small text-muted font-italic">- Belum dianalisis auditee -</span>
										<?php endif; ?>
									</td>
									<td>
										<?php if (!empty($row['tindakan_koreksi']) || !empty($row['catatan_auditee'])): ?>
											<div class="small text-dark" style="max-width: 240px;">
												<strong>Koreksi:</strong> <?= htmlspecialchars($row['tindakan_koreksi'] ?: $row['catatan_auditee']) ?>
											</div>
										<?php endif; ?>
										<?php if (!empty($row['tindakan_preventif'])): ?>
											<div class="small text-info mt-1" style="max-width: 240px;">
												<strong>Preventif:</strong> <?= htmlspecialchars($row['tindakan_preventif']) ?>
											</div>
										<?php endif; ?>
										<?php if (empty($row['tindakan_koreksi']) && empty($row['catatan_auditee']) && empty($row['tindakan_preventif'])): ?>
											<span class="small text-muted font-italic">- Menunggu rencana auditee -</span>
										<?php endif; ?>
									</td>
									<td class="text-center">
										<?php if (($row['status_capa'] ?? 'OPEN') === 'CLOSED'): ?>
											<span class="badge-capa-closed"><i class="fas fa-check-circle mr-1"></i>CLOSED</span>
										<?php else: ?>
											<span class="badge-capa-open"><i class="fas fa-clock mr-1"></i>OPEN</span>
										<?php endif; ?>
									</td>
									<td class="text-center">
										<a href="<?= base_url('audit/cetak_capa/' . $row['id'] . '?tahun=' . $current_year) ?>" target="_blank" class="btn btn-xs btn-outline-danger font-weight-bold mb-1 btn-block" title="Cetak Lembar CAPA Resmi ISO">
											<i class="fas fa-print mr-1"></i> Cetak A4
										</a>
										<?php if ($is_auditor_or_head && $posisi_terkunci !== '' && strcasecmp(trim($row['posisi']), trim($posisi_terkunci)) === 0): ?>
											<div class="small text-muted"><i class="fas fa-lock mr-1"></i> Diverifikasi Dirangga Madali</div>
										<?php elseif ($is_auditor_or_head): ?>
											<button type="button" class="btn btn-xs btn-outline-primary font-weight-bold btn-block" onclick='openModalReviewCapa(<?= json_encode($row) ?>)'>
												<i class="fas fa-edit mr-1"></i> Verifikasi
											</button>
										<?php endif; ?>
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

<!-- Modal Verifikasi & Penutupan CAPA oleh Auditor -->
<div class="modal fade" id="modalReviewCapa" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content" style="border-radius: 12px; overflow: hidden;">
			<div class="modal-header bg-dark text-white">
				<h5 class="modal-title font-weight-bold">
					<i class="fas fa-stamp text-danger mr-1"></i> Verifikasi Penutupan CAPA (ISO 9001:2015 Klausul 10.2)
				</h5>
				<button type="button" class="close text-white" data-dismiss="modal">&times;</button>
			</div>
			<form id="formReviewCapa" onsubmit="submitReviewCapa(event)">
				<input type="hidden" name="item_id" id="revItemId">
				<input type="hidden" name="year" id="revYear" value="<?= $current_year ?>">

				<div class="modal-body p-4 bg-light">
					<div class="card p-3 mb-3 border bg-white">
						<div class="d-flex justify-content-between">
							<span class="badge badge-danger font-weight-bold px-2 py-1" id="revNomorCapa">CAPA No.</span>
							<span class="text-muted small" id="revNamaKaryawan">Nama Karyawan</span>
						</div>
						<div class="font-weight-bold text-dark mt-2" id="revJobdesk">Jobdesk</div>
						<div class="small text-danger mt-1" id="revCatatanTemuan">Temuan</div>
					</div>

					<div class="row">
						<div class="col-md-6 form-group">
							<label class="small font-weight-bold text-dark">Kategori Temuan</label>
							<select name="kategori_temuan" id="revKategoriTemuan" class="form-control form-control-sm">
								<option value="Minor NCR">Minor NCR (Administratif / Parsial)</option>
								<option value="Major NCR">Major NCR (Fatal / Berulang / Sistemik)</option>
								<option value="OFI">OFI (Opportunity for Improvement)</option>
							</select>
						</div>
						<div class="col-md-6 form-group">
							<label class="small font-weight-bold text-dark">Standar Klausul ISO</label>
							<input type="text" name="standar_klausul" id="revStandarKlausul" class="form-control form-control-sm" value="ISO 9001:2015 Klausul 10.2">
						</div>
					</div>

					<div class="form-group">
						<label class="small font-weight-bold text-dark">Keputusan Re-Verifikasi Auditor</label>
						<select name="status_reverifikasi" id="revStatusReverifikasi" class="form-control form-control-sm font-weight-bold">
							<option value="Diterima Auditor" class="text-success">DITERIMA (Perbaikan Efektif & Selesai -> Tutup Temuan / CLOSED)</option>
							<option value="Ditolak Auditor" class="text-danger">DITOLAK (Belum Sesuai Standar -> Buka Ulang / RE-OPEN)</option>
						</select>
					</div>

					<div class="form-group">
						<label class="small font-weight-bold text-dark">Catatan Tinjauan Efektivitas Tindakan Perbaikan</label>
						<textarea name="catatan_reverifikasi" id="revCatatanReverifikasi" class="form-control form-control-sm" rows="3" placeholder="Tuliskan catatan verifikasi efektivitas bukti yang dilampirkan auditee..."></textarea>
					</div>
				</div>
				<div class="modal-footer bg-white">
					<button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
					<button type="submit" class="btn btn-danger btn-sm font-weight-bold px-4" id="btnSaveCapaReview">
						<i class="fas fa-save mr-1"></i> Simpan Verifikasi & Status CAPA
					</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script>
function kirimNotifCapa(btn) {
	if (!confirm('Kirim notifikasi lembar CAPA ke akun Office ' + btn.dataset.nama + '?')) return;

	const fd = new FormData();
	fd.append('pegawai_id', btn.dataset.pegawaiId);
	fd.append('year', '<?= (int)$current_year ?>');
	btn.disabled = true;

	fetch('<?= base_url('audit/kirim_notif_capa') ?>', { method: 'POST', body: fd })
		.then(r => r.json())
		.then(res => {
			if (typeof Swal !== 'undefined') {
				Swal.fire({ icon: res.success ? 'success' : 'info', title: res.success ? 'Terkirim!' : 'Belum Terkirim', text: res.message });
			} else {
				alert(res.message);
			}
		})
		.catch(() => alert('Terjadi kesalahan koneksi.'))
		.finally(() => { btn.disabled = false; });
}

function openModalReviewCapa(row) {
	document.getElementById('revItemId').value = row.item_id;
	document.getElementById('revNomorCapa').textContent = row.nomor_capa;
	document.getElementById('revNamaKaryawan').textContent = (row.nama_karyawan || '-') + ' (' + (row.jabatan_karyawan || '-') + ')';
	document.getElementById('revJobdesk').textContent = row.jobdesk || '-';
	document.getElementById('revCatatanTemuan').textContent = 'Fakta Temuan: ' + (row.catatan_audit || 'Perlu kelengkapan bukti');
	document.getElementById('revKategoriTemuan').value = row.kategori_temuan || 'Minor NCR';
	document.getElementById('revStandarKlausul').value = row.standar_klausul || 'ISO 9001:2015 Klausul 10.2';
	document.getElementById('revCatatanReverifikasi').value = row.catatan_reverifikasi || '';
	document.getElementById('revStatusReverifikasi').value = (row.status_capa === 'CLOSED') ? 'Diterima Auditor' : 'Ditolak Auditor';
	$('#modalReviewCapa').modal('show');
}

function submitReviewCapa(e) {
	e.preventDefault();
	const btn = document.getElementById('btnSaveCapaReview');
	btn.disabled = true;
	btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';

	const form = document.getElementById('formReviewCapa');
	const fd = new FormData(form);

	fetch('<?= base_url('audit/save_capa_item') ?>', { method: 'POST', body: fd })
		.then(r => r.json())
		.then(res => {
			if (res.success) {
				if (typeof Swal !== 'undefined') {
					Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message, timer: 1800, showConfirmButton: false });
				} else {
					alert(res.message);
				}
				setTimeout(() => location.reload(), 1900);
			} else {
				alert(res.message || 'Gagal menyimpan.');
				btn.disabled = false;
				btn.innerHTML = '<i class="fas fa-save mr-1"></i> Simpan Verifikasi & Status CAPA';
			}
		})
		.catch(() => {
			alert('Terjadi kesalahan koneksi.');
			btn.disabled = false;
			btn.innerHTML = '<i class="fas fa-save mr-1"></i> Simpan Verifikasi & Status CAPA';
		});
}
</script>