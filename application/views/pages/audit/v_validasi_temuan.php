<header class="page-header">
	<h2><i class="fas fa-shield-alt text-warning"></i>&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
		<ol class="breadcrumbs">
			<li><span>Kepegawaian</span></li>
			<li><span>Audit</span></li>
			<li><span>Validasi Temuan</span></li>
		</ol>
	</div>
</header>

<style>
	.card-temuan { border-radius: 10px; border: 1px solid #e2e8f0; margin-bottom: 18px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,0.06); }
	.card-temuan .temuan-header { padding: 12px 16px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
	.card-temuan .temuan-body { padding: 16px; background: #fff; }
	.badge-temuan    { background: #fee2e2; color: #991b1b; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
	.badge-perlu     { background: #fef3c7; color: #92400e; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
	.badge-menunggu  { background: #e0f2fe; color: #0369a1; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
	.badge-diterima  { background: #dcfce7; color: #166534; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
	.badge-ditolak   { background: #fee2e2; color: #991b1b; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
	.badge-belum     { background: #f1f5f9; color: #64748b; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
	.info-box { background: #f8fafc; border-radius: 8px; padding: 10px 14px; font-size: 12px; color: #475569; margin-bottom: 10px; border-left: 3px solid #94a3b8; }
	.info-box.green { border-left-color: #22c55e; background: #f0fdf4; }
	.info-box.red   { border-left-color: #ef4444; background: #fef2f2; }
	.info-box.amber { border-left-color: #f59e0b; background: #fffbeb; }
	.link-row:only-child .btn-hapus-link { display: none; }
	.validasi-form input, .validasi-form textarea { font-size: 13px; }
	@media print { body { display: none; } }
</style>

<div class="container-fluid">
	<div class="row">
		<div class="col-12">

			<!-- Info Banner -->
			<div class="alert alert-warning border-0 shadow-sm" style="border-radius:10px; border-left: 4px solid #f59e0b !important;">
				<strong><i class="fas fa-exclamation-triangle mr-1"></i> Perhatian!</strong>
				Halaman ini menampilkan item audit kinerja yang memerlukan tindak lanjut dari Anda. Lampirkan link dokumen bukti (Google Drive, dll.) sebagai respons atas temuan auditor.
			</div>

			<!-- Pilihan Tahun Audit -->
			<form method="GET" action="<?= base_url('audit/validasi_temuan') ?>" class="form-inline mb-3">
				<label for="filterTahun" class="font-weight-bold small text-muted mr-2"><i class="far fa-calendar-alt mr-1"></i> Tahun Audit</label>
				<select name="tahun" id="filterTahun" class="form-control form-control-sm font-weight-bold" onchange="this.form.submit()">
					<?php for ($y = 2026; $y <= 2030; $y++): ?>
						<option value="<?= $y ?>" <?= ($current_year == $y) ? 'selected' : '' ?>><?= $y ?></option>
					<?php endfor; ?>
				</select>
			</form>

			<!-- Header Info Pegawai -->
			<?php if (!empty($pegawai)): ?>
			<div class="card border-0 shadow-sm mb-4" style="border-radius:10px; border-left:4px solid #3b82f6 !important;">
				<div class="card-body py-3">
					<div class="d-flex align-items-center gap-3">
						<div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width:48px;height:48px;font-size:20px;flex-shrink:0;">
							<i class="fas fa-user"></i>
						</div>
						<div>
							<div class="font-weight-bold text-dark" style="font-size:16px;"><?= htmlspecialchars($pegawai['nama']) ?></div>
							<div class="small text-muted"><?= htmlspecialchars($pegawai['jabatan']) ?> &nbsp;|&nbsp; Tahun Audit: <strong><?= $current_year ?></strong></div>
						</div>
						<div class="ml-auto">
							<?php if ($total > 0): ?>
								<span class="badge badge-danger px-3 py-2" style="font-size:13px;"><?= $total ?> Item Perlu Ditindaklanjuti</span>
							<?php else: ?>
								<span class="badge badge-success px-3 py-2" style="font-size:13px;"><i class="fas fa-check-circle mr-1"></i> Tidak Ada Temuan</span>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
			<?php endif; ?>

			<!-- Daftar Temuan -->
			<?php if (empty($items)): ?>
			<div class="card border-0 shadow-sm text-center py-5" style="border-radius:10px;">
				<i class="fas fa-check-circle fa-3x text-success mb-3"></i>
				<h5 class="text-success font-weight-bold">Tidak Ada Temuan!</h5>
				<p class="text-muted">Semua item audit kinerja Anda tahun <?= $current_year ?> sudah sesuai atau belum diaudit.</p>
			</div>
			<?php else: ?>

			<?php foreach ($items as $i => $row): ?>
			<?php
				$statusAudit    = $row['status_audit'];
				$statusValidasi = $row['status_validasi'];
				$buktiLinks     = Md_audit_system::pecahLinkValidasi($row['link_validasi']);
				$badgeAudit     = ($statusAudit === 'Temuan / Tidak Sesuai') ? '<span class="badge-temuan"><i class="fas fa-times-circle mr-1"></i>Temuan / Tidak Sesuai</span>' : '<span class="badge-perlu"><i class="fas fa-exclamation-circle mr-1"></i>Perlu Bukti Tambahan</span>';
				$badgeValidasi  = '';
				if ($statusValidasi === 'Menunggu Verifikasi')   $badgeValidasi = '<span class="badge-menunggu"><i class="fas fa-clock mr-1"></i>Menunggu Verifikasi Auditor</span>';
				elseif ($statusValidasi === 'Diterima Auditor')  $badgeValidasi = '<span class="badge-diterima"><i class="fas fa-check-circle mr-1"></i>Diterima Auditor</span>';
				elseif ($statusValidasi === 'Ditolak Auditor')   $badgeValidasi = '<span class="badge-ditolak"><i class="fas fa-times-circle mr-1"></i>Ditolak — Perlu Revisi</span>';
				else                                             $badgeValidasi = '<span class="badge-belum"><i class="fas fa-minus-circle mr-1"></i>Belum Direspons</span>';
			?>
			<div class="card-temuan" id="card-temuan-<?= $i ?>">
				<div class="temuan-header" style="background: <?= ($statusAudit === 'Temuan / Tidak Sesuai') ? '#fef2f2' : '#fffbeb' ?>;">
					<span class="font-weight-bold text-dark" style="font-size:13px;">
						<i class="fas fa-tasks mr-1 text-secondary"></i> #<?= $i+1 ?> — <?= htmlspecialchars($row['divisi']) ?> / <?= htmlspecialchars($row['posisi']) ?>
					</span>
					<?= $badgeAudit ?>
					<?= $badgeValidasi ?>
				</div>
				<div class="temuan-body">
					<div class="row">
						<div class="col-md-6">
							<!-- Detail Jobdesk & Temuan -->
							<div class="info-box mb-2">
								<div class="font-weight-bold text-dark mb-1"><i class="fas fa-briefcase mr-1 text-primary"></i> Jobdesk / Pekerjaan</div>
								<div><?= htmlspecialchars($row['jobdesk']) ?></div>
								<?php if (!empty($row['detail_proyek'])): ?>
								<div class="text-muted mt-1" style="font-size:11px;"><?= htmlspecialchars($row['detail_proyek']) ?></div>
								<?php endif; ?>
							</div>
							<?php if (!empty($row['sasaran_mutu'])): ?>
							<div class="info-box green mb-2">
								<div class="font-weight-bold text-success mb-1"><i class="fas fa-bullseye mr-1"></i> Sasaran Mutu 2026</div>
								<div><?= htmlspecialchars($row['sasaran_mutu']) ?></div>
								<?php if (!empty($row['indikator_keberhasilan'])): ?>
								<div class="text-muted mt-1" style="font-size:11px;"><?= htmlspecialchars($row['indikator_keberhasilan']) ?></div>
								<?php endif; ?>
							</div>
							<?php endif; ?>
							<?php if (!empty($row['catatan_audit'])): ?>
							<div class="info-box red mb-2">
								<div class="font-weight-bold text-danger mb-1"><i class="fas fa-comment-alt mr-1"></i> Catatan Auditor</div>
								<div><?= nl2br(htmlspecialchars($row['catatan_audit'])) ?></div>
								<?php if (!empty($row['audited_by_name'])): ?>
								<div class="text-muted mt-1" style="font-size:10px;">Oleh: <?= htmlspecialchars($row['audited_by_name']) ?></div>
								<?php endif; ?>
							</div>
							<?php endif; ?>
							<?php if (!empty($row['catatan_reverifikasi'])): ?>
							<div class="info-box amber mb-2">
								<div class="font-weight-bold mb-1" style="color:#92400e;"><i class="fas fa-sync-alt mr-1"></i> Catatan Re-Verifikasi Auditor</div>
								<div><?= nl2br(htmlspecialchars($row['catatan_reverifikasi'])) ?></div>
								<div class="text-muted mt-1" style="font-size:10px;">Oleh: <?= htmlspecialchars($row['reverified_by_name']) ?> — <?= $row['reverified_at'] ?></div>
							</div>
							<?php endif; ?>
						</div>
						<div class="col-md-6">
							<!-- Form Validasi Auditee -->
							<?php if ($statusValidasi !== 'Diterima Auditor'): ?>
							<div class="validasi-form">
								<div class="font-weight-bold text-dark mb-2" style="font-size:13px;">
									<i class="fas fa-shield-alt text-warning mr-1"></i>
									<?= ($statusValidasi === 'Ditolak Auditor') ? 'Revisi & Kirim Ulang Validasi' : 'Input Validasi / Bukti Perbaikan' ?>
								</div>
								<form onsubmit="submitValidasi(event, '<?= htmlspecialchars($row['id']) ?>', <?= $current_year ?>)">
									<div class="card p-3 mb-3 border bg-light">
										<div class="small font-weight-bold text-danger text-uppercase mb-2">
											<i class="fas fa-file-contract mr-1"></i> Rencana CAPA ISO 9001:2015 (Korektif & Preventif)
										</div>
										<div class="form-group mb-2">
											<label class="small font-weight-bold text-dark">Analisis Akar Masalah (Root Cause / 5-Why)</label>
											<textarea class="form-control form-control-sm" id="akar_masalah_<?= $i ?>" rows="2"
												placeholder="Mengapa ketidaksesuaian ini bisa terjadi? (Contoh: Belum ada SOP tertulis / File belum diunggah karena...)"><?= htmlspecialchars($row['akar_masalah'] ?? '') ?></textarea>
										</div>
										<div class="form-group mb-2">
											<label class="small font-weight-bold text-dark">Tindakan Perbaikan Langsung (Koreksi) <span class="text-danger">*</span></label>
											<textarea class="form-control form-control-sm" id="tindakan_koreksi_<?= $i ?>" rows="2"
												placeholder="Langkah nyata yang dilakukan sekarang untuk memperbaiki temuan..."><?= htmlspecialchars($row['tindakan_koreksi'] ?: $row['catatan_auditee']) ?></textarea>
										</div>
										<div class="form-group mb-2">
											<label class="small font-weight-bold text-dark">Tindakan Pencegahan (Preventive Action)</label>
											<textarea class="form-control form-control-sm" id="tindakan_preventif_<?= $i ?>" rows="2"
												placeholder="Langkah sistemik agar kesalahan serupa tidak berulang di kemudian hari..."><?= htmlspecialchars($row['tindakan_preventif'] ?? '') ?></textarea>
										</div>
										<div class="row">
											<div class="col-md-6 form-group mb-1">
												<label class="small font-weight-bold text-dark">Target Selesai Perbaikan</label>
												<input type="date" class="form-control form-control-sm" id="target_selesai_<?= $i ?>" value="<?= htmlspecialchars($row['target_selesai'] ?? '') ?>">
											</div>
											<div class="col-md-6 form-group mb-1">
												<label class="small font-weight-bold text-dark">PIC Penanggung Jawab</label>
												<input type="text" class="form-control form-control-sm" id="pic_penanggung_jawab_<?= $i ?>" value="<?= htmlspecialchars($row['pic_penanggung_jawab'] ?: ($pegawai['nama'] ?? '')) ?>">
											</div>
										</div>
									</div>

									<div class="form-group mb-2">
										<label class="small font-weight-bold text-dark">Link Dokumen Bukti Perbaikan <span class="text-danger">*</span></label>
										<div id="link_list_<?= $i ?>">
											<?php foreach ($buktiLinks ?: [''] as $link): ?>
											<div class="input-group input-group-sm mb-1 link-row">
												<input type="url" class="form-control form-control-sm link-validasi"
													placeholder="https://drive.google.com/..."
													value="<?= htmlspecialchars($link) ?>" data-tersimpan="<?= $link !== '' ? '1' : '' ?>" required>
												<div class="input-group-append">
													<button type="button" class="btn btn-outline-danger btn-hapus-link" title="Hapus link ini" onclick="hapusLink(this)"><i class="fas fa-times"></i></button>
												</div>
											</div>
											<?php endforeach; ?>
										</div>
										<button type="button" class="btn btn-outline-primary btn-xs font-weight-bold mb-1" onclick="tambahLink(<?= $i ?>)">
											<i class="fas fa-plus mr-1"></i> Tambah Link
										</button>
										<small class="text-muted d-block">Google Drive, Google Docs, SharePoint, atau link bukti hasil perbaikan. Isi satu link per kolom.</small>
									</div>
									<input type="hidden" id="catatan_auditee_<?= $i ?>" value="<?= htmlspecialchars($row['catatan_auditee']) ?>">
									<input type="hidden" id="item_idx_<?= $i ?>" value="<?= $i ?>">
									<button type="submit" class="btn btn-warning btn-sm font-weight-bold px-4" id="btn-submit-<?= $i ?>">
										<i class="fas fa-paper-plane mr-1"></i>
										<?= (!empty($row['link_validasi'])) ? 'Update & Kirim Ulang' : 'Kirim Validasi' ?>
									</button>
									<?php if (!empty($row['submitted_at'])): ?>
									<div class="small text-muted mt-2"><i class="fas fa-clock mr-1"></i> Terakhir dikirim: <?= $row['submitted_at'] ?></div>
									<?php endif; ?>
								</form>
							</div>
							<?php else: ?>
							<div class="d-flex flex-column align-items-center justify-content-center h-100 text-center py-4">
								<i class="fas fa-check-circle fa-3x text-success mb-2"></i>
								<div class="font-weight-bold text-success">Validasi Diterima!</div>
								<div class="small text-muted mt-1">Temuan ini telah diverifikasi dan diterima oleh auditor.</div>
								<?php if (!empty($buktiLinks)): ?>
								<div class="d-flex flex-wrap justify-content-center gap-2 mt-2">
									<?php foreach ($buktiLinks as $n => $link): ?>
									<a href="<?= preg_match('/^https?:/i', $link) ? htmlspecialchars($link) : '#' ?>" target="_blank" rel="noopener" title="<?= htmlspecialchars($link) ?>" class="btn btn-sm btn-outline-success">
										<i class="fas fa-external-link-alt mr-1"></i> Lihat Dokumen<?= count($buktiLinks) > 1 ? ' ' . ($n + 1) : '' ?>
									</a>
									<?php endforeach; ?>
									<a href="<?= base_url('audit/cetak_capa/' . $row['id'] . '?tahun=' . $current_year) ?>" target="_blank" class="btn btn-sm btn-outline-danger">
										<i class="fas fa-print mr-1"></i> Cetak Lembar CAPA
									</a>
								</div>
								<?php endif; ?>
							</div>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
			<?php endforeach; ?>
			<?php endif; ?>

		</div>
	</div>
</div>

<script>
const VALIDASI_SAVE_URL = '<?= base_url('audit/save_validasi_auditee') ?>';

function tambahLink(idx) {
	const list = document.getElementById('link_list_' + idx);
	const row  = list.querySelector('.link-row').cloneNode(true);
	const input = row.querySelector('.link-validasi');
	input.value = '';
	input.dataset.tersimpan = '';
	list.appendChild(row);
	input.focus();
}

function hapusLink(btn) {
	const row = btn.closest('.link-row');
	if (row.querySelector('.link-validasi').dataset.tersimpan && !confirm('Hapus link bukti yang sudah tersimpan ini? Link baru benar-benar terhapus setelah Anda klik kirim.')) return;
	row.remove();
}

function submitValidasi(e, itemId, year) {
	e.preventDefault();
	const idx = document.getElementById('item_idx_' + getIdxByItemId(itemId)).value;
	const links     = Array.from(document.querySelectorAll('#link_list_' + idx + ' .link-validasi')).map(el => el.value.trim()).filter(Boolean);
	const catatanEl = document.getElementById('catatan_auditee_' + idx);
	const btn       = document.getElementById('btn-submit-' + idx);

	if (!links.length) { alert('Link dokumen bukti wajib diisi.'); return; }

	btn.disabled = true;
	btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim...';

	const elAkar = document.getElementById('akar_masalah_' + idx);
	const elKoreksi = document.getElementById('tindakan_koreksi_' + idx);
	const elPreventif = document.getElementById('tindakan_preventif_' + idx);
	const elTarget = document.getElementById('target_selesai_' + idx);
	const elPic = document.getElementById('pic_penanggung_jawab_' + idx);

	const fd = new FormData();
	fd.append('item_id', itemId);
	fd.append('year', year);
	fd.append('link_validasi', links.join('\n'));
	fd.append('catatan_auditee', elKoreksi ? elKoreksi.value.trim() : (catatanEl ? catatanEl.value.trim() : ''));
	fd.append('akar_masalah', elAkar ? elAkar.value.trim() : '');
	fd.append('tindakan_koreksi', elKoreksi ? elKoreksi.value.trim() : '');
	fd.append('tindakan_preventif', elPreventif ? elPreventif.value.trim() : '');
	fd.append('target_selesai', elTarget ? elTarget.value : '');
	fd.append('pic_penanggung_jawab', elPic ? elPic.value.trim() : '');

	fetch(VALIDASI_SAVE_URL, { method: 'POST', body: fd })
		.then(r => r.json())
		.then(data => {
			if (data.success) {
				if (typeof Swal !== 'undefined') {
					Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Validasi berhasil dikirim. Auditor akan memeriksa dokumen Anda.', timer: 2200, showConfirmButton: false });
				} else {
					alert('Validasi berhasil dikirim!');
				}
				setTimeout(() => location.reload(), 2300);
			} else {
				alert(data.message || 'Gagal menyimpan validasi.');
				btn.disabled = false;
				btn.innerHTML = '<i class="fas fa-paper-plane mr-1"></i> Kirim Validasi';
			}
		})
		.catch(() => {
			alert('Terjadi kesalahan koneksi.');
			btn.disabled = false;
			btn.innerHTML = '<i class="fas fa-paper-plane mr-1"></i> Kirim Validasi';
		});
}

// Mapping item_id ke index elemen
const itemIdxMap = {};
<?php foreach ($items as $i => $row): ?>
itemIdxMap['<?= $row['id'] ?>'] = <?= $i ?>;
<?php endforeach; ?>
function getIdxByItemId(itemId) { return itemIdxMap[itemId] !== undefined ? itemIdxMap[itemId] : 0; }
</script>
