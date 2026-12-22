<?php
/**
 * Phase 0 CFO Financial Integrity & Regression Test Suite — Visi Accounting
 * Tests pure math, parser, tax, balance sheet, engine validation, and static regression guards.
 */
define('BASEPATH', __DIR__ . '/../system/');
if (!class_exists('CI_Model')) {
    class CI_Model { public function __construct() {} }
}
if (!class_exists('CI_Controller')) {
    class CI_Controller { public function __construct() {} }
}

require_once __DIR__ . '/../application/libraries/Accounting_engine.php';
require_once __DIR__ . '/../application/libraries/Inventory_valuation.php';
require_once __DIR__ . '/../application/models/Md_acc_sales.php';
require_once __DIR__ . '/../application/models/Md_acc_reports.php';
require_once __DIR__ . '/../application/controllers/Acc_kas_bank.php';

function assert_eq($actual, $expected, $msg)
{
    if (is_float($expected) || is_float($actual)) {
        if (abs((float) $actual - (float) $expected) > 0.01) {
            fwrite(STDERR, "FAIL: {$msg} (expected {$expected}, got {$actual})\n");
            exit(1);
        }
        return;
    }
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL: {$msg} (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")\n");
        exit(1);
    }
}

function assert_true($cond, $msg)
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

/* =========================================================================
   1. MOVING AVERAGE COSTING — GL == SUBLEDGER PROOF (ZERO NEGATIVE INVENTORY)
   ========================================================================= */
$layers = [
    ['id' => 1, 'qty_sisa' => 10, 'total_unit_cost_idr' => 100.0],
    ['id' => 2, 'qty_sisa' => 10, 'total_unit_cost_idr' => 200.0],
];
// Sell 10 @ blended avg 150 -> HPP = 1500, remaining Layer 2 (10 units) reweighted to 150 -> val 1500
$out1 = Inventory_valuation::consumeMovingAverageLayers($layers, 10);
assert_eq($out1['total_cost'], 1500.0, 'Avg Sell #1 HPP == 1500');
assert_eq($out1['after_val'], 1500.0, 'Avg Sell #1 remaining value == 1500');
assert_eq(count($out1['reweighted']), 1, 'Avg Sell #1 reweights remaining active layer');
assert_eq($out1['reweighted'][0]['new_unit_cost_idr'], 150.0, 'Layer 2 reweighted to 150/unit');

// Buy 10 @ 300 -> Layer 2 (10 @ 150 = 1500) + Layer 3 (10 @ 300 = 3000) => 20 qty, 4500 val, avg 225
$layers2 = [
    ['id' => 2, 'qty_sisa' => 10, 'total_unit_cost_idr' => $out1['reweighted'][0]['new_unit_cost_idr']],
    ['id' => 3, 'qty_sisa' => 10, 'total_unit_cost_idr' => 300.0],
];
$out2 = Inventory_valuation::consumeMovingAverageLayers($layers2, 10);
assert_eq($out2['total_cost'], 2250.0, 'Avg Sell #2 HPP == 2250');
assert_eq($out2['reweighted'][0]['new_unit_cost_idr'], 225.0, 'Layer 3 reweighted to 225/unit');

// Sell remaining 10 -> exact remaining value 2250 -> Total HPP = 6000 == Total Purchases 6000!
$layers3 = [
    ['id' => 3, 'qty_sisa' => 10, 'total_unit_cost_idr' => $out2['reweighted'][0]['new_unit_cost_idr']],
];
$out3 = Inventory_valuation::consumeMovingAverageLayers($layers3, 10);
assert_eq($out3['total_cost'], 2250.0, 'Avg Sell #3 HPP == 2250');
assert_eq($out3['after_val'], 0.0, 'Avg Sell #3 ending value == 0.00');
assert_eq($out1['total_cost'] + $out2['total_cost'] + $out3['total_cost'], 6000.0, 'Total HPP === Total Purchases (6000)');

// Rounding residue absorption check: 3 @ 100 + 1 @ 101 = 401 -> Sell 2 -> Sell 2 => Total HPP == 401.00
$rLayers = [
    ['id' => 10, 'qty_sisa' => 3, 'total_unit_cost_idr' => 100.0],
    ['id' => 11, 'qty_sisa' => 1, 'total_unit_cost_idr' => 101.0],
];
$rOut1 = Inventory_valuation::consumeMovingAverageLayers($rLayers, 2);
$rLayersNext = [];
foreach ($rOut1['reweighted'] as $rw) {
    $rLayersNext[] = ['id' => $rw['id_layer'], 'qty_sisa' => $rw['qty_remaining'], 'total_unit_cost_idr' => $rw['new_unit_cost_idr']];
}
$rOut2 = Inventory_valuation::consumeMovingAverageLayers($rLayersNext, 2);
assert_eq($rOut1['total_cost'] + $rOut2['total_cost'], 401.0, 'Rounding residue fully absorbed on final clearance (401.00)');

/* =========================================================================
   2. FAKTUR_DIMUKA -> REGULER NO DOUBLE-PPN + NON_PPN RETURN ZERO VAT
   ========================================================================= */
