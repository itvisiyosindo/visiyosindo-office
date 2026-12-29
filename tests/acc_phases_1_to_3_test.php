<?php
/**
 * Automated Verification Suite — Fase 1A, Fase 1B, Fase 2 & Fase 3
 * Pure math/logic checks + static regression guards across Visi Accounting.
 */
define('BASEPATH', __DIR__ . '/../system/');
if (!class_exists('CI_Model')) {
    class CI_Model { public function __construct() {} }
}
require_once __DIR__ . '/../application/libraries/Coretax_xml_generator.php';
require_once __DIR__ . '/../application/helpers/salary_helper.php';
require_once __DIR__ . '/../application/models/Md_acc_company.php';
require_once __DIR__ . '/../application/models/Md_acc_reports.php';
require_once __DIR__ . '/../application/models/Md_acc_inv_ext.php';
require_once __DIR__ . '/../application/models/Md_acc_sales.php';
require_once __DIR__ . '/../application/models/Md_acc_sales_cycle.php';
require_once __DIR__ . '/../application/models/Md_acc_purchase_cycle.php';

function assert_eq($actual, $expected, $msg)
{
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL: {$msg} (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")\n");
        exit(1);
    }
}

function assert_ok($cond, $msg)
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

/* =========================================================================
   FASE 1A: CORETAX PPN, e-BUPOT (BPU / BP21 / BPNR PPh 26) & DP VAT
   ========================================================================= */

$seller = ['npwp_16' => '0123456789012345', 'nitku_22' => '0123456789012345000000'];

// 1. Pre-export e-Bupot validation blocks missing/zero TIN and invalid PPh 26 country code
$valBadBpu = Coretax_xml_generator::validateBupotForCoretax($seller, [
    ['no_dokumen_ref' => 'BILL-01', 'nama_lawan' => 'PT Tanpa NPWP', 'npwp_lawan' => '0000000000000000', 'dpp_bruto_idr' => 1000000, 'kode_objek_pajak' => '24-104-01'],
], 'BPU');
assert_ok($valBadBpu['valid'] === false && count($valBadBpu['errors']) >= 1, 'BPU validation rejects all-zero TIN');

$valBadNr = Coretax_xml_generator::validateBupotForCoretax($seller, [
    ['no_dokumen_ref' => 'IMP-01', 'nama_lawan' => 'Mindray Medical', 'country_code' => 'IDN', 'dpp_bruto_idr' => 50000000, 'kode_objek_pajak' => '27-100-04'],
], 'BPNR');
assert_ok($valBadNr['valid'] === false, 'BPNR (PPh 26) rejects IDN as foreign country code');

$valGoodNr = Coretax_xml_generator::validateBupotForCoretax($seller, [
    ['no_dokumen_ref' => 'IMP-02', 'nama_lawan' => 'Sysmex Corp', 'country_code' => 'JPN', 'dpp_bruto_idr' => 100000000, 'kode_objek_pajak' => '27-100-04'],
], 'BPNR');
assert_ok($valGoodNr['valid'] === true, 'BPNR (PPh 26) passes with valid ISO-3 foreign country code');

// 2. PPh 26 BPNR XML & PPh 21 StatusPTKP XML
$xmlNr = Coretax_xml_generator::buildBpNrBulkXml($seller, [[
    'masa_pajak' => 4, 'tahun_pajak' => 2026, 'npwp_lawan' => 'JP-998877', 'nama_lawan' => 'Sysmex Corp',
    'country_code' => 'JPN', 'dgt_number' => 'DGT-2026-001', 'kode_objek_pajak' => '27-100-04',
    'dpp_bruto_idr' => 100000000, 'tarif_persen' => 10, 'pph_idr' => 10000000, 'no_dokumen_ref' => 'INV-JP-1', 'tgl_potong' => '2026-04-15',
]]);
assert_ok(strpos($xmlNr, '<BpNrBulk') !== false && strpos($xmlNr, '<CountryCode>JPN</CountryCode>') !== false && strpos($xmlNr, '<DgtNumber>DGT-2026-001</DgtNumber>') !== false, 'BPNR XML includes CountryCode & DgtNumber');

