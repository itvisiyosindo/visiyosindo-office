<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_cctv extends CI_Model
{
    const TABLE = 'cctv_camera';

    public static function sanitizeStreamKey($key)
    {
        $clean = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string) $key));
        return substr($clean, 0, 100);
    }

    public static function normalizeBaseUrl($url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '/cctv-stream';
        }
        // Tolak skema berbahaya (misal javascript:), hanya izinkan path relatif /... atau http(s)://
        if ($url[0] !== '/' && !preg_match('#^https?://#i', $url)) {
            return '/cctv-stream';
        }
        return rtrim($url, '/');
    }

    public static function buildStreamUrl($baseUrl, $streamKey, $mode = 'webrtc,mse,hls,mjpeg')
    {
        $base = self::normalizeBaseUrl($baseUrl);
        $key = self::sanitizeStreamKey($streamKey);
        if ($key === '') {
            return '';
        }
        $cleanMode = preg_replace('/[^a-z,]/', '', strtolower((string) $mode));
        if ($cleanMode === '') {
            $cleanMode = 'webrtc,mse,hls,mjpeg';
        }
        return $base . '/stream.html?src=' . rawurlencode($key) . '&mode=' . rawurlencode($cleanMode);
    }

    public static function resolveBaseUrl($cameraBaseUrl, $defaultBaseUrl)
    {
        $camUrl = trim((string) $cameraBaseUrl);
        if ($camUrl !== '') {
            return self::normalizeBaseUrl($camUrl);
        }
        return self::normalizeBaseUrl($defaultBaseUrl);
    }

    public function isTableReady()
    {
        $db = $this->db;
        return ($db && $db->table_exists(self::TABLE));
    }

    public function getLocations($includeInactive = false)
    {
        if (!$this->isTableReady()) {
            return [];
        }
        $this->db->distinct()->select('lokasi')->from(self::TABLE);
        if (!$includeInactive) {
            $this->db->where('is_active', 1);
        }
        $rows = $this->db->order_by('lokasi', 'ASC')->get()->result();
        $list = [];
        foreach ($rows as $row) {
            if (!empty($row->lokasi)) {
                $list[] = $row->lokasi;
            }
        }
        return $list;
    }

    public function getCameras($lokasi = '', $includeInactive = false)
    {
        if (!$this->isTableReady()) {
            return [];
        }
        $this->db->from(self::TABLE);
        if (!$includeInactive) {
            $this->db->where('is_active', 1);
        }
        if ($lokasi !== '' && $lokasi !== 'ALL') {
            $this->db->where('lokasi', $lokasi);
        }
        return $this->db
            ->order_by('lokasi', 'ASC')
            ->order_by('urutan', 'ASC')
            ->order_by('id', 'ASC')
            ->get()
            ->result();
    }

    public function getById($id)
    {
        if (!$this->isTableReady()) {
            return null;
        }
        return $this->db->get_where(self::TABLE, ['id' => (int) $id], 1)->row();
    }

    public function saveCamera($id, array $data)
    {
        if (!$this->isTableReady()) {
            return false;
        }
        $id = (int) $id;
        if ($id > 0) {
            $this->db->where('id', $id);
            return $this->db->update(self::TABLE, $data);
        }
        return $this->db->insert(self::TABLE, $data);
    }

    public function deleteCamera($id)
    {
        if (!$this->isTableReady()) {
            return false;
        }
        $this->db->where('id', (int) $id);
        return $this->db->delete(self::TABLE);
    }

    public function updateLocationBaseUrl($lokasi, $baseUrl, $activateAll = false)
    {
        if (!$this->isTableReady() || trim((string) $lokasi) === '') {
            return false;
        }
        $data = [
            'stream_base_url' => trim((string) $baseUrl) !== '' ? self::normalizeBaseUrl($baseUrl) : null,
        ];
        if ($activateAll) {
            $data['is_active'] = 1;
        }
        $this->db->where('lokasi', $lokasi);
        return $this->db->update(self::TABLE, $data);
    }
}
