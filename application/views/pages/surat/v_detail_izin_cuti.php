<header class="page-header">
	<h2><i class="icons fas fa-user"></i>&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
		<ol class="breadcrumbs">
			<li><span><?= $page_desc ?></span></li>
		</ol>
	</div>

	<style>
		hr {
			display: block;
			margin-top: 0em;
			margin-bottom: 0em;
			margin-left: auto;
			margin-right: auto;
			border-top: 1px solid black;
		}

		input {
			width: 97%;
			height: auto;
			border: 0px dotted #f30;
			border-radius: 4px;
			-moz-border-radius: 8px;
			margin-right: 0px;
			//font-family:Garamond;
			//background:#363;
		}

		.myinput {
			width: 97%;
			height: auto;
			border: 0px solid #000;
			border-radius: 0px;
			-moz-border-radius: 8px;
			margin-left: 0px;
			background: #b7d5ac;
		}

		.myselect {
			width: 97%;
			height: auto;
			border: 0px solid #000;
			border-radius: 4px;
			-moz-border-radius: 8px;
			margin: 0px;
			//background:#b7d5ac;
		}

		.mydiv br {
			display: none;
		}

		.mydiv p {
			padding: 0;
			margin: 0;
		}
	</style>
</header>
<div class="col-xl-10 mb-8 mb-xl-0;" style=" margin: auto;">
	<div class="card-body" style="background-color:#FFFFFF; padding:5%;">

		<div class="text-right">
			<?php
			if ($data_sijk[0]->status == 5) {
				echo '<span class="btn btn-secondary">Dibatalkan</span>';
			} else if ($data_sijk[0]->status == 4) {
				echo '<span class="btn btn-danger">Ditolak</span>';
			} else if ($data_sijk[0]->ttd_1 == 0) {
				echo '<span class="btn btn-warning">Baru Diajukan</span>';
			} else if ($data_sijk[0]->ttd_1 == 1) {
				echo '<span class="btn btn-success">Disetujui GA</span>';
			} else if ($data_sijk[0]->ttd_1 == 2) {
				echo '<span class="btn btn-danger">Ditolak GA</span>';
			}
			if (!empty($data_sijk[0]->id_backup)) {
				echo !empty($data_sijk[0]->ttd_backup)
					? ' <span class="btn btn-info btn-sm"><i class="fas fa-user-check"></i> Disetujui Backup</span>'
					: ' <span class="btn btn-secondary btn-sm"><i class="fas fa-clock"></i> Menunggu Backup</span>';
			}
			if (!empty($data_sijk[0]->id_atasan)) {
				echo !empty($data_sijk[0]->ttd_atasan)
					? ' <span class="btn btn-primary btn-sm"><i class="fas fa-check-double"></i> Diketahui Atasan</span>'
					: ' <span class="btn btn-secondary btn-sm"><i class="fas fa-clock"></i> Menunggu Atasan</span>';
			}
			?>
		</div>

		<div class="text-center">
			<h2>
				<font color='#000000' face='Times New Roman'>No : <?= $data_sijk[0]->kode_cuti ?> </font>
			</h2>
		</div>
		<?php
		$ttd = Md_surat_part_two::levelCutiUntukUser($data_sijk[0]->status, sessPenggunaId());
		?>
		<input type="hidden" id="level_ttd" value="<?= $ttd ?>">
		<?php $id = $data_sijk[0]->id_Sijk ?>
		<input type="hidden" name="id" id="id" value="<?= $data_sijk[0]->id_Sijk ?>">

		<div class="table-responsive">
			<font color='#000000'>
				<?= form_open('#', array('id' => 'a-gc-form', 'autocomplete' => 'off')); ?>
				<table id="tbl_1" style="font-family:Times New Roman; font-size:15px" border="0" width="100%" color="red">
					<tr>
						<td colspan="3" style="text-align:left"><br><br>
							<font color='#000000'>Kepada Yth.<br>
								<b>PIMPINAN PT. VISI YOSINDO MEDIKAL</b><br>
								Jl. Inpres No. 268 D – Pekanbaru<br><br>
								Dengan Hormat,<br>
								Saya yang bertanda tangan di bawah ini : <br><br>
							</font>
						</td>
					</tr>
					<tr>
						<td rowspan="9" width="7%"></td>
					<tr>
						<td width="18%">Nama </td>
						<td>:&nbsp;&nbsp; <?= $data_sijk[0]->pengaju ?> </td>
					</tr>
					<tr>
						<td>Jabatan </td>
						<td>:&nbsp;&nbsp; <?= $data_sijk[0]->jabatan ?></td>
					</tr>
					<tr>
						<td>Backup Pekerjaan </td>
						<td>:&nbsp;&nbsp; <?php if (!empty($backup_cuti)): ?>
							<b><?= htmlspecialchars($backup_cuti->nama) ?></b> (<?= htmlspecialchars($backup_cuti->jabatan ?? '-') ?>)
							<span class="badge badge-<?= $backup_cuti->disetujui ? 'success' : 'warning' ?>"><?= $backup_cuti->disetujui ? 'Bersedia' : 'Menunggu persetujuan backup' ?></span>
						<?php else: ?>-<?php endif; ?></td>
					</tr>
					</tr>

				</table>


				<br>

				<table id="tbl_7" style="font-family:Times New Roman; font-size:15px" border="0" width="100%" color="red">
					<tr>
						<td colspan="4">Mengajukan permohonan cuti karena : &nbsp;&nbsp;
							<?= $data_sijk[0]->alasan ?>.</td>
					</tr>
					<tr>
						<td colspan="4">Dengan ini saya memohon cuti selama &nbsp;&nbsp;
							<?= $data_sijk[0]->total ?>
							&nbsp;&nbsp; hari, mulai tanggal &nbsp;&nbsp;
							<?= date('d-m-Y', strtotime($data_sijk[0]->tgl_awal)) ?>
							&nbsp;&nbsp; hingga tanggal &nbsp;&nbsp;
							<?= date('d-m-Y', strtotime($data_sijk[0]->tgl_akhir)) ?>.</td>
					</tr>
					<tr>
						<td colspan="4"><br>Demikian surat permohonan cuti ini saya ajukan, atas perhatian dan cuti yang diberikan saya
							ucapkan terima kasih.</td>
					</tr>


				</table>


				<table id="tbl_3" border="0" style="width:100%; font-family:Times New Roman; font-color:black; font-size:15px;">
					<tbody>

						<tr style="height: 35px;">
							<td style="width:100%; height:35px; text-align:right; vertical-align:top;" colspan="6"><br><br>
								<?= $data_sijk[0]->kota_pengajuan ?>
								<span> ,&nbsp; </span>
								<?= date('d-m-Y', strtotime($data_sijk[0]->tgl_Pengajuan)) ?>

							</td>
						</tr>
						<tr style="height: 18px;">
							<td style="text-align:center; width:20%;">Diajukan Oleh,</td>
							<td style="text-align:center; width:17%;"></td>
							<td style="text-align:center; width:25%;">Diverifikasi Oleh,</td>
							<td style="text-align:center; width:17%;"></td>
							<td style="text-align:center; width:20%;">Disetujui Oleh,</td>
						</tr>


						<tr style="height:60px;">
							<?php
							$img_path 	= "uploads/file_karyawan/ttd/";
							$ttdaju		= $img_path . "ttd_" . $data_sijk[0]->idPengaju . ".png";
							$ttd1 		= $img_path . "ttd_notyet2.png";
							$ttd2 		= $img_path . "ttd_notyet2.png";

							if ($data_sijk[0]->ttd_2 == '1') {
								$ttd1 = $img_path . "ttd_69.png";
							} else if ($data_sijk[0]->ttd_2 == '2') {
								$ttd1 = $img_path . "ttd_not.png";
							}
							if ($data_sijk[0]->ttd_3 == '1') {
								$ttd2 = $img_path . "ttd_33.png";
							} else if ($data_sijk[0]->ttd_3 == '2') {
								$ttd2 = $img_path . "ttd_not.png";
							}
							?>
							<td style="text-align:center; width:25%;"> <?php echo '<img src="' . $ttdaju . '" height="70">'; ?> </td>
							<td style="text-align:center; width:15%;"></td>
							<td style="text-align:center; width:23%;"><?php echo '<img src="' . $ttd1 . '" height="70">'; ?></td>
							<td style="text-align:center; width:15%;"></td>
							<td style="text-align:center; width:24%;"><?php echo '<img src="' . $ttd2 . '" height="70">'; ?></td>
						</tr>
						<tr>
							<td style="text-align:center; "><?= $data_sijk[0]->pengaju ?>
								<hr>
								</hr>
							</td>
							<td style="text-align:center; "></td>
							<td style="text-align:center; ">Dian Melati Amelia
								<hr>
								</hr>
							</td>
							<td style="text-align:center; "></td>
							<td style="text-align:center; ">Yolanda Pratiwi
								<hr>
								</hr>
							</td>
						</tr>
						<tr>
							<td style="text-align:center; vertical-align:top;"><i><?= $data_sijk[0]->jabatan ?></i></td>
							<td style="text-align:center; "></td>
							<td style="text-align:center; vertical-align:top;"><i>HR & Legal Officer</i></td>
							<td style="text-align:center; "></td>
							<td style="text-align:center; vertical-align:top;"><i>General Manager</i></td>
						</tr>
					</tbody>

						<?php if (!empty($data_sijk[0]->id_backup) || !empty($data_sijk[0]->id_atasan)): ?>
							<?php
							$ci =& get_instance();
							$backupUser = !empty($data_sijk[0]->id_backup) ? $ci->md_pengguna->getById($data_sijk[0]->id_backup) : [];
							$atasanUser = !empty($data_sijk[0]->id_atasan) ? $ci->md_pengguna->getById($data_sijk[0]->id_atasan) : [];
							$ttdBackupImg = (!empty($data_sijk[0]->ttd_backup) && !empty($data_sijk[0]->id_backup)) ? ($img_path . "ttd_" . $data_sijk[0]->id_backup . ".png") : ($img_path . "ttd_notyet2.png");
							$ttdAtasanImg = (!empty($data_sijk[0]->ttd_atasan) && !empty($data_sijk[0]->id_atasan)) ? ($img_path . "ttd_" . $data_sijk[0]->id_atasan . ".png") : ($img_path . "ttd_notyet2.png");
							?>
							<tr><td colspan="5" style="height: 20px;"></td></tr>
							<tr>
								<td style="text-align:center;"><?= !empty($backupUser[0]) ? 'Penerima Backup Pekerjaan,' : '' ?></td>
								<td></td><td></td><td></td>
								<td style="text-align:center;"><?= !empty($atasanUser[0]) ? 'Mengetahui (Atasan),' : '' ?></td>
							</tr>
							<tr style="height:60px;">
								<td style="text-align:center;"><?= !empty($backupUser[0]) ? '<img src="' . $ttdBackupImg . '" height="70">' : '' ?></td>
								<td></td><td></td><td></td>
								<td style="text-align:center;"><?= !empty($atasanUser[0]) ? '<img src="' . $ttdAtasanImg . '" height="70">' : '' ?></td>
							</tr>
							<tr>
								<td style="text-align:center;"><?= !empty($backupUser[0]) ? htmlspecialchars($backupUser[0]->nama) . '<hr>' : '' ?></td>
								<td></td><td></td><td></td>
								<td style="text-align:center;"><?= !empty($atasanUser[0]) ? htmlspecialchars($atasanUser[0]->nama) . '<hr>' : '' ?></td>
							</tr>
							<tr>
								<td style="text-align:center; vertical-align:top;"><i><?= !empty($backupUser[0]) ? htmlspecialchars($backupUser[0]->jabatan ?? '-') : '' ?></i></td>
								<td></td><td></td><td></td>
								<td style="text-align:center; vertical-align:top;"><i><?= !empty($atasanUser[0]) ? htmlspecialchars($atasanUser[0]->jabatan ?? '-') : '' ?></i></td>
							</tr>
						<?php endif; ?>

				</table>
		</div>
		<?= form_close(); ?>
		<br><br>
		<div width="100%">
			<?php if (!empty($data_sijk[0]->id_backup) && (int)sessPenggunaId() === (int)$data_sijk[0]->id_backup && empty($data_sijk[0]->ttd_backup)): ?>
				<button type="button" class="btn btn-info float-right btn-approve-backup" style="margin-left:12px; margin-top:12px;" data-jenis="cuti" data-id="<?= $data_sijk[0]->id_Sijk ?>"> <i class="fas fa-user-check"></i> Setujui Backup </button>
			<?php endif; ?>
			<?php if (!empty($data_sijk[0]->id_atasan) && (int)sessPenggunaId() === (int)$data_sijk[0]->id_atasan && empty($data_sijk[0]->ttd_atasan)): ?>
				<button type="button" class="btn btn-primary float-right btn-approve-atasan" style="margin-left:12px; margin-top:12px;" data-jenis="cuti" data-id="<?= $data_sijk[0]->id_Sijk ?>"> <i class="fas fa-check-double"></i> Mengetahui (Atasan) </button>
			<?php endif; ?>
			<?php if ($ttd !== '') { ?>
				<button type="button" class="btn btn-success float-right btn-approval" style="margin-left:12px; margin-top:12px;" id-Sijk="<?= encrypt($data_sijk[0]->id_Sijk) ?>"> <i class="fas fa-check"></i> Setujui </button>
				<button type="button" class="btn btn-secondary float-right btn-denial" style="margin-left:12px; margin-top:12px;" id-Sijk="<?= encrypt($data_sijk[0]->id_Sijk) ?>"> <i class="fas fa-times"></i> Tolak </button>
			<?php } ?>
			<?php if ((sessPenggunaId() == $data_sijk[0]->idPengaju || sessPenggunaId() == $data_sijk[0]->id_pengaju || isAdmin()) && !in_array((string)$data_sijk[0]->status, ['3', '4', '5', '6', '7'], true)): ?>
				<button type="button" class="btn btn-danger float-right btn-batal-cuti-detail" style="margin-left:12px; margin-top:12px;" data-id="<?= $data_sijk[0]->id_Sijk ?>" data-kode="<?= $data_sijk[0]->kode_cuti ?>">
					<i class="fas fa-ban"></i> Batalkan Pengajuan
				</button>
			<?php endif; ?>
			<a href="surat_part_two/print_page/cuti/<?= $data_sijk[0]->id_Sijk ?>" class="btn btn-warning float-right" style="margin-left:12px; margin-top:12px;"> <i class="fas fa-print"></i> Cetak </a>
			<?php if ($data_sijk[0]->lampiran != "") { ?>
				<a href="<?= $data_sijk[0]->lampiran ?>" class="btn btn-primary float-right" style="margin-left:12px; margin-top:12px;"> <i class="fas fa-info"></i>&nbsp;&nbsp;Lampiran </a>
			<?php } ?>
			<button type="button" onclick="goBack()" class="btn btn-secondary btn-clear-form float-left">Kembali</button>
			<?php if (isAdmin()): ?>
				<button type="button" onclick="openAdminEditModal('cuti', '<?= encrypt($data_sijk[0]->id_Sijk) ?>')" class="btn btn-warning float-left font-weight-bold text-dark" style="margin-left:12px;">
					<i class="fas fa-user-shield mr-1"></i> Edit Data (Admin)
				</button>
			<?php endif; ?>
			<br>
		</div>
		<br><br>
	</div>

