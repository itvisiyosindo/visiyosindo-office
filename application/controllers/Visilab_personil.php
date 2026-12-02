<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Visilab_personil extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_visilab_personil');
    }

    public function index()
    {
        grantAccessFor('all');

        $page_data['switch'] = 'visilab';
        $page_data['table_ready'] = $this->Md_visilab_personil->tableReady();
        $page_data['list_personil'] = $this->Md_visilab_personil->getAll();

        $this->db->select('pengguna_id, nama, no_pegawai, jabatan');
        $this->db->where('is_active', 1);
        $this->db->order_by('nama', 'ASC');
        $page_data['list_pengguna'] = $this->db->get('pengguna')->result();

        $page_data['page_name'] = 'visilab/v_personil_uji';
        $page_data['page_title'] = 'Teknisi & Penguji UKES/UPAR';
        $page_data['page_desc'] = 'Pengaturan Daftar Teknisi dan Penguji Uji Kesesuaian & Paparan';
        $this->load->view('index', $page_data);
    }

    public function get($id = null)
    {
        grantAccessFor('all');
        $row = $this->Md_visilab_personil->getById($id);
        header('Content-Type: application/json');
        echo json_encode($row);
    }

    public function save()
    {
        grantAccessFor('all');
        if (!$this->Md_visilab_personil->tableReady()) {
            ajaxReturnDie('error', 'Tabel visilab_personil_uji belum dibuat. Jalankan file SQL migrasi terlebih dahulu.');
        }

        $id = $this->input->post('id', true);
        $pengguna_id = (int) $this->input->post('pengguna_id', true);
        $is_teknisi = $this->input->post('is_teknisi') ? 1 : 0;
        $is_penguji = $this->input->post('is_penguji') ? 1 : 0;
        $is_active = $this->input->post('is_active') !== null ? (int) $this->input->post('is_active') : 1;

        if (!$pengguna_id) {
            ajaxReturnDie('error', 'Pegawai wajib dipilih.');
        }
        if (!$is_teknisi && !$is_penguji) {
            ajaxReturnDie('error', 'Pilih minimal satu peran: Teknisi atau Penguji.');
        }

        $data = [
            'pengguna_id' => $pengguna_id,
            'is_teknisi' => $is_teknisi,
            'is_penguji' => $is_penguji,
            'is_active' => $is_active,
            'created_by' => sessPenggunaId()
        ];

        $this->Md_visilab_personil->save($id, $data);
        addLog('Visilab', ($id ? 'Update' : 'Tambah') . ' personil uji ID pengguna: ' . $pengguna_id);
        ajaxReturnDie('success', 'Data teknisi & penguji berhasil disimpan.', 'reload_page');
    }

    public function delete($id = null)
    {
        grantAccessFor('all');
        if ($id) {
            $this->Md_visilab_personil->delete($id);
            addLog('Visilab', 'Hapus personil uji ID: ' . (int) $id);
        }
        ajaxReturnDie('success', 'Personil berhasil dihapus.', 'reload_page');
    }
}
