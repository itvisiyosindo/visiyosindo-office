<?php
/**
 * Unit tests for REQ-IT-202612-003:
 * - Harian / Mingguan / Bulanan / Tahunan date range calculation
 * - Activity Acquisition point scoring (Prospect=1, Penawaran=2, Presentasi/Demo=3)
 * - Activity ranking, percentage contribution, and Presentasi/Demo tie-breaking
 */

define('BASEPATH', __DIR__ . '/../system/');

if (!class_exists('CI_Model')) {
    class CI_Model {}
}

require_once __DIR__ . '/../application/models/Md_omset_marketing.php';

function assertSameVal($expected, $actual, $msg)
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL: {$msg}\n  Expected: " . var_export($expected, true) . "\n  Actual:   " . var_export($actual, true) . "\n");
        exit(1);
    }
}

// 1. Scoring formula: 1 / 2 / 3 points
$score = Md_omset_marketing::calculateActivityScore(10, 12, 9);
assertSameVal(10, $score['poin_prospect'], 'Prospect points (10 * 1 = 10)');
assertSameVal(24, $score['poin_penawaran'], 'Penawaran points (12 * 2 = 24)');
assertSameVal(27, $score['poin_presentasi_demo'], 'Presentasi/Demo points (9 * 3 = 27)');
assertSameVal(61, $score['total_poin'], 'Total points (10 + 24 + 27 = 61)');

// Negative inputs clamp to 0
$neg = Md_omset_marketing::calculateActivityScore(-3, -1, 2);
assertSameVal(0, $neg['poin_prospect'], 'Negative prospect clamps to 0');
assertSameVal(0, $neg['poin_penawaran'], 'Negative penawaran clamps to 0');
assertSameVal(6, $neg['total_poin'], 'Total points with clamped negatives');

// 2. Ranking & tie-breaker: equal total points -> higher presentasi_demo ranks first
$ranked = Md_omset_marketing::rankActivityRows([
    ['marketing_id' => 1, 'nama' => 'Budi', 'prospect' => 6, 'penawaran' => 3, 'presentasi_demo' => 0], // 6 + 6 + 0 = 12
    ['marketing_id' => 2, 'nama' => 'Andi', 'prospect' => 0, 'penawaran' => 0, 'presentasi_demo' => 4], // 0 + 0 + 12 = 12 (more demo!)
    ['marketing_id' => 3, 'nama' => 'Citra', 'prospect' => 10, 'penawaran' => 10, 'presentasi_demo' => 5], // 10 + 20 + 15 = 45
]);
assertSameVal('Citra', $ranked[0]['nama'], 'Highest total points is RANK 1');
assertSameVal(1, $ranked[0]['rank'], 'Rank 1 integer');
assertSameVal('RANK 1', $ranked[0]['rank_label'], 'Rank 1 label');
assertSameVal('Andi', $ranked[1]['nama'], 'Tie on 12 points breaks in favor of Presentasi/Demo');
assertSameVal('RANK 2', $ranked[1]['rank_label'], 'Rank 2 label');
assertSameVal('Budi', $ranked[2]['nama'], 'Lower demo on tied 12 points is RANK 3');
assertSameVal('RANK 3', $ranked[2]['rank_label'], 'Rank 3 label');

// Percentage sum check: 45/69 = 65.2%, 12/69 = 17.4%, 12/69 = 17.4%
assertSameVal(65.2, $ranked[0]['pct_kontribusi'], 'Rank 1 percentage contribution');
assertSameVal(17.4, $ranked[1]['pct_kontribusi'], 'Rank 2 percentage contribution');

// Empty input returns empty array cleanly
assertSameVal([], Md_omset_marketing::rankActivityRows([]), 'Empty leaderboard returns []');

// 3. Date range for harian (without running CI constructor)
$ref = new ReflectionClass('Md_omset_marketing');
$model = $ref->newInstanceWithoutConstructor();
$daily = $model->getDateRange('harian', 2026, 12, 0, '2026-12-17');
assertSameVal('2026-12-17', $daily['start'], 'Harian start date');
assertSameVal('2026-12-17', $daily['end'], 'Harian end date');
assertSameVal('daily', $daily['trend_mode'], 'Harian trend mode');
assertSameVal([12], $daily['target_months'], 'Harian target month');

$yearly = $model->getDateRange('tahunan', 2026, 12, 0);
assertSameVal('2026-01-01', $yearly['start'], 'Tahunan start date');
assertSameVal('2026-12-31', $yearly['end'], 'Tahunan end date');

