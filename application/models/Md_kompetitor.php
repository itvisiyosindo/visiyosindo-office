<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_kompetitor extends CI_Model
{
    protected $table = 'database_kompetitor';
    protected static $tableChecked = false;
    public $lastSchemaError = '';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->ensureTable();
    }

    public static function getKategoriList()
    {
        return [
            'Stationary X-Ray',
            'Mobile X-Ray Analog',
            'Mobile X-Ray Digital',
            'Portable X-Ray',
            'Dental X-Ray',
            'Digital Radiography (DR)',
            'Computed Radiography (CR)',
            'CT Scan',
            'MRI',
            'Ultrasound (USG)',
            'Mammography',
            'C-Arm',
            'Fluoroscopy',
            'PACS / RIS',
            'Radiation Protection',
            'Accessories Radiologi',
            'Radiation Measurement',
            'Grid',
            'Endoscopy',
            'Medical Equipment',
            'Laboratory Equipment',
            'Other',
        ];
    }

    public static function getSubkategoriMap()
    {
        return [
            'Radiation Protection' => [
                'Coat Apron',
                'Double Apron',
                'Vest and Skirt',
                'Eyewear Protection',
                'Glove',
                'Thyroid Shield',
                'Head Shield',
                'Gonad / Ovarium Shield',
                'Shielding 1 Pintu',
                'Shielding 3 Pintu',
                'Shielding Curtain',
                'Other',
            ],
            'Accessories Radiologi' => [
                'Lemari Apron',
                'Stand Cassette',
                'Meja X-Ray',
                'Other',
            ],
            'Radiation Measurement' => [
                'DAP',
                'TLD',
                'Survey Meter',
                'Pendose',
                'Other',
            ],
        ];
    }

    public static function getNegaraSuggestions()
    {
        return [
            'Indonesia',
            'China',
            'Jepang',
            'Korea Selatan',
            'Jerman',
            'Amerika Serikat',
            'Belanda',
            'Italia',
            'Prancis',
            'Swiss',
            'Inggris',
            'India',
            'Taiwan',
            'Singapura',
            'Malaysia',
            'Turki',
            'Spanyol',
            'Austria',
            'Finlandia',
            'Swedia',
        ];
    }

    public static function formatKategoriDisplay($row)
    {
        $kat = is_array($row) ? ($row['kategori_alat'] ?? '') : ($row->kategori_alat ?? '');
        $lain = is_array($row) ? ($row['kategori_alat_lainnya'] ?? '') : ($row->kategori_alat_lainnya ?? '');
        if ($kat === 'Other' && trim((string)$lain) !== '') {
            return trim((string)$lain);
        }
        return trim((string)$kat);
    }

    public static function formatSubkategoriDisplay($row)
    {
        $sub = is_array($row) ? ($row['subkategori_alat'] ?? '') : ($row->subkategori_alat ?? '');
        $lain = is_array($row) ? ($row['subkategori_alat_lainnya'] ?? '') : ($row->subkategori_alat_lainnya ?? '');
        if ($sub === 'Other' && trim((string)$lain) !== '') {
            return trim((string)$lain);
        }
        return trim((string)$sub);
    }

    public function ensureTable()
    {
        if (self::$tableChecked) {
            return true;
        }
        // Harus di-assign dulu karena CI_Model memakai magic __get() tanpa __isset()
        $db = $this->db;
        if (!$db) {
            return false;
        }
        if (empty($db->conn_id)) {
            $db->initialize();
        }
        if (empty($db->conn_id)) {
            return false;
        }

        $origDebug    = $db->db_debug;
        $db->db_debug = false;

        $q = @$db->query("SHOW TABLES LIKE " . $db->escape($this->table));
        if (!$q || $q->num_rows() === 0) {
            $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `nama_perusahaan` VARCHAR(200) NOT NULL,
                `kategori_alat` VARCHAR(120) NOT NULL,
                `kategori_alat_lainnya` VARCHAR(150) NULL DEFAULT NULL,
                `subkategori_alat` VARCHAR(120) NULL DEFAULT NULL,
                `subkategori_alat_lainnya` VARCHAR(150) NULL DEFAULT NULL,
                `nama_produk` VARCHAR(200) NOT NULL,
                `brand` VARCHAR(150) NOT NULL,
                `model_tipe` VARCHAR(150) NULL DEFAULT NULL,
                `manufacturer` VARCHAR(180) NULL DEFAULT NULL,
                `negara_asal` VARCHAR(100) NULL DEFAULT NULL,
                `lokal_import` ENUM('Lokal', 'Import') NOT NULL DEFAULT 'Import',
                `spesifikasi` TEXT NULL,
                `harga_ekatalog` DECIMAL(18,2) NULL DEFAULT NULL,
                `harga_reguler` DECIMAL(18,2) NULL DEFAULT NULL,
                `link_ekatalog` VARCHAR(500) NULL DEFAULT NULL,
                `link_brosur` VARCHAR(500) NULL DEFAULT NULL,
                `garansi_produk` VARCHAR(150) NULL DEFAULT NULL,
                `keterangan_tambahan` TEXT NULL,
                `created_by_id` INT(11) NULL DEFAULT NULL,
                `created_by_name` VARCHAR(150) NOT NULL,
                `created_at` DATETIME NOT NULL,
                `updated_by_id` INT(11) NULL DEFAULT NULL,
                `updated_by_name` VARCHAR(150) NULL DEFAULT NULL,
                `updated_at` DATETIME NOT NULL,
                `deleted` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                INDEX `idx_kompetitor_deleted` (`deleted`),
                INDEX `idx_kompetitor_perusahaan` (`nama_perusahaan`(100)),
                INDEX `idx_kompetitor_kategori` (`kategori_alat`(80), `subkategori_alat`(80)),
                INDEX `idx_kompetitor_brand` (`brand`(100)),
                INDEX `idx_kompetitor_model` (`model_tipe`(100)),
                INDEX `idx_kompetitor_manufacturer` (`manufacturer`(100)),
                INDEX `idx_kompetitor_harga` (`harga_ekatalog`, `harga_reguler`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

            $ok = @$db->query($sql);
            if (!$ok) {
                $sqlUtf8 = str_replace('DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci', 'DEFAULT CHARSET=utf8', $sql);
                $ok = @$db->query($sqlUtf8);
            }
            if (!$ok) {
                $err = $db->error();
                $this->lastSchemaError = isset($err['message']) ? ($err['code'] . ': ' . $err['message']) : 'Gagal membuat tabel';
                log_message('error', 'Md_kompetitor DDL failed: ' . $this->lastSchemaError);
                $db->db_debug = $origDebug;
                return false;
            }
        }

        $db->db_debug = $origDebug;
        self::$tableChecked = true;
        return true;
    }

    private function _applyFilters($filters = [])
    {
        $this->db->where('deleted', 0);

        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $this->db->group_start();
            $this->db->like('nama_perusahaan', $q);
            $this->db->or_like('kategori_alat', $q);
            $this->db->or_like('kategori_alat_lainnya', $q);
            $this->db->or_like('subkategori_alat', $q);
            $this->db->or_like('subkategori_alat_lainnya', $q);
            $this->db->or_like('nama_produk', $q);
            $this->db->or_like('brand', $q);
            $this->db->or_like('model_tipe', $q);
            $this->db->or_like('manufacturer', $q);
            $this->db->or_like('negara_asal', $q);
            $this->db->or_like('spesifikasi', $q);
            $this->db->or_like('created_by_name', $q);
            $this->db->group_end();
        }

        $namaPerusahaan = trim((string)($filters['nama_perusahaan'] ?? ''));
        if ($namaPerusahaan !== '') {
            $this->db->like('nama_perusahaan', $namaPerusahaan);
        }

        $kategori = trim((string)($filters['kategori_alat'] ?? ''));
        if ($kategori !== '') {
            $this->db->where('kategori_alat', $kategori);
        }

        $subkategori = trim((string)($filters['subkategori_alat'] ?? ''));
        if ($subkategori !== '') {
            $this->db->where('subkategori_alat', $subkategori);
        }

        $brand = trim((string)($filters['brand'] ?? ''));
        if ($brand !== '') {
            $this->db->like('brand', $brand);
        }

        $model = trim((string)($filters['model_tipe'] ?? ''));
        if ($model !== '') {
            $this->db->like('model_tipe', $model);
        }

        $manufacturer = trim((string)($filters['manufacturer'] ?? ''));
        if ($manufacturer !== '') {
            $this->db->like('manufacturer', $manufacturer);
        }

        $lokalImport = trim((string)($filters['lokal_import'] ?? ''));
        if ($lokalImport === 'Lokal' || $lokalImport === 'Import') {
            $this->db->where('lokal_import', $lokalImport);
        }

        $hargaMin = $filters['harga_min'] ?? null;
        $hargaMax = $filters['harga_max'] ?? null;
        $hasMin = ($hargaMin !== null && $hargaMin !== '' && is_numeric($hargaMin));
        $hasMax = ($hargaMax !== null && $hargaMax !== '' && is_numeric($hargaMax));

        if ($hasMin && $hasMax) {
            $minVal = (float)$hargaMin;
            $maxVal = (float)$hargaMax;
            $this->db->group_start();
                $this->db->group_start();
                    $this->db->where('harga_ekatalog IS NOT NULL', null, false);
                    $this->db->where('harga_ekatalog >=', $minVal);
                    $this->db->where('harga_ekatalog <=', $maxVal);
                $this->db->group_end();
                $this->db->or_group_start();
                    $this->db->where('harga_reguler IS NOT NULL', null, false);
                    $this->db->where('harga_reguler >=', $minVal);
                    $this->db->where('harga_reguler <=', $maxVal);
                $this->db->group_end();
            $this->db->group_end();
        } elseif ($hasMin) {
            $minVal = (float)$hargaMin;
            $this->db->group_start();
                $this->db->where('harga_ekatalog >=', $minVal);
                $this->db->or_where('harga_reguler >=', $minVal);
            $this->db->group_end();
        } elseif ($hasMax) {
            $maxVal = (float)$hargaMax;
            $this->db->group_start();
                $this->db->group_start();
                    $this->db->where('harga_ekatalog IS NOT NULL', null, false);
                    $this->db->where('harga_ekatalog <=', $maxVal);
                $this->db->group_end();
                $this->db->or_group_start();
                    $this->db->where('harga_reguler IS NOT NULL', null, false);
                    $this->db->where('harga_reguler <=', $maxVal);
                $this->db->group_end();
            $this->db->group_end();
        }
    }

    public function getFiltered($filters = [])
    {
        $this->db->from($this->table);
        $this->_applyFilters($filters);
        $this->db->order_by('updated_at', 'DESC');
        $this->db->order_by('id', 'DESC');
        return $this->db->get()->result();
    }

    public function getById($id)
    {
        return $this->db->get_where($this->table, [
            'id'      => (int)$id,
            'deleted' => 0,
        ])->row();
    }

    public function insert($data)
    {
        $this->db->insert($this->table, $data);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        $this->db->where('id', (int)$id);
        $this->db->where('deleted', 0);
        return $this->db->update($this->table, $data);
    }

    public function softDelete($id, $deletedById = null, $deletedByName = null)
    {
        $payload = [
            'deleted'    => 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($deletedById !== null) {
            $payload['updated_by_id'] = (int)$deletedById;
        }
        if ($deletedByName !== null) {
            $payload['updated_by_name'] = $deletedByName;
        }
        $this->db->where('id', (int)$id);
        $this->db->where('deleted', 0);
        return $this->db->update($this->table, $payload);
    }

    public function getSummaryStats()
    {
        $totalProduk = (int)$this->db->where('deleted', 0)->count_all_results($this->table);

        $qPerusahaan = $this->db->select('COUNT(DISTINCT LOWER(TRIM(nama_perusahaan))) AS cnt', false)
            ->from($this->table)
            ->where('deleted', 0)
            ->get()
            ->row();
        $totalPerusahaan = $qPerusahaan ? (int)$qPerusahaan->cnt : 0;

        $qBrand = $this->db->select('COUNT(DISTINCT LOWER(TRIM(brand))) AS cnt', false)
            ->from($this->table)
            ->where('deleted', 0)
            ->where('brand !=', '')
            ->get()
            ->row();
        $totalBrand = $qBrand ? (int)$qBrand->cnt : 0;

        $qLatest = $this->db->select('MAX(updated_at) AS last_update', false)
            ->from($this->table)
            ->where('deleted', 0)
            ->get()
            ->row();
        $lastUpdate = ($qLatest && !empty($qLatest->last_update)) ? $qLatest->last_update : null;

        return [
            'total_produk'     => $totalProduk,
            'total_perusahaan' => $totalPerusahaan,
            'total_brand'      => $totalBrand,
            'last_update'      => $lastUpdate,
        ];
    }

    public function getDistinctSuggestions()
    {
        $fields = ['nama_perusahaan', 'brand', 'manufacturer', 'negara_asal'];
        $result = [];
        foreach ($fields as $f) {
            $rows = $this->db->distinct()
                ->select($f)
                ->from($this->table)
                ->where('deleted', 0)
                ->where($f . ' IS NOT NULL', null, false)
                ->where($f . ' !=', '')
                ->order_by($f, 'ASC')
                ->limit(200)
                ->get()
                ->result();
            $vals = [];
            foreach ($rows as $r) {
                $v = trim((string)$r->$f);
                if ($v !== '') {
                    $vals[] = $v;
                }
            }
            $result[$f] = $vals;
        }
        return $result;
    }
}
