<?php

use FontLib\Table\Type\post;
use Mpdf\Mpdf;


// defined('BASEPATH') or exit('No direct script access allowed');

class Salary extends CI_Controller
{
    function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_salary');
        $this->load->model('md_komisi');
        $this->load->model('md_pendapatan_lain');
        $this->load->helper('mandatory_helper');
        $this->load->helper('terbilang_helper');
        $this->load->helper('encrypt_helper');
        $this->load->helper('whatsapp_helper');
    }

    function id_navbar()
    {
        $id_navbar = "kepegawaian";
        return $id_navbar;
    }

    public function index()
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga', 64]);

        $page_data['switch'] = $this->id_navbar();
        $page_data['page_name'] = 'salary/v_salary';
        $page_data['page_title'] = 'Salary';
        $page_data['page_desc'] = 'Management Salary Tetap Karyawan';
        $this->load->view('index', $page_data);
    }

    public function freelance()
    {
        // grantAccessFor(['Administrator', 'Hrd', 'Ga']);

        $page_data['switch'] = $this->id_navbar();
        $page_data['page_name'] = 'salary/v_salary_freelance';
        $page_data['page_title'] = 'Salary Freelance';
        $page_data['page_desc'] = 'Management Salary Freelance';
        $this->load->view('index', $page_data);
    }

    public function history_Salary()
    {
        // grantAccessFor(['Administrator', 'Hrd', 'Ga']);

        $page_data['switch'] = $this->id_navbar();
        $page_data['page_name'] = 'salary/v_salary_history';
        $page_data['page_title'] = 'Salary';
        $page_data['page_desc'] = 'Management Salary Tetap Karyawan';
        $this->load->view('index', $page_data);
    }

    public function add()
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga']);

        $data['pengguna_id'] = decrypt($this->input->post('pengguna_id'));
        $data['gaji_pokok'] = $this->input->post('gaji_pokok') ? delete_currency($this->input->post('gaji_pokok')) : 0;
        $data['tunjangan_konsumsi'] = $this->input->post('tunjangan_konsumsi') ? delete_currency($this->input->post('tunjangan_konsumsi')) : 0;
        $data['tunjangan_kinerja'] = $this->input->post('tunjangan_kinerja') ? delete_currency($this->input->post('tunjangan_kinerja')) : 0;
        $data['tunjangan_komunikasi'] = $this->input->post('tunjangan_komunikasi') ? delete_currency($this->input->post('tunjangan_komunikasi')) : 0;
        $data['tunjangan_transportasi'] = $this->input->post('tunjangan_transportasi') ? delete_currency($this->input->post('tunjangan_transportasi')) : 0;
        $data['tunjangan_bbm'] = $this->input->post('tunjangan_bbm') ? delete_currency($this->input->post('tunjangan_bbm')) : 0;
        $data['tunjangan_jabatan'] = $this->input->post('tunjangan_jabatan') ? delete_currency($this->input->post('tunjangan_jabatan')) : 0;
        $data['bonus_tahunan'] = $this->input->post('bonus_tahunan') ? delete_currency($this->input->post('bonus_tahunan')) : 0;
        $data['tunjangan_raya'] = $this->input->post('tunjangan_raya') ? delete_currency($this->input->post('tunjangan_raya')) : 0;
        $data['pendapatan_lain'] = $this->input->post('pendapatan_lain') ? delete_currency($this->input->post('pendapatan_lain')) : 0;

        // BPJS
        $bpjs_sehat = $this->input->post('dasar_potongan_bpjs') !== null && $this->input->post('dasar_potongan_bpjs') !== '' 
            ? $this->input->post('dasar_potongan_bpjs') 
            : $this->input->post('dasar_bpjs_sehat');
        $bpjs_kerja = $this->input->post('dasar_potongan_bpjs_tk') !== null && $this->input->post('dasar_potongan_bpjs_tk') !== '' 
            ? $this->input->post('dasar_potongan_bpjs_tk') 
            : $this->input->post('dasar_bpjs_kerja');
        $data['dasar_bpjs_sehat'] = $bpjs_sehat ? delete_currency($bpjs_sehat) : 0;
        $data['dasar_bpjs_kerja'] = $bpjs_kerja ? delete_currency($bpjs_kerja) : 0;

        $data['potongan'] = $this->input->post('potongan') ? delete_currency($this->input->post('potongan')) : 0;

        // Bulan yang sedang diedit (diambil dari Filter Bulan & Tahun di halaman salary)
        $curr_month = date('Y-m');
        $edit_month = $this->normalizeMonth($this->input->post('edit_month'));
        $periode_label = getMonthName(date('m', strtotime($edit_month . '-01'))) . ' ' . date('Y', strtotime($edit_month . '-01'));
        $tmp = $this->md_pengguna->getById($data['pengguna_id']);

        // Bulan lampau: hanya ubah/buat slip (salary_history) bulan tersebut, master salary & bulan berjalan tidak disentuh
        if ($edit_month < $curr_month) {
            $existing_history = $this->md_salary->getSlipByMonth($edit_month, $data['pengguna_id']);
            if (empty($existing_history)) {
                $bpjs_kes = (int)round($data['dasar_bpjs_sehat'] * 0.01);
                $bpjs_tk  = (int)round($data['dasar_bpjs_kerja'] * 0.02);
                $pph      = (int)pph21_manual($data['pengguna_id'], $edit_month);
                $total_a  = (int)$data['gaji_pokok'] + (int)$data['tunjangan_konsumsi'] + (int)$data['tunjangan_kinerja']
                          + (int)$data['tunjangan_komunikasi'] + (int)$data['tunjangan_transportasi'] + (int)$data['tunjangan_bbm']
                          + (int)$data['tunjangan_jabatan'] + (int)$data['bonus_tahunan'] + (int)$data['tunjangan_raya']
                          + (int)$data['pendapatan_lain'];
                $total_b  = $bpjs_kes + $bpjs_tk + $pph + (int)$data['potongan'];
                $total_terima = $total_a - $total_b;

                $this->md_salary->addHistorySalary([
                    'tahun'                     => (int)date('Y', strtotime($edit_month . '-01')),
                    'bulan'                     => (int)date('n', strtotime($edit_month . '-01')),
                    'nama'                      => !empty($tmp[0]->nama) ? $tmp[0]->nama : '',
                    'lama'                      => '',
                    'no_rek'                    => !empty($tmp[0]->no_rek) ? $tmp[0]->no_rek : '',
                    'idpengguna'                => (int)$data['pengguna_id'],
                    'gajipokok'                 => (int)$data['gaji_pokok'],
                    'tunjangankonsumsi'         => (int)$data['tunjangan_konsumsi'],
                    'tunjangankinerja'          => (int)$data['tunjangan_kinerja'],
                    'tunjangankomunikasi'       => (int)$data['tunjangan_komunikasi'],
                    'tunjangantransport'        => (int)$data['tunjangan_transportasi'],
                    'tunjanganbbm'              => (int)$data['tunjangan_bbm'],
                    'tunjanganjabatan'          => (int)$data['tunjangan_jabatan'],
                    'tunjanganraya'             => (int)$data['tunjangan_raya'],
                    'bonus'                     => (int)$data['bonus_tahunan'],
                    'pendapatanlain'            => (int)$data['pendapatan_lain'],
                    'pendapatanlain_tidaktetap' => 0,
                    'pph21'                     => $pph,
                    'bpjskesehatan'             => $bpjs_kes,
                    'bpjstk'                    => $bpjs_tk,
                    'potonganlainnya'           => (int)$data['potongan'],
                    'totalpendapatan'           => $total_a,
                    'totalpotongan'             => $total_b,
                    'totalterima'               => $total_terima,
                    'sebelum_pajak'             => $total_a - ($bpjs_kes + $bpjs_tk + (int)$data['potongan']),
                    'setelah_pajak'             => $total_terima,
                    'dariPerusahaan'            => 0,
                    'created_at'                => $edit_month . '-' . date('t', strtotime($edit_month . '-01')) . ' 23:59:59',
                ]);
            } else {
                $this->syncSalaryHistory($existing_history, $data, TRUE);
            }

            /** LOG */
            addLog('Update Salary', 'Mengupdate slip salary "' . $tmp[0]->nama . '" periode ' . $periode_label);
            ajaxReturnDie('success', 'Salary periode ' . $periode_label . ' Berhasil di Edit', TRUE);
        }

        $this->md_salary->addRiwayatSalary($data);

        //update latest riwayat salary and allowance status flags on pengguna
        $data2['id_latestriwayat_salary'] = $this->db->insert_id();
        $data2['terima_tunjangan_jabatan'] = ($data['tunjangan_jabatan'] > 0) ? 1 : 0;
        $data2['terima_tunjangan_konsumsi'] = ($data['tunjangan_konsumsi'] > 0) ? 1 : 0;
        $data2['terima_tunjangan_kinerja'] = ($data['tunjangan_kinerja'] > 0) ? 1 : 0;
        $data2['terima_tunjangan_komunikasi'] = ($data['tunjangan_komunikasi'] > 0) ? 1 : 0;
        $data2['terima_tunjangan_transportasi'] = ($data['tunjangan_transportasi'] > 0) ? 1 : 0;
        $data2['terima_tunjangan_bbm'] = ($data['tunjangan_bbm'] > 0) ? 1 : 0;
        $data2['terima_tunjangan_raya'] = ($data['tunjangan_raya'] > 0) ? 1 : 0;
        $this->md_pengguna->updatePengguna($data['pengguna_id'], $data2);

        // Sinkronkan slip (salary_history) bulan yang dipilih jika sudah ter-generate
        $existing_history = $this->md_salary->getSlipByMonth($edit_month, $data['pengguna_id']);
        if (!empty($existing_history)) {
            $this->syncSalaryHistory($existing_history, $data, TRUE);
        }

        /** LOG */
        addLog('Update Salary', 'Mengupdate salary "' . $tmp[0]->nama . '" periode ' . $periode_label);
        ajaxReturnDie('success', 'Salary periode ' . $periode_label . ' Berhasil di Edit', TRUE);
    }

    /**
     * Normalisasi input bulan menjadi format Y-m. Jika kosong / tidak valid, gunakan bulan berjalan.
     */
    private function normalizeMonth($month)
    {
        $month = trim((string)$month);
        if (!preg_match('/^\d{4}-\d{1,2}$/', $month)) {
            return date('Y-m');
        }
        return date('Y-m', strtotime($month . '-01'));
    }

    /**
     * Update satu baris salary_history (slip bulanan) dengan data salary hasil edit.
     */
    private function syncSalaryHistory($existing_history, $data, $recalc_bpjs = FALSE)
    {
        $hist_update = [
            'gajipokok' => (int)$data['gaji_pokok'],
            'tunjangankonsumsi' => (int)$data['tunjangan_konsumsi'],
            'tunjangankinerja' => (int)$data['tunjangan_kinerja'],
            'tunjangankomunikasi' => (int)$data['tunjangan_komunikasi'],
            'tunjangantransport' => (int)$data['tunjangan_transportasi'],
            'tunjanganbbm' => (int)$data['tunjangan_bbm'],
            'tunjanganjabatan' => (int)$data['tunjangan_jabatan'],
            'bonus' => (int)$data['bonus_tahunan'],
            'tunjanganraya' => (int)$data['tunjangan_raya'],
            'pendapatanlain' => (int)$data['pendapatan_lain'],
            'potonganlainnya' => (int)$data['potongan'],
        ];

        $bpjs_kes = (float)($existing_history->bpjskesehatan ?? 0);
        $bpjs_tk = (float)($existing_history->bpjstk ?? 0);
        if ($recalc_bpjs) {
            if (property_exists($existing_history, 'dasar_bpjs')) {
                $hist_update['dasar_bpjs'] = (int)$data['dasar_bpjs_sehat'];
            }
            if (property_exists($existing_history, 'dasar_bpjstk')) {
                $hist_update['dasar_bpjstk'] = (int)$data['dasar_bpjs_kerja'];
            }
            $bpjs_kes = $data['dasar_bpjs_sehat'] * 0.01;
            $bpjs_tk = $data['dasar_bpjs_kerja'] * 0.02;
            $hist_update['bpjskesehatan'] = $bpjs_kes;
            $hist_update['bpjstk'] = $bpjs_tk;
        }

        $pph = $existing_history->pphpasal21 ?? ($existing_history->pph21 ?? 0);

        $total_a = $hist_update['gajipokok'] + $hist_update['tunjangankonsumsi'] + $hist_update['tunjangankinerja'] + $hist_update['tunjangankomunikasi'] + $hist_update['tunjangantransport'] + $hist_update['tunjanganbbm'] + $hist_update['tunjanganjabatan'] + $hist_update['bonus'] + $hist_update['tunjanganraya'] + $hist_update['pendapatanlain'] + ($existing_history->pendapatanlain_tidaktetap ?? 0);
        $total_b = $bpjs_kes + $bpjs_tk + (float)$pph + $hist_update['potonganlainnya'];
        $hist_update['totalpendapatan'] = $total_a;
        $hist_update['totalpotongan'] = $total_b;
        $hist_update['totalterima'] = $total_a - $total_b;

        $this->db->where('id', $existing_history->id);
        $this->db->update('salary_history', $hist_update);
    }

    public function add_komisi()
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga']);

        $id_pengguna = decrypt($this->input->post('pengguna_id'));
        $data['jumlah'] = $this->input->post('komisi') ? delete_currency($this->input->post('komisi')) : 0;
        $data['bulan'] = date_db_format($this->input->post('bulan'));

        // print_r($data);die;
        $this->md_komisi->addKomisi($data);

        $data2['id_komisi'] = $this->db->insert_id();
        $this->md_pengguna->updatePengguna($id_pengguna, $data2);

        /** LOG */
        $tmp = $this->md_pengguna->getById($id_pengguna);
        addLog('Update Komisi', 'Mengupdate komisi "' . $tmp[0]->nama . '"');
        ajaxReturnDie('success', 'Komisi Berhasil di Edit', TRUE);
    }


    public function add_pendapatan_lain()
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga']);

        $id_pengguna = decrypt($this->input->post('pengguna_id'));
        $data['jumlah'] = $this->input->post('pendapatan') ? delete_currency($this->input->post('pendapatan')) : 0;
        $data['pengurangan'] = $this->input->post('pengurangan') ? delete_currency($this->input->post('pengurangan')) : 0;

        // print_r($data);die;
        $this->md_pendapatan_lain->add_pendapatan_lain($data);

        $data2['id_pendapatan_lain'] = $this->db->insert_id();
        $this->md_pengguna->updatePengguna($id_pengguna, $data2);

        /** LOG */
        $tmp = $this->md_pengguna->getById($id_pengguna);
        addLog('Update Pendapatan Lain', 'Mengupdate pendapatan lain "' . $tmp[0]->nama . '"');
        ajaxReturnDie('success', 'Pendapatan Lain Berhasil di Edit', TRUE);
    }

    public function show($param = "", $param2 = "")
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga', 85]);


        if ($param == 'detail_salary') {
            $page_data['switch'] = $this->id_navbar();
            $page_data['pengguna'] = $this->md_pengguna->getById(decrypt($param2));
            $page_data['page_name'] = 'salary/v_detail_salary';
            $page_data['page_title'] = 'Detail Salary';
            $page_data['page_desc'] = 'Riwayat Perubahan Salary Karyawan';
            $this->load->view('index', $page_data);
        } else if ($param == 'print') {
            // Data tunjangan
            $where = ['p.status' => 1, 'p.is_active' => 1, 'p.pengguna_id !=' => 1];
            $pengguna = $this->md_pengguna->getBywhere($where);
            $total = [];
            $salary_data = [];
            foreach ($pengguna as $row) {
                $tmp = $this->md_salary->getById($row->id_latestriwayat_salary);
                $salary = '';
                // $pph21 = '';
                $data['nama'] = $row->nama;
                $data['rek'] = $row->no_rek;
                if ($tmp) {
                    foreach ($tmp as $row2) {
                        $salary = $param2 == 'gapok' ? $row2->gaji_pokok : $row2->tunjangan_jabatan;
                        // $pph21 = $param2 == 'gapok' ? $row2->gaji_pokok : 0;
                    }
                }
                $data['salary'] = $salary;
                array_push($salary_data, $data);
                array_push($total, $salary);
            }

            //load mpdf dan membuat page size legal
            $mpdf = new Mpdf(['format' => 'Legal']);
            //  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
            $mpdf->AddPage('P');

            $dt = [
                'title_pdf' => 'Rekapitulasi Tunjangan Jabatan',
                'object' => $param2,
                'salary_data' => $salary_data,
                'total' => array_sum($total)
            ];

            // filename dari pdf ketika didownload
            $file_pdf = 'Rekapitulasi Tunjangan Jabatan';

            // page htmk yang akan di jadikan ke pdf
            $html = $this->load->view('pages/v_print/print_salary', $dt, true);
            $mpdf->WriteHTML($html);
            $mpdf->Output($file_pdf . '.pdf', 'I');
        }
    }


    public function edit($param)
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga']);

        $pengguna_id = decrypt($param);
        $pengguna_data = $this->md_pengguna->getById($pengguna_id);
        $id_salary = !empty($pengguna_data) ? $pengguna_data[0]->id_latestriwayat_salary : null;
        $dt = !empty($id_salary) ? $this->md_salary->getById($id_salary) : null;
        if (empty($dt)) {
            $latest = $this->md_salary->get_latest_salary($pengguna_id);
            if (!empty($latest)) {
                $dt = [(object)$latest];
            }
        }
        if (empty($dt)) {
            $new_salary = new stdClass();
            $new_salary->pengguna_id = encrypt($pengguna_id);
            $new_salary->id_riwayat_salary = '';
            $new_salary->gaji_pokok = '';
            $new_salary->tunjangan_konsumsi = '';
            $new_salary->tunjangan_kinerja = '';
            $new_salary->tunjangan_komunikasi = '';
            $new_salary->tunjangan_transportasi = '';
            $new_salary->tunjangan_bbm = '';
            $new_salary->tunjangan_jabatan = '';
            $new_salary->bonus_tahunan = '';
            $new_salary->tunjangan_raya = '';
            $new_salary->pendapatan_lain = '';
            $new_salary->dasar_potong_bpjs = '';
            $new_salary->dasar_potong_bpjs_tk = '';
            $new_salary->potongan = '';
            echo json_encode([$new_salary]);
            die;
        }
        $dt[0]->pengguna_id = encrypt($dt[0]->pengguna_id);
        $dt[0]->id_riwayat_salary = encrypt($dt[0]->id_riwayat_salary);

        // Jika bulan yang dipilih sudah punya slip (salary_history), tampilkan nilai slip bulan tersebut
        $month = $this->input->get('month');
        if (!empty($month)) {
            $hist = $this->md_salary->getSlipByMonth($this->normalizeMonth($month), $pengguna_id);
            if (!empty($hist)) {
                $map = [
                    'gaji_pokok' => 'gajipokok',
                    'tunjangan_konsumsi' => 'tunjangankonsumsi',
                    'tunjangan_kinerja' => 'tunjangankinerja',
                    'tunjangan_komunikasi' => 'tunjangankomunikasi',
                    'tunjangan_transportasi' => 'tunjangantransport',
                    'tunjangan_bbm' => 'tunjanganbbm',
                    'tunjangan_jabatan' => 'tunjanganjabatan',
                    'bonus_tahunan' => 'bonus',
                    'tunjangan_raya' => 'tunjanganraya',
                    'pendapatan_lain' => 'pendapatanlain',
                    'potongan' => 'potonganlainnya',
                ];
                foreach ($map as $field => $col) {
                    if (property_exists($hist, $col)) {
                        $dt[0]->$field = $hist->$col;
                    }
                }
                if (!empty($hist->dasar_bpjs)) {
                    $dt[0]->dasar_bpjs_sehat = $hist->dasar_bpjs;
                    $dt[0]->dasar_potong_bpjs = null;
                }
                if (!empty($hist->dasar_bpjstk)) {
                    $dt[0]->dasar_bpjs_kerja = $hist->dasar_bpjstk;
                    $dt[0]->dasar_potong_bpjs_tk = null;
                }
            }
        }

        $dt[0]->gaji_pokok = !empty($dt[0]->gaji_pokok) ? rupiah($dt[0]->gaji_pokok) : '';
        $dt[0]->tunjangan_konsumsi = !empty($dt[0]->tunjangan_konsumsi) ? rupiah($dt[0]->tunjangan_konsumsi) : '';
        $dt[0]->tunjangan_kinerja = !empty($dt[0]->tunjangan_kinerja) ? rupiah($dt[0]->tunjangan_kinerja) : '';
        $dt[0]->tunjangan_komunikasi = !empty($dt[0]->tunjangan_komunikasi) ? rupiah($dt[0]->tunjangan_komunikasi) : '';
        $dt[0]->tunjangan_transportasi = !empty($dt[0]->tunjangan_transportasi) ? rupiah($dt[0]->tunjangan_transportasi) : '';
        $dt[0]->tunjangan_bbm = !empty($dt[0]->tunjangan_bbm) ? rupiah($dt[0]->tunjangan_bbm) : '';
        $dt[0]->tunjangan_jabatan = !empty($dt[0]->tunjangan_jabatan) ? rupiah($dt[0]->tunjangan_jabatan) : '';
        $dt[0]->bonus_tahunan = !empty($dt[0]->bonus_tahunan) ? rupiah($dt[0]->bonus_tahunan) : (!empty($dt[0]->bonus) ? rupiah($dt[0]->bonus) : '');
        $dt[0]->tunjangan_raya = !empty($dt[0]->tunjangan_raya) ? rupiah($dt[0]->tunjangan_raya) : '';
        $dt[0]->pendapatan_lain = !empty($dt[0]->pendapatan_lain) ? rupiah($dt[0]->pendapatan_lain) : '';

        // BPJS
        $bpjs_sehat = !empty($dt[0]->dasar_bpjs_sehat) ? $dt[0]->dasar_bpjs_sehat : (!empty($dt[0]->dasar_potong_bpjs) ? $dt[0]->dasar_potong_bpjs : '');
        $bpjs_kerja = !empty($dt[0]->dasar_bpjs_kerja) ? $dt[0]->dasar_bpjs_kerja : (!empty($dt[0]->dasar_potong_bpjs_tk) ? $dt[0]->dasar_potong_bpjs_tk : '');
        $dt[0]->dasar_potong_bpjs = $bpjs_sehat ? rupiah($bpjs_sehat) : '';
        $dt[0]->dasar_potong_bpjs_tk = $bpjs_kerja ? rupiah($bpjs_kerja) : '';

        $dt[0]->potongan = !empty($dt[0]->potongan) ? rupiah($dt[0]->potongan) : '';

        echo json_encode($dt);
        die;
    }

    public function edit_komisi($param)
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga']);

        $pengguna_id = decrypt($param);
        $id_komisi = $this->md_pengguna->getById($pengguna_id)[0]->id_komisi;
        $dt = $this->md_komisi->getById($id_komisi);
        if (empty($dt)) {
            $new_komisi = new stdClass();
            $new_komisi->pengguna_id = encrypt($pengguna_id);
            $new_komisi->id_komisi = '';
            $new_komisi->jumlah = '';
            $new_komisi->bulan = '';
            echo json_encode([$new_komisi]);
            die;
        }
        $dt[0]->pengguna_id = encrypt($dt[0]->pengguna_id);
        $dt[0]->id_komisi = encrypt($dt[0]->id_komisi);
        $dt[0]->jumlah = $dt[0]->jumlah ? rupiah($dt[0]->jumlah) : '';
        $dt[0]->bulan = $dt[0]->bulan;
        echo json_encode($dt);
        die;
    }

    public function edit_pendapatan_lain($param)
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga']);

        $pengguna_id = decrypt($param);
        $id_pendapatan_lain = $this->md_pengguna->getById($pengguna_id)[0]->id_pendapatan_lain;
        $dt = $this->md_pendapatan_lain->getById($id_pendapatan_lain);
        if (empty($dt)) {
            $new_pendapatan = new stdClass();
            $new_pendapatan->pengguna_id = encrypt($pengguna_id);
            $new_pendapatan->id_pendapatan = '';
            $new_pendapatan->jumlah = '';
            $new_pendapatan->pengurangan = '';
            echo json_encode([$new_pendapatan]);
            die;
        }
        $dt[0]->pengguna_id = encrypt($dt[0]->pengguna_id);
        $dt[0]->id_pendapatan = encrypt($dt[0]->id_pendapatan);
        $dt[0]->jumlah = $dt[0]->jumlah ? rupiah($dt[0]->jumlah) : '';
        $dt[0]->pengurangan = $dt[0]->pengurangan ? rupiah($dt[0]->pengurangan) : '';
        echo json_encode($dt);
        die;
    }

    public function getAllRiwayat($param = "")
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga']);

        $pengguna_id = decrypt($param);
        $dt = $this->md_salary->getRiwayatByIdPengguna($pengguna_id);
        $start = $this->input->post('start');
        $data = array();
        foreach ($dt['data'] as $row) {
            $th = array();
            $th[] = ++$start . '.';
            $th[] = isset($row->gaji_pokok) ? rupiah($row->gaji_pokok) : '';
            $th[] = isset($row->tunjangan_jabatan) ? rupiah($row->tunjangan_jabatan) : '';
            $th[] = date_view_format($row->data_created);
            $data[] = $th;
        }
        $dt['data'] = $data;
        echo json_encode($dt);
        die;
    }

    public function kirimnotifikasi($id)
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga']);
        $month = date("Y-m");

        $this->db->where('tutupbuku =', 0);
        $this->db->where('year(data_created) =', date('Y'));
        $this->db->where('month(data_created) =', date('m'));
        $this->db->where('idpengguna', decrypt($id));
        $query = $this->db->get('riwayat_salary_tutupbuku');
        $jumlah = $query->num_rows();
        $tglcetak = date('Y-m-d H:i:s');
        $tglcetakstamp = strtotime($tglcetak);
        $row = $query->result();
        if ($jumlah > 0) {
            $myObj = encrypt($row[0]->idpengguna) . "," . $tglcetakstamp;
            $parJSON = encryptvym($myObj);
            $id_pengguna = encrypt($row[0]->idpengguna);
            $dataWa = [
                'noPenerima'     => $row[0]->nowhatsapp, // 33,
                'namaSurat'     => 'Slip Gaji ' . getMonthName(date('m', strtotime($month))) . ' ' . date('Y', strtotime($month)),
                'penerima'         => $row[0]->nama,
                'perihal'         => '',
                'kode'             => $row[0]->npp
            ];
            // waSlipGaji($dataWa, 'https://office.visiyosindo.id/salary/print_slip_month/' . $month . '/' . $id_pengguna);
        }


        addlog('Salary', 'Tutup Buku dan Kirim Notif dengan IP : ' . $_SERVER['REMOTE_ADDR']);
    }

    public function tutupbuku()
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga']);
        $month = date("Y-m");
        $this->db->where('tutupbuku =', 0);
        $this->db->where('year(data_created) =', date('Y'));
        $this->db->where('month(data_created) =', date('m'));
        $query = $this->db->get('riwayat_salary_tutupbuku');
        $jumlah = $query->num_rows();

        if ($jumlah <= 0) {
            $dt    =  $this->md_salary->addRiwayatSalaryTutupBuku((date('m', strtotime($month))), date('Y', strtotime($month)), sessPenggunaId());
        }


        $month = date("Y-m");

        $page_data['switch'] = $this->id_navbar();
        $page_data['id_pengguna'] = sessPenggunaId();
        $page_data['page_name']       = 'salary/v_salarytutupbuku';
        $page_data['page_title']      = 'Tutup Buku Penggajian';
        $page_data['page_desc']       = 'Data Penggajian';

        $tglcetak = date('Y-m-d H:i:s');
        $tglcetakstamp = strtotime($tglcetak);




        if ($jumlah > 0) {
            foreach ($query->result() as $row) {
                //if($row->idpengguna==715){
                //send notif wa
                $myObj = encrypt($row->idpengguna) . "," . $tglcetakstamp;
                $parJSON = encryptvym($myObj);
                $id_pengguna = encrypt($row->idpengguna);
                $dataWa = [
                    'noPenerima'     => $row->nowhatsapp, // 33,
                    'namaSurat'     => 'Slip Gaji ' . getMonthName(date('m', strtotime($month))) . ' ' . date('Y', strtotime($month)),
                    'penerima'         => $row->nama,
                    'perihal'         => '',
                    'kode'             => $row->npp
                ];
                // waSlipGaji($dataWa, 'https://office.visiyosindo.id/salary/print_slip_month/' . $month . '/' . $id_pengguna);
                //}
            }
            $this->load->view('index', $page_data);
        }
        //$data = $this->md_salary->getRiwayatTutupBuku()->num_rows();


        addlog('Salary', 'Tutup Buku dan Kirim Notif dengan IP : ' . $_SERVER['REMOTE_ADDR']);
    }

    public function print_slip($id)
    {
        grantAccessFor('all');
        //load mpdf dan membuat page size legal
        $mpdf = new Mpdf(['format' => 'Legal']);
        //  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
        $mpdf->AddPage('P');
        // Data bulan, jika tidak ada dipilih mengambil hari pertama di bulan sebelum nya
        $month = date("Y-m");

        //$month = '2024-9';

        $dataid = explode(",", decryptvym($id));
        $idpengguna = decrypt($dataid[0]);

        $dtgaji = $this->md_salary->getSalaryTerakhirTutupBukuByPenggunaID($idpengguna);
        if (empty($dtgaji)) {
            $pengguna_info = $this->md_pengguna->getById($idpengguna);
            if (!empty($pengguna_info)) {
                $dtgaji = (object)[
                    'nama' => $pengguna_info[0]->nama,
                    'jabatan' => $pengguna_info[0]->jabatan ?? '-',
                    'npp' => $pengguna_info[0]->no_pegawai ?? '-',
                    'status' => $pengguna_info[0]->status_karyawan ?? '-'
                ];
            }
        }

        $dtsalary = $this->md_salary->getSalaryHistoryPenggunaID($idpengguna);
        if (empty($dtsalary)) {
            $pengguna_data = $this->md_pengguna->getById($idpengguna);
            if (!empty($pengguna_data) && !empty($pengguna_data[0]->id_latestriwayat_salary)) {
                $latest = $this->md_salary->getById($pengguna_data[0]->id_latestriwayat_salary);
                    $dtsalary = (object)[
                        'gajipokok' => $latest[0]->gaji_pokok ?? 0,
                        'tunjanganjabatan' => $latest[0]->tunjangan_jabatan ?? 0,
                        'tunjangankonsumsi' => $latest[0]->tunjangan_konsumsi ?? 0,
                        'tunjangankinerja' => $latest[0]->tunjangan_kinerja ?? 0,
                        'tunjangankomunikasi' => $latest[0]->tunjangan_komunikasi ?? 0,
                        'tunjangantransport' => $latest[0]->tunjangan_transportasi ?? 0,
                        'tunjanganraya' => $latest[0]->tunjangan_raya ?? 0,
                        'bonus' => $latest[0]->bonus_tahunan ?? ($latest[0]->bonus ?? 0),
                        'pendapatanlain' => $latest[0]->pendapatan_lain ?? 0,
                        'pendapatanlain_tidaktetap' => 0,
                        'tunjanganbbm' => $latest[0]->tunjangan_bbm ?? 0,
                        'bpjskesehatan' => tunjanganBPJSKesehatan($idpengguna),
                        'bpjstk' => tunjanganBPJStk($idpengguna),
                        'pph21' => 0,
                        'potonganlainnya' => $latest[0]->potongan ?? 0
                    ];
            }
        }

        // Data tunjangan
        $data = [
            'dt' => $this->md_pengguna->getById($idpengguna),
            'title_pdf' => 'SLIP GAJI KARYAWAN',
            'periode' => getMonthName(date('m', strtotime($month))) . ' ' . date('Y', strtotime($month)),
            'month' => $month,
            'potonganlain' => potongan_lain($idpengguna),
            'tglcetak' => isset($dataid[1]) ? $dataid[1] : time(),
            'dtgaji' => $dtgaji,
            'dtsalary' => $dtsalary
        ];

        // filename dari pdf ketika didownload
        $is_download = ($this->input->get('download') == '1');
        $nama_karyawan = !empty($dtgaji->nama) ? $dtgaji->nama : (!empty($data['dt'][0]->nama) ? $data['dt'][0]->nama : 'Karyawan');
        $safe_nama = trim(preg_replace('/[^A-Za-z0-9 _.-]/', '', $nama_karyawan));
        $file_pdf = $is_download
            ? 'Slip Gaji - ' . $safe_nama . ' - ' . $data['periode']
            : 'SLIP GAJI KARYAWAN ' . $data['periode'];

        // page htmk yang akan di jadikan ke pdf
        $html = $this->load->view('pages/v_print/print_slip_gaji', $data, true);
        $mpdf->WriteHTML($html);
        $mpdf->Output($file_pdf . '.pdf', $is_download ? 'D' : 'I');
    }


    public function print_slip_month($param = '', $param2 = '')
    {
        grantAccessFor('all');
        $mpdf = new Mpdf(['format' => 'Legal']);
        $mpdf->AddPage('P');

        $month = date('Y-m', strtotime($param)); //Mengambil tahun saat ini
        $idpengguna = decrypt($param2);
        
        $slip_data = $this->md_salary->getSlipByMonth($month, $idpengguna);
        $dtsalary_obj = null;

        if (is_array($slip_data) && !empty($slip_data)) {
            $dtsalary_obj = $slip_data[0];
        } else if (is_object($slip_data)) {
            $dtsalary_obj = $slip_data;
        }

        if (empty($dtsalary_obj)) {
            $dtsalary_obj = $this->md_salary->getSalaryHistoryPenggunaID($idpengguna);
        }

        if (empty($dtsalary_obj)) {
            $pengguna_data = $this->md_pengguna->getById($idpengguna);
            if (!empty($pengguna_data) && !empty($pengguna_data[0]->id_latestriwayat_salary)) {
                $latest = $this->md_salary->getById($pengguna_data[0]->id_latestriwayat_salary);
                if (!empty($latest)) {
                    $dtsalary_obj = (object)[
                        'gajipokok' => $latest[0]->gaji_pokok ?? 0,
                        'tunjanganjabatan' => $latest[0]->tunjangan_jabatan ?? 0,
                        'tunjangankonsumsi' => $latest[0]->tunjangan_konsumsi ?? 0,
                        'tunjangankinerja' => $latest[0]->tunjangan_kinerja ?? 0,
                        'tunjangankomunikasi' => $latest[0]->tunjangan_komunikasi ?? 0,
                        'tunjangantransport' => $latest[0]->tunjangan_transportasi ?? 0,
                        'tunjanganraya' => $latest[0]->tunjangan_raya ?? 0,
                        'bonus' => $latest[0]->bonus_tahunan ?? ($latest[0]->bonus ?? 0),
                        'pendapatanlain' => $latest[0]->pendapatan_lain ?? 0,
                        'pendapatanlain_tidaktetap' => 0,
                        'tunjanganbbm' => $latest[0]->tunjangan_bbm ?? 0,
                        'bpjskesehatan' => tunjanganBPJSKesehatan($idpengguna),
                        'bpjstk' => tunjanganBPJStk($idpengguna),
                        'pph21' => 0,
                        'potonganlainnya' => $latest[0]->potongan ?? 0
                    ];
                }
            }
        }

        $dtgaji = $this->md_salary->getSalaryTerakhirTutupBukuByPenggunaID($idpengguna);
        if (empty($dtgaji)) {
            $pengguna_info = $this->md_pengguna->getById($idpengguna);
            if (!empty($pengguna_info)) {
                $dtgaji = (object)[
                    'nama' => $pengguna_info[0]->nama,
                    'jabatan' => $pengguna_info[0]->jabatan ?? '-',
                    'npp' => $pengguna_info[0]->no_pegawai ?? '-',
                    'status' => $pengguna_info[0]->status_karyawan ?? '-'
                ];
            }
        }

        // Data tunjangan
        $data = [
            'dt' => $this->md_pengguna->getById($idpengguna),
            'title_pdf' => 'SLIP GAJI KARYAWAN',
            'periode' => getMonthName(date('m', strtotime($month))) . ' ' . date('Y', strtotime($month)),
            'month' => $month,
            'potonganlain' => potongan_lain($idpengguna),
            'dtgaji' => $dtgaji,
            'dtsalary' => $dtsalary_obj
        ];

        $is_download = ($this->input->get('download') == '1');
        $nama_karyawan = !empty($dtgaji->nama) ? $dtgaji->nama : (!empty($data['dt'][0]->nama) ? $data['dt'][0]->nama : 'Karyawan');
        $safe_nama = trim(preg_replace('/[^A-Za-z0-9 _.-]/', '', $nama_karyawan));
        $file_pdf = $is_download
            ? 'Slip Gaji - ' . $safe_nama . ' - ' . $data['periode']
            : 'SLIP GAJI KARYAWAN ' . $data['periode'];
        $html = $this->load->view('pages/v_print/print_slip_gaji', $data, true);
        $mpdf->WriteHTML($html);
        $mpdf->Output($file_pdf . '.pdf', $is_download ? 'D' : 'I');
    }


    public function print11($param2 = "")
    {

        //load mpdf dan membuat page size legal
        $mpdf = new Mpdf(['format' => 'Legal']);

        //  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
        $mpdf->AddPage('L');
        // Data bulan, jika tidak ada dipilih mengambil hari pertama di bulan sebelum nya
        $month = date("Y-m");
        // Data tunjangan
        //if(sessPenggunaId() == '23' || sessPenggunaId() == '25' || sessPenggunaId() == '6' || sessPenggunaId() == '14' || sessPenggunaId() == '15'){
        $data = [
            'dt' => $this->md_pengguna->getByWherenotIn(['p.is_active' => 1, 'p.status' => 1, 'p.level !=' => 'Administrator'], [58, 47, 84, 714, 77, 79, 110, 87, 72, 70, 81, 69, 83, 107, 86, 74, 57, 738, 55, 56, 721, 743, 745, 746, 747, 749]),
            //'dtgaji' => $this->md_salary->getSalaryFULLVYMold((date('m', strtotime($month))),date('Y', strtotime($month))),
            'title_pdf' => 'Rekapitulasi Penghasilan',
            'periode' => getMonthName(date('m', strtotime($month))) . ' ' . date('Y', strtotime($month)),
            'month' => $month,
            'bulan' => date('m', strtotime($month)),
            'tahun' => date('Y', strtotime($month))
        ];

        // filename dari pdf ketika didownload
        $file_pdf = 'Rekapitulasi Penghasilan Periode ' . $data['periode'];

        // page htmk yang akan di jadikan ke pdf
        $html = $this->load->view('pages/v_print/print_salary_full', $data, true);
        $mpdf->WriteHTML($html);
        $mpdf->Output($file_pdf . '.pdf', 'I');
    }

    public function print($param2 = "")
    {

        $this->load->library('pdfgenerator');
        $month = !empty($param2) ? $param2 : date("Y-m");
        $date = DateTime::createFromFormat("Y-m", $month); // Mengubah string ke objek DateTime
        $date->modify("-1 month"); // Mengurangi 1 bulan
        $month1 = $date->format("Y-m");
        $data = [
            //'dt' => $this->md_pengguna->getKaryawan(['p.is_active' => 1, 'p.status' => 1, 'p.level !=' => 'Administrator']),
            'dt' => $this->md_pengguna->getByWherenotIn(['p.is_active' => 1, 'p.status' => 1, 'p.level !=' => 'Administrator'], [58, 47, 84, 714, 77, 79, 110, 87, 72, 70, 81, 69, 83, 107, 86, 74, 57, 738, 56, 721, 743, 742, 737, 15, 767, 768]),
            'title_pdf' => 'Rekapitulasi Penghasilan',
            'periode' => getMonthName(date('m', strtotime($month))) . ' ' . date('Y', strtotime($month)),
            'month' => $month,
            'month1' => $month1,
            'bulan2' => date('m', strtotime($month)),
            'tahun2' => date('Y', strtotime($month))
        ];
        // echo_array($data['dt']);die;
        // filename dari pdf ketika didownload
        $file_pdf = 'Rekapitulasi Penghasilan Periode ' . $data['periode'];
        // setting paper
        $paper = 'legal';
        //orientasi paper potrait / landscape
        $orientation = "landscape";
        $html = $this->load->view('pages/v_print/print_salary_full', $data, true);

        // run dompdf
        $this->pdfgenerator->generate($html, $file_pdf, $paper, $orientation);
    }


    public function print_resign($param2 = "")
    {

        $this->load->library('pdfgenerator');
        $month = date("Y-m");
        $date = DateTime::createFromFormat("Y-m", $month); // Mengubah string ke objek DateTime
        $date->modify("-1 month"); // Mengurangi 1 bulan
        $month1 = $date->format("Y-m");
        $data = [
            'dt' => $this->md_pengguna->getById(15),
            //'dt' => $this->md_pengguna->getByWherenotIn(['p.is_active' => 1, 'p.status' => 1, 'p.level !=' => 'Administrator'], [58, 47,84,714,77,79,110,87,72,70,81,69,83,107,86,74,57,738,55,56,721,743]),
            'title_pdf' => 'Rekapitulasi Penghasilan',
            'periode' => getMonthName(date('m', strtotime($month))) . ' ' . date('Y', strtotime($month)),
            'month' => $month,
            'month1' => $month1,
            'bulan2' => date('m', strtotime($month)),
            'tahun2' => date('Y', strtotime($month))
        ];
        // echo_array($data['dt']);die;
        // filename dari pdf ketika didownload
        $file_pdf = 'Rekapitulasi Penghasilan Periode ' . $data['periode'];
        // setting paper
        $paper = 'legal';
        //orientasi paper potrait / landscape
        $orientation = "landscape";
        $html = $this->load->view('pages/v_print/print_salary_full', $data, true);

        // run dompdf
        $this->pdfgenerator->generate($html, $file_pdf, $paper, $orientation);
    }


    public function print_month($month = '')
    {

        //load mpdf dan membuat page size legal
        $mpdf = new Mpdf(['format' => 'Legal']);

        //  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
        $mpdf->AddPage('L');
        // Data bulan, jika tidak ada dipilih mengambil hari pertama di bulan sebelum nya
        //$month = date("Y-m");
        // Data tunjangan
        $data = [
            'dt' => $this->md_pengguna->getByWherenotIn(['p.is_active' => 1, 'p.status' => 1, 'p.level !=' => 'Administrator'], [58, 47, 84, 714, 77, 79, 110, 87, 72, 70, 81, 69, 83, 107, 86, 74, 57, 56]),
            //'dtgaji' => $this->md_salary->getSalaryFULLVYM((date('m', strtotime($month))),date('Y', strtotime($month))),
            'dtgaji' => $this->md_salary->getSalaryHistoryMonth((date('m', strtotime($month))), date('Y', strtotime($month))),
            'title_pdf' => 'Rekapitulasi Penghasilan',
            'periode' => getMonthName(date('m', strtotime($month))) . ' ' . date('Y', strtotime($month)),
            'month' => $month,
            'bulan' => date('m', strtotime($month)),
            'tahun' => date('Y', strtotime($month))
        ];
        // filename dari pdf ketika didownload
        $file_pdf = 'Rekapitulasi Penghasilan Periode ' . $data['periode'];

        // page htmk yang akan di jadikan ke pdf
        $html = $this->load->view('pages/v_print/print_salary_full_history', $data, true);
        $mpdf->WriteHTML($html);
        $mpdf->Output($file_pdf . '.pdf', 'I');
    }

    public function print_thr($param2 = "")
    {

        //load mpdf dan membuat page size legal
        $mpdf = new Mpdf(['format' => 'Legal']);

        //  orientasi ketas 'L' untuk Landscape 'P' untuk Portait
        $mpdf->AddPage('L');
        // Data bulan, jika tidak ada dipilih mengambil hari pertama di bulan sebelum nya
        $month = date("Y-m");
        // Data tunjangan
        $data = [
            'dt' => $this->md_pengguna->getByWherenotIn(['p.is_active' => 1, 'p.status' => 1, 'p.level !=' => 'Administrator'], [58, 47, 84, 714, 77, 79, 110, 87, 72, 70, 81, 69, 83, 107, 86, 74, 57]),
            'dtgaji' => $this->md_salary->getSalaryFULLVYM((date('m', strtotime($month))), date('Y', strtotime($month))),
            'title_pdf' => 'REKAPITULASI THR KARYAWAN ',
            'periode' => getMonthName(date('m', strtotime($month))) . ' ' . date('Y', strtotime($month)),
            'month' => $month
        ];
        // filename dari pdf ketika didownload
        $file_pdf = 'REKAPITULASI THR KARYAWAN  Periode ' . $data['periode'];

        // page htmk yang akan di jadikan ke pdf
        $html = $this->load->view('pages/v_print/print_salary_thr', $data, true);
        $mpdf->WriteHTML($html);
        $mpdf->Output($file_pdf . '.pdf', 'I');
    }

    private function _build_salary_full_rows($dt, $month)
    {
        $rows = [];
        $x = 1;
        $sums = [3 => 0, 4 => 0, 5 => 0, 6 => 0, 7 => 0, 8 => 0, 9 => 0, 10 => 0];
        $tanggal_hari_ini = new DateTime(date('Y-m-d'));

        // Batch-fetch riwayat_salary, pendapatan_lain, and pph21 (3 queries total instead of N*12)
        $salary_ids = [];
        $pendapatan_ids = [];
        $pph21_ids = [];
        foreach ($dt as $row) {
            if (!empty($row->id_latestriwayat_salary)) $salary_ids[] = (int)$row->id_latestriwayat_salary;
            if (!empty($row->id_pendapatan_lain)) $pendapatan_ids[] = (int)$row->id_pendapatan_lain;
            if (!empty($row->id_pph21)) $pph21_ids[] = (int)$row->id_pph21;
        }

        $salary_map = [];
        if (!empty($salary_ids)) {
            $res = $this->db->where_in('id_riwayat_salary', array_unique($salary_ids))->get('riwayat_salary')->result();
            foreach ($res as $s) $salary_map[$s->id_riwayat_salary] = $s;
        }

        $pendapatan_map = [];
        if (!empty($pendapatan_ids)) {
            $res = $this->db->where_in('id_pendapatan_lain', array_unique($pendapatan_ids))->get('pendapatan_lain')->result();
            foreach ($res as $p) $pendapatan_map[$p->id_pendapatan_lain] = $p;
        }

        $pph21_map = [];
        if (!empty($pph21_ids)) {
            $res = $this->db->where_in('id_pph21', array_unique($pph21_ids))->get('pph21')->result();
            foreach ($res as $p) $pph21_map[$p->id_pph21] = $p;
        }

        $target_bulan = date('Y-m', strtotime($month));

        foreach ($dt as $row) {
            $lama = '-';
            if (!empty($row->tgl_masuk) && $row->tgl_masuk != '0000-00-00') {
                $tanggal_masuk = new DateTime($row->tgl_masuk);
                $selisih = $tanggal_masuk->diff($tanggal_hari_ini);
                $lama = ($selisih->y == 0)
                    ? ($selisih->m . ' Bulan ' . $selisih->d . ' Hari')
                    : ($selisih->y . ' Tahun ' . $selisih->m . ' Bulan ' . $selisih->d . ' Hari');
            }

            $sal = (!empty($row->id_latestriwayat_salary) && isset($salary_map[$row->id_latestriwayat_salary]))
                ? $salary_map[$row->id_latestriwayat_salary] : null;
            $pend = (!empty($row->id_pendapatan_lain) && isset($pendapatan_map[$row->id_pendapatan_lain]))
                ? $pendapatan_map[$row->id_pendapatan_lain] : null;
            $pph_row = (!empty($row->id_pph21) && isset($pph21_map[$row->id_pph21]))
                ? $pph21_map[$row->id_pph21] : null;

            $gapok = $sal && isset($sal->gaji_pokok) ? (float)$sal->gaji_pokok : 0;
            $dasar_bpjs_kerja = $sal && isset($sal->dasar_bpjs_kerja) ? (float)$sal->dasar_bpjs_kerja : 0;
            $dasar_bpjs_sehat = $sal && isset($sal->dasar_bpjs_sehat) ? (float)$sal->dasar_bpjs_sehat : 0;
            $no_rek = $row->no_rek ? $row->no_rek : '-';
            $idPengguna = (string)$row->pengguna_id;

            if (in_array($idPengguna, ['23', '33', '25', '6', '14', '15', '29', '64', '7', '75', '106', '99', '92'], true)) {
                $potonganBPJStk = $dasar_bpjs_kerja * 3 / 100;
            } else {
                $potonganBPJStk = $dasar_bpjs_kerja * 2 / 100;
            }

            if ($idPengguna === '75') {
                $potonganBPJSkes = $dasar_bpjs_sehat * 2 / 100;
            } else {
                $potonganBPJSkes = $dasar_bpjs_sehat * 1 / 100;
            }

            $pendapatan_lain = $pend && isset($pend->jumlah) ? (float)$pend->jumlah : 0;
            $potongan_lain = $pend && isset($pend->pengurangan) ? (float)$pend->pengurangan : 0;

            $safePPH = 0;
            if ($pph_row) {
                $pph_valid = true;
                if (property_exists($pph_row, 'bulan') && !empty($pph_row->bulan) && $pph_row->bulan != '0000-00-00') {
                    if (date('Y-m', strtotime($pph_row->bulan)) !== $target_bulan) {
                        $pph_valid = false;
                    }
                }
                if ($pph_valid && isset($pph_row->jumlah)) {
                    $safePPH = (float)$pph_row->jumlah;
                }
            }

            $sebelumPajak = $gapok + $pendapatan_lain - $potonganBPJSkes - $potonganBPJStk - $potongan_lain;
            $setelahPajak = floor($sebelumPajak - $safePPH);

            $rows[] = [
                $x++,
                $row->nama,
                $lama,
                $gapok,
                $pendapatan_lain,
                $potonganBPJSkes,
                $potonganBPJStk,
                $potongan_lain,
                $sebelumPajak,
                $safePPH,
                $setelahPajak,
                $no_rek
            ];

            $sums[3] += $gapok;
            $sums[4] += $pendapatan_lain;
            $sums[5] += $potonganBPJSkes;
            $sums[6] += $potonganBPJStk;
            $sums[7] += $potongan_lain;
            $sums[8] += $sebelumPajak;
            $sums[9] += $safePPH;
            $sums[10] += $setelahPajak;
        }

        return ['rows' => $rows, 'sums' => $sums];
    }

    public function export_excel($param2 = "")
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga', 64, 85, 764]);
        $month = !empty($param2) ? $param2 : date("Y-m");

        $dt = $this->md_pengguna->getByWherenotIn(
            ['p.is_active' => 1, 'p.status' => 1, 'p.level !=' => 'Administrator'],
            [58, 47, 84, 714, 77, 79, 110, 87, 72, 70, 81, 69, 83, 107, 86, 74, 57, 738, 56, 721, 743, 742, 737, 15, 767, 768]
        );
        $periode = getMonthName(date('m', strtotime($month))) . ' ' . date('Y', strtotime($month));
        $built = $this->_build_salary_full_rows($dt, $month);

        salary_download_excel([
            'title' => 'Rekapitulasi Penghasilan',
            'subtitle' => 'Periode : ' . $periode,
            'sheet_title' => 'Salary Tetap',
            'filename' => 'Rekapitulasi Penghasilan Periode ' . $periode . '.xlsx',
            'headers' => [
                'No', 'Nama Karyawan', 'Lama Kerja', 'Gaji Pokok', 'Pendapatan Lainnya',
                'Potongan BPJS Kesehatan', 'Potongan BPJS TK', 'Potongan Lainnya',
                'Penghasilan Sebelum Pajak', 'Pajak PPH21', 'Penghasilan Setelah Pajak', 'Nomor Rekening'
            ],
            'rows' => $built['rows'],
            'currency_cols' => [3, 4, 5, 6, 7, 8, 9, 10],
            'center_cols' => [0, 11],
            'text_cols' => [11],
            'total_row' => [
                'label' => 'Total Keseluruhan :',
                'label_merge_to' => 2,
                'values' => $built['sums']
            ]
        ]);
    }

    public function export_excel_resign($param2 = "")
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga', 64, 85, 764]);
        $month = !empty($param2) ? $param2 : date("Y-m");

        $dt = $this->md_pengguna->getById(15);
        $periode = getMonthName(date('m', strtotime($month))) . ' ' . date('Y', strtotime($month));
        $built = $this->_build_salary_full_rows($dt, $month);

        salary_download_excel([
            'title' => 'Rekapitulasi Penghasilan Resign',
            'subtitle' => 'Periode : ' . $periode,
            'sheet_title' => 'Salary Resign',
            'filename' => 'Rekapitulasi Penghasilan Resign Periode ' . $periode . '.xlsx',
            'headers' => [
                'No', 'Nama Karyawan', 'Lama Kerja', 'Gaji Pokok', 'Pendapatan Lainnya',
                'Potongan BPJS Kesehatan', 'Potongan BPJS TK', 'Potongan Lainnya',
                'Penghasilan Sebelum Pajak', 'Pajak PPH21', 'Penghasilan Setelah Pajak', 'Nomor Rekening'
            ],
            'rows' => $built['rows'],
            'currency_cols' => [3, 4, 5, 6, 7, 8, 9, 10],
            'center_cols' => [0, 11],
            'text_cols' => [11],
            'total_row' => [
                'label' => 'Total Keseluruhan :',
                'label_merge_to' => 2,
                'values' => $built['sums']
            ]
        ]);
    }

    public function export_excel_tunjangan()
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga', 64, 85, 764]);
        $pengguna = $this->md_pengguna->getByWherenotIn(
            ['p.is_active' => 1, 'p.status' => 1, 'p.level !=' => 'Administrator'],
            [58, 47, 84, 714, 77, 79, 110, 87, 72, 70, 81, 69, 83, 107, 86, 74, 57, 738, 56, 721, 743, 742, 737, 15, 767, 768]
        );

        $salary_ids = [];
        foreach ($pengguna as $row) {
            if (!empty($row->id_latestriwayat_salary)) $salary_ids[] = (int)$row->id_latestriwayat_salary;
        }
        $salary_map = [];
        if (!empty($salary_ids)) {
            $res = $this->db->where_in('id_riwayat_salary', array_unique($salary_ids))->get('riwayat_salary')->result();
            foreach ($res as $s) $salary_map[$s->id_riwayat_salary] = $s;
        }

        $rows = [];
        $x = 1;
        $total = 0;
        foreach ($pengguna as $row) {
            $sal = (!empty($row->id_latestriwayat_salary) && isset($salary_map[$row->id_latestriwayat_salary]))
                ? $salary_map[$row->id_latestriwayat_salary] : null;
            $tunjangan = ($row->terima_tunjangan_jabatan == 1 && $sal && isset($sal->tunjangan_jabatan))
                ? (float)$sal->tunjangan_jabatan : 0;
            $total += $tunjangan;
            $rows[] = [
                $x++,
                $row->nama,
                $tunjangan,
                $row->no_rek ? $row->no_rek : '-'
            ];
        }

        salary_download_excel([
            'title' => 'Rekapitulasi Tunjangan Jabatan',
            'subtitle' => 'Tanggal : ' . indo_dates(date('Y-m-d')),
            'sheet_title' => 'Tunjangan Jabatan',
            'filename' => 'Rekapitulasi Tunjangan Jabatan.xlsx',
            'headers' => ['No', 'Nama Karyawan', 'Tunjangan Jabatan', 'Nomor Rekening'],
            'rows' => $rows,
            'currency_cols' => [2],
            'center_cols' => [0, 3],
            'text_cols' => [3],
            'total_row' => [
                'label' => 'Total Keseluruhan :',
                'label_merge_to' => 1,
                'values' => [2 => $total]
            ]
        ]);
    }

    public function export_excel_month($month = '')
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga', 64, 85, 764]);
        $month = !empty($month) ? $month : date("Y-m");
        $bulan = (int)date('m', strtotime($month));
        $tahun = (int)date('Y', strtotime($month));
        $dtgaji = $this->db->query(
            "SELECT * FROM salary_history
             WHERE tahun = ? AND bulan = ?
             AND id IN (SELECT MAX(id) FROM salary_history WHERE tahun = ? AND bulan = ? GROUP BY idpengguna)
             ORDER BY nama ASC",
            [$tahun, $bulan, $tahun, $bulan]
        )->result_array();
        $periode = getMonthName(date('m', strtotime($month))) . ' ' . date('Y', strtotime($month));

        $rows = [];
        $x = 1;
        $sums = [3 => 0, 4 => 0, 5 => 0, 6 => 0, 7 => 0, 8 => 0, 9 => 0, 10 => 0];
        foreach ($dtgaji as $row) {
            $gapok           = (float)($row['gajipokok'] ?? 0);
            $pendapatan_lain = (float)($row['pendapatanlain'] ?? $row['pendapatan_lain'] ?? 0);
            $bpjskes         = (float)($row['bpjskesehatan'] ?? 0);
            $bpjstk          = (float)($row['bpjstk'] ?? 0);
            $potongan_lain   = (float)($row['potonganlainnya'] ?? 0);
            $sebelum_pajak   = (float)($row['sebelum_pajak'] ?? 0);
            $pph21           = (float)($row['pph21'] ?? 0);
            $setelah_pajak   = (float)($row['setelah_pajak'] ?? 0);

            $rows[] = [
                $x++,
                $row['nama'] ?? '',
                $row['lama'] ?? '',
                $gapok,
                $pendapatan_lain,
                $bpjskes,
                $bpjstk,
                $potongan_lain,
                $sebelum_pajak,
                $pph21,
                $setelah_pajak,
                !empty($row['no_rek']) ? $row['no_rek'] : '-'
            ];

            $sums[3] += $gapok;
            $sums[4] += $pendapatan_lain;
            $sums[5] += $bpjskes;
            $sums[6] += $bpjstk;
            $sums[7] += $potongan_lain;
            $sums[8] += $sebelum_pajak;
            $sums[9] += $pph21;
            $sums[10] += $setelah_pajak;
        }

        salary_download_excel([
            'title' => 'Rekapitulasi History Penghasilan',
            'subtitle' => 'Periode : ' . $periode,
            'sheet_title' => 'History Salary',
            'filename' => 'Rekapitulasi History Penghasilan Periode ' . $periode . '.xlsx',
            'headers' => [
                'No', 'Nama Karyawan', 'Lama Kerja', 'Gaji Pokok', 'Pendapatan Lainnya',
                'Potongan BPJS Kesehatan', 'Potongan BPJS TK', 'Potongan Lainnya',
                'Penghasilan Sebelum Pajak', 'Pajak PPH21', 'Penghasilan Setelah Pajak', 'Nomor Rekening'
            ],
            'rows' => $rows,
            'currency_cols' => [3, 4, 5, 6, 7, 8, 9, 10],
            'center_cols' => [0, 11],
            'text_cols' => [11],
            'total_row' => [
                'label' => 'Total Keseluruhan :',
                'label_merge_to' => 2,
                'values' => $sums
            ]
        ]);
    }


    public function pagination()
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga', 64]);
    
        $month_filter = $this->input->post('filter_month'); // Contoh: "2024-12"
        $dt = $this->md_pengguna->getAllPenggunaAktif();
        
        $start = $this->input->post('start');
        $data = array();
        $tglcetakstamp = strtotime(date('Y-m-d H:i:s'));
    
        foreach ($dt['data'] as $row) {
            $id_enc = encrypt($row->pengguna_id);
            
            $salary_data = null;
            // LOGIKA FILTER: Jika ada filter bulan, ambil dari history. Jika tidak ada / data kosong, ambil data riwayat_salary terbaru.
            if (!empty($month_filter)) {
                $salary_data = $this->md_salary->getSlipByMonth($month_filter, $row->pengguna_id);
            }
            
            if (empty($salary_data)) {
                $pengguna = $this->md_pengguna->getById($row->pengguna_id);
                if (!empty($pengguna) && !empty($pengguna[0]->id_latestriwayat_salary)) {
                    $salary_res = $this->md_salary->getById($pengguna[0]->id_latestriwayat_salary);
                    $salary_data = !empty($salary_res) ? $salary_res[0] : null;
                }
                if (empty($salary_data)) {
                    $salary_latest = $this->md_salary->get_latest_salary($row->pengguna_id);
                    $salary_data = !empty($salary_latest) ? (object)$salary_latest : null;
                }
            }
    
            // Siapkan Tombol Slip Gaji dengan parameter bulan
            $url_slip = !empty($month_filter) 
                        ? "salary/print_slip_month/" . $month_filter . "/" . $id_enc 
                        : "salary/print_slip/" . encryptvym($id_enc . "," . $tglcetakstamp);
    
            $btnKirimSlip = '';
            if (in_array((int) sessPenggunaId(), array(58, 771, 69, 744), true)) {
                $btnKirimSlip = '<button type="button" title="Kirim Slip Gaji (PDF) ke Karyawan" class="btn btn-sm btn-success text-white shadow-sm btn-send-slip-pdf" data-id="' . $id_enc . '" data-url="' . $url_slip . '" data-nama="' . htmlspecialchars($row->nama, ENT_QUOTES, 'UTF-8') . '" style="padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;"><i class="fab fa-whatsapp"></i> Kirim PDF</button>';
            }

            $li_btn = '
                <div class="d-inline-flex align-items-center" style="gap: 5px; white-space: nowrap;">
                    <button type="button" title="Edit Salary" class="btn btn-sm btn-warning text-white shadow-sm btn-edit" data-id="' . $id_enc . '" style="padding: 4px 8px; border-radius: 6px; font-size: 11px;"><i class="bx bx-pencil"></i></button>
                    <button type="button" title="Edit Komisi" class="btn btn-sm btn-primary shadow-sm btn-komisi" data-id="' . $id_enc . '" style="padding: 4px 8px; border-radius: 6px; font-size: 11px;"><i class="bx bx-dollar-circle"></i></button>
                    <button type="button" title="Tambah Pendapatan Lain" class="btn btn-sm btn-info text-white shadow-sm btn-pen_lain" data-id="' . $id_enc . '" style="padding: 4px 8px; border-radius: 6px; font-size: 11px;"><i class="bx bx-message-alt-add"></i></button> 
                    <a target="_blank" class="btn btn-sm btn-danger text-white shadow-sm" href="' . base_url($url_slip) . '" title="Print Slip Gaji" style="padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                        <i class="fas fa-file-invoice-dollar"></i> Slip ' . ($month_filter ?: "Terbaru") . '
                    </a>
                    ' . $btnKirimSlip . '
                </div>';

            $safe_nama_attr = htmlspecialchars($row->nama, ENT_QUOTES, 'UTF-8');
            $th = array();
            $th[] = '<label class="mb-0 d-inline-flex align-items-center" style="cursor:pointer;gap:6px;">'
                  . '<input type="checkbox" class="slip-check" value="' . $id_enc . '" data-nama="' . $safe_nama_attr . '" data-url="' . base_url($url_slip) . '">'
                  . '<span>' . (++$start) . '.</span></label>';
            $th[] = '<a href="salary/show/detail_salary/' . $id_enc . '">' . $row->nama . '</a>';
            
            // Tampilkan Gaji Pokok & Tunjangan Jabatan dari data yang sudah difilter
            $gajipokok_val = null;
            $tunjanganjabatan_val = null;
            if (!empty($salary_data)) {
                if (isset($salary_data->gajipokok)) {
                    $gajipokok_val = $salary_data->gajipokok;
                } else if (isset($salary_data->gaji_pokok)) {
                    $gajipokok_val = $salary_data->gaji_pokok;
                }

                if (isset($salary_data->tunjanganjabatan)) {
                    $tunjanganjabatan_val = $salary_data->tunjanganjabatan;
                } else if (isset($salary_data->tunjangan_jabatan)) {
                    $tunjanganjabatan_val = $salary_data->tunjangan_jabatan;
                }
            }
            
            $th[] = ($gajipokok_val !== null && $gajipokok_val !== '') ? rupiah($gajipokok_val) : '-';
            $th[] = rupiah(tunjanganBPJSKesehatan($row->pengguna_id));
            $th[] = rupiah(tunjanganBPJStk($row->pengguna_id));
            $th[] = rupiah(komisi($row->pengguna_id));
            $th[] = rupiah(pendapatan_lain($row->pengguna_id));
            $pph21 = pph21_manual($row->pengguna_id, $month_filter);
            $th[] = $pph21 ? rupiah($pph21) : '-';
            $th[] = $li_btn;
            $data[] = $th;
        }
    
        $dt['data'] = $data;
        echo json_encode($dt);
        die;
    }

    public function slip_list()
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga']);

        $month_filter = $this->input->get('filter_month');
        $rows = $this->md_pengguna->getAllPenggunaAktifList();
        $tglcetakstamp = strtotime(date('Y-m-d H:i:s'));
        $items = [];

        foreach ($rows as $row) {
            $id_enc = encrypt($row->pengguna_id);
            $url_slip = !empty($month_filter)
                ? "salary/print_slip_month/" . $month_filter . "/" . $id_enc
                : "salary/print_slip/" . encryptvym($id_enc . "," . $tglcetakstamp);

            $items[] = [
                'id'   => $id_enc,
                'nama' => $row->nama,
                'url'  => base_url($url_slip),
            ];
        }

        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'data' => $items]);
        die;
    }

    public function pagination_freelance()
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga']);

        $dt = $this->md_pengguna->getAllPenggunaAktif();
        $start = $this->input->post('start');
        $data = array();
        $bulan = date("Y-m");
        $tglcetak = date('Y-m-d H:i:s');
        $tglcetakstamp = strtotime($tglcetak);

        foreach ($dt['data'] as $row) {
            $id = encrypt($row->pengguna_id);
            $pengguna = $this->md_pengguna->getById($row->pengguna_id);
            $salary = $this->md_salary->getById($pengguna[0]->id_latestriwayat_salary);
            $nama_pengguna = '<a href="salary/show/detail_salary/' . $id . '")>' . $row->nama . '</a>';
            $bpjskes = tunjanganBPJSKesehatan($row->pengguna_id);
            $bpjstk = tunjanganBPJStk($row->pengguna_id);
            $komisi = komisi($row->pengguna_id);
            $pendapatan_lain = pendapatan_lain($row->pengguna_id);
            $myObj = $id . "," . $tglcetakstamp;
            $parJSON = encryptvym($myObj);
            $li_btn = '
                <div class="d-inline-flex align-items-center" style="gap: 5px; white-space: nowrap;">
                    <button type="button" title="Edit Salary" class="btn btn-sm btn-warning text-white shadow-sm btn-edit" data-id="' . $id . '" style="padding: 4px 8px; border-radius: 6px; font-size: 11px;"><i class="bx bx-pencil"></i></button>
                    <button type="button" title="Tambah Pendapatan Lain" class="btn btn-sm btn-info text-white shadow-sm btn-pen_lain" data-id="' . $id . '" style="padding: 4px 8px; border-radius: 6px; font-size: 11px;"><i class="bx bx-message-alt-add"></i></button>
                    <a target="_blank" class="btn btn-sm btn-danger text-white shadow-sm" href="' . base_url('salary/print_slip/' . $parJSON) . '" title="Print Slip Gaji" style="padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;"><i class="fas fa-file-invoice-dollar"></i> Slip Gaji</a>
                </div>';
            $th = array();
            $th[] = ++$start . '.';
            $th[] = $nama_pengguna;
            $th[] = isset($salary[0]->gaji_pokok) ? rupiah($salary[0]->gaji_pokok) : '';
            $th[] = $bpjskes ? rupiah($bpjskes) : '-';
            $th[] = $bpjstk ? rupiah($bpjstk) : '-';
            $th[] = $komisi ? rupiah($komisi) : '-';
            $th[] = $pendapatan_lain ? rupiah($pendapatan_lain) : '-';
            $th[] = $li_btn;
            $data[] = $th;
        }
        $dt['data'] = $data;
        echo json_encode($dt);
        die;
    }


    public function pagination_history()
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga']);

        $dt = $this->md_pengguna->getAllPenggunaReal();
        $start = $this->input->post('start');
        $data = array();
        $bulan = date("Y-m");
        $tglcetak = date('Y-m-d H:i:s');
        $tglcetakstamp = strtotime($tglcetak);

        foreach ($dt['data'] as $row) {
            $id = encrypt($row->pengguna_id);
            $pengguna = $this->md_pengguna->getById($row->pengguna_id);
            $salary = $this->md_salary->getById($pengguna[0]->id_latestriwayat_salary);
            $nama_pengguna = '<a href="salary/show/detail_salary/' . $id . '")>' . $row->nama . '</a>';
            $bpjskes = tunjanganBPJSKesehatan($row->pengguna_id);
            $bpjstk = tunjanganBPJStk($row->pengguna_id);
            $komisi = komisi($row->pengguna_id);
            $pendapatan_lain = pendapatan_lain($row->pengguna_id);
            $myObj = $id . "," . $tglcetakstamp;
            $parJSON = encryptvym($myObj);
            $btnKirimSlip = '';
            if (in_array((int) sessPenggunaId(), array(58, 771, 69, 744), true)) {
                $btnKirimSlip = '<button type="button" title="Kirim Slip Gaji (PDF) ke Karyawan" class="btn btn-sm btn-success text-white shadow-sm btn-send-slip-pdf" data-id="' . $id . '" data-par="' . $parJSON . '" data-nama="' . htmlspecialchars($row->nama) . '" style="padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;"><i class="fab fa-whatsapp"></i> Kirim PDF</button>';
            }
            $li_btn = '
                <div class="d-inline-flex align-items-center" style="gap: 5px; white-space: nowrap;">
                    <button type="button" title="Tambah Pendapatan Lain" class="btn btn-sm btn-info text-white shadow-sm btn-pen_lain" data-id="' . $id . '" style="padding: 4px 8px; border-radius: 6px; font-size: 11px;"><i class="bx bx-message-alt-add"></i></button>
                    <a target="_blank" class="btn btn-sm btn-danger text-white shadow-sm" href="' . base_url('salary/print_slip/' . $parJSON) . '" title="Print Slip Gaji" style="padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;"><i class="fas fa-file-invoice-dollar"></i> Slip Gaji</a>
                    ' . $btnKirimSlip . '
                </div>';
            $th = array();
            $th[] = ++$start . '.';
            $th[] = $nama_pengguna;
            $th[] = isset($salary[0]->gaji_pokok) ? rupiah($salary[0]->gaji_pokok) : '';
            $th[] = $bpjskes ? rupiah($bpjskes) : '-';
            $th[] = $bpjstk ? rupiah($bpjstk) : '-';
            $th[] = $komisi ? rupiah($komisi) : '-';
            $th[] = $pendapatan_lain ? rupiah($pendapatan_lain) : '-';
            $th[] = $li_btn;
            $data[] = $th;
        }
        $dt['data'] = $data;
        echo json_encode($dt);
        die;
    }

    public function kirim_slip_pdf()
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga']);
        header('Content-Type: application/json');

        if (!in_array((int) sessPenggunaId(), array(58, 771, 69, 744), true)) {
            echo json_encode(array('status' => 'error', 'message' => 'Anda tidak memiliki akses untuk mengirim slip gaji.'));
            die;
        }

        $penggunaId = (int) decrypt($this->input->post('id', TRUE));
        $parJSON    = trim((string) $this->input->post('par', TRUE));
        $urlRel     = trim((string) $this->input->post('url', TRUE));
        if ($penggunaId <= 0 || (empty($parJSON) && empty($urlRel))) {
            echo json_encode(array('status' => 'error', 'message' => 'Parameter karyawan tidak valid.'));
            die;
        }

        $userRows = $this->md_pengguna->getById($penggunaId);
        if (empty($userRows[0])) {
            echo json_encode(array('status' => 'error', 'message' => 'Data karyawan tidak ditemukan.'));
            die;
        }
        $user = $userRows[0];
        $relPath = !empty($urlRel) ? ltrim($urlRel, '/') : ('salary/print_slip/' . $parJSON);
        $slipUrl = 'https://office.visiyosindo.id/' . $relPath;

        $this->load->model('md_notifikasi');
        $this->md_notifikasi->pushInboxNotif(
            $penggunaId,
            'Slip Gaji (PDF) Anda telah tersedia',
            $relPath,
            sessPenggunaId(),
            $penggunaId,
            17
        );

        if (!empty($user->no_hp)) {
            $dataWa = array(
                'devId'    => hostWa('2'),
                'penerima' => $user->no_hp,
                'pesan'    => '*Slip Gaji Karyawan*'
                    . '%0A%0ADear ' . $user->nama . ','
                    . '%0ABerikut tautan Slip Gaji (PDF) Anda:'
                    . '%0A' . $slipUrl
                    . '%0A%0ATerima kasih.'
            );
            sendWa($dataWa);
        }

        echo json_encode(array('status' => 'success', 'message' => 'Slip Gaji (PDF) berhasil dikirim ke ' . $user->nama . '.'));
        die;
    }

    public function pagination_thr()  //untuk tampilan datatable di menu THR
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga']);

        $dt = $this->md_pengguna->getAllPenggunaAktif();
        $start = $this->input->post('start');
        $data = array();
        $bulan = date("Y-m");
        $tglcetak = date('Y-m-d H:i:s');
        $tglcetakstamp = strtotime($tglcetak);

        foreach ($dt['data'] as $row) {
            $id = encrypt($row->pengguna_id);
            $pengguna = $this->md_pengguna->getById($row->pengguna_id);
            $salary = $this->md_salary->getById($pengguna[0]->id_latestriwayat_salary);
            $nama_pengguna = '<a href="salary/show/detail_salary/' . $id . '")>' . $row->nama . '</a>';
            $bpjskes = tunjanganBPJSKesehatan($row->pengguna_id);
            $bpjstk = tunjanganBPJStk($row->pengguna_id);
            $komisi = komisi($row->pengguna_id);
            $pendapatan_lain = pendapatan_lain($row->pengguna_id);
            $myObj = $id . "," . $tglcetakstamp;
            $parJSON = encryptvym($myObj);

            $th = array();
            $th[] = ++$start . '.';
            $th[] = $nama_pengguna;
            $th[] = isset($salary[0]->gaji_pokok) ? rupiah($salary[0]->gaji_pokok) : '';
            $th[] = isset($salary[0]->tunjangan_jabatan) ? rupiah($salary[0]->tunjangan_jabatan) : '';
            $th[] = isset($salary[0]->gaji_pokok) ? rupiah($salary[0]->gaji_pokok) : '';
            $data[] = $th;
        }
        $dt['data'] = $data;
        echo json_encode($dt);
        die;
    }

    public function paginationtutupbuku()
    {
        grantAccessFor(['Administrator', 'Hrd', 'Ga']);
        $dt = $this->md_salary->getRiwayatTutupBuku();
        $start = $this->input->post('start');
        $data = array();
        $bulan = date("Y-m");
        $tglcetak = date('Y-m-d H:i:s');
        $tglcetakstamp = strtotime($tglcetak);
        foreach ($dt['data'] as $row) {
            $li_btn = '
                <div class="btn-group" role="group" aria-label="First group">
                     <button type="button" id="btn-kirim" class="btn btn-sm btn-success btn-edit"  data-id="' . encrypt($row->idpengguna) . '" data-object="salary/kirimnotifikasi/' . encrypt($row->idpengguna) . '"><i class="bx bx-message-alt-add">Kirim WA</i></button>
                </div>';
            $th = array();
            $th[] = ++$start . '.';
            $th[] = $row->nama;
            $th[] = $row->jabatan;
            $th[] = $row->status;
            $th[] = ($row->gajipokok > 0) ? rupiah($row->gajipokok) : '';
            $th[] = ($row->pphpasal21 > 0) ? rupiah($row->pphpasal21) : '';
            $th[] = $row->nowhatsapp;
            $th[] = $row->norek;
            $th[] =  $li_btn;
            $data[] = $th;
        }
        $dt['data'] = $data;
        echo json_encode($dt);
        die;
    }

    public function test()
    {

        $pengguna = $this->md_pengguna->getById(56);
        $salary = $this->md_salary->getById($pengguna[0]->id_latestriwayat_salary);
        $pl = $this->md_pendapatan_lain->getById($pengguna[0]->id_pendapatan_lain);
        echo 'nama Meilina Safitri';
        echo '<br>';
        echo 'Gaji Pokok =' . $salary[0]->gaji_pokok;
        echo '<br>';
        echo 'Tunjangan Jabatan =' . $salary[0]->tunjangan_jabatan;
        echo '<br>';
        echo 'Tunjangan Kinerja =' . tunjangan(56, '2022-05')['total_kinerja'];
        echo '<br>';
        echo 'Tunjangan Konsumsi =' . tunjangan(56, '2022-05')['total_konsumsi'];
        echo '<br>';
        echo 'Tunjangan BPJS Kes =' . tunjanganBPJSKesehatan(56);
        echo '<br>';
        echo 'Tunjangan BPJS Kes =' . potonganBPJSkes(56)['bpjskes'];
        echo '<br>';
        echo 'Tunjangan BPJS TK =' . tunjanganBPJStk(56);
        echo '<br>';

        echo 'Pendapatan Lainnya =' . pendapatan_lain(56);
        echo '<br>';
        echo 'Bruto =' . penghasilan_bruto(56);
        echo '<br>';
        echo 'Netto =' . penghasilan_netto(56);
        echo '<br>';
        echo 'Dasar =' . dasar_perhitungan_pajak_pribadi(56);
        echo '<br>';
        echo 'penghasilan Kena Pajak =' . penghasilan_kena_pajak(56);
        echo '<br>';
        echo 'pph21 =' . dasar_tarif(56);
        echo '<br>';
        echo 'MK =' . masaKerjaBulan($pengguna[0]->tgl_masuk);
        echo '<br>';





        //    print_r(masaKerjaBulan('2021-03-08'));

        // echo 'nama Meilina Safitri';
        // echo '<br>';
        // echo 'Gaji Pokok ='.  $salary[0]->gaji_pokok;
        // echo '<br>';
        // echo 'Tunjangan BPJS Kes ='. tunjanganBPJSKesehatan(49);
        // echo '<br>';

        // echo 'Tunjangan BPJS Tk ='. tunjanganBPJStk(49);

        //    echo_array(tunjanganBPJStk(54));
        //    echo_array(tunjanganBPJSKesehatan(54));
        //    echo_array(dasar_tarif(54));
        //    echo_array(tunjangan(49,'2022-04'));
        //    echo_array(penghasilan_netto(54));
        //    echo_array(dasar_tarif(54));
    }
    
      public function download_template_pph21()
  {
      grantAccessFor(['Administrator', 'Hrd', 'Ga', 64]);

      $master_file = FCPATH . 'uploads/template/Template_Import_PPh21.xlsx';
      if (file_exists($master_file)) {
          $this->load->helper('download');
          force_download('Template_Import_PPh21.xlsx', file_get_contents($master_file));
          return;
      }

      $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
      $sheet = $spreadsheet->getActiveSheet();
      $sheet->setTitle('Template PPh 21');

      // Header
      $sheet->setCellValue('A1', 'ID Pengguna');
      $sheet->setCellValue('B1', 'Jumlah PPh 21');
      $sheet->setCellValue('C1', 'Nama Karyawan (Referensi)');

      $sheet->getStyle('A1:C1')->getFont()->setBold(true);
      $sheet->getStyle('A1:C1')->getFill()
          ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
          ->getStartColor()->setARGB('FFD9E1F2');

      // Ambil data seluruh pengguna aktif
      $where = ['p.status' => 1, 'p.is_active' => 1, 'p.pengguna_id !=' => 1];
      $pengguna_list = $this->db->select('p.pengguna_id, p.nama, p.id_pph21')
          ->from('pengguna p')
          ->where($where)
          ->order_by('p.nama', 'ASC')
          ->get()
          ->result();

      $rowNum = 2;
      foreach ($pengguna_list as $user) {
          $pph_val = pph21_manual($user->pengguna_id);
          $sheet->setCellValue('A' . $rowNum, $user->pengguna_id);
          $sheet->setCellValue('B' . $rowNum, $pph_val ? (float)$pph_val : 0);
          $sheet->setCellValue('C' . $rowNum, $user->nama);
          $rowNum++;
      }

      foreach (range('A', 'C') as $col) {
          $sheet->getColumnDimension($col)->setAutoSize(true);
      }

      $filename = 'Template_Import_PPh21_' . date('Y_m_d') . '.xlsx';

      if (ob_get_length()) ob_end_clean();
      header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
      header('Content-Disposition: attachment; filename="' . $filename . '"');
      header('Cache-Control: max-age=0');

      $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
      $writer->save('php://output');
      exit;
  }

  public function import_pph21()
  {
      grantAccessFor(['Administrator', 'Hrd', 'Ga', 64]);

      if (empty($_FILES['file_excel']['name'])) {
          echo json_encode(['status' => 'error', 'message' => 'Silahkan pilih file Excel terlebih dahulu!']);
          return;
      }

      $file_tmp = $_FILES['file_excel']['tmp_name'];
      $ext = pathinfo($_FILES['file_excel']['name'], PATHINFO_EXTENSION);

      if (!in_array(strtolower($ext), ['xlsx', 'xls', 'csv'])) {
          echo json_encode(['status' => 'error', 'message' => 'Format file harus berupa Excel (.xlsx / .xls / .csv)!']);
          return;
      }

      try {
          $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file_tmp);
          $reader->setReadDataOnly(true);
          $spreadsheet = $reader->load($file_tmp);
          $sheet = $spreadsheet->getActiveSheet();
          $rows = $sheet->toArray();

          if (count($rows) < 2) {
              echo json_encode(['status' => 'error', 'message' => 'File Excel kosong atau tidak memiliki baris data!']);
              return;
          }

          $success_count = 0;
          for ($i = 1; $i < count($rows); $i++) {
              $row = $rows[$i];
              $pengguna_id = isset($row[0]) ? trim($row[0]) : '';
              $raw_jumlah = isset($row[1]) ? trim($row[1]) : '0';
              $jumlah_pph = (float)str_replace(['.', ',', ' '], '', $raw_jumlah);

              if (!empty($pengguna_id) && is_numeric($pengguna_id)) {
                  $data_pph = [
                      'jumlah' => $jumlah_pph,
                      'data_created' => date('Y-m-d H:i:s')
                  ];
                  $this->db->insert('pph21', $data_pph);
                  $id_pph21 = $this->db->insert_id();

                  $this->db->where('pengguna_id', $pengguna_id)->update('pengguna', ['id_pph21' => $id_pph21]);
                  $success_count++;
              }
          }

          addLog('Import PPh 21', 'Berhasil mengimpor data PPh 21 sebanyak ' . $success_count . ' karyawan');

          echo json_encode([
              'status' => 'success',
              'message' => 'Berhasil mengimpor data PPh 21 untuk ' . $success_count . ' karyawan.'
          ]);
      } catch (\Exception $e) {
          echo json_encode(['status' => 'error', 'message' => 'Gagal membaca file Excel: ' . $e->getMessage()]);
      }
  }

  public function download_template_komisi()
  {
      grantAccessFor(['Administrator', 'Hrd', 'Ga']);

      $master_file = FCPATH . 'uploads/template/Template_Import_Komisi.xlsx';
      if (file_exists($master_file)) {
          $this->load->helper('download');
          force_download('Template_Import_Komisi.xlsx', file_get_contents($master_file));
          return;
      }

      $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
      $sheet = $spreadsheet->getActiveSheet();
      $sheet->setTitle('Template Komisi');

      $sheet->setCellValue('A1', 'ID Pengguna');
      $sheet->setCellValue('B1', 'Jumlah Komisi');
      $sheet->setCellValue('C1', 'Bulan (YYYY-MM)');
      $sheet->setCellValue('D1', 'Nama Karyawan (Referensi)');

      $sheet->getStyle('A1:D1')->getFont()->setBold(true);
      $sheet->getStyle('A1:D1')->getFill()
          ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
          ->getStartColor()->setARGB('FFD9E1F2');

      $where = ['p.status' => 1, 'p.is_active' => 1, 'p.pengguna_id !=' => 1];
      $pengguna_list = $this->db->select('p.pengguna_id, p.nama, p.id_komisi')
          ->from('pengguna p')
          ->where($where)
          ->order_by('p.nama', 'ASC')
          ->get()
          ->result();

      $rowNum = 2;
      $currentMonth = date('Y-m');
      foreach ($pengguna_list as $user) {
          $komisi_val = komisi($user->pengguna_id);
          $sheet->setCellValue('A' . $rowNum, $user->pengguna_id);
          $sheet->setCellValue('B' . $rowNum, $komisi_val ? (float)$komisi_val : 0);
          $sheet->setCellValue('C' . $rowNum, $currentMonth);
          $sheet->setCellValue('D' . $rowNum, $user->nama);
          $rowNum++;
      }

      foreach (range('A', 'D') as $col) {
          $sheet->getColumnDimension($col)->setAutoSize(true);
      }

      $filename = 'Template_Import_Komisi_' . date('Y_m_d') . '.xlsx';

      if (ob_get_length()) ob_end_clean();
      header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
      header('Content-Disposition: attachment; filename="' . $filename . '"');
      header('Cache-Control: max-age=0');

      $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
      $writer->save('php://output');
      exit;
  }

  public function import_komisi()
  {
      grantAccessFor(['Administrator', 'Hrd', 'Ga']);

      if (empty($_FILES['file_excel']['name'])) {
          echo json_encode(['status' => 'error', 'message' => 'Silahkan pilih file Excel terlebih dahulu!']);
          return;
      }

      $file_tmp = $_FILES['file_excel']['tmp_name'];
      $ext = pathinfo($_FILES['file_excel']['name'], PATHINFO_EXTENSION);

      if (!in_array(strtolower($ext), ['xlsx', 'xls', 'csv'])) {
          echo json_encode(['status' => 'error', 'message' => 'Format file harus berupa Excel (.xlsx / .xls / .csv)!']);
          return;
      }

      try {
          $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file_tmp);
          $reader->setReadDataOnly(true);
          $spreadsheet = $reader->load($file_tmp);
          $sheet = $spreadsheet->getActiveSheet();
          $rows = $sheet->toArray();

          if (count($rows) < 2) {
              echo json_encode(['status' => 'error', 'message' => 'File Excel kosong atau tidak memiliki baris data!']);
              return;
          }

          $success_count = 0;
          for ($i = 1; $i < count($rows); $i++) {
              $row = $rows[$i];
              $pengguna_id = isset($row[0]) ? trim($row[0]) : '';
              $raw_jumlah = isset($row[1]) ? trim($row[1]) : '0';
              $jumlah_komisi = (float)str_replace(['.', ',', ' '], '', $raw_jumlah);
              $bulan = isset($row[2]) && !empty(trim($row[2])) ? trim($row[2]) . '-01' : date('Y-m-01');

              if (!empty($pengguna_id) && is_numeric($pengguna_id)) {
                  $data_komisi = [
                      'jumlah' => $jumlah_komisi,
                      'bulan' => $bulan,
                      'data_created' => date('Y-m-d H:i:s'),
                      'perusahaan' => 0
                  ];
                  $this->db->insert('komisi', $data_komisi);
                  $id_komisi = $this->db->insert_id();

                  $this->db->where('pengguna_id', $pengguna_id)->update('pengguna', ['id_komisi' => $id_komisi]);
                  $success_count++;
              }
          }

          addLog('Import Komisi', 'Berhasil mengimpor data komisi sebanyak ' . $success_count . ' karyawan');

          echo json_encode([
              'status' => 'success',
              'message' => 'Berhasil mengimpor data Komisi untuk ' . $success_count . ' karyawan.'
          ]);
      } catch (\Exception $e) {
          echo json_encode(['status' => 'error', 'message' => 'Gagal membaca file Excel: ' . $e->getMessage()]);
      }
  }
}
