<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-book-open"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <!-- Top Action Bar -->
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-book-open"></i></div>
            <div>
                <h3 class="acc-topbar-title" id="jurnalPageHeading">Daftar Jurnal Umum & Otomatis</h3>
                <div class="acc-topbar-sub">Buku Besar &raquo; Jurnal Umum &bull; Immutability Audit: Jurnal Posted hanya bisa dibatalkan via Void / Reversal</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_buku_besar') ?>" class="btn-acc-outline">
                <i class="fas fa-search-dollar"></i> Buku Besar & Neraca Saldo
            </a>
            <button type="button" class="btn-acc-primary" id="btnToggleJurnalMode">
                <i class="fas fa-plus"></i> Buat Jurnal Baru
            </button>
        </div>
    </div>

    <!-- LIST VIEW PANEL -->
    <div id="panelJurnalList">
        <!-- KPI Strip -->
        <div class="acc-kpi-strip">
            <div class="acc-kpi-mini">
                <div>
                    <div class="acc-kpi-mini-label">Total Jurnal</div>
                    <div class="acc-kpi-mini-val" id="statJrnTotal">0</div>
                </div>
                <div class="acc-kpi-mini-icon" style="background:#eff6ff;color:#2563eb;"><i class="fas fa-file-alt"></i></div>
            </div>
            <div class="acc-kpi-mini">
                <div>
                    <div class="acc-kpi-mini-label">Posted</div>
                    <div class="acc-kpi-mini-val text-success" id="statJrnPosted">0</div>
                </div>
                <div class="acc-kpi-mini-icon" style="background:#ecfdf5;color:#059669;"><i class="fas fa-check-circle"></i></div>
            </div>
            <div class="acc-kpi-mini">
                <div>
                    <div class="acc-kpi-mini-label">Draft</div>
                    <div class="acc-kpi-mini-val text-warning" id="statJrnDraft">0</div>
                </div>
                <div class="acc-kpi-mini-icon" style="background:#fffbeb;color:#d97706;"><i class="fas fa-pencil-alt"></i></div>
            </div>
            <div class="acc-kpi-mini">
                <div>
                    <div class="acc-kpi-mini-label">Total Nilai Posted (IDR)</div>
                    <div class="acc-kpi-mini-val" style="font-size:16px;" id="statJrnSum">Rp 0</div>
                </div>
                <div class="acc-kpi-mini-icon" style="background:#fef2f2;color:#c62828;"><i class="fas fa-coins"></i></div>
            </div>
        </div>

        <div class="acc-card">
            <div class="acc-filter-bar">
                <div style="width:145px;">
                    <input type="date" id="fltDari" class="form-control" value="<?= htmlspecialchars($default_dari) ?>" title="Dari Tanggal">
                </div>
                <div style="width:145px;">
                    <input type="date" id="fltSampai" class="form-control" value="<?= htmlspecialchars($default_sampai) ?>" title="Sampai Tanggal">
                </div>
                <div style="width:140px;">
                    <select id="fltStatus" class="form-control">
                        <option value="">Semua Status</option>
                        <option value="POSTED">POSTED</option>
                        <option value="DRAFT">DRAFT</option>
                        <option value="VOID">VOID</option>
                    </select>
                </div>
                <div style="width:160px;">
                    <select id="fltSumber" class="form-control">
                        <option value="">Semua Sumber</option>
                        <?php foreach ($sources as $src): ?>
                            <option value="<?= htmlspecialchars($src) ?>"><?= htmlspecialchars($src) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="flex:1 1 200px;">
                    <input type="text" id="fltKeyword" class="form-control" placeholder="Cari No. Jurnal, No. Ref, atau Keterangan...">
                </div>
                <button type="button" class="btn-acc-navy" id="btnFilterJurnal"><i class="fas fa-search"></i> Tampilkan</button>
            </div>

            <div class="acc-table-wrap">
                <table class="acc-table">
                    <thead>
                        <tr>
                            <th style="width:105px;">Tanggal</th>
                            <th style="width:160px;">No. Jurnal</th>
                            <th style="width:110px;">Sumber</th>
                            <th>Deskripsi / Referensi</th>
                            <th style="width:65px;" class="text-center">Baris</th>
                            <th style="width:150px;" class="text-right">Total (IDR)</th>
                            <th style="width:95px;" class="text-center">Status</th>
                            <th style="width:165px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyJurnal">
                        <tr><td colspan="8" class="text-center py-4 text-muted">Memuat daftar jurnal...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- FORM VIEW PANEL (Accurate Online Style) -->
    <div id="panelJurnalForm" style="display:none;">
        <form id="formJurnal">
            <input type="hidden" name="id" id="jrn_id" value="0">
            <input type="hidden" name="save_mode" id="jrn_save_mode" value="POSTED">
            <div class="acc-card" style="overflow:visible;">
                <!-- Accurate Online Top Document Bar (Green List Button + Doc Tab) -->
                <div class="aol-doc-bar">
                    <div class="aol-doc-bar-left">
                        <button type="button" class="aol-green-list-btn" id="btnBackToList" title="Daftar Jurnal Umum"><i class="fas fa-bars"></i></button>
                        <div class="aol-doc-tab" id="jrnFormTitle"><i class="fas fa-book-open text-danger"></i> Data Baru</div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center pb-1" style="gap:6px;">
                        <button type="button" class="btn btn-xs btn-outline-secondary" id="btnSaveDraft"><i class="fas fa-save mr-1"></i>Simpan Draft</button>
                    </div>
                </div>
                <div class="aol-form-shell">
                <div class="aol-form-main">
                    <div class="row">
                        <div class="col-md-2 mb-3">
                            <label class="acc-form-label">Tanggal Jurnal <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="tgl_jurnal" id="jrn_tgl" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">Nomor Jurnal</label>
                            <input type="text" class="form-control" name="no_jurnal" id="jrn_no" placeholder="(Otomatis saat Posting)">
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="acc-form-label">Mata Uang</label>
                            <select class="form-control" name="currency_code" id="jrn_currency">
                                <?php foreach ($currencies as $cu): ?>
                                    <option value="<?= htmlspecialchars($cu->kode) ?>" data-kurs="<?= (float) $cu->kurs_terakhir ?>"><?= htmlspecialchars($cu->kode) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="acc-form-label">Kurs (IDR)</label>
                            <input type="number" step="0.01" class="form-control text-right" name="kurs" id="jrn_kurs" value="1">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">No. Referensi / Bukti</label>
                            <input type="text" class="form-control" name="sumber_no" id="jrn_ref" placeholder="No. Memo / BKK / BKM">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="acc-form-label">Cabang / Divisi (Profit Center)</label>
                            <select class="form-control" name="id_divisi" id="jrn_divisi">
                                <option value="">-- Semua / Kantor Pusat --</option>
                                <?php foreach (($divisi_list ?? []) as $dv): ?>
                                    <option value="<?= (int) $dv->id ?>"><?= htmlspecialchars($dv->kode_divisi . ' - ' . $dv->nama_divisi) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-8 mb-3">
                            <label class="acc-form-label">Keterangan / Memo Jurnal</label>
                            <input type="text" class="form-control" name="deskripsi" id="jrn_deskripsi" placeholder="Contoh: Penyesuaian biaya listrik & internet bulan berjalan">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="acc-section-title mb-0"><i class="fas fa-list-ol"></i> Rincian Baris Akun (Debit = Kredit)</h6>
                        <button type="button" class="btn-acc-outline btn-sm" id="btnAddJrnRow"><i class="fas fa-plus"></i> Tambah Baris</button>
                    </div>

                    <div class="table-responsive" style="border:1px solid #e2e8f0; border-radius:6px;">
                        <table class="acc-table" id="tblJrnLines">
                            <thead>
                                <tr>
                                    <th style="width:40px;" class="text-center">#</th>
                                    <th style="min-width:280px;">Akun Perkiraan (COA) <span class="text-danger">*</span></th>
                                    <th style="min-width:200px;">Keterangan Baris</th>
                                    <th style="width:170px;" class="text-right">Debit (<span class="lblCurr">IDR</span>)</th>
                                    <th style="width:170px;" class="text-right">Kredit (<span class="lblCurr">IDR</span>)</th>
                                    <th style="width:50px;" class="text-center">Hapus</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyJrnLines"></tbody>
                        </table>
                    </div>

                    <!-- Sticky Balance Summary Footer -->
                    <div class="row mt-3 align-items-center">
                        <div class="col-md-6">
                            <div id="jrnBalanceBadge" class="p-2 px-3 rounded border d-inline-flex align-items-center" style="background:#f8fafc; font-size:13px;">
                                <i class="fas fa-balance-scale mr-2"></i> Menunggu input nominal...
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded border bg-light">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="font-weight-semibold">Total Debit:</span>
                                    <span class="acc-num font-weight-bold text-primary" id="lblTotDebit">0.00</span>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="font-weight-semibold">Total Kredit:</span>
                                    <span class="acc-num font-weight-bold text-danger" id="lblTotKredit">0.00</span>
                                </div>
                                <div class="d-flex justify-content-between border-top pt-1">
                                    <span class="font-weight-bold">Selisih:</span>
                                    <span class="acc-num font-weight-bold" id="lblSelisih">0.00</span>
                                </div>
                                <div class="text-right text-muted mt-1" id="lblIdrEquiv" style="font-size:11.5px; display:none;"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Accurate Online Right Vertical Action Rail -->
                <div class="aol-action-rail">
                    <button type="button" class="aol-rail-btn aol-rail-save" id="btnSavePost" title="Simpan &amp; Posting Jurnal"><i class="fas fa-save"></i></button>
                    <div class="aol-rail-cap">Simpan</div>

                    <button type="button" class="aol-rail-btn aol-rail-new" id="btnSaveNew" title="Simpan &amp; Buat Baru"><i class="fas fa-plus"></i></button>
                    <div class="aol-rail-cap">Simpan+</div>
                </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Rincian Jurnal (Accurate Pop-up) -->
