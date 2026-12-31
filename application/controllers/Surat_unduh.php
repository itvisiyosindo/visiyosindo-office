<?php
error_reporting(E_ALL & ~E_NOTICE);
ini_set('display_errors', 0);

use Mpdf\Mpdf;

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Unduh semua surat satu jenis dalam satu ZIP, satu file PDF per surat (tombol "Download Semua" di daftar surat).
 *
 * Cakupan mengikuti halaman daftarnya:
 * - semua : isi daftar persetujuan, hanya untuk yang punya akses ke daftar itu
 * - milik : surat yang diajukan pengguna yang login
 */
class Surat_unduh extends CI_Controller
{
  public function __construct()
  {
    parent::__construct();
    date_default_timezone_set('Asia/Jakarta');
    $this->load->model('md_surat_new');
    $this->load->model('md_surat_list');
    $this->load->model('md_surat_part_two');
    $this->load->helper('terbilang_helper');
    $this->load->helper('tanggal_helper');
    $this->load->helper('datetime_helper');
    $this->load->helper('encrypt_helper');
  }

  public function zip($jenis = '', $cakupan = 'semua')
  {
    grantAccessFor('all');

    $cfg = $this->_jenis()[$jenis] ?? null;
    if (!$cfg || !in_array($cakupan, ['semua', 'milik'], true) || ($cakupan === 'milik' && empty($cfg['milik']))) {
      $this->_gagal(404, 'Jenis surat tidak dikenal.');
      return;
    }
    if ($cakupan === 'semua' && !$cfg['boleh']) {
      $this->_gagal(403, 'Anda tidak memiliki akses ke daftar surat ini.');
      return;
    }

    // Rentang bulan hanya berlaku di dalam satu tahun; tanpa tahun, semua surat ikut
    $tahun  = (int) $this->input->get('tahun');
    $dari   = min(12, max(1, (int) ($this->input->get('dari') ?: 1)));
    $sampai = min(12, max(1, (int) ($this->input->get('sampai') ?: 12)));
    if ($dari > $sampai) {
      list($dari, $sampai) = [$sampai, $dari];
    }
    $periode = '';
    if ($tahun > 0) {
      $bulan   = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
      $periode = ($dari === 1 && $sampai === 12 ? '' : $bulan[$dari] . ($dari === $sampai ? '' : ' - ' . $bulan[$sampai]) . ' ') . $tahun;
    }

    @ini_set('memory_limit', '1024M');
    @set_time_limit(600);

    // Pakai query daftar yang sama dengan halamannya, jadi suratnya pasti sama dengan yang terlihat di sana
    $daftar   = $cfg[$cakupan]();
    $idKolom  = $cfg['id'];
    $tglKolom = $cfg['tgl'];

    // Prosesnya bisa lama: lepas kunci sesi agar halaman lain tetap bisa dibuka
    session_write_close();

    $sesuaiPeriode = function ($tanggal) use ($tahun, $dari, $sampai) {
      if ($tahun <= 0) {
        return true;
      }
      $waktu = strtotime((string) $tanggal);
      $bln   = (int) date('n', $waktu);
      return (int) date('Y', $waktu) === $tahun && $bln >= $dari && $bln <= $sampai;
    };

    $semuaSurat = [];
    foreach ($daftar['data'] as $row) {
      // Kalau tanggalnya sudah ada di daftar, lewati periode lain sebelum mengambil detailnya
      if (isset($row->$tglKolom) && !$sesuaiPeriode($row->$tglKolom)) {
        continue;
      }
      $surat = $cfg['ambil']($row->$idKolom)[0] ?? null;
      if (!$surat || !$sesuaiPeriode($surat->$tglKolom)) {
        continue;
      }
      $semuaSurat[(int) $row->$idKolom] = $surat;
    }
    if (!$semuaSurat) {
      $this->_gagal(404, 'Belum ada surat yang bisa diunduh' . ($periode !== '' ? ' untuk ' . $periode : '') . '.');
      return;
    }
    uksort($semuaSurat, function ($a, $b) use ($semuaSurat, $tglKolom) {
      return [strtotime((string) $semuaSurat[$a]->$tglKolom), $a] <=> [strtotime((string) $semuaSurat[$b]->$tglKolom), $b];
    });

    $namaZip = str_replace(' ', '_', $cfg['nama']) . '_' . ($cakupan === 'milik' ? 'Saya' : 'Semua')
      . ($periode !== '' ? '_' . str_replace([' - ', ' '], ['-', '_'], $periode) : '') . '_' . date('Y-m-d') . '.zip';

    $obAwal = ob_get_level();
    try {
      $berkas = $this->_buatZip($cfg, $semuaSurat);
    } catch (\Throwable $e) {
      // Buang sisa tampilan surat yang gagal di tengah jalan
      while (ob_get_level() > $obAwal) {
        @ob_end_clean();
      }
      log_message('error', 'surat_unduh/' . $jenis . ': ' . $e->getMessage());
      $this->_gagal(500, 'File ZIP gagal dibuat. Silakan coba lagi.');
      return;
    }

    while (ob_get_level() > 0) {
      @ob_end_clean();
    }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $namaZip . '"');
    header('Content-Length: ' . filesize($berkas));
    header('Cache-Control: private, no-store');
    readfile($berkas);
    exit;
  }

  /** Buat ZIP berisi satu PDF per surat, kembalikan path file sementaranya */
  private function _buatZip($cfg, $semuaSurat)
  {
    if (!class_exists('ZipArchive')) {
      throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia di server.');
    }
    $berkas = tempnam($this->_tempDir(), 'unduh_');
    // Dihapus di akhir request, juga kalau gagal atau unduhannya dibatalkan
    register_shutdown_function(function () use ($berkas) {
      @unlink($berkas);
    });

    $zip = new ZipArchive();
    if ($zip->open($berkas, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
      throw new RuntimeException('Arsip ZIP tidak bisa dibuat.');
    }

    $no  = 0;
    $pdf = $this->_pdfPerSurat($cfg, $semuaSurat);
    foreach ($semuaSurat as $id => $surat) {
      $zip->addFromString($this->_namaPdf(++$no, $cfg, $id, $surat), $pdf[$id]);
    }

    // Lampiran surat berupa tautan (bukan file di server), jadi disertakan sebagai daftar tautan
    if (property_exists(reset($semuaSurat), 'lampiran')) {
      $mpdf = $this->_mpdf();
      $mpdf->SetTitle('Daftar Lampiran ' . $cfg['nama']);
      $mpdf->AddPage('P', '', '1', '', '', '5', '5', '10', '10');
      $mpdf->WriteHTML($this->load->view('pages/v_print/print_daftar_lampiran', [
        'judul'     => $cfg['nama'],
        'daftar'    => $semuaSurat,
        'kolomKode' => $cfg['kode'],
        'kolomTgl'  => $cfg['tgl'],
      ], true));
      $zip->addFromString('Daftar_Lampiran.pdf', $mpdf->Output('', 'S'));
    }

    if (!$zip->close()) {
      throw new RuntimeException('Arsip ZIP gagal disimpan.');
    }
    return $berkas;
  }

  /** Contoh: 001_012-STA-HRGA-VYM-VII-2026_Nama_Penerima.pdf (nomor urut menjaga urutan dan mencegah nama kembar) */
  private function _namaPdf($no, $cfg, $id, $surat)
  {
    $kode = trim(preg_replace('/[^A-Za-z0-9_.]+/', '-', (string) ($surat->{$cfg['kode']} ?? '')), '-');
    $nama = '';
    foreach (['penerima', 'pegawai', 'namasp', 'nama_kyw', 'pengaju'] as $kolom) {
      if (!empty($surat->$kolom)) {
        $nama = (string) $surat->$kolom;
        if ($kolom === 'nama_kyw' && ctype_digit($nama)) { // berisi id pengguna
          $orang = $this->db->select('nama')->get_where('pengguna', ['pengguna_id' => $nama])->row();
          $nama  = $orang->nama ?? '';
        }
        $nama = trim(preg_replace('/[^A-Za-z0-9]+/', '_', $nama), '_');
        break;
      }
    }
    return sprintf('%03d_%s%s.pdf', $no, $kode !== '' ? $kode : $id, $nama !== '' ? '_' . substr($nama, 0, 60) : '');
  }

  /**
   * PDF tiap surat: [id surat => isi PDF].
   * Dirender sekaligus per tampilan cetak lalu dipecah, karena membaca CSS ulang di tiap surat membuatnya berkali lipat lebih lama.
   */
  private function _pdfPerSurat($cfg, $semuaSurat)
  {
    $perView = [];
    foreach ($semuaSurat as $id => $surat) {
      $perView[is_callable($cfg['view']) ? $cfg['view']($id) : $cfg['view']][$id] = $surat;
    }

    $hasil = [];
    foreach ($perView as $view => $suratView) {
      $halaman = [];
      $sumber  = $this->_renderView($cfg, $view, $suratView, $halaman)->Output('', 'S');
      foreach ($halaman as $id => list($awal, $akhir)) {
        $mpdf = $this->_mpdf(['margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0, 'margin_bottom' => 0]);
        $mpdf->SetTitle((string) ($suratView[$id]->{$cfg['kode']} ?? $cfg['nama']));
        $mpdf->setSourceFile(\setasign\Fpdi\PdfParser\StreamReader::createByString($sumber));
        for ($hal = $awal; $hal <= $akhir; $hal++) {
          $mpdf->AddPage();
          $mpdf->useTemplate($mpdf->importPage($hal), 0, 0, 210);
        }
        $hasil[$id] = $mpdf->Output('', 'S');
      }
    }
    return $hasil;
  }

  /** Render surat dengan satu tampilan cetak. $halaman diisi [halaman awal, halaman akhir] per id surat. */
  private function _renderView($cfg, $view, $suratView, array &$halaman)
  {
    $khusus = $cfg['tampilan'][$view] ?? [];
    $mpdf   = $this->_mpdf($khusus['mpdf'] ?? []);
    $m      = $khusus['margin'] ?? $cfg['margin'];
    $cssTerbaca = false;

    foreach ($suratView as $id => $surat) {
      $data = [$cfg['var'] => [$surat]] + (isset($cfg['data']) ? $cfg['data']($id, $surat) : []);
      $html = $this->load->view('pages/v_print/' . $view, $data, true);

      // Margin sama dengan cetak satuan; nomor halaman mulai dari 1 lagi di tiap surat
      $mpdf->AddPage('P', '', '1', '', '', $m[0], $m[1], $m[2], $m[3]);
      if (isset($khusus['footer'])) {
        $mpdf->SetHTMLFooter($khusus['footer']);
      }
      $awal = $mpdf->page;

      // CSS di <head> cukup dibaca sekali, surat berikutnya hanya isinya
      if ($cssTerbaca) {
        $html = preg_replace('~<head>.*?</head>~s', '', $html, 1);
      }
      $cssTerbaca = true;
      $mpdf->WriteHTML(ringankan_gambar_cetak($this->_gantiGambarHilang($html, $mpdf->noImageFile)));
      $halaman[$id] = [$awal, $mpdf->page];
    }

    return $mpdf;
  }

  /**
   * File tanda tangan/cap yang tidak ada langsung diganti ikon "gambar hilang" milik mPDF (hasilnya sama).
   * Kalau dibiarkan, mPDF mencarinya lewat HTTP lagi di setiap surat dan ratusan surat jadi sangat lambat.
   */
  private function _gantiGambarHilang($html, $ikon)
  {
    return preg_replace_callback('~<img[^>]*\ssrc="(uploads/[^"]*)"[^>]*>~i', function ($m) use ($ikon) {
      return is_file(FCPATH . rawurldecode($m[1])) ? $m[0] : '<img src="' . $ikon . '" />';
    }, $html);
  }

  private function _tempDir()
  {
    $tempDir = APPPATH . 'cache/mpdf';
    if (!is_dir($tempDir)) {
      @mkdir($tempDir, 0755, true);
    }
    return $tempDir;
  }

  private function _mpdf(array $opsi = [])
  {
    return new Mpdf($opsi + ['format' => 'A4', 'tempDir' => $this->_tempDir()]);
  }

  private function _gagal($status, $pesan)
  {
    $this->output->set_status_header($status)
      ->set_content_type('application/json', 'utf-8')
      ->set_output(json_encode(['status' => 'error', 'msg' => $pesan]));
  }

  /**
   * boleh  : akses ke daftar persetujuan (sama dengan syarat menunya)
   * semua  : query daftar persetujuan, milik : query daftar pengajuan sendiri
   * id/tgl/kode : nama kolom; var/view/data/margin : sama dengan print_page() jenis itu
   * tampilan : pengaturan khusus per file tampilan cetak
   */
  private function _jenis()
  {
    $uid     = sessPenggunaId();
    $baru    = $this->md_surat_new;
    $list    = $this->md_surat_list;
    $duaan   = $this->md_surat_part_two;
    $adalah  = function (...$ids) use ($uid) {
      return in_array((string) $uid, $ids, true);
    };
    $lihatSemua = $adalah('1', '23', '33') || isGa();
    $hrGm       = isAdmin() || $adalah('33', '69', '744');
    $sgm        = isGa() || $adalah('1', '54', '69', '744', '767');
    $sempit     = ['5', '5', '4', '1'];
    $biasa      = ['', '', '5', '5'];

    $serah = function ($nama, $view, $semua, $diterima, $milik) use ($baru, $uid, $lihatSemua, $sempit) {
      return [
        'nama'   => $nama,
        'boleh'  => true, // selain GA/admin hanya mendapat surat yang ditujukan kepadanya
        'semua'  => function () use ($baru, $uid, $lihatSemua, $semua, $diterima) {
          return $lihatSemua ? $baru->$semua() : $baru->$diterima($uid);
        },
        'milik'  => function () use ($baru, $uid, $milik) {
          return $baru->$milik($uid);
        },
        'ambil'  => [$baru, 'getStaDetailById'],
        'id'     => 'idGc', 'tgl' => 'tanggal', 'kode' => 'kode',
        'var'    => 'data_serah', 'view' => $view, 'margin' => $sempit,
        'data'   => function ($id) use ($baru) {
          return ['detail_serah' => $baru->getDetailSerahById($id)];
        },
      ];
    };
    $umum = function ($nama, $boleh, $semua, $milik, $ambil, $var, $view) use ($list, $uid, $biasa) {
      return [
        'nama'   => $nama,
        'boleh'  => $boleh,
        'semua'  => [$list, $semua],
        'milik'  => function () use ($list, $uid, $milik) {
          return $list->$milik($uid);
        },
        'ambil'  => [$list, $ambil],
        'id'     => 'id', 'tgl' => 'tgl_pengajuan', 'kode' => 'kode',
        'var'    => $var, 'view' => $view, 'margin' => $biasa,
      ];
    };
    $izinSgm = function ($nama, $semua, $view) use ($duaan, $sgm, $sempit) {
      return [
        'nama'   => $nama,
        'boleh'  => $sgm,
        'semua'  => [$duaan, $semua],
        'ambil'  => [$duaan, 'getAllById'],
        'id'     => 'idGc', 'tgl' => 'tgl_awal', 'kode' => 'kode',
        'var'    => 'data_sijk', 'view' => $view, 'margin' => $sempit,
      ];
    };

    return [
      'sta'  => $serah('Serah Terima Aset', 'print_sta', 'getAllSta', 'getSta2ByID', 'getStaByID'),
      'stfp' => $serah('Serah Terima Fisik Perlengkapan', 'print_stfp', 'getAllStfp', 'getStfp2ByID', 'getStfpByID'),
      'stp'  => $serah('Serah Terima Pekerjaan', 'print_stp', 'getAllStp', 'getStp2ByID', 'getStpByID'),
      'spi'  => [
        'nama'   => 'Surat Skorsing',
        'boleh'  => $hrGm || isGa(),
        'semua'  => [$baru, 'getAllIstirahat'],
        'ambil'  => [$baru, 'getIstirahatById'],
        'id'     => 'idGc', 'tgl' => 'tanggal', 'kode' => 'kode',
        'var'    => 'data_istirahat', 'view' => 'print_spi', 'margin' => $sempit,
      ],
      'st'         => $umum('Surat Tugas', $hrGm, 'getAllSt', 'getAllMySt', 'getSTById', 'data_st', 'print_st'),
      'keterangan' => $umum('Surat Keterangan Aktif Bekerja', isAdmin() || $adalah('69', '744'), 'getAllKeterangan', 'getAllMyKeterangan', 'getKETERANGANById', 'data_keterangan', 'print_keterangan'),
      'rekom'      => $umum('Surat Rekomendasi', isAdmin() || $adalah('33', '54'), 'getAllRekom', 'getAllMyRekom', 'getREKOMById', 'data_rekom', 'print_rekom'),
      'sp'         => [
        'view'     => function ($id) {
          return $id > 65 ? 'print_sp' : 'print_sp_1';
        },
        'tampilan' => [
          'print_sp' => [
            'mpdf'   => Md_surat_list::MPDF_SURAT_PERINGATAN,
            'margin' => ['', '', '', ''],
            'footer' => Md_surat_list::FOOTER_SURAT_PERINGATAN,
          ],
        ],
        'data'     => function ($id, $surat) use ($list) {
          static $notif = null;
          $notif = $notif ?? $list->getmasternotifikasi(13);
          return ['masternotifikasi' => $notif, 'penandatangan_id' => $list->getPenandatanganSp($surat, $notif)];
        },
      ] + $umum('Surat Peringatan', $hrGm || isGa(), 'getAllSp', 'getAllMySp', 'getSPById', 'data_sp', 'print_sp'),
      'ba' => [
        'nama'   => 'Berita Acara',
        'boleh'  => true, // selain GA/admin hanya mendapat surat yang melibatkan dirinya
        'semua'  => function () use ($duaan, $uid, $lihatSemua) {
          if ($lihatSemua) {
            return $duaan->getAllBA();
          }
          return (string) $uid === '54' ? $duaan->getBADirbySet() : $duaan->getBAbySet((int) $uid);
        },
        'milik'  => function () use ($duaan, $uid) {
          return $duaan->getBAbyID($uid);
        },
        'ambil'  => [$duaan, 'getBeritaAcaraById'],
        'id'     => 'idGc', 'tgl' => 'tanggal', 'kode' => 'kode_ba',
        'var'    => 'data_ba', 'view' => 'print_ba', 'margin' => $sempit,
      ],
      'paklaring' => [
        'nama'   => 'Surat Keterangan Pengalaman Kerja',
        'boleh'  => $hrGm || isGa(),
        'semua'  => [$duaan, 'getAllPaklaring'],
        'ambil'  => [$duaan, 'getPaklaringById'],
        'id'     => 'idGc', 'tgl' => 'tgl_Pengajuan', 'kode' => 'kode',
        'var'    => 'data_pk', 'margin' => $sempit,
        'view'   => function ($id) {
          return $id == 5 ? 'print_paklaring_sgm' : 'print_paklaring';
        },
      ],
      'sijk_sgm' => $izinSgm('Izin Jam Kerja SGM', 'getAllSIJKSGM', 'print_sijk_sgm'),
      'simp_sgm' => $izinSgm('Izin Meninggalkan Pekerjaan SGM', 'getAllSimpSGM', 'print_simp_sgm'),
      'cuti_sgm' => $izinSgm('Cuti Tahunan SGM', 'getAllCutiSGM', 'print_cuti_sgm'),
    ];
  }
}
