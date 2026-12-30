<?php
// Judul besar jobdesk tidak boleh ikut terhitung sebagai item Audit Kinerja.
define('BASEPATH', __DIR__ . '/../');
define('APPPATH', __DIR__ . '/../application/');
if (!class_exists('CI_Model')) {
    class CI_Model { public function __construct() {} }
}
require_once APPPATH . 'models/Md_audit_system.php';

$m = (new ReflectionClass('Md_audit_system'))->newInstanceWithoutConstructor();
$cek = function ($ok, $msg) {
    if (!$ok) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
};
$baris = function ($id, $jobdesk, $isi = []) {
    return $isi + ['id' => $id, 'posisi' => 'P', 'jobdesk' => $jobdesk, 'detail_proyek' => '', 'implementasi' => '',
        'sasaran_mutu' => '', 'metode_pengukuran' => '', 'indikator_keberhasilan' => '', 'keterangan' => ''];
};
$rinci = ['detail_proyek' => 'd', 'implementasi' => 'i', 'sasaran_mutu' => 's', 'metode_pengukuran' => 'm'];

$master = [
    $baris('kapital_keterangan', 'PENGURUSAN IMPORT', ['keterangan' => 'VYM025RI04']),
    $baris('r1', 'Update regulasi import', $rinci),
    $baris('kapital_lengkap', 'PENERIMAAN BARANG', $rinci),
    $baris('r2', 'Membantu pengiriman', $rinci),
    $baris('biasa_keterangan', 'Kontrol Operasional', ['keterangan' => '1. Kontrol']),
    $baris('r3', 'Memastikan operasional', $rinci),
    $baris('biasa_tanda', 'Pemasaran dan Promosi', ['implementasi' => '//']),
    $baris('r4', 'Melakukan kunjungan', $rinci),
    $baris('biasa_kosong', 'Database Customer'),
    $baris('r5', 'Membuat database', $rinci),
    $baris('item_strip', 'Mengirim dokumen', ['detail_proyek' => '-']),
    $baris('r6', 'Membantu teknisi', $rinci),
    $baris('item_akhir', 'Melakukan perekapan', ['keterangan' => 'Audit Internal']),
    $baris('beda_posisi', 'Item posisi lain', ['posisi' => 'Q'] + $rinci),
];
$harap = ['kapital_keterangan', 'kapital_lengkap', 'biasa_keterangan', 'biasa_tanda', 'biasa_kosong'];
$cek(array_keys($m->getJudulBesarIds($master)) === $harap, 'judul besar salah terdeteksi');

// Hasil sinkron task/laporan tidak mengubah judul menjadi item
$sync = ['implementasi' => '[Realisasi Task]', 'keterangan' => '100%'];
$cek(array_keys($m->getJudulBesarIds($master, ['kapital_keterangan' => $sync, 'biasa_kosong' => $sync])) === $harap, 'sinkron task mengubah judul menjadi item');

// Baris kosong yang sasarannya diisi di Office menjadi item
$cek(!isset($m->getJudulBesarIds($master, ['biasa_kosong' => ['sasaran_mutu' => 'x']])['biasa_kosong']), 'baris yang diisi manual harus menjadi item');

echo "OK audit_judul_besar_test\n";
