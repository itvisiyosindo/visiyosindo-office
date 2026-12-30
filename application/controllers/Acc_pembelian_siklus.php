<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_pembelian_siklus
 * Siklus Pembelian Lengkap Accurate Online:
 * Permintaan Pembelian (PR), Pesanan Pembelian (PO + Sync Office),
 * Penerimaan Barang (GRN Sync + Auto-Jurnal Hutang Belum Ditagih),
 * Harga Pemasok (Vendor Price List), & Klaim Pemasok.
 */
class Acc_pembelian_siklus extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_inventory', 'md_acc_inventory');
        $this->load->model('Md_acc_purchase', 'md_acc_purchase');
        $this->load->model('Md_acc_purchase_cycle', 'md_purch_cycle');
        $this->load->library('Accounting_engine', null, 'acc_engine');
        $this->load->helper('terbilang');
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
        $tab = strtolower(trim((string) $this->input->get('tab', true)));
        if (!in_array($tab, ['permintaan', 'pesanan', 'penerimaan', 'harga_pemasok', 'klaim'], true)) {
            $tab = 'permintaan';
        }
        $page_data['switch']         = 'accounting';
        $page_data['page_name']      = 'acc_core/v_pembelian_siklus';
        $page_data['page_title']     = 'Siklus Pembelian (PR / PO / GRN / Harga & Klaim Pemasok)';
        $page_data['page_desc']      = 'Permintaan Pembelian, Pesanan Pembelian, Penerimaan Barang + Jurnal Hutang Belum Ditagih, Harga & Klaim Pemasok';
        $page_data['active_tab']     = $tab;
        $page_data['suppliers']      = $this->md_acc_purchase->getUnifiedSuppliers();
        $page_data['barang_list']    = $this->md_acc_inventory->getBarangOptions();
        $page_data['gudang_list']    = $this->md_acc_inventory->getGudangOptions();
        $page_data['ship_presets']   = $this->md_purch_cycle->getPoShippingPresets();
        $page_data['divisi_list']    = $this->md_acc_core->getDivisiList(true);
        $page_data['currencies']     = $this->md_acc_core->getMataUangList(true);
        $page_data['default_dari']   = date('Y-01-01');
        $page_data['default_sampai'] = date('Y-12-31');
        $this->load->view('index', $page_data);
    }

    public function ajax_data()
    {
        $this->_requireAjaxAccess();
        $tab    = strtolower(trim((string) $this->input->get_post('tab', true))) ?: 'permintaan';
        $dari   = trim((string) $this->input->get_post('tgl_dari', true));
        $sampai = trim((string) $this->input->get_post('tgl_sampai', true));
        switch ($tab) {
            case 'permintaan':
                ajaxReturnDie('success', 'OK', $this->md_purch_cycle->getPrList($dari, $sampai));
                break;
            case 'pesanan':
                ajaxReturnDie('success', 'OK', $this->md_purch_cycle->getPoList());
                break;
            case 'penerimaan':
                ajaxReturnDie('success', 'OK', $this->md_purch_cycle->getGrnList($dari, $sampai));
                break;
            case 'harga_pemasok':
                ajaxReturnDie('success', 'OK', $this->md_purch_cycle->getHargaPemasokList());
                break;
            case 'klaim':
                ajaxReturnDie('success', 'OK', $this->md_purch_cycle->getKlaimPemasokList());
                break;
            default:
                ajaxReturnDie('error', 'Tab tidak valid.');
        }
    }

    public function ajax_detail_pr($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_purch_cycle->getPrById((int) $id);
        if (!$row) ajaxReturnDie('error', 'PR tidak ditemukan.');
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_detail_po($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_purch_cycle->getPoById((int) $id);
        if (!$row) ajaxReturnDie('error', 'PO tidak ditemukan.');
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_save_pr()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        $bIds = (array) $this->input->post('line_id_barang');
        $nms  = (array) $this->input->post('line_nama_item');
        $qtys = (array) $this->input->post('line_qty');
        $sats = (array) $this->input->post('line_satuan');
        $hrgs = (array) $this->input->post('line_harga');
        $items = [];
        foreach ($nms as $i => $nm) {
            $items[] = [
                'id_barang'      => (int) ($bIds[$i] ?? 0),
                'nama_item'      => $nm,
                'qty'            => (float) ($qtys[$i] ?? 0),
                'satuan'         => $sats[$i] ?? 'Unit',
                'estimasi_harga' => (float) str_replace(',', '', (string) ($hrgs[$i] ?? 0)),
            ];
        }
        $res = $this->md_purch_cycle->savePr($this->input->post(null, true) ?: [], $items, (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan PR.');
        addlog('Permintaan Pembelian', 'Simpan PR ' . ($res['no_pr'] ?? ''));
        ajaxReturnDie('success', 'Permintaan Pembelian ' . ($res['no_pr'] ?? '') . ' berhasil disimpan.', $res);
    }

    public function ajax_save_po()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        $bIds = (array) $this->input->post('line_id_barang');
        $nms  = (array) $this->input->post('line_nama_item');
        $qtys = (array) $this->input->post('line_qty');
        $sats = (array) $this->input->post('line_satuan');
        $hrgs = (array) $this->input->post('line_harga');
        $items = [];
        foreach ($nms as $i => $nm) {
            $items[] = [
                'id_barang'    => (int) ($bIds[$i] ?? 0),
                'nama_item'    => $nm,
                'qty'          => (float) ($qtys[$i] ?? 0),
                'satuan'       => $sats[$i] ?? 'Unit',
                'harga_satuan' => (float) str_replace(',', '', (string) ($hrgs[$i] ?? 0)),
            ];
        }
        $res = $this->md_purch_cycle->savePo($this->input->post(null, true) ?: [], $items, (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan PO.');
        addlog('Pesanan Pembelian', 'Simpan PO ' . ($res['no_po'] ?? ''));
        ajaxReturnDie('success', 'Pesanan Pembelian ' . ($res['no_po'] ?? '') . ' berhasil disimpan.', $res);
    }

    public function ajax_post_grn($idPb = 0)
    {
        $this->_requireAjaxAccess();
        $res = $this->md_purch_cycle->postGrnJurnal((int) $idPb, (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal jurnal GRN.');
        addlog('Jurnal Penerimaan Barang', 'GRN #' . $idPb . ' -> ' . ($res['no_jurnal'] ?? ''));
        ajaxReturnDie('success', 'Jurnal GRN (Persediaan / Hutang Belum Ditagih) diposting (' . ($res['no_jurnal'] ?? '') . ').', $res);
    }

    public function ajax_save_harga_pemasok()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        $res = $this->md_purch_cycle->saveHargaPemasok($this->input->post(null, true) ?: []);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan harga pemasok.');
        ajaxReturnDie('success', 'Harga pemasok berhasil disimpan.', $res);
    }

    public function ajax_save_klaim()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        $res = $this->md_purch_cycle->saveKlaimPemasok($this->input->post(null, true) ?: [], (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan klaim pemasok.');
        addlog('Klaim Pemasok', 'Simpan klaim #' . ($res['id'] ?? ''));
        ajaxReturnDie('success', 'Data klaim pemasok berhasil disimpan.', $res);
    }

    public function print_po($id = 0)
    {
        $this->_requirePageAccess();
        $po = $this->md_purch_cycle->getPoById((int) $id);
        if (!$po) {
            show_404();
            return;
        }
        $showTtd = $this->input->get('ttd', true) !== '0';
        $showCap = $showTtd && ($this->input->get('cap', true) !== '0');
        $showKop = $this->input->get('kop', true) !== '0';
        $langReq = strtolower(trim((string) $this->input->get('lang', true)));
        $curr    = strtoupper((string) ($po->currency_code ?? 'IDR')) ?: 'IDR';
        $autoEn  = ($curr !== 'IDR') || !empty($po->supplier_is_impor);
        $isEn    = ($langReq === 'en') ? true : (($langReq === 'id') ? false : $autoEn);

        $this->load->view('pages/acc_core/v_print_po_acc', [
            'po'         => $po,
            'pengaturan' => $this->md_acc_core->getPengaturan(),
            'show_ttd'   => $showTtd,
            'show_cap'   => $showCap,
            'show_kop'   => $showKop,
            'is_en'      => $isEn,
        ]);
    }
}
