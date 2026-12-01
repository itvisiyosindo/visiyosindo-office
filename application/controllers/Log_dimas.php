<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Jurnal kerja pribadi, hanya untuk Dimas Chandra Winata (pengguna_id 778) dan Administrator.
class Log_dimas extends CI_Controller {
    const DIMAS_ID = 778;
    const STATUS = ['Rencana', 'Proses', 'Selesai'];

    function __construct() {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        if (!(isAdmin() || sessPenggunaId() == self::DIMAS_ID)) {
            redirect(base_url());
        }
    }

    public function index() {
        $page_data['switch']     = 'home';
        $page_data['page_name']  = 'log_dimas';
        $page_data['page_title'] = 'Log Kerja Dimas Chandra Winata';
        $page_data['page_desc']  = 'Catatan kerja pribadi';
        $page_data['rows']       = $this->db->order_by('tanggal', 'DESC')->order_by('id', 'DESC')->get('log_dimas')->result();
        $page_data['status_list'] = self::STATUS;
        $this->load->view('index', $page_data);
    }

    // Create & Update: id kosong = tambah
    public function save() {
        $id = (int)$this->input->post('id');
        $data = [
            'tanggal'   => $this->input->post('tanggal'),
            'judul'     => trim($this->input->post('judul')),
            'deskripsi' => trim($this->input->post('deskripsi')),
            'status'    => $this->input->post('status'),
        ];
        $d = DateTime::createFromFormat('Y-m-d', (string)$data['tanggal']);
        if (!$d || $d->format('Y-m-d') !== $data['tanggal'] || $data['judul'] === '' || !in_array($data['status'], self::STATUS, true)) {
            $this->session->set_flashdata('log_dimas_err', 'Data tidak valid.');
            redirect('log_dimas');
        }
        if ($id) {
            $this->db->where('id', $id)->update('log_dimas', $data);
            addlog('Ubah Log Dimas', "Mengubah log kerja #$id");
        } else {
            $data['created_by'] = sessPenggunaId();
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('log_dimas', $data);
            addlog('Tambah Log Dimas', 'Menambah log kerja: ' . $data['judul']);
        }
        redirect('log_dimas');
    }

    public function delete($id = 0) {
        if ($this->input->method() !== 'post') {
            redirect('log_dimas');
        }
        $id = (int)$id;
        $this->db->where('id', $id)->delete('log_dimas');
        addlog('Hapus Log Dimas', "Menghapus log kerja #$id");
        redirect('log_dimas');
    }
}
