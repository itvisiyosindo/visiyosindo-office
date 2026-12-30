<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-receipt"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-receipt"></i></div>
            <div>
                <h3 class="acc-topbar-title">Kwitansi Manual (DP / Cicilan / Pelunasan)</h3>
                <div class="acc-topbar-sub">Penjualan &raquo; Kwitansi Manual &bull; Non-Jurnal (tidak mengubah saldo Kas/Bank &amp; GL; pencatatan uang masuk tetap via Uang Muka DP / Penerimaan Piutang)</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_uang_muka?tipe=PENJUALAN') ?>" class="btn-acc-outline"><i class="fas fa-coins"></i> Uang Muka (DP)</a>
            <a href="<?= base_url('acc_piutang') ?>" class="btn-acc-outline"><i class="fas fa-hand-holding-usd"></i> Penerimaan Piutang</a>
            <button type="button" class="btn-acc-primary" id="btnAddKwt"><i class="fas fa-plus"></i> Buat Kwitansi Baru</button>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-filter-bar">
            <input type="date" id="fltKwtDari" class="form-control" style="width:140px;" value="<?= htmlspecialchars($default_dari) ?>">
            <input type="date" id="fltKwtSampai" class="form-control" style="width:140px;" value="<?= htmlspecialchars($default_sampai) ?>">
            <select id="fltKwtKat" class="form-control" style="width:140px;">
                <option value="">Semua Jenis</option>
                <option value="DP">DP / Uang Muka</option>
                <option value="CICILAN">Cicilan / Termin</option>
                <option value="PELUNASAN">Pelunasan</option>
                <option value="LAINNYA">Lainnya</option>
            </select>
            <select id="fltKwtStatus" class="form-control" style="width:120px;">
                <option value="">Semua Status</option>
                <option value="AKTIF">AKTIF</option>
                <option value="BATAL">BATAL</option>
            </select>
            <input type="text" id="fltKwtKw" class="form-control" style="min-width:210px;" placeholder="Cari no. kwitansi / customer / ref...">
            <button type="button" class="btn-acc-navy" id="btnFilterKwt"><i class="fas fa-search"></i> Tampilkan</button>
        </div>
        <div class="acc-card-body">
            <div class="acc-table-wrap">
                <table class="acc-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>No. Kwitansi</th>
                            <th>Jenis</th>
                            <th>Sudah Terima Dari</th>
                            <th>Untuk Pembayaran / Ref</th>
                            <th class="text-right">Nominal</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyKwt"><tr><td colspan="8" class="text-center py-4 text-muted">Memuat...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalKwt">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header acc-modal-header">
                <h5 class="modal-title" id="mdlKwtTitle">Buat Kwitansi Manual</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="formKwt">
                <input type="hidden" name="id" id="kwt_id" value="0">
                <div class="modal-body">
                    <div class="alert alert-light border py-2 mb-3 small text-muted">
                        <i class="fas fa-info-circle text-primary mr-1"></i> Kwitansi ini bersifat <strong>dokumen cetak &amp; arsip (Non-Jurnal)</strong> — pilih customer lalu tarik <strong>Invoice</strong> yang muncul (otomatis terfilter per customer), atau isi bebas di luar invoice.
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="acc-form-label">No. Kwitansi <small class="text-muted">(kosong = otomatis)</small></label>
                            <input type="text" class="form-control" name="no_kwitansi" id="kwt_no" placeholder="Otomatis: KWT/VYM/...">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="acc-form-label">Tanggal Kwitansi <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="tgl_kwitansi" id="kwt_tgl" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label class="acc-form-label">Jenis Pembayaran</label>
                            <select class="form-control" name="kategori" id="kwt_kat">
                                <option value="DP">DP / Uang Muka</option>
                                <option value="CICILAN">Cicilan / Termin</option>
                                <option value="PELUNASAN">Pelunasan</option>
                                <option value="LAINNYA">Lainnya</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-7">
                            <label class="acc-form-label">Sudah Terima Dari <span class="text-danger">*</span> <small class="text-muted">(pilih customer atau ketik manual)</small></label>
                            <select class="form-control" name="terima_dari" id="kwt_terima" required>
                                <option value="">-- Pilih / Ketik Nama Customer / Instansi --</option>
                                <?php foreach ($customers as $c): ?>
                                    <option value="<?= htmlspecialchars((string) $c->nama_customer) ?>"><?= htmlspecialchars((string) $c->nama_customer) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-2">
                            <label class="acc-form-label">Mata Uang</label>
                            <select class="form-control" name="currency_code" id="kwt_curr">
                                <?php foreach ($currencies as $cu): ?>
                                    <option value="<?= htmlspecialchars($cu->kode) ?>"><?= htmlspecialchars($cu->kode) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label class="acc-form-label">Nominal <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" class="form-control text-right font-weight-bold" name="nominal" id="kwt_nom" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-7">
                            <label class="acc-form-label"><i class="fas fa-file-invoice text-primary mr-1"></i>Tarik dari Invoice <small class="text-muted" id="kwtInvHint">(opsional — otomatis terfilter sesuai customer)</small></label>
                            <select class="form-control" name="id_invoice" id="kwt_inv">
                                <option value="">-- Tanpa Invoice (Kwitansi Bebas / Manual) --</option>
                            </select>
                        </div>
                        <div class="form-group col-md-5">
                            <label class="acc-form-label">No. Referensi Invoice / PO <small class="text-muted">(opsional)</small></label>
                            <input type="text" class="form-control" name="no_referensi" id="kwt_ref" placeholder="Contoh: VYM.2026.0300 / PO-01">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="acc-form-label">Rekening Perusahaan</label>
                            <select class="form-control" name="jenis_rekening" id="kwt_rek">
                                <option value="PPN">Rekening PPN (PT. Visi Yosindo Medikal)</option>
                                <option value="NON_PPN">Rekening Non-PPN</option>
                            </select>
                        </div>
                        <div class="form-group col-md-8">
                            <label class="acc-form-label">Catatan Tambahan <small class="text-muted">(opsional)</small></label>
                            <input type="text" class="form-control" name="catatan" id="kwt_cat" placeholder="Contoh: Transfer BCA / Termin ke-1">
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="acc-form-label">Untuk Pembayaran <span class="text-danger">*</span></label>
                        <textarea class="form-control" rows="2" name="untuk_pembayaran" id="kwt_untuk" required placeholder="Contoh: Pembayaran Uang Muka (DP) 30% pengadaan alat kesehatan ..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-save"></i> Simpan Kwitansi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var allInvoices = <?= json_encode(array_map(function($iv) {
        $tot  = (float) ($iv->piutang_tagih_dec > 0 ? $iv->piutang_tagih_dec : $iv->grand_total_dec);
        $sisa = (float) ($iv->sisa_piutang_dec > 0 ? $iv->sisa_piutang_dec : $tot);
        return [
            'id'    => (int) $iv->id_invoice,
            'no'    => (string) $iv->no_invoice,
            'po'    => (string) ($iv->no_po ?? ''),
            'cust'  => (string) ($iv->nama_customer ?? ''),
            'curr'  => (string) ($iv->currency_code ?: 'IDR'),
            'pajak' => strtoupper((string) ($iv->mode_pajak ?? 'PPN_EXCLUDE')),
            'total' => round($tot),
            'sisa'  => round($sisa),
        ];
    }, $invoices ?? []), JSON_UNESCAPED_UNICODE) ?>;
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); }
    function normCust(s) { return String(s || '').trim().toLowerCase().replace(/\s+/g, ' '); }
    function fmtNum(v) {
        return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }
    var isLoadingEditKwt = false;
    function rebuildInvOptions(custFilter, keepInvId) {
        var key = normCust(custFilter);
        var filtered = key ? allInvoices.filter(function(iv) {
            var ic = normCust(iv.cust);
            return ic === key || (ic && (ic.indexOf(key) !== -1 || key.indexOf(ic) !== -1));
        }) : allInvoices;
        var keepIdStr = keepInvId ? String(keepInvId) : '';
        var $sel = $('#kwt_inv');
        if ($sel.hasClass('select2-hidden-accessible')) $sel.select2('destroy');
        var opts = '<option value="">-- Tanpa Invoice (Kwitansi Bebas / Manual) --</option>';
        var hasKeep = false;
        filtered.forEach(function(iv) {
            var idStr = String(iv.id);
            if (keepIdStr && idStr === keepIdStr) hasKeep = true;
            var lbl = iv.no + (key ? '' : (' — ' + (iv.cust || 'Customer'))) + ' (' + iv.curr + ' ' + fmtNum(iv.total) + ' | Sisa: ' + fmtNum(iv.sisa) + ')';
            opts += '<option value="' + idStr + '" data-no="' + esc(iv.no) + '" data-po="' + esc(iv.po) + '" data-cust="' + esc(iv.cust) + '" data-curr="' + esc(iv.curr) + '" data-pajak="' + esc(iv.pajak || 'PPN_EXCLUDE') + '" data-total="' + iv.total + '" data-sisa="' + iv.sisa + '">' + esc(lbl) + '</option>';
        });
        if (keepIdStr && !hasKeep) {
            var found = allInvoices.find(function(iv) { return String(iv.id) === keepIdStr; });
            if (found) {
                var fLbl = found.no + ' — ' + (found.cust || 'Customer') + ' (' + found.curr + ' ' + fmtNum(found.total) + ')';
                opts += '<option value="' + keepIdStr + '" data-no="' + esc(found.no) + '" data-po="' + esc(found.po) + '" data-cust="' + esc(found.cust) + '" data-curr="' + esc(found.curr) + '" data-total="' + found.total + '" data-sisa="' + found.sisa + '">' + esc(fLbl) + '</option>';
            }
        }
        $sel.html(opts);
        if (key) {
            $('#kwtInvHint').text(filtered.length ? ('(' + filtered.length + ' invoice ditemukan untuk customer ini)') : '(belum ada invoice untuk customer ini)');
        } else {
            $('#kwtInvHint').text('(opsional — otomatis terfilter saat customer dipilih)');
        }
        if ($.fn.select2) {
            $sel.select2({ width: '100%', dropdownParent: $('#modalKwt'), allowClear: true, placeholder: '-- Tanpa Invoice (Kwitansi Bebas / Manual) --' });
        }
        if (keepIdStr) $sel.val(keepIdStr).trigger('change.select2');
    }
    if ($.fn.select2) {
        $('#kwt_terima').select2({ width: '100%', dropdownParent: $('#modalKwt'), tags: true, allowClear: true, placeholder: '-- Pilih / Ketik Nama Customer --' });
    }
    rebuildInvOptions('', '');
    function buildKwtDesc(kat, noInv, noPo) {
        var prefix = kat === 'DP' ? 'Pembayaran Uang Muka (DP)' : (kat === 'CICILAN' ? 'Pembayaran Cicilan / Termin' : (kat === 'PELUNASAN' ? 'Pelunasan Pembayaran' : 'Pembayaran'));
        return prefix + ' atas Faktur Penjualan No. ' + noInv + (noPo ? (' (PO No. ' + noPo + ')') : '');
    }
    $('#kwt_terima').on('change', function() {
        if (isLoadingEditKwt) return;
        rebuildInvOptions($(this).val() || '', '');
    });
    $('#kwt_inv').on('change', function() {
        if (isLoadingEditKwt) return;
        var $op = $(this).find('option:selected');
        if (!$op.val()) return;
        var noInv = $op.attr('data-no') || '';
        var noPo  = $op.attr('data-po') || '';
        var cust  = $op.attr('data-cust') || '';
        var curr  = $op.attr('data-curr') || 'IDR';
        var sisa  = parseFloat($op.attr('data-sisa') || '0');
        var tot   = parseFloat($op.attr('data-total') || '0');
        if (cust && normCust($('#kwt_terima').val()) !== normCust(cust)) {
            isLoadingEditKwt = true;
            setCustomerVal(cust);
            rebuildInvOptions(cust, $op.val());
            isLoadingEditKwt = false;
        }
        $('#kwt_curr').val(curr);
        $('#kwt_rek').val(($op.attr('data-pajak') || '') === 'NON_PPN' ? 'NON_PPN' : 'PPN');
        $('#kwt_ref').val(noInv + (noPo ? (' / PO ' + noPo) : ''));
        $('#kwt_nom').val(Math.round(sisa > 0 ? sisa : tot));
        $('#kwt_untuk').val(buildKwtDesc($('#kwt_kat').val(), noInv, noPo));
    });
    $('#kwt_kat').on('change', function() {
        if (isLoadingEditKwt) return;
        var $op = $('#kwt_inv option:selected');
        if ($op.val()) {
            $('#kwt_untuk').val(buildKwtDesc($(this).val(), $op.attr('data-no') || '', $op.attr('data-po') || ''));
        }
    });
    function setCustomerVal(val) {
        var v = val ? String(val) : '';
        if (v !== '' && !$('#kwt_terima option').filter(function(){ return $(this).val() === v; }).length) {
            $('#kwt_terima').append($('<option>', { value: v, text: v }));
        }
        $('#kwt_terima').val(v).trigger('change');
    }

    function loadKwtList() {
        $('#tbodyKwt').html('<tr><td colspan="8" class="text-center py-4 text-muted">Memuat...</td></tr>');
        $.getJSON(baseUrl + 'acc_kwitansi/ajax_list', {
            tgl_dari: $('#fltKwtDari').val(),
            tgl_sampai: $('#fltKwtSampai').val(),
            kategori: $('#fltKwtKat').val(),
            status: $('#fltKwtStatus').val(),
            keyword: $('#fltKwtKw').val()
        }, function(res) {
            var rows = (res && res.data) ? res.data : [];
            if (!rows.length) {
                $('#tbodyKwt').html('<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada kwitansi manual. Klik <strong>Buat Kwitansi Baru</strong> untuk membuat.</td></tr>');
                return;
            }
            var html = '';
            rows.forEach(function(r) {
                var tgl = r.tgl_kwitansi ? r.tgl_kwitansi.split('-').reverse().join('/') : '-';
                var katCls = r.kategori === 'DP' ? 'badge-warning' : (r.kategori === 'CICILAN' ? 'badge-info' : (r.kategori === 'PELUNASAN' ? 'badge-success' : 'badge-secondary'));
                var stCls = r.status === 'AKTIF' ? 'acc-badge-open' : 'acc-badge-locked';
                var act = '<a href="' + baseUrl + 'acc_kwitansi/print_kwitansi/' + r.id + '" target="_blank" class="btn btn-sm btn-outline-success mr-1" title="Cetak Kwitansi"><i class="fas fa-print"></i></a>';
                if (r.status === 'AKTIF') {
                    act += '<button type="button" class="btn btn-sm btn-outline-primary mr-1 btn-edit-kwt" data-id="' + r.id + '" title="Edit Kwitansi"><i class="fas fa-edit"></i></button>';
                    act += '<button type="button" class="btn btn-sm btn-outline-danger btn-void-kwt" data-id="' + r.id + '" data-no="' + esc(r.no_kwitansi) + '" title="Batalkan"><i class="fas fa-ban"></i></button>';
                }
                html += '<tr class="' + (r.status === 'BATAL' ? 'acc-row-inactive' : '') + '">' +
                    '<td>' + esc(tgl) + '</td>' +
                    '<td class="acc-code font-weight-bold">' + esc(r.no_kwitansi) + '</td>' +
                    '<td><span class="badge ' + katCls + '">' + esc(r.kategori) + '</span></td>' +
                    '<td class="font-weight-semibold">' + esc(r.terima_dari) + '</td>' +
                    '<td>' + esc(r.untuk_pembayaran) + (r.no_referensi ? '<div class="small text-muted">Ref: ' + esc(r.no_referensi) + '</div>' : '') + '</td>' +
                    '<td class="acc-num font-weight-bold">' + esc(r.currency_code || 'IDR') + ' ' + fmtNum(r.nominal) + '</td>' +
                    '<td class="text-center"><span class="acc-badge ' + stCls + '">' + esc(r.status) + '</span></td>' +
                    '<td class="text-center text-nowrap">' + act + '</td>' +
                    '</tr>';
            });
            $('#tbodyKwt').html(html);
        });
    }

    $('#btnAddKwt').on('click', function() {
        $('#formKwt')[0].reset();
        $('#kwt_id').val('0');
        $('#kwt_tgl').val('<?= date('Y-m-d') ?>');
        $('#kwt_kat').val('DP');
        $('#kwt_rek').val('PPN');
        $('#kwt_curr').val('IDR');
        isLoadingEditKwt = true;
        setCustomerVal('');
        rebuildInvOptions('', '');
        isLoadingEditKwt = false;
        $('#mdlKwtTitle').text('Buat Kwitansi Manual Baru');
        $('#modalKwt').modal('show');
    });

    $(document).on('click', '.btn-edit-kwt', function() {
        $.getJSON(baseUrl + 'acc_kwitansi/ajax_get/' + $(this).data('id'), function(res) {
            if (!res || res.status !== 'success' || !res.data) return;
            var r = res.data;
            isLoadingEditKwt = true;
            $('#kwt_id').val(r.id);
            $('#kwt_no').val(r.no_kwitansi || '');
            $('#kwt_tgl').val(r.tgl_kwitansi || '');
            $('#kwt_kat').val(r.kategori || 'LAINNYA');
            $('#kwt_rek').val(r.jenis_rekening === 'NON_PPN' ? 'NON_PPN' : 'PPN');
            setCustomerVal(r.terima_dari || '');
            rebuildInvOptions(r.terima_dari || '', r.id_invoice || '');
            $('#kwt_curr').val(r.currency_code || 'IDR');
            $('#kwt_nom').val(r.nominal || 0);
            $('#kwt_ref').val(r.no_referensi || '');
            $('#kwt_cat').val(r.catatan || '');
            $('#kwt_untuk').val(r.untuk_pembayaran || '');
            isLoadingEditKwt = false;
            $('#mdlKwtTitle').text('Edit Kwitansi: ' + (r.no_kwitansi || ''));
            $('#modalKwt').modal('show');
        });
    });

    $('#formKwt').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_kwitansi/ajax_save', $(this).serialize(), function(res) {
            if (res && res.status === 'success') {
                $('#modalKwt').modal('hide');
                loadKwtList();
                var kId = res.data && res.data.id ? res.data.id : 0;
                Swal.fire({
                    icon: 'success',
                    title: 'Tersimpan',
                    text: res.msg,
                    showCancelButton: true,
                    confirmButtonText: 'Cetak Kwitansi',
                    cancelButtonText: 'Tutup'
                }).then(function(r) {
                    if ((r.isConfirmed || r.value) && kId > 0) {
                        window.open(baseUrl + 'acc_kwitansi/print_kwitansi/' + kId, '_blank');
                    }
                });
            } else {
                Swal.fire('Gagal', (res && res.msg) || 'Gagal menyimpan kwitansi.', 'error');
            }
        }, 'json');
    });

    $(document).on('click', '.btn-void-kwt', function() {
        var id = $(this).data('id'), no = $(this).data('no');
        Swal.fire({ title: 'Batalkan Kwitansi ' + no + '?', input: 'text', inputPlaceholder: 'Alasan pembatalan', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Ya, Batalkan' }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_kwitansi/ajax_void/' + id, { reason: r.value || '' }, function(res) {
                    if (res.status === 'success') { Swal.fire('Dibatalkan', res.msg, 'success'); loadKwtList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    $('#btnFilterKwt').on('click', loadKwtList);
    $('#fltKwtKat, #fltKwtStatus').on('change', loadKwtList);
    loadKwtList();
});
</script>
