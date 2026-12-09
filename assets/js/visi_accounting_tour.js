(function () {
    'use strict';

    var STORAGE_STATE = 'visi_acc_tour_active_v1';
    var STORAGE_DONE  = 'visi_acc_tour_done_v1';

    function getBaseUrl() {
        var brand = document.querySelector('#vaTopnavWrap .va-brand-pill');
        if (brand && brand.href) {
            return brand.href.replace(/dashboard_accounting.*$/i, '');
        }
        return '/';
    }

    function currentSeg() {
        var base = getBaseUrl().replace(/^https?:\/\/[^\/]+/i, '');
        var path = window.location.pathname;
        if (base && path.indexOf(base) === 0) {
            path = path.substring(base.length);
        }
        path = path.replace(/^\/+|\/+$/g, '').toLowerCase();
        var seg1 = path.split('/')[0] || 'dashboard_accounting';
        var qs   = window.location.search || '';
        return { seg1: seg1, full: seg1 + qs };
    }

    function matchesPage(pagePattern) {
        if (!pagePattern) return true;
        var cur = currentSeg();
        var p = pagePattern.toLowerCase();
        if (p.indexOf('?') !== -1) {
            return cur.full.toLowerCase().indexOf(p) !== -1;
        }
        return cur.seg1 === p;
    }

    /* =========================================================================
       9 MISI TUTORIAL INTERAKTIF LENGKAP & DETAIL (GAME-STYLE WALKTHROUGH)
       ========================================================================= */
    var QUESTS = [
        {
            id: 'q1_navigasi',
            num: 'Misi 1',
            title: 'Pengenalan Navigasi & Dashboard',
            desc: 'Kuasai tata letak 9 kelompok menu, kode 4 warna Accurate-style, pencarian cepat Semua Menu, dan cara membaca KPI Real-Time.',
            pages: ['dashboard_accounting'],
            steps: [
                {
                    title: 'Selamat Datang di Visi Accounting!',
                    selector: '#vaTopnavWrap .va-topnav-primary',
                    action: 'Kenali bilah navigasi utama di atas, lalu klik tombol "Lanjut" untuk mulai mempraktikkan klik bertahap.',
                    details: [
                        '<strong>9 Kelompok Menu Terstruktur:</strong> Beranda, Perusahaan, Buku Besar, Kas & Bank, Penjualan, Pembelian, Persediaan & Aset, Pajak (Coretax), dan Laporan.',
                        '<strong>Arti 4 Warna Ikon di Dalam Menu:</strong> <span style="color:#ea580c;font-weight:700;">Oranye</span> = Pengaturan, <span style="color:#2563eb;font-weight:700;">Biru</span> = Master Data, <span style="color:#059669;font-weight:700;">Hijau</span> = Transaksi Harian, <span style="color:#7c3aed;font-weight:700;">Ungu</span> = Laporan & Pajak.',
                        'Semua modul sudah terintegrasi otomatis ke <strong>Buku Besar Double-Entry</strong> sehingga Anda tidak perlu menjurnal manual untuk transaksi rutin.'
                    ]
                },
                {
                    title: 'Coba Klik Menu Grup "Penjualan"',
                    selector: '#vaTopnavWrap .va-grp-btn[data-va-group="penjualan"]',
                    requireClick: true,
                    action: 'KLIK tombol "Penjualan" yang menyala di atas untuk membuka menu flyout transaksi penjualan.',
                    details: [
                        'Setiap tombol grup dengan tanda panah membuka <strong>panel flyout</strong> berisi sub-menu terkait.',
                        'Saat Anda berada di dalam salah satu sub-menu (misal Faktur Penjualan), baris kedua (quick sub-tabs) akan otomatis muncul agar pindah antar sub-menu cukup 1 klik.'
                    ]
                },
                {
                    title: 'Jelajahi Launcher "Semua Menu"',
                    selector: '#vaAllMenuBtn',
                    requireClick: true,
                    action: 'KLIK tombol "Semua Menu" yang menyala untuk membuka katalog pencarian seluruh fitur Visi Accounting.',
                    details: [
                        'Fitur ini sangat berguna saat Anda lupa letak suatu menu (misal: Landed Cost, Revaluasi Kurs, atau e-Bupot PPh).',
                        'Ketik kata kunci apa saja seperti <code>pajak</code>, <code>jurnal</code>, <code>stok</code>, atau <code>hutang</code> untuk langsung melompat.'
                    ]
                },
                {
                    title: 'Cari Menu di Kotak Pencarian',
                    selector: '#vaLauncherSearch',
                    action: 'Coba ketik kata (misal "laporan" atau "pajak") untuk melihat filter instan, lalu tutup atau klik "Lanjut".',
                    details: [
                        'Pencarian bekerja secara real-time tanpa reload halaman.',
                        'Tekan tombol <code>Esc</code> di keyboard kapan saja untuk menutup jendela Semua Menu.'
                    ],
                    onLeave: function () {
                        var closeBtn = document.getElementById('vaLauncherClose');
                        if (closeBtn) closeBtn.click();
                    }
                },
                {
                    title: 'Membaca Dashboard Keuangan Real-Time',
                    page: 'dashboard_accounting',
                    selector: '.page-header, .content-body',
                    action: 'Pelajari ringkasan KPI di halaman Beranda, lalu klik "Selesai" untuk menuntaskan Misi 1!',
                    details: [
                        '<strong>Saldo Kas & Bank, Piutang AR, Hutang AP, Persediaan, dan Laba Bersih YTD</strong> dihitung langsung dari jurnal berstatus <code>POSTED</code>.',
                        'Perhatikan indikator <strong>Piutang Overdue</strong> (lewat jatuh tempo) agar tim finance/marketing segera melakukan penagihan.',
                        'Lanjutkan ke <strong>Misi 2 (Setup Awal Perusahaan)</strong> untuk memahami fondasi COA, Kurs, Periode, dan Saldo Awal.'
                    ]
                }
            ]
        },
        {
            id: 'q2_setup_awal',
            num: 'Misi 2',
            title: 'Setup Awal: Preferensi, COA, Periode & Cut-Off',
            desc: 'Langkah wajib sebelum transaksi berjalan: metode HPP (FIFO/Average), akun default, kurs valas, periode buku, dan saldo awal.',
            pages: ['acc_preferensi', 'acc_mata_uang', 'acc_coa', 'acc_periode', 'acc_saldo_awal'],
            steps: [
                {
                    title: 'Langkah 1: Preferensi & Metode HPP',
                    page: 'acc_preferensi',
                    selector: '.acc-topbar',
                    action: 'Anda berada di halaman Preferensi & HPP. Periksa pengaturan Metode Valuasi HPP dan Akun Default perusahaan.',
                    details: [
                        '<strong>Metode HPP (FIFO vs Average):</strong> Menentukan cara sistem menghitung harga pokok saat barang keluar/terjual. Rata-rata bergerak (<code>AVERAGE</code>) cocok untuk stabilitas margin; <code>FIFO</code> cocok untuk alkes dengan batch/kedaluwarsa.',
                        '<strong>Pemetaan Akun Default (COA Mapping):</strong> Menentukan akun otomatis saat posting Invoice, Pembelian, PPN Keluaran/Masukan, Retur, Selisih Kurs, dan Laba Ditahan.',
                        '<strong>Prefix Nomor Dokumen:</strong> Atur awalan nomor otomatis seperti <code>JV</code> (Jurnal), <code>INV</code>, <code>AP</code>, agar penomoran urut & anti-duplikat.'
                    ],
                    example: '<strong>Penting:</strong> Pastikan seluruh Akun Default terisi akun <em>Detail/Posting</em> (bukan akun Header), karena mesin jurnal menolak posting ke akun Header.'
                },
                {
                    title: 'Langkah 2: Mata Uang & Kurs Transaksi/Pajak',
                    page: 'acc_mata_uang',
                    selector: '.acc-topbar',
                    action: 'Pelajari manajemen multi-currency (IDR, USD, EUR, SGD, dll) untuk transaksi impor alkes dan penjualan valas.',
                    details: [
                        'Setiap transaksi valas menyimpan <strong>Nilai Asal (Orig)</strong>, <strong>Kurs</strong>, dan hasil konversi <strong>IDR</strong>.',
                        'Anda dapat mencatat <strong>Kurs Transaksi (BI/Bank)</strong> untuk pembukuan komersial dan <strong>Kurs Pajak (KMK)</strong> untuk perhitungan PPN/PIB impor.',
                        'Pada akhir bulan, gunakan menu <strong>Revaluasi Kurs Valas</strong> agar saldo kas/piutang/hutang valas sesuai kurs akhir periode.'
                    ]
                },
                {
                    title: 'Langkah 3: Akun Perkiraan (Chart of Accounts / COA)',
                    page: 'acc_coa',
                    selector: '.acc-topbar',
                    action: 'Pahami struktur hierarki COA standar PSAK yang menjadi tulang punggung seluruh laporan keuangan.',
                    details: [
                        '<strong>Kode Kepala Akun:</strong> <code>1-xxxx</code> Aset, <code>2-xxxx</code> Liabilitas/Hutang, <code>3-xxxx</code> Ekuitas/Modal, <code>4-xxxx</code> Pendapatan, <code>5-xxxx</code> HPP, <code>6-xxxx</code> Beban Operasional, <code>7/8-xxxx</code> Lain-lain.',
                        '<strong>Akun Header vs Posting:</strong> Akun Header hanya untuk pengelompokan laporan dan <strong>tidak bisa dipilih</strong> saat input jurnal.',
                        '<strong>Saldo Normal:</strong> Aset/HPP/Beban bersaldo normal <code>DEBIT</code>; Liabilitas/Ekuitas/Pendapatan bersaldo normal <code>KREDIT</code>.'
                    ]
                },
                {
                    title: 'Langkah 4: Periode Akuntansi & Kunci Buku',
                    page: 'acc_periode',
                    selector: '.acc-topbar',
                    action: 'Pahami 3 status periode: OPEN, CLOSED, dan LOCKED untuk menjaga integritas laporan historis.',
                    details: [
                        '<strong>OPEN:</strong> Transaksi dan jurnal baru dapat diposting pada rentang tanggal bulan tersebut.',
                        '<strong>CLOSED / LOCKED:</strong> Mesin akuntansi (<code>Accounting_engine</code>) otomatis <strong>memblokir</strong> input/edit/void jurnal pada periode tertutup agar angka laporan yang sudah dilaporkan ke manajemen/pajak tidak berubah.',
                        'Tips: Jalankan <strong>Audit & Health Check</strong> di menu Laporan sebelum mengubah status periode menjadi CLOSED.'
                    ]
                },
                {
                    title: 'Langkah 5: Input Saldo Awal (Cut-Off Migrasi)',
                    page: 'acc_saldo_awal',
                    selector: '.acc-topbar',
                    action: 'Gunakan halaman ini saat migrasi dari Accurate atau awal tahun buku untuk memasukkan saldo awal Neraca.',
                    details: [
                        'Masukkan saldo akhir per tanggal cut-off (misal 31 Desember) untuk akun Kas/Bank, Piutang, Persediaan, Aset Tetap, Hutang, dan Modal.',
                        '<strong>Syarat Wajib:</strong> Total Debit Saldo Awal <strong>harus sama persis</strong> dengan Total Kredit. Jika masih selisih, sistem menolak posting agar Neraca tidak timpang sejak hari pertama.'
                    ]
                }
            ]
        },
        {
            id: 'q3_penjualan_ar',
            num: 'Misi 3',
            title: 'Siklus Penjualan, DP & Pelunasan Piutang (AR)',
            desc: 'Alur lengkap dari pembuatan Faktur Penjualan (Proforma/PPN/Non-PPN), Uang Muka, Penerimaan Piutang + Potong PPh, hingga Retur.',
            pages: ['acc_penjualan', 'acc_uang_muka?tipe=PENJUALAN', 'acc_piutang', 'acc_retur_jual'],
            steps: [
                {
                    title: 'Faktur Penjualan (Invoice) & Mode PPN',
                    page: 'acc_penjualan',
                    selector: '.acc-topbar',
                    action: 'Pelajari cara membuat/memposting Invoice Penjualan dan perbedaannya dengan Proforma Invoice.',
                    details: [
                        '<strong>Proforma / Faktur di Muka:</strong> Dipakai untuk penagihan awal tanpa langsung mengakui pendapatan/piutang sebelum barang terkirim.',
                        '<strong>Mode PPN (11%/12% / Include / Exclude / Non-PPN):</strong> Menghitung DPP, PPN Keluaran, dan Total Tagihan secara presisi.',
                        '<strong>Multi-Template Cetak:</strong> Tersedia cetak Invoice Indonesia (dengan/tanpa TTD & Cap), Invoice English, serta Kwitansi resmi.',
                        'Begitu diklik <strong>Posting</strong>, sistem langsung menjurnal Piutang, Pendapatan, PPN Keluaran, sekaligus HPP & pengurangan Persediaan!'
                    ],
                    example: '<strong>Jurnal Otomatis saat Posting Invoice:</strong><br>Dr. Piutang Usaha (Total Tagihan)<br>&nbsp;&nbsp;Cr. Pendapatan Penjualan (DPP)<br>&nbsp;&nbsp;Cr. PPN Keluaran (Pajak)<br>Dr. HPP / Cr. Persediaan Barang'
                },
                {
                    title: 'Uang Muka Penjualan (DP Customer)',
                    page: 'acc_uang_muka?tipe=PENJUALAN',
                    selector: '.acc-topbar',
                    action: 'Pahami pencatatan DP dari rumah sakit/customer sebelum faktur akhir diterbitkan.',
                    details: [
                        'Saat menerima DP, sistem mencatat <strong>Dr. Kas/Bank</strong> dan <strong>Cr. Uang Muka Penjualan (Liabilitas)</strong> — belum diakui sebagai omzet.',
                        'Saat Invoice final terbit, alokasikan DP tersebut untuk memotong sisa piutang invoice secara otomatis tanpa menginput ulang.'
                    ]
                },
                {
                    title: 'Penerimaan Penjualan (AR) & Aging Piutang',
                    page: 'acc_piutang',
                    selector: '.acc-topbar',
                    action: 'Pelajari pelunasan 1 atau multi-invoice, potongan PPh 22/23 dari RS/Instansi, biaya admin bank, dan Aging.',
                    details: [
                        '<strong>Multi-Invoice & Parsial:</strong> Satu transfer masuk dari customer bisa dialokasikan ke beberapa nomor invoice sekaligus (atau bayar sebagian/termin).',
                        '<strong>Potongan PPh 22/23 & Biaya Bank:</strong> Jika rumah sakit memotong PPh 22/23 atau ada biaya transfer, masukkan nominalnya agar Piutang tetap lunas 100% dan PPh tercatat sebagai <em>PPh Dibayar di Muka</em>.',
                        '<strong>Aging Piutang:</strong> Memantau umur tagihan (Belum Jatuh Tempo, 1-30, 31-60, 61-90, >90 hari) untuk prioritas penagihan.'
                    ],
                    example: '<strong>Contoh Pelunasan dengan PPh 23:</strong><br>Tagihan Rp 10.000.000, dipotong PPh 23 Rp 200.000 -> Kas masuk Rp 9.800.000.<br>Jurnal: Dr. Bank 9,8jt + Dr. Uang Muka PPh 23 200rb / Cr. Piutang 10jt.'
                },
                {
                    title: 'Retur Penjualan (Nota Kredit)',
                    page: 'acc_retur_jual',
                    selector: '.acc-topbar',
                    action: 'Pahami cara memproses pengembalian barang dari customer agar stok & piutang terkoreksi akurat.',
                    details: [
                        'Retur Penjualan otomatis membuat <strong>jurnal pembalik</strong> atas Pendapatan (ke akun Retur Penjualan), memotong PPN Keluaran, mengurangi Piutang Usaha, dan mengembalikan nilai HPP ke Persediaan.',
                        'Jangan menghapus/mengedit invoice yang sudah diposting dan dilaporkan pajaknya—selalu gunakan fitur Retur agar jejak audit rapi.'
                    ]
                }
            ]
        },
        {
            id: 'q4_pembelian_ap',
            num: 'Misi 4',
            title: 'Siklus Pembelian, Landed Cost Impor & Hutang (AP)',
            desc: 'Catat tagihan supplier lokal/impor, alokasikan bea masuk/freight (PIB) ke HPP barang, hingga pelunasan hutang & retur beli.',
            pages: ['acc_pemasok', 'acc_pembelian', 'acc_landed_cost', 'acc_hutang'],
            steps: [
                {
                    title: 'Data Pemasok & Rekanan',
                    page: 'acc_pemasok',
                    selector: '.acc-topbar',
                    action: 'Pastikan data supplier (NPWP, alamat, termin kredit, mata uang) lengkap sebelum mencatat faktur pembelian.',
                    details: [
                        'Kelengkapan <strong>NPWP / NITKU</strong> pemasok sangat penting agar Faktur Pajak Masukan dan Bukti Potong PPh (e-Bupot) tidak ditolak saat upload ke Coretax.',
                        'Termin pembayaran (TOP) otomatis menghitung <code>tgl_jatuh_tempo</code> hutang.'
                    ]
                },
                {
                    title: 'Faktur Pembelian (AP)',
                    page: 'acc_pembelian',
                    selector: '.acc-topbar',
                    action: 'Catat pembelian barang dagang (stok alkes) maupun pembelian jasa/beban operasional.',
                    details: [
                        'Mendukung pembelian <strong>IDR maupun Valas (USD/EUR/JPY)</strong> dengan kurs transaksi.',
                        'Saat diposting, sistem otomatis menambah <strong>Layer Stok & Kartu Stok</strong> (untuk item barang), mencatat <strong>PPN Masukan</strong>, dan membentuk saldo <strong>Hutang Usaha (AP)</strong>.'
                    ],
                    example: '<strong>Jurnal Otomatis Faktur Pembelian:</strong><br>Dr. Persediaan Barang / Beban<br>Dr. PPN Masukan (jika PKP)<br>&nbsp;&nbsp;Cr. Hutang Usaha'
                },
                {
                    title: 'Landed Cost & PIB Impor (Keunggulan Alkes Impor)',
                    page: 'acc_landed_cost',
                    selector: '.acc-topbar',
                    action: 'Alokasikan Bea Masuk, Freight, Asuransi, dan Handling Impor langsung ke harga pokok (HPP) barang!',
                    details: [
                        'Dalam bisnis impor alat kesehatan, biaya PIB (Bea Masuk, PPh 22 Impor, Freight, EMKL) harus menambah nilai persediaan agar perhitungan margin tidak semu.',
                        'Sistem membagi total biaya Landed Cost secara proporsional berdasarkan nilai/qty ke masing-masing <code>acc_stok_layer</code> barang.',
                        'PPh 22 Impor & PPN Impor otomatis terpisah ke akun pajak dibayar di muka (tidak membebani HPP).'
                    ]
                },
                {
                    title: 'Pembayaran Pembelian (AP) & Aging Hutang',
                    page: 'acc_hutang',
                    selector: '.acc-topbar',
                    action: 'Lakukan pelunasan hutang ke pemasok/ekspedisi dan pantau jadwal jatuh tempo pembayaran.',
                    details: [
                        'Mendukung pembayaran parsial, multi-tagihan, potongan PPh 23/4(2) yang kita potong dari vendor, serta pencatatan otomatis <strong>Selisih Kurs Realized</strong> bila kurs saat bayar berbeda dengan kurs saat beli.',
                        'Gunakan daftar Aging Hutang untuk merencanakan arus kas keluar setiap minggu.'
                    ]
                }
            ]
        },
        {
            id: 'q5_kas_bank',
            num: 'Misi 5',
            title: 'Kas & Bank + Rekonsiliasi Rekening Koran',
            desc: 'Kelola seluruh rekening kas/bank, catat biaya operasional non-invoice, transfer antar rekening, dan auto-match mutasi bank.',
            pages: ['acc_kas_bank'],
            steps: [
                {
                    title: 'Tab 1: Rekening Kas & Bank Real-Time',
                    page: 'acc_kas_bank?tab=rekening',
                    selector: '.acc-tabs, .acc-topbar',
                    action: 'Pantau saldo real-time seluruh Kas Kecil dan Rekening Bank (BCA, Mandiri, BNI, Valas, dll) yang terhubung ke COA.',
                    details: [
                        'Setiap rekening terhubung 1-ke-1 dengan akun COA bertipe <code>KAS_BANK</code>.',
                        'Saldo yang tampil adalah saldo pembukuan real-time hasil seluruh transaksi POSTED.'
                    ]
                },
                {
                    title: 'Tab 2: Penerimaan & Pengeluaran Non-Invoice',
                    page: 'acc_kas_bank?tab=transaksi',
                    selector: '.acc-topbar',
                    action: 'Catat pengeluaran operasional harian (listrik, internet, bensin, ATK, biaya bank) atau penerimaan lain-lain di sini.',
                    details: [
                        'Cukup pilih Rekening Kas/Bank asal, lalu tambahkan 1 atau beberapa baris akun Beban/Pendapatan lawan.',
                        'Sistem otomatis membuat voucher Kas Masuk/Keluar beserta jurnal seimbangnya — <strong>tidak perlu</strong> bikin Jurnal Umum manual.',
                        '<strong>Catatan:</strong> Untuk bayar hutang supplier atau terima pembayaran invoice customer, gunakan menu <em>Pembayaran AP / Penerimaan AR</em> agar kartu hutang/piutang ikut lunas.'
                    ]
                },
                {
                    title: 'Tab 3: Transfer Antar Bank (IDR & Valas)',
                    page: 'acc_kas_bank?tab=transfer',
                    selector: '.acc-topbar',
                    action: 'Pindahkan dana antar rekening perusahaan (misal dari BCA ke Kas Kecil, atau dari BCA IDR ke Rekening USD).',
                    details: [
                        'Mendukung pencatatan <strong>Biaya Admin Transfer</strong> dalam 1 form sehingga saldo rekening pengirim & penerima cocok dengan rekening koran.',
                        'Di Laporan Arus Kas, transfer antar rekening otomatis netral (tidak menggelembungkan arus kas operasi).'
                    ]
                },
                {
                    title: 'Tab 4: Rekonsiliasi Bank (Import & Auto-Match)',
                    page: 'acc_kas_bank?tab=rekonsiliasi',
                    selector: '.acc-topbar',
                    action: 'Cocokkan catatan buku bank dengan Rekening Koran (CSV/Excel dari Internet Banking) setiap bulan.',
                    details: [
                        'Upload mutasi rekening koran -> sistem melakukan <strong>Auto-Match</strong> berdasarkan tanggal & nominal.',
                        'Untuk biaya admin bank atau bunga giro yang belum tercatat di buku, gunakan <strong>Penyesuaian Cepat</strong> langsung dari baris mutasi.',
                        'Status mutasi <code>UNMATCHED</code> otomatis terdeteksi di fitur <strong>Audit & Health Check</strong> sebelum tutup buku!'
                    ]
                }
            ]
        },
        {
            id: 'q6_buku_besar',
            num: 'Misi 6',
            title: 'Jurnal Umum, Buku Besar, Valas & Gaji',
            desc: 'Input jurnal penyesuaian double-entry, void/reversal yang audit-safe, telusuri Buku Besar & Neraca Saldo, serta auto-jurnal gaji.',
            pages: ['acc_jurnal', 'acc_buku_besar', 'acc_revaluasi_kurs', 'acc_payroll_posting'],
            steps: [
                {
                    title: 'Jurnal Umum & Penyesuaian (Double-Entry)',
                    page: 'acc_jurnal',
                    selector: '.acc-topbar',
                    action: 'Gunakan Jurnal Umum untuk jurnal penyesuaian (akrual, reklasifikasi, koreksi, modal) yang tidak tercakup modul transaksi.',
                    details: [
                        '<strong>Validasi Ketat:</strong> Minimal 2 baris, tidak boleh akun Header, dan Total Debit <strong>wajib sama</strong> dengan Total Kredit (toleransi pembulatan <= Rp 0,01).',
                        '<strong>DRAFT vs POSTED:</strong> Simpan sebagai <code>DRAFT</code> bila masih menunggu review supervisor; klik <code>POSTED</code> agar masuk ke Buku Besar & Laporan Keuangan.',
                        '<strong>Void / Reversal (Anti-Hapus):</strong> Jurnal yang sudah POSTED tidak dihapus permanen melainkan dibatalkan dengan <em>Jurnal Pembalik</em> sehingga jejak audit tetap utuh.'
                    ]
                },
                {
                    title: 'Buku Besar (GL) & Neraca Saldo (Trial Balance)',
                    page: 'acc_buku_besar',
                    selector: '.acc-tabs, .acc-topbar',
                    action: 'Telusuri histori mutasi per akun (Saldo Awal -> Mutasi -> Saldo Akhir) dan cek Neraca Saldo 6 kolom.',
                    details: [
                        '<strong>Tab Buku Besar:</strong> Menampilkan setiap baris jurnal yang menyentuh suatu akun secara kronologis lengkap dengan saldo berjalan.',
                        '<strong>Tab Neraca Saldo:</strong> Memastikan total seluruh saldo Debit dan Kredit perusahaan seimbang sebelum menyusun laporan keuangan.',
                        'Anda bisa langsung mengekspor Buku Besar maupun Neraca Saldo ke <strong>Excel (.xlsx)</strong>.'
                    ]
                },
                {
                    title: 'Revaluasi Kurs Valas & Auto-Jurnal Gaji',
                    page: 'acc_payroll_posting',
                    selector: '.acc-topbar',
                    action: 'Otomatiskan jurnal akhir bulan untuk gaji karyawan (Payroll) dan penyesuaian kurs mata uang asing.',
                    details: [
                        '<strong>Auto-Jurnal Gaji:</strong> Menarik rekap penggajian SDM langsung menjadi jurnal Beban Gaji, Tunjangan, BPJS, PPh 21, dan Kas/Bank tanpa ketik ulang.',
                        '<strong>Revaluasi Kurs Valas</strong> (menu Buku Besar): Menghitung laba/rugi selisih kurs belum terealisasi (<em>Unrealized Gain/Loss</em>) atas saldo kas, piutang, dan hutang valas per akhir bulan.'
                    ]
                }
            ]
        },
        {
            id: 'q7_persediaan_aset',
            num: 'Misi 7',
            title: 'Persediaan Stok, Opname & Penyusutan Aset',
            desc: 'Pantau Kartu Stok & Valuasi HPP, lakukan Penyesuaian Persediaan (Stock Opname), serta Penyusutan Aset Tetap bulanan.',
            pages: ['acc_persediaan', 'acc_penyesuaian_stok', 'acc_aset_penyusutan'],
            steps: [
                {
                    title: 'Kartu Stok & Valuasi HPP',
                    page: 'acc_persediaan',
                    selector: '.acc-topbar',
                    action: 'Periksa pergerakan kuantitas & nilai rupiah (HPP) setiap produk alkes secara real-time.',
                    details: [
                        'Menampilkan setiap mutasi Masuk (Pembelian/Retur Jual/Opname Plus) dan Keluar (Penjualan/Retur Beli/Opname Minus) lengkap dengan <strong>Unit Cost</strong>.',
                        'Total valuasi persediaan di sini harus cocok dengan saldo akun COA <strong>Persediaan Barang</strong> di Neraca.'
                    ]
                },
                {
                    title: 'Penyesuaian Persediaan (Stock Opname)',
                    page: 'acc_penyesuaian_stok',
                    selector: '.acc-topbar',
                    action: 'Catat selisih hasil stock opname gudang (barang hilang, rusak, kedaluwarsa, atau temuan lebih).',
                    details: [
                        'Penyesuaian stok otomatis mengoreksi kuantitas & nilai persediaan sekaligus membentuk jurnal ke akun <strong>Selisih / Kerugian Persediaan</strong>.',
                        'Wajib mencantumkan alasan penyesuaian untuk keperluan audit gudang.'
                    ]
                },
                {
                    title: 'Penyusutan & Disposisi Aset Tetap',
                    page: 'acc_aset_penyusutan',
                    selector: '.acc-topbar',
                    action: 'Jalankan penyusutan aset tetap bulanan (kendaraan, peralatan kantor, mesin lab) dalam 1 klik.',
                    details: [
                        'Sistem menghitung beban penyusutan bulanan secara otomatis (metode Garis Lurus / Saldo Menurun) dan memposting jurnal <strong>Dr. Beban Penyusutan / Cr. Akumulasi Penyusutan</strong>.',
                        'Saat aset dijual atau dihapusbukukan (<em>Disposisi</em>), sistem otomatis menghitung Laba/Rugi Pelepasan Aset dari Nilai Buku vs Harga Jual.'
                    ]
                }
            ]
        },
        {
            id: 'q8_pajak_coretax',
            num: 'Misi 8',
            title: 'Perpajakan Coretax (PPN & e-Bupot PPh)',
            desc: 'Generate Faktur Pajak Keluaran & XML Coretax, rekam Faktur Pajak Masukan, cek SPT Masa PPN, dan kelola Bukti Potong PPh.',
            pages: ['acc_pajak_keluaran', 'acc_pajak_masukan', 'acc_spt_ppn', 'acc_pph'],
            steps: [
                {
                    title: 'Faktur Pajak Keluaran & Export XML Coretax',
                    page: 'acc_pajak_keluaran',
                    selector: '.acc-topbar',
                    action: 'Tarik invoice penjualan ber-PPN menjadi Faktur Pajak Keluaran siap upload ke portal Coretax DJP.',
                    details: [
                        'Mendukung kode transaksi (<code>01</code>, <code>02</code> Instansi Pemerintah, <code>03</code>, <code>04</code> DPP Nilai Lain, <code>07</code>/<code>08</code>), NITKU, dan kode objek pajak barang/jasa.',
                        'Fitur <strong>Export XML Coretax</strong> menghasilkan file XML sesuai skema DJP sehingga tidak perlu input manual satu per satu di web pajak.'
                    ]
                },
                {
                    title: 'Faktur Pajak Masukan',
                    page: 'acc_pajak_masukan',
                    selector: '.acc-topbar',
                    action: 'Catat dan kelola Faktur Pajak Masukan dari supplier untuk dikreditkan pada Masa Pajak berjalan.',
                    details: [
                        'Membedakan Pajak Masukan yang <strong>Dapat Dikreditkan</strong> vs <strong>Tidak Dapat Dikreditkan</strong>.',
                        'Terhubung langsung dengan Faktur Pembelian (AP) agar nilai PPN Masukan sinkron dengan Buku Besar.'
                    ]
                },
                {
                    title: 'Rekap SPT Masa PPN & Bukti Potong PPh',
                    page: 'acc_spt_ppn',
                    selector: '.acc-topbar',
                    action: 'Pantau posisi PPN Kurang Bayar / Lebih Bayar setiap bulan serta rekap PPh 21/22/23/4(2).',
                    details: [
                        '<strong>SPT Masa PPN:</strong> Otomatis menyandingkan Total PPN Keluaran vs PPN Masukan yang dikreditkan -> langsung terlihat nominal PPN yang harus disetor (Kurang Bayar) atau dikompensasi.',
                        '<strong>Menu Bukti Potong PPh & e-Bupot:</strong> Mengelola daftar pemotongan PPh 23, PPh 4(2) Final, PPh 22, dan arsip bukti lapor pajak.'
                    ]
                }
            ]
        },
        {
            id: 'q9_laporan_cerdas',
            num: 'Misi 9 (Unggulan)',
            title: 'Laporan Cerdas, Drill-Down, Rasio & Audit Otomatis',
            desc: 'Fitur unggulan yang melampaui Accurate: klik interaktif Perbandingan YoY, Drill-Down ke Buku Besar, 12 Rasio Kesehatan, & Pre-Closing Audit!',
            pages: ['acc_laporan'],
            steps: [
                {
                    title: 'Pusat Laporan Keuangan Cerdas',
                    page: 'acc_laporan',
                    selector: '#lapTabs',
                    action: 'Anda berada di Pusat Laporan Keuangan. Di sini tersedia 8 tab analisis lengkap dari Laba Rugi hingga Audit Otomatis.',
                    details: [
                        'Seluruh laporan ditarik <strong>real-time</strong> dari jurnal POSTED tanpa perlu proses hitung ulang manual.',
                        'Mari kita praktikkan langsung satu per satu fitur cerdasnya dengan mengklik langsung tombol-tombol di layar!'
                    ]
                },
                {
                    title: 'Coba Fitur Perbandingan YoY / Periode Lalu',
                    page: 'acc_laporan',
                    selector: '#lapCompare',
                    requireChange: true,
                    action: 'PILIH "Bandingkan: Tahun Lalu (YoY)" atau "Periode Lalu" pada dropdown Bandingkan yang menyala!',
                    details: [
                        'Begitu dipilih, Laba Rugi maupun Neraca otomatis menampilkan <strong>5 kolom</strong>: Periode Ini, Pembanding, dan Selisih (Rp & %).',
                        '<strong>Warna Tren Cerdas:</strong> Kenaikan Pendapatan/Laba berwarna <span style="color:#059669;font-weight:700;">Hijau</span>, sedangkan penurunan HPP/Beban (penghematan biaya) juga otomatis berwarna <span style="color:#059669;font-weight:700;">Hijau</span>!'
                    ]
                },
                {
                    title: 'Praktik 1-Click Drill-Down ke Buku Besar',
                    page: 'acc_laporan',
                    selector: '#boxLr .acc-drill-row, #boxLr',
                    action: 'KLIK salah satu baris akun di tabel Laba Rugi (jika ada mutasi) untuk membuka Drill-Down Buku Besar, atau klik "Lanjut".',
                    details: [
                        'Setiap baris akun pada <strong>Laba Rugi</strong> dan <strong>Neraca</strong> dapat diklik langsung.',
                        'Modal Drill-Down langsung menampilkan Saldo Awal, Total Debit, Total Kredit, Saldo Akhir, daftar nomor jurnal (bisa diklik untuk cetak voucher), serta tombol <strong>Buka Penuh di Buku Besar</strong>.'
                    ]
                },
                {
                    title: 'Coba Tab Neraca (Balance Check)',
                    page: 'acc_laporan',
                    selector: '#lapTabs .acc-tab-btn[data-tab="tab-neraca"]',
                    requireClick: true,
                    action: 'KLIK tab "Neraca" yang menyala untuk melihat posisi Aset, Liabilitas, Ekuitas & Balance Check.',
                    details: [
                        'Badge <strong>BALANCE CHECK: SEIMBANG</strong> memverifikasi persamaan akuntansi <code>Aset = Liabilitas + Ekuitas</code> secara otomatis.',
                        'Jika mode <strong>Bandingkan YoY</strong> sedang aktif, Neraca juga otomatis menampilkan perbandingan aset & kewajiban antar tahun!'
                    ]
                },
                {
                    title: 'Coba Tab Rasio Keuangan & Health Score',
                    page: 'acc_laporan',
                    selector: '#lapTabs .acc-tab-btn[data-tab="tab-rasio"]',
                    requireClick: true,
                    action: 'KLIK tab "Rasio & Kesehatan" yang menyala untuk melihat Financial Health Score (0-100) & 12 Rasio CFO.',
                    details: [
                        'Menghitung otomatis 4 pilar kesehatan perusahaan: <strong>Likuiditas</strong> (Current/Quick/Cash Ratio), <strong>Profitabilitas</strong> (GPM/EBIT/NPM/ROA), <strong>Solvabilitas</strong> (DER/DAR), dan <strong>Modal Kerja</strong> (NWC, DSO umur piutang, DPO umur hutang).',
                        'Setiap rasio dilengkapi status <code>SEHAT / WASPADA / KRITIS</code> dan rumus transparannya agar manajemen mudah mengambil keputusan.'
                    ]
                },
                {
                    title: 'Coba Tab Audit Otomatis & Pre-Closing Health Check',
                    page: 'acc_laporan',
                    selector: '#lapTabs .acc-tab-btn[data-tab="tab-audit"]',
                    requireClick: true,
                    action: 'KLIK tab "Audit & Health Check" yang menyala untuk menjalankan 9 pemeriksaan anomali akuntansi otomatis!',
                    details: [
                        'Fitur ini <strong>tidak ada bawaan di Accurate</strong>: sebelum tutup buku, sistem otomatis memindai Neraca timpang, Jurnal Unbalance, Jurnal DRAFT menggantung, Saldo Kas/Bank minus, Mutasi Bank belum rekon, Piutang/Hutang overdue, Faktur Pajak belum terbit, hingga Periode lampau masih OPEN.',
                        'Jika ditemukan masalah, tinggal klik tombol <strong>Tindakan →</strong> di sisi kanan untuk langsung melompat ke modul perbaikannya.'
                    ]
                },
                {
                    title: 'Cetak PDF, Export Excel & Tutup Buku Tahunan',
                    page: 'acc_laporan',
                    selector: '.acc-topbar-actions',
                    action: 'Pelajari tombol aksi di kanan atas (Cetak A4/PDF, Export Excel, dan Tutup Buku Tahunan), lalu klik "Selesai"!',
                    details: [
                        '<strong>Cetak A4 / PDF & Export Excel:</strong> Menghasilkan laporan siap presentasi rapat direksi/bank/auditor.',
                        '<strong>Tutup Buku Tahunan:</strong> Memposting Jurnal Penutup per 31 Desember secara otomatis untuk memindahkan Laba/Rugi Tahun Berjalan ke <code>Laba Ditahan (3-2001)</code>.',
                        'Selamat! Anda telah menguasai fitur laporan tercanggih di Visi Accounting.'
                    ]
                }
            ]
        }
    ];

    /* =========================================================================
       STORAGE HELPERS
       ========================================================================= */
    function getDoneMap() {
        try { return JSON.parse(localStorage.getItem(STORAGE_DONE) || '{}') || {}; }
        catch (e) { return {}; }
    }
    function markQuestDone(questId) {
        var map = getDoneMap();
        map[questId] = true;
        try { localStorage.setItem(STORAGE_DONE, JSON.stringify(map)); } catch (e) {}
        updateTriggerBadge();
    }
    function resetAllProgress() {
        try {
            localStorage.removeItem(STORAGE_DONE);
            localStorage.removeItem(STORAGE_STATE);
        } catch (e) {}
        updateTriggerBadge();
    }
    function saveActiveState(questId, stepIdx) {
        try { localStorage.setItem(STORAGE_STATE, JSON.stringify({ questId: questId, stepIdx: stepIdx })); } catch (e) {}
    }
    function clearActiveState() {
        try { localStorage.removeItem(STORAGE_STATE); } catch (e) {}
    }
    function loadActiveState() {
        try { return JSON.parse(localStorage.getItem(STORAGE_STATE) || 'null'); }
        catch (e) { return null; }
    }

    function findQuest(questId) {
        for (var i = 0; i < QUESTS.length; i++) {
            if (QUESTS[i].id === questId) return QUESTS[i];
        }
        return null;
    }

    function findQuestForCurrentPage() {
        var cur = currentSeg();
        for (var i = 0; i < QUESTS.length; i++) {
            var pages = QUESTS[i].pages || [];
            for (var j = 0; j < pages.length; j++) {
                if (matchesPage(pages[j])) return QUESTS[i];
            }
        }
        return QUESTS[0];
    }

    /* =========================================================================
       DOM ELEMENTS & SPOTLIGHT ENGINE
       ========================================================================= */
    var masks = {};
    var ringEl = null;
    var ptrEl  = null;
    var cardEl = null;
    var hubEl  = null;

    var runningQuest = null;
    var runningIdx   = 0;
    var boundCleanup = null;

    function ensureOverlayDom() {
        if (cardEl) return;
        ['top', 'right', 'bottom', 'left'].forEach(function (side) {
            var m = document.createElement('div');
            m.className = 'vat-mask';
            m.style.display = 'none';
            document.body.appendChild(m);
            masks[side] = m;
        });

        ringEl = document.createElement('div');
        ringEl.className = 'vat-ring';
        ringEl.style.display = 'none';
        document.body.appendChild(ringEl);

        ptrEl = document.createElement('div');
        ptrEl.className = 'vat-pointer';
        ptrEl.style.display = 'none';
        document.body.appendChild(ptrEl);

        cardEl = document.createElement('div');
        cardEl.className = 'vat-card';
        cardEl.style.display = 'none';
        document.body.appendChild(cardEl);
    }

    function hideOverlay() {
        if (boundCleanup) { boundCleanup(); boundCleanup = null; }
        if (!cardEl) return;
        Object.keys(masks).forEach(function (k) { masks[k].style.display = 'none'; });
        ringEl.style.display = 'none';
        ptrEl.style.display  = 'none';
        cardEl.style.display = 'none';
    }

    function setSpotlightRect(rect, pointerText) {
        var vw = window.innerWidth;
        var vh = window.innerHeight;
        if (!rect) {
            // Dim full screen without cutout
            masks.top.style.cssText    = 'display:block;top:0;left:0;width:100vw;height:100vh;';
            masks.right.style.display  = 'none';
            masks.bottom.style.display = 'none';
            masks.left.style.display   = 'none';
            ringEl.style.display       = 'none';
            ptrEl.style.display        = 'none';
            return;
        }
        var pad = 6;
        var t = Math.max(0, rect.top - pad);
        var l = Math.max(0, rect.left - pad);
        var r = Math.min(vw, rect.right + pad);
        var b = Math.min(vh, rect.bottom + pad);
        var w = Math.max(0, r - l);
        var h = Math.max(0, b - t);

        masks.top.style.cssText    = 'display:block;top:0;left:0;width:' + vw + 'px;height:' + t + 'px;';
        masks.bottom.style.cssText = 'display:block;top:' + b + 'px;left:0;width:' + vw + 'px;height:' + Math.max(0, vh - b) + 'px;';
        masks.left.style.cssText   = 'display:block;top:' + t + 'px;left:0;width:' + l + 'px;height:' + h + 'px;';
        masks.right.style.cssText  = 'display:block;top:' + t + 'px;left:' + r + 'px;width:' + Math.max(0, vw - r) + 'px;height:' + h + 'px;';

        ringEl.style.cssText = 'display:block;top:' + t + 'px;left:' + l + 'px;width:' + w + 'px;height:' + h + 'px;';

        if (pointerText) {
            ptrEl.innerHTML = pointerText;
            ptrEl.style.display = 'block';
            var ptrTop = (t > 36) ? (t - 32) : (b + 8);
            var ptrLeft = Math.min(vw - 150, Math.max(8, l + (w / 2) - 60));
            ptrEl.style.top  = ptrTop + 'px';
            ptrEl.style.left = ptrLeft + 'px';
        } else {
            ptrEl.style.display = 'none';
        }
    }

    function positionCard(rect) {
        var vw = window.innerWidth;
        var vh = window.innerHeight;
        cardEl.style.display = 'flex';
        var cw = cardEl.offsetWidth || 440;
        var ch = cardEl.offsetHeight || 320;

        if (!rect) {
            cardEl.style.top  = Math.max(12, (vh - ch) / 2) + 'px';
            cardEl.style.left = Math.max(12, (vw - cw) / 2) + 'px';
            return;
        }
        var gap = 16;
        var top, left;
        // Prefer below target, else above, else right, else bottom-right floating
        if (rect.bottom + gap + ch <= vh - 12) {
            top  = rect.bottom + gap;
            left = Math.min(vw - cw - 12, Math.max(12, rect.left));
        } else if (rect.top - gap - ch >= 12) {
            top  = rect.top - gap - ch;
            left = Math.min(vw - cw - 12, Math.max(12, rect.left));
        } else if (rect.right + gap + cw <= vw - 12) {
            top  = Math.min(vh - ch - 12, Math.max(12, rect.top));
            left = rect.right + gap;
        } else {
            top  = Math.max(12, vh - ch - 16);
            left = Math.max(12, vw - cw - 16);
        }
        cardEl.style.top  = top + 'px';
        cardEl.style.left = left + 'px';
    }

    function findTargetEl(selector) {
        if (!selector) return null;
        var parts = selector.split(',');
        for (var i = 0; i < parts.length; i++) {
            var el = document.querySelector(parts[i].trim());
            if (el && el.offsetParent !== null) {
                return el;
            }
        }
        return null;
    }

    function renderStep() {
        if (!runningQuest) return;
        ensureOverlayDom();
        if (boundCleanup) { boundCleanup(); boundCleanup = null; }

        var steps = runningQuest.steps;
        if (runningIdx < 0) runningIdx = 0;
        if (runningIdx >= steps.length) {
            finishQuest();
            return;
        }

        saveActiveState(runningQuest.id, runningIdx);
        var step = steps[runningIdx];
        var pct  = Math.round(((runningIdx + 1) / steps.length) * 100);
        var needNav = step.page && !matchesPage(step.page);

        var targetEl = needNav ? null : findTargetEl(step.selector);
        if (targetEl) {
            try { targetEl.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' }); } catch (e) {}
        }

        var isInteractive = !needNav && targetEl && (step.requireClick || step.requireChange);
        var actionHtml = needNav
            ? '<i class="fas fa-compass mr-1"></i> Langkah ini berada di halaman modul <strong>' + step.page + '</strong>. Klik tombol oranye di bawah untuk langsung berpindah halaman dan melanjutkan panduan!'
            : '<i class="fas fa-hand-pointer mr-1"></i> ' + (step.action || 'Baca penjelasan detail di bawah, lalu klik Lanjut.');

        var detailsHtml = '';
        if (step.details && step.details.length) {
            detailsHtml = '<ul class="vat-detail-list">' + step.details.map(function (d) { return '<li>' + d + '</li>'; }).join('') + '</ul>';
        }
        var exampleHtml = step.example ? ('<div class="vat-example-box">' + step.example + '</div>') : '';

        var isLast = (runningIdx === steps.length - 1);
        var nextBtnHtml = '';
        if (needNav) {
            nextBtnHtml = '<button type="button" class="vat-btn vat-btn-warn" id="vatNavBtn"><i class="fas fa-external-link-alt"></i> Buka Halaman Modul &amp; Lanjut</button>';
        } else if (isLast) {
            nextBtnHtml = '<button type="button" class="vat-btn vat-btn-success" id="vatNextBtn"><i class="fas fa-trophy"></i> Selesaikan Misi</button>';
        } else {
            nextBtnHtml = '<button type="button" class="vat-btn vat-btn-primary" id="vatNextBtn">' + (isInteractive ? 'Lewati / Lanjut' : 'Lanjut') + ' <i class="fas fa-arrow-right"></i></button>';
        }

        cardEl.innerHTML =
            '<div class="vat-card-head">' +
                '<div><div class="vat-quest-tag">' + runningQuest.num + ' &bull; ' + runningQuest.title + '</div><div class="vat-step-title">' + step.title + '</div></div>' +
                '<button type="button" class="vat-close-btn" id="vatCloseBtn" title="Keluar Tutorial (Esc)">&times;</button>' +
            '</div>' +
            '<div class="vat-prog-bar-wrap"><div class="vat-prog-bar-fill" style="width:' + pct + '%;"></div></div>' +
            '<div class="vat-card-body">' +
                '<div class="vat-action-box">' + actionHtml + '</div>' +
                detailsHtml +
                exampleHtml +
            '</div>' +
            '<div class="vat-card-foot">' +
                '<span class="vat-step-counter">Langkah ' + (runningIdx + 1) + ' / ' + steps.length + '</span>' +
                '<div style="display:flex;gap:6px;">' +
                    (runningIdx > 0 ? '<button type="button" class="vat-btn vat-btn-ghost" id="vatPrevBtn"><i class="fas fa-arrow-left"></i> Kembali</button>' : '') +
                    nextBtnHtml +
                '</div>' +
            '</div>';

        var recalc = function () {
            if (!runningQuest) return;
            var el = needNav ? null : findTargetEl(step.selector);
            var rect = el ? el.getBoundingClientRect() : null;
            var ptrLabel = isInteractive ? (step.requireChange ? '&#128071; PILIH DI SINI' : '&#128071; KLIK DI SINI') : '';
            setSpotlightRect(rect, ptrLabel);
            positionCard(rect);
        };

        setTimeout(recalc, targetEl ? 180 : 10);
        window.addEventListener('resize', recalc);
        window.addEventListener('scroll', recalc, true);

        var closeBtn = document.getElementById('vatCloseBtn');
        var prevBtn  = document.getElementById('vatPrevBtn');
        var nextBtn  = document.getElementById('vatNextBtn');
        var navBtn   = document.getElementById('vatNavBtn');

        var goNext = function () {
            if (typeof step.onLeave === 'function') { try { step.onLeave(); } catch (e) {} }
            runningIdx++;
            renderStep();
        };
        var goPrev = function () {
            if (typeof step.onLeave === 'function') { try { step.onLeave(); } catch (e) {} }
            runningIdx--;
            renderStep();
        };

        if (closeBtn) closeBtn.addEventListener('click', stopTour);
        if (prevBtn)  prevBtn.addEventListener('click', goPrev);
        if (nextBtn)  nextBtn.addEventListener('click', goNext);
        if (navBtn) {
            navBtn.addEventListener('click', function () {
                saveActiveState(runningQuest.id, runningIdx);
                window.location.href = getBaseUrl() + step.page;
            });
        }

        // Real Game-Style Interactive Listener on Target Element
        var onTargetAct = null;
        var evtName = step.requireChange ? 'change' : 'click';
        if (isInteractive && targetEl) {
            onTargetAct = function () {
                setTimeout(goNext, 260);
            };
            targetEl.addEventListener(evtName, onTargetAct);
        }

        boundCleanup = function () {
            window.removeEventListener('resize', recalc);
            window.removeEventListener('scroll', recalc, true);
            if (onTargetAct && targetEl) {
                targetEl.removeEventListener(evtName, onTargetAct);
            }
        };
    }

    function startQuest(questId, startIdx) {
        var q = findQuest(questId);
        if (!q) return;
        closeHub();
        runningQuest = q;
        runningIdx   = typeof startIdx === 'number' ? startIdx : 0;
        renderStep();
    }

    function stopTour() {
        runningQuest = null;
        clearActiveState();
        hideOverlay();
    }

    function finishQuest() {
        var q = runningQuest;
        if (q) markQuestDone(q.id);
        runningQuest = null;
        clearActiveState();
        hideOverlay();

        if (typeof window.Swal !== 'undefined' && q) {
            window.Swal.fire({
                title: 'Misi Selesai!',
                html: 'Anda telah menuntaskan <strong>' + q.num + ': ' + q.title + '</strong>.<br><small class="text-muted">Buka tombol <b>Tutorial</b> kapan saja untuk melanjutkan misi berikutnya.</small>',
                icon: 'success',
                confirmButtonText: 'Pilih Misi Lain',
                showCancelButton: true,
                cancelButtonText: 'Tutup'
            }).then(function (r) {
                if (r.isConfirmed || r.value) openHub();
            });
        }
    }

    /* =========================================================================
       QUEST HUB MODAL
       ========================================================================= */
    function ensureHubDom() {
        if (hubEl) return;
        hubEl = document.createElement('div');
        hubEl.className = 'vat-hub-backdrop';
        hubEl.id = 'vatHubBackdrop';
        hubEl.addEventListener('click', function (e) {
            if (e.target === hubEl) closeHub();
        });
        document.body.appendChild(hubEl);
    }

    function openHub() {
        ensureHubDom();
        var doneMap = getDoneMap();
        var doneCnt = 0;
        QUESTS.forEach(function (q) { if (doneMap[q.id]) doneCnt++; });
        var pct = Math.round((doneCnt / QUESTS.length) * 100);
        var recQuest = findQuestForCurrentPage();

        var cardsHtml = QUESTS.map(function (q) {
            var isDone = !!doneMap[q.id];
            return '<div class="vat-quest-card ' + (isDone ? 'is-done' : '') + '">' +
                '<div>' +
                    '<div class="d-flex justify-content-between align-items-center">' +
                        '<span class="vat-quest-num">' + q.num + '</span>' +
                        (isDone ? '<span class="badge badge-success"><i class="fas fa-check"></i> Selesai</span>' : '<span class="badge badge-light border">' + q.steps.length + ' Langkah</span>') +
                    '</div>' +
                    '<div class="vat-quest-name">' + q.title + '</div>' +
                    '<div class="vat-quest-desc">' + q.desc + '</div>' +
                '</div>' +
                '<div class="vat-quest-meta">' +
                    '<button type="button" class="vat-btn ' + (isDone ? 'vat-btn-ghost' : 'vat-btn-primary') + ' w-100 justify-content-center vat-start-quest" data-qid="' + q.id + '">' +
                        '<i class="fas fa-play"></i> ' + (isDone ? 'Ulangi Misi' : 'Mulai Misi') +
                    '</button>' +
                '</div>' +
            '</div>';
        }).join('');

        hubEl.innerHTML =
            '<div class="vat-hub-modal" role="dialog" aria-modal="true">' +
                '<div class="vat-hub-head">' +
                    '<div>' +
                        '<div style="font-size:11px;color:#fde68a;font-weight:700;letter-spacing:.6px;text-transform:uppercase;"><i class="fas fa-gamepad mr-1"></i> Interactive Walkthrough Mode</div>' +
                        '<h4 class="mb-0 font-weight-bold text-white" style="font-size:18px;">Pusat Tutorial Interaktif Visi Accounting</h4>' +
                    '</div>' +
                    '<button type="button" class="vat-close-btn" id="vatHubClose">&times;</button>' +
                '</div>' +
                '<div class="vat-hub-body">' +
                    '<div class="d-flex justify-content-between align-items-center flex-wrap p-3 mb-3 bg-white border rounded" style="gap:10px;">' +
                        '<div style="flex:1;min-width:220px;">' +
                            '<div class="d-flex justify-content-between small font-weight-bold mb-1"><span>Progres Penguasaan Visi Accounting</span><span class="text-primary">' + doneCnt + ' / ' + QUESTS.length + ' Misi (' + pct + '%)</span></div>' +
                            '<div class="vat-prog-bar-wrap rounded"><div class="vat-prog-bar-fill rounded" style="width:' + pct + '%;"></div></div>' +
                        '</div>' +
                        '<div style="display:flex;gap:8px;flex-wrap:wrap;">' +
                            '<button type="button" class="vat-btn vat-btn-warn vat-start-quest" data-qid="' + recQuest.id + '"><i class="fas fa-bolt"></i> Mulai Panduan Halaman Ini</button>' +
                            (doneCnt > 0 ? '<button type="button" class="vat-btn vat-btn-ghost" id="vatResetBtn"><i class="fas fa-redo"></i> Reset</button>' : '') +
                        '</div>' +
                    '</div>' +
                    '<div class="vat-hub-grid">' + cardsHtml + '</div>' +
                '</div>' +
            '</div>';

        hubEl.classList.add('is-open');
        document.getElementById('vatHubClose').addEventListener('click', closeHub);
        var resetBtn = document.getElementById('vatResetBtn');
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                resetAllProgress();
                openHub();
            });
        }
        var starts = hubEl.querySelectorAll('.vat-start-quest');
        for (var i = 0; i < starts.length; i++) {
            starts[i].addEventListener('click', function () {
                startQuest(this.getAttribute('data-qid'), 0);
            });
        }
    }

    function closeHub() {
        if (hubEl) hubEl.classList.remove('is-open');
    }

    function updateTriggerBadge() {
        var badge = document.getElementById('vaTourProgBadge');
        if (!badge) return;
        var doneMap = getDoneMap();
        var cnt = 0;
        QUESTS.forEach(function (q) { if (doneMap[q.id]) cnt++; });
        badge.textContent = cnt + '/' + QUESTS.length;
    }

    function initTour() {
        var btn = document.getElementById('vaTourBtn');
        if (btn && btn.dataset.vatInit !== '1') {
            btn.dataset.vatInit = '1';
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                openHub();
            });
            updateTriggerBadge();
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                if (runningQuest) stopTour();
                closeHub();
            }
        });

        // Auto-resume cross-page active quest
        var active = loadActiveState();
        if (active && active.questId) {
            var q = findQuest(active.questId);
            if (q && q.steps[active.stepIdx]) {
                setTimeout(function () {
                    startQuest(active.questId, active.stepIdx);
                }, 350);
            } else {
                clearActiveState();
            }
        }
    }

    window.VisiAccountingTour = {
        openHub: openHub,
        startQuest: startQuest,
        stop: stopTour,
        quests: QUESTS
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTour);
    } else {
        initTour();
    }
})();
