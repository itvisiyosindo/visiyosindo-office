<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-flag-checkered"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-flag-checkered"></i></div>
            <div>
                <h3 class="acc-topbar-title">Saldo Awal Akun Neraca (Cut-Off Accurate)</h3>
                <div class="acc-topbar-sub">Perusahaan &raquo; Saldo Awal &bull; Masukkan saldo akhir Neraca dari Accurate per 31 Des 2026 sebelum Go-Live 1 Jan 2027</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_saldo_awal/download_template?tgl=' . urlencode($default_cutoff)) ?>" id="btnDlTemplateSa" class="btn-acc-outline">
                <i class="fas fa-file-download text-primary"></i> Template Excel
            </a>
            <button type="button" class="btn-acc-outline" id="btnOpenImportSa">
                <i class="fas fa-file-import text-success"></i> Import Excel
            </button>
            <button type="button" class="btn-acc-navy" id="btnSaveDraftSa">
                <i class="fas fa-save"></i> Simpan Draft
            </button>
            <button type="button" class="btn-acc-primary" id="btnPostSa">
                <i class="fas fa-check-double"></i> Posting Saldo Awal
            </button>
        </div>
    </div>

    <div class="acc-tabs mb-3" id="saModuleTabs">
        <button type="button" class="acc-tab-btn active" data-tab="tab-sa-coa"><i class="fas fa-list-ol mr-1"></i> Saldo Awal Akun (COA)</button>
        <button type="button" class="acc-tab-btn" data-tab="tab-sa-ar"><i class="fas fa-file-invoice mr-1 text-primary"></i> Piutang Gantung Cut-Off (AR)</button>
        <button type="button" class="acc-tab-btn" data-tab="tab-sa-ap"><i class="fas fa-file-invoice-dollar mr-1 text-danger"></i> Hutang Gantung Cut-Off (AP)</button>
    </div>

    <div class="acc-tab-pane active" id="tab-sa-coa">
    <div class="acc-card">
        <div class="acc-filter-bar">
            <div style="width:185px;">
                <label class="acc-form-label mb-0" style="font-size:11px;">Tanggal Cut-Off Saldo Awal</label>
                <input type="date" id="sa_tgl_cutoff" class="form-control" value="<?= htmlspecialchars($default_cutoff) ?>">
            </div>
            <div style="flex:1 1 220px; max-width:320px;">
                <label class="acc-form-label mb-0" style="font-size:11px;">Cari Akun Neraca</label>
                <input type="text" id="sa_search" class="form-control" placeholder="Ketik kode atau nama akun...">
            </div>
            <div class="pt-3" id="saPostedBadge"></div>
        </div>

        <form id="formSaldoAwal">
            <div class="acc-table-wrap">
                <table class="acc-table">
                    <thead>
                        <tr>
                            <th style="width:115px;">Kode Akun</th>
                            <th>Nama Akun Neraca</th>
                            <th style="width:170px;">Tipe Akun</th>
                            <th style="width:175px;" class="text-right">Saldo Awal Debit (IDR)</th>
                            <th style="width:175px;" class="text-right">Saldo Awal Kredit (IDR)</th>
                            <th style="width:200px;">Catatan</th>
                        </tr>
                    </thead>
                    <tbody id="tbodySaldoAwal">
                        <tr><td colspan="6" class="text-center py-4 text-muted">Memuat daftar akun neraca...</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="p-3 bg-light border-top">
                <div class="row align-items-center">
                    <div class="col-md-7 mb-2 mb-md-0">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="sa_auto_offset" checked>
                            <label class="custom-control-label font-weight-semibold" for="sa_auto_offset" style="font-size:12.5px;">
                                Auto-imbangi selisih ke akun <code>3-1002 Saldo Awal Ekuitas</code> (Standar Accurate Online saat input bertahap)
                            </label>
                        </div>
                    </div>
                    <div class="col-md-5 text-right" style="font-size:13px;">
                        <span class="mr-3">Debit: <strong class="text-primary acc-num" id="saTotD">Rp 0,00</strong></span>
                        <span class="mr-3">Kredit: <strong class="text-danger acc-num" id="saTotK">Rp 0,00</strong></span>
                        <span>Selisih: <strong class="acc-num" id="saSelisih">Rp 0,00</strong></span>
                    </div>
                </div>
            </div>
        </form>
    </div>
    </div>

    <div class="acc-tab-pane" id="tab-sa-ar">
        <div class="acc-card mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h6 class="font-weight-bold mb-0">Faktur Piutang Gantung per Cut-Off (31 Des 2026)</h6>
                    <small class="text-muted">Faktur di sini langsung muncul di Pencatatan Penerimaan Piutang (AR) &amp; Aging Piutang.</small>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= base_url('acc_saldo_awal/download_template_ar_cutoff') ?>" class="btn-acc-outline"><i class="fas fa-file-download text-primary"></i> Template Cut-Off AR</a>
                    <button type="button" class="btn-acc-outline" id="btnOpenImportAr"><i class="fas fa-file-import text-success"></i> Import Excel/CSV AR</button>
                </div>
            </div>
            <form id="formAddArCutoff" class="row">
                <div class="col-md-3 form-group">
                    <label class="acc-form-label">Customer</label>
                    <select name="id_customer" class="form-control form-control-sm" required>
                        <option value="">-- Pilih Customer --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= htmlspecialchars((string) $c->id_customer) ?>"><?= htmlspecialchars($c->nama_customer) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label class="acc-form-label">No. Invoice Lama</label>
                    <input type="text" name="no_invoice" class="form-control form-control-sm" placeholder="INV/2026/..." required>
                </div>
                <div class="col-md-2 form-group">
                    <label class="acc-form-label">Tgl Invoice</label>
                    <input type="date" name="tgl_invoice" class="form-control form-control-sm" value="<?= htmlspecialchars($default_cutoff) ?>" required>
                </div>
                <div class="col-md-2 form-group">
                    <label class="acc-form-label">Jatuh Tempo</label>
                    <input type="date" name="tgl_jatuh_tempo" class="form-control form-control-sm" value="<?= htmlspecialchars($default_cutoff) ?>" required>
                </div>
                <div class="col-md-1 form-group">
                    <label class="acc-form-label">Uang</label>
                    <select name="currency_code" id="arCoCurr" class="form-control form-control-sm">
                        <?php foreach ($currencies as $cu): ?>
                            <option value="<?= htmlspecialchars($cu->kode) ?>" data-kurs="<?= (float) $cu->kurs_terakhir ?>"><?= htmlspecialchars($cu->kode) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label class="acc-form-label">Kurs &amp; Sisa Tagihan</label>
                    <div class="input-group input-group-sm">
                        <input type="number" step="0.000001" name="kurs" id="arCoKurs" class="form-control text-right" value="1" style="max-width:75px;">
                        <input type="number" step="0.01" min="0.01" name="sisa_orig" class="form-control text-right" placeholder="Nominal" required>
                    </div>
                </div>
                <div class="col-md-12 d-flex justify-content-between align-items-center">
                    <label class="small text-muted mb-0"><input type="checkbox" name="post_gl" value="1"> Juga buat jurnal pembuka GL (Dr 1-1201 / Cr 3-1002) — biarkan tidak dicentang jika saldo 1-1201 sudah diinput di tab COA</label>
                    <button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-plus"></i> Tambah Piutang Cut-Off</button>
                </div>
            </form>
        </div>
        <div class="acc-card">
            <div class="acc-table-wrap">
                <table class="acc-table">
                    <thead><tr><th>Customer</th><th>No. Invoice</th><th>Tgl Invoice</th><th>Jatuh Tempo</th><th class="text-right">Tagihan Awal</th><th class="text-right">Sisa Piutang</th><th>Jurnal GL</th><th class="text-center">Status</th></tr></thead>
                    <tbody id="tbodyArCutoff"><tr><td colspan="8" class="text-center py-4 text-muted">Klik tab untuk memuat data...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="acc-tab-pane" id="tab-sa-ap">
        <div class="acc-card mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h6 class="font-weight-bold mb-0">Tagihan Hutang Gantung per Cut-Off (31 Des 2026)</h6>
                    <small class="text-muted">Tagihan di sini langsung muncul di Pembayaran Pembelian (AP) &amp; Aging Hutang.</small>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= base_url('acc_saldo_awal/download_template_ap_cutoff') ?>" class="btn-acc-outline"><i class="fas fa-file-download text-primary"></i> Template Cut-Off AP</a>
                    <button type="button" class="btn-acc-outline" id="btnOpenImportAp"><i class="fas fa-file-import text-success"></i> Import Excel/CSV AP</button>
                </div>
            </div>
            <form id="formAddApCutoff" class="row">
                <input type="hidden" name="nama_pemasok" id="apCoSupName" value="">
                <div class="col-md-3 form-group">
                    <label class="acc-form-label">Pemasok / Forwarder</label>
                    <select name="supplier_key" id="apCoSup" class="form-control form-control-sm" required>
                        <option value="">-- Pilih Pemasok --</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= htmlspecialchars($s->sumber . '|' . $s->id) ?>" data-name="<?= htmlspecialchars($s->nama) ?>"><?= htmlspecialchars($s->nama . ' (' . $s->sumber . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label class="acc-form-label">No. Bill / Tagihan</label>
                    <input type="text" name="no_bill" class="form-control form-control-sm" placeholder="BILL/2026/..." required>
                </div>
                <div class="col-md-2 form-group">
                    <label class="acc-form-label">No. Faktur Supplier</label>
                    <input type="text" name="no_faktur_supplier" class="form-control form-control-sm" placeholder="Opsional">
                </div>
                <div class="col-md-2 form-group">
                    <label class="acc-form-label">Tgl Bill / Jth Tempo</label>
                    <div class="input-group input-group-sm">
                        <input type="date" name="tgl_bill" class="form-control" value="<?= htmlspecialchars($default_cutoff) ?>" required>
                        <input type="date" name="tgl_jatuh_tempo" class="form-control" value="<?= htmlspecialchars($default_cutoff) ?>" required>
                    </div>
                </div>
                <div class="col-md-1 form-group">
                    <label class="acc-form-label">Uang</label>
                    <select name="currency_code" id="apCoCurr" class="form-control form-control-sm">
                        <?php foreach ($currencies as $cu): ?>
                            <option value="<?= htmlspecialchars($cu->kode) ?>" data-kurs="<?= (float) $cu->kurs_terakhir ?>"><?= htmlspecialchars($cu->kode) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label class="acc-form-label">Kurs &amp; Sisa Hutang</label>
                    <div class="input-group input-group-sm">
                        <input type="number" step="0.000001" name="kurs" id="apCoKurs" class="form-control text-right" value="1" style="max-width:75px;">
                        <input type="number" step="0.01" min="0.01" name="sisa_orig" class="form-control text-right" placeholder="Nominal" required>
                    </div>
                </div>
                <div class="col-md-12 d-flex justify-content-between align-items-center">
                    <label class="small text-muted mb-0"><input type="checkbox" name="post_gl" value="1"> Juga buat jurnal pembuka GL (Dr 3-1002 / Cr 2-1101) — biarkan tidak dicentang jika saldo 2-1101 sudah diinput di tab COA</label>
                    <button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-plus"></i> Tambah Hutang Cut-Off</button>
                </div>
            </form>
        </div>
        <div class="acc-card">
            <div class="acc-table-wrap">
                <table class="acc-table">
                    <thead><tr><th>Pemasok</th><th>No. Bill</th><th>No. Faktur Supplier</th><th>Tgl Bill</th><th>Jatuh Tempo</th><th class="text-right">Hutang Awal</th><th class="text-right">Sisa Hutang</th><th>Jurnal GL</th><th class="text-center">Status</th></tr></thead>
                    <tbody id="tbodyApCutoff"><tr><td colspan="9" class="text-center py-4 text-muted">Klik tab untuk memuat data...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Import Cut-Off AR -->
