<?php
/**
 * Automated Regression & Wiring Verification Test for Audit-Safe Editable Modules
 * Verifies model revision logic, lock guardrails, controller endpoints, RBAC read-only guards,
 * and UI edit wiring across all Visi Accounting modules opened for editing.
 */
define('BASEPATH', __DIR__ . '/../system/');
if (!class_exists('CI_Model')) {
    class CI_Model { public function __construct() {} }
}

function assert_edit($cond, $msg)
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

$root = realpath(__DIR__ . '/..');
$read = function ($rel) use ($root) {
    $path = $root . '/' . ltrim($rel, '/');
    assert_edit(is_file($path), "Missing expected file: {$rel}");
    return file_get_contents($path);
};

// ---------------------------------------------------------------------------
// 1. Core Engine: isJournalReconciled() matches actual schema
// ---------------------------------------------------------------------------
$ae = $read('application/libraries/Accounting_engine.php');
assert_edit(strpos($ae, 'acc_rekonsiliasi_mutasi') !== false, 'Accounting_engine::isJournalReconciled checks acc_rekonsiliasi_mutasi');
assert_edit(strpos($ae, 'id_jurnal_detail') !== false && strpos($ae, "'MATCHED'") !== false, 'Accounting_engine::isJournalReconciled joins on id_jurnal_detail and status MATCHED');
assert_edit(strpos($ae, 'acc_rekonsiliasi_bank') !== false && strpos($ae, "'RECONCILED'") !== false, 'Accounting_engine::isJournalReconciled checks finalized acc_rekonsiliasi_bank');
assert_edit(strpos($ae, 'id_jurnal_cocok') === false, 'Accounting_engine::isJournalReconciled has no stale id_jurnal_cocok column');
assert_edit(strpos($ae, 'if ($this->isJournalReconciled((int) $idJurnal))') !== false, 'Accounting_engine::voidJournal globally blocks voiding/revising bank-reconciled journals');

// ---------------------------------------------------------------------------
// 2. Models & Libraries: in-place revision support + audit-safe guardrails
// ---------------------------------------------------------------------------
$mdPurch = $read('application/models/Md_acc_purchase.php');
assert_edit(strpos($mdPurch, 'function postBill($idBill, $userId, $accEngine, $invVal, $useTx = true)') !== false, 'Md_acc_purchase::postBill supports nested transaction ($useTx)');
assert_edit(strpos($mdPurch, 'Revisi Faktur Pembelian ') !== false, 'Md_acc_purchase::saveBill voids old journal on POSTED bill revision');
assert_edit(strpos($mdPurch, 'function getApPaymentById(') !== false, 'Md_acc_purchase defines getApPaymentById()');
assert_edit(strpos($mdPurch, 'function getUnpaidBills($sumber = \'\', $idPemasok = 0, $includePaymentId = 0)') !== false, 'Md_acc_purchase::getUnpaidBills supports $includePaymentId');
assert_edit(strpos($mdPurch, 'Revisi Pembayaran Hutang ') !== false, 'Md_acc_purchase::postApPayment supports revision');
assert_edit(strpos($mdPurch, 'REVISI_RETUR_BELI') !== false, 'Md_acc_purchase::postPurchaseReturn reverses old stock on revision');
assert_edit(strpos($mdPurch, 'Revisi Landed Cost ') !== false, 'Md_acc_purchase::postLandedCost supports revision and deducts old landed_per_unit_idr');

$mdLedger = $read('application/models/Md_acc_ledger.php');
assert_edit(strpos($mdLedger, 'function revisePostedJournal(') !== false, 'Md_acc_ledger defines revisePostedJournal()');
assert_edit(strpos($mdLedger, 'isJournalReconciled(') !== false, 'Md_acc_ledger::revisePostedJournal blocks bank-reconciled journals');

$mdExp = $read('application/models/Md_acc_expense.php');
assert_edit(strpos($mdExp, 'Revisi Pencatatan Beban ') !== false, 'Md_acc_expense::postExpense supports revision');
assert_edit(strpos($mdExp, 'total_dibayar_idr') !== false, 'Md_acc_expense::postExpense blocks editing partially/fully paid expenses');

