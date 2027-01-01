<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lembar CAPA - <?= htmlspecialchars($capa['nomor_capa'] ?? 'NCR/CAPA') ?> | <?= $this->config->item('apps_name') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap/css/bootstrap.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/vendor/font-awesome/css/all.min.css') ?>" />
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 12mm 10mm 12mm;
        }
        body {
            font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
            font-size: 9pt;
            color: #111827;
            background: #fff;
            line-height: 1.35;
        }
        .container-capa {
            max-width: 820px;
            margin: 0 auto;
            padding: 10px;
        }
        .table-iso {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .table-iso th, .table-iso td {
            border: 1px solid #1e293b;
            padding: 5px 8px;
            vertical-align: top;
        }
        .table-header-box {
            border: 1.5px solid #0f172a;
            margin-bottom: 14px;
        }
        .header-title-box {
            text-align: center;
            font-weight: bold;
        }
        .section-title {
            background-color: #f1f5f9;
            font-weight: bold;
            font-size: 9pt;
            text-transform: uppercase;
            padding: 4px 8px;
            border: 1px solid #1e293b;
            border-bottom: none;
            color: #0f172a;
        }
        .box-content {
            border: 1px solid #1e293b;
            padding: 8px 10px;
            margin-bottom: 12px;
            min-height: 52px;
            background: #fafafa;
        }
        .badge-status {
            display: inline-block;
            padding: 2px 8px;
            font-weight: bold;
            border-radius: 4px;
            font-size: 8pt;
        }
        .badge-closed { background: #dcfce7; color: #166534; border: 1px solid #22c55e; }
        .badge-open   { background: #fee2e2; color: #991b1b; border: 1px solid #ef4444; }
        .ttd-box {
            text-align: center;
            height: 95px;
            position: relative;
        }
        .ttd-img {
            max-height: 50px;
            max-width: 120px;
            object-fit: contain;
            margin: 0 auto;
            display: block;
        }
        @media print {
            .no-print { display: none !important; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .container-capa { padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>

<div class="no-print bg-light border-bottom p-3 mb-3 text-center">
    <button onclick="window.print()" class="btn btn-primary font-weight-bold px-4 mr-2">
        <i class="fas fa-print mr-1"></i> Cetak Dokumen CAPA (A4)
    </button>
    <a href="<?= base_url('audit/capa?tahun=' . $year) ?>" class="btn btn-secondary font-weight-bold px-3">
        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar CAPA
    </a>
</div>

<div class="container-capa">
    <!-- KOP FORMULIR MUTU ISO -->
    <table class="table-iso table-header-box">
        <tr>
            <td style="width: 25%; text-align: center; vertical-align: middle; padding: 6px;">
                <img src="<?= base_url('assets/img/logo_vym.png') ?>" alt="Logo Perusahaan" style="max-height: 48px; max-width: 140px;">
                <div style="font-size: 7.5pt; font-weight: bold; margin-top: 4px; color: #334155;">
                    <?= (stripos($capa['nama_divisi'] ?? '', 'SGM') !== false) ? 'PT SUMPAH GAJAH MADA' : 'PT VISI YOSINDO MEDIKAL' ?>
                </div>
            </td>
            <td class="header-title-box" style="width: 50%; vertical-align: middle;">
                <div style="font-size: 11pt; letter-spacing: 0.5px;">LAPORAN KETIDAKSESUAIAN &amp; TINDAKAN KOREKTIF / PENCEGAHAN</div>
                <div style="font-size: 13pt; font-weight: 800; color: #0f172a; margin-top: 2px;">(FORMULIR NCR &amp; CAPA)</div>
                <div style="font-size: 8pt; font-weight: normal; color: #475569; margin-top: 2px;">
                    Standar Sistem Manajemen Mutu ISO 9001:2015 Klausul 10.2
                </div>
            </td>
            <td style="width: 25%; font-size: 8pt; padding: 6px; vertical-align: middle;">
                <div><strong>No. CAPA :</strong> <span style="color:#0f172a; font-weight:bold;"><?= htmlspecialchars($capa['nomor_capa']) ?></span></div>
                <div><strong>Tgl Terbit:</strong> <?= !empty($capa['submitted_at']) ? date('d/m/Y', strtotime($capa['submitted_at'])) : date('d/m/Y') ?></div>
                <div><strong>Status:</strong> 
                    <?php if (($capa['status_capa'] ?? 'OPEN') === 'CLOSED'): ?>
                        <span class="badge-status badge-closed"><i class="fas fa-check-circle"></i> CLOSED</span>
                    <?php else: ?>
                        <span class="badge-status badge-open"><i class="fas fa-clock"></i> OPEN</span>
                    <?php endif; ?>
                </div>
                <div><strong>Halaman:</strong> 1 dari 1</div>
            </td>
        </tr>
    </table>

    <!-- BAGIAN I: INFORMASI AUDIT & AUDITEE -->
    <div class="section-title">I. INFORMASI UMUM AUDIT &amp; AUDITEE</div>
    <table class="table-iso" style="margin-bottom: 10px;">
        <tr>
            <td style="width: 20%; background: #f8fafc; font-weight: bold;">Nama Auditee / PIC</td>
            <td style="width: 30%;"><?= htmlspecialchars($capa['nama_karyawan'] ?? '-') ?></td>
            <td style="width: 20%; background: #f8fafc; font-weight: bold;">Auditor Internal</td>
            <td style="width: 30%;"><?= htmlspecialchars($capa['audited_by_name'] ?? 'Lead Auditor Internal') ?></td>
        </tr>
        <tr>
            <td style="background: #f8fafc; font-weight: bold;">Jabatan / Divisi</td>
            <td><?= htmlspecialchars($capa['jabatan_karyawan'] ?? '-') ?> (<?= htmlspecialchars($capa['nama_divisi'] ?? '-') ?>)</td>
            <td style="background: #f8fafc; font-weight: bold;">Periode Audit</td>
            <td>Tahun <?= $year ?> (Audit Internal Mutu)</td>
        </tr>
        <tr>
            <td style="background: #f8fafc; font-weight: bold;">Item / Jobdesk Terkait</td>
            <td colspan="3">
                <strong>[<?= htmlspecialchars($capa['item_id']) ?>]</strong> <?= htmlspecialchars($capa['jobdesk']) ?>
                <?php if (!empty($capa['detail_proyek'])): ?>
                    <div style="font-size: 8pt; color: #475569; font-style: italic;">Proyek: <?= htmlspecialchars($capa['detail_proyek']) ?></div>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <!-- BAGIAN II: TEMUAN AUDIT / KETIDAKSESUAIAN (NCR) -->
    <div class="section-title">II. URAIAN KETIDAKSESUAIAN (NON-CONFORMITY REPORT / NCR)</div>
    <table class="table-iso" style="margin-bottom: 10px;">
        <tr>
            <td style="width: 25%; background: #f8fafc; font-weight: bold;">Kategori Temuan</td>
            <td style="width: 25%;">
                <strong style="color: <?= ($capa['kategori_temuan'] === 'Major NCR') ? '#b91c1c' : '#b45309' ?>;">
                    <?= htmlspecialchars($capa['kategori_temuan'] ?? 'Minor NCR') ?>
                </strong>
            </td>
            <td style="width: 25%; background: #f8fafc; font-weight: bold;">Standar / Acuan</td>
            <td style="width: 25%;"><?= htmlspecialchars($capa['standar_klausul'] ?? 'ISO 9001:2015 Klausul 10.2') ?></td>
        </tr>
        <tr>
            <td style="background: #f8fafc; font-weight: bold;">Fakta Temuan Auditor (Bukti Objektif)</td>
            <td colspan="3" style="color: #991b1b; font-weight: 500;">
                <?= !empty($capa['catatan_audit']) ? nl2br(htmlspecialchars($capa['catatan_audit'])) : 'Dokumen bukti pekerjaan belum lengkap / belum diverifikasi valid.' ?>
            </td>
        </tr>
        <tr>
            <td style="background: #f8fafc; font-weight: bold;">Target Batas Waktu (Due Date)</td>
            <td colspan="3">
                <?= !empty($capa['due_date']) ? date('d F Y', strtotime($capa['due_date'])) : '14 (empat belas) hari kalender sejak temuan diterbitkan' ?>
            </td>
        </tr>
    </table>

    <!-- BAGIAN III: ANALISIS AKAR MASALAH (ROOT CAUSE ANALYSIS) -->
    <div class="section-title">III. ANALISIS AKAR MASALAH (ROOT CAUSE ANALYSIS - METODE 5-WHY / FISHBONE)</div>
    <div class="box-content">
        <?php if (!empty($capa['akar_masalah'])): ?>
            <?= nl2br(htmlspecialchars($capa['akar_masalah'])) ?>
        <?php else: ?>
            <span style="color: #94a3b8; font-style: italic;">(Belum diisi oleh Auditee)</span>
        <?php endif; ?>
    </div>

    <!-- BAGIAN IV: RENCANA TINDAKAN KOREKTIF & PREVENTIF (CAPA) -->
    <div class="section-title">IV. RENCANA TINDAKAN KOREKSI &amp; TINDAKAN PENCEGAHAN (CAPA PLAN)</div>
    <table class="table-iso" style="margin-bottom: 10px;">
        <tr>
            <td style="width: 50%; background: #f8fafc; font-weight: bold;">A. Tindakan Perbaikan Langsung (Koreksi)</td>
            <td style="width: 50%; background: #f8fafc; font-weight: bold;">B. Tindakan Pencegahan Sistemik (Preventive Action)</td>
        </tr>
        <tr>
            <td style="min-height: 60px;">
                <?= !empty($capa['tindakan_koreksi']) ? nl2br(htmlspecialchars($capa['tindakan_koreksi'])) : (!empty($capa['catatan_auditee']) ? nl2br(htmlspecialchars($capa['catatan_auditee'])) : '<span style="color:#94a3b8; font-style:italic;">(Belum diisi)</span>') ?>
                <?php $buktiLinks = Md_audit_system::pecahLinkValidasi($capa['link_validasi'] ?? ''); ?>
                <?php if (!empty($buktiLinks)): ?>
                    <div style="margin-top: 6px; font-size: 8pt; color: #1d4ed8; word-break: break-all;">
                        <strong>Bukti Tautan:</strong>
                        <?php if (count($buktiLinks) === 1): ?>
                            <?= htmlspecialchars($buktiLinks[0]) ?>
                        <?php else: ?>
                            <?php foreach ($buktiLinks as $n => $link): ?>
                                <div><?= $n + 1 ?>. <?= htmlspecialchars($link) ?></div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </td>
            <td>
                <?= !empty($capa['tindakan_preventif']) ? nl2br(htmlspecialchars($capa['tindakan_preventif'])) : '<span style="color:#94a3b8; font-style:italic;">(Belum diisi)</span>' ?>
            </td>
        </tr>
        <tr>
            <td colspan="2" style="font-size: 8pt; background: #fafafa;">
                <strong>Target Penyelesaian:</strong> <?= !empty($capa['target_selesai']) ? date('d F Y', strtotime($capa['target_selesai'])) : '-' ?> &nbsp;|&nbsp; 
                <strong>Penanggung Jawab (PIC):</strong> <?= htmlspecialchars($capa['pic_penanggung_jawab'] ?? ($capa['nama_karyawan'] ?? '-')) ?>
            </td>
        </tr>
    </table>

    <!-- BAGIAN V: VERIFIKASI PENUTUPAN TEMUAN (CLOSING VERIFICATION) -->
    <div class="section-title">V. VERIFIKASI PENUTUPAN TEMUAN (CLOSING &amp; EFFECTIVENESS REVIEW)</div>
    <table class="table-iso" style="margin-bottom: 12px;">
        <tr>
            <td style="width: 25%; background: #f8fafc; font-weight: bold;">Hasil Re-Verifikasi</td>
            <td style="width: 25%;">
                <strong><?= htmlspecialchars($capa['status_validasi'] ?? 'Menunggu Verifikasi') ?></strong>
            </td>
            <td style="width: 25%; background: #f8fafc; font-weight: bold;">Tanggal Verifikasi</td>
            <td style="width: 25%;"><?= !empty($capa['reverified_at']) ? date('d/m/Y H:i', strtotime($capa['reverified_at'])) : '-' ?></td>
        </tr>
        <tr>
            <td style="background: #f8fafc; font-weight: bold;">Catatan Evaluasi Efektivitas</td>
            <td colspan="3">
                <?= !empty($capa['catatan_reverifikasi']) ? nl2br(htmlspecialchars($capa['catatan_reverifikasi'])) : 'Menunggu tinjauan pemenuhan bukti dari auditor.' ?>
            </td>
        </tr>
        <tr>
            <td style="background: #f8fafc; font-weight: bold;">Keputusan Status Akhir</td>
            <td colspan="3">
                <?php if (($capa['status_capa'] ?? 'OPEN') === 'CLOSED'): ?>
                    <strong style="color: #15803d; font-size: 10pt;"><i class="fas fa-check-circle mr-1"></i> CLOSED (Tindakan Perbaikan Efektif &amp; Temuan Ditutup)</strong>
                <?php else: ?>
                    <strong style="color: #b91c1c; font-size: 10pt;"><i class="fas fa-clock mr-1"></i> OPEN (Tindakan Masih Berjalan / Belum Tuntas)</strong>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <!-- LEMBAR PENGESAHAN TANDA TANGAN 3 PIHAK -->
    <table class="table-iso" style="text-align: center;">
        <tr style="background: #f8fafc; font-weight: bold;">
            <td style="width: 33.3%;">Auditee / PIC Terkait</td>
            <td style="width: 33.3%;">Auditor Internal</td>
            <td style="width: 33.3%;">Atasan / Pimpinan Terkait</td>
        </tr>
        <tr>
            <td class="ttd-box">
                <?php if ($has_auditee_ttd): ?>
                    <img src="<?= base_url($auditee_ttd) ?>" alt="TTD Auditee" class="ttd-img">
                <?php else: ?>
                    <div style="height: 48px;"></div>
                <?php endif; ?>
                <div style="font-weight: bold; font-size: 8.5pt;"><?= htmlspecialchars($capa['nama_karyawan'] ?? 'Auditee') ?></div>
                <div style="font-size: 7.5pt; color: #475569;"><?= htmlspecialchars($capa['jabatan_karyawan'] ?? 'Auditee PIC') ?></div>
            </td>
            <td class="ttd-box">
                <?php if ($has_auditor_ttd): ?>
                    <img src="<?= base_url($auditor_ttd) ?>" alt="TTD Auditor" class="ttd-img">
                <?php else: ?>
                    <div style="height: 48px;"></div>
                <?php endif; ?>
                <div style="font-weight: bold; font-size: 8.5pt;"><?= htmlspecialchars($capa['audited_by_name'] ?? 'Novemby Ardiansyah P.L.') ?></div>
                <div style="font-size: 7.5pt; color: #475569;">Lead Auditor Mutu Internal</div>
            </td>
            <td class="ttd-box">
                <?php if ($has_gm_ttd): ?>
                    <img src="<?= base_url($gm_ttd) ?>" alt="TTD Direktur" class="ttd-img">
                <?php else: ?>
                    <div style="height: 48px;"></div>
                <?php endif; ?>
                <div style="font-weight: bold; font-size: 8.5pt;"><?= htmlspecialchars($head_name ?? 'Atasan / Pimpinan') ?></div>
                <div style="font-size: 7.5pt; color: #475569;"><?= htmlspecialchars($head_jabatan ?? 'Atasan Langsung / Kepala Divisi') ?></div>
            </td>
        </tr>
    </table>

    <div style="font-size: 7pt; color: #64748b; margin-top: 4px; display: flex; justify-content: space-between;">
        <span><em>Formulir FM-VYM-CAPA-01 | Rekaman Mutu ISO 9001:2015 | Bersifat Rahasia</em></span>
        <span><em>Dicetak dari Sistem Audit Internal (office.visiyosindo.id) pada <?= date('d/m/Y H:i') ?> WIB</em></span>
    </div>
</div>

</body>
</html>