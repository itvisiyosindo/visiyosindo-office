<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pernyataan Tanggung Jawab Unit Demo - <?= html_escape($row->kode_pengajuan) ?></title>
    <style>
        @page { size: A4 portrait; margin: 15mm 18mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10.5pt; color: #111827; line-height: 1.5; background: #fff; margin: 0; }
        .no-print { background: #f1f5f9; padding: 12px; text-align: center; border-bottom: 1px solid #cbd5e1; margin-bottom: 20px; }
        .btn-print { background: #1e3a8a; color: #fff; border: none; padding: 8px 20px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 10pt; }
        .container { max-width: 740px; margin: 0 auto; }
        .kop { text-align: center; border-bottom: 2.5px solid #0f172a; padding-bottom: 8px; margin-bottom: 18px; }
        .kop h2 { margin: 0; font-size: 14pt; letter-spacing: 0.5px; color: #0f172a; }
        .kop p { margin: 2px 0 0; font-size: 9pt; color: #475569; }
        .title { text-align: center; margin-bottom: 16px; }
        .title h3 { margin: 0; font-size: 12pt; text-decoration: underline; }
        .title span { font-size: 9.5pt; color: #334155; }
        table.info { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 10pt; }
        table.info td { padding: 3px 6px; vertical-align: top; }
        table.units { width: 100%; border-collapse: collapse; margin: 12px 0 16px; font-size: 9.5pt; }
        table.units th, table.units td { border: 1px solid #1e293b; padding: 6px 8px; text-align: left; }
        table.units th { background: #f1f5f9; }
        .statement { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 12px 14px; margin: 14px 0 24px; font-size: 10pt; text-align: justify; }
        table.ttd { width: 100%; border-collapse: collapse; margin-top: 28px; text-align: center; }
        table.ttd td { width: 50%; vertical-align: top; padding: 6px 16px; }
        .ttd-space { height: 75px; display: flex; align-items: center; justify-content: center; }
        .ttd-space img { max-height: 70px; max-width: 180px; }
        .ttd-line { display: inline-block; min-width: 200px; border-bottom: 1px solid #0f172a; font-weight: bold; padding-bottom: 2px; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="no-print">
    <button class="btn-print" onclick="window.print()">Cetak Form Pernyataan (A4)</button>
</div>
<div class="container">
    <div class="kop">
        <h2>PT VISI YOSINDO MEDIKAL</h2>
        <p>Formulir Resmi Peminjaman &amp; Tanggung Jawab Unit Demo</p>
    </div>

    <div class="title">
        <h3>SURAT PERNYATAAN TANGGUNG JAWAB UNIT DEMO</h3>
        <span>No. Pengajuan: <strong><?= html_escape($row->kode_pengajuan) ?></strong></span>
    </div>

    <p>Saya yang bertanda tangan di bawah ini:</p>
    <table class="info">
        <tr><td width="170">Nama Pengaju (Marketing)</td><td>: <strong><?= html_escape($row->nama_marketing ?: '-') ?></strong></td></tr>
        <tr><td>Judul / Kegiatan</td><td>: <?= html_escape($row->judul_kegiatan) ?></td></tr>
        <tr><td>Jenis Kegiatan</td><td>: <?= html_escape(!empty($row->jenis_kegiatan) ? $row->jenis_kegiatan : 'Presentasi / Demo') ?></td></tr>
        <tr><td>Nama Pelanggan / Instansi</td><td>: <?= html_escape($row->nama_instansi) ?></td></tr>
        <?php if (!empty($row->pic_pelanggan)): ?>
            <tr><td>PIC Pelanggan</td><td>: <?= html_escape($row->pic_pelanggan) ?></td></tr>
        <?php endif; ?>
        <tr><td>Lokasi Pelaksanaan</td><td>: <?= html_escape($row->lokasi_demo) ?></td></tr>
        <tr><td>Jadwal Pelaksanaan</td><td>: <?= (!empty($row->tanggal_mulai) && strtotime($row->tanggal_mulai) > 0) ? date('d/m/Y H:i', strtotime($row->tanggal_mulai)) : '-' ?></td></tr>
    </table>

    <p style="margin-bottom:4px;">Mengajukan peminjaman unit demo milik perusahaan sebagai berikut:</p>
    <table class="units">
        <thead>
            <tr>
                <th width="36" style="text-align:center;">No</th>
                <th>Nama Unit / Produk</th>
                <th width="65" style="text-align:center;">Jumlah</th>
                <th width="140">Serial Number</th>
                <th>Kondisi / Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($units)): ?>
                <tr><td colspan="5" style="text-align:center;">-</td></tr>
            <?php else: foreach ($units as $i => $u): ?>
                <tr>
                    <td style="text-align:center;"><?= $i + 1 ?></td>
                    <td><?= html_escape($u->nama_unit) ?></td>
                    <td style="text-align:center;"><?= (int) $u->jumlah ?></td>
                    <td><?= html_escape($u->serial_number ?: '-') ?></td>
                    <td><?= html_escape(trim(($u->kondisi_keluar ?: '') . ($u->keterangan ? ' - ' . $u->keterangan : '')) ?: '-') ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>

    <div class="statement">
        Dengan ini saya menyatakan <strong>bertanggung jawab penuh</strong> atas penjagaan, keamanan, kondisi fisik, dan kelengkapan seluruh unit demo tersebut di atas selama masa penggunaan hingga dikembalikan dan diperiksa kembali oleh pihak Warehouse. Apabila terjadi kerusakan, kekurangan aksesori, atau kehilangan selama masa peminjaman, saya bersedia melaporkan dan mengikuti proses evaluasi serta ketentuan perusahaan yang berlaku.
    </div>

    <table class="ttd">
        <tr>
            <td>
                <div>Yang Menyatakan / Pengaju,</div>
                <div class="ttd-space">
                    <?php if (!empty($row->ttd_marketing_serah)): ?>
                        <img src="<?= html_escape($row->ttd_marketing_serah) ?>" alt="TTD Pengaju">
                    <?php elseif (!empty($has_pengaju_ttd) && !empty($pengaju_ttd)): ?>
                        <img src="<?= base_url($pengaju_ttd) ?>" alt="TTD Pengaju">
                    <?php endif; ?>
                </div>
                <div class="ttd-line"><?= html_escape($row->nama_marketing ?: '( ................................ )') ?></div>
                <div style="font-size:9pt; color:#475569;">Marketing / PIC Pengaju</div>
            </td>
            <td>
                <div>Mengetahui,</div>
                <div class="ttd-space">
                    <?php if (!empty($row->ttd_warehouse_serah)): ?>
                        <img src="<?= html_escape($row->ttd_warehouse_serah) ?>" alt="TTD Warehouse">
                    <?php elseif (!empty($has_wh_ttd) && !empty($wh_ttd)): ?>
                        <img src="<?= base_url($wh_ttd) ?>" alt="TTD Warehouse">
                    <?php endif; ?>
                </div>
                <div class="ttd-line"><?= html_escape($row->nama_warehouse ?: '( ................................ )') ?></div>
                <div style="font-size:9pt; color:#475569;">Warehouse</div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
