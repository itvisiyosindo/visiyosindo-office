<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_hutang
 * Pembayaran Pembelian (AP Payment), Multi-Bill, Selisih Kurs Otomatis & Aging Hutang (AP)
 */
class Acc_hutang extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_purchase', 'md_acc_purchase');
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
        if (!empty($this->md_acc_purchase->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Hutang: ' . htmlspecialchars($this->md_acc_purchase->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']         = 'accounting';
        $page_data['page_name']      = 'acc_core/v_hutang';
        $page_data['page_title']     = 'Pembayaran Pembelian & Aging Hutang (AP)';
        $page_data['page_desc']      = 'Pelunasan Tagihan Pemasok & Forwarder (Multi-Currency + Selisih Kurs Otomatis) & Umur Hutang';
        $page_data['suppliers']      = $this->md_acc_purchase->getUnifiedSuppliers();
        $page_data['kas_bank_coas']  = $this->md_acc_core->getCoaPostingOptions('KAS_BANK');
        $page_data['currencies']     = $this->md_acc_core->getMataUangList(true);
        $page_data['default_dari']   = date('Y-01-01');
        $page_data['default_sampai'] = date('Y-12-31');

        $this->load->view('index', $page_data);
    }

    public function ajax_list_payments()
    {
        $this->_requireAjaxAccess();
        $rows = $this->md_acc_purchase->getApPaymentList([
            'tgl_dari'   => $this->input->get_post('tgl_dari', true),
            'tgl_sampai' => $this->input->get_post('tgl_sampai', true),
            'status'     => $this->input->get_post('status', true),
        ]);
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_detail_payment($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_purchase->getApPaymentById((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Data pembayaran hutang tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_open_bills()
    {
        $this->_requireAjaxAccess();
        $supKey = trim((string) $this->input->get_post('supplier_key', true));
        $includePayId = (int) $this->input->get_post('include_payment_id', true);
        $sumber = '';
        $idSup  = 0;
        if ($supKey !== '' && strpos($supKey, ':') !== false) {
            list($sumber, $idStr) = explode(':', $supKey, 2);
            $idSup = (int) $idStr;
        }
        ajaxReturnDie('success', 'OK', $this->md_acc_purchase->getUnpaidBills($sumber, $idSup, $includePayId));
    }

    public function ajax_post_payment()
    {
        $this->_requireAjaxAccess();
        $supKey = trim((string) $this->input->post('supplier_key', true));
        $sumber = 'PEMASOK_UTAMA';
        $idSup  = 0;
        if ($supKey !== '' && strpos($supKey, ':') !== false) {
            list($sumber, $idStr) = explode(':', $supKey, 2);
            $idSup = (int) $idStr;
        }

        $header = [
            'id'             => (int) $this->input->post('id', true),
            'tgl_pembayaran' => trim((string) $this->input->post('tgl_pembayaran', true)),
            'sumber_pemasok' => $sumber,
            'id_pemasok'     => $idSup,
            'nama_pemasok'   => trim((string) $this->input->post('nama_pemasok', true)),
            'id_coa_kas_bank'=> (int) $this->input->post('id_coa_kas_bank', true),
            'metode_bayar'   => trim((string) $this->input->post('metode_bayar', true)),
            'no_referensi'   => trim((string) $this->input->post('no_referensi', true)),
            'currency_code'  => trim((string) $this->input->post('currency_code', true)),
            'kurs_bayar'     => (float) str_replace(',', '', (string) $this->input->post('kurs_bayar', true)),
            'biaya_bank_idr' => (float) str_replace(',', '', (string) $this->input->post('biaya_bank_idr', true)),
            'catatan'        => trim((string) $this->input->post('catatan', true)),
        ];

        $bIds   = (array) $this->input->post('alloc_id_pembelian');
        $amts   = (array) $this->input->post('alloc_jumlah_bayar');
        $allocs = [];
        foreach ($bIds as $idx => $bid) {
            $allocs[] = [
                'id_pembelian'      => (int) $bid,
                'jumlah_bayar_orig' => (float) str_replace(',', '', (string) ($amts[$idx] ?? 0)),
            ];
        }

        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $totPayEst = 0.0;
        $kEst = max(1.0, (float) ($header['kurs_bayar'] ?: 1.0));
        foreach ($allocs as $al) {
            $totPayEst = round($totPayEst + ((float) $al['jumlah_bayar_orig'] * $kEst), 2);
        }
        $this->load->model('Md_acc_company', 'md_acc_company');
        $gate = $this->md_acc_company->checkApprovalGate('PEMBAYARAN_AP', $totPayEst, (int) $this->input->post('approval_ref_id', true), (int) sessPenggunaId());
        if (!$gate['ok']) {
            ajaxReturnDie('error', $gate['error']);
        }

        $res = $this->md_acc_purchase->postApPayment($header, $allocs, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        $verb = !empty($res['revised']) ? 'Revisi' : 'Posting';
        addlog('Pembayaran Hutang AP', $verb . ' AP Payment ' . $res['no_pembayaran']);
        ajaxReturnDie('success', 'Pembayaran hutang ' . $res['no_pembayaran'] . (!empty($res['revised']) ? ' berhasil direvisi & diposting ulang.' : ' berhasil diposting.'), $res);
    }

    public function ajax_void_payment($id = 0)
    {
        $this->_requireAjaxAccess();
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Void pembayaran hutang';
        $res    = $this->md_acc_purchase->voidApPayment((int) $id, $reason, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Pembayaran Hutang', 'Void AP ' . $res['no_pembayaran']);
        ajaxReturnDie('success', 'Pembayaran hutang ' . $res['no_pembayaran'] . ' berhasil di-VOID.', true);
    }

    public function ajax_jurnal($idJurnal = 0)
    {
        $this->_requireAjaxAccess();
        $j = $this->acc_engine->getJournalWithDetails((int) $idJurnal);
        if (!$j) {
            ajaxReturnDie('error', 'Rincian jurnal tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $j);
    }

    public function ajax_aging()
    {
        $this->_requireAjaxAccess();
        $asOf = trim((string) $this->input->get_post('as_of', true)) ?: date('Y-m-d');
        ajaxReturnDie('success', 'OK', $this->md_acc_purchase->getApAging($asOf));
    }

    public function export_aging_excel()
    {
        $this->_requirePageAccess();
        $asOf = trim((string) $this->input->get('as_of', true)) ?: date('Y-m-d');
        $res  = $this->md_acc_purchase->getApAging($asOf);

        $headers = ['Pemasok / Forwarder', 'No. Bill', 'No. Faktur Supplier', 'Tgl Bill', 'Jatuh Tempo', 'Telat (Hari)', 'Sisa Hutang (IDR)', 'Kategori Umur'];
        $rows    = [];
        foreach ($res['rows'] as $r) {
            $rows[] = [
                $r->nama_pemasok,
                $r->no_bill,
                $r->no_faktur_supplier ?: '-',
                $r->tgl_bill,
                $r->tgl_jatuh_tempo ?: $r->tgl_bill,
                $r->overdue_days > 0 ? $r->overdue_days : 0,
                $r->sisa_idr,
                $r->bucket,
            ];
        }
        $rows[] = ['TOTAL HUTANG', '', '', '', '', '', $res['summary']['total'], ''];

        $filename = 'Aging_Hutang_' . str_replace('-', '', $asOf);
        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sh = $ss->getActiveSheet();
            $sh->setTitle('Aging Hutang');
            $sh->fromArray($headers, null, 'A1');
            $sh->fromArray($rows, null, 'A2');
            $sh->getStyle('A1:H1')->getFont()->setBold(true);
            foreach (range('A', 'H') as $col) {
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
        $pay = $this->db->select('p.*, coa.kode_akun, coa.nama_akun AS nama_kas_bank, jh.no_jurnal')
            ->from('acc_pembayaran_hutang p')
            ->join('acc_coa coa', 'coa.id = p.id_coa_kas_bank', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = p.id_jurnal', 'left')
            ->where('p.id', (int) $id)
            ->get()->row();
        if (!$pay) {
            show_404();
            return;
        }
        $details = $this->db->where('id_pembayaran', (int) $id)->get('acc_pembayaran_hutang_detail')->result();
        $lines = [];
        foreach ($details as $d) {
            $lines[] = [
                'ref'          => $d->no_bill ?: ('BILL #' . $d->id_pembelian),
                'keterangan'   => 'Pelunasan Tagihan Pemasok',
                'nominal_orig' => (float) $d->jumlah_bayar_orig,
                'nominal_idr'  => (float) $d->paid_idr,
            ];
        }
        $voucher = [
            'title'         => 'BUKTI PEMBAYARAN HUTANG (AP)',
            'no_dokumen'    => $pay->no_pembayaran,
            'tgl_transaksi' => $pay->tgl_pembayaran,
            'no_jurnal'     => $pay->no_jurnal ?: '-',
            'status'        => $pay->status,
            'pihak_label'   => 'Dibayarkan Kepada',
            'pihak_nama'    => $pay->nama_pemasok ?: 'Pemasok',
            'akun_kas_bank' => trim(($pay->kode_akun ?? '') . ' - ' . ($pay->nama_kas_bank ?? '')),
            'metode_ref'    => trim($pay->metode_bayar . ($pay->no_referensi ? ' / ' . $pay->no_referensi : '')),
            'currency_code' => $pay->currency_code,
            'kurs'          => $pay->kurs_bayar,
            'total_orig'    => $pay->total_bayar_orig,
            'total_idr'     => $pay->total_bayar_idr,
            'catatan'       => $pay->catatan,
            'col_ref_title' => 'No. Faktur Pembelian',
            'lines'         => $lines,
        ];
        $this->load->view('pages/acc_core/v_print_voucher', ['voucher' => $voucher]);
    }
}
