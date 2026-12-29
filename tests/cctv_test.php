<?php
// Self-check unit test untuk helper murni Md_cctv
define('BASEPATH', __DIR__ . '/');
if (!class_exists('CI_Model')) {
    class CI_Model {
        public function __construct() {}
        public function __get($key) {
            if ($key === 'db') {
                return new class {
                    public function table_exists($t) { return $t === 'cctv_camera'; }
                };
            }
            return null;
        }
    }
}

require_once __DIR__ . '/../application/models/Md_cctv.php';

function assertEq($actual, $expected, $label)
{
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL [{$label}]: expected " . var_export($expected, true) . ", got " . var_export($actual, true) . "\n");
        exit(1);
    }
}

// 1. sanitizeStreamKey
assertEq(Md_cctv::sanitizeStreamKey('kp_dahua_1'), 'kp_dahua_1', 'valid stream key');
assertEq(Md_cctv::sanitizeStreamKey('  kp-hik_02  '), 'kp-hik_02', 'trimmed valid key');
assertEq(Md_cctv::sanitizeStreamKey('kp_1&mode=bad/../x'), 'kp_1modebadx', 'strip unsafe chars');
assertEq(Md_cctv::sanitizeStreamKey('!!!'), '', 'all invalid chars');

// 2. normalizeBaseUrl
assertEq(Md_cctv::normalizeBaseUrl(''), '/cctv-stream', 'default relative base');
assertEq(Md_cctv::normalizeBaseUrl('/cctv-stream/'), '/cctv-stream', 'trim trailing slash');
assertEq(Md_cctv::normalizeBaseUrl('https://cctv.example.com/'), 'https://cctv.example.com', 'https base');
assertEq(Md_cctv::normalizeBaseUrl('javascript:alert(1)'), '/cctv-stream', 'reject javascript scheme');
assertEq(Md_cctv::normalizeBaseUrl('ftp://bad.host'), '/cctv-stream', 'reject ftp scheme');

// 3. buildStreamUrl
assertEq(
    Md_cctv::buildStreamUrl('/cctv-stream/', 'kp_dahua_1'),
    '/cctv-stream/stream.html?src=kp_dahua_1&mode=webrtc%2Cmse%2Chls%2Cmjpeg',
    'standard stream url'
);
assertEq(
    Md_cctv::buildStreamUrl('https://office.example.com/cctv-stream', 'kp_dahua_1_hd', 'webrtc,mse'),
    'https://office.example.com/cctv-stream/stream.html?src=kp_dahua_1_hd&mode=webrtc%2Cmse',
    'custom mode hd stream url'
);
assertEq(Md_cctv::buildStreamUrl('/cctv-stream', '@@@'), '', 'empty sanitized key returns empty url');

// 4. resolveBaseUrl
assertEq(Md_cctv::resolveBaseUrl('https://branch.trycloudflare.com/', '/cctv-stream'), 'https://branch.trycloudflare.com', 'per-camera url overrides default');
assertEq(Md_cctv::resolveBaseUrl('', 'https://default.trycloudflare.com/'), 'https://default.trycloudflare.com', 'empty camera url falls back to default');
assertEq(Md_cctv::resolveBaseUrl('javascript:alert(1)', 'https://default.trycloudflare.com'), '/cctv-stream', 'invalid scheme rejected');

// 5. isTableReady with CI_Model magic __get (no __isset)
$model = new Md_cctv();
assertEq($model->isTableReady(), true, 'isTableReady works via CI_Model::__get');

// 6. snapshot:// URL normalization & security validation
assertEq(Md_cctv::normalizeBaseUrl('snapshot://lt3/'), 'snapshot://lt3', 'valid snapshot folder');
assertEq(Md_cctv::normalizeBaseUrl('snapshot://lt3/ch2'), 'snapshot://lt3/ch2', 'valid snapshot with channel');
assertEq(Md_cctv::normalizeBaseUrl('snapshot://../etc'), '/cctv-stream', 'reject path traversal in snapshot');
assertEq(Md_cctv::normalizeBaseUrl('snapshot://lt3/a/b'), '/cctv-stream', 'reject deep path in snapshot');
assertEq(Md_cctv::isSnapshotUrl('snapshot://gudang'), true, 'isSnapshotUrl true');
assertEq(Md_cctv::isSnapshotUrl('https://x.trycloudflare.com'), false, 'isSnapshotUrl false');

// 7. parseSnapshotSpec channel mapping
assertEq(Md_cctv::parseSnapshotSpec('snapshot://lt3', 'kp_dahua_4', 1), ['folder' => 'lt3', 'sub' => '', 'channel' => 4], 'channel from stream_key');
assertEq(Md_cctv::parseSnapshotSpec('snapshot://lt3/ch2', 'kp_dahua_4', 1), ['folder' => 'lt3', 'sub' => '', 'channel' => 2], 'explicit /ch2 overrides stream_key');
assertEq(Md_cctv::parseSnapshotSpec('snapshot://lt3', 'lobby', 3), ['folder' => 'lt3', 'sub' => '', 'channel' => 3], 'fallback channel from urutan');
assertEq(Md_cctv::parseSnapshotSpec('https://example.com', 'kp_dahua_1', 1), null, 'non-snapshot returns null');

