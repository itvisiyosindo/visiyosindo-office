<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_piutang_macet
 * Tracking piutang macet berbasis data invoice & customer di sistem Office.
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

        if (!$this->_tableExists('piutang_macet_bukti')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `piutang_macet_bukti` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_invoice` INT(11) NOT NULL,
                `id_customer` INT(11) NOT NULL,
                `tgl_bayar` DATE NOT NULL,
                `nominal_bayar` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `file_bukti` VARCHAR(255) NOT NULL,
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
                KEY `idx_pmb_invoice` (`id_invoice`, `status_acc`),
                KEY `idx_pmb_customer` (`id_customer`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        if (!$this->_tableExists('piutang_macet_keterangan')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `piutang_macet_keterangan` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_invoice` INT(11) NOT NULL,
                `id_customer` INT(11) NOT NULL,
                `pernyataan_customer` TEXT NOT NULL,
                `tgl_janji_bayar` DATE NULL DEFAULT NULL,
                `created_by` INT(11) NOT NULL,
                `created_by_name` VARCHAR(150) NOT NULL,
                `created_by_role` VARCHAR(30) NOT NULL,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_pmk_invoice` (`id_invoice`),
                KEY `idx_pmk_customer` (`id_customer`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        if (!$this->_tableExists('piutang_macet_notif_log')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `piutang_macet_notif_log` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_invoice` INT(11) NOT NULL,
                `recipient_id` INT(11) NOT NULL,
                `recipient_name` VARCHAR(150) NOT NULL,
                `recipient_phone` VARCHAR(40) NULL DEFAULT NULL,
                `notif_date` DATE NOT NULL,
                `trigger_type` ENUM('CRON','MANUAL') NOT NULL DEFAULT 'CRON',
                `overdue_days` INT(11) NOT NULL DEFAULT 0,
                `status_kirim` VARCHAR(20) NOT NULL DEFAULT 'SENT',
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_pmn_lookup` (`id_invoice`, `recipient_id`, `notif_date`),
                KEY `idx_pmn_date` (`notif_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        $this->db->db_debug = $origDebug;
        self::$tablesChecked = true;
        return true;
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
     * Tentukan tanggal jatuh tempo seharusnya:
     * 1. Pakai tgl_jatuh_tempo dari invoice jika valid.
     * 2. Fallback: tgl_invoice + jumlah hari dari syarat_pembayaran / termin_hari customer / default 30 hari.
     */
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

    /**
     * Hitung sisa piutang IDR dari baris invoice (kompatibel Accounting & Legacy Inventory).
     */
    public static function resolveSisaPiutangIdr($row)
    {
        $kurs = (isset($row->kurs) && (float) $row->kurs > 0) ? (float) $row->kurs : 1.0;
        $grandDec = isset($row->grand_total_dec) ? (float) $row->grand_total_dec : 0.0;
        if ($grandDec > 0) {
            $sisa = isset($row->sisa_piutang_dec) ? (float) $row->sisa_piutang_dec : 0.0;
            return round(max(0.0, $sisa) * $kurs, 2);
        }
        // Fallback invoice legacy (sebelum sinkronisasi accounting)
        $legacyTotal = self::parseNominal($row->total_keseluruhan ?? 0);
        if ($legacyTotal <= 0) {
            $legacyTotal = self::parseNominal($row->total ?? 0) + self::parseNominal($row->ongkir ?? 0);
        }
        return round(max(0.0, $legacyTotal), 2);
    }

    /**
     * Tentukan status ACC awal saat bukti pembayaran di-upload.
     * Bukti dari Tim Accounting (atau Admin) langsung APPROVED; dari Marketing/CRO/Legal menjadi PENDING.
     */
    public static function initialApprovalStatus($uploaderRole)
    {
        $role = strtoupper(trim((string) $uploaderRole));
        return in_array($role, ['ACCOUNTING', 'ADMIN'], true) ? 'APPROVED' : 'PENDING';
    }

    /**
     * Susun pesan WA + Inbox Office notifikasi piutang jatuh tempo untuk CRO.
     */
    public static function buildCroNotifMessage($recipientName, array $items, $officeUrl = 'https://office.visiyosindo.id/piutang_macet')
    {
        $count = count($items);
        $totalNominal = 0.0;
        foreach ($items as $it) {
            $totalNominal += (float) ($it->sisa_piutang_idr ?? 0);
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
            $lines[] = ($idx + 1) . '. *' . ($it->nama_customer ?: '-') . '* (' . ($it->no_invoice ?: '-') . ')';
            $lines[] = '   Jadwal: ' . $jt . ' | ' . $status . ' | Sisa: Rp ' . number_format((float) ($it->sisa_piutang_idr ?? 0), 0, ',', '.');
        }
        if ($count > $maxShow) {
            $lines[] = '... dan ' . ($count - $maxShow) . ' invoice lainnya.';
        }

        $lines[] = '';
        $lines[] = 'Mohon follow-up dan update pernyataan customer di:';
        $lines[] = $officeUrl;

        return implode("\n", $lines);
    }

    /* =========================================================================
       DATA QUERIES
       ========================================================================= */

    public function getPiutangList($filters = [])
    {
        $today = date('Y-m-d');
        $todayTs = strtotime($today);

        $hasAccCols = $this->_colExists('invoice', 'tgl_jatuh_tempo')
            && $this->_colExists('invoice', 'sisa_piutang_dec')
            && $this->_colExists('invoice', 'status_bayar')
            && $this->_colExists('invoice', 'status_posting');
        $hasCustTermin = $this->_colExists('customer', 'termin_hari');

        $select = [
            'i.id_invoice',
            'i.no_invoice',
            'i.tgl_invoice',
            'i.no_po',
            'i.id_customer',
            'i.id_marketing',
            'i.total',
            'i.ongkir',
            'i.total_keseluruhan',
            'c.nama_customer',
            'c.contact AS contact_customer',
            'p.nama AS nama_marketing',
            'sp.nama_syarat_pembayaran',
        ];
        if ($hasAccCols) {
            $select[] = 'i.tgl_jatuh_tempo';
            $select[] = 'i.currency_code';
            $select[] = 'i.kurs';
            $select[] = 'i.grand_total_dec';
            $select[] = 'i.piutang_tagih_dec';
            $select[] = 'i.total_terbayar_dec';
            $select[] = 'i.sisa_piutang_dec';
            $select[] = 'i.status_posting';
            $select[] = 'i.status_bayar';
        }
        if ($hasCustTermin) {
            $select[] = 'c.termin_hari';
        }

        $this->db->select(implode(', ', $select), false)
            ->from('invoice i')
            ->join('customer c', 'c.id_customer = i.id_customer', 'left')
            ->join('pengguna p', 'p.pengguna_id = i.id_marketing', 'left')
            ->join('syarat_pembayaran sp', 'sp.id_syarat_pembayaran = i.id_syarat_pembayaran', 'left')
            ->where('i.status', 1);

        if ($hasAccCols) {
            $this->db->where("(i.status_posting IS NULL OR i.status_posting != 'VOID')", null, false);
            $this->db->where("(i.status_bayar IS NULL OR i.status_bayar != 'PAID')", null, false);
        }

        if (!empty($filters['id_customer'])) {
            $this->db->where('i.id_customer', (int) $filters['id_customer']);
        }
        if (!empty($filters['id_marketing'])) {
            $this->db->where('i.id_marketing', (int) $filters['id_marketing']);
        }

        $invoices = $this->db->order_by('i.tgl_invoice', 'ASC')->get()->result();
        if (empty($invoices)) {
            return ['rows' => [], 'summary' => $this->_emptySummary()];
        }

        $invIds = array_map(function ($r) { return (int) $r->id_invoice; }, $invoices);

        // Ringkasan bukti bayar per invoice
        $buktiMap = [];
        $buktiRows = $this->db->select('id, id_invoice, file_bukti, file_nama_asli, tgl_bayar, nominal_bayar, status_acc, uploaded_by_name, uploaded_by_role, acc_by_name, acc_at, created_at')
            ->from('piutang_macet_bukti')
            ->where_in('id_invoice', $invIds)
            ->order_by('id', 'DESC')
            ->get()->result();
        foreach ($buktiRows as $b) {
            $iid = (int) $b->id_invoice;
            if (!isset($buktiMap[$iid])) {
                $buktiMap[$iid] = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'latest' => $b];
            }
            $buktiMap[$iid]['total']++;
            if ($b->status_acc === 'PENDING') {
                $buktiMap[$iid]['pending']++;
            } elseif ($b->status_acc === 'APPROVED') {
                $buktiMap[$iid]['approved']++;
            } elseif ($b->status_acc === 'REJECTED') {
                $buktiMap[$iid]['rejected']++;
            }
        }

        // Keterangan terbaru & jumlah per invoice
        $ketMap = [];
        $ketRows = $this->db->select('id, id_invoice, pernyataan_customer, tgl_janji_bayar, created_by_name, created_by_role, created_at')
            ->from('piutang_macet_keterangan')
            ->where_in('id_invoice', $invIds)
            ->order_by('id', 'DESC')
            ->get()->result();
        foreach ($ketRows as $k) {
            $iid = (int) $k->id_invoice;
            if (!isset($ketMap[$iid])) {
                $ketMap[$iid] = ['total' => 0, 'latest' => $k];
            }
            $ketMap[$iid]['total']++;
        }

        $mode = !empty($filters['mode']) ? (string) $filters['mode'] : 'macet';
        $search = strtolower(trim((string) ($filters['search'] ?? '')));

        $summary = $this->_emptySummary();
        $out = [];

        foreach ($invoices as $inv) {
            $sisaIdr = self::resolveSisaPiutangIdr($inv);
            if ($sisaIdr <= 0.01) {
                continue;
            }

            $dueDate = self::resolveDueDate(
                $inv->tgl_jatuh_tempo ?? null,
                $inv->tgl_invoice ?? null,
                $inv->nama_syarat_pembayaran ?? '',
                $inv->termin_hari ?? 0
            );
            $overdueDays = $dueDate ? (int) floor(($todayTs - strtotime($dueDate)) / 86400) : 0;

            $iid = (int) $inv->id_invoice;
            $bInfo = $buktiMap[$iid] ?? ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'latest' => null];
            $kInfo = $ketMap[$iid] ?? ['total' => 0, 'latest' => null];

            // Hitung ringkasan global sebelum filter tampilan
            if ($overdueDays > 0) {
                $summary['total_macet_count']++;
                $summary['total_macet_nominal'] = round($summary['total_macet_nominal'] + $sisaIdr, 2);
                if ($overdueDays > 90) {
                    $summary['kritis_90_count']++;
                }
            }
            if ($bInfo['pending'] > 0) {
                $summary['pending_acc_count'] += $bInfo['pending'];
            }
            $summary['total_piutang_count']++;

            // Filter mode
            if ($mode === 'macet' && $overdueDays <= 0) {
                continue;
            } elseif ($mode === 'macet_30' && $overdueDays <= 30) {
                continue;
            } elseif ($mode === 'macet_60' && $overdueDays <= 60) {
                continue;
            } elseif ($mode === 'macet_90' && $overdueDays <= 90) {
                continue;
            } elseif ($mode === 'menunggu_acc' && $bInfo['pending'] <= 0) {
                continue;
            }

            if ($search !== '') {
                $haystack = strtolower(
                    ($inv->no_invoice ?? '') . ' ' .
                    ($inv->nama_customer ?? '') . ' ' .
                    ($inv->nama_marketing ?? '') . ' ' .
                    ($inv->no_po ?? '')
                );
                if (strpos($haystack, $search) === false) {
                    continue;
                }
            }

            $out[] = (object) [
                'id_invoice'              => $iid,
                'no_invoice'              => $inv->no_invoice,
                'tgl_invoice'             => $inv->tgl_invoice,
                'no_po'                   => $inv->no_po,
                'id_customer'             => (int) $inv->id_customer,
                'nama_customer'           => $inv->nama_customer ?: '-',
                'contact_customer'        => $inv->contact_customer ?: '',
                'nama_marketing'          => $inv->nama_marketing ?: '-',
                'nama_syarat_pembayaran'  => $inv->nama_syarat_pembayaran ?: '-',
                'jadwal_bayar'            => $dueDate,
                'overdue_days'            => $overdueDays,
                'sisa_piutang_idr'        => $sisaIdr,
                'status_bayar'            => $inv->status_bayar ?? 'UNPAID',
                'bukti_total'             => $bInfo['total'],
                'bukti_pending'           => $bInfo['pending'],
                'bukti_approved'          => $bInfo['approved'],
                'bukti_latest'            => $bInfo['latest'],
                'keterangan_total'        => $kInfo['total'],
                'keterangan_latest'       => $kInfo['latest'],
            ];
        }

        // Urutkan paling lama menunggak di atas
        usort($out, function ($a, $b) {
            return $b->overdue_days <=> $a->overdue_days;
        });

        return ['rows' => $out, 'summary' => $summary];
    }

    public function getInvoiceSummary($idInvoice)
    {
        $hasAccCols = $this->_colExists('invoice', 'tgl_jatuh_tempo')
            && $this->_colExists('invoice', 'sisa_piutang_dec');
        $hasCustTermin = $this->_colExists('customer', 'termin_hari');

        $select = [
            'i.id_invoice', 'i.no_invoice', 'i.tgl_invoice', 'i.no_po',
            'i.id_customer', 'i.id_marketing', 'i.total', 'i.ongkir', 'i.total_keseluruhan',
            'c.nama_customer', 'c.contact AS contact_customer', 'c.alamat_customer',
            'p.nama AS nama_marketing', 'sp.nama_syarat_pembayaran',
        ];
        if ($hasAccCols) {
            $select[] = 'i.tgl_jatuh_tempo';
            $select[] = 'i.currency_code';
            $select[] = 'i.kurs';
            $select[] = 'i.grand_total_dec';
            $select[] = 'i.total_terbayar_dec';
            $select[] = 'i.sisa_piutang_dec';
            $select[] = 'i.status_bayar';
        }
        if ($hasCustTermin) {
            $select[] = 'c.termin_hari';
        }

        $row = $this->db->select(implode(', ', $select), false)
            ->from('invoice i')
            ->join('customer c', 'c.id_customer = i.id_customer', 'left')
            ->join('pengguna p', 'p.pengguna_id = i.id_marketing', 'left')
            ->join('syarat_pembayaran sp', 'sp.id_syarat_pembayaran = i.id_syarat_pembayaran', 'left')
            ->where('i.id_invoice', (int) $idInvoice)
            ->where('i.status', 1)
            ->limit(1)
            ->get()->row();

        if (!$row) {
            return null;
        }
        $dueDate = self::resolveDueDate(
            $row->tgl_jatuh_tempo ?? null,
            $row->tgl_invoice ?? null,
            $row->nama_syarat_pembayaran ?? '',
            $row->termin_hari ?? 0
        );
        $row->jadwal_bayar = $dueDate;
        $row->overdue_days = $dueDate ? (int) floor((strtotime(date('Y-m-d')) - strtotime($dueDate)) / 86400) : 0;
        $row->sisa_piutang_idr = self::resolveSisaPiutangIdr($row);
        return $row;
    }

    public function getBuktiByInvoice($idInvoice)
    {
        return $this->db->from('piutang_macet_bukti')
            ->where('id_invoice', (int) $idInvoice)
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

    public function getKeteranganByInvoice($idInvoice)
    {
        return $this->db->from('piutang_macet_keterangan')
            ->where('id_invoice', (int) $idInvoice)
            ->order_by('id', 'DESC')
            ->get()->result();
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

    /**
     * Ambil daftar penerima aktif dengan peran CRO.
     */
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
     * Ambil daftar piutang belum lunas yang sudah/sedang jatuh tempo (overdue_days >= 0).
     */
    public function getDueInvoicesForNotif($idInvoice = 0)
    {
        $all = $this->getPiutangList(['mode' => 'semua_piutang']);
        $due = [];
        foreach ($all['rows'] as $r) {
            if ((int) $idInvoice > 0 && (int) $r->id_invoice !== (int) $idInvoice) {
                continue;
            }
            if ((int) $r->overdue_days >= 0) {
                $due[] = $r;
            }
        }
        return $due;
    }

    public function wasNotifiedToday($idInvoice, $recipientId, $date = null)
    {
        $notifDate = $date ?: date('Y-m-d');
        $cnt = $this->db->from('piutang_macet_notif_log')
            ->where('id_invoice', (int) $idInvoice)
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

    private function _emptySummary()
    {
        return [
            'total_macet_count'   => 0,
            'total_macet_nominal' => 0.0,
            'kritis_90_count'     => 0,
            'pending_acc_count'   => 0,
            'total_piutang_count' => 0,
        ];
    }
}
