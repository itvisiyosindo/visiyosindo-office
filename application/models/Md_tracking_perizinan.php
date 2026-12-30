<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_tracking_perizinan extends CI_Model
{
    protected static $tablesChecked = false;
    public $lastSchemaError = '';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->ensureTables();
    }

    private function _resolveDb()
    {
        // CI3 CI_Model resolves $this->db via __get(), so isset($this->db) is false
        if (function_exists('get_instance')) {
            return $this->db;
        }
        return property_exists($this, 'db') ? $this->db : null;
    }

    private function _tableExists($tableName)
    {
        $db = $this->_resolveDb();
        if (!$db) {
            return false;
        }
        $q = @$db->query("SHOW TABLES LIKE " . $db->escape($tableName));
        return ($q && $q->num_rows() > 0);
    }

    private function _runCreate($sqlUtf8mb4)
    {
        $db = $this->_resolveDb();
        if (!$db) {
            return false;
        }
        if (@$db->query($sqlUtf8mb4)) {
            return true;
        }
        $sqlUtf8 = str_replace('DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci', 'DEFAULT CHARSET=utf8', $sqlUtf8mb4);
        if (@$db->query($sqlUtf8)) {
            return true;
        }
        $err = $db->error();
        $this->lastSchemaError = isset($err['message']) ? ($err['code'] . ': ' . $err['message']) : 'Unknown CREATE TABLE error';
        log_message('error', 'Md_tracking_perizinan CREATE TABLE failed: ' . $this->lastSchemaError);
        return false;
    }

    public function ensureTables()
    {
        if (self::$tablesChecked) {
            return true;
        }
        $db = $this->_resolveDb();
        if (!$db) {
            return false;
        }
        if (empty($db->conn_id)) {
            $db->initialize();
        }
        if (empty($db->conn_id)) {
            return false;
        }

        $origDebug = $db->db_debug;
        $db->db_debug = FALSE;

        $hadInstansi = $this->_tableExists('tp_instansi');

        $ddls = [
            'tp_instansi' => "CREATE TABLE IF NOT EXISTS `tp_instansi` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode` VARCHAR(50) NOT NULL,
                `nama` VARCHAR(100) NOT NULL,
                `nama_lengkap` VARCHAR(200) NULL DEFAULT NULL,
                `urutan` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_tp_instansi_kode` (`kode`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_jenis_perizinan' => "CREATE TABLE IF NOT EXISTS `tp_jenis_perizinan` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_instansi` INT(11) UNSIGNED NOT NULL,
                `nama` VARCHAR(150) NOT NULL,
                `deskripsi` VARCHAR(255) NULL DEFAULT NULL,
                `urutan` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_tp_jenis_instansi` (`id_instansi`, `is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_master_dokumen' => "CREATE TABLE IF NOT EXISTS `tp_master_dokumen` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_jenis` INT(11) UNSIGNED NOT NULL,
                `kelompok_form` VARCHAR(60) NULL DEFAULT NULL,
                `nama_dokumen` VARCHAR(255) NOT NULL,
                `keterangan_default` VARCHAR(255) NULL DEFAULT NULL,
                `petunjuk` TEXT NULL,
                `wajib` TINYINT(1) NOT NULL DEFAULT 1,
                `urutan` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_tp_master_dok_jenis` (`id_jenis`, `is_active`, `urutan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_tracking' => "CREATE TABLE IF NOT EXISTS `tp_tracking` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode_tracking` VARCHAR(60) NOT NULL,
                `id_instansi` INT(11) UNSIGNED NOT NULL,
                `id_jenis` INT(11) UNSIGNED NOT NULL,
                `nama_produk` VARCHAR(255) NOT NULL,
                `no_pengajuan` VARCHAR(120) NULL DEFAULT NULL,
                `pic_regulatory` VARCHAR(150) NULL DEFAULT NULL,
                `status` ENUM('proses','revisi','selesai','batal') NOT NULL DEFAULT 'proses',
                `catatan_umum` TEXT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `updated_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_tp_tracking_kode` (`kode_tracking`),
                KEY `idx_tp_tracking_instansi` (`id_instansi`, `id_jenis`, `is_deleted`),
                KEY `idx_tp_tracking_status` (`status`, `is_deleted`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_tracking_dokumen' => "CREATE TABLE IF NOT EXISTS `tp_tracking_dokumen` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_tracking` INT(11) UNSIGNED NOT NULL,
                `id_master_dokumen` INT(11) UNSIGNED NULL DEFAULT NULL,
                `kelompok_form` VARCHAR(60) NULL DEFAULT NULL,
                `nama_dokumen` VARCHAR(255) NOT NULL,
                `is_tambahan` TINYINT(1) NOT NULL DEFAULT 0,
                `instansi_penerbit` VARCHAR(180) NULL DEFAULT NULL,
                `tgl_dokumen` DATE NULL DEFAULT NULL,
                `link_dokumen` VARCHAR(500) NULL DEFAULT NULL,
                `status_dokumen` ENUM('belum','proses','lengkap','kendala') NOT NULL DEFAULT 'belum',
                `catatan` TEXT NULL,
                `verifikasi_status` ENUM('belum','proses','ok','revisi') NOT NULL DEFAULT 'belum',
                `link_bukti_verifikasi` VARCHAR(500) NULL DEFAULT NULL,
                `urutan` INT(11) NOT NULL DEFAULT 0,
                `updated_by` INT(11) NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_tp_tdok_tracking` (`id_tracking`, `urutan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_surat_kontrol' => "CREATE TABLE IF NOT EXISTS `tp_surat_kontrol` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_tracking` INT(11) UNSIGNED NOT NULL,
                `no_surat_kontrol` VARCHAR(120) NULL DEFAULT NULL,
                `judul_surat` VARCHAR(255) NULL DEFAULT NULL,
                `subjudul_surat` VARCHAR(255) NULL DEFAULT NULL,
                `revisi` VARCHAR(40) NULL DEFAULT 'Rev. 00',
                `tgl_kunjungan` DATE NOT NULL,
                `waktu_konsultasi` VARCHAR(50) NULL DEFAULT NULL,
                `nama_produk` TEXT NULL,
                `lokasi_tujuan` VARCHAR(150) NOT NULL DEFAULT 'Kemenkes RI',
                `unit_konsultasi` VARCHAR(180) NULL DEFAULT NULL,
                `petugas_regulatory` VARCHAR(150) NULL DEFAULT NULL,
                `pic_instansi` VARCHAR(150) NULL DEFAULT NULL,
                `detail_data` TEXT NULL,
                `daftar_dokumen` LONGTEXT NULL,
                `hasil_kunjungan` TEXT NOT NULL,
                `tindak_lanjut` TEXT NULL,
                `status_kontrol` ENUM('terjadwal','selesai','perlu_revisi','disetujui','lainnya') NOT NULL DEFAULT 'selesai',
                `status_lainnya` VARCHAR(255) NULL DEFAULT NULL,
                `ttd_pengguna_id` INT(11) NULL DEFAULT NULL,
                `link_dokumen` TEXT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_tp_sk_tracking` (`id_tracking`, `is_deleted`, `tgl_kunjungan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_tracking_histori' => "CREATE TABLE IF NOT EXISTS `tp_tracking_histori` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_tracking` INT(11) UNSIGNED NOT NULL,
                `tgl_proses` DATE NOT NULL,
                `tahap` VARCHAR(120) NOT NULL,
                `keterangan` TEXT NOT NULL,
                `link_bukti` VARCHAR(500) NULL DEFAULT NULL,
                `oleh_nama` VARCHAR(150) NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_tp_histori_tracking` (`id_tracking`, `is_deleted`, `tgl_proses`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_notif_log' => "CREATE TABLE IF NOT EXISTS `tp_notif_log` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `tipe` ENUM('TRACKING_MANUAL','AKL_REMINDER') NOT NULL,
                `ref_id` INT(11) UNSIGNED NOT NULL,
                `milestone` VARCHAR(80) NULL DEFAULT NULL,
                `target` VARCHAR(180) NOT NULL,
                `status_kirim` VARCHAR(40) NOT NULL DEFAULT 'SENT',
                `pesan_ringkas` VARCHAR(255) NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_tp_notif_dedup` (`tipe`, `ref_id`, `milestone`, `target`),
                KEY `idx_tp_notif_created` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_config' => "CREATE TABLE IF NOT EXISTS `tp_config` (
                `config_key` VARCHAR(80) NOT NULL,
                `config_value` TEXT NULL,
                `updated_by` INT(11) NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`config_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_permintaan_internal' => "CREATE TABLE IF NOT EXISTS `tp_permintaan_internal` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode_tiket` VARCHAR(60) NULL DEFAULT NULL,
                `id_tracking` INT(11) UNSIGNED NULL DEFAULT NULL,
                `id_tracking_dokumen` INT(11) UNSIGNED NULL DEFAULT NULL,
                `id_master_dokumen` INT(11) UNSIGNED NULL DEFAULT NULL,
                `tim_tujuan` ENUM('teknisi','visilab','lainnya') NOT NULL DEFAULT 'teknisi',
                `kategori_dokumen` VARCHAR(120) NULL DEFAULT NULL,
                `sub_jenis_dokumen` VARCHAR(180) NULL DEFAULT NULL,
                `nama_dokumen` VARCHAR(255) NOT NULL,
                `requested_by` INT(11) NULL DEFAULT NULL,
                `requested_by_nama` VARCHAR(150) NULL DEFAULT NULL,
                `target_pengguna_id` INT(11) NOT NULL,
                `target_nama` VARCHAR(150) NULL DEFAULT NULL,
                `target_jabatan` VARCHAR(150) NULL DEFAULT NULL,
                `checker_pengguna_id` INT(11) NULL DEFAULT NULL,
                `checker_nama` VARCHAR(150) NULL DEFAULT NULL,
                `checker_jabatan` VARCHAR(150) NULL DEFAULT NULL,
                `checker_status` ENUM('belum','approved','revisi') NOT NULL DEFAULT 'belum',
                `checker_catatan` TEXT NULL,
                `checker_at` DATETIME NULL DEFAULT NULL,
                `tgl_target` DATE NULL DEFAULT NULL,
                `catatan_regulatory` TEXT NULL,
                `link_dokumen` VARCHAR(500) NULL DEFAULT NULL,
                `catatan_internal` TEXT NULL,
                `catatan_diskusi` TEXT NULL,
                `status_permintaan` ENUM('diminta','proses','menunggu_checker','revisi_checker','menunggu_regulatory','diserahkan','revisi','diterima') NOT NULL DEFAULT 'diminta',
                `responded_by` INT(11) NULL DEFAULT NULL,
                `responded_at` DATETIME NULL DEFAULT NULL,
                `reviewed_by` INT(11) NULL DEFAULT NULL,
                `reviewed_at` DATETIME NULL DEFAULT NULL,
                `diterima_by` INT(11) NULL DEFAULT NULL,
                `diterima_at` DATETIME NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_tp_req_kode` (`kode_tiket`),
                KEY `idx_tp_req_tracking` (`id_tracking`, `is_deleted`),
                KEY `idx_tp_req_target` (`target_pengguna_id`, `status_permintaan`, `is_deleted`),
                KEY `idx_tp_req_checker` (`checker_pengguna_id`, `status_permintaan`, `is_deleted`),
                KEY `idx_tp_req_dok` (`id_tracking_dokumen`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_permintaan_histori' => "CREATE TABLE IF NOT EXISTS `tp_permintaan_histori` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_permintaan` INT(11) UNSIGNED NOT NULL,
                `tahap` VARCHAR(50) NOT NULL,
                `status_sesudah` VARCHAR(40) NULL DEFAULT NULL,
                `link_dokumen` VARCHAR(500) NULL DEFAULT NULL,
                `catatan` TEXT NULL,
                `actor_id` INT(11) NULL DEFAULT NULL,
                `actor_nama` VARCHAR(150) NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_tp_req_hist_req` (`id_permintaan`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",
        ];

        foreach ($ddls as $tbl => $sql) {
            if (!$this->_tableExists($tbl)) {
                $this->_runCreate($sql);
            }
        }

        // Auto-migrasi kolom baru pada tp_permintaan_internal (REQ-IT-202612-006: tiket standalone & pengecekan berlapis)
        if ($this->_tableExists('tp_permintaan_internal')) {
            $qTrk = @$db->query("SHOW COLUMNS FROM `tp_permintaan_internal` LIKE 'id_tracking'");
            $colTrk = (is_object($qTrk) && method_exists($qTrk, 'row')) ? $qTrk->row() : null;
            if ($colTrk && strtoupper((string) ($colTrk->Null ?? '')) === 'NO') {
                @$db->query("ALTER TABLE `tp_permintaan_internal` MODIFY COLUMN `id_tracking` INT(11) UNSIGNED NULL DEFAULT NULL");
            }
            $qReqSt = @$db->query("SHOW COLUMNS FROM `tp_permintaan_internal` LIKE 'status_permintaan'");
            $colReqSt = (is_object($qReqSt) && method_exists($qReqSt, 'row')) ? $qReqSt->row() : null;
            if ($colReqSt && stripos((string) ($colReqSt->Type ?? ''), 'menunggu_checker') === false) {
                @$db->query("ALTER TABLE `tp_permintaan_internal` MODIFY COLUMN `status_permintaan` ENUM('diminta','proses','menunggu_checker','revisi_checker','menunggu_regulatory','diserahkan','revisi','diterima') NOT NULL DEFAULT 'diminta'");
            }
            $reqNewCols = [
                'kode_tiket'          => "ALTER TABLE `tp_permintaan_internal` ADD COLUMN `kode_tiket` VARCHAR(60) NULL DEFAULT NULL AFTER `id`",
                'tim_tujuan'          => "ALTER TABLE `tp_permintaan_internal` ADD COLUMN `tim_tujuan` ENUM('teknisi','visilab','lainnya') NOT NULL DEFAULT 'teknisi' AFTER `id_master_dokumen`",
                'kategori_dokumen'    => "ALTER TABLE `tp_permintaan_internal` ADD COLUMN `kategori_dokumen` VARCHAR(120) NULL DEFAULT NULL AFTER `tim_tujuan`",
                'sub_jenis_dokumen'   => "ALTER TABLE `tp_permintaan_internal` ADD COLUMN `sub_jenis_dokumen` VARCHAR(180) NULL DEFAULT NULL AFTER `kategori_dokumen`",
                'checker_pengguna_id' => "ALTER TABLE `tp_permintaan_internal` ADD COLUMN `checker_pengguna_id` INT(11) NULL DEFAULT NULL AFTER `target_jabatan`",
                'checker_nama'        => "ALTER TABLE `tp_permintaan_internal` ADD COLUMN `checker_nama` VARCHAR(150) NULL DEFAULT NULL AFTER `checker_pengguna_id`",
                'checker_jabatan'     => "ALTER TABLE `tp_permintaan_internal` ADD COLUMN `checker_jabatan` VARCHAR(150) NULL DEFAULT NULL AFTER `checker_nama`",
                'checker_status'      => "ALTER TABLE `tp_permintaan_internal` ADD COLUMN `checker_status` ENUM('belum','approved','revisi') NOT NULL DEFAULT 'belum' AFTER `checker_jabatan`",
                'checker_catatan'     => "ALTER TABLE `tp_permintaan_internal` ADD COLUMN `checker_catatan` TEXT NULL AFTER `checker_status`",
                'checker_at'          => "ALTER TABLE `tp_permintaan_internal` ADD COLUMN `checker_at` DATETIME NULL DEFAULT NULL AFTER `checker_catatan`",
                'diterima_by'         => "ALTER TABLE `tp_permintaan_internal` ADD COLUMN `diterima_by` INT(11) NULL DEFAULT NULL AFTER `reviewed_at`",
                'diterima_at'         => "ALTER TABLE `tp_permintaan_internal` ADD COLUMN `diterima_at` DATETIME NULL DEFAULT NULL AFTER `diterima_by`",
            ];
            foreach ($reqNewCols as $colName => $alterSql) {
                $qC = @$db->query("SHOW COLUMNS FROM `tp_permintaan_internal` LIKE " . $db->escape($colName));
                if (!is_object($qC) || !method_exists($qC, 'num_rows') || $qC->num_rows() === 0) {
                    @$db->query($alterSql);
                }
            }
        }

        // Auto-migrasi kolom petunjuk & kelompok_form pada tp_master_dokumen
        if ($this->_tableExists('tp_master_dokumen')) {
            $qPet = @$db->query("SHOW COLUMNS FROM `tp_master_dokumen` LIKE 'petunjuk'");
            if (!is_object($qPet) || !method_exists($qPet, 'num_rows') || $qPet->num_rows() === 0) {
                @$db->query("ALTER TABLE `tp_master_dokumen` ADD COLUMN `petunjuk` TEXT NULL AFTER `keterangan_default`");
            }
            $qFrm = @$db->query("SHOW COLUMNS FROM `tp_master_dokumen` LIKE 'kelompok_form'");
            if (!is_object($qFrm) || !method_exists($qFrm, 'num_rows') || $qFrm->num_rows() === 0) {
                @$db->query("ALTER TABLE `tp_master_dokumen` ADD COLUMN `kelompok_form` VARCHAR(60) NULL DEFAULT NULL AFTER `id_jenis`");
            }
        }

        // Auto-migrasi kolom kelompok_form pada tp_tracking_dokumen
        if ($this->_tableExists('tp_tracking_dokumen')) {
            $qTdFrm = @$db->query("SHOW COLUMNS FROM `tp_tracking_dokumen` LIKE 'kelompok_form'");
            if (!is_object($qTdFrm) || !method_exists($qTdFrm, 'num_rows') || $qTdFrm->num_rows() === 0) {
                @$db->query("ALTER TABLE `tp_tracking_dokumen` ADD COLUMN `kelompok_form` VARCHAR(60) NULL DEFAULT NULL AFTER `id_master_dokumen`");
            }
        }

        // Upgrade kolom link_dokumen & tambah kolom Lembar Kontrol Konsultasi pada tp_surat_kontrol
        if ($this->_tableExists('tp_surat_kontrol')) {
            $qCol = @$db->query("SHOW COLUMNS FROM `tp_surat_kontrol` LIKE 'link_dokumen'");
            $col  = (is_object($qCol) && method_exists($qCol, 'row')) ? $qCol->row() : null;
            if ($col && stripos((string) ($col->Type ?? ''), 'varchar') !== false) {
                @$db->query("ALTER TABLE `tp_surat_kontrol` MODIFY COLUMN `link_dokumen` TEXT NULL");
            }
            $qProd = @$db->query("SHOW COLUMNS FROM `tp_surat_kontrol` LIKE 'nama_produk'");
            $colProd = (is_object($qProd) && method_exists($qProd, 'row')) ? $qProd->row() : null;
            if ($colProd && stripos((string) ($colProd->Type ?? ''), 'varchar') !== false) {
                @$db->query("ALTER TABLE `tp_surat_kontrol` MODIFY COLUMN `nama_produk` TEXT NULL");
            }
            $qSt = @$db->query("SHOW COLUMNS FROM `tp_surat_kontrol` LIKE 'status_kontrol'");
            $colSt = (is_object($qSt) && method_exists($qSt, 'row')) ? $qSt->row() : null;
            if ($colSt && stripos((string) ($colSt->Type ?? ''), 'lainnya') === false) {
                @$db->query("ALTER TABLE `tp_surat_kontrol` MODIFY COLUMN `status_kontrol` ENUM('terjadwal','selesai','perlu_revisi','disetujui','lainnya') NOT NULL DEFAULT 'selesai'");
            }
            $skNewCols = [
                'judul_surat'      => "ALTER TABLE `tp_surat_kontrol` ADD COLUMN `judul_surat` VARCHAR(255) NULL DEFAULT NULL AFTER `no_surat_kontrol`",
                'subjudul_surat'   => "ALTER TABLE `tp_surat_kontrol` ADD COLUMN `subjudul_surat` VARCHAR(255) NULL DEFAULT NULL AFTER `judul_surat`",
                'revisi'           => "ALTER TABLE `tp_surat_kontrol` ADD COLUMN `revisi` VARCHAR(40) NULL DEFAULT 'Rev. 00' AFTER `subjudul_surat`",
                'waktu_konsultasi' => "ALTER TABLE `tp_surat_kontrol` ADD COLUMN `waktu_konsultasi` VARCHAR(50) NULL DEFAULT NULL AFTER `tgl_kunjungan`",
                'unit_konsultasi'  => "ALTER TABLE `tp_surat_kontrol` ADD COLUMN `unit_konsultasi` VARCHAR(180) NULL DEFAULT NULL AFTER `lokasi_tujuan`",
                'daftar_dokumen'   => "ALTER TABLE `tp_surat_kontrol` ADD COLUMN `daftar_dokumen` LONGTEXT NULL AFTER `detail_data`",
                'status_lainnya'   => "ALTER TABLE `tp_surat_kontrol` ADD COLUMN `status_lainnya` VARCHAR(255) NULL DEFAULT NULL AFTER `status_kontrol`",
                'ttd_pengguna_id'  => "ALTER TABLE `tp_surat_kontrol` ADD COLUMN `ttd_pengguna_id` INT(11) NULL DEFAULT NULL AFTER `status_lainnya`",
            ];
            foreach ($skNewCols as $colName => $alterSql) {
                $qC = @$db->query("SHOW COLUMNS FROM `tp_surat_kontrol` LIKE " . $db->escape($colName));
                if (!is_object($qC) || !method_exists($qC, 'num_rows') || $qC->num_rows() === 0) {
                    @$db->query($alterSql);
                }
            }
        }

        if (!$hadInstansi && $this->_tableExists('tp_instansi')) {
            $cnt = (int) $this->db->count_all('tp_instansi');
            if ($cnt === 0) {
                $this->_seedInitialMaster();
            }
        }

        $db->db_debug = $origDebug;
        if (empty($this->lastSchemaError)) {
            self::$tablesChecked = true;
        }
        return empty($this->lastSchemaError);
    }

    /**
     * Seed awal instansi, jenis perizinan, dan contoh dokumen standar dari hasil meeting.
     * Daftar dokumen resmi bisa ditambah/ubah langsung melalui menu Master Dokumen.
     */
    private function _seedInitialMaster()
    {
        $now = date('Y-m-d H:i:s');
        $instansiSeed = [
            ['kode' => 'kemenkes', 'nama' => 'Kemenkes', 'nama_lengkap' => 'Kementerian Kesehatan RI', 'urutan' => 1],
            ['kode' => 'bapeten',  'nama' => 'BAPETEN',  'nama_lengkap' => 'Badan Pengawas Tenaga Nuklir', 'urutan' => 2],
            ['kode' => 'kemendag', 'nama' => 'Kemendag', 'nama_lengkap' => 'Kementerian Perdagangan RI', 'urutan' => 3],
        ];

        $instIds = [];
        foreach ($instansiSeed as $row) {
            $row['is_active'] = 1;
            $row['created_at'] = $now;
            $this->db->insert('tp_instansi', $row);
            $instIds[$row['kode']] = (int) $this->db->insert_id();
        }

        $jenisSeed = [
            'kemenkes' => [
                ['nama' => 'AKL', 'deskripsi' => 'Izin Edar Alat Kesehatan Luar Negeri', 'urutan' => 1],
                ['nama' => 'AKD', 'deskripsi' => 'Izin Edar Alat Kesehatan Dalam Negeri', 'urutan' => 2],
            ],
            'bapeten' => [
                ['nama' => 'KTUN', 'deskripsi' => 'Keputusan Tata Usaha Negara (Izin Pemanfaatan)', 'urutan' => 1],
                ['nama' => 'Izin Impor', 'deskripsi' => 'Izin Impor Sumber Radiasi Pengion', 'urutan' => 2],
                ['nama' => 'Izin Pengalihan', 'deskripsi' => 'Izin Pengalihan Sumber Radiasi Pengion', 'urutan' => 3],
                ['nama' => 'Persetujuan Impor', 'deskripsi' => 'Pengurusan Persetujuan Impor BAPETEN', 'urutan' => 4],
                ['nama' => 'SUKET', 'deskripsi' => 'Surat Keterangan BAPETEN', 'urutan' => 5],
                ['nama' => 'Surat Pernyataan Bukan Sumber Radiasi Pengion', 'deskripsi' => 'Pernyataan produk bukan sumber radiasi pengion', 'urutan' => 6],
            ],
            'kemendag' => [
                ['nama' => 'Persetujuan Impor (PI)', 'deskripsi' => 'Persetujuan Impor Kementerian Perdagangan', 'urutan' => 1],
            ],
        ];

        $jenisIds = [];
        foreach ($jenisSeed as $kode => $list) {
            if (empty($instIds[$kode])) {
                continue;
            }
            foreach ($list as $j) {
                $this->db->insert('tp_jenis_perizinan', [
                    'id_instansi' => $instIds[$kode],
                    'nama'        => $j['nama'],
                    'deskripsi'   => $j['deskripsi'],
                    'urutan'      => $j['urutan'],
                    'is_active'   => 1,
                    'created_at'  => $now,
                ]);
                $jenisIds[$kode . ':' . $j['nama']] = (int) $this->db->insert_id();
            }
        }

        // Contoh awal dokumen standar AKL (yang disebutkan di meeting; daftar lengkap dapat diedit di Master Dokumen)
        if (!empty($jenisIds['kemenkes:AKL'])) {
            $aklDocs = [
                'Data Administrasi',
                'Salinan Scan Izin Penyalur Alat Kesehatan (IPAK / IDAK) dari Menteri Kesehatan',
                'Surat Penunjukan / Letter of Authorization (LoA)',
                'Certificate of Free Sale (CFS) dari Lembaga Berwenang',
            ];
            foreach ($aklDocs as $idx => $docName) {
                $this->db->insert('tp_master_dokumen', [
                    'id_jenis'           => $jenisIds['kemenkes:AKL'],
                    'nama_dokumen'       => $docName,
                    'keterangan_default' => null,
                    'wajib'              => 1,
                    'urutan'             => $idx + 1,
                    'is_active'          => 1,
                    'created_at'         => $now,
                ]);
            }
        }
    }

    // -------------------------------------------------------------------------
    // PURE STATIC HELPERS (tested via tests/tracking_perizinan_test.php)
    // -------------------------------------------------------------------------

    public static function slugifyKode($nama)
    {
        $slug = strtolower(trim((string) $nama));
        $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);
        $slug = trim($slug, '_');
        return substr($slug !== '' ? $slug : 'instansi', 0, 50);
    }

    /**
     * Tentukan milestone pengingat AKL berdasarkan tanggal hari ini & tanggal habis berlaku.
     * Window:
     * - 3_bulan : 0 hari .. <= 3 bulan sebelum tgl_akhir
     * - 6_bulan : > 3 bulan .. <= 6 bulan sebelum tgl_akhir
     * - 1_tahun : > 6 bulan .. <= 1 tahun sebelum tgl_akhir
     * Return null jika di luar rentang (masih > 1 tahun, sudah expired, atau tanggal tidak valid).
     */
    public static function evaluateAklReminderMilestone($tglAkhir, $today = null)
    {
        $raw = trim((string) $tglAkhir);
        if ($raw === '' || strpos($raw, '0000-00-00') === 0 || $raw === '1970-01-01') {
            return null;
        }
        try {
            $end = new DateTimeImmutable(substr($raw, 0, 10));
            $now = new DateTimeImmutable($today ? substr((string) $today, 0, 10) : date('Y-m-d'));
        } catch (Exception $e) {
            return null;
        }

        if ($now > $end) {
            return null;
        }

        $cut3m = $end->modify('-3 months');
        $cut6m = $end->modify('-6 months');
        $cut1y = $end->modify('-1 year');

        $daysLeft = (int) $now->diff($end)->days;

        if ($now >= $cut3m) {
            return [
                'code'       => '3_bulan',
                'dedup_key'  => '3_bulan:' . $end->format('Y-m-d'),
                'label'      => '3 Bulan Sebelum Habis',
                'days_left'  => $daysLeft,
                'tgl_akhir'  => $end->format('Y-m-d'),
            ];
        }
        if ($now >= $cut6m) {
            return [
                'code'       => '6_bulan',
                'dedup_key'  => '6_bulan:' . $end->format('Y-m-d'),
                'label'      => '6 Bulan Sebelum Habis',
                'days_left'  => $daysLeft,
                'tgl_akhir'  => $end->format('Y-m-d'),
            ];
        }
        if ($now >= $cut1y) {
            return [
                'code'       => '1_tahun',
                'dedup_key'  => '1_tahun:' . $end->format('Y-m-d'),
                'label'      => '1 Tahun Sebelum Habis',
                'days_left'  => $daysLeft,
                'tgl_akhir'  => $end->format('Y-m-d'),
            ];
        }
        return null;
    }

    /**
     * Hitung ringkasan progres dokumen untuk 1 tracking perizinan.
     */
    public static function summarizeDocuments(array $docs)
    {
        $total = count($docs);
        $lengkap = 0;
        $proses = 0;
        $kendala = 0;
        $belum = 0;
        $verifOk = 0;

        foreach ($docs as $d) {
            $st = is_array($d) ? ($d['status_dokumen'] ?? 'belum') : ($d->status_dokumen ?? 'belum');
            $vf = is_array($d) ? ($d['verifikasi_status'] ?? 'belum') : ($d->verifikasi_status ?? 'belum');
            if ($st === 'lengkap') {
                $lengkap++;
            } elseif ($st === 'proses') {
                $proses++;
            } elseif ($st === 'kendala') {
                $kendala++;
            } else {
                $belum++;
            }
            if ($vf === 'ok') {
                $verifOk++;
            }
        }

        $pct = $total > 0 ? (int) round(($lengkap / $total) * 100) : 0;
        return [
            'total'    => $total,
            'lengkap'  => $lengkap,
            'proses'   => $proses,
            'kendala'  => $kendala,
            'belum'    => $belum,
            'verif_ok' => $verifOk,
            'pct'      => $pct,
        ];
    }

    /**
     * Susun pesan WA ringkasan keseluruhan status dokumen (untuk tombol kirim manual).
     */
    public static function buildTrackingWaMessage($tracking, array $docs, $senderName, $detailUrl)
    {
        $summary = self::summarizeDocuments($docs);
        $stLabel = [
            'lengkap' => 'Lengkap',
            'proses'  => 'Proses',
            'kendala' => 'Kendala',
            'belum'   => 'Belum',
        ];
        $vfLabel = [
            'ok'     => 'Verif OK',
            'proses' => 'Proses Verif',
            'revisi' => 'Revisi',
            'belum'  => 'Belum Verif',
        ];

        $lines = [
            '*UPDATE TRACKING DOKUMEN PERIZINAN*',
            '',
            '• Kode Tracking : ' . ($tracking->kode_tracking ?? '-'),
            '• Instansi : ' . ($tracking->nama_instansi ?? '-'),
            '• Jenis Perizinan : *' . ($tracking->nama_jenis ?? '-') . '*',
            '• Produk / Perizinan : *' . ($tracking->nama_produk ?? '-') . '*',
        ];
        if (!empty($tracking->no_pengajuan)) {
            $lines[] = '• No. Pengajuan : ' . $tracking->no_pengajuan;
        }
        $lines[] = '• Progress Dokumen : *' . $summary['lengkap'] . '/' . $summary['total'] . ' Lengkap (' . $summary['pct'] . '%)* | Verif OK: ' . $summary['verif_ok'];
        $lines[] = '';
        $lines[] = '*Daftar Status Dokumen:*';

        if (empty($docs)) {
            $lines[] = '- Belum ada daftar dokumen.';
        } else {
            foreach ($docs as $i => $d) {
                $no = $i + 1;
                $st = $stLabel[$d->status_dokumen ?? 'belum'] ?? 'Belum';
                $vf = $vfLabel[$d->verifikasi_status ?? 'belum'] ?? 'Belum Verif';
                $tag = !empty($d->is_tambahan) ? ' [Tambahan]' : '';
                $line = "{$no}. {$d->nama_dokumen}{$tag} — *{$st}* ({$vf})";
                if (!empty($d->catatan)) {
                    $line .= "\n   Catatan: " . trim((string) $d->catatan);
                }
                if (!empty($d->link_dokumen)) {
                    $line .= "\n   Dokumen: " . trim((string) $d->link_dokumen);
                }
                if (!empty($d->link_bukti_verifikasi)) {
                    $line .= "\n   Bukti Verifikasi: " . trim((string) $d->link_bukti_verifikasi);
                }
                $lines[] = $line;
            }
        }

        $lines[] = '';
        $lines[] = 'Dikirim oleh: ' . ($senderName ?: 'Regulatory');
        $lines[] = 'Detail: ' . $detailUrl;

        return implode("\n", $lines);
    }

    /**
     * Parse kolom link_dokumen (mendukung single URL lama maupun JSON array multi-link Drive).
     * Mengembalikan array of ['label' => string, 'url' => string].
     */
    public static function parseLinks($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return [];
        }
        if ($raw[0] === '[') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $out = [];
                foreach ($decoded as $item) {
                    if (is_string($item)) {
                        $u = trim($item);
                        if ($u !== '') {
                            $out[] = ['label' => '', 'url' => $u];
                        }
                    } elseif (is_array($item)) {
                        $u = trim((string) ($item['url'] ?? ''));
                        if ($u !== '') {
                            $out[] = [
                                'label' => trim((string) ($item['label'] ?? '')),
                                'url'   => $u,
                            ];
                        }
                    }
                }
                return $out;
            }
        }
        return [['label' => '', 'url' => $raw]];
    }

    /**
     * Encode input array URL & label menjadi string JSON (atau null jika kosong).
     */
    public static function encodeLinks($urls, $labels = [])
    {
        if (!is_array($urls)) {
            $u = trim((string) $urls);
            return $u !== '' ? $u : null;
        }
        $items = [];
        foreach ($urls as $idx => $rawUrl) {
            $u = trim((string) $rawUrl);
            if ($u === '') {
                continue;
            }
            $lbl = is_array($labels) ? trim((string) ($labels[$idx] ?? '')) : '';
            $items[] = ['label' => $lbl, 'url' => $u];
        }
        if (empty($items)) {
            return null;
        }
        return json_encode($items, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Parse kolom daftar_dokumen (JSON array of ['nama', 'link', 'hasil']) pada Surat Kontrol.
     */
    public static function parseKontrolDokumen($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '' || $raw[0] !== '[') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $out = [];
        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }
            $nama  = trim((string) ($item['nama'] ?? ''));
            $link  = trim((string) ($item['link'] ?? ''));
            $hasil = trim((string) ($item['hasil'] ?? ''));
            if ($nama === '' && $link === '' && $hasil === '') {
                continue;
            }
            $out[] = ['nama' => $nama, 'link' => $link, 'hasil' => $hasil];
        }
        return $out;
    }

    /**
     * Encode input array daftar dokumen yang dikonsultasikan menjadi JSON (atau null jika kosong).
     */
    public static function encodeKontrolDokumen($names, $links = [], $hasils = [])
    {
        if (!is_array($names)) {
            return null;
        }
        $items = [];
        foreach ($names as $idx => $rawNama) {
            $nama  = trim((string) $rawNama);
            $link  = is_array($links) ? trim((string) ($links[$idx] ?? '')) : '';
            $hasil = is_array($hasils) ? trim((string) ($hasils[$idx] ?? '')) : '';
            if ($nama === '' && $link === '' && $hasil === '') {
                continue;
            }
            $items[] = [
                'nama'  => $nama !== '' ? $nama : '-',
                'link'  => $link,
                'hasil' => $hasil,
            ];
        }
        if (empty($items)) {
            return null;
        }
        return json_encode($items, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Susun pesan WA Surat Kontrol (dinamis sesuai instansi & jenis perizinan, dikirim manual ke grup izin).
     */
    public static function buildSuratKontrolWaMessage($tracking, $sk, $senderName, $detailUrl)
    {
        $statusLabel = [
            'terjadwal'    => 'Terjadwal',
            'selesai'      => 'Selesai',
            'perlu_revisi' => 'Perlu Revisi',
            'disetujui'    => 'Disetujui / OK',
            'lainnya'      => !empty($sk->status_lainnya) ? ('Lainnya: ' . trim((string) $sk->status_lainnya)) : 'Lainnya',
        ];
        $st = $statusLabel[$sk->status_kontrol ?? 'selesai'] ?? 'Selesai';
        $tgl = !empty($sk->tgl_kunjungan) ? date('d-M-Y', strtotime((string) $sk->tgl_kunjungan)) : '-';
        $instansi = trim((string) ($tracking->nama_instansi ?? '')) ?: 'Instansi';
        $jenis    = trim((string) ($tracking->nama_jenis ?? ''));
        $tujuanDefault = trim((string) ($tracking->nama_instansi_lengkap ?? '')) ?: $instansi;
        $headerTitle = '*SURAT KONTROL ' . strtoupper($instansi) . ($jenis !== '' ? ' (' . strtoupper($jenis) . ')' : '') . ' — TRACKING PERIZINAN*';

        $lines = [
            $headerTitle,
            '',
            '• Kode Tracking : ' . ($tracking->kode_tracking ?? '-'),
            '• Instansi / Jenis : ' . $instansi . ' — *' . ($jenis !== '' ? $jenis : '-') . '*',
            '• Produk Terkait : *' . ((!empty($sk->nama_produk) ? $sk->nama_produk : ($tracking->nama_produk ?? '-')) ?: '-') . '*',
        ];
        if (!empty($sk->no_surat_kontrol)) {
            $lines[] = '• No. Surat Kontrol : ' . $sk->no_surat_kontrol;
        }
        $lines[] = '• Tanggal Kunjungan : *' . $tgl . '*' . (!empty($sk->waktu_konsultasi) ? (' (' . trim((string) $sk->waktu_konsultasi) . ')') : '');
        $lines[] = '• Tujuan : ' . (!empty($sk->lokasi_tujuan) ? $sk->lokasi_tujuan : $tujuanDefault);
        if (!empty($sk->unit_konsultasi)) {
            $lines[] = '• Subdit / Unit Konsultasi : ' . trim((string) $sk->unit_konsultasi);
        }
        $lines[] = '• Petugas Regulatory : ' . (!empty($sk->petugas_regulatory) ? $sk->petugas_regulatory : '-');
        if (!empty($sk->pic_instansi)) {
            $lines[] = '• PIC / Evaluator ' . $instansi . ' : ' . $sk->pic_instansi;
        }
        $lines[] = '• Status Kontrol : *' . $st . '*';

        $dokKonsul = self::parseKontrolDokumen($sk->daftar_dokumen ?? '');
        if (!empty($dokKonsul)) {
            $lines[] = '';
            $lines[] = '*Daftar Dokumen Dikonsultasikan:*';
            foreach ($dokKonsul as $i => $dk) {
                $line = ($i + 1) . '. ' . $dk['nama'];
                if ($dk['hasil'] !== '') {
                    $line .= ' — ' . $dk['hasil'];
                }
                if ($dk['link'] !== '') {
                    $line .= "\n   Link: " . $dk['link'];
                }
                $lines[] = $line;
            }
        }

        if (!empty($sk->detail_data)) {
            $lines[] = '';
            $lines[] = '*Data Detail Pengajuan:*';
            $lines[] = trim((string) $sk->detail_data);
        }

        $hasilText  = trim((string) ($sk->hasil_kunjungan ?? ''));
        $tindakText = trim((string) ($sk->tindak_lanjut ?? ''));
        $normLine   = static function ($s) {
            return preg_replace("/\r\n?/", "\n", $s);
        };

        $lines[] = '';
        $lines[] = '*Hasil Kunjungan / Konsultasi (' . $instansi . '):*';
        $lines[] = $hasilText !== '' ? $hasilText : ($tindakText !== '' ? $tindakText : '-');

        if ($tindakText !== '' && $normLine($tindakText) !== $normLine($hasilText)) {
            $lines[] = '';
            $lines[] = '*Tindak Lanjut:*';
            $lines[] = $tindakText;
        }
        $links = self::parseLinks($sk->link_dokumen ?? '');
        if (!empty($links)) {
            $lines[] = '';
            $lines[] = '*Link Drive Bukti Konsultasi:*';
            foreach ($links as $i => $lk) {
                $prefix = $lk['label'] !== ''
                    ? ($lk['label'] . ': ')
                    : (count($links) === 1 ? '' : ('Link ' . ($i + 1) . ': '));
                $lines[] = '• ' . $prefix . $lk['url'];
            }
        }

        $lines[] = '';
        $lines[] = 'Dikirim oleh: ' . ($senderName ?: 'Regulatory');
        $lines[] = 'Detail Tracking: ' . $detailUrl;

        return implode("\n", $lines);
    }

    /**
     * Susun pesan WA update Histori Proses Perizinan ke grup Izin.
     */
    public static function buildHistoriProsesWaMessage($tracking, $histori, $senderName, $detailUrl)
    {
        $instansi = trim((string) ($tracking->nama_instansi ?? '')) ?: 'Instansi';
        $jenis    = trim((string) ($tracking->nama_jenis ?? ''));
        $tgl      = !empty($histori->tgl_proses) ? date('d-M-Y', strtotime((string) $histori->tgl_proses)) : '-';
        $tahap    = trim((string) ($histori->tahap ?? '-')) ?: '-';
        $ket      = trim((string) ($histori->keterangan ?? '-')) ?: '-';
        $pic      = trim((string) ($histori->oleh_nama ?? '')) ?: '-';
        $bukti    = trim((string) ($histori->link_bukti ?? ''));

        $headerTitle = '*UPDATE HISTORI PROSES PERIZINAN — ' . strtoupper($instansi) . ($jenis !== '' ? ' (' . strtoupper($jenis) . ')' : '') . '*';

        $lines = [
            $headerTitle,
            '',
            '• Kode Tracking : ' . ($tracking->kode_tracking ?? '-'),
            '• Instansi / Jenis : ' . $instansi . ' — *' . ($jenis !== '' ? $jenis : '-') . '*',
            '• Produk / Perizinan : *' . ($tracking->nama_produk ?? '-') . '*',
        ];
        if (!empty($tracking->no_pengajuan)) {
            $lines[] = '• No. Pengajuan : ' . trim((string) $tracking->no_pengajuan);
        }
        $lines[] = '• Tanggal Proses : *' . $tgl . '*';
        $lines[] = '• Tahap Proses : *' . $tahap . '*';
        $lines[] = '• PIC / Oleh : ' . $pic;
        $lines[] = '';
        $lines[] = '*Keterangan / Detail Progres:*';
        $lines[] = $ket;

        if ($bukti !== '') {
            $lines[] = '';
            $lines[] = 'Bukti / Link : ' . $bukti;
        }

        $lines[] = '';
        $lines[] = 'Dikirim oleh: ' . ($senderName ?: 'Regulatory');
        $lines[] = 'Detail Tracking: ' . $detailUrl;

        return implode("\n", $lines);
    }

    /**
     * Susun pesan WA pengingat masa berlaku AKL / AKD (1 tahun / 6 bulan / 3 bulan sebelum habis).
     */
    public static function buildAklReminderMessage(array $items, $recipientLabel, $aklUrl)
    {
        $cats = [];
        foreach ($items as $it) {
            $c = strtoupper(trim((string) ($it['kategori'] ?? 'AKL')));
            if ($c !== '' && !in_array($c, $cats, true)) {
                $cats[] = $c;
            }
        }
        $catTitle = !empty($cats) ? implode(' & ', $cats) : 'AKL & AKD';

        $lines = [
            '*PENGINGAT MASA BERLAKU DOKUMEN ' . $catTitle . '*',
            '',
            'Yth. ' . $recipientLabel . ',',
            'Berikut daftar dokumen *' . $catTitle . '* yang mendekati masa habis berlaku (' . count($items) . ' dokumen):',
            '',
        ];

        foreach ($items as $idx => $item) {
            $no = $idx + 1;
            $kat = strtoupper(trim((string) ($item['kategori'] ?? 'AKL')));
            $tglAkhir = !empty($item['tgl_akhir']) ? date('d-M-Y', strtotime($item['tgl_akhir'])) : '-';
            $lines[] = "{$no}. *[{$kat}] {$item['nama_dokumen']}*";
            $lines[] = "   Masa Berlaku s/d : *{$tglAkhir}* (Sisa {$item['days_left']} hari)";
            $lines[] = "   Pengingat : {$item['milestone_label']}";
            if (!empty($item['file'])) {
                $lines[] = "   Link : {$item['file']}";
            }
        }

        $lines[] = '';
        $lines[] = 'Mohon segera ditindaklanjuti proses perpanjangan ' . $catTitle . ' terkait.';
        $lines[] = 'Cek Monitoring ' . $catTitle . ': ' . $aklUrl;

        return implode("\n", $lines);
    }

    /**
     * Master pilihan kategori & sub-jenis dokumen permintaan perizinan (REQ-IT-202612-006).
     */
    public static function getJenisDokumenPermintaanOptions()
    {
        return [
            'Dokumen SOP' => [
                'SOP instalasi',
                'SOP kebocoran tabung',
                'SOP pengoperasian',
                'SOP uji paparan radiasi',
                'SOP QC',
                'SOP uji fungsi',
                'SOP acceptance test',
                'SOP Pengukuran Radiasi Pada Gedung Bertingkat',
            ],
            'Dokumen program proteksi dan keselamatan radiasi' => [],
            'Dokumen bangunan utilitas'                        => [],
            'Dokumen rencana teknis'                           => [],
            'Dokumen Kajian'                                   => [],
        ];
    }

    public static function getTimTujuanLabel($tim)
    {
        $map = [
            'teknisi' => 'Teknisi',
            'visilab' => 'Visilab',
            'lainnya' => 'Lainnya',
        ];
        $k = strtolower(trim((string) $tim));
        return $map[$k] ?? 'Teknisi';
    }

    /**
     * Ringkasan status permintaan dokumen internal (mendukung alur 2 tahap).
     */
    public static function summarizePermintaanInternal(array $requests)
    {
        $total = count($requests);
        $menunggu = 0;
        $menungguChecker = 0;
        $menungguRegulatory = 0;
        $diserahkan = 0;
        $revisi = 0;
        $diterima = 0;

        foreach ($requests as $r) {
            $st = is_array($r) ? ($r['status_permintaan'] ?? 'diminta') : ($r->status_permintaan ?? 'diminta');
            if ($st === 'diterima') {
                $diterima++;
            } elseif ($st === 'menunggu_checker') {
                $menungguChecker++;
            } elseif ($st === 'menunggu_regulatory' || $st === 'diserahkan') {
                $menungguRegulatory++;
                $diserahkan++;
            } elseif ($st === 'revisi' || $st === 'revisi_checker') {
                $revisi++;
            } else {
                $menunggu++;
            }
        }

        return [
            'total'               => $total,
            'menunggu'            => $menunggu,
            'menunggu_checker'    => $menungguChecker,
            'menunggu_regulatory' => $menungguRegulatory,
            'diserahkan'          => $diserahkan,
            'revisi'              => $revisi,
            'diterima'            => $diterima,
            'open'                => $menunggu + $revisi,
        ];
    }

    /**
     * Susun pesan WA permintaan dokumen (atau revisi) ke PIC pembuat dokumen.
     */
    public static function buildPermintaanInternalWaMessage($tracking, $req, $detailUrl, $petunjuk = '')
    {
        $st = (string) ($req->status_permintaan ?? 'diminta');
        $isRevisi = in_array($st, ['revisi', 'revisi_checker'], true);
        $isRevisiTim = ($st === 'revisi_checker');
        $header   = $isRevisi
            ? ($isRevisiTim
                ? '*REVISI DOKUMEN PERIZINAN (CEK TIM TERKAIT)*'
                : '*REVISI PERMINTAAN DOKUMEN PERIZINAN (INTERNAL)*')
            : '*PERMINTAAN DOKUMEN PERIZINAN KE PIHAK INTERNAL*';

        $targetNama = trim((string) ($req->target_nama ?? 'Rekan Internal'));
        $reqBy      = trim((string) ($req->requested_by_nama ?? 'Tim Regulatory'));
        $timLabel   = self::getTimTujuanLabel($req->tim_tujuan ?? 'teknisi');

        $lines = [
            $header,
            '',
            'Halo *' . $targetNama . '*,',
            ($isRevisiTim
                ? 'Reviewer/Checker tim terkait (*' . trim((string) ($req->checker_nama ?? 'Tim Terkait')) . '*) meminta revisi atas dokumen perizinan berikut:'
                : ($isRevisi
                    ? 'Tim Regulatory meminta revisi/kelengkapan ulang atas dokumen perizinan berikut:'
                    : 'Tim Regulatory mengajukan permintaan dokumen perizinan berikut:')),
            '',
        ];

        if (!empty($req->kode_tiket)) {
            $lines[] = '• No. Tiket : *' . $req->kode_tiket . '*';
        }
        if ($tracking && !empty($tracking->kode_tracking)) {
            $lines[] = '• Kode Tracking : ' . $tracking->kode_tracking;
            $lines[] = '• Instansi / Jenis : ' . ($tracking->nama_instansi ?? '-') . ' — *' . ($tracking->nama_jenis ?? '-') . '*';
            $lines[] = '• Produk / Perizinan : *' . ($tracking->nama_produk ?? '-') . '*';
        }
        if (!empty($req->tim_tujuan)) {
            $lines[] = '• Tim Tujuan : *' . $timLabel . '*';
        }
        $lines[] = '• Nama Dokumen : *' . ($req->nama_dokumen ?? '-') . '*';
        $lines[] = '• Diminta Oleh : ' . $reqBy;
        if (!empty($req->checker_nama)) {
            $lines[] = '• Reviewer/Checker Tahap 1 : ' . $req->checker_nama;
        }

        if (!empty($req->tgl_target)) {
            $lines[] = '• Deadline : *' . date('d-M-Y', strtotime((string) $req->tgl_target)) . '*';
        }

        if ($isRevisiTim && !empty($req->checker_catatan)) {
            $lines[] = '';
            $lines[] = '*Catatan Revisi dari Tim Terkait / Checker:*';
            $lines[] = trim((string) $req->checker_catatan);
        } elseif (!empty($req->catatan_regulatory)) {
            $lines[] = '';
            $lines[] = '*Catatan Permintaan dari Regulatory:*';
            $lines[] = trim((string) $req->catatan_regulatory);
        }

        if (!empty($req->catatan_diskusi)) {
            $lines[] = '';
            $lines[] = '*Catatan Hasil Diskusi:*';
            $lines[] = trim((string) $req->catatan_diskusi);
        }

        $petTrim = trim((string) $petunjuk);
        if ($petTrim !== '') {
            $snippet = mb_strlen($petTrim) > 450 ? (mb_substr($petTrim, 0, 447) . '...') : $petTrim;
            $lines[] = '';
            $lines[] = '*Petunjuk / Pedoman Dokumen (Acuan):*';
            $lines[] = $snippet;
        }

        $lines[] = '';
        $lines[] = 'Silakan input link Google Drive dokumen dan catatan melalui portal berikut:';
        $lines[] = $detailUrl;

        return implode("\n", $lines);
    }

    /**
     * Pesan WA ke Grup Visi Yosindo Medikal saat tiket permintaan dokumen perizinan dibuat.
     */
    public static function buildPermintaanGroupWaMessage($req, $tracking, $portalUrl)
    {
        $timLabel = self::getTimTujuanLabel($req->tim_tujuan ?? 'teknisi');
        $lines = [
            '*PERMINTAAN DOKUMEN PERIZINAN BARU*',
            '',
            'Tim Regulatory mengajukan permintaan dokumen perizinan kepada Tim *' . $timLabel . '*:',
            '',
        ];
        if (!empty($req->kode_tiket)) {
            $lines[] = '• No. Tiket : *' . $req->kode_tiket . '*';
        }
        if ($tracking && !empty($tracking->kode_tracking)) {
            $lines[] = '• Tracking : ' . $tracking->kode_tracking . ' (' . ($tracking->nama_produk ?? '-') . ')';
        }
        $lines[] = '• Tim Tujuan : *' . $timLabel . '*';
        $lines[] = '• Jenis / Nama Dokumen : *' . ($req->nama_dokumen ?? '-') . '*';
        $lines[] = '• PIC Pembuat : *' . trim((string) ($req->target_nama ?? '-')) . '*';
        if (!empty($req->checker_nama)) {
            $lines[] = '• Checker Tahap 1 : ' . trim((string) $req->checker_nama);
        }
        if (!empty($req->tgl_target)) {
            $lines[] = '• Deadline : *' . date('d-M-Y', strtotime((string) $req->tgl_target)) . '*';
        }
        $lines[] = '• Pemohon : ' . trim((string) ($req->requested_by_nama ?? 'Tim Regulatory'));
        if (!empty($req->catatan_regulatory)) {
            $lines[] = '';
            $lines[] = '*Catatan:* ' . trim((string) $req->catatan_regulatory);
        }
        $lines[] = '';
        $lines[] = 'Detail & upload link Google Drive: ' . $portalUrl;

        return implode("\n", $lines);
    }

    /**
     * Pesan WA ke Checker Tahap 1 (Head of Technician / Tim Visilab / Checker Ahli) saat PIC upload link dokumen.
     */
    public static function buildCheckerNotifWaMessage($req, $tracking, $portalUrl)
    {
        $checkerNama = trim((string) ($req->checker_nama ?? 'Reviewer'));
        $picNama     = trim((string) ($req->target_nama ?? 'PIC'));
        $timLabel    = self::getTimTujuanLabel($req->tim_tujuan ?? 'teknisi');

        $lines = [
            '*PENGECEKAN DOKUMEN PERIZINAN (TAHAP 1)*',
            '',
            'Halo *' . $checkerNama . '*,',
            'PIC (*' . $picNama . '*) telah menyerahkan dokumen perizinan dan menunggu pengecekan/approval Anda:',
            '',
        ];
        if (!empty($req->kode_tiket)) {
            $lines[] = '• No. Tiket : *' . $req->kode_tiket . '*';
        }
        if ($tracking && !empty($tracking->kode_tracking)) {
            $lines[] = '• Tracking : ' . $tracking->kode_tracking . ' — ' . ($tracking->nama_produk ?? '-');
        }
        $lines[] = '• Tim : ' . $timLabel;
        $lines[] = '• Dokumen : *' . ($req->nama_dokumen ?? '-') . '*';
        if (!empty($req->tgl_target)) {
            $lines[] = '• Deadline : *' . date('d-M-Y', strtotime((string) $req->tgl_target)) . '*';
        }
        if (!empty($req->link_dokumen)) {
            $lines[] = '• Link Google Drive : ' . trim((string) $req->link_dokumen);
        }
        if (!empty($req->catatan_internal)) {
            $lines[] = '';
            $lines[] = '*Catatan PIC:* ' . trim((string) $req->catatan_internal);
        }
        $lines[] = '';
        $lines[] = 'Silakan cek (Approved / Revisi) melalui portal:';
        $lines[] = $portalUrl;

        return implode("\n", $lines);
    }

    /**
     * Susun pesan WA notifikasi ke Regulatory saat dokumen sudah diserahkan / di-approve Tahap 1.
     */
    public static function buildResponInternalWaMessage($tracking, $req, $detailUrl)
    {
        $targetNama  = trim((string) ($req->target_nama ?? 'Pihak Internal'));
        $isFromCheck = (($req->checker_status ?? '') === 'approved' && !empty($req->checker_nama));
        $header      = $isFromCheck
            ? '*DOKUMEN PERIZINAN APPROVED TIM — SIAP CEK REGULATORY*'
            : '*DOKUMEN INTERNAL TELAH DISERAHKAN*';

        $lines = [
            $header,
            '',
            ($isFromCheck
                ? 'Dokumen dari *' . $targetNama . '* telah *APPROVED* oleh Checker Tahap 1 (*' . trim((string) $req->checker_nama) . '*) dan siap diperiksa oleh Regulatory:'
                : 'Pihak internal (*' . $targetNama . '*) telah menginput link dokumen yang diminta:'),
            '',
        ];
        if (!empty($req->kode_tiket)) {
            $lines[] = '• No. Tiket : *' . $req->kode_tiket . '*';
        }
        if ($tracking && !empty($tracking->kode_tracking)) {
            $lines[] = '• Kode Tracking : ' . ($tracking->kode_tracking ?? '-');
            $lines[] = '• Produk / Perizinan : *' . ($tracking->nama_produk ?? '-') . '*';
        }
        $lines[] = '• Nama Dokumen : *' . ($req->nama_dokumen ?? '-') . '*';
        if (!empty($req->link_dokumen)) {
            $lines[] = '• Link Dokumen : ' . trim((string) $req->link_dokumen);
        }
        if ($isFromCheck && !empty($req->checker_catatan)) {
            $lines[] = '';
            $lines[] = '*Catatan Approval Tim / Checker:*';
            $lines[] = trim((string) $req->checker_catatan);
        }
        if (!empty($req->catatan_internal)) {
            $lines[] = '';
            $lines[] = '*Catatan dari Pihak Internal:*';
            $lines[] = trim((string) $req->catatan_internal);
        }
        if (!empty($req->catatan_diskusi)) {
            $lines[] = '';
            $lines[] = '*Catatan Hasil Diskusi:*';
            $lines[] = trim((string) $req->catatan_diskusi);
        }
        $lines[] = '';
        $lines[] = 'Silakan review dan konfirmasi diterima / revisi di: ' . $detailUrl;

        return implode("\n", $lines);
    }

    /**
     * Pesan WA ke Grup Perizinan saat dokumen sudah sesuai & dikonfirmasi diterima oleh Regulatory.
     */
    public static function buildApprovedGroupPerizinanWaMessage($req, $tracking, $portalUrl)
    {
        $timLabel = self::getTimTujuanLabel($req->tim_tujuan ?? 'teknisi');
        $lines = [
            '*DOKUMEN PERIZINAN DISETUJUI & DITERIMA REGULATORY*',
            '',
            'Dokumen perizinan berikut telah selesai diperiksa dan dinyatakan *SESUAI / DITERIMA*:',
            '',
        ];
        if (!empty($req->kode_tiket)) {
            $lines[] = '• No. Tiket : *' . $req->kode_tiket . '*';
        }
        if ($tracking && !empty($tracking->kode_tracking)) {
            $lines[] = '• Tracking : ' . $tracking->kode_tracking . ' — *' . ($tracking->nama_produk ?? '-') . '*';
        }
        $lines[] = '• Tim Penyusun : ' . $timLabel . ' (*' . trim((string) ($req->target_nama ?? '-')) . '*)';
        if (!empty($req->checker_nama)) {
            $lines[] = '• Checker Tahap 1 : ' . trim((string) $req->checker_nama);
        }
        $lines[] = '• Dokumen : *' . ($req->nama_dokumen ?? '-') . '*';
        if (!empty($req->link_dokumen)) {
            $lines[] = '• Link Download (Drive) : ' . trim((string) $req->link_dokumen);
        }
        $lines[] = '';
        $lines[] = 'Riwayat lengkap: ' . $portalUrl;

        return implode("\n", $lines);
    }

    // -------------------------------------------------------------------------
    // MASTER DATA (INSTANSI, JENIS PERIZINAN, MASTER DOKUMEN)
    // -------------------------------------------------------------------------

    public function getInstansiList($onlyActive = true)
    {
        if ($onlyActive) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('urutan', 'ASC')->order_by('id', 'ASC')->get('tp_instansi')->result();
    }

    public function getInstansiByKode($kode)
    {
        return $this->db->get_where('tp_instansi', ['kode' => strtolower(trim((string) $kode)), 'is_active' => 1])->row();
    }

    public function getInstansiById($id)
    {
        return $this->db->get_where('tp_instansi', ['id' => (int) $id])->row();
    }

    public function saveInstansi($nama, $namaLengkap = '', $id = 0)
    {
        $nama = trim((string) $nama);
        $namaLengkap = trim((string) $namaLengkap);
        if ($id > 0) {
            $this->db->where('id', (int) $id)->update('tp_instansi', [
                'nama'         => $nama,
                'nama_lengkap' => $namaLengkap !== '' ? $namaLengkap : $nama,
            ]);
            return (int) $id;
        }
        $kode = self::slugifyKode($nama);
        $exists = $this->db->get_where('tp_instansi', ['kode' => $kode])->row();
        if ($exists) {
            $kode .= '_' . substr((string) time(), -4);
        }
        $maxU = (int) ($this->db->select_max('urutan')->get('tp_instansi')->row()->urutan ?? 0);
        $this->db->insert('tp_instansi', [
            'kode'         => $kode,
            'nama'         => $nama,
            'nama_lengkap' => $namaLengkap !== '' ? $namaLengkap : $nama,
            'urutan'       => $maxU + 1,
            'is_active'    => 1,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    public function deleteInstansi($id)
    {
        return $this->db->where('id', (int) $id)->update('tp_instansi', ['is_active' => 0]);
    }

    public function getJenisByInstansi($idInstansi = 0, $onlyActive = true)
    {
        $this->db->select('j.*, i.nama AS nama_instansi, i.kode AS kode_instansi, (SELECT COUNT(*) FROM tp_master_dokumen m WHERE m.id_jenis = j.id AND m.is_active = 1) AS total_master_dok')
            ->from('tp_jenis_perizinan j')
            ->join('tp_instansi i', 'i.id = j.id_instansi', 'inner');
        if ($idInstansi > 0) {
            $this->db->where('j.id_instansi', (int) $idInstansi);
        }
        if ($onlyActive) {
            $this->db->where('j.is_active', 1);
            $this->db->where('i.is_active', 1);
        }
        return $this->db->order_by('i.urutan', 'ASC')->order_by('j.urutan', 'ASC')->order_by('j.id', 'ASC')->get()->result();
    }

    public function getJenisById($id)
    {
        return $this->db->get_where('tp_jenis_perizinan', ['id' => (int) $id])->row();
    }

    public function saveJenis($idInstansi, $nama, $deskripsi = '', $id = 0)
    {
        if ($id > 0) {
            $this->db->where('id', (int) $id)->update('tp_jenis_perizinan', [
                'id_instansi' => (int) $idInstansi,
                'nama'        => trim((string) $nama),
                'deskripsi'   => trim((string) $deskripsi) ?: null,
            ]);
            return (int) $id;
        }
        $maxU = (int) ($this->db->select_max('urutan')->where('id_instansi', (int) $idInstansi)->get('tp_jenis_perizinan')->row()->urutan ?? 0);
        $this->db->insert('tp_jenis_perizinan', [
            'id_instansi' => (int) $idInstansi,
            'nama'        => trim((string) $nama),
            'deskripsi'   => trim((string) $deskripsi) ?: null,
            'urutan'      => $maxU + 1,
            'is_active'   => 1,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    public function deleteJenis($id)
    {
        return $this->db->where('id', (int) $id)->update('tp_jenis_perizinan', ['is_active' => 0]);
    }

    public function getMasterDokumenByJenis($idJenis = 0, $onlyActive = true)
    {
        $this->db->select('m.*, j.nama AS nama_jenis, i.nama AS nama_instansi')
            ->from('tp_master_dokumen m')
            ->join('tp_jenis_perizinan j', 'j.id = m.id_jenis', 'inner')
            ->join('tp_instansi i', 'i.id = j.id_instansi', 'inner');
        if ($idJenis > 0) {
            $this->db->where('m.id_jenis', (int) $idJenis);
        }
        if ($onlyActive) {
            $this->db->where('m.is_active', 1);
        }
        return $this->db
            ->order_by('m.id_jenis', 'ASC')
            ->order_by("CASE WHEN m.kelompok_form IS NULL OR TRIM(m.kelompok_form) = '' THEN 1 ELSE 0 END", 'ASC', false)
            ->order_by('m.kelompok_form', 'ASC')
            ->order_by('m.urutan', 'ASC')
            ->order_by('m.id', 'ASC')
            ->get()
            ->result();
    }

    public static function mergeUniqueDocNames(array $primary, array $secondary = [])
    {
        $seen = [];
        $out = [];
        foreach (array_merge($primary, $secondary) as $raw) {
            $name = is_object($raw) ? ($raw->nama_dokumen ?? '') : (is_array($raw) ? ($raw['nama_dokumen'] ?? '') : $raw);
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }
            $key = strtolower(preg_replace('/\s+/', ' ', $name));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = (object) ['nama_dokumen' => $name];
        }
        usort($out, function ($a, $b) {
            return strcasecmp($a->nama_dokumen, $b->nama_dokumen);
        });
        return $out;
    }

    public function getAllDistinctMasterDokumenNames()
    {
        $fromMaster = $this->db->select('DISTINCT(nama_dokumen) AS nama_dokumen', false)
            ->from('tp_master_dokumen')
            ->where('is_active', 1)
            ->order_by('nama_dokumen', 'ASC')
            ->get()
            ->result();

        $fromTracking = $this->db->select('DISTINCT(nama_dokumen) AS nama_dokumen', false)
            ->from('tp_tracking_dokumen')
            ->order_by('nama_dokumen', 'ASC')
            ->get()
            ->result();

        return self::mergeUniqueDocNames($fromMaster, $fromTracking);
    }

    public function saveMasterDokumen($idJenis, $namaDokumen, $keteranganDefault = '', $wajib = 1, $urutan = 0, $id = 0, $petunjuk = '', $kelompokForm = '')
    {
        $payload = [
            'id_jenis'           => (int) $idJenis,
            'kelompok_form'      => trim((string) $kelompokForm) ?: null,
            'nama_dokumen'       => trim((string) $namaDokumen),
            'keterangan_default' => trim((string) $keteranganDefault) ?: null,
            'petunjuk'           => trim((string) $petunjuk) ?: null,
            'wajib'              => $wajib ? 1 : 0,
        ];
        if ($id > 0) {
            if ($urutan > 0) {
                $payload['urutan'] = (int) $urutan;
            }
            $this->db->where('id', (int) $id)->update('tp_master_dokumen', $payload);
            return (int) $id;
        }
        $maxU = (int) ($this->db->select_max('urutan')->where('id_jenis', (int) $idJenis)->get('tp_master_dokumen')->row()->urutan ?? 0);
        $payload['urutan'] = $urutan > 0 ? (int) $urutan : ($maxU + 1);
        $payload['is_active'] = 1;
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('tp_master_dokumen', $payload);
        return (int) $this->db->insert_id();
    }

    public function updateMasterDokumenPetunjuk($idMaster, $petunjuk)
    {
        return $this->db->where('id', (int) $idMaster)->update('tp_master_dokumen', [
            'petunjuk' => trim((string) $petunjuk) ?: null,
        ]);
    }

    public function getMasterDokumenById($id)
    {
        return $this->db->get_where('tp_master_dokumen', ['id' => (int) $id])->row();
    }

    /**
     * Peta petunjuk berdasarkan nama dokumen (case-insensitive) untuk fallback lookup.
     */
    public function getPetunjukMapByNames(array $names = [])
    {
        $this->db->select('id, nama_dokumen, petunjuk')
            ->from('tp_master_dokumen')
            ->where('is_active', 1)
            ->where('petunjuk IS NOT NULL', null, false)
            ->where("TRIM(petunjuk) != ''", null, false);
        $rows = $this->db->order_by('id', 'DESC')->get()->result();

        $map = [];
        foreach ($rows as $r) {
            $key = strtolower(preg_replace('/\s+/', ' ', trim((string) $r->nama_dokumen)));
            if ($key !== '' && !isset($map[$key])) {
                $map[$key] = [
                    'id'       => (int) $r->id,
                    'petunjuk' => (string) $r->petunjuk,
                ];
            }
        }
        return $map;
    }

    public function deleteMasterDokumen($id)
    {
        return $this->db->where('id', (int) $id)->update('tp_master_dokumen', ['is_active' => 0]);
    }

    // -------------------------------------------------------------------------
    // TRACKING PERIZINAN & CHECKLIST DOKUMEN
    // -------------------------------------------------------------------------

    public function generateKodeTracking($kodeInstansi)
    {
        $prefix = 'TP-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', (string) $kodeInstansi), 0, 3)) . '-' . date('Ym') . '-';
        $last = $this->db->select('kode_tracking')
            ->from('tp_tracking')
            ->like('kode_tracking', $prefix, 'after')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get()
            ->row();

        $next = 1;
        if ($last && preg_match('/(\d+)$/', $last->kode_tracking, $m)) {
            $next = ((int) $m[1]) + 1;
        }
        return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    public function getTrackingList($idInstansi = 0, $idJenis = 0, $status = '')
    {
        $this->db->select('t.*, i.nama AS nama_instansi, i.kode AS kode_instansi, j.nama AS nama_jenis,
            (SELECT COUNT(*) FROM tp_tracking_dokumen d WHERE d.id_tracking = t.id) AS total_dok,
            (SELECT COUNT(*) FROM tp_tracking_dokumen d WHERE d.id_tracking = t.id AND d.status_dokumen = "lengkap") AS total_lengkap,
            (SELECT COUNT(*) FROM tp_tracking_dokumen d WHERE d.id_tracking = t.id AND d.verifikasi_status = "ok") AS total_verif_ok,
            (SELECT COUNT(*) FROM tp_surat_kontrol s WHERE s.id_tracking = t.id AND s.is_deleted = 0) AS total_surat_kontrol,
            (SELECT COUNT(*) FROM tp_tracking_histori h WHERE h.id_tracking = t.id AND h.is_deleted = 0) AS total_histori,
            (SELECT COUNT(*) FROM tp_permintaan_internal r WHERE r.id_tracking = t.id AND r.is_deleted = 0) AS total_permintaan_internal,
            (SELECT COUNT(*) FROM tp_permintaan_internal r WHERE r.id_tracking = t.id AND r.is_deleted = 0 AND r.status_permintaan IN ("diminta","proses","revisi")) AS open_permintaan_internal,
            (SELECT h.tahap FROM tp_tracking_histori h WHERE h.id_tracking = t.id AND h.is_deleted = 0 ORDER BY h.tgl_proses DESC, h.id DESC LIMIT 1) AS last_tahap,
            (SELECT h.tgl_proses FROM tp_tracking_histori h WHERE h.id_tracking = t.id AND h.is_deleted = 0 ORDER BY h.tgl_proses DESC, h.id DESC LIMIT 1) AS last_tgl_proses')
            ->from('tp_tracking t')
            ->join('tp_instansi i', 'i.id = t.id_instansi', 'inner')
            ->join('tp_jenis_perizinan j', 'j.id = t.id_jenis', 'inner')
            ->where('t.is_deleted', 0);

        if ($idInstansi > 0) {
            $this->db->where('t.id_instansi', (int) $idInstansi);
        }
        if ($idJenis > 0) {
            $this->db->where('t.id_jenis', (int) $idJenis);
        }
        if ($status !== '' && in_array($status, ['proses', 'revisi', 'selesai', 'batal'], true)) {
            $this->db->where('t.status', $status);
        }

        return $this->db->order_by('t.id', 'DESC')->get()->result();
    }

    public function getTrackingById($id)
    {
        return $this->db->select('t.*, i.nama AS nama_instansi, i.nama_lengkap AS nama_instansi_lengkap, i.kode AS kode_instansi, j.nama AS nama_jenis')
            ->from('tp_tracking t')
            ->join('tp_instansi i', 'i.id = t.id_instansi', 'inner')
            ->join('tp_jenis_perizinan j', 'j.id = t.id_jenis', 'inner')
            ->where('t.id', (int) $id)
            ->where('t.is_deleted', 0)
            ->get()
            ->row();
    }

    public function createTracking(array $header, $userId)
    {
        $now = date('Y-m-d H:i:s');
        $instansi = $this->getInstansiById($header['id_instansi']);
        $kode = $this->generateKodeTracking($instansi ? $instansi->kode : 'IZN');

        $this->db->insert('tp_tracking', [
            'kode_tracking'  => $kode,
            'id_instansi'    => (int) $header['id_instansi'],
            'id_jenis'       => (int) $header['id_jenis'],
            'nama_produk'    => trim((string) $header['nama_produk']),
            'no_pengajuan'   => trim((string) ($header['no_pengajuan'] ?? '')) ?: null,
            'pic_regulatory' => trim((string) ($header['pic_regulatory'] ?? '')) ?: null,
            'status'         => 'proses',
            'catatan_umum'   => trim((string) ($header['catatan_umum'] ?? '')) ?: null,
            'created_by'     => (int) $userId,
            'updated_by'     => (int) $userId,
            'created_at'     => $now,
            'updated_at'     => $now,
            'is_deleted'     => 0,
        ]);
        $idTracking = (int) $this->db->insert_id();

        // Otomatis muat daftar dokumen standar dari master sesuai jenis perizinan
        $masterDocs = $this->getMasterDokumenByJenis((int) $header['id_jenis'], true);
        foreach ($masterDocs as $idx => $md) {
            $this->db->insert('tp_tracking_dokumen', [
                'id_tracking'       => $idTracking,
                'id_master_dokumen' => (int) $md->id,
                'kelompok_form'     => !empty($md->kelompok_form) ? $md->kelompok_form : null,
                'nama_dokumen'      => $md->nama_dokumen,
                'is_tambahan'       => 0,
                'catatan'           => $md->keterangan_default,
                'status_dokumen'    => 'belum',
                'verifikasi_status' => 'belum',
                'urutan'            => $idx + 1,
                'updated_by'        => (int) $userId,
                'updated_at'        => $now,
            ]);
        }

        return $idTracking;
    }

    public function updateTrackingHeader($id, array $data, $userId)
    {
        $allowedStatus = ['proses', 'revisi', 'selesai', 'batal'];
        $status = in_array($data['status'] ?? 'proses', $allowedStatus, true) ? $data['status'] : 'proses';

        return $this->db->where('id', (int) $id)->where('is_deleted', 0)->update('tp_tracking', [
            'nama_produk'    => trim((string) $data['nama_produk']),
            'no_pengajuan'   => trim((string) ($data['no_pengajuan'] ?? '')) ?: null,
            'pic_regulatory' => trim((string) ($data['pic_regulatory'] ?? '')) ?: null,
            'status'         => $status,
            'catatan_umum'   => trim((string) ($data['catatan_umum'] ?? '')) ?: null,
            'updated_by'     => (int) $userId,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    public function deleteTracking($id, $userId)
    {
        return $this->db->where('id', (int) $id)->update('tp_tracking', [
            'is_deleted' => 1,
            'updated_by' => (int) $userId,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function getTrackingDokumen($idTracking)
    {
        $rows = $this->db->select("d.*, COALESCE(NULLIF(TRIM(d.kelompok_form), ''), m.kelompok_form) AS kelompok_form, m.petunjuk AS master_petunjuk,
                (SELECT COUNT(*) FROM tp_permintaan_internal r WHERE r.id_tracking_dokumen = d.id AND r.is_deleted = 0) AS total_req_internal", false)
            ->from('tp_tracking_dokumen d')
            ->join('tp_master_dokumen m', 'm.id = d.id_master_dokumen', 'left')
            ->where('d.id_tracking', (int) $idTracking)
            ->order_by("CASE WHEN COALESCE(NULLIF(TRIM(d.kelompok_form), ''), m.kelompok_form) IS NULL OR TRIM(COALESCE(NULLIF(TRIM(d.kelompok_form), ''), m.kelompok_form)) = '' THEN 1 ELSE 0 END", 'ASC', false)
            ->order_by("COALESCE(NULLIF(TRIM(d.kelompok_form), ''), m.kelompok_form)", 'ASC', false)
            ->order_by('d.is_tambahan', 'ASC')
            ->order_by('d.urutan', 'ASC')
            ->order_by('d.id', 'ASC')
            ->get()
            ->result();

        if (!empty($rows)) {
            $petMap = $this->getPetunjukMapByNames();
            foreach ($rows as $row) {
                $pet = trim((string) ($row->master_petunjuk ?? ''));
                $petMasterId = (int) ($row->id_master_dokumen ?? 0);
                if ($pet === '') {
                    $key = strtolower(preg_replace('/\s+/', ' ', trim((string) $row->nama_dokumen)));
                    if (isset($petMap[$key])) {
                        $pet = $petMap[$key]['petunjuk'];
                        if ($petMasterId <= 0) {
                            $petMasterId = $petMap[$key]['id'];
                        }
                    }
                }
                $row->petunjuk = $pet !== '' ? $pet : null;
                $row->petunjuk_master_id = $petMasterId;
            }
        }

        return $rows;
    }

    public function updateTrackingDokumen($idDok, $idTracking, array $data, $userId)
    {
        $validStatus = ['belum', 'proses', 'lengkap', 'kendala'];
        $validVerif  = ['belum', 'proses', 'ok', 'revisi'];

        $tgl = trim((string) ($data['tgl_dokumen'] ?? ''));
        if ($tgl === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            $tgl = null;
        }

        return $this->db->where('id', (int) $idDok)
            ->where('id_tracking', (int) $idTracking)
            ->update('tp_tracking_dokumen', [
                'instansi_penerbit'     => trim((string) ($data['instansi_penerbit'] ?? '')) ?: null,
                'tgl_dokumen'           => $tgl,
                'link_dokumen'          => trim((string) ($data['link_dokumen'] ?? '')) ?: null,
                'status_dokumen'        => in_array($data['status_dokumen'] ?? 'belum', $validStatus, true) ? $data['status_dokumen'] : 'belum',
                'catatan'               => trim((string) ($data['catatan'] ?? '')) ?: null,
                'verifikasi_status'     => in_array($data['verifikasi_status'] ?? 'belum', $validVerif, true) ? $data['verifikasi_status'] : 'belum',
                'link_bukti_verifikasi' => trim((string) ($data['link_bukti_verifikasi'] ?? '')) ?: null,
                'updated_by'            => (int) $userId,
                'updated_at'            => date('Y-m-d H:i:s'),
            ]);
    }

    public function addTrackingDokumenTambahan($idTracking, array $data, $userId)
    {
        $maxU = (int) ($this->db->select_max('urutan')->where('id_tracking', (int) $idTracking)->get('tp_tracking_dokumen')->row()->urutan ?? 0);
        $tgl = trim((string) ($data['tgl_dokumen'] ?? ''));
        if ($tgl === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            $tgl = null;
        }

        $this->db->insert('tp_tracking_dokumen', [
            'id_tracking'           => (int) $idTracking,
            'id_master_dokumen'     => null,
            'kelompok_form'         => trim((string) ($data['kelompok_form'] ?? '')) ?: null,
            'nama_dokumen'          => trim((string) $data['nama_dokumen']),
            'is_tambahan'           => 1,
            'instansi_penerbit'     => trim((string) ($data['instansi_penerbit'] ?? '')) ?: null,
            'tgl_dokumen'           => $tgl,
            'link_dokumen'          => trim((string) ($data['link_dokumen'] ?? '')) ?: null,
            'status_dokumen'        => 'belum',
            'catatan'               => trim((string) ($data['catatan'] ?? '')) ?: null,
            'verifikasi_status'     => 'belum',
            'link_bukti_verifikasi' => null,
            'urutan'                => $maxU + 1,
            'updated_by'            => (int) $userId,
            'updated_at'            => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    public function deleteTrackingDokumen($idDok, $idTracking)
    {
        return $this->db->where('id', (int) $idDok)
            ->where('id_tracking', (int) $idTracking)
            ->delete('tp_tracking_dokumen');
    }

    // -------------------------------------------------------------------------
    // SURAT KONTROL KEMENKES
    // -------------------------------------------------------------------------

    public function getSuratKontrolByTracking($idTracking)
    {
        return $this->db->from('tp_surat_kontrol')
            ->where('id_tracking', (int) $idTracking)
            ->where('is_deleted', 0)
            ->order_by('tgl_kunjungan', 'DESC')
            ->order_by('id', 'DESC')
            ->get()
            ->result();
    }

    public function saveSuratKontrol($idTracking, array $data, $userId, $idKontrol = 0)
    {
        $validStatus = ['terjadwal', 'selesai', 'perlu_revisi', 'disetujui', 'lainnya'];
        $now = date('Y-m-d H:i:s');
        $statusVal = in_array($data['status_kontrol'] ?? 'selesai', $validStatus, true) ? $data['status_kontrol'] : 'selesai';
        $payload = [
            'no_surat_kontrol'   => trim((string) ($data['no_surat_kontrol'] ?? '')) ?: null,
            'judul_surat'        => trim((string) ($data['judul_surat'] ?? '')) ?: null,
            'subjudul_surat'     => trim((string) ($data['subjudul_surat'] ?? '')) ?: null,
            'revisi'             => trim((string) ($data['revisi'] ?? '')) ?: 'Rev. 00',
            'tgl_kunjungan'      => trim((string) $data['tgl_kunjungan']),
            'waktu_konsultasi'   => trim((string) ($data['waktu_konsultasi'] ?? '')) ?: null,
            'nama_produk'        => trim((string) ($data['nama_produk'] ?? '')) ?: null,
            'lokasi_tujuan'      => trim((string) ($data['lokasi_tujuan'] ?? '')) ?: null,
            'unit_konsultasi'    => trim((string) ($data['unit_konsultasi'] ?? '')) ?: null,
            'petugas_regulatory' => trim((string) ($data['petugas_regulatory'] ?? '')) ?: null,
            'pic_instansi'       => trim((string) ($data['pic_instansi'] ?? '')) ?: null,
            'detail_data'        => trim((string) ($data['detail_data'] ?? '')) ?: null,
            'daftar_dokumen'     => trim((string) ($data['daftar_dokumen'] ?? '')) ?: null,
            'hasil_kunjungan'    => trim((string) $data['hasil_kunjungan']),
            'tindak_lanjut'      => trim((string) ($data['tindak_lanjut'] ?? '')) ?: null,
            'status_kontrol'     => $statusVal,
            'status_lainnya'     => $statusVal === 'lainnya' ? (trim((string) ($data['status_lainnya'] ?? '')) ?: null) : null,
            'ttd_pengguna_id'    => !empty($data['ttd_pengguna_id']) ? (int) $data['ttd_pengguna_id'] : null,
            'link_dokumen'       => trim((string) ($data['link_dokumen'] ?? '')) ?: null,
            'updated_at'         => $now,
        ];

        if ($idKontrol > 0) {
            $this->db->where('id', (int) $idKontrol)
                ->where('id_tracking', (int) $idTracking)
                ->update('tp_surat_kontrol', $payload);
            return (int) $idKontrol;
        }

        $payload['id_tracking'] = (int) $idTracking;
        $payload['created_by']  = (int) $userId;
        $payload['created_at']  = $now;
        $payload['is_deleted']  = 0;
        $this->db->insert('tp_surat_kontrol', $payload);
        return (int) $this->db->insert_id();
    }

    public function getSuratKontrolById($idKontrol, $idTracking)
    {
        return $this->db->from('tp_surat_kontrol')
            ->where('id', (int) $idKontrol)
            ->where('id_tracking', (int) $idTracking)
            ->where('is_deleted', 0)
            ->get()
            ->row();
    }

    /**
     * Ambil Surat Kontrol terbaru (dari tracking yang sama, atau fallback dari jenis perizinan yang sama)
     * untuk dijadikan template otomatis saat membuat pengajuan Surat Kontrol baru.
     */
    public function getLatestSuratKontrolTemplate($idTracking, $idJenis = 0)
    {
        $row = $this->db->from('tp_surat_kontrol')
            ->where('id_tracking', (int) $idTracking)
            ->where('is_deleted', 0)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get()
            ->row();
        if ($row) {
            return $row;
        }

        if ((int) $idJenis > 0) {
            return $this->db->select('s.*')
                ->from('tp_surat_kontrol s')
                ->join('tp_tracking t', 't.id = s.id_tracking AND t.is_deleted = 0', 'inner')
                ->where('t.id_jenis', (int) $idJenis)
                ->where('s.is_deleted', 0)
                ->order_by('s.id', 'DESC')
                ->limit(1)
                ->get()
                ->row();
        }

        return null;
    }

    public function deleteSuratKontrol($idKontrol, $idTracking)
    {
        return $this->db->where('id', (int) $idKontrol)
            ->where('id_tracking', (int) $idTracking)
            ->update('tp_surat_kontrol', ['is_deleted' => 1, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * Resolve profil penandatangan (nama, jabatan, path TTD) dari tabel pengguna.
     */
    public function resolveSignerProfile($nameHint = '', $fallbackUserId = 0, $defaultJabatan = 'Regulatory')
    {
        $row = null;
        $nameHint = trim((string) $nameHint);
        if ($nameHint !== '') {
            $row = $this->db->select('pengguna_id, nama, jabatan')
                ->from('pengguna')
                ->where('LOWER(TRIM(nama))', strtolower($nameHint))
                ->order_by('status', 'DESC')
                ->limit(1)
                ->get()
                ->row();
            if (!$row) {
                $row = $this->db->select('pengguna_id, nama, jabatan')
                    ->from('pengguna')
                    ->like('nama', $nameHint)
                    ->order_by('status', 'DESC')
                    ->limit(1)
                    ->get()
                    ->row();
            }
        }
        if (!$row && (int) $fallbackUserId > 0) {
            $row = $this->db->select('pengguna_id, nama, jabatan')
                ->from('pengguna')
                ->where('pengguna_id', (int) $fallbackUserId)
                ->limit(1)
                ->get()
                ->row();
        }

        $pid = $row ? (int) $row->pengguna_id : 0;
        $ttdRel = $pid > 0 ? ('uploads/file_karyawan/ttd/ttd_' . $pid . '.png') : '';
        $hasTtd = ($ttdRel !== '' && defined('FCPATH') && file_exists(FCPATH . $ttdRel));

        return [
            'pengguna_id' => $pid,
            'nama'        => $row && !empty($row->nama) ? (string) $row->nama : ($nameHint !== '' ? $nameHint : '-'),
            'jabatan'     => $row && !empty($row->jabatan) ? (string) $row->jabatan : $defaultJabatan,
            'ttd_path'    => $hasTtd ? $ttdRel : '',
        ];
    }

    /**
     * Profil penandatangan Pak Afyl (Afylmardopila) untuk cetak Surat Kontrol.
     */
    public function getPakAfylSigner()
    {
        $row = $this->db->select('pengguna_id, nama, jabatan')
            ->from('pengguna')
            ->group_start()
                ->like('nama', 'Afyl')
                ->or_like('email', 'afyl')
            ->group_end()
            ->order_by('status', 'DESC')
            ->order_by('pengguna_id', 'ASC')
            ->limit(1)
            ->get()
            ->row();

        $pid = $row ? (int) $row->pengguna_id : 0;
        $ttdRel = $pid > 0 ? ('uploads/file_karyawan/ttd/ttd_' . $pid . '.png') : '';
        $hasTtd = ($ttdRel !== '' && defined('FCPATH') && file_exists(FCPATH . $ttdRel));

        return [
            'pengguna_id' => $pid,
            'nama'        => $row && !empty($row->nama) ? (string) $row->nama : 'Afylmardopila',
            'jabatan'     => $row && !empty($row->jabatan) ? (string) $row->jabatan : 'Regulatory Manager',
            'ttd_path'    => $hasTtd ? $ttdRel : '',
        ];
    }

    /**
     * Daftar opsi penandatangan Surat Kontrol (prioritaskan Pak Afyl & Bu Fitri di urutan atas).
     */
    public function getSuratKontrolSignerOptions()
    {
        $rows = $this->db->select('p.pengguna_id, p.nama, p.jabatan, d.nama AS nama_divisi')
            ->from('pengguna p')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('p.status', 1)
            ->order_by("CASE WHEN LOWER(p.nama) LIKE '%afyl%' THEN 0 WHEN LOWER(p.nama) LIKE '%fitri%' THEN 1 ELSE 2 END", 'ASC', false)
            ->order_by('p.nama', 'ASC')
            ->get()
            ->result();

        $out = [];
        foreach ($rows as $r) {
            $pid = (int) $r->pengguna_id;
            $ttdRel = $pid > 0 ? ('uploads/file_karyawan/ttd/ttd_' . $pid . '.png') : '';
            $hasTtd = ($ttdRel !== '' && defined('FCPATH') && file_exists(FCPATH . $ttdRel));
            $out[] = [
                'pengguna_id' => $pid,
                'nama'        => trim((string) $r->nama),
                'jabatan'     => trim((string) ($r->jabatan ?: $r->nama_divisi ?: 'Regulatory')),
                'ttd_path'    => $hasTtd ? $ttdRel : '',
            ];
        }
        return $out;
    }

    // -------------------------------------------------------------------------
    // HISTORI PROSES PERIZINAN (TIMELINE SUBMIT, EVALUASI, REVISI, TERBIT, DLL)
    // -------------------------------------------------------------------------

    public function getHistoriByTracking($idTracking)
    {
        return $this->db->from('tp_tracking_histori')
            ->where('id_tracking', (int) $idTracking)
            ->where('is_deleted', 0)
            ->order_by('tgl_proses', 'DESC')
            ->order_by('id', 'DESC')
            ->get()
            ->result();
    }

    public function getHistoriById($idHistori, $idTracking = 0)
    {
        $this->db->from('tp_tracking_histori')
            ->where('id', (int) $idHistori)
            ->where('is_deleted', 0);
        if ((int) $idTracking > 0) {
            $this->db->where('id_tracking', (int) $idTracking);
        }
        return $this->db->get()->row();
    }

    public function saveHistori($idTracking, array $data, $userId, $idHistori = 0)
    {
        $now = date('Y-m-d H:i:s');
        $payload = [
            'tgl_proses' => trim((string) $data['tgl_proses']),
            'tahap'      => trim((string) $data['tahap']),
            'keterangan' => trim((string) $data['keterangan']),
            'link_bukti' => trim((string) ($data['link_bukti'] ?? '')) ?: null,
            'oleh_nama'  => trim((string) ($data['oleh_nama'] ?? '')) ?: null,
            'updated_at' => $now,
        ];

        if ($idHistori > 0) {
            $this->db->where('id', (int) $idHistori)
                ->where('id_tracking', (int) $idTracking)
                ->update('tp_tracking_histori', $payload);
            return (int) $idHistori;
        }

        $payload['id_tracking'] = (int) $idTracking;
        $payload['created_by']  = (int) $userId;
        $payload['created_at']  = $now;
        $payload['is_deleted']  = 0;
        $this->db->insert('tp_tracking_histori', $payload);
        return (int) $this->db->insert_id();
    }

    public function deleteHistori($idHistori, $idTracking)
    {
        return $this->db->where('id', (int) $idHistori)
            ->where('id_tracking', (int) $idTracking)
            ->update('tp_tracking_histori', ['is_deleted' => 1, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    // -------------------------------------------------------------------------
    // PERMINTAAN DOKUMEN KE PIHAK INTERNAL PERUSAHAAN
    // -------------------------------------------------------------------------

    public function getActiveInternalUsers()
    {
        return $this->db->select('p.pengguna_id, p.nama, p.jabatan, p.no_hp, d.nama AS nama_divisi')
            ->from('pengguna p')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('p.status', 1)
            ->order_by('p.nama', 'ASC')
            ->get()
            ->result();
    }

    public function getUserByIdWithDivisi($penggunaId)
    {
        if ((int) $penggunaId <= 0) {
            return null;
        }
        return $this->db->select('p.pengguna_id, p.nama, p.jabatan, p.no_hp, d.nama AS nama_divisi')
            ->from('pengguna p')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('p.pengguna_id', (int) $penggunaId)
            ->get()
            ->row();
    }

    private function _enrichRequestsWithPetunjuk(array $rows)
    {
        if (empty($rows)) {
            return $rows;
        }
        $petMap = $this->getPetunjukMapByNames();
        foreach ($rows as $row) {
            $pet = trim((string) ($row->master_petunjuk ?? ''));
            if ($pet === '') {
                $key = strtolower(preg_replace('/\s+/', ' ', trim((string) ($row->nama_dokumen ?? ''))));
                if (isset($petMap[$key])) {
                    $pet = $petMap[$key]['petunjuk'];
                }
            }
            $row->petunjuk = $pet !== '' ? $pet : null;
        }
        return $rows;
    }

    public function getPermintaanInternalByTracking($idTracking)
    {
        $rows = $this->db->select('r.*, m.petunjuk AS master_petunjuk')
            ->from('tp_permintaan_internal r')
            ->join('tp_master_dokumen m', 'm.id = r.id_master_dokumen', 'left')
            ->where('r.id_tracking', (int) $idTracking)
            ->where('r.is_deleted', 0)
            ->order_by('r.id', 'DESC')
            ->get()
            ->result();

        return $this->_enrichRequestsWithPetunjuk($rows);
    }

    public function getPermintaanInternalList(array $filters = [])
    {
        $this->db->select('r.*, t.kode_tracking, t.nama_produk, t.id_instansi, i.nama AS nama_instansi, i.kode AS kode_instansi, j.nama AS nama_jenis, m.petunjuk AS master_petunjuk')
            ->from('tp_permintaan_internal r')
            ->join('tp_tracking t', 't.id = r.id_tracking AND t.is_deleted = 0', 'left')
            ->join('tp_instansi i', 'i.id = t.id_instansi', 'left')
            ->join('tp_jenis_perizinan j', 'j.id = t.id_jenis', 'left')
            ->join('tp_master_dokumen m', 'm.id = r.id_master_dokumen', 'left')
            ->where('r.is_deleted', 0)
            ->where('(r.id_tracking IS NULL OR r.id_tracking = 0 OR t.id IS NOT NULL)', null, false);

        if (!empty($filters['my_user_id'])) {
            $uid = (int) $filters['my_user_id'];
            $this->db->where('(r.target_pengguna_id = ' . $uid . ' OR r.checker_pengguna_id = ' . $uid . ')', null, false);
        } elseif (!empty($filters['target_pengguna_id'])) {
            $this->db->where('r.target_pengguna_id', (int) $filters['target_pengguna_id']);
        }
        if (!empty($filters['id_tracking'])) {
            $this->db->where('r.id_tracking', (int) $filters['id_tracking']);
        }
        if (!empty($filters['tim_tujuan']) && in_array($filters['tim_tujuan'], ['teknisi', 'visilab', 'lainnya'], true)) {
            $this->db->where('r.tim_tujuan', $filters['tim_tujuan']);
        }
        $allValidStatuses = ['diminta', 'proses', 'menunggu_checker', 'revisi_checker', 'menunggu_regulatory', 'diserahkan', 'revisi', 'diterima'];
        if (!empty($filters['status']) && in_array($filters['status'], $allValidStatuses, true)) {
            if ($filters['status'] === 'menunggu_regulatory') {
                $this->db->where_in('r.status_permintaan', ['menunggu_regulatory', 'diserahkan']);
            } else {
                $this->db->where('r.status_permintaan', $filters['status']);
            }
        }

        $rows = $this->db->order_by('r.id', 'DESC')->get()->result();
        return $this->_enrichRequestsWithPetunjuk($rows);
    }

    public function getPermintaanInternalById($idReq)
    {
        $row = $this->db->select('r.*, t.kode_tracking, t.nama_produk, i.nama AS nama_instansi, i.kode AS kode_instansi, j.nama AS nama_jenis, m.petunjuk AS master_petunjuk')
            ->from('tp_permintaan_internal r')
            ->join('tp_tracking t', 't.id = r.id_tracking AND t.is_deleted = 0', 'left')
            ->join('tp_instansi i', 'i.id = t.id_instansi', 'left')
            ->join('tp_jenis_perizinan j', 'j.id = t.id_jenis', 'left')
            ->join('tp_master_dokumen m', 'm.id = r.id_master_dokumen', 'left')
            ->where('r.id', (int) $idReq)
            ->where('r.is_deleted', 0)
            ->get()
            ->row();

        if ($row) {
            $arr = $this->_enrichRequestsWithPetunjuk([$row]);
            return $arr[0];
        }
        return null;
    }

    public function countOpenPermintaanForUser($penggunaId)
    {
        $uid = (int) $penggunaId;
        if ($uid <= 0) {
            return 0;
        }
        return (int) $this->db->from('tp_permintaan_internal r')
            ->join('tp_tracking t', 't.id = r.id_tracking AND t.is_deleted = 0', 'left')
            ->where('r.is_deleted', 0)
            ->where('(r.id_tracking IS NULL OR r.id_tracking = 0 OR t.id IS NOT NULL)', null, false)
            ->where("((r.target_pengguna_id = {$uid} AND r.status_permintaan IN ('diminta','proses','revisi','revisi_checker')) OR (r.checker_pengguna_id = {$uid} AND r.status_permintaan = 'menunggu_checker'))", null, false)
            ->count_all_results();
    }

    public function generateKodeTiketPermintaan()
    {
        $prefix = 'REQ-DOK-' . date('Ym') . '-';
        $row = $this->db->select('kode_tiket')
            ->from('tp_permintaan_internal')
            ->like('kode_tiket', $prefix, 'after')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get()
            ->row();
        $seq = 1;
        if ($row && preg_match('/(\d+)$/', (string) $row->kode_tiket, $m)) {
            $seq = ((int) $m[1]) + 1;
        }
        return $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }

    public function logPermintaanHistori($idPermintaan, $tahap, $statusSesudah, $catatan, $linkDokumen, $actorId, $actorNama)
    {
        if ((int) $idPermintaan <= 0) {
            return false;
        }
        return $this->db->insert('tp_permintaan_histori', [
            'id_permintaan'  => (int) $idPermintaan,
            'tahap'          => (string) $tahap,
            'status_sesudah' => $statusSesudah ? (string) $statusSesudah : null,
            'link_dokumen'   => trim((string) $linkDokumen) ?: null,
            'catatan'        => trim((string) $catatan) ?: null,
            'actor_id'       => (int) $actorId ?: null,
            'actor_nama'     => trim((string) $actorNama) ?: null,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    public function getPermintaanHistori($idPermintaan)
    {
        return $this->db->from('tp_permintaan_histori')
            ->where('id_permintaan', (int) $idPermintaan)
            ->order_by('id', 'DESC')
            ->get()
            ->result();
    }

    public function savePermintaanInternal($idTracking, array $data, $userId, $idReq = 0)
    {
        $now = date('Y-m-d H:i:s');
        $idTrackingInt = (int) $idTracking;
        $tglTarget = trim((string) ($data['tgl_target'] ?? ''));
        if ($tglTarget === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglTarget)) {
            $tglTarget = null;
        }

        $idTrackingDok = !empty($data['id_tracking_dokumen']) ? (int) $data['id_tracking_dokumen'] : null;
        $idMasterDok   = !empty($data['id_master_dokumen']) ? (int) $data['id_master_dokumen'] : null;
        $kategoriDok   = trim((string) ($data['kategori_dokumen'] ?? ''));
        $subJenisDok   = trim((string) ($data['sub_jenis_dokumen'] ?? ''));
        $namaDokumen   = trim((string) ($data['nama_dokumen'] ?? ''));

        // Jika terkait dokumen checklist, ambil nama & id_master_dokumen otomatis
        if ($idTrackingInt > 0 && $idTrackingDok > 0) {
            $td = $this->db->get_where('tp_tracking_dokumen', [
                'id'          => $idTrackingDok,
                'id_tracking' => $idTrackingInt,
            ])->row();
            if ($td) {
                if ($namaDokumen === '') {
                    $namaDokumen = (string) $td->nama_dokumen;
                }
                if (!$idMasterDok && !empty($td->id_master_dokumen)) {
                    $idMasterDok = (int) $td->id_master_dokumen;
                }
            }
        }

        if ($namaDokumen === '') {
            if ($subJenisDok !== '') {
                $namaDokumen = ($kategoriDok !== '' ? ($kategoriDok . ' — ') : '') . $subJenisDok;
            } elseif ($kategoriDok !== '') {
                $namaDokumen = $kategoriDok;
            }
        }

        $timTujuan = strtolower(trim((string) ($data['tim_tujuan'] ?? 'teknisi')));
        if (!in_array($timTujuan, ['teknisi', 'visilab', 'lainnya'], true)) {
            $timTujuan = 'teknisi';
        }

        $targetUserId  = (int) ($data['target_pengguna_id'] ?? 0);
        $targetUser    = $this->getUserByIdWithDivisi($targetUserId);
        $targetNama    = $targetUser ? trim((string) $targetUser->nama) : trim((string) ($data['target_nama'] ?? ''));
        $targetJabatan = $targetUser
            ? trim((string) ($targetUser->jabatan ?: $targetUser->nama_divisi ?: ''))
            : trim((string) ($data['target_jabatan'] ?? ''));

        $checkerUserId  = !empty($data['checker_pengguna_id']) ? (int) $data['checker_pengguna_id'] : null;
        $checkerUser    = $checkerUserId ? $this->getUserByIdWithDivisi($checkerUserId) : null;
        $checkerNama    = $checkerUser ? trim((string) $checkerUser->nama) : (trim((string) ($data['checker_nama'] ?? '')) ?: null);
        $checkerJabatan = $checkerUser
            ? (trim((string) ($checkerUser->jabatan ?: $checkerUser->nama_divisi ?: '')) ?: null)
            : (trim((string) ($data['checker_jabatan'] ?? '')) ?: null);

        $validStatus = ['diminta', 'proses', 'menunggu_checker', 'revisi_checker', 'menunggu_regulatory', 'diserahkan', 'revisi', 'diterima'];
        $statusReq   = in_array($data['status_permintaan'] ?? '', $validStatus, true)
            ? $data['status_permintaan']
            : 'diminta';

        $payload = [
            'id_tracking'         => $idTrackingInt > 0 ? $idTrackingInt : null,
            'id_tracking_dokumen' => $idTrackingDok ?: null,
            'id_master_dokumen'   => $idMasterDok ?: null,
            'tim_tujuan'          => $timTujuan,
            'kategori_dokumen'    => $kategoriDok !== '' ? $kategoriDok : null,
            'sub_jenis_dokumen'   => $subJenisDok !== '' ? $subJenisDok : null,
            'nama_dokumen'        => $namaDokumen,
            'target_pengguna_id'  => $targetUserId,
            'target_nama'         => $targetNama ?: null,
            'target_jabatan'      => $targetJabatan ?: null,
            'checker_pengguna_id' => $checkerUserId,
            'checker_nama'        => $checkerNama,
            'checker_jabatan'     => $checkerJabatan,
            'tgl_target'          => $tglTarget,
            'catatan_regulatory'  => trim((string) ($data['catatan_regulatory'] ?? '')) ?: null,
            'catatan_diskusi'     => trim((string) ($data['catatan_diskusi'] ?? '')) ?: null,
            'updated_at'          => $now,
        ];

        if ($idReq > 0) {
            if (!empty($data['status_permintaan']) && in_array($data['status_permintaan'], $validStatus, true)) {
                $payload['status_permintaan'] = $data['status_permintaan'];
            }
            if (array_key_exists('link_dokumen', $data)) {
                $payload['link_dokumen'] = trim((string) $data['link_dokumen']) ?: null;
            }
            if (array_key_exists('catatan_internal', $data)) {
                $payload['catatan_internal'] = trim((string) $data['catatan_internal']) ?: null;
            }
            $this->db->where('id', (int) $idReq);
            if ($idTrackingInt > 0) {
                $this->db->where('id_tracking', $idTrackingInt);
            }
            $this->db->update('tp_permintaan_internal', $payload);
            return (int) $idReq;
        }

        $payload['kode_tiket']        = $this->generateKodeTiketPermintaan();
        $payload['requested_by']      = (int) $userId;
        $payload['requested_by_nama'] = trim((string) ($data['requested_by_nama'] ?? '')) ?: null;
        $payload['checker_status']    = 'belum';
        $payload['status_permintaan'] = $statusReq;
        $payload['created_at']        = $now;
        $payload['is_deleted']        = 0;

        $this->db->insert('tp_permintaan_internal', $payload);
        $newId = (int) $this->db->insert_id();

        $this->logPermintaanHistori(
            $newId,
            'buat_tiket',
            $statusReq,
            trim((string) ($data['catatan_regulatory'] ?? '')) ?: 'Tiket permintaan dokumen dibuat untuk ' . ($targetNama ?: 'PIC'),
            '',
            $userId,
            $payload['requested_by_nama'] ?: 'Regulatory'
        );

        return $newId;
    }

    public function submitResponInternal($idReq, array $data, $userId, $actorNama = '')
    {
        $req = $this->getPermintaanInternalById($idReq);
        if (!$req) {
            return false;
        }
        $now  = date('Y-m-d H:i:s');
        $link = trim((string) ($data['link_dokumen'] ?? ''));

        $payload = [
            'link_dokumen'     => $link !== '' ? $link : null,
            'catatan_internal' => trim((string) ($data['catatan_internal'] ?? '')) ?: null,
            'catatan_diskusi'  => trim((string) ($data['catatan_diskusi'] ?? '')) ?: null,
            'responded_by'     => (int) $userId,
            'responded_at'     => $now,
            'updated_at'       => $now,
        ];

        $reqStatus = trim((string) ($data['status_permintaan'] ?? ''));
        $hasChecker = !empty($req->checker_pengguna_id);

        if ($reqStatus === 'proses') {
            $payload['status_permintaan'] = 'proses';
        } elseif ($link !== '') {
            if ($hasChecker) {
                $payload['status_permintaan'] = 'menunggu_checker';
                $payload['checker_status']    = 'belum';
            } else {
                $payload['status_permintaan'] = 'menunggu_regulatory';
            }
        } else {
            $payload['status_permintaan'] = 'proses';
        }

        $ok = $this->db->where('id', (int) $idReq)
            ->where('is_deleted', 0)
            ->update('tp_permintaan_internal', $payload);

        $this->logPermintaanHistori(
            $idReq,
            'upload_pic',
            $payload['status_permintaan'],
            trim((string) ($data['catatan_internal'] ?? '')) ?: 'PIC menyerahkan link dokumen',
            $link,
            $userId,
            $actorNama ?: ($req->target_nama ?: 'PIC')
        );

        return $ok;
    }

    /**
     * Pengecekan Tahap 1 oleh Checker Tim Terkait (Head of Technician / Tim Visilab / Checker Ahli).
     */
    public function checkerReviewPermintaanInternal($idReq, $keputusan, $catatanChecker, $userId, $actorNama = '')
    {
        if (!in_array($keputusan, ['approved', 'revisi'], true)) {
            return false;
        }
        $req = $this->getPermintaanInternalById($idReq);
        if (!$req) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        $nextStatus = ($keputusan === 'approved') ? 'menunggu_regulatory' : 'revisi_checker';

        $this->db->where('id', (int) $idReq)->update('tp_permintaan_internal', [
            'checker_status'    => $keputusan,
            'checker_catatan'   => trim((string) $catatanChecker) ?: null,
            'checker_at'        => $now,
            'status_permintaan' => $nextStatus,
            'updated_at'        => $now,
        ]);

        $this->logPermintaanHistori(
            $idReq,
            $keputusan === 'approved' ? 'cek_tim_approved' : 'cek_tim_revisi',
            $nextStatus,
            trim((string) $catatanChecker) ?: ($keputusan === 'approved' ? 'Approved Tahap 1, diteruskan ke Regulatory' : 'Dikembalikan ke PIC untuk revisi'),
            (string) ($req->link_dokumen ?? ''),
            $userId,
            $actorNama ?: ($req->checker_nama ?: 'Checker Tim')
        );

        return true;
    }

    public function reviewPermintaanInternal($idReq, $status, $catatanRegulatory, $catatanDiskusi, $syncToChecklist, $userId, $actorNama = '')
    {
        $valid = ['diminta', 'proses', 'menunggu_checker', 'revisi_checker', 'menunggu_regulatory', 'diserahkan', 'revisi', 'diterima'];
        if (!in_array($status, $valid, true)) {
            return false;
        }
        $req = $this->getPermintaanInternalById($idReq);
        if (!$req) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        $upd = [
            'status_permintaan'  => $status,
            'catatan_regulatory' => trim((string) $catatanRegulatory) ?: null,
            'catatan_diskusi'    => trim((string) $catatanDiskusi) ?: null,
            'reviewed_by'        => (int) $userId,
            'reviewed_at'        => $now,
            'updated_at'         => $now,
        ];
        if ($status === 'diterima') {
            $upd['diterima_by'] = (int) $userId;
            $upd['diterima_at'] = $now;
        } elseif ($status === 'revisi') {
            $upd['checker_status'] = 'belum';
        }

        $this->db->where('id', (int) $idReq)->update('tp_permintaan_internal', $upd);

        $tahap = $status === 'diterima' ? 'cek_reg_diterima' : ($status === 'revisi' ? 'cek_reg_revisi' : 'review_reg');
        $this->logPermintaanHistori(
            $idReq,
            $tahap,
            $status,
            trim((string) $catatanRegulatory) ?: ($status === 'diterima' ? 'Disetujui & dikonfirmasi diterima oleh Regulatory' : 'Status diubah menjadi ' . $status),
            (string) ($req->link_dokumen ?? ''),
            $userId,
            $actorNama ?: 'Regulatory'
        );

        // Jika diterima & opsi sinkronkan ke checklist aktif & punya link_dokumen + id_tracking_dokumen
        if ($status === 'diterima' && $syncToChecklist && !empty($req->id_tracking) && !empty($req->id_tracking_dokumen) && !empty($req->link_dokumen)) {
            $this->db->where('id', (int) $req->id_tracking_dokumen)
                ->where('id_tracking', (int) $req->id_tracking)
                ->update('tp_tracking_dokumen', [
                    'link_dokumen'   => $req->link_dokumen,
                    'status_dokumen' => 'lengkap',
                    'updated_by'     => (int) $userId,
                    'updated_at'     => $now,
                ]);
        }

        return true;
    }

    public function deletePermintaanInternal($idReq, $idTracking = 0)
    {
        $this->db->where('id', (int) $idReq);
        if ((int) $idTracking > 0) {
            $this->db->where('id_tracking', (int) $idTracking);
        }
        return $this->db->update('tp_permintaan_internal', [
            'is_deleted' => 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    // -------------------------------------------------------------------------
    // MONITORING & PENGINGAT MASA BERLAKU AKL & AKD (1 TAHUN, 6 BULAN, 3 BULAN)
    // -------------------------------------------------------------------------

    public function getAklDocumentsWithStatus($today = null)
    {
        $rows = $this->db->select('du.id, du.nama_dokumen, du.tgl_mulai, du.tgl_akhir, du.file, du.id_kategori, kt.keterangan AS kategori')
            ->from('dokumen_product du')
            ->join('masterdokumenproduct kt', 'kt.id = du.id_kategori', 'inner')
            ->where('du.status', 1)
            ->where("UPPER(TRIM(kt.keterangan)) IN ('AKL', 'AKD')", null, false)
            ->order_by('du.tgl_akhir', 'ASC')
            ->get()
            ->result();

        $todayStr = $today ?: date('Y-m-d');
        $out = [];
        foreach ($rows as $r) {
            $milestone = self::evaluateAklReminderMilestone($r->tgl_akhir, $todayStr);
            $sentLogs = $this->getAklSentMilestones((int) $r->id);
            $out[] = [
                'id'              => (int) $r->id,
                'id_kategori'     => (int) $r->id_kategori,
                'kategori'        => strtoupper(trim((string) $r->kategori)),
                'nama_dokumen'    => $r->nama_dokumen,
                'tgl_mulai'       => $r->tgl_mulai,
                'tgl_akhir'       => $r->tgl_akhir,
                'file'            => $r->file,
                'milestone'       => $milestone,
                'sent_milestones' => $sentLogs,
            ];
        }
        return $out;
    }

    public function getAklSentMilestones($idDokumen)
    {
        $rows = $this->db->select('DISTINCT(milestone) AS milestone', false)
            ->from('tp_notif_log')
            ->where('tipe', 'AKL_REMINDER')
            ->where('ref_id', (int) $idDokumen)
            ->get()
            ->result();

        $res = [];
        foreach ($rows as $r) {
            if (!empty($r->milestone)) {
                $res[] = $r->milestone;
            }
        }
        return $res;
    }

    public function wasAklNotified($idDokumen, $dedupKey, $target)
    {
        return $this->db->where([
            'tipe'      => 'AKL_REMINDER',
            'ref_id'    => (int) $idDokumen,
            'milestone' => (string) $dedupKey,
            'target'    => (string) $target,
        ])->count_all_results('tp_notif_log') > 0;
    }

    public function logNotif(array $row)
    {
        $row['created_at'] = $row['created_at'] ?? date('Y-m-d H:i:s');
        return $this->db->insert('tp_notif_log', $row);
    }

    public function getRecentNotifLogs($tipe = '', $refId = 0, $limit = 30)
    {
        $this->db->from('tp_notif_log');
        if ($tipe !== '') {
            $this->db->where('tipe', $tipe);
        }
        if ($refId > 0) {
            $this->db->where('ref_id', (int) $refId);
        }
        return $this->db->order_by('id', 'DESC')->limit((int) $limit)->get()->result();
    }

    /**
     * Ambil penerima WA pribadi tim Regulatory (dari tabel pengguna + divisi).
     * Ditambah nomor ekstra manual dari tp_config ('akl_extra_wa_numbers') jika diisi.
     */
    public function getRegulatoryWaRecipients()
    {
        $rows = $this->db->select('p.pengguna_id, p.nama, p.jabatan, p.no_hp, d.nama AS nama_divisi')
            ->from('pengguna p')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('p.status', 1)
            ->get()
            ->result();

        $recipients = [];
        $seenPhones = [];

        foreach ($rows as $u) {
            $combined = trim((string) ($u->jabatan ?? '') . ' ' . (string) ($u->nama_divisi ?? ''));
            if (!preg_match('/\b(regulatory|regulasi|perizinan)\b/i', $combined)) {
                continue;
            }
            $phone = preg_replace('/[^0-9]/', '', (string) ($u->no_hp ?? ''));
            if ($phone === '' || isset($seenPhones[$phone])) {
                continue;
            }
            $seenPhones[$phone] = true;
            $recipients[] = [
                'pengguna_id' => (int) $u->pengguna_id,
                'nama'        => $u->nama,
                'jabatan'     => $u->jabatan ?: $u->nama_divisi,
                'phone'       => $phone,
                'source'      => 'db_pengguna',
            ];
        }

        // Nomor WA tambahan (jika diisi di menu Pengaturan Monitoring AKL)
        $extraRaw = $this->getConfig('akl_extra_wa_numbers', '');
        if ($extraRaw !== '') {
            $parts = preg_split('/[\r\n,;]+/', $extraRaw);
            foreach ($parts as $p) {
                $phone = preg_replace('/[^0-9]/', '', trim($p));
                if ($phone !== '' && !isset($seenPhones[$phone])) {
                    $seenPhones[$phone] = true;
                    $recipients[] = [
                        'pengguna_id' => 0,
                        'nama'        => 'Regulatory (Tambahan)',
                        'jabatan'     => 'Konfigurasi Manual',
                        'phone'       => $phone,
                        'source'      => 'config',
                    ];
                }
            }
        }

        return $recipients;
    }

    public function getConfig($key, $default = '')
    {
        $row = $this->db->get_where('tp_config', ['config_key' => $key])->row();
        return $row ? (string) $row->config_value : (string) $default;
    }

    public function setConfig($key, $value, $userId = 0)
    {
        $now = date('Y-m-d H:i:s');
        $exists = $this->db->where('config_key', $key)->count_all_results('tp_config') > 0;
        if ($exists) {
            return $this->db->where('config_key', $key)->update('tp_config', [
                'config_value' => (string) $value,
                'updated_by'   => (int) $userId,
                'updated_at'   => $now,
            ]);
        }
        return $this->db->insert('tp_config', [
            'config_key'   => $key,
            'config_value' => (string) $value,
            'updated_by'   => (int) $userId,
            'updated_at'   => $now,
        ]);
    }
}
