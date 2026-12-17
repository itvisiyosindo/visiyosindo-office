<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Request_fitur_it extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_request_fitur_it');
    }

    private function requireLogin()
    {
        $uid = function_exists('sessPenggunaId') ? (int) sessPenggunaId() : 0;
        if ($uid <= 0) {
            redirect(base_url('auth'));
            exit;
        }
        return $uid;
    }

    private function canEdit($row, $uid)
    {
        if (!$row) {
            return false;
        }
        if (function_exists('isAdmin') && isAdmin()) {
            return true;
        }
        return (int) $row->created_by === (int) $uid
            && in_array((string) $row->status, ['baru', 'diskusi'], true);
    }

    private function canDelete($row, $uid)
    {
        if (!$row) {
            return false;
        }
        if (function_exists('isAdmin') && isAdmin()) {
            return true;
        }
        return (int) $row->created_by === (int) $uid
            && (string) $row->status === 'baru';
    }

    public function index()
    {
        $uid = $this->requireLogin();
        $isIt = function_exists('isAdmin') && isAdmin();

        $status = trim((string) $this->input->get('status', true));
        $q      = trim((string) $this->input->get('q', true));
        $mine   = (int) $this->input->get('mine', true) === 1;
        $openId = (int) $this->input->get('open', true);

        $filters = [
            'status'       => $status,
            'q'            => $q,
            'only_user_id' => $mine ? $uid : 0,
        ];

        $requests = $this->md_request_fitur_it->getList($filters);
        $counts   = $this->md_request_fitur_it->getStatusCounts();
        $users    = $this->md_request_fitur_it->getActiveUsers();

        $userMap = [];
        foreach ($users as $u) {
            $userMap[(int) $u->pengguna_id] = trim((string) $u->nama);
        }

        // Kumpulkan ID pihak terkait yang mungkin sudah tidak aktif agar namanya tetap tampil
        $missingIds = [];
        foreach ($requests as $r) {
            foreach (Md_request_fitur_it::normalizeRelatedIds($r->pihak_terkait_ids ?? '') as $pid) {
                if (!isset($userMap[$pid])) {
                    $missingIds[$pid] = $pid;
                }
            }
        }
        if (!empty($missingIds)) {
            $extraRows = $this->db->select('pengguna_id, nama')->from('pengguna')->where_in('pengguna_id', array_values($missingIds))->get()->result();
            foreach ((array) $extraRows as $er) {
                $userMap[(int) $er->pengguna_id] = trim((string) $er->nama);
            }
        }

        $promptMap = [];
        foreach ($requests as $r) {
            $relIds = Md_request_fitur_it::normalizeRelatedIds($r->pihak_terkait_ids ?? '');
            $relNames = [];
            foreach ($relIds as $pid) {
                if (!empty($userMap[$pid])) {
                    $relNames[] = $userMap[$pid];
                }
            }
            $r->pihak_terkait_list = $relIds;
            $r->pihak_terkait_names = $relNames;
            $r->pihak_terkait_nama = implode(', ', $relNames);

            if ($isIt) {
                $promptMap[(int) $r->id] = Md_request_fitur_it::formatPrompt($r);
            }
        }

        $page_data = [
            'switch'     => 'home',
            'page_name'  => 'v_request_fitur_it',
            'page_title' => 'Minta Fitur ke IT',
            'page_desc'  => 'Form pengajuan fitur / alur sistem ke tim IT',
            'requests'   => $requests,
            'users'      => $users,
            'prompt_map' => $promptMap,
            'counts'     => $counts,
            'filter_status' => $status,
            'filter_q'      => $q,
            'filter_mine'   => $mine,
            'open_id'       => $openId,
            'current_uid'   => $uid,
            'is_it'         => $isIt,
        ];

        $this->load->view('index', $page_data);
    }

    public function save()
    {
        $uid  = $this->requireLogin();
        $nama = function_exists('sessNama') ? trim((string) sessNama()) : '';

        $id          = (int) $this->input->post('id', true);
        $namaFitur   = trim((string) $this->input->post('nama_fitur', true));
        $tujuan      = trim((string) $this->input->post('tujuan', true));
        $role        = trim((string) $this->input->post('role_pengguna', true));
        $pihakIds    = Md_request_fitur_it::normalizeRelatedIds($this->input->post('pihak_terkait_ids', true));
        $alur        = trim((string) $this->input->post('alur_sistem', true));
        $dataInput   = trim((string) $this->input->post('data_input', true));
        $dataOutput  = trim((string) $this->input->post('data_output', true));
        $aturan      = trim((string) $this->input->post('aturan_khusus', true));
        $integrasi   = trim((string) $this->input->post('integrasi_referensi', true));
        $linkDrive   = Md_request_fitur_it::normalizeDriveUrl($this->input->post('link_drive', true));
        $prioritas   = trim((string) $this->input->post('prioritas', true));

        if ($linkDrive === null) {
            $this->session->set_flashdata('req_it_error', 'Format Link Google Drive tidak valid. Gunakan URL http:// atau https://.');
            redirect(base_url('request_fitur_it'));
            return;
        }

        if (!in_array($prioritas, Md_request_fitur_it::ALLOWED_PRIORITAS, true)) {
            $prioritas = 'normal';
        }

        if ($namaFitur === '' || $tujuan === '' || $role === '' || $alur === '' || $dataInput === '') {
            $this->session->set_flashdata('req_it_error', 'Nama Fitur, Tujuan, Pengguna (Role), Alur Sistem, dan Data Input wajib diisi.');
            redirect(base_url('request_fitur_it'));
            return;
        }

        $payload = [
            'nama_fitur'          => mb_substr($namaFitur, 0, 200),
            'tujuan'              => $tujuan,
            'role_pengguna'       => mb_substr($role, 0, 255),
            'pihak_terkait_ids'   => !empty($pihakIds) ? implode(',', $pihakIds) : null,
            'alur_sistem'         => $alur,
            'data_input'          => $dataInput,
            'data_output'         => $dataOutput !== '' ? $dataOutput : null,
            'aturan_khusus'       => $aturan !== '' ? $aturan : null,
            'integrasi_referensi' => $integrasi !== '' ? $integrasi : null,
            'link_drive'          => $linkDrive !== '' ? $linkDrive : null,
            'prioritas'           => $prioritas,
            'updated_by'          => $uid,
        ];

        if ($id > 0) {
            $existing = $this->md_request_fitur_it->getById($id);
            if (!$this->canEdit($existing, $uid)) {
                $this->session->set_flashdata('req_it_error', 'Anda tidak memiliki izin mengubah pengajuan ini.');
                redirect(base_url('request_fitur_it'));
                return;
            }
            $this->md_request_fitur_it->updateRequest($id, $payload);
            $this->session->set_flashdata('req_it_success', 'Pengajuan fitur berhasil diperbarui.');
            redirect(base_url('request_fitur_it'));
            return;
        }

        $payload['status']          = 'baru';
        $payload['created_by']      = $uid;
        $payload['created_by_nama'] = $nama;

        $newId = $this->md_request_fitur_it->insertRequest($payload);

        // Kirim notifikasi ke grup WA (dan otomatis mirror ke Internal Chat) Visi Yosindo Medical
        if ($newId > 0 && function_exists('sendWaGroup')) {
            try {
                $savedRow = $this->md_request_fitur_it->getById($newId);
                if ($savedRow) {
                    $pemohon = trim((string) ($savedRow->pemohon_nama ?: $savedRow->created_by_nama ?: $nama ?: '-'));
                    $divisi  = trim((string) ($savedRow->pemohon_divisi ?? ''));
                    $pemohonLabel = $divisi !== '' ? "{$pemohon} ({$divisi})" : $pemohon;
                    $tujuanRingkas = mb_substr(preg_replace('/\s+/', ' ', trim((string) $savedRow->tujuan)), 0, 220);

                    $pihakNames = $this->md_request_fitur_it->getUserNamesByIds($savedRow->pihak_terkait_ids ?? '');

                    $pesanWa = "*[REQUEST FITUR IT BARU]* 💡\n\n"
                        . "🔖 *Kode:* {$savedRow->kode_request}\n"
                        . "📌 *Fitur:* {$savedRow->nama_fitur}\n"
                        . "👤 *Pemohon:* {$pemohonLabel}\n"
                        . "👥 *Role Pengguna:* {$savedRow->role_pengguna}\n";
                    if (!empty($pihakNames)) {
                        $pesanWa .= "🤝 *Pihak Terkait:* " . implode(', ', $pihakNames) . "\n";
                    }
                    $pesanWa .= "⚡ *Prioritas:* " . strtoupper((string) $savedRow->prioritas) . "\n"
                        . "🎯 *Tujuan:* {$tujuanRingkas}";
                    if (!empty($savedRow->link_drive)) {
                        $pesanWa .= "\n📎 *Google Drive:* {$savedRow->link_drive}";
                    }
                    $pesanWa .= "\n\n🔗 *Lihat di Office:* https://office.visiyosindo.id/request_fitur_it?open={$newId}";

                    @sendWaGroup([
                        'devId'     => function_exists('hostWa') ? hostWa('2') : '',
                        'penerima'  => 'Visi Yosindo Medical',
                        'pesan'     => $pesanWa,
                        'immediate' => true,
                    ]);
                }
            } catch (\Throwable $e) {
            }
        }

        $this->session->set_flashdata('req_it_success', 'Pengajuan fitur ke IT berhasil dikirim.');
        redirect(base_url('request_fitur_it'));
    }

    public function update_status()
    {
        $uid = $this->requireLogin();
        if (!(function_exists('isAdmin') && isAdmin())) {
            $this->session->set_flashdata('req_it_error', 'Hanya Tim IT / Administrator yang dapat mengubah status.');
            redirect(base_url('request_fitur_it'));
            return;
        }

        $id        = (int) $this->input->post('id', true);
        $status    = trim((string) $this->input->post('status', true));
        $catatanIt = trim((string) $this->input->post('catatan_it', true));

        if ($id <= 0 || !in_array($status, Md_request_fitur_it::ALLOWED_STATUS, true)) {
            $this->session->set_flashdata('req_it_error', 'Status tidak valid.');
            redirect(base_url('request_fitur_it'));
            return;
        }

        $this->md_request_fitur_it->updateRequest($id, [
            'status'     => $status,
            'catatan_it' => $catatanIt !== '' ? $catatanIt : null,
            'updated_by' => $uid,
        ]);

        $this->session->set_flashdata('req_it_success', 'Status pengajuan berhasil diperbarui.');
        redirect(base_url('request_fitur_it?open=' . $id));
    }

    public function delete($id = 0)
    {
        $uid = $this->requireLogin();
        $id  = (int) $id;
        $row = $this->md_request_fitur_it->getById($id);

        if (!$this->canDelete($row, $uid)) {
            $this->session->set_flashdata('req_it_error', 'Anda tidak memiliki izin menghapus pengajuan ini.');
            redirect(base_url('request_fitur_it'));
            return;
        }

        $this->md_request_fitur_it->softDelete($id, $uid);
        $this->session->set_flashdata('req_it_success', 'Pengajuan fitur berhasil dihapus.');
        redirect(base_url('request_fitur_it'));
    }
}
