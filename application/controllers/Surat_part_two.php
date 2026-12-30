<?php
//abaikan error
error_reporting(E_ALL & ~E_NOTICE);
ini_set('display_errors', 0);
//
use FontLib\Table\Type\post;
use Mpdf\Mpdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

defined('BASEPATH') or exit('No direct script access allowed');

class Surat_part_two extends CI_Controller
{

  function id_navbar()
  {
    $id_navbar = "helpdesk";
    return $id_navbar;
  }

  public function index()
  {
    grantAccessFor('all');

    $page_data['switch']        = $this->id_navbar();
    $page_data['page_name']     = 'surat/v_surat_list';
    $page_data['page_title']    = 'Data Surat';
    $page_data['page_desc']     = 'Management Surat - Menyurat';
    $this->load->view('index', $page_data);
  }


  function __construct()
  {
    parent::__construct();
    date_default_timezone_set('Asia/Jakarta');
    $this->load->model('md_absensi');
    $this->load->model('md_pengguna');
    $this->load->model('md_salary_tidak_tetap');
    $this->load->model('md_absensi_config');
    $this->load->model('md_surat_list');
    $this->load->model('md_surat_part_two');
    $this->load->model('md_surat_list');
    $this->load->model('md_prov_kota');
    $this->load->helper('email_helper');
    $this->load->helper('terbilang_helper');
    $this->load->helper('tanggal_helper');
    $this->load->helper('whatsapp_helper');
    $this->load->helper('encrypt_helper');
  }

