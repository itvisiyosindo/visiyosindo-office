<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice <?= htmlspecialchars((string) ($inv->no_invoice ?? '')) ?> | <?= htmlspecialchars((string) ($pengaturan->nama_perusahaan ?? 'PT. Visi Yosindo Medika')) ?></title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #0f172a; margin: 18px; background: #fff; }
        .no-print { max-width: 850px; margin: 0 auto 12px; display: flex; justify-content: space-between; align-items: center; }
        .btn { padding: 7px 14px; border-radius: 4px; border: 1px solid #cbd5e1; cursor: pointer; text-decoration: none; font-size: 12px; font-weight: bold; }
        .btn-red { background: #c62828; color: #fff; border-color: #c62828; }
        .sheet { max-width: 850px; margin: 0 auto; border: 1px solid #cbd5e1; padding: 20px 26px; position: relative; }
        .watermark { position: absolute; top: 42%; left: 50%; transform: translate(-50%,-50%) rotate(-25deg); font-size: 64px; font-weight: 900; opacity: 0.10; pointer-events: none; letter-spacing: 6px; }
        .kop { width: 100%; max-height: 115px; object-fit: contain; margin-bottom: 10px; }
        .grid-2 { display: flex; justify-content: space-between; gap: 24px; margin-bottom: 14px; }
        .inv-title { font-size: 26px; font-weight: 800; color: #1e293b; letter-spacing: 1px; margin-bottom: 6px; }
        .tbl { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .tbl th, .tbl td { border: 1px solid #cbd5e1; padding: 7px 9px; }
        .tbl th { background: #f1f5f9; text-transform: uppercase; font-size: 11px; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .va-box { border: 1px solid #334155; padding: 10px 12px; border-radius: 4px; background: #f8fafc; font-size: 11.5px; }
        @media print {
            .no-print { display: none !important; }
            .sheet { border: none; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <div>
            <a class="btn" href="<?= base_url('acc_penjualan/print_invoice/' . (int) $inv->id_invoice . '?batch=' . ($show_batch ? '0' : '1')) ?>">
                <?= $show_batch ? 'Sembunyikan Batch/Exp' : 'Tampilkan Batch/Exp' ?>
            </a>
        </div>
        <button class="btn btn-red" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        <?php if ($inv->status_posting === 'VOID'): ?>
            <div class="watermark" style="color:#dc2626;">VOID</div>
        <?php elseif ($inv->status_bayar === 'PAID'): ?>
            <div class="watermark" style="color:#059669;">LUNAS</div>
        <?php endif; ?>

        <?php if (file_exists(FCPATH . 'assets/img/kop_surat.png')): ?>
            <img src="<?= base_url('assets/img/kop_surat.png') ?>" class="kop" alt="Kop Surat">
        <?php else: ?>
            <div style="border-bottom:2px solid #1e293b; padding-bottom:8px; margin-bottom:12px;">
                <strong style="font-size:16px;"><?= htmlspecialchars((string) ($pengaturan->nama_perusahaan ?? 'PT. Visi Yosindo Medika')) ?></strong>
            </div>
        <?php endif; ?>

        <div class="grid-2">
            <div style="width:48%;">
                <strong>Kepada Yth:</strong><br>
                <div style="font-size:13.5px; font-weight:bold; margin:4px 0;"><?= htmlspecialchars((string) ($inv->nama_customer ?? '-')) ?></div>
                <div><?= nl2br(htmlspecialchars((string) (($inv->alamat_pajak ?? '') ?: ($inv->alamat_customer ?? '-')))) ?></div>
                <?php if (!empty($inv->contact)): ?><div>Telp: <?= htmlspecialchars((string) $inv->contact) ?></div><?php endif; ?>
                <?php if (!empty($inv->npwp_16)): ?><div>NPWP: <?= htmlspecialchars((string) $inv->npwp_16) ?></div><?php endif; ?>
            </div>
            <div style="width:46%;">
                <div class="inv-title">INVOICE</div>
                <table style="width:100%; border-collapse:collapse;">
                    <tr><td style="width:130px;"><strong>No. Invoice</strong></td><td>: <?= htmlspecialchars((string) ($inv->no_invoice ?? '-')) ?></td></tr>
                    <tr><td><strong>Tanggal</strong></td><td>: <?= !empty($inv->tgl_invoice) ? date('d/m/Y', strtotime($inv->tgl_invoice)) : '-' ?></td></tr>
                    <tr><td><strong>Jatuh Tempo</strong></td><td>: <?= !empty($inv->tgl_jatuh_tempo) ? date('d/m/Y', strtotime($inv->tgl_jatuh_tempo)) : '-' ?></td></tr>
                    <tr><td><strong>No. PO</strong></td><td>: <?= htmlspecialchars((string) (($inv->no_po ?? '') ?: '-')) ?></td></tr>
                    <tr><td><strong>Syarat Bayar</strong></td><td>: <?= htmlspecialchars((string) (($inv->nama_syarat_pembayaran ?? '') ?: '-')) ?></td></tr>
                    <tr><td><strong>Salesperson</strong></td><td>: <?= htmlspecialchars((string) (($inv->nama_marketing ?? '') ?: '-')) ?></td></tr>
                </table>
            </div>
        </div>

        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:35px;">No</th>
                    <th style="width:110px;">Kode</th>
                    <th>Nama Barang</th>
                    <?php if ($show_batch): ?><th>Batch / Exp</th><?php endif; ?>
                    <th class="num" style="width:65px;">Qty</th>
                    <th style="width:65px;">Satuan</th>
                    <th class="num" style="width:115px;">Harga (<?= htmlspecialchars((string) ($inv->currency_code ?? 'IDR')) ?>)</th>
                    <th class="num" style="width:95px;">Diskon</th>
                    <th class="num" style="width:125px;">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inv->items as $i => $it): ?>
                    <tr>
                        <td style="text-align:center;"><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars((string) ($it->kode_barang ?? '-')) ?></td>
                        <td><?= htmlspecialchars((string) ($it->nama_barang ?? '-')) ?></td>
                        <?php if ($show_batch): ?>
                            <td style="font-size:11px;">
                                <?php
                                $bFound = [];
                                foreach ($inv->batches as $bt) {
                                    if ((int) $bt->id_barang === (int) $it->id_barang) {
                                        $bFound[] = ($bt->no_batch ?: '-') . ($bt->exp_date && $bt->exp_date !== '0000-00-00' ? ' (Exp: ' . date('d/m/Y', strtotime($bt->exp_date)) . ')' : '');
                                    }
                                }
                                echo $bFound ? htmlspecialchars(implode(', ', $bFound)) : '-';
                                ?>
                            </td>
                        <?php endif; ?>
                        <td class="num"><?= number_format((float) $it->qty, 0, ',', '.') ?></td>
                        <td><?= htmlspecialchars((string) (($it->nama_satuan ?? '') ?: 'Unit')) ?></td>
                        <td class="num"><?= number_format((float) $it->harga, 2, ',', '.') ?></td>
                        <td class="num"><?= (float) $it->discount > 0 ? number_format((float) $it->discount, 2, ',', '.') : '-' ?></td>
                        <td class="num"><?= number_format((float) $it->harga_total, 2, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="grid-2">
            <div style="width:54%;">
                <div style="margin-bottom:10px;">
                    <strong>Terbilang:</strong><br>
                    <em><?= function_exists('terbilang') ? htmlspecialchars((string) terbilang(($inv->currency_code ?? 'IDR') === 'USD' ? 2 : 1, (int) round((float) $inv->grand_total_dec))) : number_format((float) $inv->grand_total_dec, 0, ',', '.') ?></em>
                </div>
                <?php if (!empty($inv->virtual_accounts)): ?>
                    <div class="va-box">
                        <strong>Pembayaran Mohon Transfer ke Rekening PT. Visi Yosindo Medikal:</strong><br>
                        <?php foreach ($inv->virtual_accounts as $va): ?>
                            <div><strong><?= htmlspecialchars((string) ($va->nama_bank ?? '-')) ?></strong> : <?= htmlspecialchars((string) ($va->no_va ?? '-')) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div style="width:42%;">
                <table class="tbl" style="margin-bottom:0;">
                    <tr><th>Sub Total</th><td class="num"><?= number_format((float) $inv->subtotal_dec, 2, ',', '.') ?></td></tr>
                    <?php if ((float) $inv->diskon_dec > 0): ?>
                        <tr><th>Diskon</th><td class="num"><?= number_format((float) $inv->diskon_dec, 2, ',', '.') ?></td></tr>
                    <?php endif; ?>
                    <tr><th>DPP</th><td class="num"><?= number_format((float) $inv->dpp_dec, 2, ',', '.') ?></td></tr>
                    <?php if ((float) $inv->dpp_nilai_lain_dec > 0 && (float) $inv->dpp_nilai_lain_dec != (float) $inv->dpp_dec): ?>
                        <tr><th>DPP Nilai Lain (11/12)</th><td class="num"><?= number_format((float) $inv->dpp_nilai_lain_dec, 2, ',', '.') ?></td></tr>
                    <?php endif; ?>
                    <tr><th>PPN (Kode <?= htmlspecialchars((string) ($inv->kode_trx_pajak ?? '04')) ?>)</th><td class="num"><?= number_format((float) $inv->ppn_dec, 2, ',', '.') ?></td></tr>
                    <tr><th>Biaya Pengiriman</th><td class="num"><?= number_format((float) $inv->ongkir_dec, 2, ',', '.') ?></td></tr>
                    <tr style="background:#f1f5f9;"><th>Grand Total (<?= htmlspecialchars((string) ($inv->currency_code ?? 'IDR')) ?>)</th><th class="num"><?= number_format((float) $inv->grand_total_dec, 2, ',', '.') ?></th></tr>
                    <?php if ((int) $inv->ppn_dipungut_pemungut === 1): ?>
                        <tr><th>Tagihan Net (PPN Dipungut Pemungut)</th><th class="num"><?= number_format((float) $inv->piutang_tagih_dec, 2, ',', '.') ?></th></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <div style="display:flex; justify-content:flex-end; margin-top:26px;">
            <div style="width:220px; text-align:center;">
                <div>Hormat Kami,</div>
                <div style="height:64px;"></div>
                <div style="border-top:1px solid #334155; padding-top:4px;"><strong>Meilina Safitri</strong></div>
            </div>
        </div>
        <?php if ($show_ttd): ?>
            <div style="margin-top:14px; font-size:10.5px; color:#475569;">
                *Dokumen ini dicetak dari OFFICE SYSTEM VYM secara sah.
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
