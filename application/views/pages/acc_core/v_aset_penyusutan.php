<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-desktop"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-calculator"></i></div>
            <div>
                <h3 class="acc-topbar-title">Penyusutan Aset Tetap Bulanan (Sinkron Master Aset Office)</h3>
                <div class="acc-topbar-sub">Aset Tetap &raquo; Penyusutan Bulanan &bull; Garis Lurus / Saldo Menurun, Kelompok Fiskal 1-4 &amp; Auto-Jurnal Akhir Bulan</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-primary" id="btnPostDep"><i class="fas fa-check-double"></i> Posting Penyusutan Bulan Ini</button>
            <button type="button" class="btn-acc-outline" id="btnVoidDep"><i class="fas fa-ban"></i> Void Penyusutan</button>
            <a href="<?= base_url('acc_aset_penyusutan/export_excel') ?>" id="btnExportDep" class="btn-acc-success"><i class="fas fa-file-excel"></i> Export Excel</a>
        </div>
    </div>

    <div class="acc-kpi-strip">
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Aset Aktif Terdata</div><div class="acc-kpi-mini-val" id="kpiDepCnt">0</div></div><i class="fas fa-cubes text-muted"></i></div>
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Total Harga Perolehan</div><div class="acc-kpi-mini-val" style="font-size:14px;" id="kpiDepCost">Rp 0</div></div><i class="fas fa-coins text-primary"></i></div>
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Beban Penyusutan Bulan Ini</div><div class="acc-kpi-mini-val text-danger" style="font-size:14px;" id="kpiDepBeban">Rp 0</div></div><i class="fas fa-chart-line text-danger"></i></div>
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Total Nilai Buku Akhir</div><div class="acc-kpi-mini-val text-success" style="font-size:14px;" id="kpiDepNb">Rp 0</div></div><i class="fas fa-balance-scale text-success"></i></div>
    </div>

    <div class="acc-card">
        <div class="acc-filter-bar">
            <div style="width:155px;"><select id="depBulan" class="form-control"><?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $m === $default_bulan ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option><?php endfor; ?></select></div>
            <div style="width:105px;"><input type="number" id="depTahun" class="form-control" value="<?= $default_tahun ?>"></div>
            <button type="button" class="btn-acc-navy" id="btnLoadDep"><i class="fas fa-sync"></i> Hitung Preview</button>
            <a href="<?= base_url('aset/show/list') ?>" class="btn btn-sm btn-outline-secondary ml-auto"><i class="fas fa-external-link-alt"></i> Buka Master Aset Office</a>
        </div>
        <div class="acc-card-body p-0">
            <div class="acc-table-wrap">
                <table class="acc-table">
                    <thead><tr><th>Kode</th><th>Nama Aset &amp; Kategori</th><th>Metode &amp; Umur</th><th class="text-right">Perolehan</th><th class="text-right">Akum. Sblm</th><th class="text-right">Susut Bulan Ini</th><th class="text-right">Nilai Buku Akhir</th><th class="text-center">Status</th><th class="text-center">Setting</th></tr></thead>
                    <tbody id="tbodyDep"><tr><td colspan="9" class="text-center py-4 text-muted">Memuat daftar aset perusahaan...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Config Aset -->
<div class="modal fade" id="modalAssetCfg" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header bg-dark text-white"><h5 class="modal-title">Pengaturan Penyusutan Fiskal Aset</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
        <form id="formAssetCfg">
            <div class="modal-body">
                <input type="hidden" name="id_aset" id="ac_id">
                <div class="alert alert-light border font-weight-bold mb-3" id="ac_nama"></div>
                <div class="row">
                    <div class="col-6 form-group"><label class="acc-form-label">Kelompok Fiskal</label><select class="form-control" name="kelompok_fiskal" id="ac_kel"><option value="1">Kelompok 1 (4 Thn / 48 Bln)</option><option value="2">Kelompok 2 (8 Thn / 96 Bln)</option><option value="3">Kelompok 3 (16 Thn / 192 Bln)</option><option value="4">Bangunan / Kel 4 (20 Thn / 240 Bln)</option></select></div>
                    <div class="col-6 form-group"><label class="acc-form-label">Metode Penyusutan</label><select class="form-control" name="metode_penyusutan" id="ac_met"><option value="GARIS_LURUS">Garis Lurus (Straight Line)</option><option value="SALDO_MENURUN">Saldo Menurun (Double Declining)</option></select></div>
                    <div class="col-4 form-group"><label class="acc-form-label">Umur (Bulan)</label><input type="number" class="form-control text-right" name="umur_bulan" id="ac_umur" value="48"></div>
                    <div class="col-4 form-group"><label class="acc-form-label">Nilai Residu (IDR)</label><input type="number" step="0.01" class="form-control text-right" name="nilai_residu" id="ac_residu" value="0"></div>
                    <div class="col-4 form-group"><label class="acc-form-label">Akum. Awal (Cut-Off)</label><input type="number" step="0.01" class="form-control text-right" name="akumulasi_awal" id="ac_akumawal" value="0"></div>
                    <div class="col-6 form-group"><label class="acc-form-label">COA Akum. Penyusutan</label><select class="form-control" name="id_coa_akum_penyusutan" id="ac_coa_akum"><option value="">-- Default (1-2203) --</option><?php foreach ($coa_options as $c): ?><option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option><?php endforeach; ?></select></div>
                    <div class="col-6 form-group"><label class="acc-form-label">COA Beban Penyusutan</label><select class="form-control" name="id_coa_beban_penyusutan" id="ac_coa_beban"><option value="">-- Default (6-2001) --</option><?php foreach ($coa_options as $c): ?><option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option><?php endforeach; ?></select></div>
                    <div class="col-12 form-group"><label class="acc-form-label">Ikut Penyusutan?</label><select class="form-control" name="is_disusutkan" id="ac_aktif"><option value="1">Ya, Susutkan Bulanan</option><option value="0">Tidak Disusutkan (Misal: Tanah)</option></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn-acc-primary">Simpan Pengaturan</button></div>
        </form>
    </div></div>
