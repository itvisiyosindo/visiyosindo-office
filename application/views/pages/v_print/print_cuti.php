<?php
// Bila ada tanda tangan backup/atasan, spasi surat dirapatkan supaya tetap muat satu halaman
$adaPendukung = !empty($data_sijk[0]->id_backup) || !empty($atasan_cuti);
$spasi = $adaPendukung ? '' : '<br><br>';
$tinggiTtd = $adaPendukung ? 55 : 70;
?>
<!doctype html>
<html class="modern fixed has-top-menu has-left-sidebar-half" data-style-switcher-options="{'changeLogo': false}">

<head>
    <base href="<?= base_url() ?>">
    <!-- Basic -->
    <meta charset="UTF-8">

    <title> Surat Cuti | <?= $this->config->item('apps_name') ?></title>
    <meta name="keywords" content="Sistem Informasi" />
    <meta name="description" content="<?= $this->config->item('apps_name') ?>">

    <!-- Mobile Metas -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />

    <!-- includes_css.php -->
    <!-- Web Fonts  -->
    <link href="https://fonts.googleapis.com/css?family=Poppins:100,300,400,600,700,800,900" rel="stylesheet" type="text/css">

    <!-- Vendor CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/bootstrap/css/bootstrap.css" />
    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/animate/animate.compat.css">

    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/font-awesome/css/all.min.css" />
    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/boxicons/css/boxicons.min.css" />
    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/magnific-popup/magnific-popup.css" />
    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/bootstrap-datepicker/css/bootstrap-datepicker3.css" />

    <!-- Specific Page Vendor CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/jquery-ui/jquery-ui.css" />
    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/jquery-ui/jquery-ui.theme.css" />
    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/select2/css/select2.css" />
    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/select2-bootstrap-theme/select2-bootstrap.min.css" />
    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/dropzone/basic.css" />
    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/dropzone/dropzone.css" />
    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/bootstrap-markdown/css/bootstrap-markdown.min.css" />
    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/pnotify/pnotify.custom.css" />
    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/datatables/media/css/dataTables.bootstrap4.css" />
    <link rel="stylesheet" href="<?= base_url('assets/') ?>vendor/simple-line-icons/css/simple-line-icons.css" />
    <link rel="stylesheet" href="<?= base_url('assets/') ?>js/sweetalert2/sweetalert2.min.css" />
    <link rel="stylesheet" href="<?= base_url('assets/') ?>js/croppie/croppie.css" />

    <!--(remove-empty-lines-end)-->

    <!-- Theme CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/') ?>css/theme.css" />



    <!-- Theme Layout -->
    <link rel="stylesheet" href="<?= base_url('assets/') ?>css/layouts/modern.css" />
    <!--(remove-empty-lines-end)-->



    <!-- Theme Custom CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/') ?>css/custom.css">
    <link rel="shortcut icon" href="<?= base_url('assets/') ?>img/favicon.png" />
    <!-- Head Libs -->

    <style>
        html.modern html,
        html.modern body {
            background: white !important;
            //color: red;
            //color: rgb(0, 0, 0);
            color : #d41c0f;
        }

        .page-header {
            background: #1D2127 !important;
        }

        .header .logo-container {
            background-image: none;
            background-color: #1D2127;
            border-bottom-color: #161a1e;
            border-top-color: #1D2127;
            /* background-color: #1D2127; */

        }

        .modal-header {
            padding: 0px 5px 5px 5px;
        }

        @media only screen and (min-width: 768px) {
            html.modern .header:not(.header-nav-menu) .logo {
                line-height: 0px;
                padding: 5px 20px 0 15px;
                font-size: 18px
            }
        }

        @media (max-width: 767px) {
            html.modern .header .logo-container .logo {
                margin-top: 0px;
                line-height: 0px;
                font-size: 18px
            }
        }
        
        hr{
           display: block;
           margin-top: 0em;
           margin-bottom: 0em;
           margin-left: auto;
           margin-right: auto;
           border-top: 2px solid black;
        }
        
        .mod-u {
          text-decoration-line: underline;
          text-underline-position: under;
          text-decoration-style: solid;
          text-decoration-color: black;
          text-decoration-thickness: 5px;
        }
        
        .mylabel {
            border:1px solid blue;
            display: table-cell;
            width: 100%;
        }
        
        .mylabel2 {
            border:1px solid blue;
            display: table-cell;
            width: 20%;
        }
    </style>
    <!-- end includes_css.php -->


    <!-- Head Libs -->
    <script src="<?= base_url('assets/') ?>vendor/modernizr/modernizr.js"></script>

</head>
<font color='#000000'>
<body style="background-color:white; font-color:black;">
    <section class="body" style="padding-top:0px;">
        <img src="assets/img/kop_baru.jpg" alt="Logo" style="width: 100%;" />
        <hr></hr><hr></hr>
        <div class="inner-wrapper" style="padding-top: 0px">
