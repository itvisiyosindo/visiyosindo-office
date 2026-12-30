<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_sales_cycle
 * Full Accurate Online Sales Cycle synced directly with Office VYM tables
 * (`customer`, `barang`, `po_masuk`, `pengeluaran_barang`, `invoice`, `sph`):
 * - Master Pelanggan + Kategori & Limit Kredit
 * - Daftar Harga Jual & Diskon (Price List per Kategori)
 * - Penawaran Penjualan (SQ)
 * - Pesanan Penjualan (SO - Sync po_masuk)
 * - Pengiriman Pesanan (DO/SJ - Sync pengeluaran_barang + Jurnal Barang Terkirim)
 * - Tukar Faktur (Invoice Exchange)
 * - Komisi Penjual (Sales Commission + Auto-Jurnal)
 * - Klaim Pelanggan (Customer Claim)
 */
class Md_acc_sales_cycle extends CI_Model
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
        log_message('error', 'Md_acc_sales_cycle DDL: ' . $this->lastSchemaError);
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

        // Extend Office customer & barang safely
        $this->_ensureColumns('customer', [
            'kategori_pelanggan' => "VARCHAR(60) NULL DEFAULT 'UMUM'",
            'kategori_harga'     => "VARCHAR(60) NULL DEFAULT 'REGULER'",
            'limit_piutang'      => 'DECIMAL(18,2) NOT NULL DEFAULT 0.00',
            'termin_hari'        => 'INT(11) NOT NULL DEFAULT 30',
            'npwp_16'            => 'VARCHAR(30) NULL',
            'nitku_22'           => 'VARCHAR(30) NULL',
            'alamat_pajak'       => 'VARCHAR(255) NULL',
        ]);
        $this->_ensureColumns('barang', [
            'harga_jual_default' => 'DECIMAL(18,2) NOT NULL DEFAULT 0.00',
            'stok_minimum'       => 'DECIMAL(14,2) NOT NULL DEFAULT 0.00',
            'tipe_barang'        => "VARCHAR(25) NOT NULL DEFAULT 'PERSEDIAAN'",
        ]);

        // 1. Penyesuaian Harga Jual / Price List
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_harga_jual` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `kode_daftar` VARCHAR(40) NOT NULL,
            `nama_daftar` VARCHAR(140) NOT NULL,
            `kategori_harga` VARCHAR(60) NOT NULL DEFAULT 'REGULER',
            `tgl_berlaku` DATE NOT NULL,
            `tgl_berakhir` DATE NULL,
            `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
            `diskon_default_pct` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `catatan` VARCHAR(255) NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_harga_jual_detail` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_harga_jual` INT(11) NOT NULL,
            `id_barang` INT(11) NOT NULL DEFAULT 0,
            `merk` VARCHAR(120) NULL DEFAULT NULL,
            `nama_produk` VARCHAR(255) NULL DEFAULT NULL,
            `kalkulator_id` INT(11) NULL DEFAULT NULL,
            `harga_jual` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `diskon_pct` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            `min_qty` DECIMAL(14,2) NOT NULL DEFAULT 1.00,
            PRIMARY KEY (`id`),
            KEY `idx_acc_hj_item` (`id_harga_jual`, `id_barang`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // Non-destructive integration columns for Daftar Harga Jual <-> Kalkulator Pricelist Office
        $this->_ensureColumns('acc_harga_jual_detail', [
            'merk'          => 'VARCHAR(120) NULL DEFAULT NULL AFTER `id_barang`',
            'nama_produk'   => 'VARCHAR(255) NULL DEFAULT NULL AFTER `merk`',
            'kalkulator_id' => 'INT(11) NULL DEFAULT NULL AFTER `nama_produk`',
        ]);
        if ($this->_tableExists('kalkulator_pricelist')) {
            $this->_ensureColumns('kalkulator_pricelist', [
                'id_barang'                => 'INT(11) NULL DEFAULT NULL',
                'id_acc_harga_jual'        => 'INT(11) NULL DEFAULT NULL',
                'id_acc_harga_jual_detail' => 'INT(11) NULL DEFAULT NULL',
            ]);
        }

        // 2. Penawaran Penjualan (SQ)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_penawaran_jual` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_penawaran` VARCHAR(50) NOT NULL,
            `tgl_penawaran` DATE NOT NULL,
            `tgl_berlaku` DATE NULL,
            `id_customer` INT(11) NOT NULL,
            `nama_customer` VARCHAR(180) NULL,
            `id_marketing` INT(11) NULL,
            `id_divisi` INT(11) NULL,
            `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
            `kurs` DECIMAL(18,4) NOT NULL DEFAULT 1.0000,
            `subtotal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `diskon_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `ppn_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `grand_total_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `status` VARCHAR(25) NOT NULL DEFAULT 'TERKIRIM',
            `catatan` TEXT NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_sq_tgl` (`tgl_penawaran`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_penawaran_jual_detail` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_penawaran` INT(11) NOT NULL,
            `id_barang` INT(11) NULL,
            `nama_item` VARCHAR(200) NOT NULL,
            `qty` DECIMAL(14,4) NOT NULL DEFAULT 1.0000,
            `satuan` VARCHAR(30) NULL,
            `harga_satuan` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `diskon_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `subtotal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            PRIMARY KEY (`id`),
            KEY `idx_acc_sqd_hdr` (`id_penawaran`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 3. Tracking Jurnal Pengiriman Pesanan (DO -> Barang Terkirim)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_do_jurnal` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_pengeluaran_barang` INT(11) NOT NULL,
            `no_pengiriman` VARCHAR(60) NULL,
            `tgl_jurnal` DATE NOT NULL,
            `total_hpp_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `id_jurnal` INT(11) NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'POSTED',
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_acc_do_pb` (`id_pengeluaran_barang`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 4. Tukar Faktur (Invoice Exchange)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_tukar_faktur` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_tukar_faktur` VARCHAR(50) NOT NULL,
            `tgl_tukar` DATE NOT NULL,
            `tgl_jatuh_tempo` DATE NULL,
            `id_customer` INT(11) NOT NULL,
            `nama_customer` VARCHAR(180) NULL,
            `penerima_dokumen` VARCHAR(120) NULL,
            `jumlah_faktur` INT(11) NOT NULL DEFAULT 0,
            `total_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `status` VARCHAR(25) NOT NULL DEFAULT 'DISERAHKAN',
            `catatan` VARCHAR(255) NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_tf_tgl` (`tgl_tukar`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_tukar_faktur_detail` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_tukar_faktur` INT(11) NOT NULL,
            `id_invoice` INT(11) NOT NULL,
            `no_invoice` VARCHAR(80) NULL,
            `nominal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            PRIMARY KEY (`id`),
            KEY `idx_acc_tfd_hdr` (`id_tukar_faktur`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 5. Komisi Penjual
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_komisi_hitung` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_dokumen` VARCHAR(50) NOT NULL,
            `periode_dari` DATE NOT NULL,
            `periode_sampai` DATE NOT NULL,
            `id_sales` INT(11) NOT NULL,
            `nama_sales` VARCHAR(140) NULL,
            `dasar_komisi` VARCHAR(20) NOT NULL DEFAULT 'OMSET',
            `nilai_dasar_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `persen_komisi` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            `nilai_komisi_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `status` VARCHAR(20) NOT NULL DEFAULT 'POSTED',
            `id_jurnal` INT(11) NULL,
            `catatan` VARCHAR(255) NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_kom_per` (`periode_dari`, `periode_sampai`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 6. Klaim Pelanggan (Garansi / Tukar Unit)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_klaim_pelanggan` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_klaim` VARCHAR(50) NOT NULL,
            `tgl_klaim` DATE NOT NULL,
            `tipe_klaim` VARCHAR(25) NOT NULL DEFAULT 'TERIMA_KLAIM',
            `id_customer` INT(11) NOT NULL,
            `nama_customer` VARCHAR(180) NULL,
            `id_barang` INT(11) NULL,
            `nama_barang` VARCHAR(200) NOT NULL,
            `no_seri` VARCHAR(80) NULL,
            `qty` DECIMAL(14,2) NOT NULL DEFAULT 1.00,
            `no_invoice_ref` VARCHAR(60) NULL,
            `keluhan` VARCHAR(255) NULL,
            `tindakan` VARCHAR(255) NULL,
            `status` VARCHAR(25) NOT NULL DEFAULT 'DITERIMA',
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_klp_tgl` (`tgl_klaim`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $db->db_debug        = $orig;
        self::$tablesChecked = true;
        return true;
    }

    /* ==================== PELANGGAN & LIMIT KREDIT (SYNC OFFICE `customer`) ==================== */

    public function getCustomerListWithAr($keyword = '')
    {
        if (!$this->_tableExists('customer')) return [];
        $hasInv = $this->_tableExists('invoice') && $this->_colExists('invoice', 'sisa_piutang_dec');
        $arSub  = $hasInv
            ? "(SELECT COALESCE(SUM(i.sisa_piutang_dec),0) FROM invoice i WHERE i.id_customer = c.id_customer AND i.status = 1 AND i.status_posting = 'POSTED' AND i.status_bayar != 'PAID')"
            : "0";
        $this->db->select("c.id_customer, c.nama_customer, c.alamat_customer, c.contact, c.npwp_16, c.nitku_22, c.termin_hari, c.kategori_pelanggan, c.kategori_harga, c.limit_piutang, {$arSub} AS saldo_piutang_idr", false)
            ->from('customer c')
            ->where('c.status', 1);
        if ($keyword !== '') {
            $this->db->group_start()
                ->like('c.nama_customer', $keyword)
                ->or_like('c.npwp_16', $keyword)
                ->or_like('c.kategori_pelanggan', $keyword)
                ->group_end();
        }
        $rows = $this->db->order_by('c.nama_customer', 'ASC')->limit(300)->get()->result();
        foreach ($rows as $r) {
            $lim = (float) ($r->limit_piutang ?? 0);
            $ar  = (float) ($r->saldo_piutang_idr ?? 0);
            $r->is_over_limit = ($lim > 0 && $ar > $lim);
        }
        return $rows;
    }

    public function saveCustomer(array $d)
    {
        if (!$this->_tableExists('customer')) return ['ok' => false, 'error' => 'Tabel customer tidak ditemukan.'];
        $id   = (int) ($d['id_customer'] ?? 0);
        $nama = trim((string) ($d['nama_customer'] ?? ''));
        if ($nama === '') return ['ok' => false, 'error' => 'Nama pelanggan wajib diisi.'];
        $payload = [
            'nama_customer'      => $nama,
            'alamat_customer'    => trim((string) ($d['alamat_customer'] ?? '')),
            'contact'            => trim((string) ($d['contact'] ?? '')),
            'kategori_pelanggan' => trim((string) ($d['kategori_pelanggan'] ?? '')) ?: 'UMUM',
            'kategori_harga'     => trim((string) ($d['kategori_harga'] ?? '')) ?: 'REGULER',
            'limit_piutang'      => round(max(0, (float) ($d['limit_piutang'] ?? 0)), 2),
            'termin_hari'        => max(0, (int) ($d['termin_hari'] ?? 30)),
            'npwp_16'            => trim((string) ($d['npwp_16'] ?? '')) ?: null,
            'nitku_22'           => trim((string) ($d['nitku_22'] ?? '')) ?: null,
            'status'             => 1,
        ];
        if ($id > 0) {
            $this->db->where('id_customer', $id)->update('customer', $payload);
            return ['ok' => true, 'id' => $id];
        }
        $this->db->insert('customer', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    /* ==================== DAFTAR HARGA JUAL / PRICE LIST <-> KALKULATOR PRICELIST ==================== */

    /**
     * Map Daftar Harga Jual kategori_harga to Kalkulator Pricelist `jenis` (1=SWASTA, 2=PEMERINTAH/GOV, 0=none).
     */
    public static function resolveKalkulatorJenis($kategoriHarga)
    {
        $k = strtoupper(trim((string) $kategoriHarga));
        if (in_array($k, ['SWASTA', 'RS_SWASTA', 'REGULER'], true)) {
            return 1;
        }
        if (in_array($k, ['PEMERINTAH', 'GOVERNMENT', 'GOV', 'E-KATALOG', 'EKATALOG', 'RS_PEMERINTAH'], true)) {
            return 2;
        }
        return 0;
    }

    public function getHargaJualList()
    {
        if (!$this->_tableExists('acc_harga_jual')) return [];
        $rows = $this->db->select('h.*, COUNT(d.id) AS jml_item', false)
            ->from('acc_harga_jual h')
            ->join('acc_harga_jual_detail d', 'd.id_harga_jual = h.id', 'left')
            ->group_by('h.id')
            ->order_by('h.id', 'DESC')
            ->get()->result();
        foreach ($rows as $r) {
            $j = self::resolveKalkulatorJenis($r->kategori_harga ?? '');
            $r->kalkulator_sync = $j === 1 ? 'SWASTA' : ($j === 2 ? 'PEMERINTAH' : '');
        }
        return $rows;
    }

    public function getHargaJualDetail($id)
    {
        $h = $this->db->where('id', (int) $id)->get('acc_harga_jual')->row();
        if (!$h) return null;
        $h->items = $this->db->select('d.*, b.kode_barang, b.nama_barang, b.avg_cost_idr')
            ->from('acc_harga_jual_detail d')
            ->join('barang b', 'b.id_barang = d.id_barang', 'left')
            ->where('d.id_harga_jual', (int) $id)
            ->order_by('d.id', 'ASC')
            ->get()->result();
        return $h;
    }

    public function saveHargaJual(array $h, array $items, $userId)
    {
        $id   = (int) ($h['id'] ?? 0);
        $nama = trim((string) ($h['nama_daftar'] ?? ''));
        if ($nama === '') return ['ok' => false, 'error' => 'Nama penyesuaian harga jual wajib diisi.'];
        $kode = strtoupper(trim((string) ($h['kode_daftar'] ?? ''))) ?: ('PRC-' . date('Ymd-His'));
        $kat  = strtoupper(trim((string) ($h['kategori_harga'] ?? 'REGULER')));
        $payload = [
            'kode_daftar'        => $kode,
            'nama_daftar'        => $nama,
            'kategori_harga'     => $kat,
            'tgl_berlaku'        => !empty($h['tgl_berlaku']) ? $h['tgl_berlaku'] : date('Y-m-d'),
            'tgl_berakhir'       => !empty($h['tgl_berakhir']) ? $h['tgl_berakhir'] : null,
            'currency_code'      => strtoupper(trim((string) ($h['currency_code'] ?? 'IDR'))) ?: 'IDR',
            'diskon_default_pct' => round(max(0, min(100, (float) ($h['diskon_default_pct'] ?? 0))), 2),
            'catatan'            => trim((string) ($h['catatan'] ?? '')) ?: null,
            'is_active'          => 1,
        ];

        $hasDetMeta = $this->_colExists('acc_harga_jual_detail', 'nama_produk');
        $hasKalk    = $this->_tableExists('kalkulator_pricelist');
        $kalkJenis  = self::resolveKalkulatorJenis($kat);
        $hasKalkRef = $hasKalk && $this->_colExists('kalkulator_pricelist', 'id_acc_harga_jual');

        $this->db->trans_begin();
        if ($id > 0) {
            $this->db->where('id', $id)->update('acc_harga_jual', $payload);
            $this->db->where('id_harga_jual', $id)->delete('acc_harga_jual_detail');
        } else {
            $payload['created_by'] = (int) $userId;
            $payload['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('acc_harga_jual', $payload);
            $id = (int) $this->db->insert_id();
        }

        $syncedKalk = 0;
        $now = date('Y-m-d H:i:s');
        foreach ($items as $it) {
            $bid    = (int) ($it['id_barang'] ?? 0);
            $merk   = trim((string) ($it['merk'] ?? ''));
            $nmProd = trim((string) ($it['nama_produk'] ?? ''));
            $hrg    = round(max(0, (float) ($it['harga_jual'] ?? 0)), 2);
            $kalkId = !empty($it['kalkulator_id']) ? (int) $it['kalkulator_id'] : null;

            if ($bid <= 0 && $nmProd === '') continue;

            if ($bid > 0 && ($nmProd === '' || $merk === '')) {
                $bRow = $this->db->select('b.nama_barang, kb.nama_kategori')
                    ->from('barang b')
                    ->join('kategori_barang kb', 'kb.id_kategori = b.id_kategori', 'left')
                    ->where('b.id_barang', $bid)->get()->row();
                if ($bRow) {
                    if ($nmProd === '') $nmProd = (string) $bRow->nama_barang;
                    if ($merk === '') $merk = (string) ($bRow->nama_kategori ?: 'UMUM');
                }
            }

            $detRow = [
                'id_harga_jual' => $id,
                'id_barang'     => $bid,
                'harga_jual'    => $hrg,
                'diskon_pct'    => round(max(0, min(100, (float) ($it['diskon_pct'] ?? 0))), 2),
                'min_qty'       => max(1, (float) ($it['min_qty'] ?? 1)),
            ];
            if ($hasDetMeta) {
                $detRow['merk']          = $merk ?: null;
                $detRow['nama_produk']   = $nmProd ?: null;
                $detRow['kalkulator_id'] = $kalkId;
            }
            $this->db->insert('acc_harga_jual_detail', $detRow);
            $idDet = (int) $this->db->insert_id();

            if ($bid > 0 && in_array($kat, ['REGULER', 'SWASTA'], true) && $hrg > 0) {
                $this->db->where('id_barang', $bid)->update('barang', ['harga_jual_default' => $hrg]);
            }

            // Auto-sync to Kalkulator Pricelist Office so Kalkulator & SPH use Daftar Harga Jual as single source of truth
            if ($hasKalk && $kalkJenis > 0 && $nmProd !== '' && $hrg > 0) {
                $existingKalk = null;
                if ($kalkId) {
                    $existingKalk = $this->db->where('id', $kalkId)->where('jenis', $kalkJenis)->get('kalkulator_pricelist')->row();
                }
                if (!$existingKalk && $bid > 0 && $hasKalkRef) {
                    $existingKalk = $this->db->where('id_barang', $bid)->where('jenis', $kalkJenis)->get('kalkulator_pricelist')->row();
                }
                if (!$existingKalk) {
                    $existingKalk = $this->db->where('nama', $nmProd)->where('jenis', $kalkJenis)->get('kalkulator_pricelist')->row();
                }

                $kData = [
                    'merk'  => $merk ?: 'UMUM',
                    'nama'  => $nmProd,
                    'harga' => (string) round($hrg),
                    'jenis' => $kalkJenis,
                ];
                if ($hasKalkRef) {
                    $kData['id_barang']                = $bid > 0 ? $bid : null;
                    $kData['id_acc_harga_jual']        = $id;
                    $kData['id_acc_harga_jual_detail'] = $idDet;
                }
                if ($existingKalk) {
                    $this->db->where('id', (int) $existingKalk->id)->update('kalkulator_pricelist', $kData);
                    $kalkId = (int) $existingKalk->id;
                } else {
                    $kData['created_at'] = $now;
                    $this->db->insert('kalkulator_pricelist', $kData);
                    $kalkId = (int) $this->db->insert_id();
                }
                if ($hasDetMeta && $kalkId > 0) {
                    $this->db->where('id', $idDet)->update('acc_harga_jual_detail', ['kalkulator_id' => $kalkId]);
                }
                $syncedKalk++;
            }
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan daftar harga jual.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $id, 'kalkulator_synced' => $syncedKalk];
    }

    /**
     * One-click migration/sync from existing Office `kalkulator_pricelist` (Swasta & Pemerintah)
     * into Daftar Harga Jual (`acc_harga_jual` + `acc_harga_jual_detail`) with auto-matching to `barang`.
     */
    public function syncFromKalkulatorPricelist($userId)
    {
        if (!$this->_tableExists('kalkulator_pricelist')) {
            return ['ok' => false, 'error' => 'Tabel kalkulator_pricelist tidak ditemukan.'];
        }
        $this->ensureTables();
        $hasDetMeta = $this->_colExists('acc_harga_jual_detail', 'nama_produk');
        $hasKalkRef = $this->_colExists('kalkulator_pricelist', 'id_acc_harga_jual');

        // Build barang name lookup for best-effort auto-linking
        $brgByName = [];
        if ($this->_tableExists('barang')) {
            foreach ($this->db->select('id_barang, nama_barang')->where('status', 1)->get('barang')->result() as $b) {
                $key = strtolower(preg_replace('/\s+/', ' ', trim((string) $b->nama_barang)));
                if ($key !== '' && !isset($brgByName[$key])) {
                    $brgByName[$key] = (int) $b->id_barang;
                }
            }
        }

        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $totalImported = 0;

        $this->db->trans_begin();
        foreach ([1 => ['SWASTA', 'PRC-KALK-SWASTA', 'Pricelist Kalkulator SWASTA (Sync Office)'], 2 => ['PEMERINTAH', 'PRC-KALK-GOV', 'Pricelist Kalkulator PEMERINTAH / E-Katalog (Sync Office)']] as $jenis => $meta) {
            $rows = $this->db->where('jenis', $jenis)->where('nama IS NOT NULL', null, false)->where("TRIM(nama) !=", '')->order_by('merk', 'ASC')->order_by('nama', 'ASC')->get('kalkulator_pricelist')->result();
            if (empty($rows)) continue;

            $hdr = $this->db->where('kode_daftar', $meta[1])->get('acc_harga_jual')->row();
            if ($hdr) {
                $idHdr = (int) $hdr->id;
                $this->db->where('id', $idHdr)->update('acc_harga_jual', ['tgl_berlaku' => $today, 'is_active' => 1]);
                $this->db->where('id_harga_jual', $idHdr)->delete('acc_harga_jual_detail');
            } else {
                $this->db->insert('acc_harga_jual', [
                    'kode_daftar'        => $meta[1],
                    'nama_daftar'        => $meta[2],
                    'kategori_harga'     => $meta[0],
                    'tgl_berlaku'        => $today,
                    'currency_code'      => 'IDR',
                    'diskon_default_pct' => 0,
                    'is_active'          => 1,
                    'catatan'            => 'Sinkronisasi otomatis dari Kalkulator Pricelist Office',
                    'created_by'         => (int) $userId,
                    'created_at'         => $now,
                ]);
                $idHdr = (int) $this->db->insert_id();
            }

            foreach ($rows as $r) {
                $nm   = trim((string) $r->nama);
                $merk = trim((string) ($r->merk ?? ''));
                $hrg  = round(max(0, (float) preg_replace('/[^0-9.]/', '', (string) $r->harga)), 2);
                $kNm  = strtolower(preg_replace('/\s+/', ' ', $nm));
                $bid  = !empty($r->id_barang) ? (int) $r->id_barang : ($brgByName[$kNm] ?? 0);

                $det = [
                    'id_harga_jual' => $idHdr,
                    'id_barang'     => $bid,
                    'harga_jual'    => $hrg,
                    'diskon_pct'    => 0,
                    'min_qty'       => 1,
                ];
                if ($hasDetMeta) {
                    $det['merk']          = $merk ?: null;
                    $det['nama_produk']   = $nm;
                    $det['kalkulator_id'] = (int) $r->id;
                }
                $this->db->insert('acc_harga_jual_detail', $det);
                $idDet = (int) $this->db->insert_id();

                if ($hasKalkRef) {
                    $this->db->where('id', (int) $r->id)->update('kalkulator_pricelist', [
                        'id_barang'                => $bid > 0 ? $bid : null,
                        'id_acc_harga_jual'        => $idHdr,
                        'id_acc_harga_jual_detail' => $idDet,
                    ]);
                }
                $totalImported++;
            }
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyinkronkan data dari Kalkulator Pricelist.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'imported' => $totalImported];
    }

    /* ==================== PENAWARAN PENJUALAN (SQ + SYNC SPH CRO) ==================== */

    public function getPenawaranList($dari = '', $sampai = '')
    {
        $out = [];
        if ($this->_tableExists('acc_penawaran_jual')) {
            $this->db->select("'ACC' AS sumber, sq.id, NULL AS sph_id, sq.no_penawaran, sq.tgl_penawaran, sq.tgl_berlaku, sq.nama_customer, p.nama AS nama_sales, sq.grand_total_idr, sq.status, 0 AS is_visilab", false)
                ->from('acc_penawaran_jual sq')
                ->join('pengguna p', 'p.pengguna_id = sq.id_marketing', 'left');
            if ($dari !== '') $this->db->where('sq.tgl_penawaran >=', $dari);
            if ($sampai !== '') $this->db->where('sq.tgl_penawaran <=', $sampai);
            foreach ($this->db->order_by('sq.id', 'DESC')->limit(150)->get()->result() as $r) {
                $out[] = $r;
            }
        }
        // Sync live SPH CRO / Visilab from Office `sph_penawaran`
        if ($this->_tableExists('sph_penawaran')) {
            $hasVisilab = $this->_colExists('sph_penawaran', 'is_visilab');
            $visSel     = $hasVisilab ? 'COALESCE(sp.is_visilab, 0) AS is_visilab' : '0 AS is_visilab';
            $this->db->select("
                CASE WHEN " . ($hasVisilab ? 'COALESCE(sp.is_visilab, 0) = 1' : '0 = 1') . " THEN 'SPH_VISILAB' ELSE 'SPH_CRO' END AS sumber,
                sp.id,
                sp.id AS sph_id,
                sp.nomor_surat AS no_penawaran,
                sp.tanggal_surat AS tgl_penawaran,
                DATE_ADD(sp.tanggal_surat, INTERVAL 14 DAY) AS tgl_berlaku,
                COALESCE(NULLIF(sp.nama_penerima,''), '-') AS nama_customer,
                COALESCE(p.nama, 'Tim CRO') AS nama_sales,
                COALESCE(sp.total_harga, 0) AS grand_total_idr,
                UPPER(COALESCE(NULLIF(sp.status,''), 'DRAFT')) AS status,
                {$visSel}
            ", false)
                ->from('sph_penawaran sp')
                ->join('pengguna p', 'p.pengguna_id = sp.created_by', 'left');
            if ($dari !== '') $this->db->where('sp.tanggal_surat >=', $dari);
            if ($sampai !== '') $this->db->where('sp.tanggal_surat <=', $sampai);
            foreach ($this->db->order_by('sp.id', 'DESC')->limit(200)->get()->result() as $r) {
                $r->sph_enc_id = function_exists('encrypt') ? encrypt($r->sph_id) : (string) $r->sph_id;
                $out[] = $r;
            }
        }
        usort($out, function ($a, $b) {
            return strcmp((string) ($b->tgl_penawaran ?? ''), (string) ($a->tgl_penawaran ?? ''));
        });
        return array_slice($out, 0, 250);
    }

    public function getPenawaranById($id)
    {
        $hdr = $this->db->where('id', (int) $id)->get('acc_penawaran_jual')->row();
        if (!$hdr) return null;
        $hdr->items = $this->db->where('id_penawaran', (int) $id)->order_by('id', 'ASC')->get('acc_penawaran_jual_detail')->result();
        return $hdr;
    }

    public function savePenawaran(array $h, array $items, $userId, $accEngine)
    {
        $idEdit = (int) ($h['id'] ?? 0);
        $idCust = (int) ($h['id_customer'] ?? 0);
        if ($idCust <= 0) return ['ok' => false, 'error' => 'Pelanggan wajib dipilih.'];
        $cust = $this->db->select('nama_customer')->where('id_customer', $idCust)->get('customer')->row();
        $tgl  = !empty($h['tgl_penawaran']) ? $h['tgl_penawaran'] : date('Y-m-d');
        $existing = $idEdit > 0 ? $this->db->where('id', $idEdit)->get('acc_penawaran_jual')->row() : null;
        if ($idEdit > 0 && !$existing) return ['ok' => false, 'error' => 'Dokumen penawaran tidak ditemukan.'];
        $no   = $existing
            ? $existing->no_penawaran
            : (trim((string) ($h['no_penawaran'] ?? '')) ?: $accEngine->generateNoDokumen('SQ', 'SQ/VYM', $tgl));

        $sub = 0.0; $disc = 0.0; $clean = [];
        foreach ($items as $it) {
            $nm  = trim((string) ($it['nama_item'] ?? ''));
            $qty = max(0, (float) ($it['qty'] ?? 0));
            $hrg = max(0, (float) ($it['harga_satuan'] ?? 0));
            $ds  = max(0, (float) ($it['diskon_idr'] ?? 0));
            if ($nm === '' || $qty <= 0) continue;
            $lineSub = round(($qty * $hrg) - $ds, 2);
            $sub  = round($sub + ($qty * $hrg), 2);
            $disc = round($disc + $ds, 2);
            $clean[] = [
                'id_barang'    => !empty($it['id_barang']) ? (int) $it['id_barang'] : null,
                'nama_item'    => $nm,
                'qty'          => $qty,
                'satuan'       => trim((string) ($it['satuan'] ?? 'Unit')) ?: 'Unit',
                'harga_satuan' => $hrg,
                'diskon_idr'   => $ds,
                'subtotal_idr' => $lineSub,
            ];
        }
        if (empty($clean)) return ['ok' => false, 'error' => 'Minimal 1 item penawaran harus diisi.'];
        $dpp = round(max(0, $sub - $disc), 2);
        $ppn = !empty($h['kena_ppn']) ? round($dpp * 0.11, 2) : 0.0;
        $gt  = round($dpp + $ppn, 2);

        $sqPayload = [
            'no_penawaran'    => $no,
            'tgl_penawaran'   => $tgl,
            'tgl_berlaku'     => !empty($h['tgl_berlaku']) ? $h['tgl_berlaku'] : date('Y-m-d', strtotime($tgl . ' +14 days')),
            'id_customer'     => $idCust,
            'nama_customer'   => $cust ? (string) $cust->nama_customer : 'Pelanggan',
            'id_marketing'    => !empty($h['id_marketing']) ? (int) $h['id_marketing'] : null,
            'id_divisi'       => !empty($h['id_divisi']) ? (int) $h['id_divisi'] : null,
            'subtotal_idr'    => $sub,
            'diskon_idr'      => $disc,
            'ppn_idr'         => $ppn,
            'grand_total_idr' => $gt,
            'status'          => !empty($h['status']) ? strtoupper(trim((string) $h['status'])) : ($existing ? $existing->status : 'TERKIRIM'),
            'catatan'         => trim((string) ($h['catatan'] ?? '')) ?: null,
        ];

        $this->db->trans_begin();
        if ($existing) {
            $idSq = (int) $existing->id;
            $this->db->where('id', $idSq)->update('acc_penawaran_jual', $sqPayload);
            $this->db->where('id_penawaran', $idSq)->delete('acc_penawaran_jual_detail');
        } else {
            $sqPayload['created_by'] = (int) $userId;
            $sqPayload['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('acc_penawaran_jual', $sqPayload);
            $idSq = (int) $this->db->insert_id();
        }
        foreach ($clean as &$cl) $cl['id_penawaran'] = $idSq;
        unset($cl);
        $this->db->insert_batch('acc_penawaran_jual_detail', $clean);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan penawaran penjualan.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idSq, 'no_penawaran' => $no, 'revised' => (bool) $existing];
    }

    /* ==================== PESANAN PENJUALAN (SO - SYNC OFFICE `po_masuk`) ==================== */

    public function getPesananJualList($dari = '', $sampai = '')
    {
        if (!$this->_tableExists('po_masuk')) return [];
        $hasInv    = $this->_tableExists('invoice');
        $hasInvRef = $hasInv && $this->_colExists('invoice', 'id_po_masuk');
        $invMatch  = $hasInvRef
            ? "(i.id_po_masuk = p.id_po OR (TRIM(COALESCE(i.no_po, '')) != '' AND TRIM(COALESCE(p.no_po, '')) != '' AND TRIM(p.no_po) != '-' AND LOWER(TRIM(i.no_po)) = LOWER(TRIM(p.no_po))))"
            : "(TRIM(COALESCE(i.no_po, '')) != '' AND TRIM(COALESCE(p.no_po, '')) != '' AND TRIM(p.no_po) != '-' AND LOWER(TRIM(i.no_po)) = LOWER(TRIM(p.no_po)))";
        $invWhere  = "i.status = 1 AND i.status_posting != 'VOID' AND {$invMatch}";
        $invCnt    = $hasInv ? "(SELECT COUNT(DISTINCT i.id_invoice) FROM invoice i WHERE {$invWhere})" : "0";
        $invNos    = $hasInv ? "(SELECT GROUP_CONCAT(DISTINCT CONCAT(i.id_invoice, '|', i.no_invoice, '|', COALESCE(i.jenis_faktur, 'REGULER')) ORDER BY i.id_invoice DESC SEPARATOR ';;') FROM invoice i WHERE {$invWhere})" : "NULL";

        $this->db->select("p.id_po, p.no_po, p.tanggal_po, p.id_customer, COALESCE(NULLIF(p.nama_customer,''), c.nama_customer, '-') AS nama_customer, p.nominal_total_akhir, p.nominal_po, p.status, {$invCnt} AS jml_invoice, {$invNos} AS inv_refs", false)
            ->from('po_masuk p')
            ->join('customer c', 'c.id_customer = p.id_customer', 'left')
            ->where('p.deleted', 0);
        if ($dari !== '') $this->db->where('p.tanggal_po >=', $dari);
        if ($sampai !== '') $this->db->where('p.tanggal_po <=', $sampai);
        return $this->db->order_by('p.id_po', 'DESC')->limit(200)->get()->result();
    }

    /* ==================== PENGIRIMAN PESANAN (DO/SJ - SYNC `pengeluaran_barang` + AUTO-JURNAL) ==================== */

    public function getPengirimanJualList($dari = '', $sampai = '')
    {
        if (!$this->_tableExists('pengeluaran_barang')) return [];
        $this->db->select('pb.id_pengeluaran_barang, pb.no_pengiriman, pb.tgl_keluar, pb.no_po, pb.id_customer, pb.id_invoice, c.nama_customer, g.nama_gudang, dj.id AS id_do_jurnal, dj.total_hpp_idr, jh.no_jurnal')
            ->from('pengeluaran_barang pb')
            ->join('customer c', 'c.id_customer = pb.id_customer', 'left')
            ->join('gudang g', 'g.id_gudang = pb.id_gudang', 'left')
            ->join('acc_do_jurnal dj', 'dj.id_pengeluaran_barang = pb.id_pengeluaran_barang', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = dj.id_jurnal', 'left')
            ->where('pb.status', 1);
        if ($dari !== '') $this->db->where('pb.tgl_keluar >=', $dari);
        if ($sampai !== '') $this->db->where('pb.tgl_keluar <=', $sampai);
        return $this->db->order_by('pb.id_pengeluaran_barang', 'DESC')->limit(200)->get()->result();
    }

    public function postDoBarangTerkirim($idPb, $userId, $accEngine)
    {
        $pb = $this->db->where('id_pengeluaran_barang', (int) $idPb)->get('pengeluaran_barang')->row();
        if (!$pb) return ['ok' => false, 'error' => 'Surat Jalan / Pengiriman tidak ditemukan.'];
        $ex = $this->db->where('id_pengeluaran_barang', (int) $idPb)->get('acc_do_jurnal')->row();
        if ($ex) return ['ok' => false, 'error' => 'Pengiriman ini sudah dijurnal ke Barang Terkirim.'];
        // Prevent double-journal when Office Pengeluaran_barang::add() already auto-synced via Inventory_valuation
        if ($this->_tableExists('acc_kartu_stok')) {
            $autoSynced = $this->db->where('sumber_modul', 'PENGELUARAN_BARANG')
                ->where('sumber_id', (int) $idPb)
                ->where('id_jurnal IS NOT NULL', null, false)
                ->count_all_results('acc_kartu_stok');
            if ($autoSynced > 0) {
                return ['ok' => false, 'error' => 'Surat Jalan ini sudah otomatis dijurnal saat dibuat di modul Office (Inventory_valuation). Tidak perlu diposting ulang agar tidak double-journal.'];
            }
        }

        $items = $this->db->select('dbk.id_barang, dbk.qty, b.avg_cost_idr, b.harga_beli_terakhir')
            ->from('detail_barang_keluar dbk')
            ->join('barang b', 'b.id_barang = dbk.id_barang', 'left')
            ->where('dbk.id_pengeluaran_barang', (int) $idPb)
            ->where('dbk.status', 1)
            ->get()->result();
        $totHpp = 0.0;
        foreach ($items as $it) {
            $uc = (float) ($it->avg_cost_idr ?: $it->harga_beli_terakhir ?: 0);
            $totHpp = round($totHpp + ((float) $it->qty * $uc), 2);
        }
        if ($totHpp <= 0) return ['ok' => false, 'error' => 'Nilai HPP barang pada surat jalan Rp 0 (pastikan HPP barang sudah terisi).'];

        $coaTerkirim = $accEngine->getDefaultCoaId('coa_barang_terkirim') ?: $accEngine->getDefaultCoaId('coa_hpp');
        $coaInv      = $accEngine->getDefaultCoaId('coa_persediaan');
        if (!$coaTerkirim || !$coaInv) return ['ok' => false, 'error' => 'Akun default Barang Terkirim / Persediaan belum diatur di Preferensi.'];

        $tgl = !empty($pb->tgl_keluar) && $pb->tgl_keluar !== '0000-00-00' ? $pb->tgl_keluar : date('Y-m-d');
        $jRes = $accEngine->postJournal([
            'tgl_jurnal'   => $tgl,
            'sumber_modul' => 'DO_PENGIRIMAN',
            'sumber_id'    => (int) $idPb,
            'sumber_no'    => $pb->no_pengiriman ?: ('SJ-' . $idPb),
            'deskripsi'    => 'Pengiriman Pesanan (Barang Terkirim) ' . ($pb->no_pengiriman ?: ('#' . $idPb)),
            'is_auto'      => 1,
            'created_by'   => (int) $userId,
        ], [
            ['id_coa' => $coaTerkirim, 'debit_idr' => $totHpp, 'kredit_idr' => 0, 'keterangan' => 'Barang Terkirim ' . $pb->no_pengiriman],
            ['id_coa' => $coaInv,      'debit_idr' => 0, 'kredit_idr' => $totHpp, 'keterangan' => 'Pengeluaran Persediaan ' . $pb->no_pengiriman],
        ], true);
        if (!$jRes['ok']) return $jRes;

        $this->db->insert('acc_do_jurnal', [
            'id_pengeluaran_barang' => (int) $idPb,
            'no_pengiriman'         => $pb->no_pengiriman,
            'tgl_jurnal'            => $tgl,
            'total_hpp_idr'         => $totHpp,
            'id_jurnal'             => (int) $jRes['id_jurnal'],
            'status'                => 'POSTED',
            'created_by'            => (int) $userId,
            'created_at'            => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true, 'no_jurnal' => $jRes['no_jurnal'], 'total_hpp_idr' => $totHpp];
    }

    /* ==================== TUKAR FAKTUR (INVOICE EXCHANGE) ==================== */

    public function getTukarFakturList()
    {
        if (!$this->_tableExists('acc_tukar_faktur')) return [];
        return $this->db->order_by('id', 'DESC')->limit(200)->get('acc_tukar_faktur')->result();
    }

    public function getOpenInvoicesForTukar($idCustomer = 0)
    {
        if (!$this->_tableExists('invoice')) return [];
        $this->db->select('i.id_invoice, i.no_invoice, i.tgl_invoice, i.tgl_jatuh_tempo, i.id_customer, c.nama_customer, i.grand_total_dec, i.sisa_piutang_dec')
            ->from('invoice i')
            ->join('customer c', 'c.id_customer = i.id_customer', 'left')
            ->where('i.status', 1)
            ->where('i.status_posting', 'POSTED')
            ->where('i.status_bayar !=', 'PAID');
        if ((int) $idCustomer > 0) $this->db->where('i.id_customer', (int) $idCustomer);
        return $this->db->order_by('i.id_invoice', 'DESC')->limit(120)->get()->result();
    }

    public function getTukarFakturById($id)
    {
        $hdr = $this->db->where('id', (int) $id)->get('acc_tukar_faktur')->row();
        if (!$hdr) return null;
        $hdr->details = $this->db->where('id_tukar_faktur', (int) $id)->get('acc_tukar_faktur_detail')->result();
        return $hdr;
    }

    public function saveTukarFaktur(array $h, array $invoiceIds, $userId, $accEngine)
    {
        $idEdit = (int) ($h['id'] ?? 0);
        $idCust = (int) ($h['id_customer'] ?? 0);
        $ids    = array_values(array_unique(array_filter(array_map('intval', $invoiceIds))));
        if ($idCust <= 0 || empty($ids)) return ['ok' => false, 'error' => 'Pilih pelanggan dan minimal 1 faktur untuk ditukar.'];
        $existing = $idEdit > 0 ? $this->db->where('id', $idEdit)->get('acc_tukar_faktur')->row() : null;
        if ($idEdit > 0 && !$existing) return ['ok' => false, 'error' => 'Dokumen tukar faktur tidak ditemukan.'];
        $cust = $this->db->select('nama_customer, termin_hari')->where('id_customer', $idCust)->get('customer')->row();
        $tgl  = !empty($h['tgl_tukar']) ? $h['tgl_tukar'] : date('Y-m-d');
        $term = $cust ? max(0, (int) ($cust->termin_hari ?? 30)) : 30;
        $jt   = !empty($h['tgl_jatuh_tempo']) ? $h['tgl_jatuh_tempo'] : date('Y-m-d', strtotime($tgl . " +{$term} days"));

        $invs = $this->db->where_in('id_invoice', $ids)->get('invoice')->result();
        if (empty($invs)) return ['ok' => false, 'error' => 'Faktur tidak ditemukan.'];

        $no  = $existing ? $existing->no_tukar_faktur : $accEngine->generateNoDokumen('TUKAR_FAKTUR', 'TF/VYM', $tgl);
        $tot = 0.0;
        foreach ($invs as $iv) $tot = round($tot + (float) ($iv->sisa_piutang_dec ?: $iv->grand_total_dec ?: 0), 2);

        $tfPayload = [
            'no_tukar_faktur'  => $no,
            'tgl_tukar'        => $tgl,
            'tgl_jatuh_tempo'  => $jt,
            'id_customer'      => $idCust,
            'nama_customer'    => $cust ? (string) $cust->nama_customer : 'Pelanggan',
            'penerima_dokumen' => trim((string) ($h['penerima_dokumen'] ?? '')) ?: null,
            'jumlah_faktur'    => count($invs),
            'total_idr'        => $tot,
            'status'           => !empty($h['status']) ? strtoupper(trim((string) $h['status'])) : ($existing ? $existing->status : 'DISERAHKAN'),
            'catatan'          => trim((string) ($h['catatan'] ?? '')) ?: null,
        ];

        $this->db->trans_begin();
        if ($existing) {
            $idTf = (int) $existing->id;
            $this->db->where('id', $idTf)->update('acc_tukar_faktur', $tfPayload);
            $this->db->where('id_tukar_faktur', $idTf)->delete('acc_tukar_faktur_detail');
        } else {
            $tfPayload['created_by'] = (int) $userId;
            $tfPayload['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('acc_tukar_faktur', $tfPayload);
            $idTf = (int) $this->db->insert_id();
        }
        $det = [];
        foreach ($invs as $iv) {
            $det[] = [
                'id_tukar_faktur' => $idTf,
                'id_invoice'      => (int) $iv->id_invoice,
                'no_invoice'      => $iv->no_invoice,
                'nominal_idr'     => round((float) ($iv->sisa_piutang_dec ?: $iv->grand_total_dec ?: 0), 2),
            ];
            if (!empty($h['update_jatuh_tempo'])) {
                $this->db->where('id_invoice', (int) $iv->id_invoice)->update('invoice', ['tgl_jatuh_tempo' => $jt]);
            }
        }
        $this->db->insert_batch('acc_tukar_faktur_detail', $det);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan tukar faktur.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idTf, 'no_tukar_faktur' => $no, 'revised' => (bool) $existing];
    }

    /* ==================== KOMISI PENJUAL ==================== */

    public function previewKomisi($dari, $sampai)
    {
        if (!$this->_tableExists('invoice') || !$this->_tableExists('pengguna')) return [];
        $rows = $this->db->select("
                i.id_marketing AS id_sales,
                COALESCE(p.nama, 'Tanpa Sales') AS nama_sales,
                COALESCE(sc.komisi_dasar, 'OMSET') AS komisi_dasar,
                COALESCE(sc.komisi_persen, 0) AS komisi_persen,
                COUNT(i.id_invoice) AS jml_faktur,
                COALESCE(SUM(i.dpp_dec), 0) AS omset_dpp,
                COALESCE(SUM(i.total_terbayar_dec), 0) AS total_terbayar
            ", false)
            ->from('invoice i')
            ->join('pengguna p', 'p.pengguna_id = i.id_marketing', 'left')
            ->join('acc_sales_config sc', 'sc.id_pengguna = i.id_marketing', 'left')
            ->where('i.status_posting', 'POSTED')
            ->where('i.tgl_invoice >=', $dari)
            ->where('i.tgl_invoice <=', $sampai)
            ->where('i.id_marketing >', 0)
            ->group_by('i.id_marketing, p.nama, sc.komisi_dasar, sc.komisi_persen')
            ->get()->result();
        foreach ($rows as $r) {
            $base = ($r->komisi_dasar === 'PELUNASAN') ? (float) $r->total_terbayar : (float) $r->omset_dpp;
            $r->nilai_dasar_idr  = round($base, 2);
            $r->nilai_komisi_idr = round($base * ((float) $r->komisi_persen / 100), 2);
        }
        return $rows;
    }

    public function getKomisiHistory()
    {
        if (!$this->_tableExists('acc_komisi_hitung')) return [];
        return $this->db->select('k.*, jh.no_jurnal')
            ->from('acc_komisi_hitung k')
            ->join('acc_jurnal_header jh', 'jh.id = k.id_jurnal', 'left')
            ->order_by('k.id', 'DESC')->limit(150)->get()->result();
    }

    public function postKomisi(array $d, $userId, $accEngine)
    {
        $idSales = (int) ($d['id_sales'] ?? 0);
        $nilai   = round(max(0, (float) ($d['nilai_komisi_idr'] ?? 0)), 2);
        $coaBbn  = (int) ($d['id_coa_beban'] ?? 0);
        $coaHtg  = (int) ($d['id_coa_hutang'] ?? 0);
        if ($idSales <= 0 || $nilai <= 0 || $coaBbn <= 0 || $coaHtg <= 0) {
            return ['ok' => false, 'error' => 'Lengkapi Sales, Nilai Komisi > 0, Akun Beban Komisi, dan Akun Hutang/Kas.'];
        }
        $tgl = !empty($d['tgl_posting']) ? $d['tgl_posting'] : date('Y-m-d');
        $no  = $accEngine->generateNoDokumen('KOMISI', 'KOM/VYM', $tgl);
        $jRes = $accEngine->postJournal([
            'tgl_jurnal'   => $tgl,
            'sumber_modul' => 'KOMISI_SALES',
            'sumber_no'    => $no,
            'deskripsi'    => 'Beban Komisi Sales ' . ($d['nama_sales'] ?? '') . ' (' . ($d['periode_dari'] ?? '') . ' s/d ' . ($d['periode_sampai'] ?? '') . ')',
            'is_auto'      => 1,
            'created_by'   => (int) $userId,
        ], [
            ['id_coa' => $coaBbn, 'debit_idr' => $nilai, 'kredit_idr' => 0, 'keterangan' => 'Komisi ' . ($d['nama_sales'] ?? '')],
            ['id_coa' => $coaHtg, 'debit_idr' => 0, 'kredit_idr' => $nilai, 'keterangan' => 'Hutang/Bayar Komisi ' . ($d['nama_sales'] ?? '')],
        ], true);
        if (!$jRes['ok']) return $jRes;

        $this->db->insert('acc_komisi_hitung', [
            'no_dokumen'       => $no,
            'periode_dari'     => $d['periode_dari'] ?? date('Y-m-01'),
            'periode_sampai'   => $d['periode_sampai'] ?? date('Y-m-d'),
            'id_sales'         => $idSales,
            'nama_sales'       => trim((string) ($d['nama_sales'] ?? 'Sales')),
            'dasar_komisi'     => strtoupper(trim((string) ($d['dasar_komisi'] ?? 'OMSET'))),
            'nilai_dasar_idr'  => round((float) ($d['nilai_dasar_idr'] ?? 0), 2),
            'persen_komisi'    => round((float) ($d['persen_komisi'] ?? 0), 2),
            'nilai_komisi_idr' => $nilai,
            'status'           => 'POSTED',
            'id_jurnal'        => (int) $jRes['id_jurnal'],
            'catatan'          => trim((string) ($d['catatan'] ?? '')) ?: null,
            'created_by'       => (int) $userId,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true, 'no_dokumen' => $no, 'no_jurnal' => $jRes['no_jurnal']];
    }

    /* ==================== KLAIM PELANGGAN ==================== */

    public function getKlaimPelangganList()
    {
        if (!$this->_tableExists('acc_klaim_pelanggan')) return [];
        return $this->db->order_by('id', 'DESC')->limit(200)->get('acc_klaim_pelanggan')->result();
    }

    public function saveKlaimPelanggan(array $d, $userId, $accEngine)
    {
        $id     = (int) ($d['id'] ?? 0);
        $idCust = (int) ($d['id_customer'] ?? 0);
        $nmBrg  = trim((string) ($d['nama_barang'] ?? ''));
        if ($idCust <= 0 || $nmBrg === '') return ['ok' => false, 'error' => 'Pelanggan dan Nama Barang wajib diisi.'];
        $cust = $this->db->select('nama_customer')->where('id_customer', $idCust)->get('customer')->row();
        $tgl  = !empty($d['tgl_klaim']) ? $d['tgl_klaim'] : date('Y-m-d');
        $payload = [
            'tgl_klaim'      => $tgl,
            'tipe_klaim'     => strtoupper(trim((string) ($d['tipe_klaim'] ?? 'TERIMA_KLAIM'))),
            'id_customer'    => $idCust,
            'nama_customer'  => $cust ? (string) $cust->nama_customer : 'Pelanggan',
            'id_barang'      => !empty($d['id_barang']) ? (int) $d['id_barang'] : null,
            'nama_barang'    => $nmBrg,
            'no_seri'        => trim((string) ($d['no_seri'] ?? '')) ?: null,
            'qty'            => max(1, (float) ($d['qty'] ?? 1)),
            'no_invoice_ref' => trim((string) ($d['no_invoice_ref'] ?? '')) ?: null,
            'keluhan'        => trim((string) ($d['keluhan'] ?? '')) ?: null,
            'tindakan'       => trim((string) ($d['tindakan'] ?? '')) ?: null,
            'status'         => strtoupper(trim((string) ($d['status'] ?? 'DITERIMA'))),
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('acc_klaim_pelanggan', $payload);
            return ['ok' => true, 'id' => $id];
        }
        $payload['no_klaim']   = $accEngine->generateNoDokumen('KLAIM_CUST', 'KC/VYM', $tgl);
        $payload['created_by'] = (int) $userId;
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('acc_klaim_pelanggan', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id(), 'no_klaim' => $payload['no_klaim']];
    }
}
