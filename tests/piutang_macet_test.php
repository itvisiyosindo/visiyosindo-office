<?php
// Self-check unit test untuk helper murni Md_piutang_macet
define('BASEPATH', __DIR__ . '/');
if (!class_exists('CI_Model')) {
    class CI_Model { public function __construct() {} }
}

require_once __DIR__ . '/../application/models/Md_piutang_macet.php';

function assertEq($actual, $expected, $label)
{
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL [{$label}]: expected " . var_export($expected, true) . ", got " . var_export($actual, true) . "\n");
        exit(1);
    }
}

// 1. resolveDueDate (migrasi legacy)
assertEq(Md_piutang_macet::resolveDueDate('2026-10-15', '2026-09-15', 'NET 30', 30), '2026-10-15', 'explicit due date');
assertEq(Md_piutang_macet::resolveDueDate(null, '2026-10-01', 'Tempo 45 Hari', 30), '2026-11-15', 'syarat hari fallback');
assertEq(Md_piutang_macet::resolveDueDate('', '2026-10-01', 'NET 14', 30), '2026-10-15', 'NET N fallback');
assertEq(Md_piutang_macet::resolveDueDate('', '2026-10-01', 'Cash / COD', 30), '2026-10-01', 'COD fallback');
assertEq(Md_piutang_macet::resolveDueDate('', '2026-10-01', '', 60), '2026-11-30', 'customer termin fallback');
assertEq(Md_piutang_macet::resolveDueDate('', '2026-10-01', '', 0), '2026-10-31', 'default 30 hari fallback');

// 2. parseNominal & resolveSisaPiutangIdr
assertEq(Md_piutang_macet::parseNominal('Rp 12.500.000'), 12500000.0, 'parse rupiah dots');
assertEq(Md_piutang_macet::parseNominal('1.250.000,50'), 1250000.5, 'parse rupiah decimals');

$accRow = (object) ['grand_total_dec' => 1000.0, 'sisa_piutang_dec' => 400.0, 'kurs' => 15000.0];
assertEq(Md_piutang_macet::resolveSisaPiutangIdr($accRow), 6000000.0, 'accounting FX sisa');

$legacyRow = (object) ['grand_total_dec' => 0, 'total_keseluruhan' => '2.500.000'];
assertEq(Md_piutang_macet::resolveSisaPiutangIdr($legacyRow), 2500000.0, 'legacy invoice fallback');

// 3. computePaymentSummary (DP awal + bukti APPROVED, persentase terbayar, status)
assertEq(
    Md_piutang_macet::computePaymentSummary(10000000, 0),
    ['total_terbayar' => 0.0, 'sisa_piutang' => 10000000.0, 'persen_terbayar' => 0.0, 'status_piutang' => 'BELUM_LUNAS'],
    'unpaid summary'
);
assertEq(
    Md_piutang_macet::computePaymentSummary(10000000, 3500000),
    ['total_terbayar' => 3500000.0, 'sisa_piutang' => 6500000.0, 'persen_terbayar' => 35.0, 'status_piutang' => 'CICIL'],
    'partial payment summary'
);
assertEq(
    Md_piutang_macet::computePaymentSummary(185000000, 21583333, 55500000),
    ['total_terbayar' => 77083333.0, 'sisa_piutang' => 107916667.0, 'persen_terbayar' => 41.7, 'status_piutang' => 'CICIL'],
    'DP 30% + 1st installment summary'
);
assertEq(
    Md_piutang_macet::computePaymentSummary(10000000, 10000000),
    ['total_terbayar' => 10000000.0, 'sisa_piutang' => 0.0, 'persen_terbayar' => 100.0, 'status_piutang' => 'LUNAS'],
    'exact paid summary'
);
assertEq(
    Md_piutang_macet::computePaymentSummary(10000000, 12000000),
    ['total_terbayar' => 12000000.0, 'sisa_piutang' => 0.0, 'persen_terbayar' => 100.0, 'status_piutang' => 'LUNAS'],
    'overpaid clamps sisa to zero'
);

// 4. initialApprovalStatus (semua peran wajib klik ACC)
assertEq(Md_piutang_macet::initialApprovalStatus('ACCOUNTING'), 'PENDING', 'accounting needs explicit ACC');
assertEq(Md_piutang_macet::initialApprovalStatus('FINANCE'), 'PENDING', 'finance needs explicit ACC');
assertEq(Md_piutang_macet::initialApprovalStatus('ADMIN'), 'PENDING', 'admin needs explicit ACC');
assertEq(Md_piutang_macet::initialApprovalStatus('ADMIN_VISILAB'), 'PENDING', 'admin visilab needs ACC');
assertEq(Md_piutang_macet::initialApprovalStatus('MARKETING'), 'PENDING', 'marketing needs ACC');
assertEq(Md_piutang_macet::initialApprovalStatus('CRO'), 'PENDING', 'cro needs ACC');
assertEq(Md_piutang_macet::initialApprovalStatus('LEGAL'), 'PENDING', 'legal needs ACC');

