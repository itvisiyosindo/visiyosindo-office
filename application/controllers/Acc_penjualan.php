<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_penjualan
 * Faktur Penjualan (Invoice) terintegrasi penuh dengan tabel `invoice`, `po_masuk`, `pengeluaran_barang`, & GL
 */
class Acc_penjualan extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_inventory', 'md_acc_inventory');
        $this->load->model('Md_acc_sales', 'md_acc_sales');
        $this->load->library('Accounting_engine', null, 'acc_engine');
        $this->load->helper('terbilang');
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

    private function _renderPage($isProforma = false)
    {
        $this->_requirePageAccess();
        if (!empty($this->md_acc_sales->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Penjualan: ' . htmlspecialchars($this->md_acc_sales->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']           = 'accounting';
        $page_data['page_name']        = 'acc_core/v_penjualan';
        $page_data['is_proforma_menu'] = (bool) $isProforma;
        $page_data['page_title']       = $isProforma ? 'Proforma Invoice' : 'Faktur Penjualan (Invoice)';
        $page_data['page_desc']        = $isProforma
            ? 'Penagihan awal (Non-Omset / Non-Jurnal) dari Pesanan Penjualan sebelum Faktur Penjualan Final terbit'
            : 'Sinkron 100% dengan Modul Invoice, PO Masuk & Pengeluaran Barang Office VYM';
        $page_data['customers']        = $this->md_acc_sales->getCustomerOptions();
        $page_data['marketing_list']   = $this->md_acc_sales->getMarketingOptions();
        $page_data['syarat_list']      = $this->md_acc_sales->getSyaratPembayaranOptions();
        $page_data['pajak_list']       = $this->md_acc_sales->getTarifPajakOptions();
        $page_data['barang_list']      = $this->md_acc_inventory->getBarangOptions();
        $page_data['divisi_list']      = $this->md_acc_core->getDivisiList(true);
        $page_data['currencies']       = $this->md_acc_core->getMataUangList(true);
        $page_data['pengaturan']       = $this->md_acc_core->getPengaturan();
        $page_data['po_list']          = $this->md_acc_sales->getAvailablePoMasuk();
        $page_data['sj_list']          = $this->md_acc_sales->getAvailablePengeluaran();
        $page_data['proforma_list']    = $this->md_acc_sales->getAvailableProforma();
        $page_data['default_dari']     = date('Y-01-01');
        $page_data['default_sampai']   = date('Y-12-31');

        $this->load->view('index', $page_data);
    }

    public function index()
    {
        $this->_renderPage(false);
    }

    public function proforma()
    {
        $this->_renderPage(true);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $filters = [
            'tgl_dari'         => $this->input->get_post('tgl_dari', true),
            'tgl_sampai'       => $this->input->get_post('tgl_sampai', true),
            'status_posting'   => $this->input->get_post('status_posting', true),
            'status_bayar'     => $this->input->get_post('status_bayar', true),
            'jenis_faktur'     => $this->input->get_post('jenis_faktur', true),
            'proforma_status'  => $this->input->get_post('proforma_status', true),
            'exclude_proforma' => $this->input->get_post('exclude_proforma', true) === '1',
            'mode_pajak'       => $this->input->get_post('mode_pajak', true),
            'keyword'          => $this->input->get_post('keyword', true),
        ];
        $rows  = $this->md_acc_sales->getInvoiceList($filters);
        $stats = $this->md_acc_sales->getInvoiceStats($filters);
        ajaxReturnDie('success', 'OK', ['rows' => $rows, 'stats' => $stats]);
    }

    public function ajax_get($id = 0)
    {
        $this->_requireAjaxAccess();
        $inv = $this->md_acc_sales->getInvoiceFull((int) $id);
        if (!$inv) {
            ajaxReturnDie('error', 'Invoice tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $inv);
    }

    public function ajax_pull_po($idPo = 0)
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_sales->getPoMasukDetail((int) $idPo);
        if (!$res) {
            ajaxReturnDie('error', 'PO Masuk tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $res);
    }

    public function ajax_pull_sj($idPb = 0)
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_sales->getPengeluaranDetail((int) $idPb);
        if (!$res) {
            ajaxReturnDie('error', 'Pengeluaran Barang / Surat Jalan tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $res);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();

        $postNow = $this->input->post('post_now', true) === '1';
        $idCust  = $this->md_acc_sales->resolveCustomerId($this->input->post('id_customer', true));
        $header  = [
            'id_invoice'             => (int) $this->input->post('id_invoice', true),
            'id_customer'            => $idCust,
            'id_divisi'              => (int) $this->input->post('id_divisi', true),
            'id_marketing'           => (int) $this->input->post('id_marketing', true),
            'id_syarat_pembayaran'   => (int) $this->input->post('id_syarat_pembayaran', true),
            'id_tarif_pajak'         => (int) $this->input->post('id_tarif_pajak', true),
            'id_po_masuk'            => (int) $this->input->post('id_po_masuk', true),
            'id_pengeluaran_barang'  => (int) $this->input->post('id_pengeluaran_barang', true),
            'id_faktur_induk'        => (int) $this->input->post('id_faktur_induk', true),
            'jenis_faktur'           => trim((string) $this->input->post('jenis_faktur', true)) ?: 'REGULER',
            'mode_pajak'             => trim((string) $this->input->post('mode_pajak', true)) ?: 'PPN_EXCLUDE',
            'dp_potong_dec'          => (float) str_replace(',', '', (string) $this->input->post('dp_potong_dec', true)),
            'default_print_template' => trim((string) $this->input->post('default_print_template', true)),
            'no_invoice'             => trim((string) $this->input->post('no_invoice', true)),
            'tgl_invoice'            => trim((string) $this->input->post('tgl_invoice', true)),
            'tgl_jatuh_tempo'        => trim((string) $this->input->post('tgl_jatuh_tempo', true)),
            'no_po'                  => trim((string) $this->input->post('no_po', true)),
            'currency_code'          => trim((string) $this->input->post('currency_code', true)),
            'kurs'                   => (float) str_replace(',', '', (string) $this->input->post('kurs', true)),
            'ongkir'                 => (float) str_replace(',', '', (string) $this->input->post('ongkir', true)),
            'kode_trx_pajak'         => trim((string) $this->input->post('kode_trx_pajak', true)),
            'catatan'                => trim((string) $this->input->post('catatan', true)),
        ];

        if ($header['id_customer'] <= 0) {
            ajaxReturnDie('error', 'Pelanggan (Customer) wajib dipilih.');
        }

        $bIds  = (array) $this->input->post('line_id_barang');
        $qtys  = (array) $this->input->post('line_qty');
        $hargs = (array) $this->input->post('line_harga');
        $discs = (array) $this->input->post('line_discount');
        $pbs   = (array) $this->input->post('line_id_pb');
        $dbks  = (array) $this->input->post('line_id_dbk');

        $items = [];
        foreach ($bIds as $idx => $bid) {
            $items[] = [
                'id_barang'               => (int) $bid,
                'qty'                     => (float) ($qtys[$idx] ?? 0),
                'harga'                   => (float) str_replace(',', '', (string) ($hargs[$idx] ?? 0)),
                'discount'                => (float) str_replace(',', '', (string) ($discs[$idx] ?? 0)),
                'id_pengeluaran_barang'   => (int) ($pbs[$idx] ?? 0) ?: null,
                'id_detail_barang_keluar' => (int) ($dbks[$idx] ?? 0) ?: null,
            ];
        }

        $installments = null;
        if ($this->input->post('has_cicilan_input', true) === '1') {
            $cTgls = (array) $this->input->post('cicilan_tgl');
            $cNoms = (array) $this->input->post('cicilan_nominal');
            $cKets = (array) $this->input->post('cicilan_ket');
            $installments = [];
            foreach ($cTgls as $ci => $cTgl) {
                $installments[] = [
                    'tgl_jatuh_tempo' => trim((string) $cTgl),
                    'nominal_orig'    => (float) str_replace(',', '', (string) ($cNoms[$ci] ?? 0)),
                    'keterangan'      => trim((string) ($cKets[$ci] ?? '')),
                ];
            }
        }

        $res = $this->md_acc_sales->saveInvoice($header, $items, $postNow, (int) sessPenggunaId(), $this->acc_engine, $installments);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }

        $isRevised = !empty($res['revised']);
        addlog($isRevised ? 'Revisi Invoice' : ($postNow ? 'Posting Invoice' : 'Simpan Draft Invoice'), 'Invoice ' . $res['no_invoice']);
        $msg = $isRevised
            ? ('Invoice ' . $res['no_invoice'] . ' berhasil direvisi' . ($postNow ? ' & diposting ulang ke Buku Besar (jurnal lama otomatis dibuatkan jurnal balik).' : ' & dikembalikan ke DRAFT.'))
            : ('Invoice ' . $res['no_invoice'] . ' berhasil ' . ($postNow ? 'disimpan & diposting ke Buku Besar.' : 'disimpan sebagai DRAFT.'));
        ajaxReturnDie('success', $msg, $res);
    }

    public function ajax_post($id = 0)
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_sales->postExistingInvoice((int) $id, (int) sessPenggunaId(), $this->acc_engine, true);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Posting Invoice', 'Posting invoice #' . $id . ' ke jurnal ' . $res['no_jurnal']);
        ajaxReturnDie('success', 'Invoice berhasil diposting ke jurnal ' . $res['no_jurnal'] . '.', $res);
    }

    public function ajax_void($id = 0)
    {
        $this->_requireAjaxAccess();
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Void oleh Accounting';
        $res    = $this->md_acc_sales->voidInvoice((int) $id, $reason, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Invoice', 'Void invoice ' . $res['no_invoice'] . ' (' . $reason . ')');
        ajaxReturnDie('success', 'Invoice ' . $res['no_invoice'] . ' berhasil di-VOID beserta jurnal baliknya.', true);
    }

    public function ajax_update_customer_tax()
    {
        $this->_requireAjaxAccess();
        $idCust = $this->md_acc_sales->resolveCustomerId($this->input->post('id_customer', true));
        if ($idCust <= 0) {
            ajaxReturnDie('error', 'Customer tidak valid.');
        }
        $this->db->where('id_customer', $idCust)->update('customer', [
            'npwp_16'                => trim((string) $this->input->post('npwp_16', true)) ?: null,
            'nik'                    => trim((string) $this->input->post('nik', true)) ?: null,
            'nitku_22'               => trim((string) $this->input->post('nitku_22', true)) ?: null,
            'kode_trx_pajak_default' => trim((string) $this->input->post('kode_trx_pajak_default', true)) ?: '04',
            'alamat_pajak'           => trim((string) $this->input->post('alamat_pajak', true)) ?: null,
            'termin_hari'            => max(0, (int) $this->input->post('termin_hari', true)),
        ]);
        ajaxReturnDie('success', 'Data pajak & termin customer diperbarui.', ['id_customer' => $idCust]);
    }

    public function ajax_convert_final($id = 0)
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_sales->convertAdvanceToFinalInvoice((int) $id, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Konversi Faktur Final', 'Konversi faktur #' . $id . ' -> ' . $res['no_invoice']);
        ajaxReturnDie('success', 'Draft Faktur Final ' . $res['no_invoice'] . ' berhasil dibuat. Silakan tinjau (tarik Surat Jalan jika ada) lalu Posting.', $res);
    }

    public function print_invoice($id = 0)
    {
        $this->_requirePageAccess();
        $inv = $this->md_acc_sales->getInvoiceFull((int) $id);
        if (!$inv) {
            show_404();
            return;
        }
        $defaultTpl = !empty($inv->default_print_template) ? (string) $inv->default_print_template : (strtoupper((string) ($inv->mode_pajak ?? '')) === 'NON_PPN' ? 'non_ppn_ttd_cap' : 'ppn_ttd_cap');
        $tpl = strtolower(trim((string) $this->input->get('tpl', true))) ?: $defaultTpl;
        $validTpls = [
            'ppn_ttd_cap', 'ppn_ttd', 'ppn_polos',
            'non_ppn_ttd_cap', 'non_ppn_ttd', 'non_ppn_polos',
            'english_ttd_cap', 'english_ttd', 'english_polos',
            'webinar_pajak',
        ];
        if (!in_array($tpl, $validTpls, true)) {
            $tpl = 'ppn_ttd_cap';
        }

        $isEnglish  = strpos($tpl, 'english_') === 0;
        $isWebinar  = ($tpl === 'webinar_pajak');
        $isNonPpn   = strpos($tpl, 'non_ppn_') === 0;
        $showTtd    = (substr($tpl, -6) !== '_polos') && ($this->input->get('ttd', true) !== '0');
        // Semua cetakan faktur non-polos menggunakan Cap + TTD (sesuai SOP Finance)
        $showCap    = $showTtd && ($this->input->get('cap', true) !== '0');
        $showKop    = $this->input->get('kop', true) !== '0';

        $data['inv']        = $inv;
        $data['pengaturan'] = $this->md_acc_core->getPengaturan();
        $data['tpl']        = $tpl;
        $data['is_non_ppn'] = $isNonPpn;
        $data['is_webinar'] = $isWebinar;
        $data['show_batch'] = $this->input->get('batch', true) === '1';
        $data['show_ttd']   = $showTtd;
        $data['show_cap']   = $showCap;
        $data['show_kop']   = $showKop;

        if ($isEnglish) {
            $this->load->view('pages/acc_core/v_print_invoice_en', $data);
            return;
        }
        $this->load->view('pages/acc_core/v_print_invoice_acc', $data);
    }

    public function print_kwitansi($id = 0)
    {
        $this->_requirePageAccess();
        $inv = $this->md_acc_sales->getInvoiceFull((int) $id);
        if (!$inv) {
            show_404();
            return;
        }
        $curr    = strtoupper((string) ($inv->currency_code ?? 'IDR'));
        $nom     = ((float) ($inv->dp_potong_dec ?? 0) > 0 || (int) ($inv->ppn_dipungut_pemungut ?? 0) === 1) ? (float) $inv->piutang_tagih_dec : (float) $inv->grand_total_dec;
        $defMode = ($curr === 'IDR' && $nom >= 5000000) ? 'ttd_cap_materai' : 'ttd_cap';
        $mode    = strtolower(trim((string) $this->input->get('mode', true))) ?: $defMode;
        if (!in_array($mode, ['ttd_cap_materai', 'ttd_cap', 'ttd', 'polos'], true)) {
            $mode = $defMode;
        }
        $defRek = strtoupper((string) ($inv->mode_pajak ?? '')) === 'NON_PPN' ? 'non_ppn' : 'ppn';
        $rekReq = strtolower(trim((string) $this->input->get('rek', true))) ?: $defRek;
        $data['inv']          = $inv;
        $data['pengaturan']   = $this->md_acc_core->getPengaturan();
        $data['mode']         = $mode;
        $data['show_ttd']     = ($mode !== 'polos');
        $data['show_cap']     = in_array($mode, ['ttd_cap', 'ttd_cap_materai'], true);
        $data['show_materai'] = ($mode === 'ttd_cap_materai');
        $data['show_kop']     = $this->input->get('kop', true) !== '0';
        $data['is_non_ppn']   = ($rekReq === 'non_ppn');
        $this->load->view('pages/acc_core/v_print_kwitansi_acc', $data);
    }
}
