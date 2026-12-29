<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-sliders-h"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-boxes"></i></div>
            <div>
                <h3 class="acc-topbar-title">Penyesuaian Persediaan & Posting Stock Opname</h3>
                <div class="acc-topbar-sub">Persediaan &raquo; Penyesuaian Persediaan &bull; Otomatis mengupdate Kartu Stok Bernilai & Jurnal Akuntansi</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_persediaan') ?>" class="btn-acc-outline"><i class="fas fa-coins"></i> Valuasi & Kartu Stok</a>
            <button type="button" class="btn-acc-primary" id="btnToggleAdjMode"><i class="fas fa-plus"></i> Buat Penyesuaian Baru</button>
        </div>
    </div>

    <!-- LIST PANEL -->
    <div id="panelAdjList" class="acc-card">
        <div class="acc-filter-bar">
            <div style="width:145px;"><input type="date" id="fltAdjDari" class="form-control" value="<?= htmlspecialchars($default_dari) ?>"></div>
            <div style="width:145px;"><input type="date" id="fltAdjSampai" class="form-control" value="<?= htmlspecialchars($default_sampai) ?>"></div>
            <div style="width:190px;">
                <select id="fltAdjGudang" class="form-control">
                    <option value="">-- Semua Gudang --</option>
                    <?php foreach ($gudang_list as $g): ?>
                        <option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="width:135px;">
                <select id="fltAdjStatus" class="form-control">
                    <option value="">Semua Status</option>
                    <option value="POSTED">POSTED</option>
                    <option value="VOID">VOID</option>
                </select>
            </div>
            <button type="button" class="btn-acc-navy" id="btnFilterAdj"><i class="fas fa-search"></i> Tampilkan</button>
        </div>
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Penyesuaian</th>
                        <th>Gudang</th>
                        <th>Tipe</th>
                        <th>Akun Lawan</th>
                        <th class="text-right">Nilai Surplus</th>
                        <th class="text-right">Nilai Kurang</th>
                        <th>Jurnal</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyAdj">
                    <tr><td colspan="10" class="text-center py-4 text-muted">Memuat daftar penyesuaian...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- FORM PANEL -->
    <div id="panelAdjForm" class="acc-card" style="display:none;">
        <form id="formAdj">
            <input type="hidden" name="id" id="adj_id" value="0">
            <div class="acc-card-header">
                <h6 class="acc-card-title" id="adjFormTitle"><i class="fas fa-edit text-danger"></i> Form Penyesuaian Persediaan</h6>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn-acc-outline btn-sm" id="btnBackAdjList"><i class="fas fa-list"></i> Daftar</button>
                    <button type="submit" class="btn-acc-primary btn-sm ml-1"><i class="fas fa-check"></i> Simpan & Posting</button>
                </div>
            </div>
            <div class="acc-card-body">
                <div class="row">
                    <div class="col-md-2 mb-3">
                        <label class="acc-form-label">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="tgl_adjustment" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="acc-form-label">Gudang <span class="text-danger">*</span></label>
                        <select class="form-control" name="id_gudang" id="adj_gudang" required>
                            <?php foreach ($gudang_list as $g): ?>
                                <option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="acc-form-label">Tipe Penyesuaian</label>
                        <select class="form-control" name="tipe_adjustment">
                            <option value="OPNAME">Selisih Stock Opname</option>
                            <option value="PENAMBAHAN">Penambahan Stok (Surplus)</option>
                            <option value="PENGURANGAN">Pengurangan Stok</option>
                            <option value="RUSAK_EXPIRED">Barang Rusak / Expired</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="acc-form-label">Akun Lawan (COA)</label>
                        <select class="form-control" name="id_coa_lawan" id="adj_coa">
                            <?php foreach ($coa_options as $c): ?>
                                <option value="<?= (int) $c->id ?>" <?= (int) $default_coa === (int) $c->id ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5 mb-3">
                        <label class="acc-form-label">Tarik Dari Stock Opname Gudang (Opsional)</label>
                        <div class="input-group">
                            <select class="form-control" name="id_so_ref" id="adj_so_ref">
                                <option value="">-- Pilih Dokumen Stock Opname --</option>
                                <?php foreach ($opname_list as $so): ?>
                                    <option value="<?= (int) $so->id_so ?>"><?= htmlspecialchars($so->kode . ' (' . ($so->nama_gudang ?: '-') . ')') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="input-group-append">
                                <button type="button" class="btn-acc-navy" id="btnPullSo"><i class="fas fa-download"></i> Tarik Selisih</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-7 mb-3">
                        <label class="acc-form-label">Keterangan Penyesuaian</label>
                        <input type="text" class="form-control" name="keterangan" id="adj_ket" placeholder="Contoh: Hasil Stock Opname Akhir Bulan">
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="acc-section-title mb-0"><i class="fas fa-list-ol"></i> Rincian Barang yang Disesuaikan</h6>
                    <button type="button" class="btn-acc-outline btn-sm" id="btnAddAdjRow"><i class="fas fa-plus"></i> Tambah Baris</button>
                </div>

                <div class="table-responsive border rounded">
                    <table class="acc-table">
                        <thead>
                            <tr>
                                <th style="min-width:260px;">Barang</th>
                                <th style="width:110px;" class="text-right">Qty Sistem</th>
                                <th style="width:110px;" class="text-right">Qty Fisik</th>
                                <th style="width:100px;" class="text-right">Selisih</th>
                                <th style="width:145px;" class="text-right">HPP / Unit (Rp)</th>
                                <th style="width:150px;" class="text-right">Nilai Selisih (Rp)</th>
                                <th style="width:45px;"></th>
                            </tr>
                        </thead>
                        <tbody id="tbodyAdjLines"></tbody>
                    </table>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Detail Penyesuaian -->
