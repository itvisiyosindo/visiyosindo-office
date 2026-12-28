<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <?php
    $jenisFaktur = strtoupper((string) ($inv->jenis_faktur ?? 'REGULER'));
    $docTitle    = $jenisFaktur === 'PROFORMA' ? 'PROFORMA INVOICE' : 'INVOICE';
    $companyName = (string) ($pengaturan->nama_perusahaan ?? 'PT. Visi Yosindo Medikal');
    $signerName  = trim((string) ($pengaturan->nama_penandatangan ?? ''));
    if ($signerName === '' || strcasecmp($signerName, 'Meilina Safitri') === 0) {
        $signerName = 'Dirangga Madali';
    }
    $bankTextEn  = trim((string) ($pengaturan->bank_info_en ?? ''));
    $defaultLegalEn = "This Invoice is issued pursuant to the Master Agreement and forms an integral and inseparable part thereof. The Buyer shall settle the full amount of this Invoice no later than the due date by remitting payment to the official bank account of PT Visi Yosindo Medikal. Any partial payment shall not relieve the Buyer of its obligation to pay the outstanding balance in full. This Invoice constitutes a Contract Performance Document that is legally binding upon both Parties. All applicable tax provisions shall be governed by the Master Agreement and the prevailing laws and regulations of the Republic of Indonesia.";
    $legalTextEn = trim((string) ($pengaturan->catatan_faktur_en ?? '')) ?: $defaultLegalEn;
    $ttdUrl      = (!empty($pengaturan->ttd_image_path) && file_exists(FCPATH . $pengaturan->ttd_image_path)) ? base_url($pengaturan->ttd_image_path) : '';
    $capUrl      = (empty($pengaturan->ttd_has_cap) && !empty($pengaturan->cap_image_path) && file_exists(FCPATH . $pengaturan->cap_image_path)) ? base_url($pengaturan->cap_image_path) : '';
    $basePrint   = base_url('acc_penjualan/print_invoice/' . (int) $inv->id_invoice);
    $qBatch      = $show_batch ? '1' : '0';
    $qKop        = $show_kop ? '1' : '0';
    $isNonPpn    = !empty($is_non_ppn);
    $showTtd     = !empty($show_ttd);
    $showCap     = !empty($show_cap);
    $tagihAmt    = ((float) ($inv->dp_potong_dec ?? 0) > 0 || (int) ($inv->ppn_dipungut_pemungut ?? 0) === 1) ? (float) $inv->piutang_tagih_dec : (float) $inv->grand_total_dec;
    $ppnPct      = (!$isNonPpn && (float) ($inv->dpp_dec ?? 0) > 0 && (float) ($inv->ppn_dec ?? 0) > 0)
        ? round(((float) $inv->ppn_dec / (float) $inv->dpp_dec) * 100)
        : 0;
    $fmtTgl = function ($ymd) {
        if (!$ymd || $ymd === '0000-00-00') return '-';
        $ts = strtotime((string) $ymd);
        return $ts ? date('d M Y', $ts) : (string) $ymd;
    };
    $fmtAngka = function ($v) {
        $n = (float) $v;
        return abs($n - round($n)) < 0.005
            ? number_format(round($n), 0, ',', '.')
            : number_format($n, 2, ',', '.');
    };
    ?>
    <title><?= htmlspecialchars($docTitle . ' ' . ($inv->no_invoice ?? '')) ?> | <?= htmlspecialchars($companyName) ?></title>
    <style>
        @page { size: A4 portrait; margin: 8mm 10mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111827; margin: 14px; background: #475569; }
        .no-print { max-width: 210mm; margin: 0 auto 12px; background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 14px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; }
        .no-print-group { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
        .btn { padding: 5px 10px; border-radius: 4px; border: 1px solid #cbd5e1; background: #fff; color: #1e293b; cursor: pointer; text-decoration: none; font-size: 11.5px; font-weight: 600; display: inline-block; }
        .btn.active { background: #1e3a5f; color: #fff; border-color: #1e3a5f; }
        .btn-primary { background: #1e3a5f; color: #fff; border-color: #1e3a5f; }

        .sheet { width: 210mm; max-width: 100%; min-height: 280mm; margin: 0 auto; background: #fff; padding: 8mm 10mm 12mm; position: relative; box-shadow: 0 6px 24px rgba(0,0,0,.28); display: flex; flex-direction: column; }
        .watermark { position: absolute; top: 44%; left: 50%; transform: translate(-50%,-50%) rotate(-25deg); font-size: 64px; font-weight: 900; opacity: 0.08; pointer-events: none; letter-spacing: 6px; z-index: 0; }
        .kop-img { width: 100%; height: auto; display: block; margin: 0 0 6px 0; }
        .inv-word { text-align: right; font-size: 20px; font-weight: 800; letter-spacing: 0.5px; color: #111827; margin: 2px 0 4px; }

        .top-grid { display: flex; justify-content: space-between; gap: 18px; margin-bottom: 12px; align-items: flex-start; }
        .cust-box { width: 45%; border-top: 1px solid #111827; padding-top: 4px; font-size: 10.5px; line-height: 1.45; }
        .meta-box { width: 53%; border: 1px solid #111827; }
        .meta-grid { width: 100%; border-collapse: collapse; font-size: 10px; }
        .meta-grid td { width: 50%; padding: 4px 7px; vertical-align: top; border-right: 1px dashed #475569; border-bottom: 1px dashed #475569; }
        .meta-grid td:last-child { border-right: none; }
        .meta-grid tr:last-child td { border-bottom: none; }
        .meta-lbl { font-size: 9.5px; color: #334155; display: block; margin-bottom: 2px; }
        .meta-val { font-size: 10.5px; font-weight: 700; color: #111827; }

        .item-tbl { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 10.5px; }
        .item-tbl th { border: 1px solid #111827; padding: 5px 6px; text-align: center; font-weight: 600; background: #fff; }
        .item-tbl td { border: 1px solid #111827; padding: 5px 6px; vertical-align: top; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }

        .bottom-grid { display: flex; justify-content: space-between; gap: 18px; align-items: flex-start; }
        .bottom-left { width: 58%; }
        .bottom-right { width: 39%; }

        .pay-fieldset { border: 1px solid #111827; padding: 7px 10px 8px; margin: 0 0 14px; font-size: 10px; line-height: 1.5; }
        .pay-fieldset legend { font-size: 10px; padding: 0 4px; color: #111827; width: auto; margin-bottom: 0; }
        .bank-tbl { width: 100%; border-collapse: collapse; font-size: 10px; margin-top: 2px; }
        .bank-tbl td { padding: 1px 0; font-weight: 700; }

        .tot-tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; }
        .tot-tbl td { border: 1px solid #111827; padding: 4px 7px; }
        .tot-tbl tr.grand td { border-top: 2px solid #111827; border-bottom: 2px solid #111827; font-weight: 800; font-size: 11px; }

        .sig-row { display: flex; justify-content: space-between; gap: 20px; margin-top: 6px; text-align: center; font-size: 10.5px; }
        .sig-col { flex: 1; }
        .sig-stage { position: relative; height: 68px; display: flex; align-items: center; justify-content: center; margin: 2px 0; }
        .sig-ttd { max-height: 62px; max-width: 150px; object-fit: contain; position: relative; z-index: 2; }
        .sig-cap { height: 135px; width: auto; max-height: none; max-width: none; object-fit: contain; position: absolute; left: 46%; top: 50%; transform: translate(-50%, -50%); z-index: 3; opacity: 0.88; mix-blend-mode: multiply; pointer-events: none; }
        .sig-name { font-weight: 700; border-bottom: 1px solid #111827; padding-bottom: 2px; display: block; }
        .sig-date { text-align: left; font-size: 10px; margin-top: 2px; color: #334155; }

        .legal-note { margin-top: 38px; font-size: 9.5px; line-height: 1.45; color: #1f2937; text-align: justify; }
        .page-foot { margin-top: auto; padding-top: 20px; text-align: right; font-size: 9.5px; font-style: italic; color: #334155; }

        @media print {
            body { background: #fff; margin: 0; }
            .no-print { display: none !important; }
            .sheet { box-shadow: none; padding: 0; width: 100%; max-width: 100%; min-height: auto; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <div class="no-print-group">
            <a class="btn <?= $tpl === 'english_ttd_cap' ? 'active' : '' ?>" href="<?= $basePrint . '?tpl=english_ttd_cap&batch=' . $qBatch . '&kop=' . $qKop ?>">English (TTD + Cap)</a>
            <a class="btn <?= $tpl === 'english_ttd' ? 'active' : '' ?>" href="<?= $basePrint . '?tpl=english_ttd&batch=' . $qBatch . '&kop=' . $qKop ?>">English (TTD)</a>
            <a class="btn <?= $tpl === 'english_polos' ? 'active' : '' ?>" href="<?= $basePrint . '?tpl=english_polos&batch=' . $qBatch . '&kop=' . $qKop ?>">English (Plain)</a>
            <a class="btn" href="<?= $basePrint . '?tpl=ppn_ttd_cap&batch=' . $qBatch . '&kop=' . $qKop ?>">Indonesian Version</a>
        </div>
        <div class="no-print-group">
            <a class="btn" href="<?= $basePrint . '?tpl=' . urlencode($tpl) . '&batch=' . ($show_batch ? '0' : '1') . '&kop=' . $qKop ?>"><?= $show_batch ? 'Hide Batch/Exp' : '+ Batch/Exp' ?></a>
            <a class="btn" href="<?= $basePrint . '?tpl=' . urlencode($tpl) . '&batch=' . $qBatch . '&kop=' . ($show_kop ? '0' : '1') ?>"><?= $show_kop ? 'Letterhead: ON' : 'Letterhead: OFF' ?></a>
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
            <?php if (file_exists(FCPATH . 'assets/img/kop_baru.jpg')): ?>
                <img src="<?= base_url('assets/img/kop_baru.jpg') ?>" class="kop-img" alt="PT. Visi Yosindo Medikal">
            <?php elseif (file_exists(FCPATH . 'assets/img/kop_surat_vym.png')): ?>
                <img src="<?= base_url('assets/img/kop_surat_vym.png') ?>" class="kop-img" alt="PT. Visi Yosindo Medikal">
            <?php elseif (file_exists(FCPATH . 'assets/img/kop_surat.png')): ?>
                <img src="<?= base_url('assets/img/kop_surat.png') ?>" class="kop-img" alt="Letterhead">
            <?php else: ?>
                <div style="border-bottom:2px solid #1e3a8a;padding-bottom:6px;margin-bottom:8px;">
                    <strong style="font-size:16px;"><?= htmlspecialchars($companyName) ?></strong>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div style="height:95px;"></div>
        <?php endif; ?>

        <div class="inv-word"><?= htmlspecialchars($docTitle) ?></div>

        <div class="top-grid">
            <div class="cust-box">
                <div>Customer :</div>
                <div style="font-weight:700;font-size:11px;margin:2px 0;"><?= htmlspecialchars((string) ($inv->nama_customer ?? '-')) ?></div>
                <div><?= nl2br(htmlspecialchars((string) (($inv->alamat_pajak ?? '') ?: ($inv->alamat_customer ?? '-')))) ?></div>
                <?php if (!empty($inv->contact)): ?><div>Phone. <?= htmlspecialchars((string) $inv->contact) ?></div><?php endif; ?>
                <?php if (!$isNonPpn && !empty($inv->npwp_16)): ?><div>Tax ID: <?= htmlspecialchars((string) $inv->npwp_16) ?></div><?php endif; ?>
            </div>
            <div class="meta-box">
                <table class="meta-grid">
                    <tr>
                        <td><span class="meta-lbl">Date</span><span class="meta-val"><?= htmlspecialchars($fmtTgl($inv->tgl_invoice ?? '')) ?></span></td>
                        <td><span class="meta-lbl">Number</span><span class="meta-val"><?= htmlspecialchars((string) ($inv->no_invoice ?? '-')) ?></span></td>
                    </tr>
                    <tr>
                        <td><span class="meta-lbl">Terms of Payment</span><span class="meta-val"><?= htmlspecialchars(Md_acc_sales::formatPaymentTermsDisplay($inv->nama_syarat_pembayaran ?? '', $inv->tgl_jatuh_tempo ?? '', $inv->tgl_invoice ?? '', 'en')) ?></span></td>
                        <td><span class="meta-lbl">FOB</span><span class="meta-val">-</span></td>
                    </tr>
                    <tr>
                        <td><span class="meta-lbl">Shipment</span><span class="meta-val"><?= htmlspecialchars((string) (($inv->nama_ekspedisi ?? '') ?: '-')) ?></span></td>
                        <td><span class="meta-lbl">Date of Shipment</span><span class="meta-val"><?= htmlspecialchars($fmtTgl($inv->tgl_invoice ?? '')) ?></span></td>
                    </tr>
                    <tr>
                        <td><span class="meta-lbl">PO No</span><span class="meta-val"><?= htmlspecialchars((string) (($inv->no_po ?? '') ?: '-')) ?></span></td>
                        <td><span class="meta-lbl">Sales</span><span class="meta-val"><?= htmlspecialchars((string) (($inv->nama_marketing ?? '') ?: '-')) ?></span></td>
                    </tr>
                </table>
            </div>
        </div>

        <table class="item-tbl">
            <thead>
                <tr>
                    <th style="width:92px;">Code</th>
                    <th>Item Description</th>
                    <?php if ($show_batch): ?><th style="width:110px;">Batch / Exp</th><?php endif; ?>
                    <th style="width:52px;">Qty.</th>
                    <th style="width:98px;">@ Unit Price</th>
                    <th style="width:70px;">Disc.</th>
                    <th style="width:106px;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($inv->items ?? []) as $it): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) ($it->kode_barang ?? '-')) ?></td>
                        <td><?= htmlspecialchars((string) ($it->nama_barang ?? '-')) ?></td>
                        <?php if ($show_batch): ?>
                            <td style="font-size:9.5px;">
                                <?php
                                $bFound = [];
                                foreach (($inv->batches ?? []) as $bt) {
                                    if ((int) $bt->id_barang === (int) $it->id_barang) {
                                        $bFound[] = ($bt->no_batch ?: '-') . ($bt->exp_date && $bt->exp_date !== '0000-00-00' ? ' (Exp: ' . date('d/m/Y', strtotime($bt->exp_date)) . ')' : '');
                                    }
                                }
                                echo $bFound ? htmlspecialchars(implode(', ', $bFound)) : '-';
                                ?>
                            </td>
                        <?php endif; ?>
                        <td class="num"><?= $fmtAngka($it->qty) ?></td>
                        <td class="num"><?= $fmtAngka($it->harga) ?></td>
                        <td class="num"><?= $fmtAngka($it->discount) ?></td>
                        <td class="num"><?= $fmtAngka($it->harga_total) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="bottom-grid">
            <div class="bottom-left">
                <fieldset class="pay-fieldset">
                    <legend>Bankers :</legend>
                    <div><strong>For Payment <?= htmlspecialchars($companyName) ?> :</strong></div>
                    <?php if ($bankTextEn !== ''): ?>
                        <div style="font-weight:700;margin-top:2px;"><?= nl2br(htmlspecialchars($bankTextEn)) ?></div>
                    <?php else: ?>
                        <table class="bank-tbl">
                            <tr><td style="width:215px;">BCA : 0342580881</td><td>(KCU Pekanbaru)</td></tr>
                            <tr><td>Bank Riau Kepri : 1200808182</td><td>(KCP Senapelan)</td></tr>
                            <tr><td>BRI : 107901000820303</td><td>(KC Pekanbaru Lancang Kuning)</td></tr>
                            <tr><td>BNI : 2222288059</td><td>(KC Pekanbaru)</td></tr>
                        </table>
                    <?php endif; ?>
                </fieldset>

                <div class="sig-row">
                    <div class="sig-col">
                        <div><?= htmlspecialchars($companyName) ?></div>
                        <div class="sig-stage">
                            <?php if ($showCap && $capUrl): ?><img src="<?= htmlspecialchars($capUrl) ?>" class="sig-cap" alt="Stamp"><?php endif; ?>
                            <?php if ($showTtd && $ttdUrl): ?><img src="<?= htmlspecialchars($ttdUrl) ?>" class="sig-ttd" alt="Signature"><?php endif; ?>
                        </div>
                        <div class="sig-name"><?= $showTtd ? htmlspecialchars($signerName) : '&nbsp;' ?></div>
                        <div class="sig-date">Date</div>
                    </div>
                    <div class="sig-col">
                        <div>Customer</div>
                        <div class="sig-stage"></div>
                        <div class="sig-name">&nbsp;</div>
                        <div class="sig-date">Date</div>
                    </div>
                </div>
            </div>

            <div class="bottom-right">
                <table class="tot-tbl">
                    <tr><td>Sub Total</td><td class="num"><?= $fmtAngka($inv->subtotal_dec ?? 0) ?></td></tr>
                    <tr><td>Disc.</td><td class="num"><?= $fmtAngka($inv->diskon_dec ?? 0) ?></td></tr>
                    <tr><td>PPN (<?= $isNonPpn ? '0%' : ($ppnPct > 0 ? $ppnPct . '%' : '%') ?>)</td><td class="num"><?= $isNonPpn ? '0' : $fmtAngka($inv->ppn_dec ?? 0) ?></td></tr>
                    <tr><td>Other Charge</td><td class="num"><?= $fmtAngka($inv->ongkir_dec ?? 0) ?></td></tr>
                    <?php if ((float) ($inv->dp_potong_dec ?? 0) > 0): ?>
                        <tr><td>Advance / DP</td><td class="num">-<?= $fmtAngka($inv->dp_potong_dec) ?></td></tr>
                    <?php endif; ?>
                    <tr class="grand"><td>Grand Total</td><td class="num"><?= $fmtAngka($tagihAmt) ?></td></tr>
                </table>
            </div>
        </div>

        <div class="legal-note">
            <?= nl2br(htmlspecialchars($legalTextEn)) ?>
        </div>

        <div class="page-foot">Page 1 from 1</div>
    </div>
</body>
</html>
