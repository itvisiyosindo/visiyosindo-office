<?php
$sp = !empty($data_sp[0]) ? $data_sp[0] : null;
if (!$sp) {
	echo '<div class="alert alert-danger">Data Surat Peringatan tidak ditemukan.</div>';
	return;
}

$jenis_raw = strtoupper(trim((string) $sp->jenis_sp));
if (in_array($jenis_raw, array('SP1', '1', 'I', 'PERTAMA', 'SATU'))) {
	$judul_sp  = 'SURAT PERINGATAN PERTAMA (SP1)';
	$inline_sp = 'Surat Peringatan Pertama (SP1)';
} elseif (in_array($jenis_raw, array('SP2', '2', 'II', 'KEDUA', 'DUA'))) {
	$judul_sp  = 'SURAT PERINGATAN KEDUA (SP2)';
	$inline_sp = 'Surat Peringatan Kedua (SP2)';
} elseif (in_array($jenis_raw, array('SP3', '3', 'III', 'KETIGA', 'TIGA'))) {
	$judul_sp  = 'SURAT PERINGATAN KETIGA (SP3)';
	$inline_sp = 'Surat Peringatan Ketiga (SP3)';
} else {
	$suffix    = !empty($sp->jenis_sp) ? ' ' . strtoupper(trim($sp->jenis_sp)) : '';
	$judul_sp  = 'SURAT PERINGATAN' . $suffix;
	$inline_sp = 'Surat Peringatan' . (!empty($sp->jenis_sp) ? ' ' . trim($sp->jenis_sp) : '');
}

$is_legacy = (empty($sp->pasal_pelanggaran) && empty($sp->tgl_mulai) && (!empty($sp->cara) || !empty($sp->sanksi) || (int) $sp->id <= 121));

$fmt_date = function ($val) {
	if (empty($val) || $val === '0000-00-00') return '-';
	return indo_dates($val);
};

$nama_karyawan = !empty($sp->namasp) ? $sp->namasp : (string) $sp->nama;
$nik_karyawan  = !empty($sp->nik_karyawan) ? $sp->nik_karyawan : (!empty($sp->no_pegawai_sp) ? $sp->no_pegawai_sp : (!empty($sp->nik_sp) ? $sp->nik_sp : '-'));
$jabatan_kyw   = !empty($sp->jabatan1) ? $sp->jabatan1 : (!empty($sp->jabatansp) ? $sp->jabatansp : '-');
$departemen    = !empty($sp->departemen) ? $sp->departemen : (!empty($sp->divisi_sp) ? $sp->divisi_sp : '-');
$tempat_terbit = !empty($sp->tempat_terbit) ? $sp->tempat_terbit : 'Pekanbaru';
$tgl_surat_str = $fmt_date($sp->tgl_pengajuan);
$tgl_eval_str  = $fmt_date($sp->tgl_evaluasi);
$tgl_salah_str = $fmt_date($sp->tgl_salah);
$tgl_mulai_str = !empty($sp->tgl_mulai) && $sp->tgl_mulai !== '0000-00-00' ? $fmt_date($sp->tgl_mulai) : $tgl_surat_str;
$tgl_akhir_str = !empty($sp->tgl_berakhir) && $sp->tgl_berakhir !== '0000-00-00' ? $fmt_date($sp->tgl_berakhir) : '-';
$tgl_terima_str = !empty($sp->tgl_penerimaan) && $sp->tgl_penerimaan !== '0000-00-00' ? $fmt_date($sp->tgl_penerimaan) : '';

$img_path = 'uploads/file_karyawan/ttd/';
$ttd3     = $img_path . 'ttd_notyet2.png';
if ($sp->id > 65) {
	$defaultId  = !empty($masternotifikasi[0]->disetujui1) ? $masternotifikasi[0]->disetujui1 : '744';
	$defaultNm  = !empty($masternotifikasi[0]->namad1) ? $masternotifikasi[0]->namad1 : 'Dian Melati Amelia';
	$defaultJbt = !empty($masternotifikasi[0]->jabatand1) ? $masternotifikasi[0]->jabatand1 : 'HR & Legal Officer';
} else {
	$defaultId  = !empty($masternotifikasi[0]->verifikasi1) ? $masternotifikasi[0]->verifikasi1 : '33';
	$defaultNm  = !empty($masternotifikasi[0]->namav1) ? $masternotifikasi[0]->namav1 : 'Yolanda Pratiwi';
	$defaultJbt = !empty($masternotifikasi[0]->jabatanv1) ? $masternotifikasi[0]->jabatanv1 : 'General Manager';
}
$idTTD      = !empty($penandatangan_id) ? (string) $penandatangan_id : (string) $defaultId;
$namaTTD    = !empty($sp->nama_penandatangan) ? $sp->nama_penandatangan : $defaultNm;
$jabatanTTD = !empty($sp->jabatan_penandatangan) ? $sp->jabatan_penandatangan : $defaultJbt;

