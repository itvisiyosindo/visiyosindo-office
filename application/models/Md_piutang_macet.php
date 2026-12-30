<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_piutang_macet
 * Tracking piutang macet berbasis input manual (master tabel piutang_macet),
 * bukti pembayaran + ACC Accounting/Finance (otomatis mengurangi sisa piutang),
 * pernyataan customer, dan notifikasi jatuh tempo ke CRO.
 */
class Md_piutang_macet extends CI_Model
{
    protected static $tablesChecked = false;
    public $lastSchemaError = '';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->ensureTables();
    }

    private function _tableExists($tableName)
    {
        $q = @$this->db->query("SHOW TABLES LIKE " . $this->db->escape($tableName));
        return ($q && $q->num_rows() > 0);
    }

    private function _colExists($tableName, $colName)
    {
        $q = @$this->db->query("SHOW COLUMNS FROM `{$tableName}` LIKE " . $this->db->escape($colName));
        return ($q && $q->num_rows() > 0);
    }

    private function _runDdl($sqlUtf8mb4)
    {
        if (@$this->db->query($sqlUtf8mb4)) {
            return true;
        }
        $sqlUtf8 = str_replace(
            ['DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci', 'DEFAULT CHARSET=utf8mb4'],
            'DEFAULT CHARSET=utf8',
            $sqlUtf8mb4
        );
        if (@$this->db->query($sqlUtf8)) {
            return true;
        }
        $err = $this->db->error();
        $this->lastSchemaError = isset($err['message']) ? ($err['code'] . ': ' . $err['message']) : 'Unknown DDL error';
        log_message('error', 'Md_piutang_macet DDL failed: ' . $this->lastSchemaError);
        return false;
    }

    public function ensureTables()
    {
        if (self::$tablesChecked) {
            return true;
        }
        if (!$this->db) {
            return false;
        }
        if (empty($this->db->conn_id)) {
            $this->db->initialize();
        }
        if (empty($this->db->conn_id)) {
            return false;
        }

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = false;

        if (!$this->_tableExists('piutang_macet')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `piutang_macet` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_invoice_ref` INT(11) NULL DEFAULT NULL,
                `no_invoice` VARCHAR(120) NOT NULL,
                `tgl_invoice` DATE NULL DEFAULT NULL,
                `no_po` VARCHAR(120) NULL DEFAULT NULL,
                `id_customer` INT(11) NOT NULL,
                `id_marketing` INT(11) NOT NULL,
                `skema_bayar` ENUM('TEMPO','DP_CICILAN') NOT NULL DEFAULT 'TEMPO',
                `jadwal_bayar` DATE NOT NULL,
                `nominal_piutang` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `nominal_dp` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `tenor_cicilan` INT(11) NOT NULL DEFAULT 0,
                `total_terbayar` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `sisa_piutang` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `status_piutang` ENUM('BELUM_LUNAS','CICIL','LUNAS') NOT NULL DEFAULT 'BELUM_LUNAS',
                `link_dokumen` TEXT NULL,
                `catatan` TEXT NULL,
                `created_by` INT(11) NOT NULL,
                `created_by_name` VARCHAR(150) NOT NULL,
                `created_by_role` VARCHAR(30) NOT NULL,
                `created_at` DATETIME NOT NULL,
                `updated_by` INT(11) NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                `status` TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`),
                KEY `idx_pm_status_jadwal` (`status`, `status_piutang`, `jadwal_bayar`),
                KEY `idx_pm_customer` (`id_customer`),
                KEY `idx_pm_marketing` (`id_marketing`),
                KEY `idx_pm_inv_ref` (`id_invoice_ref`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        } else {
            if (!$this->_colExists('piutang_macet', 'skema_bayar')) {
                $this->_runDdl("ALTER TABLE `piutang_macet` ADD COLUMN `skema_bayar` ENUM('TEMPO','DP_CICILAN') NOT NULL DEFAULT 'TEMPO' AFTER `id_marketing`;");
            }
            if (!$this->_colExists('piutang_macet', 'nominal_dp')) {
                $this->_runDdl("ALTER TABLE `piutang_macet` ADD COLUMN `nominal_dp` DECIMAL(18,2) NOT NULL DEFAULT 0.00 AFTER `nominal_piutang`;");
            }
            if (!$this->_colExists('piutang_macet', 'tenor_cicilan')) {
                $this->_runDdl("ALTER TABLE `piutang_macet` ADD COLUMN `tenor_cicilan` INT(11) NOT NULL DEFAULT 0 AFTER `nominal_dp`;");
            }
            if (!$this->_colExists('piutang_macet', 'link_dokumen')) {
                $this->_runDdl("ALTER TABLE `piutang_macet` ADD COLUMN `link_dokumen` TEXT NULL AFTER `status_piutang`;");
            }
            if (!$this->_colExists('piutang_macet', 'is_dilimpahkan_legal')) {
                $this->_runDdl("ALTER TABLE `piutang_macet` ADD COLUMN `is_dilimpahkan_legal` TINYINT(1) NOT NULL DEFAULT 0 AFTER `catatan`, ADD COLUMN `dilimpahkan_legal_at` DATETIME NULL DEFAULT NULL AFTER `is_dilimpahkan_legal`, ADD COLUMN `dilimpahkan_legal_by` INT(11) NULL DEFAULT NULL AFTER `dilimpahkan_legal_at`, ADD COLUMN `dilimpahkan_legal_by_name` VARCHAR(150) NULL DEFAULT NULL AFTER `dilimpahkan_legal_by`, ADD COLUMN `dilimpahkan_legal_catatan` TEXT NULL AFTER `dilimpahkan_legal_by_name`;");
            }
        }

        if (!$this->_tableExists('piutang_macet_bukti')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `piutang_macet_bukti` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_piutang` INT(11) UNSIGNED NULL DEFAULT NULL,
                `id_invoice` INT(11) NOT NULL DEFAULT 0,
                `id_customer` INT(11) NOT NULL,
                `tgl_bayar` DATE NOT NULL,
                `jenis_bayar` ENUM('DP','CICILAN','PELUNASAN') NOT NULL DEFAULT 'CICILAN',
                `cicilan_ke` INT(11) NULL DEFAULT NULL,
                `nominal_bayar` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `jadwal_berikutnya` DATE NULL DEFAULT NULL,
                `file_bukti` TEXT NULL,
                `file_nama_asli` VARCHAR(255) NULL DEFAULT NULL,
                `keterangan` TEXT NULL,
                `uploaded_by` INT(11) NOT NULL,
                `uploaded_by_name` VARCHAR(150) NOT NULL,
                `uploaded_by_role` VARCHAR(30) NOT NULL,
                `status_acc` ENUM('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
                `acc_by` INT(11) NULL DEFAULT NULL,
                `acc_by_name` VARCHAR(150) NULL DEFAULT NULL,
                `acc_at` DATETIME NULL DEFAULT NULL,
                `acc_note` VARCHAR(255) NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_pmb_piutang` (`id_piutang`, `status_acc`),
                KEY `idx_pmb_invoice` (`id_invoice`, `status_acc`),
                KEY `idx_pmb_customer` (`id_customer`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        } else {
            if (!$this->_colExists('piutang_macet_bukti', 'id_piutang')) {
                $this->_runDdl("ALTER TABLE `piutang_macet_bukti` ADD COLUMN `id_piutang` INT(11) UNSIGNED NULL DEFAULT NULL AFTER `id`, ADD KEY `idx_pmb_piutang` (`id_piutang`, `status_acc`);");
            }
            $colBukti = @$this->db->query("SHOW COLUMNS FROM `piutang_macet_bukti` LIKE 'file_bukti'")->row();
            if ($colBukti && (strtoupper((string) ($colBukti->Null ?? '')) !== 'YES' || stripos((string) ($colBukti->Type ?? ''), 'varchar') !== false)) {
                $this->_runDdl("ALTER TABLE `piutang_macet_bukti` MODIFY COLUMN `file_bukti` TEXT NULL;");
            }
            if (!$this->_colExists('piutang_macet_bukti', 'jenis_bayar')) {
                $this->_runDdl("ALTER TABLE `piutang_macet_bukti` ADD COLUMN `jenis_bayar` ENUM('DP','CICILAN','PELUNASAN') NOT NULL DEFAULT 'CICILAN' AFTER `tgl_bayar`;");
            }
            if (!$this->_colExists('piutang_macet_bukti', 'cicilan_ke')) {
                $this->_runDdl("ALTER TABLE `piutang_macet_bukti` ADD COLUMN `cicilan_ke` INT(11) NULL DEFAULT NULL AFTER `jenis_bayar`;");
            }
            if (!$this->_colExists('piutang_macet_bukti', 'jadwal_berikutnya')) {
                $this->_runDdl("ALTER TABLE `piutang_macet_bukti` ADD COLUMN `jadwal_berikutnya` DATE NULL DEFAULT NULL AFTER `nominal_bayar`;");
            }
        }

        if (!$this->_tableExists('piutang_macet_keterangan')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `piutang_macet_keterangan` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_piutang` INT(11) UNSIGNED NULL DEFAULT NULL,
                `id_invoice` INT(11) NOT NULL DEFAULT 0,
                `id_customer` INT(11) NOT NULL,
                `pernyataan_customer` TEXT NOT NULL,
                `tgl_janji_bayar` DATE NULL DEFAULT NULL,
                `created_by` INT(11) NOT NULL,
                `created_by_name` VARCHAR(150) NOT NULL,
                `created_by_role` VARCHAR(30) NOT NULL,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_pmk_piutang` (`id_piutang`),
                KEY `idx_pmk_invoice` (`id_invoice`),
                KEY `idx_pmk_customer` (`id_customer`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        } else {
            if (!$this->_colExists('piutang_macet_keterangan', 'id_piutang')) {
                $this->_runDdl("ALTER TABLE `piutang_macet_keterangan` ADD COLUMN `id_piutang` INT(11) UNSIGNED NULL DEFAULT NULL AFTER `id`, ADD KEY `idx_pmk_piutang` (`id_piutang`);");
            }
            if (!$this->_colExists('piutang_macet_keterangan', 'is_limpah_legal')) {
                $this->_runDdl("ALTER TABLE `piutang_macet_keterangan` ADD COLUMN `is_limpah_legal` TINYINT(1) NOT NULL DEFAULT 0 AFTER `tgl_janji_bayar`;");
            }
            if (!$this->_colExists('piutang_macet_keterangan', 'entry_type')) {
                $this->_runDdl("ALTER TABLE `piutang_macet_keterangan` ADD COLUMN `entry_type` ENUM('REMARK','LEGAL') NOT NULL DEFAULT 'REMARK' AFTER `is_limpah_legal`, ADD COLUMN `status_legal` VARCHAR(80) NULL DEFAULT NULL AFTER `entry_type`, ADD COLUMN `link_dokumen` TEXT NULL AFTER `status_legal`;");
            }
        }

        if (!$this->_tableExists('piutang_macet_notif_log')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `piutang_macet_notif_log` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_piutang` INT(11) UNSIGNED NULL DEFAULT NULL,
                `id_invoice` INT(11) NOT NULL DEFAULT 0,
                `recipient_id` INT(11) NOT NULL,
                `recipient_name` VARCHAR(150) NOT NULL,
                `recipient_phone` VARCHAR(40) NULL DEFAULT NULL,
                `notif_date` DATE NOT NULL,
                `trigger_type` ENUM('CRON','MANUAL') NOT NULL DEFAULT 'CRON',
                `overdue_days` INT(11) NOT NULL DEFAULT 0,
                `status_kirim` VARCHAR(20) NOT NULL DEFAULT 'SENT',
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_pmn_piutang_lookup` (`id_piutang`, `recipient_id`, `notif_date`),
                KEY `idx_pmn_lookup` (`id_invoice`, `recipient_id`, `notif_date`),
                KEY `idx_pmn_date` (`notif_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        } elseif (!$this->_colExists('piutang_macet_notif_log', 'id_piutang')) {
            $this->_runDdl("ALTER TABLE `piutang_macet_notif_log` ADD COLUMN `id_piutang` INT(11) UNSIGNED NULL DEFAULT NULL AFTER `id`, ADD KEY `idx_pmn_piutang_lookup` (`id_piutang`, `recipient_id`, `notif_date`);");
        }

        $this->_migrateLegacyInvoiceRows();

        $this->db->db_debug = $origDebug;
        self::$tablesChecked = true;
        return true;
    }

    /**
     * Migrasi aman satu kali bila tabel lama sudah berisi bukti/keterangan berbasis id_invoice
     * yang belum terhubung ke master piutang_macet.
     */
    private function _migrateLegacyInvoiceRows()
    {
        if (!$this->_tableExists('piutang_macet')) {
            return;
        }

        $legacyIds = [];
        foreach (['piutang_macet_bukti', 'piutang_macet_keterangan'] as $tbl) {
            if (!$this->_tableExists($tbl) || !$this->_colExists($tbl, 'id_piutang')) {
                continue;
            }
            $rows = @$this->db->select('DISTINCT id_invoice', false)
                ->from($tbl)
                ->where('id_piutang IS NULL', null, false)
                ->where('id_invoice >', 0)
                ->get()->result();
            if ($rows) {
                foreach ($rows as $r) {
                    $legacyIds[(int) $r->id_invoice] = true;
                }
            }
        }

        if (empty($legacyIds)) {
            return;
        }

        $hasInvTable = $this->_tableExists('invoice');
        $hasAccCols = $hasInvTable
            && $this->_colExists('invoice', 'tgl_jatuh_tempo')
            && $this->_colExists('invoice', 'sisa_piutang_dec');

        foreach (array_keys($legacyIds) as $idInv) {
            $existing = $this->db->select('id')
                ->from('piutang_macet')
                ->where('id_invoice_ref', $idInv)
                ->limit(1)
                ->get()->row();

            if ($existing) {
                $idPiutang = (int) $existing->id;
            } else {
                $inv = null;
                if ($hasInvTable) {
                    $sel = 'i.id_invoice, i.no_invoice, i.tgl_invoice, i.no_po, i.id_customer, i.id_marketing, i.total, i.ongkir, i.total_keseluruhan, sp.nama_syarat_pembayaran';
                    if ($hasAccCols) {
                        $sel .= ', i.tgl_jatuh_tempo, i.kurs, i.grand_total_dec, i.sisa_piutang_dec';
                    }
                    $inv = @$this->db->select($sel, false)
                        ->from('invoice i')
                        ->join('syarat_pembayaran sp', 'sp.id_syarat_pembayaran = i.id_syarat_pembayaran', 'left')
                        ->where('i.id_invoice', $idInv)
                        ->limit(1)
                        ->get()->row();
                }

                $noInvoice = ($inv && !empty($inv->no_invoice)) ? $inv->no_invoice : ('INV-LEGACY-' . $idInv);
                $tglInvoice = ($inv && !empty($inv->tgl_invoice) && $inv->tgl_invoice !== '0000-00-00') ? $inv->tgl_invoice : date('Y-m-d');
                $dueDate = $inv
                    ? (self::resolveDueDate($inv->tgl_jatuh_tempo ?? null, $inv->tgl_invoice ?? null, $inv->nama_syarat_pembayaran ?? '', 0) ?: $tglInvoice)
                    : date('Y-m-d');
                $nominal = $inv ? self::resolveSisaPiutangIdr($inv) : 0.0;

                $this->db->insert('piutang_macet', [
                    'id_invoice_ref'  => $idInv,
                    'no_invoice'      => $noInvoice,
                    'tgl_invoice'     => $tglInvoice,
                    'no_po'           => $inv ? ($inv->no_po ?: null) : null,
                    'id_customer'     => $inv ? (int) $inv->id_customer : 0,
                    'id_marketing'    => $inv ? (int) $inv->id_marketing : 0,
                    'jadwal_bayar'    => $dueDate,
                    'nominal_piutang' => $nominal,
                    'total_terbayar'  => 0.00,
                    'sisa_piutang'    => $nominal,
                    'status_piutang'  => $nominal > 0 ? 'BELUM_LUNAS' : 'LUNAS',
                    'catatan'         => 'Migrasi otomatis dari data Tracking Piutang sebelumnya',
                    'created_by'      => 0,
                    'created_by_name' => 'System Migration',
                    'created_by_role' => 'SYSTEM',
                    'created_at'      => date('Y-m-d H:i:s'),
                    'status'          => 1,
                ]);
                $idPiutang = (int) $this->db->insert_id();
            }

            if ($idPiutang > 0) {
                foreach (['piutang_macet_bukti', 'piutang_macet_keterangan', 'piutang_macet_notif_log'] as $tbl) {
                    if ($this->_tableExists($tbl) && $this->_colExists($tbl, 'id_piutang')) {
                        $this->db->where('id_invoice', $idInv)
                            ->where('id_piutang IS NULL', null, false)
                            ->update($tbl, ['id_piutang' => $idPiutang]);
                    }
                }
                $this->recalculatePiutang($idPiutang);
            }
        }
    }

    /* =========================================================================
       PURE HELPERS (UNIT-TESTABLE)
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
        if (strpos($clean, ',') !== false && strpos($clean, '.') !== false) {
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif (strpos($clean, ',') !== false) {
            $parts = explode(',', $clean);
            $clean = (strlen(end($parts)) === 2) ? str_replace(',', '.', $clean) : str_replace(',', '', $clean);
        } else {
            if (substr_count($clean, '.') > 1) {
                $clean = str_replace('.', '', $clean);
            } elseif (substr_count($clean, '.') === 1) {
                $parts = explode('.', $clean);
                if (strlen(end($parts)) === 3) {
                    $clean = str_replace('.', '', $clean);
                }
            }
        }
        return round((float) $clean, 2);
    }

    /**
     * Hitung ulang total terbayar, sisa piutang, persentase terbayar, dan status berdasarkan DP awal + total bukti APPROVED.
     */
    public static function computePaymentSummary($nominalPiutang, $approvedTotal, $nominalDp = 0.0)
    {
        $nominal = max(0.0, round((float) $nominalPiutang, 2));
        $dp = max(0.0, round((float) $nominalDp, 2));
        $approved = max(0.0, round((float) $approvedTotal, 2));
        $paid = round($dp + $approved, 2);
        $sisa = round(max(0.0, $nominal - $paid), 2);
        $persen = $nominal > 0 ? min(100.0, round(($paid / $nominal) * 100, 1)) : 0.0;

        if ($nominal > 0 && $sisa <= 0.009) {
            $status = 'LUNAS';
            $sisa = 0.0;
            $persen = 100.0;
        } elseif ($paid > 0.009) {
            $status = 'CICIL';
        } else {
            $status = 'BELUM_LUNAS';
        }

        return [
            'total_terbayar'  => $paid,
            'sisa_piutang'    => $sisa,
            'persen_terbayar' => $persen,
            'status_piutang'  => $status,
        ];
    }

    public static function resolveDueDate($tglJatuhTempo, $tglInvoice, $syaratNama = '', $terminHari = 0)
    {
        $jt = trim((string) $tglJatuhTempo);
        if ($jt !== '' && $jt !== '0000-00-00' && strtotime($jt) !== false) {
            return date('Y-m-d', strtotime($jt));
        }
        $inv = trim((string) $tglInvoice);
        if ($inv === '' || $inv === '0000-00-00' || strtotime($inv) === false) {
            return null;
        }
        $days = 0;
        if (preg_match('/(\d+)\s*(hari|day|days|h\b)/i', (string) $syaratNama, $m)) {
            $days = (int) $m[1];
        } elseif (preg_match('/net\s*(\d+)/i', (string) $syaratNama, $m)) {
            $days = (int) $m[1];
        } elseif (stripos((string) $syaratNama, 'cash') !== false || stripos((string) $syaratNama, 'cod') !== false || stripos((string) $syaratNama, 'tunai') !== false) {
            $days = 0;
        } elseif ((int) $terminHari > 0) {
            $days = (int) $terminHari;
        } else {
            $days = 30;
        }
        return date('Y-m-d', strtotime($inv . ' +' . $days . ' days'));
    }

    public static function resolveSisaPiutangIdr($row)
    {
        $kurs = (isset($row->kurs) && (float) $row->kurs > 0) ? (float) $row->kurs : 1.0;
        $grandDec = isset($row->grand_total_dec) ? (float) $row->grand_total_dec : 0.0;
        if ($grandDec > 0) {
            $sisa = isset($row->sisa_piutang_dec) ? (float) $row->sisa_piutang_dec : 0.0;
            return round(max(0.0, $sisa) * $kurs, 2);
        }
        $legacyTotal = self::parseNominal($row->total_keseluruhan ?? 0);
        if ($legacyTotal <= 0) {
            $legacyTotal = self::parseNominal($row->total ?? 0) + self::parseNominal($row->ongkir ?? 0);
        }
        return round(max(0.0, $legacyTotal), 2);
    }

    /**
     * Validasi & normalisasi link bukti (opsional). Hanya izinkan http/https untuk mencegah XSS.
     * Return: null jika kosong, string URL jika valid, false jika tidak valid.
     */
    public static function normalizeBuktiLink($url)
    {
        $clean = trim((string) $url);
        if ($clean === '') {
            return null;
        }
        if (!preg_match('#^https?://#i', $clean)) {
            return false;
        }
        return filter_var($clean, FILTER_VALIDATE_URL) !== false ? $clean : false;
    }

    /**
     * Tentukan status ACC awal saat bukti pembayaran diinput.
     * Semua input (termasuk dari Accounting/Finance) wajib melalui tombol ACC agar sisa piutang berkurang secara eksplisit.
     */
    public static function initialApprovalStatus($uploaderRole)
    {
        return 'PENDING';
    }

    /**
     * Susun pesan WA + Inbox Office notifikasi piutang jatuh tempo untuk CRO.
     */
    public static function buildCroNotifMessage($recipientName, array $items, $officeUrl = 'https://office.visiyosindo.id/piutang_macet')
    {
        $count = count($items);
        $totalNominal = 0.0;
        foreach ($items as $it) {
            $totalNominal += (float) ($it->sisa_piutang_idr ?? ($it->sisa_piutang ?? 0));
        }

        $lines = [
            '*NOTIFIKASI PIUTANG JATUH TEMPO*',
            '',
            'Dear *' . trim((string) $recipientName) . '* (CRO),',
            'Terdapat *' . $count . ' invoice* piutang yang sudah/sedang jatuh tempo (Total: *Rp ' . number_format($totalNominal, 0, ',', '.') . '*):',
            '',
        ];

        $maxShow = 15;
        foreach (array_slice($items, 0, $maxShow) as $idx => $it) {
            $days = (int) ($it->overdue_days ?? 0);
            $status = ($days <= 0) ? 'Jatuh Tempo Hari Ini' : ('Terlambat ' . $days . ' hari');
            $jt = !empty($it->jadwal_bayar) ? date('d-m-Y', strtotime($it->jadwal_bayar)) : '-';
            $sisa = (float) ($it->sisa_piutang_idr ?? ($it->sisa_piutang ?? 0));
            $lines[] = ($idx + 1) . '. *' . ($it->nama_customer ?: '-') . '* (' . ($it->no_invoice ?: '-') . ')';
            $lines[] = '   Jadwal: ' . $jt . ' | ' . $status . ' | Sisa: Rp ' . number_format($sisa, 0, ',', '.');
        }
        if ($count > $maxShow) {
            $lines[] = '... dan ' . ($count - $maxShow) . ' invoice lainnya.';
        }

        $lines[] = '';
        $lines[] = 'Mohon follow-up dan update pernyataan customer di:';
        $lines[] = $officeUrl;

        return implode("\n", $lines);
    }

    /**
     * Konversi nilai tanggal Excel (serial number atau string tanggal) ke YYYY-MM-DD.
     */
    public static function parseExcelDate($raw)
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_numeric($raw)) {
            $num = (float) $raw;
            if ($num > 20000 && $num < 80000) {
                return gmdate('Y-m-d', (int) round(($num - 25569) * 86400));
            }
            return null;
        }
        $str = trim((string) $raw);
        if ($str === '' || $str === '-' || $str === '0000-00-00') {
            return null;
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $str, $m)) {
            return $m[1] . '-' . $m[2] . '-' . $m[3];
        }
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $str, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }
        $ts = strtotime($str);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    /**
     * Parse satu baris sheet "Rekap Penjualan & Piutang" (kolom A..AC) menjadi array terstruktur.
     */
    public static function parseRekapRow(array $cols)
    {
        $g = function ($key) use ($cols) {
            return isset($cols[$key]) ? trim((string) $cols[$key]) : '';
        };

        $noInvoice = preg_replace('/\s+/', ' ', $g('A'));
        if (preg_match('/^\d+\.0+$/', $noInvoice)) {
            $noInvoice = substr($noInvoice, 0, strpos($noInvoice, '.'));
        }
        $customerName = preg_replace('/\s+/', ' ', $g('D'));
        $nominal      = self::parseNominal($cols['H'] ?? 0);

        if ($noInvoice === '' || $customerName === '' || $nominal <= 0) {
            return null;
        }

        $tglInvoice      = self::parseExcelDate($cols['B'] ?? null);
        $jadwalBayar     = self::parseExcelDate($cols['P'] ?? null);
        $targetTglBayar  = self::parseExcelDate($cols['X'] ?? null);
        $marketingName   = preg_replace('/\s+/', ' ', $g('E'));
        $jenisRaw        = strtoupper($g('F'));
        $tenorOrTempo    = (int) round(self::parseNominal($cols['G'] ?? 0));
        $dpDiterima      = max(0.0, self::parseNominal($cols['I'] ?? 0));
        $cicilanPerBulan = max(0.0, self::parseNominal($cols['J'] ?? 0));
        $cicilanKali     = max(0, (int) round(self::parseNominal($cols['K'] ?? 0)));
        $cicilanDiterima = max(0.0, self::parseNominal($cols['L'] ?? 0));

        if ($dpDiterima > $nominal) {
            $dpDiterima = $nominal;
        }

        $isCicilan = (strpos($jenisRaw, 'CICIL') !== false || $dpDiterima > 0 || $cicilanPerBulan > 0 || $cicilanDiterima > 0);
        $skemaBayar = $isCicilan ? 'DP_CICILAN' : 'TEMPO';
        $tenorCicilan = ($skemaBayar === 'DP_CICILAN' && $tenorOrTempo > 0 && $tenorOrTempo <= 120) ? $tenorOrTempo : 0;

        if (!$jadwalBayar) {
            $tempoDays = ($skemaBayar === 'TEMPO' && $tenorOrTempo > 0) ? $tenorOrTempo : 30;
            $baseTs = $tglInvoice ? strtotime($tglInvoice) : time();
            $jadwalBayar = date('Y-m-d', $baseTs + ($tempoDays * 86400));
        }

        $linkRaw = $g('C_LINK') !== '' ? $g('C_LINK') : $g('C');
        $linkDokumen = self::normalizeBuktiLink($linkRaw);
        if ($linkDokumen === false) {
            $linkDokumen = null;
        }

        $catatanParts = [];
        if ($g('C') !== '' && !$linkDokumen) {
            $catatanParts[] = 'Dokumen PJB: ' . $g('C');
        }
        if ($skemaBayar === 'TEMPO' && $tenorOrTempo > 0) {
            $catatanParts[] = 'Tempo ' . $tenorOrTempo . ' hari';
        }
        if ($g('AA') !== '') {
            $catatanParts[] = 'Status Tagihan: ' . $g('AA');
        }
        if ($g('AB') !== '') {
            $catatanParts[] = 'Status Legal: ' . $g('AB');
        }

        $remarkParts = [];
        if ($g('V') !== '') {
            $remarkParts[] = '[FU Marketing] ' . $g('V');
        }
        if ($g('W') !== '') {
            $remarkParts[] = '[FU CRO] ' . $g('W');
        }
        if ($g('Y') !== '') {
            $remarkParts[] = '[Catatan Customer] ' . $g('Y');
        }
        if ($g('AC') !== '') {
            $remarkParts[] = '[FU Legal] ' . $g('AC');
        }

        return [
            'no_invoice'       => substr($noInvoice, 0, 120),
            'tgl_invoice'      => $tglInvoice,
            'customer_name'    => $customerName,
            'marketing_name'   => $marketingName,
            'skema_bayar'      => $skemaBayar,
            'jadwal_bayar'     => $jadwalBayar,
            'nominal_piutang'  => $nominal,
            'nominal_dp'       => $dpDiterima,
            'tenor_cicilan'    => $tenorCicilan,
            'cicilan_kali'     => $cicilanKali,
            'cicilan_diterima' => $cicilanDiterima,
            'link_dokumen'     => $linkDokumen,
            'catatan'          => !empty($catatanParts) ? implode(' | ', $catatanParts) : null,
            'remark_text'      => !empty($remarkParts) ? implode("\n", $remarkParts) : '',
            'tgl_janji_bayar'  => $targetTglBayar,
        ];
    }

    /**
     * Susun pesan WA notifikasi ke Grup Marketing setiap kali ada remarks baru.
     */
    public static function buildRemarkMarketingNotifMessage($piutang, $pernyataan, $authorName, $authorRole = '', $tglJanji = '', $officeUrl = 'https://office.visiyosindo.id/piutang_macet', $isLimpahLegal = false)
    {
        $customer  = trim((string) ($piutang->nama_customer ?? '')) ?: '-';
        $noInvoice = trim((string) ($piutang->no_invoice ?? '')) ?: '-';
        $marketing = trim((string) ($piutang->nama_marketing ?? '')) ?: '-';
        $sisa      = (float) ($piutang->sisa_piutang_idr ?? ($piutang->sisa_piutang ?? 0));
        $jadwalRaw = trim((string) ($piutang->jadwal_bayar ?? ''));
        $jadwal    = ($jadwalRaw !== '' && $jadwalRaw !== '0000-00-00') ? date('d-m-Y', strtotime($jadwalRaw)) : '-';
        $days      = (int) ($piutang->overdue_days ?? 0);
        $statusJt  = ($days > 0) ? ('Terlambat ' . $days . ' hari') : (($days === 0 && $jadwal !== '-') ? 'Jatuh Tempo Hari Ini' : 'Belum Jatuh Tempo');
        $author    = trim((string) $authorName) ?: '-';
        $roleLabel = trim((string) $authorRole);
        $authorStr = $roleLabel !== '' ? ($author . ' (' . $roleLabel . ')') : $author;

        $lines = [
            $isLimpahLegal ? '*PELIMPAHAN PIUTANG KE LEGAL*' : '*UPDATE REMARKS TRACKING PIUTANG*',
            '',
            '*Customer:* ' . $customer,
            '*No. Invoice:* ' . $noInvoice,
            '*Marketing / PIC:* ' . $marketing,
            '*Sisa Piutang:* Rp ' . number_format($sisa, 0, ',', '.'),
            '*Jadwal Bayar:* ' . $jadwal . ' (' . $statusJt . ')',
        ];
        if ($isLimpahLegal) {
            $lines[] = '*Status:* DILIMPAHKAN KE LEGAL';
        }
        $lines[] = '';
        $lines[] = '*Remarks:*';
        $lines[] = trim((string) $pernyataan);

        $tglJanji = trim((string) $tglJanji);
        if ($tglJanji !== '' && $tglJanji !== '0000-00-00') {
            $lines[] = '*Tgl Janji Bayar:* ' . date('d-m-Y', strtotime($tglJanji));
        }

        $lines[] = '';
        $lines[] = '*Diinput oleh:* ' . $authorStr;
        $lines[] = 'Detail: ' . $officeUrl;

        return implode("\n", $lines);
    }

    /* =========================================================================
       DATA QUERIES (MASTER PIUTANG MANUAL)
       ========================================================================= */

    public function getPiutangList($filters = [])
    {
        $today = date('Y-m-d');
        $todayTs = strtotime($today);

        $this->db->select('pm.*, c.nama_customer, c.contact AS contact_customer, p.nama AS nama_marketing', false)
            ->from('piutang_macet pm')
            ->join('customer c', 'c.id_customer = pm.id_customer', 'left')
            ->join('pengguna p', 'p.pengguna_id = pm.id_marketing', 'left')
            ->where('pm.status', 1);

        if (!empty($filters['id_customer'])) {
            $this->db->where('pm.id_customer', (int) $filters['id_customer']);
        }
        if (!empty($filters['id_marketing'])) {
            $this->db->where('pm.id_marketing', (int) $filters['id_marketing']);
        }
        if (!empty($filters['skema_bayar']) && in_array($filters['skema_bayar'], ['TEMPO', 'DP_CICILAN'], true)) {
            $this->db->where('pm.skema_bayar', $filters['skema_bayar']);
        }
        if (!empty($filters['tahun']) && (int) $filters['tahun'] > 2000) {
            $this->db->where('YEAR(COALESCE(pm.tgl_invoice, pm.jadwal_bayar)) =', (int) $filters['tahun'], false);
        }

        $rows = $this->db->order_by('pm.jadwal_bayar', 'ASC')->get()->result();
        if (empty($rows)) {
            return ['rows' => [], 'summary' => $this->_emptySummary()];
        }

        $ids = array_map(function ($r) { return (int) $r->id; }, $rows);

        // Ringkasan bukti bayar per piutang
        $buktiMap = [];
        $buktiRows = $this->db->select('id, id_piutang, file_bukti, file_nama_asli, tgl_bayar, jenis_bayar, cicilan_ke, nominal_bayar, jadwal_berikutnya, status_acc, uploaded_by_name, uploaded_by_role, acc_by_name, acc_at, created_at')
            ->from('piutang_macet_bukti')
            ->where_in('id_piutang', $ids)
            ->order_by('id', 'DESC')
            ->get()->result();
        foreach ($buktiRows as $b) {
            $pid = (int) $b->id_piutang;
            if (!isset($buktiMap[$pid])) {
                $buktiMap[$pid] = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'cicilan_paid' => 0, 'dp_approved' => 0.0, 'latest' => $b];
            }
            $buktiMap[$pid]['total']++;
            if ($b->status_acc === 'PENDING') {
                $buktiMap[$pid]['pending']++;
            } elseif ($b->status_acc === 'APPROVED') {
                $buktiMap[$pid]['approved']++;
                if (($b->jenis_bayar ?? '') === 'CICILAN') {
                    $buktiMap[$pid]['cicilan_paid']++;
                } elseif (($b->jenis_bayar ?? '') === 'DP') {
                    $buktiMap[$pid]['dp_approved'] = round($buktiMap[$pid]['dp_approved'] + (float) ($b->nominal_bayar ?? 0), 2);
                }
            } elseif ($b->status_acc === 'REJECTED') {
                $buktiMap[$pid]['rejected']++;
            }
        }

        // Ringkasan keterangan per piutang (hanya remarks non-legal)
        $ketMap = [];
        $ketRows = $this->db->select('id, id_piutang, pernyataan_customer, tgl_janji_bayar, is_limpah_legal, created_by_name, created_by_role, created_at')
            ->from('piutang_macet_keterangan')
            ->where_in('id_piutang', $ids)
            ->where("(entry_type IS NULL OR entry_type = 'REMARK')", null, false)
            ->order_by('id', 'DESC')
            ->get()->result();
        foreach ($ketRows as $k) {
            $pid = (int) $k->id_piutang;
            if (!isset($ketMap[$pid])) {
                $ketMap[$pid] = ['total' => 0, 'latest' => $k];
            }
            $ketMap[$pid]['total']++;
        }

        $mode = !empty($filters['mode']) ? (string) $filters['mode'] : 'semua_piutang';
        $search = strtolower(trim((string) ($filters['search'] ?? '')));

        $summary = $this->_emptySummary();
        $out = [];

        foreach ($rows as $r) {
            $pid = (int) $r->id;
            $isLunas = ($r->status_piutang === 'LUNAS' || (float) $r->sisa_piutang <= 0.009);
            $overdueDays = (!empty($r->jadwal_bayar) && $r->jadwal_bayar !== '0000-00-00')
                ? (int) floor(($todayTs - strtotime($r->jadwal_bayar)) / 86400)
                : 0;
            $sisaIdr = round((float) $r->sisa_piutang, 2);

            $bInfo = $buktiMap[$pid] ?? ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'cicilan_paid' => 0, 'dp_approved' => 0.0, 'latest' => null];
            $kInfo = $ketMap[$pid] ?? ['total' => 0, 'latest' => null];

            if ($isLunas) {
                $summary['lunas_count']++;
            } else {
                $nomVal   = round((float) $r->nominal_piutang, 2);
                $paidSum  = round((float) $r->total_terbayar, 2);
                $dpSum    = min($paidSum, round((float) ($r->nominal_dp ?? 0) + (float) ($bInfo['dp_approved'] ?? 0), 2));
                $cicilSum = round(max(0.0, $paidSum - $dpSum), 2);

                $summary['total_piutang_count']++;
                $summary['total_penjualan_aktif']     = round($summary['total_penjualan_aktif'] + $nomVal, 2);
                $summary['total_dp_diterima']         = round($summary['total_dp_diterima'] + $dpSum, 2);
                $summary['total_cicilan_diterima']    = round($summary['total_cicilan_diterima'] + $cicilSum, 2);
                $summary['total_pembayaran_diterima'] = round($summary['total_pembayaran_diterima'] + $paidSum, 2);
                $summary['total_piutang_nominal']     = round($summary['total_piutang_nominal'] + $sisaIdr, 2);
                if ($overdueDays > 0) {
                    $summary['total_macet_count']++;
                    $summary['total_macet_nominal'] = round($summary['total_macet_nominal'] + $sisaIdr, 2);
                    if ($overdueDays > 90) {
                        $summary['kritis_90_count']++;
                        $summary['kritis_90_nominal'] = round($summary['kritis_90_nominal'] + $sisaIdr, 2);
                    }
                }
            }
            if ($bInfo['pending'] > 0) {
                $summary['pending_acc_count'] += $bInfo['pending'];
            }

            // Filter mode
            if ($mode === 'lunas') {
                if (!$isLunas) {
                    continue;
                }
            } elseif ($mode === 'menunggu_acc') {
                if ($bInfo['pending'] <= 0) {
                    continue;
                }
            } elseif ($mode === 'semua_piutang') {
                if ($isLunas) {
                    continue;
                }
            } elseif ($mode === 'macet') {
                if ($isLunas || $overdueDays <= 0) {
                    continue;
                }
            } elseif ($mode === 'macet_30') {
                if ($isLunas || $overdueDays <= 30) {
                    continue;
                }
            } elseif ($mode === 'macet_60') {
                if ($isLunas || $overdueDays <= 60) {
                    continue;
                }
            } elseif ($mode === 'macet_90') {
                if ($isLunas || $overdueDays <= 90) {
                    continue;
                }
            } elseif ($mode === 'dilimpahkan_legal') {
                if ($isLunas || empty($r->is_dilimpahkan_legal)) {
                    continue;
                }
            }

            if ($search !== '') {
                $haystack = strtolower(
                    ($r->no_invoice ?? '') . ' ' .
                    ($r->nama_customer ?? '') . ' ' .
                    ($r->nama_marketing ?? '') . ' ' .
                    ($r->no_po ?? '') . ' ' .
                    ($r->catatan ?? '')
                );
                if (strpos($haystack, $search) === false) {
                    continue;
                }
            }

            $nominalVal = round((float) $r->nominal_piutang, 2);
            $dpVal = round((float) ($r->nominal_dp ?? 0), 2);
            $tenorVal = (int) ($r->tenor_cicilan ?? 0);
            $paidVal = round((float) $r->total_terbayar, 2);
            $persenVal = $nominalVal > 0 ? min(100.0, round(($paidVal / $nominalVal) * 100, 1)) : 0.0;
            $estimasiCicilan = ($tenorVal > 0 && $nominalVal > $dpVal) ? round(($nominalVal - $dpVal) / $tenorVal, 2) : 0.0;

            $out[] = (object) [
                'id'                 => $pid,
                'no_invoice'         => $r->no_invoice,
                'tgl_invoice'        => $r->tgl_invoice,
                'no_po'              => $r->no_po,
                'id_customer'        => (int) $r->id_customer,
                'nama_customer'      => $r->nama_customer ?: '-',
                'contact_customer'   => $r->contact_customer ?: '',
                'id_marketing'       => (int) $r->id_marketing,
                'nama_marketing'     => $r->nama_marketing ?: '-',
                'skema_bayar'        => $r->skema_bayar ?? 'TEMPO',
                'jadwal_bayar'       => $r->jadwal_bayar,
                'overdue_days'       => $isLunas ? 0 : $overdueDays,
                'nominal_piutang'    => $nominalVal,
                'nominal_dp'         => $dpVal,
                'tenor_cicilan'      => $tenorVal,
                'cicilan_terbayar'   => (int) ($bInfo['cicilan_paid'] ?? 0),
                'estimasi_cicilan'   => $estimasiCicilan,
                'total_terbayar'     => $paidVal,
                'persen_terbayar'    => $isLunas ? 100.0 : $persenVal,
                'sisa_piutang_idr'   => $sisaIdr,
                'status_piutang'     => $r->status_piutang,
                'link_dokumen'             => $r->link_dokumen ?? null,
                'catatan'                  => $r->catatan,
                'is_dilimpahkan_legal'     => (int) ($r->is_dilimpahkan_legal ?? 0),
                'dilimpahkan_legal_at'     => $r->dilimpahkan_legal_at ?? null,
                'dilimpahkan_legal_by_name'=> $r->dilimpahkan_legal_by_name ?? null,
                'dilimpahkan_legal_catatan'=> $r->dilimpahkan_legal_catatan ?? null,
                'created_by_name'          => $r->created_by_name,
                'created_by_role'    => $r->created_by_role,
                'created_at'         => $r->created_at,
                'bukti_total'        => $bInfo['total'],
                'bukti_pending'      => $bInfo['pending'],
                'bukti_approved'     => $bInfo['approved'],
                'bukti_latest'       => $bInfo['latest'],
                'keterangan_total'   => $kInfo['total'],
                'keterangan_latest'  => $kInfo['latest'],
            ];
        }

        // Urutkan: belum lunas paling lama menunggak di atas, lunas di bawah
        usort($out, function ($a, $b) {
            $aLunas = ($a->status_piutang === 'LUNAS') ? 1 : 0;
            $bLunas = ($b->status_piutang === 'LUNAS') ? 1 : 0;
            if ($aLunas !== $bLunas) {
                return $aLunas <=> $bLunas;
            }
            return $b->overdue_days <=> $a->overdue_days;
        });

        return ['rows' => $out, 'summary' => self::computeSummaryPercentages($summary)];
    }

    public function getPiutangById($idPiutang)
    {
        $row = $this->db->select('pm.*, c.nama_customer, c.contact AS contact_customer, c.alamat_customer, p.nama AS nama_marketing', false)
            ->from('piutang_macet pm')
            ->join('customer c', 'c.id_customer = pm.id_customer', 'left')
            ->join('pengguna p', 'p.pengguna_id = pm.id_marketing', 'left')
            ->where('pm.id', (int) $idPiutang)
            ->where('pm.status', 1)
            ->limit(1)
            ->get()->row();

        if (!$row) {
            return null;
        }
        $isLunas = ($row->status_piutang === 'LUNAS' || (float) $row->sisa_piutang <= 0.009);
        $row->overdue_days = (!$isLunas && !empty($row->jadwal_bayar) && $row->jadwal_bayar !== '0000-00-00')
            ? (int) floor((strtotime(date('Y-m-d')) - strtotime($row->jadwal_bayar)) / 86400)
            : 0;
        $row->sisa_piutang_idr = round((float) $row->sisa_piutang, 2);
        $nominalVal = round((float) $row->nominal_piutang, 2);
        $dpVal = round((float) ($row->nominal_dp ?? 0), 2);
        $tenorVal = (int) ($row->tenor_cicilan ?? 0);
        $paidVal = round((float) $row->total_terbayar, 2);
        $row->skema_bayar = $row->skema_bayar ?? 'TEMPO';
        $row->nominal_dp = $dpVal;
        $row->tenor_cicilan = $tenorVal;
        $row->estimasi_cicilan = ($tenorVal > 0 && $nominalVal > $dpVal) ? round(($nominalVal - $dpVal) / $tenorVal, 2) : 0.0;
        $row->link_dokumen = $row->link_dokumen ?? null;
        $row->persen_terbayar = $isLunas ? 100.0 : ($nominalVal > 0 ? min(100.0, round(($paidVal / $nominalVal) * 100, 1)) : 0.0);
        return $row;
    }

    public function insertPiutang(array $data)
    {
        $this->db->insert('piutang_macet', $data);
        return (int) $this->db->insert_id();
    }

    public function updatePiutang($idPiutang, array $data)
    {
        $this->db->where('id', (int) $idPiutang)->where('status', 1)->update('piutang_macet', $data);
        $this->recalculatePiutang((int) $idPiutang);
        return true;
    }

    public function softDeletePiutang($idPiutang, $updatedBy)
    {
        $this->db->where('id', (int) $idPiutang)->where('status', 1)->update('piutang_macet', [
            'status'     => 0,
            'updated_by' => (int) $updatedBy,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->db->affected_rows() > 0;
    }

    /**
     * Hitung ulang total_terbayar, sisa_piutang, dan status_piutang dari DP awal + bukti APPROVED.
     */
    public function recalculatePiutang($idPiutang)
    {
        $row = $this->db->select('id, nominal_piutang, nominal_dp')
            ->from('piutang_macet')
            ->where('id', (int) $idPiutang)
            ->limit(1)
            ->get()->row();
        if (!$row) {
            return null;
        }

        $sumRow = $this->db->select('COALESCE(SUM(nominal_bayar), 0) AS total_paid', false)
            ->from('piutang_macet_bukti')
            ->where('id_piutang', (int) $idPiutang)
            ->where('status_acc', 'APPROVED')
            ->get()->row();

        $paidBukti = $sumRow ? (float) $sumRow->total_paid : 0.0;
        $calc = self::computePaymentSummary($row->nominal_piutang, $paidBukti, (float) ($row->nominal_dp ?? 0));

        $this->db->where('id', (int) $idPiutang)->update('piutang_macet', [
            'total_terbayar' => $calc['total_terbayar'],
            'sisa_piutang'   => $calc['sisa_piutang'],
            'status_piutang' => $calc['status_piutang'],
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        return $calc;
    }

    public function updateJadwalBayar($idPiutang, $jadwalBaru)
    {
        $this->db->where('id', (int) $idPiutang)->where('status', 1)->update('piutang_macet', [
            'jadwal_bayar' => $jadwalBaru,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);
        return $this->db->affected_rows() > 0;
    }

    public function getBuktiByPiutang($idPiutang)
    {
        return $this->db->from('piutang_macet_bukti')
            ->where('id_piutang', (int) $idPiutang)
            ->order_by('id', 'DESC')
            ->get()->result();
    }

    public function getBuktiById($id)
    {
        return $this->db->where('id', (int) $id)->get('piutang_macet_bukti')->row();
    }

    public function insertBukti(array $data)
    {
        $this->db->insert('piutang_macet_bukti', $data);
        return (int) $this->db->insert_id();
    }

    public function updateAccBukti($id, $statusAcc, $accBy, $accByName, $accNote = '')
    {
        $this->db->where('id', (int) $id)->update('piutang_macet_bukti', [
            'status_acc'  => $statusAcc,
            'acc_by'      => (int) $accBy,
            'acc_by_name' => (string) $accByName,
            'acc_at'      => date('Y-m-d H:i:s'),
            'acc_note'    => trim((string) $accNote) !== '' ? trim((string) $accNote) : null,
        ]);
        return $this->db->affected_rows() > 0;
    }

    public function getKeteranganByPiutang($idPiutang, $entryType = 'REMARK')
    {
        $this->db->from('piutang_macet_keterangan')
            ->where('id_piutang', (int) $idPiutang);
        if ($entryType === 'LEGAL') {
            $this->db->where('entry_type', 'LEGAL');
        } else {
            $this->db->where("(entry_type IS NULL OR entry_type = 'REMARK')", null, false);
        }
        return $this->db->order_by('id', 'DESC')->get()->result();
    }

    public function insertKeterangan(array $data)
    {
        $this->db->insert('piutang_macet_keterangan', $data);
        return (int) $this->db->insert_id();
    }

    public function getCustomerFilterOptions()
    {
        return $this->db->select('c.id_customer, c.nama_customer')
            ->from('customer c')
            ->where('c.status', 1)
            ->order_by('c.nama_customer', 'ASC')
            ->get()->result();
    }

    public function getMarketingOptions()
    {
        return $this->db->select('p.pengguna_id, p.nama, p.jabatan')
            ->from('pengguna p')
            ->where('p.status', 1)
            ->order_by('p.nama', 'ASC')
            ->get()->result();
    }

    public function customerExists($idCustomer)
    {
        return $this->db->from('customer')
            ->where('id_customer', (int) $idCustomer)
            ->where('status', 1)
            ->count_all_results() > 0;
    }

    public function marketingExists($idMarketing)
    {
        return $this->db->from('pengguna')
            ->where('pengguna_id', (int) $idMarketing)
            ->where('status', 1)
            ->count_all_results() > 0;
    }

    /**
     * Ambil daftar penerima aktif dengan peran CRO.
     */
    public function markDilimpahkanLegal($idPiutang, $userId, $userName, $catatan = '')
    {
        return $this->db->where('id', (int) $idPiutang)
            ->where('status', 1)
            ->update('piutang_macet', [
                'is_dilimpahkan_legal'      => 1,
                'dilimpahkan_legal_at'      => date('Y-m-d H:i:s'),
                'dilimpahkan_legal_by'      => (int) $userId,
                'dilimpahkan_legal_by_name' => (string) $userName,
                'dilimpahkan_legal_catatan' => $catatan !== '' ? $catatan : null,
            ]);
    }

    public function getLegalRecipients()
    {
        return $this->db->select('pengguna_id, nama, jabatan, no_hp')
            ->from('pengguna')
            ->where('status', 1)
            ->where("(pengguna_id = 744 OR id_divisi = 8 OR LOWER(COALESCE(jabatan,'')) LIKE '%legal%')", null, false)
            ->order_by('pengguna_id', 'ASC')
            ->get()->result();
    }

    public function getCroRecipients()
    {
        return $this->db->select('pengguna_id, nama, jabatan, no_hp')
            ->from('pengguna')
            ->where('status', 1)
            ->where("(id_divisi = 9 OR LOWER(COALESCE(jabatan,'')) LIKE '%customer relation%' OR LOWER(COALESCE(jabatan,'')) REGEXP '(^|[^a-z])cro([^a-z]|$)')", null, false)
            ->order_by('pengguna_id', 'ASC')
            ->get()->result();
    }

    /**
     * Ambil daftar piutang manual belum lunas yang sudah/sedang jatuh tempo (overdue_days >= 0).
     */
    public function getDuePiutangForNotif($idPiutang = 0)
    {
        $all = $this->getPiutangList(['mode' => 'semua_piutang']);
        $due = [];
        foreach ($all['rows'] as $r) {
            if ((int) $idPiutang > 0 && (int) $r->id !== (int) $idPiutang) {
                continue;
            }
            if ((int) $r->overdue_days >= 0) {
                $due[] = $r;
            }
        }
        return $due;
    }

    public function wasNotifiedToday($idPiutang, $recipientId, $date = null)
    {
        $notifDate = $date ?: date('Y-m-d');
        $cnt = $this->db->from('piutang_macet_notif_log')
            ->where('id_piutang', (int) $idPiutang)
            ->where('recipient_id', (int) $recipientId)
            ->where('notif_date', $notifDate)
            ->where('trigger_type', 'CRON')
            ->count_all_results();
        return $cnt > 0;
    }

    public function logNotif(array $data)
    {
        $this->db->insert('piutang_macet_notif_log', $data);
        return (int) $this->db->insert_id();
    }

    public function getAvailableYears()
    {
        $rows = $this->db->query("SELECT DISTINCT YEAR(COALESCE(tgl_invoice, jadwal_bayar)) AS thn FROM piutang_macet WHERE status = 1 AND COALESCE(tgl_invoice, jadwal_bayar) IS NOT NULL ORDER BY thn DESC")->result();
        $years = [(int) date('Y')];
        foreach ($rows as $r) {
            $y = (int) ($r->thn ?? 0);
            if ($y > 2000 && !in_array($y, $years, true)) {
                $years[] = $y;
            }
        }
        rsort($years);
        return $years;
    }

    public function findActiveByNoInvoice($noInvoice)
    {
        return $this->db->from('piutang_macet')
            ->where('status', 1)
            ->where('LOWER(TRIM(no_invoice)) =', strtolower(trim((string) $noInvoice)))
            ->limit(1)
            ->get()->row();
    }

    public function findOrCreateCustomerByName($name)
    {
        $clean = trim(preg_replace('/\s+/', ' ', (string) $name));
        if ($clean === '') {
            return 0;
        }
        $row = $this->db->select('id_customer')
            ->from('customer')
            ->where('status', 1)
            ->where('LOWER(TRIM(nama_customer)) =', strtolower($clean))
            ->limit(1)
            ->get()->row();
        if ($row) {
            return (int) $row->id_customer;
        }
        $likeRow = $this->db->select('id_customer')
            ->from('customer')
            ->where('status', 1)
            ->like('nama_customer', $clean, 'both')
            ->limit(1)
            ->get()->row();
        if ($likeRow) {
            return (int) $likeRow->id_customer;
        }
        $this->db->insert('customer', [
            'nama_customer'   => $clean,
            'alamat_customer' => '-',
            'contact'         => '-',
            'status'          => 1,
        ]);
        return (int) $this->db->insert_id();
    }

    public function findMarketingByName($name, $fallbackId)
    {
        $clean = trim(preg_replace('/\s+/', ' ', (string) $name));
        if ($clean === '' || strtoupper($clean) === 'KANTOR' || strtoupper($clean) === 'OFFICE') {
            return ['id' => (int) $fallbackId, 'matched' => false];
        }
        $row = $this->db->select('pengguna_id')
            ->from('pengguna')
            ->where('status', 1)
            ->like('nama', $clean, 'both')
            ->order_by('pengguna_id', 'ASC')
            ->limit(1)
            ->get()->row();
        if ($row) {
            return ['id' => (int) $row->pengguna_id, 'matched' => true];
        }
        return ['id' => (int) $fallbackId, 'matched' => false];
    }

    public static function computeSummaryPercentages(array $summary)
    {
        $aktifCount   = (int) ($summary['total_piutang_count'] ?? 0);
        $aktifNominal = (float) ($summary['total_piutang_nominal'] ?? 0);
        $penjAktif    = (float) ($summary['total_penjualan_aktif'] ?? 0);
        $bayarTotal   = (float) ($summary['total_pembayaran_diterima'] ?? 0);
        $macetCount   = (int) ($summary['total_macet_count'] ?? 0);
        $macetNominal = (float) ($summary['total_macet_nominal'] ?? 0);
        $kritisCount  = (int) ($summary['kritis_90_count'] ?? 0);
        $kritisNom    = (float) ($summary['kritis_90_nominal'] ?? 0);

        $summary['pembayaran_pct']        = $penjAktif > 0 ? round(($bayarTotal / $penjAktif) * 100, 1) : 0.0;
        $summary['macet_penjualan_pct']   = $penjAktif > 0 ? round(($macetNominal / $penjAktif) * 100, 1) : 0.0;
        $summary['macet_pct']             = $aktifCount > 0 ? round(($macetCount / $aktifCount) * 100, 1) : 0.0;
        $summary['kritis_90_pct']         = $aktifCount > 0 ? round(($kritisCount / $aktifCount) * 100, 1) : 0.0;
        $summary['macet_nominal_pct']     = $aktifNominal > 0 ? round(($macetNominal / $aktifNominal) * 100, 1) : 0.0;
        $summary['belum_jt_nominal_pct']  = $aktifNominal > 0 ? round(max(0.0, 100.0 - $summary['macet_nominal_pct']), 1) : 0.0;
        $summary['kritis_90_nominal_pct'] = $aktifNominal > 0 ? round(($kritisNom / $aktifNominal) * 100, 1) : 0.0;
        return $summary;
    }

    private function _emptySummary()
    {
        return [
            'total_penjualan_aktif'     => 0.0,
            'total_dp_diterima'         => 0.0,
            'total_cicilan_diterima'    => 0.0,
            'total_pembayaran_diterima' => 0.0,
            'total_macet_count'         => 0,
            'total_macet_nominal'       => 0.0,
            'kritis_90_count'           => 0,
            'kritis_90_nominal'         => 0.0,
            'pending_acc_count'         => 0,
            'total_piutang_count'       => 0,
            'total_piutang_nominal'     => 0.0,
            'lunas_count'               => 0,
            'pembayaran_pct'            => 0.0,
            'macet_penjualan_pct'       => 0.0,
            'macet_pct'                 => 0.0,
            'kritis_90_pct'             => 0.0,
            'macet_nominal_pct'         => 0.0,
            'belum_jt_nominal_pct'      => 0.0,
            'kritis_90_nominal_pct'     => 0.0,
        ];
    }
}
