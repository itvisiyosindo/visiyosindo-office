<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_reports
 * Modul 7 Financial Statements & Management Analytics:
 * - Laba Rugi (Income Statement) + Laba Rugi 12 Bulan
 * - Neraca (Balance Sheet with Balance Check)
 * - Arus Kas (Cash Flow Statement: Operasi / Investasi / Pendanaan)
 * - Perubahan Ekuitas
 * - Analisa Laba Kotor (per Produk, Customer, Marketing)
 * - Real-time GL KPI untuk Dashboard Accounting
 */
class Md_acc_reports extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
    }

    /* =========================================================================
       PURE REPORT BUILDERS (UNIT-TESTABLE WITHOUT DB)
       ========================================================================= */

    /**
     * Build structured Income Statement (Laba Rugi) from COA period balances.
     * Contra-revenue accounts (`4-1004` Diskon, `4-1005` Retur) naturally carry Debit balances
     * and reduce Total Pendapatan because balance = kredit - debit for PENDAPATAN.
     */
    public static function buildIncomeStatement(array $coaBalances)
    {
        $sec = [
            'pendapatan'        => [],
            'hpp'               => [],
            'beban_operasional' => [],
            'pendapatan_lain'   => [],
            'beban_lain'        => [],
        ];
        $tot = [
            'pendapatan'        => 0.0,
            'hpp'               => 0.0,
            'beban_operasional' => 0.0,
            'pendapatan_lain'   => 0.0,
            'beban_lain'        => 0.0,
        ];

        foreach ($coaBalances as $row) {
            $r     = (array) $row;
            $tipe  = strtoupper(trim((string) ($r['tipe_akun'] ?? '')));
            $dr    = (float) ($r['debit_idr'] ?? 0);
            $cr    = (float) ($r['kredit_idr'] ?? 0);

            if ($tipe === 'PENDAPATAN') {
                $val = round($cr - $dr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['pendapatan'][] = ['kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['pendapatan']   = round($tot['pendapatan'] + $val, 2);
            } elseif ($tipe === 'HPP') {
                $val = round($dr - $cr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['hpp'][] = ['kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['hpp']   = round($tot['hpp'] + $val, 2);
            } elseif ($tipe === 'BEBAN') {
                $val = round($dr - $cr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['beban_operasional'][] = ['kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['beban_operasional']   = round($tot['beban_operasional'] + $val, 2);
            } elseif ($tipe === 'PENDAPATAN_LAIN') {
                $val = round($cr - $dr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['pendapatan_lain'][] = ['kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['pendapatan_lain']   = round($tot['pendapatan_lain'] + $val, 2);
            } elseif ($tipe === 'BEBAN_LAIN') {
                $val = round($dr - $cr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['beban_lain'][] = ['kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['beban_lain']   = round($tot['beban_lain'] + $val, 2);
            }
        }

        $labaKotor       = round($tot['pendapatan'] - $tot['hpp'], 2);
        $grossMarginPct  = $tot['pendapatan'] > 0 ? round(($labaKotor / $tot['pendapatan']) * 100, 2) : 0.0;
        $labaOperasional = round($labaKotor - $tot['beban_operasional'], 2);
        $labaBersih      = round($labaOperasional + $tot['pendapatan_lain'] - $tot['beban_lain'], 2);

        return [
            'sections'          => $sec,
            'total_pendapatan'  => $tot['pendapatan'],
            'total_hpp'         => $tot['hpp'],
            'laba_kotor'        => $labaKotor,
            'gross_margin_pct'  => $grossMarginPct,
            'total_beban_ops'   => $tot['beban_operasional'],
            'laba_operasional'  => $labaOperasional,
            'total_pend_lain'   => $tot['pendapatan_lain'],
            'total_beban_lain'  => $tot['beban_lain'],
            'laba_bersih'       => $labaBersih,
        ];
    }

    /**
     * Build Balance Sheet (Neraca) from cumulative NERACA COA balances + YTD Net Profit.
     */
    public static function buildBalanceSheet(array $coaBalances, $currentYearNetProfit = 0.0)
    {
        $sec = [
            'aset_lancar'        => [],
            'aset_tidak_lancar'  => [],
            'liabilitas_pendek'  => [],
            'liabilitas_panjang' => [],
            'ekuitas'            => [],
        ];
        $tot = [
            'aset_lancar'        => 0.0,
            'aset_tidak_lancar'  => 0.0,
            'liabilitas_pendek'  => 0.0,
            'liabilitas_panjang' => 0.0,
            'ekuitas'            => 0.0,
        ];

        $currentAssetTypes = ['KAS_BANK', 'PIUTANG_USAHA', 'PIUTANG_LAIN', 'PERSEDIAAN', 'ASET_LANCAR_LAIN'];
        foreach ($coaBalances as $row) {
            $r    = (array) $row;
            $tipe = strtoupper(trim((string) ($r['tipe_akun'] ?? '')));
            $dr   = (float) ($r['debit_idr'] ?? 0);
            $cr   = (float) ($r['kredit_idr'] ?? 0);

            if (in_array($tipe, $currentAssetTypes, true)) {
                $val = round($dr - $cr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['aset_lancar'][] = ['kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['aset_lancar']   = round($tot['aset_lancar'] + $val, 2);
            } elseif (in_array($tipe, ['ASET_TETAP', 'AKUM_PENYUSUTAN', 'ASET_LAIN'], true)) {
                // Contra-asset AKUM_PENYUSUTAN carries Credit balance => debit - credit is negative, reducing Net Fixed Assets
                $val = round($dr - $cr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['aset_tidak_lancar'][] = ['kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['aset_tidak_lancar']   = round($tot['aset_tidak_lancar'] + $val, 2);
            } elseif (in_array($tipe, ['HUTANG_USAHA', 'LIABILITAS_LANCAR_LAIN'], true)) {
                $val = round($cr - $dr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['liabilitas_pendek'][] = ['kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['liabilitas_pendek']   = round($tot['liabilitas_pendek'] + $val, 2);
            } elseif ($tipe === 'LIABILITAS_JANGKA_PANJANG') {
                $val = round($cr - $dr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['liabilitas_panjang'][] = ['kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['liabilitas_panjang']   = round($tot['liabilitas_panjang'] + $val, 2);
            } elseif ($tipe === 'EKUITAS') {
                $val = round($cr - $dr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['ekuitas'][] = ['kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['ekuitas']   = round($tot['ekuitas'] + $val, 2);
            }
        }

        $ytdProfit = round((float) $currentYearNetProfit, 2);
        if (abs($ytdProfit) > 0.009) {
            $sec['ekuitas'][] = ['kode_akun' => '3-9999', 'nama_akun' => 'Laba / (Rugi) Tahun Berjalan', 'nilai' => $ytdProfit];
            $tot['ekuitas']   = round($tot['ekuitas'] + $ytdProfit, 2);
        }

        $totAset = round($tot['aset_lancar'] + $tot['aset_tidak_lancar'], 2);
        $totLiab = round($tot['liabilitas_pendek'] + $tot['liabilitas_panjang'], 2);
        $totLE   = round($totLiab + $tot['ekuitas'], 2);
        $selisih = round($totAset - $totLE, 2);

        return [
            'sections'                  => $sec,
            'total_aset_lancar'         => $tot['aset_lancar'],
            'total_aset_tidak_lancar'   => $tot['aset_tidak_lancar'],
            'total_aset'                => $totAset,
            'total_liabilitas_pendek'   => $tot['liabilitas_pendek'],
            'total_liabilitas_panjang'  => $tot['liabilitas_panjang'],
            'total_liabilitas'          => $totLiab,
            'total_ekuitas'             => $tot['ekuitas'],
            'total_liabilitas_ekuitas'  => $totLE,
            'selisih'                   => $selisih,
            'is_balanced'               => abs($selisih) <= 0.01,
        ];
    }

    /**
     * Direct-method Cash Flow Statement classification & reconciliation.
     */
    public static function buildCashFlowStatement(array $cashMovements, $openingCash, $closingCash)
    {
        $sec = ['operasi' => [], 'investasi' => [], 'pendanaan' => []];
        $net = ['operasi' => 0.0, 'investasi' => 0.0, 'pendanaan' => 0.0];

        foreach ($cashMovements as $m) {
            $akt = strtolower(trim((string) ($m['aktivitas'] ?? 'operasi')));
            if (!isset($sec[$akt])) {
                $akt = 'operasi';
            }
            $amt = round((float) ($m['net_cash'] ?? 0), 2);
            if (abs($amt) <= 0.009) {
                continue;
            }
            $sec[$akt][] = ['label' => $m['label'] ?? 'Mutasi Kas', 'nilai' => $amt];
            $net[$akt]   = round($net[$akt] + $amt, 2);
        }

        $open     = round((float) $openingCash, 2);
        $close    = round((float) $closingCash, 2);
        $netChg   = round($net['operasi'] + $net['investasi'] + $net['pendanaan'], 2);
        $computed = round($open + $netChg, 2);

        return [
            'sections'         => $sec,
            'net_operasi'      => $net['operasi'],
            'net_investasi'    => $net['investasi'],
            'net_pendanaan'    => $net['pendanaan'],
            'net_change'       => $netChg,
            'opening_cash'     => $open,
            'closing_cash'     => $close,
            'computed_closing' => $computed,
            'is_reconciled'    => abs($computed - $close) <= 0.01,
        ];
    }

    /* =========================================================================
       DB QUERIES FOR REPORTS
       ========================================================================= */

    private function _tableExists($tableName)
    {
        $q = @$this->db->query("SHOW TABLES LIKE " . $this->db->escape($tableName));
        return ($q && $q->num_rows() > 0);
    }

    private function _colExists($tableName, $colName)
    {
        if (!$this->_tableExists($tableName)) {
            return false;
        }
        $q = @$this->db->query("SHOW COLUMNS FROM `{$tableName}` LIKE " . $this->db->escape($colName));
        return ($q && $q->num_rows() > 0);
    }

    private function _queryCoaSums($tglDari = null, $tglSampai = null, $excludeYearEndClosing = false, $idDivisi = 0)
    {
        if (!$this->_tableExists('acc_coa') || !$this->_tableExists('acc_jurnal_header') || !$this->_tableExists('acc_jurnal_detail')) {
            return [];
        }
        $conds = ["jh.status = 'POSTED'"];
        if ($tglDari !== null) {
            $conds[] = "jh.tgl_jurnal >= " . $this->db->escape($tglDari);
        }
        if ($tglSampai !== null) {
            $conds[] = "jh.tgl_jurnal <= " . $this->db->escape($tglSampai);
        }
        if ($excludeYearEndClosing) {
            $conds[] = "jh.sumber_modul != 'YEAR_END_CLOSING'";
        }
        if ((int) $idDivisi > 0 && $this->_colExists('acc_jurnal_detail', 'id_divisi')) {
            $conds[] = "jd.id_divisi = " . (int) $idDivisi;
        }
        $whereStr = implode(' AND ', $conds);

        return $this->db->select("
            c.id, c.kode_akun, c.nama_akun, c.tipe_akun, c.kategori_laporan, c.saldo_normal,
            COALESCE(SUM(CASE WHEN {$whereStr} THEN jd.debit_idr ELSE 0 END), 0) AS debit_idr,
            COALESCE(SUM(CASE WHEN {$whereStr} THEN jd.kredit_idr ELSE 0 END), 0) AS kredit_idr
        ", false)
            ->from('acc_coa c')
            ->join('acc_jurnal_detail jd', 'jd.id_coa = c.id', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'left')
            ->where('c.is_header', 0)
            ->group_by(['c.id', 'c.kode_akun', 'c.nama_akun', 'c.tipe_akun', 'c.kategori_laporan', 'c.saldo_normal'])
            ->order_by('c.kode_akun', 'ASC')
            ->get()
            ->result_array();
    }

    public function getLabaRugi($tglDari, $tglSampai, $idDivisi = 0)
    {
        $rows = $this->_queryCoaSums($tglDari, $tglSampai, true, $idDivisi);
        return array_merge(['tgl_dari' => $tglDari, 'tgl_sampai' => $tglSampai, 'id_divisi' => (int) $idDivisi], self::buildIncomeStatement($rows));
    }

    public function getLabaRugiBulanan($tahun)
    {
        $tahun = (int) $tahun;
        $sql   = "SELECT c.kode_akun, c.nama_akun, c.tipe_akun,
                         COALESCE(jh.bulan, 0) AS bulan,
                         COALESCE(SUM(jd.debit_idr), 0) AS dr,
                         COALESCE(SUM(jd.kredit_idr), 0) AS cr
                  FROM acc_coa c
                  INNER JOIN acc_jurnal_detail jd ON jd.id_coa = c.id
                  INNER JOIN acc_jurnal_header jh ON jh.id = jd.id_jurnal
                  WHERE c.kategori_laporan = 'LABA_RUGI' AND c.is_header = 0
                    AND jh.status = 'POSTED' AND jh.tahun = ? AND jh.sumber_modul != 'YEAR_END_CLOSING'
                  GROUP BY c.id, jh.bulan
                  ORDER BY c.kode_akun ASC";
        $raw = $this->db->query($sql, [$tahun])->result();

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = ['pendapatan' => 0.0, 'hpp' => 0.0, 'laba_kotor' => 0.0, 'beban' => 0.0, 'laba_bersih' => 0.0];
        }
        foreach ($raw as $r) {
            $m = (int) $r->bulan;
            if ($m < 1 || $m > 12) continue;
            if ($r->tipe_akun === 'PENDAPATAN') {
                $months[$m]['pendapatan'] += ((float) $r->cr - (float) $r->dr);
            } elseif ($r->tipe_akun === 'HPP') {
                $months[$m]['hpp'] += ((float) $r->dr - (float) $r->cr);
            } elseif ($r->tipe_akun === 'BEBAN') {
                $months[$m]['beban'] += ((float) $r->dr - (float) $r->cr);
            } elseif ($r->tipe_akun === 'PENDAPATAN_LAIN') {
                $months[$m]['laba_bersih'] += ((float) $r->cr - (float) $r->dr);
            } elseif ($r->tipe_akun === 'BEBAN_LAIN') {
                $months[$m]['laba_bersih'] -= ((float) $r->dr - (float) $r->cr);
            }
        }
        $ytd = ['pendapatan' => 0.0, 'hpp' => 0.0, 'laba_kotor' => 0.0, 'beban' => 0.0, 'laba_bersih' => 0.0];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m]['pendapatan']  = round($months[$m]['pendapatan'], 2);
            $months[$m]['hpp']         = round($months[$m]['hpp'], 2);
            $months[$m]['laba_kotor']  = round($months[$m]['pendapatan'] - $months[$m]['hpp'], 2);
            $months[$m]['beban']       = round($months[$m]['beban'], 2);
            $months[$m]['laba_bersih'] = round($months[$m]['laba_bersih'] + $months[$m]['laba_kotor'] - $months[$m]['beban'], 2);
            foreach ($ytd as $k => $_) {
                $ytd[$k] = round($ytd[$k] + $months[$m][$k], 2);
            }
        }
        return ['tahun' => $tahun, 'months' => $months, 'ytd' => $ytd];
    }

    public function getNeraca($asOfDate)
    {
        $neracaRows = $this->_queryCoaSums(null, $asOfDate, false);
        // Compute unclosed YTD net profit (or all unclosed historical net profit if prior years weren't closed)
        $unclosedProfitRows = $this->_queryCoaSums(null, $asOfDate, false);
        $lr = self::buildIncomeStatement($unclosedProfitRows);

        return array_merge(
            ['as_of' => $asOfDate, 'laba_tahun_berjalan' => $lr['laba_bersih']],
            self::buildBalanceSheet($neracaRows, $lr['laba_bersih'])
        );
    }

    public function getArusKas($tglDari, $tglSampai)
    {
        $getCashAt = function ($op, $date) {
            $r = $this->db->select("COALESCE(SUM(jd.debit_idr - jd.kredit_idr), 0) AS bal", false)
                ->from('acc_jurnal_detail jd')
                ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
                ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
                ->where('c.tipe_akun', 'KAS_BANK')
                ->where('jh.status', 'POSTED')
                ->where("jh.tgl_jurnal {$op}", $date)
                ->get()->row();
            return $r ? round((float) $r->bal, 2) : 0.0;
        };

        $openingCash = $getCashAt('<', $tglDari);
        $closingCash = $getCashAt('<=', $tglSampai);

        // Fetch cash/bank lines in range paired with their journal's dominant counterpart account type
        $cashLines = $this->db->select('jh.id AS id_jurnal, jh.sumber_modul, jh.deskripsi, (jd.debit_idr - jd.kredit_idr) AS net_cash')
            ->from('acc_jurnal_detail jd')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
            ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
            ->where('c.tipe_akun', 'KAS_BANK')
            ->where('jh.status', 'POSTED')
            ->where('jh.tgl_jurnal >=', $tglDari)
            ->where('jh.tgl_jurnal <=', $tglSampai)
            ->get()
            ->result();

        $buckets = [];
        foreach ($cashLines as $cl) {
            $net = round((float) $cl->net_cash, 2);
            if (abs($net) <= 0.009) continue;

            // Inspect non-cash lines of this journal to classify Operasi / Investasi / Pendanaan
            $others = $this->db->select('c.tipe_akun, c.nama_akun')
                ->from('acc_jurnal_detail jd')
                ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
                ->where('jd.id_jurnal', (int) $cl->id_jurnal)
                ->where('c.tipe_akun !=', 'KAS_BANK')
                ->get()->result();

            $akt   = 'operasi';
            $label = 'Aktivitas Operasional (' . ($cl->sumber_modul ?: 'Umum') . ')';
            foreach ($others as $ot) {
                if (in_array($ot->tipe_akun, ['ASET_TETAP', 'ASET_LAIN'], true)) {
                    $akt   = 'investasi';
                    $label = 'Perolehan / Pelepasan Aset Tetap';
                    break;
                } elseif (in_array($ot->tipe_akun, ['EKUITAS', 'LIABILITAS_JANGKA_PANJANG'], true)) {
                    $akt   = 'pendanaan';
                    $label = 'Modal & Pendanaan Jangka Panjang';
                    break;
                }
            }
            if ($akt === 'operasi') {
                if ($cl->sumber_modul === 'AR_PAYMENT') $label = 'Penerimaan Kas dari Pelanggan (AR)';
                elseif ($cl->sumber_modul === 'AP_PAYMENT') $label = 'Pembayaran Kas ke Pemasok / Ekspedisi (AP)';
                elseif ($cl->sumber_modul === 'LANDED_COST') $label = 'Pembayaran Bea Masuk & Pajak Impor (PIB)';
                elseif ($cl->sumber_modul === 'PAYROLL') $label = 'Pembayaran Gaji & Tunjangan Karyawan';
                elseif ($cl->sumber_modul === 'KAS_BANK_MASUK') $label = 'Penerimaan Kas/Bank Lainnya';
                elseif ($cl->sumber_modul === 'KAS_BANK_KELUAR') $label = 'Pengeluaran Beban Operasional Kas/Bank';
                elseif ($cl->sumber_modul === 'TRANSFER_BANK') $label = 'Mutasi Transfer Antar Rekening (Net Nol)';
            }
            $key = $akt . '::' . $label;
            if (!isset($buckets[$key])) {
                $buckets[$key] = ['aktivitas' => $akt, 'label' => $label, 'net_cash' => 0.0];
            }
            $buckets[$key]['net_cash'] = round($buckets[$key]['net_cash'] + $net, 2);
        }

        return array_merge(
            ['tgl_dari' => $tglDari, 'tgl_sampai' => $tglSampai],
            self::buildCashFlowStatement(array_values($buckets), $openingCash, $closingCash)
        );
    }

    public function getPerubahanEkuitas($tahun)
    {
        $tahun = (int) $tahun;
        $start = sprintf('%04d-01-01', $tahun);
        $end   = sprintf('%04d-12-31', $tahun);

        // Opening equity (< Jan 1 of year, including cumulative prior unclosed P&L)
        $openEqRow = $this->db->select("COALESCE(SUM(CASE WHEN c.kategori_laporan = 'NERACA' AND c.tipe_akun = 'EKUITAS' THEN jd.kredit_idr - jd.debit_idr WHEN c.kategori_laporan = 'LABA_RUGI' THEN jd.kredit_idr - jd.debit_idr ELSE 0 END), 0) AS bal", false)
            ->from('acc_jurnal_detail jd')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
            ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
            ->where('jh.status', 'POSTED')
            ->where('jh.tgl_jurnal <', $start)
            ->get()->row();
        $saldoAwal = $openEqRow ? round((float) $openEqRow->bal, 2) : 0.0;

        $addEqRow = $this->db->select("COALESCE(SUM(jd.kredit_idr - jd.debit_idr), 0) AS bal", false)
            ->from('acc_jurnal_detail jd')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
            ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
            ->where('c.tipe_akun', 'EKUITAS')
            ->where('jh.status', 'POSTED')
            ->where('jh.tgl_jurnal >=', $start)
            ->where('jh.tgl_jurnal <=', $end)
            ->where('jh.sumber_modul !=', 'YEAR_END_CLOSING')
            ->get()->row();
        $mutasiModal = $addEqRow ? round((float) $addEqRow->bal, 2) : 0.0;

        $lr = $this->getLabaRugi($start, $end);
        $labaTahun = $lr['laba_bersih'];
        $saldoAkhir = round($saldoAwal + $mutasiModal + $labaTahun, 2);

        return [
            'tahun'        => $tahun,
            'saldo_awal'   => $saldoAwal,
            'mutasi_modal' => $mutasiModal,
            'laba_bersih'  => $labaTahun,
            'saldo_akhir'  => $saldoAkhir,
        ];
    }

    public function getLabaKotorAnalisa($tglDari, $tglSampai, $groupBy = 'PRODUK')
    {
        $this->load->model('Md_acc_sales', 'md_acc_sales');
        $this->load->model('Md_acc_inventory', 'md_acc_inventory');
        if (
            !$this->_colExists('invoice', 'status_posting')
            || !$this->_colExists('invoice', 'kurs')
            || !$this->_colExists('detail_barang_keluar', 'hpp_total_idr')
            || !$this->_colExists('barang', 'avg_cost_idr')
        ) {
            return [];
        }
        $g = strtoupper(trim((string) $groupBy));
        $sql = "SELECT dbi.id_barang, b.kode_barang, COALESCE(b.nama_barang, 'Produk') AS nama_barang,
                       i.id_customer, COALESCE(c.nama_customer, 'Customer') AS nama_customer,
                       i.id_marketing, COALESCE(m.nama, 'Kantor Pusat') AS nama_marketing,
                       dbi.qty, dbi.harga_total, i.kurs,
                       COALESCE(dbk.hpp_total_idr, dbi.qty * COALESCE(NULLIF(b.avg_cost_idr, 0), b.harga_beli_terakhir, 0)) AS hpp_idr
                FROM detail_barang_invoice dbi
                INNER JOIN invoice i ON i.id_invoice = dbi.id_invoice
                LEFT JOIN barang b ON b.id_barang = dbi.id_barang
                LEFT JOIN customer c ON c.id_customer = i.id_customer
                LEFT JOIN pengguna m ON m.pengguna_id = i.id_marketing
                LEFT JOIN detail_barang_keluar dbk ON dbk.id_detail_barang_invoice = dbi.id_detail_barang_invoice AND dbk.status = 1
                WHERE i.status = 1 AND i.status_posting = 'POSTED' AND dbi.status = 1
                  AND i.tgl_invoice >= ? AND i.tgl_invoice <= ?";
        $rows = $this->db->query($sql, [$tglDari, $tglSampai])->result();

        $grouped = [];
        foreach ($rows as $r) {
            if ($g === 'CUSTOMER') {
                $key = 'C:' . (int) $r->id_customer;
                $lbl = $r->nama_customer;
            } elseif ($g === 'MARKETING') {
                $key = 'M:' . (int) $r->id_marketing;
                $lbl = $r->nama_marketing;
            } else {
                $key = 'B:' . (int) $r->id_barang;
                $lbl = ($r->kode_barang ? $r->kode_barang . ' - ' : '') . $r->nama_barang;
            }
            if (!isset($grouped[$key])) {
                $grouped[$key] = ['label' => $lbl, 'qty' => 0.0, 'penjualan' => 0.0, 'hpp' => 0.0, 'laba_kotor' => 0.0, 'margin_pct' => 0.0];
            }
            $sales = round(Md_acc_core::parseMoney($r->harga_total ?? 0) * (float) ($r->kurs ?: 1), 2);
            $hpp   = round((float) $r->hpp_idr, 2);
            $grouped[$key]['qty']       = round($grouped[$key]['qty'] + (float) $r->qty, 2);
            $grouped[$key]['penjualan'] = round($grouped[$key]['penjualan'] + $sales, 2);
            $grouped[$key]['hpp']       = round($grouped[$key]['hpp'] + $hpp, 2);
        }

        $res = [];
        foreach ($grouped as $item) {
            $item['laba_kotor'] = round($item['penjualan'] - $item['hpp'], 2);
            $item['margin_pct'] = $item['penjualan'] > 0 ? round(($item['laba_kotor'] / $item['penjualan']) * 100, 2) : 0.0;
            $res[] = $item;
        }
        usort($res, function ($a, $b) {
            return $b['laba_kotor'] <=> $a['laba_kotor'];
        });
        return $res;
    }

    public function getDashboardFinancialKpis($tahun = null)
    {
        $tahun = $tahun ? (int) $tahun : (int) date('Y');
        $today = date('Y-m-d');
        $start = sprintf('%04d-01-01', $tahun);
        $end   = sprintf('%04d-12-31', $tahun);

        $this->load->model('Md_acc_sales', 'md_acc_sales');
        $setting = $this->md_acc_core->getPengaturan();

        $kasBal = 0.0;
        if ($this->_tableExists('acc_jurnal_detail') && $this->_tableExists('acc_jurnal_header') && $this->_tableExists('acc_coa')) {
            $kasRow = $this->db->select("COALESCE(SUM(jd.debit_idr - jd.kredit_idr), 0) AS bal", false)
                ->from('acc_jurnal_detail jd')
                ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
                ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
                ->where('c.tipe_akun', 'KAS_BANK')->where('jh.status', 'POSTED')
                ->get()->row();
            $kasBal = $kasRow ? round((float) $kasRow->bal, 2) : 0.0;
        }

        $arTotal   = 0.0;
        $arOverdue = 0;
        if (
            $this->_tableExists('invoice')
            && $this->_colExists('invoice', 'sisa_piutang_dec')
            && $this->_colExists('invoice', 'status_posting')
            && $this->_colExists('invoice', 'kurs')
            && $this->_colExists('invoice', 'tgl_jatuh_tempo')
        ) {
            $arRow = $this->db->select("COALESCE(SUM(sisa_piutang_dec * kurs), 0) AS tot, SUM(CASE WHEN tgl_jatuh_tempo < " . $this->db->escape($today) . " THEN 1 ELSE 0 END) AS overdue_cnt", false)
                ->where('status', 1)->where('status_posting', 'POSTED')->where('sisa_piutang_dec >', 0.01)
                ->get('invoice')->row();
            $arTotal   = $arRow ? round((float) $arRow->tot, 2) : 0.0;
            $arOverdue = $arRow ? (int) $arRow->overdue_cnt : 0;
        }

        $apTotal = 0.0;
        $qAp = @$this->db->query("SHOW TABLES LIKE 'acc_pembelian'");
        if ($qAp && $qAp->num_rows() > 0) {
            $apRow   = $this->db->select("COALESCE(SUM(sisa_hutang_orig * kurs), 0) AS tot", false)->where('status_posting', 'POSTED')->where('sisa_hutang_orig >', 0.01)->get('acc_pembelian')->row();
            $apTotal = $apRow ? round((float) $apRow->tot, 2) : 0.0;
        }

        $invValTotal = 0.0;
        $qInv = @$this->db->query("SHOW TABLES LIKE 'acc_stok_layer'");
        if ($qInv && $qInv->num_rows() > 0) {
            $invRow      = $this->db->select("COALESCE(SUM(qty_sisa * total_unit_cost_idr), 0) AS tot", false)->where('qty_sisa >', 0)->get('acc_stok_layer')->row();
            $invValTotal = $invRow ? round((float) $invRow->tot, 2) : 0.0;
        }

        $lr = $this->getLabaRugi($start, $end);

        return [
            'kas_bank_idr'        => $kasBal,
            'piutang_idr'         => $arTotal,
            'piutang_overdue_cnt' => $arOverdue,
            'hutang_idr'          => $apTotal,
            'persediaan_idr'      => $invValTotal,
            'pendapatan_ytd_idr'  => $lr['total_pendapatan'],
            'laba_bersih_ytd_idr' => $lr['laba_bersih'],
            'metode_hpp'          => $setting ? $setting->metode_hpp : 'AVERAGE',
        ];
    }
}
