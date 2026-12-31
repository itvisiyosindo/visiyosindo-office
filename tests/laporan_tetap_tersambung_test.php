<?php
// Edit jobdesk tidak boleh memutus laporan mingguan, dan laporan yang sambungannya
// sudah putus harus tetap tampil. Butuh MySQL/MariaDB LOKAL kosong, jangan pakai database kantor:
// TEST_DB_SOCKET=/path/mysql.sock TEST_DB_NAME=uji_laporan php tests/laporan_tetap_tersambung_test.php
$socket = getenv('TEST_DB_SOCKET');
$nama   = getenv('TEST_DB_NAME');
if (!$socket || !$nama || strpos($nama, 'uji_') !== 0) {
    echo "SKIP: TEST_DB_SOCKET / TEST_DB_NAME (awalan uji_) belum diisi\n";
    exit(0);
}
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
define('ENVIRONMENT', 'testing');
define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
class CI_Model {}
function log_message($l, $m) { if ($l === 'error') fwrite(STDERR, $m . "\n"); }
function show_error($m) { throw new Exception(is_array($m) ? implode(' ', $m) : $m); }
function config_item($k) { return null; }
function is_php($v) { return version_compare(PHP_VERSION, $v, '>='); }
require BASEPATH . 'database/DB.php';
require APPPATH . 'models/Md_laporan.php';
require APPPATH . 'models/Md_jobdesc.php';
mysqli_report(MYSQLI_REPORT_OFF);

$db = DB(['hostname' => $socket, 'username' => getenv('TEST_DB_USER') ?: 'root', 'password' => '', 'database' => $nama,
    'dbdriver' => 'mysqli', 'char_set' => 'utf8mb4', 'dbcollat' => 'utf8mb4_general_ci', 'db_debug' => false], true);
foreach (['jobdesc', 'jobdesc_detail', 'laporan'] as $t) {
    $db->query("DROP TABLE IF EXISTS $t");
}
$db->query("CREATE TABLE jobdesc (id INT PRIMARY KEY AUTO_INCREMENT, id_pengguna INT, tgl_mulai DATE, tgl_selesai DATE)");
$db->query("CREATE TABLE jobdesc_detail (id INT PRIMARY KEY AUTO_INCREMENT, idPengguna INT, id_jobdesc INT, id_urut INT,
    point VARCHAR(10), nilai INT, deskripsi TEXT, link_sop TEXT, tgl_mulai DATE, tgl_selesai DATE, status INT)");
$db->query("CREATE TABLE laporan (id INT PRIMARY KEY AUTO_INCREMENT, tanggal DATE, id_pengaju INT, id_job INT, jobdesc TEXT,
    jenis TEXT, progress TEXT, kendala TEXT, solusi TEXT, status_pekerjaan TEXT, link TEXT, ket_hasil TEXT, pihak TEXT,
    keterangan TEXT, nilai TEXT, nilai_b TEXT, nilai_pencapaian_a TEXT, nilai_pencapaian_b TEXT, status INT,
    id_task_beta_log INT, created_at DATETIME)");

$lap = new Md_laporan(); $lap->db = $db;
$job = new Md_jobdesc(); $job->db = $db;
$cek = function ($ok, $msg) {
    if (!$ok) { fwrite(STDERR, "FAIL: $msg\n"); exit(1); }
};
$poin = function ($desk, $urut, $id = 0, $orang = 7) {
    return ['id' => $id, 'idPengguna' => $orang, 'id_jobdesc' => 1, 'id_urut' => $urut, 'point' => '1', 'nilai' => $urut == 1 ? 1 : 2,
        'deskripsi' => $desk, 'link_sop' => null, 'tgl_mulai' => '2026-01-01', 'tgl_selesai' => '2099-12-31', 'status' => 1];
};
$minggu = function ($orang = 7) use ($lap) { return $lap->getLaporanMingguanRev2('2026-12-21', '2026-12-27', $orang); };
$tersambung = function ($rows) {
    return count(array_filter($rows, function ($r) { return !empty($r->id_lap) && empty($r->is_lepas); }));
};
$lepas = function ($rows) {
    return array_values(array_filter($rows, function ($r) { return !empty($r->is_lepas); }));
};

