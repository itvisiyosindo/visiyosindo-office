<?php
// Self-check notifikasi Office Hasil Evaluasi Semester
// Jalankan: php -d zend.assertions=1 -d assert.exception=1 tests/hasil_evaluasi_notif_office_test.php
define('BASEPATH', __DIR__);

class CI_Model {}
class CI_Controller
{
	public function __construct() {}
}

$GLOBALS['uid'] = 0;
$GLOBALS['login_type'] = 'Karyawan';
function grantAccessFor($list) {}
function addlog($aksi = '', $ket = '') {}
function sessPenggunaId() { return $GLOBALS['uid']; }
function isAdmin() { return $GLOBALS['login_type'] === 'Administrator'; }
function isHrd() { return $GLOBALS['login_type'] === 'Hrd'; }

require __DIR__ . '/../application/models/Md_hasil_evaluasi_semester.php';
require __DIR__ . '/../application/controllers/Hasil_evaluasi_semester.php';

// Pegawai: 201 sudah dinilai, 202 belum dinilai, 203 sudah dinilai & sudah pernah dikirimi
class FakeEvaluasi extends Md_hasil_evaluasi_semester
{
	public function isPegawaiDievaluasi($id) { return in_array($id, [201, 202, 203], true); }
	public function getNilaiEvaluasi($id, $smt, $tahun) { return $id === 202 ? 0 : 90; }
	public function getTotalNilaiEvaluasi($id, $smt, $tahun, $mulai, $akhir)
	{
		$this->rentang = [$mulai, $akhir];
		return ['total_nilai' => $id === 201 ? 88.5 : 91];
	}
	public function getNotifOfficeTerkirim($tahun, $semester) { return [203 => '2026-12-31 08:00:00']; }
	public function getPegawaiDatatables($limit, $start, $search = null)
	{
		return [(object)['pengguna_id' => '201'], (object)['pengguna_id' => '202'], (object)['pengguna_id' => '203']];
	}
	public $rentang;
}

class FakeNotifikasi
{
	public $terkirim = [];
	public function pushInboxNotif($id, $ket, $link)
	{
		$this->terkirim[] = [$id, $ket, $link];
		return count($this->terkirim);
	}
}

class FakeInput
{
	public $data = [];
	public $method = 'post';
	public function post($key) { return $this->data[$key] ?? null; }
	public function method() { return $this->method; }
}

function panggil($aksi, array $post, $uid, $login_type = 'Karyawan', $method = 'post')
{
	$GLOBALS['uid'] = $uid;
	$GLOBALS['login_type'] = $login_type;
	$c = (new ReflectionClass('Hasil_evaluasi_semester'))->newInstanceWithoutConstructor();
	$c->input = new FakeInput();
	$c->input->data = $post;
	$c->input->method = $method;
	$c->md_notifikasi = new FakeNotifikasi();
	$c->md_hasil_evaluasi_semester = new FakeEvaluasi();
	ob_start();
	$c->$aksi();
	return [json_decode(ob_get_clean(), true), $c->md_notifikasi->terkirim, $c->md_hasil_evaluasi_semester];
}

ob_start(); // tahan output agar header() di controller tidak memicu peringatan
$periode = ['tahun' => '2026', 'semester' => '2'];

// 1. Karyawan biasa tidak boleh mengirim
foreach (['send_office_notif', 'send_office_bulk'] as $aksi) {
	list($res, $kirim) = panggil($aksi, $periode + ['id_pengguna' => '201'], 200);
	assert($res['status'] === false && $kirim === []);
}

// 2. GET dan periode tidak valid ditolak
list($res, $kirim) = panggil('send_office_bulk', $periode, 200, 'Hrd', 'get');
assert($res['status'] === false && $kirim === []);
list($res, $kirim) = panggil('send_office_bulk', ['tahun' => '2026', 'semester' => '3'], 200, 'Hrd');
assert($res['status'] === false && $kirim === []);

// 3. Kirim satu: penerima, isi, link, dan rentang tanggal benar
list($res, $kirim, $model) = panggil('send_office_notif', $periode + ['id_pengguna' => '201'], 744);
assert($res['status'] === true && count($kirim) === 1);
assert($kirim[0][0] === 201);
assert($kirim[0][1] === 'Hasil Evaluasi Semester 2 (Juli - Desember 2026) Anda: 88.50 (B - Baik). Klik untuk melihat rincian.');
assert($kirim[0][2] === 'hasil_evaluasi_semester/saya/2026/2');
assert($model->rentang === ['2026-07-01', '2026-12-31']);

// 4. Belum dinilai dan pegawai di luar daftar tidak dikirimi
foreach (['202', '999', ''] as $id) {
	list($res, $kirim) = panggil('send_office_notif', $periode + ['id_pengguna' => $id], 200, 'Hrd');
	assert($res['status'] === false && $kirim === []);
}

// 5. Kirim ulang satu orang diperbolehkan
list($res, $kirim) = panggil('send_office_notif', $periode + ['id_pengguna' => '203'], 200, 'Administrator');
assert($res['status'] === true && count($kirim) === 1);

// 6. Kirim semua melewati yang sudah dikirimi dan yang belum dinilai
list($res, $kirim) = panggil('send_office_bulk', $periode, 200, 'Hrd');
assert($res['jumlah'] === ['terkirim' => 1, 'sudah' => 1, 'belum_dinilai' => 1, 'gagal' => 0]);
assert(count($kirim) === 1 && $kirim[0][0] === 201);

ob_end_clean();
echo "OK\n";
