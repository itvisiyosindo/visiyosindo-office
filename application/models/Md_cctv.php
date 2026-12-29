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
        // Mode FTP Snapshot cPanel: snapshot://<folder> atau snapshot://<folder>/<sub_or_ch>
        if (preg_match('#^snapshot://([a-zA-Z0-9_-]{1,60})(?:/([a-zA-Z0-9_-]{1,60}))?/?$#i', $url, $m)) {
            $norm = 'snapshot://' . $m[1];
            if (!empty($m[2])) {
                $norm .= '/' . $m[2];
            }
            return $norm;
        }
        // Tolak skema berbahaya (misal javascript:), hanya izinkan path relatif /... atau http(s)://
        if ($url[0] !== '/' && !preg_match('#^https?://#i', $url)) {
            return '/cctv-stream';
        }
        return rtrim($url, '/');
    }

    public static function isSnapshotUrl($url)
    {
        $norm = self::normalizeBaseUrl($url);
        return strpos($norm, 'snapshot://') === 0;
    }

    public static function parseSnapshotSpec($baseUrl, $streamKey = '', $urutan = 0)
    {
        $norm = self::normalizeBaseUrl($baseUrl);
        if (!preg_match('#^snapshot://([a-zA-Z0-9_-]{1,60})(?:/([a-zA-Z0-9_-]{1,60}))?$#', $norm, $m)) {
            return null;
        }

        $folder = $m[1];
        $sub = isset($m[2]) ? $m[2] : '';
        $channel = 0;

        if ($sub !== '' && preg_match('/^ch0*(\d{1,2})$/i', $sub, $cm)) {
            $channel = (int) $cm[1];
            $sub = '';
        } elseif (preg_match('/[_-]0*(\d{1,2})$/', trim((string) $streamKey), $km)) {
            $channel = (int) $km[1];
        } elseif ((int) $urutan > 0) {
            $channel = (int) $urutan;
        } else {
            $channel = 1;
        }

        return [
            'folder'  => $folder,
            'sub'     => $sub,
            'channel' => $channel,
        ];
    }

    /**
     * Ekstrak nomor channel (1..64) dari path relatif file FTP Dahua / Hikvision.
     */
    public static function extractChannelFromPath($relPath)
    {
        $p = str_replace('\\', '/', ltrim((string) $relPath, '/\\'));

        // 1. Struktur standar Dahua XVR/NVR: .../<YYYY-MM-DD|YYYYMMDD>/<001|1>/jpg/<HH>/<file>.jpg
        if (preg_match('#(?:^|/)20\d{2}[-_]?\d{2}[-_]?\d{2}/0*(\d{1,2})/#', $p, $m)) {
            return (int) $m[1];
        }

        // 2. Folder eksplisit: ch1/, ch02/, cam3/, Camera 01/, Channel2/, D01/
        if (preg_match('#(?:^|/)(?:ch|cam|camera|channel|d)[ _-]*0*(\d{1,2})/#i', $p, $m)) {
            return (int) $m[1];
        }

        $base = basename($p);

        // 3. Nama file standar Hikvision: 192.168.x.x_01_20261228113005123_TIMING.jpg
        if (preg_match('/_0*(\d{1,2})_20\d{10,15}/', $base, $m)) {
            return (int) $m[1];
        }

        // 4. Nama file mengandung prefix channel: ch01_..., cam2.jpg, d03-...
        if (preg_match('/(?:^|[_-])(?:ch|cam|channel|d)0*(\d{1,2})(?:[_.-]|$)/i', $base, $m)) {
            return (int) $m[1];
        }

        // 5. Fallback: folder angka murni (misal 001/ atau 02/) sebelum segmen 'jpg'/'pic' (bukan folder jam)
        $parts = explode('/', $p);
        array_pop($parts);
        $skipNext = false;
        foreach ($parts as $seg) {
            if ($skipNext) {
                $skipNext = false;
                continue;
            }
            $lower = strtolower($seg);
            if ($lower === 'jpg' || $lower === 'pic' || $lower === 'dav') {
                $skipNext = true;
                continue;
            }
            if (preg_match('/^0*([1-9]|[1-5][0-9]|6[0-4])$/', $seg, $m)) {
                return (int) $m[1];
            }
        }

        return 0;
    }

    public static function isCompleteJpeg($filePath)
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return false;
        }
        $size = @filesize($filePath);
        if ($size === false || $size < 128) {
            return false;
        }
        $fp = @fopen($filePath, 'rb');
        if (!$fp) {
            return false;
        }
        $head = @fread($fp, 2);
        $tailLen = min(10, $size);
        @fseek($fp, -$tailLen, SEEK_END);
        $tail = @fread($fp, $tailLen);
        @fclose($fp);

        return ($head === "\xFF\xD8" && strpos((string) $tail, "\xFF\xD9") !== false);
    }

    public static function ensureSnapshotRoot($rootDir)
    {
        $rootDir = rtrim((string) $rootDir, '/\\');
        if ($rootDir === '') {
            return false;
        }
        if (!is_dir($rootDir)) {
            @mkdir($rootDir, 0755, true);
        }
        if (!is_dir($rootDir)) {
            return false;
        }
        // Blokir akses HTTP langsung ke folder snapshot (harus lewat Cctv::snapshot yang cek login)
        $htaccess = $rootDir . DIRECTORY_SEPARATOR . '.htaccess';
        if (!file_exists($htaccess)) {
            $rules = "Options -Indexes\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n";
            @file_put_contents($htaccess, $rules);
        }
        $indexHtml = $rootDir . DIRECTORY_SEPARATOR . 'index.html';
        if (!file_exists($indexHtml)) {
            @file_put_contents($indexHtml, '');
        }
        return true;
    }

    public static function ensureLocationSnapshotDir($rootDir, $folder)
    {
        if (!preg_match('/^[a-zA-Z0-9_-]{1,60}$/', (string) $folder)) {
            return false;
        }
        if (!self::ensureSnapshotRoot($rootDir)) {
            return false;
        }
        $locDir = rtrim((string) $rootDir, '/\\') . DIRECTORY_SEPARATOR . $folder;
        if (!is_dir($locDir)) {
            @mkdir($locDir, 0755, true);
        }
        return is_dir($locDir);
    }

    public static function findLatestSnapshot($rootDir, array $spec)
    {
        if (empty($spec['folder']) || !preg_match('/^[a-zA-Z0-9_-]{1,60}$/', $spec['folder'])) {
            return null;
        }
        $base = rtrim((string) $rootDir, '/\\') . DIRECTORY_SEPARATOR . $spec['folder'];
        $filterByChannel = true;
        if (!empty($spec['sub']) && preg_match('/^[a-zA-Z0-9_-]{1,60}$/', $spec['sub'])) {
            $subPath = $base . DIRECTORY_SEPARATOR . $spec['sub'];
            if (is_dir($subPath)) {
                $base = $subPath;
                $filterByChannel = false;
            }
        }
        if (!is_dir($base)) {
            return null;
        }

        $targetChannel = isset($spec['channel']) ? (int) $spec['channel'] : 1;
        $candidates = [];
        $baseLen = strlen(rtrim(str_replace('\\', '/', $base), '/')) + 1;

        try {
            $dirIt = new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS);
            $it = new RecursiveIteratorIterator($dirIt, RecursiveIteratorIterator::LEAVES_ONLY);
            foreach ($it as $file) {
                if (!$file->isFile() || $file->isLink()) {
                    continue;
                }
                $ext = strtolower($file->getExtension());
                if ($ext !== 'jpg' && $ext !== 'jpeg') {
                    continue;
                }
                $fullPath = $file->getPathname();
                if ($filterByChannel) {
                    $rel = substr(str_replace('\\', '/', $fullPath), $baseLen);
                    $ch = self::extractChannelFromPath($rel);
                    if ($ch !== $targetChannel) {
                        continue;
                    }
                }
                $candidates[] = [
                    'path'  => $fullPath,
                    'mtime' => $file->getMTime(),
                    'size'  => $file->getSize(),
                ];
            }
        } catch (Exception $e) {
            return null;
        }

        if (empty($candidates)) {
            return null;
        }

        usort($candidates, function ($a, $b) {
            return $b['mtime'] - $a['mtime'];
        });

        // Lewati file yang masih setengah ter-upload FTP (belum ada penutup JPEG 0xFFD9)
        foreach ($candidates as $cand) {
            if (self::isCompleteJpeg($cand['path'])) {
                return $cand;
            }
        }

        // Fallback terakhir jika semua file tanpa marker EOI standar tapi tidak lagi ditulis
        $newest = $candidates[0];
        if ($newest['size'] >= 128 && (time() - $newest['mtime']) >= 2) {
            return $newest;
        }
        return null;
    }

    /**
     * Hapus foto FTP lama agar inode & storage cPanel tidak penuh.
     * Menyimpan maksimal $keepPerChannel foto terbaru per (folder, channel).
     */
    public static function cleanupSnapshots($rootDir, $keepPerChannel = 2, $onlyFolder = '', $maxOrphanAge = 900)
    {
        $stats = ['kept' => 0, 'deleted_files' => 0, 'deleted_dirs' => 0];
        $rootDir = rtrim((string) $rootDir, '/\\');
        if ($rootDir === '' || !is_dir($rootDir)) {
            return $stats;
        }

        $keepPerChannel = max(1, (int) $keepPerChannel);
        $folders = [];
        if ($onlyFolder !== '') {
            if (!preg_match('/^[a-zA-Z0-9_-]{1,60}$/', $onlyFolder)) {
                return $stats;
            }
            $cand = $rootDir . DIRECTORY_SEPARATOR . $onlyFolder;
            if (is_dir($cand) && !is_link($cand)) {
                $folders[] = $cand;
            }
        } else {
            $entries = @scandir($rootDir);
            if (!is_array($entries)) {
                return $stats;
            }
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..' || $entry[0] === '.') {
                    continue;
                }
                $path = $rootDir . DIRECTORY_SEPARATOR . $entry;
                if (is_dir($path) && !is_link($path)) {
                    $folders[] = $path;
                }
            }
        }

        $now = time();
        foreach ($folders as $locDir) {
            $groups = [];
            $dirs = [];
            $baseLen = strlen(rtrim(str_replace('\\', '/', $locDir), '/')) + 1;

            try {
                $dirIt = new RecursiveDirectoryIterator($locDir, FilesystemIterator::SKIP_DOTS);
                $it = new RecursiveIteratorIterator($dirIt, RecursiveIteratorIterator::CHILD_FIRST);
                foreach ($it as $item) {
                    $fullPath = $item->getPathname();
                    if ($item->isLink()) {
                        continue;
                    }
                    if ($item->isDir()) {
                        $dirs[] = $fullPath;
                        continue;
                    }
                    $name = $item->getFilename();
                    if ($name[0] === '.') {
                        continue;
                    }
                    $ext = strtolower($item->getExtension());
                    // Pengaman: hapus otomatis file video/index DVR nyasar (.dav/.idx/.mp4) agar disk hosting aman
                    if (in_array($ext, ['dav', 'dav_', 'idx', 'idx_', 'mp4', 'h264', '264'], true)) {
                        if (($now - $item->getMTime()) >= 15 && @unlink($fullPath)) {
                            $stats['deleted_files']++;
                        }
                        continue;
                    }
                    if ($ext !== 'jpg' && $ext !== 'jpeg') {
                        continue;
                    }
                    $rel = substr(str_replace('\\', '/', $fullPath), $baseLen);
                    $ch = self::extractChannelFromPath($rel);
                    $groups[$ch][] = [
                        'path'  => $fullPath,
                        'mtime' => $item->getMTime(),
                    ];
                }
            } catch (Exception $e) {
                continue;
            }

            foreach ($groups as $ch => $files) {
                usort($files, function ($a, $b) {
                    return $b['mtime'] - $a['mtime'];
                });
                foreach ($files as $idx => $f) {
                    $tooOldOrphan = ($ch === 0 && ($now - $f['mtime']) > $maxOrphanAge);
                    if ($idx < $keepPerChannel && !$tooOldOrphan) {
                        $stats['kept']++;
                        continue;
                    }
                    if (@unlink($f['path'])) {
                        $stats['deleted_files']++;
                    }
                }
            }

            // Bersihkan folder tanggal/jam kosong (CHILD_FIRST sudah urut dari terdalam)
            foreach ($dirs as $d) {
                $items = @scandir($d);
                if (is_array($items) && count($items) <= 2) {
                    if (@rmdir($d)) {
                        $stats['deleted_dirs']++;
                    }
                }
            }
        }

        return $stats;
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
