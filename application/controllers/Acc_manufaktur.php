<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_manufaktur
 * Modul Manufaktur Lengkap Accurate Online:
 * Formula Produksi (BOM), Tahapan Produksi, Rencana Produksi (MPS),
 * Perintah Kerja (Work Order), Pengambilan/Pengembalian Bahan Baku, Penyelesaian Barang Jadi & Varians Biaya.
 */
class Acc_manufaktur extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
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
        $tab = strtolower(trim((string) $this->input->get('tab', true)));
        if (!in_array($tab, ['bom', 'tahapan', 'rencana', 'wo', 'bahan', 'hasil'], true)) $tab = 'bom';
        $page_data['switch']      = 'accounting';
        $page_data['page_name']   = 'acc_core/v_manufaktur';
        $page_data['page_title']  = 'Manufaktur (BOM, Tahapan, Rencana, Work Order, Bahan & Hasil Produksi)';
        $page_data['page_desc']   = 'Add-on Manufaktur Lengkap Accurate Online — Formula BOM, Perintah Kerja, WIP & HPP Barang Jadi';
        $page_data['active_tab']  = $tab;
        $page_data['barang_list'] = $this->md_acc_inventory->getBarangOptions();
        $page_data['gudang_list'] = $this->md_acc_inventory->getGudangOptions();
        $page_data['coa_options'] = $this->md_acc_core->getCoaPostingOptions();
        $page_data['bom_list']    = $this->md_mfg->getBomList();
        $page_data['wo_list']     = $this->md_mfg->getWoList();
        $this->load->view('index', $page_data);
    }

    public function ajax_data()
    {
        $this->_requireAjaxAccess();
        $tab = strtolower(trim((string) $this->input->get_post('tab', true))) ?: 'bom';
        switch ($tab) {
            case 'bom':     ajaxReturnDie('success', 'OK', $this->md_mfg->getBomList()); break;
            case 'tahapan': ajaxReturnDie('success', 'OK', $this->md_mfg->getStages()); break;
            case 'rencana': ajaxReturnDie('success', 'OK', $this->md_mfg->getPlans()); break;
            case 'wo':      ajaxReturnDie('success', 'OK', $this->md_mfg->getWoList()); break;
            case 'bahan':   ajaxReturnDie('success', 'OK', $this->md_mfg->getMaterialTrxList()); break;
            case 'hasil':   ajaxReturnDie('success', 'OK', $this->md_mfg->getFinishList()); break;
            default:        ajaxReturnDie('error', 'Tab tidak valid.');
        }
    }

    public function ajax_save_stage()
    {
        $this->_requireAjaxAccess();
        $res = $this->md_mfg->saveStage($this->input->post(null, true) ?: []);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal.');
        ajaxReturnDie('success', 'Tahapan produksi disimpan.', $res);
    }

    public function ajax_save_bom()
    {
        $this->_requireAjaxAccess();
        $bIds = (array) $this->input->post('bom_id_barang');
        $qtys = (array) $this->input->post('bom_qty');
        $csts = (array) $this->input->post('bom_cost');
        $items = [];
        foreach ($bIds as $i => $bid) {
            $items[] = ['id_barang' => (int) $bid, 'qty' => (float) ($qtys[$i] ?? 0), 'estimasi_cost_idr' => (float) str_replace(',', '', (string) ($csts[$i] ?? 0))];
        }
        $res = $this->md_mfg->saveBom($this->input->post(null, true) ?: [], $items);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal.');
        addlog('Manufaktur BOM', 'Simpan formula ' . ($res['kode_bom'] ?? ''));
        ajaxReturnDie('success', 'Formula Produksi (BOM) ' . ($res['kode_bom'] ?? '') . ' berhasil disimpan.', $res);
    }

    public function ajax_save_plan()
    {
        $this->_requireAjaxAccess();
        $res = $this->md_mfg->savePlan($this->input->post(null, true) ?: [], (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal.');
        ajaxReturnDie('success', 'Rencana Produksi ' . ($res['no_rencana'] ?? '') . ' dibuat.', $res);
    }

    public function ajax_create_wo()
    {
        $this->_requireAjaxAccess();
        $res = $this->md_mfg->createWo($this->input->post(null, true) ?: [], (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal.');
        addlog('Manufaktur Work Order', 'Buat WO ' . ($res['no_wo'] ?? ''));
        ajaxReturnDie('success', 'Perintah Kerja ' . ($res['no_wo'] ?? '') . ' berhasil dibuat.', $res);
    }

    public function ajax_material_trx()
    {
        $this->_requireAjaxAccess();
        $res = $this->md_mfg->postMaterialTrx($this->input->post(null, true) ?: [], (int) sessPenggunaId(), $this->acc_engine, $this->inv_val);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal.');
        addlog('Manufaktur Bahan Baku', 'Transaksi bahan ' . ($res['no_trx'] ?? ''));
        ajaxReturnDie('success', 'Transaksi bahan baku ' . ($res['no_trx'] ?? '') . ' berhasil diposting.', $res);
    }

    public function ajax_finish_goods()
    {
        $this->_requireAjaxAccess();
        $res = $this->md_mfg->postFinishGoods($this->input->post(null, true) ?: [], (int) sessPenggunaId(), $this->acc_engine, $this->inv_val);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal.');
        addlog('Manufaktur Penyelesaian', 'Barang jadi ' . ($res['no_selesai'] ?? ''));
        ajaxReturnDie('success', 'Penyelesaian Barang Jadi ' . ($res['no_selesai'] ?? '') . ' berhasil (HPP/Unit: Rp ' . number_format($res['hpp_per_unit'] ?? 0, 2, ',', '.') . ').', $res);
    }
}
