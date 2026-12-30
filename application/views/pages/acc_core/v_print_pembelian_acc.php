<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <?php
    $companyName = (string) ($pengaturan->nama_perusahaan ?? 'PT. Visi Yosindo Medika');
    $jenisFaktur = strtoupper((string) ($bill->jenis_faktur ?? 'REGULER'));
    $modePajak   = strtoupper((string) ($bill->mode_pajak ?? ((int) $bill->is_kena_ppn === 1 ? 'PPN_EXCLUDE' : 'NON_PPN')));
    $docTitle    = $jenisFaktur === 'PROFORMA' ? 'PROFORMA PEMBELIAN' : ($jenisFaktur === 'FAKTUR_DIMUKA' ? 'FAKTUR PEMBELIAN DI MUKA' : 'VOUCHER FAKTUR PEMBELIAN (AP BILL)');
    $curr        = (string) ($bill->currency_code ?? 'IDR');
    ?>
    <title><?= htmlspecialchars($docTitle . ' ' . $bill->no_bill) ?> | <?= htmlspecialchars($companyName) ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #0f172a; margin: 16px; background: #f1f5f9; }
        .no-print { max-width: 860px; margin: 0 auto 12px; display: flex; justify-content: space-between; align-items: center; background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 14px; }
        .btn { padding: 6px 14px; border-radius: 4px; border: 1px solid #2563eb; background: #2563eb; color: #fff; cursor: pointer; font-weight: 600; font-size: 12px; }
        .sheet { max-width: 860px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; padding: 22px 28px; position: relative; }
        .watermark { position: absolute; top: 44%; left: 50%; transform: translate(-50%,-50%) rotate(-25deg); font-size: 60px; font-weight: 900; opacity: 0.08; pointer-events: none; letter-spacing: 6px; }
        .hdr { display: flex; justify-content: space-between; border-bottom: 2px solid #1e3a8a; padding-bottom: 10px; margin-bottom: 14px; }
        .doc-title { font-size: 18px; font-weight: 800; color: #1e3a8a; }
        .grid-2 { display: flex; justify-content: space-between; gap: 20px; margin-bottom: 14px; }
        .tbl { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .tbl th, .tbl td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .tbl th { background: #f1f5f9; font-size: 11px; text-transform: uppercase; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .sig-grid { display: flex; justify-content: space-between; margin-top: 32px; text-align: center; }
        .sig-col { width: 30%; }
        .sig-space { height: 64px; }
        .sig-line { border-top: 1px solid #334155; padding-top: 4px; font-weight: 600; }
        @media print {
            body { background: #fff; margin: 0; }
            .no-print { display: none !important; }
            .sheet { border: none; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <div><strong><?= htmlspecialchars($docTitle) ?></strong> &mdash; <?= htmlspecialchars($bill->no_bill) ?></div>
        <button class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        <?php if ($bill->status_posting === 'VOID'): ?>
            <div class="watermark" style="color:#dc2626;">VOID</div>
        <?php elseif ($bill->status_bayar === 'PAID'): ?>
            <div class="watermark" style="color:#059669;">LUNAS</div>
        <?php endif; ?>

        <div class="hdr">
            <div>
                <div style="font-size:15px; font-weight:800;"><?= htmlspecialchars($companyName) ?></div>
                <div style="font-size:11px; color:#475569;"><?= htmlspecialchars((string) ($pengaturan->alamat_pajak ?? 'Accounting & Finance Department')) ?></div>
            </div>
            <div style="text-align:right;">
                <div class="doc-title"><?= htmlspecialchars($docTitle) ?></div>
                <div style="font-size:11.5px;">No. Bill: <strong><?= htmlspecialchars($bill->no_bill) ?></strong></div>
            </div>
        </div>

        <div class="grid-2">
            <div style="width:48%;">
                <table style="width:100%; border-collapse:collapse; font-size:11.5px;">
                    <tr><td style="width:130px;"><strong>Pemasok</strong></td><td>: <?= htmlspecialchars($bill->nama_pemasok) ?></td></tr>
                    <tr><td><strong>NPWP Pemasok</strong></td><td>: <?= htmlspecialchars((string) ($bill->npwp_pemasok ?: '-')) ?></td></tr>
                    <tr><td><strong>No. Faktur Supplier</strong></td><td>: <?= htmlspecialchars((string) ($bill->no_faktur_supplier ?: '-')) ?></td></tr>
                    <tr><td><strong>No. Faktur Pajak</strong></td><td>: <?= htmlspecialchars((string) ($bill->no_faktur_pajak ?: '-')) ?></td></tr>
                </table>
            </div>
            <div style="width:48%;">
                <table style="width:100%; border-collapse:collapse; font-size:11.5px;">
                    <tr><td style="width:130px;"><strong>Tanggal Bill</strong></td><td>: <?= date('d/m/Y', strtotime($bill->tgl_bill)) ?></td></tr>
                    <tr><td><strong>Jatuh Tempo</strong></td><td>: <?= !empty($bill->tgl_jatuh_tempo) ? date('d/m/Y', strtotime($bill->tgl_jatuh_tempo)) : '-' ?></td></tr>
                    <tr><td><strong>Mata Uang / Kurs</strong></td><td>: <?= htmlspecialchars($curr) ?> (Kurs: <?= number_format((float) $bill->kurs, 2, ',', '.') ?>)</td></tr>
                    <tr><td><strong>Mode Pajak / Status</strong></td><td>: <?= htmlspecialchars($modePajak) ?> &bull; <?= htmlspecialchars($bill->status_posting) ?> / <?= htmlspecialchars($bill->status_bayar) ?></td></tr>
                </table>
            </div>
        </div>

        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:32px;">No</th>
                    <th style="width:75px;">Tipe</th>
                    <th>Nama Barang / Jasa / Beban</th>
                    <th class="num" style="width:65px;">Qty</th>
                    <th style="width:65px;">Satuan</th>
                    <th class="num" style="width:115px;">Harga (<?= htmlspecialchars($curr) ?>)</th>
                    <th class="num" style="width:90px;">Diskon</th>
                    <th class="num" style="width:125px;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bill->lines as $idx => $ln): ?>
                    <tr>
                        <td style="text-align:center;"><?= $idx + 1 ?></td>
                        <td style="text-align:center; font-size:10.5px;"><?= htmlspecialchars($ln->tipe_baris) ?></td>
                        <td>
                            <?= htmlspecialchars($ln->nama_item) ?>
                            <?php if (!empty($ln->no_batch)): ?><br><small style="color:#64748b;">Batch: <?= htmlspecialchars($ln->no_batch) ?></small><?php endif; ?>
                        </td>
                        <td class="num"><?= abs((float) $ln->qty - round((float) $ln->qty)) < 0.0001 ? number_format((float) $ln->qty, 0, ',', '.') : number_format((float) $ln->qty, 2, ',', '.') ?></td>
                        <td><?= htmlspecialchars((string) ($ln->satuan ?: '-')) ?></td>
                        <td class="num"><?= number_format(round((float) $ln->harga_satuan_orig), 0, ',', '.') ?></td>
                        <td class="num"><?= (float) $ln->diskon_orig > 0 ? number_format(round((float) $ln->diskon_orig), 0, ',', '.') : '-' ?></td>
                        <td class="num"><?= number_format(round((float) $ln->subtotal_orig), 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="grid-2">
            <div style="width:54%;">
                <div><strong>Terbilang Hutang Bersih:</strong><br>
                    <em><?= function_exists('terbilang') ? htmlspecialchars((string) terbilang($curr === 'USD' ? 2 : 1, (int) round((float) $bill->hutang_bayar_orig))) : number_format(round((float) $bill->hutang_bayar_orig), 0, ',', '.') ?></em>
                </div>
                <?php if (!empty($bill->catatan)): ?>
                    <div style="margin-top:10px; font-size:11px; color:#475569;"><strong>Catatan:</strong><br><?= nl2br(htmlspecialchars((string) $bill->catatan)) ?></div>
                <?php endif; ?>
            </div>
            <div style="width:43%;">
                <table class="tbl" style="margin-bottom:0;">
                    <tr><th>Subtotal</th><td class="num"><?= number_format(round((float) $bill->subtotal_orig), 0, ',', '.') ?></td></tr>
                    <?php if ((float) $bill->diskon_orig > 0): ?>
                        <tr><th>Diskon Header</th><td class="num">- <?= number_format(round((float) $bill->diskon_orig), 0, ',', '.') ?></td></tr>
                    <?php endif; ?>
                    <tr><th>DPP</th><td class="num"><?= number_format(round((float) $bill->dpp_orig), 0, ',', '.') ?></td></tr>
                    <?php if ((float) $bill->ppn_orig > 0): ?>
                        <tr><th>PPN Masukan (<?= number_format((float) $bill->tarif_ppn, 0) ?>%)</th><td class="num"><?= number_format(round((float) $bill->ppn_orig), 0, ',', '.') ?></td></tr>
                    <?php endif; ?>
                    <?php if ((float) $bill->biaya_lain_orig > 0): ?>
                        <tr><th>Biaya Lain</th><td class="num"><?= number_format(round((float) $bill->biaya_lain_orig), 0, ',', '.') ?></td></tr>
                    <?php endif; ?>
                    <tr style="background:#f1f5f9;"><th>Grand Total</th><th class="num"><?= number_format(round((float) $bill->grand_total_orig), 0, ',', '.') ?></th></tr>
                    <?php if ((float) $bill->pph_orig > 0): ?>
                        <tr><th>Potongan <?= htmlspecialchars($bill->pph_jenis) ?> (<?= number_format((float) $bill->pph_tarif, 1) ?>%)</th><td class="num" style="color:#b91c1c;">- <?= number_format(round((float) $bill->pph_orig), 0, ',', '.') ?></td></tr>
                    <?php endif; ?>
                    <?php if ((float) ($bill->dp_potong_orig ?? 0) > 0): ?>
                        <tr><th>Potongan DP Pemasok</th><td class="num" style="color:#059669;">- <?= number_format(round((float) $bill->dp_potong_orig), 0, ',', '.') ?></td></tr>
                    <?php endif; ?>
                    <tr style="background:#eff6ff;"><th>Hutang Bersih (<?= htmlspecialchars($curr) ?>)</th><th class="num"><?= number_format(round((float) $bill->hutang_bayar_orig), 0, ',', '.') ?></th></tr>
                </table>
            </div>
        </div>

        <div class="sig-grid">
            <div class="sig-col"><div>Dibuat Oleh,</div><div class="sig-space"></div><div class="sig-line">Admin Pembelian / AP</div></div>
            <div class="sig-col"><div>Diperiksa Oleh,</div><div class="sig-space"></div><div class="sig-line">Accounting &amp; Tax</div></div>
            <div class="sig-col"><div>Disetujui Oleh,</div><div class="sig-space"></div><div class="sig-line"><?= htmlspecialchars((string) (($pengaturan->nama_penandatangan ?? '') ?: 'Finance Manager')) ?></div></div>
        </div>
    </div>
</body>
</html>
