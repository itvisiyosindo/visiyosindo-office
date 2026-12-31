<?php
defined('BASEPATH') or exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Jadwal_instalasi extends CI_Controller
{
    private $pendingNotifs = [];

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_jadwal_instalasi');
        $this->load->model('Md_visilab_personil');
        $this->load->model('Md_notifikasi');
        $this->load->model('Md_internal_chat');
        $this->load->helper(['url', 'form', 'whatsapp_helper']);
        $this->Md_jadwal_instalasi->ensureTable();
    }

    private function releaseSession()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
    }

    private function safeJsonEncode($payload)
    {
        $flags = JSON_UNESCAPED_UNICODE;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }
        $json = json_encode($payload, $flags);
        if ($json === false) {
            $json = json_encode(['status' => false, 'message' => 'Gagal memformat response JSON.']);
        }
        return $json;
    }

    /**
     * Kirim JSON dengan header anti-cache. Jika ada antrean notifikasi WA/Chat,
     * response langsung dikirim & koneksi HTTP ditutup dulu agar UI instan (<150ms),
     * lalu notifikasi dijalankan di background (fastcgi/litespeed_finish_request).
     */
    private function jsonOut($payload, $status = 200)
    {
        $json = $this->safeJsonEncode($payload);
        if (empty($this->pendingNotifs)) {
            $this->output
                ->set_status_header($status)
                ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
                ->set_header('Pragma: no-cache')
                ->set_header('Expires: 0')
                ->set_content_type('application/json', 'utf-8')
                ->set_output($json);
            return;
        }

        $actorName = function_exists('sessNama') && sessNama() ? (string) sessNama() : '';
        $actorId = function_exists('sessPenggunaId') ? (int) sessPenggunaId() : 0;
        $this->releaseSession();

        @ignore_user_abort(true);
        @ini_set('zlib.output_compression', '0');
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        http_response_code((int) $status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('Content-Encoding: none');
        header('Content-Length: ' . strlen($json));
        header('Connection: close');
        echo $json;
        @flush();

        if (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            @litespeed_finish_request();
        }

        $this->flushPendingNotifs($actorId, $actorName);
        exit;
    }

    private function formatNotifMessage($title, array $fields, $footer = '')
    {
        $lines = [$title, ''];
        foreach ($fields as $label => $val) {
            $val = trim((string) $val);
            if ($val !== '') {
                $lines[] = '- ' . $label . ': ' . $val;
            }
        }
        if ($footer !== '') {
            $lines[] = '';
            $lines[] = $footer;
        }
        return implode("\n", $lines);
    }

    private function notifyUser($userId, $message, $senderId)
    {
        $uid = (int) $userId;
        if ($uid <= 0 || $uid === (int) $senderId) {
            return;
        }
        $this->pendingNotifs[] = ['type' => 'user', 'uid' => $uid, 'msg' => $message, 'sender' => (int) $senderId];
    }

    private function notifyRole($role, $message, $senderId)
    {
        $this->pendingNotifs[] = ['type' => 'role', 'role' => $role, 'msg' => $message, 'sender' => (int) $senderId];
    }

    private function notifyDivisionRoom($waGroupKey, $message, $senderId = null)
    {
        $this->pendingNotifs[] = ['type' => 'division', 'key' => $waGroupKey, 'msg' => $message, 'sender' => (int) ($senderId ?: sessPenggunaId())];
    }

    private function notifyTeknisiGroup($message, $senderId = null)
    {
        $this->pendingNotifs[] = ['type' => 'teknisi_group', 'msg' => $message, 'sender' => (int) ($senderId ?: sessPenggunaId())];
    }

    private function flushPendingNotifs($fallbackActorId = 0, $fallbackActorName = '')
    {
        $queue = $this->pendingNotifs;
        $this->pendingNotifs = [];
        if (empty($queue)) {
            return;
        }

        $sentWaUsers = [];
        $sentDivMsgs = [];

        $dispatchUser = function ($uid, $message, $senderId, $sendPersonalWa = true) use (&$sentWaUsers) {
            $uid = (int) $uid;
            if ($uid <= 0 || $uid === (int) $senderId) {
                return;
            }
            // senderId = 0 agar di Inbox Office tampil atas nama Sistem Office (bukan nama akun yang klik)
            $this->Md_notifikasi->pushInboxNotif($uid, $message, 'jadwal_instalasi', 0);
            if ($sendPersonalWa && function_exists('sendWa') && function_exists('hostWa')) {
                $dedupKey = $uid . '|' . md5($message);
                if (isset($sentWaUsers[$dedupKey])) {
                    return;
                }
                $sentWaUsers[$dedupKey] = true;
                try {
                    $contact = $this->Md_jadwal_instalasi->getUserContactById($uid);
                    if ($contact && !empty($contact['phone'])) {
                        $waMsg = "*Notifikasi Jadwal Instalasi Unit*\n\n"
                            . "Halo " . ($contact['nama'] ?: 'Bapak/Ibu') . ",\n\n"
                            . $message . "\n\n"
                            . "Detail & Proses:\nhttps://office.visiyosindo.id/jadwal_instalasi";
                        sendWa([
                            'devId' => hostWa('2'),
                            'penerima' => $contact['phone'],
                            'idPenerima1' => $uid,
                            'pesan' => $waMsg,
                        ]);
                    }
                } catch (\Throwable $e) {
                    log_message('error', '[JADWAL_INSTALASI WA] ' . $e->getMessage());
                }
            }
        };

        $dispatchDivision = function ($waGroupKey, $message, $senderId) use (&$sentDivMsgs) {
            $dedupKey = $waGroupKey . '|' . md5($message);
            if (isset($sentDivMsgs[$dedupKey])) {
                return;
            }
            $sentDivMsgs[$dedupKey] = true;
            try {
                if (!$this->db->table_exists('internal_chat_rooms')) {
                    return;
                }
                $room = $this->db->select('id')
                    ->from('internal_chat_rooms')
                    ->where('room_type', 'division')
                    ->where('wa_group_key', $waGroupKey)
                    ->where('deleted_at IS NULL', null, false)
                    ->limit(1)
                    ->get()
                    ->row();
                if ($room && (int) $room->id > 0) {
                    $chatText = "[JADWAL INSTALASI UNIT]\n" . $message . "\n\nDetail & Proses:\nhttps://office.visiyosindo.id/jadwal_instalasi";
                    // sender_id = 0 -> tampil sebagai "Sistem Office" di Chat Office (bukan nama user)
                    $this->Md_internal_chat->sendMessage((int) $room->id, 0, 'Sistem Office', ['message' => $chatText], true);
                }
            } catch (\Throwable $e) {
                log_message('error', '[JADWAL_INSTALASI DIV ROOM CHAT] ' . $e->getMessage());
            }
        };

        // Untuk role Accounting, WA personal difokuskan ke PIC pemesanan (Bu Mulya 777/714) agar tidak broadcast 14x berurutan;
        // notifikasi grup Chat Office diarahkan ke Grup Divisi TEKNISI MEDIKAL PT. VYM (wa_teknisi_vym).
        $waPrimaryByRole = [
            'accounting' => [777, 714],
            'head_accounting' => [106, 107],
        ];

        foreach ($queue as $item) {
            if ($item['type'] === 'user') {
                $dispatchUser($item['uid'], $item['msg'], $item['sender'], true);
            } elseif ($item['type'] === 'role') {
                $ids = $this->Md_jadwal_instalasi->getRecipientIdsByRole($item['role']);
                $primaryWa = $waPrimaryByRole[$item['role']] ?? null;
                foreach ($ids as $rid) {
                    $doWa = ($primaryWa === null) || in_array((int) $rid, $primaryWa, true);
                    $dispatchUser($rid, $item['msg'], $item['sender'], $doWa);
                }
            } elseif ($item['type'] === 'division') {
                $dispatchDivision($item['key'], $item['msg'], $item['sender']);
            } elseif ($item['type'] === 'teknisi_group') {
                $dispatchDivision('wa_teknisi_vym', $item['msg'], $item['sender']);
                if (function_exists('sendWaGroup') && function_exists('hostWa')) {
                    try {
                        sendWaGroup([
                            'devId' => hostWa('2'),
                            'penerima' => 'TEKNISI MEDIKAL PT. VYM',
                            'pesan' => "*Jadwal Instalasi Unit*\n\n" . $item['msg'] . "\n\nDetail & Proses:\nhttps://office.visiyosindo.id/jadwal_instalasi",
                        ]);
                    } catch (\Throwable $e) {
                        log_message('error', '[JADWAL_INSTALASI TEKNISI GROUP WA] ' . $e->getMessage());
                    }
                }
            }
        }
    }

    private function getRoleFlags()
    {
        $uid = (int) sessPenggunaId();
        $jabatan = strtolower((string) $this->session->userdata('jabatan'));
        $nama = strtolower((string) (function_exists('sessNama') ? sessNama() : $this->session->userdata('nama')));
        $email = strtolower((string) (function_exists('sessEmail') ? sessEmail() : $this->session->userdata('email')));
        // shortcut: fallback regex nama/email (\barifah?\b agar tidak match Syarifah) + akun Head of Technician karena akun login bisa berbeda ID dari 755
        $isArifa = $uid === 755
            || preg_match('/\barifah?\b/', $nama) === 1
            || preg_match('/(^|[^a-z])arifah?([^a-z]|$)/', $email) === 1;
        $isHeadTechAccount = strpos($jabatan, 'head of tech') !== false
            || strpos($jabatan, 'head tech') !== false
            || strpos($nama, 'head of tech') !== false
            || strpos($nama, 'head tech') !== false
            || strpos($email, 'headoftech') !== false
            || strpos($email, 'head_tech') !== false
            || strpos($email, 'head.tech') !== false;
        $isAdmin = (function_exists('isAdmin') && isAdmin()) || $isArifa || $isHeadTechAccount;
        $isCRO = function_exists('isCRO') && isCRO();
        $isSukma = function_exists('isSukma') && isSukma();
        $isGA = (function_exists('isGa') && isGa()) || in_array($uid, [58, 69, 744, 771], true);
        $isAccounting = (function_exists('isAccountingUser') && isAccountingUser()) || in_array($uid, [29, 70, 81, 106, 107], true);
        $isEksekutif = (function_exists('isEksekutif') && isEksekutif()) || (function_exists('isEksetkutif') && isEksetkutif());
        $isKepalaDivisi = function_exists('isKepalaDivisi') && isKepalaDivisi();

        $teknisiList = $this->Md_visilab_personil->getActiveByRole('teknisi');
        $isTeknisi = false;
        foreach ($teknisiList as $t) {
            if ((int) $t->pengguna_id === $uid) {
                $isTeknisi = true;
                break;
            }
        }

        $isVisilab = $isAdmin || $isCRO || $isSukma || strpos($jabatan, 'visilab') !== false || strpos($jabatan, 'admin') !== false;

        return [
            'uid' => $uid,
            'is_admin' => $isAdmin,
            'is_visilab_cro' => $isVisilab,
            'is_teknisi' => $isTeknisi,
            'is_head_tech' => $isAdmin || $uid === 755 || $isKepalaDivisi || $isEksekutif || strpos($jabatan, 'head of tech') !== false || strpos($jabatan, 'head tech') !== false,
            'is_ga' => $isAdmin || $isGA,
            'is_accounting' => $isAdmin || $isAccounting,
            'is_head_accounting' => $isAdmin || in_array($uid, [106, 107], true) || $isEksekutif,
            'teknisi_list' => $teknisiList,
        ];
    }

    public function index()
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();

        // Ambil kolom pelanggan secara aman sesuai schema DB (termasuk cpname & kontak untuk form Buat Tiket)
        $pelangganList = [];
        if ($this->db->table_exists('pelanggan')) {
            $pFields = array_flip($this->db->list_fields('pelanggan'));
            $cols = ['id_pelanggan', 'identitas_pelanggan'];
            if (isset($pFields['alamat'])) $cols[] = 'alamat';
            if (isset($pFields['kota'])) $cols[] = 'kota';
            if (isset($pFields['provinsi'])) $cols[] = 'provinsi';
            if (isset($pFields['cpname'])) $cols[] = 'cpname';
            if (isset($pFields['kontak'])) $cols[] = 'kontak';
            $this->db->select(implode(', ', $cols))->order_by('identitas_pelanggan', 'ASC');
            $pelangganList = $this->db->get('pelanggan')->result();
        }

        // Ambil daftar kategori tiket (topik_tiket) untuk modal Buat Ticketing
        $kategoriTiketList = [];
        if ($this->db->table_exists('topik_tiket')) {
            $tFields = array_flip($this->db->list_fields('topik_tiket'));
            if (isset($tFields['id_topik'], $tFields['nama'])) {
                $this->db->select('id_topik, nama')->from('topik_tiket');
                if (isset($tFields['is_active'])) $this->db->where('is_active', 1);
                if (isset($tFields['status'])) $this->db->where('status', 1);
                $this->db->order_by('nama', 'ASC');
                $kategoriTiketList = $this->db->get()->result();
            }
        }

        $page_data['switch'] = 'helpdesk';
        $page_data['page_name'] = 'jadwal_instalasi/v_jadwal_instalasi';
        $page_data['page_title'] = 'Jadwal Instalasi Unit';
        $page_data['page_desc'] = 'Penjadwalan Instalasi Terintegrasi Ticketing, Rekomendasi Efisiensi, & Pemesanan Tiket/Hotel Tersistem';
        $page_data['roles'] = $roles;
        $page_data['teknisi_list'] = $roles['teknisi_list'];
        $page_data['pelanggan_list'] = $pelangganList;
        $page_data['kategori_tiket_list'] = $kategoriTiketList;
        $page_data['surat_dinas_list'] = $this->Md_jadwal_instalasi->getSuratDinasList(150);
        $page_data['form_customer_url'] = Md_jadwal_instalasi::FORM_CUSTOMER_URL;
        $page_data['approval_count'] = count($this->Md_jadwal_instalasi->getApprovalQueue($roles));
        $page_data['has_serpapi_key'] = $this->Md_jadwal_instalasi->getConfig('serpapi_key') !== '';
        $page_data['serpapi_used_month'] = $this->Md_jadwal_instalasi->countSerpApiUsedThisMonth();

        $this->load->view('index', $page_data);
    }

    public function get_events()
    {
        grantAccessFor('all');
        $this->releaseSession();
        $year = (int) ($this->input->get('year') ?: date('Y'));
        $rangeStart = trim((string) $this->input->get('start'));
        $rangeEnd = trim((string) $this->input->get('end'));
        $events = $this->Md_jadwal_instalasi->getCalendarEvents($year, $rangeStart ?: null, $rangeEnd ?: null);

        $out = [];
        foreach ($events as $e) {
            $color = '#6c757d';
            if ($e->status === 'rencana') $color = '#f59e0b';
            elseif ($e->status === 'terkunci') $color = '#2563eb';
            elseif ($e->status === 'selesai') $color = '#16a34a';

            $endDate = $e->tanggal_selesai ?: $e->tanggal_mulai;
            $endCal = date('Y-m-d', strtotime($endDate . ' +1 day'));

            $out[] = [
                'id' => 'inst_' . $e->id,
                'title' => '[' . $e->jenis_po . '] ' . $e->nama_customer . ($e->teknisi_nama ? ' (' . $e->teknisi_nama . ')' : ''),
                'start' => $e->tanggal_mulai,
                'end' => $endCal,
                'allDay' => true,
                'color' => $color,
                'extendedProps' => [
                    'source' => 'instalasi',
                    'record_id' => (int) $e->id,
                    'status' => $e->status,
                    'is_locked' => (int) $e->is_locked,
                    'teknisi_nama' => $e->teknisi_nama ?: '-',
                ]
            ];
        }

        if ($this->db->table_exists('visilab_jadwal')) {
            $this->load->model('Md_visilab_jadwal');
            $vjEvents = $this->Md_visilab_jadwal->getEventsByYear($year);
            $linkedIds = array_filter(array_map(function ($e) { return (int) $e->visilab_jadwal_id; }, $events));
            foreach ($vjEvents as $v) {
                if (in_array((int) $v->id, $linkedIds, true)) {
                    continue;
                }
                $start = !empty($v->event_start) ? $v->event_start : $v->tanggal;
                if (!$start) continue;
                $end = !empty($v->event_end) ? $v->event_end : $start;
                $out[] = [
                    'id' => 'vj_' . $v->id,
                    'title' => '[Visilab] ' . ($v->teknisi_nama ?: 'Teknisi') . ' - ' . substr((string) $v->lokasi_alamat, 0, 28),
                    'start' => $start,
                    'end' => date('Y-m-d', strtotime($end . ' +1 day')),
                    'allDay' => true,
                    'color' => '#7c3aed',
                    'extendedProps' => ['source' => 'visilab_readonly']
                ];
            }
        }

        $this->jsonOut($out);
    }

    public function list_json()
    {
        grantAccessFor('all');
        $this->releaseSession();
        $filters = [
            'status' => $this->input->get('status'),
            'teknisi_id' => $this->input->get('teknisi_id'),
            'month' => $this->input->get('month'),
            'year' => $this->input->get('year'),
        ];
        $rows = $this->Md_jadwal_instalasi->getList($filters);
        $this->jsonOut(['status' => true, 'data' => $rows]);
    }

    public function approval_queue()
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $this->releaseSession();
        $rows = $this->Md_jadwal_instalasi->getApprovalQueue($roles);
        $this->jsonOut(['status' => true, 'data' => $rows]);
    }

    /**
     * Endpoint ringan (<2ms) untuk polling realtime otomatis di browser agar tidak perlu refresh manual.
     */
    public function sync_state()
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $this->releaseSession();
        $sig = $this->Md_jadwal_instalasi->getSyncSignature();
        $approvalCount = count($this->Md_jadwal_instalasi->getApprovalQueue($roles));
        $this->jsonOut([
            'status' => true,
            'signature' => $sig['total'] . '|' . $sig['last_mod'],
            'approval_count' => $approvalCount,
        ]);
    }

    public function detail($id)
    {
        grantAccessFor('all');
        $this->releaseSession();
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }
        $lastLoc = ($row->teknisi_id && $row->tanggal_mulai)
            ? $this->Md_jadwal_instalasi->getTeknisiLastLocation($row->teknisi_id, $row->tanggal_mulai, $row->id)
            : ['kota' => 'Jakarta', 'provinsi' => 'DKI Jakarta', 'sumber' => 'Basecamp / Kantor Pusat'];
        $row->teknisi_lokasi_asal = $lastLoc['kota'] ?: 'Jakarta';
        $row->teknisi_lokasi_sumber = $lastLoc['sumber'] ?: 'Basecamp / Kantor Pusat';
        $this->jsonOut(['status' => true, 'data' => $row]);
    }

    public function recommend_teknisi()
    {
        grantAccessFor('all');
        $this->releaseSession();
        $kota = trim((string) $this->input->get('kota'));
        $provinsi = trim((string) $this->input->get('provinsi'));
        $start = trim((string) $this->input->get('tanggal_mulai'));
        $end = trim((string) $this->input->get('tanggal_selesai')) ?: $start;
        $excludeId = (int) $this->input->get('exclude_id') ?: null;

        $teknisiList = $this->Md_visilab_personil->getActiveByRole('teknisi');
        $recs = $this->Md_jadwal_instalasi->recommendTeknisi($teknisiList, $kota, $provinsi, $start, $end, $excludeId);
        $this->jsonOut(['status' => true, 'data' => $recs]);
    }

    public function save_api_config()
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        if (!$roles['is_admin'] && !$roles['is_head_accounting']) {
            return $this->jsonOut(['status' => false, 'message' => 'Hanya Administrator / Head of Accounting yang dapat mengatur API Key.'], 403);
        }
        $key = trim((string) $this->input->post('serpapi_key'));
        $this->Md_jadwal_instalasi->setConfig('serpapi_key', $key, $roles['uid']);
        $this->jsonOut([
            'status' => true,
            'message' => $key !== '' ? 'API Key SerpAPI berhasil disimpan.' : 'API Key SerpAPI dihapus.',
            'has_key' => $key !== '',
        ]);
    }

    public function live_flights()
    {
        grantAccessFor('all');
        $this->releaseSession();
        $origin = trim((string) $this->input->get('origin')) ?: 'Jakarta';
        $destKota = trim((string) $this->input->get('kota'));
        $destProv = trim((string) $this->input->get('provinsi'));
        $date = trim((string) $this->input->get('tanggal'));
        $res = $this->Md_jadwal_instalasi->fetchLiveFlights($origin, $destKota, $destProv, $date);
        $this->jsonOut($res, !empty($res['ok']) ? 200 : 422);
    }

    public function live_hotels()
    {
        grantAccessFor('all');
        $this->releaseSession();
        $destKota = trim((string) $this->input->get('kota'));
        $destProv = trim((string) $this->input->get('provinsi'));
        $checkin = trim((string) $this->input->get('checkin'));
        $checkout = trim((string) $this->input->get('checkout'));
        $res = $this->Md_jadwal_instalasi->fetchLiveHotels($destKota, $destProv, $checkin, $checkout);
        $this->jsonOut($res, !empty($res['ok']) ? 200 : 422);
    }

    public function save()
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $id = (int) $this->input->post('id');
        $existing = $id ? $this->Md_jadwal_instalasi->getById($id) : null;

        if ($existing && (int) $existing->is_locked === 1) {
            if (!$roles['is_teknisi'] && !$roles['is_admin']) {
                return $this->jsonOut([
                    'status' => false,
                    'message' => 'Jadwal sudah terkunci setelah verifikasi. Hanya Teknisi yang dapat mengubah jadwal.'
                ], 403);
            }
        } elseif (!$roles['is_visilab_cro'] && !$roles['is_teknisi']) {
            return $this->jsonOut(['status' => false, 'message' => 'Anda tidak memiliki izin untuk menginput/mengubah jadwal.'], 403);
        }

        $namaCustomer = trim((string) $this->input->post('nama_customer'));
        $unitInstalasi = trim((string) $this->input->post('unit_instalasi'));
        $jenisPo = trim((string) $this->input->post('jenis_po')) ?: 'PO Mesin';
        $tanggalMulai = trim((string) $this->input->post('tanggal_mulai')) ?: null;
        $tanggalSelesai = trim((string) $this->input->post('tanggal_selesai')) ?: $tanggalMulai;
        $teknisiId = (int) $this->input->post('teknisi_id') ?: null;

        if ($namaCustomer === '' || $unitInstalasi === '') {
            return $this->jsonOut(['status' => false, 'message' => 'Nama customer dan unit yang diinstalasi wajib diisi.'], 422);
        }

        if ($tanggalMulai && $tanggalSelesai && $tanggalSelesai < $tanggalMulai) {
            return $this->jsonOut(['status' => false, 'message' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'], 422);
        }

        if ($teknisiId && $tanggalMulai) {
            $conflict = $this->Md_jadwal_instalasi->checkTeknisiConflict(
                $teknisiId,
                $tanggalMulai,
                $tanggalSelesai,
                $existing ? $existing->id : null,
                $existing ? $existing->visilab_jadwal_id : null
            );
            if ($conflict) {
                return $this->jsonOut([
                    'status' => false,
                    'message' => 'Teknisi bentrok dengan ' . $conflict['source'] . ': ' . $conflict['label'] . '. Silakan pilih teknisi atau tanggal lain.'
                ], 409);
            }
        }

        $hariDinas = Md_jadwal_instalasi::countHariDinas($tanggalMulai, $tanggalSelesai);

        $data = [
            'jenis_po' => in_array($jenisPo, ['PO Mesin', 'PO Ukes & Upar', 'PO Kalibrasi'], true) ? $jenisPo : 'PO Mesin',
            'no_po' => trim((string) $this->input->post('no_po')) ?: null,
            'id_pelanggan' => (int) $this->input->post('id_pelanggan') ?: null,
            'nama_customer' => $namaCustomer,
            'alamat_customer' => trim((string) $this->input->post('alamat_customer')) ?: null,
            'provinsi' => trim((string) $this->input->post('provinsi')) ?: null,
            'kota' => trim((string) $this->input->post('kota')) ?: null,
            'unit_instalasi' => $unitInstalasi,
            'pihak_ketiga' => trim((string) $this->input->post('pihak_ketiga')) ?: null,
            'catatan' => trim((string) $this->input->post('catatan')) ?: null,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
            'hari_dinas' => $hariDinas,
            'teknisi_id' => $teknisiId,
            'estimasi_biaya' => $this->input->post('estimasi_biaya') !== '' ? (float) $this->input->post('estimasi_biaya') : null,
            'updated_by' => $roles['uid'],
        ];

        if ($existing) {
            if ((int) $existing->is_locked === 0) {
                $data['status'] = ($tanggalMulai && $teknisiId) ? 'rencana' : 'draft';
            }
            $this->Md_jadwal_instalasi->update($existing->id, $data);
            $savedId = $existing->id;
        } else {
            $data['kode_jadwal'] = $this->Md_jadwal_instalasi->generateKode();
            $data['status'] = ($tanggalMulai && $teknisiId) ? 'rencana' : 'draft';
            $data['created_by'] = $roles['uid'];
            $savedId = $this->Md_jadwal_instalasi->insert($data);
            if ($savedId <= 0) {
                $dbErr = $this->db->error();
                return $this->jsonOut([
                    'status' => false,
                    'message' => 'Gagal menyimpan ke database: ' . (!empty($dbErr['message']) ? $dbErr['message'] : 'Silakan coba lagi.')
                ], 500);
            }
        }

        $saved = $this->Md_jadwal_instalasi->getById($savedId);
        if ($saved && (int) $saved->is_locked === 1) {
            $this->Md_jadwal_instalasi->syncToVisilabJadwal($saved);
        }

        if ($teknisiId && $tanggalMulai) {
            $kodeSaved = $saved ? $saved->kode_jadwal : ($data['kode_jadwal'] ?? ('#' . $savedId));
            $custSaved = $saved ? $saved->nama_customer : $namaCustomer;
            $kotaSaved = $saved ? ($saved->kota ?: '-') : ($data['kota'] ?: '-');
            $tekSaved = $saved ? ($saved->teknisi_nama ?: '-') : '-';
            $planFields = [
                'Kode' => $kodeSaved,
                'Customer' => $custSaved . ($kotaSaved !== '-' ? ' (' . $kotaSaved . ')' : ''),
                'Estimasi Tgl' => date('d/m/Y', strtotime($tanggalMulai)),
                'Teknisi' => $tekSaved,
            ];
            $planMsg = $this->formatNotifMessage('Rencana Jadwal Instalasi', $planFields);
            $this->notifyUser($teknisiId, $planMsg, $roles['uid']);
            if (!$existing) {
                $isInst = strcasecmp($data['jenis_po'], 'PO Mesin') === 0;
                $verifMsg = $this->formatNotifMessage('Rencana Jadwal Instalasi Baru', $planFields, 'Mohon cek form kelayakan & lakukan verifikasi.');
                $this->notifyRole($isInst ? 'head_tech' : 'visilab', $verifMsg, $roles['uid']);
            }
            $this->notifyDivisionRoom('wa_teknisi_vym', $planMsg, $roles['uid']);
        }

        $this->jsonOut(['status' => true, 'message' => 'Jadwal instalasi berhasil disimpan.', 'data' => $saved ?: array_merge(['id' => $savedId], $data)]);
    }

    public function mark_form_sent($id)
    {
        grantAccessFor('all');
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }
        $catatan = trim((string) $this->input->post('form_customer_catatan'));
        $update = ['form_customer_sent_at' => $row->form_customer_sent_at ?: date('Y-m-d H:i:s')];
        if ($catatan !== '') {
            $update['form_customer_catatan'] = $catatan;
        }
        $this->Md_jadwal_instalasi->update($id, $update);
        $this->jsonOut(['status' => true, 'message' => 'Status & catatan form customer berhasil dicatat.']);
    }

    public function verify($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }
        if (empty($row->tanggal_mulai) || empty($row->teknisi_id)) {
            return $this->jsonOut(['status' => false, 'message' => 'Tentukan tanggal dan teknisi terlebih dahulu sebelum verifikasi.'], 422);
        }

        $side = $this->input->post('side');
        $update = ['updated_by' => $roles['uid']];
        $isInstalasiOnly = $this->isPoInstalasi($row);
        $verifier1Label = $isInstalasiOnly ? 'Head of Technician' : 'Admin Visilab';

        if ($side !== 'visilab') {
            return $this->jsonOut(['status' => false, 'message' => 'Verifikasi kelayakan hanya dilakukan oleh ' . $verifier1Label . '.'], 422);
        }

        $canVerif1 = $roles['is_admin'] || ($isInstalasiOnly ? $roles['is_head_tech'] : $roles['is_visilab_cro']);
        if (!$canVerif1) {
            return $this->jsonOut(['status' => false, 'message' => 'Untuk ' . $row->jenis_po . ', verifikasi kelayakan dilakukan oleh ' . $verifier1Label . '.'], 403);
        }
        $update['verif_visilab_by'] = $roles['uid'];
        $update['verif_visilab_at'] = date('Y-m-d H:i:s');

        $this->Md_jadwal_instalasi->update($id, $update);
        $updated = $this->Md_jadwal_instalasi->getById($id);

        $justLocked = false;
        if (!empty($updated->verif_visilab_at) && (int) $updated->is_locked === 0) {
            $conflict = $this->Md_jadwal_instalasi->checkTeknisiConflict(
                $updated->teknisi_id,
                $updated->tanggal_mulai,
                $updated->tanggal_selesai,
                $updated->id,
                $updated->visilab_jadwal_id
            );
            if ($conflict) {
                return $this->jsonOut([
                    'status' => false,
                    'message' => 'Gagal mengunci jadwal karena teknisi bentrok dengan ' . $conflict['label']
                ], 409);
            }

            $this->Md_jadwal_instalasi->update($id, [
                'is_locked' => 1,
                'status' => 'terkunci',
                'akomodasi_status' => 'menunggu'
            ]);
            $updated = $this->Md_jadwal_instalasi->getById($id);
            $this->Md_jadwal_instalasi->syncToVisilabJadwal($updated);
            $justLocked = true;

            $lockFields = [
                'Kode' => $updated->kode_jadwal,
                'Customer' => $updated->nama_customer . (!empty($updated->kota) ? ' (' . $updated->kota . ')' : ''),
                'Tanggal' => date('d/m/Y', strtotime($updated->tanggal_mulai)),
                'Teknisi' => $updated->teknisi_nama ?: '-',
            ];
            $this->notifyRole('accounting', $this->formatNotifMessage('Jadwal Instalasi Terkunci', $lockFields, 'Mohon koordinasi tiket & hotel bila diajukan.'), $roles['uid']);
            if ($updated->teknisi_id) {
                $this->notifyUser($updated->teknisi_id, $this->formatNotifMessage('Jadwal Instalasi Terkunci', $lockFields, 'Jadwal Anda telah terverifikasi dan terkunci.'), $roles['uid']);
            }
            $lockMsg = $this->formatNotifMessage('Jadwal Terverifikasi & Terkunci', $lockFields, 'Silakan lanjutkan Buat Job Tiket, tarik Surat Dinas, & ajukan opsi tiket/hotel ke Bu Mulya.');
            if ($isInstalasiOnly) {
                $this->notifyRole('head_tech', $lockMsg, $roles['uid']);
            }
            $this->notifyDivisionRoom('wa_teknisi_vym', $lockMsg, $roles['uid']);
            $this->notifyDivisionRoom('wa_visilab', $lockMsg, $roles['uid']);
        }

        $msg = $justLocked
            ? 'Verifikasi selesai! Jadwal TERKUNCI & tersinkron ke kalender Visilab. Silakan lanjutkan Buat Job Tiket.'
            : 'Verifikasi berhasil dicatat.';

        $this->jsonOut(['status' => true, 'message' => $msg, 'data' => $updated]);
    }

    private function resolveYuliannisaId()
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        $row = $this->db->select('pengguna_id')
            ->from('pengguna')
            ->where('status', 1)
            ->where('is_active', 1)
            ->group_start()
                ->like('nama', 'Yuliannisa')
                ->or_like('email', 'yuliannisa')
            ->group_end()
            ->order_by('pengguna_id', 'DESC')
            ->limit(1)
            ->get()
            ->row();
        $cached = $row ? (int) $row->pengguna_id : 770;
        return $cached;
    }

    /**
     * TAHAP 3: Buat Job Tiket persis seperti menu Tambah Ticketing (Tiket::add), otomatis ditautkan ke jadwal instalasi ini.
     */
    public function buat_tiket($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data jadwal tidak ditemukan.'], 404);
        }
        if ((int) $row->is_locked !== 1) {
            return $this->jsonOut(['status' => false, 'message' => 'Job Tiket hanya dapat dibuat setelah verifikasi kelayakan selesai & jadwal terkunci.'], 422);
        }
        if (!empty($row->id_tiket)) {
            return $this->jsonOut(['status' => false, 'message' => 'Job Tiket sudah pernah dibuat untuk jadwal ini (' . ($row->kode_tiket ?: ('#' . $row->id_tiket)) . ').'], 422);
        }

        $subject = trim((string) $this->input->post('subject', true));
        $kategori = trim((string) $this->input->post('kategori', true));
        $prioritas = trim((string) $this->input->post('prioritas', true));
        if ($subject === '') {
            return $this->jsonOut(['status' => false, 'message' => 'Subject tiket wajib diisi.'], 422);
        }
        if ($kategori === '' || !is_numeric($kategori)) {
            return $this->jsonOut(['status' => false, 'message' => 'Kategori tiket wajib dipilih.'], 422);
        }
        if ($prioritas === '' || !is_numeric($prioritas)) {
            return $this->jsonOut(['status' => false, 'message' => 'Prioritas tiket wajib dipilih.'], 422);
        }

        $this->load->model(['md_tiket', 'md_pelanggan', 'md_db_kepegawaian', 'md_pengguna']);

        $isPelangganManual = (bool) $this->input->post('pelanggan_manual_flag', true);
        if ($isPelangganManual) {
            $pelangganManual = trim((string) $this->input->post('pelanggan_manual', true));
            if ($pelangganManual === '') {
                return $this->jsonOut(['status' => false, 'message' => 'Nama pelanggan manual wajib diisi.'], 422);
            }
            $idPelangganDb = null;
            $namaPelangganDb = $pelangganManual;
        } else {
            $idPelanggan = trim((string) $this->input->post('list_pelanggan', true));
            if ($idPelanggan === '') {
                return $this->jsonOut(['status' => false, 'message' => 'Pelanggan wajib dipilih.'], 422);
            }
            $dataPelanggan = $this->md_pelanggan->getById($idPelanggan);
            if (empty($dataPelanggan)) {
                return $this->jsonOut(['status' => false, 'message' => 'Data pelanggan tidak ditemukan.'], 422);
            }
            $idPelangganDb = (int) $idPelanggan;
            $namaPelangganDb = $dataPelanggan[0]->identitas_pelanggan;
        }

        $tglDeadline = trim((string) $this->input->post('tgl_deadline', true));
        if ($tglDeadline !== '') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglDeadline) || !strtotime($tglDeadline)) {
                return $this->jsonOut(['status' => false, 'message' => 'Format tanggal deadline tidak valid.'], 422);
            }
            if ($tglDeadline < date('Y-m-d')) {
                return $this->jsonOut(['status' => false, 'message' => 'Tanggal deadline tidak boleh kurang dari hari ini.'], 422);
            }
        }

        $parseDate = function ($v) {
            $v = trim((string) $v);
            if ($v === '') return null;
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) return $v;
            if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $v, $m)) return $m[3] . '-' . $m[2] . '-' . $m[1];
            return function_exists('date_db_format') ? (date_db_format($v) ?: null) : null;
        };
        $waktuMulai = $parseDate($this->input->post('start', true)) ?: ($row->tanggal_mulai ?: date('Y-m-d'));
        $waktuSelesai = $tglDeadline !== '' ? $tglDeadline : ($parseDate($this->input->post('end', true)) ?: ($row->tanggal_selesai ?: date('Y-m-d', strtotime('+2 days'))));

        if (method_exists($this->md_db_kepegawaian, 'reset_increment')) {
            @$this->md_db_kepegawaian->reset_increment('tiket');
        }
        $idTik = $this->md_tiket->getTiketKodeId();
        $nextNum = (is_null($idTik) ? 0 : (int) $idTik->id_tiket) + 1;
        $numPad = str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
        $romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $kodeTiket = $numPad . '/TKN/' . ($romawi[(int) date('n')] ?? 'I') . '/' . date('Y');

        $idVisilab = (int) ($this->input->post('id_visilab', true) ?: 1);
        $idPenerima = ($idVisilab === 2) ? $this->resolveYuliannisaId() : 755;

        $tiketData = [
            'kode_tiket' => $kodeTiket,
            'subject' => $subject,
            'id_pelanggan' => $idPelangganDb,
            'pelanggan' => $namaPelangganDb,
            'nama_cp' => trim((string) $this->input->post('nama_contact_person', true)),
            'nomer_cp' => trim((string) $this->input->post('contact_person', true)),
            'id_pembuat' => $roles['uid'],
            'id_topik' => (int) $kategori,
            'prioritas' => (int) $prioritas,
            'deskripsi' => trim((string) $this->input->post('deskripsi', true)),
            'file_pendukung' => trim((string) $this->input->post('attachment', true)),
            'file_invoice' => trim((string) $this->input->post('invoice', true)),
            'status_tiket' => 1,
            'status_Visit' => 1,
            'status_surat_dinas' => 0,
            'status_pembiayaan' => 0,
            'waktu_mulai' => $waktuMulai,
            'waktu_selesai' => $waktuSelesai,
            'log_tiket' => 1,
            'perusahaan' => 0,
            'id_visilab' => $idVisilab,
            'id_penerima' => $idPenerima,
        ];

        $this->md_tiket->addTiket($tiketData);
        $newTiketId = (int) $this->db->insert_id();
        if ($newTiketId <= 0) {
            return $this->jsonOut(['status' => false, 'message' => 'Gagal membuat Job Tiket di database.'], 500);
        }

        $this->md_tiket->addUpdateTiket([
            'id_tiket' => $newTiketId,
            'kode_tiket' => $kodeTiket,
            'id_pembuat' => $roles['uid'],
            'update' => $subject,
            'status' => '1',
            'file_update' => '',
        ]);

        $this->Md_jadwal_instalasi->update($id, [
            'id_tiket' => $newTiketId,
            'kode_tiket' => $kodeTiket,
            'updated_by' => $roles['uid'],
        ]);

        if (function_exists('addLog')) {
            @addLog('Menambahkan Tiket', 'Menambah Tiket ' . $kodeTiket . ' dari Jadwal Instalasi ' . $row->kode_jadwal);
        }

        $msg = $this->formatNotifMessage('Job Tiket Baru Dibuat', [
            'Kode Tiket' => $kodeTiket,
            'Kode Jadwal' => $row->kode_jadwal,
            'Customer' => $namaPelangganDb,
            'Subject' => $subject,
        ], 'Mohon segera dispatch / proses di menu Ticketing.');
        $this->notifyUser($idPenerima, $msg, $roles['uid']);
        $this->notifyDivisionRoom($idVisilab === 2 ? 'wa_visilab' : 'wa_teknisi_vym', $msg, $roles['uid']);

        $this->jsonOut([
            'status' => true,
            'message' => 'Job Tiket ' . $kodeTiket . ' berhasil dibuat & ditautkan ke jadwal ini.',
            'data' => ['id_tiket' => $newTiketId, 'kode_tiket' => $kodeTiket],
        ]);
    }

    /**
     * Tarik / tautkan Surat Dinas yang sudah ada di modul Surat Dinas Office (surat_pd_dinas) — tidak mengajukan double.
     */
    public function tarik_surat_dinas($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data jadwal tidak ditemukan.'], 404);
        }

        $sdId = (int) $this->input->post('surat_dinas_id');
        if ($sdId <= 0 || !$this->db->table_exists('surat_pd_dinas')) {
            return $this->jsonOut(['status' => false, 'message' => 'Pilih Surat Dinas dari daftar terlebih dahulu.'], 422);
        }

        $sd = $this->db->get_where('surat_pd_dinas', ['id' => $sdId])->row();
        if (!$sd) {
            return $this->jsonOut(['status' => false, 'message' => 'Data Surat Dinas tidak ditemukan di modul Surat Dinas.'], 404);
        }

        $kode = isset($sd->kode) && $sd->kode !== '' ? (string) $sd->kode : ('SD#' . $sdId);
        $lampiran = isset($sd->lampiran) && $sd->lampiran !== '' ? (string) $sd->lampiran : null;

        $this->Md_jadwal_instalasi->update($id, [
            'surat_dinas_id' => $sdId,
            'surat_dinas_nomor' => $kode,
            'surat_dinas_file' => $lampiran,
            'surat_dinas_status' => 'selesai',
            'updated_by' => $roles['uid'],
        ]);

        $this->jsonOut(['status' => true, 'message' => 'Surat Dinas ' . $kode . ' berhasil ditarik dan ditautkan ke jadwal ' . $row->kode_jadwal . '.']);
    }

    /**
     * Validasi & normalisasi URL (terima link dari sumber mana saja: Traveloka, Tiket.com, Trip, GDrive, dll; tolak skema non-http/https).
     */
    private function normalizeLinkUrl($raw)
    {
        $url = trim((string) $raw);
        if ($url === '') {
            return null;
        }
        // Tolak skema berbahaya seperti javascript:, data:, vbscript:
        if (preg_match('/^[a-z][a-z0-9+\-.]*:/i', $url) && !preg_match('/^https?:\/\//i', $url)) {
            return false;
        }
        if (!preg_match('/^https?:\/\//i', $url)) {
            // Izinkan input domain langsung seperti traveloka.com/... atau drive.google.com/...
            if (!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}(\/.*)?$/i', $url)) {
                return false;
            }
            $url = 'https://' . $url;
        }
        $parts = @parse_url($url);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }
        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }
        if (preg_match('/\s/', $url)) {
            return false;
        }
        return $url;
    }

    /**
     * Kumpulkan multi-link dari array POST (url[] + label[]) atau fallback teks 1 link per baris.
     */
    private function collectLinksInput($urlsPost, $labelsPost = [], $rawFallback = '')
    {
        $items = [];
        $invalid = [];
        $seen = [];

        $addOne = function ($rawUrl, $rawLabel = '') use (&$items, &$invalid, &$seen) {
            $rawUrl = trim((string) $rawUrl);
            if ($rawUrl === '') {
                return;
            }
            // Jika user menempel beberapa URL sekaligus dipisah baris dalam satu kotak, pecah otomatis
            $lines = preg_split('/\r\n|\r|\n/', $rawUrl);
            foreach ($lines as $idx => $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $norm = $this->normalizeLinkUrl($line);
                if ($norm === false) {
                    $invalid[] = $line;
                    continue;
                }
                if ($norm === null || isset($seen[$norm])) {
                    continue;
                }
                $seen[$norm] = true;
                $label = ($idx === 0) ? trim((string) $rawLabel) : '';
                if (strlen($label) > 120) {
                    $label = substr($label, 0, 120);
                }
                $items[] = ['label' => $label, 'url' => $norm];
            }
        };

        if (is_array($urlsPost)) {
            $labelsArr = is_array($labelsPost) ? $labelsPost : [];
            foreach ($urlsPost as $i => $u) {
                $addOne($u, $labelsArr[$i] ?? '');
            }
        }
        if (empty($items) && empty($invalid) && trim((string) $rawFallback) !== '') {
            $addOne($rawFallback, '');
        }

        return ['items' => $items, 'invalid' => $invalid];
    }

    private function encodeLinksStorage(array $items)
    {
        if (empty($items)) {
            return null;
        }
        return json_encode(array_values($items), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function formatLinksForNotif(array $items)
    {
        $parts = [];
        foreach ($items as $idx => $it) {
            $lbl = trim((string) ($it['label'] ?? ''));
            $url = (string) ($it['url'] ?? '');
            if ($url === '') continue;
            $parts[] = ($lbl !== '' ? ($lbl . ': ') : (count($items) > 1 ? (($idx + 1) . '. ') : '')) . $url;
        }
        return implode(' | ', $parts);
    }

    /**
     * PO Mesin = sekalian instalasi -> PIC tiket/hotel adalah Head of Technician.
     * PO Ukes & Upar / PO Kalibrasi = Ukes & Upar only -> PIC tiket/hotel adalah Admin Visilab.
     */
    private function isPoInstalasi($row)
    {
        return strcasecmp(trim((string) ($row->jenis_po ?? '')), 'PO Mesin') === 0;
    }

    private function canActAkomodasiPic($row, $roles)
    {
        if (!empty($roles['is_admin'])) {
            return true;
        }
        return $this->isPoInstalasi($row) ? !empty($roles['is_head_tech']) : !empty($roles['is_visilab_cro']);
    }

    /**
     * LANGKAH 1 (PIC -> Bu Mulya): Head of Technician (PO Mesin) atau Admin Visilab (PO Ukes & Upar / Kalibrasi) meminta opsi tiket & hotel.
     */
    public function minta_opsi_akomodasi($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row || (int) $row->is_locked !== 1) {
            return $this->jsonOut(['status' => false, 'message' => 'Permintaan tiket & hotel hanya dapat diajukan setelah jadwal terkunci.'], 422);
        }
        if (!$this->canActAkomodasiPic($row, $roles)) {
            $ownerLabel = $this->isPoInstalasi($row) ? 'Head of Technician (untuk PO Mesin / Instalasi)' : 'Admin Visilab (untuk PO Ukes & Upar / Kalibrasi)';
            return $this->jsonOut(['status' => false, 'message' => 'Permintaan opsi tiket & hotel hanya dapat dilakukan oleh ' . $ownerLabel . '.'], 403);
        }

        $moda = trim((string) $this->input->post('moda_transport')) ?: 'Pesawat';
        $perluPesawat = (int) $this->input->post('perlu_pesawat') ? 1 : 0;
        $perluHotel = (int) $this->input->post('perlu_hotel') ? 1 : 0;
        $catatan = trim((string) $this->input->post('pic_request_catatan')) ?: null;

        if (!$perluPesawat && !$perluHotel && $moda === 'Tidak Perlu') {
            return $this->jsonOut(['status' => false, 'message' => 'Pilih minimal satu kebutuhan transportasi (Pesawat/Travel/Bus) atau Hotel.'], 422);
        }

        $hotelMalam = $perluHotel ? max(1, (int) ($this->input->post('hotel_malam') ?: max((int) ($row->hari_dinas ?: 1) - 1, 1))) : 0;
        $this->Md_jadwal_instalasi->update($id, [
            'moda_transport' => $moda,
            'perlu_pesawat' => $perluPesawat,
            'pesawat_status' => $perluPesawat ? 'diajukan' : 'tidak_perlu',
            'perlu_hotel' => $perluHotel,
            'hotel_checkin' => $perluHotel ? (trim((string) $this->input->post('hotel_checkin')) ?: $row->tanggal_mulai) : null,
            'hotel_checkout' => $perluHotel ? (trim((string) $this->input->post('hotel_checkout')) ?: $row->tanggal_selesai) : null,
            'hotel_malam' => $hotelMalam,
            'hotel_status' => $perluHotel ? 'diajukan' : 'tidak_perlu',
            'pic_request_catatan' => $catatan,
            'pic_request_by' => $roles['uid'],
            'pic_request_at' => date('Y-m-d H:i:s'),
            'akomodasi_stage' => 'minta_opsi',
            'akomodasi_status' => 'menunggu',
            'updated_by' => $roles['uid'],
        ]);

        $kebutuhan = trim(($perluPesawat ? $moda : '') . ($perluPesawat && $perluHotel ? ' + ' : '') . ($perluHotel ? 'Hotel (' . $hotelMalam . ' mlm)' : '')) ?: $moda;
        $tgl = $row->tanggal_mulai ? date('d/m/Y', strtotime($row->tanggal_mulai)) : '-';
        $msg = $this->formatNotifMessage('Permintaan Opsi Tiket & Hotel', [
            'Kode' => $row->kode_jadwal,
            'Customer' => $row->nama_customer . (!empty($row->kota) ? ' (' . $row->kota . ')' : ''),
            'Tanggal' => $tgl,
            'Teknisi' => $row->teknisi_nama ?: '-',
            'Kebutuhan' => $kebutuhan,
            'Catatan PIC' => $catatan ?: '',
        ], 'Mohon Bu Mulya carikan opsi jadwal & lampirkan link opsi (Traveloka/Tiket.com/Trip/GDrive/dll).');
        $this->notifyRole('accounting', $msg, $roles['uid']);
        $this->notifyDivisionRoom('wa_teknisi_vym', $msg, $roles['uid']);

        $this->jsonOut(['status' => true, 'message' => 'Permintaan opsi tiket & hotel berhasil dikirim ke Bu Mulya / Staff Accounting.']);
    }

    /**
     * LANGKAH 2 (Bu Mulya -> PIC): Bu Mulya menginput daftar opsi jadwal tiket/hotel + multi-link opsi (Traveloka/Tiket.com/Trip/GDrive/dll).
     */
    public function input_opsi_accounting($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        if (!$roles['is_accounting']) {
            return $this->jsonOut(['status' => false, 'message' => 'Hanya Staff Accounting (Bu Mulya) yang dapat menginput opsi jadwal tiket/hotel.'], 403);
        }
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }

        $opsiText = trim((string) $this->input->post('opsi_acc_text'));
        $parsedLinks = $this->collectLinksInput(
            $this->input->post('opsi_links_url'),
            $this->input->post('opsi_links_label'),
            (string) $this->input->post('opsi_acc_gdrive')
        );
        if (!empty($parsedLinks['invalid'])) {
            return $this->jsonOut(['status' => false, 'message' => 'Format link tidak valid (gunakan URL http/https yang benar): ' . $parsedLinks['invalid'][0]], 422);
        }
        $opsiLinksJson = $this->encodeLinksStorage($parsedLinks['items']);
        if ($opsiText === '' && !$opsiLinksJson) {
            return $this->jsonOut(['status' => false, 'message' => 'Isi daftar opsi jadwal atau tambahkan minimal satu link opsi terlebih dahulu.'], 422);
        }

        $this->Md_jadwal_instalasi->update($id, [
            'opsi_acc_text' => $opsiText ?: null,
            'opsi_acc_gdrive' => $opsiLinksJson,
            'opsi_acc_by' => $roles['uid'],
            'opsi_acc_at' => date('Y-m-d H:i:s'),
            'akomodasi_stage' => 'opsi_tersedia',
            'updated_by' => $roles['uid'],
        ]);

        $linksText = $this->formatLinksForNotif($parsedLinks['items']);
        $isInstalasi = $this->isPoInstalasi($row);
        $picLabel = $isInstalasi ? 'Head of Technician' : 'Admin Visilab';
        $msg = $this->formatNotifMessage('Opsi Tiket & Hotel Tersedia', [
            'Kode' => $row->kode_jadwal,
            'Customer' => $row->nama_customer,
            'Link Opsi' => $linksText,
        ], 'Mohon ' . $picLabel . ' memilih jadwal/jam yang diinginkan di sistem Office.');
        $picId = $row->pic_request_by ?: $row->created_by;
        if ($picId) {
            $this->notifyUser($picId, $msg, $roles['uid']);
        }
        if ($isInstalasi) {
            $this->notifyRole('head_tech', $msg, $roles['uid']);
            $this->notifyDivisionRoom('wa_teknisi_vym', $msg, $roles['uid']);
        } else {
            $this->notifyRole('visilab', $msg, $roles['uid']);
            $this->notifyDivisionRoom('wa_visilab', $msg, $roles['uid']);
        }

        $this->jsonOut(['status' => true, 'message' => 'Opsi jadwal & ' . count($parsedLinks['items']) . ' link berhasil dikirim ke ' . $picLabel . ' untuk dipilih.']);
    }

    /**
     * LANGKAH 3 (PIC -> Bu Mulya): PIC menentukan jadwal/jam tiket & hotel yang dipilih.
     */
    public function pilih_opsi_pic($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }
        if (!$this->canActAkomodasiPic($row, $roles)) {
            $ownerLabel = $this->isPoInstalasi($row) ? 'Head of Technician (untuk PO Mesin / Instalasi)' : 'Admin Visilab (untuk PO Ukes & Upar / Kalibrasi)';
            return $this->jsonOut(['status' => false, 'message' => 'Pemilihan jadwal tiket & hotel hanya dapat dilakukan oleh ' . $ownerLabel . '.'], 403);
        }

        $pilihan = trim((string) $this->input->post('pilihan_pic_text'));
        if ($pilihan === '') {
            return $this->jsonOut(['status' => false, 'message' => 'Tuliskan pilihan jadwal/jam tiket & hotel yang dipilih.'], 422);
        }

        $this->Md_jadwal_instalasi->update($id, [
            'pilihan_pic_text' => $pilihan,
            'opsi_jadwal_pesawat' => $pilihan,
            'pilihan_pic_by' => $roles['uid'],
            'pilihan_pic_at' => date('Y-m-d H:i:s'),
            'akomodasi_stage' => 'dipilih_pic',
            'updated_by' => $roles['uid'],
        ]);

        $msg = $this->formatNotifMessage('Pilihan Jadwal Tiket & Hotel', [
            'Kode' => $row->kode_jadwal,
            'Customer' => $row->nama_customer,
            'Pilihan PIC' => $pilihan,
        ], 'Silakan Bu Mulya input nominal & ajukan persetujuan pemesanan ke Pak Rangga (Head of Accounting).');
        $this->notifyRole('accounting', $msg, $roles['uid']);
        $this->notifyDivisionRoom('wa_teknisi_vym', $msg, $roles['uid']);

        $this->jsonOut(['status' => true, 'message' => 'Pilihan jadwal PIC tersimpan & diteruskan ke Bu Mulya untuk diajukan ke Pak Rangga.']);
    }

    /**
     * LANGKAH 4 (Bu Mulya -> Pak Rangga): Bu Mulya input nominal final transportasi & hotel, lalu ajukan persetujuan ke Pak Rangga.
     */
    public function ajukan_ke_rangga($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        if (!$roles['is_accounting']) {
            return $this->jsonOut(['status' => false, 'message' => 'Hanya Staff Accounting (Bu Mulya) yang dapat mengajukan persetujuan pemesanan ke Pak Rangga.'], 403);
        }
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }

        $pesawatNom = max(0, (float) $this->input->post('pesawat_nominal'));
        $daratNom = max(0, (float) $this->input->post('biaya_darat'));
        $hotelNom = max(0, (float) $this->input->post('hotel_nominal'));
        $hotelNama = trim((string) $this->input->post('hotel_nama')) ?: $row->hotel_nama;
        $total = $pesawatNom + $daratNom + $hotelNom;
        if ($total <= 0) {
            return $this->jsonOut(['status' => false, 'message' => 'Masukkan nominal tiket transportasi atau hotel terlebih dahulu (lebih dari Rp 0).'], 422);
        }

        $parsedLampiran = $this->collectLinksInput(
            $this->input->post('pengajuan_links_url'),
            $this->input->post('pengajuan_links_label'),
            (string) $this->input->post('pengajuan_acc_gdrive')
        );
        if (!empty($parsedLampiran['invalid'])) {
            return $this->jsonOut(['status' => false, 'message' => 'Format link lampiran tidak valid (gunakan URL http/https yang benar): ' . $parsedLampiran['invalid'][0]], 422);
        }
        $gdrive = !empty($parsedLampiran['items']) ? $this->encodeLinksStorage($parsedLampiran['items']) : $row->opsi_acc_gdrive;
        $catatan = trim((string) $this->input->post('akomodasi_catatan')) ?: null;

        $this->Md_jadwal_instalasi->update($id, [
            'pesawat_nominal' => $pesawatNom,
            'biaya_darat' => $daratNom,
            'hotel_nama' => $hotelNama,
            'hotel_nominal' => $hotelNom,
            'pengajuan_acc_nominal' => $total,
            'estimasi_biaya' => $total,
            'pengajuan_acc_gdrive' => $gdrive,
            'akomodasi_catatan' => $catatan,
            'akomodasi_verified_by' => $roles['uid'],
            'akomodasi_verified_at' => date('Y-m-d H:i:s'),
            'akomodasi_stage' => 'menunggu_rangga',
            'akomodasi_status' => 'verifikasi_acc',
            'updated_by' => $roles['uid'],
        ]);

        $gdriveNotif = '';
        if ($gdrive) {
            $dec = json_decode((string) $gdrive, true);
            $gdriveNotif = is_array($dec) ? $this->formatLinksForNotif($dec) : (string) $gdrive;
        }
        $msg = $this->formatNotifMessage('Pengajuan Persetujuan Tiket & Hotel', [
            'Kode' => $row->kode_jadwal,
            'Customer' => $row->nama_customer,
            'Teknisi' => $row->teknisi_nama ?: '-',
            'Pilihan PIC' => $row->pilihan_pic_text ?: '-',
            'Total Biaya' => 'Rp ' . number_format($total, 0, ',', '.'),
            'Link' => $gdriveNotif,
        ], 'Mohon persetujuan pemesanan dari Head of Accounting.');
        $this->notifyRole('head_accounting', $msg, $roles['uid']);
        $this->notifyDivisionRoom('wa_teknisi_vym', $msg, $roles['uid']);

        $this->jsonOut(['status' => true, 'message' => 'Pengajuan persetujuan pemesanan berhasil dikirim ke Pak Rangga (Head of Accounting).']);
    }

    /**
     * LANGKAH 5 (Pak Rangga -> Grup Accounting & Bu Mulya): Review & Setujui/Tolak Pemesanan Tiket & Hotel.
     */
    public function approve_biaya($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        if (!$roles['is_head_accounting']) {
            return $this->jsonOut(['status' => false, 'message' => 'Hanya Head of Accounting & Tax (Pak Rangga) / Eksekutif yang berwenang menyetujui pemesanan tiket & hotel.'], 403);
        }
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }

        $decision = $this->input->post('decision'); // approve | reject
        $catatan = trim((string) $this->input->post('catatan')) ?: null;
        if (!in_array($decision, ['approve', 'reject'], true)) {
            return $this->jsonOut(['status' => false, 'message' => 'Keputusan approval tidak valid.'], 422);
        }
        if ($decision === 'reject' && !$catatan) {
            return $this->jsonOut(['status' => false, 'message' => 'Alasan penolakan/revisi wajib diisi.'], 422);
        }

        $now = date('Y-m-d H:i:s');
        $postNominal = $this->input->post('pengajuan_acc_nominal');
        $nominalFinal = ($postNominal !== null && $postNominal !== '' && (float) $postNominal > 0)
            ? (float) $postNominal
            : (float) ($row->pengajuan_acc_nominal ?: $row->estimasi_biaya ?: 0);

        $update = [
            'akomodasi_stage' => $decision === 'approve' ? 'disetujui_rangga' : 'ditolak',
            'akomodasi_status' => $decision === 'approve' ? 'disetujui' : 'ditolak',
            'pengajuan_acc_nominal' => $nominalFinal,
            'biaya_approved_by' => $roles['uid'],
            'biaya_approved_at' => $now,
            'biaya_approval_catatan' => $catatan,
            'updated_by' => $roles['uid'],
        ];
        if ($nominalFinal > 0) {
            $update['estimasi_biaya'] = $nominalFinal;
        }
        if ($row->perlu_pesawat) {
            $update['pesawat_status'] = $decision === 'approve' ? 'disetujui' : 'ditolak';
            $update['pesawat_approved_by'] = $roles['uid'];
            $update['pesawat_approved_at'] = $now;
        }
        if ($row->perlu_hotel) {
            $update['hotel_status'] = $decision === 'approve' ? 'disetujui' : 'ditolak';
            $update['hotel_approved_by'] = $roles['uid'];
            $update['hotel_approved_at'] = $now;
        }

        $this->Md_jadwal_instalasi->update($id, $update);

        $nominal = $nominalFinal;
        $tgl = $row->tanggal_mulai ? date('d/m/Y', strtotime($row->tanggal_mulai)) : '-';
        if ($decision === 'approve') {
            $msg = $this->formatNotifMessage('Persetujuan Pemesanan Tiket & Hotel', [
                'Kode' => $row->kode_jadwal,
                'Customer' => $row->nama_customer . (!empty($row->kota) ? ' (' . $row->kota . ')' : ''),
                'Tanggal' => $tgl,
                'Teknisi' => $row->teknisi_nama ?: '-',
                'Jadwal Terpilih' => $row->pilihan_pic_text ?: '-',
                'Total Biaya' => 'Rp ' . number_format($nominal, 0, ',', '.'),
                'Catatan' => $catatan ?: '',
            ], 'Disetujui oleh Head of Accounting. Silakan Bu Mulya lanjutkan pemesanannya.');
            $this->notifyTeknisiGroup($msg, $roles['uid']);
        } else {
            $msg = $this->formatNotifMessage('Pemesanan Tiket & Hotel Ditolak / Revisi', [
                'Kode' => $row->kode_jadwal,
                'Customer' => $row->nama_customer,
                'Alasan' => $catatan,
            ]);
        }

        $this->notifyRole('accounting', $msg, $roles['uid']);
        $picId = $row->pic_request_by ?: $row->created_by;
        if ($picId) {
            $this->notifyUser($picId, $msg, $roles['uid']);
        }

        $this->jsonOut(['status' => true, 'message' => $decision === 'approve' ? 'Persetujuan pemesanan tersimpan & notifikasi dikirim ke Grup Teknisi (Bu Mulya dapat langsung memesan tiket/hotel).' : 'Pengajuan dikembalikan untuk revisi.']);
    }

    /**
     * LANGKAH 6 (Bu Mulya -> PIC & Teknisi): Setelah memesan tiket/hotel, Bu Mulya melampirkan link E-Tiket & Voucher Hotel (bisa multi-link dari sumber mana saja).
     */
    public function terbitkan_tiket_voucher($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        if (!$roles['is_accounting']) {
            return $this->jsonOut(['status' => false, 'message' => 'Hanya Staff Accounting (Bu Mulya) yang dapat melampirkan E-Tiket & Voucher Hotel.'], 403);
        }
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }
        if (!$roles['is_admin'] && !in_array($row->akomodasi_stage, ['disetujui_rangga', 'tiket_terbit'], true)) {
            return $this->jsonOut(['status' => false, 'message' => 'Pemesanan tiket & hotel harus disetujui Pak Rangga (Head of Accounting) terlebih dahulu.'], 422);
        }

        $parsedTiket = $this->collectLinksInput(
            $this->input->post('pesawat_links_url'),
            $this->input->post('pesawat_links_label'),
            (string) $this->input->post('pesawat_tiket_gdrive')
        );
        $parsedHotel = $this->collectLinksInput(
            $this->input->post('hotel_links_url'),
            $this->input->post('hotel_links_label'),
            (string) $this->input->post('hotel_voucher_gdrive')
        );
        $allInvalid = array_merge($parsedTiket['invalid'], $parsedHotel['invalid']);
        if (!empty($allInvalid)) {
            return $this->jsonOut(['status' => false, 'message' => 'Format link tidak valid (gunakan URL http/https yang benar): ' . $allInvalid[0]], 422);
        }

        $tiketGdrive = $this->encodeLinksStorage($parsedTiket['items']);
        $tiketKode = trim((string) $this->input->post('pesawat_kode_booking')) ?: null;
        $hotelGdrive = $this->encodeLinksStorage($parsedHotel['items']);
        $hotelKode = trim((string) $this->input->post('hotel_kode_booking')) ?: null;
        $pesawatNom = $this->input->post('pesawat_nominal') !== null && $this->input->post('pesawat_nominal') !== '' ? max(0, (float) $this->input->post('pesawat_nominal')) : (float) $row->pesawat_nominal;
        $hotelNom = $this->input->post('hotel_nominal') !== null && $this->input->post('hotel_nominal') !== '' ? max(0, (float) $this->input->post('hotel_nominal')) : (float) $row->hotel_nominal;
        $hotelNama = trim((string) $this->input->post('hotel_nama')) ?: $row->hotel_nama;

        if (!$tiketGdrive && !$hotelGdrive && !$tiketKode && !$hotelKode) {
            return $this->jsonOut(['status' => false, 'message' => 'Masukkan minimal satu Link E-Tiket / Voucher Hotel atau Kode Booking.'], 422);
        }

        $realTotal = $pesawatNom + $hotelNom + (float) ($row->biaya_darat ?: 0);
        $update = [
            'pesawat_nominal' => $pesawatNom,
            'pesawat_tiket_gdrive' => $tiketGdrive,
            'pesawat_kode_booking' => $tiketKode,
            'pesawat_status' => $row->perlu_pesawat ? 'booked' : $row->pesawat_status,
            'hotel_nama' => $hotelNama,
            'hotel_nominal' => $hotelNom,
            'hotel_voucher_gdrive' => $hotelGdrive,
            'hotel_kode_booking' => $hotelKode,
            'hotel_status' => $row->perlu_hotel ? 'booked' : $row->hotel_status,
            'akomodasi_stage' => 'tiket_terbit',
            'akomodasi_status' => 'disetujui',
            'tiket_terbit_by' => $roles['uid'],
            'tiket_terbit_at' => date('Y-m-d H:i:s'),
            'updated_by' => $roles['uid'],
        ];
        if ($realTotal > 0) {
            $update['pengajuan_acc_nominal'] = $realTotal;
            $update['estimasi_biaya'] = $realTotal;
        }
        $this->Md_jadwal_instalasi->update($id, $update);

        $tiketLinksText = $this->formatLinksForNotif($parsedTiket['items']);
        $hotelLinksText = $this->formatLinksForNotif($parsedHotel['items']);
        $msg = $this->formatNotifMessage('E-Tiket & Voucher Hotel Terbit', [
            'Kode' => $row->kode_jadwal,
            'Customer' => $row->nama_customer . (!empty($row->kota) ? ' (' . $row->kota . ')' : ''),
            'Teknisi' => $row->teknisi_nama ?: '-',
            'E-Tiket' => $tiketLinksText !== '' ? $tiketLinksText . ($tiketKode ? ' (Booking: ' . $tiketKode . ')' : '') : ($tiketKode ? 'Booking: ' . $tiketKode : ''),
            'Voucher Hotel' => $hotelLinksText !== '' ? $hotelLinksText . ($hotelKode ? ' (Booking: ' . $hotelKode . ')' : '') : ($hotelKode ? 'Booking: ' . $hotelKode : ''),
        ]);

        $picId = $row->pic_request_by ?: $row->created_by;
        if ($picId) {
            $this->notifyUser($picId, $msg, $roles['uid']);
        }
        if ($row->teknisi_id) {
            $this->notifyUser($row->teknisi_id, $msg, $roles['uid']);
            if (empty($row->ceklis_filled_at)) {
                $this->sendPreDepartureTaskNotif($row, $roles['uid']);
            }
        }
        $this->notifyTeknisiGroup($msg, $roles['uid']);

        $this->jsonOut(['status' => true, 'message' => 'Link E-Tiket & Voucher Hotel berhasil dikirim ke PIC, Teknisi, & Grup Teknisi.']);
    }

    private function prepareNextAkomodasiRound($row, $uid)
    {
        $history = [];
        if (!empty($row->akomodasi_history)) {
            $decoded = json_decode((string) $row->akomodasi_history, true);
            if (is_array($decoded)) {
                $history = $decoded;
            }
        }
        $prevRound = count($history) + 1;
        $history[] = [
            'round' => $prevRound,
            'archived_at' => date('Y-m-d H:i:s'),
            'moda_transport' => $row->moda_transport,
            'perlu_pesawat' => (int) $row->perlu_pesawat,
            'perlu_hotel' => (int) $row->perlu_hotel,
            'hotel_nama' => $row->hotel_nama,
            'hotel_checkin' => $row->hotel_checkin,
            'hotel_checkout' => $row->hotel_checkout,
            'hotel_malam' => (int) $row->hotel_malam,
            'pesawat_nominal' => (float) $row->pesawat_nominal,
            'biaya_darat' => (float) $row->biaya_darat,
            'hotel_nominal' => (float) $row->hotel_nominal,
            'pengajuan_acc_nominal' => (float) $row->pengajuan_acc_nominal,
            'pesawat_kode_booking' => $row->pesawat_kode_booking,
            'hotel_kode_booking' => $row->hotel_kode_booking,
            'pesawat_tiket_gdrive' => $row->pesawat_tiket_gdrive,
            'hotel_voucher_gdrive' => $row->hotel_voucher_gdrive,
            'pilihan_pic_text' => $row->pilihan_pic_text,
            'tiket_terbit_at' => $row->tiket_terbit_at,
        ];
        $newRound = $prevRound + 1;

        return [
            'round' => $newRound,
            'reset' => [
                'akomodasi_history' => json_encode($history, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'moda_transport' => 'Tidak Perlu',
                'perlu_pesawat' => 0,
                'pesawat_nominal' => 0,
                'biaya_darat' => 0,
                'pesawat_status' => 'tidak_perlu',
                'pesawat_kode_booking' => null,
                'pesawat_tiket_gdrive' => null,
                'perlu_hotel' => 0,
                'hotel_nama' => null,
                'hotel_checkin' => null,
                'hotel_checkout' => null,
                'hotel_malam' => 0,
                'hotel_nominal' => 0,
                'hotel_status' => 'tidak_perlu',
                'hotel_kode_booking' => null,
                'hotel_voucher_gdrive' => null,
                'pic_request_by' => $uid,
                'pic_request_at' => date('Y-m-d H:i:s'),
                'opsi_acc_text' => null,
                'opsi_acc_gdrive' => null,
                'opsi_acc_by' => null,
                'opsi_acc_at' => null,
                'pilihan_pic_text' => null,
                'pilihan_pic_by' => null,
                'pilihan_pic_at' => null,
                'pengajuan_acc_nominal' => 0,
                'pengajuan_acc_gdrive' => null,
                'akomodasi_catatan' => null,
                'biaya_approved_by' => null,
                'biaya_approved_at' => null,
                'biaya_approval_catatan' => null,
                'tiket_terbit_by' => null,
                'tiket_terbit_at' => null,
                'akomodasi_stage' => 'minta_opsi',
                'akomodasi_status' => 'menunggu',
                'updated_by' => $uid,
            ],
        ];
    }

    /**
     * Ajukan Hotel Tambahan / Perpanjangan pada PO / Jadwal yang sama setelah pemesanan sebelumnya selesai (tiket_terbit).
     */
    public function ajukan_hotel_tambahan($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row || (int) $row->is_locked !== 1 || $row->status === 'batal') {
            return $this->jsonOut(['status' => false, 'message' => 'Pengajuan hotel tambahan hanya dapat dilakukan pada jadwal aktif yang sudah terkunci.'], 422);
        }
        if ($row->akomodasi_stage !== 'tiket_terbit') {
            return $this->jsonOut(['status' => false, 'message' => 'Pengajuan hotel tambahan hanya tersedia setelah tahap pemesanan tiket/hotel sebelumnya selesai.'], 422);
        }
        if (!$this->canActAkomodasiPic($row, $roles)) {
            $ownerLabel = $this->isPoInstalasi($row) ? 'Head of Technician (untuk PO Mesin / Instalasi)' : 'Admin Visilab (untuk PO Ukes & Upar / Kalibrasi)';
            return $this->jsonOut(['status' => false, 'message' => 'Pengajuan hotel tambahan hanya dapat dilakukan oleh ' . $ownerLabel . '.'], 403);
        }

        $checkin = trim((string) $this->input->post('hotel_checkin'));
        $checkout = trim((string) $this->input->post('hotel_checkout'));
        $malam = max(1, (int) $this->input->post('hotel_malam'));
        $catatan = trim((string) $this->input->post('pic_request_catatan')) ?: null;
        if ($checkin === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkin)) {
            return $this->jsonOut(['status' => false, 'message' => 'Tanggal check-in hotel tambahan wajib diisi.'], 422);
        }
        if ($checkout === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkout)) {
            $checkout = date('Y-m-d', strtotime($checkin . ' +' . $malam . ' days'));
        }

        $next = $this->prepareNextAkomodasiRound($row, $roles['uid']);
        $newRound = $next['round'];

        $this->Md_jadwal_instalasi->update($id, array_merge($next['reset'], [
            'perlu_hotel' => 1,
            'hotel_checkin' => $checkin,
            'hotel_checkout' => $checkout,
            'hotel_malam' => $malam,
            'hotel_status' => 'diajukan',
            'pic_request_catatan' => '[Hotel Tambahan Tahap #' . $newRound . ']' . ($catatan ? ' ' . $catatan : ''),
        ]));

        $msg = $this->formatNotifMessage('Permintaan Hotel Tambahan (Tahap #' . $newRound . ')', [
            'Kode' => $row->kode_jadwal,
            'Customer' => $row->nama_customer . (!empty($row->kota) ? ' (' . $row->kota . ')' : ''),
            'Teknisi' => $row->teknisi_nama ?: '-',
            'Check-in / Out' => date('d/m/Y', strtotime($checkin)) . ' s/d ' . date('d/m/Y', strtotime($checkout)) . ' (' . $malam . ' mlm)',
            'Catatan' => $catatan ?: '',
        ], 'Mohon Bu Mulya carikan opsi hotel & lampirkan link opsi.');
        $this->notifyRole('accounting', $msg, $roles['uid']);
        $this->notifyDivisionRoom('wa_teknisi_vym', $msg, $roles['uid']);

        $this->jsonOut(['status' => true, 'message' => 'Pengajuan Hotel Tambahan (Tahap #' . $newRound . ') berhasil dikirim ke Bu Mulya. Pemesanan sebelumnya tersimpan di riwayat.']);
    }

    /**
     * Ajukan Pembelian Tiket Tambahan / Balik (Bus/Pesawat/Travel/Kapal) pada PO / Jadwal yang sama setelah pemesanan sebelumnya selesai (tiket_terbit).
     */
    public function ajukan_tiket_tambahan($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row || (int) $row->is_locked !== 1 || $row->status === 'batal') {
            return $this->jsonOut(['status' => false, 'message' => 'Pengajuan tiket tambahan hanya dapat dilakukan pada jadwal aktif yang sudah terkunci.'], 422);
        }
        if ($row->akomodasi_stage !== 'tiket_terbit') {
            return $this->jsonOut(['status' => false, 'message' => 'Pengajuan tiket tambahan hanya tersedia setelah tahap pemesanan tiket/hotel sebelumnya selesai.'], 422);
        }
        if (!$this->canActAkomodasiPic($row, $roles)) {
            $ownerLabel = $this->isPoInstalasi($row) ? 'Head of Technician (untuk PO Mesin / Instalasi)' : 'Admin Visilab (untuk PO Ukes & Upar / Kalibrasi)';
            return $this->jsonOut(['status' => false, 'message' => 'Pengajuan tiket tambahan hanya dapat dilakukan oleh ' . $ownerLabel . '.'], 403);
        }

        $moda = trim((string) $this->input->post('moda_transport'));
        $tanggalTiket = trim((string) $this->input->post('tanggal_tiket'));
        $catatan = trim((string) $this->input->post('pic_request_catatan')) ?: null;
        if ($moda === '' || $moda === 'Tidak Perlu') {
            return $this->jsonOut(['status' => false, 'message' => 'Moda transportasi (Bus/Pesawat/Travel/Kapal) wajib dipilih.'], 422);
        }
        if ($tanggalTiket === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalTiket)) {
            return $this->jsonOut(['status' => false, 'message' => 'Tanggal keberangkatan/balik tiket wajib diisi.'], 422);
        }

        $next = $this->prepareNextAkomodasiRound($row, $roles['uid']);
        $newRound = $next['round'];
        $tglLabel = date('d/m/Y', strtotime($tanggalTiket));

        $this->Md_jadwal_instalasi->update($id, array_merge($next['reset'], [
            'moda_transport' => $moda,
            'perlu_pesawat' => 1,
            'pesawat_status' => 'diajukan',
            'pic_request_catatan' => '[Tiket Tambahan Tahap #' . $newRound . ' | Tgl ' . $tglLabel . ']' . ($catatan ? ' ' . $catatan : ''),
        ]));

        $msg = $this->formatNotifMessage('Permintaan Pembelian Tiket Tambahan (Tahap #' . $newRound . ')', [
            'Kode' => $row->kode_jadwal,
            'Customer' => $row->nama_customer . (!empty($row->kota) ? ' (' . $row->kota . ')' : ''),
            'Teknisi' => $row->teknisi_nama ?: '-',
            'Moda' => $moda,
            'Tanggal' => $tglLabel,
            'Catatan' => $catatan ?: '',
        ], 'Mohon Bu Mulya carikan opsi tiket & lampirkan link opsi.');
        $this->notifyRole('accounting', $msg, $roles['uid']);
        $this->notifyDivisionRoom('wa_teknisi_vym', $msg, $roles['uid']);

        $this->jsonOut(['status' => true, 'message' => 'Pengajuan Pembelian Tiket ' . $moda . ' (Tahap #' . $newRound . ') berhasil dikirim ke Bu Mulya. Pemesanan sebelumnya tersimpan di riwayat.']);
    }

    private function sendPreDepartureTaskNotif($row, $senderId)
    {
        if (!$row || empty($row->teknisi_id)) {
            return;
        }
        $tgl = $row->tanggal_mulai ? date('d/m/Y', strtotime($row->tanggal_mulai)) : '-';
        $msg = $this->formatNotifMessage('Tugas Pra-Keberangkatan', [
            'Kode' => $row->kode_jadwal,
            'Customer' => $row->nama_customer . (!empty($row->kota) ? ' (' . $row->kota . ')' : ''),
            'Tanggal' => $tgl,
            'Unit' => $row->unit_instalasi ?: '-',
        ], 'Sebelum berangkat, wajib isi Form Ceklis Kesiapan di sistem (Toolkit, Dokumen Instalasi, BAST, dan Kondisi Prima).');
        $this->Md_jadwal_instalasi->update($row->id, ['notif_berangkat_sent_at' => date('Y-m-d H:i:s')]);
        $this->notifyUser($row->teknisi_id, $msg, $senderId);
        $this->notifyDivisionRoom('wa_teknisi_vym', $msg, $senderId);
    }

    /**
     * Kirim / ingatkan ulang notifikasi tugas pra-keberangkatan ke Teknisi.
     */
    public function kirim_notif_tugas($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        if (!$roles['is_admin'] && !$roles['is_visilab_cro'] && !$roles['is_ga'] && !$roles['is_head_tech']) {
            return $this->jsonOut(['status' => false, 'message' => 'Anda tidak memiliki izin mengirim notifikasi tugas.'], 403);
        }
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row || empty($row->teknisi_id)) {
            return $this->jsonOut(['status' => false, 'message' => 'Data jadwal atau teknisi belum ditentukan.'], 422);
        }
        $this->sendPreDepartureTaskNotif($row, $roles['uid']);
        $this->jsonOut(['status' => true, 'message' => 'Notifikasi tugas pra-keberangkatan berhasil dikirim ke ' . ($row->teknisi_nama ?: 'Teknisi') . ' (WA, Chat Office & Inbox).']);
    }

    /**
     * Pengisian Form Ceklis Kesiapan Pra-Keberangkatan oleh Teknisi.
     */
    public function submit_ceklis($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }
        if ((int) $row->is_locked !== 1) {
            return $this->jsonOut(['status' => false, 'message' => 'Form ceklis pra-keberangkatan hanya dapat diisi setelah jadwal terkunci.'], 422);
        }
        $isAssignedTech = $roles['is_teknisi'] && ((int) $row->teknisi_id === (int) $roles['uid']);
        if (!$isAssignedTech && !$roles['is_admin']) {
            return $this->jsonOut(['status' => false, 'message' => 'Form ceklis pra-keberangkatan wajib diisi oleh Teknisi yang ditugaskan (' . ($row->teknisi_nama ?: '-') . ').'], 403);
        }

        $toolkit = (int) $this->input->post('ceklis_toolkit') ? 1 : 0;
        $dokumen = (int) $this->input->post('ceklis_dokumen') ? 1 : 0;
        $bast = (int) $this->input->post('ceklis_bast') ? 1 : 0;
        $prima = (int) $this->input->post('ceklis_kondisi_prima') ? 1 : 0;

        if (!$toolkit || !$dokumen || !$bast || !$prima) {
            return $this->jsonOut([
                'status' => false,
                'message' => 'Keempat item wajib dipastikan & dicentang (Toolkit, Dokumen Kebutuhan Instalasi, BAST, dan Kondisi Prima) sebelum keberangkatan.'
            ], 422);
        }

        $catatan = trim((string) $this->input->post('ceklis_catatan')) ?: null;
        $this->Md_jadwal_instalasi->update($id, [
            'ceklis_toolkit' => 1,
            'ceklis_dokumen' => 1,
            'ceklis_bast' => 1,
            'ceklis_kondisi_prima' => 1,
            'ceklis_catatan' => $catatan,
            'ceklis_filled_by' => $roles['uid'],
            'ceklis_filled_at' => date('Y-m-d H:i:s'),
            'updated_by' => $roles['uid'],
        ]);

        $namaTeknisi = $row->teknisi_nama ?: (function_exists('sessNama') ? sessNama() : 'Teknisi');
        $readyMsg = $this->formatNotifMessage('Teknisi Siap Berangkat', [
            'Kode' => $row->kode_jadwal,
            'Customer' => $row->nama_customer,
            'Teknisi' => $namaTeknisi,
            'Ceklis' => 'Toolkit, Dokumen Instalasi, BAST & Kondisi Prima (OK)',
            'Catatan' => $catatan ?: '',
        ]);
        $this->notifyRole('head_tech', $readyMsg, $roles['uid']);
        $this->notifyRole('ga', $readyMsg, $roles['uid']);
        if ($row->created_by) {
            $this->notifyUser($row->created_by, $readyMsg, $roles['uid']);
        }
        $this->notifyDivisionRoom('wa_teknisi_vym', $readyMsg, $roles['uid']);

        $this->jsonOut(['status' => true, 'message' => 'Ceklis kesiapan pra-keberangkatan tersimpan. Status: SIAP BERANGKAT!']);
    }

    public function cancel($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }
        if ($row->status === 'selesai' || $row->status === 'batal') {
            return $this->jsonOut(['status' => false, 'message' => 'Jadwal yang sudah selesai atau dibatalkan tidak dapat dibatalkan lagi.'], 422);
        }

        $canCancel = $roles['is_admin'] || $roles['is_teknisi'] || $roles['is_head_tech'] || $roles['is_head_accounting']
            || ((int) $row->is_locked === 0 && $roles['is_visilab_cro']);
        if (!$canCancel) {
            return $this->jsonOut(['status' => false, 'message' => 'Anda tidak memiliki izin untuk membatalkan jadwal ini.'], 403);
        }

        $alasan = trim((string) $this->input->post('alasan'));
        if ($alasan === '') {
            return $this->jsonOut(['status' => false, 'message' => 'Alasan pembatalan wajib diisi.'], 422);
        }

        $namaUser = function_exists('sessNama') ? (string) sessNama() : ('User #' . $roles['uid']);
        $logLine = '[DIBATALKAN oleh ' . $namaUser . ' pada ' . date('d/m/Y H:i') . ': ' . $alasan . ']';
        $catatanBaru = trim(($row->catatan ? $row->catatan . "\n" : '') . $logLine);

        $this->Md_jadwal_instalasi->update($id, [
            'status' => 'batal',
            'is_locked' => 0,
            'catatan' => $catatanBaru,
            'updated_by' => $roles['uid'],
        ]);

        // Bebaskan slot pada kalender visilab_jadwal jika sebelumnya sudah tersinkron
        if (!empty($row->visilab_jadwal_id) && $this->db->table_exists('visilab_jadwal')) {
            $this->db->where('id', (int) $row->visilab_jadwal_id)->delete('visilab_jadwal');
            $this->Md_jadwal_instalasi->update($id, ['visilab_jadwal_id' => null]);
        }

        $msg = $this->formatNotifMessage('Jadwal Instalasi Dibatalkan', [
            'Kode' => $row->kode_jadwal,
            'Customer' => $row->nama_customer,
            'Alasan' => $alasan,
        ]);
        if ($row->teknisi_id) {
            $this->notifyUser($row->teknisi_id, $msg, $roles['uid']);
        }
        if ((int) $row->is_locked === 1) {
            $this->notifyRole('ga', $msg, $roles['uid']);
            $this->notifyRole('accounting', $msg, $roles['uid']);
        }
        $this->notifyDivisionRoom('wa_teknisi_vym', $msg, $roles['uid']);
        $this->notifyDivisionRoom('wa_visilab', $msg, $roles['uid']);

        $this->jsonOut(['status' => true, 'message' => 'Jadwal instalasi berhasil dibatalkan dan slot teknisi telah dikosongkan.']);
    }

    public function upload_dokumentasi($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }

        $rawLink = trim((string) $this->input->post('dokumentasi_link'));
        if ($rawLink === '') {
            $rawLink = trim((string) $this->input->post('dokumentasi'));
        }
        $link = $this->normalizeLinkUrl($rawLink);
        if (!$link) {
            return $this->jsonOut([
                'status' => false,
                'message' => 'Link Google Drive dokumentasi wajib diisi dengan URL yang valid (contoh: https://drive.google.com/...).',
            ], 422);
        }

        $update = [
            'dokumentasi' => $link,
            'updated_by' => $roles['uid'],
        ];
        if ((int) $this->input->post('tandai_selesai') === 1) {
            $update['status'] = 'selesai';
        }
        $this->Md_jadwal_instalasi->update($id, $update);
        $updated = $this->Md_jadwal_instalasi->getById($id);
        if ($updated && (int) $updated->is_locked === 1) {
            $this->Md_jadwal_instalasi->syncToVisilabJadwal($updated);
        }
        if ($updated && $updated->status === 'selesai') {
            $doneMsg = $this->formatNotifMessage('Instalasi Selesai', [
                'Kode' => $updated->kode_jadwal,
                'Customer' => $updated->nama_customer,
                'Status' => 'Selesai & link dokumentasi telah disimpan',
                'Dokumentasi' => $link,
            ]);
            if ($updated->created_by) {
                $this->notifyUser($updated->created_by, $doneMsg, $roles['uid']);
            }
            $this->notifyRole('accounting', $doneMsg, $roles['uid']);
            $this->notifyDivisionRoom('wa_teknisi_vym', $doneMsg, $roles['uid']);
            $this->notifyDivisionRoom('wa_visilab', $doneMsg, $roles['uid']);
        }

        $this->jsonOut(['status' => true, 'message' => 'Link dokumentasi instalasi berhasil disimpan.', 'data' => $updated]);
    }

    public function export_rekap()
    {
        grantAccessFor('all');
        $month = (int) ($this->input->get('month') ?: date('m'));
        $year = (int) ($this->input->get('year') ?: date('Y'));
        $teknisiId = (int) $this->input->get('teknisi_id') ?: null;

        $rows = $this->Md_jadwal_instalasi->getList([
            'month' => $month,
            'year' => $year,
            'teknisi_id' => $teknisiId,
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Instalasi');

        $headers = [
            'No', 'Kode', 'Jenis PO', 'No PO', 'Tgl Mulai Estimasi', 'Tgl Selesai Estimasi', 'Hari Dinas',
            'Teknisi', 'Nama Customer', 'Alamat Customer', 'Kota/Provinsi', 'Unit Instalasi', 'Pihak Ketiga',
            'Status Jadwal', 'Status Surat Dinas', 'No Surat Dinas', 'Pesawat', 'Hotel',
            'Status Biaya Dinas', 'Total Biaya Dinas (Rp)', 'Ceklis Pra-Berangkat', 'Dokumentasi'
        ];
        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '1', $h);
            $sheet->getStyle($col . '1')->getFont()->setBold(true);
            $col++;
        }

        $rNum = 2;
        foreach ($rows as $idx => $r) {
            $pesawatInfo = $r->perlu_pesawat ? strtoupper($r->pesawat_status) . ($r->pesawat_kode_booking ? ' (' . $r->pesawat_kode_booking . ')' : '') : 'Tidak';
            $hotelInfo = $r->perlu_hotel ? ($r->hotel_nama ?: 'Ya') . ' - ' . strtoupper($r->hotel_status) . ($r->hotel_kode_booking ? ' (' . $r->hotel_kode_booking . ')' : '') : 'Tidak';

            $sheet->setCellValue('A' . $rNum, $idx + 1);
            $sheet->setCellValue('B' . $rNum, $r->kode_jadwal);
            $sheet->setCellValue('C' . $rNum, $r->jenis_po);
            $sheet->setCellValue('D' . $rNum, $r->no_po ?: '-');
            $sheet->setCellValue('E' . $rNum, $r->tanggal_mulai ?: '-');
            $sheet->setCellValue('F' . $rNum, $r->tanggal_selesai ?: '-');
            $sheet->setCellValue('G' . $rNum, (int) ($r->hari_dinas ?: 1));
            $sheet->setCellValue('H' . $rNum, $r->teknisi_nama ?: '-');
            $sheet->setCellValue('I' . $rNum, $r->nama_customer);
            $sheet->setCellValue('J' . $rNum, $r->alamat_customer ?: '-');
            $sheet->setCellValue('K' . $rNum, trim(($r->kota ?: '') . ' / ' . ($r->provinsi ?: ''), ' /'));
            $sheet->setCellValue('L' . $rNum, $r->unit_instalasi);
            $sheet->setCellValue('M' . $rNum, !empty($r->pihak_ketiga) ? $r->pihak_ketiga : '-');
            $sheet->setCellValue('N' . $rNum, strtoupper($r->status));
            $sheet->setCellValue('O' . $rNum, strtoupper($r->surat_dinas_status));
            $sheet->setCellValue('P' . $rNum, $r->surat_dinas_nomor ?: '-');
            $sheet->setCellValue('Q' . $rNum, $pesawatInfo);
            $sheet->setCellValue('R' . $rNum, $hotelInfo);
            $sheet->setCellValue('S' . $rNum, strtoupper($r->akomodasi_status));
            $sheet->setCellValue('T' . $rNum, (float) ($r->estimasi_biaya ?: 0));
            $sheet->setCellValue('U' . $rNum, !empty($r->ceklis_filled_at) ? ('SIAP BERANGKAT (' . $r->ceklis_filled_at . ')') : 'BELUM DIISI');
            $dokUrl = $r->dokumentasi
                ? (preg_match('/^https?:\/\//i', $r->dokumentasi) ? $r->dokumentasi : base_url($r->dokumentasi))
                : 'Belum ada';
            $sheet->setCellValue('V' . $rNum, $dokUrl);
            $rNum++;
        }

        foreach (range('A', 'V') as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }

        $filename = sprintf('Rekap_Jadwal_Instalasi_%04d_%02d.xlsx', $year, $month);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
