<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_pos
 * Accurate POS (Point of Sale / Kasir) + Shift Kasir + Auto-Jurnal + Cetak Struk Thermal
 */
class Acc_pos extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_inv_ext', 'md_inv_ext');
        $this->load->model('Md_acc_sales', 'md_acc_sales');
        $this->load->model('Md_acc_pos', 'md_pos');
        $this->load->library('Accounting_engine', null, 'acc_engine');
        $this->load->library('Inventory_valuation', null, 'inv_val');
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
        $kasCoa = array_values(array_filter($allCoa, function ($c) { return strtoupper((string) ($c->tipe_akun ?? '')) === 'KAS_BANK'; }));
        $page_data['switch']       = 'accounting';
        $page_data['page_name']    = 'acc_core/v_pos';
        $page_data['page_title']   = 'POS / Kasir (Point of Sale)';
        $page_data['page_desc']    = 'Layar Kasir Cepat Accurate POS — Shift Kasir, Scan/Pilih Barang, Auto-Jurnal & Cetak Struk Thermal';
        $page_data['active_shift'] = $this->md_pos->getActiveShift((int) sessPenggunaId());
        $page_data['barang_list']  = $this->md_inv_ext->getBarangMaster('');
        $page_data['gudang_list']  = $this->md_inv_ext->getGudangList();
        $page_data['customers']    = $this->md_acc_sales->getCustomerOptions();
        $page_data['kas_coas']     = $kasCoa ?: $allCoa;
        $this->load->view('index', $page_data);
    }

    public function ajax_open_shift()
    {
        $this->_requireAjaxAccess();
        $nama = (string) ($this->session->userdata('nama') ?: 'Kasir');
        $res  = $this->md_pos->openShift((int) sessPenggunaId(), $nama, $this->input->post(null, true) ?: []);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal membuka shift.');
        ajaxReturnDie('success', 'Shift kasir ' . ($res['no_shift'] ?? '') . ' dibuka.', $res);
    }

    public function ajax_close_shift()
    {
        $this->_requireAjaxAccess();
        $res = $this->md_pos->closeShift(
            (int) $this->input->post('id_shift', true),
            (float) str_replace(',', '', (string) $this->input->post('kas_fisik_akhir_idr', true)),
            trim((string) $this->input->post('catatan', true))
        );
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menutup shift.');
        ajaxReturnDie('success', 'Shift ditutup. Total penjualan Rp ' . number_format($res['total_penjualan'], 0, ',', '.') . ' | Selisih Kas Rp ' . number_format($res['selisih'], 0, ',', '.'), $res);
    }

    public function ajax_checkout()
    {
        $this->_requireAjaxAccess();
        $itemsJson = (string) $this->input->post('items_json');
        $items     = json_decode($itemsJson, true);
        if (!is_array($items)) $items = [];
        $nama = (string) ($this->session->userdata('nama') ?: 'Kasir');
        $res  = $this->md_pos->checkout($this->input->post(null, true) ?: [], $items, (int) sessPenggunaId(), $nama, $this->acc_engine, $this->inv_val);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Checkout POS gagal.');
        addlog('POS Kasir', 'Struk ' . ($res['no_struk'] ?? '') . ' -> ' . ($res['no_jurnal'] ?? ''));
        ajaxReturnDie('success', 'Transaksi POS ' . ($res['no_struk'] ?? '') . ' berhasil (' . ($res['no_jurnal'] ?? '') . ').', $res);
    }

    public function ajax_history()
    {
        $this->_requireAjaxAccess();
        $dari   = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-m-01');
        $sampai = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d');
        ajaxReturnDie('success', 'OK', $this->md_pos->getTransaksiList($dari, $sampai));
    }

    public function print_struk($id = 0)
    {
        $this->_requirePageAccess();
        $trx = $this->md_pos->getStrukFull((int) $id);
        if (!$trx) { show_404(); return; }
        $data['trx']        = $trx;
        $data['pengaturan'] = $this->md_acc_core->getPengaturan();
        $this->load->view('pages/acc_core/v_print_struk_pos', $data);
    }
}