$xmlBp21 = Coretax_xml_generator::buildBp21BulkXml($seller, [[
    'masa_pajak' => 4, 'tahun_pajak' => 2026, 'npwp_lawan' => '3171010101900001', 'nama_lawan' => 'Budi Santoso',
    'status_ptkp' => 'K/2', 'kode_objek_pajak' => '21-100-01', 'dpp_bruto_idr' => 20000000, 'tarif_persen' => 8, 'pph_idr' => 1600000, 'tgl_potong' => '2026-04-28',
]]);
assert_ok(strpos($xmlBp21, '<StatusPTKP>K/2</StatusPTKP>') !== false && strpos($xmlBp21, '<Facility>') !== false, 'BP21 XML includes StatusPTKP & Facility');

// 3. Replacement Tax Invoice XML includes ReplacedTaxInvoiceNumber
$xmlFp = Coretax_xml_generator::buildTaxInvoiceBulkXml($seller, [[
    'tgl_faktur' => '2026-04-10', 'kode_trx' => '04', 'opsi_faktur' => 'Replacement', 'no_fp_diganti' => '04002600000000123',
    'lawan_npwp' => '0987654321098765', 'lawan_nama' => 'RS Umum Daerah', 'dpp_idr' => 10000000, 'ppn_idr' => 1100000,
    'items' => [['name' => 'USG Probe', 'qty' => 1, 'price' => 10000000, 'total_discount' => 0, 'tax_base' => 10000000, 'other_tax_base' => 9166666.67, 'vat_rate' => 12, 'vat' => 1100000]],
]]);
assert_ok(strpos($xmlFp, '<TrxCode>04</TrxCode>') !== false && strpos($xmlFp, '<ReplacedTaxInvoiceNumber>04002600000000123</ReplacedTaxInvoiceNumber>') !== false, 'Replacement Faktur Pajak XML emits ReplacedTaxInvoiceNumber');

// 4. SPT Masa PPN with prior-month Lebih Bayar carry-forward
$spt = Coretax_xml_generator::calculateSptMasaPpn(
    [['kode_trx' => '04', 'dpp_idr' => 100000000, 'ppn_idr' => 11000000, 'status_coretax' => 'APPROVED']],
    [['dpp_idr' => 50000000, 'ppn_idr' => 5500000, 'is_dikreditkan' => 1, 'status_coretax' => 'APPROVED']],
    0, 0, 0, 0, 2000000.0
);
assert_eq($spt['kompensasi_masa_lalu'], 2000000.0, 'SPT PPN preserves kompensasi_masa_lalu');
assert_eq($spt['kurang_lebih_bayar'], 3500000.0, 'SPT PPN KB = 11M - 5.5M - 2M = 3.5M');
assert_eq($spt['status'], 'KURANG_BAYAR', 'SPT PPN status KURANG_BAYAR');

/* =========================================================================
   FASE 1B: PMK 168/2023 TER, BPJS EMPLOYER, RECON LOCK & 5 TIE-OUTS
   ========================================================================= */

// 5. PMK 168/2023 TER complete brackets (no Rp 0 bug for executives > Rp 15M!)
assert_eq(calculate_pph21_ter(5000000, 'A'), 0.0, 'TER A Rp 5M => 0%');
assert_eq(calculate_pph21_ter(10000000, 'A'), 200000.0, 'TER A Rp 10M => 2% = Rp 200k');
assert_eq(calculate_pph21_ter(20000000, 'A'), 1800000.0, 'TER A Rp 20M => 9% = Rp 1.8M (was Rp 0 before fix!)');
assert_eq(calculate_pph21_ter(50000000, 'B'), 9000000.0, 'TER B Rp 50M (49.5M-53.8M bracket) => 18% = Rp 9.0M');
assert_eq(calculate_pph21_ter(2000000000, 'C'), 680000000.0, 'TER C Rp 2B => 34% = Rp 680M');

// 6. Static guards for Employer BPJS, Bank Recon Lock, Historical Aging & 5 Subledger-vs-GL tie-outs
$closingSrc  = file_get_contents(__DIR__ . '/../application/models/Md_acc_closing.php');
$cashbankSrc = file_get_contents(__DIR__ . '/../application/models/Md_acc_cashbank.php');
$salesSrc    = file_get_contents(__DIR__ . '/../application/models/Md_acc_sales.php');
$purchSrc    = file_get_contents(__DIR__ . '/../application/models/Md_acc_purchase.php');
$reportsSrc  = file_get_contents(__DIR__ . '/../application/models/Md_acc_reports.php');

