<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_jadwal_instalasi extends CI_Model
{
    protected $table = 'jadwal_instalasi_unit';

    const FORM_CUSTOMER_URL = 'https://docs.google.com/forms/d/1hbzLy6yq-XnAHJooouzI6UFErwuPH6w292XNhK1aKjM/viewform?edit_requested=true';
    const SCHEMA_VERSION = '20261221_v8';
    const TARIF_UANG_SAKU = 110000;
    const TARIF_HOTEL_MALAM = 300000;
    const TARIF_BAGASI = 500000;
    const TARIF_PULSA = 20000;
    const TARIF_TRANSPORT_LOKASI = 100000;

    // Mapping kota/provinsi Indonesia -> kode bandara IATA untuk SerpAPI Google Flights
    protected static $airportCodes = [
        'jakarta' => 'CGK', 'dki jakarta' => 'CGK', 'bogor' => 'CGK', 'depok' => 'CGK', 'tangerang' => 'CGK', 'bekasi' => 'CGK', 'banten' => 'CGK', 'serang' => 'CGK',
        'bandung' => 'CGK', 'jawa barat' => 'CGK', 'cirebon' => 'KJT', 'tasikmalaya' => 'CGK',
        'semarang' => 'SRG', 'jawa tengah' => 'SRG', 'solo' => 'SOC', 'surakarta' => 'SOC',
        'yogyakarta' => 'YIA', 'jogja' => 'YIA', 'di yogyakarta' => 'YIA', 'sleman' => 'YIA', 'bantul' => 'YIA',
        'surabaya' => 'SUB', 'jawa timur' => 'SUB', 'sidoarjo' => 'SUB', 'malang' => 'MLG',
        'bandar lampung' => 'TKG', 'lampung' => 'TKG',
        'palembang' => 'PLM', 'sumatera selatan' => 'PLM',
        'jambi' => 'DJB', 'bengkulu' => 'BKS',
        'pekanbaru' => 'PKU', 'riau' => 'PKU',
        'batam' => 'BTH', 'kepulauan riau' => 'BTH',
        'padang' => 'PDG', 'sumatera barat' => 'PDG',
        'medan' => 'KNO', 'sumatera utara' => 'KNO',
        'banda aceh' => 'BTJ', 'aceh' => 'BTJ',
        'denpasar' => 'DPS', 'bali' => 'DPS',
        'mataram' => 'LOP', 'nusa tenggara barat' => 'LOP',
        'kupang' => 'KOE', 'nusa tenggara timur' => 'KOE',
        'pontianak' => 'PNK', 'kalimantan barat' => 'PNK',
        'palangkaraya' => 'PKY', 'kalimantan tengah' => 'PKY',
        'banjarmasin' => 'BDJ', 'kalimantan selatan' => 'BDJ',
        'balikpapan' => 'BPN', 'kalimantan timur' => 'BPN', 'samarinda' => 'AAP',
        'makassar' => 'UPG', 'sulawesi selatan' => 'UPG',
        'palu' => 'PLW', 'sulawesi tengah' => 'PLW',
        'kendari' => 'KDI', 'sulawesi tenggara' => 'KDI',
        'manado' => 'MDC', 'sulawesi utara' => 'MDC',
        'gorontalo' => 'GTO',
        'ambon' => 'AMQ', 'maluku' => 'AMQ',
        'jayapura' => 'DJJ', 'papua' => 'DJJ',
    ];

    // Koordinat kota/provinsi utama Indonesia (lat, lon) untuk estimasi jarak & efisiensi biaya.
    // shortcut: estimasi jarak lurus (Haversine) + tarif indikatif, upgrade ke API rute/tiket jika butuh harga real-time.
    protected static $cityCoords = [
        'jakarta' => [-6.2088, 106.8456],
        'dki jakarta' => [-6.2088, 106.8456],
        'bogor' => [-6.5971, 106.8060],
        'depok' => [-6.4025, 106.7942],
        'tangerang' => [-6.1783, 106.6319],
        'bekasi' => [-6.2383, 106.9756],
        'bandung' => [-6.9175, 107.6191],
        'jawa barat' => [-6.9175, 107.6191],
        'cirebon' => [-6.7320, 108.5523],
        'tasikmalaya' => [-7.3274, 108.2207],
        'semarang' => [-6.9667, 110.4167],
        'jawa tengah' => [-6.9667, 110.4167],
        'solo' => [-7.5755, 110.8243],
        'surakarta' => [-7.5755, 110.8243],
        'yogyakarta' => [-7.7956, 110.3695],
        'jogja' => [-7.7956, 110.3695],
        'di yogyakarta' => [-7.7956, 110.3695],
        'sleman' => [-7.7167, 110.3500],
        'bantul' => [-7.8897, 110.3289],
        'surabaya' => [-7.2575, 112.7521],
        'jawa timur' => [-7.2575, 112.7521],
        'malang' => [-7.9666, 112.6326],
        'sidoarjo' => [-7.4478, 112.7183],
        'banten' => [-6.1200, 106.1503],
        'serang' => [-6.1200, 106.1503],
        'bandar lampung' => [-5.4292, 105.2610],
        'lampung' => [-5.4292, 105.2610],
        'palembang' => [-2.9761, 104.7754],
        'sumatera selatan' => [-2.9761, 104.7754],
        'jambi' => [-1.6101, 103.6131],
        'bengkulu' => [-3.7928, 102.2608],
        'pekanbaru' => [0.5071, 101.4478],
        'riau' => [0.5071, 101.4478],
        'batam' => [1.0456, 104.0305],
        'kepulauan riau' => [0.9188, 104.4556],
        'padang' => [-0.9471, 100.4172],
        'sumatera barat' => [-0.9471, 100.4172],
        'medan' => [3.5952, 98.6722],
        'sumatera utara' => [3.5952, 98.6722],
        'banda aceh' => [5.5483, 95.3238],
        'aceh' => [5.5483, 95.3238],
        'denpasar' => [-8.6705, 115.2126],
        'bali' => [-8.6705, 115.2126],
        'mataram' => [-8.5833, 116.1167],
        'nusa tenggara barat' => [-8.5833, 116.1167],
        'kupang' => [-10.1772, 123.6070],
        'nusa tenggara timur' => [-10.1772, 123.6070],
        'pontianak' => [-0.0263, 109.3425],
        'kalimantan barat' => [-0.0263, 109.3425],
        'palangkaraya' => [-2.2161, 113.9139],
        'kalimantan tengah' => [-2.2161, 113.9139],
        'banjarmasin' => [-3.3186, 114.5944],
        'kalimantan selatan' => [-3.3186, 114.5944],
        'balikpapan' => [-1.2379, 116.8529],
        'samarinda' => [-0.5022, 117.1536],
        'kalimantan timur' => [-0.5022, 117.1536],
        'makassar' => [-5.1477, 119.4327],
        'sulawesi selatan' => [-5.1477, 119.4327],
        'palu' => [-0.8917, 119.8707],
        'sulawesi tengah' => [-0.8917, 119.8707],
        'kendari' => [-3.9985, 122.5129],
        'sulawesi tenggara' => [-3.9985, 122.5129],
        'manado' => [1.4748, 124.8421],
        'sulawesi utara' => [1.4748, 124.8421],
        'gorontalo' => [0.5435, 123.0568],
        'ambon' => [-3.6954, 128.1814],
        'maluku' => [-3.6954, 128.1814],
        'jayapura' => [-2.5916, 140.6690],
        'papua' => [-2.5916, 140.6690],
    ];

    /**
     * Cek versi schema sekali saja (1 PK lookup ~0.1ms). Hanya menjalankan CREATE/ALTER TABLE saat versi schema berubah,
     * sehingga tidak pernah menyebabkan MySQL Metadata Lock (MDL) di setiap request AJAX.
     */
    public function ensureTable()
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        // Fast-path: jika versi schema sudah terbaru di tabel config, langsung keluar tanpa SHOW/ALTER TABLE
        $verRow = @$this->db->query(
            "SELECT `config_value` FROM `jadwal_instalasi_config` WHERE `config_key` = 'schema_version' LIMIT 1"
        );
        if ($verRow && $verRow->num_rows() > 0 && $verRow->row()->config_value === self::SCHEMA_VERSION) {
            $this->db->db_debug = $origDebug;
            return;
        }

        if (!$this->db->table_exists($this->table)) {
            $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `kode_jadwal` VARCHAR(32) NOT NULL,
                `id_tiket` INT(11) DEFAULT NULL,
                `kode_tiket` VARCHAR(64) DEFAULT NULL,
                `jenis_po` ENUM('PO Mesin','PO Ukes & Upar','PO Kalibrasi') NOT NULL DEFAULT 'PO Mesin',
                `no_po` VARCHAR(100) DEFAULT NULL,
                `id_pelanggan` INT(11) DEFAULT NULL,
                `nama_customer` VARCHAR(200) NOT NULL,
                `alamat_customer` TEXT DEFAULT NULL,
                `provinsi` VARCHAR(100) DEFAULT NULL,
                `kota` VARCHAR(100) DEFAULT NULL,
                `unit_instalasi` VARCHAR(255) NOT NULL,
                `pihak_ketiga` VARCHAR(200) DEFAULT NULL,
                `catatan` TEXT DEFAULT NULL,
                `tanggal_mulai` DATE DEFAULT NULL,
                `tanggal_selesai` DATE DEFAULT NULL,
                `teknisi_id` INT(11) DEFAULT NULL,
                `visilab_jadwal_id` INT(11) DEFAULT NULL,
                `form_customer_sent_at` DATETIME DEFAULT NULL,
                `form_customer_catatan` TEXT DEFAULT NULL,
                `verif_visilab_by` INT(11) DEFAULT NULL,
                `verif_visilab_at` DATETIME DEFAULT NULL,
                `verif_teknisi_by` INT(11) DEFAULT NULL,
                `verif_teknisi_at` DATETIME DEFAULT NULL,
                `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
                `surat_dinas_id` INT(11) DEFAULT NULL,
                `surat_dinas_status` VARCHAR(32) NOT NULL DEFAULT 'belum',
                `surat_dinas_diajukan_by` INT(11) DEFAULT NULL,
                `surat_dinas_diajukan_at` DATETIME DEFAULT NULL,
                `surat_dinas_approved_by` INT(11) DEFAULT NULL,
                `surat_dinas_approved_at` DATETIME DEFAULT NULL,
                `surat_dinas_catatan_approval` TEXT DEFAULT NULL,
                `surat_dinas_nomor` VARCHAR(100) DEFAULT NULL,
                `surat_dinas_file` VARCHAR(255) DEFAULT NULL,
                `surat_dinas_ga_by` INT(11) DEFAULT NULL,
                `surat_dinas_ga_at` DATETIME DEFAULT NULL,
                `perlu_pesawat` TINYINT(1) NOT NULL DEFAULT 0,
                `opsi_jadwal_pesawat` TEXT DEFAULT NULL,
                `pesawat_nominal` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `pesawat_lampiran` VARCHAR(255) DEFAULT NULL,
                `pesawat_status` VARCHAR(32) NOT NULL DEFAULT 'tidak_perlu',
                `pesawat_kode_booking` VARCHAR(120) DEFAULT NULL,
                `pesawat_approved_by` INT(11) DEFAULT NULL,
                `pesawat_approved_at` DATETIME DEFAULT NULL,
                `perlu_hotel` TINYINT(1) NOT NULL DEFAULT 0,
                `hotel_nama` VARCHAR(200) DEFAULT NULL,
                `hotel_checkin` DATE DEFAULT NULL,
                `hotel_checkout` DATE DEFAULT NULL,
                `hotel_malam` INT(11) NOT NULL DEFAULT 0,
                `hotel_nominal` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `hotel_status` VARCHAR(32) NOT NULL DEFAULT 'tidak_perlu',
                `hotel_kode_booking` VARCHAR(120) DEFAULT NULL,
                `hotel_approved_by` INT(11) DEFAULT NULL,
                `hotel_approved_at` DATETIME DEFAULT NULL,
                `hari_dinas` INT(11) NOT NULL DEFAULT 1,
                `biaya_darat` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `biaya_bagasi` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `biaya_uang_saku` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `biaya_pulsa` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `biaya_transport_lokasi` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `biaya_lain` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `estimasi_biaya` DECIMAL(14,2) DEFAULT NULL,
                `akomodasi_status` VARCHAR(32) NOT NULL DEFAULT 'belum',
                `akomodasi_catatan` TEXT DEFAULT NULL,
                `akomodasi_verified_by` INT(11) DEFAULT NULL,
                `akomodasi_verified_at` DATETIME DEFAULT NULL,
                `biaya_approved_by` INT(11) DEFAULT NULL,
                `biaya_approved_at` DATETIME DEFAULT NULL,
                `biaya_approval_catatan` TEXT DEFAULT NULL,
                `moda_transport` VARCHAR(64) DEFAULT NULL,
                `akomodasi_stage` VARCHAR(32) NOT NULL DEFAULT 'belum',
                `pic_request_catatan` TEXT DEFAULT NULL,
                `pic_request_by` INT(11) DEFAULT NULL,
                `pic_request_at` DATETIME DEFAULT NULL,
                `opsi_acc_text` TEXT DEFAULT NULL,
                `opsi_acc_gdrive` TEXT DEFAULT NULL,
                `opsi_acc_by` INT(11) DEFAULT NULL,
                `opsi_acc_at` DATETIME DEFAULT NULL,
                `pilihan_pic_text` TEXT DEFAULT NULL,
                `pilihan_pic_by` INT(11) DEFAULT NULL,
                `pilihan_pic_at` DATETIME DEFAULT NULL,
                `pengajuan_acc_nominal` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `pengajuan_acc_gdrive` TEXT DEFAULT NULL,
                `pesawat_tiket_gdrive` TEXT DEFAULT NULL,
                `hotel_voucher_gdrive` TEXT DEFAULT NULL,
                `tiket_terbit_by` INT(11) DEFAULT NULL,
                `tiket_terbit_at` DATETIME DEFAULT NULL,
                `akomodasi_history` TEXT DEFAULT NULL,
                `notif_berangkat_sent_at` DATETIME DEFAULT NULL,
                `ceklis_toolkit` TINYINT(1) NOT NULL DEFAULT 0,
                `ceklis_dokumen` TINYINT(1) NOT NULL DEFAULT 0,
                `ceklis_bast` TINYINT(1) NOT NULL DEFAULT 0,
                `ceklis_kondisi_prima` TINYINT(1) NOT NULL DEFAULT 0,
                `ceklis_catatan` TEXT DEFAULT NULL,
                `ceklis_filled_by` INT(11) DEFAULT NULL,
                `ceklis_filled_at` DATETIME DEFAULT NULL,
                `dokumentasi` VARCHAR(255) DEFAULT NULL,
                `status` VARCHAR(32) NOT NULL DEFAULT 'draft',
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_by` INT(11) DEFAULT NULL,
                `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_kode_jadwal` (`kode_jadwal`),
                KEY `idx_tanggal` (`tanggal_mulai`, `tanggal_selesai`),
                KEY `idx_teknisi` (`teknisi_id`),
                KEY `idx_status` (`status`),
                KEY `idx_visilab_jadwal` (`visilab_jadwal_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            @$this->db->query($sql);
        } else {
            // Upgrade otomatis jika tabel sudah dibuat dari versi sebelumnya
            $existingCols = array_flip($this->db->list_fields($this->table));
            $addCols = [
                'id_tiket' => 'INT(11) DEFAULT NULL',
                'kode_tiket' => 'VARCHAR(64) DEFAULT NULL',
                'pihak_ketiga' => 'VARCHAR(200) DEFAULT NULL',
                'surat_dinas_id' => 'INT(11) DEFAULT NULL',
                'form_customer_catatan' => 'TEXT DEFAULT NULL',
                'surat_dinas_approved_by' => 'INT(11) DEFAULT NULL',
                'surat_dinas_approved_at' => 'DATETIME DEFAULT NULL',
                'surat_dinas_catatan_approval' => 'TEXT DEFAULT NULL',
                'surat_dinas_file' => 'VARCHAR(255) DEFAULT NULL',
                'surat_dinas_ga_by' => 'INT(11) DEFAULT NULL',
                'surat_dinas_ga_at' => 'DATETIME DEFAULT NULL',
                'pesawat_nominal' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'pesawat_lampiran' => 'VARCHAR(255) DEFAULT NULL',
                'pesawat_status' => "VARCHAR(32) NOT NULL DEFAULT 'tidak_perlu'",
                'pesawat_kode_booking' => 'VARCHAR(120) DEFAULT NULL',
                'pesawat_approved_by' => 'INT(11) DEFAULT NULL',
                'pesawat_approved_at' => 'DATETIME DEFAULT NULL',
                'perlu_hotel' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'hotel_nama' => 'VARCHAR(200) DEFAULT NULL',
                'hotel_checkin' => 'DATE DEFAULT NULL',
                'hotel_checkout' => 'DATE DEFAULT NULL',
                'hotel_malam' => 'INT(11) NOT NULL DEFAULT 0',
                'hotel_nominal' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'hotel_status' => "VARCHAR(32) NOT NULL DEFAULT 'tidak_perlu'",
                'hotel_kode_booking' => 'VARCHAR(120) DEFAULT NULL',
                'hotel_approved_by' => 'INT(11) DEFAULT NULL',
                'hotel_approved_at' => 'DATETIME DEFAULT NULL',
                'hari_dinas' => 'INT(11) NOT NULL DEFAULT 1',
                'biaya_darat' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'biaya_bagasi' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'biaya_uang_saku' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'biaya_pulsa' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'biaya_transport_lokasi' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'biaya_lain' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'biaya_approved_by' => 'INT(11) DEFAULT NULL',
                'biaya_approved_at' => 'DATETIME DEFAULT NULL',
                'biaya_approval_catatan' => 'TEXT DEFAULT NULL',
                'notif_berangkat_sent_at' => 'DATETIME DEFAULT NULL',
                'ceklis_toolkit' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'ceklis_dokumen' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'ceklis_bast' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'ceklis_kondisi_prima' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'ceklis_catatan' => 'TEXT DEFAULT NULL',
                'ceklis_filled_by' => 'INT(11) DEFAULT NULL',
                'ceklis_filled_at' => 'DATETIME DEFAULT NULL',
                'moda_transport' => 'VARCHAR(64) DEFAULT NULL',
                'akomodasi_stage' => "VARCHAR(32) NOT NULL DEFAULT 'belum'",
                'pic_request_catatan' => 'TEXT DEFAULT NULL',
                'pic_request_by' => 'INT(11) DEFAULT NULL',
                'pic_request_at' => 'DATETIME DEFAULT NULL',
                'opsi_acc_text' => 'TEXT DEFAULT NULL',
                'opsi_acc_gdrive' => 'TEXT DEFAULT NULL',
                'opsi_acc_by' => 'INT(11) DEFAULT NULL',
                'opsi_acc_at' => 'DATETIME DEFAULT NULL',
                'pilihan_pic_text' => 'TEXT DEFAULT NULL',
                'pilihan_pic_by' => 'INT(11) DEFAULT NULL',
                'pilihan_pic_at' => 'DATETIME DEFAULT NULL',
                'pengajuan_acc_nominal' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'pengajuan_acc_gdrive' => 'TEXT DEFAULT NULL',
                'pesawat_tiket_gdrive' => 'TEXT DEFAULT NULL',
                'hotel_voucher_gdrive' => 'TEXT DEFAULT NULL',
                'tiket_terbit_by' => 'INT(11) DEFAULT NULL',
                'tiket_terbit_at' => 'DATETIME DEFAULT NULL',
                'akomodasi_history' => 'TEXT DEFAULT NULL',
            ];
            foreach ($addCols as $col => $def) {
                if (!isset($existingCols[$col])) {
                    @$this->db->query("ALTER TABLE `{$this->table}` ADD COLUMN `{$col}` {$def}");
                }
            }
            // Pastikan kolom status menampung status SOP baru (ubah dari ENUM lama ke VARCHAR(32))
            @$this->db->query("ALTER TABLE `{$this->table}` MODIFY COLUMN `surat_dinas_status` VARCHAR(32) NOT NULL DEFAULT 'belum'");
            @$this->db->query("ALTER TABLE `{$this->table}` MODIFY COLUMN `akomodasi_status` VARCHAR(32) NOT NULL DEFAULT 'belum'");
            // Ubah kolom link dari VARCHAR(500) ke TEXT agar menampung banyak link opsi/e-tiket/voucher dari berbagai sumber
            @$this->db->query("ALTER TABLE `{$this->table}` MODIFY COLUMN `opsi_acc_gdrive` TEXT DEFAULT NULL");
            @$this->db->query("ALTER TABLE `{$this->table}` MODIFY COLUMN `pengajuan_acc_gdrive` TEXT DEFAULT NULL");
            @$this->db->query("ALTER TABLE `{$this->table}` MODIFY COLUMN `pesawat_tiket_gdrive` TEXT DEFAULT NULL");
            @$this->db->query("ALTER TABLE `{$this->table}` MODIFY COLUMN `hotel_voucher_gdrive` TEXT DEFAULT NULL");
        }

        if (!$this->db->table_exists('jadwal_instalasi_config')) {
            @$this->db->query("CREATE TABLE IF NOT EXISTS `jadwal_instalasi_config` (
                `config_key` VARCHAR(64) NOT NULL,
                `config_value` TEXT DEFAULT NULL,
                `updated_by` INT(11) DEFAULT NULL,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`config_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (!$this->db->table_exists('jadwal_instalasi_price_cache')) {
            @$this->db->query("CREATE TABLE IF NOT EXISTS `jadwal_instalasi_price_cache` (
                `cache_key` VARCHAR(128) NOT NULL,
                `provider` VARCHAR(24) NOT NULL DEFAULT 'serpapi',
                `payload` MEDIUMTEXT NOT NULL,
                `expires_at` DATETIME NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`cache_key`),
                KEY `idx_provider_created` (`provider`, `created_at`),
                KEY `idx_expires` (`expires_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        // Tandai schema up-to-date HANYA jika kolom-kolom kunci benar-benar sudah ada di tabel
        $afterCols = $this->db->table_exists($this->table) ? array_flip($this->db->list_fields($this->table)) : [];
        if (isset($afterCols['id_tiket'], $afterCols['surat_dinas_id'], $afterCols['akomodasi_stage'], $afterCols['ceklis_filled_at'])) {
            @$this->db->query(
                "INSERT INTO `jadwal_instalasi_config` (`config_key`, `config_value`, `updated_at`) VALUES ('schema_version', ?, NOW())
                 ON DUPLICATE KEY UPDATE `config_value` = VALUES(`config_value`), `updated_at` = NOW()",
                [self::SCHEMA_VERSION]
            );
        }

        $this->db->db_debug = $origDebug;
    }

    private function sanitizeFields($data)
    {
        static $cachedFields = null;
        if ($cachedFields === null) {
            $cachedFields = array_flip($this->db->list_fields($this->table));
        }
        return array_intersect_key($data, $cachedFields);
    }

    /**
     * Ringkasan ringan (<2ms) untuk realtime auto-sync di browser tanpa perlu refresh F5.
     */
    public function getSyncSignature()
    {
        $this->ensureTable();
        $row = $this->db->select('COUNT(*) as total, COALESCE(MAX(COALESCE(updated_at, created_at)), "") as last_mod', false)
            ->from($this->table)
            ->get()
            ->row();
        return [
            'total' => $row ? (int) $row->total : 0,
            'last_mod' => $row ? (string) $row->last_mod : '',
        ];
    }

    public function generateKode()
    {
        $prefix = 'INST-' . date('Ym') . '-';
        $row = $this->db->select('kode_jadwal')
            ->from($this->table)
            ->like('kode_jadwal', $prefix, 'after')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get()
            ->row();
        $next = 1;
        if ($row && preg_match('/(\d+)$/', $row->kode_jadwal, $m)) {
            $next = (int) $m[1] + 1;
        }
        return $prefix . str_pad($next, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Aturan H-3: tanggal mulai minimal 3 hari dari hari ini.
     */
    public static function isValidHMinus3($tanggalMulai, $today = null)
    {
        if (empty($tanggalMulai)) {
            return false;
        }
        $base = $today ? strtotime($today) : strtotime(date('Y-m-d'));
        $minDate = strtotime('+3 days', $base);
        $target = strtotime($tanggalMulai);
        return $target !== false && $target >= $minDate;
    }

    /**
     * Hitung jumlah hari dinas inklusif (minimal 1 hari).
     */
    public static function countHariDinas($startDate, $endDate = null)
    {
        if (empty($startDate)) {
            return 1;
        }
        $s = strtotime($startDate);
        $e = !empty($endDate) ? strtotime($endDate) : $s;
        if ($s === false || $e === false || $e < $s) {
            return 1;
        }
        return max(1, (int) round(($e - $s) / 86400) + 1);
    }

    /**
     * Hitung Rincian Biaya Dinas sesuai SOP:
     * - Uang Saku & Makan: Rp 110.000 / hari
     * - Hotel / Penginapan: Rp 300.000 / malam (jika perlu hotel)
     * - Bagasi: Rp 500.000 (opsional via checkbox perlu_bagasi)
     * - Pulsa: Rp 20.000, Transport Lokal: Rp 100.000
     */
    public static function calculateSopBiayaDinas($input)
    {
        $hari = max(1, (int) ($input['hari_dinas'] ?? 1));
        $perluPesawat = !empty($input['perlu_pesawat']) ? 1 : 0;
        $perluHotel = !empty($input['perlu_hotel']) ? 1 : 0;
        $hasBagasiFlag = array_key_exists('perlu_bagasi', $input);
        $perluBagasi = $hasBagasiFlag ? (!empty($input['perlu_bagasi']) ? 1 : 0) : ((float) ($input['biaya_bagasi'] ?? 0) > 0 ? 1 : 0);

        $pesawat = $perluPesawat ? max(0, (float) ($input['pesawat_nominal'] ?? 0)) : 0;
        $darat = max(0, (float) ($input['biaya_darat'] ?? 0));
        $hotelMalam = $perluHotel ? max(1, (int) ($input['hotel_malam'] ?? max($hari - 1, 1))) : 0;
        $hotel = $perluHotel ? max(0, (float) ($input['hotel_nominal'] ?? ($hotelMalam * self::TARIF_HOTEL_MALAM))) : 0;

        if ($perluBagasi) {
            $bagasi = isset($input['biaya_bagasi']) && $input['biaya_bagasi'] !== '' && (float) $input['biaya_bagasi'] > 0
                ? (float) $input['biaya_bagasi']
                : self::TARIF_BAGASI;
        } else {
            $bagasi = 0;
        }

        $uangSaku = isset($input['biaya_uang_saku']) && $input['biaya_uang_saku'] !== ''
            ? max(0, (float) $input['biaya_uang_saku'])
            : ($hari * self::TARIF_UANG_SAKU);
        $pulsa = isset($input['biaya_pulsa']) && $input['biaya_pulsa'] !== ''
            ? max(0, (float) $input['biaya_pulsa'])
            : self::TARIF_PULSA;
        $transportLokasi = isset($input['biaya_transport_lokasi']) && $input['biaya_transport_lokasi'] !== ''
            ? max(0, (float) $input['biaya_transport_lokasi'])
            : self::TARIF_TRANSPORT_LOKASI;
        $lain = max(0, (float) ($input['biaya_lain'] ?? 0));

        $total = $pesawat + $darat + $hotel + $bagasi + $uangSaku + $pulsa + $transportLokasi + $lain;

        return [
            'hari_dinas' => $hari,
            'perlu_pesawat' => $perluPesawat,
            'pesawat_nominal' => $pesawat,
            'perlu_hotel' => $perluHotel,
            'hotel_malam' => $hotelMalam,
            'hotel_nominal' => $hotel,
            'perlu_bagasi' => $perluBagasi,
            'biaya_darat' => $darat,
            'biaya_bagasi' => $bagasi,
            'biaya_uang_saku' => $uangSaku,
            'biaya_pulsa' => $pulsa,
            'biaya_transport_lokasi' => $transportLokasi,
            'biaya_lain' => $lain,
            'total' => $total,
        ];
    }

    public function getById($id)
    {
        $this->ensureTable();
        $hasTiket = $this->db->table_exists('tiket');
        $hasSd = $this->db->table_exists('surat_pd_dinas');
        $tiketSelect = '';
        if ($hasTiket) {
            $tf = array_flip($this->db->list_fields('tiket'));
            if (isset($tf['kode_tiket'])) $tiketSelect .= ', t.kode_tiket as tiket_kode_ref';
            if (isset($tf['status_surat_dinas'])) $tiketSelect .= ', t.status_surat_dinas as tiket_status_surat_dinas';
            if (isset($tf['file_surat_dinas'])) $tiketSelect .= ', t.file_surat_dinas as tiket_file_surat_dinas';
        }
        $sdSelect = '';
        if ($hasSd) {
            $sf = array_flip($this->db->list_fields('surat_pd_dinas'));
            if (isset($sf['kode'])) $sdSelect .= ', sd.kode as sd_ref_kode';
            if (isset($sf['perihal'])) $sdSelect .= ', sd.perihal as sd_ref_perihal';
            if (isset($sf['lokasi_dinas'])) $sdSelect .= ', sd.lokasi_dinas as sd_ref_lokasi';
            if (isset($sf['tgl_dinas'])) $sdSelect .= ', sd.tgl_dinas as sd_ref_tgl_mulai';
            if (isset($sf['tgl_dinas_akhir'])) $sdSelect .= ', sd.tgl_dinas_akhir as sd_ref_tgl_akhir';
            if (isset($sf['lampiran'])) $sdSelect .= ', sd.lampiran as sd_ref_lampiran';
            if (isset($sf['nama_karyawan'])) $sdSelect .= ', sd.nama_karyawan as sd_ref_karyawan';
        }

        $pFields = $this->db->table_exists('pengguna') ? array_flip($this->db->list_fields('pengguna')) : [];
        $hpSelect = isset($pFields['no_hp']) ? ', p.no_hp as teknisi_hp' : '';

        $this->db->select(
            'j.*, '
            . 'p.nama as teknisi_nama' . $hpSelect . ', '
            . 'pv.nama as verif_visilab_nama, pt.nama as verif_teknisi_nama, '
            . 'pc.nama as created_by_nama, '
            . 'psd.nama as surat_dinas_approved_nama, pga.nama as surat_dinas_ga_nama, '
            . 'pa.nama as akomodasi_verified_nama, pba.nama as biaya_approved_nama, '
            . 'pck.nama as ceklis_filled_nama, '
            . 'ppr.nama as pic_request_nama, poa.nama as opsi_acc_nama, '
            . 'ppp.nama as pilihan_pic_nama, ptt.nama as tiket_terbit_nama'
            . $tiketSelect . $sdSelect
        )
            ->from($this->table . ' j')
            ->join('pengguna p', 'p.pengguna_id = j.teknisi_id', 'left')
            ->join('pengguna pv', 'pv.pengguna_id = j.verif_visilab_by', 'left')
            ->join('pengguna pt', 'pt.pengguna_id = j.verif_teknisi_by', 'left')
            ->join('pengguna pc', 'pc.pengguna_id = j.created_by', 'left')
            ->join('pengguna psd', 'psd.pengguna_id = j.surat_dinas_approved_by', 'left')
            ->join('pengguna pga', 'pga.pengguna_id = j.surat_dinas_ga_by', 'left')
            ->join('pengguna pa', 'pa.pengguna_id = j.akomodasi_verified_by', 'left')
            ->join('pengguna pba', 'pba.pengguna_id = j.biaya_approved_by', 'left')
            ->join('pengguna pck', 'pck.pengguna_id = j.ceklis_filled_by', 'left')
            ->join('pengguna ppr', 'ppr.pengguna_id = j.pic_request_by', 'left')
            ->join('pengguna poa', 'poa.pengguna_id = j.opsi_acc_by', 'left')
            ->join('pengguna ppp', 'ppp.pengguna_id = j.pilihan_pic_by', 'left')
            ->join('pengguna ptt', 'ptt.pengguna_id = j.tiket_terbit_by', 'left');
        if ($hasTiket) {
            $this->db->join('tiket t', 't.id_tiket = j.id_tiket', 'left');
        }
        if ($hasSd) {
            $this->db->join('surat_pd_dinas sd', 'sd.id = j.surat_dinas_id', 'left');
        }
        return $this->db->where('j.id', (int) $id)->get()->row();
    }

    /**
     * Tarik daftar Surat Dinas dari tabel modul eksisting (surat_pd_dinas) agar tidak ada pengajuan double.
     */
    public function getSuratDinasList($limit = 150)
    {
        if (!$this->db->table_exists('surat_pd_dinas')) {
            return [];
        }
        $fields = array_flip($this->db->list_fields('surat_pd_dinas'));
        $cols = ['sd.id'];
        foreach (['kode', 'perihal', 'lokasi_dinas', 'tgl_dinas', 'tgl_dinas_akhir', 'lampiran', 'nama_karyawan', 'id_pengguna'] as $c) {
            if (isset($fields[$c])) {
                $cols[] = 'sd.' . $c;
            }
        }
        $this->db->select(implode(', ', $cols) . ', p.nama as pengaju_nama', false)
            ->from('surat_pd_dinas sd')
            ->join('pengguna p', 'p.pengguna_id = sd.id_pengguna', 'left')
            ->order_by('sd.id', 'DESC')
            ->limit((int) $limit);
        return $this->db->get()->result();
    }

    /**
     * Ambil daftar Job Tiket aktif untuk ditautkan agar tidak double input dengan Ticketing.
     */
    public function getActiveTikets($limit = 150)
    {
        if (!$this->db->table_exists('tiket')) {
            return [];
        }
        $tFields = array_flip($this->db->list_fields('tiket'));
        $pFields = $this->db->table_exists('pelanggan') ? array_flip($this->db->list_fields('pelanggan')) : [];

        $sel = 't.id_tiket, t.kode_tiket, t.subject, t.id_pelanggan, t.id_penerima, t.status_surat_dinas, t.file_surat_dinas';
        if (isset($tFields['pelanggan'])) {
            $sel .= ', COALESCE(pel.identitas_pelanggan, t.pelanggan) as nama_pelanggan';
        } else {
            $sel .= ', pel.identitas_pelanggan as nama_pelanggan';
        }
        if (isset($pFields['alamat'])) $sel .= ', pel.alamat as pelanggan_alamat';
        if (isset($pFields['kota'])) $sel .= ', pel.kota as pelanggan_kota';
        if (isset($pFields['provinsi'])) $sel .= ', pel.provinsi as pelanggan_provinsi';

        $this->db->select($sel, false)
            ->from('tiket t')
            ->join('pelanggan pel', 'pel.id_pelanggan = t.id_pelanggan', 'left');
        if (isset($tFields['status_data'])) {
            $this->db->where('t.status_data', 1);
        }
        if (isset($tFields['status_tiket'])) {
            $this->db->where('t.status_tiket !=', 4);
        }
        return $this->db->order_by('t.id_tiket', 'DESC')->limit((int) $limit)->get()->result();
    }

    public function getList($filters = [])
    {
        $this->ensureTable();
        $this->db->select('j.*, p.nama as teknisi_nama')
            ->from($this->table . ' j')
            ->join('pengguna p', 'p.pengguna_id = j.teknisi_id', 'left');

        if (!empty($filters['status'])) {
            $this->db->where('j.status', $filters['status']);
        }
        if (!empty($filters['teknisi_id'])) {
            $this->db->where('j.teknisi_id', (int) $filters['teknisi_id']);
        }
        if (!empty($filters['month']) && !empty($filters['year'])) {
            $m = str_pad((int) $filters['month'], 2, '0', STR_PAD_LEFT);
            $y = (int) $filters['year'];
            $start = "$y-$m-01";
            $end = date('Y-m-t', strtotime($start));
            $this->db->where("(j.tanggal_mulai BETWEEN '$start' AND '$end' OR (j.tanggal_mulai IS NULL AND j.created_at BETWEEN '$start 00:00:00' AND '$end 23:59:59'))", null, false);
        } elseif (!empty($filters['year'])) {
            $y = (int) $filters['year'];
            $this->db->where("(YEAR(j.tanggal_mulai) = $y OR (j.tanggal_mulai IS NULL AND YEAR(j.created_at) = $y))", null, false);
        }

        $this->db->order_by('COALESCE(j.tanggal_mulai, DATE(j.created_at))', 'DESC', false);
        $this->db->order_by('j.id', 'DESC');
        return $this->db->get()->result();
    }

    /**
     * Ambil daftar jadwal yang sedang membutuhkan tindakan/approval dari user saat ini.
     */
    public function getApprovalQueue($roles)
    {
        $this->ensureTable();
        $all = $this->db->select('j.*, p.nama as teknisi_nama')
            ->from($this->table . ' j')
            ->join('pengguna p', 'p.pengguna_id = j.teknisi_id', 'left')
            ->where_not_in('j.status', ['selesai', 'batal'])
            ->order_by('COALESCE(j.tanggal_mulai, DATE(j.created_at))', 'ASC', false)
            ->get()
            ->result();

        $queue = [];
        foreach ($all as $r) {
            $tasks = [];
            $isPoMesin = (strcasecmp(trim((string) ($r->jenis_po ?? '')), 'PO Mesin') === 0);
            if ($r->status === 'rencana' && !$r->verif_visilab_at) {
                if ($isPoMesin && (!empty($roles['is_head_tech']) || !empty($roles['is_admin']))) {
                    $tasks[] = 'Verifikasi Kelayakan (Head of Technician)';
                } elseif (!$isPoMesin && (!empty($roles['is_visilab_cro']) || !empty($roles['is_admin']))) {
                    $tasks[] = 'Verifikasi Kelayakan (Admin Visilab)';
                }
            }
            if ($r->status === 'rencana' && !$r->verif_teknisi_at && (!empty($roles['is_teknisi']) || !empty($roles['is_admin']))) {
                $tasks[] = 'Verifikasi Kelayakan (Teknisi)';
            }
            if ((int) $r->is_locked === 1 && empty($r->id_tiket) && (!empty($roles['is_visilab_cro']) || !empty($roles['is_head_tech']) || !empty($roles['is_admin']))) {
                $tasks[] = 'Buat Job Tiket';
            }

            // Alur 6 langkah pemesanan Akomodasi & Transportasi (PIC <-> Bu Mulya <-> Pak Rangga)
            $stage = !empty($r->akomodasi_stage) ? $r->akomodasi_stage : 'belum';
            if ((int) $r->is_locked === 1 && $stage === 'minta_opsi' && !empty($roles['is_accounting'])) {
                $tasks[] = 'Carikan Opsi Tiket/Hotel & Link Opsi (Bu Mulya)';
            }
            if ((int) $r->is_locked === 1 && $stage === 'opsi_tersedia') {
                $isPoMesin = (strcasecmp(trim((string) ($r->jenis_po ?? '')), 'PO Mesin') === 0);
                if ($isPoMesin && (!empty($roles['is_head_tech']) || !empty($roles['is_admin']))) {
                    $tasks[] = 'Pilih Opsi Jadwal Tiket/Hotel (Head of Technician)';
                } elseif (!$isPoMesin && (!empty($roles['is_visilab_cro']) || !empty($roles['is_admin']))) {
                    $tasks[] = 'Pilih Opsi Jadwal Tiket/Hotel (Admin Visilab)';
                }
            }
            if ((int) $r->is_locked === 1 && in_array($stage, ['dipilih_pic', 'ditolak'], true) && !empty($roles['is_accounting'])) {
                $tasks[] = 'Ajukan Nominal & Persetujuan Pemesanan ke Pak Rangga (Bu Mulya)';
            }
            if ((int) $r->is_locked === 1 && $stage === 'menunggu_rangga' && !empty($roles['is_head_accounting'])) {
                $tasks[] = 'Persetujuan Pemesanan Tiket & Hotel (Head of Accounting / Pak Rangga)';
            }
            if ((int) $r->is_locked === 1 && $stage === 'disetujui_rangga' && !empty($roles['is_accounting'])) {
                $tasks[] = 'Pesan Tiket/Hotel & Kirim Link E-Tiket/Voucher (Bu Mulya)';
            }
            if ((int) $r->is_locked === 1 && empty($r->ceklis_filled_at)
                && ((!empty($roles['is_teknisi']) && (int) $r->teknisi_id === (int) ($roles['uid'] ?? 0)) || !empty($roles['is_admin']))) {
                $tasks[] = 'Isi Ceklis Kesiapan Pra-Berangkat (Teknisi)';
            }
            if (!empty($tasks)) {
                $r->pending_tasks = $tasks;
                $queue[] = $r;
            }
        }
        return $queue;
    }

    public function getCalendarEvents($year, $rangeStart = null, $rangeEnd = null)
    {
        $this->ensureTable();
        $y = (int) $year;
        $start = ($rangeStart && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rangeStart)) ? $rangeStart : "$y-01-01";
        $end = ($rangeEnd && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rangeEnd)) ? $rangeEnd : "$y-12-31";
        return $this->db->select('j.*, p.nama as teknisi_nama')
            ->from($this->table . ' j')
            ->join('pengguna p', 'p.pengguna_id = j.teknisi_id', 'left')
            ->where('j.tanggal_mulai IS NOT NULL', null, false)
            ->where('j.status !=', 'batal')
            ->where('j.tanggal_mulai <=', $end)
            ->where('COALESCE(j.tanggal_selesai, j.tanggal_mulai) >= ' . $this->db->escape($start), null, false)
            ->order_by('j.tanggal_mulai', 'ASC')
            ->get()
            ->result();
    }

    public function insert($data)
    {
        $this->ensureTable();
        $clean = $this->sanitizeFields($data);
        $ok = $this->db->insert($this->table, $clean);
        if (!$ok) {
            $err = $this->db->error();
            log_message('error', '[JADWAL_INSTALASI INSERT ERROR] ' . json_encode($err));
            return 0;
        }
        return (int) $this->db->insert_id();
    }

    public function update($id, $data)
    {
        $this->ensureTable();
        $clean = $this->sanitizeFields($data);
        if (empty($clean)) {
            return true;
        }
        return $this->db->where('id', (int) $id)->update($this->table, $clean);
    }

    /**
     * Cek bentrok teknisi di jadwal_instalasi_unit DAN visilab_jadwal.
     */
    public function checkTeknisiConflict($teknisiId, $startDate, $endDate = null, $excludeId = null, $excludeVisilabId = null)
    {
        $this->ensureTable();
        $teknisiId = (int) $teknisiId;
        if ($teknisiId <= 0 || empty($startDate)) {
            return false;
        }
        $endDate = !empty($endDate) ? $endDate : $startDate;

        // 1. Cek di jadwal_instalasi_unit (1 hari hanya boleh 1 tempat untuk 1 orang)
        $this->db->select('id, kode_jadwal, nama_customer, tanggal_mulai, tanggal_selesai')
            ->from($this->table)
            ->where('teknisi_id', $teknisiId)
            ->where('status !=', 'batal')
            ->where('tanggal_mulai IS NOT NULL', null, false)
            ->where('tanggal_mulai <= ' . $this->db->escape($endDate), null, false)
            ->where('COALESCE(tanggal_selesai, tanggal_mulai) >= ' . $this->db->escape($startDate), null, false);
        if ($excludeId) {
            $this->db->where('id !=', (int) $excludeId);
        }
        $c1 = $this->db->get()->row();
        if ($c1) {
            $tglInfo = $c1->tanggal_mulai . ($c1->tanggal_selesai && $c1->tanggal_selesai !== $c1->tanggal_mulai ? ' s/d ' . $c1->tanggal_selesai : '');
            return [
                'source' => 'Jadwal Instalasi',
                'label' => $c1->kode_jadwal . ' - ' . $c1->nama_customer . ' (' . $tglInfo . ')'
            ];
        }

        // 2. Cek di visilab_jadwal (baik sebagai teknisi maupun penguji, integrasi kalender Visilab)
        if ($this->db->table_exists('visilab_jadwal')) {
            $fields = $this->db->list_fields('visilab_jadwal');
            $hasRange = in_array('tanggal_mulai', $fields, true);
            $hasPenguji = in_array('penguji_id', $fields, true);
            $startCol = $hasRange ? 'COALESCE(tanggal_mulai, tanggal)' : 'tanggal';
            $endCol = (in_array('tanggal_selesai', $fields, true) && $hasRange)
                ? 'COALESCE(tanggal_selesai, tanggal_mulai, tanggal)'
                : $startCol;

            $this->db->select('id, jenis_jadwal, lokasi_alamat')
                ->from('visilab_jadwal');
            if ($hasPenguji) {
                $this->db->group_start()
                    ->where('teknisi_id', $teknisiId)
                    ->or_where('penguji_id', $teknisiId)
                    ->group_end();
            } else {
                $this->db->where('teknisi_id', $teknisiId);
            }
            $this->db->where("$startCol IS NOT NULL", null, false)
                ->where("$startCol <= " . $this->db->escape($endDate), null, false)
                ->where("$endCol >= " . $this->db->escape($startDate), null, false);
            if ($excludeVisilabId) {
                $this->db->where('id !=', (int) $excludeVisilabId);
            }
            $c2 = $this->db->get()->row();
            if ($c2) {
                return [
                    'source' => 'Kalender Visilab',
                    'label' => trim(($c2->jenis_jadwal ?: 'Jadwal Visilab') . ' - ' . substr((string) $c2->lokasi_alamat, 0, 40))
                ];
            }
        }

        return false;
    }

    /**
     * Sinkronisasi jadwal terkunci ke tabel visilab_jadwal agar tampil di kalender Visilab & anti-bentrok.
     */
    public function syncToVisilabJadwal($row)
    {
        if (!$row || empty($row->tanggal_mulai) || !$this->db->table_exists('visilab_jadwal')) {
            return null;
        }
        $fields = array_flip($this->db->list_fields('visilab_jadwal'));
        $payload = array_intersect_key([
            'jenis_jadwal' => 'Instalasi - ' . $row->jenis_po,
            'teknisi_id' => $row->teknisi_id,
            'lokasi_pelanggan_id' => $row->id_pelanggan,
            'provinsi' => $row->provinsi,
            'kab_kota' => $row->kota,
            'lokasi_alamat' => $row->nama_customer . ($row->alamat_customer ? ' - ' . $row->alamat_customer : ''),
            'tanggal' => $row->tanggal_mulai,
            'tanggal_mulai' => $row->tanggal_mulai,
            'tanggal_selesai' => $row->tanggal_selesai ?: $row->tanggal_mulai,
            'status' => $row->status === 'selesai' ? 'Selesai' : 'On Proses',
        ], $fields);

        if (!empty($row->visilab_jadwal_id)) {
            $this->db->where('id', (int) $row->visilab_jadwal_id)->update('visilab_jadwal', $payload);
            return (int) $row->visilab_jadwal_id;
        }

        $this->db->insert('visilab_jadwal', $payload);
        $vjId = (int) $this->db->insert_id();
        if ($vjId > 0) {
            $this->update($row->id, ['visilab_jadwal_id' => $vjId]);
        }
        return $vjId;
    }

    /**
     * Deteksi lokasi terakhir teknisi sebelum tanggal target (dari jadwal_instalasi_unit & visilab_jadwal).
     */
    public function getTeknisiLastLocation($teknisiId, $beforeDate, $excludeId = null)
    {
        $teknisiId = (int) $teknisiId;
        $windowStart = date('Y-m-d', strtotime($beforeDate . ' -14 days'));
        $candidates = [];

        $this->db->select('kota, provinsi, nama_customer, COALESCE(tanggal_selesai, tanggal_mulai) as tgl_akhir', false)
            ->from($this->table)
            ->where('teknisi_id', $teknisiId)
            ->where('status !=', 'batal')
            ->where('tanggal_mulai IS NOT NULL', null, false)
            ->where('COALESCE(tanggal_selesai, tanggal_mulai) <= ' . $this->db->escape($beforeDate), null, false)
            ->where('COALESCE(tanggal_selesai, tanggal_mulai) >= ' . $this->db->escape($windowStart), null, false);
        if ($excludeId) {
            $this->db->where('id !=', (int) $excludeId);
        }
        $r1 = $this->db->order_by('tgl_akhir', 'DESC')->limit(1)->get()->row();
        if ($r1 && (!empty($r1->kota) || !empty($r1->provinsi))) {
            $candidates[] = [
                'kota' => $r1->kota ?: $r1->provinsi,
                'provinsi' => $r1->provinsi ?: '',
                'tanggal' => $r1->tgl_akhir,
                'sumber' => 'Instalasi: ' . $r1->nama_customer
            ];
        }

        if ($this->db->table_exists('visilab_jadwal')) {
            $fields = $this->db->list_fields('visilab_jadwal');
            if (in_array('kab_kota', $fields, true) || in_array('provinsi', $fields, true)) {
                $endCol = in_array('tanggal_selesai', $fields, true)
                    ? 'COALESCE(tanggal_selesai, tanggal_mulai, tanggal)'
                    : (in_array('tanggal_mulai', $fields, true) ? 'COALESCE(tanggal_mulai, tanggal)' : 'tanggal');
                $r2 = $this->db->select('kab_kota, provinsi, lokasi_alamat, ' . $endCol . ' as tgl_akhir', false)
                    ->from('visilab_jadwal')
                    ->where('teknisi_id', $teknisiId)
                    ->where("$endCol <= " . $this->db->escape($beforeDate), null, false)
                    ->where("$endCol >= " . $this->db->escape($windowStart), null, false)
                    ->order_by('tgl_akhir', 'DESC')
                    ->limit(1)
                    ->get()
                    ->row();
                if ($r2 && (!empty($r2->kab_kota) || !empty($r2->provinsi))) {
                    $candidates[] = [
                        'kota' => $r2->kab_kota ?: $r2->provinsi,
                        'provinsi' => $r2->provinsi ?: '',
                        'tanggal' => $r2->tgl_akhir,
                        'sumber' => 'Visilab: ' . substr((string) $r2->lokasi_alamat, 0, 35)
                    ];
                }
            }
        }

        if (!empty($candidates)) {
            usort($candidates, function ($a, $b) {
                return strcmp($b['tanggal'], $a['tanggal']);
            });
            return $candidates[0];
        }

        return [
            'kota' => 'Jakarta',
            'provinsi' => 'DKI Jakarta',
            'tanggal' => null,
            'sumber' => 'Basecamp / Kantor Pusat'
        ];
    }

    public static function resolveCoords($kota, $provinsi = '')
    {
        $tries = [strtolower(trim((string) $kota)), strtolower(trim((string) $provinsi))];
        foreach ($tries as $raw) {
            if ($raw === '') {
                continue;
            }
            $clean = trim(preg_replace('/^(kota|kabupaten|kab\.?|adm\.?)\s+/i', '', $raw));
            if (isset(self::$cityCoords[$clean])) {
                return self::$cityCoords[$clean];
            }
            foreach (self::$cityCoords as $key => $coords) {
                if (strpos($clean, $key) !== false || strpos($key, $clean) !== false) {
                    return $coords;
                }
            }
        }
        return self::$cityCoords['jakarta'];
    }

    public static function haversineKm($lat1, $lon1, $lat2, $lon2)
    {
        $R = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
        return round($R * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    /**
     * Ambil rata-rata biaya transport & hotel real dari jadwal yang sudah disetujui untuk kota tujuan yang sama.
     */
    public function getHistoricalCityAvg($targetKota)
    {
        $kota = trim((string) $targetKota);
        if ($kota === '') {
            return null;
        }
        $this->ensureTable();
        $row = $this->db->select('COUNT(*) as cnt, AVG(pesawat_nominal + biaya_darat) as avg_transport, AVG(CASE WHEN perlu_hotel = 1 AND hotel_malam > 0 THEN hotel_nominal / hotel_malam ELSE NULL END) as avg_hotel_malam', false)
            ->from($this->table)
            ->where('akomodasi_status', 'disetujui')
            ->like('kota', $kota)
            ->where('(pesawat_nominal + biaya_darat) > 0', null, false)
            ->get()
            ->row();
        if ($row && (int) $row->cnt > 0 && (float) $row->avg_transport > 0) {
            return [
                'count' => (int) $row->cnt,
                'avg_transport' => (int) round((float) $row->avg_transport),
                'avg_hotel_malam' => $row->avg_hotel_malam ? (int) round((float) $row->avg_hotel_malam) : null,
            ];
        }
        return null;
    }

    public static function resolveAirportCode($kota, $provinsi = '')
    {
        $tries = [strtolower(trim((string) $kota)), strtolower(trim((string) $provinsi))];
        foreach ($tries as $raw) {
            if ($raw === '') continue;
            $clean = trim(preg_replace('/^(kota|kabupaten|kab\.?|adm\.?)\s+/i', '', $raw));
            if (isset(self::$airportCodes[$clean])) {
                return self::$airportCodes[$clean];
            }
            foreach (self::$airportCodes as $key => $iata) {
                if (strpos($clean, $key) !== false || strpos($key, $clean) !== false) {
                    return $iata;
                }
            }
        }
        return 'CGK';
    }

    protected function httpGetJson($url, $timeoutSec = 4)
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => $timeoutSec,
                CURLOPT_CONNECTTIMEOUT => min(3, $timeoutSec),
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_USERAGENT => 'VisiyosindoOffice/1.0',
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($body !== false && $code >= 200 && $code < 300) {
                return json_decode($body, true);
            }
            return null;
        }
        $ctx = stream_context_create(['http' => ['timeout' => $timeoutSec, 'header' => "User-Agent: VisiyosindoOffice/1.0\r\n"]]);
        $body = @file_get_contents($url, false, $ctx);
        return $body ? json_decode($body, true) : null;
    }

    public function getConfig($key, $default = '')
    {
        $this->ensureTable();
        $row = $this->db->get_where('jadwal_instalasi_config', ['config_key' => $key])->row();
        if ($row && $row->config_value !== null && $row->config_value !== '') {
            return (string) $row->config_value;
        }
        if ($key === 'serpapi_key') {
            if (defined('SERPAPI_KEY') && SERPAPI_KEY) return (string) SERPAPI_KEY;
            $env = getenv('SERPAPI_KEY');
            if ($env) return (string) $env;
        }
        return $default;
    }

    public function setConfig($key, $value, $userId = null)
    {
        $this->ensureTable();
        $exists = $this->db->get_where('jadwal_instalasi_config', ['config_key' => $key])->row();
        $data = [
            'config_value' => trim((string) $value),
            'updated_by' => $userId ? (int) $userId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($exists) {
            return $this->db->where('config_key', $key)->update('jadwal_instalasi_config', $data);
        }
        $data['config_key'] = $key;
        return $this->db->insert('jadwal_instalasi_config', $data);
    }

    protected function cacheGet($cacheKey)
    {
        $this->ensureTable();
        $row = $this->db->where('cache_key', $cacheKey)
            ->where('expires_at >=', date('Y-m-d H:i:s'))
            ->get('jadwal_instalasi_price_cache')
            ->row();
        if (!$row) return null;
        $decoded = json_decode($row->payload, true);
        return is_array($decoded) ? $decoded : null;
    }

    protected function cacheSet($cacheKey, $provider, $data, $ttlSeconds)
    {
        $this->ensureTable();
        $now = date('Y-m-d H:i:s');
        $exp = date('Y-m-d H:i:s', time() + (int) $ttlSeconds);
        $payload = json_encode($data);
        $this->db->query(
            "INSERT INTO `jadwal_instalasi_price_cache` (`cache_key`, `provider`, `payload`, `expires_at`, `created_at`)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE `payload` = VALUES(`payload`), `expires_at` = VALUES(`expires_at`), `created_at` = VALUES(`created_at`)",
            [$cacheKey, $provider, $payload, $exp, $now]
        );
    }

    public function countSerpApiUsedThisMonth()
    {
        $this->ensureTable();
        $start = date('Y-m-01 00:00:00');
        return (int) $this->db->where('provider', 'serpapi')
            ->where('created_at >=', $start)
            ->count_all_results('jadwal_instalasi_price_cache');
    }

    /**
     * Ambil jarak & waktu tempuh jalan raya asli via OSRM (100% gratis tanpa API key, cache 30 hari).
     * Gagal/timeout juga di-cache 6 jam agar form tidak pernah hang berulang-ulang jika OSRM lambat/diblokir.
     */
    public function getOsrmDrivingRoute($lat1, $lon1, $lat2, $lon2)
    {
        $straightKm = self::haversineKm($lat1, $lon1, $lat2, $lon2);
        if ($straightKm < 5 || $straightKm > 1200) {
            return null;
        }
        $key = sprintf('osrm:%.3f,%.3f:%.3f,%.3f', $lat1, $lon1, $lat2, $lon2);
        $cached = $this->cacheGet($key);
        if ($cached !== null) {
            return !empty($cached['failed']) ? null : $cached;
        }
        $url = sprintf(
            'https://router.project-osrm.org/route/v1/driving/%.5f,%.5f;%.5f,%.5f?overview=false',
            $lon1, $lat1, $lon2, $lat2
        );
        $res = $this->httpGetJson($url, 2);
        if (!empty($res['routes'][0]['distance']) && !empty($res['routes'][0]['duration'])) {
            $roadKm = (int) round($res['routes'][0]['distance'] / 1000);
            $roadHours = round($res['routes'][0]['duration'] / 3600, 1);
            if ($roadKm >= $straightKm * 0.9 && $roadKm <= $straightKm * 2.5) {
                $val = ['distance_km' => $roadKm, 'duration_hours' => $roadHours];
                $this->cacheSet($key, 'osrm', $val, 86400 * 30);
                return $val;
            }
        }
        // Cache kegagalan 6 jam supaya tidak terus-menerus menunggu timeout
        $this->cacheSet($key, 'osrm', ['failed' => 1], 21600);
        return null;
    }

    /**
     * Tarik harga tiket pesawat live dari SerpAPI (Google Flights, IDR, cache 24 jam).
     */
    public function fetchLiveFlights($originKota, $destKota, $destProvinsi, $outboundDate)
    {
        $apiKey = $this->getConfig('serpapi_key');
        if ($apiKey === '') {
            return ['ok' => false, 'need_key' => true, 'message' => 'API Key SerpAPI belum diatur. Silakan atur di tombol Setting API.'];
        }
        $dep = self::resolveAirportCode($originKota);
        $arr = self::resolveAirportCode($destKota, $destProvinsi);
        if ($dep === $arr) {
            return ['ok' => false, 'message' => "Bandara asal ($dep) dan tujuan ($arr) sama — gunakan transportasi darat."];
        }
        $date = $outboundDate ?: date('Y-m-d', strtotime('+3 days'));
        $cacheKey = 'serp_flt:' . $dep . ':' . $arr . ':' . $date;
        $cached = $this->cacheGet($cacheKey);
        if ($cached !== null) {
            return ['ok' => true, 'cached' => true, 'origin' => $dep, 'destination' => $arr, 'date' => $date, 'items' => $cached, 'used_month' => $this->countSerpApiUsedThisMonth()];
        }

        $url = 'https://serpapi.com/search.json?' . http_build_query([
            'engine' => 'google_flights',
            'departure_id' => $dep,
            'arrival_id' => $arr,
            'outbound_date' => $date,
            'type' => '2', // One-way
            'currency' => 'IDR',
            'hl' => 'id',
            'gl' => 'id',
            'api_key' => $apiKey,
        ]);
        $res = $this->httpGetJson($url, 10);
        if (!$res || !empty($res['error'])) {
            return ['ok' => false, 'message' => 'SerpAPI error: ' . ($res['error'] ?? 'Tidak dapat menghubungi SerpAPI.')];
        }

        $raw = array_merge($res['best_flights'] ?? [], $res['other_flights'] ?? []);
        $items = [];
        foreach (array_slice($raw, 0, 5) as $f) {
            $seg = $f['flights'][0] ?? [];
            $lastSeg = !empty($f['flights']) ? end($f['flights']) : [];
            $airline = $seg['airline'] ?? 'Maskapai';
            $depTime = $seg['departure_airport']['time'] ?? '';
            $arrTime = $lastSeg['arrival_airport']['time'] ?? '';
            $price = isset($f['price']) ? (int) $f['price'] : 0;
            if ($price <= 0) continue;
            $items[] = [
                'airline' => $airline,
                'flight_no' => $seg['flight_number'] ?? '',
                'route' => $dep . ' → ' . $arr,
                'time' => trim($depTime . ($arrTime ? ' - ' . $arrTime : '')),
                'duration_min' => (int) ($f['total_duration'] ?? 0),
                'price' => $price,
                'label' => $airline . ' (' . ($seg['flight_number'] ?? $dep . '-' . $arr) . ') ' . trim($depTime . ($arrTime ? ' - ' . $arrTime : '')),
            ];
        }

        $this->cacheSet($cacheKey, 'serpapi', $items, 86400);
        return ['ok' => true, 'cached' => false, 'origin' => $dep, 'destination' => $arr, 'date' => $date, 'items' => $items, 'used_month' => $this->countSerpApiUsedThisMonth()];
    }

    /**
     * Tarik harga hotel live dari SerpAPI (Google Hotels, IDR, cache 24 jam).
     */
    public function fetchLiveHotels($destKota, $destProvinsi, $checkin, $checkout)
    {
        $apiKey = $this->getConfig('serpapi_key');
        if ($apiKey === '') {
            return ['ok' => false, 'need_key' => true, 'message' => 'API Key SerpAPI belum diatur. Silakan atur di tombol Setting API.'];
        }
        $city = trim((string) ($destKota ?: $destProvinsi));
        if ($city === '') {
            return ['ok' => false, 'message' => 'Kota tujuan belum diisi.'];
        }
        $ci = $checkin ?: date('Y-m-d', strtotime('+3 days'));
        $co = ($checkout && $checkout > $ci) ? $checkout : date('Y-m-d', strtotime($ci . ' +1 day'));
        $cacheKey = 'serp_htl:' . strtolower(preg_replace('/\s+/', '_', $city)) . ':' . $ci . ':' . $co;
        $cached = $this->cacheGet($cacheKey);
        if ($cached !== null) {
            return ['ok' => true, 'cached' => true, 'city' => $city, 'checkin' => $ci, 'checkout' => $co, 'items' => $cached, 'used_month' => $this->countSerpApiUsedThisMonth()];
        }

        $url = 'https://serpapi.com/search.json?' . http_build_query([
            'engine' => 'google_hotels',
            'q' => 'Hotel ' . $city,
            'check_in_date' => $ci,
            'check_out_date' => $co,
            'adults' => 1,
            'currency' => 'IDR',
            'hl' => 'id',
            'gl' => 'id',
            'sort_by' => 3, // Lowest price
            'api_key' => $apiKey,
        ]);
        $res = $this->httpGetJson($url, 10);
        if (!$res || !empty($res['error'])) {
            return ['ok' => false, 'message' => 'SerpAPI error: ' . ($res['error'] ?? 'Tidak dapat menghubungi SerpAPI.')];
        }

        $items = [];
        foreach (array_slice($res['properties'] ?? [], 0, 6) as $h) {
            $perNight = (int) ($h['rate_per_night']['extracted_lowest'] ?? 0);
            $totalRate = (int) ($h['total_rate']['extracted_lowest'] ?? 0);
            if ($perNight <= 0 && $totalRate <= 0) continue;
            $items[] = [
                'name' => $h['name'] ?? 'Hotel',
                'rating' => $h['overall_rating'] ?? '-',
                'hotel_class' => $h['hotel_class'] ?? '',
                'price_per_night' => $perNight ?: $totalRate,
                'total_price' => $totalRate ?: $perNight,
            ];
        }

        $this->cacheSet($cacheKey, 'serpapi', $items, 86400);
        return ['ok' => true, 'cached' => false, 'city' => $city, 'checkin' => $ci, 'checkout' => $co, 'items' => $items, 'used_month' => $this->countSerpApiUsedThisMonth()];
    }

    /**
     * Estimasi moda, waktu tempuh, dan biaya perjalanan + komponen SOP (hotel 300rb, uang saku 110rb, pulsa 20rb).
     * Jika $osrmRoute tersedia, menggunakan jarak jalan raya & jam tempuh real dari OSRM.
     */
    public static function estimateTravel($distanceKm, $hariDinas = 1, $historical = null, $osrmRoute = null)
    {
        $hari = max(1, (int) $hariDinas);
        $useOsrm = is_array($osrmRoute) && !empty($osrmRoute['distance_km']) && $distanceKm <= 650;
        $effectiveKm = $useOsrm ? (int) $osrmRoute['distance_km'] : (int) $distanceKm;
        $perluHotel = $effectiveKm > 80 ? 1 : 0;
        $hotelMalam = $perluHotel ? max($hari - 1, 1) : 0;
        $sumberEstimasi = $useOsrm ? 'OSRM Jalan Raya' : 'Estimasi Jarak';

        if ($effectiveKm <= 40) {
            $moda = 'Transport Lokal';
            $jam = $useOsrm ? (float) $osrmRoute['duration_hours'] : max(1, round($effectiveKm / 25, 1));
            $transport = 150000;
            $perluPesawat = 0;
        } elseif ($distanceKm <= 550) {
            $moda = 'Darat / Kereta';
            $jam = $useOsrm ? (float) $osrmRoute['duration_hours'] : round(($effectiveKm * 1.25) / 65, 1);
            $transport = (int) (round((150000 + ($effectiveKm * 1000)) / 10000) * 10000);
            $perluPesawat = 0;
        } else {
            $moda = 'Pesawat';
            $jam = round(2.5 + ($distanceKm / 700), 1);
            $transport = (int) (round((1100000 + ($distanceKm * 850)) / 50000) * 50000);
            $perluPesawat = 1;
            $effectiveKm = (int) $distanceKm;
            $sumberEstimasi = 'Estimasi Udara';
        }

        // Jika sudah ada histori real yang disetujui untuk kota tujuan & berangkat dari Basecamp/jarak jauh, pakai rata-rata real
        $hotelTarifMalam = self::TARIF_HOTEL_MALAM;
        if (is_array($historical) && !empty($historical['avg_transport']) && $effectiveKm > 80) {
            $transport = (int) $historical['avg_transport'];
            if (!empty($historical['avg_hotel_malam'])) {
                $hotelTarifMalam = (int) $historical['avg_hotel_malam'];
            }
            $sumberEstimasi = 'Historis Real (' . $historical['count'] . 'x)';
        }

        $sop = self::calculateSopBiayaDinas([
            'hari_dinas' => $hari,
            'perlu_pesawat' => $perluPesawat,
            'pesawat_nominal' => $perluPesawat ? $transport : 0,
            'biaya_darat' => $perluPesawat ? 0 : $transport,
            'perlu_hotel' => $perluHotel,
            'hotel_malam' => $hotelMalam,
            'hotel_nominal' => $perluHotel ? ($hotelMalam * $hotelTarifMalam) : 0,
            'perlu_bagasi' => 0,
        ]);

        return [
            'distance_km' => $effectiveKm,
            'moda' => $moda,
            'jam_tempuh' => $jam,
            'biaya_transport' => $transport,
            'estimasi_biaya' => (int) $sop['total'],
            'perlu_pesawat' => $perluPesawat,
            'perlu_hotel' => $perluHotel,
            'sumber_estimasi' => $sumberEstimasi,
            'sop_rincian' => $sop,
        ];
    }

    /**
     * Rekomendasi teknisi berdasarkan ketersediaan, lokasi terakhir, jarak jalan raya OSRM, dan total estimasi biaya SOP.
     */
    public function recommendTeknisi($teknisiList, $targetKota, $targetProvinsi, $startDate, $endDate = null, $excludeId = null)
    {
        $targetCoords = self::resolveCoords($targetKota, $targetProvinsi);
        $hariDinas = self::countHariDinas($startDate, $endDate);
        $historical = $this->getHistoricalCityAvg($targetKota);
        $results = [];

        foreach ($teknisiList as $t) {
            $tid = isset($t->pengguna_id) ? (int) $t->pengguna_id : (int) $t->id;
            $conflict = $startDate ? $this->checkTeknisiConflict($tid, $startDate, $endDate, $excludeId) : false;
            $lastLoc = $startDate ? $this->getTeknisiLastLocation($tid, $startDate, $excludeId) : [
                'kota' => 'Jakarta', 'provinsi' => 'DKI Jakarta', 'tanggal' => null, 'sumber' => 'Basecamp / Kantor Pusat'
            ];

            $fromCoords = self::resolveCoords($lastLoc['kota'], $lastLoc['provinsi']);
            $straightKm = self::haversineKm($fromCoords[0], $fromCoords[1], $targetCoords[0], $targetCoords[1]);
            $osrmRoute = ($straightKm <= 650) ? $this->getOsrmDrivingRoute($fromCoords[0], $fromCoords[1], $targetCoords[0], $targetCoords[1]) : null;
            // Hanya pakai histori rata-rata kota jika teknisi berangkat dari Basecamp Jakarta agar perbandingan antar kota tetap akurat
            $useHist = (stripos((string) $lastLoc['kota'], 'jakarta') !== false) ? $historical : null;
            $est = self::estimateTravel($straightKm, $hariDinas, $useHist, $osrmRoute);

            $results[] = [
                'teknisi_id' => $tid,
                'nama' => $t->nama,
                'tersedia' => $conflict === false,
                'conflict_info' => $conflict ? $conflict['label'] : null,
                'lokasi_terakhir' => $lastLoc['kota'],
                'lokasi_sumber' => $lastLoc['sumber'],
                'lokasi_tanggal' => $lastLoc['tanggal'],
                'jarak_km' => $est['distance_km'],
                'moda' => $est['moda'],
                'jam_tempuh' => $est['jam_tempuh'],
                'biaya_transport' => $est['biaya_transport'],
                'biaya_hotel' => (int) ($est['sop_rincian']['hotel_nominal'] ?? 0),
                'hotel_malam' => (int) ($est['sop_rincian']['hotel_malam'] ?? 0),
                'estimasi_biaya' => $est['estimasi_biaya'],
                'perlu_pesawat' => $est['perlu_pesawat'],
                'perlu_hotel' => $est['perlu_hotel'],
                'sumber_estimasi' => $est['sumber_estimasi'],
                'is_recommended' => false
            ];
        }

        usort($results, function ($a, $b) {
            if ($a['tersedia'] !== $b['tersedia']) {
                return $a['tersedia'] ? -1 : 1;
            }
            if ($a['estimasi_biaya'] !== $b['estimasi_biaya']) {
                return $a['estimasi_biaya'] <=> $b['estimasi_biaya'];
            }
            return $a['jarak_km'] <=> $b['jarak_km'];
        });

        foreach ($results as &$r) {
            if ($r['tersedia']) {
                $r['is_recommended'] = true;
                break;
            }
        }
        unset($r);

        return $results;
    }

    /**
     * Ambil pengguna_id penerima notifikasi sesuai struktur kolom pengguna yang sebenarnya.
     */
    public function getRecipientIdsByRole($role)
    {
        $staticMap = [
            'ga' => [58, 771, 69, 744],
            'accounting' => [54, 110, 79, 106, 107, 714, 764, 777, 87, 23, 64, 29, 70, 81],
            'head_accounting' => [106, 107],
            'head_tech' => [755],
            'visilab' => [33, 72, 74, 725, 754],
        ];
        $ids = $staticMap[$role] ?? [];

        if (!$this->db->table_exists('pengguna')) {
            return $ids;
        }
        $fields = array_flip($this->db->list_fields('pengguna'));
        if (!isset($fields['pengguna_id'])) {
            return $ids;
        }

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        $this->db->select('pengguna_id')->from('pengguna');
        if (isset($fields['is_active'])) {
            $this->db->where('is_active', 1);
        }

        if ($role === 'ga' && isset($fields['jabatan'])) {
            $this->db->group_start()
                ->like('jabatan', 'general affair')
                ->or_where_in('pengguna_id', $ids)
                ->group_end();
        } elseif ($role === 'accounting' && isset($fields['jabatan'])) {
            $this->db->group_start()
                ->like('jabatan', 'accounting')
                ->or_like('jabatan', 'finance')
                ->or_where_in('pengguna_id', $ids)
                ->group_end();
        } elseif ($role === 'head_tech' && isset($fields['jabatan'])) {
            $this->db->group_start()
                ->like('jabatan', 'head of tech')
                ->or_like('jabatan', 'head tech')
                ->or_where_in('pengguna_id', $ids)
                ->group_end();
        } elseif (!empty($ids)) {
            $this->db->where_in('pengguna_id', $ids);
        }

        $rows = @$this->db->get()->result();
        $this->db->db_debug = $origDebug;

        if (is_array($rows)) {
            foreach ($rows as $r) {
                $ids[] = (int) $r->pengguna_id;
            }
        }
        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * Ambil nama & nomor WA aktif dari tabel pengguna secara aman.
     */
    public function getUserContactById($userId)
    {
        $uid = (int) $userId;
        if ($uid <= 0 || !$this->db->table_exists('pengguna')) {
            return null;
        }
        $fields = array_flip($this->db->list_fields('pengguna'));
        $cols = ['pengguna_id', 'nama'];
        foreach (['no_hp', 'nohp', 'hp', 'nowhatsapp', 'no_hp_kantor'] as $c) {
            if (isset($fields[$c])) {
                $cols[] = $c;
            }
        }
        $row = $this->db->select(implode(', ', $cols))
            ->from('pengguna')
            ->where('pengguna_id', $uid)
            ->limit(1)
            ->get()
            ->row();
        if (!$row) {
            return null;
        }
        $phone = '';
        foreach (['no_hp', 'nohp', 'hp', 'nowhatsapp', 'no_hp_kantor'] as $c) {
            if (!empty($row->{$c})) {
                $phone = (string) $row->{$c};
                break;
            }
        }
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (strpos($digits, '0') === 0) {
            $digits = '62' . substr($digits, 1);
        } elseif (strpos($digits, '8') === 0) {
            $digits = '62' . $digits;
        }
        return [
            'pengguna_id' => $uid,
            'nama' => (string) ($row->nama ?? ''),
            'phone' => $digits,
        ];
    }
}
