<?php
// Self-check unit test untuk keamanan akses & proteksi kunci jawaban Kuis Product Knowledge
define('BASEPATH', __DIR__ . '/');
if (!class_exists('CI_Model')) {
    class CI_Model {
        public $db;
        public function __construct() {}
    }
}

require_once __DIR__ . '/../application/models/Md_knowledge.php';

function assertEq($actual, $expected, $label)
{
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL [{$label}]: expected " . var_export($expected, true) . ", got " . var_export($actual, true) . "\n");
        exit(1);
    }
}

function assertTrue($cond, $label)
{
    assertEq((bool)$cond, true, $label);
}

// 1. Hak akses pengelola kuis & kunci jawaban (isQuizManagerUser)
assertEq(Md_knowledge::isQuizManagerUser(0, 'Administrator', 'HRD'), false, 'unauthenticated user blocked');
assertEq(Md_knowledge::isQuizManagerUser(1, 'Administrator', ''), true, 'superadmin ID 1 allowed');
assertEq(Md_knowledge::isQuizManagerUser(99, 'Administrator', 'IT Support'), true, 'Administrator login_type allowed');
assertEq(Md_knowledge::isQuizManagerUser(69, 'Hrd', ''), true, 'HRD Dian ID 69 allowed');
assertEq(Md_knowledge::isQuizManagerUser(744, 'Hrd', ''), true, 'HRD Dian ID 744 allowed');
assertEq(Md_knowledge::isQuizManagerUser(500, 'Karyawan', 'Staff HRD'), true, 'jabatan HRD allowed');
assertEq(Md_knowledge::isQuizManagerUser(501, 'Karyawan', 'Human Resource Officer'), true, 'jabatan Human Resource allowed');
assertEq(Md_knowledge::isQuizManagerUser(502, 'Karyawan', 'Staff Personalia'), true, 'jabatan Personalia allowed');
assertEq(Md_knowledge::isQuizManagerUser(503, 'Karyawan', 'Admin Kepegawaian'), true, 'jabatan Kepegawaian allowed');

// Kritis: akun non-HR berlevel 'Hrd' TIDAK boleh lolos
assertEq(Md_knowledge::isQuizManagerUser(33, 'Hrd', 'General Manager'), false, 'GM with level Hrd blocked');
assertEq(Md_knowledge::isQuizManagerUser(54, 'Hrd', 'Direktur'), false, 'Direktur with level Hrd blocked');
assertEq(Md_knowledge::isQuizManagerUser(106, 'Hrd', 'Head of Accounting & Tax'), false, 'Accounting with level Hrd blocked');
assertEq(Md_knowledge::isQuizManagerUser(107, 'Hrd', 'Finance Manager'), false, 'Finance with level Hrd blocked');
assertEq(Md_knowledge::isQuizManagerUser(58, 'Hrd', 'General Affair'), false, 'GA with level Hrd blocked');
assertEq(Md_knowledge::isQuizManagerUser(771, 'Ga', 'Staff HRGA'), false, 'GA/HRGA staff blocked');
assertEq(Md_knowledge::isQuizManagerUser(23, 'Hrd', 'Komisaris'), false, 'Komisaris with level Hrd blocked');
assertEq(Md_knowledge::isQuizManagerUser(200, 'Hrd', 'Office Boy'), false, 'OB with level Hrd blocked');
assertEq(Md_knowledge::isQuizManagerUser(201, 'Hrd', ''), false, 'empty jabatan with level Hrd blocked');
assertEq(Md_knowledge::isQuizManagerUser(778, 'Karyawan', 'IT Support'), false, 'regular Karyawan blocked');

// 2. Validasi kelayakan submit kuis (validateSubmitEligibility)
$now = strtotime('2026-12-16 09:10:00');
$activeQuiz = (object)[
    'id_kuis'     => 10,
    'status'      => 'aktif',
    'waktu_buka'  => '2026-12-16 09:00:00',
    'waktu_tutup' => '2026-12-16 09:30:00',
];
$started = (object)[
    'id_peserta'        => 5,
    'status_pengerjaan' => 'sedang_mengerjakan',
    'waktu_mulai'       => '2026-12-16 09:01:00',
    'skor_akhir'        => 0,
];
$finished = (object)[
    'id_peserta'        => 5,
    'status_pengerjaan' => 'selesai',
    'waktu_mulai'       => '2026-12-16 09:01:00',
    'skor_akhir'        => 80,
];

assertEq(Md_knowledge::validateSubmitEligibility($activeQuiz, $started, $now)['ok'], true, 'valid active quiz submit allowed');
assertEq(Md_knowledge::validateSubmitEligibility($activeQuiz, null, $now)['ok'], false, 'blind POST without started session blocked');
assertEq(Md_knowledge::validateSubmitEligibility($activeQuiz, $finished, $now)['ok'], false, 'resubmit after selesai blocked');

$draftQuiz = clone $activeQuiz;
$draftQuiz->status = 'draft';
assertEq(Md_knowledge::validateSubmitEligibility($draftQuiz, $started, $now)['ok'], false, 'draft quiz submit blocked');

assertEq(
    Md_knowledge::validateSubmitEligibility($activeQuiz, $started, strtotime('2026-12-16 08:59:59'))['ok'],
    false,
    'submit before waktu_buka blocked'
);

