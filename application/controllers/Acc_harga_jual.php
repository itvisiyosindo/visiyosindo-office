<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_harga_jual
 * Kategori Harga & Penyesuaian Harga Jual / Diskon per Barang
 */
class Acc_harga_jual extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_inventory', 'md_acc_inventory');
        $this->load->model('Md_acc_sales_cycle', 'md_sales_cycle');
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
        $page_data['switch']      = 'accounting';
        $page_data['page_name']   = 'acc_core/v_harga_jual';
        $page_data['page_title']  = 'Penyesuaian Harga Jual & Diskon';
        $page_data['page_desc']   = 'Daftar Harga Jual per Kategori Pelanggan (RS Pemerintah, RS Swasta, Distributor, Reguler) & Promo Diskon';
        $page_data['barang_list'] = $this->md_acc_inventory->getBarangOptions();
        $page_data['currencies']  = $this->md_acc_core->getMataUangList(true);
        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        ajaxReturnDie('success', 'OK', $this->md_sales_cycle->getHargaJualList());
    }

    public function ajax_detail($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_sales_cycle->getHargaJualDetail((int) $id);
        if (!$row) ajaxReturnDie('error', 'Daftar harga tidak ditemukan.');
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        $bIds = (array) $this->input->post('line_id_barang');
        $hrgs = (array) $this->input->post('line_harga_jual');
        $dscs = (array) $this->input->post('line_diskon_pct');
        $mins = (array) $this->input->post('line_min_qty');
        $items = [];
        foreach ($bIds as $i => $bid) {
            $items[] = [
                'id_barang'  => (int) $bid,
                'harga_jual' => (float) str_replace(',', '', (string) ($hrgs[$i] ?? 0)),
                'diskon_pct' => (float) ($dscs[$i] ?? 0),
                'min_qty'    => (float) ($mins[$i] ?? 1),
            ];
        }
        $res = $this->md_sales_cycle->saveHargaJual($this->input->post(null, true) ?: [], $items, (int) sessPenggunaId());
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan harga jual.');
        addlog('Penyesuaian Harga Jual', 'Simpan daftar harga #' . ($res['id'] ?? ''));
        ajaxReturnDie('success', 'Penyesuaian harga jual berhasil disimpan.', $res);
    }
}
