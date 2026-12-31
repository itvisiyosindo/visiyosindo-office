<?php
define('BASEPATH', __DIR__ . '/../');
if (!class_exists('CI_Model')) {
    class CI_Model {}
}
require_once __DIR__ . '/../application/models/Md_omset_marketing.php';

function assert_omset($cond, $msg)
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

// 1. Cutoff 2027+ otomatis memakai Invoice Accounting; <=2026 tetap PO Masuk; override manual tetap dihormati
assert_omset(Md_omset_marketing::resolveEffectiveSource('auto', 2026) === 'po_masuk', '2026 auto uses po_masuk');
assert_omset(Md_omset_marketing::resolveEffectiveSource('', 2026) === 'po_masuk', '2026 empty uses po_masuk');
assert_omset(Md_omset_marketing::resolveEffectiveSource('auto', 2027) === 'invoice', '2027 auto uses invoice');
assert_omset(Md_omset_marketing::resolveEffectiveSource('', 2028) === 'invoice', '2028 empty uses invoice');
assert_omset(Md_omset_marketing::resolveEffectiveSource('invoice', 2026) === 'invoice', 'Explicit invoice works for 2026');
assert_omset(Md_omset_marketing::resolveEffectiveSource('po_masuk', 2027) === 'po_masuk', 'Explicit po_masuk works for 2027');
assert_omset(Md_omset_marketing::resolveEffectiveSource('target_penjualan', 2027) === 'target_penjualan', 'Explicit target_penjualan works');

// 2. Perhitungan DPP & Grand Total bersih (retur proporsional, kurs valas, fallback legacy)
$n1 = Md_omset_marketing::computeInvoiceNetIdr(10000000, 11100000, 0, 1);
assert_omset($n1['dpp_idr'] === 10000000.0 && $n1['grand_total_idr'] === 11100000.0, 'Regular IDR invoice net values');

$n2 = Md_omset_marketing::computeInvoiceNetIdr(10000000, 11100000, 1110000, 1);
assert_omset($n2['dpp_idr'] === 9000000.0 && $n2['grand_total_idr'] === 9990000.0, 'Proportional return deduction on DPP and Grand Total');

$n3 = Md_omset_marketing::computeInvoiceNetIdr(1000, 1000, 0, 16000);
assert_omset($n3['dpp_idr'] === 16000000.0 && $n3['grand_total_idr'] === 16000000.0, 'FX kurs conversion to IDR');

$n4 = Md_omset_marketing::computeInvoiceNetIdr(0, 0, 0, 1, '15.500.000');
assert_omset($n4['dpp_idr'] === 15500000.0 && $n4['grand_total_idr'] === 15500000.0, 'Legacy total_keseluruhan fallback');

// 3. Wiring check: filter & widget memakai source auto / invoice
$vOmset = file_get_contents(__DIR__ . '/../application/views/pages/marketing/v_omset_marketing.php');
$vWidget = file_get_contents(__DIR__ . '/../application/views/pages/marketing/_widget_omset_dashboard.php');
assert_omset(strpos($vOmset, 'value="auto"') !== false && strpos($vOmset, 'value="invoice"') !== false, 'v_omset_marketing exposes auto and invoice sources');
assert_omset(strpos($vOmset, 'id="fltPajak"') !== false && strpos($vOmset, 'id="kpiPajakSplit"') !== false, 'v_omset_marketing exposes PPN vs Non-PPN omset split');
assert_omset(strpos($vWidget, 'source=auto&marketing_only=1') !== false, '_widget_omset_dashboard uses source=auto');

$vPref = file_get_contents(__DIR__ . '/../application/views/pages/acc_core/v_preferensi.php');
$vPenj = file_get_contents(__DIR__ . '/../application/views/pages/acc_core/v_penjualan.php');
assert_omset(strpos($vPref, 'coa_penjualan_non_ppn') !== false, 'v_preferensi exposes coa_penjualan_non_ppn');
assert_omset(strpos($vPenj, 'id="invKpiPpn"') !== false && strpos($vPenj, 'id="invKpiNonPpn"') !== false, 'v_penjualan exposes PPN vs Non-PPN KPI breakdown');

echo "ALL OMSET MARKETING INVOICE SOURCE TESTS PASSED!\n";
