<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Md_acc_reports_catalog
 * Complete 16-Category Accurate Online Daftar Laporan Engine (110+ reports) + Dynamic Memorize.
 * Every report returns a standardized Accurate-style payload (columns, rows, totals, summary, orientation)
 * usable across AJAX Preview, Print A4/PDF, and Excel Export without duplicate code.
 */
class Md_acc_reports_catalog extends CI_Model
{
    protected static $tablesChecked = false;

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->ensureTables();
    }

    private function _tableExists($t)
    {
        $q = @$this->db->query("SHOW TABLES LIKE " . $this->db->escape($t));
        return ($q && $q->num_rows() > 0);
    }

    private function _colExists($t, $c)
    {
        if (!$this->_tableExists($t)) return false;
        $q = @$this->db->query("SHOW COLUMNS FROM `{$t}` LIKE " . $this->db->escape($c));
        return ($q && $q->num_rows() > 0);
    }

    public function ensureTables()
    {
        if (self::$tablesChecked) return true;
        $db = $this->db;
        if (!$db) return false;
        if (empty($db->conn_id)) $db->initialize();
        if (empty($db->conn_id)) return false;
        $orig = $db->db_debug;
        $db->db_debug = false;
        @$db->query("CREATE TABLE IF NOT EXISTS `acc_laporan_memorize` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `user_id` INT(11) NOT NULL DEFAULT 0,
            `report_id` VARCHAR(80) NOT NULL,
            `judul_custom` VARCHAR(180) NOT NULL,
            `kategori` VARCHAR(40) NOT NULL DEFAULT 'keuangan',
            `deskripsi` VARCHAR(255) NULL,
            `params_json` TEXT NULL,
            `created_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_acc_mem_user` (`user_id`, `report_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $db->db_debug        = $orig;
        self::$tablesChecked = true;
        return true;
    }

    /* ==================== MEMORIZE CRUD ==================== */

    public function getMemorizeList($userId = 0)
    {
        if (!$this->_tableExists('acc_laporan_memorize')) return [];
        return $this->db->order_by('id', 'DESC')->get('acc_laporan_memorize')->result();
    }

    public function saveMemorize(array $d, $userId)
    {
        $repId = preg_replace('/[^a-z0-9_\-]/', '', strtolower(trim((string) ($d['report_id'] ?? ''))));
        $judul = trim((string) ($d['judul_custom'] ?? ''));
        if ($repId === '' || $judul === '') return ['ok' => false, 'error' => 'Report ID dan Judul Memorize wajib diisi.'];
        $this->db->insert('acc_laporan_memorize', [
            'user_id'      => (int) $userId,
            'report_id'    => $repId,
            'judul_custom' => $judul,
            'kategori'     => trim((string) ($d['kategori'] ?? 'keuangan')),
            'deskripsi'    => trim((string) ($d['deskripsi'] ?? '')) ?: 'Laporan tersimpan (Memorize)',
            'params_json'  => is_string($d['params_json'] ?? null) ? $d['params_json'] : json_encode($d['params'] ?? []),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true, 'id' => (int) $this->db->insert_id()];
    }

    public function deleteMemorize($id)
    {
        if (!$this->_tableExists('acc_laporan_memorize')) return false;
        return $this->db->where('id', (int) $id)->delete('acc_laporan_memorize');
    }

    /* ==================== COMPLETE 16-CATEGORY CATALOG DEFINITIONS ==================== */

    public static function getCatalogDefinitions()
    {
        return [
            // 1. KEUANGAN (13)
            ['id' => 'laba_rugi_standar',       'cat' => 'keuangan', 'sub' => 'Laba/Rugi & Komparasi', 'title' => 'Laba/Rugi (Standar)', 'desc' => 'Laporan Laba/Rugi standar dengan hierarki akun induk, anak & multi-cabang', 'icon' => 'fas fa-file-alt', 'ic' => 'blue', 'mode' => 'special'],
            ['id' => 'laba_rugi_multi_periode', 'cat' => 'keuangan', 'sub' => 'Laba/Rugi & Komparasi', 'title' => 'Laba/Rugi Multi Periode (12 Bulan)', 'desc' => 'Komparasi Pendapatan, HPP, Beban & Laba Bersih Januari s/d Desember', 'icon' => 'fas fa-calendar-alt', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'laba_rugi_perbandingan',  'cat' => 'keuangan', 'sub' => 'Laba/Rugi & Komparasi', 'title' => 'Laba/Rugi Perbandingan Periode (YoY)', 'desc' => 'Perbandingan Laba/Rugi periode ini vs tahun lalu lengkap dengan selisih Rp & %', 'icon' => 'fas fa-exchange-alt', 'ic' => 'teal', 'mode' => 'generic'],
            ['id' => 'laba_rugi_anggaran',      'cat' => 'keuangan', 'sub' => 'Laba/Rugi & Komparasi', 'title' => 'Laba/Rugi Anggaran vs Aktual', 'desc' => 'Perbandingan target Anggaran (Budget) vs realisasi aktual Buku Besar per akun', 'icon' => 'fas fa-chart-line', 'ic' => 'purple', 'mode' => 'generic'],
            ['id' => 'neraca_skontro',          'cat' => 'keuangan', 'sub' => 'Neraca & Posisi Keuangan', 'title' => 'Neraca (Induk Skontro)', 'desc' => 'Laporan neraca horizontal (Aset di kiri, Liabilitas & Ekuitas di kanan)', 'icon' => 'fas fa-columns', 'ic' => 'green', 'mode' => 'special'],
            ['id' => 'neraca_standar',          'cat' => 'keuangan', 'sub' => 'Neraca & Posisi Keuangan', 'title' => 'Neraca (Standar / Stafel)', 'desc' => 'Laporan posisi keuangan vertikal Aset, Liabilitas & Ekuitas per tanggal', 'icon' => 'fas fa-balance-scale', 'ic' => 'green', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'neraca_perbandingan',     'cat' => 'keuangan', 'sub' => 'Neraca & Posisi Keuangan', 'title' => 'Neraca Perbandingan Periode (YoY)', 'desc' => 'Perbandingan saldo Aset, Liabilitas & Ekuitas tahun ini vs tahun sebelumnya', 'icon' => 'fas fa-not-equal', 'ic' => 'teal', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'arus_kas_tak_langsung',   'cat' => 'keuangan', 'sub' => 'Arus Kas & Ekuitas', 'title' => 'Arus Kas (Metode Tak Langsung)', 'desc' => 'Ringkasan arus kas operasi, investasi & pendanaan siap cetak A4', 'icon' => 'fas fa-water', 'ic' => 'teal', 'mode' => 'generic'],
            ['id' => 'arus_kas_langsung',       'cat' => 'keuangan', 'sub' => 'Arus Kas & Ekuitas', 'title' => 'Arus Kas (Metode Langsung / Direct)', 'desc' => 'Rincian kas masuk & kas keluar per sumber aktivitas operasional, investasi & pendanaan', 'icon' => 'fas fa-stream', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'perubahan_ekuitas',       'cat' => 'keuangan', 'sub' => 'Arus Kas & Ekuitas', 'title' => 'Perubahan Ekuitas / Modal', 'desc' => 'Mutasi modal awal, setoran/penarikan, laba tahun berjalan & modal akhir', 'icon' => 'fas fa-landmark', 'ic' => 'purple', 'mode' => 'generic'],
            ['id' => 'rasio_keuangan',          'cat' => 'keuangan', 'sub' => 'Analisa & Audit', 'title' => 'Rasio & Kesehatan Keuangan', 'desc' => 'Likuiditas, Profitabilitas, Solvabilitas, DSO/DIO/DPO & Health Score', 'icon' => 'fas fa-heartbeat', 'ic' => 'red', 'mode' => 'generic'],
            ['id' => 'audit_health_check',      'cat' => 'keuangan', 'sub' => 'Analisa & Audit', 'title' => 'Audit & Pre-Closing Health Check', 'desc' => 'Pemeriksaan otomatis keseimbangan jurnal, neraca & kesiapan tutup buku', 'icon' => 'fas fa-shield-alt', 'ic' => 'orange', 'mode' => 'generic', 'date_mode' => 'as_of'],

            // 2. PUSAT LABA & BIAYA (6)
            ['id' => 'laba_rugi_cabang',        'cat' => 'pusat_laba', 'sub' => 'Cabang / Divisi', 'title' => 'Laba/Rugi per Cabang / Divisi (Matriks)', 'desc' => 'Matriks perbandingan Laba/Rugi seluruh cabang & divisi berdampingan', 'icon' => 'fas fa-sitemap', 'ic' => 'blue', 'mode' => 'special'],
            ['id' => 'laba_rugi_standar',       'cat' => 'pusat_laba', 'sub' => 'Cabang / Divisi', 'title' => 'Laba/Rugi (Filter Cabang)', 'desc' => 'Filter Laba/Rugi untuk satu atau beberapa cabang/divisi secara bersamaan', 'icon' => 'fas fa-filter', 'ic' => 'teal', 'mode' => 'special'],
            ['id' => 'laba_rugi_departemen',    'cat' => 'pusat_laba', 'sub' => 'Departemen & Proyek', 'title' => 'Laba/Rugi per Departemen', 'desc' => 'Ringkasan pendapatan, HPP, beban & kontribusi laba per departemen', 'icon' => 'fas fa-building', 'ic' => 'purple', 'mode' => 'generic'],
            ['id' => 'laba_rugi_proyek',        'cat' => 'pusat_laba', 'sub' => 'Departemen & Proyek', 'title' => 'Laba/Rugi per Proyek', 'desc' => 'Realisasi pendapatan, biaya, kontrak & margin laba setiap proyek/tender', 'icon' => 'fas fa-project-diagram', 'ic' => 'green', 'mode' => 'generic'],
            ['id' => 'anggaran_cabang',         'cat' => 'pusat_laba', 'sub' => 'Anggaran Pusat Biaya', 'title' => 'Anggaran vs Aktual per Cabang', 'desc' => 'Monitoring penyerapan anggaran biaya & pendapatan per cabang', 'icon' => 'fas fa-chart-pie', 'ic' => 'orange', 'mode' => 'generic'],
            ['id' => 'rincian_biaya_cabang',    'cat' => 'pusat_laba', 'sub' => 'Anggaran Pusat Biaya', 'title' => 'Rincian Beban per Cabang / Divisi', 'desc' => 'Detail pengeluaran akun beban operasional dikelompokkan per cabang', 'icon' => 'fas fa-receipt', 'ic' => 'red', 'mode' => 'generic'],

            // 3. BUKU BESAR (10)
            ['id' => 'neraca_percobaan',        'cat' => 'buku_besar', 'sub' => 'Buku Besar & Neraca Saldo', 'title' => 'Neraca Percobaan (Trial Balance)', 'desc' => 'Saldo Awal, Mutasi, dan Saldo Akhir Debit/Kredit seluruh akun COA', 'icon' => 'fas fa-balance-scale-right', 'ic' => 'blue', 'mode' => 'special'],
            ['id' => 'rincian_buku_besar',      'cat' => 'buku_besar', 'sub' => 'Buku Besar & Neraca Saldo', 'title' => 'Rincian Buku Besar', 'desc' => 'Mutasi lengkap setiap transaksi per akun beserta saldo berjalan', 'icon' => 'fas fa-book-open', 'ic' => 'teal', 'mode' => 'special'],
            ['id' => 'ringkasan_buku_besar',    'cat' => 'buku_besar', 'sub' => 'Buku Besar & Neraca Saldo', 'title' => 'Ringkasan Buku Besar (Summary)', 'desc' => 'Ringkasan saldo awal, total debit, total kredit & saldo akhir per akun', 'icon' => 'fas fa-book', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'keseluruhan_jurnal',      'cat' => 'buku_besar', 'sub' => 'Jurnal & Audit', 'title' => 'Keseluruhan Jurnal (All Journals)', 'desc' => 'Daftar lengkap seluruh baris jurnal manual & otomatis dari semua modul', 'icon' => 'fas fa-list-ol', 'ic' => 'green', 'mode' => 'generic'],
            ['id' => 'daftar_jurnal_umum',      'cat' => 'buku_besar', 'sub' => 'Jurnal & Audit', 'title' => 'Daftar Jurnal Umum (Manual)', 'desc' => 'Rekap jurnal umum dan penyesuaian yang diinput manual oleh Accounting', 'icon' => 'fas fa-pen-square', 'ic' => 'teal', 'mode' => 'generic'],
            ['id' => 'daftar_coa',              'cat' => 'buku_besar', 'sub' => 'Master Akun', 'title' => 'Daftar Akun Perkiraan (COA)', 'desc' => 'Struktur lengkap seluruh akun perkiraan standar Accurate beserta saldo', 'icon' => 'fas fa-sitemap', 'ic' => 'purple', 'mode' => 'generic'],
            ['id' => 'rincian_beban',           'cat' => 'buku_besar', 'sub' => 'Beban, Kurs & Gaji', 'title' => 'Rincian Pencatatan Beban', 'desc' => 'Daftar dokumen Pencatatan Beban (Accrual) beserta status pembayaran', 'icon' => 'fas fa-file-invoice', 'ic' => 'orange', 'mode' => 'generic'],
            ['id' => 'beban_belum_dibayar',     'cat' => 'buku_besar', 'sub' => 'Beban, Kurs & Gaji', 'title' => 'Daftar Beban Belum Dibayar', 'desc' => 'Tagihan beban terutang (Hutang Beban) yang masih memiliki sisa saldo', 'icon' => 'fas fa-exclamation-circle', 'ic' => 'red', 'mode' => 'generic'],
            ['id' => 'selisih_kurs',            'cat' => 'buku_besar', 'sub' => 'Beban, Kurs & Gaji', 'title' => 'Laba/Rugi Selisih Kurs & Revaluasi', 'desc' => 'Rekap revaluasi kurs akhir bulan dan selisih kurs terealisasi/belum terealisasi', 'icon' => 'fas fa-coins', 'ic' => 'purple', 'mode' => 'generic'],
            ['id' => 'ringkasan_gaji',          'cat' => 'buku_besar', 'sub' => 'Beban, Kurs & Gaji', 'title' => 'Ringkasan Auto-Jurnal Gaji (Payroll)', 'desc' => 'Rekap posting gaji bulanan, potongan PPh 21, BPJS & take home pay', 'icon' => 'fas fa-money-check-alt', 'ic' => 'green', 'mode' => 'generic'],

            // 4. KAS & BANK (8)
            ['id' => 'ringkasan_kas_bank',      'cat' => 'kas_bank', 'sub' => 'Saldo & Histori Bank', 'title' => 'Ringkasan Saldo Kas & Bank', 'desc' => 'Saldo awal, total masuk, total keluar & saldo akhir per rekening kas/bank', 'icon' => 'fas fa-wallet', 'ic' => 'green', 'mode' => 'generic'],
            ['id' => 'rekening_koran',          'cat' => 'kas_bank', 'sub' => 'Saldo & Histori Bank', 'title' => 'Rekening Koran / Histori Bank', 'desc' => 'Mutasi rinci saldo berjalan seluruh akun Kas & Bank pada periode dipilih', 'icon' => 'fas fa-university', 'ic' => 'green', 'mode' => 'special'],
            ['id' => 'penerimaan_kas_bank',     'cat' => 'kas_bank', 'sub' => 'Transaksi Kas & Bank', 'title' => 'Rincian Penerimaan Kas & Bank', 'desc' => 'Daftar transaksi penerimaan kas/bank non-piutang lengkap dengan akun lawan', 'icon' => 'fas fa-arrow-down', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'pembayaran_kas_bank',     'cat' => 'kas_bank', 'sub' => 'Transaksi Kas & Bank', 'title' => 'Rincian Pembayaran Kas & Bank', 'desc' => 'Daftar transaksi pengeluaran kas/bank operasional & pelunasan beban', 'icon' => 'fas fa-arrow-up', 'ic' => 'red', 'mode' => 'generic'],
            ['id' => 'daftar_transfer_bank',    'cat' => 'kas_bank', 'sub' => 'Transaksi Kas & Bank', 'title' => 'Daftar Transfer Antar Bank', 'desc' => 'Riwayat pemindahan dana antar rekening IDR maupun valas beserta kurs', 'icon' => 'fas fa-random', 'ic' => 'teal', 'mode' => 'generic'],
            ['id' => 'rekonsiliasi_bank',       'cat' => 'kas_bank', 'sub' => 'Rekonsiliasi & Giro', 'title' => 'Laporan Rekonsiliasi Bank', 'desc' => 'Daftar mutasi rekening koran terekonsiliasi vs belum terekonsiliasi', 'icon' => 'fas fa-check-double', 'ic' => 'purple', 'mode' => 'generic'],
            ['id' => 'arus_kas_per_akun',       'cat' => 'kas_bank', 'sub' => 'Rekonsiliasi & Giro', 'title' => 'Arus Kas per Akun Kas/Bank', 'desc' => 'Ringkasan aliran masuk, keluar & perubahan bersih per rekening', 'icon' => 'fas fa-chart-area', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'daftar_giro',             'cat' => 'kas_bank', 'sub' => 'Rekonsiliasi & Giro', 'title' => 'Daftar Giro Masuk & Giro Keluar', 'desc' => 'Monitoring giro/cek mundur, tanggal jatuh tempo & status kliring cair/tolak', 'icon' => 'fas fa-money-check', 'ic' => 'orange', 'mode' => 'generic'],
            ['id' => 'proyeksi_arus_kas_90',    'cat' => 'kas_bank', 'sub' => 'Proyeksi Likuiditas (CFO)', 'title' => 'Proyeksi Arus Kas 30–60–90 Hari', 'desc' => 'Estimasi likuiditas kas/bank 90 hari ke depan dari AR, AP, Giro & Beban Berulang', 'icon' => 'fas fa-chart-line', 'ic' => 'teal', 'mode' => 'generic', 'date_mode' => 'as_of'],

            // 5. PIUTANG (8)
            ['id' => 'ringkasan_piutang',       'cat' => 'piutang', 'sub' => 'Saldo & Kartu Piutang', 'title' => 'Ringkasan Piutang Pelanggan', 'desc' => 'Total tagihan, terbayar & sisa piutang per pelanggan', 'icon' => 'fas fa-users', 'ic' => 'orange', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'faktur_jual_belum_lunas', 'cat' => 'piutang', 'sub' => 'Saldo & Kartu Piutang', 'title' => 'Faktur Penjualan Belum Lunas', 'desc' => 'Daftar seluruh invoice penjualan yang masih outstanding beserta jatuh tempo', 'icon' => 'fas fa-file-invoice-dollar', 'ic' => 'red', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'umur_piutang_ringkasan',  'cat' => 'piutang', 'sub' => 'Analisis Umur Piutang (Aging)', 'title' => 'Umur Piutang — Ringkasan (Aging Summary)', 'desc' => 'Aging piutang per pelanggan: Belum JT, 1-30, 31-60, 61-90, >90 hari', 'icon' => 'fas fa-hourglass-half', 'ic' => 'orange', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'umur_piutang_rincian',    'cat' => 'piutang', 'sub' => 'Analisis Umur Piutang (Aging)', 'title' => 'Umur Piutang — Rincian per Faktur', 'desc' => 'Analisis keterlambatan hari & bucket aging untuk setiap nomor faktur', 'icon' => 'fas fa-clock', 'ic' => 'red', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'histori_bayar_piutang',   'cat' => 'piutang', 'sub' => 'Pelunasan & Uang Muka', 'title' => 'Histori Penerimaan Piutang (AR)', 'desc' => 'Daftar bukti penerimaan pelunasan piutang pelanggan, potongan PPh & bank', 'icon' => 'fas fa-hand-holding-usd', 'ic' => 'green', 'mode' => 'generic'],
            ['id' => 'kartu_piutang',           'cat' => 'piutang', 'sub' => 'Pelunasan & Uang Muka', 'title' => 'Kartu Piutang / Rincian Mutasi AR', 'desc' => 'Mutasi debit (faktur) dan kredit (pelunasan/retur) per pelanggan', 'icon' => 'fas fa-address-card', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'uang_muka_penjualan',     'cat' => 'piutang', 'sub' => 'Pelunasan & Uang Muka', 'title' => 'Uang Muka Penjualan (DP Customer)', 'desc' => 'Rekap penerimaan DP pelanggan, nilai teralokasi & sisa saldo DP aktif', 'icon' => 'fas fa-money-bill-alt', 'ic' => 'teal', 'mode' => 'generic'],
            ['id' => 'kontrol_limit_kredit',    'cat' => 'piutang', 'sub' => 'Kontrol Kredit', 'title' => 'Kontrol Limit Kredit Pelanggan', 'desc' => 'Perbandingan saldo piutang aktif terhadap limit kredit masing-masing pelanggan', 'icon' => 'fas fa-shield-alt', 'ic' => 'purple', 'mode' => 'generic', 'date_mode' => 'as_of'],

            // 6. PENJUALAN (15)
            ['id' => 'omset_status_pajak',      'cat' => 'penjualan', 'sub' => 'Omset Penjualan', 'title' => 'Data Omset berdasarkan Status Pajak', 'desc' => 'Tarikan & cetak data omset penjualan (Omset PPN, Omset Non-PPN, atau Omset Total) per rentang waktu', 'icon' => 'fas fa-file-invoice-dollar', 'ic' => 'green', 'mode' => 'generic'],
            ['id' => 'omset_per_sales',         'cat' => 'penjualan', 'sub' => 'Omset Penjualan', 'title' => 'Data Omset berdasarkan Nama Sales', 'desc' => 'Tarikan & cetak data omset penjualan per nama sales atau total keseluruhan dalam rentang waktu', 'icon' => 'fas fa-user-tie', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'grafik_penjualan',        'cat' => 'penjualan', 'sub' => 'Grafik & Analisa Penjualan', 'title' => 'Grafik Penjualan Bulanan', 'desc' => 'Grafik batang total omset penjualan per bulan pada periode dipilih', 'icon' => 'fas fa-chart-bar', 'ic' => 'orange', 'mode' => 'special'],
            ['id' => 'penjualan_pelanggan',     'cat' => 'penjualan', 'sub' => 'Grafik & Analisa Penjualan', 'title' => 'Penjualan per Pelanggan', 'desc' => 'Rekap faktur, DPP, PPN, total penjualan, terbayar & sisa per pelanggan', 'icon' => 'fas fa-users', 'ic' => 'blue', 'mode' => 'special'],
            ['id' => 'penjualan_barang',        'cat' => 'penjualan', 'sub' => 'Grafik & Analisa Penjualan', 'title' => 'Penjualan & Laba Kotor per Barang', 'desc' => 'Analisa qty terjual, omset, HPP, laba kotor & margin % per produk', 'icon' => 'fas fa-boxes', 'ic' => 'purple', 'mode' => 'special'],
            ['id' => 'penjualan_kategori',      'cat' => 'penjualan', 'sub' => 'Grafik & Analisa Penjualan', 'title' => 'Penjualan per Kategori Barang', 'desc' => 'Rekap kuantitas, omset & kontribusi penjualan per kategori produk', 'icon' => 'fas fa-tags', 'ic' => 'teal', 'mode' => 'generic'],
            ['id' => 'daftar_faktur_jual',      'cat' => 'penjualan', 'sub' => 'Faktur & Rincian', 'title' => 'Daftar Faktur Penjualan', 'desc' => 'Daftar seluruh invoice penjualan (PPN/Non-PPN), DPP, PPN & status bayar', 'icon' => 'fas fa-file-invoice', 'ic' => 'green', 'mode' => 'generic'],
            ['id' => 'rincian_faktur_jual',     'cat' => 'penjualan', 'sub' => 'Faktur & Rincian', 'title' => 'Rincian Faktur Penjualan (per Item)', 'desc' => 'Detail barang per baris faktur penjualan lengkap dengan qty, harga & diskon', 'icon' => 'fas fa-list-ul', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'retur_penjualan',         'cat' => 'penjualan', 'sub' => 'Retur, Tukar Faktur & Klaim', 'title' => 'Daftar Retur Penjualan', 'desc' => 'Rekap nota kredit (Credit Note) retur barang pelanggan & nilai pemotongan', 'icon' => 'fas fa-undo-alt', 'ic' => 'red', 'mode' => 'generic'],
            ['id' => 'daftar_penawaran_jual',   'cat' => 'penjualan', 'sub' => 'Penawaran, Pesanan & Kirim', 'title' => 'Daftar Penawaran Penjualan (SQ)', 'desc' => 'Rekap penawaran harga (Sales Quotation) beserta masa berlaku & status', 'icon' => 'fas fa-file-alt', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'daftar_pesanan_jual',     'cat' => 'penjualan', 'sub' => 'Penawaran, Pesanan & Kirim', 'title' => 'Pesanan Penjualan (SO / PO Masuk)', 'desc' => 'Monitoring PO masuk pelanggan beserta status pemrosesan faktur', 'icon' => 'fas fa-clipboard-list', 'ic' => 'orange', 'mode' => 'generic'],
            ['id' => 'pengiriman_belum_tagih',  'cat' => 'penjualan', 'sub' => 'Penawaran, Pesanan & Kirim', 'title' => 'Pengiriman Pesanan (DO) & Belum Ditagih', 'desc' => 'Daftar surat jalan pengiriman barang beserta status penagihan faktur', 'icon' => 'fas fa-truck', 'ic' => 'teal', 'mode' => 'generic'],
            ['id' => 'daftar_tukar_faktur',     'cat' => 'penjualan', 'sub' => 'Retur, Tukar Faktur & Klaim', 'title' => 'Daftar Tukar Faktur', 'desc' => 'Rekap tanda terima tukar faktur RS/pelanggan & jatuh tempo baru', 'icon' => 'fas fa-exchange-alt', 'ic' => 'purple', 'mode' => 'generic'],
            ['id' => 'daftar_klaim_pelanggan',  'cat' => 'penjualan', 'sub' => 'Retur, Tukar Faktur & Klaim', 'title' => 'Daftar Klaim Pelanggan (Garansi)', 'desc' => 'Riwayat klaim garansi/tukar unit pelanggan & status penyelesaian', 'icon' => 'fas fa-tools', 'ic' => 'orange', 'mode' => 'generic'],
            ['id' => 'penjualan_pos',           'cat' => 'penjualan', 'sub' => 'POS / Kasir', 'title' => 'Penjualan POS Kasir (per Struk)', 'desc' => 'Rekap transaksi kasir POS, metode bayar, PPN, HPP & kasir', 'icon' => 'fas fa-cash-register', 'ic' => 'green', 'mode' => 'generic'],

            // 7. TENAGA PENJUAL (6)
            ['id' => 'penjualan_sales',         'cat' => 'tenaga_penjual', 'sub' => 'Performa Tenaga Penjual', 'title' => 'Penjualan per Tenaga Penjual', 'desc' => 'Rekap jumlah faktur, DPP, PPN, omset & piutang per sales/marketing', 'icon' => 'fas fa-user-tie', 'ic' => 'blue', 'mode' => 'special'],
            ['id' => 'laba_kotor_sales',        'cat' => 'tenaga_penjual', 'sub' => 'Performa Tenaga Penjual', 'title' => 'Laba Kotor per Tenaga Penjual', 'desc' => 'Analisa omset, HPP, laba kotor & persentase margin setiap sales', 'icon' => 'fas fa-chart-line', 'ic' => 'green', 'mode' => 'generic'],
            ['id' => 'piutang_per_sales',       'cat' => 'tenaga_penjual', 'sub' => 'Piutang & Pelunasan Sales', 'title' => 'Umur Piutang per Tenaga Penjual', 'desc' => 'Rekap piutang belum lunas dan lewat jatuh tempo per penanggung jawab sales', 'icon' => 'fas fa-clock', 'ic' => 'orange', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'penerimaan_per_sales',    'cat' => 'tenaga_penjual', 'sub' => 'Piutang & Pelunasan Sales', 'title' => 'Penerimaan Penjualan per Sales', 'desc' => 'Total kas pelunasan faktur yang berhasil ditagih masing-masing sales', 'icon' => 'fas fa-hand-holding-usd', 'ic' => 'teal', 'mode' => 'generic'],
            ['id' => 'komisi_sales',            'cat' => 'tenaga_penjual', 'sub' => 'Komisi & Target', 'title' => 'Laporan Komisi Tenaga Penjual', 'desc' => 'Daftar komisi sales yang dihitung & diposting beserta dasar perhitungannya', 'icon' => 'fas fa-percentage', 'ic' => 'purple', 'mode' => 'generic'],
            ['id' => 'target_vs_realisasi_sales','cat' => 'tenaga_penjual', 'sub' => 'Komisi & Target', 'title' => 'Target vs Realisasi Penjualan Sales', 'desc' => 'Pencapaian omset aktual dibanding target bulanan/periode tenaga penjual', 'icon' => 'fas fa-bullseye', 'ic' => 'red', 'mode' => 'generic'],

            // 8. UTANG (8)
            ['id' => 'ringkasan_utang',         'cat' => 'utang', 'sub' => 'Saldo & Kartu Utang', 'title' => 'Ringkasan Utang Pemasok', 'desc' => 'Total tagihan pembelian, terbayar & sisa utang per pemasok', 'icon' => 'fas fa-truck-loading', 'ic' => 'red', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'faktur_beli_belum_lunas', 'cat' => 'utang', 'sub' => 'Saldo & Kartu Utang', 'title' => 'Faktur Pembelian Belum Lunas', 'desc' => 'Daftar tagihan pemasok lokal & impor yang masih outstanding', 'icon' => 'fas fa-file-invoice-dollar', 'ic' => 'red', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'umur_utang_ringkasan',    'cat' => 'utang', 'sub' => 'Analisis Umur Utang (Aging)', 'title' => 'Umur Utang — Ringkasan (Aging Summary)', 'desc' => 'Aging utang per pemasok: Belum JT, 1-30, 31-60, 61-90, >90 hari', 'icon' => 'fas fa-hourglass-end', 'ic' => 'orange', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'umur_utang_rincian',      'cat' => 'utang', 'sub' => 'Analisis Umur Utang (Aging)', 'title' => 'Umur Utang — Rincian per Faktur', 'desc' => 'Detail umur keterlambatan untuk setiap faktur pembelian pemasok', 'icon' => 'fas fa-clock', 'ic' => 'red', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'histori_bayar_utang',     'cat' => 'utang', 'sub' => 'Pembayaran & Uang Muka', 'title' => 'Histori Pembayaran Utang (AP)', 'desc' => 'Daftar voucher pelunasan utang usaha, valas & selisih kurs', 'icon' => 'fas fa-credit-card', 'ic' => 'green', 'mode' => 'generic'],
            ['id' => 'kartu_utang',             'cat' => 'utang', 'sub' => 'Pembayaran & Uang Muka', 'title' => 'Kartu Utang / Mutasi AP Pemasok', 'desc' => 'Riwayat tagihan masuk dan pembayaran keluar per pemasok', 'icon' => 'fas fa-address-book', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'uang_muka_pembelian',     'cat' => 'utang', 'sub' => 'Pembayaran & Uang Muka', 'title' => 'Uang Muka Pembelian (DP Pemasok)', 'desc' => 'Saldo DP pemasok, nilai yang sudah dialokasikan ke bill & sisa DP', 'icon' => 'fas fa-money-bill', 'ic' => 'teal', 'mode' => 'generic'],
            ['id' => 'utang_belum_ditagih',     'cat' => 'utang', 'sub' => 'Akrual Pembelian', 'title' => 'Utang Belum Ditagih (GRN Unbilled)', 'desc' => 'Penerimaan barang (GRN) yang sudah masuk gudang namun belum dibuatkan faktur', 'icon' => 'fas fa-dolly', 'ic' => 'purple', 'mode' => 'generic'],

            // 9. PEMBELIAN (10)
            ['id' => 'daftar_faktur_beli',      'cat' => 'pembelian', 'sub' => 'Faktur & Rincian Pembelian', 'title' => 'Daftar Faktur Pembelian (AP Bill)', 'desc' => 'Daftar seluruh faktur pembelian lokal, impor & ekspedisi beserta status bayar', 'icon' => 'fas fa-shopping-bag', 'ic' => 'teal', 'mode' => 'generic'],
            ['id' => 'rincian_faktur_beli',     'cat' => 'pembelian', 'sub' => 'Faktur & Rincian Pembelian', 'title' => 'Rincian Faktur Pembelian (per Item)', 'desc' => 'Detail barang/beban per baris faktur pembelian, qty, harga & total IDR', 'icon' => 'fas fa-list-alt', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'pembelian_pemasok',       'cat' => 'pembelian', 'sub' => 'Analisa Pembelian', 'title' => 'Pembelian per Pemasok', 'desc' => 'Rekap jumlah bill, DPP, PPN, total pembelian & sisa utang per pemasok', 'icon' => 'fas fa-truck', 'ic' => 'green', 'mode' => 'generic'],
            ['id' => 'pembelian_barang',        'cat' => 'pembelian', 'sub' => 'Analisa Pembelian', 'title' => 'Pembelian per Barang', 'desc' => 'Total kuantitas dibeli, nilai pembelian & harga rata-rata per produk', 'icon' => 'fas fa-cube', 'ic' => 'purple', 'mode' => 'generic'],
            ['id' => 'pembelian_kategori',      'cat' => 'pembelian', 'sub' => 'Analisa Pembelian', 'title' => 'Pembelian per Kategori Barang', 'desc' => 'Rekap total nilai pembelian dikelompokkan berdasarkan kategori barang', 'icon' => 'fas fa-folder', 'ic' => 'orange', 'mode' => 'generic'],
            ['id' => 'retur_pembelian',         'cat' => 'pembelian', 'sub' => 'Retur & Landed Cost', 'title' => 'Daftar Retur Pembelian (Debit Note)', 'desc' => 'Rekap pengembalian barang ke pemasok & pemotongan hutang usaha', 'icon' => 'fas fa-reply', 'ic' => 'red', 'mode' => 'generic'],
            ['id' => 'rincian_landed_cost',     'cat' => 'pembelian', 'sub' => 'Retur & Landed Cost', 'title' => 'Rincian Alokasi Landed Cost & PIB', 'desc' => 'Detail biaya bea masuk, freight, forwarder & alokasi HPP impor', 'icon' => 'fas fa-ship', 'ic' => 'purple', 'mode' => 'generic'],
            ['id' => 'daftar_pr_po_beli',       'cat' => 'pembelian', 'sub' => 'Permintaan, PO & GRN', 'title' => 'Daftar Permintaan (PR) & Pesanan (PO)', 'desc' => 'Monitoring pengajuan PR dan PO pembelian yang masih terbuka/selesai', 'icon' => 'fas fa-file-contract', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'daftar_grn_beli',         'cat' => 'pembelian', 'sub' => 'Permintaan, PO & GRN', 'title' => 'Daftar Penerimaan Barang (GRN)', 'desc' => 'Riwayat penerimaan barang dari pemasok beserta status jurnal & faktur', 'icon' => 'fas fa-dolly-flatbed', 'ic' => 'teal', 'mode' => 'generic'],
            ['id' => 'harga_klaim_pemasok',     'cat' => 'pembelian', 'sub' => 'Harga & Klaim Pemasok', 'title' => 'Daftar Harga Pemasok & Klaim Vendor', 'desc' => 'Perbandingan daftar harga beli pemasok dan status klaim garansi principal', 'icon' => 'fas fa-tag', 'ic' => 'orange', 'mode' => 'generic'],

            // 10. PERSEDIAAN (9)
            ['id' => 'nilai_persediaan',        'cat' => 'persediaan', 'sub' => 'Valuasi & Mutasi Stok', 'title' => 'Nilai Persediaan (Mutasi Periode)', 'desc' => 'Saldo Awal, Masuk, Keluar & Saldo Akhir kuantitas + nilai stok barang', 'icon' => 'fas fa-table', 'ic' => 'purple', 'mode' => 'special'],
            ['id' => 'valuasi_stok_saat_ini',   'cat' => 'persediaan', 'sub' => 'Valuasi & Mutasi Stok', 'title' => 'Kuantitas & Valuasi Stok Saat Ini', 'desc' => 'Ringkasan qty fisik, qty layer HPP, harga pokok/unit & total nilai aset stok', 'icon' => 'fas fa-boxes', 'ic' => 'blue', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'rincian_kartu_stok',      'cat' => 'persediaan', 'sub' => 'Valuasi & Mutasi Stok', 'title' => 'Rincian Mutasi Kartu Stok', 'desc' => 'Log mutasi keluar/masuk barang bernilai Rupiah pada rentang tanggal', 'icon' => 'fas fa-history', 'ic' => 'teal', 'mode' => 'generic'],
            ['id' => 'barang_stok_minimum',     'cat' => 'persediaan', 'sub' => 'Kontrol & Umur Stok', 'title' => 'Daftar Barang Stok Minimum / Reorder', 'desc' => 'Barang yang stoknya berada di bawah batas stok minimum', 'icon' => 'fas fa-exclamation-triangle', 'ic' => 'red', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'umur_persediaan',         'cat' => 'persediaan', 'sub' => 'Kontrol & Umur Stok', 'title' => 'Umur Persediaan (Inventory Aging)', 'desc' => 'Analisa umur layer stok (0-30, 31-90, 91-180, >180 hari) untuk deteksi slow-moving', 'icon' => 'fas fa-hourglass-half', 'ic' => 'orange', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'penyesuaian_persediaan',  'cat' => 'persediaan', 'sub' => 'Opname & Batch', 'title' => 'Rincian Penyesuaian Persediaan & Opname', 'desc' => 'Daftar dokumen penyesuaian stok, selisih opname & nilai dampak ke GL', 'icon' => 'fas fa-balance-scale', 'ic' => 'green', 'mode' => 'generic'],
            ['id' => 'stok_batch_expired',      'cat' => 'persediaan', 'sub' => 'Opname & Batch', 'title' => 'Stok per Batch & Tanggal Kadaluarsa', 'desc' => 'Monitoring layer stok aktif lengkap dengan nomor batch & nilai persediaan', 'icon' => 'fas fa-barcode', 'ic' => 'purple', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'daftar_harga_margin',     'cat' => 'persediaan', 'sub' => 'Master & Harga', 'title' => 'Daftar Harga Jual, HPP & Estimasi Margin', 'desc' => 'Perbandingan HPP average, harga beli terakhir, harga jual & potensi margin', 'icon' => 'fas fa-tags', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'daftar_barang_jasa',      'cat' => 'persediaan', 'sub' => 'Master & Harga', 'title' => 'Daftar Master Barang & Jasa', 'desc' => 'Katalog lengkap seluruh barang persediaan, non-persediaan, jasa & grup', 'icon' => 'fas fa-list', 'ic' => 'teal', 'mode' => 'generic'],

            // 11. GUDANG (5)
            ['id' => 'kuantitas_per_gudang',    'cat' => 'gudang', 'sub' => 'Posisi Stok Gudang', 'title' => 'Kuantitas & Nilai Barang per Gudang', 'desc' => 'Rincian kuantitas dan valuasi Rupiah setiap barang per lokasi gudang', 'icon' => 'fas fa-warehouse', 'ic' => 'purple', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'ringkasan_nilai_gudang',  'cat' => 'gudang', 'sub' => 'Posisi Stok Gudang', 'title' => 'Ringkasan Nilai Persediaan per Gudang', 'desc' => 'Total SKU, total kuantitas & total nilai persediaan untuk setiap gudang', 'icon' => 'fas fa-building', 'ic' => 'blue', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'mutasi_per_gudang',       'cat' => 'gudang', 'sub' => 'Pergerakan Gudang', 'title' => 'Mutasi Masuk & Keluar per Gudang', 'desc' => 'Rekap kuantitas & nilai barang masuk dan keluar per gudang', 'icon' => 'fas fa-exchange-alt', 'ic' => 'teal', 'mode' => 'generic'],
            ['id' => 'pemindahan_barang',       'cat' => 'gudang', 'sub' => 'Pergerakan Gudang', 'title' => 'Daftar Pemindahan Barang Antar Gudang', 'desc' => 'Riwayat transfer stok antar gudang beserta nilai HPP & nomor jurnal', 'icon' => 'fas fa-dolly', 'ic' => 'green', 'mode' => 'generic'],
            ['id' => 'permintaan_barang_gdg',   'cat' => 'gudang', 'sub' => 'Pergerakan Gudang', 'title' => 'Daftar Permintaan Barang Antar Gudang', 'desc' => 'Monitoring permintaan pengiriman stok dari gudang asal ke tujuan', 'icon' => 'fas fa-clipboard-list', 'ic' => 'orange', 'mode' => 'generic'],

            // 12. PEKERJAAN PESANAN (3)
            ['id' => 'daftar_job_order',        'cat' => 'pekerjaan', 'sub' => 'Pekerjaan Pesanan (Job Costing)', 'title' => 'Daftar Pekerjaan Pesanan', 'desc' => 'Status seluruh job order/kitting lengkap dengan total bahan, biaya & hasil', 'icon' => 'fas fa-tools', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'rincian_bahan_job',       'cat' => 'pekerjaan', 'sub' => 'Pekerjaan Pesanan (Job Costing)', 'title' => 'Rincian Pemakaian Bahan & Biaya Job', 'desc' => 'Detail pemakaian komponen bahan baku dan biaya jasa per pekerjaan pesanan', 'icon' => 'fas fa-cubes', 'ic' => 'purple', 'mode' => 'generic'],
            ['id' => 'penyelesaian_job',        'cat' => 'pekerjaan', 'sub' => 'Pekerjaan Pesanan (Job Costing)', 'title' => 'Penyelesaian Pekerjaan Pesanan & HPP', 'desc' => 'Hasil akhir barang jadi/akun beban dan perhitungan HPP per unit', 'icon' => 'fas fa-check-circle', 'ic' => 'green', 'mode' => 'generic'],

            // 13. MANUFAKTUR (5)
            ['id' => 'mfg_daftar_bom',          'cat' => 'manufaktur', 'sub' => 'Formula & Rencana', 'title' => 'Daftar Formula Produksi (BOM)', 'desc' => 'Katalog Bill of Materials lengkap dengan komposisi bahan & estimasi HPP', 'icon' => 'fas fa-list-ol', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'mfg_daftar_wo',           'cat' => 'manufaktur', 'sub' => 'Perintah Kerja & Produksi', 'title' => 'Daftar & Status Perintah Kerja (WO)', 'desc' => 'Progres Work Order: qty rencana vs selesai, biaya standar vs aktual', 'icon' => 'fas fa-cogs', 'ic' => 'orange', 'mode' => 'generic'],
            ['id' => 'mfg_bahan_baku',          'cat' => 'manufaktur', 'sub' => 'Perintah Kerja & Produksi', 'title' => 'Pemakaian & Pengembalian Bahan Baku', 'desc' => 'Riwayat pengeluaran & pengembalian bahan baku ke lantai produksi (WIP)', 'icon' => 'fas fa-dolly', 'ic' => 'teal', 'mode' => 'generic'],
            ['id' => 'mfg_barang_jadi',         'cat' => 'manufaktur', 'sub' => 'Hasil & Varians Biaya', 'title' => 'Penyelesaian Barang Jadi & HPP Produksi', 'desc' => 'Daftar output barang jadi hasil produksi beserta HPP aktual per unit', 'icon' => 'fas fa-box-open', 'ic' => 'green', 'mode' => 'generic'],
            ['id' => 'mfg_varians_biaya',       'cat' => 'manufaktur', 'sub' => 'Hasil & Varians Biaya', 'title' => 'Laporan Biaya Produksi & Varians', 'desc' => 'Analisa selisih (varians) biaya produksi aktual terhadap standar BOM', 'icon' => 'fas fa-chart-bar', 'ic' => 'red', 'mode' => 'generic'],

            // 14. ASET TETAP (7)
            ['id' => 'daftar_aset_tetap',       'cat' => 'aset_tetap', 'sub' => 'Daftar & Nilai Buku Aset', 'title' => 'Daftar Aset Tetap Lengkap', 'desc' => 'Harga perolehan, akumulasi penyusutan & nilai buku seluruh aset tetap', 'icon' => 'fas fa-building', 'ic' => 'teal', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'penyusutan_komersial',    'cat' => 'aset_tetap', 'sub' => 'Penyusutan Aset Tetap', 'title' => 'Rincian Penyusutan Aset (Komersial)', 'desc' => 'Histori posting beban penyusutan bulanan per aset sesuai metode komersial', 'icon' => 'fas fa-chart-area', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'penyusutan_fiskal',       'cat' => 'aset_tetap', 'sub' => 'Penyusutan Aset Tetap', 'title' => 'Penyusutan Aset Tetap (Fiskal / Pajak)', 'desc' => 'Perhitungan penyusutan berdasarkan Kelompok Fiskal 1–4 sesuai aturan pajak', 'icon' => 'fas fa-calculator', 'ic' => 'purple', 'mode' => 'generic'],
            ['id' => 'komersial_vs_fiskal_aset','cat' => 'aset_tetap', 'sub' => 'Penyusutan Aset Tetap', 'title' => 'Perbandingan Penyusutan Komersial vs Fiskal', 'desc' => 'Analisa beda tetap/waktu penyusutan komersial vs fiskal untuk koreksi SPT', 'icon' => 'fas fa-balance-scale', 'ic' => 'orange', 'mode' => 'generic'],
            ['id' => 'aset_per_kategori_lokasi','cat' => 'aset_tetap', 'sub' => 'Pengelompokan Aset', 'title' => 'Aset Tetap per Kategori & Lokasi', 'desc' => 'Rekap jumlah unit & nilai perolehan aset per kategori dan cabang/lokasi', 'icon' => 'fas fa-map-marker-alt', 'ic' => 'green', 'mode' => 'generic', 'date_mode' => 'as_of'],
            ['id' => 'histori_perubahan_aset',  'cat' => 'aset_tetap', 'sub' => 'Perubahan & Disposisi', 'title' => 'Histori Perubahan & Mutasi Lokasi Aset', 'desc' => 'Catatan revaluasi, kapitalisasi nilai & perpindahan lokasi/PIC aset', 'icon' => 'fas fa-exchange-alt', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'disposisi_aset',          'cat' => 'aset_tetap', 'sub' => 'Perubahan & Disposisi', 'title' => 'Laporan Disposisi / Pelepasan Aset', 'desc' => 'Daftar aset tetap yang dijual/dihapusbukukan beserta laba/rugi pelepasan', 'icon' => 'fas fa-trash-restore', 'ic' => 'red', 'mode' => 'generic'],

            // 15. PAJAK (7)
            ['id' => 'pajak_keluaran_rincian',  'cat' => 'pajak', 'sub' => 'PPN & Coretax', 'title' => 'Rincian Faktur Pajak Keluaran', 'desc' => 'Daftar faktur pajak keluaran per kode transaksi 01–08, DPP & PPN Coretax', 'icon' => 'fas fa-file-code', 'ic' => 'purple', 'mode' => 'generic'],
            ['id' => 'pajak_masukan_rincian',   'cat' => 'pajak', 'sub' => 'PPN & Coretax', 'title' => 'Rincian Faktur Pajak Masukan (Lokal & PIB)', 'desc' => 'Daftar PPN masukan dapat dikreditkan vs tidak dapat dikreditkan & PIB impor', 'icon' => 'fas fa-file-import', 'ic' => 'blue', 'mode' => 'generic'],
            ['id' => 'rekap_spt_masa_ppn',      'cat' => 'pajak', 'sub' => 'PPN & Coretax', 'title' => 'Rekapitulasi SPT Masa PPN', 'desc' => 'Sandingan PPN Keluaran vs PPN Masukan per masa pajak (Kurang/Lebih Bayar)', 'icon' => 'fas fa-file-contract', 'ic' => 'teal', 'mode' => 'generic'],
            ['id' => 'rekonsiliasi_ppn_gl',     'cat' => 'pajak', 'sub' => 'PPN & Coretax', 'title' => 'Rekonsiliasi PPN Buku Besar vs Faktur Pajak', 'desc' => 'Pencocokan saldo PPN Keluaran/Masukan di GL terhadap daftar Faktur Pajak', 'icon' => 'fas fa-check-double', 'ic' => 'green', 'mode' => 'generic'],
            ['id' => 'daftar_pph_potput',       'cat' => 'pajak', 'sub' => 'PPh & e-Bupot', 'title' => 'Daftar Bukti Potong PPh (21/22/23/4(2))', 'desc' => 'Rekap seluruh transaksi pemotongan & pemungutan PPh beserta status lapor', 'icon' => 'fas fa-percent', 'ic' => 'orange', 'mode' => 'generic'],
            ['id' => 'real_omset_ppn_fiskal',   'cat' => 'pajak', 'sub' => 'Fiskal & SPT Badan', 'title' => 'Real Omset, Real PPN & Cost Fiskal', 'desc' => 'Rekonsiliasi omset PPN/Non-PPN, PPN Net & klasifikasi biaya fiskal A4', 'icon' => 'fas fa-receipt', 'ic' => 'red', 'mode' => 'generic'],
            ['id' => 'rekonsiliasi_fiskal_1771','cat' => 'pajak', 'sub' => 'Fiskal & SPT Badan', 'title' => 'Kertas Kerja Rekonsiliasi Fiskal (SPT 1771)', 'desc' => 'Laba Komersial + Koreksi Fiskal Positif/Negatif → Estimasi PPh Badan (22%)', 'icon' => 'fas fa-landmark', 'ic' => 'purple', 'mode' => 'generic'],
        ];
    }

    /* ==================== UNIFIED REPORT EXECUTOR ==================== */

    public function runReport($reportId, array $p, $mdReports)
    {
        $rep    = strtolower(trim((string) $reportId));
        $dari   = trim((string) ($p['tgl_dari'] ?? '')) ?: date('Y-01-01');
        $sampai = trim((string) ($p['tgl_sampai'] ?? '')) ?: date('Y-m-d');
        $asOf   = trim((string) ($p['as_of'] ?? '')) ?: $sampai;
        $tahun  = (int) date('Y', strtotime($sampai));
        $idDiv  = (int) ($p['id_divisi'] ?? 0);
        $idGdg  = (int) ($p['id_gudang'] ?? 0);
        $zero   = !empty($p['include_zero']);

        $fmtPeriod = function ($d1, $d2) { return 'Dari ' . date('d M Y', strtotime($d1)) . ' s/d ' . date('d M Y', strtotime($d2)); };
        $fmtAsOf   = function ($d) { return 'Per Tgl. ' . date('d M Y', strtotime($d)); };

        $out = [
            'report_id'    => $rep,
            'title'        => ucwords(str_replace('_', ' ', $rep)),
            'period_label' => $fmtPeriod($dari, $sampai),
            'meta'         => 'Mata Uang : Indonesian Rupiah',
            'orientation'  => 'landscape',
            'columns'      => [],
            'rows'         => [],
            'totals'       => [],
            'summary'      => [],
        ];

        switch ($rep) {
            /* ---------- 1. KEUANGAN ---------- */
            case 'laba_rugi_multi_periode':
                $d = $mdReports->getLabaRugiBulanan($tahun);
                $out['title'] = "Laba/Rugi Multi Periode (12 Bulan) — Tahun {$tahun}";
                $out['period_label'] = "Januari s/d Desember {$tahun}";
                $mNames = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
                $cols = [['key' => 'komp', 'label' => 'Komponen Laba/Rugi', 'type' => 'text']];
                foreach ($mNames as $mi => $mn) $cols[] = ['key' => 'm' . $mi, 'label' => $mn, 'type' => 'num'];
                $cols[] = ['key' => 'ytd', 'label' => 'TOTAL YTD', 'type' => 'num'];
                $out['columns'] = $cols;
                foreach (['pendapatan' => 'Pendapatan', 'hpp' => 'HPP', 'laba_kotor' => 'LABA KOTOR', 'beban' => 'Beban Operasional', 'laba_bersih' => 'LABA BERSIH'] as $k => $lbl) {
                    $row = ['komp' => $lbl, '_row_type' => in_array($k, ['laba_kotor', 'laba_bersih'], true) ? 'subtotal' : 'data'];
                    for ($i = 1; $i <= 12; $i++) $row['m' . $i] = (float) ($d['months'][$i][$k] ?? 0);
                    $row['ytd'] = (float) ($d['ytd'][$k] ?? 0);
                    $out['rows'][] = $row;
                }
                break;

            case 'laba_rugi_perbandingan':
                $d = $mdReports->getLabaRugiComparative($dari, $sampai, 'YOY', $idDiv);
                $out['title'] = 'Laba/Rugi Perbandingan Periode (YoY)';
                $out['orientation'] = 'portrait';
                $out['meta'] = 'Pembanding : ' . ($d['compare_label'] ?? 'Tahun Lalu') . ' | Mata Uang : IDR';
                $out['columns'] = [
                    ['key' => 'kode', 'label' => 'Kode', 'type' => 'text'],
                    ['key' => 'nama', 'label' => 'Nama Akun', 'type' => 'text'],
                    ['key' => 'curr', 'label' => 'Periode Ini', 'type' => 'num'],
                    ['key' => 'prev', 'label' => 'Tahun Lalu', 'type' => 'num'],
                    ['key' => 'diff', 'label' => 'Selisih (Rp)', 'type' => 'num'],
                    ['key' => 'pct',  'label' => 'Selisih %', 'type' => 'pct'],
                ];
                foreach (['pendapatan' => 'PENDAPATAN', 'hpp' => 'HPP', 'beban_operasional' => 'BEBAN OPERASIONAL', 'pendapatan_lain' => 'PENDAPATAN LAIN', 'beban_lain' => 'BEBAN LAIN'] as $sk => $sl) {
                    $out['rows'][] = ['kode' => '', 'nama' => $sl, '_row_type' => 'section'];
                    foreach (($d['sections'][$sk] ?? []) as $it) {
                        $out['rows'][] = ['kode' => $it['kode_akun'], 'nama' => $it['nama_akun'], 'curr' => $it['nilai'], 'prev' => $it['nilai_prev'], 'diff' => $it['selisih'], 'pct' => $it['pct'], '_id_coa' => $it['id_coa'] ?? 0];
                    }
                }
                $sm = $d['summary']['laba_bersih'] ?? ['curr' => $d['laba_bersih'], 'prev' => 0, 'selisih' => 0, 'pct' => 0];
                $out['rows'][] = ['kode' => '', 'nama' => 'LABA / (RUGI) BERSIH', 'curr' => $sm['curr'], 'prev' => $sm['prev'], 'diff' => $sm['selisih'], 'pct' => $sm['pct'], '_row_type' => 'total'];
                break;

            case 'laba_rugi_anggaran':
            case 'anggaran_cabang':
                $this->load->model('Md_acc_company', 'md_acc_company');
                $d = $this->md_acc_company->getBudgetVsActual($tahun, (int) date('n', strtotime($dari)), (int) date('n', strtotime($sampai)), $idDiv);
                $out['title'] = $rep === 'anggaran_cabang' ? 'Anggaran vs Aktual per Cabang' : 'Laba/Rugi Anggaran vs Aktual';
                $out['orientation'] = 'portrait';
                $out['columns'] = [
                    ['key' => 'kode_akun', 'label' => 'Kode', 'type' => 'text'],
                    ['key' => 'nama_akun', 'label' => 'Nama Akun', 'type' => 'text'],
                    ['key' => 'tipe_akun', 'label' => 'Tipe', 'type' => 'badge'],
                    ['key' => 'budget_idr', 'label' => 'Anggaran (IDR)', 'type' => 'num'],
                    ['key' => 'actual_idr', 'label' => 'Aktual GL (IDR)', 'type' => 'num'],
                    ['key' => 'variance_idr', 'label' => 'Selisih (IDR)', 'type' => 'num'],
                    ['key' => 'realisasi_pct', 'label' => 'Realisasi %', 'type' => 'pct'],
                    ['key' => 'status_varians', 'label' => 'Status', 'type' => 'badge'],
                ];
                $out['rows']   = $d['rows'];
                $pnlS          = $d['pnl_summary'] ?? null;
                if ($pnlS) {
                    $out['rows'][] = [
                        'kode_akun'      => '',
                        'nama_akun'      => 'ESTIMASI LABA BERSIH (ANGGARAN vs AKTUAL)',
                        'tipe_akun'      => 'SUMMARY',
                        'budget_idr'     => $pnlS['laba_bersih_budget'],
                        'actual_idr'     => $pnlS['laba_bersih_actual'],
                        'variance_idr'   => $pnlS['laba_bersih_variance'],
                        'realisasi_pct'  => $pnlS['laba_bersih_budget'] != 0 ? round(($pnlS['laba_bersih_actual'] / $pnlS['laba_bersih_budget']) * 100, 1) : 0.0,
                        'status_varians' => $pnlS['laba_bersih_variance'] >= 0 ? 'FAVORABLE' : 'UNFAVORABLE',
                        '_row_type'      => 'total',
                    ];
                }
                $out['totals'] = ['nama_akun' => 'TOTAL', 'budget_idr' => $d['totals']['budget_idr'], 'actual_idr' => $d['totals']['actual_idr'], 'variance_idr' => $d['totals']['variance_idr']];
                break;

            case 'neraca_standar':
                $d = $mdReports->getNeraca($asOf);
                $out['title'] = 'Neraca (Standar / Stafel)';
                $out['period_label'] = $fmtAsOf($asOf);
                $out['orientation'] = 'portrait';
                $out['columns'] = [
                    ['key' => 'kode', 'label' => 'Kode Akun', 'type' => 'text'],
                    ['key' => 'nama', 'label' => 'Nama Akun', 'type' => 'text'],
                    ['key' => 'nilai', 'label' => 'Saldo (IDR)', 'type' => 'num'],
                ];
                foreach (['aset_lancar' => 'ASET LANCAR', 'aset_tidak_lancar' => 'ASET TIDAK LANCAR', 'liabilitas_pendek' => 'LIABILITAS JANGKA PENDEK', 'liabilitas_panjang' => 'LIABILITAS JANGKA PANJANG', 'ekuitas' => 'EKUITAS'] as $k => $lbl) {
                    $out['rows'][] = ['kode' => '', 'nama' => $lbl, '_row_type' => 'section'];
                    foreach (($d['sections'][$k] ?? []) as $it) {
                        $out['rows'][] = ['kode' => $it['kode_akun'], 'nama' => $it['nama_akun'], 'nilai' => $it['nilai'], '_id_coa' => $it['id_coa'] ?? 0];
                    }
                }
                $out['rows'][] = ['kode' => '', 'nama' => 'TOTAL ASET', 'nilai' => $d['total_aset'], '_row_type' => 'subtotal'];
                $out['rows'][] = ['kode' => '', 'nama' => 'TOTAL LIABILITAS & EKUITAS', 'nilai' => $d['total_liabilitas_ekuitas'], '_row_type' => 'total'];
                break;

            case 'neraca_perbandingan':
                $d = $mdReports->getNeracaComparative($asOf, 'YOY');
                $out['title'] = 'Neraca Perbandingan Periode (YoY)';
                $out['period_label'] = $fmtAsOf($asOf) . ' vs ' . ($d['prev_as_of'] ?? '');
                $out['orientation'] = 'portrait';
                $out['columns'] = [
                    ['key' => 'kode', 'label' => 'Kode', 'type' => 'text'],
                    ['key' => 'nama', 'label' => 'Nama Akun', 'type' => 'text'],
                    ['key' => 'curr', 'label' => 'Per ' . $asOf, 'type' => 'num'],
                    ['key' => 'prev', 'label' => 'Pembanding', 'type' => 'num'],
                    ['key' => 'diff', 'label' => 'Selisih (Rp)', 'type' => 'num'],
                    ['key' => 'pct',  'label' => '%', 'type' => 'pct'],
                ];
                foreach (['aset_lancar' => 'ASET LANCAR', 'aset_tidak_lancar' => 'ASET TIDAK LANCAR', 'liabilitas_pendek' => 'LIABILITAS PENDEK', 'liabilitas_panjang' => 'LIABILITAS PANJANG', 'ekuitas' => 'EKUITAS'] as $k => $lbl) {
                    $out['rows'][] = ['kode' => '', 'nama' => $lbl, '_row_type' => 'section'];
                    foreach (($d['sections'][$k] ?? []) as $it) {
                        $out['rows'][] = ['kode' => $it['kode_akun'], 'nama' => $it['nama_akun'], 'curr' => $it['nilai'], 'prev' => $it['nilai_prev'], 'diff' => $it['selisih'], 'pct' => $it['pct'], '_id_coa' => $it['id_coa'] ?? 0];
                    }
                }
                $sa = $d['summary']['total_aset'] ?? ['curr' => $d['total_aset'], 'prev' => 0, 'selisih' => 0, 'pct' => 0];
                $out['rows'][] = ['kode' => '', 'nama' => 'TOTAL ASET', 'curr' => $sa['curr'], 'prev' => $sa['prev'], 'diff' => $sa['selisih'], 'pct' => $sa['pct'], '_row_type' => 'total'];
                break;

            case 'arus_kas_tak_langsung':
            case 'arus_kas_langsung':
                $d = ($rep === 'arus_kas_tak_langsung')
                    ? $mdReports->getArusKasTakLangsung($dari, $sampai)
                    : $mdReports->getArusKas($dari, $sampai);
                $out['title'] = $rep === 'arus_kas_langsung'
                    ? 'Laporan Arus Kas (Metode Langsung — PSAK 2)'
                    : 'Laporan Arus Kas (Metode Tak Langsung — PSAK 2)';
                $out['orientation'] = 'portrait';
                $out['columns'] = [
                    ['key' => 'uraian', 'label' => 'Uraian Aktivitas Arus Kas', 'type' => 'text'],
                    ['key' => 'nilai',  'label' => 'Jumlah (IDR)', 'type' => 'num'],
                ];
                foreach (['operasi' => ['I. AKTIVITAS OPERASI', $d['net_operasi']], 'investasi' => ['II. AKTIVITAS INVESTASI', $d['net_investasi']], 'pendanaan' => ['III. AKTIVITAS PENDANAAN', $d['net_pendanaan']]] as $k => $meta) {
                    $out['rows'][] = ['uraian' => $meta[0], '_row_type' => 'section'];
                    foreach (($d['sections'][$k] ?? []) as $it) {
                        $out['rows'][] = ['uraian' => '  ' . $it['label'], 'nilai' => $it['nilai']];
                    }
                    $out['rows'][] = ['uraian' => 'Arus Kas Bersih ' . $meta[0], 'nilai' => $meta[1], '_row_type' => 'subtotal'];
                }
                if (abs((float) ($d['efek_kurs'] ?? 0)) > 0.009) {
                    $out['rows'][] = ['uraian' => 'Efek Perubahan Kurs Valas pada Kas & Bank (PSAK 2)', 'nilai' => (float) $d['efek_kurs']];
                }
                $out['rows'][] = ['uraian' => 'Kenaikan / (Penurunan) Bersih Kas & Bank', 'nilai' => $d['net_change'], '_row_type' => 'subtotal'];
                $out['rows'][] = ['uraian' => 'Saldo Kas & Setara Kas Awal Periode', 'nilai' => $d['opening_cash']];
                $out['rows'][] = ['uraian' => 'SALDO KAS & SETARA KAS AKHIR PERIODE', 'nilai' => $d['closing_cash'], '_row_type' => 'total'];
                break;

            case 'perubahan_ekuitas':
                $d = $mdReports->getPerubahanEkuitas($tahun);
                $out['title'] = "Laporan Perubahan Ekuitas — Tahun {$tahun}";
                $out['period_label'] = "Tahun Buku {$tahun}";
                $out['orientation'] = 'portrait';
                $out['columns'] = [['key' => 'uraian', 'label' => 'Komponen Perubahan Ekuitas', 'type' => 'text'], ['key' => 'nilai', 'label' => 'Nilai (IDR)', 'type' => 'num']];
                $out['rows'] = [
                    ['uraian' => 'Saldo Ekuitas Awal Tahun (1 Jan ' . $tahun . ')', 'nilai' => $d['saldo_awal']],
                    ['uraian' => 'Setoran / (Penarikan) Modal Tahun Berjalan', 'nilai' => $d['mutasi_modal']],
                    ['uraian' => 'Laba / (Rugi) Bersih Tahun Berjalan', 'nilai' => $d['laba_bersih']],
                    ['uraian' => 'SALDO EKUITAS AKHIR TAHUN', 'nilai' => $d['saldo_akhir'], '_row_type' => 'total'],
                ];
                break;

            case 'rasio_keuangan':
                $d = $mdReports->getFinancialRatios($dari, $sampai, $idDiv);
                $out['title'] = 'Laporan Rasio & Kesehatan Keuangan (Grade ' . ($d['grade'] ?? '-') . ' | Skor ' . ($d['health_score'] ?? 0) . ')';
                $out['orientation'] = 'portrait';
                $out['columns'] = [
                    ['key' => 'kategori', 'label' => 'Kategori', 'type' => 'text'],
                    ['key' => 'nama', 'label' => 'Indikator Rasio', 'type' => 'text'],
                    ['key' => 'nilai_fmt', 'label' => 'Nilai', 'type' => 'text'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                    ['key' => 'keterangan', 'label' => 'Interpretasi', 'type' => 'text'],
                ];
                foreach (($d['ratios'] ?? []) as $r) {
                    $vf = '-';
                    if ($r['nilai'] !== null) {
                        if ($r['format'] === 'x') $vf = number_format((float) $r['nilai'], 2, ',', '.') . 'x';
                        elseif ($r['format'] === '%') $vf = number_format((float) $r['nilai'], 2, ',', '.') . '%';
                        elseif ($r['format'] === 'hari') $vf = round((float) $r['nilai']) . ' hari';
                        else $vf = 'Rp ' . number_format((float) $r['nilai'], 0, ',', '.');
                    }
                    $out['rows'][] = ['kategori' => $r['kategori'], 'nama' => $r['nama'], 'nilai_fmt' => $vf, 'status' => $r['status'], 'keterangan' => $r['keterangan']];
                }
                break;

            case 'audit_health_check':
                $d = $mdReports->getPreClosingHealthCheck($asOf);
                $out['title'] = 'Audit & Pre-Closing Health Check';
                $out['period_label'] = $fmtAsOf($asOf);
                $out['orientation'] = 'portrait';
                $out['columns'] = [
                    ['key' => 'label', 'label' => 'Pemeriksaan Audit', 'type' => 'text'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                    ['key' => 'detail', 'label' => 'Temuan / Keterangan', 'type' => 'text'],
                ];
                foreach (($d['checks'] ?? []) as $ch) {
                    $out['rows'][] = [
                        'label'  => $ch['judul'] ?? ($ch['label'] ?? '-'),
                        'status' => $ch['severity'] ?? ($ch['status'] ?? 'INFO'),
                        'detail' => $ch['pesan'] ?? ($ch['detail'] ?? ($ch['message'] ?? '-')),
                    ];
                }
                break;

            /* ---------- 2. PUSAT LABA & BIAYA ---------- */
            case 'laba_rugi_departemen':
                $out['title'] = 'Laba/Rugi per Departemen';
                $out['columns'] = [
                    ['key' => 'nama', 'label' => 'Departemen', 'type' => 'text'],
                    ['key' => 'pend', 'label' => 'Pendapatan', 'type' => 'num'],
                    ['key' => 'hpp',  'label' => 'HPP', 'type' => 'num'],
                    ['key' => 'beban','label' => 'Beban Ops', 'type' => 'num'],
                    ['key' => 'laba', 'label' => 'Laba Bersih', 'type' => 'num'],
                ];
                if ($this->_colExists('acc_jurnal_detail', 'id_departemen') && $this->_tableExists('acc_departemen')) {
                    $rows = $this->db->select("COALESCE(dp.nama_departemen, 'Umum / Tanpa Departemen') AS nama,
                        SUM(CASE WHEN c.tipe_akun IN ('PENDAPATAN','PENDAPATAN_LAIN') THEN jd.kredit_idr - jd.debit_idr ELSE 0 END) AS pend,
                        SUM(CASE WHEN c.tipe_akun = 'HPP' THEN jd.debit_idr - jd.kredit_idr ELSE 0 END) AS hpp,
                        SUM(CASE WHEN c.tipe_akun IN ('BEBAN','BEBAN_LAIN') THEN jd.debit_idr - jd.kredit_idr ELSE 0 END) AS beban", false)
                        ->from('acc_jurnal_detail jd')
                        ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
                        ->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
                        ->join('acc_departemen dp', 'dp.id = jd.id_departemen', 'left')
                        ->where('jh.status', 'POSTED')->where('c.kategori_laporan', 'LABA_RUGI')
                        ->where('jh.tgl_jurnal >=', $dari)->where('jh.tgl_jurnal <=', $sampai)
                        ->group_by('dp.nama_departemen')->get()->result_array();
                    $tp = $th = $tb = $tl = 0.0;
                    foreach ($rows as $r) {
                        $lb = round((float) $r['pend'] - (float) $r['hpp'] - (float) $r['beban'], 2);
                        $r['laba'] = $lb; $out['rows'][] = $r;
                        $tp += (float) $r['pend']; $th += (float) $r['hpp']; $tb += (float) $r['beban']; $tl += $lb;
                    }
                    $out['totals'] = ['nama' => 'TOTAL', 'pend' => $tp, 'hpp' => $th, 'beban' => $tb, 'laba' => $tl];
                }
                break;

            case 'laba_rugi_proyek':
                $this->load->model('Md_acc_company', 'md_acc_company');
                $out['title'] = 'Laba/Rugi per Proyek';
                $out['columns'] = [
                    ['key' => 'kode', 'label' => 'Kode', 'type' => 'text'],
                    ['key' => 'nama', 'label' => 'Nama Proyek', 'type' => 'text'],
                    ['key' => 'pel',  'label' => 'Pelanggan', 'type' => 'text'],
                    ['key' => 'kontrak', 'label' => 'Nilai Kontrak', 'type' => 'num'],
                    ['key' => 'rev',  'label' => 'Realisasi Pendapatan', 'type' => 'num'],
                    ['key' => 'exp',  'label' => 'Realisasi Biaya', 'type' => 'num'],
                    ['key' => 'laba', 'label' => 'Laba Proyek', 'type' => 'num'],
                    ['key' => 'status','label' => 'Status', 'type' => 'badge'],
                ];
                $tk = $tr = $te = $tl = 0.0;
                foreach ($this->md_acc_company->getProyekList('', $dari, $sampai) as $pr) {
                    $out['rows'][] = ['kode' => $pr->kode_proyek, 'nama' => $pr->nama_proyek, 'pel' => $pr->nama_pelanggan ?: '-', 'kontrak' => (float) $pr->nilai_kontrak_idr, 'rev' => (float) $pr->realisasi_pendapatan, 'exp' => (float) $pr->realisasi_biaya, 'laba' => (float) $pr->laba_proyek, 'status' => $pr->status];
                    $tk += (float) $pr->nilai_kontrak_idr; $tr += (float) $pr->realisasi_pendapatan; $te += (float) $pr->realisasi_biaya; $tl += (float) $pr->laba_proyek;
                }
                $out['totals'] = ['nama' => 'TOTAL', 'kontrak' => $tk, 'rev' => $tr, 'exp' => $te, 'laba' => $tl];
                break;

            case 'rincian_biaya_cabang':
                $out['title'] = 'Rincian Beban per Cabang / Divisi';
                $out['columns'] = [
                    ['key' => 'cabang', 'label' => 'Cabang / Divisi', 'type' => 'text'],
                    ['key' => 'kode', 'label' => 'Kode Akun', 'type' => 'text'],
                    ['key' => 'nama', 'label' => 'Nama Akun Beban', 'type' => 'text'],
                    ['key' => 'nilai', 'label' => 'Total Beban (IDR)', 'type' => 'num'],
                ];
                $hasDiv = $this->_colExists('acc_jurnal_detail', 'id_divisi') && $this->_tableExists('acc_divisi');
                $selDiv = $hasDiv ? "COALESCE(dv.nama_divisi, 'Kantor Pusat') AS cabang" : "'Kantor Pusat' AS cabang";
                $this->db->select("{$selDiv}, c.kode_akun AS kode, c.nama_akun AS nama, SUM(jd.debit_idr - jd.kredit_idr) AS nilai", false)
                    ->from('acc_jurnal_detail jd')->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')->join('acc_coa c', 'c.id = jd.id_coa', 'inner');
                if ($hasDiv) $this->db->join('acc_divisi dv', 'dv.id = jd.id_divisi', 'left');
                $rows = $this->db->where('jh.status', 'POSTED')->where_in('c.tipe_akun', ['BEBAN', 'BEBAN_LAIN'])
                    ->where('jh.tgl_jurnal >=', $dari)->where('jh.tgl_jurnal <=', $sampai)
                    ->group_by(($hasDiv ? 'dv.nama_divisi, ' : '') . 'c.kode_akun, c.nama_akun')->order_by('cabang', 'ASC')->order_by('c.kode_akun', 'ASC')->get()->result_array();
                $tot = 0.0;
                foreach ($rows as $r) { $out['rows'][] = $r; $tot += (float) $r['nilai']; }
                $out['totals'] = ['nama' => 'TOTAL BEBAN', 'nilai' => $tot];
                break;

            /* ---------- 3. BUKU BESAR ---------- */
            case 'ringkasan_buku_besar':
                $d = $mdReports->getNeracaPercobaan($dari, $sampai, $zero);
                $out['title'] = 'Ringkasan Buku Besar (Account Summary)';
                $out['columns'] = [
                    ['key' => 'kode_akun', 'label' => 'Kode Akun', 'type' => 'text'],
                    ['key' => 'nama_akun', 'label' => 'Nama Akun', 'type' => 'text'],
                    ['key' => 'awal', 'label' => 'Saldo Awal', 'type' => 'num'],
                    ['key' => 'mut_dr', 'label' => 'Total Debit', 'type' => 'num'],
                    ['key' => 'mut_cr', 'label' => 'Total Kredit', 'type' => 'num'],
                    ['key' => 'akhir', 'label' => 'Saldo Akhir', 'type' => 'num'],
                ];
                $td = $tc = 0.0;
                foreach (($d['rows'] ?? []) as $r) {
                    $out['rows'][] = ['kode_akun' => $r['kode_akun'], 'nama_akun' => $r['nama_akun'], 'awal' => round($r['awal_dr'] - $r['awal_cr'], 2), 'mut_dr' => $r['mut_dr'], 'mut_cr' => $r['mut_cr'], 'akhir' => round($r['akhir_dr'] - $r['akhir_cr'], 2)];
                    $td += (float) $r['mut_dr']; $tc += (float) $r['mut_cr'];
                }
                $out['totals'] = ['nama_akun' => 'TOTAL MUTASI', 'mut_dr' => $td, 'mut_cr' => $tc];
                break;

            case 'keseluruhan_jurnal':
            case 'daftar_jurnal_umum':
                $isManual = ($rep === 'daftar_jurnal_umum');
                $out['title'] = $isManual ? 'Daftar Jurnal Umum (Manual & Penyesuaian)' : 'Keseluruhan Jurnal (All Journals)';
                $out['columns'] = [
                    ['key' => 'tgl_jurnal', 'label' => 'Tanggal', 'type' => 'date'],
                    ['key' => 'no_jurnal', 'label' => 'No. Jurnal', 'type' => 'text'],
                    ['key' => 'sumber_modul', 'label' => 'Modul', 'type' => 'badge'],
                    ['key' => 'akun', 'label' => 'Akun Perkiraan', 'type' => 'text'],
                    ['key' => 'keterangan', 'label' => 'Keterangan', 'type' => 'text'],
                    ['key' => 'debit_idr', 'label' => 'Debit (IDR)', 'type' => 'num'],
                    ['key' => 'kredit_idr', 'label' => 'Kredit (IDR)', 'type' => 'num'],
                ];
                $this->db->select("jh.tgl_jurnal, jh.no_jurnal, jh.sumber_modul, CONCAT(c.kode_akun, ' - ', c.nama_akun) AS akun, COALESCE(NULLIF(jd.keterangan,''), jh.deskripsi, '-') AS keterangan, jd.debit_idr, jd.kredit_idr", false)
                    ->from('acc_jurnal_detail jd')->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')->join('acc_coa c', 'c.id = jd.id_coa', 'inner')
                    ->where('jh.status', 'POSTED')->where('jh.tgl_jurnal >=', $dari)->where('jh.tgl_jurnal <=', $sampai);
                if ($isManual) $this->db->where('jh.is_auto', 0);
                $rows = $this->db->order_by('jh.tgl_jurnal', 'ASC')->order_by('jh.id', 'ASC')->order_by('jd.line_no', 'ASC')->limit(1000)->get()->result_array();
                $td = $tc = 0.0;
                foreach ($rows as $r) { $out['rows'][] = $r; $td += (float) $r['debit_idr']; $tc += (float) $r['kredit_idr']; }
                $out['totals'] = ['keterangan' => 'TOTAL (' . count($rows) . ' baris)', 'debit_idr' => $td, 'kredit_idr' => $tc];
                break;

            case 'daftar_coa':
                $out['title'] = 'Daftar Akun Perkiraan (Chart of Accounts)';
                $out['period_label'] = $fmtAsOf($asOf);
                $out['orientation'] = 'portrait';
                $out['columns'] = [
                    ['key' => 'kode_akun', 'label' => 'Kode Akun', 'type' => 'text'],
                    ['key' => 'nama_akun', 'label' => 'Nama Akun', 'type' => 'text'],
                    ['key' => 'tipe_akun', 'label' => 'Tipe Akun', 'type' => 'badge'],
                    ['key' => 'saldo_normal', 'label' => 'Normal', 'type' => 'text'],
                    ['key' => 'saldo_idr', 'label' => 'Saldo s/d Tanggal (IDR)', 'type' => 'num'],
                ];
                $rows = $this->db->select("c.id, c.parent_id, c.is_header, c.is_active, c.kode_akun, c.nama_akun, c.tipe_akun, c.saldo_normal,
                    COALESCE((SELECT SUM(CASE WHEN c.saldo_normal IN ('D','DEBIT') THEN jd.debit_idr - jd.kredit_idr ELSE jd.kredit_idr - jd.debit_idr END)
                              FROM acc_jurnal_detail jd INNER JOIN acc_jurnal_header jh ON jh.id=jd.id_jurnal
                              WHERE jd.id_coa = c.id AND jh.status='POSTED' AND jh.tgl_jurnal <= " . $this->db->escape($asOf) . "), 0) AS saldo_idr", false)
                    ->from('acc_coa c')->order_by('c.kode_akun', 'ASC')->get()->result_array();
                $byId = [];
                foreach ($rows as $idx => $r) {
                    $rows[$idx]['saldo_idr'] = round((float) $r['saldo_idr'], 2);
                    $byId[(int) $r['id']] = $idx;
                }
                foreach ($rows as $r) {
                    if ((int) $r['is_header'] === 1 || abs((float) $r['saldo_idr']) <= 0.009) {
                        continue;
                    }
                    $pid = (int) ($r['parent_id'] ?? 0);
                    $guard = 0;
                    while ($pid > 0 && isset($byId[$pid]) && $guard++ < 15) {
                        $pIdx = $byId[$pid];
                        $sameSign = ($rows[$pIdx]['saldo_normal'] === $r['saldo_normal']);
                        $rows[$pIdx]['saldo_idr'] = round($rows[$pIdx]['saldo_idr'] + ($sameSign ? (float) $r['saldo_idr'] : -(float) $r['saldo_idr']), 2);
                        $pid = (int) ($rows[$pIdx]['parent_id'] ?? 0);
                    }
                }
                foreach ($rows as $r) {
                    if ((int) $r['is_active'] === 0 && abs((float) $r['saldo_idr']) <= 0.009) {
                        continue;
                    }
                    $r['_id_coa'] = (int) $r['id'];
                    $out['rows'][] = $r;
                }
                break;

            case 'rincian_beban':
            case 'beban_belum_dibayar':
                $onlyUnpaid = ($rep === 'beban_belum_dibayar');
                $out['title'] = $onlyUnpaid ? 'Daftar Beban Belum Dibayar (Hutang Beban)' : 'Rincian Pencatatan Beban';
                $out['columns'] = [
                    ['key' => 'no_beban', 'label' => 'No. Beban', 'type' => 'text'],
                    ['key' => 'tgl_beban', 'label' => 'Tanggal', 'type' => 'date'],
                    ['key' => 'tgl_jatuh_tempo', 'label' => 'Jatuh Tempo', 'type' => 'date'],
                    ['key' => 'keterangan', 'label' => 'Keterangan', 'type' => 'text'],
                    ['key' => 'total_idr', 'label' => 'Total Beban', 'type' => 'num'],
                    ['key' => 'total_dibayar_idr', 'label' => 'Dibayar', 'type' => 'num'],
                    ['key' => 'sisa_idr', 'label' => 'Sisa Hutang', 'type' => 'num'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ];
                if ($this->_tableExists('acc_pencatatan_beban')) {
                    $this->db->from('acc_pencatatan_beban')->where('status !=', 'VOID');
                    if ($onlyUnpaid) $this->db->where_in('status', ['POSTED', 'PARTIAL']);
                    else $this->db->where('tgl_beban >=', $dari)->where('tgl_beban <=', $sampai);
                    $rows = $this->db->order_by('tgl_beban', 'DESC')->get()->result_array();
                    $tt = $tb = $ts = 0.0;
                    foreach ($rows as $r) {
                        $r['sisa_idr'] = round((float) $r['total_idr'] - (float) $r['total_dibayar_idr'], 2);
                        $out['rows'][] = $r; $tt += (float) $r['total_idr']; $tb += (float) $r['total_dibayar_idr']; $ts += $r['sisa_idr'];
                    }
                    $out['totals'] = ['keterangan' => 'TOTAL', 'total_idr' => $tt, 'total_dibayar_idr' => $tb, 'sisa_idr' => $ts];
                }
                break;

            case 'selisih_kurs':
                $out['title'] = 'Laporan Laba/Rugi Selisih Kurs & Revaluasi Valas';
                $out['columns'] = [
                    ['key' => 'no_dokumen', 'label' => 'No. Dokumen', 'type' => 'text'],
                    ['key' => 'tgl_revaluasi', 'label' => 'Tanggal', 'type' => 'date'],
                    ['key' => 'total_laba_unreal_idr', 'label' => 'Laba Kurs Unrealized', 'type' => 'num'],
                    ['key' => 'total_rugi_unreal_idr', 'label' => 'Rugi Kurs Unrealized', 'type' => 'num'],
                    ['key' => 'net_selisih_idr', 'label' => 'Net Selisih Kurs', 'type' => 'num'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ];
                if ($this->_tableExists('acc_revaluasi_kurs')) {
                    $rows = $this->db->where('tgl_revaluasi >=', $dari)->where('tgl_revaluasi <=', $sampai)->order_by('tgl_revaluasi', 'DESC')->get('acc_revaluasi_kurs')->result_array();
                    $tl = $tr = $tn = 0.0;
                    foreach ($rows as $r) { $out['rows'][] = $r; $tl += (float) $r['total_laba_unreal_idr']; $tr += (float) $r['total_rugi_unreal_idr']; $tn += (float) $r['net_selisih_idr']; }
                    $out['totals'] = ['no_dokumen' => 'TOTAL', 'total_laba_unreal_idr' => $tl, 'total_rugi_unreal_idr' => $tr, 'net_selisih_idr' => $tn];
                }
                break;

            case 'ringkasan_gaji':
                $out['title'] = 'Ringkasan Auto-Jurnal Gaji (Payroll Posting)';
                $out['columns'] = [
                    ['key' => 'no_dokumen', 'label' => 'No. Dokumen', 'type' => 'text'],
                    ['key' => 'periode', 'label' => 'Periode', 'type' => 'text'],
                    ['key' => 'jml_karyawan', 'label' => 'Karyawan', 'type' => 'qty'],
                    ['key' => 'total_bruto_idr', 'label' => 'Gaji Bruto', 'type' => 'num'],
                    ['key' => 'total_pph21_idr', 'label' => 'Pot. PPh 21', 'type' => 'num'],
                    ['key' => 'total_netto_idr', 'label' => 'Netto Dibayar', 'type' => 'num'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ];
                if ($this->_tableExists('acc_payroll_posting')) {
                    $rows = $this->db->select("COALESCE(jh.no_jurnal, CONCAT('PAY-', p.tahun, '-', LPAD(p.bulan, 2, '0'))) AS no_dokumen, p.tahun, p.bulan, p.jumlah_karyawan AS jml_karyawan, p.total_bruto_idr, p.total_pph21_idr, p.total_gaji_bersih_idr AS total_netto_idr, p.status", false)
                        ->from('acc_payroll_posting p')
                        ->join('acc_jurnal_header jh', 'jh.id = p.id_jurnal', 'left')
                        ->order_by('p.tahun', 'DESC')->order_by('p.bulan', 'DESC')->get()->result_array();
                    $tb = $tp = $tn = 0.0;
                    foreach ($rows as $r) {
                        $r['periode'] = sprintf('%02d/%04d', (int) ($r['bulan'] ?? 0), (int) ($r['tahun'] ?? 0));
                        $out['rows'][] = $r; $tb += (float) ($r['total_bruto_idr'] ?? 0); $tp += (float) ($r['total_pph21_idr'] ?? 0); $tn += (float) ($r['total_netto_idr'] ?? 0);
                    }
                    $out['totals'] = ['no_dokumen' => 'TOTAL', 'total_bruto_idr' => $tb, 'total_pph21_idr' => $tp, 'total_netto_idr' => $tn];
                }
                break;

            /* ---------- 4. KAS & BANK ---------- */
            case 'ringkasan_kas_bank':
            case 'arus_kas_per_akun':
                $d = $mdReports->getRincianBukuBesar($dari, $sampai, 0, true);
                $out['title'] = $rep === 'arus_kas_per_akun' ? 'Arus Kas per Akun Kas & Bank' : 'Ringkasan Saldo Kas & Bank';
                $out['columns'] = [
                    ['key' => 'kode_akun', 'label' => 'Kode', 'type' => 'text'],
                    ['key' => 'nama_akun', 'label' => 'Rekening Kas / Bank', 'type' => 'text'],
                    ['key' => 'saldo_awal', 'label' => 'Saldo Awal', 'type' => 'num'],
                    ['key' => 'total_debit', 'label' => 'Kas Masuk (Debit)', 'type' => 'num'],
                    ['key' => 'total_kredit', 'label' => 'Kas Keluar (Kredit)', 'type' => 'num'],
                    ['key' => 'perubahan', 'label' => 'Perubahan Bersih', 'type' => 'num'],
                    ['key' => 'saldo_akhir', 'label' => 'Saldo Akhir', 'type' => 'num'],
                ];
                $t1 = $t2 = $t3 = $t4 = $t5 = 0.0;
                foreach (($d['accounts'] ?? []) as $ac) {
                    $chg = round((float) $ac['total_debit'] - (float) $ac['total_kredit'], 2);
                    $out['rows'][] = ['kode_akun' => $ac['kode_akun'], 'nama_akun' => $ac['nama_akun'], 'saldo_awal' => $ac['saldo_awal'], 'total_debit' => $ac['total_debit'], 'total_kredit' => $ac['total_kredit'], 'perubahan' => $chg, 'saldo_akhir' => $ac['saldo_akhir']];
                    $t1 += (float) $ac['saldo_awal']; $t2 += (float) $ac['total_debit']; $t3 += (float) $ac['total_kredit']; $t4 += $chg; $t5 += (float) $ac['saldo_akhir'];
                }
                $out['totals'] = ['nama_akun' => 'TOTAL KAS & BANK', 'saldo_awal' => $t1, 'total_debit' => $t2, 'total_kredit' => $t3, 'perubahan' => $t4, 'saldo_akhir' => $t5];
                break;

            case 'penerimaan_kas_bank':
            case 'pembayaran_kas_bank':
            case 'daftar_transfer_bank':
                $mapType = ['penerimaan_kas_bank' => ['MASUK', 'Rincian Penerimaan Kas & Bank (Semua Modul GL)'], 'pembayaran_kas_bank' => ['KELUAR', 'Rincian Pembayaran Kas & Bank (Semua Modul GL)'], 'daftar_transfer_bank' => ['TRANSFER', 'Daftar Transfer Antar Bank']];
                $out['title'] = $mapType[$rep][1];
                $out['columns'] = [
                    ['key' => 'no_transaksi', 'label' => 'No. Bukti / Jurnal', 'type' => 'text'],
                    ['key' => 'tgl_transaksi', 'label' => 'Tanggal', 'type' => 'date'],
                    ['key' => 'rekening', 'label' => 'Akun Kas/Bank', 'type' => 'text'],
                    ['key' => 'pihak_terkait', 'label' => 'Sumber / Tujuan', 'type' => 'text'],
                    ['key' => 'deskripsi', 'label' => 'Keterangan', 'type' => 'text'],
                    ['key' => 'total_idr', 'label' => 'Nominal (IDR)', 'type' => 'num'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ];
                if ($rep === 'daftar_transfer_bank') {
                    if ($this->_tableExists('acc_kas_bank_transaksi')) {
                        $rows = $this->db->select("t.no_transaksi, t.tgl_transaksi, CONCAT(ca.kode_akun, ' - ', ca.nama_akun) AS rekening, COALESCE(t.pihak_terkait, ct.nama_akun, '-') AS pihak_terkait, COALESCE(t.deskripsi, '-') AS deskripsi, t.nominal_idr AS total_idr, t.status", false)
                            ->from('acc_kas_bank_transaksi t')->join('acc_coa ca', 'ca.id = t.id_coa_asal', 'left')->join('acc_coa ct', 'ct.id = t.id_coa_tujuan', 'left')
                            ->where('t.jenis_transaksi', 'TRANSFER')->where('t.status !=', 'VOID')
                            ->where('t.tgl_transaksi >=', $dari)->where('t.tgl_transaksi <=', $sampai)->order_by('t.tgl_transaksi', 'DESC')->get()->result_array();
                        $tot = 0.0;
                        foreach ($rows as $r) { $out['rows'][] = $r; $tot += (float) $r['total_idr']; }
                        $out['totals'] = ['deskripsi' => 'TOTAL', 'total_idr' => $tot];
                    }
                } elseif ($this->_tableExists('acc_jurnal_detail') && $this->_tableExists('acc_jurnal_header')) {
                    $isIn = ($rep === 'penerimaan_kas_bank');
                    $colAmt = $isIn ? 'jd.debit_idr' : 'jd.kredit_idr';
                    $escDari = $this->db->escape($dari);
                    $escSampai = $this->db->escape($sampai);
                    // Exclude internal transfers, opening balances, FX revaluations, and same-period void+reversal pairs
                    $rows = $this->db->select("COALESCE(NULLIF(jh.sumber_no, ''), jh.no_jurnal) AS no_transaksi, jh.tgl_jurnal AS tgl_transaksi, CONCAT(ca.kode_akun, ' - ', ca.nama_akun) AS rekening, jh.sumber_modul AS pihak_terkait, COALESCE(NULLIF(jd.keterangan, ''), jh.deskripsi, '-') AS deskripsi, {$colAmt} AS total_idr, jh.status", false)
                        ->from('acc_jurnal_detail jd')
                        ->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
                        ->join('acc_coa ca', 'ca.id = jd.id_coa', 'inner')
                        ->where('ca.tipe_akun', 'KAS_BANK')
                        ->where('jh.status', 'POSTED')
                        ->where($colAmt . ' >', 0.009)
                        ->where('jh.tgl_jurnal >=', $dari)
                        ->where('jh.tgl_jurnal <=', $sampai)
                        ->where_not_in('jh.sumber_modul', ['TRANSFER_BANK', 'SALDO_AWAL', 'REVALUASI_KURS', 'REVALUASI_KURS_REV'])
                        ->where("NOT EXISTS (SELECT 1 FROM acc_jurnal_header jo WHERE jo.id = jh.reversal_of_id AND jo.sumber_modul IN ('TRANSFER_BANK','SALDO_AWAL','REVALUASI_KURS','REVALUASI_KURS_REV'))", null, false)
                        ->where("(jh.reversed_by_id IS NULL OR NOT EXISTS (SELECT 1 FROM acc_jurnal_header jr WHERE jr.id = jh.reversed_by_id AND jr.status = 'POSTED' AND jr.tgl_jurnal >= {$escDari} AND jr.tgl_jurnal <= {$escSampai}))", null, false)
                        ->where("(jh.reversal_of_id IS NULL OR NOT EXISTS (SELECT 1 FROM acc_jurnal_header jo2 WHERE jo2.id = jh.reversal_of_id AND jo2.status = 'POSTED' AND jo2.tgl_jurnal >= {$escDari} AND jo2.tgl_jurnal <= {$escSampai}))", null, false)
                        ->order_by('jh.tgl_jurnal', 'DESC')->order_by('jh.id', 'DESC')->limit(1000)->get()->result_array();
                    $tot = 0.0;
                    foreach ($rows as $r) { $out['rows'][] = $r; $tot += (float) $r['total_idr']; }
                    $out['totals'] = ['deskripsi' => 'TOTAL', 'total_idr' => round($tot, 2)];
                }
                break;

            case 'rekonsiliasi_bank':
                $out['title'] = 'Laporan Rekonsiliasi Bank (Terekonsiliasi vs Belum)';
                $out['columns'] = [
                    ['key' => 'tgl_mutasi', 'label' => 'Tanggal Bank', 'type' => 'date'],
                    ['key' => 'uraian', 'label' => 'Uraian Rekening Koran', 'type' => 'text'],
                    ['key' => 'no_ref', 'label' => 'Referensi', 'type' => 'text'],
                    ['key' => 'debit_bank', 'label' => 'Debit / Keluar', 'type' => 'num'],
                    ['key' => 'kredit_bank', 'label' => 'Kredit / Masuk', 'type' => 'num'],
                    ['key' => 'status_cocok', 'label' => 'Status Rekonsiliasi', 'type' => 'badge'],
                ];
                if ($this->_tableExists('acc_rekonsiliasi_mutasi')) {
                    $rows = $this->db->where('tgl_mutasi >=', $dari)->where('tgl_mutasi <=', $sampai)->order_by('tgl_mutasi', 'ASC')->limit(500)->get('acc_rekonsiliasi_mutasi')->result_array();
                    $td = $tc = 0.0;
                    foreach ($rows as $r) { $out['rows'][] = $r; $td += (float) $r['debit_bank']; $tc += (float) $r['kredit_bank']; }
                    $out['totals'] = ['uraian' => 'TOTAL MUTASI BANK', 'debit_bank' => $td, 'kredit_bank' => $tc];
                }
                break;

            case 'daftar_giro':
                $out['title'] = 'Daftar Giro Masuk & Giro Keluar';
                $out['columns'] = [
                    ['key' => 'no_dokumen', 'label' => 'No. Dok', 'type' => 'text'],
                    ['key' => 'jenis_giro', 'label' => 'Jenis', 'type' => 'badge'],
                    ['key' => 'no_giro', 'label' => 'No. Bilyet Giro', 'type' => 'text'],
                    ['key' => 'nama_pihak', 'label' => 'Pihak Terkait', 'type' => 'text'],
                    ['key' => 'tgl_terima', 'label' => 'Tgl Terima', 'type' => 'date'],
                    ['key' => 'tgl_jatuh_tempo', 'label' => 'Jatuh Tempo', 'type' => 'date'],
                    ['key' => 'nominal_idr', 'label' => 'Nominal (IDR)', 'type' => 'num'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ];
                if ($this->_tableExists('acc_giro')) {
                    $rows = $this->db->where('tgl_jatuh_tempo >=', $dari)->where('tgl_jatuh_tempo <=', $sampai)->order_by('tgl_jatuh_tempo', 'ASC')->get('acc_giro')->result_array();
                    $tot = 0.0;
                    foreach ($rows as $r) { $out['rows'][] = $r; $tot += (float) $r['nominal_idr']; }
                    $out['totals'] = ['nama_pihak' => 'TOTAL GIRO', 'nominal_idr' => $tot];
                }
                break;

            case 'proyeksi_arus_kas_90':
                $fc = $mdReports->getCashFlowForecast($asOf);
                $out['title'] = 'Proyeksi Arus Kas & Likuiditas 30–60–90 Hari' . (!empty($fc['has_liquidity_warning']) ? ' [PERINGATAN DEFISIT]' : '');
                $out['period_label'] = $fmtAsOf($asOf) . ' (Proyeksi +90 Hari)';
                $out['columns'] = [
                    ['key' => 'label',             'label' => 'Rentang Waktu', 'type' => 'text'],
                    ['key' => 'ar_inflow',         'label' => 'Tagihan AR', 'type' => 'num'],
                    ['key' => 'giro_masuk',        'label' => 'Giro Masuk', 'type' => 'num'],
                    ['key' => 'ap_outflow',        'label' => 'Hutang AP', 'type' => 'num'],
                    ['key' => 'giro_keluar',       'label' => 'Giro Keluar', 'type' => 'num'],
                    ['key' => 'recurring_outflow', 'label' => 'Beban Berulang', 'type' => 'num'],
                    ['key' => 'net_cashflow',      'label' => 'Arus Kas Bersih', 'type' => 'num'],
                    ['key' => 'ending_balance',    'label' => 'Proyeksi Saldo Kas', 'type' => 'num'],
                    ['key' => 'status',            'label' => 'Likuiditas', 'type' => 'badge'],
                ];
                $out['rows'][] = [
                    'label' => 'Saldo Kas & Bank Awal (' . $asOf . ')',
                    'ar_inflow' => 0, 'giro_masuk' => 0, 'ap_outflow' => 0, 'giro_keluar' => 0,
                    'recurring_outflow' => 0, 'net_cashflow' => 0,
                    'ending_balance' => $fc['opening_cash'],
                    'status' => $fc['opening_cash'] >= 0 ? 'AMAN' : 'DEFISIT',
                    '_row_type' => 'subtotal',
                ];
                $tIn = $tOut = $tNet = 0.0;
                foreach (($fc['buckets'] ?? []) as $bk) {
                    $bk['status'] = !empty($bk['is_deficit']) ? 'DEFISIT' : 'AMAN';
                    $out['rows'][] = $bk;
                    $tIn  += (float) $bk['total_inflow'];
                    $tOut += (float) $bk['total_outflow'];
                    $tNet += (float) $bk['net_cashflow'];
                }
                $out['totals'] = [
                    'label'          => 'PROYEKSI AKHIR 90 HARI',
                    'net_cashflow'   => round($tNet, 2),
                    'ending_balance' => $fc['ending_90d_balance'],
                ];
                break;

            /* ---------- 5. PIUTANG (AR) ---------- */
            case 'ringkasan_piutang':
            case 'faktur_jual_belum_lunas':
            case 'umur_piutang_ringkasan':
            case 'umur_piutang_rincian':
            case 'piutang_per_sales':
                $out['period_label'] = $fmtAsOf($asOf);
                $invs = [];
                if ($this->_tableExists('invoice')) {
                    $this->load->model('Md_acc_sales', 'md_acc_sales_cat');
                    $arAging = $this->md_acc_sales_cat->getArAging($asOf);
                    $invs = $arAging['rows'] ?? [];
                }
                $salesMap = [];
                if ($rep === 'piutang_per_sales' && !empty($invs) && $this->_tableExists('pengguna')) {
                    $invIds = array_map(function ($x) { return (int) $x->id_invoice; }, $invs);
                    $sRows = $this->db->select("i.id_invoice, COALESCE(p.nama, 'Tanpa Sales') AS sales", false)
                        ->from('invoice i')->join('pengguna p', 'p.pengguna_id = i.id_marketing', 'left')
                        ->where_in('i.id_invoice', $invIds)->get()->result();
                    foreach ($sRows as $sr) {
                        $salesMap[(int) $sr->id_invoice] = $sr->sales;
                    }
                }

                if ($rep === 'faktur_jual_belum_lunas' || $rep === 'umur_piutang_rincian') {
                    $out['title'] = $rep === 'umur_piutang_rincian' ? 'Umur Piutang — Rincian per Faktur' : 'Daftar Faktur Penjualan Belum Lunas';
                    $out['columns'] = [
                        ['key' => 'no_invoice', 'label' => 'No. Faktur', 'type' => 'text'],
                        ['key' => 'pelanggan', 'label' => 'Pelanggan', 'type' => 'text'],
                        ['key' => 'tgl_invoice', 'label' => 'Tgl Faktur', 'type' => 'date'],
                        ['key' => 'jt', 'label' => 'Jatuh Tempo', 'type' => 'date'],
                        ['key' => 'hari', 'label' => 'Lewat (Hr)', 'type' => 'qty'],
                        ['key' => 'bucket', 'label' => 'Umur Piutang', 'type' => 'badge'],
                        ['key' => 'sisa', 'label' => 'Sisa Piutang (IDR)', 'type' => 'num'],
                    ];
                    $tot = 0.0;
                    foreach ($invs as $iv) {
                        $days = (int) ($iv->overdue_days ?? 0);
                        $bkt  = $days <= 0 ? 'Belum JT' : ($days <= 30 ? '1-30 Hr' : ($days <= 60 ? '31-60 Hr' : ($days <= 90 ? '61-90 Hr' : '>90 Hr')));
                        $sisa = round((float) ($iv->sisa_idr ?? 0), 2);
                        $jt   = !empty($iv->tgl_jatuh_tempo) ? $iv->tgl_jatuh_tempo : $iv->tgl_invoice;
                        $out['rows'][] = ['no_invoice' => $iv->no_invoice, 'pelanggan' => $iv->nama_customer ?: '-', 'tgl_invoice' => $iv->tgl_invoice, 'jt' => $jt, 'hari' => max(0, $days), 'bucket' => $bkt, 'sisa' => $sisa];
                        $tot += $sisa;
                    }
                    $out['totals'] = ['pelanggan' => 'TOTAL PIUTANG BELUM LUNAS', 'sisa' => round($tot, 2)];
                } else {
                    $bySales = ($rep === 'piutang_per_sales');
                    $out['title'] = $bySales ? 'Umur Piutang per Tenaga Penjual' : ($rep === 'ringkasan_piutang' ? 'Ringkasan Piutang Pelanggan' : 'Umur Piutang — Ringkasan (Aging Summary)');
                    $out['columns'] = [
                        ['key' => 'entitas', 'label' => $bySales ? 'Tenaga Penjual' : 'Pelanggan', 'type' => 'text'],
                        ['key' => 'cnt', 'label' => 'Faktur', 'type' => 'qty'],
                        ['key' => 'b0',  'label' => 'Belum JT', 'type' => 'num'],
                        ['key' => 'b30', 'label' => '1–30 Hr', 'type' => 'num'],
                        ['key' => 'b60', 'label' => '31–60 Hr', 'type' => 'num'],
                        ['key' => 'b90', 'label' => '61–90 Hr', 'type' => 'num'],
                        ['key' => 'b91', 'label' => '> 90 Hr', 'type' => 'num'],
                        ['key' => 'tot', 'label' => 'Total Piutang', 'type' => 'num'],
                    ];
                    $grp = [];
                    foreach ($invs as $iv) {
                        $k = $bySales ? ($salesMap[(int) $iv->id_invoice] ?? 'Tanpa Sales') : ($iv->nama_customer ?: '-');
                        if (!isset($grp[$k])) $grp[$k] = ['entitas' => $k, 'cnt' => 0, 'b0' => 0.0, 'b30' => 0.0, 'b60' => 0.0, 'b90' => 0.0, 'b91' => 0.0, 'tot' => 0.0];
                        $days = (int) ($iv->overdue_days ?? 0);
                        $s = round((float) ($iv->sisa_idr ?? 0), 2);
                        $grp[$k]['cnt']++;
                        if ($days <= 0) $grp[$k]['b0'] += $s; elseif ($days <= 30) $grp[$k]['b30'] += $s; elseif ($days <= 60) $grp[$k]['b60'] += $s; elseif ($days <= 90) $grp[$k]['b90'] += $s; else $grp[$k]['b91'] += $s;
                        $grp[$k]['tot'] += $s;
                    }
                    $t = ['entitas' => 'TOTAL', 'cnt' => 0, 'b0' => 0.0, 'b30' => 0.0, 'b60' => 0.0, 'b90' => 0.0, 'b91' => 0.0, 'tot' => 0.0];
                    foreach ($grp as $g) { $out['rows'][] = $g; foreach (['cnt','b0','b30','b60','b90','b91','tot'] as $f) $t[$f] += $g[$f]; }
                    $out['totals'] = $t;
                }
                break;

            case 'histori_bayar_piutang':
            case 'kartu_piutang':
                $out['title'] = $rep === 'kartu_piutang' ? 'Kartu Piutang / Rincian Mutasi AR' : 'Histori Penerimaan Piutang (AR)';
                $out['columns'] = [
                    ['key' => 'no_bukti', 'label' => 'No. Bukti', 'type' => 'text'],
                    ['key' => 'tgl_bayar', 'label' => 'Tanggal', 'type' => 'date'],
                    ['key' => 'pelanggan', 'label' => 'Pelanggan', 'type' => 'text'],
                    ['key' => 'metode', 'label' => 'Metode / Bank', 'type' => 'text'],
                    ['key' => 'total_diterima_idr', 'label' => 'Diterima (IDR)', 'type' => 'num'],
                    ['key' => 'total_pph_idr', 'label' => 'Pot. PPh/PPN', 'type' => 'num'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ];
                if ($this->_tableExists('acc_pembayaran_piutang')) {
                    $rows = $this->db->select("p.no_pembayaran AS no_bukti, p.tgl_pembayaran AS tgl_bayar, COALESCE(c.nama_customer, '-') AS pelanggan, COALESCE(cb.nama_akun, p.metode_bayar, '-') AS metode, p.total_diterima_idr, p.total_potongan_pph_idr AS total_pph_idr, p.status", false)
                        ->from('acc_pembayaran_piutang p')->join('customer c', 'c.id_customer = p.id_customer', 'left')->join('acc_coa cb', 'cb.id = p.id_coa_kas_bank', 'left')
                        ->where('p.status !=', 'VOID')->where('p.tgl_pembayaran >=', $dari)->where('p.tgl_pembayaran <=', $sampai)
                        ->order_by('p.tgl_pembayaran', 'DESC')->get()->result_array();
                    $td = $tp = 0.0;
                    foreach ($rows as $r) { $out['rows'][] = $r; $td += (float) $r['total_diterima_idr']; $tp += (float) $r['total_pph_idr']; }
                    $out['totals'] = ['pelanggan' => 'TOTAL PENERIMAAN AR', 'total_diterima_idr' => $td, 'total_pph_idr' => $tp];
                }
                break;

            case 'uang_muka_penjualan':
            case 'uang_muka_pembelian':
                $tpUm = ($rep === 'uang_muka_penjualan') ? 'PENJUALAN' : 'PEMBELIAN';
                $out['title'] = $tpUm === 'PENJUALAN' ? 'Uang Muka Penjualan (DP Customer)' : 'Uang Muka Pembelian (DP Pemasok)';
                $out['columns'] = [
                    ['key' => 'no_dokumen', 'label' => 'No. DP', 'type' => 'text'],
                    ['key' => 'tgl_transaksi', 'label' => 'Tanggal', 'type' => 'date'],
                    ['key' => 'nama_kontak', 'label' => $tpUm === 'PENJUALAN' ? 'Pelanggan' : 'Pemasok', 'type' => 'text'],
                    ['key' => 'nominal_idr', 'label' => 'Nilai DP (IDR)', 'type' => 'num'],
                    ['key' => 'terpakai_idr', 'label' => 'Teralokasi', 'type' => 'num'],
                    ['key' => 'sisa_idr', 'label' => 'Sisa DP', 'type' => 'num'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ];
                if ($this->_tableExists('acc_uang_muka')) {
                    $rows = $this->db->where('tipe', $tpUm)->where('status !=', 'VOID')->where('tgl_transaksi >=', $dari)->where('tgl_transaksi <=', $sampai)->order_by('tgl_transaksi', 'DESC')->get('acc_uang_muka')->result_array();
                    $tn = $tu = $ts = 0.0;
                    foreach ($rows as $r) {
                        $k = (float) ($r['kurs'] ?: 1);
                        $r['terpakai_idr'] = round((float) $r['terpakai_orig'] * $k, 2);
                        $r['sisa_idr']     = round((float) $r['sisa_orig'] * $k, 2);
                        $out['rows'][] = $r; $tn += (float) $r['nominal_idr']; $tu += $r['terpakai_idr']; $ts += $r['sisa_idr'];
                    }
                    $out['totals'] = ['nama_kontak' => 'TOTAL UANG MUKA', 'nominal_idr' => $tn, 'terpakai_idr' => $tu, 'sisa_idr' => $ts];
                }
                break;

            case 'kontrol_limit_kredit':
                $this->load->model('Md_acc_sales_cycle', 'md_sc');
                $out['title'] = 'Kontrol Limit Kredit Pelanggan';
                $out['period_label'] = $fmtAsOf($asOf);
                $out['columns'] = [
                    ['key' => 'nama_customer', 'label' => 'Pelanggan', 'type' => 'text'],
                    ['key' => 'kategori_pelanggan', 'label' => 'Kategori', 'type' => 'text'],
                    ['key' => 'termin_hari', 'label' => 'Termin (Hr)', 'type' => 'qty'],
                    ['key' => 'limit_piutang', 'label' => 'Limit Kredit', 'type' => 'num'],
                    ['key' => 'saldo_piutang_idr', 'label' => 'Piutang Aktif', 'type' => 'num'],
                    ['key' => 'status_kredit', 'label' => 'Status', 'type' => 'badge'],
                ];
                foreach ($this->md_sc->getCustomerListWithAr('') as $c) {
                    if (!$zero && (float) $c->limit_piutang <= 0 && (float) $c->saldo_piutang_idr <= 0) continue;
                    $out['rows'][] = ['nama_customer' => $c->nama_customer, 'kategori_pelanggan' => $c->kategori_pelanggan ?: 'UMUM', 'termin_hari' => (int) $c->termin_hari, 'limit_piutang' => (float) $c->limit_piutang, 'saldo_piutang_idr' => (float) $c->saldo_piutang_idr, 'status_kredit' => $c->is_over_limit ? 'OVER LIMIT' : 'AMAN'];
                }
                break;

            /* ---------- 6. PENJUALAN & 7. TENAGA PENJUAL ---------- */
            case 'omset_status_pajak':
                $statusPajak = strtoupper(trim((string) ($p['status_pajak'] ?? 'ALL')));
                $invoices    = $this->_fetchPostedOmsetInvoices($dari, $sampai);
                $built       = self::buildOmsetStatusPajakReport($invoices, $statusPajak, $fmtPeriod($dari, $sampai));
                $out         = array_merge($out, $built);
                break;

            case 'omset_per_sales':
                $idSales   = (int) ($p['id_sales'] ?? 0);
                $salesName = '';
                if ($idSales > 0 && $this->_tableExists('pengguna')) {
                    $sp = $this->db->select('nama')->where('pengguna_id', $idSales)->get('pengguna')->row();
                    $salesName = $sp ? trim((string) $sp->nama) : ('Sales #' . $idSales);
                }
                $invoices = $this->_fetchPostedOmsetInvoices($dari, $sampai);
                $built    = self::buildOmsetPerSalesReport($invoices, $idSales, $salesName, $fmtPeriod($dari, $sampai));
                $out      = array_merge($out, $built);
                break;

            case 'daftar_faktur_jual':
                $out['title'] = 'Daftar Faktur Penjualan';
                $out['columns'] = [
                    ['key' => 'no_invoice', 'label' => 'No. Faktur', 'type' => 'text'],
                    ['key' => 'tgl_invoice', 'label' => 'Tanggal', 'type' => 'date'],
                    ['key' => 'pelanggan', 'label' => 'Pelanggan', 'type' => 'text'],
                    ['key' => 'sales', 'label' => 'Sales', 'type' => 'text'],
                    ['key' => 'dpp_dec', 'label' => 'DPP (IDR)', 'type' => 'num'],
                    ['key' => 'ppn_dec', 'label' => 'PPN (IDR)', 'type' => 'num'],
                    ['key' => 'grand_total_dec', 'label' => 'Total (IDR)', 'type' => 'num'],
                    ['key' => 'status_bayar', 'label' => 'Bayar', 'type' => 'badge'],
                ];
                if ($this->_tableExists('invoice')) {
                    $rows = $this->db->select("i.no_invoice, i.tgl_invoice, COALESCE(c.nama_customer,'-') AS pelanggan, COALESCE(p.nama,'-') AS sales, i.dpp_dec, i.ppn_dec, i.grand_total_dec, i.status_bayar", false)
                        ->from('invoice i')->join('customer c', 'c.id_customer=i.id_customer', 'left')->join('pengguna p', 'p.pengguna_id=i.id_marketing', 'left')
                        ->where('i.status_posting', 'POSTED')->where('i.tgl_invoice >=', $dari)->where('i.tgl_invoice <=', $sampai)->order_by('i.tgl_invoice', 'DESC')->get()->result_array();
                    $td = $tp = $tg = 0.0;
                    foreach ($rows as $r) { $out['rows'][] = $r; $td += (float) $r['dpp_dec']; $tp += (float) $r['ppn_dec']; $tg += (float) $r['grand_total_dec']; }
                    $out['totals'] = ['pelanggan' => 'TOTAL (' . count($rows) . ' Faktur)', 'dpp_dec' => $td, 'ppn_dec' => $tp, 'grand_total_dec' => $tg];
                }
                break;

            case 'rincian_faktur_jual':
            case 'penjualan_kategori':
                $isKat = ($rep === 'penjualan_kategori');
                $out['title'] = $isKat ? 'Penjualan per Kategori Barang' : 'Rincian Faktur Penjualan (per Item)';
                if ($this->_tableExists('detail_barang_invoice') && $this->_tableExists('invoice')) {
                    if ($isKat) {
                        $out['columns'] = [['key' => 'kat', 'label' => 'Kategori Barang', 'type' => 'text'], ['key' => 'qty', 'label' => 'Qty Terjual', 'type' => 'qty'], ['key' => 'omset', 'label' => 'Total Penjualan (IDR)', 'type' => 'num']];
                        $rows = $this->db->select("COALESCE(kb.nama_kategori, 'Tanpa Kategori') AS kat, SUM(dbi.qty) AS qty, SUM(dbi.qty * dbi.harga - COALESCE(dbi.discount,0)) AS omset", false)
                            ->from('detail_barang_invoice dbi')->join('invoice i', 'i.id_invoice = dbi.id_invoice', 'inner')
                            ->join('barang b', 'b.id_barang = dbi.id_barang', 'left')->join('kategori_barang kb', 'kb.id_kategori = b.id_kategori', 'left')
                            ->where('i.status_posting', 'POSTED')->where('i.tgl_invoice >=', $dari)->where('i.tgl_invoice <=', $sampai)
                            ->group_by('kb.nama_kategori')->order_by('omset', 'DESC')->get()->result_array();
                        $tq = $to = 0.0;
                        foreach ($rows as $r) { $out['rows'][] = $r; $tq += (float) $r['qty']; $to += (float) $r['omset']; }
                        $out['totals'] = ['kat' => 'TOTAL', 'qty' => $tq, 'omset' => $to];
                    } else {
                        $out['columns'] = [['key' => 'no_invoice', 'label' => 'No. Faktur', 'type' => 'text'], ['key' => 'tgl_invoice', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'pelanggan', 'label' => 'Pelanggan', 'type' => 'text'], ['key' => 'nama_barang', 'label' => 'Barang', 'type' => 'text'], ['key' => 'qty', 'label' => 'Qty', 'type' => 'qty'], ['key' => 'harga', 'label' => 'Harga', 'type' => 'num'], ['key' => 'subtotal', 'label' => 'Subtotal', 'type' => 'num']];
                        $rows = $this->db->select("i.no_invoice, i.tgl_invoice, COALESCE(c.nama_customer,'-') AS pelanggan, COALESCE(b.nama_barang,'Item') AS nama_barang, dbi.qty, dbi.harga, (dbi.qty * dbi.harga - COALESCE(dbi.discount,0)) AS subtotal", false)
                            ->from('detail_barang_invoice dbi')->join('invoice i', 'i.id_invoice = dbi.id_invoice', 'inner')
                            ->join('customer c', 'c.id_customer = i.id_customer', 'left')->join('barang b', 'b.id_barang = dbi.id_barang', 'left')
                            ->where('i.status_posting', 'POSTED')->where('i.tgl_invoice >=', $dari)->where('i.tgl_invoice <=', $sampai)
                            ->order_by('i.tgl_invoice', 'DESC')->limit(600)->get()->result_array();
                        $tq = $ts = 0.0;
                        foreach ($rows as $r) { $out['rows'][] = $r; $tq += (float) $r['qty']; $ts += (float) $r['subtotal']; }
                        $out['totals'] = ['nama_barang' => 'TOTAL', 'qty' => $tq, 'subtotal' => $ts];
                    }
                }
                break;

            case 'retur_penjualan':
                $out['title'] = 'Daftar Retur Penjualan (Credit Note)';
                $out['columns'] = [['key' => 'no_retur', 'label' => 'No. Retur', 'type' => 'text'], ['key' => 'tgl_retur', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'pelanggan', 'label' => 'Pelanggan', 'type' => 'text'], ['key' => 'dpp_idr', 'label' => 'DPP', 'type' => 'num'], ['key' => 'ppn_idr', 'label' => 'PPN', 'type' => 'num'], ['key' => 'grand_total_idr', 'label' => 'Total Retur', 'type' => 'num'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                if ($this->_tableExists('acc_retur_penjualan')) {
                    $rows = $this->db->select("r.no_retur, r.tgl_retur, COALESCE(c.nama_customer,'-') AS pelanggan, r.dpp_retur_idr AS dpp_idr, r.ppn_retur_idr AS ppn_idr, r.total_retur_idr AS grand_total_idr, r.status", false)
                        ->from('acc_retur_penjualan r')->join('customer c', 'c.id_customer=r.id_customer', 'left')
                        ->where('r.status !=', 'VOID')->where('r.tgl_retur >=', $dari)->where('r.tgl_retur <=', $sampai)->order_by('r.tgl_retur', 'DESC')->get()->result_array();
                    $tt = 0.0; foreach ($rows as $r) { $out['rows'][] = $r; $tt += (float) $r['grand_total_idr']; }
                    $out['totals'] = ['pelanggan' => 'TOTAL RETUR JUAL', 'grand_total_idr' => $tt];
                }
                break;

            case 'daftar_penawaran_jual':
                $this->load->model('Md_acc_sales_cycle', 'md_sc');
                $out['title'] = 'Daftar Penawaran Penjualan (Sales Quotation)';
                $out['columns'] = [['key' => 'no_penawaran', 'label' => 'No. SQ', 'type' => 'text'], ['key' => 'tgl_penawaran', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'nama_customer', 'label' => 'Pelanggan', 'type' => 'text'], ['key' => 'nama_sales', 'label' => 'Sales', 'type' => 'text'], ['key' => 'grand_total_idr', 'label' => 'Total (IDR)', 'type' => 'num'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                $tt = 0.0;
                foreach ($this->md_sc->getPenawaranList($dari, $sampai) as $r) { $out['rows'][] = (array) $r; $tt += (float) $r->grand_total_idr; }
                $out['totals'] = ['nama_customer' => 'TOTAL PENAWARAN', 'grand_total_idr' => $tt];
                break;

            case 'daftar_pesanan_jual':
                $this->load->model('Md_acc_sales_cycle', 'md_sc');
                $out['title'] = 'Daftar Pesanan Penjualan (SO / PO Masuk)';
                $out['columns'] = [['key' => 'no_po', 'label' => 'No. PO / SO', 'type' => 'text'], ['key' => 'tanggal_po', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'nama_customer', 'label' => 'Pelanggan', 'type' => 'text'], ['key' => 'nominal', 'label' => 'Nilai PO (IDR)', 'type' => 'num'], ['key' => 'jml_invoice', 'label' => 'Faktur', 'type' => 'qty'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                $tt = 0.0;
                foreach ($this->md_sc->getPesananJualList($dari, $sampai) as $r) {
                    $nm = (float) ($r->nominal_total_akhir ?: $r->nominal_po ?: 0);
                    $out['rows'][] = ['no_po' => $r->no_po, 'tanggal_po' => $r->tanggal_po, 'nama_customer' => $r->nama_customer, 'nominal' => $nm, 'jml_invoice' => (int) $r->jml_invoice, 'status' => $r->status];
                    $tt += $nm;
                }
                $out['totals'] = ['nama_customer' => 'TOTAL PESANAN', 'nominal' => $tt];
                break;

            case 'pengiriman_belum_tagih':
                $this->load->model('Md_acc_sales_cycle', 'md_sc');
                $out['title'] = 'Daftar Pengiriman Pesanan (DO / Surat Jalan)';
                $out['columns'] = [['key' => 'no_pengiriman', 'label' => 'No. Surat Jalan', 'type' => 'text'], ['key' => 'tgl_keluar', 'label' => 'Tgl Kirim', 'type' => 'date'], ['key' => 'nama_customer', 'label' => 'Pelanggan', 'type' => 'text'], ['key' => 'nama_gudang', 'label' => 'Gudang', 'type' => 'text'], ['key' => 'no_jurnal', 'label' => 'Jurnal DO', 'type' => 'text'], ['key' => 'status_tagih', 'label' => 'Status Faktur', 'type' => 'badge']];
                foreach ($this->md_sc->getPengirimanJualList($dari, $sampai) as $r) {
                    $out['rows'][] = ['no_pengiriman' => $r->no_pengiriman, 'tgl_keluar' => $r->tgl_keluar, 'nama_customer' => $r->nama_customer ?: '-', 'nama_gudang' => $r->nama_gudang ?: '-', 'no_jurnal' => $r->no_jurnal ?: '-', 'status_tagih' => !empty($r->id_invoice) ? 'DIFAKTURKAN' : 'BELUM DITAGIH'];
                }
                break;

            case 'daftar_tukar_faktur':
                $this->load->model('Md_acc_sales_cycle', 'md_sc');
                $out['title'] = 'Daftar Tanda Terima Tukar Faktur';
                $out['columns'] = [['key' => 'no_tukar_faktur', 'label' => 'No. TF', 'type' => 'text'], ['key' => 'tgl_tukar', 'label' => 'Tgl Tukar', 'type' => 'date'], ['key' => 'tgl_jatuh_tempo', 'label' => 'Jatuh Tempo', 'type' => 'date'], ['key' => 'nama_customer', 'label' => 'Pelanggan', 'type' => 'text'], ['key' => 'jumlah_faktur', 'label' => 'Faktur', 'type' => 'qty'], ['key' => 'total_idr', 'label' => 'Total Nilai', 'type' => 'num'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                $tt = 0.0;
                foreach ($this->md_sc->getTukarFakturList() as $r) { $out['rows'][] = (array) $r; $tt += (float) $r->total_idr; }
                $out['totals'] = ['nama_customer' => 'TOTAL TUKAR FAKTUR', 'total_idr' => $tt];
                break;

            case 'daftar_klaim_pelanggan':
                $this->load->model('Md_acc_sales_cycle', 'md_sc');
                $out['title'] = 'Daftar Klaim Pelanggan (Garansi / Tukar Unit)';
                $out['columns'] = [['key' => 'no_klaim', 'label' => 'No. Klaim', 'type' => 'text'], ['key' => 'tgl_klaim', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'nama_customer', 'label' => 'Pelanggan', 'type' => 'text'], ['key' => 'nama_barang', 'label' => 'Barang', 'type' => 'text'], ['key' => 'qty', 'label' => 'Qty', 'type' => 'qty'], ['key' => 'keluhan', 'label' => 'Keluhan', 'type' => 'text'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                foreach ($this->md_sc->getKlaimPelangganList() as $r) $out['rows'][] = (array) $r;
                break;

            case 'penjualan_pos':
                $this->load->model('Md_acc_pos', 'md_pos');
                $out['title'] = 'Laporan Penjualan POS / Kasir';
                $out['columns'] = [['key' => 'no_struk', 'label' => 'No. Struk', 'type' => 'text'], ['key' => 'tgl_transaksi', 'label' => 'Waktu', 'type' => 'text'], ['key' => 'nama_pelanggan', 'label' => 'Pelanggan', 'type' => 'text'], ['key' => 'metode_bayar', 'label' => 'Metode', 'type' => 'badge'], ['key' => 'grand_total_idr', 'label' => 'Total (IDR)', 'type' => 'num'], ['key' => 'total_hpp_idr', 'label' => 'HPP', 'type' => 'num'], ['key' => 'kasir_nama', 'label' => 'Kasir', 'type' => 'text']];
                $tg = $th = 0.0;
                foreach ($this->md_pos->getTransaksiList($dari, $sampai) as $r) { $out['rows'][] = (array) $r; $tg += (float) $r->grand_total_idr; $th += (float) $r->total_hpp_idr; }
                $out['totals'] = ['nama_pelanggan' => 'TOTAL POS', 'grand_total_idr' => $tg, 'total_hpp_idr' => $th];
                break;

            case 'laba_kotor_sales':
                $rows = $mdReports->getLabaKotorAnalisa($dari, $sampai, 'MARKETING');
                $out['title'] = 'Laba Kotor per Tenaga Penjual';
                $out['columns'] = [['key' => 'label', 'label' => 'Tenaga Penjual', 'type' => 'text'], ['key' => 'qty', 'label' => 'Qty', 'type' => 'qty'], ['key' => 'penjualan', 'label' => 'Penjualan', 'type' => 'num'], ['key' => 'hpp', 'label' => 'HPP', 'type' => 'num'], ['key' => 'laba_kotor', 'label' => 'Laba Kotor', 'type' => 'num'], ['key' => 'margin_pct', 'label' => 'Margin %', 'type' => 'pct']];
                $tp = $th = $tl = 0.0;
                foreach ($rows as $r) { $out['rows'][] = $r; $tp += (float) $r['penjualan']; $th += (float) $r['hpp']; $tl += (float) $r['laba_kotor']; }
                $out['totals'] = ['label' => 'TOTAL', 'penjualan' => $tp, 'hpp' => $th, 'laba_kotor' => $tl];
                break;

            case 'penerimaan_per_sales':
            case 'target_vs_realisasi_sales':
                $d = $mdReports->getPenjualanPerEntitas($dari, $sampai, 'SALES');
                $out['title'] = $rep === 'target_vs_realisasi_sales' ? 'Target vs Realisasi Penjualan Sales' : 'Penerimaan Penjualan per Tenaga Penjual';
                $out['columns'] = [['key' => 'label', 'label' => 'Tenaga Penjual', 'type' => 'text'], ['key' => 'cnt_inv', 'label' => 'Faktur', 'type' => 'qty'], ['key' => 'dpp_idr', 'label' => 'Omset DPP', 'type' => 'num'], ['key' => 'total_idr', 'label' => 'Total Faktur', 'type' => 'num'], ['key' => 'bayar_idr', 'label' => 'Terbayar (Kas)', 'type' => 'num'], ['key' => 'sisa_idr', 'label' => 'Sisa Piutang', 'type' => 'num']];
                $out['rows']   = $d['rows'] ?? [];
                $out['totals'] = array_merge(['label' => 'TOTAL'], $d['totals'] ?? []);
                break;

            case 'komisi_sales':
                $this->load->model('Md_acc_sales_cycle', 'md_sc');
                $out['title'] = 'Laporan Komisi Tenaga Penjual';
                $out['columns'] = [['key' => 'nama_sales', 'label' => 'Tenaga Penjual', 'type' => 'text'], ['key' => 'komisi_dasar', 'label' => 'Dasar', 'type' => 'badge'], ['key' => 'jml_faktur', 'label' => 'Faktur', 'type' => 'qty'], ['key' => 'nilai_dasar_idr', 'label' => 'Nilai Dasar', 'type' => 'num'], ['key' => 'komisi_persen', 'label' => 'Tarif %', 'type' => 'pct'], ['key' => 'nilai_komisi_idr', 'label' => 'Komisi (IDR)', 'type' => 'num']];
                $tk = 0.0;
                foreach ($this->md_sc->previewKomisi($dari, $sampai) as $r) { $out['rows'][] = (array) $r; $tk += (float) $r->nilai_komisi_idr; }
                $out['totals'] = ['nama_sales' => 'TOTAL KOMISI', 'nilai_komisi_idr' => $tk];
                break;

            /* ---------- 8. UTANG (AP) & 9. PEMBELIAN ---------- */
            case 'ringkasan_utang':
            case 'faktur_beli_belum_lunas':
            case 'umur_utang_ringkasan':
            case 'umur_utang_rincian':
                $out['period_label'] = $fmtAsOf($asOf);
                $bills = [];
                if ($this->_tableExists('acc_pembelian')) {
                    $this->load->model('Md_acc_purchase', 'md_acc_purchase_cat');
                    $apAging = $this->md_acc_purchase_cat->getApAging($asOf);
                    $bills = $apAging['rows'] ?? [];
                }
                if ($rep === 'faktur_beli_belum_lunas' || $rep === 'umur_utang_rincian') {
                    $out['title'] = $rep === 'umur_utang_rincian' ? 'Umur Utang — Rincian per Faktur' : 'Daftar Faktur Pembelian Belum Lunas';
                    $out['columns'] = [['key' => 'no_bill', 'label' => 'No. Bill', 'type' => 'text'], ['key' => 'nama_pemasok', 'label' => 'Pemasok', 'type' => 'text'], ['key' => 'tgl_bill', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'jt', 'label' => 'Jatuh Tempo', 'type' => 'date'], ['key' => 'hari', 'label' => 'Lewat (Hr)', 'type' => 'qty'], ['key' => 'bucket', 'label' => 'Umur Utang', 'type' => 'badge'], ['key' => 'sisa', 'label' => 'Sisa Utang (IDR)', 'type' => 'num']];
                    $tot = 0.0;
                    foreach ($bills as $b) {
                        $days = (int) ($b->overdue_days ?? 0);
                        $bkt  = $days <= 0 ? 'Belum JT' : ($days <= 30 ? '1-30 Hr' : ($days <= 60 ? '31-60 Hr' : ($days <= 90 ? '61-90 Hr' : '>90 Hr')));
                        $s = round((float) ($b->sisa_idr ?? 0), 2);
                        $jt = !empty($b->tgl_jatuh_tempo) ? $b->tgl_jatuh_tempo : $b->tgl_bill;
                        $out['rows'][] = ['no_bill' => $b->no_bill, 'nama_pemasok' => $b->nama_pemasok, 'tgl_bill' => $b->tgl_bill, 'jt' => $jt, 'hari' => max(0, $days), 'bucket' => $bkt, 'sisa' => $s];
                        $tot += $s;
                    }
                    $out['totals'] = ['nama_pemasok' => 'TOTAL UTANG BELUM LUNAS', 'sisa' => round($tot, 2)];
                } else {
                    $out['title'] = $rep === 'ringkasan_utang' ? 'Ringkasan Utang Pemasok' : 'Umur Utang — Ringkasan (Aging Summary)';
                    $out['columns'] = [['key' => 'sup', 'label' => 'Pemasok', 'type' => 'text'], ['key' => 'cnt', 'label' => 'Bill', 'type' => 'qty'], ['key' => 'b0', 'label' => 'Belum JT', 'type' => 'num'], ['key' => 'b30', 'label' => '1–30 Hr', 'type' => 'num'], ['key' => 'b60', 'label' => '31–60 Hr', 'type' => 'num'], ['key' => 'b90', 'label' => '61–90 Hr', 'type' => 'num'], ['key' => 'b91', 'label' => '> 90 Hr', 'type' => 'num'], ['key' => 'tot', 'label' => 'Total Utang', 'type' => 'num']];
                    $grp = [];
                    foreach ($bills as $b) {
                        $k = $b->nama_pemasok ?: '-';
                        if (!isset($grp[$k])) $grp[$k] = ['sup' => $k, 'cnt' => 0, 'b0' => 0.0, 'b30' => 0.0, 'b60' => 0.0, 'b90' => 0.0, 'b91' => 0.0, 'tot' => 0.0];
                        $days = (int) ($b->overdue_days ?? 0);
                        $s = round((float) ($b->sisa_idr ?? 0), 2);
                        $grp[$k]['cnt']++;
                        if ($days <= 0) $grp[$k]['b0'] += $s; elseif ($days <= 30) $grp[$k]['b30'] += $s; elseif ($days <= 60) $grp[$k]['b60'] += $s; elseif ($days <= 90) $grp[$k]['b90'] += $s; else $grp[$k]['b91'] += $s;
                        $grp[$k]['tot'] += $s;
                    }
                    $t = ['sup' => 'TOTAL', 'cnt' => 0, 'b0' => 0.0, 'b30' => 0.0, 'b60' => 0.0, 'b90' => 0.0, 'b91' => 0.0, 'tot' => 0.0];
                    foreach ($grp as $g) { $out['rows'][] = $g; foreach (['cnt','b0','b30','b60','b90','b91','tot'] as $f) $t[$f] += $g[$f]; }
                    $out['totals'] = $t;
                }
                break;

            case 'histori_bayar_utang':
            case 'kartu_utang':
                $out['title'] = $rep === 'kartu_utang' ? 'Kartu Utang / Mutasi AP Pemasok' : 'Histori Pembayaran Utang (AP)';
                $out['columns'] = [['key' => 'no_bukti', 'label' => 'No. Voucher', 'type' => 'text'], ['key' => 'tgl_bayar', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'nama_pemasok', 'label' => 'Pemasok', 'type' => 'text'], ['key' => 'currency_code', 'label' => 'Valuta', 'type' => 'text'], ['key' => 'total_bayar_idr', 'label' => 'Dibayar (IDR)', 'type' => 'num'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                if ($this->_tableExists('acc_pembayaran_hutang')) {
                    $rows = $this->db->select("no_pembayaran AS no_bukti, tgl_pembayaran AS tgl_bayar, nama_pemasok, currency_code, total_bayar_idr, status", false)
                        ->from('acc_pembayaran_hutang')
                        ->where('status !=', 'VOID')->where('tgl_pembayaran >=', $dari)->where('tgl_pembayaran <=', $sampai)
                        ->order_by('tgl_pembayaran', 'DESC')->get()->result_array();
                    $tt = 0.0; foreach ($rows as $r) { $out['rows'][] = $r; $tt += (float) $r['total_bayar_idr']; }
                    $out['totals'] = ['nama_pemasok' => 'TOTAL PEMBAYARAN AP', 'total_bayar_idr' => $tt];
                }
                break;

            case 'utang_belum_ditagih':
            case 'daftar_grn_beli':
                $this->load->model('Md_acc_purchase_cycle', 'md_pc');
                $onlyUnb = ($rep === 'utang_belum_ditagih');
                $out['title'] = $onlyUnb ? 'Utang Belum Ditagih (GRN Unbilled)' : 'Daftar Penerimaan Barang (GRN)';
                $out['columns'] = [['key' => 'no_terima', 'label' => 'No. GRN', 'type' => 'text'], ['key' => 'tgl_masuk', 'label' => 'Tgl Masuk', 'type' => 'date'], ['key' => 'nama_pemasok', 'label' => 'Pemasok', 'type' => 'text'], ['key' => 'nama_gudang', 'label' => 'Gudang', 'type' => 'text'], ['key' => 'total_nilai_idr', 'label' => 'Nilai Jurnal GRN', 'type' => 'num'], ['key' => 'status_bill', 'label' => 'Faktur Beli', 'type' => 'badge']];
                foreach ($this->md_pc->getGrnList($dari, $sampai) as $r) {
                    if ($onlyUnb && !empty($r->no_bill)) continue;
                    $out['rows'][] = ['no_terima' => $r->no_terima, 'tgl_masuk' => $r->tgl_masuk, 'nama_pemasok' => $r->nama_pemasok ?: '-', 'nama_gudang' => $r->nama_gudang ?: '-', 'total_nilai_idr' => (float) ($r->total_nilai_idr ?? 0), 'status_bill' => $r->no_bill ?: 'BELUM DITAGIH'];
                }
                break;

            case 'daftar_faktur_beli':
                $out['title'] = 'Daftar Faktur Pembelian (AP Bill)';
                $out['columns'] = [['key' => 'no_bill', 'label' => 'No. Bill', 'type' => 'text'], ['key' => 'tgl_bill', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'nama_pemasok', 'label' => 'Pemasok', 'type' => 'text'], ['key' => 'dpp_idr', 'label' => 'DPP (IDR)', 'type' => 'num'], ['key' => 'ppn_idr', 'label' => 'PPN (IDR)', 'type' => 'num'], ['key' => 'grand_total_idr', 'label' => 'Total (IDR)', 'type' => 'num'], ['key' => 'status_bayar', 'label' => 'Bayar', 'type' => 'badge']];
                if ($this->_tableExists('acc_pembelian')) {
                    $rows = $this->db->where('status_posting', 'POSTED')->where('tgl_bill >=', $dari)->where('tgl_bill <=', $sampai)->order_by('tgl_bill', 'DESC')->get('acc_pembelian')->result_array();
                    $td = $tp = $tg = 0.0;
                    foreach ($rows as $r) { $out['rows'][] = $r; $td += (float) $r['dpp_idr']; $tp += (float) $r['ppn_idr']; $tg += (float) $r['grand_total_idr']; }
                    $out['totals'] = ['nama_pemasok' => 'TOTAL PEMBELIAN', 'dpp_idr' => $td, 'ppn_idr' => $tp, 'grand_total_idr' => $tg];
                }
                break;

            case 'rincian_faktur_beli':
            case 'pembelian_barang':
            case 'pembelian_kategori':
                if ($this->_tableExists('acc_pembelian_detail') && $this->_tableExists('acc_pembelian')) {
                    if ($rep === 'rincian_faktur_beli') {
                        $out['title'] = 'Rincian Faktur Pembelian (per Item)';
                        $out['columns'] = [['key' => 'no_bill', 'label' => 'No. Bill', 'type' => 'text'], ['key' => 'tgl_bill', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'nama_pemasok', 'label' => 'Pemasok', 'type' => 'text'], ['key' => 'nama_item', 'label' => 'Barang / Jasa', 'type' => 'text'], ['key' => 'qty', 'label' => 'Qty', 'type' => 'qty'], ['key' => 'subtotal_idr', 'label' => 'Total (IDR)', 'type' => 'num']];
                        $rows = $this->db->select('p.no_bill, p.tgl_bill, p.nama_pemasok, d.nama_item, d.qty, d.subtotal_idr')
                            ->from('acc_pembelian_detail d')->join('acc_pembelian p', 'p.id=d.id_pembelian', 'inner')
                            ->where('p.status_posting', 'POSTED')->where('p.tgl_bill >=', $dari)->where('p.tgl_bill <=', $sampai)->order_by('p.tgl_bill', 'DESC')->limit(600)->get()->result_array();
                        $ts = 0.0; foreach ($rows as $r) { $out['rows'][] = $r; $ts += (float) $r['subtotal_idr']; }
                        $out['totals'] = ['nama_item' => 'TOTAL', 'subtotal_idr' => $ts];
                    } elseif ($rep === 'pembelian_barang') {
                        $out['title'] = 'Pembelian per Barang';
                        $out['columns'] = [['key' => 'nama_item', 'label' => 'Nama Barang / Item', 'type' => 'text'], ['key' => 'qty', 'label' => 'Qty Dibeli', 'type' => 'qty'], ['key' => 'total', 'label' => 'Total Pembelian (IDR)', 'type' => 'num'], ['key' => 'avg_p', 'label' => 'Harga Rata-Rata', 'type' => 'num']];
                        $rows = $this->db->select('d.nama_item, SUM(d.qty) AS qty, SUM(d.subtotal_idr) AS total', false)
                            ->from('acc_pembelian_detail d')->join('acc_pembelian p', 'p.id=d.id_pembelian', 'inner')
                            ->where('p.status_posting', 'POSTED')->where('p.tgl_bill >=', $dari)->where('p.tgl_bill <=', $sampai)->group_by('d.nama_item')->order_by('total', 'DESC')->get()->result_array();
                        $tq = $tt = 0.0;
                        foreach ($rows as $r) { $r['avg_p'] = (float) $r['qty'] > 0 ? round((float) $r['total'] / (float) $r['qty'], 2) : 0; $out['rows'][] = $r; $tq += (float) $r['qty']; $tt += (float) $r['total']; }
                        $out['totals'] = ['nama_item' => 'TOTAL', 'qty' => $tq, 'total' => $tt];
                    } else {
                        $out['title'] = 'Pembelian per Kategori Barang';
                        $out['columns'] = [['key' => 'kat', 'label' => 'Kategori Barang', 'type' => 'text'], ['key' => 'qty', 'label' => 'Qty', 'type' => 'qty'], ['key' => 'total', 'label' => 'Total Pembelian (IDR)', 'type' => 'num']];
                        $rows = $this->db->select("COALESCE(kb.nama_kategori,'Beban / Non-Kategori') AS kat, SUM(d.qty) AS qty, SUM(d.subtotal_idr) AS total", false)
                            ->from('acc_pembelian_detail d')->join('acc_pembelian p', 'p.id=d.id_pembelian', 'inner')
                            ->join('barang b', 'b.id_barang=d.id_barang', 'left')->join('kategori_barang kb', 'kb.id_kategori=b.id_kategori', 'left')
                            ->where('p.status_posting', 'POSTED')->where('p.tgl_bill >=', $dari)->where('p.tgl_bill <=', $sampai)->group_by('kb.nama_kategori')->order_by('total', 'DESC')->get()->result_array();
                        $tt = 0.0; foreach ($rows as $r) { $out['rows'][] = $r; $tt += (float) $r['total']; }
                        $out['totals'] = ['kat' => 'TOTAL', 'total' => $tt];
                    }
                }
                break;

            case 'pembelian_pemasok':
                $out['title'] = 'Pembelian per Pemasok';
                $out['columns'] = [['key' => 'nama_pemasok', 'label' => 'Pemasok', 'type' => 'text'], ['key' => 'cnt', 'label' => 'Faktur', 'type' => 'qty'], ['key' => 'dpp', 'label' => 'DPP', 'type' => 'num'], ['key' => 'ppn', 'label' => 'PPN', 'type' => 'num'], ['key' => 'tot', 'label' => 'Total (IDR)', 'type' => 'num'], ['key' => 'sisa', 'label' => 'Sisa Utang', 'type' => 'num']];
                if ($this->_tableExists('acc_pembelian')) {
                    $rows = $this->db->select('nama_pemasok, COUNT(id) AS cnt, SUM(dpp_idr) AS dpp, SUM(ppn_idr) AS ppn, SUM(grand_total_idr) AS tot, SUM(sisa_hutang_idr) AS sisa', false)
                        ->from('acc_pembelian')->where('status_posting', 'POSTED')->where('tgl_bill >=', $dari)->where('tgl_bill <=', $sampai)->group_by('nama_pemasok')->order_by('tot', 'DESC')->get()->result_array();
                    $td = $tp = $tt = $ts = 0.0;
                    foreach ($rows as $r) { $out['rows'][] = $r; $td += (float) $r['dpp']; $tp += (float) $r['ppn']; $tt += (float) $r['tot']; $ts += (float) $r['sisa']; }
                    $out['totals'] = ['nama_pemasok' => 'TOTAL', 'dpp' => $td, 'ppn' => $tp, 'tot' => $tt, 'sisa' => $ts];
                }
                break;

            case 'retur_pembelian':
                $out['title'] = 'Daftar Retur Pembelian (Debit Note)';
                $out['columns'] = [['key' => 'no_retur', 'label' => 'No. Retur', 'type' => 'text'], ['key' => 'tgl_retur', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'nama_pemasok', 'label' => 'Pemasok', 'type' => 'text'], ['key' => 'grand_total_idr', 'label' => 'Total Retur (IDR)', 'type' => 'num'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                if ($this->_tableExists('acc_retur_pembelian')) {
                    $rows = $this->db->select("no_retur, tgl_retur, nama_pemasok, total_retur_idr AS grand_total_idr, status", false)
                        ->from('acc_retur_pembelian')
                        ->where('status !=', 'VOID')->where('tgl_retur >=', $dari)->where('tgl_retur <=', $sampai)->order_by('tgl_retur', 'DESC')->get()->result_array();
                    $tt = 0.0; foreach ($rows as $r) { $out['rows'][] = $r; $tt += (float) $r['grand_total_idr']; }
                    $out['totals'] = ['nama_pemasok' => 'TOTAL RETUR BELI', 'grand_total_idr' => $tt];
                }
                break;

            case 'rincian_landed_cost':
                $out['title'] = 'Rincian Alokasi Landed Cost & PIB Impor';
                $out['columns'] = [['key' => 'no_dokumen', 'label' => 'No. Landed Cost', 'type' => 'text'], ['key' => 'tgl_dokumen', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'no_pib', 'label' => 'No. PIB / AWB', 'type' => 'text'], ['key' => 'total_biaya_idr', 'label' => 'Total Landed Cost', 'type' => 'num'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                if ($this->_tableExists('acc_landed_cost')) {
                    $rows = $this->db->select("no_dokumen, tgl_transaksi AS tgl_dokumen, no_pib, total_landed_cost_idr AS total_biaya_idr, status", false)
                        ->from('acc_landed_cost')
                        ->where('status !=', 'VOID')->where('tgl_transaksi >=', $dari)->where('tgl_transaksi <=', $sampai)->order_by('tgl_transaksi', 'DESC')->get()->result_array();
                    $tt = 0.0; foreach ($rows as $r) { $out['rows'][] = $r; $tt += (float) $r['total_biaya_idr']; }
                    $out['totals'] = ['no_pib' => 'TOTAL LANDED COST', 'total_biaya_idr' => $tt];
                }
                break;

            case 'daftar_pr_po_beli':
                $this->load->model('Md_acc_purchase_cycle', 'md_pc');
                $out['title'] = 'Daftar Permintaan (PR) & Pesanan Pembelian (PO)';
                $out['columns'] = [['key' => 'sumber', 'label' => 'Tipe', 'type' => 'badge'], ['key' => 'no_po', 'label' => 'No. Dokumen', 'type' => 'text'], ['key' => 'tgl_po', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'nama_pemasok', 'label' => 'Pemasok / Pemohon', 'type' => 'text'], ['key' => 'grand_total_idr', 'label' => 'Nilai (IDR)', 'type' => 'num'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                foreach ($this->md_pc->getPrList() as $pr) $out['rows'][] = ['sumber' => 'PR', 'no_po' => $pr->no_pr, 'tgl_po' => $pr->tgl_pr, 'nama_pemasok' => $pr->pemohon ?: '-', 'grand_total_idr' => (float) $pr->est_total, 'status' => $pr->status];
                foreach ($this->md_pc->getPoList() as $po) $out['rows'][] = ['sumber' => 'PO-' . $po->sumber, 'no_po' => $po->no_po, 'tgl_po' => $po->tgl_po, 'nama_pemasok' => $po->nama_pemasok ?: '-', 'grand_total_idr' => (float) $po->grand_total_idr, 'status' => $po->status];
                break;

            case 'harga_klaim_pemasok':
                $this->load->model('Md_acc_purchase_cycle', 'md_pc');
                $out['title'] = 'Daftar Harga Pemasok & Klaim Vendor';
                $out['columns'] = [['key' => 'tipe', 'label' => 'Jenis', 'type' => 'badge'], ['key' => 'nama_pemasok', 'label' => 'Pemasok', 'type' => 'text'], ['key' => 'barang', 'label' => 'Barang', 'type' => 'text'], ['key' => 'tgl', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'nilai', 'label' => 'Harga / Qty', 'type' => 'num'], ['key' => 'info', 'label' => 'Status / Catatan', 'type' => 'text']];
                foreach ($this->md_pc->getHargaPemasokList() as $hp) $out['rows'][] = ['tipe' => 'HARGA', 'nama_pemasok' => $hp->nama_pemasok, 'barang' => ($hp->kode_barang ?: '') . ' ' . ($hp->nama_barang ?: ''), 'tgl' => $hp->tgl_berlaku, 'nilai' => (float) $hp->harga_beli, 'info' => $hp->currency_code . ' | Lead ' . $hp->lead_time_hari . ' hr'];
                foreach ($this->md_pc->getKlaimPemasokList() as $kl) $out['rows'][] = ['tipe' => 'KLAIM', 'nama_pemasok' => $kl->nama_pemasok, 'barang' => $kl->nama_barang, 'tgl' => $kl->tgl_klaim, 'nilai' => (float) $kl->qty, 'info' => $kl->status . ' — ' . ($kl->alasan ?: '')];
                break;

            /* ---------- 10. PERSEDIAAN & 11. GUDANG ---------- */
            case 'valuasi_stok_saat_ini':
                $this->load->model('Md_acc_inventory', 'md_inv');
                $d = $this->md_inv->getValuationSummary(['id_gudang' => $idGdg, 'only_stock' => $zero ? '0' : '1']);
                $out['title'] = 'Kuantitas & Valuasi Persediaan Saat Ini';
                $out['period_label'] = $fmtAsOf($asOf);
                $out['columns'] = [['key' => 'kode_barang', 'label' => 'Kode', 'type' => 'text'], ['key' => 'nama_barang', 'label' => 'Nama Barang', 'type' => 'text'], ['key' => 'nama_kategori', 'label' => 'Kategori', 'type' => 'text'], ['key' => 'phys_qty', 'label' => 'Qty Fisik', 'type' => 'qty'], ['key' => 'layer_qty', 'label' => 'Qty Layer', 'type' => 'qty'], ['key' => 'unit_cost_eff', 'label' => 'HPP/Unit', 'type' => 'num'], ['key' => 'layer_value', 'label' => 'Nilai Valuasi (IDR)', 'type' => 'num']];
                foreach (($d['rows'] ?? []) as $r) $out['rows'][] = (array) $r;
                $out['totals'] = ['nama_barang' => 'TOTAL VALUASI', 'phys_qty' => $d['stats']['total_phys'] ?? 0, 'layer_qty' => $d['stats']['total_qty'] ?? 0, 'layer_value' => $d['stats']['total_value'] ?? 0];
                break;

            case 'rincian_kartu_stok':
                $out['title'] = 'Rincian Mutasi Kartu Stok Persediaan';
                $out['columns'] = [['key' => 'tgl_transaksi', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'nama_barang', 'label' => 'Barang', 'type' => 'text'], ['key' => 'nama_gudang', 'label' => 'Gudang', 'type' => 'text'], ['key' => 'jenis_mutasi', 'label' => 'Mutasi', 'type' => 'badge'], ['key' => 'sumber_no', 'label' => 'No. Dok', 'type' => 'text'], ['key' => 'qty_masuk', 'label' => 'Masuk', 'type' => 'qty'], ['key' => 'qty_keluar', 'label' => 'Keluar', 'type' => 'qty'], ['key' => 'nilai_mutasi_idr', 'label' => 'Nilai (IDR)', 'type' => 'num']];
                if ($this->_tableExists('acc_kartu_stok')) {
                    $this->db->select('k.tgl_transaksi, b.nama_barang, g.nama_gudang, k.jenis_mutasi, k.sumber_no, k.qty_masuk, k.qty_keluar, k.nilai_mutasi_idr')
                        ->from('acc_kartu_stok k')->join('barang b', 'b.id_barang=k.id_barang', 'left')->join('gudang g', 'g.id_gudang=k.id_gudang', 'left')
                        ->where('k.tgl_transaksi >=', $dari)->where('k.tgl_transaksi <=', $sampai);
                    if ($idGdg > 0) $this->db->where('k.id_gudang', $idGdg);
                    $rows = $this->db->order_by('k.tgl_transaksi', 'DESC')->limit(500)->get()->result_array();
                    $ti = $to = $tv = 0.0;
                    foreach ($rows as $r) { $out['rows'][] = $r; $ti += (float) $r['qty_masuk']; $to += (float) $r['qty_keluar']; $tv += (float) $r['nilai_mutasi_idr']; }
                    $out['totals'] = ['nama_barang' => 'TOTAL MUTASI', 'qty_masuk' => $ti, 'qty_keluar' => $to, 'nilai_mutasi_idr' => $tv];
                }
                break;

            case 'barang_stok_minimum':
                $this->load->model('Md_acc_inv_ext', 'md_ie');
                $out['title'] = 'Daftar Barang Stok Minimum / Reorder Alert';
                $out['period_label'] = $fmtAsOf($asOf);
                $out['columns'] = [['key' => 'kode_barang', 'label' => 'Kode', 'type' => 'text'], ['key' => 'nama_barang', 'label' => 'Nama Barang', 'type' => 'text'], ['key' => 'qty_stok', 'label' => 'Stok Saat Ini', 'type' => 'qty'], ['key' => 'stok_minimum', 'label' => 'Batas Minimum', 'type' => 'qty'], ['key' => 'kekurangan', 'label' => 'Kekurangan', 'type' => 'qty']];
                foreach ($this->md_ie->getStokMinimumAlert() as $r) $out['rows'][] = (array) $r;
                break;

            case 'umur_persediaan':
            case 'stok_batch_expired':
                $out['title'] = $rep === 'umur_persediaan' ? 'Umur Persediaan (Inventory Aging / Slow Moving)' : 'Stok per Batch & Tanggal Masuk';
                $out['period_label'] = $fmtAsOf($asOf);
                $out['columns'] = [['key' => 'kode_barang', 'label' => 'Kode', 'type' => 'text'], ['key' => 'nama_barang', 'label' => 'Barang', 'type' => 'text'], ['key' => 'nama_gudang', 'label' => 'Gudang', 'type' => 'text'], ['key' => 'no_batch', 'label' => 'No. Batch', 'type' => 'text'], ['key' => 'tgl_masuk', 'label' => 'Tgl Masuk', 'type' => 'date'], ['key' => 'umur', 'label' => 'Umur (Hr)', 'type' => 'qty'], ['key' => 'qty_sisa', 'label' => 'Qty Sisa', 'type' => 'qty'], ['key' => 'nilai', 'label' => 'Nilai (IDR)', 'type' => 'num']];
                if ($this->_tableExists('acc_stok_layer')) {
                    $rows = $this->db->select('b.kode_barang, b.nama_barang, g.nama_gudang, l.no_batch, l.tgl_masuk, l.qty_sisa, (l.qty_sisa * l.total_unit_cost_idr) AS nilai', false)
                        ->from('acc_stok_layer l')->join('barang b', 'b.id_barang=l.id_barang', 'left')->join('gudang g', 'g.id_gudang=l.id_gudang', 'left')
                        ->where('l.qty_sisa >', 0)->order_by('l.tgl_masuk', 'ASC')->limit(500)->get()->result_array();
                    $asTs = strtotime($asOf); $tq = $tv = 0.0;
                    foreach ($rows as $r) {
                        $r['umur'] = max(0, (int) floor(($asTs - strtotime($r['tgl_masuk'] ?: $asOf)) / 86400));
                        $out['rows'][] = $r; $tq += (float) $r['qty_sisa']; $tv += (float) $r['nilai'];
                    }
                    $out['totals'] = ['nama_barang' => 'TOTAL STOK AKTIF', 'qty_sisa' => $tq, 'nilai' => $tv];
                }
                break;

            case 'penyesuaian_persediaan':
                $out['title'] = 'Rincian Penyesuaian Persediaan & Stock Opname';
                $out['columns'] = [['key' => 'no_adjustment', 'label' => 'No. Dokumen', 'type' => 'text'], ['key' => 'tgl_adjustment', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'tipe_adjustment', 'label' => 'Tipe', 'type' => 'badge'], ['key' => 'nama_gudang', 'label' => 'Gudang', 'type' => 'text'], ['key' => 'keterangan', 'label' => 'Keterangan', 'type' => 'text'], ['key' => 'total_nilai_idr', 'label' => 'Dampak Nilai (IDR)', 'type' => 'num'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                if ($this->_tableExists('acc_stock_adjustment')) {
                    $rows = $this->db->select('a.no_adjustment, a.tgl_adjustment, a.tipe_adjustment, g.nama_gudang, a.keterangan, (COALESCE(a.total_nilai_in_idr, 0) - COALESCE(a.total_nilai_out_idr, 0)) AS total_nilai_idr, a.status', false)
                        ->from('acc_stock_adjustment a')->join('gudang g', 'g.id_gudang=a.id_gudang', 'left')
                        ->where('a.tgl_adjustment >=', $dari)->where('a.tgl_adjustment <=', $sampai)->order_by('a.tgl_adjustment', 'DESC')->get()->result_array();
                    $tv = 0.0; foreach ($rows as $r) { $out['rows'][] = $r; $tv += (float) $r['total_nilai_idr']; }
                    $out['totals'] = ['keterangan' => 'TOTAL PENYESUAIAN', 'total_nilai_idr' => $tv];
                }
                break;

            case 'daftar_harga_margin':
            case 'daftar_barang_jasa':
                $this->load->model('Md_acc_inv_ext', 'md_ie');
                $out['title'] = $rep === 'daftar_harga_margin' ? 'Daftar Harga Jual, HPP & Estimasi Margin' : 'Daftar Master Barang & Jasa';
                $out['columns'] = [['key' => 'kode_barang', 'label' => 'Kode', 'type' => 'text'], ['key' => 'nama_barang', 'label' => 'Nama Barang / Jasa', 'type' => 'text'], ['key' => 'tipe_barang', 'label' => 'Tipe', 'type' => 'badge'], ['key' => 'nama_kategori', 'label' => 'Kategori', 'type' => 'text'], ['key' => 'avg_cost_idr', 'label' => 'HPP Avg', 'type' => 'num'], ['key' => 'harga_jual_default', 'label' => 'Harga Jual', 'type' => 'num'], ['key' => 'margin_pct', 'label' => 'Est. Margin %', 'type' => 'pct']];
                foreach ($this->md_ie->getBarangMaster('') as $b) {
                    $hj = (float) ($b->harga_jual_default ?? 0); $hpp = (float) ($b->avg_cost_idr ?: $b->harga_beli_terakhir ?: 0);
                    $mp = $hj > 0 ? round((($hj - $hpp) / $hj) * 100, 1) : 0.0;
                    $out['rows'][] = ['kode_barang' => $b->kode_barang, 'nama_barang' => $b->nama_barang, 'tipe_barang' => $b->tipe_barang ?: 'PERSEDIAAN', 'nama_kategori' => $b->nama_kategori ?: '-', 'avg_cost_idr' => $hpp, 'harga_jual_default' => $hj, 'margin_pct' => $mp];
                }
                break;

            case 'kuantitas_per_gudang':
                $this->load->model('Md_acc_inv_ext', 'md_ie');
                $out['title'] = 'Kuantitas & Nilai Barang per Gudang';
                $out['period_label'] = $fmtAsOf($asOf);
                $out['columns'] = [['key' => 'nama_gudang', 'label' => 'Gudang', 'type' => 'text'], ['key' => 'kode_barang', 'label' => 'Kode', 'type' => 'text'], ['key' => 'nama_barang', 'label' => 'Nama Barang', 'type' => 'text'], ['key' => 'qty_sisa', 'label' => 'Qty', 'type' => 'qty'], ['key' => 'nilai_idr', 'label' => 'Nilai Valuasi (IDR)', 'type' => 'num']];
                $tq = $tv = 0.0;
                foreach ($this->md_ie->getBarangPerGudang($idGdg) as $r) { $out['rows'][] = (array) $r; $tq += (float) $r->qty_sisa; $tv += (float) $r->nilai_idr; }
                $out['totals'] = ['nama_barang' => 'TOTAL', 'qty_sisa' => $tq, 'nilai_idr' => $tv];
                break;

            case 'ringkasan_nilai_gudang':
                $out['title'] = 'Ringkasan Nilai Persediaan per Gudang';
                $out['period_label'] = $fmtAsOf($asOf);
                $out['columns'] = [['key' => 'nama_gudang', 'label' => 'Nama Gudang', 'type' => 'text'], ['key' => 'jml_sku', 'label' => 'Jml SKU', 'type' => 'qty'], ['key' => 'tot_qty', 'label' => 'Total Qty', 'type' => 'qty'], ['key' => 'tot_nilai', 'label' => 'Total Nilai Persediaan (IDR)', 'type' => 'num']];
                if ($this->_tableExists('acc_stok_layer')) {
                    $rows = $this->db->select("COALESCE(g.nama_gudang,'Gudang Utama') AS nama_gudang, COUNT(DISTINCT l.id_barang) AS jml_sku, SUM(l.qty_sisa) AS tot_qty, SUM(l.qty_sisa * l.total_unit_cost_idr) AS tot_nilai", false)
                        ->from('acc_stok_layer l')->join('gudang g', 'g.id_gudang=l.id_gudang', 'left')->where('l.qty_sisa >', 0)->group_by('g.nama_gudang')->order_by('tot_nilai', 'DESC')->get()->result_array();
                    $tq = $tv = 0.0;
                    foreach ($rows as $r) { $out['rows'][] = $r; $tq += (float) $r['tot_qty']; $tv += (float) $r['tot_nilai']; }
                    $out['totals'] = ['nama_gudang' => 'TOTAL SEMUA GUDANG', 'tot_qty' => $tq, 'tot_nilai' => $tv];
                }
                break;

            case 'mutasi_per_gudang':
                $out['title'] = 'Mutasi Masuk & Keluar per Gudang';
                $out['columns'] = [['key' => 'nama_gudang', 'label' => 'Gudang', 'type' => 'text'], ['key' => 'qty_in', 'label' => 'Qty Masuk', 'type' => 'qty'], ['key' => 'qty_out', 'label' => 'Qty Keluar', 'type' => 'qty'], ['key' => 'val_in', 'label' => 'Nilai Masuk', 'type' => 'num'], ['key' => 'val_out', 'label' => 'Nilai Keluar', 'type' => 'num']];
                if ($this->_tableExists('acc_kartu_stok')) {
                    $rows = $this->db->select("COALESCE(g.nama_gudang,'Gudang') AS nama_gudang, SUM(k.qty_masuk) AS qty_in, SUM(k.qty_keluar) AS qty_out, SUM(CASE WHEN k.qty_masuk>0 THEN k.nilai_mutasi_idr ELSE 0 END) AS val_in, SUM(CASE WHEN k.qty_keluar>0 THEN ABS(k.nilai_mutasi_idr) ELSE 0 END) AS val_out", false)
                        ->from('acc_kartu_stok k')->join('gudang g', 'g.id_gudang=k.id_gudang', 'left')
                        ->where('k.tgl_transaksi >=', $dari)->where('k.tgl_transaksi <=', $sampai)->group_by('g.nama_gudang')->get()->result_array();
                    foreach ($rows as $r) $out['rows'][] = $r;
                }
                break;

            case 'pemindahan_barang':
                $out['title'] = 'Daftar Pemindahan Barang Antar Gudang';
                $out['columns'] = [['key' => 'no_pemindahan', 'label' => 'No. Transfer', 'type' => 'text'], ['key' => 'tgl_pemindahan', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'asal', 'label' => 'Gudang Asal', 'type' => 'text'], ['key' => 'tujuan', 'label' => 'Gudang Tujuan', 'type' => 'text'], ['key' => 'total_nilai_idr', 'label' => 'Total Nilai (IDR)', 'type' => 'num'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                if ($this->_tableExists('acc_pemindahan_barang')) {
                    $rows = $this->db->select('t.no_pemindahan, t.tgl_pemindahan, ga.nama_gudang AS asal, gt.nama_gudang AS tujuan, t.total_nilai_idr, t.status')
                        ->from('acc_pemindahan_barang t')->join('gudang ga', 'ga.id_gudang=t.id_gudang_asal', 'left')->join('gudang gt', 'gt.id_gudang=t.id_gudang_tujuan', 'left')
                        ->where('t.tgl_pemindahan >=', $dari)->where('t.tgl_pemindahan <=', $sampai)->order_by('t.tgl_pemindahan', 'DESC')->get()->result_array();
                    $tv = 0.0; foreach ($rows as $r) { $out['rows'][] = $r; $tv += (float) $r['total_nilai_idr']; }
                    $out['totals'] = ['tujuan' => 'TOTAL', 'total_nilai_idr' => $tv];
                }
                break;

            case 'permintaan_barang_gdg':
                $this->load->model('Md_acc_inv_ext', 'md_ie');
                $out['title'] = 'Daftar Permintaan Barang Antar Gudang';
                $out['columns'] = [['key' => 'no_permintaan', 'label' => 'No. MR', 'type' => 'text'], ['key' => 'tgl_permintaan', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'gudang_asal', 'label' => 'Gudang Asal', 'type' => 'text'], ['key' => 'gudang_tujuan', 'label' => 'Gudang Tujuan', 'type' => 'text'], ['key' => 'pemohon', 'label' => 'Pemohon', 'type' => 'text'], ['key' => 'jml_item', 'label' => 'Item', 'type' => 'qty'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                foreach ($this->md_ie->getPermintaanBarangList() as $r) $out['rows'][] = (array) $r;
                break;

            /* ---------- 12. PEKERJAAN PESANAN & 13. MANUFAKTUR ---------- */
            case 'daftar_job_order':
            case 'penyelesaian_job':
                $this->load->model('Md_acc_manufacturing', 'md_mfg');
                $out['title'] = $rep === 'penyelesaian_job' ? 'Penyelesaian Pekerjaan Pesanan & HPP' : 'Daftar Pekerjaan Pesanan (Job Order)';
                $out['columns'] = [['key' => 'no_pekerjaan', 'label' => 'No. Job', 'type' => 'text'], ['key' => 'tgl_pekerjaan', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'deskripsi', 'label' => 'Deskripsi', 'type' => 'text'], ['key' => 'total_bahan_idr', 'label' => 'Bahan Baku', 'type' => 'num'], ['key' => 'total_beban_idr', 'label' => 'Biaya Lain', 'type' => 'num'], ['key' => 'total_biaya_idr', 'label' => 'Total Biaya', 'type' => 'num'], ['key' => 'hpp_unit_hasil', 'label' => 'HPP/Unit', 'type' => 'num'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                $tb = 0.0;
                foreach ($this->md_mfg->getJobList() as $r) {
                    if ($rep === 'penyelesaian_job' && $r->status !== 'SELESAI') continue;
                    $out['rows'][] = (array) $r; $tb += (float) $r->total_biaya_idr;
                }
                $out['totals'] = ['deskripsi' => 'TOTAL BIAYA JOB', 'total_biaya_idr' => $tb];
                break;

            case 'rincian_bahan_job':
                $out['title'] = 'Rincian Pemakaian Bahan & Biaya Pekerjaan Pesanan';
                $out['columns'] = [['key' => 'no_pekerjaan', 'label' => 'No. Job', 'type' => 'text'], ['key' => 'tipe', 'label' => 'Komponen', 'type' => 'badge'], ['key' => 'uraian', 'label' => 'Bahan / Biaya', 'type' => 'text'], ['key' => 'qty', 'label' => 'Qty', 'type' => 'qty'], ['key' => 'total_idr', 'label' => 'Total (IDR)', 'type' => 'num']];
                $tt = 0.0;
                if ($this->_tableExists('acc_job_material')) {
                    foreach ($this->db->select('j.no_pekerjaan, "BAHAN" AS tipe, m.nama_barang AS uraian, m.qty, m.total_idr', false)->from('acc_job_material m')->join('acc_job_order j', 'j.id=m.id_job', 'inner')->get()->result_array() as $r) { $out['rows'][] = $r; $tt += (float) $r['total_idr']; }
                }
                if ($this->_tableExists('acc_job_expense')) {
                    foreach ($this->db->select('j.no_pekerjaan, "BIAYA" AS tipe, e.uraian, 1 AS qty, e.nominal_idr AS total_idr', false)->from('acc_job_expense e')->join('acc_job_order j', 'j.id=e.id_job', 'inner')->get()->result_array() as $r) { $out['rows'][] = $r; $tt += (float) $r['total_idr']; }
                }
                $out['totals'] = ['uraian' => 'TOTAL', 'total_idr' => $tt];
                break;

            case 'mfg_daftar_bom':
                $this->load->model('Md_acc_manufacturing', 'md_mfg');
                $out['title'] = 'Daftar Formula Produksi (Bill of Materials)';
                $out['columns'] = [['key' => 'kode_bom', 'label' => 'Kode BOM', 'type' => 'text'], ['key' => 'nama_bom', 'label' => 'Nama Formula', 'type' => 'text'], ['key' => 'nama_produk', 'label' => 'Produk Jadi', 'type' => 'text'], ['key' => 'qty_hasil', 'label' => 'Qty Hasil', 'type' => 'qty'], ['key' => 'jml_bahan', 'label' => 'Bahan', 'type' => 'qty'], ['key' => 'total_estimasi_hpp', 'label' => 'Est. HPP Standar', 'type' => 'num']];
                foreach ($this->md_mfg->getBomList() as $r) $out['rows'][] = (array) $r;
                break;

            case 'mfg_daftar_wo':
            case 'mfg_varians_biaya':
                $this->load->model('Md_acc_manufacturing', 'md_mfg');
                $out['title'] = $rep === 'mfg_varians_biaya' ? 'Laporan Biaya Produksi & Varians Manufaktur' : 'Daftar & Status Perintah Kerja (Work Order)';
                $out['columns'] = [['key' => 'no_wo', 'label' => 'No. WO', 'type' => 'text'], ['key' => 'tgl_wo', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'nama_produk', 'label' => 'Produk Jadi', 'type' => 'text'], ['key' => 'qty_rencana', 'label' => 'Rencana', 'type' => 'qty'], ['key' => 'qty_selesai', 'label' => 'Selesai', 'type' => 'qty'], ['key' => 'biaya_standar_total', 'label' => 'Biaya Standar', 'type' => 'num'], ['key' => 'biaya_aktual', 'label' => 'Biaya Aktual', 'type' => 'num'], ['key' => 'varians_idr', 'label' => 'Varians', 'type' => 'num'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                $ts = $ta = $tv = 0.0;
                foreach ($this->md_mfg->getWoList() as $r) {
                    $act = round((float) $r->biaya_bahan_aktual + (float) $r->biaya_konversi_aktual, 2);
                    $row = (array) $r; $row['biaya_aktual'] = $act;
                    $out['rows'][] = $row; $ts += (float) $r->biaya_standar_total; $ta += $act; $tv += (float) $r->varians_idr;
                }
                $out['totals'] = ['nama_produk' => 'TOTAL PRODUKSI', 'biaya_standar_total' => $ts, 'biaya_aktual' => $ta, 'varians_idr' => $tv];
                break;

            case 'mfg_bahan_baku':
                $this->load->model('Md_acc_manufacturing', 'md_mfg');
                $out['title'] = 'Pemakaian & Pengembalian Bahan Baku Manufaktur';
                $out['columns'] = [['key' => 'no_trx', 'label' => 'No. Trx', 'type' => 'text'], ['key' => 'tgl_trx', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'no_wo', 'label' => 'No. WO', 'type' => 'text'], ['key' => 'jenis', 'label' => 'Jenis', 'type' => 'badge'], ['key' => 'nama_barang', 'label' => 'Bahan Baku', 'type' => 'text'], ['key' => 'qty', 'label' => 'Qty', 'type' => 'qty'], ['key' => 'total_idr', 'label' => 'Total Nilai (IDR)', 'type' => 'num']];
                $tt = 0.0; foreach ($this->md_mfg->getMaterialTrxList() as $r) { $out['rows'][] = (array) $r; $tt += (float) $r->total_idr; }
                $out['totals'] = ['nama_barang' => 'TOTAL', 'total_idr' => $tt];
                break;

            case 'mfg_barang_jadi':
                $this->load->model('Md_acc_manufacturing', 'md_mfg');
                $out['title'] = 'Penyelesaian Barang Jadi & HPP Produksi';
                $out['columns'] = [['key' => 'no_selesai', 'label' => 'No. Dok', 'type' => 'text'], ['key' => 'tgl_selesai', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'no_wo', 'label' => 'No. WO', 'type' => 'text'], ['key' => 'nama_produk', 'label' => 'Produk Jadi', 'type' => 'text'], ['key' => 'qty_hasil', 'label' => 'Qty', 'type' => 'qty'], ['key' => 'hpp_per_unit', 'label' => 'HPP/Unit', 'type' => 'num'], ['key' => 'total_hpp_idr', 'label' => 'Total HPP', 'type' => 'num']];
                $tt = 0.0; foreach ($this->md_mfg->getFinishList() as $r) { $out['rows'][] = (array) $r; $tt += (float) $r->total_hpp_idr; }
                $out['totals'] = ['nama_produk' => 'TOTAL BARANG JADI', 'total_hpp_idr' => $tt];
                break;

            /* ---------- 14. ASET TETAP ---------- */
            case 'daftar_aset_tetap':
            case 'penyusutan_komersial':
            case 'penyusutan_fiskal':
            case 'komersial_vs_fiskal_aset':
                $this->load->model('Md_acc_closing', 'md_cl');
                $bln = (int) date('n', strtotime($asOf));
                $thn = (int) date('Y', strtotime($asOf));
                $rows = $this->md_cl->getAssetsWithDepreciationPreview($thn, $bln);
                $fiscalLifeMap = [1 => 48, 2 => 96, 3 => 192, 4 => 240];

                if ($rep === 'komersial_vs_fiskal_aset') {
                    $out['title'] = "Perbandingan Penyusutan Komersial vs Fiskal ({$bln}/{$thn})";
                    $out['columns'] = [['key' => 'kode', 'label' => 'Kode', 'type' => 'text'], ['key' => 'nama', 'label' => 'Nama Aset', 'type' => 'text'], ['key' => 'kel', 'label' => 'Kel. Fiskal', 'type' => 'badge'], ['key' => 'perolehan', 'label' => 'Perolehan', 'type' => 'num'], ['key' => 'kom_bln', 'label' => 'Susut Komersial', 'type' => 'num'], ['key' => 'fis_bln', 'label' => 'Susut Fiskal', 'type' => 'num'], ['key' => 'beda', 'label' => 'Selisih Koreksi', 'type' => 'num']];
                    $tp = $tk = $tf = $tb = 0.0;
                    foreach ($rows as $a) {
                        $kl  = (int) ($a->kelompok_fiskal ?? 1);
                        $fl  = $fiscalLifeMap[$kl] ?? 48;
                        $fis = !empty($a->is_disusutkan) ? round(((float) $a->nilai_perolehan_num) / $fl, 2) : 0.0;
                        $kom = round((float) $a->preview_beban, 2);
                        $bd  = round($kom - $fis, 2);
                        $out['rows'][] = ['kode' => $a->kode ?: '-', 'nama' => $a->nama, 'kel' => 'Kel. ' . $kl, 'perolehan' => $a->nilai_perolehan_num, 'kom_bln' => $kom, 'fis_bln' => $fis, 'beda' => $bd];
                        $tp += $a->nilai_perolehan_num; $tk += $kom; $tf += $fis; $tb += $bd;
                    }
                    $out['totals'] = ['nama' => 'TOTAL', 'perolehan' => $tp, 'kom_bln' => $tk, 'fis_bln' => $tf, 'beda' => $tb];
                } else {
                    $isFiskal = ($rep === 'penyusutan_fiskal');
                    $out['title'] = $isFiskal ? "Penyusutan Aset Tetap Fiskal ({$bln}/{$thn})" : ($rep === 'penyusutan_komersial' ? "Rincian Penyusutan Aset Komersial ({$bln}/{$thn})" : 'Daftar Aset Tetap Lengkap');
                    $out['period_label'] = $fmtAsOf($asOf);
                    $out['columns'] = [['key' => 'kode', 'label' => 'Kode', 'type' => 'text'], ['key' => 'nama', 'label' => 'Nama Aset', 'type' => 'text'], ['key' => 'kategori', 'label' => 'Kategori', 'type' => 'text'], ['key' => 'tgl_pembelian', 'label' => 'Tgl Beli', 'type' => 'date'], ['key' => 'perolehan', 'label' => 'Harga Perolehan', 'type' => 'num'], ['key' => 'akum', 'label' => 'Akum. Penyusutan', 'type' => 'num'], ['key' => 'beban', 'label' => 'Susut Bulan Ini', 'type' => 'num'], ['key' => 'nb', 'label' => 'Nilai Buku', 'type' => 'num']];
                    $tp = $ta = $tb = $tn = 0.0;
                    foreach ($rows as $a) {
                        $fl  = $fiscalLifeMap[(int) ($a->kelompok_fiskal ?? 1)] ?? 48;
                        $bbn = $isFiskal ? (!empty($a->is_disusutkan) ? round(((float) $a->nilai_perolehan_num) / $fl, 2) : 0.0) : (float) $a->preview_beban;
                        $out['rows'][] = ['kode' => $a->kode ?: '-', 'nama' => $a->nama, 'kategori' => $a->kategori ?: '-', 'tgl_pembelian' => $a->tgl_pembelian ?: '-', 'perolehan' => $a->nilai_perolehan_num, 'akum' => $a->akumulasi_sebelumnya, 'beban' => $bbn, 'nb' => $a->nilai_buku_akhir];
                        $tp += $a->nilai_perolehan_num; $ta += $a->akumulasi_sebelumnya; $tb += $bbn; $tn += $a->nilai_buku_akhir;
                    }
                    $out['totals'] = ['nama' => 'TOTAL ASET TETAP', 'perolehan' => $tp, 'akum' => $ta, 'beban' => $tb, 'nb' => $tn];
                }
                break;

            case 'aset_per_kategori_lokasi':
                $this->load->model('Md_acc_assets_ext', 'md_ae');
                $out['title'] = 'Aset Tetap per Kategori & Lokasi';
                $out['period_label'] = $fmtAsOf($asOf);
                $out['columns'] = [['key' => 'kategori', 'label' => 'Kategori Aset', 'type' => 'text'], ['key' => 'lokasi', 'label' => 'Lokasi / Cabang', 'type' => 'text'], ['key' => 'unit', 'label' => 'Jml Unit', 'type' => 'qty'], ['key' => 'nilai', 'label' => 'Total Perolehan (IDR)', 'type' => 'num']];
                $grp = [];
                foreach ($this->md_ae->getAsetList() as $a) {
                    if ((int) ($a->dijual ?? 0) === 2) continue;
                    $k = ($a->kategori ?: 'Umum') . '||' . ($a->lokasi_aset ?? 'Kantor Pusat');
                    if (!isset($grp[$k])) $grp[$k] = ['kategori' => $a->kategori ?: 'Umum', 'lokasi' => $a->lokasi_aset ?? 'Kantor Pusat', 'unit' => 0, 'nilai' => 0.0];
                    $grp[$k]['unit']++; $grp[$k]['nilai'] += (float) $a->nilai_num;
                }
                $tu = 0; $tv = 0.0;
                foreach ($grp as $g) { $out['rows'][] = $g; $tu += $g['unit']; $tv += $g['nilai']; }
                $out['totals'] = ['kategori' => 'TOTAL', 'unit' => $tu, 'nilai' => $tv];
                break;

            case 'histori_perubahan_aset':
                $this->load->model('Md_acc_assets_ext', 'md_ae');
                $out['title'] = 'Histori Perubahan, Revaluasi & Mutasi Lokasi Aset';
                $out['columns'] = [['key' => 'jenis', 'label' => 'Jenis', 'type' => 'badge'], ['key' => 'no', 'label' => 'No. Dok', 'type' => 'text'], ['key' => 'tgl', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'nama', 'label' => 'Nama Aset', 'type' => 'text'], ['key' => 'detail', 'label' => 'Rincian Perubahan', 'type' => 'text'], ['key' => 'selisih', 'label' => 'Selisih Nilai', 'type' => 'num']];
                foreach ($this->md_ae->getPerubahanList() as $r) $out['rows'][] = ['jenis' => $r->jenis_perubahan, 'no' => $r->no_dokumen, 'tgl' => $r->tgl_perubahan, 'nama' => $r->nama_aset, 'detail' => 'Nilai: ' . number_format($r->nilai_lama_idr, 0, ',', '.') . ' -> ' . number_format($r->nilai_baru_idr, 0, ',', '.'), 'selisih' => (float) $r->selisih_nilai_idr];
                foreach ($this->md_ae->getMutasiList() as $r) $out['rows'][] = ['jenis' => 'PINDAH', 'no' => $r->no_mutasi, 'tgl' => $r->tgl_mutasi, 'nama' => $r->nama_aset, 'detail' => ($r->lokasi_asal ?: '-') . ' -> ' . $r->lokasi_tujuan, 'selisih' => 0.0];
                break;

            case 'disposisi_aset':
                $this->load->model('Md_acc_assets_ext', 'md_ae');
                $out['title'] = 'Laporan Disposisi / Pelepasan Aset Tetap';
                $out['columns'] = [['key' => 'kode', 'label' => 'Kode', 'type' => 'text'], ['key' => 'nama', 'label' => 'Nama Aset', 'type' => 'text'], ['key' => 'kategori', 'label' => 'Kategori', 'type' => 'text'], ['key' => 'tgl_pembelian', 'label' => 'Tgl Beli', 'type' => 'date'], ['key' => 'nilai_num', 'label' => 'Harga Perolehan', 'type' => 'num'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                foreach ($this->md_ae->getAsetList() as $a) {
                    if ((int) ($a->dijual ?? 0) !== 2) continue;
                    $out['rows'][] = ['kode' => $a->kode ?: '-', 'nama' => $a->nama, 'kategori' => $a->kategori ?: '-', 'tgl_pembelian' => $a->tgl_pembelian ?: '-', 'nilai_num' => (float) $a->nilai_num, 'status' => 'DISPOSISI'];
                }
                break;

            /* ---------- 15. PAJAK ---------- */
            case 'pajak_keluaran_rincian':
            case 'pajak_masukan_rincian':
                $isKel = ($rep === 'pajak_keluaran_rincian');
                $out['title'] = $isKel ? 'Rincian Faktur Pajak Keluaran (Coretax)' : 'Rincian Faktur Pajak Masukan (Lokal & PIB)';
                $out['columns'] = [['key' => 'no_faktur_pajak', 'label' => 'No. Faktur Pajak / PIB', 'type' => 'text'], ['key' => 'tgl_faktur', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'kode_transaksi', 'label' => 'Kode', 'type' => 'badge'], ['key' => 'nama_lawan', 'label' => 'Lawan Transaksi', 'type' => 'text'], ['key' => 'npwp_lawan', 'label' => 'NPWP', 'type' => 'text'], ['key' => 'dpp_idr', 'label' => 'DPP (IDR)', 'type' => 'num'], ['key' => 'ppn_idr', 'label' => 'PPN (IDR)', 'type' => 'num'], ['key' => 'status_coretax', 'label' => 'Status', 'type' => 'badge']];
                if ($this->_tableExists('acc_faktur_pajak')) {
                    $rows = $this->db->select("no_faktur_pajak, tgl_faktur, kode_trx AS kode_transaksi, lawan_nama AS nama_lawan, lawan_npwp AS npwp_lawan, dpp_idr, ppn_idr, status_coretax", false)
                        ->from('acc_faktur_pajak')
                        ->where('arah', $isKel ? 'KELUARAN' : 'MASUKAN')->where('tgl_faktur >=', $dari)->where('tgl_faktur <=', $sampai)
                        ->order_by('tgl_faktur', 'ASC')->get()->result_array();
                    $td = $tp = 0.0;
                    foreach ($rows as $r) { $out['rows'][] = $r; $td += (float) ($r['dpp_idr'] ?? 0); $tp += (float) ($r['ppn_idr'] ?? 0); }
                    $out['totals'] = ['nama_lawan' => 'TOTAL (' . count($rows) . ' FP)', 'dpp_idr' => $td, 'ppn_idr' => $tp];
                }
                break;

            case 'rekap_spt_masa_ppn':
            case 'rekonsiliasi_ppn_gl':
                $isRekon = ($rep === 'rekonsiliasi_ppn_gl');
                $out['title'] = $isRekon ? 'Rekonsiliasi PPN Buku Besar vs Faktur Pajak' : 'Rekapitulasi SPT Masa PPN (Per Masa Pajak)';
                $out['columns'] = $isRekon
                    ? [
                        ['key' => 'masa', 'label' => 'Masa Pajak', 'type' => 'text'],
                        ['key' => 'pk', 'label' => 'PPN Keluaran (FP)', 'type' => 'num'],
                        ['key' => 'gl_pk', 'label' => 'PPN Keluaran (GL)', 'type' => 'num'],
                        ['key' => 'sel_pk', 'label' => 'Selisih PK', 'type' => 'num'],
                        ['key' => 'pm', 'label' => 'PPN Masukan (FP)', 'type' => 'num'],
                        ['key' => 'gl_pm', 'label' => 'PPN Masukan (GL)', 'type' => 'num'],
                        ['key' => 'sel_pm', 'label' => 'Selisih PM', 'type' => 'num'],
                        ['key' => 'status', 'label' => 'Status Rekon', 'type' => 'badge'],
                    ]
                    : [
                        ['key' => 'masa', 'label' => 'Masa Pajak', 'type' => 'text'],
                        ['key' => 'pk', 'label' => 'PPN Keluaran (FP)', 'type' => 'num'],
                        ['key' => 'pm', 'label' => 'PPN Masukan Kredit (FP)', 'type' => 'num'],
                        ['key' => 'net', 'label' => 'Kurang / (Lebih) Bayar', 'type' => 'num'],
                        ['key' => 'status', 'label' => 'Posisi SPT', 'type' => 'badge'],
                    ];
                if ($this->_tableExists('acc_faktur_pajak')) {
                    $fpRows = $this->db->select("CONCAT(tahun_pajak, '-', LPAD(masa_pajak, 2, '0')) AS masa,
                        SUM(CASE WHEN arah='KELUARAN' AND status_coretax != 'CANCELLED' AND COALESCE(is_dipungut_pemungut,0)=0 AND kode_trx NOT IN ('07','08') THEN ppn_idr ELSE 0 END) AS pk,
                        SUM(CASE WHEN arah='MASUKAN' AND status_coretax != 'CANCELLED' AND COALESCE(is_dikreditkan,1)=1 THEN ppn_idr ELSE 0 END) AS pm", false)
                        ->from('acc_faktur_pajak')->where('tgl_faktur >=', $dari)->where('tgl_faktur <=', $sampai)
                        ->group_by("CONCAT(tahun_pajak, '-', LPAD(masa_pajak, 2, '0'))")->order_by('masa', 'ASC')->get()->result_array();

                    $byMasa = [];
                    foreach ($fpRows as $r) {
                        $byMasa[$r['masa']] = ['masa' => $r['masa'], 'pk' => round((float) $r['pk'], 2), 'pm' => round((float) $r['pm'], 2), 'gl_pk' => 0.0, 'gl_pm' => 0.0];
                    }
                    // Deduct posted Sales & Purchase Return VAT so SPT PPN matches Acc_spt_ppn & GL
                    if ($this->_tableExists('acc_retur_penjualan')) {
                        $rjRows = $this->db->select("DATE_FORMAT(tgl_retur, '%Y-%m') AS masa, COALESCE(SUM(ppn_retur_idr), 0) AS ppn", false)
                            ->from('acc_retur_penjualan')->where('status', 'POSTED')->where('tgl_retur >=', $dari)->where('tgl_retur <=', $sampai)
                            ->group_by("DATE_FORMAT(tgl_retur, '%Y-%m')")->get()->result_array();
                        foreach ($rjRows as $rj) {
                            if (!isset($byMasa[$rj['masa']])) $byMasa[$rj['masa']] = ['masa' => $rj['masa'], 'pk' => 0.0, 'pm' => 0.0, 'gl_pk' => 0.0, 'gl_pm' => 0.0];
                            $byMasa[$rj['masa']]['pk'] = round($byMasa[$rj['masa']]['pk'] - (float) $rj['ppn'], 2);
                        }
                    }
                    if ($this->_tableExists('acc_retur_pembelian')) {
                        $rbRows = $this->db->select("DATE_FORMAT(tgl_retur, '%Y-%m') AS masa, COALESCE(SUM(ppn_retur_idr), 0) AS ppn", false)
                            ->from('acc_retur_pembelian')->where('status', 'POSTED')->where('tgl_retur >=', $dari)->where('tgl_retur <=', $sampai)
                            ->group_by("DATE_FORMAT(tgl_retur, '%Y-%m')")->get()->result_array();
                        foreach ($rbRows as $rb) {
                            if (!isset($byMasa[$rb['masa']])) $byMasa[$rb['masa']] = ['masa' => $rb['masa'], 'pk' => 0.0, 'pm' => 0.0, 'gl_pk' => 0.0, 'gl_pm' => 0.0];
                            $byMasa[$rb['masa']]['pm'] = round($byMasa[$rb['masa']]['pm'] - (float) $rb['ppn'], 2);
                        }
                    }

                    if ($isRekon && $this->_tableExists('acc_jurnal_header') && $this->_tableExists('acc_jurnal_detail') && $this->_tableExists('acc_pengaturan')) {
                        $set = $this->db->order_by('id', 'ASC')->limit(1)->get('acc_pengaturan')->row();
                        $coaPk = $set && !empty($set->coa_ppn_keluaran) ? (int) $set->coa_ppn_keluaran : 0;
                        $coaPmIds = array_values(array_filter([
                            $set && !empty($set->coa_ppn_masukan) ? (int) $set->coa_ppn_masukan : 0,
                            $set && !empty($set->coa_ppn_masukan_impor) ? (int) $set->coa_ppn_masukan_impor : 0,
                        ]));
                        if ($coaPk > 0) {
                            $glPkRows = $this->db->select("DATE_FORMAT(jh.tgl_jurnal, '%Y-%m') AS masa, COALESCE(SUM(jd.kredit_idr - jd.debit_idr), 0) AS amt", false)
                                ->from('acc_jurnal_detail jd')->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
                                ->where('jd.id_coa', $coaPk)->where('jh.status', 'POSTED')
                                ->where('jh.sumber_modul !=', 'SPT_PPN')
                                ->where('jh.tgl_jurnal >=', $dari)->where('jh.tgl_jurnal <=', $sampai)
                                ->group_by("DATE_FORMAT(jh.tgl_jurnal, '%Y-%m')")->get()->result_array();
                            foreach ($glPkRows as $g) {
                                if (!isset($byMasa[$g['masa']])) $byMasa[$g['masa']] = ['masa' => $g['masa'], 'pk' => 0.0, 'pm' => 0.0, 'gl_pk' => 0.0, 'gl_pm' => 0.0];
                                $byMasa[$g['masa']]['gl_pk'] = round((float) $g['amt'], 2);
                            }
                        }
                        if (!empty($coaPmIds)) {
                            $glPmRows = $this->db->select("DATE_FORMAT(jh.tgl_jurnal, '%Y-%m') AS masa, COALESCE(SUM(jd.debit_idr - jd.kredit_idr), 0) AS amt", false)
                                ->from('acc_jurnal_detail jd')->join('acc_jurnal_header jh', 'jh.id = jd.id_jurnal', 'inner')
                                ->where_in('jd.id_coa', $coaPmIds)->where('jh.status', 'POSTED')
                                ->where('jh.sumber_modul !=', 'SPT_PPN')
                                ->where('jh.tgl_jurnal >=', $dari)->where('jh.tgl_jurnal <=', $sampai)
                                ->group_by("DATE_FORMAT(jh.tgl_jurnal, '%Y-%m')")->get()->result_array();
                            foreach ($glPmRows as $g) {
                                if (!isset($byMasa[$g['masa']])) $byMasa[$g['masa']] = ['masa' => $g['masa'], 'pk' => 0.0, 'pm' => 0.0, 'gl_pk' => 0.0, 'gl_pm' => 0.0];
                                $byMasa[$g['masa']]['gl_pm'] = round((float) $g['amt'], 2);
                            }
                        }
                    }

                    ksort($byMasa);
                    $tpk = $tpm = $tn = $tglPk = $tglPm = $tselPk = $tselPm = 0.0;
                    foreach ($byMasa as $r) {
                        if ($isRekon) {
                            $r['sel_pk'] = round($r['pk'] - $r['gl_pk'], 2);
                            $r['sel_pm'] = round($r['pm'] - $r['gl_pm'], 2);
                            $r['status'] = (abs($r['sel_pk']) <= 1.0 && abs($r['sel_pm']) <= 1.0) ? 'COCOK' : 'SELISIH';
                            $out['rows'][] = $r;
                            $tpk += $r['pk']; $tglPk += $r['gl_pk']; $tselPk += $r['sel_pk'];
                            $tpm += $r['pm']; $tglPm += $r['gl_pm']; $tselPm += $r['sel_pm'];
                        } else {
                            $net = round($r['pk'] - $r['pm'], 2);
                            $r['net'] = $net; $r['status'] = $net > 0 ? 'KURANG BAYAR' : ($net < 0 ? 'LEBIH BAYAR' : 'NIHIL');
                            $out['rows'][] = $r; $tpk += $r['pk']; $tpm += $r['pm']; $tn += $net;
                        }
                    }
                    $out['totals'] = $isRekon
                        ? ['masa' => 'TOTAL PERIODE', 'pk' => $tpk, 'gl_pk' => $tglPk, 'sel_pk' => $tselPk, 'pm' => $tpm, 'gl_pm' => $tglPm, 'sel_pm' => $tselPm]
                        : ['masa' => 'TOTAL PERIODE', 'pk' => $tpk, 'pm' => $tpm, 'net' => $tn];
                }
                break;

            case 'daftar_pph_potput':
                $out['title'] = 'Daftar Bukti Potong PPh (21 / 22 / 23 / 4(2))';
                $out['columns'] = [['key' => 'jenis_pph', 'label' => 'Pasal PPh', 'type' => 'badge'], ['key' => 'tgl_transaksi', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'nama_lawan', 'label' => 'Pihak Dipotong', 'type' => 'text'], ['key' => 'npwp_lawan', 'label' => 'NPWP', 'type' => 'text'], ['key' => 'dpp_idr', 'label' => 'Bruto / DPP', 'type' => 'num'], ['key' => 'tarif_pct', 'label' => 'Tarif %', 'type' => 'pct'], ['key' => 'pph_idr', 'label' => 'Nilai PPh', 'type' => 'num'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']];
                if ($this->_tableExists('acc_pph_transaksi')) {
                    $rows = $this->db->select("jenis_pph, tgl_potong AS tgl_transaksi, nama_lawan, npwp_lawan, dpp_bruto_idr AS dpp_idr, tarif_persen AS tarif_pct, pph_idr, status_lapor AS status", false)
                        ->from('acc_pph_transaksi')
                        ->where('tgl_potong >=', $dari)->where('tgl_potong <=', $sampai)->order_by('tgl_potong', 'DESC')->get()->result_array();
                    $td = $tp = 0.0;
                    foreach ($rows as $r) { $out['rows'][] = $r; $td += (float) ($r['dpp_idr'] ?? 0); $tp += (float) ($r['pph_idr'] ?? 0); }
                    $out['totals'] = ['nama_lawan' => 'TOTAL PPH', 'dpp_idr' => $td, 'pph_idr' => $tp];
                }
                break;

            case 'real_omset_ppn_fiskal':
            case 'rekonsiliasi_fiskal_1771':
                $d = $mdReports->getRealOmsetPpnCost($dari, $sampai, $idDiv);
                $is1771 = ($rep === 'rekonsiliasi_fiskal_1771');
                $out['title'] = $is1771 ? 'Kertas Kerja Rekonsiliasi Fiskal & Estimasi PPh Badan (SPT 1771)' : 'Laporan Real Omset, Real PPN & Cost Fiskal';
                $out['orientation'] = 'portrait';
                $out['columns'] = [['key' => 'uraian', 'label' => 'Uraian Komersial & Fiskal', 'type' => 'text'], ['key' => 'nilai', 'label' => 'Nilai (IDR)', 'type' => 'num']];
                $labaFiskal = (float) ($d['rekonsiliasi']['laba_fiskal_idr'] ?? 0);
                $estPph22   = $labaFiskal > 0 ? round($labaFiskal * 0.22, 2) : 0.0;
                $out['rows'] = [
                    ['uraian' => 'A. REAL OMSET & PPN', '_row_type' => 'section'],
                    ['uraian' => '  Omset Kena PPN (DPP Invoice)', 'nilai' => $d['omset']['omset_ppn_idr']],
                    ['uraian' => '  Omset Non-PPN (Invoice)', 'nilai' => $d['omset']['omset_non_ppn_idr']],
                    ['uraian' => '  Total Real Omset Komersial (GL)', 'nilai' => $d['omset']['real_omset_idr'], '_row_type' => 'subtotal'],
                    ['uraian' => '  Real PPN Keluaran', 'nilai' => $d['ppn']['ppn_keluaran_idr']],
                    ['uraian' => '  Real PPN Masukan', 'nilai' => $d['ppn']['ppn_masukan_idr']],
                    ['uraian' => '  Real PPN Net (' . $d['ppn']['status_ppn'] . ')', 'nilai' => $d['ppn']['ppn_net_idr'], '_row_type' => 'subtotal'],
                    ['uraian' => 'B. PEMISAHAN COST FISKAL & REKONSILIASI LABA', '_row_type' => 'section'],
                    ['uraian' => '  Cost Diakui PPN (Ber-PPN)', 'nilai' => $d['cost']['diakui_ppn_idr']],
                    ['uraian' => '  Cost Diakui Pajak — Deductible Non-PPN', 'nilai' => $d['cost']['diakui_pajak_idr']],
                    ['uraian' => '  Cost Tidak Diakui Pajak (Koreksi Fiskal Positif)', 'nilai' => $d['cost']['tidak_diakui_pajak_idr']],
                    ['uraian' => '  Total Real Cost (Komersial)', 'nilai' => $d['cost']['total_real_cost_idr'], '_row_type' => 'subtotal'],
                    ['uraian' => '  Laba / (Rugi) Komersial Sebelum Pajak', 'nilai' => $d['rekonsiliasi']['laba_komersial_idr']],
                    ['uraian' => '  (+) Koreksi Fiskal Positif', 'nilai' => $d['rekonsiliasi']['koreksi_fiskal_positif_idr']],
                    ['uraian' => '  ESTIMASI LABA KENA PAJAK (FISKAL)', 'nilai' => $labaFiskal, '_row_type' => 'subtotal'],
                    ['uraian' => '  ESTIMASI PPH BADAN TERUTANG (TARIF 22% UU HPP)', 'nilai' => $estPph22, '_row_type' => 'total'],
                ];
                break;

            default:
                $out['title'] = 'Laporan Tidak Dikenali (' . $rep . ')';
                $out['columns'] = [['key' => 'info', 'label' => 'Informasi', 'type' => 'text']];
                $out['rows'] = [['info' => 'Jenis laporan tidak ditemukan dalam katalog.']];
        }

        return $out;
    }

    /**
     * Fetch posted, non-Proforma invoices within a date range for Omset Status Pajak & Omset per Sales reports.
     */
    private function _fetchPostedOmsetInvoices($dari, $sampai)
    {
        if (!$this->_tableExists('invoice')) {
            return [];
        }
        $hasModePajak   = $this->_colExists('invoice', 'mode_pajak');
        $hasJenisFaktur = $this->_colExists('invoice', 'jenis_faktur');
        $hasKurs        = $this->_colExists('invoice', 'kurs');
        $hasTerbayar    = $this->_colExists('invoice', 'total_terbayar_dec');
        $hasSisa        = $this->_colExists('invoice', 'sisa_piutang_dec');
        $hasPoSales     = $this->_colExists('invoice', 'id_po_masuk')
            && $this->_tableExists('po_masuk')
            && $this->_colExists('po_masuk', 'id_sales');

        $kursExpr     = $hasKurs ? 'COALESCE(NULLIF(i.kurs, 0), 1)' : '1';
        $salesIdExpr  = $hasPoSales
            ? 'COALESCE(NULLIF(i.id_marketing, 0), NULLIF(pm.id_sales, 0), 0)'
            : 'COALESCE(i.id_marketing, 0)';
        $modeExpr     = $hasModePajak
            ? "UPPER(COALESCE(NULLIF(i.mode_pajak, ''), 'PPN_EXCLUDE'))"
            : "CASE WHEN COALESCE(i.ppn_dec, 0) <= 0.01 THEN 'NON_PPN' ELSE 'PPN_EXCLUDE' END";
        $bayarExpr    = $hasTerbayar ? "(COALESCE(i.total_terbayar_dec, 0) * {$kursExpr})" : '0';
        $sisaExpr     = $hasSisa ? "(COALESCE(i.sisa_piutang_dec, 0) * {$kursExpr})" : '0';

        $this->db->select("
            i.id_invoice,
            i.no_invoice,
            i.tgl_invoice,
            COALESCE(c.nama_customer, '-') AS pelanggan,
            {$salesIdExpr} AS sales_id,
            COALESCE(ps.nama, 'Kantor Pusat / Tanpa Sales') AS nama_sales,
            {$modeExpr} AS mode_pajak,
            ((CASE WHEN COALESCE(i.dpp_dec, 0) > 0 THEN i.dpp_dec ELSE COALESCE(i.grand_total_dec, 0) END) * {$kursExpr}) AS dpp_idr,
            (COALESCE(i.ppn_dec, 0) * {$kursExpr}) AS ppn_idr,
            (COALESCE(i.grand_total_dec, 0) * {$kursExpr}) AS grand_total_idr,
            {$bayarExpr} AS bayar_idr,
            {$sisaExpr} AS sisa_idr,
            COALESCE(i.status_bayar, 'UNPAID') AS status_bayar
        ", false);
        $this->db->from('invoice i');
        $this->db->join('customer c', 'c.id_customer = i.id_customer', 'left');
        if ($hasPoSales) {
            $this->db->join('po_masuk pm', 'pm.id_po = i.id_po_masuk AND pm.deleted = 0', 'left', false);
            $this->db->join('pengguna ps', 'ps.pengguna_id = COALESCE(NULLIF(i.id_marketing, 0), NULLIF(pm.id_sales, 0))', 'left', false);
        } else {
            $this->db->join('pengguna ps', 'ps.pengguna_id = i.id_marketing', 'left');
        }
        $this->db->where('i.status', 1);
        $this->db->where('i.status_posting', 'POSTED');
        if ($hasJenisFaktur) {
            $this->db->where("(i.jenis_faktur IS NULL OR i.jenis_faktur <> 'PROFORMA')", null, false);
        }
        $this->db->where('i.tgl_invoice >=', $dari);
        $this->db->where('i.tgl_invoice <=', $sampai);
        $this->db->order_by('i.tgl_invoice', 'ASC');
        $this->db->order_by('i.id_invoice', 'ASC');

        return $this->db->get()->result_array();
    }

    /**
     * Pure builder: Data Omset berdasarkan Status Pajak (PPN / NON_PPN / ALL).
     */
    public static function buildOmsetStatusPajakReport(array $invoices, $statusPajak = 'ALL', $periodLabel = '')
    {
        $flt = strtoupper(trim((string) $statusPajak));
        if (!in_array($flt, ['PPN', 'NON_PPN', 'ALL'], true)) {
            $flt = 'ALL';
        }
        $labelMap = [
            'ALL'     => 'Omset Total (PPN + Non-PPN)',
            'PPN'     => 'Omset PPN',
            'NON_PPN' => 'Omset Non-PPN',
        ];
        $titleMap = [
            'ALL'     => 'Data Omset Penjualan — Omset Total (PPN & Non-PPN)',
            'PPN'     => 'Data Omset Penjualan — Omset PPN',
            'NON_PPN' => 'Data Omset Penjualan — Omset Non-PPN',
        ];

        $rows     = [];
        $sumAll   = ['cnt' => 0, 'dpp' => 0.0, 'ppn' => 0.0, 'grand' => 0.0];
        $sumPpn   = ['cnt' => 0, 'dpp' => 0.0, 'ppn' => 0.0, 'grand' => 0.0];
        $sumNon   = ['cnt' => 0, 'dpp' => 0.0, 'ppn' => 0.0, 'grand' => 0.0];

        foreach ($invoices as $inv) {
            $isNonPpn = (strtoupper(trim((string) ($inv['mode_pajak'] ?? 'PPN_EXCLUDE'))) === 'NON_PPN');
            if ($flt === 'PPN' && $isNonPpn) {
                continue;
            }
            if ($flt === 'NON_PPN' && !$isNonPpn) {
                continue;
            }
            $dpp   = round((float) ($inv['dpp_idr'] ?? 0), 2);
            $ppn   = round((float) ($inv['ppn_idr'] ?? 0), 2);
            $grand = round((float) ($inv['grand_total_idr'] ?? 0), 2);

            $rows[] = [
                'no_invoice'      => (string) ($inv['no_invoice'] ?? '-'),
                'tgl_invoice'     => (string) ($inv['tgl_invoice'] ?? ''),
                'pelanggan'       => (string) ($inv['pelanggan'] ?? '-'),
                'nama_sales'      => (string) ($inv['nama_sales'] ?? 'Kantor Pusat / Tanpa Sales'),
                'status_pajak'    => $isNonPpn ? 'Non-PPN' : 'PPN',
                'dpp_idr'         => $dpp,
                'ppn_idr'         => $ppn,
                'grand_total_idr' => $grand,
                'status_bayar'    => strtoupper((string) ($inv['status_bayar'] ?? 'UNPAID')),
            ];

            $sumAll['cnt']++;
            $sumAll['dpp']   = round($sumAll['dpp'] + $dpp, 2);
            $sumAll['ppn']   = round($sumAll['ppn'] + $ppn, 2);
            $sumAll['grand'] = round($sumAll['grand'] + $grand, 2);

            if ($isNonPpn) {
                $sumNon['cnt']++;
                $sumNon['dpp']   = round($sumNon['dpp'] + $dpp, 2);
                $sumNon['ppn']   = round($sumNon['ppn'] + $ppn, 2);
                $sumNon['grand'] = round($sumNon['grand'] + $grand, 2);
            } else {
                $sumPpn['cnt']++;
                $sumPpn['dpp']   = round($sumPpn['dpp'] + $dpp, 2);
                $sumPpn['ppn']   = round($sumPpn['ppn'] + $ppn, 2);
                $sumPpn['grand'] = round($sumPpn['grand'] + $grand, 2);
            }
        }

        if ($flt === 'ALL' && !empty($rows)) {
            $rows[] = [
                '_row_type'       => 'subtotal',
                'pelanggan'       => 'Subtotal Omset PPN (' . $sumPpn['cnt'] . ' Faktur)',
                'dpp_idr'         => $sumPpn['dpp'],
                'ppn_idr'         => $sumPpn['ppn'],
                'grand_total_idr' => $sumPpn['grand'],
            ];
            $rows[] = [
                '_row_type'       => 'subtotal',
                'pelanggan'       => 'Subtotal Omset Non-PPN (' . $sumNon['cnt'] . ' Faktur)',
                'dpp_idr'         => $sumNon['dpp'],
                'ppn_idr'         => $sumNon['ppn'],
                'grand_total_idr' => $sumNon['grand'],
            ];
        }

        return [
            'title'        => $titleMap[$flt],
            'period_label' => $periodLabel,
            'meta'         => 'Status Pajak : ' . $labelMap[$flt] . ' | Mata Uang : Indonesian Rupiah',
            'orientation'  => 'landscape',
            'columns'      => [
                ['key' => 'no_invoice',      'label' => 'No. Faktur',        'type' => 'text'],
                ['key' => 'tgl_invoice',     'label' => 'Tanggal',           'type' => 'date'],
                ['key' => 'pelanggan',       'label' => 'Pelanggan',         'type' => 'text'],
                ['key' => 'nama_sales',      'label' => 'Nama Sales',        'type' => 'text'],
                ['key' => 'status_pajak',    'label' => 'Status Pajak',      'type' => 'badge'],
                ['key' => 'dpp_idr',         'label' => 'Omset / DPP (IDR)', 'type' => 'num'],
                ['key' => 'ppn_idr',         'label' => 'PPN (IDR)',         'type' => 'num'],
                ['key' => 'grand_total_idr', 'label' => 'Total Faktur (IDR)','type' => 'num'],
                ['key' => 'status_bayar',    'label' => 'Bayar',             'type' => 'badge'],
            ],
            'rows'         => $rows,
            'totals'       => [
                'pelanggan'       => 'TOTAL ' . strtoupper($labelMap[$flt]) . ' (' . $sumAll['cnt'] . ' Faktur)',
                'dpp_idr'         => $sumAll['dpp'],
                'ppn_idr'         => $sumAll['ppn'],
                'grand_total_idr' => $sumAll['grand'],
            ],
        ];
    }

    /**
     * Pure builder: Data Omset berdasarkan Nama Sales (id_sales > 0 = rincian per sales, 0 = total keseluruhan per sales).
     */
    public static function buildOmsetPerSalesReport(array $invoices, $idSales = 0, $salesName = '', $periodLabel = '')
    {
        $targetSalesId = (int) $idSales;

        if ($targetSalesId > 0) {
            $labelSales = trim((string) $salesName) !== '' ? trim((string) $salesName) : ('Sales #' . $targetSalesId);
            $rows   = [];
            $sumAll = ['cnt' => 0, 'dpp' => 0.0, 'ppn' => 0.0, 'grand' => 0.0, 'bayar' => 0.0, 'sisa' => 0.0];
            $sumPpn = ['cnt' => 0, 'dpp' => 0.0, 'ppn' => 0.0, 'grand' => 0.0];
            $sumNon = ['cnt' => 0, 'dpp' => 0.0, 'ppn' => 0.0, 'grand' => 0.0];

            foreach ($invoices as $inv) {
                if ((int) ($inv['sales_id'] ?? 0) !== $targetSalesId) {
                    continue;
                }
                $isNonPpn = (strtoupper(trim((string) ($inv['mode_pajak'] ?? 'PPN_EXCLUDE'))) === 'NON_PPN');
                $dpp      = round((float) ($inv['dpp_idr'] ?? 0), 2);
                $ppn      = round((float) ($inv['ppn_idr'] ?? 0), 2);
                $grand    = round((float) ($inv['grand_total_idr'] ?? 0), 2);
                $bayar    = round((float) ($inv['bayar_idr'] ?? 0), 2);
                $sisa     = round((float) ($inv['sisa_idr'] ?? 0), 2);

                $rows[] = [
                    'no_invoice'      => (string) ($inv['no_invoice'] ?? '-'),
                    'tgl_invoice'     => (string) ($inv['tgl_invoice'] ?? ''),
                    'pelanggan'       => (string) ($inv['pelanggan'] ?? '-'),
                    'status_pajak'    => $isNonPpn ? 'Non-PPN' : 'PPN',
                    'dpp_idr'         => $dpp,
                    'ppn_idr'         => $ppn,
                    'grand_total_idr' => $grand,
                    'bayar_idr'       => $bayar,
                    'sisa_idr'        => $sisa,
                    'status_bayar'    => strtoupper((string) ($inv['status_bayar'] ?? 'UNPAID')),
                ];

                $sumAll['cnt']++;
                $sumAll['dpp']   = round($sumAll['dpp'] + $dpp, 2);
                $sumAll['ppn']   = round($sumAll['ppn'] + $ppn, 2);
                $sumAll['grand'] = round($sumAll['grand'] + $grand, 2);
                $sumAll['bayar'] = round($sumAll['bayar'] + $bayar, 2);
                $sumAll['sisa']  = round($sumAll['sisa'] + $sisa, 2);

                if ($isNonPpn) {
                    $sumNon['cnt']++;
                    $sumNon['dpp']   = round($sumNon['dpp'] + $dpp, 2);
                    $sumNon['ppn']   = round($sumNon['ppn'] + $ppn, 2);
                    $sumNon['grand'] = round($sumNon['grand'] + $grand, 2);
                } else {
                    $sumPpn['cnt']++;
                    $sumPpn['dpp']   = round($sumPpn['dpp'] + $dpp, 2);
                    $sumPpn['ppn']   = round($sumPpn['ppn'] + $ppn, 2);
                    $sumPpn['grand'] = round($sumPpn['grand'] + $grand, 2);
                }
            }

            if (!empty($rows)) {
                $rows[] = [
                    '_row_type'       => 'subtotal',
                    'pelanggan'       => 'Subtotal Omset PPN (' . $sumPpn['cnt'] . ' Faktur)',
                    'dpp_idr'         => $sumPpn['dpp'],
                    'ppn_idr'         => $sumPpn['ppn'],
                    'grand_total_idr' => $sumPpn['grand'],
                ];
                $rows[] = [
                    '_row_type'       => 'subtotal',
                    'pelanggan'       => 'Subtotal Omset Non-PPN (' . $sumNon['cnt'] . ' Faktur)',
                    'dpp_idr'         => $sumNon['dpp'],
                    'ppn_idr'         => $sumNon['ppn'],
                    'grand_total_idr' => $sumNon['grand'],
                ];
            }

            return [
                'title'        => 'Data Omset Penjualan — Sales: ' . $labelSales,
                'period_label' => $periodLabel,
                'meta'         => 'Nama Sales : ' . $labelSales . ' | Mata Uang : Indonesian Rupiah',
                'orientation'  => 'landscape',
                'columns'      => [
                    ['key' => 'no_invoice',      'label' => 'No. Faktur',         'type' => 'text'],
                    ['key' => 'tgl_invoice',     'label' => 'Tanggal',            'type' => 'date'],
                    ['key' => 'pelanggan',       'label' => 'Pelanggan',          'type' => 'text'],
                    ['key' => 'status_pajak',    'label' => 'Status Pajak',       'type' => 'badge'],
                    ['key' => 'dpp_idr',         'label' => 'Omset / DPP (IDR)',  'type' => 'num'],
                    ['key' => 'ppn_idr',         'label' => 'PPN (IDR)',          'type' => 'num'],
                    ['key' => 'grand_total_idr', 'label' => 'Total Faktur (IDR)', 'type' => 'num'],
                    ['key' => 'bayar_idr',       'label' => 'Terbayar (IDR)',     'type' => 'num'],
                    ['key' => 'sisa_idr',        'label' => 'Sisa Piutang (IDR)', 'type' => 'num'],
                    ['key' => 'status_bayar',    'label' => 'Bayar',              'type' => 'badge'],
                ],
                'rows'         => $rows,
                'totals'       => [
                    'pelanggan'       => 'TOTAL OMSET ' . strtoupper($labelSales) . ' (' . $sumAll['cnt'] . ' Faktur)',
                    'dpp_idr'         => $sumAll['dpp'],
                    'ppn_idr'         => $sumAll['ppn'],
                    'grand_total_idr' => $sumAll['grand'],
                    'bayar_idr'       => $sumAll['bayar'],
                    'sisa_idr'        => $sumAll['sisa'],
                ],
            ];
        }

        // Total Keseluruhan: ringkasan per nama sales
        $grouped = [];
        $tot     = [
            'cnt_inv'           => 0,
            'omset_ppn_idr'     => 0.0,
            'omset_non_ppn_idr' => 0.0,
            'dpp_idr'           => 0.0,
            'ppn_idr'           => 0.0,
            'grand_total_idr'   => 0.0,
            'bayar_idr'         => 0.0,
            'sisa_idr'          => 0.0,
        ];

        foreach ($invoices as $inv) {
            $sid      = (int) ($inv['sales_id'] ?? 0);
            $sNama    = trim((string) ($inv['nama_sales'] ?? '')) ?: 'Kantor Pusat / Tanpa Sales';
            $isNonPpn = (strtoupper(trim((string) ($inv['mode_pajak'] ?? 'PPN_EXCLUDE'))) === 'NON_PPN');
            $dpp      = round((float) ($inv['dpp_idr'] ?? 0), 2);
            $ppn      = round((float) ($inv['ppn_idr'] ?? 0), 2);
            $grand    = round((float) ($inv['grand_total_idr'] ?? 0), 2);
            $bayar    = round((float) ($inv['bayar_idr'] ?? 0), 2);
            $sisa     = round((float) ($inv['sisa_idr'] ?? 0), 2);

            if (!isset($grouped[$sid])) {
                $grouped[$sid] = [
                    'nama_sales'        => $sNama,
                    'cnt_inv'           => 0,
                    'omset_ppn_idr'     => 0.0,
                    'omset_non_ppn_idr' => 0.0,
                    'dpp_idr'           => 0.0,
                    'ppn_idr'           => 0.0,
                    'grand_total_idr'   => 0.0,
                    'bayar_idr'         => 0.0,
                    'sisa_idr'          => 0.0,
                ];
            }

            $grouped[$sid]['cnt_inv']++;
            if ($isNonPpn) {
                $grouped[$sid]['omset_non_ppn_idr'] = round($grouped[$sid]['omset_non_ppn_idr'] + $dpp, 2);
                $tot['omset_non_ppn_idr']           = round($tot['omset_non_ppn_idr'] + $dpp, 2);
            } else {
                $grouped[$sid]['omset_ppn_idr'] = round($grouped[$sid]['omset_ppn_idr'] + $dpp, 2);
                $tot['omset_ppn_idr']           = round($tot['omset_ppn_idr'] + $dpp, 2);
            }
            $grouped[$sid]['dpp_idr']         = round($grouped[$sid]['dpp_idr'] + $dpp, 2);
            $grouped[$sid]['ppn_idr']         = round($grouped[$sid]['ppn_idr'] + $ppn, 2);
            $grouped[$sid]['grand_total_idr'] = round($grouped[$sid]['grand_total_idr'] + $grand, 2);
            $grouped[$sid]['bayar_idr']       = round($grouped[$sid]['bayar_idr'] + $bayar, 2);
            $grouped[$sid]['sisa_idr']        = round($grouped[$sid]['sisa_idr'] + $sisa, 2);

            $tot['cnt_inv']++;
            $tot['dpp_idr']         = round($tot['dpp_idr'] + $dpp, 2);
            $tot['ppn_idr']         = round($tot['ppn_idr'] + $ppn, 2);
            $tot['grand_total_idr'] = round($tot['grand_total_idr'] + $grand, 2);
            $tot['bayar_idr']       = round($tot['bayar_idr'] + $bayar, 2);
            $tot['sisa_idr']        = round($tot['sisa_idr'] + $sisa, 2);
        }

        $rows = array_values($grouped);
        usort($rows, function ($a, $b) {
            return $b['dpp_idr'] <=> $a['dpp_idr'];
        });

        return [
            'title'        => 'Data Omset Penjualan berdasarkan Nama Sales (Total Keseluruhan)',
            'period_label' => $periodLabel,
            'meta'         => 'Filter Sales : Total Keseluruhan (Semua Sales) | Mata Uang : Indonesian Rupiah',
            'orientation'  => 'landscape',
            'columns'      => [
                ['key' => 'nama_sales',        'label' => 'Nama Sales',            'type' => 'text'],
                ['key' => 'cnt_inv',           'label' => 'Faktur',                'type' => 'qty'],
                ['key' => 'omset_ppn_idr',     'label' => 'Omset PPN (IDR)',       'type' => 'num'],
                ['key' => 'omset_non_ppn_idr', 'label' => 'Omset Non-PPN (IDR)',   'type' => 'num'],
                ['key' => 'dpp_idr',           'label' => 'Total Omset / DPP (IDR)','type' => 'num'],
                ['key' => 'ppn_idr',           'label' => 'PPN (IDR)',             'type' => 'num'],
                ['key' => 'grand_total_idr',   'label' => 'Grand Total (IDR)',     'type' => 'num'],
                ['key' => 'bayar_idr',         'label' => 'Terbayar (IDR)',        'type' => 'num'],
                ['key' => 'sisa_idr',          'label' => 'Sisa Piutang (IDR)',    'type' => 'num'],
            ],
            'rows'         => $rows,
            'totals'       => array_merge(['nama_sales' => 'TOTAL KESELURUHAN (' . count($rows) . ' Sales)'], $tot),
        ];
    }
}
