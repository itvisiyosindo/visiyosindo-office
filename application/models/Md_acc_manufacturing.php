<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_manufacturing
 * Complete Accurate Online Job Costing (Pekerjaan Pesanan) & Manufacturing Add-on:
 * - Pekerjaan Pesanan: Tambah Bahan + Biaya + Penyelesaian Pesanan (Auto-Jurnal WIP -> Barang Jadi / Beban)
 * - Manufaktur: Tahapan Produksi, Formula Produksi (BOM), Rencana Produksi, Perintah Kerja (WO),
 *   Pengambilan/Pengembalian Bahan Baku, Penyelesaian Barang Jadi & Alokasi Varians Biaya Produksi.
 */
class Md_acc_manufacturing extends CI_Model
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

        /* ---- PEKERJAAN PESANAN (JOB COSTING) ---- */
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_job_order` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_pekerjaan` VARCHAR(50) NOT NULL,
            `tgl_pekerjaan` DATE NOT NULL,
            `tgl_selesai` DATE NULL,
            `deskripsi` VARCHAR(220) NOT NULL,
            `id_gudang` INT(11) NULL,
            `id_divisi` INT(11) NULL,
            `id_proyek` INT(11) NULL,
            `id_coa_wip` INT(11) NULL,
            `total_bahan_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `total_beban_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `total_biaya_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `tipe_selesai` VARCHAR(20) NULL,
            `id_barang_hasil` INT(11) NULL,
            `qty_hasil` DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
            `hpp_unit_hasil` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `id_jurnal_proses` INT(11) NULL,
            `id_jurnal_selesai` INT(11) NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'PROSES',
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_job_material` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_job` INT(11) NOT NULL,
            `id_barang` INT(11) NOT NULL,
            `nama_barang` VARCHAR(200) NOT NULL,
            `qty` DECIMAL(14,4) NOT NULL DEFAULT 1.0000,
            `unit_cost_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `total_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            PRIMARY KEY (`id`),
            KEY `idx_acc_jm_job` (`id_job`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_job_expense` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_job` INT(11) NOT NULL,
            `id_coa_kredit` INT(11) NOT NULL,
            `uraian` VARCHAR(200) NOT NULL,
            `nominal_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            PRIMARY KEY (`id`),
            KEY `idx_acc_je_job` (`id_job`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        /* ---- MANUFAKTUR (BOM, TAHAPAN, RENCANA, WO, BAHAN, PENYELESAIAN, VARIANS) ---- */
        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_mfg_stage` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `kode_tahapan` VARCHAR(30) NOT NULL,
            `nama_tahapan` VARCHAR(120) NOT NULL,
            `standar_biaya_jam` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `keterangan` VARCHAR(255) NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_acc_stg_kode` (`kode_tahapan`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_mfg_bom` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `kode_bom` VARCHAR(40) NOT NULL,
            `nama_bom` VARCHAR(180) NOT NULL,
            `id_barang_jadi` INT(11) NOT NULL,
            `qty_hasil` DECIMAL(14,4) NOT NULL DEFAULT 1.0000,
            `biaya_tenaga_kerja` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `biaya_overhead` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `total_estimasi_hpp` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `catatan` VARCHAR(255) NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_mfg_bom_item` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_bom` INT(11) NOT NULL,
            `id_barang` INT(11) NOT NULL,
            `qty` DECIMAL(14,4) NOT NULL DEFAULT 1.0000,
            `estimasi_cost_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            PRIMARY KEY (`id`),
            KEY `idx_acc_bomi_bom` (`id_bom`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_mfg_plan` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_rencana` VARCHAR(50) NOT NULL,
            `tgl_rencana` DATE NOT NULL,
            `target_selesai` DATE NULL,
            `id_bom` INT(11) NOT NULL,
            `qty_target` DECIMAL(14,4) NOT NULL DEFAULT 1.0000,
            `status` VARCHAR(25) NOT NULL DEFAULT 'DIRENCANAKAN',
            `catatan` VARCHAR(255) NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_mfg_wo` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_wo` VARCHAR(50) NOT NULL,
            `tgl_wo` DATE NOT NULL,
            `id_bom` INT(11) NOT NULL,
            `id_barang_jadi` INT(11) NOT NULL,
            `id_gudang` INT(11) NULL,
            `qty_rencana` DECIMAL(14,4) NOT NULL DEFAULT 1.0000,
            `qty_selesai` DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
            `biaya_bahan_aktual` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `biaya_konversi_aktual` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `biaya_standar_total` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `varians_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `status` VARCHAR(25) NOT NULL DEFAULT 'OPEN',
            `catatan` VARCHAR(255) NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_mfg_material_trx` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_trx` VARCHAR(50) NOT NULL,
            `tgl_trx` DATE NOT NULL,
            `id_wo` INT(11) NOT NULL,
            `jenis` VARCHAR(20) NOT NULL DEFAULT 'AMBIL',
            `id_barang` INT(11) NOT NULL,
            `qty` DECIMAL(14,4) NOT NULL DEFAULT 1.0000,
            `unit_cost_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `total_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `id_jurnal` INT(11) NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_mmt_wo` (`id_wo`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->_runDdl("CREATE TABLE IF NOT EXISTS `acc_mfg_finish` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `no_selesai` VARCHAR(50) NOT NULL,
            `tgl_selesai` DATE NOT NULL,
            `id_wo` INT(11) NOT NULL,
            `id_barang_jadi` INT(11) NOT NULL,
            `id_gudang` INT(11) NULL,
            `qty_hasil` DECIMAL(14,4) NOT NULL DEFAULT 1.0000,
            `total_hpp_idr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `hpp_per_unit` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `id_jurnal` INT(11) NULL,
            `created_by` INT(11) NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_mf_wo` (`id_wo`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        if ($this->_tableExists('acc_mfg_stage') && $db->count_all('acc_mfg_stage') == 0) {
            $db->insert_batch('acc_mfg_stage', [
                ['kode_tahapan' => 'STG-01', 'nama_tahapan' => 'Persiapan & Inspeksi Komponen', 'standar_biaya_jam' => 50000, 'keterangan' => 'QC komponen & kitting awal'],
                ['kode_tahapan' => 'STG-02', 'nama_tahapan' => 'Perakitan & Kalibrasi Unit',    'standar_biaya_jam' => 85000, 'keterangan' => 'Assembly dan uji kalibrasi'],
                ['kode_tahapan' => 'STG-03', 'nama_tahapan' => 'Pengemasan & QC Akhir',         'standar_biaya_jam' => 45000, 'keterangan' => 'Packaging siap kirim'],
            ]);
        }

        $db->db_debug        = $orig;
        self::$tablesChecked = true;
        return true;
    }

    /* ==================== PEKERJAAN PESANAN (JOB COSTING) ==================== */

    public function getJobList()
    {
        if (!$this->_tableExists('acc_job_order')) return [];
        return $this->db->select('j.*, g.nama_gudang, b.nama_barang AS nama_hasil, jp.no_jurnal AS no_jurnal_proses, js.no_jurnal AS no_jurnal_selesai')
            ->from('acc_job_order j')
            ->join('gudang g', 'g.id_gudang = j.id_gudang', 'left')
            ->join('barang b', 'b.id_barang = j.id_barang_hasil', 'left')
            ->join('acc_jurnal_header jp', 'jp.id = j.id_jurnal_proses', 'left')
            ->join('acc_jurnal_header js', 'js.id = j.id_jurnal_selesai', 'left')
            ->order_by('j.id', 'DESC')->limit(150)->get()->result();
    }

    public function createJobOrder(array $h, array $materials, array $expenses, $userId, $accEngine, $invVal = null)
    {
        $desc = trim((string) ($h['deskripsi'] ?? ''));
        if ($desc === '') return ['ok' => false, 'error' => 'Deskripsi pekerjaan pesanan wajib diisi.'];
        $tgl = !empty($h['tgl_pekerjaan']) ? $h['tgl_pekerjaan'] : date('Y-m-d');
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) return $periodCheck;
        $idGdg  = !empty($h['id_gudang']) ? (int) $h['id_gudang'] : 1;
        $coaWip = (int) ($h['id_coa_wip'] ?? 0) ?: $accEngine->getDefaultCoaId('coa_persediaan');
        $coaInv = $accEngine->getDefaultCoaId('coa_persediaan');
        if (!$coaWip || !$coaInv) return ['ok' => false, 'error' => 'Akun Persediaan / WIP belum dikonfigurasi.'];

        $totMat = 0.0; $cleanMat = [];
        foreach ($materials as $m) {
            $bid = (int) ($m['id_barang'] ?? 0);
            $qty = round(max(0, (float) ($m['qty'] ?? 0)), 4);
            if ($bid <= 0 || $qty <= 0) continue;
            $b = $this->db->select('nama_barang, avg_cost_idr, harga_beli_terakhir')->where('id_barang', $bid)->get('barang')->row();
            $uc = round((float) (($m['unit_cost_idr'] ?? 0) ?: ($b ? ($b->avg_cost_idr ?: $b->harga_beli_terakhir) : 0)), 2);
            $tot = round($qty * $uc, 2);
            $totMat = round($totMat + $tot, 2);
            $cleanMat[] = ['id_barang' => $bid, 'nama_barang' => $b ? $b->nama_barang : 'Bahan', 'qty' => $qty, 'unit_cost_idr' => $uc, 'total_idr' => $tot];
        }
        $totExp = 0.0; $cleanExp = [];
        foreach ($expenses as $e) {
            $cid = (int) ($e['id_coa_kredit'] ?? 0);
            $nom = round(max(0, (float) ($e['nominal_idr'] ?? 0)), 2);
            if ($cid <= 0 || $nom <= 0) continue;
            $totExp = round($totExp + $nom, 2);
            $cleanExp[] = ['id_coa_kredit' => $cid, 'uraian' => trim((string) ($e['uraian'] ?? 'Biaya Pekerjaan')), 'nominal_idr' => $nom];
        }
        if (empty($cleanMat) && empty($cleanExp)) return ['ok' => false, 'error' => 'Minimal isi 1 bahan baku atau 1 biaya pekerjaan.'];

        $no = $accEngine->generateNoDokumen('JOB_ORDER', 'JOB/VYM', $tgl);
        $this->db->trans_begin();

        $this->db->insert('acc_job_order', [
            'no_pekerjaan'     => $no,
            'tgl_pekerjaan'    => $tgl,
            'deskripsi'        => $desc,
            'id_gudang'        => $idGdg,
            'id_divisi'        => !empty($h['id_divisi']) ? (int) $h['id_divisi'] : null,
            'id_proyek'        => !empty($h['id_proyek']) ? (int) $h['id_proyek'] : null,
            'id_coa_wip'       => $coaWip,
            'total_bahan_idr'  => 0,
            'total_beban_idr'  => $totExp,
            'total_biaya_idr'  => $totExp,
            'id_jurnal_proses' => null,
            'status'           => 'PROSES',
            'created_by'       => (int) $userId,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
        $idJob = (int) $this->db->insert_id();

        if ($invVal && !empty($cleanMat)) {
            $totMat = 0.0;
            foreach ($cleanMat as &$cm) {
                $outRes = $invVal->recordStockOut([
                    'tgl_transaksi' => $tgl,
                    'id_barang'     => (int) $cm['id_barang'],
                    'id_gudang'     => $idGdg,
                    'jenis_mutasi'  => 'OUT',
                    'sumber_modul'  => 'JOB_COSTING',
                    'sumber_id'     => $idJob,
                    'sumber_no'     => $no,
                    'qty'           => $cm['qty'],
                    'keterangan'    => 'Pemakaian Bahan ' . $no,
                    'created_by'    => (int) $userId,
                ], false);
                if (empty($outRes['ok'])) {
                    $this->db->trans_rollback();
                    return ['ok' => false, 'error' => $outRes['error'] ?? ('Gagal memotong stok bahan ' . $cm['nama_barang'])];
                }
                if ((float) ($outRes['total_cost'] ?? 0) > 0) {
                    $cm['unit_cost_idr'] = round((float) $outRes['unit_cost'], 2);
                    $cm['total_idr']     = round((float) $outRes['total_cost'], 2);
                }
                $totMat = round($totMat + $cm['total_idr'], 2);
            }
            unset($cm);
        }
        $totAll = round($totMat + $totExp, 2);

        $idJurnal = null;
        if ($totAll > 0) {
            $jLines = [['id_coa' => $coaWip, 'debit_idr' => $totAll, 'kredit_idr' => 0, 'keterangan' => 'WIP Pekerjaan ' . $no]];
            if ($totMat > 0) $jLines[] = ['id_coa' => $coaInv, 'debit_idr' => 0, 'kredit_idr' => $totMat, 'keterangan' => 'Pemakaian Bahan ' . $no];
            foreach ($cleanExp as $ce) {
                $jLines[] = ['id_coa' => $ce['id_coa_kredit'], 'debit_idr' => 0, 'kredit_idr' => $ce['nominal_idr'], 'keterangan' => $ce['uraian']];
            }
            $distinctCoas = array_unique(array_column($jLines, 'id_coa'));
            if (count($distinctCoas) >= 2 || $totExp > 0) {
                $jRes = $accEngine->postJournal([
                    'tgl_jurnal'   => $tgl,
                    'sumber_modul' => 'JOB_COSTING',
                    'sumber_id'    => $idJob,
                    'sumber_no'    => $no,
                    'deskripsi'    => 'Pekerjaan Pesanan ' . $no . ' — ' . $desc,
                    'id_divisi'    => !empty($h['id_divisi']) ? (int) $h['id_divisi'] : null,
                    'id_proyek'    => !empty($h['id_proyek']) ? (int) $h['id_proyek'] : null,
                    'is_auto'      => 1,
                    'created_by'   => (int) $userId,
                ], $jLines, false);
                if (!$jRes['ok']) { $this->db->trans_rollback(); return $jRes; }
                $idJurnal = (int) $jRes['id_jurnal'];
            }
        }

        $this->db->where('id', $idJob)->update('acc_job_order', [
            'total_bahan_idr'  => $totMat,
            'total_biaya_idr'  => $totAll,
            'id_jurnal_proses' => $idJurnal,
        ]);
        if (!empty($cleanMat)) { foreach ($cleanMat as &$m) $m['id_job'] = $idJob; unset($m); $this->db->insert_batch('acc_job_material', $cleanMat); }
        if (!empty($cleanExp)) { foreach ($cleanExp as &$e) $e['id_job'] = $idJob; unset($e); $this->db->insert_batch('acc_job_expense', $cleanExp); }
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Gagal membuat pekerjaan pesanan.']; }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idJob, 'no_pekerjaan' => $no];
    }

    public function finishJobOrder($idJob, array $d, $userId, $accEngine, $invVal)
    {
        $job = $this->db->where('id', (int) $idJob)->get('acc_job_order')->row();
        if (!$job) return ['ok' => false, 'error' => 'Pekerjaan pesanan tidak ditemukan.'];
        if ($job->status === 'SELESAI') return ['ok' => false, 'error' => 'Pekerjaan ini sudah diselesaikan.'];

        $tipe   = strtoupper(trim((string) ($d['tipe_selesai'] ?? 'BARANG')));
        $tgl    = !empty($d['tgl_selesai']) ? $d['tgl_selesai'] : date('Y-m-d');
        $qty    = max(1, (float) ($d['qty_hasil'] ?? 1));
        $idBrg  = !empty($d['id_barang_hasil']) ? (int) $d['id_barang_hasil'] : null;
        $tot    = round((float) $job->total_biaya_idr, 2);
        $hppU   = $qty > 0 ? round($tot / $qty, 2) : 0.0;
        $coaWip = (int) ($job->id_coa_wip ?: $accEngine->getDefaultCoaId('coa_persediaan'));
        $coaDst = ($tipe === 'AKUN' && !empty($d['id_coa_tujuan'])) ? (int) $d['id_coa_tujuan'] : $accEngine->getDefaultCoaId('coa_persediaan');

        $this->db->trans_begin();
        $idJurnal = null;
        if ($tot > 0 && $coaDst && $coaWip && $coaDst !== $coaWip) {
            $jRes = $accEngine->postJournal([
                'tgl_jurnal'   => $tgl,
                'sumber_modul' => 'JOB_FINISH',
                'sumber_id'    => (int) $job->id,
                'sumber_no'    => $job->no_pekerjaan . '-FIN',
                'deskripsi'    => 'Penyelesaian Pekerjaan Pesanan ' . $job->no_pekerjaan,
                'is_auto'      => 1,
                'created_by'   => (int) $userId,
            ], [
                ['id_coa' => $coaDst, 'debit_idr' => $tot, 'kredit_idr' => 0, 'keterangan' => 'Penyelesaian ' . $job->no_pekerjaan],
                ['id_coa' => $coaWip, 'debit_idr' => 0, 'kredit_idr' => $tot, 'keterangan' => 'Tutup WIP ' . $job->no_pekerjaan],
            ], false);
            if (!$jRes['ok']) { $this->db->trans_rollback(); return $jRes; }
            $idJurnal = (int) $jRes['id_jurnal'];
        }
        if ($tipe === 'BARANG' && $idBrg && $hppU > 0 && !empty($job->id_gudang)) {
            $inRes = $invVal->recordStockIn([
                'tgl_transaksi' => $tgl,
                'id_barang'     => $idBrg,
                'id_gudang'     => (int) $job->id_gudang,
                'jenis_mutasi'  => 'IN',
                'sumber_modul'  => 'JOB_FINISH',
                'sumber_id'     => (int) $job->id,
                'sumber_no'     => $job->no_pekerjaan,
                'unit_cost_idr' => $hppU,
                'qty'           => $qty,
                'keterangan'    => 'Hasil Pekerjaan Pesanan ' . $job->no_pekerjaan,
            ], false, null);
            if (empty($inRes['ok'])) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => $inRes['error'] ?? 'Gagal mencatat stok barang hasil pekerjaan.'];
            }
        }
        $this->db->where('id', (int) $job->id)->update('acc_job_order', [
            'tgl_selesai'       => $tgl,
            'tipe_selesai'      => $tipe,
            'id_barang_hasil'   => $idBrg,
            'qty_hasil'         => $qty,
            'hpp_unit_hasil'    => $hppU,
            'id_jurnal_selesai' => $idJurnal,
            'status'            => 'SELESAI',
        ]);
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Gagal menyelesaikan pekerjaan pesanan.']; }
        $this->db->trans_commit();
        return ['ok' => true, 'hpp_unit' => $hppU];
    }

    /* ==================== MANUFAKTUR ==================== */

    public function getStages() { return $this->_tableExists('acc_mfg_stage') ? $this->db->order_by('kode_tahapan', 'ASC')->get('acc_mfg_stage')->result() : []; }

    public function saveStage(array $d)
    {
        $kode = strtoupper(trim((string) ($d['kode_tahapan'] ?? '')));
        $nama = trim((string) ($d['nama_tahapan'] ?? ''));
        if ($kode === '' || $nama === '') return ['ok' => false, 'error' => 'Kode dan Nama Tahapan wajib diisi.'];
        $this->db->insert('acc_mfg_stage', ['kode_tahapan' => $kode, 'nama_tahapan' => $nama, 'standar_biaya_jam' => round(max(0, (float) ($d['standar_biaya_jam'] ?? 0)), 2), 'keterangan' => trim((string) ($d['keterangan'] ?? '')) ?: null]);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function getBomList()
    {
        if (!$this->_tableExists('acc_mfg_bom')) return [];
        return $this->db->select('bom.*, b.kode_barang, b.nama_barang AS nama_produk, COUNT(bi.id) AS jml_bahan', false)
            ->from('acc_mfg_bom bom')
            ->join('barang b', 'b.id_barang = bom.id_barang_jadi', 'left')
            ->join('acc_mfg_bom_item bi', 'bi.id_bom = bom.id', 'left')
            ->group_by('bom.id')->order_by('bom.id', 'DESC')->get()->result();
    }

    public function saveBom(array $h, array $items)
    {
        $nama = trim((string) ($h['nama_bom'] ?? ''));
        $idBj = (int) ($h['id_barang_jadi'] ?? 0);
        if ($nama === '' || $idBj <= 0) return ['ok' => false, 'error' => 'Nama Formula (BOM) dan Produk Jadi wajib diisi.'];
        $kode = strtoupper(trim((string) ($h['kode_bom'] ?? ''))) ?: ('BOM-' . date('Ymd-His'));
        $btk  = round(max(0, (float) ($h['biaya_tenaga_kerja'] ?? 0)), 2);
        $bov  = round(max(0, (float) ($h['biaya_overhead'] ?? 0)), 2);

        $totMat = 0.0; $clean = [];
        foreach ($items as $it) {
            $bid = (int) ($it['id_barang'] ?? 0);
            $qty = round(max(0, (float) ($it['qty'] ?? 0)), 4);
            $cst = round(max(0, (float) ($it['estimasi_cost_idr'] ?? 0)), 2);
            if ($bid <= 0 || $qty <= 0) continue;
            $totMat = round($totMat + ($qty * $cst), 2);
            $clean[] = ['id_barang' => $bid, 'qty' => $qty, 'estimasi_cost_idr' => $cst];
        }
        if (empty($clean)) return ['ok' => false, 'error' => 'Minimal 1 bahan baku BOM wajib diisi.'];

        $this->db->trans_begin();
        $this->db->insert('acc_mfg_bom', [
            'kode_bom'           => $kode,
            'nama_bom'           => $nama,
            'id_barang_jadi'     => $idBj,
            'qty_hasil'          => max(1, (float) ($h['qty_hasil'] ?? 1)),
            'biaya_tenaga_kerja' => $btk,
            'biaya_overhead'     => $bov,
            'total_estimasi_hpp' => round($totMat + $btk + $bov, 2),
            'catatan'            => trim((string) ($h['catatan'] ?? '')) ?: null,
            'created_at'         => date('Y-m-d H:i:s'),
        ]);
        $idBom = (int) $this->db->insert_id();
        foreach ($clean as &$c) $c['id_bom'] = $idBom;
        unset($c);
        $this->db->insert_batch('acc_mfg_bom_item', $clean);
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Gagal menyimpan BOM.']; }
        $this->db->trans_commit();
        return ['ok' => true, 'id' => $idBom, 'kode_bom' => $kode];
    }

    public function getPlans()
    {
        if (!$this->_tableExists('acc_mfg_plan')) return [];
        return $this->db->select('pl.*, bom.kode_bom, bom.nama_bom, b.nama_barang AS nama_produk')
            ->from('acc_mfg_plan pl')
            ->join('acc_mfg_bom bom', 'bom.id = pl.id_bom', 'left')
            ->join('barang b', 'b.id_barang = bom.id_barang_jadi', 'left')
            ->order_by('pl.id', 'DESC')->get()->result();
    }

    public function savePlan(array $d, $userId, $accEngine)
    {
        $idBom = (int) ($d['id_bom'] ?? 0);
        if ($idBom <= 0) return ['ok' => false, 'error' => 'Formula BOM wajib dipilih.'];
        $tgl = !empty($d['tgl_rencana']) ? $d['tgl_rencana'] : date('Y-m-d');
        $no  = $accEngine->generateNoDokumen('MFG_PLAN', 'MPS/VYM', $tgl);
        $this->db->insert('acc_mfg_plan', [
            'no_rencana'     => $no,
            'tgl_rencana'    => $tgl,
            'target_selesai' => !empty($d['target_selesai']) ? $d['target_selesai'] : date('Y-m-d', strtotime($tgl . ' +14 days')),
            'id_bom'         => $idBom,
            'qty_target'     => max(1, (float) ($d['qty_target'] ?? 1)),
            'status'         => 'DIRENCANAKAN',
            'catatan'        => trim((string) ($d['catatan'] ?? '')) ?: null,
            'created_by'     => (int) $userId,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true, 'no_rencana' => $no];
    }

    public function getWoList()
    {
        if (!$this->_tableExists('acc_mfg_wo')) return [];
        return $this->db->select('w.*, bom.kode_bom, bom.nama_bom, b.nama_barang AS nama_produk, g.nama_gudang')
            ->from('acc_mfg_wo w')
            ->join('acc_mfg_bom bom', 'bom.id = w.id_bom', 'left')
            ->join('barang b', 'b.id_barang = w.id_barang_jadi', 'left')
            ->join('gudang g', 'g.id_gudang = w.id_gudang', 'left')
            ->order_by('w.id', 'DESC')->limit(150)->get()->result();
    }

    public function createWo(array $d, $userId, $accEngine)
    {
        $idBom = (int) ($d['id_bom'] ?? 0);
        $bom   = $this->db->where('id', $idBom)->get('acc_mfg_bom')->row();
        if (!$bom) return ['ok' => false, 'error' => 'Formula Produksi (BOM) tidak ditemukan.'];
        $qty = max(1, (float) ($d['qty_rencana'] ?? 1));
        $tgl = !empty($d['tgl_wo']) ? $d['tgl_wo'] : date('Y-m-d');
        $no  = $accEngine->generateNoDokumen('MFG_WO', 'WO/VYM', $tgl);
        $mult = $bom->qty_hasil > 0 ? ($qty / (float) $bom->qty_hasil) : $qty;
        $std  = round((float) $bom->total_estimasi_hpp * $mult, 2);

        $this->db->insert('acc_mfg_wo', [
            'no_wo'                 => $no,
            'tgl_wo'                => $tgl,
            'id_bom'                => $idBom,
            'id_barang_jadi'        => (int) $bom->id_barang_jadi,
            'id_gudang'             => !empty($d['id_gudang']) ? (int) $d['id_gudang'] : null,
            'qty_rencana'           => $qty,
            'biaya_konversi_aktual' => round(((float) $bom->biaya_tenaga_kerja + (float) $bom->biaya_overhead) * $mult, 2),
            'biaya_standar_total'   => $std,
            'status'                => 'OPEN',
            'catatan'               => trim((string) ($d['catatan'] ?? '')) ?: null,
            'created_by'            => (int) $userId,
            'created_at'            => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true, 'id' => (int) $this->db->insert_id(), 'no_wo' => $no];
    }

    public function getMaterialTrxList()
    {
        if (!$this->_tableExists('acc_mfg_material_trx')) return [];
        return $this->db->select('t.*, w.no_wo, b.kode_barang, b.nama_barang, jh.no_jurnal')
            ->from('acc_mfg_material_trx t')
            ->join('acc_mfg_wo w', 'w.id = t.id_wo', 'left')
            ->join('barang b', 'b.id_barang = t.id_barang', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = t.id_jurnal', 'left')
            ->order_by('t.id', 'DESC')->limit(150)->get()->result();
    }

    public function postMaterialTrx(array $d, $userId, $accEngine, $invVal = null)
    {
        $idWo  = (int) ($d['id_wo'] ?? 0);
        $idBrg = (int) ($d['id_barang'] ?? 0);
        $qty   = round(max(0, (float) ($d['qty'] ?? 0)), 4);
        $jenis = strtoupper(trim((string) ($d['jenis'] ?? 'AMBIL'))) === 'KEMBALI' ? 'KEMBALI' : 'AMBIL';
        $wo    = $this->db->where('id', $idWo)->get('acc_mfg_wo')->row();
        $brg   = $this->db->where('id_barang', $idBrg)->get('barang')->row();
        if (!$wo || !$brg || $qty <= 0) return ['ok' => false, 'error' => 'WO, Bahan Baku, dan Qty > 0 wajib diisi.'];

        $uc  = round((float) (($d['unit_cost_idr'] ?? 0) ?: ($brg->avg_cost_idr ?: $brg->harga_beli_terakhir ?: 0)), 2);
        $tot = round($qty * $uc, 2);
        $tgl = !empty($d['tgl_trx']) ? $d['tgl_trx'] : date('Y-m-d');
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) return $periodCheck;
        $no    = $accEngine->generateNoDokumen('MFG_MAT', $jenis === 'AMBIL' ? 'MI/VYM' : 'MR/VYM', $tgl);
        $idGdg = !empty($d['id_gudang']) ? (int) $d['id_gudang'] : (int) ($wo->id_gudang ?: 1);

        $coaWip = (int) ($d['id_coa_wip'] ?? 0);
        $coaInv = $invVal ? $invVal->getItemInventoryCoaId($idBrg) : $accEngine->getDefaultCoaId('coa_persediaan');

        $this->db->trans_begin();

        $this->db->insert('acc_mfg_material_trx', [
            'no_trx' => $no, 'tgl_trx' => $tgl, 'id_wo' => $idWo, 'jenis' => $jenis,
            'id_barang' => $idBrg, 'qty' => $qty, 'unit_cost_idr' => $uc, 'total_idr' => $tot,
            'id_jurnal' => null, 'created_by' => (int) $userId, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        $idTrx = (int) $this->db->insert_id();

        if ($invVal) {
            if ($jenis === 'AMBIL') {
                $stRes = $invVal->recordStockOut([
                    'tgl_transaksi' => $tgl, 'id_barang' => $idBrg, 'id_gudang' => $idGdg,
                    'jenis_mutasi' => 'OUT', 'sumber_modul' => 'MFG_MATERIAL', 'sumber_id' => $idTrx, 'sumber_no' => $no,
                    'qty' => $qty, 'keterangan' => 'Pengambilan Bahan ' . $wo->no_wo, 'created_by' => (int) $userId,
                ], false);
                if (empty($stRes['ok'])) { $this->db->trans_rollback(); return ['ok' => false, 'error' => $stRes['error'] ?? 'Gagal memotong stok bahan baku.']; }
                if ((float) ($stRes['total_cost'] ?? 0) > 0) {
                    $uc  = round((float) $stRes['unit_cost'], 2);
                    $tot = round((float) $stRes['total_cost'], 2);
                }
            } else {
                $stRes = $invVal->recordStockIn([
                    'tgl_transaksi' => $tgl, 'id_barang' => $idBrg, 'id_gudang' => $idGdg,
                    'jenis_mutasi' => 'IN', 'sumber_modul' => 'MFG_MATERIAL', 'sumber_id' => $idTrx, 'sumber_no' => $no,
                    'unit_cost_idr' => $uc, 'qty' => $qty, 'keterangan' => 'Pengembalian Bahan ' . $wo->no_wo, 'created_by' => (int) $userId,
                ], false);
                if (empty($stRes['ok'])) { $this->db->trans_rollback(); return ['ok' => false, 'error' => $stRes['error'] ?? 'Gagal mengembalikan stok bahan baku.']; }
            }
        }

        $idJurnal = null;
        if ($tot > 0 && $coaWip > 0 && $coaInv && $coaWip !== $coaInv) {
            $lines = ($jenis === 'AMBIL')
                ? [
                    ['id_coa' => $coaWip, 'debit_idr' => $tot, 'kredit_idr' => 0, 'keterangan' => 'Pengambilan Bahan ' . $brg->nama_barang . ' (' . $wo->no_wo . ')'],
                    ['id_coa' => $coaInv, 'debit_idr' => 0, 'kredit_idr' => $tot, 'keterangan' => 'Keluar Bahan Baku ' . $no],
                ]
                : [
                    ['id_coa' => $coaInv, 'debit_idr' => $tot, 'kredit_idr' => 0, 'keterangan' => 'Pengembalian Bahan ' . $brg->nama_barang . ' (' . $wo->no_wo . ')'],
                    ['id_coa' => $coaWip, 'debit_idr' => 0, 'kredit_idr' => $tot, 'keterangan' => 'Kembali dari WIP ' . $no],
                ];
            $jRes = $accEngine->postJournal([
                'tgl_jurnal' => $tgl, 'sumber_modul' => 'MFG_MATERIAL', 'sumber_id' => $idTrx, 'sumber_no' => $no,
                'deskripsi'  => ($jenis === 'AMBIL' ? 'Pengambilan' : 'Pengembalian') . ' Bahan Baku ' . $wo->no_wo,
                'is_auto'    => 1, 'created_by' => (int) $userId,
            ], $lines, false);
            if (!$jRes['ok']) { $this->db->trans_rollback(); return $jRes; }
            $idJurnal = (int) $jRes['id_jurnal'];
        }

        $this->db->where('id', $idTrx)->update('acc_mfg_material_trx', [
            'unit_cost_idr' => $uc, 'total_idr' => $tot, 'id_jurnal' => $idJurnal,
        ]);
        $newMat = round((float) $wo->biaya_bahan_aktual + ($jenis === 'AMBIL' ? $tot : -$tot), 2);
        $totAct = round(max(0, $newMat) + (float) $wo->biaya_konversi_aktual, 2);
        $this->db->where('id', $idWo)->update('acc_mfg_wo', [
            'biaya_bahan_aktual' => max(0, $newMat),
            'varians_idr'        => round($totAct - (float) $wo->biaya_standar_total, 2),
            'status'             => 'PROSES',
        ]);
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Gagal menyimpan transaksi bahan baku.']; }
        $this->db->trans_commit();
        return ['ok' => true, 'no_trx' => $no];
    }

    public function getFinishList()
    {
        if (!$this->_tableExists('acc_mfg_finish')) return [];
        return $this->db->select('f.*, w.no_wo, b.kode_barang, b.nama_barang AS nama_produk, g.nama_gudang, jh.no_jurnal')
            ->from('acc_mfg_finish f')
            ->join('acc_mfg_wo w', 'w.id = f.id_wo', 'left')
            ->join('barang b', 'b.id_barang = f.id_barang_jadi', 'left')
            ->join('gudang g', 'g.id_gudang = f.id_gudang', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = f.id_jurnal', 'left')
            ->order_by('f.id', 'DESC')->limit(150)->get()->result();
    }

    public function postFinishGoods(array $d, $userId, $accEngine, $invVal)
    {
        $idWo = (int) ($d['id_wo'] ?? 0);
        $wo   = $this->db->where('id', $idWo)->get('acc_mfg_wo')->row();
        if (!$wo) return ['ok' => false, 'error' => 'Work Order tidak ditemukan.'];
        $qty  = round(max(0, (float) ($d['qty_hasil'] ?? 0)), 4);
        if ($qty <= 0) return ['ok' => false, 'error' => 'Qty hasil produksi harus > 0.'];

        $tgl = !empty($d['tgl_selesai']) ? $d['tgl_selesai'] : date('Y-m-d');
        $periodCheck = $accEngine->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) return $periodCheck;

        // Allocate remaining unabsorbed WO cost proportionally across partial completions (prevents double-counting 100% WO cost)
        $alreadyRow  = $this->db->select('COALESCE(SUM(total_hpp_idr), 0) AS used_cost', false)->where('id_wo', $idWo)->get('acc_mfg_finish')->row();
        $usedCost    = $alreadyRow ? round((float) $alreadyRow->used_cost, 2) : 0.0;
        $totalWoCost = round(((float) $wo->biaya_bahan_aktual + (float) $wo->biaya_konversi_aktual) ?: (float) $wo->biaya_standar_total, 2);
        $remCost     = round(max(0.0, $totalWoCost - $usedCost), 2);
        $remQty      = round(max($qty, (float) $wo->qty_rencana - (float) $wo->qty_selesai), 4);
        $totCost     = ($remQty > 0) ? round($remCost * min(1.0, $qty / $remQty), 2) : $remCost;
        $hppUnit     = $qty > 0 ? round($totCost / $qty, 2) : 0.0;
        $no          = $accEngine->generateNoDokumen('MFG_FIN', 'FG/VYM', $tgl);
        $idGdg       = !empty($d['id_gudang']) ? (int) $d['id_gudang'] : (int) ($wo->id_gudang ?: 1);

        $coaInv = $invVal ? $invVal->getItemInventoryCoaId((int) $wo->id_barang_jadi) : $accEngine->getDefaultCoaId('coa_persediaan');
        $coaWip = (int) ($d['id_coa_wip'] ?? 0);

        $this->db->trans_begin();

        $this->db->insert('acc_mfg_finish', [
            'no_selesai' => $no, 'tgl_selesai' => $tgl, 'id_wo' => $idWo, 'id_barang_jadi' => (int) $wo->id_barang_jadi,
            'id_gudang' => $idGdg, 'qty_hasil' => $qty, 'total_hpp_idr' => $totCost, 'hpp_per_unit' => $hppUnit,
            'id_jurnal' => null, 'created_by' => (int) $userId, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        $idFin = (int) $this->db->insert_id();

        $idJurnal = null;
        if ($totCost > 0 && $coaInv && $coaWip > 0 && $coaInv !== $coaWip) {
            $jRes = $accEngine->postJournal([
                'tgl_jurnal' => $tgl, 'sumber_modul' => 'MFG_FINISH', 'sumber_id' => $idFin, 'sumber_no' => $no,
                'deskripsi'  => 'Penyelesaian Barang Jadi ' . $wo->no_wo . ' (' . $qty . ' unit)',
                'is_auto'    => 1, 'created_by' => (int) $userId,
            ], [
                ['id_coa' => $coaInv, 'debit_idr' => $totCost, 'kredit_idr' => 0, 'keterangan' => 'Masuk Barang Jadi ' . $no],
                ['id_coa' => $coaWip, 'debit_idr' => 0, 'kredit_idr' => $totCost, 'keterangan' => 'Selesai WIP ' . $wo->no_wo],
            ], false);
            if (!$jRes['ok']) { $this->db->trans_rollback(); return $jRes; }
            $idJurnal = (int) $jRes['id_jurnal'];
            $this->db->where('id', $idFin)->update('acc_mfg_finish', ['id_jurnal' => $idJurnal]);
        }

        if ($hppUnit > 0) {
            $inRes = $invVal->recordStockIn([
                'tgl_transaksi' => $tgl, 'id_barang' => (int) $wo->id_barang_jadi, 'id_gudang' => $idGdg,
                'jenis_mutasi' => 'IN', 'sumber_modul' => 'MFG_FINISH', 'sumber_id' => $idFin, 'sumber_no' => $no,
                'unit_cost_idr' => $hppUnit, 'qty' => $qty, 'keterangan' => 'Hasil Produksi ' . $wo->no_wo,
            ], false, null);
            if (empty($inRes['ok'])) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => $inRes['error'] ?? 'Gagal mencatat stok barang jadi.'];
            }
        }

        $newDone = round((float) $wo->qty_selesai + $qty, 4);
        $this->db->where('id', $idWo)->update('acc_mfg_wo', [
            'qty_selesai' => $newDone,
            'status'      => ($newDone >= (float) $wo->qty_rencana) ? 'SELESAI' : 'PROSES',
        ]);
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); return ['ok' => false, 'error' => 'Gagal menyelesaikan barang jadi.']; }
        $this->db->trans_commit();
        return ['ok' => true, 'no_selesai' => $no, 'hpp_per_unit' => $hppUnit];
    }
}
