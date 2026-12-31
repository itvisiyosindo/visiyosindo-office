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

// 10. Packed 7-day archive: capture, interval dedup, random frame read, 7-day + hard-cap prune
$archRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cctv_arch_test_' . uniqid();
Md_cctv::ensureLocationSnapshotDir($archRoot, 'lt3');

$jpegA = "\xFF\xD8" . str_repeat('X', 300) . "\xFF\xD9";
$jpegB = "\xFF\xD8" . str_repeat('Y', 350) . "\xFF\xD9";
$jpegC = "\xFF\xD8" . str_repeat('Z', 400) . "\xFF\xD9";

$liveDir1 = $archRoot . '/lt3/SN1/2026-12-29/001/jpg/10';
$liveDir2 = $archRoot . '/lt3/SN1/2026-12-29/002/jpg/10';
mkdir($liveDir1, 0755, true);
mkdir($liveDir2, 0755, true);

$tToday1 = strtotime(date('Y-m-d') . ' 09:00:00');
$tToday2 = $tToday1 + 120;  // +2 min (within 5 min interval -> should skip)
$tToday3 = $tToday1 + 360;  // +6 min (past 5 min interval -> should archive)
$tYesterday = strtotime('-1 day 12:00:00');
$tTooOld = strtotime('-9 days 12:00:00');

$p1 = $liveDir1 . '/00.00.jpg';
$p2 = $liveDir2 . '/00.00.jpg';
file_put_contents($p1, $jpegA);
file_put_contents($p2, $jpegB);
touch($p1, $tToday1);
touch($p2, $tToday1);

assertEq(Md_cctv::captureArchiveFromLive($archRoot, 'lt3', 300), 2, 'captureArchiveFromLive archives both channels');
// Re-run immediately -> interval dedup skips both
assertEq(Md_cctv::captureArchiveFromLive($archRoot, 'lt3', 300), 0, 'dedup skips within 300s interval');

// Within interval (+120s) -> skip
assertEq(Md_cctv::archiveFrame($archRoot, 'lt3', 1, $p1, $tToday2, 300), false, 'archiveFrame skips before interval');
// Past interval (+360s) -> archive second frame
file_put_contents($p1, $jpegC);
assertEq(Md_cctv::archiveFrame($archRoot, 'lt3', 1, $p1, $tToday3, 300), true, 'archiveFrame appends after interval');

// Archive yesterday + 9 days ago
assertEq(Md_cctv::archiveFrame($archRoot, 'lt3', 1, $p1, $tYesterday, 300), true, 'archives yesterday');
assertEq(Md_cctv::archiveFrame($archRoot, 'lt3', 1, $p1, $tTooOld, 300), true, 'archives 9 days ago');

// Verify cleanupSnapshots never touches _archive
Md_cctv::cleanupSnapshots($archRoot, 2);
$datesBeforePrune = Md_cctv::listArchiveDates($archRoot, 'lt3', 1);
assertEq(count($datesBeforePrune), 3, '3 archive dates exist before prune');

$todayStr = date('Y-m-d', $tToday1);
$framesCh1 = Md_cctv::listArchiveFrames($archRoot, 'lt3', 1, $todayStr);
assertEq(count($framesCh1), 2, 'ch1 has 2 frames today');
assertEq(Md_cctv::readArchiveFrame($archRoot, 'lt3', 1, $todayStr, $tToday1), $jpegA, 'reads exact frame 1 bytes');
assertEq(Md_cctv::readArchiveFrame($archRoot, 'lt3', 1, $todayStr, $tToday3), $jpegC, 'reads exact frame 2 bytes');
assertEq(Md_cctv::readArchiveFrame($archRoot, 'lt3', 2, $todayStr, $tToday3), null, 'rejects wrong channel frame read');
assertEq(Md_cctv::readArchiveFrame($archRoot, 'lt3', 1, $todayStr, 999999), null, 'rejects non-existent timestamp');

// Prune 7-day retention -> removes 9-day-old date, keeps yesterday + today
$prune1 = Md_cctv::pruneArchives($archRoot, 7, 10485760);
assertEq($prune1['deleted_days'], 1, '7-day retention removes 9-day-old archive');
assertEq(count(Md_cctv::listArchiveDates($archRoot, 'lt3', 1)), 2, '2 dates remain after 7-day prune');

