<?php
/**
 * Automated CLI verification for Sistem Marketing Terintegrasi VYM (TSK/2026/12/291).
 * Verifies Spec D3, D4, E1-E5, H5/H7/H9/H10/H11, K5/K8, L4/L5/L9, and M7/M8 rules.
 * Run: php tests/marketing_system_test.php
 */

define('BASEPATH', __DIR__ . '/../system/');
require_once __DIR__ . '/../application/libraries/Marketing_kpi_engine.php';

$passed = 0;
$failed = 0;

function assertEq($actual, $expected, string $label): void
{
    global $passed, $failed;
    $ok = (is_float($expected) || is_float($actual))
        ? (abs((float)$actual - (float)$expected) < 0.01)
        : ($actual === $expected);

    if ($ok) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label} — expected " . json_encode($expected) . ", got " . json_encode($actual) . "\n";
    }
}

// -----------------------------------------------------------------------------
// 1. Gross & Weighted Pipeline (WARM + HOT aktif; COOL/HOLD/CLOSED excluded from Active; HOLD excluded from Lost)
// -----------------------------------------------------------------------------
$opps = [
    // WARM & HOT masuk Active Pipeline; COOL, HOLD, CLOSED-WON, CLOSED-LOST keluar dari Active Pipeline
    ['funnel_status' => 'HOT',         'opportunity_value' => 1350000000, 'closing_probability' => 60, 'expected_closing_month' => '2027-03'],
    ['funnel_status' => 'HOT',         'opportunity_value' =>  500000000, 'closing_probability' => 60, 'expected_closing_month' => '2027-04'],
    ['funnel_status' => 'WARM',        'opportunity_value' =>  400000000, 'closing_probability' => 30, 'expected_closing_month' => '2027-04'],
    ['funnel_status' => 'COOL',        'opportunity_value' =>  250000000, 'closing_probability' => 10, 'expected_closing_month' => '2027-05'],
    ['funnel_status' => 'HOLD',        'opportunity_value' =>  300000000, 'closing_probability' => 0,  'expected_closing_month' => '2027-05'],
    ['funnel_status' => 'CLOSED-WON',  'opportunity_value' => 1300000000, 'closing_probability' => 100, 'expected_closing_month' => '2027-03'],
    ['funnel_status' => 'CLOSED-LOST', 'opportunity_value' =>  500000000, 'lost_value' => 500000000, 'closing_probability' => 0, 'expected_closing_month' => '2027-03'],
];
$pipe = Marketing_kpi_engine::computePipelineMetrics($opps, '2027-03');
assertEq($pipe['active_count'], 3, 'Dynamic Pipeline WARM+HOT: Active pipeline count = 3 (2 HOT + 1 WARM; COOL/HOLD/CLOSED excluded)');
assertEq($pipe['gross_pipeline'], 2250000000.0, 'Dynamic Pipeline WARM+HOT: Gross Total Pipeline = Rp 2.250.000.000');
assertEq($pipe['weighted_pipeline'], 1230000000.0, 'Dynamic Pipeline WARM+HOT: Weighted Pipeline = Rp 1.230.000.000 (1.11M HOT + 120jt WARM)');
assertEq($pipe['gross_potential_closing'], 1350000000.0, 'Dynamic Pipeline: Maret Gross Potential = Rp 1.350.000.000 (CLOSED-WON/LOST excluded)');
assertEq($pipe['weighted_potential_closing'], 810000000.0, 'Dynamic Pipeline: Maret Weighted Potential = Rp 810.000.000');
assertEq($pipe['lost_value'], 500000000.0, 'Dynamic Pipeline: Lost Value = Rp 500.000.000 (HOLD excluded from Lost)');
assertEq($pipe['won_value'], 1300000000.0, 'Dynamic Pipeline: Won Value = Rp 1.300.000.000');
assertEq($pipe['by_status']['HOLD']['count'], 1, 'Dynamic Pipeline: HOLD tracked separately (count=1, excluded from Active & Lost)');
assertEq(count($pipe['by_month']), 2, 'Dynamic Pipeline: by_month contains active WARM+HOT months (2027-03 & 2027-04)');
assertEq($pipe['by_month'][0]['hot'], 1350000000.0, 'Dynamic Pipeline: Maret HOT breakdown = Rp 1.350.000.000');
assertEq($pipe['by_month'][1]['hot'], 500000000.0, 'Dynamic Pipeline: April HOT breakdown = Rp 500.000.000');
assertEq($pipe['by_month'][1]['warm'], 400000000.0, 'Dynamic Pipeline: April WARM breakdown = Rp 400.000.000');

