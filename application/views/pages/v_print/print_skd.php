<!doctype html>
<html lang="id">

<head>
    <base href="<?= base_url() ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Keputusan Direksi - <?= !empty($data_skd[0]->kode) ? htmlspecialchars($data_skd[0]->kode) : '' ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 18mm 16mm 18mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11.5pt;
            line-height: 1.5;
            color: #000;
            background: #e5e7eb;
            margin: 0;
            padding: 20px 0;
        }

        .a4-page {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            background: #fff;
            padding: 10mm 18mm 16mm 18mm;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.15);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .kop-header img {
            width: 100%;
            height: auto;
            display: block;
        }

        .kop-divider {
            border: 0;
            border-top: 2px solid #000;
            margin: 4px 0 2px 0;
        }

        .kop-divider-thin {
            border: 0;
            border-top: 1px solid #000;
            margin: 0 0 18px 0;
        }

        .doc-title {
            text-align: center;
            margin-bottom: 18px;
        }

        .doc-title h1 {
            font-size: 14pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 0 0 4px 0;
            letter-spacing: 0.5px;
        }

        .doc-title .doc-number {
            font-size: 11.5pt;
            font-weight: bold;
            margin: 0;
        }

        .perihal-row {
            margin-bottom: 14px;
        }

        .perihal-table {
            width: 100%;
            border-collapse: collapse;
        }

        .perihal-table td {
            vertical-align: top;
            padding: 2px 0;
        }

        .content-body {
            text-align: justify;
            margin-bottom: 14px;
        }

        .content-body p {
            margin: 6px 0;
        }

        .content-body ol,
        .content-body ul {
            margin: 6px 0 6px 20px;
            padding-left: 16px;
        }

        .content-body li {
            margin-bottom: 4px;
        }

        .content-body table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
            font-size: 10.5pt;
        }

        .content-body table th,
        .content-body table td {
            border: 1px solid #333;
            padding: 5px 8px;
            text-align: left;
        }

        .closing-text {
            text-align: justify;
            margin: 14px 0 24px 0;
        }

        .signature-section {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }

        .signature-section td {
            vertical-align: top;
        }

        .sig-box {
            width: 240px;
            text-align: left;
            font-size: 11.5pt;
        }

        .sig-image {
            position: relative;
            height: 75px;
            display: flex;
            align-items: center;
            margin: 6px 0;
        }

        .sig-image img.ttd-img {
            max-height: 70px;
            width: auto;
            position: relative;
            z-index: 2;
        }

        .sig-image img.stamp-img {
            position: absolute;
            left: -38px;
            top: -22px;
            width: 130px;
            height: auto;
            opacity: 0.85;
            z-index: 1;
            pointer-events: none;
        }

        .tembusan-section {
            margin-top: 20px;
            font-size: 10pt;
            font-style: italic;
            page-break-inside: avoid;
        }

        .tembusan-section ol {
            margin: 4px 0 0 18px;
            padding-left: 10px;
        }

        .lampiran-note {
            margin-top: 12px;
            font-size: 9.5pt;
            color: #333;
            word-break: break-all;
        }

        .kop-footer {
            margin-top: 20px;
        }

        .kop-footer img {
            width: 100%;
            height: auto;
            display: block;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            .a4-page {
                width: 100%;
                min-height: 271mm;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }

            .no-print {
                display: none !important;
            }
        }

        .print-toolbar {
            width: 210mm;
            margin: 0 auto 12px auto;
            text-align: right;
        }

        .print-toolbar button {
            padding: 8px 16px;
            font-size: 13px;
            cursor: pointer;
            background: #1b56a8;
            color: #fff;
            border: none;
            border-radius: 4px;
        }
    </style>
</head>

