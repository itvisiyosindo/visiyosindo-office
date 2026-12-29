<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_retur_jual
 * Retur Penjualan (Credit Note) terhubung ke Invoice POSTED, Gudang & Kartu Stok
 */
class Acc_retur_jual extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_inventory', 'md_acc_inventory');
        $this->load->model('Md_acc_sales', 'md_acc_sales');
        $this->load->library('Accounting_engine', null, 'acc_engine');
        $this->load->library('Inventory_valuation', null, 'inv_val');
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
        if (!empty($this->md_acc_sales->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Retur Penjualan: ' . htmlspecialchars($this->md_acc_sales->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']         = 'accounting';
        $page_data['page_name']      = 'acc_core/v_retur_jual';
        $page_data['page_title']     = 'Retur Penjualan (Credit Note)';
        $page_data['page_desc']      = 'Pengembalian Barang Customer, Pembalikan HPP & Pengurang Piutang Otomatis';
        $page_data['gudang_list']    = $this->md_acc_inventory->getGudangOptions();
        $page_data['posted_invs']    = $this->md_acc_sales->getInvoiceList(['status_posting' => 'POSTED']);
        $page_data['default_dari']   = date('Y-01-01');
        $page_data['default_sampai'] = date('Y-12-31');

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $rows = $this->md_acc_sales->getSalesReturnList([
            'tgl_dari'   => $this->input->get_post('tgl_dari', true),
            'tgl_sampai' => $this->input->get_post('tgl_sampai', true),
        ]);
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_get($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_sales->getSalesReturnById((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Retur penjualan tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_invoice_items($idInvoice = 0)
    {
        $this->_requireAjaxAccess();
        $inv = $this->md_acc_sales->getInvoiceFull((int) $idInvoice);
        if (!$inv) {
            ajaxReturnDie('error', 'Invoice tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $inv);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $header = [
            'id'         => (int) $this->input->post('id', true),
            'tgl_retur'  => trim((string) $this->input->post('tgl_retur', true)),
            'id_invoice' => (int) $this->input->post('id_invoice', true),
            'id_gudang'  => (int) $this->input->post('id_gudang', true),
            'alasan'     => trim((string) $this->input->post('alasan', true)),
        ];

        $bIds  = (array) $this->input->post('ret_id_barang');
        $qtys  = (array) $this->input->post('ret_qty');
        $hargs = (array) $this->input->post('ret_harga');
        $items = [];
        foreach ($bIds as $idx => $bid) {
            $items[] = [
                'id_barang'    => (int) $bid,
                'qty'          => (float) ($qtys[$idx] ?? 0),
                'harga_satuan' => (float) str_replace(',', '', (string) ($hargs[$idx] ?? 0)),
            ];
        }

        $res = $this->md_acc_sales->postSalesReturn($header, $items, (int) sessPenggunaId(), $this->acc_engine, $this->inv_val);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        $verb = !empty($res['revised']) ? 'Revisi' : 'Posting';
        addlog('Retur Penjualan', $verb . ' retur penjualan ' . $res['no_retur']);
        ajaxReturnDie('success', 'Retur penjualan ' . $res['no_retur'] . (!empty($res['revised']) ? ' berhasil direvisi & diposting ulang.' : ' berhasil diposting.'), $res);
    }

    public function ajax_void($id = 0)
    {
        $this->_requireAjaxAccess();
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Void retur penjualan';
        $res    = $this->md_acc_sales->voidSalesReturn((int) $id, $reason, (int) sessPenggunaId(), $this->acc_engine, $this->inv_val);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Retur Penjualan', 'Void retur ' . $res['no_retur']);
        ajaxReturnDie('success', 'Retur ' . $res['no_retur'] . ' berhasil di-VOID.', true);
    }
}