assert_ok(strpos($closingSrc, '6-1002') !== false && strpos($closingSrc, '2-1202') !== false, 'Payroll posting books Employer BPJS (6-1002 / 2-1202)');
assert_ok(strpos($closingSrc, 'getPreClosingHealthCheck') !== false, 'Year-End Closing gated by Pre-Closing Health Check');
assert_ok(strpos($cashbankSrc, 'function isJournalReconciled') !== false, 'Md_acc_cashbank exposes isJournalReconciled() lock');
assert_ok(strpos($salesSrc, 'isJournalReconciled') !== false && strpos($purchSrc, 'isJournalReconciled') !== false, 'voidArPayment & voidApPayment check bank reconciliation lock');
foreach (['SUBLEDGER_AR_GL', 'SUBLEDGER_AP_GL', 'SUBLEDGER_INV_GL', 'SUBLEDGER_FA_GL', 'SUBLEDGER_PPN_GL'] as $chkCode) {
    assert_ok(strpos($reportsSrc, $chkCode) !== false, "Pre-Closing Health Check includes {$chkCode}");
}

/* =========================================================================
   FASE 2: RBAC SoD, APPROVAL GATE, CREDIT LIMIT, CDAKB FEFO, KASBON & IMPREST
   ========================================================================= */

// 7. Approval Rule Engine pure evaluator
$rules = [
    ['id' => 1, 'nama_aturan' => 'Manager Approval', 'modul_dokumen' => 'KAS_KELUAR', 'min_nominal_idr' => 10000000, 'approver_nama' => 'Finance Manager', 'is_active' => 1],
    ['id' => 2, 'nama_aturan' => 'Direktur Approval', 'modul_dokumen' => 'KAS_KELUAR', 'min_nominal_idr' => 100000000, 'approver_nama' => 'Direktur Utama', 'is_active' => 1],
];
$evLow  = Md_acc_company::evaluateApprovalRule($rules, 'KAS_KELUAR', 5000000, false);
$evMid  = Md_acc_company::evaluateApprovalRule($rules, 'KAS_KELUAR', 25000000, false);
$evHigh = Md_acc_company::evaluateApprovalRule($rules, 'KAS_KELUAR', 150000000, false);
$evDone = Md_acc_company::evaluateApprovalRule($rules, 'KAS_KELUAR', 150000000, true);

assert_ok($evLow['ok'] === true && $evLow['requires_approval'] === false, 'Below threshold passes without approval');
assert_ok($evMid['ok'] === false && $evMid['rule']['nama_aturan'] === 'Manager Approval', '25M matches Manager Approval tier');
assert_ok($evHigh['ok'] === false && $evHigh['rule']['nama_aturan'] === 'Direktur Approval', '150M escalates to highest matching tier (Direktur)');
assert_ok($evDone['ok'] === true, 'Already APPROVED request passes approval gate');

// 8. Static guards for SoD, RBAC, Credit Limit, CDAKB Expired Block, Kasbon & Petty Cash Imprest
$sessSrc = file_get_contents(__DIR__ . '/../application/helpers/session_helper.php');
$compSrc = file_get_contents(__DIR__ . '/../application/models/Md_acc_company.php');
$invSrc  = file_get_contents(__DIR__ . '/../application/libraries/Inventory_valuation.php');
$advSrc  = file_get_contents(__DIR__ . '/../application/models/Md_acc_advance.php');

assert_ok(strpos($sessSrc, 'function getAccountingRole') !== false && strpos($sessSrc, 'function isAccountingReadOnly') !== false, 'RBAC helpers present in session_helper.php');
assert_ok(strpos($compSrc, 'Segregation of Duties') !== false, 'Self-approval blocked in decideApproval()');
assert_ok(strpos($salesSrc, 'limit_kredit') !== false, 'Credit limit enforced in postExistingInvoice()');
assert_ok(strpos($invSrc, 'CDAKB block') !== false && strpos($invSrc, 'no_seri') !== false, 'CDAKB expired block & serial number support in Inventory_valuation');
assert_ok(strpos($advSrc, 'function settleKasbon') !== false && strpos($advSrc, 'function voidAllocation') !== false, 'Kasbon LPJ & voidAllocation present in Md_acc_advance');
assert_ok(strpos($cashbankSrc, 'function getPettyCashImprestStatus') !== false && strpos($cashbankSrc, 'Petty Cash Imprest') !== false, 'Petty Cash Imprest ceiling & overdraft guard present');

