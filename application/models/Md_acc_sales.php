<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_sales
 * Single-Source-of-Truth Sales, AR Payments, Sales Returns & Customer Tax Synchronization
 * Operates directly on existing `invoice`, `detail_barang_invoice`, `customer`,
 * `po_masuk`, and `pengeluaran_barang` tables + new `acc_pembayaran_piutang*` & `acc_retur_penjualan*`.
 */
class Md_acc_sales extends CI_Model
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
        log_message('error', 'Md_acc_sales DDL failed: ' . $this->lastSchemaError);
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

        // 1. Non-destructive column upgrades on `invoice`
        $this->_addColumnsIfMissing('invoice', [
            'id_po_masuk'           => "INT(11) NULL DEFAULT NULL",
            'tgl_jatuh_tempo'       => "DATE NULL DEFAULT NULL",
            'currency_code'         => "VARCHAR(10) NOT NULL DEFAULT 'IDR'",
            'kurs'                  => "DECIMAL(18,6) NOT NULL DEFAULT 1.000000",
            'subtotal_dec'          => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'diskon_dec'            => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'dpp_dec'               => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'dpp_nilai_lain_dec'    => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'ppn_dec'               => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'ongkir_dec'            => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'grand_total_dec'       => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'piutang_tagih_dec'     => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'total_terbayar_dec'    => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'total_retur_dec'       => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'sisa_piutang_dec'      => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'kode_trx_pajak'        => "VARCHAR(5) NOT NULL DEFAULT '04'",
            'ppn_dipungut_pemungut' => "TINYINT(1) NOT NULL DEFAULT 0",
            'status_posting'        => "ENUM('DRAFT','POSTED','VOID') NOT NULL DEFAULT 'DRAFT'",
            'status_bayar'          => "ENUM('UNPAID','PARTIAL','PAID') NOT NULL DEFAULT 'UNPAID'",
            'id_jurnal'             => "INT(11) UNSIGNED NULL DEFAULT NULL",
            'id_jurnal_hpp'         => "INT(11) UNSIGNED NULL DEFAULT NULL",
            'id_faktur_pajak'       => "INT(11) UNSIGNED NULL DEFAULT NULL",
            'catatan'               => "TEXT NULL",
            'posted_by'             => "INT(11) NULL DEFAULT NULL",
            'posted_at'             => "DATETIME NULL DEFAULT NULL",
            'void_by'               => "INT(11) NULL DEFAULT NULL",
            'void_at'               => "DATETIME NULL DEFAULT NULL",
            'void_reason'           => "VARCHAR(255) NULL DEFAULT NULL",
            'jenis_faktur'          => "ENUM('REGULER','FAKTUR_DIMUKA','PROFORMA') NOT NULL DEFAULT 'REGULER'",
            'mode_pajak'            => "ENUM('PPN_EXCLUDE','PPN_INCLUDE','NON_PPN') NOT NULL DEFAULT 'PPN_EXCLUDE'",
            'id_faktur_induk'       => "INT(11) NULL DEFAULT NULL",
            'dp_potong_dec'         => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'default_print_template'=> "VARCHAR(40) NOT NULL DEFAULT 'ppn_ttd_cap'",
        ]);

        // 2. Non-destructive column upgrades on `customer`
        $this->_addColumnsIfMissing('customer', [
            'npwp_16'                => "VARCHAR(30) NULL DEFAULT NULL",
            'nik'                    => "VARCHAR(30) NULL DEFAULT NULL",
            'nitku_22'               => "VARCHAR(35) NULL DEFAULT NULL",
            'jenis_id_pajak'         => "VARCHAR(15) NOT NULL DEFAULT 'TIN'",
            'status_pkp'             => "TINYINT(1) NOT NULL DEFAULT 1",
            'kode_trx_pajak_default' => "VARCHAR(5) NOT NULL DEFAULT '04'",
            'alamat_pajak'           => "TEXT NULL",
            'email_pajak'            => "VARCHAR(120) NULL DEFAULT NULL",
            'limit_kredit'           => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'termin_hari'            => "INT(11) NOT NULL DEFAULT 30",
        ]);

        // 3. acc_pembayaran_piutang
        if (!$this->_tableExistsDirect('acc_pembayaran_piutang')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pembayaran_piutang` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_pembayaran` VARCHAR(60) NOT NULL,
                `tgl_pembayaran` DATE NOT NULL,
                `id_customer` INT(11) NOT NULL,
                `id_coa_kas_bank` INT(11) UNSIGNED NOT NULL,
                `metode_bayar` VARCHAR(30) NOT NULL DEFAULT 'TRANSFER',
                `no_referensi` VARCHAR(100) NULL DEFAULT NULL,
                `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
                `kurs` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `total_diterima_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_diterima_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_potongan_pph_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `jenis_pph` VARCHAR(15) NULL DEFAULT NULL,
                `biaya_bank_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `potongan_penjualan_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `selisih_kurs_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_alokasi_piutang_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `keterangan` TEXT NULL,
                `status` ENUM('POSTED','VOID') NOT NULL DEFAULT 'POSTED',
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `void_by` INT(11) NULL DEFAULT NULL,
                `void_at` DATETIME NULL DEFAULT NULL,
                `void_reason` VARCHAR(255) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_ar_no` (`no_pembayaran`),
                KEY `idx_acc_ar_cust` (`id_customer`, `tgl_pembayaran`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }
        $this->_addColumnsIfMissing('acc_pembayaran_piutang', [
            'potongan_penjualan_idr' => "DECIMAL(18,2) NOT NULL DEFAULT 0.00 AFTER `biaya_bank_idr`",
        ]);

        // 4. acc_pembayaran_piutang_detail
        if (!$this->_tableExistsDirect('acc_pembayaran_piutang_detail')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pembayaran_piutang_detail` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_pembayaran` INT(11) UNSIGNED NOT NULL,
                `id_invoice` INT(11) NOT NULL,
                `jumlah_bayar_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `jumlah_bayar_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `kurs_invoice` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `kurs_bayar` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `selisih_kurs_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                PRIMARY KEY (`id`),
                KEY `idx_acc_ard_pay` (`id_pembayaran`),
                KEY `idx_acc_ard_inv` (`id_invoice`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 5. acc_retur_penjualan
        if (!$this->_tableExistsDirect('acc_retur_penjualan')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_retur_penjualan` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_retur` VARCHAR(60) NOT NULL,
                `tgl_retur` DATE NOT NULL,
                `id_invoice` INT(11) NOT NULL,
                `id_customer` INT(11) NOT NULL,
                `id_gudang` INT(11) NOT NULL,
                `alasan` TEXT NULL,
                `dpp_retur_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `ppn_retur_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_retur_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_hpp_retur_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `status` ENUM('POSTED','VOID') NOT NULL DEFAULT 'POSTED',
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `void_by` INT(11) NULL DEFAULT NULL,
                `void_at` DATETIME NULL DEFAULT NULL,
                `void_reason` VARCHAR(255) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_rj_no` (`no_retur`),
                KEY `idx_acc_rj_inv` (`id_invoice`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 6. acc_retur_penjualan_detail
        if (!$this->_tableExistsDirect('acc_retur_penjualan_detail')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_retur_penjualan_detail` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_retur` INT(11) UNSIGNED NOT NULL,
                `id_barang` INT(11) NOT NULL,
                `qty` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `harga_satuan_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `subtotal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `hpp_unit_idr` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `hpp_total_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                PRIMARY KEY (`id`),
                KEY `idx_acc_rjd_hdr` (`id_retur`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 7. acc_kwitansi_manual (Non-Journal Receipt Archive for DP / Cicilan / Pelunasan / Manual)
        if (!$this->_tableExistsDirect('acc_kwitansi_manual')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_kwitansi_manual` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_kwitansi` VARCHAR(60) NOT NULL,
                `tgl_kwitansi` DATE NOT NULL,
                `kategori` ENUM('DP','CICILAN','PELUNASAN','LAINNYA') NOT NULL DEFAULT 'DP',
                `jenis_rekening` ENUM('PPN','NON_PPN') NOT NULL DEFAULT 'PPN',
                `id_invoice` INT(11) NULL DEFAULT NULL,
                `id_customer` INT(11) NULL DEFAULT NULL,
                `terima_dari` VARCHAR(220) NOT NULL,
                `no_referensi` VARCHAR(100) NULL DEFAULT NULL,
                `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
                `nominal` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `untuk_pembayaran` TEXT NOT NULL,
                `catatan` VARCHAR(255) NULL DEFAULT NULL,
                `status` ENUM('AKTIF','BATAL') NOT NULL DEFAULT 'AKTIF',
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_kwt_no` (`no_kwitansi`),
                KEY `idx_acc_kwt_tgl` (`tgl_kwitansi`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }
        $this->_addColumnsIfMissing('acc_kwitansi_manual', [
            'id_invoice'     => "INT(11) NULL DEFAULT NULL AFTER `kategori`",
            'jenis_rekening' => "ENUM('PPN','NON_PPN') NOT NULL DEFAULT 'PPN' AFTER `kategori`",
        ]);

        // 8. acc_invoice_cicilan (Jadwal Jatuh Tempo Bertahap / Cicilan per Invoice)
        if (!$this->_tableExistsDirect('acc_invoice_cicilan')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_invoice_cicilan` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_invoice` INT(11) NOT NULL,
                `termin_ke` INT(11) NOT NULL DEFAULT 1,
                `tgl_jatuh_tempo` DATE NOT NULL,
                `nominal_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `keterangan` VARCHAR(160) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_acc_inv_cicil` (`id_invoice`, `termin_ke`),
                KEY `idx_acc_inv_cicil_jt` (`tgl_jatuh_tempo`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        $db->db_debug        = $origDebug;
        self::$tablesChecked = true;
        return true;
    }

    /* =========================================================================
       PURE TAX & FX HELPERS (UNIT-TESTABLE)
       ========================================================================= */

    public static function parseNominal($val)
    {
        if (is_numeric($val)) {
            return round((float) $val, 2);
        }
        $clean = trim(str_replace(['Rp', 'IDR', ' '], '', (string) $val));
        if ($clean === '') {
            return 0.0;
        }
        // Indonesian formatting: 1.500.000 or 1.500.000,50
        if (strpos($clean, ',') !== false && strpos($clean, '.') !== false) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        } elseif (strpos($clean, '.') !== false && substr_count($clean, '.') > 1) {
            $clean = str_replace('.', '', $clean);
        } elseif (strpos($clean, '.') !== false && strlen(substr($clean, strrpos($clean, '.') + 1)) === 3) {
            $clean = str_replace('.', '', $clean);
        } elseif (strpos($clean, ',') !== false) {
            $clean = str_replace(',', '.', $clean);
        }
        return round((float) $clean, 2);
    }

    public static function calculateInvoiceTax(
        $subtotal,
        $diskon,
        $ongkir,
        $kodeTrxPajak = '04',
        $tarifPpn = 12.0,
        $gunakanDppNilaiLain = true,
        $pembilang = 11,
        $penyebut = 12,
        $modePajak = 'PPN_EXCLUDE',
        $dpPotong = 0.0,
        $precision = 0
    ) {
        $prec   = max(0, (int) $precision);
        $sub    = round(max(0.0, (float) $subtotal), $prec);
        $disc   = round(max(0.0, (float) $diskon), $prec);
        $ong    = round(max(0.0, (float) $ongkir), $prec);
        $net    = round(max(0.0, $sub - $disc), $prec);
        $dp     = round(max(0.0, (float) $dpPotong), $prec);
        $mode   = strtoupper(trim((string) $modePajak));
        if (!in_array($mode, ['PPN_EXCLUDE', 'PPN_INCLUDE', 'NON_PPN'], true)) {
            $mode = 'PPN_EXCLUDE';
        }
        $kode     = str_pad(trim((string) $kodeTrxPajak), 2, '0', STR_PAD_LEFT);
        $rate     = max(0.0, (float) $tarifPpn);
        $pemungut = ($mode !== 'NON_PPN' && in_array($kode, ['02', '03'], true)) ? 1 : 0;
        $ratio    = ($penyebut > 0) ? ((float) $pembilang / (float) $penyebut) : (11.0 / 12.0);

        if ($mode === 'NON_PPN' || in_array($kode, ['07', '08'], true) || $rate == 0.0) {
            $dpp        = $net;
            $dppLain    = 0.0;
            $ppn        = 0.0;
            $grandTotal = round($dpp + $ong, $prec);
            $piutang    = round(max(0.0, $grandTotal - $dp), $prec);
        } elseif ($mode === 'PPN_INCLUDE') {
            $useLain      = ($kode === '04' || ($gunakanDppNilaiLain && $pemungut === 1));
            $effRate      = $useLain ? (($rate / 100.0) * $ratio) : ($rate / 100.0);
            $grossDpp     = round($net / (1.0 + $effRate), $prec);
            $taxableDpp   = round(max(0.0, $grossDpp - $dp), $prec);
            $dpp          = $taxableDpp;
            $dppLainExact = $useLain ? ($dpp * $ratio) : $dpp;
            $dppLain      = round($dppLainExact, $prec);
            $ppn          = ($dp > 0.0) ? round($dppLainExact * ($rate / 100.0), $prec) : round($net - $grossDpp, $prec);
            $grandTotal   = ($dp > 0.0) ? round($dpp + $ppn + $ong, $prec) : round($net + $ong, $prec);
            $piutang      = $pemungut ? round($dpp + $ong, $prec) : round($dpp + $ppn + $ong, $prec);
        } elseif ($kode === '04' || ($gunakanDppNilaiLain && $pemungut === 1)) {
            // UU PPN: DP already taxed on FAKTUR_DIMUKA reduces remaining taxable DPP so PPN is never double-charged
            $dpp          = round(max(0.0, $net - $dp), $prec);
            $dppLainExact = $dpp * $ratio;
            $dppLain      = round($dppLainExact, $prec);
            $ppn          = round($dppLainExact * ($rate / 100.0), $prec);
            $grandTotal   = round($dpp + $ppn + $ong, $prec);
            $piutang      = $pemungut ? round($dpp + $ong, $prec) : $grandTotal;
        } else {
            $dpp        = round(max(0.0, $net - $dp), $prec);
            $dppLain    = $dpp;
            $ppn        = round($dpp * ($rate / 100.0), $prec);
            $grandTotal = round($dpp + $ppn + $ong, $prec);
            $piutang    = $pemungut ? round($dpp + $ong, $prec) : $grandTotal;
        }

        return [
            'subtotal'              => $sub,
            'diskon'                => $disc,
            'dpp'                   => $dpp,
            'dpp_nilai_lain'        => $dppLain,
            'ppn'                   => $ppn,
            'ongkir'                => $ong,
            'dp_potong'             => $dp,
            'grand_total'           => $grandTotal,
            'piutang_tagih'         => $piutang,
            'ppn_dipungut_pemungut' => $pemungut,
            'kode_trx_pajak'        => $mode === 'NON_PPN' ? '00' : $kode,
            'mode_pajak'            => $mode,
        ];
    }

    public static function calculateFxSettlementDiff($amountOrig, $kursInvoice, $kursBayar)
    {
        return round((float) $amountOrig * ((float) $kursBayar - (float) $kursInvoice), 2);
    }

    /**
     * Add N months to YYYY-MM-DD while clamping end-of-month (e.g., 2027-01-31 + 1 month -> 2027-02-28).
     */
    public static function addMonthsSafe($ymd, $months)
    {
        $ts = strtotime((string) $ymd);
        if (!$ts) {
            $ts = time();
        }
        $y = (int) date('Y', $ts);
        $m = (int) date('n', $ts);
        $d = (int) date('j', $ts);
        $totalMonths = ($y * 12 + ($m - 1)) + (int) $months;
        $ny = (int) floor($totalMonths / 12);
        $nm = ($totalMonths % 12) + 1;
        $maxDay = (int) date('t', strtotime(sprintf('%04d-%02d-01', $ny, $nm)));
        $nd = min($d, $maxDay);
        return sprintf('%04d-%02d-%02d', $ny, $nm, $nd);
    }

    /**
     * Generate N monthly installment due dates whose sum equals $totalTagih exactly.
     */
    public static function buildInstallmentSchedule($totalTagih, $tenor, $tglMulai, $isIdr = true)
    {
        $n = max(1, min(60, (int) $tenor));
        $prec = $isIdr ? 0 : 2;
        $tot = round(max(0.0, (float) $totalTagih), $prec);
        $base = $prec === 0 ? floor($tot / $n) : round($tot / $n, 2);
        $rows = [];
        $acc = 0.0;
        for ($i = 1; $i <= $n; $i++) {
            $amt = ($i === $n) ? round(max(0.0, $tot - $acc), $prec) : $base;
            $acc = round($acc + $amt, $prec);
            $rows[] = [
                'termin_ke'       => $i,
                'tgl_jatuh_tempo' => self::addMonthsSafe($tglMulai, $i - 1),
                'nominal_orig'    => $amt,
                'keterangan'      => 'Cicilan ' . $i . '/' . $n,
            ];
        }
        return $rows;
    }

    /**
     * FIFO allocate cumulative invoice payments across installment rows to derive per-termin status.
     */
    public static function allocatePaymentsToInstallments(array $installments, $totalTerbayarOrig, $asOfDate = '')
    {
        $today = ($asOfDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $asOfDate)) ? $asOfDate : date('Y-m-d');
        $rem = max(0.0, round((float) $totalTerbayarOrig, 2));
        $out = [];
        foreach ($installments as $row) {
            $r = is_object($row) ? (array) $row : (array) $row;
            $nom = round(max(0.0, (float) ($r['nominal_orig'] ?? 0)), 2);
            $paid = ($rem > 0.009) ? min($nom, $rem) : 0.0;
            $paid = round($paid, 2);
            $rem = round(max(0.0, $rem - $paid), 2);
            $sisa = round(max(0.0, $nom - $paid), 2);
            $jt = (string) ($r['tgl_jatuh_tempo'] ?? '');
            if ($sisa <= 0.009 && $nom > 0) {
                $st = 'LUNAS';
            } elseif ($paid > 0.009) {
                $st = ($jt !== '' && $jt < $today) ? 'JATUH TEMPO' : 'SEBAGIAN';
            } elseif ($jt !== '' && $jt < $today) {
                $st = 'JATUH TEMPO';
            } else {
                $st = 'BELUM JT';
            }
            $r['terbayar_orig'] = $paid;
            $r['sisa_orig']     = $sisa;
            $r['status_termin'] = $st;
            $out[] = $r;
        }
        return $out;
    }

    /* =========================================================================
       SYNC LEGACY OFFICE INVOICE
       ========================================================================= */

    public function syncLegacyInvoiceToAccounting($idInvoice)
    {
        $inv = $this->db->where('id_invoice', (int) $idInvoice)->get('invoice')->row();
        if (!$inv || (float) $inv->grand_total_dec > 0) {
            return;
        }
        $sub   = self::parseNominal($inv->sub_total);
        $tot   = self::parseNominal($inv->total);
        $ong   = self::parseNominal($inv->ongkir);
        $grand = self::parseNominal($inv->total_keseluruhan);
        if ($grand <= 0) {
            $grand = round($tot + $ong, 2);
        }
        $ppn = max(0.0, round($grand - $sub - $ong, 2));

        $cust   = $this->db->where('id_customer', (int) $inv->id_customer)->get('customer')->row();
        $termin = $cust && !empty($cust->termin_hari) ? (int) $cust->termin_hari : 30;
        $tglInv = !empty($inv->tgl_invoice) && $inv->tgl_invoice !== '0000-00-00' ? $inv->tgl_invoice : date('Y-m-d');
        $jth    = date('Y-m-d', strtotime($tglInv . ' +' . $termin . ' days'));

        $this->db->where('id_invoice', (int) $idInvoice)->update('invoice', [
            'tgl_jatuh_tempo'   => $jth,
            'subtotal_dec'      => $sub > 0 ? $sub : $grand,
            'dpp_dec'           => $sub > 0 ? $sub : $grand,
            'dpp_nilai_lain_dec'=> $sub > 0 ? round($sub * (11 / 12), 2) : 0,
            'ppn_dec'           => $ppn,
            'ongkir_dec'        => $ong,
            'grand_total_dec'   => $grand,
            'piutang_tagih_dec' => $grand,
            'sisa_piutang_dec'  => $grand,
            'kode_trx_pajak'    => $cust && !empty($cust->kode_trx_pajak_default) ? $cust->kode_trx_pajak_default : '04',
        ]);
    }

    /* =========================================================================
       DROPDOWNS & PULL SOURCES (CUSTOMER, PO MASUK, SURAT JALAN)
       ========================================================================= */

    public static function normalizeCustomerName($name)
    {
        $s     = strtolower(trim((string) $name));
        $alnum = preg_replace('/[^a-z0-9]/', '', $s);
        return $alnum !== '' ? $alnum : preg_replace('/\s+/', ' ', $s);
    }

    /**
     * Gabungkan master `customer` (Inventory) dan `pelanggan` (Helpdesk/Marketing),
     * selaras dengan Po_system::getMergedCustomerData().
     * Row yang hanya ada di `pelanggan` diberi id_customer = 'PLG-{id_pelanggan}'
     * dan baru dipromosikan ke tabel `customer` saat benar-benar dipilih & disimpan.
     */
    public static function mergeCustomerSources(array $customerRows, array $pelangganRows)
    {
        $merged     = [];
        $byNormName = [];

        foreach ($customerRows as $c) {
            $nama = trim((string) ($c->nama_customer ?? ''));
            if ($nama === '') {
                continue;
            }
            $key = self::normalizeCustomerName($nama);
            if (isset($byNormName[$key])) {
                $ex = $byNormName[$key];
                if ($ex->alamat_customer === '' && trim((string) ($c->alamat_customer ?? '')) !== '') {
                    $ex->alamat_customer = trim((string) $c->alamat_customer);
                }
                if ($ex->contact === '' && trim((string) ($c->contact ?? '')) !== '') {
                    $ex->contact = trim((string) $c->contact);
                }
                if ($ex->npwp_16 === '' && trim((string) ($c->npwp_16 ?? '')) !== '') {
                    $ex->npwp_16 = trim((string) $c->npwp_16);
                }
                if ($ex->alamat_pajak === '' && trim((string) ($c->alamat_pajak ?? '')) !== '') {
                    $ex->alamat_pajak = trim((string) $c->alamat_pajak);
                }
                continue;
            }
            $item = (object) [
                'id_customer'            => (int) $c->id_customer,
                'id_pelanggan'           => 0,
                'nama_customer'          => $nama,
                'alamat_customer'        => trim((string) ($c->alamat_customer ?? '')),
                'alamat_pajak'           => trim((string) ($c->alamat_pajak ?? '')),
                'contact'                => trim((string) ($c->contact ?? '')),
                'npwp_16'                => trim((string) ($c->npwp_16 ?? '')),
                'nik'                    => trim((string) ($c->nik ?? '')),
                'nitku_22'               => trim((string) ($c->nitku_22 ?? '')),
                'kode_trx_pajak_default' => trim((string) ($c->kode_trx_pajak_default ?? '')) ?: '04',
                'termin_hari'            => (int) (($c->termin_hari ?? 0) ?: 30),
                'source'                 => 'customer',
            ];
            $merged[]         = $item;
            $byNormName[$key] = $item;
        }

        foreach ($pelangganRows as $pl) {
            $namaPl = trim((string) ($pl->identitas_pelanggan ?? ''));
            if ($namaPl === '') {
                continue;
            }
            $key      = self::normalizeCustomerName($namaPl);
            $alamatPl = trim((string) ($pl->alamat ?? ''));
            if ($alamatPl === '' && (!empty($pl->kota) || !empty($pl->provinsi))) {
                $alamatPl = trim((string) ($pl->kota ?? '') . (!empty($pl->provinsi) ? ', ' . $pl->provinsi : ''), ', ');
            }
            $kontakPl        = trim((string) ($pl->kontak ?? ''));
            $cpPl            = trim((string) ($pl->cpname ?? ''));
            $contactCombined = '';
            if ($cpPl !== '' && $kontakPl !== '' && $kontakPl !== '0') {
                $contactCombined = $cpPl . ' (' . $kontakPl . ')';
            } elseif ($kontakPl !== '' && $kontakPl !== '0') {
                $contactCombined = $kontakPl;
            } elseif ($cpPl !== '') {
                $contactCombined = $cpPl;
            }
            $npwpPl        = trim((string) ($pl->npwp ?? ''));
            $alamatPajakPl = trim((string) ($pl->alamat_pengiriman_dokumen ?? '')) ?: $alamatPl;

            if (isset($byNormName[$key])) {
                $ex = $byNormName[$key];
                if ((int) $ex->id_pelanggan <= 0) {
                    $ex->id_pelanggan = (int) ($pl->id_pelanggan ?? 0);
                }
                if ($ex->alamat_customer === '' && $alamatPl !== '') {
                    $ex->alamat_customer = $alamatPl;
                }
                if ($ex->contact === '' && $contactCombined !== '') {
                    $ex->contact = $contactCombined;
                }
                if ($ex->npwp_16 === '' && $npwpPl !== '') {
                    $ex->npwp_16 = $npwpPl;
                }
                if ($ex->alamat_pajak === '' && $alamatPajakPl !== '') {
                    $ex->alamat_pajak = $alamatPajakPl;
                }
            } else {
                $idPlg = (int) ($pl->id_pelanggan ?? 0);
                if ($idPlg <= 0) {
                    continue;
                }
                $newItem = (object) [
                    'id_customer'            => 'PLG-' . $idPlg,
                    'id_pelanggan'           => $idPlg,
                    'nama_customer'          => $namaPl,
                    'alamat_customer'        => $alamatPl,
                    'alamat_pajak'           => $alamatPajakPl,
                    'contact'                => $contactCombined,
                    'npwp_16'                => $npwpPl,
                    'nik'                    => '',
                    'nitku_22'               => '',
                    'kode_trx_pajak_default' => '04',
                    'termin_hari'            => 30,
                    'source'                 => 'pelanggan',
                ];
                $merged[]         = $newItem;
                $byNormName[$key] = $newItem;
            }
        }

        usort($merged, function ($a, $b) {
            return strcasecmp((string) $a->nama_customer, (string) $b->nama_customer);
        });

        return $merged;
    }

    public function getCustomerOptions()
    {
        $customerRows = $this->db->select('id_customer, nama_customer, alamat_customer, alamat_pajak, contact, npwp_16, nik, nitku_22, kode_trx_pajak_default, termin_hari')
            ->from('customer')
            ->where('status', 1)
            ->order_by('nama_customer', 'ASC')
            ->get()
            ->result();

        $pelangganRows = [];
        if ($this->_tableExistsDirect('pelanggan')) {
            $pelangganRows = $this->db->select('id_pelanggan, identitas_pelanggan, alamat, kota, provinsi, npwp, alamat_pengiriman_dokumen, kontak, cpname')
                ->from('pelanggan')
                ->group_start()
                    ->where('status', 1)
                    ->or_where('status', '1')
                    ->or_where('status IS NULL', null, false)
                ->group_end()
                ->order_by('identitas_pelanggan', 'ASC')
                ->get()
                ->result();
        }

        return self::mergeCustomerSources($customerRows, $pelangganRows);
    }

    /**
     * Resolve pilihan dropdown customer: integer id_customer langsung dikembalikan,
     * sedangkan 'PLG-{id_pelanggan}' dipromosikan secara lazy ke tabel `customer`
     * (dengan cek duplikat nama ternormalisasi) agar FK/join accounting tetap utuh.
     */
    public function resolveCustomerId($rawId)
    {
        $raw = trim((string) $rawId);
        if ($raw === '') {
            return 0;
        }
        if (ctype_digit($raw)) {
            return (int) $raw;
        }
        if (!preg_match('/^PLG-(\d+)$/i', $raw, $m)) {
            return 0;
        }
        $idPlg = (int) $m[1];
        if ($idPlg <= 0 || !$this->_tableExistsDirect('pelanggan')) {
            return 0;
        }
        $pl = $this->db->select('id_pelanggan, identitas_pelanggan, alamat, kota, provinsi, npwp, alamat_pengiriman_dokumen, kontak, cpname')
            ->where('id_pelanggan', $idPlg)
            ->get('pelanggan')
            ->row();
        if (!$pl) {
            return 0;
        }
        $nama = trim((string) ($pl->identitas_pelanggan ?? ''));
        if ($nama === '') {
            return 0;
        }
        $targetKey = self::normalizeCustomerName($nama);
        $existing  = $this->db->select('id_customer, nama_customer')
            ->from('customer')
            ->where('status', 1)
            ->get()
            ->result();
        foreach ($existing as $ex) {
            if (self::normalizeCustomerName($ex->nama_customer) === $targetKey) {
                return (int) $ex->id_customer;
            }
        }

        $alamat = trim((string) ($pl->alamat ?? ''));
        if ($alamat === '' && (!empty($pl->kota) || !empty($pl->provinsi))) {
            $alamat = trim((string) ($pl->kota ?? '') . (!empty($pl->provinsi) ? ', ' . $pl->provinsi : ''), ', ');
        }
        $kontak = trim((string) ($pl->kontak ?? ''));
        $cp     = trim((string) ($pl->cpname ?? ''));
        $contactCombined = '';
        if ($cp !== '' && $kontak !== '' && $kontak !== '0') {
            $contactCombined = $cp . ' (' . $kontak . ')';
        } elseif ($kontak !== '' && $kontak !== '0') {
            $contactCombined = $kontak;
        } elseif ($cp !== '') {
            $contactCombined = $cp;
        }
        $npwp        = trim((string) ($pl->npwp ?? ''));
        $alamatPajak = trim((string) ($pl->alamat_pengiriman_dokumen ?? '')) ?: $alamat;

        $this->db->insert('customer', [
            'nama_customer'   => $nama,
            'alamat_customer' => $alamat,
            'contact'         => $contactCombined,
            'npwp_16'         => $npwp !== '' ? $npwp : null,
            'alamat_pajak'    => $alamatPajak !== '' ? $alamatPajak : null,
            'status'          => 1,
        ]);
        return (int) $this->db->insert_id();
    }

    public function getMarketingOptions()
    {
        return $this->db->select('pengguna_id, nama')
            ->from('pengguna')
            ->where('status', 1)
            ->order_by('nama', 'ASC')
            ->get()
            ->result();
    }

    public static function parseSyaratPembayaran($namaSyarat)
    {
        $nama = trim((string) $namaSyarat);
        if ($nama === '') {
            return ['is_manual' => false, 'days' => null];
        }
        if (preg_match('/manual/i', $nama)) {
            return ['is_manual' => true, 'days' => null];
        }
        if (preg_match('/\b(cash|tunai|cod|c\.o\.d)\b/i', $nama)) {
            return ['is_manual' => false, 'days' => 0];
        }
        if (preg_match('/(\d+)/', $nama, $m)) {
            return ['is_manual' => false, 'days' => (int) $m[1]];
        }
        return ['is_manual' => false, 'days' => null];
    }

    public static function resolveDueDate($tglInvoice, $tglJatuhTempoInput, $namaSyarat = '')
    {
        $term  = self::parseSyaratPembayaran($namaSyarat);
        $raw   = trim((string) $tglJatuhTempoInput);
        $valid = ($raw !== '' && $raw !== '0000-00-00' && strtotime($raw) !== false);

        if ($term['is_manual']) {
            return $valid ? date('Y-m-d', strtotime($raw)) : null;
        }
        if ($valid) {
            return date('Y-m-d', strtotime($raw));
        }
        if ($term['days'] !== null) {
            return date('Y-m-d', strtotime($tglInvoice . ' +' . (int) $term['days'] . ' days'));
        }
        return $tglInvoice;
    }

    public static function formatPaymentTermsDisplay($namaSyarat, $tglJatuhTempo, $tglInvoice = '', $lang = 'id')
    {
        $fmtDate = function ($ymd) use ($lang) {
            $ts = strtotime((string) $ymd);
            if (!$ts) {
                return (string) $ymd;
            }
            if (strtolower((string) $lang) === 'en') {
                return date('d M Y', $ts);
            }
            $bln = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
            return date('d', $ts) . ' ' . $bln[(int) date('n', $ts)] . ' ' . date('Y', $ts);
        };

        $term   = self::parseSyaratPembayaran($namaSyarat);
        $dueRaw = trim((string) $tglJatuhTempo);
        $hasDue = ($dueRaw !== '' && $dueRaw !== '0000-00-00' && strtotime($dueRaw) !== false);
        $invRaw = trim((string) $tglInvoice);
        $hasInv = ($invRaw !== '' && $invRaw !== '0000-00-00' && strtotime($invRaw) !== false);

        if ($term['is_manual']) {
            return $hasDue ? $fmtDate($dueRaw) : (trim((string) $namaSyarat) ?: 'Set Manual');
        }
        if ($hasDue) {
            return $fmtDate($dueRaw);
        }
        if ($hasInv && $term['days'] !== null) {
            return $fmtDate(date('Y-m-d', strtotime($invRaw . ' +' . (int) $term['days'] . ' days')));
        }
        if ($hasInv) {
            return $fmtDate($invRaw);
        }
        return trim((string) $namaSyarat) ?: '-';
    }

    public function getSyaratPembayaranOptions()
    {
        $rows = $this->db->where('status', 1)->order_by('id_syarat_pembayaran', 'ASC')->get('syarat_pembayaran')->result();
        $hasManual = false;
        foreach ($rows as $r) {
            if (stripos((string) ($r->nama_syarat_pembayaran ?? ''), 'manual') !== false) {
                $hasManual = true;
                break;
            }
        }
        if (!$hasManual && $this->_tableExistsDirect('syarat_pembayaran')) {
            $this->db->insert('syarat_pembayaran', [
                'nama_syarat_pembayaran' => 'Set Manual',
                'status'                 => 1,
            ]);
            $rows = $this->db->where('status', 1)->order_by('id_syarat_pembayaran', 'ASC')->get('syarat_pembayaran')->result();
        }
        return $rows;
    }

    public function getTarifPajakOptions()
    {
        return $this->db->where('status', 1)->order_by('id_tarif_pajak', 'ASC')->get('tarif_pajak')->result();
    }

    public function getAvailablePoMasuk($idCustomer = 0)
    {
        if (!$this->_tableExistsDirect('po_masuk')) {
            return [];
        }
        $this->db->select('p.id_po, p.no_po, p.tanggal_po, p.id_customer, COALESCE(NULLIF(p.nama_customer, ""), c.nama_customer) AS nama_customer, p.nominal_total_akhir, p.nominal_po, p.status')
            ->from('po_masuk p')
            ->join('customer c', 'c.id_customer = p.id_customer', 'left')
            ->where('p.deleted', 0)
            ->where('p.status !=', 'ditolak');
        if ((int) $idCustomer > 0) {
            $this->db->where('p.id_customer', (int) $idCustomer);
        }
        return $this->db->order_by('p.id_po', 'DESC')->limit(60)->get()->result();
    }

    public function getPoMasukDetail($idPo)
    {
        $po = $this->db->where('id_po', (int) $idPo)->get('po_masuk')->row();
        if (!$po) {
            return null;
        }
        $items = $this->db->select('pi.*, b.kode_barang, b.nama_barang AS master_nama_barang, sb.nama_satuan')
            ->from('po_masuk_item pi')
            ->join('barang b', 'b.id_barang = pi.id_barang', 'left')
            ->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'left')
            ->where('pi.id_po', (int) $idPo)
            ->get()
            ->result();
        return ['po' => $po, 'items' => $items];
    }

    public function getAvailablePengeluaran($idCustomer = 0)
    {
        $this->db->select('pb.id_pengeluaran_barang, pb.no_pengiriman, pb.tgl_keluar, pb.no_po, pb.id_customer, c.nama_customer, g.nama_gudang')
            ->from('pengeluaran_barang pb')
            ->join('customer c', 'c.id_customer = pb.id_customer', 'left')
            ->join('gudang g', 'g.id_gudang = pb.id_gudang', 'left')
            ->where('pb.status', 1)
            ->where('pb.id_invoice IS NULL', null, false)
            ->where('pb.from_invoice IS NULL', null, false);
        if ((int) $idCustomer > 0) {
            $this->db->where('pb.id_customer', (int) $idCustomer);
        }
        return $this->db->order_by('pb.id_pengeluaran_barang', 'DESC')->limit(60)->get()->result();
    }

    public function getPengeluaranDetail($idPb)
    {
        $pb = $this->db->where('id_pengeluaran_barang', (int) $idPb)->get('pengeluaran_barang')->row();
        if (!$pb) {
            return null;
        }
        $items = $this->db->select('dbk.*, b.kode_barang, b.nama_barang, sb.nama_satuan')
            ->from('detail_barang_keluar dbk')
            ->join('barang b', 'b.id_barang = dbk.id_barang', 'left')
            ->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'left')
            ->where('dbk.id_pengeluaran_barang', (int) $idPb)
            ->where('dbk.status', 1)
            ->get()
            ->result();
        return ['pb' => $pb, 'items' => $items];
    }

    /* =========================================================================
       FAKTUR PENJUALAN (INVOICE)
       ========================================================================= */

    public function getAvailableProforma($idCustomer = 0)
    {
        if (!$this->_tableExistsDirect('invoice')) {
            return [];
        }
        $this->db->select("
            i.id_invoice, i.no_invoice, i.tgl_invoice, i.no_po, i.id_customer,
            c.nama_customer, i.currency_code, i.grand_total_dec, i.mode_pajak
        ", false)
            ->from('invoice i')
            ->join('customer c', 'c.id_customer = i.id_customer', 'left')
            ->where('i.status', 1)
            ->where('i.jenis_faktur', 'PROFORMA')
            ->where('i.status_posting !=', 'VOID')
            ->where("NOT EXISTS (SELECT 1 FROM invoice fi WHERE fi.id_faktur_induk = i.id_invoice AND fi.status = 1 AND fi.status_posting != 'VOID')", null, false);
        if ((int) $idCustomer > 0) {
            $this->db->where('i.id_customer', (int) $idCustomer);
        }
        return $this->db->order_by('i.id_invoice', 'DESC')->limit(80)->get()->result();
    }

    public function getInvoiceList($filters = [])
    {
        $safeLegacyTot = "CASE WHEN REPLACE(REPLACE(TRIM(COALESCE(i.total_keseluruhan, '')), '.', ''), ',', '') REGEXP '^[0-9]+$' THEN CAST(REPLACE(REPLACE(TRIM(i.total_keseluruhan), '.', ''), ',', '') AS DECIMAL(18,2)) ELSE 0 END";
        $hasCicilTbl = $this->_tableExistsDirect('acc_invoice_cicilan');
        $cicilCntSql = $hasCicilTbl ? '(SELECT COUNT(1) FROM acc_invoice_cicilan ic WHERE ic.id_invoice = i.id_invoice) AS cicilan_cnt,' : '0 AS cicilan_cnt,';
        $this->db->select("
            i.id_invoice, i.no_invoice, i.tgl_invoice, i.tgl_jatuh_tempo, i.no_po,
            i.id_customer, c.nama_customer, p.nama AS nama_marketing,
            i.currency_code, i.kurs, i.kode_trx_pajak, i.ppn_dipungut_pemungut,
            i.jenis_faktur, i.mode_pajak, i.id_faktur_induk, i.dp_potong_dec, i.default_print_template,
            i.dpp_dec, i.ppn_dec,
            i.status_posting, i.status_bayar, i.status_barang_keluar,
            i.from_pengeluaran_barang, i.id_jurnal, jh.no_jurnal,
            {$cicilCntSql}
            (SELECT fi.id_invoice FROM invoice fi WHERE fi.id_faktur_induk = i.id_invoice AND fi.status = 1 AND fi.status_posting != 'VOID' ORDER BY fi.id_invoice DESC LIMIT 1) AS final_invoice_id,
            (SELECT fi.no_invoice FROM invoice fi WHERE fi.id_faktur_induk = i.id_invoice AND fi.status = 1 AND fi.status_posting != 'VOID' ORDER BY fi.id_invoice DESC LIMIT 1) AS final_no_invoice,
            CASE WHEN i.grand_total_dec > 0 THEN i.grand_total_dec
                 ELSE {$safeLegacyTot}
            END AS eff_grand_total,
            CASE WHEN i.grand_total_dec > 0 THEN i.piutang_tagih_dec
                 ELSE {$safeLegacyTot}
            END AS eff_piutang_tagih,
            i.total_terbayar_dec,
            i.total_retur_dec,
            CASE WHEN i.grand_total_dec > 0 THEN i.sisa_piutang_dec
                 ELSE {$safeLegacyTot}
            END AS eff_sisa_piutang
        ", false)
            ->from('invoice i')
            ->join('customer c', 'c.id_customer = i.id_customer', 'left')
            ->join('pengguna p', 'p.pengguna_id = i.id_marketing', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = i.id_jurnal', 'left')
            ->where('i.status', 1);

        if (!empty($filters['tgl_dari'])) {
            $this->db->where('i.tgl_invoice >=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $this->db->where('i.tgl_invoice <=', $filters['tgl_sampai']);
        }
        if (!empty($filters['status_posting'])) {
            $this->db->where('i.status_posting', strtoupper($filters['status_posting']));
        }
        if (!empty($filters['status_bayar'])) {
            $this->db->where('i.status_bayar', strtoupper($filters['status_bayar']));
        }
        if (!empty($filters['jenis_faktur'])) {
            $this->db->where('i.jenis_faktur', strtoupper($filters['jenis_faktur']));
        } elseif (!empty($filters['exclude_proforma'])) {
            $this->db->where("(i.jenis_faktur IS NULL OR i.jenis_faktur != 'PROFORMA')", null, false);
        }
        if (!empty($filters['proforma_status'])) {
            $pfSt = strtoupper((string) $filters['proforma_status']);
            if ($pfSt === 'VOID') {
                $this->db->where('i.status_posting', 'VOID');
            } elseif ($pfSt === 'CONVERTED') {
                $this->db->where('i.status_posting !=', 'VOID');
                $this->db->where("EXISTS (SELECT 1 FROM invoice fi WHERE fi.id_faktur_induk = i.id_invoice AND fi.status = 1 AND fi.status_posting != 'VOID')", null, false);
            } elseif ($pfSt === 'OPEN') {
                $this->db->where('i.status_posting !=', 'VOID');
                $this->db->where("NOT EXISTS (SELECT 1 FROM invoice fi WHERE fi.id_faktur_induk = i.id_invoice AND fi.status = 1 AND fi.status_posting != 'VOID')", null, false);
            }
        }
        if (!empty($filters['mode_pajak'])) {
            $mpFlt = strtoupper((string) $filters['mode_pajak']);
            if ($mpFlt === 'PPN') {
                $this->db->where_in('i.mode_pajak', ['PPN_EXCLUDE', 'PPN_INCLUDE']);
            } else {
                $this->db->where('i.mode_pajak', $mpFlt);
            }
        }
        if (!empty($filters['keyword'])) {
            $kw = trim($filters['keyword']);
            $this->db->group_start()
                ->like('i.no_invoice', $kw)
                ->or_like('i.no_po', $kw)
                ->or_like('c.nama_customer', $kw)
                ->group_end();
        }

        return $this->db->order_by('i.tgl_invoice', 'DESC')->order_by('i.id_invoice', 'DESC')->limit(250)->get()->result();
    }

    public function getInvoiceStats($filters = [])
    {
        $rows = $this->getInvoiceList($filters);
        $st = [
            'total_cnt'              => count($rows),
            'posted_cnt'             => 0,
            'unpaid_cnt'             => 0,
            'sum_total'              => 0.0,
            'sum_omset_ppn'          => 0.0,
            'sum_omset_non_ppn'      => 0.0,
            'sum_omset_dpp'          => 0.0,
            'cnt_ppn'                => 0,
            'cnt_non_ppn'            => 0,
            'sum_sisa'               => 0.0,
            'sum_terbayar'           => 0.0,
            'proforma_open_cnt'      => 0,
            'proforma_converted_cnt' => 0,
            'proforma_void_cnt'      => 0,
            'proforma_sum_total'     => 0.0,
        ];
        foreach ($rows as $r) {
            $kurs = (float) ($r->kurs ?: 1);
            $jf   = strtoupper((string) ($r->jenis_faktur ?? 'REGULER'));
            $mp   = strtoupper((string) ($r->mode_pajak ?? 'PPN_EXCLUDE'));
            if ($jf === 'PROFORMA') {
                if ($r->status_posting === 'VOID') {
                    $st['proforma_void_cnt']++;
                } elseif (!empty($r->final_invoice_id)) {
                    $st['proforma_converted_cnt']++;
                } else {
                    $st['proforma_open_cnt']++;
                    $st['proforma_sum_total'] = round($st['proforma_sum_total'] + ((float) $r->eff_grand_total * $kurs), 2);
                }
            }
            if ($r->status_posting === 'POSTED' && $jf !== 'PROFORMA') {
                $st['posted_cnt']++;
                $gtIdr  = round((float) $r->eff_grand_total * $kurs, 2);
                $dppVal = ((float) ($r->dpp_dec ?? 0) > 0) ? (float) $r->dpp_dec : (float) $r->eff_grand_total;
                $dppIdr = round($dppVal * $kurs, 2);
                $st['sum_total']     = round($st['sum_total'] + $gtIdr, 2);
                $st['sum_omset_dpp'] = round($st['sum_omset_dpp'] + $dppIdr, 2);
                if ($mp === 'NON_PPN') {
                    $st['cnt_non_ppn']++;
                    $st['sum_omset_non_ppn'] = round($st['sum_omset_non_ppn'] + $dppIdr, 2);
                } else {
                    $st['cnt_ppn']++;
                    $st['sum_omset_ppn'] = round($st['sum_omset_ppn'] + $dppIdr, 2);
                }
                $st['sum_sisa']     = round($st['sum_sisa'] + ((float) $r->eff_sisa_piutang * $kurs), 2);
                $st['sum_terbayar'] = round($st['sum_terbayar'] + ((float) $r->total_terbayar_dec * $kurs), 2);
                if ((float) $r->eff_sisa_piutang > 0.01) {
                    $st['unpaid_cnt']++;
                }
            }
        }
        return $st;
    }

    public function getInvoiceFull($idInvoice, $allowSync = true)
    {
        $inv = $this->db->select('i.*, c.nama_customer, c.alamat_customer, c.contact, c.npwp_16, c.nik, c.nitku_22, c.kode_trx_pajak_default, c.alamat_pajak, sp.nama_syarat_pembayaran, tp.nama_pajak, tp.persentase, p.nama AS nama_marketing, pb_usr.nama AS posted_by_name, jh.no_jurnal, jhp.no_jurnal AS no_jurnal_hpp')
            ->from('invoice i')
            ->join('customer c', 'c.id_customer = i.id_customer', 'left')
            ->join('syarat_pembayaran sp', 'sp.id_syarat_pembayaran = i.id_syarat_pembayaran', 'left')
            ->join('tarif_pajak tp', 'tp.id_tarif_pajak = i.id_tarif_pajak', 'left')
            ->join('pengguna p', 'p.pengguna_id = i.id_marketing', 'left')
            ->join('pengguna pb_usr', 'pb_usr.pengguna_id = i.posted_by', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = i.id_jurnal', 'left')
            ->join('acc_jurnal_header jhp', 'jhp.id = i.id_jurnal_hpp', 'left')
            ->where('i.id_invoice', (int) $idInvoice)
            ->get()
            ->row();
        if (!$inv) {
            return null;
        }
        if ($allowSync && (float) $inv->grand_total_dec <= 0) {
            $this->syncLegacyInvoiceToAccounting((int) $idInvoice);
            return $this->getInvoiceFull($idInvoice, false);
        }

        $inv->items = $this->db->select('dbi.*, b.kode_barang, b.nama_barang, sb.nama_satuan')
            ->from('detail_barang_invoice dbi')
            ->join('barang b', 'b.id_barang = dbi.id_barang', 'left')
            ->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'left')
            ->where('dbi.id_invoice', (int) $idInvoice)
            ->where('dbi.status', 1)
            ->get()
            ->result();

        $inv->virtual_accounts = $this->db->select('va.*, bk.nama_bank')
            ->from('virtual_account va')
            ->join('bank bk', 'bk.id_bank = va.id_bank', 'left')
            ->where('va.status', 1)
            ->where('va.id_customer', (int) $inv->id_customer)
            ->get()
            ->result();

        // Batch info from linked pengeluaran_barang if available
        $inv->batches = $this->db->select('dbk.id_barang, dbk.no_batch, dbk.exp_date, dbk.qty, dbk.hpp_unit_idr, dbk.hpp_total_idr, pb.no_pengiriman')
            ->from('detail_barang_keluar dbk')
            ->join('pengeluaran_barang pb', 'pb.id_pengeluaran_barang = dbk.id_pengeluaran_barang')
            ->where('dbk.status', 1)
            ->group_start()
                ->where('pb.id_invoice', (int) $idInvoice)
                ->or_where('pb.from_invoice', (int) $idInvoice)
            ->group_end()
            ->get()
            ->result();

        // Riwayat Pembayaran Piutang (AR)
        $inv->payment_history = [];
        if ($this->_tableExistsDirect('acc_pembayaran_piutang_detail') && $this->_tableExistsDirect('acc_pembayaran_piutang')) {
            $inv->payment_history = $this->db->select('pp.id, pp.no_pembayaran, pp.tgl_pembayaran, pp.metode_bayar, pp.no_referensi, pp.currency_code, pp.id_jurnal, ppd.jumlah_bayar_orig, ppd.jumlah_bayar_idr, ca.nama_akun AS nama_kas_bank')
                ->from('acc_pembayaran_piutang_detail ppd')
                ->join('acc_pembayaran_piutang pp', 'pp.id = ppd.id_pembayaran')
                ->join('acc_coa ca', 'ca.id = pp.id_coa_kas_bank', 'left')
                ->where('ppd.id_invoice', (int) $idInvoice)
                ->where('pp.status', 'POSTED')
                ->order_by('pp.tgl_pembayaran', 'ASC')
                ->order_by('pp.id', 'ASC')
                ->get()
                ->result();
        }

        // Riwayat Alokasi Uang Muka (DP)
        $inv->dp_allocations = [];
        if ($this->_tableExistsDirect('acc_uang_muka_alokasi') && $this->_tableExistsDirect('acc_uang_muka')) {
            $inv->dp_allocations = $this->db->select('a.id, a.tgl_alokasi, a.nominal_pakai_orig, a.dp_idr, a.id_jurnal, um.no_dokumen, um.currency_code')
                ->from('acc_uang_muka_alokasi a')
                ->join('acc_uang_muka um', 'um.id = a.id_uang_muka')
                ->where('a.tipe_dokumen', 'INVOICE')
                ->where('a.id_dokumen', (int) $idInvoice)
                ->where('a.status', 'POSTED')
                ->order_by('a.tgl_alokasi', 'ASC')
                ->order_by('a.id', 'ASC')
                ->get()
                ->result();
        }

        // Riwayat Retur Penjualan
        $inv->return_history = [];
        if ($this->_tableExistsDirect('acc_retur_penjualan')) {
            $inv->return_history = $this->db->select('id, no_retur, tgl_retur, total_retur_idr, alasan, id_jurnal')
                ->from('acc_retur_penjualan')
                ->where('id_invoice', (int) $idInvoice)
                ->where('status', 'POSTED')
                ->order_by('tgl_retur', 'ASC')
                ->order_by('id', 'ASC')
                ->get()
                ->result();
        }

        // Riwayat Pengiriman (Surat Jalan / Pengeluaran Barang)
        $inv->delivery_history = [];
        if ($this->_tableExistsDirect('pengeluaran_barang')) {
            $linkedPbIds = [];
            foreach (($inv->items ?? []) as $it) {
                if (!empty($it->id_pengeluaran_barang)) {
                    $linkedPbIds[(int) $it->id_pengeluaran_barang] = true;
                }
            }
            $this->db->select('pb.id_pengeluaran_barang, pb.no_pengiriman, pb.tgl_keluar, pb.no_po, g.nama_gudang')
                ->from('pengeluaran_barang pb')
                ->join('gudang g', 'g.id_gudang = pb.id_gudang', 'left')
                ->where('pb.status', 1)
                ->group_start()
                    ->where('pb.id_invoice', (int) $idInvoice)
                    ->or_where('pb.from_invoice', (int) $idInvoice);
            if (!empty($linkedPbIds)) {
                $this->db->or_where_in('pb.id_pengeluaran_barang', array_keys($linkedPbIds));
            }
            $inv->delivery_history = $this->db->group_end()
                ->order_by('pb.tgl_keluar', 'ASC')
                ->order_by('pb.id_pengeluaran_barang', 'ASC')
                ->get()
                ->result();
        }

        // Riwayat Kwitansi Manual yang terhubung ke Invoice ini
        $inv->kwitansi_history = [];
        if ($this->_tableExistsDirect('acc_kwitansi_manual') && $this->_colExistsDirect('acc_kwitansi_manual', 'id_invoice')) {
            $inv->kwitansi_history = $this->db->select('id, no_kwitansi, tgl_kwitansi, kategori, currency_code, nominal, untuk_pembayaran')
                ->from('acc_kwitansi_manual')
                ->where('id_invoice', (int) $idInvoice)
                ->where('status', 'AKTIF')
                ->order_by('tgl_kwitansi', 'ASC')
                ->order_by('id', 'ASC')
                ->get()
                ->result();
        }

        // Jadwal Cicilan / Tanggal Jatuh Tempo Bertahap (otomatis teralokasi FIFO dari total_terbayar_dec)
        $inv->installments = [];
        if ($this->_tableExistsDirect('acc_invoice_cicilan')) {
            $rawInst = $this->db->select('id, id_invoice, termin_ke, tgl_jatuh_tempo, nominal_orig, keterangan')
                ->from('acc_invoice_cicilan')
                ->where('id_invoice', (int) $idInvoice)
                ->order_by('termin_ke', 'ASC')
                ->order_by('tgl_jatuh_tempo', 'ASC')
                ->get()
                ->result_array();
            if (!empty($rawInst)) {
                $inv->installments = self::allocatePaymentsToInstallments($rawInst, (float) ($inv->total_terbayar_dec ?? 0));
            }
        }

        // Dokumen Faktur Pajak yang di-upload di Marketing (PO Masuk) / Invoice
        $inv->faktur_pajak_docs = [];
        $poDocRaw  = '';
        $poLinkRaw = '';
        if ($this->_tableExistsDirect('po_masuk')) {
            $poRow = null;
            if (!empty($inv->id_po_masuk)) {
                $poRow = $this->db->where('id_po', (int) $inv->id_po_masuk)->where('deleted', 0)->get('po_masuk')->row();
            }
            if (!$poRow && !empty($inv->no_po) && trim((string) $inv->no_po) !== '-') {
                $poRow = $this->db->where('deleted', 0)
                    ->where('LOWER(TRIM(no_po)) =', strtolower(trim((string) $inv->no_po)))
                    ->order_by('id_po', 'DESC')->limit(1)->get('po_masuk')->row();
            }
            if ($poRow) {
                $poDocRaw  = (string) ($poRow->doc_pajak_faktur ?? '');
                $poLinkRaw = (string) ($poRow->pajak_link_approval_faktur ?? '');
            }
        }
        if (!class_exists('Md_acc_tax', false)) {
            $taxModelFile = APPPATH . 'models/Md_acc_tax.php';
            if (is_file($taxModelFile)) {
                require_once $taxModelFile;
            }
        }
        if (class_exists('Md_acc_tax', false)) {
            $inv->faktur_pajak_docs = Md_acc_tax::parseMarketingTaxDocs($poDocRaw, $poLinkRaw, (string) ($inv->file_faktur_pajak ?? ''));
        }

        return $inv;
    }

    /**
     * Pure guard deciding whether a POSTED invoice can be revised in-place (Accurate-style).
     */
    public static function canRevisePostedInvoice(array $ctx)
    {
        $status = strtoupper(trim((string) ($ctx['status_posting'] ?? 'DRAFT')));
        if ($status === 'VOID') {
            return ['ok' => false, 'error' => 'Invoice berstatus VOID tidak dapat diedit. Buat faktur baru (Anda dapat menggunakan kembali nomor invoice yang sama).'];
        }
        if ($status !== 'POSTED') {
            return ['ok' => true];
        }
        $paid  = (float) ($ctx['total_terbayar_dec'] ?? 0);
        $retur = (float) ($ctx['total_retur_dec'] ?? 0);
        if ($paid > 0.009 || $retur > 0.009) {
            return ['ok' => false, 'error' => 'Invoice sudah memiliki pembayaran atau retur aktif. Void pembayaran/retur terlebih dahulu sebelum melakukan revisi.'];
        }
        if (!empty($ctx['has_active_dp_alloc'])) {
            return ['ok' => false, 'error' => 'Invoice sudah memiliki alokasi Uang Muka (DP) aktif. Batalkan alokasi DP terlebih dahulu sebelum revisi.'];
        }
        $ctStatus = strtoupper(trim((string) ($ctx['coretax_status'] ?? '')));
        if (in_array($ctStatus, ['EXPORTED', 'APPROVED'], true)) {
            return ['ok' => false, 'error' => 'Faktur Pajak invoice ini sudah di-export/approved ke Coretax. Gunakan mekanisme Faktur Pengganti atau Void.'];
        }
        if (!empty($ctx['has_child_final_invoice'])) {
            return ['ok' => false, 'error' => 'Faktur di Muka ini sudah dikonversi menjadi Faktur Final aktif. Void faktur finalnya terlebih dahulu sebelum revisi.'];
        }
        return ['ok' => true];
    }

    public function saveInvoice(array $h, array $items, $postNow, $userId, $accEngine, $installments = null)
    {
        $idInvoice        = (int) ($h['id_invoice'] ?? 0);
        $old              = null;
        $isRevisingPosted = false;
        if ($idInvoice > 0) {
            $old = $this->db->where('id_invoice', $idInvoice)->get('invoice')->row();
            if (!$old) {
                return ['ok' => false, 'error' => 'Invoice tidak ditemukan.'];
            }
            $hasDpAlloc = false;
            if ($this->_tableExistsDirect('acc_uang_muka_alokasi')) {
                $hasDpAlloc = $this->db->where('tipe_dokumen', 'INVOICE')
                    ->where('id_dokumen', $idInvoice)
                    ->where('status', 'POSTED')
                    ->count_all_results('acc_uang_muka_alokasi') > 0;
            }
            $coretaxStatus = '';
            if ($this->_tableExistsDirect('acc_faktur_pajak')) {
                $fpRow = $this->db->select('status_coretax')
                    ->where('arah', 'KELUARAN')
                    ->where('sumber_modul', 'INVOICE')
                    ->where('sumber_id', $idInvoice)
                    ->get('acc_faktur_pajak')->row();
                if ($fpRow) {
                    $coretaxStatus = (string) ($fpRow->status_coretax ?? '');
                }
            }
            $hasChildFinal = false;
            if ($this->_colExistsDirect('invoice', 'id_faktur_induk')) {
                $hasChildFinal = $this->db->where('id_faktur_induk', $idInvoice)
                    ->where('status', 1)
                    ->where('status_posting !=', 'VOID')
                    ->count_all_results('invoice') > 0;
            }
            $revChk = self::canRevisePostedInvoice([
                'status_posting'          => $old->status_posting ?? 'DRAFT',
                'total_terbayar_dec'      => (float) ($old->total_terbayar_dec ?? 0),
                'total_retur_dec'         => (float) ($old->total_retur_dec ?? 0),
                'has_active_dp_alloc'     => $hasDpAlloc,
                'coretax_status'          => $coretaxStatus,
                'has_child_final_invoice' => $hasChildFinal,
            ]);
            if (!$revChk['ok']) {
                return $revChk;
            }
            $isRevisingPosted = (strtoupper((string) ($old->status_posting ?? '')) === 'POSTED');
        }

        if (empty($items)) {
            return ['ok' => false, 'error' => 'Minimal 1 baris barang invoice wajib diisi.'];
        }

        $idCust = $this->resolveCustomerId($h['id_customer'] ?? 0);
        if ($idCust <= 0) {
            return ['ok' => false, 'error' => 'Pelanggan (Customer) wajib dipilih.'];
        }

        $tglInv    = !empty($h['tgl_invoice']) ? date('Y-m-d', strtotime($h['tgl_invoice'])) : date('Y-m-d');
        $idSyarat  = (int) ($h['id_syarat_pembayaran'] ?? 0);
        $syaratRow = ($idSyarat > 0 && $this->_tableExistsDirect('syarat_pembayaran'))
            ? $this->db->where('id_syarat_pembayaran', $idSyarat)->get('syarat_pembayaran')->row()
            : null;
        $tglJth    = self::resolveDueDate(
            $tglInv,
            $h['tgl_jatuh_tempo'] ?? '',
            $syaratRow ? (string) ($syaratRow->nama_syarat_pembayaran ?? '') : ''
        );
        $curr   = strtoupper(trim((string) ($h['currency_code'] ?? 'IDR'))) ?: 'IDR';
        $kurs   = ($curr === 'IDR') ? 1.0 : (float) ($h['kurs'] ?? $accEngine->getKurs($curr, $tglInv));
        if ($kurs <= 0) {
            $kurs = 1.0;
        }

        $setting  = $accEngine->getSetting();
        $tarifPpn = $setting ? (float) $setting->tarif_ppn : 12.0;
        $useLain  = $setting ? ((int) $setting->gunakan_dpp_nilai_lain === 1) : true;
        $pemb     = $setting ? (int) $setting->pembilang_dpp_nilai_lain : 11;
        $peny     = $setting ? (int) $setting->penyebut_dpp_nilai_lain : 12;

        // If tariff pajak selected has 0%, treat tax rate 0
        if (!empty($h['id_tarif_pajak'])) {
            $tp = $this->db->where('id_tarif_pajak', (int) $h['id_tarif_pajak'])->get('tarif_pajak')->row();
            if ($tp && (float) $tp->persentase == 0.0) {
                $tarifPpn = 0.0;
            }
        }

        $precision  = ($curr === 'IDR') ? 0 : 2;
        $subtotal   = 0.0;
        $diskon     = 0.0;
        $cleanItems = [];
        foreach ($items as $it) {
            $idBarang = (int) ($it['id_barang'] ?? 0);
            $qty      = round(max(0, (float) ($it['qty'] ?? 0)), 4);
            $harga    = round(max(0, (float) ($it['harga'] ?? 0)), 2);
            $discLine = round(max(0, (float) ($it['discount'] ?? 0)), $precision);
            if ($idBarang <= 0 || $qty <= 0) {
                continue;
            }
            $gross    = round($qty * $harga, $precision);
            $netLine  = round(max(0.0, $gross - $discLine), $precision);
            $subtotal = round($subtotal + $gross, $precision);
            $diskon   = round($diskon + $discLine, $precision);
            $cleanItems[] = [
                'id_barang'             => $idBarang,
                'qty'                   => $qty,
                'harga'                 => $harga,
                'discount'              => $discLine,
                'harga_total'           => $netLine,
                'id_pengeluaran_barang' => !empty($it['id_pengeluaran_barang']) ? (int) $it['id_pengeluaran_barang'] : null,
                'id_detail_barang_keluar'=> !empty($it['id_detail_barang_keluar']) ? (int) $it['id_detail_barang_keluar'] : null,
            ];
        }

        if (empty($cleanItems)) {
            return ['ok' => false, 'error' => 'Tidak ada baris barang valid (Qty > 0).'];
        }

        $jenisFaktur = strtoupper(trim((string) ($h['jenis_faktur'] ?? 'REGULER')));
        if (!in_array($jenisFaktur, ['REGULER', 'FAKTUR_DIMUKA', 'PROFORMA'], true)) {
            $jenisFaktur = 'REGULER';
        }
        $modePajak = strtoupper(trim((string) ($h['mode_pajak'] ?? 'PPN_EXCLUDE')));
        if (!in_array($modePajak, ['PPN_EXCLUDE', 'PPN_INCLUDE', 'NON_PPN'], true)) {
            $modePajak = 'PPN_EXCLUDE';
        }
        $dpPotong = round(max(0.0, (float) ($h['dp_potong_dec'] ?? 0)), $precision);

        // Proforma is strictly non-journal
        if ($jenisFaktur === 'PROFORMA') {
            $postNow = false;
        }

        $taxCalc = self::calculateInvoiceTax(
            $subtotal,
            $diskon,
            (float) ($h['ongkir'] ?? 0),
            $h['kode_trx_pajak'] ?? '04',
            $tarifPpn,
            $useLain,
            $pemb,
            $peny,
            $modePajak,
            $dpPotong,
            $precision
        );

        if ($postNow && (float) ($taxCalc['grand_total'] ?? 0) <= 0) {
            return ['ok' => false, 'error' => 'Grand Total harus lebih besar dari 0 untuk diposting ke Buku Besar.'];
        }

        if ($isRevisingPosted) {
            $oldPeriod = $accEngine->assertPeriodOpen(!empty($old->tgl_invoice) && $old->tgl_invoice !== '0000-00-00' ? $old->tgl_invoice : $tglInv);
            if (!$oldPeriod['ok']) {
                return $oldPeriod;
            }
            if ($postNow) {
                $newPeriod = $accEngine->assertPeriodOpen($tglInv);
                if (!$newPeriod['ok']) {
                    return $newPeriod;
                }
            }
        }

        $this->db->trans_begin();

        $noInv = trim((string) ($h['no_invoice'] ?? ''));
        if ($noInv === '' && $old && trim((string) ($old->no_invoice ?? '')) !== '') {
            $noInv = trim((string) $old->no_invoice);
        }
        if ($noInv === '') {
            if ($jenisFaktur === 'PROFORMA' || $jenisFaktur === 'FAKTUR_DIMUKA') {
                $prefix = ($setting && !empty($setting->prefix_proforma)) ? $setting->prefix_proforma : 'PI/VYM';
                $noInv  = $accEngine->generateNoDokumen('PROFORMA', $prefix, $tglInv);
            } elseif ($modePajak === 'NON_PPN') {
                $prefix = ($setting && !empty($setting->prefix_invoice_non_ppn)) ? $setting->prefix_invoice_non_ppn : 'INV-NP/VYM';
                $noInv  = $accEngine->generateNoDokumen('INVOICE_NP', $prefix, $tglInv);
            } else {
                $prefix = ($setting && !empty($setting->prefix_invoice)) ? $setting->prefix_invoice : 'INV/VYM';
                $noInv  = $accEngine->generateNoDokumen('INVOICE', $prefix, $tglInv);
            }
        } else {
            // Allow reusing invoice numbers from VOIDED invoices while preventing active duplicates
            $dup = $this->db->where('no_invoice', $noInv)
                ->where('status', 1)
                ->where('status_posting !=', 'VOID')
                ->get('invoice')->row();
            if ($dup && (int) $dup->id_invoice !== $idInvoice) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'No. Invoice "' . $noInv . '" sudah terdaftar pada faktur aktif.'];
            }
        }

        // Audit-safe revision of POSTED invoice: reverse previous GL & HPP journals and reset draft tax invoice
        if ($isRevisingPosted) {
            $revReason = 'Revisi Invoice ' . ($old->no_invoice ?: $noInv);
            $revDate   = !empty($old->tgl_invoice) && $old->tgl_invoice !== '0000-00-00' ? $old->tgl_invoice : $tglInv;
            foreach ([(int) ($old->id_jurnal ?? 0), (int) ($old->id_jurnal_hpp ?? 0)] as $oldJid) {
                if ($oldJid <= 0) {
                    continue;
                }
                $jhChk = $this->db->select('id, status, reversed_by_id')->where('id', $oldJid)->get('acc_jurnal_header')->row();
                if ($jhChk && $jhChk->status === 'POSTED' && empty($jhChk->reversed_by_id)) {
                    $vRes = $accEngine->voidJournal($oldJid, $revReason, $revDate, false);
                    if (!$vRes['ok']) {
                        $this->db->trans_rollback();
                        return $vRes;
                    }
                }
            }
            if ($this->_tableExistsDirect('acc_faktur_pajak')) {
                $oldFp = $this->db->select('id, status_coretax')
                    ->where('arah', 'KELUARAN')
                    ->where('sumber_modul', 'INVOICE')
                    ->where('sumber_id', $idInvoice)
                    ->get('acc_faktur_pajak')->row();
                if ($oldFp && !in_array(strtoupper((string) $oldFp->status_coretax), ['EXPORTED', 'APPROVED'], true)) {
                    if ($this->_tableExistsDirect('acc_faktur_pajak_detail')) {
                        $this->db->where('id_faktur_pajak', (int) $oldFp->id)->delete('acc_faktur_pajak_detail');
                    }
                    $this->db->where('id', (int) $oldFp->id)->delete('acc_faktur_pajak');
                }
            }
        }

        $defTpl = trim((string) ($h['default_print_template'] ?? ''));
        if ($defTpl === '') {
            $defTpl = ($modePajak === 'NON_PPN') ? 'non_ppn_ttd_cap' : 'ppn_ttd_cap';
        }

        $fromPb = !empty($h['id_pengeluaran_barang'])
            ? 1
            : ($old && !empty($old->from_pengeluaran_barang) ? (int) $old->from_pengeluaran_barang : 0);
        $resolvedPoId = !empty($h['id_po_masuk']) ? (int) $h['id_po_masuk'] : 0;
        $noPoClean    = trim((string) ($h['no_po'] ?? ''));
        if ($resolvedPoId <= 0 && $noPoClean !== '' && $noPoClean !== '-' && $this->_tableExistsDirect('po_masuk')) {
            $poMatch = $this->db->select('id_po')
                ->where('deleted', 0)
                ->where('LOWER(TRIM(no_po)) =', strtolower($noPoClean))
                ->order_by('id_po', 'DESC')
                ->limit(1)
                ->get('po_masuk')->row();
            if ($poMatch) {
                $resolvedPoId = (int) $poMatch->id_po;
            }
        }
        $invPayload = [
            'id_customer'           => $idCust,
            'id_marketing'          => (int) ($h['id_marketing'] ?: $userId),
            'id_syarat_pembayaran'  => (int) ($h['id_syarat_pembayaran'] ?: 1),
            'id_tarif_pajak'        => (int) ($h['id_tarif_pajak'] ?: 1),
            'id_po_masuk'           => $resolvedPoId > 0 ? $resolvedPoId : null,
            'id_faktur_induk'       => !empty($h['id_faktur_induk']) ? (int) $h['id_faktur_induk'] : null,
            'jenis_faktur'          => $jenisFaktur,
            'mode_pajak'            => $modePajak,
            'dp_potong_dec'         => $taxCalc['dp_potong'],
            'default_print_template'=> $defTpl,
            'no_invoice'            => $noInv,
            'tgl_invoice'           => $tglInv,
            'tgl_jatuh_tempo'       => $tglJth,
            'no_po'                 => $h['no_po'] ?? '',
            'currency_code'         => $curr,
            'kurs'                  => $kurs,
            // Legacy string columns kept synchronized for legacy reports & Dashboard_accounting
            'sub_total'             => (string) round($taxCalc['dpp'], 0),
            'total'                 => (string) round($taxCalc['dpp'] + $taxCalc['ppn'], 0),
            'ongkir'                => (string) round($taxCalc['ongkir'], 0),
            'total_keseluruhan'     => (string) round($taxCalc['grand_total'], 0),
            // Exact DECIMAL columns
            'subtotal_dec'          => $taxCalc['subtotal'],
            'diskon_dec'            => $taxCalc['diskon'],
            'dpp_dec'               => $taxCalc['dpp'],
            'dpp_nilai_lain_dec'    => $taxCalc['dpp_nilai_lain'],
            'ppn_dec'               => $taxCalc['ppn'],
            'ongkir_dec'            => $taxCalc['ongkir'],
            'grand_total_dec'       => $taxCalc['grand_total'],
            'piutang_tagih_dec'     => $taxCalc['piutang_tagih'],
            'sisa_piutang_dec'      => $taxCalc['piutang_tagih'],
            'kode_trx_pajak'        => $taxCalc['kode_trx_pajak'],
            'ppn_dipungut_pemungut' => $taxCalc['ppn_dipungut_pemungut'],
            'from_pengeluaran_barang' => $fromPb,
            'status_barang_keluar'  => $fromPb ? 'sudah_keluar' : 'belum_keluar',
            'status_posting'        => 'DRAFT',
            'status_bayar'          => 'UNPAID',
            'catatan'               => $h['catatan'] ?? null,
            'status'                => 1,
            'perusahaan'            => 0,
        ];
        if ($isRevisingPosted) {
            $invPayload['id_jurnal']       = null;
            $invPayload['id_jurnal_hpp']   = null;
            $invPayload['id_faktur_pajak'] = null;
            $invPayload['posted_by']       = null;
            $invPayload['posted_at']       = null;
        }
        if ($this->db->field_exists('id_divisi', 'invoice')) {
            $invPayload['id_divisi'] = !empty($h['id_divisi']) ? (int) $h['id_divisi'] : null;
        }

        if ($idInvoice > 0) {
            $this->db->where('id_invoice', $idInvoice)->update('invoice', $invPayload);
            $this->db->where('id_invoice', $idInvoice)->delete('detail_barang_invoice');
        } else {
            $this->db->insert('invoice', $invPayload);
            $idInvoice = (int) $this->db->insert_id();
        }

        foreach ($cleanItems as $ci) {
            $this->db->insert('detail_barang_invoice', [
                'id_invoice'            => $idInvoice,
                'id_barang'             => $ci['id_barang'],
                'qty'                   => $ci['qty'],
                'current_qty'           => $fromPb ? 0 : $ci['qty'],
                'harga'                 => (string) round($ci['harga'], 0),
                'discount'              => (string) round($ci['discount'], 0),
                'harga_total'           => (string) round($ci['harga_total'], 0),
                'id_pengeluaran_barang' => $ci['id_pengeluaran_barang'],
                'status'                => 1,
                'perusahaan'            => 0,
            ]);
            $idDbi = (int) $this->db->insert_id();
            if (!empty($ci['id_detail_barang_keluar'])) {
                $this->db->where('id_detail_barang_keluar', $ci['id_detail_barang_keluar'])->update('detail_barang_keluar', [
                    'id_detail_barang_invoice' => $idDbi,
                ]);
            }
        }

        if (!empty($h['id_pengeluaran_barang'])) {
            $this->db->where('id_pengeluaran_barang', (int) $h['id_pengeluaran_barang'])->update('pengeluaran_barang', [
                'id_invoice' => $idInvoice,
            ]);
        }

        // Simpan Jadwal Cicilan / JT Bertahap bila dikirim dari form atau konversi
        if (is_array($installments) && $this->_tableExistsDirect('acc_invoice_cicilan')) {
            $this->db->where('id_invoice', $idInvoice)->delete('acc_invoice_cicilan');
            $cleanCicil = [];
            $tNo = 1;
            foreach ($installments as $ci) {
                $jtStr = trim((string) ($ci['tgl_jatuh_tempo'] ?? ''));
                $nom   = round((float) ($ci['nominal_orig'] ?? 0), $precision);
                if ($jtStr === '' || $nom <= 0) {
                    continue;
                }
                $jtValid = date('Y-m-d', strtotime($jtStr));
                $cleanCicil[] = [
                    'id_invoice'      => $idInvoice,
                    'termin_ke'       => $tNo++,
                    'tgl_jatuh_tempo' => $jtValid,
                    'nominal_orig'    => $nom,
                    'keterangan'      => trim((string) ($ci['keterangan'] ?? '')) ?: ('Cicilan ' . ($tNo - 1)),
                    'created_at'      => date('Y-m-d H:i:s'),
                ];
            }
            if (!empty($cleanCicil)) {
                $this->db->insert_batch('acc_invoice_cicilan', $cleanCicil);
                $lastJt = end($cleanCicil)['tgl_jatuh_tempo'];
                $this->db->where('id_invoice', $idInvoice)->update('invoice', ['tgl_jatuh_tempo' => $lastJt]);
            }
        }

        if ($postNow) {
            $postRes = $this->postExistingInvoice($idInvoice, $userId, $accEngine, false);
            if (!$postRes['ok']) {
                $this->db->trans_rollback();
                return $postRes;
            }
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan invoice ke database.'];
        }
        $this->db->trans_commit();

        return ['ok' => true, 'id_invoice' => $idInvoice, 'no_invoice' => $noInv, 'id_customer' => $idCust, 'revised' => $isRevisingPosted];
    }

    public function postExistingInvoice($idInvoice, $userId, $accEngine, $useTx = true, $overrideCreditLimit = false)
    {
        $inv = $this->getInvoiceFull($idInvoice);
        if (!$inv) {
            return ['ok' => false, 'error' => 'Invoice tidak ditemukan.'];
        }
        if ($inv->status_posting === 'POSTED') {
            return ['ok' => false, 'error' => 'Invoice sudah berstatus POSTED.'];
        }
        if ($inv->status_posting === 'VOID') {
            return ['ok' => false, 'error' => 'Invoice berstatus VOID tidak bisa diposting ulang.'];
        }
        $jenisFaktur = strtoupper((string) ($inv->jenis_faktur ?? 'REGULER'));
        if ($jenisFaktur === 'PROFORMA') {
            return ['ok' => false, 'error' => 'Proforma Invoice bersifat non-jurnal. Gunakan tombol "Konversi ke Faktur Final" jika transaksi sudah disetujui/dikirim.'];
        }

        // Credit Limit Control (consolidating limit_kredit & limit_piutang): block posting if customer exceeds limit unless Admin/Manager overrides
        if ($jenisFaktur === 'REGULER' && !$overrideCreditLimit && !empty($inv->id_customer) && $this->_tableExistsDirect('customer')) {
            $cust = $this->db->where('id_customer', (int) $inv->id_customer)->get('customer')->row();
            $limit = $cust ? max((float) ($cust->limit_kredit ?? 0), (float) ($cust->limit_piutang ?? 0)) : 0.0;
            if ($limit > 0.01) {
                $arRow = $this->db->select('COALESCE(SUM(sisa_piutang_dec * COALESCE(kurs, 1)), 0) AS ar_idr', false)
                    ->where('id_customer', (int) $inv->id_customer)
                    ->where('status', 1)->where('status_posting', 'POSTED')
                    ->where('sisa_piutang_dec >', 0.01)->get('invoice')->row();
                $curAr   = $arRow ? round((float) $arRow->ar_idr, 2) : 0.0;
                $newAr   = round((float) $inv->piutang_tagih_dec * (float) ($inv->kurs ?: 1.0), 2);
                $projAr  = round($curAr + $newAr, 2);
                $canOvr  = (function_exists('isAdmin') && isAdmin()) || (function_exists('hasAccountingRole') && hasAccountingRole(['MANAGER']));
                if ($projAr > ($limit + 0.01) && !$canOvr) {
                    return [
                        'ok'    => false,
                        'error' => sprintf(
                            'Posting ditolak: Limit Kredit pelanggan %s terlampaui (Piutang berjalan Rp %s + Faktur ini Rp %s = Rp %s > Limit Rp %s). Hubungi Finance Manager untuk persetujuan override.',
                            $inv->nama_customer,
                            number_format($curAr, 0, ',', '.'),
                            number_format($newAr, 0, ',', '.'),
                            number_format($projAr, 0, ',', '.'),
                            number_format($limit, 0, ',', '.')
                        ),
                    ];
                }
            }
        }

        $tglInv      = !empty($inv->tgl_invoice) && $inv->tgl_invoice !== '0000-00-00' ? $inv->tgl_invoice : date('Y-m-d');
        $periodCheck = $accEngine->assertPeriodOpen($tglInv);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $kurs      = (float) ($inv->kurs ?: 1.0);
        $curr      = strtoupper($inv->currency_code ?: 'IDR');
        $modePajak = strtoupper((string) ($inv->mode_pajak ?? 'PPN_EXCLUDE'));
        $piutang   = round((float) $inv->piutang_tagih_dec * $kurs, 2);
        $dpPotong  = round((float) ($inv->dp_potong_dec ?? 0) * $kurs, 2);
        $subtotal  = round((float) $inv->subtotal_dec * $kurs, 2);
        $diskon    = round((float) $inv->diskon_dec * $kurs, 2);
        $dppIdr    = round((float) $inv->dpp_dec * $kurs, 2);
        $ongkir    = round((float) $inv->ongkir_dec * $kurs, 2);
        $ppn       = ($modePajak === 'NON_PPN' || (int) $inv->ppn_dipungut_pemungut === 1) ? 0.0 : round((float) $inv->ppn_dec * $kurs, 2);

        $coaAr          = $accEngine->getDefaultCoaId('coa_piutang_usaha');
        $coaSalesPpn    = $accEngine->getDefaultCoaId('coa_penjualan');
        $coaSalesNonPpn = $accEngine->getDefaultCoaId('coa_penjualan_non_ppn') ?: $coaSalesPpn;
        $coaSales       = ($modePajak === 'NON_PPN') ? $coaSalesNonPpn : $coaSalesPpn;
        $coaDisc        = $accEngine->getDefaultCoaId('coa_diskon_penjualan');
        $coaOngk        = $accEngine->getDefaultCoaId('coa_pendapatan_ongkir');
        $coaPpn         = $accEngine->getDefaultCoaId('coa_ppn_keluaran');
        $coaUmJual      = $accEngine->getDefaultCoaId('coa_uang_muka_penjualan');
        if (!$coaUmJual) {
            $umRow = $this->db->where('is_header', 0)->where('is_active', 1)
                ->group_start()->like('nama_akun', 'Uang Muka Penjualan')->or_like('kode_akun', '2-14', 'after')->group_end()
                ->order_by('kode_akun', 'ASC')->limit(1)->get('acc_coa')->row();
            $coaUmJual = $umRow ? (int) $umRow->id : $coaSales;
        }

        if (!$coaAr || !$coaSales) {
            return ['ok' => false, 'error' => 'Akun default Piutang Usaha / Penjualan belum diatur di Preferensi Perusahaan.'];
        }

        $coaCreditMain = ($jenisFaktur === 'FAKTUR_DIMUKA') ? $coaUmJual : $coaSales;
        $creditLabel   = ($jenisFaktur === 'FAKTUR_DIMUKA') ? 'Uang Muka Penjualan ' : ($modePajak === 'NON_PPN' ? 'Penjualan Non-PPN ' : 'Penjualan PPN ');

        $lines = [];
        if ($piutang > 0) {
            $lines[] = [
                'id_coa'        => $coaAr,
                'debit_idr'     => $piutang,
                'kredit_idr'    => 0,
                'currency_code' => $curr,
                'kurs'          => $kurs,
                'debit_orig'    => (float) $inv->piutang_tagih_dec,
                'kredit_orig'   => 0,
                'tipe_kontak'   => 'CUSTOMER',
                'id_kontak'     => (int) $inv->id_customer,
                'keterangan'    => 'Piutang ' . $inv->no_invoice . ' (' . $inv->nama_customer . ')',
            ];
        }
        if ($dpPotong > 0 && $jenisFaktur === 'REGULER') {
            $lines[] = [
                'id_coa'        => $coaUmJual,
                'debit_idr'     => $dpPotong,
                'kredit_idr'    => 0,
                'currency_code' => $curr,
                'kurs'          => $kurs,
                'debit_orig'    => (float) $inv->dp_potong_dec,
                'kredit_orig'   => 0,
                'tipe_kontak'   => 'CUSTOMER',
                'id_kontak'     => (int) $inv->id_customer,
                'keterangan'    => 'Offset Uang Muka / Faktur di Muka ' . $inv->no_invoice,
            ];
        }
        if ($modePajak === 'PPN_INCLUDE') {
            // dppIdr is net taxable DPP after dpPotong; full sales revenue recognized = dppIdr + dpPotong
            $creditMainAmt = ($jenisFaktur === 'REGULER') ? round($dppIdr + $dpPotong, 2) : $dppIdr;
            if ($creditMainAmt > 0) {
                $lines[] = ['id_coa' => $coaCreditMain, 'debit_idr' => 0, 'kredit_idr' => $creditMainAmt, 'keterangan' => $creditLabel . $inv->no_invoice];
            }
        } else {
            if ($diskon > 0 && $coaDisc && $jenisFaktur !== 'FAKTUR_DIMUKA') {
                $lines[] = ['id_coa' => $coaDisc, 'debit_idr' => $diskon, 'kredit_idr' => 0, 'keterangan' => 'Diskon ' . $inv->no_invoice];
                $creditMainAmt = $subtotal;
            } else {
                $creditMainAmt = round($subtotal - $diskon, 2);
            }
            if ($creditMainAmt > 0) {
                $lines[] = ['id_coa' => $coaCreditMain, 'debit_idr' => 0, 'kredit_idr' => $creditMainAmt, 'keterangan' => $creditLabel . $inv->no_invoice];
            }
        }
        if ($ongkir > 0 && $coaOngk) {
            $lines[] = ['id_coa' => $coaOngk, 'debit_idr' => 0, 'kredit_idr' => $ongkir, 'keterangan' => 'Ongkir ' . $inv->no_invoice];
        }
        if ($ppn > 0 && $coaPpn) {
            $lines[] = ['id_coa' => $coaPpn, 'debit_idr' => 0, 'kredit_idr' => $ppn, 'keterangan' => 'PPN Keluaran ' . $inv->no_invoice];
        }

        if ($useTx) {
            $this->db->trans_begin();
        }

        $jRes = $accEngine->postJournal([
            'tgl_jurnal'    => $tglInv,
            'sumber_modul'  => ($jenisFaktur === 'FAKTUR_DIMUKA') ? 'FAKTUR_DIMUKA' : 'INVOICE',
            'sumber_id'     => (int) $inv->id_invoice,
            'sumber_no'     => $inv->no_invoice,
            'deskripsi'     => (($jenisFaktur === 'FAKTUR_DIMUKA') ? 'Faktur di Muka ' : 'Faktur Penjualan ') . $inv->no_invoice . ' - ' . $inv->nama_customer,
            'currency_code' => $curr,
            'kurs'          => $kurs,
            'id_divisi'     => !empty($inv->id_divisi) ? (int) $inv->id_divisi : null,
            'id_departemen' => !empty($inv->id_departemen) ? (int) $inv->id_departemen : null,
            'id_proyek'     => !empty($inv->id_proyek) ? (int) $inv->id_proyek : null,
            'is_auto'       => 1,
            'created_by'    => $userId,
        ], $lines, false);

        if (!$jRes['ok']) {
            if ($useTx) {
                $this->db->trans_rollback();
            }
            return $jRes;
        }

        // Reclassify HPP from Barang Terkirim (1-1409) to HPP (5-1001) only for REGULER invoice
        // and only for delivery batches whose stock-out journal actually debited Barang Terkirim (prevents 2x HPP when SJ already debited HPP directly)
        $idJurnalHpp = null;
        $totalHpp    = 0.0;
        $coaHpp      = $accEngine->getDefaultCoaId('coa_hpp');
        $coaBtb      = $accEngine->getDefaultCoaId('coa_barang_terkirim');
        if ($jenisFaktur === 'REGULER' && $coaHpp && $coaBtb && !empty($inv->batches)) {
            $sjDebitedBtbCache = [];
            foreach ($inv->batches as $b) {
                $hppB = (float) ($b->hpp_total_idr ?? 0);
                if ($hppB <= 0) {
                    continue;
                }
                $idSj = (int) ($b->id_pengeluaran_barang ?? 0);
                if ($idSj > 0 && $this->_tableExistsDirect('acc_kartu_stok')) {
                    if (!array_key_exists($idSj, $sjDebitedBtbCache)) {
                        $btbCnt = $this->db->from('acc_kartu_stok ks')
                            ->join('acc_jurnal_detail jd', 'jd.id_jurnal = ks.id_jurnal', 'inner')
                            ->where('ks.sumber_modul', 'PENGELUARAN_BARANG')
                            ->where('ks.sumber_id', $idSj)
                            ->where('jd.id_coa', (int) $coaBtb)
                            ->where('jd.debit_idr >', 0)
                            ->count_all_results();
                        $sjDebitedBtbCache[$idSj] = ($btbCnt > 0);
                    }
                    if (!$sjDebitedBtbCache[$idSj]) {
                        continue;
                    }
                }
                $totalHpp = round($totalHpp + $hppB, 2);
            }
        }
        if ($totalHpp > 0 && $coaHpp && $coaBtb) {
            $jhRes = $accEngine->postJournal([
                'tgl_jurnal'   => $tglInv,
                'sumber_modul' => 'INVOICE_HPP',
                'sumber_id'    => (int) $inv->id_invoice,
                'sumber_no'    => $inv->no_invoice,
                'deskripsi'    => 'Pengakuan HPP Penjualan ' . $inv->no_invoice,
                'is_auto'      => 1,
                'created_by'   => $userId,
            ], [
                ['id_coa' => $coaHpp, 'debit_idr' => $totalHpp, 'kredit_idr' => 0, 'keterangan' => 'HPP ' . $inv->no_invoice],
                ['id_coa' => $coaBtb, 'debit_idr' => 0, 'kredit_idr' => $totalHpp, 'keterangan' => 'Reklas Barang Terkirim ' . $inv->no_invoice],
            ], false);
            if ($jhRes['ok']) {
                $idJurnalHpp = (int) $jhRes['id_jurnal'];
            }
        }

        $this->db->where('id_invoice', (int) $inv->id_invoice)->update('invoice', [
            'status_posting' => 'POSTED',
            'id_jurnal'      => (int) $jRes['id_jurnal'],
            'id_jurnal_hpp'  => $idJurnalHpp,
            'posted_by'      => $userId,
            'posted_at'      => date('Y-m-d H:i:s'),
        ]);

        if ($useTx) {
            if ($this->db->trans_status() === false) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'Gagal memposting invoice.'];
            }
            $this->db->trans_commit();
        }

        return ['ok' => true, 'id_jurnal' => (int) $jRes['id_jurnal'], 'no_jurnal' => $jRes['no_jurnal']];
    }

    public function voidInvoice($idInvoice, $reason, $userId, $accEngine)
    {
        $inv = $this->db->where('id_invoice', (int) $idInvoice)->get('invoice')->row();
        if (!$inv) {
            return ['ok' => false, 'error' => 'Invoice tidak ditemukan.'];
        }
        if ($inv->status_posting === 'VOID') {
            return ['ok' => false, 'error' => 'Invoice sudah berstatus VOID.'];
        }
        if ((float) $inv->total_terbayar_dec > 0 || (float) $inv->total_retur_dec > 0) {
            return ['ok' => false, 'error' => 'Invoice sudah memiliki pembayaran atau retur aktif. Void pembayaran/retur terlebih dahulu.'];
        }
        if ($this->_colExistsDirect('invoice', 'id_faktur_induk')) {
            $childCnt = $this->db->where('id_faktur_induk', (int) $idInvoice)
                ->where('status', 1)->where('status_posting !=', 'VOID')
                ->count_all_results('invoice');
            if ($childCnt > 0) {
                return ['ok' => false, 'error' => 'Faktur di Muka / Proforma ini sudah memiliki Faktur Final aktif. Void faktur finalnya terlebih dahulu.'];
            }
        }
        if ($this->_tableExistsDirect('acc_faktur_pajak')) {
            $lockedFp = $this->db->where('arah', 'KELUARAN')->where('sumber_modul', 'INVOICE')
                ->where('sumber_id', (int) $idInvoice)->where_in('status_coretax', ['EXPORTED', 'APPROVED'])
                ->count_all_results('acc_faktur_pajak');
            if ($lockedFp > 0) {
                return ['ok' => false, 'error' => 'Invoice sudah memiliki Faktur Pajak berstatus EXPORTED/APPROVED di Coretax. Batalkan Faktur Pajak terlebih dahulu atau gunakan Retur Penjualan.'];
            }
        }

        $this->db->trans_begin();
        if (!empty($inv->id_jurnal)) {
            $v1 = $accEngine->voidJournal((int) $inv->id_jurnal, $reason, $inv->tgl_invoice, false);
            if (!$v1['ok']) {
                $this->db->trans_rollback();
                return $v1;
            }
        }
        if (!empty($inv->id_jurnal_hpp)) {
            $v2 = $accEngine->voidJournal((int) $inv->id_jurnal_hpp, $reason, $inv->tgl_invoice, false);
            if (!$v2['ok']) {
                $this->db->trans_rollback();
                return $v2;
            }
        }

        $this->db->where('id_invoice', (int) $idInvoice)->update('invoice', [
            'status_posting'   => 'VOID',
            'sisa_piutang_dec' => 0,
            'void_by'          => $userId,
            'void_at'          => date('Y-m-d H:i:s'),
            'void_reason'      => $reason,
        ]);
        if ($this->_tableExistsDirect('acc_faktur_pajak')) {
            $this->db->where('arah', 'KELUARAN')->where('sumber_modul', 'INVOICE')
                ->where('sumber_id', (int) $idInvoice)->where('status_coretax !=', 'CANCELLED')
                ->update('acc_faktur_pajak', ['status_coretax' => 'CANCELLED', 'updated_at' => date('Y-m-d H:i:s')]);
        }

        // Release linked Surat Jalan so it can be re-invoiced after void
        if ($this->_tableExistsDirect('pengeluaran_barang')) {
            $this->db->where('id_invoice', (int) $idInvoice)->update('pengeluaran_barang', ['id_invoice' => null]);
        }
        if ($this->_tableExistsDirect('detail_barang_keluar') && $this->_tableExistsDirect('detail_barang_invoice')) {
            $detInvIds = $this->db->select('id_detail_barang_invoice')->where('id_invoice', (int) $idInvoice)->get('detail_barang_invoice')->result();
            $ids = array_map(function ($r) { return (int) $r->id_detail_barang_invoice; }, $detInvIds);
            if (!empty($ids)) {
                $this->db->where_in('id_detail_barang_invoice', $ids)->update('detail_barang_keluar', ['id_detail_barang_invoice' => null]);
            }
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal membatalkan invoice.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_invoice' => $inv->no_invoice];
    }

    /**
     * Convert a PROFORMA or FAKTUR_DIMUKA invoice into a DRAFT REGULER (Final) invoice.
     * If source is a POSTED FAKTUR_DIMUKA, pre-fills dp_potong_dec with its grand total (or paid amount)
     * so posting the final invoice automatically offsets Uang Muka Penjualan.
     */
    public function convertAdvanceToFinalInvoice($idSourceInvoice, $userId, $accEngine)
    {
        $src = $this->getInvoiceFull((int) $idSourceInvoice);
        if (!$src) {
            return ['ok' => false, 'error' => 'Faktur sumber tidak ditemukan.'];
        }
        $srcType = strtoupper((string) ($src->jenis_faktur ?? 'REGULER'));
        if (!in_array($srcType, ['PROFORMA', 'FAKTUR_DIMUKA'], true)) {
            return ['ok' => false, 'error' => 'Hanya Proforma atau Faktur di Muka yang dapat dikonversi ke Faktur Final.'];
        }
        if ($src->status_posting === 'VOID') {
            return ['ok' => false, 'error' => 'Faktur sumber sudah berstatus Batal / VOID.'];
        }
        if ($this->_colExistsDirect('invoice', 'id_faktur_induk')) {
            $existingFinal = $this->db->select('id_invoice, no_invoice')
                ->where('id_faktur_induk', (int) $idSourceInvoice)
                ->where('status', 1)
                ->where('status_posting !=', 'VOID')
                ->get('invoice')->row();
            if ($existingFinal) {
                return ['ok' => false, 'error' => 'Faktur Penjualan ' . $existingFinal->no_invoice . ' sudah terbit dari dokumen ini.'];
            }
        }

        $dpPotong = 0.0;
        if ($srcType === 'FAKTUR_DIMUKA' && $src->status_posting === 'POSTED') {
            // Offset only DPP Uang Muka (excluding PPN already booked on FAKTUR_DIMUKA)
            $dpPotong = (float) $src->dpp_dec;
        }

        $header = [
            'id_invoice'             => 0,
            'id_customer'            => (int) $src->id_customer,
            'id_marketing'           => (int) $src->id_marketing,
            'id_syarat_pembayaran'   => (int) $src->id_syarat_pembayaran,
            'id_tarif_pajak'         => (int) $src->id_tarif_pajak,
            'id_po_masuk'            => (int) ($src->id_po_masuk ?? 0),
            'id_pengeluaran_barang'  => 0,
            'id_faktur_induk'        => (int) $src->id_invoice,
            'jenis_faktur'           => 'REGULER',
            'mode_pajak'             => strtoupper((string) ($src->mode_pajak ?? 'PPN_EXCLUDE')),
            'dp_potong_dec'          => $dpPotong,
            'default_print_template' => (string) ($src->default_print_template ?? 'ppn_ttd_cap'),
            'no_invoice'             => '',
            'tgl_invoice'            => date('Y-m-d'),
            'tgl_jatuh_tempo'        => date('Y-m-d', strtotime('+30 days')),
            'no_po'                  => (string) ($src->no_po ?? ''),
            'currency_code'          => (string) ($src->currency_code ?? 'IDR'),
            'kurs'                   => (float) ($src->kurs ?: 1),
            'ongkir'                 => (float) ($src->ongkir_dec ?? 0),
            'kode_trx_pajak'         => (string) ($src->kode_trx_pajak ?? '04'),
            'catatan'                => trim('Konversi dari ' . $srcType . ' ' . $src->no_invoice . (!empty($src->catatan) ? ' — ' . $src->catatan : '')),
        ];

        $items = [];
        foreach ($src->items as $it) {
            $items[] = [
                'id_barang' => (int) $it->id_barang,
                'qty'       => (float) $it->qty,
                'harga'     => self::parseNominal($it->harga),
                'discount'  => self::parseNominal($it->discount),
            ];
        }

        $srcInst = !empty($src->installments) && is_array($src->installments) ? $src->installments : null;
        return $this->saveInvoice($header, $items, false, $userId, $accEngine, $srcInst);
    }

    /* =========================================================================
       PIUTANG USAHA (AR PAYMENTS & AGING)
       ========================================================================= */

    public function getUnpaidInvoicesByCustomer($idCustomer, $includePaymentId = 0)
    {
        $rows = $this->db->select('id_invoice, no_invoice, tgl_invoice, tgl_jatuh_tempo, no_po, currency_code, kurs, piutang_tagih_dec, total_terbayar_dec, total_retur_dec, sisa_piutang_dec')
            ->from('invoice')
            ->where('status', 1)
            ->where('status_posting', 'POSTED')
            ->where('id_customer', (int) $idCustomer)
            ->where('sisa_piutang_dec >', 0.01)
            ->order_by('tgl_invoice', 'ASC')
            ->get()
            ->result();

        if ((int) $includePaymentId > 0) {
            $pay = $this->getArPaymentById((int) $includePaymentId);
            if ($pay && $pay->status === 'POSTED' && (int) $pay->id_customer === (int) $idCustomer && !empty($pay->details)) {
                $allocMap = [];
                foreach ($pay->details as $d) {
                    $allocMap[(int) $d->id_invoice] = round(($allocMap[(int) $d->id_invoice] ?? 0.0) + (float) $d->jumlah_bayar_orig, 2);
                }
                $seen = [];
                foreach ($rows as $r) {
                    $iid = (int) $r->id_invoice;
                    $seen[$iid] = true;
                    if (isset($allocMap[$iid])) {
                        $r->sisa_piutang_dec = round((float) $r->sisa_piutang_dec + $allocMap[$iid], 2);
                        $r->allocated_orig   = $allocMap[$iid];
                    }
                }
                $missingIds = array_values(array_diff(array_keys($allocMap), array_keys($seen)));
                if (!empty($missingIds)) {
                    $extra = $this->db->select('id_invoice, no_invoice, tgl_invoice, tgl_jatuh_tempo, no_po, currency_code, kurs, piutang_tagih_dec, total_terbayar_dec, total_retur_dec, sisa_piutang_dec')
                        ->from('invoice')
                        ->where('status', 1)
                        ->where('status_posting', 'POSTED')
                        ->where_in('id_invoice', $missingIds)
                        ->order_by('tgl_invoice', 'ASC')
                        ->get()->result();
                    foreach ($extra as $er) {
                        $iid = (int) $er->id_invoice;
                        $er->sisa_piutang_dec = round((float) $er->sisa_piutang_dec + ($allocMap[$iid] ?? 0.0), 2);
                        $er->allocated_orig   = $allocMap[$iid] ?? 0.0;
                        $rows[] = $er;
                    }
                }
            }
        }
        return $rows;
    }

    public function getArPaymentList($filters = [])
    {
        $this->db->select('p.*, c.nama_customer, coa.kode_akun, coa.nama_akun AS nama_kas_bank, jh.no_jurnal')
            ->from('acc_pembayaran_piutang p')
            ->join('customer c', 'c.id_customer = p.id_customer', 'left')
            ->join('acc_coa coa', 'coa.id = p.id_coa_kas_bank', 'left')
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

    public function getArPaymentById($id)
    {
        $hdr = $this->db->select('p.*, c.nama_customer, coa.kode_akun, coa.nama_akun AS nama_kas_bank, jh.no_jurnal')
            ->from('acc_pembayaran_piutang p')
            ->join('customer c', 'c.id_customer = p.id_customer', 'left')
            ->join('acc_coa coa', 'coa.id = p.id_coa_kas_bank', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = p.id_jurnal', 'left')
            ->where('p.id', (int) $id)
            ->get()
            ->row();
        if (!$hdr) {
            return null;
        }
        $hdr->details = $this->db->select('d.*, i.no_invoice, i.tgl_invoice')
            ->from('acc_pembayaran_piutang_detail d')
            ->join('invoice i', 'i.id_invoice = d.id_invoice', 'left')
            ->where('d.id_pembayaran', (int) $id)
            ->get()
            ->result();
        return $hdr;
    }

    public function postArPayment(array $h, array $allocations, $userId, $accEngine)
    {
        $idEdit    = (int) ($h['id'] ?? 0);
        $tgl       = !empty($h['tgl_pembayaran']) ? date('Y-m-d', strtotime($h['tgl_pembayaran'])) : date('Y-m-d');
        $idCust    = (int) ($h['id_customer'] ?? 0);
        $idCoaBank = (int) ($h['id_coa_kas_bank'] ?? 0);
        $curr      = strtoupper(trim((string) ($h['currency_code'] ?? 'IDR'))) ?: 'IDR';
        $kurs      = ($curr === 'IDR') ? 1.0 : (float) ($h['kurs'] ?? $accEngine->getKurs($curr, $tgl));
        $pphIdr            = round(max(0, (float) ($h['total_potongan_pph_idr'] ?? 0)), 2);
        $jenisPph          = strtoupper(trim((string) ($h['jenis_pph'] ?? '')));
        $biayaBank         = round(max(0, (float) ($h['biaya_bank_idr'] ?? 0)), 2);
        $potonganPenjualan = round(max(0, (float) ($h['potongan_penjualan_idr'] ?? 0)), 2);

        if ($pphIdr > 0 && !in_array($jenisPph, ['PPH22', 'PPH23', 'PPN'], true)) {
            return ['ok' => false, 'error' => 'Pilih jenis Potongan PPh/PPN (PPh 22 / PPh 23 / PPN) terlebih dahulu jika Nominal PPh/PPN > 0.'];
        }
        if ($jenisPph !== '' && $pphIdr <= 0) {
            return ['ok' => false, 'error' => 'Nominal PPh/PPN (IDR) wajib diisi lebih dari 0 karena Anda memilih ' . $jenisPph . ' (atau pilih "-- Tanpa PPh/PPN --").'];
        }

        if ($idCust <= 0 || $idCoaBank <= 0 || empty($allocations)) {
            return ['ok' => false, 'error' => 'Customer, Rekening Kas/Bank, dan minimal 1 alokasi invoice wajib diisi.'];
        }
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $existing = null;
        if ($idEdit > 0) {
            $existing = $this->getArPaymentById($idEdit);
            if (!$existing || $existing->status !== 'POSTED') {
                return ['ok' => false, 'error' => 'Penerimaan piutang tidak ditemukan atau sudah VOID.'];
            }
            if (!empty($existing->id_jurnal) && $accEngine->isJournalReconciled((int) $existing->id_jurnal)) {
                return ['ok' => false, 'error' => 'Penerimaan piutang ini sudah terekonsiliasi di Rekonsiliasi Bank dan terkunci dari edit.'];
            }
            $oldPer = $accEngine->assertPeriodOpen($existing->tgl_pembayaran);
            if (!$oldPer['ok']) {
                return ['ok' => false, 'error' => 'Periode tanggal penerimaan lama (' . $existing->tgl_pembayaran . ') sudah ditutup.'];
            }
        }

        $this->db->trans_begin();

        if ($existing) {
            if (!empty($existing->id_jurnal)) {
                $vOld = $accEngine->voidJournal((int) $existing->id_jurnal, 'Revisi Penerimaan Piutang ' . $existing->no_pembayaran, $existing->tgl_pembayaran, false);
                if (!$vOld['ok']) {
                    $this->db->trans_rollback();
                    return $vOld;
                }
            }
            foreach (($existing->details ?? []) as $od) {
                $oldInv = $this->db->query("SELECT * FROM invoice WHERE id_invoice = ? FOR UPDATE", [(int) $od->id_invoice])->row();
                if ($oldInv) {
                    $revTerbayar = round(max(0.0, (float) $oldInv->total_terbayar_dec - (float) $od->jumlah_bayar_orig), 2);
                    $revSisa     = round(max(0.0, (float) $oldInv->piutang_tagih_dec - $revTerbayar - (float) $oldInv->total_retur_dec), 2);
                    $revStatus   = $revSisa <= 0.01 ? 'PAID' : (($revTerbayar > 0.01 || (float) $oldInv->total_retur_dec > 0.01) ? 'PARTIAL' : 'UNPAID');
                    $this->db->where('id_invoice', (int) $oldInv->id_invoice)->update('invoice', [
                        'total_terbayar_dec' => $revTerbayar,
                        'sisa_piutang_dec'   => $revSisa,
                        'status_bayar'       => $revStatus,
                    ]);
                }
            }
            $this->db->where('id_pembayaran', (int) $existing->id)->delete('acc_pembayaran_piutang_detail');
        }

        $totAlokasiOrig = 0.0;
        $totArCreditIdr = 0.0;
        $totFxDiff      = 0.0;
        $detailInserts  = [];

        foreach ($allocations as $al) {
            $idInv = (int) ($al['id_invoice'] ?? 0);
            $amt   = round(max(0, (float) ($al['jumlah_bayar'] ?? 0)), 2);
            if ($idInv <= 0 || $amt <= 0) {
                continue;
            }
            $inv = $this->db->query("SELECT * FROM invoice WHERE id_invoice = ? FOR UPDATE", [$idInv])->row();
            if (!$inv || (int) $inv->status !== 1 || $inv->status_posting !== 'POSTED') {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'Invoice #' . $idInv . ' tidak valid atau belum diposting.'];
            }
            if ((int) $inv->id_customer !== $idCust) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'Invoice ' . $inv->no_invoice . ' bukan milik customer yang dipilih.'];
            }
            $invCurr = strtoupper(trim((string) ($inv->currency_code ?: 'IDR'))) ?: 'IDR';
            if ($invCurr !== $curr) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'Mata uang invoice ' . $inv->no_invoice . ' (' . $invCurr . ') tidak sesuai dengan mata uang pembayaran (' . $curr . ').'];
            }
            if ($amt > ((float) $inv->sisa_piutang_dec + 0.01)) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'Jumlah bayar untuk ' . $inv->no_invoice . ' melebihi sisa piutang.'];
            }

            $kursInv = (float) ($inv->kurs ?: 1.0);
            $arIdr   = round($amt * $kursInv, 2);
            $fxDiff  = self::calculateFxSettlementDiff($amt, $kursInv, $kurs);

            $totAlokasiOrig = round($totAlokasiOrig + $amt, 2);
            $totArCreditIdr = round($totArCreditIdr + $arIdr, 2);
            $totFxDiff      = round($totFxDiff + $fxDiff, 2);

            $newTerbayar = round((float) $inv->total_terbayar_dec + $amt, 2);
            $newSisa     = round(max(0.0, (float) $inv->piutang_tagih_dec - $newTerbayar - (float) $inv->total_retur_dec), 2);
            $newStatus   = $newSisa <= 0.01 ? 'PAID' : 'PARTIAL';

            $this->db->where('id_invoice', $idInv)->update('invoice', [
                'total_terbayar_dec' => $newTerbayar,
                'sisa_piutang_dec'   => $newSisa,
                'status_bayar'       => $newStatus,
            ]);

            $detailInserts[] = [
                'id_invoice'        => $idInv,
                'jumlah_bayar_orig' => $amt,
                'jumlah_bayar_idr'  => round($amt * $kurs, 2),
                'kurs_invoice'      => $kursInv,
                'kurs_bayar'        => $kurs,
                'selisih_kurs_idr'  => $fxDiff,
            ];
        }

        if (empty($detailInserts)) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Isi minimal 1 nominal pembayaran invoice > 0.'];
        }

        $totSettleIdr  = round($totAlokasiOrig * $kurs, 2);
        $netCashIdr    = round($totSettleIdr - $pphIdr - $biayaBank - $potonganPenjualan, 2);
        if ($netCashIdr < 0) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Potongan PPh/PPN + Biaya Bank + Potongan Penjualan melebihi total pembayaran.'];
        }
        $netCashOrig = round($netCashIdr / $kurs, 2);

        $setting = $accEngine->getSetting();
        $prefix  = ($setting && !empty($setting->prefix_kas_masuk)) ? $setting->prefix_kas_masuk : 'KM';
        $noPay   = $existing ? $existing->no_pembayaran : $accEngine->generateNoDokumen('AR_PAYMENT', $prefix, $tgl);
        $now     = date('Y-m-d H:i:s');

        $payPayload = [
            'no_pembayaran'             => $noPay,
            'tgl_pembayaran'            => $tgl,
            'id_customer'               => $idCust,
            'id_coa_kas_bank'           => $idCoaBank,
            'metode_bayar'              => $h['metode_bayar'] ?? 'TRANSFER',
            'no_referensi'              => $h['no_referensi'] ?? null,
            'currency_code'             => $curr,
            'kurs'                      => $kurs,
            'total_diterima_orig'       => $netCashOrig,
            'total_diterima_idr'        => $netCashIdr,
            'total_potongan_pph_idr'    => $pphIdr,
            'jenis_pph'                 => $jenisPph ?: null,
            'biaya_bank_idr'            => $biayaBank,
            'potongan_penjualan_idr'    => $potonganPenjualan,
            'selisih_kurs_idr'          => $totFxDiff,
            'total_alokasi_piutang_idr' => $totArCreditIdr,
            'keterangan'                => $h['keterangan'] ?? null,
            'status'                    => 'POSTED',
            'updated_at'                => $now,
        ];
        if ($existing) {
            $idPay = (int) $existing->id;
            $this->db->where('id', $idPay)->update('acc_pembayaran_piutang', $payPayload);
        } else {
            $payPayload['created_by'] = $userId;
            $payPayload['created_at'] = $now;
            $this->db->insert('acc_pembayaran_piutang', $payPayload);
            $idPay = (int) $this->db->insert_id();
        }

        foreach ($detailInserts as &$di) {
            $di['id_pembayaran'] = $idPay;
        }
        $this->db->insert_batch('acc_pembayaran_piutang_detail', $detailInserts);

        // Journal Lines
        $coaAr       = $accEngine->getDefaultCoaId('coa_piutang_usaha');
        if ($jenisPph === 'PPN') {
            $coaPph = $accEngine->getDefaultCoaId('coa_ppn_keluaran');
        } elseif ($jenisPph === 'PPH22') {
            $coaPph = $accEngine->getDefaultCoaId('coa_um_pph22');
        } else {
            $coaPph = $accEngine->getDefaultCoaId('coa_um_pph23');
        }
        $coaBankFee  = $accEngine->getDefaultCoaId('coa_biaya_bank');
        $coaPotongan = $accEngine->getDefaultCoaId('coa_diskon_penjualan');
        $coaLabaKurs = $accEngine->getDefaultCoaId('coa_laba_kurs_real');
        $coaRugiKurs = $accEngine->getDefaultCoaId('coa_rugi_kurs_real');

        $jLines = [];
        if ($netCashIdr > 0) {
            $bankCoa = $this->db->select('currency_code')->where('id', $idCoaBank)->get('acc_coa')->row();
            $bankCurr = strtoupper(trim((string) ($bankCoa->currency_code ?? 'IDR'))) ?: 'IDR';
            $jLines[] = [
                'id_coa'        => $idCoaBank,
                'debit_idr'     => $netCashIdr,
                'kredit_idr'    => 0,
                'currency_code' => $bankCurr === $curr ? $curr : 'IDR',
                'kurs'          => $bankCurr === $curr ? $kurs : 1.0,
                'debit_orig'    => $bankCurr === $curr ? $netCashOrig : $netCashIdr,
                'keterangan'    => 'Penerimaan ' . $noPay,
            ];
        }
        if ($pphIdr > 0) {
            if (!$coaPph) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => ($jenisPph === 'PPN' ? 'Akun COA PPN Keluaran belum diatur di Preferensi.' : 'Akun COA Uang Muka PPh belum diatur di Preferensi.')];
            }
            $jLines[] = ['id_coa' => $coaPph, 'debit_idr' => $pphIdr, 'kredit_idr' => 0, 'keterangan' => 'Potongan ' . ($jenisPph ?: 'PPh') . ' ' . $noPay];
        }
        if ($biayaBank > 0) {
            if (!$coaBankFee) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Akun COA Biaya Bank belum diatur di Preferensi.']; }
            $jLines[] = ['id_coa' => $coaBankFee, 'debit_idr' => $biayaBank, 'kredit_idr' => 0, 'keterangan' => 'Biaya Bank ' . $noPay];
        }
        if ($potonganPenjualan > 0) {
            if (!$coaPotongan) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Akun COA Potongan / Diskon Penjualan belum diatur di Preferensi.']; }
            $jLines[] = ['id_coa' => $coaPotongan, 'debit_idr' => $potonganPenjualan, 'kredit_idr' => 0, 'keterangan' => 'Potongan Penjualan ' . $noPay];
        }
        if ($totFxDiff < -0.009) {
            if (!$coaRugiKurs) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Akun COA Rugi Selisih Kurs belum diatur di Preferensi.']; }
            $jLines[] = ['id_coa' => $coaRugiKurs, 'debit_idr' => abs($totFxDiff), 'kredit_idr' => 0, 'keterangan' => 'Rugi Selisih Kurs ' . $noPay];
        }
        $jLines[] = ['id_coa' => $coaAr, 'debit_idr' => 0, 'kredit_idr' => $totArCreditIdr, 'currency_code' => $curr, 'kurs' => $kurs, 'kredit_orig' => $totAlokasiOrig, 'tipe_kontak' => 'CUSTOMER', 'id_kontak' => $idCust, 'keterangan' => 'Pelunasan Piutang ' . $noPay];
        if ($totFxDiff > 0.009) {
            if (!$coaLabaKurs) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Akun COA Laba Selisih Kurs belum diatur di Preferensi.']; }
            $jLines[] = ['id_coa' => $coaLabaKurs, 'debit_idr' => 0, 'kredit_idr' => $totFxDiff, 'keterangan' => 'Laba Selisih Kurs ' . $noPay];
        }

        $jRes = $accEngine->postJournal([
            'tgl_jurnal'    => $tgl,
            'sumber_modul'  => 'AR_PAYMENT',
            'sumber_id'     => $idPay,
            'sumber_no'     => $noPay,
            'deskripsi'     => 'Penerimaan Penjualan ' . $noPay,
            'currency_code' => $curr,
            'kurs'          => $kurs,
            'is_auto'       => 1,
            'created_by'    => $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }

        $this->db->where('id', $idPay)->update('acc_pembayaran_piutang', ['id_jurnal' => (int) $jRes['id_jurnal']]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan penerimaan piutang.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idPay, 'no_pembayaran' => $noPay, 'id_jurnal' => (int) $jRes['id_jurnal'], 'revised' => (bool) $existing];
    }

    public function voidArPayment($idPay, $reason, $userId, $accEngine)
    {
        $pay = $this->getArPaymentById($idPay);
        if (!$pay) {
            return ['ok' => false, 'error' => 'Pembayaran tidak ditemukan.'];
        }
        if ($pay->status === 'VOID') {
            return ['ok' => false, 'error' => 'Pembayaran sudah berstatus VOID.'];
        }
        if (!empty($pay->id_jurnal)) {
            $this->load->model('Md_acc_cashbank', 'md_acc_cashbank');
            if ($this->md_acc_cashbank->isJournalReconciled((int) $pay->id_jurnal)) {
                return ['ok' => false, 'error' => 'Penerimaan piutang ini sudah terekonsiliasi di Rekonsiliasi Bank dan terkunci dari VOID.'];
            }
        }

        $this->db->trans_begin();
        if (!empty($pay->id_jurnal)) {
            $vRes = $accEngine->voidJournal((int) $pay->id_jurnal, $reason, $pay->tgl_pembayaran, false);
            if (!$vRes['ok']) {
                $this->db->trans_rollback();
                return $vRes;
            }
        }

        foreach ($pay->details as $d) {
            $inv = $this->db->where('id_invoice', (int) $d->id_invoice)->get('invoice')->row();
            if ($inv) {
                $newTerbayar = round(max(0.0, (float) $inv->total_terbayar_dec - (float) $d->jumlah_bayar_orig), 2);
                $newSisa     = round(max(0.0, (float) $inv->piutang_tagih_dec - $newTerbayar - (float) $inv->total_retur_dec), 2);
                $newStatus   = $newSisa <= 0.01 ? 'PAID' : (($newTerbayar > 0.01 || (float) $inv->total_retur_dec > 0.01) ? 'PARTIAL' : 'UNPAID');
                $this->db->where('id_invoice', (int) $inv->id_invoice)->update('invoice', [
                    'total_terbayar_dec' => $newTerbayar,
                    'sisa_piutang_dec'   => $newSisa,
                    'status_bayar'       => $newStatus,
                ]);
            }
        }

        $this->db->where('id', (int) $pay->id)->update('acc_pembayaran_piutang', [
            'status'      => 'VOID',
            'void_by'     => $userId,
            'void_at'     => date('Y-m-d H:i:s'),
            'void_reason' => $reason,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal membatalkan penerimaan piutang.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_pembayaran' => $pay->no_pembayaran];
    }

    public function getArAging($asOfDate, $idCustomer = 0)
    {
        $asOf = $asOfDate ?: date('Y-m-d');
        // Historical as-of-date reconstruction: start from posted invoices <= asOf and subtract payments/returns/DP allocations dated <= asOf
        $this->db->select('i.id_invoice, i.no_invoice, i.tgl_invoice, i.tgl_jatuh_tempo, i.id_customer, c.nama_customer, i.currency_code, i.kurs, i.piutang_tagih_dec, i.total_terbayar_dec, i.sisa_piutang_dec')
            ->from('invoice i')
            ->join('customer c', 'c.id_customer = i.id_customer', 'left')
            ->where('i.status', 1)
            ->where('i.status_posting', 'POSTED')
            ->where('i.piutang_tagih_dec >', 0.01)
            ->where('i.tgl_invoice <=', $asOf);
        if ((int) $idCustomer > 0) {
            $this->db->where('i.id_customer', (int) $idCustomer);
        }
        $rawRows = $this->db->order_by('c.nama_customer', 'ASC')->order_by('i.tgl_jatuh_tempo', 'ASC')->get()->result();

        $paidMap = [];
        if ($this->_tableExistsDirect('acc_pembayaran_piutang_detail') && $this->_tableExistsDirect('acc_pembayaran_piutang')) {
            $pRows = $this->db->select('d.id_invoice, COALESCE(SUM(d.jumlah_bayar_orig), 0) AS paid', false)
                ->from('acc_pembayaran_piutang_detail d')
                ->join('acc_pembayaran_piutang p', 'p.id = d.id_pembayaran', 'inner')
                ->where('p.status', 'POSTED')->where('p.tgl_pembayaran <=', $asOf)
                ->group_by('d.id_invoice')->get()->result();
            foreach ($pRows as $pr) {
                $paidMap[(int) $pr->id_invoice] = round((float) $pr->paid, 2);
            }
        }
        if ($this->_tableExistsDirect('acc_uang_muka_alokasi')) {
            $dpRows = $this->db->select('id_dokumen, COALESCE(SUM(nominal_pakai_orig), 0) AS dp_paid', false)
                ->where('tipe_dokumen', 'INVOICE')->where('status', 'POSTED')->where('tgl_alokasi <=', $asOf)
                ->group_by('id_dokumen')->get('acc_uang_muka_alokasi')->result();
            foreach ($dpRows as $dr) {
                $paidMap[(int) $dr->id_dokumen] = round(($paidMap[(int) $dr->id_dokumen] ?? 0.0) + (float) $dr->dp_paid, 2);
            }
        }
        $retMap = [];
        if ($this->_tableExistsDirect('acc_retur_penjualan')) {
            $rRows = $this->db->select('id_invoice, COALESCE(SUM(total_retur_idr), 0) AS ret_idr', false)
                ->where('status', 'POSTED')->where('tgl_retur <=', $asOf)
                ->group_by('id_invoice')->get('acc_retur_penjualan')->result();
            foreach ($rRows as $rr) {
                $retMap[(int) $rr->id_invoice] = round((float) $rr->ret_idr, 2);
            }
        }

        $asTs    = strtotime($asOf);
        $summary = ['not_due' => 0.0, 'd1_30' => 0.0, 'd31_60' => 0.0, 'd61_90' => 0.0, 'd90_plus' => 0.0, 'total' => 0.0];
        $rows    = [];

        foreach ($rawRows as $r) {
            $kurs     = (float) ($r->kurs ?: 1.0);
            $paidAsOf = $paidMap[(int) $r->id_invoice] ?? 0.0;
            $retOrig  = $kurs > 0 ? round(($retMap[(int) $r->id_invoice] ?? 0.0) / $kurs, 2) : 0.0;
            $sisaOrig = round(max(0.0, (float) $r->piutang_tagih_dec - $paidAsOf - $retOrig), 2);
            if ($sisaOrig <= 0.01) {
                continue;
            }
            $r->total_terbayar_dec = $paidAsOf;
            $r->sisa_piutang_dec   = $sisaOrig;

            $dueStr = !empty($r->tgl_jatuh_tempo) ? $r->tgl_jatuh_tempo : $r->tgl_invoice;
            $days   = (int) floor(($asTs - strtotime($dueStr)) / 86400);
            $sisa   = round($sisaOrig * $kurs, 2);
            $r->overdue_days = $days;
            $r->sisa_idr     = $sisa;
            $r->bucket       = 'not_due';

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

        return ['as_of' => $asOfDate, 'rows' => $rows, 'summary' => $summary];
    }

    /* =========================================================================
       RETUR PENJUALAN (CREDIT NOTE)
       ========================================================================= */

    public function getSalesReturnList($filters = [])
    {
        $this->db->select('r.*, i.no_invoice, c.nama_customer, g.nama_gudang, jh.no_jurnal')
            ->from('acc_retur_penjualan r')
            ->join('invoice i', 'i.id_invoice = r.id_invoice', 'left')
            ->join('customer c', 'c.id_customer = r.id_customer', 'left')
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

    public function getSalesReturnById($id)
    {
        $hdr = $this->db->select('r.*, i.no_invoice, c.nama_customer, g.nama_gudang, jh.no_jurnal')
            ->from('acc_retur_penjualan r')
            ->join('invoice i', 'i.id_invoice = r.id_invoice', 'left')
            ->join('customer c', 'c.id_customer = r.id_customer', 'left')
            ->join('gudang g', 'g.id_gudang = r.id_gudang', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = r.id_jurnal', 'left')
            ->where('r.id', (int) $id)
            ->get()
            ->row();
        if (!$hdr) {
            return null;
        }
        $hdr->lines = $this->db->select('d.*, b.kode_barang, b.nama_barang')
            ->from('acc_retur_penjualan_detail d')
            ->join('barang b', 'b.id_barang = d.id_barang', 'left')
            ->where('d.id_retur', (int) $id)
            ->get()
            ->result();
        return $hdr;
    }

    public function postSalesReturn(array $h, array $items, $userId, $accEngine, $invVal)
    {
        $idEdit   = (int) ($h['id'] ?? 0);
        $idInv    = (int) ($h['id_invoice'] ?? 0);
        $idGudang = (int) ($h['id_gudang'] ?? 0);
        $tgl      = !empty($h['tgl_retur']) ? date('Y-m-d', strtotime($h['tgl_retur'])) : date('Y-m-d');
        $inv      = $this->getInvoiceFull($idInv);

        if (!$inv || $inv->status_posting !== 'POSTED') {
            return ['ok' => false, 'error' => 'Pilih Invoice yang sudah berstatus POSTED.'];
        }
        if ($idGudang <= 0) {
            return ['ok' => false, 'error' => 'Pilih gudang penerima barang retur.'];
        }
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $existing = null;
        if ($idEdit > 0) {
            $existing = $this->getSalesReturnById($idEdit);
            if (!$existing || $existing->status !== 'POSTED') {
                return ['ok' => false, 'error' => 'Retur penjualan tidak ditemukan atau sudah VOID.'];
            }
            $oldPer = $accEngine->assertPeriodOpen($existing->tgl_retur);
            if (!$oldPer['ok']) {
                return ['ok' => false, 'error' => 'Periode tanggal retur lama (' . $existing->tgl_retur . ') sudah ditutup.'];
            }
        }

        $curr     = strtoupper(trim((string) ($inv->currency_code ?? 'IDR'))) ?: 'IDR';
        $kurs     = ($curr === 'IDR') ? 1.0 : max(0.000001, (float) ($inv->kurs ?: 1.0));
        $retPrec  = ($curr === 'IDR') ? 0 : 2;
        $rawSub   = 0.0;
        $clean    = [];
        foreach ($items as $it) {
            $idBarang = (int) ($it['id_barang'] ?? 0);
            $qty      = round(max(0, (float) ($it['qty'] ?? 0)), 4);
            $harga    = round(max(0, (float) ($it['harga_satuan'] ?? 0)), 2);
            if ($idBarang <= 0 || $qty <= 0) {
                continue;
            }
            $sub     = round($qty * $harga, $retPrec);
            $rawSub  = round($rawSub + $sub, $retPrec);
            $clean[] = ['id_barang' => $idBarang, 'qty' => $qty, 'harga_satuan' => $harga, 'subtotal' => $sub];
        }
        if (empty($clean)) {
            return ['ok' => false, 'error' => 'Minimal 1 barang retur dengan Qty > 0.'];
        }

        $setting   = $accEngine->getSetting();
        $tarifPpn  = $setting ? (float) $setting->tarif_ppn : 12.0;
        $modePajak = strtoupper((string) ($inv->mode_pajak ?? 'PPN_EXCLUDE'));
        if ($modePajak === '' || (string) ($inv->kode_trx_pajak ?? '') === '00' || (float) ($inv->ppn_dec ?? 0) <= 0.009) {
            $modePajak = 'NON_PPN';
        }
        $taxCalc   = self::calculateInvoiceTax(
            $rawSub,
            0,
            0,
            $inv->kode_trx_pajak,
            $tarifPpn,
            (int) ($setting->gunakan_dpp_nilai_lain ?? 1) === 1,
            (int) ($setting->pembilang_dpp_nilai_lain ?? 11),
            (int) ($setting->penyebut_dpp_nilai_lain ?? 12),
            $modePajak,
            0.0,
            $retPrec
        );
        // Use extracted exclusive DPP from calculateInvoiceTax (prevents double-PPN on PPN_INCLUDE invoices)
        $dppReturOrig = (float) $taxCalc['dpp'];
        $ppnReturOrig = ($modePajak === 'NON_PPN' || $inv->ppn_dipungut_pemungut) ? 0.0 : (float) $taxCalc['ppn'];
        $totReturOrig = round($dppReturOrig + $ppnReturOrig, $retPrec);

        $availSisaInv = (float) $inv->sisa_piutang_dec;
        if ($existing && (int) $existing->id_invoice === $idInv) {
            $availSisaInv = round($availSisaInv + round((float) $existing->total_retur_idr / $kurs, 2), 2);
        }
        if ($totReturOrig > ($availSisaInv + 0.01)) {
            return ['ok' => false, 'error' => 'Total retur melebihi sisa piutang invoice (' . $curr . ' ' . number_format($availSisaInv, $retPrec, ',', '.') . ').'];
        }

        $dppReturIdr = round($dppReturOrig * $kurs, 2);
        $ppnReturIdr = round($ppnReturOrig * $kurs, 2);
        $totReturIdr = round($dppReturIdr + $ppnReturIdr, 2);

        $this->db->trans_begin();

        if ($existing) {
            if (!empty($existing->id_jurnal)) {
                $vOld = $accEngine->voidJournal((int) $existing->id_jurnal, 'Revisi Retur Penjualan ' . $existing->no_retur, $existing->tgl_retur, false);
                if (!$vOld['ok']) {
                    $this->db->trans_rollback();
                    return $vOld;
                }
            }
            foreach (($existing->lines ?? []) as $ol) {
                $outRes = $invVal->recordStockOut([
                    'tgl_transaksi' => $existing->tgl_retur,
                    'id_barang'     => (int) $ol->id_barang,
                    'id_gudang'     => (int) $existing->id_gudang,
                    'jenis_mutasi'  => 'OUT',
                    'sumber_modul'  => 'REVISI_RETUR_JUAL',
                    'sumber_id'     => (int) $existing->id,
                    'sumber_no'     => $existing->no_retur,
                    'qty'           => (float) $ol->qty,
                    'allow_expired' => true,
                    'keterangan'    => 'Revisi Retur ' . $existing->no_retur,
                    'created_by'    => $userId,
                ], false);
                if (empty($outRes['ok'])) {
                    $this->db->trans_rollback();
                    return ['ok' => false, 'error' => $outRes['error'] ?? 'Gagal membalik stok retur lama (stok sudah terpakai).'];
                }
            }
            $oldInvRow = $this->db->where('id_invoice', (int) $existing->id_invoice)->get('invoice')->row();
            if ($oldInvRow) {
                $kOldInv     = max(0.000001, (float) ($oldInvRow->kurs ?: 1.0));
                $oldRetOrig  = round((float) $existing->total_retur_idr / $kOldInv, 2);
                $revRetTot   = round(max(0.0, (float) $oldInvRow->total_retur_dec - $oldRetOrig), 2);
                $revSisa     = round(max(0.0, (float) $oldInvRow->piutang_tagih_dec - (float) $oldInvRow->total_terbayar_dec - $revRetTot), 2);
                $revStatus   = ((float) $oldInvRow->total_terbayar_dec <= 0.01 && $revRetTot <= 0.01) ? 'UNPAID' : ($revSisa <= 0.01 ? 'PAID' : 'PARTIAL');
                $this->db->where('id_invoice', (int) $oldInvRow->id_invoice)->update('invoice', [
                    'total_retur_dec'  => $revRetTot,
                    'sisa_piutang_dec' => $revSisa,
                    'status_bayar'     => $revStatus,
                ]);
            }
            $this->db->where('id_retur', (int) $existing->id)->delete('acc_retur_penjualan_detail');
            $inv = $this->getInvoiceFull($idInv);
        }

        $prefix  = ($setting && !empty($setting->prefix_retur_jual)) ? $setting->prefix_retur_jual : 'RJ';
        $noRetur = $existing ? $existing->no_retur : $accEngine->generateNoDokumen('RETUR_JUAL', $prefix, $tgl);
        $now     = date('Y-m-d H:i:s');

        $retPayload = [
            'no_retur'        => $noRetur,
            'tgl_retur'       => $tgl,
            'id_invoice'      => $idInv,
            'id_customer'     => (int) $inv->id_customer,
            'id_gudang'       => $idGudang,
            'alasan'          => $h['alasan'] ?? null,
            'dpp_retur_idr'   => $dppReturIdr,
            'ppn_retur_idr'   => $ppnReturIdr,
            'total_retur_idr' => $totReturIdr,
            'status'          => 'POSTED',
            'updated_at'      => $now,
        ];
        if ($existing) {
            $idRetur = (int) $existing->id;
            $this->db->where('id', $idRetur)->update('acc_retur_penjualan', $retPayload);
        } else {
            $retPayload['created_by'] = $userId;
            $retPayload['created_at'] = $now;
            $this->db->insert('acc_retur_penjualan', $retPayload);
            $idRetur = (int) $this->db->insert_id();
        }

        $totHppRetur = 0.0;
        $jLines      = [];
        $coaRetur    = $accEngine->getDefaultCoaId('coa_retur_penjualan') ?: $accEngine->getDefaultCoaId('coa_penjualan');
        $coaPpn      = $accEngine->getDefaultCoaId('coa_ppn_keluaran');
        $coaAr       = $accEngine->getDefaultCoaId('coa_piutang_usaha');
        $coaHpp      = $accEngine->getDefaultCoaId('coa_hpp');

        foreach ($clean as $cl) {
            $brg     = $this->db->select('avg_cost_idr, harga_beli_terakhir')->where('id_barang', $cl['id_barang'])->get('barang')->row();
            $hppUnit = $brg ? (float) ($brg->avg_cost_idr > 0 ? $brg->avg_cost_idr : $brg->harga_beli_terakhir) : 0.0;
            $hppTot  = round($cl['qty'] * $hppUnit, 2);
            $totHppRetur = round($totHppRetur + $hppTot, 2);

            $inRes = $invVal->recordStockIn([
                'tgl_transaksi' => $tgl,
                'id_barang'     => $cl['id_barang'],
                'id_gudang'     => $idGudang,
                'jenis_mutasi'  => 'RETUR_IN',
                'sumber_modul'  => 'RETUR_PENJUALAN',
                'sumber_id'     => $idRetur,
                'sumber_no'     => $noRetur,
                'unit_cost_idr' => $hppUnit,
                'qty'           => $cl['qty'],
                'keterangan'    => 'Retur Penjualan ' . $noRetur . ' (' . $inv->no_invoice . ')',
                'created_by'    => $userId,
            ], false);
            if (empty($inRes['ok'])) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => $inRes['error'] ?? 'Gagal mencatat stok masuk retur penjualan.'];
            }

            $this->db->insert('acc_retur_penjualan_detail', [
                'id_retur'         => $idRetur,
                'id_barang'        => $cl['id_barang'],
                'qty'              => $cl['qty'],
                'harga_satuan_idr' => round($cl['harga_satuan'] * $kurs, 2),
                'subtotal_idr'     => round($cl['subtotal'] * $kurs, 2),
                'hpp_unit_idr'     => $hppUnit,
                'hpp_total_idr'    => $hppTot,
            ]);

            if ($hppTot > 0 && $coaHpp) {
                $coaInv = $invVal->getItemInventoryCoaId($cl['id_barang']);
                $jLines[] = ['id_coa' => $coaInv, 'debit_idr' => $hppTot, 'kredit_idr' => 0, 'id_gudang' => $idGudang, 'keterangan' => 'Stok Retur ' . $noRetur];
                $jLines[] = ['id_coa' => $coaHpp, 'debit_idr' => 0, 'kredit_idr' => $hppTot, 'keterangan' => 'Pembalikan HPP ' . $noRetur];
            }
        }

        $jLines[] = ['id_coa' => $coaRetur, 'debit_idr' => $dppReturIdr, 'kredit_idr' => 0, 'currency_code' => $curr, 'kurs' => $kurs, 'debit_orig' => $dppReturOrig, 'keterangan' => 'Retur Penjualan ' . $noRetur];
        if ($ppnReturIdr > 0 && $coaPpn) {
            $jLines[] = ['id_coa' => $coaPpn, 'debit_idr' => $ppnReturIdr, 'kredit_idr' => 0, 'keterangan' => 'Nota Retur PPN ' . $noRetur];
        }
        $jLines[] = ['id_coa' => $coaAr, 'debit_idr' => 0, 'kredit_idr' => $totReturIdr, 'currency_code' => $curr, 'kurs' => $kurs, 'kredit_orig' => $totReturOrig, 'tipe_kontak' => 'CUSTOMER', 'id_kontak' => (int) $inv->id_customer, 'keterangan' => 'Pengurang Piutang ' . $inv->no_invoice];

        $jRes = $accEngine->postJournal([
            'tgl_jurnal'    => $tgl,
            'sumber_modul'  => 'RETUR_PENJUALAN',
            'sumber_id'     => $idRetur,
            'sumber_no'     => $noRetur,
            'deskripsi'     => 'Retur Penjualan ' . $noRetur . ' atas ' . $inv->no_invoice,
            'currency_code' => $curr,
            'kurs'          => $kurs,
            'is_auto'       => 1,
            'created_by'    => $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }

        $newReturTot = round((float) $inv->total_retur_dec + $totReturOrig, 2);
        $newSisa     = round(max(0.0, (float) $inv->piutang_tagih_dec - (float) $inv->total_terbayar_dec - $newReturTot), 2);
        $newStatus   = $newSisa <= 0.01 ? 'PAID' : (((float) $inv->total_terbayar_dec > 0 || $newReturTot > 0) ? 'PARTIAL' : 'UNPAID');

        $this->db->where('id_invoice', $idInv)->update('invoice', [
            'total_retur_dec'  => $newReturTot,
            'sisa_piutang_dec' => $newSisa,
            'status_bayar'     => $newStatus,
        ]);

        $this->db->where('id', $idRetur)->update('acc_retur_penjualan', [
            'total_hpp_retur_idr' => $totHppRetur,
            'id_jurnal'           => (int) $jRes['id_jurnal'],
        ]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan retur penjualan.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idRetur, 'no_retur' => $noRetur, 'revised' => (bool) $existing];
    }

    public function voidSalesReturn($idRetur, $reason, $userId, $accEngine, $invVal)
    {
        $ret = $this->getSalesReturnById($idRetur);
        if (!$ret || $ret->status === 'VOID') {
            return ['ok' => false, 'error' => 'Retur tidak ditemukan atau sudah VOID.'];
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
            $outRes = $invVal->recordStockOut([
                'tgl_transaksi' => $ret->tgl_retur,
                'id_barang'     => (int) $l->id_barang,
                'id_gudang'     => (int) $ret->id_gudang,
                'jenis_mutasi'  => 'OUT',
                'sumber_modul'  => 'VOID_RETUR_JUAL',
                'sumber_id'     => (int) $ret->id,
                'sumber_no'     => $ret->no_retur,
                'qty'           => (float) $l->qty,
                'allow_expired' => true,
                'keterangan'    => 'Void Retur ' . $ret->no_retur,
            ], false);
            if (empty($outRes['ok'])) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => $outRes['error'] ?? 'Gagal membalik stok retur penjualan (stok sudah terpakai).'];
            }
        }
        $inv = $this->db->where('id_invoice', (int) $ret->id_invoice)->get('invoice')->row();
        if ($inv) {
            $kursInv     = max(0.000001, (float) ($inv->kurs ?: 1.0));
            $retOrig     = round((float) $ret->total_retur_idr / $kursInv, 2);
            $newReturTot = round(max(0.0, (float) $inv->total_retur_dec - $retOrig), 2);
            $newSisa     = round(max(0.0, (float) $inv->piutang_tagih_dec - (float) $inv->total_terbayar_dec - $newReturTot), 2);
            $newStatus   = ((float) $inv->total_terbayar_dec <= 0.01 && $newReturTot <= 0.01) ? 'UNPAID' : ($newSisa <= 0.01 ? 'PAID' : 'PARTIAL');
            $this->db->where('id_invoice', (int) $inv->id_invoice)->update('invoice', [
                'total_retur_dec'  => $newReturTot,
                'sisa_piutang_dec' => $newSisa,
                'status_bayar'     => $newStatus,
            ]);
        }
        $this->db->where('id', (int) $ret->id)->update('acc_retur_penjualan', [
            'status'      => 'VOID',
            'void_by'     => $userId,
            'void_at'     => date('Y-m-d H:i:s'),
            'void_reason' => $reason,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal membatalkan retur penjualan.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_retur' => $ret->no_retur];
    }

    /* =========================================================================
       KWITANSI MANUAL (NON-JURNAL: DP / CICILAN / PELUNASAN / BEBAS)
       ========================================================================= */

    public function getInvoiceOptionsForKwitansi()
    {
        if (!$this->_tableExistsDirect('invoice')) {
            return [];
        }
        return $this->db->select('i.id_invoice, i.no_invoice, i.tgl_invoice, i.no_po, i.id_customer, c.nama_customer, i.currency_code, i.mode_pajak, i.grand_total_dec, i.piutang_tagih_dec, i.sisa_piutang_dec, i.status_posting, i.status_bayar')
            ->from('invoice i')
            ->join('customer c', 'c.id_customer = i.id_customer', 'left')
            ->where('i.status', 1)
            ->where('i.status_posting !=', 'VOID')
            ->order_by('i.tgl_invoice', 'DESC')
            ->order_by('i.id_invoice', 'DESC')
            ->limit(250)
            ->get()
            ->result();
    }

    public function getKwitansiList($filters = [])
    {
        if (!$this->_tableExistsDirect('acc_kwitansi_manual')) {
            return [];
        }
        $this->db->select('k.*, p.nama AS created_by_name')
            ->from('acc_kwitansi_manual k')
            ->join('pengguna p', 'p.pengguna_id = k.created_by', 'left');
        if (!empty($filters['tgl_dari'])) {
            $this->db->where('k.tgl_kwitansi >=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $this->db->where('k.tgl_kwitansi <=', $filters['tgl_sampai']);
        }
        if (!empty($filters['kategori'])) {
            $this->db->where('k.kategori', strtoupper(trim((string) $filters['kategori'])));
        }
        if (!empty($filters['status'])) {
            $this->db->where('k.status', strtoupper(trim((string) $filters['status'])));
        }
        if (!empty($filters['keyword'])) {
            $kw = trim((string) $filters['keyword']);
            $this->db->group_start()
                ->like('k.no_kwitansi', $kw)
                ->or_like('k.terima_dari', $kw)
                ->or_like('k.no_referensi', $kw)
                ->or_like('k.untuk_pembayaran', $kw)
                ->group_end();
        }
        return $this->db->order_by('k.tgl_kwitansi', 'DESC')->order_by('k.id', 'DESC')->limit(250)->get()->result();
    }

    public function getKwitansiById($id)
    {
        if (!$this->_tableExistsDirect('acc_kwitansi_manual')) {
            return null;
        }
        return $this->db->where('id', (int) $id)->get('acc_kwitansi_manual')->row();
    }

    public function saveKwitansi(array $d, $userId, $accEngine)
    {
        $idEdit = (int) ($d['id'] ?? 0);
        $tgl    = !empty($d['tgl_kwitansi']) ? date('Y-m-d', strtotime($d['tgl_kwitansi'])) : date('Y-m-d');
        $kat    = strtoupper(trim((string) ($d['kategori'] ?? 'DP')));
        if (!in_array($kat, ['DP', 'CICILAN', 'PELUNASAN', 'LAINNYA'], true)) {
            $kat = 'LAINNYA';
        }
        $terima = trim((string) ($d['terima_dari'] ?? ''));
        $untuk  = trim((string) ($d['untuk_pembayaran'] ?? ''));
        $curr   = strtoupper(trim((string) ($d['currency_code'] ?? 'IDR'))) ?: 'IDR';
        $nom    = round(max(0, (float) ($d['nominal'] ?? 0)), 2);

        if ($terima === '' || $untuk === '' || $nom <= 0) {
            return ['ok' => false, 'error' => 'Sudah Terima Dari, Untuk Pembayaran, dan Nominal > 0 wajib diisi.'];
        }

        $existing = null;
        if ($idEdit > 0) {
            $existing = $this->getKwitansiById($idEdit);
            if (!$existing) {
                return ['ok' => false, 'error' => 'Kwitansi tidak ditemukan.'];
            }
            if ($existing->status === 'BATAL') {
                return ['ok' => false, 'error' => 'Kwitansi yang sudah dibatalkan tidak dapat diedit.'];
            }
        }

        $noKwt = trim((string) ($d['no_kwitansi'] ?? ''));
        if ($noKwt === '') {
            $noKwt = $existing ? $existing->no_kwitansi : $accEngine->generateNoDokumen('KWITANSI_MANUAL', 'KWT/VYM', $tgl);
        }
        $dup = $this->db->where('no_kwitansi', $noKwt)->where('id !=', $idEdit)->get('acc_kwitansi_manual')->row();
        if ($dup) {
            return ['ok' => false, 'error' => 'Nomor kwitansi ' . $noKwt . ' sudah digunakan.'];
        }

        $now = date('Y-m-d H:i:s');
        $jRek = strtoupper(trim((string) ($d['jenis_rekening'] ?? 'PPN'))) === 'NON_PPN' ? 'NON_PPN' : 'PPN';
        $payload = [
            'no_kwitansi'      => $noKwt,
            'tgl_kwitansi'     => $tgl,
            'kategori'         => $kat,
            'jenis_rekening'   => $jRek,
            'id_invoice'       => !empty($d['id_invoice']) ? (int) $d['id_invoice'] : null,
            'id_customer'      => !empty($d['id_customer']) ? (int) $d['id_customer'] : null,
            'terima_dari'      => $terima,
            'no_referensi'     => trim((string) ($d['no_referensi'] ?? '')) ?: null,
            'currency_code'    => $curr,
            'nominal'          => $nom,
            'untuk_pembayaran' => $untuk,
            'catatan'          => trim((string) ($d['catatan'] ?? '')) ?: null,
            'updated_at'       => $now,
        ];

        if ($existing) {
            $this->db->where('id', $idEdit)->update('acc_kwitansi_manual', $payload);
            return ['ok' => true, 'id' => $idEdit, 'no_kwitansi' => $noKwt, 'revised' => true];
        }
        $payload['status']     = 'AKTIF';
        $payload['created_by'] = (int) $userId;
        $payload['created_at'] = $now;
        $this->db->insert('acc_kwitansi_manual', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id(), 'no_kwitansi' => $noKwt, 'revised' => false];
    }

    public function voidKwitansi($id, $reason = '')
    {
        $row = $this->getKwitansiById((int) $id);
        if (!$row) {
            return ['ok' => false, 'error' => 'Kwitansi tidak ditemukan.'];
        }
        if ($row->status === 'BATAL') {
            return ['ok' => false, 'error' => 'Kwitansi sudah berstatus BATAL.'];
        }
        $note = trim(((string) $row->catatan) . ($reason !== '' ? (' | Batal: ' . $reason) : ''));
        $this->db->where('id', (int) $id)->update('acc_kwitansi_manual', [
            'status'     => 'BATAL',
            'catatan'    => $note ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true, 'no_kwitansi' => $row->no_kwitansi];
    }
}
