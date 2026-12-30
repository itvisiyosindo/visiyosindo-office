<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-ship"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-anchor"></i></div>
            <div>
                <h3 class="acc-topbar-title">Landed Cost &amp; PIB Impor (Sinkron Tracking Import)</h3>
                <div class="acc-topbar-sub">Pembelian &raquo; Landed Cost &amp; PIB &bull; Kapitalisasi Bea Masuk &amp; Forwarder ke HPP Stok + PPN Impor (1-1502) &amp; PPh 22 (1-1503)</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-primary" id="btnNewLc"><i class="fas fa-plus"></i> Buat Alokasi Landed Cost</button>
            <a href="<?= base_url('acc_persediaan') ?>" class="btn-acc-outline"><i class="fas fa-boxes"></i> Cek Valuasi Stok</a>
        </div>
    </div>

    <div class="acc-card" id="lcListWrap">
        <div class="acc-filter-bar">
            <div style="width:140px;"><input type="date" id="fltLcDari" class="form-control" value="<?= htmlspecialchars($default_dari) ?>"></div>
            <div style="width:140px;"><input type="date" id="fltLcSampai" class="form-control" value="<?= htmlspecialchars($default_sampai) ?>"></div>
            <button type="button" class="btn-acc-navy" id="btnFilterLc"><i class="fas fa-search"></i> Tampilkan</button>
        </div>
        <div class="acc-card-body p-0">
            <div class="acc-table-wrap">
                <table class="acc-table">
                    <thead><tr><th>Tanggal</th><th>No. Dokumen</th><th>Kode Import / PIB</th><th>Penerimaan Barang</th><th class="text-right">Landed Cost (HPP)</th><th class="text-right">PPN Impor</th><th class="text-right">PPh 22</th><th>Jurnal</th><th class="text-center">Status</th><th class="text-center">Aksi</th></tr></thead>
                    <tbody id="tbodyLcList"><tr><td colspan="10" class="text-center py-4 text-muted">Memuat data Landed Cost...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="acc-card d-none" id="lcFormWrap">
        <div class="acc-card-header">
            <span id="lcFormTitle"><i class="fas fa-ship text-danger mr-2"></i>Form Alokasi Landed Cost &amp; Pajak Impor (PIB)</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnBackLc"><i class="fas fa-arrow-left"></i> Kembali ke Daftar</button>
        </div>
        <div class="acc-card-body">
            <form id="formLc">
                <input type="hidden" name="id" id="lc_id" value="0">
                <div class="row">
                    <div class="col-md-5 mb-3">
                        <label class="acc-form-label">Tarik Dari Tracking Import (Office VYM)</label>
                        <select class="form-control" name="id_import" id="lc_import">
                            <option value="">-- Pilih Shipment Tracking Import (Opsional) --</option>
                            <?php foreach ($import_list as $imp): ?>
                                <option value="<?= (int) $imp->id_import ?>"><?= htmlspecialchars($imp->kode_import . ' | ' . $imp->nama_manufacture . ($imp->no_pib ? ' (PIB: ' . $imp->no_pib . ')' : '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3"><label class="acc-form-label">Kode Import</label><input type="text" class="form-control" name="kode_import" id="lc_kode_import" readonly></div>
                    <div class="col-md-3 mb-3"><label class="acc-form-label">Nomor PIB</label><input type="text" class="form-control" name="no_pib" id="lc_no_pib" placeholder="Nomor Pengajuan PIB"></div>
                    <div class="col-md-2 mb-3"><label class="acc-form-label">Tgl Transaksi <span class="text-danger">*</span></label><input type="date" class="form-control" name="tgl_transaksi" value="<?= date('Y-m-d') ?>" required></div>

                    <div class="col-md-4 mb-3"><label class="acc-form-label">No. BL / AWB</label><input type="text" class="form-control" name="no_bl_awb" id="lc_bl"></div>
                    <div class="col-md-4 mb-3"><label class="acc-form-label">Forwarder Impor</label><input type="text" class="form-control" name="nama_forwarder" id="lc_fwd"></div>
                    <div class="col-md-4 mb-3">
                        <label class="acc-form-label">Metode Alokasi ke Layer Stok</label>
                        <select class="form-control" name="metode_alokasi" id="lc_method">
                            <option value="VALUE">Proporsional Nilai FOB Barang (Recommended)</option>
                            <option value="QTY">Proporsional Kuantitas (Qty)</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="p-3 border rounded bg-light mb-3">
                            <h6 class="acc-section-title"><i class="fas fa-boxes"></i> Komponen Dikapitalisasi ke HPP Persediaan (1-1401)</h6>
                            <div class="row">
                                <div class="col-6 mb-2"><label class="acc-form-label">Bea Masuk (IDR)</label><input type="number" step="0.01" class="form-control text-right lc-num" name="bea_masuk_idr" id="lc_bm" value="0"></div>
                                <div class="col-6 mb-2"><label class="acc-form-label">Biaya Forwarder / Handling</label><input type="number" step="0.01" class="form-control text-right lc-num" name="biaya_forwarder_idr" id="lc_biaya_fwd" value="0"></div>
                                <div class="col-4 mb-2"><label class="acc-form-label">Freight / Kapal</label><input type="number" step="0.01" class="form-control text-right lc-num" name="biaya_freight_idr" id="lc_frt" value="0"></div>
                                <div class="col-4 mb-2"><label class="acc-form-label">Asuransi Impor</label><input type="number" step="0.01" class="form-control text-right lc-num" name="biaya_asuransi_idr" id="lc_ins" value="0"></div>
                                <div class="col-4 mb-2"><label class="acc-form-label">Biaya Lainnya</label><input type="number" step="0.01" class="form-control text-right lc-num" name="biaya_lain_idr" id="lc_other" value="0"></div>
                            </div>
                            <div class="font-weight-bold text-primary mt-1">Total Landed Cost Masuk HPP: <span id="lblTotLanded">Rp 0,00</span></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 border rounded bg-light mb-3">
                            <h6 class="acc-section-title"><i class="fas fa-landmark"></i> Pajak Impor (Non-HPP) &amp; Akun Sumber Pembayaran</h6>
                            <div class="row">
                                <div class="col-6 mb-2"><label class="acc-form-label">PPN Impor (1-1502)</label><input type="number" step="0.01" class="form-control text-right lc-num" name="ppn_impor_idr" id="lc_ppn" value="0"></div>
                                <div class="col-6 mb-2"><label class="acc-form-label">PPh 22 Impor (1-1503)</label><input type="number" step="0.01" class="form-control text-right lc-num" name="pph22_impor_idr" id="lc_pph22" value="0"></div>
                                <div class="col-6 mb-2">
                                    <label class="acc-form-label">Kas/Bank Bayar Billing Pajak Impor</label>
                                    <select class="form-control" name="id_coa_kredit_pajak">
                                        <?php foreach ($kas_bank_coas as $kb): ?><option value="<?= (int) $kb->id ?>"><?= htmlspecialchars($kb->kode_akun . ' - ' . $kb->nama_akun) ?></option><?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6 mb-2">
                                    <label class="acc-form-label">Akun Kredit Forwarder/Freight</label>
                                    <select class="form-control" name="id_coa_kredit_forwarder">
                                        <?php foreach ($kredit_coas as $kc): ?><option value="<?= (int) $kc->id ?>" <?= $kc->kode_akun === '2-1103' ? 'selected' : '' ?>><?= htmlspecialchars($kc->kode_akun . ' - ' . $kc->nama_akun) ?></option><?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="font-weight-bold text-danger mt-1">Total Dokumen PIB &amp; Landed: <span id="lblTotDoc">Rp 0,00</span></div>
                        </div>
                    </div>
                </div>

                <h6 class="acc-section-title"><i class="fas fa-layer-group"></i> Pilih Penerimaan Barang &amp; Layer Stok Tujuan Alokasi</h6>
                <div class="row mb-2">
                    <div class="col-md-6">
                        <select class="form-control" name="id_penerimaan_barang" id="lc_penerimaan">
                            <option value="">-- Pilih Penerimaan Barang Gudang --</option>
                            <?php foreach ($penerimaan_list as $p): ?>
                                <option value="<?= (int) $p->id_penerimaan_barang ?>"><?= htmlspecialchars($p->no_terima . ' | ' . ($p->nama_pemasok ?: '-') . ' (' . $p->tgl_masuk . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><input type="text" class="form-control" name="catatan" placeholder="Catatan tambahan alokasi landed cost"></div>
                </div>

                <div class="table-responsive border rounded mb-3">
                    <table class="acc-table">
                        <thead><tr><th style="width:45px;" class="text-center"><input type="checkbox" id="chkAllLayers" checked></th><th>Kode &amp; Nama Barang</th><th>Batch</th><th class="text-right">Qty Masuk</th><th class="text-right">Nilai FOB Awal</th><th class="text-right">Estimasi Alokasi</th></tr></thead>
                        <tbody id="tbodyLcLayers"><tr><td colspan="6" class="text-center py-4 text-muted">Pilih Penerimaan Barang untuk memuat layer stok.</td></tr></tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn-acc-primary"><i class="fas fa-check-double"></i> Alokasikan &amp; Posting Landed Cost</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalJurnalLc" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header bg-dark text-white"><h5 class="modal-title">Rincian Jurnal Landed Cost</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div><div class="modal-body" id="bodyJurnalLc">Memuat...</div></div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function recalcLc() {
        var landed = (parseFloat($('#lc_bm').val() || 0) + parseFloat($('#lc_biaya_fwd').val() || 0) + parseFloat($('#lc_frt').val() || 0) + parseFloat($('#lc_ins').val() || 0) + parseFloat($('#lc_other').val() || 0));
        var ppn = parseFloat($('#lc_ppn').val() || 0), pph = parseFloat($('#lc_pph22').val() || 0);
        $('#lblTotLanded').text('Rp ' + fmtNum(landed));
        $('#lblTotDoc').text('Rp ' + fmtNum(landed + ppn + pph));

        var useQty = $('#lc_method').val() === 'QTY';
        var sumW = 0;
        $('.lc-chk:checked').each(function() {
            sumW += useQty ? parseFloat($(this).data('qty') || 0) : parseFloat($(this).data('fob') || 0);
        });
        if (!useQty && sumW <= 0) {
            useQty = true;
            $('.lc-chk:checked').each(function() { sumW += parseFloat($(this).data('qty') || 0); });
        }
        $('.lc-chk').each(function() {
            var td = $(this).closest('tr').find('.lc-est');
            if (!$(this).is(':checked') || sumW <= 0) { td.text('0,00'); return; }
            var w = useQty ? parseFloat($(this).data('qty') || 0) : parseFloat($(this).data('fob') || 0);
            td.text('Rp ' + fmtNum(landed * (w / sumW)));
        });
    }

    function loadList() {
        $.getJSON(baseUrl + 'acc_landed_cost/ajax_list', { tgl_dari: $('#fltLcDari').val(), tgl_sampai: $('#fltLcSampai').val() }, function(res) {
            if (res.status !== 'success') return;
            var rows = res.data || [];
            if (!rows.length) { $('#tbodyLcList').html('<tr><td colspan="10" class="text-center py-4 text-muted">Belum ada dokumen Landed Cost Impor.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var badge = r.status === 'POSTED' ? 'acc-badge-open' : 'acc-badge-locked';
                var jrn = r.id_jurnal ? '<button type="button" class="btn btn-sm btn-link acc-code p-0 btn-jrn-lc" data-jid="' + r.id_jurnal + '">' + esc(r.no_jurnal || 'Jurnal') + '</button>' : '-';
                var act = r.status === 'POSTED'
                    ? '<button type="button" class="btn btn-sm btn-outline-primary mr-1 btn-edit-lc" data-id="' + r.id + '" title="Edit / Revisi"><i class="fas fa-edit"></i></button><button type="button" class="btn btn-sm btn-outline-danger btn-void-lc" data-id="' + r.id + '" data-no="' + esc(r.no_dokumen) + '"><i class="fas fa-ban"></i></button>'
                    : '-';
                html += '<tr><td>' + esc(r.tgl_transaksi) + '</td><td class="acc-code">' + esc(r.no_dokumen) + '</td><td>' + esc((r.kode_import || '-') + ' / ' + (r.no_pib || '-')) + '</td><td>' + esc(r.no_terima || '-') + '</td><td class="acc-num font-weight-bold text-primary">Rp ' + fmtNum(r.total_landed_cost_idr) + '</td><td class="acc-num">Rp ' + fmtNum(r.ppn_impor_idr) + '</td><td class="acc-num">Rp ' + fmtNum(r.pph22_impor_idr) + '</td><td>' + jrn + '</td><td class="text-center"><span class="acc-badge ' + badge + '">' + esc(r.status) + '</span></td><td class="text-center">' + act + '</td></tr>';
            });
            $('#tbodyLcList').html(html);
        });
    }

    var pendingLcLayerIds = null;
    function resetLcForm() {
        $('#formLc')[0].reset();
        $('#lc_id').val('0');
        pendingLcLayerIds = null;
        $('#formLc input[name="tgl_transaksi"]').val('<?= date('Y-m-d') ?>');
        $('#lcFormTitle').html('<i class="fas fa-ship text-danger mr-2"></i>Form Alokasi Landed Cost &amp; Pajak Impor (PIB)');
        $('#tbodyLcLayers').html('<tr><td colspan="6" class="text-center py-4 text-muted">Pilih Penerimaan Barang untuk memuat layer stok.</td></tr>');
        recalcLc();
    }
    $('#btnNewLc').on('click', function() { resetLcForm(); $('#lcListWrap').addClass('d-none'); $('#lcFormWrap').removeClass('d-none'); });
    $('#btnBackLc').on('click', function() { $('#lcFormWrap').addClass('d-none'); $('#lcListWrap').removeClass('d-none'); loadList(); });

    $('#lc_import').on('change', function() {
        var id = $(this).val();
        if (!id) return;
        $.getJSON(baseUrl + 'acc_landed_cost/ajax_get_import_detail/' + id, function(res) {
            if (res.status !== 'success') return;
            var d = res.data, imp = d.import;
            $('#lc_kode_import').val(imp.kode_import || '');
            $('#lc_no_pib').val(imp.no_pib || '');
            $('#lc_bl').val(imp.no_bl_awb || '');
            $('#lc_fwd').val(imp.nama_forwarder || '');
            $('#lc_bm').val(d.bea_masuk || 0);
            $('#lc_ppn').val(d.ppn_impor || 0);
            $('#lc_pph22').val(d.pph_impor || 0);
            recalcLc();
        });
    });

    $('#lc_penerimaan').on('change', function() {
        var id = $(this).val();
        if (!id) { $('#tbodyLcLayers').html('<tr><td colspan="6" class="text-center py-4 text-muted">Pilih Penerimaan Barang.</td></tr>'); return; }
        $.getJSON(baseUrl + 'acc_landed_cost/ajax_get_penerimaan_layers/' + id, function(res) {
            var rows = res.data || [];
            if (!rows.length) { $('#tbodyLcLayers').html('<tr><td colspan="6" class="text-center py-4 text-muted">Belum ada layer stok pada penerimaan barang ini.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(ly) {
                var isChk = pendingLcLayerIds ? (pendingLcLayerIds.indexOf(parseInt(ly.id_stok_layer, 10)) !== -1) : true;
                html += '<tr><td class="text-center"><input type="checkbox" class="lc-chk" name="layer_ids[]" value="' + ly.id_stok_layer + '" data-qty="' + ly.qty_masuk + '" data-fob="' + ly.nilai_fob_idr + '" ' + (isChk ? 'checked' : '') + '></td><td class="font-weight-semibold">' + esc(ly.kode_barang + ' - ' + ly.nama_barang) + '</td><td>' + esc(ly.no_batch || '-') + '</td><td class="acc-num">' + fmtNum(ly.qty_masuk) + '</td><td class="acc-num">Rp ' + fmtNum(ly.nilai_fob_idr) + '</td><td class="acc-num font-weight-bold text-primary lc-est">Rp 0,00</td></tr>';
            });
            pendingLcLayerIds = null;
            $('#tbodyLcLayers').html(html);
            recalcLc();
        });
    });

    $(document).on('click', '.btn-edit-lc', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_landed_cost/ajax_detail/' + id, function(res) {
            if (!res || res.status !== 'success' || !res.data) { Swal.fire('Gagal', (res && res.msg) || 'Gagal memuat Landed Cost.', 'error'); return; }
            var r = res.data;
            $('#lc_id').val(r.id);
            $('#lc_import').val(r.id_import || '');
            $('#lc_kode_import').val(r.kode_import || '');
            $('#lc_no_pib').val(r.no_pib || '');
            $('#formLc input[name="tgl_transaksi"]').val(r.tgl_transaksi || '');
            $('#lc_bl').val(r.no_bl_awb || '');
            $('#lc_fwd').val(r.nama_forwarder || '');
            $('#lc_method').val(r.metode_alokasi || 'VALUE');
            $('#lc_bm').val(r.bea_masuk_idr || 0);
            $('#lc_biaya_fwd').val(r.biaya_forwarder_idr || 0);
            $('#lc_frt').val(r.biaya_freight_idr || 0);
            $('#lc_ins').val(r.biaya_asuransi_idr || 0);
            $('#lc_other').val(r.biaya_lain_idr || 0);
            $('#lc_ppn').val(r.ppn_impor_idr || 0);
            $('#lc_pph22').val(r.pph22_impor_idr || 0);
            if (r.id_coa_kredit_pajak) $('#formLc select[name="id_coa_kredit_pajak"]').val(r.id_coa_kredit_pajak);
            if (r.id_coa_kredit_forwarder) $('#formLc select[name="id_coa_kredit_forwarder"]').val(r.id_coa_kredit_forwarder);
            $('#formLc input[name="catatan"]').val(r.catatan || '');
            $('#lcFormTitle').html('<i class="fas fa-edit text-primary mr-2"></i>Mode Revisi Landed Cost: ' + esc(r.no_dokumen));
            pendingLcLayerIds = (r.details || []).map(function(d) { return parseInt(d.id_stok_layer, 10); });
            if (r.id_penerimaan_barang) {
                if ($('#lc_penerimaan option[value="' + r.id_penerimaan_barang + '"]').length === 0) {
                    $('#lc_penerimaan').append('<option value="' + r.id_penerimaan_barang + '">' + esc(r.no_terima || ('GRN #' + r.id_penerimaan_barang)) + '</option>');
                }
                $('#lc_penerimaan').val(String(r.id_penerimaan_barang)).trigger('change');
            } else {
                recalcLc();
            }
            $('#lcListWrap').addClass('d-none'); $('#lcFormWrap').removeClass('d-none');
        });
    });

    $('#chkAllLayers').on('change', function() { $('.lc-chk').prop('checked', $(this).is(':checked')); recalcLc(); });
    $(document).on('input change', '.lc-num, #lc_method, .lc-chk', recalcLc);

    $('#formLc').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_landed_cost/ajax_post', $(this).serialize(), function(res) {
            if (res.status === 'success') {
                Swal.fire('Berhasil', res.msg, 'success');
                resetLcForm(); $('#lcFormWrap').addClass('d-none'); $('#lcListWrap').removeClass('d-none'); loadList();
            } else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $(document).on('click', '.btn-void-lc', function() {
        var id = $(this).data('id'), no = $(this).data('no');
        Swal.fire({ title: 'Void ' + no + '?', input: 'text', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Ya, Void' }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_landed_cost/ajax_void/' + id, { reason: r.value || 'Void landed cost' }, function(res) {
                    if (res.status === 'success') { Swal.fire('Void', res.msg, 'success'); loadList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    $(document).on('click', '.btn-jrn-lc', function() {
        var jid = $(this).data('jid'); $('#modalJurnalLc').modal('show');
        $.getJSON(baseUrl + 'acc_landed_cost/ajax_jurnal/' + jid, function(res) {
            if (res.status !== 'success') return;
            var j = res.data, h = '<div class="mb-2"><strong>' + esc(j.no_jurnal) + '</strong> &bull; ' + esc(j.tgl_jurnal) + '<br><small>' + esc(j.deskripsi) + '</small></div><table class="acc-table"><thead><tr><th>Kode</th><th>Nama Akun</th><th>Keterangan</th><th class="text-right">Debit</th><th class="text-right">Kredit</th></tr></thead><tbody>';
            (j.details || []).forEach(function(d) { h += '<tr><td class="acc-code">' + esc(d.kode_akun) + '</td><td>' + esc(d.nama_akun) + '</td><td>' + esc(d.keterangan || '') + '</td><td class="acc-num">' + fmtNum(d.debit_idr) + '</td><td class="acc-num">' + fmtNum(d.kredit_idr) + '</td></tr>'; });
            $('#bodyJurnalLc').html(h + '</tbody></table>');
        });
    });

    $('#btnFilterLc').on('click', loadList);
    loadList();
});
</script>