/* =========================================================================
   FASE 3: PSAK 2 INDIRECT CASH FLOW, 30-60-90d FORECAST, RATIOS, BUDGET & UI
   ========================================================================= */

// 9. PSAK 2 Indirect Cash Flow strict tie-out (with Depreciation + Asset Disposal Gain + FX on Bank + Working Capital)
// Scenario:
// - Opening Cash = 100M
// - Normal revenue collected in cash 80M, credit sales +20M (ΔPiutang +20M), cash COGS 30M, Dep 5M
// - Sold fixed asset (Cost 50M, Akum 20M, BV 30M) for Cash 35M => Gain 5M
// - USD Bank FX Revaluation Gain +3M
// - Net Income = 80 + 20 - 30 - 5 + 5 + 3 = 73M
// - Expected Cash Change: Ops (+80 - 30 = +50M) + Inv (+35M) + FX (+3M) = +88M => Closing Cash = 188M
$icf = Md_acc_reports::buildIndirectCashFlow([
    'laba_bersih'             => 73000000,
    'depresiasi'              => 5000000,
    'rugi_laba_disposisi'     => -5000000, // Gain 5M
    'efek_kurs'               => 3000000,  // FX gain on bank
    'delta_piutang'           => 20000000,
    'delta_aset_tetap'        => -50000000,
    'delta_akum_disposisi_cr' => -20000000,
    'opening_cash'            => 100000000,
    'closing_cash'            => 188000000,
]);
assert_eq($icf['net_operasi'], 50000000.0, 'PSAK 2 Indirect Operating Cash Flow = 50M exact');
assert_eq($icf['net_investasi'], 35000000.0, 'PSAK 2 Indirect Investing Cash Flow = 35M exact disposal proceeds');
assert_eq($icf['efek_kurs'], 3000000.0, 'PSAK 2 FX Effect on Cash = 3M');
assert_ok($icf['is_reconciled'] === true && $icf['computed_closing'] === 188000000.0, 'PSAK 2 Indirect Cash Flow reconciles to Closing Cash 188M');
assert_eq($icf['kas_operasi'], 50000000.0, 'Indirect Cash Flow preserves Accurate alias keys');

// 10. 30-60-90 Day Liquidity Forecast & Deficit Warning
$fc = Md_acc_reports::buildCashFlowForecast(50000000, [
    '0_30'  => ['ar_inflow' => 40000000, 'giro_masuk' => 10000000, 'ap_outflow' => 80000000, 'giro_keluar' => 0, 'recurring_outflow' => 30000000],
    '31_60' => ['ar_inflow' => 90000000, 'giro_masuk' => 0, 'ap_outflow' => 20000000, 'giro_keluar' => 0, 'recurring_outflow' => 30000000],
    '61_90' => ['ar_inflow' => 60000000, 'giro_masuk' => 0, 'ap_outflow' => 10000000, 'giro_keluar' => 0, 'recurring_outflow' => 30000000],
], '2026-04-01');
assert_eq($fc['buckets'][0]['ending_balance'], -10000000.0, 'Forecast 0-30d detects -10M liquidity deficit');
assert_ok($fc['buckets'][0]['is_deficit'] === true && $fc['has_liquidity_warning'] === true, 'Forecast flags has_liquidity_warning');
assert_eq($fc['ending_90d_balance'], 50000000.0, 'Forecast 90d ending balance recovers to 50M');

// 11. PSAK 1 Income Statement Tax Tier + DIO / CCC / ROE / Annualized ROA
$lrTax = Md_acc_reports::buildIncomeStatement([
    ['id' => 1, 'kode_akun' => '4-1001', 'nama_akun' => 'Penjualan', 'tipe_akun' => 'PENDAPATAN', 'debit_idr' => 0, 'kredit_idr' => 500000000],
    ['id' => 2, 'kode_akun' => '5-1001', 'nama_akun' => 'HPP', 'tipe_akun' => 'HPP', 'debit_idr' => 300000000, 'kredit_idr' => 0],
    ['id' => 3, 'kode_akun' => '6-1001', 'nama_akun' => 'Beban', 'tipe_akun' => 'BEBAN', 'debit_idr' => 100000000, 'kredit_idr' => 0],
    ['id' => 4, 'kode_akun' => '8-2001', 'nama_akun' => 'Beban PPh Badan', 'tipe_akun' => 'BEBAN_LAIN', 'debit_idr' => 22000000, 'kredit_idr' => 0],
]);
assert_eq($lrTax['laba_sebelum_pajak'], 100000000.0, 'PSAK 1 Laba Sebelum Pajak = 100M');
assert_eq($lrTax['total_beban_pajak'], 22000000.0, 'PSAK 1 Beban Pajak 8-2xxx = 22M');
assert_eq($lrTax['laba_bersih'], 78000000.0, 'PSAK 1 Laba Bersih Setelah Pajak = 78M');

