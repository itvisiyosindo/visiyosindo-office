<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Accounting_engine
 * Core Double-Entry Ledger Engine for OFFICE SYSTEM VYM:
 * - Strict Debit == Credit validation (tolerates <= 0.01 rounding)
 * - Multi-currency orig * kurs -> IDR calculation
 * - Atomic sequential document numbering (acc_nomor_urut)
 * - Accounting period lock enforcement (OPEN / CLOSED / LOCKED)
 * - Safe journal posting & reversal-based voiding
 */
class Accounting_engine
{
    /** @var CI_Controller */
    private $CI;

    /** @var object|null */
    private $settingCache = null;

    public function __construct()
    {
        if (function_exists('get_instance')) {
            $this->CI = &get_instance();
            if ($this->CI && isset($this->CI->load)) {
                $this->CI->load->model('Md_acc_core', 'md_acc_core');
            }
        }
    }

    public function getSetting($refresh = false)
    {
        if ($this->settingCache === null || $refresh) {
            $this->settingCache = $this->CI->md_acc_core->getPengaturan();
        }
        return $this->settingCache;
    }

    public function getDefaultCoaId($fieldKey)
    {
        $setting = $this->getSetting();
        if ($setting && isset($setting->{$fieldKey}) && (int) $setting->{$fieldKey} > 0) {
            return (int) $setting->{$fieldKey};
        }
        return null;
    }

    public function getKurs($currencyCode, $tgl = null, $jenis = 'TRANSAKSI')
    {
        $code = strtoupper(trim((string) $currencyCode));
        if ($code === '' || $code === 'IDR') {
            return 1.0;
        }
        return $this->CI->md_acc_core->getLatestKurs($code, $tgl, $jenis);
    }

    /**
     * Atomic document number generator: PREFIX/YYYY/MM/0001
     */
    public function generateNoDokumen($kodeDokumen, $prefix, $tgl = null)
    {
        $ts     = $tgl ? strtotime($tgl) : time();
        $tahun  = (int) date('Y', $ts);
        $bulan  = (int) date('n', $ts);
        $db     = $this->CI->db;
        $kode   = strtoupper(trim((string) $kodeDokumen));
        $prefix = rtrim(trim((string) $prefix), '/');

        $row = $db->query(
            "SELECT id, last_number FROM acc_nomor_urut WHERE kode_dokumen = ? AND tahun = ? AND bulan = ? FOR UPDATE",
            [$kode, $tahun, $bulan]
        )->row();

        if ($row) {
            $next = (int) $row->last_number + 1;
            $db->where('id', (int) $row->id)->update('acc_nomor_urut', ['last_number' => $next]);
        } else {
            $next = 1;
            $db->insert('acc_nomor_urut', [
                'kode_dokumen' => $kode,
                'tahun'        => $tahun,
                'bulan'        => $bulan,
                'last_number'  => $next,
            ]);
        }

        return sprintf('%s/%04d/%02d/%04d', $prefix, $tahun, $bulan, $next);
    }

    /**
     * Ensure accounting period for the transaction date is OPEN.
     */
    public function assertPeriodOpen($tgl)
    {
        $periode = $this->CI->md_acc_core->getPeriodeByDate($tgl);
        if (!$periode) {
            return ['ok' => false, 'error' => 'Periode akuntansi untuk tanggal ' . $tgl . ' tidak ditemukan.'];
        }
        if ($periode->status !== 'OPEN') {
            return [
                'ok'      => false,
                'error'   => 'Periode ' . $periode->nama_periode . ' berstatus ' . $periode->status . '. Transaksi/jurnal tidak dapat diposting pada periode tertutup.',
                'periode' => $periode,
            ];
        }
        return ['ok' => true, 'periode' => $periode];
    }

