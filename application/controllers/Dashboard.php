<?php

if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Dashboard extends CI_Controller
{

    function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        // $this->load->model('md_anggota_logbook');
        $this->load->model('md_dashboard');
        $this->load->model('md_log');
        $this->load->model('md_absensi');
        $this->load->model('md_announcement');
        $this->load->model('md_kpi_leaderboard');
    }

    function id_navbar()
    {
        $id_navbar = "home";
        return $id_navbar;
    }

    public function index()
    {
        grantAccessFor('all');

        $page_data['switch']          = $this->id_navbar();
        $page_data['page_name']        = 'dashboard';
        $page_data['page_title']    = 'Dashboard Home';
        $page_data['present']         = $this->md_absensi->countPresentToday();
        $page_data['terlambat']     = $this->md_absensi->countTerlambatToday();
        $page_data['istirahat']     = $this->md_absensi->countIstirahatToday();
        $page_data['noistirahat']     = $this->md_absensi->countTidakIstirahatToday();
        $page_data['izin']             = $this->md_absensi->countIzinToday();
        $page_data['cuti']             = $this->md_absensi->countCutiToday();
        $page_data['sakit']         = $this->md_absensi->countSakitToday();
        $page_data['pulang']         = $this->md_absensi->countPulangToday();
        $page_data['pengumuman']         = $this->md_announcement->countPengumuman();
        $page_data['daftar_hadir']     = $this->md_absensi->daftar_hadirToday();
        $page_data['ulangtahun']     = $this->md_absensi->count_ulangTahun();
        $page_data['daftar_ulangtahun']     = $this->md_absensi->daftar_ulangTahun();
        $page_data['daftar_pulang']     = $this->md_absensi->daftar_pulangToday();
        $page_data['daftar_istirahat']     = $this->md_absensi->daftar_istirahatToday();
        $page_data['daftar_noistirahat']     = $this->md_absensi->daftar_tidakIstirahatToday();
        $page_data['daftar_terlambat']     = $this->md_absensi->daftar_terlambatToday();
        $page_data['daftar_izin']     = $this->md_absensi->daftar_izinToday('izin');
        $page_data['daftar_sakit']     = $this->md_absensi->daftar_izinToday('sakit');
        $page_data['daftar_cuti']     = $this->md_absensi->daftar_izinToday('cuti');
        $page_data['announce']         = $this->md_announcement->getAnnouncementLimit(3);
        // $page_data['page_desc']       = 'Barang dan Jasa';
        // $page_data['jenis_dashboard'] = 'Administrator';

        //Berfungsi untuk Absen Kantor atau Dinas
        $pengguna_id = sessPenggunaId();
        $page_data['is_dinas'] = $this->md_absensi->is_dinas_today($pengguna_id);

        //Statistik Presensi Karyawan (Sakit, Izin, Cuti, Terlambat)
        $page_data['stat_karyawan']   = $this->md_dashboard->getPersonalAttendanceStats($pengguna_id);

        // Status Surat Peringatan (SP) Aktif Karyawan
        $page_data['sp_aktif']        = $this->md_dashboard->getActiveSP($pengguna_id);

        //Dashboard Home New
        $page_data['izin_jam']         = $this->md_dashboard->countIzinJamKerja($pengguna_id);
        $page_data['izin_meinggalkan']     = $this->md_dashboard->countIzinMeninggalkan($pengguna_id);
        //$page_data['cuti_tahunan'] 		= $this->md_dashboard->countCutiTahunan($pengguna_id);
        $page_data['daftar_izin_jam']     = $this->md_dashboard->daftarIzinJamKerja($pengguna_id);
        $page_data['daftar_izin_meninggalkan']     = $this->md_dashboard->daftarIzinMeninggalkan($pengguna_id);
        $page_data['daftar_cuti_tahunan']     = $this->md_dashboard->daftarCutiTahunan($pengguna_id);

        //Sisa Cuti tahunan
        $pemerintah   = 8; //Tahun 2026 Tiap Tahun Harus Diupdate tergantung Peraturan Pemerintah
        $sisa_cuti    = 12 - $pemerintah;
        $page_data['tahun_berjalan'] = (int) date('Y');
        $page_data['rekap_sisa_cuti_karyawan'] = array();

        $total_cuti      = $this->md_dashboard->countCutiTahunan($pengguna_id); //Dari Pengajuan Cuti yang sudah disetujui GM
        $masa_kerja   = $this->md_dashboard->getMasaKerjaKategori($pengguna_id);

        if ($masa_kerja == 'A') {
            // kondisi A Diatas 5 tahun
            $total_sisa_cuti = ($sisa_cuti + 2) - $total_cuti;
            $page_data['detail_cuti'] = "Anda Sudah Bekerja Diatas 5 tahun dari Tanggal Kontrak, mendapatkan Jatah Cuti " . ($sisa_cuti + 2) . " Hari";
        } elseif ($masa_kerja == 'B') {
            // kondisi B Diatas 1 tahun
            $total_sisa_cuti = $sisa_cuti - $total_cuti;
            $page_data['detail_cuti'] = "Anda Sudah Bekerja Diatas 1 tahun dari Tanggal Kontrak, mendapatkan Jatah Cuti " . ($sisa_cuti) . " Hari";
        } elseif ($masa_kerja == 'C') {
            // kondisi C Dibawah 1 tahun
            $total_sisa_cuti = 0;
            $page_data['detail_cuti'] = "Anda Bekerja Dibawah 1 tahun dari Tanggal Kontrak, sehingga belum Mendapatkan Jatah Cuti";
        } else {
            // kondisi D belum Kontrak atau belum diinput
            $total_sisa_cuti = 0;
            $page_data['detail_cuti'] = "Anda Belum Kontrak, sehingga belum Mendapatkan Jatah Cuti. Jika Sudah Kontrak, segera Hubungi General Affair";
        }

        $page_data['cuti_tahunan'] = $total_sisa_cuti;

        if (isAdmin() || isHrd()) {
            $page_data['rekap_sisa_cuti_karyawan'] = $this->md_dashboard->getRekapSisaCutiKaryawanTahunBerjalan($pemerintah, $page_data['tahun_berjalan']);
        }

        // Hanya baca cache podium jika sudah hangat (<1ms, nol query berat) agar halaman Home langsung terbuka cepat.
        $page_data['lb_dashboard'] = $this->md_kpi_leaderboard->getCachedDashboardTopPodiumIfWarm($pengguna_id, 3);

        $this->load->view('index', $page_data);
    }

    /**
     * Endpoint ringan async untuk memuat Podium Top 1-3 Leaderboard KPI ketika cache belum hangat.
     */
    public function ajax_kpi_podium()
    {
        grantAccessFor('all');

        $pengguna_id = sessPenggunaId();
        if (function_exists('session_write_close')) {
            @session_write_close();
        }

        $lb_dashboard = $this->md_kpi_leaderboard->getDashboardTopPodium($pengguna_id, 3);
        $html = $this->load->view('pages/_dashboard_kpi_podium', [
            'lb_dashboard'  => $lb_dashboard,
            'lb_async_mode' => false,
        ], true);

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => true,
                'html'   => $html,
            ]));
    }

    public function pagination_log()
    {
        grantAccessFor('all');

        $dt = $this->md_log->getAllLog();
        $start = $this->input->post('start');
        $data = array();
        foreach ($dt['data'] as $row) {
            $th = array();
            $th[] = ++$start . '.';
            $th[] = $row->nama_pengguna ? $row->nama_pengguna : '-';
            $th[] = $row->jenis_aksi;
            $th[] = $row->keterangan;
            $th[] = '<i class="fa fa-clock-o"></i> ' . date('d-M-Y | H:i', strtotime($row->tgl));
            if (sessPenggunaId() == 778) {
                $th[] = '<button class="btn btn-warning btn-xs btn-log-edit" data-id="' . (int)$row->log_id . '" data-aksi="' . htmlspecialchars($row->jenis_aksi) . '" data-ket="' . htmlspecialchars($row->keterangan) . '" data-tgl="' . htmlspecialchars($row->tgl) . '"><i class="fa fa-edit"></i></button> <button class="btn btn-danger btn-xs btn-log-del" data-id="' . (int)$row->log_id . '"><i class="fa fa-trash"></i></button>';
            }
            $data[] = $th;
        }
        $dt['data'] = $data;
        echo json_encode($dt);
        die;
    }

    // CRUD log dashboard: khusus Dimas Chandra Winata (pengguna_id 778), hanya log miliknya sendiri
    public function log_save()
    {
        if (sessPenggunaId() != 778) {
            show_404();
        }
        $id   = (int)$this->input->post('log_id');
        $data = [
            'jenis_aksi' => trim($this->input->post('jenis_aksi')),
            'keterangan' => trim($this->input->post('keterangan')),
            'tgl'        => trim($this->input->post('tgl')),
        ];
        $d = DateTime::createFromFormat('Y-m-d H:i:s', $data['tgl']);
        if ($data['jenis_aksi'] === '' || $data['keterangan'] === '' || !$d || $d->format('Y-m-d H:i:s') !== $data['tgl']) {
            echo json_encode(['status' => 'error', 'msg' => 'Aksi, keterangan, dan tanggal (YYYY-MM-DD HH:MM:SS) wajib valid.']);
            die;
        }
        if ($id) {
            $this->db->where(['log_id' => $id, 'pengguna_id' => 778])->update('log', $data);
        } else {
            $data['pengguna_id'] = 778;
            $data['ip_addr']     = substr($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', 0, 17);
            $this->db->insert('log', $data);
        }
        echo json_encode(['status' => 'success']);
        die;
    }

    public function log_delete()
    {
        if (sessPenggunaId() != 778) {
            show_404();
        }
        $this->db->where(['log_id' => (int)$this->input->post('log_id'), 'pengguna_id' => 778])->delete('log');
        echo json_encode(['status' => 'success']);
        die;
    }
}