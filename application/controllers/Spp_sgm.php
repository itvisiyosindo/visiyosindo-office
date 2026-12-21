<?php
defined('BASEPATH') or exit('No direct script access allowed');

use Mpdf\Mpdf;

class Spp_sgm extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_spp_sgm');
    }

    private function _roleFlags()
    {
        return [
            'is_admin'      => function_exists('isAdmin') && isAdmin(),
            'is_sgm'        => function_exists('isSgmUser') && isSgmUser(),
            'is_sinta'      => function_exists('isSintaKartika') && isSintaKartika(),
            'is_sgm_head'   => function_exists('isSgmHead') && isSgmHead(),
            'is_accounting' => function_exists('isMeilinaSafitri') && isMeilinaSafitri(),
            'is_direktur'   => function_exists('isBobAriyos') && isBobAriyos(),
        ];
    }

    private function _requireAccess()
    {
        $uid = function_exists('sessPenggunaId') ? (int) sessPenggunaId() : 0;
        if ($uid <= 0) {
            if ($this->input->is_ajax_request()) {
                $this->output->set_status_header(401);
                ajaxReturnDie('error', 'Sesi login telah habis. Silakan login ulang.');
            }
            redirect(base_url('auth'));
            exit;
        }
        if (!(function_exists('canAccessSppSgm') && canAccessSppSgm())) {
            if ($this->input->is_ajax_request()) {
                $this->output->set_status_header(403);
                ajaxReturnDie('error', 'Akses ditolak. Fitur ini hanya untuk karyawan SGM dan pihak terkait.');
            }
            $this->session->set_flashdata('error', 'Akses ditolak. Fitur SPP Khusus SGM hanya dapat diakses oleh SGM dan pihak terkait.');
            redirect(base_url('dashboard'));
            exit;
        }
        return $uid;
    }

    private function _requirePost($ajax = false)
    {
        if (strtoupper((string) $this->input->method()) !== 'POST') {
            if ($ajax || $this->input->is_ajax_request()) {
                $this->output->set_status_header(405);
                ajaxReturnDie('error', 'Metode request tidak valid.');
            }
            redirect(base_url('spp_sgm'));
            exit;
        }
    }

    private function _deleteLampiranFile($fileName)
    {
        $fileName = basename(trim((string) $fileName));
        if ($fileName === '' || $fileName === 'index.html') {
            return;
        }
        $baseDir = realpath(FCPATH . 'uploads/spp_sgm');
        $target  = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . $fileName) : false;
        if ($baseDir && $target && strpos($target, $baseDir) === 0 && is_file($target)) {
            @unlink($target);
        }
    }

    private function _resolveSwitch()
    {
        $from = trim((string) $this->input->get('from', TRUE));
        if ($from === 'accounting') {
            $this->session->set_userdata('spp_sgm_nav', 'accounting');
            return 'accounting';
        }
        if ($from === 'helpdesk') {
            $this->session->unset_userdata('spp_sgm_nav');
            return 'helpdesk';
        }
        return $this->session->userdata('spp_sgm_nav') === 'accounting' ? 'accounting' : 'helpdesk';
    }

    private function _canViewAll(array $roles)
    {
        return !empty($roles['is_admin']) || !empty($roles['is_sinta']) || !empty($roles['is_accounting']) || !empty($roles['is_direktur']);
    }

    private function _canViewRecord($spp, $uid, array $roles)
    {
        if (!$spp) {
            return false;
        }
        if ($this->_canViewAll($roles)) {
            return true;
        }
        return (int) $spp->created_by === (int) $uid;
    }

    // =========================================================================
    // VIEWS: LIST, CREATE, EDIT/REVISI, DETAIL
    // =========================================================================

    public function index()
    {
        $uid   = $this->_requireAccess();
        if (!(function_exists('canAccessSppSgmPersetujuan') && canAccessSppSgmPersetujuan())) {
            $this->session->set_flashdata('error', 'Menu Persetujuan SPP Khusus SGM hanya dapat diakses oleh Sinta Kartika, Meilina Safitri, dan Bob Ariyos.');
            redirect((function_exists('canCreateSppSgm') && canCreateSppSgm()) ? base_url('spp_sgm/create') : base_url('dashboard'));
            return;
        }
        $roles = $this->_roleFlags();
        $canViewAll = $this->_canViewAll($roles);

        $status = trim((string) $this->input->get('status', TRUE));
        $tahun  = (int) $this->input->get('tahun', TRUE);
        $q      = trim((string) $this->input->get('q', TRUE));
        $mine   = (int) $this->input->get('mine', TRUE) === 1;

        $onlyUid = (!$canViewAll || $mine) ? $uid : 0;

        $rows   = $this->md_spp_sgm->getList([
            'status'       => $status,
            'tahun'        => $tahun,
            'q'            => $q,
            'only_user_id' => $onlyUid,
        ]);
        $counts = $this->md_spp_sgm->getStatusCounts($onlyUid, $tahun);

        $page_data = [
            'switch'        => $this->_resolveSwitch(),
            'page_name'     => 'spp_sgm/v_list_spp_sgm',
            'page_title'    => 'Pengajuan SPP Khusus SGM',
            'page_desc'     => 'Surat Permintaan Pembayaran PT. Sumpah Gajah Mada',
            'rows'          => $rows,
            'counts'        => $counts,
            'roles'         => $roles,
            'can_create'    => function_exists('canCreateSppSgm') && canCreateSppSgm(),
            'can_view_all'  => $canViewAll,
            'current_uid'   => $uid,
            'filter_status' => $status,
            'filter_tahun'  => $tahun,
            'filter_q'      => $q,
            'filter_mine'   => $mine,
        ];
        $this->load->view('index', $page_data);
    }

    public function create()
    {
        $uid = $this->_requireAccess();
        if (!(function_exists('canCreateSppSgm') && canCreateSppSgm())) {
            $this->session->set_flashdata('error', 'Hanya karyawan SGM yang dapat membuat pengajuan SPP SGM.');
            redirect(base_url('spp_sgm'));
            return;
        }

        $user = $this->md_spp_sgm->findUserById($uid);
        $page_data = [
            'switch'                 => $this->_resolveSwitch(),
            'page_name'              => 'spp_sgm/v_form_spp_sgm',
            'page_title'             => 'Ajukan SPP Khusus SGM',
            'page_desc'              => 'Form pengajuan Surat Permintaan Pembayaran PT. Sumpah Gajah Mada',
            'mode'                   => 'create',
            'spp'                    => null,
            'items'                  => [],
            'currentUser'            => $user,
            'can_access_persetujuan' => function_exists('canAccessSppSgmPersetujuan') && canAccessSppSgmPersetujuan(),
        ];
        $this->load->view('index', $page_data);
    }

    public function edit($id = 0)
    {
        $uid   = $this->_requireAccess();
        $roles = $this->_roleFlags();
        $spp   = $this->md_spp_sgm->getById((int) $id);
        if (!$spp) {
            show_404();
            return;
        }
        if (!Md_spp_sgm::canRevise($spp->status, $spp->created_by, $uid, $roles['is_admin'])) {
            $this->session->set_flashdata('error', 'Pengajuan SPP ini tidak dapat diubah pada status saat ini.');
            redirect(base_url('spp_sgm/detail/' . (int) $spp->id));
            return;
        }

        $page_data = [
            'switch'                 => $this->_resolveSwitch(),
            'page_name'              => 'spp_sgm/v_form_spp_sgm',
            'page_title'             => ($spp->status === Md_spp_sgm::STATUS_DITOLAK ? 'Revisi & Ajukan Ulang SPP SGM' : 'Edit Pengajuan SPP SGM'),
            'page_desc'              => 'No. SPP: ' . $spp->no_spp,
            'mode'                   => 'edit',
            'spp'                    => $spp,
            'items'                  => $this->md_spp_sgm->getItems($spp->id),
            'currentUser'            => $this->md_spp_sgm->findUserById($spp->created_by ?: $uid),
            'can_access_persetujuan' => function_exists('canAccessSppSgmPersetujuan') && canAccessSppSgmPersetujuan(),
        ];
        $this->load->view('index', $page_data);
    }

    public function detail($id = 0)
    {
        $uid   = $this->_requireAccess();
        $roles = $this->_roleFlags();
        $spp   = $this->md_spp_sgm->getById((int) $id);
        if (!$spp) {
            show_404();
            return;
        }
        if (!$this->_canViewRecord($spp, $uid, $roles)) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses untuk melihat pengajuan SPP ini.');
            redirect(base_url('spp_sgm'));
            return;
        }

        $approveCheck = Md_spp_sgm::canApprove($spp->status, $roles);
        $canRevise    = Md_spp_sgm::canRevise($spp->status, $spp->created_by, $uid, $roles['is_admin']);
        $riwayat      = [];
        if (!empty($spp->riwayat_json)) {
            $dec = json_decode($spp->riwayat_json, true);
            if (is_array($dec)) {
                $riwayat = $dec;
            }
        }

        $page_data = [
            'switch'                 => $this->_resolveSwitch(),
            'page_name'              => 'spp_sgm/v_detail_spp_sgm',
            'page_title'             => 'Detail SPP Khusus SGM',
            'page_desc'              => 'No. SPP: ' . $spp->no_spp,
            'spp'                    => $spp,
            'items'                  => $this->md_spp_sgm->getItems($spp->id),
            'riwayat'                => $riwayat,
            'roles'                  => $roles,
            'approve_check'          => $approveCheck,
            'can_revise'             => $canRevise,
            'can_delete'             => $canRevise,
            'can_access_persetujuan' => function_exists('canAccessSppSgmPersetujuan') && canAccessSppSgmPersetujuan(),
            'current_uid'            => $uid,
        ];
        $this->load->view('index', $page_data);
    }

    // =========================================================================
    // WRITE ACTIONS: STORE, UPDATE/REVISI, APPROVE, REJECT, DELETE
    // =========================================================================

    public function store()
    {
        $uid = $this->_requireAccess();
        $this->_requirePost(false);
        if (!(function_exists('canCreateSppSgm') && canCreateSppSgm())) {
            $this->session->set_flashdata('error', 'Hanya karyawan SGM yang dapat mengajukan SPP SGM.');
            redirect(base_url('spp_sgm'));
            return;
        }

        $parsed = $this->_validateFormInput();
        if ($parsed['error'] !== null) {
            $this->session->set_flashdata('error', $parsed['error']);
            redirect(base_url('spp_sgm/create'));
            return;
        }

        $upload = $this->_handleLampiranUpload();
        if ($upload['error'] !== null) {
            $this->session->set_flashdata('error', $upload['error']);
            redirect(base_url('spp_sgm/create'));
            return;
        }

        $user    = $this->md_spp_sgm->findUserById($uid);
        $nama    = $user && !empty($user->nama) ? trim($user->nama) : trim((string) sessNama());
        $jabatan = $user && !empty($user->jabatan) ? trim($user->jabatan) : 'Karyawan SGM';
        $now     = date('Y-m-d H:i:s');

        $riwayat = Md_spp_sgm::appendRiwayat('', [
            'aksi'    => 'diajukan',
            'tahap'   => 'pengajuan',
            'oleh'    => $nama,
            'jabatan' => $jabatan,
            'waktu'   => $now,
            'catatan' => 'Pengajuan SPP baru dibuat, menunggu persetujuan Accounting.',
        ]);

        $header = [
            'tanggal_pembayaran' => $parsed['tanggal_pembayaran'],
            'keterangan'         => $parsed['summary'],
            'total_nominal'      => $parsed['total_nominal'],
            'terbilang'          => $parsed['terbilang'],
            'nama_bank'          => $parsed['nama_bank'],
            'no_rekening'        => $parsed['no_rekening'],
            'atas_nama'          => $parsed['atas_nama'],
            'lokasi_pengajuan'   => $parsed['lokasi_pengajuan'],
            'tanggal_pengajuan'  => $parsed['tanggal_pengajuan'],
            'lampiran_file'      => $upload['file_path'],
            'lampiran_nama'      => $upload['file_name'],
            'lampiran_link'      => $parsed['lampiran_link'] !== '' ? $parsed['lampiran_link'] : null,
            'status'             => Md_spp_sgm::STATUS_MENUNGGU_ACCOUNTING,
            'ttd_accounting'     => 0,
            'ttd_direktur'       => 0,
            'revisi_ke'          => 0,
            'riwayat_json'       => $riwayat,
            'created_by'         => $uid,
            'created_by_nama'    => $nama,
            'created_by_jabatan' => $jabatan,
        ];

        $newId = $this->md_spp_sgm->insertSpp($header, $parsed['items']);
        if ($newId <= 0) {
            if (!empty($upload['file_path'])) {
                $this->_deleteLampiranFile($upload['file_path']);
            }
            $this->session->set_flashdata('error', 'Gagal menyimpan pengajuan SPP SGM. Silakan coba lagi.');
            redirect(base_url('spp_sgm/create'));
            return;
        }

        $saved = $this->md_spp_sgm->getById($newId);
        if ($saved) {
            addLog('Pengajuan SPP SGM', 'Mengajukan SPP SGM No: ' . $saved->no_spp . ' sebesar ' . Md_spp_sgm::formatRupiah($saved->total_nominal));
            $this->_notifyAccounting($saved, false);
        }

        $this->session->set_flashdata('success', 'Pengajuan SPP SGM berhasil dikirim (' . ($saved ? $saved->no_spp : '#' . $newId) . ') dan menunggu persetujuan Accounting.');
        redirect(base_url('spp_sgm/detail/' . $newId));
    }

    public function update($id = 0)
    {
        $uid   = $this->_requireAccess();
        $this->_requirePost(false);
        $roles = $this->_roleFlags();
        $spp   = $this->md_spp_sgm->getById((int) $id);
        if (!$spp) {
            show_404();
            return;
        }
        if (!Md_spp_sgm::canRevise($spp->status, $spp->created_by, $uid, $roles['is_admin'])) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki izin mengubah pengajuan SPP ini.');
            redirect(base_url('spp_sgm/detail/' . (int) $spp->id));
            return;
        }

        $parsed = $this->_validateFormInput();
        if ($parsed['error'] !== null) {
            $this->session->set_flashdata('error', $parsed['error']);
            redirect(base_url('spp_sgm/edit/' . (int) $spp->id));
            return;
        }

        $upload = $this->_handleLampiranUpload();
        if ($upload['error'] !== null) {
            $this->session->set_flashdata('error', $upload['error']);
            redirect(base_url('spp_sgm/edit/' . (int) $spp->id));
            return;
        }

        $user     = $this->md_spp_sgm->findUserById($uid);
        $actor    = $user && !empty($user->nama) ? trim($user->nama) : trim((string) sessNama());
        $isRevisi = ($spp->status === Md_spp_sgm::STATUS_DITOLAK);
        $revisiKe = $isRevisi ? ((int) $spp->revisi_ke + 1) : (int) $spp->revisi_ke;

        $riwayat = Md_spp_sgm::appendRiwayat($spp->riwayat_json, [
            'aksi'    => $isRevisi ? 'revisi_ajukan_ulang' : 'diperbarui',
            'tahap'   => 'pengajuan',
            'oleh'    => $actor,
            'jabatan' => $user ? trim((string) $user->jabatan) : '',
            'waktu'   => date('Y-m-d H:i:s'),
            'catatan' => $isRevisi
                ? 'Pengajuan direvisi (Revisi ke-' . $revisiKe . ') dan diajukan ulang ke Accounting.'
                : 'Data pengajuan SPP diperbarui sebelum verifikasi Accounting.',
        ]);

        $lampiranFile = $upload['file_path'] !== null ? $upload['file_path'] : $spp->lampiran_file;
        $lampiranNama = $upload['file_name'] !== null ? $upload['file_name'] : $spp->lampiran_nama;

        $header = [
            'tanggal_pembayaran' => $parsed['tanggal_pembayaran'],
            'keterangan'         => $parsed['summary'],
            'total_nominal'      => $parsed['total_nominal'],
            'terbilang'          => $parsed['terbilang'],
            'nama_bank'          => $parsed['nama_bank'],
            'no_rekening'        => $parsed['no_rekening'],
            'atas_nama'          => $parsed['atas_nama'],
            'lokasi_pengajuan'   => $parsed['lokasi_pengajuan'],
            'tanggal_pengajuan'  => $parsed['tanggal_pengajuan'],
            'lampiran_file'      => $lampiranFile,
            'lampiran_nama'      => $lampiranNama,
            'lampiran_link'      => $parsed['lampiran_link'] !== '' ? $parsed['lampiran_link'] : null,
            'status'             => Md_spp_sgm::STATUS_MENUNGGU_ACCOUNTING,
            'ttd_accounting'     => 0,
            'accounting_by'      => null,
            'accounting_by_name' => null,
            'accounting_at'      => null,
            'catatan_accounting' => null,
            'ttd_direktur'       => 0,
            'direktur_by'        => null,
            'direktur_by_name'   => null,
            'direktur_at'        => null,
            'catatan_direktur'   => null,
            'alasan_penolakan'   => null,
            'rejected_stage'     => null,
            'rejected_by'        => null,
            'rejected_by_name'   => null,
            'rejected_at'        => null,
            'revisi_ke'          => $revisiKe,
            'riwayat_json'       => $riwayat,
        ];

        $ok = $this->md_spp_sgm->updateSpp($spp->id, $header, $parsed['items'], $spp->status);
        if (!$ok) {
            if (!empty($upload['file_path'])) {
                $this->_deleteLampiranFile($upload['file_path']);
            }
            $this->session->set_flashdata('error', 'Status SPP sudah berubah atau gagal memperbarui pengajuan.');
            redirect(base_url('spp_sgm/detail/' . (int) $spp->id));
            return;
        }
        if (!empty($upload['file_path']) && !empty($spp->lampiran_file) && $spp->lampiran_file !== $upload['file_path']) {
            $this->_deleteLampiranFile($spp->lampiran_file);
        }

        $updated = $this->md_spp_sgm->getById($spp->id);
        addLog('Revisi SPP SGM', 'Memperbarui SPP SGM No: ' . $spp->no_spp . ($isRevisi ? ' (Ajukan ulang revisi ke-' . $revisiKe . ')' : ''));
        if ($isRevisi && $updated) {
            $this->_notifyAccounting($updated, true);
        }

        $this->session->set_flashdata('success', $isRevisi ? 'Revisi SPP SGM berhasil diajukan ulang ke Accounting.' : 'Perubahan pengajuan SPP SGM berhasil disimpan.');
        redirect(base_url('spp_sgm/detail/' . (int) $spp->id));
    }

    public function approve($id = 0)
    {
        $uid   = $this->_requireAccess();
        $this->_requirePost(true);
        $roles = $this->_roleFlags();
        $spp   = $this->md_spp_sgm->getById((int) $id);
        if (!$spp) {
            ajaxReturnDie('error', 'Data SPP SGM tidak ditemukan.');
        }

        $check = Md_spp_sgm::canApprove($spp->status, $roles);
        if (!$check['allowed']) {
            $this->output->set_status_header(403);
            ajaxReturnDie('error', $check['reason']);
        }

        $catatan = trim((string) $this->input->post('catatan', TRUE));
        $user    = $this->md_spp_sgm->findUserById($uid);
        $actor   = $user && !empty($user->nama) ? trim($user->nama) : trim((string) sessNama());
        $now     = date('Y-m-d H:i:s');

        if ($check['stage'] === 'accounting') {
            $riwayat = Md_spp_sgm::appendRiwayat($spp->riwayat_json, [
                'aksi'    => 'disetujui_accounting',
                'tahap'   => 'accounting',
                'oleh'    => $actor,
                'jabatan' => 'Accounting & Finance',
                'waktu'   => $now,
                'catatan' => $catatan !== '' ? $catatan : 'Diverifikasi & disetujui Accounting, dilanjutkan ke Direktur.',
            ]);

            $payload = [
                'status'             => Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR,
                'ttd_accounting'     => 1,
                'accounting_by'      => $uid,
                'accounting_by_name' => $actor,
                'accounting_at'      => $now,
                'catatan_accounting' => $catatan !== '' ? $catatan : null,
                'riwayat_json'       => $riwayat,
            ];

            if (!$this->md_spp_sgm->updateSpp($spp->id, $payload, null, Md_spp_sgm::STATUS_MENUNGGU_ACCOUNTING)) {
                ajaxReturnDie('error', 'Status SPP sudah berubah atau gagal memproses persetujuan Accounting.');
            }

            $fresh = $this->md_spp_sgm->getById($spp->id);
            addLog('Approval Accounting SPP SGM', 'Accounting (' . $actor . ') menyetujui SPP SGM No: ' . $spp->no_spp);
            if ($fresh) {
                $this->_notifyDirektur($fresh);
            }
            ajaxReturnDie('success', 'SPP SGM diverifikasi & disetujui Accounting, dilanjutkan ke Direktur (Bob Ariyos).', TRUE);
        }

        // Stage 2: Persetujuan Direktur (Final) -> Notif WA ke Pengaju
        $riwayat = Md_spp_sgm::appendRiwayat($spp->riwayat_json, [
            'aksi'    => 'disetujui_direktur',
            'tahap'   => 'direktur',
            'oleh'    => $actor,
            'jabatan' => 'Director',
            'waktu'   => $now,
            'catatan' => $catatan !== '' ? $catatan : 'Disetujui oleh Direktur. Seluruh tahap persetujuan selesai.',
        ]);

        $payload = [
            'status'           => Md_spp_sgm::STATUS_DISETUJUI,
            'ttd_direktur'     => 1,
            'direktur_by'      => $uid,
            'direktur_by_name' => $actor,
            'direktur_at'      => $now,
            'catatan_direktur' => $catatan !== '' ? $catatan : null,
            'riwayat_json'     => $riwayat,
        ];

        if (!$this->md_spp_sgm->updateSpp($spp->id, $payload, null, Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR)) {
            ajaxReturnDie('error', 'Status SPP sudah berubah atau gagal memproses persetujuan Direktur.');
        }

        $fresh = $this->md_spp_sgm->getById($spp->id);
        addLog('Approval Direktur SPP SGM', 'Direktur (' . $actor . ') menyetujui SPP SGM No: ' . $spp->no_spp);
        if ($fresh) {
            $this->_notifyPengajuApproved($fresh);
        }
        ajaxReturnDie('success', 'SPP SGM telah disetujui seluruhnya. Notifikasi WA dikirim ke pengaju.', TRUE);
    }

    public function reject($id = 0)
    {
        $uid   = $this->_requireAccess();
        $this->_requirePost(true);
        $roles = $this->_roleFlags();
        $spp   = $this->md_spp_sgm->getById((int) $id);
        if (!$spp) {
            ajaxReturnDie('error', 'Data SPP SGM tidak ditemukan.');
        }

        $check = Md_spp_sgm::canReject($spp->status, $roles);
        if (!$check['allowed']) {
            $this->output->set_status_header(403);
            ajaxReturnDie('error', $check['reason']);
        }

        $alasan = trim((string) $this->input->post('alasan_penolakan', TRUE));
        if ($alasan === '') {
            $alasan = trim((string) $this->input->post('alasan', TRUE));
        }
        if ($alasan === '') {
            ajaxReturnDie('error', 'Alasan penolakan wajib diisi agar pengaju mengetahui bagian yang perlu diperbaiki.');
        }

        $user    = $this->md_spp_sgm->findUserById($uid);
        $actor   = $user && !empty($user->nama) ? trim($user->nama) : trim((string) sessNama());
        $stage   = $check['stage'];
        $jabatan = ($stage === 'direktur') ? 'Director' : 'Accounting & Finance';
        $now     = date('Y-m-d H:i:s');

        $riwayat = Md_spp_sgm::appendRiwayat($spp->riwayat_json, [
            'aksi'    => 'ditolak_' . $stage,
            'tahap'   => $stage,
            'oleh'    => $actor,
            'jabatan' => $jabatan,
            'waktu'   => $now,
            'catatan' => $alasan,
        ]);

        $payload = [
            'status'           => Md_spp_sgm::STATUS_DITOLAK,
            'alasan_penolakan' => $alasan,
            'rejected_stage'   => $stage,
            'rejected_by'      => $uid,
            'rejected_by_name' => $actor,
            'rejected_at'      => $now,
            'riwayat_json'     => $riwayat,
        ];
        if ($stage === 'accounting') {
            $payload['ttd_accounting']     = 2;
            $payload['accounting_by']      = $uid;
            $payload['accounting_by_name'] = $actor;
            $payload['accounting_at']      = $now;
        } else {
            $payload['ttd_direktur']     = 2;
            $payload['direktur_by']      = $uid;
            $payload['direktur_by_name'] = $actor;
            $payload['direktur_at']      = $now;
        }

        if (!$this->md_spp_sgm->updateSpp($spp->id, $payload, null, $spp->status)) {
            ajaxReturnDie('error', 'Status SPP sudah berubah atau gagal menyimpan penolakan.');
        }

        $fresh = $this->md_spp_sgm->getById($spp->id);
        addLog('Penolakan SPP SGM', $jabatan . ' (' . $actor . ') menolak SPP SGM No: ' . $spp->no_spp . ' (Alasan: ' . $alasan . ')');
        if ($fresh) {
            $this->_notifyPengajuRejected($fresh, $actor, $jabatan, $alasan);
        }
        ajaxReturnDie('success', 'SPP SGM ditolak dan dikembalikan ke pengaju beserta alasan penolakan.', TRUE);
    }

    public function delete($id = 0)
    {
        $uid   = $this->_requireAccess();
        $this->_requirePost(true);
        $roles = $this->_roleFlags();
        $spp   = $this->md_spp_sgm->getById((int) $id);
        if (!$spp) {
            ajaxReturnDie('error', 'Data SPP SGM tidak ditemukan.');
        }
        if (!Md_spp_sgm::canRevise($spp->status, $spp->created_by, $uid, $roles['is_admin'])) {
            $this->output->set_status_header(403);
            ajaxReturnDie('error', 'Pengajuan SPP ini tidak dapat dihapus.');
        }
        $this->md_spp_sgm->softDelete($spp->id);
        addLog('Hapus SPP SGM', 'Menghapus SPP SGM No: ' . $spp->no_spp);
        $afterDelete = (function_exists('canAccessSppSgmPersetujuan') && canAccessSppSgmPersetujuan()) ? base_url('spp_sgm') : base_url('spp_sgm/create');
        ajaxReturnDie('success', 'Pengajuan SPP SGM berhasil dihapus.', $afterDelete);
    }

    // =========================================================================
    // PRINT PDF & DOWNLOAD LAMPIRAN
    // =========================================================================

    public function print_pdf($id = 0)
    {
        $uid   = $this->_requireAccess();
        $roles = $this->_roleFlags();
        $spp   = $this->md_spp_sgm->getById((int) $id);
        if (!$spp) {
            show_404();
            return;
        }
        if (!$this->_canViewRecord($spp, $uid, $roles)) {
            show_error('Anda tidak memiliki akses untuk mencetak dokumen ini.', 403);
            return;
        }

        $isPdf = ($this->input->get('mode', TRUE) !== 'html');
        $items = $this->md_spp_sgm->getItems($spp->id);
        $data  = [
            'spp'       => $spp,
            'items'     => $items,
            'is_pdf'    => $isPdf,
            'pdf_error' => '',
        ];

        if ($isPdf && !class_exists('Mpdf\\Mpdf') && file_exists(APPPATH . 'vendor/autoload.php')) {
            require_once APPPATH . 'vendor/autoload.php';
        }
        if (!$isPdf || !class_exists('Mpdf\\Mpdf')) {
            $data['is_pdf'] = false;
            $this->load->view('pages/spp_sgm/v_print_spp_sgm', $data);
            return;
        }

        try {
            @ini_set('memory_limit', '512M');
            @set_time_limit(120);

            $html = $this->load->view('pages/spp_sgm/v_print_spp_sgm', $data, TRUE);

            $tempDir = APPPATH . 'cache/mpdf';
            if (!is_dir($tempDir)) {
                @mkdir($tempDir, 0755, true);
            }
            if (!is_dir($tempDir) || !is_writable($tempDir)) {
                $tempDir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'mpdf_spp_sgm';
                if (!is_dir($tempDir)) {
                    @mkdir($tempDir, 0777, true);
                }
            }

            $mpdf = new Mpdf([
                'mode'          => 'utf-8',
                'format'        => 'A4',
                'margin_left'   => 0,
                'margin_right'  => 0,
                'margin_top'    => 36,
                'margin_bottom' => 24,
                'margin_header' => 0,
                'margin_footer' => 0,
                'default_font'  => 'dejavusans',
                'tempDir'       => $tempDir,
            ]);

            $kopAtas  = function_exists('img_to_base64') ? img_to_base64('assets/img/spp_sgm_kop.png') : base_url('assets/img/spp_sgm_kop.png');
            $kopBawah = function_exists('img_to_base64') ? img_to_base64('assets/img/spp_sgm_footer.jpg') : base_url('assets/img/spp_sgm_footer.jpg');

            if ($kopAtas !== '') {
                $mpdf->SetHTMLHeader('<div style="text-align:center;"><img src="' . $kopAtas . '" style="width:100%;" /></div>');
            }
            if ($kopBawah !== '') {
                $mpdf->SetHTMLFooter('<div style="text-align:center;"><img src="' . $kopBawah . '" style="width:100%;" /></div>');
            }
            $mpdf->shrink_tables_to_fit = 0;

            $safeNo = preg_replace('/[^A-Za-z0-9\-_]+/', '_', (string) $spp->no_spp);
            $mpdf->SetTitle('SPP SGM - ' . $spp->no_spp);
            $mpdf->WriteHTML($html);

            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            $mpdf->Output('SPP_SGM_' . $safeNo . '.pdf', 'I');
            exit;
        } catch (\Throwable $e) {
            log_message('error', 'Spp_sgm print_pdf error: ' . $e->getMessage());
            $data['is_pdf']    = false;
            $data['pdf_error'] = !empty($roles['is_admin']) ? $e->getMessage() : '';
            $this->load->view('pages/spp_sgm/v_print_spp_sgm', $data);
        }
    }

    public function download_lampiran($id = 0)
    {
        $uid   = $this->_requireAccess();
        $roles = $this->_roleFlags();
        $spp   = $this->md_spp_sgm->getById((int) $id);
        if (!$spp || empty($spp->lampiran_file)) {
            show_404();
            return;
        }
        if (!$this->_canViewRecord($spp, $uid, $roles)) {
            show_error('Anda tidak memiliki akses ke lampiran ini.', 403);
            return;
        }

        $baseDir  = realpath(FCPATH . 'uploads/spp_sgm');
        $filePath = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . basename((string) $spp->lampiran_file)) : false;
        if (!$baseDir || !$filePath || strpos($filePath, $baseDir) !== 0 || !is_file($filePath)) {
            show_404();
            return;
        }

        $downloadName = !empty($spp->lampiran_nama) ? basename((string) $spp->lampiran_nama) : basename($filePath);
        $mime = function_exists('mime_content_type') ? (@mime_content_type($filePath) ?: 'application/octet-stream') : 'application/octet-stream';
        $disposition = (strpos($mime, 'pdf') !== false || strpos($mime, 'image/') === 0) ? 'inline' : 'attachment';

        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: ' . $disposition . '; filename="' . str_replace('"', '', $downloadName) . '"');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }

    // =========================================================================
    // INTERNAL HELPERS: VALIDATION, UPLOAD, WHATSAPP NOTIFICATIONS
    // =========================================================================

    private function _validateFormInput()
    {
        $tglBayarMain  = date_db_format($this->input->post('tanggal_pembayaran', TRUE));
        $tglPengajuan  = date_db_format($this->input->post('tanggal_pengajuan', TRUE));
        $lokasi        = trim((string) $this->input->post('lokasi_pengajuan', TRUE));
        $namaBank      = trim((string) $this->input->post('nama_bank', TRUE));
        $noRekening    = trim((string) $this->input->post('no_rekening', TRUE));
        $atasNama      = trim((string) $this->input->post('atas_nama', TRUE));
        $terbilangRaw  = trim((string) $this->input->post('terbilang', TRUE));
        $lampiranLink  = Md_spp_sgm::normalizeAttachmentUrl($this->input->post('lampiran_link', TRUE));

        if ($lampiranLink === null) {
            return ['error' => 'Format Link Lampiran tidak valid. Gunakan URL http:// atau https://.'];
        }
        if (empty($tglBayarMain)) {
            return ['error' => 'Tanggal pembayaran wajib diisi dengan format tanggal yang valid.'];
        }
        if (empty($tglPengajuan)) {
            return ['error' => 'Tanggal pengajuan wajib diisi dengan format tanggal yang valid.'];
        }
        if ($lokasi === '' || $namaBank === '' || $noRekening === '' || $atasNama === '') {
            return ['error' => 'Lokasi pengajuan, Nama Bank, Nomor Rekening, dan Nama Pemilik Rekening wajib diisi.'];
        }

        $rawDates = $this->input->post('item_tanggal', TRUE);
        $normDates = [];
        if (is_array($rawDates)) {
            foreach ($rawDates as $d) {
                $normDates[] = $d ? (date_db_format($d) ?: '') : '';
            }
        }
        $itemsRes = Md_spp_sgm::validateItems(
            $normDates,
            $this->input->post('item_keterangan', TRUE),
            $this->input->post('item_nominal', TRUE),
            $tglBayarMain
        );
        if ($itemsRes['error'] !== null) {
            return ['error' => $itemsRes['error']];
        }

        $terbilang = $terbilangRaw !== '' ? $terbilangRaw : Md_spp_sgm::terbilangRupiah($itemsRes['total']);

        return [
            'error'              => null,
            'tanggal_pembayaran' => $itemsRes['primary_date'] ?: $tglBayarMain,
            'tanggal_pengajuan'  => $tglPengajuan,
            'lokasi_pengajuan'   => Md_spp_sgm::clipText($lokasi, 100),
            'nama_bank'          => Md_spp_sgm::clipText($namaBank, 100),
            'no_rekening'        => Md_spp_sgm::clipText($noRekening, 100),
            'atas_nama'          => Md_spp_sgm::clipText($atasNama, 150),
            'terbilang'          => $terbilang,
            'lampiran_link'      => $lampiranLink,
            'total_nominal'      => $itemsRes['total'],
            'summary'            => $itemsRes['summary'],
            'items'              => $itemsRes['items'],
        ];
    }

    private function _handleLampiranUpload()
    {
        if (empty($_FILES['lampiran_file']['name'])) {
            return ['error' => null, 'file_path' => null, 'file_name' => null];
        }

        $uploadDir = FCPATH . 'uploads/spp_sgm/';
        if (!is_dir($uploadDir)) {
            if (!@mkdir($uploadDir, 0755, true)) {
                return ['error' => 'Folder upload lampiran tidak dapat dibuat di server.', 'file_path' => null, 'file_name' => null];
            }
            @file_put_contents($uploadDir . 'index.html', '');
        }

        $config = [
            'upload_path'   => $uploadDir,
            'allowed_types' => 'pdf|jpg|jpeg|png|doc|docx|xls|xlsx',
            'max_size'      => 5120,
            'encrypt_name'  => TRUE,
        ];
        $this->upload->initialize($config);

        if (!$this->upload->do_upload('lampiran_file')) {
            return [
                'error'     => 'Upload lampiran gagal: ' . trim(strip_tags($this->upload->display_errors())),
                'file_path' => null,
                'file_name' => null,
            ];
        }

        $up = $this->upload->data();
        return [
            'error'     => null,
            'file_path' => $up['file_name'],
            'file_name' => $_FILES['lampiran_file']['name'],
        ];
    }

    private function _sendWaMessage($targetUser, $pesan, $detailPath, $inboxTitle)
    {
        if (!$targetUser || !function_exists('sendWa')) {
            return;
        }
        $detailUrl = 'https://office.visiyosindo.id/' . ltrim($detailPath, '/');
        try {
            @sendWa([
                'devId'       => function_exists('hostWa') ? hostWa('2') : '',
                'penerima'    => !empty($targetUser->no_hp) ? $targetUser->no_hp : '',
                'idPenerima'  => (int) $targetUser->pengguna_id,
                'inbox_link'  => $detailUrl,
                'inbox_title' => $inboxTitle,
                'pesan'       => $pesan,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Spp_sgm WA notif error: ' . $e->getMessage());
        }
    }

    private function _notifyAccounting($spp, $isRevisi = false)
    {
        $acc = $this->md_spp_sgm->findApproverUser('accounting');
        if (!$acc) {
            return;
        }
        $detailPath = 'spp_sgm/detail/' . (int) $spp->id;
        $detailUrl  = 'https://office.visiyosindo.id/' . $detailPath;
        $judul      = $isRevisi ? '*Revisi Pengajuan SPP SGM (Menunggu Verifikasi)*' : '*Pengajuan SPP SGM Baru (Menunggu Verifikasi)*';

        $pesan = $judul . "\n\n"
            . "Dear *Meilina Safitri (Accounting & Finance)*,\n\n"
            . ($spp->pengaju_nama ?: 'Karyawan SGM') . ($isRevisi ? ' telah merevisi & mengajukan ulang' : ' mengajukan') . " SPP Khusus SGM:\n"
            . "• *No. SPP:* {$spp->no_spp}\n"
            . "• *Tgl. Pembayaran:* " . date('d/m/Y', strtotime($spp->tanggal_pembayaran)) . "\n"
            . "• *Total Nominal:* " . Md_spp_sgm::formatRupiah($spp->total_nominal) . "\n"
            . "• *Keterangan:* " . Md_spp_sgm::clipText($spp->keterangan, 180, '...') . "\n"
            . "• *Rekening Tujuan:* {$spp->nama_bank} - {$spp->no_rekening} a.n. {$spp->atas_nama}\n\n"
            . "Mohon lakukan verifikasi & persetujuan melalui link berikut:\n{$detailUrl}\n\n"
            . "Terima kasih.";

        $this->_sendWaMessage($acc, $pesan, $detailPath, ($isRevisi ? 'Revisi SPP SGM: ' : 'Pengajuan SPP SGM: ') . $spp->no_spp);
    }

    private function _notifyDirektur($spp)
    {
        $dir = $this->md_spp_sgm->findApproverUser('direktur');
        if (!$dir) {
            return;
        }
        $detailPath = 'spp_sgm/detail/' . (int) $spp->id;
        $detailUrl  = 'https://office.visiyosindo.id/' . $detailPath;

        $pesan = "*Pengajuan SPP SGM Menunggu Persetujuan Direktur*\n\n"
            . "Dear *Bob Ariyos (Director)*,\n\n"
            . "Pengajuan SPP Khusus SGM berikut telah diverifikasi & disetujui oleh Accounting (Meilina Safitri):\n"
            . "• *No. SPP:* {$spp->no_spp}\n"
            . "• *Pengaju:* " . ($spp->pengaju_nama ?: '-') . "\n"
            . "• *Tgl. Pembayaran:* " . date('d/m/Y', strtotime($spp->tanggal_pembayaran)) . "\n"
            . "• *Total Nominal:* " . Md_spp_sgm::formatRupiah($spp->total_nominal) . "\n"
            . "• *Keterangan:* " . Md_spp_sgm::clipText($spp->keterangan, 180, '...') . "\n"
            . "• *Rekening Tujuan:* {$spp->nama_bank} - {$spp->no_rekening} a.n. {$spp->atas_nama}\n\n"
            . "Mohon lakukan persetujuan akhir melalui link berikut:\n{$detailUrl}\n\n"
            . "Terima kasih.";

        $this->_sendWaMessage($dir, $pesan, $detailPath, 'Menunggu Persetujuan Direktur SPP SGM: ' . $spp->no_spp);
    }

    private function _notifyPengajuApproved($spp)
    {
        $pengaju = $this->md_spp_sgm->findUserById($spp->created_by);
        if (!$pengaju) {
            return;
        }
        $detailPath = 'spp_sgm/detail/' . (int) $spp->id;
        $detailUrl  = 'https://office.visiyosindo.id/' . $detailPath;

        $pesan = "*Notifikasi Persetujuan SPP Khusus SGM*\n\n"
            . "Dear *{$pengaju->nama}*,\n\n"
            . "Pengajuan SPP SGM Anda telah *DISETUJUI* oleh seluruh pihak terkait:\n"
            . "• *No. SPP:* {$spp->no_spp}\n"
            . "• *Tgl. Efektif Pembayaran:* " . date('d/m/Y', strtotime($spp->tanggal_pembayaran)) . "\n"
            . "• *Total Nominal:* " . Md_spp_sgm::formatRupiah($spp->total_nominal) . "\n"
            . "• *Rekening Tujuan:* {$spp->nama_bank} - {$spp->no_rekening} a.n. {$spp->atas_nama}\n"
            . "• *Diverifikasi:* " . ($spp->accounting_by_name ?: 'Meilina Safitri') . " (Accounting & Finance)\n"
            . "• *Disetujui:* " . ($spp->direktur_by_name ?: 'Bob Ariyos') . " (Director)\n\n"
            . "Lihat detail & cetak dokumen resmi SPP:\n{$detailUrl}\n\n"
            . "Terima kasih.";

        $this->_sendWaMessage($pengaju, $pesan, $detailPath, 'SPP SGM Disetujui: ' . $spp->no_spp);
    }

    private function _notifyPengajuRejected($spp, $penolakNama, $penolakJabatan, $alasan)
    {
        $pengaju = $this->md_spp_sgm->findUserById($spp->created_by);
        if (!$pengaju) {
            return;
        }
        $detailPath = 'spp_sgm/detail/' . (int) $spp->id;
        $detailUrl  = 'https://office.visiyosindo.id/' . $detailPath;

        $pesan = "*Notifikasi Penolakan SPP Khusus SGM*\n\n"
            . "Dear *{$pengaju->nama}*,\n\n"
            . "Pengajuan SPP SGM Anda *DITOLAK / DIKEMBALIKAN* untuk diperbaiki:\n"
            . "• *No. SPP:* {$spp->no_spp}\n"
            . "• *Total Nominal:* " . Md_spp_sgm::formatRupiah($spp->total_nominal) . "\n"
            . "• *Ditolak oleh:* {$penolakNama} ({$penolakJabatan})\n"
            . "• *Alasan Penolakan:* {$alasan}\n\n"
            . "Silakan lakukan revisi & ajukan ulang melalui link berikut:\n{$detailUrl}\n\n"
            . "Terima kasih.";

        $this->_sendWaMessage($pengaju, $pesan, $detailPath, 'SPP SGM Ditolak: ' . $spp->no_spp);
    }
}