// 5. buildCroNotifMessage
$msg = Md_piutang_macet::buildCroNotifMessage('Syarifah', [
    (object) ['nama_customer' => 'RS Medika', 'no_invoice' => 'INV/001', 'jadwal_bayar' => '2026-12-15', 'overdue_days' => 0, 'sisa_piutang_idr' => 5000000],
    (object) ['nama_customer' => 'Klinik Sehat', 'no_invoice' => 'INV/002', 'jadwal_bayar' => '2026-12-01', 'overdue_days' => 14, 'sisa_piutang_idr' => 2500000],
], 'https://office.visiyosindo.id/piutang_macet');
assertEq(strpos($msg, '2 invoice') !== false, true, 'notif count');
assertEq(strpos($msg, 'Rp 7.500.000') !== false, true, 'notif total nominal');
assertEq(strpos($msg, 'Jatuh Tempo Hari Ini') !== false, true, 'notif due today label');
assertEq(strpos($msg, 'Terlambat 14 hari') !== false, true, 'notif overdue label');

// 6. normalizeBuktiLink (opsional, hanya http/https)
assertEq(Md_piutang_macet::normalizeBuktiLink(''), null, 'empty link allowed');
assertEq(Md_piutang_macet::normalizeBuktiLink('   '), null, 'whitespace link allowed');
assertEq(Md_piutang_macet::normalizeBuktiLink('https://drive.google.com/file/d/abc123/view'), 'https://drive.google.com/file/d/abc123/view', 'valid drive link');
assertEq(Md_piutang_macet::normalizeBuktiLink('javascript:alert(1)'), false, 'reject javascript scheme');
assertEq(Md_piutang_macet::normalizeBuktiLink('ftp://example.com/a.pdf'), false, 'reject non-http scheme');

// 7. buildRemarkMarketingNotifMessage
$remarkMsg = Md_piutang_macet::buildRemarkMarketingNotifMessage(
    (object) [
        'nama_customer'    => 'RS Medika',
        'no_invoice'       => 'INV/2026/001',
        'nama_marketing'   => 'Budi',
        'jadwal_bayar'     => '2026-12-10',
        'overdue_days'     => 20,
        'sisa_piutang_idr' => 15000000,
    ],
    'Customer janji transfer minggu depan',
    'Syarifah',
    'CRO',
    '2027-01-05',
    'https://office.visiyosindo.id/piutang_macet'
);
assertEq(strpos($remarkMsg, '*UPDATE REMARKS TRACKING PIUTANG*') !== false, true, 'remark notif header');
assertEq(strpos($remarkMsg, 'RS Medika') !== false, true, 'remark notif customer');
assertEq(strpos($remarkMsg, 'INV/2026/001') !== false, true, 'remark notif invoice');
assertEq(strpos($remarkMsg, 'Rp 15.000.000') !== false, true, 'remark notif sisa');
assertEq(strpos($remarkMsg, 'Terlambat 20 hari') !== false, true, 'remark notif overdue');
assertEq(strpos($remarkMsg, 'Customer janji transfer minggu depan') !== false, true, 'remark notif body');
assertEq(strpos($remarkMsg, '05-01-2027') !== false, true, 'remark notif tgl janji');
assertEq(strpos($remarkMsg, 'Syarifah (CRO)') !== false, true, 'remark notif author');

$remarkMsgNoJanji = Md_piutang_macet::buildRemarkMarketingNotifMessage(
    (object) ['nama_customer' => 'Klinik A', 'no_invoice' => 'INV/002', 'jadwal_bayar' => '2027-02-01', 'overdue_days' => -10, 'sisa_piutang' => 1000000],
    'Sudah dihubungi via WA',
    'Andi',
    'MARKETING'
);
assertEq(strpos($remarkMsgNoJanji, 'Tgl Janji Bayar') === false, true, 'remark notif omits empty tgl janji');
assertEq(strpos($remarkMsgNoJanji, 'Belum Jatuh Tempo') !== false, true, 'remark notif not yet due');

