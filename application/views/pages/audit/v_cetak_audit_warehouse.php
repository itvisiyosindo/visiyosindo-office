<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<title>Lembar Hasil Audit Warehouse <?= $year ?></title>
	<style>
		@page { size: A4 landscape; margin: 12mm 14mm; }
		body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 14px; background: #fff; }
		.kop-wrapper { text-align: center; margin-bottom: 10px; }
		.kop-wrapper img { width: 100%; max-height: 100px; object-fit: contain; }
		.doc-title { text-align: center; margin: 8px 0 12px 0; }
		.doc-title h2 { margin: 0; font-size: 15px; letter-spacing: 0.4px; color: #0f172a; text-transform: uppercase; }
		.doc-title .sub { font-size: 11px; color: #475569; margin-top: 3px; }
		.meta-box { width: 100%; border-collapse: collapse; margin-bottom: 12px; background: #f8fafc; border: 1px solid #cbd5e1; }
		.meta-box td { padding: 5px 10px; font-size: 11px; border: 1px solid #e2e8f0; }
		.meta-box td.lbl { font-weight: 700; color: #334155; width: 16%; background: #f1f5f9; }
		table.data { width: 100%; border-collapse: collapse; margin-top: 8px; table-layout: fixed; word-wrap: break-word; }
		table.data th, table.data td { border: 1px solid #94a3b8; padding: 6px 7px; vertical-align: middle; }
		table.data th { background: #1e3a8a; color: #ffffff; text-align: center; font-size: 11px; font-weight: 600; }
		table.data tbody tr:nth-child(even) { background: #f8fafc; }
		.text-center { text-align: center !important; }
		.badge { display: inline-block; padding: 2px 7px; border-radius: 4px; font-size: 10px; font-weight: 700; }
		.status-ikon { display: block; width: 22px; height: 22px; margin: 0 auto 3px; }
		.oleh { font-size: 9.5px; color: #475569; margin-top: 2px; }
		.badge-ok { background: #dcfce7; color: #166534; }
		.badge-obs { background: #fef3c7; color: #92400e; }
		.badge-err { background: #fee2e2; color: #991b1b; }
		.badge-def { background: #e2e8f0; color: #475569; }
		.ttd { margin-top: 34px; width: 100%; page-break-inside: avoid; }
		.ttd td { width: 50%; text-align: center; vertical-align: top; font-size: 11.5px; }
		.no-print { margin-bottom: 14px; display: flex; justify-content: flex-end; gap: 8px; }
		.btn-print { padding: 8px 18px; background: #1d4ed8; color: #fff; border: none; border-radius: 6px; font-weight: 700; cursor: pointer; font-size: 12px; }
		@media print {
			body { padding: 0; }
			.no-print { display: none; }
		}
	</style>
</head>
<body>
	<div class="no-print">
		<button class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
	</div>

	<div class="kop-wrapper">
		<img src="<?= base_url('assets/img/kop_surat_vym_underline.png') ?>" alt="Kop Surat PT Visi Yosindo Medikal">
	</div>

	<div class="doc-title">
		<h2>Lembar Hasil Audit Internal &mdash; Stock &amp; Gudang Warehouse <?= $year ?></h2>
		<div class="sub">No. Dokumen: FM-VYM-AUD-WH-<?= $year ?> &nbsp;|&nbsp; Acuan: Sasaran &amp; Manajemen Mutu Warehouse <?= $year ?> (Target Akurasi &ge; 98%)</div>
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

	<table class="meta-box">
		<tr>
			<td class="lbl">Auditor Internal</td>
			<td><?= htmlspecialchars($auditor_name) ?></td>
			<td class="lbl">Tanggal Cetak</td>
			<td><?= date('d/m/Y H:i') ?> WIB</td>
		</tr>
		<tr>
			<td class="lbl">Auditee</td>
			<td>Fitri Andriani (Warehouse)</td>
			<td class="lbl">Hasil Uji Petik</td>
			<td><strong><?= $total ?></strong> Item &nbsp;|&nbsp; <?= $sesuai ?> Sesuai &nbsp;|&nbsp; <?= $temuan ?> Selisih &nbsp;|&nbsp; Akurasi: <strong><?= $akurasi ?>%</strong></td>
		</tr>
		<?php if (!empty($folder_link)): ?>
		<tr>
			<td class="lbl">Folder Foto Drive</td>
			<td colspan="3"><a href="<?= htmlspecialchars($folder_link) ?>" target="_blank"><?= htmlspecialchars($folder_link) ?></a></td>
		</tr>
		<?php endif; ?>
	</table>

	<table class="data">
		<thead>
			<tr>
				<th style="width: 28px;">No</th>
				<th>Nama Barang</th>
				<th style="width: 110px;">Gudang</th>
				<th style="width: 55px;">Sistem</th>
				<th style="width: 60px;">Kartu Stok</th>
				<th style="width: 55px;">Fisik</th>
				<th style="width: 50px;">Selisih</th>
				<th style="width: 95px;">Bukti Foto</th>
				<th style="width: 110px;">Status Temuan</th>
				<th>Catatan Auditor</th>
				<th>Tanggapan Gudang</th>
			</tr>
		</thead>
		<tbody>
			<?php if (empty($records)): ?>
				<tr><td colspan="11" class="text-center" style="padding: 20px; color: #64748b;">Belum ada item yang disimpan pada hasil audit warehouse ini.</td></tr>
			<?php else: ?>
				<?php $no = 1; foreach ($records as $r): ?>
					<?php
						$st = $r['status_audit'] ?? 'Belum Diaudit';
						$badgeCls = 'badge-def';
						$ikonWarna = '#64748b';
						$ikonPath = 'M7 12h10';
						if ($st === 'Terverifikasi / Sesuai') { $badgeCls = 'badge-ok'; $ikonWarna = '#16a34a'; $ikonPath = 'M6.5 12.5l3.7 3.7 7.3-8'; }
						elseif ($st === 'Observasi') { $badgeCls = 'badge-obs'; $ikonWarna = '#d97706'; $ikonPath = 'M4.5 12q7.5-9 15 0q-7.5 9-15 0zM12 11.9v.2'; }
						elseif ($st === 'Temuan / Selisih') { $badgeCls = 'badge-err'; $ikonWarna = '#dc2626'; $ikonPath = 'M8 8l8 8M16 8l-8 8'; }
					?>
					<tr>
						<td class="text-center"><?= $no++ ?></td>
						<td><strong><?= htmlspecialchars($r['nama_barang']) ?></strong></td>
						<td><?= htmlspecialchars($r['nama_gudang']) ?></td>
						<td class="text-center"><?= (int)$r['qty_sistem'] ?></td>
						<td class="text-center"><?= $r['qty_kartu_stok'] !== null ? (int)$r['qty_kartu_stok'] : '-' ?></td>
						<td class="text-center"><?= $r['qty_fisik'] !== null ? (int)$r['qty_fisik'] : '-' ?></td>
						<td class="text-center" style="font-weight: 700; color: <?= (int)$r['selisih'] === 0 ? '#166534' : '#dc2626' ?>;">
							<?= (int)$r['selisih'] > 0 ? '+' . (int)$r['selisih'] : (int)$r['selisih'] ?>
						</td>
						<td class="text-center">
							<?php
								$foto = $r['link_foto_fisik'] ?? '';
								if (!empty($foto)) {
									if (preg_match('/\.(jpg|jpeg|png|webp|gif|bmp|jfif)(\?.*)?$/i', $foto)) {
										echo '<a href="' . htmlspecialchars($foto) . '" target="_blank"><img src="' . htmlspecialchars($foto) . '" style="width: 75px; height: 55px; object-fit: cover; border: 1px solid #cbd5e1; border-radius: 4px; display: block; margin: 0 auto;"></a>';
									} else {
										echo '<a href="' . htmlspecialchars($foto) . '" target="_blank" style="font-size: 10px;">Lihat Link</a>';
									}
								} else {
									echo '-';
								}
							?>
						</td>
						<td class="text-center">
							<svg class="status-ikon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="<?= $ikonWarna ?>"/><path d="<?= $ikonPath ?>" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
							<span class="badge <?= $badgeCls ?>"><?= htmlspecialchars($st) ?></span>
							<?php if ($st !== 'Belum Diaudit' && !empty($r['audited_by_name'])): ?><div class="oleh">Oleh: <?= preg_match('/general affair|novemby/i', $r['audited_by_name']) ? 'Auditor' : htmlspecialchars($r['audited_by_name']) ?></div><?php endif; ?>
						</td>
						<td><?= htmlspecialchars($r['catatan_audit']) ?></td>
						<td>
							<?php $riwayat = $tanggapan[$r['id_barang'] . '_' . $r['id_gudang']] ?? []; $t = end($riwayat); ?>
							<?php if (!$t): ?>
								-
							<?php else: ?>
								<?= nl2br(htmlspecialchars((string)$t['keterangan'])) ?>
								<?php if (!empty($t['link_bukti'])): ?><div><a href="<?= htmlspecialchars($t['link_bukti']) ?>" target="_blank">Foto/link perbaikan</a></div><?php endif; ?>
								<div class="oleh">Oleh: <?= htmlspecialchars((string)$t['dibuat_nama']) ?>, <?= date('d/m/Y H:i', strtotime($t['dibuat_pada'])) ?></div>
								<div class="oleh">
									<?php if ($t['hasil'] === 'Menunggu'): ?>
										<strong>Menunggu diperiksa auditor</strong>
									<?php else: ?>
										<strong><?= htmlspecialchars($t['hasil']) ?></strong> oleh <?= htmlspecialchars((string)$t['diperiksa_nama']) ?>, <?= date('d/m/Y H:i', strtotime($t['diperiksa_pada'])) ?><?= !empty($t['balasan_auditor']) ? ': ' . nl2br(htmlspecialchars($t['balasan_auditor'])) : '' ?>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>

	<table class="ttd">
		<tr>
			<td>
				Mengetahui / Auditor Internal,<br><br><br><br><br>
				<strong><u><?= htmlspecialchars($auditor_name) ?></u></strong><br>
				<span style="font-size: 10px; color: #64748b;">General Affair / Lead Auditor</span>
			</td>
			<td>
				Auditee (Warehouse),<br><br><br><br><br>
				<strong><u>Fitri Andriani</u></strong><br>
				<span style="font-size: 10px; color: #64748b;">Staff Warehouse</span>
			</td>
		</tr>
	</table>
</body>
</html>