$db->insert('jobdesc', ['id_pengguna' => 7, 'tgl_mulai' => '2026-01-01', 'tgl_selesai' => '2099-12-31']);
$job->syncJobdetail(1, 7, [$poin('JUDUL', 1), $poin('Urus izin', 2), $poin('Arsip dokumen', 3)]);
foreach ([[2, 'a', 1], [3, 'b', 1], [3, 'c', null], [3, 'terhapus', 3]] as $l) {
    $db->insert('laporan', ['tanggal' => '2026-12-22', 'id_pengaju' => 7, 'id_job' => $l[0], 'progress' => $l[1], 'status' => $l[2]]);
}
$cek($tersambung($minggu()) === 3 && !$lepas($minggu()), 'awal: 3 laporan tersambung');

// Edit: ubah tulisan, tukar urutan, tambah poin
$cek($job->syncJobdetail(1, 7, [$poin('JUDUL', 1, 1), $poin('Arsip dokumen kantor', 2, 3), $poin('Urus izin', 3, 2), $poin('Poin baru', 4)]), 'simpan');
$cek($tersambung($minggu()) === 3 && !$lepas($minggu()), 'setelah edit: laporan tetap tersambung');
$cek($db->count_all('jobdesc_detail') === 4, 'poin lama tidak dibuat ulang');

// Form lama tanpa id: dicocokkan lewat deskripsi
$job->syncJobdetail(1, 7, [$poin('JUDUL', 1), $poin('arsip  dokumen kantor', 2), $poin('Urus izin', 3), $poin('Poin baru', 4)]);
$cek($db->count_all('jobdesc_detail') === 4 && $tersambung($minggu()) === 3, 'cocok lewat deskripsi');

// Poin dihapus dari form: laporannya tetap tampil dengan nama jobdesk lama, tanpa point
$job->syncJobdetail(1, 7, [$poin('JUDUL', 1, 1), $poin('Urus izin', 2, 2), $poin('Poin baru', 3, 4)]);
$l = $lepas($minggu());
$cek(count($l) === 2 && $tersambung($minggu()) === 1, 'laporan dari poin yang dihapus tetap tampil');
$cek($l[0]->deskripsi === 'arsip  dokumen kantor' && $l[0]->point === null, 'nama jobdesk lama');

// Kasus Afylmardopila: baris jobdesk lama sudah hilang sama sekali
$db->query('UPDATE laporan SET id_job = id_job + 900');
$l = $lepas($minggu());
$cek(count($l) === 3 && $l[0]->deskripsi === 'Jobdesk lama (sudah diubah)', 'laporan yatim tampil, yang dihapus (status 3) tidak');
$cek(count(array_unique(array_column($l, 'id_lap'))) === 3, 'tidak dobel');
$cek(!array_filter($minggu(), function ($r) { return !empty($r->id_lap) && $r->progress === 'terhapus'; }), 'laporan terhapus tidak muncul');
$bulan = $lap->getLaporanPerBulanRev2('2026-12-01', '2026-12-31', 7);
$cek(count($bulan) === 3 && $bulan[0]->jobdesc_master !== '', 'rangkuman bulanan ikut');

// Jobdesk dialihkan ke orang lain: laporan orang pertama tidak ikut pindah
$db->query('UPDATE laporan SET id_job = 2');
$db->query('UPDATE jobdesc SET id_pengguna = 8');
$job->syncJobdetail(1, 8, [$poin('Urus izin', 1, 2, 8)]);
$cek($tersambung($minggu(8)) === 0 && !$lepas($minggu(8)), 'laporan tidak pindah orang');

echo "ALL TESTS PASSED\n";
