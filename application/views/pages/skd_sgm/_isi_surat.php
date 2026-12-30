<?php
// Badan surat, dipakai bersama oleh halaman detail dan cetak.
$ttdDir = 'uploads/file_karyawan/ttd/';
$status = (int) $surat->status;
$ttdImg = $ttdDir . 'ttd_notyet2.png';
if ($status === Md_skd_sgm::STATUS_DISETUJUI) {
    $ttdImg = $ttdDir . 'ttd_' . (int) $surat->id_penandatangan . '.png';
} elseif ($status === Md_skd_sgm::STATUS_DITOLAK) {
    $ttdImg = $ttdDir . 'ttd_not.png';
}
$labelStatus = [
    Md_skd_sgm::STATUS_BARU      => 'Menunggu persetujuan',
    Md_skd_sgm::STATUS_DISETUJUI => 'Disetujui secara elektronik',
    Md_skd_sgm::STATUS_DITOLAK   => 'Ditolak',
][$status];
// Cap hanya di hasil cetak surat yang disetujui, sama seperti SKD VYM.
// File cap disimpan di server (uploads/ tidak masuk git) agar tidak ikut tersebar lewat repo.
$capImg   = $ttdDir . 'stample_sgm.png';
$adaCap   = !empty($cetak) && $status === Md_skd_sgm::STATUS_DISETUJUI && is_file(FCPATH . $capImg);
$links    = Md_skd_sgm::parseLinks($surat->link_lampiran);
$tembusan = Md_skd_sgm::parseTembusan($surat->tembusan);
$dasar    = rtrim(trim((string) $surat->isi1), ',');
?>
<style>
    .skd-surat { font-family: "Times New Roman", Times, serif; font-size: 11.5pt; line-height: 1.5; color: #000; }
    .skd-surat .judul { text-align: center; margin: 14px 0 18px; font-weight: bold; }
    .skd-surat .judul u { font-size: 14pt; }
    .skd-surat .isi { text-align: justify; margin: 12px 0; }
    .skd-surat .isi table { border-collapse: collapse; width: 100%; }
    .skd-surat .isi table td, .skd-surat .isi table th { border: 1px solid #333; padding: 4px 8px; }
    .skd-surat .ttd { width: 250px; margin-left: auto; page-break-inside: avoid; }
    .skd-surat .ttd-gambar { position: relative; height: 80px; display: flex; align-items: center; }
    .skd-surat .ttd-gambar img { max-height: 75px; max-width: 200px; position: relative; z-index: 2; }
    .skd-surat .ttd-gambar img.cap { position: absolute; left: -38px; top: -22px; width: 130px; max-width: none; max-height: none; opacity: .85; mix-blend-mode: multiply; z-index: 1; }
    .skd-surat .catatan { margin-top: 16px; font-size: 10pt; word-break: break-word; page-break-inside: avoid; }
    .skd-surat .catatan ol { margin: 2px 0 0; padding-left: 22px; }
</style>
<div class="skd-surat">
    <div class="judul">
        <u>SURAT KEPUTUSAN DIREKSI</u><br>
        Nomor : <?= html_escape($surat->kode) ?>
    </div>
    <div><strong>Perihal : <?= html_escape($surat->perihal) ?></strong></div>
    <div class="isi">
        <?= $dasar !== '' ? 'Berdasarkan ' . html_escape($dasar) . ', maka dengan ini diputuskan bahwa:' : 'Dengan ini diputuskan bahwa:' ?>
        <div><?= $surat->isi2 /* sudah lewat xss_clean saat disimpan */ ?></div>
    </div>
    <div class="isi">
        Demikian surat keputusan ini dibuat, apabila di kemudian hari terdapat kekeliruan dan/atau kesalahan dalam penerbitan surat keputusan ini, maka perusahaan akan melakukan penyesuaian ulang sebagaimana mestinya.
    </div>
    <div class="ttd">
        Ditetapkan di : <?= html_escape($surat->kota) ?><br>
        Pada Tanggal : <?= date('d-m-Y', strtotime($surat->tgl_surat)) ?><br>
        <strong>PT. Sumpah Gajah Mada</strong>
        <div class="ttd-gambar">
            <?php if ($adaCap): ?>
                <img src="<?= base_url($capImg) ?>" alt="Cap PT. Sumpah Gajah Mada" class="cap">
            <?php endif; ?>
            <?php if (is_file(FCPATH . $ttdImg)): ?>
                <img src="<?= base_url($ttdImg) ?>" alt="<?= $labelStatus ?>">
            <?php else: ?>
                <em><?= $labelStatus ?></em>
            <?php endif; ?>
        </div>
        <strong><u><?= html_escape($surat->nama_penandatangan) ?></u></strong><br>
        <em><?= html_escape($surat->jabatan_penandatangan) ?></em>
    </div>
    <?php if ($links): ?>
        <div class="catatan">
            <strong>Lampiran Pendukung:</strong>
            <ol>
                <?php foreach ($links as $url): ?>
                    <li><a href="<?= html_escape($url) ?>" target="_blank" rel="noopener"><?= html_escape($url) ?></a></li>
                <?php endforeach; ?>
            </ol>
        </div>
    <?php endif; ?>
    <?php if ($tembusan): ?>
        <div class="catatan">
            <strong>Tembusan:</strong>
            <ol>
                <?php foreach ($tembusan as $tujuan): ?>
                    <li><?= html_escape($tujuan) ?></li>
                <?php endforeach; ?>
            </ol>
        </div>
    <?php endif; ?>
</div>
