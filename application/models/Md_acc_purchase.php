<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_purchase
 * Pembelian (AP Bill), Landed Cost & PIB Impor (sinkron Tracking Import),
 * Pembayaran Hutang (AP Payment + Aging), dan Retur Pembelian (Debit Note).
 * Terintegrasi langsung dengan `penerimaan_barang`, `detail_barang`, `tagihan_ekspedisi`,
 * `tracking_import`, `tracking_import_steps`, `pemasok_utama`, `acc_pemasok`, `ekspedisi`.
 */
class Md_acc_purchase extends CI_Model
{
    protected static $tablesChecked = false;
    public $lastSchemaError = '';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_inventory', 'md_acc_inventory');
        $this->ensureTables();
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
        log_message('error', 'Md_acc_purchase DDL failed: ' . $this->lastSchemaError);
        return false;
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

        // 1. Non-destructive upgrades on existing supplier & freight bill tables
        $supplierTaxCols = [
            'npwp_16'          => "VARCHAR(30) NULL DEFAULT NULL",
            'nitku_22'         => "VARCHAR(35) NULL DEFAULT NULL",
            'is_impor'         => "TINYINT(1) NOT NULL DEFAULT 0",
            'default_currency' => "VARCHAR(10) NOT NULL DEFAULT 'IDR'",
            'termin_hari'      => "INT(11) NOT NULL DEFAULT 30",
        ];
        $this->_addColumnsIfMissing('pemasok_utama', $supplierTaxCols);
        $this->_addColumnsIfMissing('acc_pemasok', $supplierTaxCols);
        $this->_addColumnsIfMissing('tagihan_ekspedisi', [
            'id_acc_pembelian' => "INT(11) UNSIGNED NULL DEFAULT NULL",
        ]);
        $this->_addColumnsIfMissing('acc_pembelian', [
            'jenis_faktur'     => "ENUM('REGULER','FAKTUR_DIMUKA','PROFORMA') NOT NULL DEFAULT 'REGULER'",
            'mode_pajak'       => "ENUM('PPN_EXCLUDE','PPN_INCLUDE','NON_PPN') NOT NULL DEFAULT 'PPN_EXCLUDE'",
            'id_po_supplier'   => "INT(11) NULL DEFAULT NULL",
            'id_faktur_induk'  => "INT(11) UNSIGNED NULL DEFAULT NULL",
            'dp_potong_orig'   => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'dp_potong_idr'    => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
        ]);

