<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Keputusan Direksi SGM - <?= html_escape($surat->kode) ?></title>
    <style>
        @page { size: A4 portrait; margin: 10mm 18mm; }
        * { box-sizing: border-box; }
        body { background: #e5e7eb; margin: 0; padding: 20px 0; }
        .toolbar { width: 210mm; margin: 0 auto 12px; text-align: right; }
        .toolbar button { padding: 8px 16px; cursor: pointer; background: #2f9e44; color: #fff; border: 0; border-radius: 4px; }
        .a4 { width: 210mm; min-height: 297mm; margin: 0 auto; padding: 10mm 18mm; background: #fff; display: flex; flex-direction: column; justify-content: space-between; }
        .kop { width: 100%; display: block; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .a4 { width: 100%; min-height: 275mm; padding: 0; }
        }
    </style>
</head>

<body onload="window.print()">
    <div class="toolbar"><button onclick="window.print()">Cetak / Simpan PDF (A4)</button></div>
    <div class="a4">
        <div>
            <img class="kop" src="<?= base_url('assets/img/spp_sgm_kop.png') ?>" alt="Kop PT. Sumpah Gajah Mada">
            <?php $cetak = true; include __DIR__ . '/_isi_surat.php'; ?>
        </div>
        <img class="kop" src="<?= base_url('assets/img/spp_sgm_footer.jpg') ?>" alt="Footer PT. Sumpah Gajah Mada">
    </div>
</body>

</html>
