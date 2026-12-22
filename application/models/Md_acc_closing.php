<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_closing
 * Modul 7:
 * - Penyusutan Aset Tetap Bulanan (sinkron tabel `aset` Office VYM)
 * - Auto-Jurnal Payroll Bulanan (sinkron tabel `salary_history` Office VYM)
 * - Revaluasi Kurs Valas Akhir Bulan (+ Auto-Reverse Tgl 1 Bulan Berikutnya)
 * - Tutup Buku Tahunan (Year-End Closing ke Ikhtisar L/R & Laba Ditahan)
 */
class Md_acc_closing extends CI_Model
{
    protected static $tablesChecked = false;
    public $lastSchemaError = '';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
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
        log_message('error', 'Md_acc_closing DDL failed: ' . $this->lastSchemaError);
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

        // 1. Non-destructive upgrade on `aset`
        $this->_addColumnsIfMissing('aset', [
            'kelompok_fiskal'          => "TINYINT(1) NOT NULL DEFAULT 1",
            'metode_penyusutan'        => "ENUM('GARIS_LURUS','SALDO_MENURUN') NOT NULL DEFAULT 'GARIS_LURUS'",
            'umur_bulan'               => "INT(11) NOT NULL DEFAULT 48",
            'nilai_residu'             => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'akumulasi_awal'           => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'id_coa_aset'              => "INT(11) UNSIGNED NULL DEFAULT NULL",
            'id_coa_akum_penyusutan'   => "INT(11) UNSIGNED NULL DEFAULT NULL",
            'id_coa_beban_penyusutan'  => "INT(11) UNSIGNED NULL DEFAULT NULL",
            'is_disusutkan'            => "TINYINT(1) NOT NULL DEFAULT 1",
        ]);

