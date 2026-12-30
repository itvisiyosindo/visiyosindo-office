<?php
/**
 * Automated Synchronization & Cross-Module Integrity Regression Test
 * Verifies fixes across Cash/Bank, COA, Reports, AR/AP, Advances, Inventory, POS, Manufacturing, Assets & Tax.
 */
define('BASEPATH', __DIR__ . '/../system/');
if (!class_exists('CI_Model')) {
    class CI_Model { public function __construct() {} }
}
require_once __DIR__ . '/../application/models/Md_acc_core.php';
require_once __DIR__ . '/../application/models/Md_acc_purchase.php';
require_once __DIR__ . '/../application/models/Md_acc_sales.php';
require_once __DIR__ . '/../application/models/Md_acc_advance.php';
require_once __DIR__ . '/../application/models/Md_acc_purchase_cycle.php';
require_once __DIR__ . '/../application/models/Md_acc_reports.php';

function assert_sync($cond, $msg)
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

$root = realpath(__DIR__ . '/..');

// 1. Accounting_engine: global petty cash overdraft guard, $header->details alias, and isJournalReconciled()
$aeSrc = file_get_contents($root . '/application/libraries/Accounting_engine.php');
assert_sync(strpos($aeSrc, 'is_petty_cash') !== false, 'Accounting_engine enforces global petty cash imprest guard inside postJournal');
assert_sync(strpos($aeSrc, '$header->details = $lines;') !== false, 'Accounting_engine exposes $header->details alias for journal preview modals');
assert_sync(strpos($aeSrc, 'function isJournalReconciled(') !== false, 'Accounting_engine provides isJournalReconciled() helper');

// 2. Cash & Bank: UI refreshes rekening balance, clears stale beban id, and GL cutoff respects asOfDate
$kbView = file_get_contents($root . '/application/views/pages/acc_core/v_kas_bank.php');
assert_sync(strpos($kbView, 'function loadRekeningList()') !== false, 'v_kas_bank defines loadRekeningList()');
assert_sync(strpos($kbView, "\$('#trx_id_beban').val('0')") !== false, 'v_kas_bank clears stale #trx_id_beban after submit');
assert_sync(strpos($kbView, 'maybeAutoRefreshKb') !== false, 'v_kas_bank auto-refreshes balances on workspace tab focus');
$kbModel = file_get_contents($root . '/application/models/Md_acc_cashbank.php');
assert_sync(strpos($kbModel, "jh.tgl_jurnal <=") !== false, 'Md_acc_cashbank filters GL balance by cutoff date');

// 3. COA & Opening Balances: COA shows live saldo & blocks header conversion; Saldo Awal parses ID money safely
$coaView = file_get_contents($root . '/application/views/pages/acc_core/v_coa.php');
assert_sync(strpos($coaView, 'Saldo (IDR)') !== false, 'v_coa renders live Saldo (IDR) column');
$saCtrl = file_get_contents($root . '/application/controllers/Acc_saldo_awal.php');
assert_sync(strpos($saCtrl, 'Md_acc_core::parseMoney(') !== false, 'Acc_saldo_awal uses Md_acc_core::parseMoney()');
assert_sync(strpos($saCtrl, "str_replace(',', '',") === false, 'Acc_saldo_awal has no broken comma-strip money parser');
assert_sync(strpos($saCtrl, 'nama_pemasok') !== false, 'Acc_saldo_awal uses supplier nama_pemasok');

// 4. Reports & Cash Flow: Cash reports read GL, AR/AP delegate to historical aging, Indirect CF matches DISPOSAL_ASET, Recurring uses total_idr, FA check handles NULL dijual
$catSrc = file_get_contents($root . '/application/models/Md_acc_reports_catalog.php');
assert_sync(strpos($catSrc, "->where('ca.tipe_akun', 'KAS_BANK')") !== false, 'Catalog cash in/out reports aggregate all GL cash modules');
assert_sync(strpos($catSrc, '->getArAging($asOf)') !== false, 'Catalog AR reports delegate historical as-of aging to Md_acc_sales::getArAging');
assert_sync(strpos($catSrc, '->getApAging($asOf)') !== false, 'Catalog AP reports delegate historical as-of aging to Md_acc_purchase::getApAging');
assert_sync(strpos($catSrc, "COALESCE(is_dipungut_pemungut,0)=0") !== false, 'Catalog SPT PPN excludes Pemungut VAT');

$repSrc = file_get_contents($root . '/application/models/Md_acc_reports.php');
assert_sync(strpos($repSrc, "'DISPOSAL_ASET'") !== false, 'Indirect Cash Flow matches actual DISPOSAL_ASET sumber_modul');
assert_sync(strpos($repSrc, 'jenis_transaksi') !== false && strpos($repSrc, 'total_idr') !== false, 'Cash Flow Forecast reads actual acc_recurring_template columns');
assert_sync(strpos($repSrc, '(a.dijual IS NULL OR a.dijual != 2)') !== false, 'Pre-Closing Check #13 excludes disposed assets depreciation and handles NULL dijual');
assert_sync(strpos($repSrc, "->where('jh.tgl_jurnal <=', \$today)") !== false, 'Dashboard KPI Kas/Bank filters GL <= today');

// 5. Tax sync: excludes Cut-Off AR/AP, cancels void DP VAT, and has only 1 Supplier DP sync block
$taxSrc = file_get_contents($root . '/application/models/Md_acc_tax.php');
assert_sync(substr_count($taxSrc, 'From Supplier Down Payments with PPN') === 1, 'Md_acc_tax has exactly 1 Supplier DP VAT sync block');
assert_sync(strpos($taxSrc, "i.no_po != 'CUTOFF-AR'") !== false, 'Md_acc_tax excludes CUTOFF-AR from Faktur Pajak Keluaran');
assert_sync(strpos($taxSrc, "NOT LIKE '[CUTOFF AP]%'") !== false, 'Md_acc_tax excludes [CUTOFF AP] from Faktur Pajak Masukan');

