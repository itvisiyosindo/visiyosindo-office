<?php
// Self-check unit test untuk fitur update / edit Task_proyek::update()
define('BASEPATH', __DIR__ . '/');

$GLOBALS['__test_sess_id'] = 0;
$GLOBALS['__test_ajax']    = null;
$GLOBALS['__test_wa']      = [];

function grantAccessFor($x) {}
function sessPenggunaId() { return $GLOBALS['__test_sess_id']; }
function sessNama() { return ''; }
function isAdmin() { return $GLOBALS['__test_sess_id'] === 1; }
function isHrd() { return $GLOBALS['__test_sess_id'] === 744; }
function isEksekutif() { return false; }
function isGa() { return false; }
function hostWa($n) { return 'dev-' . $n; }
function addLog($a, $b) {}
function sendWa($payload) { $GLOBALS['__test_wa'][] = $payload; }
function ajaxReturnDie($status, $msg, $reload = false) {
    $GLOBALS['__test_ajax'] = ['status' => $status, 'msg' => $msg, 'reload' => $reload];
}

class FakeResult {
    private $rows;
    public function __construct($rows) { $this->rows = array_values($rows); }
    public function row() { return $this->rows[0] ?? null; }
    public function result() { return $this->rows; }
    public function num_rows() { return count($this->rows); }
}

class FakeDb {
    public $db_debug = false;
    public $tasks = [];
    public $users = [];
    public $logs  = [];
    private $table = '';
    private $wheres = [];

    public function query($sql) { return new FakeResult([]); }
    public function select($s) { return $this; }
    public function from($t) { $this->table = $t; $this->wheres = []; return $this; }
    public function where($k, $v = null) { $this->wheres[$k] = $v; return $this; }
    public function or_like($k, $v) { return $this; }
    public function group_start() { return $this; }
    public function group_end() { return $this; }

    public function get_where($t, $cond) {
        $this->table = $t;
        $this->wheres = $cond;
        return $this->get();
    }

    public function get() {
        $pool = $this->table === 'task_proyek' ? $this->tasks : ($this->table === 'pengguna' ? $this->users : []);
        $out = [];
        foreach ($pool as $row) {
            $ok = true;
            foreach ($this->wheres as $k => $v) {
                $val = $row->$k ?? null;
                if ((string)$val !== (string)$v) { $ok = false; break; }
            }
            if ($ok) $out[] = $row;
        }
        $this->wheres = [];
        return new FakeResult($out);
    }

    public function update($t, $data) {
        if ($t === 'task_proyek' && isset($this->wheres['id_task'])) {
            $id = (int)$this->wheres['id_task'];
            if (isset($this->tasks[$id])) {
                foreach ($data as $k => $v) { $this->tasks[$id]->$k = $v; }
                $this->wheres = [];
                return true;
            }
        }
        $this->wheres = [];
        return false;
    }

    public function insert($t, $data) {
        if ($t === 'task_proyek_log') {
            $this->logs[] = (object)$data;
        }
        return true;
    }
}

class FakeInput {
    public $postData = [];
    public function post($k, $xss = false) { return $this->postData[$k] ?? null; }
}

class FakeSession {
    public function userdata($k) { return ''; }
}

class FakeLoader {
    public function model($m) {}
    public function helper($h) {}
}

class FakeKpiModel {
    public function getAccountMergeMap() { return []; }
    public function resolveUserIds($id) { return [(int)$id]; }
}

if (!class_exists('CI_Controller')) {
    class CI_Controller {
        public $db;
        public $input;
        public $session;
        public $load;
        public $md_kpi_leaderboard;
        public function __construct() {
            $this->db = new FakeDb();
            $this->input = new FakeInput();
            $this->session = new FakeSession();
            $this->load = new FakeLoader();
            $this->md_kpi_leaderboard = new FakeKpiModel();
        }
    }
}

require_once __DIR__ . '/../application/controllers/Task_proyek.php';

function assertEq($actual, $expected, $label) {
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL [{$label}]: expected " . var_export($expected, true) . ", got " . var_export($actual, true) . "\n");
        exit(1);
    }
}

