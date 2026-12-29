<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_company
 * Extended Accurate Online Company, General Ledger, Budget, Approval, Recurring & Giro model.
 * Syncs directly with existing Office VYM master tables (`syarat_pembayaran`, `ekspedisi`,
 * `tarif_pajak`, `pengguna`, `log`) without duplicating master data.
 */
class Md_acc_company extends CI_Model
{
    protected static $tablesChecked = false;
    public $lastSchemaError = '';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->ensureTables();
    }

    private function _tableExists($tableName)
    {
        $q = @$this->db->query("SHOW TABLES LIKE " . $this->db->escape($tableName));
        return ($q && $q->num_rows() > 0);
    }

    private function _colExists($tableName, $colName)
    {
        if (!$this->_tableExists($tableName)) {
            return false;
        }
        $q = @$this->db->query("SHOW COLUMNS FROM `{$tableName}` LIKE " . $this->db->escape($colName));
        return ($q && $q->num_rows() > 0);
    }

    private function _ensureColumns($tableName, array $defs)
    {
        if (!$this->_tableExists($tableName)) {
            return;
        }
        foreach ($defs as $col => $def) {
            if (!$this->_colExists($tableName, $col)) {
                @$this->db->query("ALTER TABLE `{$tableName}` ADD COLUMN `{$col}` {$def}");
            }
        }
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
        log_message('error', 'Md_acc_company DDL failed: ' . $this->lastSchemaError);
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

        // 1. Departemen
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_departemen` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `kode_departemen` VARCHAR(30) NOT NULL,
            `nama_departemen` VARCHAR(120) NOT NULL,
            `kepala_departemen` VARCHAR(120) NULL,
            `keterangan` VARCHAR(255) NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_acc_dept_kode` (`kode_departemen`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 2. Proyek (Tender / Instalasi / Project Cost Center)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_proyek` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `kode_proyek` VARCHAR(40) NOT NULL,
            `nama_proyek` VARCHAR(180) NOT NULL,
            `id_customer` INT(11) NULL,
            `nama_pelanggan` VARCHAR(180) NULL,
            `id_divisi` INT(11) NULL,
            `tgl_mulai` DATE NULL,
            `tgl_selesai` DATE NULL,
            `nilai_kontrak_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `anggaran_biaya_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `manajer_proyek` VARCHAR(120) NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'AKTIF',
            `keterangan` TEXT NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            `updated_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_acc_proyek_kode` (`kode_proyek`),
            KEY `idx_acc_proyek_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 3. FOB (Free On Board)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_fob` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `kode_fob` VARCHAR(30) NOT NULL,
            `nama_fob` VARCHAR(120) NOT NULL,
            `keterangan` VARCHAR(255) NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_acc_fob_kode` (`kode_fob`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 4. Konfigurasi Sales / Tenaga Penjual (terhubung ke pengguna.pengguna_id)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_sales_config` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_pengguna` INT(11) NOT NULL,
            `kode_sales` VARCHAR(30) NULL,
            `id_divisi` INT(11) NULL,
            `komisi_dasar` VARCHAR(20) NOT NULL DEFAULT 'OMSET',
            `komisi_persen` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            `target_bulanan_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `is_sales_aktif` TINYINT(1) NOT NULL DEFAULT 1,
            `updated_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_acc_sales_user` (`id_pengguna`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 5. Transaksi Berulang (Recurring Templates)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_recurring_template` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `nama_template` VARCHAR(160) NOT NULL,
            `jenis_transaksi` VARCHAR(30) NOT NULL DEFAULT 'JURNAL_UMUM',
            `frekuensi` VARCHAR(20) NOT NULL DEFAULT 'BULANAN',
            `tgl_mulai` DATE NOT NULL,
            `tgl_berikutnya` DATE NOT NULL,
            `tgl_terakhir_jalan` DATE NULL,
            `jumlah_eksekusi` INT(11) NOT NULL DEFAULT 0,
            `id_divisi` INT(11) NULL,
            `id_proyek` INT(11) NULL,
            `total_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `payload_json` LONGTEXT NULL,
            `keterangan` VARCHAR(255) NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_rec_next` (`is_active`, `tgl_berikutnya`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 6. Persetujuan Transaksi (Approval Rules & Requests)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_approval_rule` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `nama_aturan` VARCHAR(140) NOT NULL,
            `modul_dokumen` VARCHAR(40) NOT NULL,
            `min_nominal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `approver_user_id` INT(11) NULL,
            `approver_nama` VARCHAR(120) NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_approval_request` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_pengajuan` VARCHAR(40) NOT NULL,
            `modul_dokumen` VARCHAR(40) NOT NULL,
            `ref_id` INT(11) NULL,
            `ref_no` VARCHAR(60) NULL,
            `tgl_pengajuan` DATE NOT NULL,
            `nominal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `keterangan` TEXT NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'PENDING',
            `requested_by` INT(11) NULL,
            `requested_nama` VARCHAR(120) NULL,
            `approved_by` INT(11) NULL,
            `approved_nama` VARCHAR(120) NULL,
            `approved_at` DATETIME NULL,
            `catatan_approver` VARCHAR(255) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_app_status` (`status`, `tgl_pengajuan`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 6b. Granular Accounting RBAC / Segregation of Duties (`acc_user_role`)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_user_role` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `pengguna_id` INT(11) NOT NULL,
            `role_code` ENUM('ADMIN','MANAGER','SUPERVISOR','STAFF_AR','STAFF_AP','KASIR','STAFF_TAX','AUDITOR') NOT NULL DEFAULT 'STAFF_AR',
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `catatan` VARCHAR(200) NULL,
            `updated_by` INT(11) NULL,
            `updated_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_acc_ur_uid` (`pengguna_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 7. Anggaran (Budgeting)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_anggaran_header` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `kode_anggaran` VARCHAR(40) NOT NULL,
            `nama_anggaran` VARCHAR(160) NOT NULL,
            `tahun` INT(4) NOT NULL,
            `id_divisi` INT(11) NULL,
            `id_departemen` INT(11) NULL,
            `id_proyek` INT(11) NULL,
            `catatan` VARCHAR(255) NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'AKTIF',
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_bud_yr` (`tahun`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_anggaran_detail` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_anggaran` INT(11) NOT NULL,
            `id_coa` INT(11) NOT NULL,
            `bln_1` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `bln_2` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `bln_3` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `bln_4` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `bln_5` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `bln_6` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `bln_7` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `bln_8` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `bln_9` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `bln_10` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `bln_11` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `bln_12` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `total_tahun` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_acc_bud_coa` (`id_anggaran`, `id_coa`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 8. Giro / Cek Mundur (Post-Dated Cheque)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_giro` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_dokumen` VARCHAR(40) NOT NULL,
            `jenis_giro` VARCHAR(20) NOT NULL DEFAULT 'MASUK',
            `no_giro` VARCHAR(60) NOT NULL,
            `nama_bank_giro` VARCHAR(100) NULL,
            `tgl_terima` DATE NOT NULL,
            `tgl_jatuh_tempo` DATE NOT NULL,
            `tgl_cair` DATE NULL,
            `tipe_pihak` VARCHAR(20) NULL,
            `id_pihak` INT(11) NULL,
            `nama_pihak` VARCHAR(180) NOT NULL,
            `id_coa_bank` INT(11) NOT NULL,
            `id_coa_kliring` INT(11) NOT NULL,
            `id_coa_lawan` INT(11) NOT NULL,
            `currency_code` VARCHAR(10) NOT NULL DEFAULT 'IDR',
            `kurs` DECIMAL(18,4) NOT NULL DEFAULT 1.0000,
            `nominal_orig` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `nominal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `status` VARCHAR(20) NOT NULL DEFAULT 'OPEN',
            `id_jurnal_awal` INT(11) NULL,
            `id_jurnal_cair` INT(11) NULL,
            `keterangan` VARCHAR(255) NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_giro_status` (`jenis_giro`, `status`, `tgl_jatuh_tempo`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 9. Penomoran Seri Faktur Pajak (NSFP)
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_nsfp` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `tahun_pajak` INT(4) NOT NULL,
            `no_surat_djp` VARCHAR(80) NULL,
            `tgl_jatah` DATE NULL,
            `nomor_awal` VARCHAR(30) NOT NULL,
            `nomor_akhir` VARCHAR(30) NOT NULL,
            `nomor_terakhir_dipakai` VARCHAR(30) NULL,
            `jumlah_kuota` INT(11) NOT NULL DEFAULT 0,
            `jumlah_terpakai` INT(11) NOT NULL DEFAULT 0,
            `status` VARCHAR(20) NOT NULL DEFAULT 'AKTIF',
            `catatan` VARCHAR(255) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // Ensure id_departemen & id_proyek on existing transaction tables (non-destructive)
        $this->_ensureColumns('acc_jurnal_header', [
            'id_departemen' => 'INT(11) NULL AFTER `id_divisi`',
            'id_proyek'     => 'INT(11) NULL AFTER `id_departemen`',
        ]);
        $this->_ensureColumns('acc_jurnal_detail', [
            'id_departemen' => 'INT(11) NULL AFTER `id_divisi`',
            'id_proyek'     => 'INT(11) NULL AFTER `id_departemen`',
        ]);
        $this->_ensureColumns('acc_divisi', [
            'alamat'     => 'VARCHAR(255) NULL',
            'kota'       => 'VARCHAR(80) NULL',
            'keterangan' => 'VARCHAR(255) NULL',
        ]);

        // Seed default FOB & Departemen if empty
        if ($this->_tableExists('acc_fob') && $db->count_all('acc_fob') == 0) {
            $now = date('Y-m-d H:i:s');
            $db->insert_batch('acc_fob', [
                ['kode_fob' => 'SHIPPING_POINT', 'nama_fob' => 'FOB Shipping Point (Gudang Penjual)', 'keterangan' => 'Hak milik & ongkir ditanggung pembeli sejak keluar gudang', 'is_active' => 1, 'created_at' => $now],
                ['kode_fob' => 'DESTINATION',    'nama_fob' => 'FOB Destination (Gudang Pembeli)',   'keterangan' => 'Hak milik & tanggung jawab pengiriman sampai lokasi pembeli', 'is_active' => 1, 'created_at' => $now],
                ['kode_fob' => 'CIF',            'nama_fob' => 'CIF (Cost, Insurance & Freight)',    'keterangan' => 'Impor termasuk biaya kapal & asuransi ke pelabuhan tujuan', 'is_active' => 1, 'created_at' => $now],
                ['kode_fob' => 'EXW',            'nama_fob' => 'EXW (Ex Works)',                     'keterangan' => 'Pembeli menjemput barang langsung di pabrik/gudang', 'is_active' => 1, 'created_at' => $now],
            ]);
        }
        if ($this->_tableExists('acc_departemen') && $db->count_all('acc_departemen') == 0) {
            $now = date('Y-m-d H:i:s');
            $db->insert_batch('acc_departemen', [
                ['kode_departemen' => 'DEPT-FIN', 'nama_departemen' => 'Finance, Accounting & Tax', 'is_active' => 1, 'created_at' => $now],
                ['kode_departemen' => 'DEPT-MKT', 'nama_departemen' => 'Sales & Marketing',         'is_active' => 1, 'created_at' => $now],
                ['kode_departemen' => 'DEPT-OPS', 'nama_departemen' => 'Operasional & Gudang',      'is_active' => 1, 'created_at' => $now],
                ['kode_departemen' => 'DEPT-TEC', 'nama_departemen' => 'Teknisi & After Sales',     'is_active' => 1, 'created_at' => $now],
                ['kode_departemen' => 'DEPT-HRG', 'nama_departemen' => 'HRD & General Affairs',     'is_active' => 1, 'created_at' => $now],
            ]);
        }

        $db->db_debug        = $origDebug;
        self::$tablesChecked = true;
        return true;
    }

    /* ==================== CABANG / DIVISI & DEPARTEMEN ==================== */

    public function getDivisiList($onlyActive = false)
    {
        if (!$this->_tableExists('acc_divisi')) return [];
        if ($onlyActive) $this->db->where('is_active', 1);
        return $this->db->order_by('kode_divisi', 'ASC')->get('acc_divisi')->result();
    }

    public function saveDivisi(array $d)
    {
        $id   = (int) ($d['id'] ?? 0);
        $kode = strtoupper(trim((string) ($d['kode_divisi'] ?? '')));
        $nama = trim((string) ($d['nama_divisi'] ?? ''));
        if ($kode === '' || $nama === '') {
            return ['ok' => false, 'error' => 'Kode dan Nama Cabang/Divisi wajib diisi.'];
        }
        $payload = [
            'kode_divisi' => $kode,
            'nama_divisi' => $nama,
            'alamat'      => trim((string) ($d['alamat'] ?? '')) ?: null,
            'kota'        => trim((string) ($d['kota'] ?? '')) ?: null,
            'keterangan'  => trim((string) ($d['keterangan'] ?? '')) ?: null,
            'is_active'   => isset($d['is_active']) && (string) $d['is_active'] === '0' ? 0 : 1,
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('acc_divisi', $payload);
            return ['ok' => true, 'id' => $id];
        }
        $exists = $this->db->where('kode_divisi', $kode)->count_all_results('acc_divisi');
        if ($exists > 0) return ['ok' => false, 'error' => 'Kode cabang sudah digunakan.'];
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('acc_divisi', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function getDepartemenList($onlyActive = false)
    {
        if (!$this->_tableExists('acc_departemen')) return [];
        if ($onlyActive) $this->db->where('is_active', 1);
        return $this->db->order_by('kode_departemen', 'ASC')->get('acc_departemen')->result();
    }

    public function saveDepartemen(array $d)
    {
        $id   = (int) ($d['id'] ?? 0);
        $kode = strtoupper(trim((string) ($d['kode_departemen'] ?? '')));
        $nama = trim((string) ($d['nama_departemen'] ?? ''));
        if ($kode === '' || $nama === '') {
            return ['ok' => false, 'error' => 'Kode dan Nama Departemen wajib diisi.'];
        }
        $payload = [
            'kode_departemen'   => $kode,
            'nama_departemen'   => $nama,
            'kepala_departemen' => trim((string) ($d['kepala_departemen'] ?? '')) ?: null,
            'keterangan'        => trim((string) ($d['keterangan'] ?? '')) ?: null,
            'is_active'         => isset($d['is_active']) && (string) $d['is_active'] === '0' ? 0 : 1,
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('acc_departemen', $payload);
            return ['ok' => true, 'id' => $id];
        }
        if ($this->db->where('kode_departemen', $kode)->count_all_results('acc_departemen') > 0) {
            return ['ok' => false, 'error' => 'Kode departemen sudah digunakan.'];
        }
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('acc_departemen', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    /* ==================== SYARAT PEMBAYARAN, PENGIRIMAN, FOB, PAJAK, SALES ==================== */

    public function getSyaratList()
    {
        if (!$this->_tableExists('syarat_pembayaran')) return [];
        return $this->db->where('status', 1)->order_by('id_syarat_pembayaran', 'ASC')->get('syarat_pembayaran')->result();
    }

    public function saveSyarat(array $d)
    {
        if (!$this->_tableExists('syarat_pembayaran')) {
            return ['ok' => false, 'error' => 'Tabel syarat_pembayaran tidak ditemukan.'];
        }
        $id   = (int) ($d['id_syarat_pembayaran'] ?? 0);
        $nama = trim((string) ($d['nama_syarat'] ?? ''));
        $hari = max(0, (int) ($d['lama_hari'] ?? 0));
        if ($nama === '') return ['ok' => false, 'error' => 'Nama syarat pembayaran wajib diisi.'];

        // Detect actual columns of Office syarat_pembayaran safely
        $cols = $this->db->list_fields('syarat_pembayaran');
        $payload = ['status' => 1];
        foreach (['nama_syarat_pembayaran', 'syarat_pembayaran', 'nama_syarat', 'nama', 'keterangan'] as $c) {
            if (in_array($c, $cols, true)) { $payload[$c] = $nama; break; }
        }
        foreach (['lama_hari', 'jumlah_hari', 'hari', 'termin_hari', 'nilai'] as $c) {
            if (in_array($c, $cols, true)) { $payload[$c] = $hari; break; }
        }
        if ($id > 0) {
            $this->db->where('id_syarat_pembayaran', $id)->update('syarat_pembayaran', $payload);
            return ['ok' => true, 'id' => $id];
        }
        $this->db->insert('syarat_pembayaran', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function deleteSyarat($id)
    {
        if (!$this->_tableExists('syarat_pembayaran')) return false;
        return $this->db->where('id_syarat_pembayaran', (int) $id)->update('syarat_pembayaran', ['status' => 2]);
    }

    public function getEkspedisiList()
    {
        if (!$this->_tableExists('ekspedisi')) return [];
        return $this->db->where('status', 1)->order_by('nama_ekspedisi', 'ASC')->get('ekspedisi')->result();
    }

    public function saveEkspedisi(array $d)
    {
        if (!$this->_tableExists('ekspedisi')) return ['ok' => false, 'error' => 'Tabel ekspedisi tidak ditemukan.'];
        $id   = (int) ($d['id_ekspedisi'] ?? 0);
        $nama = trim((string) ($d['nama_ekspedisi'] ?? ''));
        if ($nama === '') return ['ok' => false, 'error' => 'Nama jasa pengiriman wajib diisi.'];
        $cols = $this->db->list_fields('ekspedisi');
        $payload = ['nama_ekspedisi' => $nama, 'status' => 1];
        if (in_array('alamat', $cols, true) && isset($d['alamat'])) $payload['alamat'] = trim((string) $d['alamat']);
        if (in_array('no_telp', $cols, true) && isset($d['no_telp'])) $payload['no_telp'] = trim((string) $d['no_telp']);
        if (in_array('pph23', $cols, true) && isset($d['pph23'])) $payload['pph23'] = trim((string) $d['pph23']);
        if ($id > 0) {
            $this->db->where('id_ekspedisi', $id)->update('ekspedisi', $payload);
            return ['ok' => true, 'id' => $id];
        }
        $this->db->insert('ekspedisi', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function getFobList()
    {
        if (!$this->_tableExists('acc_fob')) return [];
        return $this->db->order_by('kode_fob', 'ASC')->get('acc_fob')->result();
    }

    public function saveFob(array $d)
    {
        $id   = (int) ($d['id'] ?? 0);
        $kode = strtoupper(trim((string) ($d['kode_fob'] ?? '')));
        $nama = trim((string) ($d['nama_fob'] ?? ''));
        if ($kode === '' || $nama === '') return ['ok' => false, 'error' => 'Kode dan Nama FOB wajib diisi.'];
        $payload = [
            'kode_fob'   => $kode,
            'nama_fob'   => $nama,
            'keterangan' => trim((string) ($d['keterangan'] ?? '')) ?: null,
            'is_active'  => isset($d['is_active']) && (string) $d['is_active'] === '0' ? 0 : 1,
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('acc_fob', $payload);
            return ['ok' => true, 'id' => $id];
        }
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('acc_fob', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function getTarifPajakList()
    {
        if (!$this->_tableExists('tarif_pajak')) return [];
        return $this->db->where('status', 1)->order_by('id_tarif_pajak', 'ASC')->get('tarif_pajak')->result();
    }

    public function saveTarifPajak(array $d)
    {
        if (!$this->_tableExists('tarif_pajak')) return ['ok' => false, 'error' => 'Tabel tarif_pajak tidak ditemukan.'];
        $id   = (int) ($d['id_tarif_pajak'] ?? 0);
        $nama = trim((string) ($d['nama_pajak'] ?? ''));
        $rate = (float) ($d['tarif'] ?? 0);
        if ($nama === '') return ['ok' => false, 'error' => 'Nama pajak wajib diisi.'];
        $cols = $this->db->list_fields('tarif_pajak');
        $payload = ['status' => 1];
        foreach (['nama_tarif_pajak', 'nama_pajak', 'nama', 'tarif_pajak'] as $c) {
            if (in_array($c, $cols, true)) { $payload[$c] = $nama; break; }
        }
        foreach (['persentase', 'tarif', 'nilai', 'rate'] as $c) {
            if (in_array($c, $cols, true)) { $payload[$c] = $rate; break; }
        }
        if ($id > 0) {
            $this->db->where('id_tarif_pajak', $id)->update('tarif_pajak', $payload);
            return ['ok' => true, 'id' => $id];
        }
        $this->db->insert('tarif_pajak', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function getSalesTeamList()
    {
        if (!$this->_tableExists('pengguna')) return [];
        return $this->db->select('p.pengguna_id, p.nama, p.email, sc.id AS config_id, sc.kode_sales, sc.id_divisi, sc.komisi_dasar, sc.komisi_persen, sc.target_bulanan_idr, sc.is_sales_aktif, dv.nama_divisi')
            ->from('pengguna p')
            ->join('acc_sales_config sc', 'sc.id_pengguna = p.pengguna_id', 'left')
            ->join('acc_divisi dv', 'dv.id = sc.id_divisi', 'left')
            ->where('p.status', 1)
            ->order_by('p.nama', 'ASC')
            ->get()->result();
    }

    public function saveSalesConfig(array $d)
    {
        $idPengguna = (int) ($d['id_pengguna'] ?? 0);
        if ($idPengguna <= 0) return ['ok' => false, 'error' => 'Karyawan wajib dipilih.'];
        $payload = [
            'id_pengguna'        => $idPengguna,
            'kode_sales'         => trim((string) ($d['kode_sales'] ?? '')) ?: ('SLS-' . $idPengguna),
            'id_divisi'          => !empty($d['id_divisi']) ? (int) $d['id_divisi'] : null,
            'komisi_dasar'       => in_array(strtoupper((string) ($d['komisi_dasar'] ?? '')), ['OMSET', 'LABA_KOTOR', 'PELUNASAN'], true) ? strtoupper((string) $d['komisi_dasar']) : 'OMSET',
            'komisi_persen'      => round(max(0, min(100, (float) ($d['komisi_persen'] ?? 0))), 2),
            'target_bulanan_idr' => round(max(0, (float) ($d['target_bulanan_idr'] ?? 0)), 2),
            'is_sales_aktif'     => isset($d['is_sales_aktif']) && (string) $d['is_sales_aktif'] === '0' ? 0 : 1,
            'updated_at'         => date('Y-m-d H:i:s'),
        ];
        $ex = $this->db->where('id_pengguna', $idPengguna)->get('acc_sales_config')->row();
        if ($ex) {
            $this->db->where('id', (int) $ex->id)->update('acc_sales_config', $payload);
            return ['ok' => true, 'id' => (int) $ex->id];
        }
        $this->db->insert('acc_sales_config', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function getActivityLogs($filters = [])
    {
        $dari    = trim((string) ($filters['tgl_dari'] ?? '')) ?: date('Y-m-01');
        $sampai  = trim((string) ($filters['tgl_sampai'] ?? '')) ?: date('Y-m-d');
        $keyword = trim((string) ($filters['keyword'] ?? ''));

        $rows = [];
        if ($this->_tableExists('acc_jurnal_header')) {
            $this->db->select("jh.created_at AS waktu, COALESCE(p.nama, 'System') AS user_nama, CONCAT('JURNAL:', jh.sumber_modul) AS modul, CONCAT(jh.no_jurnal, ' [', jh.status, '] — ', COALESCE(jh.deskripsi, '-'), ' (Rp ', FORMAT(jh.total_debit_idr, 0), ')') AS keterangan", false)
                ->from('acc_jurnal_header jh')
                ->join('pengguna p', 'p.pengguna_id = jh.created_by', 'left')
                ->where('jh.tgl_jurnal >=', $dari)
                ->where('jh.tgl_jurnal <=', $sampai);
            if ($keyword !== '') {
                $this->db->group_start()
                    ->like('jh.no_jurnal', $keyword)
                    ->or_like('jh.deskripsi', $keyword)
                    ->or_like('jh.sumber_modul', $keyword)
                    ->or_like('p.nama', $keyword)
                    ->group_end();
            }
            $jRows = $this->db->order_by('jh.id', 'DESC')->limit(150)->get()->result();
            foreach ($jRows as $jr) {
                $rows[] = $jr;
            }
        }
        if ($this->_tableExists('log')) {
            $cols = $this->db->list_fields('log');
            $timeCol = in_array('tgl', $cols, true) ? 'lg.tgl' : (in_array('created_at', $cols, true) ? 'lg.created_at' : null);
            $selTime = $timeCol ? "{$timeCol} AS waktu" : "NOW() AS waktu";
            $this->db->select("{$selTime}, COALESCE(p.nama, 'System') AS user_nama, lg.jenis_aksi AS modul, lg.keterangan", false)
                ->from('log lg')
                ->join('pengguna p', 'p.pengguna_id = lg.pengguna_id', 'left');
            if ($timeCol) {
                $this->db->where("DATE({$timeCol}) >=", $dari)->where("DATE({$timeCol}) <=", $sampai);
            }
            if ($keyword !== '') {
                $this->db->group_start()
                    ->like('lg.jenis_aksi', $keyword)
                    ->or_like('lg.keterangan', $keyword)
                    ->or_like('p.nama', $keyword)
                    ->group_end();
            } else {
                $this->db->group_start()
                    ->like('lg.jenis_aksi', 'Jurnal')
                    ->or_like('lg.jenis_aksi', 'Invoice')
                    ->or_like('lg.jenis_aksi', 'Pembelian')
                    ->or_like('lg.jenis_aksi', 'Kas')
                    ->or_like('lg.jenis_aksi', 'Pajak')
                    ->or_like('lg.jenis_aksi', 'Aset')
                    ->or_like('lg.jenis_aksi', 'Periode')
                    ->or_like('lg.jenis_aksi', 'Beban')
                    ->or_like('lg.jenis_aksi', 'Stok')
                    ->or_like('lg.jenis_aksi', 'Proyek')
                    ->or_like('lg.jenis_aksi', 'Giro')
                    ->or_like('lg.jenis_aksi', 'Anggaran')
                    ->or_like('lg.jenis_aksi', 'POS')
                    ->or_like('lg.jenis_aksi', 'Manufaktur')
                    ->or_like('lg.jenis_aksi', 'Persetujuan')
                    ->or_like('lg.jenis_aksi', 'Revaluasi')
                    ->or_like('lg.jenis_aksi', 'Tutup Buku')
                    ->or_like('lg.jenis_aksi', 'Akhir Bulan')
                    ->or_like('lg.jenis_aksi', 'Saldo Awal')
                    ->or_like('lg.jenis_aksi', 'Kurs')
                    ->or_like('lg.jenis_aksi', 'COA')
                    ->or_like('lg.jenis_aksi', 'Preferensi')
                    ->or_like('lg.jenis_aksi', 'Payroll')
                    ->or_like('lg.jenis_aksi', 'Kasbon')
                    ->or_like('lg.jenis_aksi', 'Uang Muka')
                    ->or_like('lg.jenis_aksi', 'Rekonsiliasi')
                    ->or_like('lg.jenis_aksi', 'Role')
                    ->group_end();
            }
            $lRows = $this->db->order_by('lg.log_id', 'DESC')->limit(150)->get()->result();
            foreach ($lRows as $lr) {
                $rows[] = $lr;
            }
        }
        usort($rows, function ($a, $b) {
            return strcmp((string) ($b->waktu ?? ''), (string) ($a->waktu ?? ''));
        });
        return array_slice($rows, 0, 200);
    }

    /* ==================== PROYEK ==================== */

    public function getProyekList($status = '', $tglDari = '', $tglSampai = '')
    {
        if (!$this->_tableExists('acc_proyek')) return [];
        $this->db->select('pr.*, dv.nama_divisi')
            ->from('acc_proyek pr')
            ->join('acc_divisi dv', 'dv.id = pr.id_divisi', 'left');
        if ($status !== '') {
            $this->db->where('pr.status', $status);
        }
        $rows = $this->db->order_by('pr.id', 'DESC')->get()->result();
        $hasProyCol = $this->_colExists('acc_jurnal_detail', 'id_proyek');
        foreach ($rows as $r) {
            $r->realisasi_pendapatan = 0.0;
            $r->realisasi_biaya      = 0.0;
            if ($hasProyCol) {
                $qb = $this->db->select("
                    COALESCE(SUM(CASE WHEN c.tipe_akun IN ('PENDAPATAN','PENDAPATAN_LAIN') THEN jd.kredit_idr - jd.debit_idr ELSE 0 END), 0) AS rev,
                    COALESCE(SUM(CASE WHEN c.tipe_akun IN ('HPP','BEBAN','BEBAN_LAIN') THEN jd.debit_idr - jd.kredit_idr ELSE 0 END), 0) AS exp
                ", false)
                    ->from('acc_jurnal_detail jd')
                    ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
                    ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
                    ->where('jh.status', 'POSTED')
                    ->where('jh.sumber_modul !=', 'YEAR_END_CLOSING')
                    ->where('jd.id_proyek', (int) $r->id);
                if ($tglDari !== '') {
                    $qb->where('jh.tgl_jurnal >=', $tglDari);
                }
                if ($tglSampai !== '') {
                    $qb->where('jh.tgl_jurnal <=', $tglSampai);
                }
                $q = $qb->get()->row();
                if ($q) {
                    $r->realisasi_pendapatan = round((float) $q->rev, 2);
                    $r->realisasi_biaya      = round((float) $q->exp, 2);
                }
            }
            $r->laba_proyek = round($r->realisasi_pendapatan - $r->realisasi_biaya, 2);
        }
        return $rows;
    }

    public function saveProyek(array $d, $userId)
    {
        $id   = (int) ($d['id'] ?? 0);
        $kode = strtoupper(trim((string) ($d['kode_proyek'] ?? '')));
        $nama = trim((string) ($d['nama_proyek'] ?? ''));
        if ($kode === '' || $nama === '') return ['ok' => false, 'error' => 'Kode dan Nama Proyek wajib diisi.'];
        $idCust = (int) ($d['id_customer'] ?? 0);
        $namaPel = trim((string) ($d['nama_pelanggan'] ?? ''));
        if ($idCust > 0 && $namaPel === '' && $this->_tableExists('customer')) {
            $c = $this->db->select('nama_customer')->where('id_customer', $idCust)->get('customer')->row();
            if ($c) $namaPel = (string) $c->nama_customer;
        }
        $now = date('Y-m-d H:i:s');
        $payload = [
            'kode_proyek'        => $kode,
            'nama_proyek'        => $nama,
            'id_customer'        => $idCust > 0 ? $idCust : null,
            'nama_pelanggan'     => $namaPel ?: null,
            'id_divisi'          => !empty($d['id_divisi']) ? (int) $d['id_divisi'] : null,
            'tgl_mulai'          => !empty($d['tgl_mulai']) ? $d['tgl_mulai'] : null,
            'tgl_selesai'        => !empty($d['tgl_selesai']) ? $d['tgl_selesai'] : null,
            'nilai_kontrak_idr'  => round(max(0, (float) ($d['nilai_kontrak_idr'] ?? 0)), 2),
            'anggaran_biaya_idr' => round(max(0, (float) ($d['anggaran_biaya_idr'] ?? 0)), 2),
            'manajer_proyek'     => trim((string) ($d['manajer_proyek'] ?? '')) ?: null,
            'status'             => in_array(strtoupper((string) ($d['status'] ?? '')), ['AKTIF', 'SELESAI', 'DITUNDA', 'BATAL'], true) ? strtoupper((string) $d['status']) : 'AKTIF',
            'keterangan'         => trim((string) ($d['keterangan'] ?? '')) ?: null,
            'updated_at'         => $now,
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('acc_proyek', $payload);
            return ['ok' => true, 'id' => $id];
        }
        if ($this->db->where('kode_proyek', $kode)->count_all_results('acc_proyek') > 0) {
            return ['ok' => false, 'error' => 'Kode proyek sudah digunakan.'];
        }
        $payload['created_by'] = (int) $userId;
        $payload['created_at'] = $now;
        $this->db->insert('acc_proyek', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    /* ==================== ANGGARAN (BUDGETING) ==================== */

    public function getAnggaranList($tahun = 0)
    {
        if (!$this->_tableExists('acc_anggaran_header')) return [];
        $this->db->select('h.*, dv.nama_divisi, dp.nama_departemen, pr.nama_proyek, COALESCE(SUM(d.total_tahun), 0) AS grand_total', false)
            ->from('acc_anggaran_header h')
            ->join('acc_anggaran_detail d', 'd.id_anggaran = h.id', 'left')
            ->join('acc_divisi dv', 'dv.id = h.id_divisi', 'left')
            ->join('acc_departemen dp', 'dp.id = h.id_departemen', 'left')
            ->join('acc_proyek pr', 'pr.id = h.id_proyek', 'left')
            ->group_by('h.id');
        if ((int) $tahun > 0) {
            $this->db->where('h.tahun', (int) $tahun);
        }
        return $this->db->order_by('h.tahun', 'DESC')->order_by('h.id', 'DESC')->get()->result();
    }

    public function getAnggaranDetail($idAnggaran)
    {
        $h = $this->db->where('id', (int) $idAnggaran)->get('acc_anggaran_header')->row();
        if (!$h) return null;
        $lines = $this->db->select('d.*, c.kode_akun, c.nama_akun, c.tipe_akun')
            ->from('acc_anggaran_detail d')
            ->join('acc_coa c', 'c.id = d.id_coa', 'inner')
            ->where('d.id_anggaran', (int) $idAnggaran)
            ->order_by('c.kode_akun', 'ASC')
            ->get()->result();
        $h->lines = $lines;
        return $h;
    }

    public function saveAnggaran(array $header, array $lines, $userId)
    {
        $id    = (int) ($header['id'] ?? 0);
        $tahun = (int) ($header['tahun'] ?? date('Y'));
        $nama  = trim((string) ($header['nama_anggaran'] ?? ''));
        if ($nama === '' || $tahun < 2020 || $tahun > 2050) {
            return ['ok' => false, 'error' => 'Nama anggaran dan tahun valid wajib diisi.'];
        }
        $kode = strtoupper(trim((string) ($header['kode_anggaran'] ?? ''))) ?: ('BDG-' . $tahun . '-' . date('His'));
        $this->db->trans_begin();
        $hPayload = [
            'kode_anggaran' => $kode,
            'nama_anggaran' => $nama,
            'tahun'         => $tahun,
            'id_divisi'     => !empty($header['id_divisi']) ? (int) $header['id_divisi'] : null,
            'id_departemen' => !empty($header['id_departemen']) ? (int) $header['id_departemen'] : null,
            'id_proyek'     => !empty($header['id_proyek']) ? (int) $header['id_proyek'] : null,
            'catatan'       => trim((string) ($header['catatan'] ?? '')) ?: null,
            'status'        => 'AKTIF',
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('acc_anggaran_header', $hPayload);
            $this->db->where('id_anggaran', $id)->delete('acc_anggaran_detail');
        } else {
            $hPayload['created_by'] = (int) $userId;
            $hPayload['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('acc_anggaran_header', $hPayload);
            $id = (int) $this->db->insert_id();
        }

        $batch = [];
        foreach ($lines as $ln) {
            $idCoa = (int) ($ln['id_coa'] ?? 0);
            if ($idCoa <= 0) continue;
            $row = ['id_anggaran' => $id, 'id_coa' => $idCoa];
            $sum = 0.0;
            for ($m = 1; $m <= 12; $m++) {
                $v = round((float) ($ln['bln_' . $m] ?? 0), 2);
                $row['bln_' . $m] = $v;
                $sum = round($sum + $v, 2);
            }
            $row['total_tahun'] = $sum;
            $batch[] = $row;
        }
        if (!empty($batch)) {
            $this->db->insert_batch('acc_anggaran_detail', $batch);
        }
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan anggaran.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $id, 'kode_anggaran' => $kode];
    }

    public function getBudgetVsActual($tahun, $bulanDari = 1, $bulanSampai = 12, $idDivisi = 0)
    {
        $tahun       = (int) $tahun ?: (int) date('Y');
        $bulanDari   = max(1, min(12, (int) $bulanDari));
        $bulanSampai = max($bulanDari, min(12, (int) $bulanSampai));

        $sumExprParts = [];
        for ($m = $bulanDari; $m <= $bulanSampai; $m++) {
            $sumExprParts[] = "d.bln_{$m}";
        }
        $sumExpr = implode(' + ', $sumExprParts);

        $budgetMap = [];
        if ($this->_tableExists('acc_anggaran_header') && $this->_tableExists('acc_anggaran_detail')) {
            $this->db->select("d.id_coa, c.kode_akun, c.nama_akun, c.tipe_akun, SUM({$sumExpr}) AS budget_idr", false)
                ->from('acc_anggaran_detail d')
                ->join('acc_anggaran_header h', 'h.id = d.id_anggaran', 'inner')
                ->join('acc_coa c', 'c.id = d.id_coa', 'inner')
                ->where('h.tahun', $tahun)
                ->where('h.status', 'AKTIF')
                ->group_by('d.id_coa, c.kode_akun, c.nama_akun, c.tipe_akun');
            if ((int) $idDivisi > 0) {
                $this->db->where('h.id_divisi', (int) $idDivisi);
            }
            foreach ($this->db->get()->result() as $br) {
                $budgetMap[(int) $br->id_coa] = [
                    'id_coa'     => (int) $br->id_coa,
                    'kode_akun'  => (string) $br->kode_akun,
                    'nama_akun'  => (string) $br->nama_akun,
                    'tipe_akun'  => (string) $br->tipe_akun,
                    'budget_idr' => round((float) $br->budget_idr, 2),
                    'actual_idr' => 0.0,
                ];
            }
        }

        $tglDari   = sprintf('%04d-%02d-01', $tahun, $bulanDari);
        $tglSampai = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $tahun, $bulanSampai)));
        $this->db->select("c.id AS id_coa, c.kode_akun, c.nama_akun, c.tipe_akun,
            COALESCE(SUM(CASE WHEN c.tipe_akun IN ('PENDAPATAN','PENDAPATAN_LAIN') THEN jd.kredit_idr - jd.debit_idr ELSE jd.debit_idr - jd.kredit_idr END), 0) AS actual_idr", false)
            ->from('acc_jurnal_detail jd')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
            ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
            ->where('jh.status', 'POSTED')
            ->where('jh.sumber_modul !=', 'YEAR_END_CLOSING')
            ->where("NOT EXISTS (SELECT 1 FROM acc_jurnal_header jyc WHERE jyc.id = jh.reversal_of_id AND jyc.sumber_modul = 'YEAR_END_CLOSING')", null, false)
            ->where('c.kategori_laporan', 'LABA_RUGI')
            ->where('jh.tgl_jurnal >=', $tglDari)
            ->where('jh.tgl_jurnal <=', $tglSampai)
            ->group_by('c.id, c.kode_akun, c.nama_akun, c.tipe_akun');
        if ((int) $idDivisi > 0 && $this->_colExists('acc_jurnal_detail', 'id_divisi')) {
            $this->db->where('jd.id_divisi', (int) $idDivisi);
        }
        foreach ($this->db->get()->result() as $ar) {
            $cid = (int) $ar->id_coa;
            if (!isset($budgetMap[$cid])) {
                $budgetMap[$cid] = [
                    'id_coa'     => $cid,
                    'kode_akun'  => (string) $ar->kode_akun,
                    'nama_akun'  => (string) $ar->nama_akun,
                    'tipe_akun'  => (string) $ar->tipe_akun,
                    'budget_idr' => 0.0,
                    'actual_idr' => 0.0,
                ];
            }
            $budgetMap[$cid]['actual_idr'] = round((float) $ar->actual_idr, 2);
        }

        $rows = array_values($budgetMap);
        usort($rows, function ($a, $b) { return strcmp($a['kode_akun'], $b['kode_akun']); });
        $totB = 0.0; $totA = 0.0;
        $pnl = [
            'pendapatan_budget' => 0.0, 'pendapatan_actual' => 0.0,
            'hpp_budget'        => 0.0, 'hpp_actual'        => 0.0,
            'beban_budget'      => 0.0, 'beban_actual'      => 0.0,
        ];
        foreach ($rows as &$r) {
            $var = round($r['actual_idr'] - $r['budget_idr'], 2);
            $r['variance_idr']  = $var;
            $r['realisasi_pct'] = $r['budget_idr'] > 0 ? round(($r['actual_idr'] / $r['budget_idr']) * 100, 1) : 0.0;
            $isRev = in_array($r['tipe_akun'], ['PENDAPATAN', 'PENDAPATAN_LAIN'], true);
            if (abs($var) <= 0.01) {
                $r['status_varians'] = 'ON_BUDGET';
            } elseif ($isRev) {
                $r['status_varians'] = $var > 0 ? 'FAVORABLE' : 'UNFAVORABLE';
            } else {
                $r['status_varians'] = $var < 0 ? 'FAVORABLE' : 'UNFAVORABLE';
            }
            if ($isRev) {
                $pnl['pendapatan_budget'] = round($pnl['pendapatan_budget'] + $r['budget_idr'], 2);
                $pnl['pendapatan_actual'] = round($pnl['pendapatan_actual'] + $r['actual_idr'], 2);
            } elseif ($r['tipe_akun'] === 'HPP') {
                $pnl['hpp_budget'] = round($pnl['hpp_budget'] + $r['budget_idr'], 2);
                $pnl['hpp_actual'] = round($pnl['hpp_actual'] + $r['actual_idr'], 2);
            } else {
                $pnl['beban_budget'] = round($pnl['beban_budget'] + $r['budget_idr'], 2);
                $pnl['beban_actual'] = round($pnl['beban_actual'] + $r['actual_idr'], 2);
            }
            $totB = round($totB + $r['budget_idr'], 2);
            $totA = round($totA + $r['actual_idr'], 2);
        }
        unset($r);
        $pnl['laba_bersih_budget']   = round($pnl['pendapatan_budget'] - $pnl['hpp_budget'] - $pnl['beban_budget'], 2);
        $pnl['laba_bersih_actual']   = round($pnl['pendapatan_actual'] - $pnl['hpp_actual'] - $pnl['beban_actual'], 2);
        $pnl['laba_bersih_variance'] = round($pnl['laba_bersih_actual'] - $pnl['laba_bersih_budget'], 2);
        return [
            'tahun'       => $tahun, 'bulan_dari' => $bulanDari, 'bulan_sampai' => $bulanSampai,
            'rows'        => $rows,
            'pnl_summary' => $pnl,
            'totals'      => ['budget_idr' => $totB, 'actual_idr' => $totA, 'variance_idr' => round($totA - $totB, 2)],
        ];
    }

    /* ==================== TRANSAKSI BERULANG (RECURRING) ==================== */

    public function getRecurringList()
    {
        if (!$this->_tableExists('acc_recurring_template')) return [];
        return $this->db->select('r.*, dv.nama_divisi, pr.nama_proyek')
            ->from('acc_recurring_template r')
            ->join('acc_divisi dv', 'dv.id = r.id_divisi', 'left')
            ->join('acc_proyek pr', 'pr.id = r.id_proyek', 'left')
            ->order_by('r.is_active', 'DESC')
            ->order_by('r.tgl_berikutnya', 'ASC')
            ->get()->result();
    }

    public function saveRecurring(array $d, array $lines, $userId)
    {
        $id   = (int) ($d['id'] ?? 0);
        $nama = trim((string) ($d['nama_template'] ?? ''));
        if ($nama === '') return ['ok' => false, 'error' => 'Nama template wajib diisi.'];
        $cleanLines = [];
        $tot = 0.0;
        foreach ($lines as $ln) {
            $cid = (int) ($ln['id_coa'] ?? 0);
            $dr  = round(max(0, (float) ($ln['debit_idr'] ?? 0)), 2);
            $cr  = round(max(0, (float) ($ln['kredit_idr'] ?? 0)), 2);
            if ($cid <= 0 || ($dr <= 0 && $cr <= 0)) continue;
            $cleanLines[] = ['id_coa' => $cid, 'keterangan' => trim((string) ($ln['keterangan'] ?? '')), 'debit_idr' => $dr, 'kredit_idr' => $cr];
            $tot = round($tot + $dr, 2);
        }
        if (count($cleanLines) < 2) return ['ok' => false, 'error' => 'Template minimal berisi 2 baris akun (Debit & Kredit).'];

        $tglMulai = !empty($d['tgl_mulai']) ? $d['tgl_mulai'] : date('Y-m-d');
        $payload = [
            'nama_template'   => $nama,
            'jenis_transaksi' => strtoupper(trim((string) ($d['jenis_transaksi'] ?? 'JURNAL_UMUM'))),
            'frekuensi'       => strtoupper(trim((string) ($d['frekuensi'] ?? 'BULANAN'))),
            'tgl_mulai'       => $tglMulai,
            'tgl_berikutnya'  => !empty($d['tgl_berikutnya']) ? $d['tgl_berikutnya'] : $tglMulai,
            'id_divisi'       => !empty($d['id_divisi']) ? (int) $d['id_divisi'] : null,
            'id_proyek'       => !empty($d['id_proyek']) ? (int) $d['id_proyek'] : null,
            'total_idr'       => $tot,
            'payload_json'    => json_encode(['lines' => $cleanLines], JSON_UNESCAPED_UNICODE),
            'keterangan'      => trim((string) ($d['keterangan'] ?? '')) ?: null,
            'is_active'       => isset($d['is_active']) && (string) $d['is_active'] === '0' ? 0 : 1,
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('acc_recurring_template', $payload);
            return ['ok' => true, 'id' => $id];
        }
        $payload['created_by'] = (int) $userId;
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('acc_recurring_template', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function executeRecurring($id, $tglEksekusi, $userId, $accEngine)
    {
        $tpl = $this->db->where('id', (int) $id)->get('acc_recurring_template')->row();
        if (!$tpl) return ['ok' => false, 'error' => 'Template transaksi berulang tidak ditemukan.'];
        if ((int) ($tpl->is_active ?? 1) !== 1) return ['ok' => false, 'error' => 'Template transaksi berulang sedang NONAKTIF.'];
        $dec = json_decode((string) $tpl->payload_json, true);
        $lines = $dec['lines'] ?? [];
        if (count($lines) < 2) return ['ok' => false, 'error' => 'Baris jurnal template tidak valid.'];

        $tgl = $tglEksekusi ? date('Y-m-d', strtotime($tglEksekusi)) : date('Y-m-d');
        $this->db->trans_begin();
        $jRes = $accEngine->postJournal([
            'tgl_jurnal'   => $tgl,
            'sumber_modul' => 'RECURRING',
            'sumber_id'    => (int) $tpl->id,
            'sumber_no'    => 'REC-' . $tpl->id . '-' . date('Ym', strtotime($tgl)),
            'deskripsi'    => '[Berulang] ' . $tpl->nama_template . ($tpl->keterangan ? ' — ' . $tpl->keterangan : ''),
            'id_divisi'    => $tpl->id_divisi ?: null,
            'id_proyek'    => $tpl->id_proyek ?: null,
            'is_auto'      => 1,
            'created_by'   => (int) $userId,
        ], $lines, false);
        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }

        $step = '+1 month';
        if ($tpl->frekuensi === 'MINGGUAN') $step = '+7 days';
        elseif ($tpl->frekuensi === 'KUARTALAN') $step = '+3 months';
        elseif ($tpl->frekuensi === 'TAHUNAN') $step = '+1 year';

        $this->db->where('id', (int) $tpl->id)->update('acc_recurring_template', [
            'tgl_terakhir_jalan' => $tgl,
            'tgl_berikutnya'     => date('Y-m-d', strtotime($tgl . ' ' . $step)),
            'jumlah_eksekusi'    => (int) $tpl->jumlah_eksekusi + 1,
        ]);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal mengeksekusi transaksi berulang.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'no_jurnal' => $jRes['no_jurnal'], 'id_jurnal' => $jRes['id_jurnal']];
    }

    /* ==================== RBAC / USER ROLES ==================== */

    public function getUserRoles()
    {
        if (!$this->_tableExists('acc_user_role')) return [];
        return $this->db->select('ur.*, COALESCE(p.nama, CONCAT("User #", ur.pengguna_id)) AS nama_user, p.jabatan', false)
            ->from('acc_user_role ur')
            ->join('pengguna p', 'p.pengguna_id = ur.pengguna_id', 'left')
            ->order_by('ur.role_code', 'ASC')->order_by('ur.pengguna_id', 'ASC')
            ->get()->result();
    }

    public function saveUserRole($penggunaId, $roleCode, $isActive, $catatan, $updatedBy)
    {
        $uid  = (int) $penggunaId;
        $role = strtoupper(trim((string) $roleCode));
        $valid = ['ADMIN', 'MANAGER', 'SUPERVISOR', 'STAFF_AR', 'STAFF_AP', 'KASIR', 'STAFF_TAX', 'AUDITOR'];
        if ($uid <= 0 || !in_array($role, $valid, true)) {
            return ['ok' => false, 'error' => 'Pengguna dan Role Accounting wajib valid.'];
        }
        $payload = [
            'pengguna_id' => $uid,
            'role_code'   => $role,
            'is_active'   => ((string) $isActive === '0') ? 0 : 1,
            'catatan'     => trim((string) $catatan) ?: null,
            'updated_by'  => (int) $updatedBy,
            'updated_at'  => date('Y-m-d H:i:s'),
        ];
        $ex = $this->db->where('pengguna_id', $uid)->get('acc_user_role')->row();
        if ($ex) {
            $this->db->where('id', (int) $ex->id)->update('acc_user_role', $payload);
            return ['ok' => true, 'id' => (int) $ex->id];
        }
        $this->db->insert('acc_user_role', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    /**
     * Pure Approval Rule Evaluator (unit-testable without DB).
     * Returns whether a transaction requires approval based on active threshold rules.
     */
    public static function evaluateApprovalRule(array $rules, $modul, $nominalIdr, $hasApprovedRequest = false)
    {
        $mod = strtoupper(trim((string) $modul));
        $nom = round(max(0.0, (float) $nominalIdr), 2);
        $matched = null;
        foreach ($rules as $r) {
            $arr = (array) $r;
            if (isset($arr['is_active']) && (int) $arr['is_active'] !== 1) {
                continue;
            }
            if (strtoupper(trim((string) ($arr['modul_dokumen'] ?? ''))) !== $mod) {
                continue;
            }
            $min = round((float) ($arr['min_nominal_idr'] ?? 0), 2);
            if ($nom >= $min) {
                if ($matched === null || $min >= (float) $matched['min_nominal_idr']) {
                    $matched = $arr;
                }
            }
        }
        if ($matched === null || $hasApprovedRequest) {
            return ['ok' => true, 'requires_approval' => false, 'rule' => $matched];
        }
        return [
            'ok'                => false,
            'requires_approval' => true,
            'rule'              => $matched,
            'error'             => sprintf(
                'Transaksi %s sebesar Rp %s melampaui batas aturan "%s" (>= Rp %s) dan wajib disetujui oleh %s di menu Persetujuan Transaksi terlebih dahulu.',
                $mod,
                number_format($nom, 0, ',', '.'),
                $matched['nama_aturan'] ?? 'Approval',
                number_format((float) ($matched['min_nominal_idr'] ?? 0), 0, ',', '.'),
                $matched['approver_nama'] ?? 'Finance Manager'
            ),
        ];
    }

    /**
     * Live DB Approval Gate wired into posting controllers.
     */
    public function checkApprovalGate($modul, $nominalIdr, $refId = 0, $userId = 0)
    {
        if (!$this->_tableExists('acc_approval_rule')) {
            return ['ok' => true, 'requires_approval' => false];
        }
        // Admin / Manager directly posting are exempted unless an explicit rule assigns another approver
        $isMgrOrAdmin = (function_exists('isAdmin') && isAdmin()) || (function_exists('hasAccountingRole') && hasAccountingRole(['MANAGER']));
        $rules = $this->db->where('modul_dokumen', strtoupper(trim((string) $modul)))->where('is_active', 1)->get('acc_approval_rule')->result_array();
        if (empty($rules)) {
            return ['ok' => true, 'requires_approval' => false];
        }
        $hasApproved = false;
        if ((int) $refId > 0 && $this->_tableExists('acc_approval_request')) {
            $hasApproved = $this->db->where('modul_dokumen', strtoupper(trim((string) $modul)))
                ->where('ref_id', (int) $refId)
                ->where('status', 'APPROVED')
                ->count_all_results('acc_approval_request') > 0;
        }
        $eval = self::evaluateApprovalRule($rules, $modul, $nominalIdr, $hasApproved);
        if (!$eval['ok'] && $isMgrOrAdmin) {
            $assignedApprover = (int) ($eval['rule']['approver_user_id'] ?? 0);
            if ($assignedApprover === 0 || $assignedApprover === (int) $userId) {
                return ['ok' => true, 'requires_approval' => false];
            }
        }
        return $eval;
    }

    /* ==================== PERSETUJUAN TRANSAKSI (APPROVAL) ==================== */

    public function getApprovalRules()
    {
        if (!$this->_tableExists('acc_approval_rule')) return [];
        return $this->db->order_by('modul_dokumen', 'ASC')->order_by('min_nominal_idr', 'ASC')->get('acc_approval_rule')->result();
    }

    public function saveApprovalRule(array $d)
    {
        $id   = (int) ($d['id'] ?? 0);
        $nama = trim((string) ($d['nama_aturan'] ?? ''));
        $mod  = strtoupper(trim((string) ($d['modul_dokumen'] ?? '')));
        if ($nama === '' || $mod === '') return ['ok' => false, 'error' => 'Nama aturan dan modul dokumen wajib diisi.'];
        $uid = (int) ($d['approver_user_id'] ?? 0);
        $uNama = trim((string) ($d['approver_nama'] ?? ''));
        if ($uid > 0 && $uNama === '' && $this->_tableExists('pengguna')) {
            $u = $this->db->select('nama')->where('pengguna_id', $uid)->get('pengguna')->row();
            if ($u) $uNama = (string) $u->nama;
        }
        $payload = [
            'nama_aturan'      => $nama,
            'modul_dokumen'    => $mod,
            'min_nominal_idr'  => round(max(0, (float) ($d['min_nominal_idr'] ?? 0)), 2),
            'approver_user_id' => $uid > 0 ? $uid : null,
            'approver_nama'    => $uNama ?: 'Finance Manager',
            'is_active'        => isset($d['is_active']) && (string) $d['is_active'] === '0' ? 0 : 1,
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('acc_approval_rule', $payload);
            return ['ok' => true, 'id' => $id];
        }
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('acc_approval_rule', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function getApprovalRequests($status = '')
    {
        if (!$this->_tableExists('acc_approval_request')) return [];
        if ($status !== '') $this->db->where('status', strtoupper($status));
        return $this->db->order_by('id', 'DESC')->limit(200)->get('acc_approval_request')->result();
    }

    public function createApprovalRequest(array $d, $userId, $userNama, $accEngine = null)
    {
        $tgl = !empty($d['tgl_pengajuan']) ? $d['tgl_pengajuan'] : date('Y-m-d');
        $no  = ($accEngine && method_exists($accEngine, 'generateNoDokumen'))
            ? $accEngine->generateNoDokumen('APPROVAL', 'APR', $tgl)
            : ('APR/' . date('Ym') . '/' . str_pad((string) ($this->db->count_all('acc_approval_request') + 1), 4, '0', STR_PAD_LEFT));
        $this->db->insert('acc_approval_request', [
            'no_pengajuan'   => $no,
            'modul_dokumen'  => strtoupper(trim((string) ($d['modul_dokumen'] ?? 'JURNAL'))),
            'ref_id'         => !empty($d['ref_id']) ? (int) $d['ref_id'] : null,
            'ref_no'         => trim((string) ($d['ref_no'] ?? '')) ?: null,
            'tgl_pengajuan'  => $tgl,
            'nominal_idr'    => round(max(0, (float) ($d['nominal_idr'] ?? 0)), 2),
            'keterangan'     => trim((string) ($d['keterangan'] ?? '')) ?: null,
            'status'         => 'PENDING',
            'requested_by'   => (int) $userId,
            'requested_nama' => $userNama ?: 'User',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true, 'id' => (int) $this->db->insert_id(), 'no_pengajuan' => $no];
    }

    public function decideApproval($id, $decision, $catatan, $userId, $userNama)
    {
        $dec = strtoupper(trim((string) $decision));
        if (!in_array($dec, ['APPROVED', 'REJECTED'], true)) return ['ok' => false, 'error' => 'Keputusan tidak valid.'];
        $req = $this->db->where('id', (int) $id)->get('acc_approval_request')->row();
        if (!$req) return ['ok' => false, 'error' => 'Pengajuan tidak ditemukan.'];
        if ($req->status !== 'PENDING') return ['ok' => false, 'error' => 'Pengajuan sudah diproses sebelumnya.'];
        // Segregation of Duties (SoD): requester can NEVER approve their own request
        if ((int) $userId > 0 && (int) $req->requested_by === (int) $userId) {
            return ['ok' => false, 'error' => 'Pelanggaran Segregation of Duties (SoD): Pemohon tidak diperbolehkan menyetujui atau menolak pengajuannya sendiri.'];
        }
        // Validate designated approver if an active rule specifies one (Admin may override)
        $isAdm = function_exists('isAdmin') && isAdmin();
        if (!$isAdm && $this->_tableExists('acc_approval_rule')) {
            $rules = $this->db->where('modul_dokumen', $req->modul_dokumen)->where('is_active', 1)->get('acc_approval_rule')->result_array();
            $eval  = self::evaluateApprovalRule($rules, $req->modul_dokumen, (float) $req->nominal_idr, false);
            $designated = (int) ($eval['rule']['approver_user_id'] ?? 0);
            if ($designated > 0 && $designated !== (int) $userId) {
                return ['ok' => false, 'error' => 'Hanya approver yang ditunjuk (' . ($eval['rule']['approver_nama'] ?? ('User #' . $designated)) . ') atau Administrator yang berwenang memproses pengajuan ini.'];
            }
        }
        $this->db->where('id', (int) $id)->update('acc_approval_request', [
            'status'           => $dec,
            'approved_by'      => (int) $userId,
            'approved_nama'    => $userNama ?: 'Approver',
            'approved_at'      => date('Y-m-d H:i:s'),
            'catatan_approver' => trim((string) $catatan) ?: null,
        ]);
        return ['ok' => true, 'status' => $dec, 'no_pengajuan' => $req->no_pengajuan];
    }

    /* ==================== GIRO / CEK MUNDUR ==================== */

    public function getGiroList($filters = [])
    {
        if (!$this->_tableExists('acc_giro')) return [];
        $this->db->select('g.*, cb.kode_akun AS kode_bank, cb.nama_akun AS nama_bank_coa, cl.kode_akun AS kode_lawan, cl.nama_akun AS nama_lawan_coa')
            ->from('acc_giro g')
            ->join('acc_coa cb', 'cb.id = g.id_coa_bank', 'left')
            ->join('acc_coa cl', 'cl.id = g.id_coa_lawan', 'left');
        if (!empty($filters['jenis_giro'])) $this->db->where('g.jenis_giro', strtoupper($filters['jenis_giro']));
        if (!empty($filters['status'])) $this->db->where('g.status', strtoupper($filters['status']));
        if (!empty($filters['tgl_dari'])) $this->db->where('g.tgl_jatuh_tempo >=', $filters['tgl_dari']);
        if (!empty($filters['tgl_sampai'])) $this->db->where('g.tgl_jatuh_tempo <=', $filters['tgl_sampai']);
        return $this->db->order_by('g.tgl_jatuh_tempo', 'ASC')->order_by('g.id', 'DESC')->get()->result();
    }

    public function saveGiro(array $d, $userId, $accEngine)
    {
        $idEdit  = (int) ($d['id'] ?? 0);
        $jenis   = strtoupper(trim((string) ($d['jenis_giro'] ?? 'MASUK'))) === 'KELUAR' ? 'KELUAR' : 'MASUK';
        $noGiro  = trim((string) ($d['no_giro'] ?? ''));
        $pihak   = trim((string) ($d['nama_pihak'] ?? ''));
        $tglTrx  = !empty($d['tgl_terima']) ? $d['tgl_terima'] : date('Y-m-d');
        $tglJt   = !empty($d['tgl_jatuh_tempo']) ? $d['tgl_jatuh_tempo'] : $tglTrx;
        $coaBank = (int) ($d['id_coa_bank'] ?? 0);
        $coaKlr  = (int) ($d['id_coa_kliring'] ?? 0);
        $coaLwn  = (int) ($d['id_coa_lawan'] ?? 0);
        $curr    = strtoupper(trim((string) ($d['currency_code'] ?? 'IDR'))) ?: 'IDR';
        $kurs    = max(0.0001, (float) ($d['kurs'] ?? 1));
        $nomOrig = round(max(0, (float) ($d['nominal_orig'] ?? 0)), 2);
        $nomIdr  = round($nomOrig * ($curr === 'IDR' ? 1.0 : $kurs), 2);

        if ($noGiro === '' || $pihak === '' || $nomIdr <= 0 || $coaBank <= 0 || $coaKlr <= 0 || $coaLwn <= 0) {
            return ['ok' => false, 'error' => 'Lengkapi No. Giro, Pihak Terkait, Akun Bank, Akun Kliring Giro, Akun Lawan, dan Nominal > 0.'];
        }
        $periodCheck = $accEngine->assertPeriodOpen($tglTrx);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $existing = null;
        if ($idEdit > 0) {
            $existing = $this->db->where('id', $idEdit)->get('acc_giro')->row();
            if (!$existing) {
                return ['ok' => false, 'error' => 'Data giro tidak ditemukan.'];
            }
            if ($existing->status !== 'OPEN') {
                return ['ok' => false, 'error' => 'Giro berstatus ' . $existing->status . ' tidak dapat diedit. Hanya giro OPEN yang bisa direvisi.'];
            }
            if (!empty($existing->id_jurnal_awal) && $accEngine->isJournalReconciled((int) $existing->id_jurnal_awal)) {
                return ['ok' => false, 'error' => 'Giro ini sudah terekonsiliasi di Rekonsiliasi Bank dan terkunci dari edit.'];
            }
            $oldPer = $accEngine->assertPeriodOpen($existing->tgl_terima);
            if (!$oldPer['ok']) {
                return ['ok' => false, 'error' => 'Periode tanggal giro lama (' . $existing->tgl_terima . ') sudah ditutup.'];
            }
        }

        $this->db->trans_begin();
        if ($existing && !empty($existing->id_jurnal_awal)) {
            $vOld = $accEngine->voidJournal((int) $existing->id_jurnal_awal, 'Revisi Giro ' . $existing->no_dokumen, $existing->tgl_terima, false);
            if (!$vOld['ok']) {
                $this->db->trans_rollback();
                return $vOld;
            }
        }

        $noDok = $existing ? $existing->no_dokumen : $accEngine->generateNoDokumen('GIRO_' . $jenis, $jenis === 'MASUK' ? 'GM' : 'GK', $tglTrx);
        $effKurs = ($curr === 'IDR') ? 1.0 : $kurs;
        // Journal on issue/receipt: MASUK => Dr. Giro Masuk Belum Cair / Cr. Piutang; KELUAR => Dr. Hutang / Cr. Giro Keluar Belum Cair
        $jLines = ($jenis === 'MASUK')
            ? [
                ['id_coa' => $coaKlr, 'debit_idr' => $nomIdr, 'kredit_idr' => 0, 'currency_code' => $curr, 'kurs' => $effKurs, 'debit_orig' => $nomOrig, 'keterangan' => 'Giro Masuk #' . $noGiro . ' (' . $pihak . ')'],
                ['id_coa' => $coaLwn, 'debit_idr' => 0, 'kredit_idr' => $nomIdr, 'currency_code' => $curr, 'kurs' => $effKurs, 'kredit_orig' => $nomOrig, 'keterangan' => 'Penerimaan Giro #' . $noGiro . ' — ' . $pihak],
            ]
            : [
                ['id_coa' => $coaLwn, 'debit_idr' => $nomIdr, 'kredit_idr' => 0, 'currency_code' => $curr, 'kurs' => $effKurs, 'debit_orig' => $nomOrig, 'keterangan' => 'Pembayaran Giro #' . $noGiro . ' — ' . $pihak],
                ['id_coa' => $coaKlr, 'debit_idr' => 0, 'kredit_idr' => $nomIdr, 'currency_code' => $curr, 'kurs' => $effKurs, 'kredit_orig' => $nomOrig, 'keterangan' => 'Giro Keluar #' . $noGiro . ' (' . $pihak . ')'],
            ];

        $jRes = $accEngine->postJournal([
            'tgl_jurnal'    => $tglTrx,
            'sumber_modul'  => 'GIRO_' . $jenis,
            'sumber_id'     => $existing ? (int) $existing->id : null,
            'sumber_no'     => $noDok,
            'deskripsi'     => 'Pencatatan Giro ' . $jenis . ' #' . $noGiro . ' (' . $pihak . ') JT ' . $tglJt,
            'currency_code' => $curr,
            'kurs'          => $effKurs,
            'is_auto'       => 1,
            'created_by'    => (int) $userId,
        ], $jLines, false);

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }

        $giroPayload = [
            'no_dokumen'      => $noDok,
            'jenis_giro'      => $jenis,
            'no_giro'         => $noGiro,
            'nama_bank_giro'  => trim((string) ($d['nama_bank_giro'] ?? '')) ?: null,
            'tgl_terima'      => $tglTrx,
            'tgl_jatuh_tempo' => $tglJt,
            'tipe_pihak'      => $jenis === 'MASUK' ? 'CUSTOMER' : 'SUPPLIER',
            'id_pihak'        => !empty($d['id_pihak']) ? (int) $d['id_pihak'] : null,
            'nama_pihak'      => $pihak,
            'id_coa_bank'     => $coaBank,
            'id_coa_kliring'  => $coaKlr,
            'id_coa_lawan'    => $coaLwn,
            'currency_code'   => $curr,
            'kurs'            => $effKurs,
            'nominal_orig'    => $nomOrig,
            'nominal_idr'     => $nomIdr,
            'status'          => 'OPEN',
            'id_jurnal_awal'  => (int) $jRes['id_jurnal'],
            'keterangan'      => trim((string) ($d['keterangan'] ?? '')) ?: null,
        ];
        if ($existing) {
            $idGiro = (int) $existing->id;
            $this->db->where('id', $idGiro)->update('acc_giro', $giroPayload);
        } else {
            $giroPayload['created_by'] = (int) $userId;
            $giroPayload['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('acc_giro', $giroPayload);
            $idGiro = (int) $this->db->insert_id();
            $this->db->where('id', (int) $jRes['id_jurnal'])->update('acc_jurnal_header', ['sumber_id' => $idGiro]);
        }
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan data giro.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idGiro, 'no_dokumen' => $noDok, 'no_jurnal' => $jRes['no_jurnal'], 'revised' => (bool) $existing];
    }

    public function settleGiro($idGiro, $action, $tglCair, $alasan, $userId, $accEngine)
    {
        $g = $this->db->where('id', (int) $idGiro)->get('acc_giro')->row();
        if (!$g) return ['ok' => false, 'error' => 'Data giro tidak ditemukan.'];
        if ($g->status !== 'OPEN') return ['ok' => false, 'error' => 'Giro sudah diproses (' . $g->status . ').'];

        $act = strtoupper(trim((string) $action));
        if (!in_array($act, ['CAIR', 'TOLAK'], true)) return ['ok' => false, 'error' => 'Aksi giro tidak valid.'];
        $tgl = $tglCair ? date('Y-m-d', strtotime($tglCair)) : date('Y-m-d');

        $this->db->trans_begin();
        if ($act === 'CAIR') {
            $gCurr = strtoupper(trim((string) ($g->currency_code ?: 'IDR'))) ?: 'IDR';
            $gKurs = max(0.0001, (float) ($g->kurs ?: 1.0));
            $gOrig = (float) ($g->nominal_orig ?: $g->nominal_idr);
            $jLines = ($g->jenis_giro === 'MASUK')
                ? [
                    ['id_coa' => (int) $g->id_coa_bank,    'debit_idr' => (float) $g->nominal_idr, 'kredit_idr' => 0, 'currency_code' => $gCurr, 'kurs' => $gKurs, 'debit_orig' => $gOrig, 'keterangan' => 'Pencairan Giro Masuk #' . $g->no_giro],
                    ['id_coa' => (int) $g->id_coa_kliring, 'debit_idr' => 0, 'kredit_idr' => (float) $g->nominal_idr, 'currency_code' => $gCurr, 'kurs' => $gKurs, 'kredit_orig' => $gOrig, 'keterangan' => 'Kliring Giro Masuk #' . $g->no_giro],
                ]
                : [
                    ['id_coa' => (int) $g->id_coa_kliring, 'debit_idr' => (float) $g->nominal_idr, 'kredit_idr' => 0, 'currency_code' => $gCurr, 'kurs' => $gKurs, 'debit_orig' => $gOrig, 'keterangan' => 'Kliring Giro Keluar #' . $g->no_giro],
                    ['id_coa' => (int) $g->id_coa_bank,    'debit_idr' => 0, 'kredit_idr' => (float) $g->nominal_idr, 'currency_code' => $gCurr, 'kurs' => $gKurs, 'kredit_orig' => $gOrig, 'keterangan' => 'Pencairan Giro Keluar #' . $g->no_giro],
                ];
            $jRes = $accEngine->postJournal([
                'tgl_jurnal'    => $tgl,
                'sumber_modul'  => 'GIRO_CAIR',
                'sumber_id'     => (int) $g->id,
                'sumber_no'     => $g->no_dokumen . '-CAIR',
                'deskripsi'     => 'Pencairan Giro ' . $g->jenis_giro . ' #' . $g->no_giro . ' (' . $g->nama_pihak . ')',
                'currency_code' => $gCurr,
                'kurs'          => $gKurs,
                'is_auto'       => 1,
                'created_by'    => (int) $userId,
            ], $jLines, false);
        } else {
            if (!empty($g->id_jurnal_awal) && $accEngine->isJournalReconciled((int) $g->id_jurnal_awal)) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'Giro tidak dapat ditolak karena jurnal awalnya sudah terekonsiliasi di Rekonsiliasi Bank.'];
            }
            // Tolak giro: reverse initial journal on bounce date
            $jRes = $accEngine->voidJournal((int) $g->id_jurnal_awal, $alasan ?: ('Giro Tolak #' . $g->no_giro), $tgl, false);
        }

        if (!$jRes['ok']) {
            $this->db->trans_rollback();
            return $jRes;
        }

        $this->db->where('id', (int) $g->id)->update('acc_giro', [
            'status'         => $act,
            'tgl_cair'       => $tgl,
            'id_jurnal_cair' => (int) ($jRes['id_jurnal'] ?? ($jRes['reversal_id'] ?? 0)) ?: null,
            'keterangan'     => trim(((string) $g->keterangan) . ($alasan ? ' | ' . $act . ': ' . $alasan : '')),
        ]);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal memperbarui status giro.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'status' => $act, 'no_jurnal' => $jRes['no_jurnal'] ?? ($jRes['reversal_no'] ?? '-')];
    }

    /* ==================== NSFP (PENOMORAN FAKTUR PAJAK) ==================== */

    public function getNsfpList()
    {
        if (!$this->_tableExists('acc_nsfp')) return [];
        return $this->db->order_by('tahun_pajak', 'DESC')->order_by('id', 'DESC')->get('acc_nsfp')->result();
    }

    public function saveNsfp(array $d)
    {
        $id    = (int) ($d['id'] ?? 0);
        $awal  = trim((string) ($d['nomor_awal'] ?? ''));
        $akhir = trim((string) ($d['nomor_akhir'] ?? ''));
        $tahun = (int) ($d['tahun_pajak'] ?? date('Y'));
        if ($awal === '' || $akhir === '') return ['ok' => false, 'error' => 'Nomor seri awal dan akhir wajib diisi.'];
        $n1 = (int) preg_replace('/\D/', '', $awal);
        $n2 = (int) preg_replace('/\D/', '', $akhir);
        $kuota = ($n2 >= $n1 && $n1 > 0) ? ($n2 - $n1 + 1) : max(1, (int) ($d['jumlah_kuota'] ?? 1));
        $status = strtoupper(trim((string) ($d['status'] ?? 'AKTIF')));
        if (!in_array($status, ['AKTIF', 'HABIS', 'NONAKTIF'], true)) {
            $status = 'AKTIF';
        }
        $payload = [
            'tahun_pajak'  => $tahun,
            'no_surat_djp' => trim((string) ($d['no_surat_djp'] ?? '')) ?: null,
            'nomor_awal'   => $awal,
            'nomor_akhir'  => $akhir,
            'jumlah_kuota' => $kuota,
            'status'       => $status,
            'catatan'      => trim((string) ($d['catatan'] ?? '')) ?: null,
        ];
        if (!empty($d['tgl_jatah'])) {
            $payload['tgl_jatah'] = $d['tgl_jatah'];
        }
        if ($id > 0) {
            $old = $this->db->where('id', $id)->get('acc_nsfp')->row();
            if (!$old) {
                return ['ok' => false, 'error' => 'Data NSFP tidak ditemukan.'];
            }
            if ((int) $old->jumlah_terpakai > $kuota) {
                return ['ok' => false, 'error' => 'Kuota baru (' . $kuota . ') tidak boleh lebih kecil dari jumlah yang sudah terpakai (' . (int) $old->jumlah_terpakai . ').'];
            }
            $this->db->where('id', $id)->update('acc_nsfp', $payload);
            return ['ok' => true, 'id' => $id];
        }
        $payload['tgl_jatah']       = !empty($d['tgl_jatah']) ? $d['tgl_jatah'] : date('Y-m-d');
        $payload['jumlah_terpakai'] = max(0, (int) ($d['jumlah_terpakai'] ?? 0));
        $payload['created_at']      = date('Y-m-d H:i:s');
        $this->db->insert('acc_nsfp', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }
}
