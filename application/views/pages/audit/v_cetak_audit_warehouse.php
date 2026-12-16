<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<title>Lembar Hasil Audit Warehouse <?= $year ?></title>
	<style>
		body { font-family: Arial, sans-serif; font-size: 12px; color: #111; margin: 24px; }
		h2, h4 { margin: 0 0 6px 0; }
		.header { border-bottom: 2px solid #111; padding-bottom: 10px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: flex-end; }
		.meta { margin-bottom: 14px; font-size: 12px; }
		.meta td { padding: 3px 10px 3px 0; }
		table.data { width: 100%; border-collapse: collapse; margin-top: 10px; }
		table.data th, table.data td { border: 1px solid #444; padding: 6px 8px; text-align: left; }
		table.data th { background: #f1f5f9; text-align: center; }
		.text-center { text-align: center !important; }
		.ttd { margin-top: 36px; width: 100%; }
		.ttd td { width: 50%; text-align: center; vertical-align: top; }
		@media print { .no-print { display: none; } }
	</style>
</head>
<body>
	<div class="no-print" style="margin-bottom: 14px;">
		<button onclick="window.print()" style="padding: 8px 16px; cursor: pointer; font-weight: bold;">Cetak / Simpan PDF</button>
	</div>

	<div class="header">
		<div>
			<h2>LEMBAR HASIL AUDIT INTERNAL — STOCK &amp; GUDANG WAREHOUSE <?= $year ?></h2>
			<div>PT Visi Yosindo Medikal | Acuan: Sasaran &amp; Manajemen Mutu Warehouse <?= $year ?> (Target Akurasi &ge; 98%)</div>
		</div>
		<div style="font-size: 11px; color: #555;">Dicetak: <?= date('d/m/Y H:i') ?> WIB</div>
	</div>

	<?php
		$total = count($records);
		$sesuai = 0;
		$temuan = 0;
		foreach ($records as $r) {
			if ($r['status_audit'] === 'Terverifikasi / Sesuai') $sesuai++;
			if ($r['status_audit'] === 'Temuan / Selisih') $temuan++;
		}
		$akurasi = $total > 0 ? round(($sesuai / $total) * 100, 1) : 0;
	?>

	<table class="meta">
		<tr><td><strong>Auditor</strong></td><td>: <?= htmlspecialchars($auditor_name) ?></td><td><strong>Total Item Diuji Petik</strong></td><td>: <?= $total ?> item</td></tr>
		<tr><td><strong>Auditee</strong></td><td>: Fitri Andriani (Warehouse)</td><td><strong>Sesuai / Temuan</strong></td><td>: <?= $sesuai ?> Sesuai / <?= $temuan ?> Selisih (Akurasi: <strong><?= $akurasi ?>%</strong>)</td></tr>
		<?php if (!empty($folder_link)): ?>
		<tr><td><strong>Folder Foto Drive</strong></td><td colspan="3">: <a href="<?= htmlspecialchars($folder_link) ?>" target="_blank"><?= htmlspecialchars($folder_link) ?></a></td></tr>
		<?php endif; ?>
	</table>

	<table class="data">
		<thead>
			<tr>
				<th style="width: 30px;">No</th>
				<th>Nama Barang</th>
				<th>Gudang</th>
				<th>Qty Sistem</th>
				<th>Qty Kartu Stok</th>
				<th>Qty Fisik</th>
				<th>Selisih</th>
				<th>Bukti Foto</th>
				<th>Status Temuan</th>
				<th>Catatan Auditor</th>
			</tr>
		</thead>
		<tbody>
			<?php if (empty($records)): ?>
				<tr><td colspan="10" class="text-center">Belum ada item yang disimpan pada hasil audit warehouse ini.</td></tr>
			<?php else: ?>
				<?php $no = 1; foreach ($records as $r): ?>
					<tr>
						<td class="text-center"><?= $no++ ?></td>
						<td><?= htmlspecialchars($r['nama_barang']) ?></td>
						<td><?= htmlspecialchars($r['nama_gudang']) ?></td>
						<td class="text-center"><?= (int)$r['qty_sistem'] ?></td>
						<td class="text-center"><?= $r['qty_kartu_stok'] !== null ? (int)$r['qty_kartu_stok'] : '-' ?></td>
						<td class="text-center"><?= $r['qty_fisik'] !== null ? (int)$r['qty_fisik'] : '-' ?></td>
						<td class="text-center"><?= (int)$r['selisih'] ?></td>
						<td class="text-center">
							<?php
								$foto = $r['link_foto_fisik'] ?? '';
								if (!empty($foto)) {
									if (preg_match('/\.(jpg|jpeg|png|webp)(\?.*)?$/i', $foto)) {
										echo '<a href="' . htmlspecialchars($foto) . '" target="_blank"><img src="' . htmlspecialchars($foto) . '" style="max-width: 90px; max-height: 65px; object-fit: cover; border: 1px solid #ccc; border-radius: 4px;"></a>';
									} else {
										echo '<a href="' . htmlspecialchars($foto) . '" target="_blank">Lihat Link</a>';
									}
								} else {
									echo '-';
								}
							?>
						</td>
						<td><?= htmlspecialchars($r['status_audit']) ?></td>
						<td><?= htmlspecialchars($r['catatan_audit']) ?></td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>

	<table class="ttd">
		<tr>
			<td>Auditor Internal,<br><br><br><br><strong>( <?= htmlspecialchars($auditor_name) ?> )</strong></td>
			<td>Auditee (Warehouse),<br><br><br><br><strong>( Fitri Andriani )</strong></td>
		</tr>
	</table>
</body>
</html>
