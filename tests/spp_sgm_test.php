<?php
define('BASEPATH', 'test');
class CI_Model {}

// Minimal stubs untuk menguji helper akses sesi tanpa koneksi DB produksi
class MockSession {
    public $data = [];
    public function userdata($key) {
        return isset($this->data[$key]) ? $this->data[$key] : null;
    }
}
class MockCi {
    public $session;
    public function __construct() { $this->session = new MockSession(); }
}
$GLOBALS['_mock_ci'] = new MockCi();
function get_instance() { return $GLOBALS['_mock_ci']; }
function decrypt($val) { return $val; }

require __DIR__ . '/../application/helpers/session_helper.php';
require __DIR__ . '/../application/models/Md_spp_sgm.php';

function assertSame($expected, $actual, $label)
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL [{$label}]: expected " . var_export($expected, true) . ", got " . var_export($actual, true) . "\n");
        exit(1);
    }
}

// 1. Terbilang Rupiah (termasuk kasus persis PDF SPP 094: Rp205.350)
$terbilangCases = [
    [205350, 'Dua ratus lima ribu tiga ratus lima puluh rupiah'],
    [0, 'Nol rupiah'],
    [11, 'Sebelas rupiah'],
    [100, 'Seratus rupiah'],
    [1000, 'Seribu rupiah'],
    [1500000, 'Satu juta lima ratus ribu rupiah'],
    [1250000000, 'Satu miliar dua ratus lima puluh juta rupiah'],
    [205350.5, 'Dua ratus lima ribu tiga ratus lima puluh rupiah lima puluh sen'],
];
foreach ($terbilangCases as [$amount, $expected]) {
    assertSame($expected, Md_spp_sgm::terbilangRupiah($amount), "terbilang({$amount})");
}

// 2. Parsing & formatting nominal
$nominalCases = [
    ['Rp205.350', 205350.0],
    ['Rp 1.250.000', 1250000.0],
    ['205.350,75', 205350.75],
    ['205350', 205350.0],
    ['-5000', 0.0],
    ['', 0.0],
];
foreach ($nominalCases as [$raw, $expected]) {
    assertSame($expected, Md_spp_sgm::parseNominal($raw), "parseNominal({$raw})");
}
assertSame('Rp205.350', Md_spp_sgm::formatRupiah(205350), 'formatRupiah(205350)');
assertSame('Rp205.350,50', Md_spp_sgm::formatRupiah(205350.5), 'formatRupiah(205350.5)');

// 3. Penomoran SPP SGM (sesuai format 094/SPP/SGM/XI/2026)
assertSame('094/SPP/SGM/XI/2026', Md_spp_sgm::formatNoSpp(94, '2026-11-30'), 'formatNoSpp(94, Nov 2026)');
assertSame('001/SPP/SGM/XII/2026', Md_spp_sgm::formatNoSpp(1, '2026-12-21'), 'formatNoSpp(1, Dec 2026)');
assertSame('1000/SPP/SGM/I/2027', Md_spp_sgm::formatNoSpp(1000, '2027-01-05'), 'formatNoSpp(1000, Jan 2027)');

// 4. Validasi URL lampiran (trust boundary XSS)
assertSame('', Md_spp_sgm::normalizeAttachmentUrl(''), 'url empty');
assertSame('https://drive.google.com/file/d/abc/view', Md_spp_sgm::normalizeAttachmentUrl('drive.google.com/file/d/abc/view'), 'url gdrive prefix');
assertSame(null, Md_spp_sgm::normalizeAttachmentUrl('javascript:alert(1)'), 'url block xss');
assertSame(null, Md_spp_sgm::normalizeAttachmentUrl('not a url'), 'url invalid');

// 5. Validasi rincian item pembayaran
$validItems = Md_spp_sgm::validateItems(
    ['2026-11-30'],
    ["Pembayaran Tagihan MYREPUBLIC PT. SGM Bulan November 2026\nPemasangan Paket Internet Baru"],
    ['205.350'],
    '2026-11-30'
);
assertSame(null, $validItems['error'], 'validItems error');
assertSame(205350.0, $validItems['total'], 'validItems total');
assertSame(1, count($validItems['items']), 'validItems count');

