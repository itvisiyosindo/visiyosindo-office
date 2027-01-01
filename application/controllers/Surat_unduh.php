<?php
error_reporting(E_ALL & ~E_NOTICE);
ini_set('display_errors', 0);

use Mpdf\Mpdf;

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Tombol "Download Semua" di daftar surat: satu ZIP berisi satu PDF per surat.
 *
 * ZIP-nya disusun di browser. Server hanya memberi daftar surat (daftar) lalu mencetaknya satu per satu (cetak),
 * supaya ratusan surat pun tidak pernah kena batas waktu server.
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

  /** JSON: nama ZIP dan surat yang cocok dengan pilihan tahun/bulan */
  public function daftar($jenis = '', $cakupan = 'semua')
  {
    $cfg = $this->_izin($jenis, $cakupan);
    if (!$cfg) {
      return;
    }
    $periode = $this->_periode();
    $surat   = $this->_suratTerpilih($cfg, $cakupan, $periode);
    if (!$surat) {
      $this->_gagal(404, 'Belum ada surat yang bisa diunduh' . ($periode['label'] !== '' ? ' untuk ' . $periode['label'] : '') . '.');
      return;
    }

    $no   = 0;
    $isi  = [];
    foreach ($surat as $id => $s) {
      $isi[] = ['id' => $id, 'nama' => $this->_namaPdf(++$no, $cfg, $id, $s)];
    }
    $this->output->set_content_type('application/json', 'utf-8')->set_output(json_encode([
      'zip'      => str_replace(' ', '_', $cfg['nama']) . '_' . ($cakupan === 'milik' ? 'Saya' : 'Semua')
        . ($periode['label'] !== '' ? '_' . str_replace([' - ', ' '], ['-', '_'], $periode['label']) : '') . '_' . date('Y-m-d') . '.zip',
      'surat'    => $isi,
      'lampiran' => property_exists(reset($surat), 'lampiran'),
    ]));
  }

  /** PDF satu surat, hanya kalau surat itu memang ada di daftar yang boleh dilihat */
  public function cetak($jenis = '', $cakupan = 'semua', $id = 0)
  {
    $cfg = $this->_izin($jenis, $cakupan);
    if (!$cfg) {
      return;
    }
    $ada = in_array((string) (int) $id, array_map('strval', array_column($cfg[$cakupan]()['data'], $cfg['id'])), true);
    $surat = $ada ? ($cfg['ambil']((int) $id)[0] ?? null) : null;
    if (!$surat) {
      $this->_gagal(404, 'Surat tidak ditemukan.');
      return;
    }
    $this->_kirimPdf($jenis . '/' . (int) $id, function () use ($cfg, $id, $surat) {
      return $this->_renderSurat($cfg, (int) $id, $surat);
    });
  }

  /** Lampiran surat berupa tautan (bukan file di server), jadi disertakan sebagai PDF daftar tautan */
  public function lampiran($jenis = '', $cakupan = 'semua')
  {
    $cfg = $this->_izin($jenis, $cakupan);
    if (!$cfg) {
      return;
    }
    $surat = $this->_suratTerpilih($cfg, $cakupan, $this->_periode());
    $this->_kirimPdf($jenis . '/lampiran', function () use ($cfg, $surat) {
      $mpdf = $this->_mpdf();
      $mpdf->SetTitle('Daftar Lampiran ' . $cfg['nama']);
      $mpdf->AddPage('P', '', '', '', '', '5', '5', '10', '10');
      $mpdf->WriteHTML($this->load->view('pages/v_print/print_daftar_lampiran', [
        'judul'     => $cfg['nama'],
        'daftar'    => $surat,
        'kolomKode' => $cfg['kode'],
        'kolomTgl'  => $cfg['tgl'],
      ], true));
      return $mpdf->Output('', 'S');
    });
  }

  /** Pengaturan jenis surat kalau pengguna boleh membukanya, selain itu NULL dan jawaban gagal sudah dikirim */
  private function _izin($jenis, $cakupan)
  {
    grantAccessFor('all');

    $cfg = $this->_jenis()[$jenis] ?? null;
    if (!$cfg || !in_array($cakupan, ['semua', 'milik'], true) || ($cakupan === 'milik' && empty($cfg['milik']))) {
      $this->_gagal(404, 'Jenis surat tidak dikenal.');
      return null;
    }
    if ($cakupan === 'semua' && !$cfg['boleh']) {
      $this->_gagal(403, 'Anda tidak memiliki akses ke daftar surat ini.');
      return null;
    }

    // Lepas kunci sesi supaya beberapa surat bisa dicetak bersamaan dan halaman lain tetap bisa dibuka
    session_write_close();
    return $cfg;
  }

  /** Rentang bulan hanya berlaku di dalam satu tahun; tanpa tahun, semua surat ikut */
  private function _periode()
  {
    $tahun  = (int) $this->input->get('tahun');
    $dari   = min(12, max(1, (int) ($this->input->get('dari') ?: 1)));
    $sampai = min(12, max(1, (int) ($this->input->get('sampai') ?: 12)));
    if ($dari > $sampai) {
      list($dari, $sampai) = [$sampai, $dari];
    }
    $label = '';
    if ($tahun > 0) {
      $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
      $label = ($dari === 1 && $sampai === 12 ? '' : $bulan[$dari] . ($dari === $sampai ? '' : ' - ' . $bulan[$sampai]) . ' ') . $tahun;
    }
    return ['tahun' => $tahun, 'dari' => $dari, 'sampai' => $sampai, 'label' => $label];
  }

  /** Surat di daftar yang cocok dengan periode, urut tanggal: [id => data surat] */
  private function _suratTerpilih($cfg, $cakupan, $periode)
  {
    $idKolom  = $cfg['id'];
    $tglKolom = $cfg['tgl'];
    $cocok    = function ($tanggal) use ($periode) {
      if ($periode['tahun'] <= 0) {
        return true;
      }
      $waktu = strtotime((string) $tanggal);
      $bln   = (int) date('n', $waktu);
      return (int) date('Y', $waktu) === $periode['tahun'] && $bln >= $periode['dari'] && $bln <= $periode['sampai'];
    };

    $terpilih = [];
    // Pakai query daftar yang sama dengan halamannya, jadi suratnya pasti sama dengan yang terlihat di sana
    foreach ($cfg[$cakupan]()['data'] as $row) {
      // Kalau tanggalnya sudah ada di daftar, lewati periode lain sebelum mengambil detailnya
      if (isset($row->$tglKolom) && !$cocok($row->$tglKolom)) {
        continue;
      }
      $surat = $cfg['ambil']($row->$idKolom)[0] ?? null;
      if ($surat && $cocok($surat->$tglKolom)) {
        $terpilih[(int) $row->$idKolom] = $surat;
      }
    }
    uksort($terpilih, function ($a, $b) use ($terpilih, $tglKolom) {
      return [strtotime((string) $terpilih[$a]->$tglKolom), $a] <=> [strtotime((string) $terpilih[$b]->$tglKolom), $b];
    });
    return $terpilih;
  }

  private function _kirimPdf($label, callable $buat)
  {
    @ini_set('memory_limit', '512M');
    @set_time_limit(120);

    $obAwal = ob_get_level();
    try {
      $pdf = $buat();
    } catch (\Throwable $e) {
      // Buang sisa tampilan surat yang gagal di tengah jalan
      while (ob_get_level() > $obAwal) {
        @ob_end_clean();
      }
      log_message('error', 'surat_unduh/' . $label . ': ' . $e->getMessage());
      $this->_gagal(500, 'PDF gagal dibuat.');
      return;
    }

    while (ob_get_level() > 0) {
      @ob_end_clean();
    }
    header('Content-Type: application/pdf');
    header('Content-Length: ' . strlen($pdf));
    header('Cache-Control: private, no-store');
    echo $pdf;
    exit;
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

  /** Render satu surat, sama dengan cetak satuannya */
  private function _renderSurat($cfg, $id, $surat)
  {
    $view   = is_callable($cfg['view']) ? $cfg['view']($id) : $cfg['view'];
    $khusus = $cfg['tampilan'][$view] ?? [];
    $margin = $khusus['margin'] ?? $cfg['margin'];
    $data   = [$cfg['var'] => [$surat]] + (isset($cfg['data']) ? $cfg['data']($id, $surat) : []);
    $html   = $this->load->view('pages/v_print/' . $view, $data, true);

    $mpdf = $this->_mpdf($khusus['mpdf'] ?? []);
    $mpdf->SetTitle((string) ($surat->{$cfg['kode']} ?? $cfg['nama']));
    if (isset($khusus['footer'])) {
      $mpdf->SetHTMLFooter($khusus['footer']);
    }
    $mpdf->AddPage('P', '', '', '', '', ...$margin);
    $html = $this->_cssLokal($this->_gantiGambarHilang($html, $mpdf->noImageFile));
    $mpdf->WriteHTML(ringankan_gambar_cetak($html));
    return $mpdf->Output('', 'S');
  }

  /**
   * File tanda tangan/cap yang tidak ada langsung diganti ikon "gambar hilang" milik mPDF (hasilnya sama).
   * Kalau dibiarkan, mPDF mencarinya lagi lewat HTTP dan suratnya jadi sangat lambat dicetak.
   */
  private function _gantiGambarHilang($html, $ikon)
  {
    return preg_replace_callback('~<img[^>]*\ssrc="(uploads/[^"]*)"[^>]*>~i', function ($m) use ($ikon) {
      return is_file(FCPATH . rawurldecode($m[1])) ? $m[0] : '<img src="' . $ikon . '" />';
    }, $html);
  }

  /**
   * CSS di tampilan cetak dibaca langsung dari disk. Tanpa ini, mPDF mengunduh sekitar 30 file CSS
   * dari server sendiri lewat HTTP untuk setiap surat, dan itu yang paling lama.
   */
  private function _cssLokal($html)
  {
    return preg_replace_callback('~<link\b[^>]*\bhref="([^"]*)"[^>]*>~i', function ($m) {
      if (stripos($m[0], 'stylesheet') === false) {
        return $m[0];
      }
      if (strpos($m[1], '//fonts.googleapis.com/') !== false) {
        return ''; // hanya berisi @font-face, yang tidak dipakai mPDF
      }
      if (strpos($m[1], base_url()) !== 0) {
        return $m[0];
      }
      $berkas = FCPATH . ltrim(strtok(substr($m[1], strlen(base_url())), '?'), '/');
      return is_file($berkas) ? str_replace($m[1], $berkas, $m[0]) : '';
    }, $html);
  }

  private function _mpdf(array $opsi = [])
  {
    $tempDir = APPPATH . 'cache/mpdf';
    if (!is_dir($tempDir)) {
      @mkdir($tempDir, 0755, true);
    }
    return new Mpdf($opsi + ['format' => 'A4', 'tempDir' => $tempDir]);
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

    $izin = function ($nama, $semua, $milik, $tgl, $kode, $batasLama, $view) use ($duaan, $uid, $sempit) {
      return [
        'nama'   => $nama,
        'boleh'  => true, // menu daftarnya terbuka untuk semua karyawan
        'semua'  => [$duaan, $semua],
        'milik'  => function () use ($duaan, $uid, $milik) {
          return $duaan->$milik($uid);
        },
        'ambil'  => [$duaan, 'getSijkById'],
        'id'     => 'idGc', 'tgl' => $tgl, 'kode' => $kode,
        'var'    => 'data_sijk', 'margin' => $sempit,
        'view'   => function ($id) use ($batasLama, $view) {
          return $id > $batasLama ? $view : $view . '_1';
        },
      ];
    };

    return [
      'sijk' => $izin('Izin Pada Jam Kerja', 'getAllSIJK', 'getAllSIJKbyID', 'tanggal', 'kode_ijk', 62, 'print_sijk'),
      'simp' => $izin('Izin Meninggalkan Pekerjaan', 'getAllSIMP', 'getAllSIMPbyID', 'tgl_awal', 'kode_ijk', 61, 'print_simp'),
      'cuti' => [
        'ambil'    => [$duaan, 'getCutiById'],
        'data'     => function ($id, $surat) use ($duaan) {
          return [
            'backup_cuti' => $duaan->getBackupCuti([$id])[$id] ?? [],
            'atasan_cuti' => !empty($surat->id_atasan) ? ($this->md_pengguna->getById($surat->id_atasan)[0] ?? null) : null,
          ];
        },
        'tampilan' => [
          'print_cuti' => [
            'margin' => ['5', '5', '4', '15', '0', '3'],
            'footer' => '<img src="' . FCPATH . 'assets/img/kop_surat_bawah.jpg" style="width:100%;" />',
          ],
        ],
      ] + $izin('Cuti Tahunan', 'getAllCUTI', 'getAllCUTIbyID', 'tgl_awal', 'kode_cuti', 1, 'print_cuti'),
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
