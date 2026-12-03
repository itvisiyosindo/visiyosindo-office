<div class="row">
	<div class="col-12">
		<section class="card shadow-sm">
			<header class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
				<div>
					<h2 class="card-title text-white mb-0"><i class="fas fa-file-archive mr-2"></i> Rekap Surat Full 1 Tahun (ZIP)</h2>
					<p class="card-subtitle text-white-50 mb-0 small">Cuti Tahunan, Izin Pada Jam Kerja, dan Izin Meninggalkan Pekerjaan beserta folder Lampiran</p>
				</div>
			</header>
			<div class="card-body">
				<form method="GET" action="<?= base_url('surat_part_two/rekap_surat_tahunan') ?>" class="form-inline mb-4">
					<label class="mr-2 font-weight-bold">Pilih Tahun:</label>
					<select name="tahun" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
						<?php for ($y = (int)date('Y'); $y >= 2022; $y--): ?>
							<option value="<?= $y ?>" <?= $selected_year == $y ? 'selected' : '' ?>><?= $y ?></option>
						<?php endfor; ?>
					</select>
					<a href="<?= base_url('surat_part_two/download_rekap_surat_zip?tahun=' . $selected_year . '&jenis=all') ?>" class="btn btn-sm btn-success font-weight-bold ml-auto">
						<i class="fas fa-download mr-1"></i> Download Semua (ZIP) - <?= $selected_year ?>
					</a>
				</form>

				<div class="row">
					<?php
						$cards = [
							'cuti_tahunan' => [
								'title' => 'Cuti Tahunan',
								'icon'  => 'fa-calendar-alt',
								'color' => 'primary',
							],
							'izin_jam_kerja' => [
								'title' => 'Izin Pada Jam Kerja',
								'icon'  => 'fa-clock',
								'color' => 'info',
							],
							'izin_meninggalkan_pekerjaan' => [
								'title' => 'Izin Meninggalkan Pekerjaan',
								'icon'  => 'fa-sign-out-alt',
								'color' => 'warning',
							],
							'surat_dinas' => [
								'title' => 'Surat Dinas',
								'icon'  => 'fa-briefcase',
								'color' => 'success',
							],
							'surat_sakit' => [
								'title' => 'Surat Sakit',
								'icon'  => 'fa-notes-medical',
								'color' => 'danger',
							],
						];
					?>
					<?php foreach ($cards as $key => $c): ?>
						<?php
							$rows = isset($rekap[$key]) ? $rekap[$key] : [];
							$total = count($rows);
							$withLampiran = 0;
							foreach ($rows as $r) {
								if (!empty(trim((string)($r['lampiran'] ?? '')))) {
									$withLampiran++;
								}
							}
						?>
						<div class="col-md-4 mb-3">
							<div class="card border h-100">
								<div class="card-body d-flex flex-column justify-content-between">
									<div>
										<div class="d-flex align-items-center mb-2">
											<span class="badge badge-<?= $c['color'] ?> p-2 mr-2"><i class="fas <?= $c['icon'] ?> fa-lg"></i></span>
											<h5 class="mb-0 font-weight-bold"><?= $c['title'] ?></h5>
										</div>
										<p class="mb-1 text-muted small">Total Surat Tahun <?= $selected_year ?>: <strong class="text-dark"><?= $total ?> surat</strong></p>
										<p class="mb-3 text-muted small">Dengan Lampiran (masuk folder <code>Lampiran/</code>): <strong class="text-dark"><?= $withLampiran ?> surat</strong></p>
									</div>
									<a href="<?= base_url('surat_part_two/download_rekap_surat_zip?tahun=' . $selected_year . '&jenis=' . $key) ?>" class="btn btn-sm btn-outline-<?= $c['color'] ?> btn-block font-weight-bold">
										<i class="fas fa-file-archive mr-1"></i> Download ZIP <?= $c['title'] ?>
									</a>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	</div>
</div>
