<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Shared KPI Leaderboard & Rank calculation model (60% Mutu + 40% Volume, bobot pilar per divisi + penalti SLA).
 * Digunakan oleh Task_proyek, Dashboard, dan Pengguna agar kalkulasi peringkat 100% konsisten.
 */
class Md_kpi_leaderboard extends CI_Model
{
    /**
     * Matriks bobot pilar KPI per divisi (Task Proyek & Laporan Mingguan terpisah; total 100% per divisi; 0.00 = tidak dinilai / merah).
     */
    public function getDivisionWeightMatrix()
    {
        return [
            'Akunting'  => ['task' => 0.20,  'lap' => 0.25,  'pk' => 0.05, 'abs' => 0.05, 'sp' => 0.05, 'eval' => 0.40],
            'Warehouse' => ['task' => 0.25,  'lap' => 0.25,  'pk' => 0.10, 'abs' => 0.20, 'sp' => 0.05, 'eval' => 0.15],
            'Visilab'   => ['task' => 0.20,  'lap' => 0.35,  'pk' => 0.10, 'abs' => 0.05, 'sp' => 0.05, 'eval' => 0.25],
            'Teknisi'   => ['task' => 0.20,  'lap' => 0.35,  'pk' => 0.10, 'abs' => 0.05, 'sp' => 0.05, 'eval' => 0.25],
            'Support'   => ['task' => 0.18,  'lap' => 0.25,  'pk' => 0.07, 'abs' => 0.05, 'sp' => 0.05, 'eval' => 0.40],
            'SGM'       => ['task' => 0.225, 'lap' => 0.225, 'pk' => 0.15, 'abs' => 0.10, 'sp' => 0.05, 'eval' => 0.25],
            'Marketing' => ['task' => 0.225, 'lap' => 0.225, 'pk' => 0.20, 'abs' => 0.10, 'sp' => 0.05, 'eval' => 0.20],
            'HRGA'      => ['task' => 0.20,  'lap' => 0.20,  'pk' => 0.00, 'abs' => 0.20, 'sp' => 0.20, 'eval' => 0.20],
            'Helper'    => ['task' => 0.50,  'lap' => 0.00,  'pk' => 0.10, 'abs' => 0.20, 'sp' => 0.05, 'eval' => 0.15],
            'Security'  => ['task' => 0.00,  'lap' => 0.00,  'pk' => 0.00, 'abs' => 0.50, 'sp' => 0.05, 'eval' => 0.45],
        ];
    }

    /**
     * Tentukan profil divisi KPI dan bobotnya berdasarkan nama divisi di DB (fallback jabatan bila kosong).
     */
    public function resolveDivisionProfile($namaDivisi, $nama = '', $jabatan = '')
    {
        $matrix = $this->getDivisionWeightMatrix();
        $divLow = strtolower(trim((string)$namaDivisi));

        $exactMap = [
            'akunting'   => 'Akunting',
            'accounting' => 'Akunting',
            'warehouse'  => 'Warehouse',
            'visilab'    => 'Visilab',
            'teknisi'    => 'Teknisi',
            'support'    => 'Support',
            'sgm'        => 'SGM',
            'marketing'  => 'Marketing',
            'hrga'       => 'HRGA',
            'helper'     => 'Helper',
            'security'   => 'Security',
        ];

        if ($divLow !== '' && isset($exactMap[$divLow])) {
            $key = $exactMap[$divLow];
            return ['divisi' => $key, 'weights' => $matrix[$key]];
        }

        // Fallback untuk data lama yang id_divisi-nya masih kosong atau non-standar
        $str = strtolower(trim($divLow . ' ' . (string)$jabatan . ' ' . (string)$nama));
        if (strpos($str, 'security') !== false || strpos($str, 'satpam') !== false || strpos($str, 'office boy') !== false || strpos($str, 'afrianto') !== false) {
            $key = 'Security';
        } elseif (strpos($str, 'helper') !== false) {
            $key = 'Helper';
        } elseif (strpos($str, 'hrga') !== false || strpos($str, 'general affair') !== false || strpos($str, 'human resource') !== false || preg_match('/\b(hr|hrd|ga)\b/', $str)) {
            $key = 'HRGA';
        } elseif (strpos($str, 'accounting') !== false || strpos($str, 'akunting') !== false || strpos($str, 'tax') !== false || strpos($str, 'finance') !== false) {
            $key = 'Akunting';
        } elseif (strpos($str, 'warehouse') !== false || strpos($str, 'gudang') !== false) {
            $key = 'Warehouse';
        } elseif (strpos($str, 'visilab') !== false || strpos($str, 'penguji') !== false) {
            $key = 'Visilab';
        } elseif (strpos($str, 'teknisi') !== false || strpos($str, 'technician') !== false || strpos($str, 'engineer') !== false || strpos($str, 'technical support') !== false) {
            $key = 'Teknisi';
        } elseif (strpos($str, 'sgm') !== false || strpos($str, 'sumpah gajah mada') !== false) {
            $key = 'SGM';
        } elseif (strpos($str, 'marketing') !== false || strpos($str, 'sales') !== false || strpos($str, 'medical representative') !== false) {
            $key = 'Marketing';
        } else {
            $key = 'Support';
        }

        return ['divisi' => $key, 'weights' => $matrix[$key]];
    }

    public function getAccountMergeMap()
    {
        $gaId = defined('GA_USER_ID') ? (int)GA_USER_ID : 771;
        return [
            107 => 106,   // Head of Accounting and Tax -> Dirangga Madali
            58  => $gaId, // General Affair (ID 58) -> Novemby Ardiansyah Putra Lingga (ID 771)
            72  => 725,   // Customer Relation Officer (ID 72) -> Syarifah Annisa Andira Alhabsyi (ID 725)
        ];
    }

    /**
     * Resolve semua pengguna_id (utama + alias akun ganda) untuk lookup leaderboard / penugasan.
     */
    public function resolveUserIds($penggunaId)
    {
        $pid = (int)$penggunaId;
        $map = $this->getAccountMergeMap();
        $ids = [$pid];
        if (isset($map[$pid])) {
            $ids[] = (int)$map[$pid];
        }
        foreach ($map as $dupId => $targetId) {
            if ((int)$targetId === $pid) {
                $ids[] = (int)$dupId;
            }
        }
        return array_values(array_unique(array_filter($ids, function ($v) {
            return (int)$v > 0;
        })));
    }

    /**
     * Karyawan yang dikecualikan (Bebas PK) dari kuis Product Knowledge:
     * - HRD / Personalia
     * - GA (General Affairs) / Bagian Umum
     * - Security / Satpam / Keamanan
     * - Pak Afrianto (Direktur / Manajemen)
     */
    public function isExemptFromPk($nama, $jabatan = '', $nama_divisi = '')
    {
        $str = strtolower(trim((string)$nama . ' ' . (string)$jabatan . ' ' . (string)$nama_divisi));
        if (strpos($str, 'afrianto') !== false) {
            return true;
        }
        if (strpos($str, 'security') !== false || strpos($str, 'satpam') !== false || strpos($str, 'keamanan') !== false) {
            return true;
        }
        if (strpos($str, 'general affair') !== false || preg_match('/\bga\b/', $str) || strpos($str, 'ga /') !== false || strpos($str, 'ga &') !== false || strpos($str, 'umum') !== false) {
            return true;
        }
        if (strpos($str, 'human resource') !== false || strpos($str, 'hrga') !== false || preg_match('/\bhr\b/', $str) || preg_match('/\bhrd\b/', $str) || strpos($str, 'personalia') !== false) {
            return true;
        }
        return false;
    }

    /**
     * Hitung jumlah hari kerja efektif (Senin-Jumat, di luar hari libur absensi_config_libur).
     */
    public function countEffectiveWorkdays($startDate, $endDate, array $holidaySet, $onlyMonth = 0)
    {
        static $cache = [];
        if (empty($startDate) || empty($endDate) || $endDate < $startDate) {
            return 0;
        }
        $cacheKey = $startDate . '_' . $endDate . '_' . (int)$onlyMonth;
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        $count = 0;
        $cur = new DateTime($startDate);
        $end = new DateTime($endDate);
        while ($cur <= $end) {
            $dow = (int)$cur->format('N');
            if ($dow < 6) {
                $m = (int)$cur->format('n');
                if ((int)$onlyMonth === 0 || $m === (int)$onlyMonth) {
                    $ymd = $cur->format('Y-m-d');
                    if (!isset($holidaySet[$ymd])) {
                        $count++;
                    }
                }
            }
            $cur->modify('+1 day');
        }

        $cache[$cacheKey] = $count;
        return $count;
    }