// -----------------------------------------------------------------------------
// 1b. Stock Readiness (Seluruh Gudang), Status Normalizer & Activity Trend Buckets
// -----------------------------------------------------------------------------
$srReadyEq = Marketing_kpi_engine::evaluateStockReadiness(2, 2);
assertEq($srReadyEq['is_ready'], true, 'Stock Forecast: Qty == Stock (2 <= 2) => STOK READY');
assertEq($srReadyEq['status_label'], 'STOK READY', 'Stock Forecast: Qty == Stock label STOK READY');
$srNotReady = Marketing_kpi_engine::evaluateStockReadiness(3, 1);
assertEq($srNotReady['is_ready'], false, 'Stock Forecast: Qty > Stock (3 > 1) => STOK TIDAK READY');
assertEq($srNotReady['shortage_qty'], 2.0, 'Stock Forecast: Shortage qty = 2');
assertEq(Marketing_kpi_engine::normalizeFunnelStatus('CLOSSING DEAL'), 'CLOSED-WON', 'Status Normalize: CLOSSING DEAL => CLOSED-WON');
assertEq(Marketing_kpi_engine::normalizeFunnelStatus('LOSE'), 'CLOSED-LOST', 'Status Normalize: LOSE => CLOSED-LOST');
assertEq(Marketing_kpi_engine::normalizeFunnelStatus('BATAL'), 'CLOSED-LOST', 'Status Normalize: BATAL => CLOSED-LOST');
assertEq(Marketing_kpi_engine::resolvePipelineStatus('WARM'), 'PIPELINE ACTIVE', 'Pipeline Status: WARM => PIPELINE ACTIVE');
assertEq(Marketing_kpi_engine::resolvePipelineStatus('HOT'), 'PIPELINE ACTIVE', 'Pipeline Status: HOT => PIPELINE ACTIVE');
assertEq(Marketing_kpi_engine::resolvePipelineStatus('CLOSED-LOST'), 'PIPELINE LOST', 'Pipeline Status: CLOSED-LOST => PIPELINE LOST');
assertEq(Marketing_kpi_engine::resolvePipelineStatus('CLOSED-WON'), 'WON SALES REPORT', 'Pipeline Status: CLOSED-WON => WON SALES REPORT');
assertEq(Marketing_kpi_engine::resolvePipelineStatus('HOLD'), 'HOLD', 'Pipeline Status: HOLD => HOLD');
assertEq(Marketing_kpi_engine::classifyActivityTrendBucket('VISIT', 'PRESENTASI'), 'Presentasi/Demo', 'Trend Bucket: Output PRESENTASI => Presentasi/Demo');
assertEq(Marketing_kpi_engine::classifyActivityTrendBucket('FU BY PHONE', 'PENAWARAN, NEGOSIASI HARGA'), 'Quotation', 'Trend Bucket: Output PENAWARAN => Quotation');
assertEq(Marketing_kpi_engine::classifyActivityTrendBucket('VISIT', ''), 'Kunjungan', 'Trend Bucket: VISIT tanpa output khusus => Kunjungan');
assertEq(Marketing_kpi_engine::classifyActivityTrendBucket('FU BY PHONE', 'BROADCAST'), 'Follow-up', 'Trend Bucket: FU BY PHONE + BROADCAST => Follow-up');

