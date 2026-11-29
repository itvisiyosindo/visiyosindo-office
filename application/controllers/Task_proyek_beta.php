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

        @$this->db->query($sql1);
        @$this->db->query($sql2);
        $this->db->db_debug = $prevDebug;
    }

    private function _isHrdOrAdmin($myId)
    {
        $gaId = defined('GA_USER_ID') ? (int)GA_USER_ID : 771;
        if (isAdmin() || isHrd() || isEksekutif() || isGa() || in_array((int)$myId, [1, 23, 33, 54, 55, 56, 58, 69, 744, 771, $gaId], true)) {
            return true;
        }
        $sessUser = strtolower((string)$this->session->userdata("username"));
        $sessNama = strtolower((string)sessNama());
        if (strpos($sessUser, "dian") !== false || strpos($sessNama, "dian") !== false || strpos($sessUser, "hrd") !== false) {
            return true;
        }
        if ($myId > 0) {
            $userRow = $this->db->select("username, nama, jabatan")->from("pengguna")->where("pengguna_id", (int)$myId)->get()->row();
            if ($userRow) {
                $uName = strtolower((string)$userRow->username);
                $nName = strtolower((string)$userRow->nama);
                $jName = strtolower((string)$userRow->jabatan);
                if (strpos($uName, "dian") !== false || strpos($nName, "dian") !== false || strpos($jName, "hrd") !== false || strpos($jName, "personalia") !== false) {
                    return true;
                }
            }
        }
        return false;
    }

    private function _isAtasanOf($myId, $targetUserId)
    {
        if ((int)$myId <= 0 || (int)$targetUserId <= 0) {
            return false;
        }
        $gaIds = array_unique([58, 771, (int)(defined('GA_USER_ID') ? GA_USER_ID : 771)]);
        $row = $this->db->select('id_atasan')->from('pengguna')->where('pengguna_id', (int)$targetUserId)->get()->row();
        if ($row && !empty($row->id_atasan)) {
            if ((int)$row->id_atasan === (int)$myId || (in_array((int)$row->id_atasan, $gaIds, true) && in_array((int)$myId, $gaIds, true))) {
                return true;
            }
        }
        return false;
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
                p_tahu.nama AS nama_mengetahui
            ")
            ->from('task_beta t')
            ->join('pengguna p_beri', 'p_beri.pengguna_id = t.id_pemberi', 'left')
            ->join('pengguna p_terima', 'p_terima.pengguna_id = t.id_penerima', 'left')
            ->join('divisi d_terima', 'd_terima.id_divisi = p_terima.id_divisi', 'left')
            ->join('pengguna p_tahu', 'p_tahu.pengguna_id = t.id_mengetahui', 'left')
            ->where('t.is_deleted', 0)
            ->order_by('t.updated_at', 'DESC')
            ->order_by('t.id_task', 'DESC')
            ->get()
            ->result();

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

        $rutin_list   = [];
        $project_list = [];

        $rutin_aktif_saya         = 0;
        $update_rutin_minggu_saya = 0;
        $project_aktif_saya       = 0;
        $project_selesai_saya     = 0;
        $rating_pemberi_sum_saya  = 0;
        $rating_pemberi_cnt_saya  = 0;

        foreach ($allTasks as $t) {
            $agg = isset($logAggMap[(int)$t->id_task]) ? $logAggMap[(int)$t->id_task] : null;
            $t->total_update      = $agg ? (int)$agg->total_update : 0;
            $t->update_minggu_ini = $agg ? (int)$agg->update_minggu_ini : 0;
            $t->last_update_at    = $agg ? $agg->last_update_at : null;

            $isPenerima = ((int)$t->id_penerima === $myId);
            $isPemberi  = ((int)$t->id_pemberi === $myId);

            if ($isPemberi && !$isPenerima && !empty($t->rating_pemberi)) {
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
                if ($isPenerima) {
                    if ((int)$t->status_task === 4) {
                        $project_selesai_saya++;
                    } else {
                        $project_aktif_saya++;
                    }
                }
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
                if (!empty($t->rating_pemberi)) {
                    $kpiMap[$gid]['rating_pemberi_sum'] += (int)$t->rating_pemberi;
                    $kpiMap[$gid]['cnt_rating_pemberi']++;
                }
            }
        }

        // Hitung total update rutin per pengguna pelaksana
        $rutinLogUsers = $this->db->query("
            SELECT l.id_pengguna, p.nama, p.jabatan, d.nama AS nama_divisi, COUNT(*) AS cnt
            FROM task_beta_log l
            INNER JOIN task_beta t ON t.id_task = l.id_task AND t.is_deleted = 0
            LEFT JOIN pengguna p ON p.pengguna_id = l.id_pengguna
            LEFT JOIN divisi d ON d.id_divisi = p.id_divisi
            WHERE l.tipe_log = 'update_rutin'
            GROUP BY l.id_pengguna
        ")->result();

        foreach ($rutinLogUsers as $rlu) {
            $ensureUserBucket($rlu->id_pengguna, $rlu->nama, $rlu->jabatan, $rlu->nama_divisi);
            if (isset($kpiMap[(int)$rlu->id_pengguna])) {
                $kpiMap[(int)$rlu->id_pengguna]['rutin_updates'] += (int)$rlu->cnt;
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
            // Pelaksana: rata-rata bintang project * 10 (maks 50) + bonus konsistensi rutin (maks 20, 2 poin per update)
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

        $page_data['switch']          = 'kepegawaian';
        $page_data['page_name']       = 'task_proyek/v_task_proyek_beta';
        $page_data['page_title']      = 'Penugasan & Aktivitas Rutin (Beta)';
        $page_data['page_desc']       = 'Sandbox Uji Coba Rutin vs Project, Rekap Otomatis, & Penilaian Silang';
        $page_data['me']              = $me;
        $page_data['myId']            = $myId;
        $page_data['isHrdAdmin']      = $isHrdAdmin;
        $page_data['list_karyawan']   = $list_karyawan;
        $page_data['rutin_list']      = $rutin_list;
        $page_data['project_list']    = $project_list;
        $page_data['kpi_silang_rows'] = $kpi_silang_rows;
        $page_data['weekStart']       = $weekStart;
        $page_data['weekEnd']         = $weekEnd;
        $page_data['kpi']             = [
            'rutin_aktif_saya'           => $rutin_aktif_saya,
            'update_rutin_minggu_saya'   => $update_rutin_minggu_saya,
            'project_aktif_saya'         => $project_aktif_saya,
            'project_selesai_saya'       => $project_selesai_saya,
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
                SELECT DISTINCT jd.id AS id_pod, jd.id_jobdesc, jd.deskripsi, jd.point, jd.nilai, jd.id_urut
                FROM jobdesc_detail jd
                WHERE jd.id_jobdesc IN ({$inIds})
                  AND jd.status = 1
                  AND (jd.tgl_selesai IS NULL OR jd.tgl_selesai = '0000-00-00' OR jd.tgl_selesai = '2099-12-31' OR jd.tgl_selesai >= '{$today}')
                  AND (jd.tgl_mulai IS NULL OR jd.tgl_mulai = '0000-00-00' OR jd.tgl_mulai <= '{$today}')
                  AND jd.deskripsi IS NOT NULL
                  AND TRIM(jd.deskripsi) != ''
                ORDER BY jd.point ASC, jd.id_urut ASC, jd.id ASC
            ")->result();
        }

        if (empty($laporanJobs)) {
            $laporanJobs = $this->db->query("
                SELECT DISTINCT jd.id AS id_pod, jd.id_jobdesc, jd.deskripsi, jd.point, jd.nilai, jd.id_urut
                FROM jobdesc_detail jd
                LEFT JOIN jobdesc j ON j.id = jd.id_jobdesc
                WHERE (jd.idPengguna = {$id_pengguna} OR j.id_pengguna = {$id_pengguna})
                  AND jd.status = 1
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
                    SELECT DISTINCT jd.id AS id_pod, jd.id_jobdesc, jd.deskripsi, jd.point, jd.nilai, jd.id_urut
                    FROM jobdesc_detail jd
                    WHERE jd.id_jobdesc = {$latestHeader->id}
                      AND jd.status = 1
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
                    'sasaran_mutu'  => 'Tercapainya target ' . $cleanJob . ' dengan baik'
                ];
            }
        }

        $resolvedPos = '';
        if (empty($jobdesks)) {
            try {
                $this->load->model('md_audit_system');
                $master      = $this->md_audit_system->getMasterTemplate();
                $resolvedPos = $this->md_audit_system->resolveUserPosition($rawJabatan, $rawDivisi);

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

        $myId            = (int)sessPenggunaId();
        $kategori        = strtolower(trim((string)$this->input->post('kategori_tugas', TRUE)));
        $judul           = trim((string)$this->input->post('judul', FALSE));
        $nama_proyek     = trim((string)$this->input->post('nama_proyek', FALSE));
        $id_sasaran_mutu = trim((string)$this->input->post('id_sasaran_mutu', TRUE));
        $nama_jobdesk    = trim((string)$this->input->post('nama_jobdesk', TRUE));
        $deskripsi       = trim((string)$this->input->post('deskripsi', FALSE));
        $tgl_mulai       = trim((string)$this->input->post('tgl_mulai', TRUE)) ?: date('Y-m-d');
        $lampiran_atasan = trim((string)$this->input->post('lampiran_atasan', FALSE));
        $penerima_raw    = $this->input->post('id_penerima', TRUE);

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
            $status_task   = 1; // Aktif berkelanjutan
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
            $status_task   = 0; // Baru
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

        $createdCount = 0;
        foreach ($penerima_list as $id_penerima) {
            $lastRow   = $this->db->select('id_task')->from('task_beta')->order_by('id_task', 'DESC')->limit(1)->get()->row();
            $nextNum   = ($lastRow ? (int)$lastRow->id_task : 0) + 1;
            $kode_task = sprintf('%s/%s/%s/%03d', $kodePrefix, date('Y'), date('m'), $nextNum);

            $dataInsert = [
                'kode_task'       => $kode_task,
                'kategori_tugas'  => $kategori,
                'judul'           => $judul,
                'nama_proyek'     => $nama_proyek !== '' ? $nama_proyek : ($kategori === 'rutin' ? 'Aktivitas Rutin' : 'Umum'),
                'id_sasaran_mutu' => $id_sasaran_mutu,
                'nama_jobdesk'    => $nama_jobdesk,
                'jenis_project'   => $jenis_project,
                'prioritas'       => $prioritas,
                'deskripsi'       => $deskripsi,
                'id_pemberi'      => $myId,
                'id_penerima'     => $id_penerima,
                'id_mengetahui'   => $id_mengetahui,
                'tgl_mulai'       => $tgl_mulai,
                'tgl_deadline'    => $tgl_deadline,
                'lampiran_atasan' => $lampiran_atasan,
                'progres'         => 0,
                'status_task'     => $status_task
            ];

            if ($this->db->insert('task_beta', $dataInsert)) {
                $id_task = $this->db->insert_id();
                $createdCount++;

                $ketLog = ($kategori === 'rutin')
                    ? 'Membuat Tugas Rutin berkelanjutan "' . $judul . '" (Jobdesk: ' . $nama_jobdesk . ') oleh ' . $namaPembuat . '.'
                    : 'Membuat Tugas Project "' . $judul . '" (' . $jenis_project . ', Prioritas: ' . $prioritas . ', Deadline: ' . date('d-m-Y', strtotime($tgl_deadline)) . ') oleh ' . $namaPembuat . '.';

                $this->db->insert('task_beta_log', [
                    'id_task'          => $id_task,
                    'id_pengguna'      => $myId,
                    'tipe_log'         => 'buat_task',
                    'tgl_aktivitas'    => date('Y-m-d'),
                    'judul_update'     => ($kategori === 'rutin') ? 'Inisiasi Tugas Rutin' : 'Inisiasi Tugas Project',
                    'catatan'          => $ketLog,
                    'bukti_link'       => $lampiran_atasan !== '' ? $lampiran_atasan : null,
                    'progres_saat_itu' => 0
                ]);
            }
        }

        if ($createdCount > 0) {
            $labelKat = ($kategori === 'rutin') ? 'Tugas Rutin' : 'Tugas Project';
            ajaxReturnDie('success', $createdCount . ' ' . $labelKat . ' (Beta) berhasil dibuat tanpa notifikasi WA live.', TRUE);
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
        if ((int)$task->id_penerima !== $myId && !$this->_isHrdOrAdmin($myId)) {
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

        $this->db->where('id_task', $id_task)->update('task_beta', [
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        ajaxReturnDie('success', 'Update aktivitas rutin & bukti berhasil disimpan!', TRUE);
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
        if ((int)$task->id_penerima !== $myId && !$this->_isHrdOrAdmin($myId)) {
            ajaxReturnDie('error', 'Hanya pelaksana tugas atau Admin/HRD yang dapat memperbarui progres project ini.', FALSE);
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

            ajaxReturnDie('success', 'Hasil Project berhasil disubmit dan menunggu review Pemberi Tugas/Atasan.', TRUE);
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

        $this->db->insert('task_beta_log', [
            'id_task'          => $id_task,
            'id_pengguna'      => $myId,
            'tipe_log'         => 'update_progres',
            'tgl_aktivitas'    => $tgl_akt,
            'judul_update'     => 'Update Progres (' . $progres . '%)',
            'catatan'          => $catatan !== '' ? $catatan : 'Memperbarui progres pengerjaan menjadi ' . $progres . '%.',
            'bukti_file'       => $uploadRes['path'],
            'bukti_link'       => $bukti_link !== '' ? $bukti_link : null,
            'progres_saat_itu' => $progres
        ]);

        ajaxReturnDie('success', 'Progres Project berhasil diperbarui (' . $progres . '%).', TRUE);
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

        $isPenerima   = ((int)$task->id_penerima === $myId);
        $isPemberi    = ((int)$task->id_pemberi === $myId);
        $isMengetahui = (!empty($task->id_mengetahui) && (int)$task->id_mengetahui === $myId);
        $isAtasan     = $this->_isAtasanOf($myId, $task->id_penerima);
        $isHrdAdmin   = $this->_isHrdOrAdmin($myId);

        if ($isPenerima) {
            ajaxReturnDie('error', 'Pelaksana tidak diperbolehkan menilai tugasnya sendiri.', FALSE);
            return;
        }
        if (!$isPemberi && !$isMengetahui && !$isAtasan && !$isHrdAdmin) {
            ajaxReturnDie('error', 'Hanya Pemberi Tugas, Pihak Mengetahui, Atasan Langsung, atau HRD/Admin yang dapat mereview project ini.', FALSE);
            return;
        }
        if ((int)$task->status_task === 4) {
            ajaxReturnDie('error', 'Project ini sudah selesai dinilai sebelumnya.', FALSE);
            return;
        }

        if ($keputusan === 'revisi') {
            if ($ulasan_atasan === '') {
                ajaxReturnDie('error', 'Catatan revisi wajib diisi!', FALSE);
                return;
            }
            $this->db->where('id_task', $id_task)->update('task_beta', [
                'status_task'   => 3,
                'progres'       => 75,
                'ulasan_atasan' => $ulasan_atasan
            ]);
            $this->db->insert('task_beta_log', [
                'id_task'          => $id_task,
                'id_pengguna'      => $myId,
                'tipe_log'         => 'review_atasan',
                'tgl_aktivitas'    => date('Y-m-d'),
                'judul_update'     => 'Permintaan Revisi Project',
                'catatan'          => $ulasan_atasan,
                'progres_saat_itu' => 75
            ]);
            ajaxReturnDie('success', 'Permintaan revisi Project berhasil dikirim.', TRUE);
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
        if ((int)$task->id_penerima !== $myId) {
            ajaxReturnDie('error', 'Hanya penerima tugas yang dapat menilai kejelasan arahan pemberi tugas.', FALSE);
            return;
        }
        if ((int)$task->id_pemberi === (int)$task->id_penerima) {
            ajaxReturnDie('error', 'Penilaian silang tidak berlaku untuk tugas yang dibuat untuk diri sendiri.', FALSE);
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
                p_tahu.nama AS nama_mengetahui
            ')
            ->from('task_beta t')
            ->join('pengguna p_beri', 'p_beri.pengguna_id = t.id_pemberi', 'left')
            ->join('pengguna p_terima', 'p_terima.pengguna_id = t.id_penerima', 'left')
            ->join('divisi d_terima', 'd_terima.id_divisi = p_terima.id_divisi', 'left')
            ->join('pengguna p_tahu', 'p_tahu.pengguna_id = t.id_mengetahui', 'left')
            ->where('t.id_task', $id_task)
            ->where('t.is_deleted', 0)
            ->get()
            ->row();

        if (!$task) {
            ajaxReturnDie('error', 'Data tugas tidak ditemukan.', FALSE);
            return;
        }

        $task->tgl_mulai_fmt         = !empty($task->tgl_mulai) ? date('d-m-Y', strtotime($task->tgl_mulai)) : '-';
        $task->tgl_deadline_fmt      = !empty($task->tgl_deadline) ? date('d-m-Y', strtotime($task->tgl_deadline)) : '-';
        $task->tgl_nilai_pemberi_fmt = !empty($task->tgl_nilai_pemberi) ? date('d-m-Y H:i', strtotime($task->tgl_nilai_pemberi)) : '';
        $task->tgl_dinilai_fmt       = !empty($task->tgl_dinilai) ? date('d-m-Y H:i', strtotime($task->tgl_dinilai)) : '';
        $task->is_overdue            = ($task->kategori_tugas === 'project' && !empty($task->tgl_deadline) && (int)$task->status_task < 4 && date('Y-m-d') > $task->tgl_deadline);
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

        foreach ($logs as $lg) {
            $lg->tgl_aktivitas_fmt = !empty($lg->tgl_aktivitas) ? date('d-m-Y', strtotime($lg->tgl_aktivitas)) : '-';
            $lg->created_at_fmt    = !empty($lg->created_at) ? date('d-m-Y H:i', strtotime($lg->created_at)) : '-';
            $lg->bukti_file_url    = !empty($lg->bukti_file) ? base_url($lg->bukti_file) : '';
        }

        $isPenerima   = ((int)$task->id_penerima === $myId);
        $isPemberi    = ((int)$task->id_pemberi === $myId);
        $isMengetahui = (!empty($task->id_mengetahui) && (int)$task->id_mengetahui === $myId);
        $isAtasan     = $this->_isAtasanOf($myId, $task->id_penerima);
        $isHrdAdmin   = $this->_isHrdOrAdmin($myId);

        $canUpdate      = ($isPenerima || $isHrdAdmin);
        $canReviewProj  = ($task->kategori_tugas === 'project' && !$isPenerima && ($isPemberi || $isMengetahui || $isAtasan || $isHrdAdmin) && (int)$task->status_task < 4);
        $canRatePemberi = ($isPenerima && (int)$task->id_pemberi !== (int)$task->id_penerima);
        $canDelete      = ($isPemberi || $isHrdAdmin);
        $canArchive     = ($task->kategori_tugas === 'rutin' && ($isPenerima || $isPemberi || $isHrdAdmin));

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'      => 'success',
            'task'        => $task,
            'logs'        => $logs,
            'permissions' => [
                'is_penerima'        => $isPenerima,
                'is_pemberi'         => $isPemberi,
                'can_update'         => $canUpdate,
                'can_review_project' => $canReviewProj,
                'can_rate_pemberi'   => $canRatePemberi,
                'can_delete'         => $canDelete,
                'can_archive'        => $canArchive
            ]
        ]);
        exit;
    }

    /**
     * Tarik Rekap Aktivitas Otomatis per Karyawan & Jobdesk (Preview Laporan Mingguan & Audit)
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

        $this->db->select('
                l.*,
                t.kode_task,
                t.kategori_tugas,
                t.judul AS judul_task,
                t.nama_proyek,
                t.nama_jobdesk,
                t.id_sasaran_mutu,
                t.id_penerima,
                p.nama AS nama_karyawan,
                p.jabatan AS jabatan_karyawan,
                d.nama AS divisi_karyawan,
                p_act.nama AS nama_actor
            ')
            ->from('task_beta_log l')
            ->join('task_beta t', 't.id_task = l.id_task', 'inner')
            ->join('pengguna p', 'p.pengguna_id = t.id_penerima', 'left')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->join('pengguna p_act', 'p_act.pengguna_id = l.id_pengguna', 'left')
            ->where('t.is_deleted', 0)
            ->where_in('l.tipe_log', ['update_rutin', 'update_progres', 'submit_selesai'])
            ->where('l.tgl_aktivitas >=', $tgl_mulai)
            ->where('l.tgl_aktivitas <=', $tgl_selesai);

        if ($id_pengguna !== 'all' && is_numeric($id_pengguna) && (int)$id_pengguna > 0) {
            $this->db->where('t.id_penerima', (int)$id_pengguna);
        }
        if (in_array($kategori, ['rutin', 'project'], true)) {
            $this->db->where('t.kategori_tugas', $kategori);
        }

        $rows = $this->db->order_by('l.tgl_aktivitas', 'DESC')
            ->order_by('l.id_log', 'DESC')
            ->get()
            ->result();

        $groupsMap    = [];
        $totalRutin   = 0;
        $totalProject = 0;
        $totalBukti   = 0;

        foreach ($rows as $r) {
            $jobLabel = trim((string)$r->nama_jobdesk) !== '' ? trim((string)$r->nama_jobdesk) : 'Tugas & Tanggung Jawab Operasional';
            if (!isset($groupsMap[$jobLabel])) {
                $groupsMap[$jobLabel] = [
                    'nama_jobdesk'    => $jobLabel,
                    'id_sasaran_mutu' => $r->id_sasaran_mutu ?: 'SM_CUSTOM_TASK',
                    'items'           => []
                ];
            }

            if ($r->kategori_tugas === 'rutin') {
                $totalRutin++;
            } else {
                $totalProject++;
            }

            $fileUrl = !empty($r->bukti_file) ? base_url($r->bukti_file) : '';
            $linkUrl = !empty($r->bukti_link) ? $r->bukti_link : '';
            if ($fileUrl !== '' || $linkUrl !== '') {
                $totalBukti++;
            }

            $groupsMap[$jobLabel]['items'][] = [
                'id_log'            => (int)$r->id_log,
                'id_task'           => (int)$r->id_task,
                'kode_task'         => $r->kode_task,
                'kategori_tugas'    => $r->kategori_tugas,
                'judul_task'        => $r->judul_task,
                'nama_proyek'       => $r->nama_proyek,
                'nama_karyawan'     => $r->nama_karyawan ?: '-',
                'divisi_karyawan'   => $r->divisi_karyawan ?: '-',
                'tgl_aktivitas'     => $r->tgl_aktivitas,
                'tgl_aktivitas_fmt' => date('d-m-Y', strtotime($r->tgl_aktivitas)),
                'tipe_log'          => $r->tipe_log,
                'judul_update'      => $r->judul_update,
                'catatan'           => $r->catatan,
                'bukti_file_url'    => $fileUrl,
                'bukti_link'        => $linkUrl,
                'progres_saat_itu'  => $r->progres_saat_itu !== null ? (int)$r->progres_saat_itu : null
            ];
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'success',
            'summary' => [
                'total_aktivitas' => count($rows),
                'total_rutin'     => $totalRutin,
                'total_project'   => $totalProject,
                'total_bukti'     => $totalBukti,
                'total_jobdesk'   => count($groupsMap),
                'tgl_mulai_fmt'   => date('d-m-Y', strtotime($tgl_mulai)),
                'tgl_selesai_fmt' => date('d-m-Y', strtotime($tgl_selesai))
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
        ajaxReturnDie('success', 'Data penugasan Beta berhasil dihapus.', TRUE);
    }
}
