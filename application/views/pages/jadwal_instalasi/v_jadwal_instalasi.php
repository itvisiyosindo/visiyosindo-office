<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet" />
<style>
    .ji-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; box-shadow:0 1px 3px rgba(0,0,0,0.06); }
    #jiTabs .nav-link { color:#334155 !important; font-weight:600; background:#f8fafc; border-color:#e2e8f0; margin-right:4px; }
    #jiTabs .nav-link:hover { color:#0f172a !important; background:#f1f5f9; }
    #jiTabs .nav-link.active { color:#1d4ed8 !important; background:#fff !important; border-color:#cbd5e1 #cbd5e1 #fff !important; border-top:2px solid #2563eb !important; }
    .ji-badge-legend span { display:inline-block; margin-right:12px; font-size:12px; color:#334155; }
    .ji-dot { display:inline-block; width:10px; height:10px; border-radius:50%; margin-right:5px; vertical-align:middle; }
    #jiCalendar { min-height:540px; width:100%; }
    #jiCalendar .fc-scrollgrid,
    #jiCalendar .fc-col-header,
    #jiCalendar .fc-daygrid-body,
    #jiCalendar .fc-daygrid-body table { width:100% !important; }
    #jiCalendar .fc-toolbar-title { font-size:1.25rem; font-weight:700; color:#1e293b; }
    #jiCalendar .fc-col-header-cell { background:#f8fafc; padding:8px 0; font-weight:700; color:#334155; }
    #jiCalendar .fc-daygrid-day:hover { background:#f8fafc; cursor:pointer; }
    #jiCalendar .fc-day-today { background:#eff6ff !important; }
    #jiCalendar .fc-event { cursor:pointer; font-size:11.5px; padding:2px 5px; border-radius:4px; border:none !important; margin-bottom:2px; }
    #jiCalendar .fc-event-title { font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .ji-rec-table th, .ji-rec-table td { font-size:12px; vertical-align:middle !important; padding:6px 8px !important; }
    .ji-step-box { border:1px solid #e2e8f0; border-radius:8px; padding:14px; margin-bottom:14px; background:#f8fafc; }
    .ji-step-box h6 { font-weight:700; color:#1e293b; margin-bottom:10px; display:flex; justify-content:space-between; align-items:center; }
    .ji-stepper { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:14px; }
    .ji-stepper .step-pill { flex:1; min-width:110px; text-align:center; font-size:11px; font-weight:600; padding:6px 8px; border-radius:6px; background:#e2e8f0; color:#475569; }
    .ji-stepper .step-pill.done { background:#dcfce7; color:#166534; border:1px solid #86efac; }
    .ji-stepper .step-pill.active { background:#dbeafe; color:#1d4ed8; border:1px solid #93c5fd; }
    .ji-stepper .step-pill.rejected { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }
    #modalFormJadwal .select2-container, #modalBuatTiket .select2-container { width:100% !important; }
    #modalFormJadwal .form-row > .form-group,
    #modalDetail .form-row > .form-group,
    #modalBuatTiket .form-row > .form-group { margin-top:0 !important; padding-top:0 !important; border-top:0 !important; }
    #modalBuatTiket .select2-container--default .select2-selection--single { height:31px; padding:2px 6px; border:1px solid #ced4da; }
    #modalBuatTiket .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:25px; font-size:13px; }
    #modalBuatTiket .select2-container--default .select2-selection--single .select2-selection__arrow { height:29px; }
    .ji-total-box { background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; padding:8px 12px; font-weight:700; color:#1e40af; }
    #modalFormJadwal, #modalDetail, #modalApiConfig, #modalBuatTiket { overflow-y:auto !important; }
    #modalFormJadwal .modal-dialog, #modalDetail .modal-dialog, #modalBuatTiket .modal-dialog { margin:0.75rem auto; }
    #modalFormJadwal .modal-content, #modalDetail .modal-content, #modalBuatTiket .modal-content { overflow:hidden; }
    #modalFormJadwal .modal-body, #modalDetail .modal-body, #modalBuatTiket .modal-body { max-height:calc(100vh - 170px) !important; overflow-y:auto !important; padding-bottom:24px !important; -webkit-overflow-scrolling:touch; }
</style>

<header class="page-header">
    <h2><i class="fas fa-calendar-check mr-2"></i><?= htmlspecialchars($page_title) ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= htmlspecialchars($page_desc) ?></span></li>
        </ol>
    </div>
</header>

<section class="card ji-card">
    <header class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h2 class="card-title mb-0">Koordinasi Jadwal Instalasi &amp; SOP Dinas <span class="badge badge-success ml-1" id="jiLivePill" style="font-size:10px;vertical-align:middle;" title="Sinkronisasi otomatis setiap 10 detik">&#9679; Realtime</span></h2>
            <small class="text-muted">PO Mesin / PO Ukes &amp; Upar / PO Kalibrasi — Pengajuan, penjadwalan, tiket/hotel &amp; ceklis tersistem.</small>
        </div>
        <div class="mt-2 mt-md-0">
            <?php if ($roles['is_admin'] || $roles['is_head_accounting']): ?>
                <button type="button" class="btn btn-outline-secondary btn-sm mr-1" id="btnSettingApi">
                    <i class="fas fa-key mr-1"></i> API Harga Live
                    <span class="badge badge-<?= !empty($has_serpapi_key) ? 'success' : 'warning' ?> ml-1" id="badgeApiStatus">
                        <?= !empty($has_serpapi_key) ? ('Aktif · ' . (int) $serpapi_used_month . '/250') : 'Belum Set' ?>
                    </span>
                </button>
            <?php endif; ?>
            <?php if ($roles['is_visilab_cro'] || $roles['is_teknisi']): ?>
                <button type="button" class="btn btn-primary btn-sm" id="btnTambahJadwal">
                    <i class="fas fa-plus mr-1"></i> Input PO / Jadwal Baru
                </button>
            <?php endif; ?>
        </div>
    </header>

    <div class="card-body">
        <ul class="nav nav-tabs mb-3" id="jiTabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" data-toggle="tab" href="#tabKalender" role="tab" id="linkTabKalender">
                    <i class="fas fa-calendar-alt mr-1"></i> Kalender Jadwal
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-toggle="tab" href="#tabDaftar" role="tab" id="linkTabDaftar">
                    <i class="fas fa-list mr-1"></i> Daftar &amp; Proses
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-toggle="tab" href="#tabApproval" role="tab" id="linkTabApproval">
                    <i class="fas fa-check-double mr-1"></i> Antrean Approval
                    <span class="badge badge-danger ml-1" id="badgeApprovalCount" style="<?= $approval_count > 0 ? '' : 'display:none;' ?>"><?= (int) $approval_count ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-toggle="tab" href="#tabRekap" role="tab" id="linkTabRekap">
                    <i class="fas fa-file-excel mr-1"></i> Rekap Bulanan
                </a>
            </li>
        </ul>

        <div class="tab-content">
            <!-- TAB 1: KALENDER -->
            <div class="tab-pane fade show active" id="tabKalender" role="tabpanel">
                <div class="ji-badge-legend mb-3">
                    <span><i class="ji-dot" style="background:#f59e0b"></i>Rencana</span>
                    <span><i class="ji-dot" style="background:#2563eb"></i>Terkunci (Verified)</span>
                    <span><i class="ji-dot" style="background:#16a34a"></i>Selesai</span>
                    <span><i class="ji-dot" style="background:#7c3aed"></i>Jadwal Visilab Lain (Slot Terpakai)</span>
                    <span class="text-muted"><i class="fas fa-info-circle"></i> Klik tanggal kosong untuk menjadwalkan.</span>
                </div>
                <div id="jiCalendar"></div>
            </div>

            <!-- TAB 2: DAFTAR & PROSES -->
            <div class="tab-pane fade" id="tabDaftar" role="tabpanel">
                <div class="form-row mb-3">
                    <div class="col-md-3 mb-2">
                        <select id="filterStatus" class="form-control form-control-sm">
                            <option value="">-- Semua Status --</option>
                            <option value="draft">Draft</option>
                            <option value="rencana">Rencana</option>
                            <option value="terkunci">Terkunci</option>
                            <option value="selesai">Selesai</option>
                            <option value="batal">Batal</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <select id="filterTeknisi" class="form-control form-control-sm">
                            <option value="">-- Semua Teknisi --</option>
                            <?php foreach ($teknisi_list as $t): ?>
                                <option value="<?= (int) $t->pengguna_id ?>"><?= htmlspecialchars($t->nama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-2">
                        <button type="button" class="btn btn-sm btn-secondary" id="btnFilterDaftar"><i class="fas fa-filter mr-1"></i>Filter</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm" id="tblDaftar">
                        <thead class="thead-light">
                            <tr>
                                <th>Kode &amp; PO</th>
                                <th>Customer &amp; Lokasi</th>
                                <th>Unit</th>
                                <th>Tanggal &amp; Teknisi</th>
                                <th>Status Jadwal</th>
                                <th>Dinas (GA)</th>
                                <th>Biaya / Hotel / Pesawat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: ANTREAN APPROVAL -->
            <div class="tab-pane fade" id="tabApproval" role="tabpanel">
                <div class="alert alert-info py-2 small">
                    Menampilkan jadwal yang menunggu verifikasi / approval sesuai peran Anda (Visilab, Teknisi, Head of Technician, GA, Staff Accounting, atau Head of Accounting &amp; Tax).
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm" id="tblApproval">
                        <thead class="thead-light">
                            <tr>
                                <th>Kode &amp; Customer</th>
                                <th>Tanggal &amp; Teknisi</th>
                                <th>Est. Biaya Dinas</th>
                                <th>Tugas Menunggu Tindakan Anda</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 4: REKAP BULANAN -->
            <div class="tab-pane fade" id="tabRekap" role="tabpanel">
                <div class="form-row align-items-end mb-3">
                    <div class="col-md-2 mb-2">
                        <label class="small mb-1">Bulan</label>
                        <select id="rekapMonth" class="form-control form-control-sm">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?= $m ?>" <?= $m == (int) date('m') ? 'selected' : '' ?>>
                                    <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="small mb-1">Tahun</label>
                        <select id="rekapYear" class="form-control form-control-sm">
                            <?php for ($y = (int) date('Y') - 1; $y <= (int) date('Y') + 1; $y++): ?>
                                <option value="<?= $y ?>" <?= $y == (int) date('Y') ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="small mb-1">Teknisi</label>
                        <select id="rekapTeknisi" class="form-control form-control-sm">
                            <option value="">-- Semua Teknisi --</option>
                            <?php foreach ($teknisi_list as $t): ?>
                                <option value="<?= (int) $t->pengguna_id ?>"><?= htmlspecialchars($t->nama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5 mb-2">
                        <button type="button" class="btn btn-sm btn-primary" id="btnLoadRekap"><i class="fas fa-search mr-1"></i> Tampilkan</button>
                        <button type="button" class="btn btn-sm btn-success" id="btnExportRekap"><i class="fas fa-file-excel mr-1"></i> Export Excel</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm" id="tblRekap">
                        <thead class="thead-light">
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Teknisi</th>
                                <th>Nama Customer</th>
                                <th>Alamat Customer</th>
                                <th>Unit Instalasi</th>
                                <th>Biaya Dinas</th>
                                <th>Status</th>
                                <th>Dokumentasi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- MODAL INPUT / EDIT JADWAL -->
<div class="modal fade" id="modalFormJadwal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formJadwal" class="modal-content">
            <div class="modal-header bg-dark text-white py-2 px-3">
                <h5 class="modal-title mb-0" id="modalFormTitle">Input Jadwal Instalasi Unit</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="f_id">
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Jenis PO *</label>
                        <select name="jenis_po" id="f_jenis_po" class="form-control form-control-sm" required>
                            <option value="PO Mesin">PO Mesin</option>
                            <option value="PO Ukes & Upar">PO Ukes &amp; Upar</option>
                            <option value="PO Kalibrasi">PO Kalibrasi</option>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label>No. PO</label>
                        <input type="text" name="no_po" id="f_no_po" class="form-control form-control-sm" placeholder="Opsional">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Unit yang Diinstalasi *</label>
                        <input type="text" name="unit_instalasi" id="f_unit_instalasi" class="form-control form-control-sm" required placeholder="Nama / tipe unit">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-12">
                        <label>Pihak Ketiga <small class="text-muted">(Jika ada — opsional)</small></label>
                        <input type="text" name="pihak_ketiga" id="f_pihak_ketiga" class="form-control form-control-sm" placeholder="Nama vendor / pihak ketiga terkait (kosongkan jika tidak ada)">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Pilih Customer (Master)</label>
                        <select name="id_pelanggan" id="f_id_pelanggan" class="form-control form-control-sm">
                            <option value="">-- Cari customer atau ketik manual --</option>
                            <?php foreach ($pelanggan_list as $p): ?>
                                <option value="<?= (int) $p->id_pelanggan ?>"
                                    data-nama="<?= htmlspecialchars($p->identitas_pelanggan) ?>"
                                    data-alamat="<?= htmlspecialchars(isset($p->alamat) ? (string) $p->alamat : '') ?>"
                                    data-kota="<?= htmlspecialchars(isset($p->kota) ? (string) $p->kota : '') ?>"
                                    data-provinsi="<?= htmlspecialchars(isset($p->provinsi) ? (string) $p->provinsi : '') ?>">
                                    <?= htmlspecialchars($p->identitas_pelanggan) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Nama Customer *</label>
                        <input type="text" name="nama_customer" id="f_nama_customer" class="form-control form-control-sm" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Kota Tujuan</label>
                        <input type="text" name="kota" id="f_kota" class="form-control form-control-sm" placeholder="Contoh: Yogyakarta">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Provinsi</label>
                        <input type="text" name="provinsi" id="f_provinsi" class="form-control form-control-sm" placeholder="Contoh: DI Yogyakarta">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Alamat Lengkap</label>
                        <input type="text" name="alamat_customer" id="f_alamat_customer" class="form-control form-control-sm">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Tanggal Mulai Estimasi</label>
                        <input type="date" name="tanggal_mulai" id="f_tanggal_mulai" class="form-control form-control-sm">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Tanggal Selesai Estimasi</label>
                        <input type="date" name="tanggal_selesai" id="f_tanggal_selesai" class="form-control form-control-sm">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Teknisi</label>
                        <select name="teknisi_id" id="f_teknisi_id" class="form-control form-control-sm">
                            <option value="">-- Pilih Teknisi --</option>
                            <?php foreach ($teknisi_list as $t): ?>
                                <option value="<?= (int) $t->pengguna_id ?>" data-nama="<?= htmlspecialchars($t->nama) ?>"><?= htmlspecialchars($t->nama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <input type="hidden" name="estimasi_biaya" id="f_estimasi_biaya">

                <!-- PANEL REKOMENDASI TEKNISI (EFISIENSI BIAYA & WAKTU) -->
                <div class="ji-step-box">
                    <h6>
                        <span><i class="fas fa-route text-primary mr-1"></i> Rekomendasi Teknisi (Efisiensi Dana &amp; Waktu)</span>
                        <div>
                            <button type="button" class="btn btn-xs btn-outline-info mr-1" id="btnCheckLiveHotelRec"><i class="fas fa-hotel mr-1"></i>Hotel Live</button>
                            <button type="button" class="btn btn-xs btn-outline-primary" id="btnRefreshRec">Hitung Ulang</button>
                        </div>
                    </h6>
                    <div id="recLiveHotelBox" class="mb-2" style="display:none;"></div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0 ji-rec-table" id="tblRekomendasi">
                            <thead class="thead-light">
                                <tr>
                                    <th>Teknisi</th>
                                    <th>Posisi Terakhir</th>
                                    <th>Jarak &amp; Moda</th>
                                    <th>Est. Budget Awal</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td colspan="6" class="text-center text-muted">Isi Kota Tujuan &amp; Tanggal untuk membandingkan teknisi paling efisien.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="form-group mb-0">
                    <label>Catatan</label>
                    <textarea name="catatan" id="f_catatan" rows="2" class="form-control form-control-sm"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save mr-1"></i> Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL SETTING SERPAPI -->
<div class="modal fade" id="modalApiConfig" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formApiConfig" class="modal-content">
            <div class="modal-header bg-dark text-white py-2 px-3">
                <h5 class="modal-title mb-0"><i class="fas fa-key mr-1"></i> Pengaturan API Harga Live (SerpAPI)</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 small">
                    <strong>1. Rute &amp; Jarak Darat (OSRM):</strong> Sudah aktif otomatis 100% gratis tanpa API Key.<br>
                    <strong>2. Harga Pesawat &amp; Hotel Live (SerpAPI):</strong> Gratis 250 cek/bulan di <a href="https://serpapi.com/" target="_blank">serpapi.com</a>. Hasil otomatis di-cache 24 jam agar hemat kuota.
                </div>
                <div class="form-group mb-1">
                    <label class="small font-weight-bold">SerpAPI Key</label>
                    <input type="text" name="serpapi_key" id="f_serpapi_key" class="form-control form-control-sm" placeholder="Tempel API Key dari dashboard serpapi.com">
                    <small class="text-muted">Kosongkan lalu Simpan jika ingin menonaktifkan. Pemakaian bulan ini: <strong id="txtSerpUsed"><?= (int) $serpapi_used_month ?></strong> / 250.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save mr-1"></i> Simpan API Key</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL DETAIL & SOP WORKFLOW -->
<div class="modal fade" id="modalDetail" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2 px-3">
                <h5 class="modal-title mb-0" id="d_title">Detail Jadwal Instalasi &amp; SOP</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="detailBody">
                <div class="text-center py-4 text-muted">Memuat...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL BUAT JOB TIKET (Persis Form Tambah Ticketing, Auto-Prefill dari Jadwal) -->
<div class="modal fade" id="modalBuatTiket" data-backdrop="static" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formBuatTiket" class="modal-content" autocomplete="off">
            <div class="modal-header bg-dark text-white py-2 px-3">
                <h5 class="modal-title mb-0"><i class="fas fa-ticket-alt mr-1"></i> Form Tambah Job Tiket</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-1 px-2 small mb-3">
                    <i class="fas fa-magic mr-1"></i>Data yang sudah diketahui dari Jadwal Instalasi otomatis terisi di bawah ini. Lengkapi field wajib lainnya lalu klik <strong>Simpan Tiket</strong>.
                </div>
                <div class="form-group mb-2">
                    <label class="small font-weight-bold">Pelanggan <span class="text-danger">*</span></label>
                    <div class="custom-control custom-checkbox mb-1">
                        <input type="checkbox" class="custom-control-input" id="bt_chk_manual" name="pelanggan_manual_flag" value="1">
                        <label class="custom-control-label small text-info" for="bt_chk_manual"><i class="fas fa-user-edit mr-1"></i>Pelanggan tidak terdaftar (input manual)</label>
                    </div>
                    <div id="bt_wrap_select">
                        <select class="form-control form-control-sm" id="bt_list_pelanggan" name="list_pelanggan">
                            <option value="">- Pilih Pelanggan -</option>
                            <?php foreach ($pelanggan_list as $p): ?>
                                <option value="<?= (int) $p->id_pelanggan ?>"
                                    data-cpname="<?= htmlspecialchars(isset($p->cpname) ? (string) $p->cpname : '', ENT_QUOTES) ?>"
                                    data-kontak="<?= htmlspecialchars(isset($p->kontak) ? (string) $p->kontak : '', ENT_QUOTES) ?>">
                                    <?= htmlspecialchars($p->identitas_pelanggan) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="bt_wrap_manual" style="display:none;">
                        <input type="text" class="form-control form-control-sm" id="bt_pelanggan_manual" name="pelanggan_manual" placeholder="Ketik nama pelanggan...">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6 mb-2">
                        <label class="small font-weight-bold">Nama Contact Person</label>
                        <input type="text" class="form-control form-control-sm" id="bt_nama_cp" name="nama_contact_person" placeholder="Masukkan Nama CP Customer untuk Notifikasi">
                    </div>
                    <div class="form-group col-md-6 mb-2">
                        <label class="small font-weight-bold">Contact Person</label>
                        <input type="text" class="form-control form-control-sm" id="bt_contact_person" name="contact_person" placeholder="Masukkan Nomor WA CP Customer untuk Notifikasi">
                    </div>
                </div>
                <div class="form-group mb-2">
                    <label class="small font-weight-bold">Subject <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm" id="bt_subject" name="subject" placeholder="Masukkan Subject (Instalasi, Trouble, Ukes, Upar, etc)" required>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6 mb-2">
                        <label class="small font-weight-bold">Kategori Tiket <span class="text-danger">*</span></label>
                        <select class="form-control form-control-sm" id="bt_kategori" name="kategori" required>
                            <option value="">- Pilih Kategori -</option>
                            <?php foreach (($kategori_tiket_list ?? []) as $kt): ?>
                                <option value="<?= (int) $kt->id_topik ?>"><?= htmlspecialchars($kt->nama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-6 mb-2">
                        <label class="small font-weight-bold">Prioritas <span class="text-danger">*</span></label>
                        <select class="form-control form-control-sm" id="bt_prioritas" name="prioritas" required>
                            <option value="">- Pilih Prioritas -</option>
                            <option value="1">Low</option>
                            <option value="2">Medium</option>
                            <option value="3">High</option>
                            <option value="4">Urgent</option>
                        </select>
                    </div>
                </div>
                <div class="form-group mb-2">
                    <label class="small font-weight-bold">Deskripsi <span class="text-danger">*</span></label>
                    <textarea class="form-control form-control-sm" id="bt_deskripsi" name="deskripsi" rows="3" placeholder="Masukkan Deskripsi (Instalasi, Trouble, Ukes, Upar, etc)" required></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6 mb-2">
                        <label class="small font-weight-bold">File Pendukung</label>
                        <input type="text" class="form-control form-control-sm" id="bt_attachment" name="attachment" placeholder="Masukkan Link Google Drive untuk data pendukung">
                    </div>
                    <div class="form-group col-md-6 mb-2">
                        <label class="small font-weight-bold">File Invoice</label>
                        <input type="text" class="form-control form-control-sm" id="bt_invoice" name="invoice" placeholder="Masukkan Link Google Drive untuk file invoice">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4 mb-2">
                        <label class="small font-weight-bold">Waktu Pengerjaan (Mulai) <span class="text-danger">*</span></label>
                        <input type="date" class="form-control form-control-sm" id="bt_start" name="start" required>
                    </div>
                    <div class="form-group col-md-4 mb-2">
                        <label class="small font-weight-bold">Waktu Pengerjaan (Selesai) <span class="text-danger">*</span></label>
                        <input type="date" class="form-control form-control-sm" id="bt_end" name="end" required>
                    </div>
                    <div class="form-group col-md-4 mb-2">
                        <label class="small font-weight-bold">Deadline Pengerjaan / Task <span class="text-danger">*</span></label>
                        <input type="date" class="form-control form-control-sm" id="bt_tgl_deadline" name="tgl_deadline" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" required>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Apakah ada UKES atau UPAR ? <span class="text-danger">*</span></label>
                    <select class="form-control form-control-sm" id="bt_id_visilab" name="id_visilab" required>
                        <option value="1">Tidak</option>
                        <option value="2">Ada</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-save mr-1"></i> Simpan Tiket</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/id.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var BASE = '<?= rtrim(base_url(), '/') ?>/';
    var FORM_URL = <?= json_encode($form_customer_url) ?>;
    var SURAT_DINAS_LIST = <?= json_encode(array_map(function($sd) {
        return [
            'id' => (int) $sd->id,
            'kode' => (string) ($sd->kode ?? ('SD#' . $sd->id)),
            'pengaju' => (string) ($sd->nama_karyawan ?? ($sd->pengaju_nama ?? '-')),
            'lokasi' => (string) ($sd->lokasi_dinas ?? '-'),
            'tgl' => (string) ($sd->tgl_dinas ?? ''),
            'perihal' => (string) ($sd->perihal ?? ''),
        ];
    }, $surat_dinas_list ?? [])) ?>;
    var ROLES = <?= json_encode([
        'uid' => (int) $roles['uid'],
        'is_admin' => $roles['is_admin'],
        'is_visilab_cro' => $roles['is_visilab_cro'],
        'is_teknisi' => $roles['is_teknisi'],
        'is_head_tech' => $roles['is_head_tech'],
        'is_ga' => $roles['is_ga'],
        'is_accounting' => $roles['is_accounting'],
        'is_head_accounting' => $roles['is_head_accounting'],
    ]) ?>;

    var calendar = null;
    var calendarDirty = false;
    var daftarDirty = true;
    var approvalDirty = true;
    var rekapDirty = true;
    var currentDetail = null;
    var recTimer = null;
    var recXhr = null;
    var lastSyncSig = null;

    function apiGet(url, data, doneCb, failCb) {
        if (typeof data === 'function') { failCb = doneCb; doneCb = data; data = {}; }
        return $.ajax({
            url: url,
            type: 'GET',
            data: data || {},
            dataType: 'json',
            cache: false
        }).done(doneCb).fail(failCb || function() {});
    }

    function setFormBusy(formEl, busy) {
        var btns = $(formEl).find('button[type=submit]');
        btns.each(function() {
            var b = $(this);
            if (busy) {
                if (!b.data('orig-html')) b.data('orig-html', b.html());
                b.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Menyimpan...');
            } else {
                b.prop('disabled', false);
                if (b.data('orig-html')) b.html(b.data('orig-html'));
            }
        });
    }

    function notify(type, title, text) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: type, title: title, text: text, confirmButtonColor: '#2563eb' });
        } else {
            alert((title ? title + ': ' : '') + (text || ''));
        }
    }

    function fmtRp(n) {
        var v = Number(n || 0);
        if (!v) return 'Rp 0';
        return 'Rp ' + Math.round(v).toLocaleString('id-ID');
    }

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function(m) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
        });
    }

    function safeHref(raw) {
        var u = String(raw || '').trim();
        if (!u) return '';
        if (!/^https?:\/\//i.test(u)) {
            if (/^[a-z0-9.-]+\.[a-z]{2,}(\/.*)?$/i.test(u)) u = 'https://' + u;
            else return '';
        }
        return /^https?:\/\/[^\s]+$/i.test(u) ? u : '';
    }

    function dokumentasiHref(raw) {
        var v = String(raw || '').trim();
        if (!v) return '';
        if (/^https?:\/\//i.test(v)) return safeHref(v);
        return BASE + v.replace(/^\/+/, '');
    }

    function detectLinkSource(url) {
        try {
            var host = new URL(url).hostname.replace(/^www\./i, '').toLowerCase();
            if (host.indexOf('drive.google.com') !== -1) return 'Google Drive';
            if (host.indexOf('traveloka') !== -1) return 'Traveloka';
            if (host.indexOf('tiket.com') !== -1) return 'Tiket.com';
            if (host.indexOf('trip.com') !== -1) return 'Trip.com';
            if (host.indexOf('agoda') !== -1) return 'Agoda';
            if (host.indexOf('booking.com') !== -1) return 'Booking.com';
            if (host.indexOf('google.com') !== -1 && url.indexOf('/travel') !== -1) return 'Google Travel';
            return host || 'Link';
        } catch (e) {
            return 'Link';
        }
    }

    function parseLinksField(raw) {
        if (!raw) return [];
        var list = [];
        if (typeof raw === 'string') {
            var trimmed = raw.trim();
            if (!trimmed) return [];
            if (trimmed.charAt(0) === '[') {
                try {
                    var arr = JSON.parse(trimmed);
                    if (Array.isArray(arr)) {
                        arr.forEach(function(it) {
                            if (typeof it === 'string') {
                                var h = safeHref(it);
                                if (h) list.push({ label: '', url: h });
                            } else if (it && it.url) {
                                var h2 = safeHref(it.url);
                                if (h2) list.push({ label: String(it.label || '').trim(), url: h2 });
                            }
                        });
                        return list;
                    }
                } catch (e) {}
            }
            trimmed.split(/\r?\n/).forEach(function(line) {
                var h = safeHref(line);
                if (h) list.push({ label: '', url: h });
            });
        }
        return list;
    }

    function renderLinkBadges(raw, prefixLabel, cls, icon) {
        var items = parseLinksField(raw);
        if (!items.length) return '';
        return items.map(function(it, idx) {
            var src = detectLinkSource(it.url);
            var text = it.label ? (it.label + ' (' + src + ')') : (prefixLabel ? (prefixLabel + (items.length > 1 ? ' #' + (idx + 1) : '') + ' · ' + src) : (src + (items.length > 1 ? ' #' + (idx + 1) : '')));
            return '<a href="' + esc(it.url) + '" target="_blank" rel="noopener noreferrer" class="' + (cls || 'badge badge-info') + ' mr-1 mb-1" title="' + esc(it.url) + '"><i class="' + (icon || 'fas fa-external-link-alt') + ' mr-1"></i>' + esc(text) + '</a>';
        }).join('');
    }

    function renderLinkRowHtml(prefix, label, url, labelPh, urlPh) {
        return '<div class="input-group input-group-sm mb-1 ji-link-row">'
            + '<input type="text" name="' + prefix + '_label[]" class="form-control" style="max-width:34%" value="' + esc(label || '') + '" placeholder="' + esc(labelPh || 'Label opsi (opsional)') + '">'
            + '<input type="text" name="' + prefix + '_url[]" class="form-control" value="' + esc(url || '') + '" placeholder="' + esc(urlPh || 'https://traveloka.com/... / tiket.com / gdrive / dll') + '">'
            + '<div class="input-group-append"><button type="button" class="btn btn-outline-danger btn-remove-link-row" title="Hapus link">&times;</button></div>'
            + '</div>';
    }

    function renderLinkListEditor(prefix, rawVal, titleLabel, labelPh, urlPh) {
        var items = parseLinksField(rawVal);
        if (!items.length) items = [{ label: '', url: '' }];
        var rowsHtml = items.map(function(it) {
            return renderLinkRowHtml(prefix, it.label, it.url, labelPh, urlPh);
        }).join('');
        return '<div class="ji-link-list-wrap" data-prefix="' + esc(prefix) + '" data-label-ph="' + esc(labelPh || 'Label (opsional)') + '" data-url-ph="' + esc(urlPh || 'https://...') + '">'
            + '<div class="d-flex justify-content-between align-items-center mb-1">'
            + '<label class="small mb-0">' + titleLabel + '</label>'
            + '<button type="button" class="btn btn-xs btn-outline-primary btn-add-link-row"><i class="fas fa-plus mr-1"></i>Tambah Link</button>'
            + '</div>'
            + '<div class="ji-link-rows">' + rowsHtml + '</div>'
            + '</div>';
    }

    function badge(text, color) {
        return '<span class="badge badge-' + (color || 'secondary') + '">' + esc(text) + '</span>';
    }

    function statusBadge(st) {
        var map = {
            draft:['DRAFT','secondary'], rencana:['RENCANA','warning'], terkunci:['TERKUNCI','primary'],
            selesai:['SELESAI','success'], batal:['BATAL','danger'],
            belum:['BELUM','secondary'], diajukan:['DIAJUKAN','warning'], disetujui_atasan:['DISETUJUI ATASAN','info'],
            diproses:['DIPROSES GA','info'], menunggu:['MENUNGGU ACC','warning'], verifikasi_acc:['MENUNGGU HEAD ACC','info'],
            disetujui:['DISETUJUI','success'], booked:['BOOKED','success'], ditolak:['DITOLAK / REVISI','danger'],
            tidak_perlu:['TIDAK PERLU','light'],
            minta_opsi:['MINTA OPSI (BU MULYA)','warning'],
            opsi_tersedia:['PILIH JADWAL (PIC)','info'],
            dipilih_pic:['AJUKAN KE PAK RANGGA (BU MULYA)','primary'],
            menunggu_rangga:['MENUNGGU PERSETUJUAN PAK RANGGA','warning'],
            disetujui_rangga:['DISETUJUI PAK RANGGA · SIAP PESAN','success'],
            tiket_terbit:['E-TIKET & VOUCHER TERBIT','success']
        };
        var item = map[st] || [String(st || '-').toUpperCase(), 'secondary'];
        return badge(item[0], item[1]);
    }

    function initSelect2() {
        if ($.fn.select2 && !$('#f_id_pelanggan').data('select2')) {
            $('#f_id_pelanggan').select2({
                dropdownParent: $('#modalFormJadwal'),
                placeholder: '-- Cari customer atau ketik manual --',
                allowClear: true,
                width: '100%'
            });
        }
        if ($.fn.select2 && !$('#bt_list_pelanggan').data('select2')) {
            $('#bt_list_pelanggan').select2({
                dropdownParent: $('#modalBuatTiket'),
                placeholder: '- Pilih Pelanggan -',
                allowClear: true,
                width: '100%'
            });
        }
        if ($.fn.select2 && !$('#bt_kategori').data('select2')) {
            $('#bt_kategori').select2({
                dropdownParent: $('#modalBuatTiket'),
                placeholder: '- Pilih Kategori -',
                allowClear: true,
                width: '100%'
            });
        }
    }

    function initCalendar() {
        var el = document.getElementById('jiCalendar');
        if (!el || typeof FullCalendar === 'undefined') return;
        calendar = new FullCalendar.Calendar(el, {
            initialView: 'dayGridMonth',
            locale: 'id',
            height: 'auto',
            dayMaxEvents: 3,
            fixedWeekCount: false,
            headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,dayGridWeek,listMonth' },
            events: function(info, successCb, failureCb) {
                var mid = new Date((info.start.getTime() + info.end.getTime()) / 2);
                apiGet(BASE + 'jadwal_instalasi/get_events', {
                    year: mid.getFullYear(),
                    start: info.startStr ? info.startStr.slice(0, 10) : '',
                    end: info.endStr ? info.endStr.slice(0, 10) : ''
                }, successCb, failureCb);
            },
            dateClick: function(info) {
                if (!ROLES.is_visilab_cro && !ROLES.is_teknisi) return;
                openFormModal({ tanggal_mulai: info.dateStr, tanggal_selesai: info.dateStr });
            },
            eventClick: function(info) {
                var props = info.event.extendedProps || {};
                if (props.source === 'instalasi' && props.record_id) {
                    openDetailModal(props.record_id);
                } else {
                    notify('info', 'Slot Kalender Visilab', 'Slot terpakai oleh: ' + info.event.title);
                }
            }
        });
        calendar.render();
    }

    function openFormModal(prefill) {
        prefill = prefill || {};
        $('#formJadwal')[0].reset();
        $('#f_id').val(prefill.id || '');
        $('#modalFormTitle').text(prefill.id ? 'Ubah Jadwal Instalasi (' + (prefill.kode_jadwal || '') + ')' : 'Input Jadwal Instalasi Unit');
        if (prefill.jenis_po) $('#f_jenis_po').val(prefill.jenis_po);
        if (prefill.no_po) $('#f_no_po').val(prefill.no_po);
        if (prefill.pihak_ketiga) $('#f_pihak_ketiga').val(prefill.pihak_ketiga);
        $('#f_id_pelanggan').val(prefill.id_pelanggan || '').trigger('change.select2');
        if (prefill.nama_customer) $('#f_nama_customer').val(prefill.nama_customer);
        if (prefill.alamat_customer) $('#f_alamat_customer').val(prefill.alamat_customer);
        if (prefill.kota) $('#f_kota').val(prefill.kota);
        if (prefill.provinsi) $('#f_provinsi').val(prefill.provinsi);
        if (prefill.unit_instalasi) $('#f_unit_instalasi').val(prefill.unit_instalasi);
        if (prefill.tanggal_mulai) $('#f_tanggal_mulai').val(prefill.tanggal_mulai);
        if (prefill.tanggal_selesai) $('#f_tanggal_selesai').val(prefill.tanggal_selesai);
        if (prefill.teknisi_id) $('#f_teknisi_id').val(prefill.teknisi_id);
        if (prefill.estimasi_biaya) $('#f_estimasi_biaya').val(prefill.estimasi_biaya);
        if (prefill.catatan) $('#f_catatan').val(prefill.catatan);

        $('#modalFormJadwal').modal('show');
        initSelect2();
        loadRecommendations();
    }

    function loadRecommendations(immediate) {
        clearTimeout(recTimer);
        var run = function() {
            var kota = $('#f_kota').val();
            var prov = $('#f_provinsi').val();
            var tgl1 = $('#f_tanggal_mulai').val();
            var tgl2 = $('#f_tanggal_selesai').val() || tgl1;
            var excludeId = $('#f_id').val();
            if (!kota && !prov && !tgl1) return;

            if (recXhr && recXhr.readyState !== 4) {
                recXhr.abort();
            }
            $('#recLiveHotelBox').hide().empty();
            $('#tblRekomendasi tbody').html('<tr><td colspan="6" class="text-center text-muted"><i class="fas fa-spinner fa-spin mr-1"></i>Menghitung rekomendasi...</td></tr>');
            recXhr = apiGet(BASE + 'jadwal_instalasi/recommend_teknisi', {
                kota: kota, provinsi: prov, tanggal_mulai: tgl1, tanggal_selesai: tgl2, exclude_id: excludeId
            }, function(res) {
            if (!res.status || !res.data || !res.data.length) {
                $('#tblRekomendasi tbody').html('<tr><td colspan="6" class="text-center text-muted">Belum ada data teknisi aktif.</td></tr>');
                return;
            }
            // Reset dropdown teknisi terlebih dahulu sebelum menerapkan status bentrok
            $('#f_teknisi_id option').each(function() {
                var o = $(this);
                if (!o.val()) return;
                o.prop('disabled', false).text(o.data('nama') || o.text().replace(/\s*\(BENTROK.*\)$/i, ''));
            });

            var html = '';
            var conflictMap = {};
            res.data.forEach(function(r) {
                var transportVal = Number(r.biaya_transport || 0);
                var hotelVal = Number(r.biaya_hotel || 0);
                var hotelMalam = Number(r.hotel_malam || 0);
                var sopTetap = Math.max(0, Number(r.estimasi_biaya || 0) - transportVal - hotelVal);
                var recBadge = r.is_recommended ? ' <span class="badge badge-success badge-rec">Paling Efisien</span>' : '';
                var st = r.tersedia
                    ? '<span class="badge badge-success">Tersedia</span>'
                    : '<span class="badge badge-danger">Bentrok</span><br><small class="text-danger">' + esc(r.conflict_info || 'Sudah ada jadwal di tanggal ini') + '</small>';
                var btn = r.tersedia
                    ? '<button type="button" class="btn btn-xs btn-primary btnPickTeknisi mr-1" data-id="' + r.teknisi_id + '" data-biaya="' + r.estimasi_biaya + '">Pilih</button>'
                      + (r.perlu_pesawat == 1 ? '<button type="button" class="btn btn-xs btn-outline-info btnCheckLiveRec" data-origin="' + esc(r.lokasi_terakhir) + '" data-id="' + r.teknisi_id + '" title="Cek harga pesawat live dari ' + esc(r.lokasi_terakhir) + '"><i class="fas fa-plane"></i> Live</button>' : '')
                    : '<button type="button" class="btn btn-xs btn-secondary" disabled title="Tidak dapat dipilih karena jadwal bentrok">Bentrok</button>';

                if (!r.tersedia) {
                    conflictMap[String(r.teknisi_id)] = r.conflict_info || 'Bentrok jadwal';
                    var opt = $('#f_teknisi_id option[value="' + r.teknisi_id + '"]');
                    if (opt.length) {
                        var baseNama = opt.data('nama') || r.nama;
                        opt.prop('disabled', true).text(baseNama + ' (BENTROK - sudah ada jadwal)');
                    }
                }

                var rowCls = !r.tersedia ? 'table-danger' : (r.is_recommended ? 'table-success' : '');
                html += '<tr class="' + rowCls + '" data-tersedia="' + (r.tersedia ? 1 : 0) + '" data-transport="' + transportVal + '" data-transport-label="' + esc('Transport: ' + fmtRp(transportVal) + ' · ' + (r.sumber_estimasi || 'Estimasi Jarak')) + '" data-hotel="' + hotelVal + '" data-hotel-malam="' + hotelMalam + '" data-hotel-label="' + (hotelMalam > 0 ? esc('Hotel ' + hotelMalam + ' mlm: ' + fmtRp(hotelVal)) : '') + '" data-sop-tetap="' + sopTetap + '" data-total="' + Number(r.estimasi_biaya || 0) + '" data-teknisi-id="' + r.teknisi_id + '" data-is-live="0">'
                    + '<td class="rec-name-cell"><strong>' + esc(r.nama) + '</strong>' + recBadge + '</td>'
                    + '<td>' + esc(r.lokasi_terakhir) + '<br><small class="text-muted">' + esc(r.lokasi_sumber) + '</small></td>'
                    + '<td>~' + r.jarak_km + ' km<br><small>' + esc(r.moda) + ' (~' + r.jam_tempuh + ' jam)</small></td>'
                    + '<td class="rec-cost-cell"><strong>' + fmtRp(r.estimasi_biaya) + '</strong><br><small class="text-muted">Transport: ' + fmtRp(transportVal) + (hotelMalam > 0 ? ' · Hotel ' + hotelMalam + ' mlm: ' + fmtRp(hotelVal) : '') + ' · ' + esc(r.sumber_estimasi || 'Estimasi Jarak') + '</small></td>'
                    + '<td>' + st + '</td>'
                    + '<td>' + btn + '</td>'
                    + '</tr>';
            });
            $('#tblRekomendasi tbody').html(html);

            // Jika teknisi yang sedang dipilih ternyata bentrok di tanggal ini, kosongkan pilihan otomatis
            var curTech = String($('#f_teknisi_id').val() || '');
            if (curTech && conflictMap[curTech]) {
                $('#f_teknisi_id').val('');
                $('#f_estimasi_biaya').val('');
                notify('warning', 'Jadwal Bentrok', 'Teknisi yang dipilih sudah memiliki jadwal di tanggal tersebut (' + conflictMap[curTech] + '). Silakan pilih teknisi lain yang tersedia atau ganti tanggal.');
            }
            });
        };
        if (immediate) { run(); } else { recTimer = setTimeout(run, 250); }
    }

    function recalcSopModal() {
        var perluPesawat = $('#sd_pesawat').is(':checked');
        var perluHotel = $('#sd_hotel').is(':checked');
        var perluBagasi = $('#sd_perlu_bagasi').is(':checked');
        $('#boxPesawat').toggle(perluPesawat);
        $('#boxHotel').toggle(perluHotel);
        $('#sd_bagasi').prop('disabled', !perluBagasi);
        if (!perluBagasi) {
            $('#sd_bagasi').val(0);
        } else if (!(parseFloat($('#sd_bagasi').val()) > 0)) {
            $('#sd_bagasi').val(500000);
        }

        var pNom = perluPesawat ? (parseFloat($('#sd_pesawat_nominal').val()) || 0) : 0;
        var hNom = perluHotel ? (parseFloat($('#sd_hotel_nominal').val()) || 0) : 0;
        var darat = parseFloat($('#sd_darat').val()) || 0;
        var bagasi = perluBagasi ? (parseFloat($('#sd_bagasi').val()) || 0) : 0;
        var saku = parseFloat($('#sd_saku').val()) || 0;
        var pulsa = parseFloat($('#sd_pulsa').val()) || 0;
        var tlok = parseFloat($('#sd_tlok').val()) || 0;
        var lain = parseFloat($('#sd_lain').val()) || 0;

        var total = pNom + hNom + darat + bagasi + saku + pulsa + tlok + lain;
        $('#sd_total_preview').text(fmtRp(total));
    }

    function openDetailModal(id, silent) {
        if (!silent) {
            $('#modalDetail').modal('show');
            $('#detailBody').html('<div class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i>Memuat detail...</div>');
        }
        apiGet(BASE + 'jadwal_instalasi/detail/' + id, {}, function(res) {
            if (!res.status) {
                $('#detailBody').html('<div class="alert alert-danger">' + esc(res.message) + '</div>');
                return;
            }
            var d = res.data;
            currentDetail = d;
            $('#d_title').text(d.kode_jadwal + ' — ' + d.nama_customer);

            // Stepper status visual
            var isPoMesin = String(d.jenis_po || '').toLowerCase() === 'po mesin';
            var verifier1Label = isPoMesin ? 'Head of Technician' : 'Admin Visilab';
            var canVerif1 = ROLES.is_admin || (isPoMesin ? ROLES.is_head_tech : ROLES.is_visilab_cro);

            var s1 = d.tanggal_mulai && d.teknisi_id ? 'done' : 'active';
            var s2 = d.is_locked == 1 ? 'done' : (s1 === 'done' ? 'active' : '');
            var sTiket = d.id_tiket ? 'done' : (d.is_locked == 1 ? 'active' : '');
            var tiketSdDone = (Number(d.tiket_status_surat_dinas) === 2 || Boolean(d.tiket_file_surat_dinas));
            var sdDone = (d.surat_dinas_status === 'selesai' || tiketSdDone);
            var s3 = sdDone ? 'done' : (d.surat_dinas_status === 'ditolak' ? 'rejected' : (d.is_locked == 1 ? 'active' : ''));
            var stage = d.akomodasi_stage || 'belum';
            var s4 = stage === 'tiket_terbit' ? 'done' : (stage === 'ditolak' ? 'rejected' : (d.is_locked == 1 ? 'active' : ''));
            var s5 = d.ceklis_filled_at ? 'done' : (d.is_locked == 1 ? 'active' : '');
            var s6 = d.status === 'selesai' ? 'done' : '';

            var canEdit = (d.status !== 'batal' && d.status !== 'selesai') && ((d.is_locked == 1) ? (ROLES.is_teknisi || ROLES.is_admin) : (ROLES.is_visilab_cro || ROLES.is_teknisi));
            var canCancel = (d.status !== 'batal' && d.status !== 'selesai') && (ROLES.is_admin || ROLES.is_teknisi || ROLES.is_head_tech || ROLES.is_head_accounting || (d.is_locked == 0 && ROLES.is_visilab_cro));
            var h = '<div class="ji-stepper">'
                + '<div class="step-pill ' + s1 + '">1. Rencana &amp; Form</div>'
                + '<div class="step-pill ' + s2 + '">2. Verif &amp; Lock</div>'
                + '<div class="step-pill ' + sTiket + '">3. Buat Tiket</div>'
                + '<div class="step-pill ' + s3 + '">4. Surat Dinas</div>'
                + '<div class="step-pill ' + s4 + '">5. Tiket &amp; Hotel</div>'
                + '<div class="step-pill ' + s5 + '">6. Ceklis Berangkat</div>'
                + '<div class="step-pill ' + s6 + '">7. Dokumentasi</div>'
                + '</div>';

            h += '<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">'
                + '<div>' + statusBadge(d.status)
                + (d.kode_tiket ? ' <a href="' + BASE + 'tiket" target="_blank" class="badge badge-info"><i class="fas fa-ticket-alt mr-1"></i>' + esc(d.kode_tiket) + '</a>' : '')
                + (d.is_locked == 1 ? ' <span class="badge badge-dark"><i class="fas fa-lock mr-1"></i>TERKUNCI (Hanya Teknisi dapat ubah)</span>' : '')
                + '</div><div>'
                + (canEdit ? '<button type="button" class="btn btn-xs btn-outline-primary mr-1" id="btnEditFromDetail"><i class="fas fa-edit mr-1"></i>Ubah Jadwal</button>' : '')
                + (canCancel ? '<button type="button" class="btn btn-xs btn-outline-danger btnCancelJadwal" data-id="' + d.id + '" data-kode="' + esc(d.kode_jadwal) + '"><i class="fas fa-ban mr-1"></i>Batalkan</button>' : '')
                + '</div></div>';

            h += '<table class="table table-sm table-bordered mb-3">'
                + '<tr><th width="22%">Jenis / No PO</th><td width="28%">' + esc(d.jenis_po) + ' / ' + esc(d.no_po || '-') + '</td>'
                + '<th width="22%">Tgl Estimasi &amp; Durasi</th><td>' + esc(d.tanggal_mulai || '-') + (d.tanggal_selesai && d.tanggal_selesai !== d.tanggal_mulai ? ' s/d ' + esc(d.tanggal_selesai) : '') + ' (' + (d.hari_dinas || 1) + ' hari)</td></tr>'
                + '<tr><th>Customer &amp; Alamat</th><td><strong>' + esc(d.nama_customer) + '</strong><br><small>' + esc(d.alamat_customer || '-') + ' (' + esc(d.kota || '-') + ', ' + esc(d.provinsi || '-') + ')</small></td>'
                + '<th>Teknisi &amp; Unit</th><td><strong>' + esc(d.teknisi_nama || 'Belum dipilih') + '</strong><br><small>Unit: ' + esc(d.unit_instalasi) + '</small>' + (d.pihak_ketiga ? '<br><small class="text-info"><strong>Pihak Ketiga:</strong> ' + esc(d.pihak_ketiga) + '</small>' : '') + '</td></tr>'
                + '</table>';

            // 1. Form Kelayakan Customer
            var waText = encodeURIComponent('Halo Bapak/Ibu ' + d.nama_customer + ', mohon kesediaannya mengisi form kelayakan instalasi unit ' + d.unit_instalasi + ' melalui tautan berikut: ' + FORM_URL);
            h += '<div class="ji-step-box"><h6><span>1. Form Kelayakan Customer</span>' + (d.form_customer_sent_at ? badge('TERKIRIM', 'success') : badge('BELUM DIKIRIM', 'warning')) + '</h6>'
                + '<div class="d-flex flex-wrap align-items-center mb-2">'
                + '<button type="button" class="btn btn-xs btn-outline-info mr-2 mb-1" id="btnCopyForm"><i class="fas fa-copy mr-1"></i>Salin Link Google Form</button>'
                + '<a href="' + FORM_URL + '" target="_blank" class="btn btn-xs btn-outline-secondary mr-2 mb-1">Buka Form</a>'
                + '<a href="https://wa.me/?text=' + waText + '" target="_blank" class="btn btn-xs btn-success mr-2 mb-1"><i class="fab fa-whatsapp mr-1"></i>Kirim via WA</a>'
                + '<small class="text-muted">' + (d.form_customer_sent_at ? 'Tercatat: ' + esc(d.form_customer_sent_at) : '') + '</small>'
                + '</div>'
                + '<form id="formCatCustomer" class="form-row">'
                + '<div class="col-md-9"><input type="text" name="form_customer_catatan" class="form-control form-control-sm" value="' + esc(d.form_customer_catatan || '') + '" placeholder="Catatan hasil pengecekan form customer (kesiapan ruangan/listrik/dll)"></div>'
                + '<div class="col-md-3"><button type="submit" class="btn btn-xs btn-outline-primary btn-block">Simpan Catatan Form</button></div>'
                + '</form></div>';

            // 2. Verifikasi Kelayakan (PO Mesin: Head of Technician; Ukes & Upar: Admin Visilab / Sukma)
            h += '<div class="ji-step-box"><h6><span>2. Verifikasi Kelayakan (' + verifier1Label + ')</span>' + (d.is_locked == 1 ? badge('TERKUNCI', 'primary') : badge('MENUNGGU VERIFIKASI', 'warning')) + '</h6><div class="row">'
                + '<div class="col-md-12 mb-1">' + verifier1Label + ': ' + (d.verif_visilab_at ? '<span class="text-success font-weight-bold">Layak</span> (' + esc(d.verif_visilab_nama || '') + ')' : '<span class="text-warning">Belum</span>')
                + (!d.verif_visilab_at && canVerif1 ? ' <button type="button" class="btn btn-xs btn-success ml-2 btnVerify" data-side="visilab">Verifikasi ' + verifier1Label + '</button>' : '')
                + '</div></div></div>';

            // 3, 4, 5, 6, 7: Aktif setelah verifikasi terkunci
            if (d.is_locked == 1) {
                var hariDef = parseInt(d.hari_dinas, 10) || 1;
                var malamDef = parseInt(d.hotel_malam, 10) || Math.max(hariDef - 1, 1);

                // 3. BUAT JOB TIKET (Persis form Tambah Ticketing, auto-prefill dari jadwal)
                h += '<div class="ji-step-box ' + (d.id_tiket ? 'border-success' : 'border-primary') + '">'
                    + '<h6><span>3. Pembuatan Job Tiket (Ticketing)</span>'
                    + (d.id_tiket ? badge('TIKET TERBIT', 'success') : badge('BELUM DIBUAT', 'warning')) + '</h6>';
                if (d.id_tiket) {
                    h += '<p class="small mb-0 text-success"><i class="fas fa-ticket-alt mr-1"></i>Job Tiket sudah dibuat &amp; tertaut: '
                        + '<a href="' + BASE + 'tiket" target="_blank" class="font-weight-bold">' + esc(d.kode_tiket || ('Tiket #' + d.id_tiket)) + '</a></p>';
                } else {
                    h += '<div class="d-flex justify-content-between align-items-center flex-wrap">'
                        + '<small class="text-muted mb-1">Buat Job Tiket persis seperti menu Tambah Ticketing (data customer, unit, tanggal &amp; status Ukes/Upar otomatis terisi).</small>'
                        + '<button type="button" class="btn btn-sm btn-success" id="btnOpenBuatTiket"><i class="fas fa-plus-circle mr-1"></i>Buat Job Tiket</button>'
                        + '</div>';
                }
                h += '</div>';

                // 4. TARIK SURAT DINAS (dari modul Surat Dinas Office / Job Tiket — tidak mengajukan double)
                var sdFileUrl = d.surat_dinas_file || d.sd_ref_lampiran || d.tiket_file_surat_dinas || '';
                var sdLinked = Boolean(d.surat_dinas_id) || sdDone;
                h += '<div class="ji-step-box ' + (sdLinked ? 'border-success' : '') + '">'
                    + '<h6><span>4. Surat Dinas (Tarik dari Modul Surat Dinas / Job Tiket)</span>'
                    + '<span>' + (tiketSdDone ? badge('TERTARIK DARI JOB TIKET', 'success') : (sdLinked ? badge('SURAT DINAS TERTAUT', 'success') : badge('BELUM DITARIK', 'secondary')))
                    + ' <a href="' + BASE + 'surat/show/list/sd" target="_blank" class="btn btn-xs btn-outline-secondary ml-1">Buka Menu Surat Dinas</a></span></h6>';

                if (sdLinked) {
                    h += '<p class="small mb-2 text-success"><strong><i class="fas fa-link mr-1"></i>Surat Dinas sudah ditautkan:</strong> '
                        + '<strong>' + esc(d.sd_ref_kode || d.surat_dinas_nomor || '-') + '</strong>'
                        + (d.sd_ref_karyawan ? ' · ' + esc(d.sd_ref_karyawan) : '')
                        + (d.sd_ref_lokasi ? ' · ' + esc(d.sd_ref_lokasi) : '')
                        + (d.sd_ref_tgl_mulai ? ' (' + esc(d.sd_ref_tgl_mulai) + (d.sd_ref_tgl_akhir ? ' s/d ' + esc(d.sd_ref_tgl_akhir) : '') + ')' : '')
                        + (sdFileUrl ? ' · <a href="' + esc(sdFileUrl) + '" target="_blank" class="btn btn-xs btn-outline-success">Buka Lampiran</a>' : '')
                        + '</p>';
                }

                // Form Tarik / Ganti Surat Dinas dari tabel surat_pd_dinas Office
                var sdOpts = '<option value="">-- Pilih &amp; Tarik Surat Dinas dari Office --</option>';
                (SURAT_DINAS_LIST || []).forEach(function(sd) {
                    var sel = (Number(d.surat_dinas_id) === Number(sd.id)) ? ' selected' : '';
                    sdOpts += '<option value="' + sd.id + '"' + sel + '>' + esc(sd.kode + ' — ' + sd.pengaju + ' — ' + sd.lokasi + (sd.tgl ? ' (' + sd.tgl + ')' : '')) + '</option>';
                });
                h += '<form id="formTarikSuratDinas" class="form-row align-items-end">'
                    + '<div class="col-md-9"><select name="surat_dinas_id" class="form-control form-control-sm" required>' + sdOpts + '</select></div>'
                    + '<div class="col-md-3"><button type="submit" class="btn btn-sm btn-outline-primary btn-block"><i class="fas fa-download mr-1"></i>' + (sdLinked ? 'Ganti Surat Dinas' : 'Tarik Surat Dinas') + '</button></div>'
                    + '</form></div>';

                // 5. PEMESANAN AKOMODASI (HOTEL) & TRANSPORTASI (PESAWAT / TRAVEL / BUS) — NON-LUMPSUM
                var picRoleLabel = isPoMesin ? 'Head of Technician' : 'Admin Visilab';
                var isPic = ROLES.is_admin || (isPoMesin ? ROLES.is_head_tech : ROLES.is_visilab_cro);
                var qKota = encodeURIComponent(d.kota || d.provinsi || 'Indonesia');
                var flightUrl = 'https://www.google.com/travel/flights?q=' + encodeURIComponent('Flights to ' + (d.kota || d.provinsi || '') + (d.tanggal_mulai ? ' on ' + d.tanggal_mulai : ''));
                var hotelUrl = 'https://www.google.com/travel/hotels/' + qKota + '?q=hotel+' + qKota;

                var stageOrder = ['minta_opsi', 'opsi_tersedia', 'dipilih_pic', 'menunggu_rangga', 'disetujui_rangga', 'tiket_terbit'];
                var curIdx = stageOrder.indexOf(stage);
                var stepBadge = function(idx, label) {
                    var cls = (stage === 'ditolak' && idx === 4) ? 'badge-danger' : (curIdx > idx ? 'badge-success' : (curIdx === idx ? 'badge-primary' : 'badge-light text-muted'));
                    return '<span class="badge ' + cls + ' mr-1 mb-1">' + label + '</span>';
                };

                var akomHistory = [];
                if (d.akomodasi_history) {
                    try {
                        var parsedHist = JSON.parse(d.akomodasi_history);
                        if (Array.isArray(parsedHist)) akomHistory = parsedHist;
                    } catch (e) {}
                }

                h += '<div class="ji-step-box border-info">'
                    + '<h6><span>5. Pemesanan Tiket Transportasi &amp; Hotel (' + picRoleLabel + ' &#8644; Bu Mulya &#8644; Pak Rangga)' + (akomHistory.length ? ' <span class="badge badge-info ml-1">Tahap #' + (akomHistory.length + 1) + '</span>' : '') + '</span>' + statusBadge(stage) + '</h6>'
                    + '<div class="alert alert-light border py-1 px-2 small mb-2">'
                    + '<i class="fas fa-info-circle text-info mr-1"></i><strong>PIC Tiket &amp; Hotel:</strong> <strong>' + picRoleLabel + '</strong> (' + (isPoMesin ? 'PO Mesin / Instalasi' : esc(d.jenis_po || 'Ukes & Upar')) + '). Alur ini khusus <strong>Transportasi</strong> &amp; <strong>Hotel</strong>; untuk <strong>Lumpsum</strong> tetap di menu <a href="' + BASE + 'surat" target="_blank" class="font-weight-bold">Pembiayaan Dinas</a>.'
                    + '</div>'
                    + '<div class="mb-2">'
                    + stepBadge(0, '5.1 ' + picRoleLabel + ' Minta Opsi')
                    + stepBadge(1, '5.2 Bu Mulya Kirim Opsi & Link')
                    + stepBadge(2, '5.3 ' + picRoleLabel + ' Pilih Jadwal')
                    + stepBadge(3, '5.4 Ajukan ke Pak Rangga')
                    + stepBadge(4, '5.5 Persetujuan Pak Rangga')
                    + stepBadge(5, '5.6 Bu Mulya Kirim E-Tiket/Voucher')
                    + '</div>';

                if (akomHistory.length) {
                    h += '<div class="border rounded bg-light p-2 mb-2 small">'
                        + '<strong class="text-secondary d-block mb-1"><i class="fas fa-history mr-1"></i>Riwayat Pemesanan Sebelumnya (' + akomHistory.length + ' tahap selesai):</strong>'
                        + '<ul class="mb-0 pl-3">';
                    akomHistory.forEach(function(rh) {
                        var tLinks = renderLinkBadges(rh.pesawat_tiket_gdrive, 'E-Tiket' + (rh.pesawat_kode_booking ? ' (' + rh.pesawat_kode_booking + ')' : ''), 'badge badge-success', 'fas fa-plane');
                        var hLinks = renderLinkBadges(rh.hotel_voucher_gdrive, 'Hotel' + (rh.hotel_kode_booking ? ' (' + rh.hotel_kode_booking + ')' : ''), 'badge badge-success', 'fas fa-hotel');
                        h += '<li class="mb-1"><strong>Tahap #' + (rh.round || 1) + '</strong> (' + esc(rh.tiket_terbit_at || rh.archived_at || '-') + '): '
                            + (rh.perlu_pesawat == 1 ? esc(rh.moda_transport || 'Pesawat') + ' ' + fmtRp(Number(rh.pesawat_nominal || 0) + Number(rh.biaya_darat || 0)) : '')
                            + (rh.perlu_pesawat == 1 && rh.perlu_hotel == 1 ? ' + ' : '')
                            + (rh.perlu_hotel == 1 ? 'Hotel ' + esc(rh.hotel_nama || '') + ' (' + (rh.hotel_malam || 1) + ' mlm, ' + esc(rh.hotel_checkin || '-') + ' s/d ' + esc(rh.hotel_checkout || '-') + ') ' + fmtRp(rh.hotel_nominal) : '')
                            + ' = <strong>' + fmtRp(rh.pengajuan_acc_nominal) + '</strong>'
                            + (tLinks || hLinks ? '<div class="mt-1">' + tLinks + hLinks + '</div>' : '')
                            + '</li>';
                    });
                    h += '</ul></div>';
                }

                // Ringkasan progres yang sudah tercatat
                if (stage !== 'belum') {
                    h += '<div class="border rounded bg-white p-2 mb-2 small"><ul class="mb-0 pl-3">'
                        + '<li><strong>Permintaan PIC (' + esc(d.pic_request_nama || '-') + '):</strong> Moda ' + esc(d.moda_transport || '-')
                        + (d.perlu_hotel == 1 ? ' + Hotel (' + (d.hotel_malam || 1) + ' mlm, ' + esc(d.hotel_checkin || '-') + ' s/d ' + esc(d.hotel_checkout || '-') + ')' : '')
                        + (d.pic_request_catatan ? ' — <em>' + esc(d.pic_request_catatan) + '</em>' : '') + '</li>';
                    if (d.opsi_acc_at) {
                        var opsiLinksHtml = renderLinkBadges(d.opsi_acc_gdrive, '', 'badge badge-info', 'fas fa-external-link-alt');
                        h += '<li><strong>Opsi dari Bu Mulya (' + esc(d.opsi_acc_nama || '-') + '):</strong> ' + esc(d.opsi_acc_text || '-')
                            + (opsiLinksHtml ? '<div class="mt-1">' + opsiLinksHtml + '</div>' : '') + '</li>';
                    }
                    if (d.pilihan_pic_at) {
                        h += '<li><strong>Pilihan Jadwal PIC (' + esc(d.pilihan_pic_nama || '-') + '):</strong> <strong class="text-primary">' + esc(d.pilihan_pic_text || '-') + '</strong></li>';
                    }
                    if (Number(d.pengajuan_acc_nominal || 0) > 0) {
                        var pengLinksHtml = renderLinkBadges(d.pengajuan_acc_gdrive, 'Lampiran', 'badge badge-light border', 'fas fa-link');
                        h += '<li><strong>Pengajuan ke Pak Rangga:</strong> Transport ' + fmtRp(Number(d.pesawat_nominal || 0) + Number(d.biaya_darat || 0))
                            + (d.perlu_hotel == 1 ? ' + Hotel (' + esc(d.hotel_nama || '-') + ') ' + fmtRp(d.hotel_nominal) : '')
                            + ' = <strong>' + fmtRp(d.pengajuan_acc_nominal) + '</strong>'
                            + (pengLinksHtml ? ' ' + pengLinksHtml : '') + '</li>';
                    }
                    if (d.biaya_approved_at) {
                        h += '<li><strong>Keputusan Pak Rangga (' + esc(d.biaya_approved_nama || '-') + '):</strong> ' + statusBadge(d.akomodasi_status)
                            + (d.biaya_approval_catatan ? ' — <em>' + esc(d.biaya_approval_catatan) + '</em>' : '') + '</li>';
                    }
                    if (d.tiket_terbit_at) {
                        var tiketBadges = renderLinkBadges(d.pesawat_tiket_gdrive, 'E-Tiket' + (d.pesawat_kode_booking ? ' (' + d.pesawat_kode_booking + ')' : ''), 'btn btn-xs btn-success', 'fas fa-plane');
                        var hotelBadges = renderLinkBadges(d.hotel_voucher_gdrive, 'Voucher Hotel' + (d.hotel_kode_booking ? ' (' + d.hotel_kode_booking + ')' : ''), 'btn btn-xs btn-success', 'fas fa-hotel');
                        h += '<li class="text-success"><strong>E-Tiket &amp; Voucher Terbit (' + esc(d.tiket_terbit_at) + '):</strong> '
                            + (tiketBadges || hotelBadges ? '<div class="mt-1">' + tiketBadges + hotelBadges + '</div>' : (d.pesawat_kode_booking || d.hotel_kode_booking ? 'Kode Booking: ' + esc([d.pesawat_kode_booking, d.hotel_kode_booking].filter(Boolean).join(' / ')) : '-'))
                            + '</li>';
                    }
                    h += '</ul></div>';
                }

                // Form Aksi sesuai tahap aktif
                if (stage === 'belum') {
                    if (isPic) {
                        h += '<form id="formMintaOpsi" class="border rounded bg-white p-2">'
                            + '<small class="font-weight-bold text-primary d-block mb-2">4.1 ' + picRoleLabel + ' Minta Carikan Opsi Tiket &amp; Hotel ke Bu Mulya</small>'
                            + '<div class="form-row">'
                            + '<div class="form-group col-md-3 mb-2"><label class="small">Moda Transportasi</label><select name="moda_transport" id="mo_moda" class="form-control form-control-sm">'
                            + '<option value="Pesawat">Pesawat</option><option value="Travel / Bus">Travel / Bus</option><option value="Kapal">Kapal</option><option value="Kereta">Kereta</option><option value="Tidak Perlu">Tidak Perlu</option></select></div>'
                            + '<div class="form-group col-md-2 mb-2 pt-4"><div class="form-check"><input type="checkbox" class="form-check-input" id="mo_pesawat" name="perlu_pesawat" value="1" checked><label class="form-check-label small font-weight-bold" for="mo_pesawat">Pesan Tiket</label></div></div>'
                            + '<div class="form-group col-md-2 mb-2 pt-4"><div class="form-check"><input type="checkbox" class="form-check-input" id="mo_hotel" name="perlu_hotel" value="1"' + (malamDef > 0 ? ' checked' : '') + '><label class="form-check-label small font-weight-bold" for="mo_hotel">Pesan Hotel</label></div></div>'
                            + '<div class="form-group col-md-2 mb-2"><label class="small">Check-in</label><input type="date" name="hotel_checkin" class="form-control form-control-sm" value="' + esc(d.tanggal_mulai || '') + '"></div>'
                            + '<div class="form-group col-md-2 mb-2"><label class="small">Check-out</label><input type="date" name="hotel_checkout" class="form-control form-control-sm" value="' + esc(d.tanggal_selesai || '') + '"></div>'
                            + '<div class="form-group col-md-1 mb-2"><label class="small">Mlm</label><input type="number" min="1" name="hotel_malam" class="form-control form-control-sm" value="' + malamDef + '"></div>'
                            + '</div><div class="form-row align-items-end">'
                            + '<div class="col-md-8"><input type="text" name="pic_request_catatan" class="form-control form-control-sm" placeholder="Catatan untuk Bu Mulya (preferensi jam berangkat, dekat lokasi customer, dll)"></div>'
                            + '<div class="col-md-4"><button type="submit" class="btn btn-sm btn-primary btn-block"><i class="fas fa-paper-plane mr-1"></i>Minta Opsi ke Bu Mulya</button></div>'
                            + '</div></form>';
                    } else {
                        h += '<div class="alert alert-light border py-2 px-3 small text-muted mb-0"><i class="fas fa-user-shield mr-1"></i>Permintaan opsi tiket &amp; hotel dilakukan oleh <strong>' + picRoleLabel + '</strong>.</div>';
                    }
                } else if (stage === 'minta_opsi' && ROLES.is_accounting) {
                    h += '<form id="formInputOpsiAcc" class="border rounded bg-white p-2">'
                        + '<div class="d-flex justify-content-between align-items-center mb-2 flex-wrap">'
                        + '<small class="font-weight-bold text-primary">4.2 Bu Mulya Input Opsi Jadwal &amp; Link Opsi (Traveloka / Tiket.com / Trip / Agoda / GDrive / dll)</small>'
                        + '<div><button type="button" class="btn btn-xs btn-outline-primary mr-1" id="btnFetchFlights"><i class="fas fa-plane mr-1"></i>Cek Pesawat Live</button>'
                        + '<button type="button" class="btn btn-xs btn-outline-info mr-1" id="btnFetchHotels"><i class="fas fa-hotel mr-1"></i>Cek Hotel Live</button>'
                        + '<a href="' + flightUrl + '" target="_blank" class="btn btn-xs btn-outline-secondary mr-1">Google Flights</a>'
                        + '<a href="' + hotelUrl + '" target="_blank" class="btn btn-xs btn-outline-secondary">Google Hotels</a></div></div>'
                        + '<div id="liveFlightsResult" class="mb-2"></div><div id="liveHotelsResult" class="mb-2"></div>'
                        + '<div class="form-group mb-2"><label class="small">Daftar Opsi Jadwal Tiket &amp; Hotel (misal: Opsi 1 Lion 07.00, Opsi 2 Citilink 10.30, Hotel X)</label>'
                        + '<textarea name="opsi_acc_text" id="acc_opsi_text" rows="2" class="form-control form-control-sm" placeholder="Tulis beberapa pilihan jam/maskapai/travel & hotel...">' + esc(d.opsi_acc_text || '') + '</textarea></div>'
                        + '<div class="form-group mb-2">'
                        + renderLinkListEditor('opsi_links', d.opsi_acc_gdrive, 'Daftar Link Opsi <span class="text-muted">(bisa tambah banyak link — Traveloka, Tiket.com, Trip, Agoda, Google Drive, dll)</span>', 'Label (mis: Lion 07.00 / Hotel X)', 'https://traveloka.com/... atau link lain')
                        + '</div>'
                        + '<div class="text-right"><button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-share mr-1"></i>Kirim Opsi ke PIC</button></div>'
                        + '</form>';
                } else if (stage === 'opsi_tersedia') {
                    if (isPic) {
                        h += '<form id="formPilihOpsiPic" class="border rounded bg-white p-2">'
                            + '<small class="font-weight-bold text-primary d-block mb-2">4.3 ' + picRoleLabel + ' Memilih Jadwal Tiket &amp; Hotel dari Opsi Bu Mulya</small>'
                            + '<div class="form-row align-items-end">'
                            + '<div class="col-md-8"><input type="text" name="pilihan_pic_text" class="form-control form-control-sm" value="' + esc(d.pilihan_pic_text || '') + '" placeholder="Contoh: Pilih Lion Air tgl 24 jam 07.00 + Hotel Swiss-Belhotel" required></div>'
                            + '<div class="col-md-4"><button type="submit" class="btn btn-sm btn-success btn-block"><i class="fas fa-check mr-1"></i>Konfirmasi Pilihan</button></div>'
                            + '</div></form>';
                    } else {
                        h += '<div class="alert alert-info py-2 px-3 small mb-0"><i class="fas fa-hourglass-half mr-1"></i>Menunggu <strong>' + picRoleLabel + '</strong> memilih opsi jadwal tiket &amp; hotel.</div>';
                    }
                } else if ((stage === 'dipilih_pic' || stage === 'ditolak') && ROLES.is_accounting) {
                    h += '<form id="formAjukanRangga" class="border border-warning rounded bg-white p-2">'
                        + '<small class="font-weight-bold text-primary d-block mb-2">4.4 Bu Mulya Input Nominal &amp; Ajukan Persetujuan Pemesanan ke Pak Rangga (Head of Accounting)</small>'
                        + '<div class="form-row">'
                        + '<div class="form-group col-md-3 mb-2"><label class="small">Nominal Tiket Pesawat/Travel (Rp)</label><input type="number" min="0" name="pesawat_nominal" class="form-control form-control-sm" value="' + Number(d.pesawat_nominal || 0) + '"></div>'
                        + '<div class="form-group col-md-3 mb-2"><label class="small">Transport Darat/Lain (Rp)</label><input type="number" min="0" name="biaya_darat" class="form-control form-control-sm" value="' + Number(d.biaya_darat || 0) + '"></div>'
                        + '<div class="form-group col-md-3 mb-2"><label class="small">Nama Hotel</label><input type="text" name="hotel_nama" class="form-control form-control-sm" value="' + esc(d.hotel_nama || '') + '" placeholder="Nama hotel"></div>'
                        + '<div class="form-group col-md-3 mb-2"><label class="small">Nominal Hotel (Rp)</label><input type="number" min="0" name="hotel_nominal" class="form-control form-control-sm" value="' + Number(d.hotel_nominal || 0) + '"></div>'
                        + '</div>'
                        + '<div class="form-group mb-2">'
                        + renderLinkListEditor('pengajuan_links', d.pengajuan_acc_gdrive, 'Link Lampiran untuk Pak Rangga <span class="text-muted">(opsional, bisa lebih dari 1 link — Traveloka, Tiket.com, GDrive, dll)</span>', 'Label (mis: Harga Tiket / Hotel)', 'https://... (GDrive / Traveloka / Tiket.com / dll)')
                        + '</div>'
                        + '<div class="form-row align-items-end">'
                        + '<div class="col-md-8"><input type="text" name="akomodasi_catatan" class="form-control form-control-sm" value="' + esc(d.akomodasi_catatan || '') + '" placeholder="Catatan pengajuan untuk Pak Rangga (opsional)"></div>'
                        + '<div class="col-md-4"><button type="submit" class="btn btn-sm btn-warning btn-block font-weight-bold"><i class="fas fa-paper-plane mr-1"></i>Ajukan ke Pak Rangga</button></div>'
                        + '</div></form>';
                } else if (stage === 'menunggu_rangga') {
                    if (ROLES.is_head_accounting) {
                        h += '<div id="formApproveBiaya" class="border border-warning rounded bg-light p-2">'
                            + '<small class="font-weight-bold text-dark d-block mb-2"><i class="fas fa-user-check text-warning mr-1"></i>4.5 Persetujuan Pemesanan Tiket &amp; Hotel — Head of Accounting &amp; Tax (Pak Rangga)</small>'
                            + '<div class="form-row align-items-end">'
                            + '<div class="form-group col-md-3 mb-2"><label class="small">Total Disetujui (Rp)</label><input type="number" min="0" name="pengajuan_acc_nominal" class="form-control form-control-sm" value="' + Number(d.pengajuan_acc_nominal || d.estimasi_biaya || 0) + '"></div>'
                            + '<div class="form-group col-md-5 mb-2"><label class="small">Catatan Persetujuan / Alasan Revisi</label><input type="text" name="catatan" class="form-control form-control-sm" placeholder="Opsional jika setuju, wajib jika tolak/revisi"></div>'
                            + '<div class="form-group col-md-4 mb-2 d-flex">'
                            + '<button type="button" class="btn btn-sm btn-success flex-fill mr-1 btnDecideBiaya" data-decision="approve"><i class="fas fa-check mr-1"></i>Setujui Pemesanan</button>'
                            + '<button type="button" class="btn btn-sm btn-danger btnDecideBiaya" data-decision="reject"><i class="fas fa-times mr-1"></i>Tolak</button>'
                            + '</div></div></div>';
                    } else {
                        h += '<div class="alert alert-warning py-2 px-3 small mb-0"><i class="fas fa-hourglass-half mr-1"></i>Menunggu persetujuan pemesanan dari <strong>Pak Rangga (Head of Accounting &amp; Tax)</strong>.</div>';
                    }
                } else if (stage === 'disetujui_rangga' && ROLES.is_accounting) {
                    h += '<form id="formTerbitkanTiket" class="border border-primary rounded bg-white p-2">'
                        + '<small class="font-weight-bold text-primary d-block mb-2">4.6 Bu Mulya Pesan Tiket/Hotel &amp; Lampirkan Link E-Tiket + Voucher Hotel (Bisa Multi-Link dari Sumber Mana Saja)</small>'
                        + '<div class="form-group mb-2">'
                        + renderLinkListEditor('pesawat_links', d.pesawat_tiket_gdrive, 'Link E-Tiket Pesawat/Travel <span class="text-muted">(bisa lebih dari 1 link, mis. berangkat &amp; pulang)</span>', 'Label (mis: Berangkat / Pulang)', 'https://... (GDrive / Traveloka / Tiket.com / dll)')
                        + '</div>'
                        + '<div class="form-row">'
                        + '<div class="form-group col-md-6 mb-2"><label class="small">Kode Booking Tiket</label><input type="text" name="pesawat_kode_booking" class="form-control form-control-sm" value="' + esc(d.pesawat_kode_booking || '') + '" placeholder="Kode booking / PNR"></div>'
                        + '<div class="form-group col-md-6 mb-2"><label class="small">Nominal Tiket Real (Rp)</label><input type="number" min="0" name="pesawat_nominal" class="form-control form-control-sm" value="' + Number(d.pesawat_nominal || 0) + '"></div>'
                        + '</div>'
                        + '<div class="form-group mb-2">'
                        + renderLinkListEditor('hotel_links', d.hotel_voucher_gdrive, 'Link Voucher Hotel <span class="text-muted">(bisa lebih dari 1 link)</span>', 'Label (mis: Voucher Hotel)', 'https://... (GDrive / Traveloka / Agoda / dll)')
                        + '</div>'
                        + '<div class="form-row">'
                        + '<div class="form-group col-md-5 mb-2"><label class="small">Nama Hotel</label><input type="text" name="hotel_nama" class="form-control form-control-sm" value="' + esc(d.hotel_nama || '') + '" placeholder="Nama hotel"></div>'
                        + '<div class="form-group col-md-3 mb-2"><label class="small">Kode Voucher</label><input type="text" name="hotel_kode_booking" class="form-control form-control-sm" value="' + esc(d.hotel_kode_booking || '') + '" placeholder="Kode"></div>'
                        + '<div class="form-group col-md-4 mb-2"><label class="small">Nominal Hotel Real (Rp)</label><input type="number" min="0" name="hotel_nominal" class="form-control form-control-sm" value="' + Number(d.hotel_nominal || 0) + '"></div>'
                        + '</div><button type="submit" class="btn btn-sm btn-success"><i class="fas fa-ticket-alt mr-1"></i>Kirim E-Tiket &amp; Voucher ke PIC, Teknisi &amp; Grup Teknisi</button></form>';
                } else if (stage === 'tiket_terbit' && isPic && d.status !== 'batal') {
                    var nextCheckin = d.hotel_checkout || d.tanggal_selesai || '';
                    var defaultTglTiket = d.tanggal_selesai || d.hotel_checkout || '';
                    h += '<div class="mt-2">'
                        + '<button type="button" class="btn btn-xs btn-outline-primary mr-1 mb-1" id="btnToggleHotelTambahan"><i class="fas fa-hotel mr-1"></i>+ Ajukan Hotel Tambahan / Perpanjangan</button>'
                        + '<button type="button" class="btn btn-xs btn-outline-success mb-1" id="btnToggleTiketTambahan"><i class="fas fa-ticket-alt mr-1"></i>+ Pembelian Tiket Bus/Pesawat/Travel/Kapal</button>'
                        + '<form id="formHotelTambahan" class="border border-info rounded bg-white p-2 mt-2" style="display:none;">'
                        + '<small class="font-weight-bold text-primary d-block mb-2"><i class="fas fa-plus-circle mr-1"></i>Ajukan Hotel Tambahan di PO/Jadwal yang Sama (Pemesanan sebelumnya otomatis disimpan di riwayat)</small>'
                        + '<div class="form-row">'
                        + '<div class="form-group col-md-3 mb-2"><label class="small">Check-in *</label><input type="date" name="hotel_checkin" class="form-control form-control-sm" value="' + esc(nextCheckin) + '" required></div>'
                        + '<div class="form-group col-md-3 mb-2"><label class="small">Check-out *</label><input type="date" name="hotel_checkout" class="form-control form-control-sm" required></div>'
                        + '<div class="form-group col-md-2 mb-2"><label class="small">Malam *</label><input type="number" min="1" name="hotel_malam" class="form-control form-control-sm" value="1" required></div>'
                        + '<div class="form-group col-md-4 mb-2"><label class="small">Catatan / Alasan Perpanjangan</label><input type="text" name="pic_request_catatan" class="form-control form-control-sm" placeholder="Contoh: Instalasi lanjut 1 hari"></div>'
                        + '</div>'
                        + '<button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-paper-plane mr-1"></i>Kirim Permintaan Hotel Tambahan ke Bu Mulya</button>'
                        + '</form>'
                        + '<form id="formTiketTambahan" class="border border-success rounded bg-white p-2 mt-2" style="display:none;">'
                        + '<small class="font-weight-bold text-success d-block mb-2"><i class="fas fa-plus-circle mr-1"></i>Ajukan Pembelian Tiket Tambahan / Balik di PO/Jadwal yang Sama (Pemesanan sebelumnya otomatis disimpan di riwayat)</small>'
                        + '<div class="form-row">'
                        + '<div class="form-group col-md-3 mb-2"><label class="small">Moda Transportasi *</label><select name="moda_transport" class="form-control form-control-sm" required>'
                        + '<option value="Pesawat">Pesawat</option><option value="Bus">Bus</option><option value="Travel">Travel</option><option value="Kapal">Kapal</option><option value="Kereta">Kereta</option>'
                        + '</select></div>'
                        + '<div class="form-group col-md-3 mb-2"><label class="small">Tanggal Keberangkatan / Balik *</label><input type="date" name="tanggal_tiket" class="form-control form-control-sm" value="' + esc(defaultTglTiket) + '" required></div>'
                        + '<div class="form-group col-md-6 mb-2"><label class="small">Catatan / Rute / Preferensi Jam</label><input type="text" name="pic_request_catatan" class="form-control form-control-sm" placeholder="Contoh: Tiket balik Tasikmalaya - Jakarta jam 15.00"></div>'
                        + '</div>'
                        + '<button type="submit" class="btn btn-sm btn-success"><i class="fas fa-paper-plane mr-1"></i>Kirim Permintaan Tiket ke Bu Mulya</button>'
                        + '</form></div>';
                }
                h += '</div>';

                // 6. Notifikasi Tugas & Form Ceklis Kesiapan Pra-Keberangkatan Teknisi
                var canSendTaskNotif = ROLES.is_admin || ROLES.is_visilab_cro || ROLES.is_ga || ROLES.is_head_tech;
                var canFillCeklis = ROLES.is_admin || (ROLES.is_teknisi && Number(ROLES.uid) === Number(d.teknisi_id));
                h += '<div class="ji-step-box ' + (d.ceklis_filled_at ? 'border-success' : 'border-warning') + '">'
                    + '<h6><span>6. Notifikasi Tugas &amp; Ceklis Kesiapan Pra-Keberangkatan Teknisi</span>'
                    + '<span>' + (d.ceklis_filled_at ? badge('SIAP BERANGKAT', 'success') : badge('BELUM CEKLIS', 'warning'))
                    + (canSendTaskNotif && d.status !== 'selesai' && d.status !== 'batal' ? ' <button type="button" class="btn btn-xs btn-outline-primary ml-1" id="btnKirimNotifTugas"><i class="fas fa-bell mr-1"></i>Kirim Notif Tugas</button>' : '')
                    + '</span></h6>';
                if (d.notif_berangkat_sent_at) {
                    h += '<p class="small text-muted mb-2"><i class="fas fa-paper-plane mr-1"></i>Notifikasi tugas terakhir dikirim ke teknisi: <strong>' + esc(d.notif_berangkat_sent_at) + '</strong></p>';
                }
                if (d.ceklis_filled_at) {
                    h += '<div class="row small text-success mb-1">'
                        + '<div class="col-md-6"><i class="fas fa-check-circle mr-1"></i>Toolkit &amp; peralatan instalasi lengkap</div>'
                        + '<div class="col-md-6"><i class="fas fa-check-circle mr-1"></i>Dokumen kebutuhan instalasi siap</div>'
                        + '<div class="col-md-6"><i class="fas fa-check-circle mr-1"></i>Dokumen BAST sudah disiapkan</div>'
                        + '<div class="col-md-6"><i class="fas fa-check-circle mr-1"></i>Teknisi dalam kondisi sehat &amp; prima</div>'
                        + '</div>'
                        + '<small class="text-muted">Dikonfirmasi oleh <strong>' + esc(d.ceklis_filled_nama || d.teknisi_nama || '-') + '</strong> pada ' + esc(d.ceklis_filled_at)
                        + (d.ceklis_catatan ? ' · Catatan: <em>' + esc(d.ceklis_catatan) + '</em>' : '') + '</small>';
                } else if (canFillCeklis && d.status !== 'batal') {
                    h += '<form id="formCeklisBerangkat">'
                        + '<p class="small text-muted mb-2">Sebelum berangkat bertugas, pastikan seluruh item berikut telah siap:</p>'
                        + '<div class="row small mb-2">'
                        + '<div class="col-md-6 mb-1"><div class="form-check"><input type="checkbox" class="form-check-input" id="ck_toolkit" name="ceklis_toolkit" value="1" required><label class="form-check-label font-weight-bold" for="ck_toolkit">Toolkit &amp; peralatan instalasi sudah siap</label></div></div>'
                        + '<div class="col-md-6 mb-1"><div class="form-check"><input type="checkbox" class="form-check-input" id="ck_dokumen" name="ceklis_dokumen" value="1" required><label class="form-check-label font-weight-bold" for="ck_dokumen">Dokumen kebutuhan instalasi sudah lengkap</label></div></div>'
                        + '<div class="col-md-6 mb-1"><div class="form-check"><input type="checkbox" class="form-check-input" id="ck_bast" name="ceklis_bast" value="1" required><label class="form-check-label font-weight-bold" for="ck_bast">Dokumen BAST sudah disiapkan</label></div></div>'
                        + '<div class="col-md-6 mb-1"><div class="form-check"><input type="checkbox" class="form-check-input" id="ck_prima" name="ceklis_kondisi_prima" value="1" required><label class="form-check-label font-weight-bold" for="ck_prima">Saya dalam kondisi sehat &amp; prima untuk bertugas</label></div></div>'
                        + '</div>'
                        + '<div class="form-row align-items-center">'
                        + '<div class="col-md-8"><input type="text" name="ceklis_catatan" class="form-control form-control-sm" placeholder="Catatan kesiapan / alat tambahan (opsional)"></div>'
                        + '<div class="col-md-4"><button type="submit" class="btn btn-sm btn-success btn-block"><i class="fas fa-clipboard-check mr-1"></i>Konfirmasi Siap Berangkat</button></div>'
                        + '</div></form>';
                } else {
                    h += '<p class="small text-muted mb-0">Menunggu Teknisi (<strong>' + esc(d.teknisi_nama || '-') + '</strong>) mengisi Form Ceklis Kesiapan Pra-Keberangkatan (Toolkit, Dokumen Instalasi, BAST, dan Kondisi Prima).</p>';
                }
                h += '</div>';
            }

            // 7. Dokumentasi Instalasi
            var dokHref = dokumentasiHref(d.dokumentasi);
            var dokInputVal = (d.dokumentasi && /^https?:\/\//i.test(d.dokumentasi)) ? d.dokumentasi : '';
            h += '<div class="ji-step-box mb-0"><h6><span>7. Dokumentasi Instalasi &amp; Penyelesaian</span>' + (dokHref ? badge('TERSIMPAN', 'success') : badge('BELUM ADA', 'secondary')) + '</h6>'
                + (dokHref ? '<p class="small mb-2"><a href="' + esc(dokHref) + '" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-success"><i class="fas fa-external-link-alt mr-1"></i>Buka Link Dokumentasi</a></p>' : '')
                + '<form id="formDokumentasi" class="form-row align-items-center">'
                + '<div class="col-md-6"><input type="text" name="dokumentasi_link" class="form-control form-control-sm" value="' + esc(dokInputVal) + '" placeholder="https://drive.google.com/..." required></div>'
                + '<div class="col-md-3"><div class="form-check"><input type="checkbox" class="form-check-input" id="chkSelesai" name="tandai_selesai" value="1" checked><label class="form-check-label small" for="chkSelesai">Tandai Selesai</label></div></div>'
                + '<div class="col-md-3"><button type="submit" class="btn btn-sm btn-primary btn-block">Simpan Link</button></div>'
                + '</form></div>';

            $('#detailBody').html(h);
        });
    }

    function loadDaftar() {
        daftarDirty = false;
        apiGet(BASE + 'jadwal_instalasi/list_json', {
            status: $('#filterStatus').val(),
            teknisi_id: $('#filterTeknisi').val()
        }, function(res) {
            var html = '';
            (res.data || []).forEach(function(r) {
                var accStage = r.akomodasi_stage && r.akomodasi_stage !== 'belum' ? r.akomodasi_stage : r.akomodasi_status;
                var accHtml = statusBadge(accStage) + '<br><small>' + fmtRp(r.pengajuan_acc_nominal > 0 ? r.pengajuan_acc_nominal : r.estimasi_biaya) + '</small>';
                if (r.perlu_pesawat == 1) accHtml += ' <span class="badge badge-info" title="Transport"><i class="fas fa-plane"></i></span>';
                if (r.perlu_hotel == 1) accHtml += ' <span class="badge badge-info" title="Hotel"><i class="fas fa-hotel"></i></span>';
                html += '<tr>'
                    + '<td><strong>' + esc(r.kode_jadwal) + '</strong>' + (r.kode_tiket ? '<br><span class="badge badge-light">' + esc(r.kode_tiket) + '</span>' : '') + '<br><small>' + esc(r.jenis_po) + (r.no_po ? ' (' + esc(r.no_po) + ')' : '') + '</small></td>'
                    + '<td>' + esc(r.nama_customer) + '<br><small class="text-muted">' + esc(r.kota || '-') + '</small></td>'
                    + '<td>' + esc(r.unit_instalasi) + '</td>'
                    + '<td>' + esc(r.tanggal_mulai || '-') + '<br><small>' + esc(r.teknisi_nama || '-') + '</small></td>'
                    + '<td>' + statusBadge(r.status) + (r.is_locked == 1 ? ' <i class="fas fa-lock text-dark" title="Terkunci"></i>' : '')
                    + (r.is_locked == 1 && r.status !== 'selesai' && r.status !== 'batal'
                        ? '<br>' + (r.ceklis_filled_at ? badge('Siap Berangkat', 'success') : badge('Belum Ceklis', 'warning'))
                        : '')
                    + '</td>'
                    + '<td>' + statusBadge(r.surat_dinas_status) + (r.surat_dinas_nomor ? '<br><small>' + esc(r.surat_dinas_nomor) + '</small>' : '') + '</td>'
                    + '<td>' + accHtml + '</td>'
                    + '<td class="text-nowrap"><button type="button" class="btn btn-xs btn-info btnDetail mr-1" data-id="' + r.id + '">Detail &amp; SOP</button>'
                    + ((r.status !== 'selesai' && r.status !== 'batal' && (ROLES.is_admin || ROLES.is_teknisi || ROLES.is_head_tech || ROLES.is_head_accounting || (r.is_locked == 0 && ROLES.is_visilab_cro)))
                        ? '<button type="button" class="btn btn-xs btn-outline-danger btnCancelJadwal" data-id="' + r.id + '" data-kode="' + esc(r.kode_jadwal) + '"><i class="fas fa-ban"></i> Batalkan</button>'
                        : '')
                    + '</td>'
                    + '</tr>';
            });
            $('#tblDaftar tbody').html(html || '<tr><td colspan="8" class="text-center text-muted">Belum ada data jadwal instalasi.</td></tr>');
        });
    }

    function loadApprovalQueue() {
        approvalDirty = false;
        apiGet(BASE + 'jadwal_instalasi/approval_queue', {}, function(res) {
            var rows = res.data || [];
            if (rows.length > 0) {
                $('#badgeApprovalCount').text(rows.length).show();
            } else {
                $('#badgeApprovalCount').hide();
            }
            var html = '';
            rows.forEach(function(r) {
                var tasks = (r.pending_tasks || []).map(function(t) { return '<span class="badge badge-warning mr-1">' + esc(t) + '</span>'; }).join(' ');
                html += '<tr>'
                    + '<td><strong>' + esc(r.kode_jadwal) + '</strong><br>' + esc(r.nama_customer) + ' (' + esc(r.kota || '-') + ')</td>'
                    + '<td>' + esc(r.tanggal_mulai || '-') + '<br><small>' + esc(r.teknisi_nama || '-') + '</small></td>'
                    + '<td><strong>' + fmtRp(r.estimasi_biaya) + '</strong></td>'
                    + '<td>' + tasks + '</td>'
                    + '<td class="text-nowrap"><button type="button" class="btn btn-xs btn-primary btnDetail mr-1" data-id="' + r.id + '"><i class="fas fa-check mr-1"></i>Proses</button>'
                    + '<button type="button" class="btn btn-xs btn-danger btnCancelJadwal" data-id="' + r.id + '" data-kode="' + esc(r.kode_jadwal) + '"><i class="fas fa-ban mr-1"></i>Batalkan</button></td>'
                    + '</tr>';
            });
            $('#tblApproval tbody').html(html || '<tr><td colspan="5" class="text-center text-muted">Tidak ada antrean approval yang menunggu tindakan Anda.</td></tr>');
        });
    }

    function loadRekap() {
        rekapDirty = false;
        apiGet(BASE + 'jadwal_instalasi/list_json', {
            month: $('#rekapMonth').val(),
            year: $('#rekapYear').val(),
            teknisi_id: $('#rekapTeknisi').val()
        }, function(res) {
            var html = '';
            (res.data || []).forEach(function(r, i) {
                var dokHref = dokumentasiHref(r.dokumentasi);
                var dok = dokHref ? '<a href="' + esc(dokHref) + '" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-success">Lihat</a>' : '<span class="text-muted">-</span>';
                html += '<tr>'
                    + '<td>' + (i + 1) + '</td>'
                    + '<td>' + esc(r.tanggal_mulai || '-') + '</td>'
                    + '<td>' + esc(r.teknisi_nama || '-') + '</td>'
                    + '<td>' + esc(r.nama_customer) + '</td>'
                    + '<td>' + esc(r.alamat_customer || '-') + '</td>'
                    + '<td>' + esc(r.unit_instalasi) + '</td>'
                    + '<td>' + fmtRp(r.estimasi_biaya) + '<br>' + statusBadge(r.akomodasi_status) + '</td>'
                    + '<td>' + statusBadge(r.status) + '</td>'
                    + '<td>' + dok + '</td>'
                    + '</tr>';
            });
            $('#tblRekap tbody').html(html || '<tr><td colspan="9" class="text-center text-muted">Tidak ada data pada bulan ini.</td></tr>');
        });
    }

    function refreshAll() {
        if (calendar) {
            if ($('#tabKalender').hasClass('active')) {
                calendar.refetchEvents();
                calendar.updateSize();
                calendarDirty = false;
            } else {
                calendarDirty = true;
            }
        }
        if ($('#tabDaftar').hasClass('active')) { loadDaftar(); } else { daftarDirty = true; }
        if ($('#tabApproval').hasClass('active')) { loadApprovalQueue(); } else { approvalDirty = true; }
        if ($('#tabRekap').hasClass('active')) { loadRekap(); } else { rekapDirty = true; }
        pollSyncState(true);
    }

    function pollSyncState(badgeOnly) {
        if (document.visibilityState === 'hidden') return;
        apiGet(BASE + 'jadwal_instalasi/sync_state', {}, function(res) {
            if (!res || !res.status) return;
            var cnt = Number(res.approval_count || 0);
            if (cnt > 0) { $('#badgeApprovalCount').text(cnt).show(); } else { $('#badgeApprovalCount').hide(); }
            if (lastSyncSig === null) {
                lastSyncSig = res.signature;
                return;
            }
            if (!badgeOnly && res.signature !== lastSyncSig) {
                lastSyncSig = res.signature;
                if (calendar && $('#tabKalender').hasClass('active')) { calendar.refetchEvents(); } else { calendarDirty = true; }
                if ($('#tabDaftar').hasClass('active')) { loadDaftar(); } else { daftarDirty = true; }
                if ($('#tabApproval').hasClass('active')) { loadApprovalQueue(); } else { approvalDirty = true; }
                if ($('#tabRekap').hasClass('active')) { loadRekap(); } else { rekapDirty = true; }
                // Jika modal detail terbuka dan user tidak sedang mengetik di dalam form, perbarui otomatis
                if ($('#modalDetail').hasClass('show') && currentDetail && currentDetail.id) {
                    var focused = document.activeElement;
                    var typingInDetail = focused && $('#modalDetail').has(focused).length && /^(INPUT|TEXTAREA|SELECT)$/.test(focused.tagName);
                    if (!typingInDetail) {
                        openDetailModal(currentDetail.id, true);
                    }
                }
            } else if (badgeOnly) {
                lastSyncSig = res.signature;
            }
        });
    }

    // Init: pindahkan modal ke body agar scroll tidak terhalang layout parent
    $('#modalFormJadwal, #modalDetail, #modalApiConfig, #modalBuatTiket').appendTo('body');
    $(document).on('hidden.bs.modal', '.modal', function() {
        if ($('.modal.show').length) {
            $('body').addClass('modal-open');
        }
    });
    initCalendar();
    pollSyncState(true);
    setInterval(function() {
        if (!document.hidden) pollSyncState(false);
    }, 25000);
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') pollSyncState(false);
    });

    $('#btnTambahJadwal').on('click', function() { openFormModal({}); });
    $('#btnSettingApi').on('click', function() { $('#modalApiConfig').modal('show'); });
    $('#formApiConfig').on('submit', function(e) {
        e.preventDefault();
        $.post(BASE + 'jadwal_instalasi/save_api_config', $(this).serialize(), function(res) {
            notify(res.status ? 'success' : 'error', res.status ? 'Tersimpan' : 'Gagal', res.message);
            if (res.status) {
                $('#badgeApiStatus').removeClass('badge-success badge-warning')
                    .addClass(res.has_key ? 'badge-success' : 'badge-warning')
                    .text(res.has_key ? ('Aktif · ' + $('#txtSerpUsed').text() + '/250') : 'Belum Set');
                $('#modalApiConfig').modal('hide');
            }
        }, 'json').fail(function(xhr) {
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal menyimpan API Key.');
        });
    });

    function renderRecRowCost(tr) {
        var trVal = Number(tr.attr('data-transport') || 0);
        var htVal = Number(tr.attr('data-hotel') || 0);
        var sopVal = Number(tr.attr('data-sop-tetap') || 0);
        var newTotal = trVal + htVal + sopVal;
        var techId = String(tr.attr('data-teknisi-id') || '');
        var isLive = Number(tr.attr('data-is-live') || 0) === 1;
        var trLbl = tr.attr('data-transport-label') || ('Transport: ' + fmtRp(trVal));
        var htLbl = tr.attr('data-hotel-label') || '';

        tr.attr('data-total', newTotal);
        tr.find('.btnPickTeknisi').data('biaya', newTotal).attr('data-biaya', newTotal);
        tr.find('.rec-cost-cell').html(
            '<strong class="' + (isLive ? 'text-primary' : '') + '">' + fmtRp(newTotal) + '</strong>'
            + (isLive ? ' <span class="badge badge-info">Live</span>' : '')
            + '<br><small class="text-muted">' + esc(trLbl)
            + (htLbl ? '<br>' + esc(htLbl) : '')
            + (sopVal > 0 ? '<br>SOP Lain: ' + fmtRp(sopVal) : '')
            + '</small>'
        );
        if ($('#f_teknisi_id').val() === techId) {
            $('#f_estimasi_biaya').val(newTotal);
        }
    }

    function updateRecBestHighlight() {
        var bestRow = null;
        var minTotal = Infinity;
        $('#tblRekomendasi tbody tr').each(function() {
            var tr = $(this);
            if (Number(tr.attr('data-tersedia')) !== 1) return;
            tr.removeClass('table-success');
            tr.find('.badge-rec').remove();
            var t = Number(tr.attr('data-total') || Infinity);
            if (t < minTotal) {
                minTotal = t;
                bestRow = tr;
            }
        });
        if (bestRow) {
            bestRow.addClass('table-success');
            bestRow.find('.rec-name-cell').append(' <span class="badge badge-success badge-rec">Paling Efisien</span>');
        }
    }

    $(document).on('click', '#btnCheckLiveHotelRec', function() {
        var kota = $('#f_kota').val();
        var prov = $('#f_provinsi').val();
        var ci = $('#f_tanggal_mulai').val();
        var co = $('#f_tanggal_selesai').val();
        if (!kota && !prov) {
            notify('warning', 'Kota Tujuan Kosong', 'Isi Kota Tujuan terlebih dahulu untuk cek harga hotel live.');
            return;
        }
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Cek Hotel...');
        $('#recLiveHotelBox').show().html('<small class="text-muted"><i class="fas fa-spinner fa-spin mr-1"></i>Menarik harga hotel live di ' + esc(kota || prov) + '...</small>');
        $.getJSON(BASE + 'jadwal_instalasi/live_hotels', {
            kota: kota, provinsi: prov, checkin: ci, checkout: co
        }, function(res) {
            btn.prop('disabled', false).html('<i class="fas fa-hotel mr-1"></i>Hotel Live');
            if (!res.ok || !(res.items && res.items.length)) {
                $('#recLiveHotelBox').html('<div class="alert alert-warning py-1 px-2 small mb-0">' + esc(res.message || 'Tidak ditemukan hotel live untuk kota ini.') + '</div>');
                return;
            }
            if (typeof res.used_month !== 'undefined') {
                $('#txtSerpUsed').text(res.used_month);
                $('#badgeApiStatus').text('Aktif · ' + res.used_month + '/250');
            }
            var applyHotelToTable = function(hotelItem) {
                $('#tblRekomendasi tbody tr').each(function() {
                    var tr = $(this);
                    var malam = Number(tr.attr('data-hotel-malam') || 0);
                    if (malam > 0) {
                        var hTotal = Number(hotelItem.price_per_night || 0) * malam;
                        tr.attr('data-hotel', hTotal);
                        tr.attr('data-hotel-label', 'Hotel Live (' + hotelItem.name + '): ' + fmtRp(hotelItem.price_per_night) + ' × ' + malam + ' mlm');
                        tr.attr('data-is-live', '1');
                        renderRecRowCost(tr);
                    }
                });
                updateRecBestHighlight();
            };

            var items = res.items.slice(0, 3);
            applyHotelToTable(items[0]);
            var h = '<div class="border rounded p-2 bg-white small"><div class="mb-1"><strong><i class="fas fa-hotel text-info mr-1"></i>Hotel Live di ' + esc(res.city) + '</strong> ' + (res.cached ? '<span class="badge badge-light">Cache 24j</span>' : '<span class="badge badge-info">Live</span>') + ' <span class="text-muted">(otomatis dipakai ke estimasi)</span></div>';
            items.forEach(function(it, idx) {
                h += '<div class="d-flex justify-content-between align-items-center py-1' + (idx > 0 ? ' border-top' : '') + '">'
                    + '<span>' + esc(it.name) + ' <small class="text-muted">(★' + esc(it.rating) + ')</small></span>'
                    + '<span><strong class="text-primary mr-2">' + fmtRp(it.price_per_night) + '/mlm</strong>'
                    + '<button type="button" class="btn btn-xs btn-outline-info btnApplyRecHotel" data-name="' + esc(it.name) + '" data-night="' + it.price_per_night + '">Pakai</button></span>'
                    + '</div>';
            });
            h += '</div>';
            $('#recLiveHotelBox').html(h);
        }).fail(function(xhr) {
            btn.prop('disabled', false).html('<i class="fas fa-hotel mr-1"></i>Hotel Live');
            var r = xhr.responseJSON;
            $('#recLiveHotelBox').html('<div class="alert alert-warning py-1 px-2 small mb-0">' + esc(r && r.message ? r.message : 'Gagal menarik harga hotel live.') + '</div>');
        });
    });

    $(document).on('click', '.btnApplyRecHotel', function() {
        var name = $(this).data('name');
        var perNight = Number($(this).data('night') || 0);
        $('#tblRekomendasi tbody tr').each(function() {
            var tr = $(this);
            var malam = Number(tr.attr('data-hotel-malam') || 0);
            if (malam > 0) {
                tr.attr('data-hotel', perNight * malam);
                tr.attr('data-hotel-label', 'Hotel Live (' + name + '): ' + fmtRp(perNight) + ' × ' + malam + ' mlm');
                tr.attr('data-is-live', '1');
                renderRecRowCost(tr);
            }
        });
        updateRecBestHighlight();
    });

    $(document).on('click', '.btnCheckLiveRec', function() {
        var btn = $(this);
        var row = btn.closest('tr');
        var origin = btn.data('origin') || 'Jakarta';
        var kota = $('#f_kota').val();
        var prov = $('#f_provinsi').val();
        var tgl = $('#f_tanggal_mulai').val();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        $.getJSON(BASE + 'jadwal_instalasi/live_flights', {
            origin: origin, kota: kota, provinsi: prov, tanggal: tgl
        }, function(res) {
            btn.prop('disabled', false).html('<i class="fas fa-plane"></i> Live');
            if (!res.ok || !(res.items && res.items.length)) {
                notify('warning', 'Cek Harga Live', res.message || 'Tidak ditemukan penerbangan untuk rute ini.');
                return;
            }
            if (typeof res.used_month !== 'undefined') {
                $('#txtSerpUsed').text(res.used_month);
                $('#badgeApiStatus').text('Aktif · ' + res.used_month + '/250');
            }
            var best = res.items[0];
            row.attr('data-transport', Number(best.price || 0));
            row.attr('data-transport-label', 'Pesawat Live ' + res.origin + '→' + res.destination + ': ' + fmtRp(best.price) + ' (' + best.airline + ')');
            row.attr('data-is-live', '1');
            renderRecRowCost(row);
            updateRecBestHighlight();
        }).fail(function(xhr) {
            btn.prop('disabled', false).html('<i class="fas fa-plane"></i> Live');
            var r = xhr.responseJSON;
            notify('warning', 'Cek Harga Live', r && r.message ? r.message : 'Gagal menarik harga pesawat live.');
        });
    });

    $(document).on('click', '#btnFetchFlights', function() {
        if (!currentDetail) return;
        $('#liveFlightsResult').html('<small class="text-muted"><i class="fas fa-spinner fa-spin mr-1"></i>Menarik harga tiket live...</small>');
        $.getJSON(BASE + 'jadwal_instalasi/live_flights', {
            origin: currentDetail.teknisi_lokasi_asal || 'Jakarta',
            kota: currentDetail.kota || '',
            provinsi: currentDetail.provinsi || '',
            tanggal: currentDetail.tanggal_mulai || ''
        }, function(res) {
            if (!res.ok) {
                $('#liveFlightsResult').html('<div class="alert alert-warning py-1 px-2 small mb-0">' + esc(res.message) + '</div>');
                return;
            }
            if (typeof res.used_month !== 'undefined') {
                $('#txtSerpUsed').text(res.used_month);
                $('#badgeApiStatus').text('Aktif · ' + res.used_month + '/250');
            }
            var items = res.items || [];
            if (!items.length) {
                $('#liveFlightsResult').html('<small class="text-muted">Tidak ada jadwal pesawat ditemukan untuk rute ' + esc(res.origin + ' → ' + res.destination) + '.</small>');
                return;
            }
            var html = '<small class="text-muted d-block mb-1">Rute <strong>' + esc(res.origin + ' → ' + res.destination) + '</strong> (' + esc(res.date) + ') ' + (res.cached ? '<span class="badge badge-light">Cache 24j</span>' : '<span class="badge badge-info">Live</span>') + '</small><div class="list-group list-group-flush">';
            items.forEach(function(it) {
                html += '<div class="list-group-item py-1 px-2 d-flex justify-content-between align-items-center small">'
                    + '<div><strong>' + esc(it.airline) + '</strong> ' + esc(it.flight_no) + ' · ' + esc(it.time) + '</div>'
                    + '<div><strong class="text-primary mr-2">' + fmtRp(it.price) + '</strong>'
                    + '<button type="button" class="btn btn-xs btn-outline-primary btnPickFlight" data-label="' + esc(it.label) + '" data-price="' + it.price + '">Pakai</button></div>'
                    + '</div>';
            });
            html += '</div>';
            $('#liveFlightsResult').html(html);
        }).fail(function(xhr) {
            var r = xhr.responseJSON;
            $('#liveFlightsResult').html('<div class="alert alert-warning py-1 px-2 small mb-0">' + esc(r && r.message ? r.message : 'Gagal mengambil data pesawat.') + '</div>');
        });
    });

    $(document).on('click', '.btnPickFlight', function() {
        var lbl = $(this).data('label') + ' (' + fmtRp($(this).data('price')) + ')';
        var ta = $('#acc_opsi_text');
        if (ta.length) {
            ta.val((ta.val() ? ta.val() + '\n' : '') + 'Pesawat: ' + lbl);
        }
    });

    $(document).on('click', '.btnPickHotel', function() {
        var lbl = $(this).data('name') + ' (' + fmtRp($(this).data('night')) + '/mlm)';
        var ta = $('#acc_opsi_text');
        if (ta.length) {
            ta.val((ta.val() ? ta.val() + '\n' : '') + 'Hotel: ' + lbl);
        }
    });

    $(document).on('click', '#btnFetchHotels', function() {
        if (!currentDetail) return;
        $('#liveHotelsResult').html('<small class="text-muted"><i class="fas fa-spinner fa-spin mr-1"></i>Menarik harga hotel live...</small>');
        $.getJSON(BASE + 'jadwal_instalasi/live_hotels', {
            kota: currentDetail.kota || '',
            provinsi: currentDetail.provinsi || '',
            checkin: $('#sd_hotel_ci').val() || currentDetail.tanggal_mulai || '',
            checkout: $('#sd_hotel_co').val() || currentDetail.tanggal_selesai || ''
        }, function(res) {
            if (!res.ok) {
                $('#liveHotelsResult').html('<div class="alert alert-warning py-1 px-2 small mb-0">' + esc(res.message) + '</div>');
                return;
            }
            if (typeof res.used_month !== 'undefined') {
                $('#txtSerpUsed').text(res.used_month);
                $('#badgeApiStatus').text('Aktif · ' + res.used_month + '/250');
            }
            var items = res.items || [];
            if (!items.length) {
                $('#liveHotelsResult').html('<small class="text-muted">Tidak ada hotel ditemukan di ' + esc(res.city) + '.</small>');
                return;
            }
            var html = '<small class="text-muted d-block mb-1">Hotel di <strong>' + esc(res.city) + '</strong> (' + esc(res.checkin + ' s/d ' + res.checkout) + ') ' + (res.cached ? '<span class="badge badge-light">Cache 24j</span>' : '<span class="badge badge-info">Live</span>') + '</small><div class="list-group list-group-flush">';
            items.forEach(function(it) {
                html += '<div class="list-group-item py-1 px-2 d-flex justify-content-between align-items-center small">'
                    + '<div><strong>' + esc(it.name) + '</strong> <small class="text-muted">(' + esc(it.hotel_class || 'Hotel') + ' · ★' + esc(it.rating) + ')</small></div>'
                    + '<div><strong class="text-primary mr-2">' + fmtRp(it.price_per_night) + '/mlm</strong>'
                    + '<button type="button" class="btn btn-xs btn-outline-primary btnPickHotel" data-name="' + esc(it.name) + '" data-night="' + it.price_per_night + '" data-total="' + it.total_price + '">Pakai</button></div>'
                    + '</div>';
            });
            html += '</div>';
            $('#liveHotelsResult').html(html);
        }).fail(function(xhr) {
            var r = xhr.responseJSON;
            $('#liveHotelsResult').html('<div class="alert alert-warning py-1 px-2 small mb-0">' + esc(r && r.message ? r.message : 'Gagal mengambil data hotel.') + '</div>');
        });
    });

    $('#linkTabKalender').on('shown.bs.tab', function() {
        setTimeout(function() {
            if (calendar) {
                calendar.updateSize();
                if (calendarDirty) {
                    calendar.refetchEvents();
                    calendarDirty = false;
                }
            }
        }, 30);
    });
    $('#linkTabDaftar').on('shown.bs.tab', loadDaftar);
    $('#linkTabApproval').on('shown.bs.tab', loadApprovalQueue);
    $('#linkTabRekap').on('shown.bs.tab', loadRekap);
    $('#btnFilterDaftar').on('click', loadDaftar);
    $('#btnLoadRekap').on('click', loadRekap);
    $('#btnExportRekap').on('click', function() {
        window.location.href = BASE + 'jadwal_instalasi/export_rekap?month=' + $('#rekapMonth').val()
            + '&year=' + $('#rekapYear').val() + '&teknisi_id=' + $('#rekapTeknisi').val();
    });

    $('#f_id_pelanggan').on('change', function() {
        var opt = $(this).find(':selected');
        if (opt.val()) {
            $('#f_nama_customer').val(opt.data('nama') || '');
            $('#f_alamat_customer').val(opt.data('alamat') || '');
            $('#f_kota').val(opt.data('kota') || '');
            $('#f_provinsi').val(opt.data('provinsi') || '');
            loadRecommendations();
        }
    });

    $('#f_kota, #f_provinsi, #f_tanggal_mulai, #f_tanggal_selesai').on('change', loadRecommendations);
    $('#btnRefreshRec').on('click', loadRecommendations);

    $(document).on('click', '.btnPickTeknisi', function() {
        $('#f_teknisi_id').val($(this).data('id'));
        $('#f_estimasi_biaya').val($(this).data('biaya'));
    });

    $('#formJadwal').on('submit', function(e) {
        e.preventDefault();
        var form = this;
        var selOpt = $('#f_teknisi_id option:selected');
        if (selOpt.length && selOpt.prop('disabled')) {
            notify('error', 'Jadwal Bentrok', 'Teknisi yang dipilih berstatus BENTROK di tanggal tersebut. 1 hari hanya boleh 1 tempat untuk 1 orang.');
            return;
        }
        setFormBusy(form, true);
        $.post(BASE + 'jadwal_instalasi/save', $(form).serialize(), function(res) {
            setFormBusy(form, false);
            if (res.status) {
                notify('success', 'Berhasil', res.message);
                $('#modalFormJadwal').modal('hide');
                var savedTgl = res.data && res.data.tanggal_mulai ? res.data.tanggal_mulai : '';
                if (!savedTgl) {
                    // Jika status Draft (belum ada tanggal), langsung arahkan ke tab Daftar & Proses agar data langsung terlihat
                    $('#linkTabDaftar').tab('show');
                    loadDaftar();
                } else if (calendar && $('#tabKalender').hasClass('active')) {
                    calendar.gotoDate(savedTgl);
                }
                refreshAll();
            } else {
                notify('error', 'Gagal', res.message);
            }
        }, 'json').fail(function(xhr) {
            setFormBusy(form, false);
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal menyimpan jadwal.');
        });
    });

    $(document).on('click', '.btnDetail', function() { openDetailModal($(this).data('id')); });
    $(document).on('click', '.btnCancelJadwal', function() {
        var id = $(this).data('id');
        var kode = $(this).data('kode') || ('#' + id);
        var doCancel = function(alasan) {
            if (!alasan || !String(alasan).trim()) {
                notify('warning', 'Alasan Wajib', 'Masukkan alasan pembatalan terlebih dahulu.');
                return;
            }
            $.post(BASE + 'jadwal_instalasi/cancel/' + id, { alasan: alasan }, function(res) {
                notify(res.status ? 'success' : 'error', res.status ? 'Dibatalkan' : 'Gagal', res.message);
                if (res.status) {
                    $('#modalDetail').modal('hide');
                    refreshAll();
                }
            }, 'json').fail(function(xhr) {
                var r = xhr.responseJSON;
                notify('error', 'Gagal', r && r.message ? r.message : 'Gagal membatalkan jadwal.');
            });
        };
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Batalkan Jadwal ' + kode + '?',
                text: 'Slot teknisi pada tanggal tersebut akan langsung dikosongkan.',
                input: 'text',
                inputPlaceholder: 'Tulis alasan pembatalan...',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                confirmButtonText: 'Ya, Batalkan',
                cancelButtonText: 'Tutup'
            }).then(function(result) {
                if (result.isConfirmed || result.value) {
                    doCancel(result.value);
                }
            });
        } else {
            var reason = prompt('Alasan pembatalan jadwal ' + kode + ':');
            if (reason !== null) doCancel(reason);
        }
    });
    $(document).on('click', '#btnEditFromDetail', function() {
        if (!currentDetail) return;
        $('#modalDetail').modal('hide');
        openFormModal(currentDetail);
    });

    $(document).on('click', '#btnCopyForm', function() {
        if (navigator.clipboard) navigator.clipboard.writeText(FORM_URL);
        $.post(BASE + 'jadwal_instalasi/mark_form_sent/' + currentDetail.id, {}, function() {
            notify('success', 'Link Disalin', 'Link Google Form telah disalin ke clipboard dan dicatat terkirim.');
            openDetailModal(currentDetail.id);
        }, 'json');
    });

    $(document).on('submit', '#formCatCustomer', function(e) {
        e.preventDefault();
        $.post(BASE + 'jadwal_instalasi/mark_form_sent/' + currentDetail.id, $(this).serialize(), function(res) {
            notify('success', 'Tersimpan', res.message);
            openDetailModal(currentDetail.id);
        }, 'json');
    });

    $(document).on('click', '.btnVerify', function() {
        var side = $(this).data('side');
        if (!confirm('Konfirmasi bahwa form customer sudah diperiksa dan LAYAK untuk instalasi?')) return;
        $.post(BASE + 'jadwal_instalasi/verify/' + currentDetail.id, { side: side }, function(res) {
            notify(res.status ? 'success' : 'error', res.status ? 'Berhasil' : 'Gagal', res.message);
            if (res.status) {
                openDetailModal(currentDetail.id);
                refreshAll();
            }
        }, 'json').fail(function(xhr) {
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal memverifikasi.');
        });
    });

    $(document).on('input change', '.sop-calc', function() {
        var id = $(this).attr('id');
        if (id === 'sd_hari') {
            var h = Math.max(1, parseInt($(this).val(), 10) || 1);
            $('#sd_saku').val(h * 110000);
        }
        if (id === 'sd_hotel_malam') {
            var m = Math.max(1, parseInt($(this).val(), 10) || 1);
            $('#sd_hotel_nominal').val(m * 300000);
        }
        recalcSopModal();
    });

    $(document).on('submit', '#formTarikSuratDinas', function(e) {
        e.preventDefault();
        $.post(BASE + 'jadwal_instalasi/tarik_surat_dinas/' + currentDetail.id, $(this).serialize(), function(res) {
            notify(res.status ? 'success' : 'error', res.status ? 'Surat Dinas Tertaut' : 'Gagal', res.message);
            if (res.status) { openDetailModal(currentDetail.id); refreshAll(); }
        }, 'json').fail(function(xhr) {
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal menarik data Surat Dinas.');
        });
    });

    $(document).on('submit', '#formMintaOpsi', function(e) {
        e.preventDefault();
        var f = this; setFormBusy(f, true);
        $.post(BASE + 'jadwal_instalasi/minta_opsi_akomodasi/' + currentDetail.id, $(f).serialize(), function(res) {
            setFormBusy(f, false);
            notify(res.status ? 'success' : 'error', res.status ? 'Permintaan Terkirim' : 'Gagal', res.message);
            if (res.status) { openDetailModal(currentDetail.id); refreshAll(); }
        }, 'json').fail(function(xhr) {
            setFormBusy(f, false);
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal mengirim permintaan ke Bu Mulya.');
        });
    });

    $(document).on('click', '.btn-add-link-row', function() {
        var wrap = $(this).closest('.ji-link-list-wrap');
        var row = $(renderLinkRowHtml(wrap.data('prefix'), '', '', wrap.data('label-ph'), wrap.data('url-ph')));
        wrap.find('.ji-link-rows').append(row);
        row.find('input[name$="_url[]"]').focus();
    });

    $(document).on('click', '.btn-remove-link-row', function() {
        var rowsWrap = $(this).closest('.ji-link-rows');
        var row = $(this).closest('.ji-link-row');
        if (rowsWrap.find('.ji-link-row').length > 1) {
            row.remove();
        } else {
            row.find('input').val('');
        }
    });

    $(document).on('submit', '#formInputOpsiAcc', function(e) {
        e.preventDefault();
        var f = this; setFormBusy(f, true);
        $.post(BASE + 'jadwal_instalasi/input_opsi_accounting/' + currentDetail.id, $(f).serialize(), function(res) {
            setFormBusy(f, false);
            notify(res.status ? 'success' : 'error', res.status ? 'Opsi Terkirim ke PIC' : 'Gagal', res.message);
            if (res.status) { openDetailModal(currentDetail.id); refreshAll(); }
        }, 'json').fail(function(xhr) {
            setFormBusy(f, false);
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal mengirim opsi ke PIC.');
        });
    });

    $(document).on('submit', '#formPilihOpsiPic', function(e) {
        e.preventDefault();
        var f = this; setFormBusy(f, true);
        $.post(BASE + 'jadwal_instalasi/pilih_opsi_pic/' + currentDetail.id, $(f).serialize(), function(res) {
            setFormBusy(f, false);
            notify(res.status ? 'success' : 'error', res.status ? 'Pilihan Tersimpan' : 'Gagal', res.message);
            if (res.status) { openDetailModal(currentDetail.id); refreshAll(); }
        }, 'json').fail(function(xhr) {
            setFormBusy(f, false);
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal menyimpan pilihan PIC.');
        });
    });

    $(document).on('submit', '#formAjukanRangga', function(e) {
        e.preventDefault();
        var f = this; setFormBusy(f, true);
        $.post(BASE + 'jadwal_instalasi/ajukan_ke_rangga/' + currentDetail.id, $(f).serialize(), function(res) {
            setFormBusy(f, false);
            notify(res.status ? 'success' : 'error', res.status ? 'Diajukan ke Pak Rangga' : 'Gagal', res.message);
            if (res.status) { openDetailModal(currentDetail.id); refreshAll(); }
        }, 'json').fail(function(xhr) {
            setFormBusy(f, false);
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal mengajukan persetujuan ke Pak Rangga.');
        });
    });

    $(document).on('submit', '#formTerbitkanTiket', function(e) {
        e.preventDefault();
        var f = this; setFormBusy(f, true);
        $.post(BASE + 'jadwal_instalasi/terbitkan_tiket_voucher/' + currentDetail.id, $(f).serialize(), function(res) {
            setFormBusy(f, false);
            notify(res.status ? 'success' : 'error', res.status ? 'E-Tiket & Voucher Terkirim' : 'Gagal', res.message);
            if (res.status) { openDetailModal(currentDetail.id); refreshAll(); }
        }, 'json').fail(function(xhr) {
            setFormBusy(f, false);
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal mengirim E-Tiket & Voucher.');
        });
    });

    $(document).on('click', '.btnDecideBiaya', function() {
        var decision = $(this).data('decision');
        var catatan = $('#formApproveBiaya input[name=catatan]').val();
        var nominal = $('#formApproveBiaya input[name=pengajuan_acc_nominal]').val();
        if (decision === 'reject' && !catatan) {
            notify('warning', 'Catatan Wajib', 'Isi alasan penolakan/revisi terlebih dahulu.');
            return;
        }
        $.post(BASE + 'jadwal_instalasi/approve_biaya/' + currentDetail.id, { decision: decision, catatan: catatan, pengajuan_acc_nominal: nominal }, function(res) {
            notify(res.status ? 'success' : 'error', res.status ? 'Berhasil' : 'Gagal', res.message);
            if (res.status) {
                openDetailModal(currentDetail.id);
                refreshAll();
            }
        }, 'json').fail(function(xhr) {
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal memproses approval biaya.');
        });
    });

    $(document).on('click', '#btnKirimNotifTugas', function() {
        if (!currentDetail) return;
        var btn = $(this);
        btn.prop('disabled', true);
        $.post(BASE + 'jadwal_instalasi/kirim_notif_tugas/' + currentDetail.id, {}, function(res) {
            btn.prop('disabled', false);
            notify(res.status ? 'success' : 'error', res.status ? 'Notifikasi Terkirim' : 'Gagal', res.message);
            if (res.status) openDetailModal(currentDetail.id);
        }, 'json').fail(function(xhr) {
            btn.prop('disabled', false);
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal mengirim notifikasi tugas.');
        });
    });

    $(document).on('submit', '#formCeklisBerangkat', function(e) {
        e.preventDefault();
        if (!$('#ck_toolkit').is(':checked') || !$('#ck_dokumen').is(':checked') || !$('#ck_bast').is(':checked') || !$('#ck_prima').is(':checked')) {
            notify('warning', 'Ceklis Belum Lengkap', 'Pastikan keempat item (Toolkit, Dokumen Instalasi, BAST, dan Kondisi Prima) sudah dicentang.');
            return;
        }
        $.post(BASE + 'jadwal_instalasi/submit_ceklis/' + currentDetail.id, $(this).serialize(), function(res) {
            notify(res.status ? 'success' : 'error', res.status ? 'Siap Berangkat!' : 'Gagal', res.message);
            if (res.status) {
                openDetailModal(currentDetail.id);
                refreshAll();
            }
        }, 'json').fail(function(xhr) {
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal menyimpan form ceklis.');
        });
    });

    var reopenDetailAfterTiket = false;
    $(document).on('click', '#btnOpenBuatTiket', function() {
        if (!currentDetail) return;
        var d = currentDetail;
        $('#formBuatTiket')[0].reset();
        initSelect2();
        $('#bt_kategori').val('').trigger('change');
        if (d.id_pelanggan && $('#bt_list_pelanggan option[value="' + d.id_pelanggan + '"]').length) {
            $('#bt_chk_manual').prop('checked', false).trigger('change');
            $('#bt_list_pelanggan').val(String(d.id_pelanggan)).trigger('change');
        } else {
            $('#bt_chk_manual').prop('checked', true).trigger('change');
            $('#bt_pelanggan_manual').val(d.nama_customer || '');
        }
        $('#bt_subject').val((d.jenis_po ? d.jenis_po + ' - ' : '') + (d.unit_instalasi || ''));
        $('#bt_prioritas').val('2');
        var descParts = [];
        if (d.unit_instalasi) descParts.push('Unit: ' + d.unit_instalasi);
        if (d.jenis_po) descParts.push('Jenis PO: ' + d.jenis_po);
        if (d.no_po) descParts.push('No PO: ' + d.no_po);
        if (d.pihak_ketiga) descParts.push('Pihak Ketiga: ' + d.pihak_ketiga);
        if (d.alamat_customer || d.kota) descParts.push('Lokasi: ' + [d.alamat_customer, d.kota, d.provinsi].filter(Boolean).join(', '));
        if (d.teknisi_nama) descParts.push('Teknisi: ' + d.teknisi_nama);
        if (d.catatan) descParts.push('Catatan: ' + d.catatan);
        $('#bt_deskripsi').val(descParts.join('\n'));
        var now = new Date();
        var today = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
        $('#bt_start').val(d.tanggal_mulai || today);
        $('#bt_end').val(d.tanggal_selesai || d.tanggal_mulai || today);
        var dl = (d.tanggal_selesai && d.tanggal_selesai >= today) ? d.tanggal_selesai : ((d.tanggal_mulai && d.tanggal_mulai >= today) ? d.tanggal_mulai : today);
        $('#bt_tgl_deadline').val(dl);
        var isUkes = String(d.jenis_po || '').toLowerCase() !== 'po mesin';
        $('#bt_id_visilab').val(isUkes ? '2' : '1');
        reopenDetailAfterTiket = true;
        $('#modalDetail').one('hidden.bs.modal', function() {
            $('#modalBuatTiket').modal('show');
        }).modal('hide');
    });

    $('#modalBuatTiket').on('hidden.bs.modal', function() {
        if (reopenDetailAfterTiket && currentDetail && currentDetail.id) {
            reopenDetailAfterTiket = false;
            openDetailModal(currentDetail.id);
        }
    });

    $('#bt_chk_manual').on('change', function() {
        var manual = $(this).is(':checked');
        $('#bt_wrap_select').toggle(!manual);
        $('#bt_wrap_manual').toggle(manual);
        $('#bt_nama_cp, #bt_contact_person').prop('readonly', !manual);
        if (manual) {
            $('#bt_list_pelanggan').val('').trigger('change.select2');
        } else {
            $('#bt_pelanggan_manual').val('');
        }
    });

    $('#bt_list_pelanggan').on('change', function() {
        if ($('#bt_chk_manual').is(':checked')) return;
        var opt = $(this).find(':selected');
        $('#bt_nama_cp').val(opt.data('cpname') || '');
        $('#bt_contact_person').val(opt.data('kontak') || '');
    });

    $('#formBuatTiket').on('submit', function(e) {
        e.preventDefault();
        if (!currentDetail) return;
        var f = this; setFormBusy(f, true);
        $.post(BASE + 'jadwal_instalasi/buat_tiket/' + currentDetail.id, $(f).serialize(), function(res) {
            setFormBusy(f, false);
            notify(res.status ? 'success' : 'error', res.status ? 'Job Tiket Terbuat' : 'Gagal', res.message);
            if (res.status) {
                $('#modalBuatTiket').modal('hide');
                refreshAll();
            }
        }, 'json').fail(function(xhr) {
            setFormBusy(f, false);
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal membuat Job Tiket.');
        });
    });

    $(document).on('click', '#btnToggleHotelTambahan', function() {
        $('#formTiketTambahan').hide();
        $('#formHotelTambahan').slideToggle(150);
    });

    $(document).on('click', '#btnToggleTiketTambahan', function() {
        $('#formHotelTambahan').hide();
        $('#formTiketTambahan').slideToggle(150);
    });

    $(document).on('submit', '#formHotelTambahan', function(e) {
        e.preventDefault();
        if (!currentDetail) return;
        var f = this; setFormBusy(f, true);
        $.post(BASE + 'jadwal_instalasi/ajukan_hotel_tambahan/' + currentDetail.id, $(f).serialize(), function(res) {
            setFormBusy(f, false);
            notify(res.status ? 'success' : 'error', res.status ? 'Hotel Tambahan Diajukan' : 'Gagal', res.message);
            if (res.status) {
                openDetailModal(currentDetail.id);
                refreshAll();
            }
        }, 'json').fail(function(xhr) {
            setFormBusy(f, false);
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal mengajukan hotel tambahan.');
        });
    });

    $(document).on('submit', '#formTiketTambahan', function(e) {
        e.preventDefault();
        if (!currentDetail) return;
        var f = this; setFormBusy(f, true);
        $.post(BASE + 'jadwal_instalasi/ajukan_tiket_tambahan/' + currentDetail.id, $(f).serialize(), function(res) {
            setFormBusy(f, false);
            notify(res.status ? 'success' : 'error', res.status ? 'Tiket Tambahan Diajukan' : 'Gagal', res.message);
            if (res.status) {
                openDetailModal(currentDetail.id);
                refreshAll();
            }
        }, 'json').fail(function(xhr) {
            setFormBusy(f, false);
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal mengajukan pembelian tiket tambahan.');
        });
    });

    $(document).on('submit', '#formDokumentasi', function(e) {
        e.preventDefault();
        if (!currentDetail) return;
        var f = this; setFormBusy(f, true);
        $.post(BASE + 'jadwal_instalasi/upload_dokumentasi/' + currentDetail.id, $(f).serialize(), function(res) {
            setFormBusy(f, false);
            notify(res.status ? 'success' : 'error', res.status ? 'Berhasil' : 'Gagal', res.message);
            if (res.status) {
                openDetailModal(currentDetail.id);
                refreshAll();
            }
        }, 'json').fail(function(xhr) {
            setFormBusy(f, false);
            var r = xhr.responseJSON;
            notify('error', 'Gagal', r && r.message ? r.message : 'Gagal menyimpan link dokumentasi.');
        });
    });
});
</script>
