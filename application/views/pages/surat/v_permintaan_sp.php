<?php
$default_ttd_id      = (!empty($masternotifikasi) && !empty($masternotifikasi[0]->disetujui1)) ? (string) $masternotifikasi[0]->disetujui1 : '744';
$default_ttd_nama    = (!empty($masternotifikasi) && !empty($masternotifikasi[0]->namad1)) ? $masternotifikasi[0]->namad1 : 'Dian Melati Amelia';
$default_ttd_jabatan = (!empty($masternotifikasi) && !empty($masternotifikasi[0]->jabatand1)) ? $masternotifikasi[0]->jabatand1 : 'HR & Legal Officer';
$today_dmy           = date('d-m-Y');
$six_months_dmy      = date('d-m-Y', strtotime('+6 months'));
$kode_default        = !empty($kode_preview) ? $kode_preview : '.../SP/PT.VYM/PKU/' . date('m') . '/' . date('Y');
?>

<header class="page-header">
	<h2><i class="icons fas fa-file-signature"></i>&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
		<ol class="breadcrumbs">
			<li><span><?= $page_desc ?></span></li>
		</ol>
	</div>
</header>

<style>
	.sp-toolbar {
		max-width: 210mm;
		margin: 0 auto 14px auto;
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		justify-content: space-between;
		gap: 10px;
		background: #f4f7fb;
		border: 1px solid #d7e3f4;
		border-left: 4px solid #1b56a8;
		border-radius: 6px;
		padding: 10px 16px;
		font-family: 'Calibri', 'Aptos', Arial, sans-serif;
	}
	.sp-toolbar-label {
		font-size: 13px;
		font-weight: 600;
		color: #163a6b;
		margin-right: 8px;
	}
	.sp-type-group {
		display: inline-flex;
		gap: 6px;
	}
	.sp-type-btn {
		border: 1px solid #1b56a8;
		background: #ffffff;
		color: #1b56a8;
		font-weight: 600;
		font-size: 13px;
		padding: 4px 14px;
		border-radius: 4px;
		cursor: pointer;
		transition: all 0.15s ease;
	}
	.sp-type-btn.active,
	.sp-type-btn:hover {
		background: #1b56a8;
		color: #ffffff;
	}
	.sp-paper {
		max-width: 210mm;
		min-height: 297mm;
		margin: 0 auto 24px auto;
		background: #ffffff;
		color: #1f2937;
		font-family: 'Calibri', 'Aptos', Arial, sans-serif;
		font-size: 14px;
		line-height: 1.55;
		padding: 14mm 18mm 16mm 18mm;
		box-shadow: 0 4px 24px rgba(15, 45, 92, 0.10);
		border-radius: 4px;
		position: relative;
		display: flex;
		flex-direction: column;
	}
	.sp-kop {
		margin-bottom: 10px;
	}
	.sp-kop img {
		width: 100%;
		display: block;
	}
	.sp-kop-divider {
		border: 0;
		border-top: 2.5px solid #1b56a8;
		margin: 6px 0 2px 0;
	}
	.sp-kop-divider-thin {
		border: 0;
		border-top: 1px solid #7aa3d8;
		margin: 0 0 14px 0;
	}
	.sp-header-title {
		text-align: center;
		margin-bottom: 16px;
	}
	.sp-header-title h1 {
		font-family: 'Calibri', 'Aptos', Arial, sans-serif;
		font-size: 18px;
		font-weight: 700;
		letter-spacing: 0.8px;
		color: #0f3d7a;
		margin: 0 0 4px 0;
		text-transform: uppercase;
	}
	.sp-title-accent {
		width: 72px;
		height: 2.5px;
		background: #1b56a8;
		margin: 4px auto 6px auto;
	}
	.sp-nomor-wrap {
		font-size: 13.5px;
		color: #374151;
		display: inline-flex;
		align-items: center;
		justify-content: center;
		gap: 4px;
	}
	.sp-input-inline {
		border: none;
		border-bottom: 1px dashed #93b4dc;
		background: #f8fbff;
		color: #111827;
		font-family: inherit;
		font-size: inherit;
		padding: 1px 6px;
		border-radius: 2px;
		transition: border-color 0.15s, background 0.15s;
	}
	.sp-input-inline:focus {
		outline: none;
		border-bottom: 1.5px solid #1b56a8;
		background: #eef5ff;
	}
	.sp-input-inline::placeholder,
	.sp-textarea::placeholder {
		color: #9ca3af;
		font-style: italic;
	}
	.sp-tujuan {
		margin-bottom: 12px;
	}
	.sp-tujuan-label {
		font-weight: 600;
		color: #111827;
		margin-bottom: 6px;
	}
	.sp-identity-table {
		width: 100%;
		border-collapse: collapse;
		margin-bottom: 14px;
	}
	.sp-identity-table td {
		padding: 3px 4px;
		vertical-align: middle;
	}
	.sp-identity-table td.sp-id-label {
		width: 170px;
		color: #374151;
		font-weight: 600;
	}
	.sp-identity-table td.sp-id-sep {
		width: 14px;
		text-align: center;
		color: #374151;
	}
	.sp-identity-table .select2-container {
		width: 100% !important;
		max-width: 380px;
	}
	.sp-identity-table .select2-selection--single {
		height: 30px !important;
		border: none !important;
		border-bottom: 1px dashed #93b4dc !important;
		border-radius: 2px !important;
		background: #f8fbff !important;
	}
	.sp-identity-table .select2-selection__rendered {
		line-height: 28px !important;
		font-size: 14px;
		color: #111827 !important;
		padding-left: 6px !important;
	}
	.sp-paragraph {
		text-align: justify;
		margin-bottom: 12px;
		color: #1f2937;
	}
	.sp-section {
		margin-bottom: 14px;
	}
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
	.sp-textarea {
		width: 100%;
		border: 1px dashed #93b4dc;
		background: #f8fbff;
		color: #111827;
		font-family: inherit;
		font-size: 14px;
		line-height: 1.55;
		padding: 7px 10px;
		border-radius: 3px;
		resize: vertical;
		overflow: hidden;
		min-height: 58px;
	}
	.sp-textarea:focus {
		outline: none;
		border: 1px solid #1b56a8;
		background: #eef5ff;
	}
	.sp-field-row {
		margin-bottom: 7px;
	}
	.sp-field-label {
		font-weight: 600;
		color: #374151;
		display: inline-block;
		min-width: 170px;
	}
	.sp-date-place {
		text-align: right;
		margin: 16px 0 12px 0;
		color: #1f2937;
	}
	.sp-sign-grid {
		width: 100%;
		border-collapse: collapse;
		margin-top: 6px;
		margin-bottom: 16px;
	}
	.sp-sign-grid td {
		width: 50%;
		vertical-align: top;
		text-align: center;
		padding: 0 14px;
	}
	.sp-sign-role {
		font-size: 12.5px;
		font-weight: 700;
		letter-spacing: 0.5px;
		color: #0f3d7a;
		text-transform: uppercase;
		margin-bottom: 2px;
	}
	.sp-sign-org {
		font-size: 13px;
		color: #374151;
		margin-bottom: 4px;
	}
	.sp-sign-space {
		height: 68px;
		display: flex;
		align-items: center;
		justify-content: center;
		color: #9ca3af;
		font-size: 11.5px;
		font-style: italic;
	}
	.sp-sign-name {
		font-weight: 700;
		color: #111827;
		border-bottom: 1px solid #374151;
		display: inline-block;
		min-width: 180px;
		padding-bottom: 2px;
	}
	.sp-sign-title {
		font-size: 13px;
		color: #4b5563;
		margin-top: 2px;
	}
	.sp-sign-note {
		font-size: 11px;
		font-style: italic;
		color: #6b7280;
		line-height: 1.35;
		margin-top: 8px;
		text-align: center;
	}
	.sp-tembusan {
		margin-top: 6px;
		margin-bottom: 16px;
		font-size: 12.5px;
		color: #374151;
	}
	.sp-tembusan-title {
		font-weight: 700;
		color: #0f3d7a;
		margin-bottom: 3px;
	}
	.sp-tembusan ol {
		margin: 0;
		padding-left: 18px;
	}
	.sp-tembusan li {
		margin-bottom: 2px;
	}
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
	}
