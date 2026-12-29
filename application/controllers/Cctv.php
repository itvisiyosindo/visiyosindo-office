<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Cctv extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_cctv');
    }

    private function requireAccess($asJson = false)
    {
        if (function_exists('canAccessCctv') && canAccessCctv()) {
            return;
        }
        if ($asJson || $this->input->is_ajax_request()) {
            $this->output
                ->set_status_header(403)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode([
                    'status' => 'error',
                    'msg' => 'Anda tidak memiliki akses ke menu CCTV.'
                ]))
                ->_display();
            exit;
        }
        redirect(base_url('dashboard'));
    }

    private function requireManage()
    {
        if (function_exists('canManageCctv') && canManageCctv()) {
            return;
        }
        $this->session->set_flashdata('cctv_error', 'Hanya Administrator yang dapat mengelola daftar kamera CCTV.');
        redirect(base_url('cctv'));
    }

    private function getStreamBaseUrl()
    {
        $raw = isset($_ENV['CCTV_STREAM_BASE_URL']) ? $_ENV['CCTV_STREAM_BASE_URL'] : getenv('CCTV_STREAM_BASE_URL');
        return Md_cctv::normalizeBaseUrl($raw ?: '/cctv-stream');
    }

    private function getSnapshotRoot()
    {
        $raw = isset($_ENV['CCTV_SNAPSHOT_DIR']) ? $_ENV['CCTV_SNAPSHOT_DIR'] : getenv('CCTV_SNAPSHOT_DIR');
        $dir = trim((string) $raw);
        if ($dir === '') {
            $dir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'cctv_snap';
        }
        Md_cctv::ensureSnapshotRoot($dir);
        return $dir;
    }

    private function getArchiveConfig()
    {
        $rawInterval = isset($_ENV['CCTV_ARCHIVE_INTERVAL_SEC']) ? $_ENV['CCTV_ARCHIVE_INTERVAL_SEC'] : getenv('CCTV_ARCHIVE_INTERVAL_SEC');
        $rawDays = isset($_ENV['CCTV_ARCHIVE_MAX_DAYS']) ? $_ENV['CCTV_ARCHIVE_MAX_DAYS'] : getenv('CCTV_ARCHIVE_MAX_DAYS');
        $rawMb = isset($_ENV['CCTV_ARCHIVE_MAX_MB']) ? $_ENV['CCTV_ARCHIVE_MAX_MB'] : getenv('CCTV_ARCHIVE_MAX_MB');

        $interval = (int) $rawInterval > 0 ? (int) $rawInterval : 300;
        $interval = max(60, min(3600, $interval));
        $maxDays = (int) $rawDays > 0 ? (int) $rawDays : 7;
        $maxDays = max(1, min(30, $maxDays));
        $maxMb = (int) $rawMb > 0 ? (int) $rawMb : 300;
        $maxMb = max(50, min(2000, $maxMb));

        return [
            'interval_sec' => $interval,
            'max_days'     => $maxDays,
            'max_mb'       => $maxMb,
            'max_bytes'    => $maxMb * 1048576,
        ];
    }

    private function resolveSnapshotCamera($id)
    {
        $cam = $this->md_cctv->getById((int) $id);
        $canManage = function_exists('canManageCctv') && canManageCctv();
        if (!$cam || (!$canManage && empty($cam->is_active))) {
            return [null, null, 404, 'not_found'];
        }
        $camBaseUrl = Md_cctv::resolveBaseUrl(isset($cam->stream_base_url) ? $cam->stream_base_url : '', $this->getStreamBaseUrl());
        $spec = Md_cctv::parseSnapshotSpec($camBaseUrl, $cam->stream_key, $cam->urutan);
        if ($spec === null) {
            return [$cam, null, 400, 'not_snapshot_mode'];
        }
        return [$cam, $spec, 200, 'ok'];
    }

    private function maybeCleanupFolder($rootDir, $folder)
    {
        if (!preg_match('/^[a-zA-Z0-9_-]{1,60}$/', (string) $folder)) {
            return;
        }
        $stamp = rtrim($rootDir, '/\\') . DIRECTORY_SEPARATOR . '.last_cleanup_' . $folder;
        $last = @filemtime($stamp);
        if ($last !== false && (time() - $last) < 60) {
            return;
        }
        @touch($stamp);
        $cfg = $this->getArchiveConfig();
        Md_cctv::cleanupSnapshots($rootDir, 2, $folder);
        Md_cctv::captureArchiveFromLive($rootDir, $folder, $cfg['interval_sec']);
        Md_cctv::pruneArchives($rootDir, $cfg['max_days'], $cfg['max_bytes']);
    }

    public function index()
    {
        $this->requireAccess(false);

        $tableReady = $this->md_cctv->isTableReady();
        $canManage = function_exists('canManageCctv') && canManageCctv();
        $locations = $tableReady ? $this->md_cctv->getLocations($canManage) : [];

        $selectedLokasi = trim((string) $this->input->get('lokasi', true));
        if ($selectedLokasi === '' && !empty($locations)) {
            $selectedLokasi = $locations[0];
        }

        $perPage = (int) $this->input->get('per_page', true);
        if (!in_array($perPage, [4, 6, 9], true)) {
            $perPage = 6;
        }
        $page = max(1, (int) $this->input->get('page', true));

        $allCameras = $tableReady ? $this->md_cctv->getCameras($selectedLokasi, $canManage) : [];
        $totalCameras = count($allCameras);
        $totalPages = max(1, (int) ceil($totalCameras / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $cameras = array_slice($allCameras, ($page - 1) * $perPage, $perPage);

        $page_data = [
            'switch'          => 'home',
            'page_name'       => 'v_cctv',
            'page_title'      => 'Live CCTV',
            'page_desc'       => 'Monitoring CCTV Kantor & Cabang',
            'table_ready'     => $tableReady,
            'can_manage'      => $canManage,
            'stream_base_url' => $this->getStreamBaseUrl(),
            'locations'       => $locations,
            'selected_lokasi' => $selectedLokasi,
            'cameras'         => $cameras,
            'total_cameras'   => $totalCameras,
            'per_page'        => $perPage,
            'current_page'    => $page,
            'total_pages'     => $totalPages,
        ];

        $this->load->view('index', $page_data);
    }

    /**
     * Endpoint untuk Nginx auth_request (/cctv/auth_check)
     * Melindungi reverse proxy /cctv-stream/ menggunakan session login CI3.
     */
    public function auth_check()
    {
        if (function_exists('canAccessCctv') && canAccessCctv()) {
            $this->output->set_status_header(200)->set_output('OK');
            return;
        }
        $this->output->set_status_header(403)->set_output('Forbidden');
    }

    /**
     * Sajikan foto FTP snapshot terbaru untuk 1 kamera (dilindungi login & role CCTV).
     */
    public function snapshot($id = 0)
    {
        $this->requireAccess(true);

        list($cam, $spec, $status, $errCode) = $this->resolveSnapshotCamera($id);
        if ($spec === null) {
            $this->output
                ->set_status_header($status)
                ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['status' => $errCode]));
            return;
        }

        $rootDir = $this->getSnapshotRoot();
        Md_cctv::ensureLocationSnapshotDir($rootDir, $spec['folder']);
        $latest = Md_cctv::findLatestSnapshot($rootDir, $spec);
        $this->maybeCleanupFolder($rootDir, $spec['folder']);

        if ($latest === null) {
            $this->output
                ->set_status_header(404)
                ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
                ->set_header('X-Snapshot-Status: waiting')
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode([
                    'status'  => 'waiting',
                    'folder'  => $spec['folder'],
                    'channel' => $spec['channel'],
                ]));
            return;
        }

        $age = max(0, time() - (int) $latest['mtime']);
        $bytes = @file_get_contents($latest['path']);
        if ($bytes === false) {
            $this->output->set_status_header(404)->set_header('Cache-Control: no-store')->set_output('');
            return;
        }

        $this->output
            ->set_status_header(200)
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_header('Pragma: no-cache')
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_header('X-Snapshot-Time: ' . date('H:i:s', (int) $latest['mtime']))
            ->set_header('X-Snapshot-Date: ' . date('Y-m-d H:i:s', (int) $latest['mtime']))
            ->set_header('X-Snapshot-Age: ' . $age)
            ->set_content_type('image/jpeg')
            ->set_output($bytes);
    }

    /**
     * Metadata daftar tanggal & timeline frame arsip 7 hari untuk 1 kamera.
     */
    public function history_meta($id = 0)
    {
        $this->requireAccess(true);

        list($cam, $spec, $status, $errCode) = $this->resolveSnapshotCamera($id);
        if ($spec === null) {
            $this->output
                ->set_status_header($status)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['status' => $errCode]));
            return;
        }

        $rootDir = $this->getSnapshotRoot();
        $cfg = $this->getArchiveConfig();
        $dates = Md_cctv::listArchiveDates($rootDir, $spec['folder'], $spec['channel']);
        $reqDate = trim((string) $this->input->get('date', true));
        $selectedDate = in_array($reqDate, $dates, true) ? $reqDate : (!empty($dates) ? $dates[0] : '');

        $frames = [];
        if ($selectedDate !== '') {
            $rawFrames = Md_cctv::listArchiveFrames($rootDir, $spec['folder'], $spec['channel'], $selectedDate);
            foreach ($rawFrames as $f) {
                $frames[] = [
                    'ts'   => $f['ts'],
                    'time' => $f['time'],
                    'sec'  => $f['sec'],
                ];
            }
        }

        $usedBytes = Md_cctv::getArchiveUsageBytes($rootDir);
        $this->output
            ->set_status_header(200)
            ->set_header('Cache-Control: no-store')
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode([
                'status'        => 'ok',
                'camera'        => $cam->nama_kamera,
                'lokasi'        => $cam->lokasi,
                'dates'         => $dates,
                'selected_date' => $selectedDate,
                'frames'        => $frames,
                'storage'       => [
                    'used_mb'      => round($usedBytes / 1048576, 1),
                    'max_mb'       => $cfg['max_mb'],
                    'max_days'     => $cfg['max_days'],
                    'interval_min' => round($cfg['interval_sec'] / 60, 1),
                ],
            ]));
    }

    /**
     * Sajikan 1 frame JPEG dari arsip terpaket 7 hari (dilindungi login & diverifikasi terhadap .idx).
     */
    public function history_frame($id = 0)
    {
        $this->requireAccess(true);

        list($cam, $spec, $status, $errCode) = $this->resolveSnapshotCamera($id);
        if ($spec === null) {
            $this->output->set_status_header($status)->set_output('');
            return;
        }

        $date = trim((string) $this->input->get('date', true));
        $ts = (int) $this->input->get('ts', true);
        $bytes = Md_cctv::readArchiveFrame($this->getSnapshotRoot(), $spec['folder'], $spec['channel'], $date, $ts);
        if ($bytes === null) {
            $this->output->set_status_header(404)->set_header('Cache-Control: no-store')->set_output('');
            return;
        }

        $this->output
            ->set_status_header(200)
            ->set_header('Cache-Control: private, max-age=86400')
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_content_type('image/jpeg')
            ->set_output($bytes);
    }

    /**
     * Endpoint / CLI untuk cron pembersihan foto FTP lama + arsip 7 hari (hard cap 300 MB).
     */
    public function cleanup_snapshots()
    {
        $authorized = is_cli() || (function_exists('canManageCctv') && canManageCctv());
        if (!$authorized) {
            $expected = isset($_ENV['CCTV_CLEANUP_TOKEN']) ? trim((string) $_ENV['CCTV_CLEANUP_TOKEN']) : trim((string) getenv('CCTV_CLEANUP_TOKEN'));
            $given = trim((string) $this->input->get('token', true));
            if ($expected !== '' && $given !== '' && hash_equals($expected, $given)) {
                $authorized = true;
            }
        }
        if (!$authorized) {
            $this->output
                ->set_status_header(403)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['status' => 'forbidden']));
            return;
        }

        $rootDir = $this->getSnapshotRoot();
        $cfg = $this->getArchiveConfig();
        $stats = Md_cctv::cleanupSnapshots($rootDir, 2);
        $archived = Md_cctv::captureArchiveFromLive($rootDir, '', $cfg['interval_sec']);
        $pruned = Md_cctv::pruneArchives($rootDir, $cfg['max_days'], $cfg['max_bytes']);

        $this->output
            ->set_status_header(200)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode([
                'status'   => 'ok',
                'stats'    => $stats,
                'archived' => $archived,
                'archive'  => [
                    'deleted_days' => $pruned['deleted_days'],
                    'used_mb'      => round($pruned['total_bytes'] / 1048576, 2),
                    'max_mb'       => $cfg['max_mb'],
                    'max_days'     => $cfg['max_days'],
                ],
            ]));
    }

    public function save()
    {
        $this->requireAccess(false);
        $this->requireManage();

        if (strtoupper($this->input->method()) !== 'POST') {
            redirect(base_url('cctv'));
        }

        $id = (int) $this->input->post('id', true);
        $lokasi = trim((string) $this->input->post('lokasi', true));
        $nama = trim((string) $this->input->post('nama_kamera', true));
        $streamKey = Md_cctv::sanitizeStreamKey($this->input->post('stream_key', true));
        $streamKeyHd = Md_cctv::sanitizeStreamKey($this->input->post('stream_key_hd', true));
        $rawBaseUrl = trim((string) $this->input->post('stream_base_url', true));
        $merek = trim((string) $this->input->post('merek', true));
        $urutan = (int) $this->input->post('urutan', true);
        $isActive = $this->input->post('is_active', true) ? 1 : 0;

        if ($lokasi === '' || $nama === '' || $streamKey === '') {
            $this->session->set_flashdata('cctv_error', 'Lokasi, Nama Kamera, dan Stream Key wajib diisi (Stream Key hanya huruf, angka, _ atau -).');
            redirect(base_url('cctv?lokasi=' . rawurlencode($lokasi)));
        }
        if (!in_array($merek, ['Dahua', 'Hikvision', 'Lainnya'], true)) {
            $merek = 'Lainnya';
        }

        $normalizedBaseUrl = $rawBaseUrl !== '' ? substr(Md_cctv::normalizeBaseUrl($rawBaseUrl), 0, 255) : null;
        if ($normalizedBaseUrl !== null) {
            $snapSpec = Md_cctv::parseSnapshotSpec($normalizedBaseUrl, $streamKey, $urutan);
            if ($snapSpec !== null) {
                Md_cctv::ensureLocationSnapshotDir($this->getSnapshotRoot(), $snapSpec['folder']);
            }
        }

        $payload = [
            'lokasi'          => substr($lokasi, 0, 100),
            'nama_kamera'     => substr($nama, 0, 120),
            'stream_key'      => $streamKey,
            'stream_key_hd'   => $streamKeyHd !== '' ? $streamKeyHd : null,
            'stream_base_url' => $normalizedBaseUrl,
            'merek'           => $merek,
            'urutan'          => $urutan,
            'is_active'       => $isActive,
        ];

        $ok = $this->md_cctv->saveCamera($id, $payload);
        if ($ok) {
            $this->session->set_flashdata('cctv_success', 'Data kamera CCTV berhasil disimpan.');
        } else {
            $this->session->set_flashdata('cctv_error', 'Gagal menyimpan kamera (pastikan Stream Key belum dipakai kamera lain).');
        }
        redirect(base_url('cctv?lokasi=' . rawurlencode($payload['lokasi'])));
    }

    public function delete($id = 0)
    {
        $this->requireAccess(false);
        $this->requireManage();

        if (strtoupper($this->input->method()) !== 'POST') {
            redirect(base_url('cctv'));
        }

        $lokasi = trim((string) $this->input->post('lokasi', true));
        $this->md_cctv->deleteCamera((int) $id);
        $this->session->set_flashdata('cctv_success', 'Kamera CCTV berhasil dihapus.');
        redirect(base_url('cctv' . ($lokasi !== '' ? '?lokasi=' . rawurlencode($lokasi) : '')));
    }

    public function update_location_url()
    {
        $this->requireAccess(false);
        $this->requireManage();

        if (strtoupper($this->input->method()) !== 'POST') {
            redirect(base_url('cctv'));
        }

        $lokasi = trim((string) $this->input->post('lokasi', true));
        $mode = trim((string) $this->input->post('relay_mode', true));
        $rawUrl = trim((string) $this->input->post('stream_base_url', true));
        $ftpFolder = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string) $this->input->post('ftp_folder', true)));
        $activateAll = (bool) $this->input->post('activate_all', true);

        if ($lokasi === '' || $lokasi === 'ALL') {
            $this->session->set_flashdata('cctv_error', 'Pilih lokasi/cabang spesifik terlebih dahulu.');
            redirect(base_url('cctv'));
        }

        if ($mode === 'snapshot') {
            if ($ftpFolder === '') {
                $this->session->set_flashdata('cctv_error', 'Nama folder FTP wajib diisi (contoh: lt3, lt2, gudang, yogja).');
                redirect(base_url('cctv?lokasi=' . rawurlencode($lokasi)));
            }
            $rawUrl = 'snapshot://' . substr($ftpFolder, 0, 60);
            Md_cctv::ensureLocationSnapshotDir($this->getSnapshotRoot(), substr($ftpFolder, 0, 60));
        } elseif ($rawUrl !== '' && Md_cctv::isSnapshotUrl($rawUrl)) {
            $spec = Md_cctv::parseSnapshotSpec($rawUrl);
            if ($spec !== null) {
                Md_cctv::ensureLocationSnapshotDir($this->getSnapshotRoot(), $spec['folder']);
            }
        }

        $this->md_cctv->updateLocationBaseUrl($lokasi, $rawUrl, $activateAll);
        $this->session->set_flashdata('cctv_success', 'Sumber CCTV untuk lokasi "' . $lokasi . '" berhasil diperbarui.');
        redirect(base_url('cctv?lokasi=' . rawurlencode($lokasi)));
    }
}
