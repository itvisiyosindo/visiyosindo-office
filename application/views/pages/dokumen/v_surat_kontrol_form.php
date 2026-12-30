<?php
defined('BASEPATH') or exit('No direct script access allowed');

$isView          = ($mode === 'view');
$idTrackingEnc   = encrypt($tracking->id);
$idKontrol       = $sk ? (int) $sk->id : 0;
$instansiNama    = trim((string) ($tracking->nama_instansi ?? 'Instansi'));
$instansiLengkap = trim((string) ($tracking->nama_instansi_lengkap ?? '')) ?: $instansiNama;
$jenisNama       = trim((string) ($tracking->nama_jenis ?? '-'));

$tpl         = (!$sk && !empty($prev_template)) ? $prev_template : null;
$defaultJudul    = 'LEMBAR KONTROL KONSULTASI REGULASI (' . $jenisNama . ')';
$defaultSubjudul = $instansiLengkap;

$judulVal    = $sk
    ? (trim((string) ($sk->judul_surat ?? '')) ?: $defaultJudul)
    : ($tpl && trim((string) ($tpl->judul_surat ?? '')) !== '' ? trim((string) $tpl->judul_surat) : $defaultJudul);
$subjudulVal = $sk
    ? (trim((string) ($sk->subjudul_surat ?? '')) ?: $defaultSubjudul)
    : ($tpl && trim((string) ($tpl->subjudul_surat ?? '')) !== '' ? trim((string) $tpl->subjudul_surat) : $defaultSubjudul);

$noDokumen   = $sk ? trim((string) ($sk->no_surat_kontrol ?? '')) : '';
$revisiLabel = $sk
    ? (trim((string) ($sk->revisi ?? '')) ?: 'Rev. 00')
    : ($tpl && trim((string) ($tpl->revisi ?? '')) !== '' ? trim((string) $tpl->revisi) : 'Rev. 00');
$tglVal      = $sk && !empty($sk->tgl_kunjungan) ? substr((string) $sk->tgl_kunjungan, 0, 10) : date('Y-m-d');
$waktuVal    = $sk ? trim((string) ($sk->waktu_konsultasi ?? '')) : '';
$lokasiVal   = $sk
    ? (trim((string) ($sk->lokasi_tujuan ?? '')) ?: $instansiLengkap)
    : ($tpl && trim((string) ($tpl->lokasi_tujuan ?? '')) !== '' ? trim((string) $tpl->lokasi_tujuan) : $instansiLengkap);
$unitVal     = $sk
    ? trim((string) ($sk->unit_konsultasi ?? ''))
    : ($tpl ? trim((string) ($tpl->unit_konsultasi ?? '')) : '');
$picVal      = $sk
    ? trim((string) ($sk->pic_instansi ?? ''))
    : ($tpl ? trim((string) ($tpl->pic_instansi ?? '')) : '');
$produkVal   = $sk
    ? (trim((string) ($sk->nama_produk ?? '')) ?: $tracking->nama_produk)
    : (($tpl && (int) ($tpl->id_tracking ?? 0) === (int) $tracking->id && trim((string) ($tpl->nama_produk ?? '')) !== '')
        ? trim((string) $tpl->nama_produk)
        : $tracking->nama_produk);
$perwakilan  = $sk
    ? (trim((string) ($sk->petugas_regulatory ?? '')) ?: $current_user)
    : ($tpl && trim((string) ($tpl->petugas_regulatory ?? '')) !== '' ? trim((string) $tpl->petugas_regulatory) : ($current_user . ' — Regulatory Affairs'));
$statusVal     = $sk ? (string) ($sk->status_kontrol ?? 'disetujui') : 'disetujui';
$statusLainVal = $sk ? trim((string) ($sk->status_lainnya ?? '')) : '';
$tindakVal     = $sk ? (trim((string) ($sk->tindak_lanjut ?? '')) ?: trim((string) ($sk->hasil_kunjungan ?? ''))) : '';
$buktiLinkVal  = !empty($sk_links) ? (string) ($sk_links[0]['url'] ?? '') : '';

$ts = strtotime($tglVal) ?: time();
$hariMap = [
    'Sun' => 'Minggu', 'Mon' => 'Senin', 'Tue' => 'Selasa',
    'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu',
];
$bulanMap = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$hariIndo       = $hariMap[date('D', $ts)] ?? date('D', $ts);
$tglLengkapIndo = date('d', $ts) . ' ' . ($bulanMap[(int) date('n', $ts)] ?? date('F', $ts)) . ' ' . date('Y', $ts);
$isApproved     = in_array($statusVal, ['disetujui', 'selesai'], true);
$isLainnya      = ($statusVal === 'lainnya');
$isRevisi       = (!$isApproved && !$isLainnya);