// -----------------------------------------------------------------------------
// 2. Spec L4 / L5 / L9: Demand Forecast (WARM + HOT open demand), Delivery Guard & Confirmed Orders
// -----------------------------------------------------------------------------
$lines = [
    // HOT 2 unit Mobile X-Ray (60%) @ 1.2M -> masuk open demand forecast
    [
        'id_barang' => 10, 'nama_produk' => 'Mobile X-Ray', 'kategori' => 'X-Ray', 'uom' => 'unit',
        'funnel_status' => 'HOT', 'closing_probability' => 60, 'rencana_qty' => 2, 'est_unit_price' => 1200000000,
        'target_order_month' => '2027-05', 'expected_delivery_month' => '2027-07',
        'delivery_schedules' => [
            ['delivery_month' => '2027-09', 'qty' => 1],
            ['delivery_month' => '2027-10', 'qty' => 1],
        ],
    ],
    // WARM 1 unit Mobile X-Ray (30%) @ 1.2M -> ikut masuk open demand forecast (Active Pipeline = WARM+HOT)
    [
        'id_barang' => 10, 'nama_produk' => 'Mobile X-Ray', 'kategori' => 'X-Ray', 'uom' => 'unit',
        'funnel_status' => 'WARM', 'closing_probability' => 30, 'rencana_qty' => 1, 'est_unit_price' => 1200000000,
        'target_order_month' => '2027-05', 'expected_delivery_month' => '2027-07',
    ],
    // COOL & HOLD tidak masuk open demand forecast
    [
        'id_barang' => 10, 'nama_produk' => 'Mobile X-Ray', 'kategori' => 'X-Ray', 'uom' => 'unit',
        'funnel_status' => 'HOLD', 'closing_probability' => 0, 'rencana_qty' => 4, 'est_unit_price' => 1200000000,
        'target_order_month' => '2027-05', 'expected_delivery_month' => '2027-07',
    ],
    // CLOSED-WON tervalidasi -> pindah ke Confirmed Orders, keluar dari open demand forecast (L9.6)
    [
        'id_barang' => 10, 'nama_produk' => 'Mobile X-Ray', 'kategori' => 'X-Ray', 'uom' => 'unit',
        'funnel_status' => 'CLOSED-WON', 'closing_validation_status' => 'VALIDATED',
        'closing_probability' => 100, 'rencana_qty' => 3, 'confirmed_qty' => 3, 'est_unit_price' => 1200000000,
        'target_order_month' => '2027-05', 'expected_delivery_month' => '2027-07',
    ],
];
$demand = Marketing_kpi_engine::computeDemandForecast($lines);
assertEq($demand['totals']['open_gross_qty'], 3.0, 'Demand Forecast WARM+HOT: Open Gross Demand = 3 unit (2 HOT + 1 WARM; HOLD & WON excluded)');
assertEq($demand['totals']['open_weighted_qty'], 1.5, 'Demand Forecast WARM+HOT: Open Weighted Demand = 1.5 unit (1.2 + 0.3)');
assertEq($demand['totals']['open_weighted_value'], 1800000000.0, 'Demand Forecast WARM+HOT: Open Weighted Order Value = Rp 1.800.000.000');
assertEq($demand['totals']['confirmed_qty'], 3.0, 'Spec L9.6: Confirmed Order Qty = 3 unit (separate)');
assertEq(count($demand['by_order_month']), 1, 'Spec L9.4: Order Month bucket = 1 (2027-05)');
assertEq($demand['by_order_month'][0]['month'], '2027-05', 'Spec L9.4: Order Month = 2027-05');
assertEq(count($demand['by_delivery_month']), 3, 'Spec L6/L9.4: Delivery months split cleanly (2027-07, 2027-09, 2027-10)');

// Delivery schedule guard (Spec L4 / L9.5)
$schOk = Marketing_kpi_engine::validateDeliverySchedule(3, [2, 1]);
assertEq($schOk['valid'], true, 'Spec L9.5: Delivery schedule 2+1 <= 3 valid');
$schOver = Marketing_kpi_engine::validateDeliverySchedule(3, [2, 2]);
assertEq($schOver['valid'], false, 'Spec L9.5: Delivery schedule 2+2 > 3 rejected');

