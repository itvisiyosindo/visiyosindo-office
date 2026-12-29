<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_transfer
 * Pemindahan Barang Antar Gudang (Accurate Online Style):
 * - Bisa tarik (Ambil) dari tabel `pengiriman_stok` Office VYM atau input langsung
 * - Atomic Stock OUT (Gudang Asal) + Stock IN (Gudang Tujuan) di `acc_stok_layer` & `acc_kartu_stok`
 * - Posting Jurnal Reklasifikasi Persediaan antar Gudang (Dr. Persediaan Tujuan / Cr. Persediaan Asal)
 */
class Md_acc_transfer extends CI_Model
{
    protected static $tablesChecked = false;
    public $lastSchemaError = '';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_inventory', 'md_acc_inventory');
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

        if (!$this->_tableExists('acc_pemindahan_barang')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pemindahan_barang` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_pemindahan` VARCHAR(60) NOT NULL,
                `tgl_pemindahan` DATE NOT NULL,
                `tipe_proses` ENUM('KIRIM','TERIMA','LANGSUNG') NOT NULL DEFAULT 'LANGSUNG',
                `id_pengiriman_stok` INT(11) NULL DEFAULT NULL,
                `id_gudang_asal` INT(11) NOT NULL,
                `id_gudang_tujuan` INT(11) NOT NULL,
                `id_divisi` INT(11) UNSIGNED NULL DEFAULT NULL,
                `keterangan` TEXT NULL,
                `total_qty` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `total_nilai_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `status` ENUM('POSTED','VOID') NOT NULL DEFAULT 'POSTED',
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `void_by` INT(11) NULL DEFAULT NULL,
                `void_at` DATETIME NULL DEFAULT NULL,
                `void_reason` VARCHAR(255) NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_tf_no` (`no_pemindahan`),
                KEY `idx_acc_tf_tgl` (`tgl_pemindahan`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        if (!$this->_tableExists('acc_pemindahan_barang_detail')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pemindahan_barang_detail` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_pemindahan` INT(11) UNSIGNED NOT NULL,
                `line_no` SMALLINT(4) NOT NULL DEFAULT 1,
                `id_barang` INT(11) NOT NULL,
                `no_batch` VARCHAR(100) NULL DEFAULT NULL,
                `qty` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `unit_cost_idr` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `total_nilai_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `keterangan` VARCHAR(255) NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_acc_tfd_hdr` (`id_pemindahan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        $db->db_debug        = $origDebug;
        self::$tablesChecked = true;
        return true;
    }

    public function getAvailableOfficeTransfers()
    {
        if (!$this->_tableExists('pengiriman_stok')) {
            return [];
        }
        $sql = "
            SELECT ps.id_pengiriman_stok, ps.no_pemindahan, ps.tgl_pengiriman,
                   ps.id_gudang_asal, ps.id_gudang_tujuan, ps.keterangan,
                   ga.nama_gudang AS nama_gudang_asal,
                   gt.nama_gudang AS nama_gudang_tujuan
            FROM pengiriman_stok ps
            LEFT JOIN gudang ga ON ga.id_gudang = ps.id_gudang_asal
            LEFT JOIN gudang gt ON gt.id_gudang = ps.id_gudang_tujuan
            LEFT JOIN acc_pemindahan_barang ap ON ap.id_pengiriman_stok = ps.id_pengiriman_stok AND ap.status = 'POSTED'
            WHERE ps.status = 1 AND ap.id IS NULL
              AND NOT EXISTS (
                  SELECT 1 FROM acc_kartu_stok ks
                  WHERE ks.sumber_modul = 'PENGIRIMAN_STOK' AND ks.sumber_id = ps.id_pengiriman_stok
              )
            ORDER BY ps.tgl_pengiriman DESC, ps.id_pengiriman_stok DESC
            LIMIT 80
        ";
        return $this->db->query($sql)->result();
    }

    public function getOfficeTransferDetail($idPs)
    {
        if (!$this->_tableExists('pengiriman_stok')) {
            return null;
        }
        $hdr = $this->db->where('id_pengiriman_stok', (int) $idPs)->get('pengiriman_stok')->row();
        if (!$hdr) {
            return null;
        }
        $items = [];
        if ($this->_tableExists('detail_barang_pengiriman_stok')) {
            $items = $this->db->select('d.id_barang, d.no_batch, d.qty, b.kode_barang, b.nama_barang, COALESCE(b.avg_cost_idr, 0) AS avg_cost_idr')
                ->from('detail_barang_pengiriman_stok d')
                ->join('barang b', 'b.id_barang = d.id_barang', 'left')
                ->where('d.id_pengiriman_stok', (int) $idPs)
                ->where('d.status', 1)
                ->get()
                ->result();
        }
        return ['header' => $hdr, 'items' => $items];
    }

    public function getList(array $filters = [])
    {
        $this->db->select('t.*, ga.nama_gudang AS gudang_asal, gt.nama_gudang AS gudang_tujuan, d.nama_divisi, j.no_jurnal')
            ->from('acc_pemindahan_barang t')
            ->join('gudang ga', 'ga.id_gudang = t.id_gudang_asal', 'left')
            ->join('gudang gt', 'gt.id_gudang = t.id_gudang_tujuan', 'left')
            ->join('acc_divisi d', 'd.id = t.id_divisi', 'left')
            ->join('acc_jurnal_header j', 'j.id = t.id_jurnal', 'left');

        if (!empty($filters['tgl_dari'])) {
            $this->db->where('t.tgl_pemindahan >=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $this->db->where('t.tgl_pemindahan <=', $filters['tgl_sampai']);
        }
        if (!empty($filters['id_gudang'])) {
            $g = (int) $filters['id_gudang'];
            $this->db->group_start()->where('t.id_gudang_asal', $g)->or_where('t.id_gudang_tujuan', $g)->group_end();
        }
        return $this->db->order_by('t.tgl_pemindahan', 'DESC')->order_by('t.id', 'DESC')->limit(250)->get()->result();
    }

    public function getById($id)
    {
        $hdr = $this->db->select('t.*, ga.nama_gudang AS gudang_asal, gt.nama_gudang AS gudang_tujuan')
            ->from('acc_pemindahan_barang t')
            ->join('gudang ga', 'ga.id_gudang = t.id_gudang_asal', 'left')
            ->join('gudang gt', 'gt.id_gudang = t.id_gudang_tujuan', 'left')
            ->where('t.id', (int) $id)
            ->get()
            ->row();
        if (!$hdr) {
            return null;
        }
        $hdr->lines = $this->db->select('d.*, b.kode_barang, b.nama_barang')
            ->from('acc_pemindahan_barang_detail d')
            ->join('barang b', 'b.id_barang = d.id_barang', 'left')
            ->where('d.id_pemindahan', (int) $id)
            ->order_by('d.line_no', 'ASC')
            ->get()
            ->result();
        return $hdr;
    }

    public function postTransfer(array $h, array $lines, $userId, $accEngine, $invVal)
    {
        $idEdit    = (int) ($h['id'] ?? 0);
        $tgl       = !empty($h['tgl_pemindahan']) ? date('Y-m-d', strtotime($h['tgl_pemindahan'])) : date('Y-m-d');
        $gAsal     = (int) ($h['id_gudang_asal'] ?? 0);
        $gTuj      = (int) ($h['id_gudang_tujuan'] ?? 0);
        $idDivisi  = !empty($h['id_divisi']) ? (int) $h['id_divisi'] : null;
        $idPs      = !empty($h['id_pengiriman_stok']) ? (int) $h['id_pengiriman_stok'] : null;
        $ket       = trim((string) ($h['keterangan'] ?? ''));

        if ($gAsal <= 0 || $gTuj <= 0) {
            return ['ok' => false, 'error' => 'Gudang Asal dan Gudang Tujuan wajib dipilih.'];
        }
        if ($gAsal === $gTuj) {
            return ['ok' => false, 'error' => 'Gudang Asal dan Gudang Tujuan tidak boleh sama.'];
        }
        $existing = null;
        if ($idEdit > 0) {
            $existing = $this->getById($idEdit);
            if (!$existing || $existing->status !== 'POSTED') {
                return ['ok' => false, 'error' => 'Dokumen pemindahan barang tidak ditemukan atau sudah VOID.'];
            }
            $oldPer = $accEngine->assertPeriodOpen($existing->tgl_pemindahan);
            if (!$oldPer['ok']) {
                return ['ok' => false, 'error' => 'Periode tanggal pemindahan lama (' . $existing->tgl_pemindahan . ') sudah ditutup.'];
            }
        }
        // Prevent double stock deduction if Office Pengiriman_stok::add() already auto-synced this transfer
        if ($idPs !== null && !$existing && $this->_tableExists('acc_kartu_stok')) {
            $alreadySynced = $this->db->where('sumber_modul', 'PENGIRIMAN_STOK')
                ->where('sumber_id', $idPs)
                ->count_all_results('acc_kartu_stok');
            if ($alreadySynced > 0) {
                return ['ok' => false, 'error' => 'Pengiriman stok Office ini sudah otomatis dipindahkan pada layer persediaan saat dibuat. Tidak boleh diposting ulang agar stok tidak terpotong ganda.'];
            }
        }
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $validLines = [];
        foreach ($lines as $ln) {
            $idB = (int) ($ln['id_barang'] ?? 0);
            $qty = round((float) ($ln['qty'] ?? 0), 4);
            if ($idB <= 0 || $qty <= 0) {
                continue;
            }
            $validLines[] = [
                'id_barang'  => $idB,
                'no_batch'   => trim((string) ($ln['no_batch'] ?? '')) ?: null,
                'qty'        => $qty,
                'keterangan' => trim((string) ($ln['keterangan'] ?? '')) ?: null,
            ];
        }
        if (empty($validLines)) {
            return ['ok' => false, 'error' => 'Minimal 1 barang dengan Qty > 0 wajib diisi.'];
        }

        $this->db->trans_begin();

        if ($existing) {
            foreach (($existing->lines ?? []) as $ol) {
                $rOut = $invVal->recordStockOut([
                    'tgl_transaksi' => $existing->tgl_pemindahan,
                    'id_barang'     => (int) $ol->id_barang,
                    'id_gudang'     => (int) $existing->id_gudang_tujuan,
                    'no_batch'      => $ol->no_batch,
                    'jenis_mutasi'  => 'OUT',
                    'sumber_modul'  => 'PEMINDAHAN_REVISI',
                    'sumber_id'     => (int) $existing->id,
                    'sumber_no'     => $existing->no_pemindahan,
                    'qty'           => (float) $ol->qty,
                    'allow_expired' => true,
                    'keterangan'    => 'Revisi Pemindahan ' . $existing->no_pemindahan,
                    'created_by'    => $userId,
                ], false);
                if (empty($rOut['ok'])) {
                    $this->db->trans_rollback();
                    return ['ok' => false, 'error' => $rOut['error'] ?? 'Gagal membalik stok lama dari gudang tujuan (stok sudah terpakai).'];
                }
                $rIn = $invVal->recordStockIn([
                    'tgl_transaksi' => $existing->tgl_pemindahan,
                    'id_barang'     => (int) $ol->id_barang,
                    'id_gudang'     => (int) $existing->id_gudang_asal,
                    'no_batch'      => $ol->no_batch,
                    'jenis_mutasi'  => 'IN',
                    'sumber_modul'  => 'PEMINDAHAN_REVISI',
                    'sumber_id'     => (int) $existing->id,
                    'sumber_no'     => $existing->no_pemindahan,
                    'qty'           => (float) $ol->qty,
                    'unit_cost_idr' => (float) $ol->unit_cost_idr,
                    'keterangan'    => 'Kembalikan Stok Revisi ' . $existing->no_pemindahan,
                    'created_by'    => $userId,
                ], false);
                if (empty($rIn['ok'])) {
                    $this->db->trans_rollback();
                    return ['ok' => false, 'error' => $rIn['error'] ?? 'Gagal mengembalikan stok ke gudang asal.'];
                }
            }
            if (!empty($existing->id_jurnal)) {
                $vOld = $accEngine->voidJournal((int) $existing->id_jurnal, 'Revisi Pemindahan Barang ' . $existing->no_pemindahan, $existing->tgl_pemindahan, false);
                if (!$vOld['ok']) {
                    $this->db->trans_rollback();
                    return $vOld;
                }
            }
            $this->db->where('id_pemindahan', (int) $existing->id)->delete('acc_pemindahan_barang_detail');
        }

        $noTrf = $existing
            ? $existing->no_pemindahan
            : (!empty($h['no_pemindahan'])
                ? trim((string) $h['no_pemindahan'])
                : $accEngine->generateNoDokumen('PEMINDAHAN', 'ITF', $tgl));

        $now = date('Y-m-d H:i:s');
        $tfPayload = [
            'no_pemindahan'      => $noTrf,
            'tgl_pemindahan'     => $tgl,
            'tipe_proses'        => 'LANGSUNG',
            'id_pengiriman_stok' => $idPs,
            'id_gudang_asal'     => $gAsal,
            'id_gudang_tujuan'   => $gTuj,
            'id_divisi'          => $idDivisi,
            'keterangan'         => $ket ?: null,
            'status'             => 'POSTED',
        ];
        if ($existing) {
            $idTrf = (int) $existing->id;
            $this->db->where('id', $idTrf)->update('acc_pemindahan_barang', $tfPayload);
        } else {
            $tfPayload['created_by'] = $userId;
            $tfPayload['created_at'] = $now;
            $this->db->insert('acc_pemindahan_barang', $tfPayload);
            $idTrf = (int) $this->db->insert_id();
        }

        $totalQty  = 0.0;
        $totalVal  = 0.0;
        $jLines    = [];
        $detRows   = [];
        $lineNo    = 1;

        foreach ($validLines as $vl) {
            $outRes = $invVal->recordStockOut([
                'tgl_transaksi' => $tgl,
                'id_barang'     => $vl['id_barang'],
                'id_gudang'     => $gAsal,
                'no_batch'      => $vl['no_batch'],
                'jenis_mutasi'  => 'OUT',
                'sumber_modul'  => 'PEMINDAHAN',
                'sumber_id'     => $idTrf,
                'sumber_no'     => $noTrf,
                'qty'           => $vl['qty'],
                'keterangan'    => 'Pemindahan Keluar ' . $noTrf,
                'created_by'    => $userId,
            ], false);
            if (!$outRes['ok']) {
                $this->db->trans_rollback();
                return $outRes;
            }
            $uCost = round((float) ($outRes['unit_cost'] ?? 0), 4);
            $vCost = round((float) ($outRes['total_cost'] ?? ($vl['qty'] * $uCost)), 2);

            $inRes = $invVal->recordStockIn([
                'tgl_transaksi' => $tgl,
                'id_barang'     => $vl['id_barang'],
                'id_gudang'     => $gTuj,
                'no_batch'      => $vl['no_batch'],
                'exp_date'      => $outRes['exp_date'] ?? null,
                'jenis_mutasi'  => 'IN',
                'sumber_modul'  => 'PEMINDAHAN',
                'sumber_id'     => $idTrf,
                'sumber_no'     => $noTrf,
                'qty'           => $vl['qty'],
                'unit_cost_idr' => $uCost,
                'keterangan'    => 'Pemindahan Masuk ' . $noTrf,
                'created_by'    => $userId,
            ], false);
            if (!$inRes['ok']) {
                $this->db->trans_rollback();
                return $inRes;
            }

            $totalQty = round($totalQty + $vl['qty'], 4);
            $totalVal = round($totalVal + $vCost, 2);
            $detRows[] = [
                'id_pemindahan'   => $idTrf,
                'line_no'         => $lineNo++,
                'id_barang'       => $vl['id_barang'],
                'no_batch'        => $vl['no_batch'],
                'qty'             => $vl['qty'],
                'unit_cost_idr'   => $uCost,
                'total_nilai_idr' => $vCost,
                'keterangan'      => $vl['keterangan'],
            ];

            if ($vCost > 0) {
                $invCoa = $invVal->getItemInventoryCoaId($vl['id_barang']);
                if ($invCoa) {
                    $jLines[] = ['id_coa' => $invCoa, 'debit_idr' => $vCost, 'kredit_idr' => 0, 'id_gudang' => $gTuj, 'id_divisi' => $idDivisi, 'keterangan' => 'Masuk Gudang Tujuan ' . $noTrf];
                    $jLines[] = ['id_coa' => $invCoa, 'debit_idr' => 0, 'kredit_idr' => $vCost, 'id_gudang' => $gAsal, 'id_divisi' => $idDivisi, 'keterangan' => 'Keluar Gudang Asal ' . $noTrf];
                }
            }
        }

        $this->db->insert_batch('acc_pemindahan_barang_detail', $detRows);

        $idJurnal = null;
        $noJurnal = '-';
        if (!empty($jLines)) {
            $jRes = $accEngine->postJournal([
                'tgl_jurnal'    => $tgl,
                'sumber_modul'  => 'PEMINDAHAN',
                'sumber_id'     => $idTrf,
                'sumber_no'     => $noTrf,
                'deskripsi'     => 'Pemindahan Barang Antar Gudang ' . $noTrf . ($ket ? ' - ' . $ket : ''),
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
            $idJurnal = (int) $jRes['id_jurnal'];
            $noJurnal = $jRes['no_jurnal'];
        }

        $this->db->where('id', $idTrf)->update('acc_pemindahan_barang', [
            'total_qty'       => $totalQty,
            'total_nilai_idr' => $totalVal,
            'id_jurnal'       => $idJurnal,
        ]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan pemindahan barang.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idTrf, 'no_pemindahan' => $noTrf, 'no_jurnal' => $noJurnal, 'total_nilai_idr' => $totalVal, 'revised' => (bool) $existing];
    }

    public function voidTransfer($id, $reason, $userId, $accEngine, $invVal)
    {
        $row = $this->getById((int) $id);
        if (!$row || $row->status === 'VOID') {
            return ['ok' => false, 'error' => 'Pemindahan barang tidak ditemukan atau sudah VOID.'];
        }
        $periodCheck = $accEngine->assertPeriodOpen($row->tgl_pemindahan);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }
        $this->db->trans_begin();

        // Reverse stock back from tujuan to asal on original transfer date
        foreach ($row->lines as $ln) {
            $outRes = $invVal->recordStockOut([
                'tgl_transaksi' => $row->tgl_pemindahan,
                'id_barang'     => (int) $ln->id_barang,
                'id_gudang'     => (int) $row->id_gudang_tujuan,
                'no_batch'      => $ln->no_batch,
                'jenis_mutasi'  => 'OUT',
                'sumber_modul'  => 'PEMINDAHAN_VOID',
                'sumber_id'     => (int) $row->id,
                'sumber_no'     => $row->no_pemindahan,
                'qty'           => (float) $ln->qty,
                'allow_expired' => true,
                'keterangan'    => 'Void Pemindahan ' . $row->no_pemindahan,
                'created_by'    => $userId,
            ], false);
            if (empty($outRes['ok'])) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => $outRes['error'] ?? 'Gagal membalik stok dari gudang tujuan.'];
            }
            $inRes = $invVal->recordStockIn([
                'tgl_transaksi' => $row->tgl_pemindahan,
                'id_barang'     => (int) $ln->id_barang,
                'id_gudang'     => (int) $row->id_gudang_asal,
                'no_batch'      => $ln->no_batch,
                'jenis_mutasi'  => 'IN',
                'sumber_modul'  => 'PEMINDAHAN_VOID',
                'sumber_id'     => (int) $row->id,
                'sumber_no'     => $row->no_pemindahan,
                'qty'           => (float) $ln->qty,
                'unit_cost_idr' => (float) $ln->unit_cost_idr,
                'keterangan'    => 'Kembalikan Stok Void ' . $row->no_pemindahan,
                'created_by'    => $userId,
            ], false);
            if (empty($inRes['ok'])) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => $inRes['error'] ?? 'Gagal mengembalikan stok ke gudang asal.'];
            }
        }

        if (!empty($row->id_jurnal)) {
            $vRes = $accEngine->voidJournal((int) $row->id_jurnal, $reason, $row->tgl_pemindahan, false);
            if (!$vRes['ok']) {
                $this->db->trans_rollback();
                return $vRes;
            }
        }
        $this->db->where('id', (int) $id)->update('acc_pemindahan_barang', [
            'status'      => 'VOID',
            'void_by'     => $userId,
            'void_at'     => date('Y-m-d H:i:s'),
            'void_reason' => $reason,
        ]);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal void pemindahan barang.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_pemindahan' => $row->no_pemindahan];
    }
}