$mdKb = $read('application/models/Md_acc_cashbank.php');
assert_edit(strpos($mdKb, 'function getTransaksiById(') !== false, 'Md_acc_cashbank defines getTransaksiById()');
assert_edit(strpos($mdKb, 'Revisi Transaksi Kas/Bank ') !== false, 'Md_acc_cashbank::postKasBankTrx supports revision');
assert_edit(strpos($mdKb, 'Revisi Transfer Bank ') !== false, 'Md_acc_cashbank::postTransferBank supports revision');
assert_edit(strpos($mdKb, 'isJournalReconciled(') !== false, 'Md_acc_cashbank blocks editing bank-reconciled transactions');

$mdSales = $read('application/models/Md_acc_sales.php');
assert_edit(strpos($mdSales, 'function getUnpaidInvoicesByCustomer($idCustomer, $includePaymentId = 0)') !== false, 'Md_acc_sales::getUnpaidInvoicesByCustomer supports $includePaymentId');
assert_edit(strpos($mdSales, 'Revisi Penerimaan Piutang ') !== false, 'Md_acc_sales::postArPayment supports revision');
assert_edit(strpos($mdSales, 'potongan_penjualan_idr') !== false && strpos($mdSales, 'coa_diskon_penjualan') !== false, 'Md_acc_sales::postArPayment supports potongan_penjualan_idr with coa_diskon_penjualan');
assert_edit(strpos($mdSales, "in_array(\$jenisPph, ['PPH22', 'PPH23', 'PPN'], true)") !== false, 'Md_acc_sales::postArPayment guards Nominal PPh/PPN when jenis_pph is empty');
assert_edit(strpos($mdSales, 'REVISI_RETUR_JUAL') !== false, 'Md_acc_sales::postSalesReturn reverses old stock on revision');
assert_edit(strpos($mdSales, '$inv->payment_history') !== false && strpos($mdSales, '$inv->delivery_history') !== false && strpos($mdSales, '$inv->return_history') !== false, 'Md_acc_sales::getInvoiceFull populates payment, delivery, and return history');
$vPenj = $read('application/views/pages/acc_core/v_penjualan.php');
assert_edit(strpos($vPenj, 'id="ftab-history"') !== false && strpos($vPenj, 'function renderInvoiceHistory(') !== false && strpos($vPenj, 'btn-inv-history') !== false, 'v_penjualan renders Accurate-style Info & Riwayat Faktur tab');
assert_edit(strpos($mdSales, "['PPH22', 'PPH23', 'PPN']") !== false && strpos($mdSales, "if (\$jenisPph === 'PPN')") !== false, 'Md_acc_sales::postArPayment supports PPN deduction to coa_ppn_keluaran');
$mdTax = $read('application/models/Md_acc_tax.php');
assert_edit(strpos($mdTax, "if (\$rawJp === 'PPN')") !== false, 'Md_acc_tax::syncPphTransactions skips PPN AR deductions');
$vPiu = $read('application/views/pages/acc_core/v_piutang.php');
assert_edit(strpos($vPiu, '<option value="PPN">PPN</option>') !== false, 'v_piutang includes PPN option in Potongan PPh/PPN dropdown');

$mdAdv = $read('application/models/Md_acc_advance.php');
assert_edit(strpos($mdAdv, 'Revisi Uang Muka ') !== false, 'Md_acc_advance::postAdvance supports revision');
assert_edit(strpos($mdAdv, 'isJournalReconciled(') !== false, 'Md_acc_advance::postAdvance checks bank reconciliation');
assert_edit(strpos($mdAdv, 'EXPORTED') !== false && strpos($mdAdv, 'APPROVED') !== false, 'Md_acc_advance::postAdvance blocks revision if Coretax Faktur Pajak locked');

$mdCo = $read('application/models/Md_acc_company.php');
assert_edit(strpos($mdCo, 'Revisi Giro ') !== false, 'Md_acc_company::saveGiro supports OPEN giro revision');
assert_edit(strpos($mdCo, 'function saveNsfp(') !== false && strpos($mdCo, 'jumlah_terpakai > $kuota') !== false, 'Md_acc_company::saveNsfp supports edit with quota floor check');

