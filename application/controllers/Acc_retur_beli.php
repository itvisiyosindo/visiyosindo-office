<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_retur_beli
 * Retur Pembelian (Debit Note) - potong hutang pemasok, balik stok (Inventory Valuation), & koreksi PPN Masukan.
 */
class Acc_retur_beli extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_inventory', 'md_acc_inventory');
        $this->load->model('Md_acc_purchase', 'md_acc_purchase');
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
        if (!empty($this->md_acc_purchase->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Retur Pembelian: ' . htmlspecialchars($this->md_acc_purchase->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']         = 'accounting';
        $page_data['page_name']      = 'acc_core/v_retur_beli';
        $page_data['page_title']     = 'Retur Pembelian (Debit Note)';
        $page_data['page_desc']      = 'Pengembalian barang ke pemasok yang memotong Hutang Usaha, mengeluarkan stok gudang & mengoreksi PPN Masukan';
        $page_data['posted_bills']   = $this->md_acc_purchase->getBillList(['status_posting' => 'POSTED']);
        $page_data['gudang_list']    = $this->md_acc_inventory->getGudangOptions();
        $page_data['default_dari']   = date('Y-01-01');
        $page_data['default_sampai'] = date('Y-12-31');

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $rows = $this->md_acc_purchase->getPurchaseReturnList([
            'tgl_dari'   => $this->input->get_post('tgl_dari', true),
            'tgl_sampai' => $this->input->get_post('tgl_sampai', true),
        ]);
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_get_bill_items($idBill = 0)
    {
        $this->_requireAjaxAccess();
        $bill = $this->md_acc_purchase->getBillFull((int) $idBill);
        if (!$bill) {
            ajaxReturnDie('error', 'Faktur pembelian tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $bill);
    }

    public function ajax_detail($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_purchase->getPurchaseReturnById((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Retur pembelian tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_post()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $header = [
            'id'           => (int) $this->input->post('id', true),
            'id_pembelian' => (int) $this->input->post('id_pembelian', true),
            'id_gudang'    => (int) $this->input->post('id_gudang', true),
            'tgl_retur'    => trim((string) $this->input->post('tgl_retur', true)),
            'catatan'      => trim((string) $this->input->post('catatan', true)),
        ];

        $detIds = (array) $this->input->post('ret_id_detail');
        $brgIds = (array) $this->input->post('ret_id_barang');
        $namas  = (array) $this->input->post('ret_nama_item');
        $coas   = (array) $this->input->post('ret_id_coa');
        $qtys   = (array) $this->input->post('ret_qty');
        $hrgs   = (array) $this->input->post('ret_harga');

        $items = [];
        foreach ($namas as $idx => $nm) {
            $items[] = [
                'id_pembelian_detail' => (int) ($detIds[$idx] ?? 0),
                'id_barang'           => (int) ($brgIds[$idx] ?? 0),
                'nama_item'           => $nm,
                'id_coa'              => (int) ($coas[$idx] ?? 0),
                'qty_retur'           => (float) str_replace(',', '', (string) ($qtys[$idx] ?? 0)),
                'harga_satuan_orig'   => (float) str_replace(',', '', (string) ($hrgs[$idx] ?? 0)),
            ];
        }

        $res = $this->md_acc_purchase->postPurchaseReturn($header, $items, (int) sessPenggunaId(), $this->acc_engine, $this->inv_val);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        $verb = !empty($res['revised']) ? 'Revisi' : 'Posting';
        addlog('Retur Pembelian', $verb . ' retur beli ' . $res['no_retur']);
        ajaxReturnDie('success', 'Retur pembelian ' . $res['no_retur'] . (!empty($res['revised']) ? ' berhasil direvisi & diposting ulang.' : ' berhasil diposting.'), $res);
    }

    public function ajax_void($id = 0)
    {
        $this->_requireAjaxAccess();
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Void retur pembelian';
        $res    = $this->md_acc_purchase->voidPurchaseReturn((int) $id, $reason, (int) sessPenggunaId(), $this->acc_engine, $this->inv_val);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Retur Pembelian', 'Void ' . $res['no_retur']);
        ajaxReturnDie('success', 'Retur pembelian ' . $res['no_retur'] . ' berhasil di-VOID.', true);
    }

    public function ajax_jurnal($idJurnal = 0)
    {
        $this->_requireAjaxAccess();
        $j = $this->acc_engine->getJournalWithDetails((int) $idJurnal);
        if (!$j) {
            ajaxReturnDie('error', 'Rincian jurnal tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $j);
    }
}
