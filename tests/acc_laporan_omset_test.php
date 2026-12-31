<?php
/**
 * Unit test for Daftar Laporan -> Penjualan:
 * - Data Omset berdasarkan Status Pajak (PPN / NON_PPN / ALL)
 * - Data Omset berdasarkan Nama Sales (Per Sales / Total Keseluruhan)
 */
define('BASEPATH', true);
if (!class_exists('CI_Model')) {
    class CI_Model {}
}

require_once 'C:/vsiyosindo office/application/models/Md_acc_reports_catalog.php';

function assertSameVal($expected, $actual, $label)
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL [{$label}]: expected " . var_export($expected, true) . ", got " . var_export($actual, true) . "\n");
        exit(1);
    }
}

// 1. Catalog definitions check
$defs = Md_acc_reports_catalog::getCatalogDefinitions();
$found = [];
foreach ($defs as $d) {
    if (in_array($d['id'], ['omset_status_pajak', 'omset_per_sales'], true)) {
        $found[$d['id']] = $d;
    }
}
assertSameVal(2, count($found), 'both new reports exist in catalog');
assertSameVal('penjualan', $found['omset_status_pajak']['cat'], 'omset_status_pajak in penjualan');
assertSameVal('penjualan', $found['omset_per_sales']['cat'], 'omset_per_sales in penjualan');

// Sample invoices
$sample = [
    [
        'no_invoice'      => 'INV-001',
        'tgl_invoice'     => '2027-01-10',
        'pelanggan'       => 'RS Harapan',
        'sales_id'        => 10,
        'nama_sales'      => 'Andi',
        'mode_pajak'      => 'PPN_EXCLUDE',
        'dpp_idr'         => 10000000,
        'ppn_idr'         => 1100000,
        'grand_total_idr' => 11100000,
        'bayar_idr'       => 11100000,
        'sisa_idr'        => 0,
        'status_bayar'    => 'PAID',
    ],
    [
        'no_invoice'      => 'INV-002',
        'tgl_invoice'     => '2027-01-15',
        'pelanggan'       => 'Klinik Sehat',
        'sales_id'        => 10,
        'nama_sales'      => 'Andi',
        'mode_pajak'      => 'NON_PPN',
        'dpp_idr'         => 5000000,
        'ppn_idr'         => 0,
        'grand_total_idr' => 5000000,
        'bayar_idr'       => 2000000,
        'sisa_idr'        => 3000000,
        'status_bayar'    => 'PARTIAL',
    ],
    [
        'no_invoice'      => 'INV-003',
        'tgl_invoice'     => '2027-01-20',
        'pelanggan'       => 'RS Medika',
        'sales_id'        => 20,
        'nama_sales'      => 'Budi',
        'mode_pajak'      => 'PPN_INCLUDE',
        'dpp_idr'         => 20000000,
        'ppn_idr'         => 2200000,
        'grand_total_idr' => 22200000,
        'bayar_idr'       => 0,
        'sisa_idr'        => 22200000,
        'status_bayar'    => 'UNPAID',
    ],
];

// 2. Status Pajak = PPN
$rPpn = Md_acc_reports_catalog::buildOmsetStatusPajakReport($sample, 'PPN', 'Dari 01 Jan 2027 s/d 31 Jan 2027');
assertSameVal(2, count($rPpn['rows']), 'PPN row count');
assertSameVal(30000000.0, $rPpn['totals']['dpp_idr'], 'PPN total dpp');
assertSameVal(3300000.0, $rPpn['totals']['ppn_idr'], 'PPN total ppn');
assertSameVal(33300000.0, $rPpn['totals']['grand_total_idr'], 'PPN total grand');

// 3. Status Pajak = NON_PPN
$rNon = Md_acc_reports_catalog::buildOmsetStatusPajakReport($sample, 'NON_PPN', 'Dari 01 Jan 2027 s/d 31 Jan 2027');
assertSameVal(1, count($rNon['rows']), 'NON_PPN row count');
assertSameVal('Non-PPN', $rNon['rows'][0]['status_pajak'], 'NON_PPN badge');
assertSameVal(5000000.0, $rNon['totals']['dpp_idr'], 'NON_PPN total dpp');
assertSameVal(0.0, $rNon['totals']['ppn_idr'], 'NON_PPN total ppn');

// 4. Status Pajak = ALL (includes 3 invoices + 2 subtotal rows)
$rAll = Md_acc_reports_catalog::buildOmsetStatusPajakReport($sample, 'ALL', 'Dari 01 Jan 2027 s/d 31 Jan 2027');
assertSameVal(5, count($rAll['rows']), 'ALL row count (3 data + 2 subtotals)');
assertSameVal(35000000.0, $rAll['totals']['dpp_idr'], 'ALL total dpp');
assertSameVal(30000000.0, $rAll['rows'][3]['dpp_idr'], 'ALL subtotal PPN');
assertSameVal(5000000.0, $rAll['rows'][4]['dpp_idr'], 'ALL subtotal Non-PPN');

// 5. Sales = Total Keseluruhan (id_sales = 0)
$rSalesAll = Md_acc_reports_catalog::buildOmsetPerSalesReport($sample, 0, '', 'Dari 01 Jan 2027 s/d 31 Jan 2027');
assertSameVal(2, count($rSalesAll['rows']), 'Sales summary count');
assertSameVal('Budi', $rSalesAll['rows'][0]['nama_sales'], 'Highest omset sales first');
assertSameVal(20000000.0, $rSalesAll['rows'][0]['omset_ppn_idr'], 'Budi omset PPN');
assertSameVal(0.0, $rSalesAll['rows'][0]['omset_non_ppn_idr'], 'Budi omset Non-PPN');
assertSameVal('Andi', $rSalesAll['rows'][1]['nama_sales'], 'Second sales');
assertSameVal(10000000.0, $rSalesAll['rows'][1]['omset_ppn_idr'], 'Andi omset PPN');
assertSameVal(5000000.0, $rSalesAll['rows'][1]['omset_non_ppn_idr'], 'Andi omset Non-PPN');
assertSameVal(35000000.0, $rSalesAll['totals']['dpp_idr'], 'Sales summary grand total DPP');
assertSameVal(3, $rSalesAll['totals']['cnt_inv'], 'Sales summary total faktur');

// 6. Sales = Per Nama Sales (Andi, id_sales = 10)
$rAndi = Md_acc_reports_catalog::buildOmsetPerSalesReport($sample, 10, 'Andi', 'Dari 01 Jan 2027 s/d 31 Jan 2027');
assertSameVal(4, count($rAndi['rows']), 'Andi rows (2 invoices + 2 subtotals)');
assertSameVal(15000000.0, $rAndi['totals']['dpp_idr'], 'Andi total DPP');
assertSameVal(13100000.0, $rAndi['totals']['bayar_idr'], 'Andi total terbayar');
assertSameVal(3000000.0, $rAndi['totals']['sisa_idr'], 'Andi total sisa piutang');

echo "ALL TESTS PASSED (acc_laporan_omset_test)\n";
