<?php
// Self-check aturan Release PO Jasa (Ticketing/Instalasi + Perapian Arsip) & Pembatalan PO Belum DP pada Md_po_system
if (!defined('BASEPATH')) {
    define('BASEPATH', __DIR__);
}
if (!class_exists('CI_Model')) {
    class CI_Model {}
}
require_once __DIR__ . '/../application/models/Md_po_system.php';

// 1. Test pembatalan PO pasca-verif GM saat DP / pembayaran belum diterima
$poUnpaidGm = (object)[
    'status'              => 'sesuai',
    'status_proses'       => 'MENUNGGU PEMBAYARAN',
    'gm_status'           => 'disetujui',
    'sistem_pembayaran'   => 'Cicilan',
    'finance_bayar_status'=> null,
    'doc_cro_bukti_bayar' => null,
    'release_target'      => 'warehouse',
    'release_wh_status'   => 'belum_release',
];

// CRO boleh membatalkan PO DP belum diterima meski sudah ACC GM
$resCro = Md_po_system::canCancelUnpaidPo($poUnpaidGm, ['can_cro' => true]);
assert($resCro['allowed'] === true, 'CRO harus boleh membatalkan PO DP belum diterima setelah verif GM');

// Marketing biasa tidak boleh membatalkan
$resMkt = Md_po_system::canCancelUnpaidPo($poUnpaidGm, ['can_cro' => false, 'can_gm' => false, 'is_admin' => false]);
assert($resMkt['allowed'] === false, 'User non-CRO/GM/Admin tidak boleh membatalkan');

// Sudah approved pembayaran oleh Finance -> tidak boleh dibatalkan via fitur DP belum diterima
$poPaid = clone $poUnpaidGm;
$poPaid->finance_bayar_status = 'disetujui';
assert(Md_po_system::canCancelUnpaidPo($poPaid, ['can_cro' => true])['allowed'] === false, 'PO yang sudah dibayar tidak boleh dibatalkan');

// PO Tempo (tidak butuh DP di muka) -> tidak boleh dibatalkan via fitur DP belum diterima
$poTempo = clone $poUnpaidGm;
$poTempo->sistem_pembayaran = 'Tempo';
$poTempo->status_proses     = 'SUDAH DI PROSES';
assert(Md_po_system::canCancelUnpaidPo($poTempo, ['can_cro' => true])['allowed'] === false, 'PO Tempo tidak boleh dibatalkan lewat opsi DP belum diterima');

// PO belum ACC GM -> gunakan alur tolak/revisi normal
$poBelumGm = clone $poUnpaidGm;
$poBelumGm->gm_status = null;
assert(Md_po_system::canCancelUnpaidPo($poBelumGm, ['can_cro' => true])['allowed'] === false, 'PO belum verif GM tidak memakai opsi pembatalan pasca-GM');

// PO Warehouse sudah dikirim -> diblokir
$poShipped = clone $poUnpaidGm;
$poShipped->release_wh_status = 'dalam_pengiriman';
assert(Md_po_system::canCancelUnpaidPo($poShipped, ['can_cro' => true])['allowed'] === false, 'PO dalam pengiriman Warehouse tidak boleh dibatalkan');

// PO sudah dibatalkan -> isPoCancelled true & tidak bisa dibatalkan ulang
$poCancelled = clone $poUnpaidGm;
$poCancelled->status        = 'ditolak';
$poCancelled->status_proses = 'DIBATALKAN';
$poCancelled->batal_date    = '2026-12-28 13:00:00';
assert(Md_po_system::isPoCancelled($poCancelled) === true, 'PO DIBATALKAN harus terdeteksi isPoCancelled');
assert(Md_po_system::canCancelUnpaidPo($poCancelled, ['can_cro' => true])['allowed'] === false, 'PO yang sudah dibatalkan tidak boleh dibatalkan lagi');

// 2. Test metadata Release PO: Warehouse (legacy), Ticketing (baru & arsip), Instalasi (baru & arsip)
$poLegacy = (object)['release_wh_status' => 'released'];
assert(Md_po_system::getReleaseTarget($poLegacy) === 'warehouse');
$metaWh = Md_po_system::getReleaseMeta($poLegacy);
assert($metaWh['short_label'] === 'Released ke WH' && $metaWh['is_released'] === true && $metaWh['is_done'] === false);

$poTktWait = (object)[
    'release_target'         => 'ticketing',
    'release_sub_target'     => 'teknisi',
    'release_mode'           => 'baru',
    'release_wh_status'      => 'released',
    'release_teknisi_status' => 'menunggu_approval',
];
$metaTktWait = Md_po_system::getReleaseMeta($poTktWait);
assert($metaTktWait['target'] === 'ticketing' && $metaTktWait['short_label'] === 'Ticketing (Tunggu Teknisi)' && $metaTktWait['is_done'] === false);

