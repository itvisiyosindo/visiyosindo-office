<?php
// Self-check logika approval & tolak pasca-persetujuan Berita Acara (Md_surat_part_two)
if (!defined('BASEPATH')) {
	define('BASEPATH', __DIR__);
}
if (!defined('GA_USER_ID')) {
	define('GA_USER_ID', 771);
}
if (!class_exists('CI_Model')) {
	class CI_Model {}
}
require_once __DIR__ . '/../application/models/Md_surat_part_two.php';

function makeBa(array $overrides = [])
{
	return (object)array_merge([
		'id_ba'          => 822,
		'id_diketahui'   => 12, // Fitri Andriani
		'id_diketahui2'  => null,
		'id_disetujui'   => 23, // Yolanda Pratiwi (GM)
		'id_dir'         => null,
		'status_dir'     => 0,
		'ttd_diketahui'  => 1,
		'ttd_diketahui2' => 0,
		'ttd_disetujui'  => 1,
		'ttd_dir'        => 0,
		'ttd_dir2'       => 0,
		'status'         => 2,
	], $overrides);
}

// 1. Kasus Yolanda (BA 822): kepencet Setujui pada tahap akhir -> boleh Batalkan & Tolak
$ba822 = makeBa();
$stYolanda = Md_surat_part_two::resolveBaApprovalState($ba822, 23);
assert($stYolanda['ttd'] === 'ttd_disetujui');
assert($stYolanda['is_my_turn'] === false);
assert($stYolanda['can_reject_after_approve'] === true);
$chkYolanda = Md_surat_part_two::canRejectBaStage($ba822, 'ttd_disetujui', 23);
assert($chkYolanda['allowed'] === true && $chkYolanda['was_approved'] === true);

// 2. Fitri (Diketahui) tidak boleh menolak setelah GM (tahap berikutnya) sudah menyetujui
$stFitri = Md_surat_part_two::resolveBaApprovalState($ba822, 12);
assert($stFitri['can_reject_after_approve'] === false);
$chkFitri = Md_surat_part_two::canRejectBaStage($ba822, 'ttd_diketahui', 12);
assert($chkFitri['allowed'] === false);

// 3. Fitri boleh Batalkan & Tolak jika GM belum menyetujui
$baWaitGm = makeBa(['ttd_disetujui' => 0, 'status' => 1]);
$stFitriEarly = Md_surat_part_two::resolveBaApprovalState($baWaitGm, 12);
assert($stFitriEarly['ttd'] === 'ttd_diketahui');
assert($stFitriEarly['can_reject_after_approve'] === true);
assert(Md_surat_part_two::canRejectBaStage($baWaitGm, 'ttd_diketahui', 12)['allowed'] === true);
// Di saat yang sama GM mendapat giliran normal (Setujui/Tolak)
$stGmTurn = Md_surat_part_two::resolveBaApprovalState($baWaitGm, 23);
assert($stGmTurn['is_my_turn'] === true && $stGmTurn['can_reject_after_approve'] === false);
assert(Md_surat_part_two::canRejectBaStage($baWaitGm, 'ttd_disetujui', 23)['was_approved'] === false);

// 4. GM menunggu tahap sebelumnya jika Diketahui belum ACC
$baBaru = makeBa(['ttd_diketahui' => 0, 'ttd_disetujui' => 0, 'status' => 0]);
$stGmWait = Md_surat_part_two::resolveBaApprovalState($baBaru, 23);
assert($stGmWait['waiting_prev'] === true && $stGmWait['is_my_turn'] === false);
assert(Md_surat_part_two::canRejectBaStage($baBaru, 'ttd_disetujui', 23)['allowed'] === false);

// 5. BA yang sudah ditolak tidak menampilkan tombol lagi dan tidak bisa ditolak ulang
$baRejected = makeBa(['ttd_disetujui' => 2, 'status' => 7]);
$stRej = Md_surat_part_two::resolveBaApprovalState($baRejected, 23);
assert($stRej['is_rejected'] === true && $stRej['is_my_turn'] === false && $stRej['can_reject_after_approve'] === false);
assert(Md_surat_part_two::canRejectBaStage($baRejected, 'ttd_disetujui', 23)['allowed'] === false);

// 6. User non-approver (pengaju/karyawan lain) tidak berhak menolak
$stOther = Md_surat_part_two::resolveBaApprovalState($ba822, 999);
assert($stOther['is_user_approver'] === false && $stOther['can_reject_after_approve'] === false);
assert(Md_surat_part_two::canRejectBaStage($ba822, 'ttd_disetujui', 999)['allowed'] === false);

// 7. BA dengan Director: GM boleh batal sebelum Director ACC, tapi terkunci setelah Director ACC
$baWithDir = makeBa(['status_dir' => 1, 'id_dir' => 54, 'ttd_dir' => 0, 'status' => 2]);
assert(Md_surat_part_two::resolveBaApprovalState($baWithDir, 23)['can_reject_after_approve'] === true);
assert(Md_surat_part_two::resolveBaApprovalState($baWithDir, 54)['is_my_turn'] === true);
$baDirSigned = makeBa(['status_dir' => 1, 'id_dir' => 54, 'ttd_dir' => 1, 'status' => 3]);
assert(Md_surat_part_two::resolveBaApprovalState($baDirSigned, 23)['can_reject_after_approve'] === false);
assert(Md_surat_part_two::resolveBaApprovalState($baDirSigned, 54)['can_reject_after_approve'] === true);

// 8. Admin (id=1) pada BA tanpa Diketahui (id_diketahui=1) & sudah ACC penuh -> mengarah ke ttd_disetujui
$baNoDik = makeBa(['id_diketahui' => 1, 'ttd_diketahui' => 0, 'ttd_disetujui' => 1, 'status' => 2]);
$stAdmin = Md_surat_part_two::resolveBaApprovalState($baNoDik, 1, null, true);
assert($stAdmin['ttd'] === 'ttd_disetujui' && $stAdmin['can_reject_after_approve'] === true);

// 9. Alias GA (58 <-> 771)
$baGa = makeBa(['id_disetujui' => 58, 'ttd_disetujui' => 1, 'status' => 2]);
assert(Md_surat_part_two::resolveBaApprovalState($baGa, 771)['can_reject_after_approve'] === true);
assert(Md_surat_part_two::canRejectBaStage($baGa, 'ttd_disetujui', 771)['allowed'] === true);

echo "OK: ba_approval_reject_test passed\n";
