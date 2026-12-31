<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_omset_marketing extends CI_Model
{
    private static $tableChecked = false;

    public const TYPE_OPTIONS = [
        'Personal Marketing',
        'Digital Marketing',
        'Leader',
        'Kantor / CRO',
        'Visilab',
        'After Sales',
        'Lainnya',
    ];

    public const KANTOR_OPTIONS = [
        'Kantor Pusat',
        'CRO',
        'Visilab',
        'Cabang / Regional',
        'Lainnya',
    ];

    public const ACTIVITY_POINT_PROSPECT        = 1;
    public const ACTIVITY_POINT_PENAWARAN       = 2;
    public const ACTIVITY_POINT_PRESENTASI_DEMO = 3;

    public const GROUP_ID_TAMRIN       = 105;
    public const GROUP_ID_NURDIANSYAH  = 745;
    public const GROUP_ID_BOB          = 54;
    public const GROUP_ID_YOLANDA      = 33;
    public const GROUP_ID_CRO          = 725;
    public const GROUP_ID_BULDANI      = 77;
    public const GROUP_ID_AFTER_SALES  = 755;
    public const GROUP_ID_VISILAB      = 754;

    public const CRO_MEMBER_IDS         = [725, 72, 747];
    public const AFTER_SALES_MEMBER_IDS = [755, 737];
    public const INVOICE_CUTOFF_YEAR    = 2027;

    /**
     * Mulai tahun 2027, sumber omset default otomatis mengambil dari Invoice Accounting (POSTED, non-Proforma)
     * berdasarkan tanggal & bulan terbit invoice; tahun <= 2026 tetap memakai PO Masuk kecuali dipilih manual.
     */
    public static function resolveEffectiveSource($requestedSource, $tahun)
    {
        $req = strtolower(trim((string) $requestedSource));
        if (in_array($req, ['invoice', 'po_masuk', 'target_penjualan'], true)) {
            return $req;
        }
        return ((int) $tahun >= self::INVOICE_CUTOFF_YEAR) ? 'invoice' : 'po_masuk';
    }

    /**
     * Hitung nilai bersih DPP & Grand Total Invoice (IDR) setelah dikurangi retur penjualan dan dikali kurs.
     */
    public static function computeInvoiceNetIdr($dppOrig, $grandOrig, $returOrig = 0.0, $kurs = 1.0, $legacyTotalRaw = '')
    {
        $k = (float) $kurs;
        if ($k <= 0) {
            $k = 1.0;
        }
        $legacyClean = str_replace(['.', ','], '', trim((string) $legacyTotalRaw));
        $legacyVal   = ($legacyClean !== '' && ctype_digit($legacyClean)) ? (float) $legacyClean : 0.0;
        $grossGrand  = ((float) $grandOrig > 0) ? (float) $grandOrig : $legacyVal;
        $grossDpp    = ((float) $dppOrig > 0) ? (float) $dppOrig : $grossGrand;
        $retur       = max(0.0, (float) $returOrig);
        $netGrand    = max(0.0, $grossGrand - $retur);
        $returRatio  = ($grossGrand > 0 && $retur > 0) ? min(1.0, $retur / $grossGrand) : 0.0;
        $netDpp      = max(0.0, $grossDpp * (1.0 - $returRatio));

        return [
            'dpp_idr'         => round($netDpp * $k, 2),
            'grand_total_idr' => round($netGrand * $k, 2),
        ];
    }

    /**
     * Grup kanonik PO / Omset / Achievement Marketing:
     * Tamrin, Nurdiansyah, Kantor Pusat per orang (Bob Ariyos, Yolanda Pratiwi, CRO [+ Agata], Buldani),
     * After Sales (Arifa & Divisi After Sales), dan Visilab (Sukma, Visilab Tamrin/Nurdiansyah/Office).
     */
    public static function getCanonicalMarketingGroups()
    {
        return [
            self::GROUP_ID_TAMRIN => [
                'id'             => self::GROUP_ID_TAMRIN,
                'pengguna_id'    => self::GROUP_ID_TAMRIN,
                'nama'           => 'Muhammad Tamrin',
                'jabatan'        => 'Personal Marketing',
                'type_marketing' => 'Personal Marketing',
                'kantor_unit'    => 'Kantor Pusat',
            ],
            self::GROUP_ID_NURDIANSYAH => [
                'id'             => self::GROUP_ID_NURDIANSYAH,
                'pengguna_id'    => self::GROUP_ID_NURDIANSYAH,
                'nama'           => 'Nurdiansyah',
                'jabatan'        => 'Personal Marketing',
                'type_marketing' => 'Personal Marketing',
                'kantor_unit'    => 'Kantor Pusat',
            ],
            self::GROUP_ID_BOB => [
                'id'             => self::GROUP_ID_BOB,
                'pengguna_id'    => self::GROUP_ID_BOB,
                'nama'           => 'Bob Ariyos',
                'jabatan'        => 'Director (Kantor Pusat)',
                'type_marketing' => 'Kantor / CRO',
                'kantor_unit'    => 'Kantor Pusat',
            ],
            self::GROUP_ID_YOLANDA => [
                'id'             => self::GROUP_ID_YOLANDA,
                'pengguna_id'    => self::GROUP_ID_YOLANDA,
                'nama'           => 'Yolanda Pratiwi',
                'jabatan'        => 'General Manager (Kantor Pusat)',
                'type_marketing' => 'Kantor / CRO',
                'kantor_unit'    => 'Kantor Pusat',
            ],
            self::GROUP_ID_CRO => [
                'id'             => self::GROUP_ID_CRO,
                'pengguna_id'    => self::GROUP_ID_CRO,
                'nama'           => 'CRO (Syarifah Annisa)',
                'jabatan'        => 'Customer Relationship Officer & Agata',
                'type_marketing' => 'Kantor / CRO',
                'kantor_unit'    => 'Kantor Pusat',
            ],
            self::GROUP_ID_BULDANI => [
                'id'             => self::GROUP_ID_BULDANI,
                'pengguna_id'    => self::GROUP_ID_BULDANI,
                'nama'           => 'Buldani',
                'jabatan'        => 'Head of Riau Regional (Kantor Pusat)',
                'type_marketing' => 'Kantor / CRO',
                'kantor_unit'    => 'Kantor Pusat',
            ],
            self::GROUP_ID_AFTER_SALES => [
                'id'             => self::GROUP_ID_AFTER_SALES,
                'pengguna_id'    => self::GROUP_ID_AFTER_SALES,
                'nama'           => 'After Sales',
                'jabatan'        => 'Arifa & Divisi After Sales',
                'type_marketing' => 'After Sales',
                'kantor_unit'    => 'Kantor Pusat',
            ],
            self::GROUP_ID_VISILAB => [
                'id'             => self::GROUP_ID_VISILAB,
                'pengguna_id'    => self::GROUP_ID_VISILAB,
                'nama'           => 'Visilab',
                'jabatan'        => 'Sukma & Visilab Office',
                'type_marketing' => 'Visilab',
                'kantor_unit'    => 'Visilab',
            ],
        ];
    }

    /**
     * Pilihan dropdown pengaju/filter di menu PO Masuk.
     * Mencakup opsi terpisah "Muhammad Tamrin Visilab" & "Nurdiansyah Visilab"
     * yang otomatis menandai is_visilab = 1, namun di leaderboard digabung ke Tamrin / Nurdiansyah
     * dengan rincian Reguler vs Visilab saat diklik.
     */
    public static function getPoPengajuOptions()
    {
        return [
            ['pengguna_id' => '105',         'nama' => 'Muhammad Tamrin',         'jabatan' => 'Personal Marketing'],
            ['pengguna_id' => '105_visilab', 'nama' => 'Muhammad Tamrin Visilab', 'jabatan' => 'Visilab'],
            ['pengguna_id' => '745',         'nama' => 'Nurdiansyah',             'jabatan' => 'Personal Marketing'],
            ['pengguna_id' => '745_visilab', 'nama' => 'Nurdiansyah Visilab',     'jabatan' => 'Visilab'],
            ['pengguna_id' => '54',          'nama' => 'Bob Ariyos',              'jabatan' => 'Director (Kantor Pusat)'],
            ['pengguna_id' => '33',          'nama' => 'Yolanda Pratiwi',         'jabatan' => 'General Manager (Kantor Pusat)'],
            ['pengguna_id' => '725',         'nama' => 'CRO (Syarifah Annisa)',   'jabatan' => 'Customer Relationship Officer & Agata'],
            ['pengguna_id' => '77',          'nama' => 'Buldani',                 'jabatan' => 'Head of Riau Regional (Kantor Pusat)'],
            ['pengguna_id' => '755',         'nama' => 'After Sales',             'jabatan' => 'Arifa & Divisi After Sales'],
            ['pengguna_id' => '754',         'nama' => 'Visilab',                 'jabatan' => 'Sukma & Visilab Office'],
        ];
    }

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->ensureTable();
    }

    public function ensureTable()
    {
        if (self::$tableChecked) {
            return;
        }
        self::$tableChecked = true;

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = false;

        $exists = @$this->db->query("SHOW TABLES LIKE 'marketing_type_mapping'");
        if (!$exists || $exists->num_rows() === 0) {
            @$this->db->query("
                CREATE TABLE IF NOT EXISTS `marketing_type_mapping` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `pengguna_id` INT(11) NOT NULL,
                    `type_marketing` VARCHAR(60) NOT NULL DEFAULT 'Personal Marketing',
                    `kantor_unit` VARCHAR(80) NOT NULL DEFAULT 'Kantor Pusat',
                    `catatan` VARCHAR(255) DEFAULT NULL,
                    `updated_by` INT(11) DEFAULT NULL,
                    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_pengguna_id` (`pengguna_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        // Seed default mapping only when table is empty
        $cntRow = @$this->db->query("SELECT COUNT(*) AS cnt FROM `marketing_type_mapping`");
        $cnt = ($cntRow && $cntRow->num_rows() > 0) ? (int) $cntRow->row()->cnt : 0;
        if ($cnt === 0) {
            $defaults = [
                ['pengguna_id' => 105, 'type_marketing' => 'Personal Marketing', 'kantor_unit' => 'Kantor Pusat', 'catatan' => 'Sales Manager'],
                ['pengguna_id' => 745, 'type_marketing' => 'Personal Marketing', 'kantor_unit' => 'Kantor Pusat', 'catatan' => 'Medical Representative'],
                ['pengguna_id' => 747, 'type_marketing' => 'Kantor / CRO',       'kantor_unit' => 'Kantor Pusat', 'catatan' => 'Digital Marketing / CRO'],
                ['pengguna_id' => 755, 'type_marketing' => 'After Sales',        'kantor_unit' => 'Kantor Pusat', 'catatan' => 'After Sales / Head of Technician'],
                ['pengguna_id' => 54,  'type_marketing' => 'Leader',             'kantor_unit' => 'Kantor Pusat', 'catatan' => 'Director'],
                ['pengguna_id' => 33,  'type_marketing' => 'Leader',             'kantor_unit' => 'Kantor Pusat', 'catatan' => 'General Manager'],
                ['pengguna_id' => 77,  'type_marketing' => 'Leader',             'kantor_unit' => 'Cabang / Regional', 'catatan' => 'Head of Riau Regional'],
                ['pengguna_id' => 725, 'type_marketing' => 'Kantor / CRO',       'kantor_unit' => 'CRO',          'catatan' => 'Customer Relationship Officer'],
                ['pengguna_id' => 754, 'type_marketing' => 'Visilab',            'kantor_unit' => 'Visilab',      'catatan' => 'Marketing Visilab'],
            ];
            foreach ($defaults as $d) {
                @$this->db->query(
                    "INSERT IGNORE INTO `marketing_type_mapping` (`pengguna_id`, `type_marketing`, `kantor_unit`, `catatan`) VALUES (?, ?, ?, ?)",
                    [$d['pengguna_id'], $d['type_marketing'], $d['kantor_unit'], $d['catatan']]
                );
            }
        }

        $this->db->db_debug = $origDebug;
    }

    public function getMappingMap()
    {
        $rows = $this->db->get('marketing_type_mapping')->result();
        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r->pengguna_id] = [
                'type_marketing' => $r->type_marketing,
                'kantor_unit'    => $r->kantor_unit,
                'catatan'        => $r->catatan,
            ];
        }
        return $map;
    }

    public function getMappingList()
    {
        $map = $this->getMappingMap();

        // Collect all relevant users: active marketing/sales/cro/visilab/leader OR anyone appearing in po_masuk / mapping / target
        $sql = "
            SELECT p.pengguna_id, p.nama, p.jabatan, p.id_divisi, p.kantor_cabang, d.nama AS nama_divisi
            FROM pengguna p
            LEFT JOIN divisi d ON d.id_divisi = p.id_divisi
            WHERE (
                p.is_active = 1 AND (
                    p.id_divisi IN (3, 5, 6, 9, 12)
                    OR p.jabatan REGEXP 'market|sales|cro|digital|visilab|leader|director|directur|manager|rep|after'
                )
            )
            OR p.pengguna_id IN (SELECT DISTINCT IF(id_sales = 737, 747, id_sales) FROM po_masuk WHERE deleted = 0 AND id_sales IS NOT NULL)
            OR p.pengguna_id IN (SELECT DISTINCT marketing_id FROM marketing_target_penjualan WHERE deleted = 0 AND marketing_id IS NOT NULL)
            OR p.pengguna_id IN (SELECT pengguna_id FROM marketing_type_mapping)
            ORDER BY p.nama ASC
        ";
        $users = $this->db->query($sql)->result();
        $list = [];
        foreach ($users as $u) {
            $uid = (int) $u->pengguna_id;
            $resolved = $this->resolveTypeAndUnit($uid, $u->jabatan, (int) $u->id_divisi, $map);
            $displayName = $u->nama;
            $list[] = [
                'pengguna_id'    => $uid,
                'nama'           => $displayName,
                'jabatan'        => $u->jabatan ?: '-',
                'nama_divisi'    => $u->nama_divisi ?: '-',
                'type_marketing' => $resolved['type_marketing'],
                'kantor_unit'    => $resolved['kantor_unit'],
                'catatan'        => $map[$uid]['catatan'] ?? '',
                'is_mapped'      => isset($map[$uid]),
            ];
        }
        return $list;
    }

    public function saveMapping($penggunaId, $typeMarketing, $kantorUnit, $catatan, $updatedBy)
    {
        $penggunaId = (int) $penggunaId;
        if ($penggunaId <= 0) {
            return false;
        }
        if (!in_array($typeMarketing, self::TYPE_OPTIONS, true)) {
            $typeMarketing = 'Personal Marketing';
        }
        if (!in_array($kantorUnit, self::KANTOR_OPTIONS, true)) {
            $kantorUnit = 'Kantor Pusat';
        }

        $exists = $this->db->get_where('marketing_type_mapping', ['pengguna_id' => $penggunaId])->num_rows() > 0;
        $data = [
            'pengguna_id'    => $penggunaId,
            'type_marketing' => $typeMarketing,
            'kantor_unit'    => $kantorUnit,
            'catatan'        => trim((string) $catatan),
            'updated_by'     => (int) $updatedBy,
            'updated_at'     => date('Y-m-d H:i:s'),
        ];

        if ($exists) {
            $this->db->where('pengguna_id', $penggunaId);
            return $this->db->update('marketing_type_mapping', $data);
        }
        return $this->db->insert('marketing_type_mapping', $data);
    }

    public function resolveTypeAndUnit($penggunaId, $jabatan = '', $idDivisi = 0, array $map = [])
    {
        $uid = (int) $penggunaId;
        if (isset($map[$uid])) {
            return [
                'type_marketing' => $map[$uid]['type_marketing'],
                'kantor_unit'    => $map[$uid]['kantor_unit'],
            ];
        }

        $jab = strtolower((string) $jabatan);
        if ($idDivisi === 12 || strpos($jab, 'visilab') !== false) {
            return ['type_marketing' => 'Visilab', 'kantor_unit' => 'Visilab'];
        }
        if ($idDivisi === 9 || strpos($jab, 'cro') !== false || strpos($jab, 'customer relation') !== false) {
            return ['type_marketing' => 'Kantor / CRO', 'kantor_unit' => 'CRO'];
        }
        if (strpos($jab, 'digital') !== false) {
            return ['type_marketing' => 'Digital Marketing', 'kantor_unit' => 'Kantor Pusat'];
        }
        if (strpos($jab, 'after sales') !== false) {
            return ['type_marketing' => 'After Sales', 'kantor_unit' => 'Kantor Pusat'];
        }
        if (preg_match('/director|directur|general manager|head|leader/', $jab)) {
            return ['type_marketing' => 'Leader', 'kantor_unit' => 'Kantor Pusat'];
        }
        return ['type_marketing' => 'Personal Marketing', 'kantor_unit' => 'Kantor Pusat'];
    }

    /**
     * Compute calendar date range and trend buckets for harian / mingguan / bulanan / tahunan.
     */
    public function getDateRange($periode, $tahun, $bulan, $minggu, $tanggal = null)
    {
        $tahun = max(2020, min(2100, (int) $tahun));
        $bulan = max(1, min(12, (int) $bulan));
        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $bulanShort = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Ags',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        if ($periode === 'harian') {
            $tgl = (is_string($tanggal) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($tanggal)))
                ? trim($tanggal)
                : date('Y-m-d');
            $ts  = strtotime($tgl);
            if ($ts === false) {
                $tgl = date('Y-m-d');
                $ts  = strtotime($tgl);
            }
            $d = (int) date('j', $ts);
            $m = (int) date('n', $ts);
            $y = (int) date('Y', $ts);
            $daysInTglMonth = max(1, (int) date('t', $ts));
            $prefix = ($tgl === date('Y-m-d')) ? 'Hari Ini — ' : '';

            return [
                'start'         => $tgl,
                'end'           => $tgl,
                'label'         => "{$prefix}{$d} {$bulanNames[$m]} {$y}",
                'trend_mode'    => 'daily',
                'buckets'       => [
                    $tgl => ['label' => sprintf('%02d %s', $d, $bulanShort[$m]), 'value' => 0.0, 'count' => 0],
                ],
                'target_months' => [$m],
                'target_factor' => round(1 / $daysInTglMonth, 4),
                'active_week'   => 0,
            ];
        }

        $daysInMonth = (int) date('t', strtotime(sprintf('%04d-%02d-01', $tahun, $bulan)));

        if ($periode === 'mingguan') {
            $w = (int) $minggu;
            if ($w < 1 || $w > 5) {
                $today = date('Y-m-d');
                $w = (date('Y', strtotime($today)) == $tahun && (int) date('n', strtotime($today)) === $bulan)
                    ? min(5, (int) ceil((int) date('j', strtotime($today)) / 7))
                    : 1;
            }
            $startDay = (($w - 1) * 7) + 1;
            if ($startDay > $daysInMonth) {
                $startDay = max(1, $daysInMonth - 6);
            }
            $endDay = ($w === 5) ? $daysInMonth : min($daysInMonth, $w * 7);
            $start = sprintf('%04d-%02d-%02d', $tahun, $bulan, $startDay);
            $end   = sprintf('%04d-%02d-%02d', $tahun, $bulan, $endDay);

            $buckets = [];
            for ($d = $startDay; $d <= $endDay; $d++) {
                $key = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
                $buckets[$key] = ['label' => sprintf('%02d %s', $d, $bulanShort[$bulan]), 'value' => 0.0, 'count' => 0];
            }

            return [
                'start'       => $start,
                'end'         => $end,
                'label'       => "Minggu {$w} ({$startDay}–{$endDay} {$bulanNames[$bulan]} {$tahun})",
                'trend_mode'  => 'daily',
                'buckets'     => $buckets,
                'target_months' => [$bulan],
                'target_factor' => 0.25, // 1 minggu ~ 1/4 target bulanan
                'active_week' => $w,
            ];
        }

        if ($periode === 'tahunan') {
            $start = sprintf('%04d-01-01', $tahun);
            $end   = sprintf('%04d-12-31', $tahun);
            $buckets = [];
            for ($m = 1; $m <= 12; $m++) {
                $key = sprintf('%04d-%02d', $tahun, $m);
                $buckets[$key] = ['label' => $bulanShort[$m], 'value' => 0.0, 'count' => 0];
            }
            return [
                'start'       => $start,
                'end'         => $end,
                'label'       => "Tahun {$tahun}",
                'trend_mode'  => 'monthly',
                'buckets'     => $buckets,
                'target_months' => range(1, 12),
                'target_factor' => 1.0,
                'active_week' => 0,
            ];
        }

        // Default: bulanan
        $start = sprintf('%04d-%02d-01', $tahun, $bulan);
        $end   = sprintf('%04d-%02d-%02d', $tahun, $bulan, $daysInMonth);
        $buckets = [
            'W1' => ['label' => 'Minggu 1 (1–7)', 'value' => 0.0, 'count' => 0],
            'W2' => ['label' => 'Minggu 2 (8–14)', 'value' => 0.0, 'count' => 0],
            'W3' => ['label' => 'Minggu 3 (15–21)', 'value' => 0.0, 'count' => 0],
            'W4' => ['label' => 'Minggu 4 (22–28)', 'value' => 0.0, 'count' => 0],
        ];
        if ($daysInMonth > 28) {
            $buckets['W5'] = ['label' => "Minggu 5 (29–{$daysInMonth})", 'value' => 0.0, 'count' => 0];
        }

        return [
            'start'       => $start,
            'end'         => $end,
            'label'       => "{$bulanNames[$bulan]} {$tahun}",
            'trend_mode'  => 'weekly',
            'buckets'     => $buckets,
            'target_months' => [$bulan],
            'target_factor' => 1.0,
            'active_week' => 0,
        ];
    }

    /**
     * Map any sales/marketing user + Visilab flag into its canonical PO/Omset entry.
     * - Tamrin (105) & Nurdiansyah (745) merge both Reguler and Visilab POs into their own leaderboard row.
     * - Kantor Pusat is split per person (Bob, Yolanda, CRO [+ Agata], Buldani).
     * - Visilab (754) holds Sukma & Visilab Office POs.
     */
    public function normalizeMarketingGroup($penggunaId, $nama = '', $isVisilab = 0)
    {
        $id     = (int) $penggunaId;
        $nmLow  = strtolower(trim((string) $nama));
        $groups = self::getCanonicalMarketingGroups();

        if ($id === self::GROUP_ID_TAMRIN || $id === self::GROUP_ID_NURDIANSYAH) {
            return $groups[$id] + ['is_canonical' => true];
        }
        if ((int) $isVisilab === 1 || $id === self::GROUP_ID_VISILAB || strpos($nmLow, 'visilab') !== false) {
            return $groups[self::GROUP_ID_VISILAB] + ['is_canonical' => true];
        }
        if (
            in_array($id, self::AFTER_SALES_MEMBER_IDS, true)
            || strpos($nmLow, 'after sales') !== false
            || strpos($nmLow, 'teknisi') !== false
        ) {
            return $groups[self::GROUP_ID_AFTER_SALES] + ['is_canonical' => true];
        }
        if (in_array($id, [self::GROUP_ID_BOB, self::GROUP_ID_YOLANDA, self::GROUP_ID_BULDANI], true)) {
            return $groups[$id] + ['is_canonical' => true];
        }
        if (in_array($id, self::CRO_MEMBER_IDS, true) || strpos($nmLow, 'cro') !== false) {
            return $groups[self::GROUP_ID_CRO] + ['is_canonical' => true];
        }

        return [
            'id'             => $id,
            'pengguna_id'    => $id,
            'nama'           => trim((string) $nama) ?: 'Tanpa Sales',
            'jabatan'        => '-',
            'type_marketing' => 'Lainnya',
            'kantor_unit'    => 'Lainnya',
            'is_canonical'   => false,
        ];
    }

    /**
     * Fetch monthly target map keyed by canonical marketing_id for given year and months.
     */
    private function getTargetMap($tahun, array $months, $factor = 1.0)
    {
        if (empty($months)) {
            return [];
        }
        $this->db->select('marketing_id, SUM(target_nominal) AS total_target');
        $this->db->from('marketing_target_bulanan');
        $this->db->where('tahun', (int) $tahun);
        $this->db->where_in('bulan', $months);
        $this->db->group_by('marketing_id');
        $rows = $this->db->get()->result();

        $map = [];
        foreach ($rows as $r) {
            $norm = $this->normalizeMarketingGroup((int) $r->marketing_id);
            $gid  = $norm['id'];
            $map[$gid] = round(($map[$gid] ?? 0.0) + (((float) $r->total_target) * $factor), 2);
        }
        return $map;
    }

    public function getOmsetData(array $params)
    {
        $periode       = in_array($params['periode'] ?? 'bulanan', ['harian', 'mingguan', 'bulanan', 'tahunan'], true) ? $params['periode'] : 'bulanan';
        $tahun         = (int) ($params['tahun'] ?? date('Y'));
        $bulan         = (int) ($params['bulan'] ?? date('n'));
        $minggu        = (int) ($params['minggu'] ?? 0);
        $tanggal       = isset($params['tanggal']) ? trim((string) $params['tanggal']) : null;
        $nilaiMode     = ($params['nilai_mode'] ?? 'dpp') === 'grand_total' ? 'grand_total' : 'dpp';
        $statusFilter  = ($params['status_filter'] ?? 'valid') === 'selesai' ? 'selesai' : 'valid';
        $typeFilter    = trim((string) ($params['type_marketing'] ?? ''));
        $kantorFilter  = trim((string) ($params['kantor_unit'] ?? ''));
        $marketingId   = (int) ($params['marketing_id'] ?? 0);
        $produkSearch  = trim((string) ($params['produk'] ?? ''));
        $visilabFilter = (string) ($params['visilab_only'] ?? 'all');
        $pajakFilter   = strtoupper(trim((string) ($params['pajak_filter'] ?? '')));
        $marketingOnly = !empty($params['marketing_only']) && (string) $params['marketing_only'] !== '0';

        $range      = $this->getDateRange($periode, $tahun, $bulan, $minggu, $tanggal);
        $targetYear = ($periode === 'harian') ? (int) substr($range['start'], 0, 4) : $tahun;
        $source     = self::resolveEffectiveSource($params['source'] ?? 'auto', $targetYear);
        $mappingMap = $this->getMappingMap();
        $targetMap  = $this->getTargetMap($targetYear, $range['target_months'], $range['target_factor']);

        if ($source === 'invoice') {
            $rawRows = $this->fetchInvoiceRows($range['start'], $range['end']);
        } elseif ($source === 'po_masuk') {
            $rawRows = $this->fetchPoMasukRows($range['start'], $range['end'], $statusFilter);
        } else {
            $rawRows = $this->fetchTargetAchievedRows($range['start'], $range['end']);
        }

        $poItemsByPo = [];
        if ($source === 'invoice' && !empty($rawRows)) {
            $invIds = array_map(function ($r) {
                return (int) $r['ref_id'];
            }, $rawRows);
            $poItemsByPo = $this->fetchInvoiceItemsGrouped($invIds);
        } elseif ($source === 'po_masuk' && !empty($rawRows)) {
            $poIds = array_map(function ($r) {
                return (int) $r['ref_id'];
            }, $rawRows);
            $poItemsByPo = $this->fetchPoItemsGrouped($poIds);
        } elseif ($source === 'target_penjualan' && !empty($rawRows)) {
            $targetIds = array_map(function ($r) {
                return (int) $r['ref_id'];
            }, $rawRows);
            $poItemsByPo = $this->fetchTargetItemsGrouped($targetIds);
        }

        $buckets      = $range['buckets'];
        $byType       = [];
        $byMarketing  = [];
        $byKantor     = [];
        $byProduk     = [];
        $transactions = [];

        $totalOmset      = 0.0;
        $totalOmsetPpn   = 0.0;
        $totalOmsetNon   = 0.0;
        $totalDpp        = 0.0;
        $totalGrandTotal = 0.0;
        $totalTrx        = 0;

        $marketingFilterGroupId = $marketingId > 0 ? $this->normalizeMarketingGroup($marketingId)['id'] : 0;

        // Preload avatars for the 5 canonical groups in a single query
        $canonicalFotoMap = [];
        $canonIds = array_keys(self::getCanonicalMarketingGroups());
        $cPhotoRows = $this->db->select('pengguna_id, file_foto')
            ->from('pengguna')
            ->where_in('pengguna_id', $canonIds)
            ->get()
            ->result();
        foreach ($cPhotoRows as $cp) {
            $canonicalFotoMap[(int) $cp->pengguna_id] = self::buildFotoUrl($cp->file_foto ?? '');
        }

        foreach ($rawRows as $row) {
            $uid       = (int) $row['marketing_id'];
            $isVisilab = (int) $row['is_visilab'];
            $rawNama   = trim((string) ($row['nama_sales_raw'] ?? $row['nama_marketing'] ?? ''));
            $norm      = $this->normalizeMarketingGroup($uid, $rawNama !== '' ? $rawNama : $row['nama_marketing'], $isVisilab);
            $groupUid  = $norm['id'];
            $groupNama = $norm['nama'];

            if (empty($norm['is_canonical'])) {
                continue;
            }
            $typeMarketing = $norm['type_marketing'];
            $kantorUnit    = $norm['kantor_unit'];
            $groupJabatan  = $norm['jabatan'];
            $groupFotoUrl  = $canonicalFotoMap[$groupUid] ?? ($row['foto_url'] ?? '');

            if ($typeFilter !== '' && $typeMarketing !== $typeFilter) {
                continue;
            }
            if ($kantorFilter !== '' && $kantorUnit !== $kantorFilter) {
                continue;
            }
            if ($marketingFilterGroupId > 0 && $groupUid !== $marketingFilterGroupId) {
                continue;
            }
            if ($visilabFilter === '1' && $isVisilab !== 1 && $typeMarketing !== 'Visilab') {
                continue;
            }
            if ($visilabFilter === '0' && ($isVisilab === 1 || $typeMarketing === 'Visilab')) {
                continue;
            }

            $items = $poItemsByPo[(int) $row['ref_id']] ?? [];

            // Product filter: match either item name or fallback unit name
            if ($produkSearch !== '') {
                $needle = mb_strtolower($produkSearch);
                $matchedItems = [];
                foreach ($items as $it) {
                    $hay = mb_strtolower($it['nama_produk'] . ' ' . $it['tipe_barang']);
                    if (mb_strpos($hay, $needle) !== false) {
                        $matchedItems[] = $it;
                    }
                }
                if (empty($matchedItems)) {
                    $fallbackHay = mb_strtolower((string) $row['produk_ringkas']);
                    if (mb_strpos($fallbackHay, $needle) === false) {
                        continue;
                    }
                } else {
                    $items = $matchedItems;
                }
            }

            $dppVal        = (float) $row['nominal_dpp'];
            $grandTotalVal = (float) $row['nominal_grand_total'];
            $isNonPpnRow   = isset($row['is_non_ppn'])
                ? (bool) $row['is_non_ppn']
                : ($grandTotalVal <= ($dppVal + 1.0));
            if ($pajakFilter === 'PPN' && $isNonPpnRow) {
                continue;
            }
            if ($pajakFilter === 'NON_PPN' && !$isNonPpnRow) {
                continue;
            }
            $activeVal     = ($nilaiMode === 'grand_total') ? $grandTotalVal : $dppVal;

            $totalOmset      += $activeVal;
            if ($isNonPpnRow) {
                $totalOmsetNon += $activeVal;
            } else {
                $totalOmsetPpn += $activeVal;
            }
            $totalDpp        += $dppVal;
            $totalGrandTotal += $grandTotalVal;
            $totalTrx++;

            // Trend bucket
            $trxDate = $row['tanggal'];
            if ($range['trend_mode'] === 'daily') {
                $bKey = substr($trxDate, 0, 10);
            } elseif ($range['trend_mode'] === 'monthly') {
                $bKey = substr($trxDate, 0, 7);
            } else {
                $day = (int) date('j', strtotime($trxDate));
                $wIdx = min(5, (int) ceil($day / 7));
                $bKey = 'W' . $wIdx;
            }
            if (isset($buckets[$bKey])) {
                $buckets[$bKey]['value'] += $activeVal;
                $buckets[$bKey]['count']++;
            }

            // Group by Type Marketing
            if (!isset($byType[$typeMarketing])) {
                $byType[$typeMarketing] = [
                    'type_marketing' => $typeMarketing,
                    'omset'          => 0.0,
                    'dpp'            => 0.0,
                    'grand_total'    => 0.0,
                    'transaksi'      => 0,
                    'target'         => 0.0,
                    'member_ids'     => [],
                ];
            }
            $byType[$typeMarketing]['omset']       += $activeVal;
            $byType[$typeMarketing]['dpp']         += $dppVal;
            $byType[$typeMarketing]['grand_total'] += $grandTotalVal;
            $byType[$typeMarketing]['transaksi']++;
            $byType[$typeMarketing]['member_ids'][$groupUid] = true;

            // Group by Kantor / Unit
            if (!isset($byKantor[$kantorUnit])) {
                $byKantor[$kantorUnit] = [
                    'kantor_unit' => $kantorUnit,
                    'omset'       => 0.0,
                    'grand_total' => 0.0,
                    'transaksi'   => 0,
                ];
            }
            $byKantor[$kantorUnit]['omset']       += $activeVal;
            $byKantor[$kantorUnit]['grand_total'] += $grandTotalVal;
            $byKantor[$kantorUnit]['transaksi']++;

            // Group by Marketing Person (canonical group, with Reguler vs Visilab breakdown)
            $mKey = $groupUid > 0 ? (string) $groupUid : 'unknown_' . md5($groupNama);
            if (!isset($byMarketing[$mKey])) {
                $byMarketing[$mKey] = [
                    'marketing_id'      => $groupUid,
                    'nama'              => $groupNama,
                    'jabatan'           => $groupJabatan,
                    'foto_url'          => $groupFotoUrl,
                    'type_marketing'    => $typeMarketing,
                    'kantor_unit'       => $kantorUnit,
                    'omset'             => 0.0,
                    'dpp'               => 0.0,
                    'grand_total'       => 0.0,
                    'transaksi'         => 0,
                    'reguler_omset'     => 0.0,
                    'reguler_transaksi' => 0,
                    'visilab_omset'     => 0.0,
                    'visilab_transaksi' => 0,
                    'target'            => $targetMap[$groupUid] ?? 0.0,
                ];
            }
            $byMarketing[$mKey]['omset']       += $activeVal;
            $byMarketing[$mKey]['dpp']         += $dppVal;
            $byMarketing[$mKey]['grand_total'] += $grandTotalVal;
            $byMarketing[$mKey]['transaksi']++;
            if ($isVisilab === 1 || $typeMarketing === 'Visilab') {
                $byMarketing[$mKey]['visilab_omset']     += $activeVal;
                $byMarketing[$mKey]['visilab_transaksi']++;
            } else {
                $byMarketing[$mKey]['reguler_omset']     += $activeVal;
                $byMarketing[$mKey]['reguler_transaksi']++;
            }

            // Group by Product
            if (!empty($items)) {
                foreach ($items as $it) {
                    $pName = trim((string) $it['nama_produk']);
                    if ($pName === '') {
                        continue;
                    }
                    $pKey = mb_strtolower($pName);
                    if (!isset($byProduk[$pKey])) {
                        $byProduk[$pKey] = [
                            'nama_produk' => $pName,
                            'tipe_barang' => $it['tipe_barang'] ?: '-',
                            'qty'         => 0.0,
                            'omset'       => 0.0,
                            'transaksi'   => 0,
                        ];
                    }
                    $byProduk[$pKey]['qty']   += (float) $it['qty'];
                    $byProduk[$pKey]['omset'] += (float) $it['total_harga'];
                    $byProduk[$pKey]['transaksi']++;
                }
            } elseif (!empty($row['produk_ringkas'])) {
                $pName = trim((string) $row['produk_ringkas']);
                $pKey = mb_strtolower($pName);
                if (!isset($byProduk[$pKey])) {
                    $byProduk[$pKey] = [
                        'nama_produk' => $pName,
                        'tipe_barang' => '-',
                        'qty'         => 0.0,
                        'omset'       => 0.0,
                        'transaksi'   => 0,
                    ];
                }
                $byProduk[$pKey]['qty']   += 1.0;
                $byProduk[$pKey]['omset'] += $activeVal;
                $byProduk[$pKey]['transaksi']++;
            }

            $itemNames = array_map(function ($it) {
                return $it['nama_produk'];
            }, $items);
            $produkDisplay = !empty($itemNames)
                ? implode(', ', array_slice($itemNames, 0, 3)) . (count($itemNames) > 3 ? ' (+' . (count($itemNames) - 3) . ' lainnya)' : '')
                : ($row['produk_ringkas'] ?: '-');

            $transactions[] = [
                'ref_id'         => (int) $row['ref_id'],
                'kode'           => $row['kode'],
                'no_po'          => $row['no_po'],
                'tanggal'        => $trxDate,
                'customer'       => $row['nama_customer'] ?: '-',
                'marketing_id'   => $groupUid,
                'nama_marketing' => $groupNama,
                'type_marketing' => $typeMarketing,
                'kantor_unit'    => $kantorUnit,
                'is_visilab'     => $isVisilab,
                'produk'         => $produkDisplay,
                'omset'          => $activeVal,
                'dpp'            => $dppVal,
                'grand_total'    => $grandTotalVal,
                'status'         => $row['status_label'],
                'detail_url'     => $row['detail_url'],
            ];
        }

        // Ensure all 5 canonical marketing groups appear even with 0 omset
        if ($produkSearch === '') {
            foreach (self::getCanonicalMarketingGroups() as $cUid => $cGrp) {
                if ($marketingFilterGroupId > 0 && $cUid !== $marketingFilterGroupId) {
                    continue;
                }
                if ($typeFilter !== '' && $cGrp['type_marketing'] !== $typeFilter) {
                    continue;
                }
                if ($kantorFilter !== '' && $cGrp['kantor_unit'] !== $kantorFilter) {
                    continue;
                }
                if ($visilabFilter === '1' && $cGrp['type_marketing'] !== 'Visilab') {
                    continue;
                }
                if ($visilabFilter === '0' && $cGrp['type_marketing'] === 'Visilab') {
                    continue;
                }
                $mKey = (string) $cUid;
                if (isset($byMarketing[$mKey])) {
                    continue;
                }
                $byMarketing[$mKey] = [
                    'marketing_id'      => $cUid,
                    'nama'              => $cGrp['nama'],
                    'jabatan'           => $cGrp['jabatan'],
                    'foto_url'          => $canonicalFotoMap[$cUid] ?? '',
                    'type_marketing'    => $cGrp['type_marketing'],
                    'kantor_unit'       => $cGrp['kantor_unit'],
                    'omset'             => 0.0,
                    'dpp'               => 0.0,
                    'grand_total'       => 0.0,
                    'transaksi'         => 0,
                    'reguler_omset'     => 0.0,
                    'reguler_transaksi' => 0,
                    'visilab_omset'     => 0.0,
                    'visilab_transaksi' => 0,
                    'target'            => $targetMap[$cUid] ?? 0.0,
                ];
                if (!isset($byType[$cGrp['type_marketing']])) {
                    $byType[$cGrp['type_marketing']] = [
                        'type_marketing' => $cGrp['type_marketing'],
                        'omset'          => 0.0,
                        'dpp'            => 0.0,
                        'grand_total'    => 0.0,
                        'transaksi'      => 0,
                        'target'         => 0.0,
                        'member_ids'     => [],
                    ];
                }
                $byType[$cGrp['type_marketing']]['member_ids'][$cUid] = true;
            }
        }

        // Compute target totals & percentages
        $totalTarget = 0.0;
        $canonGroups = self::getCanonicalMarketingGroups();
        if ($marketingFilterGroupId > 0) {
            $totalTarget = $targetMap[$marketingFilterGroupId] ?? 0.0;
        } else {
            foreach ($targetMap as $tUid => $tVal) {
                $cGrp = $canonGroups[(int) $tUid] ?? null;
                if (!$cGrp) {
                    continue;
                }
                if ($typeFilter !== '' && $cGrp['type_marketing'] !== $typeFilter) {
                    continue;
                }
                if ($kantorFilter !== '' && $cGrp['kantor_unit'] !== $kantorFilter) {
                    continue;
                }
                if ($visilabFilter === '1' && $cGrp['type_marketing'] !== 'Visilab') {
                    continue;
                }
                if ($visilabFilter === '0' && $cGrp['type_marketing'] === 'Visilab') {
                    continue;
                }
                $totalTarget += $tVal;
            }
        }

        // Attach target per type
        foreach ($byType as &$bt) {
            $tSum = 0.0;
            foreach (array_keys($bt['member_ids']) as $mId) {
                $tSum += $targetMap[$mId] ?? 0.0;
            }
            $bt['target']         = $tSum;
            $bt['pct_target']     = $tSum > 0 ? round(($bt['omset'] / $tSum) * 100, 1) : 0.0;
            $bt['pct_kontribusi'] = $totalOmset > 0 ? round(($bt['omset'] / $totalOmset) * 100, 1) : 0.0;
            unset($bt['member_ids']);
        }
        unset($bt);

        foreach ($byMarketing as &$bm) {
            $bm['pct_target']     = $bm['target'] > 0 ? round(($bm['omset'] / $bm['target']) * 100, 1) : 0.0;
            $bm['pct_kontribusi'] = $totalOmset > 0 ? round(($bm['omset'] / $totalOmset) * 100, 1) : 0.0;
        }
        unset($bm);

        foreach ($byKantor as &$bk) {
            $bk['pct_kontribusi'] = $totalOmset > 0 ? round(($bk['omset'] / $totalOmset) * 100, 1) : 0.0;
        }
        unset($bk);

        $totalProdukOmset = array_sum(array_column($byProduk, 'omset'));
        foreach ($byProduk as &$bp) {
            $bp['pct_kontribusi'] = $totalProdukOmset > 0 ? round(($bp['omset'] / $totalProdukOmset) * 100, 1) : 0.0;
        }
        unset($bp);

        $byTypeList      = array_values($byType);
        $byMarketingList = array_values($byMarketing);
        $byKantorList    = array_values($byKantor);
        $byProdukList    = array_values($byProduk);

        usort($byTypeList, function ($a, $b) { return $b['omset'] <=> $a['omset']; });
        usort($byMarketingList, function ($a, $b) {
            if ($b['omset'] != $a['omset']) {
                return $b['omset'] <=> $a['omset'];
            }
            if ($b['transaksi'] !== $a['transaksi']) {
                return $b['transaksi'] <=> $a['transaksi'];
            }
            return strcasecmp((string) $a['nama'], (string) $b['nama']);
        });
        foreach ($byMarketingList as $idx => &$bmRank) {
            $bmRank['rank']       = $idx + 1;
            $bmRank['rank_label'] = 'RANK ' . ($idx + 1);
        }
        unset($bmRank);
        usort($byKantorList, function ($a, $b) { return $b['omset'] <=> $a['omset']; });
        usort($byProdukList, function ($a, $b) { return $b['omset'] <=> $a['omset']; });
        usort($transactions, function ($a, $b) { return strcmp($b['tanggal'], $a['tanggal']); });

        $trendLabels = [];
        $trendValues = [];
        $trendCounts = [];
        foreach ($buckets as $b) {
            $trendLabels[] = $b['label'];
            $trendValues[] = round($b['value'], 2);
            $trendCounts[] = (int) $b['count'];
        }

        $sourceLabel = $source === 'invoice'
            ? 'Invoice Accounting (Final)'
            : ($source === 'target_penjualan' ? 'Realisasi Target (Histori)' : 'PO Masuk (Realtime)');

        return [
            'meta' => [
                'source'        => $source,
                'source_label'  => $sourceLabel,
                'periode'       => $periode,
                'periode_label' => $range['label'],
                'date_start'    => $range['start'],
                'date_end'      => $range['end'],
                'active_week'   => $range['active_week'],
                'nilai_mode'    => $nilaiMode,
                'server_time'   => date('d M Y H:i:s') . ' WIB',
            ],
            'summary' => [
                'total_omset'         => round($totalOmset, 2),
                'total_omset_ppn'     => round($totalOmsetPpn, 2),
                'total_omset_non_ppn' => round($totalOmsetNon, 2),
                'total_dpp'           => round($totalDpp, 2),
                'total_grand_total'   => round($totalGrandTotal, 2),
                'total_transaksi'   => $totalTrx,
                'avg_transaksi'     => $totalTrx > 0 ? round($totalOmset / $totalTrx, 2) : 0.0,
                'total_target'      => round($totalTarget, 2),
                'pct_target'        => $totalTarget > 0 ? round(($totalOmset / $totalTarget) * 100, 1) : 0.0,
                'top_marketing'     => !empty($byMarketingList) ? $byMarketingList[0] : null,
                'top_type'          => !empty($byTypeList) ? $byTypeList[0] : null,
                'top_produk'        => !empty($byProdukList) ? $byProdukList[0] : null,
            ],
            'trend' => [
                'labels' => $trendLabels,
                'values' => $trendValues,
                'counts' => $trendCounts,
            ],
            'by_type'      => $byTypeList,
            'by_marketing' => $byMarketingList,
            'by_kantor'    => $byKantorList,
            'by_produk'    => array_slice($byProdukList, 0, 50),
            'transactions' => $transactions,
        ];
    }

    private function fetchInvoiceRows($start, $end)
    {
        if (!$this->db->table_exists('invoice')) {
            return [];
        }
        $hasIdPoMasuk = $this->db->field_exists('id_po_masuk', 'invoice');
        $hasPoTable   = $this->db->table_exists('po_masuk');

        $poSelect = ($hasIdPoMasuk && $hasPoTable)
            ? ', p.id_sales AS po_id_sales, p.nama_sales AS po_nama_sales, p.is_visilab AS po_is_visilab, up.nama AS po_user_nama, up.jabatan AS po_user_jabatan, up.id_divisi AS po_user_divisi, up.file_foto AS po_user_foto, up.is_active AS po_user_is_active'
            : ', NULL AS po_id_sales, NULL AS po_nama_sales, 0 AS po_is_visilab, NULL AS po_user_nama, NULL AS po_user_jabatan, 0 AS po_user_divisi, NULL AS po_user_foto, 0 AS po_user_is_active';

        $this->db->select("
            i.id_invoice,
            i.no_invoice,
            i.tgl_invoice,
            i.no_po,
            i.id_marketing,
            i.dpp_dec,
            i.grand_total_dec,
            i.total_retur_dec,
            i.total_keseluruhan,
            i.kurs,
            i.mode_pajak,
            i.status_bayar,
            c.nama_customer,
            u.nama AS user_nama,
            u.jabatan AS user_jabatan,
            u.id_divisi AS user_divisi,
            u.file_foto AS user_foto,
            u.is_active AS user_is_active
            {$poSelect}
        ", false);
        $this->db->from('invoice i');
        $this->db->join('customer c', 'c.id_customer = i.id_customer', 'left');
        $this->db->join('pengguna u', 'u.pengguna_id = IF(i.id_marketing = 737, 747, i.id_marketing)', 'left', false);
        if ($hasIdPoMasuk && $hasPoTable) {
            $this->db->join('po_masuk p', 'p.id_po = i.id_po_masuk AND p.deleted = 0', 'left', false);
            $this->db->join('pengguna up', 'up.pengguna_id = IF(p.id_sales = 737, 747, p.id_sales)', 'left', false);
        }
        $this->db->where('i.status', 1);
        $this->db->where('i.status_posting', 'POSTED');
        $this->db->where("(i.jenis_faktur IS NULL OR i.jenis_faktur <> 'PROFORMA')", null, false);
        $this->db->where('i.tgl_invoice >=', $start);
        $this->db->where('i.tgl_invoice <=', $end);
        $this->db->order_by('i.tgl_invoice', 'DESC');
        $this->db->order_by('i.id_invoice', 'DESC');
        $rows = $this->db->get()->result();

        // Batch fallback lookup ke po_masuk berdasarkan no_po untuk invoice yang belum punya id_po_masuk
        $poByNoPo = [];
        if ($hasPoTable && !empty($rows)) {
            $needNoPo = [];
            foreach ($rows as $r) {
                $np = trim((string) ($r->no_po ?? ''));
                if (empty($r->po_id_sales) && $np !== '' && $np !== '-') {
                    $needNoPo[$np] = $np;
                }
            }
            if (!empty($needNoPo)) {
                $poRows = $this->db->select('p.id_po, p.no_po, p.id_sales, p.nama_sales, p.is_visilab, u.nama AS user_nama, u.jabatan AS user_jabatan, u.id_divisi AS user_divisi, u.file_foto AS user_foto, u.is_active AS user_is_active')
                    ->from('po_masuk p')
                    ->join('pengguna u', 'u.pengguna_id = IF(p.id_sales = 737, 747, p.id_sales)', 'left', false)
                    ->where('p.deleted', 0)
                    ->where_in('p.no_po', array_values($needNoPo))
                    ->order_by('p.id_po', 'ASC')
                    ->get()
                    ->result();
                foreach ($poRows as $pr) {
                    $k = strtolower(trim((string) $pr->no_po));
                    if ($k !== '') {
                        $poByNoPo[$k] = $pr;
                    }
                }
            }
        }

        $out = [];
        foreach ($rows as $r) {
            $poKey  = strtolower(trim((string) ($r->no_po ?? '')));
            $fbPo   = ($poKey !== '' && isset($poByNoPo[$poKey])) ? $poByNoPo[$poKey] : null;
            $poUid  = !empty($r->po_id_sales) ? (int) $r->po_id_sales : ($fbPo ? (int) $fbPo->id_sales : 0);
            $poNama = !empty($r->po_user_nama) ? (string) $r->po_user_nama : (!empty($r->po_nama_sales) ? (string) $r->po_nama_sales : ($fbPo ? (string) ($fbPo->user_nama ?: $fbPo->nama_sales) : ''));
            $poVis  = !empty($r->po_is_visilab) ? 1 : ($fbPo ? (int) $fbPo->is_visilab : 0);

            $invUid  = (int) ($r->id_marketing ?? 0);
            $invNama = trim((string) ($r->user_nama ?? ''));
            $invNorm = $this->normalizeMarketingGroup($invUid, $invNama, $poVis);

            if (!empty($invNorm['is_canonical'])) {
                $useUid     = $invUid;
                $useNama    = $invNama;
                $useRaw     = $invNama;
                $useJabatan = (string) ($r->user_jabatan ?? '');
                $useFoto    = (string) ($r->user_foto ?? '');
                $useDiv     = (int) ($r->user_divisi ?? 0);
                $useAct     = (int) ($r->user_is_active ?? 0);
                $useVis     = $poVis ?: ($invUid === self::GROUP_ID_VISILAB ? 1 : 0);
            } elseif ($poUid > 0 && !empty($this->normalizeMarketingGroup($poUid, $poNama, $poVis)['is_canonical'])) {
                $useUid     = $poUid;
                $useNama    = preg_replace('/\s*\([^)]*\)\s*$/', '', $poNama);
                $useRaw     = $poNama;
                $useJabatan = !empty($r->po_user_jabatan) ? (string) $r->po_user_jabatan : ($fbPo ? (string) ($fbPo->user_jabatan ?? '') : '');
                $useFoto    = !empty($r->po_user_foto) ? (string) $r->po_user_foto : ($fbPo ? (string) ($fbPo->user_foto ?? '') : '');
                $useDiv     = !empty($r->po_user_divisi) ? (int) $r->po_user_divisi : ($fbPo ? (int) ($fbPo->user_divisi ?? 0) : 0);
                $useAct     = !empty($r->po_user_is_active) ? (int) $r->po_user_is_active : ($fbPo ? (int) ($fbPo->user_is_active ?? 0) : 0);
                $useVis     = $poVis;
            } else {
                // Invoice langsung dari Accounting tanpa sales personal masuk ke Kantor / CRO agar omset tetap terhitung utuh
                $useUid     = self::GROUP_ID_CRO;
                $useNama    = 'CRO (Syarifah Annisa)';
                $useRaw     = $invNama !== '' ? $invNama : 'CRO';
                $useJabatan = 'Customer Relationship Officer & Agata';
                $useFoto    = '';
                $useDiv     = 0;
                $useAct     = 1;
                $useVis     = $poVis;
            }

            $net = self::computeInvoiceNetIdr(
                $r->dpp_dec ?? 0,
                $r->grand_total_dec ?? 0,
                $r->total_retur_dec ?? 0,
                $r->kurs ?? 1,
                $r->total_keseluruhan ?? ''
            );

            $out[] = [
                'ref_id'              => (int) $r->id_invoice,
                'kode'                => $r->no_invoice ?: ('INV-' . $r->id_invoice),
                'no_po'               => $r->no_po ?: '-',
                'tanggal'             => $r->tgl_invoice,
                'nama_customer'       => $r->nama_customer ?: '-',
                'marketing_id'        => $useUid,
                'nama_marketing'      => trim((string) $useNama),
                'nama_sales_raw'      => trim((string) $useRaw),
                'jabatan'             => $useJabatan,
                'foto_url'            => self::buildFotoUrl($useFoto),
                'id_divisi'           => $useDiv,
                'is_active'           => $useAct,
                'is_visilab'          => $useVis,
                'nominal_dpp'         => $net['dpp_idr'],
                'nominal_grand_total' => $net['grand_total_idr'],
                'is_non_ppn'          => strtoupper((string) ($r->mode_pajak ?? 'PPN_EXCLUDE')) === 'NON_PPN',
                'produk_ringkas'      => '',
                'status_label'        => strtoupper((string) ($r->status_bayar ?: 'POSTED')),
                'detail_url'          => base_url('acc_penjualan/print_invoice/' . (int) $r->id_invoice),
            ];
        }
        return $out;
    }

    private function fetchInvoiceItemsGrouped(array $invIds)
    {
        if (empty($invIds) || !$this->db->table_exists('detail_barang_invoice')) {
            return [];
        }
        $rows = $this->db->select('dbi.id_invoice, dbi.qty, dbi.harga, dbi.discount, b.nama_barang, b.kode_barang')
            ->from('detail_barang_invoice dbi')
            ->join('barang b', 'b.id_barang = dbi.id_barang', 'left')
            ->where('dbi.status', 1)
            ->where_in('dbi.id_invoice', $invIds)
            ->get()
            ->result();

        $grouped = [];
        foreach ($rows as $r) {
            $qty   = (float) ($r->qty ?? 0);
            $harga = (float) ($r->harga ?? 0);
            $disc  = (float) ($r->discount ?? 0);
            $total = max(0.0, ($qty * $harga) - $disc);
            $grouped[(int) $r->id_invoice][] = [
                'nama_produk' => trim((string) ($r->nama_barang ?: 'Produk / Jasa')),
                'tipe_barang' => trim((string) ($r->kode_barang ?? '')),
                'qty'         => $qty,
                'total_harga' => $total,
            ];
        }
        return $grouped;
    }

    private function fetchPoMasukRows($start, $end, $statusFilter)
    {
        $this->db->select("
            p.id_po,
            p.kode_masuk,
            p.no_po,
            p.tanggal_po,
            p.nama_customer,
            p.id_sales,
            p.nama_sales,
            p.nominal_subtotal,
            p.nominal_total_akhir,
            p.nominal_po,
            p.status,
            p.status_proses,
            p.is_visilab,
            u.nama AS user_nama,
            u.jabatan AS user_jabatan,
            u.id_divisi AS user_divisi,
            u.file_foto AS user_foto,
            u.is_active AS user_is_active
        ", false);
        $this->db->from('po_masuk p');
        // PO dengan sales "Teknisi" (737) dihitung sebagai After Sales (747)
        $this->db->join('pengguna u', 'u.pengguna_id = IF(p.id_sales = 737, 747, p.id_sales)', 'left', false);
        $this->db->where('p.deleted', 0);
        $this->db->where('p.tanggal_po >=', $start);
        $this->db->where('p.tanggal_po <=', $end);
        if ($statusFilter === 'selesai') {
            $this->db->where('p.status', 'sesuai');
        } else {
            $this->db->where('p.status !=', 'ditolak');
        }
        $this->db->order_by('p.tanggal_po', 'DESC');
        $this->db->order_by('p.id_po', 'DESC');
        $rows = $this->db->get()->result();

        $out = [];
        foreach ($rows as $r) {
            $grand = ((float) $r->nominal_total_akhir > 0) ? (float) $r->nominal_total_akhir : (float) $r->nominal_po;
            $dpp   = ((float) $r->nominal_subtotal > 0) ? (float) $r->nominal_subtotal : $grand;
            $namaMkt = !empty($r->user_nama) ? $r->user_nama : preg_replace('/\s*\([^)]*\)\s*$/', '', (string) $r->nama_sales);

            $out[] = [
                'ref_id'              => (int) $r->id_po,
                'kode'                => $r->kode_masuk ?: ('PO-' . $r->id_po),
                'no_po'               => $r->no_po ?: '-',
                'tanggal'             => $r->tanggal_po,
                'nama_customer'       => $r->nama_customer,
                'marketing_id'        => (int) $r->id_sales,
                'nama_marketing'      => trim((string) $namaMkt),
                'nama_sales_raw'      => trim((string) ($r->nama_sales ?? '')),
                'jabatan'             => (string) ($r->user_jabatan ?? ''),
                'foto_url'            => self::buildFotoUrl($r->user_foto ?? ''),
                'id_divisi'           => (int) ($r->user_divisi ?? 0),
                'is_active'           => (int) ($r->user_is_active ?? 0),
                'is_visilab'          => (int) ($r->is_visilab ?? 0),
                'nominal_dpp'         => $dpp,
                'nominal_grand_total' => $grand,
                'produk_ringkas'      => '',
                'status_label'        => $r->status_proses ?: strtoupper((string) $r->status),
                'detail_url'          => function_exists('encrypt') ? base_url('po_system/detail/' . encrypt($r->id_po)) : '',
            ];
        }
        return self::deduplicatePoRows($out);
    }

    /**
     * Deduplikasi PO dengan no_po yang sama agar tidak terhitung ganda pada omset.
     * Mempertahankan entri terbaru (ref_id / id_po terbesar); baris tanpa no_po valid ('', '-') tetap disimpan.
     */
    public static function deduplicatePoRows(array $rows)
    {
        $byNoPo = [];
        $result = [];
        foreach ($rows as $row) {
            $rawNoPo = trim((string) ($row['no_po'] ?? ''));
            $normKey = strtolower(preg_replace('/\s+/', ' ', $rawNoPo));
            if ($normKey === '' || $normKey === '-') {
                $result[] = $row;
                continue;
            }
            $rowId = (int) ($row['ref_id'] ?? $row['id_po'] ?? 0);
            if (!isset($byNoPo[$normKey])) {
                $byNoPo[$normKey] = count($result);
                $result[] = $row;
            } else {
                $existingIdx = $byNoPo[$normKey];
                $existingId  = (int) ($result[$existingIdx]['ref_id'] ?? $result[$existingIdx]['id_po'] ?? 0);
                if ($rowId > $existingId) {
                    $result[$existingIdx] = $row;
                }
            }
        }
        return $result;
    }

    private function fetchTargetAchievedRows($start, $end)
    {
        $this->db->select("
            t.id,
            t.tgl_achievement,
            t.nama_instansi,
            t.marketing_id,
            t.nama_unit,
            t.nilai_achievement,
            u.nama AS user_nama,
            u.jabatan AS user_jabatan,
            u.id_divisi AS user_divisi,
            u.file_foto AS user_foto,
            u.is_active AS user_is_active
        ", false);
        $this->db->from('marketing_target_penjualan t');
        $this->db->join('pengguna u', 'u.pengguna_id = t.marketing_id', 'left');
        $this->db->where('t.deleted', 0);
        $this->db->where('t.is_achieved', 1);
        $this->db->where('t.tgl_achievement >=', $start);
        $this->db->where('t.tgl_achievement <=', $end);
        $this->db->order_by('t.tgl_achievement', 'DESC');
        $rows = $this->db->get()->result();

        $out = [];
        foreach ($rows as $r) {
            $val = (float) $r->nilai_achievement;
            $out[] = [
                'ref_id'              => (int) $r->id,
                'kode'                => 'TRG-' . $r->id,
                'no_po'               => '-',
                'tanggal'             => $r->tgl_achievement,
                'nama_customer'       => $r->nama_instansi,
                'marketing_id'        => (int) $r->marketing_id,
                'nama_marketing'      => (string) ($r->user_nama ?? 'Marketing #' . $r->marketing_id),
                'jabatan'             => (string) ($r->user_jabatan ?? ''),
                'foto_url'            => self::buildFotoUrl($r->user_foto ?? ''),
                'id_divisi'           => (int) ($r->user_divisi ?? 0),
                'is_active'           => (int) ($r->user_is_active ?? 0),
                'is_visilab'          => ((int) $r->marketing_id === 754) ? 1 : 0,
                'nominal_dpp'         => $val,
                'nominal_grand_total' => $val,
                'produk_ringkas'      => (string) ($r->nama_unit ?? ''),
                'status_label'        => 'DEAL CLOSED',
                'detail_url'          => base_url('marketing_target'),
            ];
        }
        return $out;
    }

    private function fetchPoItemsGrouped(array $poIds)
    {
        if (empty($poIds)) {
            return [];
        }
        $rows = $this->db->select('id_po, nama_barang, tipe_barang, qty, harga_satuan, total_harga')
            ->from('po_masuk_item')
            ->where_in('id_po', $poIds)
            ->get()
            ->result();

        $grouped = [];
        foreach ($rows as $r) {
            $total = ((float) $r->total_harga > 0)
                ? (float) $r->total_harga
                : ((float) $r->qty * (float) $r->harga_satuan);
            $grouped[(int) $r->id_po][] = [
                'nama_produk' => (string) $r->nama_barang,
                'tipe_barang' => (string) ($r->tipe_barang ?? ''),
                'qty'         => (float) $r->qty,
                'total_harga' => $total,
            ];
        }
        return $grouped;
    }

    private function fetchTargetItemsGrouped(array $targetIds)
    {
        if (empty($targetIds)) {
            return [];
        }
        $rows = $this->db->select('target_id, nama_produk, harga_jual')
            ->from('marketing_target_produk')
            ->where_in('target_id', $targetIds)
            ->get()
            ->result();

        $grouped = [];
        foreach ($rows as $r) {
            $grouped[(int) $r->target_id][] = [
                'nama_produk' => (string) $r->nama_produk,
                'tipe_barang' => '',
                'qty'         => 1.0,
                'total_harga' => (float) $r->harga_jual,
            ];
        }
        return $grouped;
    }

    public static function buildFotoUrl($fileFoto)
    {
        $f = trim((string) $fileFoto);
        if ($f === '') {
            return '';
        }
        return function_exists('base_url') ? base_url('uploads/file_karyawan/foto/' . rawurlencode($f)) : ('uploads/file_karyawan/foto/' . rawurlencode($f));
    }

    /**
     * Determine whether a user belongs to the active marketing team.
     * Excludes inactive users and non-marketing roles (e.g. Teknisi, Akunting, Administrator).
     */
    public static function isMarketingPersonnel($penggunaId, $idDivisi, $jabatan = '', $isActive = 1, array $mappingMap = [])
    {
        $uid = (int) $penggunaId;
        if ($uid <= 0 || (int) $isActive !== 1) {
            return false;
        }
        if ((int) $idDivisi === 3 || isset($mappingMap[$uid])) {
            return true;
        }
        $jab = strtolower(trim((string) $jabatan));
        return (bool) preg_match('/\b(marketing|sales|medical\s*rep)/i', $jab);
    }

    /**
     * Pure scoring function for Best Performance Activity Acquisition:
     * New Calon Pelanggan = 1 poin, Penawaran = 2 poin, Presentasi/Demo = 3 poin.
     */
    public static function calculateActivityScore($prospectCount, $penawaranCount, $presentasiDemoCount)
    {
        $p  = max(0, (int) $prospectCount);
        $q  = max(0, (int) $penawaranCount);
        $pd = max(0, (int) $presentasiDemoCount);

        $poinProspect   = $p * self::ACTIVITY_POINT_PROSPECT;
        $poinPenawaran  = $q * self::ACTIVITY_POINT_PENAWARAN;
        $poinPresentasi = $pd * self::ACTIVITY_POINT_PRESENTASI_DEMO;

        return [
            'prospect'             => $p,
            'penawaran'            => $q,
            'presentasi_demo'      => $pd,
            'poin_prospect'        => $poinProspect,
            'poin_penawaran'       => $poinPenawaran,
            'poin_presentasi_demo' => $poinPresentasi,
            'total_poin'           => $poinProspect + $poinPenawaran + $poinPresentasi,
        ];
    }

    /**
     * Pure ranking function for Activity Acquisition rows.
     * Ties break in favor of higher Presentasi/Demo count (highest value activity).
     */
    public static function rankActivityRows(array $rows)
    {
        $totalAllPoin = 0;
        foreach ($rows as &$r) {
            $score = self::calculateActivityScore(
                $r['prospect'] ?? 0,
                $r['penawaran'] ?? 0,
                $r['presentasi_demo'] ?? 0
            );
            $r = array_merge($r, $score);
            $totalAllPoin += $score['total_poin'];
        }
        unset($r);

        usort($rows, function ($a, $b) {
            if ($b['total_poin'] !== $a['total_poin']) {
                return $b['total_poin'] <=> $a['total_poin'];
            }
            if ($b['presentasi_demo'] !== $a['presentasi_demo']) {
                return $b['presentasi_demo'] <=> $a['presentasi_demo'];
            }
            if ($b['penawaran'] !== $a['penawaran']) {
                return $b['penawaran'] <=> $a['penawaran'];
            }
            if ($b['prospect'] !== $a['prospect']) {
                return $b['prospect'] <=> $a['prospect'];
            }
            return strcasecmp((string) ($a['nama'] ?? ''), (string) ($b['nama'] ?? ''));
        });

        foreach ($rows as $idx => &$r) {
            $r['rank']           = $idx + 1;
            $r['rank_label']     = 'RANK ' . ($idx + 1);
            $r['pct_kontribusi'] = $totalAllPoin > 0 ? round(($r['total_poin'] / $totalAllPoin) * 100, 1) : 0.0;
        }
        unset($r);

        return $rows;
    }

    /**
     * Best Performance Activity Acquisition (real-time):
     * - New Calon Pelanggan (calonpelanggan): 1 poin
     * - Penawaran / FPP (fpp): 2 poin
     * - Presentasi & Demo (funnel progressfunnel IN (3,4) + mkt_daily_activities Demo/Presentasi): 3 poin
     */
    public function getActivityAcquisitionData(array $params)
    {
        $periode = in_array($params['periode'] ?? 'bulanan', ['harian', 'mingguan', 'bulanan', 'tahunan'], true) ? $params['periode'] : 'bulanan';
        $tahun   = (int) ($params['tahun'] ?? date('Y'));
        $bulan   = (int) ($params['bulan'] ?? date('n'));
        $minggu  = (int) ($params['minggu'] ?? 0);
        $tanggal = isset($params['tanggal']) ? trim((string) $params['tanggal']) : null;

        $range   = $this->getDateRange($periode, $tahun, $bulan, $minggu, $tanggal);
        $start   = $range['start'];
        $end     = $range['end'];
        $startDt = $start . ' 00:00:00';
        $endDt   = $end . ' 23:59:59';

        $agg = [];
        $addMetric = function ($uid, $field, $cnt) use (&$agg) {
            $id = (int) $uid;
            if ($id <= 0) {
                return;
            }
            // Agata (747) & akun generik CRO (72) digabung ke CRO (725)
            if (in_array($id, self::CRO_MEMBER_IDS, true)) {
                $id = self::GROUP_ID_CRO;
            }
            if (!isset($agg[$id])) {
                $agg[$id] = [
                    'marketing_id'    => $id,
                    'prospect'        => 0,
                    'penawaran'       => 0,
                    'presentasi_demo' => 0,
                ];
            }
            $agg[$id][$field] += (int) $cnt;
        };

        // 1. New Calon Pelanggan (1 poin)
        $prospectRows = $this->db->select('COALESCE(NULLIF(idmarketing, 0), pengguna_id) AS mkt_id, COUNT(*) AS cnt', false)
            ->from('calonpelanggan')
            ->where('deleted', 0)
            ->where('data_created >=', $startDt)
            ->where('data_created <=', $endDt)
            ->group_by('COALESCE(NULLIF(idmarketing, 0), pengguna_id)', false)
            ->get()
            ->result();
        foreach ($prospectRows as $r) {
            $addMetric($r->mkt_id, 'prospect', $r->cnt);
        }

        // 2. Penawaran / FPP (2 poin)
        $fppRows = $this->db->select('id_pengaju AS mkt_id, COUNT(*) AS cnt', false)
            ->from('fpp')
            ->where('status !=', 3)
            ->where('created_at >=', $startDt)
            ->where('created_at <=', $endDt)
            ->group_by('id_pengaju')
            ->get()
            ->result();
        foreach ($fppRows as $r) {
            $addMetric($r->mkt_id, 'penawaran', $r->cnt);
        }

        // 3a. Presentasi (3) & Demo (4) from funnel (3 poin)
        $funnelRows = $this->db->select('idmarketing AS mkt_id, COUNT(*) AS cnt', false)
            ->from('funnel')
            ->where('deleted', 0)
            ->where_in('progressfunnel', ['3', '4'])
            ->where('tanggal >=', $start)
            ->where('tanggal <=', $end)
            ->group_by('idmarketing')
            ->get()
            ->result();
        foreach ($funnelRows as $r) {
            $addMetric($r->mkt_id, 'presentasi_demo', $r->cnt);
        }

        // 3b. Presentasi & Demo from mkt_daily_activities if table exists (3 poin)
        if ($this->db->table_exists('mkt_daily_activities')) {
            $actRows = $this->db->select('activity_owner_id AS mkt_id, COUNT(*) AS cnt', false)
                ->from('mkt_daily_activities')
                ->where('deleted', 0)
                ->where("LOWER(activity_type) IN ('demo', 'presentasi', 'presentation', 'product demo')", null, false)
                ->where('actual_date >=', $start)
                ->where('actual_date <=', $end)
                ->group_by('activity_owner_id')
                ->get()
                ->result();
            foreach ($actRows as $r) {
                $addMetric($r->mkt_id, 'presentasi_demo', $r->cnt);
            }
        }

        // Resolve user details in a single batch query
        $userMap = [];
        if (!empty($agg)) {
            $ids = array_keys($agg);
            $uRows = $this->db->select('pengguna_id, nama, jabatan, id_divisi, file_foto, is_active')
                ->from('pengguna')
                ->where_in('pengguna_id', $ids)
                ->get()
                ->result();
            foreach ($uRows as $u) {
                $userMap[(int) $u->pengguna_id] = $u;
            }
        }

        $mappingMap = $this->getMappingMap();
        $list = [];
        foreach ($agg as $uid => $row) {
            $u = $userMap[$uid] ?? null;
            if (!$u || !self::isMarketingPersonnel($uid, (int) $u->id_divisi, (string) $u->jabatan, (int) $u->is_active, $mappingMap)) {
                continue;
            }
            $resolved = $this->resolveTypeAndUnit($uid, (string) $u->jabatan, (int) $u->id_divisi, $mappingMap);
            $list[] = [
                'marketing_id'    => $uid,
                'nama'            => ($u && trim((string) $u->nama) !== '') ? trim((string) $u->nama) : ('Marketing #' . $uid),
                'jabatan'         => ($u && trim((string) $u->jabatan) !== '') ? trim((string) $u->jabatan) : '-',
                'foto_url'        => self::buildFotoUrl($u ? ($u->file_foto ?? '') : ''),
                'type_marketing'  => $resolved['type_marketing'],
                'kantor_unit'     => $resolved['kantor_unit'],
                'prospect'        => $row['prospect'],
                'penawaran'       => $row['penawaran'],
                'presentasi_demo' => $row['presentasi_demo'],
            ];
        }

        $ranked = self::rankActivityRows($list);

        $totProspect   = 0;
        $totPenawaran  = 0;
        $totPresentasi = 0;
        $totPoinPros   = 0;
        $totPoinPen    = 0;
        $totPoinPres   = 0;
        $totPoinAll    = 0;
        foreach ($ranked as $r) {
            $totProspect   += $r['prospect'];
            $totPenawaran  += $r['penawaran'];
            $totPresentasi += $r['presentasi_demo'];
            $totPoinPros   += $r['poin_prospect'];
            $totPoinPen    += $r['poin_penawaran'];
            $totPoinPres   += $r['poin_presentasi_demo'];
            $totPoinAll    += $r['total_poin'];
        }

        return [
            'meta' => [
                'periode'       => $periode,
                'periode_label' => $range['label'],
                'date_start'    => $start,
                'date_end'      => $end,
                'server_time'   => date('d M Y H:i:s') . ' WIB',
            ],
            'points_schema' => [
                'prospect'        => self::ACTIVITY_POINT_PROSPECT,
                'penawaran'       => self::ACTIVITY_POINT_PENAWARAN,
                'presentasi_demo' => self::ACTIVITY_POINT_PRESENTASI_DEMO,
            ],
            'summary' => [
                'total_prospect'             => $totProspect,
                'total_penawaran'            => $totPenawaran,
                'total_presentasi_demo'      => $totPresentasi,
                'total_poin_prospect'        => $totPoinPros,
                'total_poin_penawaran'       => $totPoinPen,
                'total_poin_presentasi_demo' => $totPoinPres,
                'total_poin'                 => $totPoinAll,
                'pct_prospect'               => $totPoinAll > 0 ? round(($totPoinPros / $totPoinAll) * 100, 1) : 0.0,
                'pct_penawaran'              => $totPoinAll > 0 ? round(($totPoinPen / $totPoinAll) * 100, 1) : 0.0,
                'pct_presentasi_demo'        => $totPoinAll > 0 ? round(($totPoinPres / $totPoinAll) * 100, 1) : 0.0,
                'top_performer'              => !empty($ranked) ? $ranked[0] : null,
            ],
            'leaderboard' => $ranked,
        ];
    }
}
