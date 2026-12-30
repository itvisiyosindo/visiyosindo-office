<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-undo-alt"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-undo-alt"></i></div>
            <div>
                <h3 class="acc-topbar-title">Retur Penjualan (Credit Note)</h3>
                <div class="acc-topbar-sub">Penjualan &raquo; Retur Penjualan &bull; Mengembalikan Stok ke Gudang, Membalik HPP & Memotong Piutang Otomatis</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_penjualan') ?>" class="btn-acc-outline"><i class="fas fa-file-invoice"></i> Faktur Penjualan</a>
            <button type="button" class="btn-acc-primary" id="btnToggleRetMode"><i class="fas fa-plus"></i> Buat Retur Baru</button>
        </div>
    </div>

    <div id="panelRetList" class="acc-card" style="display:none;">
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead><tr><th>Tanggal</th><th>No. Retur</th><th>No. Invoice</th><th>Customer</th><th>Gudang</th><th class="text-right">Total Retur</th><th>Jurnal</th><th class="text-center">Status</th><th class="text-center">Aksi</th></tr></thead>
                <tbody id="tbodyRet"><tr><td colspan="9" class="text-center py-4 text-muted">Memuat...</td></tr></tbody>
            </table>
        </div>
    </div>

    <div id="panelRetForm" class="acc-card" style="overflow:visible;">
        <form id="formRet">
            <input type="hidden" name="id" id="ret_id" value="0">
            <!-- Accurate Online Top Document Bar (Green List Button + Doc Tab) -->
            <div class="aol-doc-bar">
                <div class="aol-doc-bar-left">
                    <button type="button" class="aol-green-list-btn" id="btnBackRet" title="Daftar Retur Penjualan"><i class="fas fa-bars"></i></button>
                    <div class="aol-doc-tab" id="retFormTitle"><i class="fas fa-undo-alt text-danger"></i> Data Baru</div>
                </div>
            </div>
            <div class="aol-form-shell">
            <div class="aol-form-main">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="acc-form-label">Pilih Invoice (Posted) <span class="text-danger">*</span></label>
                        <select class="form-control" name="id_invoice" id="ret_invoice" required>
                            <option value="">-- Pilih Invoice --</option>
                            <?php foreach ($posted_invs as $pi): ?>
                                <option value="<?= (int) $pi->id_invoice ?>"><?= htmlspecialchars($pi->no_invoice . ' - ' . $pi->nama_customer) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="acc-form-label">Gudang Penerima Retur <span class="text-danger">*</span></label>
                        <select class="form-control" name="id_gudang" required>
                            <?php foreach ($gudang_list as $g): ?><option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3"><label class="acc-form-label">Tgl Retur</label><input type="date" class="form-control" name="tgl_retur" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="col-md-3 mb-3"><label class="acc-form-label">Alasan Retur</label><input type="text" class="form-control" name="alasan" placeholder="Rusak / Salah kirim"></div>
                </div>
                <div class="table-responsive border rounded">
                    <table class="acc-table">
                        <thead><tr><th>Kode & Nama Barang</th><th class="text-right">Qty Invoice</th><th class="text-right" style="width:120px;">Qty Retur</th><th class="text-right" style="width:155px;">Harga Satuan</th><th class="text-right" style="width:155px;">Subtotal Retur</th></tr></thead>
                        <tbody id="tbodyRetLines"><tr><td colspan="5" class="text-center py-4 text-muted">Pilih Invoice untuk memuat barang.</td></tr></tbody>
                    </table>
                </div>
            </div>
            <!-- Accurate Online Right Vertical Action Rail -->
            <div class="aol-action-rail">
                <button type="submit" class="aol-rail-btn aol-rail-save" title="Simpan &amp; Posting Retur"><i class="fas fa-save"></i></button>
                <div class="aol-rail-cap">Simpan</div>

                <button type="button" class="aol-rail-btn aol-rail-new" id="btnResetRetForm" title="Reset Form Baru"><i class="fas fa-plus"></i></button>
                <div class="aol-rail-cap">Baru</div>
            </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    if ($.fn.select2) $('#ret_invoice').select2({ width: '100%' });
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function loadList() {
        $.getJSON(baseUrl + 'acc_retur_jual/ajax_list', {}, function(res) {
            var rows = res.data || [];
            if (!rows.length) { $('#tbodyRet').html('<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada retur penjualan.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var badge = r.status === 'POSTED' ? 'acc-badge-open' : 'acc-badge-locked';
                var jrn = r.id_jurnal ? '<a href="' + baseUrl + 'acc_jurnal?view_id=' + r.id_jurnal + '" class="acc-code">' + esc(r.no_jurnal || 'Jurnal') + '</a>' : '-';
                var act = r.status === 'POSTED'
                    ? '<button type="button" class="btn btn-sm btn-outline-primary mr-1 btn-edit-ret" data-id="' + r.id + '" title="Edit / Revisi"><i class="fas fa-edit"></i></button><button type="button" class="btn btn-sm btn-outline-danger btn-void-ret" data-id="' + r.id + '" data-no="' + esc(r.no_retur) + '"><i class="fas fa-ban"></i></button>'
                    : '-';
                html += '<tr><td>' + esc(r.tgl_retur) + '</td><td class="acc-code">' + esc(r.no_retur) + '</td><td class="acc-code">' + esc(r.no_invoice) + '</td><td>' + esc(r.nama_customer) + '</td><td>' + esc(r.nama_gudang) + '</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(r.total_retur_idr) + '</td><td>' + jrn + '</td><td class="text-center"><span class="acc-badge ' + badge + '">' + esc(r.status) + '</span></td><td class="text-center">' + act + '</td></tr>';
            });
            $('#tbodyRet').html(html);
        });
    }

    var pendingRetLines = null;
    function resetRetForm() {
        $('#formRet')[0].reset();
        $('#ret_id').val('0');
        pendingRetLines = null;
        $('#formRet input[name="tgl_retur"]').val('<?= date('Y-m-d') ?>');
        $('#retFormTitle').html('<i class="fas fa-undo-alt text-danger"></i> Data Baru');
        $('#ret_invoice').val('').trigger('change');
        $('#tbodyRetLines').html('<tr><td colspan="5" class="text-center py-4 text-muted">Pilih Invoice untuk memuat barang.</td></tr>');
    }
    $('#btnResetRetForm').on('click', resetRetForm);

    $('#btnToggleRetMode, #btnBackRet').on('click', function() {
        if ($('#panelRetForm').is(':visible')) {
            $('#panelRetForm').hide(); $('#panelRetList').show();
            $('#btnToggleRetMode').html('<i class="fas fa-plus"></i> Buat Retur Baru');
        } else {
            resetRetForm();
            $('#panelRetList').hide(); $('#panelRetForm').show();
            $('#btnToggleRetMode').html('<i class="fas fa-list"></i> Kembali ke Daftar');
        }
    });

    $('#ret_invoice').on('change', function() {
        var id = $(this).val();
        if (!id) return;
        $.getJSON(baseUrl + 'acc_retur_jual/ajax_invoice_items/' + id, function(res) {
            if (res.status !== 'success') return;
            var kurs = parseFloat(res.data.kurs || 1) || 1;
            var html = '';
            (res.data.items || []).forEach(function(it) {
                var initQ = 0, initH = it.harga || 0;
                if (pendingRetLines && pendingRetLines[it.id_barang]) {
                    initQ = pendingRetLines[it.id_barang].qty;
                    initH = pendingRetLines[it.id_barang].harga_satuan_idr / kurs;
                }
                var initSub = initQ * initH;
                html += '<tr><td><span class="acc-code">' + esc(it.kode_barang) + '</span> ' + esc(it.nama_barang) + '<input type="hidden" name="ret_id_barang[]" value="' + it.id_barang + '"></td><td class="acc-num">' + it.qty + '</td><td><input type="number" step="1" min="0" max="' + it.qty + '" class="form-control form-control-sm text-right ret-qty" name="ret_qty[]" value="' + initQ + '"></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right ret-harga" name="ret_harga[]" value="' + initH + '"></td><td class="acc-num font-weight-bold ret-sub">' + fmtNum(initSub) + '</td></tr>';
            });
            pendingRetLines = null;
            $('#tbodyRetLines').html(html);
        });
    });

    $(document).on('click', '.btn-edit-ret', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_retur_jual/ajax_get/' + id, function(res) {
            if (!res || res.status !== 'success' || !res.data) { Swal.fire('Gagal', (res && res.msg) || 'Gagal memuat retur.', 'error'); return; }
            var r = res.data;
            $('#ret_id').val(r.id);
            $('#formRet select[name="id_gudang"]').val(r.id_gudang);
            $('#formRet input[name="tgl_retur"]').val(r.tgl_retur);
            $('#formRet input[name="alasan"]').val(r.alasan || '');
            $('#retFormTitle').html('<i class="fas fa-edit text-primary"></i> Revisi: ' + esc(r.no_retur));
            pendingRetLines = {};
            (r.lines || []).forEach(function(l) { pendingRetLines[l.id_barang] = l; });
            $('#ret_invoice').val(String(r.id_invoice)).trigger('change');
            $('#panelRetList').hide(); $('#panelRetForm').show();
            $('#btnToggleRetMode').html('<i class="fas fa-list"></i> Kembali ke Daftar');
        });
    });

    $(document).on('input', '.ret-qty, .ret-harga', function() {
        var tr = $(this).closest('tr');
        tr.find('.ret-sub').text(fmtNum(parseFloat(tr.find('.ret-qty').val() || 0) * parseFloat(tr.find('.ret-harga').val() || 0)));
    });

    $('#formRet').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_retur_jual/ajax_save', $(this).serialize(), function(res) {
            if (res.status === 'success') {
                Swal.fire('Berhasil', res.msg, 'success');
                resetRetForm();
                $('#panelRetForm').hide(); $('#panelRetList').show();
                $('#btnToggleRetMode').html('<i class="fas fa-plus"></i> Buat Retur Baru');
                loadList();
            } else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $(document).on('click', '.btn-void-ret', function() {
        var id = $(this).data('id'), no = $(this).data('no');
        Swal.fire({ title: 'Void ' + no + '?', input: 'text', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Ya, Void' }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_retur_jual/ajax_void/' + id, { reason: r.value || 'Void retur' }, function(res) {
                    if (res.status === 'success') { Swal.fire('Void', res.msg, 'success'); loadList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    loadList();
});
</script>