<div class="modal fade" id="modalRincianJurnal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header acc-modal-header">
                <h5 class="modal-title"><i class="fas fa-search-dollar mr-2"></i>Rincian Jurnal: <span id="rjNo">-</span></h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="rjBody">Memuat...</div>
            <div class="modal-footer bg-light">
                <a href="#" target="_blank" id="rjBtnPrint" class="btn-acc-outline"><i class="fas fa-print"></i> Cetak Voucher</a>
                <button type="button" id="rjBtnEdit" class="btn btn-primary btn-sm" style="display:none;"><i class="fas fa-edit"></i> Edit / Revisi</button>
                <button type="button" id="rjBtnVoid" class="btn btn-danger btn-sm" style="display:none;"><i class="fas fa-ban"></i> Void / Buat Jurnal Balik</button>
                <button type="button" class="btn-acc-navy" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var coaOptions = <?= json_encode(array_map(function($c) {
        return ['id' => (int) $c->id, 'text' => $c->kode_akun . ' - ' . $c->nama_akun];
    }, $coa_options)) ?>;
    var rowCounter = 0;
    var activeModalJurnalId = 0;

    function esc(s) {
        if (s === null || s === undefined) return '';
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function fmtNum(v) {
        return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }

    function buildCoaOptionsHtml(selectedId) {
        var html = '<option value="">-- Pilih Akun Perkiraan --</option>';
        coaOptions.forEach(function(c) {
            var sel = (parseInt(selectedId || 0, 10) === c.id) ? 'selected' : '';
            html += '<option value="' + c.id + '" ' + sel + '>' + esc(c.text) + '</option>';
        });
        return html;
    }

    function addLineRow(data) {
        data = data || {};
        rowCounter++;
        var tr = $('<tr>' +
            '<td class="text-center line-idx">' + ($('#tbodyJrnLines tr').length + 1) + '</td>' +
            '<td><select class="form-control form-control-sm jrn-coa-select" name="line_id_coa[]">' + buildCoaOptionsHtml(data.id_coa) + '</select></td>' +
            '<td><input type="text" class="form-control form-control-sm" name="line_keterangan[]" value="' + esc(data.keterangan || '') + '" placeholder="Keterangan baris"></td>' +
            '<td><input type="number" step="0.01" min="0" class="form-control form-control-sm text-right jrn-debit" name="line_debit[]" value="' + (data.debit ? data.debit : '') + '" placeholder="0.00"></td>' +
            '<td><input type="number" step="0.01" min="0" class="form-control form-control-sm text-right jrn-kredit" name="line_kredit[]" value="' + (data.kredit ? data.kredit : '') + '" placeholder="0.00"></td>' +
            '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-rem-row"><i class="fas fa-times"></i></button></td>' +
            '</tr>');
        $('#tbodyJrnLines').append(tr);
        if ($.fn.select2) {
            tr.find('.jrn-coa-select').select2({ width: '100%' });
        }
        recalcTotals();
    }

    function renumberRows() {
        $('#tbodyJrnLines tr').each(function(i) {
            $(this).find('.line-idx').text(i + 1);
        });
    }

    function recalcTotals() {
        var totD = 0, totK = 0;
        $('#tbodyJrnLines tr').each(function() {
            totD += parseFloat($(this).find('.jrn-debit').val() || 0);
            totK += parseFloat($(this).find('.jrn-kredit').val() || 0);
        });
        var diff = Math.abs(totD - totK);
        var curr = $('#jrn_currency').val() || 'IDR';
        var kurs = parseFloat($('#jrn_kurs').val() || 1) || 1;
        $('.lblCurr').text(curr);
        $('#lblTotDebit').text(fmtNum(totD));
        $('#lblTotKredit').text(fmtNum(totK));
        $('#lblSelisih').text(fmtNum(diff));

        if (curr !== 'IDR') {
            $('#lblIdrEquiv').text('Ekuivalen IDR: Debit Rp ' + fmtNum(totD * kurs) + ' | Kredit Rp ' + fmtNum(totK * kurs)).show();
        } else {
            $('#lblIdrEquiv').hide();
        }

        var badge = $('#jrnBalanceBadge');
        if (totD <= 0 && totK <= 0) {
            badge.css({ background: '#f8fafc', color: '#475569', borderColor: '#e2e8f0' })
                .html('<i class="fas fa-balance-scale mr-2"></i> Isi baris Debit & Kredit terlebih dahulu');
        } else if (diff < 0.01) {
            badge.css({ background: '#dcfce7', color: '#166534', borderColor: '#86efac' })
                .html('<i class="fas fa-check-circle mr-2"></i> <strong>BALANCE</strong> — Siap Posting');
        } else {
            badge.css({ background: '#fee2e2', color: '#991b1b', borderColor: '#fca5a5' })
                .html('<i class="fas fa-exclamation-triangle mr-2"></i> <strong>TIDAK BALANCE</strong> — Selisih ' + curr + ' ' + fmtNum(diff));
        }
    }

    function showForm(journalData) {
        $('#panelJurnalList').hide();
        $('#panelJurnalForm').show();
        $('#btnToggleJurnalMode').html('<i class="fas fa-list"></i> Kembali ke Daftar');
        $('#tbodyJrnLines').empty();

        if (journalData) {
            var isPostedRev = (journalData.status === 'POSTED');
            $('#jrnFormTitle').html('<i class="fas fa-edit text-danger"></i> ' + (isPostedRev ? 'Revisi Jurnal POSTED: ' : 'Edit Draft Jurnal: ') + esc(journalData.no_jurnal));
            $('#jrn_id').val(journalData.id);
            $('#jrn_tgl').val(journalData.tgl_jurnal);
            $('#jrn_no').val(isPostedRev ? '' : journalData.no_jurnal);
            $('#jrn_currency').val(journalData.currency_code || 'IDR');
            $('#jrn_kurs').val(journalData.kurs || 1);
            $('#jrn_ref').val(journalData.sumber_no || '');
            $('#jrn_divisi').val(journalData.id_divisi || '');
            $('#jrn_deskripsi').val(journalData.deskripsi || '');
            var curr = journalData.currency_code || 'IDR';
            (journalData.lines || []).forEach(function(l) {
                addLineRow({
                    id_coa: l.id_coa,
                    keterangan: l.keterangan,
                    debit: curr === 'IDR' ? l.debit_idr : l.debit_orig,
                    kredit: curr === 'IDR' ? l.kredit_idr : l.kredit_orig
                });
            });
            if ((journalData.lines || []).length < 2) {
                addLineRow();
            }
        } else {
            $('#jrnFormTitle').html('<i class="fas fa-plus-circle text-danger"></i> Entri Jurnal Umum Baru');
            $('#formJurnal')[0].reset();
            $('#jrn_id').val('0');
            $('#jrn_tgl').val('<?= date('Y-m-d') ?>');
            $('#jrn_currency').val('IDR');
            $('#jrn_kurs').val('1');
            addLineRow();
            addLineRow();
        }
        recalcTotals();
    }

    function showList() {
        $('#panelJurnalForm').hide();
        $('#panelJurnalList').show();
        $('#btnToggleJurnalMode').html('<i class="fas fa-plus"></i> Buat Jurnal Baru');
        loadJurnalList();
    }

    function loadJurnalList() {
        $('#tbodyJurnal').html('<tr><td colspan="8" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat daftar jurnal...</td></tr>');
        $.getJSON(baseUrl + 'acc_jurnal/ajax_list', {
            tgl_dari: $('#fltDari').val(),
            tgl_sampai: $('#fltSampai').val(),
            status: $('#fltStatus').val(),
            sumber_modul: $('#fltSumber').val(),
            keyword: $('#fltKeyword').val()
        }, function(res) {
            if (res.status !== 'success') return;
            var d = res.data || {};
            var rows = d.rows || [];
            var st = d.stats || {};
            $('#statJrnTotal').text(st.total || 0);
            $('#statJrnPosted').text(st.posted_cnt || 0);
            $('#statJrnDraft').text(st.draft_cnt || 0);
            $('#statJrnSum').text('Rp ' + fmtNum(st.sum_posted_idr || 0));

            if (!rows.length) {
                $('#tbodyJurnal').html('<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada jurnal pada rentang tanggal ini.</td></tr>');
                return;
            }

            var html = '';
            rows.forEach(function(r) {
                var isReversed = (Number(r.reversed_by_id || 0) > 0) || (r.status === 'VOID');
                var isReversal = (r.sumber_modul === 'REVERSAL' && Number(r.reversal_of_id || 0) > 0);
                var statusLabel = isReversed ? 'REVERSED' : (isReversal ? 'REVERSAL' : r.status);
                var badge = isReversed ? 'acc-badge-locked' : (r.status === 'POSTED' ? (isReversal ? 'acc-badge-system' : 'acc-badge-open') : 'acc-badge-closed');
                var tgl = r.tgl_jurnal ? r.tgl_jurnal.split('-').reverse().join('/') : '-';
                var btns = '<div class="btn-group btn-group-sm">' +
                    '<button type="button" class="btn btn-outline-info btn-view-jrn" data-id="' + r.id + '" title="Rincian Jurnal"><i class="fas fa-eye"></i></button>' +
                    '<a href="' + baseUrl + 'acc_jurnal/print_voucher/' + r.id + '" target="_blank" class="btn btn-outline-secondary" title="Print Voucher"><i class="fas fa-print"></i></a>';
                if (r.status === 'DRAFT') {
                    btns += '<button type="button" class="btn btn-outline-primary btn-edit-jrn" data-id="' + r.id + '" title="Edit Draft"><i class="fas fa-edit"></i></button>' +
                        '<button type="button" class="btn btn-outline-success btn-post-draft" data-id="' + r.id + '" title="Posting"><i class="fas fa-check"></i></button>' +
                        '<button type="button" class="btn btn-outline-danger btn-del-draft" data-id="' + r.id + '" title="Hapus Draft"><i class="fas fa-trash"></i></button>';
                } else if (r.status === 'POSTED' && !isReversed && !isReversal) {
                    if (Number(r.is_auto || 0) === 0 || r.sumber_modul === 'MANUAL' || r.sumber_modul === 'JURNAL_UMUM') {
                        btns += '<button type="button" class="btn btn-outline-primary btn-edit-jrn" data-id="' + r.id + '" title="Edit / Revisi Jurnal"><i class="fas fa-edit"></i></button>';
                    }
                    btns += '<button type="button" class="btn btn-outline-danger btn-void-jrn" data-id="' + r.id + '" data-no="' + esc(r.no_jurnal) + '" title="Void / Jurnal Balik"><i class="fas fa-ban"></i></button>';
                }
                btns += '</div>';

                html += '<tr class="' + (isReversed ? 'acc-row-inactive' : '') + '">' +
                    '<td>' + tgl + '</td>' +
                    '<td><a href="javascript:void(0)" class="acc-code btn-view-jrn" data-id="' + r.id + '">' + esc(r.no_jurnal) + '</a></td>' +
                    '<td><span class="acc-badge acc-badge-system">' + esc(r.sumber_modul) + '</span></td>' +
                    '<td><div>' + esc(r.deskripsi || '-') + '</div>' + (r.sumber_no ? '<small class="text-muted">Ref: ' + esc(r.sumber_no) + '</small>' : '') + '</td>' +
                    '<td class="text-center">' + (r.line_count || 0) + '</td>' +
                    '<td class="acc-num font-weight-bold">Rp ' + fmtNum(r.total_debit_idr) + '</td>' +
                    '<td class="text-center"><span class="acc-badge ' + badge + '">' + esc(statusLabel) + '</span></td>' +
                    '<td class="text-center">' + btns + '</td>' +
                    '</tr>';
            });
            $('#tbodyJurnal').html(html);
        });
    }

    function openRincianModal(id) {
        activeModalJurnalId = id;
        $('#rjNo').text('...');
        $('#rjBody').html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin"></i> Memuat rincian jurnal...</div>');
        $('#rjBtnEdit, #rjBtnVoid').hide();
        $('#rjBtnPrint').attr('href', baseUrl + 'acc_jurnal/print_voucher/' + id);
        $('#modalRincianJurnal').modal('show');

        $.getJSON(baseUrl + 'acc_jurnal/ajax_get/' + id, function(res) {
            if (res.status !== 'success') {
                $('#rjBody').html('<div class="alert alert-danger">' + esc(res.msg) + '</div>');
                return;
            }
            var j = res.data;
            $('#rjNo').text(j.no_jurnal);
            var isReversed = (Number(j.reversed_by_id || 0) > 0) || (j.status === 'VOID');
            var isReversal = (j.sumber_modul === 'REVERSAL' && Number(j.reversal_of_id || 0) > 0);
            if (j.status === 'POSTED' && !isReversed && !isReversal) {
                $('#rjBtnVoid').show().data('no', j.no_jurnal);
                if (Number(j.is_auto || 0) === 0 || j.sumber_modul === 'MANUAL' || j.sumber_modul === 'JURNAL_UMUM') {
                    $('#rjBtnEdit').show().off('click').on('click', function() {
                        $('#modalRincianJurnal').modal('hide');
                        showForm(j);
                    });
                }
            }
            var badge = isReversed ? 'acc-badge-locked' : (j.status === 'POSTED' ? 'acc-badge-open' : 'acc-badge-closed');
            var statusLbl = isReversed ? 'REVERSED' : (isReversal ? 'REVERSAL' : j.status);
            var html = '<div class="row mb-3" style="font-size:12.5px;">' +
                '<div class="col-md-6"><strong>Tanggal:</strong> ' + esc(j.tgl_jurnal) + '<br><strong>Sumber:</strong> ' + esc(j.sumber_modul) + (j.sumber_no ? ' (' + esc(j.sumber_no) + ')' : '') + '<br><strong>Dibuat Oleh:</strong> ' + esc(j.created_by_name || '-') + '</div>' +
                '<div class="col-md-6"><strong>Status:</strong> <span class="acc-badge ' + badge + '">' + esc(statusLbl) + '</span><br><strong>Mata Uang / Kurs:</strong> ' + esc(j.currency_code) + ' (Rp ' + fmtNum(j.kurs) + ')' +
                (j.reversed_by_no ? '<br><strong class="text-danger">Dibalik oleh:</strong> ' + esc(j.reversed_by_no) : '') +
                (j.reversal_of_no ? '<br><strong class="text-info">Jurnal Balik dari:</strong> ' + esc(j.reversal_of_no) : '') +
                '</div></div>';

            if (j.deskripsi) {
                html += '<div class="alert alert-light border py-2 mb-3" style="font-size:12.5px;"><strong>Keterangan:</strong> ' + esc(j.deskripsi) + '</div>';
            }

            html += '<table class="acc-table border"><thead><tr><th>Kode</th><th>Nama Akun</th><th>Keterangan</th><th class="text-right">Debit (IDR)</th><th class="text-right">Kredit (IDR)</th></tr></thead><tbody>';
            (j.lines || []).forEach(function(l) {
                html += '<tr>' +
                    '<td class="acc-code">' + esc(l.kode_akun) + '</td>' +
                    '<td>' + esc(l.nama_akun) + '</td>' +
                    '<td>' + esc(l.keterangan || '-') + '</td>' +
                    '<td class="acc-num">' + (parseFloat(l.debit_idr) > 0 ? 'Rp ' + fmtNum(l.debit_idr) : '-') + '</td>' +
                    '<td class="acc-num">' + (parseFloat(l.kredit_idr) > 0 ? 'Rp ' + fmtNum(l.kredit_idr) : '-') + '</td>' +
                    '</tr>';
            });
            html += '</tbody><tfoot><tr class="bg-light font-weight-bold"><td colspan="3" class="text-right">TOTAL</td><td class="acc-num">Rp ' + fmtNum(j.total_debit_idr) + '</td><td class="acc-num">Rp ' + fmtNum(j.total_kredit_idr) + '</td></tr></tfoot></table>';
            $('#rjBody').html(html);
        });
    }

    function submitJurnal(saveMode, resetAfter) {
        $('#jrn_save_mode').val(saveMode);
        $.post(baseUrl + 'acc_jurnal/ajax_save', $('#formJurnal').serialize(), function(res) {
            if (res.status === 'success') {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.msg, timer: 1400, showConfirmButton: false });
                if (resetAfter) {
                    showForm(null);
                } else {
                    showList();
                }
            } else {
                Swal.fire('Validasi Gagal', res.msg, 'error');
            }
        }, 'json');
    }

    function triggerVoid(id, noJurnal) {
        Swal.fire({
            title: 'Void Jurnal ' + noJurnal + '?',
            html: 'Sistem tidak menghapus jurnal, melainkan membuat <strong>Jurnal Balik (Reversal)</strong> otomatis.',
            input: 'text',
            inputPlaceholder: 'Alasan pembatalan / void (wajib)',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#c62828',
            confirmButtonText: 'Ya, Void & Buat Jurnal Balik',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_jurnal/ajax_void/' + id, { reason: r.value || 'Void oleh user' }, function(res) {
                    if (res.status === 'success') {
                        $('#modalRincianJurnal').modal('hide');
                        Swal.fire('Berhasil', res.msg, 'success');
                        loadJurnalList();
                    } else {
                        Swal.fire('Gagal Void', res.msg, 'error');
                    }
                }, 'json');
            }
        });
    }

    $('#btnToggleJurnalMode').on('click', function() {
        if ($('#panelJurnalForm').is(':visible')) showList();
        else showForm(null);
    });
    $('#btnBackToList').on('click', showList);
    $('#btnAddJrnRow').on('click', function() { addLineRow(); });
    $('#btnFilterJurnal').on('click', loadJurnalList);
    $('#fltStatus, #fltSumber, #fltDari, #fltSampai').on('change', loadJurnalList);

    $('#jrn_currency, #jrn_tgl').on('change', function() {
        var code = $('#jrn_currency').val();
        if (code === 'IDR') {
            $('#jrn_kurs').val('1');
            recalcTotals();
            return;
        }
        $.getJSON(baseUrl + 'acc_jurnal/ajax_get_kurs', { currency_code: code, tgl: $('#jrn_tgl').val() }, function(res) {
            if (res.status === 'success') {
                $('#jrn_kurs').val(res.data.kurs);
                recalcTotals();
            }
        });
    });

    $(document).on('input', '.jrn-debit', function() {
        if (parseFloat($(this).val() || 0) > 0) $(this).closest('tr').find('.jrn-kredit').val('');
        recalcTotals();
    });
    $(document).on('input', '.jrn-kredit', function() {
        if (parseFloat($(this).val() || 0) > 0) $(this).closest('tr').find('.jrn-debit').val('');
        recalcTotals();
    });
    $(document).on('input', '#jrn_kurs', recalcTotals);

    $(document).on('click', '.btn-rem-row', function() {
        if ($('#tbodyJrnLines tr').length <= 2) {
            Swal.fire('Info', 'Jurnal minimal memiliki 2 baris.', 'info');
            return;
        }
        $(this).closest('tr').remove();
        renumberRows();
        recalcTotals();
    });

    $('#btnSaveDraft').on('click', function() { submitJurnal('DRAFT', false); });
    $('#btnSavePost').on('click', function() { submitJurnal('POSTED', false); });
    $('#btnSaveNew').on('click', function() { submitJurnal('POSTED', true); });

    $(document).on('click', '.btn-view-jrn', function() { openRincianModal($(this).data('id')); });
    $(document).on('click', '.btn-edit-jrn', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_jurnal/ajax_get/' + id, function(res) {
            if (res.status === 'success') showForm(res.data);
        });
    });
    $(document).on('click', '.btn-post-draft', function() {
        var id = $(this).data('id');
        $.post(baseUrl + 'acc_jurnal/ajax_post_draft/' + id, {}, function(res) {
            if (res.status === 'success') {
                Swal.fire({ icon: 'success', title: 'Diposting', text: res.msg, timer: 1300, showConfirmButton: false });
                loadJurnalList();
            } else {
                Swal.fire('Gagal', res.msg, 'error');
            }
        }, 'json');
    });
    $(document).on('click', '.btn-del-draft', function() {
        var id = $(this).data('id');
        Swal.fire({ title: 'Hapus Draft?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Hapus' }).then(function(r) {
            if (r.isConfirmed || r.value) {
                $.post(baseUrl + 'acc_jurnal/ajax_delete_draft/' + id, {}, function(res) {
                    if (res.status === 'success') loadJurnalList();
                }, 'json');
            }
        });
    });
    $(document).on('click', '.btn-void-jrn', function() {
        triggerVoid($(this).data('id'), $(this).data('no'));
    });
    $('#rjBtnVoid').on('click', function() {
        triggerVoid(activeModalJurnalId, $(this).data('no'));
    });

    var urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('view_id')) {
        loadJurnalList();
        openRincianModal(parseInt(urlParams.get('view_id'), 10));
    } else if (urlParams.get('list') === '1') {
        showList();
    } else {
        showForm(null);
    }

    var lastJrnRefresh = Date.now();
    function maybeAutoRefreshJurnal(force) {
        if (!$('#panelJurnalList').is(':visible')) return;
        if ($('#modalRincianJurnal').hasClass('show')) return;
        var now = Date.now();
        if (force ? (now - lastJrnRefresh >= 800) : (now - lastJrnRefresh >= 3000)) {
            lastJrnRefresh = now;
            loadJurnalList();
        }
    }
    document.addEventListener('visibilitychange', function() { if (!document.hidden) maybeAutoRefreshJurnal(false); });
    window.addEventListener('focus', function() { maybeAutoRefreshJurnal(false); });
    window.addEventListener('message', function(ev) {
        if (ev.origin === window.location.origin && ev.data && ev.data.type === 'acc:tab-activated') {
            maybeAutoRefreshJurnal(true);
        }
    });
});
</script>
