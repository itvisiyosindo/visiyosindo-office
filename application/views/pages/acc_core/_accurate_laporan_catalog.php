<?php
$accCompanyName = !empty($pengaturan->nama_perusahaan) ? (string) $pengaturan->nama_perusahaan : 'PT. Visi Yosindo Medika';
$divisiJson     = json_encode(array_map(function ($dv) {
    return ['id' => (int) $dv->id, 'kode' => (string) $dv->kode_divisi, 'nama' => (string) $dv->nama_divisi];
}, $divisi_list ?? []), JSON_UNESCAPED_UNICODE);
$kategoriJson   = json_encode(array_map(function ($kt) {
    return ['id' => (int) $kt->id_kategori, 'nama' => (string) $kt->nama_kategori];
}, $kategori_list ?? []), JSON_UNESCAPED_UNICODE);
$catalogDefsJson = json_encode($catalog_defs ?? [], JSON_UNESCAPED_UNICODE);
$memorizeJson    = json_encode($memorize_list ?? [], JSON_UNESCAPED_UNICODE);
?>

<style>
/* Accurate Online Style — Daftar Laporan */
.aol-wrap { background: #fff; border: 1px solid #dfe3e8; border-radius: 6px; overflow: hidden; box-shadow: 0 2px 8px rgba(15, 23, 42, .05); }
.aol-layout { display: flex; min-height: 620px; }
.aol-sidebar { width: 235px; flex-shrink: 0; background: #fbfcfd; border-right: 1px solid #e5e7eb; padding: 10px 8px; }
.aol-cat-item { display: flex; align-items: center; gap: 10px; width: 100%; border: none; background: transparent; padding: 8px 12px; border-radius: 4px; font-size: 13px; color: #374151; text-align: left; cursor: pointer; transition: all .12s; margin-bottom: 2px; }
.aol-cat-item:hover { background: #f1f5f9; color: #111827; }
.aol-cat-item.active { background: #1e3a5f; color: #fff; font-weight: 600; box-shadow: 0 2px 6px rgba(30, 58, 95, .25); }
.aol-cat-item i { width: 18px; text-align: center; font-size: 13px; opacity: .85; }
.aol-cat-item.active i { opacity: 1; }
.aol-cat-count { margin-left: auto; font-size: 10.5px; font-weight: 600; padding: 1px 6px; border-radius: 10px; background: #e2e8f0; color: #475569; }
.aol-cat-item.active .aol-cat-count { background: rgba(255,255,255,.22); color: #fff; }
.aol-card { position: relative; }
.aol-mem-del { position: absolute; top: 6px; right: 6px; border: none; background: transparent; color: #94a3b8; font-size: 14px; line-height: 1; padding: 2px 6px; border-radius: 4px; cursor: pointer; }
.aol-mem-del:hover { color: #dc2626; background: #fee2e2; }
.aol-gen-sec td { background: #f8fafc; font-weight: 700; color: #0f172a; text-transform: uppercase; font-size: 11px; }
.aol-gen-sub td { background: #f1f5f9; font-weight: 700; color: #0f172a; border-top: 1.2px solid #475569; }
.aol-gen-tot td { background: #e2e8f0; font-weight: 700; color: #0f172a; border-top: 1.5px solid #0f172a; border-bottom: 3px double #0f172a; }
.aol-badge-pill { display: inline-block; padding: 1px 6px; border-radius: 3px; font-size: 10px; font-weight: 600; background: #eff6ff; color: #1e40af; white-space: nowrap; }
.aol-content { flex: 1; display: flex; flex-direction: column; background: #fff; min-width: 0; }
.aol-content-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 20px; border-bottom: 1px solid #e5e7eb; flex-wrap: wrap; }
.aol-content-title { font-size: 18px; font-weight: 600; color: #1f2937; margin: 0; }
.aol-search-group { display: flex; align-items: center; gap: 8px; }
.aol-search-input { width: 250px; height: 34px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 4px 10px 4px 30px; font-size: 13px; background: #fff; }
.aol-search-box { position: relative; }
.aol-search-box i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 12px; }
.aol-body { padding: 18px 22px; overflow-y: auto; flex: 1; }
.aol-group-title { font-size: 15px; font-weight: 600; color: #1f2937; margin: 0 0 12px; padding-bottom: 4px; }
.aol-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 14px; margin-bottom: 22px; }
.aol-card { display: flex; align-items: flex-start; gap: 12px; padding: 12px 14px; border: 1px solid #eef2f6; border-radius: 6px; background: #fff; cursor: pointer; transition: all .15s; text-decoration: none !important; color: inherit; }
.aol-card:hover { border-color: #93c5fd; background: #f8fbff; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(37, 99, 235, .08); }
.aol-card-icon { width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
.aol-ic-blue { background: #eff6ff; color: #1d4ed8; }
.aol-ic-orange { background: #fff7ed; color: #ea580c; }
.aol-ic-purple { background: #f5f3ff; color: #7c3aed; }
.aol-ic-green { background: #ecfdf5; color: #059669; }
.aol-ic-teal { background: #f0fdfa; color: #0d9488; }
.aol-ic-red { background: #fef2f2; color: #dc2626; }
.aol-card-title { font-size: 13.5px; font-weight: 600; color: #111827; margin-bottom: 3px; line-height: 1.3; }
.aol-card-desc { font-size: 12px; color: #6b7280; line-height: 1.4; }
.aol-badge-ready { display: inline-block; font-size: 10px; font-weight: 600; padding: 1px 6px; border-radius: 10px; background: #dcfce7; color: #166534; margin-left: 6px; vertical-align: middle; }

/* Modal Parameter Laporan — Accurate Style */
.aol-modal-head { background: #1e3a5f; color: #fff; padding: 11px 18px; border-bottom: none; }
.aol-modal-head .modal-title { font-size: 15px; font-weight: 600; }
.aol-modal-head .close { color: #fff; opacity: .85; text-shadow: none; }
.aol-param-tabs { display: flex; border-bottom: 1px solid #e2e8f0; margin-bottom: 16px; gap: 4px; }
.aol-param-tab { border: none; background: transparent; padding: 8px 16px; font-size: 13px; font-weight: 600; color: #64748b; border-bottom: 2px solid transparent; cursor: pointer; }
.aol-param-tab.active { color: #d97706; border-bottom-color: #d97706; }
.aol-sec-label { font-size: 15px; font-weight: 600; color: #334155; margin: 14px 0 10px; }
.aol-sec-label:first-child { margin-top: 0; }
.aol-chip-box { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; min-height: 38px; padding: 5px 8px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff; cursor: text; }
.aol-chip { display: inline-flex; align-items: center; gap: 5px; background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; border-radius: 3px; padding: 2px 8px; font-size: 12px; font-weight: 500; }
.aol-chip button { border: none; background: transparent; color: #1e3a8a; font-weight: 700; cursor: pointer; padding: 0 2px; line-height: 1; font-size: 13px; }
.aol-chip button:hover { color: #dc2626; }
.aol-chip-select { border: none; outline: none; font-size: 12.5px; color: #334155; background: transparent; min-width: 140px; flex: 1; }
.aol-check-list label { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #334155; margin-bottom: 8px; cursor: pointer; font-weight: 400; }
.aol-check-list input[type="checkbox"] { width: 15px; height: 15px; accent-color: #1d4ed8; }

/* Preview Sheet — Accurate Report Viewer */
.aol-viewer-wrap { display: none; border: 1px solid #cbd5e1; border-radius: 6px; overflow: hidden; background: #cbd5e1; }
.aol-viewer-toolbar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; padding: 8px 14px; background: #f1f5f9; border-bottom: 1px solid #cbd5e1; }
.aol-tb-group { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.aol-tb-btn { display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border: 1px solid #cbd5e1; background: #fff; color: #334155; border-radius: 4px; font-size: 12.5px; cursor: pointer; font-weight: 500; }
.aol-tb-btn:hover { background: #e2e8f0; color: #0f172a; }
.aol-tb-btn-primary { background: #1e3a5f; border-color: #1e3a5f; color: #fff; }
.aol-tb-btn-primary:hover { background: #152c4a; color: #fff; }
.aol-paper-stage { padding: 20px; overflow: auto; max-height: 78vh; display: flex; justify-content: center; align-items: flex-start; background: #94a3b8; }
.aol-paper { background: #fff; width: 100%; max-width: 960px; min-height: 600px; height: auto; flex-shrink: 0; padding: 34px 40px 26px; box-shadow: 0 6px 24px rgba(15, 23, 42, .25); color: #111827; font-family: Arial, Helvetica, sans-serif; transform-origin: top center; transition: transform .15s; }
.aol-paper-head { text-align: center; margin-bottom: 16px; }
.aol-paper-company { font-size: 13px; font-weight: 600; color: #334155; letter-spacing: .3px; }
.aol-paper-title { font-size: 20px; font-weight: 700; color: #991b1b; margin: 3px 0; }
.aol-paper-period { font-size: 12px; font-weight: 600; color: #1f2937; }
.aol-paper-meta { text-align: right; font-size: 10.5px; color: #475569; margin: 8px 0 6px; border-bottom: 1.5px solid #1e293b; padding-bottom: 4px; }
.aol-lr-table { width: 100%; border-collapse: collapse; font-size: 12px; }
.aol-lr-table th { border-bottom: 1.5px solid #111827; padding: 6px 4px; font-weight: 700; color: #111827; text-align: left; }
.aol-lr-table th.num, .aol-lr-table td.num { text-align: right; font-variant-numeric: tabular-nums; }
.aol-lr-table td { padding: 3.5px 4px; vertical-align: top; }
.aol-lr-cat td { font-weight: 700; padding-top: 10px; color: #111827; text-transform: uppercase; font-size: 11.5px; }
.aol-lr-parent td { font-weight: 700; padding-left: 12px; color: #1e293b; }
.aol-lr-child td { padding-left: 26px; color: #334155; }
.aol-lr-subtotal td { font-weight: 700; border-top: 1px solid #334155; padding-top: 5px; padding-bottom: 6px; color: #111827; }
.aol-lr-grand td { font-weight: 700; border-top: 1.5px solid #111827; border-bottom: 3px double #111827; padding: 6px 4px; background: #f8fafc; color: #0f172a; }
.aol-inv-table { width: 100%; border-collapse: collapse; font-size: 11.5px; }
.aol-inv-table th { border: 1px solid #475569; background: #f8fafc; padding: 5px 6px; text-align: center; font-weight: 700; color: #0f172a; }
.aol-inv-table td { border: 1px solid #94a3b8; padding: 4px 6px; color: #1e293b; }
.aol-inv-table td.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
.aol-skontro-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; align-items: start; }
.aol-skontro-col { min-width: 0; }
.aol-paper-footer { margin-top: 26px; border-top: 1px solid #334155; padding-top: 6px; display: flex; justify-content: space-between; font-size: 10.5px; color: #475569; }
@media (max-width: 768px) {
    .aol-layout { flex-direction: column; }
    .aol-sidebar { width: 100%; display: flex; overflow-x: auto; border-right: none; border-bottom: 1px solid #e5e7eb; }
    .aol-cat-item { white-space: nowrap; width: auto; }
    .aol-paper { padding: 18px 16px; }
    .aol-skontro-grid { grid-template-columns: 1fr; }
}
</style>

<!-- 1. KATALOG DAFTAR LAPORAN (ACCURATE ONLINE STYLE) -->
<div id="viewAccurateCatalog" class="aol-wrap mb-3">
    <div class="aol-layout">
        <div class="aol-sidebar" id="aolSidebar">
            <button type="button" class="aol-cat-item active" data-cat="memorize"><i class="fas fa-bookmark"></i> <span>Memorize</span><span class="aol-cat-count" data-cnt-cat="memorize">0</span></button>
            <button type="button" class="aol-cat-item" data-cat="keuangan"><i class="fas fa-balance-scale"></i> <span>Keuangan</span><span class="aol-cat-count" data-cnt-cat="keuangan">0</span></button>
            <button type="button" class="aol-cat-item" data-cat="pusat_laba"><i class="fas fa-sitemap"></i> <span>Pusat Laba &amp; Biaya</span><span class="aol-cat-count" data-cnt-cat="pusat_laba">0</span></button>
            <button type="button" class="aol-cat-item" data-cat="buku_besar"><i class="fas fa-book"></i> <span>Buku Besar</span><span class="aol-cat-count" data-cnt-cat="buku_besar">0</span></button>
            <button type="button" class="aol-cat-item" data-cat="kas_bank"><i class="fas fa-university"></i> <span>Kas &amp; Bank</span><span class="aol-cat-count" data-cnt-cat="kas_bank">0</span></button>
            <button type="button" class="aol-cat-item" data-cat="piutang"><i class="fas fa-hand-holding-usd"></i> <span>Piutang</span><span class="aol-cat-count" data-cnt-cat="piutang">0</span></button>
            <button type="button" class="aol-cat-item" data-cat="penjualan"><i class="fas fa-shopping-cart"></i> <span>Penjualan</span><span class="aol-cat-count" data-cnt-cat="penjualan">0</span></button>
            <button type="button" class="aol-cat-item" data-cat="tenaga_penjual"><i class="fas fa-user-tie"></i> <span>Tenaga Penjual</span><span class="aol-cat-count" data-cnt-cat="tenaga_penjual">0</span></button>
            <button type="button" class="aol-cat-item" data-cat="utang"><i class="fas fa-file-invoice-dollar"></i> <span>Utang</span><span class="aol-cat-count" data-cnt-cat="utang">0</span></button>
            <button type="button" class="aol-cat-item" data-cat="pembelian"><i class="fas fa-shopping-bag"></i> <span>Pembelian</span><span class="aol-cat-count" data-cnt-cat="pembelian">0</span></button>
            <button type="button" class="aol-cat-item" data-cat="persediaan"><i class="fas fa-boxes"></i> <span>Persediaan</span><span class="aol-cat-count" data-cnt-cat="persediaan">0</span></button>
            <button type="button" class="aol-cat-item" data-cat="gudang"><i class="fas fa-warehouse"></i> <span>Gudang</span><span class="aol-cat-count" data-cnt-cat="gudang">0</span></button>
            <button type="button" class="aol-cat-item" data-cat="pekerjaan"><i class="fas fa-tools"></i> <span>Pekerjaan Pesanan</span><span class="aol-cat-count" data-cnt-cat="pekerjaan">0</span></button>
            <button type="button" class="aol-cat-item" data-cat="manufaktur"><i class="fas fa-industry"></i> <span>Manufaktur</span><span class="aol-cat-count" data-cnt-cat="manufaktur">0</span></button>
            <button type="button" class="aol-cat-item" data-cat="aset_tetap"><i class="fas fa-building"></i> <span>Aset Tetap</span><span class="aol-cat-count" data-cnt-cat="aset_tetap">0</span></button>
            <button type="button" class="aol-cat-item" data-cat="pajak"><i class="fas fa-percent"></i> <span>Pajak</span><span class="aol-cat-count" data-cnt-cat="pajak">0</span></button>
        </div>

        <div class="aol-content">
            <div class="aol-content-head">
                <h4 class="aol-content-title" id="aolCatTitle">Memorize</h4>
                <div class="aol-search-group">
                    <button type="button" class="aol-tb-btn" id="btnSwitchClassic" title="Buka tampilan Tab Analisa Lengkap"><i class="fas fa-columns"></i> Mode Tab Analisa</button>
                    <a href="<?= base_url('acc_laporan_keuangan') ?>" class="aol-tb-btn" title="Arsip PDF Laporan"><i class="fas fa-download"></i></a>
                    <div class="aol-search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="aolSearchInput" class="aol-search-input" placeholder="Cari laporan...">
                    </div>
                </div>
            </div>
            <div class="aol-body" id="aolCatalogBody"></div>
        </div>
    </div>
</div>

<!-- 2. PREVIEW LEMBAR LAPORAN (ACCURATE REPORT VIEWER) -->
<div id="viewAccuratePreview" class="aol-viewer-wrap mb-3">
    <div class="aol-viewer-toolbar">
        <div class="aol-tb-group">
            <button type="button" class="aol-tb-btn" id="btnAolBack"><i class="fas fa-arrow-left"></i> Daftar Laporan</button>
            <button type="button" class="aol-tb-btn aol-tb-btn-primary" id="btnAolOpenParam"><i class="fas fa-sliders-h"></i> Parameter</button>
            <button type="button" class="aol-tb-btn" id="btnAolRefresh" title="Muat Ulang"><i class="fas fa-sync-alt"></i></button>
            <button type="button" class="aol-tb-btn" id="btnAolPrint" title="Cetak A4 / PDF"><i class="fas fa-print"></i> Cetak</button>
            <button type="button" class="aol-tb-btn" id="btnAolExcel" title="Export Excel"><i class="fas fa-file-excel text-success"></i> Excel</button>
            <button type="button" class="aol-tb-btn" id="btnAolMemorize" title="Simpan ke Daftar Memorize"><i class="fas fa-bookmark text-warning"></i> Simpan Memorize</button>
            <button type="button" class="aol-tb-btn" id="btnAolZoomOut" title="Perkecil"><i class="fas fa-search-minus"></i></button>
            <button type="button" class="aol-tb-btn" id="btnAolZoomIn" title="Perbesar"><i class="fas fa-search-plus"></i></button>
        </div>
        <div class="aol-tb-group" id="aolPagerWrap" style="display:none;">
            <span class="small text-muted font-weight-semibold" id="aolPagerInfo">Hal 1</span>
            <select id="aolPageSelect" class="form-control form-control-sm" style="width:auto;min-width:115px;height:30px;font-size:12px;"></select>
        </div>
    </div>
    <div class="aol-paper-stage">
        <div class="aol-paper" id="aolPaper">
            <div class="text-center text-muted py-5">Memuat laporan...</div>
        </div>
    </div>
</div>

<!-- 3. MODAL PARAMETER LAPORAN (ACCURATE STYLE) -->
<div class="modal fade" id="modalParamLaporan" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header aol-modal-head">
                <h5 class="modal-title" id="paramModalTitle">Parameter Laporan</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" style="padding: 16px 22px;">
                <div class="aol-param-tabs">
                    <button type="button" class="aol-param-tab active" data-ptab="umum">Umum</button>
                    <button type="button" class="aol-param-tab" data-ptab="kolom">Kolom</button>
                </div>

                <!-- TAB UMUM -->
                <div id="ptabUmum">
                    <div class="aol-sec-label">Tanggal</div>
                    <div id="paramRangeDateWrap">
                        <div class="form-group row align-items-center mb-2">
                            <label class="col-sm-3 col-form-label col-form-label-sm">Dari</label>
                            <div class="col-sm-9"><input type="date" id="paramDari" class="form-control form-control-sm" value="<?= htmlspecialchars($default_dari) ?>"></div>
                        </div>
                        <div class="form-group row align-items-center mb-3">
                            <label class="col-sm-3 col-form-label col-form-label-sm">s/d</label>
                            <div class="col-sm-9"><input type="date" id="paramSampai" class="form-control form-control-sm" value="<?= htmlspecialchars($default_sampai) ?>"></div>
                        </div>
                    </div>
                    <div id="paramSingleDateWrap" style="display:none;">
                        <div class="form-group row align-items-center mb-3">
                            <label class="col-sm-3 col-form-label col-form-label-sm">Per Tanggal <span class="text-danger">*</span></label>
                            <div class="col-sm-9"><input type="date" id="paramAsOf" class="form-control form-control-sm" value="<?= htmlspecialchars($default_sampai) ?>"></div>
                        </div>
                    </div>

                    <!-- Kategori Barang (Persediaan) -->
                    <div id="paramKategoriWrap" style="display:none;">
                        <div class="aol-sec-label">Kategori Barang</div>
                        <div class="form-group row align-items-center mb-3">
                            <label class="col-sm-3 col-form-label col-form-label-sm">Kategori</label>
                            <div class="col-sm-9">
                                <select id="paramKategori" class="form-control form-control-sm">
                                    <option value="0">[Semua Kategori]</option>
                                    <?php foreach (($kategori_list ?? []) as $kt): ?>
                                        <option value="<?= (int) $kt->id_kategori ?>"><?= htmlspecialchars((string) $kt->nama_kategori) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Gudang (Persediaan & Gudang) -->
                    <div id="paramGudangWrap" style="display:none;">
                        <div class="aol-sec-label">Gudang</div>
                        <div class="form-group row align-items-center mb-3">
                            <label class="col-sm-3 col-form-label col-form-label-sm">Gudang</label>
                            <div class="col-sm-9">
                                <select id="paramGudang" class="form-control form-control-sm">
                                    <option value="0">[Semua Gudang]</option>
                                    <?php foreach (($gudang_list ?? []) as $gd): ?>
                                        <option value="<?= (int) $gd->id_gudang ?>"><?= htmlspecialchars((string) $gd->nama_gudang) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Status Pajak (Omset berdasarkan Status Pajak) -->
                    <div id="paramStatusPajakWrap" style="display:none;">
                        <div class="aol-sec-label">Status Pajak Omset</div>
                        <div class="form-group row align-items-center mb-3">
                            <label class="col-sm-3 col-form-label col-form-label-sm">Pilihan Omset</label>
                            <div class="col-sm-9">
                                <select id="paramStatusPajak" class="form-control form-control-sm">
                                    <option value="ALL">Omset Total (PPN + Non-PPN)</option>
                                    <option value="PPN">Omset PPN</option>
                                    <option value="NON_PPN">Omset Non-PPN</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Nama Sales (Omset berdasarkan Nama Sales) -->
                    <div id="paramSalesWrap" style="display:none;">
                        <div class="aol-sec-label">Tenaga Penjual / Sales</div>
                        <div class="form-group row align-items-center mb-3">
                            <label class="col-sm-3 col-form-label col-form-label-sm">Nama Sales</label>
                            <div class="col-sm-9">
                                <select id="paramSales" class="form-control form-control-sm">
                                    <option value="0">[Total Keseluruhan — Semua Sales]</option>
                                    <?php foreach (($sales_list ?? []) as $sl): ?>
                                        <option value="<?= (int) $sl->pengguna_id ?>"><?= htmlspecialchars((string) $sl->nama) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="aol-sec-label" id="paramExtraLabel">Parameter Tambahan</div>
                    <div class="form-group row align-items-start mb-3" id="paramCabangWrap">
                        <label class="col-sm-3 col-form-label col-form-label-sm">Cabang <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <div class="aol-chip-box" id="paramCabangBox">
                                <div id="paramCabangChips" style="display:contents;"></div>
                                <select id="paramCabangAdd" class="aol-chip-select">
                                    <option value="">+ Pilih Cabang / Divisi...</option>
                                    <option value="ALL">[Semua Cabang]</option>
                                    <?php foreach (($divisi_list ?? []) as $dv): ?>
                                        <option value="<?= (int) $dv->id ?>"><?= htmlspecialchars($dv->kode_divisi . ' (' . $dv->nama_divisi . ')') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Checkbox Opsi Laba/Rugi Standar -->
                    <div class="aol-check-list" id="paramLrChecks">
                        <label><input type="checkbox" id="chkOnlyTotal"> Hanya Tampilkan Total</label>
                        <label><input type="checkbox" id="chkShowParent" checked> Tampilkan Akun Induk</label>
                        <label><input type="checkbox" id="chkShowChild" checked> Tampilkan Akun Anak</label>
                        <label><input type="checkbox" id="chkIncludeZero"> Tampilkan data dengan Saldo Nol</label>
                        <label><input type="checkbox" id="chkShowParentBal" checked> Tampilkan Saldo Akun Induk</label>
                    </div>

                    <!-- Checkbox Opsi Nilai Persediaan -->
                    <div class="aol-check-list" id="paramInvChecks" style="display:none;">
                        <label><input type="checkbox" id="chkInvIncludeZero"> Tampilkan barang dengan Saldo &amp; Mutasi Nol</label>
                    </div>
                </div>

                <!-- TAB KOLOM -->
                <div id="ptabKolom" style="display:none;">
                    <div class="aol-sec-label">Kolom yang Ditampilkan</div>
                    <div class="aol-check-list" id="kolomLrWrap">
                        <label><input type="checkbox" id="colLrKode"> Tampilkan Kode Akun</label>
                        <label><input type="checkbox" id="colLrDeskripsi" checked disabled> Deskripsi / Nama Akun</label>
                        <label><input type="checkbox" id="colLrNilai" checked disabled> Nilai Periode (IDR)</label>
                    </div>
                    <div class="aol-check-list" id="kolomInvWrap" style="display:none;">
                        <label><input type="checkbox" id="colInvKode" checked> Kode Barang</label>
                        <label><input type="checkbox" id="colInvAwal" checked> Saldo Awal (Kuantitas &amp; Nilai)</label>
                        <label><input type="checkbox" id="colInvMasuk" checked> Masuk (Kuantitas &amp; Nilai)</label>
                        <label><input type="checkbox" id="colInvKeluar" checked> Keluar (Kuantitas &amp; Nilai)</label>
                        <label><input type="checkbox" id="colInvAkhir" checked> Saldo Akhir (Kuantitas &amp; Nilai)</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light" style="padding: 10px 22px;">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-sm btn-primary px-4" id="btnParamTampilkan" style="background:#1e3a5f;border-color:#1e3a5f;">Tampilkan</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var companyName = <?= json_encode($accCompanyName, JSON_UNESCAPED_UNICODE) ?>;
    var divisiMaster = <?= $divisiJson ?: '[]' ?>;
    var CATALOG_DEFS = <?= $catalogDefsJson ?: '[]' ?>;
    var memorizeList = <?= $memorizeJson ?: '[]' ?>;

    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v, dec) {
        var d = (dec === undefined) ? 0 : dec;
        var n = Number(v || 0);
        if (d === 0) n = Math.round(n);
        return n.toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
    }
    function fmtQty(v) {
        var n = Number(v || 0);
        return Math.abs(n - Math.round(n)) < 0.0001
            ? Math.round(n).toLocaleString('id-ID')
            : n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function fmtDateIndo(ymd) {
        if (!ymd) return '-';
        var p = String(ymd).split('-');
        if (p.length !== 3) return ymd;
        var bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return p[2] + ' ' + (bln[parseInt(p[1], 10)] || p[1]) + ' ' + p[0];
    }
    function nowStampIndo() {
        var d = new Date();
        var bln = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        var hh = String(d.getHours()).padStart(2, '0');
        var mm = String(d.getMinutes()).padStart(2, '0');
        return d.getDate() + ' ' + bln[d.getMonth()] + ' ' + d.getFullYear() + ' - ' + hh + ':' + mm;
    }

    // Master Katalog Laporan Accurate Style (16 Kategori Lengkap + Dynamic Memorize)
    var DEFAULT_MEMORIZE = [
        { id: 'laba_rugi_standar', cat: 'memorize', sub: 'Laporan Utama (Default)', title: 'Laba/Rugi (Standar)', desc: 'Menampilkan laporan laba rugi untuk periode yg dipilih', icon: 'fas fa-file-alt', icCls: 'aol-ic-blue', action: 'modal', ready: true },
        { id: 'neraca_skontro', cat: 'memorize', sub: 'Laporan Utama (Default)', title: 'Neraca (Induk Skontro)', desc: 'Menampilkan laporan neraca secara horizontal (Aset di kiri, Liabilitas & Ekuitas di kanan)', icon: 'fas fa-columns', icCls: 'aol-ic-green', action: 'modal', ready: true },
        { id: 'grafik_penjualan', cat: 'memorize', sub: 'Laporan Utama (Default)', title: 'Grafik Penjualan Bulanan', desc: 'Menampilkan grafik batang penjualan per bulan pada periode yg dipilih', icon: 'fas fa-chart-bar', icCls: 'aol-ic-orange', action: 'modal', ready: true },
        { id: 'nilai_persediaan', cat: 'memorize', sub: 'Laporan Utama (Default)', title: 'Nilai Persediaan', desc: 'Laporan yang berisi perubahan nilai stok dan biaya barang dalam kurun periode tertentu', icon: 'fas fa-table', icCls: 'aol-ic-purple', action: 'modal', ready: true }
    ];

    var CATALOG = CATALOG_DEFS.map(function(d) {
        return {
            id: d.id,
            cat: d.cat,
            sub: d.sub || 'Umum',
            title: d.title,
            desc: d.desc || '',
            icon: d.icon || 'fas fa-file-alt',
            icCls: 'aol-ic-' + (d.ic || 'blue'),
            mode: d.mode || 'generic',
            date_mode: d.date_mode || 'range',
            action: 'modal',
            ready: true
        };
    });

    function findCatalogDef(repId) {
        return CATALOG.find(function(x) { return x.id === repId; }) || null;
    }

    function getMemorizeCards() {
        var out = DEFAULT_MEMORIZE.slice();
        (memorizeList || []).forEach(function(m) {
            var baseDef = findCatalogDef(m.report_id) || {};
            var parsedParams = null;
            try { parsedParams = m.params_json ? JSON.parse(m.params_json) : null; } catch (e) { parsedParams = null; }
            out.push({
                id: m.report_id,
                cat: 'memorize',
                sub: 'Memorize Tersimpan',
                title: m.judul_custom,
                desc: m.deskripsi || baseDef.desc || 'Shortcut laporan tersimpan',
                icon: baseDef.icon || 'fas fa-bookmark',
                icCls: baseDef.icCls || 'aol-ic-blue',
                mode: baseDef.mode || 'generic',
                date_mode: baseDef.date_mode || 'range',
                action: 'modal',
                ready: true,
                mem_id: Number(m.id || 0),
                saved_params: parsedParams
            });
        });
        return out;
    }

    function updateCatCounts() {
        var counts = { memorize: getMemorizeCards().length };
        CATALOG.forEach(function(c) {
            counts[c.cat] = (counts[c.cat] || 0) + 1;
        });
        $('[data-cnt-cat]').each(function() {
            var k = $(this).data('cnt-cat');
            $(this).text(counts[k] || 0);
        });
    }

    var CAT_TITLES = {
        memorize: 'Memorize', keuangan: 'Keuangan', pusat_laba: 'Pusat Laba & Biaya',
        buku_besar: 'Buku Besar', kas_bank: 'Kas & Bank', piutang: 'Piutang',
        penjualan: 'Penjualan', tenaga_penjual: 'Tenaga Penjual', utang: 'Utang',
        pembelian: 'Pembelian', persediaan: 'Persediaan', gudang: 'Gudang',
        pekerjaan: 'Pekerjaan Pesanan', manufaktur: 'Manufaktur', aset_tetap: 'Aset Tetap', pajak: 'Pajak'
    };

    var activeCat = 'memorize';
    var currentReportId = null;
    var selectedDivisis = []; // empty => [Semua Cabang]
    var currentZoom = 1.0;
    var currentInvPage = 1;

    function renderCatalog() {
        updateCatCounts();
        var kw = ($('#aolSearchInput').val() || '').trim().toLowerCase();
        var list = [];
        if (kw !== '') {
            list = CATALOG.filter(function(item) {
                return item.title.toLowerCase().indexOf(kw) !== -1 || item.desc.toLowerCase().indexOf(kw) !== -1 || item.sub.toLowerCase().indexOf(kw) !== -1 || (CAT_TITLES[item.cat] || '').toLowerCase().indexOf(kw) !== -1;
            });
            var seen = {};
            list = list.filter(function(it) {
                if (seen[it.id]) return false;
                seen[it.id] = true;
                return true;
            });
            $('#aolCatTitle').text('Hasil Pencarian (' + list.length + '): "' + $('#aolSearchInput').val().trim() + '"');
        } else if (activeCat === 'memorize') {
            list = getMemorizeCards();
            $('#aolCatTitle').text('Memorize (' + list.length + ')');
        } else {
            list = CATALOG.filter(function(item) { return item.cat === activeCat; });
            $('#aolCatTitle').text((CAT_TITLES[activeCat] || activeCat) + ' (' + list.length + ' Laporan)');
        }

        if (!list.length) {
            $('#aolCatalogBody').html('<div class="text-center text-muted py-5"><i class="fas fa-folder-open fa-2x mb-2" style="opacity:.35;"></i><div>Tidak ada laporan yang cocok dengan pencarian Anda.</div></div>');
            return;
        }

        var groups = {};
        list.forEach(function(it) {
            if (!groups[it.sub]) groups[it.sub] = [];
            groups[it.sub].push(it);
        });

        var html = '';
        Object.keys(groups).forEach(function(gName) {
            html += '<div class="aol-group-title">' + esc(gName) + '</div><div class="aol-grid">';
            groups[gName].forEach(function(it) {
                var badge = it.mem_id ? '<span class="aol-badge-ready" style="background:#fef3c7;color:#92400e;">Memorize</span>' : (it.ready ? '<span class="aol-badge-ready">Siap Cetak</span>' : '');
                var delBtn = it.mem_id ? '<button type="button" class="aol-mem-del" data-del-mem="' + it.mem_id + '" title="Hapus dari Memorize">&times;</button>' : '';
                var paramsAttr = it.saved_params ? ' data-saved-params="' + esc(JSON.stringify(it.saved_params)) + '"' : '';
                html += '<div class="aol-card" data-rep-id="' + esc(it.id) + '" data-action="' + esc(it.action) + '" data-url="' + esc(it.url || '') + '"' + paramsAttr + '>' +
                    delBtn +
                    '<div class="aol-card-icon ' + esc(it.icCls) + '"><i class="' + esc(it.icon) + '"></i></div>' +
                    '<div style="padding-right:' + (it.mem_id ? '18px' : '0') + ';"><div class="aol-card-title">' + esc(it.title) + badge + '</div><div class="aol-card-desc">' + esc(it.desc) + '</div></div>' +
                    '</div>';
            });
            html += '</div>';
        });
        $('#aolCatalogBody').html(html);
    }

    function renderCabangChips() {
        var h = '';
        if (!selectedDivisis.length) {
            h = '<span class="aol-chip">[Semua Cabang]</span>';
        } else {
            selectedDivisis.forEach(function(id) {
                var found = divisiMaster.find(function(d) { return d.id === id; });
                var lbl = found ? (found.kode + ' (' + found.nama + ')') : ('Divisi #' + id);
                h += '<span class="aol-chip">' + esc(lbl) + '<button type="button" data-rm-div="' + id + '">&times;</button></span>';
            });
        }
        $('#paramCabangChips').html(h);
    }

    $('#paramCabangAdd').on('change', function() {
        var v = $(this).val();
        if (v === 'ALL') {
            selectedDivisis = [];
        } else if (v) {
            var id = parseInt(v, 10);
            if (id > 0 && selectedDivisis.indexOf(id) === -1) selectedDivisis.push(id);
        }
        $(this).val('');
        renderCabangChips();
    });

    $(document).on('click', '[data-rm-div]', function() {
        var id = parseInt($(this).data('rm-div'), 10);
        selectedDivisis = selectedDivisis.filter(function(x) { return x !== id; });
        renderCabangChips();
    });

    $('.aol-param-tab').on('click', function() {
        var t = $(this).data('ptab');
        $('.aol-param-tab').removeClass('active');
        $(this).addClass('active');
        $('#ptabUmum').toggle(t === 'umum');
        $('#ptabKolom').toggle(t === 'kolom');
    });

    function openParamModal(repId, savedParams) {
        currentReportId = repId;
        var def = findCatalogDef(repId);
        $('#paramModalTitle').text('Parameter Laporan — ' + (def ? def.title : repId));

        if (savedParams && typeof savedParams === 'object') {
            if (savedParams.tgl_dari) $('#paramDari').val(savedParams.tgl_dari);
            if (savedParams.tgl_sampai) $('#paramSampai').val(savedParams.tgl_sampai);
            if (savedParams.as_of) $('#paramAsOf').val(savedParams.as_of);
            if (savedParams.id_kategori !== undefined) $('#paramKategori').val(savedParams.id_kategori);
            if (savedParams.id_gudang !== undefined) $('#paramGudang').val(savedParams.id_gudang);
            if (savedParams.status_pajak !== undefined) $('#paramStatusPajak').val(savedParams.status_pajak);
            if (savedParams.id_sales !== undefined) $('#paramSales').val(savedParams.id_sales);
            if (typeof savedParams.divisi_ids === 'string') {
                selectedDivisis = savedParams.divisi_ids ? savedParams.divisi_ids.split(',').map(function(v){ return parseInt(v, 10); }).filter(function(v){ return v > 0; }) : [];
            }
            if (savedParams.include_zero !== undefined) {
                $('#chkIncludeZero').prop('checked', savedParams.include_zero === '1' || savedParams.include_zero === true);
                $('#chkInvIncludeZero').prop('checked', savedParams.include_zero === '1' || savedParams.include_zero === true);
            }
        }

        // Reset modal tabs to Umum
        $('.aol-param-tab').removeClass('active').first().addClass('active');
        $('#ptabUmum').show();
        $('#ptabKolom').hide();

        // Contextual fields per report
        var isLr   = (repId === 'laba_rugi_standar');
        var isNs   = (repId === 'neraca_skontro');
        var isInv  = (repId === 'nilai_persediaan');
        var isGr   = (repId === 'grafik_penjualan');
        var isAsOf = isNs || (def && def.date_mode === 'as_of');
        var showKat = isInv || (def && def.cat === 'persediaan');
        var showGdg = !!(def && (def.cat === 'persediaan' || def.cat === 'gudang'));
        var showPjk = (repId === 'omset_status_pajak');
        var showSls = (repId === 'omset_per_sales');
        var showCab = isLr || isGr || !!(def && (def.cat === 'keuangan' || def.cat === 'pusat_laba' || def.cat === 'pajak'));

        if (isGr && !savedParams && $('#paramDari').val() === '<?= htmlspecialchars($default_dari) ?>') {
            $('#paramDari').val('<?= date('Y-01-01') ?>');
        }
        $('#paramRangeDateWrap').toggle(!isAsOf);
        $('#paramSingleDateWrap').toggle(isAsOf);
        $('#paramKategoriWrap').toggle(showKat);
        $('#paramGudangWrap').toggle(showGdg);
        $('#paramStatusPajakWrap').toggle(showPjk);
        $('#paramSalesWrap').toggle(showSls);
        var showLrChk = isLr || isNs || repId === 'neraca_percobaan' || repId === 'ringkasan_buku_besar';
        $('#paramExtraLabel').toggle(showCab || showLrChk || isInv);
        $('#paramCabangWrap').toggle(showCab);
        $('#paramLrChecks').toggle(showLrChk);
        $('#paramInvChecks').toggle(isInv);
        $('#kolomLrWrap').toggle(isLr || isNs || isGr);
        $('#kolomInvWrap').toggle(isInv);

        renderCabangChips();
        $('#modalParamLaporan').modal('show');
    }

    function showCatalogMode() {
        $('#viewAccuratePreview').hide();
        $('#viewClassicTabs').hide();
        $('#viewAccurateCatalog').show();
    }
    function showClassicMode(tabId) {
        $('#viewAccurateCatalog').hide();
        $('#viewAccuratePreview').hide();
        $('#viewClassicTabs').show();
        if (tabId) {
            $('#lapTabs .acc-tab-btn[data-tab="' + tabId + '"]').trigger('click');
        }
    }
    function showPreviewMode() {
        $('#viewAccurateCatalog').hide();
        $('#viewClassicTabs').hide();
        $('#viewAccuratePreview').show();
        currentZoom = 1.0;
        $('#aolPaper').css({ transform: 'scale(1)', 'max-width': '960px' });
    }

    function getCurrentParamsObj() {
        return {
            tgl_dari: $('#paramDari').val(),
            tgl_sampai: $('#paramSampai').val(),
            as_of: $('#paramAsOf').val(),
            divisi_ids: selectedDivisis.join(','),
            id_kategori: $('#paramKategori').val() || 0,
            id_gudang: $('#paramGudang').val() || 0,
            status_pajak: $('#paramStatusPajak').val() || 'ALL',
            id_sales: $('#paramSales').val() || 0,
            only_total: $('#chkOnlyTotal').is(':checked') ? '1' : '0',
            show_parent: $('#chkShowParent').is(':checked') ? '1' : '0',
            show_child: $('#chkShowChild').is(':checked') ? '1' : '0',
            include_zero: (currentReportId === 'nilai_persediaan' ? $('#chkInvIncludeZero').is(':checked') : $('#chkIncludeZero').is(':checked')) ? '1' : '0',
            show_parent_balance: $('#chkShowParentBal').is(':checked') ? '1' : '0'
        };
    }

    function buildQueryString() {
        return $.param(getCurrentParamsObj());
    }

    function runAccurateReport(pageOverride) {
        showPreviewMode();
        $('#aolPagerWrap').hide();
        $('#aolPaper').html('<div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin fa-2x mb-2"></i><div>Menyusun laporan...</div></div>');

        var dari = $('#paramDari').val();
        var sampai = $('#paramSampai').val();

        if (currentReportId === 'laba_rugi_standar') {
            $.getJSON(baseUrl + 'acc_laporan/ajax_laba_rugi', {
                tgl_dari: dari,
                tgl_sampai: sampai,
                divisi_ids: selectedDivisis.join(','),
                only_total: $('#chkOnlyTotal').is(':checked') ? '1' : '0',
                show_parent: $('#chkShowParent').is(':checked') ? '1' : '0',
                show_child: $('#chkShowChild').is(':checked') ? '1' : '0',
                include_zero: $('#chkIncludeZero').is(':checked') ? '1' : '0',
                show_parent_balance: $('#chkShowParentBal').is(':checked') ? '1' : '0'
            }, function(res) {
                if (res.status !== 'success') {
                    $('#aolPaper').html('<div class="alert alert-danger">' + esc(res.msg) + '</div>');
                    return;
                }
                renderPaperLabaRugi(res.data);
            });
        } else if (currentReportId === 'neraca_skontro') {
            $.getJSON(baseUrl + 'acc_laporan/ajax_neraca_skontro', {
                as_of: $('#paramAsOf').val(),
                only_total: $('#chkOnlyTotal').is(':checked') ? '1' : '0',
                show_parent: $('#chkShowParent').is(':checked') ? '1' : '0',
                show_child: $('#chkShowChild').is(':checked') ? '1' : '0',
                include_zero: $('#chkIncludeZero').is(':checked') ? '1' : '0',
                show_parent_balance: $('#chkShowParentBal').is(':checked') ? '1' : '0'
            }, function(res) {
                if (res.status !== 'success') {
                    $('#aolPaper').html('<div class="alert alert-danger">' + esc(res.msg) + '</div>');
                    return;
                }
                renderPaperNeracaSkontro(res.data);
            });
        } else if (currentReportId === 'grafik_penjualan') {
            $.getJSON(baseUrl + 'acc_laporan/ajax_grafik_penjualan', {
                tgl_dari: dari,
                tgl_sampai: sampai,
                divisi_ids: selectedDivisis.join(',')
            }, function(res) {
                if (res.status !== 'success') {
                    $('#aolPaper').html('<div class="alert alert-danger">' + esc(res.msg) + '</div>');
                    return;
                }
                renderPaperGrafikPenjualan(res.data);
            });
        } else if (currentReportId === 'nilai_persediaan') {
            currentInvPage = pageOverride || 1;
            $.getJSON(baseUrl + 'acc_laporan/ajax_nilai_persediaan', {
                tgl_dari: dari,
                tgl_sampai: sampai,
                id_kategori: $('#paramKategori').val() || 0,
                include_zero: $('#chkInvIncludeZero').is(':checked') ? '1' : '0',
                page: currentInvPage,
                per_page: 50
            }, function(res) {
                if (res.status !== 'success') {
                    $('#aolPaper').html('<div class="alert alert-danger">' + esc(res.msg) + '</div>');
                    return;
                }
                renderPaperNilaiPersediaan(res.data);
            });
        } else if (['laba_rugi_cabang', 'neraca_percobaan', 'rincian_buku_besar', 'rekening_koran', 'penjualan_pelanggan', 'penjualan_barang', 'penjualan_sales'].indexOf(currentReportId) !== -1) {
            $.getJSON(baseUrl + 'acc_laporan/ajax_accurate_extra', {
                report: currentReportId,
                tgl_dari: dari,
                tgl_sampai: sampai,
                include_zero: $('#chkIncludeZero').is(':checked') ? '1' : '0'
            }, function(res) {
                if (!res || res.status !== 'success') {
                    $('#aolPaper').html('<div class="alert alert-danger">' + esc((res && res.msg) || 'Gagal memuat laporan.') + '</div>');
                    return;
                }
                renderPaperExtra(currentReportId, res.data);
            });
        } else {
            var pObj = getCurrentParamsObj();
            pObj.report = currentReportId;
            $.getJSON(baseUrl + 'acc_laporan/ajax_catalog_report', pObj, function(res) {
                if (!res || res.status !== 'success') {
                    $('#aolPaper').html('<div class="alert alert-danger">' + esc((res && res.msg) || 'Gagal memuat laporan.') + '</div>');
                    return;
                }
                renderPaperGeneric(res.data);
            }).fail(function() {
                $('#aolPaper').html('<div class="alert alert-danger">Terjadi kesalahan saat menghubungi server laporan.</div>');
            });
        }
    }

    function renderPaperGeneric(d) {
        var cols = d.columns || [];
        var rows = d.rows || [];
        var totals = d.totals || {};
        var isPortrait = (d.orientation === 'portrait');
        $('#aolPaper').css('max-width', isPortrait ? '960px' : '1160px');

        function fmtCell(val, type) {
            if (val === null || val === undefined || val === '') return '';
            if (type === 'num') return fmtNum(val);
            if (type === 'qty') return fmtQty(val);
            if (type === 'pct') return fmtNum(val) + '%';
            if (type === 'date') return esc(fmtDateIndo(val));
            if (type === 'badge') return '<span class="aol-badge-pill">' + esc(val) + '</span>';
            return esc(val);
        }

        var th = '';
        cols.forEach(function(c) {
            var isNum = (c.type === 'num' || c.type === 'qty' || c.type === 'pct');
            th += '<th' + (isNum ? ' class="num" style="text-align:right;"' : ' style="text-align:left;"') + '>' + esc(c.label || c.key) + '</th>';
        });

        var tb = '';
        if (!rows.length) {
            tb = '<tr><td colspan="' + Math.max(cols.length, 1) + '" class="text-center text-muted py-4">Tidak ada data transaksi untuk periode &amp; filter yang dipilih.</td></tr>';
        } else {
            rows.forEach(function(r) {
                var rt = r._row_type || 'data';
                if (rt === 'section') {
                    var secLbl = '';
                    for (var i = 0; i < cols.length; i++) {
                        if (r[cols[i].key]) { secLbl = r[cols[i].key]; break; }
                    }
                    tb += '<tr class="aol-gen-sec"><td colspan="' + Math.max(cols.length, 1) + '">' + esc(secLbl) + '</td></tr>';
                    return;
                }
                var cls = rt === 'subtotal' ? 'aol-gen-sub' : (rt === 'total' ? 'aol-gen-tot' : '');
                var drillAttr = '';
                if (Number(r._id_coa || 0) > 0) {
                    cls += ' acc-drill-row';
                    drillAttr = ' data-id-coa="' + Number(r._id_coa) + '" data-kode="' + esc(r.kode || r.kode_akun || '') + '" data-nama="' + esc(r.nama || r.nama_akun || '') + '" title="Klik untuk Drill-Down ke Buku Besar"';
                }
                tb += '<tr' + (cls ? ' class="' + cls.trim() + '"' : '') + drillAttr + '>';
                cols.forEach(function(c) {
                    var isNum = (c.type === 'num' || c.type === 'qty' || c.type === 'pct');
                    tb += '<td' + (isNum ? ' class="num"' : '') + '>' + fmtCell(r[c.key], c.type || 'text') + '</td>';
                });
                tb += '</tr>';
            });
        }

        if (totals && typeof totals === 'object' && Object.keys(totals).length > 0) {
            tb += '<tr class="aol-gen-tot">';
            cols.forEach(function(c) {
                var isNum = (c.type === 'num' || c.type === 'qty' || c.type === 'pct');
                var hasV = (totals[c.key] !== undefined && totals[c.key] !== null && totals[c.key] !== '');
                tb += '<td' + (isNum ? ' class="num"' : '') + '>' + (hasV ? fmtCell(totals[c.key], c.type || 'text') : '') + '</td>';
            });
            tb += '</tr>';
        }

        var html = '<div class="aol-paper-head">' +
            '<div class="aol-paper-company">' + esc(companyName) + '</div>' +
            '<div class="aol-paper-title">' + esc(d.title || 'Laporan') + '</div>' +
            '<div class="aol-paper-period">' + esc(d.period_label || '') + '</div>' +
            '</div>' +
            '<div class="aol-paper-meta">' + esc(d.meta || 'Mata Uang : Indonesian Rupiah') + ' &nbsp;|&nbsp; Total Baris : ' + rows.length + '</div>' +
            '<div style="overflow-x:auto;"><table class="aol-inv-table"><thead><tr>' + th + '</tr></thead><tbody>' + tb + '</tbody></table></div>' +
            '<div class="aol-paper-footer"><span>Tercetak pada ' + esc(nowStampIndo()) + '</span><span>Visi Accounting System Report</span><span>Halaman 1 dari 1</span></div>';
        $('#aolPaper').html(html);
    }

    function renderPaperExtra(repId, d) {
        var foot = '<div class="aol-paper-footer"><span>Tercetak pada ' + esc(nowStampIndo()) + '</span><span>Visi Accounting System Report</span><span>Halaman 1 dari 1</span></div>';
        var per  = 'Dari ' + esc(fmtDateIndo(d.tgl_dari)) + ' s/d ' + esc(fmtDateIndo(d.tgl_sampai));
        var head = function(title) {
            return '<div class="aol-paper-head"><div class="aol-paper-company">' + esc(companyName) + '</div><div class="aol-paper-title">' + esc(title) + '</div><div class="aol-paper-period">' + per + '</div></div><div class="aol-paper-meta">Mata Uang : Indonesian Rupiah</div>';
        };

        if (repId === 'laba_rugi_cabang') {
            $('#aolPaper').css('max-width', '1140px');
            var cols = d.columns || [], mx = d.matrix || {}, tot = d.totals || {};
            var th = '<th style="text-align:left;">Pos Laba / Rugi</th>';
            cols.forEach(function(c) { th += '<th style="text-align:right;">' + esc(c.nama) + '</th>'; });
            th += '<th style="text-align:right;">TOTAL</th>';
            var rowsDef = [
                ['pendapatan', 'Pendapatan', false], ['hpp', 'Beban Pokok Penjualan (HPP)', false],
                ['laba_kotor', 'LABA KOTOR', true], ['beban', 'Beban Operasional', false],
                ['pend_lain', 'Pendapatan Lain', false], ['beban_lain', 'Beban Lain', false],
                ['laba_bersih', 'LABA BERSIH', true]
            ];
            var tb = '';
            rowsDef.forEach(function(rd) {
                tb += '<tr' + (rd[2] ? ' style="background:#f1f5f9;font-weight:700;"' : '') + '><td>' + esc(rd[1]) + '</td>';
                cols.forEach(function(c) { tb += '<td class="num">' + fmtNum((mx[c.id] || {})[rd[0]] || 0) + '</td>'; });
                tb += '<td class="num font-weight-bold">' + fmtNum(tot[rd[0]] || 0) + '</td></tr>';
            });
            $('#aolPaper').html(head('Laba/Rugi per Cabang / Divisi') + '<table class="aol-inv-table"><thead><tr>' + th + '</tr></thead><tbody>' + tb + '</tbody></table>' + foot);
        } else if (repId === 'arus_kas_tak_langsung') {
            var tb = '' +
                '<tr class="aol-lr-cat"><td colspan="2">AKTIVITAS OPERASI</td></tr>' +
                '<tr class="aol-lr-child"><td>Arus Kas Bersih dari Aktivitas Operasi</td><td class="num">' + fmtNum(d.kas_operasi || 0) + '</td></tr>' +
                '<tr class="aol-lr-cat"><td colspan="2">AKTIVITAS INVESTASI</td></tr>' +
                '<tr class="aol-lr-child"><td>Arus Kas Bersih dari Aktivitas Investasi</td><td class="num">' + fmtNum(d.kas_investasi || 0) + '</td></tr>' +
                '<tr class="aol-lr-cat"><td colspan="2">AKTIVITAS PENDANAAN</td></tr>' +
                '<tr class="aol-lr-child"><td>Arus Kas Bersih dari Aktivitas Pendanaan</td><td class="num">' + fmtNum(d.kas_pendanaan || 0) + '</td></tr>' +
                '<tr class="aol-lr-subtotal"><td>Kenaikan / (Penurunan) Bersih Kas &amp; Bank</td><td class="num">' + fmtNum(d.kenaikan_kas || 0) + '</td></tr>' +
                '<tr><td>Saldo Kas &amp; Bank Awal Periode</td><td class="num">' + fmtNum(d.saldo_awal_kas || 0) + '</td></tr>' +
                '<tr class="aol-lr-grand"><td>SALDO KAS &amp; BANK AKHIR PERIODE</td><td class="num">' + fmtNum(d.saldo_akhir_kas || 0) + '</td></tr>';
            $('#aolPaper').html(head('Laporan Arus Kas (Metode Tak Langsung)') + '<table class="aol-lr-table"><thead><tr><th>Deskripsi</th><th class="num" style="width:190px;">Nilai (IDR)</th></tr></thead><tbody>' + tb + '</tbody></table>' + foot);
        } else if (repId === 'neraca_percobaan') {
            $('#aolPaper').css('max-width', '1140px');
            var rows = d.rows || [], t = d.totals || {}, tb = '';
            rows.forEach(function(r) {
                tb += '<tr><td>' + esc(r.kode_akun) + '</td><td>' + esc(r.nama_akun) + '</td>' +
                    '<td class="num">' + fmtNum(r.awal_dr) + '</td><td class="num">' + fmtNum(r.awal_cr) + '</td>' +
                    '<td class="num">' + fmtNum(r.mut_dr) + '</td><td class="num">' + fmtNum(r.mut_cr) + '</td>' +
                    '<td class="num">' + fmtNum(r.akhir_dr) + '</td><td class="num">' + fmtNum(r.akhir_cr) + '</td></tr>';
            });
            tb += '<tr style="background:#f1f5f9;font-weight:700;"><td colspan="2">TOTAL NERACA PERCOBAAN</td>' +
                '<td class="num">' + fmtNum(t.awal_dr) + '</td><td class="num">' + fmtNum(t.awal_cr) + '</td>' +
                '<td class="num">' + fmtNum(t.mut_dr) + '</td><td class="num">' + fmtNum(t.mut_cr) + '</td>' +
                '<td class="num">' + fmtNum(t.akhir_dr) + '</td><td class="num">' + fmtNum(t.akhir_cr) + '</td></tr>';
            $('#aolPaper').html(head('Neraca Percobaan (Trial Balance)') +
                '<table class="aol-inv-table"><thead><tr><th rowspan="2">Kode</th><th rowspan="2" style="text-align:left;">Nama Akun</th><th colspan="2">Saldo Awal</th><th colspan="2">Mutasi</th><th colspan="2">Saldo Akhir</th></tr><tr><th>Debit</th><th>Kredit</th><th>Debit</th><th>Kredit</th><th>Debit</th><th>Kredit</th></tr></thead><tbody>' + tb + '</tbody></table>' + foot);
        } else if (repId === 'rincian_buku_besar' || repId === 'rekening_koran') {
            $('#aolPaper').css('max-width', '1140px');
            var acs = d.accounts || [], body = '';
            if (!acs.length) {
                body = '<div class="text-center text-muted py-4">Tidak ada mutasi jurnal pada periode ini.</div>';
            } else {
                acs.forEach(function(ac) {
                    body += '<div style="font-weight:700;margin:14px 0 5px;color:#1e3a5f;">' + esc(ac.kode_akun + ' — ' + ac.nama_akun) + '</div>' +
                        '<table class="aol-inv-table"><thead><tr><th style="width:90px;">Tanggal</th><th style="width:130px;">No. Sumber</th><th style="width:95px;">Tipe</th><th style="text-align:left;">Keterangan</th><th>Debit</th><th>Kredit</th><th>Saldo</th></tr></thead><tbody>' +
                        '<tr style="background:#f8fafc;font-weight:600;"><td colspan="6">Saldo Awal</td><td class="num">' + fmtNum(ac.saldo_awal) + '</td></tr>';
                    (ac.lines || []).forEach(function(ln) {
                        body += '<tr><td>' + esc(ln.tgl_jurnal) + '</td><td>' + esc(ln.no_sumber) + '</td><td>' + esc(ln.tipe) + '</td><td>' + esc(ln.keterangan) + '</td>' +
                            '<td class="num">' + fmtNum(ln.debit_idr) + '</td><td class="num">' + fmtNum(ln.kredit_idr) + '</td><td class="num">' + fmtNum(ln.saldo_idr) + '</td></tr>';
                    });
                    body += '<tr style="background:#f1f5f9;font-weight:700;"><td colspan="4">Saldo Akhir ' + esc(ac.kode_akun) + '</td><td class="num">' + fmtNum(ac.total_debit) + '</td><td class="num">' + fmtNum(ac.total_kredit) + '</td><td class="num">' + fmtNum(ac.saldo_akhir) + '</td></tr></tbody></table>';
                });
            }
            $('#aolPaper').html(head(repId === 'rekening_koran' ? 'Rekening Koran / Histori Bank' : 'Rincian Buku Besar') + body + foot);
        } else if (repId === 'penjualan_barang') {
            var rows = d.rows || [], t = d.totals || {}, tb = '';
            rows.forEach(function(r) {
                tb += '<tr><td>' + esc(r.label) + '</td><td class="num">' + fmtQty(r.qty) + '</td><td class="num">' + fmtNum(r.penjualan) + '</td><td class="num">' + fmtNum(r.hpp) + '</td><td class="num font-weight-bold">' + fmtNum(r.laba_kotor) + '</td><td class="num">' + fmtNum(r.margin_pct) + '%</td></tr>';
            });
            tb += '<tr style="background:#f1f5f9;font-weight:700;"><td>TOTAL</td><td class="num">' + fmtQty(t.qty) + '</td><td class="num">' + fmtNum(t.penjualan) + '</td><td class="num">' + fmtNum(t.hpp) + '</td><td class="num">' + fmtNum(t.laba_kotor) + '</td><td class="num">-</td></tr>';
            $('#aolPaper').html(head('Penjualan & Laba Kotor per Barang') + '<table class="aol-inv-table"><thead><tr><th style="text-align:left;">Nama Barang</th><th>Qty</th><th>Penjualan</th><th>HPP</th><th>Laba Kotor</th><th>Margin</th></tr></thead><tbody>' + tb + '</tbody></table>' + foot);
        } else {
            var rows = d.rows || [], t = d.totals || {}, tb = '';
            var lblCol = (repId === 'penjualan_sales') ? 'Tenaga Penjual' : 'Pelanggan';
            rows.forEach(function(r) {
                tb += '<tr><td>' + esc(r.label) + '</td><td class="num">' + (r.cnt_inv || 0) + '</td><td class="num">' + fmtNum(r.dpp_idr) + '</td><td class="num">' + fmtNum(r.ppn_idr) + '</td><td class="num font-weight-bold">' + fmtNum(r.total_idr) + '</td><td class="num">' + fmtNum(r.bayar_idr) + '</td><td class="num">' + fmtNum(r.sisa_idr) + '</td></tr>';
            });
            tb += '<tr style="background:#f1f5f9;font-weight:700;"><td>TOTAL</td><td class="num">' + (t.cnt_inv || 0) + '</td><td class="num">' + fmtNum(t.dpp_idr) + '</td><td class="num">' + fmtNum(t.ppn_idr) + '</td><td class="num">' + fmtNum(t.total_idr) + '</td><td class="num">' + fmtNum(t.bayar_idr) + '</td><td class="num">' + fmtNum(t.sisa_idr) + '</td></tr>';
            $('#aolPaper').html(head('Penjualan per ' + lblCol) + '<table class="aol-inv-table"><thead><tr><th style="text-align:left;">' + lblCol + '</th><th>Faktur</th><th>DPP</th><th>PPN</th><th>Total</th><th>Terbayar</th><th>Sisa Piutang</th></tr></thead><tbody>' + tb + '</tbody></table>' + foot);
        }
    }

    function renderPaperLabaRugi(d) {
        var opt = d.options || {};
        var showKode = $('#colLrKode').is(':checked');
        var onlyTotal = !!opt.only_total;
        var showParent = opt.show_parent !== false;
        var showChild = opt.show_child !== false;
        var showParentBal = opt.show_parent_balance !== false;
        var periodeLabel = fmtDateIndo(d.tgl_dari) + ' - ' + fmtDateIndo(d.tgl_sampai);

        function secBlock(catTitle, parentTitle, rows, totalLbl, totalVal) {
            var h = '';
            h += '<tr class="aol-lr-cat"><td colspan="2">' + esc(catTitle) + '</td></tr>';
            if (!onlyTotal) {
                if (showParent) {
                    h += '<tr class="aol-lr-parent"><td>' + esc(parentTitle) + '</td><td class="num">' + (showParentBal ? fmtNum(totalVal) : '') + '</td></tr>';
                }
                if (showChild) {
                    if (!rows || !rows.length) {
                        h += '<tr class="aol-lr-child"><td class="text-muted"><em>(Tidak ada mutasi)</em></td><td class="num text-muted">0,00</td></tr>';
                    } else {
                        rows.forEach(function(r) {
                            var nm = (showKode ? (r.kode_akun + ' - ') : '') + r.nama_akun;
                            var drill = r.id_coa ? ' class="aol-lr-child acc-drill-row" data-id-coa="' + Number(r.id_coa) + '" data-kode="' + esc(r.kode_akun) + '" data-nama="' + esc(r.nama_akun) + '" title="Klik untuk Drill-Down ke Buku Besar"' : ' class="aol-lr-child"';
                            h += '<tr' + drill + '><td>' + esc(nm) + '</td><td class="num">' + fmtNum(r.nilai) + '</td></tr>';
                        });
                    }
                }
            }
            h += '<tr class="aol-lr-subtotal"><td>' + esc(totalLbl) + '</td><td class="num">' + fmtNum(totalVal) + '</td></tr>';
            return h;
        }

        var nonOpsNet = Number(d.total_pend_lain || 0) - Number(d.total_beban_lain || 0);
        var html = '<div class="aol-paper-head">' +
            '<div class="aol-paper-company">' + esc(companyName) + '</div>' +
            '<div class="aol-paper-title">Laba/Rugi (Standar)</div>' +
            '<div class="aol-paper-period">Dari ' + esc(fmtDateIndo(d.tgl_dari)) + ' s/d ' + esc(fmtDateIndo(d.tgl_sampai)) + '</div>' +
            '</div>' +
            '<div class="aol-paper-meta">Cabang : ' + esc(d.cabang_label || '[Semua Cabang]') + ' &nbsp;|&nbsp; Mata Uang : Indonesian Rupiah</div>' +
            '<table class="aol-lr-table"><thead><tr><th>Deskripsi</th><th class="num" style="width:210px;">' + esc(periodeLabel) + '</th></tr></thead><tbody>' +
            secBlock('PENDAPATAN', 'Pendapatan Operasional', d.sections.pendapatan, 'Jumlah Pendapatan', d.total_pendapatan) +
            secBlock('BEBAN POKOK PENJUALAN', 'Beban Pokok Penjualan', d.sections.hpp, 'Jumlah Beban Pokok Penjualan', d.total_hpp) +
            '<tr class="aol-lr-grand"><td>LABA KOTOR</td><td class="num">' + fmtNum(d.laba_kotor) + '</td></tr>' +
            secBlock('BEBAN OPERASIONAL', 'Beban Operasional', d.sections.beban_operasional, 'Jumlah Beban Operasional', d.total_beban_ops) +
            '<tr class="aol-lr-grand"><td>PENDAPATAN OPERASIONAL</td><td class="num">' + fmtNum(d.laba_operasional) + '</td></tr>' +
            '<tr class="aol-lr-cat"><td colspan="2">PENDAPATAN DAN BEBAN NON OPERASIONAL</td></tr>' +
            secBlock('Pendapatan Non Operasional', 'Pendapatan Diluar Usaha', d.sections.pendapatan_lain, 'Jumlah Pendapatan Non Operasional', d.total_pend_lain) +
            secBlock('Beban Non Operasional', 'Beban Diluar Usaha', d.sections.beban_lain, 'Jumlah Beban Non Operasional', d.total_beban_lain) +
            '<tr class="aol-lr-subtotal"><td>Jumlah Pendapatan dan Beban Non Operasional</td><td class="num">' + fmtNum(nonOpsNet) + '</td></tr>' +
            '<tr class="aol-lr-grand"><td>LABA BERSIH (Sebelum Pajak)</td><td class="num">' + fmtNum(d.laba_bersih) + '</td></tr>' +
            '<tr class="aol-lr-grand"><td>LABA BERSIH (Setelah Pajak)</td><td class="num">' + fmtNum(d.laba_bersih) + '</td></tr>' +
            '</tbody></table>' +
            '<div class="aol-paper-footer"><span>Tercetak pada ' + esc(nowStampIndo()) + '</span><span>Visi Accounting System Report</span><span>Halaman 1 dari 1</span></div>';

        $('#aolPaper').html(html);
    }

    function renderPaperNeracaSkontro(d) {
        var opt = d.options || {};
        var g = d.groups || {};
        var t = d.totals || {};
        var showKode = $('#colLrKode').is(':checked');
        var onlyTotal = !!opt.only_total;
        var showParent = opt.show_parent !== false;
        var showChild = opt.show_child !== false;
        var showParentBal = opt.show_parent_balance !== false;

        function grpBlock(groupTitle, parentTitle, rows, totalLbl, totalVal) {
            var h = '';
            h += '<tr class="aol-lr-parent"><td colspan="2" style="padding-top:8px;">' + esc(groupTitle) + '</td></tr>';
            if (!onlyTotal) {
                if (showParent && parentTitle) {
                    h += '<tr class="aol-lr-parent"><td style="padding-left:18px;">' + esc(parentTitle) + '</td><td class="num">' + (showParentBal ? fmtNum(totalVal) : '') + '</td></tr>';
                }
                if (showChild && rows && rows.length) {
                    rows.forEach(function(r) {
                        var nm = (showKode ? (r.kode_akun + ' - ') : '') + r.nama_akun;
                        var drill = r.id_coa ? ' class="aol-lr-child acc-drill-row" data-id-coa="' + Number(r.id_coa) + '" data-kode="' + esc(r.kode_akun) + '" data-nama="' + esc(r.nama_akun) + '" title="Klik untuk Drill-Down ke Buku Besar"' : ' class="aol-lr-child"';
                        h += '<tr' + drill + '><td style="padding-left:30px;">' + esc(nm) + '</td><td class="num">' + fmtNum(r.nilai) + '</td></tr>';
                    });
                }
            }
            h += '<tr class="aol-lr-subtotal"><td style="padding-left:12px;">' + esc(totalLbl) + '</td><td class="num">' + fmtNum(totalVal) + '</td></tr>';
            return h;
        }

        var leftRows = '' +
            '<tr class="aol-lr-cat"><td colspan="2">ASET</td></tr>' +
            '<tr class="aol-lr-cat"><td colspan="2" style="padding-left:8px;padding-top:4px;">ASET LANCAR</td></tr>' +
            grpBlock('Kas dan Setara Kas', 'Kas & Bank', g.kas_bank, 'Jumlah Kas dan Setara Kas', t.kas_bank) +
            grpBlock('Piutang Usaha', 'Piutang Usaha', g.piutang, 'Jumlah Piutang Usaha', t.piutang) +
            grpBlock('Persediaan', 'Persediaan', g.persediaan, 'Jumlah Persediaan', t.persediaan) +
            grpBlock('Aset Lancar Lainnya', 'Aset Lancar Lainnya', g.aset_lancar_lain, 'Jumlah Aset Lancar Lainnya', t.aset_lancar_lain) +
            '<tr class="aol-lr-subtotal"><td>Jumlah Aset Lancar</td><td class="num">' + fmtNum(d.total_aset_lancar) + '</td></tr>' +
            '<tr class="aol-lr-cat"><td colspan="2" style="padding-left:8px;">ASET TIDAK LANCAR</td></tr>' +
            grpBlock('Nilai Histori', 'Aset Tetap', g.aset_tetap, 'Jumlah Nilai Histori', t.aset_tetap) +
            grpBlock('Akumulasi Penyusutan', 'Akumulasi Depresiasi Aset Tetap', g.akum_penyusutan, 'Jumlah Akumulasi Penyusutan', t.akum_penyusutan) +
            '<tr class="aol-lr-subtotal"><td>Jumlah Aset Tidak Lancar</td><td class="num">' + fmtNum(d.total_aset_tidak_lancar) + '</td></tr>' +
            grpBlock('Aset Lainnya', '', g.aset_lainnya, 'Jumlah Aset Lainnya', d.total_aset_lainnya) +
            '<tr class="aol-lr-grand"><td>JUMLAH ASET</td><td class="num">' + fmtNum(d.total_aset) + '</td></tr>';

        var rightRows = '' +
            '<tr class="aol-lr-cat"><td colspan="2">LIABILITAS DAN EKUITAS</td></tr>' +
            '<tr class="aol-lr-cat"><td colspan="2" style="padding-left:8px;padding-top:4px;">LIABILITAS</td></tr>' +
            '<tr class="aol-lr-cat"><td colspan="2" style="padding-left:12px;padding-top:4px;">LIABILITAS JANGKA PENDEK</td></tr>' +
            grpBlock('Utang Usaha', 'Hutang Usaha', g.utang_usaha, 'Jumlah Utang', t.utang_usaha) +
            grpBlock('Kewajiban Jangka Pendek Lainnya', 'Kewajiban Jangka Pendek Lainnya', g.liabilitas_pendek_lain, 'Jumlah Kewajiban Jangka Pendek Lainnya', t.liabilitas_pendek_lain) +
            '<tr class="aol-lr-subtotal"><td>Jumlah Kewajiban Jangka Pendek</td><td class="num">' + fmtNum(d.total_liabilitas_pendek) + '</td></tr>' +
            '<tr class="aol-lr-cat"><td colspan="2" style="padding-left:12px;">LIABILITAS JANGKA PANJANG</td></tr>' +
            (g.liabilitas_panjang && g.liabilitas_panjang.length
                ? grpBlock('Kewajiban Jangka Panjang', '', g.liabilitas_panjang, 'Jumlah Kewajiban Jangka Panjang', d.total_liabilitas_panjang)
                : '<tr class="aol-lr-subtotal"><td style="padding-left:12px;">Jumlah Kewajiban Jangka Panjang</td><td class="num">' + fmtNum(d.total_liabilitas_panjang) + '</td></tr>') +
            '<tr class="aol-lr-subtotal"><td>Jumlah Kewajiban</td><td class="num">' + fmtNum(d.total_liabilitas) + '</td></tr>' +
            '<tr class="aol-lr-cat"><td colspan="2" style="padding-left:8px;">EKUITAS</td></tr>' +
            grpBlock('Modal', 'Modal', g.ekuitas, 'Jumlah Ekuitas', d.total_ekuitas) +
            '<tr class="aol-lr-grand"><td>JUMLAH LIABILITAS DAN EKUITAS</td><td class="num">' + fmtNum(d.total_liabilitas_ekuitas) + '</td></tr>';

        var balBadge = d.is_balanced
            ? '<span class="badge badge-success ml-2">SEIMBANG</span>'
            : '<span class="badge badge-danger ml-2">SELISIH Rp ' + fmtNum(d.selisih) + '</span>';

        var html = '<div class="aol-paper-head">' +
            '<div class="aol-paper-company">' + esc(companyName) + '</div>' +
            '<div class="aol-paper-title">Neraca (Induk Skontro)</div>' +
            '<div class="aol-paper-period">Per Tgl. ' + esc(fmtDateIndo(d.as_of)) + balBadge + '</div>' +
            '</div>' +
            '<div class="aol-paper-meta">Mata Uang : Indonesian Rupiah</div>' +
            '<div class="aol-skontro-grid">' +
                '<div class="aol-skontro-col"><table class="aol-lr-table"><thead><tr><th>Deskripsi</th><th class="num" style="width:140px;">Nilai (IDR)</th></tr></thead><tbody>' + leftRows + '</tbody></table></div>' +
                '<div class="aol-skontro-col"><table class="aol-lr-table"><thead><tr><th>Deskripsi</th><th class="num" style="width:140px;">Nilai (IDR)</th></tr></thead><tbody>' + rightRows + '</tbody></table></div>' +
            '</div>' +
            '<div class="aol-paper-footer"><span>Tercetak pada ' + esc(nowStampIndo()) + '</span><span>Visi Accounting System Report</span><span>Halaman 1 dari 1</span></div>';

        $('#aolPaper').css('max-width', '1120px').html(html);
    }

    function renderPaperGrafikPenjualan(d) {
        var items = d.items || [];
        var maxV = Math.max(Number(d.max_val || 0), 1);
        // Round axis max up nicely
        var step = Math.pow(10, Math.floor(Math.log10(maxV)));
        var axisMax = Math.ceil(maxV / step) * step;
        if (axisMax <= 0) axisMax = 1000000;

        var svgW = 780, svgH = 380, padL = 95, padR = 25, padT = 35, padB = 55;
        var chartW = svgW - padL - padR;
        var chartH = svgH - padT - padB;
        var ticks = 8;

        var svg = '<svg viewBox="0 0 ' + svgW + ' ' + svgH + '" style="width:100%;max-width:780px;height:auto;display:block;margin:16px auto;">';
        // Gridlines & Y labels
        for (var i = 0; i <= ticks; i++) {
            var yVal = (axisMax / ticks) * i;
            var yPos = padT + chartH - (chartH * (i / ticks));
            svg += '<line x1="' + padL + '" y1="' + yPos + '" x2="' + (svgW - padR) + '" y2="' + yPos + '" stroke="#e2e8f0" stroke-width="1"/>';
            svg += '<text x="' + (padL - 8) + '" y="' + (yPos + 4) + '" text-anchor="end" font-size="10" fill="#475569">' + Math.round(yVal).toLocaleString('id-ID') + '</text>';
        }
        // Y-axis title
        svg += '<text x="16" y="' + (padT + chartH / 2) + '" text-anchor="middle" font-size="11" font-weight="bold" fill="#334155" transform="rotate(-90 16 ' + (padT + chartH / 2) + ')">Penjualan</text>';
        // X-axis line
        svg += '<line x1="' + padL + '" y1="' + (padT + chartH) + '" x2="' + (svgW - padR) + '" y2="' + (padT + chartH) + '" stroke="#64748b" stroke-width="1.2"/>';

        var n = Math.max(items.length, 1);
        var slotW = chartW / n;
        var barW = Math.min(slotW * 0.62, 160);
        items.forEach(function(it, idx) {
            var val = Math.max(0, Number(it.nilai || 0));
            var bh = (val / axisMax) * chartH;
            var bx = padL + idx * slotW + (slotW - barW) / 2;
            var by = padT + chartH - bh;
            svg += '<rect x="' + bx + '" y="' + by + '" width="' + barW + '" height="' + bh + '" fill="#3366cc" rx="2"><title>' + esc(it.label) + ': Rp ' + fmtNum(val) + '</title></rect>';
            if (val > 0) {
                svg += '<text x="' + (bx + barW / 2) + '" y="' + (by - 6) + '" text-anchor="middle" font-size="10.5" font-weight="bold" fill="#1e293b">' + Math.round(val).toLocaleString('id-ID') + '</text>';
            }
            svg += '<text x="' + (bx + barW / 2) + '" y="' + (padT + chartH + 18) + '" text-anchor="middle" font-size="10.5" fill="#334155">' + esc(it.label) + '</text>';
        });
        svg += '<text x="' + (padL + chartW / 2) + '" y="' + (svgH - 10) + '" text-anchor="middle" font-size="11" font-weight="bold" fill="#334155">Bulan</text>';
        svg += '</svg>';

        var html = '<div class="aol-paper-head">' +
            '<div class="aol-paper-company">' + esc(companyName) + '</div>' +
            '<div class="aol-paper-title">Grafik Penjualan Bulanan</div>' +
            '<div class="aol-paper-period">Dari ' + esc(fmtDateIndo(d.tgl_dari)) + ' s/d ' + esc(fmtDateIndo(d.tgl_sampai)) + '</div>' +
            '</div>' +
            '<div class="aol-paper-meta">Cabang : ' + esc(d.cabang_label || '[Semua Cabang]') + ' &nbsp;|&nbsp; Total Penjualan : Rp ' + fmtNum(d.grand_total) + '</div>' +
            svg +
            '<div class="aol-paper-footer"><span>Tercetak pada ' + esc(nowStampIndo()) + '</span><span>Visi Accounting System Report</span><span>Halaman 1 dari 1</span></div>';

        $('#aolPaper').html(html);
    }

    function renderPaperNilaiPersediaan(d) {
        var rows = d.rows || [];
        var t = d.totals || {};
        var pg = d.pagination || { page: 1, per_page: 50, total_rows: rows.length, total_pages: 1 };

        var showKode = $('#colInvKode').is(':checked');
        var showAwal = $('#colInvAwal').is(':checked');
        var showMasuk = $('#colInvMasuk').is(':checked');
        var showKeluar = $('#colInvKeluar').is(':checked');
        var showAkhir = $('#colInvAkhir').is(':checked');

        // Pager dropdown ("Hal 1 - 50", dst)
        $('#aolPagerWrap').show();
        $('#aolPagerInfo').text('Total ' + pg.total_rows + ' barang');
        var pOpts = '';
        for (var p = 1; p <= pg.total_pages; p++) {
            var s = ((p - 1) * pg.per_page) + 1;
            var e = Math.min(p * pg.per_page, pg.total_rows);
            pOpts += '<option value="' + p + '"' + (p === pg.page ? ' selected' : '') + '>Hal ' + p + ' (' + s + '-' + e + ')</option>';
        }
        $('#aolPageSelect').html(pOpts);

        var th1 = '<th rowspan="2" style="text-align:left;">Nama Barang</th>';
        var th2 = '';
        if (showKode) th1 += '<th rowspan="2" style="width:115px;">Kode Barang</th>';
        if (showAwal) { th1 += '<th colspan="2">Saldo Awal</th>'; th2 += '<th style="width:68px;">Kuantitas</th><th style="width:110px;">Nilai</th>'; }
        if (showMasuk) { th1 += '<th colspan="2">Masuk</th>'; th2 += '<th style="width:68px;">Kuantitas</th><th style="width:110px;">Nilai</th>'; }
        if (showKeluar) { th1 += '<th colspan="2">Keluar</th>'; th2 += '<th style="width:68px;">Kuantitas</th><th style="width:110px;">Nilai</th>'; }
        if (showAkhir) { th1 += '<th colspan="2">Saldo Akhir</th>'; th2 += '<th style="width:68px;">Kuantitas</th><th style="width:110px;">Nilai</th>'; }

        var colSpan = 1 + (showKode ? 1 : 0) + (showAwal ? 2 : 0) + (showMasuk ? 2 : 0) + (showKeluar ? 2 : 0) + (showAkhir ? 2 : 0);
        var tb = '';
        if (!rows.length) {
            tb = '<tr><td colspan="' + colSpan + '" class="text-center text-muted py-4">Tidak ada data persediaan pada periode &amp; filter ini.</td></tr>';
        } else {
            rows.forEach(function(r) {
                tb += '<tr><td>' + esc(r.nama_barang) + '</td>';
                if (showKode) tb += '<td>' + esc(r.kode_barang) + '</td>';
                if (showAwal) tb += '<td class="num">' + fmtQty(r.qty_awal) + '</td><td class="num">' + fmtNum(r.nilai_awal) + '</td>';
                if (showMasuk) tb += '<td class="num">' + fmtQty(r.qty_masuk) + '</td><td class="num">' + fmtNum(r.nilai_masuk) + '</td>';
                if (showKeluar) tb += '<td class="num">' + fmtQty(r.qty_keluar) + '</td><td class="num">' + fmtNum(r.nilai_keluar) + '</td>';
                if (showAkhir) tb += '<td class="num">' + fmtQty(r.qty_akhir) + '</td><td class="num font-weight-bold">' + fmtNum(r.nilai_akhir) + '</td>';
                tb += '</tr>';
            });
            // Total row
            tb += '<tr style="background:#f1f5f9;font-weight:700;"><td' + (showKode ? ' colspan="2"' : '') + '>TOTAL KESELURUHAN (' + pg.total_rows + ' Barang)</td>';
            if (showAwal) tb += '<td class="num">' + fmtQty(t.qty_awal) + '</td><td class="num">' + fmtNum(t.nilai_awal) + '</td>';
            if (showMasuk) tb += '<td class="num">' + fmtQty(t.qty_masuk) + '</td><td class="num">' + fmtNum(t.nilai_masuk) + '</td>';
            if (showKeluar) tb += '<td class="num">' + fmtQty(t.qty_keluar) + '</td><td class="num">' + fmtNum(t.nilai_keluar) + '</td>';
            if (showAkhir) tb += '<td class="num">' + fmtQty(t.qty_akhir) + '</td><td class="num">' + fmtNum(t.nilai_akhir) + '</td>';
            tb += '</tr>';
        }

        var html = '<div class="aol-paper-head">' +
            '<div class="aol-paper-company">' + esc(companyName) + '</div>' +
            '<div class="aol-paper-title">Nilai Persediaan</div>' +
            '<div class="aol-paper-period">Dari ' + esc(fmtDateIndo(d.tgl_dari)) + ' s/d ' + esc(fmtDateIndo(d.tgl_sampai)) + '</div>' +
            '</div>' +
            '<div class="aol-paper-meta">Kategori : ' + esc(d.kategori_label || '[Semua Kategori]') + ' &nbsp;|&nbsp; Mata Uang : Indonesian Rupiah</div>' +
            '<table class="aol-inv-table"><thead><tr>' + th1 + '</tr><tr>' + th2 + '</tr></thead><tbody>' + tb + '</tbody></table>' +
            '<div class="aol-paper-footer"><span>Tercetak pada ' + esc(nowStampIndo()) + '</span><span>Visi Accounting System Report</span><span>Halaman ' + pg.page + ' dari ' + pg.total_pages + '</span></div>';

        $('#aolPaper').html(html);
    }

    // Event Bindings
    $('#aolSidebar').on('click', '.aol-cat-item', function() {
        activeCat = $(this).data('cat');
        $('#aolSidebar .aol-cat-item').removeClass('active');
        $(this).addClass('active');
        $('#aolSearchInput').val('');
        renderCatalog();
    });

    $('#aolSearchInput').on('input', renderCatalog);

    $('#aolCatalogBody').on('click', '.aol-mem-del', function(e) {
        e.stopPropagation();
        var memId = parseInt($(this).data('del-mem'), 10);
        if (!memId || !confirm('Hapus shortcut laporan ini dari Memorize?')) return;
        $.post(baseUrl + 'acc_laporan/ajax_memorize_delete/' + memId, function(res) {
            if (res && res.status === 'success') {
                memorizeList = res.data || [];
                renderCatalog();
            } else {
                alert((res && res.msg) || 'Gagal menghapus Memorize.');
            }
        }, 'json');
    });

    $('#aolCatalogBody').on('click', '.aol-card', function() {
        var action = $(this).data('action');
        var repId  = $(this).data('rep-id');
        var url    = $(this).data('url');
        var rawParams = $(this).attr('data-saved-params');
        var savedParams = null;
        if (rawParams) {
            try { savedParams = JSON.parse(rawParams); } catch (e) { savedParams = null; }
        }
        if (action === 'modal') {
            openParamModal(repId, savedParams);
        } else if (action === 'classic_tab') {
            showClassicMode(repId);
        } else if (action === 'url' && url) {
            window.location.href = url;
        }
    });

    $('#btnAolMemorize').on('click', function() {
        if (!currentReportId) return;
        var def = findCatalogDef(currentReportId);
        var defaultTitle = def ? def.title : currentReportId;
        var judul = prompt('Simpan laporan ini ke Memorize dengan nama:', defaultTitle);
        if (!judul || !judul.trim()) return;
        $.post(baseUrl + 'acc_laporan/ajax_memorize_save', {
            report_id: currentReportId,
            judul_custom: judul.trim(),
            kategori: def ? def.cat : 'keuangan',
            deskripsi: def ? def.desc : 'Laporan tersimpan',
            params_json: JSON.stringify(getCurrentParamsObj())
        }, function(res) {
            if (res && res.status === 'success') {
                memorizeList = (res.data && res.data.list) ? res.data.list : memorizeList;
                updateCatCounts();
                alert('Berhasil disimpan ke tab Memorize!');
            } else {
                alert((res && res.msg) || 'Gagal menyimpan Memorize.');
            }
        }, 'json');
    });

    $('#btnParamTampilkan').on('click', function() {
        $('#modalParamLaporan').modal('hide');
        runAccurateReport(1);
    });

    $('#btnAolBack').on('click', showCatalogMode);
    $('#btnAolOpenParam').on('click', function() { openParamModal(currentReportId); });
    $('#btnAolRefresh').on('click', function() { runAccurateReport(currentInvPage); });
    $('#aolPageSelect').on('change', function() { runAccurateReport(parseInt($(this).val(), 10) || 1); });
    $('#btnAolZoomIn').on('click', function() { currentZoom = Math.min(1.4, currentZoom + 0.1); $('#aolPaper').css('transform', 'scale(' + currentZoom + ')'); });
    $('#btnAolZoomOut').on('click', function() { currentZoom = Math.max(0.7, currentZoom - 0.1); $('#aolPaper').css('transform', 'scale(' + currentZoom + ')'); });

    var reportTypeMap = {
        laba_rugi_standar: 'laba_rugi',
        laba_rugi_cabang: 'laba_rugi_cabang',
        neraca_skontro: 'neraca_skontro',
        neraca_percobaan: 'neraca_percobaan',
        rincian_buku_besar: 'rincian_buku_besar',
        rekening_koran: 'rekening_koran',
        grafik_penjualan: 'grafik_penjualan',
        penjualan_pelanggan: 'penjualan_pelanggan',
        penjualan_barang: 'penjualan_barang',
        penjualan_sales: 'penjualan_sales',
        nilai_persediaan: 'nilai_persediaan'
    };

    $('#btnAolPrint').on('click', function() {
        var tp = reportTypeMap[currentReportId] || currentReportId || 'laba_rugi';
        window.open(baseUrl + 'acc_laporan/print_report?type=' + encodeURIComponent(tp) + '&' + buildQueryString(), '_blank');
    });

    $('#btnAolExcel').on('click', function() {
        var tp = reportTypeMap[currentReportId] || currentReportId || 'laba_rugi';
        window.location.href = baseUrl + 'acc_laporan/export_excel?type=' + encodeURIComponent(tp) + '&' + buildQueryString();
    });

    $('#btnSwitchClassic').on('click', function() { showClassicMode('tab-lr'); });
    $('#btnBackToAccurateCatalog').on('click', showCatalogMode);

    renderCatalog();
});
</script>