// -----------------------------------------------------------------------------
// 3. Spec D3 / H11: Follow-up Overdue / Stagnan (>threshold days from Master Konfigurasi)
// -----------------------------------------------------------------------------
$ov30 = Marketing_kpi_engine::evaluateFollowupOverdue('2026-11-09', '2026-10-01', 'HOT', '2026-12-09', 30);
assertEq($ov30['is_overdue'], false, 'Stagnan/Overdue: Exactly 30 days is NOT stagnant');
$ov31 = Marketing_kpi_engine::evaluateFollowupOverdue('2026-11-08', '2026-10-01', 'HOT', '2026-12-09', 30);
assertEq($ov31['is_overdue'], true, 'Stagnan/Overdue: 31 days on HOT IS stagnant');
$ovClosed = Marketing_kpi_engine::evaluateFollowupOverdue('2026-01-01', '2026-01-01', 'CLOSED-WON', '2026-12-09', 30);
assertEq($ovClosed['is_overdue'], false, 'Stagnan/Overdue: CLOSED-WON is never stagnant');
$ovWarm = Marketing_kpi_engine::evaluateFollowupOverdue('2026-01-01', '2026-01-01', 'WARM', '2026-12-09', 30);
assertEq($ovWarm['is_overdue'], true, 'Stagnan/Overdue: WARM >30 days IS stagnant');
$ovHold = Marketing_kpi_engine::evaluateFollowupOverdue('2026-01-01', '2026-01-01', 'HOLD', '2026-12-09', 30);
assertEq($ovHold['is_overdue'], false, 'Stagnan/Overdue: HOLD is never stagnant');

// Daily Activity progression & multi-item summary helpers
assertEq(Marketing_kpi_engine::isStatusProgression('COOL', 'WARM'), true, 'Progression: COOL -> WARM is upgrade');
assertEq(Marketing_kpi_engine::isStatusProgression('COOL', 'HOT'), true, 'Progression: COOL -> HOT is upgrade');
assertEq(Marketing_kpi_engine::isStatusProgression('WARM', 'HOT'), true, 'Progression: WARM -> HOT is upgrade');
assertEq(Marketing_kpi_engine::isStatusProgression('HOT', 'WARM'), false, 'Progression: HOT -> WARM downgrade is NOT upgrade');
assertEq(Marketing_kpi_engine::isStatusProgression(null, 'HOT'), false, 'Progression: null -> HOT initial status is NOT upgrade');
assertEq(
    Marketing_kpi_engine::summarizeActivityItems([
        ['nama_produk' => 'Mobile X-Ray', 'qty' => 2, 'uom' => 'unit'],
        ['nama_produk' => 'USG 4D', 'qty' => 1.5, 'uom' => 'set'],
    ]),
    'Mobile X-Ray (2 unit), USG 4D (1.5 set)',
    'Daily Activity multi-item summary formats integer & decimal qty cleanly'
);

// -----------------------------------------------------------------------------
// 4. Spec E1-E5 / K8 / M7 / M8.1: 4-Component KPI, 120% Cap, Reweighting & Grade
// -----------------------------------------------------------------------------
$kpiFull = Marketing_kpi_engine::computeMarketingKpi([
    'approved_planned_activities'     => 10,
    'verified_planned_activities'     => 9,   // 90%
    'verified_on_schedule_activities' => 8,   // 80%
    'verified_daily_activities'       => 10,
    'mandatory_report_activities'     => 10,  // 100% -> E1 avg = 90.0%
    'verified_visit'                  => 15,  // target 10 -> 150% capped to 120%
    'verified_presentation_demo'      => 6,   // target 5 -> 120%
    'verified_consultation_followup'  => 10,  // target 10 -> 100% -> E2 avg = 113.33%
    'new_prospect_valid'              => 8,   // target 10 -> 80%
    'active_pipeline_count'           => 10,  // target 10 -> 100%
    'funnel_eligible_count'           => 10,
    'funnel_progressed_count'         => 6,   // 60%
    'closed_won_count'                => 2,
    'closed_lost_count'               => 2,   // 2/4 = 50% -> E3 avg = 72.5%
    // E4: Simulasi K8 transaksi besar -> 1733.33% harus kena cap 120%!
    'actual_invoice_revenue'          => 1300000000, // target 75jt -> 1733.33% -> cap 120% (40% wt)
    'closed_won_validated'            => 2,          // target 2 -> 100% (30% wt)
    'new_customer_count'              => 1,          // target 1 -> 100% (20% wt)
    'quotation_won_count'             => 1,
    'quotation_decided_count'         => 2,          // 50% (10% wt) -> E4 = 120*.4 + 100*.3 + 100*.2 + 50*.1 = 103.0%
], [
    'target_visit'                 => 10,
    'target_presentation_demo'     => 5,
    'target_consultation_followup' => 10,
    'target_new_prospect'          => 10,
    'target_active_pipeline_count' => 10,
    'active_pipeline_mode'         => 'count',
    'target_omzet'                 => 75000000,
    'target_closing_count'         => 2,
    'target_new_customer'          => 1,
], ['kpi_cap_max' => 120]);