// 4. Marketing-only personnel filter
$sampleMap = [725 => ['type_marketing' => 'Kantor / CRO'], 754 => ['type_marketing' => 'Visilab']];
assertSameVal(false, Md_omset_marketing::isMarketingPersonnel(737, 7, 'Technology Support and Development', 0, $sampleMap), 'Kurniawan (inactive Teknisi) excluded');
assertSameVal(false, Md_omset_marketing::isMarketingPersonnel(755, 7, 'Head of Technician', 1, $sampleMap), 'Non-marketing Teknisi excluded');
assertSameVal(false, Md_omset_marketing::isMarketingPersonnel(1, 0, 'Administrator', 1, $sampleMap), 'Administrator excluded');
assertSameVal(false, Md_omset_marketing::isMarketingPersonnel(107, 10, 'Head of Accounting and Tax', 1, $sampleMap), 'Accounting excluded');
assertSameVal(true, Md_omset_marketing::isMarketingPersonnel(745, 3, 'Medical Representative', 1, $sampleMap), 'Divisi Marketing active included');
assertSameVal(true, Md_omset_marketing::isMarketingPersonnel(747, 13, 'Digital Marketing', 1, $sampleMap), 'Digital Marketing included');
assertSameVal(true, Md_omset_marketing::isMarketingPersonnel(725, 13, 'Customer Relationship Officer', 1, $sampleMap), 'Mapped marketing personnel included');
assertSameVal(false, Md_omset_marketing::isMarketingPersonnel(745, 3, 'Medical Representative', 0, $sampleMap), 'Inactive marketing user excluded');

// 5. Canonical PO/Omset normalization (Kantor Pusat per person, Agata -> CRO)
assertSameVal(8, count(Md_omset_marketing::getCanonicalMarketingGroups()), 'Exactly 8 canonical marketing entries');
assertSameVal('Muhammad Tamrin', $model->normalizeMarketingGroup(105, 'Muhammad Tamrin', 0)['nama'], 'Tamrin non-Visilab -> Tamrin');
assertSameVal('Nurdiansyah', $model->normalizeMarketingGroup(745, 'Nurdiansyah', 0)['nama'], 'Nurdiansyah non-Visilab -> Nurdiansyah');
assertSameVal('Yolanda Pratiwi', $model->normalizeMarketingGroup(33, 'Yolanda Pratiwi', 0)['nama'], 'Yolanda non-Visilab -> Yolanda Pratiwi');
assertSameVal('Bob Ariyos', $model->normalizeMarketingGroup(54, 'Bob Ariyos', 0)['nama'], 'Bob Ariyos non-Visilab -> Bob Ariyos');
assertSameVal('Buldani', $model->normalizeMarketingGroup(77, 'Buldani', 0)['nama'], 'Buldani -> Buldani');
assertSameVal('CRO (Syarifah Annisa)', $model->normalizeMarketingGroup(725, 'Syarifah Annisa', 0)['nama'], 'Syarifah Annisa -> CRO');
assertSameVal('CRO (Syarifah Annisa)', $model->normalizeMarketingGroup(747, 'Agata Febia Rosandi', 0)['nama'], 'Agata -> CRO');
assertSameVal('After Sales', $model->normalizeMarketingGroup(755, 'Arifa Zakyya', 0)['nama'], 'Arifa -> After Sales');
assertSameVal('After Sales', $model->normalizeMarketingGroup(747, 'After Sales (After Sales Service)', 0)['nama'], 'Historical After Sales PO -> After Sales');
assertSameVal('After Sales', $model->normalizeMarketingGroup(737, 'Teknisi (Divisi Teknisi)', 0)['nama'], 'Divisi Teknisi PO -> After Sales');
assertSameVal('Visilab', $model->normalizeMarketingGroup(754, 'Sukma Sakinah', 0)['nama'], 'Sukma -> Visilab');
assertSameVal('Muhammad Tamrin', $model->normalizeMarketingGroup(105, 'Muhammad Tamrin Visilab', 1)['nama'], 'Tamrin Visilab merges into Muhammad Tamrin on leaderboard');
assertSameVal('Nurdiansyah', $model->normalizeMarketingGroup(745, 'Nurdiansyah Visilab', 1)['nama'], 'Nurdiansyah Visilab merges into Nurdiansyah on leaderboard');
assertSameVal('Visilab', $model->normalizeMarketingGroup(33, 'Yolanda Pratiwi', 1)['nama'], 'Visilab Office -> Visilab');
assertSameVal(false, $model->normalizeMarketingGroup(999, 'Random User', 0)['is_canonical'], 'Unknown non-marketing user is not canonical');

$poOpts = Md_omset_marketing::getPoPengajuOptions();
$poOptIds = array_column($poOpts, 'pengguna_id');
assertSameVal(10, count($poOpts), 'PO dropdown has 10 options including Tamrin Visilab & Nurdiansyah Visilab');
assertSameVal(true, in_array('105_visilab', $poOptIds, true), 'PO dropdown includes Muhammad Tamrin Visilab');
assertSameVal(true, in_array('745_visilab', $poOptIds, true), 'PO dropdown includes Nurdiansyah Visilab');

