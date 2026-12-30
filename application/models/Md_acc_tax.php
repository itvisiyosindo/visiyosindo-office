<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_tax
 * Manajemen Perpajakan & Coretax DJP:
 * - Faktur Pajak Keluaran (sinkron `invoice` & `detail_barang_invoice`)
 * - Faktur Pajak Masukan (sinkron `acc_pembelian` & PIB `acc_landed_cost`)
 * - SPT Masa PPN (termasuk Retur Jual/Beli & Netting Jurnal Masa)
 * - Rekap & Bukti Potong PPh 21 (`salary_history`), 22 (`acc_landed_cost` / AR), 23 & 4(2) (`acc_pembelian` / AR)
 */
class Md_acc_tax extends CI_Model
{
    protected static $tablesChecked = false;
    public $lastSchemaError = '';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_sales', 'md_acc_sales');
        $this->load->library('Coretax_xml_generator', null, 'coretax_xml');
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
        log_message('error', 'Md_acc_tax DDL failed: ' . $this->lastSchemaError);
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

        // 1. Non-destructive Coretax item classification columns on `barang`
        $this->_addColumnsIfMissing('barang', [
            'kode_objek_pajak_coretax' => "VARCHAR(20) NOT NULL DEFAULT '000000'",
            'satuan_coretax'           => "VARCHAR(20) NOT NULL DEFAULT 'UM.0033'",
            'tipe_item_coretax'        => "ENUM('A','B') NOT NULL DEFAULT 'A'",
            'is_barang_mewah'          => "TINYINT(1) NOT NULL DEFAULT 0",
        ]);

