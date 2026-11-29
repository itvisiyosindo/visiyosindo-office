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

class Laporan extends CI_Controller
{

    function id_navbar()
    {
        $id_navbar = "kepegawaian";
        return $id_navbar;
    }

    public function index()
    {
        grantAccessFor('all');

        $page_data['switch']        = $this->id_navbar();
        $page_data['list_nama']     = $this->md_laporan->getBywhereActive();
        $page_data['page_name']     = 'laporan/v_lap';
        $page_data['page_title']    = 'Laporan Mingguan';
        $page_data['page_desc']     = 'Management Laporan Mingguan';
        $this->load->view('index', $page_data);
    }


    function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_laporan');
        $this->load->model('md_tiket');
        $this->load->model('md_evaluasi');
        $this->load->model('md_pengguna');
        $this->load->model('md_surat_part_two');
        $this->load->model('md_surat_list');
        $this->load->model('md_prov_kota');
        $this->load->helper('email_helper');
        $this->load->helper('terbilang_helper');
        $this->load->helper('tanggal_helper');
        $this->load->helper('whatsapp_helper');
        $this->load->helper('encrypt_helper');
    }

    public function show($param = "", $param2 = "", $param3 = "", $param4 = "0")
    {
        grantAccessFor('all');

        if ($param == 'detail') {
            if ($param2 == 'laporan_mingguan') {
                $id_pengaju = decrypt($param3);

                // Cek apakah $param4 valid, jika tidak, set 0
                $week_offset = (isset($param4) && is_numeric($param4)) ? (int)$param4 : 0;

                // Hitung Senin dan Jumat dalam minggu berdasarkan offset
                $monday = date('Y-m-d', strtotime("monday this week +$week_offset week"));
                $friday = date('Y-m-d', strtotime("friday this week +$week_offset week"));

                // Hitung minggu keberapa dalam bulan
                $week_number = ceil(date('d', strtotime($monday)) / 7);
                //$month_year = date('F Y', strtotime($monday));
                $month_year = $this->convertBulan(date('F Y', strtotime($monday)));


                // Ambil data laporan dalam rentang minggu ini
                $page_data['data_detail'] = $this->md_laporan->getLaporanPerMinggu($monday, $friday, $id_pengaju);

                // Navigasi minggu
                $page_data['week_offset'] = $week_offset;
                $page_data['week_number'] = $week_number;
                $page_data['month_year'] = $month_year;
                $page_data['id_pengaju'] = $param3;
                $page_data['switch'] = $this->id_navbar();
                $page_data['data_job'] = $this->md_laporan->getPengguna($id_pengaju);

                $page_data['page_name'] = 'laporan/v_lap_detail';
                $page_data['page_title'] = 'Laporan Mingguan';
                $page_data['page_desc'] = 'Detail Laporan Mingguan';

                $this->load->view('index', $page_data);
            } else if ($param2 == 'laporan') {
                $id_pengaju = decrypt($param3);

                // Cek apakah $param4 valid, jika tidak, set 0
                $week_offset = (isset($param4) && is_numeric($param4)) ? (int)$param4 : 0;

                // Dapatkan hari ini, lalu cari Senin pada minggu saat ini, lalu tambahkan offset minggu
                $monday = date('Y-m-d', strtotime("monday this week $week_offset week"));
                $friday = date('Y-m-d', strtotime("sunday this week $week_offset week"));

                $startDate = date('d-m-Y', strtotime("monday this week", strtotime("$week_offset week")));
                $endDate = date('d-m-Y', strtotime("sunday this week", strtotime("$week_offset week")));

                $page_data['data_detail'] = $this->md_laporan->getLaporanMingguan($monday, $friday, $id_pengaju);

                $page_data['switch'] = $this->id_navbar();
                // Navigasi minggu
                $page_data['week_offset'] = $week_offset;
                $page_data['startDate'] = $startDate;
                $page_data['endDate'] = $endDate;

                $page_data['id_pengaju'] = $param3;
                $page_data['switch'] = $this->id_navbar();
                $page_data['data_job'] = $this->md_laporan->getPengguna($id_pengaju);

                $page_data['page_name'] = 'laporan/v_lap_detail_new';
                $page_data['page_title'] = 'Laporan Mingguan';
                $page_data['page_desc'] = 'Detail Laporan Mingguan';

                $this->load->view('index', $page_data);
            } else if ($param2 == 'laporan_detail') {
                $id_pengaju = decrypt($param3);

                // Cek apakah $param4 valid, jika tidak, set 0
                $week_offset = (isset($param4) && is_numeric($param4)) ? (int)$param4 : 0;

                // Dapatkan hari ini, lalu cari Senin pada minggu saat ini, lalu tambahkan offset minggu
                $monday = date('Y-m-d', strtotime("monday this week $week_offset week"));
                $friday = date('Y-m-d', strtotime("sunday this week $week_offset week"));

                $startDate = date('d-m-Y', strtotime("monday this week", strtotime("$week_offset week")));
                $endDate = date('d-m-Y', strtotime("sunday this week", strtotime("$week_offset week")));

                $page_data['data_detail'] = $this->md_laporan->getLaporanMingguanRev1($monday, $friday, $id_pengaju);
                $page_data['data_pencapaian'] = $this->md_laporan->getPencapaianMingguanRev1($monday, $friday, $id_pengaju);

                $page_data['switch'] = $this->id_navbar();
                // Navigasi minggu
                $page_data['week_offset'] = $week_offset;
                $page_data['startDate'] = $startDate;
                $page_data['endDate'] = $endDate;

                $page_data['id_pengaju'] = $param3;
                $page_data['switch'] = $this->id_navbar();
                $page_data['data_job'] = $this->md_laporan->getPengguna($id_pengaju);

                $page_data['page_name'] = 'laporan/v_lap_detail_rev1';
                $page_data['page_title'] = 'Laporan Mingguan';
                $page_data['page_desc'] = 'Detail Laporan Mingguan';

                $this->load->view('index', $page_data);
            } else if ($param2 == 'laporan_detail_rev2') {
                $id_pengaju = decrypt($param3);

                // Cek apakah $param4 valid, jika tidak, set 0
                $week_offset = (isset($param4) && is_numeric($param4)) ? (int)$param4 : 0;

                // Hitung rentang tanggal minggu secara presisi berdasarkan offset
                $base_monday = strtotime("monday this week");
                $monday_ts = $base_monday + ($week_offset * 7 * 86400);
                $sunday_ts = $monday_ts + (6 * 86400);
                $wednesday_ts = $monday_ts + (2 * 86400);

                $monday = date('Y-m-d', $monday_ts);
                $friday = date('Y-m-d', $sunday_ts);
                $wednesday = date('Y-m-d', $wednesday_ts);

                $startDate = date('d-m-Y', $monday_ts);
                $endDate = date('d-m-Y', $sunday_ts);

                $page_data['data_detail'] = $this->md_laporan->getLaporanMingguanRev2($monday, $friday, $id_pengaju);
                if (empty($page_data['data_detail'])) {
                    $page_data['data_detail'] = $this->md_laporan->getLaporanMingguanRev1($monday, $friday, $id_pengaju);
                }
                if (empty($page_data['data_detail'])) {
                    $page_data['data_detail'] = $this->md_laporan->getLaporanPerMinggu($monday, $friday, $id_pengaju);
                }

                // Ambil data nilai_point (digabung per minggu agar nilai A & B tidak saling menimpa)
                $page_data['nilai_point_map'] = $this->md_laporan->getNilaiPointMap($id_pengaju, $monday, $friday);
                $page_data['monday'] = $monday;
                $page_data['friday'] = $friday;
                $page_data['data_detail_pencapaian'] = $this->md_laporan->getPencapaianPerMingguRev2($monday, $friday, $id_pengaju);
                $page_data['data_project_selesai'] = $this->md_laporan->getProjectSelesaiPerMinggu($monday, $friday, $id_pengaju);

                $penilaian_umum = $this->md_laporan->getPenilaianUmum($id_pengaju, $wednesday, $monday, $friday);
                if (empty($penilaian_umum) || !is_object($penilaian_umum)) {
                    $penilaian_umum = (object)[
                        'nilaia1' => '', 'nilaib1' => '', 'catatana1' => '', 'catatanb1' => '',
                        'nilaia2' => '', 'nilaib2' => '', 'catatana2' => '', 'catatanb2' => '',
                        'nilaia3' => '', 'nilaib3' => '', 'catatana3' => '', 'catatanb3' => '',
                        'nilaia4' => '', 'nilaib4' => '', 'catatana4' => '', 'catatanb4' => '',
                        'nilaia5' => '', 'nilaib5' => '', 'catatana5' => '', 'catatanb5' => '',
                    ];
                }
                $page_data['penilaian_umum'] = $penilaian_umum;

                // Navigasi minggu
                $page_data['week_offset'] = $week_offset;
                $page_data['wednesday'] = $wednesday;
                $page_data['startDate'] = $startDate;
                $page_data['endDate'] = $endDate;

                $page_data['id_pengaju'] = $param3;
                $page_data['switch'] = $this->id_navbar();
                $page_data['data_job'] = $this->md_laporan->getPengguna($id_pengaju);

                $page_data['page_name'] = 'laporan/v_lap_detail_rev2';
                $page_data['page_title'] = 'Laporan Mingguan';
                $page_data['page_desc'] = 'Detail Laporan Mingguan';

                $this->load->view('index', $page_data);
            } else if ($param2 == 'my_detail_nilai') {
                $id_pengaju = decrypt($param3);

                // Cek apakah $param4 valid, jika tidak, set 0
                $week_offset = (isset($param4) && is_numeric($param4)) ? (int)$param4 : 0;

                // Dapatkan hari ini, lalu cari Senin pada minggu saat ini, lalu tambahkan offset minggu
                $monday = date('Y-m-d', strtotime("monday this week $week_offset week"));
                $friday = date('Y-m-d', strtotime("sunday this week $week_offset week"));

                $startDate = date('d-m-Y', strtotime("monday this week", strtotime("$week_offset week")));
                $endDate = date('d-m-Y', strtotime("sunday this week", strtotime("$week_offset week")));

                $page_data['data_detail'] = $this->md_laporan->getLaporanMingguanRev1($monday, $friday, $id_pengaju);
                $page_data['data_pencapaian'] = $this->md_laporan->getPencapaianMingguanRev1($monday, $friday, $id_pengaju);

                $page_data['switch'] = $this->id_navbar();
                // Navigasi minggu
                $page_data['week_offset'] = $week_offset;
                $page_data['startDate'] = $startDate;
                $page_data['endDate'] = $endDate;

                $page_data['id_pengaju'] = $param3;
                $page_data['switch'] = $this->id_navbar();
                $page_data['data_job'] = $this->md_laporan->getPengguna($id_pengaju);

                $page_data['page_name'] = 'laporan/v_my_detail_nilai';
                $page_data['page_title'] = 'Laporan Mingguan';
                $page_data['page_desc'] = 'Detail Laporan Mingguan';

                $this->load->view('index', $page_data);
            } else if ($param2 == 'my_detail_nilai_rev2') {
                $id_pengaju = decrypt($param3);

                // Cek apakah $param4 valid, jika tidak, set 0
                $week_offset = (isset($param4) && is_numeric($param4)) ? (int)$param4 : 0;

                // Hitung rentang tanggal minggu secara presisi berdasarkan offset
                $base_monday = strtotime("monday this week");
                $monday_ts = $base_monday + ($week_offset * 7 * 86400);
                $sunday_ts = $monday_ts + (6 * 86400);
                $wednesday_ts = $monday_ts + (2 * 86400);

                $monday = date('Y-m-d', $monday_ts);
                $friday = date('Y-m-d', $sunday_ts);
                $wednesday = date('Y-m-d', $wednesday_ts);

                $startDate = date('d-m-Y', $monday_ts);
                $endDate = date('d-m-Y', $sunday_ts);

                $page_data['monday'] = $monday;
                $page_data['friday'] = $friday;
                $page_data['Sunday'] = $friday;

                $page_data['data_detail'] = $this->md_laporan->getLaporanMingguanRev2($monday, $friday, $id_pengaju);
                if (empty($page_data['data_detail'])) {
                    $page_data['data_detail'] = $this->md_laporan->getLaporanMingguanRev1($monday, $friday, $id_pengaju);
                }
                if (empty($page_data['data_detail'])) {
                    $page_data['data_detail'] = $this->md_laporan->getLaporanPerMinggu($monday, $friday, $id_pengaju);
                }

                // Ambil data nilai_point (digabung per minggu agar nilai A & B tidak saling menimpa)
                $page_data['nilai_point_map'] = $this->md_laporan->getNilaiPointMap($id_pengaju, $monday, $friday);
                $page_data['monday'] = $monday;
                $page_data['friday'] = $friday;
                $page_data['data_detail_pencapaian'] = $this->md_laporan->getPencapaianPerMingguRev2($monday, $friday, $id_pengaju);
                $page_data['data_project_selesai'] = $this->md_laporan->getProjectSelesaiPerMinggu($monday, $friday, $id_pengaju);

                $page_data['switch'] = $this->id_navbar();

                $penilaian_umum     = $this->md_laporan->getPenilaianUmum($id_pengaju, $wednesday, $monday, $friday);
                if (empty($penilaian_umum) || !is_object($penilaian_umum)) {
                    $penilaian_umum = (object)[
                        'nilaia1' => '', 'nilaib1' => '', 'catatana1' => '', 'catatanb1' => '',
                        'nilaia2' => '', 'nilaib2' => '', 'catatana2' => '', 'catatanb2' => '',
                        'nilaia3' => '', 'nilaib3' => '', 'catatana3' => '', 'catatanb3' => '',
                        'nilaia4' => '', 'nilaib4' => '', 'catatana4' => '', 'catatanb4' => '',
                        'nilaia5' => '', 'nilaib5' => '', 'catatana5' => '', 'catatanb5' => '',
                    ];
                }
                $page_data['penilaian_umum'] = $penilaian_umum;

                // Navigasi minggu
                $page_data['week_offset'] = $week_offset;
                //untuk save ke nilai point
                $page_data['wednesday'] = $wednesday;
                $page_data['startDate'] = $startDate;
                $page_data['endDate'] = $endDate;

                $page_data['id_pengaju'] = $param3;
                $page_data['switch'] = $this->id_navbar();
                $page_data['data_job'] = $this->md_laporan->getPengguna($id_pengaju);

                $page_data['page_name'] = 'laporan/v_my_detail_nilai_rev2';
                $page_data['page_title'] = 'Laporan Mingguan';
                $page_data['page_desc'] = 'Detail Laporan Mingguan';

                $this->load->view('index', $page_data);
            }
        } else if ($param == 'list') {
            if ($param2 == 'my_data') {
                /*$page_data['switch'] = $this->id_navbar();
                $page_data['list_nama'] = $this->md_laporan->getBywhereActive();
                $page_data['list_job'] = $this->md_laporan->getByJobs(sessPenggunaId());
                $page_data['page_name'] = 'laporan/v_my_lap';
                $page_data['page_title'] = 'Laporan Mingguan';
                $page_data['page_desc'] = 'Management Laporan Mingguan';

                $this->load->view('index', $page_data);*/
                $id_pengaju = sessPenggunaId();

                // Cek apakah $param4 valid, jika tidak, set 0
                $week_offset = (isset($param3) && is_numeric($param3)) ? (int)$param3 : 0;

                // Hitung Senin dan Jumat dalam minggu berdasarkan offset
                $monday = date('Y-m-d', strtotime("monday this week +$week_offset week"));
                $friday = date('Y-m-d', strtotime("friday this week +$week_offset week"));

                // Hitung minggu keberapa dalam bulan
                $week_number = ceil(date('d', strtotime($monday)) / 7);
                //$month_year = date('F Y', strtotime($monday));
                $month_year = $this->convertBulan(date('F Y', strtotime($monday)));


                // Ambil data laporan dalam rentang minggu ini
                $page_data['data_detail'] = $this->md_laporan->getLaporanPerMinggu($monday, $friday, $id_pengaju);

                // Navigasi minggu
                $page_data['week_offset'] = $week_offset;
                $page_data['week_number'] = $week_number;
                $page_data['month_year'] = $month_year;
                $page_data['switch'] = $this->id_navbar();

                $page_data['list_nama'] = $this->md_laporan->getBywhereActive();
                $page_data['list_job'] = $this->md_laporan->getByJobs(sessPenggunaId());
                $page_data['page_name'] = 'laporan/v_my_lap';
                $page_data['page_title'] = 'Laporan Mingguan';
                $page_data['page_desc'] = 'Detail Laporan Mingguan';

                $this->load->view('index', $page_data);
            } else if ($param2 == 'my') {
                $id_pengaju = sessPenggunaId();

                $week_offset = (isset($param3) && is_numeric($param3)) ? (int)$param3 : 0;

                // Dapatkan hari ini, lalu cari Senin pada minggu saat ini, lalu tambahkan offset minggu
                $monday = date('Y-m-d', strtotime("monday this week $week_offset week"));
                $friday = date('Y-m-d', strtotime("sunday this week $week_offset week"));

                $startDate = date('d-m-Y', strtotime("monday this week", strtotime("$week_offset week")));
                $endDate = date('d-m-Y', strtotime("sunday this week", strtotime("$week_offset week")));

                $page_data['data_detail'] = $this->md_laporan->getLaporanMingguan($monday, $friday, $id_pengaju);

                $page_data['switch'] = $this->id_navbar();
                // Navigasi minggu
                $page_data['week_offset'] = $week_offset;
                $page_data['startDate'] = $startDate;
                $page_data['endDate'] = $endDate;

                $page_data['list_nama'] = $this->md_laporan->getBywhereActive();
                $page_data['list_job'] = $this->md_laporan->getByJobs(sessPenggunaId());
                $page_data['page_name'] = 'laporan/v_my_lap_new';
                $page_data['page_title'] = 'Laporan Mingguan';
                $page_data['page_desc'] = 'Detail Laporan Mingguan';

                $this->load->view('index', $page_data);
            } else if ($param2 == 'mydata') {
                $id_pengaju = sessPenggunaId();

                $week_offset = (isset($param3) && is_numeric($param3)) ? (int)$param3 : 0;

                // Dapatkan hari ini, lalu cari Senin pada minggu saat ini, lalu tambahkan offset minggu
                $monday = date('Y-m-d', strtotime("monday this week $week_offset week"));
                $friday = date('Y-m-d', strtotime("sunday this week $week_offset week"));

                $startDate = date('d-m-Y', strtotime("monday this week", strtotime("$week_offset week")));
                $endDate = date('d-m-Y', strtotime("sunday this week", strtotime("$week_offset week")));

                $page_data['data_detail'] = $this->md_laporan->getLaporanMingguanRev1($monday, $friday, $id_pengaju);
                $page_data['data_pencapaian'] = $this->md_laporan->getPencapaianMingguanRev1($monday, $friday, $id_pengaju);

                $page_data['switch'] = $this->id_navbar();
                // Navigasi minggu
                $page_data['week_offset'] = $week_offset;
                $page_data['startDate'] = $startDate;
                $page_data['endDate'] = $endDate;


                $page_data['list_nama'] = $this->md_laporan->getBywhereActive();
                $page_data['list_job'] = $this->md_laporan->getByJobs(sessPenggunaId());
                $page_data['page_name'] = 'laporan/v_my_lap_rev1';
                $page_data['page_title'] = 'Laporan Mingguan';
                $page_data['page_desc'] = 'Detail Laporan Mingguan';

                $this->load->view('index', $page_data);
            } else if ($param2 == 'rev2') {
                $id_pengaju = sessPenggunaId();

                $week_offset = (isset($param3) && is_numeric($param3)) ? (int)$param3 : 0;

                // Dapatkan hari ini, lalu cari Senin pada minggu saat ini, lalu tambahkan offset minggu
                // $monday = date('Y-m-d', strtotime("monday this week", strtotime("$week_offset week")));
                // $friday = date('Y-m-d', strtotime("sunday this week", strtotime("$week_offset week")));

                // $startDate = date('d-m-Y', strtotime("monday this week", strtotime("$week_offset week")));
                // $endDate = date('d-m-Y', strtotime("sunday this week", strtotime("$week_offset week")));
                
                                // Hitung rentang tanggal minggu secara presisi berdasarkan offset
                $base_monday = strtotime("monday this week");
                $monday_ts = $base_monday + ($week_offset * 7 * 86400);
                $sunday_ts = $monday_ts + (6 * 86400);
                $wednesday_ts = $monday_ts + (2 * 86400);

                $monday = date('Y-m-d', $monday_ts);
                $friday = date('Y-m-d', $sunday_ts);
                $wednesday = date('Y-m-d', $wednesday_ts);

                $startDate = date('d-m-Y', $monday_ts);
                $endDate = date('d-m-Y', $sunday_ts);

                // Ambil data nilai_point (digabung per minggu agar nilai A & B tidak saling menimpa)
                $page_data['nilai_point_map'] = $this->md_laporan->getNilaiPointMap($id_pengaju, $monday, $friday);
                $page_data['monday'] = $monday;
                $page_data['friday'] = $friday;

                // $page_data['data_detail'] = $this->md_laporan->getLaporanMingguanRev2($monday, $friday, $id_pengaju);
                
                $page_data['data_detail'] = $this->md_laporan->getLaporanMingguanRev2($monday, $friday, $id_pengaju);
                if (empty($page_data['data_detail'])) {
                    $page_data['data_detail'] = $this->md_laporan->getLaporanMingguanRev1($monday, $friday, $id_pengaju);
                }
                if (empty($page_data['data_detail'])) {
                    $page_data['data_detail'] = $this->md_laporan->getLaporanPerMinggu($monday, $friday, $id_pengaju);
                }
                $page_data['data_detail_pencapaian'] = $this->md_laporan->getPencapaianPerMingguRev2($monday, $friday, $id_pengaju);
                $page_data['data_project_selesai'] = $this->md_laporan->getProjectSelesaiPerMinggu($monday, $friday, $id_pengaju);

                $penilaian_umum     = $this->md_laporan->getPenilaianUmum($id_pengaju, $wednesday, $monday, $friday);
                if (empty($penilaian_umum) || !is_object($penilaian_umum)) {
                    $penilaian_umum = (object)[
                        'nilaia1' => '', 'nilaib1' => '', 'catatana1' => '', 'catatanb1' => '',
                        'nilaia2' => '', 'nilaib2' => '', 'catatana2' => '', 'catatanb2' => '',
                        'nilaia3' => '', 'nilaib3' => '', 'catatana3' => '', 'catatanb3' => '',
                        'nilaia4' => '', 'nilaib4' => '', 'catatana4' => '', 'catatanb4' => '',
                        'nilaia5' => '', 'nilaib5' => '', 'catatana5' => '', 'catatanb5' => '',
                    ];
                }
                $page_data['penilaian_umum'] = $penilaian_umum;
                $page_data['wednesday'] = $wednesday;


                $page_data['switch'] = $this->id_navbar();

                // Navigasi minggu
                $page_data['week_offset'] = $week_offset;
                $page_data['startDate'] = $startDate;
                $page_data['endDate'] = $endDate;



                $page_data['list_nama'] = $this->md_laporan->getBywhereActive();
                $page_data['list_job'] = $this->md_laporan->getByJobs(sessPenggunaId());
                $page_data['data_job'] = $this->md_laporan->getPengguna($id_pengaju);
                $page_data['page_name'] = 'laporan/v_my_lap_rev2';
                $page_data['page_title'] = 'Laporan Mingguan';
                $page_data['page_desc'] = 'Detail Laporan Mingguan';

                $this->load->view('index', $page_data);
            } else if ($param2 == 'all') {
                $page_data['switch']          = $this->id_navbar();
                $page_data['list_nama']     = $this->md_laporan->getAllPenggunaAktif();
                $page_data['page_name']     = 'laporan/v_lap_new';
                $page_data['page_title']    = 'Laporan Mingguan';
                $page_data['page_desc']     = 'Management Laporan Mingguan';
                $this->load->view('index', $page_data);
            } else if ($param2 == 'all_data') {
                $page_data['switch']          = $this->id_navbar();
                //$page_data['list_nama']     = $this->md_laporan->getAllPenggunaAktif();
                $page_data['list_nama'] = $this->md_laporan->getBywhereActive();
                $page_data['page_name']     = 'laporan/v_lap_rev1';
                $page_data['page_title']    = 'Laporan Mingguan';
                $page_data['page_desc']     = 'Management Laporan Mingguan';
                $this->load->view('index', $page_data);
            } else if ($param2 == 'all_rev2') {
                $page_data['switch']          = $this->id_navbar();
                //$page_data['list_nama']     = $this->md_laporan->getAllPenggunaAktif();
                $page_data['list_nama'] = $this->md_laporan->getBywhereActive();
                $page_data['page_name']     = 'laporan/v_lap_rev2';
                $page_data['page_title']    = 'Laporan Mingguan';
                $page_data['page_desc']     = 'Management Laporan Mingguan';
                $this->load->view('index', $page_data);
            } else if ($param2 == 'nilai') {

                $week_offset = (isset($param3) && is_numeric($param3)) ? (int)$param3 : 0;

                // Format tanggal harus Y-m-d agar sesuai dengan database
                $monday = date('Y-m-d', strtotime("monday this week $week_offset week"));
                $friday = date('Y-m-d', strtotime("friday this week", strtotime("$week_offset week")));

                $page_data['switch'] = $this->id_navbar();
                $page_data['week_offset'] = $week_offset;
                $page_data['startDate'] = $monday; // Format sudah Y-m-d
                $page_data['endDate'] = $friday; // Format sudah Y-m-d

                $page_data['data_detail'] = $this->md_laporan->getAllNilai($monday, $friday);

                $page_data['page_name'] = 'laporan/v_lap_nilai';
                $page_data['page_title'] = 'Laporan Mingguan';
                $page_data['page_desc'] = 'Management Laporan Mingguan';
                $this->load->view('index', $page_data);
            } else if ($param2 == 'mynilai') {
                $page_data['switch']          = $this->id_navbar();
                $page_data['page_name']     = 'laporan/v_my_lap_nilai';
                $page_data['page_title']    = 'Laporan Mingguan';
                $page_data['page_desc']     = 'Management Data Laporan Mingguan';
                $this->load->view('index', $page_data);
            } else if ($param2 == 'my_nilai_rev2') {
                $page_data['switch']          = $this->id_navbar();
                $page_data['page_name']     = 'laporan/v_my_lap_nilai_rev2';
                $page_data['page_title']    = 'Laporan Mingguan';
                $page_data['page_desc']     = 'Management Data Laporan Mingguan';
                $this->load->view('index', $page_data);
            }
        }
    }

    private function convertBulan($date)
    {
        $bulanInggris = [
            'January' => 'Januari',
            'February' => 'Februari',
            'March' => 'Maret',
            'April' => 'April',
            'May' => 'Mei',
            'June' => 'Juni',
            'July' => 'Juli',
            'August' => 'Agustus',
            'September' => 'September',
            'October' => 'Oktober',
            'November' => 'November',
            'December' => 'Desember'
        ];

        foreach ($bulanInggris as $en => $id) {
            if (strpos($date, $en) !== false) {
                return str_replace($en, $id, $date);
            }
        }

        return $date;
    }




    //ADD
    public function add()
    {
        grantAccessFor('all');

        $data['id_pengaju']        = sessPenggunaId();
        $data['tanggal']           = date_db_format($this->input->post('tanggal', TRUE));
        //$data['jobdesc']           = $this->input->post('jobdesc', TRUE);
        $lainnya                   = $this->input->post('jobdesc', TRUE);
        if ($lainnya == "0") {
            // Jika opsi "Lainnya" dipilih, ambil nilai dari input teks "keterangan_konfirmasi"
            $data['id_job']        = 0;
            $data['jobdesc']       = $this->input->post('jobdesc_text'); //$this->input->post('keterangan_konfirmasi', TRUE);
        } else {
            // Jika opsi selain "Lainnya" dipilih, ambil nilai dari dropdown "Jobdesc"
            $data['id_job']        = $lainnya;
            $data['jobdesc']       = $this->input->post('jobdesc_text');
        }
        $data['jenis']             = $this->input->post('jenis', TRUE) ?: 'JOBDESK RUTIN';
        $data['kendala']           = $this->input->post('kendala', TRUE) ?: 'Tidak Ada';
        $data['solusi']            = $this->input->post('solusi', TRUE);
        $data['progress']          = $this->input->post('progress', TRUE);
        $data['status_pekerjaan']  = $this->input->post('status_pekerjaan', TRUE) ?: 'SELESAI';
        //$data['link']              = $this->input->post('link', TRUE);
        $hasil                   = $this->input->post('hasil', TRUE);
        if ($hasil == "1") {
            $data['link']          = $this->input->post('link', TRUE);
        } else if ($hasil == "2") {
            $data['ket_hasil']     = $this->input->post('ket_hasil');
        }
        $data['pihak']             = $this->input->post('pihak', TRUE);
        $data['keterangan']        = $this->input->post('keterangan', TRUE);
        $this->md_laporan->add($data);


        /** LOG */
        addLog('Laporan', 'Menambah Laporan Mingguan');
        ajaxReturnDie('success', 'Berhasil Disimpan', TRUE);
    }

    //Add Per Jobdesc
    public function add2()
    {
        grantAccessFor('all');

        $data['id_pengaju']        = sessPenggunaId();
        $data['tanggal']           = date_db_format($this->input->post('tanggal', TRUE));
        $data['id_job']            = $this->input->post('jobdesc');
        $data['jenis']             = $this->input->post('jenis', TRUE) ?: 'JOBDESK RUTIN';
        $data['kendala']           = $this->input->post('kendala', TRUE) ?: 'Tidak Ada';
        $data['solusi']            = $this->input->post('solusi', TRUE);
        $data['progress']          = $this->input->post('progress', TRUE);
        $data['status_pekerjaan']  = $this->input->post('status_pekerjaan', TRUE) ?: 'SELESAI';
        //$data['link']              = $this->input->post('link', TRUE);
        $lainnya                   = $this->input->post('hasil2', TRUE);
        if ($lainnya == "1") {
            $data['link']          = $this->input->post('link', TRUE);
        } else if ($lainnya == "2") {
            $data['ket_hasil']     = $this->input->post('ket_hasil');
        }
        $data['pihak']             = $this->input->post('pihak2', TRUE);
        $data['keterangan']        = $this->input->post('keterangan', TRUE);
        $this->md_laporan->add($data);


        /** LOG */
        addLog('Laporan', 'Menambah Laporan Mingguan');
        ajaxReturnDie('success', 'Berhasil Disimpan', TRUE);
    }


    public function addRev1()
    {
        grantAccessFor('all');

        $data['id_pengaju']        = sessPenggunaId();
        //$data['tanggal']	       = date_db_format($this->input->post('tanggal', TRUE));
        $tgl_input                 = $this->input->post('tanggal', TRUE);
        $data['tanggal']           = $tgl_input ? date_db_format($tgl_input) : date('Y-m-d');
        $data['id_job']            = $this->input->post('jobdesc');
        $data['jenis']             = $this->input->post('jenis', TRUE) ?: 'JOBDESK RUTIN';
        $data['progress']          = $this->input->post('progress', TRUE);
        $data['status_pekerjaan']  = $this->input->post('status_pekerjaan', TRUE) ?: 'SELESAI';
        //$data['link']              = $this->input->post('link', TRUE);
        $lainnya                   = $this->input->post('hasil2', TRUE);
        if ($lainnya == "1") {
            $data['link']          = $this->input->post('link', TRUE);
        } else if ($lainnya == "2") {
            $data['ket_hasil']     = $this->input->post('ket_hasil');
        }
        $data['pihak']             = $this->input->post('pihak2', TRUE);
        $data['keterangan']        = $this->input->post('keterangan', TRUE);
        $data['pencapaian']        = $this->input->post('pencapaian', TRUE) ?: '1';
        $this->md_laporan->add($data);


        /** LOG */
        addLog('Laporan', 'Menambah Laporan Mingguan');
        ajaxReturnDie('success', 'Berhasil Disimpan', TRUE);
    }


    //Add Per Jobdesc with Pencapaian
    public function addRev2()
    {
        grantAccessFor('all');


        $week_offset = $this->input->post('week_offset7', TRUE);
        $week_offset = $week_offset !== null && $week_offset !== '' ? (int)$week_offset : 0;

                $base_monday = strtotime("monday this week");
        $monday_ts = $base_monday + ($week_offset * 7 * 86400);
        $sunday_ts = $monday_ts + (6 * 86400);

        $monday = date('Y-m-d', $monday_ts);
        $friday = date('Y-m-d', $sunday_ts);

        $data['id_pengaju']        = sessPenggunaId();
        //$data['tanggal']	       = date_db_format($this->input->post('tanggal', TRUE));
        $tgl_input                 = $this->input->post('tanggal', TRUE);
        $data['tanggal']           = $tgl_input ? date_db_format($tgl_input) : date('Y-m-d');
        $data['id_job']            = $this->input->post('jobdesc');
        $data['jenis']             = $this->input->post('jenis', TRUE) ?: 'JOBDESK RUTIN';
        $data['progress']          = $this->input->post('progress', TRUE);
        $data['status_pekerjaan']  = $this->input->post('status_pekerjaan', TRUE) ?: 'SELESAI';
        //$data['link']              = $this->input->post('link', TRUE);
        $lainnya                   = $this->input->post('hasil2', TRUE);
        if ($lainnya == "1") {
            $data['link']          = $this->input->post('link', TRUE);
        } else if ($lainnya == "2") {
            $data['ket_hasil']     = $this->input->post('ket_hasil');
        }
        $data['pihak']             = $this->input->post('pihak2', TRUE);
        $data['keterangan']        = $this->input->post('keterangan', TRUE);
        $data['pencapaian']        = $this->input->post('pencapaian', TRUE) ?: '1';

        //Validasi Agar Tidak ada lagi yang submit diluar PRIODE
        if (strtotime($data['tanggal']) < strtotime($monday) || strtotime($data['tanggal']) > strtotime($friday)) {
            // Jika user klik "Lanjutkan Simpan", akan ada input force_save=1
            if ($this->input->post('force_save') != '1') {
                $monday_disp = date('d-m-Y', strtotime($monday));
                $friday_disp = date('d-m-Y', strtotime($friday));

                ajaxReturnDie('confirm', "Tanggal yang Anda pilih berada di luar periode laporan mingguan ({$monday_disp} s/d {$friday_disp}). Apakah Anda ingin melanjutkan simpan?", FALSE);
            }
        }


        $this->md_laporan->add($data);


        /** LOG */
        addLog('Laporan', 'Menambah Laporan Mingguan');
        ajaxReturnDie('success', 'Berhasil Disimpan', TRUE);
    }

    public function addPencapaian()
    {
        grantAccessFor('all');

        $data['id_pengguna']        = sessPenggunaId();
        $tgl_input                 = $this->input->post('tanggal', TRUE);
        $data['tanggal']           = $tgl_input ? date_db_format($tgl_input) : date('Y-m-d');
        $data['detail']            = $this->input->post('detail');
        $lainnya                   = $this->input->post('hasil3', TRUE);
        if ($lainnya == "1") {
            $data['link']          = $this->input->post('link', TRUE);
        } else if ($lainnya == "2") {
            $data['keterangan']     = $this->input->post('keterangan');
        }
        $this->md_laporan->addPencapaian($data);


        /** LOG */
        addLog('Pencapaian', 'Menambah Pencapaian Mingguan');
        ajaxReturnDie('success', 'Berhasil Disimpan', TRUE);
    }


    public function edit($param1)
    {
        grantAccessFor('all');
        $id = decrypt($param1);
        $dt = $this->md_laporan->getById($id);
        foreach ($dt as $row) {
            $row->id = encrypt($row->id);
        }
        echo json_encode($dt);
        die;
    }

    public function editPencapaian($param1)
    {
        grantAccessFor('all');
        $id = decrypt($param1);
        $dt = $this->md_laporan->getByIdPencapaian($id);
        foreach ($dt as $row) {
            $row->id = encrypt($row->id);
        }
        echo json_encode($dt);
        die;
    }

    public function editPenilai($param1 = "")
    {
        grantAccessFor('all');

        if (empty($param1) || $param1 == 'undefined') {
            echo json_encode([]);
            die;
        }

        $id = decrypt($param1);

        // Validasi tambahan jika decrypt gagal
        if (!$id) {
            echo json_encode([]);
            die;
        }

        $dt = $this->md_laporan->getByIdPenilai($id);
        foreach ($dt as $row) {
            $row->id = encrypt($row->id);
        }
        echo json_encode($dt);
        die;
    }

    public function updatePenilai()
    {
        grantAccessFor('all');

        // 1. Ambil Data
        // id_pelanggan adalah ID Transaksi (Laporan Penilai ID)
        $id_enkripsi    = $this->input->post('id_pelanggan');

        // id_pengguna_hidden adalah ID Pegawai yang sedang diedit (WAJIB ADA)
        $id_pengguna    = $this->input->post('id_pengguna_hidden', TRUE);

        $penilai_b      = $this->input->post('penilai_b', TRUE);

        // 2. Validasi
        if (empty($penilai_b)) {
            ajaxReturnDie('error', 'Nama Penilai wajib dipilih!', FALSE);
        }
        if (empty($id_pengguna)) {
            ajaxReturnDie('error', 'ID Pegawai tidak terdeteksi. Silakan refresh halaman dan coba lagi.', FALSE);
        }

        // 3. Default Penilai A = 69
        $penilai_a_default = 69;

        // 4. Cek Logika: Apakah pegawai ini SUDAH punya settingan penilai?
        // Kita cek berdasarkan id_pengguna, bukan berdasarkan id transaksi, untuk menghindari duplikat
        $existing_data = $this->db->get_where('laporan_penilai', ['id_pengguna' => $id_pengguna])->row();

        if ($existing_data) {
            // === KASUS UPDATE ===
            // Jika data settingan sudah ada untuk pegawai ini, kita UPDATE baris tersebut
            $data_update = [
                'penilai_a' => $penilai_a_default,
                'penilai_b' => $penilai_b
            ];

            $this->db->where('id', $existing_data->id);
            $this->db->update('laporan_penilai', $data_update);
            $aksi = 'Memperbarui';
        } else {
            // === KASUS INSERT ===
            // Jika belum ada, kita INSERT baru
            $data_insert = [
                'id_pengguna' => $id_pengguna,
                'penilai_a'   => $penilai_a_default,
                'penilai_b'   => $penilai_b
            ];

            $this->db->insert('laporan_penilai', $data_insert);
            $aksi = 'Menambah Baru';
        }

        // 5. Cek Error Database
        if ($this->db->error()['code']) {
            ajaxReturnDie('error', 'Database Error: ' . $this->db->error()['message'], FALSE);
        }

        /** LOG & RESPONSE */
        addLog('Update Penilai', "$aksi Penilai untuk Pegawai ID: $id_pengguna");

        ajaxReturnDie('success', 'Data berhasil disimpan.', TRUE);
    }


    public function edit2($param1)
    {
        grantAccessFor('all');
        $id = $param1;
        $dt = $this->md_laporan->getByIdJob($id);
        foreach ($dt as $row) {
            $row->id = encrypt($row->id);
        }
        echo json_encode($dt);
        die;
    }

    public function update()
    {
        grantAccessFor('all');
        $id = decrypt($this->input->post('id_pelanggan'));
        $data['tanggal']           = date_db_format($this->input->post('tanggal', TRUE));
        //$data['jobdesc']           = $this->input->post('jobdesc', TRUE);
        $lainnya                   = $this->input->post('jobdesc', TRUE);
        if ($lainnya == "0") {
            // Jika opsi "Lainnya" dipilih, ambil nilai dari input teks "keterangan_konfirmasi"
            $data['id_job']        = 0;
            $data['jobdesc']       = $this->input->post('jobdesc_text'); //$this->input->post('keterangan_konfirmasi', TRUE);
        } else {
            // Jika opsi selain "Lainnya" dipilih, ambil nilai dari dropdown "Jobdesc"
            $data['id_job']        = $lainnya;
            $data['jobdesc']       = $this->input->post('jobdesc_text');
        }
        $data['jenis']             = $this->input->post('jenis', TRUE);
        $data['pencapaian']            = $this->input->post('pencapaian', TRUE);
        $data['progress']          = $this->input->post('progress', TRUE);
        $data['status_pekerjaan']  = $this->input->post('status_pekerjaan', TRUE);
        //$data['link']              = $this->input->post('link', TRUE);
        $hasil                   = $this->input->post('hasil', TRUE);
        if ($hasil == "1") {
            $data['link']          = $this->input->post('link', TRUE);
        } else if ($hasil == "2") {
            $data['ket_hasil']     = $this->input->post('ket_hasil');
        }
        $data['pihak']             = $this->input->post('pihak', TRUE);
        $data['keterangan']        = $this->input->post('keterangan', TRUE);

        $this->md_laporan->update($id, $data);

        /** LOG */
        addLog('Update Laporan', 'Memperbarui Laporan Mingguan');
        ajaxReturnDie('success', 'Data berhasil diperbarui', TRUE);
    }


    public function updatePencapaian()
    {
        grantAccessFor('all');
        $id = decrypt($this->input->post('id_pelanggan'));
        $data['tanggal']            = date_db_format($this->input->post('tanggal', TRUE));

        $data['detail']             = $this->input->post('detail', TRUE);
        $hasil                      = $this->input->post('hasil3', TRUE);
        if ($hasil == "1") {
            $data['link']           = $this->input->post('link', TRUE);
        } else if ($hasil == "2") {
            $data['keterangan']     = $this->input->post('keterangan');
        }

        $this->md_laporan->updatePencapaian($id, $data);

        /** LOG */
        addLog('Update Pencapaian', 'Memperbarui Pencapaian Mingguan');
        ajaxReturnDie('success', 'Data berhasil diperbarui', TRUE);
    }

    public function update_nilai1()
    {
        grantAccessFor('all');
        $id = decrypt($this->input->post('id_pelanggan'));

        $data['nilai_a1']    = $this->input->post('nilai_1', TRUE);
        $data['nilai_a2']    = $this->input->post('nilai_2', TRUE);
        $data['nilai_a3']    = $this->input->post('nilai_3', TRUE);
        $data['nilai_a4']    = $this->input->post('nilai_4', TRUE);
        $data['nilai_a5']    = $this->input->post('nilai_5', TRUE);
        $nilai_a             = ($data['nilai_a1'] + $data['nilai_a2'] + $data['nilai_a3'] + $data['nilai_a4'] + $data['nilai_a5']) / 5;
        $data['nilai']       = $nilai_a;


        $this->md_laporan->update($id, $data);

        /** LOG */
        addLog('Update Laporan', 'Mengisi Nilai Laporan A "' . $data['nilai'] . '"');
        ajaxReturnDie('success', 'Data berhasil diperbarui', TRUE);
    }

    public function update_nilai2()
    {
        grantAccessFor('all');
        $id = decrypt($this->input->post('id_pelanggan'));

        $data['nilai_b1']    = $this->input->post('nilai_b1', TRUE);
        $data['nilai_b2']    = $this->input->post('nilai_b2', TRUE);
        $data['nilai_b3']    = $this->input->post('nilai_b3', TRUE);
        $data['nilai_b4']    = $this->input->post('nilai_b4', TRUE);
        $data['nilai_b5']    = $this->input->post('nilai_b5', TRUE);
        $nilai_b             = ($data['nilai_b1'] + $data['nilai_b2'] + $data['nilai_b3'] + $data['nilai_b4'] + $data['nilai_b5']) / 5;
        $data['nilai_b']     = $nilai_b;


        $this->md_laporan->update($id, $data);

        /** LOG */
        addLog('Update Laporan', 'Mengisi Nilai Laporan B "' . $data['nilai_b'] . '"');
        ajaxReturnDie('success', 'Data berhasil diperbarui', TRUE);
    }

    public function update_nilai3()
    {
        grantAccessFor('all');
        $id = decrypt($this->input->post('id_pelanggan'));

        $data['nilai_pa1']    = $this->input->post('nilai_1', TRUE);
        $data['nilai_pa2']    = $this->input->post('nilai_2', TRUE);
        $data['nilai_pa3']    = $this->input->post('nilai_3', TRUE);
        $data['nilai_pa4']    = $this->input->post('nilai_4', TRUE);
        $data['nilai_pa5']    = $this->input->post('nilai_5', TRUE);
        $nilai_pencapaian_a             = ($data['nilai_pa1'] + $data['nilai_pa2'] + $data['nilai_pa3'] + $data['nilai_pa4'] + $data['nilai_pa5']) / 5;
        $data['nilai_pencapaian_a']     = $nilai_pencapaian_a;


        $this->md_laporan->update($id, $data);

        /** LOG */
        addLog('Update Laporan', 'Mengisi Nilai Pencapaian A "' . $data['nilai_pencapaian_a'] . '"');
        ajaxReturnDie('success', 'Data berhasil diperbarui', TRUE);
    }

    public function update_nilai4()
    {
        grantAccessFor('all');
        $id = decrypt($this->input->post('id_pelanggan'));

        $data['nilai_pb1']    = $this->input->post('nilai_1', TRUE);
        $data['nilai_pb2']    = $this->input->post('nilai_2', TRUE);
        $data['nilai_pb3']    = $this->input->post('nilai_3', TRUE);
        $data['nilai_pb4']    = $this->input->post('nilai_4', TRUE);
        $data['nilai_pb5']    = $this->input->post('nilai_5', TRUE);
        $nilai_pencapaian_b             = ($data['nilai_pb1'] + $data['nilai_pb2'] + $data['nilai_pb3'] + $data['nilai_pb4'] + $data['nilai_pb5']) / 5;
        $data['nilai_pencapaian_b']     = $nilai_pencapaian_b;


        $this->md_laporan->update($id, $data);

        /** LOG */
        addLog('Update Laporan', 'Mengisi Nilai Pencapaian B "' . $data['nilai_pencapaian_b'] . '"');
        ajaxReturnDie('success', 'Data berhasil diperbarui', TRUE);
    }

    public function update_catatan1()
    {
        grantAccessFor('all');
        $id = decrypt($this->input->post('id_pelanggan'));

        $data['kendala']    = $this->input->post('catatan', TRUE);


        $this->md_laporan->update($id, $data);

        /** LOG */
        addLog('Update Laporan', 'Mengisi Catatan A "' . $data['kendala'] . '"');
        ajaxReturnDie('success', 'Data berhasil diperbarui', TRUE);
    }

    public function update_catatan2()
    {
        grantAccessFor('all');
        $id = decrypt($this->input->post('id_pelanggan'));

        $data['solusi']    = $this->input->post('catatan', TRUE);


        $this->md_laporan->update($id, $data);

        /** LOG */
        addLog('Update Laporan', 'Mengisi Catatan B "' . $data['solusi'] . '"');
        ajaxReturnDie('success', 'Data berhasil diperbarui', TRUE);
    }

    //======= Send Notif ========
    public function sendNotif()
    {
        grantAccessFor('all');
        // Ambil semua penilai_b 
        $penilaiList = $this->md_laporan->getPenilaiLaporan();

        foreach ($penilaiList as $penilai) {
            $penilai_b      = $penilai->penilai_b;
            $id_pengguna    = $penilai->id_pengguna;
            $ambilData      = $this->md_pengguna->getById($penilai_b);

            if (!empty($ambilData)) {
                $namaTerima = $ambilData[0]->nama;
                $idPenerima = $ambilData[0]->pengguna_id;


                // Kirim notifikasi WA
                $dataWa = [
                    'id'           => $id_pengguna,
                    'idPenerima1' => $idPenerima,
                    'idPenerima2' => '',
                    'namaSurat'   => 'Laporan Mingguan',
                    'penerima'    => $namaTerima
                ];

                $this->notifWaAddSurat(1, $dataWa);
            }
        }

        /** LOG */
        addLog('Laporan Mingguan', 'Send Notif');
        ajaxReturnDie('success', 'Berhasil', TRUE);
    }


    public function notifWaAddSurat($ulang, $detail)
    {
        //ambil data pengaju
        $ambilDataPengaju     = $this->md_pengguna->getById(sessPenggunaId());
        $namaPengaju        = $ambilDataPengaju[0]->nama;


        $id_po         = encrypt($detail['id']);
        $ambilDataEv   = $this->md_pengguna->getById($detail['id']);
        $namaPegawai   = $ambilDataEv[0]->nama;

        $startDate = date('d-m-Y', strtotime("monday last week"));
        $endDate   = date('d-m-Y', strtotime("sunday last week"));


        for ($i = 1; $i <= $ulang; $i++) {
            if ($i == 1) {
                $idpenerima = $detail['idPenerima1'];
            } else if ($i == 2) {
                $idpenerima = $detail['idPenerima2'];
            }

            $dataPenerima     = $this->md_pengguna->getById($idpenerima);
            //abaikan error
            error_reporting(E_ALL & ~E_NOTICE);
            ini_set('display_errors', 0);
            //

            $nope           = $dataPenerima[0]->no_hp;
            $dataWa = [
                'namaSurat'     => urlencode($detail['namaSurat']),
                'noPenerima'     => $nope,
                'namaPegawai'     => urlencode($namaPegawai),
                'namaPengaju'   => urlencode($namaPengaju),
                'link'             => urlencode($id_po),
                'startDate'     => urlencode($startDate),
                'endDate'       => urlencode($endDate),
                'namaPenerima'     => urlencode($detail['penerima'])
            ];
            waLaporan($dataWa);
        }
    }


    //======= Send Notif ========


    //===== Selesai Nilai ======
    public function endPenilaian()
    {
        grantAccessFor('all');

        $id = $this->input->post('id');

        // Kirim notifikasi WA
        $dataWa = [
            'id'           => $id,
            'idPenerima1' => '69',
            'idPenerima2' => GA_USER_ID,
            'idPenerima3' => '',
            'namaSurat'   => 'Laporan Mingguan' //,
            //'penerima'    => '_HR_'
            //'namaPegawai' => $namaPegawai,
            //'smt'         => 'Evaluasi Pegawai',
            //'tahun'       => 'Evaluasi Pegawai'
        ];

        $this->notifWaSimpanSurat(2, $dataWa);

        $ambilDataPengaju     = $this->md_pengguna->getById($id);
        $namaPengaju        = $ambilDataPengaju[0]->nama;




        /** LOG */
        addLog('Laporan Mingguan', 'Selesaikan Penilaian : ' . $$namaPengaju);
        ajaxReturnDie('success', 'Berhasil', TRUE);
    }

    public function notifWaSimpanSurat($ulang, $detail)
    {
        //ambil data pengaju
        $ambilDataPengaju     = $this->md_pengguna->getById(sessPenggunaId());
        $namaPengaju        = $ambilDataPengaju[0]->nama;


        $id_po         = encrypt($detail['id']);


        $dataPenerima3     = $this->md_pengguna->getById($detail['id']);
        $namaPegawai           = $dataPenerima3[0]->nama;

        $startDate = date('d-m-Y', strtotime("monday last week"));
        $endDate   = date('d-m-Y', strtotime("sunday last week"));

        for ($i = 1; $i <= $ulang; $i++) {
            if ($i == 1) {
                $idpenerima = $detail['idPenerima1'];
                $penerima = '_HR and Legal_';
            } else if ($i == 2) {
                $idpenerima = $detail['idPenerima2'];
                $penerima = '_General Affairs_';
            } else if ($i == 3) {
                $idpenerima = $detail['idPenerima3'];
                $penerima = $nama3;
            }

            $dataPenerima     = $this->md_pengguna->getById($idpenerima);
            //abaikan error
            error_reporting(E_ALL & ~E_NOTICE);
            ini_set('display_errors', 0);
            //

            $nope           = $dataPenerima[0]->no_hp;
            $dataWa = [
                'namaSurat'     => urlencode($detail['namaSurat']),
                'noPenerima'     => $nope,
                'namaPegawai'     => urlencode($namaPegawai),
                'namaPengaju'   => urlencode($namaPengaju),
                'link'             => urlencode($id_po),
                'startDate'     => urlencode($startDate),
                'endDate'       => urlencode($endDate),
                'namaPenerima'     => urlencode($penerima)
            ];
            waLaporanSelesai($dataWa);
        }
    }

    //===== Selesai Nilai ======



    //======= Send Notif Rev2 ========
    public function sendNotifRev2()
    {
        grantAccessFor('all');
        // Ambil semua penilai_b 
        $penilaiList = $this->md_laporan->getPenilaiLaporan();

        foreach ($penilaiList as $penilai) {
            $penilai_b      = $penilai->penilai_b;
            $id_pengguna    = $penilai->id_pengguna;
            $ambilData      = $this->md_pengguna->getById($penilai_b);

            if (!empty($ambilData)) {
                $namaTerima = $ambilData[0]->nama;
                $idPenerima = $ambilData[0]->pengguna_id;


                // Kirim notifikasi WA
                $dataWa = [
                    'id'           => $id_pengguna,
                    'idPenerima1' => $idPenerima,
                    'idPenerima2' => '',
                    'namaSurat'   => 'Laporan Mingguan',
                    'penerima'    => $namaTerima
                ];

                $this->notifWaAddSuratRev2(1, $dataWa);
            }
        }

        /** LOG */
        addLog('Laporan Mingguan', 'Send Notif');
        ajaxReturnDie('success', 'Berhasil', TRUE);
    }


    public function notifWaAddSuratRev2($ulang, $detail)
    {
        //ambil data pengaju
        $ambilDataPengaju     = $this->md_pengguna->getById(sessPenggunaId());
        $namaPengaju        = $ambilDataPengaju[0]->nama;


        $id_po         = encrypt($detail['id']);
        $ambilDataEv   = $this->md_pengguna->getById($detail['id']);
        $namaPegawai   = $ambilDataEv[0]->nama;

        $startDate = date('d-m-Y', strtotime("monday last week"));
        $endDate   = date('d-m-Y', strtotime("sunday last week"));


        for ($i = 1; $i <= $ulang; $i++) {
            if ($i == 1) {
                $idpenerima = $detail['idPenerima1'];
            } else if ($i == 2) {
                $idpenerima = $detail['idPenerima2'];
            }

            $dataPenerima     = $this->md_pengguna->getById($idpenerima);
            //abaikan error
            error_reporting(E_ALL & ~E_NOTICE);
            ini_set('display_errors', 0);
            //

            $nope           = $dataPenerima[0]->no_hp;
            $dataWa = [
                'namaSurat'     => urlencode($detail['namaSurat']),
                'noPenerima'     => $nope,
                'namaPegawai'     => urlencode($namaPegawai),
                'namaPengaju'   => urlencode($namaPengaju),
                'link'             => urlencode($id_po),
                'startDate'     => urlencode($startDate),
                'endDate'       => urlencode($endDate),
                'namaPenerima'     => urlencode($detail['penerima'])
            ];
            waLaporanRev2($dataWa);
        }
    }


    //======= Send Notif Rev 2========


    //===== Selesai Nilai Rev 2======
    public function endPenilaianRev2()
    {
        grantAccessFor('all');

        $id = $this->input->post('id');

        // Kirim notifikasi WA
        $dataWa = [
            'id'           => $id,
            'idPenerima1' => '69',
            'idPenerima2' => GA_USER_ID,
            'idPenerima3' => '',
            'namaSurat'   => 'Laporan Mingguan' //,
            //'penerima'    => '_HR_'
            //'namaPegawai' => $namaPegawai,
            //'smt'         => 'Evaluasi Pegawai',
            //'tahun'       => 'Evaluasi Pegawai'
        ];

        $this->notifWaSimpanSuratRev2(2, $dataWa);

        $ambilDataPengaju     = $this->md_pengguna->getById($id);
        $namaPengaju        = $ambilDataPengaju[0]->nama;




        /** LOG */
        addLog('Laporan Mingguan', 'Selesaikan Penilaian : ' . $namaPengaju);
        ajaxReturnDie('success', 'Berhasil', TRUE);
    }

    public function notifWaSimpanSuratRev2($ulang, $detail)
    {
        //ambil data pengaju
        $ambilDataPengaju     = $this->md_pengguna->getById(sessPenggunaId());
        $namaPengaju        = $ambilDataPengaju[0]->nama;


        $id_po         = encrypt($detail['id']);


        $dataPenerima3     = $this->md_pengguna->getById($detail['id']);
        $namaPegawai           = $dataPenerima3[0]->nama;

        $startDate = date('d-m-Y', strtotime("monday last week"));
        $endDate   = date('d-m-Y', strtotime("sunday last week"));

        for ($i = 1; $i <= $ulang; $i++) {
            if ($i == 1) {
                $idpenerima = $detail['idPenerima1'];
                $penerima = '_HR and Legal_';
            } else if ($i == 2) {
                $idpenerima = $detail['idPenerima2'];
                $penerima = '_General Affairs_';
            } else if ($i == 3) {
                $idpenerima = $detail['idPenerima3'];
                $penerima = $nama3;
            }

            $dataPenerima     = $this->md_pengguna->getById($idpenerima);
            //abaikan error
            error_reporting(E_ALL & ~E_NOTICE);
            ini_set('display_errors', 0);
            //

            $nope           = $dataPenerima[0]->no_hp;
            $dataWa = [
                'namaSurat'     => urlencode($detail['namaSurat']),
                'noPenerima'     => $nope,
                'namaPegawai'     => urlencode($namaPegawai),
                'namaPengaju'   => urlencode($namaPengaju),
                'link'             => urlencode($id_po),
                'startDate'     => urlencode($startDate),
                'endDate'       => urlencode($endDate),
                'namaPenerima'     => urlencode($penerima)
            ];
            waLaporanSelesaiRev2($dataWa);
        }
    }

    //===== Selesai Nilai Rev 2======



    //DELETE
    public function delete($id)
    {
        grantAccessFor('all');

        $dtLaporan = $this->md_laporan->getByIdDelete($id);
        $progress  = $dtLaporan->progress;

        // Langsung hapus data
        $this->md_laporan->deleteLaporan($id);


        addLog('Menghapus Laporan', 'Menghapus Laporan : ' . $progress);
        ajaxReturnDie('success', 'Laporan berhasil dihapus', TRUE);
    }

    public function deleteOld($id)
    {
        grantAccessFor('all');

        //$status = $this->input->post('status', TRUE);

        $data = [
            'status' => "3",
        ];


        $this->md_laporan->update($id, $data);

        addLog('Menghapus Laporan', 'Menghapus Laporan  ');
        ajaxReturnDie('success', 'Laporan berhasil dihapus', TRUE);
    }


    public function deletePencapaian($id)
    {
        grantAccessFor('all');

        $dtLaporan = $this->md_laporan->getByIdDeletePencapaian($id);
        $detail    = $dtLaporan->detail;

        // Langsung hapus data
        $this->md_laporan->deletePencapaian($id);


        addLog('Menghapus Pencapaian', 'Menghapus Pencapaian : ' . $detail);
        ajaxReturnDie('success', 'Laporan berhasil dihapus', TRUE);
    }



    public function updateNilai()
    {
        grantAccessFor('all');

        //update detail Stok Opname
        $id_sodetail = $this->input->post('id_sodetail');
        foreach ($id_sodetail as $key => $row) {
            $data['nilai'] = $this->input->post('nilai')[$key];

            $this->md_laporan->update($row, $data);
        }


        //add log
        $aksi = 'Laporan Mingguan';
        $ket = 'Mengisi Nilai';
        addlog($aksi, $ket);

        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
    }

    public function updateNilaiNew()
    {
        grantAccessFor('all');

        $id_sodetail = $this->input->post('id_sodetail');
        $nilai = $this->input->post('nilai');

        foreach ($id_sodetail as $row) {
            if (isset($nilai[$row])) { // Pastikan nilai ada
                $data['nilai'] = $nilai[$row];
                $this->md_laporan->update($row, $data);
            }
        }

        // Add log
        $aksi = 'Laporan Mingguan';
        $ket = 'Mengisi Nilai';
        addlog($aksi, $ket);

        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
    }


    public function inputNilaiLaporanAdm()
    {
        grantAccessFor('all');

        $nilai = $this->input->post('nilaia'); // array point => nilai_a
        $pengguna_id = $this->input->post('pengguna_id');
        if (empty($pengguna_id)) {
            $pengguna_id = $this->input->post('id_pengg');
        }
        $wednesday = $this->input->post('wednesday');
        if (empty($wednesday)) {
            $wednesday = $this->input->post('hari_rabu');
        }

        $hasData = false;

        // 1. Simpan Nilai Laporan Mingguan Nilai A jika ada
        if (!empty($nilai) && is_array($nilai)) {
            // Validasi seluruh input nilai (rentang 60 - 100)
            foreach ($nilai as $point => $val) {
                $val = trim($val);
                if ($val !== '') {
                    if (!is_numeric($val) || $val < 60 || $val > 100) {
                        ajaxReturnDie('error', "Nilai pada Poin $point tidak valid ($val). Nilai harus berada di rentang 60 sampai 100.", FALSE);
                    }
                    $hasData = true;
                }
            }
            $this->md_laporan->saveOrUpdateNilaiAdmBatch($pengguna_id, $wednesday, $nilai);
        }

        // 2. Simpan Nilai Laporan Mingguan Nilai B jika ada
        $nilai_b = $this->input->post('nilaib');
        if (!empty($nilai_b) && is_array($nilai_b)) {
            $pointsB = [];
            foreach ($nilai_b as $point => $val) {
                $val = trim($val);
                if ($val !== '') {
                    if (!is_numeric($val) || $val < 60 || $val > 100) {
                        ajaxReturnDie('error', "Nilai B pada Poin $point tidak valid ($val). Nilai harus berada di rentang 60 sampai 100.", FALSE);
                    }
                    $pointsB[$point] = $val;
                    $hasData = true;
                }
            }
            if (!empty($pointsB)) {
                $this->md_laporan->saveOrUpdateNilaiPenilaiBatch($pengguna_id, $wednesday, $pointsB);
            }
        }

        // 3. Simpan Pencapaian Arsip Nilai A & B jika ada
        $nilaipa  = $this->input->post('nilaipa');
        $catatana = $this->input->post('catatanpa');
        if (!empty($nilaipa) && is_array($nilaipa)) {
            foreach ($nilaipa as $id_sodetail => $val_pa) {
                $val_pa = trim($val_pa);
                if ($val_pa !== '') {
                    if (!is_numeric($val_pa) || $val_pa < 60 || $val_pa > 100) {
                        ajaxReturnDie('error', "Nilai pencapaian A tidak valid ($val_pa). Nilai harus berada di rentang 60 sampai 100.", FALSE);
                    }
                    $hasData = true;
                }
                $dataPenc = [
                    'nilai_a'   => ($val_pa !== '') ? $val_pa : null,
                    'catatan_a' => isset($catatana[$id_sodetail]) ? $catatana[$id_sodetail] : null
                ];
                $this->md_laporan->updatePencapaian($id_sodetail, $dataPenc);
            }
        }

        $nilaipb  = $this->input->post('nilaipb');
        $catatanb = $this->input->post('catatanpb');
        if (!empty($nilaipb) && is_array($nilaipb)) {
            foreach ($nilaipb as $id_sodetail => $val_pb) {
                $val_pb = trim($val_pb);
                if ($val_pb !== '') {
                    if (!is_numeric($val_pb) || $val_pb < 60 || $val_pb > 100) {
                        ajaxReturnDie('error', "Nilai pencapaian B tidak valid ($val_pb). Nilai harus berada di rentang 60 sampai 100.", FALSE);
                    }
                    $hasData = true;
                }
                $dataPenc = [
                    'nilai_b'   => ($val_pb !== '') ? $val_pb : null,
                    'catatan_b' => isset($catatanb[$id_sodetail]) ? $catatanb[$id_sodetail] : null
                ];
                $this->md_laporan->updatePencapaian($id_sodetail, $dataPenc);
            }
        }

        // 4. Simpan Penilaian Umum A jika ada
        $hasUmumA = false;
        $dataUmumA = [
            'id_pengguna' => $pengguna_id,
            'date'        => $wednesday
        ];
        for ($i = 1; $i <= 5; $i++) {
            $val = $this->input->post('nilaia' . $i);
            if ($val !== null && trim($val) !== '') {
                $valTrim = trim($val);
                if (!is_numeric($valTrim) || $valTrim < 60 || $valTrim > 100) {
                    ajaxReturnDie('error', "Nilai Indikator Umum ke-$i tidak valid ($valTrim). Nilai harus berada di rentang 60 sampai 100.", FALSE);
                }
                $hasUmumA = true;
                $hasData = true;
            }
            $dataUmumA['nilaia' . $i] = ($val !== null) ? trim($val) : '';
            $dataUmumA['catatana' . $i] = $this->input->post('catatana' . $i) ?? '';
        }
        if ($hasUmumA) {
            $this->md_laporan->saveOrUpdateNilaiUmumAdm($dataUmumA);
        }

        // 5. Simpan Penilaian Umum B jika ada
        $hasUmumB = false;
        $dataUmumB = [
            'id_pengguna' => $pengguna_id,
            'date'        => $wednesday
        ];
        for ($i = 1; $i <= 5; $i++) {
            $val = $this->input->post('nilaib' . $i);
            if ($val !== null && trim($val) !== '') {
                $valTrim = trim($val);
                if (!is_numeric($valTrim) || $valTrim < 60 || $valTrim > 100) {
                    ajaxReturnDie('error', "Nilai B Indikator Umum ke-$i tidak valid ($valTrim). Nilai harus berada di rentang 60 sampai 100.", FALSE);
                }
                $hasUmumB = true;
                $hasData = true;
            }
            $dataUmumB['nilaib' . $i] = ($val !== null) ? trim($val) : '';
            $dataUmumB['catatanb' . $i] = $this->input->post('catatanb' . $i) ?? '';
        }
        if ($hasUmumB) {
            $this->md_laporan->saveOrUpdateNilaiUmum($dataUmumB);
        }

        if (!$hasData) {
            ajaxReturnDie('error', 'Tidak ada nilai yang dikirim', FALSE);
        }

        addlog('Laporan Mingguan', 'Mengisi Nilai Laporan (Admin)');

        ajaxReturnDie('success', 'Data Nilai Laporan Berhasil Disimpan', TRUE);
    }


    public function inputNilaiLaporan()
    {
        grantAccessFor('all');

        $nilai = $this->input->post('nilaib'); // array point => nilai_b
        $pengguna_id = $this->input->post('pengguna_id');
        if (empty($pengguna_id)) {
            $pengguna_id = $this->input->post('id_pengg');
        }
        $wednesday = $this->input->post('wednesday');
        if (empty($wednesday)) {
            $wednesday = $this->input->post('hari_rabu');
        }

        $hasData = false;

        // 1. Simpan Nilai Laporan Mingguan Nilai B jika ada
        if (!empty($nilai) && is_array($nilai)) {
            // Validasi nilai B (rentang 60 - 100)
            foreach ($nilai as $point => $val) {
                $val = trim($val);
                if ($val !== '') {
                    if (!is_numeric($val) || $val < 60 || $val > 100) {
                        ajaxReturnDie('error', "Nilai pada Poin $point tidak valid ($val). Nilai harus berada di rentang 60 sampai 100.", FALSE);
                    }
                    $hasData = true;
                }
            }

            foreach ($nilai as $point => $nilai_b) {
                $data = [
                    'point' => $point,
                    'nilai_b' => $nilai_b,
                    'id_pengguna' => $pengguna_id,
                    'date' => $wednesday
                ];
                $this->md_laporan->saveOrUpdateNilai($data);
            }
        }

        // 2. Simpan Pencapaian Arsip Nilai B jika ada
        $nilaipb  = $this->input->post('nilaipb');
        $catatanb = $this->input->post('catatanpb');
        if (!empty($nilaipb) && is_array($nilaipb)) {
            foreach ($nilaipb as $id_sodetail => $val_pb) {
                $val_pb = trim($val_pb);
                if ($val_pb !== '') {
                    if (!is_numeric($val_pb) || $val_pb < 60 || $val_pb > 100) {
                        ajaxReturnDie('error', "Nilai pencapaian B tidak valid ($val_pb). Nilai harus berada di rentang 60 sampai 100.", FALSE);
                    }
                    $hasData = true;
                }
                $dataPenc = [
                    'nilai_b'   => ($val_pb !== '') ? $val_pb : null,
                    'catatan_b' => isset($catatanb[$id_sodetail]) ? $catatanb[$id_sodetail] : null
                ];
                $this->md_laporan->updatePencapaian($id_sodetail, $dataPenc);
            }
        }

        // 3. Simpan Penilaian Umum B jika ada
        $hasUmumB = false;
        $dataUmumB = [
            'id_pengguna' => $pengguna_id,
            'date'        => $wednesday
        ];
        for ($i = 1; $i <= 5; $i++) {
            $val = $this->input->post('nilaib' . $i);
            if ($val !== null && trim($val) !== '') {
                $valTrim = trim($val);
                if (!is_numeric($valTrim) || $valTrim < 60 || $valTrim > 100) {
                    ajaxReturnDie('error', "Nilai Indikator Umum ke-$i tidak valid ($valTrim). Nilai harus berada di rentang 60 sampai 100.", FALSE);
                }
                $hasUmumB = true;
                $hasData = true;
            }
            $dataUmumB['nilaib' . $i] = ($val !== null) ? trim($val) : '';
            $dataUmumB['catatanb' . $i] = $this->input->post('catatanb' . $i) ?? '';
        }
        if ($hasUmumB) {
            $this->md_laporan->saveOrUpdateNilaiUmum($dataUmumB);
        }

        if (!$hasData) {
            ajaxReturnDie('error', 'Tidak ada nilai yang dikirim', FALSE);
        }

        addlog('Laporan Mingguan', 'Mengisi Nilai Laporan (Penilai)');

        ajaxReturnDie('success', 'Data Berhasil Disimpan', TRUE);
    }


    public function inputNilaiPencapaianAdm()
    {
        grantAccessFor('all');

        $nilaia   = $this->input->post('nilaipa');     // nilai_a [id_sodetail => nilai]
        $catatana = $this->input->post('catatanpa');   // catatan_a [id_sodetail => catatan]

        if (!empty($nilaia) && is_array($nilaia)) {
            foreach ($nilaia as $id_sodetail => $nilai_a) {
                $nilai_a = trim($nilai_a);
                if ($nilai_a !== '') {
                    if (!is_numeric($nilai_a) || $nilai_a < 60 || $nilai_a > 100) {
                        ajaxReturnDie('error', "Nilai pencapaian tidak valid ($nilai_a). Nilai harus berada di rentang 60 sampai 100.", FALSE);
                    }
                }
                $data = [
                    'nilai_a'   => ($nilai_a !== '') ? $nilai_a : null,
                    'catatan_a' => isset($catatana[$id_sodetail]) ? $catatana[$id_sodetail] : null
                ];

                $this->md_laporan->updatePencapaian($id_sodetail, $data);
            }
        }

        // Log
        addlog('Laporan Mingguan', 'Mengisi Nilai Pencapaian A');
        ajaxReturnDie('success', 'Data Nilai Pencapaian Berhasil Disimpan', TRUE);
    }


    public function inputNilaiPencapaian()
    {
        grantAccessFor('all');

        $nilaib   = $this->input->post('nilaipb');     // nilai_b [id_sodetail => nilai]
        $catatanb = $this->input->post('catatanpb');   // catatan_b [id_sodetail => catatan]

        if (!empty($nilaib) && is_array($nilaib)) {
            foreach ($nilaib as $id_sodetail => $nilai_b) {
                $nilai_b = trim($nilai_b);
                if ($nilai_b !== '') {
                    if (!is_numeric($nilai_b) || $nilai_b < 60 || $nilai_b > 100) {
                        ajaxReturnDie('error', "Nilai pencapaian tidak valid ($nilai_b). Nilai harus berada di rentang 60 sampai 100.", FALSE);
                    }
                }
                $data = [
                    'nilai_b'   => ($nilai_b !== '') ? $nilai_b : null,
                    'catatan_b' => isset($catatanb[$id_sodetail]) ? $catatanb[$id_sodetail] : null
                ];

                $this->md_laporan->updatePencapaian($id_sodetail, $data);
            }
        }

        // Log
        addlog('Laporan Mingguan', 'Mengisi Nilai Pencapaian B');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
    }





    public function inputNilaiUmumAdm()
    {
        grantAccessFor('all');

        $data = [
            'nilaia1' => $this->input->post('nilaia1'),
            'nilaia2' => $this->input->post('nilaia2'),
            'nilaia3' => $this->input->post('nilaia3'),
            'nilaia4' => $this->input->post('nilaia4'),
            'nilaia5' => $this->input->post('nilaia5'),
            'catatana1' => $this->input->post('catatana1'),
            'catatana2' => $this->input->post('catatana2'),
            'catatana3' => $this->input->post('catatana3'),
            'catatana4' => $this->input->post('catatana4'),
            'catatana5' => $this->input->post('catatana5'),
            'id_pengguna' => $this->input->post('id_pengg'),
            'date' => $this->input->post('hari_rabu')
        ];

        // Validasi nilai umum (rentang 60 - 100)
        for ($i = 1; $i <= 5; $i++) {
            $val = trim($data['nilaia' . $i]);
            if ($val !== '') {
                if (!is_numeric($val) || $val < 60 || $val > 100) {
                    ajaxReturnDie('error', "Nilai Indikator ke-$i tidak valid ($val). Nilai harus berada di rentang 60 sampai 100.", FALSE);
                }
            }
        }

        // Cek minimal satu nilai diisi
        if (
            empty($data['nilaia1']) &&
            empty($data['nilaia2']) &&
            empty($data['nilaia3']) &&
            empty($data['nilaia4']) &&
            empty($data['nilaia5'])
        ) {
            ajaxReturnDie('error', 'Tidak ada nilai yang dikirim', FALSE);
        }

        $this->md_laporan->saveOrUpdateNilaiUmumAdm($data);

        addlog('Laporan Mingguan', 'Mengisi Nilai Umum A');
        ajaxReturnDie('success', 'Data Nilai Umum Berhasil Disimpan', TRUE);
    }

    public function inputNilaiUmum()
    {
        grantAccessFor('all');

        $data = [
            'nilaib1' => $this->input->post('nilaib1'),
            'nilaib2' => $this->input->post('nilaib2'),
            'nilaib3' => $this->input->post('nilaib3'),
            'nilaib4' => $this->input->post('nilaib4'),
            'nilaib5' => $this->input->post('nilaib5'),
            'catatanb1' => $this->input->post('catatanb1'),
            'catatanb2' => $this->input->post('catatanb2'),
            'catatanb3' => $this->input->post('catatanb3'),
            'catatanb4' => $this->input->post('catatanb4'),
            'catatanb5' => $this->input->post('catatanb5'),
            'id_pengguna' => $this->input->post('id_pengg'),
            'date' => $this->input->post('hari_rabu')
        ];

        // Cek minimal satu nilai diisi
        if (
            empty($data['nilaib1']) &&
            empty($data['nilaib2']) &&
            empty($data['nilaib3']) &&
            empty($data['nilaib4']) &&
            empty($data['nilaib5'])
        ) {
            ajaxReturnDie('error', 'Tidak ada nilai yang dikirim', FALSE);
        }

        $this->md_laporan->saveOrUpdateNilaiUmum($data);

        addlog('Laporan Mingguan', 'Mengisi Nilai Umum B');
        ajaxReturnDie('success', 'Data Berhasil Ditambahkan', TRUE);
    }

    public function inputBulkNilai()
    {
        grantAccessFor('all');

        $mode        = strtolower(trim((string)$this->input->post('mode'))); // 'adm' atau 'penilai'
        $pengguna_id = (int)$this->input->post('pengguna_id');
        $wednesday   = trim((string)$this->input->post('wednesday'));
        $nilaiRaw    = trim((string)$this->input->post('nilai_bulk'));

        if ($pengguna_id <= 0 || empty($wednesday)) {
            ajaxReturnDie('error', 'Parameter pengguna atau periode minggu tidak valid.', FALSE);
        }

        if ($nilaiRaw === '' || !is_numeric($nilaiRaw)) {
            ajaxReturnDie('error', 'Masukkan nilai antara 60 sampai 100.', FALSE);
        }

        $nilaiFloat = (float)$nilaiRaw;
        if ($nilaiFloat < 60 || $nilaiFloat > 100) {
            ajaxReturnDie('error', 'Nilai yang diperbolehkan adalah 60 sampai 100.', FALSE);
        }

        $nilaiStr = (floor($nilaiFloat) == $nilaiFloat)
            ? (string)(int)$nilaiFloat
            : rtrim(rtrim(number_format($nilaiFloat, 2, '.', ''), '0'), '.');

        // Hitung rentang Senin - Minggu dari tanggal rabu
        $wedTs = strtotime($wednesday);
        if (!$wedTs) {
            $wedTs = time();
            $wednesday = date('Y-m-d', $wedTs);
        }
        $dow = (int)date('N', $wedTs);
        $monTs = strtotime('-' . ($dow - 1) . ' days', strtotime(date('Y-m-d', $wedTs)));
        $sunTs = $monTs + (6 * 86400);
        $monday = date('Y-m-d', $monTs);
        $friday = date('Y-m-d', $sunTs);

        // 1. Kumpulkan semua point Laporan Mingguan yang perlu dinilai
        $pointsToGrade = [];

        // Dari form post jika ada
        $postedPoints = $this->input->post('points');
        if (is_array($postedPoints)) {
            foreach ($postedPoints as $pt) {
                $pt = trim((string)$pt);
                if ($pt !== '') {
                    $pointsToGrade[$pt] = $nilaiStr;
                }
            }
        }

        // Ambil data laporan mingguan rev2 / rev1 / per minggu
        $detailRows = $this->md_laporan->getLaporanMingguanRev2($monday, $friday, $pengguna_id);
        if (empty($detailRows)) {
            $detailRows = $this->md_laporan->getLaporanMingguanRev1($monday, $friday, $pengguna_id);
        }
        if (empty($detailRows)) {
            $detailRows = $this->md_laporan->getLaporanPerMinggu($monday, $friday, $pengguna_id);
        }

        if (!empty($detailRows)) {
            foreach ($detailRows as $r) {
                $pt = isset($r->point) ? trim((string)$r->point) : '';
                if ($pt !== '') {
                    $pointsToGrade[$pt] = $nilaiStr;
                }
            }
        }

        // Ambil seluruh master point jobdesk aktif karyawan tersebut dari jobdesc_detail
        // agar seluruh item poin yang sah selalu mendapat penilaian meskipun belum ada laporan
        $activeJobPoints = $this->db->select('DISTINCT(point) as point')
            ->from('jobdesc_detail')
            ->where('idPengguna', $pengguna_id)
            ->where('status', 1)
            ->where('point IS NOT NULL')
            ->where('point !=', '')
            ->get()
            ->result();
        if (!empty($activeJobPoints)) {
            foreach ($activeJobPoints as $ajp) {
                $pt = trim((string)$ajp->point);
                if ($pt !== '') {
                    $pointsToGrade[$pt] = $nilaiStr;
                }
            }
        }

        $doAdm     = ($mode === 'adm' || $mode === 'both');
        $doPenilai = ($mode === 'penilai' || $mode === 'both');

        // Simpan Nilai Laporan Mingguan (nilai_point)
        if ($doAdm && !empty($pointsToGrade)) {
            $this->md_laporan->saveOrUpdateNilaiAdmBatch($pengguna_id, $wednesday, $pointsToGrade);
        }
        if ($doPenilai && !empty($pointsToGrade)) {
            $this->md_laporan->saveOrUpdateNilaiPenilaiBatch($pengguna_id, $wednesday, $pointsToGrade);
        }

        // 2. Simpan Nilai Pencapaian Arsip (jika ada di minggu tersebut)
        $pencRows = $this->md_laporan->getPencapaianPerMingguRev2($monday, $friday, $pengguna_id);
        if (!empty($pencRows)) {
            foreach ($pencRows as $pr) {
                if ($doAdm) {
                    $this->md_laporan->updatePencapaian($pr->id, ['nilai_a' => $nilaiStr]);
                }
                if ($doPenilai) {
                    $this->md_laporan->updatePencapaian($pr->id, ['nilai_b' => $nilaiStr]);
                }
            }
        }

        // 3. Simpan Penilaian Umum (nilaia1..5 atau nilaib1..5)
        if ($doAdm) {
            $dataUmum = [
                'id_pengguna' => $pengguna_id,
                'date'        => $wednesday,
                'nilaia1'     => $nilaiStr,
                'nilaia2'     => $nilaiStr,
                'nilaia3'     => $nilaiStr,
                'nilaia4'     => $nilaiStr,
                'nilaia5'     => $nilaiStr,
            ];
            for ($i = 1; $i <= 5; $i++) {
                $cat = $this->input->post('catatana' . $i);
                if ($cat !== null) {
                    $dataUmum['catatana' . $i] = $cat;
                }
            }
            $this->md_laporan->saveOrUpdateNilaiUmumAdm($dataUmum);
            addlog('Laporan Mingguan', 'Bulk Nilai A (HRD/Admin): ' . $nilaiStr);
        }
        if ($doPenilai) {
            $dataUmum = [
                'id_pengguna' => $pengguna_id,
                'date'        => $wednesday,
                'nilaib1'     => $nilaiStr,
                'nilaib2'     => $nilaiStr,
                'nilaib3'     => $nilaiStr,
                'nilaib4'     => $nilaiStr,
                'nilaib5'     => $nilaiStr,
            ];
            for ($i = 1; $i <= 5; $i++) {
                $cat = $this->input->post('catatanb' . $i);
                if ($cat !== null) {
                    $dataUmum['catatanb' . $i] = $cat;
                }
            }
            $this->md_laporan->saveOrUpdateNilaiUmum($dataUmum);
            addlog('Laporan Mingguan', 'Bulk Nilai B (Penilai/Admin): ' . $nilaiStr);
        }

        ajaxReturnDie('success', 'Bulk nilai Laporan Mingguan & Penilaian Umum berhasil disimpan otomatis.', TRUE);
    }









    //-------------------------------------------------------------------------------------------------------------------------------------------------------------------
    // pagination -------------------------------------------------------------------------------------------------------------------------------------------------------
    //-------------------------------------------------------------------------------------------------------------------------------------------------------------------

    public function pagination($param = "", $param2 = "")
    {
        grantAccessFor('all');
        if ($param == 'all') {

            $dt     = $this->md_laporan->getAllPenggunaAktif();

            $start = $this->input->post('start');
            $data  = array();
            foreach ($dt['data'] as $row) {

                $id_po           = encrypt($row->pengguna_id);
                $pegawai    = '<a href="laporan/show/detail/laporan_mingguan/' . $id_po . '">' . $row->nama . '</a>';

                $th = array();
                $th[] = ++$start;
                $th[] = $pegawai;
                $th[] = $row->no_pegawai;
                $th[] = $row->jabatan;
                $data[] = $th;
            }
            $dt['data'] = $data;
            echo json_encode($dt);
            die;
        } else if ($param == 'allNew') {

            $dt     = $this->md_laporan->getAllPenggunaAktif();

            $start = $this->input->post('start');
            $data  = array();
            foreach ($dt['data'] as $row) {

                $id_po           = encrypt($row->pengguna_id);
                $pegawai    = '<a href="laporan/show/detail/laporan/' . $id_po . '">' . $row->nama . '</a>';

                $th = array();
                $th[] = ++$start;
                $th[] = $pegawai;
                $th[] = $row->no_pegawai;
                $th[] = $row->jabatan;
                $data[] = $th;
            }
            $dt['data'] = $data;
            echo json_encode($dt);
            die;
        } else if ($param == 'allRev1') {

            $dt     = $this->md_laporan->getAllPenggunaAktif();

            $start = $this->input->post('start');
            $data  = array();
            foreach ($dt['data'] as $row) {

                $id          = encrypt($row->pengguna_id);
                $pegawai    = '<a href="laporan/show/detail/laporan_detail/' . $id . '">' . $row->nama . '</a>';
                $id_lp          = encrypt($row->id_lp);
                $li_btn       = '
                <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-primary btn-edit" data-id="' . $id_lp . '"><i class="bx bx-pencil"></i></button>
                </div>';

                $th = array();
                $th[] = ++$start;
                $th[] = $pegawai;
                $th[] = $row->no_pegawai;
                $th[] = $row->jabatan;
                $th[] = $row->penilai;
                $th[] = $li_btn;
                $data[] = $th;
            }
            $dt['data'] = $data;
            echo json_encode($dt);
            die;
        } else if ($param == 'allRev2') {

            $dt     = $this->md_laporan->getAllPenggunaAktif();

            $start = $this->input->post('start');
            $data  = array();
            foreach ($dt['data'] as $row) {

                $id           = encrypt($row->pengguna_id);
                $pegawai      = '<a href="laporan/show/detail/laporan_detail_rev2/' . $id . '">' . $row->nama . '</a>';
                $id_lp        = encrypt($row->id_lp);

                $li_btn       = '
                                <div class="btn-group" role="group" aria-label="First group">
                                    <button type="button" class="btn btn-sm btn-primary btn-edit" data-id="' . $id_lp . '" data-user="' . $row->pengguna_id . '"><i class="bx bx-pencil"></i></button>
                                </div>';

                $th = array();
                $th[] = ++$start;
                $th[] = $pegawai;
                $th[] = $row->no_pegawai;
                $th[] = $row->jabatan;
                $th[] = $row->penilai;
                $th[] = $li_btn;
                $data[] = $th;
            }
            $dt['data'] = $data;
            echo json_encode($dt);
            die;
        } else if ($param == 'my_data') {

            $dt     = $this->md_laporan->getAllLaporan(sessPenggunaId());
            $start = $this->input->post('start');
            $data  = array();
            foreach ($dt['data'] as $row) {
                $id           = encrypt($row->id);
                $li_btn       = '
                    <div class="btn-group" role="group" aria-label="First group">
                    <button type="button" class="btn btn-sm btn-primary btn-edit" data-id="' . $id . '"><i class="bx bx-pencil"></i></button>
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data" data-id="' . $row->id . '" data-object="laporan/delete/' . $row->id . '"><i class="bx bx-trash"></i></button>
                    </div>';

                if ($row->link != '') {
                    $link_download = '<a href="' . htmlspecialchars($row->link, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer">
                        <i class="fas fa-download"></i> Download
                    </a>';
                } else {
                    $link_download = 'Tidak Ada';
                }


                $th = array();
                $th[] = ++$start;
                $th[] = date('d-M-Y', strtotime($row->tanggal));
                $th[] = $row->jobdesc;
                $th[] = $row->progress;
                $th[] = $row->status_pekerjaan;
                $th[] = $link_download;
                $th[] = $li_btn;
                $data[] = $th;
            }
            $dt['data'] = $data;
            echo json_encode($dt);
            die;
        } else if ($param == 'my_detail') {

            $dt     = $this->md_evaluasi->getAllEvMy(sessPenggunaId());
            $start = $this->input->post('start');
            $data  = array();
            foreach ($dt['data'] as $row) {

                $id_po           = encrypt($row->id_po);
                $pegawai    = '<a href="evaluasi/show/detail/my_data/' . $id_po . '">' . $row->pegawai . '</a>';

                if ($row->status == "1") {
                    $stat_surat = '<span class="badge badge-ecommerce badge-success">Baru Diajukan</span>';
                } else if ($row->status == "2") {
                    $stat_surat = '<span class="badge badge-ecommerce badge-info">Penilai Diinput</span>';
                } else if ($row->status == "3") {
                    $stat_surat = '<span class="badge badge-ecommerce badge-info">Notifikasi Dikirim</span>';
                } else if ($row->status == "4") {
                    $stat_surat = '<span class="badge badge-ecommerce badge-info">Nilai Diinput</span>';
                } else {
                    $stat_surat = '<span class="badge badge-ecommerce badge-info">Selesai</span>';
                }


                $th = array();
                $th[] = ++$start;
                $th[] = $pegawai;
                $th[] = $row->no_pegawai;
                $th[] = $row->jabatan;
                $th[] = $row->smt;
                $th[] = $row->tahun;
                $th[] = $stat_surat;
                $data[] = $th;
            }
            $dt['data'] = $data;
            echo json_encode($dt);
            die;
        } else if ($param == 'my_penilai') {

            $dt     = $this->md_laporan->getAllPenilai(sessPenggunaId());

            $start = $this->input->post('start');
            $data  = array();
            foreach ($dt['data'] as $row) {

                $id_po           = encrypt($row->pengguna_id);
                $pegawai    = '<a href="laporan/show/detail/my_detail_nilai/' . $id_po . '">' . $row->nama . '</a>';

                $th = array();
                $th[] = ++$start;
                $th[] = $pegawai;
                $th[] = $row->no_pegawai;
                $th[] = $row->jabatan;
                $data[] = $th;
            }
            $dt['data'] = $data;
            echo json_encode($dt);
            die;
        } else if ($param == 'my_penilai_rev2') {

            $dt     = $this->md_laporan->getAllPenilai(sessPenggunaId());

            $start = $this->input->post('start');
            $data  = array();
            foreach ($dt['data'] as $row) {

                $id_po           = encrypt($row->pengguna_id);
                $pegawai    = '<a href="laporan/show/detail/my_detail_nilai_rev2/' . $id_po . '">' . $row->nama . '</a>';

                $th = array();
                $th[] = ++$start;
                $th[] = $pegawai;
                $th[] = $row->no_pegawai;
                $th[] = $row->jabatan;
                $data[] = $th;
            }
            $dt['data'] = $data;
            echo json_encode($dt);
            die;
        }
    }



    public function exportlaporan()
    {

        $data = $this->md_laporan->getAllPencapaianByTgl($this->input->get('idmarketing'), $this->input->get('tglawal'), $this->input->get('tglakhir'));



        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        // Buat sebuah variabel untuk menampung pengaturan style dari header tabel
        $style_col = [
            'font' => ['bold' => true], // Set font nya jadi bold
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, // Set text jadi ditengah secara horizontal (center)
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER // Set text jadi di tengah secara vertical (middle)
            ],
            'borders' => [
                'top' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN], // Set border top dengan garis tipis
                'right' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN],  // Set border right dengan garis tipis
                'bottom' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN], // Set border bottom dengan garis tipis
                'left' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN] // Set border left dengan garis tipis
            ]
        ];


        // Buat sebuah variabel untuk menampung pengaturan style dari isi tabel
        $style_row = [
            'alignment' => [
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER // Set text jadi di tengah secara vertical (middle)
            ],
            'borders' => [
                'top' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN], // Set border top dengan garis tipis
                'right' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN],  // Set border right dengan garis tipis
                'bottom' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN], // Set border bottom dengan garis tipis
                'left' => ['borderStyle'  => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN] // Set border left dengan garis tipis
            ]
        ];

        $sheet->setCellValue('A1', "DATA PENCAPAIAN " . strtoupper($this->input->get('namamarketing'))); // Set kolom A1 dengan tulisan "DATA SISWA"
        $sheet->mergeCells('A1:L1'); // Set Merge Cell pada kolom A1 sampai E1
        $sheet->getStyle('A1')->getFont()->setBold(true); // Set bold kolom A1

        // Buat header tabel nya pada baris ke 3
        $sheet->setCellValue('A4', 'No');
        $sheet->setCellValue('B4', 'Tanggal');
        $sheet->setCellValue('C4', 'Nama Pegawai');
        $sheet->setCellValue('D4', 'Deskripsi');
        $sheet->setCellValue('E4', 'Hasil (Link atau Keterangan)');
        $sheet->setCellValue('F4', 'Nilai A');
        $sheet->setCellValue('G4', 'Catatan A');
        $sheet->setCellValue('H4', 'Nilai B');
        $sheet->setCellValue('I4', 'Catatan B');

        // Apply style header yang telah kita buat tadi ke masing-masing kolom header
        $sheet->getStyle('A4')->applyFromArray($style_col);
        $sheet->getStyle('B4')->applyFromArray($style_col);
        $sheet->getStyle('C4')->applyFromArray($style_col);
        $sheet->getStyle('D4')->applyFromArray($style_col);
        $sheet->getStyle('E4')->applyFromArray($style_col);
        $sheet->getStyle('F4')->applyFromArray($style_col);
        $sheet->getStyle('G4')->applyFromArray($style_col);
        $sheet->getStyle('H4')->applyFromArray($style_col);
        $sheet->getStyle('I4')->applyFromArray($style_col);

        $kolom = 5;
        $nomor = 1;

        function formatTanggalIndonesia($tanggal)
        {
            $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $bulan = [
                '01' => 'Januari',
                '02' => 'Februari',
                '03' => 'Maret',
                '04' => 'April',
                '05' => 'Mei',
                '06' => 'Juni',
                '07' => 'Juli',
                '08' => 'Agustus',
                '09' => 'September',
                '10' => 'Oktober',
                '11' => 'November',
                '12' => 'Desember'
            ];

            $tgl = date('d', strtotime($tanggal));
            $bln = date('m', strtotime($tanggal));
            $thn = date('Y', strtotime($tanggal));
            $hariText = $hari[date('w', strtotime($tanggal))];

            return $hariText . ', ' . ltrim($tgl, '0') . ' ' . $bulan[$bln] . ' ' . $thn;
        }


        $totalA = 0;
        $totalB = 0;
        $jumlahData = 0;

        foreach ($data as $marketing) {
            $nilaiTampil = !empty($marketing->link) ? $marketing->link : $marketing->keterangan;

            $spreadsheet->setActiveSheetIndex(0)
                ->setCellValue('A' . $kolom, $nomor)
                ->setCellValue('B' . $kolom, formatTanggalIndonesia($marketing->tanggal))
                ->setCellValue('C' . $kolom, $marketing->nama)
                ->setCellValue('D' . $kolom, $marketing->detail)
                ->setCellValue('E' . $kolom, $nilaiTampil)
                ->setCellValue('F' . $kolom, $marketing->nilai_a)
                ->setCellValue('G' . $kolom, $marketing->catatan_a)
                ->setCellValue('H' . $kolom, $marketing->nilai_b)
                ->setCellValue('I' . $kolom, $marketing->catatan_b);

            $totalA += $marketing->nilai_a;
            $totalB += $marketing->nilai_b;
            $jumlahData++;

            $kolom++;
            $nomor++;
        }

        // Hitung rata-rata
        $rataA = $jumlahData > 0 ? $totalA / $jumlahData : 0;
        $rataB = $jumlahData > 0 ? $totalB / $jumlahData : 0;

        // Tampilkan rata-rata di baris berikutnya
        $spreadsheet->setActiveSheetIndex(0)
            ->setCellValue('E' . $kolom, 'RATA-RATA')
            ->setCellValue('F' . $kolom, number_format($rataA, 2))
            ->setCellValue('H' . $kolom, number_format($rataB, 2));

        // Bold style
        $spreadsheet->getActiveSheet()->getStyle('D' . $kolom . ':H' . $kolom)->getFont()->setBold(true);

        // Set width kolom
        $sheet->getColumnDimension('A')->setWidth(5); // Set width kolom A
        $sheet->getColumnDimension('B')->setWidth(20); // Set width kolom B
        $sheet->getColumnDimension('C')->setWidth(35); // Set width kolom C
        $sheet->getColumnDimension('D')->setWidth(75); // Set width kolom C
        $sheet->getColumnDimension('E')->setWidth(75); // Set width kolom D
        $sheet->getColumnDimension('F')->setWidth(15); // Set width kolom E
        $sheet->getColumnDimension('G')->setWidth(25); // Set width kolom F
        $sheet->getColumnDimension('H')->setWidth(15); // Set width kolom G
        $sheet->getColumnDimension('I')->setWidth(25); // Set width kolom H

        // Set height semua kolom menjadi auto (mengikuti height isi dari kolommnya, jadi otomatis)
        $sheet->getDefaultRowDimension()->setRowHeight(-1);
        // Set orientasi kertas jadi LANDSCAPE
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        // Set judul file excel nya
        $sheet->setTitle("Data Pencapaian");
        ob_end_clean();
        // Proses file excel
        $filename = "Data Pencapaian - " . strtoupper($this->input->get('namamarketing')) . ".xlsx";
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename=' . $filename);
        header('Cache-Control: max-age=0');
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
    }

    public function print_mingguan($param1 = "", $param2 = "0")
    {
        grantAccessFor('all');

        $id_pengaju = decrypt($param1);
        if (empty($id_pengaju)) {
            $id_pengaju = sessPenggunaId();
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $param2)) {
            $ts = strtotime($param2);
            $monday = date('Y-m-d', strtotime("monday this week", $ts));
            $friday = date('Y-m-d', strtotime("sunday this week", $ts));
            $startDate = date('d-m-Y', strtotime($monday));
            $endDate = date('d-m-Y', strtotime($friday));
            $week_offset = 0;
        } else {
            $week_offset = (isset($param2) && is_numeric($param2)) ? (int)$param2 : 0;
                        $base_monday = strtotime("monday this week");
            $monday_ts = $base_monday + ($week_offset * 7 * 86400);
            $sunday_ts = $monday_ts + (6 * 86400);

            $monday = date('Y-m-d', $monday_ts);
            $friday = date('Y-m-d', $sunday_ts);
            $startDate = date('d-m-Y', $monday_ts);
            $endDate = date('d-m-Y', $sunday_ts);
        }

        $week_number = ceil(date('d', strtotime($monday)) / 7);
        $month_year = $this->convertBulan(date('F Y', strtotime($monday)));

        $data_job = $this->md_laporan->getPengguna($id_pengaju);
        $data_detail = $this->md_laporan->getLaporanMingguanRev2($monday, $friday, $id_pengaju);
        if (empty($data_detail)) {
            $data_detail = $this->md_laporan->getLaporanPerMinggu($monday, $friday, $id_pengaju);
        }
        $data_detail_pencapaian = $this->md_laporan->getPencapaianPerMingguRev2($monday, $friday, $id_pengaju);
        $data_project_selesai = $this->md_laporan->getProjectSelesaiPerMinggu($monday, $friday, $id_pengaju);

        $dt = [
            'title_pdf' => 'Laporan Mingguan - ' . ($data_job ? $data_job->nama : ''),
            'data_job' => $data_job,
            'data_detail' => $data_detail,
            'data_detail_pencapaian' => $data_detail_pencapaian,
            'data_project_selesai' => $data_project_selesai,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'week_number' => $week_number,
            'month_year' => $month_year,
            'week_offset' => $week_offset
        ];

        $html = $this->load->view('pages/v_print/print_laporan_mingguan', $dt, true);

        $mpdf = new \Mpdf\Mpdf(['format' => 'A4']);
        $mpdf->AddPage('P', '', '', '', '', 10, 10, 10, 10);
        $mpdf->WriteHTML($html);
        $mpdf->Output('Laporan_Mingguan_' . ($data_job ? str_replace(' ', '_', $data_job->nama) : 'Karyawan') . '.pdf', 'I');
    }

    public function print_bulanan($param1 = "", $param2 = "")
    {
        grantAccessFor('all');

        $id_pengaju = decrypt($param1);
        if (empty($id_pengaju)) {
            $id_pengaju = sessPenggunaId();
        }

        $month = !empty($param2) ? $param2 : ($this->input->get('month') ? $this->input->get('month') : date('Y-m'));
        $time = strtotime($month . '-01');
        if (!$time) {
            $time = time();
            $month = date('Y-m');
        }

        $startDate = date('Y-m-01', $time);
        $endDate = date('Y-m-t', $time);

        $tahun = date('Y', $time);
        $bulan_en = date('F', $time);
        $nama_bulan = $this->convertBulan($bulan_en);

        $data_job = $this->md_laporan->getPengguna($id_pengaju);
        // Sumber data disamakan dengan print mingguan (getLaporanMingguanRev2 per minggu)
        $laporan_bulan = $this->md_laporan->getLaporanPerBulanRev2($startDate, $endDate, $id_pengaju);
        $pencapaian_bulan = $this->md_laporan->getPencapaianPerBulan($startDate, $endDate, $id_pengaju);
        // Rekap status dihitung dari baris yang sama dengan yang dicetak
        $rekap_status = (object)['total_pekerjaan' => 0, 'total_selesai' => 0, 'total_proses' => 0, 'total_kendala' => 0];
        foreach ($laporan_bulan as $r) {
            $st = strtoupper(trim((string)$r->status_pekerjaan));
            if ($st === 'BELUM DIISI' || (empty($r->ket_hasil) && empty($r->progress) && empty($r->link))) {
                continue;
            }
            $rekap_status->total_pekerjaan++;
            if (strpos($st, 'SELESAI') !== false && strpos($st, 'TIDAK') === false) {
                $rekap_status->total_selesai++;
            } elseif (strpos($st, 'PROSES') !== false) {
                $rekap_status->total_proses++;
            } elseif (strpos($st, 'KENDALA') !== false || strpos($st, 'PENDING') !== false || strpos($st, 'TIDAK') !== false) {
                $rekap_status->total_kendala++;
            }
        }

        $dt = [
            'title_pdf' => 'Rangkuman Laporan Bulanan - ' . ($data_job ? $data_job->nama : ''),
            'data_job' => $data_job,
            'laporan_bulan' => $laporan_bulan,
            'pencapaian_bulan' => $pencapaian_bulan,
            'rekap_status' => $rekap_status,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'nama_bulan' => $nama_bulan,
            'tahun' => $tahun
        ];

        $html = $this->load->view('pages/v_print/print_laporan_bulanan', $dt, true);

        $mpdf = new \Mpdf\Mpdf(['format' => 'A4']);
        $mpdf->AddPage('P', '', '', '', '', 10, 10, 10, 10);
        $mpdf->WriteHTML($html);
        $mpdf->Output('Rangkuman_Laporan_Bulanan_' . ($data_job ? str_replace(' ', '_', $data_job->nama) : 'Karyawan') . '_' . $month . '.pdf', 'I');
    }

    public function inject_laporan_dimas()
    {
        $token = $this->input->get('token');
        $can_access = ($token === 'vysi_laporan_dimas_2026') || isAdmin() || sessPenggunaId() == 778;
        if (!$can_access) {
            echo json_encode(['status' => 'error', 'msg' => 'Akses ditolak.']);
            return;
        }

        // 1. Ambil akun Dimas Chandra Winata (ID 778)
        $user = $this->db->select('pengguna_id, nama')
            ->from('pengguna')
            ->where('pengguna_id', 778)
            ->or_like('nama', 'Dimas Chandra')
            ->get()
            ->row();

        if (!$user) {
            echo json_encode(['status' => 'error', 'msg' => 'Pengguna Dimas tidak ditemukan.']);
            return;
        }

        $uid = (int)$user->pengguna_id;

        // 2. Ambil jobdesk aktif non-header milik Dimas untuk periode 23 - 29 Nov 2026
        $jobs = $this->db->query("
            SELECT jd.id, jd.deskripsi, jd.nilai, jd.point, jd.id_urut
            FROM jobdesc_detail jd
            LEFT JOIN jobdesc j ON j.id = jd.id_jobdesc
            WHERE jd.idPengguna = {$uid}
              AND jd.status = 1
              AND COALESCE(jd.nilai, 0) != 1
              AND (j.tgl_mulai IS NULL OR (j.tgl_mulai <= '2026-11-29' AND (j.tgl_selesai IS NULL OR j.tgl_selesai >= '2026-11-23')) OR jd.id_jobdesc IS NULL)
            ORDER BY jd.point ASC, jd.id_urut ASC, jd.id ASC
        ")->result();

        if (empty($jobs)) {
            $jobs = $this->db->query("
                SELECT jd.id, jd.deskripsi, jd.nilai, jd.point, jd.id_urut
                FROM jobdesc_detail jd
                LEFT JOIN jobdesc j ON j.id = jd.id_jobdesc
                WHERE jd.idPengguna = {$uid}
                  AND jd.status = 1
                  AND COALESCE(jd.nilai, 0) != 1
                ORDER BY jd.point ASC, jd.id_urut ASC, jd.id ASC
            ")->result();
        }

        if (empty($jobs)) {
            echo json_encode(['status' => 'error', 'msg' => 'Tidak ditemukan jobdesk aktif non-header untuk Dimas.']);
            return;
        }

        // 3. Safety guard: batalkan jika sudah ada laporan yang dinilai pada rentang 23-27 Nov 2026
        $graded = $this->db->query("
            SELECT COUNT(*) AS cnt
            FROM laporan
            WHERE id_pengaju = {$uid}
              AND tanggal >= '2026-11-23'
              AND tanggal <= '2026-11-27'
              AND (
                (nilai IS NOT NULL AND TRIM(nilai) != '')
                OR (nilai_b IS NOT NULL AND TRIM(nilai_b) != '')
              )
        ")->row();

        if ($graded && (int)$graded->cnt > 0) {
            echo json_encode([
                'status' => 'error',
                'msg'    => "Dibatalkan: terdapat {$graded->cnt} item laporan pada 23-27 Nov 2026 yang sudah memiliki nilai.",
                'graded_count' => (int)$graded->cnt,
            ]);
            return;
        }

        $jobById = [];
        $allJobs = [];
        foreach ($jobs as $j) {
            $jobById[(int)$j->id] = $j->deskripsi;
            $allJobs[] = [
                'id'        => (int)$j->id,
                'point'     => $j->point,
                'id_urut'   => $j->id_urut,
                'deskripsi' => $j->deskripsi,
            ];
        }

        $findJobId = function ($exactWords) use ($jobs) {
            foreach ($jobs as $j) {
                $text = strtolower($j->deskripsi);
                $allMatch = true;
                foreach ($exactWords as $w) {
                    if (strpos($text, strtolower($w)) === false) {
                        $allMatch = false;
                        break;
                    }
                }
                if ($allMatch) {
                    return (int)$j->id;
                }
            }
            foreach ($jobs as $j) {
                $text = strtolower($j->deskripsi);
                foreach ($exactWords as $w) {
                    if (strpos($text, strtolower($w)) !== false) {
                        return (int)$j->id;
                    }
                }
            }
            return (int)$jobs[0]->id;
        };

        $jobDevAnalisis  = $findJobId(['menganalisis kebutuhan', 'mengembangkan sistem']);
        $jobMaintenance  = $findJobId(['maintenance', 'troubleshooting terhadap sistem']);
        $jobAkunSecurity = $findJobId(['mengelola akun', 'keamanan']);
        $jobKoordinasi   = $findJobId(['berkoordinasi', 'mengevaluasi']);

        $jobMap = [
            'dev_analisis'  => ['id' => $jobDevAnalisis, 'deskripsi' => $jobById[$jobDevAnalisis] ?? ''],
            'maintenance'   => ['id' => $jobMaintenance, 'deskripsi' => $jobById[$jobMaintenance] ?? ''],
            'akun_security' => ['id' => $jobAkunSecurity, 'deskripsi' => $jobById[$jobAkunSecurity] ?? ''],
            'koordinasi'    => ['id' => $jobKoordinasi, 'deskripsi' => $jobById[$jobKoordinasi] ?? ''],
        ];

        $makeEntry = function ($jobId, $tanggal, $progress, $ketHasil) use ($uid) {
            return [
                'id_pengaju'       => $uid,
                'id_job'           => $jobId,
                'tanggal'          => $tanggal,
                'jenis'            => 'JOBDESK RUTIN',
                'progress'         => $progress,
                'status_pekerjaan' => 'SELESAI',
                'ket_hasil'        => $ketHasil,
                'pihak'            => 'TIDAK ADA',
                'keterangan'       => '',
                'pencapaian'       => '1',
                'status'           => 1,
            ];
        };

        // 4. Susun 24 item laporan mingguan 23 - 27 November 2026 (Senin - Jumat)
        $entries = [
            // --- SENIN, 23 November 2026 (4 items) ---
            $makeEntry(
                $jobDevAnalisis,
                '2026-11-23',
                'Pembangunan menu dan fitur Broadcast Pesan WA dari Buku Tamu pada modul Marketing (tracking riwayat hubungi WA, checklist pilih kontak dengan panduan antrean hubungi satu per satu, tab rekap harian & metrik kontak unik) serta pengembangan tabel multi-produk Marketing Target terintegrasi master inventory dan komisi.',
                'Tim Marketing dapat melakukan broadcast WA terstruktur dari data Buku Tamu dengan rekap harian kontak unik serta mengelola target multi-produk terintegrasi inventory dan komisi.'
            ),
            $makeEntry(
                $jobDevAnalisis,
                '2026-11-23',
                'Penambahan filter periode bulan dan tahun beserta redesign toolbar filter pada daftar PO System, serta rebranding portal pelatihan dan student portal dari Visilab Academy menjadi Visi Academy pada website perusahaan (visiyosindo-website) mencakup pembaruan logo resmi, penyelarasan desain admin panel dengan student portal, dan fitur unggah ulang sertifikat serta revert status peserta.',
                'Daftar PO System lebih mudah difilter per periode dan portal Visi Academy (admin maupun siswa) tampil seragam dengan identitas brand terbaru serta mendukung pengelolaan ulang sertifikat.'
            ),
            $makeEntry(
                $jobMaintenance,
                '2026-11-23',
                'Perbaikan sinkronisasi langsung penggantian PDF sertifikat Visi Academy ke student portal (header no-cache dan auto-link enrollment) serta perapihan UI tombol aksi, tab navigasi aktif, kartu metrik, dan grid kartu kelas admin training pada visiyosindo-website.',
                'Penggantian file sertifikat langsung tampil terbaru di akun siswa tanpa masalah cache dan seluruh halaman admin training tampil rapi serta konsisten.'
            ),
            $makeEntry(
                $jobMaintenance,
                '2026-11-23',
                'Perapihan modul Audit Kinerja untuk mengembalikan isi sesuai sasaran mutu tanpa duplikasi perhitungan kepatuhan laporan mingguan, perbaikan inisialisasi DataTable dan paginasi Broadcast Pesan, perbaikan preservasi status In-Progress pada modal Task Proyek, serta pembaruan nomor WhatsApp pegawai (Mulia).',
                'Modul Audit Kinerja fokus pada sasaran mutu, tabel Broadcast Pesan dan status modal Task Proyek berjalan normal, serta nomor WhatsApp pegawai terbarui.'
            ),

            // --- SELASA, 24 November 2026 (5 items) ---
            $makeEntry(
                $jobDevAnalisis,
                '2026-11-24',
                'Refactor modul Tracking Import ke alur checklist 14 tahap dengan integrasi Office dan Google Drive, pengembangan auto-sync dokumen SJBK/TTB/STTB beserta trigger progres lintas modul dan tombol 1-klik lanjut tahap pada Tracking Gudang, serta fitur import katalog produk dari data Office ke Visiyosindo Afiliasi.',
                'Proses Tracking Import 14 tahap, auto-sync progres pengiriman lintas modul, dan import katalog produk ke Visiyosindo Afiliasi aktif berjalan otomatis.'
            ),
            $makeEntry(
                $jobDevAnalisis,
                '2026-11-24',
                'Pengembangan fitur unduh massal slip gaji (unduh satuan maupun digabung dalam satu file ZIP) pada modul Salary, serta penataan ulang Portal Member/Program Visi Academy (Pelatihan, Webinar, Coming Soon), restrukturisasi halaman News & Events (kategori default Visi Academy, auto-kategorisasi, galeri Dokumentasi Event, kunci nama brand lintas bahasa), dan pembaruan halaman login pada visiyosindo-website.',
                'HRD/Finance dapat mengunduh banyak slip gaji sekaligus dalam satu arsip ZIP dan konten Portal Member/Program serta News & Events pada website perusahaan tertata rapi.'
            ),
            $makeEntry(
                $jobAkunSecurity,
                '2026-11-24',
                'Security hardening pada Portal Member (visiyosindo-member-deal) meliputi penguatan konfigurasi .htaccess, keamanan sesi login, rate limiting, konfigurasi koneksi database localhost, pencegahan data duplikat, mitigasi XSS pada Link Manager, serta penambahan endpoint self-check keamanan.',
                'Keamanan Portal Member dan Link Manager diperkuat terhadap risiko akses tidak sah, brute force, duplikasi data, dan celah XSS.'
            ),
            $makeEntry(
                $jobMaintenance,
                '2026-11-24',
                'Perbaikan bug 404 double-encrypt Hashids 6-digit pada modul IT Maintenance, perbaikan logika auto-sync Tracking Gudang (status awal, ETA, sorting tanggal, pemulihan input manual gudang, pencegahan status selesai otomatis dari SSTB PO, dan reset tracking 193/SJBK), perbaikan izin edit gaji bulan lampau sebelum tutup buku, serta pembaruan jabatan pegawai Regulatory (Afyl) dan kop surat Jakarta Suite 52.',
                'Akses detail IT Maintenance, alur tracking gudang, edit gaji bulan lampau, serta informasi jabatan dan kop surat berjalan akurat tanpa kendala.'
            ),
            $makeEntry(
                $jobMaintenance,
                '2026-11-24',
                'Perbaikan kelas CSS/Tailwind yang tidak terkompilasi, responsivitas mobile dan desktop student portal, tata letak navbar satu baris, kontras teks dark mode pada detail berita (inline Quill styles), dan pengalihan kontak WhatsApp admin Visi Academy ke Admin Visilab pada visiyosindo-website.',
                'Tampilan website perusahaan dan student portal responsif, terbaca jelas di mode terang maupun gelap, serta kontak WhatsApp terarah ke Admin Visilab.'
            ),

            // --- RABU, 25 November 2026 (5 items) ---
            $makeEntry(
                $jobDevAnalisis,
                '2026-11-25',
                'Peluncuran Phase 1 dan redesign Visi Academy Member Portal bertema Navy & Gold Membership/Loyalty Hub pada visiyosindo-website (integrasi kartu member digital depan-belakang dengan ID dan masa berlaku dinamis, Member Pass, Benefit Hub, Info Feed, dan Rekomendasi Produk) serta pembangunan section Product Installations lengkap dengan CRUD admin.',
                'Member Portal Visi Academy tampil modern dengan kartu member digital interaktif dan manajemen dokumentasi instalasi produk aktif di panel admin.'
            ),
            $makeEntry(
                $jobDevAnalisis,
                '2026-11-25',
                'Pengembangan sistem notifikasi WhatsApp otomatis (cron) dan tombol kirim manual dengan preview untuk laporan belum absen pagi, siang, dan sore ke grup KEPEGAWAIAN VYM / VISI GROUP via Fonnte, penambahan notifikasi WA update tracking ke grup Gudang PT. VYM, serta penambahan kolom editable Link Drive Copywriting BC pada Rekap Harian Marketing.',
                'Monitoring absensi via WA grup Kepegawaian (otomatis & manual), notifikasi WA update gudang, dan pencatatan link copywriting BC berjalan terintegrasi.'
            ),
            $makeEntry(
                $jobDevAnalisis,
                '2026-11-25',
                'Pengembangan modul Dokumen & Perizinan (kategori KTUN Izin Import, Izin Pengalihan, Kategori Lain & filter pada Dokumen Rahasia; pembaruan kolom/form menu HS Code meliputi Kode HS, Keterangan, Lartas, Tarif Impor, Link; tombol notifikasi WA manual HS Code; routing notif WA ke grup IZIN K3 ISO CDAKB VYM), dukungan input multi-link dinamis beserta keterangan Faktur Pajak pada PO System, serta pemindahan link Invoice, Packing List, dan Asuransi ke data shipment Forwarder.',
                'Pengelolaan dokumen perizinan/HS Code, multi-link Faktur Pajak pada PO, dan lampiran dokumen shipment Forwarder lebih terstruktur dan terintegrasi notifikasi WA grup terkait.'
            ),
            $makeEntry(
                $jobAkunSecurity,
                '2026-11-25',
                'Pemberian hak akses CRUD menu Dokumen Product dan HS Code untuk akun Meilina Safitri (ID 23) serta konfigurasi token Fonnte khusus dan penetapan Group ID asli grup KEPEGAWAIAN VYM / VISI GROUP untuk jalur notifikasi cron absensi.',
                'Hak akses pengelolaan HS Code aktif sesuai kewenangan pengguna dan jalur pengiriman notifikasi WA cron absensi terkonfigurasi aman pada grup resmi.'
            ),
            $makeEntry(
                $jobMaintenance,
                '2026-11-25',
                'Penambahan field No. Resi dan Link Resi pada halaman edit penuh Tracking Gudang, serta perbaikan teknis pada visiyosindo-website (route fallback gambar kartu member untuk cPanel public_html, auto-create tabel product_installations agar tidak terjadi QueryException tanpa migrasi manual, perbaikan spacing/kontras Member Portal, dan penyesuaian rasio foto instalasi 4:5 portrait tanpa label tanggal).',
                'Input resi pada edit tracking gudang lengkap dan seluruh fitur Member Portal serta galeri Product Installations di website berjalan stabil tanpa error database maupun aset.'
            ),

            // --- KAMIS, 26 November 2026 (5 items) ---
            $makeEntry(
                $jobDevAnalisis,
                '2026-11-26',
                'Pengembangan fitur Export Excel dan Cetak PDF daftar HS Code pada modul Dokumen, pembaruan formula skor akhir Leaderboard KPI menjadi 60% mutu + 40% volume, serta integrasi notifikasi WA update tracking warehouse ke grup MARKETING PT. VYM lengkap dengan informasi No. PO dan No. Resi.',
                'Daftar HS Code dapat diekspor ke Excel/PDF, skor Leaderboard KPI mencerminkan bobot 60/40, dan tim Marketing menerima update pengiriman beserta No. PO dan Resi via WA.'
            ),
            $makeEntry(
                $jobDevAnalisis,
                '2026-11-26',
                'Penyempurnaan Member Portal Visi Academy pada visiyosindo-website meliputi penggantian hero vertikal dengan spotlight banner carousel dinamis (dari promo, program, dan berita), implementasi horizontal snap card carousel di beranda, pemindahan kartu member resmi ke tab profil, serta penambahan 8 benefit resmi keanggotaan Visi Academy.',
                'Halaman beranda Member Portal lebih ringkas dan informatif dengan carousel dinamis serta daftar 8 benefit resmi keanggotaan Visi Academy.'
            ),
            $makeEntry(
                $jobAkunSecurity,
                '2026-11-26',
                'Pengaturan hak akses menu dan tombol import PPh 21 pada modul Salary untuk akun Azhari, serta pembukaan hak akses supervisi seluruh karyawan, fallback auto-jobdesk, dan bypass ACC HRD khusus Direksi (Pak Bob) pada modul Task & Proyek.',
                'Akses import PPh 21 aktif untuk Azhari dan Direksi dapat mensupervisi serta memberi tugas lintas seluruh karyawan secara langsung tanpa hambatan alur ACC HRD.'
            ),
            $makeEntry(
                $jobMaintenance,
                '2026-11-26',
                'Penyatuan form penyimpanan Nilai Laporan, Penilaian Umum, dan Pencapaian pada modul Laporan Mingguan, perbaikan simetri layout tabel tanda tangan pengajuan PPA (100% pas), perbaikan teks notifikasi dan label/badge rating atasan vs tugas mandiri di Task Proyek, penghentian spam notif WA grup saat edit data tracking sekaligus menampilkan nama ekspedisi, serta perapihan styling stat strip dan sidebar Member Portal di visiyosindo-website.',
                'Simpan penilaian laporan mingguan tersimpan utuh dalam satu form, cetak tanda tangan PPA simetris, notifikasi Task Proyek dan Tracking akurat tanpa spam, serta UI Member Portal rapi.'
            ),
            $makeEntry(
                $jobKoordinasi,
                '2026-11-26',
                'Review, evaluasi, dan penggabungan (merge PR #3, #4, #5) pembaruan sistem notifikasi WhatsApp Absensi bersama tim terkait meliputi penambahan detail keterangan cuti/izin/sakit dan jam terlambat, tampilan status Nihil bila tidak ada pelanggaran/izin, serta sinkronisasi data karyawan dinas (surat_pd_dinas dan absensi).',
                'Pembaruan laporan WA absensi terintegrasi ke branch utama dengan data cuti, izin, keterlambatan, dan perjalanan dinas yang sinkron.'
            ),

            // --- JUMAT, 27 November 2026 (5 items) ---
            $makeEntry(
                $jobDevAnalisis,
                '2026-11-27',
                'Pembangunan fitur Export Excel seluruh data Persetujuan berdasarkan rentang tanggal dan tahun beserta optimasi performa query O(N+M), deduplikasi surat_list, penambahan sheet ringkasan, dan pencegahan kehabisan memori (OOM) saat generasi Excel.',
                'Export Excel seluruh dokumen persetujuan berdasarkan tanggal/tahun berjalan cepat, hemat memori, bebas duplikasi, dan dilengkapi sheet ringkasan.'
            ),
            $makeEntry(
                $jobDevAnalisis,
                '2026-11-27',
                'Pengembangan fitur lanjutan Tracking Import (pemilihan produk dari PO, integrasi master HS Code, rincian pajak impor 3 kolom, dan tombol notifikasi WA manual), penambahan tombol khusus General Manager untuk menolak PO yang telah disetujui beserta perapihan banner header status PO, serta fitur pengaturan deadline revisi oleh pemberi tugas dan pembatasan rating maksimal bintang 4 pada Task Proyek.',
                'Tracking Import terintegrasi produk PO/HS Code/pajak 3 kolom, GM memiliki kontrol penolakan PO disetujui dengan tampilan header rapi, dan alur revisi Task Proyek memiliki batas deadline serta rating maks bintang 4.'
            ),
            $makeEntry(
                $jobAkunSecurity,
                '2026-11-27',
                'Penautan akun General Affair (ID 58) dengan akun Novem (ID 771) untuk alur ACC dan notifikasi WhatsApp, serta penyesuaian hak akses dan penyembunyian menu Audit PBOK di tab Home khusus untuk akun General Affair.',
                'Alur ACC dan notifikasi WA General Affair terhubung ke akun Novem dan hak akses menu Audit PBOK pada akun GA dibatasi sesuai kewenangan.'
            ),
            $makeEntry(
                $jobMaintenance,
                '2026-11-27',
                'Perbaikan perhitungan SLA Approval PO pada Leaderboard KPI agar mengecualikan masa tunggu revisi sekaligus menampilkan rincian dokumen telat, perbaikan tampilan badge status penolakan pada box approval GM, serta perbaikan header tabel perbandingan Forwarder jika terdapat nama forwarder kembar.',
                'Perhitungan SLA approval PO pada KPI lebih adil dan transparan, status penolakan GM tampil jelas, serta tabel perbandingan Forwarder tidak rusak saat ada nama kembar.'
            ),
            $makeEntry(
                $jobKoordinasi,
                '2026-11-27',
                'Review dan penggabungan (merge PR #6) penyesuaian jadwal cron notifikasi laporan absensi siang khusus hari Jumat menjadi pukul 14:00 WIB sesuai operasional kepegawaian.',
                'Jadwal laporan absensi siang hari Jumat resmi berjalan pukul 14:00 WIB pada produksi.'
            ),
        ];

        $this->db->where('id_pengaju', $uid)
            ->where('tanggal >=', '2026-11-23')
            ->where('tanggal <=', '2026-11-27')
            ->delete('laporan');
        $deletedPrev = $this->db->affected_rows();

        $inserted = 0;
        $perDayCounts = [];
        foreach ($entries as $row) {
            $this->db->insert('laporan', $row);
            $inserted++;
            $tgl = $row['tanggal'];
            $perDayCounts[$tgl] = ($perDayCounts[$tgl] ?? 0) + 1;
        }

        addLog('Laporan', "Inject otomatis laporan mingguan Dimas Chandra Winata 23-27 Nov 2026 (Insert: {$inserted})");

        echo json_encode([
            'status'         => 'success',
            'msg'            => "Laporan mingguan Dimas Chandra Winata (23-27 Nov 2026) berhasil disimpan ke database ({$inserted} item).",
            'user'           => $user->nama,
            'deleted_prev'   => $deletedPrev,
            'inserted'       => $inserted,
            'per_day_counts' => $perDayCounts,
            'job_map'        => $jobMap,
            'all_jobs'       => $allJobs,
        ]);
    }
}

