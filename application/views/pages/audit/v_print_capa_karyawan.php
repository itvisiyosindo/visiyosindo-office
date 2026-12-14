<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Lembar CAPA - <?= htmlspecialchars($first['nama_karyawan'] ?? 'Karyawan') ?> | <?= $this->config->item('apps_name') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap/css/bootstrap.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/vendor/font-awesome/css/all.min.css') ?>" />
    <style>
        @page { size: A4 portrait; margin: 10mm 12mm 10mm 12mm; }
        body { font-family: Arial, "Helvetica Neue", Helvetica, sans-serif; font-size: 8.5pt; color: #111827; background: #fff; line-height: 1.35; }
        .container-capa { max-width: 820px; margin: 0 auto; padding: 10px; }
        .table-iso { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .table-iso th, .table-iso td { border: 1px solid #1e293b; padding: 5px 7px; vertical-align: top; }
        .table-header-box { border: 1.5px solid #0f172a; margin-bottom: 12px; }
        .section-title { background-color: #f1f5f9; font-weight: bold; font-size: 8.5pt; text-transform: uppercase; padding: 4px 8px; border: 1px solid #1e293b; border-bottom: none; color: #0f172a; }
        .badge-status { display: inline-block; padding: 2px 6px; font-weight: bold; border-radius: 4px; font-size: 7.5pt; }
        .badge-closed { background: #dcfce7; color: #166534; border: 1px solid #22c55e; }
        .badge-open { background: #fee2e2; color: #991b1b; border: 1px solid #ef4444; }
        .ttd-box { text-align: center; height: 90px; }
        .ttd-img { max-height: 48px; max-width: 120px; object-fit: contain; margin: 0 auto; display: block; }
        @media print { .no-print { display: none !important; } body { -webkit-print-color-adjust: exact; print-color-adjust: exact; } .container-capa { padding: 0; max-width: 100%; } }
    </style>
</head>
<body>
<div class="no-print bg-light border-bottom p-3 mb-3 text-center">
    <button onclick="window.print()" class="btn btn-primary font-weight-bold px-4 mr-2">
        <i class="fas fa-print mr-1"></i> Cetak Rekap CAPA (A4)
    </button>
    <a href="<?= base_url('audit/capa?tahun=' . $year) ?>" class="btn btn-secondary font-weight-bold px-3">
        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar CAPA
    </a>
</div>

<div class="container-capa">
    <table class="table-iso table-header-box">
        <tr>
            <td style="width: 24%; text-align: center; vertical-align: middle; padding: 6px;">
                <img src="<?= base_url('assets/img/logo_vym.png') ?>" alt="Logo Perusahaan" style="max-height: 46px; max-width: 135px;">
                <div style="font-size: 7pt; font-weight: bold; margin-top: 4px; color: #334155;">
                    <?= (stripos($first['nama_divisi'] ?? '', 'SGM') !== false) ? 'PT SUMPAH GAJAH MADA' : 'PT VISI YOSINDO MEDIKAL' ?>
                </div>
            </td>
            <td style="width: 52%; text-align: center; vertical-align: middle; font-weight: bold;">
                <div style="font-size: 10.5pt;">REKAPITULASI LEMBAR KETIDAKSESUAIAN &amp; TINDAKAN PERBAIKAN</div>
                <div style="font-size: 12pt; font-weight: 800; color: #0f172a; margin-top: 2px;">(REKAP NCR &amp; CAPA PER KARYAWAN)</div>
                <div style="font-size: 7.5pt; font-weight: normal; color: #475569; margin-top: 2px;">Standar Sistem Manajemen Mutu ISO 9001:2015 Klausul 10.2</div>
            </td>
            <td style="width: 24%; font-size: 7.5pt; padding: 6px; vertical-align: middle;">
                <div><strong>Periode:</strong> Audit Tahun <?= $year ?></div>
                <div><strong>Total Temuan:</strong> <?= count($capa_items) ?> Item</div>
                <div><strong>Tgl Cetak:</strong> <?= date('d/m/Y') ?></div>
            </td>
        </tr>
    </table>

    <div class="section-title">I. INFORMASI AUDITEE / PIC TERKAIT</div>
    <table class="table-iso">
        <tr>
            <td style="width: 20%; background: #f8fafc; font-weight: bold;">Nama Karyawan</td>
            <td style="width: 30%;"><strong><?= htmlspecialchars($first['nama_karyawan'] ?? '-') ?></strong></td>
            <td style="width: 20%; background: #f8fafc; font-weight: bold;">Auditor Internal</td>
            <td style="width: 30%;"><?= htmlspecialchars($auditor_name) ?></td>
        </tr>
        <tr>
            <td style="background: #f8fafc; font-weight: bold;">Jabatan / Divisi</td>
            <td><?= htmlspecialchars($first['jabatan_karyawan'] ?? '-') ?> (<?= htmlspecialchars($first['nama_divisi'] ?? '-') ?>)</td>
            <td style="background: #f8fafc; font-weight: bold;">Atasan / Pimpinan</td>
            <td><?= htmlspecialchars($head_name) ?></td>
        </tr>
    </table>

    <div class="section-title">II. DAFTAR TEMUAN &amp; TINDAKAN PERBAIKAN (CAPA)</div>
    <table class="table-iso" style="font-size: 8pt;">
        <thead style="background: #f8fafc;">
            <tr>
                <th style="width: 28px; text-align: center;">No</th>
                <th style="width: 115px;">No. CAPA &amp; Item</th>
                <th>Fakta Temuan &amp; Akar Masalah (5-Why)</th>
                <th>Tindakan Koreksi &amp; Pencegahan</th>
                <th style="width: 70px; text-align: center;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($capa_items as $i => $c): ?>
                <tr>
                    <td style="text-align: center;"><?= $i + 1 ?></td>
                    <td>
                        <strong><?= htmlspecialchars($c['nomor_capa'] ?? '-') ?></strong><br>
                        <span style="font-size: 7.5pt; color: #475569;"><?= htmlspecialchars($c['jobdesk'] ?? '-') ?></span>
                    </td>
                    <td>
                        <div style="color: #991b1b;"><strong>Temuan:</strong> <?= htmlspecialchars($c['catatan_audit'] ?? '-') ?></div>
                        <div style="margin-top: 3px;"><strong>5-Why:</strong> <?= htmlspecialchars($c['akar_masalah'] ?? '-') ?></div>
                    </td>
                    <td>
                        <div><strong>Koreksi:</strong> <?= htmlspecialchars($c['tindakan_koreksi'] ?? '-') ?></div>
                        <div style="margin-top: 3px;"><strong>Pencegahan:</strong> <?= htmlspecialchars($c['tindakan_preventif'] ?? '-') ?></div>
                    </td>
                    <td style="text-align: center;">
                        <?php if (($c['status_capa'] ?? 'OPEN') === 'CLOSED'): ?>
                            <span class="badge-status badge-closed">CLOSED</span>
                        <?php else: ?>
                            <span class="badge-status badge-open">OPEN</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table class="table-iso" style="text-align: center; margin-top: 12px;">
        <tr style="background: #f8fafc; font-weight: bold;">
            <td style="width: 33.3%;">Auditee / PIC Terkait</td>
            <td style="width: 33.3%;">Auditor Internal</td>
            <td style="width: 33.3%;">Atasan / Pimpinan Terkait</td>
        </tr>
        <tr>
            <td class="ttd-box">
                <?php if ($has_auditee_ttd): ?><img src="<?= base_url($auditee_ttd) ?>" class="ttd-img"><?php else: ?><div style="height: 48px;"></div><?php endif; ?>
                <div style="font-weight: bold;"><?= htmlspecialchars($first['nama_karyawan'] ?? 'Auditee') ?></div>
                <div style="font-size: 7.5pt; color: #475569;"><?= htmlspecialchars($first['jabatan_karyawan'] ?? '-') ?></div>
            </td>
            <td class="ttd-box">
                <?php if ($has_auditor_ttd): ?><img src="<?= base_url($auditor_ttd) ?>" class="ttd-img"><?php else: ?><div style="height: 48px;"></div><?php endif; ?>
                <div style="font-weight: bold;"><?= htmlspecialchars($auditor_name) ?></div>
                <div style="font-size: 7.5pt; color: #475569;"><?= htmlspecialchars($auditor_pos) ?></div>
            </td>
            <td class="ttd-box">
                <?php if ($has_gm_ttd): ?><img src="<?= base_url($gm_ttd) ?>" class="ttd-img"><?php else: ?><div style="height: 48px;"></div><?php endif; ?>
                <div style="font-weight: bold;"><?= htmlspecialchars($head_name) ?></div>
                <div style="font-size: 7.5pt; color: #475569;"><?= htmlspecialchars($head_jabatan) ?></div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
