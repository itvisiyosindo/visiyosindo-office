<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_persetujuan
 * Persetujuan Transaksi (Approval Matrix & Inbox Persetujuan Transaksi Accounting)
 */
class Acc_persetujuan extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_company', 'md_acc_company');
        $this->load->model('Md_acc_sales', 'md_acc_sales');
    }

    private function _requirePageAccess()
    {
        if (!isAccountingUser() && !isAdmin()) redirect(base_url('dashboard'));
    }

    private function _requireAjaxAccess()
    {
        if (!isAccountingUser() && !isAdmin()) ajaxReturnDie('error', 'Akses ditolak.');
    }

    public function index()
    {
        $this->_requirePageAccess();
        $page_data['switch']     = 'accounting';
        $page_data['page_name']  = 'acc_core/v_persetujuan';
        $page_data['page_title'] = 'Persetujuan Transaksi (Approval)';
        $page_data['page_desc']  = 'Aturan Batas Persetujuan Dokumen & Inbox Approve / Reject Transaksi Accounting';
        $page_data['users_list'] = $this->md_acc_sales->getMarketingOptions();
        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $status = trim((string) $this->input->get_post('status', true));
        ajaxReturnDie('success', 'OK', [
            'requests' => $this->md_acc_company->getApprovalRequests($status),
            'rules'    => $this->md_acc_company->getApprovalRules(),
        ]);
    }

    public function ajax_save_rule()
    {
        $this->_requireAjaxAccess();
        if (!isAdmin() && !hasAccountingRole(['MANAGER'])) {
            ajaxReturnDie('error', 'Hanya Administrator atau Finance Manager yang berwenang mengubah aturan persetujuan.');
        }
        $res = $this->md_acc_company->saveApprovalRule($this->input->post(null, true) ?: []);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan aturan.');
        addlog('Aturan Persetujuan', 'Menyimpan aturan approval #' . ($res['id'] ?? 0));
        ajaxReturnDie('success', 'Aturan persetujuan berhasil disimpan.', $res);
    }

    public function ajax_roles_list()
    {
        $this->_requireAjaxAccess();
        ajaxReturnDie('success', 'OK', [
            'roles'        => $this->md_acc_company->getUserRoles(),
            'current_role' => getAccountingRole(),
        ]);
    }

    public function ajax_save_role()
    {
        $this->_requireAjaxAccess();
        if (!isAdmin() && !hasAccountingRole(['MANAGER'])) {
            ajaxReturnDie('error', 'Hanya Administrator atau Finance Manager yang berwenang mengatur Role SoD Accounting.');
        }
        $uid  = (int) $this->input->post('pengguna_id', true);
        $role = trim((string) $this->input->post('role_code', true));
        $act  = $this->input->post('is_active', true);
        $cat  = trim((string) $this->input->post('catatan', true));
        $res  = $this->md_acc_company->saveUserRole($uid, $role, $act, $cat, (int) sessPenggunaId());
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan role.');
        addlog('Role SoD Accounting', "User #{$uid} -> {$role}");
        ajaxReturnDie('success', 'Role pengguna berhasil disimpan.', $res);
    }

    public function ajax_submit_request()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        $this->load->library('Accounting_engine', null, 'acc_engine');
        $userNama = (string) ($this->session->userdata('nama') ?: 'Accounting');
        $res = $this->md_acc_company->createApprovalRequest($this->input->post(null, true) ?: [], (int) sessPenggunaId(), $userNama, $this->acc_engine);
        addlog('Persetujuan Transaksi', 'Pengajuan ' . ($res['no_pengajuan'] ?? ''));
        ajaxReturnDie('success', 'Pengajuan persetujuan ' . ($res['no_pengajuan'] ?? '') . ' berhasil dibuat.', $res);
    }

    public function ajax_decide($id = 0)
    {
        $this->_requireAjaxAccess();
        $decision = trim((string) $this->input->post('decision', true));
        $catatan  = trim((string) $this->input->post('catatan', true));
        $userNama = (string) ($this->session->userdata('nama') ?: 'Approver');
        $res = $this->md_acc_company->decideApproval((int) $id, $decision, $catatan, (int) sessPenggunaId(), $userNama);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal memproses persetujuan.');
        addlog('Persetujuan Transaksi', ($res['no_pengajuan'] ?? '') . ' -> ' . ($res['status'] ?? ''));
        ajaxReturnDie('success', 'Pengajuan ' . ($res['no_pengajuan'] ?? '') . ' telah di-' . ($res['status'] ?? '') . '.', $res);
    }
}