function makeController() {
    $c = new Task_proyek();
    $c->db->users = [
        10 => (object)['pengguna_id' => 10, 'nama' => 'Syarifah Annisa', 'username' => 'annisa', 'jabatan' => 'Staff', 'status' => 1, 'is_active' => 1, 'no_hp' => '0810', 'nohp' => ''],
        20 => (object)['pengguna_id' => 20, 'nama' => 'Mulia', 'username' => 'mulia', 'jabatan' => 'Staff Accounting', 'status' => 1, 'is_active' => 1, 'no_hp' => '0820', 'nohp' => ''],
        30 => (object)['pengguna_id' => 30, 'nama' => 'Sukma', 'username' => 'sukma', 'jabatan' => 'Staff Admin', 'status' => 1, 'is_active' => 1, 'no_hp' => '0830', 'nohp' => ''],
        40 => (object)['pengguna_id' => 40, 'nama' => 'Muhammad Tamrin', 'username' => 'tamrin', 'jabatan' => 'Manager', 'status' => 1, 'is_active' => 1, 'no_hp' => '0840', 'nohp' => ''],
        99 => (object)['pengguna_id' => 99, 'nama' => 'Orang Lain', 'username' => 'lain', 'jabatan' => 'Staff', 'status' => 1, 'is_active' => 1, 'no_hp' => '0899', 'nohp' => ''],
        744 => (object)['pengguna_id' => 744, 'nama' => 'Dian HRD', 'username' => 'dian', 'jabatan' => 'HRD', 'status' => 1, 'is_active' => 1, 'no_hp' => '08744', 'nohp' => ''],
    ];
    $c->db->tasks[372] = (object)[
        'id_task'         => 372,
        'kode_task'       => 'TSK/2026/12/372',
        'judul'           => 'Pengiriman Berkas Pembayaran untuk RSUD Raja Musa',
        'nama_proyek'     => 'Umum',
        'id_sasaran_mutu' => 'JOB_1',
        'nama_jobdesk'    => 'Jobdesk Mulia',
        'jenis'           => 'Urgent / Insidental',
        'prioritas'       => 'Urgent',
        'deskripsi'       => 'Kirim berkas segera',
        'id_pemberi'      => 10,
        'id_penerima'     => 20,
        'id_mengetahui'   => 40,
        'is_mandiri'      => 0,
        'status_task'     => 0,
        'tgl_mulai'       => '2026-12-16',
        'tgl_deadline'    => '2026-12-18',
        'lampiran_atasan' => '',
        'sp_level'        => 0,
        'is_deleted'      => 0,
    ];
    return $c;
}

// 1. Pemberi tugas mengalihkan penerima Mulia (20) -> Sukma (30)
$c = makeController();
$GLOBALS['__test_sess_id'] = 10;
$GLOBALS['__test_wa'] = [];
$c->input->postData = [
    'id_task'         => 372,
    'id_penerima'     => [30],
    'id_sasaran_mutu' => 'JOB_30',
    'nama_jobdesk'    => 'Jobdesk Sukma',
    'judul'           => 'Pengiriman Berkas Pembayaran untuk RSUD Raja Musa',
    'nama_proyek'     => 'Umum',
    'jenis'           => 'Urgent / Insidental',
    'prioritas'       => 'Urgent',
    'deskripsi'       => 'Kirim berkas segera',
    'id_mengetahui'   => 40,
    'tgl_mulai'       => '2026-12-16',
    'tgl_deadline'    => '2026-12-18',
    'lampiran_atasan' => '',
    'kirim_wa'        => 1,
];
$c->update();
assertEq($GLOBALS['__test_ajax']['status'], 'success', 'giver reassign Mulia -> Sukma succeeds');
assertEq($c->db->tasks[372]->id_penerima, 30, 'id_penerima updated to Sukma');
assertEq($c->db->tasks[372]->id_sasaran_mutu, 'JOB_30', 'jobdesk id updated');
assertEq(count($c->db->logs), 1, 'audit log created');
assertEq(count($GLOBALS['__test_wa']), 3, 'WA sent to old receiver, new receiver, and mengetahui');

