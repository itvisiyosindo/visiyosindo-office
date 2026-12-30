<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-money-check"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-money-check"></i></div>
            <div>
                <h3 class="acc-topbar-title">Giro &amp; Cek Mundur (Post-Dated Cheque)</h3>
                <div class="acc-topbar-sub">Kas &amp; Bank &raquo; Giro &bull; Pantau Bilyet Giro Masuk/Keluar, Jatuh Tempo &amp; Auto-Jurnal Kliring Cair/Tolak</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-primary" id="btnNewGiro"><i class="fas fa-plus"></i> Catat Giro Baru</button>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-filter-bar">
            <select id="fltGrJenis" class="form-control" style="width:140px;"><option value="">Semua Jenis</option><option value="MASUK">Giro Masuk</option><option value="KELUAR">Giro Keluar</option></select>
            <select id="fltGrStatus" class="form-control" style="width:140px;"><option value="">Semua Status</option><option value="OPEN">OPEN (Belum Cair)</option><option value="CAIR">CAIR</option><option value="TOLAK">TOLAK</option></select>
            <input type="date" id="fltGrDari" class="form-control" style="width:140px;" value="<?= htmlspecialchars($default_dari) ?>">
            <input type="date" id="fltGrSampai" class="form-control" style="width:140px;" value="<?= htmlspecialchars($default_sampai) ?>">
            <button type="button" class="btn-acc-navy" id="btnFltGr"><i class="fas fa-search"></i> Tampilkan</button>
        </div>
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead><tr><th>No. Dok</th><th>Jenis</th><th>No. Bilyet Giro</th><th>Pihak Terkait</th><th>Tgl Terima</th><th>Jatuh Tempo</th><th>Bank Tujuan</th><th class="text-right">Nominal (IDR)</th><th class="text-center">Status</th><th class="text-center">Aksi Kliring</th></tr></thead>
                <tbody id="tbodyGiro"></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalGiro" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title" id="modalGiroTitle">Catat Giro / Cek Mundur</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formGiro"><input type="hidden" name="id" id="gr_id" value="0"><div class="modal-body">
        <div class="form-row">
            <div class="form-group col-md-3"><label class="acc-form-label">Jenis Giro *</label><select class="form-control" name="jenis_giro"><option value="MASUK">Giro Masuk (Pelanggan)</option><option value="KELUAR">Giro Keluar (Pemasok)</option></select></div>
            <div class="form-group col-md-4"><label class="acc-form-label">No. Bilyet Giro / Cek *</label><input class="form-control" name="no_giro" placeholder="BG-123456" required></div>
            <div class="form-group col-md-5"><label class="acc-form-label">Nama Bank Penerbit Giro</label><input class="form-control" name="nama_bank_giro" placeholder="BCA / Mandiri / BNI"></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-6"><label class="acc-form-label">Pihak Terkait (Customer / Pemasok) *</label><input class="form-control" name="nama_pihak" required></div>
            <div class="form-group col-md-3"><label class="acc-form-label">Tgl Terima / Terbit *</label><input type="date" class="form-control" name="tgl_terima" value="<?= date('Y-m-d') ?>" required></div>
            <div class="form-group col-md-3"><label class="acc-form-label">Tgl Jatuh Tempo *</label><input type="date" class="form-control" name="tgl_jatuh_tempo" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-4"><label class="acc-form-label">Akun Bank Pencairan *</label><select class="form-control" name="id_coa_bank" required><?php foreach ($bank_coas as $c): ?><option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-md-4"><label class="acc-form-label">Akun Giro Belum Cair (Kliring) *</label><select class="form-control" name="id_coa_kliring" required><?php foreach ($coa_options as $c): ?><option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-md-4"><label class="acc-form-label">Akun Lawan (Piutang / Hutang) *</label><select class="form-control" name="id_coa_lawan" required><?php foreach ($coa_options as $c): ?><option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-3"><label class="acc-form-label">Mata Uang</label><select class="form-control" name="currency_code"><?php foreach ($currencies as $cu): ?><option value="<?= htmlspecialchars($cu->kode) ?>"><?= htmlspecialchars($cu->kode) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-md-3"><label class="acc-form-label">Kurs</label><input type="number" step="0.01" class="form-control" name="kurs" value="1"></div>
            <div class="form-group col-md-6"><label class="acc-form-label">Nominal *</label><input type="number" step="0.01" class="form-control" name="nominal_orig" required></div>
        </div>
        <div class="form-group mb-0"><label class="acc-form-label">Keterangan</label><input class="form-control" name="keterangan" placeholder="Pelunasan invoice / tagihan..."></div>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-save"></i> Simpan &amp; Jurnal Giro</button></div></form>
