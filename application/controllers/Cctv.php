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
        $rawUrl = trim((string) $this->input->post('stream_base_url', true));
        $activateAll = (bool) $this->input->post('activate_all', true);

        if ($lokasi === '' || $lokasi === 'ALL') {
            $this->session->set_flashdata('cctv_error', 'Pilih lokasi/cabang spesifik terlebih dahulu.');
            redirect(base_url('cctv'));
        }

        $this->md_cctv->updateLocationBaseUrl($lokasi, $rawUrl, $activateAll);
        $this->session->set_flashdata('cctv_success', 'URL relay untuk lokasi "' . $lokasi . '" berhasil diperbarui.');
        redirect(base_url('cctv?lokasi=' . rawurlencode($lokasi)));
    }
}
