<?php
/**
 * Self-check untuk rilis menu Data Sparepart di Inventory:
 * - Ekstraksi thumbnail untuk URL gambar langsung (audit_warehouse), Google Drive file, & Drive folder
 * - Deduplikasi & merge foto detail_barang + fallback audit_warehouse_records
 * - Keamanan URL (menolak skema non-http/https)
 */

define('BASEPATH', __DIR__ . '/../system/');
if (!class_exists('CI_Model')) {
    class CI_Model
    {
        public function __construct() {}
    }
}

require_once __DIR__ . '/../application/models/Md_detail_barang.php';

function assert_true($cond, $msg)
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

// 1. Direct uploaded image URL (format audit_warehouse Gudang Pusat) harus punya preview_url
$directUrl = 'https://office.visiyosindo.id/uploads/audit_warehouse/wh_2026_932_5_1798530999.jpg';
$directItems = Md_detail_barang::extractFotoItems($directUrl);
assert_true(count($directItems) === 1, 'Direct image URL harus menghasilkan 1 item');
assert_true($directItems[0]['preview_url'] === $directUrl, 'Direct image URL harus memakai URL sendiri sebagai preview_url');
assert_true($directItems[0]['is_drive'] === false && $directItems[0]['is_folder'] === false, 'Direct image URL bukan Drive/folder');

// 2. Google Drive file URL (format audit_warehouse Gudang Pusat & Yogyakarta) harus punya thumbnail Drive
$driveFileUrl = 'https://drive.google.com/file/d/1EX2Zdh3pe_dSmOX43npIZ2c0nFoitOSz/view?usp=drive_link';
$driveFileItems = Md_detail_barang::extractFotoItems($driveFileUrl);
assert_true(count($driveFileItems) === 1, 'Drive file URL harus menghasilkan 1 item');
assert_true(
    $driveFileItems[0]['preview_url'] === 'https://drive.google.com/thumbnail?id=1EX2Zdh3pe_dSmOX43npIZ2c0nFoitOSz&sz=w400',
    'Drive file URL harus menghasilkan thumbnail Drive'
);

// 3. Google Drive folder URL (format Jakarta & Yogyakarta)
$folderA = 'https://drive.google.com/drive/folders/1e5TL9h7XqCo2f2MX81D0LfexUCUsinRB?usp=drive_link';
$folderB = 'https://drive.google.com/drive/folders/1e5TL9h7XqCo2f2MX81D0LfexUCUsinRB';
$folderItems = Md_detail_barang::extractFotoItems($folderA);
assert_true(count($folderItems) === 1 && $folderItems[0]['is_folder'] === true, 'Drive folder harus terdeteksi is_folder=true');
assert_true($folderItems[0]['preview_url'] === '', 'Drive folder tidak memiliki preview_url gambar langsung');

// 4. Merge primary + fallback harus deduplikasi link Drive sama dengan/tanpa ?usp=drive_link
$mergedDup = Md_detail_barang::mergeFotoItems($folderA, $folderB);
assert_true(count($mergedDup) === 1, 'Folder Drive yang sama dengan/tanpa query param tidak boleh duplikat');

// 5. Fallback saat detail_barang.foto_produk kosong (kasus Gudang Pusat & Yogyakarta)
$mergedFallback = Md_detail_barang::mergeFotoItems('', $directUrl);
assert_true(count($mergedFallback) === 1 && $mergedFallback[0]['url'] === $directUrl, 'Fallback audit foto harus muncul saat foto_produk kosong');

// 6. Merge dua foto berbeda mempertahankan urutan primary lalu fallback
$mergedTwo = Md_detail_barang::mergeFotoItems($driveFileUrl, $directUrl);
assert_true(count($mergedTwo) === 2, 'Dua foto berbeda harus tergabung menjadi 2 item');
assert_true($mergedTwo[0]['url'] === $driveFileUrl && $mergedTwo[1]['url'] === $directUrl, 'Urutan primary harus tetap di depan fallback');

// 7. Reject URL berbahaya
$unsafeItems = Md_detail_barang::extractFotoItems("javascript:alert(1)\ndata:image/png;base64,abc");
assert_true(count($unsafeItems) === 0, 'URL non-http/https harus ditolak');

// 8. Verifikasi struktur sidebar Inventory (Data Sparepart ada di bawah Persediaan & tidak bentrok nav-active dengan Stock Gudang)
$aside = file_get_contents(__DIR__ . '/../application/views/includes_aside_inventory.php');
assert_true(strpos($aside, "base_url('stock_gudang/show/sparepart')") !== false, 'Sidebar Inventory harus memuat link stock_gudang/show/sparepart');
assert_true(strpos($aside, 'Stock Sparepart') !== false, 'Sidebar Inventory harus menampilkan label Stock Sparepart');
assert_true(
    preg_match("/nav-parent[^>]*v_stock_gudang_sparepart[^>]*nav-expanded/s", $aside) === 1,
    'Parent Persediaan harus ikut expanded saat membuka v_stock_gudang_sparepart'
);
assert_true(
    preg_match("/<li\\s+class=\"[^\"]*v_stock_gudang_sparepart[^\"]*\">\\s*<a[^>]*stock_gudang\\/show\\/default/s", $aside) === 0,
    'Submenu Stock Gudang tidak boleh ikut nav-active saat membuka v_stock_gudang_sparepart'
);

// 9. Verifikasi menu Stock Barang (v_stock.php) tampil langsung semua stok aktif + fallback foto Audit Warehouse
$vStock = file_get_contents(__DIR__ . '/../application/views/pages/stock/v_stock.php');
assert_true(strpos($vStock, 'Md_detail_barang::mergeFotoItems(') !== false, 'v_stock.php harus memakai mergeFotoItems untuk fallback foto Audit Warehouse');
assert_true(strpos($vStock, '$audit_foto_map') !== false, 'v_stock.php harus membaca $audit_foto_map per gudang');
assert_true(strpos($vStock, 'id="allStockTable"') !== false && strpos($vStock, "url: 'stock/pagination'") !== false, 'v_stock.php harus langsung menampilkan tabel semua stok aktif lewat stock/pagination');

echo "ALL CHECKS PASSED\n";
