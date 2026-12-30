<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-users"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-users"></i></div>
            <div>
                <h3 class="acc-topbar-title">Pelanggan &amp; Kontrol Limit Kredit</h3>
                <div class="acc-topbar-sub">Penjualan &raquo; Pelanggan &bull; Sinkron Master Customer Office + Kategori Harga, NPWP/NITKU &amp; Limit Piutang</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_harga_jual') ?>" class="btn-acc-outline"><i class="fas fa-tags"></i> Daftar Harga Jual</a>
            <button type="button" class="btn-acc-primary" id="btnNewCust"><i class="fas fa-plus"></i> Pelanggan Baru</button>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-filter-bar">
            <input type="text" id="fltCustKw" class="form-control" style="max-width:280px;" placeholder="Cari nama pelanggan / NPWP / kategori...">
            <button type="button" class="btn-acc-navy" id="btnFltCust"><i class="fas fa-search"></i> Cari</button>
        </div>
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead><tr><th>Nama Pelanggan</th><th>Kategori</th><th>Harga</th><th>NPWP / NITKU</th><th class="text-center">Termin</th><th class="text-right">Limit Kredit</th><th class="text-right">Piutang Aktif</th><th class="text-center">Status Kredit</th><th class="text-center">Aksi</th></tr></thead>
                <tbody id="tbodyCust"><tr><td colspan="9" class="text-center py-4 text-muted">Memuat pelanggan...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalCust" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title" id="mdlCustTitle">Pelanggan</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formCust"><input type="hidden" name="id_customer" id="c_id" value="0"><div class="modal-body">
        <div class="form-row">
            <div class="form-group col-md-6"><label class="acc-form-label">Nama Pelanggan / RS *</label><input class="form-control" name="nama_customer" id="c_nama" required></div>
            <div class="form-group col-md-3"><label class="acc-form-label">Kategori Pelanggan</label><select class="form-control" name="kategori_pelanggan" id="c_kat"><option value="RS PEMERINTAH">RS Pemerintah / BLU</option><option value="RS SWASTA">RS Swasta</option><option value="KLINIK / LAB">Klinik / Lab</option><option value="DISTRIBUTOR">Distributor</option><option value="UMUM">Umum</option></select></div>
            <div class="form-group col-md-3"><label class="acc-form-label">Kategori Harga</label><select class="form-control" name="kategori_harga" id="c_hrg"><option value="REGULER">REGULER</option><option value="E-KATALOG">E-KATALOG</option><option value="DISTRIBUTOR">DISTRIBUTOR</option><option value="KHUSUS">KHUSUS</option></select></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-4"><label class="acc-form-label">NPWP 16 Digit</label><input class="form-control" name="npwp_16" id="c_npwp"></div>
            <div class="form-group col-md-4"><label class="acc-form-label">NITKU 22 Digit</label><input class="form-control" name="nitku_22" id="c_nitku"></div>
            <div class="form-group col-md-4"><label class="acc-form-label">Kontak / Telp</label><input class="form-control" name="contact" id="c_telp"></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-4"><label class="acc-form-label">Termin Pembayaran (Hari)</label><input type="number" min="0" class="form-control" name="termin_hari" id="c_term" value="30"></div>
            <div class="form-group col-md-4"><label class="acc-form-label">Limit Kredit Piutang (IDR, 0=Tanpa Batas)</label><input type="number" step="1000" min="0" class="form-control" name="limit_piutang" id="c_lim" value="0"></div>
            <div class="form-group col-md-4"><label class="acc-form-label">Alamat</label><input class="form-control" name="alamat_customer" id="c_alm"></div>
        </div>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-save"></i> Simpan Pelanggan</button></div></form>
</div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>', cache = [];
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }
    function loadList() {
        $.getJSON(baseUrl + 'acc_pelanggan/ajax_list', { keyword: $('#fltCustKw').val() }, function(res) {
            cache = (res && res.data) ? res.data : [];
            var h = '';
            cache.forEach(function(r, i) {
                var st = r.is_over_limit ? '<span class="acc-badge acc-badge-locked">OVER LIMIT</span>' : (Number(r.limit_piutang) > 0 ? '<span class="acc-badge acc-badge-open">AMAN</span>' : '<span class="badge badge-light border text-muted">Bebas</span>');
                h += '<tr><td class="font-weight-semibold">' + esc(r.nama_customer) + '<div class="small text-muted">' + esc(r.alamat_customer || '') + '</div></td><td>' + esc(r.kategori_pelanggan || 'UMUM') + '</td><td><span class="badge badge-info">' + esc(r.kategori_harga || 'REGULER') + '</span></td><td class="small acc-code">' + esc(r.npwp_16 || '-') + '</td><td class="text-center">' + (r.termin_hari || 30) + ' hr</td><td class="acc-num">Rp ' + fmtNum(r.limit_piutang) + '</td><td class="acc-num font-weight-bold text-primary">Rp ' + fmtNum(r.saldo_piutang_idr) + '</td><td class="text-center">' + st + '</td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-edit-c" data-idx="' + i + '"><i class="fas fa-edit"></i></button></td></tr>';
            });
            $('#tbodyCust').html(h || '<tr><td colspan="9" class="text-center py-4 text-muted">Pelanggan tidak ditemukan.</td></tr>');
        });
    }
    $('#btnNewCust').on('click', function(){ $('#formCust')[0].reset(); $('#c_id').val(0); $('#mdlCustTitle').text('Pelanggan Baru'); $('#modalCust').modal('show'); });
    $(document).on('click', '.btn-edit-c', function(){
        var r = cache[Number($(this).data('idx'))]; if (!r) return;
        $('#c_id').val(r.id_customer); $('#c_nama').val(r.nama_customer); $('#c_kat').val(r.kategori_pelanggan || 'UMUM');
        $('#c_hrg').val(r.kategori_harga || 'REGULER'); $('#c_npwp').val(r.npwp_16 || ''); $('#c_nitku').val(r.nitku_22 || '');
        $('#c_telp').val(r.contact || ''); $('#c_term').val(r.termin_hari || 30); $('#c_lim').val(r.limit_piutang || 0); $('#c_alm').val(r.alamat_customer || '');
        $('#mdlCustTitle').text('Edit Pelanggan — ' + r.nama_customer); $('#modalCust').modal('show');
    });
    $('#formCust').on('submit', function(e){
        e.preventDefault();
        $.post(baseUrl + 'acc_pelanggan/ajax_save', $(this).serialize(), function(res){
            if (res.status === 'success') { $('#modalCust').modal('hide'); Swal.fire('Tersimpan', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $('#btnFltCust').on('click', loadList);
    $('#fltCustKw').on('keypress', function(e){ if (e.which === 13) loadList(); });
    loadList();
});
</script>
