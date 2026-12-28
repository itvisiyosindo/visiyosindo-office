<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_proyek
 * Manajemen Proyek / Tender / Instalasi (Cost & Profit Center Accurate Online)
 */
class Acc_proyek extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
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
        $page_data['switch']      = 'accounting';
        $page_data['page_name']   = 'acc_core/v_proyek';
        $page_data['page_title']  = 'Proyek (Project Cost Center)';
        $page_data['page_desc']   = 'Kelola Proyek Tender / Instalasi, Nilai Kontrak, Anggaran Biaya & Laba/Rugi Proyek Real-Time';
        $page_data['divisi_list'] = $this->md_acc_company->getDivisiList(true);
        $page_data['customers']   = $this->md_acc_sales->getCustomerOptions();
        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $status = trim((string) $this->input->get_post('status', true));
        ajaxReturnDie('success', 'OK', $this->md_acc_company->getProyekList($status));
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        $post = $this->input->post(null, true) ?: [];
        if (!empty($post['id_customer'])) {
            $post['id_customer'] = $this->md_acc_sales->resolveCustomerId($post['id_customer']);
        }
        $res  = $this->md_acc_company->saveProyek($post, (int) sessPenggunaId());
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan proyek.');
        addlog('Master Proyek', 'Simpan proyek #' . ($res['id'] ?? ''));
        ajaxReturnDie('success', 'Proyek berhasil disimpan.', $res);
    }
}
