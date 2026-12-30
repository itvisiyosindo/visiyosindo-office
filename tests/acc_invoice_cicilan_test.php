<?php
define('BASEPATH', __DIR__ . '/../');
if (!class_exists('CI_Model')) {
    class CI_Model {}
}
require_once __DIR__ . '/../application/models/Md_acc_sales.php';

function assert_cicil($cond, $msg)
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

// 1. Safe month addition clamps end-of-month (Jan 31 + 1 month -> Feb 28 / Feb 29)
assert_cicil(Md_acc_sales::addMonthsSafe('2027-01-31', 1) === '2027-02-28', 'Jan 31 2027 + 1m -> Feb 28 2027');
assert_cicil(Md_acc_sales::addMonthsSafe('2028-01-31', 1) === '2028-02-29', 'Leap year Jan 31 2028 + 1m -> Feb 29 2028');
assert_cicil(Md_acc_sales::addMonthsSafe('2027-01-15', 11) === '2027-12-15', 'Jan 15 + 11m -> Dec 15');

// 2. 12x installment schedule sums exactly to total (IDR rounding remainder absorbed in termin 12)
$sch = Md_acc_sales::buildInstallmentSchedule(10000000, 12, '2027-01-31', true);
assert_cicil(count($sch) === 12, '12 installments generated');
assert_cicil($sch[0]['tgl_jatuh_tempo'] === '2027-01-31', 'Termin 1 due Jan 31');
assert_cicil($sch[1]['tgl_jatuh_tempo'] === '2027-02-28', 'Termin 2 due Feb 28');
assert_cicil($sch[11]['tgl_jatuh_tempo'] === '2027-12-31', 'Termin 12 due Dec 31');
$sum = array_sum(array_column($sch, 'nominal_orig'));
assert_cicil((int) round($sum) === 10000000, 'Sum of 12 installments equals exact 10,000,000 (got ' . $sum . ')');

// 3. FIFO payment allocation across 12 installments
$alloc = Md_acc_sales::allocatePaymentsToInstallments($sch, 2000000, '2027-04-05');
assert_cicil($alloc[0]['status_termin'] === 'LUNAS', 'Termin 1 LUNAS');
assert_cicil($alloc[1]['status_termin'] === 'LUNAS', 'Termin 2 LUNAS');
assert_cicil($alloc[2]['status_termin'] === 'JATUH TEMPO' && $alloc[2]['terbayar_orig'] > 0, 'Termin 3 partially paid & past due -> JATUH TEMPO');
assert_cicil($alloc[3]['status_termin'] === 'BELUM JT' && $alloc[3]['terbayar_orig'] == 0, 'Termin 4 future unpaid -> BELUM JT');

$allocPart = Md_acc_sales::allocatePaymentsToInstallments($sch, 2000000, '2027-03-10');
assert_cicil($allocPart[2]['status_termin'] === 'SEBAGIAN', 'Termin 3 partially paid before due date -> SEBAGIAN');

echo "ALL INVOICE CICILAN / INSTALLMENT TESTS PASSED!\n";