  public function show($param = "", $param2 = "", $param3 = "")
  {
    grantAccessFor('all');
    if ($param == 'detail') {
      if ($param2 == 'izin_jam_kerja') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['data_sijk']      = $this->md_surat_part_two->getSijkById($param3);
        $sijk                        = $this->md_surat_part_two->getSijkById($param3);
        if ($sijk[0]->id_Sijk > 62) {
          $page_data['page_name']     = 'surat/v_detail_izin_jam_kerja';
        } else {
          $page_data['page_name']     = 'surat/v_detail_izin_jam_kerja_1';
        }
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Detail Surat Izin pada Jam Kerja';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'izin_meninggalkan') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['data_sijk']      = $this->md_surat_part_two->getSijkById($param3);
        $simp                        = $this->md_surat_part_two->getSijkById($param3);
        if ($simp[0]->id_Sijk > 61) {
          $page_data['page_name']     = 'surat/v_detail_izin_meninggalkan';
        } else {
          $page_data['page_name']     = 'surat/v_detail_izin_meninggalkan_1';
        }
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Detail Surat Izin Meninggalkan Pekerjaan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'cuti') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['data_sijk']      = $this->md_surat_part_two->getCutiById($param3);
        $cuti                       = $page_data['data_sijk'];
        $page_data['backup_cuti']   = $this->md_surat_part_two->getBackupCuti([$param3])[(int)$param3] ?? [];
        if (empty($cuti)) {
          show_404();
          return;
        }
        if ($cuti[0]->id_Sijk > 1) {
          $page_data['page_name']     = 'surat/v_detail_izin_cuti';
        } else {
          $page_data['page_name']     = 'surat/v_detail_izin_cuti_1';
        }
        $page_data['page_title']    = 'Surat Cuti';
        $page_data['page_desc']     = 'Detail Surat Cuti Tahunan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'ba' || $param2 == 'berita_acara') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['data_ba']       = $this->md_surat_part_two->getBeritaAcaraById($param3);
        if ((int)$param3 === 728) {
          $this->_autoNotifyBobBa728($page_data['data_ba'], false);
        }
        $page_data['page_name']     = 'surat/v_detail_berita_acara';
        $page_data['page_title']    = 'Berita Acara';
        $page_data['page_desc']     = 'Detail Berita Acara';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'paklaring') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['data_pk']      = $this->md_surat_part_two->getPaklaringById($param3);
        $page_data['page_name']     = 'surat/v_detail_paklaring';
        $page_data['page_title']    = 'Paklaring';
        $page_data['page_desc']     = 'Detail Pengalaman Kerja';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'meetingroom') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['data_meeting']  = $this->md_surat_part_two->getMeetingById($param3);
        $page_data['page_name']     = 'surat/v_detail_meetingroom';
        $page_data['page_title']    = 'Meeting Room';
        $page_data['page_desc']     = 'Detail Pengajuan Ruang Meeting';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'izin_jam_kerja_sgm') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['data_sijk']      = $this->md_surat_part_two->getAllById($param3);
        $page_data['page_name']     = 'surat/v_detail_izin_jam_kerja_sgm';
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Detail Surat Izin pada Jam Kerja';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'izin_meninggalkan_sgm') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['data_sijk']      = $this->md_surat_part_two->getAllById($param3);
        $page_data['page_name']     = 'surat/v_detail_izin_meninggalkan_sgm';
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Detail Surat Izin Meninggalkan Pekerjaan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'cuti_sgm') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['data_sijk']      = $this->md_surat_part_two->getAllById($param3);
        $page_data['page_name']     = 'surat/v_detail_izin_cuti_sgm';
        $page_data['page_title']    = 'Surat Cuti';
        $page_data['page_desc']     = 'Detail Surat Cuti Tahunan';
        $this->load->view('index', $page_data);
      }
    } else if ($param == 'permintaan') {
      if ($param2 == 'izin_jam_kerja') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_pengajuan_izin_jam_kerja';
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Daftar Pengajuan Surat Izin pada Jam Kerja yang anda Ajukan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'izin_meninggalkan') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_pengajuan_izin_meninggalkan';
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Daftar Pengajuan Surat Izin Meninggalkan Pekerjaan yang anda Ajukan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'cuti') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_pengajuan_izin_cuti';
        $page_data['page_title']    = 'Surat Cuti';
        $page_data['page_desc']     = 'Daftar Pengajuan Surat Cuti Tahunan yang anda Ajukan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'ba' || $param2 == 'berita_acara') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_pengajuan_berita_acara';
        $page_data['page_title']    = 'Berita Acara';
        $page_data['page_desc']     = 'Daftar Pengajuan Berita Acara yang anda Ajukan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'meetingroom') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_pengajuan_meetingroom';
        $page_data['page_title']    = 'Meeting Room';
        $page_data['page_desc']     = 'Daftar Pengajuan Ruang Meeting yang anda Ajukan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'izin_jam_kerja_sgm') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_pengajuan_izin_jam_kerja_sgm';
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Daftar Pengajuan Surat Izin pada Jam Kerja yang anda Ajukan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'izin_meninggalkan_sgm') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_pengajuan_izin_meninggalkan_sgm';
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Daftar Pengajuan Surat Izin Meninggalkan Pekerjaan yang anda Ajukan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'cuti_sgm') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_pengajuan_izin_cuti_sgm';
        $page_data['page_title']    = 'Surat Cuti';
        $page_data['page_desc']     = 'Daftar Pengajuan Surat Cuti Tahunan yang anda Ajukan';
        $this->load->view('index', $page_data);
      }
    } else if ($param == 'list') {
      if ($param2 == 'sijk') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_surat_list_izin_jam_kerja';
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Daftar Pengajuan Surat Izin pada Jam Kerja yang Diajukan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'simp') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_surat_list_izin_meninggalkan';
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Daftar Pengajuan Surat Izin Meninggalkan Pekerjaan yang Diajukan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'cuti') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_surat_list_izin_cuti';
        $page_data['page_title']    = 'Surat Cuti';
        $page_data['page_desc']     = 'Daftar Pengajuan Surat Cuti Tahunan yang Diajukan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'berita_acara' || $param2 == 'ba') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_surat_list_berita_acara';
        $page_data['page_title']    = 'Berita Acara';
        $page_data['page_desc']     = 'Daftar Pengajuan Berita Acara yang Diajukan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'paklaring') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_paklaring';
        $page_data['page_title']    = 'Paklaring';
        $page_data['page_desc']     = 'Daftar Pengajuan Surat Pengalaman Kerja yang Diajukan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'meetingroom') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_surat_list_meetingroom';
        $page_data['page_title']    = 'Meeting Room';
        $page_data['page_desc']     = 'Daftar Pengajuan Ruang Meeting yang Diajukan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'sijk_sgm') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_surat_list_izin_jam_kerja_sgm';
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Daftar Pengajuan Surat Izin pada Jam Kerja yang Diajukan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'simp_sgm') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_surat_list_izin_meninggalkan_sgm';
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Daftar Pengajuan Surat Izin Meninggalkan Pekerjaan yang Diajukan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'cuti_sgm') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'surat/v_surat_list_izin_cuti_sgm';
        $page_data['page_title']    = 'Surat Cuti';
        $page_data['page_desc']     = 'Daftar Pengajuan Surat Cuti Tahunan yang Diajukan';
        $this->load->view('index', $page_data);
      }
    } else if ($param == 'pengajuan' || $param == 'aju' || $param == 'add') {
      if ($param2 == 'izin_jam_kerja') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
        $page_data['list_kota']     = $this->md_prov_kota->getAllKota();
        $page_data['list_karyawan'] = $this->md_surat_part_two->getBywhereActive();
        $page_data['page_name']     = 'surat/v_aju_izin_jam_kerja';
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Form Izin pada Jam Kerja';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'izin_meninggalkan') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
        $page_data['list_kota']     = $this->md_prov_kota->getAllKota();
        $page_data['list_karyawan'] = $this->md_surat_part_two->getBywhereActive();
        $page_data['page_name']     = 'surat/v_aju_izin_meninggalkan';
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Form Izin Meninggalkan Pekerjaan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'cuti') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
        $page_data['list_kota']     = $this->md_prov_kota->getAllKota();
        $page_data['list_karyawan'] = $this->md_surat_part_two->getBywhereActive();
        $page_data['page_name']     = 'surat/v_aju_izin_cuti';
        $page_data['page_title']    = 'Surat Cuti';
        $page_data['page_desc']     = 'Form Cuti Tahunan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'ba' || $param2 == 'berita_acara') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
        $page_data['list_nama']     = $this->md_surat_part_two->getBywhereActive();
        $page_data['page_name']     = 'surat/v_aju_berita_acara';
        $page_data['page_title']    = 'Berita Acara';
        $page_data['page_desc']     = 'Form Berita Acara';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'paklaring') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
        $page_data['list_nama']     = $this->md_surat_part_two->getBywhereActive();
        $page_data['list_kota']     = $this->md_prov_kota->getAllKota();
        $page_data['page_name']     = 'surat/v_aju_paklaring';
        $page_data['page_title']    = 'Paklaring';
        $page_data['page_desc']     = 'Form Pengalaman Kerja';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'meetingroom') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
        $page_data['list_kota']     = $this->md_prov_kota->getAllKota();
        $page_data['page_name']     = 'surat/v_permintaan_meetingroom';
        $page_data['page_title']    = 'Meeting Room';
        $page_data['page_desc']     = 'Form Pengajuan Penggunaan Ruang Meeting';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'izin_jam_kerja_sgm') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
        $page_data['list_kota']     = $this->md_prov_kota->getAllKota();
        $page_data['page_name']     = 'surat/v_aju_izin_jam_kerja_sgm';
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Form Izin pada Jam Kerja';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'izin_meninggalkan_sgm') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
        $page_data['list_kota']     = $this->md_prov_kota->getAllKota();
        $page_data['page_name']     = 'surat/v_aju_izin_meninggalkan_sgm';
        $page_data['page_title']    = 'Surat Izin';
        $page_data['page_desc']     = 'Form Izin Meninggalkan Pekerjaan';
        $this->load->view('index', $page_data);
      } else if ($param2 == 'cuti_sgm') {
        $page_data['switch']        = $this->id_navbar();
        $page_data['pengguna']      = $this->md_pengguna->getById(sessPenggunaId());
        $page_data['list_kota']     = $this->md_prov_kota->getAllKota();
        $page_data['page_name']     = 'surat/v_aju_izin_cuti_sgm';
        $page_data['page_title']    = 'Surat Cuti';
        $page_data['page_desc']     = 'Form Cuti Tahunan';
        $this->load->view('index', $page_data);
      }
    }
  }


  //ADD
  public function addIzin($param = "")
  {
    grantAccessFor('all');

    if ($param == "addIzinJamKerja") {
      //menambah pengajuan Surat Izin pada Jam Kerja
      $this->md_surat_part_two->reset_increment("surat_izin_jam_kerja");
      //$idFpp = $this->md_surat_part_two->getIzinJamKodeId();
      $idFpp = $this->md_surat_part_two->getSijkKodeId();
      $ambilId = $idFpp->id;
      $ambilId = ($ambilId + 1);
      $panjangId = strlen($ambilId);

      if ($panjangId == 1) {
        $kodeFpp = "00" . $ambilId;
      } else if ($panjangId == 2) {
        $kodeFpp = "0" . $ambilId;
      } else {
        $kodeFpp = $ambilId;
      }

      $bulan = ambil_bulan();
      $tahun = ambil_tahun();

      $kodeFpp = $kodeFpp . "/IZIN/HRGA/VYM/" . $bulan . "/" . $tahun;
      $data['kode_ijk']      = $kodeFpp;

      $data['id_pengaju']     = sessPenggunaId();
      $data['alasan']          = $this->input->post('alasan', TRUE);
      $data['tanggal']        = date_db_format($this->input->post('tanggal', TRUE));
      $data['jam_mulai']      = $this->input->post('jam_mulai', TRUE);
      $data['jam_akhir']      = $this->input->post('jam_akhir', TRUE);
      $data['kota_pengajuan']  = $this->input->post('kota_aju', TRUE);
      $data['lampiran']        = $this->input->post('lampiran', TRUE);
      $data['tgl_pengajuan']  = date_db_format($this->input->post('pengajuan', TRUE));
      $data['status']         = 0;
      $data['jenis']          = 1;
      $insertId = $this->md_surat_part_two->addIzinJam($data);



      // Notifikasi WA ke GA (id=58) saat SIJK diajukan
      $approverSijk = $this->md_pengguna->getById(GA_USER_ID);
      $noPengajuSijk = $this->md_pengguna->getById(sessPenggunaId());
      $this->md_notifikasi->pushInboxNotif(
        GA_USER_ID,
        'Pengajuan Izin Jam Kerja (' . $kodeFpp . ') dari ' . (!empty($noPengajuSijk[0]->nama) ? $noPengajuSijk[0]->nama : 'Karyawan'),
        'surat_part_two/show/detail/izin_jam_kerja/' . $insertId,
        sessPenggunaId(),
        (int)$insertId,
        0
      );
      if (!empty($approverSijk[0]->no_hp)) {
        waIzinJamKerjaPengajuan([
          'idPenerima'   => GA_USER_ID,
          'noPenerima'   => $approverSijk[0]->no_hp,
          'namaApprover' => $approverSijk[0]->nama,
          'namaPengaju'  => $noPengajuSijk[0]->nama,
          'kodeSurat'    => $kodeFpp,
          'tglIzin'      => $data['tanggal'],
          'jamMulai'     => $data['jam_mulai'],
          'jamSelesai'   => $data['jam_akhir'],
          'keperluan'    => $data['alasan'],
          'linkApproval' => 'https://office.visiyosindo.id/surat_part_two/show/detail/izin_jam_kerja/' . $insertId
        ]);
      }


      /** LOG */
      $this->_notifyBackupAndAtasan(
        'surat_izin_jam_kerja',
        $insertId,
        $this->input->post('id_backup', TRUE),
        $this->input->post('id_atasan', TRUE),
        'Izin Pada Jam Kerja',
        $kodeFpp,
        'surat_part_two/show/detail/izin_jam_kerja/' . $insertId,
        !empty($noPengajuSijk[0]->nama) ? $noPengajuSijk[0]->nama : 'Karyawan'
      );
      addLog('Pengajuan Surat Izin Pada Jam Kerja', 'Permintaan Surat Izin Pada Jam Kerja');
      ajaxReturnDie('success', 'Surat Izin Pada Jam Kerja Berhasil Diajukan');
    } else if ($param == "addIzinMeninggalkan") {
      //menambah pengajuan Surat Izin Meninggalkan Pekerjaan
      $this->md_surat_part_two->reset_increment("surat_izin_jam_kerja");
      $idFpp = $this->md_surat_part_two->getSimpKodeId();
      $ambilId = $idFpp->id;
      $ambilId = ($ambilId + 1);
      $panjangId = strlen($ambilId);

      if ($panjangId == 1) {
        $kodeFpp = "00" . $ambilId;
      } else if ($panjangId == 2) {
        $kodeFpp = "0" . $ambilId;
      } else {
        $kodeFpp = $ambilId;
      }

      $bulan = ambil_bulan();
      $tahun = ambil_tahun();

      $kodeFpp = $kodeFpp . "/IZIN/HRGA/VYM/" . $bulan . "/" . $tahun;
      $data['kode_ijk']      = $kodeFpp;

      $data['id_pengaju']     = sessPenggunaId();
      $data['alasan']          = $this->input->post('alasan', TRUE);
      $data['jenis_izin']     = $this->input->post('jenis_izin', TRUE);
      $data['total']          = $this->input->post('total', TRUE);
      $data['tgl_awal']       = date_db_format($this->input->post('tgl_awal', TRUE));
      $data['tgl_akhir']      = date_db_format($this->input->post('tgl_akhir', TRUE));
      $data['kota_pengajuan']  = $this->input->post('kota_aju', TRUE);
      $data['lampiran']        = $this->input->post('lampiran', TRUE);
      $data['tgl_pengajuan']  = date_db_format($this->input->post('pengajuan', TRUE));
      $data['status']         = 0;
      $data['jenis']          = 2;
      $insertId = $this->md_surat_part_two->addIzinJam($data);



      // Notifikasi WA ke GA (id=58) saat SIMP diajukan
      $approverSimp = $this->md_pengguna->getById(GA_USER_ID);
      $noPengajuSimp = $this->md_pengguna->getById(sessPenggunaId());
      $this->md_notifikasi->pushInboxNotif(
        GA_USER_ID,
        'Pengajuan Izin Meninggalkan Pekerjaan (' . $kodeFpp . ') dari ' . (!empty($noPengajuSimp[0]->nama) ? $noPengajuSimp[0]->nama : 'Karyawan'),
        'surat_part_two/show/detail/izin_meninggalkan/' . $insertId,
        sessPenggunaId(),
        (int)$insertId,
        0
      );
      if (!empty($approverSimp[0]->no_hp)) {
        waIzinMeninggalkanPengajuan([
          'idPenerima'   => GA_USER_ID,
          'noPenerima'   => $approverSimp[0]->no_hp,
          'namaApprover' => $approverSimp[0]->nama,
          'namaPengaju'  => $noPengajuSimp[0]->nama,
          'kodeSurat'    => $kodeFpp,
          'tglMulai'     => $data['tgl_awal'],
          'tglAkhir'     => $data['tgl_akhir'],
          'totalHari'    => $data['total'],
          'alasan'       => $data['alasan'],
          'linkApproval' => 'https://office.visiyosindo.id/surat_part_two/show/detail/izin_meninggalkan/' . $insertId
        ]);
      }


      /** LOG */
      $this->_notifyBackupAndAtasan(
        'surat_izin_jam_kerja',
        $insertId,
        $this->input->post('id_backup', TRUE),
        $this->input->post('id_atasan', TRUE),
        'Izin Meninggalkan Pekerjaan',
        $kodeFpp,
        'surat_part_two/show/detail/izin_meninggalkan/' . $insertId,
        !empty($noPengajuSimp[0]->nama) ? $noPengajuSimp[0]->nama : 'Karyawan'
      );
      addLog('Pengajuan Surat Izin Meninggalkan Pekerjaan', 'Permintaan Surat Izin Meninggalkan Pekerjaan');
      ajaxReturnDie('success', 'Surat Izin Meninggalkan Pekerjaan Berhasil Diajukan');
    } else if ($param == "addCuti") {
      // Validasi kuota cuti (maks 2 orang/hari dari divisi berbeda)
      $tgl_awal_db  = date_db_format($this->input->post('tgl_awal', TRUE));
      $tgl_akhir_db = date_db_format($this->input->post('tgl_akhir', TRUE));
      $pengajuInfo  = $this->md_pengguna->getById(sessPenggunaId());
      $id_divisi    = !empty($pengajuInfo[0]->id_divisi) ? $pengajuInfo[0]->id_divisi : null;

      $cekKuota = $this->md_surat_part_two->checkCutiQuotaAndDivision($tgl_awal_db, $tgl_akhir_db, $id_divisi);
      if (!$cekKuota['valid']) {
        ajaxReturnDie('error', $cekKuota['message']);
      }

      $totalHari = trim((string)$this->input->post('total', TRUE));
      $cekHari   = Md_surat_part_two::cekTotalHariCuti($totalHari, $this->md_surat_part_two->hitungHariKerja($tgl_awal_db, $tgl_akhir_db));
      if (!$cekHari['valid']) {
        ajaxReturnDie('error', $cekHari['message']);
      }

      $this->load->model('md_dashboard');
      // Cuti yang melewati pergantian tahun dicek ke jatah masing-masing tahun
      for ($tahunCuti = (int)substr($tgl_awal_db, 0, 4); $tahunCuti <= (int)substr($tgl_akhir_db, 0, 4); $tahunCuti++) {
        $awalTahunIni  = max($tgl_awal_db, $tahunCuti . '-01-01');
        $hariTahunIni  = $this->md_surat_part_two->hitungHariKerja($awalTahunIni, min($tgl_akhir_db, $tahunCuti . '-12-31'));
        if ($hariTahunIni < 1) {
          continue;
        }
        $rincianCuti = $this->md_dashboard->getSisaCutiUntukPengajuan(sessPenggunaId(), $awalTahunIni);
        $pesanSisa   = Md_dashboard::pesanSisaCutiKurang($rincianCuti, $hariTahunIni, $tahunCuti);
        if ($pesanSisa !== '') {
          ajaxReturnDie('error', $pesanSisa);
        }
      }

      $idBackup    = Md_surat_part_two::daftarIdBackup($this->input->post('id_backup', TRUE));
      $tabelBackup = $this->md_surat_part_two->ensureCutiBackupColumns();
      if (count($idBackup) > 1 && !$tabelBackup) {
        ajaxReturnDie('error', 'Penyimpanan untuk lebih dari satu backup belum siap di database. Pilih satu backup dulu atau hubungi IT.');
      }
      $idFpp = $this->md_surat_part_two->getCutiKodeId();
      $ambilId = $idFpp->id;
      $ambilId = ($ambilId + 1);
      $panjangId = strlen($ambilId);

      if ($panjangId == 1) {
        $kodeFpp = "00" . $ambilId;
      } else if ($panjangId == 2) {
        $kodeFpp = "0" . $ambilId;
      } else {
        $kodeFpp = $ambilId;
      }

      $bulan = ambil_bulan();
      $tahun = ambil_tahun();

      $kodeFpp = $kodeFpp . "/CUTI/HRGA/VYM/" . $bulan . "/" . $tahun;
      $data['kode_cuti']      = $kodeFpp;

      $data['id_pengaju']     = sessPenggunaId();
      $data['alasan']          = $this->input->post('alasan', TRUE);
      $data['jenis_izin']     = "cuti";
      $data['total']          = $this->input->post('total', TRUE);
      $data['tgl_awal']       = date_db_format($this->input->post('tgl_awal', TRUE));
      $data['tgl_akhir']      = date_db_format($this->input->post('tgl_akhir', TRUE));
      $data['kota_pengajuan']  = $this->input->post('kota_aju', TRUE);
      $data['lampiran']        = $this->input->post('lampiran', TRUE);
      $data['tgl_pengajuan']  = date_db_format($this->input->post('pengajuan', TRUE));
      $data['status']         = 0;
      $data['jenis']          = 3;
      $insertId = $this->md_surat_part_two->addCuti($data);
      if ($tabelBackup && !empty($insertId)) {
        $this->md_surat_part_two->simpanBackupCuti($insertId, $idBackup);
      }



      // Notifikasi WA ke GA (id=58) saat Cuti diajukan
      $approverCuti = $this->md_pengguna->getById(GA_USER_ID);
      $noPengajuCuti = $this->md_pengguna->getById(sessPenggunaId());
      $this->md_notifikasi->pushInboxNotif(
        GA_USER_ID,
        'Pengajuan Cuti Tahunan (' . $kodeFpp . ') dari ' . (!empty($noPengajuCuti[0]->nama) ? $noPengajuCuti[0]->nama : 'Karyawan'),
        'surat_part_two/show/detail/cuti/' . $insertId,
        sessPenggunaId(),
        (int)$insertId,
        0
      );
      if (!empty($approverCuti[0]->no_hp)) {
        waCutiPengajuan([
          'idPenerima'   => GA_USER_ID,
          'noPenerima'   => $approverCuti[0]->no_hp,
          'namaApprover' => $approverCuti[0]->nama,
          'namaPengaju'  => $noPengajuCuti[0]->nama,
          'kodeSurat'    => $kodeFpp,
          'tglMulai'     => $data['tgl_awal'],
          'tglAkhir'     => $data['tgl_akhir'],
          'totalHari'    => $data['total'],
          'alasan'       => $data['alasan'],
          'linkApproval' => 'https://office.visiyosindo.id/surat_part_two/show/detail/cuti/' . $insertId
        ]);
      }


      /** LOG */
      $this->_notifyBackupAndAtasan(
        'surat_cuti_tahunan',
        $insertId,
        $idBackup,
        $this->input->post('id_atasan', TRUE),
        'Cuti Tahunan',
        $kodeFpp,
        'surat_part_two/show/detail/cuti/' . $insertId,
        !empty($noPengajuCuti[0]->nama) ? $noPengajuCuti[0]->nama : 'Karyawan'
      );
      addLog('Pengajuan Cuti Tahunan', 'Permintaan Cuti Tahunan');
      ajaxReturnDie('success', 'Surat Cuti Tahunan Berhasil Diajukan');
    } else if ($param == "addIzinJamKerjaSgm") {
      //menambah pengajuan Surat Izin pada Jam Kerja
      $this->md_surat_part_two->reset_increment("surat_sgm");
      //$idFpp = $this->md_surat_part_two->getIzinJamKodeId();
      $idFpp = $this->md_surat_part_two->getSijkSgmKodeId();
      $ambilId = $idFpp->id;
      $ambilId = ($ambilId + 1);
      $panjangId = strlen($ambilId);

      if ($panjangId == 1) {
        $kodeFpp = "00" . $ambilId;
      } else if ($panjangId == 2) {
        $kodeFpp = "0" . $ambilId;
      } else {
        $kodeFpp = $ambilId;
      }

      $bulan = ambil_bulan();
      $tahun = ambil_tahun();

      $kodeFpp = $kodeFpp . "/IZIN/HRGA/SGM/" . $bulan . "/" . $tahun;
      $data['kode']      = $kodeFpp;

      $data['id_pengaju']     = sessPenggunaId();
      $data['alasan']          = $this->input->post('alasan', TRUE);
      $data['tgl_awal']       = date_db_format($this->input->post('tanggal', TRUE));
      $data['jam_mulai']      = $this->input->post('jam_mulai', TRUE);
      $data['jam_akhir']      = $this->input->post('jam_akhir', TRUE);
      $data['kota_pengajuan']  = $this->input->post('kota_aju', TRUE);
      $data['lampiran']        = $this->input->post('lampiran', TRUE);
      $data['tgl_pengajuan']  = date_db_format($this->input->post('pengajuan', TRUE));
      $data['status']         = 0;
      $data['jenis']          = 1;
      $insertId = $this->md_surat_part_two->addSgm($data);



      //send notif wa TEST
      $dataWa = [
        'idPenerima1'   => GA_USER_ID,
        'idPenerima2'   => '',
        'namaSurat'     => 'Surat Izin Pada Jam Kerja PT Sumpah Gajah Mada',
        'penerima'       => '_General Affair_',
        'perihal'       => $data['alasan'],
        'link'          => 'surat_part_two/show/detail/izin_jam_kerja_sgm/' . $insertId,
        'kode'           => $kodeFpp
      ];

      $this->notifWaAddSurat(1, $dataWa);


      /** LOG */
      addLog('Pengajuan Izin Pada Jam Kerja', 'Permintaan Surat Izin Pada Jam Kerja');
      ajaxReturnDie('success', 'Surat Izin Pada Jam Kerja Berhasil Diajukan');
    } else if ($param == "addIzinMeninggalkanSgm") {
      //menambah pengajuan Surat Izin Meninggalkan Pekerjaan
      $this->md_surat_part_two->reset_increment("surat_sgm");
      $idFpp = $this->md_surat_part_two->getSimpSgmKodeId();
      $ambilId = $idFpp->id;
      $ambilId = ($ambilId + 1);
      $panjangId = strlen($ambilId);

      if ($panjangId == 1) {
        $kodeFpp = "00" . $ambilId;
      } else if ($panjangId == 2) {
        $kodeFpp = "0" . $ambilId;
      } else {
        $kodeFpp = $ambilId;
      }

      $bulan = ambil_bulan();
      $tahun = ambil_tahun();

      $kodeFpp = $kodeFpp . "/IZIN/HRGA/SGM/" . $bulan . "/" . $tahun;
      $data['kode']      = $kodeFpp;

      $data['id_pengaju']     = sessPenggunaId();
      $data['alasan']          = $this->input->post('alasan', TRUE);
      $data['jenis_izin']     = $this->input->post('jenis_izin', TRUE);
      $data['total']          = $this->input->post('total', TRUE);
      $data['tgl_awal']       = date_db_format($this->input->post('tgl_awal', TRUE));
      $data['tgl_akhir']      = date_db_format($this->input->post('tgl_akhir', TRUE));
      $data['kota_pengajuan']  = $this->input->post('kota_aju', TRUE);
      $data['lampiran']        = $this->input->post('lampiran', TRUE);
      $data['tgl_pengajuan']  = date_db_format($this->input->post('pengajuan', TRUE));
      $data['status']         = 0;
      $data['jenis']          = 2;
      $insertId = $this->md_surat_part_two->addSgm($data);



      //send notif wa TEST
      $dataWa = [
        'idPenerima1'   => GA_USER_ID,
        'idPenerima2'   => '',
        'namaSurat'     => 'Surat Izin Meninggalkan Pekerjaan',
        'penerima'       => '_General Affair_',
        'perihal'       => $data['alasan'],
        'link'          => 'surat_part_two/show/detail/izin_meninggalkan_sgm/' . $insertId,
        'kode'           => $kodeFpp
      ];

      $this->notifWaAddSurat(1, $dataWa);


      /** LOG */
      $this->_notifyBackupAndAtasan(
        'surat_izin_jam_kerja',
        $insertId,
        $this->input->post('id_backup', TRUE),
        $this->input->post('id_atasan', TRUE),
        'Izin Meninggalkan Pekerjaan',
        $kodeFpp,
        'surat_part_two/show/detail/izin_meninggalkan/' . $insertId,
        !empty($noPengajuSimp[0]->nama) ? $noPengajuSimp[0]->nama : 'Karyawan'
      );
      addLog('Pengajuan Surat Izin Meninggalkan Pekerjaan', 'Permintaan Surat Izin Meninggalkan Pekerjaan');
      ajaxReturnDie('success', 'Surat Izin Meninggalkan Pekerjaan Berhasil Diajukan');
    } else if ($param == "addCutiSgm") {
      //menambah pengajuan Surat Izin Meninggalkan Pekerjaan
      $this->md_surat_part_two->reset_increment("surat_sgm");
      $idFpp = $this->md_surat_part_two->getCutiSgmKodeId();
      $ambilId = $idFpp->id;
      $ambilId = ($ambilId + 1);
      $panjangId = strlen($ambilId);

      if ($panjangId == 1) {
        $kodeFpp = "00" . $ambilId;
      } else if ($panjangId == 2) {
        $kodeFpp = "0" . $ambilId;
      } else {
        $kodeFpp = $ambilId;
      }

      $bulan = ambil_bulan();
      $tahun = ambil_tahun();

      $kodeFpp = $kodeFpp . "/CUTI/HRGA/SGM/" . $bulan . "/" . $tahun;
      $data['kode']      = $kodeFpp;

      $data['id_pengaju']     = sessPenggunaId();
      $data['alasan']          = $this->input->post('alasan', TRUE);
      $data['jenis_izin']     = "cuti";
      $data['total']          = $this->input->post('total', TRUE);
      $data['tgl_awal']       = date_db_format($this->input->post('tgl_awal', TRUE));
      $data['tgl_akhir']      = date_db_format($this->input->post('tgl_akhir', TRUE));
      $data['kota_pengajuan']  = $this->input->post('kota_aju', TRUE);
      $data['lampiran']        = $this->input->post('lampiran', TRUE);
      $data['tgl_pengajuan']  = date_db_format($this->input->post('pengajuan', TRUE));
      $data['status']         = 0;
      $data['jenis']          = 3;
      $insertId = $this->md_surat_part_two->addSgm($data);



      //send notif wa TEST
      $dataWa = [
        'idPenerima1'   => GA_USER_ID,
        'idPenerima2'   => '',
        'namaSurat'     => 'Cuti Tahunan',
        'penerima'       => '_General Affair_',
        'perihal'       => $data['alasan'],
        'link'          => 'surat_part_two/show/detail/cuti_sgm/' . $insertId,
        'kode'           => $kodeFpp
      ];

      $this->notifWaAddSurat(1, $dataWa);


      /** LOG */
      $this->_notifyBackupAndAtasan(
        'surat_cuti_tahunan',
        $insertId,
        $this->input->post('id_backup', TRUE),
        $this->input->post('id_atasan', TRUE),
        'Cuti Tahunan',
        $kodeFpp,
        'surat_part_two/show/detail/cuti/' . $insertId,
        !empty($noPengajuCuti[0]->nama) ? $noPengajuCuti[0]->nama : 'Karyawan'
      );
      addLog('Pengajuan Cuti Tahunan', 'Permintaan Cuti Tahunan');
      ajaxReturnDie('success', 'Surat Cuti Tahunan Berhasil Diajukan');
    }
  }


  public function addSrt($param = "")
  {
    if ($param == "addBeritaAcara") {
      $this->db->db_debug = FALSE;
      @$this->db->query("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_general_ci'");
      @$this->db->query("SET SESSION sql_mode = ''");

      $id_pengaju = sessPenggunaId();
      if (empty($id_pengaju)) {
        $pengaju_token = $this->input->post('pengaju_token', FALSE);
        if (!empty($pengaju_token)) {
          $dec_id = decrypt($pengaju_token);
          if (!empty($dec_id) && is_numeric($dec_id)) {
            $id_pengaju = (int)$dec_id;
          }
        }
      }
      if (empty($id_pengaju)) {
        grantAccessFor('all');
        $id_pengaju = sessPenggunaId();
      }

      $tgl_raw = $this->input->post('tanggal', TRUE);
      $tgl_db  = !empty($tgl_raw) ? date_db_format($tgl_raw) : date('Y-m-d');

      $analisis_b64   = $this->input->post('analisis_b64', FALSE);
      $hasil_b64      = $this->input->post('hasil_b64', FALSE);
      $penanganan_b64 = $this->input->post('penanganan_b64', FALSE);
      $lampiran_b64   = $this->input->post('lampiran_b64', FALSE);

      $analisis   = ($analisis_b64 !== null && $analisis_b64 !== '') ? base64_decode($analisis_b64) : (string)$this->input->post('analisis', FALSE);
      $hasil      = ($hasil_b64 !== null && $hasil_b64 !== '') ? base64_decode($hasil_b64) : (string)$this->input->post('hasil', FALSE);
      $penanganan = ($penanganan_b64 !== null && $penanganan_b64 !== '') ? base64_decode($penanganan_b64) : (string)$this->input->post('penanganan', FALSE);
      $lampiran   = ($lampiran_b64 !== null && $lampiran_b64 !== '') ? base64_decode($lampiran_b64) : (string)$this->input->post('lampiran', FALSE);

      // Proteksi Anti-Double Submit / Spam Klik Beruntun:
      // Cek apakah ada pengajuan dari pengaju yang sama dalam 15 detik terakhir
      $cekDuplikat = $this->db->select('id, kode_ba')
          ->from('surat_berita_acara')
          ->where('id_pengaju', $id_pengaju)
          ->where('tanggal', $tgl_db)
          ->where('created_at >= DATE_SUB(NOW(), INTERVAL 15 SECOND)')
          ->order_by('id', 'DESC')
          ->limit(1)
          ->get()
          ->row();

      if (!empty($cekDuplikat)) {
          ajaxReturnDie('success', 'Berita Acara ini sudah berhasil diajukan sebelumnya (No: ' . $cekDuplikat->kode_ba . '). Pengajuan duplikat dicegah agar tidak spam.', TRUE);
          return;
      }

      // Menambah pengajuan Berita Acara
      $idFpp = $this->md_surat_part_two->getBaKodeId();
      $ambilId = (!empty($idFpp) && isset($idFpp->id)) ? (int)$idFpp->id : 0;
      $ambilId = ($ambilId + 1);
      $panjangId = strlen((string)$ambilId);

      if ($panjangId == 1) {
        $kodeFpp = "00" . $ambilId;
      } else if ($panjangId == 2) {
        $kodeFpp = "0" . $ambilId;
      } else {
        $kodeFpp = $ambilId;
      }

      $bulan = ambil_bulan();
      $tahun = ambil_tahun();

      $kodeFpp = $kodeFpp . "/BA/HRGA/VYM/" . $bulan . "/" . $tahun;
      $data = [];
      $data['kode_ba']      = $kodeFpp;

      $id_diketahui  = $this->input->post('id_diketahui', TRUE);
      $id_diketahui2 = $this->input->post('id_diketahui2', TRUE);
      $id_disetujui  = $this->input->post('id_disetujui', TRUE);
      $id_dir        = $this->input->post('id_dir', TRUE);

      $data['id_pengaju']      = (int)$id_pengaju;
      $data['tanggal']         = $tgl_db;
      $data['analisis']        = $analisis;
      $data['hasil']           = $hasil;
      $data['penanganan']      = $penanganan;
      $data['id_diketahui']    = (!empty($id_diketahui) && is_numeric($id_diketahui)) ? (int)$id_diketahui : null;
      $data['id_diketahui2']   = (!empty($id_diketahui2) && is_numeric($id_diketahui2)) ? (int)$id_diketahui2 : null;
      // Jika Diketahui 1 dikosongkan tapi Diketahui 2 diisi, geser ke Diketahui 1 agar alur & kolom TTD rapi
      if (empty($data['id_diketahui']) && !empty($data['id_diketahui2'])) {
          $data['id_diketahui']  = $data['id_diketahui2'];
          $data['id_diketahui2'] = null;
      }
      $data['id_disetujui']    = (!empty($id_disetujui) && is_numeric($id_disetujui)) ? (int)$id_disetujui : null;
      $data['status_dir']      = ($this->input->post('direktor', TRUE) == 1) ? 1 : 0;
      $data['id_dir']          = ($data['status_dir'] == 1 && !empty($id_dir) && is_numeric($id_dir)) ? (int)$id_dir : null;
      $data['lampiran']        = $lampiran;
      $data['status']          = 0;

      $insertRes = $this->db->insert('surat_berita_acara', $data);
      if (!$insertRes) {
          $dbErr = $this->db->error();
          $errMsg = !empty($dbErr['message']) ? $dbErr['message'] : 'Gagal menyimpan data Berita Acara ke database.';
          ajaxReturnDie('error', 'Database Error: ' . $errMsg, FALSE);
          return;
      }
      $lastBaId = $this->db->insert_id();
      if (empty($lastBaId)) {
          $lastRow = $this->db->select('id')->from('surat_berita_acara')->where('kode_ba', $kodeFpp)->get()->row();
          $lastBaId = $lastRow ? $lastRow->id : '';
      }

      // =========================================================================
      // ðŸ’¬ KODE NOTIFIKASI INBOX OFFICE + WA BERITA ACARA
      // =========================================================================
      try {
          $this->load->helper('whatsapp_helper');
          $idPenerima = (!empty($data['id_diketahui']) && (int)$data['id_diketahui'] !== 1)
              ? $data['id_diketahui']
              : (!empty($data['id_diketahui2'])
                  ? $data['id_diketahui2']
                  : (!empty($data['id_disetujui'])
                      ? $data['id_disetujui']
                      : ($data['status_dir'] == 1 ? $data['id_dir'] : '')));
          if (!empty($idPenerima)) {
              $pemohon     = $this->md_pengguna->getById($id_pengaju);
              $namaPemohon = (!empty($pemohon) && isset($pemohon[0])) ? $pemohon[0]->nama : 'Karyawan';
              $this->md_notifikasi->pushInboxNotif(
                  (int)$idPenerima,
                  'Pengajuan Berita Acara (' . $kodeFpp . ') dari ' . $namaPemohon . ' - Membutuhkan Persetujuan',
                  'surat_part_two/show/detail/ba/' . $lastBaId,
                  (int)$id_pengaju,
                  (int)$lastBaId,
                  0
              );

              $dataPenerima = $this->md_pengguna->getById($idPenerima);
              if (!empty($dataPenerima) && isset($dataPenerima[0])) {
                  $atasan     = $dataPenerima[0];
                  $noHpAtasan = !empty($atasan->no_hp) ? $atasan->no_hp : (!empty($atasan->hp) ? $atasan->hp : '');
                  if (!empty($noHpAtasan)) {
                      waPengajuanBaru([
                        'idPenerima'       => (int)$idPenerima,
                        'noPenerima'       => $noHpAtasan,
                        'namaApprover'     => $atasan->nama,
                        'jenisPengajuan'   => 'Berita Acara (Kode: ' . $kodeFpp . ')',
                        'namaPemohon'      => $namaPemohon,
                        'tanggalPengajuan' => date('d-m-Y'),
                        'keterangan'       => 'Membutuhkan Tanda Tangan / Persetujuan Berita Acara',
                        'linkDetail'       => 'https://office.visiyosindo.id/surat_part_two/show/detail/ba/' . $lastBaId
                      ]);
                  }
              }
          }
      } catch (\Throwable $e) {
          log_message('error', 'Error sending WA notification for BA: ' . $e->getMessage());
      }
      // =========================================================================

      /** LOG */
      try {
          if (!empty(sessPenggunaId())) {
              addLog('Pengajuan Berita Acara', 'Permintaan Berita Acara');
          }
      } catch (\Throwable $e) {
      }

      ajaxReturnDie('success', 'Berita Acara Berhasil Diajukan', TRUE);
      return;
    }

    grantAccessFor('all');

    if ($param == "paklaring") {
      //menambah pengajuan Pengalaman Kerja
      $this->md_surat_part_two->reset_increment("surat_paklaring");
      $idFpp = $this->md_surat_part_two->getPaklaringKodeId();
      $ambilId = $idFpp->id;
      $ambilId = ($ambilId + 1);
      $panjangId = strlen($ambilId);

      if ($panjangId == 1) {
        $kodeFpp = "00" . $ambilId;
      } else if ($panjangId == 2) {
        $kodeFpp = "0" . $ambilId;
      } else {
        $kodeFpp = $ambilId;
      }

      $bulan = ambil_bulan();
      $tahun = ambil_tahun();
      $kodeFpp = $kodeFpp . "/S.Ket/HRGA/PT.VYM/PKU/" . $bulan . "/" . $tahun;
      $data['kode']      = $kodeFpp;

      $data['id_pengaju']     = sessPenggunaId();
      $data['id_pegawai']     = $this->input->post('id_pegawai', TRUE);
      $data['kota_pengajuan']  = $this->input->post('kota_aju', TRUE);
      $data['tgl_pengajuan']  = date_db_format($this->input->post('pengajuan', TRUE));
      $data['status']         = 0;
      $insertId = $this->md_surat_part_two->addPaklaring($data);


      //send notif wa 
      $dataWa = [
        'idPenerima1'   => 69,
        'idPenerima2'   => '',
        'namaSurat'     => 'Pengalaman Kerja',
        'penerima'       => '_HR and Legal_',
        'perihal'       => 'Keterangan Pengalaman Kerja',
        'link'          => 'surat_part_two/show/detail/paklaring/' . $insertId,
        'kode'           => $kodeFpp
      ];

      $this->notifWaAddSurat(1, $dataWa);


      /** LOG */
      addLog('Pengajuan Pengalaman Kerja', 'Permintaan Pengalaman Kerja');
      ajaxReturnDie('success', 'Paklaring Berhasil Diajukan', TRUE);
    } else if ($param == "meetingroom") {
      //menambah pengajuan Meeting Room
      $this->md_surat_part_two->reset_increment("surat_meetingroom");
      $idFpp = $this->md_surat_part_two->getMeetingKodeId();
      $ambilId = $idFpp->id;
      $ambilId = ($ambilId + 1);
      $panjangId = strlen($ambilId);

      if ($panjangId == 1) {
        $kodeFpp = "00" . $ambilId;
      } else if ($panjangId == 2) {
        $kodeFpp = "0" . $ambilId;
      } else {
        $kodeFpp = $ambilId;
      }


      $bulan = ambil_bulan();
      $tahun = ambil_tahun();
      $kodeFpp = $kodeFpp . "/MR/HRGA/VYM/" . $bulan . "/" . $tahun;
      $data['kode']      = $kodeFpp;

      $data['id_pengaju']     = sessPenggunaId();
      $data['perihal']        = $this->input->post('perihal', TRUE);
      $data['tgl_pengajuan']  = date_db_format($this->input->post('tgl_pengajuan', TRUE));
      $data['jam_mulai']      = $this->input->post('jam_mulai', TRUE);
      $data['jam_akhir']      = $this->input->post('jam_akhir', TRUE);
      $data['lampiran']        = $this->input->post('lampiran', TRUE);
      $data['status']         = 0;
      $insertId = $this->md_surat_part_two->addMeeting($data);


      //send notif wa 
      $dataWa = [
        'idPenerima1'   => GA_USER_ID,
        'idPenerima2'   => '',
        'namaSurat'     => 'Penggunaan Ruang Meeting',
        'penerima'       => 'General Affair',
        'perihal'       => $data['perihal'],
        'link'          => 'surat_part_two/show/detail/meetingroom/' . $insertId,
        'kode'           => $kodeFpp
      ];

      $this->notifWaAddSurat(1, $dataWa);


      /** LOG */
      addLog('Pengajuan Meeting Room', 'Permintaan Ruang Meeting');
      ajaxReturnDie('success', 'meeting room Berhasil Diajukan', TRUE);
    }
  }


  //UPDATE

  public function ttd_setujui($param1 = "", $param2 = "", $param3 = "")
  {
    grantAccessFor('all');

    if (in_array($param1, ['cuti', 'cuti_sgm'], true)) {
      $this->_cekGiliranCuti($param1, $param2);
    }

    if ($param1 == "sijk") {
      if ($param2 == "ttd_1") {

        $id_sp = $this->input->post('id');
        $data['status'] = 1;
        $data['ttd_1'] = 1;
        $this->md_surat_part_two->updateSijk($id_sp, $data);

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '69',
          'idPenerima2'   => '',
          'namaSurat'     => 'Surat Izin pada Jam Kerja',
          'penerima'       => '_HR and Legal Officer_',
          'ttd_sebelum1'   => 'General Affair',
          'ttd_sebelum2'   => '',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprovPb(1, 1, $dataWa);

        addLog('Pengajuan Surat Izin Pada Jam Kerja Disetujui oleh GA', 'Permintaan Surat Izin Pada Jam Kerja Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_2") {


        $id_sp = $this->input->post('id');
        $data['status'] = 2;
        $data['ttd_2'] = 1;
        $this->md_surat_part_two->updateSijk($id_sp, $data);

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '33',
          'idPenerima2'   => '',
          'namaSurat'     => 'Surat Izin Pada Jam Kerja',
          'penerima'       => '_General Manager_',
          'ttd_sebelum1'   => 'HR and Legal Officer',
          'ttd_sebelum2'   => '',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprovPb(1, 1, $dataWa);

        /** LOG */
        addLog('Pengajuan Surat Izin Pada Jam Kerja Disetujui oleh HR ', 'Permintaan Surat Izin Pada Jam Kerja Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_3") {


        $id_sp = $this->input->post('id');
        $data['status'] = 3;
        $data['ttd_3'] = 1;
        $this->md_surat_part_two->updateSijk($id_sp, $data);


        $ambilDataPengaju   = $this->md_surat_part_two->getSijkById($id_sp);
        $idPengaju          = $ambilDataPengaju[0]->idPengaju;
        $alasan              = $ambilDataPengaju[0]->alasan;
        $link_file          = $ambilDataPengaju[0]->lampiran;
        $tglIzin            = $ambilDataPengaju[0]->tanggal;
        $jamMulai            = $ambilDataPengaju[0]->jam_mulai;
        $jamAkhir            = $ambilDataPengaju[0]->jam_akhir;
        $dataTgl            = date('H:i:s', strtotime('now'));
        $ket                = "Izin pada jam kerja Pukul " . $jamMulai . " sampai " . $jamAkhir;
        //cek sudah absen atau belum
        $cek = $this->md_absensi->getAbsenIzinById($idPengaju, $tglIzin);
        if ($cek) {
          //Update data Tabel Absen
          //$data2['waktu_absen'] = $dataTgl;
          $data2['type_absen']  = 'izin';
          $data2['keterangan']  =  $ket;
          $data2['approval']    = 'tolak';
          $data2['tanpa_tunjangan'] = 1;
          //$data2['data_created']    = 1;
          $data2['status_absen']    = 'izin';
          $data2['file_pendukung']  = $link_file;
          $this->md_absensi->updateByWhereToday($data2, ['absensi.pengguna_id' => $idPengaju]);
        } else {
          //Input data ke Tabel Absen
          $data2['pengguna_id'] = $idPengaju;
          $data2['waktu_absen'] = $dataTgl;
          $data2['type_absen']  = 'izin';
          $data2['keterangan']  =  $ket;
          $data2['approval']    = 'tolak';
          $data2['tanpa_tunjangan'] = 1;
          $data2['data_created']    = $tglIzin;
          $data2['status_absen']    = 'izin';
          $data2['file_pendukung']  = $link_file;
          $this->md_absensi->add($data2);
        }

        //send notif wa
        $cekDevisi = $this->md_pengguna->getById($idPengaju);
        if ($cekDevisi[0]->id_divisi == 7) {
          //Notif ke Wa Pengaju & Pak Don
          $dataWa = [
            'id'             => $id_sp,
            'idPenerima1'   => '',
            'idPenerima2'   => GA_USER_ID,
            'namaSurat'     => 'Surat Izin Pada Jam Kerja',
            //'penerima' 	    => '_General Manager_',
            'ttd_sebelum1'   => 'HR and Legal Officer',
            'ttd_sebelum2'   => 'General Manager',
            'ttd_sebelum3'   => ''
          ];

          $this->notifWaAprovPb(2, 2, $dataWa);


          $dataWa = [
            'id'             => $id_sp,
            'idPenerima1'   => '1',
            'idPenerima2'   => '',
            'namaSurat'     => 'Surat Izin Pada Jam Kerja',
            'penerima'       => '_Kardonal_',
            'ttd_sebelum1'   => 'HR and Legal Officer',
            'ttd_sebelum2'   => 'General Manager',
            'ttd_sebelum3'   => ''
          ];

          $this->notifWaAprovPb(1, 3, $dataWa);
        } else {
          //Notif ke Wa Pengaju
          $dataWa = [
            'id'             => $id_sp,
            'idPenerima1'   => '',
            'idPenerima2'   => '',
            'namaSurat'     => 'Surat Izin Pada Jam Kerja',
            //'penerima' 	    => '_General Manager_',
            'ttd_sebelum1'   => 'HR and Legal Officer',
            'ttd_sebelum2'   => 'General Manager',
            'ttd_sebelum3'   => ''
          ];

          // $this->notifWaAprovPb(1, 2, $dataWa);
        }

        // =========================================================================
        // SEND NOTIF WA GROUP (VISI YOSINDO MEDICAL) - UNTUK SEMUA CUTI VYM
        // =========================================================================
        $this->notifWaGroupCuti($id_sp, 'Visi Yosindo Medical', 'sijk');
            // =========================================================================

        // Notif WA DISETUJUI ke pengaju SIJK
        $sijkPengajuData = $this->md_pengguna->getById($idPengaju);
        if (!empty($sijkPengajuData[0]->no_hp)) {
          waIzinJamKerjaHasil([
            'noPenerima'   => $sijkPengajuData[0]->no_hp,
            'namaKaryawan' => $sijkPengajuData[0]->nama,
            'kodeSurat'    => $ambilDataPengaju[0]->kode_ijk,
            'status'       => 'DISETUJUI',
            'namaApprover' => 'General Manager',
            'alasan'       => '',
            'linkDetail'   => 'https://office.visiyosindo.id/surat_part_two/show/detail/izin_jam_kerja/' . $id_sp
          ]);
        }

        /** LOG */
        addLog('Pengajuan Surat Izin Pada Jam Kerja Disetujui oleh HR ', 'Permintaan Surat Izin Pada Jam Kerja Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    } else if ($param1 == "simp") {
      if ($param2 == "ttd_1") {

        $id_sp = $this->input->post('id');
        $data['status'] = 1;
        $data['ttd_1'] = 1;
        $this->md_surat_part_two->updateSijk($id_sp, $data);

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '69',
          'idPenerima2'   => '',
          'namaSurat'     => 'Surat Izin Meninggalkan Pekerjaan',
          'penerima'       => '_HR and Legal Officer_',
          'ttd_sebelum1'   => 'General Affair',
          'ttd_sebelum2'   => '',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprovPb(1, 1, $dataWa);

        addLog('Pengajuan Surat Izin Meninggalkan Pekerjaan Disetujui oleh GA', 'Permintaan Surat Izin Meninggalkan Pekerjaan Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_2") {


        $id_sp = $this->input->post('id');
        $data['status'] = 2;
        $data['ttd_2'] = 1;
        $this->md_surat_part_two->updateSijk($id_sp, $data);

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '33',
          'idPenerima2'   => '',
          'namaSurat'     => 'Surat Izin Meninggalkan Pekerjaan',
          'penerima'       => '_General Manager_',
          'ttd_sebelum1'   => 'HR and Legal Officer',
          'ttd_sebelum2'   => '',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprovPb(1, 1, $dataWa);

        /** LOG */
        addLog('Pengajuan Surat Izin Meninggalkan Pekerjaan Disetujui oleh HR ', 'Permintaan Surat Izin Meninggalkan Pekerjaan Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_3") {


        $id_sp = $this->input->post('id');
        $data['status'] = 3;
        $data['ttd_3'] = 1;
        $this->md_surat_part_two->updateSijk($id_sp, $data);


        $ambilDataPengaju   = $this->md_surat_part_two->getSijkById($id_sp);
        $idPengaju          = $ambilDataPengaju[0]->idPengaju;
        $jenisIzin          = $ambilDataPengaju[0]->jenis_izin;
        $alasan              = $ambilDataPengaju[0]->alasan;
        $tgl_awal            = $ambilDataPengaju[0]->tgl_awal;
        $tgl_akhir          = $ambilDataPengaju[0]->tgl_akhir;
        $link_file          = $ambilDataPengaju[0]->lampiran;

        //====================================
        //=========  INPUT Ke Tabel Absen ====
        //====================================     

        $dataTgl = date('H:i:s', strtotime('now'));

        while (strtotime($tgl_awal) <= strtotime($tgl_akhir)) {
          $data_in = [
            'pengguna_id'       => $idPengaju,
            'waktu_absen'       => $dataTgl,
            'type_absen'        => 'izin',
            'keterangan'        => $alasan,
            'approval'          => 'tolak',
            'tanpa_tunjangan'   => 1,
            'data_created'      => $tgl_awal,
            'status_absen'      => $jenisIzin,
            'file_pendukung'    => $link_file
          ];
          $this->md_absensi->add($data_in);
          $tgl_awal = date("Y-m-d", strtotime("+1 day", strtotime($tgl_awal))); //looping tambah 1 date
        }


        //====================================
        //====== End INPUT Ke Tabel Absen ====
        //====================================


        //send notif wa
        $cekDevisi = $this->md_pengguna->getById($idPengaju);
        if ($cekDevisi[0]->id_divisi == 7) {
          //Notif ke Wa Pengaju & Pak Don
          $dataWa = [
            'id'             => $id_sp,
            'idPenerima1'   => '',
            'idPenerima2'   => GA_USER_ID,
            'namaSurat'     => 'Surat Izin Meninggalkan Pekerjaan',
            //'penerima' 	    => '_General Manager_',
            'ttd_sebelum1'   => 'HR and Legal Officer',
            'ttd_sebelum2'   => 'General Manager',
            'ttd_sebelum3'   => ''
          ];

          $this->notifWaAprovPb(2, 2, $dataWa);


          $dataWa = [
            'id'             => $id_sp,
            'idPenerima1'   => '1',
            'idPenerima2'   => '',
            'namaSurat'     => 'Surat Izin Meninggalkan Pekerjaan',
            'penerima'       => '_Kardonal_',
            'ttd_sebelum1'   => 'HR and Legal Officer',
            'ttd_sebelum2'   => 'General Manager',
            'ttd_sebelum3'   => ''
          ];

          //   $this->notifWaAprovPb(1, 4, $dataWa);
        } else {
          //Notif ke Wa Pengaju
          $dataWa = [
            'id'             => $id_sp,
            'idPenerima1'   => '',
            'idPenerima2'   => '',
            'namaSurat'     => 'Surat Izin Meninggalkan Pekerjaan',
            //'penerima' 	    => '_General Manager_',
            'ttd_sebelum1'   => 'HR and Legal Officer',
            'ttd_sebelum2'   => 'General Manager',
            'ttd_sebelum3'   => ''
          ];

          $this->notifWaAprovPb(1, 2, $dataWa);
        }

        // Notif WA DISETUJUI ke pengaju SIMP
        $simpPengajuData = $this->md_pengguna->getById($idPengaju);
        if (!empty($simpPengajuData[0]->no_hp)) {
          waIzinMeninggalkanHasil([
            'noPenerima'   => $simpPengajuData[0]->no_hp,
            'namaKaryawan' => $simpPengajuData[0]->nama,
            'kodeSurat'    => $ambilDataPengaju[0]->kode_ijk,
            'status'       => 'DISETUJUI',
            'namaApprover' => 'General Manager',
            'alasan'       => '',
            'linkDetail'   => 'https://office.visiyosindo.id/surat_part_two/show/detail/izin_meninggalkan/' . $id_sp
          ]);
        }

        /** LOG */
        addLog('Pengajuan Surat Izin Meninggalkan Pekerjaan Disetujui oleh HR ', 'Permintaan Surat Izin Meninggalkan Pekerjaan Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    } else if ($param1 == "cuti") {
      if ($param2 == "ttd_1") {

        $id_sp = $this->input->post('id');
        $data['status'] = 1;
        $data['ttd_1'] = 1;
        $this->_simpanTahapCuti('cuti', $param2, $id_sp, $data);

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '69',
          'idPenerima2'   => '',
          'namaSurat'     => 'Cuti Tahunan',
          'penerima'       => '_HR and Legal Officer_',
          'ttd_sebelum1'   => 'General Affair',
          'ttd_sebelum2'   => '',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprovCuti(1, 1, $dataWa);

        addLog('Pengajuan Cuti Tahunan Disetujui oleh GA', 'Permintaan Cuti Tahunan Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_2") {


        $id_sp = $this->input->post('id');
        $data['status'] = 2;
        $data['ttd_2'] = 1;
        $this->_simpanTahapCuti('cuti', $param2, $id_sp, $data);

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '33',
          'idPenerima2'   => '',
          'namaSurat'     => 'Cuti Tahunan',
          'penerima'       => '_General Manager_',
          'ttd_sebelum1'   => 'HR and Legal Officer',
          'ttd_sebelum2'   => '',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprovCuti(1, 1, $dataWa);

        /** LOG */
        addLog('Pengajuan Cuti Tahunan Disetujui oleh HR ', 'Permintaan Cuti Tahunan Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_3") {


        $id_sp = $this->input->post('id');
        $data['status'] = 3;
        $data['ttd_3'] = 1;
        $this->_simpanTahapCuti('cuti', $param2, $id_sp, $data);


        $ambilDataPengaju   = $this->md_surat_part_two->getCutiById($id_sp);
        $idPengaju          = $ambilDataPengaju[0]->idPengaju;
        $jenisIzin          = $ambilDataPengaju[0]->jenis_izin;
        $alasan              = $ambilDataPengaju[0]->alasan;
        $tgl_awal            = $ambilDataPengaju[0]->tgl_awal;
        $tgl_akhir          = $ambilDataPengaju[0]->tgl_akhir;
        $link_file          = $ambilDataPengaju[0]->lampiran;


        //====================================
        //=========  INPUT Ke Tabel Absen ====
        //====================================     

        $this->_catatAbsensiCuti($idPengaju, $tgl_awal, $tgl_akhir, 'Cuti Tahunan', $jenisIzin, $link_file);


        //====================================
        //====== End INPUT Ke Tabel Absen ====
        //====================================


        //send notif wa
        $cekDevisi = $this->md_pengguna->getById($idPengaju);
        if ($cekDevisi[0]->id_divisi == 7) {
          //Notif ke Wa Pengaju & Pak Don
          $dataWa = [
            'id'             => $id_sp,
            'idPenerima1'   => '',
            'idPenerima2'   => GA_USER_ID,
            'namaSurat'     => 'Cuti Tahunan',
            //'penerima' 	    => '_General Manager_',
            'ttd_sebelum1'   => 'HR and Legal Officer',
            'ttd_sebelum2'   => 'General Manager',
            'ttd_sebelum3'   => ''
          ];

          $this->notifWaAprovCuti(2, 2, $dataWa);


          $dataWa = [
            'id'             => $id_sp,
            'idPenerima1'   => '11',
            'idPenerima2'   => '',
            'namaSurat'     => 'Cuti Tahunan',
            'penerima'       => '_Kardonal_',
            'ttd_sebelum1'   => 'HR and Legal Officer',
            'ttd_sebelum2'   => 'General Manager',
            'ttd_sebelum3'   => ''
          ];

          // $this->notifWaAprovCuti(1, 4, $dataWa);
        } else {
          //Notif ke Wa Pengaju
          $dataWa = [
            'id'             => $id_sp,
            'idPenerima1'   => '',
            'idPenerima2'   => '',
            'namaSurat'     => 'Cuti Tahunan',
            //'penerima' 	    => '_General Manager_',
            'ttd_sebelum1'   => 'HR and Legal Officer',
            'ttd_sebelum2'   => 'General Manager',
            'ttd_sebelum3'   => ''
          ];

          $this->notifWaAprovCuti(1, 2, $dataWa);
        }
        /** LOG */
        addLog('Pengajuan Cuti Tahunan Disetujui oleh HR ', 'Permintaan Cuti Tahunan Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    } else if ($param1 == "ba") {
      if ($param2 == "ttd_diketahui") {

        $id_sp = $this->input->post('id');
        $ambilDataPengaju   = $this->md_surat_part_two->getBeritaAcaraById($id_sp);
        if (empty($ambilDataPengaju)) {
          ajaxReturnDie('error', 'Data Berita Acara tidak ditemukan.', FALSE);
          return;
        }
        if ((int)$ambilDataPengaju[0]->status >= 6) {
          ajaxReturnDie('error', 'Berita Acara ini sudah ditolak.', FALSE);
          return;
        }
        if ((int)$ambilDataPengaju[0]->ttd_diketahui === 1) {
          ajaxReturnDie('error', 'Tahap Diketahui 1 sudah disetujui sebelumnya.', FALSE);
          return;
        }

        $data['ttd_diketahui'] = 1;
        // Jika ada id_diketahui2, status tetap 1 (proses approval diketahui berikutnya)
        $data['status'] = 1;
        $this->md_surat_part_two->updateBeritaAcara($id_sp, $data);

        $id_diketahui2      = $ambilDataPengaju[0]->id_diketahui2;
        $id_disetujui       = $ambilDataPengaju[0]->id_disetujui;
        $nama_diketahui2    = $ambilDataPengaju[0]->nama_diketahui2;
        $nama_disetujui     = $ambilDataPengaju[0]->nama_disetujui;
        $kdBa               = $ambilDataPengaju[0]->kode_ba;
        $pengaju            = $ambilDataPengaju[0]->pengaju;
        $jabatan            = $ambilDataPengaju[0]->jabatan_diketahui;
        $analisis           = !empty($ambilDataPengaju[0]->analisis) ? $ambilDataPengaju[0]->analisis : $kdBa;

        // Jika ada diketahui2 dan belum ttd, kirim ke diketahui2; jika tidak, lanjut ke disetujui
        $targetPenerima = (!empty($id_diketahui2) && $ambilDataPengaju[0]->ttd_diketahui2 != 1) ? $id_diketahui2 : $id_disetujui;
        $namaPenerima   = (!empty($id_diketahui2) && $ambilDataPengaju[0]->ttd_diketahui2 != 1) ? $nama_diketahui2 : $nama_disetujui;

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => $targetPenerima,
          'idPenerima2'   => '',
          'namaSurat'     => 'Berita Acara',
          'penerima'       => $namaPenerima,
          'pengaju'       => $pengaju,
          'kode'           => $kdBa,
          'perihal'        => $analisis,
          'link'           => 'surat_part_two/show/detail/ba/' . $id_sp,
          'ttd_sebelum1'   => $jabatan,
          'ttd_sebelum2'   => '',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprov(1, 1, $dataWa);

        addLog('Pengajuan Berita Acara Disetujui', 'Permintaan Berita Acara Disetujui ' . $jabatan);
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_diketahui2") {

        $id_sp = $this->input->post('id');
        $cekBa = $this->md_surat_part_two->getBeritaAcaraById($id_sp);
        if (empty($cekBa)) {
          ajaxReturnDie('error', 'Data Berita Acara tidak ditemukan.', FALSE);
          return;
        }
        if ((int)$cekBa[0]->status >= 6) {
          ajaxReturnDie('error', 'Berita Acara ini sudah ditolak.', FALSE);
          return;
        }
        if (!empty($cekBa[0]->id_diketahui) && (int)$cekBa[0]->id_diketahui !== 1 && (int)$cekBa[0]->ttd_diketahui !== 1) {
          ajaxReturnDie('error', 'Menunggu persetujuan Diketahui 1 terlebih dahulu.', FALSE);
          return;
        }
        if ((int)$cekBa[0]->ttd_diketahui2 === 1) {
          ajaxReturnDie('error', 'Tahap Diketahui 2 sudah disetujui sebelumnya.', FALSE);
          return;
        }

        $data['status'] = 1;
        $data['ttd_diketahui2'] = 1;
        $this->md_surat_part_two->updateBeritaAcara($id_sp, $data);

        $ambilDataPengaju   = $this->md_surat_part_two->getBeritaAcaraById($id_sp);
        $id_disetujui       = $ambilDataPengaju[0]->id_disetujui;
        $nama_disetujui     = $ambilDataPengaju[0]->nama_disetujui;
        $kdBa               = $ambilDataPengaju[0]->kode_ba;
        $pengaju            = $ambilDataPengaju[0]->pengaju;
        $jabatan            = $ambilDataPengaju[0]->jabatan_diketahui;
        $jabatan2           = $ambilDataPengaju[0]->jabatan_diketahui2;
        $analisis           = !empty($ambilDataPengaju[0]->analisis) ? $ambilDataPengaju[0]->analisis : $kdBa;

        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => $id_disetujui,
          'idPenerima2'   => '',
          'namaSurat'     => 'Berita Acara',
          'penerima'       => $nama_disetujui,
          'pengaju'       => $pengaju,
          'kode'           => $kdBa,
          'perihal'        => $analisis,
          'link'           => 'surat_part_two/show/detail/ba/' . $id_sp,
          'ttd_sebelum1'   => !empty($jabatan) ? $jabatan : $jabatan2,
          'ttd_sebelum2'   => !empty($jabatan) ? $jabatan2 : '',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprov(1, 1, $dataWa);

        addLog('Pengajuan Berita Acara Disetujui', 'Permintaan Berita Acara Disetujui ' . $jabatan2);
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_disetujui") {


        $id_sp = $this->input->post('id');
        $cekBa = $this->md_surat_part_two->getBeritaAcaraById($id_sp);
        if (empty($cekBa)) {
          ajaxReturnDie('error', 'Data Berita Acara tidak ditemukan.', FALSE);
          return;
        }
        if ((int)$cekBa[0]->status >= 6) {
          ajaxReturnDie('error', 'Berita Acara ini sudah ditolak.', FALSE);
          return;
        }
        if (!empty($cekBa[0]->id_diketahui) && (int)$cekBa[0]->id_diketahui !== 1 && (int)$cekBa[0]->ttd_diketahui !== 1) {
          ajaxReturnDie('error', 'Menunggu persetujuan Diketahui 1 terlebih dahulu.', FALSE);
          return;
        }
        if (!empty($cekBa[0]->id_diketahui2) && (int)($cekBa[0]->ttd_diketahui2 ?? 0) !== 1) {
          ajaxReturnDie('error', 'Menunggu persetujuan Diketahui 2 terlebih dahulu.', FALSE);
          return;
        }
        if ((int)$cekBa[0]->ttd_disetujui === 1) {
          ajaxReturnDie('error', 'Tahap Disetujui sudah disetujui sebelumnya.', FALSE);
          return;
        }

        $data['status'] = 2;
        $data['ttd_disetujui'] = 1;
        $this->md_surat_part_two->updateBeritaAcara($id_sp, $data);

        $ambilDataPengaju   = $this->md_surat_part_two->getBeritaAcaraById($id_sp);
        $idPengaju          = $ambilDataPengaju[0]->idPengaju;
        $nama_disetujui     = $ambilDataPengaju[0]->nama_disetujui;
        $kdBa               = $ambilDataPengaju[0]->kode_ba;
        $pengaju            = $ambilDataPengaju[0]->pengaju;
        $jabatan            = !empty($ambilDataPengaju[0]->jabatan_diketahui) ? $ambilDataPengaju[0]->jabatan_diketahui : ($ambilDataPengaju[0]->jabatan_diketahui2 ?? '');
        $jabatanSetu        = $ambilDataPengaju[0]->jabatan_disetujui;
        $id_dir             = $ambilDataPengaju[0]->id_dir;
        $jabatanDir         = $ambilDataPengaju[0]->jabatan_dir;
        $analisis           = !empty($ambilDataPengaju[0]->analisis) ? $ambilDataPengaju[0]->analisis : $kdBa;

        //Cek status direktor
        if ($ambilDataPengaju[0]->status_dir == 1) {
          //send notif wa
          $targetDirId  = ((int)$id_sp === 728 && empty($id_dir)) ? 54 : $id_dir;
          $targetDirJbt = !empty($jabatanDir) ? $jabatanDir : ((int)$targetDirId === 54 ? 'Bob Ariyos (Director)' : 'Director');
          $dataWa = [
            'id'             => $id_sp,
            'idPenerima1'   => $targetDirId,
            'idPenerima2'   => '',
            'namaSurat'     => 'Berita Acara',
            'penerima'       => $targetDirJbt,
            'pengaju'       => $pengaju,
            'kode'           => $kdBa,
            'perihal'        => $analisis,
            'link'           => 'surat_part_two/show/detail/ba/' . $id_sp,
            'ttd_sebelum1'   => $jabatan,
            'ttd_sebelum2'   => $jabatanSetu,
            'ttd_sebelum3'   => ''
          ];

          $this->notifWaAprov(1, 3, $dataWa);
        } else {
          //send notif wa
          $dataWa = [
            'id'             => $id_sp,
            'idPenerima1'   => $idPengaju,
            'idPenerima2'   => '',
            'namaSurat'     => 'Berita Acara',
            'penerima'       => $pengaju,
            'pengaju'       => $pengaju,
            'kode'           => $kdBa,
            'perihal'        => $analisis,
            'link'           => 'surat_part_two/show/detail/ba/' . $id_sp,
            'ttd_sebelum1'   => $jabatan,
            'ttd_sebelum2'   => $jabatanSetu,
            'ttd_sebelum3'   => ''
          ];

          $this->notifWaAprov(1, 2, $dataWa);

          //send notif wa ke GA
          $dataWa = [
            'id'             => $id_sp,
            'idPenerima1'   => GA_USER_ID,
            'idPenerima2'   => '',
            'namaSurat'     => 'Berita Acara',
            'penerima'       => $pengaju,
            'pengaju'       => $pengaju,
            'kode'           => $kdBa,
            'perihal'        => $analisis,
            'link'           => 'surat_part_two/show/detail/ba/' . $id_sp,
            'ttd_sebelum1'   => $jabatan,
            'ttd_sebelum2'   => $jabatanSetu,
            'ttd_sebelum3'   => ''
          ];

          $this->notifWaAprov(1, 4, $dataWa);
        }


        /** LOG */
        addLog('Pengajuan Berita Acara Disetujui', 'Permintaan Berita Acara Disetujui ' . $jabatanSetu);
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_dir") {


        $id_sp = $this->input->post('id');
        $cekBa = $this->md_surat_part_two->getBeritaAcaraById($id_sp);
        if (empty($cekBa)) {
          ajaxReturnDie('error', 'Data Berita Acara tidak ditemukan.', FALSE);
          return;
        }
        if ((int)$cekBa[0]->status >= 6) {
          ajaxReturnDie('error', 'Berita Acara ini sudah ditolak.', FALSE);
          return;
        }
        if (!empty($cekBa[0]->id_disetujui) && (int)$cekBa[0]->ttd_disetujui !== 1) {
          ajaxReturnDie('error', 'Menunggu persetujuan Disetujui terlebih dahulu.', FALSE);
          return;
        }
        if ((int)$cekBa[0]->ttd_dir === 1) {
          ajaxReturnDie('error', 'Tahap Director sudah disetujui sebelumnya.', FALSE);
          return;
        }

        $data['status'] = 3;
        $data['ttd_dir'] = 1;
        $this->md_surat_part_two->updateBeritaAcara($id_sp, $data);

        $ambilDataPengaju   = $this->md_surat_part_two->getBeritaAcaraById($id_sp);
        $idPengaju          = $ambilDataPengaju[0]->idPengaju;
        $nama_disetujui     = $ambilDataPengaju[0]->nama_disetujui;
        $kdBa               = $ambilDataPengaju[0]->kode_ba;
        $pengaju            = $ambilDataPengaju[0]->pengaju;
        $jabatan            = !empty($ambilDataPengaju[0]->jabatan_diketahui) ? $ambilDataPengaju[0]->jabatan_diketahui : ($ambilDataPengaju[0]->jabatan_diketahui2 ?? '');
        $jabatanSetu        = $ambilDataPengaju[0]->jabatan_disetujui;
        $analisis           = !empty($ambilDataPengaju[0]->analisis) ? $ambilDataPengaju[0]->analisis : $kdBa;

        // Khusus BA 728 & 755 jika id_dir bukan 54 (misal Meilina Safitri di id_dir), kirim notif lanjut ke Bob Ariyos (54)
        if (in_array((int)$id_sp, [728, 755]) && (int)$ambilDataPengaju[0]->id_dir !== 54) {
          $dataWaDir2 = [
            'id'             => $id_sp,
            'idPenerima1'    => 54,
            'idPenerima2'    => '',
            'namaSurat'      => 'Berita Acara',
            'penerima'       => 'Director',
            'pengaju'        => $pengaju,
            'kode'           => $kdBa,
            'perihal'        => $analisis,
            'link'           => 'surat_part_two/show/detail/ba/' . $id_sp,
            'ttd_sebelum1'   => $jabatan,
            'ttd_sebelum2'   => $jabatanSetu,
            'ttd_sebelum3'   => $ambilDataPengaju[0]->jabatan_dir ?: 'General Manager'
          ];
          $this->notifWaAprov(1, 3, $dataWaDir2);
        }

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => $idPengaju,
          'idPenerima2'   => '',
          'namaSurat'     => 'Berita Acara',
          'penerima'       => $pengaju,
          'pengaju'       => $pengaju,
          'kode'           => $kdBa,
          'perihal'        => $analisis,
          'link'           => 'surat_part_two/show/detail/ba/' . $id_sp,
          'ttd_sebelum1'   => $jabatan,
          'ttd_sebelum2'   => $jabatanSetu,
          'ttd_sebelum3'   => 'Direktor'
        ];

        $this->notifWaAprov(1, 2, $dataWa);


        //send notif wa ke GA
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => GA_USER_ID,
          'idPenerima2'   => '',
          'namaSurat'     => 'Berita Acara',
          'penerima'       => $pengaju,
          'pengaju'       => $pengaju,
          'kode'           => $kdBa,
          'perihal'        => $analisis,
          'link'           => 'surat_part_two/show/detail/ba/' . $id_sp,
          'ttd_sebelum1'   => $jabatan,
          'ttd_sebelum2'   => $jabatanSetu,
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprov(1, 4, $dataWa);



        /** LOG */
        addLog('Pengajuan Berita Acara Disetujui', 'Permintaan Berita Acara Disetujui ' . $jabatanSetu);
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_dir2") {

        $id_sp = $this->input->post('id');
        $data['status'] = 3;
        $data['ttd_dir2'] = 1;
        $this->md_surat_part_two->updateBeritaAcara($id_sp, $data);

        $ambilDataPengaju   = $this->md_surat_part_two->getBeritaAcaraById($id_sp);
        $idPengaju          = $ambilDataPengaju[0]->idPengaju;
        $kdBa               = $ambilDataPengaju[0]->kode_ba;
        $pengaju            = $ambilDataPengaju[0]->pengaju;
        $jabatan            = $ambilDataPengaju[0]->jabatan_diketahui;
        $jabatanSetu        = $ambilDataPengaju[0]->jabatan_disetujui;
        $analisis           = !empty($ambilDataPengaju[0]->analisis) ? $ambilDataPengaju[0]->analisis : $kdBa;

        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => $idPengaju,
          'idPenerima2'   => '',
          'namaSurat'     => 'Berita Acara',
          'penerima'       => $pengaju,
          'pengaju'       => $pengaju,
          'kode'           => $kdBa,
          'perihal'        => $analisis,
          'link'           => 'surat_part_two/show/detail/ba/' . $id_sp,
          'ttd_sebelum1'   => $jabatan,
          'ttd_sebelum2'   => $jabatanSetu,
          'ttd_sebelum3'   => 'Director (Bob Ariyos)'
        ];
        $this->notifWaAprov(1, 2, $dataWa);

        $dataWaGa = [
          'id'             => $id_sp,
          'idPenerima1'   => GA_USER_ID,
          'idPenerima2'   => '',
          'namaSurat'     => 'Berita Acara',
          'penerima'       => $pengaju,
          'pengaju'       => $pengaju,
          'kode'           => $kdBa,
          'perihal'        => $analisis,
          'link'           => 'surat_part_two/show/detail/ba/' . $id_sp,
          'ttd_sebelum1'   => $jabatan,
          'ttd_sebelum2'   => $jabatanSetu,
          'ttd_sebelum3'   => 'Director (Bob Ariyos)'
        ];
        $this->notifWaAprov(1, 4, $dataWaGa);

        addLog('Pengajuan Berita Acara Disetujui', 'Permintaan Berita Acara Disetujui Director (Bob Ariyos)');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    } else if ($param1 == "paklaring") {
      if ($param2 == "ttd_1") {

        $id_sp = $this->input->post('id');
        $data['status'] = 1;
        $data['ttd_1'] = 1;
        $this->md_surat_part_two->updatePaklaring($id_sp, $data);

        $ambilDataPengaju   = $this->md_surat_part_two->getPaklaringById($id_sp);
        $kdBa               = $ambilDataPengaju[0]->kode;

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => GA_USER_ID,
          'idPenerima2'   => '',
          'kode'           => $kdBa,
          'namaSurat'     => 'Pengalaman Kerja',
          'penerima'       => '_General Affair_',
          'ttd_sebelum1'   => '_HR and Legal_',
          'ttd_sebelum2'   => '',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprov(1, 1, $dataWa);

        addLog('Pengajuan Pengalaman Kerja Disetujui oleh GM', 'Permintaan Pengalaman Kerja Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    } else if ($param1 == "meetingroom") {
      if ($param2 == "ttd_1") {

        $id_sp = $this->input->post('id');
        $data['status'] = 1;
        $data['ttd_1']  = 1;
        $this->md_surat_part_two->updateMeeting($id_sp, $data);

        $ambilDataPengaju   = $this->md_surat_part_two->getMeetingById($id_sp);
        $kdBa               = $ambilDataPengaju[0]->kode;
        $perihal            = $ambilDataPengaju[0]->perihal;

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '69',
          'idPenerima2'   => '',
          'kode'           => $kdBa,
          'perihal'       => $perihal,
          'namaSurat'     => 'Penggunaan Ruang Meeting',
          'penerima'       => '_HR and Legal Officer_',
          'ttd_sebelum1'   => 'General Affair',
          'ttd_sebelum2'   => '',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprov(1, 1, $dataWa);

        addLog('Pengajuan Ruang Meeting', 'Penggunaan Ruang Meeting Disetujui oleh GA');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } else if ($param2 == "ttd_2") {

        $id_sp = $this->input->post('id');
        $data['status'] = 2;
        $data['ttd_2'] = 1;
        $this->md_surat_part_two->updateMeeting($id_sp, $data);

        $ambilDataPengaju   = $this->md_surat_part_two->getMeetingById($id_sp);
        $kdBa               = $ambilDataPengaju[0]->kode;
        $perihal            = $ambilDataPengaju[0]->perihal;
        $idPengaju          = $ambilDataPengaju[0]->idPengaju;
        $namaPengaju               = $ambilDataPengaju[0]->nama;

        //Notif ke Wa Pengaju
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => $idPengaju,
          'idPenerima2'   => '',
          'kode'           => $kdBa,
          'perihal'       => $perihal,
          'penerima'       => $namaPengaju,
          'namaSurat'     => 'Penggunaan Ruang Meeting',
          'ttd_sebelum1'   => 'General Affair',
          'ttd_sebelum2'   => 'HR and Legal Officer',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprov(1, 2, $dataWa);
      }
      /** LOG */
      addLog('Pengajuan Penggunaan Ruang Meeting ', 'Penggunaan Ruang Meeting Disetujui HR');
      ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
    } else if ($param1 == "sijk_sgm") {
      if ($param2 == "ttd_1") {

        $id_sp = $this->input->post('id');
        $data['status'] = 1;
        $data['ttd_1'] = 1;
        $this->md_surat_part_two->updateSgm($id_sp, $data);

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '69',
          'idPenerima2'   => '',
          'namaSurat'     => 'Surat Izin pada Jam Kerja',
          'penerima'       => '_HR and Legal_',
          'ttd_sebelum1'   => 'General Affair',
          'ttd_sebelum2'   => '',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprovPbSGM(1, 1, $dataWa);

        addLog('Pengajuan Surat Izin Pada Jam Kerja Disetujui oleh GA', 'Permintaan Surat Izin Pada Jam Kerja Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_2") {


        $id_sp = $this->input->post('id');
        $data['status'] = 2;
        $data['ttd_2'] = 1;
        $this->md_surat_part_two->updateSgm($id_sp, $data);


        $ambilDataPengaju   = $this->md_surat_part_two->getAllById($id_sp);
        $idPengaju          = $ambilDataPengaju[0]->idPengaju;
        $alasan              = $ambilDataPengaju[0]->alasan;
        $link_file          = $ambilDataPengaju[0]->lampiran;
        $tglIzin            = $ambilDataPengaju[0]->tgl_awal;
        $jamMulai            = $ambilDataPengaju[0]->jam_mulai;
        $jamAkhir            = $ambilDataPengaju[0]->jam_akhir;
        $dataTgl            = date('H:i:s', strtotime('now'));
        $ket                = "Izin pada jam kerja Pukul " . $jamMulai . " sampai " . $jamAkhir;
        //cek sudah absen atau belum
        $cek = $this->md_absensi->getAbsenIzinById($idPengaju, $tglIzin);
        if ($cek) {
          //Update data Tabel Absen
          //$data2['waktu_absen'] = $dataTgl;
          $data2['type_absen']  = 'izin';
          $data2['keterangan']  =  $ket;
          $data2['approval']    = 'tolak';
          $data2['tanpa_tunjangan'] = 1;
          //$data2['data_created']    = 1;
          $data2['status_absen']    = 'izin';
          $data2['file_pendukung']  = $link_file;
          $this->md_absensi->updateByWhereToday($data2, ['absensi.pengguna_id' => $idPengaju]);
        } else {
          //Input data ke Tabel Absen
          $data2['pengguna_id'] = $idPengaju;
          $data2['waktu_absen'] = $dataTgl;
          $data2['type_absen']  = 'izin';
          $data2['keterangan']  =  $ket;
          $data2['approval']    = 'tolak';
          $data2['tanpa_tunjangan'] = 1;
          $data2['data_created']    = $tglIzin;
          $data2['status_absen']    = 'izin';
          $data2['file_pendukung']  = $link_file;
          $this->md_absensi->add($data2);
        }

        //send notif wa

        //Notif ke Wa Pengaju
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '',
          'idPenerima2'   => '',
          'namaSurat'     => 'Surat Izin Pada Jam Kerja',
          //'penerima' 	    => '_General Manager_',
          'ttd_sebelum1'   => 'General Affair',
          'ttd_sebelum2'   => 'HR and Legal',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprovPbSGM(1, 2, $dataWa);

        /** LOG */
        addLog('Pengajuan Surat Izin Pada Jam Kerja Disetujui oleh HR ', 'Permintaan Surat Izin Pada Jam Kerja Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    } else if ($param1 == "simp_sgm") {
      if ($param2 == "ttd_1") {

        $id_sp = $this->input->post('id');
        $data['status'] = 1;
        $data['ttd_1'] = 1;
        $this->md_surat_part_two->updateSgm($id_sp, $data);

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '69',
          'idPenerima2'   => '',
          'namaSurat'     => 'Surat Izin Meninggalkan Pekerjaan',
          'penerima'       => '_HR and Legal_',
          'ttd_sebelum1'   => 'General Affair',
          'ttd_sebelum2'   => '',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprovPbSGM(1, 1, $dataWa);

        addLog('Pengajuan Surat Izin Meninggalkan Pekerjaan Disetujui oleh GA', 'Permintaan Surat Izin Meninggalkan Pekerjaan Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_2") {

        $id_sp = $this->input->post('id');
        $data['status'] = 2;
        $data['ttd_2'] = 1;
        $this->md_surat_part_two->updateSgm($id_sp, $data);


        $ambilDataPengaju   = $this->md_surat_part_two->getAllById($id_sp);
        $idPengaju          = $ambilDataPengaju[0]->idPengaju;
        $jenisIzin          = $ambilDataPengaju[0]->jenis_izin;
        $alasan              = $ambilDataPengaju[0]->alasan;
        $tgl_awal            = $ambilDataPengaju[0]->tgl_awal;
        $tgl_akhir          = $ambilDataPengaju[0]->tgl_akhir;
        $link_file          = $ambilDataPengaju[0]->lampiran;

        //====================================
        //=========  INPUT Ke Tabel Absen ====
        //====================================     

        $dataTgl = date('H:i:s', strtotime('now'));

        while (strtotime($tgl_awal) <= strtotime($tgl_akhir)) {
          $data_in = [
            'pengguna_id'       => $idPengaju,
            'waktu_absen'       => $dataTgl,
            'type_absen'        => 'izin',
            'keterangan'        => $alasan,
            'approval'          => 'tolak',
            'tanpa_tunjangan'   => 1,
            'data_created'      => $tgl_awal,
            'status_absen'      => $jenisIzin,
            'file_pendukung'    => $link_file
          ];
          $this->md_absensi->add($data_in);
          $tgl_awal = date("Y-m-d", strtotime("+1 day", strtotime($tgl_awal))); //looping tambah 1 date
        }


        //====================================
        //====== End INPUT Ke Tabel Absen ====
        //====================================


        //send notif wa

        //Notif ke Wa Pengaju
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '',
          'idPenerima2'   => '',
          'namaSurat'     => 'Surat Izin Meninggalkan Pekerjaan',
          //'penerima' 	    => '_General Manager_',
          'ttd_sebelum1'   => 'General Affair',
          'ttd_sebelum2'   => 'HR and Legal',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprovPbSGM(1, 2, $dataWa);

        /** LOG */
        addLog('Pengajuan Surat Izin Meninggalkan Pekerjaan Disetujui oleh HR ', 'Permintaan Surat Izin Meninggalkan Pekerjaan Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    } else if ($param1 == "cuti_sgm") {
      if ($param2 == "ttd_1") {

        $id_sp = $this->input->post('id');
        $data['status'] = 1;
        $data['ttd_1'] = 1;
        $this->_simpanTahapCuti('cuti_sgm', $param2, $id_sp, $data);

        //send notif wa
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '69',
          'idPenerima2'   => '',
          'namaSurat'     => 'Cuti Tahunan',
          'penerima'       => '_HR and Legal_',
          'ttd_sebelum1'   => 'General Affair',
          'ttd_sebelum2'   => '',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprovPbSGM(1, 1, $dataWa);

        addLog('Pengajuan Cuti Tahunan Disetujui oleh GA', 'Permintaan Cuti Tahunan Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_2") {

        $id_sp = $this->input->post('id');
        $data['status'] = 2;
        $data['ttd_2'] = 1;
        $this->_simpanTahapCuti('cuti_sgm', $param2, $id_sp, $data);


        $ambilDataPengaju   = $this->md_surat_part_two->getAllById($id_sp);
        $idPengaju          = $ambilDataPengaju[0]->idPengaju;
        $jenisIzin          = $ambilDataPengaju[0]->jenis_izin;
        $alasan              = $ambilDataPengaju[0]->alasan;
        $tgl_awal            = $ambilDataPengaju[0]->tgl_awal;
        $tgl_akhir          = $ambilDataPengaju[0]->tgl_akhir;
        $link_file          = $ambilDataPengaju[0]->lampiran;


        //====================================
        //=========  INPUT Ke Tabel Absen ====
        //====================================     

        $this->_catatAbsensiCuti($idPengaju, $tgl_awal, $tgl_akhir, $alasan, $jenisIzin, $link_file);


        //====================================
        //====== End INPUT Ke Tabel Absen ====
        //====================================


        //send notif wa

        //Notif ke Wa Pengaju
        $dataWa = [
          'id'             => $id_sp,
          'idPenerima1'   => '',
          'idPenerima2'   => '',
          'namaSurat'     => 'Cuti Tahunan',
          //'penerima' 	    => '_General Manager_',
          'ttd_sebelum1'   => 'General Affair',
          'ttd_sebelum2'   => 'HR and Legal',
          'ttd_sebelum3'   => ''
        ];

        $this->notifWaAprovPbSGM(1, 2, $dataWa);


        // =========================================================================
        // SEND NOTIF WA GROUP (VISI YOSINDO MEDICAL)
        // =========================================================================
        $this->notifWaGroupCuti($id_sp, 'Visi Yosindo Medical', 'cuti_sgm');
                        // =========================================================================

        /** LOG */
        addLog('Pengajuan Cuti Tahunan Disetujui oleh HR ', 'Permintaan Cuti Tahunan Disetujui');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    }
  }


  public function ttd_tolak($param1 = "", $param2 = "", $param3 = "")
  {
    // Dicek sebelum grantAccessFor(), karena di sana alasan penolakan langsung dicatat
    if (in_array($param1, ['cuti', 'cuti_sgm'], true) && (int)sessPenggunaId() > 0) {
      $this->_cekGiliranCuti($param1, $param2);
    }

    grantAccessFor('all');

    if ($param1 == "sijk") {
      if ($param2 == "ttd_1") {


        $id_sp = $this->input->post('id');
        $data['status'] = 6;
        $data['ttd_1'] = 2;
        $this->md_surat_part_two->updateSijk($id_sp, $data);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Surat Izin Pada Jam Kerja',
          'id'       => $id_sp,
          'idPenolak'     => GA_USER_ID,
          'namaPenolak'   => '*General Affair*'
        ];
        $this->notifWaRejectPb($dataWa);
        /** LOG */
        addLog('Pengajuan Surat Izin Pada Jam Kerja Ditolak oleh GA', 'Permintaan Surat Izin Pada Jam Kerja Ditolak');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_2") {

        $id_sp = $this->input->post('id');
        $data['status'] = 7;
        $data['ttd_2'] = 2;
        $this->md_surat_part_two->updateSijk($id_sp, $data);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Surat Izin Pada Jam Kerja',
          'id'       => $id_sp,
          'idPenolak'     => 69,
          'namaPenolak'   => '*HR and Legal Officer*'
        ];
        $this->notifWaRejectPb($dataWa);

        /** LOG */
        addLog('Pengajuan Surat Izin Pada Jam Kerja Ditolak oleh HR', 'Permintaan Surat Izin Pada Jam Kerja Ditolak');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_3") {

        $id_sp = $this->input->post('id');
        $data['status'] = 8;
        $data['ttd_3'] = 2;
        $this->md_surat_part_two->updateSijk($id_sp, $data);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Surat Izin Pada Jam Kerja',
          'id'       => $id_sp,
          'idPenolak'     => 33,
          'namaPenolak'   => '*General Manager*'
        ];
        $this->notifWaRejectPb($dataWa);

        /** LOG */
        addLog('Pengajuan Surat Izin Pada Jam Kerja Ditolak oleh HR', 'Permintaan Surat Izin Pada Jam Kerja Ditolak');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    } else if ($param1 == "simp") {
      if ($param2 == "ttd_1") {


        $id_sp = $this->input->post('id');
        $data['status'] = 6;
        $data['ttd_1'] = 2;
        $this->md_surat_part_two->updateSijk($id_sp, $data);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Surat Izin Meninggalkan Pekerjaan',
          'id'       => $id_sp,
          'idPenolak'     => GA_USER_ID,
          'namaPenolak'   => '*General Affair*'
        ];
        $this->notifWaRejectPb($dataWa);
        /** LOG */
        addLog('Pengajuan Surat Izin Meninggalkan Pekerjaan Ditolak oleh GA', 'Permintaan Surat Izin Meninggalkan Pekerjaan Ditolak');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_2") {

        $id_sp = $this->input->post('id');
        $data['status'] = 7;
        $data['ttd_2'] = 2;
        $this->md_surat_part_two->updateSijk($id_sp, $data);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Surat Izin Pada Jam Kerja',
          'id'       => $id_sp,
          'idPenolak'     => 69,
          'namaPenolak'   => '*HR and Legal Officer*'
        ];
        $this->notifWaRejectPb($dataWa);

        /** LOG */
        addLog('Pengajuan Surat Izin Meninggalkan Pekerjaan oleh HR', 'Permintaan Surat Izin Meninggalkan Pekerjaan Ditolak');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_3") {

        $id_sp = $this->input->post('id');
        $data['status'] = 8;
        $data['ttd_3'] = 2;
        $this->md_surat_part_two->updateSijk($id_sp, $data);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Surat Izin Meninggalkan Pekerjaan',
          'id'       => $id_sp,
          'idPenolak'     => 33,
          'namaPenolak'   => '*General Manager*'
        ];
        $this->notifWaRejectPb($dataWa);

        /** LOG */
        addLog('Pengajuan Surat Izin Meninggalkan Pekerjaan Ditolak oleh HR', 'Permintaan Surat Izin Meninggalkan Pekerjaan Ditolak');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    } else if ($param1 == "cuti") {
      if ($param2 == "ttd_1") {


        $id_sp = $this->input->post('id');
        $this->_simpanTahapCuti('cuti', $param2, $id_sp, ['status' => 4, $param2 => 2]);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Cuti Tahunan',
          'id'       => $id_sp,
          'idPenolak'     => GA_USER_ID,
          'namaPenolak'   => '*General Affair*'
        ];
        $this->notifWaRejectCuti($dataWa);

        /** LOG */
        addLog('Pengajuan Cuti Tahunan Ditolak oleh GA', 'Permintaan Cuti Tahunan Ditolak');
        ajaxReturnDie('success', 'Pengajuan Cuti Berhasil Ditolak', TRUE);
      } elseif ($param2 == "ttd_2") {

        $id_sp = $this->input->post('id');
        $this->_simpanTahapCuti('cuti', $param2, $id_sp, ['status' => 4, $param2 => 2]);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Cuti Tahunan',
          'id'       => $id_sp,
          'idPenolak'     => 69,
          'namaPenolak'   => '*HR and Legal Officer*'
        ];
        $this->notifWaRejectCuti($dataWa);

        /** LOG */
        addLog('Pengajuan Cuti Tahunan Ditolak oleh HR', 'Permintaan Cuti Tahunan Ditolak');
        ajaxReturnDie('success', 'Pengajuan Cuti Berhasil Ditolak', TRUE);
      } elseif ($param2 == "ttd_3") {

        $id_sp = $this->input->post('id');
        $this->_simpanTahapCuti('cuti', $param2, $id_sp, ['status' => 4, $param2 => 2]);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Cuti Tahunan',
          'id'       => $id_sp,
          'idPenolak'     => 33,
          'namaPenolak'   => '*General Manager*'
        ];
        $this->notifWaRejectCuti($dataWa);

        /** LOG */
        addLog('Pengajuan Cuti Tahunan Ditolak oleh GM', 'Permintaan Cuti Tahunan Ditolak');
        ajaxReturnDie('success', 'Pengajuan Cuti Berhasil Ditolak', TRUE);
      }
    } else if ($param1 == "ba") {
      $id_sp = $this->input->post('id');
      $ambilDataPengaju = $this->md_surat_part_two->getBeritaAcaraById($id_sp);
      if (empty($ambilDataPengaju)) {
        ajaxReturnDie('error', 'Data Berita Acara tidak ditemukan.', FALSE);
        return;
      }

      $baRow = $ambilDataPengaju[0];
      $gaIds = ['58', (string)GA_USER_ID, '771'];
      $check = Md_surat_part_two::canRejectBaStage($baRow, $param2, sessPenggunaId(), $gaIds, isAdmin());
      if (!$check['allowed']) {
        // Hapus catatan penolakan sementara dari global hook bila BA tidak jadi ditolak
        if ((int)$baRow->status < 6 && $this->db->table_exists('approval_penolakan')) {
          $this->db->where('controller', 'surat_part_two')
            ->where('jenis', 'ba')
            ->where('ref_id', (string)$id_sp)
            ->where('rejected_by', (int)sessPenggunaId())
            ->where('created_at >=', date('Y-m-d H:i:s', time() - 5))
            ->delete('approval_penolakan');
        }
        ajaxReturnDie('error', $check['message'], FALSE);
        return;
      }

      $data = [
        'status' => in_array($param2, ['ttd_diketahui', 'ttd_diketahui2'], true) ? 6 : 7,
        $param2  => 2
      ];
      $this->md_surat_part_two->updateBeritaAcara($id_sp, $data);

      $idPenolak   = sessPenggunaId();
      $namaPenolak = '';
      if ($param2 == "ttd_diketahui") {
        $idPenolak   = ((int)$baRow->id_diketahui === 58) ? GA_USER_ID : $baRow->id_diketahui;
        $namaPenolak = ((int)$baRow->id_diketahui === 58) ? GA_USER_NAME : $baRow->nama_diketahui;
      } elseif ($param2 == "ttd_diketahui2") {
        $idPenolak   = ((int)$baRow->id_diketahui2 === 58) ? GA_USER_ID : $baRow->id_diketahui2;
        $namaPenolak = ((int)$baRow->id_diketahui2 === 58) ? GA_USER_NAME : $baRow->nama_diketahui2;
      } elseif ($param2 == "ttd_disetujui") {
        $idPenolak   = ((int)$baRow->id_disetujui === 58) ? GA_USER_ID : $baRow->id_disetujui;
        $namaPenolak = ((int)$baRow->id_disetujui === 58) ? GA_USER_NAME : $baRow->nama_disetujui;
      } elseif ($param2 == "ttd_dir") {
        $idPenolak   = !empty($baRow->id_dir) ? $baRow->id_dir : 54;
        $namaPenolak = !empty($baRow->nama_dir) ? $baRow->nama_dir : 'Director';
        if ((int)$idPenolak === 54 && (empty($namaPenolak) || stripos($namaPenolak, 'kantor pusat') !== false)) {
          $namaPenolak = 'Bob Ariyos (Director)';
        }
      } elseif ($param2 == "ttd_dir2") {
        $idPenolak   = 54;
        $namaPenolak = 'Bob Ariyos (Director)';
      }

      $dataWa = [
        'namaSurat'   => 'Berita Acara',
        'id'          => $id_sp,
        'idPenolak'   => $idPenolak,
        'namaPenolak' => $namaPenolak
      ];
      $this->notifWaRejectBa($dataWa);

      /** LOG */
      $logTitle = $check['was_approved']
        ? 'Pengajuan Berita Acara Ditolak (Revisi Persetujuan)'
        : 'Pengajuan Berita Acara Ditolak';
      $logDesc = ($check['was_approved'] ? 'Persetujuan dibatalkan dan Berita Acara ditolak oleh ' : 'Permintaan Berita Acara Ditolak oleh ')
        . ($namaPenolak ?: 'Approver') . ' (' . $baRow->kode_ba . ')';
      addLog($logTitle, $logDesc);

      $msg = $check['was_approved']
        ? 'Persetujuan dibatalkan dan Berita Acara berhasil ditolak'
        : 'Berita Acara berhasil ditolak';
      ajaxReturnDie('success', $msg, TRUE);
    } else if ($param1 == "paklaring") {
      if ($param2 == "ttd_1") {


        $id_sp = $this->input->post('id');
        $data['status'] = 2;
        $data['ttd_1'] = 2;
        $this->md_surat_part_two->updatePaklaring($id_sp, $data);


        $ambilDataPengaju   = $this->md_surat_part_two->getPaklaringById($id_sp);
        $idPengaju        = $ambilDataPengaju[0]->idPengaju;
        $nama_diketahui     = $ambilDataPengaju[0]->nama_diketahui;

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Pengalaman Kerja',
          'id'       => $id_sp,
          'idPenolak'     => '33',
          'namaPenolak'   => '_HR and Legal_'
        ];
        $this->notifWaRejectBa($dataWa);
        /** LOG */
        addLog('Pengajuan Pengalaman Kerja Ditolak', 'Permintaan Pengalaman Kerja Ditolak');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    } else if ($param1 == "meetingroom") {
      if ($param2 == "ttd_1") {


        $id_sp = $this->input->post('id');
        $data['status'] = 3;
        $data['ttd_1'] = 2;
        $this->md_surat_part_two->updateMeeting($id_sp, $data);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Penggunaan Ruang Meeting',
          'id'       => $id_sp,
          'idPenolak'     => GA_USER_ID,
          'namaPenolak'   => '*General Affair*'
        ];
        $this->notifWaRejectMR($dataWa);
        /** LOG */
        addLog('Penggunaan Ruang Meeting', 'Penggunaan Ruang Meeting Ditolak oleh GA');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_2") {

        $id_sp = $this->input->post('id');
        $data['status'] = 4;
        $data['ttd_2'] = 2;
        $this->md_surat_part_two->updatemeeting($id_sp, $data);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Penggunaan Ruang Meeting',
          'id'       => $id_sp,
          'idPenolak'     => 69,
          'namaPenolak'   => '*HR and Legal Officer*'
        ];
        $this->notifWaRejectMR($dataWa);

        /** LOG */
        addLog('Penggunaan Ruang Meeting', 'Penggunaan Ruang Meeting Ditolak oleh HR');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    } else if ($param1 == "sijk_sgm") {
      if ($param2 == "ttd_1") {


        $id_sp = $this->input->post('id');
        $data['status'] = 6;
        $data['ttd_1'] = 2;
        $this->md_surat_part_two->updateSgm($id_sp, $data);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Surat Izin Pada Jam Kerja',
          'id'       => $id_sp,
          'idPenolak'     => GA_USER_ID,
          'namaPenolak'   => '*General Affair*'
        ];
        $this->notifWaRejectPbSGM($dataWa);
        /** LOG */
        addLog('Pengajuan Surat Izin Pada Jam Kerja Ditolak oleh GA', 'Permintaan Surat Izin Pada Jam Kerja Ditolak');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_2") {

        $id_sp = $this->input->post('id');
        $data['status'] = 7;
        $data['ttd_2'] = 2;
        $this->md_surat_part_two->updateSgm($id_sp, $data);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Surat Izin Pada Jam Kerja',
          'id'       => $id_sp,
          'idPenolak'     => 69,
          'namaPenolak'   => '*HR and Legal*'
        ];
        $this->notifWaRejectPbSGM($dataWa);

        /** LOG */
        addLog('Pengajuan Surat Izin Pada Jam Kerja Ditolak oleh HR', 'Permintaan Surat Izin Pada Jam Kerja Ditolak');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    } else if ($param1 == "simp_sgm") {
      if ($param2 == "ttd_1") {


        $id_sp = $this->input->post('id');
        $data['status'] = 6;
        $data['ttd_1'] = 2;
        $this->md_surat_part_two->updateSgm($id_sp, $data);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Surat Izin Meninggalkan Pekerjaan',
          'id'       => $id_sp,
          'idPenolak'     => GA_USER_ID,
          'namaPenolak'   => '*General Affair*'
        ];
        $this->notifWaRejectPbSGM($dataWa);
        /** LOG */
        addLog('Pengajuan Surat Izin Meninggalkan Pekerjaan Ditolak oleh GA', 'Permintaan Surat Izin Meninggalkan Pekerjaan Ditolak');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_2") {

        $id_sp = $this->input->post('id');
        $data['status'] = 7;
        $data['ttd_2'] = 2;
        $this->md_surat_part_two->updateSgm($id_sp, $data);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Surat Izin Meninggalkan Pekerjaan',
          'id'       => $id_sp,
          'idPenolak'     => 69,
          'namaPenolak'   => '*HR and Legal*'
        ];
        $this->notifWaRejectPbSGM($dataWa);

        /** LOG */
        addLog('Pengajuan Surat Izin Meninggalkan Pekerjaan Ditolak oleh HR', 'Permintaan Surat Izin Meninggalkan Pekerjaan Ditolak');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    } else if ($param1 == "cuti_sgm") {
      if ($param2 == "ttd_1") {


        $id_sp = $this->input->post('id');
        $data['status'] = 6;
        $data['ttd_1'] = 2;
        $this->_simpanTahapCuti('cuti_sgm', $param2, $id_sp, $data);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Cuti Tahunan',
          'id'       => $id_sp,
          'idPenolak'     => GA_USER_ID,
          'namaPenolak'   => '*General Affair*'
        ];
        $this->notifWaRejectPbSGM($dataWa);
        /** LOG */
        addLog('Pengajuan Cuti Tahunan Ditolak oleh GA', 'Permintaan Cuti Tahunan Ditolak');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      } elseif ($param2 == "ttd_2") {

        $id_sp = $this->input->post('id');
        $data['status'] = 7;
        $data['ttd_2'] = 2;
        $this->_simpanTahapCuti('cuti_sgm', $param2, $id_sp, $data);

        //send notif wa
        $dataWa = [
          'namaSurat'     => 'Cuti Tahunan',
          'id'       => $id_sp,
          'idPenolak'     => 69,
          'namaPenolak'   => '*HR and Legal*'
        ];
        $this->notifWaRejectPbSGM($dataWa);

        /** LOG */
        addLog('Pengajuan Cuti Tahunan oleh HR', 'Permintaan Cuti Tahunan Ditolak');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
      }
    }
  }


  /**
   * Hentikan request jika user bukan penyetuju tahap ini atau belum gilirannya.
   */
  private function _cekGiliranCuti($jenis, $level)
  {
    $isSgm = ($jenis === 'cuti_sgm');
    $id    = (int)$this->input->post('id');
    $rows  = $isSgm ? $this->md_surat_part_two->getAllById($id) : $this->md_surat_part_two->getCutiById($id);
    if (empty($rows)) {
      ajaxReturnDie('error', 'Data pengajuan cuti tidak ditemukan.');
    }

    $cek = Md_surat_part_two::cekTahapCuti($rows[0]->status, $level, sessPenggunaId(), $isSgm);
    if (!$cek['allowed']) {
      ajaxReturnDie('error', $cek['message']);
    }
  }

  /**
   * Simpan hasil persetujuan. Hanya berhasil sekali per tahap, sehingga klik ganda tidak diproses dua kali.
   */
  private function _simpanTahapCuti($jenis, $level, $id, $data)
  {
    if (!$this->md_surat_part_two->simpanTahapCuti((int)$id, $level, $data, $jenis === 'cuti_sgm')) {
      ajaxReturnDie('error', 'Pengajuan ini baru saja diproses. Muat ulang halaman untuk melihat status terbarunya.');
    }
  }

  /**
   * Catat cuti ke tabel absensi, satu baris per tanggal. Tanggal yang sudah tercatat dilewati.
   */
  private function _catatAbsensiCuti($idPengaju, $tglAwal, $tglAkhir, $keterangan, $jenisIzin, $lampiran)
  {
    $jam = date('H:i:s');
    for ($tgl = $tglAwal; strtotime($tgl) <= strtotime($tglAkhir); $tgl = date('Y-m-d', strtotime('+1 day', strtotime($tgl)))) {
      $sudahAda = $this->db->where('pengguna_id', $idPengaju)
        ->where('type_absen', 'izin')
        ->where('status_absen', $jenisIzin)
        ->where('data_created >=', $tgl . ' 00:00:00')
        ->where('data_created <=', $tgl . ' 23:59:59')
        ->count_all_results('absensi');
      if ($sudahAda > 0) {
        continue;
      }

      $this->md_absensi->add([
        'pengguna_id'     => $idPengaju,
        'waktu_absen'     => $jam,
        'type_absen'      => 'izin',
        'keterangan'      => $keterangan,
        'approval'        => 'tolak',
        'tanpa_tunjangan' => 1,
        'data_created'    => $tgl,
        'status_absen'    => $jenisIzin,
        'file_pendukung'  => $lampiran
      ]);
    }
  }

  //DELETE
  public function delete($id)
  {
    grantAccessFor('all');

    //$status = $this->input->post('status', TRUE);

    $data = [
      'status' => "5",
    ];


    $this->md_surat_part_two->updateSijk($id, $data);

    addLog('Menghapus Surat Izin', 'Menghapus Surat Izin  ');
    ajaxReturnDie('success', 'Surat Izin berhasil dihapus', 'reload_table');
  }

  public function deleteCuti($id)
  {
    // Aturan hak akses dan statusnya sama dengan pembatalan
    $this->batalCuti($id);
  }

  public function batalCuti($id = null)
  {
    grantAccessFor('all');

    if (empty($id)) {
      $id = $this->input->post('id', TRUE);
    }

    if (empty($id)) {
      ajaxReturnDie('error', 'ID Pengajuan Cuti tidak valid');
    }

    if (strlen($id) > 10 && !is_numeric($id)) {
      $decId = decrypt($id);
      if ($decId) {
        $id = $decId;
      }
    }

    $cuti = $this->md_surat_part_two->getCutiById($id);
    if (empty($cuti)) {
      ajaxReturnDie('error', 'Data pengajuan cuti tidak ditemukan');
    }

    $idPengaju = !empty($cuti[0]->idPengaju) ? $cuti[0]->idPengaju : (!empty($cuti[0]->id_pengaju) ? $cuti[0]->id_pengaju : null);
    $currentStatus = $cuti[0]->status;

    if (sessPenggunaId() != $idPengaju && !isAdmin()) {
      ajaxReturnDie('error', 'Anda tidak memiliki hak akses untuk membatalkan pengajuan cuti ini');
    }

    if ($currentStatus == '3' && !isAdmin()) {
      ajaxReturnDie('error', 'Pengajuan cuti yang sudah disetujui final oleh General Manager tidak dapat dibatalkan');
    }

    if ($currentStatus == '4') {
      ajaxReturnDie('error', 'Pengajuan cuti ini sudah ditolak');
    }

    if ($currentStatus == '5') {
      ajaxReturnDie('error', 'Pengajuan cuti ini sudah dibatalkan sebelumnya');
    }

    // Hapus data absensi yang sudah terlanjur di-insert jika cuti ini sebelumnya sudah disetujui
    if (!empty($idPengaju) && !empty($cuti[0]->tgl_awal) && !empty($cuti[0]->tgl_akhir)) {
      $this->db->where('pengguna_id', $idPengaju)
        ->where('type_absen', 'izin')
        ->where('data_created >=', date('Y-m-d 00:00:00', strtotime($cuti[0]->tgl_awal)))
        ->where('data_created <=', date('Y-m-d 23:59:59', strtotime($cuti[0]->tgl_akhir)))
        ->delete('absensi');
    }

    $data = [
      'status' => '5',
    ];

    $this->md_surat_part_two->updateCuti($id, $data);

    addLog('Batal Pengajuan Cuti', 'Membatalkan pengajuan cuti tahunan: ' . $cuti[0]->kode_cuti);
    ajaxReturnDie('success', 'Pengajuan cuti tahunan berhasil dibatalkan', 'reload_table');
  }

  public function batalCutiSgm($id = null)
  {
    grantAccessFor('all');

    if (empty($id)) {
      $id = $this->input->post('id', TRUE);
    }

    if (empty($id)) {
      ajaxReturnDie('error', 'ID Pengajuan Cuti SGM tidak valid');
    }

    if (strlen($id) > 10 && !is_numeric($id)) {
      $decId = decrypt($id);
      if ($decId) {
        $id = $decId;
      }
    }

    $cuti = $this->md_surat_part_two->getAllById($id);
    if (empty($cuti)) {
      ajaxReturnDie('error', 'Data pengajuan cuti SGM tidak ditemukan');
    }

    $idPengaju = !empty($cuti[0]->idPengaju) ? $cuti[0]->idPengaju : (!empty($cuti[0]->id_pengaju) ? $cuti[0]->id_pengaju : null);
    $currentStatus = $cuti[0]->status;

    if (sessPenggunaId() != $idPengaju && !isAdmin()) {
      ajaxReturnDie('error', 'Anda tidak memiliki hak akses untuk membatalkan pengajuan cuti ini');
    }

    if ($currentStatus == '3' && !isAdmin()) {
      ajaxReturnDie('error', 'Pengajuan cuti yang sudah disetujui final tidak dapat dibatalkan');
    }

    if ($currentStatus == '5') {
      ajaxReturnDie('error', 'Pengajuan cuti ini sudah dibatalkan sebelumnya');
    }

    // Hapus data absensi yang sudah terlanjur di-insert jika cuti ini sebelumnya sudah disetujui
    if (!empty($idPengaju) && !empty($cuti[0]->tgl_awal) && !empty($cuti[0]->tgl_akhir)) {
      $this->db->where('pengguna_id', $idPengaju)
        ->where('type_absen', 'izin')
        ->where('data_created >=', date('Y-m-d 00:00:00', strtotime($cuti[0]->tgl_awal)))
        ->where('data_created <=', date('Y-m-d 23:59:59', strtotime($cuti[0]->tgl_akhir)))
        ->delete('absensi');
    }

    $data = [
      'status' => '5',
    ];

    $this->md_surat_part_two->updateSgm($id, $data);

    addLog('Batal Pengajuan Cuti SGM', 'Membatalkan pengajuan cuti SGM: ' . $cuti[0]->kode);
    ajaxReturnDie('success', 'Pengajuan cuti SGM berhasil dibatalkan', 'reload_table');
  }

  public function deleteBa($id)
  {
    grantAccessFor('all');

    $data = [
      'status' => "5",
    ];

    $this->md_surat_part_two->updateBeritaAcara($id, $data);

    addLog('Menghapus Berita Acara', 'Menghapus Berita Acara ID: ' . $id);
    ajaxReturnDie('success', 'Berita Acara berhasil dihapus', 'reload_table');
  }


    

    

//-------------------------------------------------------------------------------------------------------------------------------------------------------------------
// Calendar Cuti API ------------------------------------------------------------------------------------------------------------------------------------------------
//-------------------------------------------------------------------------------------------------------------------------------------------------------------------

  /**
   * Get calendar events for Cuti Tahunan
   * Endpoint: surat_part_two/getCalendarCuti
   * @return JSON
   */
  public function getCalendarCuti()
  {
    grantAccessFor('all');

    try {
      $year = $this->input->get('year') ? intval($this->input->get('year')) : intval(date('Y'));
      $month = $this->input->get('month') ? intval($this->input->get('month')) : 0;

      $events = $this->md_surat_part_two->getCutiForCalendar($year, $month);

      header('Content-Type: application/json');
      echo json_encode($events);
    } catch (Exception $e) {
      header('Content-Type: application/json');
      http_response_code(500);
      echo json_encode(array('error' => $e->getMessage()));
    }
  }

  //-------------------------------------------------------------------------------------------------------------------------------------------------------------------
  // pagination -------------------------------------------------------------------------------------------------------------------------------------------------------
  //-------------------------------------------------------------------------------------------------------------------------------------------------------------------

  public function pagination($param = "", $param2 = "")
  {
    grantAccessFor('all');
    if ($param == 'permintaan_izin_jam_kerja') {
      //$dt    = $this->md_surat_list->getAllMygc(sessPenggunaId());
      $dt     = $this->md_surat_part_two->getAllSIJKbyID(sessPenggunaId());
      $start = $this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode_fpp  = '<a href="surat_part_two/show/detail/izin_jam_kerja/' . $row->idGc . '">' . $row->kode_ijk . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';




        if ($row->status == "0") {
          $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Affair</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh HR & Legal</span>';
        } else if ($row->status == "3") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Manager</span>';
        } else {
          $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
        }

        $mulai = $row->jam_mulai;
        $akhir = $row->jam_akhir;

        $pukul = $mulai . ' s/d ' . $akhir;

        $li_btn   = '
                <div class="btn-group" role="group" aria-label="First group">
                    ' . ($row->status == '17' ? '<a href="surat/show/edit/penawaran/' . $row->idGc . '" class="btn btn-sm btn-primary btn-edit"><i class="bx bx-pencil"></i></a>' : '') . ' &nbsp;
                    ' . ($row->status == '17' ? '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->idGc . '" data-object="surat_part_two/delete"><i class="bx bx-trash"></i></button>' : '') . '
                </div>';

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_fpp;
        $th[] = $row->pengaju;
        $th[] = $row->jabatan;
        $th[] = '<i class="fa fa-clock-o"></i> ' . date('d-M-Y', strtotime($row->tanggal));
        $th[] = $row->alasan;
        $th[] = $pukul;
        $th[] = $stat_surat;
        $th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'list_izin_jam_kerja') {
      //$dt    = $this->md_surat_list->getAllMygc(sessPenggunaId());
      $dt     = $this->md_surat_part_two->getAllSIJK();
      $start = $this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode_fpp  = '<a href="surat_part_two/show/detail/izin_jam_kerja/' . $row->idGc . '">' . $row->kode_ijk . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';




        if ($row->status == "0") {
          $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Affair</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh HR & Legal</span>';
        } else if ($row->status == "3") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Manager</span>';
        } else {
          $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
        }

        $mulai = $row->jam_mulai;
        $akhir = $row->jam_akhir;

        $pukul = $mulai . ' s/d ' . $akhir;

        $li_btn   = '
            <div class="btn-group" role="group" aria-label="First group">
                ' . ($row->status == '17' ? '<a href="surat/show/edit/penawaran/' . $row->idGc . '" class="btn btn-sm btn-primary btn-edit"><i class="bx bx-pencil"></i></a>' : '') . ' &nbsp;
                ' . ($row->status == '17' ? '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->idGc . '" data-object="surat_part_two/delete"><i class="bx bx-trash"></i></button>' : '') . '
                ' . (isAdmin() ? '<a href="javascript:void(0)" onclick="openAdminEditModal(\'sijk\', \'' . encrypt($row->idGc) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>' : '') . '
            </div>';

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_fpp;
        $th[] = $row->pengaju;
        $th[] = $row->jabatan;
        $th[] = '<i class="fa fa-clock-o"></i> ' . date('d-M-Y', strtotime($row->tanggal));
        $th[] = $row->alasan;
        $th[] = $pukul;
        $th[] = $stat_surat;
        $th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'permintaan_izin_meninggalkan') {
      //$dt    = $this->md_surat_list->getAllMygc(sessPenggunaId());
      $dt     = $this->md_surat_part_two->getAllSIMPbyID(sessPenggunaId());
      $start = $this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode_fpp  = '<a href="surat_part_two/show/detail/izin_meninggalkan/' . $row->idGc . '">' . $row->kode_ijk . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';




        if ($row->status == "0") {
          $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Affair</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh HR & Legal</span>';
        } else if ($row->status == "3") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Manager</span>';
        } else {
          $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
        }

        $mulai = date('d-M-Y', strtotime($row->tgl_awal));
        $akhir = date('d-M-Y', strtotime($row->tgl_akhir));

        $pukul = $mulai . ' s/d ' . $akhir;

        $li_btn   = '
            <div class="btn-group" role="group" aria-label="First group">
                ' . ($row->status == '17' ? '<a href="surat/show/edit/penawaran/' . $row->idGc . '" class="btn btn-sm btn-primary btn-edit"><i class="bx bx-pencil"></i></a>' : '') . ' &nbsp;
                ' . ($row->status == '17' ? '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->idGc . '" data-object="surat_part_two/delete"><i class="bx bx-trash"></i></button>' : '') . '
            </div>';

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_fpp;
        $th[] = $row->pengaju;
        $th[] = $row->jabatan;
        $th[] = $row->alasan;
        $th[] = $pukul;
        $th[] = $row->total;
        $th[] = $stat_surat;
        $th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'list_izin_meninggalkan') {
      //$dt    = $this->md_surat_list->getAllMygc(sessPenggunaId());
      $dt     = $this->md_surat_part_two->getAllSIMP();
      $start = $this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode_fpp  = '<a href="surat_part_two/show/detail/izin_meninggalkan/' . $row->idGc . '">' . $row->kode_ijk . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';




        if ($row->status == "0") {
          $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Affair</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh HR & Legal</span>';
        } else if ($row->status == "3") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Manager</span>';
        } else {
          $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
        }

        $mulai = date('d-M-Y', strtotime($row->tgl_awal));
        $akhir = date('d-M-Y', strtotime($row->tgl_akhir));

        $pukul = $mulai . ' s/d ' . $akhir;

        $li_btn   = '
            <div class="btn-group" role="group" aria-label="First group">
                ' . ($row->status == '17' ? '<a href="surat/show/edit/penawaran/' . $row->idGc . '" class="btn btn-sm btn-primary btn-edit"><i class="bx bx-pencil"></i></a>' : '') . ' &nbsp;
                ' . ($row->status == '17' ? '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->idGc . '" data-object="surat_part_two/delete"><i class="bx bx-trash"></i></button>' : '') . '
                ' . (isAdmin() ? '<a href="javascript:void(0)" onclick="openAdminEditModal(\'simp\', \'' . encrypt($row->idGc) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>' : '') . '
            </div>';

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_fpp;
        $th[] = $row->pengaju;
        $th[] = $row->jabatan;
        $th[] = $row->alasan;
        $th[] = $pukul;
        $th[] = $row->total;
        $th[] = $stat_surat;
        $th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'permintaan_cuti') {
      //$dt    = $this->md_surat_list->getAllMygc(sessPenggunaId());
      $dt     = $this->md_surat_part_two->getAllCUTIbyID(sessPenggunaId());
      $cooldownMap = getWaResendCooldownMapFromRows('cuti', $dt['data'], 'idGc', 3600);
      $start = $this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode_fpp  = '<a href="surat_part_two/show/detail/cuti/' . $row->idGc . '">' . $row->kode_cuti . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';




        if ($row->status == "0") {
          $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Affair</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh HR & Legal</span>';
        } else if ($row->status == "3") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Manager</span>';
        } else {
          $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
        }

        $mulai = date('d-M-Y', strtotime($row->tgl_awal));
        $akhir = date('d-M-Y', strtotime($row->tgl_akhir));

        $pukul = $mulai . ' s/d ' . $akhir;

        $cooldownLeft = isset($cooldownMap[(int)$row->idGc]) ? $cooldownMap[(int)$row->idGc] : 0;
        $li_btn = $this->_buildCutiActionButtons($row, false, false, 'btn-batal-cuti', '', $cooldownLeft);

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_fpp;
        $th[] = $row->pengaju;
        $th[] = $row->jabatan;
        $th[] = $row->alasan;
        $th[] = $pukul;
        $th[] = $row->total;
        $th[] = $stat_surat;
        $th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'list_cuti') {
      //$dt    = $this->md_surat_list->getAllMygc(sessPenggunaId());
      $dt     = $this->md_surat_part_two->getAllCUTI();
      $cooldownMap = getWaResendCooldownMapFromRows('cuti', $dt['data'], 'idGc', 3600);
      $backupMap = $this->md_surat_part_two->getBackupCuti(array_column($dt['data'], 'idGc'));
      $start = $this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode_fpp  = '<a href="surat_part_two/show/detail/cuti/' . $row->idGc . '">' . $row->kode_cuti . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';




        if ($row->status == "0") {
          $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Affair</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh HR & Legal</span>';
        } else if ($row->status == "3") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Manager</span>';
        } else {
          $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
        }

        $mulai = date('d-M-Y', strtotime($row->tgl_awal));
        $akhir = date('d-M-Y', strtotime($row->tgl_akhir));

        $pukul = $mulai . ' s/d ' . $akhir;

        $cooldownLeft = isset($cooldownMap[(int)$row->idGc]) ? $cooldownMap[(int)$row->idGc] : 0;
        $li_btn = $this->_buildCutiActionButtons($row, false, true, 'btn-batal-cuti', '', $cooldownLeft);

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_fpp;
        $th[] = $row->pengaju;
        $th[] = $row->jabatan;
        $th[] = $row->alasan;
        $th[] = $pukul;
        $th[] = $row->total;
        $th[] = $stat_surat;
        $backup = array_map(function ($b) {
          return '<div class="mb-1">' . htmlspecialchars($b->nama) . '<br><span class="badge badge-' . ($b->disetujui ? 'success">Bersedia' : 'warning">Menunggu') . '</span></div>';
        }, $backupMap[(int)$row->idGc] ?? []);
        $th[] = $backup ? implode('', $backup) : '-';
        $th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'list_cuti') {
      //$dt    = $this->md_surat_list->getAllMygc(sessPenggunaId());
      $dt     = $this->md_surat_part_two->getAllCUTI();
      $start = $this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode_fpp  = '<a href="surat_part_two/show/detail/cuti/' . $row->idGc . '">' . $row->kode_cuti . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';




        if ($row->status == "0") {
          $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Affair</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh HR & Legal</span>';
        } else if ($row->status == "3") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Manager</span>';
        } else {
          $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
        }

        $mulai = date('d-M-Y', strtotime($row->tgl_awal));
        $akhir = date('d-M-Y', strtotime($row->tgl_akhir));

        $pukul = $mulai . ' s/d ' . $akhir;

        $btnBatal = '';
        if ($row->status != '3' && $row->status != '5' && (isAdmin() || (isset($row->idPengaju) && $row->idPengaju == sessPenggunaId()))) {
          $btnBatal = '<button type="button" class="btn btn-sm btn-danger btn-batal-cuti" title="Batalkan Pengajuan Cuti" data-id="' . $row->idGc . '" data-kode="' . $row->kode_cuti . '"><i class="fas fa-ban"></i> Batal</button>';
        }

        $li_btn   = '
            <div class="btn-group" role="group" aria-label="Aksi">
                <a href="surat_part_two/show/detail/cuti/' . $row->idGc . '" class="btn btn-sm btn-info" title="Lihat Detail"><i class="fas fa-eye"></i> Detail</a> &nbsp;
                ' . (isAdmin() ? '<a href="javascript:void(0)" onclick="openAdminEditModal(\'cuti\', \'' . encrypt($row->idGc) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a> &nbsp;' : '') . '
                ' . $btnBatal . '
            </div>';

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_fpp;
        $th[] = $row->pengaju;
        $th[] = $row->jabatan;
        $th[] = $row->alasan;
        $th[] = $pukul;
        $th[] = $row->total;
        $th[] = $stat_surat;
        $th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'list_ba') {
      $this->_autoNotifyBobBa728(null, false);
      if (sessPenggunaId() == '1' || sessPenggunaId() == '23' || sessPenggunaId() == '33' || isGa()) {
        $dt     = $this->md_surat_part_two->getAllBA();
      } elseif (sessPenggunaId() == '54') {
        $dt     = $this->md_surat_part_two->getBADirbySet();
      } else {
        $dt     = $this->md_surat_part_two->getBAbySet(sessPenggunaId());
      }
      $cooldownMap = getWaResendCooldownMapFromRows('ba', $dt['data'], 'idGc', 3600);
      $start = (int)$this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode_ba  = '<a href="surat_part_two/show/detail/ba/' . $row->idGc . '" class="font-weight-bold text-primary" title="Buka Detail Berita Acara">' . $row->kode_ba . '</a>';

        $namaDiketahuiDisplay = !empty($row->nama_diketahui) ? $row->nama_diketahui : ($row->nama_diketahui2 ?? '');
        if ((int)($row->id_diketahui ?? 0) === 58) {
          $namaDiketahuiDisplay = GA_USER_NAME;
        }
        if ($row->status == "0") {
          $stat_surat = '<span class="badge-status-modern status-baru"><i class="fas fa-clock"></i> Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge-status-modern status-acc"><i class="fas fa-user-check"></i> Mengetahui: ' . htmlspecialchars((string)($namaDiketahuiDisplay ?: '-'), ENT_QUOTES, 'UTF-8') . '</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge-status-modern status-acc"><i class="fas fa-check-double"></i> Menyetujui: ' . htmlspecialchars((string)($row->nama_disetujui ?? '-'), ENT_QUOTES, 'UTF-8') . '</span>';
        } else if ($row->status == "3") {
          $stat_surat = '<span class="badge-status-modern status-dir"><i class="fas fa-award"></i> Disetujui Director</span>';
        } else {
          $stat_surat = '<span class="badge-status-modern status-reject"><i class="fas fa-times-circle"></i> Ditolak</span>';
        }

        $tgl_aju = !empty($row->tanggal) ? date('d-M-Y', strtotime($row->tanggal)) : '-';

        $diketahui = $namaDiketahuiDisplay;
        if (!empty($row->nama_diketahui) && !empty($row->nama_diketahui2)) {
          $diketahui = $namaDiketahuiDisplay . ' / ' . $row->nama_diketahui2;
        }

        if ($row->id_disetujui == "58") {
          $disetujui = GA_USER_NAME;
        } else {
          $disetujui = $row->nama_disetujui;
        }

        $cooldownLeft = isset($cooldownMap[(int)$row->idGc]) ? $cooldownMap[(int)$row->idGc] : 0;
        $baTarget = $this->_getBaResendTarget($row);
        $resendBtn = '';
        if ($baTarget['can_resend']) {
          $resendUrl = base_url('surat_part_two/resend_wa_ba/' . encrypt($row->idGc));
          $resendBtn = buildWaResendButton($resendUrl, $baTarget['recipient'], $cooldownLeft);
        }

        $li_btn   = '
            <div class="ba-action-group">
                <a href="surat_part_two/show/detail/ba/' . $row->idGc . '" class="btn btn-sm btn-info" title="Lihat Detail"><i class="fas fa-eye"></i> Detail</a>
                ' . $resendBtn . '
                ' . ($row->status == '17' ? '<a href="surat/show/edit/penawaran/' . $row->idGc . '" class="btn btn-sm btn-warning" title="Edit"><i class="fas fa-pencil-alt"></i> Edit</a>' : '') . '
                ' . ($row->status == '17' ? '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->idGc . '" data-object="surat_part_two/deleteCuti"><i class="fas fa-trash"></i> Hapus</button>' : '') . '
                ' . (isAdmin() ? '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data (Admin)" data-id="' . $row->idGc . '" data-object="surat_part_two/deleteBa"><i class="fas fa-trash"></i> Hapus</button>' : '') . '
            </div>';

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_ba;
        $th[] = '<span class="font-weight-bold text-dark">' . ($row->pengaju ?? '-') . '</span>';
        $th[] = '<span class="text-secondary">' . ($row->jabatan ?? '-') . '</span>';
        $th[] = '<span class="text-nowrap font-weight-500">' . $tgl_aju . '</span>';
        $th[] = $diketahui ? $diketahui : '-';
        $th[] = $disetujui ? $disetujui : '-';
        $th[] = $stat_surat;
        $th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) {
        @ob_end_clean();
      }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'permintaan_ba') {
      //$dt    = $this->md_surat_list->getAllMygc(sessPenggunaId());
      $dt     = $this->md_surat_part_two->getBAbyID(sessPenggunaId());
      $cooldownMap = getWaResendCooldownMapFromRows('ba', $dt['data'], 'idGc', 3600);
      $start = (int)$this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode_ba  = '<a href="surat_part_two/show/detail/ba/' . $row->idGc . '" class="font-weight-bold text-primary" title="Buka Detail Berita Acara">' . $row->kode_ba . '</a>';

        $namaDiketahuiDisplay = !empty($row->nama_diketahui) ? $row->nama_diketahui : ($row->nama_diketahui2 ?? '');
        if ((int)($row->id_diketahui ?? 0) === 58) {
          $namaDiketahuiDisplay = GA_USER_NAME;
        }
        if ($row->status == "0") {
          $stat_surat = '<span class="badge-status-modern status-baru"><i class="fas fa-clock"></i> Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge-status-modern status-acc"><i class="fas fa-user-check"></i> Mengetahui: ' . htmlspecialchars((string)($namaDiketahuiDisplay ?: '-'), ENT_QUOTES, 'UTF-8') . '</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge-status-modern status-acc"><i class="fas fa-check-double"></i> Menyetujui: ' . htmlspecialchars((string)($row->nama_disetujui ?? '-'), ENT_QUOTES, 'UTF-8') . '</span>';
        } else if ($row->status == "3") {
          $stat_surat = '<span class="badge-status-modern status-dir"><i class="fas fa-award"></i> Disetujui Director</span>';
        } else {
          $stat_surat = '<span class="badge-status-modern status-reject"><i class="fas fa-times-circle"></i> Ditolak</span>';
        }

        $tgl_aju = !empty($row->tanggal) ? date('d-M-Y', strtotime($row->tanggal)) : '-';

        $diketahui = $namaDiketahuiDisplay;
        if (!empty($row->nama_diketahui) && !empty($row->nama_diketahui2)) {
          $diketahui = $namaDiketahuiDisplay . ' / ' . $row->nama_diketahui2;
        }

        if ($row->id_disetujui == 58) {
          $disetujui = GA_USER_NAME;
        } else {
          $disetujui = $row->nama_disetujui;
        }

        $cooldownLeft = isset($cooldownMap[(int)$row->idGc]) ? $cooldownMap[(int)$row->idGc] : 0;
        $baTarget = $this->_getBaResendTarget($row);
        $resendBtn = '';
        if ($baTarget['can_resend']) {
          $resendUrl = base_url('surat_part_two/resend_wa_ba/' . encrypt($row->idGc));
          $resendBtn = buildWaResendButton($resendUrl, $baTarget['recipient'], $cooldownLeft);
        }

        $li_btn   = '
            <div class="ba-action-group">
                <a href="surat_part_two/show/detail/ba/' . $row->idGc . '" class="btn btn-sm btn-info" title="Lihat Detail"><i class="fas fa-eye"></i> Detail</a>
                ' . $resendBtn . '
                <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->idGc . '" data-object="surat_part_two/deleteBa"><i class="fas fa-trash"></i> Hapus</button>
            </div>';

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_ba;
        $th[] = '<span class="font-weight-bold text-dark">' . ($row->pengaju ?? '-') . '</span>';
        $th[] = '<span class="text-secondary">' . ($row->jabatan ?? '-') . '</span>';
        $th[] = '<span class="text-nowrap font-weight-500">' . $tgl_aju . '</span>';
        $th[] = $diketahui ? $diketahui : '-';
        $th[] = $disetujui ? $disetujui : '-';
        $th[] = $stat_surat;
        $th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) {
        @ob_end_clean();
      }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'paklaring') {
      $dt     = $this->md_surat_part_two->getAllPaklaring();
      $start = $this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode  = '<a href="surat_part_two/show/detail/paklaring/' . $row->idGc . '">' . $row->kode . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';




        if ($row->status == "0") {
          $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Manager</span>';
        } else {
          $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
        }

        $tgl_masuk = date('d-M-Y', strtotime($row->tgl_masuk));
        $tgl_keluar = date('d-M-Y', strtotime($row->tgl_keluar));


        $th = array();
        $th[] = ++$start;
        $th[] = $kode;
        $th[] = $row->pegawai;
        $th[] = $row->jabatan;
        $th[] = $tgl_masuk;
        $th[] = $tgl_keluar;
        $th[] = $stat_surat;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'meetingroom') {

      if (sessPenggunaId() == '1' || sessPenggunaId() == '23' || sessPenggunaId() == '33' || in_array((string)sessPenggunaId(), ['58', (string)GA_USER_ID]) || sessPenggunaId() == '69' || sessPenggunaId() == '744') {
        $dt     = $this->md_surat_part_two->getAllMeeting();
      } else {
        $dt     = $this->md_surat_part_two->getAllMeetingBy(sessPenggunaId());
      }

      $start = $this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode  = '<a href="surat_part_two/show/detail/meetingroom/' . $row->idGc . '">' . $row->kode . '</a>';
        $aksi = '';
        if (isAdmin()) {
          $aksi = '<a href="javascript:void(0)" onclick="openAdminEditModal(\'meetingroom\', \'' . encrypt($row->idGc) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>';
        }
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';




        if ($row->status == "0") {
          $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Affair</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh HR & Legal Officer</span>';
        } else {
          $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
        }

        $tgl_pengajuan = date('d-M-Y', strtotime($row->tgl_pengajuan));


        $th = array();
        $th[] = ++$start;
        $th[] = $kode;
        $th[] = $row->perihal;
        $th[] = $tgl_pengajuan;
        $th[] = $row->nama;
        $th[] = $stat_surat;
        $th[] = $aksi;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'permintaan_izin_jam_kerja_sgm') {
      //$dt    = $this->md_surat_list->getAllMygc(sessPenggunaId());
      $dt     = $this->md_surat_part_two->getAllSIJKSGMbyID(sessPenggunaId());
      $start = $this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode_fpp  = '<a href="surat_part_two/show/detail/izin_jam_kerja_sgm/' . $row->idGc . '">' . $row->kode . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';




        if ($row->status == "0") {
          $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Affair</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh HR & Legal</span>';
        } else {
          $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
        }

        $mulai = $row->jam_mulai;
        $akhir = $row->jam_akhir;

        $pukul = $mulai . ' s/d ' . $akhir;

        $li_btn   = '
                <div class="btn-group" role="group" aria-label="First group">
                    ' . ($row->status == '17' ? '<a href="surat/show/edit/penawaran/' . $row->idGc . '" class="btn btn-sm btn-primary btn-edit"><i class="bx bx-pencil"></i></a>' : '') . ' &nbsp;
                    ' . ($row->status == '17' ? '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->idGc . '" data-object="surat_part_two/delete"><i class="bx bx-trash"></i></button>' : '') . '
                </div>';

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_fpp;
        $th[] = $row->pengaju;
        $th[] = $row->jabatan;
        $th[] = '<i class="fa fa-clock-o"></i> ' . date('d-M-Y', strtotime($row->tgl_awal));
        $th[] = $row->alasan;
        $th[] = $pukul;
        $th[] = $stat_surat;
        $th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'list_izin_jam_kerja_sgm') {
      //$dt    = $this->md_surat_list->getAllMygc(sessPenggunaId());
      $dt     = $this->md_surat_part_two->getAllSIJKSGM();
      $start = $this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode_fpp  = '<a href="surat_part_two/show/detail/izin_jam_kerja_sgm/' . $row->idGc . '">' . $row->kode . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';




        if ($row->status == "0") {
          $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Affair</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh HR & Legal</span>';
        } else {
          $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
        }

        $mulai = $row->jam_mulai;
        $akhir = $row->jam_akhir;

        $pukul = $mulai . ' s/d ' . $akhir;

        $li_btn   = '
            <div class="btn-group" role="group" aria-label="First group">
                ' . ($row->status == '17' ? '<a href="surat/show/edit/penawaran/' . $row->idGc . '" class="btn btn-sm btn-primary btn-edit"><i class="bx bx-pencil"></i></a>' : '') . ' &nbsp;
                ' . ($row->status == '17' ? '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->idGc . '" data-object="surat_part_two/delete"><i class="bx bx-trash"></i></button>' : '') . '
                ' . (isAdmin() ? '<a href="javascript:void(0)" onclick="openAdminEditModal(\'sijk_sgm\', \'' . encrypt($row->idGc) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>' : '') . '
            </div>';

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_fpp;
        $th[] = $row->pengaju;
        $th[] = $row->jabatan;
        $th[] = '<i class="fa fa-clock-o"></i> ' . date('d-M-Y', strtotime($row->tgl_awal));
        $th[] = $row->alasan;
        $th[] = $pukul;
        $th[] = $stat_surat;
        $th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'permintaan_izin_meninggalkan_sgm') {
      //$dt    = $this->md_surat_list->getAllMygc(sessPenggunaId());
      $dt     = $this->md_surat_part_two->getAllSimpSGMbyID(sessPenggunaId());
      $start = $this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode_fpp  = '<a href="surat_part_two/show/detail/izin_meninggalkan_sgm/' . $row->idGc . '">' . $row->kode . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';




        if ($row->status == "0") {
          $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Affair</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh HR & Legal</span>';
        } else {
          $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
        }

        $mulai = date('d-M-Y', strtotime($row->tgl_awal));
        $akhir = date('d-M-Y', strtotime($row->tgl_akhir));

        $pukul = $mulai . ' s/d ' . $akhir;

        $li_btn   = '
            <div class="btn-group" role="group" aria-label="First group">
                ' . ($row->status == '17' ? '<a href="surat/show/edit/penawaran/' . $row->idGc . '" class="btn btn-sm btn-primary btn-edit"><i class="bx bx-pencil"></i></a>' : '') . ' &nbsp;
                ' . ($row->status == '17' ? '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->idGc . '" data-object="surat_part_two/delete"><i class="bx bx-trash"></i></button>' : '') . '
            </div>';

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_fpp;
        $th[] = $row->pengaju;
        $th[] = $row->jabatan;
        $th[] = $row->alasan;
        $th[] = $pukul;
        $th[] = $row->total;
        $th[] = $stat_surat;
        $th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'list_izin_meninggalkan_sgm') {
      //$dt    = $this->md_surat_list->getAllMygc(sessPenggunaId());
      $dt     = $this->md_surat_part_two->getAllSimpSGM();
      $start = $this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode_fpp  = '<a href="surat_part_two/show/detail/izin_meninggalkan_sgm/' . $row->idGc . '">' . $row->kode . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';




        if ($row->status == "0") {
          $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Affair</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh HR & Legal</span>';
        } else {
          $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
        }

        $mulai = date('d-M-Y', strtotime($row->tgl_awal));
        $akhir = date('d-M-Y', strtotime($row->tgl_akhir));

        $pukul = $mulai . ' s/d ' . $akhir;

        $li_btn   = '
            <div class="btn-group" role="group" aria-label="First group">
                ' . ($row->status == '17' ? '<a href="surat/show/edit/penawaran/' . $row->idGc . '" class="btn btn-sm btn-primary btn-edit"><i class="bx bx-pencil"></i></a>' : '') . ' &nbsp;
                ' . ($row->status == '17' ? '<button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->idGc . '" data-object="surat_part_two/delete"><i class="bx bx-trash"></i></button>' : '') . '
                ' . (isAdmin() ? '<a href="javascript:void(0)" onclick="openAdminEditModal(\'simp_sgm\', \'' . encrypt($row->idGc) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>' : '') . '
            </div>';

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_fpp;
        $th[] = $row->pengaju;
        $th[] = $row->jabatan;
        $th[] = $row->alasan;
        $th[] = $pukul;
        $th[] = $row->total;
        $th[] = $stat_surat;
        $th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'permintaan_cuti_sgm') {
      //$dt    = $this->md_surat_list->getAllMygc(sessPenggunaId());
      $dt     = $this->md_surat_part_two->getAllCutiSGMbyID(sessPenggunaId());
      $cooldownMap = getWaResendCooldownMapFromRows('cuti_sgm', $dt['data'], 'idGc', 3600);
      $start = $this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode_fpp  = '<a href="surat_part_two/show/detail/cuti_sgm/' . $row->idGc . '">' . $row->kode . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';




        if ($row->status == "0") {
          $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Affair</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh HR & Legal</span>';
        } else {
          $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
        }

        $mulai = date('d-M-Y', strtotime($row->tgl_awal));
        $akhir = date('d-M-Y', strtotime($row->tgl_akhir));

        $pukul = $mulai . ' s/d ' . $akhir;

        $cooldownLeft = isset($cooldownMap[(int)$row->idGc]) ? $cooldownMap[(int)$row->idGc] : 0;
        $li_btn = $this->_buildCutiActionButtons($row, true, true, 'btn-batal-cuti-sgm', '', $cooldownLeft);

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_fpp;
        $th[] = $row->pengaju;
        $th[] = $row->jabatan;
        $th[] = $row->alasan;
        $th[] = $pukul;
        $th[] = $row->total;
        $th[] = $stat_surat;
        $th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    } else if ($param == 'list_cuti_sgm') {
      //$dt    = $this->md_surat_list->getAllMygc(sessPenggunaId());
      $dt     = $this->md_surat_part_two->getAllCutiSGM();
      $cooldownMap = getWaResendCooldownMapFromRows('cuti_sgm', $dt['data'], 'idGc', 3600);
      $start = $this->input->post('start');
      $data  = array();
      foreach ($dt['data'] as $row) {


        $kode_fpp  = '<a href="surat_part_two/show/detail/cuti_sgm/' . $row->idGc . '">' . $row->kode . '</a>';
        //$cetak		= '<a href="surat/print_page/gc/'.$row->idGc.'">print</a>';




        if ($row->status == "0") {
          $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
        } else if ($row->status == "1") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh General Affair</span>';
        } else if ($row->status == "2") {
          $stat_surat = '<span class="badge badge-ecommerce badge-info">Disetujui oleh HR & Legal</span>';
        } else {
          $stat_surat = '<span class="badge badge-ecommerce badge-danger">Ditolak</span>';
        }

        $mulai = date('d-M-Y', strtotime($row->tgl_awal));
        $akhir = date('d-M-Y', strtotime($row->tgl_akhir));

        $pukul = $mulai . ' s/d ' . $akhir;

        $allowBatal = ($row->status != '3' && $row->status != '5' && (isAdmin() || (isset($row->idPengaju) && $row->idPengaju == sessPenggunaId())));
        $adminEdit  = isAdmin() ? '<a href="javascript:void(0)" onclick="openAdminEditModal(\'cuti_sgm\', \'' . encrypt($row->idGc) . '\')" class="btn btn-sm btn-warning" title="Edit Data (Admin)"><i class="fas fa-pencil-alt text-dark"></i></a>' : '';
        $cooldownLeft = isset($cooldownMap[(int)$row->idGc]) ? $cooldownMap[(int)$row->idGc] : 0;
        $li_btn     = $this->_buildCutiActionButtons($row, true, $allowBatal, 'btn-batal-cuti-sgm', $adminEdit, $cooldownLeft);

        $th = array();
        $th[] = ++$start;
        $th[] = $kode_fpp;
        $th[] = $row->pengaju;
        $th[] = $row->jabatan;
        $th[] = $row->alasan;
        $th[] = $pukul;
        $th[] = $row->total;
        $th[] = $stat_surat;
        $th[] = $li_btn;
        $data[] = $th;
      }
      $dt['data'] = $data;
      while (ob_get_level() > 0) { @ob_end_clean(); }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($dt, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
      die;
    }
  }




  //-------------------------------------------------------------------------------------------------------------------------------------------------------------------
  // Notif Wa -------------------------------------------------------------------------------------------------------------------------------------------------------
  //-------------------------------------------------------------------------------------------------------------------------------------------------------------------    
  public function notifWaAddSurat($ulang, $detail)
  {
    //ambil data pengaju
    $ambilDataPengaju   = $this->md_pengguna->getById(sessPenggunaId());
    $namaPengaju    = $ambilDataPengaju[0]->nama;

    for ($i = 1; $i <= $ulang; $i++) {
      if ($i == 1) {
        $idpenerima = $detail['idPenerima1'];
      } else if ($i == 2) {
        $idpenerima = $detail['idPenerima2'];
      }

      $dataPenerima   = $this->md_pengguna->getById($idpenerima);
      //abaikan error
      error_reporting(E_ALL & ~E_NOTICE);
      ini_set('display_errors', 0);
      //
      $nope           = $dataPenerima[0]->no_hp;
      $dataWa = [
        'idPenerima'  => (int)$idpenerima,
        'namaSurat'   => $detail['namaSurat'],
        'noPenerima'   => $nope,
        'kodeSurat'   => $detail['kode'],
        'namaPengaju' => $namaPengaju,
        'perihal'     => urlencode($detail['perihal']),
        'link'        => !empty($detail['link']) ? $detail['link'] : '',
        'namaPenerima'   => urlencode($detail['penerima'])
      ];
      waSuratOpen($dataWa);
    }
  }


  public function notifWaAprovPb($ulang, $param, $detail)
  {
    //ambil data pengaju
    $ambilDataPengaju   = $this->md_surat_part_two->getSijkById($detail['id']);
    $namaPengaju        = $ambilDataPengaju[0]->pengaju;
    $kode               = $ambilDataPengaju[0]->kode_ijk;
    $perihal            = $ambilDataPengaju[0]->alasan;
    $idpengaju          = $ambilDataPengaju[0]->idPengaju;
    $tgl                = date('d-m-Y', strtotime($ambilDataPengaju[0]->tanggal));
    $mulai              = $ambilDataPengaju[0]->jam_mulai;
    $akhir              = $ambilDataPengaju[0]->jam_akhir;
    $total              = $ambilDataPengaju[0]->total;
    $tglmulai           = date('d-m-Y', strtotime($ambilDataPengaju[0]->tgl_awal));
    $tglakhir           = date('d-m-Y', strtotime($ambilDataPengaju[0]->tgl_akhir));

    //if($idpengaju == 1){
    //    $idpengaju == 63;
    //}

    //send notif wa
    for ($i = 1; $i <= $ulang; $i++) {
      if ($i == 1) {
        //id pengaju surat
        if ($param == 2) {
          $idpenerima = $idpengaju;
        } else {
          $idpenerima = $detail['idPenerima1'];
        }
      } else if ($i == 2) {
        //id ???
        $idpenerima = $detail['idPenerima2'];
      }

      $dataPenerima   = $this->md_pengguna->getById($idpenerima);
      $nope           = !empty($dataPenerima[0]->no_hp) ? $dataPenerima[0]->no_hp : '';
      $linkDetail     = 'surat_part_two/show/detail/izin_jam_kerja/' . $detail['id'];
      if (strpos(strtolower($detail['namaSurat']), 'meninggalkan') !== false) {
        $linkDetail   = 'surat_part_two/show/detail/izin_meninggalkan/' . $detail['id'];
      }
      $dataWa = [
        'idPenerima'    => (int)$idpenerima,
        'namaSurat'     => $detail['namaSurat'],
        'noPenerima'    => $nope,
        'kodeSurat'     => $kode,
        'namaPengaju'   => $namaPengaju,
        'namaPenerima'  => urlencode($detail['penerima']),
        'perihal'       => urlencode($perihal),
        'link'          => $linkDetail,
        'tanggal'       => $tgl,
        'mulai'         => $mulai,
        'akhir'         => $akhir,
        'total'         => $total,
        'tglmulai'      => $tglmulai,
        'tglakhir'      => $tglakhir,
        'ttd_sebelum1'  => urlencode($detail['ttd_sebelum1']),
        'ttd_sebelum2'  => urlencode($detail['ttd_sebelum2']),
        'ttd_sebelum3'  => urlencode($detail['ttd_sebelum3']),
        'ttd_sebelum4'  => ''
      ];

      if ($param == '1') {
        waSuratAprovOnProg($dataWa);
      } else if ($param == '2') {
        waSuratAprovAll($dataWa);
      } else if ($param == '3') {
        waSijkEngineer($dataWa);
      } else if ($param == '4') {
        waIzinCutiEngineer($dataWa);
      }
    }
  }






  public function notifWaRejectPb($detail)
  {
    //ambil data pengaju
    $ambilDataPengaju   = $this->md_surat_part_two->getSijkById($detail['id']);
    $namaPengaju        = $ambilDataPengaju[0]->pengaju;
    $kode               = $ambilDataPengaju[0]->kode_ijk;
    $perihal            = $ambilDataPengaju[0]->alasan;
    $idpengaju          = $ambilDataPengaju[0]->idPengaju;

    //ambil nomor
    $dataPenerima   = $this->md_pengguna->getById($idpengaju);
    $nope           = !empty($dataPenerima[0]->no_hp) ? $dataPenerima[0]->no_hp : '';
    $dataPenolak     = $this->md_pengguna->getById($detail['idPenolak']);
    $nopePenolak    = !empty($dataPenolak[0]->no_hp) ? $dataPenolak[0]->no_hp : '';

    $linkDetail = 'surat_part_two/show/detail/izin_jam_kerja/' . $detail['id'];
    if (strpos(strtolower($detail['namaSurat']), 'meninggalkan') !== false) {
      $linkDetail = 'surat_part_two/show/detail/izin_meninggalkan/' . $detail['id'];
    }

    //send notif wa
    $dataWa = [
      'idPenerima'  => (int)$idpengaju,
      'namaSurat'   => $detail['namaSurat'],
      'noPenerima'   => $nope,
      'kodeSurat'   => $kode,
      'namaPengaju'   => $namaPengaju,
      'perihal'     => urlencode($perihal),
      'link'        => $linkDetail,
      'namaPenolak'   => urlencode($detail['namaPenolak']),
      'noPenolak'   => $nopePenolak
    ];
    waSuratReject($dataWa);
  }


  public function notifWaAprovCuti($ulang, $param, $detail)
  {
    //ambil data pengaju
    $ambilDataPengaju   = $this->md_surat_part_two->getCutiById($detail['id']);
    $namaPengaju        = $ambilDataPengaju[0]->pengaju;
    $kode               = $ambilDataPengaju[0]->kode_cuti;
    $perihal            = $ambilDataPengaju[0]->alasan;
    $idpengaju          = $ambilDataPengaju[0]->idPengaju;
    $total              = $ambilDataPengaju[0]->total;
    $tglmulai           = date('d-m-Y', strtotime($ambilDataPengaju[0]->tgl_awal));
    $tglakhir           = date('d-m-Y', strtotime($ambilDataPengaju[0]->tgl_akhir));

    //send notif wa
    for ($i = 1; $i <= $ulang; $i++) {
      if ($i == 1) {
        //id pengaju surat
        if ($param == 2) {
          $idpenerima = $idpengaju;
        } else {
          $idpenerima = $detail['idPenerima1'];
        }
      } else if ($i == 2) {
        //id ???
        $idpenerima = $detail['idPenerima2'];
      }

      $dataPenerima   = $this->md_pengguna->getById($idpenerima);
      $nope           = !empty($dataPenerima[0]->no_hp) ? $dataPenerima[0]->no_hp : '';
      $dataWa = [
        'idPenerima'    => (int)$idpenerima,
        'namaSurat'     => $detail['namaSurat'],
        'noPenerima'    => $nope,
        'kodeSurat'     => $kode,
        'namaPengaju'   => $namaPengaju,
        'namaPenerima'  => urlencode($detail['penerima']),
        'perihal'       => urlencode($perihal),
        'link'          => 'surat_part_two/show/detail/cuti/' . $detail['id'],
        'total'         => $total,
        'tglmulai'      => $tglmulai,
        'tglakhir'      => $tglakhir,
        'ttd_sebelum1'  => urlencode($detail['ttd_sebelum1']),
        'ttd_sebelum2'  => urlencode($detail['ttd_sebelum2']),
        'ttd_sebelum3'  => urlencode($detail['ttd_sebelum3']),
        'ttd_sebelum4'  => ''
      ];

      if ($param == '1') {
        waSuratAprovOnProg($dataWa);
      } else if ($param == '2') {
        waSuratAprovAll($dataWa);
      } else if ($param == '3') {
        waSijkEngineer($dataWa);
      } else if ($param == '4') {
        waIzinCutiEngineer($dataWa);
      }
    }
  }


  public function notifWaRejectCuti($detail)
  {
    //ambil data pengaju
    $ambilDataPengaju   = $this->md_surat_part_two->getCutiById($detail['id']);
    $namaPengaju        = $ambilDataPengaju[0]->pengaju;
    $kode               = $ambilDataPengaju[0]->kode_cuti;
    $perihal            = $ambilDataPengaju[0]->alasan;
    $idpengaju          = $ambilDataPengaju[0]->idPengaju;

    //ambil nomor
    $dataPenerima   = $this->md_pengguna->getById($idpengaju);
    $nope           = !empty($dataPenerima[0]->no_hp) ? $dataPenerima[0]->no_hp : '';
    $dataPenolak     = $this->md_pengguna->getById($detail['idPenolak']);
    $nopePenolak    = !empty($dataPenolak[0]->no_hp) ? $dataPenolak[0]->no_hp : '';

    //send notif wa
    $dataWa = [
      'idPenerima'  => (int)$idpengaju,
      'namaSurat'   => $detail['namaSurat'],
      'noPenerima'   => $nope,
      'kodeSurat'   => $kode,
      'namaPengaju'   => $namaPengaju,
      'perihal'     => urlencode($perihal),
      'link'        => 'surat_part_two/show/detail/cuti/' . $detail['id'],
      'namaPenolak'   => urlencode($detail['namaPenolak']),
      'noPenolak'   => $nopePenolak
    ];
    waSuratReject($dataWa);
  }



  public function notifWaAprov($ulang, $param, $detail)
  {

    //send notif wa
    for ($i = 1; $i <= $ulang; $i++) {
      if ($i == 1) {

        $idpenerima = $detail['idPenerima1'];
      } else if ($i == 2) {

        $idpenerima = $detail['idPenerima2'];
      }

      $dataPenerima   = $this->md_pengguna->getById($idpenerima);
      $nope           = !empty($dataPenerima[0]->no_hp) ? $dataPenerima[0]->no_hp : '';
      $perihalBa      = !empty($detail['perihal']) ? $detail['perihal'] : (!empty($detail['kode']) ? $detail['kode'] : '');
      $dataWa = [
        'idPenerima'    => (int)$idpenerima,
        'namaSurat'     => $detail['namaSurat'],
        'noPenerima'    => $nope,
        'idBA'          => $detail['id'],
        'kodeSurat'     => $detail['kode'],
        'namaPengaju'   => $detail['pengaju'],
        'namaPenerima'  => urlencode((string)($detail['penerima'] ?? '')),
        'perihal'       => urlencode((string)$perihalBa),
        'link'          => isset($detail['link']) ? $detail['link'] : 'surat_part_two/show/detail/ba/' . $detail['id'],
        'ttd_sebelum1'  => urlencode((string)($detail['ttd_sebelum1'] ?? '')),
        'ttd_sebelum2'  => urlencode((string)($detail['ttd_sebelum2'] ?? '')),
        'ttd_sebelum3'  => urlencode((string)($detail['ttd_sebelum3'] ?? '')),
        'ttd_sebelum4'  => ''
      ];

      if ($param == '1') {
        waSuratAprovOnProg($dataWa);
      } else if ($param == '2') {
        waSuratAprovAll($dataWa);
      } else if ($param == '3') {
        waSuratAprovOnProgDir($dataWa);
      } else if ($param == '4') {
        waSuratAprovGABA($dataWa);
      }
    }
  }

  /**
   * Kirim notifikasi WA persetujuan Berita Acara 728 ke Bob Ariyos (ID 54)
   */
  public function _autoNotifyBobBa728($dataBa = null, $force = false)
  {
    if (empty($dataBa)) {
      $dataBa = $this->md_surat_part_two->getBeritaAcaraById(728);
    }
    if (empty($dataBa) || !isset($dataBa[0])) {
      return false;
    }
    $ba = $dataBa[0];

    if (!$this->db->field_exists('notif_bob_sent', 'surat_berita_acara')) {
      $this->db->query("ALTER TABLE `surat_berita_acara` ADD COLUMN `notif_bob_sent` INT(2) NOT NULL DEFAULT 0");
    }

    $chk = $this->db->select('notif_bob_sent')->where('id', 728)->get('surat_berita_acara')->row();
    if (!$force && $chk && (int)$chk->notif_bob_sent === 1) {
      return false;
    }

    // Cari nomor HP Bob Ariyos (ID 54 atau 69 atau nama Bob Ariyos)
    $bobRow = $this->db->select('pengguna_id, nama, no_hp')
      ->from('pengguna')
      ->where('no_hp IS NOT NULL', null, false)
      ->where("TRIM(no_hp) != ''", null, false)
      ->group_start()
        ->where_in('pengguna_id', [54, 69])
        ->or_like('nama', 'Bob Ariyos', 'both')
      ->group_end()
      ->order_by('FIELD(pengguna_id, 54, 69)', '', false)
      ->get()
      ->row();

    $bobId = $bobRow ? (int)$bobRow->pengguna_id : 54;
    $analisis = !empty($ba->analisis) ? strip_tags($ba->analisis) : $ba->kode_ba;

    $dataWa = [
      'id'             => 728,
      'idPenerima1'    => $bobId,
      'idPenerima2'    => '',
      'namaSurat'      => 'Berita Acara',
      'penerima'       => 'Bob Ariyos (Director)',
      'pengaju'        => $ba->pengaju ?: '-',
      'kode'           => $ba->kode_ba ?: 'BA-728',
      'perihal'        => $analisis,
      'link'           => 'surat_part_two/show/detail/ba/728',
      'ttd_sebelum1'   => !empty($ba->jabatan_diketahui) ? $ba->jabatan_diketahui : ($ba->nama_diketahui ?: ''),
      'ttd_sebelum2'   => !empty($ba->jabatan_disetujui) ? $ba->jabatan_disetujui : ($ba->nama_disetujui ?: 'Meilina Safitri'),
      'ttd_sebelum3'   => (!empty($ba->id_dir) && (int)$ba->id_dir !== 54) ? ($ba->nama_dir ?: 'Meilina Safitri') : ''
    ];

    $this->notifWaAprov(1, 3, $dataWa);
    $this->db->where('id', 728)->update('surat_berita_acara', ['notif_bob_sent' => 1]);
    return true;
  }

  public function kirim_notif_bob($id_ba = 728)
  {
    grantAccessFor('all');
    $ok = $this->_autoNotifyBobBa728(null, true);
    if ($ok) {
      ajaxReturnDie('success', 'Notifikasi WhatsApp berhasil dikirim ke Bob Ariyos.', TRUE);
    } else {
      ajaxReturnDie('error', 'Data Berita Acara tidak ditemukan.', FALSE);
    }
  }

  public function notifWaRejectBa($detail)
  {
    //ambil data pengaju
    $ambilDataPengaju   = $this->md_surat_part_two->getBeritaAcaraById($detail['id']);
    if (empty($ambilDataPengaju)) {
      return;
    }
    $namaPengaju        = $ambilDataPengaju[0]->pengaju;
    $kode               = $ambilDataPengaju[0]->kode_ba;
    $idpengaju          = $ambilDataPengaju[0]->idPengaju;

    //ambil nomor
    $dataPenerima   = $this->md_pengguna->getById($idpengaju);
    $nope           = !empty($dataPenerima[0]->no_hp) ? $dataPenerima[0]->no_hp : '';
    $dataPenolak    = $this->md_pengguna->getById($detail['idPenolak']);
    $nopePenolak    = !empty($dataPenolak[0]->no_hp) ? $dataPenolak[0]->no_hp : '';

    //send notif wa
    $dataWa = [
      'idPenerima'  => (int)$idpengaju,
      'namaSurat'   => $detail['namaSurat'],
      'noPenerima'   => $nope,
      'kodeSurat'   => $kode,
      'namaPengaju' => $namaPengaju,
      'link'        => 'surat_part_two/show/detail/ba/' . $detail['id'],
      'namaPenolak' => $detail['namaPenolak'],
      'noPenolak'   => $nopePenolak
    ];
    waSuratReject($dataWa);
  }


  public function notifWaRejectMR($detail)
  {
    //ambil data pengaju
    $ambilDataPengaju   = $this->md_surat_part_two->getMeetingById($detail['id']);
    $namaPengaju        = $ambilDataPengaju[0]->nama;
    $kode               = $ambilDataPengaju[0]->kode;
    $idpengaju          = $ambilDataPengaju[0]->idPengaju;

    //ambil nomor
    $dataPenerima   = $this->md_pengguna->getById($idpengaju);
    $nope           = $dataPenerima[0]->no_hp;
    $dataPenolak     = $this->md_pengguna->getById($detail['idPenolak']);
    $nopePenolak    = $dataPenolak[0]->no_hp;

    //send notif wa
    $dataWa = [
      'idPenerima'  => (int)$idpengaju,
      'namaSurat'   => $detail['namaSurat'],
      'noPenerima'   => $nope,
      'kodeSurat'   => $kode,
      'namaPengaju' => $namaPengaju,
      'link'        => 'surat_part_two/show/detail/meetingroom/' . $detail['id'],
      'namaPenolak' => $detail['namaPenolak'],
      'noPenolak'   => $nopePenolak
    ];
    waSuratReject($dataWa);
  }



  public function notifWaAprovPbSGM($ulang, $param, $detail)
  {
    //ambil data pengaju
    $ambilDataPengaju   = $this->md_surat_part_two->getAllById($detail['id']);
    $namaPengaju        = $ambilDataPengaju[0]->pengaju;
    $kode               = $ambilDataPengaju[0]->kode;
    $perihal            = $ambilDataPengaju[0]->alasan;
    $idpengaju          = $ambilDataPengaju[0]->idPengaju;
    $tgl                = date('d-m-Y', strtotime($ambilDataPengaju[0]->tgl_awal));
    $mulai              = $ambilDataPengaju[0]->jam_mulai;
    $akhir              = $ambilDataPengaju[0]->jam_akhir;
    $total              = $ambilDataPengaju[0]->total;
    $tglmulai           = date('d-m-Y', strtotime($ambilDataPengaju[0]->tgl_awal));
    $tglakhir           = date('d-m-Y', strtotime($ambilDataPengaju[0]->tgl_akhir));

    $linkDetail = 'surat_part_two/show/detail/izin_jam_kerja_sgm/' . $detail['id'];
    if (strpos(strtolower($detail['namaSurat']), 'meninggalkan') !== false) {
      $linkDetail = 'surat_part_two/show/detail/izin_meninggalkan_sgm/' . $detail['id'];
    } else if (strpos(strtolower($detail['namaSurat']), 'cuti') !== false) {
      $linkDetail = 'surat_part_two/show/detail/cuti_sgm/' . $detail['id'];
    }

    //send notif wa
    for ($i = 1; $i <= $ulang; $i++) {
      if ($i == 1) {
        //id pengaju surat
        if ($param == 2) {
          $idpenerima = $idpengaju;
        } else {
          $idpenerima = $detail['idPenerima1'];
        }
      } else if ($i == 2) {
        //id ???
        $idpenerima = $detail['idPenerima2'];
      }

      $dataPenerima   = $this->md_pengguna->getById($idpenerima);
      $nope           = $dataPenerima[0]->no_hp;
      $nmPengaju      = $dataPenerima[0]->nama;
      $dataWa = [
        'idPenerima'    => (int)$idpenerima,
        'namaSurat'     => $detail['namaSurat'],
        'noPenerima'    => $nope,
        'kodeSurat'     => $kode,
        'namaPengaju'   => $namaPengaju,
        'namaPenerima'   => urlencode($detail['penerima']),
        'perihal'       => urlencode($perihal),
        'link'          => $linkDetail,
        'tanggal'       => $tgl,
        'mulai'         => $mulai,
        'akhir'         => $akhir,
        'total'         => $total,
        'tglmulai'       => $tglmulai,
        'tglakhir'       => $tglakhir,
        'ttd_sebelum1'   => urlencode($detail['ttd_sebelum1']),
        'ttd_sebelum2'   => urlencode($detail['ttd_sebelum2']),
        'ttd_sebelum3'   => urlencode($detail['ttd_sebelum3']),
        'ttd_sebelum4'   => ''
      ];

      if ($param == '1') {
        waSuratAprovOnProg($dataWa);
      } else if ($param == '2') {
        waSuratAprovAll($dataWa);
      } else if ($param == '3') {
        waSijkEngineer($dataWa);
      } else if ($param == '4') {
        waIzinCutiEngineer($dataWa);
      }
    }
  }


  public function notifWaRejectPbSGM($detail)
  {
    //ambil data pengaju
    $ambilDataPengaju   = $this->md_surat_part_two->getAllById($detail['id']);
    $namaPengaju        = $ambilDataPengaju[0]->pengaju;
    $kode               = $ambilDataPengaju[0]->kode;
    $perihal            = $ambilDataPengaju[0]->alasan;
    $idpengaju          = $ambilDataPengaju[0]->idPengaju;

    //ambil nomor
    $dataPenerima   = $this->md_pengguna->getById($idpengaju);
    $nope           = $dataPenerima[0]->no_hp;
    $dataPenolak     = $this->md_pengguna->getById($detail['idPenolak']);
    $nopePenolak    = $dataPenolak[0]->no_hp;

    $linkDetail = 'surat_part_two/show/detail/izin_jam_kerja_sgm/' . $detail['id'];
    if (strpos(strtolower($detail['namaSurat']), 'meninggalkan') !== false) {
      $linkDetail = 'surat_part_two/show/detail/izin_meninggalkan_sgm/' . $detail['id'];
    } else if (strpos(strtolower($detail['namaSurat']), 'cuti') !== false) {
      $linkDetail = 'surat_part_two/show/detail/cuti_sgm/' . $detail['id'];
    }

    //send notif wa
    $dataWa = [
      'idPenerima'  => (int)$idpengaju,
      'namaSurat'   => $detail['namaSurat'],
      'noPenerima'   => $nope,
      'kodeSurat'   => $kode,
      'namaPengaju'   => $namaPengaju,
      'perihal'     => urlencode($perihal),
      'link'        => $linkDetail,
      'namaPenolak'   => urlencode($detail['namaPenolak']),
      'noPenolak'   => $nopePenolak
    ];
    waSuratReject($dataWa);
  }







  //==================================================
  //================== Notif WA       ================
  //==================================================





  //-------------------------------------------------------------------------------------------------------------------------------------------------------------------
  // print ------------------------------------------------------------------------------------------------------------------------------------------------------------
  //-------------------------------------------------------------------------------------------------------------------------------------------------------------------

  public function print_page($param1 = "", $param2 = "")
  {
    grantAccessFor('all');

    if (in_array($param1, ['sijk', 'simp', 'cuti'], true)) {
      $rows = ($param1 === 'cuti')
        ? $this->md_surat_part_two->getCutiById($param2)
        : $this->md_surat_part_two->getSijkById($param2);

      if (empty($rows)) {
        show_404();
        return;
      }

      $rendered = $this->_renderIzinCutiPdf($param1, $rows[0]);
      $rendered['mpdf']->Output($rendered['filename'] . '.pdf', 'I');
    } else if ($param1 == 'ba') {

      $gc              = $this->md_surat_part_two->getBeritaAcaraById($param2);

      $dt = [
        'title_pdf'  => 'ba',
        'object'  => $param1,
        'data_ba'  => $this->md_surat_part_two->getBeritaAcaraById($param2)
      ];

      // tempDir writable untuk mPDF cache
      $tempDirBa = APPPATH . 'cache/mpdf';
      if (!is_dir($tempDirBa)) {
        @mkdir($tempDirBa, 0755, true);
      }
      $mpdf = new Mpdf(['format' => 'A4', 'tempDir' => $tempDirBa]);

      // $mpdf->SetMargins(0, 0, 0, true);

      //  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
      $mpdf->AddPage('P', '', '', '', '', '5', '5', '4', '1');

      // filename dari pdf ketika didownload
      $file_pdf = 'Berita Acara ' . $gc[0]->pengaju;

      // page htmk yang akan di jadikan ke pdf
      $html = $this->load->view('pages/v_print/print_ba', $dt, true);
      $mpdf->WriteHTML($html);
      $mpdf->Output($file_pdf . '.pdf', 'I');
    } else if ($param1 == 'paklaring') {

      $gc              = $this->md_surat_part_two->getPaklaringById($param2);

      $dt = [
        'title_pdf'  => 'paklaring',
        'object'  => $param1,
        'data_pk'  => $this->md_surat_part_two->getPaklaringById($param2)
      ];

      // tempDir writable untuk mPDF cache
      $tempDirBa = APPPATH . 'cache/mpdf';
      if (!is_dir($tempDirBa)) {
        @mkdir($tempDirBa, 0755, true);
      }
      $mpdf = new Mpdf(['format' => 'A4', 'tempDir' => $tempDirBa]);

      // $mpdf->SetMargins(0, 0, 0, true);

      //  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
      $mpdf->AddPage('P', '', '', '', '', '5', '5', '4', '1');

      // filename dari pdf ketika didownload
      $file_pdf = 'Surat keterangan Pengalaman kerja ' . $gc[0]->nama;

      // page htmk yang akan di jadikan ke pdf
      if ($gc[0]->idGc == 5) {
        $html = $this->load->view('pages/v_print/print_paklaring_sgm', $dt, true);
      } else {
        $html = $this->load->view('pages/v_print/print_paklaring', $dt, true);
      }
      $mpdf->WriteHTML($html);
      $mpdf->Output($file_pdf . '.pdf', 'I');
    } else if ($param1 == 'meetingroom') {

      $gc              = $this->md_surat_part_two->getMeetingById($param2);

      $dt = [
        'title_pdf'  => 'Meeting Room',
        'object'  => $param1,
        'data_meeting'  => $this->md_surat_part_two->getMeetingById($param2)
      ];

      // tempDir writable untuk mPDF cache
      $tempDirBa = APPPATH . 'cache/mpdf';
      if (!is_dir($tempDirBa)) {
        @mkdir($tempDirBa, 0755, true);
      }
      $mpdf = new Mpdf(['format' => 'A4', 'tempDir' => $tempDirBa]);

      // $mpdf->SetMargins(0, 0, 0, true);

      //  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
      $mpdf->AddPage('P', '', '', '', '', '5', '5', '4', '1');

      // filename dari pdf ketika didownload
      $file_pdf = 'Surat Penggunaan Ruang Meeting ' . $gc[0]->nama;

      // page htmk yang akan di jadikan ke pdf
      $html = $this->load->view('pages/v_print/print_meetingroom', $dt, true);
      $mpdf->WriteHTML($html);
      $mpdf->Output($file_pdf . '.pdf', 'I');
    } else if ($param1 == 'sijk_sgm') {

      $gc              = $this->md_surat_part_two->getAllById($param2);

      $dt = [
        'title_pdf'  => 'sijk',
        'object'  => $param1,
        'data_sijk'  => $this->md_surat_part_two->getAllById($param2)
      ];

      // tempDir writable untuk mPDF cache
      $tempDirBa = APPPATH . 'cache/mpdf';
      if (!is_dir($tempDirBa)) {
        @mkdir($tempDirBa, 0755, true);
      }
      $mpdf = new Mpdf(['format' => 'A4', 'tempDir' => $tempDirBa]);

      // $mpdf->SetMargins(0, 0, 0, true);

      //  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
      $mpdf->AddPage('P', '', '', '', '', '5', '5', '4', '1');

      // filename dari pdf ketika didownload
      $file_pdf = 'Surat Izin Pada Jam Kerja  ' . $gc[0]->pengaju;

      $html = $this->load->view('pages/v_print/print_sijk_sgm', $dt, true);

      $mpdf->WriteHTML($html);
      $mpdf->Output($file_pdf . '.pdf', 'I');
    } else if ($param1 == 'simp_sgm') {

      $gc              = $this->md_surat_part_two->getAllById($param2);

      $dt = [
        'title_pdf'  => 'simp',
        'object'  => $param1,
        'data_sijk'  => $this->md_surat_part_two->getAllById($param2)
      ];

      // tempDir writable untuk mPDF cache
      $tempDirBa = APPPATH . 'cache/mpdf';
      if (!is_dir($tempDirBa)) {
        @mkdir($tempDirBa, 0755, true);
      }
      $mpdf = new Mpdf(['format' => 'A4', 'tempDir' => $tempDirBa]);

      // $mpdf->SetMargins(0, 0, 0, true);

      //  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
      $mpdf->AddPage('P', '', '', '', '', '5', '5', '4', '1');

      // filename dari pdf ketika didownload
      $file_pdf = 'Surat Izin Meninggalkan Pekerjaan  ' . $gc[0]->pengaju;


      $html = $this->load->view('pages/v_print/print_simp_sgm', $dt, true);

      $mpdf->WriteHTML($html);
      $mpdf->Output($file_pdf . '.pdf', 'I');
    } else if ($param1 == 'cuti_sgm') {

      $gc              = $this->md_surat_part_two->getAllById($param2);

      $dt = [
        'title_pdf'  => 'cuti',
        'object'  => $param1,
        'data_sijk'  => $this->md_surat_part_two->getAllById($param2)
      ];

      // tempDir writable untuk mPDF cache
      $tempDirBa = APPPATH . 'cache/mpdf';
      if (!is_dir($tempDirBa)) {
        @mkdir($tempDirBa, 0755, true);
      }
      $mpdf = new Mpdf(['format' => 'A4', 'tempDir' => $tempDirBa]);

      // $mpdf->SetMargins(0, 0, 0, true);

      //  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
      $mpdf->AddPage('P', '', '', '', '', '5', '5', '4', '1');

      // filename dari pdf ketika didownload
      $file_pdf = 'Cuti Tahunan  ' . $gc[0]->pengaju;

      $html = $this->load->view('pages/v_print/print_cuti_sgm', $dt, true);

      $mpdf->WriteHTML($html);
      $mpdf->Output($file_pdf . '.pdf', 'I');
    }
  }

  //================================================================================
  // FUNGSI TAMBAHAN: NOTIFIKASI WA GROUP
  //================================================================================
  public function notifWaGroupCuti($id_cuti, $nama_group_wa, $jenis = 'cuti')
  {
    // Notifikasi grup sedang nonaktif: waAppGroupCuti() tidak ada di whatsapp_helper
    if (!function_exists('waAppGroupCuti')) {
      return false;
    }

    // 1. Ambil data sesuai jenis surat, karena id antar tabel bisa sama
    if ($jenis === 'sijk') {
      $dataCuti = $this->md_surat_part_two->getSijkById($id_cuti);
    } else if ($jenis === 'cuti_sgm') {
      $dataCuti = $this->md_surat_part_two->getAllById($id_cuti);
    } else {
      $dataCuti = $this->md_surat_part_two->getCutiById($id_cuti);
    }

    // Validasi data
    if (empty($dataCuti)) {
      return false;
    }

    // Ambil data detail
    $namaKaryawan = isset($dataCuti[0]->pengaju) ? $dataCuti[0]->pengaju : 'Karyawan'; // jaga-jaga jika field beda
    $tglAwal      = $jenis === 'sijk' ? $dataCuti[0]->tanggal : $dataCuti[0]->tgl_awal;
    $tglAkhir     = $jenis === 'sijk' ? $dataCuti[0]->tanggal : $dataCuti[0]->tgl_akhir;
    $keterangan   = 'Disetujui';

    // 2. Logic Format Tanggal (Range atau Single)
    $formatIndo = function ($dateDb) {
      $daftarHari  = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
      $daftarBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

      $timestamp   = strtotime($dateDb);
      $hariInggris = date('l', $timestamp);
      $tgl         = date('j', $timestamp);
      $bln         = date('n', $timestamp);
      $thn         = date('Y', $timestamp);

      return $daftarHari[$hariInggris] . ", " . $tgl . " " . $daftarBulan[$bln] . " " . $thn;
    };

    if ($tglAwal == $tglAkhir) {
      $tglDisplay = $formatIndo($tglAwal);
    } else {
      $tglDisplay = $formatIndo($tglAwal) . " s/d " . $formatIndo($tglAkhir);
    }

    // 3. Siapkan Array Data
    error_reporting(E_ALL & ~E_NOTICE);
    ini_set('display_errors', 0);

    $dataWa = [
      'targetGroup' => $nama_group_wa,
      'header'      => $jenis === 'sijk' ? 'INFORMASI IZIN JAM KERJA' : 'INFORMASI CUTI TAHUNAN',
      'nama'        => $namaKaryawan,
      'tanggal'     => $tglDisplay,
      'keterangan'  => $keterangan
    ];

    // 4. Panggil Helper
    // Pastikan helper 'whatsapp_helper' sudah diload
    waAppGroupCuti($dataWa);
  }

  public function sync_cuti_sukma()
  {
    $updated = $this->md_surat_part_two->syncCutiSukma();
    $rows = $this->db->select('c.id, c.kode_cuti, c.tgl_awal, c.tgl_akhir, c.total, c.status, p.nama')
      ->from('surat_cuti_tahunan c')
      ->join('pengguna p', 'c.id_pengaju = p.pengguna_id', 'left')
      ->where("(LOWER(p.nama) LIKE '%sukma%' OR LOWER(p.short_name) LIKE '%sukma%')")
      ->order_by('c.id', 'DESC')
      ->get()
      ->result();

    header('Content-Type: application/json');
    echo json_encode([
      'status' => 'success',
      'updated_rows' => $updated,
      'data_cuti_sukma' => $rows
    ]);
  }

  /**
   * Tentukan penerima notifikasi approval berikutnya untuk pengajuan Surat Cuti.
   */
  private function _getCutiResendTarget($status, $isSgm = false)
  {
    $st = (string)$status;
    if ($st === '0') {
      return ['can_resend' => true, 'recipient' => 'General Affair'];
    }
    if ($st === '1') {
      return ['can_resend' => true, 'recipient' => 'HR & Legal Officer'];
    }
    if ($st === '2' && !$isSgm) {
      return ['can_resend' => true, 'recipient' => 'General Manager'];
    }
    return ['can_resend' => false, 'recipient' => ''];
  }

  /**
   * Bangun tombol aksi pada tabel daftar Surat Cuti (Detail, Resend Notif WA, Batal).
   */
  private function _buildCutiActionButtons($row, $isSgm = false, $allowBatal = false, $batalClass = 'btn-batal-cuti', $extraHtml = '', $cooldownRemaining = 0)
  {
    $typeSlug  = $isSgm ? 'cuti_sgm' : 'cuti';
    $detailUrl = 'surat_part_two/show/detail/' . $typeSlug . '/' . $row->idGc;
    $kode      = $isSgm ? ($row->kode ?? '') : ($row->kode_cuti ?? '');
    $target    = $this->_getCutiResendTarget($row->status, $isSgm);

    $btns = '<div class="d-flex align-items-center justify-content-center" style="gap: 4px; white-space: nowrap;">';
    $btns .= '<a href="' . $detailUrl . '" class="btn btn-sm btn-info" title="Lihat Detail"><i class="fas fa-eye"></i> Detail</a>';

    if ($target['can_resend']) {
      $resendUrl = base_url('surat_part_two/resend_wa_cuti/' . encrypt($row->idGc) . '/' . $typeSlug);
      $btns .= buildWaResendButton($resendUrl, $target['recipient'], $cooldownRemaining);
    }

    if ($extraHtml !== '') {
      $btns .= $extraHtml;
    }

    if ($allowBatal && !in_array((string)$row->status, ['3', '4', '5', '6', '7'], true)) {
      $batalTitle = $isSgm ? 'Batalkan Pengajuan Cuti SGM' : 'Batalkan Pengajuan Cuti';
      $btns .= '<button type="button" class="btn btn-sm btn-danger ' . $batalClass . '" title="' . $batalTitle . '" data-id="' . $row->idGc . '" data-kode="' . htmlspecialchars($kode) . '"><i class="fas fa-ban"></i> Batal</button>';
    }

    $btns .= '</div>';
    return $btns;
  }

  /**
   * Kirim ulang notifikasi WhatsApp approval Surat Cuti kepada approver tahap aktif berikutnya.
   */
  public function resend_wa_cuti($id_encrypted = '', $type = 'cuti')
  {
    grantAccessFor('all');

    $id    = (int)decrypt($id_encrypted);
    $isSgm = ($type === 'cuti_sgm');

    $referer = $this->input->server('HTTP_REFERER');
    if (!$referer) {
      $referer = $isSgm ? 'surat_part_two/show/permintaan/cuti_sgm' : 'surat_part_two/show/permintaan/cuti';
    }

    if ($id <= 0) {
      $this->session->set_flashdata('error', 'Data pengajuan cuti tidak valid.');
      redirect($referer);
      return;
    }

    $rows = $isSgm ? $this->md_surat_part_two->getAllById($id) : $this->md_surat_part_two->getCutiById($id);
    if (empty($rows)) {
      $this->session->set_flashdata('error', 'Data pengajuan cuti tidak ditemukan.');
      redirect($referer);
      return;
    }

    $cuti        = $rows[0];
    $myId        = (int)sessPenggunaId();
    $isOwner     = ((int)$cuti->idPengaju === $myId);
    $isPrivilege = (isAdmin() || isHrd() || isGa() || in_array($myId, [1, 23, 33, 54, 58, 69, 744, (int)GA_USER_ID], true));
    if (!$isOwner && !$isPrivilege) {
      $this->session->set_flashdata('error', 'Anda tidak memiliki akses untuk mengirim ulang notifikasi surat ini.');
      redirect($referer);
      return;
    }

    $status     = (string)$cuti->status;
    $kode       = $isSgm ? $cuti->kode : $cuti->kode_cuti;
    $detailPath = ($isSgm ? 'surat_part_two/show/detail/cuti_sgm/' : 'surat_part_two/show/detail/cuti/') . $id;
    $target     = $this->_getCutiResendTarget($status, $isSgm);

    if (!$target['can_resend']) {
      $this->session->set_flashdata('error', 'Pengajuan cuti ' . $kode . ' sudah selesai disetujui atau dibatalkan.');
      redirect($referer);
      return;
    }

    $cooldown = claimWaResendCooldown($isSgm ? 'cuti_sgm' : 'cuti', $id, $myId, 3600);
    if (!$cooldown['allowed']) {
      $this->session->set_flashdata('error', formatWaCooldownMessage($cooldown['remaining']));
      redirect($referer);
      return;
    }

    if ($status === '0') {
      // Menunggu ACC tahap 1: General Affair
      $sentPhones = [];
      foreach (array_unique([(int)GA_USER_ID, 58]) as $gaUid) {
        $gaUser = $this->md_pengguna->getById($gaUid);
        $hp     = !empty($gaUser[0]->no_hp) ? trim((string)$gaUser[0]->no_hp) : '';
        if ($hp !== '' && !isset($sentPhones[$hp])) {
          $sentPhones[$hp] = true;
          waCutiPengajuan([
            'noPenerima'   => $hp,
            'namaApprover' => $gaUser[0]->nama,
            'namaPengaju'  => $cuti->pengaju,
            'kodeSurat'    => $kode,
            'tglMulai'     => $cuti->tgl_awal,
            'tglAkhir'     => $cuti->tgl_akhir,
            'totalHari'    => $cuti->total,
            'alasan'       => $cuti->alasan,
            'linkApproval' => 'https://office.visiyosindo.id/' . $detailPath
          ]);
        }
      }
    } elseif ($status === '1') {
      // Menunggu ACC tahap 2: HR & Legal Officer (kirim ke Dian 744 & role HR 69)
      $dataWa = [
        'id'           => $id,
        'idPenerima1'  => '744',
        'idPenerima2'  => '69',
        'namaSurat'    => 'Cuti Tahunan',
        'penerima'     => '_HR and Legal Officer_',
        'ttd_sebelum1' => 'General Affair',
        'ttd_sebelum2' => '',
        'ttd_sebelum3' => ''
      ];
      if ($isSgm) {
        $this->notifWaAprovPbSGM(2, 1, $dataWa);
      } else {
        $this->notifWaAprovCuti(2, 1, $dataWa);
      }
    } elseif ($status === '2') {
      // Menunggu ACC tahap 3: General Manager
      $dataWa = [
        'id'           => $id,
        'idPenerima1'  => '33',
        'idPenerima2'  => '',
        'namaSurat'    => 'Cuti Tahunan',
        'penerima'     => '_General Manager_',
        'ttd_sebelum1' => 'General Affair',
        'ttd_sebelum2' => 'HR and Legal Officer',
        'ttd_sebelum3' => ''
      ];
      $this->notifWaAprovCuti(1, 1, $dataWa);
    }

    addLog('Resend Notif Cuti Tahunan', 'Mengirim ulang notifikasi WA pengajuan cuti ' . $kode . ' ke ' . $target['recipient']);
    $this->session->set_flashdata('success', 'Berhasil mengirim ulang notifikasi WA untuk Cuti ' . $kode . ' ke ' . $target['recipient'] . '.');
    redirect($referer);
  }

  /**
   * Tentukan penerima notifikasi approval berikutnya untuk Berita Acara.
   */
  private function _getBaResendTarget($ba)
  {
    $st = (string)($ba->status ?? '');
    $statusDir = (int)($ba->status_dir ?? 0);

    if ($st === '0') {
      if (!empty($ba->id_diketahui) && (int)$ba->id_diketahui !== 1) {
        $recipient = !empty($ba->nama_diketahui) ? $ba->nama_diketahui : 'Pihak Mengetahui';
        if ((int)$ba->id_diketahui === 58) {
          $recipient = GA_USER_NAME;
        }
        return [
          'can_resend' => true,
          'recipient'  => $recipient,
          'target_id'  => $ba->id_diketahui,
          'stage'      => 0
        ];
      }
      if (!empty($ba->id_diketahui2)) {
        $recipient = !empty($ba->nama_diketahui2) ? $ba->nama_diketahui2 : 'Pihak Mengetahui 2';
        if ((int)$ba->id_diketahui2 === 58) {
          $recipient = GA_USER_NAME;
        }
        return [
          'can_resend' => true,
          'recipient'  => $recipient,
          'target_id'  => $ba->id_diketahui2,
          'stage'      => 0
        ];
      }
      if (!empty($ba->id_disetujui)) {
        $recipient = !empty($ba->nama_disetujui) ? $ba->nama_disetujui : 'Pihak Menyetujui';
        if ((int)$ba->id_disetujui === 58) {
          $recipient = GA_USER_NAME;
        }
        return [
          'can_resend' => true,
          'recipient'  => $recipient,
          'target_id'  => $ba->id_disetujui,
          'stage'      => 0
        ];
      }
    }

    if ($st === '1') {
      if (!empty($ba->id_diketahui2) && (int)($ba->ttd_diketahui2 ?? 0) !== 1) {
        $recipient = !empty($ba->nama_diketahui2) ? $ba->nama_diketahui2 : 'Pihak Mengetahui 2';
        if ((int)$ba->id_diketahui2 === 58) {
          $recipient = GA_USER_NAME;
        }
        return [
          'can_resend' => true,
          'recipient'  => $recipient,
          'target_id'  => $ba->id_diketahui2,
          'stage'      => 1
        ];
      }
      $recipient = !empty($ba->nama_disetujui) ? $ba->nama_disetujui : 'Pihak Menyetujui';
      if ((int)($ba->id_disetujui ?? 0) === 58) {
        $recipient = GA_USER_NAME;
      }
      return [
        'can_resend' => true,
        'recipient'  => $recipient,
        'target_id'  => $ba->id_disetujui ?? null,
        'stage'      => 1
      ];
    }

    if ($st === '2' && $statusDir === 1) {
      $idDir = !empty($ba->id_dir) ? (int)$ba->id_dir : (((int)($ba->idGc ?? $ba->id_ba ?? 0) === 728) ? 54 : null);
      $recipient = !empty($ba->nama_dir) ? $ba->nama_dir : 'Director';
      if ($idDir === 54 && (empty($ba->nama_dir) || stripos($ba->nama_dir, 'kantor pusat') !== false)) {
        $recipient = 'Bob Ariyos (Director)';
      }
      return [
        'can_resend' => true,
        'recipient'  => $recipient,
        'target_id'  => $idDir,
        'stage'      => 2
      ];
    }

    return [
      'can_resend' => false,
      'recipient'  => '',
      'target_id'  => null,
      'stage'      => -1
    ];
  }

  /**
   * Kirim ulang notifikasi WhatsApp approval Berita Acara.
   */
  public function resend_wa_ba($id_encrypted = '')
  {
    grantAccessFor('all');

    $id = (int)decrypt($id_encrypted);
    $referer = $this->input->server('HTTP_REFERER');
    if (!$referer) {
      $referer = 'surat_part_two/show/list/berita_acara';
    }

    if ($id <= 0) {
      $this->session->set_flashdata('error', 'Data Berita Acara tidak valid.');
      redirect($referer);
      return;
    }

    $rows = $this->md_surat_part_two->getBeritaAcaraById($id);
    if (empty($rows) || !isset($rows[0])) {
      $this->session->set_flashdata('error', 'Data Berita Acara tidak ditemukan.');
      redirect($referer);
      return;
    }

    $ba = $rows[0];
    $myId = (int)sessPenggunaId();
    $isOwner = ((int)$ba->idPengaju === $myId);
    $gaApproverIds = [58, (int)GA_USER_ID, 771];
    $isGaMatchApprover = (in_array($myId, $gaApproverIds, true) && (in_array((int)$ba->id_diketahui, $gaApproverIds, true) || in_array((int)$ba->id_diketahui2, $gaApproverIds, true) || in_array((int)$ba->id_disetujui, $gaApproverIds, true)));
    $isApprover = ($myId === (int)$ba->id_diketahui || $myId === (int)$ba->id_diketahui2 || $myId === (int)$ba->id_disetujui || $myId === (int)$ba->id_dir || ($myId === 54 && (int)$id === 728) || $isGaMatchApprover);
    $isPrivilege = (isAdmin() || isHrd() || isGa() || in_array($myId, [1, 23, 33, 54, 58, 69, 744, (int)GA_USER_ID], true));

    if (!$isOwner && !$isApprover && !$isPrivilege) {
      $this->session->set_flashdata('error', 'Anda tidak memiliki hak akses untuk mengirim ulang notifikasi surat ini.');
      redirect($referer);
      return;
    }

    $target = $this->_getBaResendTarget($ba);
    if (!$target['can_resend']) {
      $this->session->set_flashdata('error', 'Berita Acara ' . $ba->kode_ba . ' sudah selesai disetujui atau sudah ditolak.');
      redirect($referer);
      return;
    }

    $cooldown = claimWaResendCooldown('ba', $id, $myId, 3600);
    if (!$cooldown['allowed']) {
      $this->session->set_flashdata('error', formatWaCooldownMessage($cooldown['remaining']));
      redirect($referer);
      return;
    }

    $this->load->helper('whatsapp_helper');
    $analisis = !empty($ba->analisis) ? $ba->analisis : $ba->kode_ba;
    $detailLink = 'surat_part_two/show/detail/ba/' . $id;

    if ($target['stage'] === 0) {
      // Stage 0: Menunggu tanda tangan diketahui
      $idPenerima = $target['target_id'];
      $penerimaUser = !empty($idPenerima) ? $this->md_pengguna->getById($idPenerima) : null;
      $noHp = (!empty($penerimaUser) && isset($penerimaUser[0]->no_hp)) ? $penerimaUser[0]->no_hp : '';

      if (!empty($noHp)) {
        waPengajuanBaru([
          'idPenerima'       => (int)$idPenerima,
          'noPenerima'       => $noHp,
          'namaApprover'     => $target['recipient'],
          'jenisPengajuan'   => 'Berita Acara (Kode: ' . $ba->kode_ba . ')',
          'namaPemohon'      => $ba->pengaju,
          'tanggalPengajuan' => date('d-m-Y', strtotime($ba->tanggal)),
          'keterangan'       => 'Membutuhkan Tanda Tangan / Persetujuan Berita Acara (Kirim Ulang)',
          'linkDetail'       => 'https://office.visiyosindo.id/' . $detailLink
        ]);
      } else {
        // Fallback jika tidak ada no hp langsung di approver
        $dataWa = [
          'id'           => $id,
          'idPenerima1'  => $idPenerima,
          'idPenerima2'  => '',
          'namaSurat'    => 'Berita Acara',
          'penerima'     => $target['recipient'],
          'pengaju'      => $ba->pengaju,
          'kode'         => $ba->kode_ba,
          'perihal'      => $analisis,
          'link'         => $detailLink,
          'ttd_sebelum1' => '',
          'ttd_sebelum2' => '',
          'ttd_sebelum3' => ''
        ];
        $this->notifWaAprov(1, 1, $dataWa);
      }
    } elseif ($target['stage'] === 1) {
      // Stage 1: Menunggu tanda tangan diketahui2 atau disetujui
      $jabSebelum1 = !empty($ba->jabatan_diketahui) ? $ba->jabatan_diketahui : ($ba->jabatan_diketahui2 ?? '');
      $jabSebelum2 = (!empty($ba->jabatan_diketahui) && !empty($ba->id_diketahui2) && (int)($ba->ttd_diketahui2 ?? 0) === 1) ? ($ba->jabatan_diketahui2 ?? '') : '';
      $dataWa = [
        'id'           => $id,
        'idPenerima1'  => $target['target_id'],
        'idPenerima2'  => '',
        'namaSurat'    => 'Berita Acara',
        'penerima'     => $target['recipient'],
        'pengaju'      => $ba->pengaju,
        'kode'         => $ba->kode_ba,
        'perihal'      => $analisis,
        'link'         => $detailLink,
        'ttd_sebelum1' => $jabSebelum1,
        'ttd_sebelum2' => $jabSebelum2,
        'ttd_sebelum3' => ''
      ];
      $this->notifWaAprov(1, 1, $dataWa);
    } elseif ($target['stage'] === 2) {
      // Stage 2: Menunggu persetujuan Director
      $jabSebelum1 = !empty($ba->jabatan_diketahui) ? $ba->jabatan_diketahui : ($ba->jabatan_diketahui2 ?? '');
      $dataWa = [
        'id'           => $id,
        'idPenerima1'  => $target['target_id'],
        'idPenerima2'  => '',
        'namaSurat'    => 'Berita Acara',
        'penerima'     => $target['recipient'],
        'pengaju'      => $ba->pengaju,
        'kode'         => $ba->kode_ba,
        'perihal'      => $analisis,
        'link'         => $detailLink,
        'ttd_sebelum1' => $jabSebelum1,
        'ttd_sebelum2' => $ba->jabatan_disetujui,
        'ttd_sebelum3' => ''
      ];
      $this->notifWaAprov(1, 3, $dataWa);
    }

    addLog('Resend Notif Berita Acara', 'Mengirim ulang notifikasi WA Berita Acara ' . $ba->kode_ba . ' ke ' . $target['recipient']);
    $this->session->set_flashdata('success', 'Berhasil mengirim ulang notifikasi WA untuk Berita Acara ' . $ba->kode_ba . ' ke ' . $target['recipient'] . '.');
    redirect($referer);
  }

  /**
   * Render 1 surat (SIJK / SIMP / Cuti) ke objek mPDF + nama file
   *
   * @param string $jenis sijk|simp|cuti
   * @param object $row
   * @return array{mpdf: Mpdf, filename: string}
   */
  private function _renderIzinCutiPdf($jenis, $row)
  {
    $cfgMap = [
      'sijk' => [
        'prefix'    => 'Surat Izin Pada Jam Kerja  ',
        'threshold' => 62,
        'view_new'  => 'pages/v_print/print_sijk',
        'view_old'  => 'pages/v_print/print_sijk_1',
      ],
      'simp' => [
        'prefix'    => 'Surat Izin Meninggalkan Pekerjaan  ',
        'threshold' => 61,
        'view_new'  => 'pages/v_print/print_simp',
        'view_old'  => 'pages/v_print/print_simp_1',
      ],
      'cuti' => [
        'prefix'    => 'Cuti Tahunan  ',
        'threshold' => 1,
        'view_new'  => 'pages/v_print/print_cuti',
        'view_old'  => 'pages/v_print/print_cuti_1',
      ],
    ];

    $cfg = $cfgMap[$jenis];
    $dt = [
      'title_pdf' => $jenis,
      'object'    => $jenis,
      'data_sijk' => [$row],
    ];

    if ($jenis === 'cuti') {
      // Rekap ZIP memakai query tanpa kolom backup/atasan, jadi ambil ulang data lengkapnya
      $row = $this->md_surat_part_two->getCutiById($row->id_Sijk)[0] ?? $row;
      $dt['data_sijk']   = [$row];
      $dt['backup_cuti'] = $this->md_surat_part_two->getBackupCuti([$row->id_Sijk])[(int)$row->id_Sijk] ?? [];
      $dt['atasan_cuti'] = !empty($row->id_atasan) ? ($this->md_pengguna->getById($row->id_atasan)[0] ?? null) : null;
    }

    $tempDir = APPPATH . 'cache/mpdf';
    if (!is_dir($tempDir)) {
      @mkdir($tempDir, 0755, true);
    }

    $mpdf = new Mpdf(['format' => 'A4', 'tempDir' => $tempDir]);
    $view = ((int)$row->id_Sijk > $cfg['threshold']) ? $cfg['view_new'] : $cfg['view_old'];
    if ($view === 'pages/v_print/print_cuti') {
      $mpdf->SetHTMLFooter('<img src="' . FCPATH . 'assets/img/kop_surat_bawah.jpg" style="width:100%;" />');
      $mpdf->AddPage('P', '', '', '', '', '5', '5', '4', '15', '0', '3');
    } else {
      $mpdf->AddPage('P', '', '', '', '', '5', '5', '4', '1');
    }
    $html = $this->load->view($view, $dt, true);
    $mpdf->WriteHTML($html);

    return [
      'mpdf'     => $mpdf,
      'filename' => $cfg['prefix'] . ($row->pengaju ?? $row->id_Sijk),
    ];
  }

  /**
   * Rekap cetak surat SIJK / SIMP / Cuti menjadi arsip ZIP (kompatibel WinRAR)
   * Mendukung mode 1 tahun penuh maupun rentang tanggal custom.
   */
  public function rekap_zip($jenis = '')
  {
    grantAccessFor('all');

    $jenis = strtolower(trim((string)$jenis));
    $labelMap = [
      'sijk' => 'Izin_Jam_Kerja',
      'simp' => 'Izin_Meninggalkan_Pekerjaan',
      'cuti' => 'Cuti_Tahunan',
    ];

    if (!isset($labelMap[$jenis])) {
      show_404();
      return;
    }

    $mode = strtolower(trim((string)$this->input->get_post('mode', true))) ?: 'tahun';
    $tahun = (int)$this->input->get_post('tahun', true);
    if ($tahun < 2000 || $tahun > 2100) {
      $tahun = (int)date('Y');
    }

    if ($mode === 'range') {
      $tglAwal = trim((string)$this->input->get_post('tgl_awal', true));
      $tglAkhir = trim((string)$this->input->get_post('tgl_akhir', true));
      if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAwal)) {
        $tglAwal = $tahun . '-01-01';
      }
      if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAkhir)) {
        $tglAkhir = $tahun . '-12-31';
      }
      if ($tglAwal > $tglAkhir) {
        $tmp = $tglAwal;
        $tglAwal = $tglAkhir;
        $tglAkhir = $tmp;
      }
    } else {
      $tglAwal = $tahun . '-01-01';
      $tglAkhir = $tahun . '-12-31';
    }

    $statusFilter = trim((string)$this->input->get_post('status_filter', true)) === 'all_active'
      ? 'all_active'
      : 'approved';

    $rows = $this->md_surat_part_two->getRekapSuratList($jenis, $tglAwal, $tglAkhir, $statusFilter);

    // Pre-check via AJAX agar UI bisa menampilkan jumlah surat atau peringatan sebelum download
    if ($this->input->get('check')) {
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode([
        'status'    => count($rows) > 0 ? 'ok' : 'empty',
        'count'     => count($rows),
        'tgl_awal'  => $tglAwal,
        'tgl_akhir' => $tglAkhir,
      ]);
      return;
    }

    if (empty($rows)) {
      $this->session->set_flashdata('error', 'Tidak ada surat yang ditemukan pada rentang ' . $tglAwal . ' s/d ' . $tglAkhir . '.');
      redirect($_SERVER['HTTP_REFERER'] ?? 'dashboard');
      return;
    }

    if (!class_exists('ZipArchive')) {
      show_error('Ekstensi PHP ZipArchive tidak tersedia di server.', 500);
      return;
    }

    @set_time_limit(300);
    @ini_set('memory_limit', '512M');

    $zipDir = APPPATH . 'cache/mpdf';
    if (!is_dir($zipDir)) {
      @mkdir($zipDir, 0755, true);
    }
    $tmpZip = tempnam($zipDir, 'rekap_');
    $zip = new ZipArchive();
    if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
      @unlink($tmpZip);
      show_error('Gagal membuat arsip ZIP.', 500);
      return;
    }

    foreach ($rows as $idx => $row) {
      $rendered = $this->_renderIzinCutiPdf($jenis, $row);
      $pdfBytes = $rendered['mpdf']->Output('', 'S');

      $kodeRaw = $jenis === 'cuti' ? ($row->kode_cuti ?? '') : ($row->kode_ijk ?? '');
      $tglRaw = $jenis === 'sijk' ? ($row->tanggal ?? '') : ($row->tgl_awal ?? '');
      $safeKode = preg_replace('/[^A-Za-z0-9\-_.]/', '-', (string)$kodeRaw);
      $safeNama = preg_replace('/[^A-Za-z0-9\-_. ]/', '', (string)($row->pengaju ?? 'Karyawan'));
      $safeNama = trim(preg_replace('/\s+/', '_', $safeNama));
      $safeTgl = preg_replace('/[^0-9\-]/', '', (string)$tglRaw);

      $entryName = sprintf('%03d_%s_%s_%s.pdf', $idx + 1, $safeKode ?: $row->id_Sijk, $safeNama, $safeTgl ?: date('Y-m-d'));
      $zip->addFromString($entryName, $pdfBytes);
    }

    $zip->close();

    $downloadName = 'Rekap_' . $labelMap[$jenis] . '_' . $tglAwal . '_sd_' . $tglAkhir . '.zip';
    addLog('Rekap Cetak ZIP', 'Download rekap ' . $labelMap[$jenis] . ' (' . count($rows) . ' surat) rentang ' . $tglAwal . ' s/d ' . $tglAkhir);

    while (ob_get_level() > 0) {
      @ob_end_clean();
    }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Content-Length: ' . filesize($tmpZip));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    readfile($tmpZip);
    @unlink($tmpZip);
    exit;
  }

  /**
   * Simpan id_backup & id_atasan (jika kolom tersedia) dan kirim notifikasi inbox ke backup & atasan.
   * $id_backup boleh satu id atau array; kolom id_backup menyimpan backup pertama.
   */
  private function _notifyBackupAndAtasan($table, $insertId, $id_backup, $id_atasan, $jenisLabel, $kodeSurat, $detailUrl, $namaPengaju)
  {
    $semuaBackup = Md_surat_part_two::daftarIdBackup($id_backup);
    $id_backup = $semuaBackup[0] ?? 0;
    $id_atasan = (int)$id_atasan;
    $currId    = (int)sessPenggunaId();

    $updateData = [];
    if ($id_backup > 0 && $this->db->field_exists('id_backup', $table)) {
      $updateData['id_backup'] = $id_backup;
    }
    if ($id_atasan > 0 && $this->db->field_exists('id_atasan', $table)) {
      $updateData['id_atasan'] = $id_atasan;
    }
    if (!empty($updateData) && !empty($insertId)) {
      $this->db->where('id', (int)$insertId)->update($table, $updateData);
    }

    foreach ($semuaBackup as $idPenerima) {
      if ($idPenerima === $currId) {
        continue;
      }
      $this->md_notifikasi->pushInboxNotif(
        $idPenerima,
        "Backup Pekerjaan: {$namaPengaju} mengajukan {$jenisLabel} ({$kodeSurat}) dan menunjuk Anda sebagai backup.",
        $detailUrl,
        $currId,
        (int)$insertId,
        0
      );
    }

    if ($id_atasan > 0 && $id_atasan !== $currId && !in_array($id_atasan, $semuaBackup, true)) {
      $this->md_notifikasi->pushInboxNotif(
        $id_atasan,
        "Mengetahui: {$namaPengaju} mengajukan {$jenisLabel} ({$kodeSurat}).",
        $detailUrl,
        $currId,
        (int)$insertId,
        0
      );
    }
  }

  /**
   * Persetujuan oleh Karyawan Backup Pekerjaan
   */
  public function ttd_backup($jenis = '', $id = '')
  {
    grantAccessFor('all');
    $table = ($jenis === 'cuti') ? 'surat_cuti_tahunan' : 'surat_izin_jam_kerja';
    $row   = $this->db->where('id', (int)$id)->get($table)->row();
    if (!$row) {
      ajaxReturnDie('error', 'Data surat tidak ditemukan.');
    }

    $currId = (int)sessPenggunaId();
    if ($jenis === 'cuti') {
      // Satu surat cuti bisa punya beberapa backup, jadi setiap orang hanya menyetujui atas namanya sendiri
      if (!$this->md_surat_part_two->setujuiBackupCuti((int)$id, $currId)) {
        ajaxReturnDie('error', 'Anda bukan karyawan backup yang ditunjuk pada pengajuan ini.');
      }
      addLog('Persetujuan Backup Pekerjaan', "Backup pekerjaan disetujui untuk {$jenis} ID {$id}");
      ajaxReturnDie('success', 'Persetujuan Backup Pekerjaan berhasil disimpan.', TRUE);
    }

    if (!isAdmin() && (!isset($row->id_backup) || (int)$row->id_backup !== $currId)) {
      ajaxReturnDie('error', 'Anda bukan karyawan backup yang ditunjuk pada pengajuan ini.');
    }

    if ($this->db->field_exists('ttd_backup', $table)) {
      $this->db->where('id', (int)$id)->update($table, ['ttd_backup' => 1]);
    }
    addLog('Persetujuan Backup Pekerjaan', "Backup pekerjaan disetujui untuk {$jenis} ID {$id}");
    ajaxReturnDie('success', 'Persetujuan Backup Pekerjaan berhasil disimpan.', TRUE);
  }

  /**
   * Persetujuan Mengetahui oleh Atasan
   */
  public function ttd_atasan($jenis = '', $id = '')
  {
    grantAccessFor('all');
    $table = ($jenis === 'cuti') ? 'surat_cuti_tahunan' : 'surat_izin_jam_kerja';
    $row   = $this->db->where('id', (int)$id)->get($table)->row();
    if (!$row) {
      ajaxReturnDie('error', 'Data surat tidak ditemukan.');
    }

    $currId = (int)sessPenggunaId();
    if (!isAdmin() && (!isset($row->id_atasan) || (int)$row->id_atasan !== $currId)) {
      ajaxReturnDie('error', 'Anda bukan atasan yang ditunjuk pada pengajuan ini.');
    }

    if ($this->db->field_exists('ttd_atasan', $table)) {
      $this->db->where('id', (int)$id)->update($table, ['ttd_atasan' => 1]);
    }
    addLog('Persetujuan Mengetahui Atasan', "Atasan mengetahui untuk {$jenis} ID {$id}");
    ajaxReturnDie('success', 'Persetujuan Mengetahui (Atasan) berhasil disimpan.', TRUE);
  }

}
