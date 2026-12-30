<?php
function grantAccessForPerusahaan()
{
	$CI = get_instance();
	$perusahaan = 0;
	return $perusahaan;
}
/**
 * Grant Access Menu By Kelas Anggota
 */
function grantAccessForKelas($list)
{
	$CI = get_instance();
	if (!in_array($CI->session->userdata('kelas'), $list) && $CI->session->userdata('login_type') == 'Anggota')
		redirect(base_url());
}

/**
 * Grant Acces & Login Type Check
 */
function grantAccessFor($list)
{
	$CI = get_instance();
	if ($list == 'all') {
		$list = array('Administrator', 'Hrd', 'Karyawan', 'Ga');
	}
	$pass = 0;
	$curr_id = sessPenggunaId();
	foreach ($list as $row) {
		if ($CI->session->userdata('login_type') == $row) {
			$pass++;
		} elseif (is_numeric($row) && $curr_id == $row) {
			$pass++;
		}
	}
	if (!$pass) {
		if (!is_cli()) {
			if ($CI->input->is_ajax_request()) {
				$CI->output
					->set_status_header(401)
					->set_content_type('application/json', 'utf-8')
					->set_output(json_encode(array(
						'status' => 'error',
						'msg' => 'Sesi login telah habis. Silakan login ulang.'
					)))
					->_display();
				exit;
			}
			redirect(base_url());
		}
	}
	if (function_exists('handleUniversalApprovalRejection')) {
		handleUniversalApprovalRejection();
	}
	trackUserOnlineActivity();
}

