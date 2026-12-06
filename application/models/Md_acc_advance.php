<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_advance
 * Uang Muka (DP) Penjualan (Customer) & Uang Muka Pembelian (Supplier / Principal)
 * lengkap dengan Alokasi / Apply DP ke Invoice atau AP Bill + Selisih Kurs Otomatis.
 */
class Md_acc_advance extends CI_Model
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
        if (!$this->_tableExistsDirect($tableName)) {
            return false;
        }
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
        log_message('error', 'Md_acc_advance DDL failed: ' . $this->lastSchemaError);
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

        if (!$this->_tableExistsDirect('acc_uang_muka')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_uang_muka` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_dokumen` VARCHAR(60) NOT NULL,
                `tipe` ENUM('PENJUALAN','PEMBELIAN') NOT NULL,
                `tgl_transaksi` DATE NOT NULL,
                `sumber_kontak` VARCHAR(30) NOT NULL DEFAULT 'CUSTOMER',
                `id_kontak` INT(11) NOT NULL DEFAULT 0,
                `nama_kontak` VARCHAR(200) NOT NULL,
                `id_coa_kas_bank` INT(11) UNSIGNED NOT NULL,
                `id_coa_uang_muka` INT(11) UNSIGNED NOT NULL,
                `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
                `kurs` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `nominal_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `nominal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `terpakai_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `sisa_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `no_referensi` VARCHAR(100) NULL DEFAULT NULL,
                `catatan` TEXT NULL,
                `status` ENUM('POSTED','VOID') NOT NULL DEFAULT 'POSTED',
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `void_by` INT(11) NULL DEFAULT NULL,
                `void_at` DATETIME NULL DEFAULT NULL,
                `void_reason` VARCHAR(255) NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_um_no` (`no_dokumen`),
                KEY `idx_acc_um_tipe` (`tipe`, `status`, `tgl_transaksi`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        if (!$this->_tableExistsDirect('acc_uang_muka_alokasi')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_uang_muka_alokasi` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_uang_muka` INT(11) UNSIGNED NOT NULL,
                `tgl_alokasi` DATE NOT NULL,
                `tipe_dokumen` ENUM('INVOICE','PEMBELIAN') NOT NULL,
                `id_dokumen` INT(11) NOT NULL,
                `no_dokumen_target` VARCHAR(100) NOT NULL,
                `kurs_dokumen` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `nominal_pakai_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `dp_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `dok_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `selisih_kurs_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `status` ENUM('POSTED','VOID') NOT NULL DEFAULT 'POSTED',
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_acc_uma_dp` (`id_uang_muka`),
                KEY `idx_acc_uma_dok` (`tipe_dokumen`, `id_dokumen`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        $db->db_debug        = $origDebug;
        self::$tablesChecked = true;
        return true;
    }

    /**
     * Pure DP Clearing & FX Gain/Loss calculation (unit-testable without DB).
     * - PENJUALAN: Debit Uang Muka Penjualan (dp_idr), Credit Piutang (dok_idr).
     *   If kurs_dok > kurs_dp => Debit FX Loss (or Debit DP < Credit AR => Loss? Wait: DP received at 15.800 (15.8jt Cr), Invoice booked at 16.000 (16jt Dr AR): clearing cancels 15.8jt Dr DP & 16jt Cr AR => 200k Loss!).
     * - PEMBELIAN: Debit Hutang Usaha (dok_idr), Credit Uang Muka Pembelian (dp_idr).
     *   If kurs_dok > kurs_dp => Debit AP 16jt, Credit DP 15.8jt => 200k Gain (paid less IDR earlier!).
     */
    public static function calculateAdvanceApply($nominalPakaiOrig, $kursDp, $kursDok, $tipe = 'PENJUALAN')
    {
        $amt    = round(max(0.0, (float) $nominalPakaiOrig), 2);
        $kDp    = max(0.000001, (float) $kursDp);
        $kDok   = max(0.000001, (float) $kursDok);
        $dpIdr  = round($amt * $kDp, 2);
        $dokIdr = round($amt * $kDok, 2);
        $t      = strtoupper(trim((string) $tipe));

        if ($t === 'PEMBELIAN') {
            $fxDiff   = round($dokIdr - $dpIdr, 2); // positive = gain (AP 16jt cleared with 15.8jt DP)
            $fxGain   = $fxDiff > 0 ? $fxDiff : 0.0;
            $fxLoss   = $fxDiff < 0 ? abs($fxDiff) : 0.0;
            $totDebit = round($dokIdr + $fxLoss, 2);
            $totKred  = round($dpIdr + $fxGain, 2);
        } else {
            $fxDiff   = round($dpIdr - $dokIdr, 2); // positive = gain (DP 16.2jt clears 16jt AR)
            $fxGain   = $fxDiff > 0 ? $fxDiff : 0.0;
            $fxLoss   = $fxDiff < 0 ? abs($fxDiff) : 0.0;
            $totDebit = round($dpIdr + $fxLoss, 2);
            $totKred  = round($dokIdr + $fxGain, 2);
        }

        return [
            'dp_idr'       => $dpIdr,
            'dok_idr'      => $dokIdr,
            'fx_diff'      => $fxDiff,
            'fx_gain_idr'  => $fxGain,
            'fx_loss_idr'  => $fxLoss,
            'total_debit'  => $totDebit,
            'total_kredit' => $totKred,
            'balanced'     => abs($totDebit - $totKred) <= 0.01,
        ];
    }

    public function getList($tipe, $filters = [])
    {
        $this->db->select('u.*, cb.kode_akun AS kode_bank, cb.nama_akun AS nama_bank, cum.kode_akun AS kode_um, cum.nama_akun AS nama_um, jh.no_jurnal')
            ->from('acc_uang_muka u')
            ->join('acc_coa cb', 'cb.id = u.id_coa_kas_bank', 'left')
            ->join('acc_coa cum', 'cum.id = u.id_coa_uang_muka', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = u.id_jurnal', 'left')
            ->where('u.tipe', strtoupper($tipe));
        if (!empty($filters['tgl_dari'])) {
            $this->db->where('u.tgl_transaksi >=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $this->db->where('u.tgl_transaksi <=', $filters['tgl_sampai']);
        }
        return $this->db->order_by('u.tgl_transaksi', 'DESC')->order_by('u.id', 'DESC')->limit(200)->get()->result();
    }

    public function getDetail($id)
    {
        $row = $this->db->where('id', (int) $id)->get('acc_uang_muka')->row();
        if (!$row) {
            return null;
        }
        $row->alokasi = $this->db->select('a.*, jh.no_jurnal')
            ->from('acc_uang_muka_alokasi a')
            ->join('acc_jurnal_header jh', 'jh.id = a.id_jurnal', 'left')
            ->where('a.id_uang_muka', (int) $id)
            ->order_by('a.id', 'DESC')
            ->get()->result();
        return $row;
    }

    public function getOpenDocumentsForApply($idDp)
    {
        $dp = $this->db->where('id', (int) $idDp)->get('acc_uang_muka')->row();
        if (!$dp) {
            return [];
        }
        if ($dp->tipe === 'PENJUALAN') {
            $this->load->model('Md_acc_sales', 'md_acc_sales');
            if (!$this->_tableExistsDirect('invoice') || !$this->_colExistsDirect('invoice', 'sisa_piutang_dec') || !$this->_colExistsDirect('invoice', 'status_posting')) {
                return [];
            }
            return $this->db->select('id_invoice AS id_dok, no_invoice AS no_dok, tgl_invoice AS tgl_dok, currency_code, kurs, sisa_piutang_dec AS sisa_orig')
                ->from('invoice')
                ->where('status', 1)
                ->where('status_posting', 'POSTED')
                ->where('id_customer', (int) $dp->id_kontak)
                ->where('currency_code', $dp->currency_code)
                ->where('sisa_piutang_dec >', 0.01)
                ->order_by('tgl_invoice', 'ASC')
                ->get()->result();
        }
        $this->load->model('Md_acc_purchase', 'md_acc_purchase');
        if (!$this->_tableExistsDirect('acc_pembelian')) {
            return [];
        }
        return $this->db->select('id AS id_dok, no_bill AS no_dok, tgl_bill AS tgl_dok, currency_code, kurs, sisa_hutang_orig AS sisa_orig')
            ->from('acc_pembelian')
            ->where('status_posting', 'POSTED')
            ->where('sumber_pemasok', $dp->sumber_kontak)
            ->where('id_pemasok', (int) $dp->id_kontak)
            ->where('currency_code', $dp->currency_code)
            ->where('sisa_hutang_orig >', 0.01)
            ->order_by('tgl_bill', 'ASC')
            ->get()->result();
    }

    public function postAdvance(array $h, $userId, $accEngine)
    {
        $tipe      = strtoupper(trim((string) ($h['tipe'] ?? 'PENJUALAN'))) === 'PEMBELIAN' ? 'PEMBELIAN' : 'PENJUALAN';
        $tgl       = !empty($h['tgl_transaksi']) ? date('Y-m-d', strtotime($h['tgl_transaksi'])) : date('Y-m-d');
        $idCoaBank = (int) ($h['id_coa_kas_bank'] ?? 0);
        $curr      = strtoupper(trim((string) ($h['currency_code'] ?? 'IDR'))) ?: 'IDR';
        $kurs      = max(0.000001, (float) ($h['kurs'] ?? 1.0));
        $nomOrig   = round(max(0.0, (float) ($h['nominal_orig'] ?? 0)), 2);

        if ($idCoaBank <= 0 || $nomOrig <= 0) {
            return ['ok' => false, 'error' => 'Akun Kas/Bank dan nominal DP > 0 wajib diisi.'];
        }
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $idCoaUm = (int) ($h['id_coa_uang_muka'] ?? 0);
        if ($idCoaUm <= 0) {
            $kodeUm  = ($tipe === 'PENJUALAN') ? '2-1203' : '1-1505';
            $coaRow  = $this->db->select('id')->where('kode_akun', $kodeUm)->get('acc_coa')->row();
            $idCoaUm = $coaRow ? (int) $coaRow->id : 0;
        }
        if ($idCoaUm <= 0) {
            return ['ok' => false, 'error' => 'Akun COA Uang Muka tidak ditemukan.'];
        }

        $nomIdr = round($nomOrig * $kurs, 2);
        $this->db->trans_begin();

        $prefix = $tipe === 'PENJUALAN' ? 'DPJ' : 'DPB';
        $noDok  = $accEngine->generateNoDokumen('UANG_MUKA_' . $tipe, $prefix, $tgl);
        $now    = date('Y-m-d H:i:s');

        $this->db->insert('acc_uang_muka', [
            'no_dokumen'       => $noDok,
            'tipe'             => $tipe,
            'tgl_transaksi'    => $tgl,
            'sumber_kontak'    => $h['sumber_kontak'] ?? ($tipe === 'PENJUALAN' ? 'CUSTOMER' : 'PEMASOK_UTAMA'),
            'id_kontak'        => (int) ($h['id_kontak'] ?? 0),
            'nama_kontak'      => trim((string) ($h['nama_kontak'] ?? 'Kontak')),
            'id_coa_kas_bank'  => $idCoaBank,
            'id_coa_uang_muka' => $idCoaUm,
            'currency_code'    => $curr,
            'kurs'             => $kurs,
            'nominal_orig'     => $nomOrig,
            'nominal_idr'      => $nomIdr,
            'terpakai_orig'    => 0,
            'sisa_orig'        => $nomOrig,
            'no_referensi'     => trim((string) ($h['no_referensi'] ?? '')) ?: null,
            'catatan'          => trim((string) ($h['catatan'] ?? '')) ?: null,
            'status'           => 'POSTED',
            'created_by'       => $userId,
            'created_at'       => $now,
        ]);
        $idUm = (int) $this->db->insert_id();

        if ($tipe === 'PENJUALAN') {
            $jLines = [
                ['id_coa' => $idCoaBank, 'debit_idr' => $nomIdr, 'kredit_idr' => 0, 'currency_code' => $curr, 'kurs' => $kurs, 'debit_orig' => $nomOrig, 'keterangan' => 'Terima DP Penjualan ' . $noDok],
                ['id_coa' => $idCoaUm, 'debit_idr' => 0, 'kredit_idr' => $nomIdr, 'currency_code' => $curr, 'kurs' => $kurs, 'kredit_orig' => $nomOrig, 'tipe_kontak' => 'CUSTOMER', 'id_kontak' => (int) ($h['id_kontak'] ?? 0), 'keterangan' => 'Uang Muka Customer ' . ($h['nama_kontak'] ?? '')],
            ];
        } else {
            $jLines = [
                ['id_coa' => $idCoaUm, 'debit_idr' => $nomIdr, 'kredit_idr' => 0, 'currency_code' => $curr, 'kurs' => $kurs, 'debit_orig' => $nomOrig, 'tipe_kontak' => 'SUPPLIER', 'id_kontak' => (int) ($h['id_kontak'] ?? 0), 'keterangan' => 'Uang Muka Pembelian ' . ($h['nama_kontak'] ?? '')],
                ['id_coa' => $idCoaBank, 'debit_idr' => 0, 'kredit_idr' => $nomIdr, 'currency_code' => $curr, 'kurs' => $kurs, 'kredit_orig' => $nomOrig, 'keterangan' => 'Bayar DP Pembelian ' . $noDok],
            ];
        }

        $jRes = $accEngine->postJournal([
            'tgl_jurnal'    => $tgl,
            'sumber_modul'  => 'UANG_MUKA_' . $tipe,
            'sumber_id'     => $idUm,
            'sumber_no'     => $noDok,
            'deskripsi'     => 'Uang Muka ' . ucfirst(strtolower($tipe)) . ' ' . $noDok . ' - ' . ($h['nama_kontak'] ?? ''),
            'currency_code' => $curr,
            'kurs'          => $kurs,
            'is_auto'       => 1,
            'created_by'    => $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }
        $this->db->where('id', $idUm)->update('acc_uang_muka', ['id_jurnal' => (int) $jRes['id_jurnal']]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan Uang Muka.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idUm, 'no_dokumen' => $noDok, 'no_jurnal' => $jRes['no_jurnal']];
    }

    public function applyAdvanceToDocument($idDp, $idDok, $nominalPakaiOrig, $tglAlokasi, $userId, $accEngine)
    {
        $dp  = $this->db->where('id', (int) $idDp)->where('status', 'POSTED')->get('acc_uang_muka')->row();
        $amt = round(max(0.0, (float) $nominalPakaiOrig), 2);
        $tgl = $tglAlokasi ? date('Y-m-d', strtotime($tglAlokasi)) : date('Y-m-d');

        if (!$dp || $amt <= 0) {
            return ['ok' => false, 'error' => 'Uang muka atau nominal alokasi tidak valid.'];
        }
        if ($amt > ((float) $dp->sisa_orig + 0.01)) {
            return ['ok' => false, 'error' => 'Nominal alokasi melebihi sisa Uang Muka tersedia.'];
        }
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        if ($dp->tipe === 'PENJUALAN') {
            $this->load->model('Md_acc_sales', 'md_acc_sales');
            if (!$this->_tableExistsDirect('invoice') || !$this->_colExistsDirect('invoice', 'sisa_piutang_dec')) {
                return ['ok' => false, 'error' => 'Tabel invoice belum siap.'];
            }
            $dok = $this->db->where('id_invoice', (int) $idDok)->where('status', 1)->where('status_posting', 'POSTED')->get('invoice')->row();
            if (!$dok || $amt > ((float) $dok->sisa_piutang_dec + 0.01)) {
                return ['ok' => false, 'error' => 'Invoice tidak valid atau nominal melebihi sisa piutang.'];
            }
            $noTarget = $dok->no_invoice;
            $kursDok  = (float) ($dok->kurs ?: 1.0);
            $tipeDok  = 'INVOICE';
        } else {
            $this->load->model('Md_acc_purchase', 'md_acc_purchase');
            if (!$this->_tableExistsDirect('acc_pembelian')) {
                return ['ok' => false, 'error' => 'Tabel pembelian belum siap.'];
            }
            $dok = $this->db->where('id', (int) $idDok)->where('status_posting', 'POSTED')->get('acc_pembelian')->row();
            if (!$dok || $amt > ((float) $dok->sisa_hutang_orig + 0.01)) {
                return ['ok' => false, 'error' => 'Faktur pembelian tidak valid atau nominal melebihi sisa hutang.'];
            }
            $noTarget = $dok->no_bill;
            $kursDok  = (float) ($dok->kurs ?: 1.0);
            $tipeDok  = 'PEMBELIAN';
        }

        $calc        = self::calculateAdvanceApply($amt, (float) $dp->kurs, $kursDok, $dp->tipe);
        $coaLabaKurs = $accEngine->getDefaultCoaId('coa_laba_kurs_real');
        $coaRugiKurs = $accEngine->getDefaultCoaId('coa_rugi_kurs_real');

        $jLines = [];
        if ($dp->tipe === 'PENJUALAN') {
            $coaAr = $accEngine->getDefaultCoaId('coa_piutang_usaha');
            $jLines[] = ['id_coa' => (int) $dp->id_coa_uang_muka, 'debit_idr' => $calc['dp_idr'], 'kredit_idr' => 0, 'keterangan' => 'Pakai DP ' . $dp->no_dokumen . ' ke ' . $noTarget];
            $jLines[] = ['id_coa' => $coaAr, 'debit_idr' => 0, 'kredit_idr' => $calc['dok_idr'], 'tipe_kontak' => 'CUSTOMER', 'id_kontak' => (int) $dp->id_kontak, 'keterangan' => 'Pengurang Piutang ' . $noTarget];
        } else {
            $coaAp = (int) ($dok->id_coa_hutang ?: $accEngine->getDefaultCoaId('coa_hutang_usaha'));
            $jLines[] = ['id_coa' => $coaAp, 'debit_idr' => $calc['dok_idr'], 'kredit_idr' => 0, 'tipe_kontak' => 'SUPPLIER', 'id_kontak' => (int) $dp->id_kontak, 'keterangan' => 'Pengurang Hutang ' . $noTarget];
            $jLines[] = ['id_coa' => (int) $dp->id_coa_uang_muka, 'debit_idr' => 0, 'kredit_idr' => $calc['dp_idr'], 'keterangan' => 'Pakai DP ' . $dp->no_dokumen . ' ke ' . $noTarget];
        }
        if ($calc['fx_loss_idr'] > 0.009 && $coaRugiKurs) {
            $jLines[] = ['id_coa' => $coaRugiKurs, 'debit_idr' => $calc['fx_loss_idr'], 'kredit_idr' => 0, 'keterangan' => 'Selisih Kurs Alokasi DP'];
        } elseif ($calc['fx_gain_idr'] > 0.009 && $coaLabaKurs) {
            $jLines[] = ['id_coa' => $coaLabaKurs, 'debit_idr' => 0, 'kredit_idr' => $calc['fx_gain_idr'], 'keterangan' => 'Selisih Kurs Alokasi DP'];
        }

        $this->db->trans_begin();

        $jRes = $accEngine->postJournal([
            'tgl_jurnal'    => $tgl,
            'sumber_modul'  => 'ALOKASI_DP',
            'sumber_id'     => (int) $dp->id,
            'sumber_no'     => $dp->no_dokumen,
            'deskripsi'     => 'Alokasi Uang Muka ' . $dp->no_dokumen . ' ke ' . $noTarget,
            'currency_code' => $dp->currency_code,
            'kurs'          => $kursDok,
            'is_auto'       => 1,
            'created_by'    => $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }

        $this->db->insert('acc_uang_muka_alokasi', [
            'id_uang_muka'       => (int) $dp->id,
            'tgl_alokasi'        => $tgl,
            'tipe_dokumen'       => $tipeDok,
            'id_dokumen'         => (int) $idDok,
            'no_dokumen_target'  => $noTarget,
            'kurs_dokumen'       => $kursDok,
            'nominal_pakai_orig' => $amt,
            'dp_idr'             => $calc['dp_idr'],
            'dok_idr'            => $calc['dok_idr'],
            'selisih_kurs_idr'   => $calc['fx_diff'],
            'status'             => 'POSTED',
            'id_jurnal'          => (int) $jRes['id_jurnal'],
            'created_by'         => $userId,
            'created_at'         => date('Y-m-d H:i:s'),
        ]);

        $newTerpakai = round((float) $dp->terpakai_orig + $amt, 2);
        $newSisaDp   = round(max(0.0, (float) $dp->nominal_orig - $newTerpakai), 2);
        $this->db->where('id', (int) $dp->id)->update('acc_uang_muka', ['terpakai_orig' => $newTerpakai, 'sisa_orig' => $newSisaDp]);

        if ($dp->tipe === 'PENJUALAN') {
            $newPay  = round((float) $dok->total_terbayar_dec + $amt, 2);
            $newSisa = round(max(0.0, (float) $dok->piutang_tagih_dec - $newPay - (float) $dok->total_retur_dec), 2);
            $this->db->where('id_invoice', (int) $idDok)->update('invoice', [
                'total_terbayar_dec' => $newPay,
                'sisa_piutang_dec'   => $newSisa,
                'status_bayar'       => $newSisa <= 0.01 ? 'PAID' : 'PARTIAL',
            ]);
        } else {
            $newPay  = round((float) $dok->total_terbayar_orig + $amt, 2);
            $newSisa = round(max(0.0, (float) $dok->hutang_bayar_orig - $newPay - (float) $dok->total_retur_orig), 2);
            $this->db->where('id', (int) $idDok)->update('acc_pembelian', [
                'total_terbayar_orig' => $newPay,
                'sisa_hutang_orig'    => $newSisa,
                'sisa_hutang_idr'     => round($newSisa * $kursDok, 2),
                'status_bayar'        => $newSisa <= 0.01 ? 'PAID' : 'PARTIAL',
            ]);
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal mengalokasikan Uang Muka.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_jurnal' => $jRes['no_jurnal']];
    }

    public function voidAdvance($idDp, $reason, $userId, $accEngine)
    {
        $dp = $this->db->where('id', (int) $idDp)->get('acc_uang_muka')->row();
        if (!$dp || $dp->status === 'VOID') {
            return ['ok' => false, 'error' => 'Uang Muka tidak ditemukan atau sudah VOID.'];
        }
        if ((float) $dp->terpakai_orig > 0.01) {
            return ['ok' => false, 'error' => 'Uang Muka yang sudah dialokasikan ke faktur tidak dapat di-VOID. Batalkan alokasinya terlebih dahulu.'];
        }
        $this->db->trans_begin();
        if (!empty($dp->id_jurnal)) {
            $v = $accEngine->voidJournal((int) $dp->id_jurnal, $reason, $dp->tgl_transaksi, false);
            if (!$v['ok']) {
                $this->db->trans_rollback();
                return $v;
            }
        }
        $this->db->where('id', (int) $idDp)->update('acc_uang_muka', [
            'status'      => 'VOID',
            'void_by'     => $userId,
            'void_at'     => date('Y-m-d H:i:s'),
            'void_reason' => $reason,
        ]);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal void Uang Muka.'];
        }
        $this->db->trans_commit();
        return ['ok' => true];
    }
}