$bs = Md_acc_reports::buildBalanceSheet([
    ['id' => 11, 'kode_akun' => '1-1001', 'nama_akun' => 'Kas', 'tipe_akun' => 'KAS_BANK', 'debit_idr' => 200000000, 'kredit_idr' => 0],
    ['id' => 12, 'kode_akun' => '1-1201', 'nama_akun' => 'AR', 'tipe_akun' => 'PIUTANG_USAHA', 'debit_idr' => 100000000, 'kredit_idr' => 0],
    ['id' => 13, 'kode_akun' => '1-1301', 'nama_akun' => 'Stok', 'tipe_akun' => 'PERSEDIAAN', 'debit_idr' => 100000000, 'kredit_idr' => 0],
    ['id' => 21, 'kode_akun' => '2-1001', 'nama_akun' => 'AP', 'tipe_akun' => 'HUTANG_USAHA', 'debit_idr' => 0, 'kredit_idr' => 150000000],
    ['id' => 31, 'kode_akun' => '3-1001', 'nama_akun' => 'Modal', 'tipe_akun' => 'EKUITAS', 'debit_idr' => 0, 'kredit_idr' => 172000000],
], 78000000.0);
$rat = Md_acc_reports::buildFinancialRatios($lrTax, $bs, [
    'kas_bank' => 200000000, 'piutang' => 100000000, 'persediaan' => 100000000, 'hutang' => 150000000, 'period_days' => 180,
]);
$rMap = [];
foreach ($rat['ratios'] as $it) { $rMap[$it['key']] = $it; }
assert_eq($rMap['dio']['nilai'], 60.0, 'DIO = (100M / 300M) * 180 = 60 hari');
assert_eq($rMap['ccc']['nilai'], 6.0, 'CCC = DSO(36) + DIO(60) - DPO(90) = 6 hari');
assert_ok($rMap['roe']['nilai'] > 60.0 && $rMap['roa']['nilai'] > 35.0, 'ROE & ROA properly annualized for 180-day period');

// 12. Dashboard widgets have zero fake/hardcoded bar widths or conic-gradient slices & sidebar deduplicated
$widgetSrc = file_get_contents(__DIR__ . '/../application/views/pages/acc_core/_accurate_dashboard_widgets.php');
$dashSrc   = file_get_contents(__DIR__ . '/../application/controllers/Dashboard_accounting.php');
$asideSrc  = file_get_contents(__DIR__ . '/../application/views/includes_aside_accounting.php');
assert_ok(strpos($widgetSrc, 'width:20%') === false && strpos($widgetSrc, 'width:55%') === false, 'Widget 9 PO bar no longer hardcoded 20%/25%/55%');
assert_ok(strpos($widgetSrc, '0% 40%, #f59e0b 40% 70%') === false, 'Widget 11 Beban donut no longer hardcoded 40%/30%/30%');
assert_ok(strpos($dashSrc, 'tgl_po') !== false && strpos($dashSrc, 'tgl_dokumen') === false, 'Dashboard_accounting uses real acc_pesanan_beli.tgl_po column');
assert_ok(strpos($reportsSrc, 'jyc.id IS NULL') !== false, 'Md_acc_reports uses LEFT JOIN jyc instead of subquery inside SUM(CASE)');
assert_ok(substr_count($asideSrc, "base_url('acc_pemasok')") === 1, 'Sidebar acc_pemasok deduplicated');
assert_ok(substr_count($asideSrc, "base_url('acc_sk_ketentuan')") === 1, 'Sidebar acc_sk_ketentuan deduplicated');
assert_ok(strpos($asideSrc, 'Arsip Dokumen &amp; Legacy') !== false, 'Sidebar groups legacy archive links cleanly');

