<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-exchange-alt"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-exchange-alt"></i></div>
            <div>
                <h3 class="acc-topbar-title">Pemindahan Barang Antar Gudang (Warehouse Transfer)</h3>
                <div class="acc-topbar-sub">Persediaan &raquo; Pemindahan Barang &bull; Sinkron Kartu Stok, Layer HPP &amp; Jurnal Reklasifikasi Antar Gudang</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_persediaan') ?>" class="btn-acc-outline"><i class="fas fa-boxes"></i> Kartu Stok &amp; Valuasi</a>
            <a href="<?= base_url('acc_penyesuaian_stok') ?>" class="btn-acc-outline"><i class="fas fa-sliders-h"></i> Penyesuaian / Opname</a>
        </div>
    </div>

    <!-- LIST PANEL -->
    <div id="panelTfList" class="acc-card" style="display:none;">
        <div class="acc-filter-bar">
            <div style="width:140px;"><input type="date" id="fltTfDari" class="form-control" value="<?= htmlspecialchars($default_dari) ?>"></div>
            <div style="width:140px;"><input type="date" id="fltTfSampai" class="form-control" value="<?= htmlspecialchars($default_sampai) ?>"></div>
            <div style="width:200px;">
                <select id="fltTfGudang" class="form-control">
                    <option value="">Semua Gudang</option>
                    <?php foreach ($gudang_list as $g): ?><option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option><?php endforeach; ?>
                </select>
            </div>
            <button type="button" class="btn-acc-navy" id="btnFilterTf"><i class="fas fa-search"></i> Tampilkan</button>
            <button type="button" class="btn-acc-primary ml-auto" id="btnNewTfFromList"><i class="fas fa-plus"></i> Data Baru</button>
        </div>
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead>
                    <tr><th>Nomor #</th><th>Tanggal</th><th>Gudang Asal</th><th>Gudang Tujuan</th><th>Keterangan</th><th class="text-right">Total Qty</th><th class="text-right">Nilai Stok</th><th class="text-center">Status</th><th class="text-center">Aksi</th></tr>
                </thead>
                <tbody id="tbodyTfList"><tr><td colspan="9" class="text-center py-4 text-muted">Memuat daftar pemindahan...</td></tr></tbody>
            </table>
        </div>
    </div>

    <!-- FORM PANEL (Accurate Online Form-First) -->
    <div id="panelTfForm" class="acc-card" style="overflow:visible;">
        <form id="formTf">
            <input type="hidden" name="id" id="tf_id" value="0">
            <input type="hidden" name="id_pengiriman_stok" id="tf_id_ps" value="">
            <div class="aol-doc-bar">
                <div class="aol-doc-bar-left">
                    <button type="button" class="aol-green-list-btn" id="btnTfOpenList" title="Daftar Pemindahan Barang"><i class="fas fa-bars"></i></button>
                    <div class="aol-doc-tab" id="tfFormTitle"><i class="fas fa-exchange-alt text-danger"></i> Data Baru</div>
                </div>
                <div class="d-flex align-items-center pb-1" style="gap:6px;">
                    <button type="button" class="btn btn-xs btn-outline-primary" data-toggle="modal" data-target="#modalPullOfficeTf">
                        <i class="fas fa-truck-loading mr-1"></i>Ambil Dari Pengiriman Stok Office (<?= count($office_transfers ?? []) ?>)
                    </button>
                </div>
            </div>

            <div class="aol-form-shell">
                <div class="aol-form-main">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">Gudang Asal <span class="text-danger">*</span></label>
                            <select class="form-control" name="id_gudang_asal" id="tf_g_asal" required>
                                <option value="">-- Pilih Gudang Asal --</option>
                                <?php foreach ($gudang_list as $g): ?><option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">Gudang Tujuan <span class="text-danger">*</span></label>
                            <select class="form-control" name="id_gudang_tujuan" id="tf_g_tuj" required>
                                <option value="">-- Pilih Gudang Tujuan --</option>
                                <?php foreach ($gudang_list as $g): ?><option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="acc-form-label">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="tgl_pemindahan" id="tf_tgl" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="acc-form-label">No. Pemindahan #</label>
                            <input type="text" class="form-control" name="no_pemindahan" id="tf_no" placeholder="(Otomatis)">
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="acc-form-label">Cabang / Divisi</label>
                            <select class="form-control" name="id_divisi" id="tf_divisi">
                                <option value="">-- Kantor Pusat --</option>
                                <?php foreach ($divisi_list as $dv): ?><option value="<?= (int) $dv->id ?>"><?= htmlspecialchars($dv->kode_divisi . ' - ' . $dv->nama_divisi) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="acc-form-label">Keterangan</label>
                            <input type="text" class="form-control" name="keterangan" id="tf_ket" placeholder="Contoh: Pengiriman stok demo / mutasi ke Gudang Jakarta">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="acc-section-title mb-0"><i class="fas fa-boxes"></i> Rincian Barang Dipindahkan</h6>
                        <button type="button" class="btn-acc-outline btn-sm" id="btnAddTfRow"><i class="fas fa-plus"></i> Tambah Barang</button>
                    </div>

                    <div class="table-responsive border rounded mb-3">
                        <table class="acc-table">
                            <thead>
                                <tr>
                                    <th style="width:45%;">Nama Barang <span class="text-danger">*</span></th>
                                    <th style="width:16%;">No. Batch</th>
                                    <th class="text-right" style="width:13%;">Kuantitas</th>
                                    <th>Keterangan</th>
                                    <th style="width:46px;"></th>
                                </tr>
                            </thead>
                            <tbody id="tbodyTfLines"></tbody>
                        </table>
                    </div>
                </div>

                <div class="aol-action-rail">
                    <button type="submit" class="aol-rail-btn aol-rail-save" id="btnSaveTf" title="Simpan &amp; Posting Pemindahan"><i class="fas fa-save"></i></button>
                    <div class="aol-rail-cap">Simpan</div>

                    <button type="button" class="aol-rail-btn aol-rail-new" id="btnResetTf" title="Data Baru"><i class="fas fa-plus"></i></button>
                    <div class="aol-rail-cap">Baru</div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tarik Pengiriman Stok Office -->