assertEq($kpiFull['components']['activity_performance']['score'], 90.0, 'Spec E1: Activity Performance = 90.0%');
assertEq($kpiFull['components']['customer_engagement']['score'], 113.33, 'Spec E2: Customer Engagement = 113.33% (visit capped at 120%)');
assertEq($kpiFull['components']['sales_funnel_performance']['score'], 72.5, 'Spec E3: Sales Funnel Performance = 72.5%');
assertEq($kpiFull['components']['sales_achievement']['indicators']['revenue_achievement']['score_pct'], 120.0, 'Spec K8/E5: Revenue 1733.33% capped at 120%');
assertEq($kpiFull['components']['sales_achievement']['score'], 103.0, 'Spec E4: Sales Achievement = 103.0% (40/30/20/10 internal weights)');
// Final: 90*0.25 + 113.33*0.20 + 72.5*0.25 + 103*0.30 = 22.5 + 22.666 + 18.125 + 30.9 = 94.19
assertEq($kpiFull['final_score'], 94.19, 'Spec E5: KPI Akhir = 94.19');
assertEq($kpiFull['grade'], 'Good', 'Spec E5: Grade 94.19 = Good');

// Spec E5: Empty targets must NOT auto-score 0 or 100; reweight active components instead
$kpiPartial = Marketing_kpi_engine::computeMarketingKpi([
    'actual_invoice_revenue' => 0,     // Spec M8.1: CLOSED-WON tanpa invoice => Revenue = 0
    'closed_won_validated'   => 2,     // target 2 => 100%
], [
    'target_omzet'         => 1000000000,
    'target_closing_count' => 2,
]);
assertEq($kpiPartial['components']['activity_performance']['score'], null, 'Spec E5: Missing denominator -> null (not 0 or 100)');
assertEq($kpiPartial['is_reweighted'], true, 'Spec E5: Proportional reweighting flagged when targets empty');
// In E4, revenue (40% wt) = 0%, closing (30% wt) = 100% -> weighted = 30 / 0.70 = 42.86%
assertEq($kpiPartial['components']['sales_achievement']['score'], 42.86, 'Spec M8.1/E5: CLOSED-WON without invoice yields 0% revenue, 100% closing => 42.86%');
assertEq($kpiPartial['grade'], 'Poor', 'Spec E5: Score < 70 => Poor');

// Grade boundaries (Spec E5)
assertEq(Marketing_kpi_engine::resolveGrade(115.0), 'Excellent', 'Grade 110-120 = Excellent');
assertEq(Marketing_kpi_engine::resolveGrade(105.0), 'Very Good', 'Grade 100-109.99 = Very Good');
assertEq(Marketing_kpi_engine::resolveGrade(85.0),  'Good',      'Grade 85-99.99 = Good');
assertEq(Marketing_kpi_engine::resolveGrade(70.0),  'Need Improvement', 'Grade 70-84.99 = Need Improvement');
assertEq(Marketing_kpi_engine::resolveGrade(69.99), 'Poor',      'Grade <70 = Poor');
assertEq(Marketing_kpi_engine::resolveGrade(null),  'Belum Dinilai', 'Grade null = Belum Dinilai');

