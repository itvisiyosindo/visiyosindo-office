<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form Checklist Pemeriksaan Kebersihan Ruangan X-Ray - <?= html_escape($record->tanggal) ?></title>
    <style>
        body {
            font-family: "Times New Roman", Times, serif;
            color: #111;
            margin: 28px 36px;
            font-size: 14px;
            line-height: 1.45;
        }
        .no-print {
            margin-bottom: 18px;
            font-family: Arial, sans-serif;
        }
        .no-print button {
            padding: 6px 14px;
            cursor: pointer;
            font-size: 13px;
        }
        h1 {
            font-size: 20px;
            margin: 0 0 18px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .meta-line {
            margin-bottom: 8px;
        }
        .meta-label {
            display: inline-block;
            width: 135px;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            font-family: Calibri, Arial, sans-serif;
            font-size: 13.5px;
        }
        th, td {
            padding: 6px 8px;
            vertical-align: middle;
        }
        th {
            border-bottom: 1.5px solid #222;
            text-align: left;
        }
        td {
            border-bottom: 1px solid #ddd;
        }
        .center { text-align: center; }
        .box {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 1.2px solid #222;
            line-height: 13px;
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            margin-right: 4px;
        }
        .section {
            margin-top: 20px;
        }
        .section-title {
            font-weight: bold;
            margin-bottom: 8px;
        }
        .catatan-box {
            border-bottom: 1px dotted #444;
            min-height: 24px;
            padding: 4px 0;
        }
        .footer-meta {
            margin-top: 28px;
            font-size: 12.5px;
            color: #444;
        }
        @media print {
            .no-print { display: none; }
            body { margin: 16px 20px; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">Cetak / Print</button>
    </div>

    <h1>FORM CHECKLIST PEMERIKSAAN<br>KEBERSIHAN RUANGAN X-RAY</h1>

    <div class="meta-line"><span class="meta-label">Nama Ruangan:</span> <?= html_escape($record->nama_ruangan) ?></div>
    <div class="meta-line"><span class="meta-label">Tanggal:</span> <?= html_escape($tanggal_label) ?></div>
    <div class="meta-line"><span class="meta-label">Bulan/Tahun:</span> <?= html_escape($bulan_tahun) ?></div>

    <table>
        <thead>
            <tr>
                <th class="center" style="width: 45px;">No.</th>
                <th>Uraian Pemeriksaan</th>
                <th class="center" style="width: 55px;">Ya</th>
                <th class="center" style="width: 60px;">Tidak</th>
                <th style="width: 26%;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($record->items as $it): ?>
                <tr>
                    <td class="center"><?= (int) $it['no'] ?></td>
                    <td><?= html_escape($it['uraian']) ?></td>
                    <td class="center"><span class="box"><?= $it['status'] === 'ya' ? '&#10003;' : '&nbsp;' ?></span></td>
                    <td class="center"><span class="box"><?= $it['status'] === 'tidak' ? '&#10003;' : '&nbsp;' ?></span></td>
                    <td><?= html_escape($it['keterangan']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="section">
        <div class="section-title">Kesimpulan Pemeriksaan:</div>
        <div style="margin-bottom: 6px;">
            <span class="box"><?= $record->kesimpulan === 'bersih' ? '&#10003;' : '&nbsp;' ?></span> Bersih dan sesuai
        </div>
        <div>
            <span class="box"><?= $record->kesimpulan === 'perlu_ulang' ? '&#10003;' : '&nbsp;' ?></span> Perlu dilakukan pembersihan ulang
        </div>
    </div>

    <div class="section">
        <div class="section-title">Catatan:</div>
        <div class="catatan-box"><?= nl2br(html_escape((string) $record->catatan)) ?></div>
    </div>

    <div class="footer-meta">
        Diperiksa oleh: <strong><?= html_escape($record->petugas_nama ?: '-') ?></strong>
        &nbsp;|&nbsp; Waktu simpan: <?= date('d/m/Y H:i', strtotime($record->updated_at)) ?> WIB
    </div>
</body>
</html>
