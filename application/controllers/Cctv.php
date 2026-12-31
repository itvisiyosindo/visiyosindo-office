<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Cctv extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
    }

    public static function resolveExternalUrl($raw)
    {
        $url = trim((string) $raw);
        if ($url === '' || preg_match('/[\r\n]/', $url)) {
            return '';
        }
        if (!preg_match('#^https?://#i', $url)) {
            return '';
        }
        return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
    }

    private function getExternalUrl()
    {
        $raw = isset($_ENV['CCTV_EXTERNAL_URL']) ? $_ENV['CCTV_EXTERNAL_URL'] : getenv('CCTV_EXTERNAL_URL');
        return self::resolveExternalUrl($raw);
    }

    private function getRemoteNodeConfig()
    {
        $url = isset($_ENV['CCTV_REMOTE_NODE_URL']) ? trim((string) $_ENV['CCTV_REMOTE_NODE_URL']) : trim((string) getenv('CCTV_REMOTE_NODE_URL'));
        $secret = isset($_ENV['CCTV_REMOTE_SECRET']) ? trim((string) $_ENV['CCTV_REMOTE_SECRET']) : trim((string) getenv('CCTV_REMOTE_SECRET'));
        $validUrl = self::resolveExternalUrl($url);
        if ($validUrl === '' || $secret === '') {
            return ['enabled' => false, 'url' => '', 'secret' => ''];
        }
        return ['enabled' => true, 'url' => rtrim($validUrl, '/'), 'secret' => $secret];
    }

    private function requireManage()
    {
        if (function_exists('canManageCctv') && canManageCctv()) {
            return;
        }
        $this->session->set_flashdata('cctv_error', 'Hanya Administrator yang dapat mengelola daftar kamera CCTV.');
        redirect(base_url('cctv'));
    }

    private function releaseSessionLock()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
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
                    'msg'    => 'Anda tidak memiliki akses ke menu CCTV.'
                ]))
                ->_display();
            exit;
        }
        redirect(base_url('dashboard'));
    }

    private function respondMoved($httpStatus = 410)
    {
        $this->releaseSessionLock();
        $this->output
            ->set_status_header((int) $httpStatus)
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode([
                'status'       => 'moved',
                'msg'          => 'Layanan CCTV telah dipindahkan ke server terpisah.',
                'external_url' => $this->getExternalUrl(),
            ]));
    }

    public function index()
    {
        $this->requireAccess(false);

        $remoteNode = $this->getRemoteNodeConfig();
        if ($remoteNode['enabled']) {
            $this->load->model('md_cctv');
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

            // Flashdata harus dibaca sebelum melepas lock session
            $page_data = [
                'switch'             => 'home',
                'page_name'          => 'v_cctv',
                'page_title'         => 'Live CCTV',
                'page_desc'          => 'Monitoring CCTV Kantor & Cabang',
                'table_ready'        => $tableReady,
                'can_manage'         => $canManage,
                'stream_base_url'    => '/cctv-stream',
                'remote_node_url'    => $remoteNode['url'],
                'remote_node_secret' => $remoteNode['secret'],
                'locations'          => $locations,
                'selected_lokasi'    => $selectedLokasi,
                'cameras'            => $cameras,
                'total_cameras'      => $totalCameras,
                'per_page'           => $perPage,
                'current_page'       => $page,
                'total_pages'        => $totalPages,
            ];

            $this->load->view('index', $page_data);
            return;
        }

        $this->releaseSessionLock();

        $externalUrl = $this->getExternalUrl();
        if ($externalUrl !== '') {
            redirect($externalUrl, 'location', 302);
            return;
        }

        $page_data = [
            'switch'      => 'home',
            'page_name'   => 'v_cctv_redirect',
            'page_title'  => 'Live CCTV',
            'page_desc'   => 'Monitoring CCTV Kantor & Cabang',
            'can_manage'  => function_exists('canManageCctv') && canManageCctv(),
        ];
        $this->load->view('index', $page_data);
    }

    /**
     * Polling & storage lokal tetap dinonaktifkan total di server Office;
     * seluruh request gambar & riwayat langsung menuju cctv-node di server terpisah.
     */
    public function snapshot($id = 0)
    {
        $this->respondMoved(403);
    }

    public function history_meta($id = 0)
    {
        $this->respondMoved(410);
    }

    public function history_frame($id = 0)
    {
        $this->respondMoved(410);
    }

    public function cleanup_snapshots()
    {
        $this->respondMoved(410);
    }

    public function auth_check()
    {
        $this->respondMoved(410);
    }

    public function save()
    {
        $this->requireAccess(false);
        $this->requireManage();

        $remoteNode = $this->getRemoteNodeConfig();
        if (!$remoteNode['enabled'] || strtoupper($this->input->method()) !== 'POST') {
            redirect(base_url('cctv'));
        }

        $this->load->model('md_cctv');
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

        $payload = [
            'lokasi'          => substr($lokasi, 0, 100),
            'nama_kamera'     => substr($nama, 0, 120),
            'stream_key'      => $streamKey,
            'stream_key_hd'   => $streamKeyHd !== '' ? $streamKeyHd : null,
            'stream_base_url' => $rawBaseUrl !== '' ? substr(Md_cctv::normalizeBaseUrl($rawBaseUrl), 0, 255) : null,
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

        $remoteNode = $this->getRemoteNodeConfig();
        if (!$remoteNode['enabled'] || strtoupper($this->input->method()) !== 'POST') {
            redirect(base_url('cctv'));
        }

        $this->load->model('md_cctv');
        $lokasi = trim((string) $this->input->post('lokasi', true));
        $this->md_cctv->deleteCamera((int) $id);
        $this->session->set_flashdata('cctv_success', 'Kamera CCTV berhasil dihapus.');
        redirect(base_url('cctv' . ($lokasi !== '' ? '?lokasi=' . rawurlencode($lokasi) : '')));
    }

    public function update_location_url()
    {
        $this->requireAccess(false);
        $this->requireManage();

        $remoteNode = $this->getRemoteNodeConfig();
        if (!$remoteNode['enabled'] || strtoupper($this->input->method()) !== 'POST') {
            redirect(base_url('cctv'));
        }

        $this->load->model('md_cctv');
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
                $this->session->set_flashdata('cctv_error', 'Nama folder FTP wajib diisi (contoh: lt3, lt2, gudang, yogya).');
                redirect(base_url('cctv?lokasi=' . rawurlencode($lokasi)));
            }
            $rawUrl = 'snapshot://' . substr($ftpFolder, 0, 60);
        }

        $this->md_cctv->updateLocationBaseUrl($lokasi, $rawUrl, $activateAll);
        $this->session->set_flashdata('cctv_success', 'Sumber CCTV untuk lokasi "' . $lokasi . '" berhasil diperbarui.');
        redirect(base_url('cctv?lokasi=' . rawurlencode($lokasi)));
    }
}