// Hard cap test: set maxBytes below total (~1100B) so oldest remaining date (yesterday) is evicted
$usageNow = Md_cctv::getArchiveUsageBytes($archRoot);
assertEq($usageNow > 1024, true, 'usage above 1KB for cap test');
$prune2 = Md_cctv::pruneArchives($archRoot, 7, 1024);
assertEq($prune2['deleted_days'] >= 1, true, 'hard cap evicts oldest date(s)');
assertEq(Md_cctv::getArchiveUsageBytes($archRoot) <= 1024, true, 'usage stays within hard cap');

// Cleanup arch test dir
$it2 = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($archRoot, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
foreach ($it2 as $item) {
    $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
}
@rmdir($archRoot);

// Cleanup temp test dir
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmpRoot, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
foreach ($it as $item) {
    $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
}
@rmdir($tmpRoot);

// 11. GD downscale & recompression check (when GD extension is loaded)
if (function_exists('imagecreatetruecolor') && function_exists('imagejpeg')) {
    $im = imagecreatetruecolor(1280, 720);
    for ($i = 0; $i < 150; $i++) {
        imageline($im, ($i * 7) % 1280, ($i * 11) % 720, ($i * 19) % 1280, ($i * 23) % 720, imagecolorallocate($im, ($i * 3) % 255, ($i * 5) % 255, ($i * 9) % 255));
    }
    ob_start();
    imagejpeg($im, null, 90);
    $rawHd = ob_get_clean();
    imagedestroy($im);

    $comp = Md_cctv::compressSnapshotBytes($rawHd, 480, 55);
    $info = getimagesizefromstring($comp);
    assertEq($info !== false && $info[0] === 480 && $info[1] === 270, true, 'GD resizes 1280x720 to 480x270');
    assertEq(strlen($comp) < strlen($rawHd), true, 'GD compressed JPEG is smaller than raw HD');
}

// 12. Cctv::resolveExternalUrl validation
if (!class_exists('CI_Controller')) {
    class CI_Controller {}
}
require_once __DIR__ . '/../application/controllers/Cctv.php';
assertEq(Cctv::resolveExternalUrl('https://cctv.visiyosindo.id'), 'https://cctv.visiyosindo.id', 'accepts valid https url');
assertEq(Cctv::resolveExternalUrl('  http://103.1.2.3:8080/live  '), 'http://103.1.2.3:8080/live', 'trims valid http url');
assertEq(Cctv::resolveExternalUrl('javascript:alert(1)'), '', 'rejects javascript scheme');
assertEq(Cctv::resolveExternalUrl('/cctv'), '', 'rejects relative path to prevent redirect loop');
assertEq(Cctv::resolveExternalUrl("https://cctv.example.com\r\nX-Injected: 1"), '', 'rejects header injection');
assertEq(Cctv::resolveExternalUrl(''), '', 'empty returns empty');

// 13. Remote node HMAC-SHA256 signed URL builder
$remExp = 1800000000;
$remSecret = 'test_super_secret_key_12345';
$expectedSig = hash_hmac('sha256', 'lt3|2|1800000000', $remSecret);
$remUrls = Md_cctv::buildRemoteSnapshotUrls('https://fast.example.com/cctv-node/', $remSecret, 'lt3', 2, $remExp);
assertEq(
    $remUrls['snapshot'],
    'https://fast.example.com/cctv-node/index.php?action=snapshot&folder=lt3&ch=2&exp=1800000000&sig=' . $expectedSig,
    'builds signed remote snapshot URL'
);
assertEq(
    $remUrls['history_meta'],
    'https://fast.example.com/cctv-node/index.php?action=history_meta&folder=lt3&ch=2&exp=1800000000&sig=' . $expectedSig,
    'builds signed remote history_meta URL'
);
assertEq(
    $remUrls['history_frame'],
    'https://fast.example.com/cctv-node/index.php?action=history_frame&folder=lt3&ch=2&exp=1800000000&sig=' . $expectedSig,
    'builds signed remote history_frame URL'
);
assertEq(Md_cctv::buildRemoteSnapshotUrls('javascript:alert(1)', $remSecret, 'lt3', 1, $remExp), null, 'rejects non-http remote node URL');
assertEq(Md_cctv::buildRemoteSnapshotUrls('https://fast.example.com/cctv-node', $remSecret, '../etc', 1, $remExp), null, 'rejects traversal folder');

echo "ALL CCTV TESTS PASSED\n";