$remarkLegal = Md_piutang_macet::buildRemarkMarketingNotifMessage(
    (object) ['nama_customer' => 'JMD GRAFIKA', 'no_invoice' => '2016.018', 'jadwal_bayar' => '2016-08-27', 'overdue_days' => 3777, 'sisa_piutang' => 1327000],
    'Dilimpahkan ke Legal untuk tindak lanjut somasi',
    'Yola',
    'CRO',
    '',
    'https://office.visiyosindo.id/piutang_macet',
    true
);
assertEq(strpos($remarkLegal, '*PELIMPAHAN PIUTANG KE LEGAL*') !== false, true, 'remark legal header');
assertEq(strpos($remarkLegal, 'DILIMPAHKAN KE LEGAL') !== false, true, 'remark legal status');

// 8. computeSummaryPercentages (sesuai DASHBOARD TOTAL PIUTANG)
$sumCalc = Md_piutang_macet::computeSummaryPercentages([
    'total_penjualan_aktif'     => 200000000.0,
    'total_pembayaran_diterima' => 100000000.0,
    'total_piutang_count'       => 10,
    'total_piutang_nominal'     => 100000000.0,
    'total_macet_count'         => 4,
    'total_macet_nominal'       => 35000000.0,
    'kritis_90_count'           => 1,
    'kritis_90_nominal'         => 12500000.0,
]);
assertEq($sumCalc['pembayaran_pct'], 50.0, 'pembayaran percentage');
assertEq($sumCalc['macet_penjualan_pct'], 17.5, 'macet from penjualan percentage');
assertEq($sumCalc['macet_pct'], 40.0, 'macet invoice percentage');
assertEq($sumCalc['kritis_90_pct'], 10.0, 'kritis >90d invoice percentage');
assertEq($sumCalc['macet_nominal_pct'], 35.0, 'macet nominal percentage');
assertEq($sumCalc['belum_jt_nominal_pct'], 65.0, 'belum JT nominal percentage');
assertEq($sumCalc['kritis_90_nominal_pct'], 12.5, 'kritis >90d nominal percentage');

$sumZero = Md_piutang_macet::computeSummaryPercentages([
    'total_penjualan_aktif'     => 0.0,
    'total_pembayaran_diterima' => 0.0,
    'total_piutang_count'       => 0,
    'total_piutang_nominal'     => 0.0,
    'total_macet_count'         => 0,
    'total_macet_nominal'       => 0.0,
    'kritis_90_count'           => 0,
    'kritis_90_nominal'         => 0.0,
]);
assertEq($sumZero['pembayaran_pct'], 0.0, 'zero active safe pembayaran pct');
assertEq($sumZero['macet_pct'], 0.0, 'zero active safe macet pct');
assertEq($sumZero['kritis_90_pct'], 0.0, 'zero active safe kritis pct');

// 9. parseExcelDate & parseRekapRow
assertEq(Md_piutang_macet::parseExcelDate(46383), '2026-12-27', 'excel serial date');
assertEq(Md_piutang_macet::parseExcelDate('28/12/2026'), '2026-12-28', 'd/m/Y date');
$parsedCicil = Md_piutang_macet::parseRekapRow([
    'A'      => "\tVYM.2025.N-0032",
    'B'      => 45895,
    'C'      => '010 BATAM SENTRA.pdf',
    'C_LINK' => 'https://drive.google.com/file/d/xyz/view',
    'D'      => 'Batam Sentra Diagnostika',
    'E'      => 'TAMRIN',
    'F'      => 'CICILAN',
    'G'      => 12,
    'H'      => 420000000,
    'I'      => 126000000,
    'J'      => 24500000,
    'K'      => 7,
    'L'      => 171500000,
    'P'      => 46078,
    'W'      => 'Sudah FU ke customer',
    'AA'     => 'MASIH FU CRO',
]);
assertEq($parsedCicil['no_invoice'], 'VYM.2025.N-0032', 'rekap trim invoice');
assertEq($parsedCicil['skema_bayar'], 'DP_CICILAN', 'rekap skema cicilan');
assertEq($parsedCicil['tenor_cicilan'], 12, 'rekap tenor');
assertEq($parsedCicil['nominal_dp'], 126000000.0, 'rekap dp');
assertEq($parsedCicil['cicilan_diterima'], 171500000.0, 'rekap cicilan diterima');
assertEq($parsedCicil['link_dokumen'], 'https://drive.google.com/file/d/xyz/view', 'rekap hyperlink');
assertEq(strpos($parsedCicil['remark_text'], '[FU CRO] Sudah FU ke customer') !== false, true, 'rekap remark');

assertEq(Md_piutang_macet::parseRekapRow(['A' => '', 'D' => 'Test', 'H' => 1000]), null, 'rekap skip empty invoice');

echo "ALL TESTS PASSED\n";
