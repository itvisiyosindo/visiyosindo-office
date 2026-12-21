<?php
defined('BASEPATH') or exit('No direct script access allowed');

$instansiNama    = trim((string) ($tracking->nama_instansi ?? 'Instansi'));
$instansiLengkap = trim((string) ($tracking->nama_instansi_lengkap ?? '')) ?: $instansiNama;
$jenisNama       = trim((string) ($tracking->nama_jenis ?? '-'));
$produkNama      = trim((string) (!empty($sk->nama_produk) ? $sk->nama_produk : ($tracking->nama_produk ?? '-')));
$noDokumen       = trim((string) ($sk->no_surat_kontrol ?: $tracking->kode_tracking));
$lokasi          = trim((string) ($sk->lokasi_tujuan ?: $instansiLengkap));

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
    'ok'     => 'Sudah sesuai / OK',
    'proses' => 'Sedang konsultasi / verifikasi',
    'revisi' => 'Perlu revisi',
    'belum'  => 'Belum verifikasi',
];

$regSameAsAfyl = (
    (!empty($signer_reg['pengguna_id']) && !empty($signer_afyl['pengguna_id']) && (int) $signer_reg['pengguna_id'] === (int) $signer_afyl['pengguna_id'])
    || (stripos((string) ($signer_reg['nama'] ?? ''), 'afyl') !== false)
);
?>
<!doctype html>
<html lang="id">
<head>
    <base href="<?= base_url() ?>">
    <meta charset="UTF-8">
    <title>Surat Kontrol — <?= htmlspecialchars($noDokumen, ENT_QUOTES, 'UTF-8') ?></title>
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
            line-height: 1.45;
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
            font-size: 15px;
            margin: 0;
            text-transform: uppercase;
            text-decoration: underline;
            letter-spacing: 0.3px;
        }
        .doc-title .sub {
            font-size: 13px;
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
            font-size: 12.5px;
            font-weight: bold;
            margin: 12px 0 6px 0;
            text-transform: uppercase;
        }
        table.grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 12px;
        }
        table.grid th, table.grid td {
            border: 1px solid #000;
            padding: 5px 8px;
            vertical-align: top;
        }
        table.grid th {
            background: #f2f4f7;
            text-align: left;
            font-weight: bold;
        }
        .ident-label {
            width: 34%;
            font-weight: bold;
            background: #fafafa;
        }
        .chk-line {
            margin: 4px 0;
        }
        .chk-box {
            font-family: "DejaVu Sans", "Segoe UI Symbol", Arial, sans-serif;
            font-size: 13px;
            margin-right: 4px;
        }
        .closing {
            margin: 12px 0 16px 0;
            text-align: justify;
        }
        table.sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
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
            min-width: 185px;
            padding-bottom: 2px;
        }
        .sig-role {
            font-style: italic;
            margin-top: 2px;
        }
        .tembusan {
            margin-top: 18px;
            font-size: 11px;
            font-style: italic;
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
        <h1>LEMBAR KONTROL KONSULTASI REGULASI (<?= htmlspecialchars($jenisNama, ENT_QUOTES, 'UTF-8') ?>)</h1>
        <div class="sub"><?= htmlspecialchars($instansiLengkap, ENT_QUOTES, 'UTF-8') ?></div>
    </div>

    <table class="meta-bar">
        <tr>
            <td><strong>Nomor Dokumen:</strong> <?= htmlspecialchars($noDokumen, ENT_QUOTES, 'UTF-8') ?></td>
            <td><strong>Tanggal / Kode Tracking:</strong> <?= htmlspecialchars($tglLengkapIndo, ENT_QUOTES, 'UTF-8') ?> &nbsp;|&nbsp; <?= htmlspecialchars($tracking->kode_tracking, ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
    </table>

    <p style="margin: 8px 0 10px 0;">
        Pada hari ini &nbsp;<u><?= htmlspecialchars($hariIndo, ENT_QUOTES, 'UTF-8') ?></u>&nbsp;
        Tanggal &nbsp;<u><?= htmlspecialchars($tglNum, ENT_QUOTES, 'UTF-8') ?></u>&nbsp;
        Bulan &nbsp;<u><?= htmlspecialchars($blnIndo, ENT_QUOTES, 'UTF-8') ?></u>&nbsp;
        Tahun &nbsp;<u><?= htmlspecialchars($thnNum, ENT_QUOTES, 'UTF-8') ?></u>,
        telah dilaksanakan konsultasi / kontrol dokumen perizinan dengan rincian sebagai berikut:
    </p>

    <div class="section-heading">I. Identitas Pelaksanaan Konsultasi</div>
    <table class="grid">
        <tr>
            <td class="ident-label">Tanggal Konsultasi</td>
            <td><?= htmlspecialchars($hariIndo . ', ' . $tglLengkapIndo, ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <td class="ident-label">Instansi &amp; Jenis Perizinan</td>
            <td><?= htmlspecialchars($instansiLengkap . ' — ' . $jenisNama, ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <td class="ident-label">Lokasi / Tujuan Konsultasi</td>
            <td><?= htmlspecialchars($lokasi, ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <td class="ident-label">Nama Petugas / Evaluator</td>
            <td><?= htmlspecialchars($sk->pic_instansi ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <td class="ident-label">Nama Produk / Perizinan</td>
            <td><strong><?= htmlspecialchars($produkNama, ENT_QUOTES, 'UTF-8') ?></strong></td>
        </tr>
        <?php if (!empty($sk->detail_data)): ?>
        <tr>
            <td class="ident-label">Unit / Detail Pengajuan</td>
            <td><?= nl2br(htmlspecialchars($sk->detail_data, ENT_QUOTES, 'UTF-8')) ?></td>
        </tr>
        <?php endif; ?>
        <tr>
            <td class="ident-label">Perwakilan Perusahaan</td>
            <td><?= htmlspecialchars(($signer_reg['nama'] ?? ($sk->petugas_regulatory ?: '-')) . (!empty($signer_reg['jabatan']) ? (' — ' . $signer_reg['jabatan']) : ''), ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
    </table>

    <div class="section-heading">II. Daftar Dokumen yang Dikonsultasikan</div>
    <table class="grid">
        <thead>
            <tr>
                <th style="width:36px; text-align:center;">No</th>
                <th style="width:30%;">Nama Dokumen</th>
                <th style="width:26%;">Link Dokumen</th>
                <th>Hasil Konsultasi / Catatan Evaluator</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $rowNo = 0;
            if (!empty($dokumen_list)):
                foreach ($dokumen_list as $d):
                    $rowNo++;
                    $catText = trim((string) ($d->catatan ?? ''));
                    $verText = $verifMap[$d->verifikasi_status ?? 'belum'] ?? 'Belum verifikasi';
                    $hasilCell = $catText !== '' ? $catText : $verText;
            ?>
                <tr>
                    <td style="text-align:center;"><?= $rowNo ?></td>
                    <td><?= htmlspecialchars($d->nama_dokumen, ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="word-break:break-all; font-size:11px;">
                        <?php if (!empty($d->link_dokumen)): ?>
                            <a href="<?= htmlspecialchars($d->link_dokumen, ENT_QUOTES, 'UTF-8') ?>" target="_blank" style="color:#000;"><?= htmlspecialchars($d->nama_dokumen, ENT_QUOTES, 'UTF-8') ?></a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td><?= nl2br(htmlspecialchars($hasilCell, ENT_QUOTES, 'UTF-8')) ?></td>
                </tr>
            <?php
                endforeach;
            endif;
            if (!empty($sk_links)):
                foreach ($sk_links as $idx => $lk):
                    $rowNo++;
                    $lbl = $lk['label'] !== '' ? $lk['label'] : ('Lampiran Surat Kontrol #' . ($idx + 1));
            ?>
                <tr>
                    <td style="text-align:center;"><?= $rowNo ?></td>
                    <td><?= htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="word-break:break-all; font-size:11px;">
                        <a href="<?= htmlspecialchars($lk['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" style="color:#000;"><?= htmlspecialchars($lk['url'], ENT_QUOTES, 'UTF-8') ?></a>
                    </td>
                    <td>Lampiran Surat Kontrol</td>
                </tr>
            <?php
                endforeach;
            endif;
            if ($rowNo === 0):
            ?>
                <tr>
                    <td colspan="4" style="text-align:center; font-style:italic;">Tidak ada daftar dokumen terlampir.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="section-heading">III. Status Akhir &amp; Keterangan Tindak Lanjut</div>
    <table class="grid">
        <tr>
            <td>
                <strong>Status Hasil Konsultasi:</strong>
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
                <strong>Hasil Kunjungan / Konsultasi:</strong><br>
                <?= nl2br(htmlspecialchars($sk->hasil_kunjungan, ENT_QUOTES, 'UTF-8')) ?>
            </td>
        </tr>
        <tr>
            <td>
                <strong>Catatan Tambahan / Rencana Tindak Lanjut:</strong><br>
                <?= !empty($sk->tindak_lanjut) ? nl2br(htmlspecialchars($sk->tindak_lanjut, ENT_QUOTES, 'UTF-8')) : '-' ?>
            </td>
        </tr>
    </table>

    <div class="closing">
        Demikian lembar surat kontrol ini dibuat, agar dapat digunakan sebagaimana mestinya. Atas perhatian dan kerjasamanya diucapkan terima kasih.
    </div>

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

    <div class="tembusan">
        Tembusan :<br>
        1. Presiden Director<br>
        2. Director<br>
        3. Arsip
    </div>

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
