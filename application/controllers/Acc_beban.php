<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_beban
 * Pencatatan Beban (Expense Accrual) — Accurate Online Style
 */
class Acc_beban extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_expense', 'md_acc_expense');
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
        if (!empty($this->md_acc_expense->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Pencatatan Beban: ' . htmlspecialchars($this->md_acc_expense->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']          = 'accounting';
        $page_data['page_name']       = 'acc_core/v_beban';
        $page_data['page_title']      = 'Pencatatan Beban (Accrual)';
        $page_data['page_desc']       = 'Catat Beban Terutang (Dr. Beban / Cr. Hutang Beban) lalu lunasi melalui Kas & Bank';
        $page_data['coa_options']     = $this->md_acc_core->getCoaPostingOptions();
        $page_data['hutang_coas']     = array_values(array_filter($page_data['coa_options'], function ($c) {
            return in_array($c->tipe_akun, ['LIABILITAS_LANCAR_LAIN', 'HUTANG_USAHA', 'LIABILITAS_JANGKA_PANJANG'], true);
        }));
        $page_data['default_hutang']  = $this->md_acc_expense->getDefaultHutangBebanCoaId();
        $page_data['divisi_list']     = $this->md_acc_core->getDivisiList(true);
        $page_data['default_dari']    = date('Y-01-01');
        $page_data['default_sampai']  = date('Y-12-31');

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $rows = $this->md_acc_expense->getList([
            'tgl_dari'   => $this->input->get_post('tgl_dari', true),
            'tgl_sampai' => $this->input->get_post('tgl_sampai', true),
            'status'     => $this->input->get_post('status', true),
        ]);
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_unpaid()
    {
        $this->_requireAjaxAccess();
        ajaxReturnDie('success', 'OK', $this->md_acc_expense->getUnpaidList());
    }

    public function ajax_detail($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_expense->getById((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Pencatatan beban tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $coas = (array) $this->input->post('line_id_coa');
        $kets = (array) $this->input->post('line_keterangan');
        $noms = (array) $this->input->post('line_nominal');

        $lines = [];
        foreach ($coas as $idx => $cid) {
            $lines[] = [
                'id_coa_beban' => (int) $cid,
                'keterangan'   => trim((string) ($kets[$idx] ?? '')),
                'nominal_idr'  => (float) str_replace(',', '', (string) ($noms[$idx] ?? 0)),
            ];
        }

        $res = $this->md_acc_expense->postExpense([
            'id'                  => (int) $this->input->post('id', true),
            'no_beban'            => trim((string) $this->input->post('no_beban', true)),
            'tgl_beban'           => trim((string) $this->input->post('tgl_beban', true)),
            'tgl_jatuh_tempo'     => trim((string) $this->input->post('tgl_jatuh_tempo', true)),
            'id_coa_hutang_beban' => (int) $this->input->post('id_coa_hutang_beban', true),
            'id_divisi'           => (int) $this->input->post('id_divisi', true),
            'keterangan'          => trim((string) $this->input->post('keterangan', true)),
        ], $lines, (int) sessPenggunaId(), $this->acc_engine);

        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        $verb = !empty($res['revised']) ? 'direvisi' : 'diposting';
        addlog(!empty($res['revised']) ? 'Revisi Pencatatan Beban' : 'Pencatatan Beban', ucfirst($verb) . ' beban ' . $res['no_beban'] . ' -> ' . $res['no_jurnal']);
        ajaxReturnDie('success', 'Pencatatan Beban ' . $res['no_beban'] . ' berhasil ' . $verb . ' (' . $res['no_jurnal'] . ').', $res);
    }

    public function ajax_void($id = 0)
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Void Pencatatan Beban';
        $res    = $this->md_acc_expense->voidExpense((int) $id, $reason, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Pencatatan Beban', 'Void ' . $res['no_beban']);
        ajaxReturnDie('success', 'Pencatatan Beban ' . $res['no_beban'] . ' berhasil di-VOID.', true);
    }
}
