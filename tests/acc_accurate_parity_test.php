<?php
/**
 * Automated Parity & Integrity Test for Visi Accounting (100% Accurate Online Parity)
 * Verifies:
 *  1. Cash Flow statement alias keys (regression check for arus_kas_tak_langsung)
 *  2. Complete 16-category Accurate Report Catalog (zero empty categories, zero missing switch cases)
 *  3. All routes in application/config/routes.php map to real Controller files & classes
 *  4. All Visi Accounting sidebar links map to real Controllers
 *  5. Accounting_engine optional id_departemen / id_proyek support
 */
define('BASEPATH', __DIR__ . '/../system/');
if (!class_exists('CI_Model')) {
    class CI_Model { public function __construct() {} }
}
require_once __DIR__ . '/../application/models/Md_acc_reports.php';
require_once __DIR__ . '/../application/models/Md_acc_reports_catalog.php';

function assert_true($cond, $msg)
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

// 1. Cash Flow Statement alias regression test
$cf = Md_acc_reports::buildCashFlowStatement([
    ['aktivitas' => 'operasi', 'label' => 'Penerimaan Piutang', 'net_cash' => 150000000],
    ['aktivitas' => 'operasi', 'label' => 'Pembayaran Hutang', 'net_cash' => -80000000],
    ['aktivitas' => 'investasi', 'label' => 'Pembelian Aset Tetap', 'net_cash' => -20000000],
    ['aktivitas' => 'pendanaan', 'label' => 'Setoran Modal', 'net_cash' => 50000000],
], 100000000.0, 200000000.0);

assert_true($cf['net_operasi'] === 70000000.0 && $cf['kas_operasi'] === 70000000.0, 'Cash Flow net_operasi == kas_operasi == 70M');
assert_true($cf['net_investasi'] === -20000000.0 && $cf['kas_investasi'] === -20000000.0, 'Cash Flow net_investasi == kas_investasi == -20M');
assert_true($cf['net_pendanaan'] === 50000000.0 && $cf['kas_pendanaan'] === 50000000.0, 'Cash Flow net_pendanaan == kas_pendanaan == 50M');
assert_true($cf['net_change'] === 100000000.0 && $cf['kenaikan_kas'] === 100000000.0, 'Cash Flow net_change == kenaikan_kas == 100M');
assert_true($cf['opening_cash'] === 100000000.0 && $cf['saldo_awal_kas'] === 100000000.0, 'Cash Flow opening_cash == saldo_awal_kas == 100M');
assert_true($cf['closing_cash'] === 200000000.0 && $cf['saldo_akhir_kas'] === 200000000.0, 'Cash Flow closing_cash == saldo_akhir_kas == 200M');

// 2. Complete 16-category Accurate Report Catalog completeness & switch-case coverage
$defs = Md_acc_reports_catalog::getCatalogDefinitions();
$expectedCats = [
    'keuangan', 'pusat_laba', 'buku_besar', 'kas_bank', 'piutang', 'penjualan',
    'tenaga_penjual', 'utang', 'pembelian', 'persediaan', 'gudang',
    'pekerjaan', 'manufaktur', 'aset_tetap', 'pajak',
];
$catCounts = array_fill_keys($expectedCats, 0);
$genericIds = [];
$specialIds = [];

foreach ($defs as $d) {
    assert_true(!empty($d['id']) && !empty($d['cat']) && !empty($d['title']), 'Catalog item has id, cat, title');
    assert_true(isset($catCounts[$d['cat']]), "Unknown catalog category: {$d['cat']}");
    $catCounts[$d['cat']]++;
    if (($d['mode'] ?? 'generic') === 'generic') {
        $genericIds[$d['id']] = true;
    } else {
        $specialIds[$d['id']] = true;
    }
}

foreach ($catCounts as $cat => $cnt) {
    assert_true($cnt >= 3, "Category '{$cat}' has at least 3 reports (got {$cnt})");
}
assert_true(count($defs) >= 110, 'Total catalog reports >= 110 (got ' . count($defs) . ')');

$catalogSrc = file_get_contents(__DIR__ . '/../application/models/Md_acc_reports_catalog.php');
preg_match_all("/case\s+'([a-z0-9_]+)'\s*:/", $catalogSrc, $mCases);
$handledCases = array_flip($mCases[1] ?? []);

