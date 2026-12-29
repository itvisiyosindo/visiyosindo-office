<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Modul Penugasan & Aktivitas Rutin (Beta)
 * Sandbox terisolasi untuk demo 1 Desember & uji coba sebelum go-live Januari.
 * Tidak menyentuh tabel produksi task_proyek, laporan mingguan, audit, maupun WhatsApp.
 */
class Task_proyek_beta extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_pengguna');
        $this->load->model('md_kpi_leaderboard');
        $this->_ensureBetaTablesExist();
    }

    /**
     * Membuat tabel sandbox task_beta & task_beta_log jika belum tersedia.
     */
    private function _ensureBetaTablesExist()
    {
        $prevDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        @$this->db->query("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_general_ci'");

        $sql1 = "CREATE TABLE IF NOT EXISTS `task_beta` (
          `id_task` int(11) NOT NULL AUTO_INCREMENT,
          `kode_task` varchar(50) NOT NULL,
          `kategori_tugas` varchar(20) NOT NULL DEFAULT 'rutin',
          `judul` varchar(255) NOT NULL,
          `nama_proyek` varchar(200) DEFAULT NULL,
          `id_sasaran_mutu` varchar(100) DEFAULT NULL,
          `nama_jobdesk` varchar(255) DEFAULT NULL,
          `id_jobdesk_pemberi` varchar(100) DEFAULT NULL,
          `nama_jobdesk_pemberi` varchar(255) DEFAULT NULL,
          `jenis_project` varchar(60) DEFAULT NULL,
          `prioritas` varchar(20) DEFAULT NULL,
          `deskripsi` text DEFAULT NULL,
          `id_pemberi` int(11) NOT NULL,
          `id_penerima` int(11) NOT NULL,
          `id_mengetahui` int(11) DEFAULT NULL,
          `tgl_mulai` date DEFAULT NULL,
          `tgl_deadline` date DEFAULT NULL,
          `lampiran_atasan` text DEFAULT NULL,
          `progres` int(3) DEFAULT 0,
          `status_task` tinyint(2) DEFAULT 1,
          `verifikasi_hr_status` varchar(30) DEFAULT NULL,
          `verifikasi_hr_by` int(11) DEFAULT NULL,
          `verifikasi_hr_at` datetime DEFAULT NULL,
          `verifikasi_hr_catatan` text DEFAULT NULL,
          `catatan_selesai` text DEFAULT NULL,
          `bukti_selesai` text DEFAULT NULL,
          `tgl_submit` datetime DEFAULT NULL,
          `rating_pelaksana` tinyint(1) DEFAULT NULL,
          `ulasan_atasan` text DEFAULT NULL,
          `tgl_dinilai` datetime DEFAULT NULL,
          `rating_pemberi` tinyint(1) DEFAULT NULL,
          `ulasan_kejelasan` text DEFAULT NULL,
          `tgl_nilai_pemberi` datetime DEFAULT NULL,
          `is_deleted` tinyint(1) DEFAULT 0,
          `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
          `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id_task`),
          KEY `idx_kategori` (`kategori_tugas`),
          KEY `idx_pemberi` (`id_pemberi`),
          KEY `idx_penerima` (`id_penerima`),
          KEY `idx_status` (`status_task`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";

        $sql2 = "CREATE TABLE IF NOT EXISTS `task_beta_log` (
          `id_log` int(11) NOT NULL AUTO_INCREMENT,
          `id_task` int(11) NOT NULL,
          `id_pengguna` int(11) NOT NULL,
          `tipe_log` varchar(30) NOT NULL DEFAULT 'update_rutin',
          `tgl_aktivitas` date NOT NULL,
          `judul_update` varchar(255) DEFAULT NULL,
          `catatan` text DEFAULT NULL,
          `bukti_file` varchar(255) DEFAULT NULL,
          `bukti_link` text DEFAULT NULL,
          `progres_saat_itu` int(3) DEFAULT NULL,
          `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id_log`),
          KEY `idx_task` (`id_task`),
          KEY `idx_pengguna` (`id_pengguna`),
          KEY `idx_tgl` (`tgl_aktivitas`),
          KEY `idx_tipe` (`tipe_log`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";

        $sql3 = "CREATE TABLE IF NOT EXISTS `task_beta_rutin_nilai` (
          `id_nilai` int(11) NOT NULL AUTO_INCREMENT,
          `id_task` int(11) NOT NULL,
          `minggu_mulai` date NOT NULL,
          `minggu_selesai` date NOT NULL,
          `rating_pelaksana` tinyint(1) DEFAULT NULL,
          `ulasan_pelaksana` text DEFAULT NULL,
          `dinilai_pelaksana_by` int(11) DEFAULT NULL,
          `tgl_nilai_pelaksana` datetime DEFAULT NULL,
          `rating_pemberi` tinyint(1) DEFAULT NULL,
          `ulasan_pemberi` text DEFAULT NULL,
          `tgl_nilai_pemberi` datetime DEFAULT NULL,
          `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
          `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id_nilai`),
          UNIQUE KEY `uq_task_week` (`id_task`, `minggu_mulai`),
          KEY `idx_minggu` (`minggu_mulai`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";

        @$this->db->query($sql1);
        @$this->db->query($sql2);
        @$this->db->query($sql3);

        // Tambah kolom baru secara aman jika tabel task_beta sudah terbuat sebelumnya
        $colQ = @$this->db->query("SHOW COLUMNS FROM `task_beta`");
        if ($colQ && $colQ->num_rows() > 0) {
            $existingCols = [];
            foreach ($colQ->result() as $c) {
                $existingCols[$c->Field] = true;
            }
            $alterCols = [
                'id_jobdesk_pemberi'    => "VARCHAR(100) DEFAULT NULL AFTER `nama_jobdesk`",
                'nama_jobdesk_pemberi'  => "VARCHAR(255) DEFAULT NULL AFTER `id_jobdesk_pemberi`",
                'verifikasi_hr_status'  => "VARCHAR(30) DEFAULT NULL AFTER `status_task`",
                'verifikasi_hr_by'      => "INT(11) DEFAULT NULL AFTER `verifikasi_hr_status`",
                'verifikasi_hr_at'      => "DATETIME DEFAULT NULL AFTER `verifikasi_hr_by`",
                'verifikasi_hr_catatan' => "TEXT DEFAULT NULL AFTER `verifikasi_hr_at`",
                'jam_deadline_revisi'   => "VARCHAR(5) DEFAULT NULL AFTER `tgl_deadline`"
            ];
            foreach ($alterCols as $colName => $colDef) {
                if (!isset($existingCols[$colName])) {
                    @$this->db->query("ALTER TABLE `task_beta` ADD COLUMN `{$colName}` {$colDef}");
                }
            }
        }

        // Pastikan tabel laporan punya kolom pelacak id_task_beta_log untuk auto-sync mulai Januari
        $lapColQ = @$this->db->query("SHOW COLUMNS FROM `laporan` LIKE 'id_task_beta_log'");
        if ($lapColQ && $lapColQ->num_rows() === 0) {
            @$this->db->query("ALTER TABLE `laporan` ADD COLUMN `id_task_beta_log` INT(11) DEFAULT NULL AFTER `status`, ADD KEY `idx_task_beta_log` (`id_task_beta_log`)");
        }

        $this->db->db_debug = $prevDebug;
    }

    /**
     * Resolve jobdesc_detail.id milik $ownerUserId yang aktif dan bukan header (nilai != 1)
     * agar baris hasil auto-sync tampil pada Laporan Mingguan Ver. 2.
     */
    private function _resolveLaporanJobId($ownerUserId, $smId, $jobLabel, $tglAktivitas)
    {
        $ownerUserId = (int)$ownerUserId;
        if ($ownerUserId <= 0) {
            return 0;
        }

        $smId     = trim((string)$smId);
        $jobLabel = trim((string)$jobLabel);

        // 1. Jika langsung berasal dari JOB_<id_jobdesc_detail>
        if (preg_match('/^JOB_(\d+)$/', $smId, $m)) {
            $candId = (int)$m[1];
            $row = $this->db->select('id, id_jobdesc, point, nilai, idPengguna')
                ->from('jobdesc_detail')
                ->where('id', $candId)
                ->where('status', 1)
                ->get()
                ->row();
            if ($row && (int)$row->idPengguna === $ownerUserId) {
                if ((int)$row->nilai !== 1) {
                    return (int)$row->id;
                }
                // Jika yang terpilih kebetulan baris judul/header (nilai = 1), ambil anak item pertama di poin yg sama
                $child = $this->db->select('id')
                    ->from('jobdesc_detail')
                    ->where('idPengguna', $ownerUserId)
                    ->where('status', 1)
                    ->where('id_jobdesc', $row->id_jobdesc)
                    ->where('point', $row->point)
                    ->where('(nilai IS NULL OR nilai != 1)', null, false)
                    ->order_by('id_urut', 'ASC')
                    ->order_by('id', 'ASC')
                    ->limit(1)
                    ->get()
                    ->row();
                if ($child) {
                    return (int)$child->id;
                }
            }
        }

        // 2. Cocokkan berdasarkan teks deskripsi jobdesc milik karyawan
        if ($jobLabel !== '') {
            $exact = $this->db->select('jd.id')
                ->from('jobdesc_detail jd')
                ->join('jobdesc j', 'j.id = jd.id_jobdesc', 'left')
                ->where('jd.idPengguna', $ownerUserId)
                ->where('jd.status', 1)
                ->where('(jd.nilai IS NULL OR jd.nilai != 1)', null, false)
                ->where('LOWER(TRIM(jd.deskripsi))', strtolower($jobLabel))
                ->order_by("CASE WHEN j.tgl_mulai IS NULL OR (j.tgl_mulai <= " . $this->db->escape($tglAktivitas) . " AND (j.tgl_selesai IS NULL OR j.tgl_selesai >= " . $this->db->escape($tglAktivitas) . ")) THEN 0 ELSE 1 END", 'ASC', false)
                ->order_by('jd.id', 'DESC')
                ->limit(1)
                ->get()
                ->row();
            if ($exact) {
                return (int)$exact->id;
            }

            $prefix = mb_substr($jobLabel, 0, 60);
            if ($prefix !== '') {
                $likeRow = $this->db->select('jd.id')
                    ->from('jobdesc_detail jd')
                    ->where('jd.idPengguna', $ownerUserId)
                    ->where('jd.status', 1)
                    ->where('(jd.nilai IS NULL OR jd.nilai != 1)', null, false)
                    ->like('jd.deskripsi', $prefix)
                    ->order_by('jd.id', 'DESC')
                    ->limit(1)
                    ->get()
                    ->row();
                if ($likeRow) {
                    return (int)$likeRow->id;
                }
            }
        }

        // 3. Fallback ke item jobdesc aktif pertama milik karyawan agar aktivitas tidak hilang di Laporan Mingguan
        $fallback = $this->db->select('jd.id')
            ->from('jobdesc_detail jd')
            ->join('jobdesc j', 'j.id = jd.id_jobdesc', 'left')
            ->where('jd.idPengguna', $ownerUserId)
            ->where('jd.status', 1)
            ->where('(jd.nilai IS NULL OR jd.nilai != 1)', null, false)
            ->order_by("CASE WHEN j.tgl_mulai IS NULL OR (j.tgl_mulai <= " . $this->db->escape($tglAktivitas) . " AND (j.tgl_selesai IS NULL OR j.tgl_selesai >= " . $this->db->escape($tglAktivitas) . ")) THEN 0 ELSE 1 END", 'ASC', false)
            ->order_by('jd.point', 'ASC')
            ->order_by('jd.id_urut', 'ASC')
            ->order_by('jd.id', 'ASC')
            ->limit(1)
            ->get()
            ->row();

        return $fallback ? (int)$fallback->id : 0;
    }

    /**
     * Auto-sync log aktivitas Penugasan & Rutin ke tabel `laporan` (Laporan Mingguan Ver. 2).
     * Aktif untuk tgl_aktivitas >= LAPORAN_AUTO_START_DATE (Januari) agar data audit Desember tidak terganggu.
     */
    private function _syncLogToLaporanMingguan($task, $idLog, $tglAktivitas, $tipeLog, $judulUpdate, $catatan, $buktiFile, $buktiLink, $progresSaatItu = null)
    {
        $autoStart = defined('LAPORAN_AUTO_START_DATE') ? LAPORAN_AUTO_START_DATE : '2027-01-01';
        $idLog     = (int)$idLog;
        if (!$task || $idLog <= 0 || $tglAktivitas < $autoStart) {
            return ['synced' => 0, 'skipped' => true];
        }

        $pid        = (int)$task->id_penerima;
        $gid        = (int)$task->id_pemberi;
        $isDelegasi = ($gid > 0 && $gid !== $pid);

        $userIds = array_values(array_unique(array_filter([$pid, $gid])));
        $userNames = [];
        if (!empty($userIds)) {
            $uRows = $this->db->select('pengguna_id, nama')->from('pengguna')->where_in('pengguna_id', $userIds)->get()->result();
            foreach ($uRows as $ur) {
                $userNames[(int)$ur->pengguna_id] = $ur->nama;
            }
        }
        $namaPenerima = $userNames[$pid] ?? 'Karyawan';
        $namaPemberi  = $userNames[$gid] ?? 'Atasan';

        $jenisLap = ($task->kategori_tugas === 'rutin') ? 'JOBDESK RUTIN' : 'PROJECT TAMBAHAN';
        $statusLap = ($task->kategori_tugas === 'rutin' || $tipeLog === 'submit_selesai' || ($progresSaatItu !== null && (int)$progresSaatItu >= 100))
            ? 'SELESAI'
            : 'PROSES';

        $judulUpdateClean = trim((string)$judulUpdate);
        $catatanClean     = trim((string)$catatan);
        $progressText     = '[' . $task->kode_task . '] ' . $task->judul;
        if ($judulUpdateClean !== '') {
            $progressText .= ' — ' . $judulUpdateClean;
        }
        if ($catatanClean !== '' && strcasecmp($catatanClean, $judulUpdateClean) !== 0) {
            $progressText .= "\n" . $catatanClean;
        }

        // View Laporan Mingguan Ver. 2 menampilkan kolom Hasil Kerja hanya jika SALAH SATU (link atau ket_hasil) terisi
        $fileUrl  = !empty($buktiFile) ? base_url($buktiFile) : '';
        $linkUrl  = trim((string)$buktiLink);
        $extraKet = [];
        if ($linkUrl !== '') {
            $lapLink     = $linkUrl;
            $lapKetHasil = null;
            if ($fileUrl !== '') {
                $extraKet[] = 'File: ' . $fileUrl;
            }
        } elseif ($fileUrl !== '') {
            $lapLink     = $fileUrl;
            $lapKetHasil = null;
        } else {
            $lapLink     = null;
            $lapKetHasil = ($catatanClean !== '' ? $catatanClean : ($judulUpdateClean !== '' ? $judulUpdateClean : $task->judul));
        }

        $targets = [
            [
                'uid'       => $pid,
                'sm_id'     => $task->id_sasaran_mutu,
                'job_label' => $task->nama_jobdesk,
                'pihak'     => $isDelegasi ? ('Dari: ' . $namaPemberi) : 'Mandiri',
                'ket_tag'   => '[Auto: Penugasan & Rutin ' . $task->kode_task . ']'
            ]
        ];
        if ($isDelegasi) {
            $jobPemberiLabel = trim((string)$task->nama_jobdesk_pemberi) !== '' ? $task->nama_jobdesk_pemberi : $task->nama_jobdesk;
            $jobPemberiId    = !empty($task->id_jobdesk_pemberi) ? $task->id_jobdesk_pemberi : $task->id_sasaran_mutu;
            $targets[] = [
                'uid'       => $gid,
                'sm_id'     => $jobPemberiId,
                'job_label' => $jobPemberiLabel,
                'pihak'     => 'Delegasi ke: ' . $namaPenerima,
                'ket_tag'   => '[Auto: Penugasan & Rutin ' . $task->kode_task . ' · Pemberi]'
            ];
        }

        $synced = 0;
        foreach ($targets as $t) {
            if ($t['uid'] <= 0) {
                continue;
            }
            $idJob = $this->_resolveLaporanJobId($t['uid'], $t['sm_id'], $t['job_label'], $tglAktivitas);
            $ketFinal = $t['ket_tag'] . (!empty($extraKet) ? ' ' . implode(' | ', $extraKet) : '');

            $payload = [
                'id_pengaju'       => $t['uid'],
                'id_job'           => $idJob,
                'jobdesc'          => trim((string)$t['job_label']) ?: null,
                'tanggal'          => $tglAktivitas,
                'jenis'            => $jenisLap,
                'progress'         => $progressText,
                'status_pekerjaan' => $statusLap,
                'link'             => $lapLink,
                'ket_hasil'        => $lapKetHasil,
                'pihak'            => $t['pihak'],
                'keterangan'       => $ketFinal,
                'pencapaian'       => 1,
                'status'           => 0,
                'id_task_beta_log' => $idLog
            ];

            $existing = $this->db->select('id')
                ->from('laporan')
                ->where('id_task_beta_log', $idLog)
                ->where('id_pengaju', $t['uid'])
                ->where('status !=', 3)
                ->limit(1)
                ->get()
                ->row();

            if ($existing) {
                $this->db->where('id', (int)$existing->id)->update('laporan', $payload);
            } else {
                $this->db->insert('laporan', $payload);
            }
            $synced++;
        }

        return ['synced' => $synced, 'skipped' => false];
    }

    private function _isHrdOrAdmin($myId)
    {
        $gaId = defined('GA_USER_ID') ? (int)GA_USER_ID : 771;
        if (isAdmin() || isHrd() || isEksekutif() || isGa() || in_array((int)$myId, [1, 23, 33, 54, 55, 56, 58, 69, 744, 771, $gaId], true)) {
            return true;
        }
        $sessUser = strtolower((string)$this->session->userdata("username"));
        $sessNama = strtolower((string)sessNama());
        if (strpos($sessUser, "dian") !== false || strpos($sessNama, "dian") !== false || strpos($sessUser, "hrd") !== false || strpos($sessUser, "hrga") !== false) {
            return true;
        }
        if ($myId > 0) {
            $userRow = $this->db->select("username, nama, jabatan")->from("pengguna")->where("pengguna_id", (int)$myId)->get()->row();
            if ($userRow) {
                $uName = strtolower((string)$userRow->username);
                $nName = strtolower((string)$userRow->nama);
                $jName = strtolower((string)$userRow->jabatan);
                if (
                    strpos($uName, "dian") !== false ||
                    strpos($nName, "dian") !== false ||
                    strpos($uName, "hrd") !== false ||
                    strpos($uName, "hrga") !== false ||
                    preg_match('/\b(hr|hrd|hrga|human resource|personalia)\b/', $jName)
                ) {
                    return true;
                }
            }
        }
        return false;
    }

    private function _isSameAccount($idA, $idB)
    {
        $a = (int)$idA;
        $b = (int)$idB;
        if ($a <= 0 || $b <= 0) {
            return false;
        }
        return $a === $b || in_array($a, $this->md_kpi_leaderboard->resolveUserIds($b), true);
    }

    private function _isAtasanOf($myId, $targetUserId)
    {
        if ((int)$myId <= 0 || (int)$targetUserId <= 0) {
            return false;
        }
        $targetIds = $this->md_kpi_leaderboard->resolveUserIds($targetUserId);
        $rows = $this->db->select('id_atasan')->from('pengguna')->where_in('pengguna_id', $targetIds)->get()->result();
        foreach ($rows as $row) {
            if (!empty($row->id_atasan) && $this->_isSameAccount($row->id_atasan, $myId)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Ambil daftar penilai Laporan Mingguan dari tabel laporan_penilai (penilai_b / penilai_a),
     * dengan fallback ke pengguna.id_atasan.
     */
    private function _getPenilaiLaporanMap()
    {
        $map = [];
        $prevDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        $q = @$this->db->query("
            SELECT lp.id_pengguna, lp.penilai_a, lp.penilai_b,
                   pa.nama AS nama_a, pb.nama AS nama_b
            FROM laporan_penilai lp
            LEFT JOIN pengguna pa ON pa.pengguna_id = lp.penilai_a
            LEFT JOIN pengguna pb ON pb.pengguna_id = lp.penilai_b
        ");
        if ($q && $q->num_rows() > 0) {
            foreach ($q->result() as $r) {
                $uid = (int)$r->id_pengguna;
                $ids = [];
                $names = [];
                if (!empty($r->penilai_b)) {
                    $ids[] = (int)$r->penilai_b;
                    if (!empty($r->nama_b)) $names[] = $r->nama_b;
                }
                if (!empty($r->penilai_a) && !in_array((int)$r->penilai_a, $ids, true)) {
                    $ids[] = (int)$r->penilai_a;
                    if (!empty($r->nama_a) && empty($names)) $names[] = $r->nama_a;
                }
                $map[$uid] = [
                    'ids'  => $ids,
                    'nama' => !empty($names) ? implode(' / ', $names) : ''
                ];
            }
        }

        // Fallback pengguna.id_atasan jika karyawan belum ada di laporan_penilai
        $qAt = @$this->db->query("
            SELECT p.pengguna_id, p.id_atasan, pa.nama AS nama_atasan
            FROM pengguna p
            LEFT JOIN pengguna pa ON pa.pengguna_id = p.id_atasan
            WHERE p.status = 1 AND p.is_active = 1 AND p.id_atasan IS NOT NULL AND p.id_atasan > 0
        ");
        if ($qAt && $qAt->num_rows() > 0) {
            foreach ($qAt->result() as $r) {
                $uid = (int)$r->pengguna_id;
                if (!isset($map[$uid]) || empty($map[$uid]['ids'])) {
                    $map[$uid] = [
                        'ids'  => [(int)$r->id_atasan],
                        'nama' => $r->nama_atasan ?: ''
                    ];
                }
            }
        }

        $this->db->db_debug = $prevDebug;
        return $map;
    }

    private function _isPenilaiLaporanOf($myId, $targetUserId, $penilaiMap = null)
    {
        $myId = (int)$myId;
        $targetUserId = (int)$targetUserId;
        if ($myId <= 0 || $targetUserId <= 0 || $this->_isSameAccount($myId, $targetUserId)) {
            return false;
        }
        if ($penilaiMap === null) {
            $penilaiMap = $this->_getPenilaiLaporanMap();
        }
        foreach ($this->md_kpi_leaderboard->resolveUserIds($targetUserId) as $tid) {
            if (isset($penilaiMap[$tid]['ids'])) {
                foreach ($penilaiMap[$tid]['ids'] as $pid) {
                    if ($this->_isSameAccount($pid, $myId)) {
                        return true;
                    }
                }
            }
        }
        return $this->_isAtasanOf($myId, $targetUserId);
    }

    /**
     * Upload opsional ke folder sandbox uploads/task_proyek_beta/
     */
    private function _handleOptionalUpload($fieldName)
    {
        if (empty($_FILES[$fieldName]['name'])) {
            return ['ok' => true, 'path' => null];
        }

        $uploadDir = FCPATH . 'uploads/task_proyek_beta/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }
        $indexFile = $uploadDir . 'index.html';
        if (!file_exists($indexFile)) {
            @file_put_contents($indexFile, "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><p>Directory access is forbidden.</p></body></html>");
        }

        $config = [
            'upload_path'   => $uploadDir,
            'allowed_types' => 'jpg|jpeg|png|webp|pdf|doc|docx|xls|xlsx|ppt|pptx|zip',
            'max_size'      => 10240,
            'encrypt_name'  => TRUE
        ];

        $this->load->library('upload');
        $this->upload->initialize($config);

        if (!$this->upload->do_upload($fieldName)) {
            return ['ok' => false, 'error' => strip_tags($this->upload->display_errors())];
        }

        $data = $this->upload->data();
        return ['ok' => true, 'path' => 'uploads/task_proyek_beta/' . $data['file_name']];
    }

    public function index()
    {
        grantAccessFor('all');

        $myId       = (int)sessPenggunaId();
        $isHrdAdmin = $this->_isHrdOrAdmin($myId);

        $me = $this->db->select('p.*, d.nama AS nama_divisi, pa.nama AS nama_atasan, pa.jabatan AS jabatan_atasan')
            ->from('pengguna p')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->join('pengguna pa', 'pa.pengguna_id = p.id_atasan', 'left')
            ->where('p.pengguna_id', $myId)
            ->get()
            ->row();

        $list_karyawan = $this->db->select('p.pengguna_id, p.nama, p.jabatan, p.id_divisi, d.nama AS nama_divisi')
            ->from('pengguna p')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('p.status', 1)
            ->where('p.is_active', 1)
            ->order_by('p.nama', 'ASC')
            ->get()
            ->result();

        // Rentang minggu berjalan (Senin - Minggu)
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $weekEnd   = date('Y-m-d', strtotime('sunday this week'));

        $allTasks = $this->db->select("
                t.*,
                p_beri.nama AS nama_pemberi,
                p_beri.jabatan AS jabatan_pemberi,
                p_terima.nama AS nama_penerima,
                p_terima.jabatan AS jabatan_penerima,
                d_terima.nama AS divisi_penerima,
                p_tahu.nama AS nama_mengetahui,
                p_hr.nama AS nama_verifikasi_hr
            ")
            ->from('task_beta t')
            ->join('pengguna p_beri', 'p_beri.pengguna_id = t.id_pemberi', 'left')
            ->join('pengguna p_terima', 'p_terima.pengguna_id = t.id_penerima', 'left')
            ->join('divisi d_terima', 'd_terima.id_divisi = p_terima.id_divisi', 'left')
            ->join('pengguna p_tahu', 'p_tahu.pengguna_id = t.id_mengetahui', 'left')
            ->join('pengguna p_hr', 'p_hr.pengguna_id = t.verifikasi_hr_by', 'left')
            ->where('t.is_deleted', 0)
            ->order_by('t.updated_at', 'DESC')
            ->order_by('t.id_task', 'DESC')
            ->get()
            ->result();

        $penilaiMap = $this->_getPenilaiLaporanMap();

        // Hitung agregat log per task secara batch
        $logAggMap = [];
        $aggRows = $this->db->query("
            SELECT
                l.id_task,
                COUNT(CASE WHEN l.tipe_log IN ('update_rutin', 'update_progres', 'submit_selesai') THEN 1 END) AS total_update,
                COUNT(CASE WHEN l.tipe_log IN ('update_rutin', 'update_progres', 'submit_selesai') AND l.tgl_aktivitas BETWEEN ? AND ? THEN 1 END) AS update_minggu_ini,
                MAX(CASE WHEN l.tipe_log IN ('update_rutin', 'update_progres', 'submit_selesai') THEN l.created_at END) AS last_update_at
            FROM task_beta_log l
            INNER JOIN task_beta tb ON tb.id_task = l.id_task AND tb.is_deleted = 0
            GROUP BY l.id_task
        ", [$weekStart, $weekEnd])->result();

        foreach ($aggRows as $ar) {
            $logAggMap[(int)$ar->id_task] = $ar;
        }

        // Ambil penilaian silang mingguan tugas rutin (minggu berjalan + seluruh minggu untuk KPI)
        $rutinWeekMap = [];
        $allRutinNilai = [];
        $rnQ = @$this->db->query("
            SELECT rn.*, t.id_pemberi, t.id_penerima
            FROM task_beta_rutin_nilai rn
            INNER JOIN task_beta t ON t.id_task = rn.id_task AND t.is_deleted = 0
        ");
        if ($rnQ && $rnQ->num_rows() > 0) {
            $allRutinNilai = $rnQ->result();
            foreach ($allRutinNilai as $rn) {
                if ($rn->minggu_mulai === $weekStart) {
                    $rutinWeekMap[(int)$rn->id_task] = $rn;
                }
            }
        }

        $rutin_list   = [];
        $project_list = [];

        $rutin_aktif_saya         = 0;
        $update_rutin_minggu_saya = 0;
        $project_aktif_saya       = 0;
        $project_selesai_saya     = 0;
        $pending_hr_count         = 0;
        $rating_pemberi_sum_saya  = 0;
        $rating_pemberi_cnt_saya  = 0;

        foreach ($allTasks as $t) {
            $agg = isset($logAggMap[(int)$t->id_task]) ? $logAggMap[(int)$t->id_task] : null;
            $t->total_update      = $agg ? (int)$agg->total_update : 0;
            $t->update_minggu_ini = $agg ? (int)$agg->update_minggu_ini : 0;
            $t->last_update_at    = $agg ? $agg->last_update_at : null;

            $pid = (int)$t->id_penerima;
            $gid = (int)$t->id_pemberi;
            $isMandiri = $this->_isSameAccount($pid, $gid);

            $t->is_mandiri           = $isMandiri;
            $t->penilai_laporan_nama = isset($penilaiMap[$pid]['nama']) ? $penilaiMap[$pid]['nama'] : '';
            $t->is_penilai_laporan   = $this->_isPenilaiLaporanOf($myId, $pid, $penilaiMap);

            $rnWeek = isset($rutinWeekMap[(int)$t->id_task]) ? $rutinWeekMap[(int)$t->id_task] : null;
            $t->rutin_rating_pelaksana_minggu = $rnWeek && !empty($rnWeek->rating_pelaksana) ? (int)$rnWeek->rating_pelaksana : 0;
            $t->rutin_ulasan_pelaksana_minggu = $rnWeek ? (string)$rnWeek->ulasan_pelaksana : '';
            $t->rutin_rating_pemberi_minggu   = $rnWeek && !empty($rnWeek->rating_pemberi) ? (int)$rnWeek->rating_pemberi : 0;
            $t->rutin_ulasan_pemberi_minggu   = $rnWeek ? (string)$rnWeek->ulasan_pemberi : '';

            $isPenerima = ($pid === $myId);
            $isPemberi  = ($gid === $myId);

            if ($t->kategori_tugas === 'project' && $isPemberi && !$isPenerima && !empty($t->rating_pemberi)) {
                $rating_pemberi_sum_saya += (int)$t->rating_pemberi;
                $rating_pemberi_cnt_saya++;
            }

            if ($t->kategori_tugas === 'rutin') {
                $rutin_list[] = $t;
                if ($isPenerima && (int)$t->status_task === 1) {
                    $rutin_aktif_saya++;
                    $update_rutin_minggu_saya += $t->update_minggu_ini;
                }
            } else {
                $project_list[] = $t;
                if ((int)$t->status_task === 5) {
                    $pending_hr_count++;
                }
                if ($isPenerima) {
                    if ((int)$t->status_task === 4) {
                        $project_selesai_saya++;
                    } else {
                        $project_aktif_saya++;
                    }
                }
            }
        }

        // Sertakan rating arahan pemberi mingguan (Tugas Rutin) ke KPI kartu saya
        foreach ($allRutinNilai as $rn) {
            if ((int)$rn->id_pemberi === $myId && (int)$rn->id_penerima !== $myId && !empty($rn->rating_pemberi)) {
                $rating_pemberi_sum_saya += (int)$rn->rating_pemberi;
                $rating_pemberi_cnt_saya++;
            }
        }

        // Bangun Preview KPI Silang (Pelaksana & Pemberi Tugas)
        $kpiMap = [];
        $ensureUserBucket = function ($uid, $nama, $jabatan, $divisi) use (&$kpiMap) {
            $uid = (int)$uid;
            if ($uid <= 0) {
                return;
            }
            if (!isset($kpiMap[$uid])) {
                $kpiMap[$uid] = [
                    'pengguna_id'          => $uid,
                    'nama'                 => $nama ?: ('User #' . $uid),
                    'jabatan'              => $jabatan ?: '-',
                    'divisi'               => $divisi ?: '-',
                    'rutin_aktif'          => 0,
                    'rutin_updates'        => 0,
                    'project_done'         => 0,
                    'rating_pelaksana_sum' => 0,
                    'rating_pelaksana_cnt' => 0,
                    'tugas_diberikan'      => 0,
                    'rating_pemberi_sum'   => 0,
                    'cnt_rating_pemberi'   => 0
                ];
            }
        };

        foreach ($allTasks as $t) {
            $ensureUserBucket($t->id_penerima, $t->nama_penerima, $t->jabatan_penerima, $t->divisi_penerima);
            $ensureUserBucket($t->id_pemberi, $t->nama_pemberi, $t->jabatan_pemberi, '');

            $pid = (int)$t->id_penerima;
            $gid = (int)$t->id_pemberi;

            if ($t->kategori_tugas === 'rutin' && (int)$t->status_task === 1 && isset($kpiMap[$pid])) {
                $kpiMap[$pid]['rutin_aktif']++;
            }
            if ($t->kategori_tugas === 'project' && (int)$t->status_task === 4 && isset($kpiMap[$pid])) {
                $kpiMap[$pid]['project_done']++;
                if (!empty($t->rating_pelaksana)) {
                    $kpiMap[$pid]['rating_pelaksana_sum'] += (int)$t->rating_pelaksana;
                    $kpiMap[$pid]['rating_pelaksana_cnt']++;
                }
            }
            if ($gid !== $pid && isset($kpiMap[$gid])) {
                $kpiMap[$gid]['tugas_diberikan']++;
                if ($t->kategori_tugas === 'project' && !empty($t->rating_pemberi)) {
                    $kpiMap[$gid]['rating_pemberi_sum'] += (int)$t->rating_pemberi;
                    $kpiMap[$gid]['cnt_rating_pemberi']++;
                }
            }
        }

        // Sertakan penilaian mingguan Tugas Rutin ke KPI Silang (Pelaksana & Pemberi)
        foreach ($allRutinNilai as $rn) {
            $pid = (int)$rn->id_penerima;
            $gid = (int)$rn->id_pemberi;
            if (!empty($rn->rating_pelaksana) && isset($kpiMap[$pid])) {
                $kpiMap[$pid]['rating_pelaksana_sum'] += (int)$rn->rating_pelaksana;
                $kpiMap[$pid]['rating_pelaksana_cnt']++;
            }
            if ($gid !== $pid && !empty($rn->rating_pemberi) && isset($kpiMap[$gid])) {
                $kpiMap[$gid]['rating_pemberi_sum'] += (int)$rn->rating_pemberi;
                $kpiMap[$gid]['cnt_rating_pemberi']++;
            }
        }

        // Hitung total update rutin per pelaksana (t.id_penerima) agar tetap akurat meski dibantu input HRD/Admin
        $rutinLogUsers = $this->db->query("
            SELECT t.id_penerima AS uid, p.nama, p.jabatan, d.nama AS nama_divisi, COUNT(*) AS cnt
            FROM task_beta_log l
            INNER JOIN task_beta t ON t.id_task = l.id_task AND t.is_deleted = 0
            LEFT JOIN pengguna p ON p.pengguna_id = t.id_penerima
            LEFT JOIN divisi d ON d.id_divisi = p.id_divisi
            WHERE l.tipe_log = 'update_rutin'
            GROUP BY t.id_penerima
        ")->result();

        foreach ($rutinLogUsers as $rlu) {
            $ensureUserBucket($rlu->uid, $rlu->nama, $rlu->jabatan, $rlu->nama_divisi);
            if (isset($kpiMap[(int)$rlu->uid])) {
                $kpiMap[(int)$rlu->uid]['rutin_updates'] += (int)$rlu->cnt;
            }
        }

        // Lengkapi divisi untuk pemberi tugas jika masih '-'
        $divisiLookup = [];
        foreach ($list_karyawan as $lk) {
            $divisiLookup[(int)$lk->pengguna_id] = $lk->nama_divisi ?: '-';
        }

        $kpi_silang_rows = [];
        foreach ($kpiMap as $uid => $row) {
            if ($row['divisi'] === '-' && isset($divisiLookup[$uid])) {
                $row['divisi'] = $divisiLookup[$uid];
            }
            $avgPelaksana = $row['rating_pelaksana_cnt'] > 0 ? round($row['rating_pelaksana_sum'] / $row['rating_pelaksana_cnt'], 2) : 0;
            $avgPemberi   = $row['cnt_rating_pemberi'] > 0 ? round($row['rating_pemberi_sum'] / $row['cnt_rating_pemberi'], 2) : 0;

            // Rumus simulasi draft (untuk diskusi 1 Desember):
            // Pelaksana: rata-rata bintang (project + rutin mingguan) * 10 (maks 50) + bonus konsistensi rutin (maks 20, 2 poin per update)
            // Pemberi/Koordinasi: rata-rata bintang kejelasan arahan * 6 (maks 30)
            $skorPelaksana  = ($avgPelaksana * 10) + min(20, $row['rutin_updates'] * 2);
            $skorKoordinasi = $avgPemberi * 6;
            $skorPreview    = round($skorPelaksana + $skorKoordinasi, 1);

            $row['avg_rating_pelaksana'] = $avgPelaksana;
            $row['avg_rating_pemberi']   = $avgPemberi;
            $row['skor_pelaksana']       = round($skorPelaksana, 1);
            $row['skor_koordinasi']      = round($skorKoordinasi, 1);
            $row['skor_preview']         = $skorPreview;
            $kpi_silang_rows[]           = $row;
        }

        usort($kpi_silang_rows, function ($a, $b) {
            if ($a['skor_preview'] === $b['skor_preview']) {
                return strcmp($a['nama'], $b['nama']);
            }
            return ($b['skor_preview'] <=> $a['skor_preview']);
        });

        $autoStart = defined('LAPORAN_AUTO_START_DATE') ? LAPORAN_AUTO_START_DATE : '2027-01-01';
        $isGoLive  = (date('Y-m-d') >= $autoStart);

        $page_data['switch']           = 'kepegawaian';
        $page_data['page_name']        = 'task_proyek/v_task_proyek_beta';
        $page_data['page_title']       = $isGoLive ? 'Penugasan & Aktivitas Rutin' : 'Penugasan & Aktivitas Rutin (Beta)';
        $page_data['page_desc']        = $isGoLive
            ? 'Update Rutin & Project — Otomatis Masuk ke Laporan Mingguan Ver. 2'
            : 'Sandbox Uji Coba (Aktivitas mulai 1 Jan 2027 otomatis masuk ke Laporan Mingguan Ver. 2)';
        $page_data['go_live_date']     = $autoStart;
        $page_data['is_go_live']       = $isGoLive;
        $page_data['me']               = $me;
        $page_data['myId']             = $myId;
        $page_data['isHrdAdmin']       = $isHrdAdmin;
        $page_data['list_karyawan']    = $list_karyawan;
        $page_data['rutin_list']       = $rutin_list;
        $page_data['project_list']     = $project_list;
        $page_data['pending_hr_count'] = $pending_hr_count;
        $page_data['kpi_silang_rows']  = $kpi_silang_rows;
        $page_data['weekStart']        = $weekStart;
        $page_data['weekEnd']          = $weekEnd;
        $page_data['kpi']              = [
            'rutin_aktif_saya'           => $rutin_aktif_saya,
            'update_rutin_minggu_saya'   => $update_rutin_minggu_saya,
            'project_aktif_saya'         => $project_aktif_saya,
            'project_selesai_saya'       => $project_selesai_saya,
            'pending_hr_count'           => $pending_hr_count,
            'avg_kejelasan_pemberi_saya' => $rating_pemberi_cnt_saya > 0 ? round($rating_pemberi_sum_saya / $rating_pemberi_cnt_saya, 2) : 0,
            'cnt_kejelasan_pemberi_saya' => $rating_pemberi_cnt_saya
        ];

        $this->load->view('index', $page_data);
    }

    /**
     * Ambil daftar Jobdesk (read-only) untuk karyawan yang dipilih
     */
    public function get_karyawan_jobdesks()
    {
        grantAccessFor('all');
        $prevDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        $id_pengguna = (int)($this->input->get('id_pengguna') ?: ($this->input->post('id_pengguna') ?: 0));
        if ($id_pengguna <= 0) {
            $this->db->db_debug = $prevDebug;
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => 'ID pengguna tidak valid']);
            return;
        }

        $user = $this->db->select('p.pengguna_id, p.nama, p.jabatan, p.id_divisi, d.nama AS nama_divisi')
            ->from('pengguna p')
            ->join('divisi d', 'p.id_divisi = d.id_divisi', 'left')
            ->where('p.pengguna_id', $id_pengguna)
            ->get()
            ->row();

        if (!$user) {
            $this->db->db_debug = $prevDebug;
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => 'Karyawan tidak ditemukan']);
            return;
        }

        $this->load->model('md_jobdesc');
        $this->md_jobdesc->ensureLinkSopColumn();

        $rawJabatan = trim((string)$user->jabatan);
        $rawDivisi  = trim((string)$user->nama_divisi);
        $jobdesks   = [];
        $addedJobs  = [];
        $seqNo      = 1;
        $today      = date('Y-m-d');
        $laporanJobs = [];

        $activeHeaders = $this->db->query("
            SELECT id, tgl_mulai, tgl_selesai
            FROM jobdesc
            WHERE id_pengguna = {$id_pengguna}
              AND (status = 1 OR status IS NULL)
              AND (tgl_mulai IS NULL OR tgl_mulai = '0000-00-00' OR tgl_mulai <= '{$today}')
              AND (tgl_selesai IS NULL OR tgl_selesai = '0000-00-00' OR tgl_selesai = '2099-12-31' OR tgl_selesai >= '{$today}')
            ORDER BY tgl_mulai DESC, id DESC
        ")->result();

        $activeJobdescIds = [];
        foreach ($activeHeaders as $ah) {
            $activeJobdescIds[] = (int)$ah->id;
        }

        if (!empty($activeJobdescIds)) {
            $inIds = implode(',', $activeJobdescIds);
            $laporanJobs = $this->db->query("
                SELECT DISTINCT jd.id AS id_pod, jd.id_jobdesc, jd.deskripsi, jd.link_sop, jd.point, jd.nilai, jd.id_urut
                FROM jobdesc_detail jd
                WHERE jd.id_jobdesc IN ({$inIds})
                  AND jd.status = 1
                  AND (jd.nilai IS NULL OR jd.nilai != 1)
                  AND (jd.tgl_selesai IS NULL OR jd.tgl_selesai = '0000-00-00' OR jd.tgl_selesai = '2099-12-31' OR jd.tgl_selesai >= '{$today}')
                  AND (jd.tgl_mulai IS NULL OR jd.tgl_mulai = '0000-00-00' OR jd.tgl_mulai <= '{$today}')
                  AND jd.deskripsi IS NOT NULL
                  AND TRIM(jd.deskripsi) != ''
                ORDER BY jd.point ASC, jd.id_urut ASC, jd.id ASC
            ")->result();
        }

        if (empty($laporanJobs)) {
            $laporanJobs = $this->db->query("
                SELECT DISTINCT jd.id AS id_pod, jd.id_jobdesc, jd.deskripsi, jd.link_sop, jd.point, jd.nilai, jd.id_urut
                FROM jobdesc_detail jd
                LEFT JOIN jobdesc j ON j.id = jd.id_jobdesc
                WHERE (jd.idPengguna = {$id_pengguna} OR j.id_pengguna = {$id_pengguna})
                  AND jd.status = 1
                  AND (jd.nilai IS NULL OR jd.nilai != 1)
                  AND (jd.tgl_selesai IS NULL OR jd.tgl_selesai = '0000-00-00' OR jd.tgl_selesai = '2099-12-31' OR jd.tgl_selesai >= '{$today}')
                  AND (jd.tgl_mulai IS NULL OR jd.tgl_mulai = '0000-00-00' OR jd.tgl_mulai <= '{$today}')
                  AND (j.status IS NULL OR j.status = 1)
                  AND (j.tgl_selesai IS NULL OR j.tgl_selesai = '0000-00-00' OR j.tgl_selesai = '2099-12-31' OR j.tgl_selesai >= '{$today}')
                  AND jd.deskripsi IS NOT NULL
                  AND TRIM(jd.deskripsi) != ''
                ORDER BY jd.point ASC, jd.id_urut ASC, jd.id ASC
            ")->result();
        }

        if (empty($laporanJobs)) {
            $latestHeader = $this->db->query("
                SELECT id FROM jobdesc
                WHERE id_pengguna = {$id_pengguna} AND (status = 1 OR status IS NULL)
                ORDER BY id DESC LIMIT 1
            ")->row();

            if ($latestHeader) {
                $laporanJobs = $this->db->query("
                    SELECT DISTINCT jd.id AS id_pod, jd.id_jobdesc, jd.deskripsi, jd.link_sop, jd.point, jd.nilai, jd.id_urut
                    FROM jobdesc_detail jd
                    WHERE jd.id_jobdesc = {$latestHeader->id}
                      AND jd.status = 1
                      AND (jd.nilai IS NULL OR jd.nilai != 1)
                      AND jd.deskripsi IS NOT NULL
                      AND TRIM(jd.deskripsi) != ''
                    ORDER BY jd.point ASC, jd.id_urut ASC, jd.id ASC
                ")->result();
            }
        }

        foreach ($laporanJobs as $lj) {
            $cleanJob = trim((string)$lj->deskripsi);
            if ($cleanJob === '') {
                continue;
            }
            $jobKey = md5(strtolower($cleanJob));
            if (!isset($addedJobs[$jobKey])) {
                $addedJobs[$jobKey] = true;
                $jobdesks[] = [
                    'id'            => 'JOB_' . (!empty($lj->id_pod) ? $lj->id_pod : $seqNo),
                    'no'            => $seqNo++,
                    'posisi'        => $rawJabatan ?: ($rawDivisi ?: 'Karyawan'),
                    'divisi'        => $rawDivisi ?: 'Umum',
                    'jobdesk'       => $cleanJob,
                    'detail_proyek' => 'Jobdesk: ' . $cleanJob,
                    'sasaran_mutu'  => 'Tercapainya target ' . $cleanJob . ' dengan baik',
                    'sop_links'     => $this->md_jobdesc->parseSopLinks(isset($lj->link_sop) ? $lj->link_sop : null)
                ];
            }
        }

        $resolvedPos = '';
        if (empty($jobdesks)) {
            try {
                $this->load->model('md_audit_system');
                $master      = $this->md_audit_system->getMasterTemplate();
                $resolvedPos = $this->md_audit_system->resolveUserPosition($rawJabatan, $rawDivisi, $id_pengguna);

                if (!empty($resolvedPos)) {
                    foreach ($master as $m) {
                        $mPos = isset($m['posisi']) ? trim($m['posisi']) : '';
                        if (strcasecmp($mPos, $resolvedPos) === 0) {
                            $cleanJob = rtrim(trim($m['jobdesk']), '; ');
                            if ($cleanJob === '') {
                                continue;
                            }
                            $isHeaderOnly = (empty(trim($m['detail_proyek'])) && empty(trim($m['sasaran_mutu'])) && empty(trim($m['implementasi'])) && mb_strtoupper($cleanJob) === $cleanJob);
                            if ($isHeaderOnly) {
                                continue;
                            }
                            $jobKey = md5(strtolower($cleanJob));
                            if (!isset($addedJobs[$jobKey])) {
                                $addedJobs[$jobKey] = true;
                                $jobdesks[] = [
                                    'id'            => $m['id'],
                                    'no'            => $seqNo++,
                                    'posisi'        => $resolvedPos,
                                    'divisi'        => $m['divisi'],
                                    'jobdesk'       => $cleanJob,
                                    'detail_proyek' => trim($m['detail_proyek']),
                                    'sasaran_mutu'  => trim($m['sasaran_mutu'])
                                ];
                            }
                        }
                    }

                    $curYear   = (int)date('Y');
                    $overrides = $this->md_audit_system->loadSasaranMutuOverrides($curYear);
                    if (!empty($overrides)) {
                        foreach ($overrides as $ovId => $ov) {
                            $ovPos = isset($ov['posisi']) ? trim($ov['posisi']) : '';
                            $ovJob = isset($ov['jobdesk']) ? trim($ov['jobdesk']) : '';
                            if ($ovJob === '') {
                                continue;
                            }
                            if (strcasecmp($ovPos, $resolvedPos) === 0) {
                                $cleanJob = rtrim(trim($ovJob), '; ');
                                $jobKey   = md5(strtolower($cleanJob));
                                if (!isset($addedJobs[$jobKey])) {
                                    $addedJobs[$jobKey] = true;
                                    $jobdesks[] = [
                                        'id'            => $ovId,
                                        'no'            => $seqNo++,
                                        'posisi'        => $resolvedPos,
                                        'divisi'        => isset($ov['divisi']) ? $ov['divisi'] : $rawDivisi,
                                        'jobdesk'       => $cleanJob,
                                        'detail_proyek' => isset($ov['detail_proyek']) ? trim($ov['detail_proyek']) : '',
                                        'sasaran_mutu'  => isset($ov['sasaran_mutu']) ? trim($ov['sasaran_mutu']) : ''
                                    ];
                                }
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        if (empty($jobdesks)) {
            $displayPos = !empty($rawJabatan) ? $rawJabatan : (!empty($rawDivisi) ? $rawDivisi : 'Karyawan');
            $jobdesks[] = [
                'id'            => 'SM_CUSTOM_TASK',
                'no'            => 1,
                'posisi'        => $displayPos,
                'divisi'        => $rawDivisi ?: 'Umum',
                'jobdesk'       => 'Tugas & Tanggung Jawab Operasional (' . $displayPos . ')',
                'detail_proyek' => 'Pelaksanaan tugas operasional harian sesuai posisi ' . $displayPos,
                'sasaran_mutu'  => 'Tercapainya target pekerjaan ' . $displayPos . ' dengan baik'
            ];
        }

        $this->db->db_debug = $prevDebug;
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'   => 'success',
            'karyawan' => [
                'id'             => (int)$user->pengguna_id,
                'nama'           => $user->nama,
                'jabatan'        => $user->jabatan,
                'posisi_matched' => $resolvedPos ?: ($rawJabatan ?: 'Karyawan'),
                'divisi'         => $user->nama_divisi ?: 'General'
            ],
            'total'    => count($jobdesks),
            'jobdesks' => $jobdesks
        ]);
    }

    /**
     * Buat Penugasan Baru (Rutin atau Project) di tabel sandbox task_beta
     */
    public function add()
    {
        grantAccessFor('all');

        $myId                 = (int)sessPenggunaId();
        $kategori             = strtolower(trim((string)$this->input->post('kategori_tugas', TRUE)));
        $judul                = trim((string)$this->input->post('judul', FALSE));
        $nama_proyek          = trim((string)$this->input->post('nama_proyek', FALSE));
        $id_sasaran_mutu      = trim((string)$this->input->post('id_sasaran_mutu', TRUE));
        $nama_jobdesk         = trim((string)$this->input->post('nama_jobdesk', TRUE));
        $id_jobdesk_pemberi   = trim((string)$this->input->post('id_jobdesk_pemberi', TRUE));
        $nama_jobdesk_pemberi = trim((string)$this->input->post('nama_jobdesk_pemberi', TRUE));
        $deskripsi            = trim((string)$this->input->post('deskripsi', FALSE));
        $tgl_mulai            = trim((string)$this->input->post('tgl_mulai', TRUE)) ?: date('Y-m-d');
        $lampiran_atasan      = trim((string)$this->input->post('lampiran_atasan', FALSE));
        $penerima_raw         = $this->input->post('id_penerima', TRUE);

        if (!in_array($kategori, ['rutin', 'project'], true)) {
            ajaxReturnDie('error', 'Kategori penugasan harus dipilih (Rutin atau Project).', FALSE);
            return;
        }
        if ($judul === '' || empty($penerima_raw)) {
            ajaxReturnDie('error', 'Judul Tugas dan Penerima Tugas wajib diisi!', FALSE);
            return;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_mulai) || !strtotime($tgl_mulai)) {
            $tgl_mulai = date('Y-m-d');
        }

        if (!is_array($penerima_raw)) {
            $penerima_raw = [$penerima_raw];
        }
        $penerima_list = [];
        foreach ($penerima_raw as $pid) {
            $pidInt = (int)$pid;
            if ($pidInt > 0) {
                $penerima_list[] = $pidInt;
            }
        }
        $penerima_list = array_values(array_unique($penerima_list));
        if (empty($penerima_list)) {
            ajaxReturnDie('error', 'Penerima tugas tidak valid.', FALSE);
            return;
        }

        $hasOtherRecipient = false;
        foreach ($penerima_list as $pid) {
            if (!$this->_isSameAccount($pid, $myId)) {
                $hasOtherRecipient = true;
                break;
            }
        }

        // Poin 7 HR: Jika memberi tugas ke orang lain, pemberi wajib memilih Jobdesc dirinya sendiri & Jobdesc penerima
        if ($hasOtherRecipient && $nama_jobdesk_pemberi === '') {
            ajaxReturnDie('error', 'Pemberi tugas wajib memilih Jobdesc diri sendiri agar tugas otomatis ter-export ke Laporan Mingguan Pemberi & Penerima.', FALSE);
            return;
        }
        if ($kategori === 'rutin' && $nama_jobdesk === '') {
            ajaxReturnDie('error', 'Untuk Tugas Rutin, Jobdesc penerima wajib dipilih dari daftar jobdesc.', FALSE);
            return;
        }

        // Validasi semua penerima aktif
        foreach ($penerima_list as $pid) {
            $usr = $this->db->select('pengguna_id')->from('pengguna')->where('pengguna_id', $pid)->where('status', 1)->where('is_active', 1)->get()->row();
            if (!$usr) {
                ajaxReturnDie('error', 'Karyawan penerima tugas (ID: ' . $pid . ') tidak ditemukan atau tidak aktif.', FALSE);
                return;
            }
        }

        if ($kategori === 'rutin') {
            $jenis_project = null;
            $prioritas     = null;
            $tgl_deadline  = null;
            $id_mengetahui = null;
            $kodePrefix    = 'RTN';
        } else {
            $tgl_deadline = trim((string)$this->input->post('tgl_deadline', TRUE));
            if ($tgl_deadline === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_deadline) || !strtotime($tgl_deadline)) {
                ajaxReturnDie('error', 'Target Selesai (Deadline) wajib diisi dengan format tanggal yang valid untuk tugas Project!', FALSE);
                return;
            }
            $jenis_project = trim((string)$this->input->post('jenis_project', TRUE)) ?: 'Proyek Mingguan';
            $prioritas     = trim((string)$this->input->post('prioritas', TRUE)) ?: 'Medium';
            $id_mengetahui = (int)$this->input->post('id_mengetahui', TRUE) ?: null;
            $kodePrefix    = 'PRJ';
        }

        if (empty($id_sasaran_mutu)) {
            $id_sasaran_mutu = 'SM_CUSTOM_TASK';
        }
        if (empty($nama_jobdesk)) {
            $nama_jobdesk = 'Tugas & Tanggung Jawab Operasional';
        }

        $pembuatRow  = $this->db->select('nama')->from('pengguna')->where('pengguna_id', $myId)->get()->row();
        $namaPembuat = $pembuatRow ? $pembuatRow->nama : 'Karyawan';

        $createdCount   = 0;
        $pendingHrCount = 0;
        foreach ($penerima_list as $id_penerima) {
            $isMandiri = $this->_isSameAccount($id_penerima, $myId);
            $lastRow   = $this->db->select('id_task')->from('task_beta')->order_by('id_task', 'DESC')->limit(1)->get()->row();
            $nextNum   = ($lastRow ? (int)$lastRow->id_task : 0) + 1;
            $kode_task = sprintf('%s/%s/%s/%03d', $kodePrefix, date('Y'), date('m'), $nextNum);

            // Poin 9 HR: Project yang dibuat sendiri (mandiri) masuk antrean Verifikasi HR (Rutin vs Project)
            if ($kategori === 'rutin') {
                $rowStatus     = 1;
                $verifHrStatus = null;
            } elseif ($isMandiri) {
                $rowStatus     = 5; // Menunggu Verifikasi HR
                $verifHrStatus = 'pending';
                $pendingHrCount++;
            } else {
                $rowStatus     = 0; // Baru (diberikan atasan/pemberi lain)
                $verifHrStatus = null;
            }

            $rowJobPemberiId   = $isMandiri ? $id_sasaran_mutu : ($id_jobdesk_pemberi !== '' ? $id_jobdesk_pemberi : 'SM_CUSTOM_TASK');
            $rowJobPemberiNama = $isMandiri ? $nama_jobdesk : $nama_jobdesk_pemberi;

            $dataInsert = [
                'kode_task'            => $kode_task,
                'kategori_tugas'       => $kategori,
                'judul'                => $judul,
                'nama_proyek'          => $nama_proyek !== '' ? $nama_proyek : ($kategori === 'rutin' ? 'Aktivitas Rutin' : 'Umum'),
                'id_sasaran_mutu'      => $id_sasaran_mutu,
                'nama_jobdesk'         => $nama_jobdesk,
                'id_jobdesk_pemberi'   => $rowJobPemberiId,
                'nama_jobdesk_pemberi' => $rowJobPemberiNama,
                'jenis_project'        => $jenis_project,
                'prioritas'            => $prioritas,
                'deskripsi'            => $deskripsi,
                'id_pemberi'           => $myId,
                'id_penerima'          => $id_penerima,
                'id_mengetahui'        => $id_mengetahui,
                'tgl_mulai'            => $tgl_mulai,
                'tgl_deadline'         => $tgl_deadline,
                'lampiran_atasan'      => $lampiran_atasan,
                'progres'              => 0,
                'status_task'          => $rowStatus,
                'verifikasi_hr_status' => $verifHrStatus
            ];

            if ($this->db->insert('task_beta', $dataInsert)) {
                $id_task = $this->db->insert_id();
                $createdCount++;

                if ($kategori === 'rutin') {
                    $ketLog = 'Membuat Tugas Rutin berkelanjutan "' . $judul . '" (Jobdesk Penerima: ' . $nama_jobdesk . (!$isMandiri ? '; Jobdesk Pemberi: ' . $rowJobPemberiNama : '') . ') oleh ' . $namaPembuat . '.';
                    $judulLog = 'Inisiasi Tugas Rutin';
                } elseif ($isMandiri) {
                    $ketLog = 'Mengajukan Tugas Project Mandiri "' . $judul . '" (Deadline: ' . date('d-m-Y', strtotime($tgl_deadline)) . ') oleh ' . $namaPembuat . ' — Menunggu Verifikasi HR (Rutin vs Project).';
                    $judulLog = 'Pengajuan Project Mandiri (Menunggu Verifikasi HR)';
                } else {
                    $ketLog = 'Membuat Tugas Project "' . $judul . '" (' . $jenis_project . ', Prioritas: ' . $prioritas . ', Deadline: ' . date('d-m-Y', strtotime($tgl_deadline)) . '; Jobdesk Pemberi: ' . $rowJobPemberiNama . '; Jobdesk Penerima: ' . $nama_jobdesk . ') oleh ' . $namaPembuat . '.';
                    $judulLog = 'Inisiasi Tugas Project';
                }

                $this->db->insert('task_beta_log', [
                    'id_task'          => $id_task,
                    'id_pengguna'      => $myId,
                    'tipe_log'         => 'buat_task',
                    'tgl_aktivitas'    => date('Y-m-d'),
                    'judul_update'     => $judulLog,
                    'catatan'          => $ketLog,
                    'bukti_link'       => $lampiran_atasan !== '' ? $lampiran_atasan : null,
                    'progres_saat_itu' => 0
                ]);
            }
        }

        if ($createdCount > 0) {
            $labelKat = ($kategori === 'rutin') ? 'Tugas Rutin' : 'Tugas Project';
            $extraMsg = ($pendingHrCount > 0) ? ' Project mandiri masuk antrean Verifikasi HR (Rutin vs Project).' : '';
            ajaxReturnDie('success', $createdCount . ' ' . $labelKat . ' (Beta) berhasil dibuat.' . $extraMsg, TRUE);
        } else {
            ajaxReturnDie('error', 'Gagal menyimpan data penugasan Beta.', FALSE);
        }
    }

    /**
     * Karyawan: Input update aktivitas harian/berkala + upload bukti pada Tugas Rutin
     */
    public function add_rutin_update()
    {
        grantAccessFor('all');

        $myId          = (int)sessPenggunaId();
        $id_task       = (int)$this->input->post('id_task', TRUE);
        $tgl_aktivitas = trim((string)$this->input->post('tgl_aktivitas', TRUE)) ?: date('Y-m-d');
        $judul_update  = trim((string)$this->input->post('judul_update', FALSE));
        $catatan       = trim((string)$this->input->post('catatan', FALSE));
        $bukti_link    = trim((string)$this->input->post('bukti_link', FALSE));

        if ($id_task <= 0 || $judul_update === '') {
            ajaxReturnDie('error', 'Judul / Ringkasan aktivitas rutin wajib diisi!', FALSE);
            return;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_aktivitas) || !strtotime($tgl_aktivitas)) {
            $tgl_aktivitas = date('Y-m-d');
        }

        $task = $this->db->get_where('task_beta', ['id_task' => $id_task, 'is_deleted' => 0])->row();
        if (!$task) {
            ajaxReturnDie('error', 'Tugas tidak ditemukan.', FALSE);
            return;
        }
        if ($task->kategori_tugas !== 'rutin') {
            ajaxReturnDie('error', 'Endpoint ini khusus untuk update aktivitas Tugas Rutin.', FALSE);
            return;
        }
        if ((int)$task->status_task !== 1) {
            ajaxReturnDie('error', 'Tugas Rutin ini sedang diarsipkan. Aktifkan kembali untuk menambah update.', FALSE);
            return;
        }
        if (!$this->_isSameAccount($task->id_penerima, $myId) && !$this->_isHrdOrAdmin($myId)) {
            ajaxReturnDie('error', 'Hanya pelaksana tugas atau Admin/HRD yang dapat mengisi update aktivitas rutin ini.', FALSE);
            return;
        }

        $uploadRes = $this->_handleOptionalUpload('bukti_file');
        if (!$uploadRes['ok']) {
            ajaxReturnDie('error', 'Gagal upload file bukti: ' . $uploadRes['error'], FALSE);
            return;
        }

        $this->db->insert('task_beta_log', [
            'id_task'          => $id_task,
            'id_pengguna'      => $myId,
            'tipe_log'         => 'update_rutin',
            'tgl_aktivitas'    => $tgl_aktivitas,
            'judul_update'     => $judul_update,
            'catatan'          => $catatan !== '' ? $catatan : $judul_update,
            'bukti_file'       => $uploadRes['path'],
            'bukti_link'       => $bukti_link !== '' ? $bukti_link : null,
            'progres_saat_itu' => null
        ]);
        $idLog = (int)$this->db->insert_id();

        $this->db->where('id_task', $id_task)->update('task_beta', [
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        $syncRes = $this->_syncLogToLaporanMingguan(
            $task,
            $idLog,
            $tgl_aktivitas,
            'update_rutin',
            $judul_update,
            $catatan !== '' ? $catatan : $judul_update,
            $uploadRes['path'],
            $bukti_link !== '' ? $bukti_link : null,
            null
        );

        $syncNote = !empty($syncRes['synced']) ? ' & otomatis masuk ke Laporan Mingguan!' : '!';
        ajaxReturnDie('success', 'Update aktivitas rutin & bukti berhasil disimpan' . $syncNote, TRUE);
    }

    /**
     * Karyawan: Update progres atau submit selesai pada Tugas Project
     */
    public function update_project_progres()
    {
        grantAccessFor('all');

        $myId        = (int)sessPenggunaId();
        $id_task     = (int)$this->input->post('id_task', TRUE);
        $aksi_submit = trim((string)$this->input->post('aksi_submit', TRUE)) ?: 'progres';
        $progres     = (int)$this->input->post('progres', TRUE);
        $catatan     = trim((string)$this->input->post('catatan', FALSE));
        $bukti_link  = trim((string)$this->input->post('bukti_link', FALSE));
        $tgl_akt     = trim((string)$this->input->post('tgl_aktivitas', TRUE)) ?: date('Y-m-d');

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_akt) || !strtotime($tgl_akt)) {
            $tgl_akt = date('Y-m-d');
        }

        $task = $this->db->get_where('task_beta', ['id_task' => $id_task, 'is_deleted' => 0])->row();
        if (!$task || $task->kategori_tugas !== 'project') {
            ajaxReturnDie('error', 'Tugas Project tidak ditemukan.', FALSE);
            return;
        }
        if (!$this->_isSameAccount($task->id_penerima, $myId) && !$this->_isHrdOrAdmin($myId)) {
            ajaxReturnDie('error', 'Hanya pelaksana tugas atau Admin/HRD yang dapat memperbarui progres project ini.', FALSE);
            return;
        }
        if ((int)$task->status_task === 5) {
            ajaxReturnDie('error', 'Project mandiri ini masih menunggu Verifikasi HR (apakah Project atau Tugas Rutin).', FALSE);
            return;
        }
        if ((int)$task->status_task === 4) {
            ajaxReturnDie('error', 'Project ini sudah selesai & dinilai.', FALSE);
            return;
        }

        $uploadRes = $this->_handleOptionalUpload('bukti_file');
        if (!$uploadRes['ok']) {
            ajaxReturnDie('error', 'Gagal upload file bukti: ' . $uploadRes['error'], FALSE);
            return;
        }

        $buktiCombined = $uploadRes['path'] ?: ($bukti_link !== '' ? $bukti_link : null);

        if ($aksi_submit === 'selesai') {
            if ($catatan === '') {
                ajaxReturnDie('error', 'Ringkasan hasil pengerjaan wajib diisi sebelum Submit Selesai!', FALSE);
                return;
            }
            if ((int)$task->status_task === 2) {
                ajaxReturnDie('error', 'Hasil pekerjaan sudah disubmit dan menunggu penilaian.', FALSE);
                return;
            }

            $nowStr = date('Y-m-d H:i:s');
            $this->db->where('id_task', $id_task)->update('task_beta', [
                'progres'         => 100,
                'status_task'     => 2,
                'catatan_selesai' => $catatan,
                'bukti_selesai'   => $buktiCombined,
                'tgl_submit'      => $nowStr
            ]);

            $this->db->insert('task_beta_log', [
                'id_task'          => $id_task,
                'id_pengguna'      => $myId,
                'tipe_log'         => 'submit_selesai',
                'tgl_aktivitas'    => $tgl_akt,
                'judul_update'     => 'Submit Selesai (Menunggu Penilaian)',
                'catatan'          => $catatan,
                'bukti_file'       => $uploadRes['path'],
                'bukti_link'       => $bukti_link !== '' ? $bukti_link : null,
                'progres_saat_itu' => 100
            ]);
            $idLog = (int)$this->db->insert_id();

            $syncRes = $this->_syncLogToLaporanMingguan(
                $task,
                $idLog,
                $tgl_akt,
                'submit_selesai',
                'Submit Selesai (Menunggu Penilaian)',
                $catatan,
                $uploadRes['path'],
                $bukti_link !== '' ? $bukti_link : null,
                100
            );

            $syncNote = !empty($syncRes['synced']) ? ' & otomatis masuk ke Laporan Mingguan.' : '.';
            ajaxReturnDie('success', 'Hasil Project berhasil disubmit dan menunggu review Pemberi Tugas/Atasan' . $syncNote, TRUE);
            return;
        }

        if ($progres < 0) $progres = 0;
        if ($progres > 100) $progres = 100;
        if ($progres === 0 && $catatan === '') {
            $progres = 10;
        }

        $this->db->where('id_task', $id_task)->update('task_beta', [
            'progres'     => $progres,
            'status_task' => 1
        ]);

        $judulProgres   = 'Update Progres (' . $progres . '%)';
        $catatanProgres = $catatan !== '' ? $catatan : 'Memperbarui progres pengerjaan menjadi ' . $progres . '%.';

        $this->db->insert('task_beta_log', [
            'id_task'          => $id_task,
            'id_pengguna'      => $myId,
            'tipe_log'         => 'update_progres',
            'tgl_aktivitas'    => $tgl_akt,
            'judul_update'     => $judulProgres,
            'catatan'          => $catatanProgres,
            'bukti_file'       => $uploadRes['path'],
            'bukti_link'       => $bukti_link !== '' ? $bukti_link : null,
            'progres_saat_itu' => $progres
        ]);
        $idLog = (int)$this->db->insert_id();

        $syncRes = $this->_syncLogToLaporanMingguan(
            $task,
            $idLog,
            $tgl_akt,
            'update_progres',
            $judulProgres,
            $catatanProgres,
            $uploadRes['path'],
            $bukti_link !== '' ? $bukti_link : null,
            $progres
        );

        $syncNote = !empty($syncRes['synced']) ? ' & otomatis masuk ke Laporan Mingguan.' : '.';
        ajaxReturnDie('success', 'Progres Project berhasil diperbarui (' . $progres . '%)' . $syncNote, TRUE);
    }

    /**
     * Atasan / Pemberi Tugas / Mengetahui: Review & Nilai Tugas Project (1-5 Bintang atau Minta Revisi)
     */
    public function review_project()
    {
        grantAccessFor('all');

        $myId             = (int)sessPenggunaId();
        $id_task          = (int)$this->input->post('id_task', TRUE);
        $keputusan        = trim((string)$this->input->post('keputusan', TRUE));
        $rating_pelaksana = (int)$this->input->post('rating_pelaksana', TRUE);
        $ulasan_atasan    = trim((string)$this->input->post('ulasan_atasan', FALSE));

        $task = $this->db->get_where('task_beta', ['id_task' => $id_task, 'is_deleted' => 0])->row();
        if (!$task || $task->kategori_tugas !== 'project') {
            ajaxReturnDie('error', 'Tugas Project tidak ditemukan.', FALSE);
            return;
        }

        $isPenerima   = $this->_isSameAccount($task->id_penerima, $myId);
        $isPemberi    = $this->_isSameAccount($task->id_pemberi, $myId);
        $isMandiri    = $this->_isSameAccount($task->id_pemberi, $task->id_penerima);
        $isMengetahui = (!empty($task->id_mengetahui) && $this->_isSameAccount($task->id_mengetahui, $myId));
        $isPenilaiLap = $this->_isPenilaiLaporanOf($myId, $task->id_penerima);
        $isAtasan     = $this->_isAtasanOf($myId, $task->id_penerima);
        $isHrdAdmin   = $this->_isHrdOrAdmin($myId);

        if ($isPenerima) {
            ajaxReturnDie('error', 'Pelaksana tidak diperbolehkan menilai tugasnya sendiri.', FALSE);
            return;
        }
        if ($isMandiri) {
            // Poin 2 HR: Tugas mandiri dinilai oleh penilai Laporan Mingguan karyawan tersebut
            if (!$isPenilaiLap && !$isMengetahui && !$isAtasan && !$isHrdAdmin) {
                ajaxReturnDie('error', 'Untuk Project mandiri, hanya Penilai Laporan Mingguan karyawan, Pihak Mengetahui, atau HRD/Admin yang dapat memberi penilaian.', FALSE);
                return;
            }
        } else {
            if (!$isPemberi && !$isMengetahui && !$isPenilaiLap && !$isAtasan && !$isHrdAdmin) {
                ajaxReturnDie('error', 'Hanya Pemberi Tugas, Pihak Mengetahui, Penilai Laporan, Atasan Langsung, atau HRD/Admin yang dapat mereview project ini.', FALSE);
                return;
            }
        }
        if ((int)$task->status_task === 5) {
            ajaxReturnDie('error', 'Project mandiri ini belum diverifikasi HR.', FALSE);
            return;
        }
        if ((int)$task->status_task === 4) {
            ajaxReturnDie('error', 'Project ini sudah selesai dinilai sebelumnya.', FALSE);
            return;
        }
        // Poin 5 HR: Penilaian muncul hanya setelah project selesai (disubmit selesai)
        if ((int)$task->status_task !== 2) {
            ajaxReturnDie('error', 'Penilaian baru dapat diberikan setelah pelaksana melakukan Submit Selesai pada project ini.', FALSE);
            return;
        }

        if ($keputusan === 'revisi') {
            $tgl_deadline_revisi = trim((string)$this->input->post('tgl_deadline_revisi', TRUE));
            $jam_deadline_revisi = trim((string)$this->input->post('jam_deadline_revisi', TRUE));
            if ($jam_deadline_revisi === '') {
                $jam_deadline_revisi = '17:00';
            }
            if ($ulasan_atasan === '') {
                ajaxReturnDie('error', 'Catatan revisi wajib diisi!', FALSE);
                return;
            }
            if ($tgl_deadline_revisi === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_deadline_revisi) || !strtotime($tgl_deadline_revisi)) {
                ajaxReturnDie('error', 'Harap tentukan tanggal batas waktu (deadline) revisi!', FALSE);
                return;
            }
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jam_deadline_revisi)) {
                ajaxReturnDie('error', 'Format jam batas waktu revisi tidak valid (contoh: 17:00).', FALSE);
                return;
            }
            if ($tgl_deadline_revisi < date('Y-m-d')) {
                ajaxReturnDie('error', 'Deadline revisi tidak boleh kurang dari tanggal hari ini (' . date('d-m-Y') . ')!', FALSE);
                return;
            }

            $oldDeadlineFmt = !empty($task->tgl_deadline) ? date('d-m-Y', strtotime($task->tgl_deadline)) : '-';
            $newDeadlineFmt = date('d-m-Y', strtotime($tgl_deadline_revisi)) . ' pukul ' . $jam_deadline_revisi . ' WIB';

            $this->db->where('id_task', $id_task)->update('task_beta', [
                'status_task'         => 3,
                'progres'             => 75,
                'ulasan_atasan'       => $ulasan_atasan,
                'tgl_deadline'        => $tgl_deadline_revisi,
                'jam_deadline_revisi' => $jam_deadline_revisi
            ]);
            $this->db->insert('task_beta_log', [
                'id_task'          => $id_task,
                'id_pengguna'      => $myId,
                'tipe_log'         => 'review_atasan',
                'tgl_aktivitas'    => date('Y-m-d'),
                'judul_update'     => 'Permintaan Revisi Project',
                'catatan'          => '[Deadline Revisi: ' . $newDeadlineFmt . ', sebelumnya: ' . $oldDeadlineFmt . '] ' . $ulasan_atasan,
                'progres_saat_itu' => 75
            ]);
            ajaxReturnDie('success', 'Permintaan revisi Project berhasil dikirim dengan batas deadline ' . $newDeadlineFmt . '.', TRUE);
            return;
        }

        if ($rating_pelaksana < 1 || $rating_pelaksana > 5) {
            ajaxReturnDie('error', 'Pilih Rating Bintang antara 1 sampai 5.', FALSE);
            return;
        }

        $ulasanFinal = $ulasan_atasan !== '' ? $ulasan_atasan : 'Pekerjaan selesai dengan baik.';
        $this->db->where('id_task', $id_task)->update('task_beta', [
            'status_task'      => 4,
            'progres'          => 100,
            'rating_pelaksana' => $rating_pelaksana,
            'ulasan_atasan'    => $ulasanFinal,
            'tgl_dinilai'      => date('Y-m-d H:i:s')
        ]);

        $this->db->insert('task_beta_log', [
            'id_task'          => $id_task,
            'id_pengguna'      => $myId,
            'tipe_log'         => 'review_atasan',
            'tgl_aktivitas'    => date('Y-m-d'),
            'judul_update'     => 'Penilaian Selesai (' . $rating_pelaksana . '/5 Bintang)',
            'catatan'          => $ulasanFinal,
            'progres_saat_itu' => 100
        ]);

        ajaxReturnDie('success', 'Penilaian Project (' . $rating_pelaksana . '/5 ★) berhasil disimpan!', TRUE);
    }

    /**
     * Penilaian Silang KPI: Penerima Tugas menilai kejelasan arahan Pemberi Tugas
     */
    public function nilai_pemberi()
    {
        grantAccessFor('all');

        $myId             = (int)sessPenggunaId();
        $id_task          = (int)$this->input->post('id_task', TRUE);
        $rating_pemberi   = (int)$this->input->post('rating_pemberi', TRUE);
        $ulasan_kejelasan = trim((string)$this->input->post('ulasan_kejelasan', FALSE));

        if ($rating_pemberi < 1 || $rating_pemberi > 5) {
            ajaxReturnDie('error', 'Pilih rating kejelasan arahan antara 1 sampai 5 bintang.', FALSE);
            return;
        }

        $task = $this->db->get_where('task_beta', ['id_task' => $id_task, 'is_deleted' => 0])->row();
        if (!$task) {
            ajaxReturnDie('error', 'Penugasan tidak ditemukan.', FALSE);
            return;
        }
        if (!$this->_isSameAccount($task->id_penerima, $myId)) {
            ajaxReturnDie('error', 'Hanya penerima tugas yang dapat menilai kejelasan arahan pemberi tugas.', FALSE);
            return;
        }
        if ($this->_isSameAccount($task->id_pemberi, $task->id_penerima)) {
            ajaxReturnDie('error', 'Penilaian silang tidak berlaku untuk tugas mandiri (penilaian tugas mandiri mengikuti penilai Laporan Mingguan).', FALSE);
            return;
        }

        // Jika Tugas Rutin, arahkan ke penilaian silang mingguan (butuh minimal 1 update di minggu ini)
        if ($task->kategori_tugas === 'rutin') {
            $weekStart = date('Y-m-d', strtotime('monday this week'));
            $weekEnd   = date('Y-m-d', strtotime('sunday this week'));
            $cntWeek   = (int)$this->db->query("
                SELECT COUNT(*) AS cnt FROM task_beta_log
                WHERE id_task = ? AND tipe_log = 'update_rutin' AND tgl_aktivitas BETWEEN ? AND ?
            ", [$id_task, $weekStart, $weekEnd])->row()->cnt;

            if ($cntWeek <= 0) {
                ajaxReturnDie('error', 'Penilaian silang Tugas Rutin minggu ini baru muncul setelah ada minimal 1 update aktivitas rutin di minggu berjalan.', FALSE);
                return;
            }

            $ulasanFinal = $ulasan_kejelasan !== '' ? $ulasan_kejelasan : 'Arahan tugas rutin dinilai ' . $rating_pemberi . '/5 bintang.';
            $this->_upsertRutinNilaiMingguan($id_task, $weekStart, $weekEnd, [
                'rating_pemberi'    => $rating_pemberi,
                'ulasan_pemberi'    => $ulasanFinal,
                'tgl_nilai_pemberi' => date('Y-m-d H:i:s')
            ]);
            // Simpan juga nilai terakhir di task_beta untuk ringkasan cepat
            $this->db->where('id_task', $id_task)->update('task_beta', [
                'rating_pemberi'    => $rating_pemberi,
                'ulasan_kejelasan'  => $ulasanFinal,
                'tgl_nilai_pemberi' => date('Y-m-d H:i:s')
            ]);
            $this->db->insert('task_beta_log', [
                'id_task'       => $id_task,
                'id_pengguna'   => $myId,
                'tipe_log'      => 'nilai_pemberi',
                'tgl_aktivitas' => date('Y-m-d'),
                'judul_update'  => 'Penilaian Silang Arahan Mingguan (' . $rating_pemberi . '/5 Bintang)',
                'catatan'       => $ulasanFinal
            ]);
            ajaxReturnDie('success', 'Penilaian silang mingguan kejelasan arahan pemberi tugas berhasil disimpan!', TRUE);
            return;
        }

        // Poin 5 HR: Untuk Tugas Project, penilaian silang baru muncul setelah Project selesai (disubmit / selesai dinilai)
        if (!in_array((int)$task->status_task, [2, 4], true)) {
            ajaxReturnDie('error', 'Penilaian silang untuk Project baru dapat diisi setelah Project disubmit selesai.', FALSE);
            return;
        }

        $ulasanFinal = $ulasan_kejelasan !== '' ? $ulasan_kejelasan : 'Arahan tugas dinilai ' . $rating_pemberi . '/5 bintang.';
        $this->db->where('id_task', $id_task)->update('task_beta', [
            'rating_pemberi'    => $rating_pemberi,
            'ulasan_kejelasan'  => $ulasanFinal,
            'tgl_nilai_pemberi' => date('Y-m-d H:i:s')
        ]);

        $this->db->insert('task_beta_log', [
            'id_task'       => $id_task,
            'id_pengguna'   => $myId,
            'tipe_log'      => 'nilai_pemberi',
            'tgl_aktivitas' => date('Y-m-d'),
            'judul_update'  => 'Penilaian Silang Kejelasan Arahan (' . $rating_pemberi . '/5 Bintang)',
            'catatan'       => $ulasanFinal
        ]);

        ajaxReturnDie('success', 'Penilaian kejelasan arahan pemberi tugas berhasil disimpan!', TRUE);
    }

    private function _upsertRutinNilaiMingguan($id_task, $weekStart, $weekEnd, $fields)
    {
        $exist = $this->db->get_where('task_beta_rutin_nilai', [
            'id_task'      => (int)$id_task,
            'minggu_mulai' => $weekStart
        ])->row();

        if ($exist) {
            $this->db->where('id_nilai', (int)$exist->id_nilai)->update('task_beta_rutin_nilai', $fields);
        } else {
            $insert = array_merge([
                'id_task'        => (int)$id_task,
                'minggu_mulai'   => $weekStart,
                'minggu_selesai' => $weekEnd
            ], $fields);
            $this->db->insert('task_beta_rutin_nilai', $insert);
        }
    }

    /**
     * Penilaian Mingguan Tugas Rutin oleh Pemberi Tugas (silang) atau Penilai Laporan Mingguan (mandiri)
     */
    public function nilai_rutin_pelaksana()
    {
        grantAccessFor('all');

        $myId             = (int)sessPenggunaId();
        $id_task          = (int)$this->input->post('id_task', TRUE);
        $rating_pelaksana = (int)$this->input->post('rating_pelaksana', TRUE);
        $ulasan           = trim((string)$this->input->post('ulasan_pelaksana', FALSE));

        if ($rating_pelaksana < 1 || $rating_pelaksana > 5) {
            ajaxReturnDie('error', 'Pilih rating bintang antara 1 sampai 5.', FALSE);
            return;
        }

        $task = $this->db->get_where('task_beta', ['id_task' => $id_task, 'is_deleted' => 0])->row();
        if (!$task || $task->kategori_tugas !== 'rutin') {
            ajaxReturnDie('error', 'Tugas Rutin tidak ditemukan.', FALSE);
            return;
        }
        if ((int)$task->status_task !== 1) {
            ajaxReturnDie('error', 'Tugas Rutin sedang diarsipkan.', FALSE);
            return;
        }

        $isPenerima   = $this->_isSameAccount($task->id_penerima, $myId);
        $isPemberi    = $this->_isSameAccount($task->id_pemberi, $myId);
        $isMandiri    = $this->_isSameAccount($task->id_pemberi, $task->id_penerima);
        $isPenilaiLap = $this->_isPenilaiLaporanOf($myId, $task->id_penerima);
        $isAtasan     = $this->_isAtasanOf($myId, $task->id_penerima);
        $isHrdAdmin   = $this->_isHrdOrAdmin($myId);

        if ($isPenerima) {
            ajaxReturnDie('error', 'Pelaksana tidak diperbolehkan menilai pekerjaan rutinnya sendiri.', FALSE);
            return;
        }
        if ($isMandiri) {
            if (!$isPenilaiLap && !$isAtasan && !$isHrdAdmin) {
                ajaxReturnDie('error', 'Untuk Tugas Rutin mandiri, penilaian mengikuti Penilai Laporan Mingguan karyawan atau HRD/Admin.', FALSE);
                return;
            }
        } else {
            if (!$isPemberi && !$isPenilaiLap && !$isAtasan && !$isHrdAdmin) {
                ajaxReturnDie('error', 'Hanya Pemberi Tugas, Penilai Laporan Mingguan, Atasan Langsung, atau HRD/Admin yang dapat menilai tugas rutin ini.', FALSE);
                return;
            }
        }

        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $weekEnd   = date('Y-m-d', strtotime('sunday this week'));
        $cntWeek   = (int)$this->db->query("
            SELECT COUNT(*) AS cnt FROM task_beta_log
            WHERE id_task = ? AND tipe_log = 'update_rutin' AND tgl_aktivitas BETWEEN ? AND ?
        ", [$id_task, $weekStart, $weekEnd])->row()->cnt;

        if ($cntWeek <= 0) {
            ajaxReturnDie('error', 'Penilaian mingguan baru muncul setelah pelaksana mengisi minimal 1 update rutin pada minggu ini.', FALSE);
            return;
        }

        $ulasanFinal = $ulasan !== '' ? $ulasan : 'Pelaksanaan tugas rutin minggu ini dinilai ' . $rating_pelaksana . '/5 bintang.';
        $this->_upsertRutinNilaiMingguan($id_task, $weekStart, $weekEnd, [
            'rating_pelaksana'     => $rating_pelaksana,
            'ulasan_pelaksana'     => $ulasanFinal,
            'dinilai_pelaksana_by' => $myId,
            'tgl_nilai_pelaksana'  => date('Y-m-d H:i:s')
        ]);

        $this->db->insert('task_beta_log', [
            'id_task'       => $id_task,
            'id_pengguna'   => $myId,
            'tipe_log'      => 'review_atasan',
            'tgl_aktivitas' => date('Y-m-d'),
            'judul_update'  => 'Penilaian Pelaksanaan Rutin Mingguan (' . $rating_pelaksana . '/5 Bintang)',
            'catatan'       => $ulasanFinal
        ]);

        ajaxReturnDie('success', 'Penilaian pelaksanaan Tugas Rutin minggu ini (' . $rating_pelaksana . '/5 ★) berhasil disimpan!', TRUE);
    }

    /**
     * Poin 9 HR: Verifikasi HR untuk Project yang dibuat sendiri (Setujui sebagai Project atau Alihkan ke Tugas Rutin)
     */
    public function verifikasi_hr_project()
    {
        grantAccessFor('all');

        $myId       = (int)sessPenggunaId();
        $id_task    = (int)$this->input->post('id_task', TRUE);
        $keputusan  = strtolower(trim((string)$this->input->post('keputusan', TRUE)));
        $catatan_hr = trim((string)$this->input->post('catatan_hr', FALSE));

        if (!$this->_isHrdOrAdmin($myId)) {
            ajaxReturnDie('error', 'Hanya HRD/Admin yang berwenang memverifikasi kategori Project mandiri.', FALSE);
            return;
        }
        if (!in_array($keputusan, ['project', 'rutin'], true)) {
            ajaxReturnDie('error', 'Pilih keputusan verifikasi HR: Setujui sebagai Project atau Alihkan ke Tugas Rutin.', FALSE);
            return;
        }

        $task = $this->db->get_where('task_beta', ['id_task' => $id_task, 'is_deleted' => 0])->row();
        if (!$task || (int)$task->status_task !== 5) {
            ajaxReturnDie('error', 'Project mandiri yang menunggu verifikasi HR tidak ditemukan.', FALSE);
            return;
        }

        $nowStr = date('Y-m-d H:i:s');
        if ($keputusan === 'project') {
            $noteFinal = $catatan_hr !== '' ? $catatan_hr : 'Diverifikasi HR: disetujui sebagai Tugas Project.';
            $this->db->where('id_task', $id_task)->update('task_beta', [
                'status_task'           => 0,
                'verifikasi_hr_status'  => 'approved_project',
                'verifikasi_hr_by'      => $myId,
                'verifikasi_hr_at'      => $nowStr,
                'verifikasi_hr_catatan' => $noteFinal
            ]);
            $this->db->insert('task_beta_log', [
                'id_task'          => $id_task,
                'id_pengguna'      => $myId,
                'tipe_log'         => 'verifikasi_hr',
                'tgl_aktivitas'    => date('Y-m-d'),
                'judul_update'     => 'Verifikasi HR: Disetujui sebagai Project',
                'catatan'          => $noteFinal,
                'progres_saat_itu' => 0
            ]);
            ajaxReturnDie('success', 'Project mandiri disetujui sebagai Tugas Project dan kini aktif dikerjakan.', TRUE);
            return;
        }

        // Alihkan ke Tugas Rutin
        $newKode   = preg_replace('/^PRJ\//', 'RTN/', (string)$task->kode_task);
        $noteFinal = $catatan_hr !== '' ? $catatan_hr : 'Diverifikasi HR: termasuk aktivitas rutin sehingga dialihkan ke menu Tugas Rutin.';
        $this->db->where('id_task', $id_task)->update('task_beta', [
            'kode_task'             => $newKode,
            'kategori_tugas'        => 'rutin',
            'jenis_project'         => null,
            'prioritas'             => null,
            'tgl_deadline'          => null,
            'id_mengetahui'         => null,
            'status_task'           => 1,
            'verifikasi_hr_status'  => 'converted_rutin',
            'verifikasi_hr_by'      => $myId,
            'verifikasi_hr_at'      => $nowStr,
            'verifikasi_hr_catatan' => $noteFinal
        ]);
        $this->db->insert('task_beta_log', [
            'id_task'          => $id_task,
            'id_pengguna'      => $myId,
            'tipe_log'         => 'verifikasi_hr',
            'tgl_aktivitas'    => date('Y-m-d'),
            'judul_update'     => 'Verifikasi HR: Dialihkan ke Tugas Rutin (' . $newKode . ')',
            'catatan'          => $noteFinal,
            'progres_saat_itu' => null
        ]);
        ajaxReturnDie('success', 'Pengajuan berhasil dialihkan oleh HR menjadi Tugas Rutin (' . $newKode . ').', TRUE);
    }

    /**
     * Detail Task & Riwayat Log/Bukti via AJAX
     */
    public function get_detail()
    {
        grantAccessFor('all');

        $myId    = (int)sessPenggunaId();
        $id_task = (int)$this->input->post('id_task', TRUE);

        $task = $this->db->select('
                t.*,
                p_beri.nama AS nama_pemberi,
                p_beri.jabatan AS jabatan_pemberi,
                p_terima.nama AS nama_penerima,
                p_terima.jabatan AS jabatan_penerima,
                d_terima.nama AS divisi_penerima,
                p_tahu.nama AS nama_mengetahui,
                p_hr.nama AS nama_verifikasi_hr
            ')
            ->from('task_beta t')
            ->join('pengguna p_beri', 'p_beri.pengguna_id = t.id_pemberi', 'left')
            ->join('pengguna p_terima', 'p_terima.pengguna_id = t.id_penerima', 'left')
            ->join('divisi d_terima', 'd_terima.id_divisi = p_terima.id_divisi', 'left')
            ->join('pengguna p_tahu', 'p_tahu.pengguna_id = t.id_mengetahui', 'left')
            ->join('pengguna p_hr', 'p_hr.pengguna_id = t.verifikasi_hr_by', 'left')
            ->where('t.id_task', $id_task)
            ->where('t.is_deleted', 0)
            ->get()
            ->row();

        if (!$task) {
            ajaxReturnDie('error', 'Data tugas tidak ditemukan.', FALSE);
            return;
        }

        $weekStart  = date('Y-m-d', strtotime('monday this week'));
        $weekEnd    = date('Y-m-d', strtotime('sunday this week'));
        $penilaiMap = $this->_getPenilaiLaporanMap();

        $task->tgl_mulai_fmt         = !empty($task->tgl_mulai) ? date('d-m-Y', strtotime($task->tgl_mulai)) : '-';
        $jamRevBetaFmt               = !empty($task->jam_deadline_revisi) ? (' (' . $task->jam_deadline_revisi . ' WIB)') : '';
        $task->tgl_deadline_fmt      = !empty($task->tgl_deadline) ? (date('d-m-Y', strtotime($task->tgl_deadline)) . $jamRevBetaFmt) : '-';
        $task->tgl_nilai_pemberi_fmt = !empty($task->tgl_nilai_pemberi) ? date('d-m-Y H:i', strtotime($task->tgl_nilai_pemberi)) : '';
        $task->tgl_dinilai_fmt       = !empty($task->tgl_dinilai) ? date('d-m-Y H:i', strtotime($task->tgl_dinilai)) : '';
        $task->verifikasi_hr_at_fmt  = !empty($task->verifikasi_hr_at) ? date('d-m-Y H:i', strtotime($task->verifikasi_hr_at)) : '';
        $task->is_mandiri            = $this->_isSameAccount($task->id_pemberi, $task->id_penerima);
        $this->load->model('md_jobdesc');
        $task->sop_links             = $this->md_jobdesc->resolveSopLinksForTask(
            $task->id_penerima,
            isset($task->id_sasaran_mutu) ? $task->id_sasaran_mutu : '',
            isset($task->nama_jobdesk) ? $task->nama_jobdesk : ''
        );
        $task->sop_links_pemberi     = (!$task->is_mandiri && !empty($task->nama_jobdesk_pemberi))
            ? $this->md_jobdesc->resolveSopLinksForTask(
                $task->id_pemberi,
                isset($task->id_jobdesk_pemberi) ? $task->id_jobdesk_pemberi : '',
                $task->nama_jobdesk_pemberi
            )
            : [];
        $task->penilai_laporan_nama  = isset($penilaiMap[(int)$task->id_penerima]['nama']) ? $penilaiMap[(int)$task->id_penerima]['nama'] : '';
        $task->is_overdue            = ($task->kategori_tugas === 'project' && !empty($task->tgl_deadline) && !in_array((int)$task->status_task, [4, 5], true) && date('Y-m-d') > $task->tgl_deadline);
        $task->bukti_selesai_url     = '';
        if (!empty($task->bukti_selesai)) {
            $task->bukti_selesai_url = preg_match('/^https?:\/\//i', $task->bukti_selesai) ? $task->bukti_selesai : base_url($task->bukti_selesai);
        }

        $logs = $this->db->select('l.*, p.nama AS nama_pengguna, p.jabatan')
            ->from('task_beta_log l')
            ->join('pengguna p', 'p.pengguna_id = l.id_pengguna', 'left')
            ->where('l.id_task', $id_task)
            ->order_by('l.tgl_aktivitas', 'DESC')
            ->order_by('l.id_log', 'DESC')
            ->get()
            ->result();

        $updateMingguIni = 0;
        foreach ($logs as $lg) {
            $lg->tgl_aktivitas_fmt = !empty($lg->tgl_aktivitas) ? date('d-m-Y', strtotime($lg->tgl_aktivitas)) : '-';
            $lg->created_at_fmt    = !empty($lg->created_at) ? date('d-m-Y H:i', strtotime($lg->created_at)) : '-';
            $lg->bukti_file_url    = !empty($lg->bukti_file) ? base_url($lg->bukti_file) : '';
            if ($lg->tipe_log === 'update_rutin' && $lg->tgl_aktivitas >= $weekStart && $lg->tgl_aktivitas <= $weekEnd) {
                $updateMingguIni++;
            }
        }
        $task->update_minggu_ini = $updateMingguIni;

        $rutinNilaiMinggu = null;
        if ($task->kategori_tugas === 'rutin') {
            $rutinNilaiMinggu = $this->db->select('rn.*, p.nama AS nama_penilai_pelaksana')
                ->from('task_beta_rutin_nilai rn')
                ->join('pengguna p', 'p.pengguna_id = rn.dinilai_pelaksana_by', 'left')
                ->where('rn.id_task', $id_task)
                ->where('rn.minggu_mulai', $weekStart)
                ->get()
                ->row();
        }
        $task->rutin_nilai_minggu = $rutinNilaiMinggu;

        $isPenerima   = $this->_isSameAccount($task->id_penerima, $myId);
        $isPemberi    = $this->_isSameAccount($task->id_pemberi, $myId);
        $isMandiri    = $task->is_mandiri;
        $isMengetahui = (!empty($task->id_mengetahui) && $this->_isSameAccount($task->id_mengetahui, $myId));
        $isPenilaiLap = $this->_isPenilaiLaporanOf($myId, $task->id_penerima, $penilaiMap);
        $isAtasan     = $this->_isAtasanOf($myId, $task->id_penerima);
        $isHrdAdmin   = $this->_isHrdOrAdmin($myId);
        $stInt        = (int)$task->status_task;

        $canVerifyHr = ($task->kategori_tugas === 'project' && $stInt === 5 && $isHrdAdmin);
        $canUpdate   = ($isPenerima || $isHrdAdmin) && $stInt !== 5;

        // Poin 2 & 5 HR: Review project baru muncul saat Project selesai disubmit (status 2); mandiri mengikuti penilai Laporan Mingguan
        $canReviewProj = false;
        if ($task->kategori_tugas === 'project' && $stInt === 2 && !$isPenerima) {
            $canReviewProj = $isMandiri
                ? ($isPenilaiLap || $isMengetahui || $isAtasan || $isHrdAdmin)
                : ($isPemberi || $isMengetahui || $isPenilaiLap || $isAtasan || $isHrdAdmin);
        }

        // Poin 1, 3, 5 HR: Penilaian silang Penerima -> Pemberi (Project: saat selesai 2/4; Rutin: saat ada >= 1 update minggu ini)
        $canRatePemberi = false;
        if ($isPenerima && !$isMandiri) {
            if ($task->kategori_tugas === 'project') {
                $canRatePemberi = in_array($stInt, [2, 4], true);
            } else {
                $canRatePemberi = ($stInt === 1 && $updateMingguIni > 0);
            }
        }

        // Penilaian mingguan Rutin (Pemberi/Penilai Laporan -> Pelaksana) saat ada >= 1 update minggu ini
        $canRateRutinPelaksana = false;
        if ($task->kategori_tugas === 'rutin' && $stInt === 1 && $updateMingguIni > 0 && !$isPenerima) {
            $canRateRutinPelaksana = $isMandiri
                ? ($isPenilaiLap || $isAtasan || $isHrdAdmin)
                : ($isPemberi || $isPenilaiLap || $isAtasan || $isHrdAdmin);
        }

        $canDelete  = ($isPemberi || $isHrdAdmin);
        $canArchive = ($task->kategori_tugas === 'rutin' && ($isPenerima || $isPemberi || $isHrdAdmin));

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'      => 'success',
            'task'        => $task,
            'logs'        => $logs,
            'week_label'  => date('d/m', strtotime($weekStart)) . ' – ' . date('d/m/Y', strtotime($weekEnd)),
            'permissions' => [
                'is_penerima'              => $isPenerima,
                'is_pemberi'               => $isPemberi,
                'can_verify_hr'            => $canVerifyHr,
                'can_update'               => $canUpdate,
                'can_review_project'       => $canReviewProj,
                'can_rate_pemberi'         => $canRatePemberi,
                'can_rate_rutin_pelaksana' => $canRateRutinPelaksana,
                'can_delete'               => $canDelete,
                'can_archive'              => $canArchive
            ]
        ]);
        exit;
    }

    /**
     * Tarik Simulasi Export Laporan Mingguan Otomatis per Karyawan & Jobdesk
     * Poin 4, 6, 7 HR: Rutin & Project otomatis ter-export ke Laporan Mingguan Penerima (Jobdesc Penerima)
     * DAN Pemberi Tugas (Jobdesc Pemberi) sekaligus.
     */
    public function get_rekap()
    {
        grantAccessFor('all');

        $id_pengguna = trim((string)($this->input->get_post('id_pengguna', TRUE) ?: 'all'));
        $tgl_mulai   = trim((string)($this->input->get_post('tgl_mulai', TRUE) ?: date('Y-m-d', strtotime('monday this week'))));
        $tgl_selesai = trim((string)($this->input->get_post('tgl_selesai', TRUE) ?: date('Y-m-d', strtotime('sunday this week'))));
        $kategori    = strtolower(trim((string)($this->input->get_post('kategori', TRUE) ?: 'all')));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_mulai)) {
            $tgl_mulai = date('Y-m-d', strtotime('monday this week'));
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_selesai)) {
            $tgl_selesai = date('Y-m-d', strtotime('sunday this week'));
        }

        $filterUid = ($id_pengguna !== 'all' && is_numeric($id_pengguna) && (int)$id_pengguna > 0) ? (int)$id_pengguna : 0;

        $this->db->select('
                l.*,
                t.kode_task,
                t.kategori_tugas,
                t.judul AS judul_task,
                t.nama_proyek,
                t.nama_jobdesk,
                t.id_sasaran_mutu,
                t.id_jobdesk_pemberi,
                t.nama_jobdesk_pemberi,
                t.id_pemberi,
                t.id_penerima,
                p.nama AS nama_penerima,
                d.nama AS divisi_penerima,
                pb.nama AS nama_pemberi,
                db.nama AS divisi_pemberi
            ')
            ->from('task_beta_log l')
            ->join('task_beta t', 't.id_task = l.id_task', 'inner')
            ->join('pengguna p', 'p.pengguna_id = t.id_penerima', 'left')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->join('pengguna pb', 'pb.pengguna_id = t.id_pemberi', 'left')
            ->join('divisi db', 'db.id_divisi = pb.id_divisi', 'left')
            ->where('t.is_deleted', 0)
            ->where('t.status_task !=', 5)
            ->where_in('l.tipe_log', ['update_rutin', 'update_progres', 'submit_selesai'])
            ->where('l.tgl_aktivitas >=', $tgl_mulai)
            ->where('l.tgl_aktivitas <=', $tgl_selesai);

        if ($filterUid > 0) {
            $this->db->group_start()
                ->where('t.id_penerima', $filterUid)
                ->or_where('t.id_pemberi', $filterUid)
                ->group_end();
        }
        if (in_array($kategori, ['rutin', 'project'], true)) {
            $this->db->where('t.kategori_tugas', $kategori);
        }

        $rows = $this->db->order_by('l.tgl_aktivitas', 'DESC')
            ->order_by('l.id_log', 'DESC')
            ->get()
            ->result();

        $groupsMap        = [];
        $totalAktivitas   = 0;
        $totalRutin       = 0;
        $totalProject     = 0;
        $totalBukti       = 0;
        $totalExportBeri  = 0;

        $pushEntry = function ($jobLabel, $smId, $peran, $namaPemilik, $divisiPemilik, $mitraLabel, $r) use (&$groupsMap, &$totalAktivitas, &$totalRutin, &$totalProject, &$totalBukti, &$totalExportBeri) {
            $jobClean = trim((string)$jobLabel) !== '' ? trim((string)$jobLabel) : 'Tugas & Tanggung Jawab Operasional';
            if (!isset($groupsMap[$jobClean])) {
                $groupsMap[$jobClean] = [
                    'nama_jobdesk'    => $jobClean,
                    'id_sasaran_mutu' => $smId ?: 'SM_CUSTOM_TASK',
                    'items'           => []
                ];
            }

            $totalAktivitas++;
            if ($r->kategori_tugas === 'rutin') {
                $totalRutin++;
            } else {
                $totalProject++;
            }
            if ($peran === 'Pemberi Tugas') {
                $totalExportBeri++;
            }

            $fileUrl = !empty($r->bukti_file) ? base_url($r->bukti_file) : '';
            $linkUrl = !empty($r->bukti_link) ? $r->bukti_link : '';
            if ($fileUrl !== '' || $linkUrl !== '') {
                $totalBukti++;
            }

            $groupsMap[$jobClean]['items'][] = [
                'id_log'            => (int)$r->id_log,
                'id_task'           => (int)$r->id_task,
                'kode_task'         => $r->kode_task,
                'kategori_tugas'    => $r->kategori_tugas,
                'peran_export'      => $peran,
                'mitra_label'       => $mitraLabel,
                'judul_task'        => $r->judul_task,
                'nama_proyek'       => $r->nama_proyek,
                'nama_karyawan'     => $namaPemilik ?: '-',
                'divisi_karyawan'   => $divisiPemilik ?: '-',
                'tgl_aktivitas'     => $r->tgl_aktivitas,
                'tgl_aktivitas_fmt' => date('d-m-Y', strtotime($r->tgl_aktivitas)),
                'tipe_log'          => $r->tipe_log,
                'judul_update'      => $r->judul_update,
                'catatan'           => $r->catatan,
                'bukti_file_url'    => $fileUrl,
                'bukti_link'        => $linkUrl,
                'progres_saat_itu'  => $r->progres_saat_itu !== null ? (int)$r->progres_saat_itu : null
            ];
        };

        foreach ($rows as $r) {
            $pid = (int)$r->id_penerima;
            $gid = (int)$r->id_pemberi;
            $isDelegasi = ($gid !== $pid);

            // 1. Export ke Laporan Mingguan Penerima (Jobdesc Penerima)
            if ($filterUid === 0 || $pid === $filterUid) {
                $mitra = $isDelegasi ? ('Dari: ' . ($r->nama_pemberi ?: '-')) : 'Mandiri';
                $pushEntry($r->nama_jobdesk, $r->id_sasaran_mutu, 'Pelaksana', $r->nama_penerima, $r->divisi_penerima, $mitra, $r);
            }

            // 2. Poin 6 & 7 HR: Untuk tugas delegasi (Project maupun Rutin dengan Jobdesc Pemberi), export juga ke Laporan Mingguan Pemberi
            if ($isDelegasi && ($filterUid === 0 || $gid === $filterUid)) {
                $jobPemberi = trim((string)$r->nama_jobdesk_pemberi) !== '' ? $r->nama_jobdesk_pemberi : $r->nama_jobdesk;
                $smPemberi  = !empty($r->id_jobdesk_pemberi) ? $r->id_jobdesk_pemberi : $r->id_sasaran_mutu;
                $pushEntry($jobPemberi, $smPemberi, 'Pemberi Tugas', $r->nama_pemberi, $r->divisi_pemberi, 'Ke: ' . ($r->nama_penerima ?: '-'), $r);
            }
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'success',
            'summary' => [
                'total_aktivitas'    => $totalAktivitas,
                'total_rutin'        => $totalRutin,
                'total_project'      => $totalProject,
                'total_bukti'        => $totalBukti,
                'total_export_beri'  => $totalExportBeri,
                'total_jobdesk'      => count($groupsMap),
                'tgl_mulai_fmt'      => date('d-m-Y', strtotime($tgl_mulai)),
                'tgl_selesai_fmt'    => date('d-m-Y', strtotime($tgl_selesai))
            ],
            'groups'  => array_values($groupsMap)
        ]);
        exit;
    }

    /**
     * Arsipkan / Aktifkan kembali Tugas Rutin
     */
    public function toggle_archive_rutin()
    {
        grantAccessFor('all');

        $myId    = (int)sessPenggunaId();
        $id_task = (int)$this->input->post('id_task', TRUE);
        $task    = $this->db->get_where('task_beta', ['id_task' => $id_task, 'is_deleted' => 0])->row();

        if (!$task || $task->kategori_tugas !== 'rutin') {
            ajaxReturnDie('error', 'Tugas Rutin tidak ditemukan.', FALSE);
            return;
        }
        if ((int)$task->id_penerima !== $myId && (int)$task->id_pemberi !== $myId && !$this->_isHrdOrAdmin($myId)) {
            ajaxReturnDie('error', 'Anda tidak memiliki akses untuk mengubah status arsip tugas ini.', FALSE);
            return;
        }

        $newStatus = ((int)$task->status_task === 1) ? 9 : 1;
        $this->db->where('id_task', $id_task)->update('task_beta', ['status_task' => $newStatus]);

        $msg = ($newStatus === 9) ? 'Tugas Rutin berhasil diarsipkan.' : 'Tugas Rutin diaktifkan kembali.';
        ajaxReturnDie('success', $msg, TRUE);
    }

    /**
     * Hapus data uji coba (soft delete)
     */
    public function delete()
    {
        grantAccessFor('all');

        $myId    = (int)sessPenggunaId();
        $id_task = (int)$this->input->post('id_task', TRUE);
        $task    = $this->db->get_where('task_beta', ['id_task' => $id_task, 'is_deleted' => 0])->row();

        if (!$task) {
            ajaxReturnDie('error', 'Tugas tidak ditemukan.', FALSE);
            return;
        }
        if ((int)$task->id_pemberi !== $myId && !$this->_isHrdOrAdmin($myId)) {
            ajaxReturnDie('error', 'Hanya pembuat tugas atau HRD/Admin yang dapat menghapus tugas uji coba ini.', FALSE);
            return;
        }

        $this->db->where('id_task', $id_task)->update('task_beta', ['is_deleted' => 1]);

        // Soft-delete baris hasil auto-sync di tabel laporan agar tidak tersisa data yatim
        $logIds = [];
        $logRows = $this->db->select('id_log')->from('task_beta_log')->where('id_task', $id_task)->get()->result();
        foreach ($logRows as $lr) {
            $logIds[] = (int)$lr->id_log;
        }
        if (!empty($logIds)) {
            $this->db->where_in('id_task_beta_log', $logIds)->update('laporan', ['status' => 3]);
        }

        ajaxReturnDie('success', 'Data penugasan berhasil dihapus.', TRUE);
    }
}