$has_ttd3_img = true;
if ($sp->ttd_3 == '1') {
	if (file_exists(FCPATH . $img_path . 'ttd_' . $idTTD . '_cap.png')) {
		$ttd3 = $img_path . 'ttd_' . $idTTD . '_cap.png';
	} elseif (file_exists(FCPATH . $img_path . 'ttd_' . $idTTD . '.png')) {
		$ttd3 = $img_path . 'ttd_' . $idTTD . '.png';
	} else {
		$has_ttd3_img = false;
	}
} else if ($sp->ttd_3 == '2') {
	$ttd3 = $img_path . 'ttd_not.png';
}

$ttd_penerima_done = !empty($sp->ttd_penerima);
$ttd_penerima_rel  = $img_path . 'ttd_' . $sp->nama . '.png';
$has_ttd_penerima_img = ($ttd_penerima_done && file_exists(FCPATH . $ttd_penerima_rel));

// Hak akses tombol ACC: Pejabat Penandatangan di surat + akun HRD (69) & Dian (744), serta Karyawan Penerima SP
$curUser           = (string) sessPenggunaId();
$is_penandatangan  = ($curUser !== '' && ($curUser === (string) $idTTD || in_array($curUser, array('69', '744'), true)));
$is_receiver       = ($curUser !== '' && $curUser === (string) $sp->nama);
$ttd3_pending      = ((string) $sp->ttd_3 !== '1' && (string) $sp->ttd_3 !== '2');
$can_hrd_action    = ($is_penandatangan && $ttd3_pending);
$can_receiver_sign = ($is_receiver && (string) $sp->ttd_3 === '1' && !$ttd_penerima_done);
?>

<header class="page-header no-print">
	<h2><i class="icons fas fa-file-signature"></i>&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
		<ol class="breadcrumbs">
			<li><span><?= $page_desc ?></span></li>
		</ol>
	</div>
</header>

