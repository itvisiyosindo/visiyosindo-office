<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Shared KPI Leaderboard & Rank calculation model (60% Mutu + 40% Volume, bobot pilar per divisi + penalti SLA).
 * Digunakan oleh Task_proyek, Dashboard, dan Pengguna agar kalkulasi peringkat 100% konsisten.
 */
class Md_kpi_leaderboard extends CI_Model
{
    /**
     * Matriks bobot pilar KPI per divisi (Task Proyek & Laporan Mingguan disatukan; total 100% per divisi; 0.00 = tidak dinilai / merah).
     */
    public function getDivisionWeightMatrix()
    {
        return [
            'Akunting'  => ['task_lap' => 0.55, 'pk' => 0.10, 'abs' => 0.10, 'sp' => 0.05, 'eval' => 0.20],
            'Warehouse' => ['task_lap' => 0.50, 'pk' => 0.10, 'abs' => 0.20, 'sp' => 0.05, 'eval' => 0.15],
            'Visilab'   => ['task_lap' => 0.40, 'pk' => 0.15, 'abs' => 0.10, 'sp' => 0.05, 'eval' => 0.30],
            'Teknisi'   => ['task_lap' => 0.35, 'pk' => 0.35, 'abs' => 0.10, 'sp' => 0.05, 'eval' => 0.15],
            'Support'   => ['task_lap' => 0.40, 'pk' => 0.20, 'abs' => 0.10, 'sp' => 0.05, 'eval' => 0.25],
            'SGM'       => ['task_lap' => 0.45, 'pk' => 0.15, 'abs' => 0.10, 'sp' => 0.05, 'eval' => 0.25],
            'Marketing' => ['task_lap' => 0.45, 'pk' => 0.20, 'abs' => 0.10, 'sp' => 0.05, 'eval' => 0.20],
            'HRGA'      => ['task_lap' => 0.55, 'pk' => 0.00, 'abs' => 0.15, 'sp' => 0.05, 'eval' => 0.25],
            'Helper'    => ['task_lap' => 0.50, 'pk' => 0.10, 'abs' => 0.20, 'sp' => 0.05, 'eval' => 0.15],
            'Security'  => ['task_lap' => 0.00, 'pk' => 0.00, 'abs' => 0.50, 'sp' => 0.05, 'eval' => 0.45],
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
     * Ambil peta status SP aktif & batas plafon nilai maksimal (SP0=100, SP1=80, SP2=60, SP3=40) per pengguna_id.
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

        $rows = $this->db->query("
            SELECT id, kode, nama, jenis_sp, perihal, tgl_pengajuan, tgl_evaluasi, masa, ttd_3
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

            $tglMulaiStr = (!empty($sp->tgl_pengajuan) && $sp->tgl_pengajuan !== '0000-00-00')
                ? $sp->tgl_pengajuan
                : ((!empty($sp->tgl_evaluasi) && $sp->tgl_evaluasi !== '0000-00-00') ? $sp->tgl_evaluasi : null);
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
                $dtMulai = new DateTime($tglMulaiStr);
                $dtAkhir = clone $dtMulai;
                $dtAkhir->modify('+' . $masaBulan . ' months');
                $tglMulai = $dtMulai->format('Y-m-d');
                $tglAkhir = $dtAkhir->format('Y-m-d');
            } catch (Exception $e) {
                continue;
            }

            $issuedInSem = ($tglMulai >= $semStart && $tglMulai <= $semEnd);
            $activeOnRef = ($tglMulai <= $refDate && $tglAkhir >= $refDate);
            if (!$issuedInSem && !$activeOnRef) {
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
     * Hitung penalti SLA Approval TTD Dokumen (PO & SPH).
     * Aturan:
     * - Staf biasa tanpa tugas approval: BEBAS & TIDAK TERDAMPAK (0 penalti).
     * - Approval tepat waktu (<= 1 hari kerja / <= 9 jam kerja efektif atau <= 24 jam real-time): 0 penalti (no bonus).
     * - Telat 1 hari kerja (> 9 jam kerja efektif s.d 18 jam / > 24 jam s.d 48 jam): -1.0 poin per insiden.
     * - Telat >= 2 hari kerja (> 18 jam kerja efektif / > 48 jam) atau dokumen menggantung belum di-approve >= 2 hari kerja: -2.5 poin per insiden.
     * - Maksimal penalti akumulatif per bulan: -10.0 poin.
     */
    public function calculateApprovalSlaPenalties($periodStart, $periodEnd, array $holidaySet, array $accountMergeMap)
    {
        $penalties = [];
        $nowStr = date('Y-m-d H:i:s');

        // Helper untuk mencatat insiden keterlambatan
        $recordPenalty = function ($userId, $docType, $docNo, $stageName, $hours, $statusApproval) use (&$penalties) {
            $uid = (int)$userId;
            if ($uid <= 0) return;

            // Evaluasi durasi keterlambatan berdasarkan jam kerja efektif:
            // 1 hari kerja efektif = 9 jam kerja.
            // Toleransi aman <= 9.0 jam (1 hari kerja).
            // Telat 1 hari: > 9.0 jam s/d 18.0 jam -> -1.0 poin
            // Telat >= 2 hari: > 18.0 jam -> -2.5 poin
            if ($hours <= 9.0) {
                return; // Tepat waktu, 0 penalti
            }

            $pts = ($hours > 18.0) ? 2.5 : 1.0;
            $tier = ($hours > 18.0) ? 'late_2d' : 'late_1d';

            if (!isset($penalties[$uid])) {
                $penalties[$uid] = [
                    'penalty_pts' => 0.0,
                    'late_count_1d' => 0,
                    'late_count_2d' => 0,
                    'total_late' => 0,
                    'incidents' => []
                ];
            }

            $penalties[$uid]['penalty_pts'] = min(10.0, $penalties[$uid]['penalty_pts'] + $pts);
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
            $hasVisFlowCol = $this->db->field_exists('is_proses_visilab', 'po_masuk');
            $visColSql     = $hasVisFlowCol ? ', is_proses_visilab' : ', 0 AS is_proses_visilab';
            $poRows = $this->db->query("
                SELECT id_po, no_po, nama_customer, created_at, tanggal_po,
                       cro_status, cro_date, cro_user_id,
                       acc_status, acc_date, acc_user_id,
                       pajak_status, pajak_date, pajak_user_id,
                       gm_status, gm_date, gm_user_id,
                       status, deleted{$visColSql}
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

            // Helper untuk menghitung jam kerja efektif verifikator dengan mengecualikan masa tunggu revisi marketing/pengaju
            $calcStageWorkingHours = function ($idPo, $stageKey, $stageStart, $stageEnd) use (&$poLogsMap, $holidaySet) {
                if (empty($stageStart) || empty($stageEnd) || $stageStart === '0000-00-00 00:00:00' || $stageEnd === '0000-00-00 00:00:00') {
                    return 0.0;
                }
                $logs = isset($poLogsMap[$idPo]) ? $poLogsMap[$idPo] : [];
                if (empty($logs)) {
                    return $this->countEffectiveWorkingHours($stageStart, $stageEnd, $holidaySet);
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
                    return $this->countEffectiveWorkingHours($stageStart, $stageEnd, $holidaySet);
                }

                // Verifikator merespon dengan revisi pada $revisiLog->created_at
                $whPart1 = $this->countEffectiveWorkingHours($stageStart, $revisiLog->created_at, $holidaySet);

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
                    // Waktu respon verifikator setelah revisi diserahkan sampai selesai verifikasi
                    $whPart2 = $this->countEffectiveWorkingHours($editLog->created_at, $stageEnd, $holidaySet);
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
                
                if (!empty($po->cro_date) && $po->cro_date !== '0000-00-00 00:00:00') {
                    if ($inPeriod($po->cro_date) || $inPeriod($baseStart)) {
                        $wh = $calcStageWorkingHours($po->id_po, 'cro', $baseStart, $po->cro_date);
                        $recordPenalty($croUid, 'PO Masuk', $docNo, 'Verifikasi CRO', $wh, 'approved');
                    }
                } elseif ((empty($po->cro_status) || $po->cro_status === 'pending') && $po->status !== 'revisi' && $po->cro_status !== 'revisi' && $po->cro_status !== 'hold_indent') {
                    if ($inPeriod($baseStart)) {
                        $wh = $calcStageWorkingHours($po->id_po, 'cro', $baseStart, $nowStr);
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

                    if (!empty($po->acc_date) && $po->acc_date !== '0000-00-00 00:00:00') {
                        if ($inPeriod($po->acc_date) || $inPeriod($po->cro_date)) {
                            $wh = $calcStageWorkingHours($po->id_po, 'acc', $po->cro_date, $po->acc_date);
                            $recordPenalty($accUid, 'PO Masuk', $docNo, $stage2KpiLabel, $wh, 'approved');
                        }
                    } elseif ((empty($po->acc_status) || $po->acc_status === 'pending') && $po->status !== 'revisi' && $po->acc_status !== 'revisi') {
                        if ($inPeriod($po->cro_date) || $inPeriod($baseStart)) {
                            $wh = $calcStageWorkingHours($po->id_po, 'acc', $po->cro_date, $nowStr);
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
                            $wh = $calcStageWorkingHours($po->id_po, 'pajak', $po->acc_date, $po->pajak_date);
                            $recordPenalty($pjkUid, 'PO Masuk', $docNo, 'Verifikasi Pajak', $wh, 'approved');
                        }
                    } elseif ((empty($po->pajak_status) || $po->pajak_status === 'pending') && $po->status !== 'revisi' && $po->pajak_status !== 'revisi') {
                        if ($inPeriod($po->acc_date) || $inPeriod($baseStart)) {
                            $wh = $calcStageWorkingHours($po->id_po, 'pajak', $po->acc_date, $nowStr);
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
                            $wh = $calcStageWorkingHours($po->id_po, 'gm', $po->pajak_date, $po->gm_date);
                            $recordPenalty($gmUid, 'PO Masuk', $docNo, $stage4KpiLabel, $wh, 'approved');
                        }
                    } elseif ((empty($po->gm_status) || $po->gm_status === 'pending') && $po->status !== 'revisi' && !in_array($po->gm_status, ['revisi', 'ditolak'], true)) {
                        if ($inPeriod($po->pajak_date) || $inPeriod($baseStart)) {
                            $wh = $calcStageWorkingHours($po->id_po, 'gm', $po->pajak_date, $nowStr);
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
                    $wh = $this->countEffectiveWorkingHours($finalTime, $sph->signed_at, $holidaySet);
                    $recordPenalty($gmSphUid, 'SPH Penawaran', $docNo, 'TTD & Persetujuan SPH', $wh, 'approved');
                } elseif ($sph->status === 'final') {
                    $wh = $this->countEffectiveWorkingHours($finalTime, $nowStr, $holidaySet);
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
                $pOrderRows = $this->db->query("
                    SELECT id, kode_po, tgl_Pengajuan, tanggal,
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
                    $baseStart = (!empty($poRow->tgl_Pengajuan) && $poRow->tgl_Pengajuan !== '0000-00-00')
                        ? ($poRow->tgl_Pengajuan . ' 08:00:00')
                        : ($poRow->tanggal . ' 08:00:00');

                    // Stage GM (33)
                    $gmUid = isset($accountMergeMap[33]) ? (int)$accountMergeMap[33] : 33;
                    if ($poRow->ttd_gm == '1' && !empty($poRow->ttd_gm_at)) {
                        $wh = $this->countEffectiveWorkingHours($baseStart, $poRow->ttd_gm_at, $holidaySet);
                        $recordPenalty($gmUid, 'Purchase Order', $docNo, 'TTD General Manager', $wh, 'approved');
                    } elseif ($poRow->ttd_gm == '0' || empty($poRow->ttd_gm)) {
                        $wh = $this->countEffectiveWorkingHours($baseStart, $nowStr, $holidaySet);
                        $recordPenalty($gmUid, 'Purchase Order', $docNo, 'TTD General Manager', $wh, 'pending');
                    }

                    // Stage PJT (769) jika GM sudah ttd
                    if ($poRow->ttd_gm == '1' && !empty($poRow->ttd_gm_at)) {
                        $pjtUid = isset($accountMergeMap[769]) ? (int)$accountMergeMap[769] : 769;
                        if ($poRow->ttd_1 == '1' && !empty($poRow->ttd_1_at)) {
                            $wh = $this->countEffectiveWorkingHours($poRow->ttd_gm_at, $poRow->ttd_1_at, $holidaySet);
                            $recordPenalty($pjtUid, 'Purchase Order', $docNo, 'TTD PJT & Warehouse', $wh, 'approved');
                        } elseif ($poRow->ttd_1 == '0' || empty($poRow->ttd_1)) {
                            $wh = $this->countEffectiveWorkingHours($poRow->ttd_gm_at, $nowStr, $holidaySet);
                            $recordPenalty($pjtUid, 'Purchase Order', $docNo, 'TTD PJT & Warehouse', $wh, 'pending');
                        }
                    }

                    // Stage ACC Dirangga (106) jika PJT sudah ttd
                    if ($poRow->ttd_1 == '1' && !empty($poRow->ttd_1_at)) {
                        $accUid = isset($accountMergeMap[107]) ? (int)$accountMergeMap[107] : 106;
                        if ($poRow->ttd_2 == '1' && !empty($poRow->ttd_2_at)) {
                            $wh = $this->countEffectiveWorkingHours($poRow->ttd_1_at, $poRow->ttd_2_at, $holidaySet);
                            $recordPenalty($accUid, 'Purchase Order', $docNo, 'TTD Head Accounting & Tax', $wh, 'approved');
                        } elseif ($poRow->ttd_2 == '0' || empty($poRow->ttd_2)) {
                            $wh = $this->countEffectiveWorkingHours($poRow->ttd_1_at, $nowStr, $holidaySet);
                            $recordPenalty($accUid, 'Purchase Order', $docNo, 'TTD Head Accounting & Tax', $wh, 'pending');
                        }
                    }
                }
            }
        }

        return $penalties;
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

        $caseTsk     = "t.id_penerima";
        $casePemberi = "t.id_pemberi";
        $caseNp      = "id_pengguna";
        $caseLap     = "id_pengaju";
        $caseAbs     = "a.pengguna_id";

        if (!empty($accountMergeMap)) {
            $whensTsk     = "";
            $whensPemberi = "";
            $whensNp      = "";
            $whensLap     = "";
            $whensAbs     = "";
            foreach ($accountMergeMap as $dupId => $targetId) {
                $dupId    = (int)$dupId;
                $targetId = (int)$targetId;
                $whensTsk     .= "WHEN t.id_penerima = {$dupId} THEN {$targetId} ";
                $whensPemberi .= "WHEN t.id_pemberi = {$dupId} THEN {$targetId} ";
                $whensNp      .= "WHEN id_pengguna = {$dupId} THEN {$targetId} ";
                $whensLap     .= "WHEN id_pengaju = {$dupId} THEN {$targetId} ";
                $whensAbs     .= "WHEN a.pengguna_id = {$dupId} THEN {$targetId} ";
            }
            $caseTsk     = "(CASE {$whensTsk} ELSE t.id_penerima END)";
            $casePemberi = "(CASE {$whensPemberi} ELSE t.id_pemberi END)";
            $caseNp      = "(CASE {$whensNp} ELSE id_pengguna END)";
            $caseLap     = "(CASE {$whensLap} ELSE id_pengaju END)";
            $caseAbs     = "(CASE {$whensAbs} ELSE a.pengguna_id END)";
        }

        $raw_leaderboard = $this->db->query("
            SELECT 
                p.pengguna_id,
                p.nama,
                p.jabatan,
                d.nama AS nama_divisi,
                COALESCE(tsk.total_task, 0) AS total_task,
                COALESCE(tsk.task_selesai, 0) AS task_selesai,
                COALESCE(tsk.task_aktif, 0) AS task_aktif,
                COALESCE(tsk.task_ontime, 0) AS task_ontime,
                tsk.avg_bintang,
                COALESCE(tsk.bintang_5, 0) AS bintang_5,
                COALESCE(gv.delegasi_total, 0) AS delegasi_total,
                COALESCE(gv.delegasi_selesai, 0) AS delegasi_selesai,
                COALESCE(gv.delegasi_selesai_baik, 0) AS delegasi_selesai_baik,
                gv.avg_bintang_delegasi,
                COALESCE(np.avg_nilai_point, lap.avg_nilai_lap) AS avg_nilai_laporan,
                COALESCE(np.total_poin_laporan, lap.total_poin_lap, 0) AS total_poin_laporan,
                COALESCE(penc.avg_nilai_pencapaian, lap.avg_nilai_lap_penc) AS avg_nilai_pencapaian,
                COALESCE(penc.total_pencapaian, lap.total_lap_penc, 0) AS total_pencapaian,
                COALESCE(pk.avg_nilai_pk, NULL) AS avg_nilai_pk,
                COALESCE(pk.total_pk, 0) AS total_pk,
                COALESCE(abs_data.hari_hadir, 0) AS abs_hari_hadir,
                COALESCE(abs_data.hari_tepat, 0) AS abs_hari_tepat,
                COALESCE(abs_data.hari_terlambat, 0) AS abs_hari_terlambat,
                COALESCE(abs_data.hari_cuti, 0) AS abs_hari_cuti,
                COALESCE(abs_data.hari_izin_sakit, 0) AS abs_hari_izin_sakit,
                COALESCE(abs_data.total_absen_rec, 0) AS abs_total_rec
            FROM pengguna p
            LEFT JOIN divisi d ON d.id_divisi = p.id_divisi
            LEFT JOIN (
                SELECT 
                    {$caseTsk} AS id_penerima,
                    COUNT(t.id_task) AS total_task,
                    SUM(CASE WHEN t.status_task = 4 THEN 1 ELSE 0 END) AS task_selesai,
                    SUM(CASE WHEN t.status_task < 4 THEN 1 ELSE 0 END) AS task_aktif,
                    SUM(CASE WHEN t.status_task = 4 AND (t.tgl_deadline IS NULL OR DATE(COALESCE(t.tgl_submit, t.tgl_dinilai)) <= t.tgl_deadline) THEN 1 ELSE 0 END) AS task_ontime,
                    ROUND(AVG(CASE WHEN t.status_task = 4 AND t.rating_bintang IS NOT NULL THEN (CASE WHEN t.tgl_deadline IS NOT NULL AND DATE(COALESCE(t.tgl_submit, t.tgl_dinilai)) > t.tgl_deadline THEN 1 ELSE t.rating_bintang END) ELSE NULL END), 2) AS avg_bintang,
                    SUM(CASE WHEN t.status_task = 4 AND t.rating_bintang = 5 AND (t.tgl_deadline IS NULL OR DATE(COALESCE(t.tgl_submit, t.tgl_dinilai)) <= t.tgl_deadline) THEN 1 ELSE 0 END) AS bintang_5
                FROM task_proyek t
                WHERE t.is_deleted = 0 {$wherePeriodeTask}
                GROUP BY {$caseTsk}
            ) tsk ON tsk.id_penerima = p.pengguna_id
            LEFT JOIN (
                SELECT 
                    {$casePemberi} AS id_pemberi,
                    COUNT(t.id_task) AS delegasi_total,
                    SUM(CASE WHEN t.status_task = 4 THEN 1 ELSE 0 END) AS delegasi_selesai,
                    SUM(CASE WHEN t.status_task = 4 AND t.rating_bintang >= 4 AND (t.tgl_deadline IS NULL OR DATE(COALESCE(t.tgl_submit, t.tgl_dinilai)) <= t.tgl_deadline) THEN 1 ELSE 0 END) AS delegasi_selesai_baik,
                    ROUND(AVG(CASE WHEN t.status_task = 4 AND t.rating_bintang IS NOT NULL THEN (CASE WHEN t.tgl_deadline IS NOT NULL AND DATE(COALESCE(t.tgl_submit, t.tgl_dinilai)) > t.tgl_deadline THEN 1 ELSE t.rating_bintang END) ELSE NULL END), 2) AS avg_bintang_delegasi
                FROM task_proyek t
                WHERE t.is_deleted = 0
                  AND {$casePemberi} != {$caseTsk}
                  {$wherePeriodeTask}
                GROUP BY {$casePemberi}
            ) gv ON gv.id_pemberi = p.pengguna_id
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
                    COUNT(*) AS total_poin_lap,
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
                    ), 1) AS avg_nilai_lap,
                    SUM(CASE WHEN (nilai_pencapaian_a > 0 OR nilai_pencapaian_b > 0) THEN 1 ELSE 0 END) AS total_lap_penc,
                    ROUND(AVG(
                        CASE
                            WHEN (nilai_pencapaian_a > 0 OR nilai_pencapaian_b > 0) THEN
                                CASE
                                    WHEN (nilai_pencapaian_a > 0 AND nilai_pencapaian_a <= 100) AND (nilai_pencapaian_b > 0 AND nilai_pencapaian_b <= 100)
                                    THEN (CAST(nilai_pencapaian_a AS DECIMAL(5,2)) + CAST(nilai_pencapaian_b AS DECIMAL(5,2))) / 2
                                    WHEN (nilai_pencapaian_b > 0 AND nilai_pencapaian_b <= 100)
                                    THEN CAST(nilai_pencapaian_b AS DECIMAL(5,2))
                                    WHEN (nilai_pencapaian_a > 0 AND nilai_pencapaian_a <= 100)
                                    THEN CAST(nilai_pencapaian_a AS DECIMAL(5,2))
                                    ELSE NULL
                                END
                            ELSE NULL
                        END
                    ), 1) AS avg_nilai_lap_penc
                FROM laporan
                WHERE status != 3 {$wherePeriodeLap}
                GROUP BY {$caseLap}
            ) lap ON lap.id_pengaju = p.pengguna_id
            LEFT JOIN (
                SELECT 
                    {$caseNp} AS id_pengguna,
                    COUNT(*) AS total_pencapaian,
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
                    ), 1) AS avg_nilai_pencapaian
                FROM pencapaian
                WHERE 1=1 {$wherePeriodeLap}
                GROUP BY {$caseNp}
            ) penc ON penc.id_pengguna = p.pengguna_id
            LEFT JOIN (
                SELECT 
                    {$caseNp} AS id_pengguna,
                    COUNT(*) AS total_pk,
                    ROUND(AVG(nilai), 1) AS avg_nilai_pk
                FROM product_knowledge
                WHERE (nilai IS NOT NULL AND nilai > 0) {$wherePeriodePk}
                GROUP BY {$caseNp}
            ) pk ON pk.id_pengguna = p.pengguna_id
            LEFT JOIN (
                SELECT
                    {$caseAbs} AS id_pengguna,
                    COUNT(DISTINCT CASE
                        WHEN (a.type_absen = 'masuk' OR LOWER(COALESCE(a.type_absen, '')) = 'cuti' OR LOWER(COALESCE(a.status_absen, '')) = 'cuti')
                        THEN DATE(a.data_created)
                    END) AS hari_hadir,
                    COUNT(DISTINCT CASE
                        WHEN a.type_absen = 'masuk' AND LOWER(COALESCE(a.status_absen, '')) IN ('tepat_waktu', 'tepat waktu', 'dinas')
                        THEN DATE(a.data_created)
                    END) AS hari_tepat,
                    COUNT(DISTINCT CASE
                        WHEN a.type_absen = 'masuk' AND LOWER(COALESCE(a.status_absen, '')) = 'terlambat'
                        THEN DATE(a.data_created)
                    END) AS hari_terlambat,
                    COUNT(DISTINCT CASE
                        WHEN (LOWER(COALESCE(a.type_absen, '')) = 'cuti' OR LOWER(COALESCE(a.status_absen, '')) = 'cuti')
                        THEN DATE(a.data_created)
                    END) AS hari_cuti,
                    COUNT(DISTINCT CASE
                        WHEN LOWER(COALESCE(a.status_absen, '')) IN ('izin', 'sakit')
                        THEN DATE(a.data_created)
                    END) AS hari_izin_sakit,
                    COUNT(*) AS total_absen_rec
                FROM absensi a
                WHERE (COALESCE(a.is_luar_radius, 0) = 0 OR a.acc_ga = 1)
                  {$wherePeriodeAbs}
                GROUP BY {$caseAbs}
            ) abs_data ON abs_data.id_pengguna = p.pengguna_id
            WHERE p.status = 1 AND p.is_active = 1 {$excludeMergedSql} AND (
                tsk.total_task > 0 
                OR COALESCE(gv.delegasi_selesai, 0) > 0
                OR np.avg_nilai_point IS NOT NULL 
                OR lap.avg_nilai_lap IS NOT NULL 
                OR penc.avg_nilai_pencapaian IS NOT NULL
                OR lap.avg_nilai_lap_penc IS NOT NULL
                OR pk.avg_nilai_pk IS NOT NULL
                OR COALESCE(abs_data.total_absen_rec, 0) > 0
            )
        ")->result();

        $leaderboard = [];
        $myCombinedKpi = null;

        foreach ($raw_leaderboard as $lb) {
            $uid        = (int)$lb->pengguna_id;
            $divProfile = $this->resolveDivisionProfile($lb->nama_divisi, $lb->nama, $lb->jabatan);
            $divKey     = $divProfile['divisi'];
            // Kecualikan divisi Security dan Pak Afrianto (ID 37) dari Leaderboard KPI
            if ($divKey === 'Security' || $uid === 37 || stripos((string)$lb->nama, 'afrianto') !== false) {
                continue;
            }
            $w          = $divProfile['weights'];

            $useTaskLap      = ($w['task_lap'] > 0);
            $useTask         = $useTaskLap;
            $useLap          = ($useTaskLap && $divKey !== 'Helper');
            $usePk           = ($w['pk']   > 0);
            $useAbs          = ($w['abs']  > 0);
            $useSp           = ($w['sp']   > 0);
            $useEval         = ($w['eval'] > 0);
            $isExemptTaskLap = !$useTaskLap;
            $isExemptTask    = !$useTask;
            $isExemptLap     = !$useLap;
            $isExemptPk      = !$usePk;

            $delegasiSelesai = (int)$lb->delegasi_selesai;
            $delegasiBaik    = (int)$lb->delegasi_selesai_baik;
            $hasOwnTask      = ($useTask && $lb->avg_bintang !== null && (int)$lb->task_selesai > 0);
            $hasDelegasiTask = ($useTask && $delegasiSelesai > 0 && $lb->avg_bintang_delegasi !== null);
            $hasTask         = ($hasOwnTask || $hasDelegasiTask);
            $hasLap          = ($useLap && $lb->avg_nilai_laporan !== null);
            $hasTaskLap      = ($useTaskLap && ($hasTask || $hasLap));
            $hasPenc         = ($lb->avg_nilai_pencapaian !== null);
            $hasPk           = ($usePk && $lb->avg_nilai_pk !== null);

            // Mutu task tetap memakai nilai eksekusi pribadi bila ada agar pemberi task tidak bisa menaikkan mutu sendiri
            $skorTask = $hasOwnTask
                ? round(((float)$lb->avg_bintang / 5) * 100, 1)
                : ($hasDelegasiTask ? round(((float)$lb->avg_bintang_delegasi / 5) * 100, 1) : null);
            $skorLap  = $hasLap ? round((float)$lb->avg_nilai_laporan, 1) : null;
            $skorPenc = $hasPenc ? round((float)$lb->avg_nilai_pencapaian, 1) : null;
            $skorPk   = $hasPk ? round((float)$lb->avg_nilai_pk, 1) : null;

            $userAbsStart = $absStart;
            if (isset($firstAbsenMap[$uid]) && $firstAbsenMap[$uid] > $userAbsStart && $firstAbsenMap[$uid] <= $absEnd) {
                $userAbsStart = $firstAbsenMap[$uid];
            }
            $hariKerjaElapsed = $this->countEffectiveWorkdays($userAbsStart, $absEnd, $holidaySet);
            $hariKerjaPenalti = max(1, $hariKerjaElapsed);

            $absHadir     = (int)$lb->abs_hari_hadir;
            $absTepat     = (int)$lb->abs_hari_tepat;
            $absTerlambat = (int)$lb->abs_hari_terlambat;
            $absCuti      = (int)$lb->abs_hari_cuti;
            $absIzinSakit = (int)$lb->abs_hari_izin_sakit;
            $absTotalRec  = (int)$lb->abs_total_rec;

            $hasAbs  = ($useAbs && $hariKerjaElapsed > 0 && $absTotalRec > 0);
            $skorAbs = null;
            $volAbs  = null;
            if ($hasAbs) {
                $coverageAbs = min(100.0, ($absHadir / $hariKerjaElapsed) * 100.0);
                $latePenalty = ($absTerlambat / $hariKerjaPenalti) * 60.0;
                $skorAbs     = max(0.0, round($coverageAbs - $latePenalty, 1));
                $volAbs      = round($coverageAbs, 1);
            }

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

            // Target volume proporsional terhadap hari kerja efektif berjalan (adil bagi karyawan baru)
            $baseTargetTask = $isMonthly ? 1 : 6;
            $baseTargetLap  = $isMonthly ? 20 : 120;
            $targetVolTask  = ($hariKerjaElapsed > 0)
                ? max(1, min($baseTargetTask, (int)round($hariKerjaElapsed / 20)))
                : $baseTargetTask;
            $targetVolLap   = ($hariKerjaElapsed > 0)
                ? min($baseTargetLap, max(5, $hariKerjaElapsed))
                : $baseTargetLap;
            $targetVolPenc  = $isMonthly ? 2 : 10;
            $targetVolPk    = 1;

            // Kredit task: 1.0 per task dikerjakan tuntas + 0.5 per task delegasi tuntas (bukan task mandiri)
            $effectiveTaskVol = round((int)$lb->task_selesai + ($delegasiSelesai * 0.5), 1);
            $volTask = min(100.0, ($effectiveTaskVol / $targetVolTask) * 100.0);
            $volLap  = min(100.0, ((int)$lb->total_poin_laporan / $targetVolLap) * 100.0);
            $volPenc = min(100.0, ((int)$lb->total_pencapaian / $targetVolPenc) * 100.0);
            $volPk   = min(100.0, ((int)$lb->total_pk / $targetVolPk) * 100.0);

            // Bonus produktivitas proyek ekstra (+0.5 poin per kredit di atas target, maks +5.0; syarat mutu >= 4.0)
            $ownGoodTasks       = ($hasOwnTask && (float)$lb->avg_bintang >= 4.0) ? (float)(int)$lb->task_selesai : 0.0;
            $effectiveGoodTasks = $useTask ? round($ownGoodTasks + ($delegasiBaik * 0.5), 1) : 0.0;
            $extraTasks         = max(0.0, round($effectiveGoodTasks - $targetVolTask, 1));
            $taskBonusPts       = min(5.0, round($extraTasks * 0.5, 1));

            // Gabungkan Task Proyek & Laporan Mingguan menjadi 1 pilar berbobot task_lap.
            // Untuk divisi wajib laporan (selain Helper), komponen yang kosong tetap dihitung 0.
            if ($useTaskLap && !$useLap) {
                // Helper: hanya Task Proyek (tidak wajib Laporan)
                $skorTaskLap      = $hasTask ? $skorTask : null;
                $volTaskLap       = $hasTask ? round($volTask, 1) : 0.0;
                $isTaskLapGraded  = $hasTask;
            } elseif ($useTaskLap) {
                $tMutu = $hasTask ? $skorTask : 0.0;
                $lMutu = $hasLap  ? $skorLap  : 0.0;
                $tVol  = $hasTask ? $volTask  : 0.0;
                $lVol  = $hasLap  ? $volLap   : 0.0;
                $skorTaskLap     = ($hasTask || $hasLap) ? round(($tMutu + $lMutu) / 2, 1) : null;
                $volTaskLap      = ($hasTask || $hasLap) ? round(($tVol + $lVol) / 2, 1) : 0.0;
                $isTaskLapGraded = ($hasTask && $hasLap);
            } else {
                $skorTaskLap     = null;
                $volTaskLap      = 0.0;
                $isTaskLapGraded = false;
            }
            $skorTaskLapCalc = ($skorTaskLap !== null) ? $skorTaskLap : 0.0;

            $pillarDefs = [];
            if ($useTaskLap) {
                $pillarDefs[] = ['active' => true,     'mutu' => $skorTaskLapCalc, 'prod' => $volTaskLap, 'weight' => $w['task_lap'], 'label' => 'Task&Lap', 'routine' => true, 'is_real_graded' => $isTaskLapGraded];
            }
            if ($usePk) {
                $pillarDefs[] = ['active' => $hasPk,   'mutu' => $skorPk,          'prod' => $volPk,      'weight' => $w['pk'],       'label' => 'PK',       'routine' => true];
            }
            if ($useAbs) {
                $pillarDefs[] = ['active' => $hasAbs,  'mutu' => $skorAbs,         'prod' => $volAbs,     'weight' => $w['abs'],      'label' => 'Abs',      'routine' => true];
            }
            if ($useSp) {
                $pillarDefs[] = ['active' => true,     'mutu' => $skorSp,          'prod' => null,        'weight' => $w['sp'],       'label' => 'SP',       'routine' => false];
            }
            if ($useEval) {
                $pillarDefs[] = ['active' => $hasEval, 'mutu' => $skorEval,        'prod' => null,        'weight' => $w['eval'],     'label' => 'Eval',     'routine' => false];
            }

            $routineTarget  = 0;
            $activePillars  = [];
            $mutuWeightSum  = 0.0;
            $prodWeightSum  = 0.0;
            $routineActive  = 0;

            foreach ($pillarDefs as $pd) {
                if (!empty($pd['routine'])) {
                    $routineTarget++;
                }
                if (!$pd['active']) {
                    continue;
                }
                $activePillars[] = $pd;
                $mutuWeightSum  += $pd['weight'];
                if ($pd['prod'] !== null) {
                    $prodWeightSum += $pd['weight'];
                }
                if ($pd['routine'] && (!isset($pd['is_real_graded']) || $pd['is_real_graded'])) {
                    $routineActive++;
                }
            }

            // Cegah user tanpa aktivitas pilar wajib apa pun mendapat skor hanya dari SP 0
            $hasAnyWorkData = ($hasTask || $hasLap || $hasPk || $hasAbs || $hasEval);

            if ($hasAnyWorkData && $mutuWeightSum > 0) {
                $sumMutu = 0.0;
                $sumProd = 0.0;
                $parts   = [];
                foreach ($activePillars as $p) {
                    $normMutuW = $p['weight'] / $mutuWeightSum;
                    $sumMutu  += $p['mutu'] * $normMutuW;
                    if ($p['prod'] !== null && $prodWeightSum > 0) {
                        $normProdW = $p['weight'] / $prodWeightSum;
                        $sumProd  += $p['prod'] * $normProdW;
                    }
                    $parts[] = round($p['weight'] * 100) . '% ' . $p['label'];
                }
                $skorMutu = round($sumMutu, 1);
                $skorProd = ($prodWeightSum > 0) ? round($sumProd, 1) : $skorMutu;

                $missingRoutine   = $routineTarget - $routineActive;
                $isAllRoutineDone = ($missingRoutine === 0);
                $isFullAll        = ($isAllRoutineDone && (!$useEval || $hasEval));

                if ($isFullAll || ($isAllRoutineDone && !$evalExistsInPeriod)) {
                    $statusNilai      = 'lengkap';
                    $isEligiblePodium = true;
                    $completenessTier = 10;
                    $komposisiSuffix  = ' [' . $divKey . ']';
                } elseif ($isAllRoutineDone) {
                    $statusNilai      = 'parsial_no_eval';
                    $isEligiblePodium = true;
                    $completenessTier = 9;
                    $komposisiSuffix  = ' [' . $divKey . ', Non-Eval]';
                } else {
                    $statusNilai      = 'parsial_' . $routineActive;
                    $isEligiblePodium = false;
                    $completenessTier = max(1, 9 - $missingRoutine);
                    $komposisiSuffix  = ' [' . $divKey . ', Parsial]';
                }
                $komposisi = implode(' + ', $parts) . $komposisiSuffix;
            } else {
                $skorMutu         = null;
                $skorProd         = null;
                $komposisi        = 'Belum Ada Nilai [' . $divKey . ']';
                $statusNilai      = 'belum_dinilai';
                $isEligiblePodium = false;
                $completenessTier = 0;
            }

            // Ambil penalti SLA approval TTD dokumen (PO & SPH)
            $slaInfo         = isset($slaPenaltyMap[$uid]) ? $slaPenaltyMap[$uid] : null;
            $slaPenaltyPts   = $slaInfo ? (float)$slaInfo['penalty_pts'] : 0.0;
            $slaLate1d       = $slaInfo ? (int)$slaInfo['late_count_1d'] : 0;
            $slaLate2d       = $slaInfo ? (int)$slaInfo['late_count_2d'] : 0;
            $slaTotalLate    = $slaInfo ? (int)$slaInfo['total_late'] : 0;
            $slaIncidents    = $slaInfo ? $slaInfo['incidents'] : [];

            if ($skorMutu !== null) {
                $skorAkhirFormula = round(($skorMutu * 0.60) + ($skorProd * 0.40), 1);
                // Terapkan bonus proyek ekstra (maks +5.0), potongan penalti SLA, lalu batas plafon SP (SP0=100, SP1=80, SP2=60, SP3=40)
                $skorAkhirRaw     = min(100.0, max(0.0, round($skorAkhirFormula + $taskBonusPts - $slaPenaltyPts, 1)));
                $skorAkhir        = min($skorAkhirRaw, (float)$spCap);
                $isCappedSp       = ($skorAkhirRaw > (float)$spCap);
            } else {
                $skorAkhirFormula = null;
                $skorAkhirRaw     = null;
                $skorAkhir        = null;
                $isCappedSp       = false;
            }

            $ratingAgregat = $skorAkhir !== null ? round(($skorAkhir / 100) * 5, 2) : 0;

            if ($skorAkhir === null) {
                $grade = '-';
                $gradeLabel = 'Belum Dinilai';
                $gradeBadge = 'badge-secondary';
                $gradeColor = '#64748b';
            } elseif ($skorAkhir >= 85) {
                $grade = 'A';
                $gradeLabel = 'Sangat Baik';
                $gradeBadge = 'badge-success';
                $gradeColor = '#16a34a';
            } elseif ($skorAkhir >= 75) {
                $grade = 'B';
                $gradeLabel = 'Baik';
                $gradeBadge = 'badge-primary';
                $gradeColor = '#2563eb';
            } elseif ($skorAkhir >= 65) {
                $grade = 'C';
                $gradeLabel = 'Cukup';
                $gradeBadge = 'badge-warning';
                $gradeColor = '#d97706';
            } else {
                $grade = 'D';
                $gradeLabel = 'Kurang (PIP)';
                $gradeBadge = 'badge-danger';
                $gradeColor = '#dc2626';
            }

            $lb->divisi_kpi         = $divKey;
            $lb->bobot_divisi       = $w;
            $lb->is_exempt_task_lap = $isExemptTaskLap;
            $lb->is_exempt_task     = $isExemptTask;
            $lb->is_exempt_lap      = $isExemptLap;
            $lb->is_exempt_pk       = $isExemptPk;
            $lb->skor_task_lap      = $skorTaskLap;
            $lb->vol_task_lap       = $volTaskLap;
            $lb->target_vol_task       = $targetVolTask;
            $lb->target_vol_lap        = $targetVolLap;
            $lb->delegasi_total        = (int)$lb->delegasi_total;
            $lb->delegasi_selesai      = $delegasiSelesai;
            $lb->delegasi_selesai_baik = $delegasiBaik;
            $lb->effective_task_vol    = $effectiveTaskVol;
            $lb->extra_tasks           = $extraTasks;
            $lb->task_bonus_pts        = $taskBonusPts;
            $lb->skor_task          = $skorTask;
            $lb->skor_lap           = $skorLap;
            $lb->skor_penc          = $skorPenc;
            $lb->skor_pk            = $skorPk;
            $lb->skor_abs           = $skorAbs;
            $lb->skor_sp            = $skorSp;
            $lb->abs_hari_hadir     = $absHadir;
            $lb->abs_hari_tepat     = $absTepat;
            $lb->abs_hari_terlambat = $absTerlambat;
            $lb->abs_hari_cuti      = $absCuti;
            $lb->abs_hari_izin      = $absIzinSakit;
            $lb->abs_hari_kerja     = $hariKerjaElapsed;
            $lb->skor_eval          = $skorEval;
            $lb->eval_label         = $evalLabel;
            $lb->sp_level           = $spLevel;
            $lb->sp_cap             = $spCap;
            $lb->sp_label           = $spLabel;
            $lb->sp_kode            = $spKode;
            $lb->sp_akhir           = $spAkhir;
            $lb->avg_nilai_pk       = ($isExemptPk || $lb->avg_nilai_pk === null) ? null : (float)$lb->avg_nilai_pk;
            $lb->total_pk           = (int)$lb->total_pk;
            $lb->skor_mutu          = $skorMutu;
            $lb->skor_prod          = $skorProd;
            $lb->total_pencapaian   = (int)$lb->total_pencapaian;
            $lb->skor_formula       = $skorAkhirFormula;
            $lb->sla_penalty_pts    = $slaPenaltyPts;
            $lb->sla_late_1d        = $slaLate1d;
            $lb->sla_late_2d        = $slaLate2d;
            $lb->sla_total_late     = $slaTotalLate;
            $lb->sla_incidents      = $slaIncidents;
            $lb->skor_akhir_raw     = $skorAkhirRaw;
            $lb->skor_akhir         = $skorAkhir;
            $lb->is_capped_sp       = $isCappedSp;
            $lb->rating_agregat     = $ratingAgregat;
            $lb->grade              = $grade;
            $lb->grade_label        = $gradeLabel;
            $lb->grade_badge        = $gradeBadge;
            $lb->grade_color        = $gradeColor;
            $lb->komposisi          = $komposisi;
            $lb->status_nilai       = $statusNilai;
            $lb->completeness_tier  = $completenessTier;
            $lb->is_eligible_podium = $isEligiblePodium;

            if (!empty($targetReceiverIds) && in_array($uid, $targetReceiverIds, true)) {
                $myCombinedKpi = $lb;
            }

            $leaderboard[] = $lb;
        }

        usort($leaderboard, function ($a, $b) {
            if ($a->skor_akhir === null && $b->skor_akhir === null) return 0;
            if ($a->skor_akhir === null) return 1;
            if ($b->skor_akhir === null) return -1;

            if ((int)$a->completeness_tier !== (int)$b->completeness_tier) {
                return (int)$b->completeness_tier <=> (int)$a->completeness_tier;
            }

            if ($a->skor_akhir == $b->skor_akhir) {
                if ($a->skor_prod == $b->skor_prod) {
                    if ($a->effective_task_vol == $b->effective_task_vol) {
                        if ($a->total_pencapaian == $b->total_pencapaian) {
                            if ($a->total_pk == $b->total_pk) {
                                if ($a->total_poin_laporan == $b->total_poin_laporan) {
                                    return (int)$b->abs_hari_hadir <=> (int)$a->abs_hari_hadir;
                                }
                                return (int)$b->total_poin_laporan <=> (int)$a->total_poin_laporan;
                            }
                            return (int)$b->total_pk <=> (int)$a->total_pk;
                        }
                        return (int)$b->total_pencapaian <=> (int)$a->total_pencapaian;
                    }
                    return ($b->effective_task_vol < $a->effective_task_vol) ? -1 : 1;
                }
                return ($b->skor_prod < $a->skor_prod) ? -1 : 1;
            }
            return ($b->skor_akhir < $a->skor_akhir) ? -1 : 1;
        });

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
        return $cacheDir . DIRECTORY_SEPARATOR . 'kpi_dash_podium_v8_' . (int)$yInt . '_s' . (int)$smtInt . '.json';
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
