<?php
$sp = !empty($data_sp[0]) ? $data_sp[0] : null;
if (!$sp) {
	echo '<p>Data Surat Peringatan tidak ditemukan.</p>';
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

$nama_karyawan  = !empty($sp->namasp) ? $sp->namasp : (string) $sp->nama;
$nik_karyawan   = !empty($sp->nik_karyawan) ? $sp->nik_karyawan : (!empty($sp->no_pegawai_sp) ? $sp->no_pegawai_sp : (!empty($sp->nik_sp) ? $sp->nik_sp : '-'));
$jabatan_kyw    = !empty($sp->jabatan1) ? $sp->jabatan1 : (!empty($sp->jabatansp) ? $sp->jabatansp : '-');
$departemen     = !empty($sp->departemen) ? $sp->departemen : (!empty($sp->divisi_sp) ? $sp->divisi_sp : '-');
$tempat_terbit  = !empty($sp->tempat_terbit) ? $sp->tempat_terbit : 'Pekanbaru';
$tgl_surat_str  = $fmt_date($sp->tgl_pengajuan);
$tgl_eval_str   = $fmt_date($sp->tgl_evaluasi);
$tgl_salah_str  = $fmt_date($sp->tgl_salah);
$tgl_mulai_str  = !empty($sp->tgl_mulai) && $sp->tgl_mulai !== '0000-00-00' ? $fmt_date($sp->tgl_mulai) : $tgl_surat_str;
$tgl_akhir_str  = !empty($sp->tgl_berakhir) && $sp->tgl_berakhir !== '0000-00-00' ? $fmt_date($sp->tgl_berakhir) : '-';
$tgl_terima_str = !empty($sp->tgl_penerimaan) && $sp->tgl_penerimaan !== '0000-00-00' ? $fmt_date($sp->tgl_penerimaan) : '';

$defaultId  = !empty($masternotifikasi[0]->disetujui1) ? $masternotifikasi[0]->disetujui1 : '744';
$defaultNm  = !empty($masternotifikasi[0]->namad1) ? $masternotifikasi[0]->namad1 : 'Dian Melati Amelia';
$defaultJbt = !empty($masternotifikasi[0]->jabatand1) ? $masternotifikasi[0]->jabatand1 : 'HR & Legal Officer';

$idTTD      = !empty($penandatangan_id) ? (string) $penandatangan_id : (string) $defaultId;
$namaTTD    = !empty($sp->nama_penandatangan) ? $sp->nama_penandatangan : $defaultNm;
$jabatanTTD = !empty($sp->jabatan_penandatangan) ? $sp->jabatan_penandatangan : $defaultJbt;

$img_path = FCPATH . 'uploads/file_karyawan/ttd/';
$ttd_file = '';
$ttd3_approved = ((string) $sp->ttd_3 === '1');
if ($ttd3_approved) {
	if (file_exists($img_path . 'ttd_' . $idTTD . '_cap.png')) {
		$ttd_file = $img_path . 'ttd_' . $idTTD . '_cap.png';
	} elseif (file_exists($img_path . 'ttd_' . $idTTD . '.png')) {
		$ttd_file = $img_path . 'ttd_' . $idTTD . '.png';
	}
} elseif ($sp->ttd_3 == '2') {
	$candidate = $img_path . 'ttd_not.png';
	if (file_exists($candidate)) $ttd_file = $candidate;
}

$ttd_penerima_done = !empty($sp->ttd_penerima);
$ttd_penerima_file = '';
if ($ttd_penerima_done) {
	$candPenerima = $img_path . 'ttd_' . $sp->nama . '.png';
	if (file_exists($candPenerima)) $ttd_penerima_file = $candPenerima;
}

$kop_img   = FCPATH . 'assets/img/kop_baru.jpg';
$has_dasar = (!empty($sp->pasal_pelanggaran) || !empty($sp->judul_ketentuan));
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<title><?= htmlspecialchars($judul_sp . ' - ' . $sp->kode, ENT_QUOTES, 'UTF-8') ?></title>
	<style>
		body {
			font-family: Helvetica, Arial, sans-serif;
			font-size: 10pt;
			line-height: 1.48;
			color: #1f2937;
			margin: 0;
			padding: 0;
		}
		.kop-wrap { margin-bottom: 6px; }
		.kop-wrap img { width: 100%; }
		.kop-line-thick { border: 0; border-top: 2px solid #1b56a8; margin: 4px 0 2px 0; }
		.kop-line-thin { border: 0; border-top: 0.75px solid #7aa3d8; margin: 0 0 10px 0; }
		.doc-title-wrap { text-align: center; margin-bottom: 12px; }
		.doc-title {
			font-size: 13pt;
			font-weight: bold;
			color: #0f3d7a;
			letter-spacing: 0.5px;
			margin: 0;
			text-transform: uppercase;
		}
		.doc-title-bar { width: 64px; border-top: 2px solid #1b56a8; margin: 4px auto; }
		.doc-nomor { font-size: 9.8pt; font-weight: bold; color: #374151; }
		.tujuan-label { font-weight: bold; color: #111827; margin-bottom: 4px; }
		.identity-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
		.identity-table td { padding: 1.5px 3px; vertical-align: top; font-size: 10pt; }
		.identity-table td.id-label { width: 145px; font-weight: bold; color: #374151; }
		.identity-table td.id-sep { width: 12px; text-align: center; }
		.para { text-align: justify; margin: 0 0 9px 0; }
		.section { margin-bottom: 10px; }
		.section-title {
			font-size: 9.5pt;
			font-weight: bold;
			color: #0f3d7a;
			text-transform: uppercase;
			letter-spacing: 0.4px;
			border-bottom: 1px solid #d7e3f4;
			padding-bottom: 2px;
			margin-bottom: 5px;
		}
		.detail-block {
			padding-left: 10px;
			border-left: 2px solid #b8d0ee;
			text-align: justify;
			color: #111827;
		}
		.date-place { text-align: right; margin: 12px 0 8px 0; }
		.sign-block { page-break-inside: avoid; }
		.sign-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
		.sign-table td { width: 50%; vertical-align: top; text-align: center; padding: 0 10px; }
		.sign-role { font-size: 9.2pt; font-weight: bold; color: #0f3d7a; text-transform: uppercase; letter-spacing: 0.4px; }
		.sign-org { font-size: 9.5pt; color: #374151; margin-bottom: 2px; }
		.sign-space { height: 60px; vertical-align: middle; }
		.sign-badge {
			border: 1px solid #1b56a8;
			background: #eef5ff;
			color: #0f3d7a;
			padding: 4px 8px;
			font-size: 8pt;
			line-height: 1.3;
		}
		.sign-name { font-weight: bold; color: #111827; border-bottom: 1px solid #374151; padding: 0 14px 2px 14px; }
		.sign-jabatan { font-size: 9.2pt; font-style: italic; color: #4b5563; padding-top: 2px; }
		.sign-tgl { font-size: 9pt; color: #4b5563; padding-top: 3px; }
		.sign-note { font-size: 7.8pt; font-style: italic; color: #6b7280; line-height: 1.3; padding-top: 5px; }
		.tembusan { font-size: 9pt; color: #374151; margin-top: 4px; page-break-inside: avoid; }
		.tembusan-title { font-weight: bold; color: #0f3d7a; margin-bottom: 2px; }
		.tembusan ol { margin: 0; padding-left: 16px; }
		.tembusan li { margin-bottom: 1px; }
	</style>
</head>
<body>

	<!-- 1. KOP SURAT PERUSAHAAN -->
	<div class="kop-wrap">
		<?php if (file_exists($kop_img)) : ?>
			<img src="<?= $kop_img ?>" alt="PT Visi Yosindo Medikal">
		<?php endif; ?>
		<hr class="kop-line-thick">
		<hr class="kop-line-thin">
	</div>

	<!-- 2. JUDUL & 3. NOMOR SURAT -->
	<div class="doc-title-wrap">
		<div class="doc-title"><?= htmlspecialchars($judul_sp, ENT_QUOTES, 'UTF-8') ?></div>
		<div class="doc-title-bar"></div>
		<div class="doc-nomor">Nomor : <?= htmlspecialchars((string) $sp->kode, ENT_QUOTES, 'UTF-8') ?></div>
	</div>

	<!-- 4. TUJUAN SURAT & 5. IDENTITAS KARYAWAN -->
	<div class="tujuan-label">Kepada Yth.</div>
	<table class="identity-table">
		<tr>
			<td class="id-label">Nama</td>
			<td class="id-sep">:</td>
			<td><strong><?= htmlspecialchars($nama_karyawan, ENT_QUOTES, 'UTF-8') ?></strong></td>
		</tr>
		<?php if (!$is_legacy || $nik_karyawan !== '-') : ?>
		<tr>
			<td class="id-label">NIK</td>
			<td class="id-sep">:</td>
			<td><?= htmlspecialchars($nik_karyawan, ENT_QUOTES, 'UTF-8') ?></td>
		</tr>
		<?php endif; ?>
		<tr>
			<td class="id-label">Jabatan</td>
			<td class="id-sep">:</td>
			<td><?= htmlspecialchars($jabatan_kyw, ENT_QUOTES, 'UTF-8') ?></td>
		</tr>
		<?php if (!$is_legacy || $departemen !== '-') : ?>
		<tr>
			<td class="id-label">Departemen / Divisi</td>
			<td class="id-sep">:</td>
			<td><?= htmlspecialchars($departemen, ENT_QUOTES, 'UTF-8') ?></td>
		</tr>
		<?php endif; ?>
	</table>

	<?php if ($is_legacy) : ?>
		<!-- FORMAT ARSIP SP LAMA -->
		<p class="para">
			Surat ini dikeluarkan sehubungan dengan evaluasi kinerja per tanggal <strong><?= htmlspecialchars($tgl_eval_str, ENT_QUOTES, 'UTF-8') ?></strong>, Saudara/i melakukan kesalahan pada tanggal <strong><?= htmlspecialchars($tgl_salah_str, ENT_QUOTES, 'UTF-8') ?></strong>, yaitu:
		</p>
		<div class="section">
			<div class="detail-block">
				<strong><?= nl2br(htmlspecialchars((string) $sp->kesalahan, ENT_QUOTES, 'UTF-8')) ?></strong>
			</div>
		</div>
		<?php if (!empty($sp->cara)) : ?>
			<p class="para">
				Bahwasanya hal tersebut Saudara/i lakukan dengan cara <strong><?= htmlspecialchars((string) $sp->cara, ENT_QUOTES, 'UTF-8') ?></strong>.
			</p>
		<?php endif; ?>
		<?php if (!empty($sp->sanksi)) : ?>
			<p class="para" style="margin-bottom: 5px;">
				<?= htmlspecialchars($inline_sp, ENT_QUOTES, 'UTF-8') ?> ini mengakibatkan Saudara/i dikenakan sanksi berupa:
			</p>
			<div class="section">
				<div class="detail-block">
					<strong><?= nl2br(htmlspecialchars((string) $sp->sanksi, ENT_QUOTES, 'UTF-8')) ?></strong>
				</div>
			</div>
		<?php endif; ?>
		<p class="para">
			Dengan diterimanya surat peringatan ini, jika dalam kurun waktu <strong><?= htmlspecialchars(!empty($sp->masa) ? (string) $sp->masa : '-', ENT_QUOTES, 'UTF-8') ?> bulan</strong> / masa SP tidak memperbaiki kesalahannya dan/atau melakukan kesalahan yang sama, maka akan diberikan surat peringatan berikutnya.
		</p>
		<p class="para" style="margin-bottom: 4px;">
			Demikian surat peringatan ini kami sampaikan agar dapat diperhatikan dan menjadi evaluasi diri Saudara/i. Terima kasih.
		</p>
	<?php else : ?>
		<!-- 6. PARAGRAF PEMBUKA -->
		<p class="para">
			Dengan hormat,<br>
			Sehubungan dengan hasil evaluasi disiplin dan kinerja kerja yang dilakukan oleh Manajemen <strong>PT Visi Yosindo Medikal</strong>, dengan ini perusahaan menerbitkan <strong><?= htmlspecialchars($inline_sp, ENT_QUOTES, 'UTF-8') ?></strong> kepada Saudara/i atas pelanggaran terhadap tata tertib dan ketentuan yang berlaku di lingkungan perusahaan dengan rincian sebagai berikut:
		</p>

		<!-- 7. URAIAN PELANGGARAN -->
		<div class="section">
			<div class="section-title">I. Uraian Pelanggaran</div>
			<div style="margin-bottom: 4px;">
				<strong>Tanggal Kejadian :</strong> <?= htmlspecialchars($tgl_salah_str, ENT_QUOTES, 'UTF-8') ?>
			</div>
			<div class="detail-block">
				<?= nl2br(htmlspecialchars((string) $sp->kesalahan, ENT_QUOTES, 'UTF-8')) ?>
			</div>
		</div>

		<!-- 8. DASAR KETENTUAN YANG DILANGGAR -->
		<?php if ($has_dasar) : ?>
		<div class="section">
			<div class="section-title">II. Dasar Ketentuan yang Dilanggar</div>
			<?php if (!empty($sp->pasal_pelanggaran)) : ?>
				<div class="detail-block">
					<?= nl2br(htmlspecialchars((string) $sp->pasal_pelanggaran, ENT_QUOTES, 'UTF-8')) ?>
				</div>
			<?php endif; ?>
			<?php if (!empty($sp->judul_ketentuan)) : ?>
				<div style="margin-top: 4px;">
					<strong>Ketentuan Peraturan Perusahaan :</strong> <?= htmlspecialchars((string) $sp->judul_ketentuan, ENT_QUOTES, 'UTF-8') ?>
				</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<!-- 9. MASA BERLAKU SURAT PERINGATAN -->
		<div class="section">
			<div class="section-title"><?= $has_dasar ? 'III.' : 'II.' ?> Masa Berlaku Surat Peringatan</div>
			<p class="para" style="margin-bottom: 0;">
				Surat Peringatan ini berlaku selama <strong><?= htmlspecialchars(!empty($sp->masa) ? (string) $sp->masa : '-', ENT_QUOTES, 'UTF-8') ?> bulan</strong>, terhitung mulai tanggal <strong><?= htmlspecialchars($tgl_mulai_str, ENT_QUOTES, 'UTF-8') ?></strong><?php if ($tgl_akhir_str !== '-') : ?> sampai dengan tanggal <strong><?= htmlspecialchars($tgl_akhir_str, ENT_QUOTES, 'UTF-8') ?></strong><?php endif; ?>.
			</p>
		</div>

		<!-- 10. PERNYATAAN DAN ARAHAN PERUSAHAAN -->
		<p class="para">
			Melalui surat peringatan ini, perusahaan meminta Saudara/i untuk segera melakukan perbaikan sikap kerja, mematuhi seluruh peraturan perusahaan, serta tidak mengulangi pelanggaran serupa di kemudian hari. Apabila dalam masa berlaku surat peringatan ini Saudara/i tidak menunjukkan perbaikan dan/atau kembali melakukan pelanggaran, maka perusahaan akan menindaklanjuti sesuai ketentuan Peraturan Perusahaan yang berlaku.
		</p>

		<!-- 11. PARAGRAF PENUTUP -->
		<p class="para" style="margin-bottom: 4px;">
			Demikian surat peringatan ini disampaikan untuk menjadi perhatian dan bahan evaluasi diri Saudara/i. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.
		</p>
	<?php endif; ?>

	<!-- 12, 13 & 14. TEMPAT/TANGGAL + BLOK TANDA TANGAN SEIMBANG -->
	<div class="sign-block">
		<div class="date-place">
			<?= htmlspecialchars($tempat_terbit, ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars($tgl_surat_str, ENT_QUOTES, 'UTF-8') ?>
		</div>

		<table class="sign-table">
			<tr>
				<td>
					<div class="sign-role">Pihak Perusahaan</div>
					<div class="sign-org">PT Visi Yosindo Medikal</div>
				</td>
				<td>
					<div class="sign-role">Penerima Surat</div>
					<div class="sign-org">Karyawan yang Bersangkutan</div>
				</td>
			</tr>
			<tr>
				<td class="sign-space">
					<?php if (!empty($ttd_file)) : ?>
						<img src="<?= $ttd_file ?>" height="56" alt="TTD">
					<?php elseif ($ttd3_approved) : ?>
						<div class="sign-badge">
							<strong>Disetujui &amp; Ditandatangani Elektronik</strong><br>
							<?= htmlspecialchars($namaTTD, ENT_QUOTES, 'UTF-8') ?>
						</div>
					<?php endif; ?>
				</td>
				<td class="sign-space">
					<?php if (!empty($ttd_penerima_file)) : ?>
						<img src="<?= $ttd_penerima_file ?>" height="56" alt="TTD Penerima">
					<?php elseif ($ttd_penerima_done) : ?>
						<div class="sign-badge">
							<strong>Diterima &amp; Ditandatangani Elektronik</strong><br>
							<?= htmlspecialchars($tgl_terima_str, ENT_QUOTES, 'UTF-8') ?>
						</div>
					<?php else : ?>
						&nbsp;
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<td>
					<span class="sign-name"><?= htmlspecialchars($namaTTD, ENT_QUOTES, 'UTF-8') ?></span>
					<div class="sign-jabatan"><?= htmlspecialchars($jabatanTTD, ENT_QUOTES, 'UTF-8') ?></div>
				</td>
				<td>
					<span class="sign-name"><?= htmlspecialchars($nama_karyawan, ENT_QUOTES, 'UTF-8') ?></span>
					<div class="sign-tgl">
						Tanggal diterima : <?= $ttd_penerima_done && $tgl_terima_str !== '' ? '<strong>' . htmlspecialchars($tgl_terima_str, ENT_QUOTES, 'UTF-8') . '</strong>' : '...... / ...... / ............' ?>
					</div>
					<div class="sign-note">* Tanda tangan karyawan merupakan bukti penerimaan surat, bukan otomatis persetujuan atas seluruh isi surat.</div>
				</td>
			</tr>
		</table>
	</div>

	<!-- 15. TEMBUSAN -->
	<div class="tembusan">
		<div class="tembusan-title">Tembusan :</div>
		<ol>
			<li>Direksi</li>
			<li>General Manager</li>
			<?php if (!empty($sp->tembusan)) : ?>
				<li><?= htmlspecialchars((string) $sp->tembusan, ENT_QUOTES, 'UTF-8') ?></li>
			<?php endif; ?>
			<li>Arsip HRD</li>
		</ol>
	</div>

</body>
</html>
