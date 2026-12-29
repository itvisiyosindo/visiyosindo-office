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
            'beban_pajak'       => [],
        ];
        $tot = [
            'pendapatan'        => 0.0,
            'hpp'               => 0.0,
            'beban_operasional' => 0.0,
            'pendapatan_lain'   => 0.0,
            'beban_lain'        => 0.0,
            'beban_pajak'       => 0.0,
        ];

        foreach ($coaBalances as $row) {
            $r     = (array) $row;
            $tipe  = strtoupper(trim((string) ($r['tipe_akun'] ?? '')));
            $kode  = trim((string) ($r['kode_akun'] ?? ''));
            $dr    = (float) ($r['debit_idr'] ?? 0);
            $cr    = (float) ($r['kredit_idr'] ?? 0);

            $idCoa = (int) ($r['id'] ?? ($r['id_coa'] ?? 0));

            if ($tipe === 'PENDAPATAN') {
                $val = round($cr - $dr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['pendapatan'][] = ['id_coa' => $idCoa, 'kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['pendapatan']   = round($tot['pendapatan'] + $val, 2);
            } elseif ($tipe === 'HPP') {
                $val = round($dr - $cr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['hpp'][] = ['id_coa' => $idCoa, 'kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['hpp']   = round($tot['hpp'] + $val, 2);
            } elseif ($tipe === 'BEBAN') {
                $val = round($dr - $cr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['beban_operasional'][] = ['id_coa' => $idCoa, 'kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['beban_operasional']   = round($tot['beban_operasional'] + $val, 2);
            } elseif ($tipe === 'PENDAPATAN_LAIN') {
                $val = round($cr - $dr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['pendapatan_lain'][] = ['id_coa' => $idCoa, 'kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['pendapatan_lain']   = round($tot['pendapatan_lain'] + $val, 2);
            } elseif ($tipe === 'BEBAN_PAJAK' || ($tipe === 'BEBAN_LAIN' && strpos($kode, '8-2') === 0)) {
                $val = round($dr - $cr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['beban_pajak'][] = ['id_coa' => $idCoa, 'kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['beban_pajak']   = round($tot['beban_pajak'] + $val, 2);
            } elseif ($tipe === 'BEBAN_LAIN') {
                $val = round($dr - $cr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['beban_lain'][] = ['id_coa' => $idCoa, 'kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['beban_lain']   = round($tot['beban_lain'] + $val, 2);
            }
        }

        $labaKotor        = round($tot['pendapatan'] - $tot['hpp'], 2);
        $grossMarginPct   = $tot['pendapatan'] > 0 ? round(($labaKotor / $tot['pendapatan']) * 100, 2) : 0.0;
        $labaOperasional  = round($labaKotor - $tot['beban_operasional'], 2);
        $labaSebelumPajak = round($labaOperasional + $tot['pendapatan_lain'] - $tot['beban_lain'], 2);
        $labaBersih       = round($labaSebelumPajak - $tot['beban_pajak'], 2);

        return [
            'sections'           => $sec,
            'total_pendapatan'   => $tot['pendapatan'],
            'total_hpp'          => $tot['hpp'],
            'laba_kotor'         => $labaKotor,
            'gross_margin_pct'   => $grossMarginPct,
            'total_beban_ops'    => $tot['beban_operasional'],
            'laba_operasional'   => $labaOperasional,
            'total_pend_lain'    => $tot['pendapatan_lain'],
            'total_beban_lain'   => $tot['beban_lain'],
            'laba_sebelum_pajak' => $labaSebelumPajak,
            'total_beban_pajak'  => $tot['beban_pajak'],
            'laba_bersih'        => $labaBersih,
        ];
    }

    /**
     * Build Balance Sheet (Neraca) from cumulative NERACA COA balances + YTD Net Profit.
     */
    public static function buildBalanceSheet(array $coaBalances, $currentYearNetProfit = 0.0, $priorYearUnclosedProfit = 0.0)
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

            $idCoa = (int) ($r['id'] ?? ($r['id_coa'] ?? 0));

            if (in_array($tipe, $currentAssetTypes, true)) {
                $val = round($dr - $cr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['aset_lancar'][] = ['id_coa' => $idCoa, 'kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['aset_lancar']   = round($tot['aset_lancar'] + $val, 2);
            } elseif (in_array($tipe, ['ASET_TETAP', 'AKUM_PENYUSUTAN', 'ASET_LAIN'], true)) {
                // Contra-asset AKUM_PENYUSUTAN carries Credit balance => debit - credit is negative, reducing Net Fixed Assets
                $val = round($dr - $cr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['aset_tidak_lancar'][] = ['id_coa' => $idCoa, 'kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['aset_tidak_lancar']   = round($tot['aset_tidak_lancar'] + $val, 2);
            } elseif (in_array($tipe, ['HUTANG_USAHA', 'LIABILITAS_LANCAR_LAIN'], true)) {
                $val = round($cr - $dr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['liabilitas_pendek'][] = ['id_coa' => $idCoa, 'kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['liabilitas_pendek']   = round($tot['liabilitas_pendek'] + $val, 2);
            } elseif ($tipe === 'LIABILITAS_JANGKA_PANJANG') {
                $val = round($cr - $dr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['liabilitas_panjang'][] = ['id_coa' => $idCoa, 'kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['liabilitas_panjang']   = round($tot['liabilitas_panjang'] + $val, 2);
            } elseif ($tipe === 'EKUITAS') {
                $val = round($cr - $dr, 2);
                if (abs($val) <= 0.009) continue;
                $sec['ekuitas'][] = ['id_coa' => $idCoa, 'kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $tot['ekuitas']   = round($tot['ekuitas'] + $val, 2);
            }
        }

        $priorProfit = round((float) $priorYearUnclosedProfit, 2);
        if (abs($priorProfit) > 0.009) {
            $sec['ekuitas'][] = ['id_coa' => 0, 'kode_akun' => '3-9998', 'nama_akun' => 'Laba / (Rugi) Tahun Lalu (Belum Ditutup)', 'nilai' => $priorProfit];
            $tot['ekuitas']   = round($tot['ekuitas'] + $priorProfit, 2);
        }

        $ytdProfit = round((float) $currentYearNetProfit, 2);
        if (abs($ytdProfit) > 0.009) {
            $sec['ekuitas'][] = ['id_coa' => 0, 'kode_akun' => '3-9999', 'nama_akun' => 'Laba / (Rugi) Tahun Berjalan', 'nilai' => $ytdProfit];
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
     * Direct-method Cash Flow Statement classification & reconciliation (PSAK 2).
     */
    public static function buildCashFlowStatement(array $cashMovements, $openingCash, $closingCash, $efekKurs = 0.0)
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
        $fx       = round((float) $efekKurs, 2);
        $netChg   = round($net['operasi'] + $net['investasi'] + $net['pendanaan'], 2);
        $computed = round($open + $netChg + $fx, 2);

        return [
            'metode'           => 'LANGSUNG',
            'sections'         => $sec,
            'net_operasi'      => $net['operasi'],
            'net_investasi'    => $net['investasi'],
            'net_pendanaan'    => $net['pendanaan'],
            'efek_kurs'        => $fx,
            'net_change'       => $netChg,
            'opening_cash'     => $open,
            'closing_cash'     => $close,
            'computed_closing' => $computed,
            'is_reconciled'    => abs($computed - $close) <= 0.01,
            // Aliases used by Accurate Online style catalog preview & Excel export
            'kas_operasi'      => $net['operasi'],
            'kas_investasi'    => $net['investasi'],
            'kas_pendanaan'    => $net['pendanaan'],
            'kenaikan_kas'     => $netChg,
            'saldo_awal_kas'   => $open,
            'saldo_akhir_kas'  => $close,
        ];
    }

    /**
     * Indirect-method Cash Flow Statement (PSAK 2):
     * Starts from Net Income, adjusts non-cash items & working capital deltas,
     * then Investing, Financing, and FX Effect on Cash (PSAK 2 par. 28).
     */
    public static function buildIndirectCashFlow(array $p)
    {
        $ni             = round((float) ($p['laba_bersih'] ?? 0), 2);
        $depAddBack     = round((float) ($p['depresiasi'] ?? 0), 2);          // positive add-back (Cr movement on Akum Penyusutan excl. disposal)
        $dispLossOrGain = round((float) ($p['rugi_laba_disposisi'] ?? 0), 2); // + for Loss, - for Gain
        $fxCash         = round((float) ($p['efek_kurs'] ?? 0), 2);           // + for FX Gain on Cash/Bank, - for Loss
        $dPiutang       = round((float) ($p['delta_piutang'] ?? 0), 2);       // Dr increase => cash outflow (-)
        $dPersediaan    = round((float) ($p['delta_persediaan'] ?? 0), 2);
        $dAsetLancarL   = round((float) ($p['delta_aset_lancar_lain'] ?? 0), 2);
        $dHutang        = round((float) ($p['delta_hutang_usaha'] ?? 0), 2);  // Cr increase => cash inflow (+)
        $dLiabLancarL   = round((float) ($p['delta_liab_lancar_lain'] ?? 0), 2);
        $dAsetTetap     = round((float) ($p['delta_aset_tetap'] ?? 0), 2);    // Dr increase => investing outflow (-)
        $dAkumDispCr    = round((float) ($p['delta_akum_disposisi_cr'] ?? 0), 2); // Cr delta on Akum from disposal (usually negative)
        $dAsetLain      = round((float) ($p['delta_aset_lain'] ?? 0), 2);
        $dLiabPanjang   = round((float) ($p['delta_liab_panjang'] ?? 0), 2);  // Cr increase => financing inflow (+)
        $dEkuitasNonNi  = round((float) ($p['delta_ekuitas_non_laba'] ?? 0), 2);
        $open           = round((float) ($p['opening_cash'] ?? 0), 2);
        $close          = round((float) ($p['closing_cash'] ?? 0), 2);

        $sec = ['operasi' => [], 'investasi' => [], 'pendanaan' => []];
        $addLine = function ($bucket, $label, $val, $always = false) use (&$sec) {
            $v = round((float) $val, 2);
            if ($always || abs($v) > 0.009) {
                $sec[$bucket][] = ['label' => $label, 'nilai' => $v];
            }
        };

        // I. Operating Activities
        $addLine('operasi', 'Laba / (Rugi) Bersih Periode Berjalan', $ni, true);
        $addLine('operasi', 'Penyesuaian Non-Kas: Beban Penyusutan Aset Tetap', $depAddBack);
        $addLine('operasi', 'Penyesuaian Non-Kas: Rugi / (Laba) Pelepasan Aset Tetap', $dispLossOrGain);
        $addLine('operasi', 'Penyesuaian Non-Kas: Eliminasi Selisih Kurs Kas/Bank (PSAK 2)', -$fxCash);
        $addLine('operasi', 'Perubahan Modal Kerja: (Kenaikan) / Penurunan Piutang', -$dPiutang);
        $addLine('operasi', 'Perubahan Modal Kerja: (Kenaikan) / Penurunan Persediaan', -$dPersediaan);
        $addLine('operasi', 'Perubahan Modal Kerja: (Kenaikan) / Penurunan Aset Lancar Lainnya', -$dAsetLancarL);
        $addLine('operasi', 'Perubahan Modal Kerja: Kenaikan / (Penurunan) Hutang Usaha', $dHutang);
        $addLine('operasi', 'Perubahan Modal Kerja: Kenaikan / (Penurunan) Liabilitas Lancar Lain', $dLiabLancarL);

        // II. Investing Activities (net proceeds on disposal = -ΔAsetTetap + ΔAkum_disp - Rugi/(Laba) Disposisi)
        $invAsetTetap = round(-$dAsetTetap + $dAkumDispCr - $dispLossOrGain, 2);
        $addLine('investasi', 'Perolehan / Pelepasan Aset Tetap (Neto)', $invAsetTetap);
        $addLine('investasi', '(Kenaikan) / Penurunan Aset Tidak Lancar Lainnya', -$dAsetLain);

        // III. Financing Activities
        $addLine('pendanaan', 'Kenaikan / (Penurunan) Liabilitas Jangka Panjang', $dLiabPanjang);
        $addLine('pendanaan', 'Setoran / (Penarikan) Modal & Dividen', $dEkuitasNonNi);

        $netOps = 0.0; foreach ($sec['operasi'] as $it)   { $netOps = round($netOps + $it['nilai'], 2); }
        $netInv = 0.0; foreach ($sec['investasi'] as $it) { $netInv = round($netInv + $it['nilai'], 2); }
        $netFin = 0.0; foreach ($sec['pendanaan'] as $it) { $netFin = round($netFin + $it['nilai'], 2); }

        $netChg   = round($netOps + $netInv + $netFin, 2);
        $computed = round($open + $netChg + $fxCash, 2);

        return [
            'metode'           => 'TAK_LANGSUNG',
            'sections'         => $sec,
            'net_operasi'      => $netOps,
            'net_investasi'    => $netInv,
            'net_pendanaan'    => $netFin,
            'efek_kurs'        => $fxCash,
            'net_change'       => $netChg,
            'opening_cash'     => $open,
            'closing_cash'     => $close,
            'computed_closing' => $computed,
            'is_reconciled'    => abs($computed - $close) <= 0.01,
            'kas_operasi'      => $netOps,
            'kas_investasi'    => $netInv,
            'kas_pendanaan'    => $netFin,
            'kenaikan_kas'     => $netChg,
            'saldo_awal_kas'   => $open,
            'saldo_akhir_kas'  => $close,
        ];
    }

    /**
     * 30-60-90 Day Liquidity & Cash Flow Forecast (Pure Builder).
     */
    public static function buildCashFlowForecast($openingCash, array $bucketsIn, $asOfDate = null)
    {
        $open    = round((float) $openingCash, 2);
        $running = $open;
        $minBal  = $open;
        $labels  = [
            '0_30'  => '0 – 30 Hari (Termasuk Overdue)',
            '31_60' => '31 – 60 Hari',
            '61_90' => '61 – 90 Hari',
        ];
        $rows = [];
        foreach ($labels as $key => $label) {
            $b      = (array) ($bucketsIn[$key] ?? []);
            $ar     = round(max(0.0, (float) ($b['ar_inflow'] ?? 0)), 2);
            $gm     = round(max(0.0, (float) ($b['giro_masuk'] ?? 0)), 2);
            $ap     = round(max(0.0, (float) ($b['ap_outflow'] ?? 0)), 2);
            $gk     = round(max(0.0, (float) ($b['giro_keluar'] ?? 0)), 2);
            $rec    = round(max(0.0, (float) ($b['recurring_outflow'] ?? 0)), 2);
            $totIn  = round($ar + $gm, 2);
            $totOut = round($ap + $gk + $rec, 2);
            $net    = round($totIn - $totOut, 2);
            $running = round($running + $net, 2);
            if ($running < $minBal) {
                $minBal = $running;
            }
            $rows[] = [
                'bucket'            => $key,
                'label'             => $label,
                'ar_inflow'         => $ar,
                'giro_masuk'        => $gm,
                'total_inflow'      => $totIn,
                'ap_outflow'        => $ap,
                'giro_keluar'       => $gk,
                'recurring_outflow' => $rec,
                'total_outflow'     => $totOut,
                'net_cashflow'      => $net,
                'ending_balance'    => $running,
                'is_deficit'        => $running < -0.01,
            ];
        }
        return [
            'as_of'                 => $asOfDate ?: date('Y-m-d'),
            'opening_cash'          => $open,
            'buckets'               => $rows,
            'ending_90d_balance'    => $running,
            'min_projected_balance' => round($minBal, 2),
            'has_liquidity_warning' => $minBal < -0.01,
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
            $conds[] = "jyc.id IS NULL";
        }
        if (is_array($idDivisi)) {
            $cleanIds = array_values(array_filter(array_map('intval', $idDivisi), function ($v) { return $v > 0; }));
            if (!empty($cleanIds) && $this->_colExists('acc_jurnal_detail', 'id_divisi')) {
                $conds[] = "jd.id_divisi IN (" . implode(',', $cleanIds) . ")";
            }
        } elseif ((int) $idDivisi > 0 && $this->_colExists('acc_jurnal_detail', 'id_divisi')) {
            $conds[] = "jd.id_divisi = " . (int) $idDivisi;
        }
        $whereStr = implode(' AND ', $conds);

        $qb = $this->db->select("
            c.id, c.kode_akun, c.nama_akun, c.tipe_akun, c.kategori_laporan, c.saldo_normal,
            c.parent_id, c.level_akun,
            COALESCE(SUM(CASE WHEN {$whereStr} THEN jd.debit_idr ELSE 0 END), 0) AS debit_idr,
            COALESCE(SUM(CASE WHEN {$whereStr} THEN jd.kredit_idr ELSE 0 END), 0) AS kredit_idr
        ", false)
            ->from('acc_coa c')
            ->join('acc_jurnal_detail jd', 'jd.id_coa = c.id', 'left')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'left');
        if ($excludeYearEndClosing) {
            $qb->join('acc_jurnal_header jyc', "jyc.id = jh.reversal_of_id AND jyc.sumber_modul = 'YEAR_END_CLOSING'", 'left');
        }
        return $qb->where('c.is_header', 0)
            ->group_by(['c.id', 'c.kode_akun', 'c.nama_akun', 'c.tipe_akun', 'c.kategori_laporan', 'c.saldo_normal', 'c.parent_id', 'c.level_akun'])
            ->order_by('c.kode_akun', 'ASC')
            ->get()
            ->result_array();
    }

    public function getLabaRugi($tglDari, $tglSampai, $idDivisi = 0, array $options = [])
    {
        $rows = $this->_queryCoaSums($tglDari, $tglSampai, true, $idDivisi);
        $includeZero = !empty($options['include_zero']);

        if ($includeZero) {
            $sec = [
                'pendapatan'        => [],
                'hpp'               => [],
                'beban_operasional' => [],
                'pendapatan_lain'   => [],
                'beban_lain'        => [],
                'beban_pajak'       => [],
            ];
            $tot = [
                'pendapatan'        => 0.0,
                'hpp'               => 0.0,
                'beban_operasional' => 0.0,
                'pendapatan_lain'   => 0.0,
                'beban_lain'        => 0.0,
                'beban_pajak'       => 0.0,
            ];
            foreach ($rows as $row) {
                $tipe  = strtoupper(trim((string) ($row['tipe_akun'] ?? '')));
                $kode  = trim((string) ($row['kode_akun'] ?? ''));
                $dr    = (float) ($row['debit_idr'] ?? 0);
                $cr    = (float) ($row['kredit_idr'] ?? 0);
                $idCoa = (int) ($row['id'] ?? 0);
                if ($tipe === 'PENDAPATAN') {
                    $val = round($cr - $dr, 2);
                    $sec['pendapatan'][] = ['id_coa' => $idCoa, 'kode_akun' => $row['kode_akun'], 'nama_akun' => $row['nama_akun'], 'nilai' => $val];
                    $tot['pendapatan']   = round($tot['pendapatan'] + $val, 2);
                } elseif ($tipe === 'HPP') {
                    $val = round($dr - $cr, 2);
                    $sec['hpp'][] = ['id_coa' => $idCoa, 'kode_akun' => $row['kode_akun'], 'nama_akun' => $row['nama_akun'], 'nilai' => $val];
                    $tot['hpp']   = round($tot['hpp'] + $val, 2);
                } elseif ($tipe === 'BEBAN') {
                    $val = round($dr - $cr, 2);
                    $sec['beban_operasional'][] = ['id_coa' => $idCoa, 'kode_akun' => $row['kode_akun'], 'nama_akun' => $row['nama_akun'], 'nilai' => $val];
                    $tot['beban_operasional']   = round($tot['beban_operasional'] + $val, 2);
                } elseif ($tipe === 'PENDAPATAN_LAIN') {
                    $val = round($cr - $dr, 2);
                    $sec['pendapatan_lain'][] = ['id_coa' => $idCoa, 'kode_akun' => $row['kode_akun'], 'nama_akun' => $row['nama_akun'], 'nilai' => $val];
                    $tot['pendapatan_lain']   = round($tot['pendapatan_lain'] + $val, 2);
                } elseif ($tipe === 'BEBAN_PAJAK' || ($tipe === 'BEBAN_LAIN' && strpos($kode, '8-2') === 0)) {
                    $val = round($dr - $cr, 2);
                    $sec['beban_pajak'][] = ['id_coa' => $idCoa, 'kode_akun' => $row['kode_akun'], 'nama_akun' => $row['nama_akun'], 'nilai' => $val];
                    $tot['beban_pajak']   = round($tot['beban_pajak'] + $val, 2);
                } elseif ($tipe === 'BEBAN_LAIN') {
                    $val = round($dr - $cr, 2);
                    $sec['beban_lain'][] = ['id_coa' => $idCoa, 'kode_akun' => $row['kode_akun'], 'nama_akun' => $row['nama_akun'], 'nilai' => $val];
                    $tot['beban_lain']   = round($tot['beban_lain'] + $val, 2);
                }
            }
            $labaKotor        = round($tot['pendapatan'] - $tot['hpp'], 2);
            $grossMarginPct   = $tot['pendapatan'] > 0 ? round(($labaKotor / $tot['pendapatan']) * 100, 2) : 0.0;
            $labaOperasional  = round($labaKotor - $tot['beban_operasional'], 2);
            $labaSebelumPajak = round($labaOperasional + $tot['pendapatan_lain'] - $tot['beban_lain'], 2);
            $labaBersih       = round($labaSebelumPajak - $tot['beban_pajak'], 2);
            $built = [
                'sections'           => $sec,
                'total_pendapatan'   => $tot['pendapatan'],
                'total_hpp'          => $tot['hpp'],
                'laba_kotor'         => $labaKotor,
                'gross_margin_pct'   => $grossMarginPct,
                'total_beban_ops'    => $tot['beban_operasional'],
                'laba_operasional'   => $labaOperasional,
                'total_pend_lain'    => $tot['pendapatan_lain'],
                'total_beban_lain'   => $tot['beban_lain'],
                'laba_sebelum_pajak' => $labaSebelumPajak,
                'total_beban_pajak'  => $tot['beban_pajak'],
                'laba_bersih'        => $labaBersih,
            ];
        } else {
            $built = self::buildIncomeStatement($rows);
        }

        $divisiLabel = '[Semua Cabang]';
        if (is_array($idDivisi)) {
            $cleanIds = array_values(array_filter(array_map('intval', $idDivisi), function ($v) { return $v > 0; }));
            if (!empty($cleanIds) && $this->_tableExists('acc_divisi')) {
                $dRows = $this->db->where_in('id', $cleanIds)->get('acc_divisi')->result();
                $names = [];
                foreach ($dRows as $dr) {
                    $names[] = $dr->kode_divisi . ' (' . $dr->nama_divisi . ')';
                }
                if (!empty($names)) {
                    $divisiLabel = implode(', ', $names);
                }
            }
        } elseif ((int) $idDivisi > 0 && $this->_tableExists('acc_divisi')) {
            $dr = $this->db->where('id', (int) $idDivisi)->get('acc_divisi')->row();
            if ($dr) {
                $divisiLabel = $dr->kode_divisi . ' (' . $dr->nama_divisi . ')';
            }
        }

        return array_merge([
            'tgl_dari'    => $tglDari,
            'tgl_sampai'  => $tglSampai,
            'id_divisi'   => is_array($idDivisi) ? $idDivisi : (int) $idDivisi,
            'cabang_label'=> $divisiLabel,
            'options'     => [
                'only_total'          => !empty($options['only_total']),
                'show_parent'         => !isset($options['show_parent']) || !empty($options['show_parent']),
                'show_child'          => !isset($options['show_child']) || !empty($options['show_child']),
                'include_zero'        => $includeZero,
                'show_parent_balance' => !isset($options['show_parent_balance']) || !empty($options['show_parent_balance']),
            ],
        ], $built);
    }

    /**
     * Grafik Penjualan Bulanan (Accurate Online style).
     * Mengelompokkan total penjualan (Pendapatan Usaha / tipe PENDAPATAN) per bulan pada rentang tanggal.
     */
    public function getGrafikPenjualanBulanan($tglDari, $tglSampai, $divisiIds = [])
    {
        $dari   = $tglDari ?: date('Y-01-01');
        $sampai = $tglSampai ?: date('Y-m-d');
        if ($dari > $sampai) {
            $tmp = $dari; $dari = $sampai; $sampai = $tmp;
        }

        $bulanIndo = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
        $buckets = [];
        $cur = new DateTime(date('Y-m-01', strtotime($dari)));
        $end = new DateTime(date('Y-m-01', strtotime($sampai)));
        $guard = 0;
        while ($cur <= $end && $guard < 60) {
            $ym = $cur->format('Y-m');
            $m  = (int) $cur->format('n');
            $y  = (int) $cur->format('Y');
            $buckets[$ym] = [
                'ym'    => $ym,
                'label' => $bulanIndo[$m] . ' ' . $y,
                'nilai' => 0.0,
            ];
            $cur->modify('+1 month');
            $guard++;
        }

        $cleanIds = is_array($divisiIds)
            ? array_values(array_filter(array_map('intval', $divisiIds), function ($v) { return $v > 0; }))
            : ((int) $divisiIds > 0 ? [(int) $divisiIds] : []);

        if ($this->_tableExists('acc_coa') && $this->_tableExists('acc_jurnal_header') && $this->_tableExists('acc_jurnal_detail')) {
            $divCond = (!empty($cleanIds) && $this->_colExists('acc_jurnal_detail', 'id_divisi'))
                ? " AND jd.id_divisi IN (" . implode(',', $cleanIds) . ")"
                : "";
            $sql = "SELECT DATE_FORMAT(jh.tgl_jurnal, '%Y-%m') AS ym,
                           COALESCE(SUM(jd.kredit_idr - jd.debit_idr), 0) AS total_penjualan
                    FROM acc_jurnal_detail jd
                    INNER JOIN acc_jurnal_header jh ON jh.id = jd.id_jurnal
                    INNER JOIN acc_coa c ON c.id = jd.id_coa
                    WHERE jh.status = 'POSTED'
                      AND jh.sumber_modul != 'YEAR_END_CLOSING'
                      AND NOT EXISTS (SELECT 1 FROM acc_jurnal_header jyc WHERE jyc.id = jh.reversal_of_id AND jyc.sumber_modul = 'YEAR_END_CLOSING')
                      AND c.tipe_akun = 'PENDAPATAN'
                      AND jh.tgl_jurnal >= ?
                      AND jh.tgl_jurnal <= ?
                      {$divCond}
                    GROUP BY DATE_FORMAT(jh.tgl_jurnal, '%Y-%m')
                    ORDER BY ym ASC";
            $rows = $this->db->query($sql, [$dari, $sampai])->result();
            foreach ($rows as $r) {
                if (isset($buckets[$r->ym])) {
                    $buckets[$r->ym]['nilai'] = round((float) $r->total_penjualan, 2);
                }
            }
        }

        $cabangLabel = '[Semua Cabang]';
        if (!empty($cleanIds) && $this->_tableExists('acc_divisi')) {
            $dRows = $this->db->where_in('id', $cleanIds)->get('acc_divisi')->result();
            $names = [];
            foreach ($dRows as $dr) {
                $names[] = $dr->kode_divisi . ' (' . $dr->nama_divisi . ')';
            }
            if (!empty($names)) {
                $cabangLabel = implode(', ', $names);
            }
        }

        $items = array_values($buckets);
        $grandTotal = 0.0;
        $maxVal = 0.0;
        foreach ($items as $it) {
            $grandTotal += $it['nilai'];
            if ($it['nilai'] > $maxVal) $maxVal = $it['nilai'];
        }

        return [
            'tgl_dari'     => $dari,
            'tgl_sampai'   => $sampai,
            'cabang_label' => $cabangLabel,
            'items'        => $items,
            'grand_total'  => round($grandTotal, 2),
            'max_val'      => round($maxVal, 2),
        ];
    }

    /**
     * Laporan Nilai Persediaan (Accurate Online style):
     * Nama Barang | Kode Barang | Saldo Awal (Qty, Nilai) | Masuk (Qty, Nilai) | Keluar (Qty, Nilai) | Saldo Akhir (Qty, Nilai)
     */
    public function getNilaiPersediaan($tglDari, $tglSampai, array $filters = [])
    {
        $dari        = $tglDari ?: date('Y-m-01');
        $sampai      = $tglSampai ?: date('Y-m-d');
        $idKategori  = (int) ($filters['id_kategori'] ?? 0);
        $includeZero = !empty($filters['include_zero']);
        $keyword     = trim((string) ($filters['keyword'] ?? ''));
        $page        = max(1, (int) ($filters['page'] ?? 1));
        $perPage     = max(10, min(200, (int) ($filters['per_page'] ?? 50)));

        $where = ["b.status = 1"];
        $binds = [$dari, $dari, $dari, $sampai, $dari, $sampai, $dari, $sampai, $dari, $sampai];

        if ($idKategori > 0) {
            $where[] = "b.id_kategori = " . $idKategori;
        }
        if ($keyword !== '') {
            $kw = $this->db->escape_like_str($keyword);
            $where[] = "(b.nama_barang LIKE '%{$kw}%' OR b.kode_barang LIKE '%{$kw}%')";
        }

        $whereSql = implode(' AND ', $where);
        $havingSql = $includeZero
            ? ""
            : "HAVING (ABS(qty_awal) > 0.0001 OR ABS(nilai_awal) > 0.01 OR ABS(qty_masuk) > 0.0001 OR ABS(nilai_masuk) > 0.01 OR ABS(qty_keluar) > 0.0001 OR ABS(nilai_keluar) > 0.01)";

        $baseSql = "
            SELECT
                b.id_barang,
                b.nama_barang,
                b.kode_barang,
                COALESCE(kb.nama_kategori, '-') AS nama_kategori,
                COALESCE(SUM(CASE WHEN ks.tgl_transaksi < ? THEN (ks.qty_masuk - ks.qty_keluar) ELSE 0 END), 0) AS qty_awal,
                COALESCE(SUM(CASE WHEN ks.tgl_transaksi < ? THEN (CASE WHEN ks.qty_masuk > 0 OR ks.jenis_mutasi IN ('IN','ADJ_IN','OPENING','RETUR_IN','LANDED_COST') THEN ks.nilai_mutasi_idr ELSE -ABS(ks.nilai_mutasi_idr) END) ELSE 0 END), 0) AS nilai_awal,
                COALESCE(SUM(CASE WHEN ks.tgl_transaksi >= ? AND ks.tgl_transaksi <= ? THEN ks.qty_masuk ELSE 0 END), 0) AS qty_masuk,
                COALESCE(SUM(CASE WHEN ks.tgl_transaksi >= ? AND ks.tgl_transaksi <= ? AND (ks.qty_masuk > 0 OR ks.jenis_mutasi IN ('IN','ADJ_IN','OPENING','RETUR_IN','LANDED_COST')) THEN ABS(ks.nilai_mutasi_idr) ELSE 0 END), 0) AS nilai_masuk,
                COALESCE(SUM(CASE WHEN ks.tgl_transaksi >= ? AND ks.tgl_transaksi <= ? THEN ks.qty_keluar ELSE 0 END), 0) AS qty_keluar,
                COALESCE(SUM(CASE WHEN ks.tgl_transaksi >= ? AND ks.tgl_transaksi <= ? AND (ks.qty_keluar > 0 OR ks.jenis_mutasi IN ('OUT','ADJ_OUT','RETUR_OUT')) THEN ABS(ks.nilai_mutasi_idr) ELSE 0 END), 0) AS nilai_keluar
            FROM barang b
            LEFT JOIN kategori_barang kb ON kb.id_kategori = b.id_kategori
            LEFT JOIN acc_kartu_stok ks ON ks.id_barang = b.id_barang
            WHERE {$whereSql}
            GROUP BY b.id_barang, b.nama_barang, b.kode_barang, kb.nama_kategori
            {$havingSql}
            ORDER BY b.nama_barang ASC
        ";

        $allRows = $this->db->query($baseSql, $binds)->result_array();

        $totals = [
            'qty_awal' => 0.0, 'nilai_awal' => 0.0,
            'qty_masuk' => 0.0, 'nilai_masuk' => 0.0,
            'qty_keluar' => 0.0, 'nilai_keluar' => 0.0,
            'qty_akhir' => 0.0, 'nilai_akhir' => 0.0,
        ];

        $processed = [];
        foreach ($allRows as $r) {
            $qa = round((float) $r['qty_awal'], 4);
            $na = round((float) $r['nilai_awal'], 2);
            $qm = round((float) $r['qty_masuk'], 4);
            $nm = round((float) $r['nilai_masuk'], 2);
            $qk = round((float) $r['qty_keluar'], 4);
            $nk = round((float) $r['nilai_keluar'], 2);
            $qx = round($qa + $qm - $qk, 4);
            $nx = round($na + $nm - $nk, 2);

            $totals['qty_awal']     += $qa;
            $totals['nilai_awal']   += $na;
            $totals['qty_masuk']    += $qm;
            $totals['nilai_masuk']  += $nm;
            $totals['qty_keluar']   += $qk;
            $totals['nilai_keluar'] += $nk;
            $totals['qty_akhir']    += $qx;
            $totals['nilai_akhir']  += $nx;

            $processed[] = [
                'id_barang'     => (int) $r['id_barang'],
                'nama_barang'   => $r['nama_barang'],
                'kode_barang'   => $r['kode_barang'] ?: '-',
                'nama_kategori' => $r['nama_kategori'],
                'qty_awal'      => $qa,
                'nilai_awal'    => $na,
                'qty_masuk'     => $qm,
                'nilai_masuk'   => $nm,
                'qty_keluar'    => $qk,
                'nilai_keluar'  => $nk,
                'qty_akhir'     => $qx,
                'nilai_akhir'   => $nx,
            ];
        }

        $totalRows  = count($processed);
        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        if ($page > $totalPages) $page = $totalPages;
        $offset     = ($page - 1) * $perPage;
        $pagedRows  = !empty($filters['all_rows']) ? $processed : array_slice($processed, $offset, $perPage);

        $katLabel = '[Semua Kategori]';
        if ($idKategori > 0 && $this->_tableExists('kategori_barang')) {
            $kr = $this->db->where('id_kategori', $idKategori)->get('kategori_barang')->row();
            if ($kr) $katLabel = $kr->nama_kategori;
        }

        return [
            'tgl_dari'       => $dari,
            'tgl_sampai'     => $sampai,
            'kategori_label' => $katLabel,
            'rows'           => $pagedRows,
            'totals'         => $totals,
            'pagination'     => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total_rows'  => $totalRows,
                'total_pages' => $totalPages,
            ],
        ];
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
                    AND NOT EXISTS (SELECT 1 FROM acc_jurnal_header jyc WHERE jyc.id = jh.reversal_of_id AND jyc.sumber_modul = 'YEAR_END_CLOSING')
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
            } elseif (in_array($r->tipe_akun, ['BEBAN_LAIN', 'BEBAN_PAJAK'], true)) {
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
        $asOf       = $asOfDate ?: date('Y-m-d');
        $yearStart  = date('Y-01-01', strtotime($asOf));
        $neracaRows = $this->_queryCoaSums(null, $asOf, false);
        $ytdRows    = $this->_queryCoaSums($yearStart, $asOf, false);

        // Separate Prior-Year Unclosed P&L (3-9998) from Current-Year Net Profit (3-9999) so BS ties strictly to Year-N P&L
        $lrAll         = self::buildIncomeStatement($neracaRows);
        $lrYtd         = self::buildIncomeStatement($ytdRows);
        $priorUnclosed = round((float) $lrAll['laba_bersih'] - (float) $lrYtd['laba_bersih'], 2);

        return array_merge(
            [
                'as_of'                     => $asOf,
                'laba_tahun_berjalan'       => $lrYtd['laba_bersih'],
                'laba_tahun_lalu_unclosed'  => $priorUnclosed,
            ],
            self::buildBalanceSheet($neracaRows, $lrYtd['laba_bersih'], $priorUnclosed)
        );
    }

    /**
     * Neraca (Induk Skontro) — Accurate Online Horizontal Balance Sheet
     */
    public function getNeracaSkontro($asOfDate, array $options = [])
    {
        $asOf        = $asOfDate ?: date('Y-m-d');
        $yearStart   = date('Y-01-01', strtotime($asOf));
        $rows        = $this->_queryCoaSums(null, $asOf, false);
        $ytdRows     = $this->_queryCoaSums($yearStart, $asOf, false);
        $lrAll       = self::buildIncomeStatement($rows);
        $lrYtd       = self::buildIncomeStatement($ytdRows);
        $priorUncl   = round((float) $lrAll['laba_bersih'] - (float) $lrYtd['laba_bersih'], 2);
        $includeZero = !empty($options['include_zero']);

        $groups = [
            'kas_bank'               => [],
            'piutang'                => [],
            'persediaan'             => [],
            'aset_lancar_lain'       => [],
            'aset_tetap'             => [],
            'akum_penyusutan'        => [],
            'aset_lainnya'           => [],
            'utang_usaha'            => [],
            'liabilitas_pendek_lain' => [],
            'liabilitas_panjang'     => [],
            'ekuitas'                => [],
        ];
        $totals = array_fill_keys(array_keys($groups), 0.0);

        $assetMap = [
            'KAS_BANK'         => 'kas_bank',
            'PIUTANG_USAHA'    => 'piutang',
            'PIUTANG_LAIN'     => 'piutang',
            'PERSEDIAAN'       => 'persediaan',
            'ASET_LANCAR_LAIN' => 'aset_lancar_lain',
            'ASET_TETAP'       => 'aset_tetap',
            'AKUM_PENYUSUTAN'  => 'akum_penyusutan',
            'ASET_LAIN'        => 'aset_lainnya',
        ];
        $liabEqMap = [
            'HUTANG_USAHA'              => 'utang_usaha',
            'LIABILITAS_LANCAR_LAIN'    => 'liabilitas_pendek_lain',
            'LIABILITAS_JANGKA_PANJANG' => 'liabilitas_panjang',
            'EKUITAS'                   => 'ekuitas',
        ];

        foreach ($rows as $r) {
            $tipe  = strtoupper(trim((string) ($r['tipe_akun'] ?? '')));
            $dr    = (float) ($r['debit_idr'] ?? 0);
            $cr    = (float) ($r['kredit_idr'] ?? 0);
            $idCoa = (int) ($r['id'] ?? 0);

            if (isset($assetMap[$tipe])) {
                $val = round($dr - $cr, 2);
                if (!$includeZero && abs($val) <= 0.009) continue;
                $k = $assetMap[$tipe];
                $groups[$k][] = ['id_coa' => $idCoa, 'kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $totals[$k]   = round($totals[$k] + $val, 2);
            } elseif (isset($liabEqMap[$tipe])) {
                $val = round($cr - $dr, 2);
                if (!$includeZero && abs($val) <= 0.009) continue;
                $k = $liabEqMap[$tipe];
                $groups[$k][] = ['id_coa' => $idCoa, 'kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'nilai' => $val];
                $totals[$k]   = round($totals[$k] + $val, 2);
            }
        }

        if (abs($priorUncl) > 0.009) {
            $groups['ekuitas'][] = ['id_coa' => 0, 'kode_akun' => '3-9998', 'nama_akun' => 'Laba Tahun Lalu (Belum Ditutup)', 'nilai' => $priorUncl];
            $totals['ekuitas']   = round($totals['ekuitas'] + $priorUncl, 2);
        }

        $ytdProfit = round((float) $lrYtd['laba_bersih'], 2);
        if ($includeZero || abs($ytdProfit) > 0.009) {
            $groups['ekuitas'][] = ['id_coa' => 0, 'kode_akun' => '3-9999', 'nama_akun' => 'Laba Tahun Ini', 'nilai' => $ytdProfit];
            $totals['ekuitas']   = round($totals['ekuitas'] + $ytdProfit, 2);
        }

        $totAsetLancar      = round($totals['kas_bank'] + $totals['piutang'] + $totals['persediaan'] + $totals['aset_lancar_lain'], 2);
        $totAsetTidakLancar = round($totals['aset_tetap'] + $totals['akum_penyusutan'], 2);
        $totAset            = round($totAsetLancar + $totAsetTidakLancar + $totals['aset_lainnya'], 2);

        $totLiabPendek      = round($totals['utang_usaha'] + $totals['liabilitas_pendek_lain'], 2);
        $totLiabilitas      = round($totLiabPendek + $totals['liabilitas_panjang'], 2);
        $totLiabEkuitas     = round($totLiabilitas + $totals['ekuitas'], 2);
        $selisih            = round($totAset - $totLiabEkuitas, 2);

        return [
            'as_of'                   => $asOf,
            'groups'                  => $groups,
            'totals'                  => $totals,
            'total_aset_lancar'       => $totAsetLancar,
            'total_aset_tidak_lancar' => $totAsetTidakLancar,
            'total_aset_lainnya'      => $totals['aset_lainnya'],
            'total_aset'              => $totAset,
            'total_liabilitas_pendek' => $totLiabPendek,
            'total_liabilitas_panjang'=> $totals['liabilitas_panjang'],
            'total_liabilitas'        => $totLiabilitas,
            'total_ekuitas'           => $totals['ekuitas'],
            'total_liabilitas_ekuitas'=> $totLiabEkuitas,
            'selisih'                 => $selisih,
            'is_balanced'             => abs($selisih) <= 0.01,
            'options'                 => [
                'only_total'          => !empty($options['only_total']),
                'show_parent'         => !isset($options['show_parent']) || !empty($options['show_parent']),
                'show_child'          => !isset($options['show_child']) || !empty($options['show_child']),
                'include_zero'        => $includeZero,
                'show_parent_balance' => !isset($options['show_parent_balance']) || !empty($options['show_parent_balance']),
            ],
        ];
    }

    public function getArusKas($tglDari, $tglSampai)
    {
        // Include SALDO_AWAL (and its reversal) dated on $tglDari in openingCash so cut-off updates are not reported as Operating flows
        $escDari = $this->db->escape($tglDari);
        $isSaldoAwalOnDari = "(jh.tgl_jurnal = {$escDari} AND (jh.sumber_modul = 'SALDO_AWAL' OR EXISTS (SELECT 1 FROM acc_jurnal_header jsa WHERE jsa.id = jh.reversal_of_id AND jsa.sumber_modul = 'SALDO_AWAL')))";
        $openRow = $this->db->select("COALESCE(SUM(jd.debit_idr - jd.kredit_idr), 0) AS bal", false)
            ->from('acc_jurnal_detail jd')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
            ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
            ->where('c.tipe_akun', 'KAS_BANK')
            ->where('jh.status', 'POSTED')
            ->where("(jh.tgl_jurnal < {$escDari} OR {$isSaldoAwalOnDari})", null, false)
            ->get()->row();
        $openingCash = $openRow ? round((float) $openRow->bal, 2) : 0.0;

        $closeRow = $this->db->select("COALESCE(SUM(jd.debit_idr - jd.kredit_idr), 0) AS bal", false)
            ->from('acc_jurnal_detail jd')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
            ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
            ->where('c.tipe_akun', 'KAS_BANK')
            ->where('jh.status', 'POSTED')
            ->where('jh.tgl_jurnal <=', $tglSampai)
            ->get()->row();
        $closingCash = $closeRow ? round((float) $closeRow->bal, 2) : 0.0;

        // Fetch cash/bank lines in range (excluding cut-off SALDO_AWAL + its reversal on $tglDari)
        $cashLines = $this->db->select('jh.id AS id_jurnal, jh.sumber_modul, jh.deskripsi, (jd.debit_idr - jd.kredit_idr) AS net_cash')
            ->from('acc_jurnal_detail jd')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
            ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
            ->where('c.tipe_akun', 'KAS_BANK')
            ->where('jh.status', 'POSTED')
            ->where('jh.tgl_jurnal >=', $tglDari)
            ->where('jh.tgl_jurnal <=', $tglSampai)
            ->where("NOT {$isSaldoAwalOnDari}", null, false)
            ->get()
            ->result();

        $buckets  = [];
        $efekKurs = 0.0;
        foreach ($cashLines as $cl) {
            $net = round((float) $cl->net_cash, 2);
            if (abs($net) <= 0.009) continue;

            // PSAK 2 par. 28: Effect of exchange rate changes on cash/bank held in foreign currency
            if (in_array($cl->sumber_modul, ['REVALUASI_KURS', 'REVALUASI_KURS_REV'], true)) {
                $efekKurs = round($efekKurs + $net, 2);
                continue;
            }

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
            self::buildCashFlowStatement(array_values($buckets), $openingCash, $closingCash, $efekKurs)
        );
    }

    /**
     * Indirect-Method Cash Flow Statement (PSAK 2) derived from GL Net Income + Balance Sheet period deltas.
     */
    public function getArusKasTakLangsung($tglDari, $tglSampai)
    {
        $escDari = $this->db->escape($tglDari);
        $isSaldoAwalOnDari = "(jh.tgl_jurnal = {$escDari} AND (jh.sumber_modul = 'SALDO_AWAL' OR EXISTS (SELECT 1 FROM acc_jurnal_header jsa WHERE jsa.id = jh.reversal_of_id AND jsa.sumber_modul = 'SALDO_AWAL')))";
        $openRow = $this->db->select("COALESCE(SUM(jd.debit_idr - jd.kredit_idr), 0) AS bal", false)
            ->from('acc_jurnal_detail jd')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
            ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
            ->where('c.tipe_akun', 'KAS_BANK')
            ->where('jh.status', 'POSTED')
            ->where("(jh.tgl_jurnal < {$escDari} OR {$isSaldoAwalOnDari})", null, false)
            ->get()->row();
        $openingCash = $openRow ? round((float) $openRow->bal, 2) : 0.0;

        $closeRow = $this->db->select("COALESCE(SUM(jd.debit_idr - jd.kredit_idr), 0) AS bal", false)
            ->from('acc_jurnal_detail jd')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
            ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
            ->where('c.tipe_akun', 'KAS_BANK')
            ->where('jh.status', 'POSTED')
            ->where('jh.tgl_jurnal <=', $tglSampai)
            ->get()->row();
        $closingCash = $closeRow ? round((float) $closeRow->bal, 2) : 0.0;

        // Period GL movements excluding SALDO_AWAL (+ its reversal) on $tglDari and YEAR_END_CLOSING (+ its reversal)
        $rows = $this->db->select('c.kode_akun, c.tipe_akun, c.kategori_laporan, jh.sumber_modul, SUM(jd.debit_idr) AS dr, SUM(jd.kredit_idr) AS cr', false)
            ->from('acc_jurnal_detail jd')
            ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
            ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
            ->where('jh.status', 'POSTED')
            ->where('jh.tgl_jurnal >=', $tglDari)
            ->where('jh.tgl_jurnal <=', $tglSampai)
            ->where('jh.sumber_modul !=', 'YEAR_END_CLOSING')
            ->where("NOT EXISTS (SELECT 1 FROM acc_jurnal_header jyc WHERE jyc.id = jh.reversal_of_id AND jyc.sumber_modul = 'YEAR_END_CLOSING')", null, false)
            ->where("NOT {$isSaldoAwalOnDari}", null, false)
            ->group_by(['c.kode_akun', 'c.tipe_akun', 'c.kategori_laporan', 'jh.sumber_modul'])
            ->get()->result();

        $ni = 0.0; $dep = 0.0; $akumDispCr = 0.0; $dispLossGain = 0.0; $fxCash = 0.0;
        $dPiutang = 0.0; $dPers = 0.0; $dAsetLL = 0.0; $dHutang = 0.0; $dLiabLL = 0.0;
        $dAsetTetap = 0.0; $dAsetLain = 0.0; $dLiabPjg = 0.0; $dEkuitas = 0.0;

        foreach ($rows as $r) {
            $dr  = (float) $r->dr;
            $cr  = (float) $r->cr;
            $t   = strtoupper((string) $r->tipe_akun);
            $mod = strtoupper((string) $r->sumber_modul);
            $kd  = (string) $r->kode_akun;

            if ($r->kategori_laporan === 'LABA_RUGI') {
                $ni += ($cr - $dr);
                if (in_array($kd, ['7-1004', '8-1004'], true) || in_array($mod, ['DISPOSAL_ASET', 'DISPOSISI_ASET'], true)) {
                    // Loss (Dr > Cr) is positive add-back; Gain (Cr > Dr) is negative deduction
                    $dispLossGain += ($dr - $cr);
                }
                continue;
            }
            if ($t === 'KAS_BANK') {
                if (in_array($mod, ['REVALUASI_KURS', 'REVALUASI_KURS_REV'], true)) {
                    $fxCash += ($dr - $cr);
                }
            } elseif (in_array($t, ['PIUTANG_USAHA', 'PIUTANG_LAIN'], true)) {
                $dPiutang += ($dr - $cr);
            } elseif ($t === 'PERSEDIAAN') {
                $dPers += ($dr - $cr);
            } elseif ($t === 'ASET_LANCAR_LAIN') {
                $dAsetLL += ($dr - $cr);
            } elseif ($t === 'HUTANG_USAHA') {
                $dHutang += ($cr - $dr);
            } elseif ($t === 'LIABILITAS_LANCAR_LAIN') {
                $dLiabLL += ($cr - $dr);
            } elseif ($t === 'ASET_TETAP') {
                $dAsetTetap += ($dr - $cr);
            } elseif ($t === 'AKUM_PENYUSUTAN') {
                if (in_array($mod, ['DISPOSAL_ASET', 'DISPOSISI_ASET'], true)) {
                    $akumDispCr += ($cr - $dr);
                } else {
                    $dep += ($cr - $dr);
                }
            } elseif ($t === 'ASET_LAIN') {
                $dAsetLain += ($dr - $cr);
            } elseif ($t === 'LIABILITAS_JANGKA_PANJANG') {
                $dLiabPjg += ($cr - $dr);
            } elseif ($t === 'EKUITAS') {
                $dEkuitas += ($cr - $dr);
            }
        }

        return array_merge(
            ['tgl_dari' => $tglDari, 'tgl_sampai' => $tglSampai],
            self::buildIndirectCashFlow([
                'laba_bersih'             => $ni,
                'depresiasi'              => $dep,
                'rugi_laba_disposisi'     => $dispLossGain,
                'efek_kurs'               => $fxCash,
                'delta_piutang'           => $dPiutang,
                'delta_persediaan'        => $dPers,
                'delta_aset_lancar_lain'  => $dAsetLL,
                'delta_hutang_usaha'      => $dHutang,
                'delta_liab_lancar_lain'  => $dLiabLL,
                'delta_aset_tetap'        => $dAsetTetap,
                'delta_akum_disposisi_cr' => $akumDispCr,
                'delta_aset_lain'         => $dAsetLain,
                'delta_liab_panjang'      => $dLiabPjg,
                'delta_ekuitas_non_laba'  => $dEkuitas,
                'opening_cash'            => $openingCash,
                'closing_cash'            => $closingCash,
            ])
        );
    }

    /**
     * 30-60-90 Day Liquidity & Cash Flow Forecast from live AR, AP, Giro & Recurring Expenses.
     */
    public function getCashFlowForecast($asOfDate = null)
    {
        $asOf = $asOfDate ? date('Y-m-d', strtotime($asOfDate)) : date('Y-m-d');
        $d30  = date('Y-m-d', strtotime($asOf . ' +30 days'));
        $d60  = date('Y-m-d', strtotime($asOf . ' +60 days'));
        $d90  = date('Y-m-d', strtotime($asOf . ' +90 days'));

        $openCash = 0.0;
        if ($this->_tableExists('acc_jurnal_detail') && $this->_tableExists('acc_jurnal_header') && $this->_tableExists('acc_coa')) {
            $r = $this->db->select("COALESCE(SUM(jd.debit_idr - jd.kredit_idr), 0) AS bal", false)
                ->from('acc_jurnal_detail jd')
                ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
                ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
                ->where('c.tipe_akun', 'KAS_BANK')->where('jh.status', 'POSTED')->where('jh.tgl_jurnal <=', $asOf)
                ->get()->row();
            $openCash = $r ? round((float) $r->bal, 2) : 0.0;
        }

        $b = [
            '0_30'  => ['ar_inflow' => 0.0, 'giro_masuk' => 0.0, 'ap_outflow' => 0.0, 'giro_keluar' => 0.0, 'recurring_outflow' => 0.0],
            '31_60' => ['ar_inflow' => 0.0, 'giro_masuk' => 0.0, 'ap_outflow' => 0.0, 'giro_keluar' => 0.0, 'recurring_outflow' => 0.0],
            '61_90' => ['ar_inflow' => 0.0, 'giro_masuk' => 0.0, 'ap_outflow' => 0.0, 'giro_keluar' => 0.0, 'recurring_outflow' => 0.0],
        ];
        $pickBucket = function ($dt) use ($d30, $d60, $d90) {
            if (!$dt || $dt <= $d30) return '0_30';
            if ($dt <= $d60) return '31_60';
            if ($dt <= $d90) return '61_90';
            return null;
        };

        if ($this->_tableExists('invoice') && $this->_colExists('invoice', 'sisa_piutang_dec') && $this->_colExists('invoice', 'status_posting')) {
            $arRows = $this->db->select("COALESCE(tgl_jatuh_tempo, tgl_invoice) AS jt, (sisa_piutang_dec * COALESCE(NULLIF(kurs,0),1)) AS amt", false)
                ->where('status', 1)->where('status_posting', 'POSTED')->where('sisa_piutang_dec >', 0.01)
                ->get('invoice')->result();
            foreach ($arRows as $ar) {
                $k = $pickBucket($ar->jt);
                if ($k) $b[$k]['ar_inflow'] += (float) $ar->amt;
            }
        }
        if ($this->_tableExists('acc_pembelian')) {
            $apRows = $this->db->select("COALESCE(tgl_jatuh_tempo, tgl_bill) AS jt, (sisa_hutang_orig * COALESCE(NULLIF(kurs,0),1)) AS amt", false)
                ->where('status_posting', 'POSTED')->where('sisa_hutang_orig >', 0.01)
                ->get('acc_pembelian')->result();
            foreach ($apRows as $ap) {
                $k = $pickBucket($ap->jt);
                if ($k) $b[$k]['ap_outflow'] += (float) $ap->amt;
            }
        }
        if ($this->_tableExists('acc_giro')) {
            $gRows = $this->db->select('jenis_giro, tgl_jatuh_tempo, nominal_idr')
                ->where('status', 'OPEN')->get('acc_giro')->result();
            foreach ($gRows as $gr) {
                $k = $pickBucket($gr->tgl_jatuh_tempo);
                if (!$k) continue;
                if (strtoupper((string) $gr->jenis_giro) === 'MASUK') $b[$k]['giro_masuk'] += (float) $gr->nominal_idr;
                else $b[$k]['giro_keluar'] += (float) $gr->nominal_idr;
            }
        }
        if ($this->_tableExists('acc_recurring_template')) {
            $recRows = $this->db->where('is_active', 1)->get('acc_recurring_template')->result();
            foreach ($recRows as $rc) {
                $mod = strtoupper((string) ($rc->jenis_transaksi ?? ($rc->jenis_modul ?? '')));
                if (!in_array($mod, ['BEBAN', 'KAS_KELUAR', 'JURNAL', 'JURNAL_UMUM'], true)) continue;
                $nom = (float) ($rc->total_idr ?? ($rc->nominal_idr ?? 0));
                if ($nom <= 0) continue;
                $freq = strtoupper((string) ($rc->frekuensi ?? 'BULANAN'));
                $monthly = ($freq === 'MINGGUAN') ? ($nom * 4) : (($freq === 'KUARTALAN') ? ($nom / 3) : (($freq === 'TAHUNAN') ? ($nom / 12) : $nom));
                $b['0_30']['recurring_outflow']  += $monthly;
                $b['31_60']['recurring_outflow'] += $monthly;
                $b['61_90']['recurring_outflow'] += $monthly;
            }
        }

        return self::buildCashFlowForecast($openCash, $b, $asOf);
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
            ->where("NOT EXISTS (SELECT 1 FROM acc_jurnal_header jyc WHERE jyc.id = jh.reversal_of_id AND jyc.sumber_modul = 'YEAR_END_CLOSING')", null, false)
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
                ->where('jh.tgl_jurnal <=', $today)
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
            $arRow = $this->db->select("COALESCE(SUM(sisa_piutang_dec * COALESCE(NULLIF(kurs, 0), 1)), 0) AS tot, SUM(CASE WHEN tgl_jatuh_tempo < " . $this->db->escape($today) . " THEN 1 ELSE 0 END) AS overdue_cnt", false)
                ->where('status', 1)->where('status_posting', 'POSTED')->where('sisa_piutang_dec >', 0.01)
                ->get('invoice')->row();
            $arTotal   = $arRow ? round((float) $arRow->tot, 2) : 0.0;
            $arOverdue = $arRow ? (int) $arRow->overdue_cnt : 0;
        }

        $apTotal = 0.0;
        $qAp = @$this->db->query("SHOW TABLES LIKE 'acc_pembelian'");
        if ($qAp && $qAp->num_rows() > 0) {
            $apRow   = $this->db->select("COALESCE(SUM(sisa_hutang_orig * COALESCE(NULLIF(kurs, 0), 1)), 0) AS tot", false)->where('status_posting', 'POSTED')->where('sisa_hutang_orig >', 0.01)->get('acc_pembelian')->row();
            $apTotal = $apRow ? round((float) $apRow->tot, 2) : 0.0;
        }
        if ($this->_tableExists('acc_pencatatan_beban')) {
            $bbRow = $this->db->select('COALESCE(SUM(sisa_idr), 0) AS tot', false)
                ->where_in('status', ['POSTED', 'PARTIAL'])->where('sisa_idr >', 0.01)
                ->get('acc_pencatatan_beban')->row();
            if ($bbRow) {
                $apTotal = round($apTotal + (float) $bbRow->tot, 2);
            }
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

    /* =========================================================================
       COMPARATIVE REPORTS (YoY / PREV PERIOD) — PURE BUILDER + QUERIES
       ========================================================================= */

    /**
     * Merge two period reports (Laba Rugi or Neraca) into a comparative structure
     * with variance (Rp) and growth (%) per account & per summary total.
     */
    public static function buildComparativeReport(array $curr, array $prev, array $sectionKeys, array $summaryKeys)
    {
        $calcPct = function ($c, $p) {
            $diff = round($c - $p, 2);
            if (abs($p) > 0.009) {
                return round(($diff / abs($p)) * 100, 2);
            }
            return abs($c) > 0.009 ? ($c > 0 ? 100.0 : -100.0) : 0.0;
        };

        $sections = [];
        foreach ($sectionKeys as $sk) {
            $map = [];
            foreach (($curr['sections'][$sk] ?? []) as $it) {
                $k = (string) $it['kode_akun'];
                $map[$k] = [
                    'id_coa'     => (int) ($it['id_coa'] ?? 0),
                    'kode_akun'  => $k,
                    'nama_akun'  => $it['nama_akun'],
                    'nilai'      => round((float) $it['nilai'], 2),
                    'nilai_prev' => 0.0,
                ];
            }
            foreach (($prev['sections'][$sk] ?? []) as $it) {
                $k = (string) $it['kode_akun'];
                if (!isset($map[$k])) {
                    $map[$k] = [
                        'id_coa'     => (int) ($it['id_coa'] ?? 0),
                        'kode_akun'  => $k,
                        'nama_akun'  => $it['nama_akun'],
                        'nilai'      => 0.0,
                        'nilai_prev' => round((float) $it['nilai'], 2),
                    ];
                } else {
                    $map[$k]['nilai_prev'] = round((float) $it['nilai'], 2);
                    if ($map[$k]['id_coa'] <= 0 && !empty($it['id_coa'])) {
                        $map[$k]['id_coa'] = (int) $it['id_coa'];
                    }
                }
            }
            ksort($map);
            $rows = [];
            foreach ($map as $row) {
                $row['selisih'] = round($row['nilai'] - $row['nilai_prev'], 2);
                $row['pct']     = $calcPct($row['nilai'], $row['nilai_prev']);
                $rows[]         = $row;
            }
            $sections[$sk] = $rows;
        }

        $summary = [];
        foreach ($summaryKeys as $key) {
            $c = round((float) ($curr[$key] ?? 0), 2);
            $p = round((float) ($prev[$key] ?? 0), 2);
            $summary[$key] = [
                'curr'    => $c,
                'prev'    => $p,
                'selisih' => round($c - $p, 2),
                'pct'     => $calcPct($c, $p),
            ];
        }

        return [
            'is_comparative' => true,
            'sections'       => $sections,
            'summary'        => $summary,
        ];
    }

    public function getLabaRugiComparative($tglDari, $tglSampai, $compareMode = 'YOY', $idDivisi = 0)
    {
        $mode = strtoupper(trim((string) $compareMode));
        $curr = $this->getLabaRugi($tglDari, $tglSampai, $idDivisi);
        if ($mode === '' || $mode === 'NONE') {
            $curr['is_comparative'] = false;
            return $curr;
        }

        if ($mode === 'PREV_PERIOD') {
            $d1   = new DateTime($tglDari);
            $d2   = new DateTime($tglSampai);
            $days = max(1, (int) $d1->diff($d2)->days + 1);
            $prevSampai = (clone $d1)->modify('-1 day')->format('Y-m-d');
            $prevDari   = (clone $d1)->modify("-{$days} days")->format('Y-m-d');
            $cmpLabel   = "Periode Sebelumnya ({$prevDari} s/d {$prevSampai})";
        } else {
            $prevDari   = date('Y-m-d', strtotime($tglDari . ' -1 year'));
            $prevSampai = date('Y-m-d', strtotime($tglSampai . ' -1 year'));
            $cmpLabel   = "Tahun Lalu / YoY ({$prevDari} s/d {$prevSampai})";
        }

        $prev = $this->getLabaRugi($prevDari, $prevSampai, $idDivisi);
        $cmp  = self::buildComparativeReport(
            $curr,
            $prev,
            ['pendapatan', 'hpp', 'beban_operasional', 'pendapatan_lain', 'beban_lain', 'beban_pajak'],
            ['total_pendapatan', 'total_hpp', 'laba_kotor', 'total_beban_ops', 'laba_operasional', 'total_pend_lain', 'total_beban_lain', 'laba_sebelum_pajak', 'total_beban_pajak', 'laba_bersih']
        );

        return array_merge($curr, $cmp, [
            'compare_mode'  => $mode,
            'compare_label' => $cmpLabel,
            'prev_dari'     => $prevDari,
            'prev_sampai'   => $prevSampai,
        ]);
    }

    public function getNeracaComparative($asOfDate, $compareMode = 'YOY')
    {
        $mode = strtoupper(trim((string) $compareMode));
        $curr = $this->getNeraca($asOfDate);
        if ($mode === '' || $mode === 'NONE') {
            $curr['is_comparative'] = false;
            return $curr;
        }

        if ($mode === 'PREV_PERIOD' || $mode === 'PREV_MONTH') {
            $prevAsOf = date('Y-m-t', strtotime(date('Y-m-01', strtotime($asOfDate)) . ' -1 month'));
            $cmpLabel = "Akhir Bulan Lalu ({$prevAsOf})";
        } else {
            $prevAsOf = date('Y-m-d', strtotime($asOfDate . ' -1 year'));
            $cmpLabel = "Tahun Lalu / YoY ({$prevAsOf})";
        }

        $prev = $this->getNeraca($prevAsOf);
        $cmp  = self::buildComparativeReport(
            $curr,
            $prev,
            ['aset_lancar', 'aset_tidak_lancar', 'liabilitas_pendek', 'liabilitas_panjang', 'ekuitas'],
            ['total_aset_lancar', 'total_aset_tidak_lancar', 'total_aset', 'total_liabilitas_pendek', 'total_liabilitas_panjang', 'total_liabilitas', 'total_ekuitas', 'total_liabilitas_ekuitas']
        );

        return array_merge($curr, $cmp, [
            'compare_mode'  => $mode,
            'compare_label' => $cmpLabel,
            'prev_as_of'    => $prevAsOf,
        ]);
    }

    /* =========================================================================
       FINANCIAL RATIOS & HEALTH SCORE (PURE BUILDER + QUERY)
       ========================================================================= */

    /**
     * Build executive financial ratios & health score (0-100) from Laba Rugi, Neraca & sub-balances.
     */
    public static function buildFinancialRatios(array $lr, array $neraca, array $extra = [])
    {
        $pendapatan  = (float) ($lr['total_pendapatan'] ?? 0);
        $hpp         = (float) ($lr['total_hpp'] ?? 0);
        $labaKotor   = (float) ($lr['laba_kotor'] ?? 0);
        $labaOps     = (float) ($lr['laba_operasional'] ?? 0);
        $labaBersih  = (float) ($lr['laba_bersih'] ?? 0);

        $asetLancar  = (float) ($neraca['total_aset_lancar'] ?? 0);
        $totalAset   = (float) ($neraca['total_aset'] ?? 0);
        $liabPendek  = (float) ($neraca['total_liabilitas_pendek'] ?? 0);
        $totalLiab   = (float) ($neraca['total_liabilitas'] ?? 0);
        $totalEkuit  = (float) ($neraca['total_ekuitas'] ?? 0);

        $kasBank     = (float) ($extra['kas_bank'] ?? 0);
        $piutang     = (float) ($extra['piutang'] ?? 0);
        $persediaan  = (float) ($extra['persediaan'] ?? 0);
        $hutang      = (float) ($extra['hutang'] ?? 0);
        $periodDays  = max(1, (int) ($extra['period_days'] ?? 365));

        $ratios = [];
        $scoreSum = 0;
        $scoreCnt = 0;

        $addRatio = function ($key, $kategori, $nama, $nilai, $format, $rumus, $status, $ket) use (&$ratios, &$scoreSum, &$scoreCnt) {
            $ratios[] = [
                'key'        => $key,
                'kategori'   => $kategori,
                'nama'       => $nama,
                'nilai'      => $nilai === null ? null : round((float) $nilai, 2),
                'format'     => $format,
                'rumus'      => $rumus,
                'status'     => $status,
                'keterangan' => $ket,
            ];
            if ($status !== 'NA') {
                $scoreCnt++;
                $scoreSum += ($status === 'SEHAT' ? 100 : ($status === 'WASPADA' ? 60 : 20));
            }
        };

        // 1. Likuiditas
        if ($liabPendek > 0.01) {
            $cr = $asetLancar / $liabPendek;
            $addRatio('current_ratio', 'Likuiditas', 'Current Ratio (Rasio Lancar)', $cr, 'x', 'Aset Lancar / Liabilitas Jangka Pendek',
                $cr >= 1.5 ? 'SEHAT' : ($cr >= 1.0 ? 'WASPADA' : 'KRITIS'), 'Ideal >= 1.50x untuk menutup kewajiban jangka pendek');

            $qr = ($asetLancar - $persediaan) / $liabPendek;
            $addRatio('quick_ratio', 'Likuiditas', 'Quick Ratio (Acid-Test)', $qr, 'x', '(Aset Lancar - Persediaan) / Liabilitas Pendek',
                $qr >= 1.0 ? 'SEHAT' : ($qr >= 0.7 ? 'WASPADA' : 'KRITIS'), 'Ideal >= 1.00x tanpa bergantung penjualan stok');

            $cashR = $kasBank / $liabPendek;
            $addRatio('cash_ratio', 'Likuiditas', 'Cash Ratio', $cashR, 'x', 'Kas & Bank / Liabilitas Jangka Pendek',
                $cashR >= 0.3 ? 'SEHAT' : ($cashR >= 0.15 ? 'WASPADA' : 'KRITIS'), 'Ketersediaan kas langsung dibanding hutang lancar');
        } else {
            $addRatio('current_ratio', 'Likuiditas', 'Current Ratio (Rasio Lancar)', null, 'x', 'Aset Lancar / Liabilitas Jangka Pendek', 'NA', 'Belum ada liabilitas jangka pendek');
            $addRatio('quick_ratio', 'Likuiditas', 'Quick Ratio (Acid-Test)', null, 'x', '(Aset Lancar - Persediaan) / Liabilitas Pendek', 'NA', 'Belum ada liabilitas jangka pendek');
            $addRatio('cash_ratio', 'Likuiditas', 'Cash Ratio', null, 'x', 'Kas & Bank / Liabilitas Jangka Pendek', 'NA', 'Belum ada liabilitas jangka pendek');
        }

        // 2. Profitabilitas
        if ($pendapatan > 0.01) {
            $gpm = ($labaKotor / $pendapatan) * 100;
            $addRatio('gross_margin', 'Profitabilitas', 'Gross Profit Margin', $gpm, '%', 'Laba Kotor / Pendapatan × 100%',
                $gpm >= 25 ? 'SEHAT' : ($gpm >= 15 ? 'WASPADA' : 'KRITIS'), 'Margin kotor setelah HPP alkes/barang');

            $opm = ($labaOps / $pendapatan) * 100;
            $addRatio('operating_margin', 'Profitabilitas', 'Operating Margin (EBIT)', $opm, '%', 'Laba Operasional / Pendapatan × 100%',
                $opm >= 12 ? 'SEHAT' : ($opm >= 5 ? 'WASPADA' : 'KRITIS'), 'Efisiensi profit dari operasi inti');

            $npm = ($labaBersih / $pendapatan) * 100;
            $addRatio('net_margin', 'Profitabilitas', 'Net Profit Margin', $npm, '%', 'Laba Bersih / Pendapatan × 100%',
                $npm >= 10 ? 'SEHAT' : ($npm >= 3 ? 'WASPADA' : 'KRITIS'), 'Persentase laba bersih akhir');
        } else {
            $addRatio('gross_margin', 'Profitabilitas', 'Gross Profit Margin', null, '%', 'Laba Kotor / Pendapatan × 100%', 'NA', 'Belum ada pendapatan pada periode ini');
            $addRatio('operating_margin', 'Profitabilitas', 'Operating Margin (EBIT)', null, '%', 'Laba Operasional / Pendapatan × 100%', 'NA', 'Belum ada pendapatan pada periode ini');
            $addRatio('net_margin', 'Profitabilitas', 'Net Profit Margin', null, '%', 'Laba Bersih / Pendapatan × 100%', 'NA', 'Belum ada pendapatan pada periode ini');
        }

        $annFactor = 365 / max(1, $periodDays);
        if ($totalAset > 0.01) {
            $roa = ($labaBersih / $totalAset) * $annFactor * 100;
            $addRatio('roa', 'Profitabilitas', 'Return on Assets (ROA Disetahunkan)', $roa, '%', '(Laba Bersih / Total Aset) × (365 / Hari) × 100%',
                $roa >= 5 ? 'SEHAT' : ($roa >= 1 ? 'WASPADA' : 'KRITIS'), 'Efektivitas aset menghasilkan laba (disetahunkan)');
        } else {
            $addRatio('roa', 'Profitabilitas', 'Return on Assets (ROA Disetahunkan)', null, '%', '(Laba Bersih / Total Aset) × (365 / Hari) × 100%', 'NA', 'Total aset belum tercatat');
        }

        if ($totalEkuit > 0.01) {
            $roe = ($labaBersih / $totalEkuit) * $annFactor * 100;
            $addRatio('roe', 'Profitabilitas', 'Return on Equity (ROE Disetahunkan)', $roe, '%', '(Laba Bersih / Total Ekuitas) × (365 / Hari) × 100%',
                $roe >= 12 ? 'SEHAT' : ($roe >= 5 ? 'WASPADA' : 'KRITIS'), 'Imbal hasil modal pemegang saham (disetahunkan)');
        } else {
            $addRatio('roe', 'Profitabilitas', 'Return on Equity (ROE Disetahunkan)', null, '%', '(Laba Bersih / Total Ekuitas) × (365 / Hari) × 100%', 'NA', 'Total ekuitas nol/negatif');
        }

        // 3. Solvabilitas
        if ($totalEkuit > 0.01) {
            $der = $totalLiab / $totalEkuit;
            $addRatio('der', 'Solvabilitas', 'Debt-to-Equity Ratio (DER)', $der, 'x', 'Total Liabilitas / Total Ekuitas',
                $der <= 1.5 ? 'SEHAT' : ($der <= 2.5 ? 'WASPADA' : 'KRITIS'), 'Ideal <= 1.50x agar struktur modal aman');
        } else {
            $addRatio('der', 'Solvabilitas', 'Debt-to-Equity Ratio (DER)', null, 'x', 'Total Liabilitas / Total Ekuitas',
                $totalLiab > 0 ? 'KRITIS' : 'NA', $totalLiab > 0 ? 'Ekuitas nol/negatif dengan kewajiban aktif' : 'Belum ada data ekuitas');
        }

        if ($totalAset > 0.01) {
            $dar = ($totalLiab / $totalAset) * 100;
            $addRatio('dar', 'Solvabilitas', 'Debt-to-Asset Ratio', $dar, '%', 'Total Liabilitas / Total Aset × 100%',
                $dar <= 55 ? 'SEHAT' : ($dar <= 75 ? 'WASPADA' : 'KRITIS'), 'Porsi aset yang dibiayai utang (ideal <= 55%)');
        } else {
            $addRatio('dar', 'Solvabilitas', 'Debt-to-Asset Ratio', null, '%', 'Total Liabilitas / Total Aset × 100%', 'NA', 'Total aset belum tercatat');
        }

        // 4. Efisiensi & Modal Kerja
        $nwc = $asetLancar - $liabPendek;
        $addRatio('nwc', 'Modal Kerja', 'Net Working Capital', $nwc, 'rp', 'Aset Lancar - Liabilitas Jangka Pendek',
            $nwc > 0 ? 'SEHAT' : ($nwc == 0 ? 'NA' : 'KRITIS'), 'Bantalan modal kerja operasional');

        $dsoVal = null;
        if ($pendapatan > 0.01) {
            $dsoVal = ($piutang / $pendapatan) * $periodDays;
            $addRatio('dso', 'Modal Kerja', 'DSO (Umur Piutang Rata-rata)', $dsoVal, 'hari', '(Piutang Usaha / Pendapatan) × Hari Periode',
                $dsoVal <= 45 ? 'SEHAT' : ($dsoVal <= 75 ? 'WASPADA' : 'KRITIS'), 'Estimasi hari penagihan piutang dari customer');
        } else {
            $addRatio('dso', 'Modal Kerja', 'DSO (Umur Piutang Rata-rata)', null, 'hari', '(Piutang Usaha / Pendapatan) × Hari Periode', 'NA', 'Belum ada pendapatan pada periode ini');
        }

        $dioVal = null;
        $dpoVal = null;
        if ($hpp > 0.01) {
            $dioVal = ($persediaan / $hpp) * $periodDays;
            $addRatio('dio', 'Modal Kerja', 'DIO (Umur Persediaan Rata-rata)', $dioVal, 'hari', '(Persediaan / HPP) × Hari Periode',
                $dioVal <= 90 ? 'SEHAT' : ($dioVal <= 150 ? 'WASPADA' : 'KRITIS'), 'Rata-rata hari stok alkes tersimpan sebelum terjual');

            $dpoVal = ($hutang / $hpp) * $periodDays;
            $addRatio('dpo', 'Modal Kerja', 'DPO (Umur Hutang Rata-rata)', $dpoVal, 'hari', '(Hutang Usaha / HPP) × Hari Periode',
                $dpoVal <= 60 ? 'SEHAT' : ($dpoVal <= 90 ? 'WASPADA' : 'KRITIS'), 'Estimasi hari pembayaran hutang ke pemasok');
        } else {
            $addRatio('dio', 'Modal Kerja', 'DIO (Umur Persediaan Rata-rata)', null, 'hari', '(Persediaan / HPP) × Hari Periode', 'NA', 'Belum ada HPP pada periode ini');
            $addRatio('dpo', 'Modal Kerja', 'DPO (Umur Hutang Rata-rata)', null, 'hari', '(Hutang Usaha / HPP) × Hari Periode', 'NA', 'Belum ada HPP pada periode ini');
        }

        if ($dsoVal !== null && $dioVal !== null && $dpoVal !== null) {
            $ccc = $dsoVal + $dioVal - $dpoVal;
            $addRatio('ccc', 'Modal Kerja', 'Cash Conversion Cycle (CCC)', $ccc, 'hari', 'DSO + DIO - DPO',
                $ccc <= 60 ? 'SEHAT' : ($ccc <= 120 ? 'WASPADA' : 'KRITIS'), 'Siklus kas dari beli stok sampai uang pelanggan masuk');
        } else {
            $addRatio('ccc', 'Modal Kerja', 'Cash Conversion Cycle (CCC)', null, 'hari', 'DSO + DIO - DPO', 'NA', 'Memerlukan data Pendapatan & HPP');
        }

        $healthScore = $scoreCnt > 0 ? (int) round($scoreSum / $scoreCnt) : 0;
        $grade = $scoreCnt === 0 ? '-' : ($healthScore >= 85 ? 'A' : ($healthScore >= 70 ? 'B' : ($healthScore >= 50 ? 'C' : 'D')));

        return [
            'health_score' => $healthScore,
            'grade'        => $grade,
            'evaluated'    => $scoreCnt,
            'ratios'       => $ratios,
            'snapshot'     => [
                'kas_bank'   => round($kasBank, 2),
                'piutang'    => round($piutang, 2),
                'persediaan' => round($persediaan, 2),
                'hutang'     => round($hutang, 2),
                'laba_bersih'=> round($labaBersih, 2),
                'total_aset' => round($totalAset, 2),
            ],
        ];
    }

    public function getFinancialRatios($tglDari, $tglSampai, $idDivisi = 0)
    {
        $lr         = $this->getLabaRugi($tglDari, $tglSampai, $idDivisi);
        $neracaRows = $this->_queryCoaSums(null, $tglSampai, false);
        $unclosedLr = self::buildIncomeStatement($neracaRows);
        $neraca     = self::buildBalanceSheet($neracaRows, $unclosedLr['laba_bersih']);

        $kasBank = 0.0;
        $piutang = 0.0;
        $persed  = 0.0;
        $hutang  = 0.0;
        foreach ($neracaRows as $r) {
            $t  = strtoupper(trim((string) ($r['tipe_akun'] ?? '')));
            $dr = (float) ($r['debit_idr'] ?? 0);
            $cr = (float) ($r['kredit_idr'] ?? 0);
            if ($t === 'KAS_BANK') $kasBank += ($dr - $cr);
            elseif ($t === 'PIUTANG_USAHA') $piutang += ($dr - $cr);
            elseif ($t === 'PERSEDIAAN') $persed += ($dr - $cr);
            elseif ($t === 'HUTANG_USAHA') $hutang += ($cr - $dr);
        }

        $d1   = new DateTime($tglDari);
        $d2   = new DateTime($tglSampai);
        $days = max(1, (int) $d1->diff($d2)->days + 1);

        $res = self::buildFinancialRatios($lr, $neraca, [
            'kas_bank'    => $kasBank,
            'piutang'     => $piutang,
            'persediaan'  => $persed,
            'hutang'      => $hutang,
            'period_days' => $days,
        ]);
        $res['tgl_dari']   = $tglDari;
        $res['tgl_sampai'] = $tglSampai;
        return $res;
    }

    /* =========================================================================
       PRE-CLOSING HEALTH CHECK & AUTOMATED AUDIT ANOMALY DETECTOR
       ========================================================================= */

    public function getPreClosingHealthCheck($asOfDate = null)
    {
        $asOf   = $asOfDate ? date('Y-m-d', strtotime($asOfDate)) : date('Y-m-d');
        $checks = [];

        $addCheck = function ($kode, $kategori, $judul, $severity, $count, $nilaiIdr, $pesan, $actionLabel, $actionUrl) use (&$checks) {
            $checks[] = [
                'kode'         => $kode,
                'kategori'     => $kategori,
                'judul'        => $judul,
                'severity'     => $severity, // OK, INFO, WARNING, CRITICAL
                'count'        => (int) $count,
                'nilai_idr'    => round((float) $nilaiIdr, 2),
                'pesan'        => $pesan,
                'action_label' => $actionLabel,
                'action_url'   => $actionUrl,
            ];
        };

        // 1. Keseimbangan Neraca
        $neraca = $this->getNeraca($asOf);
        if ($neraca['is_balanced']) {
            $addCheck('BS_BALANCE', 'Integritas GL', 'Keseimbangan Neraca (Balance Check)', 'OK', 0, 0,
                'Total Aset sama persis dengan Total Liabilitas + Ekuitas per ' . $asOf . '.', 'Lihat Neraca', 'acc_laporan');
        } else {
            $addCheck('BS_BALANCE', 'Integritas GL', 'Keseimbangan Neraca (Balance Check)', 'CRITICAL', 1, abs($neraca['selisih']),
                'Neraca selisih Rp ' . number_format(abs($neraca['selisih']), 2, ',', '.') . '. Periksa saldo awal atau jurnal unbalance.', 'Cek Neraca Saldo', 'acc_buku_besar?tab=tb');
        }

        // 2. Jurnal Posted Tidak Balance
        if ($this->_tableExists('acc_jurnal_header')) {
            $unbal = $this->db->select('COUNT(id) AS cnt, COALESCE(SUM(ABS(total_debit_idr - total_kredit_idr)), 0) AS diff', false)
                ->where('status', 'POSTED')
                ->where('tgl_jurnal <=', $asOf)
                ->where('ABS(total_debit_idr - total_kredit_idr) >', 0.01)
                ->get('acc_jurnal_header')->row();
            $uCnt = (int) ($unbal->cnt ?? 0);
            if ($uCnt > 0) {
                $addCheck('GL_UNBALANCED', 'Integritas GL', 'Jurnal Posted Tidak Balance', 'CRITICAL', $uCnt, (float) ($unbal->diff ?? 0),
                    "Ditemukan {$uCnt} jurnal berstatus POSTED dengan Debit != Kredit.", 'Periksa Jurnal', 'acc_jurnal');
            } else {
                $addCheck('GL_UNBALANCED', 'Integritas GL', 'Jurnal Posted Tidak Balance', 'OK', 0, 0,
                    'Seluruh jurnal POSTED memiliki total Debit = Kredit.', 'Jurnal Umum', 'acc_jurnal');
            }

            // 3. Jurnal DRAFT belum diposting
            $draft = $this->db->select('COUNT(id) AS cnt, COALESCE(SUM(total_debit_idr), 0) AS tot', false)
                ->where('status', 'DRAFT')
                ->where('tgl_jurnal <=', $asOf)
                ->get('acc_jurnal_header')->row();
            $dCnt = (int) ($draft->cnt ?? 0);
            $addCheck('GL_DRAFT', 'Integritas GL', 'Jurnal DRAFT Belum Diposting', $dCnt > 0 ? 'WARNING' : 'OK', $dCnt, (float) ($draft->tot ?? 0),
                $dCnt > 0 ? "Ada {$dCnt} jurnal masih DRAFT hingga {$asOf}. Posting atau hapus sebelum tutup buku." : 'Tidak ada jurnal DRAFT yang menggantung.',
                'Buka Jurnal', 'acc_jurnal');
        }

        // 4. Saldo Akun Kas & Bank Negatif
        if ($this->_tableExists('acc_coa') && $this->_tableExists('acc_jurnal_detail') && $this->_tableExists('acc_jurnal_header')) {
            $negKas = $this->db->query(
                "SELECT c.kode_akun, c.nama_akun, COALESCE(SUM(jd.debit_idr - jd.kredit_idr), 0) AS bal
                 FROM acc_coa c
                 INNER JOIN acc_jurnal_detail jd ON jd.id_coa = c.id
                 INNER JOIN acc_jurnal_header jh ON jh.id = jd.id_jurnal
                 WHERE c.tipe_akun = 'KAS_BANK' AND c.is_header = 0 AND jh.status = 'POSTED' AND jh.tgl_jurnal <= ?
                 GROUP BY c.id, c.kode_akun, c.nama_akun
                 HAVING bal < -0.01",
                [$asOf]
            )->result();
            $nkCnt = count($negKas);
            $nkSum = 0.0;
            $nkNames = [];
            foreach ($negKas as $nk) {
                $nkSum += abs((float) $nk->bal);
                $nkNames[] = $nk->kode_akun . ' ' . $nk->nama_akun;
            }
            $addCheck('CASH_NEG', 'Kas & Bank', 'Saldo Akun Kas / Bank Minus', $nkCnt > 0 ? 'CRITICAL' : 'OK', $nkCnt, $nkSum,
                $nkCnt > 0 ? "{$nkCnt} akun Kas/Bank bersaldo negatif (" . implode(', ', array_slice($nkNames, 0, 3)) . "). Cek urutan tanggal/input." : 'Semua rekening Kas & Bank bersaldo normal (>= 0).',
                'Cek Kas & Bank', 'acc_kas_bank');
        }

        // 5. Mutasi Rekening Koran Belum Direkonsiliasi
        if ($this->_tableExists('acc_rekonsiliasi_mutasi')) {
            $unm = $this->db->select('COUNT(id) AS cnt, COALESCE(SUM(debit_bank + kredit_bank), 0) AS tot', false)
                ->where('status_cocok', 'UNMATCHED')
                ->where('tgl_mutasi <=', $asOf)
                ->get('acc_rekonsiliasi_mutasi')->row();
            $umCnt = (int) ($unm->cnt ?? 0);
            $addCheck('BANK_RECON', 'Kas & Bank', 'Mutasi Rekening Koran Belum Rekonsiliasi', $umCnt > 0 ? 'WARNING' : 'OK', $umCnt, (float) ($unm->tot ?? 0),
                $umCnt > 0 ? "{$umCnt} baris mutasi bank masih UNMATCHED." : 'Seluruh mutasi rekening koran sudah cocok (MATCHED).',
                'Rekonsiliasi Bank', 'acc_kas_bank?tab=rekonsiliasi');
        }

        // 6. Piutang Usaha (AR) Jatuh Tempo
        if ($this->_tableExists('invoice') && $this->_colExists('invoice', 'sisa_piutang_dec') && $this->_colExists('invoice', 'status_posting') && $this->_colExists('invoice', 'tgl_jatuh_tempo')) {
            $ar = $this->db->select('COUNT(id_invoice) AS cnt, COALESCE(SUM(sisa_piutang_dec * COALESCE(NULLIF(kurs,0),1)), 0) AS tot', false)
                ->where('status', 1)->where('status_posting', 'POSTED')->where('sisa_piutang_dec >', 0.01)
                ->where('tgl_jatuh_tempo <', $asOf)
                ->get('invoice')->row();
            $arCnt = (int) ($ar->cnt ?? 0);
            $addCheck('AR_OVERDUE', 'Piutang & Hutang', 'Piutang Usaha (AR) Melewati Jatuh Tempo', $arCnt > 0 ? 'WARNING' : 'OK', $arCnt, (float) ($ar->tot ?? 0),
                $arCnt > 0 ? "{$arCnt} invoice penjualan sudah lewat jatuh tempo (overdue). Segera tindak lanjuti penagihan." : 'Tidak ada piutang usaha yang melewati jatuh tempo.',
                'Aging Piutang', 'acc_piutang');
        }

        // 7. Hutang Usaha (AP) Jatuh Tempo
        if ($this->_tableExists('acc_pembelian')) {
            $ap = $this->db->select('COUNT(id) AS cnt, COALESCE(SUM(sisa_hutang_orig * COALESCE(NULLIF(kurs,0),1)), 0) AS tot', false)
                ->where('status_posting', 'POSTED')->where('sisa_hutang_orig >', 0.01)
                ->where('tgl_jatuh_tempo <', $asOf)
                ->get('acc_pembelian')->row();
            $apCnt = (int) ($ap->cnt ?? 0);
            $addCheck('AP_OVERDUE', 'Piutang & Hutang', 'Hutang Pemasok (AP) Melewati Jatuh Tempo', $apCnt > 0 ? 'WARNING' : 'OK', $apCnt, (float) ($ap->tot ?? 0),
                $apCnt > 0 ? "{$apCnt} tagihan pemasok telah lewat jatuh tempo." : 'Tidak ada hutang pemasok yang melewati jatuh tempo.',
                'Pembayaran AP', 'acc_hutang');
        }

        // 8. Invoice PPN Posted Belum Terbit Faktur Pajak Keluaran (Coretax)
        if ($this->_tableExists('invoice') && $this->_tableExists('acc_faktur_pajak') && $this->_colExists('invoice', 'status_posting') && $this->_colExists('invoice', 'ppn_dec')) {
            $hasJenis = $this->_colExists('invoice', 'jenis_faktur');
            $jenisFilter = $hasJenis ? " AND COALESCE(i.jenis_faktur, 'REGULER') != 'PROFORMA'" : '';
            $fpRow = $this->db->query(
                "SELECT COUNT(i.id_invoice) AS cnt, COALESCE(SUM(i.ppn_dec * COALESCE(i.kurs, 1)), 0) AS tot
                 FROM invoice i
                 LEFT JOIN acc_faktur_pajak fp ON fp.arah = 'KELUARAN' AND fp.sumber_modul = 'INVOICE' AND fp.sumber_id = i.id_invoice
                 WHERE i.status = 1 AND i.status_posting = 'POSTED' AND i.ppn_dec > 0.01{$jenisFilter}
                   AND i.tgl_invoice <= ? AND fp.id IS NULL",
                [$asOf]
            )->row();
            $fpCnt = (int) ($fpRow->cnt ?? 0);
            $addCheck('TAX_UNISSUED', 'Pajak (Coretax)', 'Invoice PPN Belum Dibuat Faktur Pajak', $fpCnt > 0 ? 'WARNING' : 'OK', $fpCnt, (float) ($fpRow->tot ?? 0),
                $fpCnt > 0 ? "{$fpCnt} invoice ber-PPN belum masuk antrean Faktur Pajak Keluaran Coretax." : 'Semua invoice PPN sudah memiliki catatan Faktur Pajak Keluaran.',
                'Faktur Pajak', 'acc_pajak_keluaran');
        }

        // 9. Periode Akuntansi Lampau Masih OPEN
        if ($this->_tableExists('acc_periode')) {
            $firstOfMonth = date('Y-m-01', strtotime($asOf));
            $openPer = $this->db->where('status', 'OPEN')->where('tgl_selesai <', $firstOfMonth)->count_all_results('acc_periode');
            $addCheck('PERIOD_OPEN', 'Tutup Buku', 'Periode Bulan Lampau Masih OPEN', $openPer > 0 ? 'INFO' : 'OK', $openPer, 0,
                $openPer > 0 ? "{$openPer} periode bulan sebelumnya masih berstatus OPEN. Pertimbangkan untuk mengunci periode agar data historis tidak berubah." : 'Seluruh periode bulan lampau sudah ditutup/dikunci.',
                'Kelola Periode', 'acc_periode');
        }

        // Helper for GL Control Account balances as of $asOf
        $glSumByTypes = function (array $types, $isCreditNormal = false) use ($asOf) {
            if (!$this->_tableExists('acc_coa') || !$this->_tableExists('acc_jurnal_header') || !$this->_tableExists('acc_jurnal_detail')) {
                return 0.0;
            }
            $expr = $isCreditNormal ? 'jd.kredit_idr - jd.debit_idr' : 'jd.debit_idr - jd.kredit_idr';
            $r = $this->db->select("COALESCE(SUM({$expr}), 0) AS bal", false)
                ->from('acc_jurnal_detail jd')
                ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
                ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
                ->where('jh.status', 'POSTED')->where('jh.tgl_jurnal <=', $asOf)
                ->where('c.is_header', 0)->where_in('c.tipe_akun', $types)
                ->get()->row();
            return $r ? round((float) $r->bal, 2) : 0.0;
        };

        // 10. Rekonsiliasi Subledger AR vs GL Piutang Usaha
        if ($this->_tableExists('invoice') && $this->_colExists('invoice', 'sisa_piutang_dec')) {
            $this->load->model('Md_acc_sales', 'md_acc_sales');
            $arAging = $this->md_acc_sales->getArAging($asOf);
            $subAr   = round((float) ($arAging['summary']['total'] ?? 0), 2);
            $glAr    = $glSumByTypes(['PIUTANG_USAHA'], false);
            $diffAr  = round($subAr - $glAr, 2);
            $addCheck('SUBLEDGER_AR_GL', 'Rekonsiliasi Subledger', 'Tie-Out Subledger Piutang (AR) vs Buku Besar', abs($diffAr) > 1.0 ? 'CRITICAL' : 'OK', abs($diffAr) > 1.0 ? 1 : 0, abs($diffAr),
                abs($diffAr) > 1.0
                    ? 'Selisih Subledger AR (Rp ' . number_format($subAr, 0, ',', '.') . ') vs GL Piutang Usaha (Rp ' . number_format($glAr, 0, ',', '.') . ') sebesar Rp ' . number_format($diffAr, 0, ',', '.') . '.'
                    : 'Subledger Aging Piutang cocok dengan Buku Besar (Rp ' . number_format($glAr, 0, ',', '.') . ').',
                'Penerimaan AR', 'acc_piutang');
        }

        // 11. Rekonsiliasi Subledger AP vs GL Hutang Usaha
        if ($this->_tableExists('acc_pembelian')) {
            $this->load->model('Md_acc_purchase', 'md_acc_purchase');
            $apAging = $this->md_acc_purchase->getApAging($asOf);
            $subAp   = round((float) ($apAging['summary']['total'] ?? 0), 2);
            $glAp    = $glSumByTypes(['HUTANG_USAHA'], true);
            $diffAp  = round($subAp - $glAp, 2);
            $addCheck('SUBLEDGER_AP_GL', 'Rekonsiliasi Subledger', 'Tie-Out Subledger Hutang (AP) vs Buku Besar', abs($diffAp) > 1.0 ? 'CRITICAL' : 'OK', abs($diffAp) > 1.0 ? 1 : 0, abs($diffAp),
                abs($diffAp) > 1.0
                    ? 'Selisih Subledger AP (Rp ' . number_format($subAp, 0, ',', '.') . ') vs GL Hutang Usaha (Rp ' . number_format($glAp, 0, ',', '.') . ') sebesar Rp ' . number_format($diffAp, 0, ',', '.') . '.'
                    : 'Subledger Aging Hutang cocok dengan Buku Besar (Rp ' . number_format($glAp, 0, ',', '.') . ').',
                'Pembayaran AP', 'acc_hutang');
        }

        // 12. Rekonsiliasi Subledger Persediaan (Layer Stok) vs GL Persediaan
        if ($this->_tableExists('acc_stok_layer')) {
            $invRow  = $this->db->select('COALESCE(SUM(qty_sisa * total_unit_cost_idr), 0) AS val', false)->where('qty_sisa >', 0)->get('acc_stok_layer')->row();
            $subInv  = $invRow ? round((float) $invRow->val, 2) : 0.0;
            $glInv   = $glSumByTypes(['PERSEDIAAN'], false);
            $diffInv = round($subInv - $glInv, 2);
            $addCheck('SUBLEDGER_INV_GL', 'Rekonsiliasi Subledger', 'Tie-Out Valuasi Persediaan vs Buku Besar', abs($diffInv) > 1.0 ? 'WARNING' : 'OK', abs($diffInv) > 1.0 ? 1 : 0, abs($diffInv),
                abs($diffInv) > 1.0
                    ? 'Selisih Valuasi Layer Stok (Rp ' . number_format($subInv, 0, ',', '.') . ') vs GL Persediaan (Rp ' . number_format($glInv, 0, ',', '.') . ') sebesar Rp ' . number_format($diffInv, 0, ',', '.') . '.'
                    : 'Valuasi Kartu Stok & Layer cocok dengan Buku Besar (Rp ' . number_format($glInv, 0, ',', '.') . ').',
                'Kartu Stok', 'acc_persediaan');
        }

        // 13. Rekonsiliasi Daftar Aset Tetap (Nilai Buku) vs GL Aset Tetap Neto
        if ($this->_tableExists('aset') && $this->_tableExists('acc_aset_penyusutan')) {
            $this->load->model('Md_acc_core', 'md_acc_core');
            $asets = $this->db->where('(dijual IS NULL OR dijual != 2)', null, false)->get('aset')->result();
            $faCost = 0.0;
            $faAkumAwal = 0.0;
            foreach ($asets as $as) {
                $faCost     = round($faCost + Md_acc_core::parseMoney($as->nilai ?? 0), 2);
                $faAkumAwal = round($faAkumAwal + (float) ($as->akumulasi_awal ?? 0), 2);
            }
            $depRow = $this->db->select('COALESCE(SUM(d.beban_penyusutan_idr), 0) AS dep', false)
                ->from('acc_aset_penyusutan d')
                ->join('aset a', 'a.id = d.id_aset', 'inner')
                ->where('d.status', 'POSTED')->where('d.tgl_penyusutan <=', $asOf)
                ->where('(a.dijual IS NULL OR a.dijual != 2)', null, false)
                ->get()->row();
            $subFaNbv = round(max(0.0, $faCost - $faAkumAwal - ($depRow ? (float) $depRow->dep : 0.0)), 2);
            $glFaNbv  = $glSumByTypes(['ASET_TETAP', 'AKUM_PENYUSUTAN'], false);
            $diffFa   = round($subFaNbv - $glFaNbv, 2);
            $addCheck('SUBLEDGER_FA_GL', 'Rekonsiliasi Subledger', 'Tie-Out Nilai Buku Aset Tetap vs Buku Besar', abs($diffFa) > 1.0 ? 'WARNING' : 'OK', abs($diffFa) > 1.0 ? 1 : 0, abs($diffFa),
                abs($diffFa) > 1.0
                    ? 'Selisih Nilai Buku Daftar Aset (Rp ' . number_format($subFaNbv, 0, ',', '.') . ') vs GL Aset Tetap Neto (Rp ' . number_format($glFaNbv, 0, ',', '.') . ') sebesar Rp ' . number_format($diffFa, 0, ',', '.') . '.'
                    : 'Daftar Aset Tetap cocok dengan Buku Besar (NBV Rp ' . number_format($glFaNbv, 0, ',', '.') . ').',
                'Aset Tetap', 'acc_aset_penyusutan');
        }

        // 14. Rekonsiliasi Subledger Pajak (PPN Keluaran/Masukan Bulan Berjalan) vs GL PPN
        if ($this->_tableExists('acc_faktur_pajak') && $this->_tableExists('acc_pengaturan')) {
            $mNow = (int) date('n', strtotime($asOf));
            $yNow = (int) date('Y', strtotime($asOf));
            $mStart = sprintf('%04d-%02d-01', $yNow, $mNow);
            $fpRow = $this->db->select("
                COALESCE(SUM(CASE WHEN arah='KELUARAN' AND status_coretax != 'CANCELLED' AND COALESCE(is_dipungut_pemungut,0)=0 AND kode_trx NOT IN ('07','08') THEN ppn_idr ELSE 0 END), 0) AS pk,
                COALESCE(SUM(CASE WHEN arah='MASUKAN' AND status_coretax != 'CANCELLED' AND COALESCE(is_dikreditkan,1)=1 THEN ppn_idr ELSE 0 END), 0) AS pm
            ", false)->where('masa_pajak', $mNow)->where('tahun_pajak', $yNow)->get('acc_faktur_pajak')->row();
            $retPk = 0.0;
            if ($this->_tableExists('acc_retur_penjualan')) {
                $rRetPk = $this->db->select('COALESCE(SUM(ppn_retur_idr), 0) AS v', false)
                    ->where('status', 'POSTED')->where('tgl_retur >=', $mStart)->where('tgl_retur <=', $asOf)
                    ->get('acc_retur_penjualan')->row();
                $retPk = $rRetPk ? round((float) $rRetPk->v, 2) : 0.0;
            }
            $set = $this->db->order_by('id', 'ASC')->limit(1)->get('acc_pengaturan')->row();
            $glPk = 0.0;
            if ($set && !empty($set->coa_ppn_keluaran)) {
                $rPk = $this->db->select('COALESCE(SUM(jd.kredit_idr - jd.debit_idr), 0) AS v', false)
                    ->from('acc_jurnal_detail jd')->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
                    ->where('jd.id_coa', (int) $set->coa_ppn_keluaran)->where('jh.status', 'POSTED')
                    ->where('jh.sumber_modul !=', 'SPT_PPN')->where('jh.tgl_jurnal >=', $mStart)->where('jh.tgl_jurnal <=', $asOf)
                    ->get()->row();
                $glPk = $rPk ? round((float) $rPk->v, 2) : 0.0;
            }
            $fpPk = round(($fpRow ? (float) $fpRow->pk : 0.0) - $retPk, 2);
            $diffPpn = round($fpPk - $glPk, 2);
            $addCheck('SUBLEDGER_PPN_GL', 'Rekonsiliasi Subledger', 'Tie-Out Faktur Pajak Keluaran vs GL PPN (Bulan Berjalan)', abs($diffPpn) > 1.0 ? 'WARNING' : 'OK', abs($diffPpn) > 1.0 ? 1 : 0, abs($diffPpn),
                abs($diffPpn) > 1.0
                    ? 'Selisih PPN Keluaran Coretax (Rp ' . number_format($fpPk, 0, ',', '.') . ') vs GL PPN Keluaran (Rp ' . number_format($glPk, 0, ',', '.') . ') sebesar Rp ' . number_format($diffPpn, 0, ',', '.') . '.'
                    : 'Faktur Pajak Keluaran bulan berjalan cocok dengan GL PPN Keluaran.',
                'Rekap SPT PPN', 'acc_spt_ppn');
        }

        $counts = ['OK' => 0, 'INFO' => 0, 'WARNING' => 0, 'CRITICAL' => 0];
        $deduct = 0;
        foreach ($checks as $c) {
            $counts[$c['severity']]++;
            if ($c['severity'] === 'CRITICAL') $deduct += 30;
            elseif ($c['severity'] === 'WARNING') $deduct += 10;
            elseif ($c['severity'] === 'INFO') $deduct += 3;
        }
        $readiness = max(0, 100 - $deduct);

        return [
            'as_of'           => $asOf,
            'readiness_score' => $readiness,
            'ready_to_close'  => $counts['CRITICAL'] === 0,
            'counts'          => $counts,
            'checks'          => $checks,
        ];
    }

    /* =========================================================================
       REAL OMSET, REAL PPN & COST FISKAL (DIAKUI PPN vs TIDAK DIAKUI PAJAK)
       ========================================================================= */

    /**
     * Pure builder for Director's Real Omset, Real PPN & Cost Tax-Recognition Report.
     */
    public static function buildRealOmsetPpnCostReport(array $sales, array $purchases, array $costCoaRows, $omsetGlIdr = 0.0)
    {
        $omsetPpn       = round((float) ($sales['omset_ppn_idr'] ?? 0), 2);
        $omsetNonPpn    = round((float) ($sales['omset_non_ppn_idr'] ?? 0), 2);
        $realOmsetInv   = round($omsetPpn + $omsetNonPpn, 2);
        $omsetGl        = round((float) $omsetGlIdr, 2);
        // Use GL revenue when > 0 for commercial P&L consistency, falling back to invoice sum
        $realOmsetTotal = $omsetGl > 0.01 ? $omsetGl : $realOmsetInv;

        $ppnKeluaran    = round((float) ($sales['ppn_keluaran_idr'] ?? 0), 2);
        $ppnMasukan     = round((float) ($purchases['ppn_masukan_idr'] ?? 0), 2);
        $ppnNet         = round($ppnKeluaran - $ppnMasukan, 2);

        $beliPpn        = round((float) ($purchases['beli_ppn_idr'] ?? 0), 2);
        $beliNonPpn     = round((float) ($purchases['beli_non_ppn_idr'] ?? 0), 2);

        $costBuckets = [
            'DIAKUI_PPN'         => [],
            'DIAKUI_PAJAK'       => [],
            'TIDAK_DIAKUI_PAJAK' => [],
        ];
        $costTotals = [
            'DIAKUI_PPN'         => 0.0,
            'DIAKUI_PAJAK'       => 0.0,
            'TIDAK_DIAKUI_PAJAK' => 0.0,
        ];

        foreach ($costCoaRows as $r) {
            $row  = (array) $r;
            $tipe = strtoupper(trim((string) ($row['tipe_akun'] ?? '')));
            if (!in_array($tipe, ['HPP', 'BEBAN', 'BEBAN_LAIN'], true)) {
                continue;
            }
            $val = round((float) ($row['debit_idr'] ?? 0) - (float) ($row['kredit_idr'] ?? 0), 2);
            if (abs($val) <= 0.009) {
                continue;
            }
            $klas = strtoupper(trim((string) ($row['klasifikasi_pajak'] ?? 'DIAKUI_PAJAK')));
            if (!isset($costBuckets[$klas])) {
                $klas = 'DIAKUI_PAJAK';
            }
            $costBuckets[$klas][] = [
                'id_coa'            => (int) ($row['id'] ?? ($row['id_coa'] ?? 0)),
                'kode_akun'         => (string) ($row['kode_akun'] ?? ''),
                'nama_akun'         => (string) ($row['nama_akun'] ?? ''),
                'tipe_akun'         => $tipe,
                'klasifikasi_pajak' => $klas,
                'nilai'             => $val,
            ];
            $costTotals[$klas] = round($costTotals[$klas] + $val, 2);
        }

        $totalRealCost   = round($costTotals['DIAKUI_PPN'] + $costTotals['DIAKUI_PAJAK'] + $costTotals['TIDAK_DIAKUI_PAJAK'], 2);
        $totalCostFiskal = round($costTotals['DIAKUI_PPN'] + $costTotals['DIAKUI_PAJAK'], 2);
        $costNonFiskal   = $costTotals['TIDAK_DIAKUI_PAJAK'];

        $labaKomersial   = round($realOmsetTotal - $totalRealCost, 2);
        $labaFiskal      = round($realOmsetTotal - $totalCostFiskal, 2); // = labaKomersial + costNonFiskal

        return [
            'omset' => [
                'omset_ppn_idr'      => $omsetPpn,
                'omset_non_ppn_idr'  => $omsetNonPpn,
                'omset_invoice_idr'  => $realOmsetInv,
                'omset_gl_idr'       => $omsetGl,
                'real_omset_idr'     => $realOmsetTotal,
                'cnt_inv_ppn'        => (int) ($sales['cnt_inv_ppn'] ?? 0),
                'cnt_inv_non_ppn'    => (int) ($sales['cnt_inv_non_ppn'] ?? 0),
            ],
            'ppn' => [
                'ppn_keluaran_idr'   => $ppnKeluaran,
                'ppn_masukan_idr'    => $ppnMasukan,
                'ppn_net_idr'        => $ppnNet,
                'status_ppn'         => $ppnNet > 0.01 ? 'KURANG_BAYAR' : ($ppnNet < -0.01 ? 'LEBIH_BAYAR' : 'NIHIL'),
            ],
            'pembelian' => [
                'beli_ppn_idr'       => $beliPpn,
                'beli_non_ppn_idr'   => $beliNonPpn,
                'total_beli_idr'     => round($beliPpn + $beliNonPpn, 2),
                'cnt_beli_ppn'       => (int) ($purchases['cnt_beli_ppn'] ?? 0),
                'cnt_beli_non_ppn'   => (int) ($purchases['cnt_beli_non_ppn'] ?? 0),
            ],
            'cost' => [
                'diakui_ppn_idr'         => $costTotals['DIAKUI_PPN'],
                'diakui_pajak_idr'       => $costTotals['DIAKUI_PAJAK'],
                'total_cost_fiskal_idr'  => $totalCostFiskal,
                'tidak_diakui_pajak_idr' => $costNonFiskal,
                'total_real_cost_idr'    => $totalRealCost,
                'sections'               => $costBuckets,
            ],
            'rekonsiliasi' => [
                'laba_komersial_idr'         => $labaKomersial,
                'koreksi_fiskal_positif_idr' => $costNonFiskal,
                'laba_fiskal_idr'            => $labaFiskal,
            ],
        ];
    }

    public function getRealOmsetPpnCost($tglDari, $tglSampai, $idDivisi = 0)
    {
        // 1. Sales: Real Omset PPN vs Non-PPN & Real PPN Keluaran from posted invoices
        $sales = ['omset_ppn_idr' => 0.0, 'omset_non_ppn_idr' => 0.0, 'ppn_keluaran_idr' => 0.0, 'cnt_inv_ppn' => 0, 'cnt_inv_non_ppn' => 0];
        if (
            $this->_tableExists('invoice')
            && $this->_colExists('invoice', 'status_posting')
            && $this->_colExists('invoice', 'dpp_dec')
            && $this->_colExists('invoice', 'ppn_dec')
        ) {
            $hasMode = $this->_colExists('invoice', 'mode_pajak');
            $hasKurs = $this->_colExists('invoice', 'kurs');
            $kursExp = $hasKurs ? 'COALESCE(NULLIF(kurs, 0), 1)' : '1';
            $isPpnCond = $hasMode ? "(mode_pajak != 'NON_PPN' OR ppn_dec > 0.009)" : "(ppn_dec > 0.009)";
            $r = $this->db->select("
                COALESCE(SUM(CASE WHEN {$isPpnCond} THEN dpp_dec * {$kursExp} ELSE 0 END), 0) AS omset_ppn_idr,
                COALESCE(SUM(CASE WHEN NOT {$isPpnCond} THEN dpp_dec * {$kursExp} ELSE 0 END), 0) AS omset_non_ppn_idr,
                COALESCE(SUM(ppn_dec * {$kursExp}), 0) AS ppn_keluaran_idr,
                SUM(CASE WHEN {$isPpnCond} THEN 1 ELSE 0 END) AS cnt_inv_ppn,
                SUM(CASE WHEN NOT {$isPpnCond} THEN 1 ELSE 0 END) AS cnt_inv_non_ppn
            ", false)
                ->from('invoice')
                ->where('status', 1)
                ->where('status_posting', 'POSTED')
                ->where('tgl_invoice >=', $tglDari)
                ->where('tgl_invoice <=', $tglSampai)
                ->get()->row_array();
            if ($r) {
                $sales = $r;
            }
        }

        // 2. Purchases: Cost Pembelian PPN vs Non-PPN & Real PPN Masukan
        $purchases = ['beli_ppn_idr' => 0.0, 'beli_non_ppn_idr' => 0.0, 'ppn_masukan_idr' => 0.0, 'cnt_beli_ppn' => 0, 'cnt_beli_non_ppn' => 0];
        if ($this->_tableExists('acc_pembelian')) {
            $r = $this->db->select("
                COALESCE(SUM(CASE WHEN (is_kena_ppn = 1 OR ppn_idr > 0.009) THEN dpp_idr ELSE 0 END), 0) AS beli_ppn_idr,
                COALESCE(SUM(CASE WHEN NOT (is_kena_ppn = 1 OR ppn_idr > 0.009) THEN dpp_idr ELSE 0 END), 0) AS beli_non_ppn_idr,
                COALESCE(SUM(ppn_idr), 0) AS ppn_masukan_idr,
                SUM(CASE WHEN (is_kena_ppn = 1 OR ppn_idr > 0.009) THEN 1 ELSE 0 END) AS cnt_beli_ppn,
                SUM(CASE WHEN NOT (is_kena_ppn = 1 OR ppn_idr > 0.009) THEN 1 ELSE 0 END) AS cnt_beli_non_ppn
            ", false)
                ->from('acc_pembelian')
                ->where('status_posting', 'POSTED')
                ->where('tgl_bill >=', $tglDari)
                ->where('tgl_bill <=', $tglSampai)
                ->get()->row_array();
            if ($r) {
                $purchases = $r;
            }
        }

        // 3. GL Revenue & Cost COA Breakdown with klasifikasi_pajak
        $costRows = [];
        $omsetGl  = 0.0;
        if ($this->_tableExists('acc_coa') && $this->_tableExists('acc_jurnal_header') && $this->_tableExists('acc_jurnal_detail')) {
            $hasKlas = $this->_colExists('acc_coa', 'klasifikasi_pajak');
            $klasSel = $hasKlas ? "COALESCE(c.klasifikasi_pajak, 'DIAKUI_PAJAK') AS klasifikasi_pajak" : "'DIAKUI_PAJAK' AS klasifikasi_pajak";
            $conds   = [
                "jh.status = 'POSTED'",
                "jh.sumber_modul != 'YEAR_END_CLOSING'",
                "jyc.id IS NULL",
                "jh.tgl_jurnal >= " . $this->db->escape($tglDari),
                "jh.tgl_jurnal <= " . $this->db->escape($tglSampai),
            ];
            if ((int) $idDivisi > 0 && $this->_colExists('acc_jurnal_detail', 'id_divisi')) {
                $conds[] = "jd.id_divisi = " . (int) $idDivisi;
            }
            $whereStr = implode(' AND ', $conds);

            $glRows = $this->db->select("
                c.id, c.kode_akun, c.nama_akun, c.tipe_akun, {$klasSel},
                COALESCE(SUM(CASE WHEN {$whereStr} THEN jd.debit_idr ELSE 0 END), 0) AS debit_idr,
                COALESCE(SUM(CASE WHEN {$whereStr} THEN jd.kredit_idr ELSE 0 END), 0) AS kredit_idr
            ", false)
                ->from('acc_coa c')
                ->join('acc_jurnal_detail jd', 'jd.id_coa = c.id', 'left')
                ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'left')
                ->join('acc_jurnal_header jyc', "jyc.id = jh.reversal_of_id AND jyc.sumber_modul = 'YEAR_END_CLOSING'", 'left')
                ->where('c.is_header', 0)
                ->where_in('c.tipe_akun', ['PENDAPATAN', 'HPP', 'BEBAN', 'BEBAN_LAIN'])
                ->group_by($hasKlas ? ['c.id', 'c.kode_akun', 'c.nama_akun', 'c.tipe_akun', 'c.klasifikasi_pajak'] : ['c.id', 'c.kode_akun', 'c.nama_akun', 'c.tipe_akun'])
                ->order_by('c.kode_akun', 'ASC')
                ->get()->result_array();

            foreach ($glRows as $gr) {
                if ($gr['tipe_akun'] === 'PENDAPATAN') {
                    $omsetGl = round($omsetGl + ((float) $gr['kredit_idr'] - (float) $gr['debit_idr']), 2);
                } else {
                    $costRows[] = $gr;
                }
            }
        }

        $res = self::buildRealOmsetPpnCostReport($sales, $purchases, $costRows, $omsetGl);
        $res['tgl_dari']   = $tglDari;
        $res['tgl_sampai'] = $tglSampai;
        $res['id_divisi']  = (int) $idDivisi;
        return $res;
    }

    /* =========================================================================
       FASE 4: 7 LAPORAN INTI ACCURATE ONLINE (REAL SQL-BACKED)
       ========================================================================= */

    /**
     * 1. Laba/Rugi per Cabang / Divisi (Pivot Comparison across all active divisions)
     */
    public function getLabaRugiPerCabang($tglDari, $tglSampai)
    {
        $divisis = $this->db->where('is_active', 1)->order_by('id', 'ASC')->get('acc_divisi')->result();
        $cols    = [];
        foreach ($divisis as $dv) {
            $cols[] = ['id' => (int) $dv->id, 'kode' => $dv->kode_divisi, 'nama' => $dv->nama_divisi];
        }
        $cols[] = ['id' => 0, 'kode' => 'UMUM', 'nama' => 'Tanpa Cabang / Umum'];

        $sql = "
            SELECT COALESCE(jd.id_divisi, 0) AS id_divisi,
                   c.tipe_akun,
                   COALESCE(SUM(jd.debit_idr), 0) AS dr,
                   COALESCE(SUM(jd.kredit_idr), 0) AS cr
            FROM acc_jurnal_detail jd
            INNER JOIN acc_jurnal_header jh ON jh.id = jd.id_jurnal
            INNER JOIN acc_coa c ON c.id = jd.id_coa
            WHERE jh.status = 'POSTED'
              AND jh.sumber_modul != 'YEAR_END_CLOSING'
              AND NOT EXISTS (SELECT 1 FROM acc_jurnal_header jyc WHERE jyc.id = jh.reversal_of_id AND jyc.sumber_modul = 'YEAR_END_CLOSING')
              AND jh.tgl_jurnal >= ? AND jh.tgl_jurnal <= ?
              AND c.kategori_laporan = 'LABA_RUGI'
            GROUP BY COALESCE(jd.id_divisi, 0), c.tipe_akun
        ";
        $raw = $this->db->query($sql, [$tglDari, $tglSampai])->result();

        $matrix = [];
        foreach ($cols as $col) {
            $matrix[$col['id']] = ['pendapatan' => 0.0, 'hpp' => 0.0, 'laba_kotor' => 0.0, 'beban' => 0.0, 'pend_lain' => 0.0, 'beban_lain' => 0.0, 'laba_bersih' => 0.0];
        }
        foreach ($raw as $r) {
            $did = (int) $r->id_divisi;
            if (!isset($matrix[$did])) {
                $did = 0;
            }
            $dr = (float) $r->dr;
            $cr = (float) $r->cr;
            switch ($r->tipe_akun) {
                case 'PENDAPATAN':       $matrix[$did]['pendapatan'] += ($cr - $dr); break;
                case 'HPP':              $matrix[$did]['hpp']        += ($dr - $cr); break;
                case 'BEBAN':            $matrix[$did]['beban']      += ($dr - $cr); break;
                case 'PENDAPATAN_LAIN':  $matrix[$did]['pend_lain']  += ($cr - $dr); break;
                case 'BEBAN_LAIN':
                case 'BEBAN_PAJAK':      $matrix[$did]['beban_lain'] += ($dr - $cr); break;
            }
        }

        $totals = ['pendapatan' => 0.0, 'hpp' => 0.0, 'laba_kotor' => 0.0, 'beban' => 0.0, 'pend_lain' => 0.0, 'beban_lain' => 0.0, 'laba_bersih' => 0.0];
        foreach ($matrix as $did => &$m) {
            $m['laba_kotor']  = round($m['pendapatan'] - $m['hpp'], 2);
            $m['laba_bersih'] = round($m['laba_kotor'] - $m['beban'] + $m['pend_lain'] - $m['beban_lain'], 2);
            foreach ($totals as $k => $v) {
                $m[$k]      = round($m[$k], 2);
                $totals[$k] = round($totals[$k] + $m[$k], 2);
            }
        }
        unset($m);

        return [
            'tgl_dari'   => $tglDari,
            'tgl_sampai' => $tglSampai,
            'columns'    => $cols,
            'matrix'     => $matrix,
            'totals'     => $totals,
        ];
    }

    /**
     * 2. Neraca Percobaan (Trial Balance: Saldo Awal, Mutasi, Saldo Akhir D/K)
     */
    public function getNeracaPercobaan($tglDari, $tglSampai, $includeZero = false)
    {
        $sql = "
            SELECT c.id, c.kode_akun, c.nama_akun, c.tipe_akun, c.saldo_normal,
                   COALESCE(SUM(CASE WHEN jh.tgl_jurnal < ? THEN jd.debit_idr ELSE 0 END), 0) AS open_dr,
                   COALESCE(SUM(CASE WHEN jh.tgl_jurnal < ? THEN jd.kredit_idr ELSE 0 END), 0) AS open_cr,
                   COALESCE(SUM(CASE WHEN jh.tgl_jurnal >= ? AND jh.tgl_jurnal <= ? THEN jd.debit_idr ELSE 0 END), 0) AS mut_dr,
                   COALESCE(SUM(CASE WHEN jh.tgl_jurnal >= ? AND jh.tgl_jurnal <= ? THEN jd.kredit_idr ELSE 0 END), 0) AS mut_cr
            FROM acc_coa c
            LEFT JOIN acc_jurnal_detail jd ON jd.id_coa = c.id
            LEFT JOIN acc_jurnal_header jh ON jh.id = jd.id_jurnal AND jh.status = 'POSTED'
            WHERE c.is_header = 0
            GROUP BY c.id, c.kode_akun, c.nama_akun, c.tipe_akun, c.saldo_normal
            ORDER BY c.kode_akun ASC
        ";
        $raw  = $this->db->query($sql, [$tglDari, $tglDari, $tglDari, $tglSampai, $tglDari, $tglSampai])->result();
        $rows = [];
        $tot  = ['awal_dr' => 0.0, 'awal_cr' => 0.0, 'mut_dr' => 0.0, 'mut_cr' => 0.0, 'akhir_dr' => 0.0, 'akhir_cr' => 0.0];

        foreach ($raw as $r) {
            $openNet = round((float) $r->open_dr - (float) $r->open_cr, 2);
            $awalDr  = $openNet > 0 ? $openNet : 0.0;
            $awalCr  = $openNet < 0 ? abs($openNet) : 0.0;
            $mutDr   = round((float) $r->mut_dr, 2);
            $mutCr   = round((float) $r->mut_cr, 2);
            $endNet  = round($openNet + $mutDr - $mutCr, 2);
            $akhirDr = $endNet > 0 ? $endNet : 0.0;
            $akhirCr = $endNet < 0 ? abs($endNet) : 0.0;

            if (!$includeZero && $awalDr == 0 && $awalCr == 0 && $mutDr == 0 && $mutCr == 0 && $akhirDr == 0 && $akhirCr == 0) {
                continue;
            }
            $rows[] = [
                'kode_akun' => $r->kode_akun,
                'nama_akun' => $r->nama_akun,
                'tipe_akun' => $r->tipe_akun,
                'awal_dr'   => $awalDr,
                'awal_cr'   => $awalCr,
                'mut_dr'    => $mutDr,
                'mut_cr'    => $mutCr,
                'akhir_dr'  => $akhirDr,
                'akhir_cr'  => $akhirCr,
            ];
            $tot['awal_dr']  = round($tot['awal_dr'] + $awalDr, 2);
            $tot['awal_cr']  = round($tot['awal_cr'] + $awalCr, 2);
            $tot['mut_dr']   = round($tot['mut_dr'] + $mutDr, 2);
            $tot['mut_cr']   = round($tot['mut_cr'] + $mutCr, 2);
            $tot['akhir_dr'] = round($tot['akhir_dr'] + $akhirDr, 2);
            $tot['akhir_cr'] = round($tot['akhir_cr'] + $akhirCr, 2);
        }

        return [
            'tgl_dari'   => $tglDari,
            'tgl_sampai' => $tglSampai,
            'rows'       => $rows,
            'totals'     => $tot,
        ];
    }

    /**
     * 3. Rincian Buku Besar (General Ledger Detail per COA)
     */
    public function getRincianBukuBesar($tglDari, $tglSampai, $idCoa = 0, $onlyKasBank = false)
    {
        $this->db->select('c.id, c.kode_akun, c.nama_akun, c.tipe_akun, c.saldo_normal')
            ->from('acc_coa c')
            ->where('c.is_header', 0);
        if ((int) $idCoa > 0) {
            $this->db->where('c.id', (int) $idCoa);
        }
        if ($onlyKasBank) {
            $this->db->where('c.tipe_akun', 'KAS_BANK');
        }
        $coas = $this->db->order_by('c.kode_akun', 'ASC')->get()->result();

        $accounts = [];
        foreach ($coas as $c) {
            $open = $this->db->select('COALESCE(SUM(jd.debit_idr - jd.kredit_idr), 0) AS bal', false)
                ->from('acc_jurnal_detail jd')
                ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal')
                ->where('jd.id_coa', (int) $c->id)
                ->where('jh.status', 'POSTED')
                ->where('jh.tgl_jurnal <', $tglDari)
                ->get()->row();
            $rawOpen   = round((float) ($open ? $open->bal : 0.0), 2);
            $saldoAwal = ($c->saldo_normal === 'K') ? -$rawOpen : $rawOpen;

            $muts = $this->db->select('jh.tgl_jurnal, jh.no_jurnal, jh.sumber_modul, jh.sumber_no, COALESCE(NULLIF(jd.keterangan, ""), jh.deskripsi) AS uraian, jd.debit_idr, jd.kredit_idr', false)
                ->from('acc_jurnal_detail jd')
                ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal')
                ->where('jd.id_coa', (int) $c->id)
                ->where('jh.status', 'POSTED')
                ->where('jh.tgl_jurnal >=', $tglDari)
                ->where('jh.tgl_jurnal <=', $tglSampai)
                ->order_by('jh.tgl_jurnal', 'ASC')
                ->order_by('jh.id', 'ASC')
                ->order_by('jd.line_no', 'ASC')
                ->get()->result();

            if (abs($saldoAwal) < 0.01 && empty($muts)) {
                continue;
            }

            $run   = $saldoAwal;
            $totDr = 0.0;
            $totCr = 0.0;
            $lines = [];
            foreach ($muts as $m) {
                $dr = round((float) $m->debit_idr, 2);
                $cr = round((float) $m->kredit_idr, 2);
                $totDr = round($totDr + $dr, 2);
                $totCr = round($totCr + $cr, 2);
                $run   = ($c->saldo_normal === 'K') ? round($run + $cr - $dr, 2) : round($run + $dr - $cr, 2);
                $lines[] = [
                    'tgl_jurnal' => $m->tgl_jurnal,
                    'no_sumber'  => $m->sumber_no ?: $m->no_jurnal,
                    'tipe'       => $m->sumber_modul,
                    'keterangan' => $m->uraian ?: '-',
                    'debit_idr'  => $dr,
                    'kredit_idr' => $cr,
                    'saldo_idr'  => $run,
                ];
            }

            $accounts[] = [
                'kode_akun'   => $c->kode_akun,
                'nama_akun'   => $c->nama_akun,
                'saldo_normal'=> $c->saldo_normal,
                'saldo_awal'  => $saldoAwal,
                'total_debit' => $totDr,
                'total_kredit'=> $totCr,
                'saldo_akhir' => $run,
                'lines'       => $lines,
            ];
        }

        return [
            'tgl_dari'   => $tglDari,
            'tgl_sampai' => $tglSampai,
            'accounts'   => $accounts,
        ];
    }

    /**
     * 4. Penjualan per Pelanggan / Barang / Sales (Accurate Style)
     */
    public function getPenjualanPerEntitas($tglDari, $tglSampai, $groupBy = 'CUSTOMER')
    {
        $g = strtoupper(trim((string) $groupBy));
        if ($g === 'PRODUK') {
            $rows = $this->getLabaKotorAnalisa($tglDari, $tglSampai, 'PRODUK');
            $tot  = ['qty' => 0.0, 'penjualan' => 0.0, 'hpp' => 0.0, 'laba_kotor' => 0.0];
            foreach ($rows as $r) {
                $tot['qty']        = round($tot['qty'] + $r['qty'], 2);
                $tot['penjualan']  = round($tot['penjualan'] + $r['penjualan'], 2);
                $tot['hpp']        = round($tot['hpp'] + $r['hpp'], 2);
                $tot['laba_kotor'] = round($tot['laba_kotor'] + $r['laba_kotor'], 2);
            }
            return ['tgl_dari' => $tglDari, 'tgl_sampai' => $tglSampai, 'group_by' => 'PRODUK', 'rows' => $rows, 'totals' => $tot];
        }

        $groupCol = ($g === 'SALES') ? 'i.id_marketing' : 'i.id_customer';
        $labelSql = ($g === 'SALES') ? "COALESCE(m.nama, 'Kantor Pusat')" : "COALESCE(c.nama_customer, 'Pelanggan Umum')";
        $sql = "
            SELECT {$labelSql} AS label,
                   COUNT(i.id_invoice) AS cnt_inv,
                   COALESCE(SUM(i.dpp_dec * COALESCE(NULLIF(i.kurs, 0), 1)), 0) AS dpp_idr,
                   COALESCE(SUM(i.ppn_dec * COALESCE(NULLIF(i.kurs, 0), 1)), 0) AS ppn_idr,
                   COALESCE(SUM(i.grand_total_dec * COALESCE(NULLIF(i.kurs, 0), 1)), 0) AS total_idr,
                   COALESCE(SUM(i.total_terbayar_dec * COALESCE(NULLIF(i.kurs, 0), 1)), 0) AS bayar_idr,
                   COALESCE(SUM(i.sisa_piutang_dec * COALESCE(NULLIF(i.kurs, 0), 1)), 0) AS sisa_idr
            FROM invoice i
            LEFT JOIN customer c ON c.id_customer = i.id_customer
            LEFT JOIN pengguna m ON m.pengguna_id = i.id_marketing
            WHERE i.status = 1 AND i.status_posting = 'POSTED'
              AND i.tgl_invoice >= ? AND i.tgl_invoice <= ?
            GROUP BY {$groupCol}, {$labelSql}
            ORDER BY total_idr DESC
        ";
        $raw  = $this->db->query($sql, [$tglDari, $tglSampai])->result_array();
        $tot  = ['cnt_inv' => 0, 'dpp_idr' => 0.0, 'ppn_idr' => 0.0, 'total_idr' => 0.0, 'bayar_idr' => 0.0, 'sisa_idr' => 0.0];
        foreach ($raw as &$r) {
            $r['cnt_inv']   = (int) $r['cnt_inv'];
            $r['dpp_idr']   = round((float) $r['dpp_idr'], 2);
            $r['ppn_idr']   = round((float) $r['ppn_idr'], 2);
            $r['total_idr'] = round((float) $r['total_idr'], 2);
            $r['bayar_idr'] = round((float) $r['bayar_idr'], 2);
            $r['sisa_idr']  = round((float) $r['sisa_idr'], 2);
            $tot['cnt_inv']   += $r['cnt_inv'];
            $tot['dpp_idr']    = round($tot['dpp_idr'] + $r['dpp_idr'], 2);
            $tot['ppn_idr']    = round($tot['ppn_idr'] + $r['ppn_idr'], 2);
            $tot['total_idr']  = round($tot['total_idr'] + $r['total_idr'], 2);
            $tot['bayar_idr']  = round($tot['bayar_idr'] + $r['bayar_idr'], 2);
            $tot['sisa_idr']   = round($tot['sisa_idr'] + $r['sisa_idr'], 2);
        }
        unset($r);

        return ['tgl_dari' => $tglDari, 'tgl_sampai' => $tglSampai, 'group_by' => $g, 'rows' => $raw, 'totals' => $tot];
    }
}