<div class="modal fade" id="modalAdjDetail" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header acc-modal-header">
                <h5 class="modal-title">Detail Penyesuaian: <span id="adjDetNo">-</span></h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="adjDetBody">Memuat...</div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn-acc-navy" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var barangList = <?= json_encode(array_map(function($b) {
        return ['id' => (int) $b->id_barang, 'text' => $b->kode_barang . ' - ' . $b->nama_barang];
    }, $barang_list)) ?>;

    function esc(s) {
        if (s === null || s === undefined) return '';
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function fmtNum(v, d) {
        d = (d === undefined) ? 2 : d;
        return Number(v || 0).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
    }

    function buildBarangOpts(selId) {
        var h = '<option value="">-- Pilih Barang --</option>';
        barangList.forEach(function(b) {
            h += '<option value="' + b.id + '" ' + (parseInt(selId || 0, 10) === b.id ? 'selected' : '') + '>' + esc(b.text) + '</option>';
        });
        return h;
    }

    function recalcAdjRow(tr) {
        var sys = parseFloat(tr.find('.adj-sys').val() || 0);
        var fis = parseFloat(tr.find('.adj-fisik').val() || 0);
        var cost = parseFloat(tr.find('.adj-cost').val() || 0);
        var sel = fis - sys;
        var val = Math.abs(sel) * cost;
        tr.find('.adj-selisih').text((sel > 0 ? '+' : '') + fmtNum(sel, 0)).toggleClass('text-success', sel > 0).toggleClass('text-danger', sel < 0);
        tr.find('.adj-nilai').text('Rp ' + fmtNum(val));
    }

    function addAdjRow(data) {
        data = data || {};
        var tr = $('<tr>' +
            '<td><select class="form-control form-control-sm adj-brg" name="line_id_barang[]">' + buildBarangOpts(data.id_barang) + '</select><input type="hidden" name="line_keterangan[]" value="' + esc(data.keterangan || '') + '"></td>' +
            '<td><input type="number" step="1" class="form-control form-control-sm text-right adj-sys" name="line_qty_sistem[]" value="' + (data.qty_sistem !== undefined ? data.qty_sistem : 0) + '"></td>' +
            '<td><input type="number" step="1" class="form-control form-control-sm text-right adj-fisik" name="line_qty_fisik[]" value="' + (data.qty_fisik !== undefined ? data.qty_fisik : 0) + '"></td>' +
            '<td class="acc-num font-weight-bold adj-selisih">0</td>' +
            '<td><input type="number" step="0.01" class="form-control form-control-sm text-right adj-cost" name="line_unit_cost[]" value="' + (data.unit_cost_idr !== undefined ? data.unit_cost_idr : 0) + '"></td>' +
            '<td class="acc-num font-weight-bold adj-nilai">Rp 0,00</td>' +
            '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-del-adjrow"><i class="fas fa-times"></i></button></td>' +
            '</tr>');
        $('#tbodyAdjLines').append(tr);
        if ($.fn.select2) tr.find('.adj-brg').select2({ width: '100%' });
        recalcAdjRow(tr);
    }

    function loadList() {
        $('#tbodyAdj').html('<tr><td colspan="10" class="text-center py-4 text-muted">Memuat...</td></tr>');
        $.getJSON(baseUrl + 'acc_penyesuaian_stok/ajax_list', {
            tgl_dari: $('#fltAdjDari').val(),
            tgl_sampai: $('#fltAdjSampai').val(),
            id_gudang: $('#fltAdjGudang').val(),
            status: $('#fltAdjStatus').val()
        }, function(res) {
            if (res.status !== 'success') return;
            var rows = res.data || [];
            if (!rows.length) {
                $('#tbodyAdj').html('<tr><td colspan="10" class="text-center py-4 text-muted">Belum ada dokumen penyesuaian persediaan.</td></tr>');
                return;
            }
            var html = '';
            rows.forEach(function(r) {
                var badge = r.status === 'POSTED' ? 'acc-badge-open' : 'acc-badge-locked';
                var tgl = r.tgl_adjustment ? r.tgl_adjustment.split('-').reverse().join('/') : '-';
                var jrnLink = r.id_jurnal ? '<a href="' + baseUrl + 'acc_jurnal?view_id=' + r.id_jurnal + '" class="acc-code">' + esc(r.no_jurnal || 'Lihat') + '</a>' : '-';
                var btns = '<div class="btn-group btn-group-sm"><button type="button" class="btn btn-outline-info btn-view-adj" data-id="' + r.id + '"><i class="fas fa-eye"></i></button>';
                if (r.status === 'POSTED') {
                    btns += '<button type="button" class="btn btn-outline-primary btn-edit-adj" data-id="' + r.id + '" title="Edit / Revisi"><i class="fas fa-edit"></i></button>';
                    btns += '<button type="button" class="btn btn-outline-danger btn-void-adj" data-id="' + r.id + '" data-no="' + esc(r.no_adjustment) + '" title="Void"><i class="fas fa-ban"></i></button>';
                }
                btns += '</div>';
                html += '<tr><td>' + tgl + '</td><td class="acc-code">' + esc(r.no_adjustment) + '</td><td>' + esc(r.nama_gudang) + '</td><td><span class="acc-badge acc-badge-system">' + esc(r.tipe_adjustment) + '</span></td><td>' + esc((r.coa_kode || '') + ' ' + (r.coa_nama || '')) + '</td><td class="acc-num text-success">Rp ' + fmtNum(r.total_nilai_in_idr) + '</td><td class="acc-num text-danger">Rp ' + fmtNum(r.total_nilai_out_idr) + '</td><td>' + jrnLink + '</td><td class="text-center"><span class="acc-badge ' + badge + '">' + esc(r.status) + '</span></td><td class="text-center">' + btns + '</td></tr>';
            });
            $('#tbodyAdj').html(html);
        });
    }

    $('#btnToggleAdjMode').on('click', function() {
        if ($('#panelAdjForm').is(':visible')) {
            $('#panelAdjForm').hide(); $('#panelAdjList').show();
            $(this).html('<i class="fas fa-plus"></i> Buat Penyesuaian Baru');
        } else {
            $('#formAdj')[0].reset();
            $('#adj_id').val('0');
            $('#adjFormTitle').html('<i class="fas fa-edit text-danger"></i> Form Penyesuaian Persediaan');
            $('#tbodyAdjLines').empty();
            addAdjRow();
            $('#panelAdjList').hide(); $('#panelAdjForm').show();
            $(this).html('<i class="fas fa-list"></i> Kembali ke Daftar');
        }
    });
    $(document).on('click', '.btn-edit-adj', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_penyesuaian_stok/ajax_get/' + id, function(res) {
            if (!res || res.status !== 'success' || !res.data) { Swal.fire('Gagal', (res && res.msg) || 'Gagal memuat.', 'error'); return; }
            var a = res.data;
            $('#adj_id').val(a.id);
            $('#formAdj input[name="tgl_adjustment"]').val(a.tgl_adjustment);
            $('#adj_gudang').val(a.id_gudang);
            $('#formAdj select[name="tipe_adjustment"]').val(a.tipe_adjustment || 'OPNAME');
            if (a.id_coa_lawan) $('#adj_coa').val(a.id_coa_lawan);
            $('#adj_so_ref').val(a.id_so_ref || '');
            $('#adj_ket').val(a.keterangan || '');
            $('#adjFormTitle').html('<i class="fas fa-edit text-primary"></i> Revisi Penyesuaian: ' + esc(a.no_adjustment));
            $('#tbodyAdjLines').empty();
            (a.lines || []).forEach(function(l) { addAdjRow(l); });
            if (!(a.lines || []).length) addAdjRow();
            $('#panelAdjList').hide(); $('#panelAdjForm').show();
            $('#btnToggleAdjMode').html('<i class="fas fa-list"></i> Kembali ke Daftar');
        });
    });
    $('#btnBackAdjList').on('click', function() { $('#btnToggleAdjMode').click(); });
    $('#btnAddAdjRow').on('click', function() { addAdjRow(); });
    $('#btnFilterAdj').on('click', loadList);

    $(document).on('change', '.adj-brg', function() {
        var tr = $(this).closest('tr');
        var idB = $(this).val();
        if (!idB) return;
        $.getJSON(baseUrl + 'acc_penyesuaian_stok/ajax_get_barang_stock', { id_barang: idB, id_gudang: $('#adj_gudang').val() }, function(res) {
            if (res.status === 'success') {
                tr.find('.adj-sys').val(res.data.qty_sistem);
                tr.find('.adj-fisik').val(res.data.qty_sistem);
                tr.find('.adj-cost').val(res.data.unit_cost_idr);
                recalcAdjRow(tr);
            }
        });
    });

    $(document).on('input', '.adj-sys, .adj-fisik, .adj-cost', function() {
        recalcAdjRow($(this).closest('tr'));
    });

    $(document).on('click', '.btn-del-adjrow', function() {
        if ($('#tbodyAdjLines tr').length <= 1) return;
        $(this).closest('tr').remove();
    });

    $('#btnPullSo').on('click', function() {
        var idSo = $('#adj_so_ref').val();
        if (!idSo) return;
        $.getJSON(baseUrl + 'acc_penyesuaian_stok/ajax_pull_stock_opname/' + idSo, function(res) {
            if (res.status !== 'success') { Swal.fire('Gagal', res.msg, 'error'); return; }
            var d = res.data;
            if (d.so && d.so.id_gudang) $('#adj_gudang').val(d.so.id_gudang);
            $('#adj_ket').val('Posting Selisih Stock Opname ' + d.so.kode);
            $('#tbodyAdjLines').empty();
            if (!d.lines.length) {
                Swal.fire('Info', 'Tidak ada selisih qty antara stok gudang & kantor pada Stock Opname ini.', 'info');
                addAdjRow();
                return;
            }
            d.lines.forEach(function(ln) { addAdjRow(ln); });
        });
    });

    $('#formAdj').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_penyesuaian_stok/ajax_save', $(this).serialize(), function(res) {
            if (res.status === 'success') {
                Swal.fire('Berhasil', res.msg, 'success');
                $('#panelAdjForm').hide(); $('#panelAdjList').show();
                $('#btnToggleAdjMode').html('<i class="fas fa-plus"></i> Buat Penyesuaian Baru');
                loadList();
            } else {
                Swal.fire('Gagal', res.msg, 'error');
            }
        }, 'json');
    });

    $(document).on('click', '.btn-view-adj', function() {
        $.getJSON(baseUrl + 'acc_penyesuaian_stok/ajax_get/' + $(this).data('id'), function(res) {
            if (res.status !== 'success') return;
            var a = res.data;
            $('#adjDetNo').text(a.no_adjustment);
            var h = '<p style="font-size:12.5px;"><strong>Gudang:</strong> ' + esc(a.nama_gudang) + ' | <strong>Tipe:</strong> ' + esc(a.tipe_adjustment) + ' | <strong>Jurnal:</strong> ' + esc(a.no_jurnal || '-') + '</p>';
            h += '<table class="acc-table border"><thead><tr><th>Kode</th><th>Nama Barang</th><th class="text-right">Sistem</th><th class="text-right">Fisik</th><th class="text-right">Selisih</th><th class="text-right">HPP/Unit</th><th class="text-right">Nilai Selisih</th></tr></thead><tbody>';
            (a.lines || []).forEach(function(l) {
                h += '<tr><td class="acc-code">' + esc(l.kode_barang) + '</td><td>' + esc(l.nama_barang) + '</td><td class="acc-num">' + fmtNum(l.qty_sistem, 0) + '</td><td class="acc-num">' + fmtNum(l.qty_fisik, 0) + '</td><td class="acc-num font-weight-bold">' + fmtNum(l.qty_selisih, 0) + '</td><td class="acc-num">Rp ' + fmtNum(l.unit_cost_idr) + '</td><td class="acc-num">Rp ' + fmtNum(l.nilai_selisih_idr) + '</td></tr>';
            });
            h += '</tbody></table>';
            $('#adjDetBody').html(h);
            $('#modalAdjDetail').modal('show');
        });
    });

    $(document).on('click', '.btn-void-adj', function() {
        var id = $(this).data('id'), no = $(this).data('no');
        Swal.fire({ title: 'Void ' + no + '?', input: 'text', inputPlaceholder: 'Alasan void', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Ya, Void' }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_penyesuaian_stok/ajax_void/' + id, { reason: r.value || 'Void penyesuaian' }, function(res) {
                    if (res.status === 'success') { Swal.fire('Berhasil', res.msg, 'success'); loadList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    loadList();
});
</script>