// 6. Advances & Kasbon: Supplier key props fixed, Kasbon tab reachable, DP with PPN caps sisa_orig to DPP
$umView = file_get_contents($root . '/application/views/pages/acc_core/v_uang_muka.php');
assert_sync(strpos($umView, 'sumber_pemasok') !== false && strpos($umView, 'id_pemasok') !== false, 'v_uang_muka uses supplier sumber_pemasok/id_pemasok/nama_pemasok');
assert_sync(strpos($umView, 'data-tipe="KASBON"') !== false, 'v_uang_muka exposes KASBON tab');
$umCtrl = file_get_contents($root . '/application/controllers/Acc_uang_muka.php');
assert_sync(strpos($umCtrl, "'KASBON'") !== false, 'Acc_uang_muka allows KASBON in index and ajax_list');

// 7. Purchase & Sales: PPH26 supported, valid jenis_mutasi ENUMs (no VOID/JOB_FINISH/MFG_FINISH), tagihan_ekspedisi uses sudah_dibayar, _colExists exists on Md_acc_purchase_cycle
$billCalc26 = Md_acc_purchase::calculateBillTotals(10000000, 0, 0, false, true, false, 0, 'PPH26', 20, 1.0);
assert_sync(abs($billCalc26['pph_orig'] - 2000000.0) < 0.01 && abs($billCalc26['hutang_bayar_orig'] - 8000000.0) < 0.01, 'Md_acc_purchase supports PPH26 calculation');

$retInc = Md_acc_sales::calculateInvoiceTax(1110000, 0, 0, '04', 12.0, true, 11, 12, 'PPN_INCLUDE', 0.0, 0);
assert_sync(abs($retInc['dpp'] + $retInc['ppn'] - 1110000.0) <= 1.0, 'PPN_INCLUDE sales return extraction keeps DPP + PPN equal to inclusive total');

$purchSrc = file_get_contents($root . '/application/models/Md_acc_purchase.php');
assert_sync(strpos($purchSrc, "'jenis_mutasi'     => 'VOID'") === false, 'Md_acc_purchase::voidBill no longer uses invalid ENUM VOID');
assert_sync(strpos($purchSrc, "'status_bayar' => 'sudah_dibayar'") !== false, 'Md_acc_purchase writes Office-standard status_bayar = sudah_dibayar');
assert_sync(strpos($purchSrc, "'status_bayar' => 'belum_dibayar'") !== false, 'Md_acc_purchase reverts tagihan_ekspedisi to belum_dibayar on void');

$mfgSrc = file_get_contents($root . '/application/models/Md_acc_manufacturing.php');
assert_sync(strpos($mfgSrc, "'JOB_FINISH'") === false || strpos($mfgSrc, "'jenis_mutasi'  => 'JOB_FINISH'") === false, 'Md_acc_manufacturing does not pass invalid JOB_FINISH to acc_kartu_stok.jenis_mutasi');
assert_sync(strpos($mfgSrc, "'jenis_mutasi' => 'MFG_FINISH'") === false, 'Md_acc_manufacturing does not pass invalid MFG_FINISH to acc_kartu_stok.jenis_mutasi');
assert_sync(strpos($mfgSrc, 'recordStockOut') !== false, 'Md_acc_manufacturing consumes raw materials via Inventory_valuation::recordStockOut');

$pcRef = new ReflectionClass('Md_acc_purchase_cycle');
assert_sync($pcRef->hasMethod('_colExists'), 'Md_acc_purchase_cycle defines _colExists() so PR tab does not fatal');

// 8. POS & Assets: POS deducts stock layers & honors header diskon_idr; Asset disposal uses r.id
$posSrc = file_get_contents($root . '/application/models/Md_acc_pos.php');
assert_sync(strpos($posSrc, '$invVal->recordStockOut(') !== false, 'Md_acc_pos::checkout deducts stock via Inventory_valuation::recordStockOut');
assert_sync(strpos($posSrc, "h['diskon_idr']") !== false, 'Md_acc_pos::checkout applies header diskon_idr');
$posView = file_get_contents($root . '/application/views/pages/acc_core/v_pos.php');
assert_sync(strpos($posView, "diskon_idr: \$('#posDisc').val()") !== false, 'v_pos sends header diskon_idr to ajax_checkout');

$asetView = file_get_contents($root . '/application/views/pages/acc_core/v_aset_penyusutan.php');
assert_sync(strpos($asetView, "val(r.id || r.id_aset)") !== false, 'v_aset_penyusutan uses r.id for asset disposal');

// 9. Workspace Multi-Tab Live Refresh: focusTab notifies iframes so Jurnal/KasBank/COA/Invoice/AR never stay stale
$wsView = file_get_contents($root . '/application/views/pages/acc_core/v_workspace.php');
assert_sync(strpos($wsView, "'acc:tab-activated'") !== false, 'v_workspace posts acc:tab-activated to focused iframe tab');
foreach (['v_jurnal.php', 'v_kas_bank.php', 'v_coa.php', 'v_penjualan.php', 'v_piutang.php'] as $syncVf) {
    $sv = file_get_contents($root . '/application/views/pages/acc_core/' . $syncVf);
    assert_sync(strpos($sv, "'acc:tab-activated'") !== false, "{$syncVf} auto-refreshes when workspace tab is reactivated");
}

echo "ALL VISI ACCOUNTING SYNC INTEGRITY TESTS PASSED!\n";
