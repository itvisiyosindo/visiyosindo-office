<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-sitemap"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <!-- Accurate-Style Top Action Bar -->
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-sitemap"></i></div>
            <div>
                <h3 class="acc-topbar-title">Daftar Akun Perkiraan (Chart of Accounts)</h3>
                <div class="acc-topbar-sub">Buku Besar &raquo; Akun Perkiraan &bull; Struktur Hierarkis Standar Accurate Online</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_coa/download_template') ?>" class="btn-acc-outline">
                <i class="fas fa-file-download text-primary"></i> Template Excel
            </a>
            <button type="button" class="btn-acc-outline" id="btnOpenImportCoa">
                <i class="fas fa-file-import text-success"></i> Import COA Accurate
            </button>
            <a href="<?= base_url('acc_coa/export_excel') ?>" class="btn-acc-success">
                <i class="fas fa-file-excel"></i> Export Excel
            </a>
            <button type="button" class="btn-acc-primary" id="btnAddCoa">
                <i class="fas fa-plus"></i> Tambah Akun Baru
            </button>
        </div>
    </div>

    <!-- KPI Strip -->
    <div class="acc-kpi-strip">
        <div class="acc-kpi-mini">
            <div>
                <div class="acc-kpi-mini-label">Total Akun</div>
                <div class="acc-kpi-mini-val" id="statTotal"><?= (int) ($stats->total ?? 0) ?></div>
            </div>
            <div class="acc-kpi-mini-icon" style="background:#eff6ff;color:#2563eb;"><i class="fas fa-layer-group"></i></div>
        </div>
        <div class="acc-kpi-mini">
            <div>
                <div class="acc-kpi-mini-label">Akun Posting Aktif</div>
                <div class="acc-kpi-mini-val" id="statPosting"><?= (int) ($stats->posting_cnt ?? 0) ?></div>
            </div>
            <div class="acc-kpi-mini-icon" style="background:#ecfdf5;color:#059669;"><i class="fas fa-check-circle"></i></div>
        </div>
        <div class="acc-kpi-mini">
            <div>
                <div class="acc-kpi-mini-label">Akun Neraca</div>
                <div class="acc-kpi-mini-val" id="statNeraca"><?= (int) ($stats->neraca_cnt ?? 0) ?></div>
            </div>
            <div class="acc-kpi-mini-icon" style="background:#fffbeb;color:#d97706;"><i class="fas fa-balance-scale"></i></div>
        </div>
        <div class="acc-kpi-mini">
            <div>
                <div class="acc-kpi-mini-label">Akun Laba Rugi</div>
                <div class="acc-kpi-mini-val" id="statLR"><?= (int) ($stats->lr_cnt ?? 0) ?></div>
            </div>
            <div class="acc-kpi-mini-icon" style="background:#fef2f2;color:#c62828;"><i class="fas fa-chart-line"></i></div>
        </div>
    </div>

    <!-- Filter & Table Card -->
    <div class="acc-card">
        <div class="acc-filter-bar">
            <div style="flex: 1 1 240px; max-width: 340px;">
                <input type="text" id="filterKeyword" class="form-control" placeholder="Cari kode atau nama akun...">
            </div>
            <div style="width: 210px;">
                <select id="filterTipe" class="form-control">
                    <option value="">-- Semua Tipe Akun --</option>
                    <?php foreach ($coa_types as $tk => $tm): ?>
                        <option value="<?= htmlspecialchars($tk) ?>"><?= htmlspecialchars($tm['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="width: 160px;">
                <select id="filterKategori" class="form-control">
                    <option value="">-- Semua Laporan --</option>
                    <option value="NERACA">Neraca</option>
                    <option value="LABA_RUGI">Laba Rugi</option>
                </select>
            </div>
            <div style="width: 140px;">
                <select id="filterStatus" class="form-control">
                    <option value="1">Aktif</option>
                    <option value="">Semua Status</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
            <button type="button" class="btn-acc-outline" id="btnResetFilterCoa">
                <i class="fas fa-undo"></i> Reset
            </button>
            <button type="button" class="btn btn-sm btn-danger ml-auto" id="btnBulkDelCoa" style="display:none; font-weight:600;">
                <i class="fas fa-trash-alt mr-1"></i> Hapus Terpilih (<span id="cntSelCoa">0</span>)
            </button>
        </div>

        <div class="acc-table-wrap">
            <table class="acc-table" id="tblCoa">
                <thead>
                    <tr>
                        <th style="width: 36px;" class="text-center"><input type="checkbox" id="chkAllCoa" title="Pilih semua akun non-sistem"></th>
                        <th style="width: 130px;">Kode Akun</th>
                        <th>Nama Akun Perkiraan</th>
                        <th style="width: 185px;">Tipe Akun</th>
                        <th style="width: 105px;">Laporan</th>
                        <th style="width: 85px;" class="text-center">Saldo Normal</th>
                        <th style="width: 150px;" class="text-right">Saldo (IDR)</th>
                        <th style="width: 75px;" class="text-center">Mata Uang</th>
                        <th style="width: 105px;" class="text-center">Status</th>
                        <th style="width: 130px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyCoa">
                    <tr>
                        <td colspan="10" class="text-center py-4 text-muted">Memuat daftar akun...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah / Edit COA -->
<div class="modal fade" id="modalCoa" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header acc-modal-header">
                <h5 class="modal-title" id="modalCoaTitle"><i class="fas fa-plus-circle mr-2"></i>Tambah Akun Perkiraan</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <form id="formCoa">
                <input type="hidden" name="id" id="coa_id" value="0">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="acc-form-label">Kode Akun <small class="text-muted">(otomatis jika kosong)</small></label>
                            <input type="text" class="form-control" name="kode_akun" id="coa_kode_akun" placeholder="Otomatis berurut saat pilih induk">
                        </div>
                        <div class="col-md-8 mb-3">
                            <label class="acc-form-label">Nama Akun Perkiraan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama_akun" id="coa_nama_akun" placeholder="Contoh: Bank BNI Operasional" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="acc-form-label">Tipe Akun (Accurate) <span class="text-danger">*</span></label>
                            <select class="form-control" name="tipe_akun" id="coa_tipe_akun" required>
                                <?php foreach ($coa_types as $tk => $tm): ?>
                                    <option value="<?= htmlspecialchars($tk) ?>" data-laporan="<?= $tm['kategori_laporan'] ?>" data-normal="<?= $tm['saldo_normal'] ?>">
                                        <?= htmlspecialchars($tm['label']) ?> (<?= $tm['kategori_laporan'] ?> - <?= $tm['saldo_normal'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="acc-form-label">Sub Akun Dari (Parent / Induk)</label>
                            <select class="form-control" name="parent_id" id="coa_parent_id">
                                <option value="0">-- Tidak Ada (Root / Level 1) --</option>
                                <?php foreach ($parent_options as $po): ?>
                                    <option value="<?= (int) $po->id ?>"><?= htmlspecialchars($po->kode_akun . ' - ' . $po->nama_akun) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="acc-form-label">Mata Uang Akun</label>
                            <select class="form-control" name="currency_code" id="coa_currency_code">
                                <?php foreach ($currencies as $cu): ?>
                                    <option value="<?= htmlspecialchars($cu->kode) ?>"><?= htmlspecialchars($cu->kode . ' - ' . $cu->nama) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="acc-form-label">Kode Mapping Accurate</label>
                            <input type="text" class="form-control" name="kode_accurate" id="coa_kode_accurate" placeholder="Opsional (samakan jika sama)">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="acc-form-label">Sifat Akun</label>
                            <div class="pt-1">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="coa_is_header" name="is_header" value="1">
                                    <label class="custom-control-label font-weight-semibold" for="coa_is_header">Akun Induk / Header (Tidak diposting)</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="acc-form-label">Klasifikasi Pajak / Fiskal (Cost)</label>
                            <select class="form-control" name="klasifikasi_pajak" id="coa_klasifikasi_pajak">
                                <option value="DIAKUI_PPN">Diakui PPN (Cost Ber-PPN / PKP)</option>
                                <option value="DIAKUI_PAJAK" selected>Diakui Pajak (Deductible Non-PPN)</option>
                                <option value="TIDAK_DIAKUI_PAJAK">Tidak Diakui Pajak (Koreksi Fiskal)</option>
                            </select>
                        </div>
                        <div class="col-md-8 mb-2">
                            <label class="acc-form-label">Catatan</label>
                            <textarea class="form-control" name="catatan" id="coa_catatan" rows="2" placeholder="Keterangan penggunaan akun..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn-acc-outline" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-acc-primary" id="btnSaveCoa"><i class="fas fa-save"></i> Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Import COA Accurate -->
<div class="modal fade" id="modalImportCoa" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header acc-modal-header">
                <h5 class="modal-title"><i class="fas fa-file-import mr-2"></i>Import Daftar Akun (COA) dari Accurate</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <form id="formImportCoa" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="alert alert-info mb-3" style="font-size: 12.5px;">
                        <strong>Panduan Import dari Accurate Desktop / Accurate Online:</strong>
                        <ul class="mb-0 pl-3 mt-1">
                            <li>Export <strong>Daftar Akun</strong> dari Accurate ke Excel (<code>.xlsx</code> / <code>.xls</code>) atau CSV (<code>.csv</code>), atau gunakan <a href="<?= base_url('acc_coa/download_template') ?>" class="font-weight-bold">Template Excel VYM</a>.</li>
                            <li>Kolom yang dikenali otomatis: <code>No. Akun</code> <em>(boleh dikosongkan — sistem otomatis membuat nomor berurut)</em>, <code>Nama Akun</code>, <code>Tipe Akun</code> (Bahasa Indonesia/Inggris Accurate), <code>Sub Akun Dari</code> (bisa isi kode seperti <code>1-1100</code> atau nama induk seperti <code>Kas &amp; Bank</code>), <code>Header (Ya/Tidak)</code>, <code>Mata Uang</code>.</li>
                            <li>Jika Kode Akun sudah ada, sistem akan <strong>memperbarui</strong> nama/tipe/induk akun secara aman tanpa menghapus relasi jurnal.</li>
                        </ul>
                    </div>
                    <div class="form-group mb-2">
                        <label class="acc-form-label">Pilih File Excel / CSV <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="file_coa" id="file_coa" accept=".xlsx,.xls,.csv" required>
                    </div>
                    <div id="importCoaResult" class="mt-3" style="display:none;"></div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn-acc-outline" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn-acc-primary" id="btnRunImportCoa"><i class="fas fa-upload"></i> Proses Import COA</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var searchTimer = null;

    function esc(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function loadCoaList() {
        var params = {
            keyword: $('#filterKeyword').val(),
            tipe_akun: $('#filterTipe').val(),
            kategori_laporan: $('#filterKategori').val(),
            is_active: $('#filterStatus').val()
        };
        $('#chkAllCoa').prop('checked', false);
        updateBulkDelBtn();
        $('#tbodyCoa').html('<tr><td colspan="10" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat daftar akun...</td></tr>');
        $.getJSON(baseUrl + 'acc_coa/ajax_list', params, function(res) {
            if (res.status !== 'success') {
                $('#tbodyCoa').html('<tr><td colspan="10" class="text-center py-4 text-danger">' + esc(res.msg) + '</td></tr>');
                return;
            }
            var data = res.data || {};
            var rows = data.rows || [];
            var stats = data.stats || {};

            $('#statTotal').text(stats.total || 0);
            $('#statPosting').text(stats.posting_cnt || 0);
            $('#statNeraca').text(stats.neraca_cnt || 0);
            $('#statLR').text(stats.lr_cnt || 0);

            if (!rows.length) {
                $('#tbodyCoa').html('<tr><td colspan="10" class="text-center py-4 text-muted">Tidak ada akun yang cocok dengan filter.</td></tr>');
                return;
            }

            var html = '';
            rows.forEach(function(r) {
                var isHdr = parseInt(r.is_header, 10) === 1;
                var isAct = parseInt(r.is_active, 10) === 1;
                var isSys = parseInt(r.is_system, 10) === 1;
                var lvl = Math.min(4, Math.max(1, parseInt(r.level_akun || 1, 10)));
                var trClass = (isHdr ? 'acc-row-header ' : '') + (!isAct ? 'acc-row-inactive' : '');

                var namaHtml = '<div class="acc-indent-' + lvl + '">';
                if (isHdr) {
                    namaHtml += '<i class="fas fa-folder-open text-warning mr-1"></i> ';
                } else {
                    namaHtml += '<i class="fas fa-file-alt text-muted mr-1" style="font-size:11px;"></i> ';
                }
                namaHtml += esc(r.nama_akun);
                if (isSys) {
                    namaHtml += ' <span class="acc-badge acc-badge-system ml-1" title="Akun bawaan sistem">Sistem</span>';
                }
                namaHtml += '</div>';

                var normalBadge = r.saldo_normal === 'D'
                    ? '<span class="acc-badge acc-badge-debit">Debit</span>'
                    : '<span class="acc-badge acc-badge-kredit">Kredit</span>';

                var statusBadge = isAct
                    ? '<span class="acc-badge acc-badge-active">Aktif</span>'
                    : '<span class="acc-badge acc-badge-inactive">Nonaktif</span>';

                var btns = '<div class="btn-group btn-group-sm">' +
                    '<button type="button" class="btn btn-outline-primary btn-edit-coa" data-id="' + r.id + '" title="Edit Akun"><i class="fas fa-edit"></i></button>' +
                    '<button type="button" class="btn btn-outline-secondary btn-toggle-coa" data-id="' + r.id + '" title="' + (isAct ? 'Nonaktifkan' : 'Aktifkan') + '"><i class="fas fa-power-off"></i></button>';
                if (!isSys) {
                    btns += '<button type="button" class="btn btn-outline-danger btn-del-coa" data-id="' + r.id + '" data-nama="' + esc(r.kode_akun + ' - ' + r.nama_akun) + '" title="Hapus Akun"><i class="fas fa-trash"></i></button>';
                }
                btns += '</div>';

                var saldoVal = Number(r.saldo_idr || 0);
                var saldoStr = Math.round(saldoVal).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
                var saldoCls = saldoVal < -0.005 ? 'text-danger' : (saldoVal > 0.005 ? 'text-primary' : 'text-muted');

                var chkCell = isSys
                    ? '<td class="text-center"><input type="checkbox" disabled title="Akun bawaan sistem tidak dapat dihapus"></td>'
                    : '<td class="text-center"><input type="checkbox" class="chk-coa-row" value="' + r.id + '"></td>';

                html += '<tr class="' + trClass + '">' +
                    chkCell +
                    '<td class="acc-code">' + esc(r.kode_akun) + '</td>' +
                    '<td>' + namaHtml + '</td>' +
                    '<td>' + esc(r.tipe_label || r.tipe_akun) + '</td>' +
                    '<td>' + (r.kategori_laporan === 'NERACA' ? 'Neraca' : 'Laba Rugi') + '</td>' +
                    '<td class="text-center">' + normalBadge + '</td>' +
                    '<td class="acc-num font-weight-semibold ' + saldoCls + '">' + saldoStr + '</td>' +
                    '<td class="text-center font-weight-semibold">' + esc(r.currency_code) + '</td>' +
                    '<td class="text-center">' + statusBadge + '</td>' +
                    '<td class="text-center">' + btns + '</td>' +
                    '</tr>';
            });
            $('#tbodyCoa').html(html);
            updateBulkDelBtn();
        });
    }

    function updateBulkDelBtn() {
        var cnt = $('.chk-coa-row:checked').length;
        $('#cntSelCoa').text(cnt);
        $('#btnBulkDelCoa').toggle(cnt > 0);
    }
    $('#chkAllCoa').on('change', function() {
        $('.chk-coa-row').prop('checked', $(this).is(':checked'));
        updateBulkDelBtn();
    });
    $(document).on('change', '.chk-coa-row', function() {
        var total = $('.chk-coa-row').length;
        var checked = $('.chk-coa-row:checked').length;
        $('#chkAllCoa').prop('checked', total > 0 && checked === total);
        updateBulkDelBtn();
    });
    $('#btnBulkDelCoa').on('click', function() {
        var ids = [];
        $('.chk-coa-row:checked').each(function() { ids.push($(this).val()); });
        if (!ids.length) return;
        Swal.fire({
            title: 'Hapus ' + ids.length + ' Akun Terpilih?',
            text: 'Akun non-sistem yang belum dipakai di jurnal akan dihapus permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#c62828',
            confirmButtonText: 'Ya, Hapus (' + ids.length + ')',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (r.isConfirmed || r.value) {
                $.post(baseUrl + 'acc_coa/ajax_bulk_delete', { ids: ids }, function(res) {
                    if (res.status === 'success') {
                        if (res.data && res.data.parent_options) {
                            refreshParentOptions(res.data.parent_options);
                        }
                        Swal.fire({ icon: 'success', title: 'Selesai', text: res.msg, timer: 2000, showConfirmButton: false });
                        loadCoaList();
                    } else {
                        Swal.fire('Tidak Bisa Dihapus', res.msg, 'error');
                    }
                }, 'json');
            }
        });
    });

    function refreshParentOptions(options) {
        if (!Array.isArray(options)) return;
        var sel = $('#coa_parent_id');
        var cur = sel.val();
        var html = '<option value="0">-- Tidak Ada (Root / Level 1) --</option>';
        options.forEach(function(po) {
            html += '<option value="' + po.id + '">' + esc(po.kode_akun + ' - ' + po.nama_akun) + '</option>';
        });
        sel.html(html).val(cur || '0');
    }

    $('#filterKeyword').on('keyup', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(loadCoaList, 250);
    });
    $('#filterTipe, #filterKategori, #filterStatus').on('change', loadCoaList);
    $('#btnResetFilterCoa').on('click', function() {
        $('#filterKeyword').val('');
        $('#filterTipe').val('');
        $('#filterKategori').val('');
        $('#filterStatus').val('1');
        loadCoaList();
    });

    var coaCodeManual = false;
    function suggestNextCoaCode() {
        if (parseInt($('#coa_id').val() || '0', 10) > 0 || coaCodeManual) return;
        $.getJSON(baseUrl + 'acc_coa/ajax_next_kode', {
            parent_id: $('#coa_parent_id').val() || 0,
            tipe_akun: $('#coa_tipe_akun').val() || '',
            is_header: $('#coa_is_header').is(':checked') ? '1' : '0'
        }, function(res) {
            if (res && res.status === 'success' && res.data && res.data.kode_akun) {
                if (!coaCodeManual) $('#coa_kode_akun').val(res.data.kode_akun);
                if (parseInt($('#coa_parent_id').val() || '0', 10) > 0 && res.data.tipe_akun) {
                    $('#coa_tipe_akun').val(res.data.tipe_akun);
                }
            }
        });
    }
    $('#coa_kode_akun').on('input', function() { coaCodeManual = ($(this).val().trim() !== ''); });
    $('#coa_parent_id, #coa_tipe_akun, #coa_is_header').on('change', function() {
        if (parseInt($('#coa_id').val() || '0', 10) === 0) {
            coaCodeManual = false;
            suggestNextCoaCode();
        }
    });

    $('#btnAddCoa').on('click', function() {
        $('#formCoa')[0].reset();
        coaCodeManual = false;
        $('#coa_id').val('0');
        $('#coa_parent_id').val('0');
        $('#coa_currency_code').val('IDR');
        $('#coa_klasifikasi_pajak').val('DIAKUI_PAJAK');
        $('#coa_is_header').prop('checked', false);
        $('#modalCoaTitle').html('<i class="fas fa-plus-circle mr-2"></i>Tambah Akun Perkiraan');
        $('#modalCoa').modal('show');
        suggestNextCoaCode();
    });

    $(document).on('click', '.btn-edit-coa', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_coa/ajax_get/' + id, function(res) {
            if (res.status !== 'success') {
                Swal.fire('Gagal', res.msg, 'error');
                return;
            }
            var d = res.data;
            $('#coa_id').val(d.id);
            $('#coa_kode_akun').val(d.kode_akun);
            $('#coa_nama_akun').val(d.nama_akun);
            $('#coa_tipe_akun').val(d.tipe_akun);
            $('#coa_parent_id').val(d.parent_id || '0');
            $('#coa_currency_code').val(d.currency_code || 'IDR');
            $('#coa_klasifikasi_pajak').val(d.klasifikasi_pajak || 'DIAKUI_PAJAK');
            $('#coa_kode_accurate').val(d.kode_accurate || '');
            $('#coa_catatan').val(d.catatan || '');
            $('#coa_is_header').prop('checked', parseInt(d.is_header, 10) === 1);
            $('#modalCoaTitle').html('<i class="fas fa-edit mr-2"></i>Edit Akun Perkiraan: ' + esc(d.kode_akun));
            $('#modalCoa').modal('show');
        });
    });

    $('#formCoa').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSaveCoa');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');
        $.post(baseUrl + 'acc_coa/ajax_save', $(this).serialize(), function(res) {
            btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Akun');
            if (res.status === 'success') {
                $('#modalCoa').modal('hide');
                if (res.data && res.data.parent_options) {
                    refreshParentOptions(res.data.parent_options);
                }
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.msg, timer: 1500, showConfirmButton: false });
                loadCoaList();
            } else {
                Swal.fire('Gagal', res.msg, 'error');
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Akun');
            Swal.fire('Error', 'Terjadi kesalahan koneksi server.', 'error');
        });
    });

    $(document).on('click', '.btn-toggle-coa', function() {
        var id = $(this).data('id');
        $.post(baseUrl + 'acc_coa/ajax_toggle/' + id, {}, function(res) {
            if (res.status === 'success') {
                loadCoaList();
            } else {
                Swal.fire('Gagal', res.msg, 'error');
            }
        }, 'json');
    });

    $(document).on('click', '.btn-del-coa', function() {
        var id = $(this).data('id');
        var nama = $(this).data('nama');
        Swal.fire({
            title: 'Hapus Akun?',
            text: 'Akun "' + nama + '" akan dihapus permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#c62828',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (r.isConfirmed || r.value) {
                $.post(baseUrl + 'acc_coa/ajax_delete/' + id, {}, function(res) {
                    if (res.status === 'success') {
                        Swal.fire({ icon: 'success', title: 'Dihapus', text: res.msg, timer: 1400, showConfirmButton: false });
                        loadCoaList();
                    } else {
                        Swal.fire('Tidak Bisa Dihapus', res.msg, 'error');
                    }
                }, 'json');
            }
        });
    });

    $('#btnOpenImportCoa').on('click', function() {
        $('#formImportCoa')[0].reset();
        $('#importCoaResult').hide().html('');
        $('#modalImportCoa').modal('show');
    });

    $('#formImportCoa').on('submit', function(e) {
        e.preventDefault();
        var fd = new FormData(this);
        var btn = $('#btnRunImportCoa');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Mengimport...');
        $.ajax({
            url: baseUrl + 'acc_coa/ajax_import_excel',
            type: 'POST',
            data: fd,
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-upload"></i> Proses Import COA');
                if (res.status === 'success') {
                    var d = res.data || {};
                    var errHtml = '';
                    if (d.errors && d.errors.length) {
                        errHtml = '<ul class="mb-0 mt-2 text-danger">' + d.errors.slice(0, 10).map(function(x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>';
                    }
                    $('#importCoaResult').html(
                        '<div class="alert alert-success mb-0" style="font-size:12.5px;">' +
                        '<strong>Import Selesai:</strong> ' + (d.inserted || 0) + ' akun baru, ' + (d.updated || 0) + ' diperbarui, ' + (d.skipped || 0) + ' dilewati.' +
                        errHtml + '</div>'
                    ).show();
                    loadCoaList();
                } else {
                    $('#importCoaResult').html('<div class="alert alert-danger mb-0">' + esc(res.msg) + '</div>').show();
                }
            },
            error: function() {
                btn.prop('disabled', false).html('<i class="fas fa-upload"></i> Proses Import COA');
                $('#importCoaResult').html('<div class="alert alert-danger mb-0">Gagal menghubungi server saat import.</div>').show();
            }
        });
    });

    loadCoaList();
    var lastCoaRefresh = Date.now();
    function maybeAutoRefreshCoa(force) {
        var now = Date.now();
        if (force ? (now - lastCoaRefresh >= 800) : (now - lastCoaRefresh >= 5000)) {
            lastCoaRefresh = now;
            loadCoaList();
        }
    }
    document.addEventListener('visibilitychange', function() { if (!document.hidden) maybeAutoRefreshCoa(false); });
    window.addEventListener('focus', function() { maybeAutoRefreshCoa(false); });
    window.addEventListener('message', function(ev) {
        if (ev.origin === window.location.origin && ev.data && ev.data.type === 'acc:tab-activated') {
            maybeAutoRefreshCoa(true);
        }
    });
});
</script>
