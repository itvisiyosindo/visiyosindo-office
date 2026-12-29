<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_penyesuaian_stok
 * Penyesuaian Persediaan & Posting Selisih Stock Opname ke Jurnal Double-Entry
 */
class Acc_penyesuaian_stok extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_inventory', 'md_acc_inventory');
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
        if (!empty($this->md_acc_inventory->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Penyesuaian Stok: ' . htmlspecialchars($this->md_acc_inventory->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']          = 'accounting';
        $page_data['page_name']       = 'acc_core/v_penyesuaian_stok';
        $page_data['page_title']      = 'Penyesuaian Persediaan & Opname';
        $page_data['page_desc']       = 'Penyesuaian Nilai & Qty Stok (Surplus, Rusak/Expired, Selisih Stock Opname) + Auto-Jurnal';
        $page_data['gudang_list']     = $this->md_acc_inventory->getGudangOptions();
        $page_data['barang_list']     = $this->md_acc_inventory->getBarangOptions();
        $page_data['coa_options']     = $this->md_acc_core->getCoaPostingOptions();
        $page_data['opname_list']     = $this->md_acc_inventory->getStockOpnameList();
        $page_data['default_coa']     = $this->acc_engine->getDefaultCoaId('coa_selisih_stok');
        $page_data['default_dari']    = date('Y-m-01');
        $page_data['default_sampai']  = date('Y-m-t');

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $rows = $this->md_acc_inventory->getAdjustmentList([
            'tgl_dari'   => $this->input->get_post('tgl_dari', true),
            'tgl_sampai' => $this->input->get_post('tgl_sampai', true),
            'id_gudang'  => $this->input->get_post('id_gudang', true),
            'status'     => $this->input->get_post('status', true),
        ]);
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_get($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_inventory->getAdjustmentById((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Dokumen penyesuaian tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_get_barang_stock()
    {
        $this->_requireAjaxAccess();
        $idBarang = (int) $this->input->get_post('id_barang', true);
        $idGudang = (int) $this->input->get_post('id_gudang', true);
        if ($idBarang <= 0) {
            ajaxReturnDie('error', 'Barang belum dipilih.');
        }
        $pos = $this->md_acc_inventory->getItemLayerPosition($idBarang, $idGudang);
        ajaxReturnDie('success', 'OK', $pos);
    }

    public function ajax_pull_stock_opname($idSo = 0)
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_inventory->getStockOpnameItems((int) $idSo);
        if (!$res) {
            ajaxReturnDie('error', 'Data Stock Opname tidak ditemukan.');
        }
        $lines = [];
        foreach ($res['items'] as $it) {
            $sys   = (float) ($it->stok_office ?? 0);
            $fisik = (float) ($it->stok_gudang ?? $sys);
            if (abs($fisik - $sys) < 0.0001) {
                continue;
            }
            $pos = $this->md_acc_inventory->getItemLayerPosition((int) $it->id_barang, (int) $res['so']->id_gudang);
            $lines[] = [
                'id_barang'     => (int) $it->id_barang,
                'kode_barang'   => $it->kode_barang,
                'nama_barang'   => $it->nama_barang,
                'qty_sistem'    => $pos['qty_sistem'] > 0 ? $pos['qty_sistem'] : $sys,
                'qty_fisik'     => $fisik,
                'unit_cost_idr' => $pos['unit_cost_idr'] > 0 ? $pos['unit_cost_idr'] : (float) $it->est_cost,
                'keterangan'    => 'Selisih Opname ' . $res['so']->kode,
            ];
        }
        ajaxReturnDie('success', 'OK', ['so' => $res['so'], 'lines' => $lines]);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $tglRaw    = trim((string) $this->input->post('tgl_adjustment', true));
        $tgl       = $tglRaw ? date('Y-m-d', strtotime($tglRaw)) : date('Y-m-d');
        $idGudang  = (int) $this->input->post('id_gudang', true);
        $tipe      = strtoupper(trim((string) $this->input->post('tipe_adjustment', true)));
        $idSoRef   = (int) $this->input->post('id_so_ref', true);
        $idCoaLaw  = (int) $this->input->post('id_coa_lawan', true);
        $ket       = trim((string) $this->input->post('keterangan', true));

        $barangIds = (array) $this->input->post('line_id_barang');
        $qtySiss   = (array) $this->input->post('line_qty_sistem');
        $qtyFisiks = (array) $this->input->post('line_qty_fisik');
        $costs     = (array) $this->input->post('line_unit_cost');
        $lineKets  = (array) $this->input->post('line_keterangan');

        $lines = [];
        foreach ($barangIds as $idx => $bid) {
            $idBarang = (int) $bid;
            if ($idBarang <= 0) {
                continue;
            }
            $lines[] = [
                'id_barang'     => $idBarang,
                'qty_sistem'    => (float) ($qtySiss[$idx] ?? 0),
                'qty_fisik'     => (float) ($qtyFisiks[$idx] ?? 0),
                'unit_cost_idr' => (float) str_replace(',', '', (string) ($costs[$idx] ?? 0)),
                'keterangan'    => trim((string) ($lineKets[$idx] ?? '')),
            ];
        }

        $res = $this->inv_val->postStockAdjustment([
            'id'              => (int) $this->input->post('id', true),
            'tgl_adjustment'  => $tgl,
            'id_gudang'       => $idGudang,
            'tipe_adjustment' => $tipe ?: 'OPNAME',
            'id_so_ref'       => $idSoRef > 0 ? $idSoRef : null,
            'id_coa_lawan'    => $idCoaLaw > 0 ? $idCoaLaw : null,
            'keterangan'      => $ket,
            'created_by'      => (int) sessPenggunaId(),
        ], $lines);

        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }

        $verb = !empty($res['revised']) ? 'Revisi' : 'Posting';
        addlog('Penyesuaian Persediaan', $verb . ' penyesuaian stok ' . $res['no_adjustment']);
        ajaxReturnDie('success', 'Penyesuaian stok ' . $res['no_adjustment'] . (!empty($res['revised']) ? ' berhasil direvisi & diposting ulang.' : ' berhasil diposting.'), $res);
    }

    public function ajax_void($id = 0)
    {
        $this->_requireAjaxAccess();
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Dibatalkan oleh user Accounting';
        $res    = $this->inv_val->voidStockAdjustment((int) $id, $reason);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Penyesuaian Stok', 'Void dokumen ' . $res['no_adjustment'] . ' (' . $reason . ')');
        ajaxReturnDie('success', 'Dokumen ' . $res['no_adjustment'] . ' berhasil di-VOID beserta jurnal baliknya.', true);
    }
}
