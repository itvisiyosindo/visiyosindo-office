<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_saldo_awal
 * Input & Import Excel Saldo Awal Cut-Off (31 Desember 2026) dari Accurate
 */
class Acc_saldo_awal extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_ledger', 'md_acc_ledger');
        $this->load->model('Md_acc_sales', 'md_acc_sales');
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
        if (!empty($this->md_acc_ledger->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Saldo Awal: ' . htmlspecialchars($this->md_acc_ledger->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $pengaturan = $this->md_acc_core->getPengaturan();
        $cutOffStart = !empty($pengaturan->tgl_mulai_cut_off) ? $pengaturan->tgl_mulai_cut_off : '2027-01-01';
        $defaultCutOff = date('Y-m-d', strtotime($cutOffStart . ' -1 day'));

        $page_data['switch']          = 'accounting';
        $page_data['page_name']       = 'acc_core/v_saldo_awal';
        $page_data['page_title']      = 'Saldo Awal Akun (Cut-Off Accurate)';
        $page_data['page_desc']       = 'Migrasi Saldo Awal Neraca per Tanggal Cut-Off & Auto-Offset Ekuitas (3-1002)';
        $page_data['default_cutoff']  = $this->input->get('tgl', true) ?: $defaultCutOff;
        $page_data['pengaturan']      = $pengaturan;
        $page_data['customers']       = $this->md_acc_sales->getCustomerOptions();
        $page_data['suppliers']       = $this->md_acc_purchase->getUnifiedSuppliers();
        $page_data['currencies']      = $this->md_acc_core->getMataUangList();

        $this->load->view('index', $page_data);
    }

    public function ajax_load()
    {
        $this->_requireAjaxAccess();
        $tglRaw    = trim((string) $this->input->get_post('tgl_cut_off', true));
        $tglCutOff = $tglRaw ? date('Y-m-d', strtotime($tglRaw)) : '2026-12-31';

        $data = $this->md_acc_ledger->getOpeningBalances($tglCutOff);
        ajaxReturnDie('success', 'OK', $data);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();

        $tglRaw           = trim((string) $this->input->post('tgl_cut_off', true));
        $tglCutOff        = $tglRaw ? date('Y-m-d', strtotime($tglRaw)) : '2026-12-31';
        $postToJournal    = $this->input->post('post_to_journal', true) === '1';
        $autoOffsetEquity = $this->input->post('auto_offset_equity', true) !== '0';

        $coaIds  = (array) $this->input->post('id_coa');
        $debits  = (array) $this->input->post('debit_idr');
        $credits = (array) $this->input->post('kredit_idr');
        $cats    = (array) $this->input->post('catatan');

        $items = [];
        foreach ($coaIds as $idx => $cid) {
            $items[] = [
                'id_coa'     => (int) $cid,
                'debit_idr'  => Md_acc_core::parseMoney($debits[$idx] ?? 0),
                'kredit_idr' => Md_acc_core::parseMoney($credits[$idx] ?? 0),
                'catatan'    => trim((string) ($cats[$idx] ?? '')),
            ];
        }

        $res = $this->md_acc_ledger->saveOpeningBalances(
            $tglCutOff,
            $items,
            $postToJournal,
            $autoOffsetEquity,
            (int) sessPenggunaId(),
            $this->acc_engine
        );

        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }

        $msg = $postToJournal
            ? 'Saldo Awal per ' . date('d/m/Y', strtotime($tglCutOff)) . ' berhasil diposting ke jurnal ' . ($res['posted_jurnal']['no_jurnal'] ?? '') . '.'
            : 'Draft Saldo Awal berhasil disimpan (' . $res['count'] . ' akun bernilai).';

        addlog('Saldo Awal Cut-Off', $msg);
        ajaxReturnDie('success', $msg, $res);
    }

    public function download_template()
    {
        $this->_requirePageAccess();
        $tglCutOff = trim((string) $this->input->get('tgl', true)) ?: '2026-12-31';
        $data      = $this->md_acc_ledger->getOpeningBalances($tglCutOff);

        $headers = ['No. Akun', 'Nama Akun', 'Tipe Akun', 'Debit (IDR)', 'Kredit (IDR)', 'Catatan'];
        $rows    = [];
        foreach ($data['rows'] as $r) {
            $rows[] = [
                $r->kode_akun,
                $r->nama_akun,
                $r->tipe_label,
                (float) $r->debit_idr,
                (float) $r->kredit_idr,
                $r->catatan ?: '',
            ];
        }

        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet       = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Saldo Awal ' . $tglCutOff);
            $sheet->fromArray($headers, null, 'A1');
            if (!empty($rows)) {
                $sheet->fromArray($rows, null, 'A2');
            }
            $sheet->getStyle('A1:F1')->getFont()->setBold(true);
            foreach (range('A', 'F') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Template_Saldo_Awal_' . str_replace('-', '', $tglCutOff) . '.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save('php://output');
            exit;
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment;filename="Template_Saldo_Awal_' . str_replace('-', '', $tglCutOff) . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, $headers);
        foreach ($rows as $r) {
            fputcsv($out, $r);
        }
        fclose($out);
        exit;
    }

    public function ajax_import_excel()
    {
        $this->_requireAjaxAccess();
        $tglCutOff = trim((string) $this->input->post('tgl_cut_off', true)) ?: '2026-12-31';

        if (empty($_FILES['file_sa']['tmp_name'])) {
            ajaxReturnDie('error', 'Pilih file Excel/CSV Saldo Awal terlebih dahulu.');
        }

        $tmpPath = $_FILES['file_sa']['tmp_name'];
        $ext     = strtolower(pathinfo((string) $_FILES['file_sa']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            ajaxReturnDie('error', 'Format file harus .xlsx, .xls, atau .csv.');
        }

        $rawRows = [];
        try {
            if ($ext === 'csv') {
                if (($fh = fopen($tmpPath, 'r')) !== false) {
                    while (($line = fgetcsv($fh, 0, ',')) !== false) {
                        $rawRows[] = $line;
                    }
                    fclose($fh);
                }
            } else {
                if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                    ajaxReturnDie('error', 'Library PhpSpreadsheet tidak tersedia. Simpan file sebagai .CSV lalu upload ulang.');
                }
                $ss      = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpPath);
                $rawRows = $ss->getActiveSheet()->toArray(null, true, true, false);
            }
        } catch (\Throwable $e) {
            ajaxReturnDie('error', 'Gagal membaca file: ' . $e->getMessage());
        }

        if (count($rawRows) < 2) {
            ajaxReturnDie('error', 'File kosong atau tidak memiliki baris data.');
        }

        $colMap    = [];
        $headerIdx = 0;
        for ($i = 0; $i < min(5, count($rawRows)); $i++) {
            $cand = [];
            foreach ($rawRows[$i] as $idx => $cell) {
                $h = strtolower(trim((string) $cell));
                if (!isset($cand['kode']) && (strpos($h, 'no. akun') !== false || strpos($h, 'kode akun') !== false || $h === 'kode' || $h === 'no akun')) {
                    $cand['kode'] = $idx;
                } elseif (!isset($cand['debit']) && strpos($h, 'debit') !== false) {
                    $cand['debit'] = $idx;
                } elseif (!isset($cand['kredit']) && (strpos($h, 'kredit') !== false || strpos($h, 'credit') !== false)) {
                    $cand['kredit'] = $idx;
                } elseif (!isset($cand['catatan']) && (strpos($h, 'catatan') !== false || strpos($h, 'memo') !== false)) {
                    $cand['catatan'] = $idx;
                }
            }
            if (isset($cand['kode']) && (isset($cand['debit']) || isset($cand['kredit']))) {
                $colMap    = $cand;
                $headerIdx = $i;
                break;
            }
        }

        if (!isset($colMap['kode'])) {
            ajaxReturnDie('error', 'Kolom "No. Akun / Kode Akun" dan "Debit/Kredit" tidak ditemukan.');
        }

        $items     = [];
        $notFound  = [];
        for ($i = $headerIdx + 1; $i < count($rawRows); $i++) {
            $row  = $rawRows[$i];
            $kode = trim((string) ($row[$colMap['kode']] ?? ''));
            if ($kode === '') {
                continue;
            }
            $coa = $this->md_acc_core->getCoaByKode($kode);
            if (!$coa) {
                $notFound[] = $kode;
                continue;
            }
            if ((int) $coa->is_header === 1) {
                continue;
            }
            $d = isset($colMap['debit']) ? Md_acc_core::parseMoney($row[$colMap['debit']] ?? 0) : 0.0;
            $k = isset($colMap['kredit']) ? Md_acc_core::parseMoney($row[$colMap['kredit']] ?? 0) : 0.0;
            $items[] = [
                'id_coa'     => (int) $coa->id,
                'debit_idr'  => max(0, $d),
                'kredit_idr' => max(0, $k),
                'catatan'    => isset($colMap['catatan']) ? trim((string) ($row[$colMap['catatan']] ?? '')) : 'Import Saldo Awal Excel',
            ];
        }

        $res = $this->md_acc_ledger->saveOpeningBalances($tglCutOff, $items, false, true, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }

        $res['not_found'] = $notFound;
        ajaxReturnDie('success', 'Import Draft Saldo Awal selesai (' . $res['count'] . ' akun bernilai). Periksa angka lalu klik Posting Saldo Awal.', $res);
    }

    private function _outputTabular(array $headers, array $rows, $sheetTitle, $filenameBase)
    {
        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sh = $ss->getActiveSheet();
            $sh->setTitle(substr($sheetTitle, 0, 31));
            $sh->fromArray($headers, null, 'A1');
            if (!empty($rows)) {
                $sh->fromArray($rows, null, 'A2');
            }
            $lastCol = chr(ord('A') + count($headers) - 1);
            $sh->getStyle('A1:' . $lastCol . '1')->getFont()->setBold(true);
            foreach (range('A', $lastCol) as $col) {
                $sh->getColumnDimension($col)->setAutoSize(true);
            }
            $wr = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filenameBase . '.xlsx"');
            header('Cache-Control: max-age=0');
            $wr->save('php://output');
            exit;
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment;filename="' . $filenameBase . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, $headers);
        foreach ($rows as $r) {
            fputcsv($out, $r);
        }
        fclose($out);
        exit;
    }

    private function _parseUploadedRows($fieldName)
    {
        if (empty($_FILES[$fieldName]['tmp_name'])) {
            return ['ok' => false, 'error' => 'Pilih file Excel/CSV terlebih dahulu.'];
        }
        $tmpPath = $_FILES[$fieldName]['tmp_name'];
        $ext     = strtolower(pathinfo((string) $_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            return ['ok' => false, 'error' => 'Format file harus .xlsx, .xls, atau .csv.'];
        }
        $rawRows = [];
        try {
            if ($ext === 'csv') {
                if (($fh = fopen($tmpPath, 'r')) !== false) {
                    $first = fgets($fh);
                    rewind($fh);
                    $delim = ($first && substr_count($first, ';') > substr_count($first, ',')) ? ';' : ',';
                    while (($line = fgetcsv($fh, 0, $delim)) !== false) {
                        $rawRows[] = $line;
                    }
                    fclose($fh);
                }
            } else {
                if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                    return ['ok' => false, 'error' => 'Library PhpSpreadsheet tidak tersedia. Gunakan file .CSV.'];
                }
                $ss      = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpPath);
                $rawRows = $ss->getActiveSheet()->toArray(null, true, true, false);
            }
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Gagal membaca file: ' . $e->getMessage()];
        }
        if (count($rawRows) < 2) {
            return ['ok' => false, 'error' => 'File kosong atau tidak memiliki baris data.'];
        }
        return ['ok' => true, 'rows' => $rawRows];
    }

    private function _insertArCutoffInvoice(array $d, $postGl, $userId)
    {
        $idCust = (int) ($d['id_customer'] ?? 0);
        $noInv  = trim((string) ($d['no_invoice'] ?? ''));
        $tglInv = !empty($d['tgl_invoice']) ? date('Y-m-d', strtotime($d['tgl_invoice'])) : '2026-12-31';
        $tglJth = !empty($d['tgl_jatuh_tempo']) ? date('Y-m-d', strtotime($d['tgl_jatuh_tempo'])) : $tglInv;
        $curr   = strtoupper(trim((string) ($d['currency_code'] ?? 'IDR'))) ?: 'IDR';
        $kurs   = max(0.000001, (float) ($d['kurs'] ?? 1.0));
        $sisa   = round(max(0.0, (float) ($d['sisa_orig'] ?? 0)), 2);

        if ($idCust <= 0 || $noInv === '' || $sisa <= 0) {
            return ['ok' => false, 'error' => 'Customer, No. Invoice, dan Sisa Piutang > 0 wajib diisi.'];
        }
        if ($this->db->where('no_invoice', $noInv)->where('status', 1)->get('invoice')->row()) {
            return ['ok' => false, 'error' => "No. Invoice '{$noInv}' sudah ada."];
        }

        $sisaIdr = round($sisa * $kurs, 2);
        $this->db->trans_begin();
        $this->db->insert('invoice', [
            'id_customer'             => $idCust,
            'id_marketing'            => $userId,
            'id_syarat_pembayaran'    => 1,
            'id_tarif_pajak'          => 1,
            'no_invoice'              => $noInv,
            'tgl_invoice'             => $tglInv,
            'tgl_jatuh_tempo'         => $tglJth,
            'no_po'                   => 'CUTOFF-AR',
            'currency_code'           => $curr,
            'kurs'                    => $kurs,
            'sub_total'               => (string) round($sisa, 0),
            'total'                   => (string) round($sisa, 0),
            'ongkir'                  => '0',
            'total_keseluruhan'       => (string) round($sisa, 0),
            'subtotal_dec'            => $sisa,
            'diskon_dec'              => 0,
            'dpp_dec'                 => $sisa,
            'dpp_nilai_lain_dec'      => 0,
            'ppn_dec'                 => 0,
            'ongkir_dec'              => 0,
            'grand_total_dec'         => $sisa,
            'piutang_tagih_dec'       => $sisa,
            'sisa_piutang_dec'        => $sisa,
            'kode_trx_pajak'          => '01',
            'ppn_dipungut_pemungut'   => 0,
            'from_pengeluaran_barang' => 0,
            'status_barang_keluar'    => 'sudah_keluar',
            'status_posting'          => 'POSTED',
            'status_bayar'            => 'UNPAID',
            'catatan'                 => '[CUTOFF AR] Saldo awal piutang gantung per ' . $tglInv,
            'status'                  => 1,
            'perusahaan'              => 0,
        ]);
        $idInv = (int) $this->db->insert_id();

        if ($postGl && $idInv > 0) {
            $coaAr  = $this->acc_engine->getDefaultCoaId('coa_piutang_usaha');
            $coaOff = $this->md_acc_core->getCoaByKode('3-1002');
            $idOff  = $coaOff ? (int) $coaOff->id : $this->acc_engine->getDefaultCoaId('coa_saldo_awal_ekuitas');
            if (!$coaAr || !$idOff) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'COA Piutang Usaha atau Ekuitas Penyeimbang (3-1002) tidak ditemukan.'];
            }
            $jRes = $this->acc_engine->postJournal([
                'tgl_jurnal'    => $tglInv,
                'sumber_modul'  => 'CUTOFF_AR',
                'sumber_id'     => $idInv,
                'sumber_no'     => $noInv,
                'deskripsi'     => 'Cut-Off Piutang Awal ' . $noInv,
                'currency_code' => $curr,
                'kurs'          => $kurs,
                'is_auto'       => 1,
                'created_by'    => $userId,
            ], [
                ['id_coa' => $coaAr, 'debit_idr' => $sisaIdr, 'kredit_idr' => 0, 'tipe_kontak' => 'CUSTOMER', 'id_kontak' => $idCust, 'keterangan' => 'AR Cut-Off ' . $noInv],
                ['id_coa' => $idOff, 'debit_idr' => 0, 'kredit_idr' => $sisaIdr, 'keterangan' => 'Penyeimbang Cut-Off AR ' . $noInv],
            ], false);
            if (!$jRes['ok']) {
                $this->db->trans_rollback();
                return $jRes;
            }
            $this->db->where('id_invoice', $idInv)->update('invoice', ['id_jurnal' => (int) $jRes['id_jurnal']]);
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan piutang cut-off.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id_invoice' => $idInv];
    }

    private function _insertApCutoffBill(array $d, $postGl, $userId)
    {
        $sumber  = strtoupper(trim((string) ($d['sumber_pemasok'] ?? 'PEMASOK_UTAMA')));
        $idSup   = (int) ($d['id_pemasok'] ?? 0);
        $namaSup = trim((string) ($d['nama_pemasok'] ?? 'Pemasok Cut-Off'));
        $noBill  = trim((string) ($d['no_bill'] ?? ''));
        $noFakt  = trim((string) ($d['no_faktur_supplier'] ?? '')) ?: $noBill;
        $tglBill = !empty($d['tgl_bill']) ? date('Y-m-d', strtotime($d['tgl_bill'])) : '2026-12-31';
        $tglJth  = !empty($d['tgl_jatuh_tempo']) ? date('Y-m-d', strtotime($d['tgl_jatuh_tempo'])) : $tglBill;
        $curr    = strtoupper(trim((string) ($d['currency_code'] ?? 'IDR'))) ?: 'IDR';
        $kurs    = max(0.000001, (float) ($d['kurs'] ?? 1.0));
        $sisa    = round(max(0.0, (float) ($d['sisa_orig'] ?? 0)), 2);

        if ($noBill === '' || $namaSup === '' || $sisa <= 0) {
            return ['ok' => false, 'error' => 'Pemasok, No. Bill, dan Sisa Hutang > 0 wajib diisi.'];
        }
        if ($this->db->where('no_bill', $noBill)->get('acc_pembelian')->row()) {
            return ['ok' => false, 'error' => "No. Bill '{$noBill}' sudah ada."];
        }

        $sisaIdr = round($sisa * $kurs, 2);
        $coaAp   = $this->acc_engine->getDefaultCoaId('coa_hutang_usaha');
        $now     = date('Y-m-d H:i:s');
        $this->db->trans_begin();

        $this->db->insert('acc_pembelian', [
            'no_bill'               => $noBill,
            'no_faktur_supplier'    => $noFakt,
            'tgl_bill'              => $tglBill,
            'tgl_jatuh_tempo'       => $tglJth,
            'sumber_pemasok'        => $sumber,
            'id_pemasok'            => $idSup,
            'nama_pemasok'          => $namaSup,
            'currency_code'         => $curr,
            'kurs'                  => $kurs,
            'is_kena_ppn'           => 0,
            'gunakan_dpp_nilai_lain'=> 0,
            'tarif_ppn'             => 0,
            'pph_jenis'             => 'NONE',
            'pph_tarif'             => 0,
            'subtotal_orig'         => $sisa,
            'dpp_orig'              => $sisa,
            'grand_total_orig'      => $sisa,
            'hutang_bayar_orig'     => $sisa,
            'sisa_hutang_orig'      => $sisa,
            'dpp_idr'               => $sisaIdr,
            'grand_total_idr'       => $sisaIdr,
            'hutang_bayar_idr'      => $sisaIdr,
            'sisa_hutang_idr'       => $sisaIdr,
            'id_coa_hutang'         => $coaAp,
            'status_posting'        => 'POSTED',
            'status_bayar'          => 'UNPAID',
            'catatan'               => '[CUTOFF AP] Saldo awal hutang gantung per ' . $tglBill,
            'created_by'            => $userId,
            'posted_by'             => $userId,
            'posted_at'             => $now,
            'created_at'            => $now,
        ]);
        $idBill = (int) $this->db->insert_id();

        if ($postGl && $idBill > 0) {
            $coaOff = $this->md_acc_core->getCoaByKode('3-1002');
            $idOff  = $coaOff ? (int) $coaOff->id : $this->acc_engine->getDefaultCoaId('coa_saldo_awal_ekuitas');
            if (!$coaAp || !$idOff) {
                $this->db->trans_rollback();
                return ['ok' => false, 'error' => 'COA Hutang Usaha atau Ekuitas Penyeimbang (3-1002) tidak ditemukan.'];
            }
            $jRes = $this->acc_engine->postJournal([
                'tgl_jurnal'    => $tglBill,
                'sumber_modul'  => 'CUTOFF_AP',
                'sumber_id'     => $idBill,
                'sumber_no'     => $noBill,
                'deskripsi'     => 'Cut-Off Hutang Awal ' . $noBill,
                'currency_code' => $curr,
                'kurs'          => $kurs,
                'is_auto'       => 1,
                'created_by'    => $userId,
            ], [
                ['id_coa' => $idOff, 'debit_idr' => $sisaIdr, 'kredit_idr' => 0, 'keterangan' => 'Penyeimbang Cut-Off AP ' . $noBill],
                ['id_coa' => $coaAp, 'debit_idr' => 0, 'kredit_idr' => $sisaIdr, 'tipe_kontak' => 'SUPPLIER', 'id_kontak' => $idSup, 'keterangan' => 'AP Cut-Off ' . $noBill],
            ], false);
            if (!$jRes['ok']) {
                $this->db->trans_rollback();
                return $jRes;
            }
            $this->db->where('id', $idBill)->update('acc_pembelian', ['id_jurnal' => (int) $jRes['id_jurnal']]);
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Gagal menyimpan hutang cut-off.'];
        }
        $this->db->trans_commit();
        return ['ok' => true, 'id_pembelian' => $idBill];
    }

    public function ajax_list_ar_cutoff()
    {
        $this->_requireAjaxAccess();
        $rows = $this->db->select('i.id_invoice, i.no_invoice, i.tgl_invoice, i.tgl_jatuh_tempo, i.currency_code, i.kurs, i.piutang_tagih_dec, i.sisa_piutang_dec, i.status_bayar, i.id_jurnal, c.nama_customer, jh.no_jurnal')
            ->from('invoice i')
            ->join('customer c', 'c.id_customer = i.id_customer', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = i.id_jurnal', 'left')
            ->where('i.no_po', 'CUTOFF-AR')
            ->where('i.status', 1)
            ->order_by('i.id_invoice', 'DESC')
            ->get()->result();
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_add_ar_cutoff()
    {
        $this->_requireAjaxAccess();
        $res = $this->_insertArCutoffInvoice([
            'id_customer'     => $this->md_acc_sales->resolveCustomerId($this->input->post('id_customer', true)),
            'no_invoice'      => trim((string) $this->input->post('no_invoice', true)),
            'tgl_invoice'     => trim((string) $this->input->post('tgl_invoice', true)),
            'tgl_jatuh_tempo' => trim((string) $this->input->post('tgl_jatuh_tempo', true)),
            'currency_code'   => trim((string) $this->input->post('currency_code', true)),
            'kurs'            => Md_acc_core::parseMoney($this->input->post('kurs', true)),
            'sisa_orig'       => Md_acc_core::parseMoney($this->input->post('sisa_orig', true)),
        ], $this->input->post('post_gl', true) === '1', (int) sessPenggunaId());
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Cut-Off AR Awal', 'Tambah faktur piutang gantung ' . $this->input->post('no_invoice', true));
        ajaxReturnDie('success', 'Faktur Piutang Cut-Off berhasil ditambahkan.', $res);
    }

    public function download_template_ar_cutoff()
    {
        $this->_requirePageAccess();
        $headers = ['Nama Customer', 'No. Invoice', 'Tgl Invoice (YYYY-MM-DD)', 'Jatuh Tempo (YYYY-MM-DD)', 'Mata Uang', 'Kurs', 'Sisa Piutang (Orig)'];
        $rows    = [['RSUD Contoh Medika', 'INV/OLD/2026/001', '2026-12-15', '2027-01-14', 'IDR', 1, 25000000]];
        $this->_outputTabular($headers, $rows, 'Template CutOff AR', 'Template_CutOff_Piutang_AR');
    }

    public function ajax_import_ar_cutoff()
    {
        $this->_requireAjaxAccess();
        $parsed = $this->_parseUploadedRows('file_ar');
        if (!$parsed['ok']) {
            ajaxReturnDie('error', $parsed['error']);
        }
        $postGl    = $this->input->post('post_gl', true) === '1';
        $custs     = $this->md_acc_sales->getCustomerOptions();
        $custByName = [];
        foreach ($custs as $c) {
            $custByName[Md_acc_sales::normalizeCustomerName($c->nama_customer)] = (string) $c->id_customer;
        }
        $okCnt = 0;
        $errs  = [];
        $rows  = $parsed['rows'];
        for ($i = 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            $custName = trim((string) ($r[0] ?? ''));
            $noInv    = trim((string) ($r[1] ?? ''));
            if ($custName === '' || $noInv === '') {
                continue;
            }
            $rawCust = is_numeric($custName) ? (string) (int) $custName : ($custByName[Md_acc_sales::normalizeCustomerName($custName)] ?? '');
            $idCust  = $this->md_acc_sales->resolveCustomerId($rawCust);
            if ($idCust <= 0) {
                $errs[] = "Baris " . ($i + 1) . ": Customer '{$custName}' tidak ditemukan.";
                continue;
            }
            $res = $this->_insertArCutoffInvoice([
                'id_customer'     => $idCust,
                'no_invoice'      => $noInv,
                'tgl_invoice'     => trim((string) ($r[2] ?? '2026-12-31')),
                'tgl_jatuh_tempo' => trim((string) ($r[3] ?? '2026-12-31')),
                'currency_code'   => trim((string) ($r[4] ?? 'IDR')),
                'kurs'            => Md_acc_core::parseMoney($r[5] ?? 1),
                'sisa_orig'       => Md_acc_core::parseMoney($r[6] ?? 0),
            ], $postGl, (int) sessPenggunaId());
            if ($res['ok']) {
                $okCnt++;
            } else {
                $errs[] = "Baris " . ($i + 1) . ": " . $res['error'];
            }
        }
        ajaxReturnDie('success', "{$okCnt} faktur Piutang Cut-Off diimpor." . (!empty($errs) ? ' Catatan: ' . implode(' | ', array_slice($errs, 0, 5)) : ''), ['imported' => $okCnt, 'errors' => $errs]);
    }

    public function ajax_list_ap_cutoff()
    {
        $this->_requireAjaxAccess();
        $rows = $this->db->select('p.id, p.no_bill, p.no_faktur_supplier, p.nama_pemasok, p.tgl_bill, p.tgl_jatuh_tempo, p.currency_code, p.kurs, p.hutang_bayar_orig, p.sisa_hutang_orig, p.status_bayar, p.id_jurnal, jh.no_jurnal')
            ->from('acc_pembelian p')
            ->join('acc_jurnal_header jh', 'jh.id = p.id_jurnal', 'left')
            ->like('p.catatan', '[CUTOFF AP]', 'after')
            ->order_by('p.id', 'DESC')
            ->get()->result();
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_add_ap_cutoff()
    {
        $this->_requireAjaxAccess();
        $supKey = trim((string) $this->input->post('supplier_key', true));
        $sumber = 'PEMASOK_UTAMA';
        $idSup  = 0;
        if (strpos($supKey, '|') !== false) {
            list($sumber, $idStr) = explode('|', $supKey, 2);
            $idSup = (int) $idStr;
        }
        $res = $this->_insertApCutoffBill([
            'sumber_pemasok'     => $sumber,
            'id_pemasok'         => $idSup,
            'nama_pemasok'       => trim((string) $this->input->post('nama_pemasok', true)),
            'no_bill'            => trim((string) $this->input->post('no_bill', true)),
            'no_faktur_supplier' => trim((string) $this->input->post('no_faktur_supplier', true)),
            'tgl_bill'           => trim((string) $this->input->post('tgl_bill', true)),
            'tgl_jatuh_tempo'    => trim((string) $this->input->post('tgl_jatuh_tempo', true)),
            'currency_code'      => trim((string) $this->input->post('currency_code', true)),
            'kurs'               => Md_acc_core::parseMoney($this->input->post('kurs', true)),
            'sisa_orig'          => Md_acc_core::parseMoney($this->input->post('sisa_orig', true)),
        ], $this->input->post('post_gl', true) === '1', (int) sessPenggunaId());
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Cut-Off AP Awal', 'Tambah bill hutang gantung ' . $this->input->post('no_bill', true));
        ajaxReturnDie('success', 'Tagihan Hutang Cut-Off berhasil ditambahkan.', $res);
    }

    public function download_template_ap_cutoff()
    {
        $this->_requirePageAccess();
        $headers = ['Nama Pemasok', 'No. Bill / Tagihan', 'No. Faktur Supplier', 'Tgl Bill (YYYY-MM-DD)', 'Jatuh Tempo (YYYY-MM-DD)', 'Mata Uang', 'Kurs', 'Sisa Hutang (Orig)'];
        $rows    = [['PT Principal Alkes', 'BILL/OLD/2026/001', 'SUP-9988', '2026-12-20', '2027-01-19', 'USD', 15800, 1500]];
        $this->_outputTabular($headers, $rows, 'Template CutOff AP', 'Template_CutOff_Hutang_AP');
    }

    public function ajax_import_ap_cutoff()
    {
        $this->_requireAjaxAccess();
        $parsed = $this->_parseUploadedRows('file_ap');
        if (!$parsed['ok']) {
            ajaxReturnDie('error', $parsed['error']);
        }
        $postGl    = $this->input->post('post_gl', true) === '1';
        $sups      = $this->md_acc_purchase->getUnifiedSuppliers();
        $supByName = [];
        foreach ($sups as $s) {
            $sNama = (string) ($s->nama_pemasok ?? ($s->nama ?? ''));
            if ($sNama !== '') {
                $supByName[strtolower(trim($sNama))] = $s;
            }
        }
        $okCnt = 0;
        $errs  = [];
        $rows  = $parsed['rows'];
        for ($i = 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            $supName = trim((string) ($r[0] ?? ''));
            $noBill  = trim((string) ($r[1] ?? ''));
            if ($supName === '' || $noBill === '') {
                continue;
            }
            $found  = $supByName[strtolower($supName)] ?? null;
            $sumber = $found ? (string) ($found->sumber_pemasok ?? ($found->sumber ?? 'MANUAL')) : 'MANUAL';
            $idSup  = $found ? (int) ($found->id_pemasok ?? ($found->id ?? 0)) : 0;
            $res = $this->_insertApCutoffBill([
                'sumber_pemasok'     => $sumber,
                'id_pemasok'         => $idSup,
                'nama_pemasok'       => $found ? (string) ($found->nama_pemasok ?? ($found->nama ?? $supName)) : $supName,
                'no_bill'            => $noBill,
                'no_faktur_supplier' => trim((string) ($r[2] ?? '')),
                'tgl_bill'           => trim((string) ($r[3] ?? '2026-12-31')),
                'tgl_jatuh_tempo'    => trim((string) ($r[4] ?? '2026-12-31')),
                'currency_code'      => trim((string) ($r[5] ?? 'IDR')),
                'kurs'               => Md_acc_core::parseMoney($r[6] ?? 1),
                'sisa_orig'          => Md_acc_core::parseMoney($r[7] ?? 0),
            ], $postGl, (int) sessPenggunaId());
            if ($res['ok']) {
                $okCnt++;
            } else {
                $errs[] = "Baris " . ($i + 1) . ": " . $res['error'];
            }
        }
        ajaxReturnDie('success', "{$okCnt} tagihan Hutang Cut-Off diimpor." . (!empty($errs) ? ' Catatan: ' . implode(' | ', array_slice($errs, 0, 5)) : ''), ['imported' => $okCnt, 'errors' => $errs]);
    }
}