// Hardening edge cases (malformed date, zero qty delivery schedule, all-empty targets)
$ovBadDate = Marketing_kpi_engine::evaluateFollowupOverdue('not-a-date', null, 'HOT', '2026-12-09', 30);
assertEq($ovBadDate['is_overdue'], true, 'Hardening: Malformed last_actual_contact_date on HOT does not throw and flags overdue');
$schZero = Marketing_kpi_engine::validateDeliverySchedule(3, [2, 0]);
assertEq($schZero['valid'], false, 'Hardening: Delivery schedule with 0 qty rejected');
$kpiEmpty = Marketing_kpi_engine::computeMarketingKpi([], []);
assertEq($kpiEmpty['final_score'], null, 'Hardening: All-empty targets -> final_score null');
assertEq($kpiEmpty['grade'], 'Belum Dinilai', 'Hardening: All-empty targets -> grade Belum Dinilai');

// WA phone normalization tests (08xx -> 628xx, 8xx -> 628xx, +62 -> 62, invalid -> '')
if (!class_exists('CI_Model')) {
    class CI_Model {}
}
require_once __DIR__ . '/../application/models/Md_marketing_system.php';
assertEq(Md_marketing_system::normalizeWaPhone('0812-3456-7890'), '6281234567890', 'WA Phone: 08xx normalized to 628xx');
assertEq(Md_marketing_system::normalizeWaPhone('+62 813 7896 9997'), '6281378969997', 'WA Phone: +62 formatted cleanly');
assertEq(Md_marketing_system::normalizeWaPhone('81234567890'), '6281234567890', 'WA Phone: 8xx prefixed with 62');
assertEq(Md_marketing_system::normalizeWaPhone('12345'), '', 'WA Phone: too short rejected');

// -----------------------------------------------------------------------------
// 5. Spec M5 / M6 / M8.3 / M8.4 / M8.5: Invoice Pivot Reconciliation & Deduplication
// -----------------------------------------------------------------------------
$pivotRes = Marketing_kpi_engine::allocateInvoicePivot([
    // Invoice #101 multi-kategori dengan retur Rp 200jt (raw lines = 1.000jt, net invoice = 800jt -> alokasi proporsional 80%)
    ['id_invoice' => 101, 'group_id' => 105, 'nama_marketing' => 'Marketing A', 'net_omzet' => 800000000],
    // Duplikat Invoice #101 -> wajib ditolak (Spec M8.4)
    ['id_invoice' => 101, 'group_id' => 105, 'nama_marketing' => 'Marketing A', 'net_omzet' => 800000000],
    // Invoice #102 tanpa line item -> masuk kategori Lainnya agar total pivot == total invoice
    ['id_invoice' => 102, 'group_id' => 745, 'nama_marketing' => 'Marketing B', 'net_omzet' => 150000000],
], [
    ['id_invoice' => 101, 'nama_kategori' => 'Mobile X-Ray', 'line_omzet' => 750000000, 'qty' => 1],
    ['id_invoice' => 101, 'nama_kategori' => 'USG',          'line_omzet' => 250000000, 'qty' => 1],
]);
assertEq($pivotRes['invoice_count'], 2, 'Spec M8.4: Duplicate Invoice ID rejected (count = 2)');
assertEq($pivotRes['grand_total'], 950000000.0, 'Spec M5/M8.5: Pivot grand total reconciles exactly to net invoice omzet after retur');
$mktARow = $pivotRes['pivot_matrix'][0];
assertEq($mktARow['categories']['Mobile X-Ray'], 600000000.0, 'Spec M8.3/M8.5: Mobile X-Ray gets 75% of net 800jt = 600jt');
assertEq($mktARow['categories']['USG'], 200000000.0, 'Spec M8.3/M8.5: USG gets 25% of net 800jt = 200jt');
assertEq($mktARow['total'], 800000000.0, 'Spec M5: Marketing A row sum matches net invoice exactly');