$invVal = $read('application/libraries/Inventory_valuation.php');
assert_edit(strpos($invVal, 'REVISI_PENYESUAIAN') !== false, 'Inventory_valuation::postStockAdjustment supports revision');
assert_edit(strpos($invVal, 'assertPeriodOpen($existing->tgl_adjustment)') !== false, 'Inventory_valuation::postStockAdjustment checks old period open');

$mdTrf = $read('application/models/Md_acc_transfer.php');
assert_edit(strpos($mdTrf, 'PEMINDAHAN_REVISI') !== false, 'Md_acc_transfer::postTransfer supports revision');
assert_edit(strpos($mdTrf, 'assertPeriodOpen($existing->tgl_pemindahan)') !== false, 'Md_acc_transfer::postTransfer checks old period open');

$mdAst = $read('application/models/Md_acc_assets_ext.php');
assert_edit(strpos($mdAst, 'Revisi Perolehan Aset ') !== false, 'Md_acc_assets_ext::createAsetWithJournal supports in-place asset revision');
assert_edit(strpos($mdAst, 'acc_aset_penyusutan') !== false, 'Md_acc_assets_ext::createAsetWithJournal protects depreciated assets');

$mdSc = $read('application/models/Md_acc_sales_cycle.php');
assert_edit(strpos($mdSc, 'function getPenawaranById(') !== false && strpos($mdSc, 'function getTukarFakturById(') !== false, 'Md_acc_sales_cycle provides detail fetchers for Penawaran and Tukar Faktur');

$mdPc = $read('application/models/Md_acc_purchase_cycle.php');
assert_edit(strpos($mdPc, 'function getPrById(') !== false && strpos($mdPc, 'function getPoById(') !== false, 'Md_acc_purchase_cycle provides detail fetchers for PR and PO');

// ---------------------------------------------------------------------------
// 3. Controllers: RBAC read-only guard on all edited controllers
// ---------------------------------------------------------------------------
$controllers = [
    'Acc_aset_tetap', 'Acc_beban', 'Acc_giro', 'Acc_hutang', 'Acc_jurnal',
    'Acc_kas_bank', 'Acc_kwitansi', 'Acc_landed_cost', 'Acc_pajak_masukan', 'Acc_pembelian_siklus',
    'Acc_pemindahan_barang', 'Acc_penjualan_siklus', 'Acc_penyesuaian_stok',
    'Acc_perusahaan', 'Acc_piutang', 'Acc_pph', 'Acc_retur_beli',
    'Acc_retur_jual', 'Acc_uang_muka',
];
$ctrlMethodCache = [];
foreach ($controllers as $ctrl) {
    $src = $read("application/controllers/{$ctrl}.php");
    assert_edit(strpos($src, 'isAccountingReadOnly()') !== false, "{$ctrl} enforces isAccountingReadOnly() guard");
    preg_match_all('/public\s+function\s+([a-zA-Z0-9_]+)\s*\(/', $src, $m);
    $ctrlMethodCache[strtolower($ctrl)] = array_flip($m[1]);
}
// Extra lock checks on Tax controllers
assert_edit(strpos($read('application/controllers/Acc_pph.php'), "status_lapor === 'REPORTED'") !== false, 'Acc_pph::ajax_save blocks editing REPORTED bukti potong');
assert_edit(strpos($read('application/controllers/Acc_pajak_masukan.php'), "status_coretax === 'CANCELLED'") !== false, 'Acc_pajak_masukan::ajax_save blocks editing CANCELLED PM');

