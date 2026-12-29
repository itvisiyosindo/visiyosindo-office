<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_assets_ext
 * Complete Accurate Online Fixed Assets Module synced directly with Office VYM `aset` table:
 * - Kategori Aset & Kategori Aset Pajak (Kelompok Fiskal 1-4 & Bangunan + Default COA)
 * - Daftar Aset Tetap (Input Perolehan Aset Baru + Auto-Jurnal Dr. Aset Tetap / Cr. Kas-Bank atau Hutang)
 * - Perubahan Aset Tetap (Revaluasi / Kapitalisasi Penambahan Nilai / Ubah Umur Ekonomis + Auto-Jurnal)
 * - Pindah Aset / Mutasi Lokasi & Cabang
 */
class Md_acc_assets_ext extends CI_Model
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

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_aset_kategori` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `kode_kategori` VARCHAR(30) NOT NULL,
            `nama_kategori` VARCHAR(120) NOT NULL,
            `kelompok_fiskal` VARCHAR(40) NOT NULL DEFAULT 'KELOMPOK_1',
            `metode_penyusutan` VARCHAR(20) NOT NULL DEFAULT 'GARIS_LURUS',
            `umur_tahun` INT(11) NOT NULL DEFAULT 4,
            `tarif_gl_pct` DECIMAL(6,2) NOT NULL DEFAULT 25.00,
            `tarif_sm_pct` DECIMAL(6,2) NOT NULL DEFAULT 50.00,
            `is_disusutkan` TINYINT(1) NOT NULL DEFAULT 1,
            `id_coa_aset` INT(11) NULL,
            `id_coa_akum` INT(11) NULL,
            `id_coa_beban` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_acc_ak_kode` (`kode_kategori`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_aset_perubahan` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_dokumen` VARCHAR(50) NOT NULL,
            `tgl_perubahan` DATE NOT NULL,
            `id_aset` INT(11) NOT NULL,
            `nama_aset` VARCHAR(180) NULL,
            `jenis_perubahan` VARCHAR(30) NOT NULL DEFAULT 'PENAMBAHAN_NILAI',
            `nilai_lama_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `selisih_nilai_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `nilai_baru_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `umur_lama_bln` INT(11) NULL,
            `umur_baru_bln` INT(11) NULL,
            `id_jurnal` INT(11) NULL,
            `keterangan` VARCHAR(255) NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_aset_mutasi` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_mutasi` VARCHAR(50) NOT NULL,
            `tgl_mutasi` DATE NOT NULL,
            `id_aset` INT(11) NOT NULL,
            `nama_aset` VARCHAR(180) NULL,
            `lokasi_asal` VARCHAR(140) NULL,
            `lokasi_tujuan` VARCHAR(140) NOT NULL,
            `pic_baru` VARCHAR(120) NULL,
            `keterangan` VARCHAR(255) NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_ensureColumns('aset', [
            'lokasi_aset'    => 'VARCHAR(140) NULL',
            'id_divisi'      => 'INT(11) NULL',
            'id_jurnal_beli' => 'INT(11) NULL',
        ]);

        // Seed Standard Indonesian Tax Asset Categories (PMK 72/2023)
        if ($this->_tableExists('acc_aset_kategori') && $db->count_all('acc_aset_kategori') == 0) {
            $now = date('Y-m-d H:i:s');
            $db->insert_batch('acc_aset_kategori', [
                ['kode_kategori' => 'FA-K1',   'nama_kategori' => 'Peralatan Kantor, Komputer & Elektronik', 'kelompok_fiskal' => 'KELOMPOK_1', 'metode_penyusutan' => 'GARIS_LURUS', 'umur_tahun' => 4,  'tarif_gl_pct' => 25.00, 'tarif_sm_pct' => 50.00, 'is_disusutkan' => 1, 'created_at' => $now],
                ['kode_kategori' => 'FA-K2',   'nama_kategori' => 'Kendaraan, Mesin Demo & Alat Lab',       'kelompok_fiskal' => 'KELOMPOK_2', 'metode_penyusutan' => 'GARIS_LURUS', 'umur_tahun' => 8,  'tarif_gl_pct' => 12.50, 'tarif_sm_pct' => 25.00, 'is_disusutkan' => 1, 'created_at' => $now],
                ['kode_kategori' => 'FA-K3',   'nama_kategori' => 'Mesin Berat & Peralatan Medis Besar',    'kelompok_fiskal' => 'KELOMPOK_3', 'metode_penyusutan' => 'GARIS_LURUS', 'umur_tahun' => 16, 'tarif_gl_pct' => 6.25,  'tarif_sm_pct' => 12.50, 'is_disusutkan' => 1, 'created_at' => $now],
                ['kode_kategori' => 'FA-K4',   'nama_kategori' => 'Konstruksi & Instalasi Khusus',          'kelompok_fiskal' => 'KELOMPOK_4', 'metode_penyusutan' => 'GARIS_LURUS', 'umur_tahun' => 20, 'tarif_gl_pct' => 5.00,  'tarif_sm_pct' => 10.00, 'is_disusutkan' => 1, 'created_at' => $now],
                ['kode_kategori' => 'FA-BGP',  'nama_kategori' => 'Bangunan Permanen',                      'kelompok_fiskal' => 'BANGUNAN_PERMANEN', 'metode_penyusutan' => 'GARIS_LURUS', 'umur_tahun' => 20, 'tarif_gl_pct' => 5.00, 'tarif_sm_pct' => 0.00, 'is_disusutkan' => 1, 'created_at' => $now],
                ['kode_kategori' => 'FA-BGN',  'nama_kategori' => 'Bangunan Tidak Permanen',                'kelompok_fiskal' => 'BANGUNAN_NON_PERMANEN', 'metode_penyusutan' => 'GARIS_LURUS', 'umur_tahun' => 10, 'tarif_gl_pct' => 10.00, 'tarif_sm_pct' => 0.00, 'is_disusutkan' => 1, 'created_at' => $now],
                ['kode_kategori' => 'FA-TNH',  'nama_kategori' => 'Tanah (Tidak Disusutkan)',               'kelompok_fiskal' => 'NON_FISKAL', 'metode_penyusutan' => 'GARIS_LURUS', 'umur_tahun' => 0,  'tarif_gl_pct' => 0.00,  'tarif_sm_pct' => 0.00,  'is_disusutkan' => 0, 'created_at' => $now],
            ]);
        }

        $db->db_debug        = $orig;
        self::$tablesChecked = true;
        return true;
    }

    public function getKategoriList()
    {
        return $this->_tableExists('acc_aset_kategori')
            ? $this->db->order_by('kode_kategori', 'ASC')->get('acc_aset_kategori')->result()
            : [];
    }

    public function saveKategori(array $d)
    {
        $id   = (int) ($d['id'] ?? 0);
        $kode = strtoupper(trim((string) ($d['kode_kategori'] ?? '')));
        $nama = trim((string) ($d['nama_kategori'] ?? ''));
        if ($kode === '' || $nama === '') return ['ok' => false, 'error' => 'Kode dan Nama Kategori Aset wajib diisi.'];
        $umur = max(0, (int) ($d['umur_tahun'] ?? 4));
        $payload = [
            'kode_kategori'     => $kode,
            'nama_kategori'     => $nama,
            'kelompok_fiskal'   => strtoupper(trim((string) ($d['kelompok_fiskal'] ?? 'KELOMPOK_1'))),
            'metode_penyusutan' => strtoupper(trim((string) ($d['metode_penyusutan'] ?? 'GARIS_LURUS'))) === 'SALDO_MENURUN' ? 'SALDO_MENURUN' : 'GARIS_LURUS',
            'umur_tahun'        => $umur,
            'tarif_gl_pct'      => $umur > 0 ? round(100 / $umur, 2) : 0.0,
            'tarif_sm_pct'      => $umur > 0 ? round(200 / $umur, 2) : 0.0,
            'is_disusutkan'     => isset($d['is_disusutkan']) && (string) $d['is_disusutkan'] === '0' ? 0 : 1,
            'id_coa_aset'       => !empty($d['id_coa_aset']) ? (int) $d['id_coa_aset'] : null,
            'id_coa_akum'       => !empty($d['id_coa_akum']) ? (int) $d['id_coa_akum'] : null,
            'id_coa_beban'      => !empty($d['id_coa_beban']) ? (int) $d['id_coa_beban'] : null,
        ];
        if ($id > 0) { $this->db->where('id', $id)->update('acc_aset_kategori', $payload); return ['ok' => true, 'id' => $id]; }
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('acc_aset_kategori', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function getAsetList()
    {
        if (!$this->_tableExists('aset')) return [];
        $rows = $this->db->order_by('id', 'DESC')->get('aset')->result();
        foreach ($rows as $r) {
            $r->nilai_num = Md_acc_core::parseMoney($r->nilai ?? 0);
        }
        return $rows;
    }

    public function createAsetWithJournal(array $d, $userId, $accEngine)
    {
        if (!$this->_tableExists('aset')) return ['ok' => false, 'error' => 'Tabel aset tidak ditemukan.'];
        $idEdit = (int) ($d['id'] ?? 0);
        $nama   = trim((string) ($d['nama'] ?? ''));
        $nilai  = round(max(0, (float) ($d['nilai'] ?? 0)), 2);
        $tgl    = !empty($d['tgl_pembelian']) ? $d['tgl_pembelian'] : date('Y-m-d');
        $postJn = !empty($d['post_jurnal']);
        if ($nama === '' || $nilai <= 0) return ['ok' => false, 'error' => 'Nama aset dan harga perolehan > 0 wajib diisi.'];

        $katNama = trim((string) ($d['kategori'] ?? 'Peralatan Kantor'));
        $katRow  = null;
        if ($this->_tableExists('acc_aset_kategori') && $katNama !== '') {
            $katRow = $this->db->where('nama_kategori', $katNama)->or_where('kode_kategori', $katNama)->get('acc_aset_kategori')->row();
        }
        $coaAsetId  = !empty($d['id_coa_aset']) ? (int) $d['id_coa_aset'] : ($katRow && !empty($katRow->id_coa_aset) ? (int) $katRow->id_coa_aset : 0);
        $coaAkumId  = !empty($d['id_coa_akum']) ? (int) $d['id_coa_akum'] : ($katRow && !empty($katRow->id_coa_akum) ? (int) $katRow->id_coa_akum : 0);
        $coaBebanId = !empty($d['id_coa_beban']) ? (int) $d['id_coa_beban'] : ($katRow && !empty($katRow->id_coa_beban) ? (int) $katRow->id_coa_beban : 0);
        $isDisusut  = isset($d['is_disusutkan']) ? ((string) $d['is_disusutkan'] === '0' ? 0 : 1) : ($katRow ? (int) $katRow->is_disusutkan : 1);

        $existing = null;
        $hasDep   = false;
        if ($idEdit > 0) {
            $existing = $this->db->where('id', $idEdit)->get('aset')->row();
            if (!$existing) return ['ok' => false, 'error' => 'Data aset tetap tidak ditemukan.'];
            if ((int) ($existing->dijual ?? 0) === 2) {
                return ['ok' => false, 'error' => 'Aset tetap yang sudah disposisi tidak dapat diedit.'];
            }
            if ($this->_tableExists('acc_aset_penyusutan')) {
                $hasDep = $this->db->where('id_aset', $idEdit)->where('status', 'POSTED')->count_all_results('acc_aset_penyusutan') > 0;
            }
            $oldNilai = Md_acc_core::parseMoney($existing->nilai ?? 0);
            $valChanged = abs($nilai - $oldNilai) > 0.01 || ((string) $existing->tgl_pembelian !== (string) $tgl);
            if ($hasDep && $valChanged) {
                return ['ok' => false, 'error' => 'Aset ini sudah pernah disusutkan sehingga Harga Perolehan / Tanggal Perolehan terkunci. Gunakan tab "Perubahan / Revaluasi Aset" untuk ubah nilai.'];
            }
            if ($valChanged && !empty($existing->id_jurnal_beli) && $accEngine->isJournalReconciled((int) $existing->id_jurnal_beli)) {
                return ['ok' => false, 'error' => 'Jurnal perolehan aset ini sudah terekonsiliasi bank sehingga nilai/tanggal tidak bisa diubah.'];
            }
        }

        $kode = trim((string) ($d['kode'] ?? '')) ?: ($existing ? $existing->kode : ('FA/' . date('Ym') . '/' . str_pad((string) ($this->db->count_all('aset') + 1), 4, '0', STR_PAD_LEFT)));
        $idJurnal = $existing ? (!empty($existing->id_jurnal_beli) ? (int) $existing->id_jurnal_beli : null) : null;
        $noJurnal = null;

        $this->db->trans_begin();
        if ($existing) {
            $oldNilai   = Md_acc_core::parseMoney($existing->nilai ?? 0);
            $valChanged = abs($nilai - $oldNilai) > 0.01 || ((string) $existing->tgl_pembelian !== (string) $tgl);
            if ($valChanged && $postJn && !empty($existing->id_jurnal_beli)) {
                $vOld = $accEngine->voidJournal((int) $existing->id_jurnal_beli, 'Revisi Perolehan Aset ' . $kode, $existing->tgl_pembelian ?: $tgl, false);
                if (!$vOld['ok']) { $this->db->trans_rollback(); return $vOld; }
                $idJurnal = null;
            }
            if ($postJn && $idJurnal === null) {
                $coaAset  = $coaAsetId;
                $coaLawan = (int) ($d['id_coa_sumber_dana'] ?? 0);
                if ($coaAset <= 0 || $coaLawan <= 0) {
                    $this->db->trans_rollback();
                    return ['ok' => false, 'error' => 'Pilih Akun Aset Tetap dan Akun Kas/Bank/Hutang untuk auto-jurnal perolehan.'];
                }
                $jRes = $accEngine->postJournal([
                    'tgl_jurnal'   => $tgl,
                    'sumber_modul' => 'PEROLEHAN_ASET',
                    'sumber_id'    => $idEdit,
                    'sumber_no'    => $kode,
                    'deskripsi'    => 'Revisi Perolehan Aset Tetap: ' . $nama . ' (' . $kode . ')',
                    'id_divisi'    => !empty($d['id_divisi']) ? (int) $d['id_divisi'] : null,
                    'is_auto'      => 1,
                    'created_by'   => (int) $userId,
                ], [
                    ['id_coa' => $coaAset,  'debit_idr' => $nilai, 'kredit_idr' => 0, 'keterangan' => 'Perolehan ' . $nama],
                    ['id_coa' => $coaLawan, 'debit_idr' => 0, 'kredit_idr' => $nilai, 'keterangan' => 'Pembayaran/Hutang Aset ' . $nama],
                ], false);
                if (!$jRes['ok']) { $this->db->trans_rollback(); return $jRes; }
                $idJurnal = (int) $jRes['id_jurnal'];
                $noJurnal = $jRes['no_jurnal'];
            }
        } elseif ($postJn) {
            $coaAset  = $coaAsetId;
            $coaLawan = (int) ($d['id_coa_sumber_dana'] ?? 0);
            if ($coaAset <= 0 || $coaLawan <= 0) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'Pilih Akun Aset Tetap dan Akun Kas/Bank/Hutang untuk auto-jurnal perolehan.'];
            }
            $jRes = $accEngine->postJournal([
                'tgl_jurnal'   => $tgl,
                'sumber_modul' => 'PEROLEHAN_ASET',
                'sumber_no'    => $kode,
                'deskripsi'    => 'Perolehan Aset Tetap: ' . $nama . ' (' . $kode . ')',
                'id_divisi'    => !empty($d['id_divisi']) ? (int) $d['id_divisi'] : null,
                'is_auto'      => 1,
                'created_by'   => (int) $userId,
            ], [
                ['id_coa' => $coaAset,  'debit_idr' => $nilai, 'kredit_idr' => 0, 'keterangan' => 'Perolehan ' . $nama],
                ['id_coa' => $coaLawan, 'debit_idr' => 0, 'kredit_idr' => $nilai, 'keterangan' => 'Pembayaran/Hutang Aset ' . $nama],
            ], false);
            if (!$jRes['ok']) { $this->db->trans_rollback(); return $jRes; }
            $idJurnal = (int) $jRes['id_jurnal'];
            $noJurnal = $jRes['no_jurnal'];
        }

        $cols = $this->db->list_fields('aset');
        $ins  = [
            'kode'          => $kode,
            'nama'          => $nama,
            'kategori'      => $katNama,
            'tgl_pembelian' => $tgl,
            'nilai'         => $nilai,
        ];
        $optFields = [
            'kelompok_fiskal'         => max(1, min(4, (int) ($d['kelompok_fiskal'] ?? 1))),
            'metode_penyusutan'       => strtoupper((string) ($d['metode_penyusutan'] ?? 'GARIS_LURUS')) === 'SALDO_MENURUN' ? 'SALDO_MENURUN' : 'GARIS_LURUS',
            'umur_bulan'              => max(1, (int) ($d['umur_bulan'] ?? 48)),
            'nilai_residu'            => round(max(0, (float) ($d['nilai_residu'] ?? 0)), 2),
            'is_disusutkan'           => $isDisusut,
            'id_coa_aset'             => $coaAsetId ?: null,
            'id_coa_akum_penyusutan'  => $coaAkumId ?: null,
            'id_coa_beban_penyusutan' => $coaBebanId ?: null,
            'lokasi_aset'             => trim((string) ($d['lokasi_aset'] ?? 'Kantor Pusat')),
            'id_divisi'               => !empty($d['id_divisi']) ? (int) $d['id_divisi'] : null,
            'id_jurnal_beli'          => $idJurnal,
        ];
        if (!$existing) {
            $optFields['dijual'] = 0;
        }
        foreach ($optFields as $k => $v) {
            if (in_array($k, $cols, true)) $ins[$k] = $v;
        }
        if ($existing) {
            $this->db->where('id', $idEdit)->update('aset', $ins);
            $idAset = $idEdit;
        } else {
            $this->db->insert('aset', $ins);
            $idAset = (int) $this->db->insert_id();
            if ($idJurnal) {
                $this->db->where('id', $idJurnal)->update('acc_jurnal_header', ['sumber_id' => $idAset]);
            }
        }
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Gagal menyimpan aset tetap.']; }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idAset, 'kode' => $kode, 'no_jurnal' => $noJurnal, 'revised' => (bool) $existing];
    }

    public function getPerubahanList()
    {
        if (!$this->_tableExists('acc_aset_perubahan')) return [];
        return $this->db->select('p.*, jh.no_jurnal')
            ->from('acc_aset_perubahan p')
            ->join('acc_jurnal_header jh', 'jh.id = p.id_jurnal', 'left')
            ->order_by('p.id', 'DESC')->limit(150)->get()->result();
    }

    public function savePerubahan(array $d, $userId, $accEngine)
    {
        $idAset = (int) ($d['id_aset'] ?? 0);
        $aset   = $this->db->where('id', $idAset)->get('aset')->row();
        if (!$aset) return ['ok' => false, 'error' => 'Aset tidak ditemukan.'];
        if ((int) ($aset->dijual ?? 0) === 2) {
            return ['ok' => false, 'error' => 'Aset yang sudah dilepas / dihapusbukukan (disposed) tidak dapat direvaluasi.'];
        }
        $lama   = Md_acc_core::parseMoney($aset->nilai ?? 0);
        $baru   = round(max(0, (float) ($d['nilai_baru_idr'] ?? $lama)), 2);
        $sel    = round($baru - $lama, 2);
        $akumDep = (float) ($aset->akumulasi_awal ?? 0);
        if ($this->_tableExists('acc_aset_penyusutan')) {
            $dr = $this->db->select('COALESCE(SUM(beban_penyusutan_idr), 0) AS s', false)->where('id_aset', $idAset)->where('status', 'POSTED')->get('acc_aset_penyusutan')->row();
            if ($dr) $akumDep = round($akumDep + (float) $dr->s, 2);
        }
        if ($baru + 0.01 < $akumDep) {
            return ['ok' => false, 'error' => 'Nilai perolehan baru (Rp ' . number_format($baru, 0, ',', '.') . ') tidak boleh lebih kecil dari total akumulasi penyusutan (Rp ' . number_format($akumDep, 0, ',', '.') . ').'];
        }
        $coaAsetRev  = (int) ($d['id_coa_aset'] ?? ($aset->id_coa_aset ?? 0));
        $coaLawanRev = (int) ($d['id_coa_lawan'] ?? 0);
        if (abs($sel) > 0.01 && ($coaAsetRev <= 0 || $coaLawanRev <= 0)) {
            return ['ok' => false, 'error' => 'Akun COA Aset dan Akun Lawan (Surplus Revaluasi / Kas / Kerugian Penurunan Nilai) wajib dipilih ketika nilai aset berubah agar Buku Besar tetap sinkron.'];
        }
        $tgl    = !empty($d['tgl_perubahan']) ? $d['tgl_perubahan'] : date('Y-m-d');
        $umurL  = (int) ($aset->umur_bulan ?? 48);
        $umurB  = max(1, (int) ($d['umur_baru_bln'] ?? $umurL));
        $no     = $accEngine->generateNoDokumen('ASET_REV', 'FAR/VYM', $tgl);

        $this->db->trans_begin();
        $idJurnal = null;
        if (abs($sel) > 0.01) {
            $abs = abs($sel);
            $lines = ($sel > 0)
                ? [
                    ['id_coa' => $coaAsetRev,  'debit_idr' => $abs, 'kredit_idr' => 0, 'keterangan' => 'Revaluasi/Tambah Nilai ' . $aset->nama],
                    ['id_coa' => $coaLawanRev, 'debit_idr' => 0, 'kredit_idr' => $abs, 'keterangan' => 'Surplus Revaluasi / Kas ' . $aset->nama],
                ]
                : [
                    ['id_coa' => $coaLawanRev, 'debit_idr' => $abs, 'kredit_idr' => 0, 'keterangan' => 'Penurunan Nilai Aset ' . $aset->nama],
                    ['id_coa' => $coaAsetRev,  'debit_idr' => 0, 'kredit_idr' => $abs, 'keterangan' => 'Koreksi Nilai Aset ' . $aset->nama],
                ];
            $jRes = $accEngine->postJournal([
                'tgl_jurnal'   => $tgl,
                'sumber_modul' => 'PERUBAHAN_ASET',
                'sumber_id'    => $idAset,
                'sumber_no'    => $no,
                'deskripsi'    => 'Perubahan / Revaluasi Aset Tetap: ' . $aset->nama,
                'is_auto'      => 1,
                'created_by'   => (int) $userId,
            ], $lines, false);
            if (!$jRes['ok']) { $this->db->trans_rollback(); return $jRes; }
            $idJurnal = (int) $jRes['id_jurnal'];
        }

        $this->db->where('id', $idAset)->update('aset', ['nilai' => $baru, 'umur_bulan' => $umurB]);
        $this->db->insert('acc_aset_perubahan', [
            'no_dokumen'        => $no,
            'tgl_perubahan'     => $tgl,
            'id_aset'           => $idAset,
            'nama_aset'         => $aset->nama,
            'jenis_perubahan'   => strtoupper(trim((string) ($d['jenis_perubahan'] ?? 'REVALUASI'))),
            'nilai_lama_idr'    => $lama,
            'selisih_nilai_idr' => $sel,
            'nilai_baru_idr'    => $baru,
            'umur_lama_bln'     => $umurL,
            'umur_baru_bln'     => $umurB,
            'id_jurnal'         => $idJurnal,
            'keterangan'        => trim((string) ($d['keterangan'] ?? '')) ?: null,
            'created_by'        => (int) $userId,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Gagal menyimpan perubahan aset.']; }
        $this->db->trans_commit();
        return ['ok' => true, 'no_dokumen' => $no];
    }

    public function getMutasiList()
    {
        return $this->_tableExists('acc_aset_mutasi')
            ? $this->db->order_by('id', 'DESC')->limit(150)->get('acc_aset_mutasi')->result()
            : [];
    }

    public function saveMutasi(array $d, $userId, $accEngine)
    {
        $idAset = (int) ($d['id_aset'] ?? 0);
        $tujuan = trim((string) ($d['lokasi_tujuan'] ?? ''));
        $aset   = $this->db->where('id', $idAset)->get('aset')->row();
        if (!$aset || $tujuan === '') return ['ok' => false, 'error' => 'Aset dan Lokasi Tujuan wajib diisi.'];
        $tgl = !empty($d['tgl_mutasi']) ? $d['tgl_mutasi'] : date('Y-m-d');
        $no  = $accEngine->generateNoDokumen('ASET_MOVE', 'FAM/VYM', $tgl);

        $asal = (string) ($aset->lokasi_aset ?? 'Kantor Pusat');
        $this->db->where('id', $idAset)->update('aset', ['lokasi_aset' => $tujuan]);
        $this->db->insert('acc_aset_mutasi', [
            'no_mutasi'     => $no,
            'tgl_mutasi'    => $tgl,
            'id_aset'       => $idAset,
            'nama_aset'     => $aset->nama,
            'lokasi_asal'   => $asal,
            'lokasi_tujuan' => $tujuan,
            'pic_baru'      => trim((string) ($d['pic_baru'] ?? '')) ?: null,
            'keterangan'    => trim((string) ($d['keterangan'] ?? '')) ?: null,
            'created_by'    => (int) $userId,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true, 'no_mutasi' => $no];
    }
}
