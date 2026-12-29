<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_cashbank
 * Manajemen Rekening Kas/Bank (terhubung 1-to-1 ke COA KAS_BANK),
 * Penerimaan/Pengeluaran Kas/Bank (KM/KK), Transfer Antar Bank/Valas (TB),
 * dan Rekonsiliasi Bank (Import CSV/Excel + Auto-Match + Penyesuaian Cepat).
 */
class Md_acc_cashbank extends CI_Model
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
        log_message('error', 'Md_acc_cashbank DDL failed: ' . $this->lastSchemaError);
        return false;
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

        // 1. acc_rekening_bank
        if (!$this->_tableExistsDirect('acc_rekening_bank')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_rekening_bank` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_coa` INT(11) UNSIGNED NOT NULL,
                `id_bank_master` INT(11) NULL DEFAULT NULL,
                `nama_rekening` VARCHAR(160) NOT NULL,
                `nama_bank` VARCHAR(100) NULL DEFAULT NULL,
                `no_rekening` VARCHAR(80) NULL DEFAULT NULL,
                `atas_nama` VARCHAR(160) NULL DEFAULT NULL,
                `jenis` ENUM('KAS','BANK') NOT NULL DEFAULT 'BANK',
                `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
                `is_petty_cash` TINYINT(1) NOT NULL DEFAULT 0,
                `imprest_plafond_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `catatan` VARCHAR(255) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_rek_coa` (`id_coa`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        } else {
            if (!$this->db->field_exists('is_petty_cash', 'acc_rekening_bank')) {
                $this->_runDdl("ALTER TABLE `acc_rekening_bank` ADD COLUMN `is_petty_cash` TINYINT(1) NOT NULL DEFAULT 0 AFTER `currency_code`");
            }
            if (!$this->db->field_exists('imprest_plafond_idr', 'acc_rekening_bank')) {
                $this->_runDdl("ALTER TABLE `acc_rekening_bank` ADD COLUMN `imprest_plafond_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00 AFTER `is_petty_cash`");
            }
        }

        // 2. acc_kas_bank_transaksi
        if (!$this->_tableExistsDirect('acc_kas_bank_transaksi')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_kas_bank_transaksi` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_transaksi` VARCHAR(60) NOT NULL,
                `tgl_transaksi` DATE NOT NULL,
                `jenis_transaksi` ENUM('MASUK','KELUAR','TRANSFER') NOT NULL,
                `id_coa_asal` INT(11) UNSIGNED NOT NULL,
                `id_coa_tujuan` INT(11) UNSIGNED NULL DEFAULT NULL,
                `no_referensi` VARCHAR(100) NULL DEFAULT NULL,
                `pihak_terkait` VARCHAR(180) NULL DEFAULT NULL,
                `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
                `kurs` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `currency_tujuan` VARCHAR(10) NULL DEFAULT NULL,
                `kurs_tujuan` DECIMAL(18,6) NULL DEFAULT NULL,
                `nominal_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `nominal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `nominal_tujuan_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `nominal_tujuan_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `biaya_admin_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `selisih_kurs_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `deskripsi` TEXT NULL,
                `status` ENUM('POSTED','VOID') NOT NULL DEFAULT 'POSTED',
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `id_pencatatan_beban` INT(11) UNSIGNED NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `void_by` INT(11) NULL DEFAULT NULL,
                `void_at` DATETIME NULL DEFAULT NULL,
                `void_reason` VARCHAR(255) NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_kb_no` (`no_transaksi`),
                KEY `idx_acc_kb_tgl` (`tgl_transaksi`, `jenis_transaksi`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        } elseif (!$this->db->field_exists('id_pencatatan_beban', 'acc_kas_bank_transaksi')) {
            $this->_runDdl("ALTER TABLE `acc_kas_bank_transaksi` ADD COLUMN `id_pencatatan_beban` INT(11) UNSIGNED NULL DEFAULT NULL AFTER `id_jurnal`");
        }

        // 3. acc_kas_bank_detail
        if (!$this->_tableExistsDirect('acc_kas_bank_detail')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_kas_bank_detail` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_transaksi` INT(11) UNSIGNED NOT NULL,
                `line_no` SMALLINT(4) NOT NULL DEFAULT 1,
                `id_coa` INT(11) UNSIGNED NOT NULL,
                `keterangan` VARCHAR(255) NULL DEFAULT NULL,
                `nominal_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `nominal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                PRIMARY KEY (`id`),
                KEY `idx_acc_kbd_hdr` (`id_transaksi`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 4. acc_rekonsiliasi_bank
        if (!$this->_tableExistsDirect('acc_rekonsiliasi_bank')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_rekonsiliasi_bank` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_rekening` INT(11) UNSIGNED NOT NULL,
                `id_coa` INT(11) UNSIGNED NOT NULL,
                `tahun` SMALLINT(4) NOT NULL,
                `bulan` TINYINT(2) NOT NULL,
                `saldo_akhir_rekening_koran` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `status` ENUM('OPEN','RECONCILED') NOT NULL DEFAULT 'OPEN',
                `reconciled_by` INT(11) NULL DEFAULT NULL,
                `reconciled_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_rekon_period` (`id_rekening`, `tahun`, `bulan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 5. acc_rekonsiliasi_mutasi
        if (!$this->_tableExistsDirect('acc_rekonsiliasi_mutasi')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_rekonsiliasi_mutasi` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_rekonsiliasi` INT(11) UNSIGNED NOT NULL,
                `tgl_mutasi` DATE NOT NULL,
                `uraian` VARCHAR(255) NOT NULL,
                `no_ref` VARCHAR(100) NULL DEFAULT NULL,
                `debit_bank` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `kredit_bank` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `saldo_bank` DECIMAL(18,2) NULL DEFAULT NULL,
                `status_cocok` ENUM('UNMATCHED','MATCHED') NOT NULL DEFAULT 'UNMATCHED',
                `id_jurnal_detail` INT(11) UNSIGNED NULL DEFAULT NULL,
                `matched_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_acc_rm_rekon` (`id_rekonsiliasi`, `status_cocok`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        $this->_seedRekeningFromCoa();

        $db->db_debug        = $origDebug;
        self::$tablesChecked = true;
        return true;
    }

    private function _seedRekeningFromCoa()
    {
        // Always sync any missing active KAS_BANK posting COA into acc_rekening_bank
        $existingRows = $this->db->select('id_coa')->get('acc_rekening_bank')->result();
        $existingMap  = [];
        foreach ($existingRows as $er) {
            $existingMap[(int) $er->id_coa] = true;
        }
        $coas = $this->db->where('tipe_akun', 'KAS_BANK')->where('is_header', 0)->where('is_active', 1)->order_by('kode_akun', 'ASC')->get('acc_coa')->result();
        $now  = date('Y-m-d H:i:s');
        foreach ($coas as $c) {
            if (isset($existingMap[(int) $c->id])) {
                continue;
            }
            $isKas = (stripos($c->nama_akun, 'kas') !== false && stripos($c->nama_akun, 'bank') === false);
            $this->db->insert('acc_rekening_bank', [
                'id_coa'        => (int) $c->id,
                'nama_rekening' => $c->nama_akun,
                'nama_bank'     => $isKas ? 'Kas Tunai' : $c->nama_akun,
                'atas_nama'     => 'PT. Visi Yosindo Medika',
                'jenis'         => $isKas ? 'KAS' : 'BANK',
                'currency_code' => $c->currency_code ?: 'IDR',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }

    /* =========================================================================
       PURE STATIC HELPERS (UNIT-TESTABLE WITHOUT DB)
       ========================================================================= */

    /**
     * Compute cross-currency / IDR interbank transfer journal amounts.
     * Ensures Debit === Kredit even when transferring between IDR and foreign currency.
     */
    public static function calculateTransferJournal(
        $nominalAsalOrig,
        $kursAsal,
        $nominalTujuanOrig,
        $kursTujuan,
        $biayaAdminIdr = 0.0
    ) {
        $asalOrig  = round(max(0.0, (float) $nominalAsalOrig), 2);
        $kAsal     = max(0.000001, (float) $kursAsal);
        $tujOrig   = round(max(0.0, (float) $nominalTujuanOrig), 2);
        $kTuj      = max(0.000001, (float) $kursTujuan);
        $admin     = round(max(0.0, (float) $biayaAdminIdr), 2);

        $kreditAsalIdr   = round($asalOrig * $kAsal, 2);
        $debitTujuanIdr  = round($tujOrig * $kTuj, 2);
        $fxDiff          = round($debitTujuanIdr - $kreditAsalIdr, 2);
        $fxGainIdr       = $fxDiff > 0 ? $fxDiff : 0.0;
        $fxLossIdr       = $fxDiff < 0 ? abs($fxDiff) : 0.0;

        $totalDebit  = round($debitTujuanIdr + $admin + $fxLossIdr, 2);
        $totalKredit = round($kreditAsalIdr + $admin + $fxGainIdr, 2);

        return [
            'kredit_asal_idr'  => $kreditAsalIdr,
            'debit_tujuan_idr' => $debitTujuanIdr,
            'biaya_admin_idr'  => $admin,
            'fx_diff_idr'      => $fxDiff,
            'fx_gain_idr'      => $fxGainIdr,
            'fx_loss_idr'      => $fxLossIdr,
            'total_debit'      => $totalDebit,
            'total_kredit'     => $totalKredit,
            'balanced'         => abs($totalDebit - $totalKredit) <= 0.01,
        ];
    }

    /**
     * Greedy 1-to-1 Bank Statement Auto-Match:
     * - Bank Kredit (inflow on bank statement) matches Book Debit (debit_idr).
     * - Bank Debit (outflow on bank statement) matches Book Kredit (kredit_idr).
     */
    public static function autoMatchBankStatements(array $bankRows, array $bookRows, $dateToleranceDays = 3)
    {
        $usedBook = [];
        $matches  = [];
        $tolDays  = max(0, (int) $dateToleranceDays);

        foreach ($bankRows as $bk) {
            if (($bk['status_cocok'] ?? 'UNMATCHED') === 'MATCHED') {
                continue;
            }
            $bankId   = (int) ($bk['id'] ?? 0);
            $bankDate = strtotime((string) ($bk['tgl_mutasi'] ?? ''));
            $kreditBk = round((float) ($bk['kredit_bank'] ?? 0), 2);
            $debitBk  = round((float) ($bk['debit_bank'] ?? 0), 2);

            if ($kreditBk <= 0 && $debitBk <= 0) {
                continue;
            }

            $bestBookId = null;
            $bestGap    = 99999;

            foreach ($bookRows as $br) {
                $bookId = (int) ($br['id_jurnal_detail'] ?? ($br['id'] ?? 0));
                if ($bookId <= 0 || isset($usedBook[$bookId])) {
                    continue;
                }
                $bookDate = strtotime((string) ($br['tgl_jurnal'] ?? ''));
                $gapDays  = ($bankDate && $bookDate) ? (int) round(abs($bankDate - $bookDate) / 86400) : 99999;
                if ($gapDays > $tolDays) {
                    continue;
                }

                $bookDr = round((float) ($br['debit_idr'] ?? 0), 2);
                $bookCr = round((float) ($br['kredit_idr'] ?? 0), 2);

                $amountMatch = false;
                if ($kreditBk > 0 && abs($kreditBk - $bookDr) <= 0.01) {
                    $amountMatch = true;
                } elseif ($debitBk > 0 && abs($debitBk - $bookCr) <= 0.01) {
                    $amountMatch = true;
                }

                if ($amountMatch && $gapDays < $bestGap) {
                    $bestGap    = $gapDays;
                    $bestBookId = $bookId;
                }
            }

            if ($bestBookId !== null) {
                $usedBook[$bestBookId] = true;
                $matches[] = ['bank_id' => $bankId, 'book_id' => $bestBookId, 'gap_days' => $bestGap];
            }
        }

        return $matches;
    }

    /* =========================================================================
       REKENING KAS & BANK
       ========================================================================= */

    public function getRekeningListWithBalance($onlyActive = false, $asOfDate = null)
    {
        $cutoff = $asOfDate ? date('Y-m-d', strtotime($asOfDate)) : date('Y-m-d');
        $cutoffEsc = $this->db->escape($cutoff);
        $this->db->select("
            r.*, c.kode_akun, c.nama_akun,
            COALESCE(SUM(CASE WHEN jh.status = 'POSTED' AND jh.tgl_jurnal <= {$cutoffEsc} THEN jd.debit_idr - jd.kredit_idr ELSE 0 END), 0) AS saldo_idr,
            COALESCE(SUM(CASE WHEN jh.status = 'POSTED' AND jh.tgl_jurnal <= {$cutoffEsc} THEN jd.debit_orig - jd.kredit_orig ELSE 0 END), 0) AS saldo_orig
        ", false)
            ->from('acc_rekening_bank r')
            ->join('acc_coa c', 'c.id = r.id_coa', 'inner')
            ->join('acc_jurnal_detail jd', 'jd.id_coa = r.id_coa', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'left');
        if ($onlyActive) {
            $this->db->where('r.is_active', 1);
        }
        return $this->db->group_by(['r.id', 'c.id', 'c.kode_akun', 'c.nama_akun'])->order_by('c.kode_akun', 'ASC')->get()->result();
    }

    public function getBankMasterOptions()
    {
        if (!$this->_tableExistsDirect('bank')) {
            return [];
        }
        return $this->db->where('status', 1)->order_by('nama_bank', 'ASC')->get('bank')->result();
    }

    public function saveRekening(array $data)
    {
        $id     = (int) ($data['id'] ?? 0);
        $idCoa  = (int) ($data['id_coa'] ?? 0);
        $nama   = trim((string) ($data['nama_rekening'] ?? ''));
        $curr   = strtoupper(trim((string) ($data['currency_code'] ?? 'IDR'))) ?: 'IDR';
        $jenis  = strtoupper(trim((string) ($data['jenis'] ?? 'BANK'))) === 'KAS' ? 'KAS' : 'BANK';

        if ($nama === '') {
            return ['ok' => false, 'error' => 'Nama Rekening Kas/Bank wajib diisi.'];
        }

        $this->db->trans_begin();

        if ($id === 0 && $idCoa <= 0) {
            // Auto-create child COA under 1-1100 Kas & Bank
            $parent = $this->db->where('kode_akun', '1-1100')->get('acc_coa')->row();
            $lastC  = $this->db->like('kode_akun', '1-11', 'after')->order_by('kode_akun', 'DESC')->limit(1)->get('acc_coa')->row();
            $nextNum = 1106;
            if ($lastC && preg_match('/1-(\d+)/', $lastC->kode_akun, $m)) {
                $nextNum = max(1106, ((int) $m[1]) + 1);
            }
            $newKode = '1-' . $nextNum;
            $this->db->insert('acc_coa', [
                'kode_akun'        => $newKode,
                'nama_akun'        => $nama,
                'tipe_akun'        => 'KAS_BANK',
                'kategori_laporan' => 'NERACA',
                'saldo_normal'     => 'D',
                'parent_id'        => $parent ? (int) $parent->id : null,
                'level_akun'       => $parent ? ((int) $parent->level_akun + 1) : 4,
                'is_header'        => 0,
                'is_system'        => 0,
                'currency_code'    => $curr,
                'is_active'        => 1,
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ]);
            $idCoa = (int) $this->db->insert_id();
        }

        $payload = [
            'id_coa'         => $idCoa,
            'id_bank_master' => !empty($data['id_bank_master']) ? (int) $data['id_bank_master'] : null,
            'nama_rekening'  => $nama,
            'nama_bank'      => trim((string) ($data['nama_bank'] ?? '')) ?: $nama,
            'no_rekening'    => trim((string) ($data['no_rekening'] ?? '')) ?: null,
            'atas_nama'      => trim((string) ($data['atas_nama'] ?? '')) ?: null,
            'jenis'          => $jenis,
            'currency_code'  => $curr,
            'is_active'      => isset($data['is_active']) ? (int) $data['is_active'] : 1,
            'catatan'        => trim((string) ($data['catatan'] ?? '')) ?: null,
            'updated_at'     => date('Y-m-d H:i:s'),
        ];
        if (isset($data['is_petty_cash']) && $this->db->field_exists('is_petty_cash', 'acc_rekening_bank')) {
            $payload['is_petty_cash'] = !empty($data['is_petty_cash']) ? 1 : 0;
        }
        if (isset($data['imprest_plafond_idr']) && $this->db->field_exists('imprest_plafond_idr', 'acc_rekening_bank')) {
            $payload['imprest_plafond_idr'] = round(max(0.0, (float) $data['imprest_plafond_idr']), 2);
        }

        if ($id > 0) {
            $this->db->where('id', $id)->update('acc_rekening_bank', $payload);
        } else {
            $dup = $this->db->where('id_coa', $idCoa)->get('acc_rekening_bank')->row();
            if ($dup) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'COA tersebut sudah terhubung ke rekening lain.'];
            }
            $payload['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('acc_rekening_bank', $payload);
            $id = (int) $this->db->insert_id();
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan rekening Kas/Bank.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $id];
    }

    /* =========================================================================
       PENERIMAAN, PENGELUARAN & TRANSFER KAS/BANK
       ========================================================================= */

    public function getTransaksiList($filters = [])
    {
        $this->db->select('t.*, ca.kode_akun AS kode_asal, ca.nama_akun AS nama_asal, ct.kode_akun AS kode_tujuan, ct.nama_akun AS nama_tujuan, jh.no_jurnal')
            ->from('acc_kas_bank_transaksi t')
            ->join('acc_coa ca', 'ca.id = t.id_coa_asal', 'left')
            ->join('acc_coa ct', 'ct.id = t.id_coa_tujuan', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = t.id_jurnal', 'left');
        if (!empty($filters['tgl_dari'])) {
            $this->db->where('t.tgl_transaksi >=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $this->db->where('t.tgl_transaksi <=', $filters['tgl_sampai']);
        }
        if (!empty($filters['jenis_transaksi'])) {
            $this->db->where('t.jenis_transaksi', strtoupper($filters['jenis_transaksi']));
        }
        return $this->db->order_by('t.tgl_transaksi', 'DESC')->order_by('t.id', 'DESC')->limit(250)->get()->result();
    }

    public function getTransaksiById($id)
    {
        $hdr = $this->db->select('t.*, ca.kode_akun AS kode_asal, ca.nama_akun AS nama_asal, ct.kode_akun AS kode_tujuan, ct.nama_akun AS nama_tujuan, jh.no_jurnal')
            ->from('acc_kas_bank_transaksi t')
            ->join('acc_coa ca', 'ca.id = t.id_coa_asal', 'left')
            ->join('acc_coa ct', 'ct.id = t.id_coa_tujuan', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = t.id_jurnal', 'left')
            ->where('t.id', (int) $id)
            ->get()
            ->row();
        if (!$hdr) {
            return null;
        }
        $hdr->lines = $this->_tableExistsDirect('acc_kas_bank_detail')
            ? $this->db->where('id_transaksi', (int) $id)->order_by('line_no', 'ASC')->get('acc_kas_bank_detail')->result()
            : [];
        return $hdr;
    }

    public function postKasBankTrx(array $h, array $lines, $userId, $accEngine)
    {
        $idEdit    = (int) ($h['id'] ?? 0);
        $jenis     = strtoupper(trim((string) ($h['jenis_transaksi'] ?? 'KELUAR')));
        $tgl       = !empty($h['tgl_transaksi']) ? date('Y-m-d', strtotime($h['tgl_transaksi'])) : date('Y-m-d');
        $idCoaKas  = (int) ($h['id_coa_asal'] ?? 0);
        $curr      = strtoupper(trim((string) ($h['currency_code'] ?? 'IDR'))) ?: 'IDR';
        $kurs      = max(0.000001, (float) ($h['kurs'] ?? 1.0));

        if (!in_array($jenis, ['MASUK', 'KELUAR'], true) || $idCoaKas <= 0) {
            return ['ok' => false, 'error' => 'Jenis transaksi dan akun Kas/Bank wajib diisi.'];
        }
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $existing       = null;
        $oldBebanRevAmt = 0.0;
        if ($idEdit > 0) {
            $existing = $this->getTransaksiById($idEdit);
            if (!$existing || $existing->status !== 'POSTED') {
                return ['ok' => false, 'error' => 'Transaksi Kas/Bank tidak ditemukan atau sudah VOID.'];
            }
            if (!in_array($existing->jenis_transaksi, ['MASUK', 'KELUAR'], true)) {
                return ['ok' => false, 'error' => 'Transaksi Transfer hanya bisa diedit melalui tab Transfer Antar Bank.'];
            }
            if (!empty($existing->id_jurnal) && $this->isJournalReconciled((int) $existing->id_jurnal)) {
                return ['ok' => false, 'error' => 'Transaksi Kas/Bank ini sudah terekonsiliasi di Rekonsiliasi Bank dan terkunci dari edit.'];
            }
            $oldPer = $accEngine->assertPeriodOpen($existing->tgl_transaksi);
            if (!$oldPer['ok']) {
                return ['ok' => false, 'error' => 'Periode tanggal transaksi lama (' . $existing->tgl_transaksi . ') sudah ditutup.'];
            }
            if (!empty($existing->id_pencatatan_beban) && $existing->jenis_transaksi === 'KELUAR') {
                $this->load->model('Md_acc_expense', 'md_acc_expense');
                $oldBeban = $this->md_acc_expense->getById((int) $existing->id_pencatatan_beban);
                $oldBebanRevAmt = (float) $existing->nominal_idr;
                if ($oldBeban && !empty($existing->lines)) {
                    $sumB = 0.0;
                    foreach ($existing->lines as $ol) {
                        if ((int) $ol->id_coa === (int) $oldBeban->id_coa_hutang_beban) {
                            $sumB = round($sumB + (float) $ol->nominal_idr, 2);
                        }
                    }
                    if ($sumB > 0) {
                        $oldBebanRevAmt = $sumB;
                    }
                }
            }
        }

        $clean    = [];
        $totOrig  = 0.0;
        $totIdr   = 0.0;
        foreach ($lines as $idx => $ln) {
            $idCoa = (int) ($ln['id_coa'] ?? 0);
            $nom   = round(max(0.0, (float) ($ln['nominal_orig'] ?? 0)), 2);
            if ($idCoa <= 0 || $nom <= 0) {
                continue;
            }
            $nomIdr  = round($nom * $kurs, 2);
            $totOrig = round($totOrig + $nom, 2);
            $totIdr  = round($totIdr + $nomIdr, 2);
            $clean[] = [
                'line_no'      => count($clean) + 1,
                'id_coa'       => $idCoa,
                'keterangan'   => trim((string) ($ln['keterangan'] ?? '')) ?: null,
                'nominal_orig' => $nom,
                'nominal_idr'  => $nomIdr,
            ];
        }
        if (empty($clean)) {
            return ['ok' => false, 'error' => 'Minimal 1 baris rincian akun lawan dengan nominal > 0 wajib diisi.'];
        }

        // Validate linked Pencatatan Beban payment (must match Hutang Beban COA & never overpay)
        $appliedBebanIdr = 0.0;
        if (!empty($h['id_pencatatan_beban']) && $jenis === 'KELUAR') {
            $this->load->model('Md_acc_expense', 'md_acc_expense');
            $bebanRow = $this->md_acc_expense->getById((int) $h['id_pencatatan_beban']);
            if (!$bebanRow || $bebanRow->status === 'VOID') {
                return ['ok' => false, 'error' => 'Dokumen Pencatatan Beban tidak ditemukan atau sudah VOID.'];
            }
            foreach ($clean as $cl) {
                if ((int) $cl['id_coa'] === (int) $bebanRow->id_coa_hutang_beban) {
                    $appliedBebanIdr = round($appliedBebanIdr + (float) $cl['nominal_idr'], 2);
                }
            }
            if ($appliedBebanIdr <= 0.009) {
                return ['ok' => false, 'error' => 'Baris akun Hutang Beban (' . ($bebanRow->kode_hutang ?? '') . ') wajib ada untuk melunasi ' . $bebanRow->no_beban . '.'];
            }
            $availSisa = (float) $bebanRow->sisa_idr;
            if ($existing && !empty($existing->id_pencatatan_beban) && (int) $existing->id_pencatatan_beban === (int) $h['id_pencatatan_beban']) {
                $availSisa = round($availSisa + $oldBebanRevAmt, 2);
            }
            if ($appliedBebanIdr > ($availSisa + 0.01)) {
                return [
                    'ok'    => false,
                    'error' => 'Pembayaran Beban ' . $bebanRow->no_beban . ' (Rp ' . number_format($appliedBebanIdr, 0, ',', '.')
                        . ') melebihi sisa terutang (Rp ' . number_format($availSisa, 0, ',', '.') . ').',
                ];
            }
        }

        // Petty Cash Imprest overdraft guard: prevent negative balance on imprest petty cash accounts
        if ($jenis === 'KELUAR' && $this->db->field_exists('is_petty_cash', 'acc_rekening_bank')) {
            $rekPc = $this->db->where('id_coa', $idCoaKas)->get('acc_rekening_bank')->row();
            if ($rekPc && (int) ($rekPc->is_petty_cash ?? 0) === 1) {
                $pcStatus = $this->getPettyCashImprestStatus((int) $rekPc->id);
                $availPc  = (float) $pcStatus['saldo_buku_idr'];
                if ($existing && (int) $existing->id_coa_asal === $idCoaKas) {
                    $availPc += ($existing->jenis_transaksi === 'KELUAR') ? (float) $existing->nominal_idr : -(float) $existing->nominal_idr;
                }
                if (($availPc - $totIdr) < -0.01) {
                    return [
                        'ok'    => false,
                        'error' => 'Saldo Kas Kecil (Petty Cash Imprest) tidak mencukupi (Sisa Rp '
                            . number_format($availPc, 0, ',', '.')
                            . ', Kebutuhan Pengisian Kembali Rp '
                            . number_format($pcStatus['replenishment_needed_idr'], 0, ',', '.')
                            . '). Lakukan pengisian kembali (replenishment) terlebih dahulu.',
                    ];
                }
            }
        }

        $this->db->trans_begin();

        if ($existing) {
            if (!empty($existing->id_jurnal)) {
                $vOld = $accEngine->voidJournal((int) $existing->id_jurnal, 'Revisi Transaksi Kas/Bank ' . $existing->no_transaksi, $existing->tgl_transaksi, false);
                if (!$vOld['ok']) {
                    $this->db->trans_rollback();
                    return $vOld;
                }
            }
            if (!empty($existing->id_pencatatan_beban) && $existing->jenis_transaksi === 'KELUAR' && $oldBebanRevAmt > 0) {
                $this->load->model('Md_acc_expense', 'md_acc_expense');
                $this->md_acc_expense->reversePayment((int) $existing->id_pencatatan_beban, $oldBebanRevAmt);
            }
        }

        $setting = $accEngine->getSetting();
        $prefix  = $jenis === 'MASUK'
            ? ($setting && !empty($setting->prefix_kas_masuk) ? $setting->prefix_kas_masuk : 'KM')
            : ($setting && !empty($setting->prefix_kas_keluar) ? $setting->prefix_kas_keluar : 'KK');
        $noTrx   = $existing ? $existing->no_transaksi : $accEngine->generateNoDokumen('KAS_BANK_' . $jenis, $prefix, $tgl);
        $now     = date('Y-m-d H:i:s');

        $trxData = [
            'no_transaksi'    => $noTrx,
            'tgl_transaksi'   => $tgl,
            'jenis_transaksi' => $jenis,
            'id_coa_asal'     => $idCoaKas,
            'no_referensi'    => trim((string) ($h['no_referensi'] ?? '')) ?: null,
            'pihak_terkait'   => trim((string) ($h['pihak_terkait'] ?? '')) ?: null,
            'currency_code'   => $curr,
            'kurs'            => $kurs,
            'nominal_orig'    => $totOrig,
            'nominal_idr'     => $totIdr,
            'deskripsi'       => trim((string) ($h['deskripsi'] ?? '')) ?: null,
            'status'          => 'POSTED',
        ];
        if ($this->db->field_exists('id_divisi', 'acc_kas_bank_transaksi')) {
            $trxData['id_divisi'] = !empty($h['id_divisi']) ? (int) $h['id_divisi'] : null;
        }
        if ($this->db->field_exists('id_pencatatan_beban', 'acc_kas_bank_transaksi')) {
            $trxData['id_pencatatan_beban'] = (!empty($h['id_pencatatan_beban']) && $jenis === 'KELUAR') ? (int) $h['id_pencatatan_beban'] : null;
        }

        if ($existing) {
            $idTrx = (int) $existing->id;
            $this->db->where('id', $idTrx)->update('acc_kas_bank_transaksi', $trxData);
            $this->db->where('id_transaksi', $idTrx)->delete('acc_kas_bank_detail');
        } else {
            $trxData['created_by'] = $userId;
            $trxData['created_at'] = $now;
            $this->db->insert('acc_kas_bank_transaksi', $trxData);
            $idTrx = (int) $this->db->insert_id();
        }

        foreach ($clean as &$cl) {
            $cl['id_transaksi'] = $idTrx;
        }
        $this->db->insert_batch('acc_kas_bank_detail', $clean);

        $jLines = [];
        if ($jenis === 'MASUK') {
            $jLines[] = ['id_coa' => $idCoaKas, 'debit_idr' => $totIdr, 'kredit_idr' => 0, 'currency_code' => $curr, 'kurs' => $kurs, 'debit_orig' => $totOrig, 'keterangan' => $h['deskripsi'] ?? ('Kas Masuk ' . $noTrx)];
            foreach ($clean as $cl) {
                $jLines[] = ['id_coa' => $cl['id_coa'], 'debit_idr' => 0, 'kredit_idr' => $cl['nominal_idr'], 'currency_code' => $curr, 'kurs' => $kurs, 'kredit_orig' => $cl['nominal_orig'], 'keterangan' => $cl['keterangan'] ?: ('Kas Masuk ' . $noTrx)];
            }
        } else {
            foreach ($clean as $cl) {
                $jLines[] = ['id_coa' => $cl['id_coa'], 'debit_idr' => $cl['nominal_idr'], 'kredit_idr' => 0, 'currency_code' => $curr, 'kurs' => $kurs, 'debit_orig' => $cl['nominal_orig'], 'keterangan' => $cl['keterangan'] ?: ('Kas Keluar ' . $noTrx)];
            }
            $jLines[] = ['id_coa' => $idCoaKas, 'debit_idr' => 0, 'kredit_idr' => $totIdr, 'currency_code' => $curr, 'kurs' => $kurs, 'kredit_orig' => $totOrig, 'keterangan' => $h['deskripsi'] ?? ('Kas Keluar ' . $noTrx)];
        }

        $jRes = $accEngine->postJournal([
            'tgl_jurnal'    => $tgl,
            'sumber_modul'  => 'KAS_BANK_' . $jenis,
            'sumber_id'     => $idTrx,
            'sumber_no'     => $noTrx,
            'deskripsi'     => ($jenis === 'MASUK' ? 'Penerimaan ' : 'Pengeluaran ') . 'Kas/Bank ' . $noTrx . (!empty($h['deskripsi']) ? ' - ' . $h['deskripsi'] : ''),
            'currency_code' => $curr,
            'kurs'          => $kurs,
            'id_divisi'     => !empty($h['id_divisi']) ? (int) $h['id_divisi'] : null,
            'id_departemen' => !empty($h['id_departemen']) ? (int) $h['id_departemen'] : null,
            'id_proyek'     => !empty($h['id_proyek']) ? (int) $h['id_proyek'] : null,
            'is_auto'       => 1,
            'created_by'    => $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }
        $this->db->where('id', $idTrx)->update('acc_kas_bank_transaksi', ['id_jurnal' => (int) $jRes['id_jurnal']]);

        // If pulled from Pencatatan Beban (Accurate Ambil -> Pencatatan Beban), apply exact matched payment!
        if (!empty($h['id_pencatatan_beban']) && $jenis === 'KELUAR' && $appliedBebanIdr > 0) {
            $this->load->model('Md_acc_expense', 'md_acc_expense');
            $this->md_acc_expense->applyPayment((int) $h['id_pencatatan_beban'], $appliedBebanIdr);
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan transaksi Kas/Bank.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idTrx, 'no_transaksi' => $noTrx, 'id_jurnal' => (int) $jRes['id_jurnal'], 'no_jurnal' => $jRes['no_jurnal'], 'revised' => (bool) $existing];
    }

    /**
     * Histori Bank (Accurate Online Style):
     * Opening balance before $tglDari + chronological mutations + running balance.
     */
    public function getBankHistory($idCoa, $tglDari, $tglSampai)
    {
        $idCoa = (int) $idCoa;
        $coa   = $this->db->where('id', $idCoa)->get('acc_coa')->row();
        if (!$coa) {
            return ['coa' => null, 'saldo_awal' => 0.0, 'total_masuk' => 0.0, 'total_keluar' => 0.0, 'saldo_akhir' => 0.0, 'rows' => []];
        }

        $openRow = $this->db->select('COALESCE(SUM(jd.debit_idr - jd.kredit_idr), 0) AS bal', false)
            ->from('acc_jurnal_detail jd')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal')
            ->where('jd.id_coa', $idCoa)
            ->where('jh.status', 'POSTED')
            ->where('jh.tgl_jurnal <', $tglDari)
            ->get()
            ->row();
        $saldoAwal = round((float) ($openRow ? $openRow->bal : 0.0), 2);

        $muts = $this->db->select('jh.id AS id_jurnal, jh.tgl_jurnal, jh.no_jurnal, jh.sumber_modul, jh.sumber_no, COALESCE(NULLIF(jd.keterangan, ""), jh.deskripsi) AS uraian, jd.debit_idr, jd.kredit_idr', false)
            ->from('acc_jurnal_detail jd')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal')
            ->where('jd.id_coa', $idCoa)
            ->where('jh.status', 'POSTED')
            ->where('jh.tgl_jurnal >=', $tglDari)
            ->where('jh.tgl_jurnal <=', $tglSampai)
            ->order_by('jh.tgl_jurnal', 'ASC')
            ->order_by('jh.id', 'ASC')
            ->order_by('jd.line_no', 'ASC')
            ->get()
            ->result();

        $running    = $saldoAwal;
        $totMasuk   = 0.0;
        $totKeluar  = 0.0;
        $rows       = [];
        foreach ($muts as $m) {
            $dr = round((float) $m->debit_idr, 2);
            $cr = round((float) $m->kredit_idr, 2);
            $totMasuk  = round($totMasuk + $dr, 2);
            $totKeluar = round($totKeluar + $cr, 2);
            $running   = round($running + $dr - $cr, 2);
            $rows[] = [
                'id_jurnal'    => (int) $m->id_jurnal,
                'tgl_jurnal'   => $m->tgl_jurnal,
                'no_sumber'    => $m->sumber_no ?: $m->no_jurnal,
                'no_jurnal'    => $m->no_jurnal,
                'tipe'         => $m->sumber_modul,
                'keterangan'   => $m->uraian ?: '-',
                'debit_idr'    => $dr,
                'kredit_idr'   => $cr,
                'mutasi_idr'   => $dr > 0 ? $dr : $cr,
                'arah'         => $dr > 0 ? 'MASUK' : 'KELUAR',
                'saldo_idr'    => $running,
            ];
        }

        return [
            'coa'          => $coa,
            'saldo_awal'   => $saldoAwal,
            'total_masuk'  => $totMasuk,
            'total_keluar' => $totKeluar,
            'saldo_akhir'  => $running,
            'rows'         => $rows,
        ];
    }

    public function postTransferBank(array $h, $userId, $accEngine)
    {
        $idEdit     = (int) ($h['id'] ?? 0);
        $tgl        = !empty($h['tgl_transaksi']) ? date('Y-m-d', strtotime($h['tgl_transaksi'])) : date('Y-m-d');
        $idAsal     = (int) ($h['id_coa_asal'] ?? 0);
        $idTuj      = (int) ($h['id_coa_tujuan'] ?? 0);
        $currAsal   = strtoupper(trim((string) ($h['currency_code'] ?? 'IDR'))) ?: 'IDR';
        $kursAsal   = max(0.000001, (float) ($h['kurs'] ?? 1.0));
        $nomAsal    = round(max(0.0, (float) ($h['nominal_orig'] ?? 0)), 2);
        $currTuj    = strtoupper(trim((string) ($h['currency_tujuan'] ?? $currAsal))) ?: $currAsal;
        $kursTuj    = max(0.000001, (float) ($h['kurs_tujuan'] ?? $kursAsal));
        $nomTuj     = round(max(0.0, (float) ($h['nominal_tujuan_orig'] ?? $nomAsal)), 2);
        $biayaAdmin = round(max(0.0, (float) ($h['biaya_admin_idr'] ?? 0)), 2);

        if ($idAsal <= 0 || $idTuj <= 0 || $idAsal === $idTuj) {
            return ['ok' => false, 'error' => 'Rekening asal dan tujuan harus dipilih dan tidak boleh sama.'];
        }
        if ($nomAsal <= 0 || $nomTuj <= 0) {
            return ['ok' => false, 'error' => 'Nominal transfer harus > 0.'];
        }
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $existing = null;
        if ($idEdit > 0) {
            $existing = $this->db->where('id', $idEdit)->get('acc_kas_bank_transaksi')->row();
            if (!$existing || $existing->status !== 'POSTED' || $existing->jenis_transaksi !== 'TRANSFER') {
                return ['ok' => false, 'error' => 'Dokumen Transfer Bank tidak ditemukan atau sudah VOID.'];
            }
            if (!empty($existing->id_jurnal) && $this->isJournalReconciled((int) $existing->id_jurnal)) {
                return ['ok' => false, 'error' => 'Transfer Bank ini sudah terekonsiliasi di Rekonsiliasi Bank dan terkunci dari edit.'];
            }
            $oldPer = $accEngine->assertPeriodOpen($existing->tgl_transaksi);
            if (!$oldPer['ok']) {
                return ['ok' => false, 'error' => 'Periode tanggal transfer lama (' . $existing->tgl_transaksi . ') sudah ditutup.'];
            }
        }

        $calc = self::calculateTransferJournal($nomAsal, $kursAsal, $nomTuj, $kursTuj, $biayaAdmin);

        $this->db->trans_begin();

        if ($existing && !empty($existing->id_jurnal)) {
            $vOld = $accEngine->voidJournal((int) $existing->id_jurnal, 'Revisi Transfer Bank ' . $existing->no_transaksi, $existing->tgl_transaksi, false);
            if (!$vOld['ok']) {
                $this->db->trans_rollback();
                return $vOld;
            }
        }

        $setting = $accEngine->getSetting();
        $prefix  = ($setting && !empty($setting->prefix_transfer)) ? $setting->prefix_transfer : 'TB';
        $noTrx   = $existing ? $existing->no_transaksi : $accEngine->generateNoDokumen('TRANSFER_BANK', $prefix, $tgl);
        $now     = date('Y-m-d H:i:s');

        $trfData = [
            'no_transaksi'        => $noTrx,
            'tgl_transaksi'       => $tgl,
            'jenis_transaksi'     => 'TRANSFER',
            'id_coa_asal'         => $idAsal,
            'id_coa_tujuan'       => $idTuj,
            'no_referensi'        => trim((string) ($h['no_referensi'] ?? '')) ?: null,
            'currency_code'       => $currAsal,
            'kurs'                => $kursAsal,
            'currency_tujuan'     => $currTuj,
            'kurs_tujuan'         => $kursTuj,
            'nominal_orig'        => $nomAsal,
            'nominal_idr'         => $calc['kredit_asal_idr'],
            'nominal_tujuan_orig' => $nomTuj,
            'nominal_tujuan_idr'  => $calc['debit_tujuan_idr'],
            'biaya_admin_idr'     => $biayaAdmin,
            'selisih_kurs_idr'    => $calc['fx_diff_idr'],
            'deskripsi'           => trim((string) ($h['deskripsi'] ?? '')) ?: 'Transfer Antar Rekening',
            'status'              => 'POSTED',
        ];

        if ($existing) {
            $idTrx = (int) $existing->id;
            $this->db->where('id', $idTrx)->update('acc_kas_bank_transaksi', $trfData);
        } else {
            $trfData['created_by'] = $userId;
            $trfData['created_at'] = $now;
            $this->db->insert('acc_kas_bank_transaksi', $trfData);
            $idTrx = (int) $this->db->insert_id();
        }

        $jLines = [
            ['id_coa' => $idTuj, 'debit_idr' => $calc['debit_tujuan_idr'], 'kredit_idr' => 0, 'currency_code' => $currTuj, 'kurs' => $kursTuj, 'debit_orig' => $nomTuj, 'keterangan' => 'Masuk Transfer ' . $noTrx],
            ['id_coa' => $idAsal, 'debit_idr' => 0, 'kredit_idr' => round($calc['kredit_asal_idr'] + $biayaAdmin, 2), 'currency_code' => $currAsal, 'kurs' => $kursAsal, 'kredit_orig' => round($nomAsal + ($biayaAdmin / $kursAsal), 2), 'keterangan' => 'Keluar Transfer ' . $noTrx],
        ];
        if ($biayaAdmin > 0) {
            $coaAdm = $accEngine->getDefaultCoaId('coa_biaya_bank');
            $jLines[] = ['id_coa' => $coaAdm, 'debit_idr' => $biayaAdmin, 'kredit_idr' => 0, 'keterangan' => 'Biaya Admin Transfer ' . $noTrx];
        }
        if ($calc['fx_loss_idr'] > 0.009) {
            $jLines[] = ['id_coa' => $accEngine->getDefaultCoaId('coa_rugi_kurs_real'), 'debit_idr' => $calc['fx_loss_idr'], 'kredit_idr' => 0, 'keterangan' => 'Selisih Kurs Transfer ' . $noTrx];
        } elseif ($calc['fx_gain_idr'] > 0.009) {
            $jLines[] = ['id_coa' => $accEngine->getDefaultCoaId('coa_laba_kurs_real'), 'debit_idr' => 0, 'kredit_idr' => $calc['fx_gain_idr'], 'keterangan' => 'Selisih Kurs Transfer ' . $noTrx];
        }

        $jRes = $accEngine->postJournal([
            'tgl_jurnal'    => $tgl,
            'sumber_modul'  => 'TRANSFER_BANK',
            'sumber_id'     => $idTrx,
            'sumber_no'     => $noTrx,
            'deskripsi'     => 'Transfer Antar Bank ' . $noTrx,
            'currency_code' => $currAsal,
            'kurs'          => $kursAsal,
            'is_auto'       => 1,
            'created_by'    => $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }
        $this->db->where('id', $idTrx)->update('acc_kas_bank_transaksi', ['id_jurnal' => (int) $jRes['id_jurnal']]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal memposting transfer antar bank.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idTrx, 'no_transaksi' => $noTrx, 'id_jurnal' => (int) $jRes['id_jurnal'], 'no_jurnal' => $jRes['no_jurnal'], 'revised' => (bool) $existing];
    }

    /**
     * Check whether any journal line on a bank account is already locked by Bank Reconciliation.
     */
    public function isJournalReconciled($idJurnal)
    {
        if ((int) $idJurnal <= 0 || !$this->_tableExistsDirect('acc_rekonsiliasi_mutasi')) {
            return false;
        }
        $cnt = (int) $this->db->select('rm.id')
            ->from('acc_rekonsiliasi_mutasi rm')
            ->join('acc_jurnal_detail jd', 'jd.id = rm.id_jurnal_detail', 'inner')
            ->where('jd.id_jurnal', (int) $idJurnal)
            ->where('rm.status_cocok', 'MATCHED')
            ->count_all_results();
        if ($cnt > 0) {
            return true;
        }
        if ($this->_tableExistsDirect('acc_rekonsiliasi_bank')) {
            $lockedPer = (int) $this->db->select('rb.id')
                ->from('acc_rekonsiliasi_bank rb')
                ->join('acc_jurnal_detail jd', 'jd.id_coa = rb.id_coa', 'inner')
                ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal AND jh.tahun = rb.tahun AND jh.bulan = rb.bulan', 'inner')
                ->where('jh.id', (int) $idJurnal)
                ->where('rb.status', 'RECONCILED')
                ->count_all_results();
            if ($lockedPer > 0) {
                return true;
            }
        }
        return false;
    }

    public function voidKasBankTrx($idTrx, $reason, $userId, $accEngine)
    {
        $trx = $this->db->where('id', (int) $idTrx)->get('acc_kas_bank_transaksi')->row();
        if (!$trx || $trx->status === 'VOID') {
            return ['ok' => false, 'error' => 'Transaksi tidak ditemukan atau sudah VOID.'];
        }
        if (!empty($trx->id_jurnal) && $this->isJournalReconciled((int) $trx->id_jurnal)) {
            return ['ok' => false, 'error' => 'Transaksi Kas/Bank ini sudah terekonsiliasi di Rekonsiliasi Bank dan terkunci dari VOID.'];
        }
        $this->db->trans_begin();
        if (!empty($trx->id_jurnal)) {
            $vRes = $accEngine->voidJournal((int) $trx->id_jurnal, $reason, $trx->tgl_transaksi, false);
            if (!$vRes['ok']) {
                $this->db->trans_rollback();
                return $vRes;
            }
        }
        $this->db->where('id', (int) $trx->id)->update('acc_kas_bank_transaksi', [
            'status'      => 'VOID',
            'void_by'     => $userId,
            'void_at'     => date('Y-m-d H:i:s'),
            'void_reason' => $reason,
        ]);
        if (!empty($trx->id_pencatatan_beban) && $trx->jenis_transaksi === 'KELUAR') {
            $this->load->model('Md_acc_expense', 'md_acc_expense');
            $bebanRow = $this->md_acc_expense->getById((int) $trx->id_pencatatan_beban);
            $revAmt   = (float) $trx->nominal_idr;
            if ($bebanRow && $this->_tableExistsDirect('acc_kas_bank_detail')) {
                $detRow = $this->db->select('COALESCE(SUM(nominal_idr), 0) AS amt', false)
                    ->where('id_transaksi', (int) $trx->id)
                    ->where('id_coa', (int) $bebanRow->id_coa_hutang_beban)
                    ->get('acc_kas_bank_detail')->row();
                if ($detRow && (float) $detRow->amt > 0) {
                    $revAmt = (float) $detRow->amt;
                }
            }
            $this->md_acc_expense->reversePayment((int) $trx->id_pencatatan_beban, $revAmt);
        }
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal membatalkan transaksi Kas/Bank.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_transaksi' => $trx->no_transaksi];
    }

    /* =========================================================================
       REKONSILIASI BANK
       ========================================================================= */

    public function getReconciliationWorkspace($idRekening, $bulan, $tahun)
    {
        $rek = $this->db->select('r.*, c.kode_akun, c.nama_akun')
            ->from('acc_rekening_bank r')
            ->join('acc_coa c', 'c.id = r.id_coa', 'inner')
            ->where('r.id', (int) $idRekening)
            ->get()
            ->row();
        if (!$rek) {
            return null;
        }

        $rekon = $this->db->where('id_rekening', (int) $idRekening)
            ->where('tahun', (int) $tahun)
            ->where('bulan', (int) $bulan)
            ->get('acc_rekonsiliasi_bank')
            ->row();

        $mutasiRows = $rekon
            ? $this->db->where('id_rekonsiliasi', (int) $rekon->id)->order_by('tgl_mutasi', 'ASC')->order_by('id', 'ASC')->get('acc_rekonsiliasi_mutasi')->result()
            : [];

        $endDate  = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', (int) $tahun, (int) $bulan)));
        $isValas  = strtoupper((string) ($rek->currency_code ?? 'IDR')) !== 'IDR';
        $drCol    = $isValas ? 'jd.debit_orig' : 'jd.debit_idr';
        $crCol    = $isValas ? 'jd.kredit_orig' : 'jd.kredit_idr';

        $bookBalRow = $this->db->select("COALESCE(SUM({$drCol} - {$crCol}), 0) AS saldo_buku", false)
            ->from('acc_jurnal_detail jd')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
            ->where('jd.id_coa', (int) $rek->id_coa)
            ->where('jh.status', 'POSTED')
            ->where('jh.tgl_jurnal <=', $endDate)
            ->get()->row();
        $saldoBuku = $bookBalRow ? round((float) $bookBalRow->saldo_buku, 2) : 0.0;

        // Include current-month book lines + prior-month unmatched carryover items, excluding void/reversed pairs
        $bookLines = $this->db->select("jd.id AS id_jurnal_detail, jh.id AS id_jurnal, jh.no_jurnal, jh.tgl_jurnal, jh.deskripsi, jd.keterangan, {$drCol} AS debit_idr, {$crCol} AS kredit_idr, rm.id AS matched_mutasi_id", false)
            ->from('acc_jurnal_detail jd')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
            ->join('acc_rekonsiliasi_mutasi rm', 'rm.id_jurnal_detail = jd.id AND rm.status_cocok = "MATCHED"', 'left', false)
            ->where('jd.id_coa', (int) $rek->id_coa)
            ->where('jh.status', 'POSTED')
            ->where('jh.reversed_by_id IS NULL', null, false)
            ->where('jh.reversal_of_id IS NULL', null, false)
            ->where('jh.tgl_jurnal <=', $endDate)
            ->group_start()
                ->group_start()->where('jh.tahun', (int) $tahun)->where('jh.bulan', (int) $bulan)->group_end()
                ->or_where('rm.id IS NULL', null, false)
            ->group_end()
            ->order_by('jh.tgl_jurnal', 'ASC')
            ->order_by('jd.id', 'ASC')
            ->get()
            ->result();

        $matchedCnt       = 0;
        $depositsInTrans  = 0.0;
        $outstandingChks  = 0.0;
        foreach ($mutasiRows as $mr) {
            if ($mr->status_cocok === 'MATCHED') {
                $matchedCnt++;
            }
        }
        foreach ($bookLines as $bl) {
            if (empty($bl->matched_mutasi_id)) {
                $depositsInTrans = round($depositsInTrans + (float) $bl->debit_idr, 2);
                $outstandingChks = round($outstandingChks + (float) $bl->kredit_idr, 2);
            }
        }
        $saldoRek     = $rekon ? (float) $rekon->saldo_akhir_rekening_koran : 0.0;
        $adjustedBank = round($saldoRek + $depositsInTrans - $outstandingChks, 2);

        return [
            'rekening'      => $rek,
            'rekonsiliasi'  => $rekon,
            'mutasi'        => $mutasiRows,
            'book_lines'    => $bookLines,
            'summary'       => [
                'currency_code'       => $rek->currency_code ?: 'IDR',
                'saldo_buku'          => $saldoBuku,
                'saldo_bank'          => $saldoRek,
                'deposits_in_transit' => $depositsInTrans,
                'outstanding_checks'  => $outstandingChks,
                'adjusted_bank'       => $adjustedBank,
                'selisih'             => round($adjustedBank - $saldoBuku, 2),
                'raw_selisih'         => round($saldoRek - $saldoBuku, 2),
                'total_mutasi'        => count($mutasiRows),
                'matched_mutasi'      => $matchedCnt,
                'total_book'          => count($bookLines),
            ],
        ];
    }

    public function importBankStatementRows($idRekening, $bulan, $tahun, array $rows, $saldoAkhirBank = null)
    {
        $rek = $this->db->where('id', (int) $idRekening)->get('acc_rekening_bank')->row();
        if (!$rek) {
            return ['ok' => false, 'error' => 'Rekening tidak ditemukan.'];
        }
        if (empty($rows)) {
            return ['ok' => false, 'error' => 'Tidak ada baris mutasi valid untuk diimpor.'];
        }

        $this->db->trans_begin();

        $rekon = $this->db->where('id_rekening', (int) $idRekening)->where('tahun', (int) $tahun)->where('bulan', (int) $bulan)->get('acc_rekonsiliasi_bank')->row();
        if ($rekon && $rekon->status === 'RECONCILED') {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Periode Rekonsiliasi Bank ini sudah berstatus RECONCILED dan terkunci. Tidak dapat ditimpa ulang.'];
        }
        $lastSaldo = $saldoAkhirBank !== null ? (float) $saldoAkhirBank : 0.0;
        if ($saldoAkhirBank === null) {
            $lastRow = end($rows);
            if ($lastRow && isset($lastRow['saldo_bank'])) {
                $lastSaldo = (float) $lastRow['saldo_bank'];
            }
        }

        $now = date('Y-m-d H:i:s');
        $matchedFingerprints = [];
        if ($rekon) {
            $idRekon = (int) $rekon->id;
            $this->db->where('id', $idRekon)->update('acc_rekonsiliasi_bank', [
                'saldo_akhir_rekening_koran' => $lastSaldo,
                'status'                     => 'OPEN',
                'updated_at'                 => $now,
            ]);
            // Snapshot matched rows so re-uploading the statement never duplicates already-matched lines
            $matchedRows = $this->db->where('id_rekonsiliasi', $idRekon)->where('status_cocok', 'MATCHED')->get('acc_rekonsiliasi_mutasi')->result();
            foreach ($matchedRows as $mr) {
                $fp = $mr->tgl_mutasi . '|' . number_format((float) $mr->debit_bank, 2, '.', '') . '|' . number_format((float) $mr->kredit_bank, 2, '.', '') . '|' . trim((string) $mr->no_ref);
                $matchedFingerprints[$fp] = ($matchedFingerprints[$fp] ?? 0) + 1;
            }
            // Replace unmatched lines only so previously matched ones stay intact
            $this->db->where('id_rekonsiliasi', $idRekon)->where('status_cocok', 'UNMATCHED')->delete('acc_rekonsiliasi_mutasi');
        } else {
            $this->db->insert('acc_rekonsiliasi_bank', [
                'id_rekening'                => (int) $idRekening,
                'id_coa'                     => (int) $rek->id_coa,
                'tahun'                      => (int) $tahun,
                'bulan'                      => (int) $bulan,
                'saldo_akhir_rekening_koran' => $lastSaldo,
                'status'                     => 'OPEN',
                'updated_at'                 => $now,
            ]);
            $idRekon = (int) $this->db->insert_id();
        }

        $inserts = [];
        foreach ($rows as $r) {
            $drB = round(max(0.0, (float) ($r['debit_bank'] ?? 0)), 2);
            $crB = round(max(0.0, (float) ($r['kredit_bank'] ?? 0)), 2);
            $ref = !empty($r['no_ref']) ? substr((string) $r['no_ref'], 0, 95) : null;
            $fp  = $r['tgl_mutasi'] . '|' . number_format($drB, 2, '.', '') . '|' . number_format($crB, 2, '.', '') . '|' . trim((string) $ref);
            if (!empty($matchedFingerprints[$fp])) {
                $matchedFingerprints[$fp]--;
                continue;
            }
            $inserts[] = [
                'id_rekonsiliasi' => $idRekon,
                'tgl_mutasi'      => $r['tgl_mutasi'],
                'uraian'          => substr((string) ($r['uraian'] ?? 'Mutasi Bank'), 0, 250),
                'no_ref'          => $ref,
                'debit_bank'      => $drB,
                'kredit_bank'     => $crB,
                'saldo_bank'      => isset($r['saldo_bank']) ? round((float) $r['saldo_bank'], 2) : null,
                'status_cocok'    => 'UNMATCHED',
            ];
        }
        if (!empty($inserts)) {
            $this->db->insert_batch('acc_rekonsiliasi_mutasi', $inserts);
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan mutasi rekening koran.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id_rekonsiliasi' => $idRekon, 'imported' => count($inserts)];
    }

    public function runAutoMatch($idRekening, $bulan, $tahun)
    {
        $ws = $this->getReconciliationWorkspace($idRekening, $bulan, $tahun);
        if (!$ws || empty($ws['mutasi'])) {
            return ['ok' => false, 'error' => 'Belum ada mutasi rekening koran yang diimpor pada periode ini.'];
        }

        $bankArr = [];
        foreach ($ws['mutasi'] as $m) {
            if ($m->status_cocok === 'UNMATCHED') {
                $bankArr[] = (array) $m;
            }
        }
        $bookArr = [];
        foreach ($ws['book_lines'] as $b) {
            if (empty($b->matched_mutasi_id)) {
                $bookArr[] = (array) $b;
            }
        }

        $pairs = self::autoMatchBankStatements($bankArr, $bookArr, 3);
        $now   = date('Y-m-d H:i:s');
        foreach ($pairs as $p) {
            $this->db->where('id', $p['bank_id'])->update('acc_rekonsiliasi_mutasi', [
                'status_cocok'     => 'MATCHED',
                'id_jurnal_detail' => $p['book_id'],
                'matched_at'       => $now,
            ]);
        }

        return ['ok' => true, 'matched_count' => count($pairs)];
    }

    public function setManualMatch($idMutasi, $idJurnalDetail = null)
    {
        $m = $this->db->select('rm.*, rb.status AS recon_status')
            ->from('acc_rekonsiliasi_mutasi rm')
            ->join('acc_rekonsiliasi_bank rb', 'rb.id = rm.id_rekonsiliasi', 'left')
            ->where('rm.id', (int) $idMutasi)->get()->row();
        if (!$m) {
            return ['ok' => false, 'error' => 'Baris mutasi tidak ditemukan.'];
        }
        if (($m->recon_status ?? '') === 'RECONCILED') {
            return ['ok' => false, 'error' => 'Periode Rekonsiliasi Bank sudah berstatus RECONCILED dan terkunci dari perubahan.'];
        }
        if ($idJurnalDetail) {
            $this->db->where('id', (int) $idMutasi)->update('acc_rekonsiliasi_mutasi', [
                'status_cocok'     => 'MATCHED',
                'id_jurnal_detail' => (int) $idJurnalDetail,
                'matched_at'       => date('Y-m-d H:i:s'),
            ]);
        } else {
            $this->db->where('id', (int) $idMutasi)->update('acc_rekonsiliasi_mutasi', [
                'status_cocok'     => 'UNMATCHED',
                'id_jurnal_detail' => null,
                'matched_at'       => null,
            ]);
        }
        return ['ok' => true];
    }

    public function quickPostBankAdjustment($idMutasi, $idCoaLawan, $userId, $accEngine)
    {
        $m = $this->db->select('rm.*, rb.id_coa AS id_coa_bank, rb.id_rekening')
            ->from('acc_rekonsiliasi_mutasi rm')
            ->join('acc_rekonsiliasi_bank rb', 'rb.id = rm.id_rekonsiliasi', 'inner')
            ->where('rm.id', (int) $idMutasi)
            ->get()
            ->row();
        if (!$m || $m->status_cocok === 'MATCHED') {
            return ['ok' => false, 'error' => 'Mutasi tidak valid atau sudah cocok.'];
        }

        $isIn = ((float) $m->kredit_bank > 0);
        $amt  = $isIn ? (float) $m->kredit_bank : (float) $m->debit_bank;
        if ($amt <= 0 || (int) $idCoaLawan <= 0) {
            return ['ok' => false, 'error' => 'Nominal mutasi dan akun lawan wajib valid.'];
        }

        $res = $this->postKasBankTrx([
            'jenis_transaksi' => $isIn ? 'MASUK' : 'KELUAR',
            'tgl_transaksi'   => $m->tgl_mutasi,
            'id_coa_asal'     => (int) $m->id_coa_bank,
            'no_referensi'    => $m->no_ref,
            'deskripsi'       => 'Penyesuaian Rekonsiliasi Bank: ' . $m->uraian,
        ], [
            ['id_coa' => (int) $idCoaLawan, 'nominal_orig' => $amt, 'keterangan' => $m->uraian],
        ], $userId, $accEngine);

        if (!$res['ok']) {
            return $res;
        }

        $jd = $this->db->where('id_jurnal', (int) $res['id_jurnal'])->where('id_coa', (int) $m->id_coa_bank)->get('acc_jurnal_detail')->row();
        if ($jd) {
            $this->setManualMatch((int) $m->id, (int) $jd->id);
        }

        return ['ok' => true, 'no_transaksi' => $res['no_transaksi'], 'no_jurnal' => $res['no_jurnal']];
    }

    public function finalizeReconciliation($idRekening, $bulan, $tahun, $saldoBank, $userId, $allowUnbalanced = false)
    {
        $ws = $this->getReconciliationWorkspace($idRekening, $bulan, $tahun);
        if (!$ws) {
            return ['ok' => false, 'error' => 'Rekening tidak ditemukan.'];
        }
        $adjBank = round((float) $saldoBank + (float) ($ws['summary']['deposits_in_transit'] ?? 0) - (float) ($ws['summary']['outstanding_checks'] ?? 0), 2);
        $diff    = round($adjBank - (float) ($ws['summary']['saldo_buku'] ?? 0), 2);
        if (!$allowUnbalanced && abs($diff) > 0.01) {
            return ['ok' => false, 'error' => 'Rekonsiliasi belum seimbang! Selisih Adjusted Bank vs Buku = Rp ' . number_format($diff, 2, ',', '.') . '. Cocokkan mutasi atau buat penyesuaian cepat terlebih dahulu.'];
        }
        $rekon = $this->db->where('id_rekening', (int) $idRekening)->where('tahun', (int) $tahun)->where('bulan', (int) $bulan)->get('acc_rekonsiliasi_bank')->row();
        if (!$rekon) {
            $rek = $this->db->where('id', (int) $idRekening)->get('acc_rekening_bank')->row();
            if (!$rek) {
                return ['ok' => false, 'error' => 'Rekening tidak ditemukan.'];
            }
            $this->db->insert('acc_rekonsiliasi_bank', [
                'id_rekening'                => (int) $idRekening,
                'id_coa'                     => (int) $rek->id_coa,
                'tahun'                      => (int) $tahun,
                'bulan'                      => (int) $bulan,
                'saldo_akhir_rekening_koran' => (float) $saldoBank,
                'status'                     => 'RECONCILED',
                'reconciled_by'              => $userId,
                'reconciled_at'              => date('Y-m-d H:i:s'),
                'updated_at'                 => date('Y-m-d H:i:s'),
            ]);
            return ['ok' => true];
        }
        $this->db->where('id', (int) $rekon->id)->update('acc_rekonsiliasi_bank', [
            'saldo_akhir_rekening_koran' => (float) $saldoBank,
            'status'                     => 'RECONCILED',
            'reconciled_by'              => $userId,
            'reconciled_at'              => date('Y-m-d H:i:s'),
            'updated_at'                 => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true];
    }

    /**
     * Petty Cash Imprest Fund status: ceiling (plafond), live GL book balance, and replenishment amount needed.
     */
    public function getPettyCashImprestStatus($idRekening, $asOfDate = null)
    {
        $rek = $this->db->where('id', (int) $idRekening)->get('acc_rekening_bank')->row();
        if (!$rek) {
            return ['ok' => false, 'is_petty_cash' => false, 'plafond_idr' => 0.0, 'saldo_buku_idr' => 0.0, 'replenishment_needed_idr' => 0.0];
        }
        $cutoff = $asOfDate ? date('Y-m-d', strtotime($asOfDate)) : date('Y-m-d');
        $balRow = $this->db->select("COALESCE(SUM(jd.debit_idr - jd.kredit_idr), 0) AS bal", false)
            ->from('acc_jurnal_detail jd')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
            ->where('jd.id_coa', (int) $rek->id_coa)
            ->where('jh.status', 'POSTED')
            ->where('jh.tgl_jurnal <=', $cutoff)
            ->get()->row();
        $saldo   = $balRow ? round((float) $balRow->bal, 2) : 0.0;
        $plafond = round((float) ($rek->imprest_plafond_idr ?? 0), 2);
        $need    = $plafond > 0 ? round(max(0.0, $plafond - $saldo), 2) : 0.0;
        return [
            'ok'                       => true,
            'id_rekening'              => (int) $rek->id,
            'id_coa'                   => (int) $rek->id_coa,
            'nama_rekening'            => (string) $rek->nama_rekening,
            'is_petty_cash'            => ((int) ($rek->is_petty_cash ?? 0) === 1),
            'plafond_idr'              => $plafond,
            'saldo_buku_idr'           => $saldo,
            'replenishment_needed_idr' => $need,
        ];
    }
}