// 13. Office Module Integrations (Priority 1: SPH CRO, Priority 2: Forecast, Priority 3: Kalkulator Pricelist)
assert_eq(Md_acc_sales_cycle::resolveKalkulatorJenis('SWASTA'), 1, 'SWASTA maps to Kalkulator jenis=1');
assert_eq(Md_acc_sales_cycle::resolveKalkulatorJenis('REGULER'), 1, 'REGULER maps to Kalkulator jenis=1');
assert_eq(Md_acc_sales_cycle::resolveKalkulatorJenis('PEMERINTAH'), 2, 'PEMERINTAH maps to Kalkulator jenis=2');
assert_eq(Md_acc_sales_cycle::resolveKalkulatorJenis('E-KATALOG'), 2, 'E-KATALOG maps to Kalkulator jenis=2');
assert_eq(Md_acc_sales_cycle::resolveKalkulatorJenis('DISTRIBUTOR'), 0, 'DISTRIBUTOR does not overwrite Kalkulator');

assert_eq(Md_acc_purchase_cycle::mapForecastStatusLabel('0', null), 'DRAFT', 'Forecast status 0 => DRAFT');
assert_eq(Md_acc_purchase_cycle::mapForecastStatusLabel('4', null), 'APPROVED_DIRECTOR', 'Forecast status 4 => APPROVED_DIRECTOR');
assert_eq(Md_acc_purchase_cycle::mapForecastStatusLabel('4', 'PO/SUP/001'), 'PROSES_PO', 'Forecast with kode_po_supplier => PROSES_PO');

$scSrc = file_get_contents(__DIR__ . '/../application/models/Md_acc_sales_cycle.php');
$pcSrc = file_get_contents(__DIR__ . '/../application/models/Md_acc_purchase_cycle.php');
assert_ok(strpos($scSrc, 'sph_penawaran') !== false && strpos($scSrc, 'SPH_CRO') !== false, 'Penawaran Penjualan integrates with SPH CRO (sph_penawaran)');
assert_ok(strpos($pcSrc, 'forecast_detail') !== false && strpos($pcSrc, "'FORECAST' AS sumber") !== false, 'Permintaan Pembelian integrates with Pengajuan Forecast');
assert_ok(strpos($scSrc, 'kalkulator_pricelist') !== false && strpos($scSrc, 'function syncFromKalkulatorPricelist') !== false, 'Daftar Harga Jual integrates bidirectionally with Kalkulator Pricelist');

// 14. Merged Customer Dropdown (`customer` + `pelanggan`) & Lazy Promotion
assert_eq(Md_acc_sales::normalizeCustomerName('RS. EMC Grha Kedoya '), 'rsemcgrhakedoya', 'normalizeCustomerName strips punctuation & spaces');
$mergedCust = Md_acc_sales::mergeCustomerSources(
    [
        (object) [
            'id_customer' => 10, 'nama_customer' => 'RS EMC GRHA KEDOYA', 'alamat_customer' => '',
            'alamat_pajak' => '', 'contact' => '', 'npwp_16' => '', 'nik' => '', 'nitku_22' => '',
            'kode_trx_pajak_default' => '04', 'termin_hari' => 45,
        ],
    ],
    [
        (object) [
            'id_pelanggan' => 201, 'identitas_pelanggan' => 'RS. EMC Grha Kedoya',
            'alamat' => 'Jl. Panjang No. 26', 'kota' => 'Jakarta Barat', 'provinsi' => 'DKI Jakarta',
            'npwp' => '01.234.567.8-901.000', 'alamat_pengiriman_dokumen' => 'Jl. Panjang Pajak',
            'kontak' => '08123456789', 'cpname' => 'Budi',
        ],
        (object) [
            'id_pelanggan' => 202, 'identitas_pelanggan' => 'RS EKA HOSPITAL BSD',
            'alamat' => '', 'kota' => 'Tangerang Selatan', 'provinsi' => 'Banten',
            'npwp' => '09.876.543.2-109.000', 'alamat_pengiriman_dokumen' => '',
            'kontak' => '02150155555', 'cpname' => '',
        ],
    ]
);
assert_eq(count($mergedCust), 2, 'mergeCustomerSources deduplicates matched customer & includes pelanggan-only RS');
assert_eq($mergedCust[0]->id_customer, 'PLG-202', 'Alphabetically first item is pelanggan-only RS EKA HOSPITAL BSD with PLG- prefix');
assert_eq($mergedCust[0]->alamat_customer, 'Tangerang Selatan, Banten', 'Pelanggan fallback alamat uses kota + provinsi');
assert_eq($mergedCust[0]->npwp_16, '09.876.543.2-109.000', 'Pelanggan NPWP flows into npwp_16');
assert_eq($mergedCust[1]->id_customer, 10, 'Matched customer preserves real numeric id_customer');
assert_eq($mergedCust[1]->id_pelanggan, 201, 'Matched customer links id_pelanggan');
assert_eq($mergedCust[1]->npwp_16, '01.234.567.8-901.000', 'Matched customer inherits empty npwp_16 from pelanggan');
assert_eq($mergedCust[1]->contact, 'Budi (08123456789)', 'Matched customer inherits empty contact from pelanggan');
assert_eq($mergedCust[1]->termin_hari, 45, 'Matched customer keeps its existing termin_hari');

