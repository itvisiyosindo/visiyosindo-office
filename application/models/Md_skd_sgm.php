<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Surat Keputusan Direksi SGM (PT. Sumpah Gajah Mada).
 * Tabel terpisah dari surat_direksi (VYM) agar penomoran kedua perusahaan tidak saling melompat.
 */
class Md_skd_sgm extends CI_Model
{
    const TABLE = 'skd_sgm';

    const STATUS_BARU      = 0;
    const STATUS_DISETUJUI = 1;
    const STATUS_DITOLAK   = 2;

    const DIREKTUR_USER_ID = 54; // Bob Ariyos

    private static $ensured = false;

    public function ensureTable()
    {
        if (self::$ensured) {
            return;
        }
        if (!$this->db->table_exists(self::TABLE)) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `" . self::TABLE . "` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `kode` VARCHAR(60) NOT NULL,
                `kategori` VARCHAR(100) NOT NULL DEFAULT 'Umum',
                `perihal` VARCHAR(255) NOT NULL,
                `isi1` TEXT DEFAULT NULL,
                `isi2` MEDIUMTEXT NOT NULL,
                `link_lampiran` TEXT DEFAULT NULL,
                `kota` VARCHAR(100) NOT NULL DEFAULT 'Yogyakarta',
                `tembusan` TEXT DEFAULT NULL,
                `tgl_surat` DATE NOT NULL,
                `id_penandatangan` INT(11) NOT NULL,
                `status` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=baru, 1=disetujui, 2=ditolak',
                `diproses_oleh` INT(11) DEFAULT NULL,
                `diproses_at` DATETIME DEFAULT NULL,
                `created_by` INT(11) NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_skd_sgm_kode` (`kode`),
                KEY `idx_skd_sgm_status` (`is_deleted`, `status`),
                KEY `idx_skd_sgm_created_by` (`created_by`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
            // table_exists() menyimpan cache daftar tabel
            unset($this->db->data_cache['table_names']);
        }
        self::$ensured = true;
    }

    public static function formatKode($urut, $tanggal)
    {
        $romawi = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $ts = strtotime($tanggal);
        return sprintf('%03d/SK.DIR/HRGA/SGM/%s/%s', $urut, $romawi[(int) date('n', $ts)], date('Y', $ts));
    }

    /** Nomor urut mulai lagi dari 001 setiap tahun. Surat yang dihapus tetap dihitung agar nomornya tidak terpakai ulang. */
    private function nextKode($tanggal)
    {
        $row = $this->db
            ->select("MAX(CAST(SUBSTRING_INDEX(kode, '/', 1) AS UNSIGNED)) AS urut", FALSE)
            ->like('kode', '/' . date('Y', strtotime($tanggal)), 'before')
            ->get(self::TABLE)->row();
        return self::formatKode((int) ($row->urut ?? 0) + 1, $tanggal);
    }

    /** @return int ID baru, 0 bila gagal */
    public function insert(array $data)
    {
        $this->ensureTable();
        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $newId = 0;
        // Ulangi bila nomor yang sama keburu dipakai pengajuan lain
        for ($i = 0; $i < 5 && !$newId; $i++) {
            $data['kode'] = $this->nextKode($data['tgl_surat']);
            try {
                if ($this->db->insert(self::TABLE, $data)) {
                    $newId = (int) $this->db->insert_id();
                } elseif ((int) $this->db->error()['code'] !== 1062) {
                    break;
                }
            } catch (mysqli_sql_exception $e) {
                if ((int) $e->getCode() !== 1062) {
                    log_message('error', 'skd_sgm insert: ' . $e->getMessage());
                    break;
                }
            }
        }
        $this->db->db_debug = $origDebug;
        return $newId;
    }

    private function baseQuery()
    {
        $this->ensureTable();
        return $this->db
            ->select('s.*, p.nama AS nama_pengaju, ttd.nama AS nama_penandatangan, ttd.jabatan AS jabatan_penandatangan')
            ->from(self::TABLE . ' s')
            ->join('pengguna p', 'p.pengguna_id = s.created_by', 'left')
            ->join('pengguna ttd', 'ttd.pengguna_id = s.id_penandatangan', 'left')
            ->where('s.is_deleted', 0);
    }

    public function getById($id)
    {
        return $this->baseQuery()->where('s.id', (int) $id)->get()->row();
    }

    public function getList($tahun = 0, $createdBy = 0)
    {
        $this->baseQuery();
        if ($tahun > 0) {
            $this->db->where('YEAR(s.tgl_surat)', (int) $tahun);
        }
        if ($createdBy > 0) {
            $this->db->where('s.created_by', (int) $createdBy);
        }
        return $this->db->order_by('s.id', 'DESC')->get()->result();
    }

    /** Hanya memproses surat yang masih baru, sehingga keputusan yang sudah ada tidak tertimpa. */
    public function setStatus($id, $status, $userId)
    {
        $this->ensureTable();
        $this->db->where(['id' => (int) $id, 'status' => self::STATUS_BARU, 'is_deleted' => 0])
            ->update(self::TABLE, [
                'status'        => (int) $status,
                'diproses_oleh' => (int) $userId,
                'diproses_at'   => date('Y-m-d H:i:s'),
            ]);
        return $this->db->affected_rows() > 0;
    }

    public function softDelete($id)
    {
        $this->ensureTable();
        $this->db->where('id', (int) $id)->update(self::TABLE, ['is_deleted' => 1]);
    }

    /** @return string[] hanya link http/https */
    public static function parseLinks($raw)
    {
        $list = is_array($raw) ? $raw : json_decode((string) $raw, true);
        return array_values(array_filter(array_map(function ($url) {
            return is_string($url) ? trim($url) : '';
        }, is_array($list) ? $list : []), function ($url) {
            return preg_match('#^https?://#i', $url) === 1;
        }));
    }

    /** @return string[] satu tujuan per baris */
    public static function parseTembusan($raw)
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $raw)), 'strlen'));
    }

    public static function canDecide($surat, $userId, $isAdmin, $isDirektur)
    {
        return (int) $surat->status === self::STATUS_BARU
            && ($isAdmin || $isDirektur || (int) $surat->id_penandatangan === (int) $userId);
    }

    public static function canDelete($surat, $userId, $isAdmin)
    {
        return $isAdmin
            || ((int) $surat->created_by === (int) $userId && (int) $surat->status === self::STATUS_BARU);
    }
}
