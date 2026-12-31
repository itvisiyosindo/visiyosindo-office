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
                if ($entry === '.' || $entry === '..' || $entry[0] === '.' || $entry === '_archive') {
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

    /**
     * Kompres ulang JPEG ke lebar maks $maxWidth (hemat disk) jika PHP GD tersedia.
     */
    public static function compressSnapshotBytes($jpegBytes, $maxWidth = 480, $quality = 55)
    {
        if (!is_string($jpegBytes) || strlen($jpegBytes) < 128) {
            return '';
        }
        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            return $jpegBytes;
        }
        $src = @imagecreatefromstring($jpegBytes);
        if (!$src) {
            return $jpegBytes;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= 0 || $h <= 0) {
            imagedestroy($src);
            return $jpegBytes;
        }

        $target = $src;
        if ($w > $maxWidth) {
            $newW = (int) $maxWidth;
            $newH = max(1, (int) round($h * ($newW / $w)));
            $dst = @imagecreatetruecolor($newW, $newH);
            if ($dst) {
                @imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
                $target = $dst;
            }
        }

        ob_start();
        $ok = @imagejpeg($target, null, max(25, min(85, (int) $quality)));
        $out = ob_get_clean();

        if ($target !== $src) {
            imagedestroy($target);
        }
        imagedestroy($src);

        if ($ok && is_string($out) && strlen($out) >= 128 && strlen($out) < strlen($jpegBytes)) {
            return $out;
        }
        return $jpegBytes;
    }

    private static function getArchiveLocDir($rootDir, $folder, $create = false)
    {
        if (!preg_match('/^[a-zA-Z0-9_-]{1,60}$/', (string) $folder)) {
            return '';
        }
        $rootDir = rtrim((string) $rootDir, '/\\');
        if ($rootDir === '') {
            return '';
        }
        $dir = $rootDir . DIRECTORY_SEPARATOR . '_archive' . DIRECTORY_SEPARATOR . $folder;
        if ($create && !is_dir($dir)) {
            self::ensureSnapshotRoot($rootDir);
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    /**
     * Simpan 1 frame ke arsip harian terpaket (<YYYY-MM-DD>.pack + .idx) jika sudah melewati $intervalSec.
     */
    public static function archiveFrame($rootDir, $folder, $channel, $jpegPath, $mtime = 0, $intervalSec = 300, $maxWidth = 480, $quality = 55)
    {
        $channel = (int) $channel;
        if ($channel <= 0 || !self::isCompleteJpeg($jpegPath)) {
            return false;
        }
        $locDir = self::getArchiveLocDir($rootDir, $folder, true);
        if ($locDir === '' || !is_dir($locDir)) {
            return false;
        }

        $mtime = $mtime > 0 ? (int) $mtime : (int) @filemtime($jpegPath);
        if ($mtime <= 0) {
            $mtime = time();
        }
        $intervalSec = max(30, (int) $intervalSec);
        $date = date('Y-m-d', $mtime);
        $idxPath = $locDir . DIRECTORY_SEPARATOR . $date . '.idx';
        $packPath = $locDir . DIRECTORY_SEPARATOR . $date . '.pack';

        $idxFp = @fopen($idxPath, 'c+b');
        if (!$idxFp) {
            return false;
        }
        if (!@flock($idxFp, LOCK_EX)) {
            fclose($idxFp);
            return false;
        }

        $lastTs = null;
        rewind($idxFp);
        while (($line = fgets($idxFp)) !== false) {
            $parts = explode('|', trim($line));
            if (count($parts) === 4 && (int) $parts[1] === $channel) {
                $ts = (int) $parts[0];
                if ($lastTs === null || $ts > $lastTs) {
                    $lastTs = $ts;
                }
            }
        }

        if ($lastTs !== null && ($mtime - $lastTs) < $intervalSec) {
            flock($idxFp, LOCK_UN);
            fclose($idxFp);
            return false;
        }

        $rawBytes = @file_get_contents($jpegPath);
        if (!is_string($rawBytes) || strlen($rawBytes) < 128) {
            flock($idxFp, LOCK_UN);
            fclose($idxFp);
            return false;
        }

        $bytes = self::compressSnapshotBytes($rawBytes, $maxWidth, $quality);
        if ($bytes === '') {
            flock($idxFp, LOCK_UN);
            fclose($idxFp);
            return false;
        }

        $packFp = @fopen($packPath, 'ab');
        if (!$packFp) {
            flock($idxFp, LOCK_UN);
            fclose($idxFp);
            return false;
        }
        fseek($packFp, 0, SEEK_END);
        $offset = ftell($packFp);
        $len = strlen($bytes);
        $written = fwrite($packFp, $bytes);
        fflush($packFp);
        fclose($packFp);

        if ($written !== $len) {
            flock($idxFp, LOCK_UN);
            fclose($idxFp);
            return false;
        }

        fseek($idxFp, 0, SEEK_END);
        fwrite($idxFp, $mtime . '|' . $channel . '|' . $offset . '|' . $len . "\n");
        fflush($idxFp);
        flock($idxFp, LOCK_UN);
        fclose($idxFp);
        return true;
    }

    /**
     * Ambil 1 foto terbaru per channel dari folder live FTP lalu simpan ke arsip terpaket jika sudah waktunya.
     */
    public static function captureArchiveFromLive($rootDir, $onlyFolder = '', $intervalSec = 300, $maxWidth = 480, $quality = 55)
    {
        $archived = 0;
        $rootDir = rtrim((string) $rootDir, '/\\');
        if ($rootDir === '' || !is_dir($rootDir)) {
            return $archived;
        }

        $folders = [];
        if ($onlyFolder !== '') {
            if (preg_match('/^[a-zA-Z0-9_-]{1,60}$/', $onlyFolder) && $onlyFolder !== '_archive') {
                $cand = $rootDir . DIRECTORY_SEPARATOR . $onlyFolder;
                if (is_dir($cand) && !is_link($cand)) {
                    $folders[$onlyFolder] = $cand;
                }
            }
        } else {
            $entries = @scandir($rootDir);
            if (is_array($entries)) {
                foreach ($entries as $entry) {
                    if ($entry === '.' || $entry === '..' || $entry[0] === '.' || $entry === '_archive') {
                        continue;
                    }
                    $path = $rootDir . DIRECTORY_SEPARATOR . $entry;
                    if (is_dir($path) && !is_link($path)) {
                        $folders[$entry] = $path;
                    }
                }
            }
        }

        foreach ($folders as $folderName => $locDir) {
            $byChannel = [];
            $baseLen = strlen(rtrim(str_replace('\\', '/', $locDir), '/')) + 1;
            try {
                $dirIt = new RecursiveDirectoryIterator($locDir, FilesystemIterator::SKIP_DOTS);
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
                    $rel = substr(str_replace('\\', '/', $fullPath), $baseLen);
                    $ch = self::extractChannelFromPath($rel);
                    if ($ch <= 0) {
                        continue;
                    }
                    $byChannel[$ch][] = [
                        'path'  => $fullPath,
                        'mtime' => $file->getMTime(),
                    ];
                }
            } catch (Exception $e) {
                continue;
            }

            foreach ($byChannel as $ch => $files) {
                usort($files, function ($a, $b) {
                    return $b['mtime'] - $a['mtime'];
                });
                foreach ($files as $f) {
                    if (self::isCompleteJpeg($f['path'])) {
                        if (self::archiveFrame($rootDir, $folderName, $ch, $f['path'], $f['mtime'], $intervalSec, $maxWidth, $quality)) {
                            $archived++;
                        }
                        break;
                    }
                }
            }
        }

        return $archived;
    }

    /**
     * Hapus arsip > $maxDays hari dan tegakkan batas keras total storage ($maxBytes, default 300 MB).
     */
    public static function pruneArchives($rootDir, $maxDays = 7, $maxBytes = 314572800)
    {
        $stats = ['deleted_days' => 0, 'total_bytes' => 0];
        $archiveRoot = rtrim((string) $rootDir, '/\\') . DIRECTORY_SEPARATOR . '_archive';
        if (!is_dir($archiveRoot)) {
            return $stats;
        }

        $maxDays = max(1, (int) $maxDays);
        $maxBytes = max(1024, (int) $maxBytes);
        $cutoffDate = date('Y-m-d', strtotime('-' . $maxDays . ' days'));
        $buckets = [];

        $locs = @scandir($archiveRoot);
        if (!is_array($locs)) {
            return $stats;
        }
        foreach ($locs as $loc) {
            if ($loc === '.' || $loc === '..' || $loc[0] === '.') {
                continue;
            }
            $locDir = $archiveRoot . DIRECTORY_SEPARATOR . $loc;
            if (!is_dir($locDir) || is_link($locDir)) {
                continue;
            }
            $files = @scandir($locDir);
            if (!is_array($files)) {
                continue;
            }
            $datesFound = [];
            foreach ($files as $f) {
                if (preg_match('/^(20\d{2}-\d{2}-\d{2})\.(idx|pack)$/', $f, $m)) {
                    $datesFound[$m[1]] = true;
                }
            }
            foreach (array_keys($datesFound) as $d) {
                $idxFile = $locDir . DIRECTORY_SEPARATOR . $d . '.idx';
                $packFile = $locDir . DIRECTORY_SEPARATOR . $d . '.pack';
                if ($d < $cutoffDate) {
                    if (file_exists($idxFile)) {
                        @unlink($idxFile);
                    }
                    if (file_exists($packFile)) {
                        @unlink($packFile);
                    }
                    $stats['deleted_days']++;
                    continue;
                }
                $size = (file_exists($idxFile) ? (int) @filesize($idxFile) : 0)
                    + (file_exists($packFile) ? (int) @filesize($packFile) : 0);
                $buckets[] = [
                    'date' => $d,
                    'idx'  => $idxFile,
                    'pack' => $packFile,
                    'size' => $size,
                ];
                $stats['total_bytes'] += $size;
            }
        }

        if ($stats['total_bytes'] > $maxBytes && !empty($buckets)) {
            // Hapus dari tanggal paling lama dulu agar jendela terbaru tetap utuh
            usort($buckets, function ($a, $b) {
                $cmp = strcmp($a['date'], $b['date']);
                return $cmp !== 0 ? $cmp : ($b['size'] - $a['size']);
            });
            foreach ($buckets as $b) {
                if ($stats['total_bytes'] <= $maxBytes) {
                    break;
                }
                if (file_exists($b['idx'])) {
                    @unlink($b['idx']);
                }
                if (file_exists($b['pack'])) {
                    @unlink($b['pack']);
                }
                $stats['total_bytes'] = max(0, $stats['total_bytes'] - $b['size']);
                $stats['deleted_days']++;
            }
        }

        return $stats;
    }

    public static function getArchiveUsageBytes($rootDir)
    {
        $archiveRoot = rtrim((string) $rootDir, '/\\') . DIRECTORY_SEPARATOR . '_archive';
        if (!is_dir($archiveRoot)) {
            return 0;
        }
        $total = 0;
        try {
            $dirIt = new RecursiveDirectoryIterator($archiveRoot, FilesystemIterator::SKIP_DOTS);
            $it = new RecursiveIteratorIterator($dirIt, RecursiveIteratorIterator::LEAVES_ONLY);
            foreach ($it as $file) {
                if ($file->isFile() && !$file->isLink()) {
                    $total += (int) $file->getSize();
                }
            }
        } catch (Exception $e) {
            return $total;
        }
        return $total;
    }

    public static function listArchiveDates($rootDir, $folder, $channel = 0)
    {
        $locDir = self::getArchiveLocDir($rootDir, $folder, false);
        if ($locDir === '' || !is_dir($locDir)) {
            return [];
        }
        $entries = @scandir($locDir);
        if (!is_array($entries)) {
            return [];
        }
        $dates = [];
        $channel = (int) $channel;
        foreach ($entries as $e) {
            if (!preg_match('/^(20\d{2}-\d{2}-\d{2})\.idx$/', $e, $m)) {
                continue;
            }
            $d = $m[1];
            if (!file_exists($locDir . DIRECTORY_SEPARATOR . $d . '.pack')) {
                continue;
            }
            if ($channel > 0 && empty(self::listArchiveFrames($rootDir, $folder, $channel, $d))) {
                continue;
            }
            $dates[] = $d;
        }
        rsort($dates);
        return $dates;
    }

    public static function listArchiveFrames($rootDir, $folder, $channel, $date)
    {
        if (!preg_match('/^20\d{2}-\d{2}-\d{2}$/', (string) $date)) {
            return [];
        }
        $locDir = self::getArchiveLocDir($rootDir, $folder, false);
        if ($locDir === '') {
            return [];
        }
        $idxPath = $locDir . DIRECTORY_SEPARATOR . $date . '.idx';
        if (!is_file($idxPath) || !is_readable($idxPath)) {
            return [];
        }
        $channel = (int) $channel;
        $lines = @file($idxPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return [];
        }
        $frames = [];
        foreach ($lines as $line) {
            $parts = explode('|', trim($line));
            if (count($parts) !== 4 || (int) $parts[1] !== $channel) {
                continue;
            }
            $ts = (int) $parts[0];
            $offset = (int) $parts[2];
            $len = (int) $parts[3];
            if ($ts <= 0 || $offset < 0 || $len <= 0) {
                continue;
            }
            $frames[$ts] = [
                'ts'     => $ts,
                'time'   => date('H:i', $ts),
                'sec'    => date('H:i:s', $ts),
                'offset' => $offset,
                'length' => $len,
            ];
        }
        ksort($frames);
        return array_values($frames);
    }

    public static function readArchiveFrame($rootDir, $folder, $channel, $date, $ts)
    {
        if (!preg_match('/^20\d{2}-\d{2}-\d{2}$/', (string) $date)) {
            return null;
        }
        $ts = (int) $ts;
        $frames = self::listArchiveFrames($rootDir, $folder, $channel, $date);
        $match = null;
        foreach ($frames as $f) {
            if ($f['ts'] === $ts) {
                $match = $f;
                break;
            }
        }
        if ($match === null) {
            return null;
        }
        $locDir = self::getArchiveLocDir($rootDir, $folder, false);
        $packPath = $locDir . DIRECTORY_SEPARATOR . $date . '.pack';
        if (!is_file($packPath) || !is_readable($packPath)) {
            return null;
        }
        $fp = @fopen($packPath, 'rb');
        if (!$fp) {
            return null;
        }
        @fseek($fp, $match['offset'], SEEK_SET);
        $bytes = @fread($fp, $match['length']);
        fclose($fp);

        if (!is_string($bytes) || strlen($bytes) !== $match['length']) {
            return null;
        }
        return $bytes;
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

    /**
     * Buat URL bertanda-tangan HMAC-SHA256 menuju cctv-node di server hosting terpisah.
     */
    public static function buildRemoteSnapshotUrls($remoteNodeUrl, $secret, $folder, $channel, $exp = 0)
    {
        $remote = trim((string) $remoteNodeUrl);
        $secret = trim((string) $secret);
        $channel = (int) $channel;
        if ($remote === '' || $secret === '' || $channel < 1 || $channel > 64) {
            return null;
        }
        if (!preg_match('#^https?://#i', $remote)) {
            return null;
        }
        if (!preg_match('/^[a-zA-Z0-9_-]{1,60}$/', (string) $folder)) {
            return null;
        }
        $exp = (int) $exp > 0 ? (int) $exp : (time() + 21600);
        $sig = hash_hmac('sha256', $folder . '|' . $channel . '|' . $exp, $secret);

        $entry = rtrim($remote, '/');
        if (!preg_match('#\.php$#i', $entry)) {
            $entry .= '/index.php';
        }
        $qs = 'folder=' . rawurlencode($folder)
            . '&ch=' . $channel
            . '&exp=' . $exp
            . '&sig=' . $sig;

        return [
            'snapshot'      => $entry . '?action=snapshot&' . $qs,
            'history_meta'  => $entry . '?action=history_meta&' . $qs,
            'history_frame' => $entry . '?action=history_frame&' . $qs,
        ];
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
