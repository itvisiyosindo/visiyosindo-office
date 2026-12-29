<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_perusahaan
 * Pusat Master Perusahaan Accurate Online: Cabang/Divisi, Departemen, Syarat Pembayaran,
 * Pengiriman & FOB, Kode & Tarif Pajak, Karyawan/Tenaga Penjual, Penomoran Faktur Pajak (NSFP), & Log Aktivitas.
 */
class Acc_perusahaan extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_company', 'md_acc_company');
    }

    private function _requirePageAccess()
    {
        if (!isAccountingUser() && !isAdmin()) {
            redirect(base_url('dashboard'));
        }
    }

    private function _requireAjaxAccess()
    {
        if (!isAccountingUser() && !isAdmin()) {
            ajaxReturnDie('error', 'Akses ditolak: Hanya tim Accounting atau Administrator.');
        }
    }

    public function index()
    {
        $this->_requirePageAccess();
        $tab = strtolower(trim((string) $this->input->get('tab', true)));
        $validTabs = ['cabang', 'departemen', 'syarat', 'pengiriman', 'fob', 'pajak', 'karyawan', 'nsfp', 'log'];
        if (!in_array($tab, $validTabs, true)) {
            $tab = 'cabang';
        }
        $page_data['switch']         = 'accounting';
        $page_data['page_name']      = 'acc_core/v_perusahaan';
        $page_data['page_title']     = 'Master Perusahaan & Pengaturan';
        $page_data['page_desc']      = 'Cabang, Departemen, Syarat Pembayaran, Pengiriman & FOB, Tarif Pajak, Karyawan/Sales, NSFP & Log Aktivitas';
        $page_data['active_tab']     = $tab;
        $page_data['divisi_list']    = $this->md_acc_company->getDivisiList(false);
        $page_data['default_dari']   = date('Y-m-01');
        $page_data['default_sampai'] = date('Y-m-d');

        $this->load->view('index', $page_data);
    }

    public function ajax_data()
    {
        $this->_requireAjaxAccess();
        $tab = strtolower(trim((string) $this->input->get_post('tab', true))) ?: 'cabang';
        switch ($tab) {
            case 'cabang':
                ajaxReturnDie('success', 'OK', $this->md_acc_company->getDivisiList(false));
                break;
            case 'departemen':
                ajaxReturnDie('success', 'OK', $this->md_acc_company->getDepartemenList(false));
                break;
            case 'syarat':
                ajaxReturnDie('success', 'OK', $this->md_acc_company->getSyaratList());
                break;
            case 'pengiriman':
                ajaxReturnDie('success', 'OK', $this->md_acc_company->getEkspedisiList());
                break;
            case 'fob':
                ajaxReturnDie('success', 'OK', $this->md_acc_company->getFobList());
                break;
            case 'pajak':
                ajaxReturnDie('success', 'OK', $this->md_acc_company->getTarifPajakList());
                break;
            case 'karyawan':
                ajaxReturnDie('success', 'OK', $this->md_acc_company->getSalesTeamList());
                break;
            case 'nsfp':
                ajaxReturnDie('success', 'OK', $this->md_acc_company->getNsfpList());
                break;
            case 'log':
                ajaxReturnDie('success', 'OK', $this->md_acc_company->getActivityLogs([
                    'tgl_dari'   => $this->input->get_post('tgl_dari', true),
                    'tgl_sampai' => $this->input->get_post('tgl_sampai', true),
                    'keyword'    => $this->input->get_post('keyword', true),
                ]));
                break;
            default:
                ajaxReturnDie('error', 'Tab tidak dikenal.');
        }
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $entity = strtolower(trim((string) $this->input->post('entity', true)));
        $post   = $this->input->post(null, true) ?: [];

        switch ($entity) {
            case 'cabang':
                $res = $this->md_acc_company->saveDivisi($post);
                break;
            case 'departemen':
                $res = $this->md_acc_company->saveDepartemen($post);
                break;
            case 'syarat':
                $res = $this->md_acc_company->saveSyarat($post);
                break;
            case 'pengiriman':
                $res = $this->md_acc_company->saveEkspedisi($post);
                break;
            case 'fob':
                $res = $this->md_acc_company->saveFob($post);
                break;
            case 'pajak':
                $res = $this->md_acc_company->saveTarifPajak($post);
                break;
            case 'karyawan':
                $res = $this->md_acc_company->saveSalesConfig($post);
                break;
            case 'nsfp':
                $res = $this->md_acc_company->saveNsfp($post);
                break;
            default:
                ajaxReturnDie('error', 'Entitas master tidak dikenali.');
                return;
        }

        if (empty($res['ok'])) {
            ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan data.');
        }
        addlog('Master Perusahaan (' . strtoupper($entity) . ')', 'Simpan data master ' . $entity . ' #' . ($res['id'] ?? ''));
        ajaxReturnDie('success', 'Data berhasil disimpan.', $res);
    }

    public function ajax_delete_syarat($id = 0)
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $this->md_acc_company->deleteSyarat((int) $id);
        ajaxReturnDie('success', 'Syarat pembayaran dinonaktifkan.', true);
    }
}