// 100% DP (100M DPP already taxed on FAKTUR_DIMUKA) -> Final invoice has 0 taxable DPP, 0 PPN, 0 piutang
$inv100 = Md_acc_sales::calculateInvoiceTax(100000000, 0, 0, '04', 12.0, true, 11, 12, 'PPN_EXCLUDE', 100000000);
assert_eq($inv100['dpp'], 0.0, '100% DP final invoice taxable DPP == 0');
assert_eq($inv100['ppn'], 0.0, '100% DP final invoice PPN == 0 (no double-PPN)');
assert_eq($inv100['piutang_tagih'], 0.0, '100% DP final invoice piutang_tagih == 0');

// 30% DP (30M DPP on 100M sale, PMK 131/2024 12% x 11/12 = 11% eff) -> Final DPP 70M, PPN 7.7M, Piutang 77.7M
$inv30 = Md_acc_sales::calculateInvoiceTax(100000000, 0, 0, '04', 12.0, true, 11, 12, 'PPN_EXCLUDE', 30000000);
assert_eq($inv30['dpp'], 70000000.0, '30% DP final invoice taxable DPP == 70M');
assert_eq($inv30['ppn'], 7700000.0, '30% DP final invoice PPN == 7.7M (total 3.3M + 7.7M = 11M)');
assert_eq($inv30['piutang_tagih'], 77700000.0, '30% DP final invoice piutang_tagih == 77.7M');
// Verify journal balance: Dr AR (77.7M) + Dr UM (30M) == Cr Sales (100M) + Cr PPN (7.7M)
assert_eq($inv30['piutang_tagih'] + $inv30['dp_potong'], 100000000.0 + $inv30['ppn'], '30% DP PPN_EXCLUDE journal strictly balanced');

// PPN_INCLUDE with 30% DP (111M gross inclusive -> 100M gross DPP -> minus 30M DP = 70M taxable DPP, 7.7M PPN)
$invInc30 = Md_acc_sales::calculateInvoiceTax(111000000, 0, 0, '04', 12.0, true, 11, 12, 'PPN_INCLUDE', 30000000);
assert_eq($invInc30['dpp'], 70000000.0, 'PPN_INCLUDE 30% DP taxable DPP == 70M');
assert_eq($invInc30['ppn'], 7700000.0, 'PPN_INCLUDE 30% DP PPN == 7.7M');
assert_eq($invInc30['piutang_tagih'], 77700000.0, 'PPN_INCLUDE 30% DP piutang == 77.7M');
assert_eq($invInc30['piutang_tagih'] + $invInc30['dp_potong'], ($invInc30['dpp'] + $invInc30['dp_potong']) + $invInc30['ppn'], 'PPN_INCLUDE 30% DP journal strictly balanced');

// NON_PPN sales return regression (kode_trx = '00', mode_pajak = 'NON_PPN') -> MUST produce 0 PPN
$retNonPpn = Md_acc_sales::calculateInvoiceTax(50000000, 0, 0, '00', 12.0, true, 11, 12, 'NON_PPN');
assert_eq($retNonPpn['ppn'], 0.0, 'NON_PPN return produces Rp 0 PPN');

/* =========================================================================
   3. SMARTLINK BANK CSV MONEY PARSER (ENGLISH + INDONESIAN FORMATS)
   ========================================================================= */
assert_eq(Acc_kas_bank::parseBankAmount('15,000,000.00'), 15000000.0, 'KlikBCA English comma-thousand + dot decimal');
assert_eq(Acc_kas_bank::parseBankAmount('15,000,000'), 15000000.0, 'Comma-thousand no decimal');
assert_eq(Acc_kas_bank::parseBankAmount('15.000.000,00'), 15000000.0, 'Indonesian dot-thousand + comma decimal');
assert_eq(Acc_kas_bank::parseBankAmount('15.000.000'), 15000000.0, 'Indonesian dot-thousand no decimal');
assert_eq(Acc_kas_bank::parseBankAmount('Rp 1.250.500,75'), 1250500.75, 'Indonesian Rp prefix + decimals');
assert_eq(Acc_kas_bank::parseBankAmount('(2,500,000.50)'), -2500000.5, 'Accounting negative parenthesis');
assert_eq(Acc_kas_bank::parseBankAmount('-1,500'), -1500.0, 'Negative single comma thousand');
assert_eq(Acc_kas_bank::parseBankAmount('125,50'), 125.5, 'Single comma decimal');
assert_eq(Acc_kas_bank::parseBankAmount('125.50'), 125.5, 'Single dot decimal');

/* =========================================================================
   4. BALANCE SHEET PRIOR-YEAR UNCLOSED PROFIT SEPARATION
   ========================================================================= */
