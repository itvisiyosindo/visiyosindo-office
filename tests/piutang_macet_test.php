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

// 1. resolveDueDate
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

// 3. initialApprovalStatus
assertEq(Md_piutang_macet::initialApprovalStatus('ACCOUNTING'), 'APPROVED', 'accounting auto-ACC');
assertEq(Md_piutang_macet::initialApprovalStatus('ADMIN'), 'APPROVED', 'admin auto-ACC');
assertEq(Md_piutang_macet::initialApprovalStatus('MARKETING'), 'PENDING', 'marketing needs ACC');
assertEq(Md_piutang_macet::initialApprovalStatus('CRO'), 'PENDING', 'cro needs ACC');
assertEq(Md_piutang_macet::initialApprovalStatus('LEGAL'), 'PENDING', 'legal needs ACC');

echo "ALL TESTS PASSED\n";