$poTktApp = clone $poTktWait;
$poTktApp->release_wh_status      = 'diproses_gudang';
$poTktApp->release_teknisi_status = 'disetujui';
assert(Md_po_system::getReleaseMeta($poTktApp)['short_label'] === 'Ticketing Approved');

$poTktArsip = (object)[
    'release_target'         => 'ticketing',
    'release_sub_target'     => 'teknisi',
    'release_mode'           => 'arsip',
    'release_wh_status'      => 'terkirim',
    'release_teknisi_status' => 'selesai',
];
$metaTktArsip = Md_po_system::getReleaseMeta($poTktArsip);
assert($metaTktArsip['is_arsip'] === true && $metaTktArsip['is_done'] === true && $metaTktArsip['short_label'] === 'Ticketing Selesai (Arsip)');

$poInstBaru = (object)[
    'release_target'         => 'instalasi',
    'release_sub_target'     => 'teknisi_visilab',
    'release_mode'           => 'baru',
    'release_wh_status'      => 'released',
    'release_teknisi_status' => 'menunggu_open',
];
$metaInstBaru = Md_po_system::getReleaseMeta($poInstBaru);
assert($metaInstBaru['short_label'] === 'Instalasi (Teknisi & Visilab)' && $metaInstBaru['is_released'] === true && $metaInstBaru['is_done'] === false);

$poInstArsip = (object)[
    'release_target'         => 'instalasi',
    'release_sub_target'     => 'visilab',
    'release_mode'           => 'arsip',
    'release_wh_status'      => 'terkirim',
    'release_teknisi_status' => 'selesai',
];
$metaInstArsip = Md_po_system::getReleaseMeta($poInstArsip);
assert($metaInstArsip['is_arsip'] === true && $metaInstArsip['is_done'] === true && $metaInstArsip['short_label'] === 'Instalasi Selesai (Arsip)');

// 3. Test opsi revisi PO yang sudah approval sampai GM / Manager Visilab
$poGmPaid = (object)[
    'status'               => 'sesuai',
    'status_proses'        => 'SUDAH DI PROSES',
    'gm_status'            => 'disetujui',
    'finance_bayar_status' => 'disetujui',
    'is_proses_visilab'    => 0,
];
assert(Md_po_system::canRevisiPostGmPo($poGmPaid, ['can_cro' => true])['allowed'] === true, 'CRO harus boleh membuka revisi PO yang sudah ACC GM (meski pembayaran sudah approved)');
assert(Md_po_system::canRevisiPostGmPo($poGmPaid, ['can_gm' => true])['allowed'] === true, 'GM harus boleh membuka revisi PO yang sudah ACC GM');
assert(Md_po_system::canRevisiPostGmPo($poGmPaid, ['is_admin' => true])['allowed'] === true, 'Admin harus boleh membuka revisi PO yang sudah ACC GM');
assert(Md_po_system::canRevisiPostGmPo($poGmPaid, ['can_admin_visilab' => true])['allowed'] === false, 'Admin Visilab tidak boleh membuka revisi PO jalur reguler');
assert(Md_po_system::canRevisiPostGmPo($poGmPaid, ['can_cro' => false, 'can_gm' => false, 'is_admin' => false])['allowed'] === false, 'User non-berwenang tidak boleh membuka revisi pasca-GM');

$poVisilabGm = clone $poGmPaid;
$poVisilabGm->is_proses_visilab = 1;
assert(Md_po_system::canRevisiPostGmPo($poVisilabGm, ['can_admin_visilab' => true])['allowed'] === true, 'Admin Visilab boleh membuka revisi PO jalur Visilab pasca-approval');
assert(Md_po_system::canRevisiPostGmPo($poVisilabGm, ['can_mgr_visilab' => true])['allowed'] === true, 'Manager Visilab boleh membuka revisi PO jalur Visilab pasca-approval');

$poNotGm = clone $poGmPaid;
$poNotGm->gm_status = null;
assert(Md_po_system::canRevisiPostGmPo($poNotGm, ['can_cro' => true])['allowed'] === false, 'PO yang belum ACC GM tidak menggunakan opsi revisi pasca-GM');

assert(Md_po_system::canRevisiPostGmPo($poCancelled, ['can_cro' => true])['allowed'] === false, 'PO yang sudah dibatalkan tidak boleh dibuka revisi pasca-GM');

echo "OK: po_release_jasa_and_cancel_test passed\n";
