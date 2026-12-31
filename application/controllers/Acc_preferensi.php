<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_preferensi
 * Preferensi Perusahaan, Metode HPP (Average / FIFO), Pengaturan Coretax, Akun Default & Penomoran
 */
class Acc_preferensi extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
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
        if (!empty($this->md_acc_core->lastSchemaError)) {
            show_error('Gagal inisialisasi database Accounting: ' . htmlspecialchars($this->md_acc_core->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']      = 'accounting';
        $page_data['page_name']   = 'acc_core/v_preferensi';
        $page_data['page_title']  = 'Preferensi Perusahaan & Akun Default';
        $page_data['page_desc']   = 'Pengaturan Metode HPP (Average / FIFO), Identitas Pajak Coretax, Akun Default & Penomoran';
        $page_data['pengaturan']  = $this->md_acc_core->getPengaturan();
        $page_data['coa_options'] = $this->md_acc_core->getCoaPostingOptions();
        $page_data['currencies']  = $this->md_acc_core->getMataUangList(true);

        $this->load->view('index', $page_data);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();

        $metodeHpp = strtoupper(trim((string) $this->input->post('metode_hpp', true)));
        if (!in_array($metodeHpp, ['AVERAGE', 'FIFO'], true)) {
            $metodeHpp = 'AVERAGE';
        }

        $tarifPpn = (float) $this->input->post('tarif_ppn', true);
        if ($tarifPpn < 0 || $tarifPpn > 100) {
            ajaxReturnDie('error', 'Tarif PPN harus antara 0% sampai 100%.');
        }

        $tglCutOff = trim((string) $this->input->post('tgl_mulai_cut_off', true));
        $tglCutOffDb = $tglCutOff ? date('Y-m-d', strtotime($tglCutOff)) : '2027-01-01';

        $coaFields = [
            'coa_piutang_usaha', 'coa_hutang_usaha', 'coa_persediaan', 'coa_barang_terkirim',
            'coa_hutang_belum_ditagih', 'coa_hpp', 'coa_penjualan', 'coa_penjualan_non_ppn', 'coa_pendapatan_ongkir',
            'coa_diskon_penjualan', 'coa_retur_penjualan', 'coa_ppn_keluaran', 'coa_ppn_dipungut_pemungut',
            'coa_ppn_masukan', 'coa_ppn_masukan_impor', 'coa_um_pph22', 'coa_um_pph23',
            'coa_hutang_pph21', 'coa_hutang_pph23', 'coa_hutang_pph42', 'coa_laba_kurs_real',
            'coa_rugi_kurs_real', 'coa_laba_kurs_unreal', 'coa_rugi_kurs_unreal', 'coa_selisih_stok',
            'coa_biaya_bank', 'coa_laba_ditahan', 'coa_ikhtisar_lr', 'coa_saldo_awal_ekuitas',
            'coa_uang_muka_penjualan', 'coa_uang_muka_pembelian',
        ];

        $payload = [
            'nama_perusahaan'          => trim((string) $this->input->post('nama_perusahaan', true)) ?: 'PT. Visi Yosindo Medika',
            'npwp_16'                  => trim((string) $this->input->post('npwp_16', true)) ?: null,
            'nitku_22'                 => trim((string) $this->input->post('nitku_22', true)) ?: null,
            'alamat_pajak'             => trim((string) $this->input->post('alamat_pajak', true)) ?: null,
            'email_pajak'              => trim((string) $this->input->post('email_pajak', true)) ?: null,
            'tarif_ppn'                => $tarifPpn,
            'gunakan_dpp_nilai_lain'   => $this->input->post('gunakan_dpp_nilai_lain', true) === '1' ? 1 : 0,
            'pembilang_dpp_nilai_lain' => max(1, (int) $this->input->post('pembilang_dpp_nilai_lain', true) ?: 11),
            'penyebut_dpp_nilai_lain'  => max(1, (int) $this->input->post('penyebut_dpp_nilai_lain', true) ?: 12),
            'metode_hpp'               => $metodeHpp,
            'base_currency'            => strtoupper(trim((string) $this->input->post('base_currency', true))) ?: 'IDR',
            'tgl_mulai_cut_off'        => $tglCutOffDb,
            'prefix_jurnal'            => trim((string) $this->input->post('prefix_jurnal', true)) ?: 'JV',
            'prefix_invoice'           => trim((string) $this->input->post('prefix_invoice', true)) ?: 'INV/VYM',
            'prefix_invoice_non_ppn'   => trim((string) $this->input->post('prefix_invoice_non_ppn', true)) ?: 'INV-NP/VYM',
            'prefix_proforma'          => trim((string) $this->input->post('prefix_proforma', true)) ?: 'PI/VYM',
            'prefix_pembelian'         => trim((string) $this->input->post('prefix_pembelian', true)) ?: 'PB/VYM',
            'prefix_kas_masuk'         => trim((string) $this->input->post('prefix_kas_masuk', true)) ?: 'KM',
            'prefix_kas_keluar'        => trim((string) $this->input->post('prefix_kas_keluar', true)) ?: 'KK',
            'prefix_transfer'          => trim((string) $this->input->post('prefix_transfer', true)) ?: 'TB',
            'prefix_retur_jual'        => trim((string) $this->input->post('prefix_retur_jual', true)) ?: 'RJ',
            'prefix_retur_beli'        => trim((string) $this->input->post('prefix_retur_beli', true)) ?: 'RB',
            'prefix_penyesuaian_stok'  => trim((string) $this->input->post('prefix_penyesuaian_stok', true)) ?: 'ADJ',
            'nama_penandatangan'         => trim((string) $this->input->post('nama_penandatangan', true)) ?: 'Dirangga Madali',
            'nama_penandatangan_non_ppn' => trim((string) $this->input->post('nama_penandatangan_non_ppn', true)) ?: null,
            'nama_penandatangan_en'      => trim((string) $this->input->post('nama_penandatangan_en', true)) ?: 'Yolanda Pratiwi',
            'jabatan_penandatangan'      => trim((string) $this->input->post('jabatan_penandatangan', true)) ?: 'Finance & Accounting',
            'bank_info_idr'              => trim((string) $this->input->post('bank_info_idr', true)) ?: null,
            'bank_info_non_ppn'          => trim((string) $this->input->post('bank_info_non_ppn', true)) ?: null,
            'bank_info_en'               => trim((string) $this->input->post('bank_info_en', true)) ?: null,
            'catatan_faktur_ppn'         => trim((string) $this->input->post('catatan_faktur_ppn', true)) ?: null,
            'catatan_faktur_non_ppn'     => trim((string) $this->input->post('catatan_faktur_non_ppn', true)) ?: null,
            'catatan_faktur_en'          => trim((string) $this->input->post('catatan_faktur_en', true)) ?: null,
            'updated_by'                 => (int) sessPenggunaId(),
        ];

        foreach ($coaFields as $cf) {
            $val          = (int) $this->input->post($cf, true);
            $payload[$cf] = $val > 0 ? $val : null;
        }

        $this->md_acc_core->savePengaturan($payload);
        addlog('Preferensi Accounting', 'Memperbarui preferensi perusahaan, metode HPP (' . $metodeHpp . '), dan akun default.');
        ajaxReturnDie('success', 'Preferensi Perusahaan & Akun Default berhasil disimpan.', true);
    }

    public function ajax_upload_asset()
    {
        $this->_requireAjaxAccess();
        $kind = strtolower(trim((string) $this->input->post('kind', true)));
        if (!in_array($kind, ['ttd', 'cap'], true)) {
            ajaxReturnDie('error', 'Jenis aset tidak valid (hanya ttd / cap).');
        }
        if (empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
            ajaxReturnDie('error', 'File gambar belum dipilih.');
        }
        if ((int) ($_FILES['file']['size'] ?? 0) > 2 * 1024 * 1024) {
            ajaxReturnDie('error', 'Ukuran gambar maksimal 2 MB.');
        }

        $info = @getimagesize($_FILES['file']['tmp_name']);
        $allowed = [
            'image/png'  => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
        ];
        if (!$info || empty($allowed[$info['mime'] ?? ''])) {
            ajaxReturnDie('error', 'Format file harus PNG, JPG, atau WEBP (disarankan PNG transparan).');
        }

        $ext     = $allowed[$info['mime']];
        $relDir  = 'uploads/acc_assets';
        $absDir  = FCPATH . $relDir;
        if (!is_dir($absDir)) {
            @mkdir($absDir, 0755, true);
        }

        $fileName = 'acc_' . $kind . '_' . date('YmdHis') . '.' . $ext;
        $absPath  = $absDir . DIRECTORY_SEPARATOR . $fileName;
        if (!@move_uploaded_file($_FILES['file']['tmp_name'], $absPath)) {
            ajaxReturnDie('error', 'Gagal menyimpan file gambar ke server.');
        }

        $col      = ($kind === 'ttd') ? 'ttd_image_path' : 'cap_image_path';
        $old      = $this->md_acc_core->getPengaturan();
        $oldPath  = ($old && !empty($old->{$col})) ? (string) $old->{$col} : '';
        $relPath  = $relDir . '/' . $fileName;

        $this->md_acc_core->savePengaturan([
            $col         => $relPath,
            'updated_by' => (int) sessPenggunaId(),
        ]);

        // Clean up previous asset inside uploads/acc_assets/ only
        if ($oldPath !== '' && strpos($oldPath, 'uploads/acc_assets/') === 0 && file_exists(FCPATH . $oldPath)) {
            @unlink(FCPATH . $oldPath);
        }

        addlog('Upload Aset Cetak', 'Upload ' . strtoupper($kind) . ' faktur: ' . $relPath);
        ajaxReturnDie('success', 'Gambar ' . strtoupper($kind) . ' berhasil di-upload.', [
            'path' => $relPath,
            'url'  => base_url($relPath) . '?v=' . time(),
        ]);
    }

    public function ajax_delete_asset()
    {
        $this->_requireAjaxAccess();
        $kind = strtolower(trim((string) $this->input->post('kind', true)));
        if (!in_array($kind, ['ttd', 'cap'], true)) {
            ajaxReturnDie('error', 'Jenis aset tidak valid.');
        }
        $col     = ($kind === 'ttd') ? 'ttd_image_path' : 'cap_image_path';
        $old     = $this->md_acc_core->getPengaturan();
        $oldPath = ($old && !empty($old->{$col})) ? (string) $old->{$col} : '';

        $this->md_acc_core->savePengaturan([
            $col         => null,
            'updated_by' => (int) sessPenggunaId(),
        ]);

        if ($oldPath !== '' && strpos($oldPath, 'uploads/acc_assets/') === 0 && file_exists(FCPATH . $oldPath)) {
            @unlink(FCPATH . $oldPath);
        }

        addlog('Hapus Aset Cetak', 'Menghapus gambar ' . strtoupper($kind) . ' faktur.');
        ajaxReturnDie('success', 'Gambar ' . strtoupper($kind) . ' berhasil dihapus.', true);
    }

    /**
     * Clean Accurate-style status page for Sprint Days 2-7 modules linked from sidebar.
     */
    public function modul_roadmap($slug = '')
    {
        $this->_requirePageAccess();

        $catalog = [
            'saldo_awal'            => ['title' => 'Saldo Awal Cut-Off 31 Des 2026', 'modul' => 'Modul 2 (Hari 2)', 'desc' => 'Input/import saldo awal COA, piutang awal, hutang awal, dan stok awal dari Accurate per 31 Desember 2026.'],
            'jurnal_umum'           => ['title' => 'Jurnal Umum & Penyesuaian', 'modul' => 'Modul 2 (Hari 2)', 'desc' => 'Pencatatan jurnal manual, penyesuaian akhir bulan, rincian jurnal, dan pembatalan (Void/Reversal).'],
            'buku_besar'            => ['title' => 'Buku Besar & Histori Akun', 'modul' => 'Modul 2 (Hari 2)', 'desc' => 'Mutasi Debit/Kredit dan saldo berjalan per Akun Perkiraan beserta Neraca Saldo (Trial Balance).'],
            'revaluasi_kurs'        => ['title' => 'Revaluasi Kurs Valas Akhir Bulan', 'modul' => 'Modul 7 (Hari 7)', 'desc' => 'Hitung otomatis laba/rugi selisih kurs belum terealisasi untuk saldo Kas/Bank, AR, dan AP valas.'],
            'kas_bank'              => ['title' => 'Rekening Kas & Bank', 'modul' => 'Modul 5 (Hari 5)', 'desc' => 'Master rekening kas & bank perusahaan terhubung 1-to-1 dengan COA dan saldo real-time.'],
            'transaksi_kas'         => ['title' => 'Penerimaan & Pengeluaran Kas/Bank', 'modul' => 'Modul 5 (Hari 5)', 'desc' => 'Catat biaya operasional, penerimaan non-invoice, dan kas kecil lengkap dengan auto-jurnal.'],
            'transfer_bank'         => ['title' => 'Transfer Antar Bank / Valas', 'modul' => 'Modul 5 (Hari 5)', 'desc' => 'Pemindahan dana antar rekening IDR maupun valas antar bank perusahaan.'],
            'rekonsiliasi_bank'     => ['title' => 'Rekonsiliasi Mutasi Bank', 'modul' => 'Modul 5 (Hari 5)', 'desc' => 'Import CSV/Excel rekening koran bank dan pencocokan otomatis dengan buku bank sistem.'],
            'piutang'               => ['title' => 'Penerimaan Penjualan & Aging Piutang (AR)', 'modul' => 'Modul 4 (Hari 4)', 'desc' => 'Pelunasan invoice customer (DP, termin, parsial), potong PPh 22/23, selisih kurs, dan umur piutang.'],
            'retur_jual'            => ['title' => 'Retur Penjualan & Credit Note', 'modul' => 'Modul 4 (Hari 4)', 'desc' => 'Retur barang customer yang otomatis mengembalikan stok, membalik HPP, dan memotong piutang.'],
            'pembelian'             => ['title' => 'Faktur Pembelian (AP Bill)', 'modul' => 'Modul 5 (Hari 5)', 'desc' => 'Tagihan pemasok lokal & impor terhubung ke PO Supplier, Penerimaan Barang, dan Tracking Import.'],
            'landed_cost'           => ['title' => 'Alokasi Landed Cost & PIB Impor', 'modul' => 'Modul 5 (Hari 5)', 'desc' => 'Alokasi biaya Bea Masuk, Forwarder, Freight, dan Asuransi dari Tracking Import ke HPP persediaan.'],
            'hutang'                => ['title' => 'Pembayaran Pembelian & Aging Hutang (AP)', 'modul' => 'Modul 5 (Hari 5)', 'desc' => 'Pelunasan tagihan pemasok & forwarder (multi-currency + selisih kurs otomatis) serta aging hutang.'],
            'retur_beli'            => ['title' => 'Retur Pembelian & Debit Note', 'modul' => 'Modul 5 (Hari 5)', 'desc' => 'Pengembalian barang ke pemasok dan penyesuaian hutang usaha otomatis.'],
            'kartu_stok'            => ['title' => 'Kartu Stok Bernilai & Valuasi HPP', 'modul' => 'Modul 3 (Hari 3)', 'desc' => 'Ledger stok masuk/keluar bernilai Rupiah menggunakan metode Average atau FIFO per gudang & batch.'],
            'penyesuaian_stok'      => ['title' => 'Penyesuaian Persediaan / Posting Opname', 'modul' => 'Modul 3 (Hari 3)', 'desc' => 'Penyesuaian selisih stock opname & barang rusak/expired lengkap dengan auto-jurnal.'],
            'penyusutan_aset'       => ['title' => 'Penyusutan Aset Tetap Bulanan', 'modul' => 'Modul 7 (Hari 7)', 'desc' => 'Perhitungan & auto-jurnal penyusutan bulanan seluruh aset perusahaan (Garis Lurus / Saldo Menurun).'],
            'faktur_pajak_keluaran' => ['title' => 'Faktur Pajak Keluaran & Export XML Coretax', 'modul' => 'Modul 6 (Hari 6)', 'desc' => 'Kalkulasi PPN 01-08 (termasuk DPP Nilai Lain 11/12 & bendaharawan) dan 1-klik Export XML Coretax DJP.'],
            'faktur_pajak_masukan'  => ['title' => 'Faktur Pajak Masukan (Lokal & PIB Impor)', 'modul' => 'Modul 6 (Hari 6)', 'desc' => 'Pencatatan PPN Masukan dari tagihan pemasok & dokumen PIB impor untuk kredit pajak masa.'],
            'rekap_ppn'             => ['title' => 'Rekap SPT Masa PPN', 'modul' => 'Modul 6 (Hari 6)', 'desc' => 'Sandingkan otomatis PPN Keluaran vs PPN Masukan per masa pajak (Kurang/Lebih Bayar).'],
            'bukti_potong_pph'      => ['title' => 'Bukti Potong PPh (21/22/23/4(2)) & e-Bupot', 'modul' => 'Modul 6 (Hari 6)', 'desc' => 'Rekap PPh 21 Salary, PPh 22 Impor/Bendaharawan, PPh 23 Jasa/Ekspedisi & Export Coretax.'],
            'daftar_laporan'        => ['title' => 'Katalog Laporan Keuangan Lengkap', 'modul' => 'Modul 7 (Hari 7)', 'desc' => 'Neraca Saldo, Laba Rugi, Neraca, Arus Kas, Perubahan Ekuitas, Aging AR/AP, Valuasi Stok (PDF & Excel).'],
        ];

        $slug = preg_replace('/[^a-z0-9_]/', '', strtolower((string) $slug));
        $info = isset($catalog[$slug]) ? $catalog[$slug] : [
            'title' => 'Modul Accounting & Tax',
            'modul' => 'Sprint 7 Hari',
            'desc'  => 'Modul ini sedang dalam antrean pembangunan Sprint 7 Hari menuju Cut-Off 1 Januari 2027.',
        ];

        $page_data['switch']      = 'accounting';
        $page_data['page_name']   = 'acc_core/v_modul_roadmap';
        $page_data['page_title']  = $info['title'];
        $page_data['page_desc']   = $info['desc'];
        $page_data['slug']        = $slug;
        $page_data['modul_info']  = $info;
        $page_data['all_modules'] = $catalog;

        $this->load->view('index', $page_data);
    }
}
