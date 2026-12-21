<?php
defined('BASEPATH') or exit('No direct script access allowed');

$instansiNama    = trim((string) ($tracking->nama_instansi ?? 'Instansi'));
$instansiLengkap = trim((string) ($tracking->nama_instansi_lengkap ?? '')) ?: $instansiNama;
$jenisNama       = trim((string) ($tracking->nama_jenis ?? '-'));
$judulSurat      = trim((string) ($sk->judul_surat ?? '')) ?: ('LEMBAR KONTROL KONSULTASI REGULASI (' . $jenisNama . ')');
$subjudulSurat   = trim((string) ($sk->subjudul_surat ?? '')) ?: $instansiLengkap;
$produkNama      = trim((string) (!empty($sk->nama_produk) ? $sk->nama_produk : ($tracking->nama_produk ?? '-')));
$noDokumen       = trim((string) ($sk->no_surat_kontrol ?: $tracking->kode_tracking));
$revisiLabel     = trim((string) ($sk->revisi ?? '')) ?: 'Rev. 00';
$lokasi          = trim((string) ($sk->lokasi_tujuan ?: $instansiLengkap));
$waktuKonsul     = trim((string) ($sk->waktu_konsultasi ?? '')) ?: '-';
$unitKonsul      = trim((string) ($sk->unit_konsultasi ?? '')) ?: ($jenisNama . (!empty($sk->detail_data) ? (' — ' . trim((string) $sk->detail_data)) : ''));
$perwakilan      = trim((string) ($sk->petugas_regulatory ?? '')) ?: ($signer_reg['nama'] ?? '-');
$catatanAkhir    = trim((string) ($sk->tindak_lanjut ?? '')) ?: trim((string) ($sk->hasil_kunjungan ?? ''));

$ts = !empty($sk->tgl_kunjungan) ? strtotime((string) $sk->tgl_kunjungan) : time();
$hariMap = [
    'Sun' => 'Minggu', 'Mon' => 'Senin', 'Tue' => 'Selasa',
    'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu',
];
$bulanMap = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$hariIndo = $hariMap[date('D', $ts)] ?? date('D', $ts);
$tglNum   = date('d', $ts);
$blnNum   = (int) date('n', $ts);
$blnIndo  = $bulanMap[$blnNum] ?? date('F', $ts);
$thnNum   = date('Y', $ts);
$tglLengkapIndo = "{$tglNum} {$blnIndo} {$thnNum}";

$isApproved = in_array((string) ($sk->status_kontrol ?? ''), ['disetujui', 'selesai'], true);

$verifMap = [
    'ok'     => 'Sudah sesuai',
    'proses' => 'Sedang konsultasi / verifikasi',
    'revisi' => 'Perlu revisi',
    'belum'  => 'Belum verifikasi',
];

// Gunakan daftar dokumen dari input Surat Kontrol; fallback ke checklist dokumen hanya untuk data lama
$tableDocs = [];
if (!empty($sk_dokumen) && is_array($sk_dokumen)) {
    $tableDocs = $sk_dokumen;
} elseif (!empty($dokumen_list)) {
    foreach ($dokumen_list as $d) {
        $catText = trim((string) ($d->catatan ?? ''));
        $tableDocs[] = [
            'nama'  => (string) ($d->nama_dokumen ?? '-'),
            'link'  => (string) ($d->link_dokumen ?? ''),
            'hasil' => $catText !== '' ? $catText : ($verifMap[$d->verifikasi_status ?? 'belum'] ?? '-'),
        ];
    }
}

