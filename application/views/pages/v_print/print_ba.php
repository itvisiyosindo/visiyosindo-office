<!doctype html>
<html class="modern fixed has-top-menu has-left-sidebar-half" data-style-switcher-options="{'changeLogo': false}">

<head>
    <base href="<?= base_url() ?>">
    <!-- Basic -->
    <meta charset="UTF-8">

    <title> Berita Acara | <?= $this->config->item('apps_name') ?></title>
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
                                <td colspan="9" style="text-align:center; font-size:15px; font-weight:bold;"><br>
                        	        <font color="#000000"><u>BERITA ACARA</u><br></font> 
                        	        <font color="#000000"><u>LAPORAN, VERIFIKASI DAN PERSETUJUAN</u></font> 
                        		</td>
                            </tr>
                            <tr>
                        		<td colspan="9" style="text-align:center; font-size:15px;">
                        	        <font color="#000000"> No : <?= $data_ba[0]->kode_ba ?> </font> <br><br>
                        		</td>
                        	</tr>
                        	<tr>
                        		<td colspan="9" style="text-align:center; font-size:12px; font-weight:bold;"></td>
                        	</tr>
                        	<tr>
                        		<td colspan="9"><font color="white">i</font></td>
                        	</tr>
                        	<tr>
                                <font color='#ffffff'>
                                    <?= 
                                        $tanggal		= strtotime($data_ba[0]->tanggal);
                                        $hari 	= date("D", $tanggal);
                                        $tgl 	= date("d", $tanggal);
                                        $bln 	= date("m", $tanggal);
                                        $thn 	= date("Y", $tanggal);
                                        switch($hari){
                                            case 'Sun':
                                                $hari = "Minggu";
                                            break;
                                            case 'Mon':         
                                                $hari = "Senin";
                                            break;
                                            case 'Tue':
                                                $hari = "Selasa";
                                            break;
                                            case 'Wed':
                                                $hari = "Rabu";
                                            break;
                                            case 'Thu':
                                                $hari = "Kamis";
                                            break;
                                            case 'Fri':
                                                $hari = "Jumat";
                                            break;
                                            case 'Sat':
                                                $hari = "Sabtu";
                                            break;									
                                        }
                                    ?>
                                </font>	
                                <td></td>
                        		<td colspan="9"><font color="#000000"><br>	Pada hari ini &nbsp;&nbsp; <u><?= $hari ?></u> &nbsp;&nbsp; Tanggal &nbsp;&nbsp; <u><?= $tgl ?></u> &nbsp;&nbsp; Bulan &nbsp;&nbsp; <u><?= $bln ?></u> &nbsp;&nbsp; Tahun &nbsp;&nbsp; <u><?= $thn ?></u> .
                                </td>
                                <td></td>
                        	</tr>
                            <tr>
                                <td></td>
                        		<td colspan="9" style="font-weight:bold;"><font color="#000000"><br><br> Telah dilakukan penelitian dan analisis terhadap : 
                                </td>
                                <td></td>
                        	</tr>
                            <tr>
                                <td></td>
                        		<td colspan="9"><font color="#000000"><br>	<?= $data_ba[0]->analisis ?> . 
                                </td>
                                <td></td>
                        	</tr>
                            <tr>
                                <td></td>
                        		<td colspan="9" style="font-weight:bold;"><font color="#000000"><br><br> Hasil Sementara : 
                                </td>
                                <td></td>
                        	</tr>
                            <tr>
                                <td></td>
                        		<td colspan="9"><font color="#000000"><br>	<?= $data_ba[0]->hasil ?> . 
                                </td>
                                <td></td>
                        	</tr>
                            <tr>
                                <td></td>
                        		<td colspan="9" style="font-weight:bold;"><font color="#000000"><br><br> Saran, masukan, arahan dan penanganan : 
                                </td>
                                <td></td>
                        	</tr>
                            <tr>
                                <td></td>
                        		<td colspan="9"><font color="#000000"><br>	<?= $data_ba[0]->penanganan ?> . 
                                </td>
                                <td></td>
                        	</tr>
                            <tr>
                                <td></td>
                        		<td colspan="9"><font color="#000000"><br>	Demikian berita acara ini dibuat, agar dapat digunakan sebagaimana mestinya. Atas perhatian dan kerjasamanya diucapkan terimakasih. 
                                </td>
                                <td></td>
                        	</tr>
                        	<tr>
                        		<td></td>
                        		<td colspan="9" style="text-align:right"><br><br></td>
                        	</tr>

                        <?php
							$img_path 	= "uploads/file_karyawan/ttd/";
							$ttdaju		= img_to_base64($img_path."ttd_".$data_ba[0]->idPengaju.".png");
							$ttd1 		= img_to_base64($img_path."ttd_notyet2.png");
							$ttd2 		= img_to_base64($img_path."ttd_notyet2.png");
							$ttd3 		= img_to_base64($img_path."ttd_notyet2.png");
							
							if($data_ba[0]->ttd_diketahui == '1'){
								$ttd1 = img_to_base64($img_path."ttd_".$data_ba[0]->id_diketahui.".png");
							}else if($data_ba[0]->ttd_diketahui == '2'){
								$ttd1 = img_to_base64($img_path."ttd_not.png");
							}
							if($data_ba[0]->ttd_disetujui == '1'){
								$ttd2 = img_to_base64($img_path."ttd_".$data_ba[0]->id_disetujui.".png");
							}else if($data_ba[0]->ttd_disetujui == '2'){
								$ttd2 = img_to_base64($img_path."ttd_not.png");
							}
                            if($data_ba[0]->ttd_dir == '1'){
								$ttd3 = img_to_base64($img_path."ttd_".$data_ba[0]->id_dir.".png");
							}else if($data_ba[0]->ttd_dir == '2'){
								$ttd3 = img_to_base64($img_path."ttd_not.png");
							}

							$ttd4 = img_to_base64($img_path."ttd_notyet2.png");
							if(!empty($data_ba[0]->ttd_dir2) && $data_ba[0]->ttd_dir2 == '1'){
								$ttd4 = img_to_base64($img_path."ttd_54.png");
							}else if(!empty($data_ba[0]->ttd_dir2) && $data_ba[0]->ttd_dir2 == '2'){
								$ttd4 = img_to_base64($img_path."ttd_not.png");
							}

							$ttd_diketahui2 = img_to_base64($img_path."ttd_notyet2.png");
							if(!empty($data_ba[0]->ttd_diketahui2) && $data_ba[0]->ttd_diketahui2 == '1'){
								$ttd_diketahui2 = img_to_base64($img_path."ttd_".$data_ba[0]->id_diketahui2.".png");
							}else if(!empty($data_ba[0]->ttd_diketahui2) && $data_ba[0]->ttd_diketahui2 == '2'){
								$ttd_diketahui2 = img_to_base64($img_path."ttd_not.png");
							}

							$is_ba_728 = in_array((int)$data_ba[0]->id_ba, [728, 755]);
							$has_extra_bob_col = ($is_ba_728 && (int)$data_ba[0]->id_dir !== 54);
							$nama_dir_display = $data_ba[0]->nama_dir;
							if ((int)$data_ba[0]->id_dir === 54 && (empty($nama_dir_display) || stripos($nama_dir_display, 'kantor pusat') !== false)) {
								$nama_dir_display = 'Bob Ariyos';
							}
							$jabatan_dir_display = !empty($data_ba[0]->jabatan_dir) ? $data_ba[0]->jabatan_dir : ((int)$data_ba[0]->id_dir === 54 ? 'Director' : '');

                            if($data_ba[0]->idPengaju==72){
								$nmpengaju= "Syarifah Annisa Andira Alhabsyi";
							  }else{
								$nmpengaju= $data_ba[0]->pengaju;
							  }

                            if($data_ba[0]->id_diketahui==58){
								$diketahui= GA_USER_NAME;
							  }else{
								$diketahui= $data_ba[0]->nama_diketahui;
							  }
					
							  if($data_ba[0]->id_disetujui==58){
								$disetujui= GA_USER_NAME;
							  }else{
								$disetujui= $data_ba[0]->nama_disetujui;
							  }


                            if ($is_ba_728 && $has_extra_bob_col) {
                                if ((int)$data_ba[0]->id_diketahui === 1) {
                        ?>
                    <tr style="height: 18px;">
                        <td style="text-align:center; width:2%;"></td>
                        <td style="text-align:center; width:22%;"><font color="#000000">Diajukan Oleh,</font></td>
                        <td style="text-align:center; width:3%;"></td>
                        <td style="text-align:center; width:22%;"><font color="#000000">Disetujui Oleh,</font></td>
                        <td style="text-align:center; width:3%;"></td>
                        <td style="text-align:center; width:22%;"><font color="#000000">Disetujui Oleh,</font></td>
                        <td style="text-align:center; width:3%;"></td>
                        <td style="text-align:center; width:22%;"><font color="#000000">Disetujui Oleh,</font></td>
                    </tr>
                    <tr style="height:60px;">
                        <td></td>
                        <td style="text-align:center;"><img src="<?= $ttdaju ?>" height="70"></td>
                        <td></td>
                        <td style="text-align:center;"><img src="<?= $ttd2 ?>" height="70"></td>
                        <td></td>
                        <td style="text-align:center;"><img src="<?= $ttd3 ?>" height="70"></td>
                        <td></td>
                        <td style="text-align:center;"><img src="<?= $ttd4 ?>" height="70"></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td style="text-align:center;"><font color="#000000"><?= $nmpengaju ?><hr></hr></font></td>
                        <td></td>
                        <td style="text-align:center;"><font color="#000000"><?= $disetujui ?><hr></hr></font></td>
                        <td></td>
                        <td style="text-align:center;"><font color="#000000"><?= $nama_dir_display ?><hr></hr></font></td>
                        <td></td>
                        <td style="text-align:center;"><font color="#000000">Bob Ariyos<hr></hr></font></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan ?></i></font></td>
                        <td></td>
                        <td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan_disetujui ?></i></font></td>
                        <td></td>
                        <td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $jabatan_dir_display ?></i></font></td>
                        <td></td>
                        <td style="text-align:center; vertical-align:top;"><font color="#000000"><i>Director</i></font></td>
                    </tr>
                                <?php } else { ?>
                    <tr style="height: 18px;">
                        <td style="text-align:center; width:1%;"></td>
                        <td style="text-align:center; width:18%;"><font color="#000000">Diajukan Oleh,</font></td>
                        <td style="text-align:center; width:2%;"></td>
                        <td style="text-align:center; width:18%;"><font color="#000000">Diverifikasi Oleh,</font></td>
                        <td style="text-align:center; width:2%;"></td>
                        <td style="text-align:center; width:18%;"><font color="#000000">Disetujui Oleh,</font></td>
                        <td style="text-align:center; width:2%;"></td>
                        <td style="text-align:center; width:18%;"><font color="#000000">Disetujui Oleh,</font></td>
                        <td style="text-align:center; width:19%;"><font color="#000000">Disetujui Oleh,</font></td>
                    </tr>
                    <tr style="height:60px;">
                        <td></td>
                        <td style="text-align:center;"><img src="<?= $ttdaju ?>" height="65"></td>
                        <td></td>
                        <td style="text-align:center;"><img src="<?= $ttd1 ?>" height="65"></td>
                        <td></td>
                        <td style="text-align:center;"><img src="<?= $ttd2 ?>" height="65"></td>
                        <td></td>
                        <td style="text-align:center;"><img src="<?= $ttd3 ?>" height="65"></td>
                        <td style="text-align:center;"><img src="<?= $ttd4 ?>" height="65"></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td style="text-align:center;"><font color="#000000"><?= $nmpengaju ?><hr></hr></font></td>
                        <td></td>
                        <td style="text-align:center;"><font color="#000000"><?= $diketahui ?><hr></hr></font></td>
                        <td></td>
                        <td style="text-align:center;"><font color="#000000"><?= $disetujui ?><hr></hr></font></td>
                        <td></td>
                        <td style="text-align:center;"><font color="#000000"><?= $nama_dir_display ?><hr></hr></font></td>
                        <td style="text-align:center;"><font color="#000000">Bob Ariyos<hr></hr></font></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan ?></i></font></td>
                        <td></td>
                        <td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan_diketahui ?></i></font></td>
                        <td></td>
                        <td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan_disetujui ?></i></font></td>
                        <td></td>
                        <td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $jabatan_dir_display ?></i></font></td>
                        <td style="text-align:center; vertical-align:top;"><font color="#000000"><i>Director</i></font></td>
                    </tr>
                                <?php } ?>
                            <?php } else if ($is_ba_728 && (int)$data_ba[0]->id_diketahui === 1) { ?>
                    <tr style="height: 18px;">
                        <td style="text-align:center; width:4%;"></td>
                        <td style="text-align:center; width:26%;"><font color="#000000">Diajukan Oleh,</font></td>
                        <td style="text-align:center; width:6%;"></td>
                        <td style="text-align:center; width:26%;"><font color="#000000">Disetujui Oleh,</font></td>
                        <td style="text-align:center; width:6%;"></td>
                        <td style="text-align:center; width:26%;"><font color="#000000">Disetujui Oleh,</font></td>
                    </tr>
                    <tr style="height:60px;">
                        <td></td>
                        <td style="text-align:center;"><img src="<?= $ttdaju ?>" height="70"></td>
                        <td></td>
                        <td style="text-align:center;"><img src="<?= $ttd2 ?>" height="70"></td>
                        <td></td>
                        <td style="text-align:center;"><img src="<?= $ttd3 ?>" height="70"></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td style="text-align:center;"><font color="#000000"><?= $nmpengaju ?><hr></hr></font></td>
                        <td></td>
                        <td style="text-align:center;"><font color="#000000"><?= $disetujui ?><hr></hr></font></td>
                        <td></td>
                        <td style="text-align:center;"><font color="#000000"><?= $nama_dir_display ?><hr></hr></font></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan ?></i></font></td>
                        <td></td>
                        <td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan_disetujui ?></i></font></td>
                        <td></td>
                        <td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $jabatan_dir_display ?></i></font></td>
                    </tr>
                            <?php } else if($data_ba[0]->status_dir==1){
							$hasBothDiketahui = (!empty($data_ba[0]->id_diketahui) && (int)$data_ba[0]->id_diketahui !== 1 && !empty($data_ba[0]->id_diketahui2));
							$singleDiketahuiTtd  = (!empty($data_ba[0]->id_diketahui) && (int)$data_ba[0]->id_diketahui !== 1) ? $ttd1 : $ttd_diketahui2;
							$singleDiketahuiNama = (!empty($data_ba[0]->id_diketahui) && (int)$data_ba[0]->id_diketahui !== 1) ? $diketahui : $data_ba[0]->nama_diketahui2;
							$singleDiketahuiJbt  = (!empty($data_ba[0]->id_diketahui) && (int)$data_ba[0]->id_diketahui !== 1) ? $data_ba[0]->jabatan_diketahui : $data_ba[0]->jabatan_diketahui2;
							if ($hasBothDiketahui) {
						?>
                    <tr style="height: 18px;">
						<td style="text-align:center; width:18%;"><font color="#000000">Diajukan Oleh,</font></td>
						<td style="text-align:center; width:2%;"></td>
						<td style="text-align:center; width:18%;"><font color="#000000">Diketahui Oleh,</font></td>
						<td style="text-align:center; width:2%;"></td>
						<td style="text-align:center; width:18%;"><font color="#000000">Diketahui Oleh,</font></td>
						<td style="text-align:center; width:2%;"></td>
						<td style="text-align:center; width:18%;"><font color="#000000">Disetujui Oleh,</font></td>
						<td style="text-align:center; width:2%;"></td>
						<td style="text-align:center; width:20%;"><font color="#000000">Disetujui Oleh,</font></td>
					</tr>
					<tr style="height:60px;">
						<td style="text-align:center;"><?php echo'<img src="'.$ttdaju.'" height="70">';?></td>
						<td></td>
						<td style="text-align:center;"><?php echo'<img src="'.$ttd1.'" height="70">';?></td>
						<td></td>
						<td style="text-align:center;"><?php echo'<img src="'.$ttd_diketahui2.'" height="70">';?></td>
						<td></td>
						<td style="text-align:center;"><?php echo'<img src="'.$ttd2.'" height="70">';?></td>
						<td></td>
						<td style="text-align:center;"><?php echo'<img src="'.$ttd3.'" height="70">';?></td>
					</tr>
					<tr>
						<td style="text-align:center;"><font color="#000000"><?= $nmpengaju ?><hr></hr></font></td>
						<td></td>
						<td style="text-align:center;"><font color="#000000"><?= $diketahui ?><hr></hr></font></td>
						<td></td>
						<td style="text-align:center;"><font color="#000000"><?= $data_ba[0]->nama_diketahui2 ?><hr></hr></font></td>
						<td></td>
						<td style="text-align:center;"><font color="#000000"><?= $disetujui ?><hr></hr></font></td>
						<td></td>
						<td style="text-align:center;"><font color="#000000"><?= $nama_dir_display ?><hr></hr></font></td>
					</tr>
					<tr>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan ?></i></font></td>
						<td></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan_diketahui ?></i></font></td>
						<td></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan_diketahui2 ?></i></font></td>
						<td></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan_disetujui ?></i></font></td>
						<td></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $jabatan_dir_display ?></i></font></td>
					</tr>
						<?php } else { ?>
                    <tr style="height: 18px;">
						<td style="text-align:center; width:3%;"></td>
						<td style="text-align:center; width:20%;"><font color="#000000">Diajukan Oleh,</font></td>
						<td style="text-align:center; width:3%;"></td>
						<td style="text-align:<?= $is_ba_728 ? 'center' : 'right' ?>; width:<?= $is_ba_728 ? '25%' : '3%' ?>;"><font color="#000000"><?= $is_ba_728 ? 'Diverifikasi Oleh,' : 'Diverifikasi' ?></font></td>
						<td style="text-align:left; width:3%;"><font color="#000000"><?= $is_ba_728 ? '' : 'Oleh,' ?></font></td>
						<td style="text-align:center; width:20%;"><font color="#000000"><?= $is_ba_728 ? 'Disetujui Oleh,' : '' ?></font></td>
						<td style="text-align:center; width:3%;"></td>
						<td style="text-align:center; width:20%;" ><font color="#000000">Disetujui Oleh,</font></td>
					</tr>
					<tr style="height:60px;">
						<td style="text-align:center; width:3%;"></td>
						<td style="text-align:center; width:20%;"> <?php echo'<img src="'.$ttdaju.'" height="70">';?> </td>
						<td style="text-align:center; width:3%;"></td>
						<td style="text-align:center; width:25%;"><?php echo'<img src="'.$singleDiketahuiTtd.'" height="70">';?></td>
						<td style="text-align:center; width:5%;"></td>
						<td style="text-align:center; width:20%;"><?php echo'<img src="'.$ttd2.'" height="70">';?></td>
						<td style="text-align:center; width:3%;"></td>
						<td style="text-align:center; width:20%;"><?php echo'<img src="'.$ttd3.'" height="70">';?></td>
					</tr>
					<tr>
                        <td style="text-align:center; "></td>
						<td style="text-align:center; "><font color="#000000"><?= $nmpengaju ?><hr></hr></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; "><font color="#000000"><?= $singleDiketahuiNama ?><hr></hr></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; "><font color="#000000"><?= $disetujui ?><hr></hr></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; "><font color="#000000"><?= $nama_dir_display ?><hr></hr></font></td>
					</tr>
					<tr>
                        <td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan ?></i></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $singleDiketahuiJbt ?></i></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan_disetujui ?></i></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $jabatan_dir_display ?></i></font></td>
					</tr>
						<?php } ?>

                    <?php }else{ ?>
                        
					<?php if($data_ba[0]->id_diketahui==1){ ?>
                        <tr style="height: 18px;">
						<td style="text-align:center; width:6%;"></td>
						<td style="text-align:center; width:15%;"><font color="#000000">Diajukan Oleh,</font></td>
						<td style="text-align:center; width:6%;"></td>
						<td style="text-align:center; width:15%;" ></td>
						<td style="text-align:center; width:6%;"></td>
						<td style="text-align:center; width:15%;" ><font color="#000000">Disetujui Oleh,</font></td>
					</tr>
					<tr style="height:60px;">
						<td style="text-align:center; width:6%;"></td>
						<td style="text-align:center; width:24%;"> <?php echo'<img src="'.$ttdaju.'" height="70">';?> </td>
						<td style="text-align:center; width:9%;"></td>
						<td style="text-align:center; width:24%;"></td>
						<td style="text-align:center; width:9%;"></td>
						<td style="text-align:center; width:25%;"><?php echo'<img src="'.$ttd2.'" height="70">';?></td>
					</tr>
					<tr>
                        <td style="text-align:center; "></td>
						<td style="text-align:center; "><font color="#000000"><?= $nmpengaju ?><hr></hr></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; "></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; "><font color="#000000"><?= $disetujui ?><hr></hr></font></td>
					</tr>
					<tr>
                        <td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan ?></i></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"></i></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan_disetujui ?></i></font></td>
					</tr>
                    <?php }else{ ?>
                    <tr style="height: 18px;">
						<td style="text-align:center; width:6%;"></td>
						<td style="text-align:center; width:15%;"><font color="#000000">Diajukan Oleh,</font></td>
						<td style="text-align:center; width:6%;"></td>
						<td style="text-align:center; width:15%;" ><font color="#000000">Diverifikasi Oleh,</font></td>
						<td style="text-align:center; width:6%;"></td>
						<td style="text-align:center; width:15%;" ><font color="#000000">Disetujui Oleh,</font></td>
					</tr>
					<tr style="height:60px;">
						<td style="text-align:center; width:6%;"></td>
						<td style="text-align:center; width:24%;"> <?php echo'<img src="'.$ttdaju.'" height="70">';?> </td>
						<td style="text-align:center; width:9%;"></td>
						<td style="text-align:center; width:24%;"><?php echo'<img src="'.$ttd1.'" height="70">';?></td>
						<td style="text-align:center; width:9%;"></td>
						<td style="text-align:center; width:25%;"><?php echo'<img src="'.$ttd2.'" height="70">';?></td>
					</tr>
					<tr>
                        <td style="text-align:center; "></td>
						<td style="text-align:center; "><font color="#000000"><?= $nmpengaju ?><hr></hr></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; "><font color="#000000"><?= $diketahui ?><hr></hr></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; "><font color="#000000"><?= $disetujui ?><hr></hr></font></td>
					</tr>
					<tr>
                        <td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan ?></i></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan_diketahui ?></i></font></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><font color="#000000"><i><?= $data_ba[0]->jabatan_disetujui ?></i></font></td>
					</tr>
                        <?php } ?>
                    

                    <?php } ?>

                    <tr>
                        <td></td>
                        <td colspan="4" style="text-align:left;" ><br><br><font color="#000000"><br><br>
                        <i>Tembusan</i> :<br>
                        <i>1. Presiden Director</i><br>
                        <i>2. Director</i><br>
                        <i>3. Arsip</i><br>
                            </font>
                         </td>
                    </tr>


                 </tbody>
			</table>
			<br>

    </div>
