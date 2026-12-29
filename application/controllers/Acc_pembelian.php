<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_pembelian
 * Faktur Pembelian (AP Bill) sinkron dengan Penerimaan Barang (GRN),
 * Tagihan Ekspedisi, Pemasok Utama, & Master Principal Import (`acc_pemasok`).
 */
class Acc_pembelian extends CI_Controller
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
            show_error('Gagal inisialisasi tabel Pembelian: ' . htmlspecialchars($this->md_acc_purchase->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']           = 'accounting';
        $page_data['page_name']        = 'acc_core/v_pembelian';
        $page_data['page_title']       = 'Faktur Pembelian (AP Bill)';
        $page_data['page_desc']        = 'Sinkronisasi Penerimaan Barang, Tagihan Ekspedisi, Pemasok Lokal/Impor, PPN Masukan & PPh 23/4(2)';
        $page_data['suppliers']        = $this->md_acc_purchase->getUnifiedSuppliers();
        $page_data['penerimaan_list']  = $this->md_acc_purchase->getUnbilledPenerimaanList();
        $page_data['ekspedisi_list']   = $this->md_acc_purchase->getUnbilledTagihanEkspedisiList();
        $page_data['po_supplier_list'] = $this->md_acc_purchase->getAvailablePoSupplierList();
        $page_data['barang_list']      = $this->md_acc_inventory->getBarangOptions();
        $page_data['gudang_list']      = $this->md_acc_inventory->getGudangOptions();
        $page_data['divisi_list']      = $this->md_acc_core->getDivisiList(true);
        $page_data['coa_options']      = $this->md_acc_core->getCoaPostingOptions();
        $page_data['currencies']       = $this->md_acc_core->getMataUangList(true);
        $page_data['pengaturan']       = $this->md_acc_core->getPengaturan();
        $page_data['default_dari']     = date('Y-01-01');
        $page_data['default_sampai']   = date('Y-12-31');

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $filters = [
            'tgl_dari'       => $this->input->get_post('tgl_dari', true),
            'tgl_sampai'     => $this->input->get_post('tgl_sampai', true),
            'status_posting' => $this->input->get_post('status_posting', true),
            'status_bayar'   => $this->input->get_post('status_bayar', true),
            'keyword'        => $this->input->get_post('keyword', true),
        ];
        ajaxReturnDie('success', 'OK', [
            'rows'  => $this->md_acc_purchase->getBillList($filters),
            'stats' => $this->md_acc_purchase->getBillStats($filters),
        ]);
    }

    public function ajax_detail($id = 0)
    {
        $this->_requireAjaxAccess();
        $bill = $this->md_acc_purchase->getBillFull((int) $id);
        if (!$bill) {
            ajaxReturnDie('error', 'Faktur pembelian tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $bill);
    }

    public function ajax_get_penerimaan_detail($idPenerimaan = 0)
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_purchase->getPenerimaanDetailForBill((int) $idPenerimaan);
        if (!$res) {
            ajaxReturnDie('error', 'Penerimaan barang tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $res);
    }

    public function ajax_get_tagihan_ekspedisi_detail($idTagihan = 0)
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_purchase->getTagihanEkspedisiForBill((int) $idTagihan);
        if (!$res) {
            ajaxReturnDie('error', 'Tagihan ekspedisi tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $res);
    }

    public function ajax_get_po_supplier_detail($idPo = 0)
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_purchase->getPoSupplierDetailForBill((int) $idPo);
        if (!$res) {
            ajaxReturnDie('error', 'PO Supplier tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $res);
    }

    public function ajax_save_supplier_tax()
    {
        $this->_requireAjaxAccess();
        $sumber = trim((string) $this->input->post('sumber_pemasok', true));
        $id     = (int) $this->input->post('id_pemasok', true);
        $ok     = $this->md_acc_purchase->updateSupplierTax($sumber, $id, [
            'npwp_16'          => $this->input->post('npwp_16', true),
            'nitku_22'         => $this->input->post('nitku_22', true),
            'is_impor'         => $this->input->post('is_impor', true) === '1' ? 1 : 0,
            'default_currency' => $this->input->post('default_currency', true),
            'termin_hari'      => (int) $this->input->post('termin_hari', true),
        ]);
        if (!$ok) {
            ajaxReturnDie('error', 'Pemasok tidak dapat diperbarui (hanya supplier master atau principal).');
        }
        addlog('Update Pajak Pemasok', 'Memperbarui NPWP/NITKU pemasok #' . $id);
        ajaxReturnDie('success', 'Identitas pajak & termin pemasok berhasil diperbarui.', true);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        $postNow = $this->input->post('post_now', true) === '1';

        $supKey   = trim((string) $this->input->post('supplier_key', true));
        $sumber   = trim((string) $this->input->post('sumber_pemasok', true)) ?: 'MANUAL';
        $idSup    = (int) $this->input->post('id_pemasok', true);
        $namaSup  = trim((string) $this->input->post('nama_pemasok', true));

        if ($supKey !== '' && strpos($supKey, ':') !== false) {
            list($sumber, $idStr) = explode(':', $supKey, 2);
            $idSup = (int) $idStr;
        }

        $header = [
            'id'                     => (int) $this->input->post('id', true),
            'no_bill'                => trim((string) $this->input->post('no_bill', true)),
            'no_faktur_supplier'     => trim((string) $this->input->post('no_faktur_supplier', true)),
            'no_faktur_pajak'        => trim((string) $this->input->post('no_faktur_pajak', true)),
            'tgl_bill'               => trim((string) $this->input->post('tgl_bill', true)),
            'tgl_jatuh_tempo'        => trim((string) $this->input->post('tgl_jatuh_tempo', true)),
            'sumber_pemasok'         => $sumber,
            'id_pemasok'             => $idSup,
            'nama_pemasok'           => $namaSup ?: 'Pemasok',
            'npwp_pemasok'           => trim((string) $this->input->post('npwp_pemasok', true)),
            'is_impor'               => $this->input->post('is_impor', true) === '1' ? 1 : 0,
            'id_penerimaan_barang'   => (int) $this->input->post('id_penerimaan_barang', true),
            'id_tagihan_ekspedisi'   => (int) $this->input->post('id_tagihan_ekspedisi', true),
            'id_po_supplier'         => (int) $this->input->post('id_po_supplier', true),
            'id_gudang'              => (int) $this->input->post('id_gudang', true),
            'id_divisi'              => (int) $this->input->post('id_divisi', true),
            'jenis_faktur'           => trim((string) $this->input->post('jenis_faktur', true)) ?: 'REGULER',
            'mode_pajak'             => trim((string) $this->input->post('mode_pajak', true)) ?: ($this->input->post('is_kena_ppn', true) === '1' ? 'PPN_EXCLUDE' : 'NON_PPN'),
            'dp_potong_orig'         => (float) str_replace(',', '', (string) $this->input->post('dp_potong_orig', true)),
            'currency_code'          => trim((string) $this->input->post('currency_code', true)),
            'kurs'                   => (float) str_replace(',', '', (string) $this->input->post('kurs', true)),
            'is_kena_ppn'            => $this->input->post('is_kena_ppn', true) === '1' ? 1 : 0,
            'gunakan_dpp_nilai_lain' => $this->input->post('gunakan_dpp_nilai_lain', true) === '1' ? 1 : 0,
            'tarif_ppn'              => (float) $this->input->post('tarif_ppn', true),
            'pph_jenis'              => trim((string) $this->input->post('pph_jenis', true)),
            'pph_tarif'              => (float) $this->input->post('pph_tarif', true),
            'diskon_orig'            => (float) str_replace(',', '', (string) $this->input->post('diskon_orig', true)),
            'biaya_lain_orig'        => (float) str_replace(',', '', (string) $this->input->post('biaya_lain_orig', true)),
            'catatan'                => trim((string) $this->input->post('catatan', true)),
        ];

        $tipes  = (array) $this->input->post('line_tipe');
        $brgs   = (array) $this->input->post('line_id_barang');
        $dbIds  = (array) $this->input->post('line_id_detail_barang');
        $namas  = (array) $this->input->post('line_nama_item');
        $batchs = (array) $this->input->post('line_no_batch');
        $exps   = (array) $this->input->post('line_exp_date');
        $coas   = (array) $this->input->post('line_id_coa');
        $qtys   = (array) $this->input->post('line_qty');
        $sats   = (array) $this->input->post('line_satuan');
        $hrgs   = (array) $this->input->post('line_harga');
        $discs  = (array) $this->input->post('line_diskon');
        $upds   = (array) $this->input->post('line_update_stok');

        $items = [];
        foreach ($namas as $idx => $nm) {
            $items[] = [
                'tipe_baris'        => $tipes[$idx] ?? 'BARANG',
                'id_barang'         => (int) ($brgs[$idx] ?? 0),
                'id_detail_barang'  => (int) ($dbIds[$idx] ?? 0),
                'nama_item'         => $nm,
                'no_batch'          => $batchs[$idx] ?? '',
                'exp_date'          => $exps[$idx] ?? null,
                'id_coa'            => (int) ($coas[$idx] ?? 0),
                'qty'               => (float) str_replace(',', '', (string) ($qtys[$idx] ?? 0)),
                'satuan'            => $sats[$idx] ?? '',
                'harga_satuan_orig' => (float) str_replace(',', '', (string) ($hrgs[$idx] ?? 0)),
                'diskon_orig'       => (float) str_replace(',', '', (string) ($discs[$idx] ?? 0)),
                'update_stok'       => ((string) ($upds[$idx] ?? '0') === '1') ? 1 : 0,
            ];
        }

        $res = $this->md_acc_purchase->saveBill($header, $items, $postNow, (int) sessPenggunaId(), $this->acc_engine, $this->inv_val);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog($postNow ? 'Posting Faktur Pembelian' : 'Draft Faktur Pembelian', 'Bill ' . $res['no_bill']);
        ajaxReturnDie('success', 'Faktur Pembelian ' . $res['no_bill'] . ' berhasil ' . ($postNow ? 'diposting.' : 'disimpan sebagai DRAFT.'), $res);
    }

    public function ajax_post($id = 0)
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_purchase->postBill((int) $id, (int) sessPenggunaId(), $this->acc_engine, $this->inv_val);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Posting Faktur Pembelian', 'Posting bill ' . $res['no_bill']);
        ajaxReturnDie('success', 'Faktur pembelian berhasil diposting ke jurnal ' . $res['no_jurnal'] . '.', $res);
    }

    public function ajax_void($id = 0)
    {
        $this->_requireAjaxAccess();
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Void Faktur Pembelian';
        $res    = $this->md_acc_purchase->voidBill((int) $id, $reason, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Faktur Pembelian', 'Void bill ' . $res['no_bill']);
        ajaxReturnDie('success', 'Faktur pembelian ' . $res['no_bill'] . ' berhasil di-VOID.', true);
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

    public function print_bill($id = 0)
    {
        $this->_requirePageAccess();
        $bill = $this->md_acc_purchase->getBillFull((int) $id);
        if (!$bill) {
            show_404();
            return;
        }
        $this->load->helper('terbilang');
        $data['bill']       = $bill;
        $data['pengaturan'] = $this->md_acc_core->getPengaturan();
        $this->load->view('pages/acc_core/v_print_pembelian_acc', $data);
    }
}
