<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_uang_muka
 * Modul Uang Muka (Down Payment / DP) Penjualan & Pembelian + Alokasi ke Faktur + Selisih Kurs Otomatis.
 */
class Acc_uang_muka extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_advance', 'md_acc_advance');
        $this->load->model('Md_acc_sales', 'md_acc_sales');
        $this->load->model('Md_acc_purchase', 'md_acc_purchase');
        $this->load->library('Accounting_engine', null, 'acc_engine');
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
        if (!empty($this->md_acc_advance->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Uang Muka: ' . htmlspecialchars($this->md_acc_advance->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $rawTipe = strtoupper(trim((string) $this->input->get('tipe', true)));
        $tipe = in_array($rawTipe, ['PENJUALAN', 'PEMBELIAN', 'KASBON'], true) ? $rawTipe : 'PENJUALAN';
        $allCoa = $this->md_acc_core->getCoaPostingOptions();
        $kasBankCoa = array_values(array_filter($allCoa, function ($c) {
            return strtoupper((string) ($c->tipe_akun ?? '')) === 'KAS_BANK' || strpos((string) $c->kode_akun, '1-11') === 0;
        }));
        $employees = [];
        $qEmp = @$this->db->query("SHOW TABLES LIKE 'pengguna'");
        if ($qEmp && $qEmp->num_rows() > 0) {
            $employees = $this->db->select('pengguna_id AS id, nama')->where('status', 1)->order_by('nama', 'ASC')->get('pengguna')->result();
        }

        $page_data['switch']         = 'accounting';
        $page_data['page_name']      = 'acc_core/v_uang_muka';
        $page_data['page_title']     = 'Uang Muka (DP) & Kasbon Karyawan';
        $page_data['page_desc']      = 'Pencatatan DP Customer, DP Pemasok & Kasbon Karyawan (IDR/Valas), Alokasi Faktur, LPJ Kasbon & Selisih Kurs Otomatis';
        $page_data['active_tipe']    = $tipe;
        $page_data['kas_bank_coas']  = $kasBankCoa ?: $allCoa;
        $page_data['coa_options']    = $allCoa;
        $page_data['customers']      = $this->md_acc_sales->getCustomerOptions();
        $page_data['suppliers']      = $this->md_acc_purchase->getUnifiedSuppliers();
        $page_data['employees']      = $employees;
        $page_data['currencies']     = $this->md_acc_core->getMataUangList();
        $page_data['default_dari']   = date('Y-01-01');
        $page_data['default_sampai'] = date('Y-m-d');

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $rawTipe = strtoupper(trim((string) $this->input->get_post('tipe', true)));
        $tipe = in_array($rawTipe, ['PENJUALAN', 'PEMBELIAN', 'KASBON'], true) ? $rawTipe : 'PENJUALAN';
        $rows = $this->md_acc_advance->getList($tipe, [
            'tgl_dari'   => trim((string) $this->input->get_post('tgl_dari', true)),
            'tgl_sampai' => trim((string) $this->input->get_post('tgl_sampai', true)),
        ]);
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_detail($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_advance->getDetail((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Data uang muka tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_open_docs($id = 0)
    {
        $this->_requireAjaxAccess();
        $docs = $this->md_acc_advance->getOpenDocumentsForApply((int) $id);
        ajaxReturnDie('success', 'OK', $docs);
    }

    public function ajax_post()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $rawTipe   = strtoupper(trim((string) $this->input->post('tipe', true)));
        $tipe      = in_array($rawTipe, ['PENJUALAN', 'PEMBELIAN', 'KASBON'], true) ? $rawTipe : 'PENJUALAN';
        $kontakRaw = trim((string) $this->input->post('kontak_key', true));
        $sumber    = $tipe === 'PENJUALAN' ? 'CUSTOMER' : ($tipe === 'KASBON' ? 'KARYAWAN' : 'PEMASOK_UTAMA');
        $idKontak  = 0;
        if ($tipe === 'PEMBELIAN' && strpos($kontakRaw, '|') !== false) {
            list($sumber, $idStr) = explode('|', $kontakRaw, 2);
            $idKontak = (int) $idStr;
        } elseif ($tipe === 'PENJUALAN') {
            $idKontak = $this->md_acc_sales->resolveCustomerId($kontakRaw);
        } else {
            $idKontak = (int) $kontakRaw;
        }

        $res = $this->md_acc_advance->postAdvance([
            'id'               => (int) $this->input->post('id', true),
            'tipe'             => $tipe,
            'tgl_transaksi'    => trim((string) $this->input->post('tgl_transaksi', true)),
            'sumber_kontak'    => $sumber,
            'id_kontak'        => $idKontak,
            'nama_kontak'      => trim((string) $this->input->post('nama_kontak', true)),
            'id_coa_kas_bank'  => (int) $this->input->post('id_coa_kas_bank', true),
            'id_coa_uang_muka' => (int) $this->input->post('id_coa_uang_muka', true),
            'currency_code'    => trim((string) $this->input->post('currency_code', true)) ?: 'IDR',
            'kurs'             => (float) str_replace(',', '', (string) $this->input->post('kurs', true)),
            'is_kena_ppn'      => $this->input->post('is_kena_ppn', true) === '1' ? 1 : 0,
            'nominal_orig'     => (float) str_replace(',', '', (string) $this->input->post('nominal_orig', true)),
            'no_referensi'     => trim((string) $this->input->post('no_referensi', true)),
            'catatan'          => trim((string) $this->input->post('catatan', true)),
        ], (int) sessPenggunaId(), $this->acc_engine);

        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        $verb = !empty($res['revised']) ? 'Revisi Uang Muka' : 'Posting Uang Muka';
        addlog($verb, $res['no_dokumen'] . ' (' . $res['no_jurnal'] . ')');
        ajaxReturnDie('success', 'Uang Muka ' . $res['no_dokumen'] . (!empty($res['revised']) ? ' berhasil direvisi (' : ' berhasil diposting (') . $res['no_jurnal'] . ').', $res);
    }

    public function ajax_apply()
    {
        $this->_requireAjaxAccess();
        $idDp = (int) $this->input->post('id_uang_muka', true);
        $idDk = (int) $this->input->post('id_dokumen', true);
        $nom  = (float) str_replace(',', '', (string) $this->input->post('nominal_pakai_orig', true));
        $tgl  = trim((string) $this->input->post('tgl_alokasi', true)) ?: date('Y-m-d');

        $res = $this->md_acc_advance->applyAdvanceToDocument($idDp, $idDk, $nom, $tgl, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Alokasi Uang Muka', "Alokasi DP #{$idDp} -> Dok #{$idDk} (" . $res['no_jurnal'] . ')');
        ajaxReturnDie('success', 'Uang muka berhasil dialokasikan ke faktur (' . $res['no_jurnal'] . ').', $res);
    }

    public function ajax_void_allocation()
    {
        $this->_requireAjaxAccess();
        $idAl   = (int) $this->input->post('id', true);
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Alokasi dibatalkan user';
        $res    = $this->md_acc_advance->voidAllocation($idAl, $reason, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Alokasi Uang Muka', "Void Alokasi #{$idAl}: {$reason}");
        ajaxReturnDie('success', 'Alokasi uang muka berhasil dibatalkan.', true);
    }

    public function ajax_settle_kasbon()
    {
        $this->_requireAjaxAccess();
        $idKb      = (int) $this->input->post('id_uang_muka', true);
        $tgl       = trim((string) $this->input->post('tgl_settle', true)) ?: date('Y-m-d');
        $coaKas    = (int) $this->input->post('id_coa_kas_selisih', true);
        $linesJson = (string) $this->input->post('lines_json', false);
        $lines     = json_decode($linesJson, true) ?: [];

        $res = $this->md_acc_advance->settleKasbon($idKb, $lines, $tgl, $coaKas, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Pertanggungjawaban Kasbon', "LPJ Kasbon #{$idKb} ({$res['no_jurnal']})");
        ajaxReturnDie('success', 'Pertanggungjawaban kasbon berhasil diposting (' . $res['no_jurnal'] . ').', $res);
    }

    public function ajax_void()
    {
        $this->_requireAjaxAccess();
        $idDp   = (int) $this->input->post('id', true);
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Dibatalkan oleh user';
        $res    = $this->md_acc_advance->voidAdvance($idDp, $reason, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Uang Muka', "Void DP #{$idDp}: {$reason}");
        ajaxReturnDie('success', 'Uang muka berhasil di-VOID beserta jurnal pembaliknya.', true);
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

    public function print_kwitansi($id = 0)
    {
        $this->_requirePageAccess();
        $this->load->helper('terbilang');
        $dp = $this->md_acc_advance->getById((int) $id);
        if (!$dp || $dp->tipe !== 'PENJUALAN') {
            show_404();
            return;
        }
        $curr    = strtoupper((string) ($dp->currency_code ?: 'IDR'));
        $nom     = (float) $dp->nominal_orig;
        $defMode = ($curr === 'IDR' && $nom >= 5000000) ? 'ttd_cap_materai' : 'ttd_cap';
        $mode    = strtolower(trim((string) $this->input->get('mode', true))) ?: $defMode;
        if (!in_array($mode, ['ttd_cap_materai', 'ttd_cap', 'ttd', 'polos'], true)) {
            $mode = $defMode;
        }
        $defRek = !empty($dp->is_kena_ppn) ? 'ppn' : 'ppn';
        $rekReq = strtolower(trim((string) $this->input->get('rek', true))) ?: $defRek;
        $untuk = 'Pembayaran Uang Muka (DP) Penjualan — ' . $dp->no_dokumen . (!empty($dp->no_referensi) ? (' (Ref: ' . $dp->no_referensi . ')') : '');
        $this->load->view('pages/acc_core/v_print_kwitansi_acc', [
            'pengaturan'   => $this->md_acc_core->getPengaturan(),
            'mode'         => $mode,
            'show_ttd'     => ($mode !== 'polos'),
            'show_cap'     => in_array($mode, ['ttd_cap', 'ttd_cap_materai'], true),
            'show_materai' => ($mode === 'ttd_cap_materai'),
            'show_kop'     => ($this->input->get('kop', true) !== '0'),
            'is_non_ppn'   => ($rekReq === 'non_ppn'),
            'kwt'          => [
                'no_kwitansi'      => 'KWT/' . $dp->no_dokumen,
                'tgl_kwitansi'     => $dp->tgl_transaksi,
                'terima_dari'      => $dp->nama_kontak ?: 'Customer',
                'currency_code'    => $curr,
                'nominal'          => $nom,
                'untuk_pembayaran' => $untuk,
                'catatan'          => (string) ($dp->catatan ?? ''),
                'base_print_url'   => base_url('acc_uang_muka/print_kwitansi/' . (int) $dp->id),
                'back_url'         => '',
                'is_void'          => ($dp->status === 'VOID'),
            ],
        ]);
    }
}
