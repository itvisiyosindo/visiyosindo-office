<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-boxes"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-boxes"></i></div>
            <div>
                <h3 class="acc-topbar-title">Valuasi Persediaan & Kartu Stok Bernilai Rupiah</h3>
                <div class="acc-topbar-sub">Persediaan &raquo; Kartu Stok & Valuasi HPP &bull; Metode Aktif: <span class="acc-badge acc-badge-crimson"><?= htmlspecialchars($metode_hpp) ?></span></div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('stock_gudang/show/default') ?>" class="btn-acc-outline"><i class="fas fa-warehouse"></i> Stock Gudang (Qty)</a>
            <a href="<?= base_url('acc_penyesuaian_stok') ?>" class="btn-acc-outline"><i class="fas fa-sliders-h"></i> Penyesuaian Stok</a>
            <a href="<?= base_url('acc_persediaan/download_hpp_template') ?>" class="btn-acc-outline"><i class="fas fa-file-download text-primary"></i> Template HPP Excel</a>
            <button type="button" class="btn-acc-outline" id="btnImportHpp"><i class="fas fa-file-import text-success"></i> Import HPP</button>
            <button type="button" class="btn-acc-success" id="btnExportInv"><i class="fas fa-file-excel"></i> Export Excel</button>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-tabs" id="invTabs">
            <button type="button" class="acc-tab-btn active" data-tab="tab-val">
                <i class="fas fa-coins"></i> Valuasi Persediaan (Qty + Rp)
            </button>
            <button type="button" class="acc-tab-btn" data-tab="tab-ks">
                <i class="fas fa-clipboard-list"></i> Kartu Stok Bernilai
            </button>
            <button type="button" class="acc-tab-btn" data-tab="tab-cutoff">
                <i class="fas fa-flag-checkered"></i> Cut-Off Stok Awal (Dari Gudang Fisik)
            </button>
        </div>

        <div class="acc-card-body">
            <!-- TAB 1: VALUASI PERSEDIAAN -->
            <div class="acc-tab-pane active" id="tab-val">
                <div class="acc-kpi-strip mb-3">
                    <div class="acc-kpi-mini">
                        <div>
                            <div class="acc-kpi-mini-label">SKU Aktif / Belum HPP</div>
                            <div class="acc-kpi-mini-val"><span id="valKpiSku">0</span> <small class="text-warning" style="font-size:12px;">(<span id="valKpiUninit">0</span> belum HPP)</small></div>
                        </div>
                        <div class="acc-kpi-mini-icon" style="background:#eff6ff;color:#2563eb;"><i class="fas fa-cubes"></i></div>
                    </div>
                    <div class="acc-kpi-mini">
                        <div>
                            <div class="acc-kpi-mini-label">Total Qty Layer / Fisik</div>
                            <div class="acc-kpi-mini-val"><span id="valKpiQty">0</span> / <small id="valKpiPhys">0</small></div>
                        </div>
                        <div class="acc-kpi-mini-icon" style="background:#f1f5f9;color:#334155;"><i class="fas fa-boxes"></i></div>
                    </div>
                    <div class="acc-kpi-mini">
                        <div>
                            <div class="acc-kpi-mini-label">Total Valuasi Stok (Rp)</div>
                            <div class="acc-kpi-mini-val text-success" style="font-size:16px;" id="valKpiRp">Rp 0</div>
                        </div>
                        <div class="acc-kpi-mini-icon" style="background:#ecfdf5;color:#059669;"><i class="fas fa-money-bill-wave"></i></div>
                    </div>
                    <div class="acc-kpi-mini">
                        <div>
                            <div class="acc-kpi-mini-label">Saldo GL Akun Persediaan</div>
                            <div class="acc-kpi-mini-val" style="font-size:15px;" id="valKpiGl">Rp 0</div>
                            <small id="valKpiSelisih" class="text-muted" style="font-size:11px;">Selisih: Rp 0</small>
                        </div>
                        <div class="acc-kpi-mini-icon" style="background:#fef2f2;color:#c62828;"><i class="fas fa-balance-scale"></i></div>
                    </div>
                </div>

                <div class="acc-filter-bar px-0 pt-0 border-0 mb-2">
                    <div style="width:200px;">
                        <select id="valGudang" class="form-control">
                            <option value="0">-- Semua Gudang --</option>
                            <?php foreach ($gudang_list as $g): ?>
                                <option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="width:190px;">
                        <select id="valKategori" class="form-control">
                            <option value="0">-- Semua Kategori --</option>
                            <?php foreach ($kategori_list as $k): ?>
                                <option value="<?= (int) $k->id_kategori ?>"><?= htmlspecialchars($k->nama_kategori) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="flex:1 1 200px;">
                        <input type="text" id="valKeyword" class="form-control" placeholder="Cari kode atau nama barang...">
                    </div>
                    <div class="custom-control custom-checkbox pt-1">
                        <input type="checkbox" class="custom-control-input" id="valOnlyStock" checked>
                        <label class="custom-control-label" for="valOnlyStock" style="font-size:12.5px;">Hanya yang berstok</label>
                    </div>
                    <button type="button" class="btn-acc-navy" id="btnReloadVal"><i class="fas fa-sync-alt"></i> Filter</button>
                </div>

                <div class="acc-table-wrap border rounded">
                    <table class="acc-table">
                        <thead>
                            <tr>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th class="text-right">Stok Fisik Gudang</th>
                                <th class="text-right">Qty Layer HPP</th>
                                <th class="text-right">HPP / Unit (IDR)</th>
                                <th class="text-right">Total Nilai Stok (IDR)</th>
                                <th class="text-center" style="width:110px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyValuation">
                            <tr><td colspan="8" class="text-center py-4 text-muted">Memuat valuasi stok...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: KARTU STOK BERNILAI -->
            <div class="acc-tab-pane" id="tab-ks">
                <div class="acc-filter-bar px-0 pt-0 border-0 mb-3">
                    <div style="flex:1 1 280px; max-width:360px;">
                        <select id="ksBarang" class="form-control">
                            <?php foreach ($barang_list as $b): ?>
                                <option value="<?= (int) $b->id_barang ?>" <?= (int) $default_barang === (int) $b->id_barang ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($b->kode_barang . ' - ' . $b->nama_barang) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="width:185px;">
                        <select id="ksGudang" class="form-control">
                            <option value="0">-- Semua Gudang --</option>
                            <?php foreach ($gudang_list as $g): ?>
                                <option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="width:140px;"><input type="date" id="ksDari" class="form-control" value="<?= htmlspecialchars($tgl_dari) ?>"></div>
                    <div style="width:140px;"><input type="date" id="ksSampai" class="form-control" value="<?= htmlspecialchars($tgl_sampai) ?>"></div>
                    <button type="button" class="btn-acc-primary" id="btnLoadKs"><i class="fas fa-search"></i> Tampilkan</button>
                </div>

                <div class="acc-kpi-strip mb-3">
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Saldo Awal</div><div class="acc-kpi-mini-val" style="font-size:15px;" id="ksOpen">0 | Rp 0</div></div></div>
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Total Masuk</div><div class="acc-kpi-mini-val text-primary" style="font-size:15px;" id="ksIn">0 | Rp 0</div></div></div>
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Total Keluar</div><div class="acc-kpi-mini-val text-danger" style="font-size:15px;" id="ksOut">0 | Rp 0</div></div></div>
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Saldo Akhir</div><div class="acc-kpi-mini-val text-success" style="font-size:15px;" id="ksEnd">0 | Rp 0</div></div></div>
                </div>

                <div class="acc-table-wrap border rounded">
                    <table class="acc-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Gudang</th>
                                <th>Jenis</th>
                                <th>No. Dokumen / Batch</th>
                                <th class="text-right">Masuk</th>
                                <th class="text-right">Keluar</th>
                                <th class="text-right">HPP / Unit</th>
                                <th class="text-right">Nilai Mutasi (Rp)</th>
                                <th class="text-right">Saldo Qty</th>
                                <th class="text-right">Saldo Nilai (Rp)</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyKs">
                            <tr><td colspan="10" class="text-center py-4 text-muted">Pilih barang dan klik Tampilkan.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: CUT-OFF STOK AWAL DARI GUDANG FISIK -->
            <div class="acc-tab-pane" id="tab-cutoff">
                <div class="alert alert-info mb-3" style="font-size:12.5px;">
                    <strong>Inisialisasi Nilai Persediaan Cut-Off 31 Des 2026:</strong> Tarik seluruh stok fisik gudang yang sudah ada di sistem Office VYM, isi/import harga pokok per unit dari Accurate, lalu klik <strong>Posting Saldo Awal Stok</strong>.
                </div>
                <div class="acc-filter-bar px-0 pt-0 border-0 mb-3">
                    <div style="width:170px;">
                        <label class="acc-form-label mb-0" style="font-size:11px;">Tgl Cut-Off</label>
                        <input type="date" id="coTgl" class="form-control" value="<?= htmlspecialchars($default_cutoff) ?>">
                    </div>
                    <div style="width:210px;">
                        <label class="acc-form-label mb-0" style="font-size:11px;">Filter Gudang</label>
                        <select id="coGudang" class="form-control">
                            <option value="0">-- Semua Gudang --</option>
                            <?php foreach ($gudang_list as $g): ?>
                                <option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="pt-3">
                        <button type="button" class="btn-acc-outline" id="btnLoadSnapshot"><i class="fas fa-sync"></i> Tarik Stok Fisik Gudang</button>
                    </div>
                    <div class="pt-3 custom-control custom-checkbox ml-2">
                        <input type="checkbox" class="custom-control-input" id="coPostJournal" checked>
                        <label class="custom-control-label" for="coPostJournal" style="font-size:12.5px;">Auto-Jurnal (Dr Persediaan / Cr 3-1002 Ekuitas)</label>
                    </div>
                    <div class="pt-3 ml-auto">
                        <button type="button" class="btn-acc-primary" id="btnPostOpeningStock"><i class="fas fa-check-double"></i> Posting Saldo Awal Stok</button>
                    </div>
                </div>

                <form id="formOpeningStock">
                    <div class="acc-table-wrap border rounded">
                        <table class="acc-table">
                            <thead>
                                <tr>
                                    <th>Gudang</th>
                                    <th>Kode & Nama Barang</th>
                                    <th class="text-right">Stok Fisik</th>
                                    <th class="text-right">Sudah Terlayer</th>
                                    <th class="text-right" style="width:175px;">HPP / Unit (IDR)</th>
                                    <th class="text-right" style="width:165px;">Total Nilai (IDR)</th>
                                </tr>
                            </thead>
                            <tbody id="tbodySnapshot">
                                <tr><td colspan="6" class="text-center py-4 text-muted">Klik "Tarik Stok Fisik Gudang" untuk memuat data.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit HPP & Pemetaan COA Barang -->
