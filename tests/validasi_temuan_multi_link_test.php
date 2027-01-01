<?php
// Satu temuan bisa menyimpan banyak link bukti, dan link lama tidak boleh hilang.
define('BASEPATH', __DIR__ . '/../');
define('APPPATH', __DIR__ . '/../application/');
if (!class_exists('CI_Model')) {
    class CI_Model { public function __construct() {} }
}
require_once APPPATH . 'models/Md_audit_system.php';

class FakeHasil {
    private $row;
    public function __construct($row) { $this->row = $row; }
    public function num_rows() { return $this->row ? 1 : 0; }
    public function row_array() { return $this->row; }
}
class FakeDb {
    public $db_debug = true;
    public $row = null;
    public $gagal = false;
    public $conn_id = true;
    public function query() { return new FakeHasil(['ada' => 1]); }
    public function get_where() { return new FakeHasil($this->row); }
    public function where() { return $this; }
    public function insert_id() { return 1; }
    public function insert($t, $d) { if ($this->gagal) return false; $this->row = $d; return true; }
    public function update($t, $d) { if ($this->gagal) return false; $this->row = array_merge($this->row, $d); return true; }
}

$cek = function ($ok, $msg) {
    if (!$ok) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
};
$m = (new ReflectionClass('Md_audit_system'))->newInstanceWithoutConstructor();
$m->db = new FakeDb();
$a = 'https://drive.google.com/a?x=1,2';
$b = 'https://drive.google.com/b';
$c = 'https://drive.google.com/c';

$cek(Md_audit_system::pecahLinkValidasi($a) === [$a], 'link tunggal data lama berubah');
$cek(Md_audit_system::pecahLinkValidasi(null) === [], 'kolom kosong harus jadi daftar kosong');
$cek(Md_audit_system::pecahLinkValidasi("$a\r\n\r\n $b \n$a") === [$a, $b], 'pemecahan banyak link salah');

$simpan = function ($user, $link) use ($m) { return $m->saveValidasiAuditee($user, 'X', 2026, ['link_validasi' => $link]); };
$cek($simpan(1, "$a\n$b")['success'] && $m->db->row['link_validasi'] === "$a\n$b", 'dua link tidak tersimpan');
$cek(!$simpan(1, " \n ")['success'] && $m->db->row['link_validasi'] === "$a\n$b", 'kiriman kosong menghapus link lama');
$simpan(2, $c);
$cek($m->db->row['link_validasi'] === "$a\n$b\n$c", 'link karyawan lain tertimpa');
$simpan(2, $c);
$cek($m->db->row['link_validasi'] === $c, 'pemilik data harus bisa menghapus link dari form');
$m->db->gagal = true;
$cek(!$simpan(2, $a)['success'], 'gagal simpan dilaporkan berhasil');

echo "OK validasi_temuan_multi_link_test\n";
