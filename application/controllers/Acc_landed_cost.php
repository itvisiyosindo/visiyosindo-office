<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_landed_cost
 * Alokasi Landed Cost & PIB Impor (Bea Masuk, PPN Impor, PPh 22 Impor, Forwarder & Freight)
 * sinkron langsung dengan Tracking Import (`tracking_import` & `tracking_import_steps` tahap 10)
 * serta `acc_stok_layer` (Inventory Valuation).
 */
class Acc_landed_cost extends CI_Controller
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
            show_error('Gagal inisialisasi tabel Landed Cost: ' . htmlspecialchars($this->md_acc_purchase->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']          = 'accounting';
        $page_data['page_name']       = 'acc_core/v_landed_cost';
        $page_data['page_title']      = 'Landed Cost & PIB Impor';
        $page_data['page_desc']       = 'Alokasi Bea Masuk, Forwarder, Freight & Asuransi dari Tracking Import ke HPP Persediaan + PPN/PPh22 Impor';
        $page_data['import_list']     = $this->md_acc_purchase->getTrackingImportList();
        $page_data['penerimaan_list'] = $this->md_acc_purchase->getRecentPenerimaanForLanded();
        $page_data['kas_bank_coas']   = $this->md_acc_core->getCoaPostingOptions('KAS_BANK');
        $page_data['kredit_coas']     = $this->md_acc_core->getCoaPostingOptions();
        $page_data['default_dari']    = date('Y-01-01');
        $page_data['default_sampai']  = date('Y-12-31');

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $rows = $this->md_acc_purchase->getLandedCostList([
            'tgl_dari'   => $this->input->get_post('tgl_dari', true),
            'tgl_sampai' => $this->input->get_post('tgl_sampai', true),
        ]);
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_get_import_detail($idImport = 0)
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_purchase->getTrackingImportDetailForLanded((int) $idImport);
        if (!$res) {
            ajaxReturnDie('error', 'Data Tracking Import tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $res);
    }

    public function ajax_get_penerimaan_layers($idPenerimaan = 0)
    {
        $this->_requireAjaxAccess();
        $layers = $this->md_acc_purchase->getStockLayersByPenerimaan((int) $idPenerimaan);
        ajaxReturnDie('success', 'OK', $layers);
    }

    public function ajax_detail($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_purchase->getLandedCostById((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Dokumen Landed Cost tidak ditemukan.');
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
            'id'                      => (int) $this->input->post('id', true),
            'tgl_transaksi'           => trim((string) $this->input->post('tgl_transaksi', true)),
            'id_import'               => (int) $this->input->post('id_import', true),
            'kode_import'             => trim((string) $this->input->post('kode_import', true)),
            'no_pib'                  => trim((string) $this->input->post('no_pib', true)),
            'no_bl_awb'               => trim((string) $this->input->post('no_bl_awb', true)),
            'nama_forwarder'          => trim((string) $this->input->post('nama_forwarder', true)),
            'id_penerimaan_barang'    => (int) $this->input->post('id_penerimaan_barang', true),
            'metode_alokasi'          => trim((string) $this->input->post('metode_alokasi', true)),
            'bea_masuk_idr'           => (float) str_replace(',', '', (string) $this->input->post('bea_masuk_idr', true)),
            'biaya_forwarder_idr'     => (float) str_replace(',', '', (string) $this->input->post('biaya_forwarder_idr', true)),
            'biaya_freight_idr'       => (float) str_replace(',', '', (string) $this->input->post('biaya_freight_idr', true)),
            'biaya_asuransi_idr'      => (float) str_replace(',', '', (string) $this->input->post('biaya_asuransi_idr', true)),
            'biaya_lain_idr'          => (float) str_replace(',', '', (string) $this->input->post('biaya_lain_idr', true)),
            'ppn_impor_idr'           => (float) str_replace(',', '', (string) $this->input->post('ppn_impor_idr', true)),
            'pph22_impor_idr'         => (float) str_replace(',', '', (string) $this->input->post('pph22_impor_idr', true)),
            'id_coa_kredit_pajak'     => (int) $this->input->post('id_coa_kredit_pajak', true),
            'id_coa_kredit_forwarder' => (int) $this->input->post('id_coa_kredit_forwarder', true),
            'catatan'                 => trim((string) $this->input->post('catatan', true)),
        ];
        $layerIds = (array) $this->input->post('layer_ids');

        $res = $this->md_acc_purchase->postLandedCost($header, $layerIds, (int) sessPenggunaId(), $this->acc_engine, $this->inv_val);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        $verb = !empty($res['revised']) ? 'Revisi Landed Cost Impor' : 'Posting Landed Cost Impor';
        addlog($verb, 'Landed Cost ' . $res['no_dokumen']);
        ajaxReturnDie('success', 'Landed Cost ' . $res['no_dokumen'] . (!empty($res['revised']) ? ' berhasil direvisi & diposting ulang ke jurnal ' : ' berhasil dialokasikan & diposting ke jurnal ') . $res['no_jurnal'] . '.', $res);
    }

    public function ajax_void($id = 0)
    {
        $this->_requireAjaxAccess();
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Void Landed Cost';
        $res    = $this->md_acc_purchase->voidLandedCost((int) $id, $reason, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Landed Cost', 'Void ' . $res['no_dokumen']);
        ajaxReturnDie('success', 'Landed Cost ' . $res['no_dokumen'] . ' berhasil di-VOID.', true);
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
