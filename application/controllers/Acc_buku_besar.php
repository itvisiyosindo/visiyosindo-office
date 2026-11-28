<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_buku_besar
 * Buku Besar (General Ledger) & Neraca Saldo (Trial Balance 6-Kolom)
 */
class Acc_buku_besar extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_ledger', 'md_acc_ledger');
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
        if (!empty($this->md_acc_ledger->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Ledger: ' . htmlspecialchars($this->md_acc_ledger->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $coaOptions = $this->md_acc_core->getCoaPostingOptions();
        $defaultCoa = !empty($coaOptions) ? (int) $coaOptions[0]->id : 0;

        $page_data['switch']       = 'accounting';
        $page_data['page_name']    = 'acc_core/v_buku_besar';
        $page_data['page_title']   = 'Buku Besar & Neraca Saldo';
        $page_data['page_desc']    = 'Histori Mutasi Akun (General Ledger) & Neraca Saldo (Trial Balance)';
        $page_data['coa_options']  = $coaOptions;
        $page_data['default_coa']  = (int) ($this->input->get('id_coa', true) ?: $defaultCoa);
        $page_data['active_tab']   = $this->input->get('tab', true) === 'tb' ? 'tb' : 'gl';
        $page_data['tgl_dari']     = $this->input->get('dari', true) ?: date('Y-m-01');
        $page_data['tgl_sampai']   = $this->input->get('sampai', true) ?: date('Y-m-t');

        $this->load->view('index', $page_data);
    }

    public function ajax_ledger()
    {
        $this->_requireAjaxAccess();
        $idCoa     = (int) $this->input->get_post('id_coa', true);
        $tglDari   = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-m-01');
        $tglSampai = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-t');

        if ($idCoa <= 0) {
            ajaxReturnDie('error', 'Pilih Akun Perkiraan terlebih dahulu.');
        }
        $res = $this->md_acc_ledger->getGeneralLedger($idCoa, $tglDari, $tglSampai);
        if (!$res) {
            ajaxReturnDie('error', 'Akun Perkiraan tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $res);
    }

    public function ajax_trial_balance()
    {
        $this->_requireAjaxAccess();
        $tglDari   = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-m-01');
        $tglSampai = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-t');
        $hideZero  = $this->input->get_post('hide_zero', true) !== '0';

        $res = $this->md_acc_ledger->getTrialBalance($tglDari, $tglSampai, $hideZero);
        ajaxReturnDie('success', 'OK', $res);
    }

    public function export_ledger_excel()
    {
        $this->_requirePageAccess();
        $idCoa     = (int) $this->input->get('id_coa', true);
        $tglDari   = trim((string) $this->input->get('tgl_dari', true)) ?: date('Y-m-01');
        $tglSampai = trim((string) $this->input->get('tgl_sampai', true)) ?: date('Y-m-t');
        $data      = $this->md_acc_ledger->getGeneralLedger($idCoa, $tglDari, $tglSampai);
        if (!$data) {
            show_error('Akun Perkiraan tidak ditemukan.', 404);
            return;
        }

        $coa      = $data['coa'];
        $headers  = ['Tanggal', 'No. Jurnal', 'Sumber', 'No. Referensi', 'Keterangan', 'Debit (IDR)', 'Kredit (IDR)', 'Saldo (IDR)'];
        $filename = 'Buku_Besar_' . preg_replace('/[^A-Za-z0-9\-]/', '_', $coa->kode_akun) . '_' . date('Ymd');

        $rows = [];
        $rows[] = [$tglDari, '-', 'SALDO_AWAL', '-', 'Saldo Awal Sebelum ' . $tglDari, 0, 0, $data['saldo_awal']];
        foreach ($data['rows'] as $r) {
            $rows[] = [
                $r->tgl_jurnal,
                $r->no_jurnal,
                $r->sumber_modul,
                $r->sumber_no ?: '-',
                $r->keterangan ?: ($r->header_deskripsi ?: '-'),
                (float) $r->debit_idr,
                (float) $r->kredit_idr,
                (float) $r->saldo_berjalan,
            ];
        }
        $rows[] = ['', '', 'TOTAL', '', 'Total Mutasi & Saldo Akhir', $data['total_debit'], $data['total_kredit'], $data['saldo_akhir']];

        $this->_outputExcelOrCsv($filename, 'Buku Besar ' . $coa->kode_akun, $headers, $rows);
    }

    public function export_tb_excel()
    {
        $this->_requirePageAccess();
        $tglDari   = trim((string) $this->input->get('tgl_dari', true)) ?: date('Y-m-01');
        $tglSampai = trim((string) $this->input->get('tgl_sampai', true)) ?: date('Y-m-t');
        $hideZero  = $this->input->get('hide_zero', true) !== '0';
        $data      = $this->md_acc_ledger->getTrialBalance($tglDari, $tglSampai, $hideZero);

        $headers  = ['Kode Akun', 'Nama Akun', 'Tipe Akun', 'Awal Debit', 'Awal Kredit', 'Mutasi Debit', 'Mutasi Kredit', 'Akhir Debit', 'Akhir Kredit'];
        $filename = 'Neraca_Saldo_' . str_replace('-', '', $tglDari) . '_' . str_replace('-', '', $tglSampai);

        $rows = [];
        foreach ($data['rows'] as $r) {
            $rows[] = [
                $r->kode_akun,
                $r->nama_akun,
                $r->tipe_label,
                $r->awal_debit,
                $r->awal_kredit,
                $r->mutasi_debit,
                $r->mutasi_kredit,
                $r->akhir_debit,
                $r->akhir_kredit,
            ];
        }
        $t = $data['totals'];
        $rows[] = ['', 'TOTAL NERACA SALDO', '', $t['awal_d'], $t['awal_k'], $t['mut_d'], $t['mut_k'], $t['akhir_d'], $t['akhir_k']];

        $this->_outputExcelOrCsv($filename, 'Neraca Saldo', $headers, $rows);
    }

    private function _outputExcelOrCsv($filename, $sheetTitle, array $headers, array $rows)
    {
        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet       = $spreadsheet->getActiveSheet();
            $sheet->setTitle(substr($sheetTitle, 0, 31));
            $sheet->fromArray($headers, null, 'A1');
            if (!empty($rows)) {
                $sheet->fromArray($rows, null, 'A2');
            }
            $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
            $sheet->getStyle('A1:' . $lastCol . '1')->getFont()->setBold(true);
            for ($c = 1; $c <= count($headers); $c++) {
                $colStr = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
                $sheet->getColumnDimension($colStr)->setAutoSize(true);
            }
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save('php://output');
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
}
