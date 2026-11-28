<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_periode
 * Manajemen Periode Akuntansi & Kunci Tutup Buku Bulanan (OPEN / CLOSED / LOCKED)
 */
class Acc_periode extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
    }

    private function _requirePageAccess()
    {
        if (!isAccountingUser() && !isAdmin()) {
            redirect(base_url('dashboard'));
        }
    }

    private function _requireAjaxAccess()
    {
        if (!isAccountingUser() && !isAdmin()) {
            ajaxReturnDie('error', 'Akses ditolak: Hanya tim Accounting atau Administrator.');
        }
    }

    public function index()
    {
        $this->_requirePageAccess();
        if (!empty($this->md_acc_core->lastSchemaError)) {
            show_error('Gagal inisialisasi database Accounting: ' . htmlspecialchars($this->md_acc_core->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $tahun = (int) ($this->input->get('tahun', true) ?: date('Y'));
        if ($tahun < 2020 || $tahun > 2050) {
            $tahun = (int) date('Y');
        }

        $page_data['switch']     = 'accounting';
        $page_data['page_name']  = 'acc_core/v_periode';
        $page_data['page_title'] = 'Periode Akuntansi & Tutup Buku';
        $page_data['page_desc']  = 'Kontrol Status Periode Bulanan (OPEN / CLOSED / LOCKED) untuk Keamanan Audit';
        $page_data['tahun']      = $tahun;
        $page_data['years']      = $this->md_acc_core->getPeriodeYears();
        $page_data['periods']    = $this->md_acc_core->getPeriodeByTahun($tahun);

        $this->load->view('index', $page_data);
    }

    public function ajax_generate_year()
    {
        $this->_requireAjaxAccess();
        $tahun = (int) $this->input->post('tahun', true);
        if ($tahun < 2020 || $tahun > 2050) {
            ajaxReturnDie('error', 'Tahun harus antara 2020 sampai 2050.');
        }
        $cnt = $this->md_acc_core->generatePeriodeTahun($tahun);
        addlog('Periode Akuntansi', 'Generate periode akuntansi tahun ' . $tahun . ' (' . $cnt . ' bulan baru)');
        ajaxReturnDie('success', 'Periode tahun ' . $tahun . ' siap (' . $cnt . ' bulan ditambahkan).', ['tahun' => $tahun]);
    }

    public function ajax_update_status()
    {
        $this->_requireAjaxAccess();

        $id      = (int) $this->input->post('id', true);
        $status  = strtoupper(trim((string) $this->input->post('status', true)));
        $catatan = trim((string) $this->input->post('catatan', true));

        if (!in_array($status, ['OPEN', 'CLOSED', 'LOCKED'], true)) {
            ajaxReturnDie('error', 'Status periode tidak valid.');
        }

        $periode = $this->md_acc_core->getPeriodeById($id);
        if (!$periode) {
            ajaxReturnDie('error', 'Periode tidak ditemukan.');
        }

        if ($periode->status === 'LOCKED' && !isAdmin()) {
            ajaxReturnDie('error', 'Periode ' . $periode->nama_periode . ' sudah LOCKED permanen. Hanya Administrator yang dapat membuka kembali.');
        }

        $this->md_acc_core->updatePeriodeStatus($id, $status, (int) sessPenggunaId(), $catatan !== '' ? $catatan : null);
        addlog('Tutup Buku Periode', 'Mengubah status periode ' . $periode->nama_periode . ' menjadi ' . $status);
        ajaxReturnDie('success', 'Status periode ' . $periode->nama_periode . ' diubah menjadi ' . $status . '.', true);
    }
}
