<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_visilab_personil extends CI_Model
{
    protected $table = 'visilab_personil_uji';

    public function tableReady()
    {
        return $this->db->table_exists($this->table);
    }

    public function getAll()
    {
        if (!$this->tableReady()) {
            return [];
        }

        return $this->db
            ->select('vp.*, p.nama, p.no_pegawai, p.jabatan')
            ->from($this->table . ' vp')
            ->join('pengguna p', 'p.pengguna_id = vp.pengguna_id', 'inner')
            ->order_by('vp.is_active', 'DESC')
            ->order_by('p.nama', 'ASC')
            ->get()
            ->result();
    }

    public function getById($id)
    {
        if (!$this->tableReady()) {
            return null;
        }
        return $this->db->get_where($this->table, ['id' => (int) $id])->row();
    }

    /**
     * Ambil daftar personil aktif untuk dropdown Teknisi/Penguji.
     * Fallback ke daftar pegawai aktif jika tabel master belum dibuat atau masih kosong.
     */
    public function getActiveByRole($role = null)
    {
        if ($this->tableReady()) {
            $this->db->select('p.pengguna_id, p.nama, p.no_pegawai, vp.is_teknisi, vp.is_penguji');
            $this->db->from($this->table . ' vp');
            $this->db->join('pengguna p', 'p.pengguna_id = vp.pengguna_id', 'inner');
            $this->db->where('vp.is_active', 1);
            $this->db->where('p.is_active', 1);
            if ($role === 'teknisi') {
                $this->db->where('vp.is_teknisi', 1);
            } elseif ($role === 'penguji') {
                $this->db->where('vp.is_penguji', 1);
            }
            $this->db->order_by('p.nama', 'ASC');
            $rows = $this->db->get()->result();
            if (!empty($rows)) {
                return $rows;
            }
        }

        $this->db->select('pengguna_id, nama, no_pegawai');
        $this->db->where('is_active', 1);
        $this->db->where('no_pegawai IS NOT NULL', null, false);
        $this->db->order_by('nama', 'ASC');
        return $this->db->get('pengguna')->result();
    }

    public function save($id, $data)
    {
        $now = date('Y-m-d H:i:s');
        if ($id) {
            $data['updated_at'] = $now;
            $this->db->where('id', (int) $id);
            return $this->db->update($this->table, $data);
        }

        // Jika pengguna_id sudah pernah ada, perbarui barisnya daripada duplikat
        $existing = $this->db->get_where($this->table, ['pengguna_id' => (int) $data['pengguna_id']])->row();
        if ($existing) {
            $data['updated_at'] = $now;
            $this->db->where('id', (int) $existing->id);
            return $this->db->update($this->table, $data);
        }

        $data['created_at'] = $now;
        return $this->db->insert($this->table, $data);
    }

    public function delete($id)
    {
        return $this->db->delete($this->table, ['id' => (int) $id]);
    }
}