    /**
     * Pure validation for journal lines.
     * Optional $coaMap ([id_coa => object{id, kode_akun, nama_akun, is_active, is_header}]) allows unit-testing without DB.
     */
    public function validateLines(array $lines, array $coaMap = null)
    {
        if (count($lines) < 2) {
            return ['ok' => false, 'error' => 'Jurnal minimal harus memiliki 2 baris (Debit & Kredit).'];
        }

        $normalized  = [];
        $totalDebit  = 0.0;
        $totalKredit = 0.0;

        foreach ($lines as $idx => $line) {
            $lineNo = $idx + 1;
            $idCoa  = isset($line['id_coa']) ? (int) $line['id_coa'] : 0;
            if ($idCoa <= 0) {
                return ['ok' => false, 'error' => "Baris {$lineNo}: Akun Perkiraan (COA) belum dipilih."];
            }

            if ($coaMap !== null) {
                $coa = isset($coaMap[$idCoa]) ? $coaMap[$idCoa] : null;
            } else {
                $coa = $this->CI->md_acc_core->getCoaById($idCoa);
            }

            if (!$coa) {
                return ['ok' => false, 'error' => "Baris {$lineNo}: Akun COA #{$idCoa} tidak ditemukan."];
            }
            if ((int) $coa->is_active !== 1) {
                return ['ok' => false, 'error' => "Baris {$lineNo}: Akun {$coa->kode_akun} ({$coa->nama_akun}) nonaktif."];
            }
            if ((int) $coa->is_header === 1) {
                return ['ok' => false, 'error' => "Baris {$lineNo}: Akun {$coa->kode_akun} ({$coa->nama_akun}) adalah akun Header/Grup dan tidak boleh diposting langsung."];
            }

            $curr = strtoupper(trim((string) ($line['currency_code'] ?? 'IDR'))) ?: 'IDR';
            $kurs = isset($line['kurs']) ? (float) $line['kurs'] : ($curr === 'IDR' ? 1.0 : 1.0);
            if ($kurs <= 0) {
                return ['ok' => false, 'error' => "Baris {$lineNo}: Kurs mata uang harus lebih besar dari 0."];
            }

            $debitOrig  = isset($line['debit_orig']) ? (float) $line['debit_orig'] : null;
            $kreditOrig = isset($line['kredit_orig']) ? (float) $line['kredit_orig'] : null;
            $debitIdr   = isset($line['debit_idr']) ? (float) $line['debit_idr'] : null;
            $kreditIdr  = isset($line['kredit_idr']) ? (float) $line['kredit_idr'] : null;

            if ($curr !== 'IDR') {
                if ($debitOrig !== null && $debitIdr === null) {
                    $debitIdr = round($debitOrig * $kurs, 2);
                }
                if ($kreditOrig !== null && $kreditIdr === null) {
                    $kreditIdr = round($kreditOrig * $kurs, 2);
                }
            }

            $debitIdr   = round((float) ($debitIdr ?? 0.0), 2);
            $kreditIdr  = round((float) ($kreditIdr ?? 0.0), 2);
            $debitOrig  = round((float) ($debitOrig ?? ($curr === 'IDR' ? $debitIdr : $debitIdr / $kurs)), 2);
            $kreditOrig = round((float) ($kreditOrig ?? ($curr === 'IDR' ? $kreditIdr : $kreditIdr / $kurs)), 2);

            if ($debitIdr < 0 || $kreditIdr < 0 || $debitOrig < 0 || $kreditOrig < 0) {
                return ['ok' => false, 'error' => "Baris {$lineNo}: Nilai Debit/Kredit tidak boleh negatif."];
            }
            if ($debitIdr > 0 && $kreditIdr > 0) {
                return ['ok' => false, 'error' => "Baris {$lineNo}: Satu baris jurnal tidak boleh mengisi Debit dan Kredit sekaligus."];
            }
            if ($debitIdr <= 0 && $kreditIdr <= 0) {
                continue;
            }

            $totalDebit  = round($totalDebit + $debitIdr, 2);
            $totalKredit = round($totalKredit + $kreditIdr, 2);

            $normalized[] = [
                'line_no'       => count($normalized) + 1,
                'id_coa'        => $idCoa,
                'keterangan'    => isset($line['keterangan']) ? trim((string) $line['keterangan']) : null,
                'debit_idr'     => $debitIdr,
                'kredit_idr'    => $kreditIdr,
                'currency_code' => $curr,
                'kurs'          => $kurs,
                'debit_orig'    => $debitOrig,
                'kredit_orig'   => $kreditOrig,
                'tipe_kontak'   => $line['tipe_kontak'] ?? null,
                'id_kontak'     => isset($line['id_kontak']) ? (int) $line['id_kontak'] : null,
                'id_gudang'     => isset($line['id_gudang']) ? (int) $line['id_gudang'] : null,
                'id_divisi'     => isset($line['id_divisi']) && (int) $line['id_divisi'] > 0 ? (int) $line['id_divisi'] : null,
                'id_departemen' => isset($line['id_departemen']) && (int) $line['id_departemen'] > 0 ? (int) $line['id_departemen'] : null,
                'id_proyek'     => isset($line['id_proyek']) && (int) $line['id_proyek'] > 0 ? (int) $line['id_proyek'] : null,
            ];
        }

        if (count($normalized) < 2) {
            return ['ok' => false, 'error' => 'Minimal 2 baris jurnal bernilai lebih dari 0 (Debit dan Kredit).'];
        }

        if ($totalDebit <= 0 || $totalKredit <= 0) {
            return ['ok' => false, 'error' => 'Total Debit dan Kredit jurnal harus lebih besar dari 0.'];
        }

        if (abs($totalDebit - $totalKredit) > 0.01) {
            return [
                'ok'           => false,
                'error'        => 'Jurnal tidak balance! Total Debit Rp ' . number_format($totalDebit, 2, ',', '.') . ' != Total Kredit Rp ' . number_format($totalKredit, 2, ',', '.'),
                'total_debit'  => $totalDebit,
                'total_kredit' => $totalKredit,
            ];
        }

        return [
            'ok'           => true,
            'error'        => '',
            'total_debit'  => $totalDebit,
            'total_kredit' => $totalKredit,
            'normalized'   => $normalized,
        ];
    }

