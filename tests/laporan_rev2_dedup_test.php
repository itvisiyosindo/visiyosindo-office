<?php
define('BASEPATH', __DIR__ . '/../system/');

class CI_Model {}

class FakeQueryResult {
    private $rows;
    public function __construct(array $rows) { $this->rows = $rows; }
    public function num_rows() { return count($this->rows); }
    public function row() { return $this->rows[0] ?? null; }
    public function result() { return $this->rows; }
}

class FakeDb {
    public $db_debug = true;
    public $queries = [];
    public $parts = [];
    private $nextQueryResults = [];

    public function queueQueryResults(array $results) {
        $this->nextQueryResults = $results;
    }
    public function escape($v) { return "'" . addslashes((string)$v) . "'"; }
    public function query($sql) {
        $this->queries[] = $sql;
        $rows = array_shift($this->nextQueryResults);
        return new FakeQueryResult(is_array($rows) ? $rows : []);
    }
    public function select($s) { $this->parts['select'] = $s; return $this; }
    public function from($t) { $this->parts['from'] = $t; return $this; }
    public function join($t, $c, $type = '') { $this->parts['joins'][] = [$t, $c, $type]; return $this; }
    public function where($k, $v = null, $esc = null) { $this->parts['where'][] = ['AND', $k, $v]; return $this; }
    public function or_where($k, $v = null, $esc = null) { $this->parts['where'][] = ['OR', $k, $v]; return $this; }
    public function group_start() { $this->parts['where'][] = ['(']; return $this; }
    public function group_end() { $this->parts['where'][] = [')']; return $this; }
    public function order_by($c, $d) { $this->parts['order'][] = [$c, $d]; return $this; }
    public function get() { return new FakeQueryResult([]); }
}

require_once __DIR__ . '/../application/models/Md_laporan.php';

// Test 1: ketika ada jobdesc aktif yang cocok (id=25), query detail hanya menarik id_jobdesc=25 (plus baris yang punya l.id IS NOT NULL)
$db = new FakeDb();
$db->queueQueryResults([
    [(object)['Field' => 'id_task_beta_log']], // SHOW COLUMNS
    [(object)['id' => 25]],                    // SELECT j.id ... LIMIT 1
]);
$model = new Md_laporan();
$model->db = $db;
$model->getLaporanMingguanRev2('2026-12-07', '2026-12-13', 42);

assert(strpos($db->queries[1], 'LIMIT 1') !== false, 'Header query harus dibatasi LIMIT 1');
assert(strpos($db->queries[1], 'INNER JOIN laporan l3') !== false, 'Header query harus prioritaskan versi yang sudah punya laporan di minggu tersebut');
assert(strpos($db->queries[1], "j.tgl_selesai >= '2026-12-07'") !== false, 'Header query harus cek tgl_selesai >= start_date');
assert(strpos($db->queries[1], "j.tgl_mulai <= '2026-12-13'") !== false, 'Header query harus cek tgl_mulai <= end_date');
assert(strpos($db->parts['joins'][0][1], 'l.status != 3') !== false, 'Join laporan harus menyaring status != 3');

$foundActiveFilter = false;
$foundLapFallback  = false;
foreach ($db->parts['where'] as $w) {
    if (($w[1] ?? '') === 'jd.id_jobdesc' && ($w[2] ?? null) === 25) $foundActiveFilter = true;
    if (($w[1] ?? '') === 'l.id IS NOT NULL') $foundLapFallback = true;
}
assert($foundActiveFilter, 'Harus filter jd.id_jobdesc = 25');
assert($foundLapFallback, 'Harus tetap menyertakan baris yang sudah punya laporan (l.id IS NOT NULL)');

// Test 2: ketika user belum punya header jobdesc -> fallback tanpa filter id_jobdesc agar tidak kosong
$db2 = new FakeDb();
$db2->queueQueryResults([
    [], // header match kosong
    [], // fallback header kosong
]);
$model->db = $db2;
$model->getLaporanMingguanRev2('2026-12-07', '2026-12-13', 99);

foreach ($db2->parts['where'] as $w) {
    assert(($w[1] ?? '') !== 'jd.id_jobdesc', 'Fallback tanpa header tidak boleh memfilter id_jobdesc');
}

echo "ALL TESTS PASSED\n";