$invalidZero = Md_spp_sgm::validateItems(['2026-11-30'], ['Tagihan Internet'], ['0'], '2026-11-30');
assertSame(true, $invalidZero['error'] !== null, 'reject zero nominal');

// 6. State machine approval berjenjang (Accounting Meilina -> Direktur Bob)
$roleSgm  = ['is_admin' => false, 'is_accounting' => false, 'is_direktur' => false];
$roleAcc  = ['is_admin' => false, 'is_accounting' => true,  'is_direktur' => false];
$roleDir  = ['is_admin' => false, 'is_accounting' => false, 'is_direktur' => true];
$roleAdm  = ['is_admin' => true,  'is_accounting' => false, 'is_direktur' => false];

// Tahap 1: menunggu_accounting -> hanya Meilina (atau Admin) boleh approve/reject; Bob TIDAK boleh melompati Accounting
assertSame(false, Md_spp_sgm::canApprove(Md_spp_sgm::STATUS_MENUNGGU_ACCOUNTING, $roleSgm)['allowed'], 'SGM cannot approve stage 1');
assertSame(false, Md_spp_sgm::canApprove(Md_spp_sgm::STATUS_MENUNGGU_ACCOUNTING, $roleDir)['allowed'], 'Direktur cannot bypass Accounting');
$accApp = Md_spp_sgm::canApprove(Md_spp_sgm::STATUS_MENUNGGU_ACCOUNTING, $roleAcc);
assertSame(true, $accApp['allowed'], 'Accounting can approve stage 1');
assertSame('accounting', $accApp['stage'], 'Stage 1 is accounting');
assertSame(Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR, $accApp['next_status'], 'Stage 1 moves to menunggu_direktur');

// Tahap 2: menunggu_direktur -> hanya Bob (atau Admin) boleh approve/reject; Meilina tidak boleh double-approve
assertSame(false, Md_spp_sgm::canApprove(Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR, $roleAcc)['allowed'], 'Accounting cannot approve stage 2');
$dirApp = Md_spp_sgm::canApprove(Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR, $roleDir);
assertSame(true, $dirApp['allowed'], 'Direktur can approve stage 2');
assertSame('direktur', $dirApp['stage'], 'Stage 2 is direktur');
assertSame(Md_spp_sgm::STATUS_DISETUJUI, $dirApp['next_status'], 'Stage 2 moves to disetujui');

// Tahap final / ditolak tidak bisa diapprove lagi
assertSame(false, Md_spp_sgm::canApprove(Md_spp_sgm::STATUS_DISETUJUI, $roleAdm)['allowed'], 'Disetujui cannot be approved again');
assertSame(false, Md_spp_sgm::canApprove(Md_spp_sgm::STATUS_DITOLAK, $roleAcc)['allowed'], 'Ditolak cannot be approved before revision');

// Penolakan (reject) hanya boleh oleh approver tahap aktif dan menghasilkan status ditolak
$accRej = Md_spp_sgm::canReject(Md_spp_sgm::STATUS_MENUNGGU_ACCOUNTING, $roleAcc);
assertSame(true, $accRej['allowed'], 'Accounting can reject stage 1');
assertSame(Md_spp_sgm::STATUS_DITOLAK, $accRej['next_status'], 'Reject moves to ditolak');
assertSame(false, Md_spp_sgm::canReject(Md_spp_sgm::STATUS_MENUNGGU_ACCOUNTING, $roleDir)['allowed'], 'Direktur cannot reject stage 1');
assertSame(true, Md_spp_sgm::canReject(Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR, $roleDir)['allowed'], 'Direktur can reject stage 2');

// Revisi setelah ditolak hanya oleh pengaju atau admin
assertSame(true, Md_spp_sgm::canRevise(Md_spp_sgm::STATUS_DITOLAK, 743, 743, false), 'Creator can revise rejected SPP');
assertSame(false, Md_spp_sgm::canRevise(Md_spp_sgm::STATUS_DITOLAK, 743, 721, false), 'Other SGM staff cannot revise others SPP');
assertSame(false, Md_spp_sgm::canRevise(Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR, 743, 743, false), 'Cannot edit once approved by Accounting');
assertSame(false, Md_spp_sgm::canRevise(Md_spp_sgm::STATUS_DISETUJUI, 743, 743, true), 'Cannot edit fully approved SPP');