$salesSrc  = file_get_contents(__DIR__ . '/../application/models/Md_acc_sales.php');
$vPenjSrc  = file_get_contents(__DIR__ . '/../application/views/pages/acc_core/v_penjualan.php');
assert_ok(strpos($salesSrc, 'function resolveCustomerId') !== false, 'Md_acc_sales defines lazy resolveCustomerId');
assert_ok(strpos($vPenjSrc, 'value="<?= htmlspecialchars((string) $c->id_customer) ?>"') !== false, 'v_penjualan preserves PLG- customer option values');

// 15. Syarat Pembayaran (Cash = Tgl Invoice, Net N = +N hari, Set Manual = tgl manual / "Set Manual")
assert_eq(Md_acc_sales::parseSyaratPembayaran('Cash'), ['is_manual' => false, 'days' => 0], 'Cash parses to 0 days');
assert_eq(Md_acc_sales::parseSyaratPembayaran('C.O.D'), ['is_manual' => false, 'days' => 0], 'C.O.D parses to 0 days');
assert_eq(Md_acc_sales::parseSyaratPembayaran('Net 30'), ['is_manual' => false, 'days' => 30], 'Net 30 parses to 30 days');
assert_eq(Md_acc_sales::parseSyaratPembayaran('Net 14'), ['is_manual' => false, 'days' => 14], 'Net 14 parses to 14 days');
assert_eq(Md_acc_sales::parseSyaratPembayaran('Set Manual'), ['is_manual' => true, 'days' => null], 'Set Manual parses to is_manual=true');

assert_eq(Md_acc_sales::resolveDueDate('2026-12-28', '', 'Cash'), '2026-12-28', 'Cash empty due date resolves to invoice date');
assert_eq(Md_acc_sales::resolveDueDate('2026-12-28', '', 'Net 30'), '2027-01-27', 'Net 30 empty due date resolves to +30 days');
assert_eq(Md_acc_sales::resolveDueDate('2026-12-28', '', 'Set Manual'), null, 'Set Manual empty due date stays null');
assert_eq(Md_acc_sales::resolveDueDate('2026-12-28', '2027-02-10', 'Set Manual'), '2027-02-10', 'Set Manual filled due date keeps manual date');

assert_eq(Md_acc_sales::formatPaymentTermsDisplay('Cash', '2026-12-28', '2026-12-28', 'id'), '28 Des 2026', 'Print Cash shows invoice date only');
assert_eq(Md_acc_sales::formatPaymentTermsDisplay('Net 30', '2027-01-27', '2026-12-28', 'id'), '27 Jan 2027', 'Print Net 30 shows +30d date only');
assert_eq(Md_acc_sales::formatPaymentTermsDisplay('Set Manual', null, '2026-12-28', 'id'), 'Set Manual', 'Print Set Manual without date shows Set Manual');
assert_eq(Md_acc_sales::formatPaymentTermsDisplay('Set Manual', '2027-02-10', '2026-12-28', 'id'), '10 Feb 2027', 'Print Set Manual with date shows manual date');
assert_eq(Md_acc_sales::formatPaymentTermsDisplay('Cash', '', '2026-12-28', 'en'), '28 Dec 2026', 'Print EN Cash fallback computes invoice date');

