<header class="page-header">
    <h2><i class="fas fa-chess-knight"></i>&nbsp;<?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= htmlspecialchars($page_desc, ENT_QUOTES, 'UTF-8') ?></span></li>
        </ol>
    </div>
</header>

<style>
    .komp-wrap {
        padding-bottom: 24px;
    }
    .komp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        margin-bottom: 16px;
    }
    .komp-card-body {
        padding: 16px;
    }

    /* Action Bar */
    .komp-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 16px;
    }
    .komp-toolbar-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .btn-komp {
        border-radius: 8px;
        font-weight: 600;
        font-size: 13px;
        padding: 8px 14px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s ease;
    }
    .btn-komp-primary {
        background: #2563eb;
        border: 1px solid #2563eb;
        color: #ffffff;
    }
    .btn-komp-primary:hover {
        background: #1d4ed8;
        border-color: #1d4ed8;
        color: #ffffff;
    }
    .btn-komp-excel {
        background: #10b981;
        border: 1px solid #10b981;
        color: #ffffff;
    }
    .btn-komp-excel:hover {
        background: #059669;
        border-color: #059669;
        color: #ffffff;
    }
    .btn-komp-excel-outline {
        background: #ffffff;
        border: 1px solid #10b981;
        color: #047857;
    }
    .btn-komp-excel-outline:hover {
        background: #ecfdf5;
        color: #065f46;
    }

    /* Stat Cards */
    .komp-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }
    .komp-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .komp-stat-icon {
        width: 38px;
        height: 38px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }
    .komp-stat-label {
        font-size: 11px;
        color: #64748b;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .komp-stat-value {
        font-size: 18px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
    }
    .komp-stat-value-sm {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
    }

    /* Filter panel */
    .komp-filter-label {
        font-size: 11.5px;
        font-weight: 600;
        color: #475569;
        margin-bottom: 4px;
        display: block;
    }
    .komp-input {
        border-radius: 8px !important;
        border: 1px solid #cbd5e1 !important;
        font-size: 13px !important;
        min-height: 36px;
    }
    .komp-input:focus {
        border-color: #2563eb !important;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.14) !important;
    }
    .komp-active-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 10px;
    }
    .komp-filter-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        border-radius: 999px;
        padding: 3px 10px;
        font-size: 11.5px;
        font-weight: 600;
    }

    /* Desktop table */
    .komp-table-wrap {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }
    .komp-table {
        width: 100%;
        min-width: 1180px;
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
    }
    .komp-table thead th {
        background: #f8fafc;
        color: #334155;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        border-bottom: 2px solid #cbd5e1;
        padding: 11px 10px;
        white-space: nowrap;
        vertical-align: middle;
    }
    .komp-table tbody td {
        padding: 10px;
        border-bottom: 1px solid #edf2f7;
        font-size: 12.5px;
        color: #1e293b;
        vertical-align: top;
    }
    .komp-table tbody tr:hover {
        background: #f8fafc;
    }
    .komp-badge-kat {
        display: inline-block;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        border-radius: 6px;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 600;
    }
    .komp-badge-sub {
        display: inline-block;
        background: #f0fdf4;
        color: #15803d;
        border: 1px solid #bbf7d0;
        border-radius: 6px;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 600;
        margin-top: 4px;
    }
    .komp-badge-lokal {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .komp-badge-import {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fde68a;
    }
    .komp-price-row {
        display: flex;
        flex-direction: column;
        gap: 3px;
        white-space: nowrap;
    }
    .komp-price-label {
        font-size: 10.5px;
        color: #64748b;
    }
    .komp-price-val {
        font-weight: 700;
        color: #0f172a;
        font-size: 12.5px;
    }
    .komp-link-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
        text-decoration: none !important;
        margin: 0 4px 4px 0;
    }
    .komp-link-ek {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }
    .komp-link-ek:hover {
        background: #dbeafe;
        color: #1e40af;
    }
    .komp-link-br {
        background: #faf5ff;
        color: #7e22ce;
        border: 1px solid #e9d5ff;
    }
    .komp-link-br:hover {
        background: #f3e8ff;
        color: #6b21a8;
    }

    /* Mobile Card List */
    .komp-mobile-card {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 13px;
        margin-bottom: 12px;
        background: #ffffff;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
    }
    .komp-mobile-meta {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        background: #f8fafc;
        border-radius: 8px;
        padding: 9px 10px;
        margin: 10px 0;
        font-size: 12px;
    }

    /* Clickable Category / Subcategory Selector */
    .komp-section-head {
        font-size: 13px;
        font-weight: 700;
        color: #1e3a8a;
        background: #eff6ff;
        border-left: 3px solid #2563eb;
        padding: 8px 12px;
        border-radius: 6px;
        margin: 14px 0 12px 0;
    }
    .komp-section-head:first-child {
        margin-top: 0;
    }
    .komp-chip-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
    }
    .komp-chip {
        appearance: none;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        border-radius: 8px;
        padding: 7px 11px;
        font-size: 12.5px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.14s ease;
        text-align: left;
        line-height: 1.25;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .komp-chip:hover {
        border-color: #60a5fa;
        background: #f8fafc;
        color: #1d4ed8;
    }
    .komp-chip.active {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
        font-weight: 600;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.25);
    }
    .komp-chip-sub-ind {
        font-size: 10px;
        opacity: 0.75;
    }
    .komp-sub-box {
        margin-top: 10px;
        padding: 12px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px dashed #93c5fd;
    }
    .komp-sub-box .komp-chip.active {
        background: #0f766e;
        border-color: #0f766e;
        box-shadow: 0 2px 6px rgba(15, 118, 110, 0.25);
    }
    .komp-radio-pair {
        display: flex;
        gap: 8px;
    }
    .komp-radio-btn {
        flex: 1;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        border-radius: 8px;
        padding: 8px 12px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        text-align: center;
        transition: all 0.15s ease;
    }
    .komp-radio-btn.active {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }
    .komp-auto-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 12px;
        font-size: 12px;
        color: #475569;
    }

    /* Pagination */
    .komp-pager {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-top: 12px;
        font-size: 12.5px;
        color: #475569;
    }

    @media (max-width: 767px) {
        .komp-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        .komp-stat-card {
            padding: 10px;
            gap: 9px;
        }
        .komp-stat-value {
            font-size: 16px;
        }
        .komp-toolbar-actions {
            width: 100%;
        }
        .komp-toolbar-actions .btn-komp {
            flex: 1 1 auto;
            justify-content: center;
        }
        .komp-chip {
            padding: 8px 10px;
            font-size: 12px;
        }
        .modal-dialog {
            margin: 0.45rem;
        }
    }
</style>