<!-- TABEL SURAT TUGAS --> 
<section role="main" class="body" style="padding-top:0px;">
 
    <div class="table-responsive">
    <table id="myTable1" style="font-family:Times New Roman; font-color:black; font-size:12px" border="0" width="100%">
                        <tbody>
                            <tr>
                                <td colspan="6" style="text-align:center; font-size:15px; font-weight:bold;"><br>
                        	        <font color="#000000"><u>SURAT PERMOHONAN CUTI TAHUNAN</u></font> 
                        		</td>
                            </tr>
                            <tr>
                        		<td colspan="6" style="text-align:center; font-size:15px;">
                        	        <font color="#000000"> No : <?= $data_sijk[0]->kode_cuti ?> </font> <br><br>
                        		</td>
                        	</tr>
                        	<tr>
                        		<td colspan="4" style="text-align:center; font-size:12px; font-weight:bold;"></td>
                        	</tr>
                        	<tr>
                        		<td colspan="4"><font color="white">i</font></td>
                        	</tr>
                        	<tr>
                                <td></td>
                                <td colspan="4" style="text-align:left;" ><font color="#000000"><?= $spasi ?>
                                    Kepada Yth. <br> 
                                    PIMPINAN PT. VISI YOSINDO MEDIKAL<br>
                                    Jl. Inpres No. 268 D – Pekanbaru <br><br>  
                                    </font>
                                </td>
                        	</tr>

							<tr>
                                <td></td>
                                <td colspan="4"> <font color="#000000"><?= $spasi ?: '<br>' ?>
                                    Dengan Hormat, <br>
                                    Saya yang bertanda tangan di bawah ini :

                                    </font>
                                </td>
                        	</tr>
                        	<tr>
                        		<td colspan="4"><font color="white">i </font></td>
                        	</tr>
                        	<tr>
                                <td></td>
                        		<td colspan="4"><font color="#000000">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Nama&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;<?= $data_sijk[0]->pengaju ?></font></td>
                        	</tr>
                        	<tr>
                                <td></td>
                        		<td colspan="4"><font color="#000000">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Jabatan&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;<?= $data_sijk[0]->jabatan ?></font></td>
                        	</tr>
                        	<tr>
                        		<td colspan="4"><font color="white">i </font></td>
                        	</tr>
                        	<tr>
                                <td></td>
                        		<td colspan="5"><font color="#000000">Mengajukan permohonan cuti karena : &nbsp; <?= $data_sijk[0]->alasan ?>. &nbsp;
                        		<br>Dengan ini saya memohon cuti selama &nbsp;&nbsp; <?= $data_sijk[0]->total ?> &nbsp;&nbsp; hari, mulai tanggal &nbsp;&nbsp; <?= date('d-m-Y',strtotime($data_sijk[0]->tgl_awal)) ?> &nbsp;&nbsp; hingga tanggal &nbsp;&nbsp; <?= date('d-m-Y',strtotime($data_sijk[0]->tgl_akhir)) ?>.
                                <br>Selama cuti, pekerjaan saya di-backup oleh : &nbsp; <?= !empty($backup_cuti) ? htmlspecialchars($backup_cuti->nama) . ' (' . htmlspecialchars($backup_cuti->jabatan ?? '-') . ')' : '- (belum tercatat)' ?>.
                                </font></td>
                                <td></td>
                            </tr>
                        	<tr>
                                <td></td>
                        		<td colspan="5"><font color="#000000"><br>Demikian surat permohonan cuti ini saya ajukan, atas perhatian dan cuti yang diberikan saya
                                ucapkan terima kasih. </font><?= $adaPendukung ? '' : '<br><br><br><br>' ?> 
                        		</td>
                                <td></td>
                        	</tr>
                        	<tr>
                        		<td></td>
                        		<td colspan="5" style="text-align:right"><?= $spasi ?><font color="#000000"><?= $data_sijk[0]->kota_pengajuan ?>, <?= date('d-m-Y',strtotime($data_sijk[0]->tgl_Pengajuan)) ?></font></td>
                        	</tr>
                     <tr style="height: 18px;">
                        
						<td style="text-align:center; width:6%;"></td>
						<td style="text-align:center; width:15%;"><font color="#000000">Diajukan Oleh,</font></td>
						<td style="text-align:center; width:6%;"></td>
						<td style="text-align:center; width:15%;" ><font color="#000000">Diverifikasi Oleh,</font></td>
						<td style="text-align:center; width:6%;"></td>
						<td style="text-align:center; width:15%;" ><font color="#000000">Disetujui Oleh,</font></td>
					</tr>
					<tr style="height:60px;">
						<?php
							$img_path 	= "uploads/file_karyawan/ttd/";
							$ttdaju		= $img_path."ttd_".$data_sijk[0]->idPengaju.".png";
							$ttd1 		= $img_path."ttd_notyet2.png";
							$ttd2 		= $img_path."ttd_notyet2.png";
							
							if($data_sijk[0]->ttd_2 == '1'){
								$ttd1 = $img_path."ttd_69.png";
							}else if($data_sijk[0]->ttd_2 == '2'){
								$ttd1 = $img_path."ttd_not.png";
							}
							if($data_sijk[0]->ttd_3 == '1'){
								$ttd2 = $img_path."ttd_33.png";
							}else if($data_sijk[0]->ttd_3 == '2'){
								$ttd2 = $img_path."ttd_not.png";
							}
						?>
						<td style="text-align:center; width:6%;"></td>
						<td style="text-align:center; width:24%;"> <?php echo'<img src="'.$ttdaju.'" height="'.$tinggiTtd.'">';?> </td>
						<td style="text-align:center; width:9%;"></td>
						<td style="text-align:center; width:24%;"><?php echo'<img src="'.$ttd1.'" height="'.$tinggiTtd.'">';?></td>
						<td style="text-align:center; width:9%;"></td>
						<td style="text-align:center; width:25%;"><?php echo'<img src="'.$ttd2.'" height="'.$tinggiTtd.'">';?></td>
					</tr>
					<tr>
                        <td style="text-align:center; "></td>
						<td style="text-align:center; "><font color="#000000"><?= $data_sijk[0]->pengaju ?><hr></hr></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; "><font color="#000000">Dian Melati Amelia<hr></hr></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; "><font color="#000000">Yolanda Pratiwi<hr></hr></font></td>
					</tr>
					<tr>
                        <td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_sijk[0]->jabatan ?></i></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i>HR & Legal Officer</i></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i>General Manager</i></font></td>
					</tr>
					<?php if ($adaPendukung): ?>
					<?php
						// Tanda tangan backup dan atasan; tulis "Disetujui" bila file tanda tangannya belum ada
						$ttdPendukung = function ($id, $setuju) use ($img_path, $tinggiTtd) {
							$file = $img_path . ($setuju ? 'ttd_' . (int)$id : 'ttd_notyet2') . '.png';
							if ($setuju && !is_file(FCPATH . $file)) {
								return '<font color="#000000"><b>Disetujui</b></font>';
							}
							return '<img src="' . $file . '" height="' . $tinggiTtd . '">';
						};
						$adaBackup = !empty($data_sijk[0]->id_backup) && !empty($backup_cuti);
						$adaAtasan = !empty($atasan_cuti);
					?>
					<tr>
						<td></td>
						<td style="text-align:center;"><font color="#000000"><br><?= $adaBackup ? 'Penerima Backup Pekerjaan,' : '' ?></font></td>
						<td colspan="3"></td>
						<td style="text-align:center;"><font color="#000000"><br><?= $adaAtasan ? 'Mengetahui (Atasan),' : '' ?></font></td>
					</tr>
					<tr style="height:60px;">
						<td></td>
						<td style="text-align:center;"><?= $adaBackup ? $ttdPendukung($data_sijk[0]->id_backup, !empty($data_sijk[0]->ttd_backup)) : '' ?></td>
						<td colspan="3"></td>
						<td style="text-align:center;"><?= $adaAtasan ? $ttdPendukung($data_sijk[0]->id_atasan, !empty($data_sijk[0]->ttd_atasan)) : '' ?></td>
					</tr>
					<tr>
						<td></td>
						<td style="text-align:center;"><font color="#000000"><?= $adaBackup ? htmlspecialchars($backup_cuti->nama) . '<hr></hr>' : '' ?></font></td>
						<td colspan="3"></td>
						<td style="text-align:center;"><font color="#000000"><?= $adaAtasan ? htmlspecialchars($atasan_cuti->nama) . '<hr></hr>' : '' ?></font></td>
					</tr>
					<tr>
						<td></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $adaBackup ? htmlspecialchars($backup_cuti->jabatan ?? '-') : '' ?></i></font></td>
						<td colspan="3"></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $adaAtasan ? htmlspecialchars($atasan_cuti->jabatan ?? '-') : '' ?></i></font></td>
					</tr>
					<?php endif; ?>
                    <tr>
                        <td></td>
                        <td colspan="4" style="text-align:left;" ><font color="#000000"><?= $spasi ?: '<br>' ?>
                        <b>PERSETUJUAN: DISETUJUI / DITOLAK</b><br>
                        Ketentuan Cuti Tahunan :<br>
                        1. Surat permohonan cuti dikirimkan paling lambat 1 minggu sebelum tanggal cuti.<br>
                        2. LLama cuti diajukan maksimal 2 hari. <br>
                        3. Waktu cuti tidak boleh bersamaan dengan karyawan pada 1 divisi<br>
                        4. Cuti tahunan dapat diajukan dengan syarat masa kerja telah 1 tahun setelah masa magang.<br>
                        5. Jika cuti/libur tidak sesuai dengan ketentuan maka akan diberikan sanksi.<br><br>
                        <u>Tembusan</u> :<br>
                        <i>1. Presiden Director</i><br>
                        <i>2. Director</i><br>
                        <i>3. Arsip</i><br>
                            </font>
                         </td>
                    </tr>


                 </tbody>
			</table>

    </div>
</section>
<!-- PENUTUP TABEL SURAT TUGAS -->
        </div>
         <!-- Pita bawah dipasang lewat SetHTMLFooter di _renderIzinCutiPdf supaya selalu di dasar halaman -->
    </section>
</body>

</html>