// -----------------------------------------------------------------------------
// 6. Spec L7 / UAT L9.7: Forecast vs Actual Variance & On-Time Closing Rate
// -----------------------------------------------------------------------------
$fva = Marketing_kpi_engine::computeForecastVsActual(
    [
        ['month' => '2027-05', 'opp_count' => 2, 'snap_gross_qty' => 5, 'snap_weighted_qty' => 2.5, 'snap_gross_value' => 3000000000, 'snap_weighted_value' => 1500000000],
    ],
    [
        ['closing_month' => '2027-05', 'confirmed_qty' => 3, 'confirmed_value' => 1800000000, 'initial_forecast_month' => '2027-05'], // on-time
        ['closing_month' => '2027-05', 'confirmed_qty' => 1, 'confirmed_value' => 200000000,  'initial_forecast_month' => '2027-04'], // delayed 1 month
    ],
    [
        ['delivery_month' => '2027-05', 'delivered_qty' => 2],
    ],
    [
        ['month' => '2027-05', 'omzet' => 1200000000],
    ]
);
assertEq(count($fva), 1, 'Spec L9.7: Forecast vs Actual aggregates single month bucket');
assertEq($fva[0]['actual_confirmed_qty'], 4.0, 'Spec L9.7: Actual confirmed qty = 4');
assertEq($fva[0]['variance_qty'], -1.0, 'Spec L9.7: Variance qty = 4 - 5 = -1');
assertEq($fva[0]['variance_value'], 500000000.0, 'Spec L9.7: Variance value = 2.0M - 1.5M = +500jt');
assertEq($fva[0]['actual_delivered_qty'], 2.0, 'Spec L7: Actual delivered qty = 2');
assertEq($fva[0]['actual_invoice_revenue'], 1200000000.0, 'Spec L7: Actual invoice revenue = 1.2M');
assertEq($fva[0]['ontime_rate_pct'], 50.0, 'Spec L9.7: 1 of 2 closed on time => 50%');

// -----------------------------------------------------------------------------
// 7. Penilaian KPI 6 Indikator & 5 Kategori Persentase (Evaluasi Bulanan)
// -----------------------------------------------------------------------------
$tamrinKpi = Marketing_kpi_engine::computePenilaianKpi6(
    [
        'laporan_funnel'  => 37,
        'omset'           => 196000000,
        'new_customer'    => 0,
        'closing_deal'    => 3,
        'penawaran'       => 49,
        'demo_presentasi' => 3,
    ],
    [
        'target_laporan_funnel'    => 32,
        'target_omzet'             => 1000000000,
        'target_new_customer'      => 4,
        'target_closing_count'     => 4,
        'target_penawaran'         => 40,
        'target_presentation_demo' => 4,
    ]
);
assertEq($tamrinKpi['indicators']['laporan_funnel']['pct'], 115.63, 'KPI6 Tamrin: Laporan Funnel = 115.63%');
assertEq($tamrinKpi['indicators']['omset']['pct'], 19.6, 'KPI6 Tamrin: Omzet = 19.6%');
assertEq($tamrinKpi['indicators']['new_customer']['pct'], 0.0, 'KPI6 Tamrin: New Customer = 0%');
assertEq($tamrinKpi['indicators']['closing_deal']['pct'], 75.0, 'KPI6 Tamrin: Closing Deal = 75%');
assertEq($tamrinKpi['indicators']['penawaran']['pct'], 122.5, 'KPI6 Tamrin: Penawaran = 122.5% (uncapped)');
assertEq($tamrinKpi['indicators']['demo_presentasi']['pct'], 75.0, 'KPI6 Tamrin: Demo/Presentasi = 75%');
assertEq($tamrinKpi['total_penilaian'], 67.96, 'KPI6 Tamrin: Total Penilaian = 67.96%');
assertEq($tamrinKpi['kategori']['label'], 'Buruk', 'KPI6 Tamrin: 67.96% => Buruk');

