<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_request_fitur_it extends CI_Model
{
    const TABLE = 'request_fitur_it';

    const ALLOWED_STATUS = ['baru', 'diskusi', 'dikerjakan', 'selesai', 'ditolak'];
    const ALLOWED_PRIORITAS = ['normal', 'tinggi', 'urgent'];

    private static $ensured = false;

    public function ensureTable()
    {
        if (self::$ensured) {
            return true;
        }
        if ($this->db->table_exists(self::TABLE)) {
            if (!$this->db->field_exists('link_drive', self::TABLE)) {
                @$this->db->query("ALTER TABLE `" . self::TABLE . "` ADD COLUMN `link_drive` TEXT DEFAULT NULL AFTER `integrasi_referensi`");
            }
            if (!$this->db->field_exists('pihak_terkait_ids', self::TABLE)) {
                @$this->db->query("ALTER TABLE `" . self::TABLE . "` ADD COLUMN `pihak_terkait_ids` TEXT DEFAULT NULL AFTER `role_pengguna`");
            }
            self::$ensured = true;
            return true;
        }
        $sql = "CREATE TABLE IF NOT EXISTS `" . self::TABLE . "` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `kode_request` VARCHAR(32) NOT NULL,
            `nama_fitur` VARCHAR(200) NOT NULL,
            `tujuan` TEXT NOT NULL,
            `role_pengguna` VARCHAR(255) NOT NULL,
            `pihak_terkait_ids` TEXT DEFAULT NULL,
            `alur_sistem` TEXT NOT NULL,
            `data_input` TEXT NOT NULL,
            `data_output` TEXT DEFAULT NULL,
            `aturan_khusus` TEXT DEFAULT NULL,
            `integrasi_referensi` TEXT DEFAULT NULL,
            `link_drive` TEXT DEFAULT NULL,
            `prioritas` ENUM('normal','tinggi','urgent') NOT NULL DEFAULT 'normal',
            `status` ENUM('baru','diskusi','dikerjakan','selesai','ditolak') NOT NULL DEFAULT 'baru',
            `catatan_it` TEXT DEFAULT NULL,
            `created_by` INT(11) NOT NULL DEFAULT 0,
            `created_by_nama` VARCHAR(150) DEFAULT NULL,
            `updated_by` INT(11) DEFAULT NULL,
            `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_kode_request` (`kode_request`),
            KEY `idx_status_deleted` (`is_deleted`, `status`),
            KEY `idx_created_by` (`created_by`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";

        $ok = (bool) $this->db->query($sql);
        if ($ok) {
            self::$ensured = true;
        }
        return $ok;
    }

    public function generateKode()
    {
        $prefix = 'REQ-IT-' . date('Ym') . '-';
        $row = $this->db
            ->select('kode_request')
            ->from(self::TABLE)
            ->like('kode_request', $prefix, 'after')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get()
            ->row();

        $next = 1;
        if ($row && preg_match('/-(\d+)$/', (string) $row->kode_request, $m)) {
            $next = ((int) $m[1]) + 1;
        }
        return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    public function getList($filters = [])
    {
        $this->ensureTable();

        $this->db
            ->select('r.*, COALESCE(NULLIF(r.created_by_nama, ""), p.nama) AS pemohon_nama, d.nama AS pemohon_divisi')
            ->from(self::TABLE . ' r')
            ->join('pengguna p', 'p.pengguna_id = r.created_by', 'left')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('r.is_deleted', 0);

        $status = isset($filters['status']) ? trim((string) $filters['status']) : '';
        if ($status !== '' && in_array($status, self::ALLOWED_STATUS, true)) {
            $this->db->where('r.status', $status);
        }

        if (!empty($filters['only_user_id'])) {
            $this->db->where('r.created_by', (int) $filters['only_user_id']);
        }

        $q = isset($filters['q']) ? trim((string) $filters['q']) : '';
        if ($q !== '') {
            $this->db->group_start()
                ->like('r.kode_request', $q)
                ->or_like('r.nama_fitur', $q)
                ->or_like('r.tujuan', $q)
                ->or_like('r.created_by_nama', $q)
                ->or_like('p.nama', $q)
                ->group_end();
        }

        return $this->db->order_by('r.id', 'DESC')->get()->result();
    }

    public function getStatusCounts()
    {
        $this->ensureTable();
        $counts = ['all' => 0];
        foreach (self::ALLOWED_STATUS as $st) {
            $counts[$st] = 0;
        }
        $rows = $this->db
            ->select('status, COUNT(*) AS total')
            ->from(self::TABLE)
            ->where('is_deleted', 0)
            ->group_by('status')
            ->get()
            ->result();
        foreach ((array) $rows as $r) {
            $st = (string) $r->status;
            $cnt = (int) $r->total;
            if (isset($counts[$st])) {
                $counts[$st] = $cnt;
            }
            $counts['all'] += $cnt;
        }
        return $counts;
    }

    public function getById($id)
    {
        $this->ensureTable();
        return $this->db
            ->select('r.*, COALESCE(NULLIF(r.created_by_nama, ""), p.nama) AS pemohon_nama, d.nama AS pemohon_divisi')
            ->from(self::TABLE . ' r')
            ->join('pengguna p', 'p.pengguna_id = r.created_by', 'left')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('r.id', (int) $id)
            ->where('r.is_deleted', 0)
            ->limit(1)
            ->get()
            ->row();
    }

    public function insertRequest($data)
    {
        $this->ensureTable();
        $data['kode_request'] = $this->generateKode();
        $this->db->insert(self::TABLE, $data);
        return (int) $this->db->insert_id();
    }

    public function updateRequest($id, $data)
    {
        $this->ensureTable();
        $this->db->where('id', (int) $id)->where('is_deleted', 0)->update(self::TABLE, $data);
        return $this->db->affected_rows() >= 0;
    }

    public function softDelete($id, $updatedBy)
    {
        $this->ensureTable();
        $this->db->where('id', (int) $id)->where('is_deleted', 0)->update(self::TABLE, [
            'is_deleted' => 1,
            'updated_by' => (int) $updatedBy,
        ]);
        return $this->db->affected_rows() > 0;
    }

    public function getActiveUsers()
    {
        return $this->db
            ->select('p.pengguna_id, p.nama, d.nama AS nama_divisi')
            ->from('pengguna p')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('p.is_active', 1)
            ->order_by('p.nama', 'ASC')
            ->get()
            ->result();
    }

    public function getUserNamesByIds($ids)
    {
        $ids = self::normalizeRelatedIds($ids);
        if (empty($ids)) {
            return [];
        }
        $rows = $this->db
            ->select('pengguna_id, nama')
            ->from('pengguna')
            ->where_in('pengguna_id', $ids)
            ->get()
            ->result();
        $map = [];
        foreach ((array) $rows as $r) {
            $map[(int) $r->pengguna_id] = trim((string) $r->nama);
        }
        $names = [];
        foreach ($ids as $id) {
            if (!empty($map[$id])) {
                $names[] = $map[$id];
            }
        }
        return $names;
    }

    /**
     * Normalisasi input ID pihak terkait (array atau string dipisah koma) menjadi array int unik > 0.
     */
    public static function normalizeRelatedIds($raw)
    {
        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $v) {
            $id = (int) trim((string) $v);
            if ($id > 0 && !in_array($id, $out, true)) {
                $out[] = $id;
            }
        }
        return $out;
    }

    /**
     * Format satu request menjadi teks template Markdown siap paste ke prompt AI.
     */
    public static function formatPrompt($row)
    {
        $g = function ($key, $fallback = '-') use ($row) {
            $val = is_array($row) ? ($row[$key] ?? '') : ($row->$key ?? '');
            $val = trim((string) $val);
            return $val !== '' ? $val : $fallback;
        };

        $lines = [
            'Berdasarkan spesifikasi alur sistem berikut, buatkan rancangan & implementasinya:',
            '',
            '# FORM ALUR SISTEM / FITUR (' . $g('kode_request', 'REQ-IT') . ')',
            '',
            '## 1. Info Singkat',
            '- **Nama Fitur / Tugas:** ' . $g('nama_fitur'),
            '- **Tujuan:** ' . $g('tujuan'),
            '- **Pengguna (Role):** ' . $g('role_pengguna'),
            '- **Pihak Terkait:** ' . $g('pihak_terkait_nama'),
            '- **Prioritas:** ' . strtoupper($g('prioritas', 'normal')),
            '- **Pemohon:** ' . $g('pemohon_nama', $g('created_by_nama')),
            '',
            '## 2. Alur Sistem (Urutan dari Awal sampai Selesai)',
            $g('alur_sistem'),
            '',
            '## 3. Data yang Masuk & Keluar',
            '- **Data yang diisi (Input):** ' . $g('data_input'),
            '- **Hasil / Laporan (Output):** ' . $g('data_output'),
            '',
            '## 4. Aturan & Kondisi Khusus',
            $g('aturan_khusus'),
            '',
            '## 5. Tambahan / Referensi',
            '- **Catatan / Integrasi:** ' . $g('integrasi_referensi'),
            '- **Link Google Drive:** ' . $g('link_drive'),
        ];

        $catatanIt = $g('catatan_it', '');
        if ($catatanIt !== '') {
            $lines[] = '';
            $lines[] = '## Catatan IT';
            $lines[] = $catatanIt;
        }

        return implode("\n", $lines);
    }

    /**
     * Normalisasi dan validasi URL Google Drive / referensi (hanya izinkan http/https).
     * Mengembalikan '' jika input kosong, null jika format tidak valid.
     */
    public static function normalizeDriveUrl($raw)
    {
        $url = trim((string) $raw);
        if ($url === '') {
            return '';
        }
        if (preg_match('/^(drive|docs|sheets|slides)\.google\.com\//i', $url)) {
            $url = 'https://' . $url;
        }
        if (!preg_match('/^https?:\/\/\S+$/i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        return $url;
    }
}
