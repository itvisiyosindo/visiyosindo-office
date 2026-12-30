<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-redo-alt"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-redo-alt"></i></div>
            <div>
                <h3 class="acc-topbar-title">Transaksi Berulang &amp; Favorit</h3>
                <div class="acc-topbar-sub">Perusahaan &raquo; Transaksi Berulang &bull; Simpan Template Jurnal Rutin &amp; Eksekusi 1-Klik ke Buku Besar</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-primary" id="btnNewRec"><i class="fas fa-plus"></i> Template Baru</button>
        </div>
    </div>

    <div class="acc-card mb-3">
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead><tr><th>Nama Template</th><th>Frekuensi</th><th>Cabang / Proyek</th><th>Jadwal Berikutnya</th><th>Terakhir Jalan</th><th class="text-right">Total Nilai</th><th class="text-center">Eksekusi</th><th class="text-center">Aksi</th></tr></thead>
                <tbody id="tbodyRecList"><tr><td colspan="8" class="text-center py-4 text-muted">Memuat template...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalRec" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header acc-modal-header"><h5 class="modal-title">Template Transaksi Berulang</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <form id="formRec">
            <input type="hidden" name="id" id="rec_id" value="0">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-5"><label class="acc-form-label">Nama Template *</label><input class="form-control" name="nama_template" id="rec_nama" placeholder="Contoh: Amortisasi Sewa Kantor Bulanan" required></div>
                    <div class="form-group col-md-3"><label class="acc-form-label">Frekuensi</label><select class="form-control" name="frekuensi" id="rec_frek"><option value="BULANAN">Bulanan</option><option value="MINGGUAN">Mingguan</option><option value="KUARTALAN">Kuartalan</option><option value="TAHUNAN">Tahunan</option></select></div>
                    <div class="form-group col-md-4"><label class="acc-form-label">Tanggal Mulai</label><input type="date" class="form-control" name="tgl_mulai" id="rec_tgl" value="<?= date('Y-m-d') ?>"></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4"><label class="acc-form-label">Cabang / Divisi</label><select class="form-control" name="id_divisi" id="rec_div"><option value="">-- Pusat --</option><?php foreach ($divisi_list as $dv): ?><option value="<?= (int) $dv->id ?>"><?= htmlspecialchars($dv->nama_divisi) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group col-md-4"><label class="acc-form-label">Proyek</label><select class="form-control" name="id_proyek" id="rec_proy"><option value="">-- Non Proyek --</option><?php foreach ($proyek_list as $pr): ?><option value="<?= (int) $pr->id ?>"><?= htmlspecialchars($pr->kode_proyek . ' - ' . $pr->nama_proyek) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group col-md-4"><label class="acc-form-label">Keterangan</label><input class="form-control" name="keterangan" id="rec_ket"></div>
                </div>
                <div class="d-flex justify-content-between mb-2"><strong class="small">Baris Jurnal Template (Debit = Kredit)</strong><button type="button" class="btn btn-xs btn-outline-primary" id="btnAddRecLine"><i class="fas fa-plus"></i> Tambah Baris</button></div>
                <table class="acc-table border rounded"><thead><tr><th>Akun COA</th><th>Keterangan</th><th class="text-right">Debit</th><th class="text-right">Kredit</th><th></th></tr></thead><tbody id="tbodyRecLines"></tbody></table>
            </div>
            <div class="modal-footer bg-light"><button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-save"></i> Simpan Template</button></div>
        </form>
    </div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var coas = <?= json_encode(array_map(function($c){ return ['id'=>(int)$c->id,'text'=>$c->kode_akun.' - '.$c->nama_akun]; }, $coa_options)) ?>;
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }
    function coaOpts() { var h = '<option value="">-- Pilih Akun --</option>'; coas.forEach(function(c){ h += '<option value="'+c.id+'">'+esc(c.text)+'</option>'; }); return h; }
    function addLine(d) {
        d = d || {};
        var $tr = $('<tr><td><select class="form-control form-control-sm rec-coa" name="line_id_coa[]" required>'+coaOpts()+'</select></td><td><input class="form-control form-control-sm" name="line_keterangan[]" value="'+esc(d.keterangan||'')+'"></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right" name="line_debit[]" value="'+(d.debit_idr||0)+'"></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right" name="line_kredit[]" value="'+(d.kredit_idr||0)+'"></td><td><button type="button" class="btn btn-sm btn-outline-danger btn-rm-rl">&times;</button></td></tr>');
        if (d.id_coa) $tr.find('.rec-coa').val(d.id_coa);
        $('#tbodyRecLines').append($tr);
    }
    function loadList() {
        $.getJSON(baseUrl + 'acc_transaksi_berulang/ajax_list', function(res) {
            var rows = (res && res.data) ? res.data : [], h = '';
            rows.forEach(function(r) {
                h += '<tr><td class="font-weight-semibold">' + esc(r.nama_template) + '<div class="small text-muted">' + esc(r.keterangan || '') + '</div></td><td><span class="badge badge-info">' + esc(r.frekuensi) + '</span></td><td>' + esc((r.nama_divisi || 'Pusat') + (r.nama_proyek ? ' / ' + r.nama_proyek : '')) + '</td><td class="font-weight-bold text-primary">' + esc(r.tgl_berikutnya) + '</td><td>' + esc(r.tgl_terakhir_jalan || '-') + '</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(r.total_idr) + '</td><td class="text-center">' + (r.jumlah_eksekusi || 0) + 'x</td><td class="text-center text-nowrap"><button type="button" class="btn btn-sm btn-outline-primary mr-1 btn-edit-rec" data-rec=\'' + esc(JSON.stringify(r)) + '\' title="Edit Template"><i class="fas fa-edit"></i></button><button class="btn btn-sm btn-success btn-run-rec" data-id="' + r.id + '" data-nama="' + esc(r.nama_template) + '"><i class="fas fa-play mr-1"></i>Jalankan</button></td></tr>';
            });
            $('#tbodyRecList').html(h || '<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada template transaksi berulang.</td></tr>');
        });
    }
    $('#btnNewRec').on('click', function() {
        $('#formRec')[0].reset(); $('#rec_id').val(0); $('#tbodyRecLines').empty(); addLine(); addLine(); $('#modalRec').modal('show');
    });
    $(document).on('click', '.btn-edit-rec', function() {
        var r = JSON.parse($(this).attr('data-rec') || '{}');
        $('#rec_id').val(r.id || 0);
        $('#rec_nama').val(r.nama_template || '');
        $('#rec_frek').val(r.frekuensi || 'BULANAN');
        $('#rec_tgl').val(r.tgl_mulai || r.tgl_berikutnya || '');
        $('#rec_div').val(r.id_divisi || '');
        $('#rec_proy').val(r.id_proyek || '');
        $('#rec_ket').val(r.keterangan || '');
        $('#tbodyRecLines').empty();
        var lines = [];
        try { lines = (JSON.parse(r.payload_json || '{}').lines) || []; } catch (e) {}
        if (lines.length) { lines.forEach(function(ln) { addLine(ln); }); } else { addLine(); addLine(); }
        $('#modalRec').modal('show');
    });
    $('#btnAddRecLine').on('click', function(){ addLine(); });
    $(document).on('click', '.btn-rm-rl', function(){ if ($('#tbodyRecLines tr').length > 2) $(this).closest('tr').remove(); });
    $('#formRec').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_transaksi_berulang/ajax_save', $(this).serialize(), function(res) {
            if (res.status === 'success') { $('#modalRec').modal('hide'); Swal.fire('Tersimpan', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $(document).on('click', '.btn-run-rec', function() {
        var id = $(this).data('id'), nm = $(this).data('nama');
        Swal.fire({ title: 'Eksekusi ' + nm + '?', html: '<input type="date" id="swRecDate" class="swal2-input" value="<?= date('Y-m-d') ?>">', showCancelButton: true, confirmButtonText: 'Posting Jurnal' }).then(function(r) {
            if (r.isConfirmed || r.value) {
                $.post(baseUrl + 'acc_transaksi_berulang/ajax_execute/' + id, { tgl_eksekusi: $('#swRecDate').val() || '<?= date('Y-m-d') ?>' }, function(res) {
                    if (res.status === 'success') { Swal.fire('Diposting', res.msg, 'success'); loadList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });
    loadList();
});
</script>
