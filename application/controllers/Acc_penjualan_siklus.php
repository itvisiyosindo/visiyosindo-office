<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_penjualan_siklus
 * Siklus Penjualan Lengkap Accurate Online:
 * Penawaran Penjualan (SQ), Pesanan Penjualan (SO - Sync PO Masuk),
 * Pengiriman Pesanan (DO/SJ - Sync Pengeluaran Barang + Auto-Jurnal Barang Terkirim),
 * Tukar Faktur, Komisi Penjual (+ Auto-Jurnal), & Klaim Pelanggan.
 */
class Acc_penjualan_siklus extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_sales', 'md_acc_sales');
        $this->load->model('Md_acc_inventory', 'md_acc_inventory');
        $this->load->model('Md_acc_sales_cycle', 'md_sales_cycle');
        $this->load->library('Accounting_engine', null, 'acc_engine');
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
        if (!in_array($tab, ['penawaran', 'pesanan', 'pengiriman', 'tukar_faktur', 'komisi', 'klaim'], true)) {
            $tab = 'penawaran';
        }
        $page_data['switch']         = 'accounting';
        $page_data['page_name']      = 'acc_core/v_penjualan_siklus';
        $page_data['page_title']     = 'Siklus Penjualan (SQ / SO / DO / Tukar Faktur / Komisi / Klaim)';
        $page_data['page_desc']      = 'Penawaran, Pesanan Penjualan, Pengiriman Pesanan, Tukar Faktur RS, Komisi Sales & Klaim Pelanggan';
        $page_data['active_tab']     = $tab;
        $page_data['customers']      = $this->md_acc_sales->getCustomerOptions();
        $page_data['marketing_list'] = $this->md_acc_sales->getMarketingOptions();
        $page_data['barang_list']    = $this->md_acc_inventory->getBarangOptions();
        $page_data['divisi_list']    = $this->md_acc_core->getDivisiList(true);
        $page_data['coa_options']    = $this->md_acc_core->getCoaPostingOptions();
        $page_data['default_dari']   = date('Y-01-01');
        $page_data['default_sampai'] = date('Y-12-31');
        $this->load->view('index', $page_data);
    }

    public function ajax_data()
    {
        $this->_requireAjaxAccess();
        $tab    = strtolower(trim((string) $this->input->get_post('tab', true))) ?: 'penawaran';
        $dari   = trim((string) $this->input->get_post('tgl_dari', true));
        $sampai = trim((string) $this->input->get_post('tgl_sampai', true));
        switch ($tab) {
            case 'penawaran':
                ajaxReturnDie('success', 'OK', $this->md_sales_cycle->getPenawaranList($dari, $sampai));
                break;
            case 'pesanan':
                ajaxReturnDie('success', 'OK', $this->md_sales_cycle->getPesananJualList($dari, $sampai));
                break;
            case 'pengiriman':
                ajaxReturnDie('success', 'OK', $this->md_sales_cycle->getPengirimanJualList($dari, $sampai));
                break;
            case 'tukar_faktur':
                ajaxReturnDie('success', 'OK', $this->md_sales_cycle->getTukarFakturList());
                break;
            case 'komisi':
                ajaxReturnDie('success', 'OK', [
                    'preview' => $this->md_sales_cycle->previewKomisi($dari ?: date('Y-m-01'), $sampai ?: date('Y-m-d')),
                    'history' => $this->md_sales_cycle->getKomisiHistory(),
                ]);
                break;
            case 'klaim':
                ajaxReturnDie('success', 'OK', $this->md_sales_cycle->getKlaimPelangganList());
                break;
            default:
                ajaxReturnDie('error', 'Tab tidak valid.');
        }
    }

    public function ajax_open_invoices()
    {
        $this->_requireAjaxAccess();
        $raw = trim((string) $this->input->get_post('id_customer', true));
        if ($raw !== '' && !ctype_digit($raw)) {
            ajaxReturnDie('success', 'OK', []);
        }
        $idCust = (int) $raw;
        ajaxReturnDie('success', 'OK', $this->md_sales_cycle->getOpenInvoicesForTukar($idCust));
    }

    public function ajax_detail_penawaran($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_sales_cycle->getPenawaranById((int) $id);
        if (!$row) ajaxReturnDie('error', 'Penawaran tidak ditemukan.');
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_detail_tukar_faktur($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_sales_cycle->getTukarFakturById((int) $id);
        if (!$row) ajaxReturnDie('error', 'Tukar faktur tidak ditemukan.');
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_save_penawaran()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        $bIds = (array) $this->input->post('line_id_barang');
        $nms  = (array) $this->input->post('line_nama_item');
        $qtys = (array) $this->input->post('line_qty');
        $sats = (array) $this->input->post('line_satuan');
        $hrgs = (array) $this->input->post('line_harga');
        $dscs = (array) $this->input->post('line_diskon');
        $items = [];
        foreach ($nms as $i => $nm) {
            $items[] = [
                'id_barang'    => (int) ($bIds[$i] ?? 0),
                'nama_item'    => $nm,
                'qty'          => (float) ($qtys[$i] ?? 0),
                'satuan'       => $sats[$i] ?? 'Unit',
                'harga_satuan' => (float) str_replace(',', '', (string) ($hrgs[$i] ?? 0)),
                'diskon_idr'   => (float) str_replace(',', '', (string) ($dscs[$i] ?? 0)),
            ];
        }
        $post = $this->input->post(null, true) ?: [];
        $post['id_customer'] = $this->md_acc_sales->resolveCustomerId($post['id_customer'] ?? 0);
        $res = $this->md_sales_cycle->savePenawaran($post, $items, (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan penawaran.');
        addlog('Penawaran Penjualan', 'Simpan SQ ' . ($res['no_penawaran'] ?? ''));
        ajaxReturnDie('success', 'Penawaran ' . ($res['no_penawaran'] ?? '') . ' berhasil disimpan.', $res);
    }

    public function ajax_post_do($idPb = 0)
    {
        $this->_requireAjaxAccess();
        $res = $this->md_sales_cycle->postDoBarangTerkirim((int) $idPb, (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal jurnal pengiriman.');
        addlog('Jurnal Pengiriman Pesanan', 'DO #' . $idPb . ' -> ' . ($res['no_jurnal'] ?? ''));
        ajaxReturnDie('success', 'Jurnal Barang Terkirim diposting (' . ($res['no_jurnal'] ?? '') . ').', $res);
    }

    public function ajax_save_tukar_faktur()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        $invIds = (array) $this->input->post('invoice_ids');
        $post = $this->input->post(null, true) ?: [];
        $post['id_customer'] = $this->md_acc_sales->resolveCustomerId($post['id_customer'] ?? 0);
        $res = $this->md_sales_cycle->saveTukarFaktur($post, $invIds, (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan tukar faktur.');
        addlog('Tukar Faktur', 'Simpan ' . ($res['no_tukar_faktur'] ?? ''));
        ajaxReturnDie('success', 'Tanda Terima Tukar Faktur ' . ($res['no_tukar_faktur'] ?? '') . ' berhasil disimpan.', $res);
    }

    public function ajax_post_komisi()
    {
        $this->_requireAjaxAccess();
        $res = $this->md_sales_cycle->postKomisi($this->input->post(null, true) ?: [], (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal posting komisi.');
        addlog('Komisi Penjual', 'Posting komisi ' . ($res['no_dokumen'] ?? '') . ' -> ' . ($res['no_jurnal'] ?? ''));
        ajaxReturnDie('success', 'Komisi berhasil diposting (' . ($res['no_jurnal'] ?? '') . ').', $res);
    }

    public function ajax_save_klaim()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        $post = $this->input->post(null, true) ?: [];
        $post['id_customer'] = $this->md_acc_sales->resolveCustomerId($post['id_customer'] ?? 0);
        $res = $this->md_sales_cycle->saveKlaimPelanggan($post, (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan klaim.');
        addlog('Klaim Pelanggan', 'Simpan klaim #' . ($res['id'] ?? ''));
        ajaxReturnDie('success', 'Data klaim pelanggan berhasil disimpan.', $res);
    }
}