</div>
</div>

<script>
	document.addEventListener('DOMContentLoaded', function() {

		$(document).on('click', '.btn-batal-cuti-detail', function() {
			var id = $(this).data('id');
			var kode = $(this).data('kode');

			Swal.fire({
				title: 'Batalkan Pengajuan Cuti?',
				text: 'Apakah Anda yakin ingin membatalkan pengajuan cuti tahunan ' + (kode ? '(' + kode + ')' : '') + '?',
				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#d33',
				cancelButtonColor: '#3085d6',
				confirmButtonText: 'Ya, Batalkan!',
				cancelButtonText: 'Kembali'
			}).then(function(result) {
				if (result.value) {
					$.ajax({
						method: 'POST',
						url: 'surat_part_two/batalCuti',
						dataType: 'JSON',
						data: {
							id: id,
							csrf_token: token
						},
						success: function(resp) {
							handleResponse(resp);
							if (resp.status == 'success') {
								setTimeout(function() {
									window.location.href = 'surat_part_two/show/pengajuan/cuti';
								}, 1200);
							}
						}
					});
				}
			});
		});

		var level_ttd = $('#level_ttd').val();

		$(document).on('click', '.btn-approval', function() {
			var id = $('#id').val();

			Swal.fire({
				//title: approval + ' absensi?',
				title: 'Setujui permohonan Cuti Tahunan?',
				icon: 'question',
				showCancelButton: true,
				confirmButtonText: 'Ya',
				cancelButtonText: 'Tidak'
			}).then(function(result) {
				if (result.value) {
					$.ajax({
						method: 'POST',
						url: 'surat_part_two/ttd_setujui/cuti/' + level_ttd,
						dataType: 'JSON',
						data: {
							id: id,
							csrf_token: token
						},
						success: function(resp) {
							handleResponse(resp)
						}
					})

				}

			})
		})


		$(document).on('click', '.btn-denial', function() {
			var id = $('#id').val();

			Swal.fire({
				//title: approval + ' absensi?',
				title: 'Tolak permohonan Cuti Tahunan?',
				icon: 'question',
				showCancelButton: true,
				confirmButtonText: 'Ya',
				cancelButtonText: 'Tidak'
			}).then(function(result) {
				if (result.value) {
					$.ajax({
						method: 'POST',
						url: 'surat_part_two/ttd_tolak/cuti/' + level_ttd,
						dataType: 'JSON',
						data: {
							id: id,
							csrf_token: token
						},
						success: function(resp) {
							handleResponse(resp)
						}
					})

				}

			})
		})


		$(document).on('click', '.btn-approve-backup, .btn-approve-atasan', function() {
			var isBackup = $(this).hasClass('btn-approve-backup');
			var jenis    = $(this).data('jenis');
			var id       = $(this).data('id');
			var url      = 'surat_part_two/' + (isBackup ? 'ttd_backup/' : 'ttd_atasan/') + jenis + '/' + id;
			var title    = isBackup ? 'Setujui sebagai Backup Pekerjaan?' : 'Konfirmasi Mengetahui (Atasan)?';
			Swal.fire({
				title: title,
				icon: 'question',
				showCancelButton: true,
				confirmButtonText: 'Ya',
				cancelButtonText: 'Tidak'
			}).then(function(result) {
				if (result.value) {
					$.ajax({
						method: 'POST',
						url: url,
						dataType: 'JSON',
						data: { csrf_token: token },
						success: function(resp) { handleResponse(resp); }
					});
				}
			});
		});
	})



	function goBack() {
		window.history.back();
	}

</script>