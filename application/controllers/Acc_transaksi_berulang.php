<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_transaksi_berulang
 * Template & Eksekusi Transaksi Berulang / Favorit (Sewa, Amortisasi, Beban Rutin Bulanan)
 */
class Acc_transaksi_berulang extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_company', 'md_acc_company');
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
        $page_data['switch']      = 'accounting';
        $page_data['page_name']   = 'acc_core/v_transaksi_berulang';
        $page_data['page_title']  = 'Transaksi Berulang & Favorit';
        $page_data['page_desc']   = 'Template Jurnal & Beban Rutin (Bulanan/Mingguan/Tahunan) dengan 1-Klik Eksekusi Auto-Jurnal';
        $page_data['coa_options'] = $this->md_acc_core->getCoaPostingOptions();
        $page_data['divisi_list'] = $this->md_acc_company->getDivisiList(true);
        $page_data['proyek_list'] = $this->md_acc_company->getProyekList('AKTIF');
        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        ajaxReturnDie('success', 'OK', $this->md_acc_company->getRecurringList());
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        $coas = (array) $this->input->post('line_id_coa');
        $kets = (array) $this->input->post('line_keterangan');
        $drs  = (array) $this->input->post('line_debit');
        $crs  = (array) $this->input->post('line_kredit');
        $lines = [];
        foreach ($coas as $i => $cid) {
            $lines[] = [
                'id_coa'     => (int) $cid,
                'keterangan' => trim((string) ($kets[$i] ?? '')),
                'debit_idr'  => (float) str_replace(',', '', (string) ($drs[$i] ?? 0)),
                'kredit_idr' => (float) str_replace(',', '', (string) ($crs[$i] ?? 0)),
            ];
        }
        $res = $this->md_acc_company->saveRecurring($this->input->post(null, true) ?: [], $lines, (int) sessPenggunaId());
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan template.');
        addlog('Transaksi Berulang', 'Simpan template #' . ($res['id'] ?? ''));
        ajaxReturnDie('success', 'Template transaksi berulang berhasil disimpan.', $res);
    }

    public function ajax_execute($id = 0)
    {
        $this->_requireAjaxAccess();
        $tgl = trim((string) $this->input->post('tgl_eksekusi', true)) ?: date('Y-m-d');
        $res = $this->md_acc_company->executeRecurring((int) $id, $tgl, (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal mengeksekusi transaksi berulang.');
        addlog('Eksekusi Transaksi Berulang', 'Template #' . $id . ' -> ' . ($res['no_jurnal'] ?? ''));
        ajaxReturnDie('success', 'Transaksi berulang berhasil diposting ke jurnal ' . ($res['no_jurnal'] ?? '') . '.', $res);
    }
}
