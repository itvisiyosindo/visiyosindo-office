<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-file-invoice-dollar"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-file-code"></i></div>
            <div>
                <h3 class="acc-topbar-title">Faktur Pajak Keluaran &amp; Generator .XML Coretax DJP</h3>
                <div class="acc-topbar-sub">Perpajakan (Coretax) &raquo; Faktur Pajak Keluaran &bull; Tarik dari Invoice Posted (01-08) &bull; Terhubung Otomatis dengan Upload Faktur Pajak di Marketing (PO Masuk)</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('surat_new/show/list/app_pajak') ?>" class="btn-acc-outline"><i class="fas fa-check-circle"></i> Approval Pajak</a>
            <button type="button" class="btn-acc-navy" id="btnSyncFk"><i class="fas fa-sync-alt"></i> Tarik Invoice Posted</button>
            <button type="button" class="btn-acc-outline" id="btnValXml"><i class="fas fa-shield-alt"></i> Validasi Coretax</button>
            <button type="button" class="btn-acc-primary" id="btnExportXml"><i class="fas fa-file-code"></i> Download .XML Coretax</button>
            <a href="<?= base_url('acc_pajak_keluaran/export_excel') ?>" id="btnExportFkXls" class="btn-acc-success"><i class="fas fa-file-excel"></i> Excel</a>
        </div>
    </div>

    <?php if (empty($pengaturan->npwp_16) || strlen(preg_replace('/\D+/', '', (string) $pengaturan->npwp_16)) < 15): ?>
        <div class="alert alert-warning mb-3" style="border-left:4px solid #d97706;">
            <strong><i class="fas fa-exclamation-triangle mr-1"></i> Identitas Pajak Perusahaan Belum Lengkap:</strong> NPWP 16 digit &amp; NITKU PT. Visi Yosindo Medika belum diisi. Silakan lengkapi di <a href="<?= base_url('acc_preferensi') ?>" class="font-weight-bold text-danger">Preferensi Perusahaan</a> sebelum mengunggah XML ke Coretax DJP.
        </div>
    <?php endif; ?>

    <div class="acc-kpi-strip">
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Jumlah Faktur</div><div class="acc-kpi-mini-val" id="kpiFkCnt">0</div></div><i class="fas fa-file-invoice text-muted"></i></div>
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Total DPP Penyerahan</div><div class="acc-kpi-mini-val" style="font-size:14px;" id="kpiFkDpp">Rp 0</div></div><i class="fas fa-coins text-primary"></i></div>
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">PPN Dipungut Sendiri</div><div class="acc-kpi-mini-val text-danger" style="font-size:14px;" id="kpiFkPpn">Rp 0</div></div><i class="fas fa-receipt text-danger"></i></div>
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">PPN Pemungut (02/03)</div><div class="acc-kpi-mini-val text-info" style="font-size:14px;" id="kpiFkPem">Rp 0</div></div><i class="fas fa-hospital text-info"></i></div>
    </div>

    <div class="acc-card">
        <div class="acc-filter-bar">
            <div style="width:145px;">
                <select id="fltFkMasa" class="form-control">
                    <?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $m === $default_masa ? 'selected' : '' ?>>Masa <?= sprintf('%02d', $m) ?> (<?= date('M', mktime(0, 0, 0, $m, 1)) ?>)</option><?php endfor; ?>
                </select>
            </div>
            <div style="width:100px;"><input type="number" id="fltFkTahun" class="form-control" value="<?= $default_tahun ?>"></div>
            <div style="width:150px;">
                <select id="fltFkKode" class="form-control">
                    <option value="">Semua Kode</option>
                    <option value="04">04 - DPP Nilai Lain</option>
                    <option value="01">01 - Normal</option>
                    <option value="02">02 - Pemungut Bendaharawan</option>
                    <option value="03">03 - Pemungut BUMN</option>
                    <option value="07">07 - Tidak Dipungut</option>
                    <option value="08">08 - Dibebaskan</option>
                </select>
            </div>
            <div style="width:130px;">
                <select id="fltFkStatus" class="form-control"><option value="">Semua Status</option><option value="DRAFT">DRAFT</option><option value="EXPORTED">EXPORTED</option><option value="APPROVED">APPROVED</option><option value="CANCELLED">CANCELLED</option></select>
            </div>
            <button type="button" class="btn-acc-navy" id="btnFilterFk"><i class="fas fa-search"></i> Tampilkan</button>
        </div>

        <div class="acc-card-body p-0">
            <div class="acc-table-wrap">
                <table class="acc-table">
                    <thead>
                        <tr>
                            <th style="width:36px;" class="text-center"><input type="checkbox" id="chkAllFk" checked></th>
                            <th>Tgl Faktur</th>
                            <th>Kode</th>
                            <th>No. Invoice</th>
                            <th>Pembeli &amp; NPWP/NIK</th>
                            <th class="text-center">Dok. FP (Marketing)</th>
                            <th class="text-right">DPP (IDR)</th>
                            <th class="text-right">DPP Nilai Lain</th>
                            <th class="text-right">PPN (IDR)</th>
                            <th class="text-center">Status Coretax</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyFk"><tr><td colspan="11" class="text-center py-4 text-muted">Memuat faktur pajak keluaran...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Identitas Coretax -->
