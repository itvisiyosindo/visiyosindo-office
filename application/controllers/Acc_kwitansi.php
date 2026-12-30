<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_kwitansi
 * Kwitansi Manual (Non-Jurnal) untuk DP, Cicilan/Termin, Pelunasan, atau Kwitansi di luar Invoice.
 */
class Acc_kwitansi extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_sales', 'md_acc_sales');
        $this->load->library('Accounting_engine', null, 'acc_engine');
        $this->load->helper('terbilang');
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
        $page_data['switch']         = 'accounting';
        $page_data['page_name']      = 'acc_core/v_kwitansi';
        $page_data['page_title']     = 'Kwitansi Manual (DP / Cicilan / Pelunasan)';
        $page_data['page_desc']      = 'Pembuatan & Arsip Kwitansi Bebas di Luar Invoice (Non-Jurnal)';
        $page_data['customers']      = $this->md_acc_sales->getCustomerOptions();
        $page_data['invoices']       = $this->md_acc_sales->getInvoiceOptionsForKwitansi();
        $page_data['currencies']     = $this->md_acc_core->getMataUangList(true);
        $page_data['default_dari']   = date('Y-01-01');
        $page_data['default_sampai'] = date('Y-12-31');
        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $rows = $this->md_acc_sales->getKwitansiList([
            'tgl_dari'   => $this->input->get_post('tgl_dari', true),
            'tgl_sampai' => $this->input->get_post('tgl_sampai', true),
            'kategori'   => $this->input->get_post('kategori', true),
            'status'     => $this->input->get_post('status', true),
            'keyword'    => $this->input->get_post('keyword', true),
        ]);
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_get($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_sales->getKwitansiById((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Kwitansi tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $post = [
            'id'               => (int) $this->input->post('id', true),
            'id_invoice'       => (int) $this->input->post('id_invoice', true),
            'no_kwitansi'      => trim((string) $this->input->post('no_kwitansi', true)),
            'tgl_kwitansi'     => trim((string) $this->input->post('tgl_kwitansi', true)),
            'kategori'         => trim((string) $this->input->post('kategori', true)),
            'jenis_rekening'   => trim((string) $this->input->post('jenis_rekening', true)),
            'terima_dari'      => trim((string) $this->input->post('terima_dari', true)),
            'no_referensi'     => trim((string) $this->input->post('no_referensi', true)),
            'currency_code'    => trim((string) $this->input->post('currency_code', true)),
            'nominal'          => (float) str_replace(',', '', (string) $this->input->post('nominal', true)),
            'untuk_pembayaran' => trim((string) $this->input->post('untuk_pembayaran', true)),
            'catatan'          => trim((string) $this->input->post('catatan', true)),
        ];
        $res = $this->md_acc_sales->saveKwitansi($post, (int) sessPenggunaId(), $this->acc_engine);
        if (empty($res['ok'])) {
            ajaxReturnDie('error', $res['error'] ?? 'Gagal menyimpan kwitansi.');
        }
        addlog(!empty($res['revised']) ? 'Edit Kwitansi Manual' : 'Buat Kwitansi Manual', $res['no_kwitansi']);
        ajaxReturnDie('success', 'Kwitansi ' . $res['no_kwitansi'] . (!empty($res['revised']) ? ' berhasil diperbarui.' : ' berhasil dibuat.'), $res);
    }

    public function ajax_void($id = 0)
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $reason = trim((string) $this->input->post('reason', true));
        $res    = $this->md_acc_sales->voidKwitansi((int) $id, $reason);
        if (empty($res['ok'])) {
            ajaxReturnDie('error', $res['error'] ?? 'Gagal membatalkan kwitansi.');
        }
        addlog('Batal Kwitansi Manual', $res['no_kwitansi']);
        ajaxReturnDie('success', 'Kwitansi ' . $res['no_kwitansi'] . ' dibatalkan.', true);
    }

    public function print_kwitansi($id = 0)
    {
        $this->_requirePageAccess();
        $row = $this->md_acc_sales->getKwitansiById((int) $id);
        if (!$row) {
            show_404();
            return;
        }
        $curr    = strtoupper((string) ($row->currency_code ?: 'IDR'));
        $nom     = (float) $row->nominal;
        $defMode = ($curr === 'IDR' && $nom >= 5000000) ? 'ttd_cap_materai' : 'ttd_cap';
        $mode    = strtolower(trim((string) $this->input->get('mode', true))) ?: $defMode;
        if (!in_array($mode, ['ttd_cap_materai', 'ttd_cap', 'ttd', 'polos'], true)) {
            $mode = $defMode;
        }
        $defRek = strtoupper((string) ($row->jenis_rekening ?? 'PPN')) === 'NON_PPN' ? 'non_ppn' : 'ppn';
        $rekReq = strtolower(trim((string) $this->input->get('rek', true))) ?: $defRek;
        $isNonPpn = ($rekReq === 'non_ppn');
        $this->load->view('pages/acc_core/v_print_kwitansi_acc', [
            'pengaturan'   => $this->md_acc_core->getPengaturan(),
            'mode'         => $mode,
            'show_ttd'     => ($mode !== 'polos'),
            'show_cap'     => in_array($mode, ['ttd_cap', 'ttd_cap_materai'], true),
            'show_materai' => ($mode === 'ttd_cap_materai'),
            'show_kop'     => ($this->input->get('kop', true) !== '0'),
            'is_non_ppn'   => $isNonPpn,
            'kwt'          => [
                'no_kwitansi'      => $row->no_kwitansi,
                'tgl_kwitansi'     => $row->tgl_kwitansi,
                'terima_dari'      => $row->terima_dari,
                'currency_code'    => $curr,
                'nominal'          => $nom,
                'untuk_pembayaran' => $row->untuk_pembayaran,
                'catatan'          => (string) ($row->catatan ?? ''),
                'base_print_url'   => base_url('acc_kwitansi/print_kwitansi/' . (int) $row->id),
                'back_url'         => '',
                'is_void'          => ($row->status === 'BATAL'),
            ],
        ]);
    }
}
