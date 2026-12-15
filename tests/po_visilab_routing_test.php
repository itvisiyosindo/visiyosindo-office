<?php
// Self-check routing hint Visilab pada Md_po_system
if (!defined('BASEPATH')) {
    define('BASEPATH', __DIR__);
}
if (!class_exists('CI_Model')) {
    class CI_Model {}
}
require_once __DIR__ . '/../application/models/Md_po_system.php';

assert(Md_po_system::isItemNameVisilab('Jasa Pengujian Pesawat Sinar-X') === true);
assert(Md_po_system::isItemNameVisilab('Surveymeter Digital') === true);
assert(Md_po_system::isItemNameVisilab('Personal Dosimeter OSLD') === true);
assert(Md_po_system::isItemNameVisilab('Kursi Roda Standar') === false);

// Pengaju Marketing Visilab (ID 754) harus terdeteksi meski nama barang umum
$poByVisilab = (object)['id_sales' => 754, 'nama_sales' => 'Marketing Visilab', 'keterangan' => ''];
assert(Md_po_system::hasPoVisilabHint($poByVisilab, [(object)['nama_barang' => 'Paket Layanan RS']]) === true);

// Catatan item mengandung kata kunci Visilab harus terdeteksi
$poCat = (object)['id_sales' => 10, 'nama_sales' => 'Sales Reguler', 'keterangan' => ''];
assert(Md_po_system::hasPoVisilabHint($poCat, [(object)['nama_barang' => 'Paket Alat', 'catatan' => 'Include UKES & Kalibrasi']]) === true);

// PO reguler murni tidak boleh salah terdeteksi sebagai Visilab
$poReg = (object)['id_sales' => 10, 'nama_sales' => 'Sales Reguler', 'keterangan' => 'Pengadaan mebel'];
assert(Md_po_system::hasPoVisilabHint($poReg, [(object)['nama_barang' => 'Meja Periksa', 'catatan' => 'Warna putih']]) === false);

echo "OK: po_visilab_routing_test passed\n";
