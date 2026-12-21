<?php
$isPdfMode  = !empty($is_pdf);
$useBase64  = $isPdfMode && function_exists('img_to_base64');
$imgSrc     = function ($relPath) use ($useBase64) {
    return $useBase64 ? img_to_base64($relPath) : base_url($relPath);
};

$ttdDirPath  = 'uploads/file_karyawan/ttd/';
$pengajuFile = $ttdDirPath . 'ttd_' . (int) $spp->created_by . '.png';
$ttdPengaju  = file_exists(FCPATH . $pengajuFile) ? $imgSrc($pengajuFile) : $imgSrc($ttdDirPath . 'ttd_blank.png');

$ttdAcc = $imgSrc($ttdDirPath . 'ttd_notyet2.png');
if ((int) $spp->ttd_accounting === 1) {
    $ttdAcc = $imgSrc($ttdDirPath . 'ttd_' . Md_spp_sgm::ACCOUNTING_USER_ID . '.png');
} elseif ((int) $spp->ttd_accounting === 2) {
    $ttdAcc = $imgSrc($ttdDirPath . 'ttd_not.png');
}

$ttdDir = $imgSrc($ttdDirPath . 'ttd_notyet2.png');
if ((int) $spp->ttd_direktur === 1) {
    $ttdDir = $imgSrc($ttdDirPath . 'ttd_' . Md_spp_sgm::DIREKTUR_USER_ID . '.png');
} elseif ((int) $spp->ttd_direktur === 2) {
    $ttdDir = $imgSrc($ttdDirPath . 'ttd_not.png');
}

