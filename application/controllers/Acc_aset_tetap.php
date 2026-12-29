<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_aset_tetap
 * Modul Aset Tetap Lengkap Accurate Online (Sync Office `aset`):
 * Daftar Aset Tetap (+ Auto-Jurnal Perolehan), Kategori Aset & Pajak,
 * Perubahan / Revaluasi Aset Tetap, & Pindah Aset / Mutasi Lokasi.
 */
class Acc_aset_tetap extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_assets_ext', 'md_assets_ext');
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
        if (!in_array($tab, ['daftar', 'kategori', 'perubahan', 'pindah'], true)) $tab = 'daftar';
        $page_data['switch']        = 'accounting';
        $page_data['page_name']     = 'acc_core/v_aset_tetap';
        $page_data['page_title']    = 'Aset Tetap (Daftar, Kategori Pajak, Perubahan & Pindah Lokasi)';
        $page_data['page_desc']     = 'Input Perolehan Aset + Auto-Jurnal, Kategori Aset Komersial/Fiskal, Revaluasi/Perubahan & Mutasi Lokasi';
        $page_data['active_tab']    = $tab;
        $page_data['coa_options']   = $this->md_acc_core->getCoaPostingOptions();
        $page_data['divisi_list']   = $this->md_acc_core->getDivisiList(true);
        $page_data['kategori_list'] = $this->md_assets_ext->getKategoriList();
        $page_data['aset_list']     = $this->md_assets_ext->getAsetList();
        $this->load->view('index', $page_data);
    }

    public function ajax_data()
    {
        $this->_requireAjaxAccess();
        $tab = strtolower(trim((string) $this->input->get_post('tab', true))) ?: 'daftar';
        switch ($tab) {
            case 'daftar':    ajaxReturnDie('success', 'OK', $this->md_assets_ext->getAsetList()); break;
            case 'kategori':  ajaxReturnDie('success', 'OK', $this->md_assets_ext->getKategoriList()); break;
            case 'perubahan': ajaxReturnDie('success', 'OK', $this->md_assets_ext->getPerubahanList()); break;
            case 'pindah':    ajaxReturnDie('success', 'OK', $this->md_assets_ext->getMutasiList()); break;
            default:          ajaxReturnDie('error', 'Tab tidak valid.');
        }
    }

    public function ajax_save_aset()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        $res = $this->md_assets_ext->createAsetWithJournal($this->input->post(null, true) ?: [], (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal mencatat aset.');
        $verb = !empty($res['revised']) ? 'diperbarui' : 'dicatat';
        addlog(!empty($res['revised']) ? 'Edit Aset Tetap' : 'Perolehan Aset Tetap', 'Aset ' . ($res['kode'] ?? '') . (!empty($res['no_jurnal']) ? ' -> ' . $res['no_jurnal'] : ''));
        ajaxReturnDie('success', 'Aset Tetap ' . ($res['kode'] ?? '') . ' berhasil ' . $verb . (!empty($res['no_jurnal']) ? ' & dijurnal (' . $res['no_jurnal'] . ').' : '.'), $res);
    }

    public function ajax_save_kategori()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        $res = $this->md_assets_ext->saveKategori($this->input->post(null, true) ?: []);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan kategori aset.');
        ajaxReturnDie('success', 'Kategori aset berhasil disimpan.', $res);
    }

    public function ajax_save_perubahan()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        $res = $this->md_assets_ext->savePerubahan($this->input->post(null, true) ?: [], (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan perubahan aset.');
        addlog('Perubahan Aset Tetap', 'Dokumen ' . ($res['no_dokumen'] ?? ''));
        ajaxReturnDie('success', 'Perubahan/Revaluasi Aset ' . ($res['no_dokumen'] ?? '') . ' berhasil dicatat.', $res);
    }

    public function ajax_save_mutasi()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        $res = $this->md_assets_ext->saveMutasi($this->input->post(null, true) ?: [], (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal memindahkan aset.');
        addlog('Pindah Aset Tetap', 'Mutasi ' . ($res['no_mutasi'] ?? ''));
        ajaxReturnDie('success', 'Pindah lokasi aset ' . ($res['no_mutasi'] ?? '') . ' berhasil dicatat.', $res);
    }
}