<div class="modal fade" id="modalImportArCo" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title">Import Excel/CSV Piutang Cut-Off</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formImportArCo" enctype="multipart/form-data"><div class="modal-body">
        <p class="small text-muted">Gunakan format <strong>Template Cut-Off AR</strong> (.xlsx/.csv).</p>
        <input type="file" name="file_ar" class="form-control mb-2" accept=".xlsx,.xls,.csv" required>
        <label class="small"><input type="checkbox" name="post_gl" value="1"> Buat jurnal GL otomatis per faktur (jika akun 1-1201 belum diinput di COA)</label>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary">Upload &amp; Import AR</button></div></form>
</div></div></div>

<!-- Modal Import Cut-Off AP -->
<div class="modal fade" id="modalImportApCo" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title">Import Excel/CSV Hutang Cut-Off</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formImportApCo" enctype="multipart/form-data"><div class="modal-body">
        <p class="small text-muted">Gunakan format <strong>Template Cut-Off AP</strong> (.xlsx/.csv).</p>
        <input type="file" name="file_ap" class="form-control mb-2" accept=".xlsx,.xls,.csv" required>
        <label class="small"><input type="checkbox" name="post_gl" value="1"> Buat jurnal GL otomatis per tagihan (jika akun 2-1101 belum diinput di COA)</label>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary">Upload &amp; Import AP</button></div></form>
