<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_inventory
 * Schema auto-migration, valuation summary, stock card, opening stock snapshot,
 * and stock adjustment / opname bridge for Modul 3.
 */
class Md_acc_inventory extends CI_Model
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
        log_message('error', 'Md_acc_inventory DDL failed: ' . $this->lastSchemaError);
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

        // 1. acc_stok_layer
        if (!$this->_tableExistsDirect('acc_stok_layer')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_stok_layer` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_barang` INT(11) NOT NULL,
                `id_gudang` INT(11) NOT NULL DEFAULT 0,
                `id_detail_barang` INT(11) NULL DEFAULT NULL,
                `no_batch` VARCHAR(100) NULL DEFAULT NULL,
                `exp_date` DATE NULL DEFAULT NULL,
                `tgl_masuk` DATE NOT NULL,
                `sumber_modul` VARCHAR(40) NOT NULL DEFAULT 'PENERIMAAN',
                `sumber_id` INT(11) NULL DEFAULT NULL,
                `sumber_no` VARCHAR(100) NULL DEFAULT NULL,
                `qty_masuk` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `qty_sisa` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
                `kurs` DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                `harga_beli_orig` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `unit_cost_idr` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `landed_cost_idr` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `total_unit_cost_idr` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_acc_layer_bg` (`id_barang`, `id_gudang`, `qty_sisa`),
                KEY `idx_acc_layer_db` (`id_detail_barang`),
                KEY `idx_acc_layer_tgl` (`tgl_masuk`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 2. acc_kartu_stok
        if (!$this->_tableExistsDirect('acc_kartu_stok')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_kartu_stok` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `tgl_transaksi` DATE NOT NULL,
                `id_barang` INT(11) NOT NULL,
                `id_gudang` INT(11) NOT NULL DEFAULT 0,
                `id_detail_barang` INT(11) NULL DEFAULT NULL,
                `no_batch` VARCHAR(100) NULL DEFAULT NULL,
                `jenis_mutasi` ENUM('IN','OUT','ADJ_IN','ADJ_OUT','LANDED_COST','OPENING','RETUR_IN','RETUR_OUT') NOT NULL,
                `sumber_modul` VARCHAR(40) NOT NULL,
                `sumber_id` INT(11) NULL DEFAULT NULL,
                `sumber_no` VARCHAR(100) NULL DEFAULT NULL,
                `metode_hpp` VARCHAR(15) NOT NULL DEFAULT 'AVERAGE',
                `qty_masuk` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `qty_keluar` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `unit_cost_idr` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `nilai_mutasi_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `saldo_qty` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `saldo_nilai_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `avg_cost_after` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `keterangan` VARCHAR(255) NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_acc_ks_bg_tgl` (`id_barang`, `id_gudang`, `tgl_transaksi`),
                KEY `idx_acc_ks_sumber` (`sumber_modul`, `sumber_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 3. acc_stock_adjustment
        if (!$this->_tableExistsDirect('acc_stock_adjustment')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_stock_adjustment` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_adjustment` VARCHAR(60) NOT NULL,
                `tgl_adjustment` DATE NOT NULL,
                `id_gudang` INT(11) NOT NULL,
                `tipe_adjustment` ENUM('OPNAME','PENAMBAHAN','PENGURANGAN','RUSAK_EXPIRED') NOT NULL DEFAULT 'OPNAME',
                `id_so_ref` INT(11) NULL DEFAULT NULL,
                `id_coa_lawan` INT(11) UNSIGNED NULL DEFAULT NULL,
                `keterangan` TEXT NULL,
                `total_nilai_in_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_nilai_out_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `status` ENUM('DRAFT','POSTED','VOID') NOT NULL DEFAULT 'POSTED',
                `id_jurnal` INT(11) UNSIGNED NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `void_by` INT(11) NULL DEFAULT NULL,
                `void_at` DATETIME NULL DEFAULT NULL,
                `void_reason` VARCHAR(255) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_acc_adj_no` (`no_adjustment`),
                KEY `idx_acc_adj_tgl` (`tgl_adjustment`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // 4. acc_stock_adjustment_detail
        if (!$this->_tableExistsDirect('acc_stock_adjustment_detail')) {
            $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_stock_adjustment_detail` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_adjustment` INT(11) UNSIGNED NOT NULL,
                `id_barang` INT(11) NOT NULL,
                `id_detail_barang` INT(11) NULL DEFAULT NULL,
                `no_batch` VARCHAR(100) NULL DEFAULT NULL,
                `qty_sistem` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `qty_fisik` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `qty_selisih` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `unit_cost_idr` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                `nilai_selisih_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `keterangan` VARCHAR(255) NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_acc_adjd_hdr` (`id_adjustment`),
                KEY `idx_acc_adjd_brg` (`id_barang`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // Non-destructive column additions on existing warehouse tables
        $this->_addColumnsIfMissing('barang', [
            'harga_beli_terakhir' => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'avg_cost_idr'        => "DECIMAL(18,4) NOT NULL DEFAULT 0.0000",
            'id_coa_persediaan'   => "INT(11) UNSIGNED NULL DEFAULT NULL",
            'id_coa_penjualan'    => "INT(11) UNSIGNED NULL DEFAULT NULL",
            'id_coa_hpp'          => "INT(11) UNSIGNED NULL DEFAULT NULL",
        ]);
        $this->_addColumnsIfMissing('detail_barang', [
            'harga_beli_orig' => "DECIMAL(18,4) NOT NULL DEFAULT 0.0000",
            'currency_code'   => "VARCHAR(10) NOT NULL DEFAULT 'IDR'",
            'kurs'            => "DECIMAL(18,6) NOT NULL DEFAULT 1.000000",
            'unit_cost_idr'   => "DECIMAL(18,4) NOT NULL DEFAULT 0.0000",
            'landed_cost_idr' => "DECIMAL(18,4) NOT NULL DEFAULT 0.0000",
        ]);
        $this->_addColumnsIfMissing('detail_barang_keluar', [
            'hpp_unit_idr'  => "DECIMAL(18,4) NOT NULL DEFAULT 0.0000",
            'hpp_total_idr' => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
        ]);
        // CDAKB Alkes Serial Number tracking (optional, non-destructive)
        $this->_addColumnsIfMissing('acc_stok_layer', [
            'no_seri' => "VARCHAR(100) NULL DEFAULT NULL AFTER `no_batch`",
        ]);
        $this->_addColumnsIfMissing('acc_kartu_stok', [
            'no_seri' => "VARCHAR(100) NULL DEFAULT NULL AFTER `no_batch`",
        ]);

        $db->db_debug        = $origDebug;
        self::$tablesChecked = true;
        return true;
    }

    public function getGudangOptions()
    {
        return $this->db->select('id_gudang, nama_gudang, lokasi, jenis')
            ->from('gudang')
            ->where('status', 1)
            ->order_by('nama_gudang', 'ASC')
            ->get()
            ->result();
    }

    public function getKategoriOptions()
    {
        return $this->db->select('id_kategori, nama_kategori')
            ->from('kategori_barang')
            ->where('status', 1)
            ->order_by('nama_kategori', 'ASC')
            ->get()
            ->result();
    }

    public function getBarangOptions()
    {
        return $this->db->select('b.id_barang, b.kode_barang, b.nama_barang, b.avg_cost_idr, b.harga_beli_terakhir, sb.nama_satuan')
            ->from('barang b')
            ->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'left')
            ->where('b.status', 1)
            ->order_by('b.nama_barang', 'ASC')
            ->get()
            ->result();
    }

    public function getValuationSummary($filters = [])
    {
        $idGudang   = (int) ($filters['id_gudang'] ?? 0);
        $idKategori = (int) ($filters['id_kategori'] ?? 0);
        $keyword    = trim((string) ($filters['keyword'] ?? ''));
        $onlyStock  = !isset($filters['only_stock']) || $filters['only_stock'] !== '0';

        $layerGudangCond = $idGudang > 0 ? "AND l.id_gudang = {$idGudang}" : "";
        $physGudangCond  = $idGudang > 0 ? "AND pb.id_gudang = {$idGudang}" : "";

        $sql = "
            SELECT
                b.id_barang,
                b.kode_barang,
                b.nama_barang,
                b.harga_beli_terakhir,
                b.avg_cost_idr,
                b.id_coa_persediaan,
                b.id_coa_penjualan,
                b.id_coa_hpp,
                kb.nama_kategori,
                sb.nama_satuan,
                COALESCE(ly.layer_qty, 0) AS layer_qty,
                COALESCE(ly.layer_value, 0) AS layer_value,
                COALESCE(ph.phys_qty, 0) AS phys_qty
            FROM barang b
            LEFT JOIN kategori_barang kb ON kb.id_kategori = b.id_kategori
            LEFT JOIN satuan_barang sb ON sb.id_satuan = b.id_satuan_barang
            LEFT JOIN (
                SELECT l.id_barang,
                       SUM(l.qty_sisa) AS layer_qty,
                       SUM(l.qty_sisa * l.total_unit_cost_idr) AS layer_value
                FROM acc_stok_layer l
                WHERE l.qty_sisa > 0 {$layerGudangCond}
                GROUP BY l.id_barang
            ) ly ON ly.id_barang = b.id_barang
            LEFT JOIN (
                SELECT db.id_barang,
                       SUM(db.current_stock) AS phys_qty
                FROM detail_barang db
                INNER JOIN penerimaan_barang pb ON pb.id_penerimaan_barang = db.id_penerimaan_barang AND pb.status = 1
                WHERE db.status = 1 AND db.current_stock > 0 {$physGudangCond}
                GROUP BY db.id_barang
            ) ph ON ph.id_barang = b.id_barang
            WHERE b.status = 1
        ";

        $params = [];
        if ($idKategori > 0) {
            $sql .= " AND b.id_kategori = ?";
            $params[] = $idKategori;
        }
        if ($keyword !== '') {
            $sql .= " AND (b.kode_barang LIKE ? OR b.nama_barang LIKE ?)";
            $like = '%' . $keyword . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($onlyStock) {
            $sql .= " HAVING (layer_qty > 0 OR phys_qty > 0)";
        }
        $sql .= " ORDER BY layer_value DESC, phys_qty DESC, b.nama_barang ASC";

        $rows = $this->db->query($sql, $params)->result();

        $totalSku    = count($rows);
        $totalQty    = 0.0;
        $totalPhys   = 0.0;
        $totalValue  = 0.0;
        $uninitCount = 0;

        foreach ($rows as $r) {
            $lq = round((float) $r->layer_qty, 4);
            $lv = round((float) $r->layer_value, 2);
            $pq = round((float) $r->phys_qty, 4);

            $r->unit_cost_eff = $lq > 0 ? round($lv / $lq, 2) : round((float) ($r->avg_cost_idr > 0 ? $r->avg_cost_idr : $r->harga_beli_terakhir), 2);
            $totalQty        += $lq;
            $totalPhys       += $pq;
            $totalValue      = round($totalValue + $lv, 2);
            if ($pq > 0 && $lq == 0.0) {
                $uninitCount++;
            }
        }

        // GL Balance on Persediaan COA (from acc_pengaturan.coa_persediaan)
        $pengaturan = $this->md_acc_core->getPengaturan();
        $glBalance  = 0.0;
        if ($pengaturan && !empty($pengaturan->coa_persediaan)) {
            $rowGl = $this->db->select('COALESCE(SUM(d.debit_idr) - SUM(d.kredit_idr), 0) AS net_val')
                ->from('acc_jurnal_detail d')
                ->join('acc_jurnal_header h', 'h.id = d.id_jurnal')
                ->where('d.id_coa', (int) $pengaturan->coa_persediaan)
                ->where('h.status', 'POSTED')
                ->get()
                ->row();
            $glBalance = $rowGl ? round((float) $rowGl->net_val, 2) : 0.0;
        }

        return [
            'rows'        => $rows,
            'metode_hpp'  => $pengaturan ? $pengaturan->metode_hpp : 'AVERAGE',
            'stats'       => [
                'total_sku'     => $totalSku,
                'total_qty'     => round($totalQty, 2),
                'total_phys'    => round($totalPhys, 2),
                'total_value'   => $totalValue,
                'gl_balance'    => $glBalance,
                'selisih_gl'    => round($totalValue - $glBalance, 2),
                'uninit_count'  => $uninitCount,
            ],
        ];
    }

    public function getStockCard($idBarang, $idGudang, $tglDari, $tglSampai)
    {
        $barang = $this->db->select('b.*, sb.nama_satuan')
            ->from('barang b')
            ->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'left')
            ->where('b.id_barang', (int) $idBarang)
            ->get()
            ->row();
        if (!$barang) {
            return null;
        }

        // Opening balance before $tglDari
        $this->db->select('COALESCE(SUM(qty_masuk - qty_keluar), 0) AS open_qty, COALESCE(SUM(CASE WHEN qty_masuk > 0 OR jenis_mutasi = \'LANDED_COST\' THEN nilai_mutasi_idr ELSE -nilai_mutasi_idr END), 0) AS open_val')
            ->from('acc_kartu_stok')
            ->where('id_barang', (int) $idBarang)
            ->where('tgl_transaksi <', $tglDari);
        if ((int) $idGudang > 0) {
            $this->db->where('id_gudang', (int) $idGudang);
        }
        $openRow  = $this->db->get()->row();
        $openQty  = $openRow ? round((float) $openRow->open_qty, 4) : 0.0;
        $openVal  = $openRow ? round((float) $openRow->open_val, 2) : 0.0;

        $this->db->select('k.*, g.nama_gudang, jh.no_jurnal')
            ->from('acc_kartu_stok k')
            ->join('gudang g', 'g.id_gudang = k.id_gudang', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = k.id_jurnal', 'left')
            ->where('k.id_barang', (int) $idBarang)
            ->where('k.tgl_transaksi >=', $tglDari)
            ->where('k.tgl_transaksi <=', $tglSampai);
        if ((int) $idGudang > 0) {
            $this->db->where('k.id_gudang', (int) $idGudang);
        }
        $rows = $this->db->order_by('k.tgl_transaksi', 'ASC')->order_by('k.id', 'ASC')->get()->result();

        $runQty  = $openQty;
        $runVal  = $openVal;
        $sumInQ  = 0.0;
        $sumInV  = 0.0;
        $sumOutQ = 0.0;
        $sumOutV = 0.0;

        foreach ($rows as $r) {
            $qi = round((float) $r->qty_masuk, 4);
            $qo = round((float) $r->qty_keluar, 4);
            $nv = round((float) $r->nilai_mutasi_idr, 2);

            if ($r->jenis_mutasi === 'LANDED_COST' || $qi > 0) {
                $runQty += $qi;
                $runVal = round($runVal + $nv, 2);
                $sumInQ += $qi;
                $sumInV = round($sumInV + $nv, 2);
            } else {
                $runQty -= $qo;
                $runVal = round($runVal - $nv, 2);
                $sumOutQ += $qo;
                $sumOutV = round($sumOutV + $nv, 2);
            }
            $r->run_qty = round($runQty, 4);
            $r->run_val = $runVal;
        }

        return [
            'barang'      => $barang,
            'open_qty'    => $openQty,
            'open_val'    => $openVal,
            'sum_in_qty'  => round($sumInQ, 4),
            'sum_in_val'  => $sumInV,
            'sum_out_qty' => round($sumOutQ, 4),
            'sum_out_val' => $sumOutV,
            'end_qty'     => round($runQty, 4),
            'end_val'     => $runVal,
            'rows'        => $rows,
        ];
    }

    public function getWarehousePhysicalSnapshot($idGudang = 0)
    {
        $sql = "
            SELECT
                db.id_barang,
                pb.id_gudang,
                b.kode_barang,
                b.nama_barang,
                g.nama_gudang,
                sb.nama_satuan,
                SUM(db.current_stock) AS phys_qty,
                COALESCE(ly.layer_qty, 0) AS layer_qty,
                COALESCE(NULLIF(b.avg_cost_idr, 0), NULLIF(b.harga_beli_terakhir, 0), 0) AS suggested_cost
            FROM detail_barang db
            INNER JOIN penerimaan_barang pb ON pb.id_penerimaan_barang = db.id_penerimaan_barang AND pb.status = 1
            INNER JOIN barang b ON b.id_barang = db.id_barang AND b.status = 1
            LEFT JOIN gudang g ON g.id_gudang = pb.id_gudang
            LEFT JOIN satuan_barang sb ON sb.id_satuan = b.id_satuan_barang
            LEFT JOIN (
                SELECT id_barang, id_gudang, SUM(qty_sisa) AS layer_qty
                FROM acc_stok_layer
                WHERE qty_sisa > 0
                GROUP BY id_barang, id_gudang
            ) ly ON ly.id_barang = db.id_barang AND ly.id_gudang = pb.id_gudang
            WHERE db.status = 1 AND db.current_stock > 0
        ";
        $params = [];
        if ((int) $idGudang > 0) {
            $sql .= " AND pb.id_gudang = ?";
            $params[] = (int) $idGudang;
        }
        $sql .= " GROUP BY db.id_barang, pb.id_gudang, b.kode_barang, b.nama_barang, g.nama_gudang, sb.nama_satuan, ly.layer_qty, b.avg_cost_idr, b.harga_beli_terakhir
                  ORDER BY g.nama_gudang ASC, b.nama_barang ASC";

        return $this->db->query($sql, $params)->result();
    }

    /* =========================================================================
       STOCK ADJUSTMENT & STOCK OPNAME BRIDGE
       ========================================================================= */

    public function getAdjustmentList($filters = [])
    {
        $this->db->select('a.*, g.nama_gudang, jh.no_jurnal, c.kode_akun AS coa_kode, c.nama_akun AS coa_nama, pg.nama AS created_by_name')
            ->from('acc_stock_adjustment a')
            ->join('gudang g', 'g.id_gudang = a.id_gudang', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = a.id_jurnal', 'left')
            ->join('acc_coa c', 'c.id = a.id_coa_lawan', 'left')
            ->join('pengguna pg', 'pg.pengguna_id = a.created_by', 'left');

        if (!empty($filters['tgl_dari'])) {
            $this->db->where('a.tgl_adjustment >=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $this->db->where('a.tgl_adjustment <=', $filters['tgl_sampai']);
        }
        if (!empty($filters['id_gudang'])) {
            $this->db->where('a.id_gudang', (int) $filters['id_gudang']);
        }
        if (!empty($filters['status'])) {
            $this->db->where('a.status', strtoupper($filters['status']));
        }
        return $this->db->order_by('a.tgl_adjustment', 'DESC')->order_by('a.id', 'DESC')->limit(200)->get()->result();
    }

    public function getAdjustmentById($id)
    {
        $header = $this->db->select('a.*, g.nama_gudang, jh.no_jurnal, c.kode_akun AS coa_kode, c.nama_akun AS coa_nama')
            ->from('acc_stock_adjustment a')
            ->join('gudang g', 'g.id_gudang = a.id_gudang', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = a.id_jurnal', 'left')
            ->join('acc_coa c', 'c.id = a.id_coa_lawan', 'left')
            ->where('a.id', (int) $id)
            ->get()
            ->row();
        if (!$header) {
            return null;
        }
        $header->lines = $this->db->select('d.*, b.kode_barang, b.nama_barang, sb.nama_satuan')
            ->from('acc_stock_adjustment_detail d')
            ->join('barang b', 'b.id_barang = d.id_barang', 'left')
            ->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'left')
            ->where('d.id_adjustment', (int) $id)
            ->order_by('d.id', 'ASC')
            ->get()
            ->result();
        return $header;
    }

    public function getStockOpnameList()
    {
        if (!$this->_tableExistsDirect('stock_opname')) {
            return [];
        }
        return $this->db->select('so.id_so, so.kode, so.tanggal_mulai, so.id_gudang, g.nama_gudang')
            ->from('stock_opname so')
            ->join('gudang g', 'g.id_gudang = so.id_gudang', 'left')
            ->where('so.status !=', 9)
            ->order_by('so.id_so', 'DESC')
            ->limit(50)
            ->get()
            ->result();
    }

    public function getStockOpnameItems($idSo)
    {
        if (!$this->_tableExistsDirect('stock_opname') || !$this->_tableExistsDirect('stock_opname_detail')) {
            return null;
        }
        $so = $this->db->where('id_so', (int) $idSo)->get('stock_opname')->row();
        if (!$so) {
            return null;
        }
        $items = $this->db->select('sod.*, b.kode_barang, b.nama_barang, COALESCE(NULLIF(b.avg_cost_idr, 0), NULLIF(b.harga_beli_terakhir, 0), 0) AS est_cost')
            ->from('stock_opname_detail sod')
            ->join('barang b', 'b.id_barang = sod.id_barang', 'left')
            ->where('sod.id_so', (int) $idSo)
            ->get()
            ->result();
        return ['so' => $so, 'items' => $items];
    }

    public function getItemLayerPosition($idBarang, $idGudang)
    {
        $row = $this->db->select('COALESCE(SUM(qty_sisa), 0) AS qty_sisa, COALESCE(SUM(qty_sisa * total_unit_cost_idr), 0) AS total_val')
            ->from('acc_stok_layer')
            ->where('id_barang', (int) $idBarang)
            ->where('id_gudang', (int) $idGudang)
            ->where('qty_sisa >', 0)
            ->get()
            ->row();
        $qty = $row ? round((float) $row->qty_sisa, 4) : 0.0;
        $val = $row ? round((float) $row->total_val, 2) : 0.0;

        $brg = $this->db->select('avg_cost_idr, harga_beli_terakhir')->where('id_barang', (int) $idBarang)->get('barang')->row();
        $fallbackCost = $brg ? (float) ($brg->avg_cost_idr > 0 ? $brg->avg_cost_idr : $brg->harga_beli_terakhir) : 0.0;

        return [
            'qty_sistem'    => $qty,
            'total_nilai'   => $val,
            'unit_cost_idr' => $qty > 0 ? round($val / $qty, 4) : round($fallbackCost, 4),
        ];
    }
}