assertEq(Marketing_kpi_engine::resolveKategoriPenilaian(95.0)['label'], 'Sangat Baik', 'Kategori >=90 => Sangat Baik');
assertEq(Marketing_kpi_engine::resolveKategoriPenilaian(85.0)['label'], 'Baik', 'Kategori 80-89 => Baik');
assertEq(Marketing_kpi_engine::resolveKategoriPenilaian(75.0)['label'], 'Biasa saja', 'Kategori 70-79 => Biasa saja');
assertEq(Marketing_kpi_engine::resolveKategoriPenilaian(65.0)['label'], 'Buruk', 'Kategori 60-69 => Buruk');
assertEq(Marketing_kpi_engine::resolveKategoriPenilaian(55.0)['label'], 'Sangat Buruk', 'Kategori <60 => Sangat Buruk');
assertEq(Marketing_kpi_engine::resolveKategoriPenilaian(null)['label'], 'Belum Dinilai', 'Kategori null => Belum Dinilai');

// Input manual menggantikan aktual otomatis per indikator; 0 manual tetap dipakai, null tetap otomatis
$manualKpi = Marketing_kpi_engine::computePenilaianKpi6(
    ['laporan_funnel' => 0, 'penawaran' => 40, 'new_customer' => 2],
    ['target_laporan_funnel' => 32, 'target_penawaran' => 40, 'target_new_customer' => 4],
    ['laporan_funnel' => '16', 'penawaran' => null, 'new_customer' => '0', 'bulan' => '12']
);
assertEq($manualKpi['indicators']['laporan_funnel']['pct'], 50.0, 'KPI6 manual: Laporan Funnel memakai angka manual');
assertEq($manualKpi['indicators']['laporan_funnel']['is_manual'], true, 'KPI6 manual: indikator ditandai manual');
assertEq($manualKpi['indicators']['penawaran']['pct'], 100.0, 'KPI6 manual: kolom kosong tetap otomatis');
assertEq($manualKpi['indicators']['penawaran']['is_manual'], false, 'KPI6 manual: kolom kosong tidak ditandai manual');
assertEq($manualKpi['indicators']['new_customer']['pct'], 0.0, 'KPI6 manual: 0 manual tetap dipakai');
assertEq($manualKpi['total_penilaian'], 50.0, 'KPI6 manual: total rata-rata');

// Rata-rata rentang bulan: bulan kosong dilewati, indikator tanpa target dilewati per bulan
$tg = ['target_laporan_funnel' => 10, 'target_penawaran' => 40];
$jan = Marketing_kpi_engine::computePenilaianKpi6(['laporan_funnel' => 10, 'penawaran' => 20], $tg);
$feb = Marketing_kpi_engine::computePenilaianKpi6([], $tg);
$mar = Marketing_kpi_engine::computePenilaianKpi6(['laporan_funnel' => 5], ['target_laporan_funnel' => 10]);
$apr = Marketing_kpi_engine::computePenilaianKpi6([], $tg, ['laporan_funnel' => '0']);
$avgK = Marketing_kpi_engine::averagePenilaianKpi6([1 => $jan, 2 => $feb, 3 => $mar, 4 => $apr, 5 => null]);
assertEq($avgK['months_counted'], [1, 3, 4], 'Rentang KPI: bulan berdata (termasuk manual 0) dihitung');
assertEq($avgK['months_skipped'], [2, 5], 'Rentang KPI: bulan tanpa data dilewati');
assertEq($avgK['pct']['laporan_funnel'], 50.0, 'Rentang KPI: rata-rata funnel (100+50+0)/3');
assertEq($avgK['pct']['penawaran'], 25.0, 'Rentang KPI: bulan tanpa target dilewati (50+0)/2');
assertEq($avgK['pct']['omset'], null, 'Rentang KPI: indikator tanpa target sama sekali kosong');
assertEq($avgK['total_penilaian'], 41.67, 'Rentang KPI: total rata-rata (75+50+0)/3');
assertEq(Marketing_kpi_engine::averagePenilaianKpi6([1 => $feb])['kategori']['label'], 'Belum Dinilai', 'Rentang KPI: tanpa data => Belum Dinilai');

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed > 0 ? 1 : 0);