</section>
<!-- PENUTUP TABEL SURAT TUGAS -->
            
            <section role="main" class="content-body content-body-modern" style="padding-top: 0px;">

                <script>
                    window.onload = function() {
                        window.print();
                    }
                </script>
                <!-- end: page -->
            </section>
            <!-- end includes_js.php -->
            <!-- Vendor -->
            <script src="<?= base_url('assets/') ?>vendor/jquery/jquery.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/jquery-cookie/jquery.cookie.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/popper/umd/popper.min.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/bootstrap/js/bootstrap.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/common/common.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/nanoscroller/nanoscroller.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/magnific-popup/jquery.magnific-popup.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/jquery-placeholder/jquery.placeholder.js"></script>

            <!-- Specific Page Vendor -->
            <script src="<?= base_url('assets/') ?>vendor/jquery-ui/jquery-ui.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/jqueryui-touch-punch/jquery.ui.touch-punch.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/jquery-validation/jquery.validate.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/select2/js/select2.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/dropzone/dropzone.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/pnotify/pnotify.custom.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/datatables/media/js/jquery.dataTables.min.js"></script>
            <script src="<?= base_url('assets/') ?>vendor/datatables/media/js/dataTables.bootstrap4.min.js"></script>
            <script src="<?= base_url('assets/') ?>js/global.js"></script>
            <script src="<?= base_url('assets/') ?>js/jquery.mask.min.js"></script>
            <script src="<?= base_url('assets/') ?>js/table2excel.min.js"></script>
            <script src="<?= base_url('assets/') ?>/js/sweetalert2/sweetalert2.min.js"></script>
            <script src="<?= base_url('assets/') ?>/js/chart/chart.min.js"></script>
            <script src="<?= base_url('assets/') ?>/js/ckeditor/ckeditor.js"></script>
            <script src="<?= base_url('assets/') ?>/js/croppie/croppie.js"></script>

            <!--(remove-empty-lines-end)-->