</div></div></div>

<!-- Modal Import Excel Saldo Awal -->
<div class="modal fade" id="modalImportSa" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header acc-modal-header">
                <h5 class="modal-title"><i class="fas fa-file-import mr-2"></i>Import Excel Saldo Awal</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formImportSa" enctype="multipart/form-data">
                <div class="modal-body">
                    <p class="text-muted" style="font-size:12.5px;">
                        Upload file <code>.xlsx</code> / <code>.csv</code> dengan kolom <code>No. Akun</code>, <code>Debit (IDR)</code>, dan <code>Kredit (IDR)</code> (sesuai Template Excel Saldo Awal).
                    </p>
                    <input type="file" name="file_sa" class="form-control" accept=".xlsx,.xls,.csv" required>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn-acc-outline" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-acc-primary" id="btnRunImportSa"><i class="fas fa-upload"></i> Import Draft</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';

    function esc(s) {
        if (s === null || s === undefined) return '';
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function fmtNum(v) {
        return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }

    function recalcSa() {
        var totD = 0, totK = 0;
        $('#tbodySaldoAwal tr').each(function() {
            totD += parseFloat($(this).find('.sa-debit').val() || 0);
            totK += parseFloat($(this).find('.sa-kredit').val() || 0);
        });
        $('#saTotD').text('Rp ' + fmtNum(totD));
        $('#saTotK').text('Rp ' + fmtNum(totK));
        $('#saSelisih').text('Rp ' + fmtNum(Math.abs(totD - totK)));
    }

    function loadSaldoAwal() {
        var tgl = $('#sa_tgl_cutoff').val();
        $('#btnDlTemplateSa').attr('href', baseUrl + 'acc_saldo_awal/download_template?tgl=' + encodeURIComponent(tgl));
        $('#tbodySaldoAwal').html('<tr><td colspan="6" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat akun neraca...</td></tr>');

        $.getJSON(baseUrl + 'acc_saldo_awal/ajax_load', { tgl_cut_off: tgl }, function(res) {
            if (res.status !== 'success') return;
            var d = res.data;
            if (d.posted_jurnal) {
                $('#saPostedBadge').html('<a href="' + baseUrl + 'acc_jurnal?view_id=' + d.posted_jurnal.id + '" class="acc-badge acc-badge-open"><i class="fas fa-check-circle"></i> Terposting: ' + esc(d.posted_jurnal.no_jurnal) + '</a>');
            } else {
                $('#saPostedBadge').html('<span class="acc-badge acc-badge-closed">Belum Diposting (Draft)</span>');
            }

            var html = '';
            (d.rows || []).forEach(function(r) {
                var dVal = parseFloat(r.debit_idr) > 0 ? r.debit_idr : '';
                var kVal = parseFloat(r.kredit_idr) > 0 ? r.kredit_idr : '';
                html += '<tr class="sa-row" data-search="' + esc((r.kode_akun + ' ' + r.nama_akun + ' ' + r.tipe_label).toLowerCase()) + '">' +
                    '<td class="acc-code">' + esc(r.kode_akun) + '<input type="hidden" name="id_coa[]" value="' + r.id_coa + '"></td>' +
                    '<td class="font-weight-semibold">' + esc(r.nama_akun) + '</td>' +
                    '<td>' + esc(r.tipe_label) + '</td>' +
                    '<td><input type="number" step="0.01" min="0" class="form-control form-control-sm text-right sa-debit" name="debit_idr[]" value="' + dVal + '" placeholder="0.00"></td>' +
                    '<td><input type="number" step="0.01" min="0" class="form-control form-control-sm text-right sa-kredit" name="kredit_idr[]" value="' + kVal + '" placeholder="0.00"></td>' +
                    '<td><input type="text" class="form-control form-control-sm" name="catatan[]" value="' + esc(r.catatan || '') + '" placeholder="Opsional"></td>' +
                    '</tr>';
            });
            $('#tbodySaldoAwal').html(html);
            recalcSa();
        });
    }

    function submitSa(postFlag) {
        var payload = $('#formSaldoAwal').serialize() +
            '&tgl_cut_off=' + encodeURIComponent($('#sa_tgl_cutoff').val()) +
            '&post_to_journal=' + (postFlag ? '1' : '0') +
            '&auto_offset_equity=' + ($('#sa_auto_offset').is(':checked') ? '1' : '0');

        $.post(baseUrl + 'acc_saldo_awal/ajax_save', payload, function(res) {
            if (res.status === 'success') {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.msg });
                loadSaldoAwal();
            } else {
                Swal.fire('Gagal', res.msg, 'error');
            }
        }, 'json');
    }

    $('#sa_tgl_cutoff').on('change', loadSaldoAwal);
    $('#sa_search').on('keyup', function() {
        var q = $(this).val().toLowerCase().trim();
        $('#tbodySaldoAwal tr.sa-row').each(function() {
            var match = !q || $(this).data('search').indexOf(q) !== -1;
            $(this).toggle(match);
        });
    });

    $(document).on('input', '.sa-debit', function() {
        if (parseFloat($(this).val() || 0) > 0) $(this).closest('tr').find('.sa-kredit').val('');
        recalcSa();
    });
    $(document).on('input', '.sa-kredit', function() {
        if (parseFloat($(this).val() || 0) > 0) $(this).closest('tr').find('.sa-debit').val('');
        recalcSa();
    });

    $('#btnSaveDraftSa').on('click', function() { submitSa(false); });
    $('#btnPostSa').on('click', function() {
        Swal.fire({
            title: 'Posting Saldo Awal ke Jurnal?',
            text: 'Saldo awal per ' + $('#sa_tgl_cutoff').val() + ' akan diposting ke Buku Besar.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#c62828',
            confirmButtonText: 'Ya, Posting Sekarang',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (r.isConfirmed || r.value) submitSa(true);
        });
    });

    $('#btnOpenImportSa').on('click', function() {
        $('#formImportSa')[0].reset();
        $('#modalImportSa').modal('show');
    });
    $('#formImportSa').on('submit', function(e) {
        e.preventDefault();
        var fd = new FormData(this);
        fd.append('tgl_cut_off', $('#sa_tgl_cutoff').val());
        $.ajax({
            url: baseUrl + 'acc_saldo_awal/ajax_import_excel',
            type: 'POST',
            data: fd,
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    $('#modalImportSa').modal('hide');
                    Swal.fire('Berhasil', res.msg, 'success');
                    loadSaldoAwal();
                } else {
                    Swal.fire('Gagal', res.msg, 'error');
                }
            }
        });
    });

    loadSaldoAwal();

    function loadArCutoff() {
        $.getJSON(baseUrl + 'acc_saldo_awal/ajax_list_ar_cutoff', function(res) {
            var rows = (res && res.data) || [];
            if (!rows.length) { $('#tbodyArCutoff').html('<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada faktur piutang cut-off.</td></tr>'); return; }
            var h = '';
            rows.forEach(function(r) {
                h += '<tr><td>' + esc(r.nama_customer) + '</td><td class="acc-code">' + esc(r.no_invoice) + '</td><td>' + esc(r.tgl_invoice) + '</td><td>' + esc(r.tgl_jatuh_tempo) + '</td><td class="acc-num">' + esc(r.currency_code) + ' ' + fmtNum(r.piutang_tagih_dec) + '</td><td class="acc-num font-weight-bold text-primary">' + esc(r.currency_code) + ' ' + fmtNum(r.sisa_piutang_dec) + '</td><td class="acc-code">' + esc(r.no_jurnal || '-') + '</td><td class="text-center"><span class="acc-badge acc-badge-open">' + esc(r.status_bayar) + '</span></td></tr>';
            });
            $('#tbodyArCutoff').html(h);
        });
    }

    function loadApCutoff() {
        $.getJSON(baseUrl + 'acc_saldo_awal/ajax_list_ap_cutoff', function(res) {
            var rows = (res && res.data) || [];
            if (!rows.length) { $('#tbodyApCutoff').html('<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada tagihan hutang cut-off.</td></tr>'); return; }
            var h = '';
            rows.forEach(function(r) {
                h += '<tr><td>' + esc(r.nama_pemasok) + '</td><td class="acc-code">' + esc(r.no_bill) + '</td><td>' + esc(r.no_faktur_supplier || '-') + '</td><td>' + esc(r.tgl_bill) + '</td><td>' + esc(r.tgl_jatuh_tempo) + '</td><td class="acc-num">' + esc(r.currency_code) + ' ' + fmtNum(r.hutang_bayar_orig) + '</td><td class="acc-num font-weight-bold text-danger">' + esc(r.currency_code) + ' ' + fmtNum(r.sisa_hutang_orig) + '</td><td class="acc-code">' + esc(r.no_jurnal || '-') + '</td><td class="text-center"><span class="acc-badge acc-badge-open">' + esc(r.status_bayar) + '</span></td></tr>';
            });
            $('#tbodyApCutoff').html(h);
        });
    }

    $('#saModuleTabs .acc-tab-btn').on('click', function() {
        var t = $(this).data('tab');
        $('#saModuleTabs .acc-tab-btn').removeClass('active'); $(this).addClass('active');
        $('.acc-tab-pane').removeClass('active'); $('#' + t).addClass('active');
        if (t === 'tab-sa-ar') loadArCutoff();
        else if (t === 'tab-sa-ap') loadApCutoff();
    });
    $('#arCoCurr').on('change', function() { $('#arCoKurs').val($(this).find(':selected').data('kurs') || 1); });
    $('#apCoCurr').on('change', function() { $('#apCoKurs').val($(this).find(':selected').data('kurs') || 1); });
    $('#apCoSup').on('change', function() { $('#apCoSupName').val($(this).find(':selected').data('name') || ''); });

    $('#formAddArCutoff').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_saldo_awal/ajax_add_ar_cutoff', $(this).serialize(), function(res) {
            if (res.status === 'success') { Swal.fire('Berhasil', res.msg, 'success'); $('#formAddArCutoff')[0].reset(); loadArCutoff(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $('#formAddApCutoff').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_saldo_awal/ajax_add_ap_cutoff', $(this).serialize(), function(res) {
            if (res.status === 'success') { Swal.fire('Berhasil', res.msg, 'success'); $('#formAddApCutoff')[0].reset(); loadApCutoff(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $('#btnOpenImportAr').on('click', function() { $('#modalImportArCo').modal('show'); });
    $('#btnOpenImportAp').on('click', function() { $('#modalImportApCo').modal('show'); });
    $('#formImportArCo').on('submit', function(e) {
        e.preventDefault();
        $.ajax({ url: baseUrl + 'acc_saldo_awal/ajax_import_ar_cutoff', type: 'POST', data: new FormData(this), contentType: false, processData: false, dataType: 'json', success: function(res) {
            if (res.status === 'success') { $('#modalImportArCo').modal('hide'); Swal.fire('Berhasil', res.msg, 'success'); loadArCutoff(); } else Swal.fire('Gagal', res.msg, 'error');
        }});
    });
    $('#formImportApCo').on('submit', function(e) {
        e.preventDefault();
        $.ajax({ url: baseUrl + 'acc_saldo_awal/ajax_import_ap_cutoff', type: 'POST', data: new FormData(this), contentType: false, processData: false, dataType: 'json', success: function(res) {
            if (res.status === 'success') { $('#modalImportApCo').modal('hide'); Swal.fire('Berhasil', res.msg, 'success'); loadApCutoff(); } else Swal.fire('Gagal', res.msg, 'error');
        }});
    });
});
</script>
