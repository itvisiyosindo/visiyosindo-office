<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_expense
 * Pencatatan Beban (Expense Accrual — Accurate Online Style):
 * - Catat biaya terutang sebelum pembayaran (Dr. Beban / Cr. Hutang Beban)
 * - Bisa ditarik (Ambil) langsung saat Pembayaran di Kas & Bank
 * - Pelunasan otomatis memperbarui status (POSTED -> PARTIAL -> PAID)
 */
class Md_acc_expense extends CI_Model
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

    private function _tableExists($tableName)
    {
        $q = @$this->db->query("SHOW TABLES LIKE " . $this->db->escape($tableName));
        return ($q && $q->num_rows() > 0);
    }

    private function _runDdl($sql)
    {
        if (@$this->db->query($sql)) {
            return true;
        }
        $sqlUtf8 = str_replace(
            ['DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci', 'DEFAULT CHARSET=utf8mb4'],
            'DEFAULT CHARSET=utf8',
            $sql
        );
        if (@$this->db->query($sqlUtf8)) {
            return true;
        }
        $err = $this->db->error();
        $this->lastSchemaError = isset($err['message']) ? ($err['code'] . ': ' . $err['message']) : 'Unknown DDL error';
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
        $origDebug    = $db->db_debug;
        $db->db_debug = false;

        if (!$this->_tableExists('acc_pencatatan_beban')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pencatatan_beban` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_beban` VARCHAR(60) NOT NULL,
                `tgl_beban` DATE NOT NULL,
                `tgl_jatuh_tempo` DATE NULL DEFAULT NULL,
                `id_coa_hutang_beban` INT(11) UNSIGNED NOT NULL,
                `id_divisi` INT(11) UNSIGNED NULL DEFAULT NULL,
                `keterangan` TEXT NULL,
                `total_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_dibayar_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `sisa_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `status` ENUM('POSTED','PARTIAL','PAID','VOID') NOT NULL DEFAULT 'POSTED',
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `void_by` INT(11) NULL DEFAULT NULL,
                `void_at` DATETIME NULL DEFAULT NULL,
                `void_reason` VARCHAR(255) NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_beban_no` (`no_beban`),
                KEY `idx_acc_beban_tgl` (`tgl_beban`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        if (!$this->_tableExists('acc_pencatatan_beban_detail')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pencatatan_beban_detail` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_beban` INT(11) UNSIGNED NOT NULL,
                `line_no` SMALLINT(4) NOT NULL DEFAULT 1,
                `id_coa_beban` INT(11) UNSIGNED NOT NULL,
                `keterangan` VARCHAR(255) NULL DEFAULT NULL,
                `nominal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                PRIMARY KEY (`id`),
                KEY `idx_acc_bd_hdr` (`id_beban`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        $db->db_debug        = $origDebug;
        self::$tablesChecked = true;
        return true;
    }

    public function getDefaultHutangBebanCoaId()
    {
        $row = $this->db->select('id')
            ->from('acc_coa')
            ->where('is_header', 0)
            ->where('is_active', 1)
            ->group_start()
                ->where('tipe_akun', 'LIABILITAS_LANCAR_LAIN')
                ->or_where('tipe_akun', 'HUTANG_USAHA')
            ->group_end()
            ->order_by("CASE WHEN LOWER(nama_akun) LIKE '%beban%' OR LOWER(nama_akun) LIKE '%biaya%' OR LOWER(nama_akun) LIKE '%accrued%' THEN 0 ELSE 1 END", 'ASC', false)
            ->order_by('kode_akun', 'ASC')
            ->limit(1)
            ->get()
            ->row();
        return $row ? (int) $row->id : 0;
    }

    public function getList(array $filters = [])
    {
        $this->db->select('b.*, c.kode_akun AS kode_hutang, c.nama_akun AS nama_hutang, d.nama_divisi, j.no_jurnal')
            ->from('acc_pencatatan_beban b')
            ->join('acc_coa c', 'c.id = b.id_coa_hutang_beban', 'left')
            ->join('acc_divisi d', 'd.id = b.id_divisi', 'left')
            ->join('acc_jurnal_header j', 'j.id = b.id_jurnal', 'left');

        if (!empty($filters['tgl_dari'])) {
            $this->db->where('b.tgl_beban >=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $this->db->where('b.tgl_beban <=', $filters['tgl_sampai']);
        }
        if (!empty($filters['status'])) {
            $this->db->where('b.status', $filters['status']);
        }
        return $this->db->order_by('b.tgl_beban', 'DESC')->order_by('b.id', 'DESC')->limit(300)->get()->result();
    }

    public function getUnpaidList()
    {
        return $this->db->select('b.*, c.kode_akun AS kode_hutang, c.nama_akun AS nama_hutang, d.nama_divisi')
            ->from('acc_pencatatan_beban b')
            ->join('acc_coa c', 'c.id = b.id_coa_hutang_beban', 'left')
            ->join('acc_divisi d', 'd.id = b.id_divisi', 'left')
            ->where_in('b.status', ['POSTED', 'PARTIAL'])
            ->where('b.sisa_idr >', 0.01)
            ->order_by('b.tgl_beban', 'ASC')
            ->get()
            ->result();
    }

    public function getById($id)
    {
        $hdr = $this->db->select('b.*, c.kode_akun AS kode_hutang, c.nama_akun AS nama_hutang, d.nama_divisi, j.no_jurnal')
            ->from('acc_pencatatan_beban b')
            ->join('acc_coa c', 'c.id = b.id_coa_hutang_beban', 'left')
            ->join('acc_divisi d', 'd.id = b.id_divisi', 'left')
            ->join('acc_jurnal_header j', 'j.id = b.id_jurnal', 'left')
            ->where('b.id', (int) $id)
            ->get()
            ->row();
        if (!$hdr) {
            return null;
        }
        $hdr->lines = $this->db->select('bd.*, c.kode_akun, c.nama_akun')
            ->from('acc_pencatatan_beban_detail bd')
            ->join('acc_coa c', 'c.id = bd.id_coa_beban', 'left')
            ->where('bd.id_beban', (int) $id)
            ->order_by('bd.line_no', 'ASC')
            ->get()
            ->result();
        return $hdr;
    }

    public function postExpense(array $h, array $lines, $userId, $accEngine)
    {
        $idEdit   = (int) ($h['id'] ?? 0);
        $old      = null;
        if ($idEdit > 0) {
            $old = $this->db->where('id', $idEdit)->get('acc_pencatatan_beban')->row();
            if (!$old || $old->status === 'VOID') {
                return ['ok' => false, 'error' => 'Pencatatan beban tidak ditemukan atau sudah VOID.'];
            }
            if ((float) $old->total_dibayar_idr > 0.01) {
                return ['ok' => false, 'error' => 'Pencatatan beban yang sudah memiliki pelunasan Kas/Bank tidak dapat diedit. Void pembayaran Kas/Bank terlebih dahulu.'];
            }
            $oldPer = $accEngine->assertPeriodOpen($old->tgl_beban);
            if (!$oldPer['ok']) {
                return $oldPer;
            }
        }

        $tgl       = !empty($h['tgl_beban']) ? date('Y-m-d', strtotime($h['tgl_beban'])) : date('Y-m-d');
        $jth       = !empty($h['tgl_jatuh_tempo']) ? date('Y-m-d', strtotime($h['tgl_jatuh_tempo'])) : $tgl;
        $idCoaHut  = (int) ($h['id_coa_hutang_beban'] ?? 0);
        $idDivisi  = !empty($h['id_divisi']) ? (int) $h['id_divisi'] : null;
        $ket       = trim((string) ($h['keterangan'] ?? ''));

        if ($idCoaHut <= 0) {
            return ['ok' => false, 'error' => 'Akun Hutang Beban wajib dipilih.'];
        }
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $cleanLines = [];
        $totalIdr   = 0.0;
        $jLines     = [];
        $lineNo     = 1;

        foreach ($lines as $ln) {
            $idCoa = (int) ($ln['id_coa_beban'] ?? 0);
            $nom   = round((float) ($ln['nominal_idr'] ?? 0), 2);
            if ($idCoa <= 0 || $nom <= 0) {
                continue;
            }
            $lKet = trim((string) ($ln['keterangan'] ?? '')) ?: $ket;
            $cleanLines[] = [
                'line_no'      => $lineNo++,
                'id_coa_beban' => $idCoa,
                'keterangan'   => $lKet ?: null,
                'nominal_idr'  => $nom,
            ];
            $jLines[] = [
                'id_coa'     => $idCoa,
                'debit_idr'  => $nom,
                'kredit_idr' => 0,
                'id_divisi'  => $idDivisi,
                'keterangan' => $lKet ?: 'Pencatatan Beban',
            ];
            $totalIdr = round($totalIdr + $nom, 2);
        }

        if (empty($cleanLines) || $totalIdr <= 0) {
            return ['ok' => false, 'error' => 'Minimal 1 baris beban dengan nominal > 0 wajib diisi.'];
        }

        $this->db->trans_begin();

        if ($old) {
            if (!empty($old->id_jurnal)) {
                $vOld = $accEngine->voidJournal((int) $old->id_jurnal, 'Revisi Pencatatan Beban ' . $old->no_beban, $old->tgl_beban, false);
                if (!$vOld['ok']) {
                    $this->db->trans_rollback();
                    return $vOld;
                }
            }
            $noBeban = !empty($h['no_beban']) ? trim((string) $h['no_beban']) : $old->no_beban;
        } else {
            $noBeban = !empty($h['no_beban'])
                ? trim((string) $h['no_beban'])
                : $accEngine->generateNoDokumen('BEBAN', 'EXP', $tgl);
        }

        $jLines[] = [
            'id_coa'     => $idCoaHut,
            'debit_idr'  => 0,
            'kredit_idr' => $totalIdr,
            'id_divisi'  => $idDivisi,
            'keterangan' => 'Hutang Beban ' . $noBeban . ($ket ? ' - ' . $ket : ''),
        ];

        $now = date('Y-m-d H:i:s');
        if ($old) {
            $this->db->where('id', $idEdit)->update('acc_pencatatan_beban', [
                'no_beban'            => $noBeban,
                'tgl_beban'           => $tgl,
                'tgl_jatuh_tempo'     => $jth,
                'id_coa_hutang_beban' => $idCoaHut,
                'id_divisi'           => $idDivisi,
                'keterangan'          => $ket ?: null,
                'total_idr'           => $totalIdr,
                'total_dibayar_idr'   => 0,
                'sisa_idr'            => $totalIdr,
                'status'              => 'POSTED',
            ]);
            $this->db->where('id_beban', $idEdit)->delete('acc_pencatatan_beban_detail');
            $idBeban = $idEdit;
        } else {
            $this->db->insert('acc_pencatatan_beban', [
                'no_beban'            => $noBeban,
                'tgl_beban'           => $tgl,
                'tgl_jatuh_tempo'     => $jth,
                'id_coa_hutang_beban' => $idCoaHut,
                'id_divisi'           => $idDivisi,
                'keterangan'          => $ket ?: null,
                'total_idr'           => $totalIdr,
                'total_dibayar_idr'   => 0,
                'sisa_idr'            => $totalIdr,
                'status'              => 'POSTED',
                'created_by'          => $userId,
                'created_at'          => $now,
            ]);
            $idBeban = (int) $this->db->insert_id();
        }

        foreach ($cleanLines as &$cl) {
            $cl['id_beban'] = $idBeban;
        }
        $this->db->insert_batch('acc_pencatatan_beban_detail', $cleanLines);

        $jRes = $accEngine->postJournal([
            'tgl_jurnal'    => $tgl,
            'sumber_modul'  => 'BEBAN',
            'sumber_id'     => $idBeban,
            'sumber_no'     => $noBeban,
            'deskripsi'     => 'Pencatatan Beban ' . $noBeban . ($ket ? ' - ' . $ket : ''),
            'currency_code' => 'IDR',
            'kurs'          => 1.0,
            'id_divisi'     => $idDivisi,
            'is_auto'       => 1,
            'created_by'    => $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }

        $this->db->where('id', $idBeban)->update('acc_pencatatan_beban', ['id_jurnal' => (int) $jRes['id_jurnal']]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan pencatatan beban.'];
        }
        $this->db->trans_commit();

        return [
            'ok'        => true,
            'id'        => $idBeban,
            'no_beban'  => $noBeban,
            'no_jurnal' => $jRes['no_jurnal'],
            'total_idr' => $totalIdr,
            'revised'   => (bool) $old,
        ];
    }

    public function applyPayment($idBeban, $amountIdr)
    {
        $row = $this->db->where('id', (int) $idBeban)->get('acc_pencatatan_beban')->row();
        if (!$row || $row->status === 'VOID') {
            return false;
        }
        $paid = round((float) $row->total_dibayar_idr + (float) $amountIdr, 2);
        $sisa = round(max(0.0, (float) $row->total_idr - $paid), 2);
        $st   = ($sisa <= 0.01) ? 'PAID' : ($paid > 0 ? 'PARTIAL' : 'POSTED');
        return $this->db->where('id', (int) $idBeban)->update('acc_pencatatan_beban', [
            'total_dibayar_idr' => $paid,
            'sisa_idr'          => $sisa,
            'status'            => $st,
        ]);
    }

    public function reversePayment($idBeban, $amountIdr)
    {
        $row = $this->db->where('id', (int) $idBeban)->get('acc_pencatatan_beban')->row();
        if (!$row || $row->status === 'VOID') {
            return false;
        }
        $paid = round(max(0.0, (float) $row->total_dibayar_idr - (float) $amountIdr), 2);
        $sisa = round(max(0.0, (float) $row->total_idr - $paid), 2);
        $st   = ($sisa <= 0.01) ? 'PAID' : ($paid > 0.01 ? 'PARTIAL' : 'POSTED');
        return $this->db->where('id', (int) $idBeban)->update('acc_pencatatan_beban', [
            'total_dibayar_idr' => $paid,
            'sisa_idr'          => $sisa,
            'status'            => $st,
        ]);
    }

    public function voidExpense($id, $reason, $userId, $accEngine)
    {
        $row = $this->getById((int) $id);
        if (!$row) {
            return ['ok' => false, 'error' => 'Pencatatan beban tidak ditemukan.'];
        }
        if ($row->status === 'VOID') {
            return ['ok' => false, 'error' => 'Dokumen sudah berstatus VOID.'];
        }
        if ((float) $row->total_dibayar_idr > 0.01) {
            return ['ok' => false, 'error' => 'Beban yang sudah dibayar tidak dapat di-VOID. Void pembayaran Kas/Bank terlebih dahulu.'];
        }

        $this->db->trans_begin();
        if (!empty($row->id_jurnal)) {
            $vRes = $accEngine->voidJournal((int) $row->id_jurnal, $reason, $row->tgl_beban, false);
            if (!$vRes['ok']) {
                $this->db->trans_rollback();
                return $vRes;
            }
        }
        $this->db->where('id', (int) $id)->update('acc_pencatatan_beban', [
            'status'      => 'VOID',
            'void_by'     => $userId,
            'void_at'     => date('Y-m-d H:i:s'),
            'void_reason' => $reason,
        ]);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal void pencatatan beban.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_beban' => $row->no_beban];
    }
}
