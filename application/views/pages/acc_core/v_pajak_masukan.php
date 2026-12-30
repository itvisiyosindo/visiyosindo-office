<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-file-import"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-file-import"></i></div>
            <div>
                <h3 class="acc-topbar-title">Faktur Pajak Masukan (Pembelian Lokal &amp; PIB Impor)</h3>
                <div class="acc-topbar-sub">Perpajakan (Coretax) &raquo; Pajak Masukan &bull; Sinkron AP Bill &amp; PIB Impor (Landed Cost) + Kontrol Dapat Dikreditkan</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-navy" id="btnSyncPm"><i class="fas fa-sync-alt"></i> Tarik AP Bill &amp; PIB Impor</button>
            <button type="button" class="btn-acc-outline" id="btnAddPm"><i class="fas fa-plus"></i> Input Manual</button>
            <a href="<?= base_url('acc_pajak_masukan/export_excel') ?>" id="btnExportPmXls" class="btn-acc-success"><i class="fas fa-file-excel"></i> Export Excel</a>
        </div>
    </div>

    <div class="acc-kpi-strip">
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">PPN Masukan Lokal</div><div class="acc-kpi-mini-val" style="font-size:14px;" id="kpiPmLokal">Rp 0</div></div><i class="fas fa-store text-muted"></i></div>
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">PPN Masukan PIB Impor</div><div class="acc-kpi-mini-val text-info" style="font-size:14px;" id="kpiPmImpor">Rp 0</div></div><i class="fas fa-ship text-info"></i></div>
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Total Dapat Dikreditkan</div><div class="acc-kpi-mini-val text-success" style="font-size:14px;" id="kpiPmKredit">Rp 0</div></div><i class="fas fa-check-circle text-success"></i></div>
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Tidak Dikreditkan</div><div class="acc-kpi-mini-val text-warning" style="font-size:14px;" id="kpiPmNon">Rp 0</div></div><i class="fas fa-ban text-warning"></i></div>
    </div>

    <div class="acc-card">
        <div class="acc-filter-bar">
            <div style="width:145px;">
                <select id="fltPmMasa" class="form-control"><?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $m === $default_masa ? 'selected' : '' ?>>Masa <?= sprintf('%02d', $m) ?> (<?= date('M', mktime(0, 0, 0, $m, 1)) ?>)</option><?php endfor; ?></select>
            </div>
            <div style="width:100px;"><input type="number" id="fltPmTahun" class="form-control" value="<?= $default_tahun ?>"></div>
            <button type="button" class="btn-acc-navy" id="btnFilterPm"><i class="fas fa-search"></i> Tampilkan</button>
        </div>

        <div class="acc-card-body p-0">
            <div class="acc-table-wrap">
                <table class="acc-table">
                    <thead><tr><th>Tgl Faktur / PIB</th><th>Sumber</th><th>No. Dokumen / PIB</th><th>Penjual / Bea Cukai</th><th class="text-right">DPP (IDR)</th><th class="text-right">PPN Masukan</th><th class="text-center">Dikreditkan?</th><th class="text-center">Aksi</th></tr></thead>
                    <tbody id="tbodyPm"><tr><td colspan="8" class="text-center py-4 text-muted">Memuat pajak masukan...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Manual Input PM -->
