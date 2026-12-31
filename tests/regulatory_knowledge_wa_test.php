<?php
// Self-check unit test untuk Md_regulatory_knowledge::buildWaMessage
define('BASEPATH', __DIR__ . '/');
if (!class_exists('CI_Model')) {
    class CI_Model { public function __construct() {} }
}

require_once __DIR__ . '/../application/models/Md_regulatory_knowledge.php';

function assertTrue($cond, $label)
{
    if (!$cond) {
        fwrite(STDERR, "FAIL [{$label}]\n");
        exit(1);
    }
}

// 1. Regulatory Update (file path relatif + link eksternal)
$updMsg = Md_regulatory_knowledge::buildWaMessage('update', [
    'instansi'         => 'kemenkes',
    'nomor_peraturan'  => 'Permenkes No. 14 Tahun 2021',
    'judul'            => 'Standar Kegiatan Usaha Sektor Kesehatan',
    'tanggal_berlaku'  => '2021-04-01',
    'status_peraturan' => 'berlaku',
    'ringkasan'        => 'Pedoman standar kegiatan usaha.',
    'file_path'        => 'uploads/regulatory_knowledge/updates/permenkes14.pdf',
    'link_eksternal'   => 'https://regalkes.kemkes.go.id/',
], 'Kemenkes', 'Afylmardopila', 'https://office.visiyosindo.id/regulatory_knowledge/instansi/kemenkes?tab=regulatory_update');

assertTrue(strpos($updMsg, 'REGULATORY UPDATE (KEMENKES)') !== false, 'update header');
assertTrue(strpos($updMsg, 'Permenkes No. 14 Tahun 2021') !== false, 'update nomor');
assertTrue(strpos($updMsg, '01 Apr 2021') !== false, 'update tanggal indo');
assertTrue(strpos($updMsg, 'https://office.visiyosindo.id/uploads/regulatory_knowledge/updates/permenkes14.pdf') !== false, 'update relative file url');
assertTrue(strpos($updMsg, 'https://regalkes.kemkes.go.id/') !== false, 'update external link');
assertTrue(strpos($updMsg, 'Afylmardopila') !== false, 'update sender');

// 2. Konsultasi (Flowchart steps + drive link)
$konMsg = Md_regulatory_knowledge::buildWaMessage('konsultasi', [
    'instansi'        => 'oss',
    'judul'           => 'Alur Konsultasi Offline OSS',
    'jenis_layanan'   => 'offline',
    'estimasi_waktu'  => 'H+7',
    'catatan_penting' => 'Bawa surat kuasa.',
    'langkah'         => [
        ['judul' => 'Ambil Tiket', 'estimasi' => 'Hari H', 'deskripsi' => 'Di portal OSS'],
        ['judul' => 'Hadir Konsultasi', 'estimasi' => 'H+7', 'deskripsi' => 'Tatap muka'],
    ],
    'link_drive'      => 'https://drive.google.com/example',
], 'OSS', 'Afylmardopila', 'https://office.visiyosindo.id/regulatory_knowledge/instansi/oss?tab=konsultasi');

assertTrue(strpos($konMsg, 'ALUR KONSULTASI (OSS)') !== false, 'konsultasi header');
assertTrue(strpos($konMsg, '1. *Ambil Tiket* (Hari H)') !== false, 'konsultasi step 1');
assertTrue(strpos($konMsg, 'https://drive.google.com/example') !== false, 'konsultasi drive url');

// 3. Guidance Document (absolute file url)
$guiMsg = Md_regulatory_knowledge::buildWaMessage('guidance', [
    'instansi'        => 'bapeten',
    'judul'           => 'Panduan Balis Online',
    'kategori'        => 'Perizinan Radiasi',
    'versi'           => 'v2.0',
    'tanggal_dokumen' => '2026-12-31',
    'deskripsi'       => 'Langkah pengajuan izin X-Ray.',
    'file_path'       => 'https://cdn.example.com/panduan.pdf',
], 'BAPETEN', 'Afylmardopila', 'https://office.visiyosindo.id/regulatory_knowledge/instansi/bapeten?tab=guidance');

assertTrue(strpos($guiMsg, 'GUIDANCE DOCUMENT (BAPETEN)') !== false, 'guidance header');
assertTrue(strpos($guiMsg, '31 Des 2026') !== false, 'guidance date');
assertTrue(strpos($guiMsg, 'https://cdn.example.com/panduan.pdf') !== false, 'guidance absolute file url');

// 4. Invalid type -> empty string
assertTrue(Md_regulatory_knowledge::buildWaMessage('unknown', [], 'OSS', 'User', '') === '', 'unknown type');

echo "OK: all regulatory_knowledge_wa_test assertions passed.\n";
