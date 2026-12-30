<?php
define('BASEPATH', __DIR__ . '/../');
if (!class_exists('CI_Model')) {
    class CI_Model {}
}
require_once __DIR__ . '/../application/models/Md_acc_tax.php';

function assert_tax($cond, $msg)
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

// 1. JSON array [{url, ket}] (multi-termin Faktur Pajak dari PO Masuk)
$jsonArr = json_encode([
    ['url' => 'https://drive.google.com/file/d/abc123/view', 'ket' => 'Termin 1'],
    ['url' => 'https://drive.google.com/file/d/def456/view', 'ket' => 'Termin 2'],
]);
$d1 = Md_acc_tax::parseMarketingTaxDocs($jsonArr, 'https://drive.google.com/file/d/abc123/view');
assert_tax(count($d1) === 2, 'Deduplicates approval link matching JSON array URL');
assert_tax($d1[0]['ket'] === 'Termin 1' && $d1[1]['ket'] === 'Termin 2', 'Preserves ket labels');

// 2. Single URL + separate approval link
$d2 = Md_acc_tax::parseMarketingTaxDocs('https://drive.google.com/file/d/fp1/view', 'https://drive.google.com/file/d/fp2/view');
assert_tax(count($d2) === 2, 'Combines single URL and distinct approval link');

// 3. Rejects unsafe javascript: scheme
$d3 = Md_acc_tax::parseMarketingTaxDocs('javascript:alert(1)', 'not-a-url');
assert_tax(count($d3) === 0, 'Rejects non-http(s) URLs');

// 4. Wiring check on views
$vFk = file_get_contents(__DIR__ . '/../application/views/pages/acc_core/v_pajak_keluaran.php');
$vInv = file_get_contents(__DIR__ . '/../application/views/pages/acc_core/v_penjualan.php');
assert_tax(strpos($vFk, 'marketing_fp_docs') !== false && strpos($vFk, 'fkMarketingDocsBox') !== false, 'v_pajak_keluaran renders marketing_fp_docs');
assert_tax(strpos($vInv, 'faktur_pajak_docs') !== false && strpos($vInv, 'invFakturPajakDocsCard') !== false, 'v_penjualan renders faktur_pajak_docs');

echo "ALL TAX MARKETING SYNC TESTS PASSED!\n";
