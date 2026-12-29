<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_kas_bank
 * Rekening Kas/Bank, Penerimaan & Pengeluaran Kas/Bank, Transfer Antar Bank (IDR/Valas),
 * dan Rekonsiliasi Bank (Import CSV/XLSX, Auto-Match & Penyesuaian Cepat).
 */
class Acc_kas_bank extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_cashbank', 'md_acc_cashbank');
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
        if (!empty($this->md_acc_cashbank->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Kas & Bank: ' . htmlspecialchars($this->md_acc_cashbank->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $tab = strtolower(trim((string) $this->input->get('tab', true)));
        if (!in_array($tab, ['rekening', 'transaksi', 'transfer', 'histori', 'rekonsiliasi'], true)) {
            $tab = 'transaksi';
        }
        $this->load->model('Md_acc_expense', 'md_acc_expense');

        $page_data['switch']         = 'accounting';
        $page_data['page_name']      = 'acc_core/v_kas_bank';
        $page_data['page_title']     = 'Kas & Bank + Histori & Rekonsiliasi Bank';
        $page_data['page_desc']      = 'Saldo Rekening Kas/Bank Real-Time, Penerimaan/Pengeluaran (Ambil Beban), Transfer Antar Rekening, Histori Bank & Rekonsiliasi';
        $page_data['active_tab']     = $tab;
        $page_data['rekening_list']  = $this->md_acc_cashbank->getRekeningListWithBalance(false);
        $page_data['bank_masters']   = $this->md_acc_cashbank->getBankMasterOptions();
        $page_data['kas_bank_coas']  = $this->md_acc_core->getCoaPostingOptions('KAS_BANK');
        $page_data['coa_options']    = $this->md_acc_core->getCoaPostingOptions();
        $page_data['divisi_list']    = $this->md_acc_core->getDivisiList(true);
        $page_data['unpaid_beban']   = $this->md_acc_expense->getUnpaidList();
        $page_data['currencies']     = $this->md_acc_core->getMataUangList(true);
        $page_data['default_dari']   = date('Y-01-01');
        $page_data['default_sampai'] = date('Y-12-31');

        $this->load->view('index', $page_data);
    }

    public function ajax_list_rekening()
    {
        $this->_requireAjaxAccess();
        ajaxReturnDie('success', 'OK', $this->md_acc_cashbank->getRekeningListWithBalance(false));
    }

    public function ajax_save_rekening()
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_cashbank->saveRekening([
            'id'             => (int) $this->input->post('id', true),
            'id_coa'         => (int) $this->input->post('id_coa', true),
            'id_bank_master' => (int) $this->input->post('id_bank_master', true),
            'nama_rekening'  => trim((string) $this->input->post('nama_rekening', true)),
            'nama_bank'      => trim((string) $this->input->post('nama_bank', true)),
            'no_rekening'    => trim((string) $this->input->post('no_rekening', true)),
            'atas_nama'      => trim((string) $this->input->post('atas_nama', true)),
            'jenis'          => trim((string) $this->input->post('jenis', true)),
            'currency_code'  => trim((string) $this->input->post('currency_code', true)),
            'is_active'      => $this->input->post('is_active', true) === '0' ? 0 : 1,
            'catatan'        => trim((string) $this->input->post('catatan', true)),
        ]);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Master Rekening Kas/Bank', 'Simpan rekening #' . $res['id']);
        ajaxReturnDie('success', 'Rekening Kas/Bank berhasil disimpan.', $res);
    }

    public function ajax_list_transaksi()
    {
        $this->_requireAjaxAccess();
        $rows = $this->md_acc_cashbank->getTransaksiList([
            'tgl_dari'        => $this->input->get_post('tgl_dari', true),
            'tgl_sampai'      => $this->input->get_post('tgl_sampai', true),
            'jenis_transaksi' => $this->input->get_post('jenis_transaksi', true),
        ]);
        ajaxReturnDie('success', 'OK', $rows);
    }

    public function ajax_histori_bank()
    {
        $this->_requireAjaxAccess();
        $idCoa     = (int) $this->input->get_post('id_coa', true);
        $tglDari   = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-01-01');
        $tglSampai = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-12-31');
        if ($idCoa <= 0) {
            ajaxReturnDie('error', 'Pilih akun Kas/Bank terlebih dahulu.');
        }
        ajaxReturnDie('success', 'OK', $this->md_acc_cashbank->getBankHistory($idCoa, $tglDari, $tglSampai));
    }

    public function ajax_detail_transaksi($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_cashbank->getTransaksiById((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Transaksi Kas/Bank tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_post_transaksi()
    {
        $this->_requireAjaxAccess();
        $header = [
            'id'                  => (int) $this->input->post('id', true),
            'jenis_transaksi'     => trim((string) $this->input->post('jenis_transaksi', true)),
            'tgl_transaksi'       => trim((string) $this->input->post('tgl_transaksi', true)),
            'id_coa_asal'         => (int) $this->input->post('id_coa_asal', true),
            'id_divisi'           => (int) $this->input->post('id_divisi', true),
            'id_pencatatan_beban' => (int) $this->input->post('id_pencatatan_beban', true),
            'no_referensi'        => trim((string) $this->input->post('no_referensi', true)),
            'pihak_terkait'       => trim((string) $this->input->post('pihak_terkait', true)),
            'currency_code'       => trim((string) $this->input->post('currency_code', true)),
            'kurs'                => (float) str_replace(',', '', (string) $this->input->post('kurs', true)),
            'deskripsi'           => trim((string) $this->input->post('deskripsi', true)),
        ];

        $coas  = (array) $this->input->post('line_id_coa');
        $kets  = (array) $this->input->post('line_keterangan');
        $noms  = (array) $this->input->post('line_nominal');
        $lines = [];
        foreach ($coas as $idx => $cid) {
            $lines[] = [
                'id_coa'       => (int) $cid,
                'keterangan'   => $kets[$idx] ?? '',
                'nominal_orig' => (float) str_replace(',', '', (string) ($noms[$idx] ?? 0)),
            ];
        }

        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $header['id_departemen'] = (int) $this->input->post('id_departemen', true);
        $header['id_proyek']     = (int) $this->input->post('id_proyek', true);
        if (strtoupper($header['jenis_transaksi']) === 'KELUAR') {
            $totKeluar = 0.0;
            $kEst = max(1.0, (float) ($header['kurs'] ?: 1.0));
            foreach ($lines as $ln) {
                $totKeluar = round($totKeluar + ((float) $ln['nominal_orig'] * $kEst), 2);
            }
            $this->load->model('Md_acc_company', 'md_acc_company');
            $gate = $this->md_acc_company->checkApprovalGate('KAS_KELUAR', $totKeluar, (int) $this->input->post('approval_ref_id', true), (int) sessPenggunaId());
            if (!$gate['ok']) {
                ajaxReturnDie('error', $gate['error']);
            }
        }

        $res = $this->md_acc_cashbank->postKasBankTrx($header, $lines, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        $verb = !empty($res['revised']) ? 'Revisi' : 'Posting';
        addlog('Transaksi Kas/Bank', $verb . ' ' . $res['no_transaksi']);
        ajaxReturnDie('success', 'Transaksi ' . $res['no_transaksi'] . (!empty($res['revised']) ? ' berhasil direvisi & diposting ulang ke jurnal ' : ' berhasil diposting ke jurnal ') . $res['no_jurnal'] . '.', $res);
    }

    public function ajax_post_transfer()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $res = $this->md_acc_cashbank->postTransferBank([
            'id'                  => (int) $this->input->post('id', true),
            'tgl_transaksi'       => trim((string) $this->input->post('tgl_transaksi', true)),
            'id_coa_asal'         => (int) $this->input->post('id_coa_asal', true),
            'id_coa_tujuan'       => (int) $this->input->post('id_coa_tujuan', true),
            'no_referensi'        => trim((string) $this->input->post('no_referensi', true)),
            'currency_code'       => trim((string) $this->input->post('currency_code', true)),
            'kurs'                => (float) str_replace(',', '', (string) $this->input->post('kurs', true)),
            'nominal_orig'        => (float) str_replace(',', '', (string) $this->input->post('nominal_orig', true)),
            'currency_tujuan'     => trim((string) $this->input->post('currency_tujuan', true)),
            'kurs_tujuan'         => (float) str_replace(',', '', (string) $this->input->post('kurs_tujuan', true)),
            'nominal_tujuan_orig' => (float) str_replace(',', '', (string) $this->input->post('nominal_tujuan_orig', true)),
            'biaya_admin_idr'     => (float) str_replace(',', '', (string) $this->input->post('biaya_admin_idr', true)),
            'deskripsi'           => trim((string) $this->input->post('deskripsi', true)),
        ], (int) sessPenggunaId(), $this->acc_engine);

        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        $verb = !empty($res['revised']) ? 'Revisi' : 'Posting';
        addlog('Transfer Antar Bank', $verb . ' ' . $res['no_transaksi']);
        ajaxReturnDie('success', 'Transfer ' . $res['no_transaksi'] . (!empty($res['revised']) ? ' berhasil direvisi & diposting ulang ke jurnal ' : ' berhasil diposting ke jurnal ') . $res['no_jurnal'] . '.', $res);
    }

    public function ajax_void_transaksi($id = 0)
    {
        $this->_requireAjaxAccess();
        $reason = trim((string) $this->input->post('reason', true)) ?: 'Void transaksi Kas/Bank';
        $res    = $this->md_acc_cashbank->voidKasBankTrx((int) $id, $reason, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Kas/Bank', 'Void ' . $res['no_transaksi']);
        ajaxReturnDie('success', 'Transaksi ' . $res['no_transaksi'] . ' berhasil di-VOID.', true);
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

    public function ajax_rekonsiliasi_data()
    {
        $this->_requireAjaxAccess();
        $idRek = (int) $this->input->get_post('id_rekening', true);
        $bulan = (int) ($this->input->get_post('bulan', true) ?: date('n'));
        $tahun = (int) ($this->input->get_post('tahun', true) ?: date('Y'));
        $ws    = $this->md_acc_cashbank->getReconciliationWorkspace($idRek, $bulan, $tahun);
        if (!$ws) {
            ajaxReturnDie('error', 'Rekening tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $ws);
    }

    public function download_template_mutasi()
    {
        $this->_requirePageAccess();
        $headers = ['Tanggal (YYYY-MM-DD)', 'Uraian Transaksi Bank', 'No Referensi', 'Debit / Keluar (Rp)', 'Kredit / Masuk (Rp)', 'Saldo Akhir Baris (Rp)'];
        $sample  = [
            [date('Y-m-02'), 'TRF MASUK PELUNASAN RSUD', 'REF-001', 0, 15000000, 65000000],
            [date('Y-m-05'), 'BIAYA ADM REKENING BULANAN', 'ADM-01', 25000, 0, 64975000],
            [date('Y-m-05'), 'BUNGA / JASA GIRO BANK', 'BG-01', 0, 42500, 65017500],
        ];
        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sh = $ss->getActiveSheet();
            $sh->setTitle('Mutasi Bank');
            $sh->fromArray($headers, null, 'A1');
            $sh->fromArray($sample, null, 'A2');
            $sh->getStyle('A1:F1')->getFont()->setBold(true);
            foreach (range('A', 'F') as $col) {
                $sh->getColumnDimension($col)->setAutoSize(true);
            }
            $wr = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Template_Rekening_Koran_Bank.xlsx"');
            $wr->save('php://output');
            exit;
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment;filename="Template_Rekening_Koran_Bank.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, $headers);
        foreach ($sample as $s) {
            fputcsv($out, $s);
        }
        fclose($out);
        exit;
    }

    /**
     * Robust money parser supporting Indonesian (15.000.000,00 / 15.000.000),
     * English/KlikBCA (15,000,000.00 / 15,000,000), and accounting negatives ((1,500.00)).
     */
    public static function parseBankAmount($val)
    {
        if (is_int($val) || is_float($val)) {
            return round((float) $val, 2);
        }
        $raw = trim((string) $val);
        if ($raw === '' || $raw === '-') {
            return 0.0;
        }
        $neg = false;
        if ($raw[0] === '(' && substr($raw, -1) === ')') {
            $neg = true;
            $raw = substr($raw, 1, -1);
        }
        $clean = trim(str_replace(['Rp', 'RP', 'IDR', 'USD', 'EUR', 'SGD', ' '], '', $raw));
        if ($clean === '' || $clean === '-') {
            return 0.0;
        }
        if ($clean[0] === '-') {
            $neg   = true;
            $clean = substr($clean, 1);
        } elseif ($clean[0] === '+') {
            $clean = substr($clean, 1);
        }

        $hasComma = strpos($clean, ',') !== false;
        $hasDot   = strpos($clean, '.') !== false;

        if ($hasComma && $hasDot) {
            // Last separator decides decimal mark: "15,000,000.00" -> dot decimal; "15.000.000,00" -> comma decimal
            if (strrpos($clean, '.') > strrpos($clean, ',')) {
                $clean = str_replace(',', '', $clean);
            } else {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            }
        } elseif ($hasComma) {
            // Multiple commas ("15,000,000") or single comma followed by 3 digits ("1,500") = thousand separator
            if (substr_count($clean, ',') > 1 || preg_match('/,\d{3}$/', $clean)) {
                $clean = str_replace(',', '', $clean);
            } else {
                $clean = str_replace(',', '.', $clean);
            }
        } elseif ($hasDot) {
            // Multiple dots ("15.000.000") or single dot followed by 3 digits ("1.500") = thousand separator
            if (substr_count($clean, '.') > 1 || preg_match('/\.\d{3}$/', $clean)) {
                $clean = str_replace('.', '', $clean);
            }
        }

        $num = round((float) $clean, 2);
        return $neg ? -$num : $num;
    }

    private function _parseNominal($val)
    {
        return self::parseBankAmount($val);
    }

    public function ajax_import_mutasi()
    {
        $this->_requireAjaxAccess();
        $idRek = (int) $this->input->post('id_rekening', true);
        $bulan = (int) $this->input->post('bulan', true);
        $tahun = (int) $this->input->post('tahun', true);
        $saldoBankPost = $this->input->post('saldo_akhir_rekening_koran', true);
        $saldoAkhir = ($saldoBankPost !== '' && $saldoBankPost !== null) ? $this->_parseNominal($saldoBankPost) : null;

        if ($idRek <= 0 || empty($_FILES['file_mutasi']['tmp_name'])) {
            ajaxReturnDie('error', 'Pilih rekening bank dan file CSV/Excel mutasi.');
        }

        $tmp  = $_FILES['file_mutasi']['tmp_name'];
        $name = strtolower((string) $_FILES['file_mutasi']['name']);
        $rawRows = [];

        if (strpos($name, '.csv') === false && class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            try {
                $ss   = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmp);
                $rawRows = $ss->getActiveSheet()->toArray(null, true, true, false);
            } catch (\Throwable $e) {
                ajaxReturnDie('error', 'Gagal membaca file Excel: ' . $e->getMessage());
            }
        } else {
            $fh = @fopen($tmp, 'r');
            if (!$fh) {
                ajaxReturnDie('error', 'Gagal membuka file mutasi.');
            }
            $firstLine = fgets($fh);
            rewind($fh);
            $delim = ($firstLine && substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
            while (($row = fgetcsv($fh, 4000, $delim)) !== false) {
                $rawRows[] = $row;
            }
            fclose($fh);
        }

        $bankFormat = strtoupper(trim((string) $this->input->post('bank_format', true))) ?: 'AUTO';
        $parsed     = $this->_parseSmartlinkRows($rawRows, $bankFormat, $tahun);

        $res = $this->md_acc_cashbank->importBankStatementRows($idRek, $bulan, $tahun, $parsed, $saldoAkhir);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Import Mutasi Bank', 'SmartLink (' . $bankFormat . ') import ' . $res['imported'] . ' mutasi rekening #' . $idRek);
        ajaxReturnDie('success', $res['imported'] . ' baris mutasi rekening koran (' . $bankFormat . ') berhasil diimpor.', $res);
    }

    /**
     * SmartLink e-Banking Parser: supports KlikBCA/MyBCA, Mandiri MCM/Livin, BNI Direct, BRI IBBIZ/Qlola, CIMB & Template VYM.
     */
    private function _parseSmartlinkRows(array $rawRows, $bankFormat = 'AUTO', $defaultYear = null)
    {
        $yr     = (int) ($defaultYear ?: date('Y'));
        $parsed = [];
        $fmt    = $bankFormat;

        // Auto-detect bank statement format from header rows
        if ($fmt === 'AUTO') {
            $sampleText = '';
            foreach (array_slice($rawRows, 0, 10) as $rr) {
                $sampleText .= ' ' . strtolower(implode(' ', array_map('strval', (array) $rr)));
            }
            if (strpos($sampleText, 'cabang') !== false && strpos($sampleText, 'jumlah') !== false && strpos($sampleText, 'saldo') !== false) {
                $fmt = 'BCA';
            } elseif (strpos($sampleText, 'account no') !== false || strpos($sampleText, 'posting date') !== false || strpos($sampleText, 'mandiri') !== false) {
                $fmt = 'MANDIRI';
            } elseif (strpos($sampleText, 'post date') !== false && strpos($sampleText, 'journal no') !== false) {
                $fmt = 'BNI';
            } elseif (strpos($sampleText, 'tgl_tran') !== false || strpos($sampleText, 'debet') !== false && strpos($sampleText, 'teller') !== false) {
                $fmt = 'BRI';
            } elseif (strpos($sampleText, 'cimb') !== false || strpos($sampleText, 'value date') !== false) {
                $fmt = 'CIMB';
            } else {
                $fmt = 'TEMPLATE';
            }
        }

        $parseDateFlex = function ($raw) use ($yr) {
            $s = trim(str_replace(["'", '"'], '', (string) $raw));
            if ($s === '' || strtolower($s) === 'pend') {
                return null;
            }
            // dd/mm format (KlikBCA without year)
            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})$/', $s, $m)) {
                return sprintf('%04d-%02d-%02d', $yr, (int) $m[2], (int) $m[1]);
            }
            // dd/mm/yyyy or dd-mm-yyyy
            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})/', $s, $m)) {
                $y = (int) $m[3];
                if ($y < 100) $y += 2000;
                return sprintf('%04d-%02d-%02d', $y, (int) $m[2], (int) $m[1]);
            }
            $ts = strtotime(str_replace('/', '-', $s));
            return $ts ? date('Y-m-d', $ts) : null;
        };

        foreach ($rawRows as $idx => $r) {
            $r = array_values((array) $r);
            $c0 = trim((string) ($r[0] ?? ''));
            if ($c0 === '' || stripos($c0, 'tanggal') !== false || stripos($c0, 'date') !== false || stripos($c0, 'no. rekening') !== false || stripos($c0, 'account') !== false) {
                continue;
            }

            $tgl = null; $uraian = ''; $noRef = ''; $dr = 0.0; $cr = 0.0; $sb = null;

            if ($fmt === 'BCA') {
                // BCA CSV: [0]=Tanggal (dd/mm), [1]=Keterangan, [2]=Cabang, [3]=Jumlah ("15,000,000.00 CR" or DB), [4]=Saldo
                $tgl    = $parseDateFlex($r[0] ?? '');
                $uraian = trim((string) ($r[1] ?? ''));
                $noRef  = trim((string) ($r[2] ?? ''));
                $amtStr = strtoupper(trim((string) ($r[3] ?? '')));
                $amtVal = $this->_parseNominal(preg_replace('/(DB|CR|DEBIT|CREDIT)/i', '', $amtStr));
                if (strpos($amtStr, 'CR') !== false) {
                    $cr = $amtVal;
                } elseif (strpos($amtStr, 'DB') !== false) {
                    $dr = $amtVal;
                } else {
                    // BCA 6-col variant: [3]=DB, [4]=CR, [5]=Saldo
                    $dr = $this->_parseNominal($r[3] ?? 0);
                    $cr = $this->_parseNominal($r[4] ?? 0);
                }
                $sb = isset($r[4]) && (strpos($amtStr, 'CR') !== false || strpos($amtStr, 'DB') !== false)
                    ? $this->_parseNominal($r[4] ?? 0)
                    : (isset($r[5]) && $r[5] !== '' ? $this->_parseNominal($r[5]) : null);
            } elseif ($fmt === 'MANDIRI') {
                // Mandiri MCM/Livin: [0]=AccountNo or Date, [1]=Date or Remark, ... handle both 6+ cols
                if ($parseDateFlex($r[0] ?? '')) {
                    $tgl    = $parseDateFlex($r[0] ?? '');
                    $uraian = trim((string) ($r[2] ?? ($r[1] ?? '')));
                    $noRef  = trim((string) ($r[1] ?? ''));
                    $dr     = $this->_parseNominal($r[3] ?? 0);
                    $cr     = $this->_parseNominal($r[4] ?? 0);
                    $sb     = isset($r[5]) && $r[5] !== '' ? $this->_parseNominal($r[5]) : null;
                } else {
                    $tgl    = $parseDateFlex($r[1] ?? ($r[2] ?? ''));
                    $noRef  = trim((string) ($r[3] ?? ''));
                    $uraian = trim((string) ($r[4] ?? ($r[3] ?? '')));
                    $dr     = $this->_parseNominal($r[5] ?? 0);
                    $cr     = $this->_parseNominal($r[6] ?? 0);
                    $sb     = isset($r[7]) && $r[7] !== '' ? $this->_parseNominal($r[7]) : null;
                }
            } elseif (in_array($fmt, ['BNI', 'BRI', 'CIMB'], true)) {
                $tgl    = $parseDateFlex($r[0] ?? ($r[1] ?? ''));
                $uraian = trim((string) ($r[2] ?? ($r[1] ?? '')));
                $noRef  = trim((string) ($r[1] ?? ''));
                $dr     = $this->_parseNominal($r[3] ?? 0);
                $cr     = $this->_parseNominal($r[4] ?? 0);
                $sb     = isset($r[5]) && $r[5] !== '' ? $this->_parseNominal($r[5]) : null;
            } else {
                // Standard VYM Template: [0]=Tanggal, [1]=Uraian, [2]=No Ref, [3]=Debit, [4]=Kredit, [5]=Saldo
                $tgl    = $parseDateFlex($r[0] ?? '');
                $uraian = trim((string) ($r[1] ?? ''));
                $noRef  = trim((string) ($r[2] ?? ''));
                $dr     = $this->_parseNominal($r[3] ?? 0);
                $cr     = $this->_parseNominal($r[4] ?? 0);
                $sb     = isset($r[5]) && $r[5] !== '' ? $this->_parseNominal($r[5]) : null;
            }

            if (!$tgl || $uraian === '' || ($dr <= 0 && $cr <= 0)) {
                continue;
            }
            $parsed[] = [
                'tgl_mutasi'  => $tgl,
                'uraian'      => $uraian,
                'no_ref'      => $noRef,
                'debit_bank'  => $dr,
                'kredit_bank' => $cr,
                'saldo_bank'  => $sb,
            ];
        }
        return $parsed;
    }

    public function ajax_auto_match()
    {
        $this->_requireAjaxAccess();
        $idRek = (int) $this->input->post('id_rekening', true);
        $bulan = (int) $this->input->post('bulan', true);
        $tahun = (int) $this->input->post('tahun', true);
        $res   = $this->md_acc_cashbank->runAutoMatch($idRek, $bulan, $tahun);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        ajaxReturnDie('success', 'Auto-Match selesai: ' . $res['matched_count'] . ' transaksi dicocokkan otomatis.', $res);
    }

    public function ajax_manual_match()
    {
        $this->_requireAjaxAccess();
        $idMutasi = (int) $this->input->post('id_mutasi', true);
        $idJd     = (int) $this->input->post('id_jurnal_detail', true);
        $res      = $this->md_acc_cashbank->setManualMatch($idMutasi, $idJd > 0 ? $idJd : null);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        ajaxReturnDie('success', $idJd > 0 ? 'Mutasi berhasil dicocokkan.' : 'Pencocokan dibatalkan.', true);
    }

    public function ajax_quick_adjust()
    {
        $this->_requireAjaxAccess();
        $idMutasi = (int) $this->input->post('id_mutasi', true);
        $idCoaLaw = (int) $this->input->post('id_coa_lawan', true);
        $res      = $this->md_acc_cashbank->quickPostBankAdjustment($idMutasi, $idCoaLaw, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Penyesuaian Rekonsiliasi Bank', 'Posting cepat ' . $res['no_transaksi']);
        ajaxReturnDie('success', 'Jurnal ' . $res['no_jurnal'] . ' dibuat dan mutasi otomatis MATCHED.', $res);
    }

    public function ajax_finalize_rekonsiliasi()
    {
        $this->_requireAjaxAccess();
        $idRek = (int) $this->input->post('id_rekening', true);
        $bulan = (int) $this->input->post('bulan', true);
        $tahun = (int) $this->input->post('tahun', true);
        $saldo = (float) str_replace(',', '', (string) $this->input->post('saldo_akhir_rekening_koran', true));
        $res   = $this->md_acc_cashbank->finalizeReconciliation($idRek, $bulan, $tahun, $saldo, (int) sessPenggunaId());
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Finalisasi Rekonsiliasi Bank', "Rekening #{$idRek} periode {$bulan}/{$tahun}");
        ajaxReturnDie('success', 'Rekonsiliasi bank periode ini ditandai RECONCILED.', true);
    }

    public function print_voucher($id = 0)
    {
        $this->_requirePageAccess();
        $trx = $this->db->select('t.*, ca.kode_akun AS kode_asal, ca.nama_akun AS nama_asal, ct.kode_akun AS kode_tujuan, ct.nama_akun AS nama_tujuan, jh.no_jurnal')
            ->from('acc_kas_bank_transaksi t')
            ->join('acc_coa ca', 'ca.id = t.id_coa_asal', 'left')
            ->join('acc_coa ct', 'ct.id = t.id_coa_tujuan', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = t.id_jurnal', 'left')
            ->where('t.id', (int) $id)
            ->get()->row();
        if (!$trx) {
            show_404();
            return;
        }
        $details = $this->db->select('d.*, c.kode_akun, c.nama_akun')
            ->from('acc_kas_bank_detail d')
            ->join('acc_coa c', 'c.id = d.id_coa', 'left')
            ->where('d.id_transaksi', (int) $id)
            ->order_by('d.line_no', 'ASC')
            ->get()->result();

        $titleMap = [
            'MASUK'    => 'BUKTI KAS / BANK MASUK',
            'KELUAR'   => 'BUKTI KAS / BANK KELUAR',
            'TRANSFER' => 'BUKTI TRANSFER KAS / BANK',
        ];
        $lines = [];
        if (!empty($details)) {
            foreach ($details as $d) {
                $lines[] = [
                    'ref'          => trim(($d->kode_akun ?? '') . ' ' . ($d->nama_akun ?? '')),
                    'keterangan'   => $d->keterangan ?: $trx->deskripsi,
                    'nominal_orig' => (float) $d->nominal_orig,
                    'nominal_idr'  => (float) $d->nominal_idr,
                ];
            }
        } else {
            $lines[] = [
                'ref'          => trim(($trx->kode_tujuan ?? '') . ' ' . ($trx->nama_tujuan ?? 'Transfer Rekening')),
                'keterangan'   => $trx->deskripsi ?: 'Transfer Antar Rekening',
                'nominal_orig' => (float) $trx->nominal_orig,
                'nominal_idr'  => (float) $trx->nominal_idr,
            ];
        }

        $voucher = [
            'title'         => $titleMap[$trx->jenis_transaksi] ?? 'VOUCHER KAS / BANK',
            'no_dokumen'    => $trx->no_transaksi,
            'tgl_transaksi' => $trx->tgl_transaksi,
            'no_jurnal'     => $trx->no_jurnal ?: '-',
            'status'        => $trx->status,
            'pihak_label'   => $trx->jenis_transaksi === 'MASUK' ? 'Diterima Dari' : 'Dibayarkan Kepada',
            'pihak_nama'    => $trx->pihak_terkait ?: '-',
            'akun_kas_bank' => trim(($trx->kode_asal ?? '') . ' - ' . ($trx->nama_asal ?? '')),
            'metode_ref'    => $trx->no_referensi ?: $trx->jenis_transaksi,
            'currency_code' => $trx->currency_code,
            'kurs'          => $trx->kurs,
            'total_orig'    => $trx->nominal_orig,
            'total_idr'     => $trx->nominal_idr,
            'catatan'       => $trx->deskripsi,
            'col_ref_title' => 'Akun Lawan (COA)',
            'lines'         => $lines,
        ];
        $this->load->view('pages/acc_core/v_print_voucher', ['voucher' => $voucher]);
    }
}
