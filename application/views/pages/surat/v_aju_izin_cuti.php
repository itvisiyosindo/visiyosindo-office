<header class="page-header">
    <h2><i class="icons fas fa-user"></i>&nbsp;<?= $page_title ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= $page_desc ?></span></li>
        </ol>
    </div>
	
	<style>
		hr{
		   display: block;
		   margin-top: 0em;
		   margin-bottom: 0em;
		   margin-left: auto;
		   margin-right: auto;
		   border-top: 1px solid black;
		}
		
		input{
			width:97%;
			height:auto;
			border:0px dotted #f30; 
			border-radius:4px; 
			-moz-border-radius:8px;			
			margin-right:0px;
			//font-family:Garamond;
			//background:#363;
		}
		
		.myinput{
			width:97%;
			height:auto;
			border:0px solid #000;
			border-radius:0px; 
			-moz-border-radius:8px;
			margin-left:0px;
			background:#b7d5ac;
		}
		
		.myselect{
			width:97%;
			height:auto;
			border:0px solid #000; 
			border-radius:4px; 
			-moz-border-radius:8px;
			margin:0px;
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
	    <div class="table-responsive">
        <div class="text-center mt-0">
            <h2><font color='#000000' face='Times New Roman'><u>Surat Permohonan Cuti Tahunan </u></font></h2>
        </div>
		<?php
		$calendar_widget_id = 'form-cuti-calendar';
		$calendar_modal_id = 'form-cuti-calendar-modal';
		$calendar_widget_title = 'Kalender Cuti Karyawan';
		$calendar_widget_subtitle = 'Gunakan kalender ini untuk melihat siapa yang cuti sebelum mengajukan.';
		$this->load->view('pages/surat/partials/v_calendar_cuti_widget');
		?>
		<font color='#000000'>
			<?= form_open('#', array('id' => 'a-gc-form', 'autocomplete' => 'off')); ?>
			<table id="tbl_1" style="font-family:Times New Roman; font-size:15px" border="0" width="100%" color="red">
				<tr>
					<td colspan="3" style="text-align:left"><br><br>
						<font color='#000000'>Kepada Yth.<br>
						<b>PIMPINAN PT. VISI YOSINDO MEDIKAL</b><br>
						Jl. Inpres No. 268 D – Pekanbaru<br><br>
						Dengan Hormat,<br>
						Saya yang bertanda tangan di bawah ini : <br><br></font>
					</td>
				</tr>
				<tr>
					<td rowspan="9" width="7%"></td>
					<tr>
						<td width="18%">Nama </td>
						<td>:&nbsp;&nbsp; <?= $pengguna[0]->nama ?>  </td>
					</tr>
					<tr>
						<td>Jabatan </td>
						<td>:&nbsp;&nbsp;  <?= $pengguna[0]->jabatan ?></td>
					</tr>
				</tr>
				
			</table>
		
			
			<br>

			<table id="tbl_7" style="font-family:Times New Roman; font-size:15px" border="0" width="100%" color="red">
				<tr>
                    <td colspan="4">Mengajukan permohonan cuti karena : 
						<input id='alasan' type="text" placeholder='Klik Untuk Memasukkan Alasan Cuti Tahunan' required>.</td>
				</tr>	
				<tr>
                        <td colspan="4">Dengan ini saya memohon cuti selama
						<input id='total' type="text" Style="width:10%; text-align:center" placeholder='Jumlah Hari' required>
						hari, mulai tanggal
						<input type="text" data-plugin-datepicker data-plugin-options='{"orientation":"bottom", "format":"dd-mm-yyyy"}' id="tgl_awal" Style="width:10%; text-align:center" placeholder="Pilih Tanggal">
						hingga tanggal
						<input type="text" data-plugin-datepicker data-plugin-options='{"orientation":"bottom", "format":"dd-mm-yyyy"}' id="tgl_akhir" Style="width:10%; text-align:center" placeholder="Pilih Tanggal">.
						<br>Lampiran &nbsp;
						<input id='lampiran' type="text" Style="width:60%" placeholder='Klik Untuk Memasukkan Lampiran Cuti Tahunan' required></td>
				</tr>	
				<tr>
					<td colspan="4">
						<div class="row mt-2">
							<div class="col-md-6 mb-2">
								<label class="font-weight-bold small">Karyawan Backup Pekerjaan (bisa lebih dari 1 orang)</label>
								<select id="id_backup" class="form-control form-control-sm" multiple>
									<?php if (!empty($list_karyawan)): foreach ($list_karyawan as $lk): ?>
										<option value="<?= $lk->pengguna_id ?>"><?= htmlspecialchars($lk->nama) ?> (<?= htmlspecialchars($lk->jabatan ?? '-') ?>)</option>
									<?php endforeach; endif; ?>
								</select>
							</div>
							<div class="col-md-6 mb-2">
								<label class="font-weight-bold small">Atasan (Mengetahui)</label>
								<select id="id_atasan" class="form-control form-control-sm select2">
									<option value="">-- Pilih Atasan (Mengetahui) --</option>
									<?php $defAtasan = !empty($pengguna[0]->id_atasan) ? $pengguna[0]->id_atasan : ''; ?>
									<?php if (!empty($list_karyawan)): foreach ($list_karyawan as $lk): ?>
										<option value="<?= $lk->pengguna_id ?>" <?= ($defAtasan == $lk->pengguna_id) ? 'selected' : '' ?>><?= htmlspecialchars($lk->nama) ?> (<?= htmlspecialchars($lk->jabatan ?? '-') ?>)</option>
									<?php endforeach; endif; ?>
								</select>
							</div>
						</div>
					</td>
				</tr>
				<tr>
                    <td colspan="4"><br>Demikian surat permohonan cuti ini saya ajukan, atas perhatian dan cuti yang diberikan saya
					ucapkan terimakasih.</td>
				</tr>

				
			</table>


            <table id="tbl_3" border="0" style="width:100%; font-family:Times New Roman; font-color:black; font-size:15px;">
				<tbody>

					<tr style="height: 35px;">
						<td style="width:100%; height:35px; text-align:right; vertical-align:top;" colspan="3">
							<select id="drop_kota" style="text-align:right; width:50%; border:0px; margin:0px;" required>
								<option value="">Pilih Kota</option>
								<?php
								foreach ($list_kota as $row) {
									echo "<option value='".$row->id."PengHubunG".$row->nama."'>".$row->nama."</option>";
								}
								?>
							</select>
							<span> ,&nbsp; </span>
							<input type="text" data-plugin-datepicker data-plugin-options='{"orientation":"top", "format":"dd-mm-yyyy"}' id="pengajuan" Style="width:15%; text-align:left" placeholder="Pengajuan" required>
						</td>
					</tr>
					<tr style="height: 18px;">
						<td style="text-align:center; width:25.5%;" ></td>
						<td style="text-align:center; width:44.5%;" ></td>
						<td style="text-align:center; width:25.5%;" >Diajukan Oleh,</td>
					</tr>
					<tr style="height:60px;">
						<?php
							$img_path 	= "uploads/file_karyawan/ttd/";
							$ttdaju		= $img_path."ttd_".$pengguna[0]->pengguna_id.".png";
							$ttd1 		= $img_path."ttd_blank.png";
						?>
						<td style="text-align:center;"> <?php echo'<img src="" height="70">';?> </td>
						<td style="text-align:center;"></td>
						<td style="text-align:center;"><?php echo'<img src="'.$ttdaju.'" height="70">';?></td>
					</tr>
					<tr>
						<td style="text-align:center; "></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; "><?= $pengguna[0]->short_name ?><hr></hr></td>
					</tr>
					<tr>
						<td style="text-align:center; vertical-align:top;"><i></i></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><i><?= $pengguna[0]->jabatan ?></i></td>
					</tr>
				</tbody>
				
			</table>
			</div>
			<?= form_close(); ?>
			<br><br>
		<div role="document">
			<button type="button" class="btn btn-success btn-save float-right btn-ajukan" style="margin-left:12px;"> <i class="fas fa-check"></i> Ajukan </button>
            <button type="button" onclick="goBack()" class="btn btn-secondary btn-clear-form float-left" >Kembali</button>
        </div>
		<br><br>
		</div>
		
    </div>	
</div>

<style>
	#id_backup + .select2-container .select2-selection--multiple { height: auto !important; min-height: 32px; border: 1px solid #ced4da; }
	#id_backup + .select2-container .select2-selection__rendered { white-space: normal; overflow: visible; }
</style>

<script>

    document.addEventListener('DOMContentLoaded', function() {
		if ($.fn.select2) {
			$('#id_backup').select2({ width: '100%', placeholder: 'Pilih Karyawan Backup' });
		}
        
		$(document).on('click', '.btn-ajukan', function() {		
			var kota_aju	= $('#drop_kota').val();
			const 	isi		= kota_aju.split("PengHubunG");
				kota_aju	= isi[1];
			var pengajuan	= $('#pengajuan').val();
			var alasan 		= $('#alasan').val();
			var total		= $('#total').val();
			var tgl_awal 	= $('#tgl_awal').val();
			var tgl_akhir 	= $('#tgl_akhir').val();
			var lampiran 	= $('#lampiran').val();
			
			
			Swal.fire({
                //title: approval + ' absensi?',
				title: 'Ajukan Cuti Tahunan?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Tidak'
            }).then(function(result) {
                if (result.value) {
                    $.ajax({
                        method: 'POST',
                        url: 'surat_part_two/addIzin/addCuti',
                        dataType: 'JSON',
                        data: {
							kota_aju : kota_aju,
							pengajuan	: pengajuan,
							alasan	: alasan,
							total	: total,
							tgl_awal	: tgl_awal,
							tgl_akhir	: tgl_akhir,
							lampiran	: lampiran,
							id_backup	: $('#id_backup').val(),
							id_atasan	: $('#id_atasan').val(),
							csrf_token	: token
                        },
                        success: function(resp) {
                            handleResponse(resp)
                        }
                    })					
                }				
            })
        })		
    })

	

    function goBack() {
        window.history.back();
    }
</script>