<font color='#000000'>
            <!-- Theme Base, Components and Settings -->
            <script src="<?= base_url('assets/') ?>js/theme.js"></script>


            <!-- Theme Initialization Files -->
            <script src="<?= base_url('assets/') ?>js/theme.init.js"></script>

            <input type="hidden" name="token" value="<?= $this->security->get_csrf_hash() ?>">

            <script>
                let token = $('input[name=token]').val()
                // Maintain Scroll Position
                if (typeof localStorage !== 'undefined') {
                    if (localStorage.getItem('sidebar-left-position') !== null) {
                        var initialPosition = localStorage.getItem('sidebar-left-position'),
                            sidebarLeft = document.querySelector('#sidebar-left .nano-content');

                        sidebarLeft.scrollTop = initialPosition;
                    }
                }
            </script>
        </div>
         <!-- <img src="assets/img/kop_surat_bawah.jpg" alt="Logo" style="width: 100%;" /> -->
         <!-- <div id="footer">
            <img src="assets/img/kop_surat_bawah.jpg" alt="Logo" style="width: 100%;" />
        </div> -->
        <footer>
            <img src="assets/img/kop_surat_bawah.jpg" alt="Logo" style="width: 100%;" />
        </footer>
        <!-- includes_js.php -->
    </section>
</body>

</html>