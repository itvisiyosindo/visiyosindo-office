<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_aset_penyusutan
 * Penyusutan Aset Tetap Bulanan (sinkron master `aset` Office VYM) + Auto-Jurnal Bulanan.
 */
class Acc_aset_penyusutan extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_closing', 'md_acc_closing');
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
        if (!empty($this->md_acc_closing->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Penyusutan Aset: ' . htmlspecialchars($this->md_acc_closing->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $allCoa = $this->md_acc_core->getCoaPostingOptions();
        $kasBankCoa = array_values(array_filter($allCoa, function ($c) {
            return strtoupper((string) ($c->tipe_akun ?? '')) === 'KAS_BANK' || strpos((string) $c->kode_akun, '1-11') === 0;
        }));

        $page_data['switch']        = 'accounting';
        $page_data['page_name']     = 'acc_core/v_aset_penyusutan';
        $page_data['page_title']    = 'Penyusutan Aset Tetap Bulanan';
        $page_data['page_desc']     = 'Perhitungan & Auto-Jurnal Penyusutan Aset Tetap (Garis Lurus / Saldo Menurun) terhubung ke Data Aset Office VYM';
        $page_data['coa_options']   = $allCoa;
        $page_data['kas_bank_coas'] = $kasBankCoa ?: $allCoa;
        $page_data['default_bulan'] = (int) date('n');
        $page_data['default_tahun'] = (int) date('Y');

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $tahun = (int) ($this->input->get_post('tahun', true) ?: date('Y'));
        $bulan = (int) ($this->input->get_post('bulan', true) ?: date('n'));
        $rows  = $this->md_acc_closing->getAssetsWithDepreciationPreview($tahun, $bulan);

        $totPerolehan = 0.0;
        $totBeban     = 0.0;
        $totNilaiBuku = 0.0;
        foreach ($rows as $r) {
            $totPerolehan = round($totPerolehan + (float) $r->nilai_perolehan_num, 2);
            $totBeban     = round($totBeban + (float) $r->preview_beban, 2);
            $totNilaiBuku = round($totNilaiBuku + (float) $r->nilai_buku_akhir, 2);
        }
        ajaxReturnDie('success', 'OK', [
            'rows'    => $rows,
            'summary' => ['count' => count($rows), 'perolehan' => $totPerolehan, 'beban' => $totBeban, 'nilai_buku' => $totNilaiBuku],
        ]);
    }

    public function ajax_update_config()
    {
        $this->_requireAjaxAccess();
        $idAset = (int) $this->input->post('id_aset', true);
        if ($idAset <= 0) {
            ajaxReturnDie('error', 'Aset tidak valid.');
        }
        $this->md_acc_closing->updateAssetConfig($idAset, [
            'kelompok_fiskal'         => (int) $this->input->post('kelompok_fiskal', true),
            'metode_penyusutan'       => trim((string) $this->input->post('metode_penyusutan', true)),
            'umur_bulan'              => (int) $this->input->post('umur_bulan', true),
            'nilai_residu'            => (float) str_replace(',', '', (string) $this->input->post('nilai_residu', true)),
            'akumulasi_awal'          => (float) str_replace(',', '', (string) $this->input->post('akumulasi_awal', true)),
            'id_coa_aset'             => (int) $this->input->post('id_coa_aset', true),
            'id_coa_akum_penyusutan'  => (int) $this->input->post('id_coa_akum_penyusutan', true),
            'id_coa_beban_penyusutan' => (int) $this->input->post('id_coa_beban_penyusutan', true),
            'is_disusutkan'           => $this->input->post('is_disusutkan', true) === '0' ? 0 : 1,
        ]);
        addlog('Konfigurasi Penyusutan Aset', 'Update setting penyusutan aset #' . $idAset);
        ajaxReturnDie('success', 'Konfigurasi penyusutan aset berhasil disimpan.', true);
    }

    public function ajax_post_depreciation()
    {
        $this->_requireAjaxAccess();
        $tahun = (int) ($this->input->post('tahun', true) ?: date('Y'));
        $bulan = (int) ($this->input->post('bulan', true) ?: date('n'));
        $res   = $this->md_acc_closing->postMonthlyDepreciation($tahun, $bulan, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Posting Penyusutan Aset', "Susut {$res['count']} aset ({$bulan}/{$tahun}) -> {$res['no_jurnal']}");
        ajaxReturnDie('success', "Penyusutan {$res['count']} aset periode {$bulan}/{$tahun} berhasil diposting ({$res['no_jurnal']}).", $res);
    }

    public function ajax_void_depreciation()
    {
        $this->_requireAjaxAccess();
        $tahun  = (int) ($this->input->post('tahun', true) ?: date('Y'));
        $bulan  = (int) ($this->input->post('bulan', true) ?: date('n'));
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Void penyusutan aset bulanan';
        $res    = $this->md_acc_closing->voidMonthlyDepreciation($tahun, $bulan, $reason, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Penyusutan Aset', "Void penyusutan {$bulan}/{$tahun}");
        ajaxReturnDie('success', "Penyusutan periode {$bulan}/{$tahun} berhasil di-VOID.", true);
    }

    public function ajax_dispose_asset()
    {
        $this->_requireAjaxAccess();
        $idAset   = (int) $this->input->post('id_aset', true);
        $tglJual  = trim((string) $this->input->post('tgl_jual', true)) ?: date('Y-m-d');
        $harga    = (float) str_replace(',', '', (string) $this->input->post('harga_jual', true));
        $idBank   = (int) $this->input->post('id_coa_kas_bank', true);
        $alasan   = trim((string) $this->input->post('alasan', true)) ?: 'Penjualan / Pelepasan Aset';

        $res = $this->md_acc_closing->disposeAsset($idAset, $tglJual, $harga, $idBank, $alasan, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Pelepasan Aset Tetap', "Asset #{$idAset} ({$res['no_jurnal']})");
        ajaxReturnDie('success', 'Pelepasan / penjualan aset berhasil dijurnal (' . $res['no_jurnal'] . ').', $res);
    }

    public function export_excel()
    {
        $this->_requirePageAccess();
        $tahun = (int) ($this->input->get('tahun', true) ?: date('Y'));
        $bulan = (int) ($this->input->get('bulan', true) ?: date('n'));
        $rows  = $this->md_acc_closing->getAssetsWithDepreciationPreview($tahun, $bulan);

        $headers = ['Kode', 'Nama Aset', 'Kategori', 'Tgl Beli', 'Metode', 'Umur (Bln)', 'Harga Perolehan', 'Akum. Sebelumnya', 'Penyusutan Bulan Ini', 'Nilai Buku Akhir', 'Status'];
        $data    = [];
        foreach ($rows as $r) {
            $data[] = [$r->kode ?: '-', $r->nama, $r->kategori, $r->tgl_pembelian ?: '-', $r->metode_penyusutan ?? 'GARIS_LURUS', $r->umur_bulan ?? 48, $r->nilai_perolehan_num, $r->akumulasi_sebelumnya, $r->preview_beban, $r->nilai_buku_akhir, $r->is_posted_period ? 'POSTED' : 'PREVIEW'];
        }
        $filename = sprintf('Penyusutan_Aset_%04d_%02d', $tahun, $bulan);
        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sh = $ss->getActiveSheet();
            $sh->setTitle('Penyusutan Aset');
            $sh->fromArray($headers, null, 'A1');
            $sh->fromArray($data, null, 'A2');
            $sh->getStyle('A1:K1')->getFont()->setBold(true);
            foreach (range('A', 'K') as $col) {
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
        foreach ($data as $d) {
            fputcsv($out, $d);
        }
        fclose($out);
        exit;
    }
}
