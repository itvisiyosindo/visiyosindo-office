<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_anggaran
 * Anggaran (Budgeting) Bulanan per Akun COA, Cabang, Departemen & Proyek + Analisa Anggaran vs Aktual
 */
class Acc_anggaran extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_company', 'md_acc_company');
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
        $allCoa = $this->md_acc_core->getCoaPostingOptions();
        $lrCoa  = array_values(array_filter($allCoa, function ($c) {
            return strtoupper((string) ($c->kategori_laporan ?? '')) === 'LABA_RUGI';
        }));
        $page_data['switch']          = 'accounting';
        $page_data['page_name']       = 'acc_core/v_anggaran';
        $page_data['page_title']      = 'Anggaran (Budgeting)';
        $page_data['page_desc']       = 'Penyusunan Anggaran Bulanan Jan–Des per Akun Laba/Rugi & Perbandingan Realisasi Aktual GL';
        $page_data['coa_options']     = $lrCoa ?: $allCoa;
        $page_data['divisi_list']     = $this->md_acc_company->getDivisiList(true);
        $page_data['departemen_list'] = $this->md_acc_company->getDepartemenList(true);
        $page_data['proyek_list']     = $this->md_acc_company->getProyekList('AKTIF');
        $page_data['default_tahun']   = (int) date('Y');
        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $tahun = (int) $this->input->get_post('tahun', true);
        ajaxReturnDie('success', 'OK', $this->md_acc_company->getAnggaranList($tahun));
    }

    public function ajax_detail($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_company->getAnggaranDetail((int) $id);
        if (!$row) ajaxReturnDie('error', 'Anggaran tidak ditemukan.');
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        $header = [
            'id'            => (int) $this->input->post('id', true),
            'kode_anggaran' => trim((string) $this->input->post('kode_anggaran', true)),
            'nama_anggaran' => trim((string) $this->input->post('nama_anggaran', true)),
            'tahun'         => (int) $this->input->post('tahun', true),
            'id_divisi'     => (int) $this->input->post('id_divisi', true),
            'id_departemen' => (int) $this->input->post('id_departemen', true),
            'id_proyek'     => (int) $this->input->post('id_proyek', true),
            'catatan'       => trim((string) $this->input->post('catatan', true)),
        ];
        $coas  = (array) $this->input->post('line_id_coa');
        $lines = [];
        foreach ($coas as $idx => $cid) {
            if ((int) $cid <= 0) continue;
            $ln = ['id_coa' => (int) $cid];
            for ($m = 1; $m <= 12; $m++) {
                $arr = (array) $this->input->post('line_bln_' . $m);
                $ln['bln_' . $m] = (float) str_replace(',', '', (string) ($arr[$idx] ?? 0));
            }
            $lines[] = $ln;
        }
        $res = $this->md_acc_company->saveAnggaran($header, $lines, (int) sessPenggunaId());
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan anggaran.');
        addlog('Anggaran Keuangan', 'Simpan anggaran ' . ($res['kode_anggaran'] ?? '') . ' tahun ' . $header['tahun']);
        ajaxReturnDie('success', 'Anggaran berhasil disimpan.', $res);
    }

    public function ajax_vs_actual()
    {
        $this->_requireAjaxAccess();
        $tahun    = (int) ($this->input->get_post('tahun', true) ?: date('Y'));
        $blnDari  = (int) ($this->input->get_post('bulan_dari', true) ?: 1);
        $blnSamp  = (int) ($this->input->get_post('bulan_sampai', true) ?: 12);
        $idDivisi = (int) $this->input->get_post('id_divisi', true);
        ajaxReturnDie('success', 'OK', $this->md_acc_company->getBudgetVsActual($tahun, $blnDari, $blnSamp, $idDivisi));
    }
}
