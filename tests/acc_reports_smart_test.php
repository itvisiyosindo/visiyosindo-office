<?php
// Self-check for Md_acc_reports pure builders (Drill-down id_coa, Comparative YoY/MoM, Financial Ratios)
define('BASEPATH', __DIR__ . '/../system/');
if (!class_exists('CI_Model')) {
    class CI_Model { public function __construct() {} }
}
require_once __DIR__ . '/../application/models/Md_acc_reports.php';

function ok($cond, $msg) {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

// 1. Drill-down id_coa preserved in Income Statement & Balance Sheet
$lrCurr = Md_acc_reports::buildIncomeStatement([
    ['id' => 41, 'kode_akun' => '4-1001', 'nama_akun' => 'Penjualan Alkes', 'tipe_akun' => 'PENDAPATAN', 'debit_idr' => 0, 'kredit_idr' => 500000000],
    ['id' => 51, 'kode_akun' => '5-1001', 'nama_akun' => 'HPP Alkes', 'tipe_akun' => 'HPP', 'debit_idr' => 300000000, 'kredit_idr' => 0],
    ['id' => 61, 'kode_akun' => '6-1001', 'nama_akun' => 'Beban Gaji', 'tipe_akun' => 'BEBAN', 'debit_idr' => 100000000, 'kredit_idr' => 0],
]);
ok($lrCurr['sections']['pendapatan'][0]['id_coa'] === 41, 'Pendapatan row preserves id_coa');
ok($lrCurr['laba_kotor'] === 200000000.0, 'Laba kotor 200M');
ok($lrCurr['laba_bersih'] === 100000000.0, 'Laba bersih 100M');

$lrPrev = Md_acc_reports::buildIncomeStatement([
    ['id' => 41, 'kode_akun' => '4-1001', 'nama_akun' => 'Penjualan Alkes', 'tipe_akun' => 'PENDAPATAN', 'debit_idr' => 0, 'kredit_idr' => 400000000],
    ['id' => 42, 'kode_akun' => '4-1002', 'nama_akun' => 'Penjualan Jasa', 'tipe_akun' => 'PENDAPATAN', 'debit_idr' => 0, 'kredit_idr' => 50000000],
    ['id' => 51, 'kode_akun' => '5-1001', 'nama_akun' => 'HPP Alkes', 'tipe_akun' => 'HPP', 'debit_idr' => 270000000, 'kredit_idr' => 0],
    ['id' => 61, 'kode_akun' => '6-1001', 'nama_akun' => 'Beban Gaji', 'tipe_akun' => 'BEBAN', 'debit_idr' => 100000000, 'kredit_idr' => 0],
]);

// 2. Comparative report merging & variance math
$cmp = Md_acc_reports::buildComparativeReport(
    $lrCurr,
    $lrPrev,
    ['pendapatan', 'hpp', 'beban_operasional'],
    ['total_pendapatan', 'laba_kotor', 'laba_bersih']
);
ok($cmp['is_comparative'] === true, 'Comparative flag set');
ok(count($cmp['sections']['pendapatan']) === 2, 'Merges accounts across periods (including prev-only 4-1002)');
ok($cmp['sections']['pendapatan'][0]['selisih'] === 100000000.0, '4-1001 selisih +100M');
ok($cmp['sections']['pendapatan'][0]['pct'] === 25.0, '4-1001 growth +25%');
ok($cmp['sections']['pendapatan'][1]['nilai'] === 0.0 && $cmp['sections']['pendapatan'][1]['nilai_prev'] === 50000000.0, '4-1002 prev-only preserved');
ok($cmp['summary']['laba_bersih']['selisih'] === 20000000.0, 'Net profit delta +20M');
ok($cmp['summary']['laba_bersih']['pct'] === 25.0, 'Net profit growth +25%');

// 3. Balance sheet + Financial Ratios
$bs = Md_acc_reports::buildBalanceSheet([
    ['id' => 11, 'kode_akun' => '1-1001', 'nama_akun' => 'Kas BCA', 'tipe_akun' => 'KAS_BANK', 'debit_idr' => 200000000, 'kredit_idr' => 0],
    ['id' => 12, 'kode_akun' => '1-1201', 'nama_akun' => 'Piutang Usaha', 'tipe_akun' => 'PIUTANG_USAHA', 'debit_idr' => 100000000, 'kredit_idr' => 0],
    ['id' => 13, 'kode_akun' => '1-1301', 'nama_akun' => 'Persediaan', 'tipe_akun' => 'PERSEDIAAN', 'debit_idr' => 100000000, 'kredit_idr' => 0],
    ['id' => 21, 'kode_akun' => '2-1001', 'nama_akun' => 'Hutang Usaha', 'tipe_akun' => 'HUTANG_USAHA', 'debit_idr' => 0, 'kredit_idr' => 150000000],
    ['id' => 31, 'kode_akun' => '3-1001', 'nama_akun' => 'Modal Disetor', 'tipe_akun' => 'EKUITAS', 'debit_idr' => 0, 'kredit_idr' => 150000000],
], 100000000.0);
ok($bs['is_balanced'] === true, 'Balance sheet balanced');
ok($bs['sections']['aset_lancar'][0]['id_coa'] === 11, 'BS row preserves id_coa');

$ratios = Md_acc_reports::buildFinancialRatios($lrCurr, $bs, [
    'kas_bank'    => 200000000,
    'piutang'     => 100000000,
    'persediaan'  => 100000000,
    'hutang'      => 150000000,
    'period_days' => 180,
]);
$byKey = [];
foreach ($ratios['ratios'] as $r) { $byKey[$r['key']] = $r; }
ok($byKey['current_ratio']['nilai'] === 2.67 && $byKey['current_ratio']['status'] === 'SEHAT', 'Current ratio 2.67x SEHAT');
ok($byKey['quick_ratio']['nilai'] === 2.0 && $byKey['quick_ratio']['status'] === 'SEHAT', 'Quick ratio 2.0x SEHAT');
ok($byKey['gross_margin']['nilai'] === 40.0, 'Gross margin 40%');
ok($byKey['net_margin']['nilai'] === 20.0, 'Net margin 20%');
ok($byKey['der']['nilai'] === 0.6 && $byKey['der']['status'] === 'SEHAT', 'DER 0.6x SEHAT');
ok($byKey['dso']['nilai'] === 36.0 && $byKey['dso']['status'] === 'SEHAT', 'DSO 36 hari SEHAT');
ok($ratios['grade'] === 'A' && $ratios['health_score'] >= 85, 'Health score Grade A');

// 4. Zero-denominator edge case (empty company)
$emptyRatios = Md_acc_reports::buildFinancialRatios([], []);
ok($emptyRatios['evaluated'] === 0 && $emptyRatios['grade'] === '-', 'Empty data handled safely with NA');

// 5. Real Omset, Real PPN & Cost Fiskal (Diakui PPN vs Diakui Pajak vs Tidak Diakui Pajak)
$realRep = Md_acc_reports::buildRealOmsetPpnCostReport(
    ['omset_ppn_idr' => 400000000, 'omset_non_ppn_idr' => 100000000, 'ppn_keluaran_idr' => 44000000, 'cnt_inv_ppn' => 12, 'cnt_inv_non_ppn' => 3],
    ['beli_ppn_idr' => 250000000, 'beli_non_ppn_idr' => 50000000, 'ppn_masukan_idr' => 27500000, 'cnt_beli_ppn' => 8, 'cnt_beli_non_ppn' => 2],
    [
        ['id' => 51, 'kode_akun' => '5-1001', 'nama_akun' => 'HPP Alkes', 'tipe_akun' => 'HPP', 'klasifikasi_pajak' => 'DIAKUI_PPN', 'debit_idr' => 250000000, 'kredit_idr' => 0],
        ['id' => 61, 'kode_akun' => '6-1001', 'nama_akun' => 'Beban Gaji', 'tipe_akun' => 'BEBAN', 'klasifikasi_pajak' => 'DIAKUI_PAJAK', 'debit_idr' => 100000000, 'kredit_idr' => 0],
        ['id' => 69, 'kode_akun' => '6-1009', 'nama_akun' => 'Beban Entertainment Non-Nominatif', 'tipe_akun' => 'BEBAN', 'klasifikasi_pajak' => 'TIDAK_DIAKUI_PAJAK', 'debit_idr' => 30000000, 'kredit_idr' => 0],
    ],
    500000000.0
);
ok($realRep['omset']['real_omset_idr'] === 500000000.0, 'Real omset total 500M');
ok($realRep['ppn']['ppn_net_idr'] === 16500000.0 && $realRep['ppn']['status_ppn'] === 'KURANG_BAYAR', 'PPN Net 16.5M Kurang Bayar');
ok($realRep['cost']['diakui_ppn_idr'] === 250000000.0, 'Cost diakui PPN 250M');
ok($realRep['cost']['diakui_pajak_idr'] === 100000000.0, 'Cost diakui pajak non-PPN 100M');
ok($realRep['cost']['tidak_diakui_pajak_idr'] === 30000000.0, 'Cost tidak diakui pajak 30M');
ok($realRep['cost']['total_cost_fiskal_idr'] === 350000000.0, 'Total cost fiskal 350M');
ok($realRep['cost']['total_real_cost_idr'] === 380000000.0, 'Total real cost komersial 380M');
ok($realRep['rekonsiliasi']['laba_komersial_idr'] === 120000000.0, 'Laba komersial 120M');
ok($realRep['rekonsiliasi']['laba_fiskal_idr'] === 150000000.0, 'Laba fiskal 150M (120M + 30M koreksi positif)');

echo "ALL SMART REPORT TESTS PASSED (" . count($ratios['ratios']) . " ratios + Real Omset/PPN/Cost Fiskal verified)\n";
