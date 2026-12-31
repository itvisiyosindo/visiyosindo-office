<?php
define('BASEPATH', __DIR__ . '/../');
if (!class_exists('CI_Model')) {
    class CI_Model {}
}
require_once __DIR__ . '/../application/models/Md_acc_core.php';

function assert_coa($cond, $msg)
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

// 1. Sequential next code under parent with existing siblings (1-1100 -> 1-1106)
$n1 = Md_acc_core::computeNextChildCode('1-1100', ['1-1101', '1-1102', '1-1105'], ['1-1100', '1-1101', '1-1102', '1-1105']);
assert_coa($n1 === '1-1106', 'Next sibling under 1-1100 is 1-1106 (got ' . $n1 . ')');

// 2. Sequential under 6-0000 with existing 6-1007 -> 6-1008
$n2 = Md_acc_core::computeNextChildCode('6-0000', ['6-1001', '6-1007'], ['6-0000', '6-1001', '6-1007']);
assert_coa($n2 === '6-1008', 'Next sibling under 6-0000 is 6-1008 (got ' . $n2 . ')');

// 3. First child under header ending in 0 (1-1400 -> 1-1401)
$n3 = Md_acc_core::computeNextChildCode('1-1400', [], ['1-1400']);
assert_coa($n3 === '1-1401', 'First child under 1-1400 is 1-1401 (got ' . $n3 . ')');

// 4. First child under non-zero ending account (1-1105 -> 1-1105.01)
$n4 = Md_acc_core::computeNextChildCode('1-1105', [], ['1-1105']);
assert_coa($n4 === '1-1105.01', 'Sub-child under 1-1105 is 1-1105.01 (got ' . $n4 . ')');

// 5. Collision avoidance skips already-taken codes
$n5 = Md_acc_core::computeNextChildCode('1-1100', ['1-1105'], ['1-1106', '1-1107']);
assert_coa($n5 === '1-1108', 'Collision skips 1-1106 & 1-1107 to 1-1108 (got ' . $n5 . ')');

// 6. Batch sequential simulation (3 blank rows under 1-1100 -> 1-1106, 1-1107, 1-1108)
$used = ['1-1100', '1-1105'];
$sibs = ['1-1105'];
$gen  = [];
for ($i = 0; $i < 3; $i++) {
    $c = Md_acc_core::computeNextChildCode('1-1100', $sibs, $used);
    $gen[] = $c;
    $used[] = $c;
    $sibs[] = $c;
}
assert_coa($gen === ['1-1106', '1-1107', '1-1108'], 'Batch generates 1-1106, 1-1107, 1-1108');

// 7. Header group siblings (ratusan +100): 1-1000 with 1-1100..1-1500 -> 1-1600 (NOT 1-1506!)
$nHdr100 = Md_acc_core::computeNextChildCode('1-1000', ['1-1100', '1-1200', '1-1300', '1-1400', '1-1500'], ['1-1000', '1-1100', '1-1500', '1-1501', '1-1505'], true);
assert_coa($nHdr100 === '1-1600', 'Next group under 1-1000 is 1-1600 (got ' . $nHdr100 . ')');

// 8. Top-level group siblings (ribuan +1000): 1-0000 with 1-1000, 1-2000 -> 1-3000
$nHdr1000 = Md_acc_core::computeNextChildCode('1-0000', ['1-1000', '1-2000'], ['1-0000', '1-1000', '1-2000'], true);
assert_coa($nHdr1000 === '1-3000', 'Next group under 1-0000 is 1-3000 (got ' . $nHdr1000 . ')');

// 9. Wiring check for bulk delete selected COA (including Sistem) & Kode Mapping Accurate in template
$vCoa = file_get_contents(__DIR__ . '/../application/views/pages/acc_core/v_coa.php');
$cCoa = file_get_contents(__DIR__ . '/../application/controllers/Acc_coa.php');
assert_coa(strpos($vCoa, 'btnBulkDelCoa') !== false && strpos($vCoa, 'acc_coa/ajax_bulk_delete') !== false, 'v_coa exposes bulk delete selected button');
assert_coa(strpos($cCoa, 'function ajax_bulk_delete') !== false, 'Acc_coa implements ajax_bulk_delete');
assert_coa(strpos($cCoa, 'Kode Mapping Accurate') !== false, 'Acc_coa template & export include Kode Mapping Accurate');
assert_coa(strpos($cCoa, 'Akun sistem bawaan tidak boleh dihapus') === false, 'Sistem COA accounts can now be deleted when unused in journals');

echo "ALL COA AUTO-NUMBER TESTS PASSED!\n";