</style>

<?= form_open('#', array('id' => 'sp-master-form', 'autocomplete' => 'off')); ?>

<div class="sp-toolbar">
	<div>
		<span class="sp-toolbar-label"><i class="fas fa-layer-group"></i> Jenis Surat Peringatan:</span>
		<div class="sp-type-group" role="group" aria-label="Pilih Jenis SP">
			<button type="button" class="sp-type-btn active" data-sp="SP1">SP1 (Pertama)</button>
			<button type="button" class="sp-type-btn" data-sp="SP2">SP2 (Kedua)</button>
			<button type="button" class="sp-type-btn" data-sp="SP3">SP3 (Ketiga)</button>
		</div>
		<input type="hidden" name="jenis_sp" id="jenis_sp" value="SP1">
	</div>
	<div style="font-size: 12.5px; color: #4b5563;">
		<i class="fas fa-info-circle text-primary"></i> Pilih karyawan untuk mengisi NIK, Jabatan &amp; Divisi otomatis.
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
		<h1 id="sp-judul-preview">SURAT PERINGATAN PERTAMA (SP1)</h1>
		<div class="sp-title-accent"></div>
		<div class="sp-nomor-wrap">
			<span>Nomor :</span>
			<input type="text" name="nomor_surat" id="nomor_surat" class="sp-input-inline" style="width: 260px; text-align: center; font-weight: 600;" value="<?= htmlspecialchars($kode_default, ENT_QUOTES, 'UTF-8') ?>" placeholder="[NOMOR_SURAT]">
		</div>
	</div>

	<!-- 4. TUJUAN SURAT & 5. IDENTITAS KARYAWAN -->
	<div class="sp-tujuan">
		<div class="sp-tujuan-label">Kepada Yth.</div>
		<table class="sp-identity-table">
			<tr>
				<td class="sp-id-label">Nama</td>
				<td class="sp-id-sep">:</td>
				<td>
					<select name="nama" id="nama" class="form-control select2-sp" required>
						<option value="">-- Pilih [NAMA_KARYAWAN] --</option>
						<?php if (!empty($karyawan_list)) : foreach ($karyawan_list as $k) :
							$nik_auto = !empty($k->no_pegawai) ? $k->no_pegawai : (!empty($k->nik) ? $k->nik : '');
						?>
							<option value="<?= $k->pengguna_id ?>"
								data-nama="<?= htmlspecialchars($k->nama, ENT_QUOTES, 'UTF-8') ?>"
								data-nik="<?= htmlspecialchars($nik_auto, ENT_QUOTES, 'UTF-8') ?>"
								data-jabatan="<?= htmlspecialchars((string) $k->jabatan, ENT_QUOTES, 'UTF-8') ?>"
								data-departemen="<?= htmlspecialchars((string) $k->divisi_nama, ENT_QUOTES, 'UTF-8') ?>">
								<?= htmlspecialchars($k->nama, ENT_QUOTES, 'UTF-8') ?><?= !empty($k->jabatan) ? ' — ' . htmlspecialchars($k->jabatan, ENT_QUOTES, 'UTF-8') : '' ?>
							</option>
						<?php endforeach; endif; ?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="sp-id-label">NIK</td>
				<td class="sp-id-sep">:</td>
				<td>
					<input type="text" name="nik_karyawan" id="nik_karyawan" class="sp-input-inline" style="width: 100%; max-width: 380px;" placeholder="[NIK_KARYAWAN]">
				</td>
			</tr>
			<tr>
				<td class="sp-id-label">Jabatan</td>
				<td class="sp-id-sep">:</td>
				<td>
					<input type="text" name="jabatan" id="jabatan" class="sp-input-inline" style="width: 100%; max-width: 380px;" placeholder="[JABATAN]">
				</td>
			</tr>
			<tr>
				<td class="sp-id-label">Departemen / Divisi</td>
				<td class="sp-id-sep">:</td>
				<td>
					<input type="text" name="departemen" id="departemen" class="sp-input-inline" style="width: 100%; max-width: 380px;" placeholder="[DEPARTEMEN]">
				</td>
			</tr>
		</table>
	</div>

	<!-- 6. PARAGRAF PEMBUKA -->
	<p class="sp-paragraph">
		Dengan hormat,<br>
		Sehubungan dengan hasil evaluasi disiplin dan kinerja kerja yang dilakukan oleh Manajemen <strong>PT Visi Yosindo Medikal</strong>, dengan ini perusahaan menerbitkan <strong id="sp-inline-label">Surat Peringatan Pertama (SP1)</strong> kepada Saudara/i atas pelanggaran terhadap tata tertib dan ketentuan yang berlaku di lingkungan perusahaan dengan rincian sebagai berikut:
	</p>

	<!-- 7. BAGIAN URAIAN PELANGGARAN -->
	<div class="sp-section">
		<div class="sp-section-heading">I. Uraian Pelanggaran</div>
		<div class="sp-field-row">
			<span class="sp-field-label">Tanggal Kejadian</span>
			<span>: </span>
			<input type="text" name="tgl_salah" id="tgl_salah" class="sp-input-inline" data-plugin-datepicker data-plugin-options='{"orientation":"bottom", "format":"dd-mm-yyyy", "autoclose":true}' style="width: 150px; text-align: center;" placeholder="[TANGGAL_KEJADIAN]" value="<?= $today_dmy ?>">
		</div>
		<div class="sp-field-row" style="margin-bottom: 0;">
			<div style="font-weight: 600; color: #374151; margin-bottom: 4px;">Uraian Kesalahan / Pelanggaran :</div>
			<textarea name="kesalahan" id="kesalahan" class="sp-textarea sp-autogrow" rows="3" placeholder="[URAIAN_PELANGGARAN] — Tuliskan kronologi dan rincian pelanggaran secara jelas dan objektif (dapat lebih dari satu paragraf)."></textarea>
		</div>
	</div>

	<!-- 8. BAGIAN DASAR KETENTUAN YANG DILANGGAR -->
	<div class="sp-section">
		<div class="sp-section-heading">II. Dasar Ketentuan yang Dilanggar</div>
		<div class="sp-field-row">
			<div style="font-weight: 600; color: #374151; margin-bottom: 4px;">Pasal dan Ayat Peraturan Perusahaan :</div>
			<textarea name="pasal_pelanggaran" id="pasal_pelanggaran" class="sp-textarea sp-autogrow" rows="2" style="min-height: 44px;" placeholder="[PASAL_YANG_DILANGGAR] / [AYAT] — Contoh: Peraturan Perusahaan Pasal ... Ayat ... (dapat mencantumkan lebih dari satu pasal)."></textarea>
		</div>
		<div class="sp-field-row" style="margin-bottom: 0;">
			<span class="sp-field-label">Judul Ketentuan (Opsional)</span>
			<span>: </span>
			<input type="text" name="judul_ketentuan" id="judul_ketentuan" class="sp-input-inline" style="width: calc(100% - 190px);" placeholder="Judul bab / ketentuan dalam Peraturan Perusahaan (jika diperlukan)">
		</div>
	</div>

	<!-- 9. BAGIAN MASA BERLAKU SURAT PERINGATAN -->
	<div class="sp-section">
		<div class="sp-section-heading">III. Masa Berlaku Surat Peringatan</div>
		<p class="sp-paragraph" style="margin-bottom: 0;">
			Surat Peringatan ini berlaku selama
			<input type="number" min="1" max="24" name="masa" id="masa" class="sp-input-inline" style="width: 56px; text-align: center; font-weight: 700;" value="6" placeholder="[DURASI_SP]">
			<strong>bulan</strong>, terhitung mulai tanggal
			<input type="text" name="tgl_mulai" id="tgl_mulai" class="sp-input-inline" data-plugin-datepicker data-plugin-options='{"orientation":"bottom", "format":"dd-mm-yyyy", "autoclose":true}' style="width: 120px; text-align: center; font-weight: 600;" value="<?= $today_dmy ?>" placeholder="[TANGGAL_MULAI]">
			sampai dengan tanggal
			<input type="text" name="tgl_berakhir" id="tgl_berakhir" class="sp-input-inline" data-plugin-datepicker data-plugin-options='{"orientation":"bottom", "format":"dd-mm-yyyy", "autoclose":true}' style="width: 120px; text-align: center; font-weight: 600;" value="<?= $six_months_dmy ?>" placeholder="[TANGGAL_BERAKHIR]">.
		</p>
	</div>

	<!-- 10. PERNYATAAN DAN ARAHAN PERUSAHAAN -->
	<p class="sp-paragraph" id="sp-arahan-text">
		Melalui surat peringatan ini, perusahaan meminta Saudara/i untuk segera melakukan perbaikan sikap kerja, mematuhi seluruh peraturan perusahaan, serta tidak mengulangi pelanggaran serupa di kemudian hari. Apabila dalam masa berlaku surat peringatan ini Saudara/i tidak menunjukkan perbaikan dan/atau kembali melakukan pelanggaran, maka perusahaan akan menindaklanjuti sesuai ketentuan Peraturan Perusahaan yang berlaku.
	</p>

	<!-- 11. PARAGRAF PENUTUP -->
	<p class="sp-paragraph" style="margin-bottom: 8px;">
		Demikian surat peringatan ini disampaikan untuk menjadi perhatian dan bahan evaluasi diri Saudara/i. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.
	</p>

	<!-- 12. TANGGAL DAN TEMPAT PENERBITAN -->
	<div class="sp-date-place">
		<input type="text" name="tempat_terbit" id="tempat_terbit" class="sp-input-inline" style="width: 115px; text-align: right;" value="Pekanbaru" placeholder="Tempat">,
		<input type="text" name="tgl_pengajuan" id="tgl_pengajuan" class="sp-input-inline" data-plugin-datepicker data-plugin-options='{"orientation":"bottom", "format":"dd-mm-yyyy", "autoclose":true}' style="width: 125px; text-align: center;" value="<?= $today_dmy ?>" placeholder="[TANGGAL_SURAT]">
	</div>

	<!-- 13 & 14. BLOK TANDA TANGAN SEIMBANG -->
	<table class="sp-sign-grid">
		<tr>
			<td>
				<div class="sp-sign-role">Pihak Perusahaan</div>
				<div class="sp-sign-org">PT Visi Yosindo Medikal</div>
				<div class="sp-sign-space">(Tanda tangan &amp; stempel perusahaan)</div>
				<div>
					<select name="id_penandatangan" id="id_penandatangan" class="form-control select2-ttd" style="width: 240px;">
						<option value="">-- Pilih Pejabat Penandatangan --</option>
						<?php if (!empty($karyawan_list)) : foreach ($karyawan_list as $k) : ?>
							<option value="<?= $k->pengguna_id ?>"
								data-nama="<?= htmlspecialchars($k->nama, ENT_QUOTES, 'UTF-8') ?>"
								data-jabatan="<?= htmlspecialchars((string) $k->jabatan, ENT_QUOTES, 'UTF-8') ?>"
								<?= ((string) $k->pengguna_id === $default_ttd_id) ? 'selected' : '' ?>>
								<?= htmlspecialchars($k->nama, ENT_QUOTES, 'UTF-8') ?>
							</option>
						<?php endforeach; endif; ?>
					</select>
					<input type="hidden" name="nama_penandatangan" id="nama_penandatangan" value="<?= htmlspecialchars($default_ttd_nama, ENT_QUOTES, 'UTF-8') ?>">
				</div>
				<div class="sp-sign-title">
					<input type="text" name="jabatan_penandatangan" id="jabatan_penandatangan" class="sp-input-inline" style="width: 210px; text-align: center; font-style: italic;" value="<?= htmlspecialchars($default_ttd_jabatan, ENT_QUOTES, 'UTF-8') ?>" placeholder="[JABATAN_PENANDATANGAN]">
				</div>
			</td>
			<td>
				<div class="sp-sign-role">Penerima Surat</div>
				<div class="sp-sign-org">Karyawan yang Bersangkutan</div>
				<div class="sp-sign-space">(Tanda tangan penerima)</div>
				<div>
					<span class="sp-sign-name" id="sp-penerima-nama-preview">[NAMA_KARYAWAN]</span>
				</div>
				<div class="sp-sign-title">Tanggal diterima : ...... / ...... / ............</div>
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
			<li>
				<input type="text" name="tembusan" id="tembusan" class="sp-input-inline" style="width: 260px;" placeholder="Atasan Langsung / Kepala Divisi">
			</li>
			<li>Arsip HRD</li>
		</ol>
	</div>

	<!-- 16. FOOTER DOKUMEN -->
	<div class="sp-doc-footer">
		<span><strong>PT Visi Yosindo Medikal</strong> &mdash; Dokumen Resmi HRD</span>
		<span>Klasifikasi: Internal &amp; Rahasia &nbsp;|&nbsp; Kode: FRM-HRD-SP</span>
	</div>
