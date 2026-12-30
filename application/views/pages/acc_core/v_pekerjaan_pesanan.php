<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-tools"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-tools"></i></div>
            <div>
                <h3 class="acc-topbar-title">Pekerjaan Pesanan (Job Costing / Kitting)</h3>
                <div class="acc-topbar-sub">Persediaan &raquo; Pekerjaan Pesanan &bull; Gabungkan Bahan Baku + Jasa/Biaya menjadi Barang Jadi atau Beban Proyek</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-primary" id="btnNewJob"><i class="fas fa-plus"></i> Pekerjaan Baru</button>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead><tr><th>No. Pekerjaan</th><th>Tanggal</th><th>Deskripsi</th><th>Gudang</th><th class="text-right">Bahan Baku</th><th class="text-right">Biaya Lain</th><th class="text-right">Total Biaya</th><th>Hasil / Status</th><th class="text-center">Aksi</th></tr></thead>
                <tbody id="tbodyJob"></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Pekerjaan Baru -->
<div class="modal fade" id="modalJob" tabindex="-1"><div class="modal-dialog modal-xl"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title">Pekerjaan Pesanan Baru</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formJob"><div class="modal-body">
        <div class="form-row">
            <div class="form-group col-md-5"><label class="acc-form-label">Deskripsi Pekerjaan / Kitting *</label><input class="form-control" name="deskripsi" placeholder="Perakitan Paket Alat Lab / Kitting..." required></div>
            <div class="form-group col-md-2"><label class="acc-form-label">Tanggal</label><input type="date" class="form-control" name="tgl_pekerjaan" value="<?= date('Y-m-d') ?>"></div>
            <div class="form-group col-md-2"><label class="acc-form-label">Gudang</label><select class="form-control" name="id_gudang"><?php foreach ($gudang_list as $g): ?><option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-md-3"><label class="acc-form-label">Akun WIP / Persediaan Dalam Proses</label><select class="form-control" name="id_coa_wip"><?php foreach ($coa_options as $c): ?><option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="d-flex justify-content-between mb-1"><strong class="small">1. Bahan Baku / Komponen</strong><button type="button" class="btn btn-xs btn-outline-primary" id="btnAddMat"><i class="fas fa-plus"></i> Tambah Bahan</button></div>
        <table class="acc-table border rounded mb-3"><thead><tr><th>Barang</th><th style="width:95px;">Qty</th><th class="text-right" style="width:155px;">HPP/Unit (IDR)</th><th style="width:36px;"></th></tr></thead><tbody id="tbodyJobMat"></tbody></table>
        <div class="d-flex justify-content-between mb-1"><strong class="small">2. Tambahan Biaya / Jasa (Opsional)</strong><button type="button" class="btn btn-xs btn-outline-secondary" id="btnAddExp"><i class="fas fa-plus"></i> Tambah Biaya</button></div>
        <table class="acc-table border rounded"><thead><tr><th>Akun Lawan (Kredit)</th><th>Uraian Biaya</th><th class="text-right" style="width:155px;">Nominal (IDR)</th><th style="width:36px;"></th></tr></thead><tbody id="tbodyJobExp"></tbody></table>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-save"></i> Mulai Pekerjaan Pesanan</button></div></form>
</div></div></div>

<!-- Modal Penyelesaian Pesanan -->
<div class="modal fade" id="modalFinishJob" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title">Penyelesaian Pekerjaan Pesanan</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formFinishJob"><input type="hidden" id="fin_job_id" value="0"><div class="modal-body">
        <div class="form-row">
            <div class="form-group col-6"><label class="acc-form-label">Tgl Penyelesaian</label><input type="date" class="form-control" name="tgl_selesai" value="<?= date('Y-m-d') ?>"></div>
            <div class="form-group col-6"><label class="acc-form-label">Selesaikan Menjadi</label><select class="form-control" name="tipe_selesai" id="fin_tipe"><option value="BARANG">Barang Jadi (Masuk Stok)</option><option value="AKUN">Beban / Akun HPP</option></select></div>
        </div>
        <div id="finBarangWrap">
            <div class="form-group"><label class="acc-form-label">Barang Hasil / Paket Jadi</label><select class="form-control" name="id_barang_hasil"><?php foreach ($barang_list as $b): ?><option value="<?= (int) $b->id_barang ?>"><?= htmlspecialchars($b->kode_barang . ' - ' . $b->nama_barang) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label class="acc-form-label">Qty Hasil</label><input type="number" step="0.01" class="form-control" name="qty_hasil" value="1"></div>
        </div>
        <div id="finAkunWrap" style="display:none;">
            <div class="form-group"><label class="acc-form-label">Akun Tujuan (Debit)</label><select class="form-control" name="id_coa_tujuan"><?php foreach ($coa_options as $c): ?><option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option><?php endforeach; ?></select></div>
        </div>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-success btn-sm"><i class="fas fa-check-circle"></i> Selesaikan &amp; Posting HPP</button></div></form>
