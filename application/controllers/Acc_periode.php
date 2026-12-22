<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_periode
 * Manajemen Periode Akuntansi & Kunci Tutup Buku Bulanan (OPEN / CLOSED / LOCKED)
 */
class Acc_periode extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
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
        if (!empty($this->md_acc_core->lastSchemaError)) {
            show_error('Gagal inisialisasi database Accounting: ' . htmlspecialchars($this->md_acc_core->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $tahun = (int) ($this->input->get('tahun', true) ?: date('Y'));
        if ($tahun < 2020 || $tahun > 2050) {
            $tahun = (int) date('Y');
        }

        $page_data['switch']     = 'accounting';
        $page_data['page_name']  = 'acc_core/v_periode';
        $page_data['page_title'] = 'Periode Akuntansi & Tutup Buku';
        $page_data['page_desc']  = 'Kontrol Status Periode Bulanan (OPEN / CLOSED / LOCKED) untuk Keamanan Audit';
        $page_data['tahun']      = $tahun;
        $page_data['years']      = $this->md_acc_core->getPeriodeYears();
        $page_data['periods']    = $this->md_acc_core->getPeriodeByTahun($tahun);

        $this->load->view('index', $page_data);
    }

    public function ajax_generate_year()
    {
        $this->_requireAjaxAccess();
        $tahun = (int) $this->input->post('tahun', true);
        if ($tahun < 2020 || $tahun > 2050) {
            ajaxReturnDie('error', 'Tahun harus antara 2020 sampai 2050.');
        }
        $cnt = $this->md_acc_core->generatePeriodeTahun($tahun);
        addlog('Periode Akuntansi', 'Generate periode akuntansi tahun ' . $tahun . ' (' . $cnt . ' bulan baru)');
        ajaxReturnDie('success', 'Periode tahun ' . $tahun . ' siap (' . $cnt . ' bulan ditambahkan).', ['tahun' => $tahun]);
    }

    public function ajax_update_status()
    {
        $this->_requireAjaxAccess();

        $id      = (int) $this->input->post('id', true);
        $status  = strtoupper(trim((string) $this->input->post('status', true)));
        $catatan = trim((string) $this->input->post('catatan', true));

        if (!in_array($status, ['OPEN', 'CLOSED', 'LOCKED'], true)) {
            ajaxReturnDie('error', 'Status periode tidak valid.');
        }

        $periode = $this->md_acc_core->getPeriodeById($id);
        if (!$periode) {
            ajaxReturnDie('error', 'Periode tidak ditemukan.');
        }

        if ($periode->status === 'LOCKED' && !isAdmin()) {
            ajaxReturnDie('error', 'Periode ' . $periode->nama_periode . ' sudah LOCKED permanen. Hanya Administrator yang dapat membuka kembali.');
        }

        $this->md_acc_core->updatePeriodeStatus($id, $status, (int) sessPenggunaId(), $catatan !== '' ? $catatan : null);
        addlog('Tutup Buku Periode', 'Mengubah status periode ' . $periode->nama_periode . ' menjadi ' . $status);
        ajaxReturnDie('success', 'Status periode ' . $periode->nama_periode . ' diubah menjadi ' . $status . '.', true);
    }

    /**
     * Proses Akhir Bulan (Accurate Online Style):
     * 1) Jalankan Penyusutan Aset Tetap Bulanan otomatis (jika ada aset yang belum disusutkan)
     * 2) Jalankan Revaluasi Kurs Valas Akhir Bulan otomatis (jika ada saldo valas & belum direvaluasi)
     * 3) Opsional: tutup status periode menjadi CLOSED
     */
    public function ajax_proses_akhir_bulan()
    {
        $this->_requireAjaxAccess();
        $id          = (int) $this->input->post('id', true);
        $closePeriod = $this->input->post('close_period', true) === '1';
        $runReval    = $this->input->post('run_reval', true) !== '0';
        $catatan     = trim((string) $this->input->post('catatan', true));

        $periode = $this->md_acc_core->getPeriodeById($id);
        if (!$periode) {
            ajaxReturnDie('error', 'Periode tidak ditemukan.');
        }
        if ($periode->status !== 'OPEN') {
            ajaxReturnDie('error', 'Proses Akhir Bulan hanya dapat dijalankan pada periode berstatus OPEN.');
        }

        $this->load->model('Md_acc_closing', 'md_acc_closing');
        $this->load->library('Accounting_engine', null, 'acc_engine');

        $depRes = $this->md_acc_closing->postMonthlyDepreciation((int) $periode->tahun, (int) $periode->bulan, (int) sessPenggunaId(), $this->acc_engine);
        $depMsg = '';
        if (!empty($depRes['ok'])) {
            $depAmt = (float) ($depRes['total'] ?? ($depRes['total_beban'] ?? 0));
            $depMsg = 'Penyusutan ' . (int) ($depRes['count'] ?? 0) . ' aset diposting (Rp ' . number_format($depAmt, 2, ',', '.') . ', Jurnal: ' . ($depRes['no_jurnal'] ?? '-') . ').';
        } else {
            // If no assets are due or already depreciated, treat cleanly as skipped rather than blocking period end
            $errStr = (string) ($depRes['error'] ?? '');
            if (stripos($errStr, 'tidak ada') !== false || stripos($errStr, 'sudah') !== false || stripos($errStr, '0') !== false) {
                $depMsg = 'Penyusutan aset: tidak ada beban baru untuk periode ini (sudah disusutkan / nihil).';
            } else {
                ajaxReturnDie('error', 'Gagal menjalankan penyusutan aset: ' . $errStr);
            }
        }

        // Step 2: Optional FX Revaluation (Accurate Online Period End)
        $fxRes = null;
        $fxMsg = '';
        if ($runReval) {
            $alreadyFx = $this->db->where('tahun', (int) $periode->tahun)
                ->where('bulan', (int) $periode->bulan)
                ->where('status', 'POSTED')
                ->count_all_results('acc_revaluasi_kurs');
            if ($alreadyFx > 0) {
                $fxMsg = ' Revaluasi kurs: sudah diposting sebelumnya.';
            } else {
                $fxRes = $this->md_acc_closing->postFxRevaluation((int) $periode->tahun, (int) $periode->bulan, [], true, (int) sessPenggunaId(), $this->acc_engine);
                if (!empty($fxRes['ok'])) {
                    $fxMsg = ' Revaluasi kurs diposting (Net Selisih: Rp ' . number_format((float) ($fxRes['net_selisih'] ?? 0), 2, ',', '.') . ', Jurnal: ' . ($fxRes['no_jurnal'] ?? '-') . ').';
                } else {
                    $fxErr = (string) ($fxRes['error'] ?? '');
                    if (stripos($fxErr, 'tidak ada') !== false) {
                        $fxMsg = ' Revaluasi kurs: tidak ada selisih kurs valas.';
                    } else {
                        // Do not silently close period when FX Revaluation errors out
                        ajaxReturnDie('error', 'Proses Akhir Bulan dihentikan: Revaluasi kurs gagal (' . $fxErr . '). Periode tetap OPEN.');
                    }
                }
            }
        }

        if ($closePeriod) {
            $note = $catatan !== '' ? $catatan : ('Proses Akhir Bulan: ' . $depMsg . $fxMsg);
            $this->md_acc_core->updatePeriodeStatus($id, 'CLOSED', (int) sessPenggunaId(), $note);
        }

        addlog('Proses Akhir Bulan', $periode->nama_periode . ' — ' . $depMsg . $fxMsg . ($closePeriod ? ' [CLOSED]' : ' [OPEN]'));
        ajaxReturnDie('success', 'Proses Akhir Bulan ' . $periode->nama_periode . ' selesai. ' . $depMsg . $fxMsg . ($closePeriod ? ' Periode kini berstatus CLOSED.' : ''), [
            'depreciation' => $depRes,
            'revaluation'  => $fxRes,
            'closed'       => $closePeriod,
        ]);
    }
}
