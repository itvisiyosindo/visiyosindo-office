<?php
define('BASEPATH', 'test');
class CI_Model {}

require __DIR__ . '/../application/models/Md_request_fitur_it.php';

$out = Md_request_fitur_it::formatPrompt([
    'kode_request'        => 'REQ-IT-202612-001',
    'nama_fitur'          => 'Pengajuan Cuti',
    'tujuan'              => 'Rekap cuti otomatis',
    'role_pengguna'       => 'Karyawan, HRD',
    'prioritas'           => 'tinggi',
    'pemohon_nama'        => 'Budi',
    'alur_sistem'         => "1. Ajukan -> 2. Approve",
    'data_input'          => 'Tgl mulai, selesai',
    'data_output'         => '',
    'aturan_khusus'       => 'Minimal H-3',
    'integrasi_referensi' => '',
    'catatan_it'          => 'Masuk sprint minggu ini',
]);

$checks = [
    'REQ-IT-202612-001',
    '**Nama Fitur / Tugas:** Pengajuan Cuti',
    '**Prioritas:** TINGGI',
    '**Hasil / Laporan (Output):** -',
    '## Catatan IT',
    'Masuk sprint minggu ini',
];

foreach ($checks as $needle) {
    if (strpos($out, $needle) === false) {
        fwrite(STDERR, "FAIL: missing {$needle}\n");
        exit(1);
    }
}

echo "OK: formatPrompt passed all " . count($checks) . " checks.\n";
