<?php
// Self-check integrasi PO Supplier <-> Tracking (Domestik & Import) pada Md_tracking
if (!defined('BASEPATH')) {
    define('BASEPATH', __DIR__);
}
if (!class_exists('CI_Model')) {
    class CI_Model {}
}
require_once __DIR__ . '/../application/models/Md_tracking.php';

// 1. Heuristik deteksi supplier domestik
assert(Md_tracking::isDomesticSupplierHeuristic('PT.ALISHA JAYA MEDIKA') === true);
assert(Md_tracking::isDomesticSupplierHeuristic('PT SUMPAH GAJAH MADA') === true);
assert(Md_tracking::isDomesticSupplierHeuristic('CV. Medika Nusantara') === true);
assert(Md_tracking::isDomesticSupplierHeuristic('UD Sinar Jaya') === true);
assert(Md_tracking::isDomesticSupplierHeuristic('Fujifilm Indonesia') === true);
assert(Md_tracking::isDomesticSupplierHeuristic('Toko Shopee Official') === true);
assert(Md_tracking::isDomesticSupplierHeuristic('Shenzhen Mindray Bio-Medical Electronics Co., Ltd.') === false);
assert(Md_tracking::isDomesticSupplierHeuristic('Philips Healthcare Japan') === false);

// 2. Ekstraksi nomor urut PO (mendukung < 100 maupun >= 100, abaikan tahun)
assert(Md_tracking::extractLeadingPoSeq('073/PO/PT.VYM-PKB/12/2026') === '73');
assert(Md_tracking::extractLeadingPoSeq('070') === '70');
assert(Md_tracking::extractLeadingPoSeq('105/PO/PT.VYM-PKB/12/2026') === '105');
assert(Md_tracking::extractLeadingPoSeq('PO-108') === '108');
assert(Md_tracking::extractLeadingPoSeq('PO 009/VYM/2026') === '9');
assert(Md_tracking::extractLeadingPoSeq('2026/PO/001') === '');
assert(Md_tracking::extractLeadingPoSeq('-') === '');
assert(Md_tracking::extractLeadingPoSeq('') === '');

// 3. Pencocokan PO Supplier dengan Penerimaan Barang
$pbList = [
    (object)['id_penerimaan_barang' => 10, 'no_terima' => 'RI.2026.12.00004', 'no_po' => '073/PO/PT.VYM-PKB/12/2026', 'tgl_masuk' => '2026-12-15', 'data_created' => '2026-12-15 14:00:00', 'nama_gudang' => 'Transit Jakarta - Stock Jual'],
    (object)['id_penerimaan_barang' => 11, 'no_terima' => 'RI.2026.12.00005', 'no_po' => 'PO-105', 'tgl_masuk' => '2026-12-16', 'data_created' => '2026-12-16 10:00:00', 'nama_gudang' => 'Gudang Jogja'],
    (object)['id_penerimaan_barang' => 12, 'no_terima' => 'RI.2026.12.00006', 'no_po' => '083/PPS/GDG/VYM/XII/2026', 'tgl_masuk' => '2026-12-16', 'data_created' => '2026-12-16 11:00:00', 'nama_gudang' => 'Gudang Utama'],
    (object)['id_penerimaan_barang' => 13, 'no_terima' => 'RI.2025.01.00001', 'no_po' => '070/PO/PT.VYM-PKB/01/2025', 'tgl_masuk' => '2025-01-10', 'data_created' => '2025-01-10 10:00:00', 'nama_gudang' => 'Gudang Utama'],
];

// Exact match no_po
$m1 = Md_tracking::matchPenerimaanBarangForPo((object)['no_po' => '073/PO/PT.VYM-PKB/12/2026', 'kode_po' => '084/PPS/GDG/VYM/XII/2026'], $pbList, '2026-12-14');
assert($m1 !== null && $m1->no_terima === 'RI.2026.12.00004');

// Sequence match >= 100 (bug lama regex 0\d{2} gagal di sini)
$m2 = Md_tracking::matchPenerimaanBarangForPo((object)['no_po' => '105/PO/PT.VYM-PKB/12/2026', 'kode_po' => '085/PPS/GDG/VYM/XII/2026'], $pbList, '2026-12-14');
assert($m2 !== null && $m2->no_terima === 'RI.2026.12.00005');

// Exact match ke kode_po jika gudang menginput kode pengajuan
$m3 = Md_tracking::matchPenerimaanBarangForPo((object)['no_po' => '070', 'kode_po' => '083/PPS/GDG/VYM/XII/2026'], $pbList, '2026-12-14');
assert($m3 !== null && $m3->no_terima === 'RI.2026.12.00006');

// Tidak boleh false-match bulan "12" di "073/PO/PT.VYM-PKB/12/2026"
$m4 = Md_tracking::matchPenerimaanBarangForPo((object)['no_po' => '12/PO/PT.VYM-PKB/12/2026', 'kode_po' => '099/PPS/GDG/VYM/XII/2026'], $pbList, '2026-12-14');
assert($m4 === null);

// Tidak boleh false-match nomor PO sama dari tahun 2025 (di luar jendela waktu)
$m5 = Md_tracking::matchPenerimaanBarangForPo((object)['no_po' => '070', 'kode_po' => '090/PPS/GDG/VYM/XII/2026'], $pbList, '2026-12-14');
assert($m5 === null);

// 4. Normalisasi nama gudang
assert(Md_tracking::normalizeTrackingGudangName('Transit Jakarta - Stock Jual') === 'Gudang Jakarta');
assert(Md_tracking::normalizeTrackingGudangName('Cabang Yogyakarta') === 'Gudang Jogja');
assert(Md_tracking::normalizeTrackingGudangName('Gudang Jogja') === 'Gudang Jogja');
assert(Md_tracking::normalizeTrackingGudangName('Gudang Pekanbaru') === 'Gudang Pusat');
assert(Md_tracking::normalizeTrackingGudangName('', 'Gudang Jakarta') === 'Gudang Jakarta');

echo "OK: tracking_po_integration_test passed\n";