    /**
     * Post a double-entry journal inside an atomic DB transaction.
     */
    public function postJournal(array $header, array $lines, $useTransaction = true)
    {
        $tgl = !empty($header['tgl_jurnal']) ? date('Y-m-d', strtotime($header['tgl_jurnal'])) : date('Y-m-d');
        $periodCheck = $this->assertPeriodOpen($tgl);
        if (!$periodCheck['ok']) {
            return $periodCheck;
        }

        $validation = $this->validateLines($lines);
        if (!$validation['ok']) {
            return $validation;
        }

        $db      = $this->CI->db;
        $setting = $this->getSetting();
        $userId  = !empty($header['created_by']) ? (int) $header['created_by'] : (function_exists('sessPenggunaId') ? (int) sessPenggunaId() : null);
        $now     = date('Y-m-d H:i:s');
        $status  = isset($header['status']) && in_array($header['status'], ['DRAFT', 'POSTED'], true) ? $header['status'] : 'POSTED';
        $sumberMod = strtoupper(trim((string) ($header['sumber_modul'] ?? 'MANUAL')));

        // Global Petty Cash Imprest overdraft guard across ALL modules posting a cash-out to a petty cash COA
        if ($status === 'POSTED'
            && empty($header['reversal_of_id'])
            && !in_array($sumberMod, ['REVERSAL', 'SALDO_AWAL', 'REVALUASI_KURS', 'REVALUASI_KURS_REV'], true)
            && $db->table_exists('acc_rekening_bank')
            && $db->field_exists('is_petty_cash', 'acc_rekening_bank')
        ) {
            $creditByCoa = [];
            foreach ($validation['normalized'] as $nl) {
                $cr = (float) ($nl['kredit_idr'] ?? 0);
                $dr = (float) ($nl['debit_idr'] ?? 0);
                $cid = (int) ($nl['id_coa'] ?? 0);
                if ($cid > 0 && $cr > 0.009) {
                    $creditByCoa[$cid] = round(($creditByCoa[$cid] ?? 0.0) + $cr - $dr, 2);
                }
            }
            if (!empty($creditByCoa)) {
                $pcReks = $db->where_in('id_coa', array_keys($creditByCoa))
                    ->where('is_petty_cash', 1)
                    ->where('is_active', 1)
                    ->get('acc_rekening_bank')->result();
                foreach ($pcReks as $pc) {
                    $netOut = (float) ($creditByCoa[(int) $pc->id_coa] ?? 0.0);
                    if ($netOut <= 0.009) {
                        continue;
                    }
                    $balRow = $db->select('COALESCE(SUM(jd.debit_idr - jd.kredit_idr), 0) AS bal', false)
                        ->from('acc_jurnal_detail jd')
                        ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
                        ->where('jd.id_coa', (int) $pc->id_coa)
                        ->where('jh.status', 'POSTED')
                        ->where('jh.tgl_jurnal <=', $tgl)
                        ->get()->row();
                    $saldoPc = $balRow ? round((float) $balRow->bal, 2) : 0.0;
                    if (($saldoPc - $netOut) < -0.01) {
                        return [
                            'ok'    => false,
                            'error' => 'Saldo Kas Kecil (' . $pc->nama_rekening . ') tidak mencukupi per ' . $tgl
                                . ' (Sisa Rp ' . number_format($saldoPc, 0, ',', '.')
                                . ', Pengeluaran Rp ' . number_format($netOut, 0, ',', '.')
                                . '). Lakukan pengisian kembali (replenishment) terlebih dahulu.',
                        ];
                    }
                }
            }
        }

        if ($useTransaction) {
            $db->trans_begin();
        }

        $prefix   = !empty($setting->prefix_jurnal) ? $setting->prefix_jurnal : 'JV';
        $noJurnal = !empty($header['no_jurnal'])
            ? trim((string) $header['no_jurnal'])
            : $this->generateNoDokumen('JURNAL', $prefix, $tgl);

        $curr         = strtoupper(trim((string) ($header['currency_code'] ?? 'IDR'))) ?: 'IDR';
        $kurs         = isset($header['kurs']) ? (float) $header['kurs'] : $this->getKurs($curr, $tgl);
        $headerDivisi     = !empty($header['id_divisi']) ? (int) $header['id_divisi'] : null;
        $headerDepartemen = !empty($header['id_departemen']) ? (int) $header['id_departemen'] : null;
        $headerProyek     = !empty($header['id_proyek']) ? (int) $header['id_proyek'] : null;

        $headerInsert = [
            'no_jurnal'        => $noJurnal,
            'tgl_jurnal'       => $tgl,
            'tahun'            => (int) date('Y', strtotime($tgl)),
            'bulan'            => (int) date('n', strtotime($tgl)),
            'sumber_modul'     => strtoupper(trim((string) ($header['sumber_modul'] ?? 'MANUAL'))),
            'sumber_id'        => isset($header['sumber_id']) ? (int) $header['sumber_id'] : null,
            'sumber_no'        => $header['sumber_no'] ?? null,
            'deskripsi'        => $header['deskripsi'] ?? null,
            'currency_code'    => $curr,
            'kurs'             => $kurs,
            'total_debit_idr'  => $validation['total_debit'],
            'total_kredit_idr' => $validation['total_kredit'],
            'status'           => $status,
            'is_auto'          => !empty($header['is_auto']) ? 1 : 0,
            'reversal_of_id'   => isset($header['reversal_of_id']) ? (int) $header['reversal_of_id'] : null,
            'created_by'       => $userId,
            'posted_by'        => $status === 'POSTED' ? $userId : null,
            'posted_at'        => $status === 'POSTED' ? $now : null,
            'created_at'       => $now,
            'updated_at'       => $now,
        ];
        if ($headerDivisi !== null && $db->field_exists('id_divisi', 'acc_jurnal_header')) {
            $headerInsert['id_divisi'] = $headerDivisi;
        }
        if ($headerDepartemen !== null && $db->field_exists('id_departemen', 'acc_jurnal_header')) {
            $headerInsert['id_departemen'] = $headerDepartemen;
        }
        if ($headerProyek !== null && $db->field_exists('id_proyek', 'acc_jurnal_header')) {
            $headerInsert['id_proyek'] = $headerProyek;
        }

        $db->insert('acc_jurnal_header', $headerInsert);
        $idJurnal = (int) $db->insert_id();

        $hasDetDept = $db->field_exists('id_departemen', 'acc_jurnal_detail');
        $hasDetProy = $db->field_exists('id_proyek', 'acc_jurnal_detail');
        $detailRows = [];
        foreach ($validation['normalized'] as $nl) {
            $nl['id_jurnal'] = $idJurnal;
            if (empty($nl['id_divisi']) && $headerDivisi !== null) {
                $nl['id_divisi'] = $headerDivisi;
            }
            if ($hasDetDept) {
                if (empty($nl['id_departemen']) && $headerDepartemen !== null) {
                    $nl['id_departemen'] = $headerDepartemen;
                }
            } else {
                unset($nl['id_departemen']);
            }
            if ($hasDetProy) {
                if (empty($nl['id_proyek']) && $headerProyek !== null) {
                    $nl['id_proyek'] = $headerProyek;
                }
            } else {
                unset($nl['id_proyek']);
            }
            $detailRows[] = $nl;
        }
        $db->insert_batch('acc_jurnal_detail', $detailRows);

        if ($useTransaction) {
            if ($db->trans_status() === false) {
                $db->trans_rollback();
                return ['ok' => false, 'error' => 'Gagal menyimpan jurnal ke database.'];
            }
            $db->trans_commit();
        }

        if (function_exists('addlog')) {
            @addlog('Jurnal Akuntansi', 'Posting jurnal ' . $noJurnal . ' (' . $headerInsert['sumber_modul'] . ') Rp ' . number_format($validation['total_debit'], 0, ',', '.'));
        }

        return [
            'ok'        => true,
            'id_jurnal' => $idJurnal,
            'no_jurnal' => $noJurnal,
            'total'     => $validation['total_debit'],
        ];
    }