$bsSplit = Md_acc_reports::buildBalanceSheet([
    ['id' => 11, 'kode_akun' => '1-1101', 'nama_akun' => 'Bank BCA', 'tipe_akun' => 'KAS_BANK', 'debit_idr' => 500000000, 'kredit_idr' => 0],
    ['id' => 21, 'kode_akun' => '2-1101', 'nama_akun' => 'Hutang Usaha', 'tipe_akun' => 'HUTANG_USAHA', 'debit_idr' => 0, 'kredit_idr' => 150000000],
    ['id' => 31, 'kode_akun' => '3-1001', 'nama_akun' => 'Modal Disetor', 'tipe_akun' => 'EKUITAS', 'debit_idr' => 0, 'kredit_idr' => 200000000],
], 100000000.0, 50000000.0);
assert_true($bsSplit['is_balanced'] === true, 'Split BS is strictly balanced');
assert_eq($bsSplit['total_ekuitas'], 350000000.0, 'Split BS total ekuitas == 350M (200M + 50M prior + 100M YTD)');
$eqCodes = array_column($bsSplit['sections']['ekuitas'], 'kode_akun');
assert_true(in_array('3-9998', $eqCodes, true), 'Prior-Year Unclosed Retained Earnings (3-9998) shown separately');
assert_true(in_array('3-9999', $eqCodes, true), 'Current-Year Net Profit (3-9999) shown separately');

/* =========================================================================
   5. ACCOUNTING ENGINE FX IDR-ONLY REVALUATION (debit_orig == 0 PRESERVED)
   ========================================================================= */
$eng = new Accounting_engine();
$coaMap = [
    10 => (object) ['id' => 10, 'kode_akun' => '1-1105', 'nama_akun' => 'Bank USD', 'is_active' => 1, 'is_header' => 0],
    73 => (object) ['id' => 73, 'kode_akun' => '7-1003', 'nama_akun' => 'Laba Kurs Unrealized', 'is_active' => 1, 'is_header' => 0],
];
$valFx = $eng->validateLines([
    ['id_coa' => 10, 'debit_idr' => 5000000, 'kredit_idr' => 0, 'currency_code' => 'USD', 'kurs' => 16000, 'debit_orig' => 0.0, 'kredit_orig' => 0.0],
    ['id_coa' => 73, 'debit_idr' => 0, 'kredit_idr' => 5000000],
], $coaMap);
assert_true($valFx['ok'] === true, 'FX IDR-only revaluation line validates cleanly');
assert_eq($valFx['normalized'][0]['debit_orig'], 0.0, 'FX Bank COA debit_orig remains 0.00 (never inflated by IDR adjustment)');
assert_eq($valFx['normalized'][0]['debit_idr'], 5000000.0, 'FX Bank COA debit_idr == 5M');

/* =========================================================================
   6. STATIC REGRESSION GUARDS FOR CRITICAL PHASE 0 BUGS
   ========================================================================= */
$expSrc = file_get_contents(__DIR__ . '/../application/models/Md_acc_expense.php');
assert_true(strpos($expSrc, 'voidJournal((int) $row->id_jurnal, $reason, $userId') === false, 'Md_acc_expense voidJournal no longer passes $userId as $tglReversal');

$cmpSrc = file_get_contents(__DIR__ . '/../application/models/Md_acc_company.php');
assert_true(strpos($cmpSrc, ', (int) $userId, false);') === false, 'Md_acc_company settleGiro no longer passes $userId as $tglReversal');

$purSrc = file_get_contents(__DIR__ . '/../application/models/Md_acc_purchase.php');
assert_true(strpos($purSrc, "or_like('kode_akun', '1-15', 'after')") === false, 'Md_acc_purchase no longer matches 1-1501 PPN Masukan as Uang Muka Pembelian');

$catSrc = file_get_contents(__DIR__ . '/../application/models/Md_acc_reports_catalog.php');
foreach ([
    't.total_idr, t.status',
    'i.terbayar_dec',
    'p.no_bukti, p.tgl_bayar',
    'r.dpp_idr, r.ppn_idr',
    'grand_total_idr, terbayar_idr',
    "where('tgl_bayar >='",
    "where('tgl_dokumen >='",
    'a.total_nilai_idr, a.status',
    "where('jenis', \$isKel",
    'dapat_dikreditkan',
    "order_by('tgl_transaksi', 'DESC')->get('acc_pph_transaksi')",
    "saldo_normal='DEBIT'",
] as $badPattern) {
    assert_true(strpos($catSrc, $badPattern) === false, "Md_acc_reports_catalog cleaned of broken SQL pattern: {$badPattern}");
}
assert_true(strpos($catSrc, "->from('acc_pph_transaksi')") !== false && strpos($catSrc, "->where('tgl_potong >='") !== false, 'daftar_pph_potput queries acc_pph_transaksi using tgl_potong');

$invCtrlSrc = file_get_contents(__DIR__ . '/../application/controllers/Invoice.php');
assert_true(substr_count($invCtrlSrc, "status_posting === 'POSTED'") >= 4, 'Invoice.php guards POSTED status on header update, header delete, detail update, and detail delete');

$jnlCtrlSrc = file_get_contents(__DIR__ . '/../application/controllers/Acc_jurnal.php');
assert_true(strpos($jnlCtrlSrc, 'voidJournal((int) $id, $reason, $tglReversal, true, false)') !== false, 'Acc_jurnal::ajax_void blocks direct void of auto-posted subledger journals');

echo "ALL PHASE 0 CFO INTEGRITY TESTS PASSED!\n";
