<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <?php
    $jenisFaktur = strtoupper((string) ($inv->jenis_faktur ?? 'REGULER'));
    $modePajak   = strtoupper((string) ($inv->mode_pajak ?? 'PPN_EXCLUDE'));
    $docTitle    = $jenisFaktur === 'PROFORMA' ? 'PROFORMA INVOICE' : ($jenisFaktur === 'FAKTUR_DIMUKA' ? 'FAKTUR DI MUKA' : 'INVOICE');
    $companyName = (string) ($pengaturan->nama_perusahaan ?? 'PT. Visi Yosindo Medikal');
    $isNonPpn    = !empty($is_non_ppn);
    $isWebinar   = !empty($is_webinar) || ($tpl === 'webinar_pajak');
    $defaultSigner = trim((string) ($pengaturan->nama_penandatangan ?? ''));
    if ($defaultSigner === '' || strcasecmp($defaultSigner, 'Meilina Safitri') === 0) {
        $defaultSigner = 'Dirangga Madali';
    }
    // Semua template cetak faktur (PPN, Non-PPN, Webinar) menggunakan penandatangan yang sama (Pak Dirangga)
    $signerName = $defaultSigner;
    $bankText    = $isNonPpn
        ? trim((string) ($pengaturan->bank_info_non_ppn ?? ''))
        : trim((string) ($pengaturan->bank_info_idr ?? ''));
    $defaultLegalPpn = "Invoice ini diterbitkan berdasarkan Perjanjian Induk dan merupakan bagian yang tidak terpisahkan darinya. Pembeli wajib melunasi nilai Invoice selambat-lambatnya pada tanggal jatuh tempo melalui rekening resmi PT Visi Yosindo Medikal. Pembayaran sebagian tidak menghapus kewajiban untuk melunasi sisa tagihan. Invoice ini merupakan Dokumen Pelaksanaan Perjanjian yang mengikat Para Pihak. Ketentuan perpajakan mengacu pada Perjanjian Induk dan peraturan perundang-undangan yang berlaku di Indonesia.";
    $defaultLegalNonPpn = $defaultLegalPpn;
    $legalText   = $isNonPpn
        ? (trim((string) ($pengaturan->catatan_faktur_non_ppn ?? '')) ?: $defaultLegalNonPpn)
        : (trim((string) ($pengaturan->catatan_faktur_ppn ?? '')) ?: $defaultLegalPpn);
    $ttdUrl      = (!empty($pengaturan->ttd_image_path) && file_exists(FCPATH . $pengaturan->ttd_image_path)) ? base_url($pengaturan->ttd_image_path) : '';
    $capUrl      = (empty($pengaturan->ttd_has_cap) && !empty($pengaturan->cap_image_path) && file_exists(FCPATH . $pengaturan->cap_image_path)) ? base_url($pengaturan->cap_image_path) : '';
    $basePrint   = base_url('acc_penjualan/print_invoice/' . (int) $inv->id_invoice);
    $qBatch      = $show_batch ? '1' : '0';
    $qKop        = $show_kop ? '1' : '0';
    $showTtd     = !empty($show_ttd);
    $showCap     = !empty($show_cap);
    $currCode    = (string) ($inv->currency_code ?? 'IDR');
    $tagihAmt    = ((float) ($inv->dp_potong_dec ?? 0) > 0 || (int) ($inv->ppn_dipungut_pemungut ?? 0) === 1) ? (float) $inv->piutang_tagih_dec : (float) $inv->grand_total_dec;
    $ppnPct      = (!$isNonPpn && (float) ($inv->dpp_dec ?? 0) > 0 && (float) ($inv->ppn_dec ?? 0) > 0)
        ? round(((float) $inv->ppn_dec / (float) $inv->dpp_dec) * 100)
        : 0;
    $fmtTgl = function ($ymd) {
        if (!$ymd || $ymd === '0000-00-00') return '-';
        $bln = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
        $ts = strtotime((string) $ymd);
        return $ts ? (date('d', $ts) . ' ' . $bln[(int) date('n', $ts)] . ' ' . date('Y', $ts)) : (string) $ymd;
    };
    $fmtAngka = function ($v) {
        return number_format(round((float) $v), 0, ',', '.');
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
        .btn:hover { background: #f8fafc; }
        .btn.active { background: #1e3a5f; color: #fff; border-color: #1e3a5f; }
        .btn-primary { background: #1e3a5f; color: #fff; border-color: #1e3a5f; }
        .btn-success { background: #059669; color: #fff; border-color: #059669; }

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

        .item-tbl { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 10.5px; }
        .item-tbl th { border: 1px solid #111827; padding: 5px 6px; text-align: center; font-weight: 600; background: #fff; }
        .item-tbl td { border: 1px solid #111827; padding: 5px 6px; vertical-align: top; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }

        .terbilang-row { display: flex; align-items: stretch; gap: 8px; margin-bottom: 12px; font-size: 10.5px; }
        .terbilang-lbl { padding-top: 4px; white-space: nowrap; }
        .terbilang-box { flex: 1; border: 1px solid #111827; padding: 4px 8px; font-style: italic; }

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
        .sig-name { font-weight: 700; border-bottom: 1px solid #111827; padding-bottom: 2px; display: inline-block; min-width: 145px; }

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
            <a class="btn <?= $tpl === 'ppn_ttd_cap' ? 'active' : '' ?>" href="<?= $basePrint . '?tpl=ppn_ttd_cap&batch=' . $qBatch . '&kop=' . $qKop ?>">PPN (TTD + Cap)</a>
            <a class="btn <?= $tpl === 'ppn_ttd' ? 'active' : '' ?>" href="<?= $basePrint . '?tpl=ppn_ttd&batch=' . $qBatch . '&kop=' . $qKop ?>">PPN (TTD)</a>
            <a class="btn <?= $tpl === 'ppn_polos' ? 'active' : '' ?>" href="<?= $basePrint . '?tpl=ppn_polos&batch=' . $qBatch . '&kop=' . $qKop ?>">PPN (Polos)</a>
            <a class="btn <?= $tpl === 'non_ppn_ttd_cap' ? 'active' : '' ?>" href="<?= $basePrint . '?tpl=non_ppn_ttd_cap&batch=' . $qBatch . '&kop=' . $qKop ?>">Non PPN (TTD + Cap)</a>
            <a class="btn <?= $tpl === 'non_ppn_ttd' ? 'active' : '' ?>" href="<?= $basePrint . '?tpl=non_ppn_ttd&batch=' . $qBatch . '&kop=' . $qKop ?>">Non PPN (TTD)</a>
            <a class="btn <?= $tpl === 'webinar_pajak' ? 'active' : '' ?>" href="<?= $basePrint . '?tpl=webinar_pajak&batch=' . $qBatch . '&kop=' . $qKop ?>">Webinar Setara Faktur Pajak</a>
            <a class="btn" href="<?= $basePrint . '?tpl=english_ttd_cap&batch=' . $qBatch . '&kop=' . $qKop ?>">English (TTD + Cap)</a>
        </div>
        <div class="no-print-group">
            <a class="btn" href="<?= $basePrint . '?tpl=' . urlencode($tpl) . '&batch=' . ($show_batch ? '0' : '1') . '&kop=' . $qKop ?>"><?= $show_batch ? 'Sembunyikan Batch' : '+ Batch/Exp' ?></a>
            <a class="btn" href="<?= $basePrint . '?tpl=' . urlencode($tpl) . '&batch=' . $qBatch . '&kop=' . ($show_kop ? '0' : '1') ?>"><?= $show_kop ? 'Kop: ON' : 'Kop: OFF' ?></a>
            <a class="btn btn-success" href="<?= base_url('acc_penjualan/print_kwitansi/' . (int) $inv->id_invoice) ?>">Kwitansi</a>
            <button class="btn btn-primary" onclick="window.print()">Cetak / PDF</button>
        </div>
    </div>

    <div class="sheet">
        <?php if ($inv->status_posting === 'VOID'): ?>
            <div class="watermark" style="color:#dc2626;">VOID</div>
        <?php elseif ($jenisFaktur === 'PROFORMA'): ?>
            <div class="watermark" style="color:#2563eb;">PROFORMA</div>
        <?php elseif ($inv->status_bayar === 'PAID'): ?>
            <div class="watermark" style="color:#059669;">LUNAS</div>
        <?php endif; ?>

        <?php if ($show_kop): ?>
            <?php if (file_exists(FCPATH . 'assets/img/kop_baru.jpg')): ?>
                <img src="<?= base_url('assets/img/kop_baru.jpg') ?>" class="kop-img" alt="Kop PT. Visi Yosindo Medikal">
            <?php elseif (file_exists(FCPATH . 'assets/img/kop_surat_vym.png')): ?>
                <img src="<?= base_url('assets/img/kop_surat_vym.png') ?>" class="kop-img" alt="Kop PT. Visi Yosindo Medikal">
            <?php elseif (file_exists(FCPATH . 'assets/img/kop_surat.png')): ?>
                <img src="<?= base_url('assets/img/kop_surat.png') ?>" class="kop-img" alt="Kop Surat">
            <?php else: ?>
                <div style="border-bottom:2px solid #1e3a8a;padding-bottom:6px;margin-bottom:8px;">
                    <strong style="font-size:16px;"><?= htmlspecialchars($companyName) ?></strong>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div style="height:95px;"></div>
        <?php endif; ?>

        <div class="inv-word"><?= htmlspecialchars($docTitle) ?></div>

        <?php if ($isWebinar): ?>
            <div style="border:1px solid #111827; padding:5px 8px; margin-bottom:8px; font-size:9.5px; line-height:1.45;">
                <div style="font-weight:700; text-decoration:underline; margin-bottom:2px;">Pengusaha Kena Pajak</div>
                <table style="width:100%; border-collapse:collapse; font-size:9.5px;">
                    <tr>
                        <td style="width:55%;"><strong><?= htmlspecialchars(strtoupper($companyName)) ?></strong> &mdash; <?= htmlspecialchars((string) (($pengaturan->alamat_perusahaan ?? '') ?: 'JL. Inpres No. 268 D, Pekanbaru')) ?></td>
                        <td style="width:45%;"><strong>NPWP :</strong> <?= htmlspecialchars((string) (($pengaturan->npwp_perusahaan ?? '') ?: '070.001.657.9-216.000')) ?></td>
                    </tr>
                    <tr>
                        <td><strong>No. SKPKP :</strong> PEM-00773/KP.0403/2014</td>
                        <td><strong>Tanggal PKP :</strong> 02 Juni 2014</td>
                    </tr>
                </table>
            </div>
        <?php endif; ?>

        <div class="top-grid">
            <div class="cust-box">
                <div>Kepada :</div>
                <div style="font-weight:700;font-size:11px;margin:2px 0;"><?= htmlspecialchars((string) ($inv->nama_customer ?? '-')) ?></div>
                <div><?= nl2br(htmlspecialchars((string) (($inv->alamat_pajak ?? '') ?: ($inv->alamat_customer ?? '-')))) ?></div>
                <?php if (!empty($inv->contact)): ?><div>Hp. <?= htmlspecialchars((string) $inv->contact) ?></div><?php endif; ?>
                <?php if (!$isNonPpn && !empty($inv->npwp_16)): ?><div>NPWP: <?= htmlspecialchars((string) $inv->npwp_16) ?></div><?php endif; ?>
            </div>
            <div class="meta-box">
                <table class="meta-grid">
                    <tr>
                        <td><span class="meta-lbl">Tanggal</span><span class="meta-val"><?= htmlspecialchars($fmtTgl($inv->tgl_invoice ?? '')) ?></span></td>
                        <td><span class="meta-lbl">Nomor</span><span class="meta-val"><?= htmlspecialchars((string) ($inv->no_invoice ?? '-')) ?></span></td>
                    </tr>
                    <tr>
                        <td><span class="meta-lbl">Syarat Pembayaran</span><span class="meta-val"><?= htmlspecialchars(Md_acc_sales::formatPaymentTermsDisplay($inv->nama_syarat_pembayaran ?? '', $inv->tgl_jatuh_tempo ?? '', $inv->tgl_invoice ?? '', 'id')) ?></span></td>
                        <td><span class="meta-lbl">FOB</span><span class="meta-val">-</span></td>
                    </tr>
                    <tr>
                        <td><span class="meta-lbl">Ekspedisi</span><span class="meta-val"><?= htmlspecialchars((string) (($inv->nama_ekspedisi ?? '') ?: '-')) ?></span></td>
                        <td><span class="meta-lbl">Tanggal Pengiriman</span><span class="meta-val"><?= htmlspecialchars($fmtTgl($inv->tgl_invoice ?? '')) ?></span></td>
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
                    <th style="width:92px;">Kode Barang</th>
                    <th>Nama Barang</th>
                    <?php if ($show_batch): ?><th style="width:110px;">Batch / Exp</th><?php endif; ?>
                    <th style="width:52px;">Kts.</th>
                    <th style="width:96px;">@Harga</th>
                    <th style="width:72px;">Diskon</th>
                    <th style="width:106px;">Total Harga</th>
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

        <div class="terbilang-row">
            <div class="terbilang-lbl">Terbilang :</div>
            <div class="terbilang-box"><?= function_exists('terbilang') ? htmlspecialchars((string) terbilang($currCode === 'USD' ? 2 : 1, (int) round($tagihAmt))) : $fmtAngka($tagihAmt) ?></div>
        </div>

        <div class="bottom-grid">
            <div class="bottom-left">
                <fieldset class="pay-fieldset">
                    <legend>Pembayaran</legend>
                    <?php if ($bankText !== ''): ?>
                        <div style="font-weight:700;margin-top:2px;"><?= nl2br(htmlspecialchars($bankText)) ?></div>
                    <?php elseif (!$isNonPpn && !empty($inv->virtual_accounts)): ?>
                        <div><strong>Mohon Transfer ke Rekening <?= htmlspecialchars($companyName) ?>:</strong></div>
                        <table class="bank-tbl">
                            <?php foreach ($inv->virtual_accounts as $va): ?>
                                <tr><td style="width:170px;"><?= htmlspecialchars((string) ($va->nama_bank ?? '-')) ?> : <?= htmlspecialchars((string) ($va->no_va ?? '-')) ?></td></tr>
                            <?php endforeach; ?>
                        </table>
                    <?php elseif ($isNonPpn): ?>
                        <div><strong>Pembayaran Mohon Transfer ke Rekening :</strong></div>
                        <table class="bank-tbl">
                            <tr><td>- BCA KCU Cibubur an. Bob Ariyos : 7402011907</td></tr>
                            <tr><td>- BRI KCU Pekanbaru Lancang Kuning : 107901002478568</td></tr>
                        </table>
                    <?php else: ?>
                        <div><strong>Mohon Transfer ke Rekening <?= htmlspecialchars($companyName) ?>:</strong></div>
                        <table class="bank-tbl">
                            <tr><td style="width:215px;">BCA : 0342580881</td><td>(KCU Pekanbaru)</td></tr>
                            <tr><td>Bank Riau Kepri : 1200808182</td><td>(KCP Senapelan)</td></tr>
                            <tr><td>BRI : 107901000820303</td><td>(KC Lancang Kuning)</td></tr>
                            <tr><td>BNI : 2222288059</td><td>(KC Pekanbaru)</td></tr>
                        </table>
                    <?php endif; ?>
                </fieldset>

                <div class="sig-row">
                    <div class="sig-col">
                        <div><?= htmlspecialchars($companyName) ?></div>
                        <div class="sig-stage">
                            <?php if ($showCap && $capUrl): ?><img src="<?= htmlspecialchars($capUrl) ?>" class="sig-cap" alt="Cap"><?php endif; ?>
                            <?php if ($showTtd && $ttdUrl): ?><img src="<?= htmlspecialchars($ttdUrl) ?>" class="sig-ttd" alt="TTD"><?php endif; ?>
                        </div>
                        <div class="sig-name"><?= $showTtd ? htmlspecialchars($signerName) : '&nbsp;' ?></div>
                    </div>
                    <div class="sig-col">
                        <div>Penerima</div>
                        <div class="sig-stage"></div>
                        <div class="sig-name">&nbsp;</div>
                    </div>
                </div>
            </div>

            <div class="bottom-right">
                <table class="tot-tbl">
                    <tr><td>Sub Total</td><td class="num"><?= $fmtAngka($inv->subtotal_dec ?? 0) ?></td></tr>
                    <tr><td>Diskon</td><td class="num"><?= $fmtAngka($inv->diskon_dec ?? 0) ?></td></tr>
                    <tr><td>PPN (<?= $isNonPpn ? '0%' : ($ppnPct > 0 ? $ppnPct . '%' : '%') ?>)</td><td class="num"><?= $isNonPpn ? '0' : $fmtAngka($inv->ppn_dec ?? 0) ?></td></tr>
                    <tr><td>Biaya Lain-lain</td><td class="num"><?= $fmtAngka($inv->ongkir_dec ?? 0) ?></td></tr>
                    <?php if ((float) ($inv->dp_potong_dec ?? 0) > 0): ?>
                        <tr><td>Uang Muka / DP</td><td class="num">-<?= $fmtAngka($inv->dp_potong_dec) ?></td></tr>
                    <?php endif; ?>
                    <tr class="grand"><td>Total</td><td class="num"><?= $fmtAngka($tagihAmt) ?></td></tr>
                </table>
            </div>
        </div>

        <?php if (!empty($inv->installments) && is_array($inv->installments)): ?>
            <?php
            $instList = $inv->installments;
            $useTwoCol = count($instList) > 4;
            $halfCnt = $useTwoCol ? (int) ceil(count($instList) / 2) : count($instList);
            $chunks = $useTwoCol ? array_chunk($instList, $halfCnt) : [$instList];
            ?>
            <div style="margin-top:10px; border:1px solid #111827; padding:6px 8px; font-size:9.5px;">
                <div style="font-weight:700; margin-bottom:4px;">Jadwal Jatuh Tempo Pembayaran Bertahap (<?= count($instList) ?>x Cicilan):</div>
                <div style="display:flex; gap:12px; align-items:flex-start;">
                    <?php foreach ($chunks as $chunk): ?>
                        <table style="width:<?= $useTwoCol ? '50%' : '100%' ?>; border-collapse:collapse; font-size:9.5px;">
                            <thead>
                                <tr style="background:#f8fafc;">
                                    <th style="border:1px solid #94a3b8; padding:2px 5px; text-align:center; width:38px;">Ke-</th>
                                    <th style="border:1px solid #94a3b8; padding:2px 5px; text-align:left;">Tgl Jatuh Tempo</th>
                                    <th style="border:1px solid #94a3b8; padding:2px 5px; text-align:right;">Nominal (<?= htmlspecialchars($currCode) ?>)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($chunk as $ic): ?>
                                    <tr>
                                        <td style="border:1px solid #cbd5e1; padding:2px 5px; text-align:center;"><?= (int) ($ic['termin_ke'] ?? 0) ?></td>
                                        <td style="border:1px solid #cbd5e1; padding:2px 5px;"><?= htmlspecialchars($fmtTgl($ic['tgl_jatuh_tempo'] ?? '')) ?><?= !empty($ic['keterangan']) ? ' <span style="color:#475569;">(' . htmlspecialchars((string) $ic['keterangan']) . ')</span>' : '' ?></td>
                                        <td style="border:1px solid #cbd5e1; padding:2px 5px; text-align:right; font-weight:700;"><?= $fmtAngka($ic['nominal_orig'] ?? 0) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($isWebinar): ?>
            <div style="margin-top:16px; padding:6px 8px; border:1px dashed #475569; font-size:9.5px; line-height:1.45; color:#111827;">
                <div><strong>Invoice ini dipersamakan sebagai Faktur Pajak sesuai dengan PER -16/PJ./2021 Tanggal 01 Agustus 2021</strong></div>
                <div>Lembar Ke 1 : Untuk Pembeli BKP/Penerima JKP / Sebagai bukti Pajak Masukan</div>
            </div>
        <?php endif; ?>

        <div class="legal-note"<?= $isWebinar ? ' style="margin-top:14px;"' : '' ?>>
            <?= nl2br(htmlspecialchars($legalText)) ?>
        </div>

        <div class="page-foot">Halaman 1 dari 1</div>
    </div>
</body>
</html>
