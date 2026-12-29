<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_jurnal
 * Jurnal Umum & Penyesuaian + Rincian Jurnal + Print Voucher + Void/Reversal
 */
class Acc_jurnal extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_ledger', 'md_acc_ledger');
        $this->load->library('Accounting_engine', null, 'acc_engine');
        $this->load->helper('terbilang');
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

        $page_data['switch']         = 'accounting';
        $page_data['page_name']      = 'acc_core/v_jurnal';
        $page_data['page_title']     = 'Jurnal Umum & Penyesuaian';
        $page_data['page_desc']      = 'Pencatatan Jurnal Double-Entry, Rincian Jurnal & Pembatalan (Void/Reversal)';
        $page_data['coa_options']    = $this->md_acc_core->getCoaPostingOptions();
        $page_data['divisi_list']    = $this->md_acc_core->getDivisiList(true);
        $page_data['currencies']     = $this->md_acc_core->getMataUangList(true);
        $page_data['sources']        = $this->md_acc_ledger->getJournalSources();
        $page_data['pengaturan']     = $this->md_acc_core->getPengaturan();
        $page_data['default_dari']   = date('Y-m-01');
        $page_data['default_sampai'] = date('Y-m-t');

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();

        $filters = [
            'tgl_dari'     => $this->input->get_post('tgl_dari', true),
            'tgl_sampai'   => $this->input->get_post('tgl_sampai', true),
            'status'       => $this->input->get_post('status', true),
            'sumber_modul' => $this->input->get_post('sumber_modul', true),
            'keyword'      => $this->input->get_post('keyword', true),
        ];

        $rows  = $this->md_acc_ledger->getJournalList($filters);
        $stats = $this->md_acc_ledger->getJournalStats($filters);

        ajaxReturnDie('success', 'OK', [
            'rows'  => $rows,
            'stats' => $stats,
        ]);
    }

    public function ajax_get($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_ledger->getJournalById((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Jurnal tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_get_kurs()
    {
        $this->_requireAjaxAccess();
        $code = strtoupper(trim((string) $this->input->get_post('currency_code', true))) ?: 'IDR';
        $tgl  = trim((string) $this->input->get_post('tgl', true)) ?: date('Y-m-d');
        $kurs = $this->acc_engine->getKurs($code, $tgl, 'TRANSAKSI');
        ajaxReturnDie('success', 'OK', ['currency_code' => $code, 'kurs' => $kurs]);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();

        $id       = (int) $this->input->post('id', true);
        $mode     = strtoupper(trim((string) $this->input->post('save_mode', true))); // DRAFT or POSTED
        $status   = ($mode === 'DRAFT') ? 'DRAFT' : 'POSTED';
        $tglRaw   = trim((string) $this->input->post('tgl_jurnal', true));
        $tgl      = $tglRaw ? date('Y-m-d', strtotime($tglRaw)) : date('Y-m-d');
        $noJurnal = trim((string) $this->input->post('no_jurnal', true));
        $sumberNo = trim((string) $this->input->post('sumber_no', true));
        $desk     = trim((string) $this->input->post('deskripsi', true));
        $curr     = strtoupper(trim((string) $this->input->post('currency_code', true))) ?: 'IDR';
        $idDivisi = (int) $this->input->post('id_divisi', true);
        $kurs     = (float) str_replace(',', '', (string) $this->input->post('kurs', true));
        if ($curr === 'IDR' || $kurs <= 0) {
            $kurs = ($curr === 'IDR') ? 1.0 : $this->acc_engine->getKurs($curr, $tgl);
        }

        $coaIds   = (array) $this->input->post('line_id_coa');
        $kets     = (array) $this->input->post('line_keterangan');
        $debits   = (array) $this->input->post('line_debit');
        $credits  = (array) $this->input->post('line_kredit');

        $lines = [];
        foreach ($coaIds as $idx => $cid) {
            $idCoa = (int) $cid;
            $dVal  = (float) str_replace(',', '', (string) ($debits[$idx] ?? 0));
            $kVal  = (float) str_replace(',', '', (string) ($credits[$idx] ?? 0));
            if ($idCoa <= 0 && $dVal == 0.0 && $kVal == 0.0) {
                continue;
            }
            $rowLine = [
                'id_coa'        => $idCoa,
                'keterangan'    => trim((string) ($kets[$idx] ?? '')),
                'currency_code' => $curr,
                'kurs'          => $kurs,
            ];
            if ($curr === 'IDR') {
                $rowLine['debit_idr']   = $dVal;
                $rowLine['kredit_idr']  = $kVal;
                $rowLine['debit_orig']  = $dVal;
                $rowLine['kredit_orig'] = $kVal;
            } else {
                $rowLine['debit_orig']  = $dVal;
                $rowLine['kredit_orig'] = $kVal;
                $rowLine['debit_idr']   = round($dVal * $kurs, 2);
                $rowLine['kredit_idr']  = round($kVal * $kurs, 2);
            }
            $lines[] = $rowLine;
        }

        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $idDepartemen = (int) $this->input->post('id_departemen', true);
        $idProyek     = (int) $this->input->post('id_proyek', true);
        $totEstIdr    = 0.0;
        foreach ($lines as $lnTmp) {
            $totEstIdr = round($totEstIdr + (float) ($lnTmp['debit_idr'] ?? 0), 2);
        }
        if ($status === 'POSTED') {
            $this->load->model('Md_acc_company', 'md_acc_company');
            $gate = $this->md_acc_company->checkApprovalGate('JURNAL', $totEstIdr, $id, (int) sessPenggunaId());
            if (!$gate['ok']) {
                ajaxReturnDie('error', $gate['error']);
            }
        }

        if ($id > 0) {
            $existingJrn = $this->md_acc_ledger->getJournalById($id);
            if (!$existingJrn) {
                ajaxReturnDie('error', 'Jurnal tidak ditemukan.');
            }
            if ($existingJrn->status === 'POSTED') {
                $res = $this->md_acc_ledger->revisePostedJournal($id, [
                    'tgl_jurnal'    => $tgl,
                    'no_jurnal'     => $noJurnal,
                    'sumber_no'     => $sumberNo !== '' ? $sumberNo : null,
                    'deskripsi'     => $desk !== '' ? $desk : null,
                    'currency_code' => $curr,
                    'kurs'          => $kurs,
                    'id_divisi'     => $idDivisi > 0 ? $idDivisi : null,
                    'id_departemen' => $idDepartemen > 0 ? $idDepartemen : null,
                    'id_proyek'     => $idProyek > 0 ? $idProyek : null,
                    'status'        => $status,
                ], $lines, (int) sessPenggunaId(), $this->acc_engine);
                if (!$res['ok']) {
                    ajaxReturnDie('error', $res['error']);
                }
                addlog('Revisi Jurnal', 'Merevisi jurnal ' . $existingJrn->no_jurnal . ' -> ' . $res['no_jurnal']);
                ajaxReturnDie('success', 'Jurnal ' . $existingJrn->no_jurnal . ' berhasil direvisi menjadi ' . $res['no_jurnal'] . ' (jurnal lama otomatis dibuatkan jurnal balik).', $res);
            }
            $periodCheck = $this->acc_engine->assertPeriodOpen($tgl);
            if (!$periodCheck['ok']) {
                ajaxReturnDie('error', $periodCheck['error']);
            }
            $val = $this->acc_engine->validateLines($lines);
            if (!$val['ok']) {
                ajaxReturnDie('error', $val['error']);
            }
            $res = $this->md_acc_ledger->updateDraftJournal($id, [
                'tgl_jurnal'    => $tgl,
                'no_jurnal'     => $noJurnal,
                'sumber_no'     => $sumberNo !== '' ? $sumberNo : null,
                'deskripsi'     => $desk !== '' ? $desk : null,
                'currency_code' => $curr,
                'kurs'          => $kurs,
                'status'        => $status,
                'posted_by'     => (int) sessPenggunaId(),
            ], $val['normalized'], $val['total_debit'], $val['total_kredit']);

            if (!$res['ok']) {
                ajaxReturnDie('error', $res['error']);
            }
            addlog('Edit Jurnal', 'Memperbarui jurnal ' . $res['no_jurnal'] . ' (' . $status . ')');
            ajaxReturnDie('success', 'Jurnal ' . $res['no_jurnal'] . ' berhasil disimpan (' . $status . ').', $res);
        }

        if ($noJurnal === '' && $status === 'DRAFT') {
            $noJurnal = 'DRAFT-' . date('YmdHis') . '-' . rand(100, 999);
        }

        $res = $this->acc_engine->postJournal([
            'no_jurnal'     => $noJurnal,
            'tgl_jurnal'    => $tgl,
            'sumber_modul'  => 'MANUAL',
            'sumber_no'     => $sumberNo !== '' ? $sumberNo : null,
            'deskripsi'     => $desk !== '' ? $desk : null,
            'currency_code' => $curr,
            'kurs'          => $kurs,
            'id_divisi'     => $idDivisi > 0 ? $idDivisi : null,
            'id_departemen' => $idDepartemen > 0 ? $idDepartemen : null,
            'id_proyek'     => $idProyek > 0 ? $idProyek : null,
            'status'        => $status,
            'is_auto'       => 0,
            'created_by'    => (int) sessPenggunaId(),
        ], $lines, true);

        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }

        ajaxReturnDie('success', 'Jurnal ' . $res['no_jurnal'] . ' berhasil ' . ($status === 'DRAFT' ? 'disimpan sebagai DRAFT.' : 'diposting ke Buku Besar.'), $res);
    }

    public function ajax_post_draft($id = 0)
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $draft = $this->md_acc_ledger->getJournalById((int) $id);
        if ($draft) {
            $this->load->model('Md_acc_company', 'md_acc_company');
            $gate = $this->md_acc_company->checkApprovalGate('JURNAL', (float) ($draft->total_debit_idr ?? 0), (int) $id, (int) sessPenggunaId());
            if (!$gate['ok']) {
                ajaxReturnDie('error', $gate['error']);
            }
        }
        $res = $this->md_acc_ledger->postDraftJournal((int) $id, $this->acc_engine, (int) sessPenggunaId());
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Posting Jurnal', 'Memposting draft jurnal menjadi ' . $res['no_jurnal']);
        ajaxReturnDie('success', 'Jurnal ' . $res['no_jurnal'] . ' berhasil diposting.', $res);
    }

    public function ajax_void($id = 0)
    {
        $this->_requireAjaxAccess();
        $reason      = trim((string) $this->input->post('reason', true)) ?: 'Dibatalkan oleh user Accounting';
        $tglReversal = trim((string) $this->input->post('tgl_reversal', true)) ?: null;

        $res = $this->acc_engine->voidJournal((int) $id, $reason, $tglReversal, true, false);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Void Jurnal', 'Void jurnal #' . $id . ' dengan jurnal balik ' . $res['reversal_no'] . ' (' . $reason . ')');
        ajaxReturnDie('success', 'Jurnal berhasil di-VOID. Jurnal balik otomatis dibuat: ' . $res['reversal_no'], $res);
    }

    public function ajax_delete_draft($id = 0)
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_ledger->deleteDraftJournal((int) $id);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Hapus Draft Jurnal', 'Menghapus draft jurnal ' . $res['no_jurnal']);
        ajaxReturnDie('success', 'Draft jurnal dihapus.', true);
    }

    public function print_voucher($id = 0)
    {
        $this->_requirePageAccess();
        $journal = $this->md_acc_ledger->getJournalById((int) $id);
        if (!$journal) {
            show_404();
            return;
        }
        $data['journal']    = $journal;
        $data['pengaturan'] = $this->md_acc_core->getPengaturan();
        $this->load->view('pages/acc_core/v_print_jurnal', $data);
    }
}