<div class="modal fade" id="modalPullOfficeTf" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header acc-modal-header"><h5 class="modal-title"><i class="fas fa-truck-loading mr-2"></i>Ambil Dari Pengiriman Stok Gudang Office</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body acc-table-wrap">
            <table class="acc-table">
                <thead><tr><th>No. Pemindahan</th><th>Tanggal</th><th>Gudang Asal</th><th>Gudang Tujuan</th><th>Keterangan</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php if (empty($office_transfers)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">Semua pengiriman stok Office sudah diposting atau belum ada data baru.</td></tr>
                    <?php else: foreach ($office_transfers as $ot): ?>
                        <tr>
                            <td class="acc-code"><?= htmlspecialchars($ot->no_pemindahan) ?></td>
                            <td><?= htmlspecialchars($ot->tgl_pengiriman) ?></td>
                            <td><?= htmlspecialchars($ot->nama_gudang_asal ?: '-') ?></td>
                            <td><?= htmlspecialchars($ot->nama_gudang_tujuan ?: '-') ?></td>
                            <td><?= htmlspecialchars($ot->keterangan ?: '-') ?></td>
                            <td><button type="button" class="btn btn-sm btn-primary btn-pick-office-tf" data-id="<?= (int) $ot->id_pengiriman_stok ?>">Pilih</button></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var barangOpts = <?= json_encode(array_map(function ($b) {
        return ['id' => (int) $b->id_barang, 'text' => ($b->kode_barang ? '[' . $b->kode_barang . '] ' : '') . $b->nama_barang];
    }, $barang_list)) ?>;

    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function buildBrgOpts() {
        var h = '<option value="">-- Pilih Barang --</option>';
        barangOpts.forEach(function(b) { h += '<option value="' + b.id + '">' + esc(b.text) + '</option>'; });
        return h;
    }

    function addTfRow(d) {
        d = d || {};
        var $tr = $('<tr>' +
            '<td><select class="form-control form-control-sm tf-brg" name="line_id_barang[]" required>' + buildBrgOpts() + '</select></td>' +
            '<td><input type="text" class="form-control form-control-sm" name="line_no_batch[]" value="' + esc(d.no_batch || '') + '" placeholder="Opsional"></td>' +
            '<td><input type="number" step="0.01" min="0.01" class="form-control form-control-sm text-right" name="line_qty[]" value="' + (d.qty || 1) + '" required></td>' +
            '<td><input type="text" class="form-control form-control-sm" name="line_keterangan[]" value="' + esc(d.keterangan || '') + '"></td>' +
            '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-del-tf"><i class="fas fa-times"></i></button></td>' +
            '</tr>');
        if (d.id_barang) $tr.find('.tf-brg').val(d.id_barang);
        $('#tbodyTfLines').append($tr);
    }

    function showForm() { $('#panelTfList').hide(); $('#panelTfForm').show(); }
    function showList() { $('#panelTfForm').hide(); $('#panelTfList').show(); loadList(); }
    function resetForm() {
        $('#formTf')[0].reset();
        $('#tf_id').val('0');
        $('#tf_id_ps').val('');
        $('#tf_tgl').val('<?= date('Y-m-d') ?>');
        $('#tfFormTitle').html('<i class="fas fa-exchange-alt text-danger"></i> Data Baru');
        $('#tbodyTfLines').empty();
        addTfRow();
        showForm();
    }

    function loadList() {
        $.getJSON(baseUrl + 'acc_pemindahan_barang/ajax_list', {
            tgl_dari: $('#fltTfDari').val(),
            tgl_sampai: $('#fltTfSampai').val(),
            id_gudang: $('#fltTfGudang').val()
        }, function(res) {
            var rows = (res && res.data) ? res.data : [];
            if (!rows.length) { $('#tbodyTfList').html('<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada pemindahan barang.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var badge = r.status === 'POSTED' ? 'acc-badge-open' : 'acc-badge-locked';
                var act = '';
                if (r.id_jurnal) act += '<a href="' + baseUrl + 'acc_jurnal?view_id=' + r.id_jurnal + '" class="btn btn-sm btn-outline-info mr-1" title="Jurnal"><i class="fas fa-book"></i></a>';
                if (r.status === 'POSTED') {
                    act += '<button type="button" class="btn btn-sm btn-outline-primary mr-1 btn-edit-tf" data-id="' + r.id + '" title="Edit / Revisi"><i class="fas fa-edit"></i></button>';
                    act += '<button type="button" class="btn btn-sm btn-outline-danger btn-void-tf" data-id="' + r.id + '" data-no="' + esc(r.no_pemindahan) + '" title="Void"><i class="fas fa-ban"></i></button>';
                }
                html += '<tr><td class="acc-code font-weight-bold">' + esc(r.no_pemindahan) + '</td><td>' + esc(r.tgl_pemindahan) + '</td><td>' + esc(r.gudang_asal || '-') + '</td><td>' + esc(r.gudang_tujuan || '-') + '</td><td>' + esc(r.keterangan || '-') + '</td><td class="acc-num">' + fmtNum(r.total_qty) + '</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(r.total_nilai_idr) + '</td><td class="text-center"><span class="acc-badge ' + badge + '">' + esc(r.status) + '</span></td><td class="text-center">' + act + '</td></tr>';
            });
            $('#tbodyTfList').html(html);
        });
    }

    $('#btnTfOpenList').on('click', showList);
    $('#btnNewTfFromList, #btnResetTf').on('click', resetForm);
    $('#btnFilterTf').on('click', loadList);
    $('#btnAddTfRow').on('click', function() { addTfRow(); });
    $(document).on('click', '.btn-del-tf', function() { if ($('#tbodyTfLines tr').length > 1) $(this).closest('tr').remove(); });

    $(document).on('click', '.btn-edit-tf', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_pemindahan_barang/ajax_detail/' + id, function(res) {
            if (!res || res.status !== 'success' || !res.data) { Swal.fire('Gagal', (res && res.msg) || 'Gagal memuat.', 'error'); return; }
            var r = res.data;
            $('#tf_id').val(r.id);
            $('#tf_id_ps').val(r.id_pengiriman_stok || '');
            $('#tf_no').val(r.no_pemindahan || '');
            $('#tf_tgl').val(r.tgl_pemindahan || '');
            $('#tf_g_asal').val(r.id_gudang_asal || '');
            $('#tf_g_tuj').val(r.id_gudang_tujuan || '');
            $('#tf_divisi').val(r.id_divisi || '');
            $('#tf_ket').val(r.keterangan || '');
            $('#tfFormTitle').html('<i class="fas fa-edit text-primary"></i> Revisi: ' + esc(r.no_pemindahan));
            $('#tbodyTfLines').empty();
            (r.lines || []).forEach(function(ln) { addTfRow(ln); });
            if (!(r.lines || []).length) addTfRow();
            showForm();
        });
    });

    $(document).on('click', '.btn-pick-office-tf', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_pemindahan_barang/ajax_pull_office/' + id, function(res) {
            if (!res || res.status !== 'success') return;
            var h = res.data.header;
            $('#modalPullOfficeTf').modal('hide');
            $('#tf_id_ps').val(h.id_pengiriman_stok);
            $('#tf_no').val(h.no_pemindahan || '');
            $('#tf_tgl').val(h.tgl_pengiriman || '<?= date('Y-m-d') ?>');
            $('#tf_g_asal').val(h.id_gudang_asal || '');
            $('#tf_g_tuj').val(h.id_gudang_tujuan || '');
            $('#tf_ket').val(h.keterangan || ('Sinkron Pengiriman Stok ' + (h.no_pemindahan || '')));
            $('#tbodyTfLines').empty();
            (res.data.items || []).forEach(function(it) { addTfRow({ id_barang: it.id_barang, no_batch: it.no_batch, qty: it.qty }); });
            if (!(res.data.items || []).length) addTfRow();
        });
    });

    $('#formTf').on('submit', function(e) {
        e.preventDefault();
        $('#btnSaveTf').prop('disabled', true);
        $.post(baseUrl + 'acc_pemindahan_barang/ajax_save', $(this).serialize(), function(res) {
            if (res.status === 'success') { Swal.fire('Berhasil', res.msg, 'success'); resetForm(); }
            else Swal.fire('Gagal', res.msg || 'Gagal menyimpan.', 'error');
        }, 'json').always(function() { $('#btnSaveTf').prop('disabled', false); });
    });

    $(document).on('click', '.btn-void-tf', function() {
        var id = $(this).data('id'), no = $(this).data('no');
        Swal.fire({ title: 'Void ' + no + '?', input: 'text', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Ya, Void' }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_pemindahan_barang/ajax_void/' + id, { reason: r.value || 'Void Pemindahan' }, function(res) {
                    if (res.status === 'success') { Swal.fire('Void', res.msg, 'success'); loadList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    addTfRow();
});
</script>
