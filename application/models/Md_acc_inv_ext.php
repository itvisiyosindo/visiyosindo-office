<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_inv_ext
 * Extended Accurate Online Inventory Module synced directly with Office VYM tables
 * (`barang`, `kategori_barang`, `satuan_barang`, `gudang`, `acc_stok_layer`):
 * - Barang & Jasa CRUD (Persediaan / Non-Persediaan / Jasa / Grup + Stok Min + Harga Jual + COA)
 * - Kategori Barang, Satuan Barang, Gudang CRUD
 * - Barang per Gudang & Daftar Stok Minimum (Reorder Alert)
 * - Permintaan Barang Antar Gudang
 * - Perintah & Hasil Stok Opname 2-Tahap (+ Posting Selisih ke Penyesuaian Stok)
 */
class Md_acc_inv_ext extends CI_Model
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

    private function _colExists($t, $c)
    {
        if (!$this->_tableExists($t)) return false;
        $q = @$this->db->query("SHOW COLUMNS FROM `{$t}` LIKE " . $this->db->escape($c));
        return ($q && $q->num_rows() > 0);
    }

    private function _ensureColumns($t, array $defs)
    {
        if (!$this->_tableExists($t)) return;
        foreach ($defs as $col => $def) {
            if (!$this->_colExists($t, $col)) {
                @$this->db->query("ALTER TABLE `{$t}` ADD COLUMN `{$col}` {$def}");
            }
        }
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

        $this->_ensureColumns('barang', [
            'tipe_barang'        => "VARCHAR(25) NOT NULL DEFAULT 'PERSEDIAAN'",
            'stok_minimum'       => 'DECIMAL(14,2) NOT NULL DEFAULT 0.00',
            'harga_jual_default' => 'DECIMAL(18,2) NOT NULL DEFAULT 0.00',
        ]);

        // 1. Permintaan Barang Antar Gudang/Divisi
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_permintaan_barang` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_permintaan` VARCHAR(50) NOT NULL,
            `tgl_permintaan` DATE NOT NULL,
            `id_gudang_asal` INT(11) NULL,
            `id_gudang_tujuan` INT(11) NULL,
            `pemohon` VARCHAR(120) NULL,
            `status` VARCHAR(25) NOT NULL DEFAULT 'OPEN',
            `keterangan` VARCHAR(255) NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_permintaan_barang_detail` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_permintaan` INT(11) NOT NULL,
            `id_barang` INT(11) NOT NULL,
            `qty` DECIMAL(14,4) NOT NULL DEFAULT 1.0000,
            `keterangan` VARCHAR(200) NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_pbd_hdr` (`id_permintaan`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 2. Perintah & Hasil Stok Opname (2-Tahap Accurate)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_perintah_opname` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_opname` VARCHAR(50) NOT NULL,
            `tgl_perintah` DATE NOT NULL,
            `tgl_hitung` DATE NULL,
            `id_gudang` INT(11) NOT NULL,
            `penanggung_jawab` VARCHAR(120) NULL,
            `status` VARCHAR(25) NOT NULL DEFAULT 'PERINTAH',
            `id_adjustment` INT(11) NULL,
            `catatan` VARCHAR(255) NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_perintah_opname_detail` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_opname` INT(11) NOT NULL,
            `id_barang` INT(11) NOT NULL,
            `qty_sistem` DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
            `qty_fisik` DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
            `qty_selisih` DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
            `unit_cost_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `catatan` VARCHAR(200) NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_opd_hdr` (`id_opname`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $db->db_debug        = $orig;
        self::$tablesChecked = true;
        return true;
    }

    /* ==================== MASTER BARANG, KATEGORI, SATUAN, GUDANG ==================== */

    public function getBarangMaster($keyword = '')
    {
        if (!$this->_tableExists('barang')) return [];
        $hasLayer = $this->_tableExists('acc_stok_layer');
        $qtySub   = $hasLayer ? "(SELECT COALESCE(SUM(l.qty_sisa),0) FROM acc_stok_layer l WHERE l.id_barang = b.id_barang)" : "0";
        $this->db->select("b.id_barang, b.kode_barang, b.nama_barang, b.id_kategori, b.id_satuan_barang, b.tipe_barang, b.stok_minimum, b.harga_beli_terakhir, b.avg_cost_idr, b.harga_jual_default, kb.nama_kategori, sb.nama_satuan, {$qtySub} AS qty_stok", false)
            ->from('barang b')
            ->join('kategori_barang kb', 'kb.id_kategori = b.id_kategori', 'left')
            ->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'left')
            ->where('b.status', 1);
        if ($keyword !== '') {
            $this->db->group_start()->like('b.kode_barang', $keyword)->or_like('b.nama_barang', $keyword)->group_end();
        }
        return $this->db->order_by('b.nama_barang', 'ASC')->limit(350)->get()->result();
    }

    public static function buildAutoKodeBarang($timestamp = null)
    {
        $ts = ($timestamp !== null && (int) $timestamp > 0) ? (int) $timestamp : time();
        return $ts . 'VYM';
    }

    public function saveBarang(array $d)
    {
        if (!$this->_tableExists('barang')) return ['ok' => false, 'error' => 'Tabel barang tidak ditemukan.'];
        $id   = (int) ($d['id_barang'] ?? 0);
        $kode = trim((string) ($d['kode_barang'] ?? ''));
        $nama = trim((string) ($d['nama_barang'] ?? ''));
        if ($nama === '') return ['ok' => false, 'error' => 'Nama Barang/Jasa wajib diisi.'];

        if ($kode === '' && $id > 0) {
            $old = $this->db->select('kode_barang')->where('id_barang', $id)->get('barang')->row();
            if ($old && trim((string) ($old->kode_barang ?? '')) !== '') {
                $kode = trim((string) $old->kode_barang);
            }
        }
        if ($kode === '') {
            $ts = time();
            do {
                $kode = self::buildAutoKodeBarang($ts++);
                $exists = $this->db->where('kode_barang', $kode)->count_all_results('barang') > 0;
            } while ($exists);
        } else {
            $this->db->where('kode_barang', $kode)->where('status', 1);
            if ($id > 0) $this->db->where('id_barang !=', $id);
            if ($this->db->count_all_results('barang') > 0) {
                return ['ok' => false, 'error' => 'Kode barang "' . $kode . '" sudah digunakan.'];
            }
        }

        $payload = [
            'kode_barang'         => $kode,
            'nama_barang'         => $nama,
            'id_kategori'         => !empty($d['id_kategori']) ? (int) $d['id_kategori'] : null,
            'id_satuan_barang'    => !empty($d['id_satuan_barang']) ? (int) $d['id_satuan_barang'] : null,
            'tipe_barang'         => in_array(strtoupper((string) ($d['tipe_barang'] ?? '')), ['PERSEDIAAN', 'NON_PERSEDIAAN', 'JASA', 'GRUP'], true) ? strtoupper((string) $d['tipe_barang']) : 'PERSEDIAAN',
            'stok_minimum'        => round(max(0, (float) ($d['stok_minimum'] ?? 0)), 2),
            'harga_beli_terakhir' => round(max(0, (float) ($d['harga_beli_terakhir'] ?? 0)), 2),
            'avg_cost_idr'        => round(max(0, (float) ($d['avg_cost_idr'] ?? 0)), 2),
            'harga_jual_default'  => round(max(0, (float) ($d['harga_jual_default'] ?? 0)), 2),
            'status'              => 1,
        ];
        if ($id > 0) {
            $this->db->where('id_barang', $id)->update('barang', $payload);
            return ['ok' => true, 'id' => $id, 'kode_barang' => $kode];
        }
        $this->db->insert('barang', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id(), 'kode_barang' => $kode];
    }

    public function getKategoriList()
    {
        return $this->_tableExists('kategori_barang') ? $this->db->where('status', 1)->order_by('nama_kategori', 'ASC')->get('kategori_barang')->result() : [];
    }

    public function saveKategori(array $d)
    {
        $id = (int) ($d['id_kategori'] ?? 0);
        $nm = trim((string) ($d['nama_kategori'] ?? ''));
        if ($nm === '') return ['ok' => false, 'error' => 'Nama kategori wajib diisi.'];
        if ($id > 0) { $this->db->where('id_kategori', $id)->update('kategori_barang', ['nama_kategori' => $nm]); return ['ok' => true, 'id' => $id]; }
        $this->db->insert('kategori_barang', ['nama_kategori' => $nm, 'status' => 1]);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function getSatuanList()
    {
        return $this->_tableExists('satuan_barang') ? $this->db->where('status', 1)->order_by('nama_satuan', 'ASC')->get('satuan_barang')->result() : [];
    }

    public function saveSatuan(array $d)
    {
        $id = (int) ($d['id_satuan'] ?? 0);
        $nm = trim((string) ($d['nama_satuan'] ?? ''));
        if ($nm === '') return ['ok' => false, 'error' => 'Nama satuan wajib diisi.'];
        if ($id > 0) { $this->db->where('id_satuan', $id)->update('satuan_barang', ['nama_satuan' => $nm]); return ['ok' => true, 'id' => $id]; }
        $this->db->insert('satuan_barang', ['nama_satuan' => $nm, 'status' => 1]);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function getGudangList()
    {
        return $this->_tableExists('gudang') ? $this->db->where('status', 1)->order_by('nama_gudang', 'ASC')->get('gudang')->result() : [];
    }

    public function saveGudang(array $d)
    {
        $id = (int) ($d['id_gudang'] ?? 0);
        $nm = trim((string) ($d['nama_gudang'] ?? ''));
        if ($nm === '') return ['ok' => false, 'error' => 'Nama gudang wajib diisi.'];
        $dup = $this->db->query('SELECT COUNT(*) AS cnt FROM gudang WHERE status = 1 AND LOWER(TRIM(nama_gudang)) = ? AND id_gudang != ?', [strtolower($nm), $id])->row();
        if (!empty($dup) && (int) $dup->cnt > 0) return ['ok' => false, 'error' => 'Nama gudang sudah terdaftar.'];
        $payload = ['nama_gudang' => $nm, 'lokasi' => trim((string) ($d['lokasi'] ?? '')), 'jenis' => trim((string) ($d['jenis'] ?? 'Gudang')), 'status' => 1];
        if ($id > 0) { $this->db->where('id_gudang', $id)->update('gudang', $payload); return ['ok' => true, 'id' => $id]; }
        $this->db->insert('gudang', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function getBarangPerGudang($idGudang = 0)
    {
        if (!$this->_tableExists('acc_stok_layer')) return [];
        $this->db->select('g.id_gudang, g.nama_gudang, b.id_barang, b.kode_barang, b.nama_barang, sb.nama_satuan, SUM(l.qty_sisa) AS qty_sisa, SUM(l.qty_sisa * l.total_unit_cost_idr) AS nilai_idr', false)
            ->from('acc_stok_layer l')
            ->join('barang b', 'b.id_barang = l.id_barang', 'inner')
            ->join('gudang g', 'g.id_gudang = l.id_gudang', 'left')
            ->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'left')
            ->where('l.qty_sisa >', 0)
            ->group_by('g.id_gudang, g.nama_gudang, b.id_barang, b.kode_barang, b.nama_barang, sb.nama_satuan');
        if ((int) $idGudang > 0) $this->db->where('l.id_gudang', (int) $idGudang);
        return $this->db->order_by('g.nama_gudang', 'ASC')->order_by('b.nama_barang', 'ASC')->limit(400)->get()->result();
    }

    public function getStokMinimumAlert()
    {
        $all = $this->getBarangMaster('');
        $alerts = [];
        foreach ($all as $b) {
            if (strtoupper((string) ($b->tipe_barang ?? 'PERSEDIAAN')) !== 'PERSEDIAAN') continue;
            $min = (float) ($b->stok_minimum ?? 0);
            $cur = (float) ($b->qty_stok ?? 0);
            if ($min > 0 && $cur <= $min) {
                $b->kekurangan = round($min - $cur, 2);
                $alerts[] = $b;
            }
        }
        return $alerts;
    }

    /* ==================== PERMINTAAN BARANG ANTAR GUDANG ==================== */

    public function getPermintaanBarangList()
    {
        if (!$this->_tableExists('acc_permintaan_barang')) return [];
        return $this->db->select('pb.*, ga.nama_gudang AS gudang_asal, gt.nama_gudang AS gudang_tujuan, COUNT(d.id) AS jml_item', false)
            ->from('acc_permintaan_barang pb')
            ->join('gudang ga', 'ga.id_gudang = pb.id_gudang_asal', 'left')
            ->join('gudang gt', 'gt.id_gudang = pb.id_gudang_tujuan', 'left')
            ->join('acc_permintaan_barang_detail d', 'd.id_permintaan = pb.id', 'left')
            ->group_by('pb.id')->order_by('pb.id', 'DESC')->limit(150)->get()->result();
    }

    public function savePermintaanBarang(array $h, array $items, $userId, $accEngine)
    {
        $tgl = !empty($h['tgl_permintaan']) ? $h['tgl_permintaan'] : date('Y-m-d');
        $clean = [];
        foreach ($items as $it) {
            $bid = (int) ($it['id_barang'] ?? 0);
            $qty = max(0, (float) ($it['qty'] ?? 0));
            if ($bid <= 0 || $qty <= 0) continue;
            $clean[] = ['id_barang' => $bid, 'qty' => $qty, 'keterangan' => trim((string) ($it['keterangan'] ?? '')) ?: null];
        }
        if (empty($clean)) return ['ok' => false, 'error' => 'Minimal 1 barang diminta wajib diisi.'];
        $no = $accEngine->generateNoDokumen('REQ_BRG', 'MR/VYM', $tgl);

        $this->db->trans_begin();
        $this->db->insert('acc_permintaan_barang', [
            'no_permintaan'    => $no,
            'tgl_permintaan'   => $tgl,
            'id_gudang_asal'   => !empty($h['id_gudang_asal']) ? (int) $h['id_gudang_asal'] : null,
            'id_gudang_tujuan' => !empty($h['id_gudang_tujuan']) ? (int) $h['id_gudang_tujuan'] : null,
            'pemohon'          => trim((string) ($h['pemohon'] ?? '')) ?: 'Gudang',
            'status'           => 'OPEN',
            'keterangan'       => trim((string) ($h['keterangan'] ?? '')) ?: null,
            'created_by'       => (int) $userId,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insert_id();
        foreach ($clean as &$c) $c['id_permintaan'] = $id;
        unset($c);
        $this->db->insert_batch('acc_permintaan_barang_detail', $clean);
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Gagal menyimpan permintaan barang.']; }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $id, 'no_permintaan' => $no];
    }

    /* ==================== PERINTAH & HASIL STOK OPNAME 2-TAHAP ==================== */

    public function getPerintahOpnameList()
    {
        if (!$this->_tableExists('acc_perintah_opname')) return [];
        return $this->db->select('po.*, g.nama_gudang, COUNT(d.id) AS jml_item, COALESCE(SUM(ABS(d.qty_selisih)), 0) AS tot_selisih_qty', false)
            ->from('acc_perintah_opname po')
            ->join('gudang g', 'g.id_gudang = po.id_gudang', 'left')
            ->join('acc_perintah_opname_detail d', 'd.id_opname = po.id', 'left')
            ->group_by('po.id')->order_by('po.id', 'DESC')->limit(150)->get()->result();
    }

    public function getPerintahOpnameDetail($id)
    {
        $h = $this->db->select('po.*, g.nama_gudang')
            ->from('acc_perintah_opname po')
            ->join('gudang g', 'g.id_gudang = po.id_gudang', 'left')
            ->where('po.id', (int) $id)->get()->row();
        if (!$h) return null;
        $h->items = $this->db->select('d.*, b.kode_barang, b.nama_barang')
            ->from('acc_perintah_opname_detail d')
            ->join('barang b', 'b.id_barang = d.id_barang', 'left')
            ->where('d.id_opname', (int) $id)->get()->result();
        return $h;
    }

    public function createPerintahOpname(array $h, $userId, $accEngine)
    {
        $idGdg = (int) ($h['id_gudang'] ?? 0);
        if ($idGdg <= 0) return ['ok' => false, 'error' => 'Gudang opname wajib dipilih.'];
        $tgl = !empty($h['tgl_perintah']) ? $h['tgl_perintah'] : date('Y-m-d');
        $no  = $accEngine->generateNoDokumen('OPNAME_CMD', 'SO-CMD/VYM', $tgl);

        // Snapshot current items in warehouse (from acc_stok_layer or fallback top active barang)
        $snap = $this->getBarangPerGudang($idGdg);
        $this->db->trans_begin();
        $this->db->insert('acc_perintah_opname', [
            'no_opname'        => $no,
            'tgl_perintah'     => $tgl,
            'id_gudang'        => $idGdg,
            'penanggung_jawab' => trim((string) ($h['penanggung_jawab'] ?? '')) ?: 'Tim Gudang',
            'status'           => 'PERINTAH',
            'catatan'          => trim((string) ($h['catatan'] ?? '')) ?: null,
            'created_by'       => (int) $userId,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
        $idOp = (int) $this->db->insert_id();
        $det = [];
        foreach ($snap as $s) {
            $q = round((float) $s->qty_sisa, 4);
            $uc = $q > 0 ? round((float) $s->nilai_idr / $q, 2) : 0.0;
            $det[] = ['id_opname' => $idOp, 'id_barang' => (int) $s->id_barang, 'qty_sistem' => $q, 'qty_fisik' => $q, 'qty_selisih' => 0, 'unit_cost_idr' => $uc];
        }
        if (empty($det)) {
            $brgs = $this->db->select('id_barang, avg_cost_idr, harga_beli_terakhir')->where('status', 1)->limit(30)->get('barang')->result();
            foreach ($brgs as $b) {
                $det[] = ['id_opname' => $idOp, 'id_barang' => (int) $b->id_barang, 'qty_sistem' => 0, 'qty_fisik' => 0, 'qty_selisih' => 0, 'unit_cost_idr' => (float) ($b->avg_cost_idr ?: $b->harga_beli_terakhir ?: 0)];
            }
        }
        if (!empty($det)) $this->db->insert_batch('acc_perintah_opname_detail', $det);
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Gagal membuat perintah opname.']; }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idOp, 'no_opname' => $no];
    }

    public function saveHasilOpname($idOpname, array $fisikMap, $postAdjust, $userId, $invVal, $accEngine)
    {
        $op = $this->getPerintahOpnameDetail((int) $idOpname);
        if (!$op) return ['ok' => false, 'error' => 'Perintah opname tidak ditemukan.'];
        if ($op->status === 'POSTED') return ['ok' => false, 'error' => 'Hasil opname sudah diposting ke penyesuaian stok.'];

        $adjLines = [];
        foreach ($op->items as $it) {
            $fisik = isset($fisikMap[(int) $it->id]) ? round(max(0, (float) $fisikMap[(int) $it->id]), 4) : (float) $it->qty_fisik;
            $sel   = round($fisik - (float) $it->qty_sistem, 4);
            $this->db->where('id', (int) $it->id)->update('acc_perintah_opname_detail', ['qty_fisik' => $fisik, 'qty_selisih' => $sel]);
            if (abs($sel) > 0.0001) {
                $adjLines[] = [
                    'id_barang'     => (int) $it->id_barang,
                    'qty_sistem'    => (float) $it->qty_sistem,
                    'qty_fisik'     => $fisik,
                    'unit_cost_idr' => (float) $it->unit_cost_idr,
                    'keterangan'    => 'Selisih Opname ' . $op->no_opname,
                ];
            }
        }

        $newStatus = 'DIHITUNG';
        $idAdj     = null;
        if ($postAdjust && !empty($adjLines)) {
            $resAdj = $invVal->postStockAdjustment([
                'tgl_adjustment'  => date('Y-m-d'),
                'id_gudang'       => (int) $op->id_gudang,
                'tipe_adjustment' => 'OPNAME',
                'id_coa_lawan'    => $accEngine->getDefaultCoaId('coa_selisih_stok'),
                'keterangan'      => 'Posting Hasil Stok Opname ' . $op->no_opname,
                'created_by'      => (int) $userId,
            ], $adjLines);
            if (empty($resAdj['ok'])) return $resAdj;
            $newStatus = 'POSTED';
            $idAdj     = (int) ($resAdj['id'] ?? 0) ?: null;
        }
        $this->db->where('id', (int) $idOpname)->update('acc_perintah_opname', [
            'tgl_hitung'    => date('Y-m-d'),
            'status'        => $newStatus,
            'id_adjustment' => $idAdj,
        ]);
        return ['ok' => true, 'status' => $newStatus, 'selisih_count' => count($adjLines)];
    }
}