$verifMap = [
    'ok'     => 'Sudah sesuai',
    'proses' => 'Sedang konsultasi / verifikasi',
    'revisi' => 'Perlu revisi',
    'belum'  => 'Belum verifikasi',
];

$tableDocs = [];
if (!empty($sk_dokumen) && is_array($sk_dokumen)) {
    $tableDocs = $sk_dokumen;
} elseif ($isView && !empty($dokumen_list)) {
    foreach ($dokumen_list as $d) {
        $catText = trim((string) ($d->catatan ?? ''));
        $tableDocs[] = [
            'nama'  => (string) ($d->nama_dokumen ?? '-'),
            'link'  => (string) ($d->link_dokumen ?? ''),
            'hasil' => $catText !== '' ? $catText : ($verifMap[$d->verifikasi_status ?? 'belum'] ?? '-'),
        ];
    }
} elseif (!$isView && empty($sk) && !empty($dokumen_list)) {
    foreach ($dokumen_list as $d) {
        $tableDocs[] = [
            'nama'  => (string) ($d->nama_dokumen ?? ''),
            'link'  => (string) ($d->link_dokumen ?? ''),
            'hasil' => trim((string) ($d->catatan ?? '')) ?: 'Sudah sesuai',
        ];
    }
}

$activeSigner = !empty($signer_active) ? $signer_active : $signer_afyl;
$activeSignerId = (int) ($activeSigner['pengguna_id'] ?? 0);
?>