</div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var brgs = <?= json_encode(array_map(function($b){ return ['id'=>(int)$b->id_barang,'txt'=>$b->kode_barang.' - '.$b->nama_barang,'cost'=>(float)($b->avg_cost_idr?:$b->harga_beli_terakhir?:0)]; }, $barang_list)) ?>;
    var coas = <?= json_encode(array_map(function($c){ return ['id'=>(int)$c->id,'txt'=>$c->kode_akun.' - '.$c->nama_akun]; }, $coa_options)) ?>;
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function addMat() {
        var o = '<option value="">-- Pilih Bahan --</option>'; brgs.forEach(function(b){ o += '<option value="'+b.id+'" data-cost="'+b.cost+'">'+esc(b.txt)+'</option>'; });
        $('#tbodyJobMat').append('<tr><td><select class="form-control form-control-sm jm-brg" name="mat_id_barang[]">'+o+'</select></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right" name="mat_qty[]" value="1"></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right jm-cost" name="mat_cost[]" value="0"></td><td><button type="button" class="btn btn-sm btn-outline-danger" onclick="$(this).closest(\'tr\').remove()">&times;</button></td></tr>');
    }
    function addExp() {
        var o = '<option value="">-- Pilih Akun --</option>'; coas.forEach(function(c){ o += '<option value="'+c.id+'">'+esc(c.txt)+'</option>'; });
        $('#tbodyJobExp').append('<tr><td><select class="form-control form-control-sm" name="exp_id_coa[]">'+o+'</select></td><td><input class="form-control form-control-sm" name="exp_uraian[]" placeholder="Jasa perakitan / kalibrasi"></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right" name="exp_nominal[]" value="0"></td><td><button type="button" class="btn btn-sm btn-outline-danger" onclick="$(this).closest(\'tr\').remove()">&times;</button></td></tr>');
    }
    $(document).on('change', '.jm-brg', function(){ var c = $(this).find(':selected').data('cost'); if (c) $(this).closest('tr').find('.jm-cost').val(c); });

    function loadList() {
        $.getJSON(baseUrl + 'acc_pekerjaan_pesanan/ajax_list', function(res) {
            var rows = (res && res.data) ? res.data : [], h = '';
            rows.forEach(function(r) {
                var st = r.status === 'SELESAI'
                    ? '<span class="acc-badge acc-badge-open">SELESAI</span><div class="small text-muted">' + esc(r.nama_hasil || r.tipe_selesai || '') + ' (' + r.qty_hasil + ')</div>'
                    : '<span class="acc-badge acc-badge-closed">PROSES</span>';
                var act = r.status !== 'SELESAI' ? '<button class="btn btn-xs btn-success btn-fin-job" data-id="'+r.id+'"><i class="fas fa-check mr-1"></i>Selesaikan</button>' : '<small class="text-muted">HPP/u Rp ' + fmtNum(r.hpp_unit_hasil) + '</small>';
                h += '<tr><td class="acc-code font-weight-bold">'+esc(r.no_pekerjaan)+'</td><td>'+esc(r.tgl_pekerjaan)+'</td><td class="font-weight-semibold">'+esc(r.deskripsi)+'</td><td>'+esc(r.nama_gudang||'-')+'</td><td class="acc-num">Rp '+fmtNum(r.total_bahan_idr)+'</td><td class="acc-num">Rp '+fmtNum(r.total_beban_idr)+'</td><td class="acc-num font-weight-bold">Rp '+fmtNum(r.total_biaya_idr)+'</td><td>'+st+'</td><td class="text-center">'+act+'</td></tr>';
            });
            $('#tbodyJob').html(h || '<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada pekerjaan pesanan.</td></tr>');
        });
    }
    $('#btnNewJob').on('click', function(){ $('#formJob')[0].reset(); $('#tbodyJobMat').empty(); $('#tbodyJobExp').empty(); addMat(); $('#modalJob').modal('show'); });
    $('#btnAddMat').on('click', addMat); $('#btnAddExp').on('click', addExp);
    $('#formJob').on('submit', function(e){
        e.preventDefault();
        $.post(baseUrl + 'acc_pekerjaan_pesanan/ajax_create', $(this).serialize(), function(res){
            if (res.status==='success') { $('#modalJob').modal('hide'); Swal.fire('Berhasil', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $('#fin_tipe').on('change', function(){ var isB = $(this).val()==='BARANG'; $('#finBarangWrap').toggle(isB); $('#finAkunWrap').toggle(!isB); });
    $(document).on('click', '.btn-fin-job', function(){ $('#fin_job_id').val($(this).data('id')); $('#modalFinishJob').modal('show'); });
    $('#formFinishJob').on('submit', function(e){
        e.preventDefault();
        $.post(baseUrl + 'acc_pekerjaan_pesanan/ajax_finish/' + $('#fin_job_id').val(), $(this).serialize(), function(res){
            if (res.status==='success') { $('#modalFinishJob').modal('hide'); Swal.fire('Selesai', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    loadList();
});
</script>
