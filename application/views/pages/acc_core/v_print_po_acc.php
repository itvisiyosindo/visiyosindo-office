<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <?php
    $companyName   = (string) ($pengaturan->nama_perusahaan ?? 'PT. Visi Yosindo Medikal');
    $defaultSigner = trim((string) ($pengaturan->nama_penandatangan ?? ''));
    if ($defaultSigner === '' || strcasecmp($defaultSigner, 'Meilina Safitri') === 0) {
        $defaultSigner = 'Dirangga Madali';
    }
    $signerName = $defaultSigner;
    $ttdUrl     = (!empty($pengaturan->ttd_image_path) && file_exists(FCPATH . $pengaturan->ttd_image_path)) ? base_url($pengaturan->ttd_image_path) : '';
    $capUrl     = (empty($pengaturan->ttd_has_cap) && !empty($pengaturan->cap_image_path) && file_exists(FCPATH . $pengaturan->cap_image_path)) ? base_url($pengaturan->cap_image_path) : '';
    $basePrint  = base_url('acc_pembelian_siklus/print_po/' . (int) $po->id);
    $showTtd    = !empty($show_ttd);
    $showCap    = !empty($show_cap);
    $showKop    = !empty($show_kop);
    $isEn       = !empty($is_en);
    $qKop       = $showKop ? '1' : '0';
    $qTtd       = $showTtd ? '1' : '0';
    $qCap       = $showCap ? '1' : '0';
    $qLang      = $isEn ? 'en' : 'id';
    $curr       = strtoupper((string) ($po->currency_code ?? 'IDR')) ?: 'IDR';
    $grandOrig  = (float) ($po->grand_total_orig ?? 0);
    $subOrig    = (float) ($po->subtotal_orig ?? 0);
    $ppnOrig    = (float) ($po->ppn_orig ?? 0);
    $ppnPct     = ($subOrig > 0 && $ppnOrig > 0) ? round(($ppnOrig / $subOrig) * 100) : 0;

    $fmtTgl = function ($ymd) use ($isEn) {
        if (!$ymd || $ymd === '0000-00-00') return '-';
        $ts = strtotime((string) $ymd);
        if (!$ts) return (string) $ymd;
        if ($isEn) return date('d M Y', $ts);
        $bln = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
        return date('d', $ts) . ' ' . $bln[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    };
    $fmtAngka = function ($v) use ($isEn) {
        $n = (float) $v;
        $dec = abs($n - round($n)) < 0.005 ? 0 : 2;
        return $isEn ? number_format($n, $dec, '.', ',') : number_format($n, $dec, ',', '.');
    };
    $terbilangText = $isEn
        ? (function_exists('terbilang_en') ? (string) terbilang_en($grandOrig, $curr) : $fmtAngka($grandOrig))
        : (function_exists('terbilang') ? (string) terbilang($curr === 'USD' ? 2 : 1, (int) round($grandOrig)) : $fmtAngka($grandOrig));
    ?>
    <title>PURCHASE ORDER <?= htmlspecialchars((string) ($po->no_po ?? '')) ?> | <?= htmlspecialchars($companyName) ?></title>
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

        .sheet { width: 210mm; max-width: 100%; min-height: 280mm; margin: 0 auto; background: #fff; padding: 8mm 10mm 12mm; position: relative; box-shadow: 0 6px 24px rgba(0,0,0,.28); display: flex; flex-direction: column; }
        .kop-img { width: 100%; height: auto; display: block; margin: 0 0 6px 0; }
        .doc-word { text-align: right; font-size: 20px; font-weight: 800; letter-spacing: 0.5px; color: #111827; margin: 2px 0 8px; }

        .top-grid { display: flex; justify-content: space-between; gap: 18px; margin-bottom: 12px; align-items: flex-start; }
        .sup-box { width: 46%; border-top: 1px solid #111827; padding-top: 5px; font-size: 10.5px; line-height: 1.45; }
        .meta-box { width: 52%; border: 1px solid #111827; }
        .meta-grid { width: 100%; border-collapse: collapse; font-size: 10px; }
        .meta-grid td { width: 50%; padding: 4px 7px; vertical-align: top; border-right: 1px dashed #475569; border-bottom: 1px dashed #475569; }
        .meta-grid td:last-child { border-right: none; }
        .meta-grid tr:last-child td { border-bottom: none; }
        .meta-lbl { font-size: 9.5px; color: #334155; display: block; margin-bottom: 2px; }
        .meta-val { font-size: 10.5px; font-weight: 700; color: #111827; }

        .item-tbl { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 10.5px; }
        .item-tbl th { border: 1px solid #111827; padding: 5px 6px; text-align: center; font-weight: 700; background: #f8fafc; }
        .item-tbl td { border: 1px solid #111827; padding: 5px 6px; vertical-align: top; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }

        .terbilang-row { display: flex; align-items: stretch; gap: 8px; margin-bottom: 12px; font-size: 10.5px; }
        .terbilang-lbl { padding-top: 4px; white-space: nowrap; }
        .terbilang-box { flex: 1; border: 1px solid #111827; padding: 4px 8px; font-style: italic; }

        .bottom-grid { display: flex; justify-content: space-between; gap: 18px; align-items: flex-start; }
        .bottom-left { width: 58%; }
        .bottom-right { width: 39%; }
        .note-box { border: 1px solid #111827; padding: 7px 10px; min-height: 58px; margin-bottom: 14px; font-size: 10px; line-height: 1.45; }

        .tot-tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; }
        .tot-tbl td { border: 1px solid #111827; padding: 4px 7px; }
        .tot-tbl tr.grand td { border-top: 2px solid #111827; border-bottom: 2px solid #111827; font-weight: 800; font-size: 11px; }

        .sig-row { display: flex; justify-content: space-between; gap: 20px; margin-top: 12px; text-align: center; font-size: 10.5px; }
        .sig-col { flex: 1; }
        .sig-stage { position: relative; height: 68px; display: flex; align-items: center; justify-content: center; margin: 2px 0; }
        .sig-ttd { max-height: 62px; max-width: 150px; object-fit: contain; position: relative; z-index: 2; }
        .sig-cap { height: 135px; width: auto; max-height: none; max-width: none; object-fit: contain; position: absolute; left: 46%; top: 50%; transform: translate(-50%, -50%); z-index: 3; opacity: 0.88; mix-blend-mode: multiply; pointer-events: none; }
        .sig-name { font-weight: 700; border-bottom: 1px solid #111827; padding-bottom: 2px; display: inline-block; min-width: 145px; }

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
            <a class="btn <?= !$isEn ? 'active' : '' ?>" href="<?= $basePrint . '?lang=id&ttd=' . $qTtd . '&cap=' . $qCap . '&kop=' . $qKop ?>">Domestik (ID)</a>
            <a class="btn <?= $isEn ? 'active' : '' ?>" href="<?= $basePrint . '?lang=en&ttd=' . $qTtd . '&cap=' . $qCap . '&kop=' . $qKop ?>">International (EN)</a>
            <span style="color:#cbd5e1;">|</span>
            <a class="btn <?= ($showTtd && $showCap) ? 'active' : '' ?>" href="<?= $basePrint . '?lang=' . $qLang . '&ttd=1&cap=1&kop=' . $qKop ?>"><?= $isEn ? 'Sign + Stamp' : 'TTD + Cap' ?></a>
            <a class="btn <?= ($showTtd && !$showCap) ? 'active' : '' ?>" href="<?= $basePrint . '?lang=' . $qLang . '&ttd=1&cap=0&kop=' . $qKop ?>"><?= $isEn ? 'Sign Only' : 'TTD Saja' ?></a>
            <a class="btn <?= (!$showTtd) ? 'active' : '' ?>" href="<?= $basePrint . '?lang=' . $qLang . '&ttd=0&cap=0&kop=' . $qKop ?>"><?= $isEn ? 'Plain' : 'Polos (TTD Basah)' ?></a>
        </div>
        <div class="no-print-group">
            <a class="btn" href="<?= $basePrint . '?lang=' . $qLang . '&ttd=' . $qTtd . '&cap=' . $qCap . '&kop=' . ($showKop ? '0' : '1') ?>"><?= $showKop ? ($isEn ? 'Letterhead: ON' : 'Kop: ON') : ($isEn ? 'Letterhead: OFF' : 'Kop: OFF') ?></a>
            <button class="btn btn-primary" onclick="window.print()"><?= $isEn ? 'Print / Save PDF' : 'Cetak / Simpan PDF' ?></button>
        </div>
    </div>

    <div class="sheet">
        <?php if ($showKop): ?>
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

        <div class="doc-word">PURCHASE ORDER</div>

        <div class="top-grid">
            <div class="sup-box">
                <div style="font-size:9.5px;color:#334155;"><?= $isEn ? 'To / Vendor :' : 'Kepada / Pemasok :' ?></div>
                <div style="font-size:12px;font-weight:800;margin-top:2px;"><?= htmlspecialchars((string) ($po->nama_pemasok ?? '-')) ?></div>
                <?php if (!empty($po->supplier_alamat)): ?>
                    <div style="margin-top:2px;"><?= nl2br(htmlspecialchars((string) $po->supplier_alamat)) ?></div>
                <?php endif; ?>
                <?php if (!empty($po->supplier_kontak)): ?>
                    <div style="margin-top:2px;"><?= $isEn ? 'Contact' : 'Kontak' ?>: <?= htmlspecialchars((string) $po->supplier_kontak) ?></div>
                <?php endif; ?>
            </div>
            <div class="meta-box">
                <table class="meta-grid">
                    <tr>
                        <td><span class="meta-lbl"><?= $isEn ? 'PO Number' : 'No. Purchase Order' ?></span><span class="meta-val"><?= htmlspecialchars((string) ($po->no_po ?? '-')) ?></span></td>
                        <td><span class="meta-lbl"><?= $isEn ? 'PO Date' : 'Tanggal PO' ?></span><span class="meta-val"><?= htmlspecialchars($fmtTgl($po->tgl_po ?? '')) ?></span></td>
                    </tr>
                    <tr>
                        <td><span class="meta-lbl"><?= $isEn ? 'Expected Delivery' : 'Estimasi Tiba' ?></span><span class="meta-val"><?= htmlspecialchars($fmtTgl($po->tgl_estimasi_tiba ?? '')) ?></span></td>
                        <td><span class="meta-lbl"><?= $isEn ? 'Currency' : 'Mata Uang / Kurs' ?></span><span class="meta-val"><?= htmlspecialchars($curr) ?><?= (!$isEn && $curr !== 'IDR') ? (' (Rp ' . $fmtAngka($po->kurs ?? 1) . ')') : '' ?></span></td>
                    </tr>
                    <tr>
                        <td><span class="meta-lbl"><?= $isEn ? 'PO Status' : 'Status PO' ?></span><span class="meta-val"><?= htmlspecialchars((string) ($po->status ?? 'OPEN')) ?></span></td>
                        <td>
                            <span class="meta-lbl"><?= $isEn ? 'Ship To' : 'Kirim Ke' ?></span>
                            <?php
                            $tujuanKirim = trim((string) ($po->tujuan_pengiriman ?? ''));
                            $alamatKirim = trim((string) ($po->alamat_pengiriman ?? ''));
                            $tujuanLabel = ($tujuanKirim !== '' && strcasecmp($tujuanKirim, 'Manual') !== 0) ? $tujuanKirim : '';
                            ?>
                            <span class="meta-val"><?= htmlspecialchars($companyName . ($tujuanLabel !== '' ? (' (' . $tujuanLabel . ')') : '')) ?></span>
                            <?php if ($alamatKirim !== ''): ?>
                                <div style="font-size:9.5px;color:#1f2937;margin-top:2px;line-height:1.35;"><?= nl2br(htmlspecialchars($alamatKirim)) ?></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <table class="item-tbl">
            <thead>
                <tr>
                    <th style="width:32px;">No</th>
                    <th style="width:95px;"><?= $isEn ? 'Item Code' : 'Kode Barang' ?></th>
                    <th><?= $isEn ? 'Item Description' : 'Nama Barang / Uraian' ?></th>
                    <th style="width:58px;">Qty</th>
                    <th style="width:65px;"><?= $isEn ? 'Unit' : 'Satuan' ?></th>
                    <th style="width:105px;"><?= $isEn ? 'Unit Price' : '@Harga' ?> (<?= htmlspecialchars($curr) ?>)</th>
                    <th style="width:115px;"><?= $isEn ? 'Amount' : 'Jumlah' ?> (<?= htmlspecialchars($curr) ?>)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($po->items ?? []) as $idx => $it): ?>
                    <tr>
                        <td style="text-align:center;"><?= $idx + 1 ?></td>
                        <td><?= htmlspecialchars((string) (($it->kode_barang ?? '') ?: '-')) ?></td>
                        <td><?= htmlspecialchars((string) ($it->nama_item ?? '-')) ?></td>
                        <td class="num"><?= $fmtAngka($it->qty ?? 0) ?></td>
                        <td style="text-align:center;"><?= htmlspecialchars((string) (($it->satuan ?? '') ?: 'Unit')) ?></td>
                        <td class="num"><?= $fmtAngka($it->harga_satuan ?? 0) ?></td>
                        <td class="num"><?= $fmtAngka($it->subtotal ?? 0) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="terbilang-row">
            <div class="terbilang-lbl"><?= $isEn ? 'Amount in Words :' : 'Terbilang :' ?></div>
            <div class="terbilang-box"><?= htmlspecialchars($terbilangText) ?></div>
        </div>

        <div class="bottom-grid">
            <div class="bottom-left">
                <div class="note-box">
                    <strong><?= $isEn ? 'Notes / Remarks :' : 'Catatan / Keterangan :' ?></strong><br>
                    <?= !empty($po->catatan) ? nl2br(htmlspecialchars((string) $po->catatan)) : ($isEn ? 'Please confirm stock availability and delivery schedule according to this Purchase Order.' : 'Mohon konfirmasi ketersediaan stok dan jadwal pengiriman barang sesuai rincian Purchase Order ini.') ?>
                </div>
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
                        <div><?= $isEn ? 'Vendor Confirmation' : 'Konfirmasi Pemasok' ?></div>
                        <div class="sig-stage"></div>
                        <div class="sig-name">&nbsp;</div>
                    </div>
                </div>
            </div>

            <div class="bottom-right">
                <table class="tot-tbl">
                    <tr><td>Sub Total</td><td class="num"><?= htmlspecialchars($curr) ?> <?= $fmtAngka($subOrig) ?></td></tr>
                    <?php if (!$isEn || $ppnOrig > 0): ?>
                        <tr><td><?= $isEn ? 'VAT' : 'PPN' ?> <?= $ppnPct > 0 ? '(' . $ppnPct . '%)' : '(0%)' ?></td><td class="num"><?= htmlspecialchars($curr) ?> <?= $fmtAngka($ppnOrig) ?></td></tr>
                    <?php endif; ?>
                    <tr class="grand"><td>Grand Total</td><td class="num"><?= htmlspecialchars($curr) ?> <?= $fmtAngka($grandOrig) ?></td></tr>
                    <?php if (!$isEn && $curr !== 'IDR'): ?>
                        <tr><td style="font-size:9.5px;color:#475569;">Ekuivalen IDR</td><td class="num" style="font-size:9.5px;color:#475569;">Rp <?= $fmtAngka($po->grand_total_idr ?? 0) ?></td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <div class="page-foot"><?= $isEn ? 'Printed via Visi Accounting' : 'Dicetak melalui Visi Accounting' ?> &mdash; <?= date('d/m/Y H:i') ?></div>
    </div>
</body>
</html>
