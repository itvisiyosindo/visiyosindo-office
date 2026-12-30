<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-search-dollar"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-search-dollar"></i></div>
            <div>
                <h3 class="acc-topbar-title">Buku Besar & Neraca Saldo (General Ledger & Trial Balance)</h3>
                <div class="acc-topbar-sub">Buku Besar &raquo; Histori Akun & Neraca Saldo &bull; Klik No. Jurnal untuk rincian, klik baris Neraca Saldo untuk drill-down</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_jurnal') ?>" class="btn-acc-outline"><i class="fas fa-book-open"></i> Jurnal Umum</a>
            <button type="button" class="btn-acc-success" id="btnExportActiveTab"><i class="fas fa-file-excel"></i> Export Excel</button>
        </div>
    </div>

    <div class="acc-card">
        <!-- Folder Tabs -->
        <div class="acc-tabs" id="glTabs">
            <button type="button" class="acc-tab-btn <?= $active_tab === 'gl' ? 'active' : '' ?>" data-tab="tab-gl">
                <i class="fas fa-list-alt"></i> Buku Besar (Histori Akun)
            </button>
            <button type="button" class="acc-tab-btn <?= $active_tab === 'tb' ? 'active' : '' ?>" data-tab="tab-tb">
                <i class="fas fa-balance-scale"></i> Neraca Saldo (Trial Balance)
            </button>
        </div>

        <!-- Shared Date Filter Bar -->
        <div class="acc-filter-bar">
            <div id="wrapSelectCoa" style="flex:1 1 280px; max-width:380px; <?= $active_tab === 'tb' ? 'display:none;' : '' ?>">
                <select id="gl_id_coa" class="form-control">
                    <?php foreach ($coa_options as $c): ?>
                        <option value="<?= (int) $c->id ?>" <?= (int) $default_coa === (int) $c->id ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="width:145px;">
                <input type="date" id="gl_dari" class="form-control" value="<?= htmlspecialchars($tgl_dari) ?>">
            </div>
            <div style="width:145px;">
                <input type="date" id="gl_sampai" class="form-control" value="<?= htmlspecialchars($tgl_sampai) ?>">
            </div>
            <div id="wrapHideZero" style="<?= $active_tab === 'tb' ? '' : 'display:none;' ?>">
                <div class="custom-control custom-checkbox pt-1">
                    <input type="checkbox" class="custom-control-input" id="tb_hide_zero" checked>
                    <label class="custom-control-label" for="tb_hide_zero" style="font-size:12.5px;">Sembunyikan akun bersaldo nol</label>
                </div>
            </div>
            <button type="button" class="btn-acc-primary" id="btnRunGlTb"><i class="fas fa-sync-alt"></i> Tampilkan</button>
        </div>

        <div class="acc-card-body">
            <!-- TAB 1: BUKU BESAR -->
            <div class="acc-tab-pane <?= $active_tab === 'gl' ? 'active' : '' ?>" id="tab-gl">
                <div class="acc-kpi-strip mb-3">
                    <div class="acc-kpi-mini">
                        <div>
                            <div class="acc-kpi-mini-label">Saldo Awal</div>
                            <div class="acc-kpi-mini-val" style="font-size:16px;" id="glSaldoAwal">Rp 0</div>
                        </div>
                        <div class="acc-kpi-mini-icon" style="background:#f1f5f9;color:#334155;"><i class="fas fa-step-backward"></i></div>
                    </div>
                    <div class="acc-kpi-mini">
                        <div>
                            <div class="acc-kpi-mini-label">Total Mutasi Debit</div>
                            <div class="acc-kpi-mini-val text-primary" style="font-size:16px;" id="glTotDebit">Rp 0</div>
                        </div>
                        <div class="acc-kpi-mini-icon" style="background:#eff6ff;color:#2563eb;"><i class="fas fa-arrow-up"></i></div>
                    </div>
                    <div class="acc-kpi-mini">
                        <div>
                            <div class="acc-kpi-mini-label">Total Mutasi Kredit</div>
                            <div class="acc-kpi-mini-val text-danger" style="font-size:16px;" id="glTotKredit">Rp 0</div>
                        </div>
                        <div class="acc-kpi-mini-icon" style="background:#fef2f2;color:#c62828;"><i class="fas fa-arrow-down"></i></div>
                    </div>
                    <div class="acc-kpi-mini">
                        <div>
                            <div class="acc-kpi-mini-label">Saldo Akhir (<span id="glNormalBadge">-</span>)</div>
                            <div class="acc-kpi-mini-val text-success" style="font-size:16px;" id="glSaldoAkhir">Rp 0</div>
                        </div>
                        <div class="acc-kpi-mini-icon" style="background:#ecfdf5;color:#059669;"><i class="fas fa-wallet"></i></div>
                    </div>
                </div>

                <div class="acc-table-wrap border rounded">
                    <table class="acc-table">
                        <thead>
                            <tr>
                                <th style="width:100px;">Tanggal</th>
                                <th style="width:155px;">No. Jurnal</th>
                                <th style="width:105px;">Sumber</th>
                                <th>Keterangan</th>
                                <th style="width:140px;" class="text-right">Debit (IDR)</th>
                                <th style="width:140px;" class="text-right">Kredit (IDR)</th>
                                <th style="width:155px;" class="text-right">Saldo Berjalan</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyGl">
                            <tr><td colspan="7" class="text-center py-4 text-muted">Memuat buku besar...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: NERACA SALDO -->
            <div class="acc-tab-pane <?= $active_tab === 'tb' ? 'active' : '' ?>" id="tab-tb">
                <div id="tbBalanceAlert" class="mb-2"></div>
                <div class="acc-table-wrap border rounded">
                    <table class="acc-table">
                        <thead>
                            <tr>
                                <th rowspan="2" style="width:110px;">Kode Akun</th>
                                <th rowspan="2">Nama Akun Perkiraan</th>
                                <th colspan="2" class="text-center border-left">Saldo Awal</th>
                                <th colspan="2" class="text-center border-left">Mutasi Periode</th>
                                <th colspan="2" class="text-center border-left">Saldo Akhir</th>
                            </tr>
                            <tr>
                                <th class="text-right border-left">Debit</th>
                                <th class="text-right">Kredit</th>
                                <th class="text-right border-left">Debit</th>
                                <th class="text-right">Kredit</th>
                                <th class="text-right border-left">Debit</th>
                                <th class="text-right">Kredit</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyTb">
                            <tr><td colspan="8" class="text-center py-4 text-muted">Memuat neraca saldo...</td></tr>
                        </tbody>
                        <tfoot id="tfootTb"></tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var activeTab = '<?= $active_tab ?>' === 'tb' ? 'tab-tb' : 'tab-gl';

    if ($.fn.select2) {
        $('#gl_id_coa').select2({ width: '100%' });
    }

    function esc(s) {
        if (s === null || s === undefined) return '';
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function fmtNum(v) {
        return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }

    function loadLedger() {
        var idCoa = $('#gl_id_coa').val();
        $('#tbodyGl').html('<tr><td colspan="7" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat buku besar...</td></tr>');
        $.getJSON(baseUrl + 'acc_buku_besar/ajax_ledger', {
            id_coa: idCoa,
            tgl_dari: $('#gl_dari').val(),
            tgl_sampai: $('#gl_sampai').val()
        }, function(res) {
            if (res.status !== 'success') {
                $('#tbodyGl').html('<tr><td colspan="7" class="text-center py-4 text-danger">' + esc(res.msg) + '</td></tr>');
                return;
            }
            var d = res.data;
            $('#glSaldoAwal').text('Rp ' + fmtNum(d.saldo_awal));
            $('#glTotDebit').text('Rp ' + fmtNum(d.total_debit));
            $('#glTotKredit').text('Rp ' + fmtNum(d.total_kredit));
            $('#glSaldoAkhir').text('Rp ' + fmtNum(d.saldo_akhir));
            $('#glNormalBadge').text(d.coa.saldo_normal === 'D' ? 'Normal: Debit' : 'Normal: Kredit');

            var html = '<tr class="bg-light font-weight-semibold">' +
                '<td>' + esc($('#gl_dari').val().split('-').reverse().join('/')) + '</td>' +
                '<td class="acc-code">-</td>' +
                '<td><span class="acc-badge acc-badge-system">SALDO_AWAL</span></td>' +
                '<td>Saldo Awal Sebelum Periode</td>' +
                '<td class="acc-num">-</td><td class="acc-num">-</td>' +
                '<td class="acc-num font-weight-bold">Rp ' + fmtNum(d.saldo_awal) + '</td></tr>';

            var rows = d.rows || [];
            if (!rows.length) {
                html += '<tr><td colspan="7" class="text-center py-3 text-muted">Tidak ada mutasi jurnal pada periode ini.</td></tr>';
            } else {
                rows.forEach(function(r) {
                    var tgl = r.tgl_jurnal ? r.tgl_jurnal.split('-').reverse().join('/') : '-';
                    html += '<tr>' +
                        '<td>' + tgl + '</td>' +
                        '<td><a href="' + baseUrl + 'acc_jurnal?view_id=' + r.header_id + '" class="acc-code">' + esc(r.no_jurnal) + '</a></td>' +
                        '<td><span class="acc-badge acc-badge-system">' + esc(r.sumber_modul) + '</span></td>' +
                        '<td>' + esc(r.keterangan || r.header_deskripsi || '-') + '</td>' +
                        '<td class="acc-num text-primary">' + (parseFloat(r.debit_idr) > 0 ? fmtNum(r.debit_idr) : '-') + '</td>' +
                        '<td class="acc-num text-danger">' + (parseFloat(r.kredit_idr) > 0 ? fmtNum(r.kredit_idr) : '-') + '</td>' +
                        '<td class="acc-num font-weight-bold">Rp ' + fmtNum(r.saldo_berjalan) + '</td>' +
                        '</tr>';
                });
            }
            $('#tbodyGl').html(html);
        });
    }

    function loadTrialBalance() {
        $('#tbodyTb').html('<tr><td colspan="8" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Menghitung neraca saldo...</td></tr>');
        $.getJSON(baseUrl + 'acc_buku_besar/ajax_trial_balance', {
            tgl_dari: $('#gl_dari').val(),
            tgl_sampai: $('#gl_sampai').val(),
            hide_zero: $('#tb_hide_zero').is(':checked') ? 1 : 0
        }, function(res) {
            if (res.status !== 'success') return;
            var rows = res.data.rows || [];
            var t = res.data.totals || {};

            if (t.is_balanced) {
                $('#tbBalanceAlert').html('<div class="alert alert-success py-2 mb-0" style="font-size:12.5px;"><i class="fas fa-check-circle mr-1"></i> <strong>NERACA SALDO BALANCE</strong> — Total Debit Akhir = Total Kredit Akhir (Rp ' + fmtNum(t.akhir_d) + ')</div>');
            } else {
                $('#tbBalanceAlert').html('<div class="alert alert-danger py-2 mb-0" style="font-size:12.5px;"><i class="fas fa-exclamation-triangle mr-1"></i> <strong>TIDAK BALANCE</strong> — Selisih: Rp ' + fmtNum(t.selisih_akhir) + '</div>');
            }

            if (!rows.length) {
                $('#tbodyTb').html('<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada saldo atau mutasi akun pada periode ini.</td></tr>');
                $('#tfootTb').empty();
                return;
            }

            var html = '';
            rows.forEach(function(r) {
                html += '<tr class="tb-drill-row" data-id="' + r.id + '" style="cursor:pointer;" title="Klik untuk lihat Buku Besar akun ini">' +
                    '<td class="acc-code">' + esc(r.kode_akun) + '</td>' +
                    '<td>' + esc(r.nama_akun) + '</td>' +
                    '<td class="acc-num border-left">' + (r.awal_debit > 0 ? fmtNum(r.awal_debit) : '-') + '</td>' +
                    '<td class="acc-num">' + (r.awal_kredit > 0 ? fmtNum(r.awal_kredit) : '-') + '</td>' +
                    '<td class="acc-num border-left text-primary">' + (r.mutasi_debit > 0 ? fmtNum(r.mutasi_debit) : '-') + '</td>' +
                    '<td class="acc-num text-danger">' + (r.mutasi_kredit > 0 ? fmtNum(r.mutasi_kredit) : '-') + '</td>' +
                    '<td class="acc-num border-left font-weight-bold">' + (r.akhir_debit > 0 ? fmtNum(r.akhir_debit) : '-') + '</td>' +
                    '<td class="acc-num font-weight-bold">' + (r.akhir_kredit > 0 ? fmtNum(r.akhir_kredit) : '-') + '</td>' +
                    '</tr>';
            });
            $('#tbodyTb').html(html);
            $('#tfootTb').html(
                '<tr class="bg-light font-weight-bold">' +
                '<td colspan="2" class="text-right">TOTAL NERACA SALDO (IDR)</td>' +
                '<td class="acc-num border-left">' + fmtNum(t.awal_d) + '</td>' +
                '<td class="acc-num">' + fmtNum(t.awal_k) + '</td>' +
                '<td class="acc-num border-left text-primary">' + fmtNum(t.mut_d) + '</td>' +
                '<td class="acc-num text-danger">' + fmtNum(t.mut_k) + '</td>' +
                '<td class="acc-num border-left">' + fmtNum(t.akhir_d) + '</td>' +
                '<td class="acc-num">' + fmtNum(t.akhir_k) + '</td>' +
                '</tr>'
            );
        });
    }

    function runActive() {
        if (activeTab === 'tab-gl') loadLedger();
        else loadTrialBalance();
    }

    $('#glTabs .acc-tab-btn').on('click', function() {
        activeTab = $(this).data('tab');
        $('#glTabs .acc-tab-btn').removeClass('active');
        $(this).addClass('active');
        $('.acc-tab-pane').removeClass('active');
        $('#' + activeTab).addClass('active');
        if (activeTab === 'tab-gl') {
            $('#wrapSelectCoa').show();
            $('#wrapHideZero').hide();
        } else {
            $('#wrapSelectCoa').hide();
            $('#wrapHideZero').show();
        }
        runActive();
    });

    $('#btnRunGlTb').on('click', runActive);
    $('#gl_id_coa, #tb_hide_zero').on('change', runActive);

    $(document).on('click', '.tb-drill-row', function() {
        var idCoa = $(this).data('id');
        $('#gl_id_coa').val(idCoa).trigger('change.select2');
        $('#glTabs .acc-tab-btn[data-tab="tab-gl"]').click();
    });

    $('#btnExportActiveTab').on('click', function() {
        var dari = $('#gl_dari').val();
        var sampai = $('#gl_sampai').val();
        if (activeTab === 'tab-gl') {
            window.location.href = baseUrl + 'acc_buku_besar/export_ledger_excel?id_coa=' + $('#gl_id_coa').val() + '&tgl_dari=' + dari + '&tgl_sampai=' + sampai;
        } else {
            var hz = $('#tb_hide_zero').is(':checked') ? 1 : 0;
            window.location.href = baseUrl + 'acc_buku_besar/export_tb_excel?tgl_dari=' + dari + '&tgl_sampai=' + sampai + '&hide_zero=' + hz;
        }
    });

    runActive();
});
</script>
