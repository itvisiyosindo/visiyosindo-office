<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_mata_uang
 * Master Mata Uang (Multi-Currency) & Riwayat Kurs Transaksi / Pajak KMK / Tutup Buku
 */
class Acc_mata_uang extends CI_Controller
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

        $page_data['switch']     = 'accounting';
        $page_data['page_name']  = 'acc_core/v_mata_uang';
        $page_data['page_title'] = 'Mata Uang & Kurs Valas';
        $page_data['page_desc']  = 'Pengaturan Multi-Currency Impor (USD, EUR, CNY, SGD, JPY) & Riwayat Kurs BI/KMK';
        $page_data['currencies'] = $this->md_acc_core->getMataUangList(false);
        $page_data['kurs_list']  = $this->md_acc_core->getKursList([]);

        $this->load->view('index', $page_data);
    }

    public function ajax_save_currency()
    {
        $this->_requireAjaxAccess();

        $id     = (int) $this->input->post('id', true);
        $kode   = strtoupper(trim((string) $this->input->post('kode', true)));
        $nama   = trim((string) $this->input->post('nama', true));
        $simbol = trim((string) $this->input->post('simbol', true));
        $kurs   = (float) str_replace(',', '', (string) $this->input->post('kurs_terakhir', true));

        if ($kode === '' || $nama === '' || $simbol === '') {
            ajaxReturnDie('error', 'Kode, Nama Mata Uang, dan Simbol wajib diisi.');
        }
        if ($kurs <= 0) {
            ajaxReturnDie('error', 'Kurs harus lebih besar dari 0.');
        }

        $dup = $this->md_acc_core->getMataUangByKode($kode);
        if ($dup && (int) $dup->id !== $id) {
            ajaxReturnDie('error', 'Kode mata uang "' . $kode . '" sudah terdaftar.');
        }

        $existing = $id > 0 ? $this->md_acc_core->getMataUangById($id) : null;
        if ($existing && (int) $existing->is_base === 1) {
            $kode = $existing->kode;
            $kurs = 1.0;
        }

        $savedId = $this->md_acc_core->saveMataUang([
            'kode'              => $kode,
            'nama'              => $nama,
            'simbol'            => $simbol,
            'kurs_terakhir'     => $kurs,
            'tgl_kurs_terakhir' => date('Y-m-d'),
            'is_active'         => 1,
        ], $id);

        addlog('Mata Uang', ($id > 0 ? 'Mengubah' : 'Menambahkan') . ' mata uang ' . $kode . ' (kurs: ' . number_format($kurs, 2) . ')');
        ajaxReturnDie('success', 'Mata uang ' . $kode . ' berhasil disimpan.', ['id' => $savedId]);
    }

    public function ajax_toggle_currency($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_core->getMataUangById((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Mata uang tidak ditemukan.');
        }
        if ((int) $row->is_base === 1) {
            ajaxReturnDie('error', 'Mata uang dasar (IDR) tidak dapat dinonaktifkan.');
        }
        $newState = ((int) $row->is_active === 1) ? 0 : 1;
        $this->md_acc_core->saveMataUang(['is_active' => $newState], (int) $row->id);
        ajaxReturnDie('success', 'Status mata uang diperbarui.', ['is_active' => $newState]);
    }

    public function ajax_list_kurs()
    {
        $this->_requireAjaxAccess();
        $filters = [
            'currency_code' => $this->input->get_post('currency_code', true),
            'jenis_kurs'    => $this->input->get_post('jenis_kurs', true),
        ];
        ajaxReturnDie('success', 'OK', $this->md_acc_core->getKursList($filters));
    }

    public function ajax_add_kurs()
    {
        $this->_requireAjaxAccess();

        $code  = strtoupper(trim((string) $this->input->post('currency_code', true)));
        $tgl   = trim((string) $this->input->post('tgl_berlaku', true));
        $jenis = strtoupper(trim((string) $this->input->post('jenis_kurs', true)));
        $nilai = (float) str_replace(',', '', (string) $this->input->post('nilai_kurs', true));
        $sumb  = trim((string) $this->input->post('sumber', true));
        $cat   = trim((string) $this->input->post('catatan', true));

        if ($code === '' || $code === 'IDR') {
            ajaxReturnDie('error', 'Pilih mata uang asing selain IDR.');
        }
        if (!in_array($jenis, ['TRANSAKSI', 'PAJAK_KMK', 'TUTUP_BUKU'], true)) {
            $jenis = 'TRANSAKSI';
        }
        if ($nilai <= 0) {
            ajaxReturnDie('error', 'Nilai kurs harus lebih besar dari 0.');
        }

        $tglDb = $tgl ? date('Y-m-d', strtotime($tgl)) : date('Y-m-d');
        $this->md_acc_core->addKurs([
            'currency_code' => $code,
            'tgl_berlaku'   => $tglDb,
            'jenis_kurs'    => $jenis,
            'nilai_kurs'    => $nilai,
            'sumber'        => $sumb !== '' ? $sumb : 'Input Manual',
            'catatan'       => $cat !== '' ? $cat : null,
            'created_by'    => (int) sessPenggunaId(),
        ]);

        addlog('Kurs Valas', 'Mencatat kurs ' . $code . ' (' . $jenis . ') Rp ' . number_format($nilai, 2) . ' per ' . $tglDb);
        ajaxReturnDie('success', 'Kurs ' . $code . ' berhasil dicatat.', true);
    }

    public function ajax_delete_kurs($id = 0)
    {
        $this->_requireAjaxAccess();
        if (!isAdmin() && !hasAccountingRole(['MANAGER'])) {
            ajaxReturnDie('error', 'Hanya Administrator atau Finance Manager yang berwenang menghapus riwayat kurs.');
        }
        $row = $this->db->where('id', (int) $id)->get('acc_kurs')->row();
        if (!$row) {
            ajaxReturnDie('error', 'Data kurs tidak ditemukan.');
        }
        // Prevent deleting historical FX rates already used in posted journals on/after effective date
        $used = $this->db->where('currency_code', $row->currency_code)
            ->where('tgl_jurnal >=', $row->tgl_berlaku)
            ->where('status', 'POSTED')
            ->count_all_results('acc_jurnal_header');
        if ($used > 0) {
            ajaxReturnDie('error', 'Riwayat kurs ' . $row->currency_code . ' per ' . $row->tgl_berlaku . ' tidak dapat dihapus karena sudah ada jurnal valas POSTED (audit trail).');
        }
        $this->md_acc_core->deleteKurs((int) $id);
        addlog('Hapus Kurs Valas', 'Menghapus kurs ' . $row->currency_code . ' per ' . $row->tgl_berlaku . ' (Rp ' . number_format((float) $row->nilai_kurs, 2) . ')');
        ajaxReturnDie('success', 'Riwayat kurs dihapus.', true);
    }
}
