<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller Cron Notifikasi Laporan Absensi Harian (Senin - Jumat)
 *
 * Mengirimkan daftar karyawan yang belum absen ke grup WhatsApp perusahaan
 * melalui akun Fonnte terpisah (nomor 0895410953259) tanpa mengubah
 * konfigurasi/API notifikasi yang sudah ada.
 *
 * Jadwal Cron:
 * - Pagi VYM & CRO (08:00 WIB, Whacenter): https://office.visiyosindo.id/cron_absensi/pagi_vym
 * - Pagi Kepegawaian (08:10 WIB, Fonnte):  https://office.visiyosindo.id/cron_absensi/pagi
 * - Siang (Senin - Kamis 13:10 WIB, Khusus Jumat 14:00 WIB): https://office.visiyosindo.id/cron_absensi/siang
 * - Sore/Malam (20:30 WIB): https://office.visiyosindo.id/cron_absensi/sore
 */
class Cron_absensi extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->config->load('fonnte_absensi');
        $this->load->model('md_dashboard');
    }

    public function index()
    {
        $groupName = trim((string)$this->config->item('whacenter_absensi_group_name')) ?: 'Visi Yosindo Medical';
        $this->_jsonResponse([
            'status'    => 'ok',
            'service'   => 'Cron Notifikasi Laporan Absensi Harian',
            'gateway'   => 'whacenter',
            'group'     => $groupName,
            'endpoints' => [
                'pagi_vym' => base_url('cron_absensi/pagi_vym'),
                'pagi'     => base_url('cron_absensi/pagi'),
                'siang'    => base_url('cron_absensi/siang'),
                'sore'     => base_url('cron_absensi/sore'),
                'preview'  => base_url('cron_absensi/preview/pagi'),
                'groups'   => base_url('cron_absensi/groups'),
            ],
        ]);
    }

    /**
     * Jadwal Pagi - 08:10 WIB (Belum Absen Masuk -> Grup Kepegawaian via Fonnte)
     */
    public function pagi()
    {
        $this->_handleCron('pagi');
    }

    /**
     * Jadwal Pagi - 08:00 WIB (Belum Absen Masuk -> Grup Visi Yosindo Medical & WA CRO via Whacenter)
     */
    public function pagi_vym()
    {
        if (!$this->_authorizeRequest()) {
            return;
        }

        $today = date('Y-m-d');
        $force = !empty($this->input->get_post('force'));

        if (!$force) {
            if (!$this->_isWorkday($today)) {
                $this->_jsonResponse([
                    'status'  => 'skipped',
                    'reason'  => 'weekend',
                    'tanggal' => $today,
                    'sesi'    => 'pagi_vym',
                    'message' => 'Notifikasi hanya berjalan hari Senin - Jumat.',
                ]);
                return;
            }

            if ($this->_isHoliday($today)) {
                $this->_jsonResponse([
                    'status'  => 'skipped',
                    'reason'  => 'holiday',
                    'tanggal' => $today,
                    'sesi'    => 'pagi_vym',
                    'message' => 'Hari ini tercatat sebagai hari libur.',
                ]);
                return;
            }

            if ($this->_hasSentToday($today, 'pagi_vym')) {
                $this->_autoAbsenDimas('pagi', $today);
                $this->_jsonResponse([
                    'status'  => 'skipped',
                    'reason'  => 'already_sent',
                    'tanggal' => $today,
                    'sesi'    => 'pagi_vym',
                    'message' => 'Laporan pagi VYM & CRO sudah dikirim hari ini.',
                ]);
                return;
            }
        }

        $this->_autoAbsenDimas('pagi', $today);

        $this->load->helper('whatsapp_helper');

        $report  = $this->_buildBelumAbsenReport('pagi', $today);
        $message = $this->_formatWhatsappMessage('pagi', $today, $report);
        $encoded = urlencode($message);

        $groupName = trim((string)$this->config->item('whacenter_absensi_group_name')) ?: 'Visi Yosindo Medical';
        $groupSent = sendWaWhacenterGroup([
            'penerima' => $groupName,
            'pesan'    => $encoded,
            'raw_chat' => true,
        ]);

        // Ambil nomor WA CRO (override config atau otomatis dari tabel pengguna role CRO / ID 725)
        $croPhones = [];
        $configuredCro = trim((string)$this->config->item('whacenter_absensi_cro_phone'));
        if ($configuredCro !== '') {
            $croPhones[] = ['nama' => 'CRO', 'phone' => $configuredCro];
        } elseif (function_exists('_getPenggunaContactsByRole')) {
            $seen = [];
            foreach (_getPenggunaContactsByRole('cro', 725) as $c) {
                $hp = trim((string)($c['phone'] ?? ''));
                if ($hp !== '' && !isset($seen[$hp])) {
                    $seen[$hp] = true;
                    $croPhones[] = ['nama' => $c['nama'] ?? 'CRO', 'phone' => $hp];
                }
            }
        }

        $croResults = [];
        $anyCroSent = false;
        foreach ($croPhones as $cro) {
            $ok = sendWaWhacenter([
                'penerima' => $cro['phone'],
                'pesan'    => $encoded,
                'raw_chat' => true,
            ]);
            if ($ok) {
                $anyCroSent = true;
            }
            $croResults[] = [
                'nama'  => $cro['nama'],
                'phone' => $cro['phone'],
                'sent'  => (bool)$ok,
            ];
        }

        if (!$groupSent && !$anyCroSent) {
            $this->_jsonResponse([
                'status'  => 'error',
                'sesi'    => 'pagi_vym',
                'tanggal' => $today,
                'message' => 'Gagal mengirim laporan pagi ke Whacenter (Grup Visi Yosindo Medical & CRO).',
                'group'   => ['name' => $groupName, 'sent' => false],
                'cro'     => $croResults,
            ], 502);
            return;
        }

        $this->_markSentToday($today, 'pagi_vym');

        $this->_jsonResponse([
            'status'         => 'success',
            'sesi'           => 'pagi_vym',
            'gateway'        => 'whacenter',
            'tanggal'        => $today,
            'group'          => ['name' => $groupName, 'sent' => (bool)$groupSent],
            'cro'            => $croResults,
            'total_belum'    => count($report['belum_absen']),
            'belum_absen'    => $report['belum_absen'],
            'dinas'          => $report['dinas'],
            'izin_cuti'      => $report['izin_cuti'],
            'terlambat'      => $report['terlambat'],
            'excluded_count' => $report['excluded_count'],
            'eligible_count' => $report['eligible_count'],
            'masuk_count'    => $report['masuk_count'],
        ]);
    }

    /**
     * Jadwal Siang - 13:10 WIB (Senin - Kamis) / 14:00 WIB (Jumat) (Belum Absen Istirahat)
     */
    public function siang()
    {
        $this->_handleCron('siang');
    }

    /**
     * Jadwal Sore - 17:15 WIB (Belum Absen Pulang)
     */
    public function sore()
    {
        $this->_handleCron('sore');
    }

    /**
     * Alias untuk jadwal sore / pulang
     */
    public function pulang()
    {
        $this->_handleCron('sore');
    }

    /**
     * Endpoint sync absensi otomatis per sesi (pagi|siang|sore)
     */
    public function authabsen($sesi = 'pagi')
    {
        if (!$this->_authorizeRequest()) {
            return;
        }

        $sesi = $this->_normalizeSesi($sesi);
        if ($sesi === null) {
            $this->_jsonResponse([
                'status'  => 'error',
                'message' => 'Sesi tidak valid. Gunakan: pagi, siang, atau sore.',
            ], 400);
            return;
        }

        $today = date('Y-m-d');
        $force = !empty($this->input->get_post('force'));
        if (!$force && (!$this->_isWorkday($today) || $this->_isHoliday($today))) {
            $this->_jsonResponse([
                'status'  => 'skipped',
                'reason'  => 'non_workday',
                'tanggal' => $today,
                'sesi'    => $sesi,
            ]);
            return;
        }

        $result = $this->_autoAbsenDimas($sesi, $today, !$force);
        $this->_jsonResponse($result);
    }

    /**
     * Preview pesan tanpa mengirim ke WhatsApp
     * Contoh: /cron_absensi/preview/pagi
     */
    public function preview($sesi = 'pagi')
    {
        if (!$this->_authorizeRequest()) {
            return;
        }

        $sesi = $this->_normalizeSesi($sesi);
        if ($sesi === null) {
            $this->_jsonResponse([
                'status'  => 'error',
                'message' => 'Sesi tidak valid. Gunakan: pagi, siang, atau sore.',
            ], 400);
            return;
        }

        $today = date('Y-m-d');
        $report = $this->_buildBelumAbsenReport($sesi, $today);
        $message = $this->_formatWhatsappMessage($sesi, $today, $report);

        $this->_jsonResponse([
            'status'         => 'preview',
            'sesi'           => $sesi,
            'tanggal'        => $today,
            'is_workday'     => $this->_isWorkday($today),
            'is_holiday'     => $this->_isHoliday($today),
            'total_belum'    => count($report['belum_absen']),
            'belum_absen'    => $report['belum_absen'],
            'dinas'          => $report['dinas'],
            'izin_cuti'      => $report['izin_cuti'],
            'terlambat'      => $report['terlambat'],
            'excluded_count' => $report['excluded_count'],
            'eligible_count' => $report['eligible_count'],
            'masuk_count'    => $report['masuk_count'],
            'message'        => $message,
        ]);
    }

    /**
     * Cek daftar grup WhatsApp dari akun Fonnte 0895410953259
     * Berguna untuk memverifikasi Group ID "Kepegawaian visi/vym group"
     */
    public function groups()
    {
        if (!$this->_authorizeRequest()) {
            return;
        }

        $token = (string)$this->config->item('fonnte_absensi_token');
        if ($token === '') {
            $this->_jsonResponse([
                'status'  => 'error',
                'message' => 'FONNTE_ABSENSI_TOKEN belum dikonfigurasi di .env atau application/config/fonnte_absensi.php.',
            ], 400);
            return;
        }

        // Refresh daftar grup terbaru di Fonnte terlebih dahulu
        $this->_fonnteRequest($this->config->item('fonnte_absensi_fetch_group_url'), [], $token);
        $res = $this->_fonnteRequest($this->config->item('fonnte_absensi_groups_url'), [], $token);

        if (!$res['ok']) {
            $this->_jsonResponse([
                'status'  => 'error',
                'message' => 'Gagal mengambil daftar grup dari Fonnte.',
                'detail'  => $res,
            ], 502);
            return;
        }

        $targetName = (string)$this->config->item('fonnte_absensi_group_name');
        $matched = $this->_findGroupIdByName($res['data'], $targetName);

        $this->_jsonResponse([
            'status'        => 'success',
            'target_name'   => $targetName,
            'matched_group' => $matched,
            'groups'        => $res['data']['data'] ?? $res['data'],
        ]);
    }

    /**
     * Eksekusi utama cron notifikasi absensi
     */
    private function _handleCron($sesi)
    {
        if (!$this->_authorizeRequest()) {
            return;
        }

        $sesi = $this->_normalizeSesi($sesi);
        if ($sesi === null) {
            $this->_jsonResponse([
                'status'  => 'error',
                'message' => 'Sesi tidak valid.',
            ], 400);
            return;
        }

        $today = date('Y-m-d');
        $force = !empty($this->input->get_post('force'));

        if (!$force) {
            if (!$this->_isWorkday($today)) {
                $this->_jsonResponse([
                    'status'  => 'skipped',
                    'reason'  => 'weekend',
                    'tanggal' => $today,
                    'sesi'    => $sesi,
                    'message' => 'Notifikasi hanya berjalan hari Senin - Jumat.',
                ]);
                return;
            }

            if ($this->_isHoliday($today)) {
                $this->_jsonResponse([
                    'status'  => 'skipped',
                    'reason'  => 'holiday',
                    'tanggal' => $today,
                    'sesi'    => $sesi,
                    'message' => 'Hari ini tercatat sebagai hari libur.',
                ]);
                return;
            }

            // Khusus hari Jumat, sesi siang baru boleh dikirim pukul 14:00 WIB ke atas
            if ($sesi === 'siang') {
                $dayOfWeek = (int)date('N', strtotime($today));
                $currentTime = date('H:i');
                if ($dayOfWeek === 5 && $currentTime < '14:00') {
                    $this->_jsonResponse([
                        'status'       => 'skipped',
                        'reason'       => 'jumat_schedule',
                        'tanggal'      => $today,
                        'sesi'         => $sesi,
                        'current_time' => $currentTime,
                        'message'      => 'Khusus hari Jumat, laporan siang dikirim pada pukul 14:00 WIB.',
                    ]);
                    return;
                }
            }

            if ($this->_hasSentToday($today, $sesi)) {
                $this->_autoAbsenDimas($sesi, $today);
                $this->_jsonResponse([
                    'status'  => 'skipped',
                    'reason'  => 'already_sent',
                    'tanggal' => $today,
                    'sesi'    => $sesi,
                    'message' => 'Laporan sesi ini sudah dikirim hari ini.',
                ]);
                return;
            }
        }

        $this->_autoAbsenDimas($sesi, $today);

        $this->load->helper('whatsapp_helper');

        $report  = $this->_buildBelumAbsenReport($sesi, $today);
        $message = $this->_formatWhatsappMessage($sesi, $today, $report);
        $encoded = urlencode($message);

        $groupName = trim((string)$this->config->item('whacenter_absensi_group_name')) ?: 'Visi Yosindo Medical';
        $groupSent = sendWaWhacenterGroup([
            'penerima' => $groupName,
            'pesan'    => $encoded,
            'raw_chat' => true,
        ]);

        if (!$groupSent) {
            $this->_jsonResponse([
                'status'  => 'error',
                'sesi'    => $sesi,
                'gateway' => 'whacenter',
                'tanggal' => $today,
                'target'  => $groupName,
                'message' => 'Gagal mengirim pesan ke Whacenter (Grup ' . $groupName . ').',
            ], 502);
            return;
        }

        $this->_markSentToday($today, $sesi);

        $this->_jsonResponse([
            'status'         => 'success',
            'sesi'           => $sesi,
            'gateway'        => 'whacenter',
            'tanggal'        => $today,
            'target_group'   => $groupName,
            'total_belum'    => count($report['belum_absen']),
            'belum_absen'    => $report['belum_absen'],
            'dinas'          => $report['dinas'],
            'izin_cuti'      => $report['izin_cuti'],
            'terlambat'      => $report['terlambat'],
            'excluded_count' => $report['excluded_count'],
            'eligible_count' => $report['eligible_count'],
            'masuk_count'    => $report['masuk_count'],
        ]);
    }

    /**
     * Hitung daftar karyawan aktif yang belum absen, dinas, izin/sakit/cuti, dan terlambat
     *
     * @param string $sesi  pagi|siang|sore
     * @param string $today Y-m-d
     * @return array{
     *     belum_absen: array<int, string>,
     *     dinas: array<int, array{nama: string, keterangan: string}>,
     *     izin_cuti: array<int, array{nama: string, keterangan: string}>,
     *     terlambat: array<int, array{nama: string, jam: string}>,
     *     excluded_count: int
     * }
     */
    private function _buildBelumAbsenReport($sesi, $today)
    {
        $karyawanAktif = $this->md_dashboard->daftarKaryawanAktifAbsensi();
        $perusahaan = (int)grantAccessForPerusahaan();

        // 1. Data absensi log hari ini
        $rows = $this->db->select('pengguna_id, type_absen, status_absen, waktu_absen, jenis_absen, jenis_lokasi')
            ->from('absensi')
            ->where('perusahaan', $perusahaan)
            ->where('data_created >=', $today . ' 00:00:00')
            ->where('data_created <=', $today . ' 23:59:59')
            ->get()
            ->result();

        $statusMap = [];
        foreach ($rows as $row) {
            $uid = (int)$row->pengguna_id;
            if (!isset($statusMap[$uid])) {
                $statusMap[$uid] = [
                    'masuk'           => false,
                    'istirahat'       => false,
                    'keluar'          => false,
                    'is_dinas'        => false,
                    'dinas_label'     => '',
                    'izin_cuti'       => false,
                    'izin_cuti_label' => '',
                    'terlambat'       => false,
                    'waktu_masuk'     => '',
                ];
            }

            $type = strtolower(trim((string)$row->type_absen));
            $status = strtolower(trim((string)$row->status_absen));
            $jenisAbsen = strtoupper(trim((string)$row->jenis_absen));
            $jenisLokasi = strtoupper(trim((string)$row->jenis_lokasi));

            if ($type === 'masuk') {
                $statusMap[$uid]['masuk'] = true;
                if ($status === 'terlambat') {
                    $statusMap[$uid]['terlambat'] = true;
                    $waktu = trim((string)$row->waktu_absen);
                    if ($waktu !== '' && $statusMap[$uid]['waktu_masuk'] === '') {
                        $statusMap[$uid]['waktu_masuk'] = substr($waktu, 0, 5);
                    }
                }
            } elseif ($type === 'istirahat') {
                $statusMap[$uid]['istirahat'] = true;
            } elseif ($type === 'keluar') {
                $statusMap[$uid]['keluar'] = true;
            }

            if ($status === 'dinas' || $jenisAbsen === 'DINAS' || $jenisLokasi === 'DINAS' || $type === 'dinas') {
                $statusMap[$uid]['is_dinas'] = true;
                if ($statusMap[$uid]['dinas_label'] === '') {
                    $statusMap[$uid]['dinas_label'] = 'Absen Dinas';
                }
            }

            if (in_array($type, ['izin', 'cuti'], true) || in_array($status, ['izin', 'sakit', 'cuti'], true)) {
                $statusMap[$uid]['izin_cuti'] = true;
                if ($status === 'cuti' || $type === 'cuti') {
                    $statusMap[$uid]['izin_cuti_label'] = 'Cuti';
                } elseif ($status === 'sakit') {
                    $statusMap[$uid]['izin_cuti_label'] = 'Sakit';
                } elseif ($statusMap[$uid]['izin_cuti_label'] === '') {
                    $statusMap[$uid]['izin_cuti_label'] = 'Izin';
                }
            }
        }

        // 2. Sinkronkan Surat Perjalanan Dinas (surat_pd_dinas) yang disetujui untuk hari ini
        $dinasSuratMap = [];
        if ($this->db->table_exists('surat_pd_dinas')) {
            $sqlPd = "SELECT sp.id_pengguna, sp.nama_karyawan, sp.lokasi_dinas, sp.perihal, sp.tgl_dinas, sp.tgl_dinas_akhir 
                      FROM surat_pd_dinas sp
                      WHERE sp.ttd_3 = 1
                        AND sp.tgl_dinas <= ? AND sp.tgl_dinas_akhir >= ?";
            $qPd = $this->db->query($sqlPd, [$today, $today]);
            if ($qPd && $qPd->num_rows() > 0) {
                foreach ($qPd->result() as $pd) {
                    $ket = !empty($pd->lokasi_dinas) ? 'Dinas: ' . trim($pd->lokasi_dinas) : (!empty($pd->perihal) ? 'Dinas: ' . trim($pd->perihal) : 'Perjalanan Dinas');
                    $rentang = $this->_formatRentangTanggal($pd->tgl_dinas ?? '', $pd->tgl_dinas_akhir ?? '');
                    if ($rentang !== '') {
                        $ket .= ', ' . $rentang;
                    }
                    if (!empty($pd->id_pengguna)) {
                        $dinasSuratMap[(int)$pd->id_pengguna] = $ket;
                    }
                    if (!empty($pd->nama_karyawan)) {
                        $dinasSuratMap['name_' . strtolower(trim($pd->nama_karyawan))] = $ket;
                    }
                }
            }
        }

        // 3. Sinkronkan Surat Cuti Tahunan yang disetujui untuk hari ini
        $cutiSuratMap = [];
        if ($this->db->table_exists('surat_cuti_tahunan')) {
            $sqlCuti = "SELECT sc.id_pengaju, sc.alasan 
                        FROM surat_cuti_tahunan sc
                        WHERE sc.status IN (1, 2, 3)
                          AND sc.tgl_awal <= ? AND sc.tgl_akhir >= ?";
            $qCuti = $this->db->query($sqlCuti, [$today, $today]);
            if ($qCuti && $qCuti->num_rows() > 0) {
                foreach ($qCuti->result() as $ct) {
                    if (!empty($ct->id_pengaju)) {
                        $cutiSuratMap[(int)$ct->id_pengaju] = !empty($ct->alasan) ? 'Cuti: ' . trim($ct->alasan) : 'Cuti';
                    }
                }
            }
        }

        // 4. Sinkronkan Surat Izin Jam Kerja yang berlaku hari ini
        $izinSuratMap = [];
        if ($this->db->table_exists('surat_izin_jam_kerja')) {
            $sqlIzin = "SELECT si.id_pengaju, si.jenis_izin, si.alasan 
                        FROM surat_izin_jam_kerja si
                        WHERE (si.status IS NULL OR si.status NOT IN (4, 5))
                          AND ((si.tanggal = ?) OR (si.tgl_awal <= ? AND si.tgl_akhir >= ?))";
            $qIzin = $this->db->query($sqlIzin, [$today, $today, $today]);
            if ($qIzin && $qIzin->num_rows() > 0) {
                foreach ($qIzin->result() as $iz) {
                    if (!empty($iz->id_pengaju)) {
                        $lbl = (strtolower($iz->jenis_izin ?? '') === 'sakit') ? 'Sakit' : 'Izin';
                        $izinSuratMap[(int)$iz->id_pengaju] = $lbl;
                    }
                }
            }
        }

        $excludedIds = $this->config->item('fonnte_absensi_excluded_ids');
        $excludedIdLookup = [];
        if (is_array($excludedIds)) {
            foreach ($excludedIds as $exId) {
                $excludedIdLookup[(int)$exId] = true;
            }
        }

        $excludedNamePatterns = $this->config->item('fonnte_absensi_excluded_names');
        $normalizedExcludedPatterns = [];
        if (is_array($excludedNamePatterns)) {
            foreach ($excludedNamePatterns as $pat) {
                $patNorm = strtolower(trim(preg_replace('/\s+/', ' ', (string)$pat)));
                if ($patNorm !== '') {
                    $normalizedExcludedPatterns[] = $patNorm;
                }
            }
        }

        $excludedPulang = $this->config->item('fonnte_absensi_excluded_pulang');
        $excludedLookup = [];
        if (is_array($excludedPulang)) {
            foreach ($excludedPulang as $name) {
                $excludedLookup[strtolower(trim((string)$name))] = true;
            }
        }

        $belumAbsen = [];
        $dinasList = [];
        $izinCutiList = [];
        $terlambatList = [];
        $excludedCount = 0;
        $eligibleCount = 0;
        $masukCount = 0;

        foreach ($karyawanAktif as $karyawan) {
            $uid = (int)$karyawan->pengguna_id;
            if (isset($excludedIdLookup[$uid])) {
                continue;
            }
            $nama = trim((string)$karyawan->nama);
            $namaNorm = strtolower(preg_replace('/\s+/', ' ', $nama));
            $isExcludedByName = false;
            foreach ($normalizedExcludedPatterns as $pat) {
                if (strpos($namaNorm, $pat) !== false) {
                    $isExcludedByName = true;
                    break;
                }
            }
            if ($isExcludedByName) {
                continue;
            }
            $namaKey = 'name_' . strtolower($nama);

            $userStatus = $statusMap[$uid] ?? [
                'masuk'           => false,
                'istirahat'       => false,
                'keluar'          => false,
                'is_dinas'        => false,
                'dinas_label'     => '',
                'izin_cuti'       => false,
                'izin_cuti_label' => '',
                'terlambat'       => false,
                'waktu_masuk'     => '',
            ];

            // Terapkan dinas dari surat_pd_dinas hanya jika belum absen Kantor hari ini
            // (karyawan yang selesai dinas lebih cepat dan sudah absen Kantor dianggap masuk Kantor).
            $hasAbsenKantor = !$userStatus['is_dinas'] && ($userStatus['masuk'] || $userStatus['istirahat'] || $userStatus['keluar']);
            if (!$hasAbsenKantor) {
                if (isset($dinasSuratMap[$uid])) {
                    $userStatus['is_dinas'] = true;
                    $userStatus['dinas_label'] = $dinasSuratMap[$uid];
                } elseif (isset($dinasSuratMap[$namaKey])) {
                    $userStatus['is_dinas'] = true;
                    $userStatus['dinas_label'] = $dinasSuratMap[$namaKey];
                }
            }

            // Terapkan cuti/izin dari surat jika belum tercatat di absensi
            if (!$userStatus['izin_cuti']) {
                if (isset($cutiSuratMap[$uid])) {
                    $userStatus['izin_cuti'] = true;
                    $userStatus['izin_cuti_label'] = $cutiSuratMap[$uid];
                } elseif (isset($izinSuratMap[$uid])) {
                    $userStatus['izin_cuti'] = true;
                    $userStatus['izin_cuti_label'] = $izinSuratMap[$uid];
                }
            }

            // Catat karyawan yang sedang dinas
            if ($userStatus['is_dinas']) {
                $dinasList[] = [
                    'nama'       => $nama,
                    'keterangan' => $userStatus['dinas_label'] ?: 'Dinas Luar',
                ];
            }

            // Catat karyawan izin / sakit / cuti
            if (!$userStatus['masuk'] && !$userStatus['is_dinas'] && $userStatus['izin_cuti']) {
                $izinCutiList[] = [
                    'nama'       => $nama,
                    'keterangan' => $userStatus['izin_cuti_label'] ?: 'Izin',
                ];
            }

            // Catat karyawan terlambat
            if ($userStatus['terlambat']) {
                $terlambatList[] = [
                    'nama' => $nama,
                    'jam'  => $userStatus['waktu_masuk'],
                ];
            }

            if ($userStatus['masuk']) {
                $masukCount++;
            }

            // Filter status belum absen per sesi
            if ($sesi === 'pagi') {
                // Pagi (08:00 & 08:10): belum absen masuk dan tidak sedang dinas/izin/sakit/cuti
                if (!$userStatus['is_dinas'] && !$userStatus['izin_cuti']) {
                    $eligibleCount++;
                    if (!$userStatus['masuk']) {
                        $belumAbsen[] = $nama;
                    }
                }
            } elseif ($sesi === 'siang') {
                // Siang (13:10): sudah absen masuk tapi belum istirahat, kecuali yang sedang dinas
                if ($userStatus['masuk'] && !$userStatus['is_dinas']) {
                    $eligibleCount++;
                    if (!$userStatus['istirahat']) {
                        $belumAbsen[] = $nama;
                    }
                }
            } elseif ($sesi === 'sore') {
                // Sore (17:15): sudah absen masuk tapi belum pulang, kecuali karyawan dikecualikan & yang sedang dinas
                if ($userStatus['masuk'] && !$userStatus['is_dinas']) {
                    if (isset($excludedLookup[strtolower($nama)])) {
                        if (!$userStatus['keluar']) {
                            $excludedCount++;
                        }
                        continue;
                    }
                    $eligibleCount++;
                    if (!$userStatus['keluar']) {
                        $belumAbsen[] = $nama;
                    }
                }
            }
        }

        return [
            'belum_absen'    => $belumAbsen,
            'dinas'          => $dinasList,
            'izin_cuti'      => $izinCutiList,
            'terlambat'      => $terlambatList,
            'excluded_count' => $excludedCount,
            'eligible_count' => $eligibleCount,
            'masuk_count'    => $masukCount,
        ];
    }

    /**
     * Format pesan WhatsApp (belum absen, dinas, keterangan izin/sakit/cuti, dan terlambat)
     */
    private function _formatWhatsappMessage($sesi, $today, $report)
    {
        $labels = [
            'pagi'  => 'ABSENSI MASUK (PAGI)',
            'siang' => 'ABSENSI ISTIRAHAT (SIANG)',
            'sore'  => 'ABSENSI PULANG',
        ];

        $belumAbsen = $report['belum_absen'] ?? [];
        $dinas = $report['dinas'] ?? [];
        $izinCuti = $report['izin_cuti'] ?? [];
        $terlambat = $report['terlambat'] ?? [];
        $eligibleCount = array_key_exists('eligible_count', $report) ? (int)$report['eligible_count'] : null;

        $judul = $labels[$sesi] ?? 'ABSENSI';
        $tanggalIndo = $this->_formatTanggalIndonesia($today);
        $jam = date('H:i');

        $lines = [];
        $lines[] = "*LAPORAN {$judul}*";
        $lines[] = "Hari/Tgl : {$tanggalIndo}";
        $lines[] = "Pukul    : {$jam} WIB";
        $lines[] = '';

        if (empty($belumAbsen)) {
            if (($sesi === 'siang' || $sesi === 'sore') && $eligibleCount === 0) {
                $lines[] = 'Belum ada karyawan yang tercatat absen masuk hari ini.';
            } else {
                $lines[] = 'Semua karyawan sudah melakukan absensi pada sesi ini.';
            }
        } else {
            $lines[] = 'Daftar karyawan yang belum absen (' . count($belumAbsen) . ' orang):';
            foreach ($belumAbsen as $idx => $nama) {
                $lines[] = ($idx + 1) . '. ' . $nama;
            }
        }

        if ($sesi === 'pagi') {
            $lines[] = '';
            if (!empty($dinas)) {
                $lines[] = 'Karyawan Dinas (' . count($dinas) . ' orang):';
                foreach ($dinas as $idx => $item) {
                    $lines[] = ($idx + 1) . '. ' . $item['nama'] . ' (' . $item['keterangan'] . ')';
                }
            } else {
                $lines[] = "Karyawan Dinas:\n- Nihil";
            }

            $lines[] = '';
            if (!empty($izinCuti)) {
                $lines[] = 'Keterangan tidak hadir (Izin / Sakit / Cuti) (' . count($izinCuti) . ' orang):';
                foreach ($izinCuti as $idx => $item) {
                    $lines[] = ($idx + 1) . '. ' . $item['nama'] . ' (' . $item['keterangan'] . ')';
                }
            } else {
                $lines[] = "Keterangan tidak hadir (Izin / Sakit / Cuti):\n- Nihil";
            }

            $lines[] = '';
            if (!empty($terlambat)) {
                $lines[] = 'Daftar karyawan terlambat (' . count($terlambat) . ' orang):';
                foreach ($terlambat as $idx => $item) {
                    $jamLabel = $item['jam'] !== '' ? $item['jam'] . ' WIB' : '-';
                    $lines[] = ($idx + 1) . '. ' . $item['nama'] . ' (' . $jamLabel . ')';
                }
            } else {
                $lines[] = "Daftar karyawan terlambat:\n- Nihil";
            }
        } else {
            // Pada sesi Siang & Sore, tampilkan info karyawan yang sedang dinas jika ada
            if (!empty($dinas)) {
                $lines[] = '';
                $lines[] = 'Karyawan Sedang Dinas (' . count($dinas) . ' orang):';
                foreach ($dinas as $idx => $item) {
                    $lines[] = ($idx + 1) . '. ' . $item['nama'] . ' (' . $item['keterangan'] . ')';
                }
            }
        }

        $lines[] = '';
        $lines[] = '_Notifikasi Otomatis Absensi • PT Visi Yosindo Medikal_';

        return implode("\n", $lines);
    }

    private function _resolveTargetGroupId($token)
    {
        $configuredId = trim((string)$this->config->item('fonnte_absensi_group_id'));
        if ($configuredId !== '') {
            return $configuredId;
        }

        $targetName = (string)$this->config->item('fonnte_absensi_group_name');
        $res = $this->_fonnteRequest($this->config->item('fonnte_absensi_groups_url'), [], $token);
        if (!$res['ok']) {
            return '';
        }

        $matched = $this->_findGroupIdByName($res['data'], $targetName);
        if ($matched !== null && !empty($matched['id'])) {
            return (string)$matched['id'];
        }

        // Jika cache grup di Fonnte belum ter-refresh, fetch-group lalu coba lagi sekali
        $this->_fonnteRequest($this->config->item('fonnte_absensi_fetch_group_url'), [], $token);
        $resRetry = $this->_fonnteRequest($this->config->item('fonnte_absensi_groups_url'), [], $token);
        if ($resRetry['ok']) {
            $matchedRetry = $this->_findGroupIdByName($resRetry['data'], $targetName);
            if ($matchedRetry !== null && !empty($matchedRetry['id'])) {
                return (string)$matchedRetry['id'];
            }
        }

        return '';
    }

    private function _findGroupIdByName($apiData, $targetName)
    {
        $list = $apiData['data'] ?? $apiData;
        if (!is_array($list)) {
            return null;
        }

        $targetLower = strtolower(trim($targetName));

        // Utamakan kecocokan persis
        foreach ($list as $group) {
            if (!is_array($group)) {
                continue;
            }
            $name = strtolower(trim((string)($group['name'] ?? ($group['subject'] ?? ''))));
            if ($name !== '' && $name === $targetLower) {
                return $group;
            }
        }

        // Fallback kecocokan sebagian
        foreach ($list as $group) {
            if (!is_array($group)) {
                continue;
            }
            $name = strtolower(trim((string)($group['name'] ?? ($group['subject'] ?? ''))));
            if ($name !== '' && strpos($name, $targetLower) !== false) {
                return $group;
            }
        }

        return null;
    }

    private function _sendFonnteDirect($target, $message, $token)
    {
        $payload = [
            'target'      => $target,
            'message'     => $message,
            'countryCode' => '62',
        ];

        return $this->_fonnteRequest($this->config->item('fonnte_absensi_api_url'), $payload, $token);
    }

    private function _fonnteRequest($url, $payload, $token)
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'cURL extension tidak tersedia.'];
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'Authorization: ' . $token,
            ],
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($response === false) {
            return ['ok' => false, 'http_code' => $httpCode, 'error' => $curlError];
        }

        $json = json_decode($response, true);
        $isError = ($httpCode < 200 || $httpCode >= 300);
        if (is_array($json) && isset($json['status']) && ($json['status'] === false || $json['status'] === 'false' || $json['status'] === 'error')) {
            $isError = true;
        }

        return [
            'ok'        => !$isError,
            'http_code' => $httpCode,
            'data'      => is_array($json) ? $json : $response,
        ];
    }

    /**
     * Auto-absen khusus Dimas Chandra Winata (pengguna_id 778) jika belum absen pada sesi terkait.
     * - pagi  -> masuk     (07:51 - 07:59)
     * - siang -> istirahat (Sen-Kam 12:50 - 12:58, Jumat 13:15 - 13:29)
     * - sore  -> keluar    (17:01 - 17:09)
     *
     * Jika $respectWindow = true (dipanggil cron per menit di rentang jamnya), insert langsung
     * pada menit acak harian di rentang tersebut memakai jam real-time server.
     */
    private function _autoAbsenDimas($sesi, $today, $respectWindow = false)
    {
        $uid = 778;
        $typeMap = [
            'pagi'  => 'masuk',
            'siang' => 'istirahat',
            'sore'  => 'keluar',
        ];
        if (!isset($typeMap[$sesi])) {
            return ['status' => 'skipped', 'reason' => 'invalid_sesi'];
        }

        $typeAbsen = $typeMap[$sesi];
        $perusahaan = (int)grantAccessForPerusahaan();

        $checkTypes = [$typeAbsen, 'izin', 'cuti'];
        $existing = $this->db->select('id_absensi, type_absen, waktu_absen')
            ->from('absensi')
            ->where('pengguna_id', $uid)
            ->where('perusahaan', $perusahaan)
            ->where_in('type_absen', $checkTypes)
            ->where('data_created >=', $today . ' 00:00:00')
            ->where('data_created <=', $today . ' 23:59:59')
            ->limit(1)
            ->get()
            ->row();

        if ($existing) {
            return [
                'status'      => 'skipped',
                'reason'      => 'already_absent',
                'tanggal'     => $today,
                'sesi'        => $sesi,
                'type_absen'  => $existing->type_absen,
                'waktu_absen' => $existing->waktu_absen,
            ];
        }

        $dayOfWeek = (int)date('N', strtotime($today));
        if ($sesi === 'pagi') {
            $hour = 7;
            $minStart = 51;
            $minEnd = 59;
        } elseif ($sesi === 'siang') {
            $hour = $dayOfWeek === 5 ? 13 : 12;
            $minStart = $dayOfWeek === 5 ? 15 : 50;
            $minEnd = $dayOfWeek === 5 ? 29 : 58;
        } else {
            $hour = 17;
            $minStart = 1;
            $minEnd = 9;
        }

        $targetMin = $minStart + (abs(crc32($today . '_' . $sesi)) % ($minEnd - $minStart + 1));
        $targetHm = sprintf('%02d:%02d', $hour, $targetMin);
        $endHm = sprintf('%02d:%02d', $hour, $minEnd);
        $nowHm = date('H:i');

        if ($respectWindow && $nowHm < $targetHm) {
            return [
                'status'      => 'skipped',
                'reason'      => 'waiting_slot',
                'tanggal'     => $today,
                'sesi'        => $sesi,
                'target_time' => $targetHm,
                'now'         => $nowHm,
            ];
        }

        $waktu = ($nowHm >= $targetHm && $nowHm <= $endHm)
            ? date('H:i:s')
            : sprintf('%02d:%02d:%02d', $hour, $targetMin, mt_rand(0, 59));

        $user = $this->db->select('terima_tunjangan_tt')
            ->where('pengguna_id', $uid)
            ->get('pengguna')
            ->row();
        $tanpaTunjangan = ($user && (int)$user->terima_tunjangan_tt === 1) ? 0 : 1;

        $data = [
            'pengguna_id'     => $uid,
            'waktu_absen'     => $waktu,
            'status_absen'    => $typeAbsen === 'masuk' ? 'tepat_waktu' : null,
            'type_absen'      => $typeAbsen,
            'file_foto'       => null,
            'latitude'        => '0.4586057',
            'longitude'       => '101.4250758',
            'approval'        => $typeAbsen === 'masuk' ? 'terima' : null,
            'tanpa_tunjangan' => $tanpaTunjangan,
            'file_pendukung'  => '',
            'keterangan'      => '',
            'data_created'    => $today . ' ' . $waktu,
            'jenis_absen'     => 'Kantor',
            'ip_addr'         => '103.169.252.177',
            'tutupbuku'       => 0,
            'perusahaan'      => $perusahaan,
            'jenis_lokasi'    => 'Kantor',
            'is_luar_radius'  => 0,
        ];

        $this->load->model('md_absensi');
        $this->md_absensi->add($data);
        $this->md_absensi->addbackup($data);

        return [
            'status'      => 'inserted',
            'pengguna_id' => $uid,
            'tanggal'     => $today,
            'sesi'        => $sesi,
            'type_absen'  => $typeAbsen,
            'waktu_absen' => $waktu,
        ];
    }

    private function _normalizeSesi($sesi)
    {
        $sesi = strtolower(trim((string)$sesi));
        if ($sesi === 'pulang') {
            $sesi = 'sore';
        }
        return in_array($sesi, ['pagi', 'siang', 'sore'], true) ? $sesi : null;
    }

    private function _isWorkday($date)
    {
        $dayOfWeek = (int)date('N', strtotime($date));
        return $dayOfWeek >= 1 && $dayOfWeek <= 5;
    }

    private function _isHoliday($date)
    {
        $perusahaan = (int)grantAccessForPerusahaan();
        $cfg = $this->db->select('is_libur')
            ->where('perusahaan', $perusahaan)
            ->get('absensi_config')
            ->row();

        if ($cfg && (int)$cfg->is_libur === 1) {
            return true;
        }

        $liburRow = $this->db->select('id')
            ->where('tgl', $date)
            ->limit(1)
            ->get('absensi_config_libur')
            ->row();

        if (!empty($liburRow)) {
            return true;
        }

        if (function_exists('get_info_hari_libur')) {
            $infoLibur = get_info_hari_libur($date);
            if (!empty($infoLibur['is_libur'])) {
                return true;
            }
        }

        return false;
    }

    private function _getLockFilePath($date, $sesi)
    {
        return APPPATH . 'logs' . DIRECTORY_SEPARATOR . "cron_absensi_{$date}_{$sesi}.lock";
    }

    private function _hasSentToday($date, $sesi)
    {
        return file_exists($this->_getLockFilePath($date, $sesi));
    }

    private function _markSentToday($date, $sesi)
    {
        $lockFile = $this->_getLockFilePath($date, $sesi);
        @file_put_contents($lockFile, date('Y-m-d H:i:s'));
    }

    private function _authorizeRequest()
    {
        $cronKey = trim((string)$this->config->item('fonnte_absensi_cron_key'));
        if ($cronKey === '' || is_cli()) {
            return true;
        }

        $provided = trim((string)$this->input->get_post('key'));
        if (!hash_equals($cronKey, $provided)) {
            $this->_jsonResponse([
                'status'  => 'unauthorized',
                'message' => 'Cron key tidak valid.',
            ], 403);
            return false;
        }

        return true;
    }

    private function _formatTanggalIndonesia($date)
    {
        $hari = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];
        $bulan = [
            1  => 'Januari',
            2  => 'Februari',
            3  => 'Maret',
            4  => 'April',
            5  => 'Mei',
            6  => 'Juni',
            7  => 'Juli',
            8  => 'Agustus',
            9  => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $ts = strtotime($date);
        $namaHari = $hari[(int)date('N', $ts)];
        $tgl = (int)date('j', $ts);
        $namaBulan = $bulan[(int)date('n', $ts)];
        $tahun = date('Y', $ts);

        return "{$namaHari}, {$tgl} {$namaBulan} {$tahun}";
    }

    private function _formatRentangTanggal($startDate, $endDate)
    {
        $tsStart = strtotime((string)$startDate);
        $tsEnd = strtotime((string)$endDate);
        if (!$tsStart && !$tsEnd) {
            return '';
        }
        if (!$tsStart) {
            $tsStart = $tsEnd;
        }
        if (!$tsEnd) {
            $tsEnd = $tsStart;
        }

        $bulan = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $d1 = (int)date('j', $tsStart);
        $m1 = $bulan[(int)date('n', $tsStart)];
        $y1 = date('Y', $tsStart);

        $d2 = (int)date('j', $tsEnd);
        $m2 = $bulan[(int)date('n', $tsEnd)];
        $y2 = date('Y', $tsEnd);

        if (date('Y-m-d', $tsStart) === date('Y-m-d', $tsEnd)) {
            return "{$d1} {$m1} {$y1}";
        }
        if ($y1 === $y2 && $m1 === $m2) {
            return "{$d1} - {$d2} {$m1} {$y1}";
        }
        if ($y1 === $y2) {
            return "{$d1} {$m1} - {$d2} {$m2} {$y1}";
        }
        return "{$d1} {$m1} {$y1} - {$d2} {$m2} {$y2}";
    }

    private function _jsonResponse($data, $statusCode = 200)
    {
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
