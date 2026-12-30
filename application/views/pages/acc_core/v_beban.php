<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-receipt"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-receipt"></i></div>
            <div>
                <h3 class="acc-topbar-title">Pencatatan Beban (Expense Accrual)</h3>
                <div class="acc-topbar-sub">Buku Besar &raquo; Pencatatan Beban &bull; Akui Beban Terutang (Dr. Beban / Cr. Hutang Beban) lalu tarik di Pembayaran Kas &amp; Bank</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_kas_bank?tab=transaksi') ?>" class="btn-acc-outline"><i class="fas fa-university"></i> Pembayaran Kas &amp; Bank</a>
            <button type="button" class="btn-acc-primary" id="btnToggleBebanMode"><i class="fas fa-list"></i> Daftar Beban</button>
        </div>
    </div>

    <!-- LIST PANEL -->
    <div id="panelBebanList" class="acc-card" style="display:none;">
        <div class="acc-filter-bar">
            <div style="width:140px;"><input type="date" id="fltBbDari" class="form-control" value="<?= htmlspecialchars($default_dari) ?>"></div>
            <div style="width:140px;"><input type="date" id="fltBbSampai" class="form-control" value="<?= htmlspecialchars($default_sampai) ?>"></div>
            <div style="width:140px;">
                <select id="fltBbStatus" class="form-control">
                    <option value="">Semua Status</option>
                    <option value="POSTED">Belum Dibayar</option>
                    <option value="PARTIAL">Sebagian</option>
                    <option value="PAID">Lunas</option>
                    <option value="VOID">VOID</option>
                </select>
            </div>
            <button type="button" class="btn-acc-navy" id="btnFilterBb"><i class="fas fa-search"></i> Tampilkan</button>
            <button type="button" class="btn-acc-primary ml-auto" id="btnNewBbFromList"><i class="fas fa-plus"></i> Data Baru</button>
        </div>
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead>
                    <tr>
                        <th>Nomor #</th>
                        <th>Tanggal</th>
                        <th>Jatuh Tempo</th>
                        <th>Hutang Beban</th>
                        <th>Cabang / Divisi</th>
                        <th>Keterangan</th>
                        <th class="text-right">Total</th>
                        <th class="text-right">Dibayar</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyBbList"><tr><td colspan="10" class="text-center py-4 text-muted">Memuat daftar pencatatan beban...</td></tr></tbody>
            </table>
        </div>
    </div>

    <!-- FORM PANEL (Accurate Online Form-First) -->
    <div id="panelBebanForm" class="acc-card" style="overflow:visible;">
        <form id="formBeban">
            <input type="hidden" name="id" id="bb_id" value="0">
            <div class="aol-doc-bar">
                <div class="aol-doc-bar-left">
                    <button type="button" class="aol-green-list-btn" id="btnBbOpenList" title="Daftar Pencatatan Beban"><i class="fas fa-bars"></i></button>
                    <div class="aol-doc-tab" id="bbFormTitle"><i class="fas fa-receipt text-danger"></i> Data Baru</div>
                </div>
                <div class="d-flex align-items-center pb-1" style="gap:6px;">
                    <a href="javascript:void(0);" class="btn btn-xs btn-success" id="btnProsesBayarBeban" style="display:none;"><i class="fas fa-money-bill-wave mr-1"></i>Proses &rarr; Pembayaran Kas/Bank</a>
                </div>
            </div>

            <div class="aol-form-shell">
                <div class="aol-form-main">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="acc-form-label">Hutang Beban (Akun Kredit) <span class="text-danger">*</span></label>
                            <select class="form-control" name="id_coa_hutang_beban" id="bb_coa_hutang" required>
                                <option value="">-- Pilih Akun Hutang Beban --</option>
                                <?php foreach ($hutang_coas as $hc): ?>
                                    <option value="<?= (int) $hc->id ?>" <?= (int) $hc->id === (int) $default_hutang ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($hc->kode_akun . ' - ' . $hc->nama_akun) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="acc-form-label">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="tgl_beban" id="bb_tgl" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="acc-form-label">Jatuh Tempo</label>
                            <input type="date" class="form-control" name="tgl_jatuh_tempo" id="bb_jth" value="<?= date('Y-m-d', strtotime('+14 days')) ?>">
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="acc-form-label">No. Beban #</label>
                            <input type="text" class="form-control" name="no_beban" id="bb_no" placeholder="(Otomatis)">
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="acc-form-label">Cabang / Divisi</label>
                            <select class="form-control" name="id_divisi" id="bb_divisi">
                                <option value="">-- Kantor Pusat --</option>
                                <?php foreach ($divisi_list as $dv): ?>
                                    <option value="<?= (int) $dv->id ?>"><?= htmlspecialchars($dv->kode_divisi . ' - ' . $dv->nama_divisi) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="acc-form-label">Catatan / Keterangan</label>
                            <input type="text" class="form-control" name="keterangan" id="bb_ket" placeholder="Contoh: Tagihan listrik, sewa gudang, atau biaya operasional bulan ini">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="acc-section-title mb-0"><i class="fas fa-list-ul"></i> Rincian Beban <span class="text-danger">*</span></h6>
                        <button type="button" class="btn-acc-outline btn-sm" id="btnAddBbLine"><i class="fas fa-plus"></i> Tambah Baris Beban</button>
                    </div>

                    <div class="table-responsive border rounded mb-3">
                        <table class="acc-table">
                            <thead>
                                <tr>
                                    <th style="width:45%;">Akun Beban (Debit) <span class="text-danger">*</span></th>
                                    <th>Keterangan Baris</th>
                                    <th class="text-right" style="width:185px;">Nilai (IDR)</th>
                                    <th style="width:46px;"></th>
                                </tr>
                            </thead>
                            <tbody id="tbodyBbLines"></tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center p-3 bg-light border rounded">
                        <span class="text-muted small">Jurnal otomatis: <strong>Dr. Beban</strong> / <strong>Cr. Hutang Beban</strong></span>
                        <div style="font-size:15px;">Total Beban: <strong id="lblBbTotal" class="text-danger">Rp 0,00</strong></div>
                    </div>
                </div>

                <!-- Accurate Online Right Vertical Action Rail -->
                <div class="aol-action-rail">
                    <button type="submit" class="aol-rail-btn aol-rail-save" id="btnSaveBb" title="Simpan &amp; Posting Beban"><i class="fas fa-save"></i></button>
                    <div class="aol-rail-cap">Simpan</div>

                    <button type="button" class="aol-rail-btn aol-rail-new" id="btnResetBb" title="Data Baru"><i class="fas fa-plus"></i></button>
                    <div class="aol-rail-cap">Baru</div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var coaOptions = <?= json_encode(array_map(function ($c) {
        return ['id' => (int) $c->id, 'text' => $c->kode_akun . ' - ' . $c->nama_akun, 'tipe' => $c->tipe_akun];
    }, $coa_options)) ?>;

    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function buildCoaOpts() {
        var h = '<option value="">-- Pilih Akun Beban --</option>';
        coaOptions.forEach(function(c) { h += '<option value="' + c.id + '">' + esc(c.text) + '</option>'; });
        return h;
    }

    function addLine(d) {
        d = d || {};
        var tr = '<tr>' +
            '<td><select class="form-control form-control-sm bb-coa" name="line_id_coa[]" required>' + buildCoaOpts() + '</select></td>' +
            '<td><input type="text" class="form-control form-control-sm" name="line_keterangan[]" value="' + esc(d.keterangan || '') + '" placeholder="Uraian biaya..."></td>' +
            '<td><input type="number" step="0.01" min="0" class="form-control form-control-sm text-right bb-nom" name="line_nominal[]" value="' + (d.nominal_idr || 0) + '"></td>' +
            '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-del-bb"><i class="fas fa-times"></i></button></td>' +
            '</tr>';
        var $tr = $(tr);
        if (d.id_coa_beban) $tr.find('.bb-coa').val(d.id_coa_beban);
        $('#tbodyBbLines').append($tr);
        recalc();
    }

    function recalc() {
        var tot = 0;
        $('.bb-nom').each(function() { tot += parseFloat($(this).val() || 0); });
        $('#lblBbTotal').text('Rp ' + fmtNum(tot));
    }

    function showForm() {
        $('#panelBebanList').hide();
        $('#panelBebanForm').show();
        $('#btnToggleBebanMode').html('<i class="fas fa-list"></i> Daftar Beban');
    }

    function showList() {
        $('#panelBebanForm').hide();
        $('#panelBebanList').show();
        $('#btnToggleBebanMode').html('<i class="fas fa-plus"></i> Data Baru');
        loadList();
    }

    function resetForm() {
        $('#formBeban')[0].reset();
        $('#bb_id').val('0');
        $('#bb_tgl').val('<?= date('Y-m-d') ?>');
        $('#bb_jth').val('<?= date('Y-m-d', strtotime('+14 days')) ?>');
        $('#bbFormTitle').html('<i class="fas fa-receipt text-danger"></i> Data Baru');
        $('#btnProsesBayarBeban').hide();
        $('#tbodyBbLines').empty();
        addLine();
        showForm();
    }

    function loadList() {
        $('#tbodyBbList').html('<tr><td colspan="10" class="text-center py-4 text-muted">Memuat...</td></tr>');
        $.getJSON(baseUrl + 'acc_beban/ajax_list', {
            tgl_dari: $('#fltBbDari').val(),
            tgl_sampai: $('#fltBbSampai').val(),
            status: $('#fltBbStatus').val()
        }, function(res) {
            var rows = (res && res.data) ? res.data : [];
            if (!rows.length) {
                $('#tbodyBbList').html('<tr><td colspan="10" class="text-center py-4 text-muted">Belum ada pencatatan beban.</td></tr>');
                return;
            }
            var html = '';
            rows.forEach(function(r) {
                var badge = r.status === 'PAID' ? 'acc-badge-open' : (r.status === 'VOID' ? 'acc-badge-locked' : 'acc-badge-closed');
                var act = '';
                if ((r.status === 'POSTED' || r.status === 'PARTIAL') && parseFloat(r.sisa_idr || 0) > 0.01) {
                    act += '<a href="' + baseUrl + 'acc_kas_bank?tab=transaksi&beban_id=' + r.id + '" class="btn btn-sm btn-outline-success mr-1" title="Proses -> Bayar di Kas/Bank"><i class="fas fa-money-bill-wave"></i></a>';
                }
                if (r.id_jurnal) {
                    act += '<a href="' + baseUrl + 'acc_jurnal?view_id=' + r.id_jurnal + '" class="btn btn-sm btn-outline-info mr-1" title="Rincian Jurnal"><i class="fas fa-book"></i></a>';
                }
                if (r.status === 'POSTED' && parseFloat(r.total_dibayar_idr || 0) <= 0.01) {
                    act += '<button type="button" class="btn btn-sm btn-outline-primary btn-edit-bb mr-1" data-id="' + r.id + '" title="Edit / Revisi"><i class="fas fa-edit"></i></button>';
                    act += '<button type="button" class="btn btn-sm btn-outline-danger btn-void-bb" data-id="' + r.id + '" data-no="' + esc(r.no_beban) + '" title="Void"><i class="fas fa-ban"></i></button>';
                }
                html += '<tr>' +
                    '<td class="acc-code font-weight-bold">' + esc(r.no_beban) + '</td>' +
                    '<td>' + esc(r.tgl_beban) + '</td>' +
                    '<td>' + esc(r.tgl_jatuh_tempo || '-') + '</td>' +
                    '<td><small>' + esc((r.kode_hutang || '') + ' ' + (r.nama_hutang || '')) + '</small></td>' +
                    '<td>' + esc(r.nama_divisi || 'Kantor Pusat') + '</td>' +
                    '<td>' + esc(r.keterangan || '-') + '</td>' +
                    '<td class="acc-num font-weight-bold">Rp ' + fmtNum(r.total_idr) + '</td>' +
                    '<td class="acc-num text-success">Rp ' + fmtNum(r.total_dibayar_idr) + '</td>' +
                    '<td class="text-center"><span class="acc-badge ' + badge + '">' + esc(r.status) + '</span></td>' +
                    '<td class="text-center">' + act + '</td>' +
                    '</tr>';
            });
            $('#tbodyBbList').html(html);
        });
    }

    $('#btnBbOpenList').on('click', showList);
    $('#btnNewBbFromList, #btnResetBb').on('click', resetForm);
    $('#btnToggleBebanMode').on('click', function() { if ($('#panelBebanForm').is(':visible')) showList(); else showForm(); });
    $('#btnFilterBb').on('click', loadList);
    $('#btnAddBbLine').on('click', function() { addLine(); });
    $(document).on('click', '.btn-edit-bb', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_beban/ajax_detail/' + id, function(res) {
            if (!res || res.status !== 'success' || !res.data) return;
            var b = res.data;
            $('#bb_id').val(b.id);
            $('#bb_coa_hutang').val(b.id_coa_hutang_beban || '');
            $('#bb_tgl').val(b.tgl_beban || '');
            $('#bb_jth').val(b.tgl_jatuh_tempo || '');
            $('#bb_no').val(b.no_beban || '');
            $('#bb_divisi').val(b.id_divisi || '');
            $('#bb_ket').val(b.keterangan || '');
            $('#bbFormTitle').html('<i class="fas fa-edit text-primary"></i> Revisi Beban: ' + esc(b.no_beban));
            $('#btnProsesBayarBeban').attr('href', baseUrl + 'acc_kas_bank?tab=transaksi&beban_id=' + b.id).show();
            $('#tbodyBbLines').empty();
            (b.lines || []).forEach(function(l) { addLine(l); });
            if (!$('#tbodyBbLines tr').length) addLine();
            showForm();
        });
    });
    $(document).on('input', '.bb-nom', recalc);
    $(document).on('click', '.btn-del-bb', function() { if ($('#tbodyBbLines tr').length > 1) { $(this).closest('tr').remove(); recalc(); } });

    $('#formBeban').on('submit', function(e) {
        e.preventDefault();
        $('#btnSaveBb').prop('disabled', true);
        $.post(baseUrl + 'acc_beban/ajax_save', $(this).serialize(), function(res) {
            if (res.status === 'success') {
                var d = res.data || {};
                $('#btnProsesBayarBeban').attr('href', baseUrl + 'acc_kas_bank?tab=transaksi&beban_id=' + (d.id || 0)).show();
                $('#bbFormTitle').html('<i class="fas fa-receipt text-success"></i> ' + esc(d.no_beban || 'Posted'));
                Swal.fire({
                    icon: 'success',
                    title: 'Pencatatan Beban Diposting',
                    text: res.msg,
                    showCancelButton: true,
                    confirmButtonText: 'Proses Bayar di Kas/Bank',
                    cancelButtonText: 'Buat Baru'
                }).then(function(r) {
                    if ((r.isConfirmed || r.value) && d.id) {
                        window.location.href = baseUrl + 'acc_kas_bank?tab=transaksi&beban_id=' + d.id;
                    } else {
                        resetForm();
                    }
                });
            } else {
                Swal.fire('Gagal', res.msg || 'Gagal menyimpan.', 'error');
            }
        }, 'json').always(function() { $('#btnSaveBb').prop('disabled', false); });
    });

    $(document).on('click', '.btn-void-bb', function() {
        var id = $(this).data('id'), no = $(this).data('no');
        Swal.fire({ title: 'Void ' + no + '?', input: 'text', inputPlaceholder: 'Alasan void', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Ya, Void' }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_beban/ajax_void/' + id, { reason: r.value || 'Void Beban' }, function(res) {
                    if (res.status === 'success') { Swal.fire('Berhasil', res.msg, 'success'); loadList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    addLine();
});
</script>