// 8. extractChannelFromPath (Dahua XVR + Hikvision DVR formats)
assertEq(Md_cctv::extractChannelFromPath('8K01234PAZ/2026-12-28/001/jpg/11/30.05[R][0@0][0].jpg'), 1, 'Dahua serial/date/001/jpg/hour');
assertEq(Md_cctv::extractChannelFromPath('2026-12-28/004/jpg/09/15.20.jpg'), 4, 'Dahua date/004/jpg/hour');
assertEq(Md_cctv::extractChannelFromPath('20261228/2/jpg/14/01.jpg'), 2, 'Dahua compact date/2/jpg/hour');
assertEq(Md_cctv::extractChannelFromPath('192.168.50.193_02_20261228113005123_TIMING.jpg'), 2, 'Hikvision flat timing filename');
assertEq(Md_cctv::extractChannelFromPath('Camera 03/snap_001.jpg'), 3, 'Hikvision Camera 03 folder');
assertEq(Md_cctv::extractChannelFromPath('ch05/latest.jpg'), 5, 'explicit ch05 folder');
assertEq(Md_cctv::extractChannelFromPath('002/jpg/18/59.jpg'), 2, 'numeric channel before jpg hour folder');

// 9. End-to-end findLatestSnapshot + incomplete JPEG skip + cleanupSnapshots
$tmpRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cctv_snap_test_' . uniqid();
Md_cctv::ensureLocationSnapshotDir($tmpRoot, 'lt3');
assertEq(file_exists($tmpRoot . DIRECTORY_SEPARATOR . '.htaccess'), true, '.htaccess auto-created');

$validJpeg = "\xFF\xD8" . str_repeat('A', 200) . "\xFF\xD9";
$partialJpeg = "\xFF\xD8" . str_repeat('B', 200); // missing EOI (mid-FTP-upload)

$dirCh1 = $tmpRoot . '/lt3/SN001/2026-12-28/001/jpg/11';
$dirCh2 = $tmpRoot . '/lt3/SN001/2026-12-28/002/jpg/11';
$emptyOldDir = $tmpRoot . '/lt3/SN001/2026-12-27/001/jpg/09';
mkdir($dirCh1, 0755, true);
mkdir($dirCh2, 0755, true);
mkdir($emptyOldDir, 0755, true);

$f1Old = $dirCh1 . '/30.00.jpg';
$f1Good = $dirCh1 . '/30.05.jpg';
$f1Partial = $dirCh1 . '/30.10.jpg';
$f2Good = $dirCh2 . '/30.05.jpg';
$fOldDay = $emptyOldDir . '/00.00.jpg';
$dirDav = $tmpRoot . '/lt3/SN001/2026-12-28/001/dav/11';
mkdir($dirDav, 0755, true);
$fStrayDav = $dirDav . '/10.00.00-10.05.00.dav';
$fStrayIdx = $dirDav . '/10.00.00-10.05.00.idx';

file_put_contents($fOldDay, $validJpeg);
file_put_contents($f1Old, $validJpeg);
file_put_contents($f1Good, $validJpeg);
file_put_contents($f1Partial, $partialJpeg);
file_put_contents($f2Good, $validJpeg);
file_put_contents($fStrayDav, 'fake-dav-video');
file_put_contents($fStrayIdx, 'fake-idx');

$now = time();
touch($fOldDay, $now - 3600);
touch($f1Old, $now - 20);
touch($f1Good, $now - 5);
touch($f1Partial, $now);
touch($f2Good, $now - 3);
touch($fStrayDav, $now - 30);
touch($fStrayIdx, $now - 30);

$latestCh1 = Md_cctv::findLatestSnapshot($tmpRoot, ['folder' => 'lt3', 'sub' => '', 'channel' => 1]);
assertEq($latestCh1 !== null ? basename($latestCh1['path']) : '', '30.05.jpg', 'skips partial mid-upload JPEG and picks newest complete JPEG');

$latestCh2 = Md_cctv::findLatestSnapshot($tmpRoot, ['folder' => 'lt3', 'sub' => '', 'channel' => 2]);
assertEq($latestCh2 !== null ? basename($latestCh2['path']) : '', '30.05.jpg', 'finds ch2 independently');

$stats = Md_cctv::cleanupSnapshots($tmpRoot, 2);
assertEq($stats['deleted_files'], 4, 'deletes older ch1 files beyond keep=2 plus stray dav/idx files');
assertEq(file_exists($fOldDay), false, 'old day snapshot deleted');
assertEq(file_exists($fStrayDav), false, 'stray dav file deleted');
assertEq(file_exists($fStrayIdx), false, 'stray idx file deleted');
assertEq(is_dir($dirDav), false, 'empty dav folder pruned');
assertEq(is_dir($tmpRoot . '/lt3/SN001/2026-12-27'), false, 'empty old date folder pruned');
assertEq(is_dir($tmpRoot . '/lt3'), true, 'top-level location folder preserved');
assertEq(file_exists($tmpRoot . '/.htaccess'), true, '.htaccess preserved after cleanup');

// Cleanup temp test dir
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmpRoot, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
foreach ($it as $item) {
    $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
}
@rmdir($tmpRoot);

echo "ALL CCTV TESTS PASSED\n";
