<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_pemindahan_barang
 * Pemindahan Barang Antar Gudang terintegrasi Kartu Stok, Valuasi HPP & Jurnal Persediaan
 */
class Acc_pemindahan_barang extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_inventory', 'md_acc_inventory');
        $this->load->model('Md_acc_transfer', 'md_acc_transfer');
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
        if (!empty($this->md_acc_transfer->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Pemindahan Barang: ' . htmlspecialchars($this->md_acc_transfer->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']          = 'accounting';
        $page_data['page_name']       = 'acc_core/v_pemindahan_barang';
        $page_data['page_title']      = 'Pemindahan Barang Antar Gudang';
        $page_data['page_desc']       = 'Sinkron Pengiriman Stok Office & Mutasi Nilai Persediaan Antar Gudang (20 Gudang)';
        $page_data['gudang_list']     = $this->md_acc_inventory->getGudangOptions();
        $page_data['barang_list']     = $this->md_acc_inventory->getBarangOptions();
        $page_data['divisi_list']     = $this->md_acc_core->getDivisiList(true);
        $page_data['office_transfers']= $this->md_acc_transfer->getAvailableOfficeTransfers();
        $page_data['default_dari']    = date('Y-01-01');
        $page_data['default_sampai']  = date('Y-12-31');

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $rows = $this->md_acc_transfer->getList([
            'tgl_dari'   => $this->input->get_post('tgl_dari', true),
            'tgl_sampai' => $this->input->get_post('tgl_sampai', true),
            'id_gudang'  => $this->input->get_post('id_gudang', true),
        ]);
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_pull_office($idPs = 0)
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_transfer->getOfficeTransferDetail((int) $idPs);
        if (!$res) {
            ajaxReturnDie('error', 'Data Pengiriman Stok Office tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $res);
    }

    public function ajax_detail($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_transfer->getById((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Dokumen pemindahan barang tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $bIds   = (array) $this->input->post('line_id_barang');
        $batchs = (array) $this->input->post('line_no_batch');
        $qtys   = (array) $this->input->post('line_qty');
        $kets   = (array) $this->input->post('line_keterangan');

        $lines = [];
        foreach ($bIds as $idx => $bid) {
            $lines[] = [
                'id_barang'  => (int) $bid,
                'no_batch'   => trim((string) ($batchs[$idx] ?? '')),
                'qty'        => (float) ($qtys[$idx] ?? 0),
                'keterangan' => trim((string) ($kets[$idx] ?? '')),
            ];
        }

        $res = $this->md_acc_transfer->postTransfer([
            'id'                 => (int) $this->input->post('id', true),
            'no_pemindahan'      => trim((string) $this->input->post('no_pemindahan', true)),
            'tgl_pemindahan'     => trim((string) $this->input->post('tgl_pemindahan', true)),
            'id_pengiriman_stok' => (int) $this->input->post('id_pengiriman_stok', true),
            'id_gudang_asal'     => (int) $this->input->post('id_gudang_asal', true),
            'id_gudang_tujuan'   => (int) $this->input->post('id_gudang_tujuan', true),
            'id_divisi'          => (int) $this->input->post('id_divisi', true),
            'keterangan'         => trim((string) $this->input->post('keterangan', true)),
        ], $lines, (int) sessPenggunaId(), $this->acc_engine, $this->inv_val);

        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        $verb = !empty($res['revised']) ? 'Revisi' : 'Posting';
        addlog('Pemindahan Barang', $verb . ' pemindahan ' . $res['no_pemindahan']);
        ajaxReturnDie('success', 'Pemindahan Barang ' . $res['no_pemindahan'] . (!empty($res['revised']) ? ' berhasil direvisi & diposting ulang (' : ' berhasil diposting ke Kartu Stok & Jurnal (') . $res['no_jurnal'] . ').', $res);
    }

    public function ajax_void($id = 0)
    {
        $this->_requireAjaxAccess();
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Void Pemindahan Barang';
        $res    = $this->md_acc_transfer->voidTransfer((int) $id, $reason, (int) sessPenggunaId(), $this->acc_engine, $this->inv_val);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Pemindahan Barang', 'Void ' . $res['no_pemindahan']);
        ajaxReturnDie('success', 'Pemindahan Barang ' . $res['no_pemindahan'] . ' berhasil di-VOID.', true);
    }
}
