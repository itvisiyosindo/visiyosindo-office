<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_persediaan
 * Valuasi Persediaan (Qty + Rp), Kartu Stok Bernilai, & Inisialisasi HPP / Saldo Awal Stok Cut-Off
 */
class Acc_persediaan extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_inventory', 'md_acc_inventory');
        $this->load->library('Accounting_engine', null, 'acc_engine');
        $this->load->library('Inventory_valuation', null, 'inv_val');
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
        if (!empty($this->md_acc_inventory->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Persediaan Accounting: ' . htmlspecialchars($this->md_acc_inventory->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $barangOptions = $this->md_acc_inventory->getBarangOptions();
        $pengaturan    = $this->md_acc_core->getPengaturan();
        $cutOffStart   = !empty($pengaturan->tgl_mulai_cut_off) ? $pengaturan->tgl_mulai_cut_off : '2027-01-01';
        $defaultCutOff = date('Y-m-d', strtotime($cutOffStart . ' -1 day'));

        $page_data['switch']         = 'accounting';
        $page_data['page_name']      = 'acc_core/v_persediaan';
        $page_data['page_title']     = 'Kartu Stok & Valuasi Persediaan (HPP)';
        $page_data['page_desc']      = 'Valuasi Stok Multi-Gudang (Average / FIFO), Kartu Stok Bernilai Rupiah & Cut-Off HPP Awal';
        $page_data['gudang_list']    = $this->md_acc_inventory->getGudangOptions();
        $page_data['kategori_list']  = $this->md_acc_inventory->getKategoriOptions();
        $page_data['barang_list']    = $barangOptions;
        $page_data['coa_options']    = $this->md_acc_core->getCoaPostingOptions();
        $page_data['metode_hpp']     = $this->inv_val->getActiveMethod();
        $page_data['default_barang'] = !empty($barangOptions) ? (int) $barangOptions[0]->id_barang : 0;
        $page_data['tgl_dari']       = date('Y-m-01');
        $page_data['tgl_sampai']     = date('Y-m-t');
        $page_data['default_cutoff'] = $defaultCutOff;

        $this->load->view('index', $page_data);
    }

    public function ajax_valuation()
    {
        $this->_requireAjaxAccess();
        $filters = [
            'id_gudang'   => $this->input->get_post('id_gudang', true),
            'id_kategori' => $this->input->get_post('id_kategori', true),
            'keyword'     => $this->input->get_post('keyword', true),
            'only_stock'  => $this->input->get_post('only_stock', true),
        ];
        $res = $this->md_acc_inventory->getValuationSummary($filters);
        ajaxReturnDie('success', 'OK', $res);
    }

    public function ajax_stock_card()
    {
        $this->_requireAjaxAccess();
        $idBarang  = (int) $this->input->get_post('id_barang', true);
        $idGudang  = (int) $this->input->get_post('id_gudang', true);
        $tglDari   = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-m-01');
        $tglSampai = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-t');

        if ($idBarang <= 0) {
            ajaxReturnDie('error', 'Pilih Barang terlebih dahulu.');
        }
        $res = $this->md_acc_inventory->getStockCard($idBarang, $idGudang, $tglDari, $tglSampai);
        if (!$res) {
            ajaxReturnDie('error', 'Data barang tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $res);
    }

    public function ajax_update_item_cost()
    {
        $this->_requireAjaxAccess();
        $idBarang   = (int) $this->input->post('id_barang', true);
        $hargaBeli  = (float) str_replace(',', '', (string) $this->input->post('harga_beli_terakhir', true));
        $avgCost    = (float) str_replace(',', '', (string) $this->input->post('avg_cost_idr', true));
        $coaInv     = (int) $this->input->post('id_coa_persediaan', true);
        $coaJual    = (int) $this->input->post('id_coa_penjualan', true);
        $coaHpp     = (int) $this->input->post('id_coa_hpp', true);

        if ($idBarang <= 0) {
            ajaxReturnDie('error', 'Barang tidak valid.');
        }

        $this->db->where('id_barang', $idBarang)->update('barang', [
            'harga_beli_terakhir' => max(0, $hargaBeli),
            'avg_cost_idr'        => max(0, $avgCost),
            'id_coa_persediaan'   => $coaInv > 0 ? $coaInv : null,
            'id_coa_penjualan'    => $coaJual > 0 ? $coaJual : null,
            'id_coa_hpp'          => $coaHpp > 0 ? $coaHpp : null,
        ]);

        addlog('Update HPP Barang', 'Memperbarui HPP & pemetaan COA untuk barang ID #' . $idBarang);
        ajaxReturnDie('success', 'Data HPP & akun barang diperbarui.', true);
    }

    public function ajax_load_physical_snapshot()
    {
        $this->_requireAjaxAccess();
        $idGudang = (int) $this->input->get_post('id_gudang', true);
        $rows     = $this->md_acc_inventory->getWarehousePhysicalSnapshot($idGudang);
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_init_opening_stock()
    {
        $this->_requireAjaxAccess();
        $tglCutOff   = trim((string) $this->input->post('tgl_cut_off', true)) ?: '2026-12-31';
        $postJournal = $this->input->post('post_journal', true) === '1';

        $barangIds = (array) $this->input->post('id_barang');
        $gudangIds = (array) $this->input->post('id_gudang');
        $qtys      = (array) $this->input->post('qty');
        $costs     = (array) $this->input->post('unit_cost_idr');

        $periodCheck = $this->acc_engine->assertPeriodOpen($tglCutOff);
        if ($postJournal && !$periodCheck['ok']) {
            ajaxReturnDie('error', $periodCheck['error']);
        }

        $offsetCoa = $this->acc_engine->getDefaultCoaId('coa_saldo_awal_ekuitas');
        $this->db->trans_begin();

        $created = 0;
        $totVal  = 0.0;
        foreach ($barangIds as $idx => $bid) {
            $idBarang = (int) $bid;
            $idGudang = (int) ($gudangIds[$idx] ?? 0);
            $qty      = round((float) ($qtys[$idx] ?? 0), 4);
            $cost     = round((float) str_replace(',', '', (string) ($costs[$idx] ?? 0)), 4);
            if ($idBarang <= 0 || $idGudang <= 0 || $qty <= 0 || $cost <= 0) {
                continue;
            }

            $existingLayer = $this->db->where('id_barang', $idBarang)
                ->where('id_gudang', $idGudang)
                ->where('sumber_modul', 'OPENING_STOCK')
                ->where('tgl_masuk', $tglCutOff)
                ->count_all_results('acc_stok_layer');
            if ($existingLayer > 0) {
                continue;
            }

            $res = $this->inv_val->recordStockIn([
                'tgl_transaksi' => $tglCutOff,
                'id_barang'     => $idBarang,
                'id_gudang'     => $idGudang,
                'jenis_mutasi'  => 'OPENING',
                'sumber_modul'  => 'OPENING_STOCK',
                'sumber_no'     => 'OS-' . str_replace('-', '', $tglCutOff),
                'unit_cost_idr' => $cost,
                'qty'           => $qty,
                'keterangan'    => 'Saldo Awal Persediaan Cut-Off ' . $tglCutOff,
            ], $postJournal, $offsetCoa);

            if ($res['ok']) {
                $created++;
                $totVal = round($totVal + $res['total_cost'], 2);
            }
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            ajaxReturnDie('error', 'Gagal menginisialisasi saldo awal stok.');
        }
        $this->db->trans_commit();

        addlog('Saldo Awal Stok', 'Inisialisasi ' . $created . ' item saldo awal persediaan per ' . $tglCutOff . ' senilai Rp ' . number_format($totVal, 0, ',', '.'));
        ajaxReturnDie('success', $created . ' baris saldo awal stok berhasil dicatat (Total Rp ' . number_format($totVal, 0, ',', '.') . ').', ['count' => $created, 'total' => $totVal]);
    }

    public function download_hpp_template()
    {
        $this->_requirePageAccess();
        $rows    = $this->md_acc_inventory->getBarangOptions();
        $headers = ['Kode Barang', 'Nama Barang', 'Satuan', 'Harga Beli Terakhir (IDR)', 'HPP Rata-Rata / Awal (IDR)'];
        $data    = [];
        foreach ($rows as $r) {
            $data[] = [
                $r->kode_barang,
                $r->nama_barang,
                $r->nama_satuan ?: 'Unit',
                (float) $r->harga_beli_terakhir,
                (float) $r->avg_cost_idr,
            ];
        }
        $this->_exportSheet('Template_HPP_Barang_VYM', 'Master HPP Barang', $headers, $data);
    }

    public function ajax_import_hpp_excel()
    {
        $this->_requireAjaxAccess();
        if (empty($_FILES['file_hpp']['tmp_name'])) {
            ajaxReturnDie('error', 'Pilih file Excel/CSV HPP Barang terlebih dahulu.');
        }
        $tmp = $_FILES['file_hpp']['tmp_name'];
        $ext = strtolower(pathinfo((string) $_FILES['file_hpp']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            ajaxReturnDie('error', 'Format harus .xlsx, .xls, atau .csv.');
        }

        $raw = [];
        try {
            if ($ext === 'csv') {
                if (($fh = fopen($tmp, 'r')) !== false) {
                    while (($line = fgetcsv($fh, 0, ',')) !== false) {
                        $raw[] = $line;
                    }
                    fclose($fh);
                }
            } else {
                if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                    ajaxReturnDie('error', 'Library PhpSpreadsheet tidak tersedia. Simpan sebagai .CSV lalu import ulang.');
                }
                $ss  = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmp);
                $raw = $ss->getActiveSheet()->toArray(null, true, true, false);
            }
        } catch (\Throwable $e) {
            ajaxReturnDie('error', 'Gagal membaca file: ' . $e->getMessage());
        }

        if (count($raw) < 2) {
            ajaxReturnDie('error', 'File kosong.');
        }

        $updated = 0;
        for ($i = 1; $i < count($raw); $i++) {
            $kode = trim((string) ($raw[$i][0] ?? ''));
            if ($kode === '') {
                continue;
            }
            $harga = (float) str_replace([',', 'Rp', ' '], '', (string) ($raw[$i][3] ?? 0));
            $hpp   = (float) str_replace([',', 'Rp', ' '], '', (string) ($raw[$i][4] ?? $harga));
            if ($hpp <= 0 && $harga > 0) {
                $hpp = $harga;
            }
            $this->db->where('kode_barang', $kode)->update('barang', [
                'harga_beli_terakhir' => max(0, $harga),
                'avg_cost_idr'        => max(0, $hpp),
            ]);
            if ($this->db->affected_rows() > 0) {
                $updated++;
            }
        }

        addlog('Import HPP Barang', 'Import master HPP untuk ' . $updated . ' barang.');
        ajaxReturnDie('success', $updated . ' barang berhasil diperbarui master HPP-nya.', ['updated' => $updated]);
    }

    public function export_valuation_excel()
    {
        $this->_requirePageAccess();
        $res = $this->md_acc_inventory->getValuationSummary([
            'id_gudang'   => $this->input->get('id_gudang', true),
            'id_kategori' => $this->input->get('id_kategori', true),
            'keyword'     => $this->input->get('keyword', true),
            'only_stock'  => $this->input->get('only_stock', true),
        ]);
        $headers = ['Kode Barang', 'Nama Barang', 'Kategori', 'Satuan', 'Qty Fisik Gudang', 'Qty Layer HPP', 'HPP / Unit (IDR)', 'Total Nilai Valuasi (IDR)'];
        $rows    = [];
        foreach ($res['rows'] as $r) {
            $rows[] = [
                $r->kode_barang,
                $r->nama_barang,
                $r->nama_kategori ?: '-',
                $r->nama_satuan ?: 'Unit',
                (float) $r->phys_qty,
                (float) $r->layer_qty,
                (float) $r->unit_cost_eff,
                (float) $r->layer_value,
            ];
        }
        $rows[] = ['', 'TOTAL VALUASI PERSEDIAAN', '', '', $res['stats']['total_phys'], $res['stats']['total_qty'], '', $res['stats']['total_value']];
        $this->_exportSheet('Valuasi_Persediaan_' . date('Ymd'), 'Valuasi Persediaan', $headers, $rows);
    }

    public function export_stock_card_excel()
    {
        $this->_requirePageAccess();
        $idBarang  = (int) $this->input->get('id_barang', true);
        $idGudang  = (int) $this->input->get('id_gudang', true);
        $tglDari   = trim((string) $this->input->get('tgl_dari', true)) ?: date('Y-m-01');
        $tglSampai = trim((string) $this->input->get('tgl_sampai', true)) ?: date('Y-m-t');
        $res       = $this->md_acc_inventory->getStockCard($idBarang, $idGudang, $tglDari, $tglSampai);
        if (!$res) {
            show_error('Barang tidak ditemukan.', 404);
            return;
        }
        $headers = ['Tanggal', 'Gudang', 'Mutasi', 'No. Dokumen', 'Batch', 'Masuk', 'Keluar', 'HPP/Unit', 'Nilai Mutasi (Rp)', 'Saldo Qty', 'Saldo Nilai (Rp)'];
        $rows    = [[$tglDari, '-', 'OPENING', '-', '-', 0, 0, 0, 0, $res['open_qty'], $res['open_val']]];
        foreach ($res['rows'] as $r) {
            $rows[] = [
                $r->tgl_transaksi,
                $r->nama_gudang ?: 'Semua',
                $r->jenis_mutasi,
                $r->sumber_no ?: '-',
                $r->no_batch ?: '-',
                (float) $r->qty_masuk,
                (float) $r->qty_keluar,
                (float) $r->unit_cost_idr,
                (float) $r->nilai_mutasi_idr,
                (float) $r->run_qty,
                (float) $r->run_val,
            ];
        }
        $this->_exportSheet('Kartu_Stok_' . preg_replace('/[^A-Za-z0-9]/', '_', $res['barang']->kode_barang), 'Kartu Stok', $headers, $rows);
    }

    private function _exportSheet($filename, $title, array $headers, array $rows)
    {
        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $ss    = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $ss->getActiveSheet();
            $sheet->setTitle(substr($title, 0, 31));
            $sheet->fromArray($headers, null, 'A1');
            if (!empty($rows)) {
                $sheet->fromArray($rows, null, 'A2');
            }
            $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
            $sheet->getStyle('A1:' . $lastCol . '1')->getFont()->setBold(true);
            for ($c = 1; $c <= count($headers); $c++) {
                $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
            }
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss);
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
