<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_spp_sgm extends CI_Model
{
    const TABLE        = 'spp_sgm';
    const DETAIL_TABLE = 'spp_sgm_detail';

    const STATUS_MENUNGGU_ACCOUNTING = 'menunggu_accounting';
    const STATUS_MENUNGGU_DIREKTUR   = 'menunggu_direktur';
    const STATUS_DISETUJUI           = 'disetujui';
    const STATUS_DITOLAK             = 'ditolak';

    const ALLOWED_STATUS = [
        self::STATUS_MENUNGGU_ACCOUNTING,
        self::STATUS_MENUNGGU_DIREKTUR,
        self::STATUS_DISETUJUI,
        self::STATUS_DITOLAK,
    ];

    const ACCOUNTING_USER_ID = 23; // Meilina Safitri
    const DIREKTUR_USER_ID   = 54; // Bob Ariyos

    private static $ensured = false;

    public function ensureTable()
    {
        if (self::$ensured) {
            return true;
        }
        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        if (!$this->db->table_exists(self::TABLE)) {
            $sqlHeader = "CREATE TABLE IF NOT EXISTS `" . self::TABLE . "` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `no_spp` VARCHAR(50) NOT NULL,
                `tanggal_pembayaran` DATE NOT NULL,
                `keterangan` TEXT NOT NULL,
                `total_nominal` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `terbilang` TEXT NOT NULL,
                `nama_bank` VARCHAR(100) NOT NULL,
                `no_rekening` VARCHAR(100) NOT NULL,
                `atas_nama` VARCHAR(150) NOT NULL,
                `lokasi_pengajuan` VARCHAR(100) NOT NULL DEFAULT 'Yogyakarta',
                `tanggal_pengajuan` DATE NOT NULL,
                `lampiran_file` VARCHAR(255) DEFAULT NULL,
                `lampiran_nama` VARCHAR(255) DEFAULT NULL,
                `lampiran_link` TEXT DEFAULT NULL,
                `status` ENUM('menunggu_accounting','menunggu_direktur','disetujui','ditolak') NOT NULL DEFAULT 'menunggu_accounting',
                `ttd_accounting` TINYINT(1) NOT NULL DEFAULT 0,
                `accounting_by` INT(11) DEFAULT NULL,
                `accounting_by_name` VARCHAR(150) DEFAULT NULL,
                `accounting_at` DATETIME DEFAULT NULL,
                `catatan_accounting` TEXT DEFAULT NULL,
                `ttd_direktur` TINYINT(1) NOT NULL DEFAULT 0,
                `direktur_by` INT(11) DEFAULT NULL,
                `direktur_by_name` VARCHAR(150) DEFAULT NULL,
                `direktur_at` DATETIME DEFAULT NULL,
                `catatan_direktur` TEXT DEFAULT NULL,
                `alasan_penolakan` TEXT DEFAULT NULL,
                `rejected_stage` ENUM('accounting','direktur') DEFAULT NULL,
                `rejected_by` INT(11) DEFAULT NULL,
                `rejected_by_name` VARCHAR(150) DEFAULT NULL,
                `rejected_at` DATETIME DEFAULT NULL,
                `revisi_ke` INT(11) NOT NULL DEFAULT 0,
                `riwayat_json` LONGTEXT DEFAULT NULL,
                `created_by` INT(11) NOT NULL DEFAULT 0,
                `created_by_nama` VARCHAR(150) DEFAULT NULL,
                `created_by_jabatan` VARCHAR(150) DEFAULT NULL,
                `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_spp_sgm_no` (`no_spp`),
                KEY `idx_spp_sgm_status` (`is_deleted`, `status`),
                KEY `idx_spp_sgm_created_by` (`created_by`),
                KEY `idx_spp_sgm_tgl_pengajuan` (`tanggal_pengajuan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
            @$this->db->query($sqlHeader);
        }

        if (!$this->db->table_exists(self::DETAIL_TABLE)) {
            $sqlDetail = "CREATE TABLE IF NOT EXISTS `" . self::DETAIL_TABLE . "` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_spp_sgm` INT(11) NOT NULL,
                `tanggal_pembayaran` DATE DEFAULT NULL,
                `keterangan` TEXT NOT NULL,
                `nominal` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `urutan` INT(11) NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`),
                KEY `idx_spp_sgm_detail_parent` (`id_spp_sgm`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
            @$this->db->query($sqlDetail);
        }

        $ok = $this->db->table_exists(self::TABLE) && $this->db->table_exists(self::DETAIL_TABLE);
        $this->db->db_debug = $origDebug;
        if ($ok) {
            self::$ensured = true;
        }
        return $ok;
    }

    // =========================================================================
    // PURE HELPERS & DOMAIN RULES
    // =========================================================================

    public static function romanMonth($monthInt)
    {
        $map = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $m = (int) $monthInt;
        return isset($map[$m]) ? $map[$m] : 'I';
    }

    public static function formatNoSpp($urut, $tanggalPengajuan = null)
    {
        $ts = $tanggalPengajuan ? strtotime((string) $tanggalPengajuan) : time();
        if (!$ts) {
            $ts = time();
        }
        $seq   = max(1, (int) $urut);
        $num   = str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        $roman = self::romanMonth((int) date('n', $ts));
        $year  = date('Y', $ts);
        return "{$num}/SPP/SGM/{$roman}/{$year}";
    }

    /**
     * Parse input nominal Rupiah (mis. "Rp 205.350", "205.350", "205350", "205.350,50") menjadi float >= 0.
     */
    public static function parseNominal($raw)
    {
        if (is_int($raw) || is_float($raw)) {
            $val = (float) $raw;
            return $val > 0 ? round($val, 2) : 0.0;
        }
        $str = trim((string) $raw);
        if ($str === '') {
            return 0.0;
        }
        // Tolak tanda minus sejak awal
        if (strpos($str, '-') !== false) {
            return 0.0;
        }
        $clean = preg_replace('/[^0-9,\.]/', '', $str);
        if ($clean === '') {
            return 0.0;
        }
        if (strpos($clean, ',') !== false && strpos($clean, '.') !== false) {
            // Format Indonesia: 1.250.000,50 -> hapus titik ribuan, koma jadi desimal
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                // Format US: 1,250,000.50
                $clean = str_replace(',', '', $clean);
            }
        } elseif (strpos($clean, ',') !== false) {
            $parts = explode(',', $clean);
            if (count($parts) === 2 && strlen($parts[1]) <= 2) {
                $clean = $parts[0] . '.' . $parts[1];
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif (strpos($clean, '.') !== false) {
            $parts = explode('.', $clean);
            // Jika lebih dari satu titik atau bagian terakhir 3 digit -> pemisah ribuan (205.350)
            if (count($parts) > 2 || strlen(end($parts)) === 3) {
                $clean = str_replace('.', '', $clean);
            }
        }
        $val = (float) $clean;
        return $val > 0 ? round($val, 2) : 0.0;
    }

    public static function formatRupiah($amount)
    {
        $val = (float) $amount;
        if (abs($val - round($val)) > 0.001) {
            return 'Rp' . number_format($val, 2, ',', '.');
        }
        return 'Rp' . number_format($val, 0, ',', '.');
    }

    public static function clipText($str, $max, $suffix = '')
    {
        $s = (string) $str;
        if (function_exists('mb_strimwidth') && $suffix !== '') {
            return mb_strimwidth($s, 0, $max, $suffix, 'UTF-8');
        }
        if (function_exists('mb_substr')) {
            return mb_substr($s, 0, $max, 'UTF-8');
        }
        if (strlen($s) <= $max) {
            return $s;
        }
        return $suffix !== '' ? substr($s, 0, max(0, $max - strlen($suffix))) . $suffix : substr($s, 0, $max);
    }

    private static function penyebutInt($n)
    {
        $n = (int) $n;
        $kata = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        if ($n < 12) {
            return $kata[$n];
        }
        if ($n < 20) {
            return $kata[$n - 10] . ' belas';
        }
        if ($n < 100) {
            return trim(self::penyebutInt(intdiv($n, 10)) . ' puluh ' . self::penyebutInt($n % 10));
        }
        if ($n < 200) {
            return trim('seratus ' . self::penyebutInt($n - 100));
        }
        if ($n < 1000) {
            return trim(self::penyebutInt(intdiv($n, 100)) . ' ratus ' . self::penyebutInt($n % 100));
        }
        if ($n < 2000) {
            return trim('seribu ' . self::penyebutInt($n - 1000));
        }
        if ($n < 1000000) {
            return trim(self::penyebutInt(intdiv($n, 1000)) . ' ribu ' . self::penyebutInt($n % 1000));
        }
        if ($n < 1000000000) {
            return trim(self::penyebutInt(intdiv($n, 1000000)) . ' juta ' . self::penyebutInt($n % 1000000));
        }
        if ($n < 1000000000000) {
            return trim(self::penyebutInt(intdiv($n, 1000000000)) . ' miliar ' . self::penyebutInt($n % 1000000000));
        }
        if ($n < 1000000000000000) {
            return trim(self::penyebutInt(intdiv($n, 1000000000000)) . ' triliun ' . self::penyebutInt($n % 1000000000000));
        }
        return (string) $n;
    }

    /**
     * Format angka menjadi kalimat terbilang Rupiah (sentence-case sesuai format SPP SGM).
     * Contoh: 205350 -> "Dua ratus lima ribu tiga ratus lima puluh rupiah"
     */
    public static function terbilangRupiah($amount)
    {
        $val = round(abs((float) $amount), 2);
        $whole = (int) floor($val);
        $cents = (int) round(($val - $whole) * 100);
        if ($cents === 100) {
            $whole++;
            $cents = 0;
        }
        $words = ($whole === 0) ? 'nol' : self::penyebutInt($whole);
        $text = ucfirst(preg_replace('/\s+/', ' ', trim($words))) . ' rupiah';
        if ($cents > 0) {
            $text .= ' ' . preg_replace('/\s+/', ' ', trim(self::penyebutInt($cents))) . ' sen';
        }
        return $text;
    }

    /**
     * Validasi dan normalisasi URL lampiran (hanya izinkan http/https).
     * Mengembalikan '' jika kosong, null jika tidak valid.
     */
    public static function normalizeAttachmentUrl($raw)
    {
        $url = trim((string) $raw);
        if ($url === '') {
            return '';
        }
        if (preg_match('/^(drive|docs|sheets|slides)\.google\.com\//i', $url)) {
            $url = 'https://' . $url;
        }
        if (!preg_match('/^https?:\/\/\S+$/i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        return $url;
    }

    /**
     * Validasi baris rincian SPP SGM.
     * Mengembalikan ['items' => [...], 'total' => float, 'primary_date' => string, 'summary' => string, 'error' => string|null].
     */
    public static function validateItems($dates, $descriptions, $nominals, $fallbackDate)
    {
        $dates        = is_array($dates) ? array_values($dates) : [];
        $descriptions = is_array($descriptions) ? array_values($descriptions) : [];
        $nominals     = is_array($nominals) ? array_values($nominals) : [];

        $count = max(count($descriptions), count($nominals));
        $items = [];
        $total = 0.0;
        $primaryDate = $fallbackDate;

        for ($i = 0; $i < $count; $i++) {
            $ket = trim((string) ($descriptions[$i] ?? ''));
            $nom = self::parseNominal($nominals[$i] ?? 0);
            $tgl = trim((string) ($dates[$i] ?? ''));

            if ($ket === '' && $nom <= 0) {
                continue;
            }
            if ($ket === '') {
                return ['items' => [], 'total' => 0.0, 'primary_date' => $primaryDate, 'summary' => '', 'error' => 'Keterangan pada setiap baris nominal wajib diisi.'];
            }
            if ($nom <= 0) {
                return ['items' => [], 'total' => 0.0, 'primary_date' => $primaryDate, 'summary' => '', 'error' => 'Nominal pembayaran harus lebih besar dari 0.'];
            }

            $itemDate = ($tgl !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) ? $tgl : ($i === 0 ? $fallbackDate : null);
            if ($i === 0 && $itemDate) {
                $primaryDate = $itemDate;
            }

            $items[] = [
                'tanggal_pembayaran' => $itemDate,
                'keterangan'         => $ket,
                'nominal'            => $nom,
                'urutan'             => count($items) + 1,
            ];
            $total += $nom;
        }

        if (empty($items)) {
            return ['items' => [], 'total' => 0.0, 'primary_date' => $primaryDate, 'summary' => '', 'error' => 'Minimal harus ada 1 rincian pembayaran dengan keterangan dan nominal yang valid.'];
        }

        $summaryParts = [];
        foreach ($items as $it) {
            $firstLine = trim(strtok($it['keterangan'], "\r\n"));
            if ($firstLine !== '') {
                $summaryParts[] = $firstLine;
            }
        }
        $summary = implode(' | ', $summaryParts);

        return [
            'items'        => $items,
            'total'        => round($total, 2),
            'primary_date' => $primaryDate,
            'summary'      => $summary,
            'error'        => null,
        ];
    }

    /**
     * Cek transisi approval berjenjang:
     * 1) menunggu_accounting -> disetujui Accounting (Meilina) -> menunggu_direktur
     * 2) menunggu_direktur   -> disetujui Direktur (Bob)       -> disetujui
     */
    public static function canApprove($status, array $roles)
    {
        $isAdmin      = !empty($roles['is_admin']);
        $isAccounting = !empty($roles['is_accounting']);
        $isDirektur   = !empty($roles['is_direktur']);

        if ($status === self::STATUS_MENUNGGU_ACCOUNTING) {
            if ($isAccounting || $isAdmin) {
                return [
                    'allowed'     => true,
                    'stage'       => 'accounting',
                    'next_status' => self::STATUS_MENUNGGU_DIREKTUR,
                    'reason'      => '',
                ];
            }
            return [
                'allowed'     => false,
                'stage'       => null,
                'next_status' => null,
                'reason'      => 'Tahap ini hanya dapat diverifikasi dan disetujui oleh Accounting (Meilina Safitri).',
            ];
        }

        if ($status === self::STATUS_MENUNGGU_DIREKTUR) {
            if ($isDirektur || $isAdmin) {
                return [
                    'allowed'     => true,
                    'stage'       => 'direktur',
                    'next_status' => self::STATUS_DISETUJUI,
                    'reason'      => '',
                ];
            }
            return [
                'allowed'     => false,
                'stage'       => null,
                'next_status' => null,
                'reason'      => 'Tahap ini hanya dapat disetujui oleh Direktur (Bob Ariyos).',
            ];
        }

        return [
            'allowed'     => false,
            'stage'       => null,
            'next_status' => null,
            'reason'      => 'Pengajuan SPP ini tidak sedang menunggu persetujuan.',
        ];
    }

    public static function canReject($status, array $roles)
    {
        $check = self::canApprove($status, $roles);
        if (!$check['allowed']) {
            return $check;
        }
        $check['next_status'] = self::STATUS_DITOLAK;
        return $check;
    }

    public static function canRevise($status, $createdBy, $currentUid, $isAdmin = false)
    {
        if (!in_array($status, [self::STATUS_DITOLAK, self::STATUS_MENUNGGU_ACCOUNTING], true)) {
            return false;
        }
        return $isAdmin || ((int) $createdBy > 0 && (int) $createdBy === (int) $currentUid);
    }

    public static function statusMeta($status)
    {
        switch ($status) {
            case self::STATUS_MENUNGGU_ACCOUNTING:
                return ['label' => 'Menunggu Accounting', 'badge' => 'badge-warning', 'color' => '#d97706', 'bg' => '#fef3c7'];
            case self::STATUS_MENUNGGU_DIREKTUR:
                return ['label' => 'Menunggu Direktur', 'badge' => 'badge-info', 'color' => '#0284c7', 'bg' => '#e0f2fe'];
            case self::STATUS_DISETUJUI:
                return ['label' => 'Disetujui', 'badge' => 'badge-success', 'color' => '#15803d', 'bg' => '#dcfce7'];
            case self::STATUS_DITOLAK:
                return ['label' => 'Ditolak (Dikembalikan)', 'badge' => 'badge-danger', 'color' => '#b91c1c', 'bg' => '#fee2e2'];
            default:
                return ['label' => ucfirst((string) $status), 'badge' => 'badge-secondary', 'color' => '#475569', 'bg' => '#f1f5f9'];
        }
    }

    public static function appendRiwayat($existingJson, array $entry)
    {
        $list = [];
        if (is_string($existingJson) && trim($existingJson) !== '') {
            $decoded = json_decode($existingJson, true);
            if (is_array($decoded)) {
                $list = $decoded;
            }
        }
        $list[] = $entry;
        return json_encode($list, JSON_UNESCAPED_UNICODE);
    }

    // =========================================================================
    // DATABASE QUERIES
    // =========================================================================

    public function generateNoSpp($tanggalPengajuan = null, $offset = 0)
    {
        $this->ensureTable();
        $ts = $tanggalPengajuan ? strtotime((string) $tanggalPengajuan) : time();
        if (!$ts) {
            $ts = time();
        }
        $year = date('Y', $ts);

        $row = $this->db
            ->select("MAX(CAST(SUBSTRING_INDEX(no_spp, '/', 1) AS UNSIGNED)) AS max_urut", FALSE)
            ->from(self::TABLE)
            ->like('no_spp', '/' . $year, 'before')
            ->get()
            ->row();

        $maxUrut = ($row && !empty($row->max_urut)) ? (int) $row->max_urut : 0;
        return self::formatNoSpp($maxUrut + 1 + max(0, (int) $offset), date('Y-m-d', $ts));
    }

    public function getList($filters = [])
    {
        $this->ensureTable();

        $this->db
            ->select('s.*, COALESCE(NULLIF(s.created_by_nama, ""), p.nama) AS pengaju_nama, COALESCE(NULLIF(s.created_by_jabatan, ""), p.jabatan) AS pengaju_jabatan')
            ->from(self::TABLE . ' s')
            ->join('pengguna p', 'p.pengguna_id = s.created_by', 'left')
            ->where('s.is_deleted', 0);

        if (!empty($filters['only_user_id'])) {
            $this->db->where('s.created_by', (int) $filters['only_user_id']);
        }

        $status = isset($filters['status']) ? trim((string) $filters['status']) : '';
        if ($status !== '' && in_array($status, self::ALLOWED_STATUS, true)) {
            $this->db->where('s.status', $status);
        }

        $tahun = isset($filters['tahun']) ? (int) $filters['tahun'] : 0;
        if ($tahun > 2000) {
            $this->db->where('YEAR(s.tanggal_pengajuan)', $tahun);
        }

        $q = isset($filters['q']) ? trim((string) $filters['q']) : '';
        if ($q !== '') {
            $this->db->group_start()
                ->like('s.no_spp', $q)
                ->or_like('s.keterangan', $q)
                ->or_like('s.nama_bank', $q)
                ->or_like('s.atas_nama', $q)
                ->or_like('s.created_by_nama', $q)
                ->or_like('p.nama', $q)
                ->group_end();
        }

        return $this->db->order_by('s.id', 'DESC')->get()->result();
    }

    public function getStatusCounts($onlyUserId = 0, $tahun = 0)
    {
        $this->ensureTable();
        $counts = [
            'all'              => 0,
            'total_nominal'    => 0.0,
            'approved_nominal' => 0.0,
        ];
        foreach (self::ALLOWED_STATUS as $st) {
            $counts[$st] = 0;
        }
        $this->db->select('status, COUNT(*) AS total, COALESCE(SUM(total_nominal), 0) AS sum_nominal', FALSE)
            ->from(self::TABLE)
            ->where('is_deleted', 0);
        if ((int) $onlyUserId > 0) {
            $this->db->where('created_by', (int) $onlyUserId);
        }
        if ((int) $tahun > 2000) {
            $this->db->where('YEAR(tanggal_pengajuan)', (int) $tahun);
        }
        $rows = $this->db->group_by('status')->get()->result();
        foreach ((array) $rows as $r) {
            $st  = (string) $r->status;
            $c   = (int) $r->total;
            $sum = (float) ($r->sum_nominal ?? 0);
            if (isset($counts[$st])) {
                $counts[$st] = $c;
            }
            $counts['all'] += $c;
            $counts['total_nominal'] += $sum;
            if ($st === self::STATUS_DISETUJUI) {
                $counts['approved_nominal'] += $sum;
            }
        }
        return $counts;
    }

    public function getPendingCountForUser($isAccounting, $isDirektur, $isAdmin = false)
    {
        if (!$this->db->table_exists(self::TABLE)) {
            return 0;
        }
        $statuses = [];
        if ($isAdmin) {
            $statuses = [self::STATUS_MENUNGGU_ACCOUNTING, self::STATUS_MENUNGGU_DIREKTUR];
        } else {
            if ($isAccounting) {
                $statuses[] = self::STATUS_MENUNGGU_ACCOUNTING;
            }
            if ($isDirektur) {
                $statuses[] = self::STATUS_MENUNGGU_DIREKTUR;
            }
        }
        if (empty($statuses)) {
            return 0;
        }
        return (int) $this->db->from(self::TABLE)
            ->where('is_deleted', 0)
            ->where_in('status', $statuses)
            ->count_all_results();
    }

    public function getById($id)
    {
        $this->ensureTable();
        return $this->db
            ->select('s.*, COALESCE(NULLIF(s.created_by_nama, ""), p.nama) AS pengaju_nama, COALESCE(NULLIF(s.created_by_jabatan, ""), p.jabatan) AS pengaju_jabatan, p.no_hp AS pengaju_no_hp, p.email AS pengaju_email')
            ->from(self::TABLE . ' s')
            ->join('pengguna p', 'p.pengguna_id = s.created_by', 'left')
            ->where('s.id', (int) $id)
            ->where('s.is_deleted', 0)
            ->limit(1)
            ->get()
            ->row();
    }

    public function getItems($idSpp)
    {
        $this->ensureTable();
        return $this->db
            ->from(self::DETAIL_TABLE)
            ->where('id_spp_sgm', (int) $idSpp)
            ->order_by('urutan', 'ASC')
            ->order_by('id', 'ASC')
            ->get()
            ->result();
    }

    public function insertSpp(array $header, array $items)
    {
        $this->ensureTable();
        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        $newId = 0;
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->db->trans_begin();

            $header['no_spp'] = $this->generateNoSpp($header['tanggal_pengajuan'] ?? null, $attempt);
            $inserted = $this->db->insert(self::TABLE, $header);
            $err      = $this->db->error();

            if (!$inserted) {
                $this->db->trans_rollback();
                // Retry jika terjadi bentrok nomor unik (MySQL 1062) pada pengajuan bersamaan
                if (isset($err['code']) && (int) $err['code'] === 1062 && $attempt < 2) {
                    continue;
                }
                break;
            }

            $newId = (int) $this->db->insert_id();
            foreach ($items as $item) {
                $item['id_spp_sgm'] = $newId;
                $this->db->insert(self::DETAIL_TABLE, $item);
            }

            if ($this->db->trans_status() === FALSE || $newId <= 0) {
                $this->db->trans_rollback();
                $newId = 0;
                break;
            }

            $this->db->trans_commit();
            break;
        }

        $this->db->db_debug = $origDebug;
        return $newId;
    }

    public function updateSpp($id, array $header, $items = null, $expectedStatus = null)
    {
        $this->ensureTable();
        $id = (int) $id;
        $this->db->trans_begin();

        $this->db->where('id', $id)->where('is_deleted', 0);
        if ($expectedStatus !== null) {
            $this->db->where('status', $expectedStatus);
        }
        $this->db->update(self::TABLE, $header);
        if ($expectedStatus !== null && $this->db->affected_rows() <= 0) {
            $this->db->trans_rollback();
            return false;
        }

        if (is_array($items)) {
            $this->db->where('id_spp_sgm', $id)->delete(self::DETAIL_TABLE);
            foreach ($items as $item) {
                $item['id_spp_sgm'] = $id;
                $this->db->insert(self::DETAIL_TABLE, $item);
            }
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        }
        $this->db->trans_commit();
        return true;
    }

    public function softDelete($id)
    {
        $this->ensureTable();
        $this->db->where('id', (int) $id)->where('is_deleted', 0)->update(self::TABLE, [
            'is_deleted' => 1,
        ]);
        return $this->db->affected_rows() > 0;
    }

    public function findUserById($uid)
    {
        return $this->db
            ->select('pengguna_id, nama, short_name, jabatan, no_hp, email')
            ->from('pengguna')
            ->where('pengguna_id', (int) $uid)
            ->limit(1)
            ->get()
            ->row();
    }

    public function findApproverUser($stage)
    {
        $primaryId = ($stage === 'direktur') ? self::DIREKTUR_USER_ID : self::ACCOUNTING_USER_ID;
        $nameKey   = ($stage === 'direktur') ? 'Bob Ariyos' : 'Meilina Safitri';

        $row = $this->findUserById($primaryId);
        if ($row && !empty($row->no_hp)) {
            return $row;
        }
        $fallback = $this->db
            ->select('pengguna_id, nama, short_name, jabatan, no_hp, email')
            ->from('pengguna')
            ->like('nama', $nameKey)
            ->order_by('is_active', 'DESC')
            ->limit(1)
            ->get()
            ->row();
        return $fallback ?: $row;
    }
}