<div class="modal fade" id="modalEditCost" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header acc-modal-header">
                <h5 class="modal-title"><i class="fas fa-edit mr-2"></i>Pengaturan HPP & Akun Barang</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formEditCost">
                <input type="hidden" name="id_barang" id="ec_id_barang">
                <div class="modal-body">
                    <div class="font-weight-bold mb-3" id="ec_nama_barang">-</div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="acc-form-label">Harga Beli Terakhir (IDR)</label>
                            <input type="number" step="0.01" class="form-control text-right" name="harga_beli_terakhir" id="ec_harga">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="acc-form-label">HPP Rata-Rata / Awal (IDR)</label>
                            <input type="number" step="0.01" class="form-control text-right" name="avg_cost_idr" id="ec_avg">
                        </div>
                        <div class="col-md-12 form-group">
                            <label class="acc-form-label">Akun Persediaan Khusus (Opsional, kosongkan = Default)</label>
                            <select class="form-control" name="id_coa_persediaan" id="ec_coa_inv">
                                <option value="0">-- Gunakan Default Preferensi --</option>
                                <?php foreach ($coa_options as $c): ?>
                                    <option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-12 form-group">
                            <label class="acc-form-label">Akun Penjualan Khusus (Opsional)</label>
                            <select class="form-control" name="id_coa_penjualan" id="ec_coa_jual">
                                <option value="0">-- Gunakan Default Preferensi --</option>
                                <?php foreach ($coa_options as $c): ?>
                                    <option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-12 form-group mb-0">
                            <label class="acc-form-label">Akun HPP Khusus (Opsional)</label>
                            <select class="form-control" name="id_coa_hpp" id="ec_coa_hpp">
                                <option value="0">-- Gunakan Default Preferensi --</option>
                                <?php foreach ($coa_options as $c): ?>
                                    <option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn-acc-outline" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-acc-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Import Excel HPP -->
