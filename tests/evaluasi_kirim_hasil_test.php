<?php
// Self-check kirim hasil Evaluasi ke akun Office karyawan
// Jalankan: php -d zend.assertions=1 -d assert.exception=1 tests/evaluasi_kirim_hasil_test.php
define('BASEPATH', __DIR__);

class CI_Model {}
class CI_Controller
{
	public function __construct() {}
}
class Selesai extends Exception {}

$GLOBALS['uid'] = 0;
$GLOBALS['login_type'] = 'Karyawan';
function grantAccessFor($list) {}
function addlog($aksi = '', $ket = '') {}
function sessPenggunaId() { return $GLOBALS['uid']; }
function isAdmin() { return $GLOBALS['login_type'] === 'Administrator'; }
function isHrd() { return $GLOBALS['login_type'] === 'Hrd'; }
function encrypt($id) { return 'enc' . $id; }
function ajaxReturnDie($status, $text, $reload = false) { throw new Selesai($status . '|' . $text); }

require __DIR__ . '/../application/models/Md_evaluasi.php';
require __DIR__ . '/../application/controllers/Evaluasi.php';
ini_set('display_errors', '1'); // Evaluasi.php mematikan display_errors

function baris($nilai, $a, $b)
{
	return (object)['nilai' => $nilai, 'nilaia' => $a, 'nilaib' => $b, 'nilaic' => null, 'nilaid' => null, 'nilaie' => null, 'nilaif' => null];
}

// 1. Rata-rata hanya dibagi penilai yang mengisi; baris judul (nilai != 1) diabaikan
$umum = new stdClass();
for ($i = 1; $i <= 5; $i++) {
	$umum->{"nilaia$i"} = '80';
	$umum->{"nilaib$i"} = '';
}
$r = Md_evaluasi::hitungRangkuman([baris(1, '90', '80'), baris(0, '10', '10'), baris(1, '100', null)], $umum);
assert($r['penilai']['a'] == 95 && $r['penilai']['b'] == 80 && $r['penilai']['c'] == 0);
assert($r['jobdesc'] == 87.5 && $r['umum'] == 80 && $r['total'] == 83.75);
assert(Md_evaluasi::hitungRangkuman([], new stdClass())['total'] == 0);

// 2. Predikat sesuai skala di halaman evaluasi
foreach ([96 => 'Istimewa', 90 => 'Sangat Baik', 85 => 'Baik', 80 => 'Cukup Baik', 75 => 'Cukup', 70 => 'Kurang', 60 => 'Kurang Sekali'] as $n => $label) {
	assert(Md_evaluasi::getPredikat($n) === $label);
}

// 3. Pengiriman
class FakeEvaluasi extends Md_evaluasi
{
	public function getEvById($id)
	{
		$ev = [
			10 => ['status' => 5, 'jenis_evaluasi' => 1],
			11 => ['status' => 4, 'jenis_evaluasi' => 1],
			12 => ['status' => 5, 'jenis_evaluasi' => 2],
			13 => ['status' => 5, 'jenis_evaluasi' => 1]
		];
		return isset($ev[$id]) ? (object)($ev[$id] + ['id_pengguna' => 201, 'pegawai' => 'Budi', 'smt' => 2, 'tahun' => 2026]) : null;
	}
	public function getDetailBywhereIDDone($where) { return $where['f.id_evaluasi'] === 13 ? [] : [baris(1, '90', '80')]; }
	public function getPenilaianUmum($id) { return new stdClass(); }
}
class FakeNotifikasi
{
	public $terkirim = [];
	public function pushInboxNotif($id, $ket, $link)
	{
		$this->terkirim[] = [$id, $ket, $link];
		return 1;
	}
}
class FakeInput
{
	public $id;
	public function post($key) { return $key === 'id' ? $this->id : null; }
}

function kirim($id, $uid, $login_type = 'Karyawan')
{
	$GLOBALS['uid'] = $uid;
	$GLOBALS['login_type'] = $login_type;
	$c = (new ReflectionClass('Evaluasi'))->newInstanceWithoutConstructor();
	$c->input = new FakeInput();
	$c->input->id = $id;
	$c->md_evaluasi = new FakeEvaluasi();
	$c->md_notifikasi = new FakeNotifikasi();
	try {
		$c->kirimHasil();
	} catch (Selesai $e) {
		return [explode('|', $e->getMessage())[0], $c->md_notifikasi->terkirim];
	}
	return ['tanpa respons', $c->md_notifikasi->terkirim];
}

$pesan = 'Hasil Evaluasi Semester 2 Tahun 2026 Anda: 85.00 (Baik). Klik untuk melihat rincian.';
assert(kirim('10', 200, 'Hrd') === ['success', [[201, $pesan, 'evaluasi/show/detail/my_data/enc10']]]);
assert(strpos(kirim('12', 33)[1][0][1], 'Hasil Evaluasi Kontrak Anda: 85.00') === 0);
assert(kirim('10', 200) === ['error', []]);          // karyawan biasa
assert(kirim('11', 200, 'Hrd') === ['error', []]);   // belum Selesai
assert(kirim('13', 200, 'Hrd') === ['error', []]);   // belum ada nilai
assert(kirim('99', 200, 'Hrd') === ['error', []]);   // tidak ditemukan

echo "OK\n";
