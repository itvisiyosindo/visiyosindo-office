<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_pekerjaan_pesanan
 * Pekerjaan Pesanan (Job Costing / Kitting & Bundling Paket Alkes) — Accurate Online Style
 */
class Acc_pekerjaan_pesanan extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_company', 'md_acc_company');
        $this->load->model('Md_acc_inventory', 'md_acc_inventory');
        $this->load->model('Md_acc_manufacturing', 'md_mfg');
        $this->load->library('Accounting_engine', null, 'acc_engine');
        $this->load->library('Inventory_valuation', null, 'inv_val');
    }

    private function _requirePageAccess() { if (!isAccountingUser() && !isAdmin()) redirect(base_url('dashboard')); }
    private function _requireAjaxAccess() { if (!isAccountingUser() && !isAdmin()) ajaxReturnDie('error', 'Akses ditolak.'); }

    public function index()
    {
        $this->_requirePageAccess();
        $page_data['switch']      = 'accounting';
        $page_data['page_name']   = 'acc_core/v_pekerjaan_pesanan';
        $page_data['page_title']  = 'Pekerjaan Pesanan (Job Costing)';
        $page_data['page_desc']   = 'Perakitan / Kitting / Bundling Barang & Jasa + Penambahan Bahan Baku + Penyelesaian Pesanan';
        $page_data['barang_list'] = $this->md_acc_inventory->getBarangOptions();
        $page_data['gudang_list'] = $this->md_acc_inventory->getGudangOptions();
        $page_data['coa_options'] = $this->md_acc_core->getCoaPostingOptions();
        $page_data['divisi_list'] = $this->md_acc_company->getDivisiList(true);
        $page_data['proyek_list'] = $this->md_acc_company->getProyekList('AKTIF');
        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        ajaxReturnDie('success', 'OK', $this->md_mfg->getJobList());
    }

    public function ajax_create()
    {
        $this->_requireAjaxAccess();
        $mBrgs = (array) $this->input->post('mat_id_barang');
        $mQtys = (array) $this->input->post('mat_qty');
        $mCsts = (array) $this->input->post('mat_cost');
        $mats = [];
        foreach ($mBrgs as $i => $bid) {
            $mats[] = ['id_barang' => (int) $bid, 'qty' => (float) ($mQtys[$i] ?? 0), 'unit_cost_idr' => (float) str_replace(',', '', (string) ($mCsts[$i] ?? 0))];
        }
        $eCoas = (array) $this->input->post('exp_id_coa');
        $eDesc = (array) $this->input->post('exp_uraian');
        $eNoms = (array) $this->input->post('exp_nominal');
        $exps = [];
        foreach ($eCoas as $i => $cid) {
            $exps[] = ['id_coa_kredit' => (int) $cid, 'uraian' => $eDesc[$i] ?? '', 'nominal_idr' => (float) str_replace(',', '', (string) ($eNoms[$i] ?? 0))];
        }
        $res = $this->md_mfg->createJobOrder($this->input->post(null, true) ?: [], $mats, $exps, (int) sessPenggunaId(), $this->acc_engine, $this->inv_val);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal membuat pekerjaan pesanan.');
        addlog('Pekerjaan Pesanan', 'Buat Job Order ' . ($res['no_pekerjaan'] ?? ''));
        ajaxReturnDie('success', 'Pekerjaan Pesanan ' . ($res['no_pekerjaan'] ?? '') . ' berhasil dibuat.', $res);
    }

    public function ajax_finish($id = 0)
    {
        $this->_requireAjaxAccess();
        $res = $this->md_mfg->finishJobOrder((int) $id, $this->input->post(null, true) ?: [], (int) sessPenggunaId(), $this->acc_engine, $this->inv_val);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyelesaikan pekerjaan.');
        addlog('Penyelesaian Pekerjaan Pesanan', 'Selesai Job #' . $id);
        ajaxReturnDie('success', 'Pekerjaan Pesanan berhasil diselesaikan (HPP/Unit: Rp ' . number_format($res['hpp_unit'] ?? 0, 2, ',', '.') . ').', $res);
    }
}