<div class="modal fade" id="modalImportHpp" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header acc-modal-header">
                <h5 class="modal-title"><i class="fas fa-file-import mr-2"></i>Import Master HPP Barang</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formImportHpp" enctype="multipart/form-data">
                <div class="modal-body">
                    <p class="text-muted" style="font-size:12.5px;">Gunakan <a href="<?= base_url('acc_persediaan/download_hpp_template') ?>">Template HPP Excel</a> untuk mengisi Harga Beli Terakhir & HPP Awal per kode barang secara massal.</p>
                    <input type="file" name="file_hpp" class="form-control" accept=".xlsx,.xls,.csv" required>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn-acc-outline" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-acc-primary">Import HPP</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var activeTab = 'tab-val';

    if ($.fn.select2) {
        $('#ksBarang').select2({ width: '100%' });
    }

    function esc(s) {
        if (s === null || s === undefined) return '';
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function fmtNum(v, dec) {
        dec = (dec === undefined) ? 2 : dec;
        return Number(v || 0).toLocaleString('id-ID', { minimumFractionDigits: dec, maximumFractionDigits: dec });
    }

    function loadValuation() {
        $('#tbodyValuation').html('<tr><td colspan="8" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Menghitung valuasi stok...</td></tr>');
        $.getJSON(baseUrl + 'acc_persediaan/ajax_valuation', {
            id_gudang: $('#valGudang').val(),
            id_kategori: $('#valKategori').val(),
            keyword: $('#valKeyword').val(),
            only_stock: $('#valOnlyStock').is(':checked') ? 1 : 0
        }, function(res) {
            if (res.status !== 'success') return;
            var d = res.data;
            var st = d.stats || {};
            $('#valKpiSku').text(st.total_sku || 0);
            $('#valKpiUninit').text(st.uninit_count || 0);
            $('#valKpiQty').text(fmtNum(st.total_qty, 0));
            $('#valKpiPhys').text(fmtNum(st.total_phys, 0));
            $('#valKpiRp').text('Rp ' + fmtNum(st.total_value));
            $('#valKpiGl').text('Rp ' + fmtNum(st.gl_balance));
            $('#valKpiSelisih').text('Selisih vs GL: Rp ' + fmtNum(st.selisih_gl));

            var rows = d.rows || [];
            if (!rows.length) {
                $('#tbodyValuation').html('<tr><td colspan="8" class="text-center py-4 text-muted">Tidak ada data barang berstok.</td></tr>');
                return;
            }
            var html = '';
            rows.forEach(function(r) {
                html += '<tr>' +
                    '<td class="acc-code">' + esc(r.kode_barang) + '</td>' +
                    '<td class="font-weight-semibold">' + esc(r.nama_barang) + ' <small class="text-muted">(' + esc(r.nama_satuan || 'Unit') + ')</small></td>' +
                    '<td>' + esc(r.nama_kategori || '-') + '</td>' +
                    '<td class="acc-num">' + fmtNum(r.phys_qty, 0) + '</td>' +
                    '<td class="acc-num font-weight-semibold">' + fmtNum(r.layer_qty, 0) + '</td>' +
                    '<td class="acc-num">Rp ' + fmtNum(r.unit_cost_eff) + '</td>' +
                    '<td class="acc-num font-weight-bold text-success">Rp ' + fmtNum(r.layer_value) + '</td>' +
                    '<td class="text-center"><div class="btn-group btn-group-sm">' +
                    '<button type="button" class="btn btn-outline-info btn-ks-drill" data-id="' + r.id_barang + '" title="Kartu Stok"><i class="fas fa-clipboard-list"></i></button>' +
                    '<button type="button" class="btn btn-outline-primary btn-edit-cost" data-id="' + r.id_barang + '" data-nama="' + esc(r.kode_barang + ' - ' + r.nama_barang) + '" data-harga="' + r.harga_beli_terakhir + '" data-avg="' + r.avg_cost_idr + '" data-cinv="' + (r.id_coa_persediaan || 0) + '" data-cjual="' + (r.id_coa_penjualan || 0) + '" data-chpp="' + (r.id_coa_hpp || 0) + '" title="Edit HPP & COA"><i class="fas fa-edit"></i></button>' +
                    '</div></td></tr>';
            });
            $('#tbodyValuation').html(html);
        });
    }

    function loadStockCard() {
        $('#tbodyKs').html('<tr><td colspan="10" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat kartu stok...</td></tr>');
        $.getJSON(baseUrl + 'acc_persediaan/ajax_stock_card', {
            id_barang: $('#ksBarang').val(),
            id_gudang: $('#ksGudang').val(),
            tgl_dari: $('#ksDari').val(),
            tgl_sampai: $('#ksSampai').val()
        }, function(res) {
            if (res.status !== 'success') {
                $('#tbodyKs').html('<tr><td colspan="10" class="text-center py-4 text-danger">' + esc(res.msg) + '</td></tr>');
                return;
            }
            var d = res.data;
            $('#ksOpen').text(fmtNum(d.open_qty, 0) + ' | Rp ' + fmtNum(d.open_val));
            $('#ksIn').text(fmtNum(d.sum_in_qty, 0) + ' | Rp ' + fmtNum(d.sum_in_val));
            $('#ksOut').text(fmtNum(d.sum_out_qty, 0) + ' | Rp ' + fmtNum(d.sum_out_val));
            $('#ksEnd').text(fmtNum(d.end_qty, 0) + ' | Rp ' + fmtNum(d.end_val));

            var html = '<tr class="bg-light font-weight-semibold"><td>' + esc($('#ksDari').val().split('-').reverse().join('/')) + '</td><td>-</td><td><span class="acc-badge acc-badge-system">SALDO AWAL</span></td><td>Saldo Awal Periode</td><td class="acc-num">-</td><td class="acc-num">-</td><td class="acc-num">-</td><td class="acc-num">-</td><td class="acc-num">' + fmtNum(d.open_qty, 0) + '</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(d.open_val) + '</td></tr>';
            var rows = d.rows || [];
            if (!rows.length) {
                html += '<tr><td colspan="10" class="text-center py-3 text-muted">Belum ada mutasi stok pada periode ini.</td></tr>';
            } else {
                rows.forEach(function(r) {
                    var tgl = r.tgl_transaksi ? r.tgl_transaksi.split('-').reverse().join('/') : '-';
                    var doc = esc(r.sumber_no || r.sumber_modul);
                    if (r.no_batch) doc += ' <small class="text-muted">(Batch: ' + esc(r.no_batch) + ')</small>';
                    if (r.id_jurnal) doc += ' <a href="' + baseUrl + 'acc_jurnal?view_id=' + r.id_jurnal + '" class="acc-badge acc-badge-active ml-1">' + esc(r.no_jurnal || 'Jurnal') + '</a>';
                    html += '<tr>' +
                        '<td>' + tgl + '</td>' +
                        '<td>' + esc(r.nama_gudang || '-') + '</td>' +
                        '<td><span class="acc-badge acc-badge-system">' + esc(r.jenis_mutasi) + '</span></td>' +
                        '<td>' + doc + '</td>' +
                        '<td class="acc-num text-primary">' + (parseFloat(r.qty_masuk) > 0 ? fmtNum(r.qty_masuk, 0) : '-') + '</td>' +
                        '<td class="acc-num text-danger">' + (parseFloat(r.qty_keluar) > 0 ? fmtNum(r.qty_keluar, 0) : '-') + '</td>' +
                        '<td class="acc-num">Rp ' + fmtNum(r.unit_cost_idr) + '</td>' +
                        '<td class="acc-num">Rp ' + fmtNum(r.nilai_mutasi_idr) + '</td>' +
                        '<td class="acc-num font-weight-bold">' + fmtNum(r.run_qty, 0) + '</td>' +
                        '<td class="acc-num font-weight-bold text-success">Rp ' + fmtNum(r.run_val) + '</td>' +
                        '</tr>';
                });
            }
            $('#tbodyKs').html(html);
        });
    }

    function loadPhysicalSnapshot() {
        $('#tbodySnapshot').html('<tr><td colspan="6" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Menarik stok gudang...</td></tr>');
        $.getJSON(baseUrl + 'acc_persediaan/ajax_load_physical_snapshot', { id_gudang: $('#coGudang').val() }, function(res) {
            if (res.status !== 'success') return;
            var rows = res.data || [];
            if (!rows.length) {
                $('#tbodySnapshot').html('<tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada stok fisik di gudang yang dipilih.</td></tr>');
                return;
            }
            var html = '';
            rows.forEach(function(r) {
                var qtyUnlayered = Math.max(0, parseFloat(r.phys_qty) - parseFloat(r.layer_qty));
                var cost = parseFloat(r.suggested_cost || 0);
                var tot = qtyUnlayered * cost;
                html += '<tr>' +
                    '<td>' + esc(r.nama_gudang || '-') + '<input type="hidden" name="id_gudang[]" value="' + r.id_gudang + '"></td>' +
                    '<td><span class="acc-code">' + esc(r.kode_barang) + '</span> ' + esc(r.nama_barang) + '<input type="hidden" name="id_barang[]" value="' + r.id_barang + '"></td>' +
                    '<td class="acc-num font-weight-semibold">' + fmtNum(r.phys_qty, 0) + '</td>' +
                    '<td class="acc-num">' + fmtNum(r.layer_qty, 0) + '</td>' +
                    '<td><input type="hidden" name="qty[]" value="' + qtyUnlayered + '"><input type="number" step="0.01" class="form-control form-control-sm text-right co-cost" data-qty="' + qtyUnlayered + '" name="unit_cost_idr[]" value="' + (cost > 0 ? cost : '') + '" placeholder="0.00" ' + (qtyUnlayered <= 0 ? 'readonly' : '') + '></td>' +
                    '<td class="acc-num font-weight-bold co-row-tot">Rp ' + fmtNum(tot) + '</td>' +
                    '</tr>';
            });
            $('#tbodySnapshot').html(html);
        });
    }

    $('#invTabs .acc-tab-btn').on('click', function() {
        activeTab = $(this).data('tab');
        $('#invTabs .acc-tab-btn').removeClass('active');
        $(this).addClass('active');
        $('.acc-tab-pane').removeClass('active');
        $('#' + activeTab).addClass('active');
        if (activeTab === 'tab-val') loadValuation();
        else if (activeTab === 'tab-ks') loadStockCard();
    });

    $('#btnReloadVal').on('click', loadValuation);
    $('#valGudang, #valKategori, #valOnlyStock').on('change', loadValuation);
    $('#btnLoadKs').on('click', loadStockCard);
    $('#ksBarang, #ksGudang').on('change', loadStockCard);
    $('#btnLoadSnapshot').on('click', loadPhysicalSnapshot);

    $(document).on('click', '.btn-ks-drill', function() {
        $('#ksBarang').val($(this).data('id')).trigger('change.select2');
        $('#invTabs .acc-tab-btn[data-tab="tab-ks"]').click();
    });

    $(document).on('click', '.btn-edit-cost', function() {
        var b = $(this);
        $('#ec_id_barang').val(b.data('id'));
        $('#ec_nama_barang').text(b.data('nama'));
        $('#ec_harga').val(b.data('harga'));
        $('#ec_avg').val(b.data('avg'));
        $('#ec_coa_inv').val(b.data('cinv') || '0');
        $('#ec_coa_jual').val(b.data('cjual') || '0');
        $('#ec_coa_hpp').val(b.data('chpp') || '0');
        $('#modalEditCost').modal('show');
    });

    $('#formEditCost').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_persediaan/ajax_update_item_cost', $(this).serialize(), function(res) {
            if (res.status === 'success') {
                $('#modalEditCost').modal('hide');
                Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.msg, timer: 1300, showConfirmButton: false });
                loadValuation();
            } else {
                Swal.fire('Gagal', res.msg, 'error');
            }
        }, 'json');
    });

    $(document).on('input', '.co-cost', function() {
        var q = parseFloat($(this).data('qty') || 0);
        var c = parseFloat($(this).val() || 0);
        $(this).closest('tr').find('.co-row-tot').text('Rp ' + fmtNum(q * c));
    });

    $('#btnPostOpeningStock').on('click', function() {
        var payload = $('#formOpeningStock').serialize() +
            '&tgl_cut_off=' + encodeURIComponent($('#coTgl').val()) +
            '&post_journal=' + ($('#coPostJournal').is(':checked') ? '1' : '0');
        $.post(baseUrl + 'acc_persediaan/ajax_init_opening_stock', payload, function(res) {
            if (res.status === 'success') {
                Swal.fire('Berhasil', res.msg, 'success');
                loadPhysicalSnapshot();
            } else {
                Swal.fire('Gagal', res.msg, 'error');
            }
        }, 'json');
    });

    $('#btnImportHpp').on('click', function() { $('#modalImportHpp').modal('show'); });
    $('#formImportHpp').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: baseUrl + 'acc_persediaan/ajax_import_hpp_excel',
            type: 'POST',
            data: new FormData(this),
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    $('#modalImportHpp').modal('hide');
                    Swal.fire('Berhasil', res.msg, 'success');
                    loadValuation();
                } else {
                    Swal.fire('Gagal', res.msg, 'error');
                }
            }
        });
    });

    $('#btnExportInv').on('click', function() {
        if (activeTab === 'tab-ks') {
            window.location.href = baseUrl + 'acc_persediaan/export_stock_card_excel?id_barang=' + $('#ksBarang').val() + '&id_gudang=' + $('#ksGudang').val() + '&tgl_dari=' + $('#ksDari').val() + '&tgl_sampai=' + $('#ksSampai').val();
        } else {
            window.location.href = baseUrl + 'acc_persediaan/export_valuation_excel?id_gudang=' + $('#valGudang').val() + '&id_kategori=' + $('#valKategori').val() + '&keyword=' + encodeURIComponent($('#valKeyword').val()) + '&only_stock=' + ($('#valOnlyStock').is(':checked') ? 1 : 0);
        }
    });

    loadValuation();
});
</script>
