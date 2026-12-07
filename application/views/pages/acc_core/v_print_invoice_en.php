<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <?php
    $jenisFaktur = strtoupper((string) ($inv->jenis_faktur ?? 'REGULER'));
    $modePajak   = strtoupper((string) ($inv->mode_pajak ?? 'PPN_EXCLUDE'));
    $docTitle    = $jenisFaktur === 'PROFORMA' ? 'PROFORMA INVOICE' : ($jenisFaktur === 'FAKTUR_DIMUKA' ? 'ADVANCE INVOICE' : 'COMMERCIAL INVOICE');
    $companyName = (string) ($pengaturan->nama_perusahaan ?? 'PT. Visi Yosindo Medika');
    $signerName  = (string) (($pengaturan->nama_penandatangan ?? '') ?: 'Meilina Safitri');
    $signerRole  = (string) (($pengaturan->jabatan_penandatangan ?? '') ?: 'Finance & Accounting');
    $ttdUrl      = (!empty($pengaturan->ttd_image_path) && file_exists(FCPATH . $pengaturan->ttd_image_path)) ? base_url($pengaturan->ttd_image_path) : '';
    $capUrl      = (!empty($pengaturan->cap_image_path) && file_exists(FCPATH . $pengaturan->cap_image_path)) ? base_url($pengaturan->cap_image_path) : '';
    $basePrint   = base_url('acc_penjualan/print_invoice/' . (int) $inv->id_invoice);
    $qBatch      = $show_batch ? '1' : '0';
    $qKop        = $show_kop ? '1' : '0';
    $isNonPpn    = !empty($is_non_ppn);
    $showTtd     = !empty($show_ttd);
    $showCap     = !empty($show_cap);
    $currCode    = (string) ($inv->currency_code ?? 'USD');
    $tagihAmt    = ((float) ($inv->dp_potong_dec ?? 0) > 0 || (int) ($inv->ppn_dipungut_pemungut ?? 0) === 1) ? (float) $inv->piutang_tagih_dec : (float) $inv->grand_total_dec;
    ?>
    <title><?= htmlspecialchars($docTitle . ' ' . ($inv->no_invoice ?? '')) ?> | <?= htmlspecialchars($companyName) ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #0f172a; margin: 16px; background: #f1f5f9; }
        .no-print { max-width: 860px; margin: 0 auto 12px; background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 14px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; }
        .no-print-group { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
        .btn { padding: 5px 10px; border-radius: 4px; border: 1px solid #cbd5e1; background: #fff; color: #1e293b; cursor: pointer; text-decoration: none; font-size: 11.5px; font-weight: 600; display: inline-block; }
        .btn.active { background: #1d4ed8; color: #fff; border-color: #1d4ed8; }
        .btn-primary { background: #2563eb; color: #fff; border-color: #2563eb; }
        .sheet { max-width: 860px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; padding: 24px 30px; position: relative; box-shadow: 0 2px 8px rgba(15,23,42,.06); }
        .watermark { position: absolute; top: 44%; left: 50%; transform: translate(-50%,-50%) rotate(-25deg); font-size: 62px; font-weight: 900; opacity: 0.08; pointer-events: none; letter-spacing: 6px; }
        .kop { width: 100%; max-height: 118px; object-fit: contain; margin-bottom: 10px; }
        .grid-2 { display: flex; justify-content: space-between; gap: 22px; margin-bottom: 14px; }
        .inv-title { font-size: 22px; font-weight: 800; color: #1e3a8a; letter-spacing: 1px; margin-bottom: 6px; }
        .meta-tbl { width: 100%; border-collapse: collapse; font-size: 11.5px; }
        .meta-tbl td { padding: 2px 0; vertical-align: top; }
        .tbl { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .tbl th, .tbl td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .tbl th { background: #f1f5f9; text-transform: uppercase; font-size: 10.5px; color: #1e293b; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .va-box { border: 1px solid #334155; padding: 9px 12px; border-radius: 4px; background: #f8fafc; font-size: 11px; line-height: 1.5; }
        .sig-wrap { display: flex; justify-content: flex-end; margin-top: 22px; }
        .sig-box { width: 240px; text-align: center; }
        .sig-stage { position: relative; height: 84px; display: flex; align-items: center; justify-content: center; margin: 4px 0; }
        .sig-ttd { max-height: 76px; max-width: 175px; object-fit: contain; position: relative; z-index: 2; }
        .sig-cap { max-height: 82px; max-width: 110px; object-fit: contain; position: absolute; left: 16px; top: 2px; z-index: 3; opacity: 0.88; mix-blend-mode: multiply; }
        .sig-line { border-top: 1px solid #334155; padding-top: 4px; }
        @media print {
            body { background: #fff; margin: 0; }
            .no-print { display: none !important; }
            .sheet { border: none; padding: 0; box-shadow: none; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <div class="no-print-group">
            <a class="btn <?= $tpl === 'english_ttd_cap' ? 'active' : '' ?>" href="<?= $basePrint . '?tpl=english_ttd_cap&batch=' . $qBatch . '&kop=' . $qKop ?>">English (Sign+Stamp)</a>
            <a class="btn <?= $tpl === 'english_ttd' ? 'active' : '' ?>" href="<?= $basePrint . '?tpl=english_ttd&batch=' . $qBatch . '&kop=' . $qKop ?>">English (Sign Only)</a>
            <a class="btn <?= $tpl === 'english_polos' ? 'active' : '' ?>" href="<?= $basePrint . '?tpl=english_polos&batch=' . $qBatch . '&kop=' . $qKop ?>">English (Plain)</a>
            <a class="btn" href="<?= $basePrint . '?tpl=ppn_ttd_cap&batch=' . $qBatch . '&kop=' . $qKop ?>">Indonesian Version</a>
        </div>
        <div class="no-print-group">
            <a class="btn" href="<?= $basePrint . '?tpl=' . urlencode($tpl) . '&batch=' . ($show_batch ? '0' : '1') . '&kop=' . $qKop ?>">
                <?= $show_batch ? 'Hide Batch/Exp' : '+ Batch/Exp' ?>
            </a>
            <a class="btn" href="<?= $basePrint . '?tpl=' . urlencode($tpl) . '&batch=' . $qBatch . '&kop=' . ($show_kop ? '0' : '1') ?>">
                <?= $show_kop ? 'Letterhead: ON' : 'Letterhead: OFF' ?>
            </a>
            <button class="btn btn-primary" onclick="window.print()">Print / Save PDF</button>
        </div>
    </div>

    <div class="sheet">
        <?php if ($inv->status_posting === 'VOID'): ?>
            <div class="watermark" style="color:#dc2626;">VOID</div>
        <?php elseif ($jenisFaktur === 'PROFORMA'): ?>
            <div class="watermark" style="color:#2563eb;">PROFORMA</div>
        <?php elseif ($inv->status_bayar === 'PAID'): ?>
            <div class="watermark" style="color:#059669;">PAID</div>
        <?php endif; ?>

        <?php if ($show_kop): ?>
            <?php if (file_exists(FCPATH . 'assets/img/kop_surat.png')): ?>
                <img src="<?= base_url('assets/img/kop_surat.png') ?>" class="kop" alt="Letterhead">
            <?php elseif (file_exists(FCPATH . 'assets/img/kop_surat_vym.png')): ?>
                <img src="<?= base_url('assets/img/kop_surat_vym.png') ?>" class="kop" alt="Letterhead">
            <?php else: ?>
                <div style="border-bottom:2px solid #1e293b; padding-bottom:8px; margin-bottom:12px;">
                    <strong style="font-size:16px;"><?= htmlspecialchars($companyName) ?></strong>
                    <?php if (!empty($pengaturan->alamat_pajak)): ?>
                        <div style="font-size:11px; color:#475569;"><?= htmlspecialchars((string) $pengaturan->alamat_pajak) ?></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div style="height:95px;"></div>
        <?php endif; ?>

        <div class="grid-2">
            <div style="width:48%;">
                <strong>Bill To:</strong><br>
                <div style="font-size:13.5px; font-weight:bold; margin:4px 0;"><?= htmlspecialchars((string) ($inv->nama_customer ?? '-')) ?></div>
                <div><?= nl2br(htmlspecialchars((string) (($inv->alamat_pajak ?? '') ?: ($inv->alamat_customer ?? '-')))) ?></div>
                <?php if (!empty($inv->contact)): ?><div>Phone: <?= htmlspecialchars((string) $inv->contact) ?></div><?php endif; ?>
                <?php if (!$isNonPpn && !empty($inv->npwp_16)): ?><div>Tax ID (NPWP): <?= htmlspecialchars((string) $inv->npwp_16) ?></div><?php endif; ?>
            </div>
            <div style="width:47%;">
                <div class="inv-title"><?= htmlspecialchars($docTitle) ?></div>
                <table class="meta-tbl">
                    <tr><td style="width:120px;"><strong>Invoice No.</strong></td><td>: <?= htmlspecialchars((string) ($inv->no_invoice ?? '-')) ?></td></tr>
                    <tr><td><strong>Invoice Date</strong></td><td>: <?= !empty($inv->tgl_invoice) ? date('F d, Y', strtotime($inv->tgl_invoice)) : '-' ?></td></tr>
                    <tr><td><strong>Due Date</strong></td><td>: <?= !empty($inv->tgl_jatuh_tempo) ? date('F d, Y', strtotime($inv->tgl_jatuh_tempo)) : '-' ?></td></tr>
                    <tr><td><strong>PO Reference</strong></td><td>: <?= htmlspecialchars((string) (($inv->no_po ?? '') ?: '-')) ?></td></tr>
                    <tr><td><strong>Payment Terms</strong></td><td>: <?= htmlspecialchars((string) (($inv->nama_syarat_pembayaran ?? '') ?: '-')) ?></td></tr>
                    <tr><td><strong>Currency</strong></td><td>: <?= htmlspecialchars($currCode) ?></td></tr>
                </table>
            </div>
        </div>

        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:34px;">No</th>
                    <th style="width:105px;">Item Code</th>
                    <th>Description of Goods / Services</th>
                    <?php if ($show_batch): ?><th>Batch / Exp</th><?php endif; ?>
                    <th class="num" style="width:60px;">Qty</th>
                    <th style="width:60px;">Unit</th>
                    <th class="num" style="width:115px;">Unit Price (<?= htmlspecialchars($currCode) ?>)</th>
                    <th class="num" style="width:85px;">Discount</th>
                    <th class="num" style="width:125px;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inv->items as $i => $it): ?>
                    <tr>
                        <td style="text-align:center;"><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars((string) ($it->kode_barang ?? '-')) ?></td>
                        <td><?= htmlspecialchars((string) ($it->nama_barang ?? '-')) ?></td>
                        <?php if ($show_batch): ?>
                            <td style="font-size:10.5px;">
                                <?php
                                $bFound = [];
                                foreach ($inv->batches as $bt) {
                                    if ((int) $bt->id_barang === (int) $it->id_barang) {
                                        $bFound[] = ($bt->no_batch ?: '-') . ($bt->exp_date && $bt->exp_date !== '0000-00-00' ? ' (Exp: ' . date('Y-m-d', strtotime($bt->exp_date)) . ')' : '');
                                    }
                                }
                                echo $bFound ? htmlspecialchars(implode(', ', $bFound)) : '-';
                                ?>
                            </td>
                        <?php endif; ?>
                        <td class="num"><?= number_format((float) $it->qty, 0, '.', ',') ?></td>
                        <td><?= htmlspecialchars((string) (($it->nama_satuan ?? '') ?: 'Unit')) ?></td>
                        <td class="num"><?= number_format((float) $it->harga, 2, '.', ',') ?></td>
                        <td class="num"><?= (float) $it->discount > 0 ? number_format((float) $it->discount, 2, '.', ',') : '-' ?></td>
                        <td class="num"><?= number_format((float) $it->harga_total, 2, '.', ',') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="grid-2">
            <div style="width:54%;">
                <div style="margin-bottom:10px;">
                    <strong>Amount in Words:</strong><br>
                    <em><?= function_exists('terbilang_en') ? htmlspecialchars(terbilang_en($tagihAmt, $currCode)) : number_format($tagihAmt, 2, '.', ',') ?></em>
                </div>
                <?php if (!empty($inv->catatan)): ?>
                    <div style="margin-bottom:10px; font-size:11px; color:#334155;">
                        <strong>Remarks:</strong> <?= nl2br(htmlspecialchars((string) $inv->catatan)) ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($pengaturan->bank_info_en)): ?>
                    <div class="va-box">
                        <strong>Remittance / Bank Transfer Details:</strong><br>
                        <?= nl2br(htmlspecialchars((string) $pengaturan->bank_info_en)) ?>
                    </div>
                <?php elseif (!empty($inv->virtual_accounts)): ?>
                    <div class="va-box">
                        <strong>Please Remit Payment To <?= htmlspecialchars($companyName) ?>:</strong><br>
                        <?php foreach ($inv->virtual_accounts as $va): ?>
                            <div><strong><?= htmlspecialchars((string) ($va->nama_bank ?? '-')) ?></strong> : <?= htmlspecialchars((string) ($va->no_va ?? '-')) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div style="width:43%;">
                <table class="tbl" style="margin-bottom:4px;">
                    <tr><th>Subtotal</th><td class="num"><?= number_format((float) $inv->subtotal_dec, 2, '.', ',') ?></td></tr>
                    <?php if ((float) $inv->diskon_dec > 0): ?>
                        <tr><th>Discount</th><td class="num">- <?= number_format((float) $inv->diskon_dec, 2, '.', ',') ?></td></tr>
                    <?php endif; ?>
                    <?php if (!$isNonPpn && (float) $inv->ppn_dec > 0): ?>
                        <tr><th>Taxable Amount (DPP)</th><td class="num"><?= number_format((float) $inv->dpp_dec, 2, '.', ',') ?></td></tr>
                        <tr><th>VAT / PPN</th><td class="num"><?= number_format((float) $inv->ppn_dec, 2, '.', ',') ?></td></tr>
                    <?php endif; ?>
                    <?php if ((float) $inv->ongkir_dec > 0): ?>
                        <tr><th>Shipping / Freight</th><td class="num"><?= number_format((float) $inv->ongkir_dec, 2, '.', ',') ?></td></tr>
                    <?php endif; ?>
                    <tr style="background:#f1f5f9;"><th>Grand Total (<?= htmlspecialchars($currCode) ?>)</th><th class="num"><?= number_format((float) $inv->grand_total_dec, 2, '.', ',') ?></th></tr>
                    <?php if ((float) ($inv->dp_potong_dec ?? 0) > 0): ?>
                        <tr><th>Less: Advance / Down Payment</th><td class="num" style="color:#059669;">- <?= number_format((float) $inv->dp_potong_dec, 2, '.', ',') ?></td></tr>
                        <tr style="background:#eff6ff;"><th>Balance Due (<?= htmlspecialchars($currCode) ?>)</th><th class="num"><?= number_format((float) $inv->piutang_tagih_dec, 2, '.', ',') ?></th></tr>
                    <?php endif; ?>
                </table>
                <?php if ($modePajak === 'PPN_INCLUDE'): ?>
                    <div style="font-size:10.5px; color:#475569; text-align:right;">*Prices are inclusive of VAT</div>
                <?php elseif ($isNonPpn): ?>
                    <div style="font-size:10.5px; color:#475569; text-align:right;">*Non-VAT Transaction</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="sig-wrap">
            <div class="sig-box">
                <div>Authorized Signature,</div>
                <div style="font-size:11px; font-weight:600;"><?= htmlspecialchars($companyName) ?></div>
                <div class="sig-stage">
                    <?php if ($showCap && $capUrl): ?>
                        <img src="<?= htmlspecialchars($capUrl) ?>" class="sig-cap" alt="Company Stamp">
                    <?php endif; ?>
                    <?php if ($showTtd && $ttdUrl): ?>
                        <img src="<?= htmlspecialchars($ttdUrl) ?>" class="sig-ttd" alt="Signature">
                    <?php endif; ?>
                </div>
                <div class="sig-line"><strong><?= htmlspecialchars($signerName) ?></strong></div>
                <?php if ($signerRole !== ''): ?>
                    <div style="font-size:11px; color:#475569;"><?= htmlspecialchars($signerRole) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($showTtd): ?>
            <div style="margin-top:12px; font-size:10px; color:#64748b;">
                *This is a computer-generated document issued by <?= htmlspecialchars($companyName) ?>.
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
