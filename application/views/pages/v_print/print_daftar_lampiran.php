<?php // Halaman penutup unduhan semua surat: daftar tautan lampiran tiap surat
$adaPenerima = isset(reset($daftar)->penerima); ?>
<body style="background-color:white;">
	<div style="font-family:'Times New Roman'; color:#000000; padding:20px;">
		<h3 style="text-align:center; color:#000000;">DAFTAR LAMPIRAN <?= html_escape(strtoupper($judul)) ?></h3>
		<table border="1" width="100%" style="font-family:'Times New Roman'; font-size:12px; color:#000000; border-collapse:collapse;">
			<thead>
				<tr>
					<th bgcolor="#d3d3d3" width="6%" style="text-align:center; padding:4px;">No</th>
					<th bgcolor="#d3d3d3" width="30%" style="text-align:center; padding:4px;">Nomor Surat</th>
					<th bgcolor="#d3d3d3" width="14%" style="text-align:center; padding:4px;">Tanggal</th>
					<th bgcolor="#d3d3d3" width="25%" style="text-align:center; padding:4px;"><?= $adaPenerima ? 'Penerima' : 'Nama' ?></th>
					<th bgcolor="#d3d3d3" width="25%" style="text-align:center; padding:4px;">Lampiran</th>
				</tr>
			</thead>
			<tbody>
				<?php $no = 0;
				foreach ($daftar as $surat) {
					$lampiran = trim((string) $surat->lampiran); ?>
					<tr>
						<td style="text-align:center; padding:4px;"><?= ++$no ?></td>
						<td style="text-align:center; padding:4px;"><?= html_escape($surat->$kolomKode) ?></td>
						<td style="text-align:center; padding:4px;"><?= date('d-m-Y', strtotime($surat->$kolomTgl)) ?></td>
						<td style="padding:4px;"><?= html_escape($adaPenerima ? ($surat->id_terima == 58 ? GA_USER_NAME : $surat->penerima) : ($surat->pengaju ?? $surat->nama)) ?></td>
						<td style="text-align:center; padding:4px;">
							<?php if ($lampiran === '') { ?>
								Tidak ada
							<?php } else if (preg_match('~^https?://~i', $lampiran)) { ?>
								<a href="<?= html_escape(html_entity_decode($lampiran, ENT_QUOTES)) ?>" style="color:#0000ff;">Buka lampiran</a>
							<?php } else { ?>
								<?= html_escape($lampiran) ?>
							<?php } ?>
						</td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
	</div>
</body>
