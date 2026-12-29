<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_ledger
 * Data access & business logic for Modul 2:
 * - Jurnal Umum (list, detail, edit/post/delete draft)
 * - Buku Besar (General Ledger with running balance)
 * - Neraca Saldo (Trial Balance 6-column)
 * - Saldo Awal Cut-Off (acc_saldo_awal + auto-offset 3-1002 + post to journal)
 */
class Md_acc_ledger extends CI_Model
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
        log_message('error', 'Md_acc_ledger DDL failed: ' . $this->lastSchemaError);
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

        if (!$this->_tableExistsDirect('acc_saldo_awal')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_saldo_awal` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `tgl_cut_off` DATE NOT NULL,
                `tahun` SMALLINT(4) NOT NULL,
                `id_coa` INT(11) UNSIGNED NOT NULL,
                `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
                `kurs` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `debit_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `kredit_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `debit_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `kredit_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `catatan` VARCHAR(255) NULL DEFAULT NULL,
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `status` ENUM('DRAFT','POSTED') NOT NULL DEFAULT 'DRAFT',
                `updated_by` INT(11) NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_sa_tgl_coa` (`tgl_cut_off`, `id_coa`),
                KEY `idx_acc_sa_jurnal` (`id_jurnal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        $db->db_debug        = $origDebug;
        self::$tablesChecked = true;
        return true;
    }

    /* =========================================================================
       JURNAL UMUM
       ========================================================================= */

    private function _applyJournalFilters($filters)
    {
        if (!empty($filters['tgl_dari'])) {
            $this->db->where('h.tgl_jurnal >=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $this->db->where('h.tgl_jurnal <=', $filters['tgl_sampai']);
        }
        if (!empty($filters['status'])) {
            $st = strtoupper($filters['status']);
            if ($st === 'VOID') {
                $this->db->group_start()
                    ->where('h.status', 'VOID')
                    ->or_where('h.reversed_by_id IS NOT NULL', null, false)
                    ->group_end();
            } else {
                $this->db->where('h.status', $st);
            }
        }
        if (!empty($filters['sumber_modul'])) {
            $this->db->where('h.sumber_modul', strtoupper($filters['sumber_modul']));
        }
        if (!empty($filters['keyword'])) {
            $kw = trim($filters['keyword']);
            $this->db->group_start()
                ->like('h.no_jurnal', $kw)
                ->or_like('h.sumber_no', $kw)
                ->or_like('h.deskripsi', $kw)
                ->group_end();
        }
    }

    public function getJournalList($filters = [], $limit = 300)
    {
        $this->db->select('h.*, pg.nama AS created_by_name, (SELECT COUNT(*) FROM acc_jurnal_detail d WHERE d.id_jurnal = h.id) AS line_count')
            ->from('acc_jurnal_header h')
            ->join('pengguna pg', 'pg.pengguna_id = h.created_by', 'left');
        $this->_applyJournalFilters($filters);
        return $this->db->order_by('h.tgl_jurnal', 'DESC')
            ->order_by('h.id', 'DESC')
            ->limit((int) $limit)
            ->get()
            ->result();
    }

    public function getJournalStats($filters = [])
    {
        $this->db->select("
            COUNT(*) AS total,
            SUM(CASE WHEN h.status = 'POSTED' AND h.reversed_by_id IS NULL THEN 1 ELSE 0 END) AS posted_cnt,
            SUM(CASE WHEN h.status = 'DRAFT' THEN 1 ELSE 0 END) AS draft_cnt,
            SUM(CASE WHEN h.status = 'VOID' OR h.reversed_by_id IS NOT NULL THEN 1 ELSE 0 END) AS void_cnt,
            COALESCE(SUM(CASE WHEN h.status = 'POSTED' AND h.reversed_by_id IS NULL AND (h.sumber_modul != 'REVERSAL' OR h.reversal_of_id IS NULL) THEN h.total_debit_idr ELSE 0 END), 0) AS sum_posted_idr
        ")->from('acc_jurnal_header h');
        $this->_applyJournalFilters($filters);
        return $this->db->get()->row();
    }

    public function getJournalSources()
    {
        $rows = $this->db->select('DISTINCT(sumber_modul) AS sumber_modul')
            ->from('acc_jurnal_header')
            ->order_by('sumber_modul', 'ASC')
            ->get()
            ->result();
        $list = ['MANUAL', 'SALDO_AWAL', 'REVERSAL'];
        foreach ($rows as $r) {
            if (!empty($r->sumber_modul) && !in_array($r->sumber_modul, $list, true)) {
                $list[] = $r->sumber_modul;
            }
        }
        return $list;
    }

    public function getJournalById($id)
    {
        $header = $this->db->select('h.*, pg.nama AS created_by_name, pv.nama AS void_by_name, rev.no_jurnal AS reversal_of_no, revd.no_jurnal AS reversed_by_no')
            ->from('acc_jurnal_header h')
            ->join('pengguna pg', 'pg.pengguna_id = h.created_by', 'left')
            ->join('pengguna pv', 'pv.pengguna_id = h.void_by', 'left')
            ->join('acc_jurnal_header rev', 'rev.id = h.reversal_of_id', 'left')
            ->join('acc_jurnal_header revd', 'revd.id = h.reversed_by_id', 'left')
            ->where('h.id', (int) $id)
            ->get()
            ->row();
        if (!$header) {
            return null;
        }
        $header->lines = $this->db->select('d.*, c.kode_akun, c.nama_akun, c.tipe_akun, c.saldo_normal')
            ->from('acc_jurnal_detail d')
            ->join('acc_coa c', 'c.id = d.id_coa', 'left')
            ->where('d.id_jurnal', (int) $id)
            ->order_by('d.line_no', 'ASC')
            ->get()
            ->result();
        return $header;
    }

    public function updateDraftJournal($id, array $headerData, array $normalizedLines, $totalDebit, $totalKredit)
    {
        $existing = $this->db->where('id', (int) $id)->get('acc_jurnal_header')->row();
        if (!$existing) {
            return ['ok' => false, 'error' => 'Jurnal tidak ditemukan.'];
        }
        if ($existing->status !== 'DRAFT') {
            return ['ok' => false, 'error' => 'Hanya jurnal berstatus DRAFT yang dapat diubah. Jurnal POSTED harus dibatalkan lewat Void/Reversal.'];
        }

        $now    = date('Y-m-d H:i:s');
        $tgl    = $headerData['tgl_jurnal'];
        $status = $headerData['status'];

        $this->db->trans_begin();

        $updatePayload = [
            'tgl_jurnal'       => $tgl,
            'tahun'            => (int) date('Y', strtotime($tgl)),
            'bulan'            => (int) date('n', strtotime($tgl)),
            'sumber_no'        => $headerData['sumber_no'] ?? null,
            'deskripsi'        => $headerData['deskripsi'] ?? null,
            'currency_code'    => $headerData['currency_code'],
            'kurs'             => $headerData['kurs'],
            'total_debit_idr'  => $totalDebit,
            'total_kredit_idr' => $totalKredit,
            'status'           => $status,
            'updated_at'       => $now,
        ];
        if (!empty($headerData['no_jurnal'])) {
            $updatePayload['no_jurnal'] = $headerData['no_jurnal'];
        }
        if ($status === 'POSTED') {
            $updatePayload['posted_by'] = $headerData['posted_by'] ?? null;
            $updatePayload['posted_at'] = $now;
        }

        $this->db->where('id', (int) $id)->update('acc_jurnal_header', $updatePayload);
        $this->db->where('id_jurnal', (int) $id)->delete('acc_jurnal_detail');

        $detailRows = [];
        foreach ($normalizedLines as $nl) {
            $nl['id_jurnal'] = (int) $id;
            $detailRows[]    = $nl;
        }
        $this->db->insert_batch('acc_jurnal_detail', $detailRows);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal memperbarui draft jurnal.'];
        }
        $this->db->trans_commit();

        return [
            'ok'        => true,
            'id_jurnal' => (int) $id,
            'no_jurnal' => $updatePayload['no_jurnal'] ?? $existing->no_jurnal,
        ];
    }

    /**
     * Audit-safe revision of a POSTED manual journal:
     * Reverses the original journal on its original date and posts a fresh replacement journal atomically.
     */
    public function revisePostedJournal($id, array $headerData, array $rawLines, $userId, $accEngine)
    {
        $existing = $this->db->where('id', (int) $id)->get('acc_jurnal_header')->row();
        if (!$existing) {
            return ['ok' => false, 'error' => 'Jurnal tidak ditemukan.'];
        }
        if ($existing->status !== 'POSTED') {
            return ['ok' => false, 'error' => 'Hanya jurnal POSTED yang direvisi dengan metode ini.'];
        }
        if (!empty($existing->reversed_by_id) || !empty($existing->reversal_of_id) || strtoupper((string) $existing->sumber_modul) === 'REVERSAL') {
            return ['ok' => false, 'error' => 'Jurnal yang sudah dibatalkan atau jurnal balik tidak dapat direvisi.'];
        }
        if ((int) $existing->is_auto === 1 && !in_array(strtoupper((string) $existing->sumber_modul), ['MANUAL', 'JURNAL_UMUM'], true)) {
            return ['ok' => false, 'error' => 'Jurnal otomatis dari modul ' . $existing->sumber_modul . ' harus diedit melalui modul asalnya agar subledger tetap sinkron.'];
        }
        if ($accEngine->isJournalReconciled((int) $id)) {
            return ['ok' => false, 'error' => 'Jurnal ini sudah terekonsiliasi di Rekonsiliasi Bank sehingga tidak dapat direvisi.'];
        }
        $oldPer = $accEngine->assertPeriodOpen($existing->tgl_jurnal);
        if (!$oldPer['ok']) {
            return $oldPer;
        }
        $newPer = $accEngine->assertPeriodOpen($headerData['tgl_jurnal']);
        if (!$newPer['ok']) {
            return $newPer;
        }

        $this->db->trans_begin();
        $vRes = $accEngine->voidJournal((int) $id, 'Revisi jurnal manual ' . $existing->no_jurnal, $existing->tgl_jurnal, false);
        if (!$vRes['ok']) {
            $this->db->trans_rollback();
            return $vRes;
        }

        // Keep unique no_jurnal (original number stays on the reversed audit row)
        $reqNo = trim((string) ($headerData['no_jurnal'] ?? ''));
        if ($reqNo === '' || $reqNo === $existing->no_jurnal) {
            $reqNo = '';
        }
        if ($reqNo === '' && ($headerData['status'] ?? 'POSTED') === 'DRAFT') {
            $reqNo = 'DRAFT-' . date('YmdHis') . '-' . rand(100, 999);
        }

        $newRes = $accEngine->postJournal([
            'no_jurnal'     => $reqNo,
            'tgl_jurnal'    => $headerData['tgl_jurnal'],
            'sumber_modul'  => 'MANUAL',
            'sumber_no'     => $headerData['sumber_no'] ?? null,
            'deskripsi'     => $headerData['deskripsi'] ?? ('Revisi dari ' . $existing->no_jurnal),
            'currency_code' => $headerData['currency_code'] ?? 'IDR',
            'kurs'          => $headerData['kurs'] ?? 1.0,
            'id_divisi'     => $headerData['id_divisi'] ?? null,
            'id_departemen' => $headerData['id_departemen'] ?? null,
            'id_proyek'     => $headerData['id_proyek'] ?? null,
            'status'        => $headerData['status'] ?? 'POSTED',
            'is_auto'       => 0,
            'created_by'    => $userId,
        ], $rawLines, false);

        if (!$newRes['ok']) {
            $this->db->trans_rollback();
            return $newRes;
        }
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal merevisi jurnal.'];
        }
        $this->db->trans_commit();
        $newRes['revised_from'] = $existing->no_jurnal;
        return $newRes;
    }

    public function postDraftJournal($id, $accEngine, $userId = null)
    {
        $journal = $this->getJournalById($id);
        if (!$journal) {
            return ['ok' => false, 'error' => 'Jurnal tidak ditemukan.'];
        }
        if ($journal->status !== 'DRAFT') {
            return ['ok' => false, 'error' => 'Jurnal sudah berstatus ' . $journal->status . '.'];
        }

        $periodCheck = $accEngine->assertPeriodOpen($journal->tgl_jurnal);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $linesArr = [];
        foreach ($journal->lines as $l) {
            $linesArr[] = [
                'id_coa'        => (int) $l->id_coa,
                'keterangan'    => $l->keterangan,
                'debit_idr'     => (float) $l->debit_idr,
                'kredit_idr'    => (float) $l->kredit_idr,
                'currency_code' => $l->currency_code,
                'kurs'          => (float) $l->kurs,
                'debit_orig'    => (float) $l->debit_orig,
                'kredit_orig'   => (float) $l->kredit_orig,
            ];
        }

        $val = $accEngine->validateLines($linesArr);
        if (!$val['ok']) {
            return $val;
        }

        $this->db->trans_begin();
        $noJurnal = $journal->no_jurnal;
        if (strpos($noJurnal, 'DRAFT-') === 0) {
            $setting  = $accEngine->getSetting();
            $prefix   = !empty($setting->prefix_jurnal) ? $setting->prefix_jurnal : 'JV';
            $noJurnal = $accEngine->generateNoDokumen('JURNAL', $prefix, $journal->tgl_jurnal);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->where('id', (int) $id)->update('acc_jurnal_header', [
            'no_jurnal'        => $noJurnal,
            'total_debit_idr'  => $val['total_debit'],
            'total_kredit_idr' => $val['total_kredit'],
            'status'           => 'POSTED',
            'posted_by'        => $userId,
            'posted_at'        => $now,
            'updated_at'       => $now,
        ]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal memposting draft jurnal.'];
        }
        $this->db->trans_commit();

        return ['ok' => true, 'id_jurnal' => (int) $id, 'no_jurnal' => $noJurnal];
    }

    public function deleteDraftJournal($id)
    {
        $existing = $this->db->where('id', (int) $id)->get('acc_jurnal_header')->row();
        if (!$existing) {
            return ['ok' => false, 'error' => 'Jurnal tidak ditemukan.'];
        }
        if ($existing->status !== 'DRAFT') {
            return ['ok' => false, 'error' => 'Hanya jurnal DRAFT yang dapat dihapus.'];
        }

        $this->db->trans_begin();
        $this->db->where('id_jurnal', (int) $id)->delete('acc_jurnal_detail');
        $this->db->where('id', (int) $id)->delete('acc_jurnal_header');
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menghapus draft jurnal.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_jurnal' => $existing->no_jurnal];
    }

    /* =========================================================================
       BUKU BESAR & NERACA SALDO
       ========================================================================= */

    /**
     * Pure helper for running balance math (unit-testable without DB).
     */
    public static function computeSignedDelta($saldoNormal, $debitIdr, $kreditIdr)
    {
        $d = (float) $debitIdr;
        $k = (float) $kreditIdr;
        return ($saldoNormal === 'K') ? ($k - $d) : ($d - $k);
    }

    /**
     * Pure helper to split raw Debit/Credit totals into net Debit/Credit column pair for Trial Balance.
     */
    public static function splitNetDebitCredit($rawDebit, $rawKredit)
    {
        $d = round((float) $rawDebit, 2);
        $k = round((float) $rawKredit, 2);
        if (abs($d - $k) < 0.01) {
            return ['debit' => 0.0, 'kredit' => 0.0];
        }
        if ($d > $k) {
            return ['debit' => round($d - $k, 2), 'kredit' => 0.0];
        }
        return ['debit' => 0.0, 'kredit' => round($k - $d, 2)];
    }

    public function getGeneralLedger($idCoa, $tglDari, $tglSampai)
    {
        $coa = $this->md_acc_core->getCoaById($idCoa);
        if (!$coa) {
            return null;
        }

        // Opening balance before $tglDari
        $openRow = $this->db->select('COALESCE(SUM(d.debit_idr), 0) AS sum_d, COALESCE(SUM(d.kredit_idr), 0) AS sum_k')
            ->from('acc_jurnal_detail d')
            ->join('acc_jurnal_header h', 'h.id = d.id_jurnal')
            ->where('d.id_coa', (int) $idCoa)
            ->where('h.status', 'POSTED')
            ->where('h.tgl_jurnal <', $tglDari)
            ->get()
            ->row();

        $saldoAwal = round(self::computeSignedDelta(
            $coa->saldo_normal,
            $openRow ? $openRow->sum_d : 0,
            $openRow ? $openRow->sum_k : 0
        ), 2);

        $lines = $this->db->select('d.*, h.id AS header_id, h.no_jurnal, h.tgl_jurnal, h.sumber_modul, h.sumber_no, h.deskripsi AS header_deskripsi')
            ->from('acc_jurnal_detail d')
            ->join('acc_jurnal_header h', 'h.id = d.id_jurnal')
            ->where('d.id_coa', (int) $idCoa)
            ->where('h.status', 'POSTED')
            ->where('h.tgl_jurnal >=', $tglDari)
            ->where('h.tgl_jurnal <=', $tglSampai)
            ->order_by('h.tgl_jurnal', 'ASC')
            ->order_by('h.id', 'ASC')
            ->order_by('d.line_no', 'ASC')
            ->get()
            ->result();

        $running     = $saldoAwal;
        $totalDebit  = 0.0;
        $totalKredit = 0.0;
        foreach ($lines as $row) {
            $d           = round((float) $row->debit_idr, 2);
            $k           = round((float) $row->kredit_idr, 2);
            $totalDebit  = round($totalDebit + $d, 2);
            $totalKredit = round($totalKredit + $k, 2);
            $running     = round($running + self::computeSignedDelta($coa->saldo_normal, $d, $k), 2);
            $row->saldo_berjalan = $running;
        }

        return [
            'coa'          => $coa,
            'saldo_awal'   => $saldoAwal,
            'total_debit'  => $totalDebit,
            'total_kredit' => $totalKredit,
            'saldo_akhir'  => $running,
            'rows'         => $lines,
        ];
    }

    public function getTrialBalance($tglDari, $tglSampai, $hideZero = true)
    {
        $sql = "
            SELECT
                c.id,
                c.kode_akun,
                c.nama_akun,
                c.tipe_akun,
                c.kategori_laporan,
                c.saldo_normal,
                COALESCE(SUM(CASE WHEN h.id IS NOT NULL AND h.tgl_jurnal < ? THEN d.debit_idr ELSE 0 END), 0) AS awal_d_raw,
                COALESCE(SUM(CASE WHEN h.id IS NOT NULL AND h.tgl_jurnal < ? THEN d.kredit_idr ELSE 0 END), 0) AS awal_k_raw,
                COALESCE(SUM(CASE WHEN h.id IS NOT NULL AND h.tgl_jurnal >= ? AND h.tgl_jurnal <= ? THEN d.debit_idr ELSE 0 END), 0) AS mut_d,
                COALESCE(SUM(CASE WHEN h.id IS NOT NULL AND h.tgl_jurnal >= ? AND h.tgl_jurnal <= ? THEN d.kredit_idr ELSE 0 END), 0) AS mut_k
            FROM acc_coa c
            LEFT JOIN acc_jurnal_detail d ON d.id_coa = c.id
            LEFT JOIN acc_jurnal_header h ON h.id = d.id_jurnal AND h.status = 'POSTED'
            WHERE c.is_header = 0
            GROUP BY c.id, c.kode_akun, c.nama_akun, c.tipe_akun, c.kategori_laporan, c.saldo_normal
            ORDER BY c.kode_akun ASC
        ";

        $rawRows = $this->db->query($sql, [
            $tglDari, $tglDari,
            $tglDari, $tglSampai,
            $tglDari, $tglSampai,
        ])->result();

        $catalog = $this->md_acc_core->getCoaTypesCatalog();
        $rows    = [];
        $totals  = [
            'awal_d'   => 0.0, 'awal_k'   => 0.0,
            'mut_d'    => 0.0, 'mut_k'    => 0.0,
            'akhir_d'  => 0.0, 'akhir_k'  => 0.0,
        ];

        foreach ($rawRows as $r) {
            $awalSplit  = self::splitNetDebitCredit($r->awal_d_raw, $r->awal_k_raw);
            $mutD       = round((float) $r->mut_d, 2);
            $mutK       = round((float) $r->mut_k, 2);
            $akhirSplit = self::splitNetDebitCredit(
                (float) $r->awal_d_raw + $mutD,
                (float) $r->awal_k_raw + $mutK
            );

            $isAllZero = (
                $awalSplit['debit'] == 0.0 && $awalSplit['kredit'] == 0.0 &&
                $mutD == 0.0 && $mutK == 0.0 &&
                $akhirSplit['debit'] == 0.0 && $akhirSplit['kredit'] == 0.0
            );
            if ($hideZero && $isAllZero) {
                continue;
            }

            $totals['awal_d']  = round($totals['awal_d'] + $awalSplit['debit'], 2);
            $totals['awal_k']  = round($totals['awal_k'] + $awalSplit['kredit'], 2);
            $totals['mut_d']   = round($totals['mut_d'] + $mutD, 2);
            $totals['mut_k']   = round($totals['mut_k'] + $mutK, 2);
            $totals['akhir_d'] = round($totals['akhir_d'] + $akhirSplit['debit'], 2);
            $totals['akhir_k'] = round($totals['akhir_k'] + $akhirSplit['kredit'], 2);

            $rows[] = (object) [
                'id'               => (int) $r->id,
                'kode_akun'        => $r->kode_akun,
                'nama_akun'        => $r->nama_akun,
                'tipe_akun'        => $r->tipe_akun,
                'tipe_label'       => isset($catalog[$r->tipe_akun]) ? $catalog[$r->tipe_akun]['label'] : $r->tipe_akun,
                'kategori_laporan' => $r->kategori_laporan,
                'saldo_normal'     => $r->saldo_normal,
                'awal_debit'       => $awalSplit['debit'],
                'awal_kredit'      => $awalSplit['kredit'],
                'mutasi_debit'     => $mutD,
                'mutasi_kredit'    => $mutK,
                'akhir_debit'      => $akhirSplit['debit'],
                'akhir_kredit'     => $akhirSplit['kredit'],
            ];
        }

        $totals['selisih_akhir'] = round($totals['akhir_d'] - $totals['akhir_k'], 2);
        $totals['is_balanced']   = abs($totals['selisih_akhir']) < 0.01;

        return [
            'rows'   => $rows,
            'totals' => $totals,
        ];
    }

    /* =========================================================================
       SALDO AWAL CUT-OFF
       ========================================================================= */

    /**
     * Pure helper for Opening Balance auto-offset computation into 3-1002 Saldo Awal Ekuitas.
     */
    public static function buildOpeningBalanceLinesWithOffset(array $nonZeroRows, $offsetCoaId = null, $autoOffsetEquity = true)
    {
        $totD  = 0.0;
        $totK  = 0.0;
        $lines = [];
        foreach ($nonZeroRows as $r) {
            $d = round((float) ($r['debit_idr'] ?? 0), 2);
            $k = round((float) ($r['kredit_idr'] ?? 0), 2);
            if ($d <= 0 && $k <= 0) {
                continue;
            }
            $totD    = round($totD + $d, 2);
            $totK    = round($totK + $k, 2);
            $lines[] = [
                'id_coa'        => (int) $r['id_coa'],
                'keterangan'    => !empty($r['catatan']) ? $r['catatan'] : 'Saldo Awal Cut-Off',
                'debit_idr'     => $d,
                'kredit_idr'    => $k,
                'currency_code' => $r['currency_code'] ?? 'IDR',
                'kurs'          => (float) ($r['kurs'] ?? 1.0),
                'debit_orig'    => (float) ($r['debit_orig'] ?? $d),
                'kredit_orig'   => (float) ($r['kredit_orig'] ?? $k),
            ];
        }

        $diff = round($totD - $totK, 2);
        if ($autoOffsetEquity && abs($diff) >= 0.01 && (int) $offsetCoaId > 0) {
            $lines[] = [
                'id_coa'        => (int) $offsetCoaId,
                'keterangan'    => 'Penyeimbang Otomatis Saldo Awal Ekuitas',
                'debit_idr'     => $diff < 0 ? abs($diff) : 0.0,
                'kredit_idr'    => $diff > 0 ? $diff : 0.0,
                'currency_code' => 'IDR',
                'kurs'          => 1.0,
                'debit_orig'    => $diff < 0 ? abs($diff) : 0.0,
                'kredit_orig'   => $diff > 0 ? $diff : 0.0,
            ];
        }

        return [
            'lines'       => $lines,
            'total_debit' => $totD,
            'total_kredit'=> $totK,
            'selisih'     => $diff,
        ];
    }

    public function getOpeningBalances($tglCutOff)
    {
        $sql = "
            SELECT
                c.id AS id_coa,
                c.kode_akun,
                c.nama_akun,
                c.tipe_akun,
                c.saldo_normal,
                c.currency_code AS coa_currency,
                sa.id AS id_sa,
                COALESCE(sa.debit_idr, 0) AS debit_idr,
                COALESCE(sa.kredit_idr, 0) AS kredit_idr,
                COALESCE(sa.currency_code, c.currency_code) AS currency_code,
                COALESCE(sa.kurs, 1) AS kurs,
                sa.catatan,
                sa.id_jurnal,
                sa.status AS sa_status,
                jh.no_jurnal
            FROM acc_coa c
            LEFT JOIN acc_saldo_awal sa ON sa.id_coa = c.id AND sa.tgl_cut_off = ?
            LEFT JOIN acc_jurnal_header jh ON jh.id = sa.id_jurnal AND jh.status = 'POSTED'
            WHERE c.is_active = 1
              AND c.is_header = 0
              AND c.kategori_laporan = 'NERACA'
            ORDER BY c.kode_akun ASC
        ";
        $rows    = $this->db->query($sql, [$tglCutOff])->result();
        $catalog = $this->md_acc_core->getCoaTypesCatalog();

        $totD       = 0.0;
        $totK       = 0.0;
        $postedId   = null;
        $postedNo   = null;
        foreach ($rows as $r) {
            $r->tipe_label = isset($catalog[$r->tipe_akun]) ? $catalog[$r->tipe_akun]['label'] : $r->tipe_akun;
            $totD          = round($totD + (float) $r->debit_idr, 2);
            $totK          = round($totK + (float) $r->kredit_idr, 2);
            if (!empty($r->no_jurnal) && !$postedId) {
                $postedId = (int) $r->id_jurnal;
                $postedNo = $r->no_jurnal;
            }
        }

        return [
            'tgl_cut_off'   => $tglCutOff,
            'rows'          => $rows,
            'total_debit'   => $totD,
            'total_kredit'  => $totK,
            'selisih'       => round($totD - $totK, 2),
            'posted_jurnal' => $postedId ? ['id' => $postedId, 'no_jurnal' => $postedNo] : null,
        ];
    }

    public function saveOpeningBalances($tglCutOff, array $items, $postToJournal, $autoOffsetEquity, $userId, $accEngine)
    {
        $now   = date('Y-m-d H:i:s');
        $tahun = (int) date('Y', strtotime($tglCutOff));

        if ($postToJournal) {
            $periodCheck = $accEngine->assertPeriodOpen($tglCutOff);
            if (!$periodCheck['ok']) {
                return $periodCheck;
            }
        }

        $this->db->trans_begin();

        $nonZeroRows = [];
        foreach ($items as $item) {
            $idCoa   = (int) ($item['id_coa'] ?? 0);
            $debit   = round(max(0, (float) ($item['debit_idr'] ?? 0)), 2);
            $kredit  = round(max(0, (float) ($item['kredit_idr'] ?? 0)), 2);
            $catatan = trim((string) ($item['catatan'] ?? ''));

            if ($idCoa <= 0) {
                continue;
            }
            if ($debit > 0 && $kredit > 0) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'Akun ID #' . $idCoa . ' tidak boleh mengisi Debit dan Kredit sekaligus.'];
            }

            $existing = $this->db->where('tgl_cut_off', $tglCutOff)->where('id_coa', $idCoa)->get('acc_saldo_awal')->row();
            if ($debit == 0.0 && $kredit == 0.0) {
                if ($existing) {
                    $this->db->where('id', $existing->id)->delete('acc_saldo_awal');
                }
                continue;
            }

            $coaMeta   = $this->db->select('currency_code')->where('id', $idCoa)->get('acc_coa')->row();
            $coaCurr   = ($coaMeta && !empty($coaMeta->currency_code)) ? strtoupper((string) $coaMeta->currency_code) : 'IDR';
            $kursCoa   = ($coaCurr === 'IDR') ? 1.0 : max(0.000001, (float) $accEngine->getKurs($coaCurr, $tglCutOff));
            $debitOrig = ($coaCurr === 'IDR') ? $debit : round($debit / $kursCoa, 2);
            $kredOrig  = ($coaCurr === 'IDR') ? $kredit : round($kredit / $kursCoa, 2);

            $payload = [
                'tgl_cut_off'   => $tglCutOff,
                'tahun'         => $tahun,
                'id_coa'        => $idCoa,
                'currency_code' => $coaCurr,
                'kurs'          => $kursCoa,
                'debit_idr'     => $debit,
                'kredit_idr'    => $kredit,
                'debit_orig'    => $debitOrig,
                'kredit_orig'   => $kredOrig,
                'catatan'       => $catatan !== '' ? $catatan : null,
                'status'        => $postToJournal ? 'POSTED' : 'DRAFT',
                'updated_by'    => $userId,
                'updated_at'    => $now,
            ];

            if ($existing) {
                $this->db->where('id', $existing->id)->update('acc_saldo_awal', $payload);
            } else {
                $this->db->insert('acc_saldo_awal', $payload);
            }

            $nonZeroRows[] = $payload;
        }

        $postedResult = null;
        if ($postToJournal) {
            if (empty($nonZeroRows)) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'Tidak ada saldo awal bernilai > 0 untuk diposting.'];
            }

            // Void ALL previous active POSTED SALDO_AWAL journals (even if cut-off date changed) to prevent doubling balances
            $oldJournals = $this->db->where('sumber_modul', 'SALDO_AWAL')
                ->where('status', 'POSTED')
                ->where('reversed_by_id IS NULL', null, false)
                ->get('acc_jurnal_header')
                ->result();
            foreach ($oldJournals as $oj) {
                $voidRes = $accEngine->voidJournal((int) $oj->id, 'Pembaruan Saldo Awal Cut-Off ' . $tglCutOff, $oj->tgl_jurnal ?: $tglCutOff, false);
                if (!$voidRes['ok']) {
                    $this->db->trans_rollback();
                    return $voidRes;
                }
            }
            $this->db->where('tgl_cut_off !=', $tglCutOff)->delete('acc_saldo_awal');

            $offsetCoaId = $accEngine->getDefaultCoaId('coa_saldo_awal_ekuitas');
            $built       = self::buildOpeningBalanceLinesWithOffset($nonZeroRows, $offsetCoaId, $autoOffsetEquity);

            $postRes = $accEngine->postJournal([
                'tgl_jurnal'    => $tglCutOff,
                'sumber_modul'  => 'SALDO_AWAL',
                'sumber_no'     => 'SA/' . str_replace('-', '', $tglCutOff),
                'deskripsi'     => 'Jurnal Saldo Awal Neraca Cut-Off ' . date('d/m/Y', strtotime($tglCutOff)),
                'currency_code' => 'IDR',
                'kurs'          => 1.0,
                'is_auto'       => 1,
                'created_by'    => $userId,
            ], $built['lines'], false);

            if (!$postRes['ok']) {
                $this->db->trans_rollback();
                return $postRes;
            }

            $this->db->where('tgl_cut_off', $tglCutOff)->update('acc_saldo_awal', [
                'id_jurnal' => (int) $postRes['id_jurnal'],
                'status'    => 'POSTED',
            ]);
            $postedResult = $postRes;
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan Saldo Awal.'];
        }
        $this->db->trans_commit();

        return [
            'ok'            => true,
            'count'         => count($nonZeroRows),
            'posted_jurnal' => $postedResult,
        ];
    }
}