// 2. User lain (bukan pemberi/HRD) ditolak
$c = makeController();
$GLOBALS['__test_sess_id'] = 99;
$c->input->postData = ['id_task' => 372, 'id_penerima' => [30], 'judul' => 'Ubah'];
$c->update();
assertEq($GLOBALS['__test_ajax']['status'], 'error', 'non-giver non-HRD blocked');

// 3. Task selesai dinilai (status 4) tidak boleh diedit
$c = makeController();
$c->db->tasks[372]->status_task = 4;
$GLOBALS['__test_sess_id'] = 10;
$c->input->postData = ['id_task' => 372, 'id_penerima' => [30], 'judul' => 'Ubah'];
$c->update();
assertEq($GLOBALS['__test_ajax']['status'], 'error', 'completed task blocked');

// 4. Task status 2 (sudah disubmit) melarang ganti penerima, tapi boleh edit judul
$c = makeController();
$c->db->tasks[372]->status_task = 2;
$GLOBALS['__test_sess_id'] = 10;
$c->input->postData = ['id_task' => 372, 'id_penerima' => [30], 'judul' => 'Ubah'];
$c->update();
assertEq($GLOBALS['__test_ajax']['status'], 'error', 'reassign blocked when status=2');

$c->input->postData = ['id_task' => 372, 'id_penerima' => [20], 'judul' => 'Judul Revisi Ringkas'];
$c->update();
assertEq($GLOBALS['__test_ajax']['status'], 'success', 'non-reassign edit allowed when status=2');
assertEq($c->db->tasks[372]->judul, 'Judul Revisi Ringkas', 'judul updated when status=2');

// 5. Mengalihkan task normal ke pemberi sendiri memaksa status=5 (ACC HRD) + notif HRD
$c = makeController();
$GLOBALS['__test_sess_id'] = 10;
$GLOBALS['__test_wa'] = [];
$c->input->postData = ['id_task' => 372, 'id_penerima' => [10], 'judul' => 'Pengiriman Berkas Pembayaran untuk RSUD Raja Musa', 'kirim_wa' => 1];
$c->update();
assertEq($GLOBALS['__test_ajax']['status'], 'success', 'reassign to self succeeds with HRD ACC gate');
assertEq($c->db->tasks[372]->is_mandiri, 1, 'is_mandiri set to 1');
assertEq($c->db->tasks[372]->status_task, 5, 'status_task forced to 5 (Menunggu ACC HRD)');

// 6. Mengalihkan task mandiri pending (status 5) ke orang lain langsung aktif (status 0)
$c = makeController();
$c->db->tasks[372]->id_penerima = 10;
$c->db->tasks[372]->is_mandiri  = 1;
$c->db->tasks[372]->status_task = 5;
$GLOBALS['__test_sess_id'] = 10;
$c->input->postData = ['id_task' => 372, 'id_penerima' => [30], 'judul' => 'Pengiriman Berkas Pembayaran untuk RSUD Raja Musa'];
$c->update();
assertEq($GLOBALS['__test_ajax']['status'], 'success', 'reassign pending mandiri to Sukma succeeds');
assertEq($c->db->tasks[372]->is_mandiri, 0, 'is_mandiri cleared');
assertEq($c->db->tasks[372]->status_task, 0, 'status_task activated to 0');

// 7. Task SP 3: pemberi biasa tidak boleh ganti penerima, HRD boleh
$c = makeController();
$c->db->tasks[372]->sp_level = 3;
$GLOBALS['__test_sess_id'] = 10;
$c->input->postData = ['id_task' => 372, 'id_penerima' => [30], 'judul' => 'Pengiriman Berkas Pembayaran untuk RSUD Raja Musa'];
$c->update();
assertEq($GLOBALS['__test_ajax']['status'], 'error', 'non-HRD blocked from reassigning SP3 task');

$GLOBALS['__test_sess_id'] = 744;
$c->update();
assertEq($GLOBALS['__test_ajax']['status'], 'success', 'HRD allowed to reassign SP3 task');

echo "ALL_TESTS_PASSED\n";