<div class="komp-wrap">
    <!-- Toolbar Utama -->
    <div class="komp-toolbar">
        <div>
            <button type="button" id="btn-open-create" class="btn btn-komp btn-komp-primary">
                <i class="fas fa-plus-circle"></i> Input Data Kompetitor
            </button>
        </div>
        <div class="komp-toolbar-actions">
            <button type="button" id="btn-export-filtered" class="btn btn-komp btn-komp-excel">
                <i class="fas fa-file-excel"></i> Export Hasil Filter (.xlsx)
                <span class="badge badge-light ml-1" id="badge-export-count"><?= (int)($stats['total_produk'] ?? 0) ?></span>
            </button>
            <button type="button" id="btn-export-all" class="btn btn-komp btn-komp-excel-outline">
                <i class="fas fa-download"></i> Export Semua (.xlsx)
            </button>
        </div>
    </div>

    <!-- Ringkasan Statistik -->
    <div class="komp-stats-grid">
        <div class="komp-stat-card">
            <div class="komp-stat-icon" style="background:#eff6ff;color:#2563eb;"><i class="fas fa-boxes"></i></div>
            <div>
                <div class="komp-stat-label">Total Produk</div>
                <div class="komp-stat-value" id="stat-total-produk"><?= (int)($stats['total_produk'] ?? 0) ?></div>
            </div>
        </div>
        <div class="komp-stat-card">
            <div class="komp-stat-icon" style="background:#f0fdf4;color:#16a34a;"><i class="fas fa-building"></i></div>
            <div>
                <div class="komp-stat-label">Perusahaan</div>
                <div class="komp-stat-value" id="stat-total-perusahaan"><?= (int)($stats['total_perusahaan'] ?? 0) ?></div>
            </div>
        </div>
        <div class="komp-stat-card">
            <div class="komp-stat-icon" style="background:#fef3c7;color:#d97706;"><i class="fas fa-tags"></i></div>
            <div>
                <div class="komp-stat-label">Brand</div>
                <div class="komp-stat-value" id="stat-total-brand"><?= (int)($stats['total_brand'] ?? 0) ?></div>
            </div>
        </div>
        <div class="komp-stat-card">
            <div class="komp-stat-icon" style="background:#f5f3ff;color:#7c3aed;"><i class="fas fa-clock"></i></div>
            <div>
                <div class="komp-stat-label">Update Terakhir</div>
                <div class="komp-stat-value-sm" id="stat-last-update">
                    <?= !empty($stats['last_update']) ? date('d/m/Y H:i', strtotime($stats['last_update'])) : '-' ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Pencarian & Filter -->
    <div class="komp-card">
        <div class="komp-card-body">
            <form id="form-filter-kompetitor" autocomplete="off">
                <div class="row align-items-end">
                    <div class="col-md-6 col-12 mb-2">
                        <label class="komp-filter-label" for="filter_q">Pencarian Cepat</label>
                        <div class="input-group">
                            <input type="text" id="filter_q" name="q" class="form-control komp-input" placeholder="Cari perusahaan, produk, brand, model, manufacturer, spesifikasi...">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-primary" style="border-radius:0 8px 8px 0;">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-2">
                        <label class="komp-filter-label" for="filter_kategori">Kategori Alat</label>
                        <select id="filter_kategori" name="kategori_alat" class="form-control komp-input">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($kategori_list as $kat): ?>
                                <option value="<?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($kat === 'Other' ? 'Other (Manual)' : $kat, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 col-6 mb-2 d-flex align-items-end" style="gap:6px;">
                        <button type="button" id="btn-toggle-adv-filter" class="btn btn-outline-secondary btn-block komp-input" style="font-weight:600;">
                            <i class="fas fa-sliders-h"></i> Filter Lanjutan
                        </button>
                    </div>
                </div>

                <div id="adv-filter-box" class="d-none mt-2 pt-2" style="border-top:1px dashed #cbd5e1;">
                    <div class="row">
                        <div class="col-md-3 col-sm-6 mb-2" id="wrap-filter-subkategori" style="display:none;">
                            <label class="komp-filter-label" for="filter_subkategori">Subkategori</label>
                            <select id="filter_subkategori" name="subkategori_alat" class="form-control komp-input">
                                <option value="">Semua Subkategori</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <label class="komp-filter-label" for="filter_perusahaan">Nama Perusahaan</label>
                            <input type="text" id="filter_perusahaan" name="nama_perusahaan" list="dl-perusahaan" class="form-control komp-input" placeholder="Filter perusahaan">
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <label class="komp-filter-label" for="filter_brand">Brand</label>
                            <input type="text" id="filter_brand" name="brand" list="dl-brand" class="form-control komp-input" placeholder="Filter brand">
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <label class="komp-filter-label" for="filter_model">Model / Tipe</label>
                            <input type="text" id="filter_model" name="model_tipe" class="form-control komp-input" placeholder="Filter model / tipe">
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <label class="komp-filter-label" for="filter_manufacturer">Manufacturer</label>
                            <input type="text" id="filter_manufacturer" name="manufacturer" list="dl-manufacturer" class="form-control komp-input" placeholder="Filter manufacturer">
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <label class="komp-filter-label" for="filter_lokal_import">Lokal / Import</label>
                            <select id="filter_lokal_import" name="lokal_import" class="form-control komp-input">
                                <option value="">Semua</option>
                                <option value="Lokal">Lokal</option>
                                <option value="Import">Import</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <label class="komp-filter-label" for="filter_harga_min">Harga Minimum (Rp)</label>
                            <input type="text" id="filter_harga_min" name="harga_min" class="form-control komp-input js-rupiah" inputmode="numeric" placeholder="cth: 10.000.000">
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <label class="komp-filter-label" for="filter_harga_max">Harga Maksimum (Rp)</label>
                            <input type="text" id="filter_harga_max" name="harga_max" class="form-control komp-input js-rupiah" inputmode="numeric" placeholder="cth: 500.000.000">
                        </div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-end mt-1" style="gap:8px;">
                        <button type="button" id="btn-reset-filter" class="btn btn-sm btn-light border" style="font-weight:600;border-radius:7px;padding:6px 14px;">
                            <i class="fas fa-undo"></i> Reset Filter
                        </button>
                        <button type="submit" class="btn btn-sm btn-primary" style="font-weight:600;border-radius:7px;padding:6px 16px;">
                            <i class="fas fa-filter"></i> Terapkan Filter
                        </button>
                    </div>
                </div>

                <div id="active-filter-badges" class="komp-active-badges d-none"></div>
            </form>
        </div>
    </div>

    <!-- Daftar Data Kompetitor -->
    <div class="komp-card">
        <div class="komp-card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2" style="gap:8px;">
                <div class="font-weight-bold text-dark" style="font-size:13.5px;">
                    Daftar Produk Kompetitor
                    <span class="badge badge-primary ml-1" id="lbl-result-count">0 data</span>
                </div>
                <div class="d-flex align-items-center" style="gap:6px;font-size:12.5px;">
                    <label for="page_size" class="mb-0 text-muted">Tampilkan</label>
                    <select id="page_size" class="form-control form-control-sm" style="width:72px;border-radius:7px;">
                        <option value="10">10</option>
                        <option value="25" selected>25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
            </div>

            <!-- Loading State -->
            <div id="komp-loading" class="text-center py-4 text-muted">
                <i class="fas fa-spinner fa-spin mr-1"></i> Memuat data kompetitor...
            </div>

            <!-- Empty State -->
            <div id="komp-empty" class="text-center py-5 d-none">
                <i class="fas fa-database fa-2x text-muted mb-2"></i>
                <div class="font-weight-bold text-dark">Belum ada data kompetitor yang cocok</div>
                <div class="text-muted small mb-3">Tambahkan data kompetitor baru atau ubah kriteria pencarian/filter Anda.</div>
                <button type="button" class="btn btn-sm btn-komp btn-komp-primary js-trigger-create">
                    <i class="fas fa-plus"></i> Input Data Kompetitor
                </button>
            </div>

            <div id="komp-data-wrap" class="d-none">
                <!-- Desktop Table -->
                <div id="komp-desktop-wrap" class="komp-table-wrap d-none d-md-block">
                    <table class="komp-table">
                        <thead>
                            <tr>
                                <th style="width:45px;text-align:center;">No</th>
                                <th>Perusahaan</th>
                                <th>Kategori &amp; Subkategori</th>
                                <th>Produk, Brand &amp; Model</th>
                                <th>Manufacturer &amp; Asal</th>
                                <th>Harga (E-Katalog / Reguler)</th>
                                <th>Dokumentasi &amp; Garansi</th>
                                <th>Penginput &amp; Update</th>
                                <th style="width:125px;text-align:center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="komp-table-body"></tbody>
                    </table>
                </div>

                <!-- Mobile Card View -->
                <div id="komp-mobile-wrap" class="d-md-none"></div>
            </div>

            <!-- Pagination -->
            <div id="komp-pager" class="komp-pager d-none">
                <div id="komp-pager-info"></div>
                <div class="btn-group btn-group-sm" id="komp-pager-btns"></div>
            </div>
        </div>
    </div>
