<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-boxes"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-boxes"></i></div>
            <div>
                <h3 class="acc-topbar-title">Persediaan — Master, Multi-Gudang, Stok Minimum &amp; Opname</h3>
                <div class="acc-topbar-sub">Persediaan &raquo; Barang &amp; Jasa, Kategori, Satuan, Gudang (Sync Office), Barang per Gudang, Stok Min, Permintaan &amp; Opname</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_persediaan') ?>" class="btn-acc-outline"><i class="fas fa-cubes"></i> Kartu Stok &amp; HPP</a>
            <button type="button" class="btn-acc-primary" id="btnAddInv"><i class="fas fa-plus"></i> Data Baru</button>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-tabs" id="invTabs">
            <button type="button" class="acc-tab-btn <?= $active_tab==='barang'?'active':'' ?>" data-tab="barang"><i class="fas fa-box"></i> Barang &amp; Jasa</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='kategori'?'active':'' ?>" data-tab="kategori"><i class="fas fa-folder"></i> Kategori</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='satuan'?'active':'' ?>" data-tab="satuan"><i class="fas fa-ruler"></i> Satuan</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='gudang'?'active':'' ?>" data-tab="gudang"><i class="fas fa-warehouse"></i> Gudang</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='per_gudang'?'active':'' ?>" data-tab="per_gudang"><i class="fas fa-th-list"></i> Barang per Gudang</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='stok_min'?'active':'' ?>" data-tab="stok_min"><i class="fas fa-exclamation-circle text-danger"></i> Stok Minimum</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='permintaan'?'active':'' ?>" data-tab="permintaan"><i class="fas fa-dolly-flatbed"></i> Permintaan Barang</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='opname'?'active':'' ?>" data-tab="opname"><i class="fas fa-clipboard-check"></i> Perintah &amp; Hasil Opname</button>
        </div>
        <div class="acc-filter-bar" id="invFilterBar">
            <input type="text" id="invKw" class="form-control" style="max-width:260px;" placeholder="Cari kode / nama barang...">
            <select id="invGdgFlt" class="form-control" style="max-width:220px;display:none;"><option value="0">Semua Gudang</option><?php foreach ($gudang_list as $g): ?><option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option><?php endforeach; ?></select>
            <button type="button" class="btn-acc-navy" id="btnInvSearch"><i class="fas fa-search"></i> Tampilkan</button>
        </div>
        <div class="acc-card-body">
            <div class="acc-table-wrap"><table class="acc-table"><thead id="theadInv"></thead><tbody id="tbodyInv"></tbody></table></div>
        </div>
    </div>
</div>

<!-- Modal Master Barang/Kategori/Satuan/Gudang -->
<div class="modal fade" id="modalInvMaster" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title" id="mdlInvTitle">Master</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formInvMaster"><div class="modal-body" id="mdlInvBody"></div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-save"></i> Simpan</button></div></form>
</div></div></div>

<!-- Modal Permintaan Barang -->
<div class="modal fade" id="modalReqBrg" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title">Permintaan Barang Antar Gudang</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formReqBrg"><div class="modal-body">
        <div class="form-row">
            <div class="form-group col-md-4"><label class="acc-form-label">Tanggal</label><input type="date" class="form-control" name="tgl_permintaan" value="<?= date('Y-m-d') ?>"></div>
            <div class="form-group col-md-4"><label class="acc-form-label">Gudang Asal</label><select class="form-control" name="id_gudang_asal"><?php foreach ($gudang_list as $g): ?><option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-md-4"><label class="acc-form-label">Gudang Tujuan</label><select class="form-control" name="id_gudang_tujuan"><?php foreach ($gudang_list as $g): ?><option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="d-flex justify-content-between mb-2"><strong class="small">Daftar Barang Diminta</strong><button type="button" class="btn btn-xs btn-outline-primary" id="btnAddRbLine"><i class="fas fa-plus"></i> Tambah Baris</button></div>
        <table class="acc-table border rounded"><thead><tr><th>Barang</th><th style="width:100px;">Qty</th><th>Keterangan</th><th></th></tr></thead><tbody id="tbodyRbLines"></tbody></table>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm">Simpan Permintaan</button></div></form>
</div></div></div>

