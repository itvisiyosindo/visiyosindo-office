<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_tracking_perizinan extends CI_Model
{
    protected static $tablesChecked = false;
    public $lastSchemaError = '';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->ensureTables();
    }

    private function _resolveDb()
    {
        // CI3 CI_Model resolves $this->db via __get(), so isset($this->db) is false
        if (function_exists('get_instance')) {
            return $this->db;
        }
        return property_exists($this, 'db') ? $this->db : null;
    }

    private function _tableExists($tableName)
    {
        $db = $this->_resolveDb();
        if (!$db) {
            return false;
        }
        $q = @$db->query("SHOW TABLES LIKE " . $db->escape($tableName));
        return ($q && $q->num_rows() > 0);
    }

    private function _runCreate($sqlUtf8mb4)
    {
        $db = $this->_resolveDb();
        if (!$db) {
            return false;
        }
        if (@$db->query($sqlUtf8mb4)) {
            return true;
        }
        $sqlUtf8 = str_replace('DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci', 'DEFAULT CHARSET=utf8', $sqlUtf8mb4);
        if (@$db->query($sqlUtf8)) {
            return true;
        }
        $err = $db->error();
        $this->lastSchemaError = isset($err['message']) ? ($err['code'] . ': ' . $err['message']) : 'Unknown CREATE TABLE error';
        log_message('error', 'Md_tracking_perizinan CREATE TABLE failed: ' . $this->lastSchemaError);
        return false;
    }

    public function ensureTables()
    {
        if (self::$tablesChecked) {
            return true;
        }
        $db = $this->_resolveDb();
        if (!$db) {
            return false;
        }
        if (empty($db->conn_id)) {
            $db->initialize();
        }
        if (empty($db->conn_id)) {
            return false;
        }

        $origDebug = $db->db_debug;
        $db->db_debug = FALSE;

        $hadInstansi = $this->_tableExists('tp_instansi');

        $ddls = [
            'tp_instansi' => "CREATE TABLE IF NOT EXISTS `tp_instansi` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode` VARCHAR(50) NOT NULL,
                `nama` VARCHAR(100) NOT NULL,
                `nama_lengkap` VARCHAR(200) NULL DEFAULT NULL,
                `urutan` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_tp_instansi_kode` (`kode`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_jenis_perizinan' => "CREATE TABLE IF NOT EXISTS `tp_jenis_perizinan` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_instansi` INT(11) UNSIGNED NOT NULL,
                `nama` VARCHAR(150) NOT NULL,
                `deskripsi` VARCHAR(255) NULL DEFAULT NULL,
                `urutan` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_tp_jenis_instansi` (`id_instansi`, `is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_master_dokumen' => "CREATE TABLE IF NOT EXISTS `tp_master_dokumen` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_jenis` INT(11) UNSIGNED NOT NULL,
                `nama_dokumen` VARCHAR(255) NOT NULL,
                `keterangan_default` VARCHAR(255) NULL DEFAULT NULL,
                `wajib` TINYINT(1) NOT NULL DEFAULT 1,
                `urutan` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_tp_master_dok_jenis` (`id_jenis`, `is_active`, `urutan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_tracking' => "CREATE TABLE IF NOT EXISTS `tp_tracking` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode_tracking` VARCHAR(60) NOT NULL,
                `id_instansi` INT(11) UNSIGNED NOT NULL,
                `id_jenis` INT(11) UNSIGNED NOT NULL,
                `nama_produk` VARCHAR(255) NOT NULL,
                `no_pengajuan` VARCHAR(120) NULL DEFAULT NULL,
                `pic_regulatory` VARCHAR(150) NULL DEFAULT NULL,
                `status` ENUM('proses','revisi','selesai','batal') NOT NULL DEFAULT 'proses',
                `catatan_umum` TEXT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `updated_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_tp_tracking_kode` (`kode_tracking`),
                KEY `idx_tp_tracking_instansi` (`id_instansi`, `id_jenis`, `is_deleted`),
                KEY `idx_tp_tracking_status` (`status`, `is_deleted`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_tracking_dokumen' => "CREATE TABLE IF NOT EXISTS `tp_tracking_dokumen` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_tracking` INT(11) UNSIGNED NOT NULL,
                `id_master_dokumen` INT(11) UNSIGNED NULL DEFAULT NULL,
                `nama_dokumen` VARCHAR(255) NOT NULL,
                `is_tambahan` TINYINT(1) NOT NULL DEFAULT 0,
                `instansi_penerbit` VARCHAR(180) NULL DEFAULT NULL,
                `tgl_dokumen` DATE NULL DEFAULT NULL,
                `link_dokumen` VARCHAR(500) NULL DEFAULT NULL,
                `status_dokumen` ENUM('belum','proses','lengkap','kendala') NOT NULL DEFAULT 'belum',
                `catatan` TEXT NULL,
                `verifikasi_status` ENUM('belum','proses','ok','revisi') NOT NULL DEFAULT 'belum',
                `link_bukti_verifikasi` VARCHAR(500) NULL DEFAULT NULL,
                `urutan` INT(11) NOT NULL DEFAULT 0,
                `updated_by` INT(11) NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_tp_tdok_tracking` (`id_tracking`, `urutan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_surat_kontrol' => "CREATE TABLE IF NOT EXISTS `tp_surat_kontrol` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_tracking` INT(11) UNSIGNED NOT NULL,
                `no_surat_kontrol` VARCHAR(120) NULL DEFAULT NULL,
                `tgl_kunjungan` DATE NOT NULL,
                `nama_produk` VARCHAR(255) NULL DEFAULT NULL,
                `lokasi_tujuan` VARCHAR(150) NOT NULL DEFAULT 'Kemenkes RI',
                `petugas_regulatory` VARCHAR(150) NULL DEFAULT NULL,
                `pic_instansi` VARCHAR(150) NULL DEFAULT NULL,
                `detail_data` TEXT NULL,
                `hasil_kunjungan` TEXT NOT NULL,
                `tindak_lanjut` TEXT NULL,
                `status_kontrol` ENUM('terjadwal','selesai','perlu_revisi','disetujui') NOT NULL DEFAULT 'selesai',
                `link_dokumen` TEXT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_tp_sk_tracking` (`id_tracking`, `is_deleted`, `tgl_kunjungan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_tracking_histori' => "CREATE TABLE IF NOT EXISTS `tp_tracking_histori` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_tracking` INT(11) UNSIGNED NOT NULL,
                `tgl_proses` DATE NOT NULL,
                `tahap` VARCHAR(120) NOT NULL,
                `keterangan` TEXT NOT NULL,
                `link_bukti` VARCHAR(500) NULL DEFAULT NULL,
                `oleh_nama` VARCHAR(150) NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_tp_histori_tracking` (`id_tracking`, `is_deleted`, `tgl_proses`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_notif_log' => "CREATE TABLE IF NOT EXISTS `tp_notif_log` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `tipe` ENUM('TRACKING_MANUAL','AKL_REMINDER') NOT NULL,
                `ref_id` INT(11) UNSIGNED NOT NULL,
                `milestone` VARCHAR(80) NULL DEFAULT NULL,
                `target` VARCHAR(180) NOT NULL,
                `status_kirim` VARCHAR(40) NOT NULL DEFAULT 'SENT',
                `pesan_ringkas` VARCHAR(255) NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_tp_notif_dedup` (`tipe`, `ref_id`, `milestone`, `target`),
                KEY `idx_tp_notif_created` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            'tp_config' => "CREATE TABLE IF NOT EXISTS `tp_config` (
                `config_key` VARCHAR(80) NOT NULL,
                `config_value` TEXT NULL,
                `updated_by` INT(11) NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`config_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",
        ];

        foreach ($ddls as $tbl => $sql) {
            if (!$this->_tableExists($tbl)) {
                $this->_runCreate($sql);
            }
        }

        // Upgrade kolom link_dokumen pada tp_surat_kontrol agar muat banyak link Drive (JSON)
        if ($this->_tableExists('tp_surat_kontrol')) {
            $qCol = @$db->query("SHOW COLUMNS FROM `tp_surat_kontrol` LIKE 'link_dokumen'");
            $col  = (is_object($qCol) && method_exists($qCol, 'row')) ? $qCol->row() : null;
            if ($col && stripos((string) ($col->Type ?? ''), 'varchar') !== false) {
                @$db->query("ALTER TABLE `tp_surat_kontrol` MODIFY COLUMN `link_dokumen` TEXT NULL");
            }
        }

        if (!$hadInstansi && $this->_tableExists('tp_instansi')) {
            $cnt = (int) $this->db->count_all('tp_instansi');
            if ($cnt === 0) {
                $this->_seedInitialMaster();
            }
        }

        $db->db_debug = $origDebug;
        if (empty($this->lastSchemaError)) {
            self::$tablesChecked = true;
        }
        return empty($this->lastSchemaError);
    }

    /**
     * Seed awal instansi, jenis perizinan, dan contoh dokumen standar dari hasil meeting.
     * Daftar dokumen resmi bisa ditambah/ubah langsung melalui menu Master Dokumen.
     */
    private function _seedInitialMaster()
    {
        $now = date('Y-m-d H:i:s');
        $instansiSeed = [
            ['kode' => 'kemenkes', 'nama' => 'Kemenkes', 'nama_lengkap' => 'Kementerian Kesehatan RI', 'urutan' => 1],
            ['kode' => 'bapeten',  'nama' => 'BAPETEN',  'nama_lengkap' => 'Badan Pengawas Tenaga Nuklir', 'urutan' => 2],
            ['kode' => 'kemendag', 'nama' => 'Kemendag', 'nama_lengkap' => 'Kementerian Perdagangan RI', 'urutan' => 3],
        ];

        $instIds = [];
        foreach ($instansiSeed as $row) {
            $row['is_active'] = 1;
            $row['created_at'] = $now;
            $this->db->insert('tp_instansi', $row);
            $instIds[$row['kode']] = (int) $this->db->insert_id();
        }

        $jenisSeed = [
            'kemenkes' => [
                ['nama' => 'AKL', 'deskripsi' => 'Izin Edar Alat Kesehatan Luar Negeri', 'urutan' => 1],
                ['nama' => 'AKD', 'deskripsi' => 'Izin Edar Alat Kesehatan Dalam Negeri', 'urutan' => 2],
            ],
            'bapeten' => [
                ['nama' => 'KTUN', 'deskripsi' => 'Keputusan Tata Usaha Negara (Izin Pemanfaatan)', 'urutan' => 1],
                ['nama' => 'Izin Impor', 'deskripsi' => 'Izin Impor Sumber Radiasi Pengion', 'urutan' => 2],
                ['nama' => 'Izin Pengalihan', 'deskripsi' => 'Izin Pengalihan Sumber Radiasi Pengion', 'urutan' => 3],
                ['nama' => 'Persetujuan Impor', 'deskripsi' => 'Pengurusan Persetujuan Impor BAPETEN', 'urutan' => 4],
                ['nama' => 'SUKET', 'deskripsi' => 'Surat Keterangan BAPETEN', 'urutan' => 5],
                ['nama' => 'Surat Pernyataan Bukan Sumber Radiasi Pengion', 'deskripsi' => 'Pernyataan produk bukan sumber radiasi pengion', 'urutan' => 6],
            ],
            'kemendag' => [
                ['nama' => 'Persetujuan Impor (PI)', 'deskripsi' => 'Persetujuan Impor Kementerian Perdagangan', 'urutan' => 1],
            ],
        ];

        $jenisIds = [];
        foreach ($jenisSeed as $kode => $list) {
            if (empty($instIds[$kode])) {
                continue;
            }
            foreach ($list as $j) {
                $this->db->insert('tp_jenis_perizinan', [
                    'id_instansi' => $instIds[$kode],
                    'nama'        => $j['nama'],
                    'deskripsi'   => $j['deskripsi'],
                    'urutan'      => $j['urutan'],
                    'is_active'   => 1,
                    'created_at'  => $now,
                ]);
                $jenisIds[$kode . ':' . $j['nama']] = (int) $this->db->insert_id();
            }
        }

        // Contoh awal dokumen standar AKL (yang disebutkan di meeting; daftar lengkap dapat diedit di Master Dokumen)
        if (!empty($jenisIds['kemenkes:AKL'])) {
            $aklDocs = [
                'Data Administrasi',
                'Salinan Scan Izin Penyalur Alat Kesehatan (IPAK / IDAK) dari Menteri Kesehatan',
                'Surat Penunjukan / Letter of Authorization (LoA)',
                'Certificate of Free Sale (CFS) dari Lembaga Berwenang',
            ];
            foreach ($aklDocs as $idx => $docName) {
                $this->db->insert('tp_master_dokumen', [
                    'id_jenis'           => $jenisIds['kemenkes:AKL'],
                    'nama_dokumen'       => $docName,
                    'keterangan_default' => null,
                    'wajib'              => 1,
                    'urutan'             => $idx + 1,
                    'is_active'          => 1,
                    'created_at'         => $now,
                ]);
            }
        }
    }

    // -------------------------------------------------------------------------
    // PURE STATIC HELPERS (tested via tests/tracking_perizinan_test.php)
    // -------------------------------------------------------------------------

    public static function slugifyKode($nama)
    {
        $slug = strtolower(trim((string) $nama));
        $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);
        $slug = trim($slug, '_');
        return substr($slug !== '' ? $slug : 'instansi', 0, 50);
    }

    /**
     * Tentukan milestone pengingat AKL berdasarkan tanggal hari ini & tanggal habis berlaku.
     * Window:
     * - 3_bulan : 0 hari .. <= 3 bulan sebelum tgl_akhir
     * - 6_bulan : > 3 bulan .. <= 6 bulan sebelum tgl_akhir
     * - 1_tahun : > 6 bulan .. <= 1 tahun sebelum tgl_akhir
     * Return null jika di luar rentang (masih > 1 tahun, sudah expired, atau tanggal tidak valid).
     */
    public static function evaluateAklReminderMilestone($tglAkhir, $today = null)
    {
        $raw = trim((string) $tglAkhir);
        if ($raw === '' || strpos($raw, '0000-00-00') === 0 || $raw === '1970-01-01') {
            return null;
        }
        try {
            $end = new DateTimeImmutable(substr($raw, 0, 10));
            $now = new DateTimeImmutable($today ? substr((string) $today, 0, 10) : date('Y-m-d'));
        } catch (Exception $e) {
            return null;
        }

        if ($now > $end) {
            return null;
        }

        $cut3m = $end->modify('-3 months');
        $cut6m = $end->modify('-6 months');
        $cut1y = $end->modify('-1 year');

        $daysLeft = (int) $now->diff($end)->days;

        if ($now >= $cut3m) {
            return [
                'code'       => '3_bulan',
                'dedup_key'  => '3_bulan:' . $end->format('Y-m-d'),
                'label'      => '3 Bulan Sebelum Habis',
                'days_left'  => $daysLeft,
                'tgl_akhir'  => $end->format('Y-m-d'),
            ];
        }
        if ($now >= $cut6m) {
            return [
                'code'       => '6_bulan',
                'dedup_key'  => '6_bulan:' . $end->format('Y-m-d'),
                'label'      => '6 Bulan Sebelum Habis',
                'days_left'  => $daysLeft,
                'tgl_akhir'  => $end->format('Y-m-d'),
            ];
        }
        if ($now >= $cut1y) {
            return [
                'code'       => '1_tahun',
                'dedup_key'  => '1_tahun:' . $end->format('Y-m-d'),
                'label'      => '1 Tahun Sebelum Habis',
                'days_left'  => $daysLeft,
                'tgl_akhir'  => $end->format('Y-m-d'),
            ];
        }
        return null;
    }

    /**
     * Hitung ringkasan progres dokumen untuk 1 tracking perizinan.
     */
    public static function summarizeDocuments(array $docs)
    {
        $total = count($docs);
        $lengkap = 0;
        $proses = 0;
        $kendala = 0;
        $belum = 0;
        $verifOk = 0;

        foreach ($docs as $d) {
            $st = is_array($d) ? ($d['status_dokumen'] ?? 'belum') : ($d->status_dokumen ?? 'belum');
            $vf = is_array($d) ? ($d['verifikasi_status'] ?? 'belum') : ($d->verifikasi_status ?? 'belum');
            if ($st === 'lengkap') {
                $lengkap++;
            } elseif ($st === 'proses') {
                $proses++;
            } elseif ($st === 'kendala') {
                $kendala++;
            } else {
                $belum++;
            }
            if ($vf === 'ok') {
                $verifOk++;
            }
        }

        $pct = $total > 0 ? (int) round(($lengkap / $total) * 100) : 0;
        return [
            'total'    => $total,
            'lengkap'  => $lengkap,
            'proses'   => $proses,
            'kendala'  => $kendala,
            'belum'    => $belum,
            'verif_ok' => $verifOk,
            'pct'      => $pct,
        ];
    }

    /**
     * Susun pesan WA ringkasan keseluruhan status dokumen (untuk tombol kirim manual).
     */
    public static function buildTrackingWaMessage($tracking, array $docs, $senderName, $detailUrl)
    {
        $summary = self::summarizeDocuments($docs);
        $stLabel = [
            'lengkap' => 'Lengkap',
            'proses'  => 'Proses',
            'kendala' => 'Kendala',
            'belum'   => 'Belum',
        ];
        $vfLabel = [
            'ok'     => 'Verif OK',
            'proses' => 'Proses Verif',
            'revisi' => 'Revisi',
            'belum'  => 'Belum Verif',
        ];

        $lines = [
            '*UPDATE TRACKING DOKUMEN PERIZINAN*',
            '',
            '• Kode Tracking : ' . ($tracking->kode_tracking ?? '-'),
            '• Instansi : ' . ($tracking->nama_instansi ?? '-'),
            '• Jenis Perizinan : *' . ($tracking->nama_jenis ?? '-') . '*',
            '• Produk / Perizinan : *' . ($tracking->nama_produk ?? '-') . '*',
        ];
        if (!empty($tracking->no_pengajuan)) {
            $lines[] = '• No. Pengajuan : ' . $tracking->no_pengajuan;
        }
        $lines[] = '• Progress Dokumen : *' . $summary['lengkap'] . '/' . $summary['total'] . ' Lengkap (' . $summary['pct'] . '%)* | Verif OK: ' . $summary['verif_ok'];
        $lines[] = '';
        $lines[] = '*Daftar Status Dokumen:*';

        if (empty($docs)) {
            $lines[] = '- Belum ada daftar dokumen.';
        } else {
            foreach ($docs as $i => $d) {
                $no = $i + 1;
                $st = $stLabel[$d->status_dokumen ?? 'belum'] ?? 'Belum';
                $vf = $vfLabel[$d->verifikasi_status ?? 'belum'] ?? 'Belum Verif';
                $tag = !empty($d->is_tambahan) ? ' [Tambahan]' : '';
                $line = "{$no}. {$d->nama_dokumen}{$tag} — *{$st}* ({$vf})";
                if (!empty($d->catatan)) {
                    $line .= "\n   Catatan: " . trim((string) $d->catatan);
                }
                if (!empty($d->link_dokumen)) {
                    $line .= "\n   Dokumen: " . trim((string) $d->link_dokumen);
                }
                if (!empty($d->link_bukti_verifikasi)) {
                    $line .= "\n   Bukti Verifikasi: " . trim((string) $d->link_bukti_verifikasi);
                }
                $lines[] = $line;
            }
        }

        $lines[] = '';
        $lines[] = 'Dikirim oleh: ' . ($senderName ?: 'Regulatory');
        $lines[] = 'Detail: ' . $detailUrl;

        return implode("\n", $lines);
    }

    /**
     * Parse kolom link_dokumen (mendukung single URL lama maupun JSON array multi-link Drive).
     * Mengembalikan array of ['label' => string, 'url' => string].
     */
    public static function parseLinks($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return [];
        }
        if ($raw[0] === '[') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $out = [];
                foreach ($decoded as $item) {
                    if (is_string($item)) {
                        $u = trim($item);
                        if ($u !== '') {
                            $out[] = ['label' => '', 'url' => $u];
                        }
                    } elseif (is_array($item)) {
                        $u = trim((string) ($item['url'] ?? ''));
                        if ($u !== '') {
                            $out[] = [
                                'label' => trim((string) ($item['label'] ?? '')),
                                'url'   => $u,
                            ];
                        }
                    }
                }
                return $out;
            }
        }
        return [['label' => '', 'url' => $raw]];
    }

    /**
     * Encode input array URL & label menjadi string JSON (atau null jika kosong).
     */
    public static function encodeLinks($urls, $labels = [])
    {
        if (!is_array($urls)) {
            $u = trim((string) $urls);
            return $u !== '' ? $u : null;
        }
        $items = [];
        foreach ($urls as $idx => $rawUrl) {
            $u = trim((string) $rawUrl);
            if ($u === '') {
                continue;
            }
            $lbl = is_array($labels) ? trim((string) ($labels[$idx] ?? '')) : '';
            $items[] = ['label' => $lbl, 'url' => $u];
        }
        if (empty($items)) {
            return null;
        }
        return json_encode($items, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Susun pesan WA Surat Kontrol Kemenkes (untuk dikirim manual ke grup izin).
     */
    public static function buildSuratKontrolWaMessage($tracking, $sk, $senderName, $detailUrl)
    {
        $statusLabel = [
            'terjadwal'    => 'Terjadwal',
            'selesai'      => 'Selesai',
            'perlu_revisi' => 'Perlu Revisi',
            'disetujui'    => 'Disetujui / OK',
        ];
        $st = $statusLabel[$sk->status_kontrol ?? 'selesai'] ?? 'Selesai';
        $tgl = !empty($sk->tgl_kunjungan) ? date('d-M-Y', strtotime((string) $sk->tgl_kunjungan)) : '-';

        $lines = [
            '*SURAT KONTROL KEMENKES — TRACKING PERIZINAN*',
            '',
            '• Kode Tracking : ' . ($tracking->kode_tracking ?? '-'),
            '• Instansi / Jenis : ' . ($tracking->nama_instansi ?? '-') . ' — *' . ($tracking->nama_jenis ?? '-') . '*',
            '• Produk Terkait : *' . ((!empty($sk->nama_produk) ? $sk->nama_produk : ($tracking->nama_produk ?? '-')) ?: '-') . '*',
        ];
        if (!empty($sk->no_surat_kontrol)) {
            $lines[] = '• No. Surat Kontrol : ' . $sk->no_surat_kontrol;
        }
        $lines[] = '• Tanggal Kunjungan : *' . $tgl . '*';
        $lines[] = '• Tujuan : ' . (!empty($sk->lokasi_tujuan) ? $sk->lokasi_tujuan : 'Kemenkes RI');
        $lines[] = '• Petugas Regulatory : ' . (!empty($sk->petugas_regulatory) ? $sk->petugas_regulatory : '-');
        if (!empty($sk->pic_instansi)) {
            $lines[] = '• PIC / Evaluator Kemenkes : ' . $sk->pic_instansi;
        }
        $lines[] = '• Status Kontrol : *' . $st . '*';

        if (!empty($sk->detail_data)) {
            $lines[] = '';
            $lines[] = '*Data Detail Pengajuan:*';
            $lines[] = trim((string) $sk->detail_data);
        }

        $lines[] = '';
        $lines[] = '*Hasil Kunjungan ke Kemenkes:*';
        $lines[] = trim((string) ($sk->hasil_kunjungan ?? '-'));

        if (!empty($sk->tindak_lanjut)) {
            $lines[] = '';
            $lines[] = '*Tindak Lanjut:*';
            $lines[] = trim((string) $sk->tindak_lanjut);
        }
        $links = self::parseLinks($sk->link_dokumen ?? '');
        if (!empty($links)) {
            $lines[] = '';
            $lines[] = '*Link Drive Surat Kontrol:*';
            foreach ($links as $i => $lk) {
                $prefix = $lk['label'] !== '' ? ($lk['label'] . ': ') : ('Link ' . ($i + 1) . ': ');
                $lines[] = '• ' . $prefix . $lk['url'];
            }
        }

        $lines[] = '';
        $lines[] = 'Dikirim oleh: ' . ($senderName ?: 'Regulatory');
        $lines[] = 'Detail Tracking: ' . $detailUrl;

        return implode("\n", $lines);
    }

    /**
     * Susun pesan WA pengingat masa berlaku AKL / AKD (1 tahun / 6 bulan / 3 bulan sebelum habis).
     */
    public static function buildAklReminderMessage(array $items, $recipientLabel, $aklUrl)
    {
        $cats = [];
        foreach ($items as $it) {
            $c = strtoupper(trim((string) ($it['kategori'] ?? 'AKL')));
            if ($c !== '' && !in_array($c, $cats, true)) {
                $cats[] = $c;
            }
        }
        $catTitle = !empty($cats) ? implode(' & ', $cats) : 'AKL & AKD';

        $lines = [
            '*PENGINGAT MASA BERLAKU DOKUMEN ' . $catTitle . '*',
            '',
            'Yth. ' . $recipientLabel . ',',
            'Berikut daftar dokumen *' . $catTitle . '* yang mendekati masa habis berlaku (' . count($items) . ' dokumen):',
            '',
        ];

        foreach ($items as $idx => $item) {
            $no = $idx + 1;
            $kat = strtoupper(trim((string) ($item['kategori'] ?? 'AKL')));
            $tglAkhir = !empty($item['tgl_akhir']) ? date('d-M-Y', strtotime($item['tgl_akhir'])) : '-';
            $lines[] = "{$no}. *[{$kat}] {$item['nama_dokumen']}*";
            $lines[] = "   Masa Berlaku s/d : *{$tglAkhir}* (Sisa {$item['days_left']} hari)";
            $lines[] = "   Pengingat : {$item['milestone_label']}";
            if (!empty($item['file'])) {
                $lines[] = "   Link : {$item['file']}";
            }
        }

        $lines[] = '';
        $lines[] = 'Mohon segera ditindaklanjuti proses perpanjangan ' . $catTitle . ' terkait.';
        $lines[] = 'Cek Monitoring ' . $catTitle . ': ' . $aklUrl;

        return implode("\n", $lines);
    }

    // -------------------------------------------------------------------------
    // MASTER DATA (INSTANSI, JENIS PERIZINAN, MASTER DOKUMEN)
    // -------------------------------------------------------------------------

    public function getInstansiList($onlyActive = true)
    {
        if ($onlyActive) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('urutan', 'ASC')->order_by('id', 'ASC')->get('tp_instansi')->result();
    }

    public function getInstansiByKode($kode)
    {
        return $this->db->get_where('tp_instansi', ['kode' => strtolower(trim((string) $kode)), 'is_active' => 1])->row();
    }

    public function getInstansiById($id)
    {
        return $this->db->get_where('tp_instansi', ['id' => (int) $id])->row();
    }

    public function saveInstansi($nama, $namaLengkap = '', $id = 0)
    {
        $nama = trim((string) $nama);
        $namaLengkap = trim((string) $namaLengkap);
        if ($id > 0) {
            $this->db->where('id', (int) $id)->update('tp_instansi', [
                'nama'         => $nama,
                'nama_lengkap' => $namaLengkap !== '' ? $namaLengkap : $nama,
            ]);
            return (int) $id;
        }
        $kode = self::slugifyKode($nama);
        $exists = $this->db->get_where('tp_instansi', ['kode' => $kode])->row();
        if ($exists) {
            $kode .= '_' . substr((string) time(), -4);
        }
        $maxU = (int) ($this->db->select_max('urutan')->get('tp_instansi')->row()->urutan ?? 0);
        $this->db->insert('tp_instansi', [
            'kode'         => $kode,
            'nama'         => $nama,
            'nama_lengkap' => $namaLengkap !== '' ? $namaLengkap : $nama,
            'urutan'       => $maxU + 1,
            'is_active'    => 1,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    public function deleteInstansi($id)
    {
        return $this->db->where('id', (int) $id)->update('tp_instansi', ['is_active' => 0]);
    }

    public function getJenisByInstansi($idInstansi = 0, $onlyActive = true)
    {
        $this->db->select('j.*, i.nama AS nama_instansi, i.kode AS kode_instansi, (SELECT COUNT(*) FROM tp_master_dokumen m WHERE m.id_jenis = j.id AND m.is_active = 1) AS total_master_dok')
            ->from('tp_jenis_perizinan j')
            ->join('tp_instansi i', 'i.id = j.id_instansi', 'inner');
        if ($idInstansi > 0) {
            $this->db->where('j.id_instansi', (int) $idInstansi);
        }
        if ($onlyActive) {
            $this->db->where('j.is_active', 1);
            $this->db->where('i.is_active', 1);
        }
        return $this->db->order_by('i.urutan', 'ASC')->order_by('j.urutan', 'ASC')->order_by('j.id', 'ASC')->get()->result();
    }

    public function getJenisById($id)
    {
        return $this->db->get_where('tp_jenis_perizinan', ['id' => (int) $id])->row();
    }

    public function saveJenis($idInstansi, $nama, $deskripsi = '', $id = 0)
    {
        if ($id > 0) {
            $this->db->where('id', (int) $id)->update('tp_jenis_perizinan', [
                'id_instansi' => (int) $idInstansi,
                'nama'        => trim((string) $nama),
                'deskripsi'   => trim((string) $deskripsi) ?: null,
            ]);
            return (int) $id;
        }
        $maxU = (int) ($this->db->select_max('urutan')->where('id_instansi', (int) $idInstansi)->get('tp_jenis_perizinan')->row()->urutan ?? 0);
        $this->db->insert('tp_jenis_perizinan', [
            'id_instansi' => (int) $idInstansi,
            'nama'        => trim((string) $nama),
            'deskripsi'   => trim((string) $deskripsi) ?: null,
            'urutan'      => $maxU + 1,
            'is_active'   => 1,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    public function deleteJenis($id)
    {
        return $this->db->where('id', (int) $id)->update('tp_jenis_perizinan', ['is_active' => 0]);
    }

    public function getMasterDokumenByJenis($idJenis = 0, $onlyActive = true)
    {
        $this->db->select('m.*, j.nama AS nama_jenis, i.nama AS nama_instansi')
            ->from('tp_master_dokumen m')
            ->join('tp_jenis_perizinan j', 'j.id = m.id_jenis', 'inner')
            ->join('tp_instansi i', 'i.id = j.id_instansi', 'inner');
        if ($idJenis > 0) {
            $this->db->where('m.id_jenis', (int) $idJenis);
        }
        if ($onlyActive) {
            $this->db->where('m.is_active', 1);
        }
        return $this->db->order_by('m.id_jenis', 'ASC')->order_by('m.urutan', 'ASC')->order_by('m.id', 'ASC')->get()->result();
    }

    public static function mergeUniqueDocNames(array $primary, array $secondary = [])
    {
        $seen = [];
        $out = [];
        foreach (array_merge($primary, $secondary) as $raw) {
            $name = is_object($raw) ? ($raw->nama_dokumen ?? '') : (is_array($raw) ? ($raw['nama_dokumen'] ?? '') : $raw);
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }
            $key = strtolower(preg_replace('/\s+/', ' ', $name));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = (object) ['nama_dokumen' => $name];
        }
        usort($out, function ($a, $b) {
            return strcasecmp($a->nama_dokumen, $b->nama_dokumen);
        });
        return $out;
    }

    public function getAllDistinctMasterDokumenNames()
    {
        $fromMaster = $this->db->select('DISTINCT(nama_dokumen) AS nama_dokumen', false)
            ->from('tp_master_dokumen')
            ->where('is_active', 1)
            ->order_by('nama_dokumen', 'ASC')
            ->get()
            ->result();

        $fromTracking = $this->db->select('DISTINCT(nama_dokumen) AS nama_dokumen', false)
            ->from('tp_tracking_dokumen')
            ->order_by('nama_dokumen', 'ASC')
            ->get()
            ->result();

        return self::mergeUniqueDocNames($fromMaster, $fromTracking);
    }

    public function saveMasterDokumen($idJenis, $namaDokumen, $keteranganDefault = '', $wajib = 1, $urutan = 0, $id = 0)
    {
        $payload = [
            'id_jenis'           => (int) $idJenis,
            'nama_dokumen'       => trim((string) $namaDokumen),
            'keterangan_default' => trim((string) $keteranganDefault) ?: null,
            'wajib'              => $wajib ? 1 : 0,
        ];
        if ($id > 0) {
            if ($urutan > 0) {
                $payload['urutan'] = (int) $urutan;
            }
            $this->db->where('id', (int) $id)->update('tp_master_dokumen', $payload);
            return (int) $id;
        }
        $maxU = (int) ($this->db->select_max('urutan')->where('id_jenis', (int) $idJenis)->get('tp_master_dokumen')->row()->urutan ?? 0);
        $payload['urutan'] = $urutan > 0 ? (int) $urutan : ($maxU + 1);
        $payload['is_active'] = 1;
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('tp_master_dokumen', $payload);
        return (int) $this->db->insert_id();
    }

    public function deleteMasterDokumen($id)
    {
        return $this->db->where('id', (int) $id)->update('tp_master_dokumen', ['is_active' => 0]);
    }

    // -------------------------------------------------------------------------
    // TRACKING PERIZINAN & CHECKLIST DOKUMEN
    // -------------------------------------------------------------------------

    public function generateKodeTracking($kodeInstansi)
    {
        $prefix = 'TP-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', (string) $kodeInstansi), 0, 3)) . '-' . date('Ym') . '-';
        $last = $this->db->select('kode_tracking')
            ->from('tp_tracking')
            ->like('kode_tracking', $prefix, 'after')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get()
            ->row();

        $next = 1;
        if ($last && preg_match('/(\d+)$/', $last->kode_tracking, $m)) {
            $next = ((int) $m[1]) + 1;
        }
        return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    public function getTrackingList($idInstansi = 0, $idJenis = 0, $status = '')
    {
        $this->db->select('t.*, i.nama AS nama_instansi, i.kode AS kode_instansi, j.nama AS nama_jenis,
            (SELECT COUNT(*) FROM tp_tracking_dokumen d WHERE d.id_tracking = t.id) AS total_dok,
            (SELECT COUNT(*) FROM tp_tracking_dokumen d WHERE d.id_tracking = t.id AND d.status_dokumen = "lengkap") AS total_lengkap,
            (SELECT COUNT(*) FROM tp_tracking_dokumen d WHERE d.id_tracking = t.id AND d.verifikasi_status = "ok") AS total_verif_ok,
            (SELECT COUNT(*) FROM tp_surat_kontrol s WHERE s.id_tracking = t.id AND s.is_deleted = 0) AS total_surat_kontrol,
            (SELECT COUNT(*) FROM tp_tracking_histori h WHERE h.id_tracking = t.id AND h.is_deleted = 0) AS total_histori,
            (SELECT h.tahap FROM tp_tracking_histori h WHERE h.id_tracking = t.id AND h.is_deleted = 0 ORDER BY h.tgl_proses DESC, h.id DESC LIMIT 1) AS last_tahap,
            (SELECT h.tgl_proses FROM tp_tracking_histori h WHERE h.id_tracking = t.id AND h.is_deleted = 0 ORDER BY h.tgl_proses DESC, h.id DESC LIMIT 1) AS last_tgl_proses')
            ->from('tp_tracking t')
            ->join('tp_instansi i', 'i.id = t.id_instansi', 'inner')
            ->join('tp_jenis_perizinan j', 'j.id = t.id_jenis', 'inner')
            ->where('t.is_deleted', 0);

        if ($idInstansi > 0) {
            $this->db->where('t.id_instansi', (int) $idInstansi);
        }
        if ($idJenis > 0) {
            $this->db->where('t.id_jenis', (int) $idJenis);
        }
        if ($status !== '' && in_array($status, ['proses', 'revisi', 'selesai', 'batal'], true)) {
            $this->db->where('t.status', $status);
        }

        return $this->db->order_by('t.id', 'DESC')->get()->result();
    }

    public function getTrackingById($id)
    {
        return $this->db->select('t.*, i.nama AS nama_instansi, i.kode AS kode_instansi, j.nama AS nama_jenis')
            ->from('tp_tracking t')
            ->join('tp_instansi i', 'i.id = t.id_instansi', 'inner')
            ->join('tp_jenis_perizinan j', 'j.id = t.id_jenis', 'inner')
            ->where('t.id', (int) $id)
            ->where('t.is_deleted', 0)
            ->get()
            ->row();
    }

    public function createTracking(array $header, $userId)
    {
        $now = date('Y-m-d H:i:s');
        $instansi = $this->getInstansiById($header['id_instansi']);
        $kode = $this->generateKodeTracking($instansi ? $instansi->kode : 'IZN');

        $this->db->insert('tp_tracking', [
            'kode_tracking'  => $kode,
            'id_instansi'    => (int) $header['id_instansi'],
            'id_jenis'       => (int) $header['id_jenis'],
            'nama_produk'    => trim((string) $header['nama_produk']),
            'no_pengajuan'   => trim((string) ($header['no_pengajuan'] ?? '')) ?: null,
            'pic_regulatory' => trim((string) ($header['pic_regulatory'] ?? '')) ?: null,
            'status'         => 'proses',
            'catatan_umum'   => trim((string) ($header['catatan_umum'] ?? '')) ?: null,
            'created_by'     => (int) $userId,
            'updated_by'     => (int) $userId,
            'created_at'     => $now,
            'updated_at'     => $now,
            'is_deleted'     => 0,
        ]);
        $idTracking = (int) $this->db->insert_id();

        // Otomatis muat daftar dokumen standar dari master sesuai jenis perizinan
        $masterDocs = $this->getMasterDokumenByJenis((int) $header['id_jenis'], true);
        foreach ($masterDocs as $idx => $md) {
            $this->db->insert('tp_tracking_dokumen', [
                'id_tracking'       => $idTracking,
                'id_master_dokumen' => (int) $md->id,
                'nama_dokumen'      => $md->nama_dokumen,
                'is_tambahan'       => 0,
                'catatan'           => $md->keterangan_default,
                'status_dokumen'    => 'belum',
                'verifikasi_status' => 'belum',
                'urutan'            => $idx + 1,
                'updated_by'        => (int) $userId,
                'updated_at'        => $now,
            ]);
        }

        return $idTracking;
    }

    public function updateTrackingHeader($id, array $data, $userId)
    {
        $allowedStatus = ['proses', 'revisi', 'selesai', 'batal'];
        $status = in_array($data['status'] ?? 'proses', $allowedStatus, true) ? $data['status'] : 'proses';

        return $this->db->where('id', (int) $id)->where('is_deleted', 0)->update('tp_tracking', [
            'nama_produk'    => trim((string) $data['nama_produk']),
            'no_pengajuan'   => trim((string) ($data['no_pengajuan'] ?? '')) ?: null,
            'pic_regulatory' => trim((string) ($data['pic_regulatory'] ?? '')) ?: null,
            'status'         => $status,
            'catatan_umum'   => trim((string) ($data['catatan_umum'] ?? '')) ?: null,
            'updated_by'     => (int) $userId,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    public function deleteTracking($id, $userId)
    {
        return $this->db->where('id', (int) $id)->update('tp_tracking', [
            'is_deleted' => 1,
            'updated_by' => (int) $userId,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function getTrackingDokumen($idTracking)
    {
        return $this->db->from('tp_tracking_dokumen')
            ->where('id_tracking', (int) $idTracking)
            ->order_by('is_tambahan', 'ASC')
            ->order_by('urutan', 'ASC')
            ->order_by('id', 'ASC')
            ->get()
            ->result();
    }

    public function updateTrackingDokumen($idDok, $idTracking, array $data, $userId)
    {
        $validStatus = ['belum', 'proses', 'lengkap', 'kendala'];
        $validVerif  = ['belum', 'proses', 'ok', 'revisi'];

        $tgl = trim((string) ($data['tgl_dokumen'] ?? ''));
        if ($tgl === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            $tgl = null;
        }

        return $this->db->where('id', (int) $idDok)
            ->where('id_tracking', (int) $idTracking)
            ->update('tp_tracking_dokumen', [
                'instansi_penerbit'     => trim((string) ($data['instansi_penerbit'] ?? '')) ?: null,
                'tgl_dokumen'           => $tgl,
                'link_dokumen'          => trim((string) ($data['link_dokumen'] ?? '')) ?: null,
                'status_dokumen'        => in_array($data['status_dokumen'] ?? 'belum', $validStatus, true) ? $data['status_dokumen'] : 'belum',
                'catatan'               => trim((string) ($data['catatan'] ?? '')) ?: null,
                'verifikasi_status'     => in_array($data['verifikasi_status'] ?? 'belum', $validVerif, true) ? $data['verifikasi_status'] : 'belum',
                'link_bukti_verifikasi' => trim((string) ($data['link_bukti_verifikasi'] ?? '')) ?: null,
                'updated_by'            => (int) $userId,
                'updated_at'            => date('Y-m-d H:i:s'),
            ]);
    }

    public function addTrackingDokumenTambahan($idTracking, array $data, $userId)
    {
        $maxU = (int) ($this->db->select_max('urutan')->where('id_tracking', (int) $idTracking)->get('tp_tracking_dokumen')->row()->urutan ?? 0);
        $tgl = trim((string) ($data['tgl_dokumen'] ?? ''));
        if ($tgl === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            $tgl = null;
        }

        $this->db->insert('tp_tracking_dokumen', [
            'id_tracking'           => (int) $idTracking,
            'id_master_dokumen'     => null,
            'nama_dokumen'          => trim((string) $data['nama_dokumen']),
            'is_tambahan'           => 1,
            'instansi_penerbit'     => trim((string) ($data['instansi_penerbit'] ?? '')) ?: null,
            'tgl_dokumen'           => $tgl,
            'link_dokumen'          => trim((string) ($data['link_dokumen'] ?? '')) ?: null,
            'status_dokumen'        => 'belum',
            'catatan'               => trim((string) ($data['catatan'] ?? '')) ?: null,
            'verifikasi_status'     => 'belum',
            'link_bukti_verifikasi' => null,
            'urutan'                => $maxU + 1,
            'updated_by'            => (int) $userId,
            'updated_at'            => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    public function deleteTrackingDokumen($idDok, $idTracking)
    {
        return $this->db->where('id', (int) $idDok)
            ->where('id_tracking', (int) $idTracking)
            ->delete('tp_tracking_dokumen');
    }

    // -------------------------------------------------------------------------
    // SURAT KONTROL KEMENKES
    // -------------------------------------------------------------------------

    public function getSuratKontrolByTracking($idTracking)
    {
        return $this->db->from('tp_surat_kontrol')
            ->where('id_tracking', (int) $idTracking)
            ->where('is_deleted', 0)
            ->order_by('tgl_kunjungan', 'DESC')
            ->order_by('id', 'DESC')
            ->get()
            ->result();
    }

    public function saveSuratKontrol($idTracking, array $data, $userId, $idKontrol = 0)
    {
        $validStatus = ['terjadwal', 'selesai', 'perlu_revisi', 'disetujui'];
        $now = date('Y-m-d H:i:s');
        $payload = [
            'no_surat_kontrol'   => trim((string) ($data['no_surat_kontrol'] ?? '')) ?: null,
            'tgl_kunjungan'      => trim((string) $data['tgl_kunjungan']),
            'nama_produk'        => trim((string) ($data['nama_produk'] ?? '')) ?: null,
            'lokasi_tujuan'      => trim((string) ($data['lokasi_tujuan'] ?? '')) ?: 'Kemenkes RI',
            'petugas_regulatory' => trim((string) ($data['petugas_regulatory'] ?? '')) ?: null,
            'pic_instansi'       => trim((string) ($data['pic_instansi'] ?? '')) ?: null,
            'detail_data'        => trim((string) ($data['detail_data'] ?? '')) ?: null,
            'hasil_kunjungan'    => trim((string) $data['hasil_kunjungan']),
            'tindak_lanjut'      => trim((string) ($data['tindak_lanjut'] ?? '')) ?: null,
            'status_kontrol'     => in_array($data['status_kontrol'] ?? 'selesai', $validStatus, true) ? $data['status_kontrol'] : 'selesai',
            'link_dokumen'       => trim((string) ($data['link_dokumen'] ?? '')) ?: null,
            'updated_at'         => $now,
        ];

        if ($idKontrol > 0) {
            $this->db->where('id', (int) $idKontrol)
                ->where('id_tracking', (int) $idTracking)
                ->update('tp_surat_kontrol', $payload);
            return (int) $idKontrol;
        }

        $payload['id_tracking'] = (int) $idTracking;
        $payload['created_by']  = (int) $userId;
        $payload['created_at']  = $now;
        $payload['is_deleted']  = 0;
        $this->db->insert('tp_surat_kontrol', $payload);
        return (int) $this->db->insert_id();
    }

    public function getSuratKontrolById($idKontrol, $idTracking)
    {
        return $this->db->from('tp_surat_kontrol')
            ->where('id', (int) $idKontrol)
            ->where('id_tracking', (int) $idTracking)
            ->where('is_deleted', 0)
            ->get()
            ->row();
    }

    public function deleteSuratKontrol($idKontrol, $idTracking)
    {
        return $this->db->where('id', (int) $idKontrol)
            ->where('id_tracking', (int) $idTracking)
            ->update('tp_surat_kontrol', ['is_deleted' => 1, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    // -------------------------------------------------------------------------
    // HISTORI PROSES PERIZINAN (TIMELINE SUBMIT, EVALUASI, REVISI, TERBIT, DLL)
    // -------------------------------------------------------------------------

    public function getHistoriByTracking($idTracking)
    {
        return $this->db->from('tp_tracking_histori')
            ->where('id_tracking', (int) $idTracking)
            ->where('is_deleted', 0)
            ->order_by('tgl_proses', 'DESC')
            ->order_by('id', 'DESC')
            ->get()
            ->result();
    }

    public function saveHistori($idTracking, array $data, $userId, $idHistori = 0)
    {
        $now = date('Y-m-d H:i:s');
        $payload = [
            'tgl_proses' => trim((string) $data['tgl_proses']),
            'tahap'      => trim((string) $data['tahap']),
            'keterangan' => trim((string) $data['keterangan']),
            'link_bukti' => trim((string) ($data['link_bukti'] ?? '')) ?: null,
            'oleh_nama'  => trim((string) ($data['oleh_nama'] ?? '')) ?: null,
            'updated_at' => $now,
        ];

        if ($idHistori > 0) {
            $this->db->where('id', (int) $idHistori)
                ->where('id_tracking', (int) $idTracking)
                ->update('tp_tracking_histori', $payload);
            return (int) $idHistori;
        }

        $payload['id_tracking'] = (int) $idTracking;
        $payload['created_by']  = (int) $userId;
        $payload['created_at']  = $now;
        $payload['is_deleted']  = 0;
        $this->db->insert('tp_tracking_histori', $payload);
        return (int) $this->db->insert_id();
    }

    public function deleteHistori($idHistori, $idTracking)
    {
        return $this->db->where('id', (int) $idHistori)
            ->where('id_tracking', (int) $idTracking)
            ->update('tp_tracking_histori', ['is_deleted' => 1, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    // -------------------------------------------------------------------------
    // MONITORING & PENGINGAT MASA BERLAKU AKL & AKD (1 TAHUN, 6 BULAN, 3 BULAN)
    // -------------------------------------------------------------------------

    public function getAklDocumentsWithStatus($today = null)
    {
        $rows = $this->db->select('du.id, du.nama_dokumen, du.tgl_mulai, du.tgl_akhir, du.file, du.id_kategori, kt.keterangan AS kategori')
            ->from('dokumen_product du')
            ->join('masterdokumenproduct kt', 'kt.id = du.id_kategori', 'inner')
            ->where('du.status', 1)
            ->where("UPPER(TRIM(kt.keterangan)) IN ('AKL', 'AKD')", null, false)
            ->order_by('du.tgl_akhir', 'ASC')
            ->get()
            ->result();

        $todayStr = $today ?: date('Y-m-d');
        $out = [];
        foreach ($rows as $r) {
            $milestone = self::evaluateAklReminderMilestone($r->tgl_akhir, $todayStr);
            $sentLogs = $this->getAklSentMilestones((int) $r->id);
            $out[] = [
                'id'              => (int) $r->id,
                'id_kategori'     => (int) $r->id_kategori,
                'kategori'        => strtoupper(trim((string) $r->kategori)),
                'nama_dokumen'    => $r->nama_dokumen,
                'tgl_mulai'       => $r->tgl_mulai,
                'tgl_akhir'       => $r->tgl_akhir,
                'file'            => $r->file,
                'milestone'       => $milestone,
                'sent_milestones' => $sentLogs,
            ];
        }
        return $out;
    }

    public function getAklSentMilestones($idDokumen)
    {
        $rows = $this->db->select('DISTINCT(milestone) AS milestone', false)
            ->from('tp_notif_log')
            ->where('tipe', 'AKL_REMINDER')
            ->where('ref_id', (int) $idDokumen)
            ->get()
            ->result();

        $res = [];
        foreach ($rows as $r) {
            if (!empty($r->milestone)) {
                $res[] = $r->milestone;
            }
        }
        return $res;
    }

    public function wasAklNotified($idDokumen, $dedupKey, $target)
    {
        return $this->db->where([
            'tipe'      => 'AKL_REMINDER',
            'ref_id'    => (int) $idDokumen,
            'milestone' => (string) $dedupKey,
            'target'    => (string) $target,
        ])->count_all_results('tp_notif_log') > 0;
    }

    public function logNotif(array $row)
    {
        $row['created_at'] = $row['created_at'] ?? date('Y-m-d H:i:s');
        return $this->db->insert('tp_notif_log', $row);
    }

    public function getRecentNotifLogs($tipe = '', $refId = 0, $limit = 30)
    {
        $this->db->from('tp_notif_log');
        if ($tipe !== '') {
            $this->db->where('tipe', $tipe);
        }
        if ($refId > 0) {
            $this->db->where('ref_id', (int) $refId);
        }
        return $this->db->order_by('id', 'DESC')->limit((int) $limit)->get()->result();
    }

    /**
     * Ambil penerima WA pribadi tim Regulatory (dari tabel pengguna + divisi).
     * Ditambah nomor ekstra manual dari tp_config ('akl_extra_wa_numbers') jika diisi.
     */
    public function getRegulatoryWaRecipients()
    {
        $rows = $this->db->select('p.pengguna_id, p.nama, p.jabatan, p.no_hp, d.nama AS nama_divisi')
            ->from('pengguna p')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('p.status', 1)
            ->get()
            ->result();

        $recipients = [];
        $seenPhones = [];

        foreach ($rows as $u) {
            $combined = trim((string) ($u->jabatan ?? '') . ' ' . (string) ($u->nama_divisi ?? ''));
            if (!preg_match('/\b(regulatory|regulasi|perizinan)\b/i', $combined)) {
                continue;
            }
            $phone = preg_replace('/[^0-9]/', '', (string) ($u->no_hp ?? ''));
            if ($phone === '' || isset($seenPhones[$phone])) {
                continue;
            }
            $seenPhones[$phone] = true;
            $recipients[] = [
                'pengguna_id' => (int) $u->pengguna_id,
                'nama'        => $u->nama,
                'jabatan'     => $u->jabatan ?: $u->nama_divisi,
                'phone'       => $phone,
                'source'      => 'db_pengguna',
            ];
        }

        // Nomor WA tambahan (jika diisi di menu Pengaturan Monitoring AKL)
        $extraRaw = $this->getConfig('akl_extra_wa_numbers', '');
        if ($extraRaw !== '') {
            $parts = preg_split('/[\r\n,;]+/', $extraRaw);
            foreach ($parts as $p) {
                $phone = preg_replace('/[^0-9]/', '', trim($p));
                if ($phone !== '' && !isset($seenPhones[$phone])) {
                    $seenPhones[$phone] = true;
                    $recipients[] = [
                        'pengguna_id' => 0,
                        'nama'        => 'Regulatory (Tambahan)',
                        'jabatan'     => 'Konfigurasi Manual',
                        'phone'       => $phone,
                        'source'      => 'config',
                    ];
                }
            }
        }

        return $recipients;
    }

    public function getConfig($key, $default = '')
    {
        $row = $this->db->get_where('tp_config', ['config_key' => $key])->row();
        return $row ? (string) $row->config_value : (string) $default;
    }

    public function setConfig($key, $value, $userId = 0)
    {
        $now = date('Y-m-d H:i:s');
        $exists = $this->db->where('config_key', $key)->count_all_results('tp_config') > 0;
        if ($exists) {
            return $this->db->where('config_key', $key)->update('tp_config', [
                'config_value' => (string) $value,
                'updated_by'   => (int) $userId,
                'updated_at'   => $now,
            ]);
        }
        return $this->db->insert('tp_config', [
            'config_key'   => $key,
            'config_value' => (string) $value,
            'updated_by'   => (int) $userId,
            'updated_at'   => $now,
        ]);
    }
}