</div>

<!-- Modal Pelepasan / Penjualan Aset Tetap -->
<div class="modal fade" id="modalDisposeAset" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header acc-modal-header"><h5 class="modal-title"><i class="fas fa-tag mr-2"></i>Jual / Pelepasan Aset Tetap</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <form id="formDisposeAset">
            <div class="modal-body">
                <input type="hidden" name="id_aset" id="dsp_id">
                <div class="alert alert-light border mb-3" id="dsp_info"></div>
                <div class="form-group">
                    <label class="acc-form-label">Tanggal Penjualan / Pelepasan</label>
                    <input type="date" name="tgl_jual" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label class="acc-form-label">Harga Jual / Nilai Pelepasan (IDR)</label>
                    <input type="number" step="0.01" min="0" name="harga_jual" id="dsp_harga" class="form-control text-right font-weight-bold" value="0" required>
                    <small class="text-muted">Isi <code>0</code> jika aset dihapusbukukan / rusak (write-off).</small>
                </div>
                <div class="form-group">
                    <label class="acc-form-label">Masuk ke Akun Kas / Bank (Jika Harga Jual &gt; 0)</label>
                    <select name="id_coa_kas_bank" class="form-control">
                        <option value="">-- Pilih Rekening Kas / Bank --</option>
                        <?php foreach (($kas_bank_coas ?? $coa_options) as $c): ?>
                            <option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group mb-0">
                    <label class="acc-form-label">Alasan / Keterangan Pembeli</label>
                    <input type="text" name="alasan" class="form-control" placeholder="Misal: Dijual ke PT X / Rusak Total" required>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn-acc-primary">Posting Jurnal Pelepasan</button>
            </div>
        </form>
    </div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function loadList() {
        var b = $('#depBulan').val(), t = $('#depTahun').val();
        $('#btnExportDep').attr('href', baseUrl + 'acc_aset_penyusutan/export_excel?bulan=' + b + '&tahun=' + t);
        $.getJSON(baseUrl + 'acc_aset_penyusutan/ajax_list', { bulan: b, tahun: t }, function(res) {
            if (res.status !== 'success') return;
            var s = res.data.summary;
            $('#kpiDepCnt').text(s.count); $('#kpiDepCost').text('Rp ' + fmtNum(s.perolehan));
            $('#kpiDepBeban').text('Rp ' + fmtNum(s.beban)); $('#kpiDepNb').text('Rp ' + fmtNum(s.nilai_buku));
            var rows = res.data.rows || [];
            if (!rows.length) { $('#tbodyDep').html('<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada aset aktif pada tabel `aset`.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var st = r.is_posted_period ? '<span class="acc-badge acc-badge-open">' + esc(r.no_jurnal_period || 'POSTED') + '</span>' : (r.is_disusutkan == 1 ? '<span class="acc-badge acc-badge-closed">PREVIEW</span>' : '<span class="acc-badge acc-badge-system">NON-SUSUT</span>');
                html += '<tr><td class="acc-code">' + esc(r.kode || '-') + '</td><td><strong>' + esc(r.nama) + '</strong><small class="d-block text-muted">' + esc(r.kategori || '') + '</small></td><td>' + esc(r.metode_penyusutan || 'GARIS_LURUS') + '<small class="d-block text-muted">Kel ' + esc(r.kelompok_fiskal || 1) + ' (' + esc(r.umur_bulan || 48) + ' bln)</small></td><td class="acc-num">Rp ' + fmtNum(r.nilai_perolehan_num) + '</td><td class="acc-num">Rp ' + fmtNum(r.akumulasi_sebelumnya) + '</td><td class="acc-num font-weight-bold text-danger">Rp ' + fmtNum(r.preview_beban) + '</td><td class="acc-num font-weight-bold text-success">Rp ' + fmtNum(r.nilai_buku_akhir) + '</td><td class="text-center">' + st + '</td><td class="text-center text-nowrap"><button type="button" class="btn btn-sm btn-outline-secondary btn-cfg-aset mr-1" data-row=\'' + esc(JSON.stringify(r)) + '\' title="Setting Penyusutan"><i class="fas fa-cog"></i></button><button type="button" class="btn btn-sm btn-outline-danger btn-dispose-aset" data-row=\'' + esc(JSON.stringify(r)) + '\' title="Jual / Lepas Aset"><i class="fas fa-tag"></i></button></td></tr>';
            });
            $('#tbodyDep').html(html);
        });
    }

    $(document).on('click', '.btn-cfg-aset', function() {
        var r = JSON.parse($(this).attr('data-row'));
        $('#ac_id').val(r.id); $('#ac_nama').text((r.kode || '') + ' - ' + r.nama);
        $('#ac_kel').val(r.kelompok_fiskal || 1); $('#ac_met').val(r.metode_penyusutan || 'GARIS_LURUS');
        $('#ac_umur').val(r.umur_bulan || 48); $('#ac_residu').val(r.nilai_residu || 0); $('#ac_akumawal').val(r.akumulasi_awal || 0);
        $('#ac_coa_akum').val(r.id_coa_akum_penyusutan || ''); $('#ac_coa_beban').val(r.id_coa_beban_penyusutan || '');
        $('#ac_aktif').val(r.is_disusutkan !== undefined ? r.is_disusutkan : 1);
        $('#modalAssetCfg').modal('show');
    });

    $('#ac_kel').on('change', function() {
        var map = { '1': 48, '2': 96, '3': 192, '4': 240 };
        $('#ac_umur').val(map[$(this).val()] || 48);
    });

    $('#formAssetCfg').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_aset_penyusutan/ajax_update_config', $(this).serialize(), function(res) {
            if (res.status === 'success') { $('#modalAssetCfg').modal('hide'); Swal.fire('Tersimpan', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $('#btnPostDep').on('click', function() {
        var b = $('#depBulan').val(), t = $('#depTahun').val();
        Swal.fire({ title: 'Posting Penyusutan ' + b + '/' + t + '?', icon: 'question', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Ya, Posting Jurnal' }).then(function(r) {
            if (r.isConfirmed || r.value) {
                $.post(baseUrl + 'acc_aset_penyusutan/ajax_post_depreciation', { bulan: b, tahun: t }, function(res) {
                    if (res.status === 'success') { Swal.fire('Berhasil', res.msg, 'success'); loadList(); }
                    else Swal.fire('Info', res.msg, 'warning');
                }, 'json');
            }
        });
    });

    $('#btnVoidDep').on('click', function() {
        var b = $('#depBulan').val(), t = $('#depTahun').val();
        Swal.fire({ title: 'Void Penyusutan ' + b + '/' + t + '?', input: 'text', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Ya, Void' }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_aset_penyusutan/ajax_void_depreciation', { bulan: b, tahun: t, reason: r.value || 'Void' }, function(res) {
                    if (res.status === 'success') { Swal.fire('Void', res.msg, 'success'); loadList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    $(document).on('click', '.btn-dispose-aset', function() {
        var r = $(this).data('row');
        $('#dsp_id').val(r.id || r.id_aset);
        $('#dsp_harga').val(Math.max(0, Math.round(parseFloat(r.nilai_buku_akhir || 0))));
        $('#dsp_info').html('<strong>' + esc(r.nama) + '</strong> | Perolehan: Rp ' + fmtNum(r.nilai_perolehan_num) + ' | Nilai Buku: <strong class="text-success">Rp ' + fmtNum(r.nilai_buku_akhir) + '</strong>');
        $('#modalDisposeAset').modal('show');
    });

    $('#formDisposeAset').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_aset_penyusutan/ajax_dispose_asset', $(this).serialize(), function(res) {
            if (res.status === 'success') { $('#modalDisposeAset').modal('hide'); Swal.fire('Berhasil', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $('#btnLoadDep').on('click', loadList);
    loadList();
});
</script>