<!-- Modal Hasil Opname -->
<div class="modal fade" id="modalHasilOp" tabindex="-1"><div class="modal-dialog modal-xl"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title" id="mdlOpTitle">Input Hasil Stok Opname</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formHasilOp"><input type="hidden" id="op_edit_id" value="0"><div class="modal-body">
        <div class="table-responsive" style="max-height:380px;overflow:auto;"><table class="acc-table border rounded"><thead><tr><th>Kode</th><th>Nama Barang</th><th class="text-right">Qty Sistem</th><th class="text-right" style="width:130px;">Qty Fisik</th><th class="text-right">HPP/Unit</th></tr></thead><tbody id="tbodyOpDet"></tbody></table></div>
        <div class="mt-3"><label class="font-weight-semibold text-primary"><input type="checkbox" name="post_adjust" value="1" checked> Sekaligus Posting Selisih ke Penyesuaian Persediaan &amp; Jurnal GL</label></div>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-check"></i> Simpan Hasil Opname</button></div></form>
</div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>', activeTab = '<?= htmlspecialchars($active_tab) ?>', cache = [];
    var kats = <?= json_encode($kategori_list ?? [], JSON_UNESCAPED_UNICODE) ?>;
    var sats = <?= json_encode($satuan_list ?? [], JSON_UNESCAPED_UNICODE) ?>;
    var gdgs = <?= json_encode($gudang_list ?? [], JSON_UNESCAPED_UNICODE) ?>;
    var brgs = <?= json_encode(array_map(function($b){ return ['id'=>(int)$b->id_barang,'txt'=>$b->kode_barang.' - '.$b->nama_barang]; }, $barang_list ?? []), JSON_UNESCAPED_UNICODE) ?>;
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function loadTab(tab) {
        activeTab = tab;
        $('#invTabs .acc-tab-btn').removeClass('active').filter('[data-tab="'+tab+'"]').addClass('active');
        $('#invKw').toggle(tab === 'barang');
        $('#invGdgFlt').toggle(tab === 'per_gudang');
        $('#invFilterBar').toggle(tab === 'barang' || tab === 'per_gudang');
        $('#btnAddInv').toggle(tab !== 'per_gudang' && tab !== 'stok_min');
        $.getJSON(baseUrl + 'acc_barang_jasa/ajax_data', { tab: tab, keyword: $('#invKw').val(), id_gudang: $('#invGdgFlt').val() }, function(res) {
            cache = (res && res.data) ? res.data : [];
            var th = '', tb = '';
            if (tab === 'barang') {
                th = '<tr><th>Kode</th><th>Nama Barang / Jasa</th><th>Tipe</th><th>Kategori</th><th>Satuan</th><th class="text-right">Stok</th><th class="text-right">Stok Min</th><th class="text-right">HPP Avg</th><th class="text-right">Harga Jual</th><th class="text-center">Aksi</th></tr>';
                cache.forEach(function(r, i){ tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.kode_barang)+'</td><td class="font-weight-semibold">'+esc(r.nama_barang)+'</td><td><span class="badge badge-info">'+esc(r.tipe_barang||'PERSEDIAAN')+'</span></td><td>'+esc(r.nama_kategori||'-')+'</td><td>'+esc(r.nama_satuan||'-')+'</td><td class="acc-num font-weight-bold">'+fmtNum(r.qty_stok)+'</td><td class="acc-num">'+fmtNum(r.stok_minimum)+'</td><td class="acc-num">Rp '+fmtNum(r.avg_cost_idr)+'</td><td class="acc-num text-success">Rp '+fmtNum(r.harga_jual_default)+'</td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-edit-inv" data-idx="'+i+'"><i class="fas fa-edit"></i></button></td></tr>'; });
            } else if (tab === 'kategori') {
                th = '<tr><th>ID</th><th>Nama Kategori Barang (Sync Office)</th><th class="text-center">Aksi</th></tr>';
                cache.forEach(function(r, i){ tb += '<tr><td>'+r.id_kategori+'</td><td class="font-weight-semibold">'+esc(r.nama_kategori)+'</td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-edit-inv" data-idx="'+i+'"><i class="fas fa-edit"></i></button></td></tr>'; });
            } else if (tab === 'satuan') {
                th = '<tr><th>ID</th><th>Nama Satuan (Sync Office)</th><th class="text-center">Aksi</th></tr>';
                cache.forEach(function(r, i){ tb += '<tr><td>'+r.id_satuan+'</td><td class="font-weight-semibold">'+esc(r.nama_satuan)+'</td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-edit-inv" data-idx="'+i+'"><i class="fas fa-edit"></i></button></td></tr>'; });
            } else if (tab === 'gudang') {
                th = '<tr><th>ID</th><th>Nama Gudang (Sync Office)</th><th>Lokasi</th><th>Jenis</th><th class="text-center">Aksi</th></tr>';
                cache.forEach(function(r, i){ tb += '<tr><td>'+r.id_gudang+'</td><td class="font-weight-semibold">'+esc(r.nama_gudang)+'</td><td>'+esc(r.lokasi||'-')+'</td><td>'+esc(r.jenis||'-')+'</td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-edit-inv" data-idx="'+i+'"><i class="fas fa-edit"></i></button></td></tr>'; });
            } else if (tab === 'per_gudang') {
                th = '<tr><th>Gudang</th><th>Kode Barang</th><th>Nama Barang</th><th>Satuan</th><th class="text-right">Qty Tersedia</th><th class="text-right">Nilai Valuasi (IDR)</th></tr>';
                cache.forEach(function(r){ tb += '<tr><td class="font-weight-semibold">'+esc(r.nama_gudang||'Gudang')+'</td><td class="acc-code">'+esc(r.kode_barang)+'</td><td>'+esc(r.nama_barang)+'</td><td>'+esc(r.nama_satuan||'Unit')+'</td><td class="acc-num font-weight-bold">'+fmtNum(r.qty_sisa)+'</td><td class="acc-num text-primary">Rp '+fmtNum(r.nilai_idr)+'</td></tr>'; });
            } else if (tab === 'stok_min') {
                th = '<tr><th>Kode</th><th>Nama Barang</th><th class="text-right">Stok Saat Ini</th><th class="text-right">Stok Minimum</th><th class="text-right">Kekurangan</th><th class="text-center">Tindak Lanjut</th></tr>';
                cache.forEach(function(r){ tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.kode_barang)+'</td><td>'+esc(r.nama_barang)+'</td><td class="acc-num text-danger font-weight-bold">'+fmtNum(r.qty_stok)+'</td><td class="acc-num">'+fmtNum(r.stok_minimum)+'</td><td class="acc-num font-weight-bold text-danger">-'+fmtNum(r.kekurangan)+'</td><td class="text-center"><a href="'+baseUrl+'acc_pembelian_siklus?tab=permintaan" class="btn btn-xs btn-primary">Buat PR Beli</a></td></tr>'; });
            } else if (tab === 'permintaan') {
                th = '<tr><th>No. Permintaan</th><th>Tanggal</th><th>Gudang Asal</th><th>Gudang Tujuan</th><th>Pemohon</th><th class="text-center">Item</th><th>Status</th><th class="text-center">Lanjut</th></tr>';
                cache.forEach(function(r){ tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.no_permintaan)+'</td><td>'+esc(r.tgl_permintaan)+'</td><td>'+esc(r.gudang_asal||'-')+'</td><td>'+esc(r.gudang_tujuan||'-')+'</td><td>'+esc(r.pemohon||'-')+'</td><td class="text-center">'+r.jml_item+'</td><td><span class="acc-badge acc-badge-open">'+esc(r.status)+'</span></td><td class="text-center"><a href="'+baseUrl+'acc_pemindahan_barang" class="btn btn-xs btn-success">Proses Pindah</a></td></tr>'; });
            } else if (tab === 'opname') {
                th = '<tr><th>No. Perintah Opname</th><th>Tgl Perintah</th><th>Gudang</th><th>Penanggung Jawab</th><th class="text-center">Item</th><th>Status</th><th class="text-center">Hasil Hitung</th></tr>';
                cache.forEach(function(r){ tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.no_opname)+'</td><td>'+esc(r.tgl_perintah)+'</td><td>'+esc(r.nama_gudang||'-')+'</td><td>'+esc(r.penanggung_jawab||'-')+'</td><td class="text-center">'+r.jml_item+'</td><td><span class="acc-badge '+(r.status==='POSTED'?'acc-badge-open':'acc-badge-closed')+'">'+esc(r.status)+'</span></td><td class="text-center">'+(r.status!=='POSTED'?'<button class="btn btn-xs btn-primary btn-open-op" data-id="'+r.id+'"><i class="fas fa-edit mr-1"></i>Input Hasil</button>':'<span class="badge badge-success">Selesai</span>')+'</td></tr>'; });
            }
            $('#theadInv').html(th);
            $('#tbodyInv').html(tb || '<tr><td colspan="10" class="text-center py-4 text-muted">Tidak ada data.</td></tr>');
        });
    }

    function openMasterModal(tab, r) {
        r = r || {};
        var h = '<input type="hidden" name="entity" value="'+esc(tab)+'">';
        if (tab === 'barang') {
            $('#mdlInvTitle').text(r.id_barang ? 'Edit Barang & Jasa' : 'Tambah Barang & Jasa');
            var ko = '<option value="">-- Kategori --</option>'; kats.forEach(function(k){ ko += '<option value="'+k.id_kategori+'"'+(Number(r.id_kategori)===Number(k.id_kategori)?' selected':'')+'>'+esc(k.nama_kategori)+'</option>'; });
            var so = '<option value="">-- Satuan --</option>'; sats.forEach(function(s){ so += '<option value="'+s.id_satuan+'"'+(Number(r.id_satuan_barang)===Number(s.id_satuan)?' selected':'')+'>'+esc(s.nama_satuan)+'</option>'; });
            h += '<input type="hidden" name="id_barang" value="'+(r.id_barang||0)+'">' +
                '<div class="form-row"><div class="form-group col-4"><label class="acc-form-label">Kode Barang</label><input class="form-control" name="kode_barang" value="'+esc(r.kode_barang||'')+'" placeholder="(Otomatis jika kosong)"></div><div class="form-group col-5"><label class="acc-form-label">Nama Barang / Jasa *</label><input class="form-control" name="nama_barang" value="'+esc(r.nama_barang||'')+'" required></div><div class="form-group col-3"><label class="acc-form-label">Tipe</label><select class="form-control" name="tipe_barang"><option value="PERSEDIAAN"'+(r.tipe_barang==='PERSEDIAAN'?' selected':'')+'>Persediaan</option><option value="NON_PERSEDIAAN"'+(r.tipe_barang==='NON_PERSEDIAAN'?' selected':'')+'>Non-Persediaan</option><option value="JASA"'+(r.tipe_barang==='JASA'?' selected':'')+'>Jasa</option><option value="GRUP"'+(r.tipe_barang==='GRUP'?' selected':'')+'>Grup / Paket</option></select></div></div>' +
                '<div class="form-row"><div class="form-group col-4"><label class="acc-form-label">Kategori</label><select class="form-control" name="id_kategori">'+ko+'</select></div><div class="form-group col-4"><label class="acc-form-label">Satuan</label><select class="form-control" name="id_satuan_barang">'+so+'</select></div><div class="form-group col-4"><label class="acc-form-label">Stok Minimum</label><input type="number" step="0.01" class="form-control" name="stok_minimum" value="'+(r.stok_minimum||0)+'"></div></div>' +
                '<div class="form-row"><div class="form-group col-4"><label class="acc-form-label">Harga Beli Terakhir</label><input type="number" step="0.01" class="form-control" name="harga_beli_terakhir" value="'+(r.harga_beli_terakhir||0)+'"></div><div class="form-group col-4"><label class="acc-form-label">HPP Average (IDR)</label><input type="number" step="0.01" class="form-control" name="avg_cost_idr" value="'+(r.avg_cost_idr||0)+'"></div><div class="form-group col-4"><label class="acc-form-label">Harga Jual Default (IDR)</label><input type="number" step="0.01" class="form-control" name="harga_jual_default" value="'+(r.harga_jual_default||0)+'"></div></div>';
        } else if (tab === 'kategori') {
            $('#mdlInvTitle').text('Kategori Barang');
            h += '<input type="hidden" name="id_kategori" value="'+(r.id_kategori||0)+'"><div class="form-group"><label class="acc-form-label">Nama Kategori *</label><input class="form-control" name="nama_kategori" value="'+esc(r.nama_kategori||'')+'" required></div>';
        } else if (tab === 'satuan') {
            $('#mdlInvTitle').text('Satuan Barang');
            h += '<input type="hidden" name="id_satuan" value="'+(r.id_satuan||0)+'"><div class="form-group"><label class="acc-form-label">Nama Satuan *</label><input class="form-control" name="nama_satuan" value="'+esc(r.nama_satuan||'')+'" required></div>';
        } else if (tab === 'gudang') {
            $('#mdlInvTitle').text('Master Gudang');
            h += '<input type="hidden" name="id_gudang" value="'+(r.id_gudang||0)+'"><div class="form-group"><label class="acc-form-label">Nama Gudang *</label><input class="form-control" name="nama_gudang" value="'+esc(r.nama_gudang||'')+'" required></div><div class="form-group"><label class="acc-form-label">Lokasi</label><input class="form-control" name="lokasi" value="'+esc(r.lokasi||'')+'"></div>';
        }
        $('#mdlInvBody').html(h); $('#modalInvMaster').modal('show');
    }

    function addRbLine() {
        var o = '<option value="">-- Pilih Barang --</option>'; brgs.forEach(function(b){ o += '<option value="'+b.id+'">'+esc(b.txt)+'</option>'; });
        $('#tbodyRbLines').append('<tr><td><select class="form-control form-control-sm" name="line_id_barang[]" required>'+o+'</select></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right" name="line_qty[]" value="1"></td><td><input class="form-control form-control-sm" name="line_keterangan[]"></td><td><button type="button" class="btn btn-sm btn-outline-danger btn-rm-rb">&times;</button></td></tr>');
    }

    $('#invTabs').on('click', '.acc-tab-btn', function(){ loadTab($(this).data('tab')); });
    $('#btnInvSearch').on('click', function(){ loadTab(activeTab); });
    $('#btnAddInv').on('click', function(){
        if (['barang','kategori','satuan','gudang'].indexOf(activeTab) !== -1) openMasterModal(activeTab, {});
        else if (activeTab === 'permintaan') { $('#formReqBrg')[0].reset(); $('#tbodyRbLines').empty(); addRbLine(); $('#modalReqBrg').modal('show'); }
        else if (activeTab === 'opname') {
            var go = ''; gdgs.forEach(function(g){ go += '<option value="'+g.id_gudang+'">'+esc(g.nama_gudang)+'</option>'; });
            Swal.fire({ title: 'Buat Perintah Stok Opname', html: '<div class="text-left small"><label>Pilih Gudang</label><select id="swOpGdg" class="form-control mb-2">'+go+'</select><label>Penanggung Jawab</label><input id="swOpPic" class="form-control" value="<?= htmlspecialchars((string) ($this->session->userdata('nama') ?: 'Tim Gudang')) ?>"></div>', showCancelButton: true, confirmButtonText: 'Buat Perintah' }).then(function(r){
                if (r.isConfirmed || r.value) {
                    $.post(baseUrl + 'acc_barang_jasa/ajax_create_opname', { id_gudang: $('#swOpGdg').val(), penanggung_jawab: $('#swOpPic').val() }, function(res){
                        if (res.status==='success') { Swal.fire('Dibuat', res.msg, 'success'); loadTab('opname'); } else Swal.fire('Gagal', res.msg, 'error');
                    }, 'json');
                }
            });
        }
    });
    $(document).on('click', '.btn-edit-inv', function(){ openMasterModal(activeTab, cache[Number($(this).data('idx'))] || {}); });
    $('#formInvMaster').on('submit', function(e){
        e.preventDefault();
        $.post(baseUrl + 'acc_barang_jasa/ajax_save_master', $(this).serialize(), function(res){
            if (res.status==='success') { $('#modalInvMaster').modal('hide'); Swal.fire('Tersimpan', res.msg, 'success'); loadTab(activeTab); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $('#btnAddRbLine').on('click', addRbLine);
    $(document).on('click', '.btn-rm-rb', function(){ if ($('#tbodyRbLines tr').length > 1) $(this).closest('tr').remove(); });
    $('#formReqBrg').on('submit', function(e){
        e.preventDefault();
        $.post(baseUrl + 'acc_barang_jasa/ajax_save_permintaan', $(this).serialize(), function(res){
            if (res.status==='success') { $('#modalReqBrg').modal('hide'); Swal.fire('Tersimpan', res.msg, 'success'); loadTab('permintaan'); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $(document).on('click', '.btn-open-op', function(){
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_barang_jasa/ajax_opname_detail/' + id, function(res){
            if (!res || res.status !== 'success') return;
            var d = res.data, h = '';
            $('#op_edit_id').val(d.id); $('#mdlOpTitle').text('Hasil Opname ' + d.no_opname + ' — ' + (d.nama_gudang || ''));
            (d.items || []).forEach(function(it){
                h += '<tr><td class="acc-code">'+esc(it.kode_barang)+'</td><td>'+esc(it.nama_barang)+'</td><td class="acc-num">'+fmtNum(it.qty_sistem)+'</td><td><input type="hidden" name="det_id[]" value="'+it.id+'"><input type="number" step="0.01" class="form-control form-control-sm text-right" name="det_fisik[]" value="'+it.qty_fisik+'"></td><td class="acc-num">Rp '+fmtNum(it.unit_cost_idr)+'</td></tr>';
            });
            $('#tbodyOpDet').html(h); $('#modalHasilOp').modal('show');
        });
    });
    $('#formHasilOp').on('submit', function(e){
        e.preventDefault();
        $.post(baseUrl + 'acc_barang_jasa/ajax_save_hasil_opname/' + $('#op_edit_id').val(), $(this).serialize(), function(res){
            if (res.status==='success') { $('#modalHasilOp').modal('hide'); Swal.fire('Selesai', res.msg, 'success'); loadTab('opname'); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    loadTab(activeTab);
});
</script>