</div>

<!-- Datalist Autocomplete -->
<datalist id="dl-perusahaan">
    <?php foreach (($suggestions['nama_perusahaan'] ?? []) as $item): ?>
        <option value="<?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?>"></option>
    <?php endforeach; ?>
</datalist>
<datalist id="dl-brand">
    <?php foreach (($suggestions['brand'] ?? []) as $item): ?>
        <option value="<?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?>"></option>
    <?php endforeach; ?>
</datalist>
<datalist id="dl-manufacturer">
    <?php foreach (($suggestions['manufacturer'] ?? []) as $item): ?>
        <option value="<?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?>"></option>
    <?php endforeach; ?>
</datalist>
<datalist id="dl-negara">
    <?php
    $negaraMerged = array_values(array_unique(array_merge($negara_suggestions ?? [], $suggestions['negara_asal'] ?? [])));
    foreach ($negaraMerged as $item):
    ?>
        <option value="<?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?>"></option>
    <?php endforeach; ?>
</datalist>

<!-- Modal Form Input / Edit Data Kompetitor -->
<div class="modal fade" id="modal-kompetitor-form" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content" style="border-radius:12px;overflow:hidden;border:none;">
            <div class="modal-header" style="background:#1e3a8a;color:#ffffff;padding:14px 18px;">
                <h5 class="modal-title font-weight-bold mb-0" id="form-modal-title" style="font-size:15px;">
                    <i class="fas fa-plus-circle mr-1"></i> Input Data Kompetitor
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup" style="opacity:0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="form-kompetitor" autocomplete="off">
                <input type="hidden" name="id" id="inp_id" value="">
                <input type="hidden" name="kategori_alat" id="inp_kategori_alat" value="">
                <input type="hidden" name="subkategori_alat" id="inp_subkategori_alat" value="">
                <input type="hidden" name="lokal_import" id="inp_lokal_import" value="Import">

                <div class="modal-body" style="padding:18px;max-height:74vh;overflow-y:auto;">
                    <!-- Section A -->
                    <div class="komp-section-head">A. Identitas Perusahaan dan Produk</div>

                    <div class="form-group mb-3">
                        <label class="komp-filter-label" for="inp_nama_perusahaan">1. Nama Perusahaan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_perusahaan" id="inp_nama_perusahaan" list="dl-perusahaan" class="form-control komp-input" maxlength="200" placeholder="Contoh: PT Medika Nusantara" required>
                    </div>

                    <div class="form-group mb-3">
                        <label class="komp-filter-label">2. Kategori Alat <span class="text-danger">*</span> <span class="text-muted font-weight-normal">(klik salah satu)</span></label>
                        <div class="komp-chip-grid" id="kategori-chip-grid" role="group" aria-label="Kategori Alat">
                            <?php foreach ($kategori_list as $kat):
                                $hasSub = isset($subkategori_map[$kat]);
                                $label  = ($kat === 'Other') ? 'Other (isi kategori secara manual)' : $kat;
                            ?>
                                <button type="button"
                                    class="komp-chip js-kat-chip"
                                    data-value="<?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8') ?>"
                                    aria-pressed="false">
                                    <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if ($hasSub): ?>
                                        <i class="fas fa-chevron-right komp-chip-sub-ind" title="Memiliki subkategori"></i>
                                    <?php endif; ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <!-- Input manual Kategori Other -->
                        <div id="wrap-kategori-lainnya" class="mt-2 d-none">
                            <input type="text" name="kategori_alat_lainnya" id="inp_kategori_alat_lainnya" class="form-control komp-input" maxlength="150" placeholder="Ketik kategori alat secara manual...">
                        </div>

                        <!-- Subkategori dinamis -->
                        <div id="wrap-subkategori" class="komp-sub-box d-none">
                            <label class="komp-filter-label mb-2" id="lbl-subkategori">Subkategori <span class="text-danger">*</span> <span class="text-muted font-weight-normal">(pilih satu)</span></label>
                            <div class="komp-chip-grid" id="subkategori-chip-grid" role="group" aria-label="Subkategori Alat"></div>
                            <div id="wrap-subkategori-lainnya" class="mt-2 d-none">
                                <input type="text" name="subkategori_alat_lainnya" id="inp_subkategori_alat_lainnya" class="form-control komp-input" maxlength="150" placeholder="Ketik jenis subkategori produk secara manual...">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="komp-filter-label" for="inp_nama_produk">3. Nama Produk <span class="text-danger">*</span></label>
                            <input type="text" name="nama_produk" id="inp_nama_produk" class="form-control komp-input" maxlength="200" placeholder="Contoh: Digital X-Ray System 500mA" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="komp-filter-label" for="inp_brand">4. Brand <span class="text-danger">*</span></label>
                            <input type="text" name="brand" id="inp_brand" list="dl-brand" class="form-control komp-input" maxlength="150" placeholder="Contoh: Mindray / Philips / GE" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="komp-filter-label" for="inp_model_tipe">5. Model / Tipe</label>
                            <input type="text" name="model_tipe" id="inp_model_tipe" class="form-control komp-input" maxlength="150" placeholder="Contoh: DigiEye 760">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="komp-filter-label" for="inp_manufacturer">6. Manufacturer</label>
                            <input type="text" name="manufacturer" id="inp_manufacturer" list="dl-manufacturer" class="form-control komp-input" maxlength="180" placeholder="Nama pabrikan / prinsipal">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="komp-filter-label" for="inp_negara_asal">7. Negara Asal</label>
                            <input type="text" name="negara_asal" id="inp_negara_asal" list="dl-negara" class="form-control komp-input" maxlength="100" placeholder="Pilih atau ketik negara asal">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="komp-filter-label">8. Lokal / Import <span class="text-danger">*</span></label>
                            <div class="komp-radio-pair" role="group" aria-label="Lokal atau Import">
                                <button type="button" class="komp-radio-btn js-lokal-btn" data-value="Lokal">Lokal</button>
                                <button type="button" class="komp-radio-btn js-lokal-btn active" data-value="Import">Import</button>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="komp-filter-label" for="inp_spesifikasi">9. Spesifikasi</label>
                        <textarea name="spesifikasi" id="inp_spesifikasi" rows="3" class="form-control komp-input" placeholder="Tuliskan ringkasan spesifikasi teknis produk..."></textarea>
                    </div>

                    <!-- Section B -->
                    <div class="komp-section-head">B. Data Harga dan Dokumentasi</div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="komp-filter-label" for="inp_harga_ekatalog">1. Harga E-Katalog</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text" style="border-radius:8px 0 0 8px;font-size:12.5px;font-weight:600;">Rp</span>
                                </div>
                                <input type="text" name="harga_ekatalog" id="inp_harga_ekatalog" class="form-control komp-input js-rupiah" style="border-radius:0 8px 8px 0 !important;" inputmode="numeric" placeholder="0">
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="komp-filter-label" for="inp_harga_reguler">2. Harga Reguler / Pricelist</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text" style="border-radius:8px 0 0 8px;font-size:12.5px;font-weight:600;">Rp</span>
                                </div>
                                <input type="text" name="harga_reguler" id="inp_harga_reguler" class="form-control komp-input js-rupiah" style="border-radius:0 8px 8px 0 !important;" inputmode="numeric" placeholder="0">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="komp-filter-label" for="inp_link_ekatalog">3. Link E-Katalog</label>
                            <input type="text" inputmode="url" name="link_ekatalog" id="inp_link_ekatalog" class="form-control komp-input" maxlength="500" placeholder="https://e-katalog.lkpp.go.id/...">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="komp-filter-label" for="inp_link_brosur">4. Link Brosur Produk</label>
                            <input type="text" inputmode="url" name="link_brosur" id="inp_link_brosur" class="form-control komp-input" maxlength="500" placeholder="https://drive.google.com/... atau tautan brosur">
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="komp-filter-label" for="inp_garansi_produk">5. Garansi Produk</label>
                        <input type="text" name="garansi_produk" id="inp_garansi_produk" class="form-control komp-input" maxlength="150" placeholder="Contoh: 1 tahun">
                    </div>

                    <div class="form-group mb-3">
                        <label class="komp-filter-label" for="inp_keterangan_tambahan">6. Keterangan Tambahan</label>
                        <textarea name="keterangan_tambahan" id="inp_keterangan_tambahan" rows="2" class="form-control komp-input" placeholder="Catatan tambahan, keunggulan, kondisi penawaran, dll..."></textarea>
                    </div>

                    <!-- Section C -->
                    <div class="komp-section-head">C. Informasi Otomatis Sistem</div>
                    <div class="komp-auto-box">
                        <div class="row">
                            <div class="col-md-4 col-12 mb-1 mb-md-0">
                                <div class="text-muted" style="font-size:11px;">Nama Penginput</div>
                                <strong id="auto_penginput"><?= htmlspecialchars($current_user_name, ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                            <div class="col-md-4 col-6">
                                <div class="text-muted" style="font-size:11px;">Tanggal Input</div>
                                <strong id="auto_tgl_input">Otomatis saat disimpan</strong>
                            </div>
                            <div class="col-md-4 col-6">
                                <div class="text-muted" style="font-size:11px;">Update Terakhir</div>
                                <strong id="auto_tgl_update">Otomatis saat disimpan</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer" style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:12px 18px;">
                    <button type="button" class="btn btn-light border" data-dismiss="modal" style="border-radius:8px;font-weight:600;">Batal</button>
                    <button type="submit" id="btn-submit-kompetitor" class="btn btn-komp btn-komp-primary">
                        <i class="fas fa-save"></i> Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail Data Kompetitor -->
<div class="modal fade" id="modal-kompetitor-detail" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content" style="border-radius:12px;overflow:hidden;border:none;">
            <div class="modal-header" style="background:#0f172a;color:#ffffff;padding:14px 18px;">
                <h5 class="modal-title font-weight-bold mb-0" style="font-size:15px;">
                    <i class="fas fa-info-circle mr-1"></i> Detail Produk Kompetitor
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="detail-kompetitor-body" style="padding:18px;max-height:74vh;overflow-y:auto;"></div>
            <div class="modal-footer" style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:12px 18px;">
                <button type="button" class="btn btn-light border" data-dismiss="modal" style="border-radius:8px;font-weight:600;">Tutup</button>
                <button type="button" id="btn-detail-edit" class="btn btn-komp btn-komp-primary d-none">
                    <i class="fas fa-edit"></i> Edit Data
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const BASE_URL = '<?= base_url('kompetitor') ?>';
    const SUBKATEGORI_MAP = <?= json_encode($subkategori_map) ?>;
    const CURRENT_USER_NAME = <?= json_encode($current_user_name) ?>;

    let allRows = [];
    let currentPage = 1;
    let pageSize = 25;
    let activeDetailRow = null;

    function escHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function isSafeUrl(url) {
        return typeof url === 'string' && /^https?:\/\//i.test(url.trim());
    }

    function formatRupiah(val) {
        if (val === null || val === undefined || val === '' || isNaN(Number(val))) return '-';
        const num = Math.round(Number(val));
        return 'Rp ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function formatRupiahInput(val) {
        if (val === null || val === undefined || val === '') return '';
        const digits = String(val).replace(/[^\d]/g, '');
        if (!digits) return '';
        return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    // Format input Rupiah saat diketik
    $(document).on('input', '.js-rupiah', function () {
        const formatted = formatRupiahInput($(this).val());
        $(this).val(formatted);
    });

    // Toggle Filter Lanjutan
    $('#btn-toggle-adv-filter').on('click', function () {
        $('#adv-filter-box').toggleClass('d-none');
    });

    // Sinkronisasi dropdown Subkategori pada panel filter
    function syncFilterSubkategori() {
        const kat = $('#filter_kategori').val();
        const subs = SUBKATEGORI_MAP[kat] || null;
        const $wrap = $('#wrap-filter-subkategori');
        const $sel = $('#filter_subkategori');

        if (subs && subs.length) {
            let html = '<option value="">Semua Subkategori</option>';
            subs.forEach(function (s) {
                const lbl = (s === 'Other') ? 'Other (ketik sendiri)' : s;
                html += '<option value="' + escHtml(s) + '">' + escHtml(lbl) + '</option>';
            });
            $sel.html(html);
            $wrap.show();
            $('#adv-filter-box').removeClass('d-none');
        } else {
            $sel.html('<option value="">Semua Subkategori</option>').val('');
            $wrap.hide();
        }
    }

    $('#filter_kategori').on('change', function () {
        syncFilterSubkategori();
        loadData();
    });

    function getFilterParams() {
        return {
            q: ($('#filter_q').val() || '').trim(),
            nama_perusahaan: ($('#filter_perusahaan').val() || '').trim(),
            kategori_alat: ($('#filter_kategori').val() || '').trim(),
            subkategori_alat: ($('#filter_subkategori').val() || '').trim(),
            brand: ($('#filter_brand').val() || '').trim(),
            model_tipe: ($('#filter_model').val() || '').trim(),
            manufacturer: ($('#filter_manufacturer').val() || '').trim(),
            lokal_import: ($('#filter_lokal_import').val() || '').trim(),
            harga_min: ($('#filter_harga_min').val() || '').replace(/[^\d]/g, ''),
            harga_max: ($('#filter_harga_max').val() || '').replace(/[^\d]/g, '')
        };
    }

    function renderActiveFilterBadges(params) {
        const labels = {
            q: 'Cari',
            nama_perusahaan: 'Perusahaan',
            kategori_alat: 'Kategori',
            subkategori_alat: 'Subkategori',
            brand: 'Brand',
            model_tipe: 'Model',
            manufacturer: 'Manufacturer',
            lokal_import: 'Asal'
        };
        const badges = [];
        Object.keys(labels).forEach(function (k) {
            if (params[k]) {
                badges.push('<span class="komp-filter-pill">' + escHtml(labels[k]) + ': ' + escHtml(params[k]) + '</span>');
            }
        });
        if (params.harga_min || params.harga_max) {
            const minT = params.harga_min ? formatRupiah(params.harga_min) : 'Rp 0';
            const maxT = params.harga_max ? formatRupiah(params.harga_max) : 'Tanpa batas';
            badges.push('<span class="komp-filter-pill">Harga: ' + escHtml(minT + ' - ' + maxT) + '</span>');
        }
        const $box = $('#active-filter-badges');
        if (badges.length) {
            $box.html(badges.join('')).removeClass('d-none');
        } else {
            $box.html('').addClass('d-none');
        }
    }

    function updateDatalists(suggestions) {
        if (!suggestions) return;
        const map = {
            '#dl-perusahaan': suggestions.nama_perusahaan || [],
            '#dl-brand': suggestions.brand || [],
            '#dl-manufacturer': suggestions.manufacturer || []
        };
        Object.keys(map).forEach(function (sel) {
            const opts = map[sel].map(function (v) {
                return '<option value="' + escHtml(v) + '"></option>';
            }).join('');
            $(sel).html(opts);
        });
    }

    function loadData() {
        const params = getFilterParams();
        renderActiveFilterBadges(params);

        $('#komp-loading').removeClass('d-none');
        $('#komp-empty').addClass('d-none');
        $('#komp-data-wrap').addClass('d-none');
        $('#komp-mobile-wrap').empty();
        $('#komp-pager').addClass('d-none');

        $.ajax({
            url: BASE_URL + '/list_json',
            type: 'GET',
            data: params,
            dataType: 'json',
            success: function (res) {
                $('#komp-loading').addClass('d-none');
                if (!res || res.status !== 'ok') {
                    Swal.fire('Gagal', (res && res.msg) ? res.msg : 'Gagal memuat data.', 'error');
                    return;
                }
                allRows = res.rows || [];
                currentPage = 1;

                if (res.stats) {
                    $('#stat-total-produk').text(res.stats.total_produk || 0);
                    $('#stat-total-perusahaan').text(res.stats.total_perusahaan || 0);
                    $('#stat-total-brand').text(res.stats.total_brand || 0);
                    $('#stat-last-update').text(res.stats.last_update_fmt || '-');
                }
                updateDatalists(res.suggestions);
                $('#lbl-result-count').text(allRows.length + ' data');
                $('#badge-export-count').text(allRows.length);

                renderRows();
            },
            error: function (xhr) {
                $('#komp-loading').addClass('d-none');
                const msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Terjadi kesalahan saat mengambil data.';
                Swal.fire('Gagal', msg, 'error');
            }
        });
    }

    function renderDocLinks(row) {
        let html = '';
        if (isSafeUrl(row.link_ekatalog)) {
            html += '<a href="' + escHtml(row.link_ekatalog) + '" target="_blank" rel="noopener noreferrer" class="komp-link-pill komp-link-ek"><i class="fas fa-external-link-alt"></i> E-Katalog</a>';
        }
        if (isSafeUrl(row.link_brosur)) {
            html += '<a href="' + escHtml(row.link_brosur) + '" target="_blank" rel="noopener noreferrer" class="komp-link-pill komp-link-br"><i class="fas fa-file-pdf"></i> Brosur</a>';
        }
        return html || '<span class="text-muted small">-</span>';
    }

    function renderRows() {
        const total = allRows.length;
        if (total === 0) {
            $('#komp-empty').removeClass('d-none');
            $('#komp-data-wrap').addClass('d-none');
            $('#komp-mobile-wrap').empty();
            $('#komp-pager').addClass('d-none');
            return;
        }

        $('#komp-empty').addClass('d-none');
        $('#komp-data-wrap').removeClass('d-none');

        const totalPages = Math.max(1, Math.ceil(total / pageSize));
        if (currentPage > totalPages) currentPage = totalPages;
        const startIdx = (currentPage - 1) * pageSize;
        const slice = allRows.slice(startIdx, startIdx + pageSize);

        let desktopHtml = '';
        let mobileHtml = '';

        slice.forEach(function (r, idx) {
            const no = startIdx + idx + 1;
            const lokalClass = (r.lokal_import === 'Lokal') ? 'komp-badge-lokal' : 'komp-badge-import';
            const katBadge = '<span class="komp-badge-kat">' + escHtml(r.kategori_display) + '</span>';
            const subBadge = r.subkategori_display
                ? '<div><span class="komp-badge-sub">' + escHtml(r.subkategori_display) + '</span></div>'
                : '';

            const aksiBtns =
                '<button type="button" class="btn btn-xs btn-outline-info js-btn-detail" data-id="' + r.id + '" title="Detail"><i class="fas fa-eye"></i></button> ' +
                (r.can_manage
                    ? '<button type="button" class="btn btn-xs btn-outline-primary js-btn-edit" data-id="' + r.id + '" title="Edit"><i class="fas fa-edit"></i></button> ' +
                      '<button type="button" class="btn btn-xs btn-outline-danger js-btn-delete" data-id="' + r.id + '" title="Hapus"><i class="fas fa-trash"></i></button>'
                    : '');

            desktopHtml += '<tr>' +
                '<td class="text-center font-weight-bold text-muted">' + no + '</td>' +
                '<td><div class="font-weight-bold text-dark">' + escHtml(r.nama_perusahaan) + '</div></td>' +
                '<td>' + katBadge + subBadge + '</td>' +
                '<td>' +
                    '<div class="font-weight-bold text-dark">' + escHtml(r.nama_produk) + '</div>' +
                    '<div class="small text-muted">Brand: <strong class="text-dark">' + escHtml(r.brand) + '</strong>' +
                    (r.model_tipe ? ' &bull; Model: ' + escHtml(r.model_tipe) : '') + '</div>' +
                '</td>' +
                '<td>' +
                    '<div>' + escHtml(r.manufacturer || '-') + '</div>' +
                    '<div class="mt-1">' +
                        '<span class="badge ' + lokalClass + '" style="font-size:10.5px;">' + escHtml(r.lokal_import) + '</span> ' +
                        (r.negara_asal ? '<span class="small text-muted">' + escHtml(r.negara_asal) + '</span>' : '') +
                    '</div>' +
                '</td>' +
                '<td>' +
                    '<div class="komp-price-row">' +
                        '<div><span class="komp-price-label">E-Katalog:</span> <span class="komp-price-val">' + escHtml(formatRupiah(r.harga_ekatalog)) + '</span></div>' +
                        '<div><span class="komp-price-label">Reguler:</span> <span class="komp-price-val">' + escHtml(formatRupiah(r.harga_reguler)) + '</span></div>' +
                    '</div>' +
                '</td>' +
                '<td>' +
                    '<div>' + renderDocLinks(r) + '</div>' +
                    (r.garansi_produk ? '<div class="small text-muted mt-1"><i class="fas fa-shield-alt"></i> ' + escHtml(r.garansi_produk) + '</div>' : '') +
                '</td>' +
                '<td>' +
                    '<div class="font-weight-bold" style="font-size:12px;">' + escHtml(r.created_by_name) + '</div>' +
                    '<div class="small text-muted" title="Tanggal Input">In: ' + escHtml(r.created_at_fmt) + '</div>' +
                    '<div class="small text-muted" title="Update Terakhir">Upd: ' + escHtml(r.updated_at_fmt) + '</div>' +
                '</td>' +
                '<td class="text-center" style="white-space:nowrap;">' + aksiBtns + '</td>' +
            '</tr>';

            // Mobile Card
            mobileHtml += '<div class="komp-mobile-card">' +
                '<div class="d-flex justify-content-between align-items-start" style="gap:8px;">' +
                    '<div>' +
                        '<div class="font-weight-bold text-dark" style="font-size:14px;">' + escHtml(r.nama_produk) + '</div>' +
                        '<div class="small text-primary font-weight-bold">' + escHtml(r.nama_perusahaan) + '</div>' +
                    '</div>' +
                    '<span class="badge ' + lokalClass + '">' + escHtml(r.lokal_import) + '</span>' +
                '</div>' +
                '<div class="mt-2">' + katBadge + ' ' + (r.subkategori_display ? '<span class="komp-badge-sub">' + escHtml(r.subkategori_display) + '</span>' : '') + '</div>' +
                '<div class="komp-mobile-meta">' +
                    '<div><div class="komp-price-label">Brand / Model</div><div class="font-weight-bold">' + escHtml(r.brand) + (r.model_tipe ? ' / ' + escHtml(r.model_tipe) : '') + '</div></div>' +
                    '<div><div class="komp-price-label">Manufacturer</div><div class="font-weight-bold">' + escHtml(r.manufacturer || '-') + (r.negara_asal ? ' (' + escHtml(r.negara_asal) + ')' : '') + '</div></div>' +
                    '<div><div class="komp-price-label">Harga E-Katalog</div><div class="komp-price-val">' + escHtml(formatRupiah(r.harga_ekatalog)) + '</div></div>' +
                    '<div><div class="komp-price-label">Harga Reguler</div><div class="komp-price-val">' + escHtml(formatRupiah(r.harga_reguler)) + '</div></div>' +
                '</div>' +
                '<div class="mb-2">' + renderDocLinks(r) + '</div>' +
                '<div class="d-flex justify-content-between align-items-center pt-2" style="border-top:1px solid #f1f5f9;gap:6px;">' +
                    '<div class="small text-muted">' + escHtml(r.created_by_name) + ' &bull; ' + escHtml(r.updated_at_fmt) + '</div>' +
                    '<div style="white-space:nowrap;">' + aksiBtns + '</div>' +
                '</div>' +
            '</div>';
        });

        $('#komp-table-body').html(desktopHtml);
        $('#komp-mobile-wrap').html(mobileHtml);

        // Render pagination
        const endIdx = Math.min(total, startIdx + pageSize);
        $('#komp-pager-info').text('Menampilkan ' + (startIdx + 1) + ' - ' + endIdx + ' dari ' + total + ' data');

        let pagerHtml = '<button type="button" class="btn btn-outline-secondary js-page-btn" data-page="' + (currentPage - 1) + '"' + (currentPage <= 1 ? ' disabled' : '') + '>&laquo; Prev</button>';
        pagerHtml += '<button type="button" class="btn btn-light border" disabled>Hal ' + currentPage + ' / ' + totalPages + '</button>';
        pagerHtml += '<button type="button" class="btn btn-outline-secondary js-page-btn" data-page="' + (currentPage + 1) + '"' + (currentPage >= totalPages ? ' disabled' : '') + '>Next &raquo;</button>';
        $('#komp-pager-btns').html(pagerHtml);
        $('#komp-pager').removeClass('d-none');
    }

    $(document).on('click', '.js-page-btn', function () {
        const p = parseInt($(this).data('page'), 10);
        if (!isNaN(p) && p >= 1) {
            currentPage = p;
            renderRows();
        }
    });

    $('#page_size').on('change', function () {
        pageSize = parseInt($(this).val(), 10) || 25;
        currentPage = 1;
        renderRows();
    });

    // Submit & Reset Filter
    $('#form-filter-kompetitor').on('submit', function (e) {
        e.preventDefault();
        loadData();
    });

    $('#btn-reset-filter').on('click', function () {
        $('#form-filter-kompetitor')[0].reset();
        syncFilterSubkategori();
        loadData();
    });

    // Export Excel (.xlsx)
    $('#btn-export-filtered').on('click', function () {
        const params = getFilterParams();
        params.mode = 'filtered';
        window.location.href = BASE_URL + '/export_excel?' + $.param(params);
    });

    $('#btn-export-all').on('click', function () {
        window.location.href = BASE_URL + '/export_excel?mode=all';
    });

    // =========================================================================
    // FORM LOGIC: Kategori & Subkategori Interaktif + Other (ketik sendiri)
    // =========================================================================
    function selectKategori(katValue, prefillSub, prefillSubOther) {
        $('#inp_kategori_alat').val(katValue || '');
        $('.js-kat-chip').each(function () {
            const active = ($(this).data('value') === katValue);
            $(this).toggleClass('active', active).attr('aria-pressed', active ? 'true' : 'false');
        });

        // Kategori Other manual input
        if (katValue === 'Other') {
            $('#wrap-kategori-lainnya').removeClass('d-none');
            if (!prefillSub) {
                setTimeout(function () { $('#inp_kategori_alat_lainnya').focus(); }, 60);
            }
        } else {
            $('#wrap-kategori-lainnya').addClass('d-none');
            $('#inp_kategori_alat_lainnya').val('');
        }

        // Subkategori dinamis (Radiation Protection, Accessories Radiologi, Radiation Measurement)
        const subs = SUBKATEGORI_MAP[katValue] || null;
        if (subs && subs.length) {
            $('#lbl-subkategori').html('Subkategori ' + escHtml(katValue) + ' <span class="text-danger">*</span> <span class="text-muted font-weight-normal">(pilih satu)</span>');
            let html = '';
            subs.forEach(function (subVal) {
                const subLabel = (subVal === 'Other') ? 'Other (ketik sendiri)' : subVal;
                html += '<button type="button" class="komp-chip js-sub-chip" data-value="' + escHtml(subVal) + '" aria-pressed="false">' + escHtml(subLabel) + '</button>';
            });
            $('#subkategori-chip-grid').html(html);
            $('#wrap-subkategori').removeClass('d-none');

            if (prefillSub) {
                selectSubkategori(prefillSub, prefillSubOther || '');
            } else {
                selectSubkategori('', '');
            }
        } else {
            $('#wrap-subkategori').addClass('d-none');
            $('#subkategori-chip-grid').empty();
            $('#inp_subkategori_alat').val('');
            $('#wrap-subkategori-lainnya').addClass('d-none');
            $('#inp_subkategori_alat_lainnya').val('');
        }
    }

    function selectSubkategori(subValue, manualText) {
        $('#inp_subkategori_alat').val(subValue || '');
        $('.js-sub-chip').each(function () {
            const active = ($(this).data('value') === subValue);
            $(this).toggleClass('active', active).attr('aria-pressed', active ? 'true' : 'false');
        });

        if (subValue === 'Other') {
            $('#wrap-subkategori-lainnya').removeClass('d-none');
            if (manualText !== undefined) {
                $('#inp_subkategori_alat_lainnya').val(manualText);
            }
            if (!manualText) {
                setTimeout(function () { $('#inp_subkategori_alat_lainnya').focus(); }, 60);
            }
        } else {
            $('#wrap-subkategori-lainnya').addClass('d-none');
            $('#inp_subkategori_alat_lainnya').val('');
        }
    }

    function selectLokalImport(val) {
        const chosen = (val === 'Lokal') ? 'Lokal' : 'Import';
        $('#inp_lokal_import').val(chosen);
        $('.js-lokal-btn').each(function () {
            $(this).toggleClass('active', $(this).data('value') === chosen);
        });
    }

    $(document).on('click', '.js-kat-chip', function () {
        selectKategori($(this).data('value'));
    });

    $(document).on('click', '.js-sub-chip', function () {
        selectSubkategori($(this).data('value'));
    });

    $(document).on('click', '.js-lokal-btn', function () {
        selectLokalImport($(this).data('value'));
    });

    function openCreateModal() {
        $('#form-kompetitor')[0].reset();
        $('#inp_id').val('');
        selectKategori('');
        selectLokalImport('Import');
        $('#form-modal-title').html('<i class="fas fa-plus-circle mr-1"></i> Input Data Kompetitor');
        $('#btn-submit-kompetitor').html('<i class="fas fa-save"></i> Simpan Data');
        $('#auto_penginput').text(CURRENT_USER_NAME);
        $('#auto_tgl_input').text('Otomatis saat disimpan');
        $('#auto_tgl_update').text('Otomatis saat disimpan');
        $('#modal-kompetitor-form').modal('show');
    }

    function openEditModal(row) {
        $('#form-kompetitor')[0].reset();
        $('#inp_id').val(row.id);
        $('#inp_nama_perusahaan').val(row.nama_perusahaan);
        selectKategori(row.kategori_alat, row.subkategori_alat, row.subkategori_alat_lainnya);
        if (row.kategori_alat === 'Other') {
            $('#inp_kategori_alat_lainnya').val(row.kategori_alat_lainnya || '');
        }
        $('#inp_nama_produk').val(row.nama_produk);
        $('#inp_brand').val(row.brand);
        $('#inp_model_tipe').val(row.model_tipe || '');
        $('#inp_manufacturer').val(row.manufacturer || '');
        $('#inp_negara_asal').val(row.negara_asal || '');
        selectLokalImport(row.lokal_import);
        $('#inp_spesifikasi').val(row.spesifikasi || '');
        $('#inp_harga_ekatalog').val(row.harga_ekatalog !== null ? formatRupiahInput(Math.round(row.harga_ekatalog)) : '');
        $('#inp_harga_reguler').val(row.harga_reguler !== null ? formatRupiahInput(Math.round(row.harga_reguler)) : '');
        $('#inp_link_ekatalog').val(row.link_ekatalog || '');
        $('#inp_link_brosur').val(row.link_brosur || '');
        $('#inp_garansi_produk').val(row.garansi_produk || '');
        $('#inp_keterangan_tambahan').val(row.keterangan_tambahan || '');

        $('#auto_penginput').text(row.created_by_name || CURRENT_USER_NAME);
        $('#auto_tgl_input').text(row.created_at_fmt || '-');
        $('#auto_tgl_update').text('Akan diperbarui otomatis');

        $('#form-modal-title').html('<i class="fas fa-edit mr-1"></i> Edit Data Kompetitor');
        $('#btn-submit-kompetitor').html('<i class="fas fa-save"></i> Simpan Perubahan');
        $('#modal-kompetitor-form').modal('show');
    }

    function findRowById(id) {
        const numId = parseInt(id, 10);
        return allRows.find(function (r) { return r.id === numId; }) || null;
    }

    $('#btn-open-create, .js-trigger-create').on('click', openCreateModal);

    $(document).on('click', '.js-btn-edit', function () {
        const row = findRowById($(this).data('id'));
        if (row) openEditModal(row);
    });

    $(document).on('click', '.js-btn-detail', function () {
        const row = findRowById($(this).data('id'));
        if (!row) return;
        activeDetailRow = row;

        const bodyHtml =
            '<div class="komp-section-head">A. Identitas Perusahaan dan Produk</div>' +
            '<table class="table table-sm table-bordered mb-3" style="font-size:13px;">' +
                '<tr><th style="width:34%;background:#f8fafc;">Nama Perusahaan</th><td class="font-weight-bold">' + escHtml(row.nama_perusahaan) + '</td></tr>' +
                '<tr><th style="background:#f8fafc;">Kategori Alat</th><td><span class="komp-badge-kat">' + escHtml(row.kategori_display) + '</span>' + (row.kategori_alat === 'Other' ? ' <small class="text-muted">(Other)</small>' : '') + '</td></tr>' +
                (row.subkategori_display ? '<tr><th style="background:#f8fafc;">Subkategori</th><td><span class="komp-badge-sub">' + escHtml(row.subkategori_display) + '</span>' + (row.subkategori_alat === 'Other' ? ' <small class="text-muted">(Other)</small>' : '') + '</td></tr>' : '') +
                '<tr><th style="background:#f8fafc;">Nama Produk</th><td class="font-weight-bold">' + escHtml(row.nama_produk) + '</td></tr>' +
                '<tr><th style="background:#f8fafc;">Brand</th><td>' + escHtml(row.brand) + '</td></tr>' +
                '<tr><th style="background:#f8fafc;">Model / Tipe</th><td>' + escHtml(row.model_tipe || '-') + '</td></tr>' +
                '<tr><th style="background:#f8fafc;">Manufacturer</th><td>' + escHtml(row.manufacturer || '-') + '</td></tr>' +
                '<tr><th style="background:#f8fafc;">Negara Asal</th><td>' + escHtml(row.negara_asal || '-') + '</td></tr>' +
                '<tr><th style="background:#f8fafc;">Lokal / Import</th><td>' + escHtml(row.lokal_import) + '</td></tr>' +
                '<tr><th style="background:#f8fafc;">Spesifikasi</th><td style="white-space:pre-wrap;">' + escHtml(row.spesifikasi || '-') + '</td></tr>' +
            '</table>' +
            '<div class="komp-section-head">B. Data Harga dan Dokumentasi</div>' +
            '<table class="table table-sm table-bordered mb-3" style="font-size:13px;">' +
                '<tr><th style="width:34%;background:#f8fafc;">Harga E-Katalog</th><td class="font-weight-bold">' + escHtml(formatRupiah(row.harga_ekatalog)) + '</td></tr>' +
                '<tr><th style="background:#f8fafc;">Harga Reguler / Pricelist</th><td class="font-weight-bold">' + escHtml(formatRupiah(row.harga_reguler)) + '</td></tr>' +
                '<tr><th style="background:#f8fafc;">Link E-Katalog</th><td>' + (isSafeUrl(row.link_ekatalog) ? '<a href="' + escHtml(row.link_ekatalog) + '" target="_blank" rel="noopener noreferrer">' + escHtml(row.link_ekatalog) + '</a>' : '-') + '</td></tr>' +
                '<tr><th style="background:#f8fafc;">Link Brosur Produk</th><td>' + (isSafeUrl(row.link_brosur) ? '<a href="' + escHtml(row.link_brosur) + '" target="_blank" rel="noopener noreferrer">' + escHtml(row.link_brosur) + '</a>' : '-') + '</td></tr>' +
                '<tr><th style="background:#f8fafc;">Garansi Produk</th><td>' + escHtml(row.garansi_produk || '-') + '</td></tr>' +
                '<tr><th style="background:#f8fafc;">Keterangan Tambahan</th><td style="white-space:pre-wrap;">' + escHtml(row.keterangan_tambahan || '-') + '</td></tr>' +
            '</table>' +
            '<div class="komp-section-head">C. Informasi Otomatis Sistem</div>' +
            '<table class="table table-sm table-bordered mb-0" style="font-size:13px;">' +
                '<tr><th style="width:34%;background:#f8fafc;">Nama Penginput</th><td>' + escHtml(row.created_by_name) + '</td></tr>' +
                '<tr><th style="background:#f8fafc;">Tanggal Input</th><td>' + escHtml(row.created_at_fmt) + '</td></tr>' +
                '<tr><th style="background:#f8fafc;">Tanggal Update Terakhir</th><td>' + escHtml(row.updated_at_fmt) + (row.updated_by_name ? ' <small class="text-muted">(' + escHtml(row.updated_by_name) + ')</small>' : '') + '</td></tr>' +
            '</table>';

        $('#detail-kompetitor-body').html(bodyHtml);
        $('#btn-detail-edit').toggleClass('d-none', !row.can_manage);
        $('#modal-kompetitor-detail').modal('show');
    });

    $('#btn-detail-edit').on('click', function () {
        if (!activeDetailRow) return;
        $('#modal-kompetitor-detail').modal('hide');
        openEditModal(activeDetailRow);
    });

    // Simpan (Create / Update)
    $('#form-kompetitor').on('submit', function (e) {
        e.preventDefault();

        const kat = $('#inp_kategori_alat').val();
        if (!kat) {
            Swal.fire('Periksa Form', 'Silakan klik salah satu pilihan Kategori Alat.', 'warning');
            return;
        }
        if (kat === 'Other' && !$('#inp_kategori_alat_lainnya').val().trim()) {
            Swal.fire('Periksa Form', 'Silakan ketik Kategori Alat secara manual.', 'warning');
            $('#inp_kategori_alat_lainnya').focus();
            return;
        }
        if (SUBKATEGORI_MAP[kat]) {
            const sub = $('#inp_subkategori_alat').val();
            if (!sub) {
                Swal.fire('Periksa Form', 'Silakan pilih satu Subkategori untuk ' + kat + '.', 'warning');
                return;
            }
            if (sub === 'Other' && !$('#inp_subkategori_alat_lainnya').val().trim()) {
                Swal.fire('Periksa Form', 'Silakan ketik Subkategori secara manual.', 'warning');
                $('#inp_subkategori_alat_lainnya').focus();
                return;
            }
        }

        const $btn = $('#btn-submit-kompetitor');
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: BASE_URL + '/save',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (res) {
                $btn.prop('disabled', false).html(origHtml);
                if (res && res.status === 'ok') {
                    $('#modal-kompetitor-form').modal('hide');
                    Swal.fire({
                        title: 'Berhasil',
                        text: res.msg || 'Data berhasil disimpan.',
                        icon: 'success',
                        timer: 1800,
                        showConfirmButton: false
                    });
                    loadData();
                } else {
                    Swal.fire('Gagal', (res && res.msg) ? res.msg : 'Gagal menyimpan data.', 'error');
                }
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html(origHtml);
                const msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Terjadi kesalahan saat menyimpan data.';
                Swal.fire('Gagal', msg, 'error');
            }
        });
    });

    // Hapus Data
    $(document).on('click', '.js-btn-delete', function () {
        const row = findRowById($(this).data('id'));
        if (!row) return;

        Swal.fire({
            title: 'Hapus Data Kompetitor?',
            html: 'Data <strong>' + escHtml(row.nama_produk) + '</strong> (' + escHtml(row.nama_perusahaan) + ') akan dihapus dari daftar.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!(result.isConfirmed || result.value)) return;
            $.ajax({
                url: BASE_URL + '/delete',
                type: 'POST',
                data: { id: row.id },
                dataType: 'json',
                success: function (res) {
                    if (res && res.status === 'ok') {
                        Swal.fire({
                            title: 'Terhapus',
                            text: res.msg || 'Data berhasil dihapus.',
                            icon: 'success',
                            timer: 1600,
                            showConfirmButton: false
                        });
                        loadData();
                    } else {
                        Swal.fire('Gagal', (res && res.msg) ? res.msg : 'Gagal menghapus data.', 'error');
                    }
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Terjadi kesalahan saat menghapus data.';
                    Swal.fire('Gagal', msg, 'error');
                }
            });
        });
    });

    // Muat data awal
    loadData();
});
</script>
