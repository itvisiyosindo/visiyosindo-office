<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>PKWT - <?= htmlspecialchars($pkwt->nomor_surat) ?></title>
  <style>
    @page {
      size: A4 portrait;
      margin: 15mm 18mm 18mm 18mm;
    }
    body {
      font-family: "Times New Roman", Times, serif;
      font-size: 11pt;
      line-height: 1.45;
      color: #000;
      margin: 0;
      padding: 0;
    }
    .kop img {
      width: 100%;
      height: auto;
      display: block;
      margin-bottom: 10px;
    }
    .judul {
      text-align: center;
      font-weight: bold;
      font-size: 12pt;
      line-height: 1.3;
      margin-bottom: 2px;
    }
    .garis-judul {
      border-top: 2px double #000;
      width: 60%;
      margin: 4px auto;
    }
    .nomor {
      text-align: center;
      font-size: 11pt;
      margin-bottom: 14px;
    }
    table.pihak {
      width: 100%;
      border-collapse: collapse;
      margin: 6px 0 8px 18px;
    }
    table.pihak td {
      vertical-align: top;
      padding: 1.5px 4px;
    }
    .ketentuan p {
      text-align: justify;
      margin: 6px 0;
    }
    .ketentuan ol {
      margin: 4px 0 8px 20px;
      padding-left: 16px;
      text-align: justify;
    }
    .ttd-wrap {
      width: 100%;
      margin-top: 24px;
      page-break-inside: avoid;
    }
    .ttd-wrap td {
      width: 50%;
      text-align: center;
      vertical-align: top;
    }
    .ttd-space {
      height: 70px;
    }
    @media print {
      .no-print { display: none !important; }
    }
  </style>