<style>
	.sp-status-bar {
		max-width: 210mm;
		margin: 0 auto 14px auto;
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		justify-content: space-between;
		gap: 8px;
		background: #f4f7fb;
		border: 1px solid #d7e3f4;
		border-left: 4px solid #1b56a8;
		border-radius: 6px;
		padding: 10px 16px;
		font-family: 'Calibri', 'Aptos', Arial, sans-serif;
		font-size: 13px;
	}
	.sp-paper {
		max-width: 210mm;
		min-height: 297mm;
		margin: 0 auto 20px auto;
		background: #ffffff;
		color: #1f2937;
		font-family: 'Calibri', 'Aptos', Arial, sans-serif;
		font-size: 14px;
		line-height: 1.55;
		padding: 14mm 18mm 16mm 18mm;
		box-shadow: 0 4px 24px rgba(15, 45, 92, 0.10);
		border-radius: 4px;
		display: flex;
		flex-direction: column;
	}
	.sp-kop img { width: 100%; display: block; }
	.sp-kop-divider { border: 0; border-top: 2.5px solid #1b56a8; margin: 6px 0 2px 0; }
	.sp-kop-divider-thin { border: 0; border-top: 1px solid #7aa3d8; margin: 0 0 14px 0; }
	.sp-header-title { text-align: center; margin-bottom: 16px; }
	.sp-header-title h1 {
		font-family: 'Calibri', 'Aptos', Arial, sans-serif;
		font-size: 18px;
		font-weight: 700;
		letter-spacing: 0.8px;
		color: #0f3d7a;
		margin: 0 0 4px 0;
		text-transform: uppercase;
	}
	.sp-title-accent { width: 72px; height: 2.5px; background: #1b56a8; margin: 4px auto 6px auto; }
	.sp-nomor { font-size: 13.5px; font-weight: 600; color: #374151; }
	.sp-tujuan-label { font-weight: 600; color: #111827; margin-bottom: 6px; }
	.sp-identity-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
	.sp-identity-table td { padding: 2.5px 4px; vertical-align: top; }
	.sp-identity-table td.sp-id-label { width: 170px; color: #374151; font-weight: 600; }
	.sp-identity-table td.sp-id-sep { width: 14px; text-align: center; }
	.sp-paragraph { text-align: justify; margin-bottom: 12px; color: #1f2937; }
	.sp-section { margin-bottom: 14px; }
	.sp-section-heading {
		font-size: 13px;
		font-weight: 700;
		letter-spacing: 0.5px;
		color: #0f3d7a;
		text-transform: uppercase;
		border-bottom: 1px solid #d7e3f4;
		padding-bottom: 3px;
		margin-bottom: 8px;
	}
	.sp-detail-block {
		padding-left: 12px;
		border-left: 2.5px solid #d7e3f4;
		margin-top: 4px;
		color: #111827;
		text-align: justify;
	}
	.sp-date-place { text-align: right; margin: 16px 0 12px 0; }
	.sp-sign-grid { width: 100%; border-collapse: collapse; margin: 6px 0 16px 0; }
	.sp-sign-grid td { width: 50%; vertical-align: top; text-align: center; padding: 0 14px; }
	.sp-sign-role { font-size: 12.5px; font-weight: 700; letter-spacing: 0.5px; color: #0f3d7a; text-transform: uppercase; margin-bottom: 2px; }
	.sp-sign-org { font-size: 13px; color: #374151; margin-bottom: 4px; }
	.sp-sign-space { height: 78px; display: flex; align-items: center; justify-content: center; }
	.sp-sign-badge {
		border: 1px solid #1b56a8;
		background: #eef5ff;
		color: #0f3d7a;
		border-radius: 4px;
		padding: 6px 12px;
		font-size: 11px;
		line-height: 1.35;
	}
	.sp-sign-name { font-weight: 700; color: #111827; border-bottom: 1px solid #374151; display: inline-block; min-width: 180px; padding-bottom: 2px; }
	.sp-sign-title { font-size: 13px; color: #4b5563; margin-top: 2px; }
	.sp-sign-note { font-size: 11px; font-style: italic; color: #6b7280; line-height: 1.35; margin-top: 8px; }
	.sp-tembusan { margin: 6px 0 16px 0; font-size: 12.5px; color: #374151; }
	.sp-tembusan-title { font-weight: 700; color: #0f3d7a; margin-bottom: 3px; }
	.sp-tembusan ol { margin: 0; padding-left: 18px; }
	.sp-tembusan li { margin-bottom: 2px; }
	.sp-doc-footer {
		margin-top: auto;
		padding-top: 8px;
		border-top: 1.5px solid #1b56a8;
		display: flex;
		justify-content: space-between;
		align-items: center;
		font-size: 11px;
		color: #6b7280;
	}
	.sp-actions {
		max-width: 210mm;
		margin: 0 auto 30px auto;
		display: flex;
		justify-content: space-between;
		align-items: center;
		flex-wrap: wrap;
		gap: 8px;
	}
	@media print {
		.no-print, .header, .sidebar-left, .page-header, .sp-status-bar, .sp-actions {
			display: none !important;
		}
		body, html, .content-body {
			background: #ffffff !important;
			margin: 0 !important;
			padding: 0 !important;
		}
		.sp-paper {
			box-shadow: none !important;
			margin: 0 !important;
			padding: 8mm 12mm !important;
			max-width: 100% !important;
			min-height: auto !important;
		}
	}
</style>

<input type="hidden" id="id" value="<?= $sp->id ?>">
<input type="hidden" id="nama" value="<?= htmlspecialchars((string) $sp->nama, ENT_QUOTES, 'UTF-8') ?>">

<!-- STATUS BAR -->
<div class="sp-status-bar no-print">
	<div>
		<strong>Status Dokumen :</strong>
		<?php if ((string) $sp->ttd_3 === '2') : ?>
			<span class="badge badge-danger ml-1">Ditolak HRD</span>
		<?php elseif ((string) $sp->ttd_3 === '1' && $ttd_penerima_done) : ?>
			<span class="badge badge-success ml-1">Disetujui HRD &amp; Diterima Karyawan (<?= htmlspecialchars($tgl_terima_str, ENT_QUOTES, 'UTF-8') ?>)</span>
		<?php elseif ((string) $sp->ttd_3 === '1') : ?>
			<span class="badge badge-info ml-1">Disetujui HRD &mdash; Menunggu TTD Penerima SP</span>
		<?php else : ?>
			<span class="badge badge-warning ml-1">Menunggu Persetujuan HRD</span>
		<?php endif; ?>
		<?php if ($is_legacy) : ?>
			<span class="badge badge-secondary ml-1">Format SP Lama</span>
		<?php endif; ?>
	</div>
	<div>
		<?php if ($can_hrd_action) : ?>
			<button type="button" class="btn btn-sm btn-success btn-approval mr-1" id-sp="<?= encrypt($sp->id) ?>">
				<i class="fas fa-check"></i> ACC Surat
			</button>
			<button type="button" class="btn btn-sm btn-secondary btn-denial" id-sp="<?= encrypt($sp->id) ?>">
				<i class="fas fa-times"></i> Tolak
			</button>
		<?php endif; ?>
		<?php if ($can_receiver_sign) : ?>
			<button type="button" class="btn btn-sm btn-primary btn-ttd-penerima" style="background:#1b56a8; border-color:#1b56a8;" id-sp="<?= encrypt($sp->id) ?>">
				<i class="fas fa-pen-nib"></i> ACC / Tanda Tangani Penerimaan SP
			</button>
		<?php endif; ?>
	</div>
</div>

<div class="sp-paper">
	<!-- 1. KOP SURAT PERUSAHAAN -->
	<div class="sp-kop">
		<img src="<?= base_url('assets/img/kop_baru.jpg') ?>" alt="Kop Surat PT Visi Yosindo Medikal">
		<hr class="sp-kop-divider">
		<hr class="sp-kop-divider-thin">
	</div>

	<!-- 2. JUDUL & 3. NOMOR SURAT -->
	<div class="sp-header-title">
		<h1><?= htmlspecialchars($judul_sp, ENT_QUOTES, 'UTF-8') ?></h1>
		<div class="sp-title-accent"></div>
		<div class="sp-nomor">Nomor : <?= htmlspecialchars((string) $sp->kode, ENT_QUOTES, 'UTF-8') ?></div>
	</div>

	<!-- 4. TUJUAN SURAT & 5. IDENTITAS KARYAWAN -->
	<div class="sp-tujuan-label">Kepada Yth.</div>
	<table class="sp-identity-table">
		<tr>
			<td class="sp-id-label">Nama</td>
			<td class="sp-id-sep">:</td>
			<td><strong><?= htmlspecialchars($nama_karyawan, ENT_QUOTES, 'UTF-8') ?></strong></td>
		</tr>
		<?php if (!$is_legacy || $nik_karyawan !== '-') : ?>
		<tr>
			<td class="sp-id-label">NIK</td>
			<td class="sp-id-sep">:</td>
			<td><?= htmlspecialchars($nik_karyawan, ENT_QUOTES, 'UTF-8') ?></td>
		</tr>
		<?php endif; ?>
		<tr>
			<td class="sp-id-label">Jabatan</td>
			<td class="sp-id-sep">:</td>
			<td><?= htmlspecialchars($jabatan_kyw, ENT_QUOTES, 'UTF-8') ?></td>
		</tr>
		<?php if (!$is_legacy || $departemen !== '-') : ?>
		<tr>
			<td class="sp-id-label">Departemen / Divisi</td>
			<td class="sp-id-sep">:</td>
			<td><?= htmlspecialchars($departemen, ENT_QUOTES, 'UTF-8') ?></td>
		</tr>
		<?php endif; ?>
	</table>

	<?php if ($is_legacy) : ?>
		<!-- FORMAT ARSIP SP LAMA (TIDAK MENGUBAH SUBSTANSI SURAT LAMA) -->
		<p class="sp-paragraph">
			Surat ini dikeluarkan sehubungan dengan evaluasi kinerja per tanggal <strong><?= htmlspecialchars($tgl_eval_str, ENT_QUOTES, 'UTF-8') ?></strong>, Saudara/i melakukan kesalahan pada tanggal <strong><?= htmlspecialchars($tgl_salah_str, ENT_QUOTES, 'UTF-8') ?></strong>, yaitu:
		</p>
		<div class="sp-section">
			<div class="sp-detail-block">
				<strong><?= nl2br(htmlspecialchars((string) $sp->kesalahan, ENT_QUOTES, 'UTF-8')) ?></strong>
			</div>
		</div>
		<?php if (!empty($sp->cara)) : ?>
			<p class="sp-paragraph">
				Bahwasanya hal tersebut Saudara/i lakukan dengan cara <strong><?= htmlspecialchars((string) $sp->cara, ENT_QUOTES, 'UTF-8') ?></strong>.
			</p>
		<?php endif; ?>
		<?php if (!empty($sp->sanksi)) : ?>
			<p class="sp-paragraph" style="margin-bottom: 6px;">
				<?= htmlspecialchars($inline_sp, ENT_QUOTES, 'UTF-8') ?> ini mengakibatkan Saudara/i dikenakan sanksi berupa:
			</p>
			<div class="sp-section">
				<div class="sp-detail-block">
					<strong><?= nl2br(htmlspecialchars((string) $sp->sanksi, ENT_QUOTES, 'UTF-8')) ?></strong>
				</div>
			</div>
		<?php endif; ?>
		<p class="sp-paragraph">
			Dengan diterimanya surat peringatan ini, jika dalam kurun waktu <strong><?= htmlspecialchars(!empty($sp->masa) ? (string) $sp->masa : '-', ENT_QUOTES, 'UTF-8') ?> bulan</strong> / masa SP tidak memperbaiki kesalahannya dan/atau melakukan kesalahan yang sama, maka akan diberikan surat peringatan berikutnya.
		</p>
		<p class="sp-paragraph" style="margin-bottom: 8px;">
			Demikian surat peringatan ini kami sampaikan agar dapat diperhatikan dan menjadi evaluasi diri Saudara/i. Terima kasih.
		</p>
	<?php else : ?>
		<!-- 6. PARAGRAF PEMBUKA -->
		<p class="sp-paragraph">
			Dengan hormat,<br>
			Sehubungan dengan hasil evaluasi disiplin dan kinerja kerja yang dilakukan oleh Manajemen <strong>PT Visi Yosindo Medikal</strong>, dengan ini perusahaan menerbitkan <strong><?= htmlspecialchars($inline_sp, ENT_QUOTES, 'UTF-8') ?></strong> kepada Saudara/i atas pelanggaran terhadap tata tertib dan ketentuan yang berlaku di lingkungan perusahaan dengan rincian sebagai berikut:
		</p>

		<!-- 7. URAIAN PELANGGARAN -->
		<div class="sp-section">
			<div class="sp-section-heading">I. Uraian Pelanggaran</div>
			<div style="margin-bottom: 5px;">
				<strong>Tanggal Kejadian :</strong> <?= htmlspecialchars($tgl_salah_str, ENT_QUOTES, 'UTF-8') ?>
			</div>
			<div class="sp-detail-block">
				<?= nl2br(htmlspecialchars((string) $sp->kesalahan, ENT_QUOTES, 'UTF-8')) ?>
			</div>
		</div>

		<!-- 8. DASAR KETENTUAN YANG DILANGGAR -->
		<?php if (!empty($sp->pasal_pelanggaran) || !empty($sp->judul_ketentuan)) : ?>
		<div class="sp-section">
			<div class="sp-section-heading">II. Dasar Ketentuan yang Dilanggar</div>
			<?php if (!empty($sp->pasal_pelanggaran)) : ?>
				<div class="sp-detail-block">
					<?= nl2br(htmlspecialchars((string) $sp->pasal_pelanggaran, ENT_QUOTES, 'UTF-8')) ?>
				</div>
			<?php endif; ?>
			<?php if (!empty($sp->judul_ketentuan)) : ?>
				<div style="margin-top: 5px;">
					<strong>Ketentuan Peraturan Perusahaan :</strong> <?= htmlspecialchars((string) $sp->judul_ketentuan, ENT_QUOTES, 'UTF-8') ?>
				</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<!-- 9. MASA BERLAKU SURAT PERINGATAN -->
		<div class="sp-section">
			<div class="sp-section-heading"><?= (!empty($sp->pasal_pelanggaran) || !empty($sp->judul_ketentuan)) ? 'III.' : 'II.' ?> Masa Berlaku Surat Peringatan</div>
			<p class="sp-paragraph" style="margin-bottom: 0;">
				Surat Peringatan ini berlaku selama <strong><?= htmlspecialchars(!empty($sp->masa) ? (string) $sp->masa : '-', ENT_QUOTES, 'UTF-8') ?> bulan</strong>, terhitung mulai tanggal <strong><?= htmlspecialchars($tgl_mulai_str, ENT_QUOTES, 'UTF-8') ?></strong><?php if ($tgl_akhir_str !== '-') : ?> sampai dengan tanggal <strong><?= htmlspecialchars($tgl_akhir_str, ENT_QUOTES, 'UTF-8') ?></strong><?php endif; ?>.
			</p>
		</div>

		<!-- 10. PERNYATAAN DAN ARAHAN PERUSAHAAN -->
		<p class="sp-paragraph">
			Melalui surat peringatan ini, perusahaan meminta Saudara/i untuk segera melakukan perbaikan sikap kerja, mematuhi seluruh peraturan perusahaan, serta tidak mengulangi pelanggaran serupa di kemudian hari. Apabila dalam masa berlaku surat peringatan ini Saudara/i tidak menunjukkan perbaikan dan/atau kembali melakukan pelanggaran, maka perusahaan akan menindaklanjuti sesuai ketentuan Peraturan Perusahaan yang berlaku.
		</p>

		<!-- 11. PARAGRAF PENUTUP -->
		<p class="sp-paragraph" style="margin-bottom: 8px;">
			Demikian surat peringatan ini disampaikan untuk menjadi perhatian dan bahan evaluasi diri Saudara/i. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.
		</p>
	<?php endif; ?>

	<!-- 12. TANGGAL DAN TEMPAT PENERBITAN -->
	<div class="sp-date-place">
		<?= htmlspecialchars($tempat_terbit, ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars($tgl_surat_str, ENT_QUOTES, 'UTF-8') ?>
	</div>

	<!-- 13 & 14. BLOK TANDA TANGAN SEIMBANG -->
	<table class="sp-sign-grid">
		<tr>
			<td>
				<div class="sp-sign-role">Pihak Perusahaan</div>
				<div class="sp-sign-org">PT Visi Yosindo Medikal</div>
				<div class="sp-sign-space">
					<?php if ($has_ttd3_img) : ?>
						<img src="<?= base_url($ttd3) ?>" height="72" alt="Tanda Tangan Perusahaan">
					<?php else : ?>
						<div class="sp-sign-badge">
							<strong>Disetujui &amp; Ditandatangani Elektronik</strong><br>
							<span><?= htmlspecialchars($namaTTD, ENT_QUOTES, 'UTF-8') ?></span>
						</div>
					<?php endif; ?>
				</div>
				<div><span class="sp-sign-name"><?= htmlspecialchars($namaTTD, ENT_QUOTES, 'UTF-8') ?></span></div>
				<div class="sp-sign-title"><em><?= htmlspecialchars($jabatanTTD, ENT_QUOTES, 'UTF-8') ?></em></div>
			</td>
			<td>
				<div class="sp-sign-role">Penerima Surat</div>
				<div class="sp-sign-org">Karyawan yang Bersangkutan</div>
				<div class="sp-sign-space">
					<?php if ($has_ttd_penerima_img) : ?>
						<img src="<?= base_url($ttd_penerima_rel) ?>" height="72" alt="Tanda Tangan Penerima">
					<?php elseif ($ttd_penerima_done) : ?>
						<div class="sp-sign-badge">
							<strong>Diterima &amp; Ditandatangani Elektronik</strong><br>
							<span><?= htmlspecialchars($tgl_terima_str, ENT_QUOTES, 'UTF-8') ?></span>
						</div>
					<?php endif; ?>
				</div>
				<div><span class="sp-sign-name"><?= htmlspecialchars($nama_karyawan, ENT_QUOTES, 'UTF-8') ?></span></div>
				<div class="sp-sign-title">
					Tanggal diterima : <?= $ttd_penerima_done && $tgl_terima_str !== '' ? '<strong>' . htmlspecialchars($tgl_terima_str, ENT_QUOTES, 'UTF-8') . '</strong>' : '...... / ...... / ............' ?>
				</div>
				<div class="sp-sign-note">
					* Tanda tangan karyawan merupakan bukti penerimaan surat, bukan otomatis persetujuan atas seluruh isi surat.
				</div>
			</td>
		</tr>
	</table>

	<!-- 15. TEMBUSAN -->
	<div class="sp-tembusan">
		<div class="sp-tembusan-title">Tembusan :</div>
		<ol>
			<li>Direksi</li>
			<li>General Manager</li>
			<?php if (!empty($sp->tembusan)) : ?>
				<li><?= htmlspecialchars((string) $sp->tembusan, ENT_QUOTES, 'UTF-8') ?></li>
			<?php endif; ?>
			<li>Arsip HRD</li>
		</ol>
	</div>

	<!-- 16. FOOTER DOKUMEN -->
	<div class="sp-doc-footer">
		<span><strong>PT Visi Yosindo Medikal</strong> &mdash; Dokumen Resmi HRD</span>
		<span>Klasifikasi: Internal &amp; Rahasia &nbsp;|&nbsp; Kode: FRM-HRD-SP</span>
	</div>
</div>

<div class="sp-actions no-print">
	<button type="button" onclick="goBack()" class="btn btn-secondary">
		<i class="fas fa-arrow-left"></i> Kembali
	</button>
	<div>
		<button type="button" onclick="window.print()" class="btn btn-outline-primary" style="margin-right: 6px;">
			<i class="fas fa-bolt"></i> Cetak Cepat
		</button>
		<a href="surat/print_page/sp/<?= $sp->id ?>" target="_blank" class="btn btn-warning" style="margin-right: 6px;">
			<i class="fas fa-file-pdf"></i> Cetak PDF
		</a>
		<?php if ($can_receiver_sign) : ?>
			<button type="button" class="btn btn-primary btn-ttd-penerima" style="background:#1b56a8; border-color:#1b56a8; margin-right: 6px;" id-sp="<?= encrypt($sp->id) ?>">
				<i class="fas fa-pen-nib"></i> ACC Penerimaan SP
			</button>
		<?php endif; ?>
		<?php if ($can_hrd_action) : ?>
			<button type="button" class="btn btn-secondary btn-denial" style="margin-right: 6px;" id-sp="<?= encrypt($sp->id) ?>">
				<i class="fas fa-times"></i> Tolak
			</button>
			<button type="button" class="btn btn-success btn-approval" id-sp="<?= encrypt($sp->id) ?>">
				<i class="fas fa-check"></i> ACC Surat
			</button>
		<?php endif; ?>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
	$(document).on('click', '.btn-approval', function() {
		const id_sp = $(this).attr('id-sp');
		var nama = $('#nama').val();

		Swal.fire({
			title: 'Setujui Surat Peringatan?',
			text: 'Setelah disetujui, notifikasi akan dikirimkan ke karyawan penerima SP dan pihak terkait.',
			icon: 'question',
			showCancelButton: true,
			confirmButtonText: 'Ya, Setujui',
			cancelButtonText: 'Batal'
		}).then(function(result) {
			if (result.value) {
				$.ajax({
					method: 'POST',
					url: 'surat/ttd_update/sp/1/ttd_3',
					dataType: 'JSON',
					data: {
						id: id_sp,
						nama: nama,
						csrf_token: token
					},
					success: function(resp) {
						handleResponse(resp);
					}
				});
			}
		});
	});

	$(document).on('click', '.btn-denial', function() {
		const id_sp = $(this).attr('id-sp');
		Swal.fire({
			title: 'Tolak Surat Peringatan?',
			icon: 'question',
			showCancelButton: true,
			confirmButtonText: 'Ya, Tolak',
			cancelButtonText: 'Batal'
		}).then(function(result) {
			if (result.value) {
				$.ajax({
					method: 'POST',
					url: 'surat/ttd_update/sp/2/ttd_3',
					dataType: 'JSON',
					data: {
						id: id_sp,
						csrf_token: token
					},
					success: function(resp) {
						handleResponse(resp);
					}
				});
			}
		});
	});

	$(document).on('click', '.btn-ttd-penerima', function() {
		const id_sp = $(this).attr('id-sp');
		Swal.fire({
			title: 'Tanda Tangani Penerimaan SP?',
			text: 'Tanda tangan ini merupakan bukti penerimaan surat peringatan, bukan otomatis persetujuan atas seluruh isi surat. Notifikasi akan dikirimkan ke HRD dan pihak terkait.',
			icon: 'info',
			showCancelButton: true,
			confirmButtonText: 'Ya, Saya Terima & Tandatangani',
			cancelButtonText: 'Batal'
		}).then(function(result) {
			if (result.value) {
				$.ajax({
					method: 'POST',
					url: 'surat/ttd_update/sp/1/ttd_penerima',
					dataType: 'JSON',
					data: {
						id: id_sp,
						csrf_token: token
					},
					success: function(resp) {
						handleResponse(resp);
					}
				});
			}
		});
	});
});

function goBack() {
	window.history.back();
}
</script>
