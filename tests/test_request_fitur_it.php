<?php
define('BASEPATH', 'test');
class CI_Model {}

require __DIR__ . '/../application/models/Md_request_fitur_it.php';

$out = Md_request_fitur_it::formatPrompt([
    'kode_request'        => 'REQ-IT-202612-001',
    'nama_fitur'          => 'Pengajuan Cuti',
    'tujuan'              => 'Rekap cuti otomatis',
    'role_pengguna'       => 'Karyawan, HRD',
    'pihak_terkait_nama'  => 'Siti, Andi',
    'prioritas'           => 'tinggi',
    'pemohon_nama'        => 'Budi',
    'alur_sistem'         => "1. Ajukan -> 2. Approve",
    'data_input'          => 'Tgl mulai, selesai',
    'data_output'         => '',
    'aturan_khusus'       => 'Minimal H-3',
    'integrasi_referensi' => '',
    'link_drive'          => 'https://drive.google.com/file/d/abc123/view',
    'catatan_it'          => 'Masuk sprint minggu ini',
]);

$checks = [
    'REQ-IT-202612-001',
    '**Nama Fitur / Tugas:** Pengajuan Cuti',
    '**Pihak Terkait:** Siti, Andi',
    '**Prioritas:** TINGGI',
    '**Hasil / Laporan (Output):** -',
    '**Link Google Drive:** https://drive.google.com/file/d/abc123/view',
    '## Catatan IT',
    'Masuk sprint minggu ini',
];

foreach ($checks as $needle) {
    if (strpos($out, $needle) === false) {
        fwrite(STDERR, "FAIL: missing {$needle}\n");
        exit(1);
    }
}

// URL normalization & trust-boundary checks
$urlTests = [
    ['', ''],
    ['https://drive.google.com/drive/folders/xyz', 'https://drive.google.com/drive/folders/xyz'],
    ['drive.google.com/file/d/123/view', 'https://drive.google.com/file/d/123/view'],
    ['javascript:alert(1)', null],
    ['not a url', null],
];
foreach ($urlTests as [$raw, $expected]) {
    $actual = Md_request_fitur_it::normalizeDriveUrl($raw);
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL: normalizeDriveUrl(" . var_export($raw, true) . ") got " . var_export($actual, true) . "\n");
        exit(1);
    }
}

$relTests = [
    [null, []],
    ['', []],
    ['12, 34, 12, abc, -5, 0', [12, 34]],
    [['7', ' 8 ', '7', '0'], [7, 8]],
];
foreach ($relTests as [$raw, $expected]) {
    $actual = Md_request_fitur_it::normalizeRelatedIds($raw);
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL: normalizeRelatedIds(" . var_export($raw, true) . ") got " . var_export($actual, true) . "\n");
        exit(1);
    }
}

echo "OK: formatPrompt (" . count($checks) . "), normalizeDriveUrl (" . count($urlTests) . "), normalizeRelatedIds (" . count($relTests) . ") passed.\n";
