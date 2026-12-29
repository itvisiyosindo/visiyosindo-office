<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_pos
 * Accurate POS (Point of Sale / Kasir) terintegrasi langsung ke Master Barang,
 * Valuasi HPP FIFO/Average, dan Auto-Jurnal Double-Entry Buku Besar.
 */
class Md_acc_pos extends CI_Model
{
    protected static $tablesChecked = false;
    public $lastSchemaError = '';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->ensureTables();
    }

    private function _tableExists($t)
    {
        $q = @$this->db->query("SHOW TABLES LIKE " . $this->db->escape($t));
        return ($q && $q->num_rows() > 0);
    }

    private function _runDdl($sql)
    {
        if (@$this->db->query($sql)) return true;
        $sql2 = str_replace(['DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci', 'DEFAULT CHARSET=utf8mb4'], 'DEFAULT CHARSET=utf8', $sql);
        if (@$this->db->query($sql2)) return true;
        $err = $this->db->error();
        $this->lastSchemaError = $err['message'] ?? 'DDL Error';
        return false;
    }

    public function ensureTables()
    {
        if (self::$tablesChecked) return true;
        $db = $this->db;
        if (!$db) return false;
        if (empty($db->conn_id)) $db->initialize();
        if (empty($db->conn_id)) return false;

        $orig = $db->db_debug;
        $db->db_debug = false;

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pos_shift` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_shift` VARCHAR(40) NOT NULL,
            `kasir_id` INT(11) NOT NULL,
            `kasir_nama` VARCHAR(120) NOT NULL,
            `id_gudang` INT(11) NULL,
            `id_coa_kas` INT(11) NULL,
            `waktu_buka` DATETIME NOT NULL,
            `waktu_tutup` DATETIME NULL,
            `modal_awal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `total_penjualan_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `kas_fisik_akhir_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `selisih_kas_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `status` VARCHAR(20) NOT NULL DEFAULT 'OPEN',
            `catatan` VARCHAR(255) NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pos_transaksi` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_struk` VARCHAR(50) NOT NULL,
            `id_shift` INT(11) NULL,
            `tgl_transaksi` DATETIME NOT NULL,
            `id_customer` INT(11) NULL,
            `nama_pelanggan` VARCHAR(160) NOT NULL DEFAULT 'Pelanggan Umum',
            `id_gudang` INT(11) NULL,
            `metode_bayar` VARCHAR(30) NOT NULL DEFAULT 'TUNAI',
            `id_coa_kas_bank` INT(11) NOT NULL,
            `subtotal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `diskon_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `ppn_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `grand_total_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `bayar_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `kembalian_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `total_hpp_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `id_jurnal` INT(11) NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'PAID',
            `kasir_id` INT(11) NULL,
            `kasir_nama` VARCHAR(120) NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_pos_tgl` (`tgl_transaksi`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pos_detail` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_pos` INT(11) NOT NULL,
            `id_barang` INT(11) NULL,
            `kode_barang` VARCHAR(60) NULL,
            `nama_barang` VARCHAR(200) NOT NULL,
            `qty` DECIMAL(14,4) NOT NULL DEFAULT 1.0000,
            `harga_satuan` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `diskon_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `subtotal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `hpp_unit_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `hpp_total_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            PRIMARY KEY (`id`),
            KEY `idx_acc_posd_hdr` (`id_pos`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $db->db_debug        = $orig;
        self::$tablesChecked = true;
        return true;
    }

    public function getActiveShift($userId)
    {
        if (!$this->_tableExists('acc_pos_shift')) return null;
        return $this->db->where('kasir_id', (int) $userId)->where('status', 'OPEN')->order_by('id', 'DESC')->get('acc_pos_shift')->row();
    }

    public function openShift($userId, $userNama, array $d)
    {
        $ex = $this->getActiveShift($userId);
        if ($ex) return ['ok' => false, 'error' => 'Anda masih memiliki shift kasir aktif (' . $ex->no_shift . ').'];
        $no = 'SHF/' . date('Ymd/His');
        $this->db->insert('acc_pos_shift', [
            'no_shift'       => $no,
            'kasir_id'       => (int) $userId,
            'kasir_nama'     => $userNama ?: 'Kasir',
            'id_gudang'      => !empty($d['id_gudang']) ? (int) $d['id_gudang'] : null,
            'id_coa_kas'     => !empty($d['id_coa_kas']) ? (int) $d['id_coa_kas'] : null,
            'waktu_buka'     => date('Y-m-d H:i:s'),
            'modal_awal_idr' => round(max(0, (float) ($d['modal_awal_idr'] ?? 0)), 2),
            'status'         => 'OPEN',
        ]);
        return ['ok' => true, 'id' => (int) $this->db->insert_id(), 'no_shift' => $no];
    }

    public function closeShift($idShift, $kasFisik, $catatan)
    {
        $sh = $this->db->where('id', (int) $idShift)->get('acc_pos_shift')->row();
        if (!$sh || $sh->status !== 'OPEN') return ['ok' => false, 'error' => 'Shift tidak ditemukan atau sudah ditutup.'];
        $salesRow = $this->db->select('COALESCE(SUM(grand_total_idr),0) AS tot, COALESCE(SUM(CASE WHEN metode_bayar="TUNAI" THEN grand_total_idr ELSE 0 END),0) AS tunai', false)
            ->where('id_shift', (int) $idShift)->where('status', 'PAID')->get('acc_pos_transaksi')->row();
        $totSales = $salesRow ? round((float) $salesRow->tot, 2) : 0.0;
        $expCash  = round((float) $sh->modal_awal_idr + ($salesRow ? (float) $salesRow->tunai : 0.0), 2);
        $fisik    = round(max(0, (float) $kasFisik), 2);
        $selisih  = round($fisik - $expCash, 2);

        $this->db->where('id', (int) $idShift)->update('acc_pos_shift', [
            'waktu_tutup'         => date('Y-m-d H:i:s'),
            'total_penjualan_idr' => $totSales,
            'kas_fisik_akhir_idr' => $fisik,
            'selisih_kas_idr'     => $selisih,
            'status'              => 'CLOSED',
            'catatan'             => trim((string) $catatan) ?: null,
        ]);
        return ['ok' => true, 'total_penjualan' => $totSales, 'expected_cash' => $expCash, 'selisih' => $selisih];
    }

    public function checkout(array $h, array $items, $userId, $userNama, $accEngine, $invVal)
    {
        $coaKas = (int) ($h['id_coa_kas_bank'] ?? 0);
        if ($coaKas <= 0) return ['ok' => false, 'error' => 'Akun Kas/Bank penerima POS wajib dipilih.'];
        $coaSales = $accEngine->getDefaultCoaId('coa_penjualan');
        $coaPpn   = $accEngine->getDefaultCoaId('coa_ppn_keluaran');
        $coaHpp   = $accEngine->getDefaultCoaId('coa_hpp');
        $coaInv   = $accEngine->getDefaultCoaId('coa_persediaan');
        if (!$coaSales) return ['ok' => false, 'error' => 'Akun default Penjualan belum diatur di Preferensi.'];

        $sub = 0.0; $disc = 0.0; $clean = [];
        foreach ($items as $it) {
            $qty = round(max(0, (float) ($it['qty'] ?? 0)), 4);
            $hrg = round(max(0, (float) ($it['harga_satuan'] ?? 0)), 2);
            $ds  = round(max(0, (float) ($it['diskon_idr'] ?? 0)), 2);
            $nm  = trim((string) ($it['nama_barang'] ?? ''));
            if ($qty <= 0 || $nm === '') continue;
            $bid = !empty($it['id_barang']) ? (int) $it['id_barang'] : null;
            $lineSub = round(max(0.0, ($qty * $hrg) - $ds), 2);
            $sub     = round($sub + ($qty * $hrg), 2);
            $disc    = round($disc + $ds, 2);
            $clean[] = [
                'id_barang'    => $bid,
                'kode_barang'  => trim((string) ($it['kode_barang'] ?? '')) ?: null,
                'nama_barang'  => $nm,
                'qty'          => $qty,
                'harga_satuan' => $hrg,
                'diskon_idr'   => $ds,
                'subtotal_idr' => $lineSub,
                'hpp_unit_idr' => 0.0,
                'hpp_total_idr'=> 0.0,
            ];
        }
        if (empty($clean)) return ['ok' => false, 'error' => 'Keranjang POS masih kosong.'];

        $hdrDisc = round(max(0, (float) ($h['diskon_idr'] ?? 0)), 2);
        $disc    = round($disc + $hdrDisc, 2);
        $dpp     = round(max(0, $sub - $disc), 2);
        $kenaPpn = !empty($h['kena_ppn']);
        $ppn     = ($kenaPpn && $coaPpn) ? round($dpp * 0.11, 2) : 0.0;
        $gt      = round($dpp + $ppn, 2);
        $rawBayar = isset($h['bayar_idr']) && $h['bayar_idr'] !== '' ? round((float) $h['bayar_idr'], 2) : $gt;
        if ($rawBayar + 0.01 < $gt) {
            return ['ok' => false, 'error' => 'Nominal bayar (Rp ' . number_format($rawBayar, 0, ',', '.') . ') kurang dari Grand Total (Rp ' . number_format($gt, 0, ',', '.') . ').'];
        }
        $bayar   = $rawBayar;
        $kembali = round(max(0, $bayar - $gt), 2);

        $now    = date('Y-m-d H:i:s');
        $tgl    = date('Y-m-d');
        $idGdg  = !empty($h['id_gudang']) ? (int) $h['id_gudang'] : 1;
        $noStrk = $accEngine->generateNoDokumen('POS', 'POS/VYM', $tgl);

        $this->db->trans_begin();

        $this->db->insert('acc_pos_transaksi', [
            'no_struk'        => $noStrk,
            'id_shift'        => !empty($h['id_shift']) ? (int) $h['id_shift'] : null,
            'tgl_transaksi'   => $now,
            'id_customer'     => !empty($h['id_customer']) ? (int) $h['id_customer'] : null,
            'nama_pelanggan'  => trim((string) ($h['nama_pelanggan'] ?? '')) ?: 'Pelanggan Umum',
            'id_gudang'       => $idGdg,
            'metode_bayar'    => strtoupper(trim((string) ($h['metode_bayar'] ?? 'TUNAI'))),
            'id_coa_kas_bank' => $coaKas,
            'subtotal_idr'    => $sub,
            'diskon_idr'      => $disc,
            'ppn_idr'         => $ppn,
            'grand_total_idr' => $gt,
            'bayar_idr'       => $bayar,
            'kembalian_idr'   => $kembali,
            'total_hpp_idr'   => 0.0,
            'id_jurnal'       => null,
            'status'          => 'PAID',
            'kasir_id'        => (int) $userId,
            'kasir_nama'      => $userNama ?: 'Kasir',
        ]);
        $idPos = (int) $this->db->insert_id();

        $totHpp       = 0.0;
        $hppCoaById   = [];
        $invCoaById   = [];
        $hasDetBrg    = $this->_tableExists('detail_barang') && $this->db->field_exists('current_stock', 'detail_barang');
        foreach ($clean as &$cl) {
            $cl['id_pos'] = $idPos;
            if (!empty($cl['id_barang']) && $invVal) {
                $outRes = $invVal->recordStockOut([
                    'tgl_transaksi' => $tgl,
                    'id_barang'     => (int) $cl['id_barang'],
                    'id_gudang'     => $idGdg,
                    'jenis_mutasi'  => 'OUT',
                    'sumber_modul'  => 'POS_KASIR',
                    'sumber_id'     => $idPos,
                    'sumber_no'     => $noStrk,
                    'qty'           => $cl['qty'],
                    'keterangan'    => 'Penjualan POS ' . $noStrk,
                    'created_by'    => (int) $userId,
                ], false);
                if (empty($outRes['ok'])) {
                    $this->db->trans_rollback();
                    return ['ok' => false, 'error' => $outRes['error'] ?? ('Gagal memotong stok POS untuk ' . $cl['nama_barang'])];
                }
                $cl['hpp_unit_idr']  = round((float) ($outRes['unit_cost'] ?? 0), 2);
                $cl['hpp_total_idr'] = round((float) ($outRes['total_cost'] ?? 0), 2);
                $totHpp              = round($totHpp + $cl['hpp_total_idr'], 2);
                if ($cl['hpp_total_idr'] > 0) {
                    $cHpp = $invVal->getItemCogsCoaId((int) $cl['id_barang']) ?: $coaHpp;
                    $cInv = $invVal->getItemInventoryCoaId((int) $cl['id_barang']) ?: $coaInv;
                    if ($cHpp && $cInv) {
                        $hppCoaById[$cHpp] = round(($hppCoaById[$cHpp] ?? 0) + $cl['hpp_total_idr'], 2);
                        $invCoaById[$cInv] = round(($invCoaById[$cInv] ?? 0) + $cl['hpp_total_idr'], 2);
                    }
                }
                // Also sync Office physical batch stock (`detail_barang.current_stock`) FIFO
                if ($hasDetBrg) {
                    $remPhys = (float) $cl['qty'];
                    $dbRows  = $this->db->select('db.id_detail_barang, db.current_stock')
                        ->from('detail_barang db')
                        ->join('penerimaan_barang pb', 'pb.id_penerimaan_barang = db.id_penerimaan_barang', 'left')
                        ->where('db.id_barang', (int) $cl['id_barang'])
                        ->where('db.status', 1)->where('db.current_stock >', 0)
                        ->order_by('(pb.id_gudang = ' . (int) $idGdg . ') DESC, db.id_detail_barang ASC', '', false)
                        ->get()->result();
                    foreach ($dbRows as $dbr) {
                        if ($remPhys <= 0.0001) break;
                        $take = min((float) $dbr->current_stock, $remPhys);
                        $this->db->where('id_detail_barang', (int) $dbr->id_detail_barang)
                            ->update('detail_barang', ['current_stock' => round((float) $dbr->current_stock - $take, 4)]);
                        $remPhys = round($remPhys - $take, 4);
                    }
                }
            }
        }
        unset($cl);
        $this->db->insert_batch('acc_pos_detail', $clean);

        $jLines = [
            ['id_coa' => $coaKas,   'debit_idr' => $gt,  'kredit_idr' => 0,   'keterangan' => 'Penerimaan POS ' . $noStrk . ' (' . ($h['metode_bayar'] ?? 'TUNAI') . ')'],
            ['id_coa' => $coaSales, 'debit_idr' => 0,    'kredit_idr' => $dpp,'keterangan' => 'Penjualan POS ' . $noStrk],
        ];
        if ($ppn > 0 && $coaPpn) {
            $jLines[] = ['id_coa' => $coaPpn, 'debit_idr' => 0, 'kredit_idr' => $ppn, 'keterangan' => 'PPN Keluaran POS ' . $noStrk];
        }
        foreach ($hppCoaById as $cid => $amt) {
            if ($amt > 0) $jLines[] = ['id_coa' => (int) $cid, 'debit_idr' => $amt, 'kredit_idr' => 0, 'id_gudang' => $idGdg, 'keterangan' => 'HPP Penjualan POS ' . $noStrk];
        }
        foreach ($invCoaById as $cid => $amt) {
            if ($amt > 0) $jLines[] = ['id_coa' => (int) $cid, 'debit_idr' => 0, 'kredit_idr' => $amt, 'id_gudang' => $idGdg, 'keterangan' => 'Pengurangan Stok POS ' . $noStrk];
        }

        $jRes = $accEngine->postJournal([
            'tgl_jurnal'   => $tgl,
            'sumber_modul' => 'POS_KASIR',
            'sumber_id'    => $idPos,
            'sumber_no'    => $noStrk,
            'deskripsi'    => 'Penjualan POS Kasir ' . $noStrk . ' (' . ($h['nama_pelanggan'] ?? 'Umum') . ')',
            'is_auto'      => 1,
            'created_by'   => (int) $userId,
        ], $jLines, false);
        if (!$jRes['ok']) { $this->db->trans_rollback(); return $jRes; }

        $this->db->where('id', $idPos)->update('acc_pos_transaksi', [
            'total_hpp_idr' => $totHpp,
            'id_jurnal'     => (int) $jRes['id_jurnal'],
        ]);

        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Gagal menyimpan transaksi POS.']; }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idPos, 'no_struk' => $noStrk, 'no_jurnal' => $jRes['no_jurnal'], 'grand_total_idr' => $gt, 'kembalian_idr' => $kembali];
    }

    public function getTransaksiList($dari = '', $sampai = '')
    {
        if (!$this->_tableExists('acc_pos_transaksi')) return [];
        $this->db->select('t.*, jh.no_jurnal')
            ->from('acc_pos_transaksi t')
            ->join('acc_jurnal_header jh', 'jh.id = t.id_jurnal', 'left');
        if ($dari !== '') $this->db->where('DATE(t.tgl_transaksi) >=', $dari);
        if ($sampai !== '') $this->db->where('DATE(t.tgl_transaksi) <=', $sampai);
        return $this->db->order_by('t.id', 'DESC')->limit(200)->get()->result();
    }

    public function getStrukFull($id)
    {
        $h = $this->db->where('id', (int) $id)->get('acc_pos_transaksi')->row();
        if (!$h) return null;
        $h->items = $this->db->where('id_pos', (int) $id)->get('acc_pos_detail')->result();
        return $h;
    }
}