<div class="modal fade" id="modalPm" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header bg-dark text-white"><h5 class="modal-title" id="modalPmTitle">Input Faktur Pajak Masukan / PIB</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
        <form id="formPm">
            <input type="hidden" name="id" id="pm_id" value="0">
            <div class="modal-body">
                <div class="row">
                    <div class="col-6 form-group"><label class="acc-form-label">Sumber</label><select class="form-control" name="sumber_modul"><option value="MANUAL">Pembelian Lokal</option><option value="PIB_IMPOR">PIB Impor</option></select></div>
                    <div class="col-6 form-group"><label class="acc-form-label">Tanggal</label><input type="date" class="form-control" name="tgl_faktur" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="col-6 form-group"><label class="acc-form-label">No. Faktur Pajak / NTPN PIB</label><input type="text" class="form-control" name="no_faktur_pajak" required></div>
                    <div class="col-6 form-group"><label class="acc-form-label">No. Invoice / PIB</label><input type="text" class="form-control" name="no_dokumen_sumber"></div>
                    <div class="col-8 form-group"><label class="acc-form-label">Nama Penjual / PKP</label><input type="text" class="form-control" name="lawan_nama" required></div>
                    <div class="col-4 form-group"><label class="acc-form-label">NPWP Penjual</label><input type="text" class="form-control" name="lawan_npwp"></div>
                    <div class="col-6 form-group"><label class="acc-form-label">DPP (IDR)</label><input type="number" step="0.01" class="form-control text-right" name="dpp_idr" required></div>
                    <div class="col-6 form-group"><label class="acc-form-label">PPN Masukan (IDR)</label><input type="number" step="0.01" class="form-control text-right" name="ppn_idr" required></div>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn-acc-primary">Simpan Pajak Masukan</button></div>
        </form>
    </div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function loadList() {
        var m = $('#fltPmMasa').val(), y = $('#fltPmTahun').val();
        $('#btnExportPmXls').attr('href', baseUrl + 'acc_pajak_masukan/export_excel?masa=' + m + '&tahun=' + y);
        $.getJSON(baseUrl + 'acc_pajak_masukan/ajax_list', { masa: m, tahun: y }, function(res) {
            if (res.status !== 'success') return;
            var s = res.data.stats;
            $('#kpiPmLokal').text('Rp ' + fmtNum(s.lokal)); $('#kpiPmImpor').text('Rp ' + fmtNum(s.impor));
            $('#kpiPmKredit').text('Rp ' + fmtNum(s.kredit)); $('#kpiPmNon').text('Rp ' + fmtNum(s.non_kredit));
            var rows = res.data.rows || [];
            if (!rows.length) { $('#tbodyPm').html('<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada Faktur Pajak Masukan pada masa ini. Klik <strong>Tarik AP Bill &amp; PIB Impor</strong>.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var isCan = r.status_coretax === 'CANCELLED';
                var krBtn = '<button type="button" class="btn btn-xs ' + (r.is_dikreditkan == 1 ? 'btn-success' : 'btn-outline-secondary') + ' btn-toggle-kr" data-id="' + r.id + '">' + (r.is_dikreditkan == 1 ? 'Dapat Dikreditkan' : 'Tidak Dikreditkan') + '</button>';
                var delBtn = !isCan
                    ? '<button type="button" class="btn btn-sm btn-outline-primary mr-1 btn-edit-pm" data-row=\'' + esc(JSON.stringify(r)) + '\' title="Edit"><i class="fas fa-edit"></i></button><button type="button" class="btn btn-sm btn-outline-danger btn-del-pm" data-id="' + r.id + '"><i class="fas fa-trash"></i></button>'
                    : '<span class="acc-badge acc-badge-locked">CANCELLED</span>';
                html += '<tr class="' + (isCan ? 'text-muted' : '') + '"><td>' + esc(r.tgl_faktur) + '</td><td><span class="acc-badge acc-badge-system">' + esc(r.sumber_modul) + '</span></td><td class="acc-code">' + esc(r.no_faktur_pajak || r.no_dokumen_sumber) + '</td><td>' + esc(r.lawan_nama) + '</td><td class="acc-num">Rp ' + fmtNum(r.dpp_idr) + '</td><td class="acc-num font-weight-bold text-primary">Rp ' + fmtNum(r.ppn_idr) + '</td><td class="text-center">' + krBtn + '</td><td class="text-center">' + delBtn + '</td></tr>';
            });
            $('#tbodyPm').html(html);
        });
    }

    $('#btnSyncPm').on('click', function() {
        $.post(baseUrl + 'acc_pajak_masukan/ajax_sync', { masa: $('#fltPmMasa').val(), tahun: $('#fltPmTahun').val() }, function(res) {
            if (res.status === 'success') { Swal.fire('Selesai', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $('#btnAddPm').on('click', function() { $('#formPm')[0].reset(); $('#pm_id').val('0'); $('#modalPmTitle').text('Input Faktur Pajak Masukan / PIB'); $('#modalPm').modal('show'); });
    $(document).on('click', '.btn-edit-pm', function() {
        var r = JSON.parse($(this).attr('data-row') || '{}');
        $('#pm_id').val(r.id || 0);
        $('#formPm select[name="sumber_modul"]').val(r.sumber_modul === 'PIB_IMPOR' ? 'PIB_IMPOR' : 'MANUAL');
        $('#formPm input[name="tgl_faktur"]').val(r.tgl_faktur || '');
        $('#formPm input[name="no_faktur_pajak"]').val(r.no_faktur_pajak || '');
        $('#formPm input[name="no_dokumen_sumber"]').val(r.no_dokumen_sumber || '');
        $('#formPm input[name="lawan_nama"]').val(r.lawan_nama || '');
        $('#formPm input[name="lawan_npwp"]').val(r.lawan_npwp || '');
        $('#formPm input[name="dpp_idr"]').val(r.dpp_idr || 0);
        $('#formPm input[name="ppn_idr"]').val(r.ppn_idr || 0);
        $('#modalPmTitle').text('Edit Faktur Pajak Masukan');
        $('#modalPm').modal('show');
    });
    $('#formPm').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_pajak_masukan/ajax_save', $(this).serialize(), function(res) {
            if (res.status === 'success') { $('#modalPm').modal('hide'); Swal.fire('Berhasil', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $(document).on('click', '.btn-toggle-kr', function() {
        $.post(baseUrl + 'acc_pajak_masukan/ajax_toggle_kredit/' + $(this).data('id'), {}, function() { loadList(); }, 'json');
    });
    $(document).on('click', '.btn-del-pm', function() {
        var id = $(this).data('id');
        $.post(baseUrl + 'acc_pajak_masukan/ajax_delete/' + id, {}, function() { loadList(); }, 'json');
    });
    $('#btnFilterPm').on('click', loadList);
    loadList();
});
</script>