    /**
     * Void an existing posted journal by creating an exact reversal entry.
     * PSAK / Accurate Online Audit-Trail Standard:
     * - The original journal stays status='POSTED' (marked with reversed_by_id & void metadata)
     * - An exact mirror reversal journal is created with status='POSTED' and reversal_of_id
     * - Both entries remain in the GL audit trail and cancel out to net Rp 0.00 across all reports.
     */
    public function voidJournal($idJurnal, $reason = 'Void transaksi', $tglReversal = null, $useTransaction = true, $allowAuto = true)
    {
        $db = $this->CI->db;
        if ($useTransaction) {
            $db->trans_begin();
        }

        // Lock header inside transaction so concurrent void clicks cannot double-reverse
        $header = $db->query("SELECT * FROM acc_jurnal_header WHERE id = ? FOR UPDATE", [(int) $idJurnal])->row();
        if (!$header) {
            if ($useTransaction) {
                $db->trans_rollback();
            }
            return ['ok' => false, 'error' => 'Jurnal tidak ditemukan.'];
        }
        if ($header->status === 'VOID' || !empty($header->reversed_by_id)) {
            if ($useTransaction) {
                $db->trans_rollback();
            }
            return ['ok' => false, 'error' => 'Jurnal ' . $header->no_jurnal . ' sudah dibatalkan (VOID / Reversed).'];
        }
        if ($header->status !== 'POSTED') {
            if ($useTransaction) {
                $db->trans_rollback();
            }
            return ['ok' => false, 'error' => 'Hanya jurnal berstatus POSTED yang dapat dibuatkan jurnal balik.'];
        }
        if (!empty($header->reversal_of_id) || strtoupper((string) $header->sumber_modul) === 'REVERSAL') {
            if ($useTransaction) {
                $db->trans_rollback();
            }
            return ['ok' => false, 'error' => 'Jurnal balik (REVERSAL) tidak dapat di-VOID kembali.'];
        }
        if ($this->isJournalReconciled((int) $idJurnal)) {
            if ($useTransaction) {
                $db->trans_rollback();
            }
            return ['ok' => false, 'error' => 'Jurnal ' . $header->no_jurnal . ' sudah terekonsiliasi di Rekonsiliasi Bank dan tidak boleh di-VOID/revisi.'];
        }
        if (!$allowAuto && (int) $header->is_auto === 1 && !in_array(strtoupper((string) $header->sumber_modul), ['MANUAL', 'JURNAL_UMUM'], true)) {
            if ($useTransaction) {
                $db->trans_rollback();
            }
            return ['ok' => false, 'error' => 'Jurnal otomatis dari modul ' . $header->sumber_modul . ' tidak boleh di-VOID langsung dari Jurnal Umum. Lakukan VOID melalui modul asalnya agar subledger dan Buku Besar tetap sinkron.'];
        }

        $tglRev      = $tglReversal ? date('Y-m-d', strtotime($tglReversal)) : $header->tgl_jurnal;
        $periodCheck = $this->assertPeriodOpen($tglRev);
        if (!$periodCheck['ok']) {
            if ($useTransaction) {
                $db->trans_rollback();
            }
            return $periodCheck;
        }

        $details = $db->where('id_jurnal', (int) $idJurnal)->order_by('line_no', 'ASC')->get('acc_jurnal_detail')->result();
        if (empty($details)) {
            if ($useTransaction) {
                $db->trans_rollback();
            }
            return ['ok' => false, 'error' => 'Detail jurnal kosong.'];
        }

        $revLines = [];
        foreach ($details as $d) {
            $revLine = [
                'id_coa'        => (int) $d->id_coa,
                'keterangan'    => '[REVERSAL] ' . ($d->keterangan ?: $header->no_jurnal),
                'debit_idr'     => (float) $d->kredit_idr,
                'kredit_idr'    => (float) $d->debit_idr,
                'currency_code' => $d->currency_code,
                'kurs'          => (float) $d->kurs,
                'debit_orig'    => (float) $d->kredit_orig,
                'kredit_orig'   => (float) $d->debit_orig,
                'tipe_kontak'   => $d->tipe_kontak,
                'id_kontak'     => $d->id_kontak,
                'id_gudang'     => $d->id_gudang,
                'id_divisi'     => $d->id_divisi,
            ];
            if (isset($d->id_departemen)) {
                $revLine['id_departemen'] = $d->id_departemen;
            }
            if (isset($d->id_proyek)) {
                $revLine['id_proyek'] = $d->id_proyek;
            }
            $revLines[] = $revLine;
        }

        $revHeader = [
            'tgl_jurnal'     => $tglRev,
            'sumber_modul'   => 'REVERSAL',
            'sumber_id'      => (int) $header->id,
            'sumber_no'      => $header->no_jurnal,
            'deskripsi'      => 'Jurnal Balik atas ' . $header->no_jurnal . ' — Alasan: ' . $reason,
            'currency_code'  => $header->currency_code,
            'kurs'           => (float) $header->kurs,
            'is_auto'        => 1,
            'reversal_of_id' => (int) $header->id,
        ];
        if (!empty($header->id_divisi)) {
            $revHeader['id_divisi'] = (int) $header->id_divisi;
        }
        if (!empty($header->id_departemen)) {
            $revHeader['id_departemen'] = (int) $header->id_departemen;
        }
        if (!empty($header->id_proyek)) {
            $revHeader['id_proyek'] = (int) $header->id_proyek;
        }

        $revRes = $this->postJournal($revHeader, $revLines, false);

        if (!$revRes['ok']) {
            if ($useTransaction) {
                $db->trans_rollback();
            }
            return $revRes;
        }

        // Keep original journal status='POSTED' so original (+X) + reversal (-X) = 0 in all GL queries.
        $userId = function_exists('sessPenggunaId') ? (int) sessPenggunaId() : null;
        $db->where('id', (int) $header->id)->update('acc_jurnal_header', [
            'reversed_by_id' => (int) $revRes['id_jurnal'],
            'void_by'        => $userId,
            'void_at'        => date('Y-m-d H:i:s'),
            'void_reason'    => $reason,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        if ($useTransaction) {
            if ($db->trans_status() === false) {
                $db->trans_rollback();
                return ['ok' => false, 'error' => 'Gagal membatalkan jurnal.'];
            }
            $db->trans_commit();
        }

        return [
            'ok'               => true,
            'voided_id'        => (int) $header->id,
            'reversal_id'      => (int) $revRes['id_jurnal'],
            'reversal_no'      => $revRes['no_jurnal'],
        ];
    }

    public function getJournalWithDetails($idJurnal)
    {
        $db     = $this->CI->db;
        $header = $db->select('h.*, pg.nama AS created_by_name')
            ->from('acc_jurnal_header h')
            ->join('pengguna pg', 'pg.pengguna_id = h.created_by', 'left')
            ->where('h.id', (int) $idJurnal)
            ->get()
            ->row();
        if (!$header) {
            return null;
        }
        $lines = $db->select('d.*, c.kode_akun, c.nama_akun, c.tipe_akun')
            ->from('acc_jurnal_detail d')
            ->join('acc_coa c', 'c.id = d.id_coa', 'left')
            ->where('d.id_jurnal', (int) $idJurnal)
            ->order_by('d.line_no', 'ASC')
            ->get()
            ->result();
        $header->lines   = $lines;
        $header->details = $lines;
        return $header;
    }

    public function isJournalReconciled($idJurnal)
    {
        $idJ = (int) $idJurnal;
        if ($idJ <= 0) {
            return false;
        }
        $db = $this->CI->db;
        $q  = @$db->query("SHOW TABLES LIKE 'acc_rekonsiliasi_mutasi'");
        if ($q && $q->num_rows() > 0) {
            $cnt = (int) $db->select('rm.id')
                ->from('acc_rekonsiliasi_mutasi rm')
                ->join('acc_jurnal_detail jd', 'jd.id = rm.id_jurnal_detail', 'inner')
                ->where('jd.id_jurnal', $idJ)
                ->where('rm.status_cocok', 'MATCHED')
                ->count_all_results();
            if ($cnt > 0) {
                return true;
            }
        }
        $q2 = @$db->query("SHOW TABLES LIKE 'acc_rekonsiliasi_bank'");
        if ($q2 && $q2->num_rows() > 0) {
            $lockedPer = (int) $db->select('rb.id')
                ->from('acc_rekonsiliasi_bank rb')
                ->join('acc_jurnal_detail jd', 'jd.id_coa = rb.id_coa', 'inner')
                ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal AND jh.tahun = rb.tahun AND jh.bulan = rb.bulan', 'inner')
                ->where('jh.id', $idJ)
                ->where('rb.status', 'RECONCILED')
                ->count_all_results();
            if ($lockedPer > 0) {
                return true;
            }
        }
        return false;
    }

    public function getAccountBalance($idCoa, $startDate = null, $endDate = null)
    {
        $coa = $this->CI->md_acc_core->getCoaById($idCoa);
        if (!$coa) {
            return ['debit' => 0.0, 'kredit' => 0.0, 'saldo' => 0.0];
        }
        $db = $this->CI->db;
        $db->select('COALESCE(SUM(d.debit_idr), 0) AS total_debit, COALESCE(SUM(d.kredit_idr), 0) AS total_kredit')
            ->from('acc_jurnal_detail d')
            ->join('acc_jurnal_header h', 'h.id = d.id_jurnal')
            ->where('d.id_coa', (int) $idCoa)
            ->where('h.status', 'POSTED');
        if (!empty($startDate)) {
            $db->where('h.tgl_jurnal >=', $startDate);
        }
        if (!empty($endDate)) {
            $db->where('h.tgl_jurnal <=', $endDate);
        }
        $row    = $db->get()->row();
        $debit  = $row ? (float) $row->total_debit : 0.0;
        $kredit = $row ? (float) $row->total_kredit : 0.0;
        $saldo  = ($coa->saldo_normal === 'D') ? ($debit - $kredit) : ($kredit - $debit);

        return [
            'debit'  => round($debit, 2),
            'kredit' => round($kredit, 2),
            'saldo'  => round($saldo, 2),
        ];
    }
}