// 16. Auto-generate Kode Barang (`{timestamp}VYM`, selaras Inventory Office)
assert_eq(Md_acc_inv_ext::buildAutoKodeBarang(1735357763), '1735357763VYM', 'buildAutoKodeBarang follows Office {timestamp}VYM format');
$vBrgSrc = file_get_contents(__DIR__ . '/../application/views/pages/acc_core/v_barang_jasa.php');
assert_ok(strpos($vBrgSrc, 'placeholder="(Otomatis jika kosong)"') !== false, 'v_barang_jasa allows blank kode_barang for auto-generation');

// 17. Pembulatan Rupiah Penuh (Normal >= 0,5 naik) di Faktur Penjualan & Keseimbangan Jurnal GL
$r555 = Md_acc_sales::calculateInvoiceTax(555550, 0, 0, '04', 12.0, true, 11, 12, 'PPN_EXCLUDE', 0, 0);
assert_eq($r555['dpp'], 555550.0, 'IDR 555.550 DPP = 555.550');
assert_eq($r555['dpp_nilai_lain'], 509254.0, 'IDR 555.550 DPP Nilai Lain bulat = 509.254');
assert_eq($r555['ppn'], 61111.0, 'IDR 555.550 PPN 11% (61.110,50) dibulatkan normal -> 61.111');
assert_eq($r555['grand_total'], 616661.0, 'IDR 555.550 Grand Total (616.660,50) -> 616.661');
assert_eq($r555['piutang_tagih'], 616661.0, 'IDR 555.550 Piutang Tagih == Grand Total 616.661');
assert_eq($r555['piutang_tagih'], $r555['dpp'] + $r555['ppn'] + $r555['ongkir'], 'IDR PPN_EXCLUDE rounded journal strictly balanced');

$rInc = Md_acc_sales::calculateInvoiceTax(100000, 0, 0, '04', 12.0, true, 11, 12, 'PPN_INCLUDE', 0, 0);
assert_eq($rInc['dpp'], 90090.0, 'IDR 100.000 PPN_INCLUDE DPP = 90.090');
assert_eq($rInc['ppn'], 9910.0, 'IDR 100.000 PPN_INCLUDE PPN = 9.910');
assert_eq($rInc['grand_total'], 100000.0, 'IDR 100.000 PPN_INCLUDE Grand Total exact 100.000');
assert_eq($rInc['dpp'] + $rInc['ppn'], $rInc['grand_total'], 'IDR PPN_INCLUDE rounded journal strictly balanced');

$rUsd = Md_acc_sales::calculateInvoiceTax(555.55, 0, 0, '04', 12.0, true, 11, 12, 'PPN_EXCLUDE', 0, 2);
assert_eq($rUsd['ppn'], 61.11, 'Non-IDR (precision=2) preserves 2 decimal places');

// 18. Revisi Faktur POSTED (Audit-Safe) & Reuse Nomor Invoice VOID
$revOk = Md_acc_sales::canRevisePostedInvoice([
    'status_posting' => 'POSTED', 'total_terbayar_dec' => 0, 'total_retur_dec' => 0,
    'has_active_dp_alloc' => false, 'coretax_status' => 'DRAFT', 'has_child_final_invoice' => false,
]);
assert_ok($revOk['ok'] === true, 'Unpaid POSTED invoice with DRAFT coretax is revisable');

$revPaid = Md_acc_sales::canRevisePostedInvoice([
    'status_posting' => 'POSTED', 'total_terbayar_dec' => 100000, 'total_retur_dec' => 0,
]);
assert_ok($revPaid['ok'] === false, 'Paid POSTED invoice blocks direct revision');

$revCoretax = Md_acc_sales::canRevisePostedInvoice([
    'status_posting' => 'POSTED', 'total_terbayar_dec' => 0, 'total_retur_dec' => 0, 'coretax_status' => 'APPROVED',
]);
assert_ok($revCoretax['ok'] === false, 'Coretax APPROVED invoice blocks direct revision');

$revVoid = Md_acc_sales::canRevisePostedInvoice(['status_posting' => 'VOID']);
assert_ok($revVoid['ok'] === false, 'VOID invoice cannot be edited directly');

$salesSrcRev = file_get_contents(__DIR__ . '/../application/models/Md_acc_sales.php');
assert_ok(strpos($salesSrcRev, "where('status_posting !=', 'VOID')") !== false, 'saveInvoice allows reusing invoice number of VOIDED invoice');

echo "ALL FASE 1-3 + OFFICE INTEGRATION TESTS PASSED (18 suites verified)\n";
