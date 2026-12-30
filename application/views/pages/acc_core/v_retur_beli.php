<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-undo-alt"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-undo-alt"></i></div>
            <div>
                <h3 class="acc-topbar-title">Retur Pembelian (Debit Note)</h3>
                <div class="acc-topbar-sub">Pembelian &raquo; Retur Pembelian &bull; Kurangi Hutang Usaha, Keluarkan Stok Gudang &amp; Koreksi PPN Masukan</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-primary" id="btnNewRb"><i class="fas fa-plus"></i> Buat Retur Pembelian</button>
            <a href="<?= base_url('acc_pembelian') ?>" class="btn-acc-outline"><i class="fas fa-file-invoice-dollar"></i> Faktur Pembelian</a>
        </div>
    </div>

    <div class="acc-card d-none" id="rbListWrap">
        <div class="acc-filter-bar">
            <div style="width:140px;"><input type="date" id="fltRbDari" class="form-control" value="<?= htmlspecialchars($default_dari) ?>"></div>
            <div style="width:140px;"><input type="date" id="fltRbSampai" class="form-control" value="<?= htmlspecialchars($default_sampai) ?>"></div>
            <button type="button" class="btn-acc-navy" id="btnFilterRb"><i class="fas fa-search"></i> Tampilkan</button>
        </div>
        <div class="acc-card-body p-0">
            <div class="acc-table-wrap">
                <table class="acc-table">
                    <thead><tr><th>Tanggal</th><th>No. Retur</th><th>Faktur Pembelian</th><th>Pemasok</th><th>Gudang</th><th class="text-right">Total Retur</th><th>Jurnal</th><th class="text-center">Status</th><th class="text-center">Aksi</th></tr></thead>
                    <tbody id="tbodyRbList"><tr><td colspan="9" class="text-center py-4 text-muted">Memuat data retur pembelian...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="acc-card" id="rbFormWrap" style="overflow:visible;">
        <!-- Accurate Online Top Document Bar (Green List Button + Doc Tab) -->
        <div class="aol-doc-bar">
            <div class="aol-doc-bar-left">
                <button type="button" class="aol-green-list-btn" id="btnBackRb" title="Daftar Retur Pembelian"><i class="fas fa-bars"></i></button>
                <div class="aol-doc-tab" id="rbFormTitle"><i class="fas fa-undo-alt text-danger"></i> Data Baru</div>
            </div>
        </div>
        <form id="formRb">
        <input type="hidden" name="id" id="rb_id" value="0">
        <div class="aol-form-shell">
        <div class="aol-form-main">
                <div class="row">
                    <div class="col-md-5 mb-3">
                        <label class="acc-form-label">Pilih Faktur Pembelian (POSTED) <span class="text-danger">*</span></label>
                        <select class="form-control" name="id_pembelian" id="rb_bill" required>
                            <option value="">-- Pilih Faktur Pembelian --</option>
                            <?php foreach ($posted_bills as $b): ?>
                                <?php if ((float) $b->sisa_hutang_orig > 0.01): ?>
                                    <option value="<?= (int) $b->id ?>"><?= htmlspecialchars($b->no_bill . ' | ' . $b->nama_pemasok . ' (Sisa: ' . $b->currency_code . ' ' . number_format(round((float) $b->sisa_hutang_orig), 0, ',', '.') . ')') ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="acc-form-label">Gudang Asal Barang <span class="text-danger">*</span></label>
                        <select class="form-control" name="id_gudang" id="rb_gudang" required>
                            <?php foreach ($gudang_list as $g): ?><option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3"><label class="acc-form-label">Tgl Retur</label><input type="date" class="form-control" name="tgl_retur" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="col-md-2 mb-3"><label class="acc-form-label">Catatan</label><input type="text" class="form-control" name="catatan" placeholder="Alasan retur"></div>
                </div>

                <div class="table-responsive border rounded mb-3">
                    <table class="acc-table">
                        <thead><tr><th>Item Barang</th><th class="text-right">Qty Beli</th><th class="text-right">Harga Beli</th><th class="text-right" style="width:150px;">Qty Retur</th><th class="text-right">Subtotal Retur</th></tr></thead>
                        <tbody id="tbodyRbItems"><tr><td colspan="5" class="text-center py-4 text-muted">Pilih Faktur Pembelian untuk memuat rincian barang.</td></tr></tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center p-3 bg-light border rounded">
                    <div>Estimasi Pengurangan DPP Hutang: <strong id="rbTotDpp" class="text-danger">0,00</strong></div>
                    <span class="text-muted small">Klik tombol biru <strong>Simpan</strong> di panel kanan untuk posting</span>
                </div>
        </div>
        <!-- Accurate Online Right Vertical Action Rail -->
        <div class="aol-action-rail">
            <button type="submit" class="aol-rail-btn aol-rail-save" title="Posting Retur Pembelian"><i class="fas fa-save"></i></button>
            <div class="aol-rail-cap">Simpan</div>

            <button type="button" class="aol-rail-btn aol-rail-new" id="btnResetRbForm" title="Reset Form Baru"><i class="fas fa-plus"></i></button>
            <div class="aol-rail-cap">Baru</div>
        </div>
        </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalJurnalRb" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header bg-dark text-white"><h5 class="modal-title">Rincian Jurnal Retur Pembelian</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div><div class="modal-body" id="bodyJurnalRb">Memuat...</div></div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function recalcRb() {
        var tot = 0;
        $('#tbodyRbItems tr').each(function() {
            var q = parseFloat($(this).find('.rb-qty').val() || 0), h = parseFloat($(this).find('.rb-hrg').val() || 0);
            var sub = q * h; tot += sub;
            $(this).find('.rb-sub').text(fmtNum(sub));
        });
        $('#rbTotDpp').text(fmtNum(tot));
    }

    function loadList() {
        $.getJSON(baseUrl + 'acc_retur_beli/ajax_list', { tgl_dari: $('#fltRbDari').val(), tgl_sampai: $('#fltRbSampai').val() }, function(res) {
            if (res.status !== 'success') return;
            var rows = res.data || [];
            if (!rows.length) { $('#tbodyRbList').html('<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada retur pembelian.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var badge = r.status === 'POSTED' ? 'acc-badge-open' : 'acc-badge-locked';
                var jrn = r.id_jurnal ? '<button type="button" class="btn btn-sm btn-link acc-code p-0 btn-jrn-rb" data-jid="' + r.id_jurnal + '">' + esc(r.no_jurnal || 'Jurnal') + '</button>' : '-';
                var act = r.status === 'POSTED'
                    ? '<button type="button" class="btn btn-sm btn-outline-primary mr-1 btn-edit-rb" data-id="' + r.id + '" title="Edit / Revisi"><i class="fas fa-edit"></i></button><button type="button" class="btn btn-sm btn-outline-danger btn-void-rb" data-id="' + r.id + '" data-no="' + esc(r.no_retur) + '"><i class="fas fa-ban"></i></button>'
                    : '-';
                html += '<tr><td>' + esc(r.tgl_retur) + '</td><td class="acc-code">' + esc(r.no_retur) + '</td><td class="acc-code">' + esc(r.no_bill || '-') + '</td><td>' + esc(r.nama_pemasok) + '</td><td>' + esc(r.nama_gudang || '-') + '</td><td class="acc-num font-weight-bold text-danger">' + esc(r.currency_code) + ' ' + fmtNum(r.total_retur_orig) + '</td><td>' + jrn + '</td><td class="text-center"><span class="acc-badge ' + badge + '">' + esc(r.status) + '</span></td><td class="text-center">' + act + '</td></tr>';
            });
            $('#tbodyRbList').html(html);
        });
    }

    var pendingRbLines = null;
    function resetRbForm() {
        $('#formRb')[0].reset();
        $('#rb_id').val('0');
        pendingRbLines = null;
        $('#formRb input[name="tgl_retur"]').val('<?= date('Y-m-d') ?>');
        $('#rbFormTitle').html('<i class="fas fa-undo-alt text-danger"></i> Data Baru');
        $('#tbodyRbItems').html('<tr><td colspan="5" class="text-center py-4 text-muted">Pilih Faktur Pembelian untuk memuat rincian barang.</td></tr>');
        recalcRb();
    }
    $('#btnResetRbForm').on('click', resetRbForm);
    $('#btnNewRb').on('click', function() { resetRbForm(); $('#rbListWrap').addClass('d-none'); $('#rbFormWrap').removeClass('d-none'); });
    $('#btnBackRb').on('click', function() { $('#rbFormWrap').addClass('d-none'); $('#rbListWrap').removeClass('d-none'); loadList(); });

    $('#rb_bill').on('change', function() {
        var id = $(this).val();
        if (!id) { $('#tbodyRbItems').html('<tr><td colspan="5" class="text-center py-4 text-muted">Pilih Faktur Pembelian.</td></tr>'); return; }
        $.getJSON(baseUrl + 'acc_retur_beli/ajax_get_bill_items/' + id, function(res) {
            if (res.status !== 'success') return;
            var b = res.data;
            if (b.id_gudang && !pendingRbLines) $('#rb_gudang').val(b.id_gudang);
            var html = '';
            (b.lines || []).forEach(function(l) {
                var initQ = 0;
                if (pendingRbLines && pendingRbLines[l.id]) initQ = pendingRbLines[l.id].qty_retur;
                html += '<tr><td class="font-weight-semibold">' + esc(l.nama_item) +
                    '<input type="hidden" name="ret_id_detail[]" value="' + l.id + '">' +
                    '<input type="hidden" name="ret_id_barang[]" value="' + (l.id_barang || 0) + '">' +
                    '<input type="hidden" name="ret_nama_item[]" value="' + esc(l.nama_item) + '">' +
                    '<input type="hidden" name="ret_id_coa[]" value="' + (l.id_coa || 0) + '">' +
                    '<input type="hidden" class="rb-hrg" name="ret_harga[]" value="' + l.harga_satuan_orig + '"></td>' +
                    '<td class="acc-num">' + fmtNum(l.qty) + '</td>' +
                    '<td class="acc-num">' + fmtNum(l.harga_satuan_orig) + '</td>' +
                    '<td><input type="number" step="0.01" min="0" max="' + l.qty + '" class="form-control form-control-sm text-right rb-qty" name="ret_qty[]" value="' + initQ + '"></td>' +
                    '<td class="acc-num font-weight-bold rb-sub">0,00</td></tr>';
            });
            pendingRbLines = null;
            $('#tbodyRbItems').html(html);
            recalcRb();
        });
    });

    $(document).on('click', '.btn-edit-rb', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_retur_beli/ajax_detail/' + id, function(res) {
            if (!res || res.status !== 'success' || !res.data) { Swal.fire('Gagal', (res && res.msg) || 'Gagal memuat retur.', 'error'); return; }
            var r = res.data;
            $('#rb_id').val(r.id);
            if ($('#rb_bill option[value="' + r.id_pembelian + '"]').length === 0) {
                $('#rb_bill').append('<option value="' + r.id_pembelian + '">' + esc((r.no_bill || ('Bill #' + r.id_pembelian)) + ' | ' + (r.nama_pemasok || '')) + '</option>');
            }
            $('#rb_gudang').val(r.id_gudang || '');
            $('#formRb input[name="tgl_retur"]').val(r.tgl_retur || '');
            $('#formRb input[name="catatan"]').val(r.catatan || '');
            $('#rbFormTitle').html('<i class="fas fa-edit text-primary"></i> Revisi: ' + esc(r.no_retur));
            pendingRbLines = {};
            (r.lines || []).forEach(function(l) { pendingRbLines[l.id_pembelian_detail] = l; });
            $('#rb_bill').val(String(r.id_pembelian)).trigger('change');
            $('#rbListWrap').addClass('d-none'); $('#rbFormWrap').removeClass('d-none');
        });
    });

    $(document).on('input', '.rb-qty', recalcRb);

    $('#formRb').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_retur_beli/ajax_post', $(this).serialize(), function(res) {
            if (res.status === 'success') { Swal.fire('Berhasil', res.msg, 'success'); resetRbForm(); $('#rbFormWrap').addClass('d-none'); $('#rbListWrap').removeClass('d-none'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $(document).on('click', '.btn-void-rb', function() {
        var id = $(this).data('id'), no = $(this).data('no');
        Swal.fire({ title: 'Void ' + no + '?', input: 'text', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Ya, Void' }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_retur_beli/ajax_void/' + id, { reason: r.value || 'Void retur pembelian' }, function(res) {
                    if (res.status === 'success') { Swal.fire('Void', res.msg, 'success'); loadList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    $(document).on('click', '.btn-jrn-rb', function() {
        var jid = $(this).data('jid'); $('#modalJurnalRb').modal('show');
        $.getJSON(baseUrl + 'acc_retur_beli/ajax_jurnal/' + jid, function(res) {
            if (res.status !== 'success') return;
            var j = res.data, h = '<div class="mb-2"><strong>' + esc(j.no_jurnal) + '</strong> &bull; ' + esc(j.tgl_jurnal) + '</div><table class="acc-table"><thead><tr><th>Kode</th><th>Nama Akun</th><th>Keterangan</th><th class="text-right">Debit</th><th class="text-right">Kredit</th></tr></thead><tbody>';
            (j.details || []).forEach(function(d) { h += '<tr><td class="acc-code">' + esc(d.kode_akun) + '</td><td>' + esc(d.nama_akun) + '</td><td>' + esc(d.keterangan || '') + '</td><td class="acc-num">' + fmtNum(d.debit_idr) + '</td><td class="acc-num">' + fmtNum(d.kredit_idr) + '</td></tr>'; });
            $('#bodyJurnalRb').html(h + '</tbody></table>');
        });
    });

    $('#btnFilterRb').on('click', loadList);
    loadList();
});
</script>