// 7. Access control matrix (Aturan Khusus: hanya SGM, Meilina Safitri, Bob Ariyos, dan Admin)
$setUser = function ($uid, $nama, $email, $loginType = 'Karyawan', $jabatan = '') {
    $GLOBALS['_mock_ci']->session->data = [
        'pengguna_id' => $uid,
        'nama'        => $nama,
        'email'       => $email,
        'login_type'  => $loginType,
        'jabatan'     => $jabatan,
    ];
};

// Sinta Kartika (Head of SGM) -> BOLEH akses persetujuan & BOLEH buat pengajuan
$setUser(901, 'Sinta Kartika', 'sintakartika@visiyosindo.com', 'Karyawan', 'Head of SGM');
assertSame(true, isSintaKartika(), 'Sinta Kartika detected');
assertSame(true, canAccessSppSgmPersetujuan(), 'Sinta Kartika can access persetujuan');
assertSame(true, canAccessSppSgm(), 'Sinta Kartika can access');
assertSame(true, canCreateSppSgm(), 'Sinta Kartika can create');
assertSame(true, isSgmHead(), 'Sinta Kartika is SGM Head');

// Karyawan SGM biasa (ID 743) -> BOLEH buat pengajuan, TIDAK BOLEH akses menu Persetujuan
$setUser(743, 'Staff SGM', 'sgm@visiyosindo.com', 'Karyawan', 'Staff Operasional');
assertSame(false, canAccessSppSgmPersetujuan(), 'Regular SGM staff cannot access persetujuan');
assertSame(true, canAccessSppSgm(), 'SGM ID 743 can access own SPP');
assertSame(true, canCreateSppSgm(), 'SGM ID 743 can create');

// Meilina Safitri (ID 23) -> BOLEH akses persetujuan (Accounting), TIDAK membuat pengajuan SGM
$setUser(23, 'Meilina Safitri', 'meilina@visiyosindo.com', 'Hrd', 'Accounting & Finance');
assertSame(true, isMeilinaSafitri(), 'Meilina detected');
assertSame(true, canAccessSppSgmPersetujuan(), 'Meilina can access persetujuan');
assertSame(true, canAccessSppSgm(), 'Meilina can access');
assertSame(false, canCreateSppSgm(), 'Meilina cannot create');

// Bob Ariyos (ID 54) -> BOLEH akses persetujuan (Direktur), TIDAK membuat pengajuan SGM
$setUser(54, 'Bob Ariyos', 'bob@visiyosindo.com', 'Hrd', 'Director');
assertSame(true, isBobAriyos(), 'Bob detected');
assertSame(true, canAccessSppSgmPersetujuan(), 'Bob can access persetujuan');
assertSame(true, canAccessSppSgm(), 'Bob can access');
assertSame(false, canCreateSppSgm(), 'Bob cannot create');

// Karyawan VYM biasa (non-SGM, bukan Sinta/Meilina/Bob/Admin) -> DITOLAK TOTAL
$setUser(106, 'Staff VYM Lain', 'staff@visiyosindo.com', 'Karyawan', 'Accounting VYM');
assertSame(false, canAccessSppSgmPersetujuan(), 'Non-SGM VYM user cannot access persetujuan');
assertSame(false, canAccessSppSgm(), 'Non-SGM VYM user must be denied');
assertSame(false, canCreateSppSgm(), 'Non-SGM VYM user cannot create');

// HRD / GM VYM biasa (ID 33 Yolanda Pratiwi) -> DITOLAK TOTAL
$setUser(33, 'Yolanda Pratiwi', 'yolanda@visiyosindo.com', 'Hrd', 'General Manager');
assertSame(false, canAccessSppSgmPersetujuan(), 'Non-related VYM GM cannot access persetujuan');
assertSame(false, canAccessSppSgm(), 'Non-related VYM GM must be denied');

// Administrator -> BOLEH akses persetujuan & buat
$setUser(1, 'Administrator', 'admin@visiyosindo.com', 'Administrator', 'IT');
assertSame(true, canAccessSppSgmPersetujuan(), 'Admin can access persetujuan');
assertSame(true, canAccessSppSgm(), 'Admin can access');
assertSame(true, canCreateSppSgm(), 'Admin can create');

echo "OK: All SPP SGM unit, state-machine, and access-control assertions passed.\n";
