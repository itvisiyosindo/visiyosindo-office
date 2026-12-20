<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_pelanggan
 * Master Pelanggan, Kategori Pelanggan, Kategori Harga, NPWP/NITKU & Kontrol Limit Kredit Piutang (Sync Office `customer`)
 */
class Acc_pelanggan extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_sales_cycle', 'md_sales_cycle');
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
        $page_data['page_name']  = 'acc_core/v_pelanggan';
        $page_data['page_title'] = 'Pelanggan & Limit Kredit';
        $page_data['page_desc']  = 'Master Pelanggan (Sync Office), Kategori Harga, NPWP/NITKU Coretax & Monitoring Limit Piutang';
        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $kw = trim((string) $this->input->get_post('keyword', true));
        ajaxReturnDie('success', 'OK', $this->md_sales_cycle->getCustomerListWithAr($kw));
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        $res = $this->md_sales_cycle->saveCustomer($this->input->post(null, true) ?: []);
        if (empty($res['ok'])) ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan pelanggan.');
        addlog('Master Pelanggan', 'Simpan pelanggan #' . ($res['id'] ?? ''));
        ajaxReturnDie('success', 'Data pelanggan berhasil disimpan & tersinkron ke Office.', $res);
    }
}
