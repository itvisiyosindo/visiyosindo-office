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
     * Kembalikan 403 agar tab v_cctv lama di browser karyawan langsung berhenti polling (sessionExpired = true).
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
        redirect(base_url('cctv'));
    }

    public function delete($id = 0)
    {
        redirect(base_url('cctv'));
    }

    public function update_location_url()
    {
        redirect(base_url('cctv'));
    }
}