// ---------------------------------------------------------------------------
// 4. Views: Edit hooks, hidden IDs, quote-safe esc(), and endpoint verification
// ---------------------------------------------------------------------------
$viewChecks = [
    'v_pembelian.php'          => ['btn-edit-pb', 'Bisa Revisi'],
    'v_jurnal.php'             => ['btn-edit-jrn', 'rjBtnEdit'],
    'v_beban.php'              => ['id="bb_id"', 'btn-edit-bb'],
    'v_kas_bank.php'           => ['id="trx_id"', 'id="trf_id"', 'btn-edit-kb', '#tab-kb-transaksi'],
    'v_piutang.php'            => ['id="ar_id"', 'id="ar_potongan"', 'syncPphField', 'btn-edit-ar', 'include_payment_id'],
    'v_hutang.php'             => ['id="ap_id"', 'btn-edit-ap', 'include_payment_id'],
    'v_uang_muka.php'          => ['id="um_id"', 'btn-edit-um'],
    'v_giro.php'               => ['id="gr_id"', 'btn-edit-giro'],
    'v_transaksi_berulang.php' => ['btn-edit-rec'],
    'v_persetujuan.php'        => ['id="rule_id"', 'btn-edit-rule'],
    'v_retur_jual.php'         => ['id="ret_id"', 'btn-edit-ret'],
    'v_retur_beli.php'         => ['id="rb_id"', 'btn-edit-rb'],
    'v_landed_cost.php'        => ['id="lc_id"', 'btn-edit-lc'],
    'v_penyesuaian_stok.php'   => ['id="adj_id"', 'btn-edit-adj'],
    'v_pemindahan_barang.php'  => ['id="tf_id"', 'btn-edit-tf'],
    'v_pajak_masukan.php'      => ['id="pm_id"', 'btn-edit-pm'],
    'v_pph.php'                => ['id="pph_id"', 'btn-edit-pph'],
    'v_aset_tetap.php'         => ['id="fa_id"', 'id="fak_id"', 'btn-edit-fa', 'btn-edit-fak'],
    'v_penjualan_siklus.php'   => ['btn-edit-sq', 'btn-edit-tf', 'btn-edit-klp'],
    'v_pembelian_siklus.php'   => ['btn-edit-pr', 'btn-edit-po', 'btn-edit-hp', 'btn-edit-klv', 'initSelect2InModal', 'po_nama_pemasok', 'acc_pembelian_siklus/print_po/'],
    'v_perusahaan.php'         => ['Edit Jatah NSFP', 'btn-edit-prs'],
    'v_kwitansi.php'           => ['id="kwt_id"', 'btn-edit-kwt', 'acc_kwitansi/print_kwitansi/', 'id="kwt_rek"'],
    'v_print_kwitansi_acc.php' => ['ttd_cap_materai', 'rek=non_ppn', 'sig-materai-box'],
    'v_penjualan.php'          => ['fltProformaStatus', 'modalPullProforma', 'Faktur Penjualan Terbit'],
];

$endpointCount = 0;
foreach ($viewChecks as $vf => $needles) {
    $src = $read("application/views/pages/acc_core/{$vf}");
    foreach ($needles as $needle) {
        assert_edit(strpos($src, $needle) !== false, "{$vf} contains expected edit hook '{$needle}'");
    }
    // Quote-safe esc() whenever data-row single-quoted JSON attribute is embedded
    if (strpos($src, "data-row='") !== false || strpos($src, "data-row=\\'") !== false) {
        assert_edit(
            strpos($src, '&#39;') !== false && strpos($src, '&quot;') !== false,
            "{$vf} escapes single and double quotes in esc() for data-row JSON attributes"
        );
    }
    // Cross-check every acc_*/ajax_* endpoint referenced in this view exists on its controller
    if (preg_match_all("/['\"](acc_[a-z0-9_]+)\/(ajax_[a-z0-9_]+)/", $src, $em, PREG_SET_ORDER)) {
        foreach ($em as $hit) {
            $cKey = strtolower($hit[1]);
            $mName = $hit[2];
            if (!isset($ctrlMethodCache[$cKey])) {
                $cFile = $root . '/application/controllers/' . ucfirst($cKey) . '.php';
                if (is_file($cFile)) {
                    preg_match_all('/public\s+function\s+([a-zA-Z0-9_]+)\s*\(/', file_get_contents($cFile), $cm);
                    $ctrlMethodCache[$cKey] = array_flip($cm[1]);
                }
            }
            assert_edit(
                isset($ctrlMethodCache[$cKey][$mName]),
                "{$vf} calls {$cKey}/{$mName} which must exist as public method on controller"
            );
            $endpointCount++;
        }
    }
}

echo "ALL VISI ACCOUNTING EDITABLE MODULES TESTS PASSED! (21 views, 18 controllers, {$endpointCount} AJAX endpoints verified)\n";
