<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_piutang
 * Penerimaan Penjualan (AR Payment), Multi-Invoice, Potongan PPh 22/23, Selisih Kurs & Aging Piutang
 */
class Acc_piutang extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_sales', 'md_acc_sales');
        $this->load->library('Accounting_engine', null, 'acc_engine');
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
        if (!empty($this->md_acc_sales->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Piutang: ' . htmlspecialchars($this->md_acc_sales->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']         = 'accounting';
        $page_data['page_name']      = 'acc_core/v_piutang';
        $page_data['page_title']     = 'Penerimaan Penjualan & Aging Piutang (AR)';
        $page_data['page_desc']      = 'Pelunasan Invoice (Parsial/Lunas), Potong PPh 22/23, Selisih Kurs & Umur Piutang';
        $page_data['customers']      = $this->md_acc_sales->getCustomerOptions();
        $page_data['kas_bank_coas']  = $this->md_acc_core->getCoaPostingOptions('KAS_BANK');
        $page_data['currencies']     = $this->md_acc_core->getMataUangList(true);
        $page_data['default_dari']   = date('Y-01-01');
        $page_data['default_sampai'] = date('Y-12-31');

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $rows = $this->md_acc_sales->getArPaymentList([
            'tgl_dari'   => $this->input->get_post('tgl_dari', true),
            'tgl_sampai' => $this->input->get_post('tgl_sampai', true),
            'status'     => $this->input->get_post('status', true),
        ]);
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_get($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_sales->getArPaymentById((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Data pembayaran tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_unpaid_invoices($idCustomer = 0)
    {
        $this->_requireAjaxAccess();
        if (!ctype_digit((string) $idCustomer) || (int) $idCustomer <= 0) {
            ajaxReturnDie('success', 'OK', []);
        }
        $includePayId = (int) $this->input->get('include_payment_id', true);
        $rows = $this->md_acc_sales->getUnpaidInvoicesByCustomer((int) $idCustomer, $includePayId);
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $header = [
            'id'                     => (int) $this->input->post('id', true),
            'tgl_pembayaran'         => trim((string) $this->input->post('tgl_pembayaran', true)),
            'id_customer'            => $this->md_acc_sales->resolveCustomerId($this->input->post('id_customer', true)),
            'id_coa_kas_bank'        => (int) $this->input->post('id_coa_kas_bank', true),
            'metode_bayar'           => trim((string) $this->input->post('metode_bayar', true)),
            'no_referensi'           => trim((string) $this->input->post('no_referensi', true)),
            'currency_code'          => trim((string) $this->input->post('currency_code', true)),
            'kurs'                   => (float) str_replace(',', '', (string) $this->input->post('kurs', true)),
            'total_potongan_pph_idr' => (float) str_replace(',', '', (string) $this->input->post('total_potongan_pph_idr', true)),
            'jenis_pph'              => trim((string) $this->input->post('jenis_pph', true)),
            'biaya_bank_idr'         => (float) str_replace(',', '', (string) $this->input->post('biaya_bank_idr', true)),
            'potongan_penjualan_idr' => (float) str_replace(',', '', (string) $this->input->post('potongan_penjualan_idr', true)),
            'keterangan'             => trim((string) $this->input->post('keterangan', true)),
        ];

        $invIds = (array) $this->input->post('alloc_id_invoice');
        $amts   = (array) $this->input->post('alloc_jumlah_bayar');
        $allocs = [];
        foreach ($invIds as $idx => $iid) {
            $allocs[] = [
                'id_invoice'   => (int) $iid,
                'jumlah_bayar' => (float) str_replace(',', '', (string) ($amts[$idx] ?? 0)),
            ];
        }

        $res = $this->md_acc_sales->postArPayment($header, $allocs, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        $verb = !empty($res['revised']) ? 'Revisi' : 'Posting';
        addlog('Penerimaan Piutang', $verb . ' pelunasan AR ' . $res['no_pembayaran']);
        ajaxReturnDie('success', 'Penerimaan piutang ' . $res['no_pembayaran'] . (!empty($res['revised']) ? ' berhasil direvisi & diposting ulang.' : ' berhasil diposting.'), $res);
    }

    public function ajax_void($id = 0)
    {
        $this->_requireAjaxAccess();
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Void penerimaan piutang';
        $res    = $this->md_acc_sales->voidArPayment((int) $id, $reason, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Penerimaan Piutang', 'Void AR ' . $res['no_pembayaran']);
        ajaxReturnDie('success', 'Penerimaan ' . $res['no_pembayaran'] . ' berhasil di-VOID.', true);
    }

    public function ajax_aging()
    {
        $this->_requireAjaxAccess();
        $asOf   = trim((string) $this->input->get_post('as_of', true)) ?: date('Y-m-d');
        $idCust = (int) $this->input->get_post('id_customer', true);
        ajaxReturnDie('success', 'OK', $this->md_acc_sales->getArAging($asOf, $idCust));
    }

    public function export_aging_excel()
    {
        $this->_requirePageAccess();
        $asOf   = trim((string) $this->input->get('as_of', true)) ?: date('Y-m-d');
        $idCust = (int) $this->input->get('id_customer', true);
        $res    = $this->md_acc_sales->getArAging($asOf, $idCust);

        $headers = ['Customer', 'No. Invoice', 'Tgl Invoice', 'Jatuh Tempo', 'Telat (Hari)', 'Sisa Piutang (IDR)', 'Kategori Umur'];
        $rows    = [];
        foreach ($res['rows'] as $r) {
            $rows[] = [
                $r->nama_customer,
                $r->no_invoice,
                $r->tgl_invoice,
                $r->tgl_jatuh_tempo ?: $r->tgl_invoice,
                $r->overdue_days > 0 ? $r->overdue_days : 0,
                $r->sisa_idr,
                $r->bucket,
            ];
        }
        $rows[] = ['TOTAL PIUTANG', '', '', '', '', $res['summary']['total'], ''];

        $filename = 'Aging_Piutang_' . str_replace('-', '', $asOf);
        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sh = $ss->getActiveSheet();
            $sh->setTitle('Aging Piutang');
            $sh->fromArray($headers, null, 'A1');
            $sh->fromArray($rows, null, 'A2');
            $sh->getStyle('A1:G1')->getFont()->setBold(true);
            foreach (range('A', 'G') as $col) {
                $sh->getColumnDimension($col)->setAutoSize(true);
            }
            $wr = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '.xlsx"');
            $wr->save('php://output');
            exit;
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment;filename="' . $filename . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, $headers);
        foreach ($rows as $r) {
            fputcsv($out, $r);
        }
        fclose($out);
        exit;
    }

    public function print_voucher($id = 0)
    {
        $this->_requirePageAccess();
        $pay = $this->db->select('p.*, c.nama_customer, coa.kode_akun, coa.nama_akun AS nama_kas_bank, jh.no_jurnal')
            ->from('acc_pembayaran_piutang p')
            ->join('customer c', 'c.id_customer = p.id_customer', 'left')
            ->join('acc_coa coa', 'coa.id = p.id_coa_kas_bank', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = p.id_jurnal', 'left')
            ->where('p.id', (int) $id)
            ->get()->row();
        if (!$pay) {
            show_404();
            return;
        }
        $details = $this->db->select('d.*, inv.no_invoice, inv.tgl_invoice')
            ->from('acc_pembayaran_piutang_detail d')
            ->join('invoice inv', 'inv.id_invoice = d.id_invoice', 'left')
            ->where('d.id_pembayaran', (int) $id)
            ->get()->result();
        $lines = [];
        foreach ($details as $d) {
            $lines[] = [
                'ref'          => $d->no_invoice ?: ('INV #' . $d->id_invoice),
                'keterangan'   => 'Pelunasan Invoice tgl ' . ($d->tgl_invoice ?: '-'),
                'nominal_orig' => (float) $d->jumlah_bayar_orig,
                'nominal_idr'  => (float) $d->jumlah_bayar_idr,
            ];
        }
        $voucher = [
            'title'         => 'KWITANSI PENERIMAAN PIUTANG (AR)',
            'no_dokumen'    => $pay->no_pembayaran,
            'tgl_transaksi' => $pay->tgl_pembayaran,
            'no_jurnal'     => $pay->no_jurnal ?: '-',
            'status'        => $pay->status,
            'pihak_label'   => 'Diterima Dari',
            'pihak_nama'    => $pay->nama_customer ?: 'Customer',
            'akun_kas_bank' => trim(($pay->kode_akun ?? '') . ' - ' . ($pay->nama_kas_bank ?? '')),
            'metode_ref'    => trim($pay->metode_bayar . ($pay->no_referensi ? ' / ' . $pay->no_referensi : '')),
            'currency_code' => $pay->currency_code,
            'kurs'          => $pay->kurs,
            'total_orig'    => $pay->total_diterima_orig,
            'total_idr'     => $pay->total_diterima_idr,
            'catatan'       => $pay->keterangan,
            'col_ref_title' => 'No. Invoice',
            'lines'         => $lines,
        ];
        $this->load->view('pages/acc_core/v_print_voucher', ['voucher' => $voucher]);
    }

    public function print_kwitansi($id = 0)
    {
        $this->_requirePageAccess();
        $this->load->helper('terbilang');
        $pay = $this->md_acc_sales->getArPaymentById((int) $id);
        if (!$pay) {
            show_404();
            return;
        }
        $invNos = [];
        foreach (($pay->details ?? []) as $d) {
            if (!empty($d->no_invoice)) {
                $invNos[] = $d->no_invoice;
            }
        }
        $curr    = strtoupper((string) ($pay->currency_code ?: 'IDR'));
        $nom     = (float) ($pay->total_diterima_orig > 0 ? $pay->total_diterima_orig : $pay->total_diterima_idr);
        $defMode = ($curr === 'IDR' && $nom >= 5000000) ? 'ttd_cap_materai' : 'ttd_cap';
        $mode    = strtolower(trim((string) $this->input->get('mode', true))) ?: $defMode;
        if (!in_array($mode, ['ttd_cap_materai', 'ttd_cap', 'ttd', 'polos'], true)) {
            $mode = $defMode;
        }
        $rekReq = strtolower(trim((string) $this->input->get('rek', true))) ?: 'ppn';
        $untuk = 'Penerimaan Pembayaran' . (!empty($invNos) ? (' atas Faktur Penjualan No. ' . implode(', ', $invNos)) : '') . ' (Bukti ' . $pay->no_pembayaran . ')';
        $this->load->view('pages/acc_core/v_print_kwitansi_acc', [
            'pengaturan'   => $this->md_acc_core->getPengaturan(),
            'mode'         => $mode,
            'show_ttd'     => ($mode !== 'polos'),
            'show_cap'     => in_array($mode, ['ttd_cap', 'ttd_cap_materai'], true),
            'show_materai' => ($mode === 'ttd_cap_materai'),
            'show_kop'     => ($this->input->get('kop', true) !== '0'),
            'is_non_ppn'   => ($rekReq === 'non_ppn'),
            'kwt'          => [
                'no_kwitansi'      => 'KWT/' . $pay->no_pembayaran,
                'tgl_kwitansi'     => $pay->tgl_pembayaran,
                'terima_dari'      => $pay->nama_customer ?: 'Customer',
                'currency_code'    => $curr,
                'nominal'          => $nom,
                'untuk_pembayaran' => $untuk,
                'catatan'          => (string) ($pay->keterangan ?? ''),
                'base_print_url'   => base_url('acc_piutang/print_kwitansi/' . (int) $pay->id),
                'back_url'         => base_url('acc_piutang/print_voucher/' . (int) $pay->id),
                'back_label'       => 'Format Voucher Internal',
                'is_void'          => ($pay->status === 'VOID'),
            ],
        ]);
    }
}
