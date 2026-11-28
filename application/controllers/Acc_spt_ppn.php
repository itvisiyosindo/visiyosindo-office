<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_spt_ppn
 * Rekapitulasi SPT Masa PPN (Keluaran vs Masukan + Retur + Rekonsiliasi GL + Jurnal Netting Masa).
 */
class Acc_spt_ppn extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_tax', 'md_acc_tax');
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
        if (!empty($this->md_acc_tax->lastSchemaError)) {
            show_error('Gagal inisialisasi SPT Masa PPN: ' . htmlspecialchars($this->md_acc_tax->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']        = 'accounting';
        $page_data['page_name']     = 'acc_core/v_spt_ppn';
        $page_data['page_title']    = 'Rekap SPT Masa PPN';
        $page_data['page_desc']     = 'Rekapitulasi PPN Keluaran vs PPN Masukan (Lokal & PIB Impor), Retur Pajak & Jurnal Netting Masa';
        $page_data['default_masa']  = (int) date('n');
        $page_data['default_tahun'] = (int) date('Y');

        $this->load->view('index', $page_data);
    }

    public function ajax_summary()
    {
        $this->_requireAjaxAccess();
        $masa  = (int) ($this->input->get_post('masa', true) ?: date('n'));
        $tahun = (int) ($this->input->get_post('tahun', true) ?: date('Y'));
        ajaxReturnDie('success', 'OK', $this->md_acc_tax->getSptMasaPpnData($masa, $tahun));
    }

    public function ajax_post_netting()
    {
        $this->_requireAjaxAccess();
        $masa  = (int) ($this->input->post('masa', true) ?: date('n'));
        $tahun = (int) ($this->input->post('tahun', true) ?: date('Y'));
        $res   = $this->md_acc_tax->postClosingPpnJournal($masa, $tahun, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Jurnal Netting SPT Masa PPN', "Masa {$masa}/{$tahun} -> " . $res['no_jurnal']);
        ajaxReturnDie('success', 'Jurnal Netting PPN Masa berhasil diposting: ' . $res['no_jurnal'], $res);
    }

    public function export_spt_excel()
    {
        $this->_requirePageAccess();
        $masa  = (int) ($this->input->get('masa', true) ?: date('n'));
        $tahun = (int) ($this->input->get('tahun', true) ?: date('Y'));
        $d     = $this->md_acc_tax->getSptMasaPpnData($masa, $tahun);
        $s     = $d['spt'];

        $rows = [
            ['REKAPITULASI SPT MASA PPN', sprintf('%02d/%04d', $masa, $tahun), ''],
            ['Komponen', 'DPP (IDR)', 'PPN (IDR)'],
            ['I.A. Penyerahan PPN Dipungut Sendiri (01/04/05/06/09)', $s['keluaran']['sendiri_dpp'], $s['keluaran']['sendiri_ppn']],
            ['I.B. Penyerahan ke Pemungut Bendaharawan/RS Negeri (02/03)', $s['keluaran']['pemungut_dpp'], $s['keluaran']['pemungut_ppn']],
            ['I.C. Penyerahan Tidak Dipungut / Dibebaskan (07/08)', $s['keluaran']['bebas_dpp'], $s['keluaran']['bebas_ppn']],
            ['I.D. Dikurangi: Nota Retur Penjualan', -$s['keluaran']['retur_jual_dpp'], -$s['keluaran']['retur_jual_ppn']],
            ['TOTAL PPN KELUARAN DIPUNGUT SENDIRI (NETTO)', '', $s['keluaran']['net_keluaran_ppn']],
            ['II.A. Pajak Masukan Pembelian Lokal (Dikreditkan)', $s['masukan']['lokal_dpp'], $s['masukan']['lokal_ppn']],
            ['II.B. Pajak Masukan PIB Impor (Dikreditkan)', $s['masukan']['impor_dpp'], $s['masukan']['impor_ppn']],
            ['II.C. Dikurangi: Nota Retur Pembelian', -$s['masukan']['retur_beli_dpp'], -$s['masukan']['retur_beli_ppn']],
            ['II.D. Pajak Masukan Tidak Dapat Dikreditkan (Info)', $s['masukan']['non_kredit_dpp'], $s['masukan']['non_kredit_ppn']],
            ['TOTAL PAJAK MASUKAN DAPAT DIPERHITUNGKAN', '', $s['masukan']['net_masukan_kredit']],
            ['III. PPN ' . $s['status'], '', $s['kurang_lebih_bayar']],
        ];

        $filename = sprintf('Rekap_SPT_Masa_PPN_%04d_%02d', $tahun, $masa);
        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sh = $ss->getActiveSheet();
            $sh->setTitle('SPT Masa PPN');
            $sh->fromArray($rows, null, 'A1');
            $sh->getStyle('A1:C2')->getFont()->setBold(true);
            $sh->getStyle('A13:C13')->getFont()->setBold(true);
            foreach (['A', 'B', 'C'] as $col) {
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
        foreach ($rows as $r) {
            fputcsv($out, $r);
        }
        fclose($out);
        exit;
    }
}
