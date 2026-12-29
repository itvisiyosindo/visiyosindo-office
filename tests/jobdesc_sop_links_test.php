<?php
define('BASEPATH', __DIR__ . '/../');
if (!class_exists('CI_Model')) {
    class CI_Model {}
}
require_once __DIR__ . '/../application/models/Md_jobdesc.php';

$m = new Md_jobdesc();

$fail = function ($msg) {
    fwrite(STDERR, "FAIL: {$msg}\n");
    exit(1);
};

// 1. Tolak skema berbahaya
if ($m->sanitizeSopUrl('javascript:alert(1)') !== '') $fail('javascript: scheme must be rejected');
if ($m->sanitizeSopUrl('data:text/html,<h1>x</h1>') !== '') $fail('data: scheme must be rejected');
if ($m->sanitizeSopUrl('vbscript:msgbox(1)') !== '') $fail('vbscript: scheme must be rejected');

// 2. Normalisasi URL tanpa protokol & terima http/https
if ($m->sanitizeSopUrl('drive.google.com/file/d/123') !== 'https://drive.google.com/file/d/123') {
    $fail('domain without scheme should normalize to https://');
}
if ($m->sanitizeSopUrl('http://intranet.local/sop.pdf') !== 'http://intranet.local/sop.pdf') {
    $fail('valid http URL should pass');
}

// 3. Encode & parse multi-link (dedup + filter URL invalid)
$enc = $m->encodeSopLinks([
    ['judul' => 'SOP Pengujian', 'url' => 'https://drive.google.com/a'],
    ['judul' => 'XSS', 'url' => 'javascript:void(0)'],
    ['judul' => 'Duplikat', 'url' => 'https://drive.google.com/a'],
    ['judul' => '', 'url' => 'docs.google.com/document/d/b'],
]);
$dec = $m->parseSopLinks($enc);
if (count($dec) !== 2) $fail('expected 2 valid unique SOP links, got ' . count($dec));
if ($dec[0]['judul'] !== 'SOP Pengujian' || $dec[0]['url'] !== 'https://drive.google.com/a') {
    $fail('first SOP link mismatch');
}
if ($dec[1]['judul'] !== '' || $dec[1]['url'] !== 'https://docs.google.com/document/d/b') {
    $fail('second SOP link mismatch');
}

// 4. Fallback plain text / newline URLs
$plain = $m->parseSopLinks("https://example.com/1\nhttps://example.com/2");
if (count($plain) !== 2) $fail('newline fallback failed');

// 5. Kosong menghasilkan null
if ($m->encodeSopLinks([]) !== null) $fail('empty array must encode to null');
if ($m->encodeSopLinks([['judul' => 'Tanpa URL', 'url' => '']]) !== null) $fail('empty URLs must encode to null');

echo "PASS: jobdesc_sop_links_test\n";