</div>

<?= form_close(); ?>

<div class="sp-actions">
	<button type="button" onclick="goBack()" class="btn btn-secondary">
		<i class="fas fa-arrow-left"></i> Kembali
	</button>
	<button type="button" class="btn btn-primary btn-ajukan" style="background-color: #1b56a8; border-color: #1b56a8;">
		<i class="fas fa-paper-plane"></i> Ajukan Surat Peringatan
	</button>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
	var spMeta = {
		SP1: {
			title: 'SURAT PERINGATAN PERTAMA (SP1)',
			inline: 'Surat Peringatan Pertama (SP1)'
		},
		SP2: {
			title: 'SURAT PERINGATAN KEDUA (SP2)',
			inline: 'Surat Peringatan Kedua (SP2)'
		},
		SP3: {
			title: 'SURAT PERINGATAN KETIGA (SP3)',
			inline: 'Surat Peringatan Ketiga (SP3)'
		}
	};

	if ($.fn.select2) {
		$('.select2-sp').select2({
			placeholder: '-- Pilih [NAMA_KARYAWAN] --',
			allowClear: true
		});
		$('.select2-ttd').select2({
			placeholder: '-- Pilih Pejabat Penandatangan --',
			width: '240px'
		});
	}

	$('#id_penandatangan').on('change', function() {
		var opt = $(this).find(':selected');
		$('#nama_penandatangan').val(opt.data('nama') || '');
		if (opt.data('jabatan')) {
			$('#jabatan_penandatangan').val(opt.data('jabatan'));
		}
	});

	function autoGrow(el) {
		el.style.height = 'auto';
		el.style.height = (el.scrollHeight + 2) + 'px';
	}
	document.querySelectorAll('.sp-autogrow').forEach(function(el) {
		autoGrow(el);
		el.addEventListener('input', function() { autoGrow(el); });
	});

	// Switch SP1 / SP2 / SP3
	$(document).on('click', '.sp-type-btn', function() {
		var spCode = $(this).data('sp');
		$('.sp-type-btn').removeClass('active');
		$(this).addClass('active');
		$('#jenis_sp').val(spCode);
		if (spMeta[spCode]) {
			$('#sp-judul-preview').text(spMeta[spCode].title);
			$('#sp-inline-label').text(spMeta[spCode].inline);
		}
	});

	// Auto-fill NIK, Jabatan, Departemen & Penerima preview when employee selected
	$('#nama').on('change', function() {
		var opt = $(this).find(':selected');
		var namaText = opt.data('nama') || '';
		$('#nik_karyawan').val(opt.data('nik') || '');
		$('#jabatan').val(opt.data('jabatan') || '');
		$('#departemen').val(opt.data('departemen') || '');
		$('#sp-penerima-nama-preview').text(namaText || '[NAMA_KARYAWAN]');
	});

	// Auto-calculate tgl_berakhir from tgl_mulai + masa (months)
	function recalculateEndDate() {
		var startVal = ($('#tgl_mulai').val() || '').trim();
		var months = parseInt($('#masa').val(), 10);
		if (!startVal || isNaN(months) || months <= 0) return;

		var parts = startVal.split('-');
		if (parts.length !== 3) return;
		var d = parseInt(parts[0], 10);
		var m = parseInt(parts[1], 10) - 1;
		var y = parseInt(parts[2], 10);
		var dt = new Date(y, m, d);
		if (isNaN(dt.getTime())) return;

		dt.setMonth(dt.getMonth() + months);
		var dd = String(dt.getDate()).padStart(2, '0');
		var mm = String(dt.getMonth() + 1).padStart(2, '0');
		var yyyy = dt.getFullYear();
		$('#tgl_berakhir').val(dd + '-' + mm + '-' + yyyy);
	}

	$('#masa, #tgl_mulai').on('change input', recalculateEndDate);
	$('#tgl_pengajuan').on('change', function() {
		if (!$('#tgl_mulai').data('user-edited')) {
			$('#tgl_mulai').val($(this).val());
			recalculateEndDate();
		}
	});
	$('#tgl_mulai').on('change', function() {
		$(this).data('user-edited', true);
	});

	// Submit SP
	$(document).on('click', '.btn-ajukan', function() {
		var payload = {
			jenis_sp              : $('#jenis_sp').val(),
			nomor_surat           : $('#nomor_surat').val(),
			nama                  : $('#nama').val(),
			nik_karyawan          : $('#nik_karyawan').val(),
			jabatan               : $('#jabatan').val(),
			departemen            : $('#departemen').val(),
			tgl_salah             : $('#tgl_salah').val(),
			kesalahan             : $('#kesalahan').val(),
			pasal_pelanggaran     : $('#pasal_pelanggaran').val(),
			judul_ketentuan       : $('#judul_ketentuan').val(),
			masa                  : $('#masa').val(),
			tgl_mulai             : $('#tgl_mulai').val(),
			tgl_berakhir          : $('#tgl_berakhir').val(),
			tempat_terbit         : $('#tempat_terbit').val(),
			tgl_pengajuan         : $('#tgl_pengajuan').val(),
			id_penandatangan      : $('#id_penandatangan').val(),
			nama_penandatangan    : $('#nama_penandatangan').val(),
			jabatan_penandatangan : $('#jabatan_penandatangan').val(),
			tembusan              : $('#tembusan').val(),
			csrf_token            : typeof token !== 'undefined' ? token : ''
		};

		if (!payload.nama) {
			Swal.fire('Data Belum Lengkap', 'Silakan pilih nama karyawan terlebih dahulu.', 'warning');
			return;
		}
		if (!payload.kesalahan.trim()) {
			Swal.fire('Data Belum Lengkap', 'Silakan isi uraian kesalahan / pelanggaran.', 'warning');
			return;
		}
		if (!payload.tgl_pengajuan.trim()) {
			Swal.fire('Data Belum Lengkap', 'Silakan isi tanggal penerbitan surat.', 'warning');
			return;
		}

		Swal.fire({
			title: 'Ajukan ' + (spMeta[payload.jenis_sp] ? spMeta[payload.jenis_sp].inline : 'Surat Peringatan') + '?',
			text: 'Pastikan seluruh data surat telah diisi dengan benar.',
			icon: 'question',
			showCancelButton: true,
			confirmButtonText: 'Ya, Ajukan',
			cancelButtonText: 'Batal'
		}).then(function(result) {
			if (result.value) {
				$.ajax({
					method: 'POST',
					url: 'surat/add/sp',
					dataType: 'JSON',
					data: payload,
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