$autoClosedQuiz = clone $activeQuiz;
$autoClosedQuiz->status = 'selesai';
assertEq(
    Md_knowledge::validateSubmitEligibility($autoClosedQuiz, $started, strtotime('2026-12-16 09:30:45'))['ok'],
    true,
    'auto-submit within 90s grace after waktu_tutup allowed'
);
assertEq(
    Md_knowledge::validateSubmitEligibility($autoClosedQuiz, $started, strtotime('2026-12-16 09:32:00'))['ok'],
    false,
    'submit past 90s grace after waktu_tutup blocked'
);
assertEq(
    Md_knowledge::validateSubmitEligibility($autoClosedQuiz, $started, strtotime('2026-12-16 09:15:00'))['ok'],
    false,
    'manually closed quiz before waktu_tutup blocked'
);

// 3. Pastikan query default getSoalByKuis & getPesertaKuis TIDAK pernah memilih kolom kunci_jawaban / pembahasan / jawaban_json
class FakeQueryDb {
    public $lastSelect = '';
    public $affectedRows = 0;
    public function query($sql, $binds = []) { return $this; }
    public function table_exists($t) { return false; }
    public function select($cols) { $this->lastSelect = $cols; return $this; }
    public function from($t) { return $this; }
    public function join($t, $c, $type = '') { return $this; }
    public function where($k, $v = null) { return $this; }
    public function order_by($c, $d = '') { return $this; }
    public function get($t = null) { return $this; }
    public function get_where($t, $w) { return $this; }
    public function update($t, $d) { return true; }
    public function affected_rows() { return $this->affectedRows; }
    public function result() { return []; }
    public function row() { return null; }
}

class TestableMdKnowledge extends Md_knowledge {
    public function auto_migrate() {}
    public function syncJadwalKuisStatus() {}
}

$model = new TestableMdKnowledge();
$model->db = new FakeQueryDb();

$model->getSoalByKuis(1);
assertTrue(stripos($model->db->lastSelect, 'kunci_jawaban') === false, 'default getSoalByKuis omits kunci_jawaban');
assertTrue(stripos($model->db->lastSelect, 'pembahasan') === false, 'default getSoalByKuis omits pembahasan');

$model->getSoalByKuis(1, true);
assertTrue(stripos($model->db->lastSelect, 'kunci_jawaban') !== false, 'admin getSoalByKuis includes kunci_jawaban');

$model->getPesertaKuis(1, 778);
assertTrue(stripos($model->db->lastSelect, 'jawaban_json') === false, 'default getPesertaKuis omits jawaban_json');

$model->getPesertaKuis(1, 778, true);
assertTrue(stripos($model->db->lastSelect, 'jawaban_json') !== false, 'admin getPesertaKuis includes jawaban_json');

// 4. Pastikan race-condition double submit (affected_rows = 0) gagal tanpa bocorkan skor
class RaceTestMdKnowledge extends TestableMdKnowledge {
    public $fakeKuis;
    public $fakeExisting;
    public $fakeSoal;
    public function getKuisById($id) { return $this->fakeKuis; }
    public function getPesertaKuis($id, $uid = null, $inc = false) { return $this->fakeExisting; }
    public function getSoalByKuis($id, $inc = false) { return $this->fakeSoal; }
}

$raceModel = new RaceTestMdKnowledge();
$raceModel->db = new FakeQueryDb();
$raceModel->db->affectedRows = 0; // simulasi request paralel kalah race
$raceModel->fakeKuis = (object)[
    'id_kuis'     => 10,
    'status'      => 'aktif',
    'tahun'       => 2026,
    'bulan'       => 12,
    'waktu_buka'  => date('Y-m-d H:i:s', time() - 300),
    'waktu_tutup' => date('Y-m-d H:i:s', time() + 600),
];
$raceModel->fakeExisting = (object)[
    'id_peserta'        => 5,
    'status_pengerjaan' => 'sedang_mengerjakan',
    'waktu_mulai'       => date('Y-m-d H:i:s', time() - 60),
    'skor_akhir'        => 0,
];
$raceModel->fakeSoal = [
    (object)['id_soal' => 1, 'kunci_jawaban' => 'B']
];
$raceRes = $raceModel->submitJawabanKuis(10, 778, [1 => 'B']);
assertEq($raceRes['status'], 'error', 'parallel race submit returns error');
assertTrue(!isset($raceRes['skor_akhir']) && !isset($raceRes['total_benar']) && !isset($raceRes['peserta']), 'race error leaks no score or peserta');

// 5. Static check view peserta (v_kerjakan_kuis & v_hasil_kuis)
$kerjakanSrc = file_get_contents(__DIR__ . '/../application/views/pages/knowledge/v_kerjakan_kuis.php');
assertTrue(stripos($kerjakanSrc, 'kunci_jawaban') === false, 'v_kerjakan_kuis does not reference kunci_jawaban');
assertTrue(stripos($kerjakanSrc, 'pembahasan') === false, 'v_kerjakan_kuis does not reference pembahasan');
assertTrue(stripos($kerjakanSrc, 'jawaban_json') === false, 'v_kerjakan_kuis does not reference jawaban_json');

$hasilSrc = file_get_contents(__DIR__ . '/../application/views/pages/knowledge/v_hasil_kuis.php');
assertTrue(strpos($hasilSrc, '!empty($is_admin_hrd) && !empty($peserta->jawaban_json)') !== false, 'v_hasil_kuis only decodes jawaban_json for admin/hrd');

echo "ALL KNOWLEDGE QUIZ SECURITY TESTS PASSED\n";