        // 2. acc_aset_penyusutan
        if (!$this->_tableExistsDirect('acc_aset_penyusutan')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_aset_penyusutan` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_aset` INT(11) NOT NULL,
                `tahun` SMALLINT(4) NOT NULL,
                `bulan` TINYINT(2) NOT NULL,
                `tgl_penyusutan` DATE NOT NULL,
                `metode` VARCHAR(20) NOT NULL DEFAULT 'GARIS_LURUS',
                `nilai_perolehan` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `nilai_buku_awal` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `beban_penyusutan_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `akumulasi_akhir` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `nilai_buku_akhir` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `status` ENUM('POSTED','VOID') NOT NULL DEFAULT 'POSTED',
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_acc_ap_aset_tb` (`id_aset`, `tahun`, `bulan`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 3. acc_payroll_posting
        if (!$this->_tableExistsDirect('acc_payroll_posting')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_payroll_posting` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `tahun` SMALLINT(4) NOT NULL,
                `bulan` TINYINT(2) NOT NULL,
                `tgl_posting` DATE NOT NULL,
                `jumlah_karyawan` INT(11) NOT NULL DEFAULT 0,
                `total_bruto_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_pph21_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_bpjs_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_potongan_lain_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_gaji_bersih_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `id_coa_beban_gaji` INT(11) UNSIGNED NULL DEFAULT NULL,
                `id_coa_kredit_bayar` INT(11) UNSIGNED NULL DEFAULT NULL,
                `status` ENUM('POSTED','VOID') NOT NULL DEFAULT 'POSTED',
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `catatan` TEXT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `void_by` INT(11) NULL DEFAULT NULL,
                `void_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_acc_pay_tb` (`tahun`, `bulan`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 4. acc_revaluasi_kurs
        if (!$this->_tableExistsDirect('acc_revaluasi_kurs')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_revaluasi_kurs` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_dokumen` VARCHAR(60) NOT NULL,
                `tahun` SMALLINT(4) NOT NULL,
                `bulan` TINYINT(2) NOT NULL,
                `tgl_revaluasi` DATE NOT NULL,
                `tgl_auto_reverse` DATE NULL DEFAULT NULL,
                `currency_code` VARCHAR(20) NOT NULL DEFAULT 'MULTI',
                `kurs_tutup_buku` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `total_laba_unreal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_rugi_unreal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `net_selisih_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `detail_json` LONGTEXT NULL,
                `status` ENUM('POSTED','VOID') NOT NULL DEFAULT 'POSTED',
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `id_jurnal_reverse` INT(11) UNSIGNED NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `void_by` INT(11) NULL DEFAULT NULL,
                `void_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_rev_no` (`no_dokumen`),
                KEY `idx_acc_rev_tb` (`tahun`, `bulan`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 5. acc_divisi (Cost Center / Divisi)
        if (!$this->_tableExistsDirect('acc_divisi')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_divisi` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode_divisi` VARCHAR(30) NOT NULL,
                `nama_divisi` VARCHAR(120) NOT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_div_kode` (`kode_divisi`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }
        if ($this->db->count_all_results('acc_divisi') === 0) {
            $now = date('Y-m-d H:i:s');
            $this->db->insert_batch('acc_divisi', [
                ['kode_divisi' => 'PUSAT',   'nama_divisi' => 'Divisi Alkes Kantor Pusat',     'is_active' => 1, 'created_at' => $now],
                ['kode_divisi' => 'VISILAB', 'nama_divisi' => 'Divisi Kalibrasi & Lab Visilab', 'is_active' => 1, 'created_at' => $now],
                ['kode_divisi' => 'UMUM',    'nama_divisi' => 'Operasional & Umum',             'is_active' => 1, 'created_at' => $now],
            ]);
        }

        $db->db_debug        = $origDebug;
        self::$tablesChecked = true;
        return true;
    }

    /* =========================================================================
       PURE STATIC HELPERS (UNIT-TESTABLE WITHOUT DB)
       ========================================================================= */

    /**
     * Monthly Fixed Asset Depreciation (Garis Lurus / Saldo Menurun), clamped at Nilai Residu.
     */
    public static function calculateMonthlyDepreciation(
        $hargaPerolehan,
        $nilaiResidu,
        $umurBulan,
        $akumulasiSebelumnya,
        $metode = 'GARIS_LURUS'
    ) {
        $cost    = round(max(0.0, (float) $hargaPerolehan), 2);
        $residu  = round(max(0.0, min($cost, (float) $nilaiResidu)), 2);
        $akum    = round(max(0.0, (float) $akumulasiSebelumnya), 2);
        $months  = (int) $umurBulan;

        $nbAwal  = round(max(0.0, $cost - $akum), 2);
        $maxDep  = round(max(0.0, $nbAwal - $residu), 2);

        if ($cost <= 0 || $months <= 0 || $maxDep <= 0.009) {
            return [
                'beban'            => 0.0,
                'nilai_buku_awal'  => $nbAwal,
                'akumulasi_akhir'  => $akum,
                'nilai_buku_akhir' => $nbAwal,
            ];
        }

        $m = strtoupper(trim((string) $metode));
        if ($m === 'SALDO_MENURUN') {
            $raw = round($nbAwal * (2.0 / $months), 2);
        } else {
            $raw = round(($cost - $residu) / $months, 2);
        }

        $beban   = round(min(max(0.0, $raw), $maxDep), 2);
        $akumEnd = round($akum + $beban, 2);
        $nbEnd   = round(max($residu, $cost - $akumEnd), 2);

        return [
            'beban'            => $beban,
            'nilai_buku_awal'  => $nbAwal,
            'akumulasi_akhir'  => $akumEnd,
            'nilai_buku_akhir' => $nbEnd,
        ];
    }

    /**
     * Foreign Currency Month-End Revaluation Line:
     * - For ASSET (Cash/Bank Valas, AR Valas): rising kurs -> Unrealized Gain.
     * - For LIABILITY (AP Valas): rising kurs -> Unrealized Loss.
     */
    public static function calculateFxRevaluationLine($accountNature, $saldoOrig, $saldoBukuIdr, $kursTutupBuku)
    {
        $orig      = round((float) $saldoOrig, 2);
        $bookIdr   = round((float) $saldoBukuIdr, 2);
        $kurs      = max(0.0, (float) $kursTutupBuku);
        $nilaiBaru = round($orig * $kurs, 2);
        $rawDiff   = round($nilaiBaru - $bookIdr, 2);
        $signed    = (strtoupper(trim((string) $accountNature)) === 'LIABILITY') ? -$rawDiff : $rawDiff;

        return [
            'nilai_baru_idr' => $nilaiBaru,
            'selisih_idr'    => $signed,
            'laba_unreal'    => $signed > 0 ? $signed : 0.0,
            'rugi_unreal'    => $signed < 0 ? abs($signed) : 0.0,
        ];
    }

    /* =========================================================================
       PENYUSUTAN ASET TETAP (SYNC `aset` TABLE)
       ========================================================================= */

    public function getDefaultAssetCoas()
    {
        $find = function ($kode) {
            $r = $this->db->select('id, kode_akun, nama_akun')->where('kode_akun', $kode)->get('acc_coa')->row();
            return $r ? (int) $r->id : null;
        };
        return [
            'akum'  => $find('1-2203') ?: $find('1-2201'),
            'beban' => $find('6-2001'),
        ];
    }

    public function getAssetsWithDepreciationPreview($tahun, $bulan)
    {
        $tahun = (int) $tahun;
        $bulan = (int) $bulan;
        if (!$this->_tableExistsDirect('aset')) {
            return [];
        }

        $endDate = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $tahun, $bulan)));
        $assets  = $this->db->select('a.*')
            ->from('aset a')
            ->where('(a.dijual IS NULL OR a.dijual != 2)', null, false)
            ->order_by('a.kategori', 'ASC')
            ->order_by('a.nama', 'ASC')
            ->get()
            ->result();

        $defs = $this->getDefaultAssetCoas();
        $out  = [];

        foreach ($assets as $a) {
            $perolehan = Md_acc_core::parseMoney($a->nilai ?? 0);
            $akumDbRow = $this->db->select('COALESCE(SUM(beban_penyusutan_idr), 0) AS s', false)
                ->where('id_aset', (int) $a->id)
                ->where('status', 'POSTED')
                ->where('((tahun * 100) + bulan) <', ($tahun * 100) + $bulan)
                ->get('acc_aset_penyusutan')->row();
            $akumPrior = round((float) ($a->akumulasi_awal ?? 0) + ($akumDbRow ? (float) $akumDbRow->s : 0.0), 2);

            $postedCur = $this->db->select('ap.*, jh.no_jurnal')
                ->from('acc_aset_penyusutan ap')
                ->join('acc_jurnal_header jh', 'jh.id = ap.id_jurnal', 'left')
                ->where('ap.id_aset', (int) $a->id)
                ->where('ap.tahun', $tahun)
                ->where('ap.bulan', $bulan)
                ->where('ap.status', 'POSTED')
                ->get()->row();

            $eligibleDate = (empty($a->tgl_pembelian) || $a->tgl_pembelian === '0000-00-00' || $a->tgl_pembelian <= $endDate);
            $calc = ($a->is_disusutkan && $eligibleDate)
                ? self::calculateMonthlyDepreciation($perolehan, $a->nilai_residu ?? 0, $a->umur_bulan ?? 48, $akumPrior, $a->metode_penyusutan ?? 'GARIS_LURUS')
                : ['beban' => 0.0, 'nilai_buku_awal' => round(max(0, $perolehan - $akumPrior), 2), 'akumulasi_akhir' => $akumPrior, 'nilai_buku_akhir' => round(max(0, $perolehan - $akumPrior), 2)];

            $a->nilai_perolehan_num  = $perolehan;
            $a->akumulasi_sebelumnya = $akumPrior;
            $a->preview_beban        = $postedCur ? (float) $postedCur->beban_penyusutan_idr : $calc['beban'];
            $a->nilai_buku_akhir     = $postedCur ? (float) $postedCur->nilai_buku_akhir : $calc['nilai_buku_akhir'];
            $a->is_posted_period     = (bool) $postedCur;
            $a->no_jurnal_period     = $postedCur ? $postedCur->no_jurnal : null;
            $a->eff_coa_akum         = !empty($a->id_coa_akum_penyusutan) ? (int) $a->id_coa_akum_penyusutan : $defs['akum'];
            $a->eff_coa_beban        = !empty($a->id_coa_beban_penyusutan) ? (int) $a->id_coa_beban_penyusutan : $defs['beban'];
            $out[] = $a;
        }
        return $out;
    }

    public function updateAssetConfig($idAset, array $d)
    {
        $this->db->where('id', (int) $idAset)->update('aset', [
            'kelompok_fiskal'         => max(1, min(4, (int) ($d['kelompok_fiskal'] ?? 1))),
            'metode_penyusutan'       => strtoupper((string) ($d['metode_penyusutan'] ?? 'GARIS_LURUS')) === 'SALDO_MENURUN' ? 'SALDO_MENURUN' : 'GARIS_LURUS',
            'umur_bulan'              => max(1, (int) ($d['umur_bulan'] ?? 48)),
            'nilai_residu'            => round(max(0, (float) ($d['nilai_residu'] ?? 0)), 2),
            'akumulasi_awal'          => round(max(0, (float) ($d['akumulasi_awal'] ?? 0)), 2),
            'id_coa_aset'             => !empty($d['id_coa_aset']) ? (int) $d['id_coa_aset'] : null,
            'id_coa_akum_penyusutan'  => !empty($d['id_coa_akum_penyusutan']) ? (int) $d['id_coa_akum_penyusutan'] : null,
            'id_coa_beban_penyusutan' => !empty($d['id_coa_beban_penyusutan']) ? (int) $d['id_coa_beban_penyusutan'] : null,
            'is_disusutkan'           => isset($d['is_disusutkan']) && (int) $d['is_disusutkan'] === 0 ? 0 : 1,
        ]);
        return true;
    }

    public function postMonthlyDepreciation($tahun, $bulan, $userId, $accEngine)
    {
        $tahun = (int) $tahun;
        $bulan = (int) $bulan;
        $tgl   = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $tahun, $bulan)));

        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $rows = $this->getAssetsWithDepreciationPreview($tahun, $bulan);
        $toPost = [];
        $debitByCoa  = [];
        $creditByCoa = [];
        $totalDep    = 0.0;

        foreach ($rows as $a) {
            if ($a->is_posted_period || (int) $a->is_disusutkan !== 1 || (float) $a->preview_beban <= 0.009) {
                continue;
            }
            if (empty($a->eff_coa_beban) || empty($a->eff_coa_akum)) {
                return ['ok' => false, 'error' => 'Akun COA Beban / Akumulasi Penyusutan (6-2001 / 1-2203) tidak ditemukan.'];
            }
            $amt = round((float) $a->preview_beban, 2);
            $totalDep = round($totalDep + $amt, 2);
            $debitByCoa[$a->eff_coa_beban]  = round(($debitByCoa[$a->eff_coa_beban] ?? 0) + $amt, 2);
            $creditByCoa[$a->eff_coa_akum]  = round(($creditByCoa[$a->eff_coa_akum] ?? 0) + $amt, 2);
            $toPost[] = $a;
        }

        if (empty($toPost)) {
            return ['ok' => false, 'error' => 'Tidak ada aset yang perlu disusutkan (atau semua sudah diposting untuk periode ini).'];
        }

        $jLines = [];
        foreach ($debitByCoa as $cid => $amt) {
            $jLines[] = ['id_coa' => (int) $cid, 'debit_idr' => $amt, 'kredit_idr' => 0, 'keterangan' => sprintf('Beban Penyusutan Aset %02d/%04d', $bulan, $tahun)];
        }
        foreach ($creditByCoa as $cid => $amt) {
            $jLines[] = ['id_coa' => (int) $cid, 'debit_idr' => 0, 'kredit_idr' => $amt, 'keterangan' => sprintf('Akum. Penyusutan Aset %02d/%04d', $bulan, $tahun)];
        }

        $this->db->trans_begin();
        $jRes = $accEngine->postJournal([
            'tgl_jurnal'   => $tgl,
            'sumber_modul' => 'PENYUSUTAN_ASET',
            'sumber_id'    => ($tahun * 100) + $bulan,
            'sumber_no'    => sprintf('DEP/%04d/%02d', $tahun, $bulan),
            'deskripsi'    => sprintf('Penyusutan Aset Tetap Bulanan (%d aset) Periode %02d/%04d', count($toPost), $bulan, $tahun),
            'is_auto'      => 1,
            'created_by'   => $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }

        $now = date('Y-m-d H:i:s');
        $inserts = [];
        foreach ($toPost as $a) {
            $nbAwal = round(max(0.0, $a->nilai_perolehan_num - $a->akumulasi_sebelumnya), 2);
            $inserts[] = [
                'id_aset'              => (int) $a->id,
                'tahun'                => $tahun,
                'bulan'                => $bulan,
                'tgl_penyusutan'       => $tgl,
                'metode'               => $a->metode_penyusutan ?? 'GARIS_LURUS',
                'nilai_perolehan'      => $a->nilai_perolehan_num,
                'nilai_buku_awal'      => $nbAwal,
                'beban_penyusutan_idr' => $a->preview_beban,
                'akumulasi_akhir'      => round($a->akumulasi_sebelumnya + $a->preview_beban, 2),
                'nilai_buku_akhir'     => $a->nilai_buku_akhir,
                'id_jurnal'            => (int) $jRes['id_jurnal'],
                'status'               => 'POSTED',
                'created_by'           => $userId,
                'created_at'           => $now,
            ];
        }
        $this->db->insert_batch('acc_aset_penyusutan', $inserts);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan penyusutan aset.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'count' => count($inserts), 'total' => $totalDep, 'no_jurnal' => $jRes['no_jurnal']];
    }

    public function voidMonthlyDepreciation($tahun, $bulan, $reason, $userId, $accEngine)
    {
        $rows = $this->db->where('tahun', (int) $tahun)->where('bulan', (int) $bulan)->where('status', 'POSTED')->get('acc_aset_penyusutan')->result();
        if (empty($rows)) {
            return ['ok' => false, 'error' => 'Belum ada penyusutan berstatus POSTED pada periode tersebut.'];
        }

        $this->db->trans_begin();
        $jIds = [];
        foreach ($rows as $r) {
            if (!empty($r->id_jurnal)) {
                $jIds[(int) $r->id_jurnal] = $r->tgl_penyusutan;
            }
        }
        foreach ($jIds as $jid => $tgl) {
            $vRes = $accEngine->voidJournal($jid, $reason, $tgl, false);
            if (!$vRes['ok']) {
                $this->db->trans_rollback();
                return $vRes;
            }
        }
        $this->db->where('tahun', (int) $tahun)->where('bulan', (int) $bulan)->where('status', 'POSTED')->update('acc_aset_penyusutan', ['status' => 'VOID']);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal void penyusutan aset.'];
        }
        $this->db->trans_commit();
        return ['ok' => true];
    }

    /* =========================================================================
       AUTO-JURNAL PAYROLL (`salary_history`)
       ========================================================================= */

    public function previewMonthlyPayroll($tahun, $bulan)
    {
        $tahun = (int) $tahun;
        $bulan = (int) $bulan;

        $posted = $this->db->select('pp.*, jh.no_jurnal')
            ->from('acc_payroll_posting pp')
            ->join('acc_jurnal_header jh', 'jh.id = pp.id_jurnal', 'left')
            ->where('pp.tahun', $tahun)->where('pp.bulan', $bulan)->where('pp.status', 'POSTED')
            ->get()->row();

        $summary = [
            'tahun' => $tahun, 'bulan' => $bulan, 'jumlah_karyawan' => 0,
            'total_bruto' => 0.0, 'total_pph21' => 0.0, 'total_bpjs' => 0.0,
            'total_bpjs_perusahaan' => 0.0,
            'total_potongan_lain' => 0.0, 'total_net_pay' => 0.0,
            'already_posted' => (bool) $posted, 'posted_row' => $posted,
        ];

        if (!$this->_tableExistsDirect('salary_history')) {
            return $summary;
        }

        $fields = array_flip($this->db->list_fields('salary_history'));
        $rows = $this->db->where('tahun', $tahun)->where('bulan', $bulan)->get('salary_history')->result();

        foreach ($rows as $r) {
            $summary['jumlah_karyawan']++;
            $bruto = isset($fields['totalpendapatan'])
                ? (float) $r->totalpendapatan
                : ((float) ($r->gajipokok ?? 0) + (float) ($r->tunjangankonsumsi ?? 0) + (float) ($r->tunjangankinerja ?? 0) + (float) ($r->tunjangankomunikasi ?? 0) + (float) ($r->tunjangantransport ?? 0) + (float) ($r->tunjanganjabatan ?? 0) + (float) ($r->bonus ?? 0));
            $pph21   = (float) ($r->pph21 ?? 0);
            $bpjsKes = (float) ($r->bpjskesehatan ?? 0);
            $bpjsTk  = (float) ($r->bpjstk ?? 0);
            $bpjs    = $bpjsKes + $bpjsTk;
            // Employer BPJS: prefer explicit stored columns if >0, else statutory ratio (4% Kes vs 1% emp; 4.24% TK JKK/JKM/JHT vs 2% emp)
            $bpjsEmpCo = (float) ($r->bpjskperusahaan ?? 0) + (float) ($r->bpjstkperusahaan ?? 0);
            if ($bpjsEmpCo <= 0.0 && $bpjs > 0.0) {
                $bpjsEmpCo = round(($bpjsKes * 4.0) + ($bpjsTk * 2.12), 2);
            }
            $pot = (float) ($r->potonganlainnya ?? 0);

            $summary['total_bruto']           = round($summary['total_bruto'] + $bruto, 2);
            $summary['total_pph21']           = round($summary['total_pph21'] + $pph21, 2);
            $summary['total_bpjs']            = round($summary['total_bpjs'] + $bpjs, 2);
            $summary['total_bpjs_perusahaan'] = round($summary['total_bpjs_perusahaan'] + $bpjsEmpCo, 2);
            $summary['total_potongan_lain']   = round($summary['total_potongan_lain'] + $pot, 2);
        }
        $summary['total_net_pay'] = round(max(0.0, $summary['total_bruto'] - $summary['total_pph21'] - $summary['total_bpjs'] - $summary['total_potongan_lain']), 2);

        return $summary;
    }

    public function postMonthlyPayroll($tahun, $bulan, $idCoaBeban, $idCoaKredit, $catatan, $userId, $accEngine, $tglPosting = null)
    {
        $tahun = (int) $tahun;
        $bulan = (int) $bulan;
        $prev  = $this->previewMonthlyPayroll($tahun, $bulan);

        if ($prev['already_posted']) {
            return ['ok' => false, 'error' => "Payroll periode {$bulan}/{$tahun} sudah diposting sebelumnya ({$prev['posted_row']->no_jurnal})."];
        }
        if ($prev['jumlah_karyawan'] <= 0 || $prev['total_bruto'] <= 0) {
            return ['ok' => false, 'error' => "Tidak ditemukan data `salary_history` bernilai > 0 pada periode {$bulan}/{$tahun}."];
        }

        $tgl = !empty($tglPosting)
            ? date('Y-m-d', strtotime((string) $tglPosting))
            : date('Y-m-25', strtotime(sprintf('%04d-%02d-01', $tahun, $bulan)));
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $coaBebanGaji = (int) $idCoaBeban ?: (int) ($this->db->select('id')->where('kode_akun', '6-1001')->get('acc_coa')->row()->id ?? 0);
        $coaKredit    = (int) $idCoaKredit ?: (int) ($this->db->select('id')->where('kode_akun', '2-1201')->get('acc_coa')->row()->id ?? 0);
        if (!$coaBebanGaji || !$coaKredit) {
            return ['ok' => false, 'error' => 'COA Beban Gaji (6-1001) atau akun lawan Kredit tidak ditemukan.'];
        }
        $coaPph21     = $accEngine->getDefaultCoaId('coa_hutang_pph21');
        $coaBpjsBbnR  = $this->db->select('id')->where('kode_akun', '6-1002')->get('acc_coa')->row();
        $coaBpjsBbn   = $coaBpjsBbnR ? (int) $coaBpjsBbnR->id : $coaBebanGaji;
        $coaBpjsRow   = $this->db->select('id')->where('kode_akun', '2-1202')->get('acc_coa')->row();
        $coaBpjs      = $coaBpjsRow ? (int) $coaBpjsRow->id : $coaKredit;
        $coaPotRow    = $this->db->select('id')->where('kode_akun', '1-1301')->get('acc_coa')->row();
        $coaPot       = $coaPotRow ? (int) $coaPotRow->id : $coaKredit;

        $jLines = [
            ['id_coa' => $coaBebanGaji, 'debit_idr' => $prev['total_bruto'], 'kredit_idr' => 0, 'keterangan' => sprintf('Beban Gaji & Tunjangan (%d Pegawai) %02d/%04d', $prev['jumlah_karyawan'], $bulan, $tahun)],
        ];
        // Book statutory Employer BPJS expense (6-1002) & liability (2-1202)
        if ($prev['total_bpjs_perusahaan'] > 0 && $coaBpjsBbn && $coaBpjs) {
            $jLines[] = ['id_coa' => $coaBpjsBbn, 'debit_idr' => $prev['total_bpjs_perusahaan'], 'kredit_idr' => 0, 'keterangan' => sprintf('Beban Iuran BPJS Perusahaan %02d/%04d', $bulan, $tahun)];
            $jLines[] = ['id_coa' => $coaBpjs, 'debit_idr' => 0, 'kredit_idr' => $prev['total_bpjs_perusahaan'], 'keterangan' => sprintf('Hutang Iuran BPJS Perusahaan %02d/%04d', $bulan, $tahun)];
        }
        // Handle both normal PPh 21 withholding (>0) and December TER over-withholding refund (<0)
        if ($prev['total_pph21'] > 0 && $coaPph21) {
            $jLines[] = ['id_coa' => $coaPph21, 'debit_idr' => 0, 'kredit_idr' => $prev['total_pph21'], 'keterangan' => sprintf('Hutang PPh 21 Karyawan %02d/%04d', $bulan, $tahun)];
        } elseif ($prev['total_pph21'] < 0 && $coaPph21) {
            $jLines[] = ['id_coa' => $coaPph21, 'debit_idr' => abs($prev['total_pph21']), 'kredit_idr' => 0, 'keterangan' => sprintf('Koreksi Lebih Potong PPh 21 (Desember) %02d/%04d', $bulan, $tahun)];
        }
        if ($prev['total_bpjs'] > 0 && $coaBpjs) {
            $jLines[] = ['id_coa' => $coaBpjs, 'debit_idr' => 0, 'kredit_idr' => $prev['total_bpjs'], 'keterangan' => sprintf('Hutang Iuran BPJS Karyawan %02d/%04d', $bulan, $tahun)];
        }
        if ($prev['total_potongan_lain'] > 0 && $coaPot) {
            $jLines[] = ['id_coa' => $coaPot, 'debit_idr' => 0, 'kredit_idr' => $prev['total_potongan_lain'], 'keterangan' => sprintf('Potongan Kasbon / Lainnya %02d/%04d', $bulan, $tahun)];
        }
        // Balance net take-home pay strictly against total debits minus other credits
        $sumDr = 0.0;
        $sumCr = 0.0;
        foreach ($jLines as $jl) {
            $sumDr = round($sumDr + (float) $jl['debit_idr'], 2);
            $sumCr = round($sumCr + (float) $jl['kredit_idr'], 2);
        }
        $sisaNet = round($sumDr - $sumCr, 2);
        if ($sisaNet > 0.009) {
            $jLines[] = ['id_coa' => $coaKredit, 'debit_idr' => 0, 'kredit_idr' => $sisaNet, 'keterangan' => sprintf('Pembayaran / Hutang Gaji Bersih %02d/%04d', $bulan, $tahun)];
        }

        $this->db->trans_begin();
        $jRes = $accEngine->postJournal([
            'tgl_jurnal'   => $tgl,
            'sumber_modul' => 'PAYROLL',
            'sumber_id'    => ($tahun * 100) + $bulan,
            'sumber_no'    => sprintf('PAY/%04d/%02d', $tahun, $bulan),
            'deskripsi'    => sprintf('Auto-Jurnal Payroll Bulanan (%d Pegawai) %02d/%04d', $prev['jumlah_karyawan'], $bulan, $tahun),
            'is_auto'      => 1,
            'created_by'   => $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }

        $this->db->insert('acc_payroll_posting', [
            'tahun'                   => $tahun,
            'bulan'                   => $bulan,
            'tgl_posting'             => $tgl,
            'jumlah_karyawan'         => $prev['jumlah_karyawan'],
            'total_bruto_idr'         => $prev['total_bruto'],
            'total_pph21_idr'         => $prev['total_pph21'],
            'total_bpjs_idr'          => $prev['total_bpjs'],
            'total_potongan_lain_idr' => $prev['total_potongan_lain'],
            'total_gaji_bersih_idr'   => $prev['total_net_pay'],
            'id_coa_beban_gaji'       => $coaBebanGaji,
            'id_coa_kredit_bayar'     => $coaKredit,
            'status'                  => 'POSTED',
            'id_jurnal'               => (int) $jRes['id_jurnal'],
            'catatan'                 => $catatan ?: null,
            'created_by'              => $userId,
            'created_at'              => date('Y-m-d H:i:s'),
        ]);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan posting payroll.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_jurnal' => $jRes['no_jurnal']];
    }

    public function voidMonthlyPayroll($id, $reason, $userId, $accEngine)
    {
        $row = $this->db->where('id', (int) $id)->get('acc_payroll_posting')->row();
        if (!$row || $row->status === 'VOID') {
            return ['ok' => false, 'error' => 'Data posting payroll tidak ditemukan atau sudah VOID.'];
        }
        $this->db->trans_begin();
        if (!empty($row->id_jurnal)) {
            $vRes = $accEngine->voidJournal((int) $row->id_jurnal, $reason, $row->tgl_posting, false);
            if (!$vRes['ok']) {
                $this->db->trans_rollback();
                return $vRes;
            }
        }
        $this->db->where('id', (int) $id)->update('acc_payroll_posting', ['status' => 'VOID', 'void_by' => $userId, 'void_at' => date('Y-m-d H:i:s')]);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal membatalkan posting payroll.'];
        }
        $this->db->trans_commit();
        return ['ok' => true];
    }

    /* =========================================================================
       REVALUASI KURS VALAS AKHIR BULAN (+ AUTO-REVERSE TGL 1)
       ========================================================================= */

    public function previewFxRevaluation($tahun, $bulan, array $kursOverride = [])
    {
        $tahun   = (int) $tahun;
        $bulan   = (int) $bulan;
        $endDate = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $tahun, $bulan)));

        $currs = $this->md_acc_core->getMataUangList(true);
        $kursMap = [];
        foreach ($currs as $c) {
            if ($c->kode === 'IDR') {
                continue;
            }
            if (!empty($kursOverride[$c->kode]) && (float) $kursOverride[$c->kode] > 0) {
                $kursMap[$c->kode] = (float) $kursOverride[$c->kode];
            } else {
                $k = $this->md_acc_core->getLatestKurs($c->kode, $endDate, 'TUTUP_BUKU');
                $kursMap[$c->kode] = $k > 1 ? $k : (float) $c->kurs_terakhir;
            }
        }

        $items   = [];
        $totLaba = 0.0;
        $totRugi = 0.0;

        // 1. Foreign Cash & Bank COA balances
        $fxCoas = $this->db->where('tipe_akun', 'KAS_BANK')->where('is_header', 0)->where('currency_code !=', 'IDR')->get('acc_coa')->result();
        foreach ($fxCoas as $fc) {
            $bal = $this->db->select("COALESCE(SUM(jd.debit_orig - jd.kredit_orig), 0) AS orig, COALESCE(SUM(jd.debit_idr - jd.kredit_idr), 0) AS idr", false)
                ->from('acc_jurnal_detail jd')
                ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
                ->where('jd.id_coa', (int) $fc->id)
                ->where('jh.status', 'POSTED')
                ->where('jh.tgl_jurnal <=', $endDate)
                ->get()->row();
            $orig = $bal ? round((float) $bal->orig, 2) : 0.0;
            $idr  = $bal ? round((float) $bal->idr, 2) : 0.0;
            if (abs($orig) <= 0.009) {
                continue;
            }
            $kTutup = $kursMap[$fc->currency_code] ?? 1.0;
            $calc   = self::calculateFxRevaluationLine('ASSET', $orig, $idr, $kTutup);
            if (abs($calc['selisih_idr']) > 0.009) {
                $totLaba = round($totLaba + $calc['laba_unreal'], 2);
                $totRugi = round($totRugi + $calc['rugi_unreal'], 2);
                $items[] = [
                    'kategori' => 'KAS_BANK', 'nature' => 'ASSET', 'id_coa' => (int) $fc->id,
                    'label' => $fc->kode_akun . ' - ' . $fc->nama_akun,
                    'currency_code' => $fc->currency_code, 'kurs_tutup' => $kTutup,
                    'saldo_orig' => $orig, 'saldo_buku_idr' => $idr,
                    'nilai_baru_idr' => $calc['nilai_baru_idr'], 'selisih_idr' => $calc['selisih_idr'],
                ];
            }
        }

        // 2. Open Foreign AR (`invoice`)
        $this->load->model('Md_acc_sales', 'md_acc_sales');
        if (
            $this->_tableExistsDirect('invoice')
            && $this->_colExistsDirect('invoice', 'currency_code')
            && $this->_colExistsDirect('invoice', 'sisa_piutang_dec')
            && $this->_colExistsDirect('invoice', 'status_posting')
        ) {
            $arRows = $this->db->select('currency_code, SUM(sisa_piutang_dec) AS orig, SUM(sisa_piutang_dec * kurs) AS idr', false)
                ->from('invoice')
                ->where('status', 1)->where('status_posting', 'POSTED')
                ->where('currency_code !=', 'IDR')->where('sisa_piutang_dec >', 0.01)
                ->where('tgl_invoice <=', $endDate)
                ->group_by('currency_code')
                ->get()->result();
            $coaAr = $this->db->select('id')->where('kode_akun', '1-1202')->get('acc_coa')->row();
            $coaArId = $coaAr ? (int) $coaAr->id : (int) ($this->md_acc_core->getPengaturan()->coa_piutang_usaha ?? 0);
            foreach ($arRows as $ar) {
                $kTutup = $kursMap[$ar->currency_code] ?? 1.0;
                $calc   = self::calculateFxRevaluationLine('ASSET', $ar->orig, $ar->idr, $kTutup);
                if (abs($calc['selisih_idr']) > 0.009 && $coaArId) {
                    $totLaba = round($totLaba + $calc['laba_unreal'], 2);
                    $totRugi = round($totRugi + $calc['rugi_unreal'], 2);
                    $items[] = [
                        'kategori' => 'PIUTANG_AR', 'nature' => 'ASSET', 'id_coa' => $coaArId,
                        'label' => 'Piutang Usaha Valas (' . $ar->currency_code . ')',
                        'currency_code' => $ar->currency_code, 'kurs_tutup' => $kTutup,
                        'saldo_orig' => round((float) $ar->orig, 2), 'saldo_buku_idr' => round((float) $ar->idr, 2),
                        'nilai_baru_idr' => $calc['nilai_baru_idr'], 'selisih_idr' => $calc['selisih_idr'],
                    ];
                }
            }
        }

        // 3. Open Foreign AP (`acc_pembelian`)
        if ($this->_tableExistsDirect('acc_pembelian')) {
            $apRows = $this->db->select('currency_code, SUM(sisa_hutang_orig) AS orig, SUM(sisa_hutang_orig * kurs) AS idr', false)
                ->from('acc_pembelian')
                ->where('status_posting', 'POSTED')
                ->where('currency_code !=', 'IDR')->where('sisa_hutang_orig >', 0.01)
                ->where('tgl_bill <=', $endDate)
                ->group_by('currency_code')
                ->get()->result();
            $coaAp = $this->db->select('id')->where('kode_akun', '2-1102')->get('acc_coa')->row();
            $coaApId = $coaAp ? (int) $coaAp->id : (int) ($this->md_acc_core->getPengaturan()->coa_hutang_usaha ?? 0);
            foreach ($apRows as $ap) {
                $kTutup = $kursMap[$ap->currency_code] ?? 1.0;
                $calc   = self::calculateFxRevaluationLine('LIABILITY', $ap->orig, $ap->idr, $kTutup);
                if (abs($calc['selisih_idr']) > 0.009 && $coaApId) {
                    $totLaba = round($totLaba + $calc['laba_unreal'], 2);
                    $totRugi = round($totRugi + $calc['rugi_unreal'], 2);
                    $items[] = [
                        'kategori' => 'HUTANG_AP', 'nature' => 'LIABILITY', 'id_coa' => $coaApId,
                        'label' => 'Hutang Usaha Valas (' . $ap->currency_code . ')',
                        'currency_code' => $ap->currency_code, 'kurs_tutup' => $kTutup,
                        'saldo_orig' => round((float) $ap->orig, 2), 'saldo_buku_idr' => round((float) $ap->idr, 2),
                        'nilai_baru_idr' => $calc['nilai_baru_idr'], 'selisih_idr' => $calc['selisih_idr'],
                    ];
                }
            }
        }

        return [
            'tahun' => $tahun, 'bulan' => $bulan, 'end_date' => $endDate,
            'kurs_map' => $kursMap, 'items' => $items,
            'total_laba_unreal' => $totLaba, 'total_rugi_unreal' => $totRugi,
            'net_selisih' => round($totLaba - $totRugi, 2),
        ];
    }

    public function postFxRevaluation($tahun, $bulan, array $kursOverride, $autoReverse, $userId, $accEngine)
    {
        $tahun = (int) $tahun;
        $bulan = (int) $bulan;
        $already = $this->db->where('tahun', $tahun)->where('bulan', $bulan)->where('status', 'POSTED')->get('acc_revaluasi_kurs')->row();
        if ($already) {
            return ['ok' => false, 'error' => sprintf('Revaluasi kurs periode %02d/%04d sudah pernah diposting (%s). Void terlebih dahulu jika ingin memposting ulang.', $bulan, $tahun, $already->no_dokumen)];
        }

        $prev = $this->previewFxRevaluation($tahun, $bulan, $kursOverride);
        if (empty($prev['items'])) {
            return ['ok' => false, 'error' => 'Tidak ada saldo valas dengan selisih kurs pada periode ini.'];
        }
        $tgl = $prev['end_date'];
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $coaLaba = $accEngine->getDefaultCoaId('coa_laba_kurs_unreal');
        $coaRugi = $accEngine->getDefaultCoaId('coa_rugi_kurs_unreal');
        if (!$coaLaba || !$coaRugi) {
            return ['ok' => false, 'error' => 'Akun Laba/Rugi Kurs Belum Terealisasi (7-1003 / 8-1003) belum dikonfigurasi.'];
        }

        // IDR-only revaluation adjustment: debit_orig/kredit_orig MUST be 0 on FX asset/liability COA
        // so foreign currency balance (SUM orig) is never inflated by IDR adjustment.
        $jLines = [];
        foreach ($prev['items'] as $it) {
            $sel = round((float) $it['selisih_idr'], 2);
            $currCode = strtoupper((string) ($it['currency_code'] ?? 'IDR')) ?: 'IDR';
            $kursTutup = max(0.000001, (float) ($it['kurs_tutup'] ?? 1.0));
            if ($sel > 0) {
                $jLines[] = ['id_coa' => (int) $it['id_coa'], 'debit_idr' => $sel, 'kredit_idr' => 0, 'currency_code' => $currCode, 'kurs' => $kursTutup, 'debit_orig' => 0.0, 'kredit_orig' => 0.0, 'keterangan' => 'Reval Kurs ' . $it['label']];
                $jLines[] = ['id_coa' => $coaLaba, 'debit_idr' => 0, 'kredit_idr' => $sel, 'keterangan' => 'Laba Kurs Unrealized ' . $it['currency_code']];
            } else {
                $abs = abs($sel);
                $jLines[] = ['id_coa' => $coaRugi, 'debit_idr' => $abs, 'kredit_idr' => 0, 'keterangan' => 'Rugi Kurs Unrealized ' . $it['currency_code']];
                $jLines[] = ['id_coa' => (int) $it['id_coa'], 'debit_idr' => 0, 'kredit_idr' => $abs, 'currency_code' => $currCode, 'kurs' => $kursTutup, 'debit_orig' => 0.0, 'kredit_orig' => 0.0, 'keterangan' => 'Reval Kurs ' . $it['label']];
            }
        }

        $this->db->trans_begin();
        $noDok = $accEngine->generateNoDokumen('REVAL_KURS', 'REV', $tgl);
        $jRes = $accEngine->postJournal([
            'tgl_jurnal'   => $tgl,
            'sumber_modul' => 'REVALUASI_KURS',
            'sumber_no'    => $noDok,
            'deskripsi'    => sprintf('Revaluasi Kurs Valas Akhir Bulan %02d/%04d', $bulan, $tahun),
            'is_auto'      => 1,
            'created_by'   => $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }

        $idRevJurnal = null;
        $tglReverse  = null;
        if ($autoReverse) {
            $nextFirst = date('Y-m-01', strtotime($tgl . ' +1 day'));
            $nextCheck = $accEngine->assertPeriodOpen($nextFirst);
            if (!$nextCheck['ok']) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'Auto-Reverse gagal karena periode bulan berikutnya (' . $nextFirst . ') tidak OPEN: ' . ($nextCheck['error'] ?? '')];
            }
            $revLines = [];
            foreach ($jLines as $jl) {
                $revLine = [
                    'id_coa'     => $jl['id_coa'],
                    'debit_idr'  => $jl['kredit_idr'],
                    'kredit_idr' => $jl['debit_idr'],
                    'keterangan' => '[Auto-Reverse] ' . $jl['keterangan'],
                ];
                if (isset($jl['currency_code'])) {
                    $revLine['currency_code'] = $jl['currency_code'];
                    $revLine['kurs']          = $jl['kurs'];
                    $revLine['debit_orig']    = 0.0;
                    $revLine['kredit_orig']   = 0.0;
                }
                $revLines[] = $revLine;
            }
            $rRes = $accEngine->postJournal([
                'tgl_jurnal'     => $nextFirst,
                'sumber_modul'   => 'REVALUASI_KURS_REV',
                'sumber_no'      => $noDok . '-REV',
                'deskripsi'      => 'Auto-Reverse Revaluasi Kurs ' . $noDok,
                'is_auto'        => 1,
                'reversal_of_id' => (int) $jRes['id_jurnal'],
                'created_by'     => $userId,
            ], $revLines, false);
            if (!$rRes['ok']) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'Gagal memposting jurnal Auto-Reverse bulan berikutnya: ' . ($rRes['error'] ?? '')];
            }
            $idRevJurnal = (int) $rRes['id_jurnal'];
            $tglReverse  = $nextFirst;
        }

        $this->db->insert('acc_revaluasi_kurs', [
            'no_dokumen'            => $noDok,
            'tahun'                 => $tahun,
            'bulan'                 => $bulan,
            'tgl_revaluasi'         => $tgl,
            'tgl_auto_reverse'      => $tglReverse,
            'currency_code'         => 'MULTI',
            'total_laba_unreal_idr' => $prev['total_laba_unreal'],
            'total_rugi_unreal_idr' => $prev['total_rugi_unreal'],
            'net_selisih_idr'       => $prev['net_selisih'],
            'detail_json'           => json_encode($prev['items'], JSON_UNESCAPED_UNICODE),
            'status'                => 'POSTED',
            'id_jurnal'             => (int) $jRes['id_jurnal'],
            'id_jurnal_reverse'     => $idRevJurnal,
            'created_by'            => $userId,
            'created_at'            => date('Y-m-d H:i:s'),
        ]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan revaluasi kurs.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_dokumen' => $noDok, 'no_jurnal' => $jRes['no_jurnal'], 'id_jurnal_reverse' => $idRevJurnal, 'net_selisih' => $prev['net_selisih']];
    }

    public function voidFxRevaluation($id, $reason, $userId, $accEngine)
    {
        $row = $this->db->where('id', (int) $id)->get('acc_revaluasi_kurs')->row();
        if (!$row || $row->status === 'VOID') {
            return ['ok' => false, 'error' => 'Dokumen revaluasi tidak ditemukan atau sudah VOID.'];
        }
        $this->db->trans_begin();
        if (!empty($row->id_jurnal)) {
            $v1 = $accEngine->voidJournal((int) $row->id_jurnal, $reason, $row->tgl_revaluasi, false);
            if (!$v1['ok']) {
                $this->db->trans_rollback();
                return $v1;
            }
        }
        if (!empty($row->id_jurnal_reverse)) {
            $v2 = $accEngine->voidJournal((int) $row->id_jurnal_reverse, $reason, $row->tgl_auto_reverse, false);
            if (!$v2['ok']) {
                $this->db->trans_rollback();
                return $v2;
            }
        }
        $this->db->where('id', (int) $id)->update('acc_revaluasi_kurs', ['status' => 'VOID', 'void_by' => $userId, 'void_at' => date('Y-m-d H:i:s')]);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal void revaluasi kurs.'];
        }
        $this->db->trans_commit();
        return ['ok' => true];
    }

    /* =========================================================================
       YEAR-END CLOSING (TUTUP BUKU TAHUNAN)
       ========================================================================= */

    public function postYearEndClosing($tahun, $userId, $accEngine, $forceIgnoreHealthCheck = false)
    {
        $tahun   = (int) $tahun;
        $tgl     = sprintf('%04d-12-31', $tahun);
        $start   = sprintf('%04d-01-01', $tahun);

        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        // Controller Gate: block year-end closing if CRITICAL anomalies exist in Pre-Closing Health Check
        if (!$forceIgnoreHealthCheck && class_exists('CI_Controller')) {
            $this->load->model('Md_acc_reports', 'md_acc_reports');
            $hc = $this->md_acc_reports->getPreClosingHealthCheck($tgl);
            if (!empty($hc['counts']['CRITICAL'])) {
                $critMsgs = [];
                foreach (($hc['checks'] ?? []) as $ck) {
                    if (($ck['severity'] ?? '') === 'CRITICAL') {
                        $critMsgs[] = ($ck['judul'] ?? '') . ': ' . ($ck['pesan'] ?? '');
                    }
                }
                return ['ok' => false, 'error' => 'Tutup Buku Tahunan diblokir oleh Pre-Closing Audit karena ada temuan KRITIS: ' . implode(' | ', $critMsgs)];
            }
        }

        $already = $this->db->where('sumber_modul', 'YEAR_END_CLOSING')
            ->where('tahun', $tahun)
            ->where('status', 'POSTED')
            ->where('reversed_by_id IS NULL', null, false)
            ->get('acc_jurnal_header')->row();
        if ($already) {
            return ['ok' => false, 'error' => "Tutup Buku Tahunan {$tahun} sudah pernah diposting ({$already->no_jurnal})."];
        }

        $coaIkhtisar = $accEngine->getDefaultCoaId('coa_ikhtisar_lr');
        $coaRetained = $accEngine->getDefaultCoaId('coa_laba_ditahan');
        if (!$coaIkhtisar || !$coaRetained) {
            return ['ok' => false, 'error' => 'Akun Ikhtisar Laba Rugi (3-2002) atau Laba Ditahan (3-2001) belum diset di Preferensi.'];
        }

        $rows = $this->db->select("c.id, c.kode_akun, c.nama_akun, COALESCE(SUM(jd.debit_idr), 0) AS dr, COALESCE(SUM(jd.kredit_idr), 0) AS cr", false)
            ->from('acc_coa c')
            ->join('acc_jurnal_detail jd', 'jd.id_coa = c.id', 'inner')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
            ->where('c.kategori_laporan', 'LABA_RUGI')
            ->where('c.is_header', 0)
            ->where('jh.status', 'POSTED')
            ->where('jh.tgl_jurnal >=', $start)
            ->where('jh.tgl_jurnal <=', $tgl)
            ->group_by(['c.id', 'c.kode_akun', 'c.nama_akun'])
            ->get()
            ->result();

        $jLines    = [];
        $netProfit = 0.0;
        foreach ($rows as $r) {
            $diff = round((float) $r->cr - (float) $r->dr, 2); // positive = credit balance (revenue)
            if (abs($diff) <= 0.009) {
                continue;
            }
            $netProfit = round($netProfit + $diff, 2);
            if ($diff > 0) {
                $jLines[] = ['id_coa' => (int) $r->id, 'debit_idr' => $diff, 'kredit_idr' => 0, 'keterangan' => "Tutup Akun {$r->kode_akun} {$tahun}"];
            } else {
                $jLines[] = ['id_coa' => (int) $r->id, 'debit_idr' => 0, 'kredit_idr' => abs($diff), 'keterangan' => "Tutup Akun {$r->kode_akun} {$tahun}"];
            }
        }

        if (empty($jLines)) {
            return ['ok' => false, 'error' => "Tidak ada saldo Pendapatan/Beban pada tahun {$tahun} untuk ditutup."];
        }

        if ($netProfit > 0) {
            $jLines[] = ['id_coa' => $coaIkhtisar, 'debit_idr' => 0, 'kredit_idr' => $netProfit, 'keterangan' => "Laba Tahun {$tahun} ke Ikhtisar L/R"];
            $jLines[] = ['id_coa' => $coaIkhtisar, 'debit_idr' => $netProfit, 'kredit_idr' => 0, 'keterangan' => "Transfer Laba {$tahun} ke Laba Ditahan"];
            $jLines[] = ['id_coa' => $coaRetained, 'debit_idr' => 0, 'kredit_idr' => $netProfit, 'keterangan' => "Laba Ditahan Tahun {$tahun}"];
        } elseif ($netProfit < 0) {
            $absLoss = abs($netProfit);
            $jLines[] = ['id_coa' => $coaIkhtisar, 'debit_idr' => $absLoss, 'kredit_idr' => 0, 'keterangan' => "Rugi Tahun {$tahun} ke Ikhtisar L/R"];
            $jLines[] = ['id_coa' => $coaRetained, 'debit_idr' => $absLoss, 'kredit_idr' => 0, 'keterangan' => "Rugi Ditahan Tahun {$tahun}"];
            $jLines[] = ['id_coa' => $coaIkhtisar, 'debit_idr' => 0, 'kredit_idr' => $absLoss, 'keterangan' => "Transfer Rugi {$tahun} ke Laba Ditahan"];
        }

        return $accEngine->postJournal([
            'tgl_jurnal'   => $tgl,
            'sumber_modul' => 'YEAR_END_CLOSING',
            'sumber_id'    => $tahun,
            'sumber_no'    => 'CLOSE/' . $tahun,
            'deskripsi'    => "Jurnal Penutup Akhir Tahun (Year-End Closing) {$tahun}",
            'is_auto'      => 1,
            'created_by'   => $userId,
        ], $jLines, true);
    }

    /* =========================================================================
       ASSET DISPOSAL (PENJUALAN / PENGHAPUSAN ASET TETAP) & DIVISI COST CENTER
       ========================================================================= */

    /**
     * Pure Fixed Asset Disposal Gain/Loss calculation (unit-testable without DB).
     */
    public static function calculateAssetDisposal($hargaPerolehan, $akumulasiTotal, $hargaJual)
    {
        $cost      = round(max(0.0, (float) $hargaPerolehan), 2);
        $akum      = round(max(0.0, min($cost, (float) $akumulasiTotal)), 2);
        $proceeds  = round(max(0.0, (float) $hargaJual), 2);
        $nilaiBuku = round(max(0.0, $cost - $akum), 2);
        $diff      = round($proceeds - $nilaiBuku, 2);
        $laba      = $diff > 0 ? $diff : 0.0;
        $rugi      = $diff < 0 ? abs($diff) : 0.0;

        $totDebit  = round($proceeds + $akum + $rugi, 2);
        $totKredit = round($cost + $laba, 2);

        return [
            'cost'         => $cost,
            'akumulasi'    => $akum,
            'nilai_buku'   => $nilaiBuku,
            'harga_jual'   => $proceeds,
            'laba_idr'     => $laba,
            'rugi_idr'     => $rugi,
            'total_debit'  => $totDebit,
            'total_kredit' => $totKredit,
            'balanced'     => abs($totDebit - $totKredit) <= 0.01,
        ];
    }

    public function disposeAsset($idAset, $tglJual, $hargaJual, $idCoaKasBank, $alasan, $userId, $accEngine)
    {
        $aset = $this->db->where('id', (int) $idAset)->get('aset')->row();
        if (!$aset || (int) $aset->dijual === 2) {
            return ['ok' => false, 'error' => 'Aset tidak ditemukan atau sudah berstatus terjual/dihapus.'];
        }
        $tgl = $tglJual ? date('Y-m-d', strtotime($tglJual)) : date('Y-m-d');
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $cost = Md_acc_core::parseMoney($aset->nilai ?? 0);
        $akumRow = $this->db->select('COALESCE(SUM(beban_penyusutan_idr), 0) AS s', false)
            ->where('id_aset', (int) $idAset)->where('status', 'POSTED')->get('acc_aset_penyusutan')->row();
        $akum = round((float) ($aset->akumulasi_awal ?? 0) + ($akumRow ? (float) $akumRow->s : 0.0), 2);

        $calc = self::calculateAssetDisposal($cost, $akum, $hargaJual);
        $defs = $this->getDefaultAssetCoas();
        $coaAset = !empty($aset->id_coa_aset) ? (int) $aset->id_coa_aset : (int) ($this->db->select('id')->where('kode_akun', '1-2103')->get('acc_coa')->row()->id ?? 0);
        $coaAkum = !empty($aset->id_coa_akum_penyusutan) ? (int) $aset->id_coa_akum_penyusutan : (int) $defs['akum'];
        // Dedicated Asset Disposal COAs (7-1004 / 8-1004), auto-ensure on existing DBs so disposal gain/loss never mixes with Bank Interest (7-1001/8-1001)
        $coaLaba = $this->_ensureDisposalCoa('7-1004', 'Laba Pelepasan Aset Tetap', 'PENDAPATAN_LAIN', '7-0000', 'K');
        $coaRugi = $this->_ensureDisposalCoa('8-1004', 'Rugi Pelepasan Aset Tetap', 'BEBAN_LAIN', '8-0000', 'D');

        if ($calc['cost'] > 0 && !$coaAset) {
            return ['ok' => false, 'error' => 'COA Aset Tetap tidak ditemukan.'];
        }
        if ($calc['akumulasi'] > 0 && !$coaAkum) {
            return ['ok' => false, 'error' => 'COA Akumulasi Penyusutan tidak ditemukan.'];
        }
        if ($calc['laba_idr'] > 0 && !$coaLaba) {
            return ['ok' => false, 'error' => 'COA Laba Pelepasan Aset (7-1004) tidak ditemukan.'];
        }
        if ($calc['rugi_idr'] > 0 && !$coaRugi) {
            return ['ok' => false, 'error' => 'COA Rugi Pelepasan Aset (8-1004) tidak ditemukan.'];
        }

        if ($calc['harga_jual'] > 0 && (int) $idCoaKasBank <= 0) {
            return ['ok' => false, 'error' => 'Pilih rekening Kas/Bank penerima hasil penjualan aset.'];
        }

        $jLines = [];
        if ($calc['harga_jual'] > 0) {
            $jLines[] = ['id_coa' => (int) $idCoaKasBank, 'debit_idr' => $calc['harga_jual'], 'kredit_idr' => 0, 'keterangan' => 'Hasil Pelepasan Aset ' . $aset->nama];
        }
        if ($calc['akumulasi'] > 0 && $coaAkum) {
            $jLines[] = ['id_coa' => $coaAkum, 'debit_idr' => $calc['akumulasi'], 'kredit_idr' => 0, 'keterangan' => 'Hapus Akum. Penyusutan ' . $aset->nama];
        }
        if ($calc['rugi_idr'] > 0 && $coaRugi) {
            $jLines[] = ['id_coa' => $coaRugi, 'debit_idr' => $calc['rugi_idr'], 'kredit_idr' => 0, 'keterangan' => 'Rugi Pelepasan Aset ' . $aset->nama];
        }
        if ($calc['cost'] > 0 && $coaAset) {
            $jLines[] = ['id_coa' => $coaAset, 'debit_idr' => 0, 'kredit_idr' => $calc['cost'], 'keterangan' => 'Pelepasan Aset Tetap ' . $aset->nama];
        }
        if ($calc['laba_idr'] > 0 && $coaLaba) {
            $jLines[] = ['id_coa' => $coaLaba, 'debit_idr' => 0, 'kredit_idr' => $calc['laba_idr'], 'keterangan' => 'Laba Pelepasan Aset ' . $aset->nama];
        }

        $this->db->trans_begin();
        $jRes = $accEngine->postJournal([
            'tgl_jurnal'   => $tgl,
            'sumber_modul' => 'DISPOSAL_ASET',
            'sumber_id'    => (int) $aset->id,
            'sumber_no'    => $aset->kode ?: ('AST-' . $aset->id),
            'deskripsi'    => 'Pelepasan Aset Tetap: ' . $aset->nama . ($alasan ? ' (' . $alasan . ')' : ''),
            'is_auto'      => 1,
            'created_by'   => $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }

        $this->db->where('id', (int) $aset->id)->update('aset', [
            'dijual'        => 2,
            'tgl_dijual'    => $tgl,
            'is_disusutkan' => 0,
        ]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan pelepasan aset.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_jurnal' => $jRes['no_jurnal'], 'calc' => $calc];
    }

    private function _ensureDisposalCoa($kode, $nama, $tipe, $parentKode, $saldoNormal)
    {
        $row = $this->db->select('id')->where('kode_akun', $kode)->get('acc_coa')->row();
        if ($row) {
            return (int) $row->id;
        }
        $parent   = $this->db->select('id, level_akun')->where('kode_akun', $parentKode)->get('acc_coa')->row();
        $parentId = $parent ? (int) $parent->id : null;
        $level    = $parent ? ((int) $parent->level_akun + 1) : 2;
        $this->db->insert('acc_coa', [
            'kode_akun'        => $kode,
            'nama_akun'        => $nama,
            'tipe_akun'        => $tipe,
            'kategori_laporan' => 'LABA_RUGI',
            'saldo_normal'     => $saldoNormal,
            'parent_id'        => $parentId,
            'level_akun'       => $level,
            'is_header'        => 0,
            'is_system'        => 1,
            'is_active'        => 1,
            'currency_code'    => 'IDR',
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    public function getDivisiList($onlyActive = true)
    {
        if (!$this->_tableExistsDirect('acc_divisi')) {
            return [];
        }
        if ($onlyActive) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('kode_divisi', 'ASC')->get('acc_divisi')->result();
    }

    public function saveDivisi(array $d)
    {
        $kode = strtoupper(trim((string) ($d['kode_divisi'] ?? '')));
        $nama = trim((string) ($d['nama_divisi'] ?? ''));
        if ($kode === '' || $nama === '') {
            return ['ok' => false, 'error' => 'Kode dan Nama Divisi wajib diisi.'];
        }
        $dup = $this->db->where('kode_divisi', $kode)->get('acc_divisi')->row();
        if ($dup) {
            return ['ok' => false, 'error' => 'Kode divisi sudah ada.'];
        }
        $this->db->insert('acc_divisi', ['kode_divisi' => $kode, 'nama_divisi' => $nama, 'is_active' => 1, 'created_at' => date('Y-m-d H:i:s')]);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }
}