</div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }
    function loadList() {
        $.getJSON(baseUrl + 'acc_giro/ajax_list', { jenis_giro: $('#fltGrJenis').val(), status: $('#fltGrStatus').val(), tgl_dari: $('#fltGrDari').val(), tgl_sampai: $('#fltGrSampai').val() }, function(res) {
            var rows = (res && res.data) ? res.data : [], h = '';
            rows.forEach(function(r) {
                var bdg = r.status === 'CAIR' ? 'acc-badge-open' : (r.status === 'TOLAK' ? 'acc-badge-locked' : 'acc-badge-closed');
                var act = r.status === 'OPEN'
                    ? '<button class="btn btn-xs btn-outline-primary btn-edit-giro mr-1" data-row=\'' + esc(JSON.stringify(r)) + '\' title="Edit / Revisi Giro"><i class="fas fa-edit"></i></button><button class="btn btn-xs btn-success btn-settle mr-1" data-id="'+r.id+'" data-act="CAIR" title="Cairkan Giro"><i class="fas fa-check"></i> Cair</button><button class="btn btn-xs btn-danger btn-settle" data-id="'+r.id+'" data-act="TOLAK" title="Tolak Giro"><i class="fas fa-ban"></i> Tolak</button>'
                    : '<small class="text-muted">' + esc(r.tgl_cair || '-') + '</small>';
                h += '<tr><td class="acc-code font-weight-bold">' + esc(r.no_dokumen) + '</td><td><span class="badge ' + (r.jenis_giro === 'MASUK' ? 'badge-success' : 'badge-warning') + '">' + esc(r.jenis_giro) + '</span></td><td class="acc-code">' + esc(r.no_giro) + '<div class="small text-muted">' + esc(r.nama_bank_giro || '') + '</div></td><td>' + esc(r.nama_pihak) + '</td><td>' + esc(r.tgl_terima) + '</td><td class="font-weight-bold">' + esc(r.tgl_jatuh_tempo) + '</td><td class="small">' + esc((r.kode_bank || '') + ' ' + (r.nama_bank_coa || '')) + '</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(r.nominal_idr) + '</td><td class="text-center"><span class="acc-badge ' + bdg + '">' + esc(r.status) + '</span></td><td class="text-center">' + act + '</td></tr>';
            });
            $('#tbodyGiro').html(h || '<tr><td colspan="10" class="text-center py-4 text-muted">Belum ada data giro / cek mundur.</td></tr>');
        });
    }
    $('#btnNewGiro').on('click', function(){ $('#formGiro')[0].reset(); $('#gr_id').val('0'); $('#modalGiroTitle').text('Catat Giro / Cek Mundur'); $('#modalGiro').modal('show'); });
    $(document).on('click', '.btn-edit-giro', function(){
        var r = JSON.parse($(this).attr('data-row') || '{}');
        $('#gr_id').val(r.id || 0);
        $('#formGiro select[name="jenis_giro"]').val(r.jenis_giro || 'MASUK');
        $('#formGiro input[name="no_giro"]').val(r.no_giro || '');
        $('#formGiro input[name="nama_bank_giro"]').val(r.nama_bank_giro || '');
        $('#formGiro input[name="nama_pihak"]').val(r.nama_pihak || '');
        $('#formGiro input[name="tgl_terima"]').val(r.tgl_terima || '');
        $('#formGiro input[name="tgl_jatuh_tempo"]').val(r.tgl_jatuh_tempo || '');
        $('#formGiro select[name="id_coa_bank"]').val(r.id_coa_bank || '');
        $('#formGiro select[name="id_coa_kliring"]').val(r.id_coa_kliring || '');
        $('#formGiro select[name="id_coa_lawan"]').val(r.id_coa_lawan || '');
        $('#formGiro select[name="currency_code"]').val(r.currency_code || 'IDR');
        $('#formGiro input[name="kurs"]').val(r.kurs || 1);
        $('#formGiro input[name="nominal_orig"]').val(r.nominal_orig || 0);
        $('#formGiro input[name="keterangan"]').val(r.keterangan || '');
        $('#modalGiroTitle').text('Revisi Giro: ' + (r.no_dokumen || ''));
        $('#modalGiro').modal('show');
    });
    $('#btnFltGr').on('click', loadList);
    $('#formGiro').on('submit', function(e){
        e.preventDefault();
        $.post(baseUrl + 'acc_giro/ajax_save', $(this).serialize(), function(res){
            if (res.status === 'success') { $('#modalGiro').modal('hide'); Swal.fire('Tercatat', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $(document).on('click', '.btn-settle', function(){
        var id = $(this).data('id'), act = $(this).data('act');
        Swal.fire({ title: act === 'CAIR' ? 'Cairkan Giro ke Bank?' : 'Tolak / Batalkan Giro?', html: '<input type="date" id="swGrDate" class="swal2-input" value="<?= date('Y-m-d') ?>"><input id="swGrNote" class="swal2-input" placeholder="Catatan / alasan">', showCancelButton: true }).then(function(r){
            if (r.isConfirmed || r.value) {
                $.post(baseUrl + 'acc_giro/ajax_settle/' + id, { action: act, tgl_cair: $('#swGrDate').val() || '<?= date('Y-m-d') ?>', alasan: $('#swGrNote').val() || '' }, function(res){
                    if (res.status === 'success') { Swal.fire('Selesai', res.msg, 'success'); loadList(); } else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });
    loadList();
});
</script>