function trackUserOnlineActivity()
{
	if (is_cli()) return;
	$CI = get_instance();
	if ($CI->input->is_ajax_request()) return;

	$uid = (int) sessPenggunaId();
	if ($uid <= 0) return;

	static $tracked = false;
	if ($tracked) return;
	$tracked = true;

	$uri = trim((string) $CI->uri->uri_string(), '/');
	if (strpos($uri, 'log/online') === 0 || strpos($uri, 'internal_chat') === 0) {
		return;
	}

	$seg1 = ucwords(str_replace(array('_', '-'), ' ', (string) $CI->uri->segment(1)));
	$seg2 = ucwords(str_replace(array('_', '-'), ' ', (string) $CI->uri->segment(2)));
	$pageLabel = trim($seg1 . ($seg2 ? ' / ' . $seg2 : ''));
	if ($pageLabel === '') {
		$pageLabel = 'Dashboard';
	}

	$ip = !empty($_SERVER['REMOTE_ADDR']) ? substr($_SERVER['REMOTE_ADDR'], 0, 45) : '127.0.0.1';
	$now = date('Y-m-d H:i:s');

	@$CI->db->query("CREATE TABLE IF NOT EXISTS `user_online_activity` (
		`pengguna_id` INT(11) NOT NULL,
		`current_url` VARCHAR(255) DEFAULT NULL,
		`current_page` VARCHAR(150) DEFAULT NULL,
		`ip_address` VARCHAR(45) DEFAULT NULL,
		`last_activity` DATETIME NOT NULL,
		PRIMARY KEY (`pengguna_id`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	@$CI->db->query(
		"INSERT INTO `user_online_activity` (`pengguna_id`, `current_url`, `current_page`, `ip_address`, `last_activity`)
		 VALUES (?, ?, ?, ?, ?)
		 ON DUPLICATE KEY UPDATE
		   `current_url` = VALUES(`current_url`),
		   `current_page` = VALUES(`current_page`),
		   `ip_address` = VALUES(`ip_address`),
		   `last_activity` = VALUES(`last_activity`)",
		array($uid, substr($uri ?: 'dashboard', 0, 255), substr($pageLabel, 0, 150), $ip, $now)
	);
}

//function isPenggunaIdBy($penggunaid){
//  $CI = get_instance();
//return $CI->session->userdata('pengguna_id')=='29' ? TRUE : FALSE;
//}

function isAdmin()
{
	$CI = get_instance();
	return $CI->session->userdata('login_type') == 'Administrator' ? TRUE : FALSE;
}

function isHrd()
{
	$CI = get_instance();
	return $CI->session->userdata('login_type') == 'Hrd' ? TRUE : FALSE;
}

function isGa()
{
	$CI = get_instance();
	$loginType = (string)$CI->session->userdata('login_type');
	if ($loginType === 'Ga' || strcasecmp($loginType, 'General Affair') === 0) {
		return TRUE;
	}
	$uid = (int)sessPenggunaId();
	$gaId = defined('GA_USER_ID') ? (int)GA_USER_ID : 771;
	if ($uid > 0 && ($uid === 58 || $uid === 771 || $uid === $gaId)) {
		return TRUE;
	}
	$jabatan = strtolower((string)$CI->session->userdata('jabatan'));
	if (strpos($jabatan, 'general affair') !== false) {
		return TRUE;
	}
	return FALSE;
}

function isGudangUser()
{
	$CI = get_instance();
	if ($CI->session->userdata('login_type') == 'Administrator') {
		return TRUE;
	}
	$pengguna_id = sessPenggunaId();
	if (empty($pengguna_id)) {
		return FALSE;
	}
	
	static $is_gudang = null;
	if ($is_gudang !== null) {
		return $is_gudang;
	}
	
	$user = $CI->db->select('p.jabatan, d.nama AS nama_divisi')
		->from('pengguna p')
		->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
		->where('p.pengguna_id', $pengguna_id)
		->limit(1)
		->get()
		->row();
	if ($user) {
		$combined = strtolower(trim((string)($user->jabatan ?? '') . ' ' . (string)($user->nama_divisi ?? '')));
		if (strpos($combined, 'warehouse') !== false ||
			strpos($combined, 'gudang') !== false ||
			strpos($combined, 'logistik') !== false ||
			strpos($combined, 'inventory') !== false ||
			strpos($combined, 'pjt') !== false) {
			$is_gudang = TRUE;
			return TRUE;
		}
	}
	
	$is_gudang = FALSE;
	return FALSE;
}

function isKaryawan()
{
	$CI = get_instance();
	return $CI->session->userdata('login_type') == 'Karyawan' ? TRUE : FALSE;
}

function isAccountingUser()
{
	$CI = get_instance();
	if ($CI->session->userdata('login_type') == 'Administrator') {
		return TRUE;
	}
	$uid = (int) sessPenggunaId();
	if ($uid > 0 && isset($CI->db) && $CI->db->table_exists('acc_user_role')) {
		$r = $CI->db->select('role_code')->where('pengguna_id', $uid)->where('is_active', 1)->get('acc_user_role')->row();
		if ($r && !empty($r->role_code)) {
			return TRUE;
		}
	}
	$allowed_ids = [54, 110, 79, 106, 107, 714, 764, 777, 87, 23, 64, 754];
	if (in_array($uid, $allowed_ids, true) || isSukma()) {
		return TRUE;
	}
	return FALSE;
}

/**
 * Granular Accounting RBAC / Segregation of Duties (SoD) role resolver.
 * Roles: ADMIN, MANAGER, SUPERVISOR, STAFF_AR, STAFF_AP, KASIR, STAFF_TAX, AUDITOR, GENERAL (legacy fallback).
 */
function getAccountingRole($penggunaId = null)
{
	$CI = get_instance();
	if ($penggunaId === null && $CI->session->userdata('login_type') == 'Administrator') {
		return 'ADMIN';
	}
	$uid = $penggunaId !== null ? (int) $penggunaId : (int) sessPenggunaId();
	if ($uid <= 0) {
		return null;
	}
	static $roleCache = [];
	if (array_key_exists($uid, $roleCache)) {
		return $roleCache[$uid];
	}
	if (isset($CI->db) && $CI->db->table_exists('acc_user_role')) {
		$row = $CI->db->select('role_code')->where('pengguna_id', $uid)->where('is_active', 1)->get('acc_user_role')->row();
		if ($row && !empty($row->role_code)) {
			$roleCache[$uid] = strtoupper(trim((string) $row->role_code));
			return $roleCache[$uid];
		}
	}
	$allowed_ids = [54, 110, 79, 106, 107, 714, 764, 777, 87, 23, 64, 754];
	$isAllowed = in_array($uid, $allowed_ids, true) || ($penggunaId === null && isSukma());
	$roleCache[$uid] = $isAllowed ? 'GENERAL' : null;
	return $roleCache[$uid];
}

function isAccountingReadOnly()
{
	return getAccountingRole() === 'AUDITOR';
}

function hasAccountingRole(array $roles)
{
	$role = getAccountingRole();
	if ($role === null) {
		return FALSE;
	}
	if ($role === 'ADMIN') {
		return TRUE;
	}
	$upper = array_map('strtoupper', $roles);
	return in_array($role, $upper, true);
}

function canApproveAccounting()
{
	return hasAccountingRole(['ADMIN', 'MANAGER', 'SUPERVISOR']);
}



function sessPenggunaId()
{
	$CI = get_instance();
	return decrypt($CI->session->userdata('pengguna_id'));
}

function sessNama()
{
	$CI = get_instance();
	return $CI->session->userdata('nama');
}

function isYuliannisa()
{
	// shortcut: cek nama & email sesi (tanpa spasi) karena pengguna_id tidak dapat diverifikasi ke DB produksi dari lokal
	$nama  = strtolower(preg_replace('/\s+/', '', (string) sessNama()));
	$email = strtolower((string) sessEmail());
	return (
		strpos($nama, 'yuliannisa') !== false ||
		strpos($nama, 'yulianisa') !== false ||
		strpos($email, 'yuliannisa') !== false ||
		strpos($email, 'yulianisa') !== false
	);
}

function isBobAriyos()
{
	// shortcut: fallback cek nama/email sesi karena pengguna_id akun kedua tidak dapat diverifikasi ke DB produksi dari lokal; kunci ke pengguna_id tetap bila sudah diverifikasi
	if ((int) sessPenggunaId() === 54) {
		return TRUE;
	}
	$nama  = strtolower(preg_replace('/\s+/', '', (string) sessNama()));
	$email = strtolower(preg_replace('/[^a-z0-9]/', '', (string) sessEmail()));
	return (
		strpos($nama, 'bobariyos') !== false ||
		strpos($email, 'bobariyos') !== false
	);
}

function isMeilinaSafitri()
{
	// shortcut: fallback cek nama/email sesi karena potensi akun ganda tidak dapat diverifikasi ke DB produksi dari lokal; kunci ke pengguna_id tetap bila sudah diverifikasi
	if ((int) sessPenggunaId() === 23) {
		return TRUE;
	}
	$nama  = strtolower(preg_replace('/\s+/', '', (string) sessNama()));
	$email = strtolower(preg_replace('/[^a-z0-9]/', '', (string) sessEmail()));
	return (
		strpos($nama, 'meilinasafitri') !== false ||
		strpos($email, 'meilinasafitri') !== false
	);
}

function isSgmUser()
{
	$CI = get_instance();
	$uid = (int) sessPenggunaId();
	if ($uid <= 0) {
		return FALSE;
	}

	// ID karyawan SGM yang tercatat di aplikasi (includes_aside_helpdesk & Audit)
	if (in_array($uid, [68, 721, 743, 767], true)) {
		return TRUE;
	}

	// shortcut: fallback nama pemohon Head of SGM karena pengguna_id produksi tidak dicek dari lokal; kunci ke ID tetap bila sudah diverifikasi
	$namaLower = strtolower(trim((string) sessNama()));
	if (strpos($namaLower, 'sinta kartika') !== false) {
		return TRUE;
	}

	static $cache = [];
	if (isset($cache[$uid])) {
		return $cache[$uid];
	}

	$combined = strtolower(trim((string) $CI->session->userdata('jabatan')));
	if (isset($CI->db)) {
		$origDebug = $CI->db->db_debug;
		$CI->db->db_debug = FALSE;
		$row = @$CI->db->select('p.jabatan, d.nama AS nama_divisi')
			->from('pengguna p')
			->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
			->where('p.pengguna_id', $uid)
			->limit(1)
			->get()
			->row();
		$CI->db->db_debug = $origDebug;
		if ($row) {
			$combined = strtolower(trim((string) ($row->jabatan ?? '') . ' ' . (string) ($row->nama_divisi ?? '')));
		}
	}

	$cache[$uid] = ($combined !== '' && preg_match('/\bsgm\b|sumpah\s*gajah\s*mada|gajah\s*mada/i', $combined) === 1);
	return $cache[$uid];
}

function isSgmHead()
{
	if (!isSgmUser()) {
		return FALSE;
	}
	$namaLower = strtolower(trim((string) sessNama()));
	if (strpos($namaLower, 'sinta kartika') !== false) {
		return TRUE;
	}
	$CI = get_instance();
	$uid = (int) sessPenggunaId();
	$jabatan = strtolower(trim((string) $CI->session->userdata('jabatan')));
	if ($jabatan === '' && isset($CI->db) && $uid > 0) {
		$origDebug = $CI->db->db_debug;
		$CI->db->db_debug = FALSE;
		$row = @$CI->db->select('jabatan')->from('pengguna')->where('pengguna_id', $uid)->limit(1)->get()->row();
		$CI->db->db_debug = $origDebug;
		$jabatan = $row ? strtolower(trim((string) $row->jabatan)) : '';
	}
	return ($jabatan !== '' && preg_match('/\b(head|kepala|manager|pimpinan)\b/i', $jabatan) === 1);
}

function isSintaKartika()
{
	// shortcut: cek nama/email sesi karena pengguna_id Sinta Kartika belum dikunci dari DB produksi; tambahkan ID tetap bila sudah diverifikasi
	$nama  = strtolower(preg_replace('/\s+/', '', (string) sessNama()));
	$email = strtolower(preg_replace('/[^a-z0-9]/', '', (string) sessEmail()));
	return (
		strpos($nama, 'sintakartika') !== false ||
		strpos($email, 'sintakartika') !== false
	);
}

function canAccessSppSgmPersetujuan()
{
	return (isAdmin() || isSintaKartika() || isMeilinaSafitri() || isBobAriyos()) ? TRUE : FALSE;
}

function canAccessSppSgm()
{
	return (isAdmin() || isSgmUser() || isSintaKartika() || isMeilinaSafitri() || isBobAriyos()) ? TRUE : FALSE;
}

function canCreateSppSgm()
{
	return (isAdmin() || isSgmUser() || isSintaKartika()) ? TRUE : FALSE;
}

function isSukma()
{
	// shortcut: fallback cek nama/email sesi karena potensi akun ganda tidak dapat diverifikasi ke DB produksi dari lokal; kunci ke pengguna_id tetap bila sudah diverifikasi
	if ((int) sessPenggunaId() === 754) {
		return TRUE;
	}
	$nama  = strtolower(preg_replace('/\s+/', '', (string) sessNama()));
	$email = strtolower(preg_replace('/[^a-z0-9]/', '', (string) sessEmail()));
	return (
		strpos($nama, 'sukma') !== false ||
		strpos($email, 'sukma') !== false
	);
}

function sessTelepon()
{
	$CI = get_instance();
	return $CI->session->userdata('no_hp');
}

function sessEmail()
{
	$CI = get_instance();
	return $CI->session->userdata('email');
}

function sessAnggotaId()
{
	$CI = get_instance();
	return decrypt($CI->session->userdata('anggota_id'));
}

function isEksetkutif()
{
	$CI = get_instance();
	return $CI->session->userdata('hirarki') == '1' ? TRUE : FALSE;
}

// Correctly spelled alias for executive-level check
function isEksekutif()
{
	$CI = get_instance();
	return $CI->session->userdata('hirarki') == '1' ? TRUE : FALSE;
}

function isKepalaDivisi()
{
	$CI = get_instance();
	return $CI->session->userdata('hirarki') == '2' ? TRUE : FALSE;
}

function isAdminDivisi()
{
	$CI = get_instance();
	return $CI->session->userdata('hirarki') == '3' ? TRUE : FALSE;
}

function isPic()
{
	$CI = get_instance();
	return $CI->session->userdata('hirarki') == '4' ? TRUE : FALSE;
}

function isAdminInventory()
{
	$CI = get_instance();
	return $CI->session->userdata('login_type_inventory') == 'Administrator' ? TRUE : FALSE;
}


function isMarketing()
{
	$CI = get_instance();
	return $CI->session->userdata('login_type_inventory') == 'Marketing' ? TRUE : FALSE;
}

function isTeamMarketing()
{
	$CI = get_instance();
	return $CI->session->userdata('id_divisi') == 3 ? TRUE : FALSE;
}

function isCRO()
{
	$CI = get_instance();
	$uid = (int)sessPenggunaId();
	$jabatan = strtolower((string)$CI->session->userdata('jabatan'));
	return ($CI->session->userdata('id_divisi') == 9
		|| in_array($uid, [33, 72, 725], true)
		|| strpos($jabatan, 'customer relation') !== false
		|| preg_match('/\bcro\b/', $jabatan)) ? TRUE : FALSE;
}

function canViewLeaderboardKpi()
{
	return (int)sessPenggunaId() > 0;
}

function canExportKpiExcel()
{
	$CI = get_instance();
	$uid = (int)sessPenggunaId();
	if (isAdmin() || $uid === 1 || in_array($uid, [54, 69, 744], true) || isBobAriyos()) {
		return TRUE;
	}
	if ($uid <= 0) {
		return FALSE;
	}
	static $cache = [];
	if (isset($cache[$uid])) {
		return $cache[$uid];
	}
	$jabatan = strtolower((string)$CI->session->userdata('jabatan'));
	if ($jabatan === '' && isset($CI->db)) {
		$row = $CI->db->select('jabatan')->from('pengguna')->where('pengguna_id', $uid)->limit(1)->get()->row();
		$jabatan = $row ? strtolower((string)$row->jabatan) : '';
	}
	// Hanya HR/HRGA/HRD/Personalia, Admin, dan Direktur Bob Ariyos (bukan semua akun level Hrd seperti GM/Finance/GA non-HR)
	$cache[$uid] = ($jabatan !== '' && preg_match('/\b(hr|hrd|hrga|human resource|personalia)\b/', $jabatan)) ? TRUE : FALSE;
	return $cache[$uid];
}

function isLegalOfficer()
{
	$CI = get_instance();
	return $CI->session->userdata('id_divisi') == 8 ? TRUE : FALSE;
}

function isLegalUser()
{
	$CI = get_instance();
	if (isLegalOfficer()) {
		return TRUE;
	}
	$jabatan = strtolower((string)$CI->session->userdata('jabatan'));
	return ($jabatan !== '' && strpos($jabatan, 'legal') !== false) ? TRUE : FALSE;
}

function isAdminVisilab()
{
	static $cache = [];
	$CI = get_instance();
	$uid = (int) sessPenggunaId();
	if ($uid <= 0) {
		return FALSE;
	}
	if (array_key_exists($uid, $cache)) {
		return $cache[$uid];
	}
	// shortcut: mengikuti pola ID & jabatan/divisi Visilab di Po_system.php karena DB produksi tidak dapat dicek lokal
	if (in_array($uid, [754, 75, 83], true) || (function_exists('isSukma') && isSukma())) {
		$cache[$uid] = TRUE;
		return TRUE;
	}
	$jabatan = strtolower((string) $CI->session->userdata('jabatan'));
	if ($jabatan !== '' && strpos($jabatan, 'visilab') !== false) {
		$cache[$uid] = TRUE;
		return TRUE;
	}
	if (isset($CI->db)) {
		$origDebug = $CI->db->db_debug;
		$CI->db->db_debug = FALSE;
		$row = @$CI->db->select('p.jabatan, d.nama AS nama_divisi')
			->from('pengguna p')
			->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
			->where('p.pengguna_id', $uid)
			->limit(1)
			->get()
			->row();
		$CI->db->db_debug = $origDebug;
		if ($row) {
			$combined = strtolower(trim((string) ($row->jabatan ?? '') . ' ' . (string) ($row->nama_divisi ?? '')));
			if (strpos($combined, 'visilab') !== false) {
				$cache[$uid] = TRUE;
				return TRUE;
			}
		}
	}
	$cache[$uid] = FALSE;
	return FALSE;
}

function isFinanceUser()
{
	static $cache = [];
	$CI = get_instance();
	$uid = (int) sessPenggunaId();
	if ($uid <= 0) {
		return FALSE;
	}
	if (array_key_exists($uid, $cache)) {
		return $cache[$uid];
	}
	$jabatan = strtolower((string) $CI->session->userdata('jabatan'));
	if ($jabatan !== '' && (strpos($jabatan, 'finance') !== false || strpos($jabatan, 'keuangan') !== false)) {
		$cache[$uid] = TRUE;
		return TRUE;
	}
	if (isset($CI->db)) {
		$origDebug = $CI->db->db_debug;
		$CI->db->db_debug = FALSE;
		$row = @$CI->db->select('p.jabatan, d.nama AS nama_divisi')
			->from('pengguna p')
			->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
			->where('p.pengguna_id', $uid)
			->limit(1)
			->get()
			->row();
		$CI->db->db_debug = $origDebug;
		if ($row) {
			$combined = strtolower(trim((string) ($row->jabatan ?? '') . ' ' . (string) ($row->nama_divisi ?? '')));
			if (strpos($combined, 'finance') !== false || strpos($combined, 'keuangan') !== false) {
				$cache[$uid] = TRUE;
				return TRUE;
			}
		}
	}
	$cache[$uid] = FALSE;
	return FALSE;
}

function canManagePiutangMacet()
{
	$uid = (int) sessPenggunaId();
	// CRO, Dirangga (106, 107), Finance, Bob Ariyos (54, 79, 110), Meilina (23), Yola (33), Administrator
	return (isAdmin()
		|| isCRO()
		|| isFinanceUser()
		|| in_array($uid, [106, 107, 54, 79, 110, 23, 33], true)) ? TRUE : FALSE;
}

function canAccPiutangMacet()
{
	$uid = (int) sessPenggunaId();
	// Dirangga (106, 107), Finance, Bob Ariyos (54, 79, 110), Meilina (23), Administrator
	return (isAdmin()
		|| isFinanceUser()
		|| in_array($uid, [106, 107, 54, 79, 110, 23], true)) ? TRUE : FALSE;
}

function isHrUser()
{
	static $cache = [];
	$CI = get_instance();
	$uid = (int) sessPenggunaId();
	if ($uid <= 0) {
		return FALSE;
	}
	if (isHrd()) {
		return TRUE;
	}
	if (array_key_exists($uid, $cache)) {
		return $cache[$uid];
	}
	$jabatan = strtolower((string) $CI->session->userdata('jabatan'));
	if ($jabatan !== '' && preg_match('/\b(hr|hrd|hrga|human resource|personalia)\b/', $jabatan)) {
		$cache[$uid] = TRUE;
		return TRUE;
	}
	if (isset($CI->db)) {
		$origDebug = $CI->db->db_debug;
		$CI->db->db_debug = FALSE;
		$row = @$CI->db->select('p.jabatan, d.nama AS nama_divisi')
			->from('pengguna p')
			->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
			->where('p.pengguna_id', $uid)
			->limit(1)
			->get()
			->row();
		$CI->db->db_debug = $origDebug;
		if ($row) {
			$combined = strtolower(trim((string) ($row->jabatan ?? '') . ' ' . (string) ($row->nama_divisi ?? '')));
			if ($combined !== '' && preg_match('/\b(hr|hrd|hrga|human resource|personalia)\b/', $combined)) {
				$cache[$uid] = TRUE;
				return TRUE;
			}
		}
	}
	$cache[$uid] = FALSE;
	return FALSE;
}

function isMarketingUser()
{
	static $cache = [];
	$CI = get_instance();
	$uid = (int) sessPenggunaId();
	if ($uid <= 0) {
		return FALSE;
	}
	if (isTeamMarketing() || isMarketing()) {
		return TRUE;
	}
	if (array_key_exists($uid, $cache)) {
		return $cache[$uid];
	}
	$jabatan = strtolower((string) $CI->session->userdata('jabatan'));
	if ($jabatan !== '' && strpos($jabatan, 'marketing') !== false) {
		$cache[$uid] = TRUE;
		return TRUE;
	}
	if (isset($CI->db)) {
		$origDebug = $CI->db->db_debug;
		$CI->db->db_debug = FALSE;
		$row = @$CI->db->select('p.jabatan, d.nama AS nama_divisi')
			->from('pengguna p')
			->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
			->where('p.pengguna_id', $uid)
			->limit(1)
			->get()
			->row();
		$CI->db->db_debug = $origDebug;
		if ($row) {
			$combined = strtolower(trim((string) ($row->jabatan ?? '') . ' ' . (string) ($row->nama_divisi ?? '')));
			if ($combined !== '' && strpos($combined, 'marketing') !== false) {
				$cache[$uid] = TRUE;
				return TRUE;
			}
		}
	}
	$cache[$uid] = FALSE;
	return FALSE;
}

function canAccessPiutangMacet()
{
	$uid = (int) sessPenggunaId();
	if ($uid <= 0) {
		return FALSE;
	}
	// Administrator, CRO, HR, semua Marketing, Finance, Dirangga (106, 107), Dian (744), Bob Ariyos (54, 79, 110), Meilina (23), Yola (33)
	return (isAdmin()
		|| isCRO()
		|| isHrUser()
		|| isMarketingUser()
		|| isFinanceUser()
		|| in_array($uid, [106, 107, 744, 54, 79, 110, 23, 33], true)) ? TRUE : FALSE;
}

function canManageCctv()
{
	return isAdmin() ? TRUE : FALSE;
}

function canAccessCctv()
{
	$CI = get_instance();
	$uid = (int) sessPenggunaId();
	if ($uid <= 0) {
		return FALSE;
	}
	if (isAdmin()) {
		return TRUE;
	}

	static $cache = [];
	if (isset($cache[$uid])) {
		return $cache[$uid];
	}

	// Hanya cek jabatan (bukan level 'Hrd', hirarki=1, atau nama divisi) agar GM/Finance/Accounting/Komisaris/OB tidak ikut lolos
	$jabatan = strtolower(trim((string) $CI->session->userdata('jabatan')));
	if ($jabatan === '' && isset($CI->db)) {
		$row = $CI->db->select('jabatan')
			->from('pengguna')
			->where('pengguna_id', $uid)
			->limit(1)
			->get()
			->row();
		$jabatan = $row ? strtolower(trim((string) $row->jabatan)) : '';
	}

	$allowed = ($jabatan !== '' && preg_match('/\b(hr|hrd|hrga|human resource|personalia|direktur|directur|director|security|satpam|keamanan)\b/', $jabatan))
		? TRUE
		: FALSE;

	$cache[$uid] = $allowed;
	return $allowed;
}

function isEngineerTeam()
{
	$CI = get_instance();
	return $CI->session->userdata('id_divisi') == 7 ? TRUE : FALSE;
}

function isStafAdmin()
{
	$CI = get_instance();
	return $CI->session->userdata('login_type_inventory') == 'StaffAdmin' ? TRUE : FALSE;
}

function canEditStockDetailInfo()
{
	if (isAdmin() || isAdminInventory() || isStafAdmin()) {
		return TRUE;
	}
	$uid = (int)sessPenggunaId();
	// Samakan dengan daftar user yang memiliki akses edit di Penerimaan Barang (termasuk PJT/Warehouse)
	return in_array($uid, [1, 7, 15, 33, 61, 749, 769], true);
}

function isUmum()
{
	$CI = get_instance();
	return $CI->session->userdata('login_type_inventory') == 'Umum' ? TRUE : FALSE;
}



function totalnotifikasimasuk()
{
	$CI = get_instance();
	$pengguna_id = decrypt($CI->session->userdata('pengguna_id'));
	if ($pengguna_id == 1) {
		return $CI->md_notifikasi->countMasukAdmin();
	} else {
		return $CI->md_notifikasi->countMasuk($pengguna_id);
	}
}

function notifikasimasuk()
{
	$CI = get_instance();
	$pengguna_id = decrypt($CI->session->userdata('pengguna_id'));
	if ($pengguna_id == 1) {
		return $CI->md_notifikasi->notifikasimasukadmin();
	} else {
		return $CI->md_notifikasi->notifikasimasuk($pengguna_id);
	}
}

function dokumenproduct()
{
	$CI = get_instance();
	return $CI->md_dokumen->getKategoriProductAktif();
}

function dokumenvisilab()
{
	$CI = get_instance();
	return $CI->md_dokumen->getKategoriVisilabAktif();
}

/**
 * Get current company/perusahaan ID
 * Default: 1 (PT. Visi Yosindo Medikal)
 */
function perusahaan()
{
	return 1;
}
