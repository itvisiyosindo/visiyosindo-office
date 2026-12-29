<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_giro
 * Manajemen Giro / Cek Mundur (Masuk & Keluar), Jatuh Tempo, Kliring Pencairan & Tolak Giro
 */
class Acc_giro extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_company', 'md_acc_company');
        $this->load->library('Accounting_engine', null, 'acc_engine');
    }

    private function _requirePageAccess()
    {
        if (!isAccountingUser() && !isAdmin()) redirect(base_url('dashboard'));
    }

    private function _requireAjaxAccess()
    {
        if (!isAccountingUser() && !isAdmin()) ajaxReturnDie('error', 'Akses ditolak.');
    }

    public function index()
    {
        $this->_requirePageAccess();
        $allCoa = $this->md_acc_core->getCoaPostingOptions();
        $bankCoa = array_values(array_filter($allCoa, function ($c) {
            return strtoupper((string) ($c->tipe_akun ?? '')) === 'KAS_BANK';
        }));
        $page_data['switch']         = 'accounting';
        $page_data['page_name']      = 'acc_core/v_giro';
        $page_data['page_title']     = 'Giro & Cek Mundur';
        $page_data['page_desc']      = 'Pencatatan Bilyet Giro Masuk & Keluar, Monitor Jatuh Tempo, Auto-Jurnal Kliring Cair / Tolak';
        $page_data['coa_options']    = $allCoa;
        $page_data['bank_coas']      = $bankCoa ?: $allCoa;
        $page_data['currencies']     = $this->md_acc_core->getMataUangList(true);
        $page_data['default_dari']   = date('Y-01-01');
        $page_data['default_sampai'] = date('Y-12-31');
        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $rows = $this->md_acc_company->getGiroList([
            'jenis_giro' => $this->input->get_post('jenis_giro', true),
            'status'     => $this->input->get_post('status', true),
            'tgl_dari'   => $this->input->get_post('tgl_dari', true),
            'tgl_sampai' => $this->input->get_post('tgl_sampai', true),
        ]);
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $res = $this->md_acc_company->saveGiro($this->input->post(null, true) ?: [], (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal mencatat giro.');
        $verb = !empty($res['revised']) ? 'Revisi giro ' : 'Catat giro ';
        addlog('Giro / Cek Mundur', $verb . ($res['no_dokumen'] ?? '') . ' -> ' . ($res['no_jurnal'] ?? ''));
        ajaxReturnDie('success', 'Giro ' . ($res['no_dokumen'] ?? '') . (!empty($res['revised']) ? ' berhasil direvisi (' : ' dicatat (') . ($res['no_jurnal'] ?? '') . ').', $res);
    }

    public function ajax_settle($id = 0)
    {
        $this->_requireAjaxAccess();
        $action  = trim((string) $this->input->post('action', true));
        $tglCair = trim((string) $this->input->post('tgl_cair', true)) ?: date('Y-m-d');
        $alasan  = trim((string) $this->input->post('alasan', true));
        $res     = $this->md_acc_company->settleGiro((int) $id, $action, $tglCair, $alasan, (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal memproses giro.');
        addlog('Kliring Giro', 'Giro #' . $id . ' -> ' . ($res['status'] ?? '') . ' (' . ($res['no_jurnal'] ?? '') . ')');
        ajaxReturnDie('success', 'Giro berhasil diproses sebagai ' . ($res['status'] ?? '') . ' (' . ($res['no_jurnal'] ?? '') . ').', $res);
    }
}
