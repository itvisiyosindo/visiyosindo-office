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

echo "ALL CCTV TESTS PASSED\n";