        // 2. acc_pembelian
        if (!$this->_tableExistsDirect('acc_pembelian')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pembelian` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_bill` VARCHAR(60) NOT NULL,
                `no_faktur_supplier` VARCHAR(100) NULL DEFAULT NULL,
                `no_faktur_pajak` VARCHAR(60) NULL DEFAULT NULL,
                `tgl_bill` DATE NOT NULL,
                `tgl_jatuh_tempo` DATE NULL DEFAULT NULL,
                `sumber_pemasok` ENUM('PEMASOK_UTAMA','ACC_PEMASOK','EKSPEDISI','MANUAL') NOT NULL DEFAULT 'PEMASOK_UTAMA',
                `id_pemasok` INT(11) NOT NULL DEFAULT 0,
                `nama_pemasok` VARCHAR(200) NOT NULL,
                `npwp_pemasok` VARCHAR(35) NULL DEFAULT NULL,
                `is_impor` TINYINT(1) NOT NULL DEFAULT 0,
                `id_penerimaan_barang` INT(11) NULL DEFAULT NULL,
                `id_tagihan_ekspedisi` INT(11) NULL DEFAULT NULL,
                `id_import` INT(11) NULL DEFAULT NULL,
                `id_gudang` INT(11) NULL DEFAULT NULL,
                `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
                `kurs` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `is_kena_ppn` TINYINT(1) NOT NULL DEFAULT 1,
                `gunakan_dpp_nilai_lain` TINYINT(1) NOT NULL DEFAULT 1,
                `tarif_ppn` DECIMAL(5,2) NOT NULL DEFAULT 12.00,
                `pph_jenis` ENUM('NONE','PPH23','PPH42','PPH26') NOT NULL DEFAULT 'NONE',
                `pph_tarif` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                `subtotal_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `diskon_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `dpp_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `dpp_nilai_lain_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `ppn_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `biaya_lain_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `grand_total_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `pph_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `hutang_bayar_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_terbayar_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_retur_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `sisa_hutang_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `dpp_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `ppn_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `biaya_lain_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `grand_total_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `pph_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `hutang_bayar_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `sisa_hutang_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `id_coa_hutang` INT(11) UNSIGNED NULL DEFAULT NULL,
                `status_posting` ENUM('DRAFT','POSTED','VOID') NOT NULL DEFAULT 'DRAFT',
                `status_bayar` ENUM('UNPAID','PARTIAL','PAID') NOT NULL DEFAULT 'UNPAID',
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `catatan` TEXT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `posted_by` INT(11) NULL DEFAULT NULL,
                `posted_at` DATETIME NULL DEFAULT NULL,
                `void_by` INT(11) NULL DEFAULT NULL,
                `void_at` DATETIME NULL DEFAULT NULL,
                `void_reason` VARCHAR(255) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_pb_no` (`no_bill`),
                KEY `idx_acc_pb_tgl` (`tgl_bill`),
                KEY `idx_acc_pb_status` (`status_posting`, `status_bayar`),
                KEY `idx_acc_pb_sup` (`sumber_pemasok`, `id_pemasok`),
                KEY `idx_acc_pb_grn` (`id_penerimaan_barang`),
                KEY `idx_acc_pb_eksp` (`id_tagihan_ekspedisi`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 3. acc_pembelian_detail
        if (!$this->_tableExistsDirect('acc_pembelian_detail')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pembelian_detail` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_pembelian` INT(11) UNSIGNED NOT NULL,
                `line_no` SMALLINT(4) NOT NULL DEFAULT 1,
                `tipe_baris` ENUM('BARANG','BEBAN') NOT NULL DEFAULT 'BARANG',
                `id_barang` INT(11) NULL DEFAULT NULL,
                `id_detail_barang` INT(11) NULL DEFAULT NULL,
                `nama_item` VARCHAR(220) NOT NULL,
                `no_batch` VARCHAR(100) NULL DEFAULT NULL,
                `exp_date` DATE NULL DEFAULT NULL,
                `id_coa` INT(11) UNSIGNED NULL DEFAULT NULL,
                `qty` DECIMAL(18,4) NOT NULL DEFAULT 1.0000,
                `satuan` VARCHAR(40) NULL DEFAULT NULL,
                `harga_satuan_orig` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `diskon_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `subtotal_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `subtotal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `update_stok` TINYINT(1) NOT NULL DEFAULT 1,
                `keterangan` VARCHAR(255) NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_acc_pbd_hdr` (`id_pembelian`),
                KEY `idx_acc_pbd_brg` (`id_barang`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 4. acc_landed_cost
        if (!$this->_tableExistsDirect('acc_landed_cost')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_landed_cost` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_dokumen` VARCHAR(60) NOT NULL,
                `tgl_transaksi` DATE NOT NULL,
                `id_import` INT(11) NULL DEFAULT NULL,
                `kode_import` VARCHAR(60) NULL DEFAULT NULL,
                `no_pib` VARCHAR(100) NULL DEFAULT NULL,
                `no_bl_awb` VARCHAR(100) NULL DEFAULT NULL,
                `nama_forwarder` VARCHAR(200) NULL DEFAULT NULL,
                `id_penerimaan_barang` INT(11) NULL DEFAULT NULL,
                `metode_alokasi` ENUM('VALUE','QTY') NOT NULL DEFAULT 'VALUE',
                `bea_masuk_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `biaya_forwarder_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `biaya_freight_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `biaya_asuransi_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `biaya_lain_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_landed_cost_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `ppn_impor_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `pph22_impor_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_dokumen_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `id_coa_kredit_pajak` INT(11) UNSIGNED NULL DEFAULT NULL,
                `id_coa_kredit_forwarder` INT(11) UNSIGNED NULL DEFAULT NULL,
                `status` ENUM('POSTED','VOID') NOT NULL DEFAULT 'POSTED',
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `catatan` TEXT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `void_by` INT(11) NULL DEFAULT NULL,
                `void_at` DATETIME NULL DEFAULT NULL,
                `void_reason` VARCHAR(255) NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_lc_no` (`no_dokumen`),
                KEY `idx_acc_lc_imp` (`id_import`),
                KEY `idx_acc_lc_tgl` (`tgl_transaksi`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 5. acc_landed_cost_detail
        if (!$this->_tableExistsDirect('acc_landed_cost_detail')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_landed_cost_detail` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_landed_cost` INT(11) UNSIGNED NOT NULL,
                `id_stok_layer` INT(11) UNSIGNED NOT NULL,
                `id_barang` INT(11) NOT NULL,
                `no_batch` VARCHAR(100) NULL DEFAULT NULL,
                `qty_layer` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `nilai_fob_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `rasio_alokasi` DECIMAL(12,6) NOT NULL DEFAULT 0.000000,
                `alokasi_landed_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `landed_per_unit_idr` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                PRIMARY KEY (`id`),
                KEY `idx_acc_lcd_hdr` (`id_landed_cost`),
                KEY `idx_acc_lcd_layer` (`id_stok_layer`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 6. acc_pembayaran_hutang
        if (!$this->_tableExistsDirect('acc_pembayaran_hutang')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pembayaran_hutang` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_pembayaran` VARCHAR(60) NOT NULL,
                `tgl_pembayaran` DATE NOT NULL,
                `sumber_pemasok` VARCHAR(30) NOT NULL DEFAULT 'PEMASOK_UTAMA',
                `id_pemasok` INT(11) NOT NULL DEFAULT 0,
                `nama_pemasok` VARCHAR(200) NOT NULL,
                `id_coa_kas_bank` INT(11) UNSIGNED NOT NULL,
                `metode_bayar` VARCHAR(30) NOT NULL DEFAULT 'TRANSFER',
                `no_referensi` VARCHAR(100) NULL DEFAULT NULL,
                `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
                `kurs_bayar` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `total_bayar_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_bayar_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_book_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `biaya_bank_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `selisih_kurs_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `status` ENUM('POSTED','VOID') NOT NULL DEFAULT 'POSTED',
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `catatan` TEXT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `void_by` INT(11) NULL DEFAULT NULL,
                `void_at` DATETIME NULL DEFAULT NULL,
                `void_reason` VARCHAR(255) NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_ap_pay_no` (`no_pembayaran`),
                KEY `idx_acc_ap_pay_tgl` (`tgl_pembayaran`),
                KEY `idx_acc_ap_pay_sup` (`sumber_pemasok`, `id_pemasok`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 7. acc_pembayaran_hutang_detail
        if (!$this->_tableExistsDirect('acc_pembayaran_hutang_detail')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pembayaran_hutang_detail` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_pembayaran` INT(11) UNSIGNED NOT NULL,
                `id_pembelian` INT(11) UNSIGNED NOT NULL,
                `no_bill` VARCHAR(60) NOT NULL,
                `kurs_bill` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `jumlah_bayar_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `book_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `paid_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `selisih_kurs_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                PRIMARY KEY (`id`),
                KEY `idx_acc_apd_hdr` (`id_pembayaran`),
                KEY `idx_acc_apd_bill` (`id_pembelian`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 8. acc_retur_pembelian
        if (!$this->_tableExistsDirect('acc_retur_pembelian')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_retur_pembelian` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_retur` VARCHAR(60) NOT NULL,
                `tgl_retur` DATE NOT NULL,
                `id_pembelian` INT(11) UNSIGNED NOT NULL,
                `sumber_pemasok` VARCHAR(30) NOT NULL DEFAULT 'PEMASOK_UTAMA',
                `id_pemasok` INT(11) NOT NULL DEFAULT 0,
                `nama_pemasok` VARCHAR(200) NOT NULL,
                `id_gudang` INT(11) NOT NULL DEFAULT 0,
                `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
                `kurs` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `dpp_retur_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `ppn_retur_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_retur_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `dpp_retur_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `ppn_retur_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_retur_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `status` ENUM('POSTED','VOID') NOT NULL DEFAULT 'POSTED',
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `catatan` TEXT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `void_by` INT(11) NULL DEFAULT NULL,
                `void_at` DATETIME NULL DEFAULT NULL,
                `void_reason` VARCHAR(255) NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_rb_no` (`no_retur`),
                KEY `idx_acc_rb_bill` (`id_pembelian`),
                KEY `idx_acc_rb_tgl` (`tgl_retur`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 9. acc_retur_pembelian_detail
        if (!$this->_tableExistsDirect('acc_retur_pembelian_detail')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_retur_pembelian_detail` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_retur` INT(11) UNSIGNED NOT NULL,
                `id_pembelian_detail` INT(11) UNSIGNED NOT NULL DEFAULT 0,
                `id_barang` INT(11) NULL DEFAULT NULL,
                `nama_item` VARCHAR(220) NOT NULL,
                `no_batch` VARCHAR(100) NULL DEFAULT NULL,
                `id_coa` INT(11) UNSIGNED NULL DEFAULT NULL,
                `qty_retur` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `harga_satuan_orig` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `subtotal_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `subtotal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `hpp_keluar_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                PRIMARY KEY (`id`),
                KEY `idx_acc_rbd_hdr` (`id_retur`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // Non-destructive upgrades: PPh 26 enum on acc_pembelian & NPWP/NITKU on ekspedisi
        $this->_runDdl("ALTER TABLE `acc_pembelian` MODIFY COLUMN `pph_jenis` ENUM('NONE','PPH23','PPH42','PPH26') NOT NULL DEFAULT 'NONE'");
        if ($this->_tableExistsDirect('ekspedisi')) {
            $this->_addColumnsIfMissing('ekspedisi', [
                'npwp_16'          => "VARCHAR(35) NULL DEFAULT NULL",
                'nitku_22'         => "VARCHAR(35) NULL DEFAULT NULL",
                'is_impor'         => "TINYINT(1) NOT NULL DEFAULT 0",
                'default_currency' => "VARCHAR(10) NOT NULL DEFAULT 'IDR'",
                'termin_hari'      => "INT(11) NOT NULL DEFAULT 30",
            ]);
        }

        $db->db_debug        = $origDebug;
        self::$tablesChecked = true;
        return true;
    }

    /* =========================================================================
       PURE STATIC CALCULATION HELPERS (UNIT-TESTABLE WITHOUT DB)
       ========================================================================= */

    /**
     * Compute Purchase Bill DPP, DPP Nilai Lain (11/12), PPN, PPh withholding & IDR values.
     */
    public static function calculateBillTotals(
        $subtotalOrig,
        $diskonHeaderOrig = 0.0,
        $biayaLainOrig = 0.0,
        $isKenaPpn = true,
        $isImpor = false,
        $gunakanDppNilaiLain = true,
        $tarifPpn = 12.0,
        $pphJenis = 'NONE',
        $pphTarif = 0.0,
        $kurs = 1.0,
        $pembilang = 11,
        $penyebut = 12,
        $modePajak = 'PPN_EXCLUDE',
        $dpPotongOrig = 0.0
    ) {
        $sub   = round(max(0.0, (float) $subtotalOrig), 2);
        $disc  = round(max(0.0, (float) $diskonHeaderOrig), 2);
        $biaya = round(max(0.0, (float) $biayaLainOrig), 2);
        $net   = round(max(0.0, $sub - $disc), 2);
        $dpOrig = round(max(0.0, (float) $dpPotongOrig), 2);
        $rate  = max(0.0, (float) $tarifPpn);
        $k     = max(0.000001, (float) $kurs);
        $mode  = strtoupper(trim((string) $modePajak));
        if (!in_array($mode, ['PPN_EXCLUDE', 'PPN_INCLUDE', 'NON_PPN'], true)) {
            $mode = $isKenaPpn ? 'PPN_EXCLUDE' : 'NON_PPN';
        }
        if ($mode === 'NON_PPN') {
            $isKenaPpn = false;
        }

        $dpp     = $net;
        $dppLain = 0.0;
        $ppnOrig = 0.0;
        if ($isKenaPpn && !$isImpor && $rate > 0 && $net > 0) {
            $ratio = ($gunakanDppNilaiLain && $penyebut > 0) ? ((float) $pembilang / (float) $penyebut) : 1.0;
            if ($mode === 'PPN_INCLUDE') {
                $effRate = ($rate / 100.0) * $ratio;
                $dpp     = round($net / (1.0 + $effRate), 2);
                $ppnOrig = round($net - $dpp, 2);
                $dppLain = round($dpp * $ratio, 2);
            } elseif ($gunakanDppNilaiLain && $penyebut > 0) {
                $dppLain = round($dpp * $ratio, 2);
                $ppnOrig = round($dppLain * ($rate / 100.0), 2);
            } else {
                $dppLain = $dpp;
                $ppnOrig = round($dpp * ($rate / 100.0), 2);
            }
        }

        $pphJ    = strtoupper(trim((string) $pphJenis));
        $pphRate = max(0.0, (float) $pphTarif);
        $pphOrig = 0.0;
        if (in_array($pphJ, ['PPH23', 'PPH42', 'PPH26'], true) && $pphRate > 0 && $dpp > 0) {
            $pphOrig = round($dpp * ($pphRate / 100.0), 2);
        }

        $grandOrig   = round($dpp + $ppnOrig + $biaya, 2);
        $hutangOrig  = round(max(0.0, $grandOrig - $pphOrig - $dpOrig), 2);

        $dppIdr      = round($dpp * $k, 2);
        $ppnIdr      = round($ppnOrig * $k, 2);
        $biayaIdr    = round($biaya * $k, 2);
        $pphIdr      = round($pphOrig * $k, 2);
        $dpIdr       = round($dpOrig * $k, 2);
        $grandIdr    = round($dppIdr + $ppnIdr + $biayaIdr, 2);
        $hutangIdr   = round(max(0.0, $grandIdr - $pphIdr - $dpIdr), 2);

        return [
            'subtotal_orig'       => $sub,
            'diskon_orig'         => $disc,
            'dpp_orig'            => $dpp,
            'dpp_nilai_lain_orig' => $dppLain,
            'ppn_orig'            => $ppnOrig,
            'biaya_lain_orig'     => $biaya,
            'dp_potong_orig'      => $dpOrig,
            'dp_potong_idr'       => $dpIdr,
            'grand_total_orig'    => $grandOrig,
            'pph_orig'            => $pphOrig,
            'hutang_bayar_orig'   => $hutangOrig,
            'dpp_idr'             => $dppIdr,
            'ppn_idr'             => $ppnIdr,
            'biaya_lain_idr'      => $biayaIdr,
            'grand_total_idr'     => $grandIdr,
            'pph_idr'             => $pphIdr,
            'hutang_bayar_idr'    => $hutangIdr,
            'mode_pajak'          => $mode,
        ];
    }

    /**
     * AP Settlement FX Gain/Loss calculation.
     * For AP: book_idr (at bill kurs) - paid_idr (at payment kurs).
     * Positive = FX Gain (paying LESS IDR than originally booked); Negative = FX Loss (paying MORE IDR).
     */
    public static function calculateApFxDiff($bayarOrig, $billKurs, $payKurs)
    {
        $amt     = round(max(0.0, (float) $bayarOrig), 2);
        $bookIdr = round($amt * (float) $billKurs, 2);
        $paidIdr = round($amt * (float) $payKurs, 2);
        $diff    = round($bookIdr - $paidIdr, 2);
        return [
            'book_idr'    => $bookIdr,
            'paid_idr'    => $paidIdr,
            'diff_idr'    => $diff,
            'fx_gain_idr' => $diff > 0 ? $diff : 0.0,
            'fx_loss_idr' => $diff < 0 ? abs($diff) : 0.0,
        ];
    }

    /**
     * Proportional Landed Cost allocation by FOB value or Qty with exact cent reconciliation.
     * $layers = [['id_stok_layer' => int, 'qty_masuk' => float, 'nilai_fob_idr' => float], ...]
     */
    public static function allocateLandedCostProportionally($totalLandedIdr, array $layers, $method = 'VALUE')
    {
        $total = round(max(0.0, (float) $totalLandedIdr), 2);
        $cnt   = count($layers);
        if ($cnt === 0) {
            return [];
        }

        $useQty = (strtoupper((string) $method) === 'QTY');
        $sumVal = 0.0;
        $sumQty = 0.0;
        foreach ($layers as $ly) {
            $sumVal += max(0.0, (float) ($ly['nilai_fob_idr'] ?? 0));
            $sumQty += max(0.0, (float) ($ly['qty_masuk'] ?? 0));
        }
        if (!$useQty && $sumVal <= 0.0001) {
            $useQty = true;
        }
        $denom = $useQty ? $sumQty : $sumVal;

        $allocations = [];
        $running     = 0.0;

        foreach ($layers as $idx => $ly) {
            $qty = max(0.0, (float) ($ly['qty_masuk'] ?? 0));
            $fob = max(0.0, (float) ($ly['nilai_fob_idr'] ?? 0));
            $weight = $denom > 0 ? (($useQty ? $qty : $fob) / $denom) : (1.0 / $cnt);

            if ($idx === $cnt - 1) {
                $alloc = round($total - $running, 2);
            } else {
                $alloc   = round($total * $weight, 2);
                $running = round($running + $alloc, 2);
            }
            $perUnit = $qty > 0 ? round($alloc / $qty, 4) : 0.0;

            $allocations[] = [
                'id_stok_layer'       => (int) ($ly['id_stok_layer'] ?? ($ly['id'] ?? 0)),
                'id_barang'           => (int) ($ly['id_barang'] ?? 0),
                'no_batch'            => $ly['no_batch'] ?? null,
                'qty_layer'           => round($qty, 4),
                'nilai_fob_idr'       => round($fob, 2),
                'rasio_alokasi'       => round($weight, 6),
                'alokasi_landed_idr'  => $alloc,
                'landed_per_unit_idr' => $perUnit,
            ];
        }

        return $allocations;
    }

    /* =========================================================================
       UNIFIED SUPPLIER MASTER & TAX EDIT
       ========================================================================= */

    public function getUnifiedSuppliers()
    {
        $list = [];
        if ($this->_tableExistsDirect('pemasok_utama')) {
            $rows = $this->db->select('id_pemasok, nama_pemasok, alamat_pemasok, contact, npwp_16, nitku_22, is_impor, default_currency, termin_hari')
                ->where('status', 1)
                ->order_by('nama_pemasok', 'ASC')
                ->get('pemasok_utama')->result();
            foreach ($rows as $r) {
                $list[] = (object) [
                    'key'              => 'PEMASOK_UTAMA:' . $r->id_pemasok,
                    'sumber_pemasok'   => 'PEMASOK_UTAMA',
                    'id_pemasok'       => (int) $r->id_pemasok,
                    'nama_pemasok'     => $r->nama_pemasok,
                    'label'            => $r->nama_pemasok . ' [Supplier Utama]',
                    'alamat'           => $r->alamat_pemasok,
                    'npwp_16'          => $r->npwp_16,
                    'nitku_22'         => $r->nitku_22,
                    'is_impor'         => (int) $r->is_impor,
                    'default_currency' => $r->default_currency ?: 'IDR',
                    'termin_hari'      => (int) ($r->termin_hari ?: 30),
                ];
            }
        }
        if ($this->_tableExistsDirect('acc_pemasok')) {
            $rows = $this->db->select('id, nama_pemasok, negara, alamat, kontak, npwp_16, nitku_22, is_impor, default_currency, termin_hari')
                ->where('status_data', 1)
                ->order_by('nama_pemasok', 'ASC')
                ->get('acc_pemasok')->result();
            foreach ($rows as $r) {
                $isImp = (int) $r->is_impor;
                if (!$isImp && !empty($r->negara) && stripos($r->negara, 'indonesia') === false) {
                    $isImp = 1;
                }
                $curr = $r->default_currency ?: ($isImp ? 'USD' : 'IDR');
                $list[] = (object) [
                    'key'              => 'ACC_PEMASOK:' . $r->id,
                    'sumber_pemasok'   => 'ACC_PEMASOK',
                    'id_pemasok'       => (int) $r->id,
                    'nama_pemasok'     => $r->nama_pemasok,
                    'label'            => $r->nama_pemasok . ($r->negara ? ' (' . $r->negara . ')' : '') . ' [Principal/Import]',
                    'alamat'           => $r->alamat,
                    'npwp_16'          => $r->npwp_16,
                    'nitku_22'         => $r->nitku_22,
                    'is_impor'         => $isImp,
                    'default_currency' => $curr,
                    'termin_hari'      => (int) ($r->termin_hari ?: 30),
                ];
            }
        }
        if ($this->_tableExistsDirect('ekspedisi')) {
            $hasEksNpwp = $this->_colExistsDirect('ekspedisi', 'npwp_16');
            $eksCols    = $hasEksNpwp
                ? 'id_ekspedisi, nama_ekspedisi, alamat_ekspedisi, contact, pph23, payment, npwp_16, nitku_22, is_impor, default_currency, termin_hari'
                : 'id_ekspedisi, nama_ekspedisi, alamat_ekspedisi, contact, pph23, payment';
            $rows = $this->db->select($eksCols)
                ->where('status', 1)
                ->order_by('nama_ekspedisi', 'ASC')
                ->get('ekspedisi')->result();
            foreach ($rows as $r) {
                $list[] = (object) [
                    'key'              => 'EKSPEDISI:' . $r->id_ekspedisi,
                    'sumber_pemasok'   => 'EKSPEDISI',
                    'id_pemasok'       => (int) $r->id_ekspedisi,
                    'nama_pemasok'     => $r->nama_ekspedisi,
                    'label'            => $r->nama_ekspedisi . ' [Ekspedisi/Forwarder]',
                    'alamat'           => $r->alamat_ekspedisi,
                    'npwp_16'          => $hasEksNpwp ? ($r->npwp_16 ?? null) : null,
                    'nitku_22'         => $hasEksNpwp ? ($r->nitku_22 ?? null) : null,
                    'is_impor'         => $hasEksNpwp ? (int) ($r->is_impor ?? 0) : 0,
                    'default_currency' => ($hasEksNpwp && !empty($r->default_currency)) ? $r->default_currency : 'IDR',
                    'termin_hari'      => ($hasEksNpwp && !empty($r->termin_hari)) ? (int) $r->termin_hari : 30,
                ];
            }
        }
        return $list;
    }

    public function updateSupplierTax($sumber, $id, array $data)
    {
        $s = strtoupper(trim((string) $sumber));
        $upd = [
            'npwp_16'          => trim((string) ($data['npwp_16'] ?? '')) ?: null,
            'nitku_22'         => trim((string) ($data['nitku_22'] ?? '')) ?: null,
            'is_impor'         => !empty($data['is_impor']) ? 1 : 0,
            'default_currency' => strtoupper(trim((string) ($data['default_currency'] ?? 'IDR'))) ?: 'IDR',
            'termin_hari'      => max(0, (int) ($data['termin_hari'] ?? 30)),
        ];
        if ($s === 'PEMASOK_UTAMA' && $this->_tableExistsDirect('pemasok_utama')) {
            $this->db->where('id_pemasok', (int) $id)->update('pemasok_utama', $upd);
            return true;
        }
        if ($s === 'ACC_PEMASOK' && $this->_tableExistsDirect('acc_pemasok')) {
            $this->db->where('id', (int) $id)->update('acc_pemasok', $upd);
            return true;
        }
        if ($s === 'EKSPEDISI' && $this->_tableExistsDirect('ekspedisi') && $this->_colExistsDirect('ekspedisi', 'npwp_16')) {
            $this->db->where('id_ekspedisi', (int) $id)->update('ekspedisi', $upd);
            return true;
        }
        return false;
    }

    /* =========================================================================
       OFFICE VYM PULL SOURCES (GRN, EKSPEDISI, TRACKING IMPORT)
       ========================================================================= */

    public function getUnbilledPenerimaanList()
    {
        if (!$this->_tableExistsDirect('penerimaan_barang')) {
            return [];
        }
        return $this->db->select('pb.id_penerimaan_barang, pb.no_terima, pb.no_po, pb.tgl_masuk, pb.id_pemasok, pb.id_gudang, pu.nama_pemasok, g.nama_gudang')
            ->from('penerimaan_barang pb')
            ->join('pemasok_utama pu', 'pu.id_pemasok = pb.id_pemasok', 'left')
            ->join('gudang g', 'g.id_gudang = pb.id_gudang', 'left')
            ->where('pb.status', 1)
            ->where('pb.id_gudang_asal IS NULL', null, false)
            ->where("NOT EXISTS (SELECT 1 FROM acc_pembelian ap WHERE ap.id_penerimaan_barang = pb.id_penerimaan_barang AND ap.status_posting != 'VOID')", null, false)
            ->order_by('pb.id_penerimaan_barang', 'DESC')
            ->limit(80)
            ->get()
            ->result();
    }

    public function getPenerimaanDetailForBill($idPenerimaan)
    {
        $pb = $this->db->select('pb.*, pu.nama_pemasok, pu.npwp_16, pu.is_impor, pu.default_currency, pu.termin_hari, g.nama_gudang')
            ->from('penerimaan_barang pb')
            ->join('pemasok_utama pu', 'pu.id_pemasok = pb.id_pemasok', 'left')
            ->join('gudang g', 'g.id_gudang = pb.id_gudang', 'left')
            ->where('pb.id_penerimaan_barang', (int) $idPenerimaan)
            ->get()
            ->row();
        if (!$pb) {
            return null;
        }
        $items = $this->db->select('db.id_detail_barang, db.id_barang, db.qty, db.no_batch, db.exp_date, db.harga_beli_orig, db.currency_code, db.kurs, db.unit_cost_idr, b.kode_barang, b.nama_barang, b.harga_beli_terakhir, b.avg_cost_idr, b.id_coa_persediaan, sb.nama_satuan')
            ->from('detail_barang db')
            ->join('barang b', 'b.id_barang = db.id_barang', 'left')
            ->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'left')
            ->where('db.id_penerimaan_barang', (int) $idPenerimaan)
            ->where('db.status', 1)
            ->get()
            ->result();
        return ['pb' => $pb, 'items' => $items];
    }

    public function getUnbilledTagihanEkspedisiList()
    {
        if (!$this->_tableExistsDirect('tagihan_ekspedisi')) {
            return [];
        }
        return $this->db->select('tg.id_tagihan, tg.no_invoice, tg.tanggal_invoice, tg.nilai_tagihan, tg.biaya_asuransi, tg.total_tagihan, tg.status_approval, tg.status_bayar, t.no_sj, t.id_ekspedisi, COALESCE(e.nama_ekspedisi, kd.ekspedisi) AS nama_ekspedisi, e.pph23')
            ->from('tagihan_ekspedisi tg')
            ->join('tracking_barang t', 't.id_tracking = tg.id_tracking', 'left')
            ->join('ekspedisi e', 'e.id_ekspedisi = t.id_ekspedisi', 'left')
            ->join('kirim_dokumen kd', 'kd.id = tg.id_kirim', 'left')
            ->where('tg.id_acc_pembelian IS NULL', null, false)
            ->where("(tg.status_bayar IS NULL OR LOWER(tg.status_bayar) NOT IN ('sudah_dibayar', 'lunas'))", null, false)
            ->order_by('tg.id_tagihan', 'DESC')
            ->limit(80)
            ->get()
            ->result();
    }

    public function getTagihanEkspedisiForBill($idTagihan)
    {
        $row = $this->db->select('tg.*, t.no_sj, t.id_ekspedisi, t.no_resi, COALESCE(e.nama_ekspedisi, kd.ekspedisi) AS nama_ekspedisi, e.pph23')
            ->from('tagihan_ekspedisi tg')
            ->join('tracking_barang t', 't.id_tracking = tg.id_tracking', 'left')
            ->join('ekspedisi e', 'e.id_ekspedisi = t.id_ekspedisi', 'left')
            ->join('kirim_dokumen kd', 'kd.id = tg.id_kirim', 'left')
            ->where('tg.id_tagihan', (int) $idTagihan)
            ->get()
            ->row();
        if (!$row) {
            return null;
        }
        $pphFlag = strtolower(trim((string) ($row->pph23 ?? '')));
        $hasPph23 = in_array($pphFlag, ['1', 'ya', 'yes', 'ada', 'pph23', 'potong'], true);
        $coaEkspedisi = $this->db->select('id')->where('kode_akun', '6-1003')->get('acc_coa')->row();

        $row->has_pph23          = $hasPph23;
        $row->coa_ekspedisi_id   = $coaEkspedisi ? (int) $coaEkspedisi->id : null;
        return $row;
    }

    public function getAvailablePoSupplierList()
    {
        if (!$this->_tableExistsDirect('purchase_order')) {
            return [];
        }
        $hasDetail = $this->_tableExistsDirect('purchase_order_detail');
        $supExpr   = $hasDetail
            ? "(SELECT ff.supplier FROM purchase_order_detail ff WHERE ff.id_po = po.id LIMIT 1)"
            : "''";
        return $this->db->select("po.id, po.kode_po, po.no_po, po.tanggal, po.status, {$supExpr} AS supplier_nama", false)
            ->from('purchase_order po')
            ->where('po.status !=', 5)
            ->order_by('po.id', 'DESC')
            ->limit(80)
            ->get()
            ->result();
    }

    public function getPoSupplierDetailForBill($idPo)
    {
        if (!$this->_tableExistsDirect('purchase_order')) {
            return null;
        }
        $po = $this->db->where('id', (int) $idPo)->get('purchase_order')->row();
        if (!$po) {
            return null;
        }
        $rawLines = $this->_tableExistsDirect('purchase_order_detail')
            ? $this->db->where('id_po', (int) $idPo)->get('purchase_order_detail')->result()
            : [];
        $supplierNama = '';
        $lines = [];
        foreach ($rawLines as $rl) {
            if ($supplierNama === '' && !empty($rl->supplier)) {
                $supplierNama = (string) $rl->supplier;
            }
            $nama = (string) ($rl->nama_barang ?? $rl->nama_item ?? $rl->item ?? $rl->deskripsi ?? 'Item PO');
            $qty  = (float) ($rl->qty ?? $rl->jumlah ?? $rl->kuantitas ?? 1);
            $hrg  = Md_acc_core::parseMoney($rl->harga ?? $rl->harga_satuan ?? $rl->price ?? 0);
            $sat  = (string) ($rl->satuan ?? $rl->unit ?? 'Unit');
            $lines[] = [
                'tipe_baris'        => !empty($rl->id_barang) ? 'BARANG' : 'BEBAN',
                'id_barang'         => (int) ($rl->id_barang ?? 0),
                'nama_item'         => $nama,
                'qty'               => $qty > 0 ? $qty : 1,
                'satuan'            => $sat,
                'harga_satuan_orig' => $hrg,
                'update_stok'       => 0,
            ];
        }
        return [
            'po'            => $po,
            'supplier_nama' => $supplierNama,
            'lines'         => $lines,
        ];
    }

    public function getTrackingImportList()
    {
        if (!$this->_tableExistsDirect('tracking_import')) {
            return [];
        }
        return $this->db->select('id_import, kode_import, no_po_manufacture, nama_manufacture, negara_asal, nama_forwarder, no_bl_awb, no_pib, nominal_pajak_import, id_gudang_tujuan, nama_gudang_tujuan, current_stage, created_at')
            ->from('tracking_import')
            ->where('stat', 1)
            ->order_by('id_import', 'DESC')
            ->limit(80)
            ->get()
            ->result();
    }

    public function getTrackingImportDetailForLanded($idImport)
    {
        $imp = $this->db->where('id_import', (int) $idImport)->get('tracking_import')->row();
        if (!$imp) {
            return null;
        }

        $beaMasuk  = 0.0;
        $ppnImpor  = 0.0;
        $pphImpor  = 0.0;
        $totalPajak = (float) ($imp->nominal_pajak_import ?? 0);

        if ($this->_tableExistsDirect('tracking_import_steps')) {
            $st10 = $this->db->where('id_import', (int) $idImport)->where('stage', 10)->get('tracking_import_steps')->row();
            if ($st10 && !empty($st10->data_json)) {
                $dj = json_decode($st10->data_json, true);
                if (is_array($dj)) {
                    $beaMasuk   = (float) ($dj['bea_masuk'] ?? 0);
                    $ppnImpor   = (float) ($dj['ppn_impor'] ?? 0);
                    $pphImpor   = (float) ($dj['pph_impor'] ?? 0);
                    if (!empty($dj['nominal_pajak_import'])) {
                        $totalPajak = (float) $dj['nominal_pajak_import'];
                    }
                }
            }
        }

        return [
            'import'     => $imp,
            'bea_masuk'  => round($beaMasuk, 2),
            'ppn_impor'  => round($ppnImpor, 2),
            'pph_impor'  => round($pphImpor, 2),
            'total_pajak'=> round($totalPajak, 2),
        ];
    }

    public function getRecentPenerimaanForLanded()
    {
        if (!$this->_tableExistsDirect('penerimaan_barang')) {
            return [];
        }
        return $this->db->select('pb.id_penerimaan_barang, pb.no_terima, pb.no_po, pb.tgl_masuk, pu.nama_pemasok, g.nama_gudang')
            ->from('penerimaan_barang pb')
            ->join('pemasok_utama pu', 'pu.id_pemasok = pb.id_pemasok', 'left')
            ->join('gudang g', 'g.id_gudang = pb.id_gudang', 'left')
            ->where('pb.status', 1)
            ->where('pb.id_gudang_asal IS NULL', null, false)
            ->order_by('pb.id_penerimaan_barang', 'DESC')
            ->limit(80)
            ->get()
            ->result();
    }

    public function getStockLayersByPenerimaan($idPenerimaan)
    {
        return $this->db->select('l.id AS id_stok_layer, l.id_barang, l.id_gudang, l.no_batch, l.qty_masuk, l.qty_sisa, l.unit_cost_idr, l.landed_cost_idr, l.total_unit_cost_idr, ROUND(l.qty_masuk * l.unit_cost_idr, 2) AS nilai_fob_idr, b.kode_barang, b.nama_barang, g.nama_gudang')
            ->from('acc_stok_layer l')
            ->join('barang b', 'b.id_barang = l.id_barang', 'left')
            ->join('gudang g', 'g.id_gudang = l.id_gudang', 'left')
            ->where('l.sumber_modul', 'PENERIMAAN_BARANG')
            ->where('l.sumber_id', (int) $idPenerimaan)
            ->order_by('l.id', 'ASC')
            ->get()
            ->result();
    }

    /* =========================================================================
       FAKTUR PEMBELIAN (AP BILL) CRUD, POST & VOID
       ========================================================================= */

    public function getBillList($filters = [])
    {
        $this->db->select('ap.*, jh.no_jurnal')
            ->from('acc_pembelian ap')
            ->join('acc_jurnal_header jh', 'jh.id = ap.id_jurnal', 'left');
        if (!empty($filters['tgl_dari'])) {
            $this->db->where('ap.tgl_bill >=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $this->db->where('ap.tgl_bill <=', $filters['tgl_sampai']);
        }
        if (!empty($filters['status_posting'])) {
            $this->db->where('ap.status_posting', strtoupper($filters['status_posting']));
        }
        if (!empty($filters['status_bayar'])) {
            $this->db->where('ap.status_bayar', strtoupper($filters['status_bayar']));
        }
        if (!empty($filters['keyword'])) {
            $kw = trim($filters['keyword']);
            $this->db->group_start()
                ->like('ap.no_bill', $kw)
                ->or_like('ap.no_faktur_supplier', $kw)
                ->or_like('ap.nama_pemasok', $kw)
                ->group_end();
        }
        return $this->db->order_by('ap.tgl_bill', 'DESC')->order_by('ap.id', 'DESC')->limit(250)->get()->result();
    }

    public function getBillStats($filters = [])
    {
        $rows = $this->getBillList($filters);
        $st = ['total_cnt' => count($rows), 'posted_cnt' => 0, 'unpaid_cnt' => 0, 'sum_total_idr' => 0.0, 'sum_sisa_idr' => 0.0];
        foreach ($rows as $r) {
            if ($r->status_posting === 'POSTED') {
                $st['posted_cnt']++;
                $st['sum_total_idr'] = round($st['sum_total_idr'] + (float) $r->hutang_bayar_idr, 2);
                $st['sum_sisa_idr']  = round($st['sum_sisa_idr'] + ((float) $r->sisa_hutang_orig * (float) ($r->kurs ?: 1)), 2);
                if (in_array($r->status_bayar, ['UNPAID', 'PARTIAL'], true)) {
                    $st['unpaid_cnt']++;
                }
            }
        }
        return $st;
    }

    public function getBillFull($id)
    {
        $hdr = $this->db->select('ap.*, jh.no_jurnal, pb.no_terima, tg.no_invoice AS no_tagihan_ekspedisi')
            ->from('acc_pembelian ap')
            ->join('acc_jurnal_header jh', 'jh.id = ap.id_jurnal', 'left')
            ->join('penerimaan_barang pb', 'pb.id_penerimaan_barang = ap.id_penerimaan_barang', 'left')
            ->join('tagihan_ekspedisi tg', 'tg.id_tagihan = ap.id_tagihan_ekspedisi', 'left')
            ->where('ap.id', (int) $id)
            ->get()
            ->row();
        if (!$hdr) {
            return null;
        }
        $hdr->lines = $this->db->select('d.*, b.kode_barang, c.kode_akun, c.nama_akun')
            ->from('acc_pembelian_detail d')
            ->join('barang b', 'b.id_barang = d.id_barang', 'left')
            ->join('acc_coa c', 'c.id = d.id_coa', 'left')
            ->where('d.id_pembelian', (int) $id)
            ->order_by('d.line_no', 'ASC')
            ->get()
            ->result();
        return $hdr;
    }

    private function _resolveApCoaId($sumberPemasok, $isImpor, $currency, $accEngine)
    {
        if ($isImpor || strtoupper((string) $currency) !== 'IDR') {
            $c = $this->db->select('id')->where('kode_akun', '2-1102')->where('is_active', 1)->get('acc_coa')->row();
            if ($c) {
                return (int) $c->id;
            }
        }
        if ($sumberPemasok === 'EKSPEDISI') {
            $c = $this->db->select('id')->where('kode_akun', '2-1103')->where('is_active', 1)->get('acc_coa')->row();
            if ($c) {
                return (int) $c->id;
            }
        }
        return (int) $accEngine->getDefaultCoaId('coa_hutang_usaha');
    }

    public function saveBill(array $h, array $items, $postNow, $userId, $accEngine, $invVal)
    {
        $idEdit           = (int) ($h['id'] ?? 0);
        $existing         = null;
        $isRevisingPosted = false;
        $billLayers       = [];
        if ($idEdit > 0) {
            $existing = $this->getBillFull($idEdit);
            if (!$existing) {
                return ['ok' => false, 'error' => 'Faktur pembelian tidak ditemukan.'];
            }
            if ($existing->status_posting === 'VOID') {
                return ['ok' => false, 'error' => 'Faktur pembelian berstatus VOID tidak dapat diubah.'];
            }
            if ($existing->status_posting === 'POSTED') {
                if ((float) $existing->total_terbayar_orig > 0.01 || (float) $existing->total_retur_orig > 0.01) {
                    return ['ok' => false, 'error' => 'Faktur pembelian sudah memiliki pembayaran atau retur aktif. Void pembayaran/retur terlebih dahulu sebelum revisi.'];
                }
                if ($this->_tableExistsDirect('acc_uang_muka_alokasi')) {
                    $hasDp = $this->db->where('tipe_dokumen', 'PEMBELIAN')->where('id_dokumen', $idEdit)->where('status', 'POSTED')->count_all_results('acc_uang_muka_alokasi');
                    if ($hasDp > 0) {
                        return ['ok' => false, 'error' => 'Faktur pembelian sudah memiliki alokasi Uang Muka aktif. Batalkan alokasi DP terlebih dahulu.'];
                    }
                }
                if ($this->_tableExistsDirect('acc_stok_layer')) {
                    $billLayers = $this->db->where('sumber_modul', 'PEMBELIAN')->where('sumber_id', $idEdit)->get('acc_stok_layer')->result();
                    foreach ($billLayers as $bl) {
                        if ((float) $bl->qty_sisa + 0.0001 < (float) $bl->qty_masuk) {
                            return ['ok' => false, 'error' => 'Sebagian stok dari faktur pembelian ini sudah keluar/terjual sehingga tidak dapat direvisi langsung. Gunakan Retur Pembelian atau Penyesuaian Stok.'];
                        }
                    }
                }
                $oldPeriod = $accEngine->assertPeriodOpen($existing->tgl_bill);
                if (!$oldPeriod['ok']) {
                    return $oldPeriod;
                }
                $isRevisingPosted = true;
            }
        }

        $tgl   = !empty($h['tgl_bill']) ? date('Y-m-d', strtotime($h['tgl_bill'])) : date('Y-m-d');
        $jth   = !empty($h['tgl_jatuh_tempo']) ? date('Y-m-d', strtotime($h['tgl_jatuh_tempo'])) : date('Y-m-d', strtotime($tgl . ' +30 days'));
        $curr  = strtoupper(trim((string) ($h['currency_code'] ?? 'IDR'))) ?: 'IDR';
        $kurs  = max(0.000001, (float) ($h['kurs'] ?? ($curr === 'IDR' ? 1.0 : $accEngine->getKurs($curr, $tgl))));
        $isImp = !empty($h['is_impor']) ? 1 : 0;

        $setting  = $accEngine->getSetting();
        $useLain  = !empty($h['gunakan_dpp_nilai_lain']) ? 1 : 0;
        $kenaPpn  = !empty($h['is_kena_ppn']) ? 1 : 0;
        $tarifPpn = isset($h['tarif_ppn']) ? (float) $h['tarif_ppn'] : ($setting ? (float) $setting->tarif_ppn : 12.0);
        $pphJenis = strtoupper(trim((string) ($h['pph_jenis'] ?? 'NONE')));
        $pphTarif = max(0.0, (float) ($h['pph_tarif'] ?? 0));

        $cleanLines = [];
        $subOrig    = 0.0;
        $invCoaDef  = $accEngine->getDefaultCoaId('coa_persediaan');

        foreach ($items as $idx => $it) {
            $tipe   = strtoupper(trim((string) ($it['tipe_baris'] ?? 'BARANG'))) === 'BEBAN' ? 'BEBAN' : 'BARANG';
            $idBrg  = (int) ($it['id_barang'] ?? 0);
            $namaIt = trim((string) ($it['nama_item'] ?? ''));
            $qty    = round(max(0, (float) ($it['qty'] ?? 0)), 4);
            $harga  = round(max(0, (float) ($it['harga_satuan_orig'] ?? 0)), 4);
            $disc   = round(max(0, (float) ($it['diskon_orig'] ?? 0)), 2);
            $idCoa  = (int) ($it['id_coa'] ?? 0);

            if ($qty <= 0 || ($idBrg <= 0 && $namaIt === '')) {
                continue;
            }
            if ($tipe === 'BARANG' && $idBrg > 0) {
                $brg = $this->db->select('b.nama_barang, b.id_coa_persediaan, sb.nama_satuan')
                    ->from('barang b')
                    ->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'left')
                    ->where('b.id_barang', $idBrg)->get()->row();
                if ($brg) {
                    if ($namaIt === '') {
                        $namaIt = $brg->nama_barang;
                    }
                    if ($idCoa <= 0) {
                        $idCoa = !empty($brg->id_coa_persediaan) ? (int) $brg->id_coa_persediaan : (int) $invCoaDef;
                    }
                    if (empty($it['satuan'])) {
                        $it['satuan'] = $brg->nama_satuan;
                    }
                }
            }
            if ($idCoa <= 0) {
                $idCoa = $tipe === 'BARANG' ? (int) $invCoaDef : 0;
            }

            $lineSub  = round(max(0.0, ($qty * $harga) - $disc), 2);
            $subOrig  = round($subOrig + $lineSub, 2);

            $cleanLines[] = [
                'line_no'           => count($cleanLines) + 1,
                'tipe_baris'        => $tipe,
                'id_barang'         => $idBrg > 0 ? $idBrg : null,
                'id_detail_barang'  => !empty($it['id_detail_barang']) ? (int) $it['id_detail_barang'] : null,
                'nama_item'         => $namaIt ?: 'Item Pembelian',
                'no_batch'          => trim((string) ($it['no_batch'] ?? '')) ?: null,
                'exp_date'          => !empty($it['exp_date']) && $it['exp_date'] !== '0000-00-00' ? $it['exp_date'] : null,
                'id_coa'            => $idCoa ?: null,
                'qty'               => $qty,
                'satuan'            => trim((string) ($it['satuan'] ?? '')) ?: null,
                'harga_satuan_orig' => $harga,
                'diskon_orig'       => $disc,
                'subtotal_orig'     => $lineSub,
                'subtotal_idr'      => round($lineSub * $kurs, 2),
                'update_stok'       => ($tipe === 'BARANG' && !empty($it['update_stok'])) ? 1 : 0,
                'keterangan'        => trim((string) ($it['keterangan'] ?? '')) ?: null,
            ];
        }

        if (empty($cleanLines)) {
            return ['ok' => false, 'error' => 'Minimal 1 baris barang atau beban wajib diisi dengan Qty > 0.'];
        }

        $jenisFaktur = strtoupper(trim((string) ($h['jenis_faktur'] ?? 'REGULER')));
        if (!in_array($jenisFaktur, ['REGULER', 'FAKTUR_DIMUKA', 'PROFORMA'], true)) {
            $jenisFaktur = 'REGULER';
        }
        $modePajak = strtoupper(trim((string) ($h['mode_pajak'] ?? ($kenaPpn === 1 ? 'PPN_EXCLUDE' : 'NON_PPN'))));
        if (!in_array($modePajak, ['PPN_EXCLUDE', 'PPN_INCLUDE', 'NON_PPN'], true)) {
            $modePajak = $kenaPpn === 1 ? 'PPN_EXCLUDE' : 'NON_PPN';
        }
        if ($modePajak === 'NON_PPN') {
            $kenaPpn = 0;
        }
        $dpPotongOrig = round(max(0.0, (float) ($h['dp_potong_orig'] ?? 0)), 2);
        if ($jenisFaktur === 'PROFORMA') {
            $postNow = false;
        }

        $calc = self::calculateBillTotals(
            $subOrig,
            (float) ($h['diskon_orig'] ?? 0),
            (float) ($h['biaya_lain_orig'] ?? 0),
            $kenaPpn === 1,
            $isImp === 1,
            $useLain === 1,
            $tarifPpn,
            $pphJenis,
            $pphTarif,
            $kurs,
            $setting ? (int) $setting->pembilang_dpp_nilai_lain : 11,
            $setting ? (int) $setting->penyebut_dpp_nilai_lain : 12,
            $modePajak,
            $dpPotongOrig
        );

        $sumberPem = strtoupper(trim((string) ($h['sumber_pemasok'] ?? 'PEMASOK_UTAMA')));
        $idPem     = (int) ($h['id_pemasok'] ?? 0);
        $idCoaHut  = $this->_resolveApCoaId($sumberPem, $isImp === 1, $curr, $accEngine);

        $this->db->trans_begin();

        if ($isRevisingPosted && $existing) {
            if (!empty($existing->id_jurnal)) {
                $vOld = $accEngine->voidJournal((int) $existing->id_jurnal, 'Revisi Faktur Pembelian ' . $existing->no_bill, $existing->tgl_bill, false);
                if (!$vOld['ok']) {
                    $this->db->trans_rollback();
                    return $vOld;
                }
            }
            $revTouchedItems = [];
            foreach ($billLayers as $bl) {
                if ((float) $bl->qty_sisa > 0) {
                    $this->db->where('id', (int) $bl->id)->update('acc_stok_layer', [
                        'qty_sisa'   => 0,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                    $revTouchedItems[(int) $bl->id_barang] = true;
                    if ($this->_tableExistsDirect('acc_kartu_stok')) {
                        $posAfter = $this->db->select('COALESCE(SUM(qty_sisa), 0) AS q, COALESCE(SUM(qty_sisa * total_unit_cost_idr), 0) AS v')
                            ->where('id_barang', (int) $bl->id_barang)->where('id_gudang', (int) $bl->id_gudang)->where('qty_sisa >', 0)
                            ->get('acc_stok_layer')->row();
                        $sq = $posAfter ? round((float) $posAfter->q, 4) : 0.0;
                        $sv = $posAfter ? round((float) $posAfter->v, 2) : 0.0;
                        $this->db->insert('acc_kartu_stok', [
                            'tgl_transaksi'    => $existing->tgl_bill,
                            'id_barang'        => (int) $bl->id_barang,
                            'id_gudang'        => (int) $bl->id_gudang,
                            'id_detail_barang' => $bl->id_detail_barang,
                            'no_batch'         => $bl->no_batch,
                            'jenis_mutasi'     => 'ADJ_OUT',
                            'sumber_modul'     => 'REVISI_PEMBELIAN',
                            'sumber_id'        => (int) $existing->id,
                            'sumber_no'        => $existing->no_bill,
                            'metode_hpp'       => 'FIFO',
                            'qty_masuk'        => 0,
                            'qty_keluar'       => (float) $bl->qty_sisa,
                            'unit_cost_idr'    => (float) $bl->total_unit_cost_idr,
                            'nilai_mutasi_idr' => round((float) $bl->qty_sisa * (float) $bl->total_unit_cost_idr, 2),
                            'saldo_qty'        => $sq,
                            'saldo_nilai_idr'  => $sv,
                            'avg_cost_after'   => $sq > 0 ? round($sv / $sq, 4) : 0,
                            'keterangan'       => 'Revisi Faktur Pembelian ' . $existing->no_bill,
                            'created_by'       => $userId,
                            'created_at'       => date('Y-m-d H:i:s'),
                        ]);
                    }
                }
            }
            foreach (array_keys($revTouchedItems) as $rbid) {
                $pos = $this->db->select('COALESCE(SUM(qty_sisa), 0) AS q, COALESCE(SUM(qty_sisa * total_unit_cost_idr), 0) AS v')
                    ->where('id_barang', $rbid)->where('qty_sisa >', 0)->get('acc_stok_layer')->row();
                $this->db->where('id_barang', $rbid)->update('barang', [
                    'avg_cost_idr' => ($pos && (float) $pos->q > 0) ? round((float) $pos->v / (float) $pos->q, 4) : 0,
                ]);
            }
            if (!empty($existing->id_tagihan_ekspedisi) && $this->_tableExistsDirect('tagihan_ekspedisi')) {
                $this->db->where('id_tagihan', (int) $existing->id_tagihan_ekspedisi)->update('tagihan_ekspedisi', ['id_acc_pembelian' => null]);
            }
            if ($this->_tableExistsDirect('acc_faktur_pajak')) {
                $this->db->where('arah', 'MASUKAN')->where('sumber_modul', 'PEMBELIAN')->where('sumber_id', (int) $existing->id)
                    ->update('acc_faktur_pajak', ['status_coretax' => 'CANCELLED', 'updated_at' => date('Y-m-d H:i:s')]);
            }
        }

        $prefix = ($setting && !empty($setting->prefix_pembelian)) ? $setting->prefix_pembelian : 'PB/VYM';
        $noBill = !empty($h['no_bill'])
            ? trim((string) $h['no_bill'])
            : ($idEdit > 0 ? $existing->no_bill : $accEngine->generateNoDokumen('PEMBELIAN', $prefix, $tgl));
        $now    = date('Y-m-d H:i:s');

        $hdrPayload = [
            'no_bill'                => $noBill,
            'jenis_faktur'           => $jenisFaktur,
            'mode_pajak'             => $modePajak,
            'id_po_supplier'         => !empty($h['id_po_supplier']) ? (int) $h['id_po_supplier'] : null,
            'id_faktur_induk'        => !empty($h['id_faktur_induk']) ? (int) $h['id_faktur_induk'] : null,
            'dp_potong_orig'         => $calc['dp_potong_orig'],
            'dp_potong_idr'          => $calc['dp_potong_idr'],
            'no_faktur_supplier'     => trim((string) ($h['no_faktur_supplier'] ?? '')) ?: null,
            'no_faktur_pajak'        => trim((string) ($h['no_faktur_pajak'] ?? '')) ?: null,
            'tgl_bill'               => $tgl,
            'tgl_jatuh_tempo'        => $jth,
            'sumber_pemasok'         => $sumberPem,
            'id_pemasok'             => $idPem,
            'nama_pemasok'           => trim((string) ($h['nama_pemasok'] ?? 'Pemasok')),
            'npwp_pemasok'           => trim((string) ($h['npwp_pemasok'] ?? '')) ?: null,
            'is_impor'               => $isImp,
            'id_penerimaan_barang'   => !empty($h['id_penerimaan_barang']) ? (int) $h['id_penerimaan_barang'] : null,
            'id_tagihan_ekspedisi'   => !empty($h['id_tagihan_ekspedisi']) ? (int) $h['id_tagihan_ekspedisi'] : null,
            'id_import'              => !empty($h['id_import']) ? (int) $h['id_import'] : null,
            'id_gudang'              => !empty($h['id_gudang']) ? (int) $h['id_gudang'] : null,
            'currency_code'          => $curr,
            'kurs'                   => $kurs,
            'is_kena_ppn'            => $kenaPpn,
            'gunakan_dpp_nilai_lain' => $useLain,
            'tarif_ppn'              => $tarifPpn,
            'pph_jenis'              => in_array($pphJenis, ['NONE', 'PPH23', 'PPH42', 'PPH26'], true) ? $pphJenis : 'NONE',
            'pph_tarif'              => $pphTarif,
            'subtotal_orig'          => $calc['subtotal_orig'],
            'diskon_orig'            => $calc['diskon_orig'],
            'dpp_orig'               => $calc['dpp_orig'],
            'dpp_nilai_lain_orig'    => $calc['dpp_nilai_lain_orig'],
            'ppn_orig'               => $calc['ppn_orig'],
            'biaya_lain_orig'        => $calc['biaya_lain_orig'],
            'grand_total_orig'       => $calc['grand_total_orig'],
            'pph_orig'               => $calc['pph_orig'],
            'hutang_bayar_orig'      => $calc['hutang_bayar_orig'],
            'total_terbayar_orig'    => 0,
            'total_retur_orig'       => 0,
            'sisa_hutang_orig'       => $calc['hutang_bayar_orig'],
            'dpp_idr'                => $calc['dpp_idr'],
            'ppn_idr'                => $calc['ppn_idr'],
            'biaya_lain_idr'         => $calc['biaya_lain_idr'],
            'grand_total_idr'        => $calc['grand_total_idr'],
            'pph_idr'                => $calc['pph_idr'],
            'hutang_bayar_idr'       => $calc['hutang_bayar_idr'],
            'sisa_hutang_idr'        => $calc['hutang_bayar_idr'],
            'id_coa_hutang'          => $idCoaHut,
            'status_posting'         => 'DRAFT',
            'status_bayar'           => 'UNPAID',
            'catatan'                => trim((string) ($h['catatan'] ?? '')) ?: null,
            'updated_at'             => $now,
        ];
        if ($this->db->field_exists('id_divisi', 'acc_pembelian')) {
            $hdrPayload['id_divisi'] = !empty($h['id_divisi']) ? (int) $h['id_divisi'] : null;
        }

        if ($idEdit > 0) {
            if ($isRevisingPosted) {
                $hdrPayload['id_jurnal'] = null;
            }
            $this->db->where('id', $idEdit)->update('acc_pembelian', $hdrPayload);
            $this->db->where('id_pembelian', $idEdit)->delete('acc_pembelian_detail');
            $idBill = $idEdit;
        } else {
            $hdrPayload['created_by'] = $userId;
            $hdrPayload['created_at'] = $now;
            $this->db->insert('acc_pembelian', $hdrPayload);
            $idBill = (int) $this->db->insert_id();
        }

        foreach ($cleanLines as &$cl) {
            $cl['id_pembelian'] = $idBill;
        }
        $this->db->insert_batch('acc_pembelian_detail', $cleanLines);

        if ($postNow) {
            $postRes = $this->postBill($idBill, $userId, $accEngine, $invVal, false);
            if (!$postRes['ok']) {
                $this->db->trans_rollback();
                return $postRes;
            }
            if ($this->db->trans_status() === false) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'Gagal memposting faktur pembelian.'];
            }
            $this->db->trans_commit();
            $postRes['revised'] = $isRevisingPosted;
            return $postRes;
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan faktur pembelian.'];
        }
        $this->db->trans_commit();

        return ['ok' => true, 'id' => $idBill, 'no_bill' => $noBill, 'status' => 'DRAFT', 'revised' => $isRevisingPosted];
    }

    public function postBill($idBill, $userId, $accEngine, $invVal, $useTx = true)
    {
        $bill = $this->getBillFull($idBill);
        if (!$bill) {
            return ['ok' => false, 'error' => 'Faktur pembelian tidak ditemukan.'];
        }
        if ($bill->status_posting === 'POSTED') {
            return ['ok' => false, 'error' => 'Faktur pembelian sudah berstatus POSTED.'];
        }
        if ($bill->status_posting === 'VOID') {
            return ['ok' => false, 'error' => 'Faktur pembelian sudah berstatus VOID.'];
        }
        $jenisFaktur = strtoupper((string) ($bill->jenis_faktur ?? 'REGULER'));
        if ($jenisFaktur === 'PROFORMA') {
            return ['ok' => false, 'error' => 'Proforma Pembelian bersifat non-jurnal dan tidak diposting ke Buku Besar.'];
        }

        $periodCheck = $accEngine->assertPeriodOpen($bill->tgl_bill);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        if ($useTx) {
            $this->db->trans_begin();
        }

        $kurs       = max(0.000001, (float) $bill->kurs);
        $ratioDisc  = ((float) $bill->subtotal_orig > 0)
            ? ((float) $bill->dpp_orig / (float) $bill->subtotal_orig)
            : 1.0;

        $jLines     = [];
        $coaGrn     = $accEngine->getDefaultCoaId('coa_hutang_belum_ditagih');
        $coaPpnIn   = $accEngine->getDefaultCoaId('coa_ppn_masukan');
        $coaSelisih = $this->db->select('id')->where('kode_akun', '5-1002')->get('acc_coa')->row();
        $coaSelId   = $coaSelisih ? (int) $coaSelisih->id : (int) $accEngine->getDefaultCoaId('coa_selisih_stok');
        $coaHutang  = (int) ($bill->id_coa_hutang ?: $accEngine->getDefaultCoaId('coa_hutang_usaha'));
        $coaUmBeli  = $accEngine->getDefaultCoaId('coa_uang_muka_pembelian');
        if (!$coaUmBeli) {
            // Exact lookup for 1-1505 / Uang Muka Pembelian — NEVER LIKE '1-15%' which matches 1-1501 PPN Masukan!
            $umRow = $this->db->where('is_header', 0)->where('is_active', 1)
                ->group_start()->where('kode_akun', '1-1505')->or_like('nama_akun', 'Uang Muka Pembelian')->group_end()
                ->order_by('kode_akun', 'ASC')->limit(1)->get('acc_coa')->row();
            $coaUmBeli = $umRow ? (int) $umRow->id : (int) $accEngine->getDefaultCoaId('coa_persediaan');
        }

        if ($jenisFaktur === 'FAKTUR_DIMUKA') {
            if ((float) $bill->dpp_idr > 0) {
                $jLines[] = [
                    'id_coa'        => $coaUmBeli,
                    'debit_idr'     => (float) $bill->dpp_idr,
                    'kredit_idr'    => 0,
                    'tipe_kontak'   => 'SUPPLIER',
                    'id_kontak'     => (int) $bill->id_pemasok,
                    'keterangan'    => 'Uang Muka Pembelian ' . $bill->no_bill . ' (' . $bill->nama_pemasok . ')',
                ];
            }
        } else {
        // Determine if GRN already accrued inventory & 2-1109 (via auto Inventory_valuation OR Acc_pembelian_siklus::postGrnJurnal)
        $accruedByItem = [];
        $totAccrued    = 0.0;
        if (!empty($bill->id_penerimaan_barang)) {
            $ksRows = $this->db->select('id_barang, id_detail_barang, nilai_mutasi_idr, id_jurnal')
                ->where('sumber_modul', 'PENERIMAAN_BARANG')
                ->where('sumber_id', (int) $bill->id_penerimaan_barang)
                ->get('acc_kartu_stok')->result();
            foreach ($ksRows as $ks) {
                if (!empty($ks->id_jurnal)) {
                    $totAccrued = round($totAccrued + (float) $ks->nilai_mutasi_idr, 2);
                    $accruedByItem[(int) $ks->id_detail_barang] = round(($accruedByItem[(int) $ks->id_detail_barang] ?? 0) + (float) $ks->nilai_mutasi_idr, 2);
                }
            }
            if ($totAccrued <= 0 && $this->_tableExistsDirect('acc_grn_jurnal')) {
                $gj = $this->db->where('id_penerimaan_barang', (int) $bill->id_penerimaan_barang)
                    ->where('status', 'POSTED')->get('acc_grn_jurnal')->row();
                if ($gj && (float) $gj->total_nilai_idr > 0) {
                    $totAccrued = round((float) $gj->total_nilai_idr, 2);
                    $sumBillGrn = 0.0;
                    $grnLineKeys = [];
                    foreach ($bill->lines as $bln) {
                        if ($bln->tipe_baris === 'BARANG' && !empty($bln->id_detail_barang)) {
                            $w = round((float) $bln->subtotal_orig * $ratioDisc * $kurs, 2);
                            $grnLineKeys[(int) $bln->id_detail_barang] = $w;
                            $sumBillGrn = round($sumBillGrn + $w, 2);
                        }
                    }
                    $remAcc = $totAccrued;
                    $idxKey = 0;
                    $cntKey = count($grnLineKeys);
                    foreach ($grnLineKeys as $dbId => $w) {
                        $idxKey++;
                        $share = ($idxKey === $cntKey || $sumBillGrn <= 0) ? $remAcc : round($totAccrued * ($w / $sumBillGrn), 2);
                        $accruedByItem[$dbId] = $share;
                        $remAcc = round($remAcc - $share, 2);
                    }
                }
            }
        }

        $totalGrnReversed = 0.0;
        $recalcAvgBarangIds = [];
        foreach ($bill->lines as $ln) {
            $lineDppOrig = round((float) $ln->subtotal_orig * $ratioDisc, 2);
            $lineDppIdr  = round($lineDppOrig * $kurs, 2);
            $unitCostIdr = (float) $ln->qty > 0 ? round($lineDppIdr / (float) $ln->qty, 4) : 0.0;
            $unitOrig    = (float) $ln->qty > 0 ? round($lineDppOrig / (float) $ln->qty, 4) : 0.0;

            if ($ln->tipe_baris === 'BARANG' && !empty($ln->id_barang)) {
                $invCoa = (int) ($ln->id_coa ?: $invVal->getItemInventoryCoaId((int) $ln->id_barang));

                if (!empty($bill->id_penerimaan_barang) && !empty($ln->id_detail_barang)) {
                    // Reconcile existing layer created at GRN with actual bill unit cost
                    $layer = $this->db->where('id_detail_barang', (int) $ln->id_detail_barang)->get('acc_stok_layer')->row();
                    if ($layer) {
                        $newTotU = round($unitCostIdr + (float) $layer->landed_cost_idr, 4);
                        $this->db->where('id', (int) $layer->id)->update('acc_stok_layer', [
                            'currency_code'       => $bill->currency_code,
                            'kurs'                => $kurs,
                            'harga_beli_orig'     => $unitOrig,
                            'unit_cost_idr'       => $unitCostIdr,
                            'total_unit_cost_idr' => $newTotU,
                            'updated_at'          => date('Y-m-d H:i:s'),
                        ]);
                        $this->db->where('id_detail_barang', (int) $ln->id_detail_barang)->update('detail_barang', [
                            'harga_beli_orig' => $unitOrig,
                            'currency_code'   => $bill->currency_code,
                            'kurs'            => $kurs,
                            'unit_cost_idr'   => $unitCostIdr,
                        ]);
                        $recalcAvgBarangIds[(int) $ln->id_barang] = true;
                    } else {
                        $invVal->recordStockIn([
                            'tgl_transaksi'    => $bill->tgl_bill,
                            'id_barang'        => (int) $ln->id_barang,
                            'id_gudang'        => (int) ($bill->id_gudang ?: 1),
                            'id_detail_barang' => (int) $ln->id_detail_barang,
                            'no_batch'         => $ln->no_batch,
                            'exp_date'         => $ln->exp_date,
                            'jenis_mutasi'     => 'IN',
                            'sumber_modul'     => 'PEMBELIAN',
                            'sumber_id'        => (int) $bill->id,
                            'sumber_no'        => $bill->no_bill,
                            'currency_code'    => $bill->currency_code,
                            'kurs'             => $kurs,
                            'harga_beli_orig'  => $unitOrig,
                            'unit_cost_idr'    => $unitCostIdr,
                            'qty'              => (float) $ln->qty,
                            'keterangan'       => 'Faktur Pembelian ' . $bill->no_bill,
                            'created_by'       => $userId,
                        ], false);
                    }

                    // Update item last buy cost
                    $this->db->where('id_barang', (int) $ln->id_barang)->update('barang', ['harga_beli_terakhir' => round($unitCostIdr, 2)]);

                    $accAmt = (float) ($accruedByItem[(int) $ln->id_detail_barang] ?? 0);
                    if ($accAmt > 0 && $coaGrn) {
                        $totalGrnReversed = round($totalGrnReversed + $accAmt, 2);
                        $jLines[] = ['id_coa' => $coaGrn, 'debit_idr' => $accAmt, 'kredit_idr' => 0, 'keterangan' => 'Reversal GRN Accrual ' . $ln->nama_item];
                        $diff = round($lineDppIdr - $accAmt, 2);
                        if (abs($diff) > 0.01) {
                            // Split GRN price variance proportionally between unsold inventory & HPP/variance so GL Persediaan ties to layer valuation
                            $ratioSisa = ($layer && (float) $layer->qty_masuk > 0) ? min(1.0, max(0.0, (float) $layer->qty_sisa / (float) $layer->qty_masuk)) : 1.0;
                            $toInv     = round($diff * $ratioSisa, 2);
                            $toVar     = round($diff - $toInv, 2);
                            if ($toInv > 0.009) {
                                $jLines[] = ['id_coa' => $invCoa, 'debit_idr' => $toInv, 'kredit_idr' => 0, 'keterangan' => 'Penyesuaian Nilai Persediaan ' . $ln->nama_item];
                            } elseif ($toInv < -0.009) {
                                $jLines[] = ['id_coa' => $invCoa, 'debit_idr' => 0, 'kredit_idr' => abs($toInv), 'keterangan' => 'Penyesuaian Nilai Persediaan ' . $ln->nama_item];
                            }
                            if ($toVar > 0.009 && $coaSelId) {
                                $jLines[] = ['id_coa' => $coaSelId, 'debit_idr' => $toVar, 'kredit_idr' => 0, 'keterangan' => 'Selisih Harga Beli vs GRN ' . $ln->nama_item];
                            } elseif ($toVar < -0.009 && $coaSelId) {
                                $jLines[] = ['id_coa' => $coaSelId, 'debit_idr' => 0, 'kredit_idr' => abs($toVar), 'keterangan' => 'Selisih Harga Beli vs GRN ' . $ln->nama_item];
                            }
                        }
                    } else {
                        $jLines[] = ['id_coa' => $invCoa, 'debit_idr' => $lineDppIdr, 'kredit_idr' => 0, 'id_gudang' => (int) $bill->id_gudang, 'keterangan' => 'Pembelian ' . $ln->nama_item];
                    }
                } else {
                    if ((int) $ln->update_stok === 1) {
                        $invVal->recordStockIn([
                            'tgl_transaksi'   => $bill->tgl_bill,
                            'id_barang'       => (int) $ln->id_barang,
                            'id_gudang'       => (int) ($bill->id_gudang ?: 1),
                            'no_batch'        => $ln->no_batch,
                            'exp_date'        => $ln->exp_date,
                            'jenis_mutasi'    => 'IN',
                            'sumber_modul'    => 'PEMBELIAN',
                            'sumber_id'       => (int) $bill->id,
                            'sumber_no'       => $bill->no_bill,
                            'currency_code'   => $bill->currency_code,
                            'kurs'            => $kurs,
                            'harga_beli_orig' => $unitOrig,
                            'unit_cost_idr'   => $unitCostIdr,
                            'qty'             => (float) $ln->qty,
                            'keterangan'      => 'Faktur Pembelian ' . $bill->no_bill,
                            'created_by'      => $userId,
                        ], false);
                    }
                    $jLines[] = ['id_coa' => $invCoa, 'debit_idr' => $lineDppIdr, 'kredit_idr' => 0, 'id_gudang' => (int) $bill->id_gudang, 'keterangan' => 'Pembelian ' . $ln->nama_item];
                }
            } else {
                // Expense / Ekspedisi / Service line
                $expCoa = (int) ($ln->id_coa ?: $coaSelId);
                $jLines[] = ['id_coa' => $expCoa, 'debit_idr' => $lineDppIdr, 'kredit_idr' => 0, 'keterangan' => $ln->nama_item];
            }
        }
        foreach (array_keys($recalcAvgBarangIds) as $rbid) {
            $pos = $this->db->select('COALESCE(SUM(qty_sisa), 0) AS q, COALESCE(SUM(qty_sisa * total_unit_cost_idr), 0) AS v')
                ->where('id_barang', $rbid)->where('qty_sisa >', 0)->get('acc_stok_layer')->row();
            if ($pos && (float) $pos->q > 0) {
                $this->db->where('id_barang', $rbid)->update('barang', ['avg_cost_idr' => round((float) $pos->v / (float) $pos->q, 4)]);
            }
        }
        } // end REGULER vs FAKTUR_DIMUKA

        if ((float) $bill->ppn_idr > 0 && $coaPpnIn) {
            $jLines[] = ['id_coa' => $coaPpnIn, 'debit_idr' => (float) $bill->ppn_idr, 'kredit_idr' => 0, 'keterangan' => 'PPN Masukan ' . $bill->no_bill];
        }
        if ((float) $bill->biaya_lain_idr > 0 && $coaSelId) {
            $jLines[] = ['id_coa' => $coaSelId, 'debit_idr' => (float) $bill->biaya_lain_idr, 'kredit_idr' => 0, 'keterangan' => 'Biaya Lain Pembelian ' . $bill->no_bill];
        }

        if ((float) $bill->pph_idr > 0 && $bill->pph_jenis !== 'NONE') {
            if ($bill->pph_jenis === 'PPH42') {
                $coaPph = $accEngine->getDefaultCoaId('coa_hutang_pph42');
            } elseif ($bill->pph_jenis === 'PPH26') {
                $coaPph = $accEngine->getDefaultCoaId('coa_hutang_pph26') ?: $accEngine->getDefaultCoaId('coa_hutang_pph23');
            } else {
                $coaPph = $accEngine->getDefaultCoaId('coa_hutang_pph23');
            }
            if ($coaPph) {
                $jLines[] = ['id_coa' => $coaPph, 'debit_idr' => 0, 'kredit_idr' => (float) $bill->pph_idr, 'keterangan' => 'Potongan ' . $bill->pph_jenis . ' ' . $bill->no_bill];
            }
        }
        if ((float) ($bill->dp_potong_idr ?? 0) > 0 && $jenisFaktur === 'REGULER' && $coaUmBeli) {
            $jLines[] = [
                'id_coa'      => $coaUmBeli,
                'debit_idr'   => 0,
                'kredit_idr'  => (float) $bill->dp_potong_idr,
                'tipe_kontak' => 'SUPPLIER',
                'id_kontak'   => (int) $bill->id_pemasok,
                'keterangan'  => 'Offset Uang Muka Pembelian ' . $bill->no_bill,
            ];
        }
        if ((float) $bill->hutang_bayar_idr > 0) {
            $jLines[] = [
                'id_coa'        => $coaHutang,
                'debit_idr'     => 0,
                'kredit_idr'    => (float) $bill->hutang_bayar_idr,
                'currency_code' => $bill->currency_code,
                'kurs'          => $kurs,
                'kredit_orig'   => (float) $bill->hutang_bayar_orig,
                'tipe_kontak'   => 'SUPPLIER',
                'id_kontak'     => (int) $bill->id_pemasok,
                'keterangan'    => 'Hutang ' . $bill->nama_pemasok . ' (' . $bill->no_bill . ')',
            ];
        }

        // Reconcile tiny cent rounding so double entry always balances cleanly
        $sumDr = 0.0;
        $sumCr = 0.0;
        foreach ($jLines as $jl) {
            $sumDr = round($sumDr + (float) ($jl['debit_idr'] ?? 0), 2);
            $sumCr = round($sumCr + (float) ($jl['kredit_idr'] ?? 0), 2);
        }
        $imbal = round($sumCr - $sumDr, 2);
        if (abs($imbal) > 0.009 && abs($imbal) <= 5.0 && $coaSelId) {
            if ($imbal > 0) {
                $jLines[] = ['id_coa' => $coaSelId, 'debit_idr' => $imbal, 'kredit_idr' => 0, 'keterangan' => 'Selisih Pembulatan Valas ' . $bill->no_bill];
            } else {
                $jLines[] = ['id_coa' => $coaSelId, 'debit_idr' => 0, 'kredit_idr' => abs($imbal), 'keterangan' => 'Selisih Pembulatan Valas ' . $bill->no_bill];
            }
        }

        $jRes = $accEngine->postJournal([
            'tgl_jurnal'    => $bill->tgl_bill,
            'sumber_modul'  => 'PEMBELIAN',
            'sumber_id'     => (int) $bill->id,
            'sumber_no'     => $bill->no_bill,
            'deskripsi'     => 'Faktur Pembelian ' . $bill->no_bill . ' - ' . $bill->nama_pemasok,
            'currency_code' => $bill->currency_code,
            'kurs'          => $kurs,
            'id_divisi'     => !empty($bill->id_divisi) ? (int) $bill->id_divisi : null,
            'is_auto'       => 1,
            'created_by'    => $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            if ($useTx) {
                $this->db->trans_rollback();
            }
            return $jRes;
        }

        $this->db->where('id', (int) $bill->id)->update('acc_pembelian', [
            'status_posting' => 'POSTED',
            'id_jurnal'      => (int) $jRes['id_jurnal'],
            'posted_by'      => $userId,
            'posted_at'      => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        if (!empty($bill->id_tagihan_ekspedisi) && $this->_tableExistsDirect('tagihan_ekspedisi')) {
            $this->db->where('id_tagihan', (int) $bill->id_tagihan_ekspedisi)->update('tagihan_ekspedisi', [
                'id_acc_pembelian' => (int) $bill->id,
            ]);
        }

        if ($useTx) {
            if ($this->db->trans_status() === false) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'Gagal memposting faktur pembelian.'];
            }
            $this->db->trans_commit();
        }
        return ['ok' => true, 'id' => (int) $bill->id, 'no_bill' => $bill->no_bill, 'id_jurnal' => (int) $jRes['id_jurnal'], 'no_jurnal' => $jRes['no_jurnal']];
    }

    public function voidBill($idBill, $reason, $userId, $accEngine)
    {
        $bill = $this->getBillFull($idBill);
        if (!$bill) {
            return ['ok' => false, 'error' => 'Faktur pembelian tidak ditemukan.'];
        }
        if ($bill->status_posting === 'VOID') {
            return ['ok' => false, 'error' => 'Faktur pembelian sudah VOID.'];
        }
        if ((float) $bill->total_terbayar_orig > 0.01 || (float) $bill->total_retur_orig > 0.01) {
            return ['ok' => false, 'error' => 'Faktur pembelian yang sudah memiliki pembayaran atau retur tidak dapat di-VOID. Void pembayaran/retturnya terlebih dahulu.'];
        }

        // Guard against voiding a bill whose directly-created stock layers were already consumed
        $billLayers = [];
        if ($this->_tableExistsDirect('acc_stok_layer')) {
            $billLayers = $this->db->where('sumber_modul', 'PEMBELIAN')->where('sumber_id', (int) $bill->id)->get('acc_stok_layer')->result();
            foreach ($billLayers as $bl) {
                if ((float) $bl->qty_sisa + 0.0001 < (float) $bl->qty_masuk) {
                    return ['ok' => false, 'error' => 'Sebagian stok dari faktur pembelian ini sudah keluar/terjual. Gunakan Retur Pembelian atau Penyesuaian Stok, bukan VOID.'];
                }
            }
        }

        $this->db->trans_begin();

        if (!empty($bill->id_jurnal)) {
            $vRes = $accEngine->voidJournal((int) $bill->id_jurnal, $reason, $bill->tgl_bill, false);
            if (!$vRes['ok']) {
                $this->db->trans_rollback();
                return $vRes;
            }
        }

        // Reverse untouched stock layers created by this bill so subledger inventory matches GL
        $voidTouchedItems = [];
        foreach ($billLayers as $bl) {
            if ((float) $bl->qty_sisa > 0) {
                $this->db->where('id', (int) $bl->id)->update('acc_stok_layer', [
                    'qty_sisa'   => 0,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
                $voidTouchedItems[(int) $bl->id_barang] = true;
                if ($this->_tableExistsDirect('acc_kartu_stok')) {
                    $posAfter = $this->db->select('COALESCE(SUM(qty_sisa), 0) AS q, COALESCE(SUM(qty_sisa * total_unit_cost_idr), 0) AS v')
                        ->where('id_barang', (int) $bl->id_barang)->where('id_gudang', (int) $bl->id_gudang)->where('qty_sisa >', 0)
                        ->get('acc_stok_layer')->row();
                    $sq = $posAfter ? round((float) $posAfter->q, 4) : 0.0;
                    $sv = $posAfter ? round((float) $posAfter->v, 2) : 0.0;
                    $this->db->insert('acc_kartu_stok', [
                        'tgl_transaksi'    => $bill->tgl_bill,
                        'id_barang'        => (int) $bl->id_barang,
                        'id_gudang'        => (int) $bl->id_gudang,
                        'id_detail_barang' => $bl->id_detail_barang,
                        'no_batch'         => $bl->no_batch,
                        'jenis_mutasi'     => 'ADJ_OUT',
                        'sumber_modul'     => 'VOID_PEMBELIAN',
                        'sumber_id'        => (int) $bill->id,
                        'sumber_no'        => $bill->no_bill,
                        'metode_hpp'       => 'FIFO',
                        'qty_masuk'        => 0,
                        'qty_keluar'       => (float) $bl->qty_sisa,
                        'unit_cost_idr'    => (float) $bl->total_unit_cost_idr,
                        'nilai_mutasi_idr' => round((float) $bl->qty_sisa * (float) $bl->total_unit_cost_idr, 2),
                        'saldo_qty'        => $sq,
                        'saldo_nilai_idr'  => $sv,
                        'avg_cost_after'   => $sq > 0 ? round($sv / $sq, 4) : 0,
                        'keterangan'       => 'Void Faktur Pembelian ' . $bill->no_bill . ': ' . $reason,
                        'created_by'       => $userId,
                        'created_at'       => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        }
        foreach (array_keys($voidTouchedItems) as $vbid) {
            $pos = $this->db->select('COALESCE(SUM(qty_sisa), 0) AS q, COALESCE(SUM(qty_sisa * total_unit_cost_idr), 0) AS v')
                ->where('id_barang', $vbid)->where('qty_sisa >', 0)->get('acc_stok_layer')->row();
            $this->db->where('id_barang', $vbid)->update('barang', [
                'avg_cost_idr' => ($pos && (float) $pos->q > 0) ? round((float) $pos->v / (float) $pos->q, 4) : 0,
            ]);
        }

        $this->db->where('id', (int) $bill->id)->update('acc_pembelian', [
            'status_posting'   => 'VOID',
            'sisa_hutang_orig' => 0,
            'sisa_hutang_idr'  => 0,
            'void_by'          => $userId,
            'void_at'          => date('Y-m-d H:i:s'),
            'void_reason'      => $reason,
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);
        if ($this->_tableExistsDirect('acc_faktur_pajak')) {
            $this->db->where('arah', 'MASUKAN')->where('sumber_modul', 'PEMBELIAN')->where('sumber_id', (int) $bill->id)
                ->update('acc_faktur_pajak', ['status_coretax' => 'CANCELLED', 'updated_at' => date('Y-m-d H:i:s')]);
        }

        if (!empty($bill->id_tagihan_ekspedisi) && $this->_tableExistsDirect('tagihan_ekspedisi')) {
            $this->db->where('id_tagihan', (int) $bill->id_tagihan_ekspedisi)->update('tagihan_ekspedisi', [
                'id_acc_pembelian' => null,
            ]);
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal membatalkan faktur pembelian.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_bill' => $bill->no_bill];
    }

    /* =========================================================================
       LANDED COST & PIB IMPOR (SINKRON TRACKING IMPORT)
       ========================================================================= */

    public function getLandedCostList($filters = [])
    {
        $this->db->select('lc.*, pb.no_terima, jh.no_jurnal')
            ->from('acc_landed_cost lc')
            ->join('penerimaan_barang pb', 'pb.id_penerimaan_barang = lc.id_penerimaan_barang', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = lc.id_jurnal', 'left');
        if (!empty($filters['tgl_dari'])) {
            $this->db->where('lc.tgl_transaksi >=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $this->db->where('lc.tgl_transaksi <=', $filters['tgl_sampai']);
        }
        return $this->db->order_by('lc.tgl_transaksi', 'DESC')->order_by('lc.id', 'DESC')->limit(200)->get()->result();
    }

    public function getLandedCostById($id)
    {
        $hdr = $this->db->select('lc.*, pb.no_terima, jh.no_jurnal')
            ->from('acc_landed_cost lc')
            ->join('penerimaan_barang pb', 'pb.id_penerimaan_barang = lc.id_penerimaan_barang', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = lc.id_jurnal', 'left')
            ->where('lc.id', (int) $id)
            ->get()
            ->row();
        if (!$hdr) {
            return null;
        }
        $hdr->details = $this->db->select('d.*, b.kode_barang, b.nama_barang')
            ->from('acc_landed_cost_detail d')
            ->join('barang b', 'b.id_barang = d.id_barang', 'left')
            ->where('d.id_landed_cost', (int) $id)
            ->get()
            ->result();
        return $hdr;
    }

    public function postLandedCost(array $h, array $layerIds, $userId, $accEngine, $invVal)
    {
        $idEdit = (int) ($h['id'] ?? 0);
        $tgl = !empty($h['tgl_transaksi']) ? date('Y-m-d', strtotime($h['tgl_transaksi'])) : date('Y-m-d');
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $existing = null;
        if ($idEdit > 0) {
            $existing = $this->getLandedCostById($idEdit);
            if (!$existing || $existing->status !== 'POSTED') {
                return ['ok' => false, 'error' => 'Dokumen Landed Cost tidak ditemukan atau sudah VOID.'];
            }
            if (!empty($existing->id_jurnal) && $accEngine->isJournalReconciled((int) $existing->id_jurnal)) {
                return ['ok' => false, 'error' => 'Landed Cost ini sudah direkonsiliasi di Rekonsiliasi Bank dan terkunci dari edit.'];
            }
            $oldPer = $accEngine->assertPeriodOpen($existing->tgl_transaksi);
            if (!$oldPer['ok']) {
                return ['ok' => false, 'error' => 'Periode tanggal Landed Cost lama (' . $existing->tgl_transaksi . ') sudah ditutup.'];
            }
        }

        $bm    = round(max(0.0, (float) ($h['bea_masuk_idr'] ?? 0)), 2);
        $fwd   = round(max(0.0, (float) ($h['biaya_forwarder_idr'] ?? 0)), 2);
        $frt   = round(max(0.0, (float) ($h['biaya_freight_idr'] ?? 0)), 2);
        $ins   = round(max(0.0, (float) ($h['biaya_asuransi_idr'] ?? 0)), 2);
        $other = round(max(0.0, (float) ($h['biaya_lain_idr'] ?? 0)), 2);
        $ppnIm = round(max(0.0, (float) ($h['ppn_impor_idr'] ?? 0)), 2);
        $pph22 = round(max(0.0, (float) ($h['pph22_impor_idr'] ?? 0)), 2);

        $totLanded = round($bm + $fwd + $frt + $ins + $other, 2);
        $totDoc    = round($totLanded + $ppnIm + $pph22, 2);
        if ($totDoc <= 0) {
            return ['ok' => false, 'error' => 'Minimal salah satu komponen Bea Masuk, Forwarder, Freight, PPN Impor, atau PPh 22 harus > 0.'];
        }

        $method = strtoupper(trim((string) ($h['metode_alokasi'] ?? 'VALUE'))) === 'QTY' ? 'QTY' : 'VALUE';
        $layers = [];
        $layerQtyMap = [];
        if (!empty($layerIds)) {
            $rawLayers = $this->db->where_in('id', array_map('intval', $layerIds))->get('acc_stok_layer')->result();
            foreach ($rawLayers as $rl) {
                $layerQtyMap[(int) $rl->id] = [
                    'qty_masuk' => (float) $rl->qty_masuk,
                    'qty_sisa'  => (float) $rl->qty_sisa,
                ];
                $layers[] = [
                    'id_stok_layer' => (int) $rl->id,
                    'id_barang'     => (int) $rl->id_barang,
                    'no_batch'      => $rl->no_batch,
                    'qty_masuk'     => (float) $rl->qty_masuk,
                    'nilai_fob_idr' => round((float) $rl->qty_masuk * (float) $rl->unit_cost_idr, 2),
                ];
            }
        }
        if ($totLanded > 0 && empty($layers)) {
            return ['ok' => false, 'error' => 'Pilih minimal 1 layer stok penerimaan barang yang menerima alokasi Landed Cost.'];
        }

        $coaPajakKredit = (int) ($h['id_coa_kredit_pajak'] ?? 0);
        $coaFwdKredit   = (int) ($h['id_coa_kredit_forwarder'] ?? 0);
        if (($bm + $ppnIm + $pph22) > 0 && $coaPajakKredit <= 0) {
            return ['ok' => false, 'error' => 'Pilih akun Kas/Bank pembayaran Billing Negara (Bea Masuk / PPN Impor / PPh 22).'];
        }
        if (($fwd + $frt + $ins + $other) > 0 && $coaFwdKredit <= 0) {
            $cFwd = $this->db->select('id')->where('kode_akun', '2-1103')->get('acc_coa')->row();
            $coaFwdKredit = $cFwd ? (int) $cFwd->id : (int) $accEngine->getDefaultCoaId('coa_hutang_usaha');
        }

        $this->db->trans_begin();

        if ($existing) {
            if (!empty($existing->id_jurnal)) {
                $vOld = $accEngine->voidJournal((int) $existing->id_jurnal, 'Revisi Landed Cost ' . $existing->no_dokumen, $existing->tgl_transaksi, false);
                if (!$vOld['ok']) {
                    $this->db->trans_rollback();
                    return $vOld;
                }
            }
            $revTouched = [];
            foreach (($existing->details ?? []) as $od) {
                $ol = $this->db->where('id', (int) $od->id_stok_layer)->get('acc_stok_layer')->row();
                if ($ol) {
                    $subU = (float) $od->landed_per_unit_idr;
                    $oldL = (float) $ol->landed_cost_idr;
                    $oldU = (float) $ol->unit_cost_idr;
                    if ($oldL + 0.0001 >= $subU) {
                        $newL = round(max(0.0, $oldL - $subU), 4);
                        $newU = $oldU;
                    } else {
                        $newL = 0.0;
                        $newU = round(max(0.0, $oldU - max(0.0, $subU - $oldL)), 4);
                    }
                    $this->db->where('id', (int) $ol->id)->update('acc_stok_layer', [
                        'unit_cost_idr'       => $newU,
                        'landed_cost_idr'     => $newL,
                        'total_unit_cost_idr' => round($newU + $newL, 4),
                        'updated_at'          => date('Y-m-d H:i:s'),
                    ]);
                    if (!empty($ol->id_detail_barang)) {
                        $this->db->where('id_detail_barang', (int) $ol->id_detail_barang)->update('detail_barang', [
                            'unit_cost_idr'   => $newU,
                            'landed_cost_idr' => $newL,
                        ]);
                    }
                    $revTouched[(int) $ol->id_barang] = true;
                }
            }
            foreach (array_keys($revTouched) as $rbid) {
                $pos = $this->db->select('COALESCE(SUM(qty_sisa), 0) AS q, COALESCE(SUM(qty_sisa * total_unit_cost_idr), 0) AS v')
                    ->where('id_barang', $rbid)->where('qty_sisa >', 0)->get('acc_stok_layer')->row();
                if ($pos && (float) $pos->q > 0) {
                    $this->db->where('id_barang', $rbid)->update('barang', ['avg_cost_idr' => round((float) $pos->v / (float) $pos->q, 4)]);
                }
            }
            $this->db->where('id_landed_cost', (int) $existing->id)->delete('acc_landed_cost_detail');
        }

        $noDok = $existing ? $existing->no_dokumen : $accEngine->generateNoDokumen('LANDED_COST', 'LC/VYM', $tgl);
        $now   = date('Y-m-d H:i:s');

        $lcData = [
            'no_dokumen'              => $noDok,
            'tgl_transaksi'           => $tgl,
            'id_import'               => !empty($h['id_import']) ? (int) $h['id_import'] : null,
            'kode_import'             => trim((string) ($h['kode_import'] ?? '')) ?: null,
            'no_pib'                  => trim((string) ($h['no_pib'] ?? '')) ?: null,
            'no_bl_awb'               => trim((string) ($h['no_bl_awb'] ?? '')) ?: null,
            'nama_forwarder'          => trim((string) ($h['nama_forwarder'] ?? '')) ?: null,
            'id_penerimaan_barang'    => !empty($h['id_penerimaan_barang']) ? (int) $h['id_penerimaan_barang'] : null,
            'metode_alokasi'          => $method,
            'bea_masuk_idr'           => $bm,
            'biaya_forwarder_idr'     => $fwd,
            'biaya_freight_idr'       => $frt,
            'biaya_asuransi_idr'      => $ins,
            'biaya_lain_idr'          => $other,
            'total_landed_cost_idr'   => $totLanded,
            'ppn_impor_idr'           => $ppnIm,
            'pph22_impor_idr'         => $pph22,
            'total_dokumen_idr'       => $totDoc,
            'id_coa_kredit_pajak'     => $coaPajakKredit ?: null,
            'id_coa_kredit_forwarder' => $coaFwdKredit ?: null,
            'status'                  => 'POSTED',
            'catatan'                 => trim((string) ($h['catatan'] ?? '')) ?: null,
        ];
        if ($existing) {
            $idLc = (int) $existing->id;
            $this->db->where('id', $idLc)->update('acc_landed_cost', $lcData);
        } else {
            $lcData['created_by'] = $userId;
            $lcData['created_at'] = $now;
            $this->db->insert('acc_landed_cost', $lcData);
            $idLc = (int) $this->db->insert_id();
        }

        $jLines = [];
        $invCoaTotals = [];
        $hppCoaTotals = [];
        if ($totLanded > 0) {
            $allocs = self::allocateLandedCostProportionally($totLanded, $layers, $method);
            foreach ($allocs as $al) {
                $invVal->applyLandedCost($al['id_stok_layer'], $al['alokasi_landed_idr'], $tgl, $noDok, 'Alokasi Landed Cost Impor ' . ($h['no_pib'] ?: $noDok));
                $al['id_landed_cost'] = $idLc;
                $this->db->insert('acc_landed_cost_detail', $al);

                // Split Landed Cost proportionally: unsold units -> Persediaan, already-sold units -> HPP (prevents stranded phantom inventory)
                $lm        = $layerQtyMap[(int) $al['id_stok_layer']] ?? ['qty_masuk' => 1.0, 'qty_sisa' => 1.0];
                $ratioSisa = ($lm['qty_masuk'] > 0) ? min(1.0, max(0.0, $lm['qty_sisa'] / $lm['qty_masuk'])) : 0.0;
                $toInv     = round($al['alokasi_landed_idr'] * $ratioSisa, 2);
                $toHpp     = round($al['alokasi_landed_idr'] - $toInv, 2);

                if ($toInv > 0) {
                    $invCoa = $invVal->getItemInventoryCoaId($al['id_barang']);
                    $invCoaTotals[$invCoa] = round(($invCoaTotals[$invCoa] ?? 0) + $toInv, 2);
                }
                if ($toHpp > 0) {
                    $hppCoa = $invVal->getItemCogsCoaId($al['id_barang']);
                    $hppCoaTotals[$hppCoa] = round(($hppCoaTotals[$hppCoa] ?? 0) + $toHpp, 2);
                }
            }
            foreach ($invCoaTotals as $cid => $amt) {
                if ($amt > 0) {
                    $jLines[] = ['id_coa' => (int) $cid, 'debit_idr' => $amt, 'kredit_idr' => 0, 'keterangan' => 'Kapitalisasi Landed Cost ke Persediaan ' . $noDok];
                }
            }
            foreach ($hppCoaTotals as $cid => $amt) {
                if ($amt > 0) {
                    $jLines[] = ['id_coa' => (int) $cid, 'debit_idr' => $amt, 'kredit_idr' => 0, 'keterangan' => 'Pembebanan Landed Cost atas Unit Terjual (HPP) ' . $noDok];
                }
            }
        }

        if ($ppnIm > 0) {
            $coaPpnImp = $accEngine->getDefaultCoaId('coa_ppn_masukan_impor') ?: $accEngine->getDefaultCoaId('coa_ppn_masukan');
            $jLines[]  = ['id_coa' => $coaPpnImp, 'debit_idr' => $ppnIm, 'kredit_idr' => 0, 'keterangan' => 'PPN Masukan Impor (PIB ' . ($h['no_pib'] ?: '-') . ')'];
        }
        if ($pph22 > 0) {
            $coaPph22 = $accEngine->getDefaultCoaId('coa_um_pph22');
            $jLines[] = ['id_coa' => $coaPph22, 'debit_idr' => $pph22, 'kredit_idr' => 0, 'keterangan' => 'Uang Muka PPh 22 Impor (PIB ' . ($h['no_pib'] ?: '-') . ')'];
        }

        $totPajakNegara = round($bm + $ppnIm + $pph22, 2);
        $totFwdCharges  = round($fwd + $frt + $ins + $other, 2);

        if ($totPajakNegara > 0 && $totFwdCharges > 0 && $coaPajakKredit === $coaFwdKredit) {
            $jLines[] = ['id_coa' => $coaPajakKredit, 'debit_idr' => 0, 'kredit_idr' => round($totPajakNegara + $totFwdCharges, 2), 'keterangan' => 'Pembayaran PIB & Forwarder ' . $noDok];
        } else {
            if ($totPajakNegara > 0) {
                $jLines[] = ['id_coa' => $coaPajakKredit, 'debit_idr' => 0, 'kredit_idr' => $totPajakNegara, 'keterangan' => 'Billing Pajak Impor / Bea Masuk ' . $noDok];
            }
            if ($totFwdCharges > 0) {
                $jLines[] = ['id_coa' => $coaFwdKredit, 'debit_idr' => 0, 'kredit_idr' => $totFwdCharges, 'keterangan' => 'Biaya Forwarder / Freight Impor ' . $noDok];
            }
        }

        $jRes = $accEngine->postJournal([
            'tgl_jurnal'   => $tgl,
            'sumber_modul' => 'LANDED_COST',
            'sumber_id'    => $idLc,
            'sumber_no'    => $noDok,
            'deskripsi'    => 'Landed Cost & PIB Impor ' . $noDok . ($h['no_pib'] ? ' (PIB: ' . $h['no_pib'] . ')' : ''),
            'is_auto'      => 1,
            'created_by'   => $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }

        $this->db->where('id', $idLc)->update('acc_landed_cost', ['id_jurnal' => (int) $jRes['id_jurnal']]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal memposting Landed Cost.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idLc, 'no_dokumen' => $noDok, 'id_jurnal' => (int) $jRes['id_jurnal'], 'no_jurnal' => $jRes['no_jurnal'], 'revised' => (bool) $existing];
    }

    public function voidLandedCost($idLc, $reason, $userId, $accEngine)
    {
        $lc = $this->getLandedCostById($idLc);
        if (!$lc || $lc->status === 'VOID') {
            return ['ok' => false, 'error' => 'Dokumen Landed Cost tidak ditemukan atau sudah VOID.'];
        }
        if (!empty($lc->id_jurnal) && $accEngine->isJournalReconciled((int) $lc->id_jurnal)) {
            return ['ok' => false, 'error' => 'Landed Cost tidak dapat di-VOID karena jurnal pembayarannya sudah direkonsiliasi di Rekonsiliasi Bank.'];
        }

        $this->db->trans_begin();
        if (!empty($lc->id_jurnal)) {
            $vRes = $accEngine->voidJournal((int) $lc->id_jurnal, $reason, $lc->tgl_transaksi, false);
            if (!$vRes['ok']) {
                $this->db->trans_rollback();
                return $vRes;
            }
        }

        $touchedItems = [];
        foreach ($lc->details as $d) {
            $layer = $this->db->where('id', (int) $d->id_stok_layer)->get('acc_stok_layer')->row();
            if ($layer) {
                $subPerUnit = (float) $d->landed_per_unit_idr;
                $oldLanded  = (float) $layer->landed_cost_idr;
                $oldUnit    = (float) $layer->unit_cost_idr;
                if ($oldLanded + 0.0001 >= $subPerUnit) {
                    $newLanded = round(max(0.0, $oldLanded - $subPerUnit), 4);
                    $newUnit   = $oldUnit;
                } else {
                    // AVERAGE mode may have folded landed_cost into unit_cost_idr
                    $remDeduct = max(0.0, $subPerUnit - $oldLanded);
                    $newLanded = 0.0;
                    $newUnit   = round(max(0.0, $oldUnit - $remDeduct), 4);
                }
                $newTotU = round($newUnit + $newLanded, 4);
                $this->db->where('id', (int) $layer->id)->update('acc_stok_layer', [
                    'unit_cost_idr'       => $newUnit,
                    'landed_cost_idr'     => $newLanded,
                    'total_unit_cost_idr' => $newTotU,
                    'updated_at'          => date('Y-m-d H:i:s'),
                ]);
                if (!empty($layer->id_detail_barang)) {
                    $this->db->where('id_detail_barang', (int) $layer->id_detail_barang)->update('detail_barang', [
                        'unit_cost_idr'   => $newUnit,
                        'landed_cost_idr' => $newLanded,
                    ]);
                }
                if ($this->_tableExistsDirect('acc_kartu_stok')) {
                    $posL = $this->db->select('COALESCE(SUM(qty_sisa), 0) AS q, COALESCE(SUM(qty_sisa * total_unit_cost_idr), 0) AS v')
                        ->where('id_barang', (int) $layer->id_barang)->where('id_gudang', (int) $layer->id_gudang)->where('qty_sisa >', 0)
                        ->get('acc_stok_layer')->row();
                    $sq = $posL ? round((float) $posL->q, 4) : 0.0;
                    $sv = $posL ? round((float) $posL->v, 2) : 0.0;
                    $this->db->insert('acc_kartu_stok', [
                        'tgl_transaksi'    => $lc->tgl_transaksi,
                        'id_barang'        => (int) $layer->id_barang,
                        'id_gudang'        => (int) $layer->id_gudang,
                        'id_detail_barang' => $layer->id_detail_barang,
                        'no_batch'         => $layer->no_batch,
                        'jenis_mutasi'     => 'LANDED_COST',
                        'sumber_modul'     => 'VOID_LANDED_COST',
                        'sumber_id'        => (int) $lc->id,
                        'sumber_no'        => $lc->no_dokumen,
                        'metode_hpp'       => 'FIFO',
                        'qty_masuk'        => 0,
                        'qty_keluar'       => 0,
                        'unit_cost_idr'    => -$subPerUnit,
                        'nilai_mutasi_idr' => -round((float) $d->alokasi_landed_idr, 2),
                        'saldo_qty'        => $sq,
                        'saldo_nilai_idr'  => $sv,
                        'avg_cost_after'   => $sq > 0 ? round($sv / $sq, 4) : 0,
                        'keterangan'       => 'Void Landed Cost ' . $lc->no_dokumen . ': ' . $reason,
                        'created_by'       => $userId,
                        'created_at'       => date('Y-m-d H:i:s'),
                    ]);
                }
                $touchedItems[(int) $layer->id_barang] = true;
            }
        }

        foreach (array_keys($touchedItems) as $bid) {
            $pos = $this->db->select('COALESCE(SUM(qty_sisa), 0) AS q, COALESCE(SUM(qty_sisa * total_unit_cost_idr), 0) AS v')
                ->where('id_barang', $bid)->where('qty_sisa >', 0)->get('acc_stok_layer')->row();
            if ($pos && (float) $pos->q > 0) {
                $this->db->where('id_barang', $bid)->update('barang', ['avg_cost_idr' => round((float) $pos->v / (float) $pos->q, 4)]);
            }
        }

        $this->db->where('id', (int) $lc->id)->update('acc_landed_cost', [
            'status'      => 'VOID',
            'void_by'     => $userId,
            'void_at'     => date('Y-m-d H:i:s'),
            'void_reason' => $reason,
        ]);
        if ($this->_tableExistsDirect('acc_faktur_pajak')) {
            $this->db->where('arah', 'MASUKAN')->where('sumber_modul', 'LANDED_COST')->where('sumber_id', (int) $lc->id)
                ->update('acc_faktur_pajak', ['status_coretax' => 'CANCELLED', 'updated_at' => date('Y-m-d H:i:s')]);
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal membatalkan Landed Cost.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_dokumen' => $lc->no_dokumen];
    }

    /* =========================================================================
       PEMBAYARAN HUTANG (AP PAYMENT) & AGING HUTANG
       ========================================================================= */

    public function getApPaymentList($filters = [])
    {
        $this->db->select('p.*, c.kode_akun, c.nama_akun AS nama_kas_bank, jh.no_jurnal')
            ->from('acc_pembayaran_hutang p')
            ->join('acc_coa c', 'c.id = p.id_coa_kas_bank', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = p.id_jurnal', 'left');
        if (!empty($filters['tgl_dari'])) {
            $this->db->where('p.tgl_pembayaran >=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $this->db->where('p.tgl_pembayaran <=', $filters['tgl_sampai']);
        }
        if (!empty($filters['status'])) {
            $this->db->where('p.status', strtoupper($filters['status']));
        }
        return $this->db->order_by('p.tgl_pembayaran', 'DESC')->order_by('p.id', 'DESC')->limit(200)->get()->result();
    }

    public function getApPaymentById($id)
    {
        $hdr = $this->db->select('p.*, c.kode_akun, c.nama_akun AS nama_kas_bank, jh.no_jurnal')
            ->from('acc_pembayaran_hutang p')
            ->join('acc_coa c', 'c.id = p.id_coa_kas_bank', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = p.id_jurnal', 'left')
            ->where('p.id', (int) $id)
            ->get()
            ->row();
        if (!$hdr) {
            return null;
        }
        $hdr->details = $this->db->where('id_pembayaran', (int) $id)->get('acc_pembayaran_hutang_detail')->result();
        return $hdr;
    }

    public function getUnpaidBills($sumber = '', $idPemasok = 0, $includePaymentId = 0)
    {
        $this->db->select('id, no_bill, no_faktur_supplier, tgl_bill, tgl_jatuh_tempo, sumber_pemasok, id_pemasok, nama_pemasok, currency_code, kurs, hutang_bayar_orig, sisa_hutang_orig, id_coa_hutang')
            ->from('acc_pembelian')
            ->where('status_posting', 'POSTED')
            ->where('sisa_hutang_orig >', 0.01);
        if ($sumber !== '' && (int) $idPemasok > 0) {
            $this->db->where('sumber_pemasok', strtoupper($sumber))->where('id_pemasok', (int) $idPemasok);
        }
        $rows = $this->db->order_by('tgl_jatuh_tempo', 'ASC')->order_by('tgl_bill', 'ASC')->get()->result();

        if ((int) $includePaymentId > 0) {
            $pay = $this->getApPaymentById((int) $includePaymentId);
            if ($pay && $pay->status === 'POSTED' && !empty($pay->details)) {
                $allocMap = [];
                foreach ($pay->details as $d) {
                    $allocMap[(int) $d->id_pembelian] = round(($allocMap[(int) $d->id_pembelian] ?? 0.0) + (float) $d->jumlah_bayar_orig, 2);
                }
                $seen = [];
                foreach ($rows as $r) {
                    $bid = (int) $r->id;
                    $seen[$bid] = true;
                    if (isset($allocMap[$bid])) {
                        $r->sisa_hutang_orig = round((float) $r->sisa_hutang_orig + $allocMap[$bid], 2);
                        $r->allocated_orig   = $allocMap[$bid];
                    }
                }
                $missingIds = array_values(array_diff(array_keys($allocMap), array_keys($seen)));
                if (!empty($missingIds)) {
                    $extra = $this->db->select('id, no_bill, no_faktur_supplier, tgl_bill, tgl_jatuh_tempo, sumber_pemasok, id_pemasok, nama_pemasok, currency_code, kurs, hutang_bayar_orig, sisa_hutang_orig, id_coa_hutang')
                        ->from('acc_pembelian')
                        ->where('status_posting', 'POSTED')
                        ->where_in('id', $missingIds)
                        ->order_by('tgl_jatuh_tempo', 'ASC')
                        ->get()->result();
                    foreach ($extra as $er) {
                        $bid = (int) $er->id;
                        $er->sisa_hutang_orig = round((float) $er->sisa_hutang_orig + ($allocMap[$bid] ?? 0.0), 2);
                        $er->allocated_orig   = $allocMap[$bid] ?? 0.0;
                        $rows[] = $er;
                    }
                }
            }
        }
        return $rows;
    }

    public function postApPayment(array $h, array $allocs, $userId, $accEngine)
    {
        $idEdit    = (int) ($h['id'] ?? 0);
        $tgl       = !empty($h['tgl_pembayaran']) ? date('Y-m-d', strtotime($h['tgl_pembayaran'])) : date('Y-m-d');
        $idCoaBank = (int) ($h['id_coa_kas_bank'] ?? 0);
        $curr      = strtoupper(trim((string) ($h['currency_code'] ?? 'IDR'))) ?: 'IDR';
        $kursBayar = max(0.000001, (float) ($h['kurs_bayar'] ?? 1.0));
        $biayaBank = round(max(0.0, (float) ($h['biaya_bank_idr'] ?? 0)), 2);

        if ($idCoaBank <= 0) {
            return ['ok' => false, 'error' => 'Pilih rekening Kas/Bank pembayar.'];
        }
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $existing = null;
        if ($idEdit > 0) {
            $existing = $this->getApPaymentById($idEdit);
            if (!$existing || $existing->status !== 'POSTED') {
                return ['ok' => false, 'error' => 'Pembayaran hutang tidak ditemukan atau sudah VOID.'];
            }
            if (!empty($existing->id_jurnal) && $accEngine->isJournalReconciled((int) $existing->id_jurnal)) {
                return ['ok' => false, 'error' => 'Pembayaran hutang ini sudah terekonsiliasi di Rekonsiliasi Bank dan terkunci dari edit.'];
            }
            $oldPer = $accEngine->assertPeriodOpen($existing->tgl_pembayaran);
            if (!$oldPer['ok']) {
                return ['ok' => false, 'error' => 'Periode tanggal pembayaran lama (' . $existing->tgl_pembayaran . ') sudah ditutup.'];
            }
        }

        $this->db->trans_begin();

        if ($existing) {
            if (!empty($existing->id_jurnal)) {
                $vOld = $accEngine->voidJournal((int) $existing->id_jurnal, 'Revisi Pembayaran Hutang ' . $existing->no_pembayaran, $existing->tgl_pembayaran, false);
                if (!$vOld['ok']) {
                    $this->db->trans_rollback();
                    return $vOld;
                }
            }
            foreach (($existing->details ?? []) as $od) {
                $oldBill = $this->db->query("SELECT * FROM acc_pembelian WHERE id = ? FOR UPDATE", [(int) $od->id_pembelian])->row();
                if ($oldBill) {
                    $revTerbayar = round(max(0.0, (float) $oldBill->total_terbayar_orig - (float) $od->jumlah_bayar_orig), 2);
                    $revSisaOrig = round(max(0.0, (float) $oldBill->hutang_bayar_orig - $revTerbayar - (float) $oldBill->total_retur_orig), 2);
                    $revStatus   = $revSisaOrig <= 0.01 ? 'PAID' : (($revTerbayar > 0.01 || (float) $oldBill->total_retur_orig > 0.01) ? 'PARTIAL' : 'UNPAID');
                    $this->db->where('id', (int) $oldBill->id)->update('acc_pembelian', [
                        'total_terbayar_orig' => $revTerbayar,
                        'sisa_hutang_orig'    => $revSisaOrig,
                        'sisa_hutang_idr'     => round($revSisaOrig * (float) ($oldBill->kurs ?: 1.0), 2),
                        'status_bayar'        => $revStatus,
                        'updated_at'          => date('Y-m-d H:i:s'),
                    ]);
                    if ($revStatus !== 'PAID' && !empty($oldBill->id_tagihan_ekspedisi) && $this->_colExistsDirect('tagihan_ekspedisi', 'status_bayar')) {
                        @$this->db->where('id_tagihan', (int) $oldBill->id_tagihan_ekspedisi)->update('tagihan_ekspedisi', ['status_bayar' => 'belum_dibayar']);
                    }
                }
            }
            $this->db->where('id_pembayaran', (int) $existing->id)->delete('acc_pembayaran_hutang_detail');
        }

        $totBayarOrig = 0.0;
        $totPaidIdr   = 0.0;
        $totBookIdr   = 0.0;
        $totFxDiff    = 0.0;
        $detailRows   = [];
        $apDebitByCoa = [];
        $supName      = trim((string) ($h['nama_pemasok'] ?? ''));
        $sumberSup    = trim((string) ($h['sumber_pemasok'] ?? 'PEMASOK_UTAMA'));
        $idSup        = (int) ($h['id_pemasok'] ?? 0);

        foreach ($allocs as $al) {
            $idBill = (int) ($al['id_pembelian'] ?? 0);
            $amt    = round(max(0.0, (float) ($al['jumlah_bayar_orig'] ?? 0)), 2);
            if ($idBill <= 0 || $amt <= 0) {
                continue;
            }
            $bill = $this->db->query("SELECT * FROM acc_pembelian WHERE id = ? FOR UPDATE", [$idBill])->row();
            if (!$bill || $bill->status_posting !== 'POSTED') {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => "Faktur pembelian #{$idBill} tidak valid / belum diposting."];
            }
            $billCurr = strtoupper(trim((string) ($bill->currency_code ?: 'IDR'))) ?: 'IDR';
            if ($billCurr !== $curr) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => "Mata uang {$bill->no_bill} ({$billCurr}) tidak sesuai dengan mata uang pembayaran ({$curr})."];
            }
            if ($amt > ((float) $bill->sisa_hutang_orig + 0.01)) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => "Pembayaran {$bill->no_bill} melebihi sisa hutang."];
            }

            if ($supName === '') {
                $supName   = $bill->nama_pemasok;
                $sumberSup = $bill->sumber_pemasok;
                $idSup     = (int) $bill->id_pemasok;
            }

            $fx = self::calculateApFxDiff($amt, (float) ($bill->kurs ?: 1.0), $kursBayar);
            $totBayarOrig = round($totBayarOrig + $amt, 2);
            $totPaidIdr   = round($totPaidIdr + $fx['paid_idr'], 2);
            $totBookIdr   = round($totBookIdr + $fx['book_idr'], 2);
            $totFxDiff    = round($totFxDiff + $fx['diff_idr'], 2);

            $coaH = (int) ($bill->id_coa_hutang ?: $accEngine->getDefaultCoaId('coa_hutang_usaha'));
            $apDebitByCoa[$coaH] = round(($apDebitByCoa[$coaH] ?? 0) + $fx['book_idr'], 2);

            $newTerbayar = round((float) $bill->total_terbayar_orig + $amt, 2);
            $newSisaOrig = round(max(0.0, (float) $bill->hutang_bayar_orig - $newTerbayar - (float) $bill->total_retur_orig), 2);
            $newStatus   = $newSisaOrig <= 0.01 ? 'PAID' : 'PARTIAL';

            $this->db->where('id', $idBill)->update('acc_pembelian', [
                'total_terbayar_orig' => $newTerbayar,
                'sisa_hutang_orig'    => $newSisaOrig,
                'sisa_hutang_idr'     => round($newSisaOrig * (float) ($bill->kurs ?: 1.0), 2),
                'status_bayar'        => $newStatus,
                'updated_at'          => date('Y-m-d H:i:s'),
            ]);

            if ($newStatus === 'PAID' && !empty($bill->id_tagihan_ekspedisi) && $this->_colExistsDirect('tagihan_ekspedisi', 'status_bayar')) {
                @$this->db->where('id_tagihan', (int) $bill->id_tagihan_ekspedisi)->update('tagihan_ekspedisi', ['status_bayar' => 'sudah_dibayar']);
            }

            $detailRows[] = [
                'id_pembelian'      => $idBill,
                'no_bill'           => $bill->no_bill,
                'kurs_bill'         => (float) ($bill->kurs ?: 1.0),
                'jumlah_bayar_orig' => $amt,
                'book_idr'          => $fx['book_idr'],
                'paid_idr'          => $fx['paid_idr'],
                'selisih_kurs_idr'  => $fx['diff_idr'],
            ];
        }

        if (empty($detailRows)) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Isi minimal 1 nominal pembayaran faktur pembelian > 0.'];
        }

        $setting = $accEngine->getSetting();
        $prefix  = ($setting && !empty($setting->prefix_kas_keluar)) ? $setting->prefix_kas_keluar : 'KK';
        $noPay   = $existing ? $existing->no_pembayaran : $accEngine->generateNoDokumen('AP_PAYMENT', $prefix, $tgl);
        $now     = date('Y-m-d H:i:s');

        $payData = [
            'no_pembayaran'    => $noPay,
            'tgl_pembayaran'   => $tgl,
            'sumber_pemasok'   => $sumberSup,
            'id_pemasok'       => $idSup,
            'nama_pemasok'     => $supName ?: 'Pemasok',
            'id_coa_kas_bank'  => $idCoaBank,
            'metode_bayar'     => strtoupper(trim((string) ($h['metode_bayar'] ?? 'TRANSFER'))),
            'no_referensi'     => trim((string) ($h['no_referensi'] ?? '')) ?: null,
            'currency_code'    => $curr,
            'kurs_bayar'       => $kursBayar,
            'total_bayar_orig' => $totBayarOrig,
            'total_bayar_idr'  => $totPaidIdr,
            'total_book_idr'   => $totBookIdr,
            'biaya_bank_idr'   => $biayaBank,
            'selisih_kurs_idr' => $totFxDiff,
            'status'           => 'POSTED',
            'catatan'          => trim((string) ($h['catatan'] ?? '')) ?: null,
        ];
        if ($existing) {
            $idPay = (int) $existing->id;
            $this->db->where('id', $idPay)->update('acc_pembayaran_hutang', $payData);
        } else {
            $payData['created_by'] = $userId;
            $payData['created_at'] = $now;
            $this->db->insert('acc_pembayaran_hutang', $payData);
            $idPay = (int) $this->db->insert_id();
        }

        foreach ($detailRows as &$dr) {
            $dr['id_pembayaran'] = $idPay;
        }
        $this->db->insert_batch('acc_pembayaran_hutang_detail', $detailRows);

        $coaBankFee  = $accEngine->getDefaultCoaId('coa_biaya_bank');
        $coaLabaKurs = $accEngine->getDefaultCoaId('coa_laba_kurs_real');
        $coaRugiKurs = $accEngine->getDefaultCoaId('coa_rugi_kurs_real');

        $jLines = [];
        foreach ($apDebitByCoa as $coaId => $amtIdr) {
            $jLines[] = ['id_coa' => (int) $coaId, 'debit_idr' => $amtIdr, 'kredit_idr' => 0, 'currency_code' => $curr, 'kurs' => $kursBayar, 'debit_orig' => count($apDebitByCoa) === 1 ? $totBayarOrig : round($amtIdr / $kursBayar, 2), 'tipe_kontak' => 'SUPPLIER', 'id_kontak' => $idSup, 'keterangan' => 'Pelunasan Hutang ' . $noPay];
        }
        if ($biayaBank > 0) {
            if (!$coaBankFee) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Akun COA Biaya Bank belum diatur di Preferensi.']; }
            $jLines[] = ['id_coa' => $coaBankFee, 'debit_idr' => $biayaBank, 'kredit_idr' => 0, 'keterangan' => 'Biaya Admin Bank ' . $noPay];
        }
        if ($totFxDiff < -0.009) {
            if (!$coaRugiKurs) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Akun COA Rugi Selisih Kurs belum diatur di Preferensi.']; }
            $jLines[] = ['id_coa' => $coaRugiKurs, 'debit_idr' => abs($totFxDiff), 'kredit_idr' => 0, 'keterangan' => 'Rugi Selisih Kurs Bayar Hutang ' . $noPay];
        }

        $totCashOutIdr  = round($totPaidIdr + $biayaBank, 2);
        $totCashOutOrig = round($totCashOutIdr / $kursBayar, 2);
        $bankCoa        = $this->db->select('currency_code')->where('id', $idCoaBank)->get('acc_coa')->row();
        $bankCurr       = strtoupper(trim((string) ($bankCoa->currency_code ?? 'IDR'))) ?: 'IDR';
        $jLines[] = [
            'id_coa'        => $idCoaBank,
            'debit_idr'     => 0,
            'kredit_idr'    => $totCashOutIdr,
            'currency_code' => $bankCurr === $curr ? $curr : 'IDR',
            'kurs'          => $bankCurr === $curr ? $kursBayar : 1.0,
            'kredit_orig'   => $bankCurr === $curr ? $totCashOutOrig : $totCashOutIdr,
            'keterangan'    => 'Pembayaran Hutang ' . $supName . ' (' . $noPay . ')',
        ];

        if ($totFxDiff > 0.009) {
            if (!$coaLabaKurs) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Akun COA Laba Selisih Kurs belum diatur di Preferensi.']; }
            $jLines[] = ['id_coa' => $coaLabaKurs, 'debit_idr' => 0, 'kredit_idr' => $totFxDiff, 'keterangan' => 'Laba Selisih Kurs Bayar Hutang ' . $noPay];
        }

        $jRes = $accEngine->postJournal([
            'tgl_jurnal'    => $tgl,
            'sumber_modul'  => 'AP_PAYMENT',
            'sumber_id'     => $idPay,
            'sumber_no'     => $noPay,
            'deskripsi'     => 'Pembayaran Hutang ' . $noPay . ' - ' . $supName,
            'currency_code' => $curr,
            'kurs'          => $kursBayar,
            'is_auto'       => 1,
            'created_by'    => $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }

        $this->db->where('id', $idPay)->update('acc_pembayaran_hutang', ['id_jurnal' => (int) $jRes['id_jurnal']]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan pembayaran hutang.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idPay, 'no_pembayaran' => $noPay, 'id_jurnal' => (int) $jRes['id_jurnal'], 'no_jurnal' => $jRes['no_jurnal'], 'revised' => (bool) $existing];
    }

    public function voidApPayment($idPay, $reason, $userId, $accEngine)
    {
        $pay = $this->db->where('id', (int) $idPay)->get('acc_pembayaran_hutang')->row();
        if (!$pay || $pay->status === 'VOID') {
            return ['ok' => false, 'error' => 'Pembayaran hutang tidak ditemukan atau sudah VOID.'];
        }
        if (!empty($pay->id_jurnal)) {
            $this->load->model('Md_acc_cashbank', 'md_acc_cashbank');
            if ($this->md_acc_cashbank->isJournalReconciled((int) $pay->id_jurnal)) {
                return ['ok' => false, 'error' => 'Pembayaran hutang ini sudah terekonsiliasi di Rekonsiliasi Bank dan terkunci dari VOID.'];
            }
        }
        $details = $this->db->where('id_pembayaran', (int) $idPay)->get('acc_pembayaran_hutang_detail')->result();

        $this->db->trans_begin();
        if (!empty($pay->id_jurnal)) {
            $vRes = $accEngine->voidJournal((int) $pay->id_jurnal, $reason, $pay->tgl_pembayaran, false);
            if (!$vRes['ok']) {
                $this->db->trans_rollback();
                return $vRes;
            }
        }

        foreach ($details as $d) {
            $bill = $this->db->where('id', (int) $d->id_pembelian)->get('acc_pembelian')->row();
            if ($bill) {
                $newTerbayar = round(max(0.0, (float) $bill->total_terbayar_orig - (float) $d->jumlah_bayar_orig), 2);
                $newSisaOrig = round(max(0.0, (float) $bill->hutang_bayar_orig - $newTerbayar - (float) $bill->total_retur_orig), 2);
                $newStatus   = $newSisaOrig <= 0.01 ? 'PAID' : (($newTerbayar > 0.01 || (float) $bill->total_retur_orig > 0.01) ? 'PARTIAL' : 'UNPAID');
                $this->db->where('id', (int) $bill->id)->update('acc_pembelian', [
                    'total_terbayar_orig' => $newTerbayar,
                    'sisa_hutang_orig'    => $newSisaOrig,
                    'sisa_hutang_idr'     => round($newSisaOrig * (float) ($bill->kurs ?: 1.0), 2),
                    'status_bayar'        => $newStatus,
                    'updated_at'          => date('Y-m-d H:i:s'),
                ]);
                if ($newStatus !== 'PAID' && !empty($bill->id_tagihan_ekspedisi) && $this->_colExistsDirect('tagihan_ekspedisi', 'status_bayar')) {
                    @$this->db->where('id_tagihan', (int) $bill->id_tagihan_ekspedisi)->update('tagihan_ekspedisi', ['status_bayar' => 'belum_dibayar']);
                }
            }
        }

        $this->db->where('id', (int) $pay->id)->update('acc_pembayaran_hutang', [
            'status'      => 'VOID',
            'void_by'     => $userId,
            'void_at'     => date('Y-m-d H:i:s'),
            'void_reason' => $reason,
        ]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal membatalkan pembayaran hutang.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_pembayaran' => $pay->no_pembayaran];
    }

    public function getApAging($asOfDate)
    {
        $asOf    = $asOfDate ?: date('Y-m-d');
        $rawRows = $this->db->select('id, no_bill, no_faktur_supplier, tgl_bill, tgl_jatuh_tempo, nama_pemasok, sumber_pemasok, currency_code, kurs, hutang_bayar_orig, sisa_hutang_orig')
            ->from('acc_pembelian')
            ->where('status_posting', 'POSTED')
            ->where('hutang_bayar_orig >', 0.01)
            ->where('tgl_bill <=', $asOf)
            ->order_by('nama_pemasok', 'ASC')
            ->order_by('tgl_jatuh_tempo', 'ASC')
            ->get()
            ->result();

        // Historical as-of-date reconstruction: subtract payments, returns & DP allocations dated <= asOf
        $paidMap = [];
        if ($this->_tableExistsDirect('acc_pembayaran_hutang_detail') && $this->_tableExistsDirect('acc_pembayaran_hutang')) {
            $pRows = $this->db->select('d.id_pembelian, COALESCE(SUM(d.jumlah_bayar_orig), 0) AS paid', false)
                ->from('acc_pembayaran_hutang_detail d')
                ->join('acc_pembayaran_hutang p', 'p.id = d.id_pembayaran', 'inner')
                ->where('p.status', 'POSTED')->where('p.tgl_pembayaran <=', $asOf)
                ->group_by('d.id_pembelian')->get()->result();
            foreach ($pRows as $pr) {
                $paidMap[(int) $pr->id_pembelian] = round((float) $pr->paid, 2);
            }
        }
        if ($this->_tableExistsDirect('acc_uang_muka_alokasi')) {
            $dpRows = $this->db->select('id_dokumen, COALESCE(SUM(nominal_pakai_orig), 0) AS dp_paid', false)
                ->where('tipe_dokumen', 'PEMBELIAN')->where('status', 'POSTED')->where('tgl_alokasi <=', $asOf)
                ->group_by('id_dokumen')->get('acc_uang_muka_alokasi')->result();
            foreach ($dpRows as $dr) {
                $paidMap[(int) $dr->id_dokumen] = round(($paidMap[(int) $dr->id_dokumen] ?? 0.0) + (float) $dr->dp_paid, 2);
            }
        }
        $retMap = [];
        if ($this->_tableExistsDirect('acc_retur_pembelian')) {
            $rRows = $this->db->select('id_pembelian, COALESCE(SUM(total_retur_orig), 0) AS ret_orig', false)
                ->where('status', 'POSTED')->where('tgl_retur <=', $asOf)
                ->group_by('id_pembelian')->get('acc_retur_pembelian')->result();
            foreach ($rRows as $rr) {
                $retMap[(int) $rr->id_pembelian] = round((float) $rr->ret_orig, 2);
            }
        }

        $asTs    = strtotime($asOf);
        $summary = ['not_due' => 0.0, 'd1_30' => 0.0, 'd31_60' => 0.0, 'd61_90' => 0.0, 'd90_plus' => 0.0, 'total' => 0.0];
        $rows    = [];

        foreach ($rawRows as $r) {
            $paidAsOf = $paidMap[(int) $r->id] ?? 0.0;
            $retAsOf  = $retMap[(int) $r->id] ?? 0.0;
            $sisaOrig = round(max(0.0, (float) $r->hutang_bayar_orig - $paidAsOf - $retAsOf), 2);
            if ($sisaOrig <= 0.01) {
                continue;
            }
            $r->sisa_hutang_orig = $sisaOrig;

            $dueStr = !empty($r->tgl_jatuh_tempo) ? $r->tgl_jatuh_tempo : $r->tgl_bill;
            $days   = (int) floor(($asTs - strtotime($dueStr)) / 86400);
            $sisa   = round($sisaOrig * (float) ($r->kurs ?: 1.0), 2);
            $r->overdue_days = $days;
            $r->sisa_idr     = $sisa;
            if ($days <= 0) {
                $r->bucket = 'not_due';
                $summary['not_due'] = round($summary['not_due'] + $sisa, 2);
            } elseif ($days <= 30) {
                $r->bucket = 'd1_30';
                $summary['d1_30'] = round($summary['d1_30'] + $sisa, 2);
            } elseif ($days <= 60) {
                $r->bucket = 'd31_60';
                $summary['d31_60'] = round($summary['d31_60'] + $sisa, 2);
            } elseif ($days <= 90) {
                $r->bucket = 'd61_90';
                $summary['d61_90'] = round($summary['d61_90'] + $sisa, 2);
            } else {
                $r->bucket = 'd90_plus';
                $summary['d90_plus'] = round($summary['d90_plus'] + $sisa, 2);
            }
            $summary['total'] = round($summary['total'] + $sisa, 2);
            $rows[] = $r;
        }

        return ['as_of' => $asOf, 'rows' => $rows, 'summary' => $summary];
    }

    /* =========================================================================
       RETUR PEMBELIAN (DEBIT NOTE)
       ========================================================================= */

    public function getPurchaseReturnList($filters = [])
    {
        $this->db->select('r.*, ap.no_bill, g.nama_gudang, jh.no_jurnal')
            ->from('acc_retur_pembelian r')
            ->join('acc_pembelian ap', 'ap.id = r.id_pembelian', 'left')
            ->join('gudang g', 'g.id_gudang = r.id_gudang', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = r.id_jurnal', 'left');
        if (!empty($filters['tgl_dari'])) {
            $this->db->where('r.tgl_retur >=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $this->db->where('r.tgl_retur <=', $filters['tgl_sampai']);
        }
        return $this->db->order_by('r.tgl_retur', 'DESC')->order_by('r.id', 'DESC')->limit(200)->get()->result();
    }

    public function getPurchaseReturnById($id)
    {
        $hdr = $this->db->select('r.*, ap.no_bill, g.nama_gudang, jh.no_jurnal')
            ->from('acc_retur_pembelian r')
            ->join('acc_pembelian ap', 'ap.id = r.id_pembelian', 'left')
            ->join('gudang g', 'g.id_gudang = r.id_gudang', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = r.id_jurnal', 'left')
            ->where('r.id', (int) $id)
            ->get()
            ->row();
        if (!$hdr) {
            return null;
        }
        $hdr->lines = $this->db->where('id_retur', (int) $id)->get('acc_retur_pembelian_detail')->result();
        return $hdr;
    }

    public function postPurchaseReturn(array $h, array $items, $userId, $accEngine, $invVal)
    {
        $idEdit   = (int) ($h['id'] ?? 0);
        $idBill   = (int) ($h['id_pembelian'] ?? 0);
        $idGudang = (int) ($h['id_gudang'] ?? 0);
        $tgl      = !empty($h['tgl_retur']) ? date('Y-m-d', strtotime($h['tgl_retur'])) : date('Y-m-d');
        $bill     = $this->getBillFull($idBill);
        if (!$bill || $bill->status_posting !== 'POSTED') {
            return ['ok' => false, 'error' => 'Pilih Faktur Pembelian berstatus POSTED.'];
        }
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $existing = null;
        if ($idEdit > 0) {
            $existing = $this->getPurchaseReturnById($idEdit);
            if (!$existing || $existing->status !== 'POSTED') {
                return ['ok' => false, 'error' => 'Retur pembelian tidak ditemukan atau sudah VOID.'];
            }
            $oldPer = $accEngine->assertPeriodOpen($existing->tgl_retur);
            if (!$oldPer['ok']) {
                return ['ok' => false, 'error' => 'Periode tanggal retur lama (' . $existing->tgl_retur . ') sudah ditutup.'];
            }
        }

        $kurs    = max(0.000001, (float) $bill->kurs);
        $dppOrig = 0.0;
        $clean   = [];
        foreach ($items as $it) {
            $qty = round(max(0.0, (float) ($it['qty_retur'] ?? 0)), 4);
            $hrg = round(max(0.0, (float) ($it['harga_satuan_orig'] ?? 0)), 4);
            if ($qty <= 0) {
                continue;
            }
            $sub     = round($qty * $hrg, 2);
            $dppOrig = round($dppOrig + $sub, 2);
            $clean[] = [
                'id_pembelian_detail' => (int) ($it['id_pembelian_detail'] ?? 0),
                'id_barang'           => !empty($it['id_barang']) ? (int) $it['id_barang'] : null,
                'nama_item'           => trim((string) ($it['nama_item'] ?? 'Retur Item')),
                'no_batch'            => trim((string) ($it['no_batch'] ?? '')) ?: null,
                'id_coa'              => !empty($it['id_coa']) ? (int) $it['id_coa'] : null,
                'qty_retur'           => $qty,
                'harga_satuan_orig'   => $hrg,
                'subtotal_orig'       => $sub,
                'subtotal_idr'        => round($sub * $kurs, 2),
            ];
        }
        if (empty($clean)) {
            return ['ok' => false, 'error' => 'Isi minimal 1 baris barang retur dengan Qty > 0.'];
        }

        // Cap return quantities per bill line against remaining unreturned bill qty
        $billQtyMap = [];
        foreach (($bill->lines ?? []) as $bl) {
            $billQtyMap[(int) $bl->id] = (float) $bl->qty;
        }
        $prevRetMap = [];
        $this->db->select('d.id_pembelian_detail, COALESCE(SUM(d.qty_retur), 0) AS q', false)
            ->from('acc_retur_pembelian_detail d')
            ->join('acc_retur_pembelian r', 'r.id = d.id_retur', 'inner')
            ->where('r.id_pembelian', $idBill)->where('r.status', 'POSTED');
        if ($existing) {
            $this->db->where('r.id !=', (int) $existing->id);
        }
        $prevRows = $this->db->group_by('d.id_pembelian_detail')->get()->result();
        foreach ($prevRows as $pr) {
            $prevRetMap[(int) $pr->id_pembelian_detail] = (float) $pr->q;
        }
        foreach ($clean as $cl) {
            $did = (int) $cl['id_pembelian_detail'];
            if ($did > 0 && isset($billQtyMap[$did])) {
                $availQty = round($billQtyMap[$did] - ($prevRetMap[$did] ?? 0.0), 4);
                if ($cl['qty_retur'] > $availQty + 0.0001) {
                    return ['ok' => false, 'error' => 'Qty retur untuk ' . $cl['nama_item'] . ' melebihi sisa qty faktur (' . $availQty . ').'];
                }
            }
        }

        $calc = self::calculateBillTotals(
            $dppOrig,
            0,
            0,
            (int) $bill->is_kena_ppn === 1,
            (int) $bill->is_impor === 1,
            (int) $bill->gunakan_dpp_nilai_lain === 1,
            (float) $bill->tarif_ppn,
            'NONE',
            0,
            $kurs,
            11,
            12,
            (string) ($bill->mode_pajak ?? 'PPN_EXCLUDE')
        );

        $totReturOrig = $calc['grand_total_orig'];
        $availSisaBill = (float) $bill->sisa_hutang_orig;
        if ($existing && (int) $existing->id_pembelian === $idBill) {
            $availSisaBill = round($availSisaBill + (float) $existing->total_retur_orig, 2);
        }
        if ($totReturOrig > ($availSisaBill + 0.01)) {
            return ['ok' => false, 'error' => 'Nilai retur melebihi sisa hutang faktur ini.'];
        }

        $this->db->trans_begin();

        if ($existing) {
            if (!empty($existing->id_jurnal)) {
                $vOld = $accEngine->voidJournal((int) $existing->id_jurnal, 'Revisi Retur Pembelian ' . $existing->no_retur, $existing->tgl_retur, false);
                if (!$vOld['ok']) {
                    $this->db->trans_rollback();
                    return $vOld;
                }
            }
            foreach (($existing->lines ?? []) as $ol) {
                if (!empty($ol->id_barang)) {
                    $uc = (float) $ol->qty_retur > 0 ? round((float) $ol->hpp_keluar_idr / (float) $ol->qty_retur, 4) : 0.0;
                    $invVal->recordStockIn([
                        'tgl_transaksi' => $existing->tgl_retur,
                        'id_barang'     => (int) $ol->id_barang,
                        'id_gudang'     => (int) $existing->id_gudang,
                        'jenis_mutasi'  => 'RETUR_IN',
                        'sumber_modul'  => 'REVISI_RETUR_BELI',
                        'sumber_id'     => (int) $existing->id,
                        'sumber_no'     => $existing->no_retur,
                        'unit_cost_idr' => $uc,
                        'qty'           => (float) $ol->qty_retur,
                        'keterangan'    => 'Revisi Retur Beli ' . $existing->no_retur,
                        'created_by'    => $userId,
                    ], false);
                }
            }
            $oldBillRow = $this->db->where('id', (int) $existing->id_pembelian)->get('acc_pembelian')->row();
            if ($oldBillRow) {
                $revRet  = round(max(0.0, (float) $oldBillRow->total_retur_orig - (float) $existing->total_retur_orig), 2);
                $revSisa = round(max(0.0, (float) $oldBillRow->hutang_bayar_orig - (float) $oldBillRow->total_terbayar_orig - $revRet), 2);
                $revSt   = ((float) $oldBillRow->total_terbayar_orig <= 0.01 && $revRet <= 0.01) ? 'UNPAID' : ($revSisa <= 0.01 ? 'PAID' : 'PARTIAL');
                $this->db->where('id', (int) $oldBillRow->id)->update('acc_pembelian', [
                    'total_retur_orig' => $revRet,
                    'sisa_hutang_orig' => $revSisa,
                    'sisa_hutang_idr'  => round($revSisa * (float) ($oldBillRow->kurs ?: 1.0), 2),
                    'status_bayar'     => $revSt,
                ]);
            }
            $this->db->where('id_retur', (int) $existing->id)->delete('acc_retur_pembelian_detail');
            $bill = $this->getBillFull($idBill);
        }

        $setting = $accEngine->getSetting();
        $prefix  = ($setting && !empty($setting->prefix_retur_beli)) ? $setting->prefix_retur_beli : 'RB';
        $noRet   = $existing ? $existing->no_retur : $accEngine->generateNoDokumen('RETUR_BELI', $prefix, $tgl);
        $now     = date('Y-m-d H:i:s');

        $rbData = [
            'no_retur'         => $noRet,
            'tgl_retur'        => $tgl,
            'id_pembelian'     => $idBill,
            'sumber_pemasok'   => $bill->sumber_pemasok,
            'id_pemasok'       => (int) $bill->id_pemasok,
            'nama_pemasok'     => $bill->nama_pemasok,
            'id_gudang'        => $idGudang ?: (int) ($bill->id_gudang ?: 1),
            'currency_code'    => $bill->currency_code,
            'kurs'             => $kurs,
            'dpp_retur_orig'   => $calc['dpp_orig'],
            'ppn_retur_orig'   => $calc['ppn_orig'],
            'total_retur_orig' => $totReturOrig,
            'dpp_retur_idr'    => $calc['dpp_idr'],
            'ppn_retur_idr'    => $calc['ppn_idr'],
            'total_retur_idr'  => $calc['grand_total_idr'],
            'status'           => 'POSTED',
            'catatan'          => trim((string) ($h['catatan'] ?? '')) ?: null,
        ];
        if ($existing) {
            $idRet = (int) $existing->id;
            $this->db->where('id', $idRet)->update('acc_retur_pembelian', $rbData);
        } else {
            $rbData['created_by'] = $userId;
            $rbData['created_at'] = $now;
            $this->db->insert('acc_retur_pembelian', $rbData);
            $idRet = (int) $this->db->insert_id();
        }

        $coaHutang  = (int) ($bill->id_coa_hutang ?: $accEngine->getDefaultCoaId('coa_hutang_usaha'));
        $coaPpnIn   = $accEngine->getDefaultCoaId('coa_ppn_masukan');
        $coaSelRow  = $this->db->select('id')->where('kode_akun', '5-1002')->get('acc_coa')->row();
        $coaSelId   = $coaSelRow ? (int) $coaSelRow->id : (int) $accEngine->getDefaultCoaId('coa_selisih_stok');

        $jLines = [
            [
                'id_coa'        => $coaHutang,
                'debit_idr'     => $calc['grand_total_idr'],
                'kredit_idr'    => 0,
                'currency_code' => $bill->currency_code,
                'kurs'          => $kurs,
                'debit_orig'    => $totReturOrig,
                'tipe_kontak'   => 'SUPPLIER',
                'id_kontak'     => (int) $bill->id_pemasok,
                'keterangan'    => 'Pengurang Hutang Retur ' . $noRet,
            ],
        ];

        foreach ($clean as $cl) {
            $hppKeluar = 0.0;
            if (!empty($cl['id_barang'])) {
                $outRes = $invVal->recordStockOut([
                    'tgl_transaksi' => $tgl,
                    'id_barang'     => (int) $cl['id_barang'],
                    'id_gudang'     => $idGudang ?: (int) ($bill->id_gudang ?: 1),
                    'no_batch'      => $cl['no_batch'] ?? null,
                    'jenis_mutasi'  => 'RETUR_OUT',
                    'sumber_modul'  => 'RETUR_PEMBELIAN',
                    'sumber_id'     => $idRet,
                    'sumber_no'     => $noRet,
                    'qty'           => $cl['qty_retur'],
                    'allow_expired' => true,
                    'keterangan'    => 'Retur Pembelian ' . $noRet,
                    'created_by'    => $userId,
                ], false);
                if (empty($outRes['ok'])) {
                    $this->db->trans_rollback();
                    return ['ok' => false, 'error' => $outRes['error'] ?? ('Stok tidak mencukupi untuk retur pembelian item ' . $cl['nama_item'] . '.')];
                }
                $hppKeluar = (float) $outRes['total_cost'];
                if ($hppKeluar <= 0) {
                    $hppKeluar = $cl['subtotal_idr'];
                }
                $invCoa = (int) ($cl['id_coa'] ?: $invVal->getItemInventoryCoaId((int) $cl['id_barang']));
                $jLines[] = ['id_coa' => $invCoa, 'debit_idr' => 0, 'kredit_idr' => $hppKeluar, 'keterangan' => 'Stok Keluar Retur ' . $cl['nama_item']];
                $var = round($cl['subtotal_idr'] - $hppKeluar, 2);
                if ($var > 0.01 && $coaSelId) {
                    $jLines[] = ['id_coa' => $coaSelId, 'debit_idr' => 0, 'kredit_idr' => $var, 'keterangan' => 'Selisih Cost Retur Beli'];
                } elseif ($var < -0.01 && $coaSelId) {
                    $jLines[] = ['id_coa' => $coaSelId, 'debit_idr' => abs($var), 'kredit_idr' => 0, 'keterangan' => 'Selisih Cost Retur Beli'];
                }
            } else {
                $expCoa = (int) ($cl['id_coa'] ?: $coaSelId);
                $jLines[] = ['id_coa' => $expCoa, 'debit_idr' => 0, 'kredit_idr' => $cl['subtotal_idr'], 'keterangan' => 'Retur Biaya ' . $cl['nama_item']];
            }
            $cl['id_retur']       = $idRet;
            $cl['hpp_keluar_idr'] = $hppKeluar;
            $this->db->insert('acc_retur_pembelian_detail', $cl);
        }

        if ($calc['ppn_idr'] > 0 && $coaPpnIn) {
            $jLines[] = ['id_coa' => $coaPpnIn, 'debit_idr' => 0, 'kredit_idr' => $calc['ppn_idr'], 'keterangan' => 'Koreksi PPN Masukan ' . $noRet];
        }

        $jRes = $accEngine->postJournal([
            'tgl_jurnal'    => $tgl,
            'sumber_modul'  => 'RETUR_PEMBELIAN',
            'sumber_id'     => $idRet,
            'sumber_no'     => $noRet,
            'deskripsi'     => 'Retur Pembelian ' . $noRet . ' atas ' . $bill->no_bill,
            'currency_code' => $bill->currency_code,
            'kurs'          => $kurs,
            'is_auto'       => 1,
            'created_by'    => $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }

        $newRetTot = round((float) $bill->total_retur_orig + $totReturOrig, 2);
        $newSisa   = round(max(0.0, (float) $bill->hutang_bayar_orig - (float) $bill->total_terbayar_orig - $newRetTot), 2);
        $newSt     = $newSisa <= 0.01 ? 'PAID' : (((float) $bill->total_terbayar_orig > 0 || $newRetTot > 0) ? 'PARTIAL' : 'UNPAID');

        $this->db->where('id', $idBill)->update('acc_pembelian', [
            'total_retur_orig' => $newRetTot,
            'sisa_hutang_orig' => $newSisa,
            'sisa_hutang_idr'  => round($newSisa * $kurs, 2),
            'status_bayar'     => $newSt,
        ]);
        $this->db->where('id', $idRet)->update('acc_retur_pembelian', ['id_jurnal' => (int) $jRes['id_jurnal']]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal memposting retur pembelian.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idRet, 'no_retur' => $noRet, 'id_jurnal' => (int) $jRes['id_jurnal'], 'revised' => (bool) $existing];
    }

    public function voidPurchaseReturn($idRet, $reason, $userId, $accEngine, $invVal)
    {
        $ret = $this->getPurchaseReturnById($idRet);
        if (!$ret || $ret->status === 'VOID') {
            return ['ok' => false, 'error' => 'Retur pembelian tidak ditemukan atau sudah VOID.'];
        }
        $this->db->trans_begin();
        if (!empty($ret->id_jurnal)) {
            $vRes = $accEngine->voidJournal((int) $ret->id_jurnal, $reason, $ret->tgl_retur, false);
            if (!$vRes['ok']) {
                $this->db->trans_rollback();
                return $vRes;
            }
        }
        foreach ($ret->lines as $l) {
            if (!empty($l->id_barang)) {
                $uc = (float) $l->qty_retur > 0 ? round((float) $l->hpp_keluar_idr / (float) $l->qty_retur, 4) : 0.0;
                $invVal->recordStockIn([
                    'tgl_transaksi' => $ret->tgl_retur,
                    'id_barang'     => (int) $l->id_barang,
                    'id_gudang'     => (int) $ret->id_gudang,
                    'jenis_mutasi'  => 'RETUR_IN',
                    'sumber_modul'  => 'VOID_RETUR_BELI',
                    'sumber_id'     => (int) $ret->id,
                    'sumber_no'     => $ret->no_retur,
                    'unit_cost_idr' => $uc,
                    'qty'           => (float) $l->qty_retur,
                    'keterangan'    => 'Void Retur Beli ' . $ret->no_retur,
                ], false);
            }
        }
        $bill = $this->db->where('id', (int) $ret->id_pembelian)->get('acc_pembelian')->row();
        if ($bill) {
            $newRet = round(max(0.0, (float) $bill->total_retur_orig - (float) $ret->total_retur_orig), 2);
            $newSisa = round(max(0.0, (float) $bill->hutang_bayar_orig - (float) $bill->total_terbayar_orig - $newRet), 2);
            $newSt = ((float) $bill->total_terbayar_orig <= 0.01 && $newRet <= 0.01) ? 'UNPAID' : ($newSisa <= 0.01 ? 'PAID' : 'PARTIAL');
            $this->db->where('id', (int) $bill->id)->update('acc_pembelian', [
                'total_retur_orig' => $newRet,
                'sisa_hutang_orig' => $newSisa,
                'sisa_hutang_idr'  => round($newSisa * (float) ($bill->kurs ?: 1.0), 2),
                'status_bayar'     => $newSt,
            ]);
        }
        $this->db->where('id', (int) $ret->id)->update('acc_retur_pembelian', [
            'status'      => 'VOID',
            'void_by'     => $userId,
            'void_at'     => date('Y-m-d H:i:s'),
            'void_reason' => $reason,
        ]);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal membatalkan retur pembelian.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_retur' => $ret->no_retur];
    }
}