    /**
     * Ambil peta tanggal masuk pertama masing-masing karyawan.
     */
    public function getFirstAbsenDateMap($todayYmd, array $accountMergeMap)
    {
        $map = [];
        $rows = $this->db->query("
            SELECT pengguna_id, DATE(MIN(data_created)) AS first_masuk
            FROM absensi
            WHERE type_absen = 'masuk'
              AND data_created >= '2020-01-01 00:00:00'
              AND data_created <= ?
            GROUP BY pengguna_id
        ", [$todayYmd . ' 23:59:59'])->result();

        foreach ($rows as $r) {
            if (empty($r->first_masuk)) {
                continue;
            }
            $uid = (int)$r->pengguna_id;
            if (isset($accountMergeMap[$uid])) {
                $uid = (int)$accountMergeMap[$uid];
            }
            if (!isset($map[$uid]) || $r->first_masuk < $map[$uid]) {
                $map[$uid] = $r->first_masuk;
            }
        }
        return $map;
    }

    /**
     * Ambil peta skor Evaluasi Semester (tabel evaluasi + evaluasi_detail, jenis_evaluasi = 1) per pengguna_id.
     */
    public function getEvaluasiSemesterScoreMap($filterSemester, $filterTahun, array $accountMergeMap)
    {
        $smtInt = (int)$filterSemester;
        $yInt   = (int)$filterTahun;
        if ($smtInt <= 0 || $yInt <= 0) {
            return [];
        }

        $rows = $this->db->query("
            SELECT e.id_pengguna, e.tahun, e.smt,
                   ed.nilaia, ed.nilaib, ed.nilaic, ed.nilaid, ed.nilaie, ed.nilaif
            FROM evaluasi e
            INNER JOIN evaluasi_detail ed ON ed.id_evaluasi = e.id
            WHERE e.jenis_evaluasi = 1
              AND e.tahun = ?
              AND e.smt = ?
        ", [$yInt, $smtInt])->result();

        $perUser = [];
        foreach ($rows as $r) {
            $sum = 0.0;
            $cnt = 0;
            foreach (['nilaia', 'nilaib', 'nilaic', 'nilaid', 'nilaie', 'nilaif'] as $col) {
                $v = isset($r->$col) ? (float)$r->$col : 0.0;
                if ($v > 0) {
                    $sum += $v;
                    $cnt++;
                }
            }
            if ($cnt <= 0) {
                continue;
            }
            $uid = (int)$r->id_pengguna;
            if (isset($accountMergeMap[$uid])) {
                $uid = (int)$accountMergeMap[$uid];
            }
            if (!isset($perUser[$uid])) {
                $perUser[$uid] = ['sum' => 0.0, 'cnt' => 0];
            }
            $perUser[$uid]['sum'] += ($sum / $cnt);
            $perUser[$uid]['cnt']++;
        }

        $result = [];
        foreach ($perUser as $uid => $agg) {
            if ($agg['cnt'] > 0) {
                $result[$uid] = [
                    'skor'  => round($agg['sum'] / $agg['cnt'], 1),
                    'label' => 'Smt ' . $smtInt . ' ' . $yInt,
                    'count' => 1,
                ];
            }
        }
        return $result;
    }

    /**
     * Deteksi level SP (1, 2, 3) dari kolom jenis_sp dan perihal pada tabel surat_peringatan.
     */
    private function _parseSpLevel($jenisSp, $perihal = '')
    {
        $raw = strtolower(trim((string)$jenisSp . ' ' . (string)$perihal));
        if ($raw === '') {
            return 0;
        }
        if (preg_match('/\b(3|iii|ketiga|tiga|sp\s*3|sp\s*iii)\b/', $raw) || strpos($raw, 'ketiga') !== false || strpos($raw, 'sp3') !== false) {
            return 3;
        }
        if (preg_match('/\b(2|ii|kedua|dua|sp\s*2|sp\s*ii)\b/', $raw) || strpos($raw, 'kedua') !== false || strpos($raw, 'sp2') !== false) {
            return 2;
        }
        if (preg_match('/\b(1|i|pertama|kesatu|satu|sp\s*1|sp\s*i)\b/', $raw) || strpos($raw, 'pertama') !== false || strpos($raw, 'kesatu') !== false || strpos($raw, 'sp1') !== false) {
            return 1;
        }
        return 1;
    }

    /**
     * Ambil peta status SP aktif & nilai skor pilar SP (SP0=100, SP1=80, SP2=60, SP3=40) per pengguna_id.
     */
    public function getActiveSpCapMap($semStart, $semEnd, $refDate, array $accountMergeMap)
    {
        if (!$this->db->table_exists('surat_peringatan')) {
            return [];
        }

        $nameToId = [];
        $users = $this->db->select('pengguna_id, nama')->from('pengguna')->get()->result();
        foreach ($users as $u) {
            $key = strtolower(trim((string)$u->nama));
            if ($key !== '') {
                $nameToId[$key] = (int)$u->pengguna_id;
            }
        }

        $hasTglMulai    = $this->db->field_exists('tgl_mulai', 'surat_peringatan');
        $hasTglBerakhir = $this->db->field_exists('tgl_berakhir', 'surat_peringatan');
        $extraDateSql   = ($hasTglMulai ? ', tgl_mulai' : '') . ($hasTglBerakhir ? ', tgl_berakhir' : '');

        $rows = $this->db->query("
            SELECT id, kode, nama, jenis_sp, perihal, tgl_pengajuan, tgl_evaluasi, masa, ttd_3{$extraDateSql}
            FROM surat_peringatan
            WHERE ttd_3 IS NULL OR ttd_3 != '2'
            ORDER BY tgl_pengajuan DESC, id DESC
        ")->result();

        $capByLevel = [0 => 100, 1 => 80, 2 => 60, 3 => 40];
        $map = [];

        foreach ($rows as $sp) {
            $rawNama = trim((string)$sp->nama);
            if ($rawNama === '') {
                continue;
            }
            if (is_numeric($rawNama)) {
                $uid = (int)$rawNama;
            } else {
                $nameKey = strtolower($rawNama);
                if (!isset($nameToId[$nameKey])) {
                    continue;
                }
                $uid = $nameToId[$nameKey];
            }
            if (isset($accountMergeMap[$uid])) {
                $uid = (int)$accountMergeMap[$uid];
            }

            $tglMulaiStr = ($hasTglMulai && !empty($sp->tgl_mulai) && $sp->tgl_mulai !== '0000-00-00')
                ? $sp->tgl_mulai
                : ((!empty($sp->tgl_pengajuan) && $sp->tgl_pengajuan !== '0000-00-00')
                    ? $sp->tgl_pengajuan
                    : ((!empty($sp->tgl_evaluasi) && $sp->tgl_evaluasi !== '0000-00-00') ? $sp->tgl_evaluasi : null));
            if (!$tglMulaiStr) {
                continue;
            }

            $masaBulan = 0;
            if (!empty($sp->masa) && preg_match('/\d+/', (string)$sp->masa, $m)) {
                $masaBulan = (int)$m[0];
            }
            if ($masaBulan <= 0) {
                $masaBulan = 3;
            }

            try {
                $dtMulai  = new DateTime($tglMulaiStr);
                $tglMulai = $dtMulai->format('Y-m-d');
                $tglAkhir = null;
                if ($hasTglBerakhir && !empty($sp->tgl_berakhir) && $sp->tgl_berakhir !== '0000-00-00') {
                    $dtExp = new DateTime($sp->tgl_berakhir);
                    if ($dtExp->format('Y-m-d') >= $tglMulai) {
                        $tglAkhir = $dtExp->format('Y-m-d');
                    }
                }
                if ($tglAkhir === null) {
                    $dtAkhir = clone $dtMulai;
                    $dtAkhir->modify('+' . $masaBulan . ' months');
                    $tglAkhir = $dtAkhir->format('Y-m-d');
                }
            } catch (Exception $e) {
                continue;
            }

            // SP berlaku pada periode jika rentang berlakunya beririsan dengan [semStart, semEnd] (termasuk SP lintas semester)
            $overlapsPeriod = ($tglMulai <= $semEnd && $tglAkhir >= $semStart);
            $activeOnRef    = ($tglMulai <= $refDate && $tglAkhir >= $refDate);
            if (!$overlapsPeriod && !$activeOnRef) {
                continue;
            }

            $level = $this->_parseSpLevel($sp->jenis_sp, $sp->perihal);
            if ($level <= 0) {
                continue;
            }

            if (!isset($map[$uid]) || $level > $map[$uid]['level']) {
                $map[$uid] = [
                    'level'     => $level,
                    'cap'       => isset($capByLevel[$level]) ? $capByLevel[$level] : 80,
                    'label'     => 'SP ' . $level,
                    'kode'      => (string)$sp->kode,
                    'tgl_mulai' => $tglMulai,
                    'tgl_akhir' => $tglAkhir,
                ];
            }
        }

        return $map;
    }

    /**
     * Hitung selisih jam kerja efektif antara 2 waktu (Senin-Jumat, 08:00 - 17:00 WIB, di luar hari libur).
     * Jika di luar jam kerja, waktu disesuaikan ke jam kerja berikutnya yang valid.
     */
    public function countEffectiveWorkingHours($startDtStr, $endDtStr, array $holidaySet)
    {
        if (empty($startDtStr) || empty($endDtStr) || $endDtStr <= $startDtStr) {
            return 0.0;
        }

        try {
            $start = new DateTime($startDtStr);
            $end   = new DateTime($endDtStr);
        } catch (Exception $e) {
            return 0.0;
        }

        if ($end <= $start) {
            return 0.0;
        }

        // Hitung total detik kerja efektif
        $totalWorkSec = 0;
        $cur = clone $start;

        while ($cur < $end) {
            $dow = (int)$cur->format('N');
            $ymd = $cur->format('Y-m-d');

            // Skip weekend (Sabtu=6, Minggu=7) & hari libur
            if ($dow >= 6 || isset($holidaySet[$ymd])) {
                $cur->modify('+1 day');
                $cur->setTime(8, 0, 0);
                continue;
            }

            // Jam kerja hari ini: 08:00 s.d 17:00 (9 jam/hari kerja)
            $dayStart = clone $cur;
            $dayStart->setTime(8, 0, 0);
            $dayEnd = clone $cur;
            $dayEnd->setTime(17, 0, 0);

            // Tentukan segmen kerja aktif hari ini
            $actStart = ($cur > $dayStart) ? $cur : $dayStart;
            $actEnd   = ($end < $dayEnd) ? $end : $dayEnd;

            if ($actStart < $actEnd && $actStart < $dayEnd && $actEnd > $dayStart) {
                $segStart = max($actStart->getTimestamp(), $dayStart->getTimestamp());
                $segEnd   = min($actEnd->getTimestamp(), $dayEnd->getTimestamp());
                if ($segEnd > $segStart) {
                    $totalWorkSec += ($segEnd - $segStart);
                }
            }

            // Geser ke awal hari berikutnya
            $cur->modify('+1 day');
            $cur->setTime(8, 0, 0);
        }

        return round($totalWorkSec / 3600, 2);
    }

    /**
     * Hitung penalti keterlambatan SLA approval dokumen (PO Masuk, SPH Penawaran, Purchase Order):
     * - Jam kerja efektif: Senin-Jumat 08:00-17:00 WIB (17:00-08:00, Sabtu-Minggu, libur nasional otomatis freeze).
     * - Hari Cuti / Izin / Sakit milik approver di tabel absensi (tanpa absen masuk) otomatis freeze dan lanjut saat masuk kantor.
     * - Batas SLA: <= 9 jam kerja efektif (0 penalti). Telat (> 9 jam kerja): rata -0.5 poin per dokumen telat (maks -10.0).
     */
    public function calculateApprovalSlaPenalties($periodStart, $periodEnd, array $holidaySet, array $accountMergeMap)
    {
        $penalties = [];
        $nowStr = date('Y-m-d H:i:s');

        // Peta hari Cuti / Izin / Sakit per approver (tanpa absen masuk) agar timer SLA di-freeze pada hari tersebut
        $userOffDatesMap = [];
        if ($this->db->table_exists('absensi')) {
            $offStart = date('Y-m-d', strtotime($periodStart . ' -14 days'));
            $offEnd   = max($periodEnd, date('Y-m-d'));
            $leaveRows = $this->db->query("
                SELECT pengguna_id,
                       DATE(data_created) AS abs_dt,
                       MAX(CASE WHEN type_absen = 'masuk' THEN 1 ELSE 0 END) AS has_masuk,
                       MAX(CASE WHEN LOWER(COALESCE(type_absen, '')) IN ('cuti', 'sakit', 'izin')
                                 OR LOWER(COALESCE(status_absen, '')) IN ('cuti', 'sakit', 'izin')
                           THEN 1 ELSE 0 END) AS is_leave
                FROM absensi
                WHERE data_created >= ? AND data_created <= ?
                GROUP BY pengguna_id, DATE(data_created)
                HAVING is_leave = 1 AND has_masuk = 0
            ", [$offStart . ' 00:00:00', $offEnd . ' 23:59:59'])->result();
            foreach ($leaveRows as $lr) {
                $uid = (int)$lr->pengguna_id;
                if (isset($accountMergeMap[$uid])) {
                    $uid = (int)$accountMergeMap[$uid];
                }
                if ($uid > 0 && !empty($lr->abs_dt)) {
                    $userOffDatesMap[$uid][(string)$lr->abs_dt] = true;
                }
            }
        }

        // Hitung jam kerja efektif dengan freeze jam non-kerja (17:00-08:00), weekend, libur nasional, dan cuti/izin/sakit approver
        $hoursForUser = function ($userId, $startDt, $endDt) use ($holidaySet, &$userOffDatesMap) {
            $uid = (int)$userId;
            $offSet = ($uid > 0 && !empty($userOffDatesMap[$uid]))
                ? ($holidaySet + $userOffDatesMap[$uid])
                : $holidaySet;
            return $this->countEffectiveWorkingHours($startDt, $endDt, $offSet);
        };

        // Helper mencatat setiap dokumen yang melewati tahap verifikasi/TTD (tepat waktu maupun telat)
        $recordPenalty = function ($userId, $docType, $docNo, $stageName, $hours, $statusApproval) use (&$penalties) {
            $uid = (int)$userId;
            if ($uid <= 0) return;

            if (!isset($penalties[$uid])) {
                $penalties[$uid] = [
                    'total_docs'    => 0,
                    'ontime_rate'   => 100.0,
                    'penalty_pts'   => 0.0,
                    'late_count_1d' => 0,
                    'late_count_2d' => 0,
                    'total_late'    => 0,
                    'incidents'     => []
                ];
            }
            $penalties[$uid]['total_docs']++;

            // 1 hari kerja efektif = 9.0 jam kerja; telat jika > 9.0 jam
            if ($hours <= 9.0) {
                return;
            }

            $pts  = 0.5;
            $tier = ($hours > 18.0) ? 'late_2d' : 'late_1d';

            if ($tier === 'late_2d') {
                $penalties[$uid]['late_count_2d']++;
            } else {
                $penalties[$uid]['late_count_1d']++;
            }
            $penalties[$uid]['total_late']++;

            $penalties[$uid]['incidents'][] = [
                'doc_type' => $docType,
                'doc_no'   => $docNo,
                'stage'    => $stageName,
                'hours'    => $hours,
                'pts'      => $pts,
                'status'   => $statusApproval
            ];
        };

        // ---------------------------------------------------------
        // 1. MODUL PO MASUK (po_masuk) - Tahap CRO, ACC, Pajak, GM
        // ---------------------------------------------------------
        if ($this->db->table_exists('po_masuk')) {
            if (!class_exists('Md_po_system')) {
                $this->load->model('Md_po_system');
            }
            $hasVisFlowCol  = $this->db->field_exists('is_proses_visilab', 'po_masuk');
            $hasCroTimerCol = $this->db->field_exists('cro_timer_elapsed_sec', 'po_masuk');
            $visColSql      = $hasVisFlowCol ? ', is_proses_visilab' : ', 0 AS is_proses_visilab';
            $croTimerColSql = $hasCroTimerCol
                ? ', cro_timer_elapsed_sec, cro_timer_started_at, cro_timer_paused_at'
                : ', 0 AS cro_timer_elapsed_sec, NULL AS cro_timer_started_at, NULL AS cro_timer_paused_at';
            $poRows = $this->db->query("
                SELECT id_po, no_po, nama_customer, created_at, tanggal_po,
                       cro_status, cro_date, cro_user_id,
                       acc_status, acc_date, acc_user_id,
                       pajak_status, pajak_date, pajak_user_id,
                       gm_status, gm_date, gm_user_id,
                       status, deleted{$visColSql}{$croTimerColSql}
                FROM po_masuk
                WHERE deleted = 0
                  AND (
                    (created_at >= '{$periodStart} 00:00:00' AND created_at <= '{$periodEnd} 23:59:59')
                    OR (cro_date >= '{$periodStart} 00:00:00' AND cro_date <= '{$periodEnd} 23:59:59')
                    OR (acc_date >= '{$periodStart} 00:00:00' AND acc_date <= '{$periodEnd} 23:59:59')
                    OR (pajak_date >= '{$periodStart} 00:00:00' AND pajak_date <= '{$periodEnd} 23:59:59')
                    OR (gm_date >= '{$periodStart} 00:00:00' AND gm_date <= '{$periodEnd} 23:59:59')
                  )
            ")->result();

            // Default user ID untuk tahap approval PO jika kolom user_id belum terisi (data lama)
            // CRO: Syarifah Annisa (725), ACC: Dirangga (106), Admin Visilab: 754, Pajak: Azhari (64), GM: Yolanda (33), Manager Visilab: Mega (75)
            $defaultPoApprovers = [
                'cro'           => 725,
                'acc'           => 106,
                'admin_visilab' => 754,
                'pajak'         => 64,
                'gm'            => 33,
                'mgr_visilab'   => 75
            ];

            // Pre-load log PO untuk mengecualikan masa tunggu revisi pengaju/marketing dari SLA verifikator
            $poIds = array_map(function($r) { return (int)$r->id_po; }, $poRows);
            $poLogsMap = [];
            if (!empty($poIds)) {
                $pLogs = $this->db->query("
                    SELECT id_po, status_sebelumnya, status_baru, catatan, created_at, user_id
                    FROM po_masuk_log
                    WHERE id_po IN (" . implode(',', $poIds) . ")
                    ORDER BY id_log ASC
                ")->result();
                foreach ($pLogs as $pl) {
                    $poLogsMap[$pl->id_po][] = $pl;
                }
            }

            // Helper untuk menghitung jam kerja efektif verifikator dengan mengecualikan masa tunggu revisi marketing/pengaju & cuti/izin/sakit
            $calcStageWorkingHours = function ($idPo, $stageKey, $stageStart, $stageEnd, $approverUid = 0) use (&$poLogsMap, $hoursForUser) {
                if (empty($stageStart) || empty($stageEnd) || $stageStart === '0000-00-00 00:00:00' || $stageEnd === '0000-00-00 00:00:00') {
                    return 0.0;
                }
                $logs = isset($poLogsMap[$idPo]) ? $poLogsMap[$idPo] : [];
                if (empty($logs)) {
                    return $hoursForUser($approverUid, $stageStart, $stageEnd);
                }

                // Cari log revisi yang diajukan oleh tahap ini antara stageStart dan stageEnd
                $revisiLog = null;
                foreach ($logs as $l) {
                    if ($l->created_at < $stageStart || $l->created_at > $stageEnd) continue;
                    $isRevisi = ($l->status_baru === 'revisi' || stripos($l->catatan, '(REVISI)') !== false);
                    if (!$isRevisi) continue;

                    $match = false;
                    if ($stageKey === 'cro' && (stripos($l->catatan, 'CRO') !== false || stripos($l->catatan, 'hold_indent') !== false)) $match = true;
                    if ($stageKey === 'acc' && (stripos($l->catatan, 'Accounting') !== false || stripos($l->catatan, 'ACC') !== false || stripos($l->catatan, 'Admin Visilab') !== false)) $match = true;
                    if ($stageKey === 'pajak' && stripos($l->catatan, 'Pajak') !== false) $match = true;
                    if ($stageKey === 'gm' && (stripos($l->catatan, 'GM') !== false || stripos($l->catatan, 'Penolakan PO oleh GM') !== false || stripos($l->catatan, 'Manager Visilab') !== false)) $match = true;

                    if ($match) {
                        $revisiLog = $l;
                        break;
                    }
                }

                if (!$revisiLog) {
                    return $hoursForUser($approverUid, $stageStart, $stageEnd);
                }

                // Verifikator merespon dengan revisi pada $revisiLog->created_at
                $whPart1 = $hoursForUser($approverUid, $stageStart, $revisiLog->created_at);

                // Cari apakah pengaju/marketing mengirim revisi (log 'diedit/direvisi' atau 'Pembaruan Dokumen')
                $editLog = null;
                foreach ($logs as $l) {
                    if ($l->created_at <= $revisiLog->created_at || $l->created_at > $stageEnd) continue;
                    if (stripos($l->catatan, 'diedit/direvisi') !== false || stripos($l->catatan, 'Pembaruan Dokumen') !== false || $l->status_baru === 'menunggu_kroscek') {
                        $editLog = $l;
                        break;
                    }
                }

                $whPart2 = 0.0;
                if ($editLog) {
                    // Jika setelah revisi CRO menandai HOLD_INDENT lalu baru di-unlock belakangan, potong di log HOLD_INDENT
                    $part2End = $stageEnd;
                    if ($stageKey === 'cro') {
                        foreach ($logs as $l) {
                            if ($l->created_at <= $editLog->created_at || $l->created_at > $stageEnd) continue;
                            if (stripos((string)$l->catatan, 'hold_indent') !== false) {
                                $part2End = $l->created_at;
                                break;
                            }
                        }
                    }
                    // Waktu respon verifikator setelah revisi diserahkan sampai selesai verifikasi
                    $whPart2 = $hoursForUser($approverUid, $editLog->created_at, $part2End);
                }

                return round($whPart1 + $whPart2, 2);
            };

            $inPeriod = function ($dt) use ($periodStart, $periodEnd) {
                return !empty($dt) && $dt !== '0000-00-00 00:00:00'
                    && $dt >= ($periodStart . ' 00:00:00')
                    && $dt <= ($periodEnd . ' 23:59:59');
            };

            foreach ($poRows as $po) {
                $baseStart = (!empty($po->created_at) && $po->created_at !== '0000-00-00 00:00:00')
                    ? $po->created_at
                    : ($po->tanggal_po . ' 08:00:00');
                $docNo = !empty($po->no_po) ? $po->no_po : ('PO #' . $po->id_po);

                // --- Tahap 1: CRO ---
                $croUid = !empty($po->cro_user_id) ? (int)$po->cro_user_id : $defaultPoApprovers['cro'];
                if (isset($accountMergeMap[$croUid])) $croUid = (int)$accountMergeMap[$croUid];
                $croStNorm   = strtolower(trim((string)($po->cro_status ?? '')));
                $isCroPaused = in_array($croStNorm, ['hold_pending', 'hold_indent', 'revisi'], true) || !empty($po->cro_timer_paused_at);

                $calcCroActiveWh = function ($endDt) use ($po, &$poLogsMap, $hoursForUser, $calcStageWorkingHours, $baseStart, $croUid) {
                    $logs = isset($poLogsMap[$po->id_po]) ? $poLogsMap[$po->id_po] : [];
                    $whLog = null;
                    if (!empty($logs) && class_exists('Md_po_system')) {
                        $whLog = Md_po_system::computeCroActiveHoursFromLogs($po, $logs, $endDt, function ($s, $e) use ($hoursForUser, $croUid) {
                            return $hoursForUser($croUid, $s, $e);
                        });
                    }
                    $wh = ($whLog !== null) ? $whLog : $calcStageWorkingHours($po->id_po, 'cro', $baseStart, $endDt, $croUid);
                    $hasTrackedTimer = (!empty($po->cro_timer_paused_at) || (int)($po->cro_timer_elapsed_sec ?? 0) > 0);
                    if ($hasTrackedTimer && class_exists('Md_po_system')) {
                        $whTimer = Md_po_system::getCroActiveWaitHours($po, $endDt);
                        $wh = min($wh, $whTimer);
                    }
                    return round(max(0.0, (float)$wh), 2);
                };

                if (!empty($po->cro_date) && $po->cro_date !== '0000-00-00 00:00:00') {
                    if ($inPeriod($po->cro_date) || $inPeriod($baseStart)) {
                        $wh = $calcCroActiveWh($po->cro_date);
                        $recordPenalty($croUid, 'PO Masuk', $docNo, 'Verifikasi CRO', $wh, 'approved');
                    }
                } elseif ((empty($croStNorm) || $croStNorm === 'pending') && $po->status !== 'revisi' && !$isCroPaused) {
                    if ($inPeriod($baseStart)) {
                        $wh = $calcCroActiveWh($nowStr);
                        $recordPenalty($croUid, 'PO Masuk', $docNo, 'Verifikasi CRO', $wh, 'pending');
                    }
                }

                $isVisFlow = !empty($po->is_proses_visilab);

                // --- Tahap 2: Accounting / Admin Visilab (hanya jika CRO sudah sesuai) ---
                if ($po->cro_status === 'sesuai' && !empty($po->cro_date)) {
                    $accUid = !empty($po->acc_user_id)
                        ? (int)$po->acc_user_id
                        : ($isVisFlow ? $defaultPoApprovers['admin_visilab'] : $defaultPoApprovers['acc']);
                    if (isset($accountMergeMap[$accUid])) $accUid = (int)$accountMergeMap[$accUid];
                    $stage2KpiLabel = $isVisFlow ? 'Verifikasi Admin Visilab' : 'Verifikasi Accounting';

                    // PO lama yang sempat HOLD_INDENT lalu di-unlock sebelum cro_date ikut di-update: pakai waktu unlock sebagai start SLA Accounting
                    $accStart = $po->cro_date;
                    if (!empty($poLogsMap[$po->id_po])) {
                        $hadHoldIndent = false;
                        foreach ($poLogsMap[$po->id_po] as $pl) {
                            if (stripos((string)$pl->catatan, 'HOLD_INDENT') !== false) {
                                $hadHoldIndent = true;
                            } elseif (
                                $hadHoldIndent
                                && stripos((string)$pl->catatan, 'Update Pemenuhan Barang / Inden') !== false
                                && stripos((string)$pl->catatan, 'SEMUA BARANG SUDAH READY') !== false
                                && $pl->created_at > $accStart
                                && (empty($po->acc_date) || $po->acc_date === '0000-00-00 00:00:00' || $pl->created_at <= $po->acc_date)
                            ) {
                                $accStart = $pl->created_at;
                            }
                        }
                    }

                    if (!empty($po->acc_date) && $po->acc_date !== '0000-00-00 00:00:00') {
                        if ($inPeriod($po->acc_date) || $inPeriod($accStart)) {
                            $wh = $calcStageWorkingHours($po->id_po, 'acc', $accStart, $po->acc_date, $accUid);
                            $recordPenalty($accUid, 'PO Masuk', $docNo, $stage2KpiLabel, $wh, 'approved');
                        }
                    } elseif ((empty($po->acc_status) || $po->acc_status === 'pending') && $po->status !== 'revisi' && $po->acc_status !== 'revisi') {
                        if ($inPeriod($accStart) || $inPeriod($baseStart)) {
                            $wh = $calcStageWorkingHours($po->id_po, 'acc', $accStart, $nowStr, $accUid);
                            $recordPenalty($accUid, 'PO Masuk', $docNo, $stage2KpiLabel, $wh, 'pending');
                        }
                    }
                }

                // --- Tahap 3: Pajak (hanya jika Accounting / Admin Visilab sudah sesuai) ---
                if ($po->acc_status === 'sesuai' && !empty($po->acc_date)) {
                    $pjkUid = !empty($po->pajak_user_id) ? (int)$po->pajak_user_id : $defaultPoApprovers['pajak'];
                    if (isset($accountMergeMap[$pjkUid])) $pjkUid = (int)$accountMergeMap[$pjkUid];

                    if (!empty($po->pajak_date) && $po->pajak_date !== '0000-00-00 00:00:00') {
                        if ($inPeriod($po->pajak_date) || $inPeriod($po->acc_date)) {
                            $wh = $calcStageWorkingHours($po->id_po, 'pajak', $po->acc_date, $po->pajak_date, $pjkUid);
                            $recordPenalty($pjkUid, 'PO Masuk', $docNo, 'Verifikasi Pajak', $wh, 'approved');
                        }
                    } elseif ((empty($po->pajak_status) || $po->pajak_status === 'pending') && $po->status !== 'revisi' && $po->pajak_status !== 'revisi') {
                        if ($inPeriod($po->acc_date) || $inPeriod($baseStart)) {
                            $wh = $calcStageWorkingHours($po->id_po, 'pajak', $po->acc_date, $nowStr, $pjkUid);
                            $recordPenalty($pjkUid, 'PO Masuk', $docNo, 'Verifikasi Pajak', $wh, 'pending');
                        }
                    }
                }

                // --- Tahap 4: General Manager / Manager Visilab Bu Mega (hanya jika Pajak sudah sesuai) ---
                if ($po->pajak_status === 'sesuai' && !empty($po->pajak_date)) {
                    $gmUid = !empty($po->gm_user_id)
                        ? (int)$po->gm_user_id
                        : ($isVisFlow ? $defaultPoApprovers['mgr_visilab'] : $defaultPoApprovers['gm']);
                    if (isset($accountMergeMap[$gmUid])) $gmUid = (int)$accountMergeMap[$gmUid];
                    $stage4KpiLabel = $isVisFlow ? 'Approval Manager Visilab' : 'Approval GM';

                    if (!empty($po->gm_date) && $po->gm_date !== '0000-00-00 00:00:00') {
                        if ($inPeriod($po->gm_date) || $inPeriod($po->pajak_date)) {
                            $wh = $calcStageWorkingHours($po->id_po, 'gm', $po->pajak_date, $po->gm_date, $gmUid);
                            $recordPenalty($gmUid, 'PO Masuk', $docNo, $stage4KpiLabel, $wh, 'approved');
                        }
                    } elseif ((empty($po->gm_status) || $po->gm_status === 'pending') && $po->status !== 'revisi' && !in_array($po->gm_status, ['revisi', 'ditolak'], true)) {
                        if ($inPeriod($po->pajak_date) || $inPeriod($baseStart)) {
                            $wh = $calcStageWorkingHours($po->id_po, 'gm', $po->pajak_date, $nowStr, $gmUid);
                            $recordPenalty($gmUid, 'PO Masuk', $docNo, $stage4KpiLabel, $wh, 'pending');
                        }
                    }
                }
            }
        }

        // ---------------------------------------------------------
        // 2. MODUL SPH PENAWARAN (sph_penawaran) - Tahap TTD GM (33)
        // ---------------------------------------------------------
        if ($this->db->table_exists('sph_penawaran')) {
            $sphRows = $this->db->query("
                SELECT id, nomor_surat, tanggal_surat, created_at, finalized_at, signed_at, signed_by, status
                FROM sph_penawaran
                WHERE status != 'cancelled'
                  AND (
                    (created_at >= '{$periodStart} 00:00:00' AND created_at <= '{$periodEnd} 23:59:59')
                    OR (signed_at >= '{$periodStart} 00:00:00' AND signed_at <= '{$periodEnd} 23:59:59')
                  )
            ")->result();

            foreach ($sphRows as $sph) {
                // TTD SPH dilakukan oleh GM (Yolanda Pratiwi / 33 atau signed_by jika sudah ada)
                $gmSphUid = !empty($sph->signed_by) ? (int)$sph->signed_by : 33;
                if (isset($accountMergeMap[$gmSphUid])) $gmSphUid = (int)$accountMergeMap[$gmSphUid];

                $docNo = !empty($sph->nomor_surat) ? $sph->nomor_surat : ('SPH #' . $sph->id);
                $finalTime = !empty($sph->finalized_at) ? $sph->finalized_at : $sph->created_at;

                // Hitung jika status SPH sudah final (menunggu ttd) atau signed
                if ($sph->status === 'signed' && !empty($sph->signed_at)) {
                    $wh = $hoursForUser($gmSphUid, $finalTime, $sph->signed_at);
                    $recordPenalty($gmSphUid, 'SPH Penawaran', $docNo, 'TTD & Persetujuan SPH', $wh, 'approved');
                } elseif ($sph->status === 'final') {
                    $wh = $hoursForUser($gmSphUid, $finalTime, $nowStr);
                    $recordPenalty($gmSphUid, 'SPH Penawaran', $docNo, 'TTD & Persetujuan SPH', $wh, 'pending');
                }
            }
        }

        // ---------------------------------------------------------
        // 3. MODUL PURCHASE ORDER (purchase_order) - TTD GM, PJT, ACC, CORP, DIR
        // ---------------------------------------------------------
        if ($this->db->table_exists('purchase_order')) {
            $chkCol = @$this->db->query("SHOW COLUMNS FROM `purchase_order` LIKE 'ttd_gm_at'");
            if ($chkCol && $chkCol->num_rows() > 0) {
                $chkCr = @$this->db->query("SHOW COLUMNS FROM `purchase_order` LIKE 'created_at'");
                $createdAtSel = ($chkCr && $chkCr->num_rows() > 0) ? 'created_at,' : '';
                $pOrderRows = $this->db->query("
                    SELECT id, kode_po, tgl_Pengajuan, tanggal, {$createdAtSel}
                           ttd_gm, ttd_gm_at,
                           ttd_1, ttd_1_at,
                           ttd_2, ttd_2_at,
                           ttd_3, ttd_3_at,
                           ttd_4, ttd_4_at,
                           status
                    FROM purchase_order
                    WHERE status != '5'
                      AND ((tgl_Pengajuan >= '{$periodStart}' AND tgl_Pengajuan <= '{$periodEnd}')
                           OR (tanggal >= '{$periodStart}' AND tanggal <= '{$periodEnd}'))
                ")->result();

                // Approver map PO internal: GM (33), PJT Fitri (769), ACC Dirangga (106/107), Corp Meilina (23), Dir Bob Ariyos (54)
                foreach ($pOrderRows as $poRow) {
                    $docNo = !empty($poRow->kode_po) ? $poRow->kode_po : ('PO Internal #' . $poRow->id);
                    if (!empty($poRow->created_at) && strpos((string)$poRow->created_at, '0000-00-00') === false) {
                        $baseStart = $poRow->created_at;
                    } else {
                        $rawDate = (!empty($poRow->tgl_Pengajuan) && strpos((string)$poRow->tgl_Pengajuan, '0000-00-00') === false)
                            ? $poRow->tgl_Pengajuan
                            : $poRow->tanggal;
                        $baseStart = substr((string)$rawDate, 0, 10) . ' 08:00:00';
                    }

                    // Stage GM (33)
                    $gmUid = isset($accountMergeMap[33]) ? (int)$accountMergeMap[33] : 33;
                    if ($poRow->ttd_gm == '1' && !empty($poRow->ttd_gm_at)) {
                        $wh = $hoursForUser($gmUid, $baseStart, $poRow->ttd_gm_at);
                        $recordPenalty($gmUid, 'Purchase Order', $docNo, 'TTD General Manager', $wh, 'approved');
                    } elseif ($poRow->ttd_gm == '0' || empty($poRow->ttd_gm)) {
                        $wh = $hoursForUser($gmUid, $baseStart, $nowStr);
                        $recordPenalty($gmUid, 'Purchase Order', $docNo, 'TTD General Manager', $wh, 'pending');
                    }

                    // Stage PJT (769) jika GM sudah ttd
                    if ($poRow->ttd_gm == '1' && !empty($poRow->ttd_gm_at)) {
                        $pjtUid = isset($accountMergeMap[769]) ? (int)$accountMergeMap[769] : 769;
                        if ($poRow->ttd_1 == '1' && !empty($poRow->ttd_1_at)) {
                            $wh = $hoursForUser($pjtUid, $poRow->ttd_gm_at, $poRow->ttd_1_at);
                            $recordPenalty($pjtUid, 'Purchase Order', $docNo, 'TTD PJT & Warehouse', $wh, 'approved');
                        } elseif ($poRow->ttd_1 == '0' || empty($poRow->ttd_1)) {
                            $wh = $hoursForUser($pjtUid, $poRow->ttd_gm_at, $nowStr);
                            $recordPenalty($pjtUid, 'Purchase Order', $docNo, 'TTD PJT & Warehouse', $wh, 'pending');
                        }
                    }

                    // Stage ACC Dirangga (106) jika PJT sudah ttd
                    if ($poRow->ttd_1 == '1' && !empty($poRow->ttd_1_at)) {
                        $accUid = isset($accountMergeMap[107]) ? (int)$accountMergeMap[107] : 106;
                        if ($poRow->ttd_2 == '1' && !empty($poRow->ttd_2_at)) {
                            $wh = $hoursForUser($accUid, $poRow->ttd_1_at, $poRow->ttd_2_at);
                            $recordPenalty($accUid, 'Purchase Order', $docNo, 'TTD Head Accounting & Tax', $wh, 'approved');
                        } elseif ($poRow->ttd_2 == '0' || empty($poRow->ttd_2)) {
                            $wh = $hoursForUser($accUid, $poRow->ttd_1_at, $nowStr);
                            $recordPenalty($accUid, 'Purchase Order', $docNo, 'TTD Head Accounting & Tax', $wh, 'pending');
                        }
                    }
                }
            }
        }

        foreach ($penalties as $uid => &$info) {
            $tot  = max((int)$info['total_docs'], (int)$info['total_late']);
            $late = (int)$info['total_late'];
            $rate = ($tot > 0) ? round((($tot - $late) / $tot) * 100.0, 1) : 100.0;
            $info['total_docs']  = $tot;
            $info['ontime_rate'] = $rate;
            $info['penalty_pts'] = ($late > 0) ? min(10.0, round($late * 0.5, 1)) : 0.0;
        }
        unset($info);

        return $penalties;
    }

    /**
     * Hitung jumlah minggu kerja ISO unik (Senin-Jumat di luar hari libur) pada rentang tanggal.
     */
    public function countEffectiveWorkWeeks($startDate, $endDate, array $holidaySet = [])
    {
        if (empty($startDate) || empty($endDate) || $startDate > $endDate) {
            return 0;
        }
        $ts    = strtotime($startDate);
        $endTs = strtotime($endDate);
        if ($ts === false || $endTs === false || $ts > $endTs) {
            return 0;
        }
        $weeks = [];
        while ($ts <= $endTs) {
            $dow = (int)date('N', $ts);
            $ymd = date('Y-m-d', $ts);
            if ($dow <= 5 && !isset($holidaySet[$ymd])) {
                $weeks[date('o-W', $ts)] = true;
            }
            $ts += 86400;
        }
        return count($weeks);
    }

    /**
     * Hitung metrik Task Proyek Fair KPI v2:
     * - Bobot prioritas: Low 0.75, Medium 1.0, High 1.5, Urgent 2.0
     * - Task mandiri (pemberi = penerima / is_mandiri = 1) wajib diverifikasi/dinilai pihak lain
     * - Aturan telat selaras evaluateTaskDeadlineAndSp(): telat 1 hr maks ★4, telat >= 2 hr maks ★1 (tanpa potong ganda)
     * - Kredit supervisi delegasi tuntas non-mandiri: +0.4 x bobot prioritas
     * - Task aktif overdue > 5 hari kerja dicatat sebagai overdue_active
     */
    private function _getTaskProyekMetricsMap($semStart, $semEnd, $todayYmd, array $holidaySet, array $accountMergeMap)
    {
        $map = [];
        if (!$this->db->table_exists('task_proyek')) {
            return $map;
        }

        $extGraderMap = [];
        if ($this->db->table_exists('task_proyek_log')) {
            $lgRows = $this->db->query("
                SELECT id_task, id_pengguna
                FROM task_proyek_log
                WHERE aksi LIKE '%Memberi Penilaian%'
            ")->result();
            foreach ($lgRows as $lg) {
                $gid = (int)$lg->id_pengguna;
                if (isset($accountMergeMap[$gid])) {
                    $gid = (int)$accountMergeMap[$gid];
                }
                if ($gid > 0) {
                    $extGraderMap[(int)$lg->id_task][] = $gid;
                }
            }
        }

        $prioWeights = ['low' => 0.75, 'medium' => 1.0, 'high' => 1.5, 'urgent' => 2.0];
        $emptyStat = function () {
            return [
                'total_task'     => 0,
                'own_done'       => 0,
                'own_active'     => 0,
                'own_ontime'     => 0,
                'own_unverified' => 0,
                'own_w_sum'      => 0.0,
                'own_star_w'     => 0.0,
                'own_credits'    => 0.0,
                'del_total'      => 0,
                'del_done'       => 0,
                'del_w_sum'      => 0.0,
                'del_star_w'     => 0.0,
                'del_credits'    => 0.0,
                'overdue_active' => 0,
            ];
        };

        $rows = $this->db->query("
            SELECT id_task, prioritas, id_pemberi, id_penerima, is_mandiri, acc_hrd_by,
                   tgl_deadline, tgl_submit, tgl_dinilai, rating_bintang, status_task
            FROM task_proyek
            WHERE is_deleted = 0
              AND created_at >= '{$semStart} 00:00:00'
              AND created_at <= '{$semEnd} 23:59:59'
        ")->result();

        foreach ($rows as $t) {
            $rec = (int)$t->id_penerima;
            $giv = (int)$t->id_pemberi;
            $acc = (int)$t->acc_hrd_by;
            if (isset($accountMergeMap[$rec])) $rec = (int)$accountMergeMap[$rec];
            if (isset($accountMergeMap[$giv])) $giv = (int)$accountMergeMap[$giv];
            if ($acc > 0 && isset($accountMergeMap[$acc])) $acc = (int)$accountMergeMap[$acc];
            if ($rec <= 0) continue;

            if (!isset($map[$rec])) $map[$rec] = $emptyStat();
            if ($giv > 0 && !isset($map[$giv])) $map[$giv] = $emptyStat();

            $pw     = $prioWeights[strtolower(trim((string)$t->prioritas))] ?? 1.0;
            $isSelf = ((int)$t->is_mandiri === 1 || $giv === $rec);

            $verified = true;
            if ($isSelf) {
                $hasOtherAcc    = ($acc > 0 && $acc !== $rec);
                $hasOtherGrader = false;
                if (isset($extGraderMap[(int)$t->id_task])) {
                    foreach ($extGraderMap[(int)$t->id_task] as $gId) {
                        if ($gId > 0 && $gId !== $rec) {
                            $hasOtherGrader = true;
                            break;
                        }
                    }
                }
                $verified = ($hasOtherAcc || $hasOtherGrader);
            }

            $map[$rec]['total_task']++;
            if (!$isSelf && $giv > 0) {
                $map[$giv]['del_total']++;
            }

            if ((int)$t->status_task === 4) {
                if (!$verified) {
                    $map[$rec]['own_unverified']++;
                    continue;
                }
                $rawStar = ($t->rating_bintang !== null && (float)$t->rating_bintang > 0) ? (float)$t->rating_bintang : 4.0;
                $effStar = $rawStar;
                $isOntime = true;
                if (!empty($t->tgl_deadline) && $t->tgl_deadline !== '0000-00-00') {
                    $doneSrc  = !empty($t->tgl_submit) ? $t->tgl_submit : $t->tgl_dinilai;
                    $doneDate = !empty($doneSrc) ? date('Y-m-d', strtotime($doneSrc)) : null;
                    if ($doneDate !== null && $doneDate > $t->tgl_deadline) {
                        $isOntime = false;
                        $diffDays = (int)floor((strtotime($doneDate) - strtotime($t->tgl_deadline)) / 86400);
                        // Selaras evaluateTaskDeadlineAndSp(): telat 1 hari maks ★4, telat >= 2 hari maks ★1 (tanpa potong ganda)
                        if ($diffDays === 1) {
                            $effStar = min($rawStar, 4.0);
                        } else {
                            $effStar = min($rawStar, 1.0);
                        }
                    }
                }

                $map[$rec]['own_done']++;
                if ($isOntime) $map[$rec]['own_ontime']++;
                $map[$rec]['own_w_sum']   += $pw;
                $map[$rec]['own_star_w']  += ($effStar * $pw);
                $map[$rec]['own_credits'] += $pw;

                if (!$isSelf && $giv > 0) {
                    $map[$giv]['del_done']++;
                    $map[$giv]['del_w_sum']   += $pw;
                    $map[$giv]['del_star_w']  += ($effStar * $pw);
                    $map[$giv]['del_credits'] += ($pw * 0.4);
                }
            } else {
                $map[$rec]['own_active']++;
                if ($verified && !empty($t->tgl_deadline) && $t->tgl_deadline !== '0000-00-00' && $todayYmd > $t->tgl_deadline) {
                    $odStart = date('Y-m-d', strtotime($t->tgl_deadline . ' +1 day'));
                    $odDays  = $this->countEffectiveWorkdays($odStart, $todayYmd, $holidaySet);
                    if ($odDays > 5) {
                        $map[$rec]['overdue_active']++;
                    }
                }
            }
        }

        return $map;
    }

    /**
     * Ambil pencapaian target penjualan divisi Marketing (prorata terhadap bulan/hari berjalan).
     */
    private function _getMarketingSalesMap($semStart, $semEnd, $absEnd, $yInt, $smtInt, $bulanInt, array $accountMergeMap)
    {
        $map = [];
        if (!$this->db->table_exists('marketing_target_bulanan') || !$this->db->table_exists('marketing_target_penjualan')) {
            return $map;
        }

        $bStart = ($bulanInt !== null) ? (int)$bulanInt : (($smtInt === 1) ? 1 : 7);
        $bEnd   = ($bulanInt !== null) ? (int)$bulanInt : (($smtInt === 1) ? 6 : 12);

        $endYear  = (int)date('Y', strtotime($absEnd));
        $endMonth = (int)date('n', strtotime($absEnd));
        $endDay   = (int)date('j', strtotime($absEnd));
        $daysInM  = max(1, (int)date('t', strtotime($absEnd)));

        $tRows = $this->db->query("
            SELECT marketing_id, bulan, target_nominal
            FROM marketing_target_bulanan
            WHERE tahun = " . (int)$yInt . "
              AND bulan BETWEEN {$bStart} AND {$bEnd}
              AND target_nominal > 0
        ")->result();

        foreach ($tRows as $tr) {
            $uid = (int)$tr->marketing_id;
            if (isset($accountMergeMap[$uid])) $uid = (int)$accountMergeMap[$uid];
            $b = (int)$tr->bulan;
            if ($yInt < $endYear || ($yInt === $endYear && $b < $endMonth)) {
                $frac = 1.0;
            } elseif ($yInt === $endYear && $b === $endMonth) {
                $frac = $endDay / $daysInM;
            } else {
                $frac = 0.0;
            }
            if (!isset($map[$uid])) {
                $map[$uid] = ['target_full' => 0.0, 'target_pro' => 0.0, 'ach' => 0.0, 'deals' => 0];
            }
            $map[$uid]['target_full'] += (float)$tr->target_nominal;
            $map[$uid]['target_pro']  += ((float)$tr->target_nominal * $frac);
        }

        $aRows = $this->db->query("
            SELECT marketing_id, SUM(nilai_achievement) AS ach, COUNT(*) AS deals
            FROM marketing_target_penjualan
            WHERE deleted = 0
              AND is_achieved = 1
              AND tgl_achievement >= '{$semStart}'
              AND tgl_achievement <= '{$semEnd}'
            GROUP BY marketing_id
        ")->result();

        foreach ($aRows as $ar) {
            $uid = (int)$ar->marketing_id;
            if (isset($accountMergeMap[$uid])) $uid = (int)$accountMergeMap[$uid];
            if (!isset($map[$uid])) {
                $map[$uid] = ['target_full' => 0.0, 'target_pro' => 0.0, 'ach' => 0.0, 'deals' => 0];
            }
            $map[$uid]['ach']   += (float)$ar->ach;
            $map[$uid]['deals'] += (int)$ar->deals;
        }

        return $map;
    }

    /**
     * Ambil daftar sesi bulanan Product Knowledge yang tersedia di periode dan keikutsertaan tiap karyawan.
     */
    private function _getPkSessionMetrics($semStart, $semEnd, array $accountMergeMap)
    {
        $sessions = [];
        $byUser   = [];
        if (!$this->db->table_exists('product_knowledge')) {
            return ['sessions' => $sessions, 'by_user' => $byUser];
        }

        $rows = $this->db->query("
            SELECT id_pengguna, DATE_FORMAT(bulan, '%Y-%m') AS ym, nilai
            FROM product_knowledge
            WHERE nilai IS NOT NULL AND nilai > 0
              AND bulan >= '{$semStart}' AND bulan <= '{$semEnd}'
        ")->result();

        $sessSet = [];
        foreach ($rows as $r) {
            if (empty($r->ym)) continue;
            $sessSet[$r->ym] = true;
            $uid = (int)$r->id_pengguna;
            if (isset($accountMergeMap[$uid])) $uid = (int)$accountMergeMap[$uid];
            if (!isset($byUser[$uid])) {
                $byUser[$uid] = ['months' => [], 'scores' => []];
            }
            $byUser[$uid]['months'][$r->ym] = true;
            $byUser[$uid]['scores'][]       = (float)$r->nilai;
        }
        $sessions = array_keys($sessSet);
        sort($sessions);

        return ['sessions' => $sessions, 'by_user' => $byUser];
    }

    /**
     * Bangun Leaderboard KPI Lengkap untuk periode semester atau bulan tertentu.
     */
    public function buildLeaderboard($smtInt, $yInt, array $targetReceiverIds = [], $bulanInt = null)
    {
        $bulanInt  = ($bulanInt !== null && is_numeric($bulanInt) && (int)$bulanInt >= 1 && (int)$bulanInt <= 12) ? (int)$bulanInt : null;
        $isMonthly = ($bulanInt !== null);
        $smtInt    = $isMonthly ? (($bulanInt <= 6) ? 1 : 2) : (((int)$smtInt === 1) ? 1 : 2);
        $yInt      = ((int)$yInt > 0) ? (int)$yInt : (int)date('Y');

        if ($isMonthly) {
            $mPad     = str_pad((string)$bulanInt, 2, '0', STR_PAD_LEFT);
            $lastDay  = (int)date('t', strtotime("{$yInt}-{$mPad}-01"));
            $semStart = "{$yInt}-{$mPad}-01";
            $semEnd   = "{$yInt}-{$mPad}-" . str_pad((string)$lastDay, 2, '0', STR_PAD_LEFT);
            $namaBulanList = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];
            $semLabel = 'Bulan ' . $namaBulanList[$bulanInt] . ' ' . $yInt;
        } else {
            $semStart = ($smtInt === 1) ? "{$yInt}-01-01" : "{$yInt}-07-01";
            $semEnd   = ($smtInt === 1) ? "{$yInt}-06-30" : "{$yInt}-12-31";
            $semLabel = ($smtInt === 1) ? "Semester 1 (Jan–Jun {$yInt})" : "Semester 2 (Jul–Des {$yInt})";
        }

        $accountMergeMap  = $this->getAccountMergeMap();
        $duplicateIds     = array_keys($accountMergeMap);
        $excludeMergedSql = !empty($duplicateIds) ? " AND p.pengguna_id NOT IN (" . implode(',', array_map('intval', $duplicateIds)) . ")" : "";

        $wherePeriodeTask = " AND t.created_at >= '{$semStart} 00:00:00' AND t.created_at <= '{$semEnd} 23:59:59'";
        $wherePeriodeNp   = " AND date >= '{$semStart}' AND date <= '{$semEnd}'";
        $wherePeriodeLap  = " AND tanggal >= '{$semStart}' AND tanggal <= '{$semEnd}'";
        $wherePeriodePk   = " AND bulan >= '{$semStart}' AND bulan <= '{$semEnd}'";

        $todayYmd        = date('Y-m-d');
        $absStart        = $semStart;
        $absFullEnd      = $semEnd;
        $absEnd          = ($absFullEnd > $todayYmd) ? $todayYmd : $absFullEnd;
        $currentSmt      = ((int)date('n') <= 6) ? 1 : 2;
        if ($isMonthly) {
            $spRefDate = ($yInt === (int)date('Y') && $bulanInt === (int)date('n')) ? $todayYmd : $semEnd;
        } else {
            $spRefDate = ($yInt === (int)date('Y') && $smtInt === $currentSmt) ? $todayYmd : $semEnd;
        }
        $wherePeriodeAbs = ($absEnd < $absStart)
            ? " AND 1 = 0"
            : " AND a.data_created >= '{$absStart} 00:00:00' AND a.data_created <= '{$absEnd} 23:59:59'";

        $holidaySet = [];
        if ($this->db->table_exists('absensi_config_libur')) {
            $libRows = $this->db->query("SELECT tgl FROM absensi_config_libur WHERE tgl >= '2020-01-01'")->result();
            foreach ($libRows as $lr) {
                if (!empty($lr->tgl)) {
                    $holidaySet[date('Y-m-d', strtotime($lr->tgl))] = true;
                }
            }
        }
        $firstAbsenMap      = $this->getFirstAbsenDateMap($todayYmd, $accountMergeMap);
        $evalScoreMap       = $this->getEvaluasiSemesterScoreMap($smtInt, $yInt, $accountMergeMap);
        $evalExistsInPeriod = !empty($evalScoreMap);
        $spCapMap           = $this->getActiveSpCapMap($semStart, $semEnd, $spRefDate, $accountMergeMap);
        $slaPenaltyMap      = $this->calculateApprovalSlaPenalties($semStart, $semEnd, $holidaySet, $accountMergeMap);
        $taskMetricsMap     = $this->_getTaskProyekMetricsMap($semStart, $semEnd, $todayYmd, $holidaySet, $accountMergeMap);
        $mktSalesMap        = $this->_getMarketingSalesMap($semStart, $semEnd, $absEnd, $yInt, $smtInt, $bulanInt, $accountMergeMap);
        $pkMetrics          = $this->_getPkSessionMetrics($semStart, $semEnd, $accountMergeMap);
        $pkSessionsList     = $pkMetrics['sessions'];
        $pkByUserMap        = $pkMetrics['by_user'];

        $caseNp  = "id_pengguna";
        $caseLap = "id_pengaju";
        $caseAbs = "a.pengguna_id";

        if (!empty($accountMergeMap)) {
            $whensNp  = "";
            $whensLap = "";
            $whensAbs = "";
            foreach ($accountMergeMap as $dupId => $targetId) {
                $dupId    = (int)$dupId;
                $targetId = (int)$targetId;
                $whensNp  .= "WHEN id_pengguna = {$dupId} THEN {$targetId} ";
                $whensLap .= "WHEN id_pengaju = {$dupId} THEN {$targetId} ";
                $whensAbs .= "WHEN a.pengguna_id = {$dupId} THEN {$targetId} ";
            }
            $caseNp  = "(CASE {$whensNp} ELSE id_pengguna END)";
            $caseLap = "(CASE {$whensLap} ELSE id_pengaju END)";
            $caseAbs = "(CASE {$whensAbs} ELSE a.pengguna_id END)";
        }

        $absLateMap = [];
        $lateRows = $this->db->query("
            SELECT {$caseAbs} AS id_pengguna,
                   DATE(a.data_created) AS abs_dt,
                   MIN(TIME_FORMAT(a.data_created, '%H:%i')) AS jam_masuk
            FROM absensi a
            WHERE (COALESCE(a.is_luar_radius, 0) = 0 OR a.acc_ga = 1)
              AND a.type_absen = 'masuk'
              AND LOWER(COALESCE(a.status_absen, '')) = 'terlambat'
              {$wherePeriodeAbs}
            GROUP BY {$caseAbs}, DATE(a.data_created)
            ORDER BY abs_dt DESC
        ")->result();
        foreach ($lateRows as $lr) {
            $absLateMap[(int)$lr->id_pengguna][] = [
                'tgl' => (string)$lr->abs_dt,
                'jam' => (string)$lr->jam_masuk,
            ];
        }

        // Akun sistem/jabatan generik & direksi dikecualikan agar tidak mengotori peringkat karyawan
        $systemExcludedIds = [1, 54, 55, 56, 58, 69, 70, 72, 74, 77, 79, 81, 83, 84, 86, 107, 110, 714];
        $allExcludedIds    = array_values(array_unique(array_merge(array_map('intval', $duplicateIds), $systemExcludedIds)));
        $excludeUsersSql   = !empty($allExcludedIds) ? " AND p.pengguna_id NOT IN (" . implode(',', $allExcludedIds) . ")" : "";

        $whereLapWeeks = ($absEnd < $semStart)
            ? " AND 1 = 0"
            : " AND tanggal >= '{$semStart}' AND tanggal <= '{$absEnd}'";

        $raw_leaderboard = $this->db->query("
            SELECT 
                p.pengguna_id,
                p.nama,
                p.jabatan,
                d.nama AS nama_divisi,
                COALESCE(np.avg_nilai_point, lap.avg_nilai_lap) AS avg_nilai_laporan,
                COALESCE(np.total_poin_laporan, 0) AS total_poin_laporan,
                COALESCE(lap.lap_weeks, 0) AS lap_weeks,
                COALESCE(lap.total_lap_rows, 0) AS total_lap_rows,
                COALESCE(abs_data.hari_hadir, 0) AS abs_hari_hadir,
                COALESCE(abs_data.hari_tepat, 0) AS abs_hari_tepat,
                COALESCE(abs_data.hari_terlambat, 0) AS abs_hari_terlambat,
                COALESCE(abs_data.hari_cuti, 0) AS abs_hari_cuti,
                COALESCE(abs_data.hari_sakit, 0) AS abs_hari_sakit,
                COALESCE(abs_data.hari_izin, 0) AS abs_hari_izin,
                COALESCE(abs_data.total_absen_rec, 0) AS abs_total_rec
            FROM pengguna p
            LEFT JOIN divisi d ON d.id_divisi = p.id_divisi
            LEFT JOIN (
                SELECT 
                    {$caseNp} AS id_pengguna,
                    COUNT(*) AS total_poin_laporan,
                    ROUND(AVG(
                        CASE 
                            WHEN (nilai_a IS NOT NULL AND nilai_a > 0 AND nilai_a <= 100) 
                                 AND (nilai_b IS NOT NULL AND nilai_b > 0 AND nilai_b <= 100) 
                            THEN (CAST(nilai_a AS DECIMAL(5,2)) + CAST(nilai_b AS DECIMAL(5,2))) / 2
                            WHEN (nilai_b IS NOT NULL AND nilai_b > 0 AND nilai_b <= 100) 
                            THEN CAST(nilai_b AS DECIMAL(5,2))
                            WHEN (nilai_a IS NOT NULL AND nilai_a > 0 AND nilai_a <= 100) 
                            THEN CAST(nilai_a AS DECIMAL(5,2))
                            ELSE NULL 
                        END
                    ), 1) AS avg_nilai_point
                FROM nilai_point
                WHERE 1=1 {$wherePeriodeNp}
                GROUP BY {$caseNp}
            ) np ON np.id_pengguna = p.pengguna_id
            LEFT JOIN (
                SELECT 
                    {$caseLap} AS id_pengaju,
                    COUNT(*) AS total_lap_rows,
                    COUNT(DISTINCT YEARWEEK(tanggal, 1)) AS lap_weeks,
                    ROUND(AVG(
                        CASE 
                            WHEN (nilai > 0 AND nilai <= 100) AND (nilai_b > 0 AND nilai_b <= 100) 
                            THEN (CAST(nilai AS DECIMAL(5,2)) + CAST(nilai_b AS DECIMAL(5,2))) / 2
                            WHEN (nilai_b > 0 AND nilai_b <= 100) 
                            THEN CAST(nilai_b AS DECIMAL(5,2))
                            WHEN (nilai > 0 AND nilai <= 100) 
                            THEN CAST(nilai AS DECIMAL(5,2))
                            ELSE NULL 
                        END
                    ), 1) AS avg_nilai_lap
                FROM laporan
                WHERE status != 3 {$whereLapWeeks}
                GROUP BY {$caseLap}
            ) lap ON lap.id_pengaju = p.pengguna_id
            LEFT JOIN (
                SELECT
                    id_pengguna,
                    SUM(is_hadir) AS hari_hadir,
                    SUM(is_tepat) AS hari_tepat,
                    SUM(is_telat) AS hari_terlambat,
                    SUM(is_cuti) AS hari_cuti,
                    SUM(CASE WHEN is_hadir = 0 AND is_sakit = 1 THEN 1 ELSE 0 END) AS hari_sakit,
                    SUM(CASE WHEN is_hadir = 0 AND is_sakit = 0 AND is_izin = 1 THEN 1 ELSE 0 END) AS hari_izin,
                    SUM(rec_cnt) AS total_absen_rec
                FROM (
                    SELECT
                        {$caseAbs} AS id_pengguna,
                        DATE(a.data_created) AS abs_dt,
                        MAX(CASE WHEN a.type_absen = 'masuk' OR LOWER(COALESCE(a.type_absen, '')) = 'cuti' OR LOWER(COALESCE(a.status_absen, '')) = 'cuti' THEN 1 ELSE 0 END) AS is_hadir,
                        MAX(CASE WHEN a.type_absen = 'masuk' AND (LOWER(COALESCE(a.status_absen, '')) IN ('tepat_waktu', 'tepat waktu', 'dinas', 'tepat_waktu (dinas)') OR LOWER(COALESCE(a.status_absen, '')) LIKE 'tepat_waktu%') THEN 1 ELSE 0 END) AS is_tepat,
                        MAX(CASE WHEN a.type_absen = 'masuk' AND LOWER(COALESCE(a.status_absen, '')) = 'terlambat' THEN 1 ELSE 0 END) AS is_telat,
                        MAX(CASE WHEN LOWER(COALESCE(a.type_absen, '')) = 'cuti' OR LOWER(COALESCE(a.status_absen, '')) = 'cuti' THEN 1 ELSE 0 END) AS is_cuti,
                        MAX(CASE WHEN LOWER(COALESCE(a.status_absen, '')) = 'sakit' THEN 1 ELSE 0 END) AS is_sakit,
                        MAX(CASE WHEN LOWER(COALESCE(a.status_absen, '')) = 'izin' THEN 1 ELSE 0 END) AS is_izin,
                        COUNT(*) AS rec_cnt
                    FROM absensi a
                    WHERE (COALESCE(a.is_luar_radius, 0) = 0 OR a.acc_ga = 1)
                      {$wherePeriodeAbs}
                    GROUP BY {$caseAbs}, DATE(a.data_created)
                ) abs_day
                GROUP BY id_pengguna
            ) abs_data ON abs_data.id_pengguna = p.pengguna_id
            WHERE p.status = 1 AND p.is_active = 1 {$excludeUsersSql}
        ")->result();

        // Pass 1: saring peserta aktif & hitung rata-rata Laporan per divisi untuk kalibrasi bias penilai (70% absolut + 30% relatif divisi)
        $eligibleRows = [];
        $divLapVals   = [];
        $allLapVals   = [];

        foreach ($raw_leaderboard as $lb) {
            $uid        = (int)$lb->pengguna_id;
            $divProfile = $this->resolveDivisionProfile($lb->nama_divisi, $lb->nama, $lb->jabatan);
            $divKey     = $divProfile['divisi'];
            // Kecualikan divisi Security dan Pak Afrianto (ID 37) dari Leaderboard KPI
            if ($divKey === 'Security' || $uid === 37 || stripos((string)$lb->nama, 'afrianto') !== false) {
                continue;
            }
            $hasActivity = (
                (int)$lb->abs_total_rec > 0
                || isset($taskMetricsMap[$uid])
                || $lb->avg_nilai_laporan !== null
                || (int)$lb->lap_weeks > 0
                || isset($pkByUserMap[$uid])
                || isset($mktSalesMap[$uid])
                || isset($evalScoreMap[$uid])
            );
            if (!$hasActivity) {
                continue;
            }
            $lb->_divProfile = $divProfile;
            $eligibleRows[]  = $lb;

            if ($lb->avg_nilai_laporan !== null && $divKey !== 'Helper') {
                $val = (float)$lb->avg_nilai_laporan;
                $divLapVals[$divKey][] = $val;
                $allLapVals[]          = $val;
            }
        }

        $companyAvgLap = !empty($allLapVals) ? round(array_sum($allLapVals) / count($allLapVals), 2) : 85.0;
        $divAvgLap     = [];
        foreach ($divLapVals as $dk => $vals) {
            $divAvgLap[$dk] = (count($vals) >= 2) ? round(array_sum($vals) / count($vals), 2) : $companyAvgLap;
        }

        // Pass 2: hitung skor Fair KPI v2 (setiap pilar utuh 0-100, dibobot matriks 10 divisi)
        $leaderboard   = [];
        $myCombinedKpi = null;

        foreach ($eligibleRows as $lb) {
            $uid        = (int)$lb->pengguna_id;
            $divProfile = $lb->_divProfile;
            $divKey     = $divProfile['divisi'];
            $w          = $divProfile['weights'];
            unset($lb->_divProfile);

            $wTask           = (float)($w['task'] ?? 0.0);
            $wLap            = (float)($w['lap']  ?? 0.0);
            $wTaskLap        = round($wTask + $wLap, 4);
            $w['task_lap']   = $wTaskLap;
            $useTask         = ($wTask > 0);
            $useLap          = ($wLap > 0);
            $useTaskLap      = ($wTaskLap > 0);
            $usePk           = ($w['pk'] > 0 && !empty($pkSessionsList));
            $useAbs          = ($w['abs'] > 0);
            $useSp           = ($w['sp'] > 0);
            $useEval         = ($w['eval'] > 0);
            $isExemptTaskLap = !$useTaskLap;
            $isExemptTask    = !$useTask;
            $isExemptLap     = !$useLap;
            $isExemptPk      = ($w['pk'] <= 0);

            $userAbsStart = $absStart;
            if (isset($firstAbsenMap[$uid]) && $firstAbsenMap[$uid] > $userAbsStart && $firstAbsenMap[$uid] <= $absEnd) {
                $userAbsStart = $firstAbsenMap[$uid];
            }
            $hariKerjaElapsed   = $this->countEffectiveWorkdays($userAbsStart, $absEnd, $holidaySet);
            $mingguKerjaElapsed = max(1, $this->countEffectiveWorkWeeks($userAbsStart, $absEnd, $holidaySet));

            // --- 1. PILAR TASK PROYEK (50% Kualitas berbobot prioritas + 50% Beban Kerja - Overdue) ---
            $ts = isset($taskMetricsMap[$uid]) ? $taskMetricsMap[$uid] : [
                'total_task' => 0, 'own_done' => 0, 'own_active' => 0, 'own_ontime' => 0, 'own_unverified' => 0,
                'own_w_sum' => 0.0, 'own_star_w' => 0.0, 'own_credits' => 0.0,
                'del_total' => 0, 'del_done' => 0, 'del_w_sum' => 0.0, 'del_star_w' => 0.0, 'del_credits' => 0.0,
                'overdue_active' => 0,
            ];
            $baseTargetTask   = $isMonthly ? 1.0 : 6.0;
            $targetTaskCr     = ($hariKerjaElapsed > 0)
                ? max(1.0, min($baseTargetTask, (float)round($hariKerjaElapsed / 20)))
                : $baseTargetTask;
            $effectiveTaskCr  = round($ts['own_credits'] + $ts['del_credits'], 2);
            $hasOwnTask       = ($useTask && $ts['own_done'] > 0 && $ts['own_w_sum'] > 0);
            $hasDelegasiTask  = ($useTask && $ts['del_done'] > 0 && $ts['del_w_sum'] > 0);
            $hasTask          = ($hasOwnTask || $hasDelegasiTask);

            // Anti konflik kepentingan: bila ada eksekusi pribadi, mutu 100% dari eksekusi pribadi
            if ($hasOwnTask) {
                $taskQualStar = $ts['own_star_w'] / $ts['own_w_sum'];
            } elseif ($hasDelegasiTask) {
                $taskQualStar = $ts['del_star_w'] / $ts['del_w_sum'];
            } else {
                $taskQualStar = 0.0;
            }
            $taskQualPct   = $hasTask ? round(($taskQualStar / 5.0) * 100.0, 1) : 0.0;
            // Skala beban murni di dalam persenan pilar Task (0..target => 0..85%, target..2x target => 85..100% jika mutu >= 4.0)
            if (!$hasTask || $effectiveTaskCr <= 0) {
                $taskLoadPct = 0.0;
            } elseif ($effectiveTaskCr <= $targetTaskCr) {
                $taskLoadPct = round(($effectiveTaskCr / $targetTaskCr) * 85.0, 1);
            } else {
                $extraFrac   = min(1.0, ($effectiveTaskCr - $targetTaskCr) / $targetTaskCr);
                $taskLoadPct = ($taskQualStar >= 4.0) ? round(85.0 + ($extraFrac * 15.0), 1) : 85.0;
            }
            $overduePenPts = min(15.0, $ts['overdue_active'] * 3.0);
            $skorTask      = $hasTask ? max(0.0, round((0.50 * $taskQualPct) + (0.50 * $taskLoadPct) - $overduePenPts, 1)) : null;
            // Tidak ada bonus poin mentah di luar persenan divisi agar bobot 100% tidak bocor/overpower
            $extraTasks    = ($hasTask && $taskQualStar >= 4.0 && $effectiveTaskCr > $targetTaskCr)
                ? round($effectiveTaskCr - $targetTaskCr, 1)
                : 0.0;
            $taskBonusPts  = 0.0;

            // --- 2. PILAR LAPORAN MINGGUAN / TARGET PENJUALAN MARKETING ---
            $lapWeeksDone  = (int)$lb->lap_weeks;
            $lapCompliance = min(100.0, round(($lapWeeksDone / $mingguKerjaElapsed) * 100.0, 1));
            $rawAvgLap     = ($lb->avg_nilai_laporan !== null) ? round((float)$lb->avg_nilai_laporan, 1) : null;
            $divLapBase    = isset($divAvgLap[$divKey]) ? $divAvgLap[$divKey] : $companyAvgLap;
            $calAvgLap     = null;
            if ($rawAvgLap !== null) {
                $relScore  = max(0.0, min(100.0, $companyAvgLap + ($rawAvgLap - $divLapBase)));
                $calAvgLap = round((0.70 * $rawAvgLap) + (0.30 * $relScore), 1);
            }

            $mktInfo      = ($divKey === 'Marketing' && isset($mktSalesMap[$uid])) ? $mktSalesMap[$uid] : null;
            $hasMktTarget = ($mktInfo !== null && $mktInfo['target_pro'] > 0);
            $salesPct     = $hasMktTarget ? min(100.0, round(($mktInfo['ach'] / $mktInfo['target_pro']) * 100.0, 1)) : null;

            $lapMode = 'laporan';
            $hasLap  = false;
            $skorLap = null;
            if (!$useLap) {
                $lapMode = 'exempt';
            } elseif ($hasMktTarget && $lapWeeksDone === 0 && $rawAvgLap === null) {
                // Marketing lapangan dengan target penjualan menggantikan Laporan Mingguan
                $lapMode = 'sales';
                $skorLap = $salesPct;
                $hasLap  = true;
            } else {
                $lapPure = null;
                if ($calAvgLap !== null) {
                    $lapPure = round((0.30 * $lapCompliance) + (0.70 * $calAvgLap), 1);
                    $hasLap  = true;
                } elseif ($lapWeeksDone > 0) {
                    // Karyawan sudah rutin lapor tapi penilai belum sempat menilai -> jangan dihukum 0
                    $lapMode = 'pending_grade';
                    $lapPure = min(75.0, $lapCompliance);
                    $hasLap  = true;
                }
                if ($hasMktTarget && $lapPure !== null) {
                    $lapMode = 'sales_lap';
                    $skorLap = round((0.70 * $salesPct) + (0.30 * $lapPure), 1);
                } else {
                    $skorLap = $lapPure;
                }
            }

            // Ringkasan gabungan berbobot Task & Laporan (untuk kolom ringkas & ekspor; komponen kosong dihitung 0)
            $hasTaskLap = ($useTaskLap && ($hasTask || $hasLap));
            if ($useTaskLap) {
                $skorTaskLap = round(((($hasTask ? (float)$skorTask : 0.0) * $wTask) + (($hasLap ? (float)$skorLap : 0.0) * $wLap)) / $wTaskLap, 1);
            } else {
                $skorTaskLap = null;
            }

            // --- 3. PILAR PRODUCT KNOWLEDGE (30% Partisipasi Prorata + 70% Nilai Rata-rata) ---
            $pkTakenCnt = 0;
            $pkEligCnt  = 0;
            $pkAvgRaw   = null;
            $pkPartPct  = 0.0;
            $hasPk      = false;
            $skorPk     = null;
            if ($usePk) {
                $joinDay   = (int)date('j', strtotime($userAbsStart));
                $startYm   = ($joinDay > 15)
                    ? date('Y-m', strtotime($userAbsStart . ' +1 month'))
                    : date('Y-m', strtotime($userAbsStart));
                $eligList  = array_filter($pkSessionsList, function ($ym) use ($startYm) { return $ym >= $startYm; });
                $pkEligCnt = count($eligList);
                if ($pkEligCnt > 0) {
                    $pkData     = isset($pkByUserMap[$uid]) ? $pkByUserMap[$uid] : ['months' => [], 'scores' => []];
                    $pkTakenCnt = count($pkData['months']);
                    $pkPartPct  = min(100.0, round(($pkTakenCnt / $pkEligCnt) * 100.0, 1));
                    if (!empty($pkData['scores'])) {
                        $pkAvgRaw = round(array_sum($pkData['scores']) / count($pkData['scores']), 1);
                        $skorPk   = round((0.30 * $pkPartPct) + (0.70 * $pkAvgRaw), 1);
                        $hasPk    = true;
                    } else {
                        $skorPk   = 0.0;
                    }
                }
            }

            // --- 4. PILAR ABSENSI (60% Kehadiran Efektif + 40% Ketepatan Waktu, tanpa hitung ganda) ---
            $absHadir     = (int)$lb->abs_hari_hadir;
            $absTepat     = (int)$lb->abs_hari_tepat;
            $absTerlambat = (int)$lb->abs_hari_terlambat;
            $absCuti      = (int)$lb->abs_hari_cuti;
            $absSakit     = (int)$lb->abs_hari_sakit;
            $absIzin      = (int)$lb->abs_hari_izin;
            $absTotalRec  = (int)$lb->abs_total_rec;

            $hasAbs     = ($useAbs && $hariKerjaElapsed > 0 && $absTotalRec > 0);
            $absCovPct  = 0.0;
            $absOnTPct  = 0.0;
            $skorAbs    = null;
            if ($hasAbs) {
                $hadirEfektif = min((float)$hariKerjaElapsed, $absHadir + ($absSakit * 0.75) + ($absIzin * 0.50));
                $absCovPct    = round(($hadirEfektif / $hariKerjaElapsed) * 100.0, 1);
                $absOnTPct    = max(0.0, round(100.0 - (($absTerlambat / $hariKerjaElapsed) * 300.0), 1));
                $skorAbs      = round((0.60 * $absCovPct) + (0.40 * $absOnTPct), 1);
            }

            // --- 5. EVALUASI SEMESTER & SP ---
            $evalInfo  = isset($evalScoreMap[$uid]) ? $evalScoreMap[$uid] : null;
            $hasEval   = ($useEval && $evalInfo !== null && $evalInfo['skor'] !== null);
            $skorEval  = $hasEval ? round((float)$evalInfo['skor'], 1) : null;
            $evalLabel = $hasEval ? $evalInfo['label'] : null;

            $spInfo  = isset($spCapMap[$uid]) ? $spCapMap[$uid] : null;
            $spLevel = $spInfo ? (int)$spInfo['level'] : 0;
            $spCap   = $spInfo ? (int)$spInfo['cap'] : 100;
            $skorSp  = (float)$spCap; // SP 0=100, SP 1=80, SP 2=60, SP 3=40
            $spLabel = $spInfo ? $spInfo['label'] : 'SP 0';
            $spKode  = $spInfo ? $spInfo['kode'] : '';
            $spAkhir = $spInfo ? $spInfo['tgl_akhir'] : '';

            // --- AGREGASI SKOR DASAR BERBOBOT DIVISI (NORMALISASI PILAR AKTIF = 100%) ---
            $pillarDefs = [];
            if ($useTask) {
                $pillarDefs[] = ['active' => true,     'score' => ($hasTask ? (float)$skorTask : 0.0), 'weight' => $wTask,      'label' => 'Task'];
            }
            if ($useLap) {
                $pillarDefs[] = ['active' => true,     'score' => ($hasLap ? (float)$skorLap : 0.0),   'weight' => $wLap,       'label' => 'Lap'];
            }
            if ($usePk && $pkEligCnt > 0) {
                $pillarDefs[] = ['active' => true,     'score' => (float)$skorPk,      'weight' => $w['pk'],       'label' => 'PK'];
            }
            if ($useAbs && $hasAbs) {
                $pillarDefs[] = ['active' => true,     'score' => (float)$skorAbs,     'weight' => $w['abs'],      'label' => 'Abs'];
            }
            if ($useSp) {
                $pillarDefs[] = ['active' => true,     'score' => (float)$skorSp,      'weight' => $w['sp'],       'label' => 'SP'];
            }
            if ($useEval && $hasEval) {
                $pillarDefs[] = ['active' => true,     'score' => (float)$skorEval,    'weight' => $w['eval'],     'label' => 'Eval'];
            }

            $hasAnyWorkData = ($hasTask || $hasLap || $hasPk || $hasAbs || $hasEval);
            $weightSum      = 0.0;
            foreach ($pillarDefs as $pd) {
                if ($pd['active']) $weightSum += $pd['weight'];
            }

            if ($hasAnyWorkData && $weightSum > 0) {
                $baseScore = 0.0;
                $parts     = [];
                foreach ($pillarDefs as $pd) {
                    if (!$pd['active']) continue;
                    $baseScore += $pd['score'] * ($pd['weight'] / $weightSum);
                    $wPctVal    = round($pd['weight'] * 100, 1);
                    $wPctStr    = (fmod($wPctVal, 1.0) == 0.0) ? (string)(int)$wPctVal : (string)$wPctVal;
                    $parts[]    = $wPctStr . '% ' . $pd['label'];
                }
                $skorFormula = round($baseScore, 1);
                $statusNilai = ($useEval && $evalExistsInPeriod && !$hasEval) ? 'parsial_no_eval' : 'lengkap';
                $komposisi   = implode(' + ', $parts) . ' [' . $divKey . ']';
                $isEligiblePodium = ($spLevel === 0 && $absHadir >= ($isMonthly ? 5 : 10));
            } else {
                $skorFormula      = null;
                $statusNilai      = 'belum_dinilai';
                $komposisi        = 'Belum Ada Nilai [' . $divKey . ']';
                $isEligiblePodium = false;
            }

            // --- PENALTI SLA APPROVAL BERBASIS ON-TIME RATE ---
            $slaInfo       = isset($slaPenaltyMap[$uid]) ? $slaPenaltyMap[$uid] : null;
            $slaTotalDocs  = $slaInfo ? (int)$slaInfo['total_docs'] : 0;
            $slaOntimeRate = $slaInfo ? (float)$slaInfo['ontime_rate'] : 100.0;
            $slaPenaltyPts = $slaInfo ? (float)$slaInfo['penalty_pts'] : 0.0;
            $slaLate1d     = $slaInfo ? (int)$slaInfo['late_count_1d'] : 0;
            $slaLate2d     = $slaInfo ? (int)$slaInfo['late_count_2d'] : 0;
            $slaTotalLate  = $slaInfo ? (int)$slaInfo['total_late'] : 0;
            $slaIncidents  = $slaInfo ? $slaInfo['incidents'] : [];

            if ($skorFormula !== null) {
                $skorAkhirRaw = min(100.0, max(0.0, round($skorFormula + $taskBonusPts - $slaPenaltyPts, 1)));
                // SP hanya memengaruhi nilai pada pilar SP sesuai bobot divisi, bukan plafon batas maksimal Skor Akhir
                $skorAkhir    = $skorAkhirRaw;
                $isCappedSp   = false;
            } else {
                $skorAkhirRaw = null;
                $skorAkhir    = null;
                $isCappedSp   = false;
            }

            $ratingAgregat = $skorAkhir !== null ? round(($skorAkhir / 100) * 5, 2) : 0;

            if ($skorAkhir === null) {
                $grade = '-'; $gradeLabel = 'Belum Dinilai'; $gradeBadge = 'badge-secondary'; $gradeColor = '#64748b';
            } elseif ($skorAkhir >= 85) {
                $grade = 'A'; $gradeLabel = 'Sangat Baik'; $gradeBadge = 'badge-success'; $gradeColor = '#16a34a';
            } elseif ($skorAkhir >= 75) {
                $grade = 'B'; $gradeLabel = 'Baik'; $gradeBadge = 'badge-primary'; $gradeColor = '#2563eb';
            } elseif ($skorAkhir >= 65) {
                $grade = 'C'; $gradeLabel = 'Cukup'; $gradeBadge = 'badge-warning'; $gradeColor = '#d97706';
            } else {
                $grade = 'D'; $gradeLabel = 'Kurang (PIP)'; $gradeBadge = 'badge-danger'; $gradeColor = '#dc2626';
            }

            // Kompatibilitas properti untuk seluruh view (Dashboard Podium, Profil Pengguna, Tabel Leaderboard)
            $lb->total_task            = (int)$ts['total_task'];
            $lb->task_selesai          = (int)$ts['own_done'];
            $lb->task_aktif            = (int)$ts['own_active'];
            $lb->task_ontime           = (int)$ts['own_ontime'];
            $lb->task_unverified       = (int)$ts['own_unverified'];
            $lb->task_overdue_active   = (int)$ts['overdue_active'];
            $lb->avg_bintang           = $hasTask ? round($taskQualStar, 2) : null;
            $lb->divisi_kpi            = $divKey;
            $lb->bobot_divisi          = $w;
            $lb->is_exempt_task_lap    = $isExemptTaskLap;
            $lb->is_exempt_task        = $isExemptTask;
            $lb->is_exempt_lap         = $isExemptLap;
            $lb->is_exempt_pk          = $isExemptPk;
            $lb->skor_task_lap         = $skorTaskLap;
            $lb->vol_task_lap          = $taskLoadPct;
            $lb->target_vol_task       = $targetTaskCr;
            $lb->target_vol_lap        = $mingguKerjaElapsed;
            $lb->lap_weeks_done        = $lapWeeksDone;
            $lb->lap_mode              = $lapMode;
            $lb->lap_raw_avg           = $rawAvgLap;
            $lb->lap_cal_avg           = $calAvgLap;
            $lb->lap_div_avg           = $divLapBase;
            $lb->lap_company_avg       = $companyAvgLap;
            $lb->mkt_target_pro        = $hasMktTarget ? round($mktInfo['target_pro'], 0) : 0;
            $lb->mkt_achievement       = $hasMktTarget ? round($mktInfo['ach'], 0) : 0;
            $lb->mkt_deals             = $hasMktTarget ? (int)$mktInfo['deals'] : 0;
            $lb->delegasi_total        = (int)$ts['del_total'];
            $lb->delegasi_selesai      = (int)$ts['del_done'];
            $lb->effective_task_vol    = $effectiveTaskCr;
            $lb->extra_tasks           = $extraTasks;
            $lb->task_bonus_pts        = $taskBonusPts;
            $lb->skor_task             = $skorTask;
            $lb->skor_lap              = $skorLap;
            $lb->skor_pk               = $skorPk;
            $lb->pk_taken_cnt          = $pkTakenCnt;
            $lb->pk_elig_cnt           = $pkEligCnt;
            $lb->pk_part_pct           = $pkPartPct;
            $lb->avg_nilai_pk          = $pkAvgRaw;
            $lb->total_pk              = $pkTakenCnt;
            $lb->skor_abs              = $skorAbs;
            $lb->abs_cov_pct           = $absCovPct;
            $lb->abs_ontime_pct        = $absOnTPct;
            $lb->abs_hari_hadir        = $absHadir;
            $lb->abs_hari_tepat        = $absTepat;
            $lb->abs_hari_terlambat    = $absTerlambat;
            $lb->abs_hari_cuti         = $absCuti;
            $lb->abs_hari_sakit        = $absSakit;
            $lb->abs_hari_izin         = $absIzin;
            $lb->abs_hari_kerja        = $hariKerjaElapsed;
            $lb->skor_sp               = $skorSp;
            $lb->skor_eval             = $skorEval;
            $lb->eval_label            = $evalLabel;
            $lb->sp_level              = $spLevel;
            $lb->sp_cap                = $spCap;
            $lb->sp_label              = $spLabel;
            $lb->sp_kode               = $spKode;
            $lb->sp_akhir              = $spAkhir;
            $lb->skor_mutu             = $skorFormula;
            $lb->skor_prod             = $taskLoadPct;
            $lb->skor_formula          = $skorFormula;
            $lb->sla_total_docs        = $slaTotalDocs;
            $lb->sla_ontime_rate       = $slaOntimeRate;
            $lb->sla_penalty_pts       = $slaPenaltyPts;
            $lb->sla_late_1d           = $slaLate1d;
            $lb->sla_late_2d           = $slaLate2d;
            $lb->sla_total_late        = $slaTotalLate;
            $lb->sla_incidents         = $slaIncidents;
            $lb->skor_akhir_raw        = $skorAkhirRaw;
            $lb->skor_akhir            = $skorAkhir;
            $lb->is_capped_sp          = $isCappedSp;
            $lb->rating_agregat        = $ratingAgregat;
            $lb->grade                 = $grade;
            $lb->grade_label           = $gradeLabel;
            $lb->grade_badge           = $gradeBadge;
            $lb->grade_color           = $gradeColor;
            $lb->komposisi             = $komposisi;
            $lb->status_nilai          = $statusNilai;
            $lb->completeness_tier     = ($skorAkhir !== null) ? 10 : 0;
            $lb->is_eligible_podium    = $isEligiblePodium;

            // Rincian transparan untuk modal detail per karyawan
            $lb->kpi_breakdown = [
                'nama'             => (string)$lb->nama,
                'jabatan'          => (string)($lb->jabatan ?: '-'),
                'divisi'           => $divKey,
                'weights'          => $w,
                'skor_akhir'       => $skorAkhir,
                'skor_akhir_raw'   => $skorAkhirRaw,
                'skor_formula'     => $skorFormula,
                'grade'            => $grade,
                'grade_label'      => $gradeLabel,
                'task'             => [
                    'skor'         => $skorTask,
                    'qual_pct'     => $taskQualPct,
                    'qual_star'    => round($taskQualStar, 2),
                    'load_pct'     => $taskLoadPct,
                    'own_done'     => (int)$ts['own_done'],
                    'own_credits'  => round($ts['own_credits'], 2),
                    'del_done'     => (int)$ts['del_done'],
                    'del_credits'  => round($ts['del_credits'], 2),
                    'eff_credits'  => $effectiveTaskCr,
                    'target_cr'    => $targetTaskCr,
                    'unverified'   => (int)$ts['own_unverified'],
                    'overdue'      => (int)$ts['overdue_active'],
                    'overdue_pen'  => $overduePenPts,
                    'bonus_pts'    => $taskBonusPts,
                    'extra_cr'     => $extraTasks,
                ],
                'laporan'          => [
                    'mode'         => $lapMode,
                    'skor'         => $skorLap,
                    'weeks_done'   => $lapWeeksDone,
                    'weeks_target' => $mingguKerjaElapsed,
                    'comp_pct'     => $lapCompliance,
                    'raw_avg'      => $rawAvgLap,
                    'cal_avg'      => $calAvgLap,
                    'div_avg'      => $divLapBase,
                    'company_avg'  => $companyAvgLap,
                    'mkt_target'   => $lb->mkt_target_pro,
                    'mkt_ach'      => $lb->mkt_achievement,
                    'mkt_deals'    => $lb->mkt_deals,
                ],
                'pk'               => [
                    'exempt'       => $isExemptPk,
                    'skor'         => $skorPk,
                    'taken'        => $pkTakenCnt,
                    'eligible'     => $pkEligCnt,
                    'part_pct'     => $pkPartPct,
                    'avg_raw'      => $pkAvgRaw,
                ],
                'absensi'          => [
                    'skor'         => $skorAbs,
                    'hadir'        => $absHadir,
                    'sakit'        => $absSakit,
                    'izin'         => $absIzin,
                    'cuti'         => $absCuti,
                    'telat'        => $absTerlambat,
                    'hari_kerja'   => $hariKerjaElapsed,
                    'cov_pct'      => $absCovPct,
                    'ontime_pct'   => $absOnTPct,
                    'late_dates'   => isset($absLateMap[$uid]) ? $absLateMap[$uid] : [],
                ],
                'sla'              => [
                    'total_docs'   => $slaTotalDocs,
                    'total_late'   => $slaTotalLate,
                    'ontime_rate'  => $slaOntimeRate,
                    'penalty_pts'  => $slaPenaltyPts,
                    'incidents'    => $slaIncidents,
                ],
                'sp'               => [
                    'level'        => $spLevel,
                    'label'        => $spLabel,
                    'skor'         => $skorSp,
                    'cap'          => $spCap,
                    'kode'         => $spKode,
                    'akhir'        => $spAkhir,
                    'is_capped'    => $isCappedSp,
                ],
                'eval'             => [
                    'skor'         => $skorEval,
                    'label'        => $evalLabel,
                ],
            ];

            if (!empty($targetReceiverIds) && in_array($uid, $targetReceiverIds, true)) {
                $myCombinedKpi = $lb;
            }

            $leaderboard[] = $lb;
        }

        // Urut murni berdasarkan Skor Akhir DESC (tanpa jurang completeness_tier sehingga SP 3 tidak pernah di atas SP 0)
        usort($leaderboard, function ($a, $b) {
            if ($a->skor_akhir === null && $b->skor_akhir === null) return 0;
            if ($a->skor_akhir === null) return 1;
            if ($b->skor_akhir === null) return -1;

            if ($a->skor_akhir != $b->skor_akhir) {
                return ($b->skor_akhir < $a->skor_akhir) ? -1 : 1;
            }
            if ($a->skor_akhir_raw != $b->skor_akhir_raw) {
                return ($b->skor_akhir_raw < $a->skor_akhir_raw) ? -1 : 1;
            }
            if ($a->effective_task_vol != $b->effective_task_vol) {
                return ($b->effective_task_vol < $a->effective_task_vol) ? -1 : 1;
            }
            return ($b->skor_abs <=> $a->skor_abs);
        });

        // Hitung peringkat internal per divisi (#1 Teknisi, #1 Support, dst.) untuk perbandingan apple-to-apple
        $divCounters = [];
        $divTotals   = [];
        foreach ($leaderboard as $item) {
            if ($item->skor_akhir === null) continue;
            $dk = (string)$item->divisi_kpi;
            $divTotals[$dk] = ($divTotals[$dk] ?? 0) + 1;
        }
        foreach ($leaderboard as $item) {
            if ($item->skor_akhir === null) {
                $item->rank_divisi  = null;
                $item->total_divisi = 0;
                continue;
            }
            $dk = (string)$item->divisi_kpi;
            $divCounters[$dk]   = ($divCounters[$dk] ?? 0) + 1;
            $item->rank_divisi  = $divCounters[$dk];
            $item->total_divisi = $divTotals[$dk];
            $item->kpi_breakdown['rank_divisi']  = $item->rank_divisi;
            $item->kpi_breakdown['total_divisi'] = $item->total_divisi;
        }

        return [
            'leaderboard' => $leaderboard,
            'my_combined' => $myCombinedKpi,
            'sem_start'   => $semStart,
            'sem_end'     => $semEnd,
            'sem_label'   => $semLabel,
            'semester'    => $smtInt,
            'bulan'       => $bulanInt,
            'is_monthly'  => $isMonthly,
            'tahun'       => $yInt,
        ];
    }

    /**
     * Resolve semester & tahun default apabila belum diberikan.
     */
    private function _resolveDefaultPeriod($smtInt = null, $yInt = null)
    {
        if ($smtInt === null) {
            $smtInt = ((int)date('n') <= 6) ? 1 : 2;
        }
        if ($yInt === null) {
            $yInt = (int)date('Y');
        }
        return [((int)$smtInt === 1) ? 1 : 2, (int)$yInt];
    }

    /**
     * Cari peringkat, baris user, serta selisih poin ke peringkat di atasnya pada daftar terperingkat.
     */
    private function _findUserPositionInScoredList(array $scoredList, array $targetIds)
    {
        $rank       = 0;
        $userRow    = null;
        $gapToAbove = null;
        $aboveName  = '';

        foreach ($scoredList as $idx => $item) {
            if (in_array((int)$item->pengguna_id, $targetIds, true)) {
                $rank    = $idx + 1;
                $userRow = $item;
                if ($idx > 0) {
                    $prev       = $scoredList[$idx - 1];
                    $gapToAbove = max(0.0, (float)$prev->skor_akhir - (float)$item->skor_akhir);
                    $aboveName  = (string)($prev->nama ?? '');
                }
                break;
            }
        }

        return [
            'rank'         => $rank,
            'row'          => $userRow,
            'gap_to_above' => $gapToAbove,
            'above_name'   => $aboveName,
        ];
    }

    /**
     * Ekstrak daftar peserta terperingkat + posisi karyawan target dari bundle leaderboard.
     */
    private function _extractSummaryFromBundle(array $bundle, array $targetIds)
    {
        $lbList     = $bundle['leaderboard'];
        $scoredList = [];
        foreach ($lbList as $item) {
            if ($item->skor_akhir !== null) {
                $scoredList[] = $item;
            }
        }

        $pos     = $this->_findUserPositionInScoredList($scoredList, $targetIds);
        $userRow = ($pos['row'] !== null) ? $pos['row'] : $bundle['my_combined'];

        return [
            'scored_list'  => $scoredList,
            'rank'         => $pos['rank'],
            'total_ranked' => count($scoredList),
            'total_all'    => count($lbList),
            'row'          => $userRow,
            'gap_to_above' => $pos['gap_to_above'],
            'above_name'   => $pos['above_name'],
            'sem_label'    => $bundle['sem_label'],
            'semester'     => $bundle['semester'],
            'tahun'        => $bundle['tahun'],
        ];
    }

    /**
     * Resolve target IDs, periode default, lalu ekstrak ringkasan bundle untuk satu karyawan.
     */
    private function _buildSummaryForUser($penggunaId, $smtInt = null, $yInt = null)
    {
        list($smtInt, $yInt) = $this->_resolveDefaultPeriod($smtInt, $yInt);

        $targetIds = $this->resolveUserIds((int)$penggunaId);
        $bundle    = $this->buildLeaderboard($smtInt, $yInt, $targetIds);
        $summary   = $this->_extractSummaryFromBundle($bundle, $targetIds);
        $summary['target_ids'] = $targetIds;
        return $summary;
    }

    /**
     * Path file cache ringan (per semester/tahun) untuk Podium Dashboard Home.
     */
    private function _getDashboardCacheFilePath($smtInt, $yInt)
    {
        $cacheDir = (defined('APPPATH') && is_dir(APPPATH . 'cache') && is_writable(APPPATH . 'cache'))
            ? rtrim(APPPATH . 'cache', '/\\')
            : rtrim(sys_get_temp_dir(), '/\\');
        return $cacheDir . DIRECTORY_SEPARATOR . 'kpi_dash_podium_v11_' . (int)$yInt . '_s' . (int)$smtInt . '.json';
    }

    /**
     * Baca cache JSON Podium Dashboard jika masih valid (tanggal hari ini & belum melewati TTL).
     */
    private function _readDashboardPodiumCache($smtInt, $yInt, $ttlSec = 600)
    {
        $file = $this->_getDashboardCacheFilePath($smtInt, $yInt);
        if (!is_file($file)) {
            return null;
        }
        $raw = @file_get_contents($file);
        if ($raw === false || $raw === '') {
            return null;
        }
        $data = @json_decode($raw, true);
        if (!is_array($data) || empty($data['generated_date']) || empty($data['generated_at'])) {
            return null;
        }
        if ($data['generated_date'] !== date('Y-m-d')) {
            return null;
        }
        if ((time() - (int)$data['generated_at']) > (int)$ttlSec) {
            return null;
        }
        if (!isset($data['items']) || !is_array($data['items'])) {
            return null;
        }
        return $data;
    }

    /**
     * Simpan daftar ringkas terperingkat ke file cache Podium Dashboard secara atomik.
     */
    private function _writeDashboardPodiumCache($smtInt, $yInt, array $summary)
    {
        $slimItems = [];
        foreach ($summary['scored_list'] as $item) {
            $slimItems[] = [
                'pengguna_id'    => (int)$item->pengguna_id,
                'nama'           => (string)($item->nama ?? ''),
                'jabatan'        => (string)($item->jabatan ?? ''),
                'skor_akhir'     => (float)$item->skor_akhir,
                'grade'          => (string)($item->grade ?? ''),
                'grade_badge'    => (string)($item->grade_badge ?? 'badge-secondary'),
                'grade_color'    => (string)($item->grade_color ?? '#0f172a'),
                'rating_agregat' => (float)$item->rating_agregat,
                'skor_mutu'      => (float)$item->skor_mutu,
                'skor_prod'      => (float)$item->skor_prod,
                'sp_level'       => (int)($item->sp_level ?? 0),
                'sp_label'       => (string)($item->sp_label ?? 'SP 0'),
                'sp_cap'         => (int)($item->sp_cap ?? 100),
            ];
        }

        $payload = [
            'generated_date' => date('Y-m-d'),
            'generated_at'   => time(),
            'sem_label'      => (string)$summary['sem_label'],
            'semester'       => (int)$summary['semester'],
            'tahun'          => (int)$summary['tahun'],
            'items'          => $slimItems,
        ];

        $encoded = json_encode($payload);
        if ($encoded === false) {
            return;
        }

        $file = $this->_getDashboardCacheFilePath($smtInt, $yInt);
        $tmp  = $file . '.tmp.' . getmypid() . '.' . mt_rand(1000, 9999);
        if (@file_put_contents($tmp, $encoded, LOCK_EX) !== false) {
            if (!@rename($tmp, $file)) {
                @unlink($tmp);
                @file_put_contents($file, $encoded, LOCK_EX);
            }
        }
    }

    /**
     * Susun output Podium Top N + posisi user login dari daftar item terperingkat (objek atau array).
     */
    private function _buildPodiumResponseFromItems(array $items, $currentPenggunaId, $limit, $semLabel, $smtInt, $yInt)
    {
        $scoredObjects = [];
        foreach ($items as $item) {
            $scoredObjects[] = is_object($item) ? $item : (object)$item;
        }

        $targetIds = $this->resolveUserIds((int)$currentPenggunaId);
        $pos       = $this->_findUserPositionInScoredList($scoredObjects, $targetIds);

        return [
            'top_leaders'  => array_slice($scoredObjects, 0, max(1, (int)$limit)),
            'my_ids'       => $targetIds,
            'rank'         => $pos['rank'],
            'total_ranked' => count($scoredObjects),
            'row'          => $pos['row'],
            'gap_to_above' => $pos['gap_to_above'],
            'above_name'   => $pos['above_name'],
            'sem_label'    => (string)$semLabel,
            'semester'     => (int)$smtInt,
            'tahun'        => (int)$yInt,
        ];
    }

    /**
     * Ambil ringkasan peringkat Leaderboard KPI untuk seorang karyawan tertentu.
     */
    public function getUserLeaderboardSummary($targetPenggunaId, $smtInt = null, $yInt = null)
    {
        $summary = $this->_buildSummaryForUser($targetPenggunaId, $smtInt, $yInt);
        unset($summary['scored_list'], $summary['target_ids']);
        return $summary;
    }

    /**
     * Ambil Podium Dashboard HANYA dari cache file jika tersedia (<1ms, nol query database).
     * Mengembalikan null apabila cache kosong/kedaluwarsa agar halaman Home tidak terblokir query berat.
     */
    public function getCachedDashboardTopPodiumIfWarm($currentPenggunaId, $limit = 3, $smtInt = null, $yInt = null, $ttlSec = 300)
    {
        list($smtInt, $yInt) = $this->_resolveDefaultPeriod($smtInt, $yInt);
        $cached = $this->_readDashboardPodiumCache($smtInt, $yInt, $ttlSec);
        if ($cached === null) {
            return null;
        }
        return $this->_buildPodiumResponseFromItems(
            $cached['items'],
            $currentPenggunaId,
            $limit,
            $cached['sem_label'],
            $cached['semester'],
            $cached['tahun']
        );
    }

    /**
     * Ambil data Podium Top N (default Top 1, 2, 3) + ringkasan peringkat user login untuk Dashboard Home.
     * Menggunakan shared file cache + file lock agar kalkulasi berat cukup berjalan 1x per TTL.
     */
    public function getDashboardTopPodium($currentPenggunaId, $limit = 3, $smtInt = null, $yInt = null, $useCache = true, $ttlSec = 300)
    {
        list($smtInt, $yInt) = $this->_resolveDefaultPeriod($smtInt, $yInt);
        $cached = $useCache ? $this->_readDashboardPodiumCache($smtInt, $yInt, $ttlSec) : null;

        if ($cached === null && $useCache) {
            $lockFp = @fopen($this->_getDashboardCacheFilePath($smtInt, $yInt) . '.lock', 'c');
            if ($lockFp) {
                @flock($lockFp, LOCK_EX);
                $cached = $this->_readDashboardPodiumCache($smtInt, $yInt, $ttlSec);
            }
            if ($cached === null) {
                $summary = $this->_buildSummaryForUser($currentPenggunaId, $smtInt, $yInt);
                $this->_writeDashboardPodiumCache($smtInt, $yInt, $summary);
                $cached = [
                    'items'     => $summary['scored_list'],
                    'sem_label' => $summary['sem_label'],
                    'semester'  => $summary['semester'],
                    'tahun'     => $summary['tahun'],
                ];
            }
            if ($lockFp) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        } elseif ($cached === null) {
            $summary = $this->_buildSummaryForUser($currentPenggunaId, $smtInt, $yInt);
            $cached = [
                'items'     => $summary['scored_list'],
                'sem_label' => $summary['sem_label'],
                'semester'  => $summary['semester'],
                'tahun'     => $summary['tahun'],
            ];
        }

        return $this->_buildPodiumResponseFromItems(
            $cached['items'],
            $currentPenggunaId,
            $limit,
            $cached['sem_label'],
            $cached['semester'],
            $cached['tahun']
        );
    }
}