        // 2. acc_faktur_pajak
        if (!$this->_tableExistsDirect('acc_faktur_pajak')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_faktur_pajak` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `arah` ENUM('KELUARAN','MASUKAN') NOT NULL,
                `sumber_modul` VARCHAR(40) NOT NULL DEFAULT 'INVOICE',
                `sumber_id` INT(11) NOT NULL DEFAULT 0,
                `no_dokumen_sumber` VARCHAR(100) NOT NULL,
                `no_faktur_pajak` VARCHAR(60) NULL DEFAULT NULL,
                `kode_trx` VARCHAR(5) NOT NULL DEFAULT '04',
                `opsi_faktur` VARCHAR(20) NOT NULL DEFAULT 'Normal',
                `tgl_faktur` DATE NOT NULL,
                `masa_pajak` TINYINT(2) NOT NULL,
                `tahun_pajak` SMALLINT(4) NOT NULL,
                `lawan_nama` VARCHAR(200) NOT NULL,
                `lawan_npwp` VARCHAR(35) NULL DEFAULT NULL,
                `lawan_nitku` VARCHAR(35) NULL DEFAULT NULL,
                `lawan_jenis_id` VARCHAR(20) NOT NULL DEFAULT 'TIN',
                `lawan_no_dokumen` VARCHAR(60) NULL DEFAULT NULL,
                `lawan_alamat` TEXT NULL,
                `lawan_email` VARCHAR(120) NULL DEFAULT NULL,
                `dpp_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `dpp_nilai_lain_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `tarif_ppn` DECIMAL(5,2) NOT NULL DEFAULT 12.00,
                `ppn_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `ppnbm_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `is_dipungut_pemungut` TINYINT(1) NOT NULL DEFAULT 0,
                `is_dikreditkan` TINYINT(1) NOT NULL DEFAULT 1,
                `add_info` VARCHAR(120) NULL DEFAULT NULL,
                `facility_stamp` VARCHAR(120) NULL DEFAULT NULL,
                `custom_doc` VARCHAR(120) NULL DEFAULT NULL,
                `status_coretax` ENUM('DRAFT','EXPORTED','APPROVED','CANCELLED') NOT NULL DEFAULT 'DRAFT',
                `last_exported_at` DATETIME NULL DEFAULT NULL,
                `catatan` TEXT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_fp_src` (`arah`, `sumber_modul`, `sumber_id`),
                KEY `idx_acc_fp_masa` (`arah`, `tahun_pajak`, `masa_pajak`, `status_coretax`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 3. acc_faktur_pajak_detail
        if (!$this->_tableExistsDirect('acc_faktur_pajak_detail')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_faktur_pajak_detail` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_faktur_pajak` INT(11) UNSIGNED NOT NULL,
                `line_no` SMALLINT(4) NOT NULL DEFAULT 1,
                `opt` ENUM('A','B') NOT NULL DEFAULT 'A',
                `code` VARCHAR(20) NOT NULL DEFAULT '000000',
                `name` VARCHAR(220) NOT NULL,
                `unit` VARCHAR(20) NOT NULL DEFAULT 'UM.0033',
                `price` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `qty` DECIMAL(18,4) NOT NULL DEFAULT 1.0000,
                `total_discount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `tax_base` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `other_tax_base` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `vat_rate` DECIMAL(5,2) NOT NULL DEFAULT 12.00,
                `vat` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `stlg_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                `stlg` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                PRIMARY KEY (`id`),
                KEY `idx_acc_fpd_hdr` (`id_faktur_pajak`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 4. acc_pph_transaksi
        if (!$this->_tableExistsDirect('acc_pph_transaksi')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pph_transaksi` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `jenis_pph` ENUM('PPH21','PPH22','PPH23','PPH42','PPH26') NOT NULL,
                `arah` ENUM('POTONG_SENDIRI','DIPOTONG_LAWAN') NOT NULL DEFAULT 'POTONG_SENDIRI',
                `sumber_modul` VARCHAR(40) NOT NULL DEFAULT 'MANUAL',
                `sumber_id` INT(11) NOT NULL DEFAULT 0,
                `masa_pajak` TINYINT(2) NOT NULL,
                `tahun_pajak` SMALLINT(4) NOT NULL,
                `tgl_potong` DATE NOT NULL,
                `no_bukti_potong` VARCHAR(80) NULL DEFAULT NULL,
                `no_dokumen_ref` VARCHAR(100) NULL DEFAULT NULL,
                `kode_objek_pajak` VARCHAR(25) NOT NULL DEFAULT '24-104-01',
                `nama_objek_pajak` VARCHAR(180) NULL DEFAULT NULL,
                `npwp_lawan` VARCHAR(35) NULL DEFAULT NULL,
                `nitku_lawan` VARCHAR(35) NULL DEFAULT NULL,
                `nama_lawan` VARCHAR(200) NOT NULL,
                `status_ptkp` VARCHAR(15) NULL DEFAULT NULL,
                `country_code` VARCHAR(10) NULL DEFAULT NULL,
                `dgt_number` VARCHAR(80) NULL DEFAULT NULL,
                `dpp_bruto_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `tarif_persen` DECIMAL(6,2) NOT NULL DEFAULT 2.00,
                `pph_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `status_lapor` ENUM('DRAFT','EXPORTED','REPORTED','CANCELLED') NOT NULL DEFAULT 'DRAFT',
                `catatan` TEXT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_pph_src` (`jenis_pph`, `sumber_modul`, `sumber_id`),
                KEY `idx_acc_pph_masa` (`tahun_pajak`, `masa_pajak`, `jenis_pph`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        } else {
            // Non-destructive Coretax PPh 26 & Cancel status upgrades on existing DBs
            $this->_runDdl("ALTER TABLE `acc_pph_transaksi` MODIFY COLUMN `jenis_pph` ENUM('PPH21','PPH22','PPH23','PPH42','PPH26') NOT NULL");
            $this->_runDdl("ALTER TABLE `acc_pph_transaksi` MODIFY COLUMN `status_lapor` ENUM('DRAFT','EXPORTED','REPORTED','CANCELLED') NOT NULL DEFAULT 'DRAFT'");
            $this->_addColumnsIfMissing('acc_pph_transaksi', [
                'status_ptkp'  => "VARCHAR(15) NULL DEFAULT NULL",
                'country_code' => "VARCHAR(10) NULL DEFAULT NULL",
                'dgt_number'   => "VARCHAR(80) NULL DEFAULT NULL",
            ]);
        }

        // Non-destructive Coretax Replacement / Nota Retur columns on acc_faktur_pajak
        $this->_addColumnsIfMissing('acc_faktur_pajak', [
            'no_fp_diganti' => "VARCHAR(60) NULL DEFAULT NULL",
            'no_nota_retur' => "VARCHAR(60) NULL DEFAULT NULL",
        ]);

        $db->db_debug        = $origDebug;
        self::$tablesChecked = true;
        return true;
    }

    /* =========================================================================
       FAKTUR PAJAK KELUARAN (SYNC FROM `invoice` + XML CORETAX)
       ========================================================================= */

    public function syncFakturKeluaranFromInvoices($masa, $tahun, $userId = null)
    {
        if (!$this->_colExistsDirect('invoice', 'status_posting') || !$this->_colExistsDirect('customer', 'npwp_16')) {
            return ['ok' => true, 'inserted' => 0];
        }
        $masa  = (int) $masa;
        $tahun = (int) $tahun;
        $now   = date('Y-m-d H:i:s');

        $setting  = $this->md_acc_core->getPengaturan();
        $tarifDef = $setting ? (float) $setting->tarif_ppn : 12.0;

        // Mark existing tax invoices as CANCELLED across any period if source invoice or DP became VOID
        $this->db->query(
            "UPDATE acc_faktur_pajak fp
             INNER JOIN invoice i ON i.id_invoice = fp.sumber_id
             SET fp.status_coretax = 'CANCELLED', fp.updated_at = ?
             WHERE fp.arah = 'KELUARAN' AND fp.sumber_modul = 'INVOICE'
               AND (i.status = 2 OR i.status_posting = 'VOID') AND fp.status_coretax != 'CANCELLED'",
            [$now]
        );
        if ($this->_tableExistsDirect('acc_uang_muka')) {
            $this->db->query(
                "UPDATE acc_faktur_pajak fp
                 INNER JOIN acc_uang_muka u ON u.id = fp.sumber_id
                 SET fp.status_coretax = 'CANCELLED', fp.updated_at = ?
                 WHERE fp.arah = 'KELUARAN' AND fp.sumber_modul = 'UANG_MUKA'
                   AND u.status = 'VOID' AND fp.status_coretax != 'CANCELLED'",
                [$now]
            );
        }

        $qInv = $this->db->select('i.*, c.nama_customer, c.alamat_customer, c.alamat_pajak, c.email_pajak, c.npwp_16, c.nik, c.nitku_22, c.jenis_id_pajak, c.kode_trx_pajak_default')
            ->from('invoice i')
            ->join('customer c', 'c.id_customer = i.id_customer', 'left')
            ->where('i.status', 1)
            ->where('i.status_posting', 'POSTED')
            ->where("(i.no_po IS NULL OR i.no_po != 'CUTOFF-AR')", null, false)
            ->where('MONTH(i.tgl_invoice)', $masa)
            ->where('YEAR(i.tgl_invoice)', $tahun);
        if ($this->_colExistsDirect('invoice', 'mode_pajak')) {
            $qInv->where('i.mode_pajak !=', 'NON_PPN');
        }
        if ($this->_colExistsDirect('invoice', 'jenis_faktur')) {
            $qInv->where('i.jenis_faktur !=', 'PROFORMA');
        }
        $invoices = $qInv->order_by('i.tgl_invoice', 'ASC')
            ->order_by('i.id_invoice', 'ASC')
            ->get()
            ->result();

        $inserted = 0;
        foreach ($invoices as $inv) {
            $exists = $this->db->where('arah', 'KELUARAN')
                ->where('sumber_modul', 'INVOICE')
                ->where('sumber_id', (int) $inv->id_invoice)
                ->get('acc_faktur_pajak')->row();
            if ($exists) {
                continue;
            }

            $currInv  = strtoupper(trim((string) ($inv->currency_code ?? 'IDR'))) ?: 'IDR';
            $kurs     = (float) ($inv->kurs ?: 1.0);
            if ($currInv !== 'IDR') {
                // Indonesian Tax Law: FX Faktur Pajak MUST use Kurs Pajak KMK (fallback to invoice kurs if KMK unavailable)
                $kursKmk = $this->md_acc_core->getLatestKurs($currInv, $inv->tgl_invoice, 'PAJAK_KMK');
                if ($kursKmk > 1.0) {
                    $kurs = $kursKmk;
                }
            }
            $kodeTrx   = str_pad(trim((string) ($inv->kode_trx_pajak ?: ($inv->kode_trx_pajak_default ?: '04'))), 2, '0', STR_PAD_LEFT);
            $modePajak = strtoupper(trim((string) ($inv->mode_pajak ?? 'PPN_EXCLUDE')));
            $dppIdr    = round((float) $inv->dpp_dec * $kurs, 2);
            $dppLain   = round((float) $inv->dpp_nilai_lain_dec * $kurs, 2);
            $ppnIdr    = round((float) $inv->ppn_dec * $kurs, 2);
            if ($dppIdr <= 0 && !empty($inv->total)) {
                $dppIdr = Md_acc_core::parseMoney($inv->sub_total ?? 0);
            }
            // Kode 07/08 (Tidak Dipungut / Dibebaskan): Coretax requires showing 12% VAT terutang (dibebaskan)
            $useLain   = ($kodeTrx === '04' || (!empty($setting->gunakan_dpp_nilai_lain) && in_array($kodeTrx, ['02', '03', '07', '08'], true)));
            $ratioDef  = $useLain ? (((int) ($setting->pembilang_dpp_nilai_lain ?? 11)) / max(1, (int) ($setting->penyebut_dpp_nilai_lain ?? 12))) : 1.0;
            if (in_array($kodeTrx, ['07', '08'], true) && $ppnIdr <= 0 && $dppIdr > 0) {
                $dppLain = round($dppIdr * $ratioDef, 2);
                $ppnIdr  = round($dppLain * ($tarifDef / 100.0), 2);
            }

            $jenisId = strtoupper(trim((string) ($inv->jenis_id_pajak ?: 'TIN')));
            $npwp    = $inv->npwp_16 ?: $inv->nik;

            $this->db->insert('acc_faktur_pajak', [
                'arah'                 => 'KELUARAN',
                'sumber_modul'         => 'INVOICE',
                'sumber_id'            => (int) $inv->id_invoice,
                'no_dokumen_sumber'    => $inv->no_invoice,
                'kode_trx'             => $kodeTrx,
                'opsi_faktur'          => 'Normal',
                'tgl_faktur'           => $inv->tgl_invoice,
                'masa_pajak'           => $masa,
                'tahun_pajak'          => $tahun,
                'lawan_nama'           => $inv->nama_customer ?: 'Customer',
                'lawan_npwp'           => $npwp,
                'lawan_nitku'          => $inv->nitku_22,
                'lawan_jenis_id'       => $jenisId ?: 'TIN',
                'lawan_no_dokumen'     => $inv->nik,
                'lawan_alamat'         => $inv->alamat_pajak ?: ($inv->alamat_customer ?: '-'),
                'lawan_email'          => $inv->email_pajak,
                'dpp_idr'              => $dppIdr,
                'dpp_nilai_lain_idr'   => $dppLain,
                'tarif_ppn'            => $tarifDef,
                'ppn_idr'              => $ppnIdr,
                'ppnbm_idr'            => 0,
                'is_dipungut_pemungut' => in_array($kodeTrx, ['02', '03'], true) ? 1 : ((int) $inv->ppn_dipungut_pemungut),
                'is_dikreditkan'       => 1,
                'status_coretax'       => 'DRAFT',
                'created_by'           => $userId,
                'created_at'           => $now,
                'updated_at'           => $now,
            ]);
            $idFp = (int) $this->db->insert_id();

            $this->db->where('id_invoice', (int) $inv->id_invoice)->update('invoice', ['id_faktur_pajak' => $idFp]);

            $items = $this->db->select('dbi.*, b.nama_barang, b.kode_objek_pajak_coretax, b.satuan_coretax, b.tipe_item_coretax')
                ->from('detail_barang_invoice dbi')
                ->join('barang b', 'b.id_barang = dbi.id_barang', 'left')
                ->where('dbi.id_invoice', (int) $inv->id_invoice)
                ->where('dbi.status', 1)
                ->get()
                ->result();

            $lineNo    = 1;
            $ratioLain = ($dppIdr > 0 && $dppLain > 0) ? ($dppLain / $dppIdr) : $ratioDef;
            $effRate   = $tarifDef; // Coretax emits 12% VATRate even for Kode 07/08 (with FacilityStamp)
            $incDiv    = ($modePajak === 'PPN_INCLUDE') ? (1.0 + ($ratioLain * ($effRate / 100.0))) : 1.0;

            foreach ($items as $it) {
                $qty   = round((float) $it->qty, 4);
                $rawP  = Md_acc_core::parseMoney($it->harga ?? 0) * $kurs;
                $rawD  = Md_acc_core::parseMoney($it->discount ?? 0) * $kurs;
                // Extract net exclusive price & discount when invoice uses PPN_INCLUDE so XML TaxBase ties to GL
                $price = round($rawP / $incDiv, 2);
                $disc  = round($rawD / $incDiv, 2);
                $tb    = round(max(0.0, ($qty * $price) - $disc), 2);
                $otb   = round($tb * $ratioLain, 2);
                $vat   = $effRate > 0 ? round($otb * ($effRate / 100.0), 2) : 0.0;

                $this->db->insert('acc_faktur_pajak_detail', [
                    'id_faktur_pajak' => $idFp,
                    'line_no'         => $lineNo++,
                    'opt'             => $it->tipe_item_coretax ?: 'A',
                    'code'            => $it->kode_objek_pajak_coretax ?: '000000',
                    'name'            => $it->nama_barang ?: 'Alat Kesehatan',
                    'unit'            => $it->satuan_coretax ?: 'UM.0033',
                    'price'           => $price,
                    'qty'             => $qty,
                    'total_discount'  => $disc,
                    'tax_base'        => $tb,
                    'other_tax_base'  => $otb,
                    'vat_rate'        => $effRate,
                    'vat'             => $vat,
                    'stlg_rate'       => 0,
                    'stlg'            => 0,
                ]);
            }
            $inserted++;
        }

        // Also sync Customer Down Payments (acc_uang_muka with PPN) as Faktur Pajak Uang Muka (UU PPN Ps. 11(2))
        if ($this->_tableExistsDirect('acc_uang_muka') && $this->_colExistsDirect('acc_uang_muka', 'ppn_idr')) {
            $dps = $this->db->select('u.*, c.alamat_pajak, c.alamat_customer, c.email_pajak, c.npwp_16, c.nik, c.nitku_22, c.jenis_id_pajak')
                ->from('acc_uang_muka u')
                ->join('customer c', 'c.id_customer = u.id_kontak', 'left')
                ->where('u.tipe', 'PENJUALAN')
                ->where('u.status', 'POSTED')
                ->where('u.ppn_idr >', 0.01)
                ->where('MONTH(u.tgl_transaksi)', $masa)
                ->where('YEAR(u.tgl_transaksi)', $tahun)
                ->get()->result();
            foreach ($dps as $dp) {
                $exists = $this->db->where('arah', 'KELUARAN')->where('sumber_modul', 'UANG_MUKA')->where('sumber_id', (int) $dp->id)->get('acc_faktur_pajak')->row();
                if ($exists) {
                    continue;
                }
                $dppDp = round((float) ($dp->dpp_idr ?: $dp->nominal_idr), 2);
                $ppnDp = round((float) $dp->ppn_idr, 2);
                $otbDp = round($dppDp * (11.0 / 12.0), 2);
                $this->db->insert('acc_faktur_pajak', [
                    'arah'                 => 'KELUARAN',
                    'sumber_modul'         => 'UANG_MUKA',
                    'sumber_id'            => (int) $dp->id,
                    'no_dokumen_sumber'    => $dp->no_dokumen,
                    'kode_trx'             => '04',
                    'opsi_faktur'          => 'Normal',
                    'tgl_faktur'           => $dp->tgl_transaksi,
                    'masa_pajak'           => $masa,
                    'tahun_pajak'          => $tahun,
                    'lawan_nama'           => $dp->nama_kontak ?: 'Customer',
                    'lawan_npwp'           => $dp->npwp_16 ?: $dp->nik,
                    'lawan_nitku'          => $dp->nitku_22,
                    'lawan_jenis_id'       => $dp->jenis_id_pajak ?: 'TIN',
                    'lawan_no_dokumen'     => $dp->nik,
                    'lawan_alamat'         => $dp->alamat_pajak ?: ($dp->alamat_customer ?: '-'),
                    'lawan_email'          => $dp->email_pajak,
                    'dpp_idr'              => $dppDp,
                    'dpp_nilai_lain_idr'   => $otbDp,
                    'tarif_ppn'            => $tarifDef,
                    'ppn_idr'              => $ppnDp,
                    'ppnbm_idr'            => 0,
                    'is_dipungut_pemungut' => 0,
                    'is_dikreditkan'       => 1,
                    'status_coretax'       => 'DRAFT',
                    'created_by'           => $userId,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ]);
                $idFpDp = (int) $this->db->insert_id();
                $this->db->insert('acc_faktur_pajak_detail', [
                    'id_faktur_pajak' => $idFpDp,
                    'line_no'         => 1,
                    'opt'             => 'A',
                    'code'            => '000000',
                    'name'            => 'Uang Muka Penjualan (' . $dp->no_dokumen . ')',
                    'unit'            => 'UM.0033',
                    'price'           => $dppDp,
                    'qty'             => 1,
                    'total_discount'  => 0,
                    'tax_base'        => $dppDp,
                    'other_tax_base'  => $otbDp,
                    'vat_rate'        => $tarifDef,
                    'vat'             => $ppnDp,
                    'stlg_rate'       => 0,
                    'stlg'            => 0,
                ]);
                $inserted++;
            }
        }

        return ['ok' => true, 'inserted' => $inserted];
    }

    /**
     * Parse link/dokumen Faktur Pajak yang di-upload tim Tax/Marketing di `po_masuk.doc_pajak_faktur`
     * dan `po_masuk.pajak_link_approval_faktur` (mendukung single URL, newline URL, maupun JSON array [{url, ket}]).
     */
    public static function parseMarketingTaxDocs($docPajakFaktur, $linkApproval = '', $invFileLink = '')
    {
        $items = [];
        $seen  = [];
        $push  = function ($url, $ket = '') use (&$items, &$seen) {
            $u = trim((string) $url);
            if ($u === '' || !preg_match('#^https?://#i', $u)) {
                return;
            }
            $key = strtolower($u);
            if (isset($seen[$key])) {
                return;
            }
            $seen[$key] = true;
            $items[] = [
                'url' => $u,
                'ket' => trim((string) $ket),
            ];
        };

        $raw = trim((string) $docPajakFaktur);
        if ($raw !== '') {
            $parsed = false;
            if (strpos($raw, '[') === 0) {
                $arr = json_decode($raw, true);
                if (is_array($arr)) {
                    foreach ($arr as $it) {
                        if (is_array($it)) {
                            $push($it['url'] ?? '', $it['ket'] ?? '');
                        } elseif (is_string($it)) {
                            $push($it, '');
                        }
                    }
                    $parsed = true;
                }
            } elseif (strpos($raw, '{') === 0) {
                $obj = json_decode($raw, true);
                if (is_array($obj)) {
                    $push($obj['url'] ?? '', $obj['ket'] ?? '');
                    $parsed = true;
                }
            }
            if (!$parsed) {
                foreach (preg_split('/[\r\n]+/', $raw) as $ln) {
                    $push($ln, '');
                }
            }
        }
        $push($linkApproval, 'Link Approval Pajak');
        $push($invFileLink, 'Faktur Pajak Invoice');
        return $items;
    }

    /**
     * Batch-enrich daftar `acc_faktur_pajak` KELUARAN dengan dokumen Faktur Pajak yang di-upload
     * di Marketing (`po_masuk.doc_pajak_faktur` / `pajak_link_approval_faktur`) berdasarkan relasi Invoice & No. PO.
     */
    private function _attachMarketingTaxDocs(array $rows)
    {
        if (empty($rows) || !$this->_tableExistsDirect('invoice')) {
            return $rows;
        }
        $invIds = [];
        foreach ($rows as $r) {
            if (strtoupper((string) ($r->sumber_modul ?? '')) === 'INVOICE' && (int) ($r->sumber_id ?? 0) > 0) {
                $invIds[(int) $r->sumber_id] = (int) $r->sumber_id;
            }
        }
        if (empty($invIds)) {
            foreach ($rows as $r) {
                $r->po_id = 0;
                $r->po_no = '';
                $r->marketing_fp_docs = [];
            }
            return $rows;
        }

        $hasIdPoCol  = $this->_colExistsDirect('invoice', 'id_po_masuk');
        $hasInvFpCol = $this->_colExistsDirect('invoice', 'file_faktur_pajak');
        $invSel = 'id_invoice, no_po' . ($hasIdPoCol ? ', id_po_masuk' : ', NULL AS id_po_masuk') . ($hasInvFpCol ? ', file_faktur_pajak' : ', NULL AS file_faktur_pajak');
        $invRows = $this->db->select($invSel, false)
            ->from('invoice')
            ->where_in('id_invoice', array_values($invIds))
            ->get()->result();

        $invMap = [];
        $poIds  = [];
        $noPos  = [];
        foreach ($invRows as $ir) {
            $invMap[(int) $ir->id_invoice] = $ir;
            if (!empty($ir->id_po_masuk)) {
                $poIds[(int) $ir->id_po_masuk] = (int) $ir->id_po_masuk;
            }
            $np = trim((string) ($ir->no_po ?? ''));
            if ($np !== '' && $np !== '-') {
                $noPos[$np] = $np;
            }
        }

        $poById   = [];
        $poByNoPo = [];
        if ($this->_tableExistsDirect('po_masuk') && (!empty($poIds) || !empty($noPos))) {
            $hasDocCol  = $this->_colExistsDirect('po_masuk', 'doc_pajak_faktur');
            $hasLinkCol = $this->_colExistsDirect('po_masuk', 'pajak_link_approval_faktur');
            $poSel = 'id_po, no_po'
                . ($hasDocCol ? ', doc_pajak_faktur' : ', NULL AS doc_pajak_faktur')
                . ($hasLinkCol ? ', pajak_link_approval_faktur' : ', NULL AS pajak_link_approval_faktur');
            $this->db->select($poSel, false)
                ->from('po_masuk')
                ->where('deleted', 0)
                ->group_start();
            if (!empty($poIds)) {
                $this->db->where_in('id_po', array_values($poIds));
            }
            if (!empty($noPos)) {
                if (!empty($poIds)) {
                    $this->db->or_where_in('no_po', array_values($noPos));
                } else {
                    $this->db->where_in('no_po', array_values($noPos));
                }
            }
            $poRows = $this->db->group_end()->order_by('id_po', 'ASC')->get()->result();
            foreach ($poRows as $pr) {
                $poById[(int) $pr->id_po] = $pr;
                $k = strtolower(trim((string) ($pr->no_po ?? '')));
                if ($k !== '' && $k !== '-') {
                    $poByNoPo[$k] = $pr;
                }
            }
        }

        foreach ($rows as $r) {
            $r->po_id = 0;
            $r->po_no = '';
            $r->marketing_fp_docs = [];
            if (strtoupper((string) ($r->sumber_modul ?? '')) !== 'INVOICE') {
                continue;
            }
            $ir = $invMap[(int) ($r->sumber_id ?? 0)] ?? null;
            if (!$ir) {
                continue;
            }
            $po = null;
            if (!empty($ir->id_po_masuk) && isset($poById[(int) $ir->id_po_masuk])) {
                $po = $poById[(int) $ir->id_po_masuk];
            } else {
                $npKey = strtolower(trim((string) ($ir->no_po ?? '')));
                if ($npKey !== '' && isset($poByNoPo[$npKey])) {
                    $po = $poByNoPo[$npKey];
                }
            }
            $r->po_id = $po ? (int) $po->id_po : 0;
            $r->po_no = $po ? (string) ($po->no_po ?? '') : (string) ($ir->no_po ?? '');
            $r->marketing_fp_docs = self::parseMarketingTaxDocs(
                $po ? ($po->doc_pajak_faktur ?? '') : '',
                $po ? ($po->pajak_link_approval_faktur ?? '') : '',
                $ir->file_faktur_pajak ?? ''
            );
        }
        return $rows;
    }

    public function getFakturList($arah, $masa, $tahun, $kodeTrx = '', $status = '')
    {
        $this->db->where('arah', strtoupper($arah))
            ->where('masa_pajak', (int) $masa)
            ->where('tahun_pajak', (int) $tahun);
        if ($kodeTrx !== '') {
            $this->db->where('kode_trx', $kodeTrx);
        }
        if ($status !== '') {
            $this->db->where('status_coretax', strtoupper($status));
        }
        $rows = $this->db->order_by('tgl_faktur', 'ASC')->order_by('id', 'ASC')->get('acc_faktur_pajak')->result();
        if (strtoupper($arah) === 'KELUARAN') {
            $rows = $this->_attachMarketingTaxDocs($rows);
        }
        return $rows;
    }

    public function getFakturWithItems($id)
    {
        $hdr = $this->db->where('id', (int) $id)->get('acc_faktur_pajak')->row();
        if (!$hdr) {
            return null;
        }
        $hdr->items = $this->db->where('id_faktur_pajak', (int) $id)->order_by('line_no', 'ASC')->get('acc_faktur_pajak_detail')->result();
        if (strtoupper((string) ($hdr->arah ?? '')) === 'KELUARAN') {
            $enriched = $this->_attachMarketingTaxDocs([$hdr]);
            $hdr = $enriched[0];
        }
        return $hdr;
    }

    public function getInvoicesForCoretaxExport($ids = [], $masa = 0, $tahun = 0)
    {
        $this->db->where('arah', 'KELUARAN')->where('status_coretax !=', 'CANCELLED');
        if (!empty($ids)) {
            $this->db->where_in('id', array_map('intval', $ids));
        } else {
            $this->db->where('masa_pajak', (int) $masa)->where('tahun_pajak', (int) $tahun);
        }
        $rows = $this->db->order_by('tgl_faktur', 'ASC')->order_by('id', 'ASC')->get('acc_faktur_pajak')->result_array();
        foreach ($rows as &$r) {
            $items = $this->db->where('id_faktur_pajak', (int) $r['id'])->order_by('line_no', 'ASC')->get('acc_faktur_pajak_detail')->result_array();
            if (empty($items)) {
                $items = [[
                    'opt'            => 'A',
                    'code'           => '000000',
                    'name'           => 'Penjualan Barang ' . $r['no_dokumen_sumber'],
                    'unit'           => 'UM.0033',
                    'price'          => $r['dpp_idr'],
                    'qty'            => 1,
                    'total_discount' => 0,
                    'tax_base'       => $r['dpp_idr'],
                    'other_tax_base' => $r['dpp_nilai_lain_idr'],
                    'vat_rate'       => $r['tarif_ppn'],
                    'vat'            => $r['ppn_idr'],
                    'stlg_rate'      => 0,
                    'stlg'           => $r['ppnbm_idr'],
                ]];
            }
            $r['items'] = $items;
        }
        return $rows;
    }

    public function markExported($ids)
    {
        if (empty($ids)) {
            return;
        }
        $this->db->where_in('id', array_map('intval', $ids))->where('status_coretax', 'DRAFT')->update('acc_faktur_pajak', [
            'status_coretax'   => 'EXPORTED',
            'last_exported_at' => date('Y-m-d H:i:s'),
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);
    }

    /* =========================================================================
       FAKTUR PAJAK MASUKAN (SYNC FROM `acc_pembelian` & `acc_landed_cost` PIB)
       ========================================================================= */

    public function syncFakturMasukan($masa, $tahun, $userId = null)
    {
        $masa     = (int) $masa;
        $tahun    = (int) $tahun;
        $now      = date('Y-m-d H:i:s');
        $inserted = 0;

        // VOID cascade: cancel Pajak Masukan if source AP Bill or PIB Landed Cost was voided
        if ($this->_tableExistsDirect('acc_pembelian')) {
            $this->db->query(
                "UPDATE acc_faktur_pajak fp
                 INNER JOIN acc_pembelian b ON b.id = fp.sumber_id
                 SET fp.status_coretax = 'CANCELLED', fp.updated_at = ?
                 WHERE fp.arah = 'MASUKAN' AND fp.sumber_modul = 'PEMBELIAN'
                   AND b.status_posting = 'VOID' AND fp.status_coretax != 'CANCELLED'",
                [$now]
            );
        }
        if ($this->_tableExistsDirect('acc_landed_cost')) {
            $this->db->query(
                "UPDATE acc_faktur_pajak fp
                 INNER JOIN acc_landed_cost lc ON lc.id = fp.sumber_id
                 SET fp.status_coretax = 'CANCELLED', fp.updated_at = ?
                 WHERE fp.arah = 'MASUKAN' AND fp.sumber_modul = 'LANDED_COST'
                   AND lc.status = 'VOID' AND fp.status_coretax != 'CANCELLED'",
                [$now]
            );
        }
        if ($this->_tableExistsDirect('acc_uang_muka')) {
            $this->db->query(
                "UPDATE acc_faktur_pajak fp
                 INNER JOIN acc_uang_muka u ON u.id = fp.sumber_id
                 SET fp.status_coretax = 'CANCELLED', fp.updated_at = ?
                 WHERE fp.arah = 'MASUKAN' AND fp.sumber_modul = 'UANG_MUKA'
                   AND u.status = 'VOID' AND fp.status_coretax != 'CANCELLED'",
                [$now]
            );
        }

        // 1. From AP Bills (`acc_pembelian`, excluding historical Cut-Off AP)
        if ($this->_tableExistsDirect('acc_pembelian')) {
            $bills = $this->db->where('status_posting', 'POSTED')
                ->where('ppn_idr >', 0)
                ->where("(catatan IS NULL OR catatan NOT LIKE '[CUTOFF AP]%')", null, false)
                ->where('MONTH(tgl_bill)', $masa)
                ->where('YEAR(tgl_bill)', $tahun)
                ->get('acc_pembelian')
                ->result();
            foreach ($bills as $b) {
                $exists = $this->db->where('arah', 'MASUKAN')->where('sumber_modul', 'PEMBELIAN')->where('sumber_id', (int) $b->id)->get('acc_faktur_pajak')->row();
                if ($exists) {
                    continue;
                }
                $this->db->insert('acc_faktur_pajak', [
                    'arah'               => 'MASUKAN',
                    'sumber_modul'       => 'PEMBELIAN',
                    'sumber_id'          => (int) $b->id,
                    'no_dokumen_sumber'  => $b->no_bill,
                    'no_faktur_pajak'    => $b->no_faktur_pajak ?: $b->no_faktur_supplier,
                    'kode_trx'           => '04',
                    'tgl_faktur'         => $b->tgl_bill,
                    'masa_pajak'         => $masa,
                    'tahun_pajak'        => $tahun,
                    'lawan_nama'         => $b->nama_pemasok,
                    'lawan_npwp'         => $b->npwp_pemasok,
                    'dpp_idr'            => (float) $b->dpp_idr,
                    'dpp_nilai_lain_idr' => round((float) $b->dpp_nilai_lain_orig * (float) ($b->kurs ?: 1), 2),
                    'tarif_ppn'          => (float) $b->tarif_ppn,
                    'ppn_idr'            => (float) $b->ppn_idr,
                    'is_dikreditkan'     => 1,
                    'status_coretax'     => 'APPROVED',
                    'created_by'         => $userId,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);
                $inserted++;
            }
        }

        // 2. From PIB Impor (`acc_landed_cost`)
        if ($this->_tableExistsDirect('acc_landed_cost')) {
            $lcs = $this->db->where('status', 'POSTED')
                ->where('ppn_impor_idr >', 0)
                ->where('MONTH(tgl_transaksi)', $masa)
                ->where('YEAR(tgl_transaksi)', $tahun)
                ->get('acc_landed_cost')
                ->result();
            foreach ($lcs as $lc) {
                $exists = $this->db->where('arah', 'MASUKAN')->where('sumber_modul', 'LANDED_COST')->where('sumber_id', (int) $lc->id)->get('acc_faktur_pajak')->row();
                if ($exists) {
                    continue;
                }
                $dppImporEst = round((float) $lc->ppn_impor_idr / 0.11, 2);
                $this->db->insert('acc_faktur_pajak', [
                    'arah'               => 'MASUKAN',
                    'sumber_modul'       => 'LANDED_COST',
                    'sumber_id'          => (int) $lc->id,
                    'no_dokumen_sumber'  => $lc->no_dokumen,
                    'no_faktur_pajak'    => $lc->no_pib ?: $lc->no_bl_awb,
                    'kode_trx'           => '01',
                    'tgl_faktur'         => $lc->tgl_transaksi,
                    'masa_pajak'         => $masa,
                    'tahun_pajak'        => $tahun,
                    'lawan_nama'         => 'Bea Cukai / PIB (' . ($lc->kode_import ?: $lc->no_dokumen) . ')',
                    'dpp_idr'            => $dppImporEst,
                    'dpp_nilai_lain_idr' => $dppImporEst,
                    'tarif_ppn'          => 11.00,
                    'ppn_idr'            => (float) $lc->ppn_impor_idr,
                    'is_dikreditkan'     => 1,
                    'custom_doc'         => $lc->no_pib,
                    'status_coretax'     => 'APPROVED',
                    'created_by'         => $userId,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);
                $inserted++;
            }
        }

        // 3. From Supplier Down Payments with PPN (`acc_uang_muka` PEMBELIAN)
        if ($this->_tableExistsDirect('acc_uang_muka') && $this->_colExistsDirect('acc_uang_muka', 'ppn_idr')) {
            $dpBeli = $this->db->where('tipe', 'PEMBELIAN')
                ->where('status', 'POSTED')
                ->where('ppn_idr >', 0.01)
                ->where('MONTH(tgl_transaksi)', $masa)
                ->where('YEAR(tgl_transaksi)', $tahun)
                ->get('acc_uang_muka')
                ->result();
            foreach ($dpBeli as $dp) {
                $exists = $this->db->where('arah', 'MASUKAN')->where('sumber_modul', 'UANG_MUKA')->where('sumber_id', (int) $dp->id)->get('acc_faktur_pajak')->row();
                if ($exists) {
                    continue;
                }
                $dppDp = round((float) ($dp->dpp_idr ?: $dp->nominal_idr), 2);
                $this->db->insert('acc_faktur_pajak', [
                    'arah'               => 'MASUKAN',
                    'sumber_modul'       => 'UANG_MUKA',
                    'sumber_id'          => (int) $dp->id,
                    'no_dokumen_sumber'  => $dp->no_dokumen,
                    'no_faktur_pajak'    => $dp->no_referensi,
                    'kode_trx'           => '04',
                    'tgl_faktur'         => $dp->tgl_transaksi,
                    'masa_pajak'         => $masa,
                    'tahun_pajak'        => $tahun,
                    'lawan_nama'         => $dp->nama_kontak ?: 'Pemasok',
                    'dpp_idr'            => $dppDp,
                    'dpp_nilai_lain_idr' => round($dppDp * (11.0 / 12.0), 2),
                    'tarif_ppn'          => 12.00,
                    'ppn_idr'            => round((float) $dp->ppn_idr, 2),
                    'is_dikreditkan'     => 1,
                    'status_coretax'     => 'APPROVED',
                    'created_by'         => $userId,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);
                $inserted++;
            }
        }

        return ['ok' => true, 'inserted' => $inserted];
    }

    /* =========================================================================
       SPT MASA PPN & GL NETTING JOURNAL
       ========================================================================= */

    public function getSptMasaPpnData($masa, $tahun, $kompensasiLalu = null)
    {
        $masa  = (int) $masa;
        $tahun = (int) $tahun;

        $keluaran = $this->db->where('arah', 'KELUARAN')->where('masa_pajak', $masa)->where('tahun_pajak', $tahun)->get('acc_faktur_pajak')->result_array();
        $masukan  = $this->db->where('arah', 'MASUKAN')->where('masa_pajak', $masa)->where('tahun_pajak', $tahun)->get('acc_faktur_pajak')->result_array();

        $rj = $this->_tableExistsDirect('acc_retur_penjualan')
            ? $this->db->select('COALESCE(SUM(dpp_retur_idr), 0) AS dpp, COALESCE(SUM(ppn_retur_idr), 0) AS ppn', false)
                ->where('status', 'POSTED')->where('MONTH(tgl_retur)', $masa)->where('YEAR(tgl_retur)', $tahun)->get('acc_retur_penjualan')->row()
            : null;
        $rb = $this->_tableExistsDirect('acc_retur_pembelian')
            ? $this->db->select('COALESCE(SUM(dpp_retur_idr), 0) AS dpp, COALESCE(SUM(ppn_retur_idr), 0) AS ppn', false)
                ->where('status', 'POSTED')->where('MONTH(tgl_retur)', $masa)->where('YEAR(tgl_retur)', $tahun)->get('acc_retur_pembelian')->row()
            : null;

        // Auto-carry prior-month Lebih Bayar if caller did not explicitly override
        $komp = ($kompensasiLalu !== null) ? round(max(0.0, (float) $kompensasiLalu), 2) : 0.0;
        if ($kompensasiLalu === null) {
            $prevTs   = strtotime(sprintf('%04d-%02d-01 -1 month', $tahun, $masa));
            $prevM    = (int) date('n', $prevTs);
            $prevY    = (int) date('Y', $prevTs);
            $prevKel  = $this->db->where('arah', 'KELUARAN')->where('masa_pajak', $prevM)->where('tahun_pajak', $prevY)->get('acc_faktur_pajak')->result_array();
            $prevMas  = $this->db->where('arah', 'MASUKAN')->where('masa_pajak', $prevM)->where('tahun_pajak', $prevY)->get('acc_faktur_pajak')->result_array();
            if (!empty($prevKel) || !empty($prevMas)) {
                $prevSpt = Coretax_xml_generator::calculateSptMasaPpn($prevKel, $prevMas);
                if ($prevSpt['kurang_lebih_bayar'] < -0.01) {
                    $komp = abs($prevSpt['kurang_lebih_bayar']);
                }
            }
        }

        $spt = Coretax_xml_generator::calculateSptMasaPpn(
            $keluaran,
            $masukan,
            $rj ? (float) $rj->dpp : 0.0,
            $rj ? (float) $rj->ppn : 0.0,
            $rb ? (float) $rb->dpp : 0.0,
            $rb ? (float) $rb->ppn : 0.0,
            $komp
        );

        $endDate = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $tahun, $masa)));
        $setting = $this->md_acc_core->getPengaturan();
        $getGlBalById = function ($idCoa, $fallbackKode) use ($endDate) {
            $q = $this->db->select("COALESCE(SUM(CASE WHEN jh.status = 'POSTED' AND jh.tgl_jurnal <= " . $this->db->escape($endDate) . " THEN jd.debit_idr - jd.kredit_idr ELSE 0 END), 0) AS net_dr", false)
                ->from('acc_coa c')
                ->join('acc_jurnal_detail jd', 'jd.id_coa = c.id', 'left')
                ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'left');
            if ((int) $idCoa > 0) {
                $q->where('c.id', (int) $idCoa);
            } else {
                $q->where('c.kode_akun', $fallbackKode);
            }
            $row = $q->get()->row();
            return $row ? (float) $row->net_dr : 0.0;
        };

        return [
            'masa'  => $masa,
            'tahun' => $tahun,
            'spt'   => $spt,
            'gl'    => [
                'ppn_keluaran_cr'      => round(-$getGlBalById($setting->coa_ppn_keluaran ?? 0, '2-1301'), 2),
                'ppn_masukan_lokal_dr' => round($getGlBalById($setting->coa_ppn_masukan ?? 0, '1-1501'), 2),
                'ppn_masukan_impor_dr' => round($getGlBalById($setting->coa_ppn_masukan_impor ?? 0, '1-1502'), 2),
            ],
        ];
    }

    public function postClosingPpnJournal($masa, $tahun, $userId, $accEngine)
    {
        $masa     = (int) $masa;
        $tahun    = (int) $tahun;
        $sumberId = ($tahun * 100) + $masa;
        // Guard against duplicate netting journal for the same tax period
        $dup = $this->db->where('sumber_modul', 'SPT_PPN')
            ->where('sumber_id', $sumberId)
            ->where('status', 'POSTED')
            ->where('reversed_by_id IS NULL', null, false)
            ->get('acc_jurnal_header')->row();
        if ($dup) {
            return ['ok' => false, 'error' => sprintf('Jurnal Netting SPT Masa PPN %02d/%04d sudah pernah diposting (%s).', $masa, $tahun, $dup->no_jurnal)];
        }
        $tgl     = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $tahun, $masa)));
        $data    = $this->getSptMasaPpnData($masa, $tahun);
        $netOut  = max(0.0, (float) $data['spt']['keluaran']['net_keluaran_ppn']);
        $inLokal = max(0.0, (float) $data['spt']['masukan']['lokal_ppn'] - (float) $data['spt']['masukan']['retur_beli_ppn']);
        $inImpor = max(0.0, (float) $data['spt']['masukan']['impor_ppn']);
        $totIn   = round($inLokal + $inImpor, 2);

        $offset  = round(min($netOut, $totIn), 2);
        if ($offset <= 0.01) {
            return ['ok' => false, 'error' => 'Tidak ada PPN Masukan dan PPN Keluaran yang perlu di-netting pada masa ini.'];
        }

        $coaOut    = $accEngine->getDefaultCoaId('coa_ppn_keluaran');
        $coaInLok  = $accEngine->getDefaultCoaId('coa_ppn_masukan');
        $coaInImp  = $accEngine->getDefaultCoaId('coa_ppn_masukan_impor') ?: $coaInLok;

        $jLines = [
            ['id_coa' => $coaOut, 'debit_idr' => $offset, 'kredit_idr' => 0, 'keterangan' => "Kompensasi/Netting PPN Masa {$masa}/{$tahun}"],
        ];
        $rem = $offset;
        if ($inImpor > 0 && $rem > 0) {
            $take = round(min($inImpor, $rem), 2);
            $jLines[] = ['id_coa' => $coaInImp, 'debit_idr' => 0, 'kredit_idr' => $take, 'keterangan' => "Tutup PPN Masukan Impor Masa {$masa}/{$tahun}"];
            $rem = round($rem - $take, 2);
        }
        if ($rem > 0) {
            $jLines[] = ['id_coa' => $coaInLok, 'debit_idr' => 0, 'kredit_idr' => $rem, 'keterangan' => "Tutup PPN Masukan Lokal Masa {$masa}/{$tahun}"];
        }

        return $accEngine->postJournal([
            'tgl_jurnal'   => $tgl,
            'sumber_modul' => 'SPT_PPN',
            'sumber_id'    => ($tahun * 100) + $masa,
            'sumber_no'    => sprintf('PPN/%04d/%02d', $tahun, $masa),
            'deskripsi'    => sprintf('Jurnal Netting / Closing SPT Masa PPN %02d/%04d', $masa, $tahun),
            'is_auto'      => 1,
            'created_by'   => $userId,
        ], $jLines, true);
    }

    /* =========================================================================
       PPH 21 / 22 / 23 / 4(2) & E-BUPOT CORETAX SYNC
       ========================================================================= */

    public function syncPphTransactions($masa, $tahun, $userId = null)
    {
        $masa     = (int) $masa;
        $tahun    = (int) $tahun;
        $now      = date('Y-m-d H:i:s');
        $inserted = 0;

        // VOID cascade: cancel PPh withholding rows whose source AP Bill / Landed Cost / AR Payment was voided
        if ($this->_tableExistsDirect('acc_pembelian')) {
            $this->db->query(
                "UPDATE acc_pph_transaksi pt
                 INNER JOIN acc_pembelian b ON b.id = pt.sumber_id
                 SET pt.status_lapor = 'CANCELLED', pt.updated_at = ?
                 WHERE pt.sumber_modul = 'PEMBELIAN' AND b.status_posting = 'VOID' AND pt.status_lapor != 'CANCELLED'",
                [$now]
            );
        }
        if ($this->_tableExistsDirect('acc_landed_cost')) {
            $this->db->query(
                "UPDATE acc_pph_transaksi pt
                 INNER JOIN acc_landed_cost lc ON lc.id = pt.sumber_id
                 SET pt.status_lapor = 'CANCELLED', pt.updated_at = ?
                 WHERE pt.sumber_modul = 'LANDED_COST' AND lc.status = 'VOID' AND pt.status_lapor != 'CANCELLED'",
                [$now]
            );
        }
        if ($this->_tableExistsDirect('acc_pembayaran_piutang')) {
            $this->db->query(
                "UPDATE acc_pph_transaksi pt
                 INNER JOIN acc_pembayaran_piutang p ON p.id = pt.sumber_id
                 SET pt.status_lapor = 'CANCELLED', pt.updated_at = ?
                 WHERE pt.sumber_modul = 'AR_PAYMENT' AND p.status = 'VOID' AND pt.status_lapor != 'CANCELLED'",
                [$now]
            );
        }

        // 1. PPh 21 from `salary_history` (include negative December TER true-ups via pph21 != 0)
        if ($this->_tableExistsDirect('salary_history')) {
            $pFields = $this->_tableExistsDirect('pengguna') ? array_flip($this->db->list_fields('pengguna')) : [];
            $npwpCol = 'NULL AS npwp_emp';
            foreach (['npwp', 'npwp_16', 'no_npwp', 'nik', 'no_ktp'] as $cand) {
                if (isset($pFields[$cand])) {
                    $npwpCol = "p.`{$cand}` AS npwp_emp";
                    break;
                }
            }
            $ptkpCol = isset($pFields['status_ptkp']) ? 'p.status_ptkp' : (isset($pFields['ptkp']) ? 'p.ptkp AS status_ptkp' : "'TK/0' AS status_ptkp");
            $sals = $this->db->select("sh.*, {$npwpCol}, {$ptkpCol}", false)
                ->from('salary_history sh')
                ->join('pengguna p', 'p.pengguna_id = sh.idpengguna', 'left')
                ->where('sh.tahun', $tahun)
                ->where('sh.bulan', $masa)
                ->where('sh.pph21 !=', 0)
                ->get()->result();

            foreach ($sals as $s) {
                $exists = $this->db->where('jenis_pph', 'PPH21')->where('sumber_modul', 'SALARY_HISTORY')->where('sumber_id', (int) $s->id)->get('acc_pph_transaksi')->row();
                if ($exists) {
                    continue;
                }
                $bruto = (float) ($s->totalpendapatan ?? 0);
                $pph   = (float) ($s->pph21 ?? 0);
                $rate  = $bruto > 0 ? round(($pph / $bruto) * 100, 2) : 0.0;
                $tgl   = date('Y-m-25', strtotime(sprintf('%04d-%02d-01', $tahun, $masa)));

                $this->db->insert('acc_pph_transaksi', [
                    'jenis_pph'        => 'PPH21',
                    'arah'             => 'POTONG_SENDIRI',
                    'sumber_modul'     => 'SALARY_HISTORY',
                    'sumber_id'        => (int) $s->id,
                    'masa_pajak'       => $masa,
                    'tahun_pajak'      => $tahun,
                    'tgl_potong'       => $tgl,
                    'no_dokumen_ref'   => sprintf('SLIP/%04d/%02d/%d', $tahun, $masa, (int) $s->idpengguna),
                    'kode_objek_pajak' => '21-100-01',
                    'nama_objek_pajak' => 'Pegawai Tetap',
                    'npwp_lawan'       => $s->npwp_emp ?? null,
                    'nama_lawan'       => $s->nama ?: 'Karyawan #' . $s->idpengguna,
                    'status_ptkp'      => trim((string) ($s->status_ptkp ?? 'TK/0')) ?: 'TK/0',
                    'dpp_bruto_idr'    => $bruto,
                    'tarif_persen'     => $rate,
                    'pph_idr'          => $pph,
                    'status_lapor'     => 'DRAFT',
                    'created_by'       => $userId,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
                $inserted++;
            }
        }

        // 2. PPh 22 Impor from `acc_landed_cost`
        if ($this->_tableExistsDirect('acc_landed_cost')) {
            $lcs = $this->db->where('status', 'POSTED')->where('pph22_impor_idr >', 0)->where('MONTH(tgl_transaksi)', $masa)->where('YEAR(tgl_transaksi)', $tahun)->get('acc_landed_cost')->result();
            foreach ($lcs as $lc) {
                $exists = $this->db->where('jenis_pph', 'PPH22')->where('sumber_modul', 'LANDED_COST')->where('sumber_id', (int) $lc->id)->get('acc_pph_transaksi')->row();
                if ($exists) {
                    continue;
                }
                $dppEst = round((float) $lc->pph22_impor_idr / 0.025, 2);
                $this->db->insert('acc_pph_transaksi', [
                    'jenis_pph'        => 'PPH22',
                    'arah'             => 'DIPOTONG_LAWAN',
                    'sumber_modul'     => 'LANDED_COST',
                    'sumber_id'        => (int) $lc->id,
                    'masa_pajak'       => $masa,
                    'tahun_pajak'      => $tahun,
                    'tgl_potong'       => $lc->tgl_transaksi,
                    'no_dokumen_ref'   => $lc->no_pib ?: $lc->no_dokumen,
                    'kode_objek_pajak' => '22-100-01',
                    'nama_objek_pajak' => 'PPh Pasal 22 Impor (API)',
                    'nama_lawan'       => 'DJBC / Kas Negara (' . ($lc->kode_import ?: $lc->no_dokumen) . ')',
                    'dpp_bruto_idr'    => $dppEst,
                    'tarif_persen'     => 2.50,
                    'pph_idr'          => (float) $lc->pph22_impor_idr,
                    'status_lapor'     => 'REPORTED',
                    'created_by'       => $userId,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
                $inserted++;
            }
        }

        // 3. PPh 23, 4(2) & 26 Withheld on AP Bills (`acc_pembelian`)
        if ($this->_tableExistsDirect('acc_pembelian')) {
            $bills = $this->db->where('status_posting', 'POSTED')->where('pph_idr >', 0)->where_in('pph_jenis', ['PPH23', 'PPH42', 'PPH26'])->where('MONTH(tgl_bill)', $masa)->where('YEAR(tgl_bill)', $tahun)->get('acc_pembelian')->result();
            foreach ($bills as $b) {
                $exists = $this->db->where('jenis_pph', $b->pph_jenis)->where('sumber_modul', 'PEMBELIAN')->where('sumber_id', (int) $b->id)->get('acc_pph_transaksi')->row();
                if ($exists) {
                    continue;
                }
                $kop = $b->pph_jenis === 'PPH42' ? '28-403-02' : ($b->pph_jenis === 'PPH26' ? '27-100-04' : '24-104-01');
                $nop = $b->pph_jenis === 'PPH42' ? 'Sewa Tanah/Bangunan Final' : ($b->pph_jenis === 'PPH26' ? 'Jasa / Royalti Luar Negeri (PPh 26)' : 'Jasa Ekspedisi / Jasa Lainnya');
                $this->db->insert('acc_pph_transaksi', [
                    'jenis_pph'        => $b->pph_jenis,
                    'arah'             => 'POTONG_SENDIRI',
                    'sumber_modul'     => 'PEMBELIAN',
                    'sumber_id'        => (int) $b->id,
                    'masa_pajak'       => $masa,
                    'tahun_pajak'      => $tahun,
                    'tgl_potong'       => $b->tgl_bill,
                    'no_dokumen_ref'   => $b->no_faktur_supplier ?: $b->no_bill,
                    'kode_objek_pajak' => $kop,
                    'nama_objek_pajak' => $nop,
                    'npwp_lawan'       => $b->npwp_pemasok,
                    'nama_lawan'       => $b->nama_pemasok,
                    'dpp_bruto_idr'    => (float) $b->dpp_idr,
                    'tarif_persen'     => (float) $b->pph_tarif,
                    'pph_idr'          => (float) $b->pph_idr,
                    'status_lapor'     => 'DRAFT',
                    'created_by'       => $userId,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
                $inserted++;
            }
        }

        // 4. PPh 22 / 23 / 4(2) Withheld by Customer on AR Payments (`acc_pembayaran_piutang`)
        if ($this->_tableExistsDirect('acc_pembayaran_piutang')) {
            $pays = $this->db->select('p.*, c.nama_customer, c.npwp_16')
                ->from('acc_pembayaran_piutang p')
                ->join('customer c', 'c.id_customer = p.id_customer', 'left')
                ->where('p.status', 'POSTED')
                ->where('p.total_potongan_pph_idr >', 0)
                ->where('MONTH(p.tgl_pembayaran)', $masa)
                ->where('YEAR(p.tgl_pembayaran)', $tahun)
                ->get()->result();
            foreach ($pays as $py) {
                $rawJp = strtoupper(trim((string) $py->jenis_pph));
                if ($rawJp === 'PPN') {
                    continue;
                }
                $jp = in_array($rawJp, ['PPH22', 'PPH23', 'PPH42'], true) ? $rawJp : 'PPH22';
                $exists = $this->db->where('jenis_pph', $jp)->where('sumber_modul', 'AR_PAYMENT')->where('sumber_id', (int) $py->id)->get('acc_pph_transaksi')->row();
                if ($exists) {
                    continue;
                }
                // Derive net DPP excluding PPN from allocated invoices so DPP is not overstated by 11% VAT
                $dppNet = (float) $py->total_alokasi_piutang_idr;
                if ($this->_tableExistsDirect('acc_pembayaran_piutang_detail') && $this->_tableExistsDirect('invoice')) {
                    $detInv = $this->db->select('d.jumlah_bayar_orig, i.dpp_dec, i.piutang_tagih_dec, i.kurs')
                        ->from('acc_pembayaran_piutang_detail d')
                        ->join('invoice i', 'i.id_invoice = d.id_invoice', 'inner')
                        ->where('d.id_pembayaran', (int) $py->id)
                        ->get()->result();
                    if (!empty($detInv)) {
                        $sumDpp = 0.0;
                        foreach ($detInv as $di) {
                            $ratio  = ((float) $di->piutang_tagih_dec > 0) ? min(1.0, (float) $di->dpp_dec / (float) $di->piutang_tagih_dec) : 1.0;
                            $sumDpp = round($sumDpp + ((float) $di->jumlah_bayar_orig * $ratio * (float) ($di->kurs ?: 1.0)), 2);
                        }
                        if ($sumDpp > 0) {
                            $dppNet = $sumDpp;
                        }
                    }
                }
                $pphAmt = (float) $py->total_potongan_pph_idr;
                $rate   = $dppNet > 0 ? round(($pphAmt / $dppNet) * 100, 2) : ($jp === 'PPH22' ? 1.50 : 2.00);
                $this->db->insert('acc_pph_transaksi', [
                    'jenis_pph'        => $jp,
                    'arah'             => 'DIPOTONG_LAWAN',
                    'sumber_modul'     => 'AR_PAYMENT',
                    'sumber_id'        => (int) $py->id,
                    'masa_pajak'       => $masa,
                    'tahun_pajak'      => $tahun,
                    'tgl_potong'       => $py->tgl_pembayaran,
                    'no_dokumen_ref'   => $py->no_pembayaran,
                    'kode_objek_pajak' => $jp === 'PPH22' ? '22-101-01' : ($jp === 'PPH42' ? '28-403-02' : '24-104-01'),
                    'nama_objek_pajak' => $jp === 'PPH22' ? 'Pemungutan Bendaharawan Pemerintah' : ($jp === 'PPH42' ? 'PPh Final Dipotong Customer' : 'Dipotong Jasa oleh Customer'),
                    'npwp_lawan'       => $py->npwp_16,
                    'nama_lawan'       => $py->nama_customer ?: 'Customer',
                    'dpp_bruto_idr'    => $dppNet,
                    'tarif_persen'     => $rate,
                    'pph_idr'          => $pphAmt,
                    'status_lapor'     => 'DRAFT',
                    'created_by'       => $userId,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
                $inserted++;
            }
        }

        return ['ok' => true, 'inserted' => $inserted];
    }

    public function getPphList($masa, $tahun, $jenis = '')
    {
        $this->db->where('masa_pajak', (int) $masa)->where('tahun_pajak', (int) $tahun);
        if ($jenis !== '') {
            $this->db->where('jenis_pph', strtoupper($jenis));
        }
        return $this->db->order_by('tgl_potong', 'ASC')->order_by('id', 'ASC')->get('acc_pph_transaksi')->result();
    }
}
