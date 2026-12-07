<?php
$rekap_jenis = isset($rekap_jenis) ? $rekap_jenis : 'sijk';
$rekap_title = isset($rekap_title) ? $rekap_title : 'Rekap Cetak Surat';
$curYear = (int)date('Y');
?>
<!-- Modal Rekap Cetak ZIP / WinRAR -->
<div class="modal fade" id="modalRekapZip" tabindex="-1" role="dialog" aria-labelledby="modalRekapZipLabel" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered" role="document">
		<div class="modal-content" style="border-radius: 10px; overflow: hidden;">
			<div class="modal-header bg-primary text-white">
				<h5 class="modal-title" id="modalRekapZipLabel">
					<i class="fas fa-file-archive mr-2"></i>Rekap Cetak (ZIP / WinRAR) &mdash; <?= htmlspecialchars($rekap_title) ?>
				</h5>
				<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div class="form-group">
					<label class="font-weight-bold">Pilihan Rentang Waktu</label>
					<div class="d-flex" style="gap: 16px;">
						<div class="custom-control custom-radio">
							<input type="radio" id="rekap_mode_tahun" name="rekap_mode" class="custom-control-input" value="tahun" checked>
							<label class="custom-control-label" for="rekap_mode_tahun">1 Tahun Penuh</label>
						</div>
						<div class="custom-control custom-radio">
							<input type="radio" id="rekap_mode_range" name="rekap_mode" class="custom-control-input" value="range">
							<label class="custom-control-label" for="rekap_mode_range">Rentang Tanggal</label>
						</div>
					</div>
				</div>

				<div class="form-group" id="rekap_box_tahun">
					<label for="rekap_tahun" class="font-weight-bold">Pilih Tahun</label>
					<select id="rekap_tahun" class="form-control">
						<?php for ($y = $curYear; $y >= $curYear - 4; $y--): ?>
							<option value="<?= $y ?>"><?= $y ?> (01 Jan <?= $y ?> &ndash; 31 Des <?= $y ?>)</option>
						<?php endfor; ?>
					</select>
				</div>

				<div class="form-row d-none" id="rekap_box_range">
					<div class="form-group col-md-6">
						<label for="rekap_tgl_awal" class="font-weight-bold">Dari Tanggal</label>
						<input type="date" id="rekap_tgl_awal" class="form-control" value="<?= $curYear ?>-01-01">
					</div>
					<div class="form-group col-md-6">
						<label for="rekap_tgl_akhir" class="font-weight-bold">Sampai Tanggal</label>
						<input type="date" id="rekap_tgl_akhir" class="form-control" value="<?= $curYear ?>-12-31">
					</div>
				</div>

				<div class="form-group mb-0">
					<label for="rekap_status_filter" class="font-weight-bold">Status Surat</label>
					<select id="rekap_status_filter" class="form-control">
						<option value="approved" selected>Disetujui Lengkap (GM)</option>
						<option value="all_active">Semua Pengajuan Aktif (Selain Ditolak/Batal)</option>
					</select>
					<small class="text-muted d-block mt-1">
						Semua surat pada rentang waktu terpilih akan di-render ke PDF dan dikemas dalam 1 arsip <code>.zip</code> (bisa langsung dibuka dengan WinRAR).
					</small>
				</div>
			</div>
			<div class="modal-footer bg-light">
				<button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
				<button type="button" class="btn btn-success font-weight-bold" id="btn_download_rekap_zip">
					<i class="fas fa-download mr-1"></i> Download Rekapan (.ZIP)
				</button>
			</div>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
	var modeRadios = document.querySelectorAll('input[name="rekap_mode"]');
	var boxTahun = document.getElementById('rekap_box_tahun');
	var boxRange = document.getElementById('rekap_box_range');
	var btnDownload = document.getElementById('btn_download_rekap_zip');
	var rekapJenis = <?= json_encode($rekap_jenis) ?>;

	function syncModeUI() {
		var selected = document.querySelector('input[name="rekap_mode"]:checked');
		if (selected && selected.value === 'range') {
			boxTahun.classList.add('d-none');
			boxRange.classList.remove('d-none');
		} else {
			boxTahun.classList.remove('d-none');
			boxRange.classList.add('d-none');
		}
	}

	modeRadios.forEach(function(r) {
		r.addEventListener('change', syncModeUI);
	});

	if (btnDownload) {
		btnDownload.addEventListener('click', function() {
			var modeEl = document.querySelector('input[name="rekap_mode"]:checked');
			var mode = modeEl ? modeEl.value : 'tahun';
			var tahun = document.getElementById('rekap_tahun').value;
			var tglAwal = document.getElementById('rekap_tgl_awal').value;
			var tglAkhir = document.getElementById('rekap_tgl_akhir').value;
			var statusFilter = document.getElementById('rekap_status_filter').value;

			var params = new URLSearchParams({
				mode: mode,
				tahun: tahun,
				tgl_awal: tglAwal,
				tgl_akhir: tglAkhir,
				status_filter: statusFilter
			});

			var baseUrl = '<?= base_url("surat_part_two/rekap_zip/") ?>' + encodeURIComponent(rekapJenis);
			btnDownload.disabled = true;
			btnDownload.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memeriksa data...';

			fetch(baseUrl + '?' + params.toString() + '&check=1', { credentials: 'same-origin' })
				.then(function(res) { return res.json(); })
				.then(function(data) {
					btnDownload.disabled = false;
					btnDownload.innerHTML = '<i class="fas fa-download mr-1"></i> Download Rekapan (.ZIP)';

					if (!data || data.status !== 'ok' || !data.count) {
						if (typeof Swal !== 'undefined') {
							Swal.fire('Data Kosong', 'Tidak ada surat ditemukan pada rentang ' + (data && data.tgl_awal ? data.tgl_awal + ' s/d ' + data.tgl_akhir : 'terpilih') + '.', 'info');
						} else {
							alert('Tidak ada surat ditemukan pada rentang tanggal terpilih.');
						}
						return;
					}

					$('#modalRekapZip').modal('hide');
					window.location.href = baseUrl + '?' + params.toString();
				})
				.catch(function() {
					btnDownload.disabled = false;
					btnDownload.innerHTML = '<i class="fas fa-download mr-1"></i> Download Rekapan (.ZIP)';
					window.location.href = baseUrl + '?' + params.toString();
				});
		});
	}
});
</script>
