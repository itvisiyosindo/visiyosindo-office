<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_payroll_posting
 * Auto-Jurnal Gaji & Tunjangan Karyawan Bulanan (sinkron 1-klik dari `salary_history`).
 */
class Acc_payroll_posting extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_closing', 'md_acc_closing');
        $this->load->library('Accounting_engine', null, 'acc_engine');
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
        if (!empty($this->md_acc_closing->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Payroll Posting: ' . htmlspecialchars($this->md_acc_closing->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']        = 'accounting';
        $page_data['page_name']     = 'acc_core/v_payroll_posting';
        $page_data['page_title']    = 'Auto-Jurnal Gaji Karyawan (Salary)';
        $page_data['page_desc']     = 'Tarik & Posting 1-Klik Jurnal Beban Gaji, PPh 21, BPJS & Gaji Bersih dari Data Salary Office VYM';
        $page_data['coa_options']   = $this->md_acc_core->getCoaPostingOptions();
        $page_data['default_bulan'] = (int) date('n');
        $page_data['default_tahun'] = (int) date('Y');

        $this->load->view('index', $page_data);
    }

    public function ajax_preview()
    {
        $this->_requireAjaxAccess();
        $tahun = (int) ($this->input->get_post('tahun', true) ?: date('Y'));
        $bulan = (int) ($this->input->get_post('bulan', true) ?: date('n'));
        ajaxReturnDie('success', 'OK', $this->md_acc_closing->previewMonthlyPayroll($tahun, $bulan));
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $rows = $this->db->select('pp.*, jh.no_jurnal')
            ->from('acc_payroll_posting pp')
            ->join('acc_jurnal_header jh', 'jh.id = pp.id_jurnal', 'left')
            ->order_by('pp.tahun', 'DESC')->order_by('pp.bulan', 'DESC')->order_by('pp.id', 'DESC')
            ->limit(60)->get()->result();
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_post()
    {
        $this->_requireAjaxAccess();
        $tahun     = (int) $this->input->post('tahun', true);
        $bulan     = (int) $this->input->post('bulan', true);
        $coaBeban  = (int) $this->input->post('id_coa_beban_gaji', true);
        $coaKredit = (int) $this->input->post('id_coa_kredit_bayar', true);
        $catatan   = trim((string) $this->input->post('catatan', true));

        $res = $this->md_acc_closing->postMonthlyPayroll($tahun, $bulan, $coaBeban, $coaKredit, $catatan, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Posting Jurnal Payroll', "Posting gaji {$bulan}/{$tahun} -> {$res['no_jurnal']}");
        ajaxReturnDie('success', 'Jurnal Payroll berhasil diposting: ' . $res['no_jurnal'], $res);
    }

    public function ajax_void($id = 0)
    {
        $this->_requireAjaxAccess();
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Void jurnal payroll';
        $res    = $this->md_acc_closing->voidMonthlyPayroll((int) $id, $reason, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Jurnal Payroll', 'Void posting payroll #' . $id);
        ajaxReturnDie('success', 'Posting Payroll berhasil di-VOID.', true);
    }
}