// 6. Penjualan Kantor PO nominal masking ("Rp xxxx") for WA group & marketing viewers
require_once __DIR__ . '/../application/models/Md_po_system.php';
$poKantorBob   = (object)['id_sales' => 54,  'nama_sales' => 'Bob Ariyos (Director)', 'is_visilab' => 0];
$poKantorCro   = (object)['id_sales' => 725, 'nama_sales' => 'CRO (Syarifah Annisa)', 'is_visilab' => 0];
$poTamrin      = (object)['id_sales' => 105, 'nama_sales' => 'Muhammad Tamrin',       'is_visilab' => 0];
$poVisilabYol  = (object)['id_sales' => 33,  'nama_sales' => 'Yolanda Pratiwi',       'is_visilab' => 1];
$poAfterSales  = (object)['id_sales' => 755, 'nama_sales' => 'After Sales',           'is_visilab' => 0];

assertSameVal(true,  Md_po_system::isPoPenjualanKantor($poKantorBob),  'Bob Ariyos non-Visilab is Penjualan Kantor');
assertSameVal(true,  Md_po_system::isPoPenjualanKantor($poKantorCro),  'CRO is Penjualan Kantor');
assertSameVal(false, Md_po_system::isPoPenjualanKantor($poTamrin),     'Tamrin is not Penjualan Kantor');
assertSameVal(false, Md_po_system::isPoPenjualanKantor($poVisilabYol), 'Visilab PO is not Penjualan Kantor');
assertSameVal(false, Md_po_system::isPoPenjualanKantor($poAfterSales), 'After Sales PO is not Penjualan Kantor');

assertSameVal(true,  Md_po_system::shouldHidePoNominalForUser($poKantorBob, 105, true,  false), 'Tamrin sees Rp xxxx on Penjualan Kantor PO');
assertSameVal(true,  Md_po_system::shouldHidePoNominalForUser($poKantorCro, 745, true,  false), 'Nurdiansyah sees Rp xxxx on Penjualan Kantor PO');
assertSameVal(false, Md_po_system::shouldHidePoNominalForUser($poTamrin,    105, true,  false), 'Tamrin sees real nominal on own PO');
assertSameVal(false, Md_po_system::shouldHidePoNominalForUser($poKantorBob, 33,  true,  false), 'Yolanda (GM) sees real nominal on Penjualan Kantor PO');
assertSameVal(false, Md_po_system::shouldHidePoNominalForUser($poKantorBob, 725, false, true),  'CRO sees real nominal on Penjualan Kantor PO');

// 7. WA Group nominal masking: Penjualan Kantor -> Rp xxxx, others -> leading digit only
require_once __DIR__ . '/../application/helpers/whatsapp_helper.php';
assertSameVal('Rp 1xx.xxx.xxx', maskPoNominalLeadingDigit(150000000), '150.000.000 -> Rp 1xx.xxx.xxx');
assertSameVal('Rp 5.xxx.xxx',   maskPoNominalLeadingDigit(5000000),   '5.000.000 -> Rp 5.xxx.xxx');
assertSameVal('Rp 6x.xxx.xxx',  maskPoNominalLeadingDigit(69007207),  '69.007.207 -> Rp 6x.xxx.xxx');
assertSameVal('Rp xxxx',        maskPoNominalForGroup(150000000, [], $poKantorBob), 'Penjualan Kantor in WA group -> Rp xxxx');
assertSameVal('Rp 5.xxx.xxx',   maskPoNominalForGroup(5000000,   ['id_sales' => 745, 'nama_sales' => 'Nurdiansyah Visilab', 'is_visilab' => 1]), 'Nurdiansyah Visilab in WA group -> Rp 5.xxx.xxx');

// 8. Deduplikasi PO dengan no_po sama agar omset tidak terhitung ganda (ambil id_po terbaru)
$dupRows = [
    ['ref_id' => 101, 'no_po' => 'PO/001/XII/2026',     'nominal_dpp' => 10000000],
    ['ref_id' => 105, 'no_po' => '  po/001/xii/2026  ', 'nominal_dpp' => 12000000],
    ['ref_id' => 102, 'no_po' => 'PO/002/XII/2026',     'nominal_dpp' => 5000000],
    ['ref_id' => 103, 'no_po' => '-',                   'nominal_dpp' => 2000000],
    ['ref_id' => 104, 'no_po' => '',                    'nominal_dpp' => 3000000],
];
$deduped = Md_omset_marketing::deduplicatePoRows($dupRows);
assertSameVal(4, count($deduped), 'Duplicate no_po collapsed to 1, empty/- preserved');
assertSameVal(105, $deduped[0]['ref_id'], 'Latest ref_id wins for duplicate no_po');
assertSameVal(12000000, $deduped[0]['nominal_dpp'], 'Latest nominal wins for duplicate no_po');

// Order independence: newer row first, older row second still keeps newer row
$dedupedRev = Md_omset_marketing::deduplicatePoRows([$dupRows[1], $dupRows[0]]);
assertSameVal(1, count($dedupedRev), 'Reverse order duplicate no_po collapsed to 1');
assertSameVal(105, $dedupedRev[0]['ref_id'], 'Reverse order still keeps highest ref_id');

echo "ALL TESTS PASSED (REQ-IT-202612-003 Marketing Omset & Activity Achievement)\n";
