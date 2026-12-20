<?php $comp = !empty($pengaturan->nama_perusahaan) ? $pengaturan->nama_perusahaan : 'PT. Visi Yosindo Medika'; ?>
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Struk <?= htmlspecialchars($trx->no_struk) ?></title>
<style>
body { font-family: 'Courier New', monospace; font-size: 12px; width: 300px; margin: 10px auto; color: #111; }
.c { text-align: center; } .r { text-align: right; } .b { font-weight: bold; }
hr { border: none; border-top: 1px dashed #333; margin: 6px 0; }
table { width: 100%; border-collapse: collapse; } td { padding: 2px 0; vertical-align: top; }
@media print { .no-print { display: none; } body { margin: 0; } }
</style></head><body>
<div class="no-print" style="margin-bottom:10px;text-align:center;"><button onclick="window.print()">Cetak Struk</button></div>
<div class="c b" style="font-size:14px;"><?= htmlspecialchars($comp) ?></div>
<div class="c"><?= htmlspecialchars((string) ($pengaturan->alamat_pajak ?? 'Visi Accounting POS')) ?></div>
<hr>
<div>No: <?= htmlspecialchars($trx->no_struk) ?></div>
<div>Tgl: <?= htmlspecialchars($trx->tgl_transaksi) ?> | Kasir: <?= htmlspecialchars((string) $trx->kasir_nama) ?></div>
<div>Pelanggan: <?= htmlspecialchars((string) $trx->nama_pelanggan) ?></div>
<hr>
<table>
<?php foreach (($trx->items ?? []) as $it): ?>
<tr><td colspan="2"><?= htmlspecialchars($it->nama_barang) ?></td></tr>
<tr><td><?= number_format((float) $it->qty, 0, ',', '.') ?> x <?= number_format((float) $it->harga_satuan, 0, ',', '.') ?></td><td class="r"><?= number_format((float) $it->subtotal_idr, 0, ',', '.') ?></td></tr>
<?php endforeach; ?>
</table>
<hr>
<table>
<tr><td>Subtotal</td><td class="r"><?= number_format((float) $trx->subtotal_idr, 0, ',', '.') ?></td></tr>
<?php if ((float) $trx->diskon_idr > 0): ?><tr><td>Diskon</td><td class="r">-<?= number_format((float) $trx->diskon_idr, 0, ',', '.') ?></td></tr><?php endif; ?>
<?php if ((float) $trx->ppn_idr > 0): ?><tr><td>PPN 11%</td><td class="r"><?= number_format((float) $trx->ppn_idr, 0, ',', '.') ?></td></tr><?php endif; ?>
<tr class="b"><td>TOTAL</td><td class="r">Rp <?= number_format((float) $trx->grand_total_idr, 0, ',', '.') ?></td></tr>
<tr><td><?= htmlspecialchars($trx->metode_bayar) ?></td><td class="r">Rp <?= number_format((float) $trx->bayar_idr, 0, ',', '.') ?></td></tr>
<tr><td>Kembali</td><td class="r">Rp <?= number_format((float) $trx->kembalian_idr, 0, ',', '.') ?></td></tr>
</table>
<hr>
<div class="c">Terima Kasih atas Kepercayaan Anda</div>
</body></html>