<div class="modal fade" id="modalEditFk" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white"><h5 class="modal-title"><i class="fas fa-edit mr-2"></i>Detail &amp; Identitas Coretax Faktur Pajak</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
            <form id="formEditFk">
                <div class="modal-body">
                    <input type="hidden" name="id" id="fk_id">
                    <div class="row">
                        <div class="col-md-3 form-group"><label class="acc-form-label">Kode Transaksi</label>
                            <select class="form-control" name="kode_trx" id="fk_kode">
                                <option value="04">04 - DPP Nilai Lain</option><option value="01">01 - Normal</option><option value="02">02 - Bendaharawan</option><option value="03">03 - BUMN</option><option value="07">07 - Tidak Dipungut</option><option value="08">08 - Dibebaskan</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group"><label class="acc-form-label">Opsi Faktur</label>
                            <select class="form-control" name="opsi_faktur" id="fk_opsi"><option value="Normal">Normal</option><option value="Replacement">Replacement (Pengganti)</option></select>
                        </div>
                        <div class="col-md-3 form-group"><label class="acc-form-label">No. Seri Faktur Pajak</label><input type="text" class="form-control" name="no_faktur_pajak" id="fk_nofp" placeholder="No. dari Coretax"></div>
                        <div class="col-md-3 form-group"><label class="acc-form-label">Status</label>
                            <select class="form-control" name="status_coretax" id="fk_status"><option value="DRAFT">DRAFT</option><option value="EXPORTED">EXPORTED</option><option value="APPROVED">APPROVED</option><option value="CANCELLED">CANCELLED</option></select>
                        </div>
                        <div class="col-md-3 form-group"><label class="acc-form-label">Jenis ID Pembeli</label>
                            <select class="form-control" name="lawan_jenis_id" id="fk_jid"><option value="TIN">TIN (NPWP 16 Digit)</option><option value="National ID">National ID (NIK)</option><option value="Passport">Passport</option></select>
                        </div>
                        <div class="col-md-4 form-group"><label class="acc-form-label">NPWP 16 Digit</label><input type="text" class="form-control" name="lawan_npwp" id="fk_npwp" placeholder="16 digit tanpa titik/strip"></div>
                        <div class="col-md-5 form-group"><label class="acc-form-label">NITKU Pembeli (22 Digit)</label><input type="text" class="form-control" name="lawan_nitku" id="fk_nitku" placeholder="Otomatis +000000 jika kosong"></div>
                        <div class="col-md-4 form-group"><label class="acc-form-label">NIK / No. Dokumen (Non-TIN)</label><input type="text" class="form-control" name="lawan_no_dokumen" id="fk_nodok"></div>
                        <div class="col-md-4 form-group"><label class="acc-form-label">Email Pembeli</label><input type="email" class="form-control" name="lawan_email" id="fk_email"></div>
                        <div class="col-md-3 form-group"><label class="acc-form-label">AddInfo (Kode 07/08)</label><input type="text" class="form-control" name="add_info" id="fk_addinfo" placeholder="Kode Keterangan"></div>
                        <div class="col-md-3 form-group"><label class="acc-form-label">FacilityStamp (Kode 07/08)</label><input type="text" class="form-control" name="facility_stamp" id="fk_facstamp" placeholder="Kode Cap Fasilitas"></div>
                        <div class="col-md-6 form-group"><label class="acc-form-label">No. FP Diganti (Khusus Replacement)</label><input type="text" class="form-control" name="no_fp_diganti" id="fk_diganti" placeholder="Isi jika Opsi = Replacement"></div>
                        <div class="col-md-12 form-group"><label class="acc-form-label">Alamat Pajak Pembeli</label><input type="text" class="form-control" name="lawan_alamat" id="fk_alamat"></div>
                    </div>
                    <div id="fkMarketingDocsBox" class="alert alert-success py-2 px-3 mb-2" style="display:none;font-size:12.5px;"></div>
                    <h6 class="acc-section-title mt-1">Rincian Item GoodService (XML)</h6>
                    <div class="table-responsive border rounded" style="max-height:200px;overflow:auto;">
                        <table class="acc-table">
                            <thead><tr><th>Opt</th><th>Kode</th><th>Nama Barang/Jasa</th><th class="text-right">Qty</th><th class="text-right">TaxBase</th><th class="text-right">OtherTaxBase</th><th class="text-right">VAT</th></tr></thead>
                            <tbody id="tbodyFkItems"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn-acc-primary"><i class="fas fa-save"></i> Simpan &amp; Sinkronkan ke Master Customer</button></div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function getSelectedIds() {
        var ids = [];
        $('.fk-chk:checked').each(function() { ids.push($(this).val()); });
        return ids;
    }

    function loadList() {
        var m = $('#fltFkMasa').val(), y = $('#fltFkTahun').val();
        $('#btnExportFkXls').attr('href', baseUrl + 'acc_pajak_keluaran/export_excel?masa=' + m + '&tahun=' + y);
        $.getJSON(baseUrl + 'acc_pajak_keluaran/ajax_list', { masa: m, tahun: y, kode_trx: $('#fltFkKode').val(), status: $('#fltFkStatus').val() }, function(res) {
            if (res.status !== 'success') return;
            var s = res.data.stats;
            $('#kpiFkCnt').text(s.cnt); $('#kpiFkDpp').text('Rp ' + fmtNum(s.dpp));
            $('#kpiFkPpn').text('Rp ' + fmtNum(s.ppn_sendiri)); $('#kpiFkPem').text('Rp ' + fmtNum(s.ppn_pemungut));
            var rows = res.data.rows || [];
            if (!rows.length) { $('#tbodyFk').html('<tr><td colspan="11" class="text-center py-4 text-muted">Belum ada Faktur Pajak Keluaran pada masa ini. Klik <strong>Tarik Invoice Posted</strong>.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var badge = r.status_coretax === 'APPROVED' || r.status_coretax === 'EXPORTED' ? 'acc-badge-open' : (r.status_coretax === 'CANCELLED' ? 'acc-badge-locked' : 'acc-badge-closed');
                var npwpLen = String(r.lawan_npwp || '').replace(/\D+/g, '').length;
                var npwpWarn = (r.lawan_jenis_id === 'TIN' && npwpLen < 15) ? '<span class="text-danger small d-block"><i class="fas fa-exclamation-triangle"></i> NPWP kosong/pendek</span>' : '<small class="text-muted acc-code d-block">' + esc(r.lawan_npwp || r.lawan_no_dokumen || '-') + '</small>';
                var mDocs = r.marketing_fp_docs || [];
                var docHtml = '<span class="text-muted small">-</span>';
                if (mDocs.length) {
                    docHtml = mDocs.map(function(d, idx) {
                        var lbl = d.ket ? d.ket : (mDocs.length > 1 ? ('Faktur #' + (idx + 1)) : 'Lihat FP');
                        return '<a href="' + esc(d.url) + '" target="_blank" rel="noopener" class="badge badge-success px-2 py-1 mr-1 mb-1" title="Buka Faktur Pajak dari Marketing"><i class="fas fa-file-pdf mr-1"></i>' + esc(lbl) + '</a>';
                    }).join('');
                }
                html += '<tr>' +
                    '<td class="text-center"><input type="checkbox" class="fk-chk" value="' + r.id + '"' + (r.status_coretax !== 'CANCELLED' ? ' checked' : ' disabled') + '></td>' +
                    '<td>' + esc(r.tgl_faktur) + '</td>' +
                    '<td class="acc-code font-weight-bold">' + esc(r.kode_trx) + '</td>' +
                    '<td class="acc-code">' + esc(r.no_dokumen_sumber) + (r.no_faktur_pajak ? '<small class="d-block text-muted">' + esc(r.no_faktur_pajak) + '</small>' : '') + (r.po_no ? '<small class="d-block text-info">PO: ' + esc(r.po_no) + '</small>' : '') + '</td>' +
                    '<td><strong>' + esc(r.lawan_nama) + '</strong>' + npwpWarn + '</td>' +
                    '<td class="text-center">' + docHtml + '</td>' +
                    '<td class="acc-num">Rp ' + fmtNum(r.dpp_idr) + '</td>' +
                    '<td class="acc-num">Rp ' + fmtNum(r.dpp_nilai_lain_idr) + '</td>' +
                    '<td class="acc-num font-weight-bold text-danger">Rp ' + fmtNum(r.ppn_idr) + '</td>' +
                    '<td class="text-center"><span class="acc-badge ' + badge + '">' + esc(r.status_coretax) + '</span></td>' +
                    '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-primary btn-edit-fk" data-id="' + r.id + '"><i class="fas fa-edit"></i></button></td></tr>';
            });
            $('#tbodyFk').html(html);
        });
    }

    $('#chkAllFk').on('change', function() { $('.fk-chk:not(:disabled)').prop('checked', $(this).is(':checked')); });

    $('#btnSyncFk').on('click', function() {
        $.post(baseUrl + 'acc_pajak_keluaran/ajax_sync', { masa: $('#fltFkMasa').val(), tahun: $('#fltFkTahun').val() }, function(res) {
            if (res.status === 'success') { Swal.fire('Sinkronisasi Selesai', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $(document).on('click', '.btn-edit-fk', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_pajak_keluaran/ajax_detail/' + id, function(res) {
            if (res.status !== 'success') return;
            var f = res.data;
            $('#fk_id').val(f.id); $('#fk_kode').val(f.kode_trx); $('#fk_opsi').val(f.opsi_faktur || 'Normal');
            $('#fk_nofp').val(f.no_faktur_pajak || ''); $('#fk_status').val(f.status_coretax);
            $('#fk_jid').val(f.lawan_jenis_id || 'TIN'); $('#fk_npwp').val(f.lawan_npwp || '');
            $('#fk_nitku').val(f.lawan_nitku || ''); $('#fk_nodok').val(f.lawan_no_dokumen || '');
            $('#fk_email').val(f.lawan_email || ''); $('#fk_addinfo').val(f.add_info || '');
            $('#fk_facstamp').val(f.facility_stamp || ''); $('#fk_diganti').val(f.no_fp_diganti || '');
            $('#fk_alamat').val(f.lawan_alamat || '');
            var mDocs = f.marketing_fp_docs || [];
            if (mDocs.length) {
                var dLinks = mDocs.map(function(d, idx) {
                    var lbl = d.ket ? d.ket : ('Faktur Pajak #' + (idx + 1));
                    return '<a href="' + esc(d.url) + '" target="_blank" rel="noopener" class="btn btn-xs btn-success mr-1"><i class="fas fa-external-link-alt mr-1"></i>' + esc(lbl) + '</a>';
                }).join('');
                $('#fkMarketingDocsBox').html('<strong><i class="fas fa-check-circle mr-1"></i>Dokumen Faktur Pajak (Upload Marketing' + (f.po_no ? ' &bull; PO ' + esc(f.po_no) : '') + '):</strong> <span class="ml-1">' + dLinks + '</span>').show();
            } else {
                $('#fkMarketingDocsBox').hide().empty();
            }
            var h = '';
            (f.items || []).forEach(function(it) {
                h += '<tr><td>' + esc(it.opt) + '</td><td class="acc-code">' + esc(it.code) + '</td><td>' + esc(it.name) + '</td><td class="acc-num">' + fmtNum(it.qty) + '</td><td class="acc-num">' + fmtNum(it.tax_base) + '</td><td class="acc-num">' + fmtNum(it.other_tax_base) + '</td><td class="acc-num">' + fmtNum(it.vat) + '</td></tr>';
            });
            $('#tbodyFkItems').html(h || '<tr><td colspan="7" class="text-center text-muted">Tidak ada rincian baris.</td></tr>');
            $('#modalEditFk').modal('show');
        });
    });

    $('#formEditFk').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_pajak_keluaran/ajax_save', $(this).serialize(), function(res) {
            if (res.status === 'success') { $('#modalEditFk').modal('hide'); Swal.fire('Tersimpan', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $('#btnValXml').on('click', function() {
        $.post(baseUrl + 'acc_pajak_keluaran/ajax_validate_xml', { ids: getSelectedIds(), masa: $('#fltFkMasa').val(), tahun: $('#fltFkTahun').val() }, function(res) {
            if (res.status === 'success') Swal.fire('Validasi Lolos', res.msg, 'success');
            else Swal.fire('Perlu Dilengkapi Sebelum Upload Coretax', res.msg, 'warning');
        }, 'json');
    });

    $('#btnExportXml').on('click', function() {
        var ids = getSelectedIds();
        var m = $('#fltFkMasa').val(), y = $('#fltFkTahun').val();
        $.post(baseUrl + 'acc_pajak_keluaran/ajax_validate_xml', { ids: ids, masa: m, tahun: y }, function(res) {
            if (res.status === 'success') {
                window.location.href = baseUrl + 'acc_pajak_keluaran/export_coretax_xml?masa=' + m + '&tahun=' + y + '&ids=' + encodeURIComponent(ids.join(','));
                setTimeout(loadList, 1200);
            } else {
                Swal.fire('Validasi Coretax Gagal', res.msg, 'error');
            }
        }, 'json');
    });

    $('#btnFilterFk').on('click', loadList);
    loadList();
});
</script>
