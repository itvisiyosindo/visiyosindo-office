<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_core
 * Core schema auto-migration, seeder, and data access for:
 * - acc_pengaturan (preferensi perusahaan, HPP FIFO/Average, Coretax, default COA)
 * - acc_coa (Chart of Accounts hierarkis + import Accurate)
 * - acc_mata_uang & acc_kurs (multi-currency)
 * - acc_periode (periode akuntansi bulanan OPEN/CLOSED/LOCKED)
 * - acc_jurnal_header & acc_jurnal_detail (ledger double-entry)
 * - acc_nomor_urut (penomoran dokumen atomik)
 */
class Md_acc_core extends CI_Model
{
    protected static $tablesChecked = false;
    public $lastSchemaError = '';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->ensureTables();
    }

    /**
     * Parse Indonesian/English formatted money strings (e.g. '15.500.000', 'Rp 240.000.000',
     * '15.500.000,50', '15,500,000.50', '500.000', '1500.50') safely into float.
     */
    public static function parseMoney($raw)
    {
        if ($raw === null || $raw === '') {
            return 0.0;
        }
        if (is_int($raw) || is_float($raw)) {
            return round((float) $raw, 2);
        }
        $s = preg_replace('/[^\d.,\-]/', '', trim((string) $raw));
        if ($s === '' || $s === '-' || $s === '.' || $s === ',') {
            return 0.0;
        }
        $isNeg = (strpos($s, '-') === 0);
        $s = str_replace('-', '', $s);
        if ($s === '') {
            return 0.0;
        }

        $hasDot = (strpos($s, '.') !== false);
        $hasComma = (strpos($s, ',') !== false);

        if ($hasDot && $hasComma) {
            if (strrpos($s, ',') > strrpos($s, '.')) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } else {
                $s = str_replace(',', '', $s);
            }
        } elseif ($hasDot) {
            if (substr_count($s, '.') > 1 || preg_match('/^\d{1,3}\.\d{3}$/', $s)) {
                $s = str_replace('.', '', $s);
            }
        } elseif ($hasComma) {
            if (substr_count($s, ',') > 1 || preg_match('/^\d{1,3},\d{3}$/', $s)) {
                $s = str_replace(',', '', $s);
            } else {
                $s = str_replace(',', '.', $s);
            }
        }

        $val = round((float) $s, 2);
        return $isNeg ? -$val : $val;
    }

    private function _tableExistsDirect($tableName)
    {
        $q = @$this->db->query("SHOW TABLES LIKE " . $this->db->escape($tableName));
        return ($q && $q->num_rows() > 0);
    }

    private function _colExistsDirect($tableName, $colName)
    {
        $q = @$this->db->query("SHOW COLUMNS FROM `{$tableName}` LIKE " . $this->db->escape($colName));
        return ($q && $q->num_rows() > 0);
    }

    private function _addColumnsIfMissing($tableName, array $columnsDef)
    {
        if (!$this->_tableExistsDirect($tableName)) {
            return;
        }
        foreach ($columnsDef as $col => $def) {
            if (!$this->_colExistsDirect($tableName, $col)) {
                @$this->db->query("ALTER TABLE `{$tableName}` ADD COLUMN `{$col}` {$def}");
            }
        }
    }

    private function _runDdl($sqlUtf8mb4)
    {
        $ok = @$this->db->query($sqlUtf8mb4);
        if ($ok) {
            return true;
        }
        $sqlUtf8 = str_replace(
            ['DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci', 'DEFAULT CHARSET=utf8mb4'],
            'DEFAULT CHARSET=utf8',
            $sqlUtf8mb4
        );
        $ok2 = @$this->db->query($sqlUtf8);
        if ($ok2) {
            return true;
        }
        $err = $this->db->error();
        $this->lastSchemaError = isset($err['message']) ? ($err['code'] . ': ' . $err['message']) : 'Unknown DDL error';
        log_message('error', 'Md_acc_core DDL failed: ' . $this->lastSchemaError);
        return false;
    }

    /**
     * Auto-create core accounting tables (non-destructive) & seed initial defaults.
     */
    public function ensureTables()
    {
        if (self::$tablesChecked) {
            return true;
        }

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

        // 1. acc_coa
        if (!$this->_tableExistsDirect('acc_coa')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_coa` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode_akun` VARCHAR(30) NOT NULL,
                `nama_akun` VARCHAR(180) NOT NULL,
                `tipe_akun` VARCHAR(35) NOT NULL,
                `kategori_laporan` ENUM('NERACA','LABA_RUGI') NOT NULL DEFAULT 'NERACA',
                `saldo_normal` ENUM('D','K') NOT NULL DEFAULT 'D',
                `parent_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                `level_akun` TINYINT(2) NOT NULL DEFAULT 1,
                `is_header` TINYINT(1) NOT NULL DEFAULT 0,
                `is_system` TINYINT(1) NOT NULL DEFAULT 0,
                `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
                `klasifikasi_pajak` ENUM('DIAKUI_PPN','DIAKUI_PAJAK','TIDAK_DIAKUI_PAJAK') NOT NULL DEFAULT 'DIAKUI_PAJAK',
                `kode_accurate` VARCHAR(50) NULL DEFAULT NULL,
                `catatan` TEXT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_coa_kode` (`kode_akun`),
                KEY `idx_acc_coa_tipe` (`tipe_akun`),
                KEY `idx_acc_coa_parent` (`parent_id`),
                KEY `idx_acc_coa_active` (`is_active`),
                KEY `idx_acc_coa_accurate` (`kode_accurate`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        } else {
            $colKlas = @$db->query("SHOW COLUMNS FROM `acc_coa` LIKE 'klasifikasi_pajak'");
            if ($colKlas && $colKlas->num_rows() === 0) {
                $this->_runDdl("ALTER TABLE `acc_coa` ADD COLUMN `klasifikasi_pajak` ENUM('DIAKUI_PPN','DIAKUI_PAJAK','TIDAK_DIAKUI_PAJAK') NOT NULL DEFAULT 'DIAKUI_PAJAK' AFTER `currency_code`");
                // Sensible initial classification for existing COA accounts
                @$db->query("UPDATE `acc_coa` SET `klasifikasi_pajak` = 'DIAKUI_PPN' WHERE `tipe_akun` = 'HPP'");
                @$db->query("UPDATE `acc_coa` SET `klasifikasi_pajak` = 'TIDAK_DIAKUI_PAJAK' WHERE `tipe_akun` IN ('BEBAN','BEBAN_LAIN') AND (LOWER(`nama_akun`) LIKE '%denda%' OR LOWER(`nama_akun`) LIKE '%sanksi%' OR LOWER(`nama_akun`) LIKE '%sumbangan%' OR LOWER(`nama_akun`) LIKE '%entertain%' OR LOWER(`nama_akun`) LIKE '%natura%' OR LOWER(`nama_akun`) LIKE '%pribadi%')");
            }
        }

        // 2. acc_mata_uang
        if (!$this->_tableExistsDirect('acc_mata_uang')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_mata_uang` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode` VARCHAR(10) NOT NULL,
                `nama` VARCHAR(80) NOT NULL,
                `simbol` VARCHAR(15) NOT NULL DEFAULT 'Rp',
                `is_base` TINYINT(1) NOT NULL DEFAULT 0,
                `kurs_terakhir` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `tgl_kurs_terakhir` DATE NULL DEFAULT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_currency_kode` (`kode`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 3. acc_kurs
        if (!$this->_tableExistsDirect('acc_kurs')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_kurs` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `currency_code` VARCHAR(10) NOT NULL,
                `tgl_berlaku` DATE NOT NULL,
                `jenis_kurs` ENUM('TRANSAKSI','PAJAK_KMK','TUTUP_BUKU') NOT NULL DEFAULT 'TRANSAKSI',
                `nilai_kurs` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `sumber` VARCHAR(100) NULL DEFAULT NULL,
                `catatan` VARCHAR(255) NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_acc_kurs_lookup` (`currency_code`, `jenis_kurs`, `tgl_berlaku`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 4. acc_periode
        if (!$this->_tableExistsDirect('acc_periode')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_periode` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `tahun` SMALLINT(4) NOT NULL,
                `bulan` TINYINT(2) NOT NULL,
                `nama_periode` VARCHAR(50) NOT NULL,
                `tgl_mulai` DATE NOT NULL,
                `tgl_selesai` DATE NOT NULL,
                `status` ENUM('OPEN','CLOSED','LOCKED') NOT NULL DEFAULT 'OPEN',
                `closed_by` INT(11) NULL DEFAULT NULL,
                `closed_at` DATETIME NULL DEFAULT NULL,
                `catatan` VARCHAR(255) NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_periode_tb` (`tahun`, `bulan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 5. acc_pengaturan
        if (!$this->_tableExistsDirect('acc_pengaturan')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pengaturan` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `nama_perusahaan` VARCHAR(150) NOT NULL DEFAULT 'PT. Visi Yosindo Medika',
                `npwp_16` VARCHAR(30) NULL DEFAULT NULL,
                `nitku_22` VARCHAR(35) NULL DEFAULT NULL,
                `alamat_pajak` TEXT NULL,
                `email_pajak` VARCHAR(120) NULL DEFAULT NULL,
                `tarif_ppn` DECIMAL(5,2) NOT NULL DEFAULT 12.00,
                `gunakan_dpp_nilai_lain` TINYINT(1) NOT NULL DEFAULT 1,
                `pembilang_dpp_nilai_lain` INT(11) NOT NULL DEFAULT 11,
                `penyebut_dpp_nilai_lain` INT(11) NOT NULL DEFAULT 12,
                `metode_hpp` ENUM('AVERAGE','FIFO') NOT NULL DEFAULT 'AVERAGE',
                `base_currency` VARCHAR(10) NOT NULL DEFAULT 'IDR',
                `tgl_mulai_cut_off` DATE NOT NULL DEFAULT '2027-01-01',
                `prefix_jurnal` VARCHAR(30) NOT NULL DEFAULT 'JV',
                `prefix_invoice` VARCHAR(30) NOT NULL DEFAULT 'INV/VYM',
                `prefix_pembelian` VARCHAR(30) NOT NULL DEFAULT 'PB/VYM',
                `prefix_kas_masuk` VARCHAR(30) NOT NULL DEFAULT 'KM',
                `prefix_kas_keluar` VARCHAR(30) NOT NULL DEFAULT 'KK',
                `prefix_transfer` VARCHAR(30) NOT NULL DEFAULT 'TB',
                `prefix_retur_jual` VARCHAR(30) NOT NULL DEFAULT 'RJ',
                `prefix_retur_beli` VARCHAR(30) NOT NULL DEFAULT 'RB',
                `prefix_penyesuaian_stok` VARCHAR(30) NOT NULL DEFAULT 'ADJ',
                `coa_piutang_usaha` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_hutang_usaha` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_persediaan` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_barang_terkirim` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_hutang_belum_ditagih` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_hpp` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_penjualan` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_penjualan_non_ppn` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_pendapatan_ongkir` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_diskon_penjualan` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_retur_penjualan` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_ppn_keluaran` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_ppn_dipungut_pemungut` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_ppn_masukan` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_ppn_masukan_impor` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_um_pph22` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_um_pph23` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_hutang_pph21` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_hutang_pph23` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_hutang_pph42` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_laba_kurs_real` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_rugi_kurs_real` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_laba_kurs_unreal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_rugi_kurs_unreal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_selisih_stok` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_biaya_bank` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_laba_ditahan` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_ikhtisar_lr` INT(11) UNSIGNED NULL DEFAULT NULL,
                `coa_saldo_awal_ekuitas` INT(11) UNSIGNED NULL DEFAULT NULL,
                `updated_by` INT(11) NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 6. acc_jurnal_header
        if (!$this->_tableExistsDirect('acc_jurnal_header')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_jurnal_header` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_jurnal` VARCHAR(60) NOT NULL,
                `tgl_jurnal` DATE NOT NULL,
                `tahun` SMALLINT(4) NOT NULL,
                `bulan` TINYINT(2) NOT NULL,
                `sumber_modul` VARCHAR(40) NOT NULL DEFAULT 'MANUAL',
                `sumber_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                `sumber_no` VARCHAR(100) NULL DEFAULT NULL,
                `deskripsi` TEXT NULL,
                `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
                `kurs` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `total_debit_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_kredit_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `status` ENUM('DRAFT','POSTED','VOID') NOT NULL DEFAULT 'POSTED',
                `is_auto` TINYINT(1) NOT NULL DEFAULT 0,
                `reversal_of_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                `reversed_by_id` INT(11) UNSIGNED NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `posted_by` INT(11) NULL DEFAULT NULL,
                `posted_at` DATETIME NULL DEFAULT NULL,
                `void_by` INT(11) NULL DEFAULT NULL,
                `void_at` DATETIME NULL DEFAULT NULL,
                `void_reason` VARCHAR(255) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_jurnal_no` (`no_jurnal`),
                KEY `idx_acc_jh_periode` (`tahun`, `bulan`, `status`),
                KEY `idx_acc_jh_sumber` (`sumber_modul`, `sumber_id`),
                KEY `idx_acc_jh_tgl` (`tgl_jurnal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 7. acc_jurnal_detail
        if (!$this->_tableExistsDirect('acc_jurnal_detail')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_jurnal_detail` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_jurnal` INT(11) UNSIGNED NOT NULL,
                `line_no` SMALLINT(4) NOT NULL DEFAULT 1,
                `id_coa` INT(11) UNSIGNED NOT NULL,
                `keterangan` VARCHAR(255) NULL DEFAULT NULL,
                `debit_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `kredit_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
                `kurs` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `debit_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `kredit_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `tipe_kontak` VARCHAR(20) NULL DEFAULT NULL,
                `id_kontak` INT(11) NULL DEFAULT NULL,
                `id_gudang` INT(11) NULL DEFAULT NULL,
                `id_divisi` INT(11) NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_acc_jd_jurnal` (`id_jurnal`),
                KEY `idx_acc_jd_coa` (`id_coa`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 8. acc_nomor_urut
        if (!$this->_tableExistsDirect('acc_nomor_urut')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_nomor_urut` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode_dokumen` VARCHAR(40) NOT NULL,
                `tahun` SMALLINT(4) NOT NULL,
                `bulan` TINYINT(2) NOT NULL DEFAULT 0,
                `last_number` INT(11) UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_doc_seq` (`kode_dokumen`, `tahun`, `bulan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // Non-destructive upgrades on acc_pengaturan for print assets, Non-PPN/Proforma prefixes & Advance COAs
        $this->_addColumnsIfMissing('acc_pengaturan', [
            'prefix_invoice_non_ppn'   => "VARCHAR(30) NOT NULL DEFAULT 'INV-NP/VYM'",
            'prefix_proforma'          => "VARCHAR(30) NOT NULL DEFAULT 'PI/VYM'",
            'coa_penjualan_non_ppn'    => "INT(11) UNSIGNED NULL DEFAULT NULL",
            'coa_uang_muka_penjualan'  => "INT(11) UNSIGNED NULL DEFAULT NULL",
            'coa_uang_muka_pembelian'  => "INT(11) UNSIGNED NULL DEFAULT NULL",
            'nama_penandatangan'       => "VARCHAR(120) NULL DEFAULT 'Dirangga Madali'",
            'nama_penandatangan_non_ppn' => "VARCHAR(120) NULL DEFAULT NULL",
            'nama_penandatangan_en'    => "VARCHAR(120) NULL DEFAULT 'Yolanda Pratiwi'",
            'jabatan_penandatangan'    => "VARCHAR(120) NULL DEFAULT 'Finance & Accounting'",
            'ttd_image_path'           => "VARCHAR(255) NULL DEFAULT NULL",
            'cap_image_path'           => "VARCHAR(255) NULL DEFAULT NULL",
            'bank_info_idr'            => "TEXT NULL",
            'bank_info_non_ppn'        => "TEXT NULL",
            'bank_info_en'             => "TEXT NULL",
            'catatan_faktur_ppn'       => "TEXT NULL",
            'catatan_faktur_non_ppn'   => "TEXT NULL",
            'catatan_faktur_en'        => "TEXT NULL",
        ]);

        // Non-destructive Cabang/Divisi column upgrades across core transaction tables
        $this->_addColumnsIfMissing('acc_jurnal_header', ['id_divisi' => "INT(11) UNSIGNED NULL DEFAULT NULL"]);
        $this->_addColumnsIfMissing('invoice', ['id_divisi' => "INT(11) UNSIGNED NULL DEFAULT NULL"]);
        $this->_addColumnsIfMissing('acc_pembelian', ['id_divisi' => "INT(11) UNSIGNED NULL DEFAULT NULL"]);
        $this->_addColumnsIfMissing('acc_kas_bank_transaksi', ['id_divisi' => "INT(11) UNSIGNED NULL DEFAULT NULL"]);

        // Seed initial data if empty
        $this->_seedMataUang();
        $this->_seedCoa();
        $this->_seedPengaturan();
        $this->_seedPeriode();

        // Migrate legacy default signer 'Meilina Safitri' -> 'Dirangga Madali' once
        if ($this->_tableExistsDirect('acc_pengaturan') && $this->_colExistsDirect('acc_pengaturan', 'nama_penandatangan')) {
            @$db->query("UPDATE `acc_pengaturan` SET `nama_penandatangan` = 'Dirangga Madali' WHERE LOWER(TRIM(COALESCE(`nama_penandatangan`, ''))) IN ('', 'meilina safitri')");
        }

        $db->db_debug        = $origDebug;
        self::$tablesChecked = true;
        return true;
    }

    /**
     * Catalog of all 17 Accurate-compatible account types.
     */
    public function getCoaTypesCatalog()
    {
        return [
            'KAS_BANK' => [
                'kode' => 'KAS_BANK',
                'label' => 'Kas & Bank',
                'accurate_aliases' => ['kas & bank', 'kas/bank', 'cash & bank', 'cash/bank', 'kas', 'bank'],
                'kategori_laporan' => 'NERACA',
                'saldo_normal' => 'D',
                'hint_prefix' => '1-11',
            ],
            'PIUTANG_USAHA' => [
                'kode' => 'PIUTANG_USAHA',
                'label' => 'Piutang Usaha',
                'accurate_aliases' => ['piutang usaha', 'accounts receivable', 'piutang'],
                'kategori_laporan' => 'NERACA',
                'saldo_normal' => 'D',
                'hint_prefix' => '1-12',
            ],
            'PIUTANG_LAIN' => [
                'kode' => 'PIUTANG_LAIN',
                'label' => 'Piutang Lain-lain',
                'accurate_aliases' => ['piutang lain-lain', 'piutang lain', 'other receivable'],
                'kategori_laporan' => 'NERACA',
                'saldo_normal' => 'D',
                'hint_prefix' => '1-13',
            ],
            'PERSEDIAAN' => [
                'kode' => 'PERSEDIAAN',
                'label' => 'Persediaan',
                'accurate_aliases' => ['persediaan', 'inventory', 'stok'],
                'kategori_laporan' => 'NERACA',
                'saldo_normal' => 'D',
                'hint_prefix' => '1-14',
            ],
            'ASET_LANCAR_LAIN' => [
                'kode' => 'ASET_LANCAR_LAIN',
                'label' => 'Aset Lancar Lainnya',
                'accurate_aliases' => ['aset lancar lainnya', 'aktiva lancar lainnya', 'other current asset', 'uang muka', 'pajak dibayar dimuka'],
                'kategori_laporan' => 'NERACA',
                'saldo_normal' => 'D',
                'hint_prefix' => '1-15',
            ],
            'ASET_TETAP' => [
                'kode' => 'ASET_TETAP',
                'label' => 'Aset Tetap',
                'accurate_aliases' => ['aset tetap', 'aktiva tetap', 'fixed asset'],
                'kategori_laporan' => 'NERACA',
                'saldo_normal' => 'D',
                'hint_prefix' => '1-21',
            ],
            'AKUM_PENYUSUTAN' => [
                'kode' => 'AKUM_PENYUSUTAN',
                'label' => 'Akumulasi Penyusutan',
                'accurate_aliases' => ['akumulasi penyusutan', 'accumulated depreciation'],
                'kategori_laporan' => 'NERACA',
                'saldo_normal' => 'K',
                'hint_prefix' => '1-22',
            ],
            'ASET_LAIN' => [
                'kode' => 'ASET_LAIN',
                'label' => 'Aset Lainnya',
                'accurate_aliases' => ['aset lainnya', 'aktiva lainnya', 'other asset'],
                'kategori_laporan' => 'NERACA',
                'saldo_normal' => 'D',
                'hint_prefix' => '1-29',
            ],
            'HUTANG_USAHA' => [
                'kode' => 'HUTANG_USAHA',
                'label' => 'Hutang Usaha',
                'accurate_aliases' => ['hutang usaha', 'utang usaha', 'accounts payable'],
                'kategori_laporan' => 'NERACA',
                'saldo_normal' => 'K',
                'hint_prefix' => '2-11',
            ],
            'LIABILITAS_LANCAR_LAIN' => [
                'kode' => 'LIABILITAS_LANCAR_LAIN',
                'label' => 'Kewajiban Lancar Lainnya',
                'accurate_aliases' => ['kewajiban lancar lainnya', 'hutang lancar lainnya', 'utang lancar lainnya', 'other current liability', 'hutang pajak'],
                'kategori_laporan' => 'NERACA',
                'saldo_normal' => 'K',
                'hint_prefix' => '2-12',
            ],
            'LIABILITAS_JANGKA_PANJANG' => [
                'kode' => 'LIABILITAS_JANGKA_PANJANG',
                'label' => 'Kewajiban Jangka Panjang',
                'accurate_aliases' => ['kewajiban jangka panjang', 'hutang jangka panjang', 'utang jangka panjang', 'long term liability'],
                'kategori_laporan' => 'NERACA',
                'saldo_normal' => 'K',
                'hint_prefix' => '2-21',
            ],
            'EKUITAS' => [
                'kode' => 'EKUITAS',
                'label' => 'Ekuitas / Modal',
                'accurate_aliases' => ['ekuitas', 'modal', 'equity', 'capital'],
                'kategori_laporan' => 'NERACA',
                'saldo_normal' => 'K',
                'hint_prefix' => '3-10',
            ],
            'PENDAPATAN' => [
                'kode' => 'PENDAPATAN',
                'label' => 'Pendapatan',
                'accurate_aliases' => ['pendapatan', 'penjualan', 'revenue', 'income'],
                'kategori_laporan' => 'LABA_RUGI',
                'saldo_normal' => 'K',
                'hint_prefix' => '4-10',
            ],
            'HPP' => [
                'kode' => 'HPP',
                'label' => 'Harga Pokok Penjualan',
                'accurate_aliases' => ['harga pokok penjualan', 'hpp', 'beban pokok penjualan', 'cost of goods sold', 'cogs'],
                'kategori_laporan' => 'LABA_RUGI',
                'saldo_normal' => 'D',
                'hint_prefix' => '5-10',
            ],
            'BEBAN' => [
                'kode' => 'BEBAN',
                'label' => 'Beban Operasional',
                'accurate_aliases' => ['beban', 'beban operasional', 'biaya', 'expense'],
                'kategori_laporan' => 'LABA_RUGI',
                'saldo_normal' => 'D',
                'hint_prefix' => '6-10',
            ],
            'PENDAPATAN_LAIN' => [
                'kode' => 'PENDAPATAN_LAIN',
                'label' => 'Pendapatan Lainnya',
                'accurate_aliases' => ['pendapatan lainnya', 'pendapatan lain-lain', 'other income'],
                'kategori_laporan' => 'LABA_RUGI',
                'saldo_normal' => 'K',
                'hint_prefix' => '7-10',
            ],
            'BEBAN_LAIN' => [
                'kode' => 'BEBAN_LAIN',
                'label' => 'Beban Lainnya',
                'accurate_aliases' => ['beban lainnya', 'beban lain-lain', 'other expense'],
                'kategori_laporan' => 'LABA_RUGI',
                'saldo_normal' => 'D',
                'hint_prefix' => '8-10',
            ],
        ];
    }

    public function resolveCoaType($input)
    {
        $catalog = $this->getCoaTypesCatalog();
        $norm    = strtolower(trim((string) $input));
        $upper   = strtoupper(trim((string) $input));
        if (isset($catalog[$upper])) {
            return $catalog[$upper];
        }
        foreach ($catalog as $meta) {
            if (strtolower($meta['label']) === $norm) {
                return $meta;
            }
            foreach ($meta['accurate_aliases'] as $alias) {
                if ($norm === $alias || strpos($norm, $alias) !== false) {
                    return $meta;
                }
            }
        }
        return null;
    }

    private function _seedMataUang()
    {
        if ($this->db->count_all_results('acc_mata_uang') > 0) {
            return;
        }
        $now   = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $rows  = [
            ['kode' => 'IDR', 'nama' => 'Indonesian Rupiah', 'simbol' => 'Rp', 'is_base' => 1, 'kurs_terakhir' => 1.000000, 'tgl_kurs_terakhir' => $today, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['kode' => 'USD', 'nama' => 'US Dollar', 'simbol' => '$', 'is_base' => 0, 'kurs_terakhir' => 16000.000000, 'tgl_kurs_terakhir' => $today, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['kode' => 'EUR', 'nama' => 'Euro', 'simbol' => '€', 'is_base' => 0, 'kurs_terakhir' => 17200.000000, 'tgl_kurs_terakhir' => $today, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['kode' => 'CNY', 'nama' => 'Chinese Yuan', 'simbol' => '¥', 'is_base' => 0, 'kurs_terakhir' => 2200.000000, 'tgl_kurs_terakhir' => $today, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['kode' => 'SGD', 'nama' => 'Singapore Dollar', 'simbol' => 'S$', 'is_base' => 0, 'kurs_terakhir' => 11900.000000, 'tgl_kurs_terakhir' => $today, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['kode' => 'JPY', 'nama' => 'Japanese Yen', 'simbol' => '¥', 'is_base' => 0, 'kurs_terakhir' => 105.000000, 'tgl_kurs_terakhir' => $today, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
        ];
        $this->db->insert_batch('acc_mata_uang', $rows);

        $kursRows = [];
        foreach ($rows as $r) {
            if ((int) $r['is_base'] === 1) {
                continue;
            }
            $kursRows[] = [
                'currency_code' => $r['kode'],
                'tgl_berlaku'   => $today,
                'jenis_kurs'    => 'TRANSAKSI',
                'nilai_kurs'    => $r['kurs_terakhir'],
                'sumber'        => 'Kurs Awal Sistem',
                'catatan'       => 'Seed awal sistem',
                'created_at'    => $now,
            ];
        }
        if (!empty($kursRows)) {
            $this->db->insert_batch('acc_kurs', $kursRows);
        }
    }

    private function _seedCoa()
    {
        if ($this->db->count_all_results('acc_coa') > 0) {
            return;
        }
        $now     = date('Y-m-d H:i:s');
        $catalog = $this->getCoaTypesCatalog();

        // Format: [kode_akun, nama_akun, tipe_akun, parent_kode, is_header, is_system, currency_code]
        $tree = [
            // 1. ASET
            ['1-0000', 'ASET', 'ASET_LANCAR_LAIN', null, 1, 1, 'IDR'],
            ['1-1000', 'ASET LANCAR', 'ASET_LANCAR_LAIN', '1-0000', 1, 1, 'IDR'],
            ['1-1100', 'Kas & Bank', 'KAS_BANK', '1-1000', 1, 1, 'IDR'],
            ['1-1101', 'Kas Besar Kantor Pusat', 'KAS_BANK', '1-1100', 0, 1, 'IDR'],
            ['1-1102', 'Kas Kecil (Petty Cash)', 'KAS_BANK', '1-1100', 0, 0, 'IDR'],
            ['1-1103', 'Bank Mandiri Operasional (IDR)', 'KAS_BANK', '1-1100', 0, 0, 'IDR'],
            ['1-1104', 'Bank BCA Operasional (IDR)', 'KAS_BANK', '1-1100', 0, 0, 'IDR'],
            ['1-1105', 'Bank Valas USD', 'KAS_BANK', '1-1100', 0, 0, 'USD'],
            ['1-1200', 'Piutang Usaha', 'PIUTANG_USAHA', '1-1000', 1, 1, 'IDR'],
            ['1-1201', 'Piutang Usaha (IDR)', 'PIUTANG_USAHA', '1-1200', 0, 1, 'IDR'],
            ['1-1202', 'Piutang Usaha Valas (USD)', 'PIUTANG_USAHA', '1-1200', 0, 0, 'USD'],
            ['1-1301', 'Piutang Karyawan & Lainnya', 'PIUTANG_LAIN', '1-1000', 0, 0, 'IDR'],
            ['1-1400', 'Persediaan Barang', 'PERSEDIAAN', '1-1000', 1, 1, 'IDR'],
            ['1-1401', 'Persediaan Barang Dagang (Alkes)', 'PERSEDIAAN', '1-1400', 0, 1, 'IDR'],
            ['1-1402', 'Persediaan Sparepart & Consumable', 'PERSEDIAAN', '1-1400', 0, 0, 'IDR'],
            ['1-1409', 'Barang Terkirim Belum Ditagih', 'PERSEDIAAN', '1-1400', 0, 1, 'IDR'],
            ['1-1500', 'Pajak & Uang Muka Dibayar Dimuka', 'ASET_LANCAR_LAIN', '1-1000', 1, 1, 'IDR'],
            ['1-1501', 'PPN Masukan Lokal', 'ASET_LANCAR_LAIN', '1-1500', 0, 1, 'IDR'],
            ['1-1502', 'PPN Masukan Impor (PIB)', 'ASET_LANCAR_LAIN', '1-1500', 0, 1, 'IDR'],
            ['1-1503', 'Uang Muka PPh Pasal 22', 'ASET_LANCAR_LAIN', '1-1500', 0, 1, 'IDR'],
            ['1-1504', 'Uang Muka PPh Pasal 23', 'ASET_LANCAR_LAIN', '1-1500', 0, 1, 'IDR'],
            ['1-1505', 'Uang Muka Pembelian ke Supplier', 'ASET_LANCAR_LAIN', '1-1500', 0, 0, 'IDR'],

            ['1-2000', 'ASET TIDAK LANCAR', 'ASET_TETAP', '1-0000', 1, 1, 'IDR'],
            ['1-2100', 'Aset Tetap', 'ASET_TETAP', '1-2000', 1, 1, 'IDR'],
            ['1-2101', 'Tanah & Bangunan', 'ASET_TETAP', '1-2100', 0, 0, 'IDR'],
            ['1-2102', 'Kendaraan Operasional', 'ASET_TETAP', '1-2100', 0, 0, 'IDR'],
            ['1-2103', 'Peralatan Kantor & IT', 'ASET_TETAP', '1-2100', 0, 0, 'IDR'],
            ['1-2104', 'Alat Demo & Kalibrasi Visilab', 'ASET_TETAP', '1-2100', 0, 0, 'IDR'],
            ['1-2200', 'Akumulasi Penyusutan Aset Tetap', 'AKUM_PENYUSUTAN', '1-2000', 1, 1, 'IDR'],
            ['1-2201', 'Akum. Penyusutan Bangunan', 'AKUM_PENYUSUTAN', '1-2200', 0, 0, 'IDR'],
            ['1-2202', 'Akum. Penyusutan Kendaraan', 'AKUM_PENYUSUTAN', '1-2200', 0, 0, 'IDR'],
            ['1-2203', 'Akum. Penyusutan Peralatan & IT', 'AKUM_PENYUSUTAN', '1-2200', 0, 0, 'IDR'],
            ['1-2204', 'Akum. Penyusutan Alat Demo & Visilab', 'AKUM_PENYUSUTAN', '1-2200', 0, 0, 'IDR'],

            // 2. LIABILITAS
            ['2-0000', 'LIABILITAS / KEWAJIBAN', 'HUTANG_USAHA', null, 1, 1, 'IDR'],
            ['2-1000', 'LIABILITAS JANGKA PENDEK', 'HUTANG_USAHA', '2-0000', 1, 1, 'IDR'],
            ['2-1100', 'Hutang Usaha & Pembelian', 'HUTANG_USAHA', '2-1000', 1, 1, 'IDR'],
            ['2-1101', 'Hutang Usaha Lokal (IDR)', 'HUTANG_USAHA', '2-1100', 0, 1, 'IDR'],
            ['2-1102', 'Hutang Usaha Impor / Manufacture (Valas)', 'HUTANG_USAHA', '2-1100', 0, 0, 'USD'],
            ['2-1103', 'Hutang Forwarder & Ekspedisi', 'HUTANG_USAHA', '2-1100', 0, 0, 'IDR'],
            ['2-1109', 'Hutang Barang Belum Ditagih (GRN Accrual)', 'LIABILITAS_LANCAR_LAIN', '2-1100', 0, 1, 'IDR'],
            ['2-1200', 'Hutang Operasional & Gaji', 'LIABILITAS_LANCAR_LAIN', '2-1000', 1, 1, 'IDR'],
            ['2-1201', 'Hutang Gaji & Tunjangan Karyawan', 'LIABILITAS_LANCAR_LAIN', '2-1200', 0, 1, 'IDR'],
            ['2-1202', 'Hutang BPJS Kesehatan & Ketenagakerjaan', 'LIABILITAS_LANCAR_LAIN', '2-1200', 0, 0, 'IDR'],
            ['2-1203', 'Uang Muka Penjualan Customer', 'LIABILITAS_LANCAR_LAIN', '2-1200', 0, 0, 'IDR'],
            ['2-1300', 'Hutang Pajak', 'LIABILITAS_LANCAR_LAIN', '2-1000', 1, 1, 'IDR'],
            ['2-1301', 'PPN Keluaran', 'LIABILITAS_LANCAR_LAIN', '2-1300', 0, 1, 'IDR'],
            ['2-1302', 'PPN Keluaran Dipungut Pemungut (02/03)', 'LIABILITAS_LANCAR_LAIN', '2-1300', 0, 1, 'IDR'],
            ['2-1303', 'Hutang PPh Pasal 21', 'LIABILITAS_LANCAR_LAIN', '2-1300', 0, 1, 'IDR'],
            ['2-1304', 'Hutang PPh Pasal 23', 'LIABILITAS_LANCAR_LAIN', '2-1300', 0, 1, 'IDR'],
            ['2-1305', 'Hutang PPh Pasal 4(2) Final', 'LIABILITAS_LANCAR_LAIN', '2-1300', 0, 1, 'IDR'],
            ['2-1306', 'Hutang PPh Badan (Pasal 25/29)', 'LIABILITAS_LANCAR_LAIN', '2-1300', 0, 0, 'IDR'],
            ['2-2101', 'Hutang Bank / Leasing Jangka Panjang', 'LIABILITAS_JANGKA_PANJANG', '2-0000', 0, 0, 'IDR'],

            // 3. EKUITAS
            ['3-0000', 'EKUITAS / MODAL', 'EKUITAS', null, 1, 1, 'IDR'],
            ['3-1001', 'Modal Disetor Pemegang Saham', 'EKUITAS', '3-0000', 0, 1, 'IDR'],
            ['3-1002', 'Saldo Awal Ekuitas (Opening Balance Offset)', 'EKUITAS', '3-0000', 0, 1, 'IDR'],
            ['3-2001', 'Laba Ditahan (Retained Earnings)', 'EKUITAS', '3-0000', 0, 1, 'IDR'],
            ['3-2002', 'Ikhtisar Laba Rugi (Year-End Closing)', 'EKUITAS', '3-0000', 0, 1, 'IDR'],

            // 4. PENDAPATAN
            ['4-0000', 'PENDAPATAN USAHA', 'PENDAPATAN', null, 1, 1, 'IDR'],
            ['4-1001', 'Pendapatan Penjualan Alat Kesehatan', 'PENDAPATAN', '4-0000', 0, 1, 'IDR'],
            ['4-1002', 'Pendapatan Jasa Pengujian / Kalibrasi Visilab', 'PENDAPATAN', '4-0000', 0, 0, 'IDR'],
            ['4-1003', 'Pendapatan Ongkos Kirim Penjualan', 'PENDAPATAN', '4-0000', 0, 1, 'IDR'],
            ['4-1004', 'Potongan / Diskon Penjualan', 'PENDAPATAN', '4-0000', 0, 1, 'IDR'],
            ['4-1005', 'Retur Penjualan', 'PENDAPATAN', '4-0000', 0, 1, 'IDR'],

            // 5. HPP
            ['5-0000', 'HARGA POKOK PENJUALAN', 'HPP', null, 1, 1, 'IDR'],
            ['5-1001', 'Harga Pokok Penjualan (HPP) Alkes', 'HPP', '5-0000', 0, 1, 'IDR'],
            ['5-1002', 'Beban Pembelian / Selisih Pembulatan', 'HPP', '5-0000', 0, 0, 'IDR'],
            ['5-1003', 'Selisih Penyesuaian Persediaan / Opname', 'HPP', '5-0000', 0, 1, 'IDR'],

            // 6. BEBAN OPERASIONAL
            ['6-0000', 'BEBAN OPERASIONAL', 'BEBAN', null, 1, 1, 'IDR'],
            ['6-1001', 'Beban Gaji, Tunjangan & Bonus', 'BEBAN', '6-0000', 0, 1, 'IDR'],
            ['6-1002', 'Beban BPJS Perusahaan', 'BEBAN', '6-0000', 0, 0, 'IDR'],
            ['6-1003', 'Beban Pengiriman & Ekspedisi', 'BEBAN', '6-0000', 0, 0, 'IDR'],
            ['6-1004', 'Beban Marketing, Demo & Perjalanan Dinas', 'BEBAN', '6-0000', 0, 0, 'IDR'],
            ['6-1005', 'Beban Sewa, Listrik, Air & Internet', 'BEBAN', '6-0000', 0, 0, 'IDR'],
            ['6-1006', 'Beban Administrasi Bank', 'BEBAN', '6-0000', 0, 1, 'IDR'],
            ['6-1007', 'Beban Perizinan, Legal & Regulatory', 'BEBAN', '6-0000', 0, 0, 'IDR'],
            ['6-2001', 'Beban Penyusutan Aset Tetap', 'BEBAN', '6-0000', 0, 1, 'IDR'],

            // 7. PENDAPATAN LAIN
            ['7-0000', 'PENDAPATAN LAIN-LAIN', 'PENDAPATAN_LAIN', null, 1, 1, 'IDR'],
            ['7-1001', 'Pendapatan Jasa Giro & Bunga Bank', 'PENDAPATAN_LAIN', '7-0000', 0, 0, 'IDR'],
            ['7-1002', 'Laba Selisih Kurs Terealisasi', 'PENDAPATAN_LAIN', '7-0000', 0, 1, 'IDR'],
            ['7-1003', 'Laba Selisih Kurs Belum Terealisasi', 'PENDAPATAN_LAIN', '7-0000', 0, 1, 'IDR'],
            ['7-1004', 'Laba Pelepasan Aset Tetap', 'PENDAPATAN_LAIN', '7-0000', 0, 1, 'IDR'],

            // 8. BEBAN LAIN
            ['8-0000', 'BEBAN LAIN-LAIN & PAJAK', 'BEBAN_LAIN', null, 1, 1, 'IDR'],
            ['8-1001', 'Beban Pajak Jasa Giro & Bunga Pinjaman', 'BEBAN_LAIN', '8-0000', 0, 0, 'IDR'],
            ['8-1002', 'Rugi Selisih Kurs Terealisasi', 'BEBAN_LAIN', '8-0000', 0, 1, 'IDR'],
            ['8-1003', 'Rugi Selisih Kurs Belum Terealisasi', 'BEBAN_LAIN', '8-0000', 0, 1, 'IDR'],
            ['8-1004', 'Rugi Pelepasan Aset Tetap', 'BEBAN_LAIN', '8-0000', 0, 1, 'IDR'],
        ];

        $kodeToId = [];
        foreach ($tree as $item) {
            list($kode, $nama, $tipe, $parentKode, $isHeader, $isSystem, $curr) = $item;
            $meta     = $catalog[$tipe];
            $parentId = ($parentKode && isset($kodeToId[$parentKode])) ? $kodeToId[$parentKode] : null;
            $level    = 1;
            if ($parentId) {
                $parentRow = $this->db->select('level_akun')->where('id', $parentId)->get('acc_coa')->row();
                $level     = $parentRow ? ((int) $parentRow->level_akun + 1) : 2;
            }
            $this->db->insert('acc_coa', [
                'kode_akun'        => $kode,
                'nama_akun'        => $nama,
                'tipe_akun'        => $tipe,
                'kategori_laporan' => $meta['kategori_laporan'],
                'saldo_normal'     => $meta['saldo_normal'],
                'parent_id'        => $parentId,
                'level_akun'       => $level,
                'is_header'        => $isHeader,
                'is_system'        => $isSystem,
                'currency_code'    => $curr,
                'kode_accurate'    => $kode,
                'is_active'        => 1,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
            $kodeToId[$kode] = (int) $this->db->insert_id();
        }
    }

    private function _seedPengaturan()
    {
        if ($this->db->count_all_results('acc_pengaturan') > 0) {
            return;
        }
        $rows     = $this->db->select('id, kode_akun')->get('acc_coa')->result();
        $byKode   = [];
        foreach ($rows as $r) {
            $byKode[$r->kode_akun] = (int) $r->id;
        }
        $pick = function ($k) use ($byKode) {
            return isset($byKode[$k]) ? $byKode[$k] : null;
        };

        $this->db->insert('acc_pengaturan', [
            'nama_perusahaan'           => 'PT. Visi Yosindo Medika',
            'tarif_ppn'                 => 12.00,
            'gunakan_dpp_nilai_lain'    => 1,
            'pembilang_dpp_nilai_lain'  => 11,
            'penyebut_dpp_nilai_lain'   => 12,
            'metode_hpp'                => 'AVERAGE',
            'base_currency'             => 'IDR',
            'tgl_mulai_cut_off'         => '2027-01-01',
            'coa_piutang_usaha'         => $pick('1-1201'),
            'coa_hutang_usaha'          => $pick('2-1101'),
            'coa_uang_muka_penjualan'   => $pick('2-1203'),
            'coa_uang_muka_pembelian'   => $pick('1-1505'),
            'coa_persediaan'            => $pick('1-1401'),
            'coa_barang_terkirim'       => $pick('1-1409'),
            'coa_hutang_belum_ditagih'  => $pick('2-1109'),
            'coa_hpp'                   => $pick('5-1001'),
            'coa_penjualan'             => $pick('4-1001'),
            'coa_pendapatan_ongkir'     => $pick('4-1003'),
            'coa_diskon_penjualan'      => $pick('4-1004'),
            'coa_retur_penjualan'       => $pick('4-1005'),
            'coa_ppn_keluaran'          => $pick('2-1301'),
            'coa_ppn_dipungut_pemungut' => $pick('2-1302'),
            'coa_ppn_masukan'           => $pick('1-1501'),
            'coa_ppn_masukan_impor'     => $pick('1-1502'),
            'coa_um_pph22'              => $pick('1-1503'),
            'coa_um_pph23'              => $pick('1-1504'),
            'coa_hutang_pph21'          => $pick('2-1303'),
            'coa_hutang_pph23'          => $pick('2-1304'),
            'coa_hutang_pph42'          => $pick('2-1305'),
            'coa_laba_kurs_real'        => $pick('7-1002'),
            'coa_rugi_kurs_real'        => $pick('8-1002'),
            'coa_laba_kurs_unreal'      => $pick('7-1003'),
            'coa_rugi_kurs_unreal'      => $pick('8-1003'),
            'coa_selisih_stok'          => $pick('5-1003'),
            'coa_biaya_bank'            => $pick('6-1006'),
            'coa_laba_ditahan'          => $pick('3-2001'),
            'coa_ikhtisar_lr'           => $pick('3-2002'),
            'coa_saldo_awal_ekuitas'    => $pick('3-1002'),
            'updated_at'                => date('Y-m-d H:i:s'),
        ]);
    }

    private function _seedPeriode()
    {
        if ($this->db->count_all_results('acc_periode') > 0) {
            return;
        }
        $this->generatePeriodeTahun(2026);
        $this->generatePeriodeTahun(2027);
    }

    /* =========================================================================
       PREFERENSI / SETTINGS
       ========================================================================= */

    public function getPengaturan()
    {
        $row = $this->db->order_by('id', 'ASC')->limit(1)->get('acc_pengaturan')->row();
        if (!$row) {
            $this->_seedPengaturan();
            $row = $this->db->order_by('id', 'ASC')->limit(1)->get('acc_pengaturan')->row();
        }
        if ($row) {
            // Backfill Advance COAs on existing DBs so AP/AR down payments never fall back to PPN accounts
            $patch = [];
            if (property_exists($row, 'coa_uang_muka_penjualan') && empty($row->coa_uang_muka_penjualan)) {
                $umJual = $this->db->select('id')->where('kode_akun', '2-1203')->get('acc_coa')->row();
                if ($umJual) {
                    $patch['coa_uang_muka_penjualan'] = (int) $umJual->id;
                    $row->coa_uang_muka_penjualan     = (int) $umJual->id;
                }
            }
            if (property_exists($row, 'coa_uang_muka_pembelian') && empty($row->coa_uang_muka_pembelian)) {
                $umBeli = $this->db->select('id')->where('kode_akun', '1-1505')->get('acc_coa')->row();
                if ($umBeli) {
                    $patch['coa_uang_muka_pembelian'] = (int) $umBeli->id;
                    $row->coa_uang_muka_pembelian     = (int) $umBeli->id;
                }
            }
            if (!empty($patch)) {
                $this->db->where('id', (int) $row->id)->update('acc_pengaturan', $patch);
            }
            $this->_resolveOfficePrintAssets($row);
        }
        return $row;
    }

    /**
     * Auto-sync signature (TTD) & company stamp (Cap) from existing Office files
     * (`uploads/file_karyawan/ttd/ttd_{pengguna_id}.png` & `stample.png`) when not explicitly overridden,
     * so staff never have to upload TTD/Cap twice.
     */
    private function _resolveOfficePrintAssets($row)
    {
        if (!$row || !defined('FCPATH')) {
            return;
        }
        $row->ttd_has_cap       = false;
        $row->ttd_synced_office = false;
        $row->cap_synced_office = false;

        $baseDir = 'uploads/file_karyawan/ttd/';

        // 1. Auto-resolve signer TTD from Office `pengguna` + `uploads/file_karyawan/ttd/ttd_{id}.png`
        $curTtd = trim((string) ($row->ttd_image_path ?? ''));
        if ($curTtd === '' || !file_exists(FCPATH . $curTtd)) {
            $signer = trim((string) ($row->nama_penandatangan ?? ''));
            if ($signer === '' || strcasecmp($signer, 'Meilina Safitri') === 0) {
                $signer = 'Dirangga Madali';
            }
            $candidateIds = [];
            if ($this->_tableExistsDirect('pengguna')) {
                $uExact = $this->db->select('pengguna_id')->where('LOWER(TRIM(nama))', strtolower($signer))->limit(1)->get('pengguna')->row();
                if ($uExact && (int) $uExact->pengguna_id > 0) {
                    $candidateIds[] = (int) $uExact->pengguna_id;
                } else {
                    $firstWord = preg_split('/\s+/', $signer)[0] ?? '';
                    if (strlen($firstWord) >= 4) {
                        $uLike = $this->db->select('pengguna_id')->like('nama', $firstWord)->order_by('pengguna_id', 'ASC')->limit(3)->get('pengguna')->result();
                        foreach ($uLike as $ul) {
                            $candidateIds[] = (int) $ul->pengguna_id;
                        }
                    }
                }
            }
            if (stripos($signer, 'dirangga') !== false || stripos($signer, 'rangga') !== false) {
                $candidateIds[] = 106; // Official Office pengguna_id for Dirangga Madali
            }
            $candidateIds = array_values(array_unique(array_filter($candidateIds)));

            foreach ($candidateIds as $uid) {
                $plainRel = $baseDir . 'ttd_' . $uid . '.png';
                $capRel   = $baseDir . 'ttd_' . $uid . '_cap.png';
                if (file_exists(FCPATH . $plainRel)) {
                    $row->ttd_image_path    = $plainRel;
                    $row->ttd_synced_office = true;
                    break;
                }
                if (file_exists(FCPATH . $capRel)) {
                    $row->ttd_image_path    = $capRel;
                    $row->ttd_has_cap       = true;
                    $row->ttd_synced_office = true;
                    break;
                }
            }
        }

        // 2. Auto-resolve official company stamp (`uploads/file_karyawan/ttd/stample.png`, used by SKD Office)
        $curCap = trim((string) ($row->cap_image_path ?? ''));
        if (!$row->ttd_has_cap && ($curCap === '' || !file_exists(FCPATH . $curCap))) {
            foreach ([
                $baseDir . 'stample.png',
                $baseDir . 'cap_vym.png',
                $baseDir . 'cap_perusahaan.png',
                $baseDir . 'stempel.png',
                'assets/img/stample.png',
                'assets/img/cap_vym.png',
            ] as $rel) {
                if (file_exists(FCPATH . $rel)) {
                    $row->cap_image_path    = $rel;
                    $row->cap_synced_office = true;
                    break;
                }
            }
        }
    }

    public function savePengaturan($data)
    {
        $existing = $this->getPengaturan();
        $data['updated_at'] = date('Y-m-d H:i:s');
        if ($existing) {
            $this->db->where('id', $existing->id)->update('acc_pengaturan', $data);
            return (int) $existing->id;
        }
        $this->db->insert('acc_pengaturan', $data);
        return (int) $this->db->insert_id();
    }

    /* =========================================================================
       CHART OF ACCOUNTS (COA)
       ========================================================================= */

    public function getCoaList($filters = [])
    {
        $this->db->select('c.*, p.kode_akun AS parent_kode, p.nama_akun AS parent_nama')
            ->from('acc_coa c')
            ->join('acc_coa p', 'p.id = c.parent_id', 'left');

        if (!empty($filters['tipe_akun'])) {
            $this->db->where('c.tipe_akun', $filters['tipe_akun']);
        }
        if (!empty($filters['kategori_laporan'])) {
            $this->db->where('c.kategori_laporan', $filters['kategori_laporan']);
        }
        if (isset($filters['is_active']) && $filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $this->db->where('c.is_active', (int) $filters['is_active']);
        }
        if (!empty($filters['keyword'])) {
            $kw = trim($filters['keyword']);
            $this->db->group_start()
                ->like('c.kode_akun', $kw)
                ->or_like('c.nama_akun', $kw)
                ->or_like('c.kode_accurate', $kw)
                ->group_end();
        }

        $this->db->order_by('c.kode_akun', 'ASC');
        $rows = $this->db->get()->result();

        // Attach live GL balance (up to today) and roll up child balances into Header accounts
        if (!empty($rows) && $this->_tableExistsDirect('acc_jurnal_detail') && $this->_tableExistsDirect('acc_jurnal_header')) {
            $today = date('Y-m-d');
            $balRows = $this->db->select('jd.id_coa, COALESCE(SUM(jd.debit_idr - jd.kredit_idr), 0) AS net_dr', false)
                ->from('acc_jurnal_detail jd')
                ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
                ->where('jh.status', 'POSTED')
                ->where('jh.tgl_jurnal <=', $today)
                ->group_by('jd.id_coa')
                ->get()->result();
            $balByCoa = [];
            foreach ($balRows as $br) {
                $balByCoa[(int) $br->id_coa] = round((float) $br->net_dr, 2);
            }
            // Build full parent map so header rollup is accurate even when filtered
            $allCoas = $this->db->select('id, parent_id, saldo_normal, is_header')->get('acc_coa')->result();
            $childrenOf = [];
            $metaById   = [];
            foreach ($allCoas as $ac) {
                $metaById[(int) $ac->id] = $ac;
                $pid = (int) ($ac->parent_id ?? 0);
                if ($pid > 0) {
                    $childrenOf[$pid][] = (int) $ac->id;
                }
            }
            $memo = [];
            $computeNetDr = function ($cid, $depth = 0) use (&$computeNetDr, &$memo, $childrenOf, $balByCoa, $metaById) {
                if (isset($memo[$cid])) return $memo[$cid];
                if ($depth > 8) return 0.0;
                $sum = (float) ($balByCoa[$cid] ?? 0.0);
                if (!empty($childrenOf[$cid])) {
                    foreach ($childrenOf[$cid] as $chId) {
                        $sum = round($sum + $computeNetDr($chId, $depth + 1), 2);
                    }
                }
                return $memo[$cid] = $sum;
            };
            foreach ($rows as $r) {
                $netDr = $computeNetDr((int) $r->id);
                $r->saldo_idr = ($r->saldo_normal === 'K') ? round(-$netDr, 2) : $netDr;
            }
        } else {
            foreach ($rows as $r) {
                $r->saldo_idr = 0.0;
            }
        }
        return $rows;
    }

    public function getCoaStats()
    {
        return $this->db->select("
            COUNT(*) AS total,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS aktif,
            SUM(CASE WHEN is_header = 1 THEN 1 ELSE 0 END) AS header_cnt,
            SUM(CASE WHEN is_header = 0 AND is_active = 1 THEN 1 ELSE 0 END) AS posting_cnt,
            SUM(CASE WHEN kategori_laporan = 'NERACA' THEN 1 ELSE 0 END) AS neraca_cnt,
            SUM(CASE WHEN kategori_laporan = 'LABA_RUGI' THEN 1 ELSE 0 END) AS lr_cnt
        ")->from('acc_coa')->get()->row();
    }

    public function getCoaPostingOptions($tipeFilter = null)
    {
        $this->db->select('id, kode_akun, nama_akun, tipe_akun, currency_code, saldo_normal')
            ->from('acc_coa')
            ->where('is_active', 1)
            ->where('is_header', 0);
        if (!empty($tipeFilter)) {
            if (is_array($tipeFilter)) {
                $this->db->where_in('tipe_akun', $tipeFilter);
            } else {
                $this->db->where('tipe_akun', $tipeFilter);
            }
        }
        return $this->db->order_by('kode_akun', 'ASC')->get()->result();
    }

    public function getCoaHeaderOptions()
    {
        return $this->db->select('id, kode_akun, nama_akun, tipe_akun, level_akun')
            ->from('acc_coa')
            ->where('is_active', 1)
            ->order_by('kode_akun', 'ASC')
            ->get()
            ->result();
    }

    public function getCoaById($id)
    {
        return $this->db->where('id', (int) $id)->get('acc_coa')->row();
    }

    public function getCoaByKode($kode)
    {
        return $this->db->where('kode_akun', trim((string) $kode))->get('acc_coa')->row();
    }

    public function saveCoa($data, $id = 0)
    {
        $now = date('Y-m-d H:i:s');
        $data['updated_at'] = $now;
        if ($id > 0) {
            $this->db->where('id', (int) $id)->update('acc_coa', $data);
            return (int) $id;
        }
        $data['created_at'] = $now;
        $this->db->insert('acc_coa', $data);
        return (int) $this->db->insert_id();
    }

    public function isCoaUsedInJournal($idCoa)
    {
        return $this->db->where('id_coa', (int) $idCoa)->count_all_results('acc_jurnal_detail') > 0;
    }

    public function hasCoaChildren($idCoa)
    {
        return $this->db->where('parent_id', (int) $idCoa)->count_all_results('acc_coa') > 0;
    }

    public function deleteCoa($id)
    {
        $idInt = (int) $id;
        if ($this->_tableExistsDirect('acc_rekening_bank')) {
            $this->db->where('id_coa', $idInt)->delete('acc_rekening_bank');
        }
        return $this->db->where('id', $idInt)->delete('acc_coa');
    }

    /**
    /**
     * Pure helper: hitung kode akun anak berikutnya yang berurut & bebas bentrok.
     * Contoh: parent '1-1100' + sibling ['1-1101'..'1-1105'] -> '1-1106';
     * parent '6-0000' + sibling ['6-1001'..'6-1007'] -> '6-1008';
     * parent '1-1100' tanpa sibling -> '1-1101'; parent '1-1105' tanpa sibling -> '1-1105.01'.
     */
    public static function computeNextChildCode($parentCode, array $siblingCodes, array $allExistingCodes = [], $isHeader = false)
    {
        $used = [];
        foreach ($allExistingCodes as $c) {
            $u = strtoupper(trim((string) $c));
            if ($u !== '') {
                $used[$u] = true;
            }
        }
        foreach ($siblingCodes as $c) {
            $u = strtoupper(trim((string) $c));
            if ($u !== '') {
                $used[$u] = true;
            }
        }

        $prefix = '';
        $num    = 0;
        $padLen = 0;
        $step   = 1;

        $bestNum    = -1;
        $parsedVals = [];
        foreach ($siblingCodes as $sc) {
            $sc = trim((string) $sc);
            if (preg_match('/^(.*?)(\d+)$/', $sc, $m)) {
                $val = (int) $m[2];
                $parsedVals[] = $val;
                if ($val >= $bestNum) {
                    $bestNum = $val;
                    $prefix  = $m[1];
                    $padLen  = strlen($m[2]);
                }
            }
        }

        if ($bestNum >= 0) {
            // Detect ratusan (+100) / ribuan (+1000) step automatically when siblings are group headers (e.g. 1-1100..1-1500 -> 1-1600)
            $allDiv1000 = !empty($parsedVals);
            $allDiv100  = !empty($parsedVals);
            foreach ($parsedVals as $pv) {
                if ($pv === 0 || ($pv % 1000) !== 0) {
                    $allDiv1000 = false;
                }
                if ($pv === 0 || ($pv % 100) !== 0) {
                    $allDiv100 = false;
                }
            }
            if ($allDiv1000 && (count($parsedVals) >= 2 || $isHeader)) {
                $step = 1000;
            } elseif ($allDiv100 && (count($parsedVals) >= 2 || $isHeader)) {
                $step = 100;
            }
            $num = $bestNum + $step;
        } else {
            $p = trim((string) $parentCode);
            if ($p !== '' && preg_match('/^(.*?)(\d+)$/', $p, $pm)) {
                $tail    = $pm[2];
                $tailVal = (int) $tail;
                if ($isHeader && strlen($tail) >= 4 && substr($tail, -3) === '000') {
                    $prefix = $pm[1];
                    $step   = 100;
                    $num    = $tailVal + 100;
                    $padLen = strlen($tail);
                } elseif (substr($tail, -1) === '0') {
                    $prefix = $pm[1];
                    $num    = $tailVal + 1;
                    $padLen = strlen($tail);
                } else {
                    $prefix = $p . '.';
                    $num    = 1;
                    $padLen = 2;
                }
            } elseif ($p !== '') {
                $prefix = $p . '-';
                $num    = 1;
                $padLen = 2;
            } else {
                $prefix = '6-1';
                $num    = 1;
                $padLen = 3;
            }
        }

        for ($tries = 0; $tries < 10000; $tries++) {
            $cand = $prefix . str_pad((string) $num, $padLen, '0', STR_PAD_LEFT);
            if (!isset($used[strtoupper($cand)])) {
                return $cand;
            }
            $num += $step;
        }
        return $prefix . $num;
    }

    public function findCoaParent($parentRef = '', $tipeKode = '')
    {
        $ref = trim((string) $parentRef);
        if ($ref !== '') {
            $byKode = $this->getCoaByKode($ref);
            if ($byKode) {
                return $byKode;
            }
            $byNama = $this->db->where('LOWER(TRIM(nama_akun)) =', strtolower($ref))
                ->order_by('is_header', 'DESC')
                ->order_by('level_akun', 'ASC')
                ->limit(1)
                ->get('acc_coa')->row();
            if ($byNama) {
                return $byNama;
            }
        }
        $tk = strtoupper(trim((string) $tipeKode));
        if ($tk !== '') {
            $hdr = $this->db->where('tipe_akun', $tk)
                ->where('is_header', 1)
                ->where('is_active', 1)
                ->order_by('level_akun', 'DESC')
                ->order_by('kode_akun', 'ASC')
                ->limit(1)
                ->get('acc_coa')->row();
            if ($hdr) {
                return $hdr;
            }
        }
        return null;
    }

    public function suggestNextCoaCode($parentId = 0, $parentRef = '', $tipeRaw = '', array $extraUsed = [], array $extraSiblings = [], $isHeader = false)
    {
        $meta = $tipeRaw !== '' ? $this->resolveCoaType($tipeRaw) : null;
        $parent = null;
        if ((int) $parentId > 0) {
            $parent = $this->getCoaById((int) $parentId);
        }
        if (!$parent) {
            $parent = $this->findCoaParent($parentRef, $meta ? $meta['kode'] : '');
        }

        $allRows  = $this->db->select('kode_akun')->get('acc_coa')->result();
        $allCodes = array_merge(
            array_map(function ($x) { return (string) $x->kode_akun; }, $allRows),
            $extraUsed
        );

        $siblings = $extraSiblings;
        if ($parent) {
            $sibRows = $this->db->select('kode_akun')
                ->where('parent_id', (int) $parent->id)
                ->order_by('kode_akun', 'ASC')
                ->get('acc_coa')->result();
            foreach ($sibRows as $sr) {
                $siblings[] = (string) $sr->kode_akun;
            }
            $nextCode = self::computeNextChildCode((string) $parent->kode_akun, $siblings, $allCodes, (bool) $isHeader);
            return [
                'kode_akun'   => $nextCode,
                'parent_id'   => (int) $parent->id,
                'parent_kode' => (string) $parent->kode_akun,
                'tipe_akun'   => $meta ? $meta['kode'] : (string) $parent->tipe_akun,
            ];
        }

        // Fallback tanpa parent: cari berdasarkan prefix kelompok tipe akun
        $prefixByGroup = [
            'KAS_BANK'            => '1-1100',
            'PIUTANG'             => '1-1200',
            'PERSEDIAAN'          => '1-1300',
            'ASET_LANCAR_LAIN'    => '1-1400',
            'ASET_TETAP'          => '1-2100',
            'AKUM_PENYUSUTAN'     => '1-2200',
            'ASET_LAINNYA'        => '1-3000',
            'HUTANG_USAHA'        => '2-1100',
            'LIABILITAS_PENDEK'   => '2-1200',
            'LIABILITAS_PANJANG'  => '2-2000',
            'EKUITAS'             => '3-1000',
            'PENDAPATAN'          => '4-1000',
            'HPP'                 => '5-1000',
            'BEBAN'               => '6-1000',
            'PENDAPATAN_LAIN'     => '7-1000',
            'BEBAN_LAIN'          => '8-1000',
        ];
        $tk = $meta ? $meta['kode'] : 'BEBAN';
        $baseCode = $prefixByGroup[$tk] ?? '6-1000';
        $typeSibs = $this->db->select('kode_akun')
            ->where('tipe_akun', $tk)
            ->where('is_header', 0)
            ->order_by('kode_akun', 'ASC')
            ->get('acc_coa')->result();
        foreach ($typeSibs as $ts) {
            $siblings[] = (string) $ts->kode_akun;
        }
        $nextCode = self::computeNextChildCode($baseCode, $siblings, $allCodes);
        return [
            'kode_akun'   => $nextCode,
            'parent_id'   => 0,
            'parent_kode' => '',
            'tipe_akun'   => $tk,
        ];
    }

    /**
     * Upsert COA rows parsed from Accurate Excel/CSV import.
     * Jika `kode_akun` dikosongkan, otomatis menghasilkan nomor akun berurut berdasarkan `Sub Akun Dari` / `Tipe Akun`.
     */
    public function importCoaRows($rows, $userId = null)
    {
        $inserted = 0;
        $updated  = 0;
        $skipped  = 0;
        $errors   = [];
        $now      = date('Y-m-d H:i:s');

        $usedCodesBatch   = [];
        $sibCodesByParent = [];

        // Pass 1: Upsert accounts first (parent resolved in Pass 2 if needed)
        $pendingParents = [];
        foreach ($rows as $idx => $r) {
            $lineNo   = $idx + 2;
            $kode     = trim((string) ($r['kode_akun'] ?? ''));
            $nama     = trim((string) ($r['nama_akun'] ?? ''));
            $tipeRaw  = trim((string) ($r['tipe_akun'] ?? ''));
            $parentKd = trim((string) ($r['parent_kode'] ?? ''));
            $isHeader = !empty($r['is_header']) ? 1 : 0;
            $curr     = strtoupper(trim((string) ($r['currency_code'] ?? 'IDR'))) ?: 'IDR';
            $kodeAcc  = trim((string) ($r['kode_accurate'] ?? ''));
            $catatan  = trim((string) ($r['catatan'] ?? ''));

            if ($nama === '') {
                $skipped++;
                continue;
            }

            // Resolve parent by kode OR nama akun (agar kolom Sub Akun Dari bisa diisi kode atau nama induk)
            $resolvedParent = $this->findCoaParent($parentKd, '');
            if ($resolvedParent) {
                $parentKd = (string) $resolvedParent->kode_akun;
                if ($tipeRaw === '') {
                    $tipeRaw = (string) $resolvedParent->tipe_akun;
                }
            } elseif ($tipeRaw === '') {
                $tipeRaw = 'BEBAN';
            }

            $meta = $this->resolveCoaType($tipeRaw);
            if (!$meta) {
                $errors[] = "Baris {$lineNo} ({$nama}): Tipe akun '{$tipeRaw}' tidak dikenali.";
                $skipped++;
                continue;
            }

            // Jika No. Akun dikosongkan: cek dulu apakah nama akun sudah ada di bawah induk yg sama, kalau belum auto-generate kode berurut
            $existing = null;
            if ($kode === '') {
                $this->db->where('LOWER(TRIM(nama_akun)) =', strtolower($nama));
                if ($resolvedParent) {
                    $this->db->where('parent_id', (int) $resolvedParent->id);
                }
                $existing = $this->db->limit(1)->get('acc_coa')->row();
                if ($existing) {
                    $kode = (string) $existing->kode_akun;
                } else {
                    $pKey = $resolvedParent ? ('P:' . $resolvedParent->id) : ('T:' . $meta['kode']);
                    $sug = $this->suggestNextCoaCode(
                        $resolvedParent ? (int) $resolvedParent->id : 0,
                        $parentKd,
                        $meta['kode'],
                        $usedCodesBatch,
                        $sibCodesByParent[$pKey] ?? [],
                        $isHeader === 1
                    );
                    $kode = $sug['kode_akun'];
                    if ($parentKd === '' && !empty($sug['parent_kode'])) {
                        $parentKd = $sug['parent_kode'];
                    }
                    $usedCodesBatch[] = $kode;
                    $sibCodesByParent[$pKey][] = $kode;
                }
            } else {
                $existing = $this->getCoaByKode($kode);
                $usedCodesBatch[] = $kode;
                if ($resolvedParent) {
                    $sibCodesByParent['P:' . $resolvedParent->id][] = $kode;
                }
            }

            $payload  = [
                'kode_akun'        => $kode,
                'nama_akun'        => $nama,
                'tipe_akun'        => $meta['kode'],
                'kategori_laporan' => $meta['kategori_laporan'],
                'saldo_normal'     => $meta['saldo_normal'],
                'is_header'        => $isHeader,
                'currency_code'    => $curr,
                'kode_accurate'    => $kodeAcc !== '' ? $kodeAcc : $kode,
                'catatan'          => $catatan !== '' ? $catatan : null,
                'is_active'        => 1,
                'updated_at'       => $now,
            ];

            if ($existing) {
                $this->db->where('id', $existing->id)->update('acc_coa', $payload);
                $coaId = (int) $existing->id;
                $updated++;
            } else {
                $payload['created_by'] = $userId;
                $payload['created_at'] = $now;
                $this->db->insert('acc_coa', $payload);
                $coaId = (int) $this->db->insert_id();
                $inserted++;
            }

            if ($parentKd !== '' && $parentKd !== $kode) {
                $pendingParents[] = ['id' => $coaId, 'parent_kode' => $parentKd];
            }
        }

        // Pass 2: Link parent_id and calculate level_akun
        foreach ($pendingParents as $pp) {
            $parent = $this->findCoaParent($pp['parent_kode'], '');
            if ($parent && (int) $parent->id !== (int) $pp['id']) {
                $level = min(5, (int) $parent->level_akun + 1);
                $this->db->where('id', $pp['id'])->update('acc_coa', [
                    'parent_id'  => (int) $parent->id,
                    'level_akun' => $level,
                ]);
                if ((int) $parent->is_header === 0 && !$this->isCoaUsedInJournal((int) $parent->id)) {
                    $this->db->where('id', $parent->id)->update('acc_coa', ['is_header' => 1]);
                }
            }
        }

        return [
            'inserted' => $inserted,
            'updated'  => $updated,
            'skipped'  => $skipped,
            'errors'   => $errors,
        ];
    }

    /* =========================================================================
       MATA UANG & KURS
       ========================================================================= */

    public function getMataUangList($onlyActive = false)
    {
        if ($onlyActive) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('is_base', 'DESC')->order_by('kode', 'ASC')->get('acc_mata_uang')->result();
    }

    public function getMataUangById($id)
    {
        return $this->db->where('id', (int) $id)->get('acc_mata_uang')->row();
    }

    public function getMataUangByKode($kode)
    {
        return $this->db->where('kode', strtoupper(trim((string) $kode)))->get('acc_mata_uang')->row();
    }

    public function saveMataUang($data, $id = 0)
    {
        $now = date('Y-m-d H:i:s');
        $data['updated_at'] = $now;
        if ($id > 0) {
            $this->db->where('id', (int) $id)->update('acc_mata_uang', $data);
            return (int) $id;
        }
        $data['created_at'] = $now;
        $this->db->insert('acc_mata_uang', $data);
        return (int) $this->db->insert_id();
    }

    public function getKursList($filters = [])
    {
        $this->db->select('k.*, p.nama AS created_by_name')
            ->from('acc_kurs k')
            ->join('pengguna p', 'p.pengguna_id = k.created_by', 'left');
        if (!empty($filters['currency_code'])) {
            $this->db->where('k.currency_code', strtoupper($filters['currency_code']));
        }
        if (!empty($filters['jenis_kurs'])) {
            $this->db->where('k.jenis_kurs', $filters['jenis_kurs']);
        }
        return $this->db->order_by('k.tgl_berlaku', 'DESC')->order_by('k.id', 'DESC')->limit(200)->get()->result();
    }

    public function addKurs($data)
    {
        $data['currency_code'] = strtoupper(trim((string) $data['currency_code']));
        $data['created_at']    = date('Y-m-d H:i:s');
        $this->db->insert('acc_kurs', $data);
        $id = (int) $this->db->insert_id();

        // Sync kurs_terakhir on acc_mata_uang when jenis_kurs = TRANSAKSI
        if (($data['jenis_kurs'] ?? 'TRANSAKSI') === 'TRANSAKSI') {
            $this->db->where('kode', $data['currency_code'])->update('acc_mata_uang', [
                'kurs_terakhir'     => (float) $data['nilai_kurs'],
                'tgl_kurs_terakhir' => $data['tgl_berlaku'],
                'updated_at'        => date('Y-m-d H:i:s'),
            ]);
        }
        return $id;
    }

    public function deleteKurs($id)
    {
        return $this->db->where('id', (int) $id)->delete('acc_kurs');
    }

    public function getLatestKurs($currencyCode, $tgl = null, $jenis = 'TRANSAKSI')
    {
        $code = strtoupper(trim((string) $currencyCode));
        if ($code === '' || $code === 'IDR') {
            return 1.0;
        }
        $tgl = $tgl ?: date('Y-m-d');
        $row = $this->db->where('currency_code', $code)
            ->where('jenis_kurs', $jenis)
            ->where('tgl_berlaku <=', $tgl)
            ->order_by('tgl_berlaku', 'DESC')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('acc_kurs')
            ->row();
        if ($row) {
            return (float) $row->nilai_kurs;
        }
        $mu = $this->getMataUangByKode($code);
        return $mu ? (float) $mu->kurs_terakhir : 1.0;
    }

    /* =========================================================================
       PERIODE AKUNTANSI & TUTUP BUKU
       ========================================================================= */

    public function generatePeriodeTahun($tahun)
    {
        $tahun = (int) $tahun;
        if ($tahun < 2020 || $tahun > 2050) {
            return 0;
        }
        $bulanNama = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $created = 0;
        for ($m = 1; $m <= 12; $m++) {
            $exists = $this->db->where('tahun', $tahun)->where('bulan', $m)->count_all_results('acc_periode');
            if ($exists > 0) {
                continue;
            }
            $tglMulai   = sprintf('%04d-%02d-01', $tahun, $m);
            $tglSelesai = date('Y-m-t', strtotime($tglMulai));
            $this->db->insert('acc_periode', [
                'tahun'        => $tahun,
                'bulan'        => $m,
                'nama_periode' => $bulanNama[$m] . ' ' . $tahun,
                'tgl_mulai'    => $tglMulai,
                'tgl_selesai'  => $tglSelesai,
                'status'       => 'OPEN',
            ]);
            $created++;
        }
        return $created;
    }

    public function getPeriodeYears()
    {
        $rows = $this->db->select('DISTINCT(tahun) AS tahun')->from('acc_periode')->order_by('tahun', 'DESC')->get()->result();
        $years = [];
        foreach ($rows as $r) {
            $years[] = (int) $r->tahun;
        }
        if (empty($years)) {
            $years = [(int) date('Y'), (int) date('Y') + 1];
        }
        return $years;
    }

    public function getPeriodeByTahun($tahun)
    {
        $tahun = (int) $tahun;
        $this->generatePeriodeTahun($tahun);

        $sql = "
            SELECT p.*,
                   pg.nama AS closed_by_name,
                   COALESCE(j.cnt_jurnal, 0) AS cnt_jurnal,
                   COALESCE(j.sum_debit, 0) AS sum_debit,
                   COALESCE(j.sum_kredit, 0) AS sum_kredit
            FROM acc_periode p
            LEFT JOIN pengguna pg ON pg.pengguna_id = p.closed_by
            LEFT JOIN (
                SELECT tahun, bulan,
                       COUNT(*) AS cnt_jurnal,
                       SUM(total_debit_idr) AS sum_debit,
                       SUM(total_kredit_idr) AS sum_kredit
                FROM acc_jurnal_header
                WHERE status = 'POSTED'
                GROUP BY tahun, bulan
            ) j ON j.tahun = p.tahun AND j.bulan = p.bulan
            WHERE p.tahun = ?
            ORDER BY p.bulan ASC
        ";
        return $this->db->query($sql, [$tahun])->result();
    }

    public function getPeriodeById($id)
    {
        return $this->db->where('id', (int) $id)->get('acc_periode')->row();
    }

    public function getPeriodeByDate($tgl)
    {
        $ts = strtotime((string) $tgl);
        if (!$ts) {
            return null;
        }
        $tahun = (int) date('Y', $ts);
        $bulan = (int) date('n', $ts);
        // Prevent typo dates (e.g. 1970 or 2035) from silently auto-opening bogus fiscal years
        $maxYear = (int) date('Y') + 2;
        if ($tahun < 2020 || $tahun > $maxYear) {
            return null;
        }
        $row = $this->db->where('tahun', $tahun)->where('bulan', $bulan)->get('acc_periode')->row();
        if (!$row) {
            $this->generatePeriodeTahun($tahun);
            $row = $this->db->where('tahun', $tahun)->where('bulan', $bulan)->get('acc_periode')->row();
        }
        return $row;
    }

    public function updatePeriodeStatus($id, $status, $userId = null, $catatan = null)
    {
        $payload = [
            'status'  => $status,
            'catatan' => $catatan,
        ];
        if ($status === 'OPEN') {
            $payload['closed_by'] = null;
            $payload['closed_at'] = null;
        } else {
            $payload['closed_by'] = $userId;
            $payload['closed_at'] = date('Y-m-d H:i:s');
        }
        return $this->db->where('id', (int) $id)->update('acc_periode', $payload);
    }

    /* =========================================================================
       CABANG / DIVISI (PROFIT CENTER — ACCURATE ONLINE COMPATIBLE)
       ========================================================================= */

    public function getDivisiList($activeOnly = true)
    {
        if (!$this->_tableExistsDirect('acc_divisi')) {
            return [];
        }
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('id', 'ASC')->get('acc_divisi')->result();
    }

    public function saveDivisi(array $data)
    {
        $id   = (int) ($data['id'] ?? 0);
        $kode = strtoupper(trim((string) ($data['kode_divisi'] ?? '')));
        $nama = trim((string) ($data['nama_divisi'] ?? ''));
        if ($kode === '' || $nama === '') {
            return ['ok' => false, 'error' => 'Kode dan Nama Cabang/Divisi wajib diisi.'];
        }
        $dup = $this->db->where('kode_divisi', $kode)->where('id !=', $id)->get('acc_divisi')->row();
        if ($dup) {
            return ['ok' => false, 'error' => 'Kode Cabang/Divisi ' . $kode . ' sudah digunakan.'];
        }
        $payload = [
            'kode_divisi' => $kode,
            'nama_divisi' => $nama,
            'is_active'   => isset($data['is_active']) ? ((int) $data['is_active'] ? 1 : 0) : 1,
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('acc_divisi', $payload);
            return ['ok' => true, 'id' => $id];
        }
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('acc_divisi', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function syncAccurateCabangDefaults()
    {
        if (!$this->_tableExistsDirect('acc_divisi')) {
            return 0;
        }
        $accurateBranches = [
            ['X-PUSAT', 'X (Kantor Pusat)'],
            ['COPIER', 'COPIER'],
            ['AFTER-SALES', 'After Sales Service Dept'],
            ['N-KANTOR', 'N-PENJUALAN KANTOR'],
            ['N-BOB', 'N-Pak Bob Ariyos'],
            ['N-AFTSALES', 'N-After Sales Service Dept'],
        ];
        $added = 0;
        $now   = date('Y-m-d H:i:s');
        foreach ($accurateBranches as $b) {
            $exists = $this->db->where('kode_divisi', $b[0])->get('acc_divisi')->row();
            if (!$exists) {
                $this->db->insert('acc_divisi', [
                    'kode_divisi' => $b[0],
                    'nama_divisi' => $b[1],
                    'is_active'   => 1,
                    'created_at'  => $now,
                ]);
                $added++;
            }
        }
        return $added;
    }
}