</head>
<body onload="window.print()">
  <div class="kop">
    <img src="<?= base_url('audit/img/Kop VYM Atas 2026.png') ?>" alt="Kop Surat PT. Visi Yosindo Medikal">
  </div>

  <div class="judul">
    PERJANJIAN KERJA WAKTU TERTENTU<br>
    (PKWT)<br>
    BAGI PEGAWAI TIDAK TETAP
  </div>
  <div class="garis-judul"></div>
  <div class="nomor">Nomor : <?= htmlspecialchars($pkwt->nomor_surat) ?></div>

  <?php
    $bulanIndo = array(1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember');
    $ts = $pkwt->tanggal_surat ? strtotime($pkwt->tanggal_surat) : time();
    $tglTeks = date('d', $ts) . ' bulan ' . $bulanIndo[(int)date('n', $ts)] . ' tahun ' . date('Y', $ts);
  ?>

  <p style="text-align:justify;">
    Pada hari ini <?= htmlspecialchars($pkwt->hari_surat) ?>, tanggal <?= $tglTeks ?> kami yang bertandatangan di bawah ini :
  </p>

  <table class="pihak">
    <tr><td width="20"><strong>I</strong></td><td width="140">Nama</td><td width="10">:</td><td><?= htmlspecialchars($pkwt->pihak1_nama) ?></td></tr>
    <tr><td></td><td>Jabatan</td><td>:</td><td><?= htmlspecialchars($pkwt->pihak1_jabatan) ?></td></tr>
    <tr><td></td><td>Perusahaan</td><td>:</td><td><?= htmlspecialchars($pkwt->pihak1_perusahaan) ?></td></tr>
    <tr><td></td><td>Alamat</td><td>:</td><td><?= htmlspecialchars($pkwt->pihak1_alamat) ?></td></tr>
  </table>
  <p>Bertindak untuk dan atas nama Perusahaan yang selanjutnya disebut, <strong>PIHAK PERTAMA</strong></p>

  <table class="pihak">
    <tr><td width="20"><strong>II</strong></td><td width="140">Nama</td><td width="10">:</td><td><?= htmlspecialchars($pkwt->pihak2_nama) ?></td></tr>
    <tr><td></td><td>NIK</td><td>:</td><td><?= htmlspecialchars((string)$pkwt->pihak2_nik) ?></td></tr>
    <tr><td></td><td>Tanggal Lahir</td><td>:</td><td><?= htmlspecialchars((string)$pkwt->pihak2_ttl) ?></td></tr>
    <tr><td></td><td>Jenis Kelamin</td><td>:</td><td><?= htmlspecialchars((string)$pkwt->pihak2_jk) ?></td></tr>
    <tr><td></td><td>Pendidikan Terakhir</td><td>:</td><td><?= htmlspecialchars((string)$pkwt->pihak2_pendidikan) ?></td></tr>
    <tr><td></td><td>Alamat</td><td>:</td><td><?= htmlspecialchars((string)$pkwt->pihak2_alamat) ?></td></tr>
  </table>
  <p>Bertindak untuk dan atas nama diri sendiri yang selanjutnya disebut, <strong>PIHAK KEDUA</strong></p>

  <p style="text-align:justify;">
    PIHAK PERTAMA dan PIHAK KEDUA Bersama sama disebut Para Pihak, terlebih dahulu menerangkan hal hal sebagai berikut:
  </p>
  <ol type="A" style="text-align:justify;">
    <li>Bahwa PIHAK PERTAMA adalah Perseroan Terbatas yang memiliki kegiatan usaha utama dalam bidang distributor alat kesehatan;</li>
    <li>Bahwa PIHAK PERTAMA dalam melaksanakan kegiatan usahanya tersebut, membutuhkan sumber daya manusia yang memiliki kemampuan dan keahlian di bidangnya masing-masing;</li>
    <li>Bahwa PIHAK PERTAMA telah melaksanakan proses seleksi dalam rangka memenuhi kebutuhan sumber daya manusia sebagaimana tersebut pada poin B di atas;</li>
    <li>Bahwa PIHAK KEDUA telah mengikuti seluruh rangkaian proses seleksi yang diadakan oleh PIHAK PERTAMA dan dinyatakan lulus.</li>
  </ol>
  <p style="text-align:justify;">
    Berdasarkan hal-hal tersebut diatas, PIHAK PERTAMA dan PIHAK KEDUA sepakat untuk mengikatkan diri satu sama lain dalam Perjanjian Kerja Waktu Tertentu, dengan ketentuan sebagaimana dituangkan dalam pasal-pasal di bawah ini:
  </p>

  <div class="ketentuan">
    <?= $ketentuan ?>
  </div>

  <table class="ttd-wrap">
    <tr>
      <td><strong>PIHAK PERTAMA</strong></td>
      <td><strong>PIHAK KEDUA</strong></td>
    </tr>
    <tr>
      <td class="ttd-space" style="vertical-align:middle;">
        <?php if ((int)$pkwt->ttd_pihak1 === 1):
          $p1Id = !empty($pkwt->pihak1_id) ? (int)$pkwt->pihak1_id : 54;
          $ttd1Url = '';
          $hasCapImg = false;
          foreach (array('ttd_' . $p1Id . '_cap.png', 'ttd_' . $p1Id . '.png', 'ttd_' . $p1Id . '.jpg') as $cand) {
            if (file_exists(FCPATH . 'uploads/file_karyawan/ttd/' . $cand)) {
              $ttd1Url = base_url('uploads/file_karyawan/ttd/' . $cand);
              if (strpos($cand, '_cap') !== false) $hasCapImg = true;
              break;
            }
          }
          if ($ttd1Url !== ''): ?>
            <div style="position:relative; display:inline-block;">
              <img src="<?= $ttd1Url ?>" style="max-height:68px; max-width:170px; position:relative; z-index:2;" alt="TTD Pihak Pertama">
              <?php if (!$hasCapImg): ?>
                <img src="<?= base_url('audit/img/Cap_PT_New.png') ?>" style="position:absolute; left:-45px; top:-18px; width:115px; height:auto; opacity:0.85; z-index:1; pointer-events:none;" alt="Cap Perusahaan">
              <?php endif; ?>
            </div>
          <?php else: ?>
            <div style="display:inline-block; border:1px solid #0b4da2; color:#0b4da2; padding:4px 10px; font-size:8.5pt; border-radius:3px;">
              <strong>Ditandatangani secara elektronik</strong><br>
              <?= $pkwt->ttd_pihak1_at ? date('d/m/Y H:i', strtotime($pkwt->ttd_pihak1_at)) : '' ?>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </td>
      <td class="ttd-space" style="vertical-align:middle;">
        <?php if ((int)$pkwt->ttd_pihak2 === 1):
          $p2Id = !empty($pkwt->pengguna_id) ? (int)$pkwt->pengguna_id : 0;
          $ttd2Url = '';
          if ($p2Id > 0) {
            foreach (array('ttd_' . $p2Id . '.png', 'ttd_' . $p2Id . '.jpg', 'ttd_' . $p2Id . '.jpeg') as $cand) {
              if (file_exists(FCPATH . 'uploads/file_karyawan/ttd/' . $cand)) {
                $ttd2Url = base_url('uploads/file_karyawan/ttd/' . $cand);
                break;
              }
            }
          }
          if ($ttd2Url !== ''): ?>
            <img src="<?= $ttd2Url ?>" style="max-height:68px; max-width:170px;" alt="TTD Pihak Kedua">
          <?php else: ?>
            <div style="display:inline-block; border:1px solid #0b4da2; color:#0b4da2; padding:4px 10px; font-size:8.5pt; border-radius:3px;">
              <strong>Ditandatangani secara elektronik</strong><br>
              <?= $pkwt->ttd_pihak2_at ? date('d/m/Y H:i', strtotime($pkwt->ttd_pihak2_at)) : '' ?>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </td>
    </tr>
    <tr>
      <td><strong>(<?= strtoupper(htmlspecialchars($pkwt->pihak1_nama)) ?>)</strong></td>
      <td><strong>(<?= strtoupper(htmlspecialchars($pkwt->pihak2_nama)) ?>)</strong></td>
    </tr>
  </table>
  <p style="font-size:9.5pt; margin-top:16px;">
    *Isi Perjanjian dapat berubah disesuaikan dengan kondisi perusahaan di kemudian hari.<br>
    *Kontrak ini menggunakan <strong>e-Meterai</strong> dan dianggap sah sesuai regulasi peraturan perundang-undangan yang berlaku.
  </p>
</body>
</html>