$listItems = !empty($items) ? $items : [(object) [
    'tanggal_pembayaran' => $spp->tanggal_pembayaran,
    'keterangan'         => $spp->keterangan,
    'nominal'            => $spp->total_nominal,
]];
?>
<?php if (!$isPdfMode): ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SPP SGM - <?= html_escape($spp->no_spp) ?></title>
<?php endif; ?>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11.5pt;
            color: #000000;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }
        .header-img { width: 100%; display: block; }
        .doc-body { padding: <?= $isPdfMode ? '4mm 18mm 6mm 18mm' : '16px 46px 90px 46px' ?>; }
        .doc-title {
            text-align: center;
            font-size: 13.5pt;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 4px;
        }
        .doc-no {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            margin-bottom: 18px;
        }
        .intro-text {
            font-size: 11.5pt;
            line-height: 1.45;
            margin-bottom: 14px;
        }
        table.spp-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            font-size: 11.5pt;
        }
        table.spp-table th, table.spp-table td {
            border: 1px solid #000000;
            padding: 6px 8px;
            vertical-align: top;
        }
        table.spp-table th {
            background-color: #2e9e44;
            color: #000000;
            font-weight: bold;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .v-mid { vertical-align: middle !important; }
        .terbilang-tbl {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
            font-size: 11.5pt;
        }
        .terbilang-tbl td { vertical-align: top; padding: 2px 0; }
        .rek-title { font-weight: bold; margin-bottom: 6px; font-size: 11.5pt; }
        .rek-tbl { width: 100%; border-collapse: collapse; margin-bottom: 36px; font-size: 11.5pt; }
        .rek-tbl td { padding: 2px 0; vertical-align: top; }
        .sign-block { page-break-inside: avoid; }
        .sign-date { text-align: right; font-size: 11.5pt; margin-bottom: 6px; padding-right: 8px; }
        .sign-tbl { width: 100%; border-collapse: collapse; text-align: center; font-size: 11.5pt; }
        .sign-tbl td { vertical-align: top; padding: 2px 4px; }
        .ttd-box { height: 74px; vertical-align: middle !important; }
        .ttd-img { max-height: 68px; max-width: 135px; }
        .sign-name { font-weight: bold; text-decoration: underline; }
        .sign-role { font-style: italic; }
        <?php if (!$isPdfMode): ?>
        .footer-fixed {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100%;
        }
        .footer-fixed img { width: 100%; display: block; }
        .pdf-fallback-note {
            background: #fef3c7; border-bottom: 1px solid #f59e0b; color: #92400e;
            padding: 8px 16px; font-family: sans-serif; font-size: 12px;
        }
        @media print { .pdf-fallback-note { display: none !important; } }
        <?php endif; ?>
    </style>
<?php if (!$isPdfMode): ?>
</head>
<body>
    <?php if (!empty($pdf_error)): ?>
        <div class="pdf-fallback-note">Mode cetak HTML digunakan (info Admin mPDF: <?= html_escape($pdf_error) ?>)</div>
    <?php endif; ?>
    <img src="<?= $imgSrc('assets/img/spp_sgm_kop.png') ?>" class="header-img" alt="PT. Sumpah Gajah Mada">
<?php endif; ?>

    <div class="doc-body">
        <div class="doc-title">SURAT PERMINTAAN PEMBAYARAN</div>
        <div class="doc-no">No : <?= html_escape($spp->no_spp) ?></div>

        <div class="intro-text">
            Dengan ini saya mengajukan permintaan pengeluaran DANA/CEK/GIRO/INTERNET BANKING untuk pembayaran sebagai berikut:
        </div>

        <table class="spp-table">
            <thead>
                <tr>
                    <th class="text-center" style="width:23%;">Tanggal</th>
                    <th class="text-center" style="width:54%;">Keterangan</th>
                    <th class="text-center" style="width:23%;">Nominal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($listItems as $idx => $it): ?>
                    <tr>
                        <td class="text-center">
                            <?php if ($idx === 0): ?>
                                <?= date('d/m/Y', strtotime($spp->tanggal_pembayaran)) ?><br>
                                <strong>*Tgl. Efektif<br>Pembayaran</strong>
                            <?php elseif (!empty($it->tanggal_pembayaran)): ?>
                                <?= date('d/m/Y', strtotime($it->tanggal_pembayaran)) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= nl2br(html_escape($it->keterangan)) ?></td>
                        <td class="text-right v-mid" style="white-space:nowrap;"><?= html_escape(Md_spp_sgm::formatRupiah($it->nominal)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2" class="text-center">TOTAL</th>
                    <th class="text-right" style="white-space:nowrap;"><?= html_escape(Md_spp_sgm::formatRupiah($spp->total_nominal)) ?></th>
                </tr>
            </tfoot>
        </table>

        <table class="terbilang-tbl">
            <tr>
                <td style="width:16%;">Terbilang :</td>
                <td style="width:84%;"><?= html_escape($spp->terbilang) ?></td>
            </tr>
        </table>

        <div class="rek-title">Rekening / Virtual Account Pembayaran :</div>
        <table class="rek-tbl">
            <tr>
                <td style="width:24%;">Nama Bank</td>
                <td style="width:3%;">:</td>
                <td style="width:73%;"><?= html_escape($spp->nama_bank) ?></td>
            </tr>
            <tr>
                <td>Nomor Rekening</td>
                <td>:</td>
                <td><?= html_escape($spp->no_rekening) ?></td>
            </tr>
            <tr>
                <td>Atas Nama</td>
                <td>:</td>
                <td><?= html_escape($spp->atas_nama) ?></td>
            </tr>
        </table>

        <div class="sign-block">
            <div class="sign-date"><?= html_escape($spp->lokasi_pengajuan) ?>, <?= html_escape(indo_dates($spp->tanggal_pengajuan)) ?></div>

            <table class="sign-tbl">
                <tr>
                    <td style="width:33.3%;">Diajukan Oleh,</td>
                    <td style="width:33.3%;">Diverifikasi Oleh,</td>
                    <td style="width:33.3%;">Disetujui Oleh,</td>
                </tr>
                <tr>
                    <td class="ttd-box"><?= $ttdPengaju ? '<img src="' . $ttdPengaju . '" class="ttd-img" alt="">' : '' ?></td>
                    <td class="ttd-box"><?= $ttdAcc ? '<img src="' . $ttdAcc . '" class="ttd-img" alt="">' : '' ?></td>
                    <td class="ttd-box"><?= $ttdDir ? '<img src="' . $ttdDir . '" class="ttd-img" alt="">' : '' ?></td>
                </tr>
                <tr>
                    <td class="sign-name"><?= html_escape($spp->pengaju_nama ?: '-') ?></td>
                    <td class="sign-name">Meilina Safitri</td>
                    <td class="sign-name">Bob Ariyos</td>
                </tr>
                <tr>
                    <td class="sign-role"><?= html_escape($spp->pengaju_jabatan ?: 'Karyawan SGM') ?></td>
                    <td class="sign-role">Accounting &amp; Finance</td>
                    <td class="sign-role">Director</td>
                </tr>
            </table>
        </div>
    </div>

    <?php if (!$isPdfMode): ?>
        <div class="footer-fixed">
            <img src="<?= $imgSrc('assets/img/spp_sgm_footer.jpg') ?>" alt="Footer PT. Sumpah Gajah Mada">
        </div>
        <script>window.onload = function() { window.print(); };</script>
</body>
</html>
    <?php endif; ?>
