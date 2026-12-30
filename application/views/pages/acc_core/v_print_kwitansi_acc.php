<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <?php
    $companyName = (string) ($pengaturan->nama_perusahaan ?? 'PT. Visi Yosindo Medikal');
    $signerName  = trim((string) ($pengaturan->nama_penandatangan ?? ''));
    if ($signerName === '' || strcasecmp($signerName, 'Meilina Safitri') === 0) {
        $signerName = 'Dirangga Madali';
    }
    $signerRole  = (string) (($pengaturan->jabatan_penandatangan ?? '') ?: 'Finance & Accounting');
    $ttdUrl      = (!empty($pengaturan->ttd_image_path) && file_exists(FCPATH . $pengaturan->ttd_image_path)) ? base_url($pengaturan->ttd_image_path) : '';
    $capUrl      = (empty($pengaturan->ttd_has_cap) && !empty($pengaturan->cap_image_path) && file_exists(FCPATH . $pengaturan->cap_image_path)) ? base_url($pengaturan->cap_image_path) : '';

    $k = isset($kwt) && is_array($kwt) ? $kwt : null;
    if ($k) {
        $noKwitansi      = (string) ($k['no_kwitansi'] ?? '-');
        $tglKwitansi     = (string) ($k['tgl_kwitansi'] ?? date('Y-m-d'));
        $terimaDari      = (string) ($k['terima_dari'] ?? '-');
        $currCode        = strtoupper((string) ($k['currency_code'] ?? 'IDR')) ?: 'IDR';
        $nominal         = (float) ($k['nominal'] ?? 0);
        $untukPembayaran = (string) ($k['untuk_pembayaran'] ?? '-');
        $catatanKwt      = (string) ($k['catatan'] ?? '');
        $baseKwt         = (string) ($k['base_print_url'] ?? current_url());
        $backUrl         = (string) ($k['back_url'] ?? '');
        $backLabel       = (string) ($k['back_label'] ?? 'Kembali');
        $isVoidKwt       = !empty($k['is_void']);
    } else {
        $noKwitansi      = 'KWT/' . (string) ($inv->no_invoice ?? '-');
        $tglKwitansi     = (string) ($inv->tgl_invoice ?: date('Y-m-d'));
        $terimaDari      = (string) ($inv->nama_customer ?? '-');
        $currCode        = strtoupper((string) ($inv->currency_code ?? 'IDR')) ?: 'IDR';
        $nominal         = ((float) ($inv->dp_potong_dec ?? 0) > 0 || (int) ($inv->ppn_dipungut_pemungut ?? 0) === 1) ? (float) $inv->piutang_tagih_dec : (float) $inv->grand_total_dec;
        $untukPembayaran = 'Pembayaran atas Faktur Penjualan No. ' . (string) ($inv->no_invoice ?? '-') . (!empty($inv->no_po) ? (' (PO No. ' . $inv->no_po . ')') : '');
        $catatanKwt      = (string) ($inv->catatan ?? '');
        $baseKwt         = base_url('acc_penjualan/print_kwitansi/' . (int) $inv->id_invoice);
        $backUrl         = base_url('acc_penjualan/print_invoice/' . (int) $inv->id_invoice);
        $backLabel       = 'Kembali ke Invoice';
        $isVoidKwt       = (($inv->status_posting ?? '') === 'VOID');
    }
    $qKop = !empty($show_kop) ? '1' : '0';
    $blnId = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    $tsKwt = strtotime($tglKwitansi ?: date('Y-m-d')) ?: time();
    $tglIndoLong = date('d', $tsKwt) . ' ' . $blnId[(int) date('n', $tsKwt)] . ' ' . date('Y', $tsKwt);
    ?>
    <title>Kwitansi <?= htmlspecialchars($noKwitansi) ?> | <?= htmlspecialchars($companyName) ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12.5px; color: #0f172a; margin: 16px; background: #f1f5f9; }
        .no-print { max-width: 820px; margin: 0 auto 12px; background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 14px; display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; }
        .btn { padding: 5px 10px; border-radius: 4px; border: 1px solid #cbd5e1; background: #fff; color: #1e293b; cursor: pointer; text-decoration: none; font-size: 11.5px; font-weight: 600; display: inline-block; }
        .btn.active { background: #1d4ed8; color: #fff; border-color: #1d4ed8; }
        .btn-primary { background: #2563eb; color: #fff; border-color: #2563eb; }
        .sheet { width: 210mm; max-width: 100%; margin: 0 auto; background: #fff; border: 2px solid #1e3a8a; padding: 8mm 10mm 10mm; position: relative; }
        .kop { width: 100%; height: auto; display: block; margin: 0 0 10px 0; }
        .kwt-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #1e3a8a; padding-bottom: 8px; margin-bottom: 16px; }
        .kwt-title { font-size: 24px; font-weight: 800; color: #1e3a8a; letter-spacing: 2px; }
        .kwt-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .kwt-table td { padding: 7px 6px; vertical-align: top; }
        .kwt-label { width: 175px; font-weight: 700; color: #334155; }
        .kwt-terbilang { background: #f1f5f9; border-left: 4px solid #1e3a8a; padding: 8px 12px; font-style: italic; font-weight: 600; }
        .kwt-footer { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 18px; }
        .kwt-amount-box { border: 2px solid #1e3a8a; background: #eff6ff; padding: 10px 22px; font-size: 18px; font-weight: 800; color: #1e3a8a; border-radius: 4px; }
        .sig-box { width: 235px; text-align: center; }
        .sig-stage { position: relative; height: 80px; display: flex; align-items: center; justify-content: center; margin: 4px 0; }
        .sig-ttd { max-height: 74px; max-width: 170px; object-fit: contain; position: relative; z-index: 2; }
        .sig-cap { height: 145px; width: auto; max-height: none; max-width: none; object-fit: contain; position: absolute; left: 44%; top: 50%; transform: translate(-50%, -50%); z-index: 3; opacity: 0.88; mix-blend-mode: multiply; pointer-events: none; }
        .sig-line { border-top: 1px solid #334155; padding-top: 4px; }
        @media print {
            body { background: #fff; margin: 0; }
            .no-print { display: none !important; }
            .sheet { max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <div style="display:flex; gap:6px; flex-wrap:wrap;">
            <a class="btn <?= $mode === 'ttd_cap' ? 'active' : '' ?>" href="<?= $baseKwt . '?mode=ttd_cap&kop=' . $qKop ?>">TTD + Cap</a>
            <a class="btn <?= $mode === 'ttd' ? 'active' : '' ?>" href="<?= $baseKwt . '?mode=ttd&kop=' . $qKop ?>">TTD Saja</a>
            <a class="btn <?= $mode === 'polos' ? 'active' : '' ?>" href="<?= $baseKwt . '?mode=polos&kop=' . $qKop ?>">Polos</a>
            <a class="btn" href="<?= $baseKwt . '?mode=' . urlencode($mode) . '&kop=' . ($show_kop ? '0' : '1') ?>"><?= $show_kop ? 'Kop: ON' : 'Kop: OFF' ?></a>
        </div>
        <div style="display:flex; gap:6px;">
            <?php if ($backUrl !== ''): ?>
                <a class="btn" href="<?= htmlspecialchars($backUrl) ?>"><?= htmlspecialchars($backLabel) ?></a>
            <?php endif; ?>
            <button class="btn btn-primary" onclick="window.print()">Cetak Kwitansi</button>
        </div>
    </div>

    <div class="sheet">
        <?php if ($isVoidKwt): ?>
            <div style="position:absolute;top:45%;left:50%;transform:translate(-50%,-50%) rotate(-24deg);font-size:64px;font-weight:900;color:#dc2626;opacity:.12;pointer-events:none;letter-spacing:6px;">BATAL / VOID</div>
        <?php endif; ?>
        <?php if ($show_kop && file_exists(FCPATH . 'assets/img/kop_baru.jpg')): ?>
            <img src="<?= base_url('assets/img/kop_baru.jpg') ?>" class="kop" alt="Kop Surat">
        <?php elseif ($show_kop && file_exists(FCPATH . 'assets/img/kop_surat.png')): ?>
            <img src="<?= base_url('assets/img/kop_surat.png') ?>" class="kop" alt="Kop Surat">
        <?php elseif ($show_kop && file_exists(FCPATH . 'assets/img/kop_surat_vym.png')): ?>
            <img src="<?= base_url('assets/img/kop_surat_vym.png') ?>" class="kop" alt="Kop Surat">
        <?php endif; ?>

        <div class="kwt-header">
            <div class="kwt-title">KWITANSI</div>
            <div style="text-align:right;">
                <div><strong>No. Kwitansi:</strong> <?= htmlspecialchars($noKwitansi) ?></div>
                <div><strong>Tanggal:</strong> <?= date('d/m/Y', $tsKwt) ?></div>
            </div>
        </div>

        <table class="kwt-table">
            <tr>
                <td class="kwt-label">Sudah Terima Dari</td>
                <td style="width:14px;">:</td>
                <td><strong><?= htmlspecialchars($terimaDari) ?></strong></td>
            </tr>
            <tr>
                <td class="kwt-label">Uang Sejumlah</td>
                <td>:</td>
                <td>
                    <div class="kwt-terbilang">
                        # <?= function_exists('terbilang') ? htmlspecialchars((string) terbilang($currCode === 'USD' ? 2 : 1, (int) round($nominal))) : number_format($nominal, 0, ',', '.') ?> #
                    </div>
                </td>
            </tr>
            <tr>
                <td class="kwt-label">Untuk Pembayaran</td>
                <td>:</td>
                <td>
                    <?= nl2br(htmlspecialchars($untukPembayaran)) ?>
                    <?php if ($catatanKwt !== ''): ?><br><span style="color:#475569;"><?= nl2br(htmlspecialchars($catatanKwt)) ?></span><?php endif; ?>
                </td>
            </tr>
        </table>

        <div class="kwt-footer">
            <div>
                <div style="font-size:11px; color:#64748b; margin-bottom:4px;">Jumlah Pembayaran:</div>
                <div class="kwt-amount-box"><?= htmlspecialchars($currCode) ?> <?= abs($nominal - round($nominal)) < 0.005 ? number_format(round($nominal), 0, ',', '.') : number_format($nominal, 2, ',', '.') ?></div>
            </div>
            <div class="sig-box">
                <div><?= htmlspecialchars($tglIndoLong) ?></div>
                <div style="font-size:11px; font-weight:600;"><?= htmlspecialchars($companyName) ?></div>
                <div class="sig-stage">
                    <?php if ($show_cap && $capUrl): ?>
                        <img src="<?= htmlspecialchars($capUrl) ?>" class="sig-cap" alt="Cap Perusahaan">
                    <?php endif; ?>
                    <?php if ($show_ttd && $ttdUrl): ?>
                        <img src="<?= htmlspecialchars($ttdUrl) ?>" class="sig-ttd" alt="Tanda Tangan">
                    <?php endif; ?>
                </div>
                <div class="sig-line"><strong><?= htmlspecialchars($signerName) ?></strong></div>
                <?php if ($signerRole !== ''): ?>
                    <div style="font-size:11px; color:#475569;"><?= htmlspecialchars($signerRole) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
