<?php
defined('BASEPATH') or exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Jadwal_instalasi extends CI_Controller
{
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

    private function jsonOut($payload, $status = 200)
    {
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload));
    }

    /**
     * Kirim notifikasi ganda: Inbox Office (notifikasipengguna) + WhatsApp (sendWa).
     */
    private function notifyUser($userId, $message, $senderId)
    {
        $uid = (int) $userId;
        if ($uid <= 0 || $uid === (int) $senderId) {
            return;
        }
        $this->Md_notifikasi->pushInboxNotif($uid, $message, 'jadwal_instalasi', $senderId);

        if (function_exists('sendWa') && function_exists('hostWa')) {
            try {
                $contact = $this->Md_jadwal_instalasi->getUserContactById($uid);
                if ($contact && !empty($contact['phone'])) {
                    $waMsg = "*Notifikasi Jadwal Instalasi Unit*\n\n"
                        . "Halo " . ($contact['nama'] ?: 'Bapak/Ibu') . ",\n"
                        . $message . "\n\n"
                        . "Detail & proses: https://office.visiyosindo.id/jadwal_instalasi";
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
    }

    private function notifyRole($role, $message, $senderId)
    {
        $ids = $this->Md_jadwal_instalasi->getRecipientIdsByRole($role);
        foreach ($ids as $rid) {
            $this->notifyUser($rid, $message, $senderId);
        }
    }

    /**
     * Kirim notifikasi ke Chat Office (widget Internal Chat) dalam room "Koordinasi Jadwal Instalasi Unit".
     */
    private function notifyChatOffice($message, $extraMemberIds = [], $senderId = null)
    {
        try {
            $this->Md_internal_chat->ensureTablesExist();
            if (!$this->db->table_exists('internal_chat_rooms')) {
                return;
            }
            $actorId = (int) ($senderId ?: sessPenggunaId());
            if ($actorId <= 0) {
                return;
            }
            $actorName = function_exists('sessNama') && sessNama() ? (string) sessNama() : ('User #' . $actorId);

            $allMembers = array_merge(
                [$actorId],
                (array) $extraMemberIds,
                $this->Md_jadwal_instalasi->getRecipientIdsByRole('visilab'),
                $this->Md_jadwal_instalasi->getRecipientIdsByRole('ga'),
                $this->Md_jadwal_instalasi->getRecipientIdsByRole('accounting'),
                $this->Md_jadwal_instalasi->getRecipientIdsByRole('head_tech'),
                $this->Md_jadwal_instalasi->getRecipientIdsByRole('head_accounting')
            );
            foreach ($this->Md_visilab_personil->getActiveByRole('teknisi') as $t) {
                $allMembers[] = (int) $t->pengguna_id;
            }
            $allMembers = array_values(array_unique(array_filter(array_map('intval', $allMembers))));

            $room = $this->db->get_where('internal_chat_rooms', [
                'ref_type' => 'jadwal_instalasi',
                'ref_id' => 'global',
            ])->row();

            if ($room) {
                $roomId = (int) $room->id;
                $now = date('Y-m-d H:i:s');
                $expanded = $this->Md_internal_chat->expandLinkedUserIds($allMembers);
                foreach ($expanded as $mid) {
                    $this->db->query(
                        "INSERT IGNORE INTO internal_chat_members (room_id, pengguna_id, role, joined_at) VALUES (?, ?, 'member', ?)",
                        [$roomId, (int) $mid, $now]
                    );
                }
            } else {
                $roomId = (int) $this->Md_internal_chat->createRoom([
                    'room_type' => 'project',
                    'title' => 'Koordinasi Jadwal Instalasi Unit',
                    'description' => 'Notifikasi & koordinasi otomatis penjadwalan instalasi, surat dinas, hotel, pesawat, dan biaya dinas.',
                    'ref_type' => 'jadwal_instalasi',
                    'ref_id' => 'global',
                    'ref_label' => 'Jadwal Instalasi Unit',
                    'ref_url' => 'jadwal_instalasi',
                ], $allMembers, $actorId, $actorName);
            }

            if ($roomId > 0) {
                $chatText = "[Jadwal Instalasi Unit]\n" . $message . "\nBuka: https://office.visiyosindo.id/jadwal_instalasi";
                $this->Md_internal_chat->sendMessage($roomId, $actorId, $actorName, ['message' => $chatText], true);
            }
        } catch (\Throwable $e) {
            log_message('error', '[JADWAL_INSTALASI CHAT] ' . $e->getMessage());
        }
    }

    private function getRoleFlags()
    {
        $uid = (int) sessPenggunaId();
        $jabatan = strtolower((string) $this->session->userdata('jabatan'));
        $isAdmin = function_exists('isAdmin') && isAdmin();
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
            'is_head_tech' => $isAdmin || $uid === 755 || $isKepalaDivisi || $isEksekutif,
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

        // Ambil kolom pelanggan secara aman sesuai schema DB
        $pelangganList = [];
        if ($this->db->table_exists('pelanggan')) {
            $pFields = array_flip($this->db->list_fields('pelanggan'));
            $cols = ['id_pelanggan', 'identitas_pelanggan'];
            if (isset($pFields['alamat'])) $cols[] = 'alamat';
            if (isset($pFields['kota'])) $cols[] = 'kota';
            if (isset($pFields['provinsi'])) $cols[] = 'provinsi';
            $this->db->select(implode(', ', $cols))->order_by('identitas_pelanggan', 'ASC');
            $pelangganList = $this->db->get('pelanggan')->result();
        }

        $page_data['switch'] = 'helpdesk';
        $page_data['page_name'] = 'jadwal_instalasi/v_jadwal_instalasi';
        $page_data['page_title'] = 'Jadwal Instalasi Unit';
        $page_data['page_desc'] = 'Penjadwalan Instalasi, Rekomendasi Teknisi, & Approval SOP Dinas / Hotel / Pesawat / Biaya';
        $page_data['roles'] = $roles;
        $page_data['teknisi_list'] = $roles['teknisi_list'];
        $page_data['pelanggan_list'] = $pelangganList;
        $page_data['form_customer_url'] = Md_jadwal_instalasi::FORM_CUSTOMER_URL;
        $page_data['min_date_h3'] = date('Y-m-d', strtotime('+3 days'));
        $page_data['approval_count'] = count($this->Md_jadwal_instalasi->getApprovalQueue($roles));
        $page_data['has_serpapi_key'] = $this->Md_jadwal_instalasi->getConfig('serpapi_key') !== '';
        $page_data['serpapi_used_month'] = $this->Md_jadwal_instalasi->countSerpApiUsedThisMonth();

        $this->load->view('index', $page_data);
    }

    public function get_events()
    {
        grantAccessFor('all');
        $year = (int) ($this->input->get('year') ?: date('Y'));
        $events = $this->Md_jadwal_instalasi->getCalendarEvents($year);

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
        $rows = $this->Md_jadwal_instalasi->getApprovalQueue($roles);
        $this->jsonOut(['status' => true, 'data' => $rows]);
    }

    public function detail($id)
    {
        grantAccessFor('all');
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

        if ($tanggalMulai && (!$existing || (int) $existing->is_locked === 0)) {
            $dateChanged = !$existing || $existing->tanggal_mulai !== $tanggalMulai;
            if ($dateChanged && !Md_jadwal_instalasi::isValidHMinus3($tanggalMulai)) {
                return $this->jsonOut([
                    'status' => false,
                    'message' => 'Pengajuan jadwal instalasi maksimal H-3 hari (minimal tanggal ' . date('d-m-Y', strtotime('+3 days')) . ').'
                ], 422);
            }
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
        }

        $saved = $this->Md_jadwal_instalasi->getById($savedId);
        if ($saved && (int) $saved->is_locked === 1) {
            $this->Md_jadwal_instalasi->syncToVisilabJadwal($saved);
        }

        if ($teknisiId && $tanggalMulai) {
            $planMsg = 'Rencana Jadwal Instalasi ' . $saved->kode_jadwal . ' (' . $saved->nama_customer . ' - ' . ($saved->kota ?: '-') . ') tgl ' . date('d/m/Y', strtotime($tanggalMulai)) . ' | Teknisi: ' . ($saved->teknisi_nama ?: '-');
            $this->notifyUser($teknisiId, $planMsg, $roles['uid']);
            $this->notifyChatOffice($planMsg, [$teknisiId], $roles['uid']);
        }

        $this->jsonOut(['status' => true, 'message' => 'Jadwal instalasi berhasil disimpan.', 'data' => $saved]);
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

        if ($side === 'visilab') {
            if (!$roles['is_visilab_cro']) {
                return $this->jsonOut(['status' => false, 'message' => 'Hanya Admin Visilab/CRO yang dapat memverifikasi sisi Visilab.'], 403);
            }
            $update['verif_visilab_by'] = $roles['uid'];
            $update['verif_visilab_at'] = date('Y-m-d H:i:s');
        } elseif ($side === 'teknisi') {
            if (!$roles['is_teknisi'] && !$roles['is_admin']) {
                return $this->jsonOut(['status' => false, 'message' => 'Hanya Teknisi yang dapat memverifikasi sisi Teknisi.'], 403);
            }
            $update['verif_teknisi_by'] = $roles['uid'];
            $update['verif_teknisi_at'] = date('Y-m-d H:i:s');
        } else {
            return $this->jsonOut(['status' => false, 'message' => 'Parameter verifikasi tidak valid.'], 422);
        }

        $this->Md_jadwal_instalasi->update($id, $update);
        $updated = $this->Md_jadwal_instalasi->getById($id);

        $justLocked = false;
        if (!empty($updated->verif_visilab_at) && !empty($updated->verif_teknisi_at) && (int) $updated->is_locked === 0) {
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

            $this->notifyRole('ga', 'Jadwal Instalasi Terkunci ' . $updated->kode_jadwal . ' (' . $updated->nama_customer . ') - Siap pengajuan Surat Dinas teknisi', $roles['uid']);
            $this->notifyRole('accounting', 'Jadwal Instalasi Terkunci ' . $updated->kode_jadwal . ' (' . $updated->nama_customer . ') - Mohon koordinasi akomodasi & pembiayaan', $roles['uid']);
            if ($updated->teknisi_id) {
                $this->notifyUser($updated->teknisi_id, 'Jadwal Instalasi ' . $updated->kode_jadwal . ' (' . $updated->nama_customer . ') tgl ' . date('d/m/Y', strtotime($updated->tanggal_mulai)) . ' telah TERKUNCI setelah verifikasi.', $roles['uid']);
            }
            $this->notifyChatOffice('Jadwal ' . $updated->kode_jadwal . ' (' . $updated->nama_customer . ') tgl ' . date('d/m/Y', strtotime($updated->tanggal_mulai)) . ' telah TERVERIFIKASI & TERKUNCI. Siap pengajuan Surat Dinas (GA) & Akomodasi (Accounting).', [$updated->teknisi_id], $roles['uid']);
        } else {
            // Ingatkan pihak lainnya yang belum memverifikasi
            if ($side === 'visilab' && $updated->teknisi_id) {
                $this->notifyUser($updated->teknisi_id, 'Admin Visilab telah memverifikasi ' . $updated->kode_jadwal . ' (' . $updated->nama_customer . '). Mohon verifikasi dari sisi Teknisi agar jadwal terkunci.', $roles['uid']);
            } elseif ($side === 'teknisi') {
                $this->notifyRole('visilab', 'Teknisi telah memverifikasi ' . $updated->kode_jadwal . ' (' . $updated->nama_customer . '). Mohon verifikasi dari sisi Admin Visilab agar jadwal terkunci.', $roles['uid']);
            }
        }

        $msg = $justLocked
            ? 'Verifikasi lengkap! Jadwal TERKUNCI, tersinkron ke kalender Visilab, dan notifikasi dikirim ke GA & Accounting.'
            : 'Verifikasi berhasil dicatat. Menunggu verifikasi pihak lainnya untuk mengunci jadwal.';

        $this->jsonOut(['status' => true, 'message' => $msg, 'data' => $updated]);
    }

    /**
     * Pengajuan terpadu sesuai SOP: Surat Dinas, Biaya Dinas (SOP LTA), Hotel, & Pesawat.
     */
    public function ajukan_dinas($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row || (int) $row->is_locked !== 1) {
            return $this->jsonOut(['status' => false, 'message' => 'Pengajuan dinas, hotel, pesawat & biaya hanya tersedia setelah jadwal terkunci.'], 422);
        }

        $hariDinas = max(1, (int) ($this->input->post('hari_dinas') ?: Md_jadwal_instalasi::countHariDinas($row->tanggal_mulai, $row->tanggal_selesai)));
        $perluPesawat = (int) $this->input->post('perlu_pesawat') ? 1 : 0;
        $perluHotel = (int) $this->input->post('perlu_hotel') ? 1 : 0;
        $perluBagasi = (int) $this->input->post('perlu_bagasi') ? 1 : 0;

        $calc = Md_jadwal_instalasi::calculateSopBiayaDinas([
            'hari_dinas' => $hariDinas,
            'perlu_pesawat' => $perluPesawat,
            'pesawat_nominal' => $this->input->post('pesawat_nominal'),
            'perlu_hotel' => $perluHotel,
            'hotel_malam' => $this->input->post('hotel_malam'),
            'hotel_nominal' => $this->input->post('hotel_nominal'),
            'perlu_bagasi' => $perluBagasi,
            'biaya_darat' => $this->input->post('biaya_darat'),
            'biaya_bagasi' => $this->input->post('biaya_bagasi'),
            'biaya_uang_saku' => $this->input->post('biaya_uang_saku'),
            'biaya_pulsa' => $this->input->post('biaya_pulsa'),
            'biaya_transport_lokasi' => $this->input->post('biaya_transport_lokasi'),
            'biaya_lain' => $this->input->post('biaya_lain'),
        ]);

        $update = [
            'surat_dinas_status' => 'diajukan',
            'surat_dinas_diajukan_by' => $roles['uid'],
            'surat_dinas_diajukan_at' => date('Y-m-d H:i:s'),
            'surat_dinas_catatan_approval' => null,

            'perlu_pesawat' => $perluPesawat,
            'opsi_jadwal_pesawat' => $perluPesawat ? (trim((string) $this->input->post('opsi_jadwal_pesawat')) ?: null) : null,
            'pesawat_nominal' => $calc['pesawat_nominal'],
            'pesawat_lampiran' => $perluPesawat ? (trim((string) $this->input->post('pesawat_lampiran')) ?: null) : null,
            'pesawat_status' => $perluPesawat ? 'diajukan' : 'tidak_perlu',

            'perlu_hotel' => $perluHotel,
            'hotel_nama' => $perluHotel ? (trim((string) $this->input->post('hotel_nama')) ?: null) : null,
            'hotel_checkin' => $perluHotel ? (trim((string) $this->input->post('hotel_checkin')) ?: $row->tanggal_mulai) : null,
            'hotel_checkout' => $perluHotel ? (trim((string) $this->input->post('hotel_checkout')) ?: $row->tanggal_selesai) : null,
            'hotel_malam' => $calc['hotel_malam'],
            'hotel_nominal' => $calc['hotel_nominal'],
            'hotel_status' => $perluHotel ? 'diajukan' : 'tidak_perlu',

            'hari_dinas' => $calc['hari_dinas'],
            'biaya_darat' => $calc['biaya_darat'],
            'biaya_bagasi' => $calc['biaya_bagasi'],
            'biaya_uang_saku' => $calc['biaya_uang_saku'],
            'biaya_pulsa' => $calc['biaya_pulsa'],
            'biaya_transport_lokasi' => $calc['biaya_transport_lokasi'],
            'biaya_lain' => $calc['biaya_lain'],
            'estimasi_biaya' => $calc['total'],
            'akomodasi_status' => 'menunggu',
            'akomodasi_catatan' => trim((string) $this->input->post('akomodasi_catatan')) ?: $row->akomodasi_catatan,
            'updated_by' => $roles['uid'],
        ];

        $this->Md_jadwal_instalasi->update($id, $update);

        $summary = $row->kode_jadwal . ' (' . $row->nama_customer . ') - Total Est: Rp ' . number_format($calc['total'], 0, ',', '.');
        $this->notifyRole('head_tech', 'Mohon Approval Pengajuan Dinas Instalasi ' . $summary, $roles['uid']);
        $this->notifyRole('ga', 'Pengajuan Surat Dinas Instalasi ' . $summary . ($perluPesawat ? ' [+Pesawat]' : '') . ($perluHotel ? ' [+Hotel]' : ''), $roles['uid']);
        $this->notifyRole('accounting', 'Pengajuan Biaya Dinas, Hotel & Pesawat ' . $summary . ' - Mohon verifikasi akomodasi', $roles['uid']);
        $this->notifyChatOffice('Pengajuan Dinas & Biaya SOP ' . $summary . ($perluPesawat ? ' [+Pesawat]' : '') . ($perluHotel ? ' [+Hotel]' : '') . ' menunggu approval Atasan, GA & Accounting.', [$row->teknisi_id], $roles['uid']);

        $this->jsonOut(['status' => true, 'message' => 'Pengajuan Dinas, Biaya Dinas, Hotel & Pesawat berhasil dikirim untuk approval sesuai SOP.']);
    }

    /**
     * Approval Pengajuan Dinas oleh Head of Technician / Atasan sebelum GA menerbitkan Surat Dinas.
     */
    public function approve_dinas($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        if (!$roles['is_head_tech']) {
            return $this->jsonOut(['status' => false, 'message' => 'Hanya Head of Technician / Kepala Divisi yang berwenang menyetujui pengajuan dinas.'], 403);
        }
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }
        $decision = $this->input->post('decision'); // approve | reject
        $catatan = trim((string) $this->input->post('catatan')) ?: null;
        if (!in_array($decision, ['approve', 'reject'], true)) {
            return $this->jsonOut(['status' => false, 'message' => 'Keputusan tidak valid.'], 422);
        }
        if ($decision === 'reject' && !$catatan) {
            return $this->jsonOut(['status' => false, 'message' => 'Alasan penolakan/revisi wajib diisi.'], 422);
        }

        $newStatus = $decision === 'approve' ? 'disetujui_atasan' : 'ditolak';
        $this->Md_jadwal_instalasi->update($id, [
            'surat_dinas_status' => $newStatus,
            'surat_dinas_approved_by' => $roles['uid'],
            'surat_dinas_approved_at' => date('Y-m-d H:i:s'),
            'surat_dinas_catatan_approval' => $catatan,
            'updated_by' => $roles['uid'],
        ]);

        if ($decision === 'approve') {
            $this->notifyRole('ga', 'Pengajuan Dinas ' . $row->kode_jadwal . ' telah DISETUJUI Atasan. Mohon terbitkan Surat Dinas.', $roles['uid']);
            $this->notifyChatOffice('Pengajuan Dinas ' . $row->kode_jadwal . ' (' . $row->nama_customer . ') DISETUJUI Atasan. Mohon GA menerbitkan Surat Dinas.', [$row->teknisi_id], $roles['uid']);
        } elseif ($row->created_by) {
            $this->notifyUser($row->created_by, 'Pengajuan Dinas ' . $row->kode_jadwal . ' DITOLAK/REVISI: ' . $catatan, $roles['uid']);
            $this->notifyChatOffice('Pengajuan Dinas ' . $row->kode_jadwal . ' (' . $row->nama_customer . ') DITOLAK/REVISI: ' . $catatan, [$row->created_by], $roles['uid']);
        }

        $this->jsonOut(['status' => true, 'message' => $decision === 'approve' ? 'Pengajuan dinas disetujui. GA dinotifikasi untuk penerbitan surat dinas.' : 'Pengajuan dinas ditolak / dikembalikan untuk revisi.']);
    }

    /**
     * Penerbitan & Update Surat Dinas oleh GA.
     */
    public function update_ga($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        if (!$roles['is_ga']) {
            return $this->jsonOut(['status' => false, 'message' => 'Hanya General Affair (GA) yang dapat memproses surat dinas.'], 403);
        }
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }
        $status = $this->input->post('surat_dinas_status');
        if (!in_array($status, ['diproses', 'selesai'], true)) {
            return $this->jsonOut(['status' => false, 'message' => 'Status surat dinas GA tidak valid.'], 422);
        }
        $nomor = trim((string) $this->input->post('surat_dinas_nomor')) ?: null;
        $file = trim((string) $this->input->post('surat_dinas_file')) ?: $row->surat_dinas_file;

        $this->Md_jadwal_instalasi->update($id, [
            'surat_dinas_status' => $status,
            'surat_dinas_nomor' => $nomor,
            'surat_dinas_file' => $file,
            'surat_dinas_ga_by' => $roles['uid'],
            'surat_dinas_ga_at' => date('Y-m-d H:i:s'),
            'updated_by' => $roles['uid'],
        ]);

        if ($status === 'selesai') {
            $gaMsg = 'Surat Dinas ' . $row->kode_jadwal . ' (' . $row->nama_customer . ') telah TERBIT (No: ' . ($nomor ?: '-') . ').';
            if ($row->teknisi_id) {
                $this->notifyUser($row->teknisi_id, $gaMsg, $roles['uid']);
                $this->sendPreDepartureTaskNotif($row, $roles['uid']);
            }
            if ($row->created_by) {
                $this->notifyUser($row->created_by, $gaMsg, $roles['uid']);
            }
            $this->notifyChatOffice($gaMsg, [$row->teknisi_id, $row->created_by], $roles['uid']);
        }

        $this->jsonOut(['status' => true, 'message' => 'Status surat dinas GA berhasil diperbarui.']);
    }

    /**
     * Verifikasi Akomodasi (Hotel & Pesawat) & Rincian Biaya oleh Staff Accounting -> diteruskan ke Head of Accounting.
     */
    public function verify_akomodasi($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        if (!$roles['is_accounting']) {
            return $this->jsonOut(['status' => false, 'message' => 'Hanya Staff Accounting yang dapat memverifikasi akomodasi & pembiayaan.'], 403);
        }
        $row = $this->Md_jadwal_instalasi->getById($id);
        if (!$row) {
            return $this->jsonOut(['status' => false, 'message' => 'Data tidak ditemukan'], 404);
        }

        $calc = Md_jadwal_instalasi::calculateSopBiayaDinas([
            'hari_dinas' => $row->hari_dinas ?: 1,
            'perlu_pesawat' => $row->perlu_pesawat,
            'pesawat_nominal' => $this->input->post('pesawat_nominal') !== null ? $this->input->post('pesawat_nominal') : $row->pesawat_nominal,
            'perlu_hotel' => $row->perlu_hotel,
            'hotel_malam' => $row->hotel_malam,
            'hotel_nominal' => $this->input->post('hotel_nominal') !== null ? $this->input->post('hotel_nominal') : $row->hotel_nominal,
            'biaya_darat' => $this->input->post('biaya_darat') !== null ? $this->input->post('biaya_darat') : $row->biaya_darat,
            'biaya_bagasi' => $row->biaya_bagasi,
            'biaya_uang_saku' => $row->biaya_uang_saku,
            'biaya_pulsa' => $row->biaya_pulsa,
            'biaya_transport_lokasi' => $row->biaya_transport_lokasi,
            'biaya_lain' => $this->input->post('biaya_lain') !== null ? $this->input->post('biaya_lain') : $row->biaya_lain,
        ]);

        $pesawatKode = trim((string) $this->input->post('pesawat_kode_booking')) ?: $row->pesawat_kode_booking;
        $hotelKode = trim((string) $this->input->post('hotel_kode_booking')) ?: $row->hotel_kode_booking;
        $nextAccStatus = ($row->akomodasi_status === 'disetujui') ? 'disetujui' : 'verifikasi_acc';

        $update = [
            'pesawat_nominal' => $calc['pesawat_nominal'],
            'pesawat_kode_booking' => $pesawatKode,
            'pesawat_status' => $row->perlu_pesawat ? ($pesawatKode ? 'booked' : $row->pesawat_status) : 'tidak_perlu',
            'hotel_nominal' => $calc['hotel_nominal'],
            'hotel_kode_booking' => $hotelKode,
            'hotel_status' => $row->perlu_hotel ? ($hotelKode ? 'booked' : $row->hotel_status) : 'tidak_perlu',
            'biaya_darat' => $calc['biaya_darat'],
            'biaya_lain' => $calc['biaya_lain'],
            'estimasi_biaya' => $calc['total'],
            'akomodasi_status' => $nextAccStatus,
            'akomodasi_catatan' => trim((string) $this->input->post('akomodasi_catatan')) ?: $row->akomodasi_catatan,
            'akomodasi_verified_by' => $roles['uid'],
            'akomodasi_verified_at' => date('Y-m-d H:i:s'),
            'updated_by' => $roles['uid'],
        ];
        $this->Md_jadwal_instalasi->update($id, $update);

        if ($nextAccStatus === 'verifikasi_acc') {
            $accMsg = 'Accounting telah memverifikasi akomodasi & biaya ' . $row->kode_jadwal . ' (' . $row->nama_customer . ') sebesar Rp ' . number_format($calc['total'], 0, ',', '.') . '. Mohon Approval Final Head of Accounting.';
            $this->notifyRole('head_accounting', $accMsg, $roles['uid']);
            $this->notifyChatOffice($accMsg, [$row->teknisi_id], $roles['uid']);
        }

        $this->jsonOut(['status' => true, 'message' => 'Verifikasi akomodasi & pembiayaan berhasil disimpan. Diteruskan ke Head of Accounting untuk approval final.']);
    }

    /**
     * Approval Final Biaya Dinas, Hotel & Pesawat oleh Head of Accounting & Tax / Eksekutif.
     */
    public function approve_biaya($id)
    {
        grantAccessFor('all');
        $roles = $this->getRoleFlags();
        if (!$roles['is_head_accounting']) {
            return $this->jsonOut(['status' => false, 'message' => 'Hanya Head of Accounting & Tax / Eksekutif yang berwenang menyetujui final biaya dinas.'], 403);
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
        $update = [
            'akomodasi_status' => $decision === 'approve' ? 'disetujui' : 'ditolak',
            'biaya_approved_by' => $roles['uid'],
            'biaya_approved_at' => $now,
            'biaya_approval_catatan' => $catatan,
            'updated_by' => $roles['uid'],
        ];
        if ($row->perlu_pesawat) {
            $update['pesawat_status'] = $decision === 'approve'
                ? ($row->pesawat_kode_booking ? 'booked' : 'disetujui')
                : 'ditolak';
            $update['pesawat_approved_by'] = $roles['uid'];
            $update['pesawat_approved_at'] = $now;
        }
        if ($row->perlu_hotel) {
            $update['hotel_status'] = $decision === 'approve'
                ? ($row->hotel_kode_booking ? 'booked' : 'disetujui')
                : 'ditolak';
            $update['hotel_approved_by'] = $roles['uid'];
            $update['hotel_approved_at'] = $now;
        }

        $this->Md_jadwal_instalasi->update($id, $update);

        $statusTxt = $decision === 'approve' ? 'DISETUJUI' : 'DITOLAK/REVISI';
        $msg = 'Biaya Dinas, Hotel & Pesawat ' . $row->kode_jadwal . ' (' . $row->nama_customer . ') ' . $statusTxt . ($catatan ? ': ' . $catatan : '');
        $this->notifyRole('accounting', $msg, $roles['uid']);
        if ($row->teknisi_id) {
            $this->notifyUser($row->teknisi_id, $msg, $roles['uid']);
            if ($decision === 'approve' && empty($row->ceklis_filled_at)) {
                $this->sendPreDepartureTaskNotif($row, $roles['uid']);
            }
        }
        if ($row->created_by) {
            $this->notifyUser($row->created_by, $msg, $roles['uid']);
        }
        $this->notifyChatOffice($msg, [$row->teknisi_id, $row->created_by], $roles['uid']);

        $this->jsonOut(['status' => true, 'message' => 'Approval final biaya dinas (' . $statusTxt . ') berhasil disimpan.']);
    }

    private function sendPreDepartureTaskNotif($row, $senderId)
    {
        if (!$row || empty($row->teknisi_id)) {
            return;
        }
        $tgl = $row->tanggal_mulai ? date('d/m/Y', strtotime($row->tanggal_mulai)) : '-';
        $msg = 'TUGAS PRA-KEBERANGKATAN ' . $row->kode_jadwal . ' (' . $row->nama_customer . ' - ' . ($row->kota ?: '-') . ', tgl ' . $tgl . ', Unit: ' . $row->unit_instalasi . '). Sebelum berangkat, wajib isi Form Ceklis Kesiapan di sistem (Toolkit, Dokumen Instalasi, BAST, dan Kondisi Prima).';
        $this->Md_jadwal_instalasi->update($row->id, ['notif_berangkat_sent_at' => date('Y-m-d H:i:s')]);
        $this->notifyUser($row->teknisi_id, $msg, $senderId);
        $this->notifyChatOffice($msg, [$row->teknisi_id], $senderId);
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
        $readyMsg = 'SIAP BERANGKAT — ' . $namaTeknisi . ' telah melengkapi Ceklis Pra-Keberangkatan ' . $row->kode_jadwal . ' (' . $row->nama_customer . '): Toolkit, Dokumen Instalasi, BAST & Kondisi Prima OK.' . ($catatan ? ' Catatan: ' . $catatan : '');
        $this->notifyRole('head_tech', $readyMsg, $roles['uid']);
        $this->notifyRole('ga', $readyMsg, $roles['uid']);
        if ($row->created_by) {
            $this->notifyUser($row->created_by, $readyMsg, $roles['uid']);
        }
        $this->notifyChatOffice($readyMsg, [$row->teknisi_id, $row->created_by], $roles['uid']);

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

        $msg = 'Jadwal Instalasi ' . $row->kode_jadwal . ' (' . $row->nama_customer . ') DIBATALKAN: ' . $alasan;
        if ($row->teknisi_id) {
            $this->notifyUser($row->teknisi_id, $msg, $roles['uid']);
        }
        if ((int) $row->is_locked === 1) {
            $this->notifyRole('ga', $msg, $roles['uid']);
            $this->notifyRole('accounting', $msg, $roles['uid']);
        }
        $this->notifyChatOffice($msg, [$row->teknisi_id], $roles['uid']);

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

        $uploadDir = FCPATH . 'uploads/jadwal_instalasi/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }

        $config = [
            'upload_path' => $uploadDir,
            'allowed_types' => 'jpg|jpeg|png|pdf',
            'max_size' => 10240,
            'encrypt_name' => true,
        ];
        $this->load->library('upload', $config);

        if (!$this->upload->do_upload('dokumentasi')) {
            return $this->jsonOut(['status' => false, 'message' => strip_tags($this->upload->display_errors())], 422);
        }

        $fileData = $this->upload->data();
        $update = [
            'dokumentasi' => 'uploads/jadwal_instalasi/' . $fileData['file_name'],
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
            $doneMsg = 'Instalasi ' . $updated->kode_jadwal . ' (' . $updated->nama_customer . ') SELESAI & dokumentasi telah diunggah.';
            if ($updated->created_by) {
                $this->notifyUser($updated->created_by, $doneMsg, $roles['uid']);
            }
            $this->notifyRole('accounting', $doneMsg, $roles['uid']);
            $this->notifyChatOffice($doneMsg, [$updated->teknisi_id, $updated->created_by], $roles['uid']);
        }

        $this->jsonOut(['status' => true, 'message' => 'Dokumentasi instalasi berhasil diunggah.', 'data' => $updated]);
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
            'No', 'Kode', 'Jenis PO', 'No PO', 'Tanggal Mulai', 'Tanggal Selesai', 'Hari Dinas',
            'Teknisi', 'Nama Customer', 'Alamat Customer', 'Kota/Provinsi', 'Unit Instalasi',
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
            $sheet->setCellValue('M' . $rNum, strtoupper($r->status));
            $sheet->setCellValue('N' . $rNum, strtoupper($r->surat_dinas_status));
            $sheet->setCellValue('O' . $rNum, $r->surat_dinas_nomor ?: '-');
            $sheet->setCellValue('P' . $rNum, $pesawatInfo);
            $sheet->setCellValue('Q' . $rNum, $hotelInfo);
            $sheet->setCellValue('R' . $rNum, strtoupper($r->akomodasi_status));
            $sheet->setCellValue('S' . $rNum, (float) ($r->estimasi_biaya ?: 0));
            $sheet->setCellValue('T' . $rNum, !empty($r->ceklis_filled_at) ? ('SIAP BERANGKAT (' . $r->ceklis_filled_at . ')') : 'BELUM DIISI');
            $sheet->setCellValue('U' . $rNum, $r->dokumentasi ? base_url($r->dokumentasi) : 'Belum ada');
            $rNum++;
        }

        foreach (range('A', 'U') as $c) {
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