$missingCases = [];
foreach (array_keys($genericIds) as $gid) {
    if (!isset($handledCases[$gid])) {
        $missingCases[] = $gid;
    }
}
assert_true(empty($missingCases), 'All generic report IDs handled in runReport(): missing [' . implode(', ', $missingCases) . ']');

// Check special reports handled in _accurate_laporan_catalog.php
$viewCatalogSrc = file_get_contents(__DIR__ . '/../application/views/pages/acc_core/_accurate_laporan_catalog.php');
foreach (array_keys($specialIds) as $sid) {
    assert_true(strpos($viewCatalogSrc, $sid) !== false, "Special report '{$sid}' referenced in _accurate_laporan_catalog.php");
}

// 3. Verify all acc_* routes in application/config/routes.php map to real controllers
$routesSrc = file_get_contents(__DIR__ . '/../application/config/routes.php');
preg_match_all("/\\\$route\['(acc_[a-z0-9_]+)'\]\s*=\s*'([A-Za-z0-9_]+)\//", $routesSrc, $mRoutes, PREG_SET_ORDER);
assert_true(count($mRoutes) >= 35, 'At least 35 acc_* controller routes registered (got ' . count($mRoutes) . ')');

$controllersDir = __DIR__ . '/../application/controllers/';
foreach ($mRoutes as $mr) {
    $routeKey = $mr[1];
    $ctrlName = $mr[2];
    $ctrlFile = $controllersDir . $ctrlName . '.php';
    assert_true(is_file($ctrlFile), "Route '{$routeKey}' controller file exists: {$ctrlName}.php");
    $ctrlSrc = file_get_contents($ctrlFile);
    assert_true(preg_match('/class\s+' . preg_quote($ctrlName, '/') . '\s+extends\s+CI_Controller/i', $ctrlSrc) === 1, "Class {$ctrlName} extends CI_Controller");
}

// 4. Verify all acc_* links in includes_aside_accounting.php exist as controllers
$asideSrc = file_get_contents(__DIR__ . '/../application/views/includes_aside_accounting.php');
preg_match_all("/base_url\('(acc_[a-z0-9_]+)/", $asideSrc, $mAside);
$asideTargets = array_unique($mAside[1] ?? []);
assert_true(count($asideTargets) >= 35, 'Sidebar links at least 35 distinct acc_* controllers (got ' . count($asideTargets) . ')');

foreach ($asideTargets as $slug) {
    $uc = ucfirst($slug);
    $found = is_file($controllersDir . $uc . '.php') || is_file($controllersDir . $slug . '.php')
        || strpos($routesSrc, "'{$slug}'") !== false;
    assert_true($found, "Sidebar target '{$slug}' maps to an existing controller or route");
}

// 5. Verify Accounting_engine supports id_departemen/id_proyek and has no double-reversal bug
$engSrc = file_get_contents(__DIR__ . '/../application/libraries/Accounting_engine.php');
assert_true(strpos($engSrc, 'id_departemen') !== false && strpos($engSrc, 'id_proyek') !== false, 'Accounting_engine supports id_departemen and id_proyek');
assert_true(preg_match('/function\s+voidJournal\b(.*?)public\s+function/s', $engSrc, $mVoid) === 1, 'voidJournal() found in Accounting_engine');
assert_true(strpos($mVoid[1], 'reversed_by_id') !== false, 'voidJournal() guards against double reversal using reversed_by_id');
assert_true(strpos($mVoid[1], "'status'         => 'VOID'") === false && strpos($mVoid[1], "'status' => 'VOID'") === false, 'voidJournal() keeps original journal POSTED so original + reversal = 0');

echo "ALL ACCURATE PARITY TESTS PASSED!\n";
echo " - Catalog Categories : " . count($expectedCats) . " (+ Memorize = 16)\n";
echo " - Total Reports      : " . count($defs) . " (" . count($specialIds) . " special + " . count($genericIds) . " generic)\n";
echo " - Registered Routes  : " . count($mRoutes) . " acc_* controllers\n";
echo " - Sidebar Links      : " . count($asideTargets) . " distinct accounting controllers\n";
