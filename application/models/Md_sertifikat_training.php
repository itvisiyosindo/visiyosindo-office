<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_sertifikat_training extends CI_Model
{
    private $table = 'pengajuan_sertifikat_training';

    function __construct()
    {
        parent::__construct();
        $this->_ensureTable();
    }

    private function _ensureTable()
    {
        static $checked = false;
        if ($checked) return;
        $checked = true;

        $orig_debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        @$this->db->query("
            CREATE TABLE IF NOT EXISTS `pengajuan_sertifikat_training` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `kode_pengajuan` VARCHAR(50) NOT NULL,
              `nama_produk` VARCHAR(150) NOT NULL,
              `nama_pelanggan` VARCHAR(200) NOT NULL,
              `tanggal_training` DATE DEFAULT NULL,
              `daftar_peserta` TEXT NOT NULL,
              `catatan` TEXT DEFAULT NULL,
              `id_pengaju` INT(11) NOT NULL,
              `id_pic` INT(11) NOT NULL DEFAULT 92,
              `cc_ids` VARCHAR(255) DEFAULT NULL,
              `link_drive` TEXT DEFAULT NULL,
              `catatan_pic` TEXT DEFAULT NULL,
              `status` TINYINT(1) NOT NULL DEFAULT 0,
              `completed_by` INT(11) DEFAULT NULL,
              `completed_at` DATETIME DEFAULT NULL,
              `status_data` TINYINT(1) NOT NULL DEFAULT 1,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uk_kode_pengajuan` (`kode_pengajuan`),
              KEY `idx_status_data` (`status_data`, `status`),
              KEY `idx_id_pic` (`id_pic`),
              KEY `idx_id_pengaju` (`id_pengaju`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $this->db->db_debug = $orig_debug;
    }

    public function generateKode()
    {
        $prefix = 'SERT/' . date('Y/m') . '/';
        $row = $this->db
            ->select('kode_pengajuan')
            ->from($this->table)
            ->like('kode_pengajuan', $prefix, 'after')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get()
            ->row();

        $next = 1;
        if ($row && preg_match('/(\d+)$/', $row->kode_pengajuan, $m)) {
            $next = (int)$m[1] + 1;
        }
        return $prefix . str_pad($next, 3, '0', STR_PAD_LEFT);
    }

    public function getAll($filters = [])
    {
        $this->db->select('
            s.*,
            pengaju.nama AS nama_pengaju,
            pic.nama AS nama_pic,
            comp.nama AS nama_completed_by
        ');
        $this->db->from($this->table . ' s');
        $this->db->join('pengguna pengaju', 'pengaju.pengguna_id = s.id_pengaju', 'left');
        $this->db->join('pengguna pic', 'pic.pengguna_id = s.id_pic', 'left');
        $this->db->join('pengguna comp', 'comp.pengguna_id = s.completed_by', 'left');
        $this->db->where('s.status_data', 1);

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $this->db->where('s.status', (int)$filters['status']);
        }
        if (!empty($filters['id_pic'])) {
            $this->db->where('s.id_pic', (int)$filters['id_pic']);
        }
        if (!empty($filters['id_pengaju'])) {
            $this->db->where('s.id_pengaju', (int)$filters['id_pengaju']);
        }

        $this->db->order_by('s.status', 'ASC');
        $this->db->order_by('s.id', 'DESC');
        return $this->db->get()->result();
    }

    public function getById($id)
    {
        $this->db->select('
            s.*,
            pengaju.nama AS nama_pengaju,
            pengaju.no_hp AS hp_pengaju,
            pengaju.nohp AS hp_pengaju_alt,
            pic.nama AS nama_pic,
            pic.no_hp AS hp_pic,
            pic.nohp AS hp_pic_alt,
            comp.nama AS nama_completed_by
        ');
        $this->db->from($this->table . ' s');
        $this->db->join('pengguna pengaju', 'pengaju.pengguna_id = s.id_pengaju', 'left');
        $this->db->join('pengguna pic', 'pic.pengguna_id = s.id_pic', 'left');
        $this->db->join('pengguna comp', 'comp.pengguna_id = s.completed_by', 'left');
        $this->db->where('s.id', (int)$id);
        $this->db->where('s.status_data', 1);
        return $this->db->get()->row();
    }

    public function getUsersByIds($ids)
    {
        if (empty($ids)) return [];
        $clean = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($clean)) return [];

        return $this->db
            ->select('pengguna_id, nama, no_hp, nohp')
            ->from('pengguna')
            ->where_in('pengguna_id', $clean)
            ->get()
            ->result();
    }

    public function countPendingForPic($penggunaId)
    {
        return (int)$this->db
            ->where('status_data', 1)
            ->where('status', 0)
            ->where('id_pic', (int)$penggunaId)
            ->count_all_results($this->table);
    }

    public function insert($data)
    {
        $this->db->insert($this->table, $data);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        return $this->db
            ->where('id', (int)$id)
            ->where('status_data', 1)
            ->update($this->table, $data);
    }

    public function softDelete($id)
    {
        return $this->db
            ->where('id', (int)$id)
            ->update($this->table, ['status_data' => 0]);
    }
}
