<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Approval_catatan extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
    }

    public function add()
    {
        grantAccessFor('all');

        $pagePath = normalizeRejectionPagePath($this->input->post('page_path', TRUE));
        $kategori = trim((string)$this->input->post('kategori', TRUE));
        $catatan  = trim((string)$this->input->post('catatan', TRUE));

        if ($pagePath === '' || strpos($pagePath, 'detail') === false) {
            ajaxReturnDie('error', 'Halaman pengajuan tidak valid.', FALSE);
        }

        $allowedKategori = array('Catatan', 'Permintaan Revisi', 'Lengkapi Dokumen');
        if (!in_array($kategori, $allowedKategori, true)) {
            $kategori = 'Catatan';
        }

        if ($catatan === '') {
            ajaxReturnDie('error', 'Isi catatan tidak boleh kosong.', FALSE);
        }

        if (!ensureApprovalCatatanTable($this)) {
            ajaxReturnDie('error', 'Gagal menyiapkan tabel catatan.', FALSE);
        }

        $uid = (int)sessPenggunaId();
        $userName = '';
        $userJabatan = '';
        if ($uid > 0) {
            $uRow = $this->db->select('nama, jabatan')->from('pengguna')->where('pengguna_id', $uid)->limit(1)->get()->row();
            if ($uRow) {
                $userName    = (string)$uRow->nama;
                $userJabatan = (string)$uRow->jabatan;
            }
        }
        if ($userName === '' && function_exists('sessNama')) {
            $userName = (string)sessNama();
        }

        $now = date('Y-m-d H:i:s');
        $insertData = array(
            'page_path'          => substr($pagePath, 0, 255),
            'kategori'           => $kategori,
            'catatan'            => $catatan,
            'created_by'         => $uid,
            'created_by_name'    => substr($userName ?: 'Pengguna', 0, 150),
            'created_by_jabatan' => $userJabatan !== '' ? substr($userJabatan, 0, 150) : null,
            'created_at'         => $now,
            'is_deleted'         => 0
        );

        $this->db->insert('approval_catatan_revisi', $insertData);
        $newId = (int)$this->db->insert_id();

        addLog('Catatan Pengajuan', $kategori . ' pada ' . $pagePath . ': ' . mb_substr($catatan, 0, 120));
        ajaxReturnDie('success', 'Catatan berhasil ditambahkan.', TRUE);
    }

    public function delete()
    {
        grantAccessFor('all');

        $id = (int)$this->input->post('id', TRUE);
        if ($id <= 0 || !ensureApprovalCatatanTable($this)) {
            ajaxReturnDie('error', 'Data catatan tidak valid.', FALSE);
        }

        $row = $this->db->from('approval_catatan_revisi')->where('id', $id)->where('is_deleted', 0)->limit(1)->get()->row();
        if (!$row) {
            ajaxReturnDie('error', 'Catatan tidak ditemukan.', FALSE);
        }

        $uid = (int)sessPenggunaId();
        if (!isAdmin() && (int)$row->created_by !== $uid) {
            ajaxReturnDie('error', 'Anda tidak memiliki izin menghapus catatan ini.', FALSE);
        }

        $this->db->where('id', $id)->update('approval_catatan_revisi', array('is_deleted' => 1));
        addLog('Catatan Pengajuan', 'Menghapus catatan ID ' . $id . ' pada ' . $row->page_path);
        ajaxReturnDie('success', 'Catatan berhasil dihapus.', TRUE);
    }
}