<body>
    <?php
    $row = !empty($data_skd[0]) ? $data_skd[0] : null;
    $kota = ($row && !empty($row->kota)) ? $row->kota : 'Pekanbaru';
    $tgl  = ($row && !empty($row->tgl_pengajuan)) ? $row->tgl_pengajuan : '-';
    $kode = ($row && !empty($row->kode)) ? $row->kode : '-';
    $perihal = ($row && !empty($row->perihal)) ? $row->perihal : '-';
    $isi1 = ($row && !empty($row->isi1)) ? $row->isi1 : '';
    $isi2 = ($row && !empty($row->isi2)) ? $row->isi2 : '';

    $img_path = "uploads/file_karyawan/ttd/";
    $ttd_id   = ($row && !empty($row->id_penandatangan)) ? $row->id_penandatangan : '23';
    $ttd_nama = ($row && !empty($row->nama_penandatangan)) ? $row->nama_penandatangan : 'Bob Ariyos';
    $ttd_jab  = ($row && !empty($row->jabatan_penandatangan)) ? $row->jabatan_penandatangan : 'Director';
    $ttd_img  = $img_path . "ttd_notyet2.png";

    if ($row) {
        if ($row->ttd_persetujuan == '1') {
            $ttd_file = $img_path . "ttd_" . $ttd_id . ".png";
            $ttd_img = file_exists(FCPATH . $ttd_file) ? $ttd_file : ($img_path . "ttd_23.png");
        } else if ($row->ttd_persetujuan == '2') {
            $ttd_img = $img_path . "ttd_not.png";
        }
    }
    ?>

    <div class="print-toolbar no-print">
        <button onclick="window.print()">Cetak / Simpan PDF (A4)</button>
    </div>

    <div class="a4-page">
        <div>
            <div class="kop-header">
                <img src="<?= base_url('assets/img/kop_new.jpg') ?>" alt="Kop Surat">
                <hr class="kop-divider">
                <hr class="kop-divider-thin">
            </div>

            <div class="doc-title">
                <h1>SURAT KEPUTUSAN DIREKSI</h1>
                <p class="doc-number">Nomor : <?= htmlspecialchars($kode) ?></p>
            </div>

            <div class="perihal-row">
                <table class="perihal-table">
                    <tr>
                        <td width="90"><strong>Perihal</strong></td>
                        <td width="15">:</td>
                        <td><strong><?= htmlspecialchars($perihal) ?></strong></td>
                    </tr>
                </table>
            </div>

            <div class="content-body">
                <?php if ($isi1 !== ''): ?>
                    <p>Berdasarkan <?= htmlspecialchars($isi1) ?>, maka dengan ini diputuskan bahwa:</p>
                <?php else: ?>
                    <p>Dengan ini diputuskan bahwa:</p>
                <?php endif; ?>

                <div style="margin-top: 8px;">
                    <?= $isi2 ?>
                </div>
            </div>

            <div class="closing-text">
                Demikian surat keputusan ini dibuat, apabila di kemudian hari terdapat kekeliruan dan/atau kesalahan dalam penerbitan surat keputusan ini, maka perusahaan akan melakukan penyesuaian ulang sebagaimana mestinya.
            </div>

            <table class="signature-section">
                <tr>
                    <td></td>
                    <td class="sig-box">
                        Ditetapkan di : <?= htmlspecialchars($kota) ?><br>
                        Pada Tanggal : <?= htmlspecialchars($tgl) ?><br>
                        <strong>PT. Visi Yosindo Medikal</strong>
                        <div class="sig-image">
                            <?php if ($row && $row->ttd_persetujuan == '1'): ?>
                                <img src="<?= base_url($img_path . 'stample.png') ?>" alt="Cap Perusahaan" class="stamp-img">
                            <?php endif; ?>
                            <img src="<?= base_url($ttd_img) ?>" alt="TTD" class="ttd-img">
                        </div>
                        <strong><u><?= htmlspecialchars($ttd_nama) ?></u></strong><br>
                        <i><?= htmlspecialchars($ttd_jab) ?></i>
                    </td>
                </tr>
            </table>

            <?php if ($row && !empty($row->link_lampiran)): ?>
                <div class="lampiran-note">
                    <strong>Lampiran Pendukung:</strong> <?= htmlspecialchars($row->link_lampiran) ?>
                </div>
            <?php endif; ?>

            <?php
            if ($row && !empty($row->tembusan)) {
                $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $row->tembusan)));
                if (!empty($lines)) {
                    echo '<div class="tembusan-section"><strong>Tembusan :</strong><ol>';
                    foreach ($lines as $ln) {
                        echo '<li>' . htmlspecialchars($ln) . '</li>';
                    }
                    echo '</ol></div>';
                }
            }
            ?>
        </div>

        <div class="kop-footer">
            <img src="<?= base_url('assets/img/kop_surat_bawah.jpg') ?>" alt="Footer Kop Surat">
        </div>
    </div>

    <script>
        window.onload = function () {
            window.print();
        };
    </script>
</body>

</html>
