<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-tags"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-tags"></i></div>
            <div>
                <h3 class="acc-topbar-title">Penyesuaian Harga Jual &amp; Diskon</h3>
                <div class="acc-topbar-sub">Penjualan &raquo; Kategori Harga &amp; Daftar Harga Jual &bull; Atur Price List per Segmen Pelanggan</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-primary" id="btnNewPrice"><i class="fas fa-plus"></i> Daftar Harga Baru</button>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead><tr><th>Kode</th><th>Nama Daftar Harga</th><th>Kategori Harga</th><th>Berlaku</th><th>Mata Uang</th><th class="text-right">Diskon Default</th><th class="text-center">Jml Item</th><th class="text-center">Aksi</th></tr></thead>
                <tbody id="tbodyPriceList"></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPrice" tabindex="-1"><div class="modal-dialog modal-xl"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title">Penyesuaian Harga Jual</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formPrice"><input type="hidden" name="id" id="hp_id" value="0"><div class="modal-body">
        <div class="form-row">
            <div class="form-group col-md-4"><label class="acc-form-label">Nama Daftar Harga *</label><input class="form-control" name="nama_daftar" id="hp_nama" placeholder="Price List Alkes 2026" required></div>
            <div class="form-group col-md-2"><label class="acc-form-label">Kategori Harga</label><select class="form-control" name="kategori_harga" id="hp_kat"><option value="REGULER">REGULER</option><option value="E-KATALOG">E-KATALOG</option><option value="DISTRIBUTOR">DISTRIBUTOR</option><option value="KHUSUS">KHUSUS</option></select></div>
            <div class="form-group col-md-2"><label class="acc-form-label">Tgl Berlaku</label><input type="date" class="form-control" name="tgl_berlaku" id="hp_tgl" value="<?= date('Y-m-d') ?>"></div>
            <div class="form-group col-md-2"><label class="acc-form-label">Mata Uang</label><select class="form-control" name="currency_code" id="hp_cur"><?php foreach ($currencies as $cu): ?><option value="<?= htmlspecialchars($cu->kode) ?>"><?= htmlspecialchars($cu->kode) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-md-2"><label class="acc-form-label">Diskon Default (%)</label><input type="number" step="0.01" class="form-control" name="diskon_default_pct" id="hp_disc" value="0"></div>
        </div>
        <div class="d-flex justify-content-between mb-2"><strong class="small">Daftar Harga Barang</strong><button type="button" class="btn btn-xs btn-outline-primary" id="btnAddHpLine"><i class="fas fa-plus"></i> Tambah Barang</button></div>
        <table class="acc-table border rounded"><thead><tr><th>Barang</th><th class="text-right">Harga Jual</th><th class="text-right">Diskon %</th><th class="text-right">Min Qty</th><th></th></tr></thead><tbody id="tbodyHpLines"></tbody></table>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-save"></i> Simpan Daftar Harga</button></div></form>
</div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var barangs = <?= json_encode(array_map(function($b){ return ['id'=>(int)$b->id_barang,'text'=>$b->kode_barang.' - '.$b->nama_barang]; }, $barang_list)) ?>;
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
    function bOpts() { var h = '<option value="">-- Pilih Barang --</option>'; barangs.forEach(function(b){ h += '<option value="'+b.id+'">'+esc(b.text)+'</option>'; }); return h; }
    function addLine(d) {
        d = d || {};
        var $tr = $('<tr><td><select class="form-control form-control-sm hp-brg" name="line_id_barang[]" required>'+bOpts()+'</select></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right" name="line_harga_jual[]" value="'+(d.harga_jual||0)+'"></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right" name="line_diskon_pct[]" value="'+(d.diskon_pct||0)+'"></td><td><input type="number" step="1" class="form-control form-control-sm text-right" name="line_min_qty[]" value="'+(d.min_qty||1)+'"></td><td><button type="button" class="btn btn-sm btn-outline-danger btn-rm-hp">&times;</button></td></tr>');
        if (d.id_barang) $tr.find('.hp-brg').val(d.id_barang);
        $('#tbodyHpLines').append($tr);
    }
    function loadList() {
        $.getJSON(baseUrl + 'acc_harga_jual/ajax_list', function(res) {
            var rows = (res && res.data) ? res.data : [], h = '';
            rows.forEach(function(r) {
                h += '<tr><td class="acc-code font-weight-bold">' + esc(r.kode_daftar) + '</td><td class="font-weight-semibold">' + esc(r.nama_daftar) + '</td><td><span class="badge badge-info">' + esc(r.kategori_harga) + '</span></td><td>' + esc(r.tgl_berlaku) + '</td><td>' + esc(r.currency_code) + '</td><td class="acc-num">' + Number(r.diskon_default_pct||0).toFixed(1) + '%</td><td class="text-center">' + (r.jml_item||0) + '</td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-edit-hp" data-id="'+r.id+'"><i class="fas fa-edit"></i></button></td></tr>';
            });
            $('#tbodyPriceList').html(h || '<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada daftar harga jual.</td></tr>');
        });
    }
    $('#btnNewPrice').on('click', function(){ $('#formPrice')[0].reset(); $('#hp_id').val(0); $('#tbodyHpLines').empty(); addLine(); $('#modalPrice').modal('show'); });
    $('#btnAddHpLine').on('click', function(){ addLine(); });
    $(document).on('click', '.btn-rm-hp', function(){ if ($('#tbodyHpLines tr').length > 1) $(this).closest('tr').remove(); });
    $(document).on('click', '.btn-edit-hp', function(){
        $.getJSON(baseUrl + 'acc_harga_jual/ajax_detail/' + $(this).data('id'), function(res){
            if (!res || res.status !== 'success') return;
            var d = res.data;
            $('#hp_id').val(d.id); $('#hp_nama').val(d.nama_daftar); $('#hp_kat').val(d.kategori_harga); $('#hp_tgl').val(d.tgl_berlaku); $('#hp_cur').val(d.currency_code); $('#hp_disc').val(d.diskon_default_pct);
            $('#tbodyHpLines').empty(); (d.items||[]).forEach(addLine); if (!(d.items||[]).length) addLine();
            $('#modalPrice').modal('show');
        });
    });
    $('#formPrice').on('submit', function(e){
        e.preventDefault();
        $.post(baseUrl + 'acc_harga_jual/ajax_save', $(this).serialize(), function(res){
            if (res.status === 'success') { $('#modalPrice').modal('hide'); Swal.fire('Tersimpan', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    loadList();
});
</script>