<style>
    .sk-paper-wrap {
        max-width: 900px;
        margin: 0 auto 24px auto;
    }
    .sk-paper {
        background: #ffffff;
        color: #000000;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.08);
        padding: 28px 36px 32px 36px;
        font-family: "Times New Roman", Times, serif;
        font-size: 13.5px;
        line-height: 1.45;
    }
    .sk-paper hr.kop-line {
        border: 0;
        border-top: 2px solid #000;
        margin: 2px 0;
    }
    .sk-paper-title {
        text-align: center;
        margin: 16px 0 12px 0;
    }
    .sk-paper-title h3 {
        font-family: "Times New Roman", Times, serif;
        font-size: 16px;
        font-weight: 700;
        color: #000;
        margin: 0;
        text-transform: uppercase;
    }
    .sk-paper-title .sub {
        font-size: 14.5px;
        font-weight: 700;
        color: #000;
        text-transform: uppercase;
        margin-top: 2px;
    }
    .sk-section-title {
        font-size: 13.5px;
        font-weight: 700;
        color: #000;
        text-transform: uppercase;
        margin: 16px 0 6px 0;
    }
    .sk-tbl {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10px;
        color: #000;
    }
    .sk-tbl th, .sk-tbl td {
        border: 1px solid #000;
        padding: 6px 9px;
        vertical-align: top;
    }
    .sk-tbl th {
        background: #e9eef5;
        font-weight: 700;
    }
    .sk-tbl .lbl {
        width: 34%;
        font-weight: 700;
        background: #f8fafc;
    }
    .sk-inline-ctrl {
        font-family: "Times New Roman", Times, serif;
        font-size: 13.5px;
        color: #000;
        width: 100%;
        border: 1px dashed #94a3b8;
        background: #f8fafc;
        border-radius: 3px;
        padding: 4px 7px;
    }
    .sk-inline-ctrl:focus {
        outline: none;
        border: 1px solid #0d4d7f;
        background: #ffffff;
    }
    .sk-radio-opt {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        padding: 7px 9px;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        margin-bottom: 6px;
        cursor: pointer;
        background: #ffffff;
    }
    .sk-radio-opt.active {
        border-color: #0d4d7f;
        background: #f0f7ff;
    }
    .sk-radio-opt input[type="radio"] {
        margin-top: 4px;
        width: auto;
    }
    .sk-sig-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }
    .sk-sig-table td {
        text-align: center;
        vertical-align: top;
        padding: 2px 10px;
    }
    .sk-sig-img {
        height: 76px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .sk-sig-img img {
        max-height: 72px;
        max-width: 180px;
    }
    .sk-sig-name {
        font-weight: 700;
        border-bottom: 1px solid #000;
        display: inline-block;
        min-width: 200px;
        padding-bottom: 2px;
    }
    @media (max-width: 767px) {
        .sk-paper { padding: 16px; }
    }
</style>

<header class="page-header">
    <h2><i class="fas fa-file-signature"></i>&nbsp;<?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= htmlspecialchars($page_desc, ENT_QUOTES, 'UTF-8') ?></span></li>
        </ol>
    </div>
</header>

<div class="sk-paper-wrap">
    <!-- TOP ACTION BAR -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px;">
        <div>
            <a href="<?= base_url('tracking_perizinan/detail/' . $idTrackingEnc . '#pane-kontrol') ?>" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left mr-1"></i> Kembali ke Tracking
            </a>
        </div>
        <div class="d-flex flex-wrap align-items-center" style="gap:6px;">
            <?php if ($isView): ?>
                <?php if ($can_manage): ?>
                    <a href="<?= base_url('tracking_perizinan/form_surat_kontrol/' . $idTrackingEnc . '/' . $idKontrol) ?>" class="btn btn-outline-primary btn-sm font-weight-bold">
                        <i class="fas fa-edit mr-1"></i> Edit Surat
                    </a>
                    <button type="button" class="btn btn-success btn-sm font-weight-bold" id="btnSendSkWaPage">
                        <i class="fab fa-whatsapp mr-1"></i> Kirim WA (<?= htmlspecialchars($wa_group_target, ENT_QUOTES, 'UTF-8') ?>)
                    </button>
                <?php endif; ?>
                <a href="<?= base_url('tracking_perizinan/print_surat_kontrol/' . $idTrackingEnc . '/' . $idKontrol) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm font-weight-bold">
                    <i class="fas fa-print mr-1"></i> Cetak / Simpan PDF
                </a>
            <?php else: ?>
                <button type="button" class="btn btn-primary btn-sm font-weight-bold btn-submit-sk" data-print="0">
                    <i class="fas fa-save mr-1"></i> Simpan Surat Kontrol
                </button>
                <button type="button" class="btn btn-success btn-sm font-weight-bold btn-submit-sk" data-print="1">
                    <i class="fas fa-print mr-1"></i> Simpan &amp; Cetak PDF
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!$isView): ?>
        <div class="alert alert-info py-2 px-3 small mb-3">
            <i class="fas fa-info-circle mr-1"></i>
            Isi langsung di lembar surat di bawah ini (judul, subjudul, identitas, daftar dokumen, hingga tindak lanjut semua bisa diedit).
            <?php if ($tpl): ?>
                <br><strong>Template otomatis dimuat</strong> dari Surat Kontrol sebelumnya — silakan sesuaikan jika ada perubahan.
            <?php endif; ?>
        </div>
        <form id="formSuratKontrolPage">
            <input type="hidden" name="id_tracking" value="<?= $idTrackingEnc ?>">
            <input type="hidden" name="id_kontrol" value="<?= $idKontrol ?>">
            <input type="hidden" name="hasil_kunjungan" id="sk_hasil_hidden" value="">
    <?php endif; ?>

    <!-- LEMBAR KERTAS SURAT KONTROL (FORMAT BA + LEMBAR KONTROL KONSULTASI) -->
    <div class="sk-paper">
        <div>
            <img src="<?= base_url('assets/img/kop_new.jpg') ?>" alt="Kop Surat" style="width:100%; display:block;">
            <hr class="kop-line">
            <hr class="kop-line">
        </div>

        <div class="sk-paper-title">
            <?php if ($isView): ?>
                <h3><?= htmlspecialchars($judulVal, ENT_QUOTES, 'UTF-8') ?></h3>
                <div class="sub"><?= htmlspecialchars($subjudulVal, ENT_QUOTES, 'UTF-8') ?></div>
            <?php else: ?>
                <input type="text" name="judul_surat" class="sk-inline-ctrl text-center font-weight-bold mb-1" style="font-size:15.5px; text-transform:uppercase;" value="<?= htmlspecialchars($judulVal, ENT_QUOTES, 'UTF-8') ?>" placeholder="Judul Lembar Kontrol">
                <input type="text" name="subjudul_surat" class="sk-inline-ctrl text-center font-weight-bold" style="font-size:14px; text-transform:uppercase;" value="<?= htmlspecialchars($subjudulVal, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nama Instansi / Subjudul">
            <?php endif; ?>
        </div>

        <!-- META BAR: NOMOR DOKUMEN & REVISI -->
        <table class="sk-tbl">
            <tr>
                <td style="width:50%;">
                    <strong>Nomor Dokumen:</strong>
                    <?php if ($isView): ?>
                        <?= htmlspecialchars($noDokumen ?: $tracking->kode_tracking, ENT_QUOTES, 'UTF-8') ?>
                    <?php else: ?>
                        <input type="text" name="no_surat_kontrol" class="sk-inline-ctrl mt-1" value="<?= htmlspecialchars($noDokumen, ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: 001-LKK-REG/VYM/RA/XII/2026">
                    <?php endif; ?>
                </td>
                <td style="width:50%;">
                    <strong>Revisi / Tanggal Terbit:</strong>
                    <?php if ($isView): ?>
                        <?= htmlspecialchars($revisiLabel . '/' . $tglLengkapIndo, ENT_QUOTES, 'UTF-8') ?>
                    <?php else: ?>
                        <div class="d-flex align-items-center mt-1" style="gap:6px;">
                            <input type="text" name="revisi" class="sk-inline-ctrl" style="max-width:120px;" value="<?= htmlspecialchars($revisiLabel, ENT_QUOTES, 'UTF-8') ?>" placeholder="Rev. 00">
                            <span id="skTglTerbitPreview" style="white-space:nowrap;">/ <?= htmlspecialchars($tglLengkapIndo, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <!-- BAGIAN I: IDENTITAS PELAKSANAAN KONSULTASI -->
        <div class="sk-section-title">I. IDENTITAS PELAKSANAAN KONSULTASI</div>
        <table class="sk-tbl">
            <tr>
                <td class="lbl">Tanggal Konsultasi</td>
                <td>
                    <?php if ($isView): ?>
                        <?= htmlspecialchars($hariIndo . ', ' . $tglLengkapIndo, ENT_QUOTES, 'UTF-8') ?>
                    <?php else: ?>
                        <input type="date" name="tgl_kunjungan" id="sk_tgl_input" class="sk-inline-ctrl" style="max-width:220px;" value="<?= htmlspecialchars($tglVal, ENT_QUOTES, 'UTF-8') ?>" required>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="lbl">Waktu Konsultasi</td>
                <td>
                    <?php if ($isView): ?>
                        <?= htmlspecialchars($waktuVal ?: '-', ENT_QUOTES, 'UTF-8') ?>
                    <?php else: ?>
                        <input type="text" name="waktu_konsultasi" class="sk-inline-ctrl" value="<?= htmlspecialchars($waktuVal, ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: 10.17 WIB">
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="lbl">Lokasi Konsultasi</td>
                <td>
                    <?php if ($isView): ?>
                        <?= htmlspecialchars($lokasiVal, ENT_QUOTES, 'UTF-8') ?>
                    <?php else: ?>
                        <input type="text" name="lokasi_tujuan" class="sk-inline-ctrl" value="<?= htmlspecialchars($lokasiVal, ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Lantai 1, Gedung Adhyatama">
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="lbl">Subdit / Kelas / Unit Konsultasi</td>
                <td>
                    <?php if ($isView): ?>
                        <?= htmlspecialchars($unitVal ?: $jenisNama, ENT_QUOTES, 'UTF-8') ?>
                    <?php else: ?>
                        <input type="text" name="unit_konsultasi" class="sk-inline-ctrl" value="<?= htmlspecialchars($unitVal, ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Alkes Kelas A">
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="lbl">Nama Petugas / Evaluator</td>
                <td>
                    <?php if ($isView): ?>
                        <?= htmlspecialchars($picVal ?: '-', ENT_QUOTES, 'UTF-8') ?>
                    <?php else: ?>
                        <input type="text" name="pic_instansi" class="sk-inline-ctrl" value="<?= htmlspecialchars($picVal, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nama petugas / evaluator <?= htmlspecialchars($instansiNama, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="lbl">Nama Produk</td>
                <td>
                    <?php if ($isView): ?>
                        <strong><?= nl2br(htmlspecialchars($produkVal, ENT_QUOTES, 'UTF-8')) ?></strong>
                    <?php else: ?>
                        <textarea name="nama_produk" id="sk_nama_produk" class="sk-inline-ctrl" rows="2" placeholder="Ketik / ubah nama produk (bisa lebih dari 1 baris)..."><?= htmlspecialchars($produkVal, ENT_QUOTES, 'UTF-8') ?></textarea>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="lbl">Perwakilan Perusahaan</td>
                <td>
                    <?php if ($isView): ?>
                        <?= htmlspecialchars($perwakilan, ENT_QUOTES, 'UTF-8') ?>
                    <?php else: ?>
                        <input type="text" name="petugas_regulatory" class="sk-inline-ctrl" value="<?= htmlspecialchars($perwakilan, ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Afyl — Regulatory Affairs">
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <!-- BAGIAN II: DAFTAR DOKUMEN YANG DIKONSULTASIKAN -->
        <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap:6px;">
            <div class="sk-section-title mb-1">II. DAFTAR DOKUMEN YANG DIKONSULTASIKAN</div>
            <?php if (!$isView): ?>
                <div style="font-family: Arial, sans-serif;">
                    <button type="button" class="btn btn-xs btn-outline-info font-weight-bold mr-1" id="btnLoadFromChecklist">
                        <i class="fas fa-download"></i> Muat dari Checklist
                    </button>
                    <button type="button" class="btn btn-xs btn-outline-success font-weight-bold" id="btnAddDokRow">
                        <i class="fas fa-plus"></i> Tambah Baris
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <table class="sk-tbl">
            <thead>
                <tr>
                    <th style="width:40px; text-align:center;">No</th>
                    <th style="width:30%;">Nama Dokumen</th>
                    <th style="width:30%;">Link Dokumen</th>
                    <th>Hasil Konsultasi / Catatan Evaluator</th>
                    <?php if (!$isView): ?>
                        <th style="width:38px; text-align:center;">#</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody id="skDokBody">
                <?php if ($isView): ?>
                    <?php if (empty($tableDocs)): ?>
                        <tr><td colspan="4" class="text-center font-italic">Belum ada daftar dokumen yang dikonsultasikan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($tableDocs as $idx => $td): ?>
                            <tr>
                                <td style="text-align:center;"><?= $idx + 1 ?></td>
                                <td><?= htmlspecialchars($td['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="word-break:break-all;">
                                    <?php if (!empty($td['link'])): ?>
                                        <a href="<?= htmlspecialchars($td['link'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" style="color:#0d4d7f;">
                                            <?= htmlspecialchars($td['nama'], ENT_QUOTES, 'UTF-8') ?> <i class="fas fa-external-link-alt fa-xs"></i>
                                        </a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><?= !empty($td['hasil']) ? nl2br(htmlspecialchars($td['hasil'], ENT_QUOTES, 'UTF-8')) : '-' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php else: ?>
                    <?php
                    $seedRows = !empty($tableDocs) ? $tableDocs : [['nama' => '', 'link' => '', 'hasil' => '']];
                    foreach ($seedRows as $idx => $td):
                    ?>
                        <tr class="sk-dok-tr">
                            <td class="text-center sk-row-no"><?= $idx + 1 ?></td>
                            <td><input type="text" name="dok_nama[]" class="sk-inline-ctrl" value="<?= htmlspecialchars($td['nama'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Nama dokumen"></td>
                            <td><input type="text" name="dok_link[]" class="sk-inline-ctrl" value="<?= htmlspecialchars($td['link'], ENT_QUOTES, 'UTF-8') ?>" placeholder="https://drive.google.com/..."></td>
                            <td><input type="text" name="dok_hasil[]" class="sk-inline-ctrl" value="<?= htmlspecialchars($td['hasil'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Sudah sesuai / catatan evaluator"></td>
                            <td class="text-center" style="font-family: Arial, sans-serif;">
                                <button type="button" class="btn btn-xs btn-outline-danger btn-del-dok-row" title="Hapus baris"><i class="fas fa-times"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- BAGIAN III: STATUS AKHIR & KETERANGAN TINDAK LANJUT -->
        <div class="sk-section-title">III. STATUS AKHIR &amp; KETERANGAN TINDAK LANJUT</div>
        <table class="sk-tbl">
            <tr>
                <td>
                    <strong>Status Hasil Konsultasi (Beri tanda centang &#9745; pada salah satu):</strong>
                    <?php if ($isView): ?>
                        <div class="mt-1">
                            <?= $isApproved ? '&#9745;' : '&#9744;' ?>
                            <strong>Disetujui / Approved:</strong> Seluruh dokumen yang dikonsultasikan telah dinyatakan sesuai/memenuhi persyaratan dan dapat dilanjutkan ke tahap pengajuan/unggah sistem.
                        </div>
                        <div class="mt-1">
                            <?= $isRevisi ? '&#9745;' : '&#9744;' ?>
                            <strong>Perlu Perbaikan / Catatan Tambahan:</strong> Terdapat catatan koreksi atau kelengkapan dokumen dari petugas <?= htmlspecialchars($instansiNama, ENT_QUOTES, 'UTF-8') ?> yang wajib ditindaklanjuti sebelum pengajuan resmi.
                        </div>
                        <div class="mt-1">
                            <?= $isLainnya ? '&#9745;' : '&#9744;' ?>
                            <strong>Lainnya:</strong> <?= $statusLainVal !== '' ? htmlspecialchars($statusLainVal, ENT_QUOTES, 'UTF-8') : '................................................................' ?>
                        </div>
                    <?php else: ?>
                        <div class="mt-2">
                            <label class="sk-radio-opt <?= $isApproved ? 'active' : '' ?>">
                                <input type="radio" name="status_kontrol" value="disetujui" <?= $isApproved ? 'checked' : '' ?>>
                                <span><strong>Disetujui / Approved:</strong> Seluruh dokumen yang dikonsultasikan telah dinyatakan sesuai/memenuhi persyaratan dan dapat dilanjutkan ke tahap pengajuan/unggah sistem.</span>
                            </label>
                            <label class="sk-radio-opt <?= $isRevisi ? 'active' : '' ?>">
                                <input type="radio" name="status_kontrol" value="perlu_revisi" <?= $isRevisi ? 'checked' : '' ?>>
                                <span><strong>Perlu Perbaikan / Catatan Tambahan:</strong> Terdapat catatan koreksi atau kelengkapan dokumen dari petugas <?= htmlspecialchars($instansiNama, ENT_QUOTES, 'UTF-8') ?> yang wajib ditindaklanjuti sebelum pengajuan resmi.</span>
                            </label>
                            <label class="sk-radio-opt <?= $isLainnya ? 'active' : '' ?> mb-0">
                                <input type="radio" name="status_kontrol" value="lainnya" <?= $isLainnya ? 'checked' : '' ?>>
                                <span style="flex:1;">
                                    <strong>Lainnya:</strong>
                                    <input type="text" name="status_lainnya" id="sk_status_lainnya" class="sk-inline-ctrl mt-1" value="<?= htmlspecialchars($statusLainVal, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tulis keterangan status hasil konsultasi lainnya...">
                                </span>
                            </label>
                        </div>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td>
                    <strong>Catatan Tambahan / Rencana Tindak Lanjut:</strong>
                    <?php if ($isView): ?>
                        <div class="mt-1"><?= $tindakVal !== '' ? nl2br(htmlspecialchars($tindakVal, ENT_QUOTES, 'UTF-8')) : '-' ?></div>
                    <?php else: ?>
                        <textarea name="tindak_lanjut" id="sk_tindak_input" class="sk-inline-ctrl mt-1" rows="3" placeholder="Contoh: Dokumen perizinan sudah sesuai dan dapat dilanjutkan unggah di sistem..." required><?= htmlspecialchars($tindakVal, ENT_QUOTES, 'UTF-8') ?></textarea>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td>
                    <strong>Link Drive Bukti Konsultasi:</strong>
                    <?php if ($isView): ?>
                        <div class="mt-1" style="word-break:break-all;">
                            <?php if (!empty($sk_links)): ?>
                                <?php foreach ($sk_links as $li => $lk): ?>
                                    <div>
                                        <a href="<?= htmlspecialchars($lk['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" style="color:#0d4d7f;">
                                            <i class="fab fa-google-drive"></i> <?= htmlspecialchars($lk['label'] ?: $lk['url'], ENT_QUOTES, 'UTF-8') ?> <i class="fas fa-external-link-alt fa-xs"></i>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <input type="url" name="link_dokumen" id="sk_bukti_link_input" class="sk-inline-ctrl mt-1" value="<?= htmlspecialchars($buktiLinkVal, ENT_QUOTES, 'UTF-8') ?>" placeholder="https://drive.google.com/... (opsional, link bukti konsultasi)">
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <!-- BLOK TANDA TANGAN (DISUSUN & DILAPORKAN OLEH - BISA PILIH PAK AFYL / BU FITRI / DLL) -->
        <table class="sk-sig-table">
            <tr>
                <td style="width:55%;"></td>
                <td style="width:45%;">
                    Jakarta Selatan, <span id="skTglSigPreview"><?= htmlspecialchars($tglLengkapIndo, ENT_QUOTES, 'UTF-8') ?></span><br>
                    Disusun &amp; Dilaporkan Oleh,
                </td>
            </tr>
            <tr>
                <td></td>
                <td>
                    <div class="sk-sig-img" id="skSigImgWrap">
                        <?php if (!empty($activeSigner['ttd_path'])): ?>
                            <img id="skSigImgPreview" src="<?= base_url($activeSigner['ttd_path']) ?>" alt="TTD <?= htmlspecialchars($activeSigner['nama'], ENT_QUOTES, 'UTF-8') ?>">
                        <?php else: ?>
                            <span id="skSigEmptyNote" class="text-muted small font-italic">(File TTD belum tersedia di server)</span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td></td>
                <td>
                    <?php if ($isView): ?>
                        <div class="sk-sig-name"><?= htmlspecialchars($activeSigner['nama'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div><?= htmlspecialchars($activeSigner['jabatan'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php else: ?>
                        <div style="max-width:260px; margin:0 auto;">
                            <select name="ttd_pengguna_id" id="sk_ttd_select" class="sk-inline-ctrl text-center font-weight-bold">
                                <?php foreach (($signer_options ?? []) as $opt): ?>
                                    <option value="<?= (int) $opt['pengguna_id'] ?>"
                                        data-nama="<?= htmlspecialchars($opt['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-jabatan="<?= htmlspecialchars($opt['jabatan'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-ttd-url="<?= !empty($opt['ttd_path']) ? htmlspecialchars(base_url($opt['ttd_path']), ENT_QUOTES, 'UTF-8') : '' ?>"
                                        <?= ((int) $opt['pengguna_id'] === $activeSignerId) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($opt['nama'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div id="skSigRolePreview" class="mt-1"><?= htmlspecialchars($activeSigner['jabatan'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <div class="mt-4">
            <img src="<?= base_url('assets/img/kop_surat_bawah.jpg') ?>" alt="Footer Kop Surat" style="width:100%; display:block;">
        </div>
    </div>

    <?php if (!$isView): ?>
        </form>
        <div class="d-flex flex-wrap justify-content-between align-items-center mt-3" style="gap:8px;">
            <a href="<?= base_url('tracking_perizinan/detail/' . $idTrackingEnc . '#pane-kontrol') ?>" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left mr-1"></i> Batal / Kembali
            </a>
            <div class="d-flex flex-wrap" style="gap:6px;">
                <button type="button" class="btn btn-primary font-weight-bold btn-submit-sk" data-print="0">
                    <i class="fas fa-save mr-1"></i> Simpan Surat Kontrol
                </button>
                <button type="button" class="btn btn-success font-weight-bold btn-submit-sk" data-print="1">
                    <i class="fas fa-print mr-1"></i> Simpan &amp; Cetak PDF
                </button>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    <?php if (!$isView): ?>
    var bulanIndo = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    var checklistDocs = <?= json_encode(array_map(function ($d) {
        return [
            'nama'  => (string) ($d->nama_dokumen ?? ''),
            'link'  => (string) ($d->link_dokumen ?? ''),
            'hasil' => trim((string) ($d->catatan ?? '')) ?: 'Sudah sesuai',
        ];
    }, $dokumen_list), JSON_UNESCAPED_UNICODE) ?>;

    function renumberDokRows() {
        $('#skDokBody tr.sk-dok-tr').each(function (i) {
            $(this).find('.sk-row-no').text(i + 1);
        });
    }

    function addDokRow(nama, link, hasil) {
        var $tr = $('<tr class="sk-dok-tr"></tr>');
        $tr.append('<td class="text-center sk-row-no"></td>');
        $tr.append($('<td></td>').append($('<input type="text" name="dok_nama[]" class="sk-inline-ctrl" placeholder="Nama dokumen">').val(nama || '')));
        $tr.append($('<td></td>').append($('<input type="text" name="dok_link[]" class="sk-inline-ctrl" placeholder="https://drive.google.com/...">').val(link || '')));
        $tr.append($('<td></td>').append($('<input type="text" name="dok_hasil[]" class="sk-inline-ctrl" placeholder="Sudah sesuai / catatan evaluator">').val(hasil || '')));
        $tr.append('<td class="text-center" style="font-family: Arial, sans-serif;"><button type="button" class="btn btn-xs btn-outline-danger btn-del-dok-row" title="Hapus baris"><i class="fas fa-times"></i></button></td>');
        $('#skDokBody').append($tr);
        renumberDokRows();
    }

    $('#btnAddDokRow').on('click', function () {
        addDokRow('', '', '');
    });

    $('#btnLoadFromChecklist').on('click', function () {
        if (!Array.isArray(checklistDocs) || checklistDocs.length === 0) {
            Swal.fire('Info', 'Checklist dokumen masih kosong.', 'info');
            return;
        }
        $('#skDokBody').empty();
        checklistDocs.forEach(function (d) { addDokRow(d.nama, d.link, d.hasil); });
    });

    $(document).on('click', '.btn-del-dok-row', function () {
        $(this).closest('tr.sk-dok-tr').remove();
        if ($('#skDokBody tr.sk-dok-tr').length === 0) {
            addDokRow('', '', '');
        } else {
            renumberDokRows();
        }
    });

    $('input[name="status_kontrol"]').on('change', function () {
        $('.sk-radio-opt').removeClass('active');
        $(this).closest('.sk-radio-opt').addClass('active');
        if ($(this).val() === 'lainnya') {
            $('#sk_status_lainnya').focus();
        }
    });

    $('#sk_status_lainnya').on('focus', function () {
        $('input[name="status_kontrol"][value="lainnya"]').prop('checked', true).trigger('change');
    });

    $('#sk_ttd_select').on('change', function () {
        var $opt = $(this).find(':selected');
        var ttdUrl = $opt.data('ttd-url') || '';
        var nama = $opt.data('nama') || '';
        var jabatan = $opt.data('jabatan') || '';
        $('#skSigRolePreview').text(jabatan);
        if (ttdUrl) {
            $('#skSigImgWrap').html($('<img>').attr('id', 'skSigImgPreview').attr('src', ttdUrl).attr('alt', 'TTD ' + nama));
        } else {
            $('#skSigImgWrap').html('<span id="skSigEmptyNote" class="text-muted small font-italic">(File TTD belum tersedia di server)</span>');
        }
    });

    $('#sk_tgl_input').on('change', function () {
        var v = $(this).val();
        if (!v) return;
        var p = v.split('-');
        if (p.length === 3) {
            var lbl = p[2] + ' ' + (bulanIndo[parseInt(p[1], 10) - 1] || p[1]) + ' ' + p[0];
            $('#skTglTerbitPreview').text('/ ' + lbl);
            $('#skTglSigPreview').text(lbl);
        }
    });

    $('.btn-submit-sk').on('click', function () {
        var openPrint = $(this).data('print') == 1;
        var $form = $('#formSuratKontrolPage');
        if (!$('#sk_tgl_input').val()) {
            Swal.fire('Perhatian', 'Tanggal konsultasi wajib diisi.', 'warning');
            return;
        }
        var tindak = $.trim($('#sk_tindak_input').val());
        if (tindak === '') {
            Swal.fire('Perhatian', 'Catatan Tambahan / Rencana Tindak Lanjut wajib diisi.', 'warning');
            $('#sk_tindak_input').focus();
            return;
        }
        $('#sk_hasil_hidden').val(tindak);

        var $btns = $('.btn-submit-sk').prop('disabled', true);
        $.post('<?= base_url("tracking_perizinan/save_surat_kontrol") ?>', $form.serialize(), function (res) {
            if (res.status === 'success') {
                if (openPrint && res.data && res.data.print_url) {
                    window.open(res.data.print_url, '_blank');
                }
                if (res.data && res.data.detail_url) {
                    window.location.href = res.data.detail_url;
                } else {
                    window.location.href = '<?= base_url("tracking_perizinan/detail/" . $idTrackingEnc . "#pane-kontrol") ?>';
                }
            } else {
                $btns.prop('disabled', false);
                Swal.fire('Gagal', res.message || 'Gagal menyimpan Surat Kontrol.', 'error');
            }
        }, 'json').fail(function () {
            $btns.prop('disabled', false);
            Swal.fire('Error', 'Gagal terhubung ke server.', 'error');
        });
    });
    <?php else: ?>
    $('#btnSendSkWaPage').on('click', function () {
        var $btn = $(this);
        Swal.fire({
            title: 'Kirim WA Surat Kontrol?',
            text: 'Detail & hasil konsultasi Surat Kontrol ini akan dikirim ke grup <?= htmlspecialchars($wa_group_target, ENT_QUOTES, 'UTF-8') ?>.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Kirim WA',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $btn.prop('disabled', true);
            $.post('<?= base_url("tracking_perizinan/send_surat_kontrol_wa") ?>', {
                id_tracking: '<?= $idTrackingEnc ?>',
                id_kontrol: <?= $idKontrol ?>
            }, function (res) {
                $btn.prop('disabled', false);
                if (res.status === 'success') {
                    Swal.fire('Terkirim', res.message, 'success');
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal mengirim WA.', 'error');
                }
            }, 'json').fail(function () {
                $btn.prop('disabled', false);
                Swal.fire('Error', 'Gagal terhubung ke server.', 'error');
            });
        });
    });
    <?php endif; ?>
});
</script>
