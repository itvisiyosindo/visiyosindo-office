<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_purchase_cycle
 * Full Accurate Online Purchase Cycle synced with Office VYM (`purchase_order`, `penerimaan_barang`, `detail_barang`, `barang`):
 * - Permintaan Pembelian (Purchase Requisition / PR)
 * - Pesanan Pembelian (Purchase Order / PO + Sync Office PO)
 * - Penerimaan Barang (GRN Sync + Auto-Jurnal Persediaan / Hutang Belum Ditagih)
 * - Harga Pemasok (Vendor Price List)
 * - Klaim Pemasok (Vendor Claim)
 */
class Md_acc_purchase_cycle extends CI_Model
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

    private function _colExists($t, $col)
    {
        if (!$this->_tableExists($t)) {
            return false;
        }
        $q = @$this->db->query("SHOW COLUMNS FROM `{$t}` LIKE " . $this->db->escape($col));
        return ($q && $q->num_rows() > 0);
    }

    private function _runDdl($sql)
    {
        if (@$this->db->query($sql)) return true;
        $sql2 = str_replace(['DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci', 'DEFAULT CHARSET=utf8mb4'], 'DEFAULT CHARSET=utf8', $sql);
        if (@$this->db->query($sql2)) return true;
        $err = $this->db->error();
        $this->lastSchemaError = $err['message'] ?? 'DDL Error';
        log_message('error', 'Md_acc_purchase_cycle DDL: ' . $this->lastSchemaError);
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

        // 1. Permintaan Pembelian (PR)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_permintaan_beli` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_pr` VARCHAR(50) NOT NULL,
            `tgl_pr` DATE NOT NULL,
            `tgl_dibutuhkan` DATE NULL,
            `pemohon` VARCHAR(120) NULL,
            `id_gudang` INT(11) NULL,
            `id_divisi` INT(11) NULL,
            `status` VARCHAR(25) NOT NULL DEFAULT 'OPEN',
            `tujuan_pengiriman` VARCHAR(80) NULL,
            `alamat_pengiriman` TEXT NULL,
            `catatan` VARCHAR(255) NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_pr_tgl` (`tgl_pr`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_permintaan_beli_detail` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_pr` INT(11) NOT NULL,
            `id_barang` INT(11) NULL,
            `nama_item` VARCHAR(200) NOT NULL,
            `qty` DECIMAL(14,4) NOT NULL DEFAULT 1.0000,
            `satuan` VARCHAR(30) NULL,
            `estimasi_harga` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `keterangan` VARCHAR(200) NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_prd_hdr` (`id_pr`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 2. Pesanan Pembelian (PO Accounting)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pesanan_beli` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_po` VARCHAR(50) NOT NULL,
            `tgl_po` DATE NOT NULL,
            `tgl_estimasi_tiba` DATE NULL,
            `id_pr` INT(11) NULL,
            `nama_pemasok` VARCHAR(180) NOT NULL,
            `id_divisi` INT(11) NULL,
            `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
            `kurs` DECIMAL(18,4) NOT NULL DEFAULT 1.0000,
            `subtotal_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `ppn_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `grand_total_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `grand_total_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `status` VARCHAR(25) NOT NULL DEFAULT 'OPEN',
            `tujuan_pengiriman` VARCHAR(80) NULL,
            `alamat_pengiriman` TEXT NULL,
            `catatan` VARCHAR(255) NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_po_tgl` (`tgl_po`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_pesanan_beli_detail` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_po` INT(11) NOT NULL,
            `id_barang` INT(11) NULL,
            `nama_item` VARCHAR(200) NOT NULL,
            `qty` DECIMAL(14,4) NOT NULL DEFAULT 1.0000,
            `qty_diterima` DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
            `satuan` VARCHAR(30) NULL,
            `harga_satuan` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `subtotal` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            PRIMARY KEY (`id`),
            KEY `idx_acc_pod_hdr` (`id_po`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 3. Tracking Jurnal GRN (Penerimaan Barang -> Persediaan / Hutang Belum Ditagih)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_grn_jurnal` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_penerimaan_barang` INT(11) NOT NULL,
            `no_terima` VARCHAR(60) NULL,
            `tgl_jurnal` DATE NOT NULL,
            `total_nilai_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `id_jurnal` INT(11) NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'POSTED',
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_acc_grn_pb` (`id_penerimaan_barang`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 4. Harga Pemasok (Vendor Price List)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_harga_pemasok` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `nama_pemasok` VARCHAR(180) NOT NULL,
            `id_barang` INT(11) NOT NULL,
            `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
            `harga_beli` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `min_qty` DECIMAL(14,2) NOT NULL DEFAULT 1.00,
            `lead_time_hari` INT(11) NOT NULL DEFAULT 7,
            `tgl_berlaku` DATE NOT NULL,
            `catatan` VARCHAR(255) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_hp_brg` (`id_barang`, `nama_pemasok`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 5. Klaim Pemasok (Vendor Claim)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_klaim_pemasok` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_klaim` VARCHAR(50) NOT NULL,
            `tgl_klaim` DATE NOT NULL,
            `nama_pemasok` VARCHAR(180) NOT NULL,
            `id_barang` INT(11) NULL,
            `nama_barang` VARCHAR(200) NOT NULL,
            `no_seri` VARCHAR(80) NULL,
            `qty` DECIMAL(14,2) NOT NULL DEFAULT 1.00,
            `no_bill_ref` VARCHAR(60) NULL,
            `alasan` VARCHAR(255) NULL,
            `tindakan` VARCHAR(255) NULL,
            `status` VARCHAR(25) NOT NULL DEFAULT 'DIKIRIM',
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_klv_tgl` (`tgl_klaim`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        if ($this->_tableExists('acc_pesanan_beli')) {
            if (!$this->_colExists('acc_pesanan_beli', 'tujuan_pengiriman')) {
                @$this->db->query("ALTER TABLE `acc_pesanan_beli` ADD COLUMN `tujuan_pengiriman` VARCHAR(80) NULL AFTER `status`");
            }
            if (!$this->_colExists('acc_pesanan_beli', 'alamat_pengiriman')) {
                @$this->db->query("ALTER TABLE `acc_pesanan_beli` ADD COLUMN `alamat_pengiriman` TEXT NULL AFTER `tujuan_pengiriman`");
            }
        }

        $db->db_debug        = $orig;
        self::$tablesChecked = true;
        return true;
    }

    /* ==================== PERMINTAAN PEMBELIAN (PR + SYNC PENGAJUAN FORECAST) ==================== */

    public static function mapForecastStatusLabel($status, $kodePoSupplier = null)
    {
        if (!empty($kodePoSupplier)) {
            return 'PROSES_PO';
        }
        $map = [
            '0' => 'DRAFT',
            '1' => 'DIAJUKAN',
            '2' => 'APPROVED_REGULATORY',
            '3' => 'APPROVED_CPBM',
            '4' => 'APPROVED_DIRECTOR',
        ];
        $k = (string) $status;
        return $map[$k] ?? 'DITOLAK';
    }

    public function getPrList($dari = '', $sampai = '')
    {
        $out = [];
        if ($this->_tableExists('acc_permintaan_beli')) {
            $this->db->select("'ACC' AS sumber, pr.id, NULL AS forecast_id, NULL AS id_kategori, pr.no_pr, pr.tgl_pr, pr.tgl_dibutuhkan, pr.pemohon, g.nama_gudang, COUNT(d.id) AS jml_item, COALESCE(SUM(d.qty * d.estimasi_harga), 0) AS est_total, pr.status, NULL AS kode_po_supplier", false)
                ->from('acc_permintaan_beli pr')
                ->join('gudang g', 'g.id_gudang = pr.id_gudang', 'left')
                ->join('acc_permintaan_beli_detail d', 'd.id_pr = pr.id', 'left');
            if ($dari !== '') $this->db->where('pr.tgl_pr >=', $dari);
            if ($sampai !== '') $this->db->where('pr.tgl_pr <=', $sampai);
            foreach ($this->db->group_by('pr.id')->order_by('pr.id', 'DESC')->limit(150)->get()->result() as $r) {
                $out[] = $r;
            }
        }
        // Sync live Pengajuan Forecast from Office `forecast` + `forecast_detail`
        if ($this->_tableExists('forecast')) {
            $hasDet    = $this->_tableExists('forecast_detail');
            $hasPoCol  = $this->_colExists('forecast', 'kode_po_supplier');
            $hasBrgCst = $this->_tableExists('barang') && $this->_colExists('barang', 'harga_beli_terakhir');
            $poSel     = $hasPoCol ? 'f.kode_po_supplier' : 'NULL AS kode_po_supplier';
            $cntSel    = $hasDet
                ? '(SELECT COUNT(fd.id) FROM forecast_detail fd WHERE fd.id_forecast = f.id AND fd.status = 1 AND fd.permintaan > 0)'
                : '0';
            $estSel    = ($hasDet && $hasBrgCst)
                ? '(SELECT COALESCE(SUM(fd.permintaan * COALESCE(NULLIF(b.harga_beli_terakhir,0), b.avg_cost_idr, 0)), 0) FROM forecast_detail fd LEFT JOIN barang b ON b.id_barang = fd.id_barang WHERE fd.id_forecast = f.id AND fd.status = 1 AND fd.permintaan > 0)'
                : '0';

            $this->db->select("
                'FORECAST' AS sumber,
                f.id,
                f.id AS forecast_id,
                f.id_kategori,
                f.kode AS no_pr,
                DATE(f.created_at) AS tgl_pr,
                NULL AS tgl_dibutuhkan,
                COALESCE(p.nama, 'PIC Forecast') AS pemohon,
                CONCAT('Kategori: ', COALESCE(k.nama_kategori, '-')) AS nama_gudang,
                {$cntSel} AS jml_item,
                {$estSel} AS est_total,
                f.status AS raw_status,
                {$poSel}
            ", false)
                ->from('forecast f')
                ->join('pengguna p', 'p.pengguna_id = f.id_pengaju', 'left')
                ->join('kategori_barang k', 'k.id_kategori = f.id_kategori', 'left');
            if ($dari !== '') $this->db->where('DATE(f.created_at) >=', $dari);
            if ($sampai !== '') $this->db->where('DATE(f.created_at) <=', $sampai);
            foreach ($this->db->order_by('f.id', 'DESC')->limit(150)->get()->result() as $r) {
                $r->status = self::mapForecastStatusLabel($r->raw_status ?? '0', $r->kode_po_supplier ?? null);
                $out[] = $r;
            }
        }
        usort($out, function ($a, $b) {
            return strcmp((string) ($b->tgl_pr ?? ''), (string) ($a->tgl_pr ?? ''));
        });
        return array_slice($out, 0, 250);
    }

    public function getPrById($id)
    {
        $hdr = $this->db->where('id', (int) $id)->get('acc_permintaan_beli')->row();
        if (!$hdr) return null;
        $hdr->items = $this->db->where('id_pr', (int) $id)->order_by('id', 'ASC')->get('acc_permintaan_beli_detail')->result();
        return $hdr;
    }

    public function savePr(array $h, array $items, $userId, $accEngine)
    {
        $idEdit = (int) ($h['id'] ?? 0);
        $tgl = !empty($h['tgl_pr']) ? $h['tgl_pr'] : date('Y-m-d');
        $existing = $idEdit > 0 ? $this->db->where('id', $idEdit)->get('acc_permintaan_beli')->row() : null;
        if ($idEdit > 0 && !$existing) return ['ok' => false, 'error' => 'Dokumen PR tidak ditemukan.'];
        $clean = [];
        foreach ($items as $it) {
            $nm  = trim((string) ($it['nama_item'] ?? ''));
            $qty = max(0, (float) ($it['qty'] ?? 0));
            if ($nm === '' || $qty <= 0) continue;
            $clean[] = [
                'id_barang'      => !empty($it['id_barang']) ? (int) $it['id_barang'] : null,
                'nama_item'      => $nm,
                'qty'            => $qty,
                'satuan'         => trim((string) ($it['satuan'] ?? 'Unit')) ?: 'Unit',
                'estimasi_harga' => max(0, (float) ($it['estimasi_harga'] ?? 0)),
                'keterangan'     => trim((string) ($it['keterangan'] ?? '')) ?: null,
            ];
        }
        if (empty($clean)) return ['ok' => false, 'error' => 'Minimal 1 item permintaan pembelian wajib diisi.'];
        $no = $existing ? $existing->no_pr : $accEngine->generateNoDokumen('PR_BELI', 'PR/VYM', $tgl);

        $prPayload = [
            'no_pr'          => $no,
            'tgl_pr'         => $tgl,
            'tgl_dibutuhkan' => !empty($h['tgl_dibutuhkan']) ? $h['tgl_dibutuhkan'] : date('Y-m-d', strtotime($tgl . ' +7 days')),
            'pemohon'        => trim((string) ($h['pemohon'] ?? '')) ?: 'Gudang / Operasional',
            'id_gudang'      => !empty($h['id_gudang']) ? (int) $h['id_gudang'] : null,
            'id_divisi'      => !empty($h['id_divisi']) ? (int) $h['id_divisi'] : null,
            'status'         => !empty($h['status']) ? strtoupper(trim((string) $h['status'])) : ($existing ? $existing->status : 'OPEN'),
            'catatan'        => trim((string) ($h['catatan'] ?? '')) ?: null,
        ];

        $this->db->trans_begin();
        if ($existing) {
            $idPr = (int) $existing->id;
            $this->db->where('id', $idPr)->update('acc_permintaan_beli', $prPayload);
            $this->db->where('id_pr', $idPr)->delete('acc_permintaan_beli_detail');
        } else {
            $prPayload['created_by'] = (int) $userId;
            $prPayload['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('acc_permintaan_beli', $prPayload);
            $idPr = (int) $this->db->insert_id();
        }
        foreach ($clean as &$c) $c['id_pr'] = $idPr;
        unset($c);
        $this->db->insert_batch('acc_permintaan_beli_detail', $clean);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan PR.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idPr, 'no_pr' => $no, 'revised' => (bool) $existing];
    }

    /* ==================== PESANAN PEMBELIAN (PO) ==================== */

    public function getPoShippingPresets()
    {
        $gudangRows = [];
        if ($this->_tableExists('gudang')) {
            $cols = $this->db->list_fields('gudang');
            $sel  = 'nama_gudang'
                . (in_array('alamat_gudang', $cols, true) ? ', alamat_gudang' : '')
                . (in_array('lokasi', $cols, true) ? ', lokasi' : '');
            $gudangRows = $this->db->select($sel)->where('status', 1)->get('gudang')->result();
        }
        $findGudangAddr = function (array $keywords, $fallback) use ($gudangRows) {
            foreach ($gudangRows as $g) {
                $nm = strtolower((string) ($g->nama_gudang ?? ''));
                foreach ($keywords as $kw) {
                    if ($nm !== '' && strpos($nm, $kw) !== false) {
                        $addr = trim((string) ($g->alamat_gudang ?? ''));
                        if ($addr === '') {
                            $addr = trim((string) ($g->lokasi ?? ''));
                        }
                        if ($addr !== '' && strlen($addr) >= 8) {
                            return $addr;
                        }
                    }
                }
            }
            return $fallback;
        };

        $kantorAddr = 'Jl. Inpres No. 268 D, Marpoyan Damai, Pekanbaru, Riau';
        if ($this->_tableExists('acc_pengaturan') && $this->_colExists('acc_pengaturan', 'alamat_perusahaan')) {
            $pRow = $this->db->select('alamat_perusahaan')->limit(1)->get('acc_pengaturan')->row();
            if ($pRow && trim((string) $pRow->alamat_perusahaan) !== '') {
                $kantorAddr = trim((string) $pRow->alamat_perusahaan);
            }
        }

        return [
            [
                'key'    => 'Gudang Jogja',
                'label'  => 'Gudang Jogja',
                'alamat' => $findGudangAddr(['jogja', 'yogya'], 'Jl. Sampaan-Berbah, RT07/RW16, Tegaltirto, Sleman, D. I. Yogyakarta'),
            ],
            [
                'key'    => 'Gudang Jakarta',
                'label'  => 'Gudang Jakarta',
                'alamat' => $findGudangAddr(['jakarta', 'jkt'], 'AXA Tower, Suite 52, 45th Fl. Jl. Prof. Dr. Satrio Kav 18, Kuningan, Setiabudi, Jakarta Selatan'),
            ],
            [
                'key'    => 'Gudang Pusat',
                'label'  => 'Gudang Pusat',
                'alamat' => $findGudangAddr(['pusat', 'pekanbaru', 'pkb'], 'Jl. Inpres No. 268 D, Marpoyan Damai, Pekanbaru, Riau'),
            ],
            [
                'key'    => 'Kantor Pusat',
                'label'  => 'Kantor Pusat',
                'alamat' => $kantorAddr,
            ],
            [
                'key'    => 'Manual',
                'label'  => 'Isi Manual',
                'alamat' => '',
            ],
        ];
    }

    public function getPoList()
    {
        $out = [];
        if ($this->_tableExists('acc_pesanan_beli')) {
            $accPos = $this->db->select("'ACC' AS sumber, id, no_po, tgl_po, tgl_estimasi_tiba, nama_pemasok, currency_code, grand_total_idr, status, catatan", false)
                ->from('acc_pesanan_beli')->order_by('id', 'DESC')->limit(150)->get()->result();
            foreach ($accPos as $r) $out[] = $r;
        }
        if ($this->_tableExists('purchase_order')) {
            $hasDet = $this->_tableExists('purchase_order_detail');
            $supEx  = $hasDet ? "(SELECT COALESCE(d.supplier,'Pemasok Office') FROM purchase_order_detail d WHERE d.id_po = po.id LIMIT 1)" : "'Pemasok Office'";
            $offPos = $this->db->select("'OFFICE' AS sumber, po.id, COALESCE(NULLIF(po.no_po,''), po.kode_po) AS no_po, po.tanggal AS tgl_po, NULL AS tgl_estimasi_tiba, {$supEx} AS nama_pemasok, 'IDR' AS currency_code, 0 AS grand_total_idr, CASE WHEN po.status = 4 THEN 'SELESAI' ELSE 'OPEN' END AS status, 'Sync Office PO' AS catatan", false)
                ->from('purchase_order po')->where('po.status !=', 5)->order_by('po.id', 'DESC')->limit(80)->get()->result();
            foreach ($offPos as $r) $out[] = $r;
        }
        return $out;
    }

    public function getPoById($id)
    {
        $hdr = $this->db->where('id', (int) $id)->get('acc_pesanan_beli')->row();
        if (!$hdr) return null;
        $hdr->items = $this->db->select('d.*, b.kode_barang')
            ->from('acc_pesanan_beli_detail d')
            ->join('barang b', 'b.id_barang = d.id_barang', 'left')
            ->where('d.id_po', (int) $id)
            ->order_by('d.id', 'ASC')
            ->get()
            ->result();
        $hdr->supplier_alamat   = '';
        $hdr->supplier_kontak   = '';
        $hdr->supplier_is_impor = 0;
        if (!empty($hdr->nama_pemasok)) {
            if ($this->_tableExists('pemasok_utama')) {
                $cols = $this->db->list_fields('pemasok_utama');
                $sel  = 'alamat_pemasok, contact' . (in_array('is_impor', $cols, true) ? ', is_impor' : '');
                $sp   = $this->db->select($sel)->where('nama_pemasok', $hdr->nama_pemasok)->limit(1)->get('pemasok_utama')->row();
                if ($sp) {
                    $hdr->supplier_alamat   = (string) ($sp->alamat_pemasok ?? '');
                    $hdr->supplier_kontak   = (string) ($sp->contact ?? '');
                    $hdr->supplier_is_impor = (int) ($sp->is_impor ?? 0);
                }
            }
            if ($hdr->supplier_alamat === '' && !$hdr->supplier_is_impor && $this->_tableExists('acc_pemasok')) {
                $sp2 = $this->db->select('alamat, kontak, is_impor, negara')->where('nama_pemasok', $hdr->nama_pemasok)->limit(1)->get('acc_pemasok')->row();
                if ($sp2) {
                    $hdr->supplier_alamat = (string) ($sp2->alamat ?? '');
                    $hdr->supplier_kontak = (string) ($sp2->kontak ?? '');
                    $isImp = (int) ($sp2->is_impor ?? 0);
                    if (!$isImp && !empty($sp2->negara) && stripos((string) $sp2->negara, 'indonesia') === false) {
                        $isImp = 1;
                    }
                    $hdr->supplier_is_impor = $isImp;
                }
            }
        }
        return $hdr;
    }

    public function savePo(array $h, array $items, $userId, $accEngine)
    {
        $idEdit = (int) ($h['id'] ?? 0);
        $sup = trim((string) ($h['nama_pemasok'] ?? ''));
        if ($sup === '') return ['ok' => false, 'error' => 'Nama pemasok wajib diisi.'];
        $existing = $idEdit > 0 ? $this->db->where('id', $idEdit)->get('acc_pesanan_beli')->row() : null;
        if ($idEdit > 0 && !$existing) return ['ok' => false, 'error' => 'Dokumen PO tidak ditemukan.'];
        $tgl  = !empty($h['tgl_po']) ? $h['tgl_po'] : date('Y-m-d');
        $curr = strtoupper(trim((string) ($h['currency_code'] ?? 'IDR'))) ?: 'IDR';
        $kurs = max(0.0001, (float) ($h['kurs'] ?? 1));
        if ($curr === 'IDR') $kurs = 1.0;

        $sub = 0.0; $clean = [];
        foreach ($items as $it) {
            $nm  = trim((string) ($it['nama_item'] ?? ''));
            $qty = max(0, (float) ($it['qty'] ?? 0));
            $hrg = max(0, (float) ($it['harga_satuan'] ?? 0));
            if ($nm === '' || $qty <= 0) continue;
            $st  = round($qty * $hrg, 2);
            $sub = round($sub + $st, 2);
            $clean[] = [
                'id_barang'    => !empty($it['id_barang']) ? (int) $it['id_barang'] : null,
                'nama_item'    => $nm,
                'qty'          => $qty,
                'satuan'       => trim((string) ($it['satuan'] ?? 'Unit')) ?: 'Unit',
                'harga_satuan' => $hrg,
                'subtotal'     => $st,
            ];
        }
        if (empty($clean)) return ['ok' => false, 'error' => 'Minimal 1 item PO wajib diisi.'];
        $ppn = !empty($h['kena_ppn']) ? round($sub * 0.11, 2) : 0.0;
        $gt  = round($sub + $ppn, 2);
        $no  = $existing
            ? $existing->no_po
            : (trim((string) ($h['no_po'] ?? '')) ?: $accEngine->generateNoDokumen('PO_BELI', 'PO/VYM', $tgl));

        $tglEst = trim((string) ($h['tgl_estimasi_tiba'] ?? ''));
        $poPayload = [
            'no_po'             => $no,
            'tgl_po'            => $tgl,
            'tgl_estimasi_tiba' => ($tglEst !== '' && $tglEst !== '0000-00-00') ? $tglEst : null,
            'id_pr'             => !empty($h['id_pr']) ? (int) $h['id_pr'] : ($existing ? $existing->id_pr : null),
            'nama_pemasok'      => $sup,
            'id_divisi'         => !empty($h['id_divisi']) ? (int) $h['id_divisi'] : null,
            'currency_code'     => $curr,
            'kurs'              => $kurs,
            'subtotal_orig'     => $sub,
            'ppn_orig'          => $ppn,
            'grand_total_orig'  => $gt,
            'grand_total_idr'   => round($gt * $kurs, 2),
            'status'            => !empty($h['status']) ? strtoupper(trim((string) $h['status'])) : ($existing ? $existing->status : 'OPEN'),
            'tujuan_pengiriman' => trim((string) ($h['tujuan_pengiriman'] ?? '')) ?: null,
            'alamat_pengiriman' => trim((string) ($h['alamat_pengiriman'] ?? '')) ?: null,
            'catatan'           => trim((string) ($h['catatan'] ?? '')) ?: null,
        ];

        $this->db->trans_begin();
        if ($existing) {
            $idPo = (int) $existing->id;
            $this->db->where('id', $idPo)->update('acc_pesanan_beli', $poPayload);
            $this->db->where('id_po', $idPo)->delete('acc_pesanan_beli_detail');
        } else {
            $poPayload['created_by'] = (int) $userId;
            $poPayload['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('acc_pesanan_beli', $poPayload);
            $idPo = (int) $this->db->insert_id();
        }
        foreach ($clean as &$c) $c['id_po'] = $idPo;
        unset($c);
        $this->db->insert_batch('acc_pesanan_beli_detail', $clean);
        if (!empty($h['id_pr'])) {
            $this->db->where('id', (int) $h['id_pr'])->update('acc_permintaan_beli', ['status' => 'PROSES_PO']);
        }
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan PO Pembelian.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idPo, 'no_po' => $no, 'revised' => (bool) $existing];
    }

    /* ==================== PENERIMAAN BARANG (GRN SYNC + AUTO-JURNAL) ==================== */

    public function getGrnList($dari = '', $sampai = '')
    {
        if (!$this->_tableExists('penerimaan_barang')) return [];
        $billedExpr = $this->_tableExists('acc_pembelian')
            ? "(SELECT ap.no_bill FROM acc_pembelian ap WHERE ap.id_penerimaan_barang = pb.id_penerimaan_barang AND ap.status_posting != 'VOID' LIMIT 1)"
            : "NULL";
        $this->db->select("pb.id_penerimaan_barang, pb.no_terima, pb.no_po, pb.tgl_masuk, pu.nama_pemasok, g.nama_gudang, gj.id AS id_grn_jurnal, gj.total_nilai_idr, jh.no_jurnal, {$billedExpr} AS no_bill", false)
            ->from('penerimaan_barang pb')
            ->join('pemasok_utama pu', 'pu.id_pemasok = pb.id_pemasok', 'left')
            ->join('gudang g', 'g.id_gudang = pb.id_gudang', 'left')
            ->join('acc_grn_jurnal gj', 'gj.id_penerimaan_barang = pb.id_penerimaan_barang', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = gj.id_jurnal', 'left')
            ->where('pb.status', 1)
            ->where('pb.id_gudang_asal IS NULL', null, false);
        if ($dari !== '') $this->db->where('pb.tgl_masuk >=', $dari);
        if ($sampai !== '') $this->db->where('pb.tgl_masuk <=', $sampai);
        return $this->db->order_by('pb.id_penerimaan_barang', 'DESC')->limit(200)->get()->result();
    }

    public function postGrnJurnal($idPb, $userId, $accEngine)
    {
        $pb = $this->db->where('id_penerimaan_barang', (int) $idPb)->get('penerimaan_barang')->row();
        if (!$pb) return ['ok' => false, 'error' => 'Penerimaan barang tidak ditemukan.'];
        if ($this->db->where('id_penerimaan_barang', (int) $idPb)->count_all_results('acc_grn_jurnal') > 0) {
            return ['ok' => false, 'error' => 'GRN ini sudah diposting ke Hutang Belum Ditagih.'];
        }
        if ($this->_tableExists('acc_pembelian')) {
            $billedCnt = $this->db->where('id_penerimaan_barang', (int) $idPb)
                ->where('status_posting', 'POSTED')->count_all_results('acc_pembelian');
            if ($billedCnt > 0) {
                return ['ok' => false, 'error' => 'GRN ini sudah memiliki Faktur Pembelian POSTED, tidak boleh dijurnal akrual GRN lagi.'];
            }
        }
        // Prevent double-journal when Office Penerimaan_barang::add() already auto-synced via Inventory_valuation
        if ($this->_tableExists('acc_kartu_stok')) {
            $autoSynced = $this->db->where('sumber_modul', 'PENERIMAAN_BARANG')
                ->where('sumber_id', (int) $idPb)
                ->where('id_jurnal IS NOT NULL', null, false)
                ->count_all_results('acc_kartu_stok');
            if ($autoSynced > 0) {
                return ['ok' => false, 'error' => 'Penerimaan Barang (GRN) ini sudah otomatis dijurnal saat dibuat di modul Office. Tidak perlu diposting ulang agar tidak double-journal.'];
            }
        }
        $items = $this->db->select('db.qty, db.unit_cost_idr, db.harga_beli_orig, db.kurs, b.harga_beli_terakhir, b.avg_cost_idr')
            ->from('detail_barang db')
            ->join('barang b', 'b.id_barang = db.id_barang', 'left')
            ->where('db.id_penerimaan_barang', (int) $idPb)
            ->where('db.status', 1)
            ->get()->result();
        $tot = 0.0;
        foreach ($items as $it) {
            $uc = (float) ($it->unit_cost_idr ?: (($it->harga_beli_orig ?: 0) * ($it->kurs ?: 1)) ?: $it->harga_beli_terakhir ?: $it->avg_cost_idr ?: 0);
            $tot = round($tot + ((float) $it->qty * $uc), 2);
        }
        if ($tot <= 0) return ['ok' => false, 'error' => 'Nilai persediaan GRN Rp 0 (lengkapi harga beli barang terlebih dahulu).'];

        $coaInv = $accEngine->getDefaultCoaId('coa_persediaan');
        $coaHbd = $accEngine->getDefaultCoaId('coa_hutang_belum_ditagih') ?: $accEngine->getDefaultCoaId('coa_hutang_usaha');
        if (!$coaInv || !$coaHbd) return ['ok' => false, 'error' => 'Akun default Persediaan / Hutang Belum Ditagih belum diatur di Preferensi.'];

        $tgl = !empty($pb->tgl_masuk) && $pb->tgl_masuk !== '0000-00-00' ? $pb->tgl_masuk : date('Y-m-d');
        $jRes = $accEngine->postJournal([
            'tgl_jurnal'   => $tgl,
            'sumber_modul' => 'GRN_TERIMA',
            'sumber_id'    => (int) $idPb,
            'sumber_no'    => $pb->no_terima ?: ('GRN-' . $idPb),
            'deskripsi'    => 'Penerimaan Barang (GRN) ' . ($pb->no_terima ?: ('#' . $idPb)),
            'is_auto'      => 1,
            'created_by'   => (int) $userId,
        ], [
            ['id_coa' => $coaInv, 'debit_idr' => $tot, 'kredit_idr' => 0, 'keterangan' => 'Persediaan Masuk ' . $pb->no_terima],
            ['id_coa' => $coaHbd, 'debit_idr' => 0, 'kredit_idr' => $tot, 'keterangan' => 'Hutang Belum Ditagih ' . $pb->no_terima],
        ], true);
        if (!$jRes['ok']) return $jRes;

        $this->db->insert('acc_grn_jurnal', [
            'id_penerimaan_barang' => (int) $idPb,
            'no_terima'            => $pb->no_terima,
            'tgl_jurnal'           => $tgl,
            'total_nilai_idr'      => $tot,
            'id_jurnal'            => (int) $jRes['id_jurnal'],
            'status'               => 'POSTED',
            'created_by'           => (int) $userId,
            'created_at'           => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true, 'no_jurnal' => $jRes['no_jurnal'], 'total_nilai_idr' => $tot];
    }

    /* ==================== HARGA PEMASOK & KLAIM PEMASOK ==================== */

    public function getHargaPemasokList()
    {
        if (!$this->_tableExists('acc_harga_pemasok')) return [];
        return $this->db->select('hp.*, b.kode_barang, b.nama_barang')
            ->from('acc_harga_pemasok hp')
            ->join('barang b', 'b.id_barang = hp.id_barang', 'left')
            ->order_by('hp.id', 'DESC')->limit(250)->get()->result();
    }

    public function saveHargaPemasok(array $d)
    {
        $id  = (int) ($d['id'] ?? 0);
        $sup = trim((string) ($d['nama_pemasok'] ?? ''));
        $bid = (int) ($d['id_barang'] ?? 0);
        $hrg = round(max(0, (float) ($d['harga_beli'] ?? 0)), 2);
        if ($sup === '' || $bid <= 0 || $hrg <= 0) return ['ok' => false, 'error' => 'Pemasok, Barang, dan Harga Beli > 0 wajib diisi.'];
        $payload = [
            'nama_pemasok'   => $sup,
            'id_barang'      => $bid,
            'currency_code'  => strtoupper(trim((string) ($d['currency_code'] ?? 'IDR'))) ?: 'IDR',
            'harga_beli'     => $hrg,
            'min_qty'        => max(1, (float) ($d['min_qty'] ?? 1)),
            'lead_time_hari' => max(0, (int) ($d['lead_time_hari'] ?? 7)),
            'tgl_berlaku'    => !empty($d['tgl_berlaku']) ? $d['tgl_berlaku'] : date('Y-m-d'),
            'catatan'        => trim((string) ($d['catatan'] ?? '')) ?: null,
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('acc_harga_pemasok', $payload);
            return ['ok' => true, 'id' => $id];
        }
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('acc_harga_pemasok', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function getKlaimPemasokList()
    {
        if (!$this->_tableExists('acc_klaim_pemasok')) return [];
        return $this->db->order_by('id', 'DESC')->limit(200)->get('acc_klaim_pemasok')->result();
    }

    public function saveKlaimPemasok(array $d, $userId, $accEngine)
    {
        $id  = (int) ($d['id'] ?? 0);
        $sup = trim((string) ($d['nama_pemasok'] ?? ''));
        $brg = trim((string) ($d['nama_barang'] ?? ''));
        if ($sup === '' || $brg === '') return ['ok' => false, 'error' => 'Pemasok dan Nama Barang wajib diisi.'];
        $tgl = !empty($d['tgl_klaim']) ? $d['tgl_klaim'] : date('Y-m-d');
        $payload = [
            'tgl_klaim'    => $tgl,
            'nama_pemasok' => $sup,
            'id_barang'    => !empty($d['id_barang']) ? (int) $d['id_barang'] : null,
            'nama_barang'  => $brg,
            'no_seri'      => trim((string) ($d['no_seri'] ?? '')) ?: null,
            'qty'          => max(1, (float) ($d['qty'] ?? 1)),
            'no_bill_ref'  => trim((string) ($d['no_bill_ref'] ?? '')) ?: null,
            'alasan'       => trim((string) ($d['alasan'] ?? '')) ?: null,
            'tindakan'     => trim((string) ($d['tindakan'] ?? '')) ?: null,
            'status'       => strtoupper(trim((string) ($d['status'] ?? 'DIKIRIM'))),
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('acc_klaim_pemasok', $payload);
            return ['ok' => true, 'id' => $id];
        }
        $payload['no_klaim']   = $accEngine->generateNoDokumen('KLAIM_SUP', 'KV/VYM', $tgl);
        $payload['created_by'] = (int) $userId;
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('acc_klaim_pemasok', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id(), 'no_klaim' => $payload['no_klaim']];
    }
}