$regSameAsAfyl = (
    (!empty($signer_reg['pengguna_id']) && !empty($signer_afyl['pengguna_id']) && (int) $signer_reg['pengguna_id'] === (int) $signer_afyl['pengguna_id'])
    || (stripos($perwakilan, 'afyl') !== false)
);
?>
<!doctype html>
<html lang="id">
<head>
    <base href="<?= base_url() ?>">
    <meta charset="UTF-8">
    <title>Lembar Kontrol Konsultasi — <?= htmlspecialchars($noDokumen, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="shortcut icon" href="<?= base_url('assets/img/favicon.png') ?>" />
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 14mm 12mm 14mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            background: #ffffff;
            color: #000000;
            font-family: "Times New Roman", Times, serif;
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .sheet {
            max-width: 820px;
            margin: 0 auto;
            padding: 8px 16px 16px 16px;
        }
        .no-print {
            text-align: right;
            margin-bottom: 10px;
            font-family: Arial, sans-serif;
        }
        .btn-print {
            background: #0d4d7f;
            color: #fff;
            border: none;
            padding: 6px 14px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
        }
        .kop-top img, .kop-bottom img {
            width: 100%;
            display: block;
        }
        hr.kop-line {
            border: 0;
            border-top: 2px solid #000;
            margin: 2px 0;
        }
        .doc-title {
            text-align: center;
            margin: 14px 0 10px 0;
        }
        .doc-title h1 {
            font-size: 14.5px;
            margin: 0;
            text-transform: uppercase;
            font-weight: bold;
            letter-spacing: 0.3px;
        }
        .doc-title .sub {
            font-size: 13.5px;
            font-weight: bold;
            margin-top: 2px;
            text-transform: uppercase;
        }
        table.meta-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 11.5px;
        }
        table.meta-bar td {
            border: 1px solid #000;
            padding: 5px 8px;
            width: 50%;
        }
        .section-heading {
            font-size: 12px;
            font-weight: bold;
            margin: 12px 0 5px 0;
            text-transform: uppercase;
        }
        table.grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 11.5px;
        }
        table.grid th, table.grid td {
            border: 1px solid #000;
            padding: 5px 8px;
            vertical-align: top;
        }
        table.grid th {
            background: #e9eef5;
            text-align: left;
            font-weight: bold;
        }
        .ident-label {
            width: 34%;
            font-weight: bold;
            background: #f8fafc;
        }
        .chk-line {
            margin: 4px 0;
        }
        .chk-box {
            font-family: "DejaVu Sans", "Segoe UI Symbol", Arial, sans-serif;
            font-size: 13px;
            margin-right: 4px;
        }
        table.sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            page-break-inside: avoid;
        }
        table.sig-table td {
            text-align: center;
            vertical-align: top;
            padding: 2px 10px;
        }
        .sig-img-wrap {
            height: 74px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .sig-img-wrap img {
            max-height: 70px;
            max-width: 170px;
        }
        .sig-name {
            font-weight: bold;
            border-bottom: 1px solid #000;
            display: inline-block;
            min-width: 190px;
            padding-bottom: 2px;
        }
        .sig-role {
            margin-top: 2px;
        }
        .kop-bottom {
            margin-top: 18px;
        }
        @media print {
            .no-print { display: none !important; }
            .sheet { max-width: 100%; padding: 0; }
        }
    </style>
</head>
<body>
<div class="sheet">
    <div class="no-print">
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="kop-top">
        <img src="<?= base_url('assets/img/kop_new.jpg') ?>" alt="Kop Surat" />
        <hr class="kop-line">
        <hr class="kop-line">
    </div>

    <div class="doc-title">
        <h1><?= htmlspecialchars($judulSurat, ENT_QUOTES, 'UTF-8') ?></h1>
        <div class="sub"><?= htmlspecialchars($subjudulSurat, ENT_QUOTES, 'UTF-8') ?></div>
    </div>

    <table class="meta-bar">
        <tr>
            <td><strong>Nomor Dokumen:</strong> <?= htmlspecialchars($noDokumen, ENT_QUOTES, 'UTF-8') ?></td>
            <td><strong>Revisi / Tanggal Terbit:</strong> <?= htmlspecialchars($revisiLabel . '/' . $tglLengkapIndo, ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
    </table>

    <div class="section-heading">I. IDENTITAS PELAKSANAAN KONSULTASI</div>
    <table class="grid">
        <tr>
            <td class="ident-label">Tanggal Konsultasi</td>
            <td><?= htmlspecialchars($hariIndo . ', ' . $tglLengkapIndo, ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <td class="ident-label">Waktu Konsultasi</td>
            <td><?= htmlspecialchars($waktuKonsul, ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <td class="ident-label">Lokasi Konsultasi</td>
            <td><?= htmlspecialchars($lokasi, ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <td class="ident-label">Subdit / Kelas / Unit Konsultasi</td>
            <td><?= htmlspecialchars($unitKonsul, ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <td class="ident-label">Nama Petugas / Evaluator</td>
            <td><?= htmlspecialchars($sk->pic_instansi ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <td class="ident-label">Nama Produk</td>
            <td><?= nl2br(htmlspecialchars($produkNama, ENT_QUOTES, 'UTF-8')) ?></td>
        </tr>
        <tr>
            <td class="ident-label">Perwakilan Perusahaan</td>
            <td><?= htmlspecialchars($perwakilan, ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
    </table>

    <div class="section-heading">II. DAFTAR DOKUMEN YANG DIKONSULTASIKAN</div>
    <table class="grid">
        <thead>
            <tr>
                <th style="width:36px; text-align:center;">No</th>
                <th style="width:30%;">Nama Dokumen</th>
                <th style="width:28%;">Link Dokumen</th>
                <th>Hasil Konsultasi / Catatan Evaluator</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($tableDocs)): ?>
                <?php foreach ($tableDocs as $idx => $td): ?>
                    <tr>
                        <td style="text-align:center;"><?= $idx + 1 ?></td>
                        <td><?= htmlspecialchars($td['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="word-break:break-all;">
                            <?php if (!empty($td['link'])): ?>
                                <a href="<?= htmlspecialchars($td['link'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" style="color:#0d4d7f;"><?= htmlspecialchars($td['nama'], ENT_QUOTES, 'UTF-8') ?></a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?= !empty($td['hasil']) ? nl2br(htmlspecialchars($td['hasil'], ENT_QUOTES, 'UTF-8')) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align:center; font-style:italic;">Belum ada daftar dokumen yang dikonsultasikan.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="section-heading">III. STATUS AKHIR &amp; KETERANGAN TINDAK LANJUT</div>
    <table class="grid">
        <tr>
            <td>
                <strong>Status Hasil Konsultasi (Beri tanda centang &#9745; pada salah satu):</strong>
                <div class="chk-line">
                    <span class="chk-box"><?= $isApproved ? '&#9745;' : '&#9744;' ?></span>
                    <strong>Disetujui / Approved:</strong> Seluruh dokumen yang dikonsultasikan telah dinyatakan sesuai/memenuhi persyaratan dan dapat dilanjutkan ke tahap pengajuan/unggah sistem.
                </div>
                <div class="chk-line">
                    <span class="chk-box"><?= !$isApproved ? '&#9745;' : '&#9744;' ?></span>
                    <strong>Perlu Perbaikan / Catatan Tambahan:</strong> Terdapat catatan koreksi atau kelengkapan dokumen dari petugas <?= htmlspecialchars($instansiNama, ENT_QUOTES, 'UTF-8') ?> yang wajib ditindaklanjuti sebelum pengajuan resmi.
                </div>
            </td>
        </tr>
        <tr>
            <td>
                <strong>Catatan Tambahan / Rencana Tindak Lanjut:</strong><br>
                <?= $catatanAkhir !== '' ? nl2br(htmlspecialchars($catatanAkhir, ENT_QUOTES, 'UTF-8')) : '-' ?>
            </td>
        </tr>
    </table>

    <table class="sig-table">
        <?php if ($regSameAsAfyl): ?>
            <tr>
                <td style="width:55%;"></td>
                <td style="width:45%;">
                    Jakarta Selatan, <?= htmlspecialchars($tglLengkapIndo, ENT_QUOTES, 'UTF-8') ?><br>
                    Disusun &amp; Dilaporkan Oleh,
                </td>
            </tr>
            <tr>
                <td></td>
                <td>
                    <div class="sig-img-wrap">
                        <?php if (!empty($signer_afyl['ttd_path'])): ?>
                            <img src="<?= base_url($signer_afyl['ttd_path']) ?>" alt="TTD <?= htmlspecialchars($signer_afyl['nama'], ENT_QUOTES, 'UTF-8') ?>">
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td></td>
                <td>
                    <div class="sig-name"><?= htmlspecialchars($signer_afyl['nama'], ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="sig-role"><?= htmlspecialchars($signer_afyl['jabatan'], ENT_QUOTES, 'UTF-8') ?></div>
                </td>
            </tr>
        <?php else: ?>
            <tr>
                <td style="width:50%;">
                    &nbsp;<br>
                    Disusun &amp; Dilaporkan Oleh,
                </td>
                <td style="width:50%;">
                    Jakarta Selatan, <?= htmlspecialchars($tglLengkapIndo, ENT_QUOTES, 'UTF-8') ?><br>
                    Diketahui / Disetujui Oleh,
                </td>
            </tr>
            <tr>
                <td>
                    <div class="sig-img-wrap">
                        <?php if (!empty($signer_reg['ttd_path'])): ?>
                            <img src="<?= base_url($signer_reg['ttd_path']) ?>" alt="TTD <?= htmlspecialchars($signer_reg['nama'], ENT_QUOTES, 'UTF-8') ?>">
                        <?php endif; ?>
                    </div>
                </td>
                <td>
                    <div class="sig-img-wrap">
                        <?php if (!empty($signer_afyl['ttd_path'])): ?>
                            <img src="<?= base_url($signer_afyl['ttd_path']) ?>" alt="TTD <?= htmlspecialchars($signer_afyl['nama'], ENT_QUOTES, 'UTF-8') ?>">
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="sig-name"><?= htmlspecialchars($signer_reg['nama'], ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="sig-role"><?= htmlspecialchars($signer_reg['jabatan'], ENT_QUOTES, 'UTF-8') ?></div>
                </td>
                <td>
                    <div class="sig-name"><?= htmlspecialchars($signer_afyl['nama'], ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="sig-role"><?= htmlspecialchars($signer_afyl['jabatan'], ENT_QUOTES, 'UTF-8') ?></div>
                </td>
            </tr>
        <?php endif; ?>
    </table>

    <div class="kop-bottom">
        <img src="<?= base_url('assets/img/kop_surat_bawah.jpg') ?>" alt="Footer Kop Surat" />
    </div>
</div>

<script>
    window.onload = function () {
        window.print();
    };
</script>
</body>
</html>
