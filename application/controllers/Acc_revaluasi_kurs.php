<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_revaluasi_kurs
 * Revaluasi Kurs Valas Akhir Bulan (Unrealized FX Gain/Loss + Auto-Reverse Tgl 1 Bulan Berikutnya).
 */
class Acc_revaluasi_kurs extends CI_Controller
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
            show_error('Gagal inisialisasi tabel Revaluasi Kurs: ' . htmlspecialchars($this->md_acc_closing->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']        = 'accounting';
        $page_data['page_name']     = 'acc_core/v_revaluasi_kurs';
        $page_data['page_title']    = 'Revaluasi Kurs Valas Akhir Bulan';
        $page_data['page_desc']     = 'Penyesuaian Kurs Tutup Buku untuk Saldo Kas/Bank, Piutang & Hutang Valas (+ Auto-Reverse Tgl 1)';
        $page_data['currencies']    = $this->md_acc_core->getMataUangList(true);
        $page_data['default_bulan'] = (int) date('n');
        $page_data['default_tahun'] = (int) date('Y');

        $this->load->view('index', $page_data);
    }

    public function ajax_preview()
    {
        $this->_requireAjaxAccess();
        $tahun    = (int) ($this->input->get_post('tahun', true) ?: date('Y'));
        $bulan    = (int) ($this->input->get_post('bulan', true) ?: date('n'));
        $override = (array) $this->input->get_post('kurs_override', true);
        ajaxReturnDie('success', 'OK', $this->md_acc_closing->previewFxRevaluation($tahun, $bulan, $override));
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $rows = $this->db->select('rk.*, jh.no_jurnal, jrev.no_jurnal AS no_jurnal_reverse')
            ->from('acc_revaluasi_kurs rk')
            ->join('acc_jurnal_header jh', 'jh.id = rk.id_jurnal', 'left')
            ->join('acc_jurnal_header jrev', 'jrev.id = rk.id_jurnal_reverse', 'left')
            ->order_by('rk.tahun', 'DESC')->order_by('rk.bulan', 'DESC')->order_by('rk.id', 'DESC')
            ->limit(60)->get()->result();
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_post()
    {
        $this->_requireAjaxAccess();
        $tahun       = (int) $this->input->post('tahun', true);
        $bulan       = (int) $this->input->post('bulan', true);
        $override    = (array) $this->input->post('kurs_override', true);
        $autoReverse = $this->input->post('auto_reverse', true) === '1';

        $res = $this->md_acc_closing->postFxRevaluation($tahun, $bulan, $override, $autoReverse, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Revaluasi Kurs Valas', "Posting {$res['no_dokumen']} -> {$res['no_jurnal']}");
        ajaxReturnDie('success', 'Revaluasi Kurs ' . $res['no_dokumen'] . ' berhasil diposting (' . $res['no_jurnal'] . ').', $res);
    }

    public function ajax_void($id = 0)
    {
        $this->_requireAjaxAccess();
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Void revaluasi kurs';
        $res    = $this->md_acc_closing->voidFxRevaluation((int) $id, $reason, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Revaluasi Kurs', 'Void revaluasi #' . $id);
        ajaxReturnDie('success', 'Revaluasi kurs (beserta jurnal auto-reverse) berhasil di-VOID.', true);
    }
}
